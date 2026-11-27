<?php

namespace App\Services;

use App\Models\Display;
use App\Models\History;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class SyncAlertService
{
    public function ensureState(Display $display): void
    {
        DB::table('display_sync_states')->insertOrIgnore([
            'display_id' => $display->id, 'live_after' => now()->timestamp,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function eventTime(array $payload, string $timezone): int
    {
        $raw = is_numeric($payload['time'] ?? null) ? (int) $payload['time'] : 0;
        if ($raw <= 0) { return 0; }
        $label = $payload['header']['elements']['Date Report Created'] ?? null;
        // Legacy PerfectLum sends wall-clock seconds rather than UTC seconds.
        // Only correct this when the report explicitly agrees with that wall clock.
        if (is_string($label) && $label === gmdate('Y.m.d H:i', $raw)) {
            try {
                return Carbon::createFromFormat('Y.m.d H:i:s', gmdate('Y.m.d H:i:s', $raw), $timezone)->timestamp;
            } catch (\Throwable $e) { return 0; }
        }
        return $raw;
    }

    public function history(Display $display, History $history, array $payload, bool $changed, bool $canDriveStatus): void
    {
        $this->ensureState($display);
        $facility = $display->workstation?->workgroup?->facility;
        if (!$facility || $display->deleted_at || $display->workstation->deleted_at) { return; }
        $time = self::eventTime($payload, $facility->timezone ?: 'UTC');
        $result = (int) $history->result;
        $decision = DB::transaction(function () use ($display, $history, $payload, $changed, $canDriveStatus, $time, $result) {
            $state = DB::table('display_sync_states')->where('display_id', $display->id)->lockForUpdate()->first();
            $current = Display::query()->whereKey($display->id)->lockForUpdate()->first();
            $fresh = $time > (int) $state->live_after && $time <= now()->timestamp + 300;
            $valid = $time > 0 && $time <= now()->timestamp + 300;
            $updates = [];
            $settings = DB::table('display_alert_settings')->where('display_id', $display->id)->first();
            if ($valid && $canDriveStatus && in_array($result, [2, 3], true)
                && ($time > (int) $state->history_watermark || ($time === (int) $state->history_watermark && $fresh && $changed))) {
                $updates['history_watermark'] = $time;
                $updates['history_status'] = $result === 3 ? 2 : 1;
            }
            // Assess only a report that actually contains a luminance result.
            $hasLuminance = false;
            foreach (($payload['steps'] ?? []) as $step) {
                foreach (($step['scores'] ?? []) as $score) {
                    if (strcasecmp(trim((string) ($score['name'] ?? '')), 'Result Max Luminance') === 0) { $hasLuminance = true; }
                }
            }
            if ($valid && $hasLuminance && $time > (int) $state->luminance_watermark) {
                $assessment = LuminanceAssessment::assess($payload, $settings);
                $assessment['history_id'] = (int) $history->id;
                $assessment['performed_at'] = gmdate('c', $time);
                $updates['luminance_watermark'] = $time;
                $updates['luminance_evidence'] = json_encode($assessment);
                // Saving a limit never applies it retrospectively to an older measurement.
                if ($settings && $time > Carbon::parse($settings->updated_at, config('app.timezone', 'UTC'))->timestamp && $assessment['status'] !== null) {
                    $updates['luminance_status'] = $assessment['status'];
                }
                if ($settings && $time <= Carbon::parse($settings->updated_at, config('app.timezone', 'UTC'))->timestamp) {
                    $updates['luminance_evidence'] = json_encode(['state' => 'pending']);
                }
            }
            $transition = $this->applyState($current, $state, $updates, $fresh);
            return ['task' => $changed && $fresh && in_array($result, [2, 3], true), 'transition' => $transition];
        });
        if ($decision['transition']) {
            $this->statusMail($display->fresh(), $decision['transition'], $history);
        }
        if ($decision['task']) {
            $this->deliver($display, 'history:'.$history->id.':'.$result,
                ['kind' => 'task', 'history_id' => $history->id, 'result' => $result, 'performed_at' => $time], [
                'category' => 'Task Update', 'title' => $result === 3 ? 'Task completed with issues' : 'Task completed successfully',
                'body' => ($history->name ?: 'Task').' finished for '.$display->treetext.'.',
                'severity' => $result === 3 ? 'danger' : 'success', 'icon' => $result === 3 ? 'clipboard-x' : 'clipboard-check',
                'url' => \App\Support\ModalNavigation::url('history', $history->id), 'scope' => $facility->name,
                'meta' => ['fingerprint' => 'task-update:history:'.$history->id, 'historyId' => (int) $history->id],
            ]);
        }
    }

    public function thresholds(Display $display, int $status, array $errors): void
    {
        $this->ensureState($display);
        $transition = DB::transaction(function () use ($display, $status, $errors) {
            $state = DB::table('display_sync_states')->where('display_id', $display->id)->lockForUpdate()->first();
            $current = Display::query()->whereKey($display->id)->lockForUpdate()->first();
            return $this->applyState($current, $state, ['threshold_status' => $status, 'threshold_errors' => json_encode($errors)], $state->threshold_status !== null);
        });
        if ($transition) { $this->statusMail($display->fresh(), $transition, null); }
    }

    public function resetLuminance(Display $display, string $reason): void
    {
        $state = DB::table('display_sync_states')->where('display_id', $display->id)->lockForUpdate()->first();
        $current = Display::query()->whereKey($display->id)->lockForUpdate()->first();
        $this->applyState($current, $state, ['luminance_status' => null,
            'luminance_evidence' => json_encode(['state' => $reason])], false);
    }

    private function applyState(Display $display, object $state, array $updates, bool $notify): ?array
    {
        if (!$updates) { return null; }
        foreach ($updates as $key => $value) { $state->{$key} = $value; }
        $sources = array_filter([$state->history_status, $state->threshold_status, $state->luminance_status], fn ($v) => $v !== null);
        $old = (int) $display->status;
        $new = count($sources) === 0 ? $old : (in_array(2, array_map('intval', $sources), true) ? 2 : 1);
        $errors = json_decode($state->threshold_errors ?? '[]', true) ?: [];
        if ((int) $state->history_status === 2) { $errors[] = 'Latest task reported a failed result.'; }
        if ((int) $state->luminance_status === 2) {
            $evidence = json_decode($state->luminance_evidence ?? '{}', true);
            $errors[] = ($evidence['state'] ?? '') === 'evaluated'
                ? 'Max luminance deviation: '.round($evidence['value'], 4).' > '.$evidence['limit'].($evidence['unit'] === 'percent' ? '%' : ' cd/m2')
                : 'Previous luminance alert; waiting for a valid new measurement.';
        }
        $updates['updated_at'] = now();
        if ($old !== $new) { $updates['transition_sequence'] = (int) $state->transition_sequence + 1; }
        DB::table('display_sync_states')->where('display_id', $display->id)->update($updates);
        $display->status = $new;
        while (strlen(json_encode($errors)) > 190 && count($errors) > 1) { array_pop($errors); }
        if (strlen(json_encode($errors)) > 190) { $errors = ['Display requires attention; see the latest report.']; }
        $display->errors = json_encode($errors);
        $display->save();
        return $notify && $old !== $new ? ['old' => $old, 'new' => $new, 'sequence' => $updates['transition_sequence']] : null;
    }

    private function statusMail(Display $display, array $transition, ?History $history): void
    {
        $workspace = $transition['new'] === 2 ? [
            'category' => 'Display Health', 'title' => 'Display needs attention',
            'body' => $display->treetext.' reported a failed status.', 'severity' => 'danger', 'icon' => 'monitor-warning',
            'url' => \App\Support\ModalNavigation::url('display', $display->id, 'settings'), 'scope' => $display->workstation?->workgroup?->facility?->name,
            'meta' => ['fingerprint' => 'display-health:failed:'.$display->id, 'displayId' => (int) $display->id],
        ] : null;
        $this->deliver($display, 'status:'.$display->id.':'.$transition['sequence'],
            ['kind' => 'status', 'history_id' => $history?->id, 'old' => $transition['old'], 'new' => $transition['new']], $workspace);
    }

    private function deliver(Display $display, string $event, array $context, ?array $workspace): void
    {
        app(SyncNotificationOutbox::class)->enqueue($display, $event, $context, $workspace);
    }
}
