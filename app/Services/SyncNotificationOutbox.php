<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Display;
use App\Models\History;
use App\Models\User;
use App\Models\Workstation;
use App\Notifications\DisplayStatusChangedNotification;
use App\Notifications\SyncSummaryNotification;
use App\Notifications\TaskCompletedNotification;
use App\Notifications\WorkspaceNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SyncNotificationOutbox
{
    public function enqueue(Display $display, string $event, array $context, ?array $workspace): void
    {
        if (!\App\Support\IntegrationSafety::permitsWorkstation((int) $display->workstation_id)) { return; }
        if (config('app.offline')) { return; }
        $workstation = $display->workstation;
        $facility = $workstation?->workgroup?->facility;
        if (!$facility || $workstation->deleted_at || $display->deleted_at) { return; }
        $quiet = max(0, (int) config('sync_notifications.buffer_seconds', 20));
        $queued = DB::transaction(function () use ($display, $workstation, $facility, $event, $context, $workspace, $quiet) {
            Workstation::whereKey($workstation->id)->lockForUpdate()->firstOrFail();
            if (DB::table('sync_notification_items')->where('event_key', $event)->exists()) { return false; }
            $batch = DB::table('sync_notification_batches')->where('open_key', $workstation->id)->lockForUpdate()->first();
            $now = now()->timestamp;
            if (!$batch) {
                $id = (string) Str::uuid();
                DB::table('sync_notification_batches')->insert([
                    'id' => $id, 'workstation_id' => $workstation->id, 'facility_id' => $facility->id,
                    'open_key' => $workstation->id, 'status' => 'pending', 'ready_at' => $now + $quiet,
                    'not_after' => $now + max($quiet, (int) config('sync_notifications.max_wait_seconds', 120)),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $batch = DB::table('sync_notification_batches')->where('id', $id)->first();
            } elseif ((int) $batch->facility_id !== (int) $facility->id) {
                throw new \RuntimeException('Notification batch facility changed.');
            }
            DB::table('sync_notification_items')->insert([
                'event_key' => $event, 'batch_id' => $batch->id, 'display_id' => $display->id,
                'history_id' => $context['history_id'] ?? null, 'kind' => $context['kind'],
                'payload' => json_encode($context + ['workspace' => $workspace]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('sync_notification_batches')->where('id', $batch->id)->update([
                'ready_at' => min($now + $quiet, (int) $batch->not_after), 'updated_at' => now(),
            ]);
            return true;
        });
        if (!$queued) { return; }
        if ($quiet === 0) { $this->flushDue((int) $workstation->id); return; }
        // Laravel terminates the application after Symfony has finished the HTTP response.
        // One leased worker per batch coalesces separate HISTORY requests without a cron daemon.
        $marker = 'sync-summary-worker:'.$workstation->id;
        if (!app()->bound($marker) && (function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request'))) {
            app()->instance($marker, true);
            app()->terminating(function () use ($workstation) {
                try { app(self::class)->waitAndFlush((int) $workstation->id); }
                catch (\Throwable $e) { logger()->error('Sync summary worker failed', ['workstation_id' => $workstation->id]); }
            });
        }
    }

    public function waitAndFlush(int $workstationId): void
    {
        if (!\App\Support\IntegrationSafety::permitsWorkstation($workstationId)) { return; }
        if (function_exists('set_time_limit')) { set_time_limit(180); }
        $owner = (string) Str::uuid();
        $batchId = DB::transaction(function () use ($workstationId, $owner) {
            $batch = DB::table('sync_notification_batches')->where('open_key', $workstationId)->lockForUpdate()->first();
            if (!$batch || $batch->status !== 'pending' || (int) $batch->lease_until > now()->timestamp) { return null; }
            DB::table('sync_notification_batches')->where('id', $batch->id)->update([
                'lease_owner' => $owner, 'lease_until' => (int) $batch->not_after + 30, 'updated_at' => now(),
            ]);
            return $batch->id;
        });
        if (!$batchId) { return; }
        while (true) {
            $batch = DB::table('sync_notification_batches')->where('id', $batchId)->first();
            if (!$batch || $batch->status !== 'pending' || $batch->lease_owner !== $owner) { return; }
            if ((int) $batch->ready_at <= now()->timestamp) { $this->flushBatch($batchId, $owner); return; }
            sleep(1);
        }
    }

    public function flushDue(?int $workstationId = null, int $limit = 10): int
    {
        $ids = DB::table('sync_notification_batches')->where('status', 'pending')->where('ready_at', '<=', now()->timestamp)
            ->when(\App\Support\IntegrationSafety::enabled(), fn ($q) => $q->whereIn('workstation_id', config('integration_safety.workstation_ids', [])))
            ->where(fn ($q) => $q->whereNull('lease_until')->orWhere('lease_until', '<=', now()->timestamp))
            ->when($workstationId !== null, fn ($q) => $q->where('workstation_id', $workstationId))
            ->orderBy('ready_at')->limit($limit)->pluck('id');
        $count = 0;
        foreach ($ids as $id) { if ($this->flushBatch($id)) { $count++; } }
        return $count;
    }

    private function flushBatch(string $id, ?string $owner = null): bool
    {
        if (config('app.offline')) { return false; }
        $batch = DB::transaction(function () use ($id, $owner) {
            $row = DB::table('sync_notification_batches')->where('id', $id)->lockForUpdate()->first();
            if ($row && !\App\Support\IntegrationSafety::permitsWorkstation((int) $row->workstation_id)) { return null; }
            if (!$row || $row->status !== 'pending' || (int) $row->ready_at > now()->timestamp) { return null; }
            if ((int) $row->lease_until > now()->timestamp && $row->lease_owner !== $owner) { return null; }
            DB::table('sync_notification_batches')->where('id', $id)->update([
                'status' => 'sending', 'open_key' => null, 'updated_at' => now(),
            ]);
            return $row;
        });
        if (!$batch) { return false; }
        $workstation = Workstation::with('workgroup.facility')->find($batch->workstation_id);
        if (!$workstation || $workstation->deleted_at || $workstation->workgroup?->deleted_at
            || (int) $workstation->workgroup?->facility_id !== (int) $batch->facility_id) {
            $this->finish($id, 'cancelled', 0, 0); return true;
        }
        $items = DB::table('sync_notification_items')->where('batch_id', $id)->orderBy('created_at')->orderBy('event_key')->get();
        $displays = Display::where('workstation_id', $workstation->id)->whereNull('deleted_at')->get()->keyBy('id');
        $histories = History::whereIn('id', $items->pluck('history_id')->filter())->whereIn('display_id', $displays->keys())->get()->keyBy('id');
        $states = DB::table('display_sync_states')->whereIn('display_id', $displays->keys())->get()->keyBy('display_id');
        $items = $items->filter(function ($item) use ($displays, $histories, $states) {
            if (!$displays->has($item->display_id)) { return false; }
            if ($item->kind === 'task') { return $histories->has($item->history_id); }
            $context = json_decode($item->payload, true);
            $sequence = (int) (explode(':', $item->event_key)[2] ?? 0);
            // A later result or a silent configuration change can supersede a queued alert.
            return (int) $displays[$item->display_id]->status === (int) $context['new']
                && (int) ($states[$item->display_id]->transition_sequence ?? -1) === $sequence;
        })->values();
        $sent = 0; $failed = 0; $workspaceUsers = [];
        foreach (Alert::where('facility_id', $batch->facility_id)->where('actived', 1)->with('user')->get() as $alert) {
            $reservation = $this->reserve($batch, $items, $alert->email);
            if (!$reservation) { continue; }
            [$eligible, $mailId, $coveredIds] = $reservation;
            try {
                [$notification, $workspace] = $this->notification($workstation, $eligible, $displays, $histories, $alert);
                $alert->notify($notification);
                DB::table('sync_notification_deliveries')->where('id', $mailId)->update(['status' => 'sent', 'updated_at' => now()]);
                if ($coveredIds) { DB::table('sync_notification_deliveries')->whereIn('id', $coveredIds)->update(['status' => 'summarized', 'updated_at' => now()]); }
                $sent++;
                if ($workspace && $alert->user && !isset($workspaceUsers[$alert->user->id])) {
                    try { $alert->user->notify(new WorkspaceNotification($workspace)); }
                    catch (\Throwable $e) { logger()->error('Sync summary workspace notification failed', ['batch_id' => $id]); }
                    $workspaceUsers[$alert->user->id] = true;
                }
            } catch (\Throwable $e) {
                DB::table('sync_notification_deliveries')->whereIn('id', array_merge([$mailId], $coveredIds))->update(['status' => 'failed', 'updated_at' => now()]);
                logger()->error('Sync summary mail failed', ['batch_id' => $id, 'delivery_id' => $mailId]);
                $failed++;
            }
        }
        $this->finish($id, $failed > 0 ? ($sent > 0 ? 'partial' : 'failed') : ($sent > 0 ? 'sent' : 'skipped'), $sent, $failed);
        return true;
    }

    private function reserve(object $batch, $items, string $email): ?array
    {
        $address = mb_strtolower(trim($email));
        return DB::transaction(function () use ($batch, $items, $address) {
            $eligible = $items->filter(fn ($item) => !DB::table('sync_notification_deliveries')
                ->where('id', hash('sha256', $item->event_key.'|'.$address))->exists())->values();
            if ($eligible->isEmpty()) { return null; }
            $summary = $eligible->count() > 1;
            $mailEvent = $summary ? 'digest:'.$batch->id : $eligible->first()->event_key;
            $mailId = hash('sha256', $mailEvent.'|'.$address);
            if (!DB::table('sync_notification_deliveries')->insertOrIgnore([
                'id' => $mailId, 'event_key' => $mailEvent, 'status' => 'reserved', 'created_at' => now(), 'updated_at' => now(),
            ])) { return null; }
            $covered = [];
            if ($summary) {
                foreach ($eligible as $item) {
                    $eventId = hash('sha256', $item->event_key.'|'.$address);
                    if (!DB::table('sync_notification_deliveries')->insertOrIgnore([
                        'id' => $eventId, 'event_key' => $item->event_key, 'status' => 'batched', 'created_at' => now(), 'updated_at' => now(),
                    ])) { throw new \RuntimeException('Notification event reservation conflict.'); }
                    $covered[] = $eventId;
                }
            }
            return [$eligible, $mailId, $covered];
        });
    }

    private function notification(Workstation $workstation, $items, $displays, $histories, Alert $recipient): array
    {
        if ($items->count() === 1) {
            $item = $items->first(); $context = json_decode($item->payload, true);
            $message = $item->kind === 'task'
                ? new TaskCompletedNotification($histories[$item->history_id])
                : new DisplayStatusChangedNotification($displays[$item->display_id], $context['old'], $context['new'], $histories[$item->history_id] ?? null);
            return [$message, $context['workspace'] ?? null];
        }
        $facility = $workstation->workgroup->facility;
        $internal = User::where('email', trim($recipient->email))->where('facility_id', $facility->id)->exists();
        $reports = []; $seen = [];
        foreach ($items->where('kind', 'task') as $item) {
            if (isset($seen[$item->history_id])) { continue; }
            $seen[$item->history_id] = true;
            $history = $histories[$item->history_id]; $context = json_decode($item->payload, true);
            $reports[] = [
                'id' => (int) $history->id, 'name' => $history->name,
                'display' => trim($displays[$item->display_id]->treetext),
                'result' => (int) $history->result === 3 ? 'Failed' : 'OK',
                'performed_at' => Carbon::createFromTimestampUTC((int) ($context['performed_at'] ?? now()->timestamp))->setTimezone($facility->timezone ?: 'UTC')->format('d M Y H:i'),
                'url' => $internal ? url('history-reports').'?history_id='.$history->id : null,
            ];
        }
        $statuses = $displays->only($items->pluck('display_id')->unique()->all())->map(fn ($display) => [
            'name' => trim($display->treetext), 'status' => (int) $display->status === 2 ? 'Needs attention' : 'OK',
            'errors' => json_decode($display->errors ?: '[]', true) ?: [],
        ])->values()->all();
        $model = ['facility' => $facility->name, 'workstation' => $workstation->name, 'reports' => $reports,
            'statuses' => $statuses, 'report_count' => count($reports), 'event_count' => $items->count(),
            'recipient' => $recipient->user?->fullname ?: $recipient->user?->name ?: 'Recipient'];
        return [new SyncSummaryNotification($model), [
            'category' => 'Task Update', 'title' => 'Synchronization summary',
            'body' => count($reports).' report(s) received from '.$workstation->name.'.',
            'severity' => collect($statuses)->contains('status', 'Needs attention') ? 'danger' : 'success',
            'icon' => 'clipboard-list', 'url' => url('history-reports'), 'scope' => $facility->name,
            'meta' => ['workstationId' => (int) $workstation->id, 'reportCount' => count($reports)],
        ]];
    }

    private function finish(string $id, string $status, int $sent, int $failed): void
    {
        DB::table('sync_notification_batches')->where('id', $id)->update([
            'status' => $status, 'open_key' => null, 'lease_owner' => null, 'lease_until' => null,
            'messages_sent' => $sent, 'messages_failed' => $failed, 'updated_at' => now(),
        ]);
    }
}
