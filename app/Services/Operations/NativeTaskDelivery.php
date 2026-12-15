<?php

namespace App\Services\Operations;

use App\Models\Task;
use App\Models\Workstation;
use Illuminate\Support\Facades\DB;

/** CALTASKS has no revision ACK. A matching echo is observation, not execution. */
final class NativeTaskDelivery
{
    private const DEFINITION = ['type', 'testpattern', 'schtype', 'startdate', 'starttime',
        'dayofmonth', 'daysofweek', 'everynday', 'everynweek', 'monthes', 'nthflag', 'weekofmonth', 'disabled'];

    public function capturePending(Workstation $station): void
    {
        $clientVersion = \Illuminate\Support\Facades\Schema::hasTable('workstation_preferences')
            ? (string) $station->preference('appversion') : '';
        $needsNativeEnableReset = str_starts_with($clientVersion, '4.1.20')
            || (strtolower(trim((string) $station->app)) !== 'perfectchroma'
                && preg_match('/^4\.1\.27(?:\D|$)/', $clientVersion));
        $cutoff = \App\Support\PerfectLumStagingControls::cutoff($station);
        foreach ($station->tasks()->where('tasks.sync', 0)
            ->when($cutoff, fn ($query) => $query->where('tasks.created_at', '>=', $cutoff))->get() as $task) {
            if (!\App\Support\IntegrationSafety::permitsTask((int) $task->id)) continue;
            $old = DB::table('native_task_deliveries')->where('task_id', $task->id)->first();
            $oldPayload = $old ? json_decode($old->payload, true) : [];
            $reset = null;
            $completedOnce = (int) $task->schtype === \App\Models\ScheduleType::ONCE
                && (int) $task->nextrun === 0 && (int) $task->lastrun > 0;
            if ($needsNativeEnableReset && ($old && !empty($oldPayload['disabled']) || !$old && $task->client_id) && !$task->disabled && !$task->deleted && !$completedOnce) {
                // Verified 4.1.20 and 4.1.27 set IsHide when disabled, but do not clear it on enable.
                // Replace the native row in order, retaining the server task identity.
                $reset = $old ? $oldPayload : $this->payload($task); unset($reset['_reset']);
                $reset['deleted'] = 1; $reset['nextrun'] = 0;
                if ($task->client_id) {
                    $task->client_id = null;
                    DB::table('tasks')->where('id', $task->id)->update(['client_id' => null]);
                }
            }
            $payload = $this->payload($task);
            $fingerprint = hash('sha256', json_encode($payload));
            if ($old && $old->fingerprint === $fingerprint && !$old->observed_at) continue;
            if ($reset) $payload['_reset'] = $reset;
            $previous = $old ? json_decode($old->superseded_next_runs, true) : [];
            if ($old) {
                $prior = (int) (json_decode($old->payload, true)['nextrun'] ?? 0);
                if ($prior > 0 && $prior !== (int) $task->nextrun) $previous[] = $prior;
            }
            DB::table('native_task_deliveries')->updateOrInsert(['task_id' => $task->id], [
                'display_id' => $task->display_id, 'workstation_id' => $station->id,
                'revision' => $old ? $old->revision + 1 : 1, 'fingerprint' => $fingerprint,
                'payload' => json_encode($payload), 'superseded_next_runs' => json_encode(array_values(array_unique($previous))),
                'deleted' => (bool) $task->deleted, 'attempts' => 0, 'last_sent_at' => null, 'observed_at' => null,
                'created_at' => $old?->created_at ?? now(), 'updated_at' => now(),
            ]);
        }
    }

    public function payload(Task $task): array
    {
        $payload = ['displayId' => $task->display->client_id, 'deleted' => (int) (bool) $task->deleted];
        foreach (self::DEFINITION as $field) $payload[$field] = $task->$field;
        // PerfectLum 4.1.20 requires a JSON boolean; native verification rejected 1 and string true.
        $payload['disabled'] = (bool) $task->disabled;
        // Both Qt clients use QJsonValue::toBool here. Integer 1 becomes false,
        // which changes recurrence and prevents an otherwise matching receipt.
        $payload['nthflag'] = (bool) $task->nthflag;
        foreach (['status', 'nextrun', 'lastrun'] as $field) $payload[$field] = (int) $task->$field;
        if ($task->disabled) $payload['nextrun'] = 0;
        if (strtolower(trim((string) $task->display->workstation?->app)) !== 'perfectchroma') {
            // Qt V2 recalculates Once schedules unless a completed row is stopped explicitly.
            if ((int) $task->schtype === \App\Models\ScheduleType::ONCE && (int) $task->nextrun === 0 && (int) $task->lastrun > 0) {
                $payload['disabled'] = true;
            }
            if ($payload['disabled']) $payload['nextrun'] = 0;
            if ((int) $task->lastrun > 0) {
                $zone = $task->display->workstation?->workgroup?->facility?->timezone ?: 'UTC';
                $payload['lastrun'] = (int) $task->lastrun + \Carbon\Carbon::createFromTimestampUTC((int) $task->lastrun)->setTimezone($zone)->offset;
            }
        }
        $payload[$task->client_id ? 'taskId' : 'serverTaskId'] = (int) ($task->client_id ?: $task->id);
        return $payload;
    }

    public function tombstone(int $taskId, int $displayId): ?array
    {
        $row = DB::table('native_task_deliveries')->where('task_id', $taskId)->where('display_id', $displayId)->where('deleted', 1)->first();
        if (!$row) return null;
        $payload = json_decode($row->payload, true);
        return $this->clientDeleteHasNewOwner($row, $payload) ? null : $payload;
    }

    public function replacingClientTask(int $displayId, int $clientId): bool
    {
        if ($clientId <= 0) return false;
        foreach (DB::table('native_task_deliveries')->where('display_id', $displayId)->whereNull('observed_at')->get(['payload']) as $receipt) {
            $reset = json_decode($receipt->payload, true)['_reset'] ?? [];
            if ((int) ($reset['taskId'] ?? 0) === $clientId) return true;
        }
        return false;
    }

    public function acceptClientDeletion(Task $task, array $report): bool
    {
        if (!$this->isClientOwnedReport($task, $report) || $task->deleted || (int) $task->sync !== 1) return false;
        $receipt = DB::table('native_task_deliveries')->where('task_id', $task->id)->first();
        if ($receipt && ($receipt->deleted || !$receipt->observed_at)) return false;

        // A PC can edit the schedule and then delete it before its next sync.
        // The reported type still has to match the existing task.
        if (!$this->same('type', $report['type'] ?? null, $task->type)) return false;

        DB::table('tasks')->where('id', $task->id)->update(['deleted' => 1, 'nextrun' => 0]);
        return true;
    }

    public function acceptsConfirmedClientEdit(Task $task, array $report): bool
    {
        if ((int) $task->sync !== 1 || $task->deleted || (string) ($report['type'] ?? '') !== (string) $task->type) return false;
        $changed = false;
        foreach (self::DEFINITION as $field) {
            if ($field !== 'disabled' && array_key_exists($field, $report) && !$this->same($field, $report[$field], $task->$field)) {
                $changed = true;
                break;
            }
        }
        if (!$changed || !$this->isClientOwnedReport($task, $report)) return false;

        $receipt = DB::table('native_task_deliveries')->where('task_id', $task->id)->first();
        if (!$receipt || $receipt->deleted || !$receipt->observed_at) return false;
        $superseded = json_decode($receipt->superseded_next_runs, true) ?: [];
        return !in_array((int) ($report['nextrun'] ?? 0), $superseded, true);
    }

    public function rememberClientEdit(Task $task, int $previousNextRun): void
    {
        $receipt = DB::table('native_task_deliveries')->where('task_id', $task->id)->first();
        $superseded = json_decode($receipt->superseded_next_runs, true) ?: [];
        if ($previousNextRun > 0 && $previousNextRun !== (int) $task->nextrun) $superseded[] = $previousNextRun;
        $payload = json_encode($this->payload($task));
        DB::table('native_task_deliveries')->where('task_id', $task->id)->update([
            'payload' => $payload,
            'fingerprint' => hash('sha256', $payload),
            'superseded_next_runs' => json_encode(array_values(array_unique($superseded))),
            'updated_at' => now(),
        ]);
    }

    private function isClientOwnedReport(Task $task, array $report): bool
    {
        $clientId = (string) ($report['taskId'] ?? '');
        if (!empty($report['serverTaskId']) || !ctype_digit($clientId) || (int) $clientId <= 0
            || (int) $clientId !== (int) $task->client_id || (int) ($task->getRawOriginal('serverTaskId') ?? 0) > 0) return false;

        $station = $task->display?->workstation;
        $facilityId = $station?->workgroup?->facility_id;
        if (!$facilityId) return false;
        $origin = app(TaskCreationOrigin::class)->forRows(collect([(object) [
            'id' => $task->id, 'display_id' => $task->display_id, 'ws_id' => $station->id, 'fac_id' => $facilityId,
        ]]))[$task->id]['key'];
        // Pre-ledger PC tasks retain taskId; a bound client_id alone is insufficient.
        return $origin === 'pc_client' || ($origin === 'unknown' && (int) $task->getRawOriginal('taskId') === (int) $clientId);
    }

    public function acceptEcho(Task $task, array $echo, bool $acceptActivationChange = false): bool
    {
        $receipt = DB::table('native_task_deliveries')->where('task_id', $task->id)->first();
        // Existing client-owned rows retain the legacy contract until edited on the web.
        if (!$receipt) return $this->bindLegacyIdentity($task, $echo);
        if ($receipt->deleted || $task->deleted) return false;
        $activationChange = $acceptActivationChange && $receipt->observed_at && (int) $task->sync === 1;

        $expected = json_decode($receipt->payload, true);
        // SQLite can reuse the deleted row's local ID during replacement.
        // Confirm its definition/runtime below; the ID alone is not a revision ACK.
        $matches = (int) ($echo['deleted'] ?? 0) === 0;
        foreach (self::DEFINITION as $field) {
            if ($activationChange && $field === 'disabled') continue;
            // A Once task has no recurrence. The observed native 4.1.27 echo
            // fills unused recurrence fields even when the web sent nulls.
            // Keep its actual type, pattern, start, activation and runtime checks.
            if ((int) ($expected['schtype'] ?? -1) === \App\Models\ScheduleType::ONCE
                && in_array($field, ['dayofmonth', 'daysofweek', 'everynday', 'everynweek', 'monthes', 'nthflag', 'weekofmonth'], true)) continue;
            if (array_key_exists($field, $echo) && !$this->same($field, $echo[$field], $expected[$field] ?? null)) $matches = false;
        }
        $next = array_key_exists('nextrun', $echo) ? (int) $echo['nextrun'] : null;
        $last = (int) ($echo['lastrun'] ?? $task->lastrun);
        if ((int) $task->schtype === \App\Models\ScheduleType::ONCE && (int) $task->nextrun === 0
            && (int) $task->lastrun > 0 && $next > 0) $matches = false;
        if ($last < (int) $task->lastrun) $matches = false;
        if (!$receipt->observed_at) {
            // Do not ACK an old compact echo merely because it has the same ID.
            $expectedNext = (int) ($expected['nextrun'] ?? 0);
            $superseded = json_decode($receipt->superseded_next_runs, true);
            $runtimeMatches = $next === $expectedNext;
            $postponed = !$task->disabled && $expectedNext > 0 && $next > $expectedNext && !in_array($next, $superseded, true);
            $ran = $last > (int) $task->lastrun && $expectedNext > 0
                && ($last >= $expectedNext || $this->completedCurrentOnce($task, $receipt, $echo, $last, $next));
            $matches = $matches && $receipt->last_sent_at && ($runtimeMatches || $postponed || $ran);
        } elseif ($next !== null && $next !== (int) $task->nextrun) {
            $superseded = json_decode($receipt->superseded_next_runs, true);
            if (!$activationChange && (in_array($next, $superseded, true) || ($last <= (int) $task->lastrun && $next < (int) $task->nextrun))) $matches = false;
            if ($task->disabled && $next !== 0 && !$activationChange) $matches = false;
        }
        if (!$matches) {
            // Retain the accepted runtime (including a valid postponed reminder)
            // when correcting a later stale echo.
            if ($receipt->observed_at) {
                $payload = $this->payload($task);
                DB::table('native_task_deliveries')->where('task_id', $task->id)->update([
                    'payload' => json_encode($payload), 'fingerprint' => hash('sha256', json_encode($payload)),
                    'observed_at' => null, 'updated_at' => now(),
                ]);
                DB::table('tasks')->where('id', $task->id)->update(['sync' => 0]);
            }
            return false;
        }
        if (!$this->bindLegacyIdentity($task, $echo)) return false;
        $observation = ['observed_at' => now(), 'updated_at' => now()];
        // A subsequent stop-only correction needs its own receipt, but cannot
        // erase an execution already observed on this authenticated native row.
        if (array_key_exists('lastrun', $echo) && $last > 0 && $last <= now()->timestamp + 300
            && (!$task->getRawOriginal('created_at') || $last >= \Carbon\Carbon::parse($task->getRawOriginal('created_at'), 'UTC')->timestamp)
            && $last >= (int) $receipt->last_observed_lastrun) {
            $observation['last_observed_lastrun'] = $last;
            $observation['execution_observed_at'] = now();
        }
        DB::table('native_task_deliveries')->where('task_id', $task->id)->update($observation);
        DB::table('tasks')->where('id', $task->id)->update(['sync' => 1]);
        return true;
    }

    private function completedCurrentOnce(Task $task, object $receipt, array $echo, int $last, ?int $next): bool
    {
        // Native scheduling uses the PC's wall clock, which may differ from the
        // facility timezone. An explicit Run also legitimately precedes due time.
        // Accept execution of this revision, never a display's seeded old result.
        if ((int) $task->schtype !== \App\Models\ScheduleType::ONCE || $task->disabled || $next !== 0
            || (int) ($echo['serverTaskId'] ?? 0) !== (int) $task->id || empty($echo['taskId'])
            || !$receipt->last_sent_at || $last <= 0 || $last > now()->timestamp + 300) return false;
        $revisionAt = max(
            \Carbon\Carbon::parse($task->getRawOriginal('created_at') ?: $receipt->created_at, 'UTC')->timestamp,
            \Carbon\Carbon::parse($task->getRawOriginal('updated_at') ?: $receipt->created_at, 'UTC')->timestamp
        );
        return $last >= $revisionAt;
    }

    public function stopExecutedOnce(Task $task): void
    {
        // A manual Run before the due minute can leave a positive nextrun in
        // native SQLite. Stop that same bound row after its validated execution
        // echo; do not create a new row or fabricate a measurement outcome.
        if ((int) $task->schtype !== \App\Models\ScheduleType::ONCE || !$task->client_id
            || (int) $task->nextrun <= 0 || (int) $task->lastrun <= 0) return;
        $receipt = DB::table('native_task_deliveries')->where('task_id', $task->id)->first();
        if (!$receipt?->execution_observed_at || (int) $receipt->last_observed_lastrun !== (int) $task->lastrun) return;
        DB::table('tasks')->where('id', $task->id)->update(['nextrun'=>0, 'sync'=>0]);
        $task->nextrun = 0; $task->sync = 0;
    }

    private function bindLegacyIdentity(Task $task, array $echo): bool
    {
        if ((int) ($echo['serverTaskId'] ?? 0) !== (int) $task->id || empty($echo['taskId'])) return true;
        $value = (string) $echo['taskId'];
        if (!ctype_digit($value) || (int) $value <= 0) return false;
        $id = (int) $value;
        if (($task->client_id && (int) $task->client_id !== $id) || Task::query()->where('display_id', $task->display_id)
            ->where('client_id', $id)->where('id', '!=', $task->id)->exists()) return false;
        if (!$task->client_id) {
            DB::table('tasks')->where('id', $task->id)->update(['client_id' => $id]);
            $task->client_id = $id;
        }
        return true;
    }

    public function pendingPayloads(Workstation $station): array
    {
        $out = [];
        $cutoff = \App\Support\PerfectLumStagingControls::cutoff($station);
        $receipts = DB::table('native_task_deliveries')->where('workstation_id', $station->id)->whereNull('observed_at')
            ->when($cutoff, fn ($query) => $query->whereExists(fn ($task) => $task->selectRaw('1')->from('tasks')
                ->whereColumn('tasks.id', 'native_task_deliveries.task_id')->where('tasks.created_at', '>=', $cutoff)))
            ->where(fn ($q) => $q->where('deleted', 0)->orWhere('updated_at', '>=', now()->subDays(7)))->get();
        foreach ($receipts as $receipt) {
            if (!\App\Support\IntegrationSafety::permitsTask((int) $receipt->task_id)) continue;
            if (!app(NativeDisplayProgram::class)->permitsDispatch((int) $receipt->task_id)) continue;
            $payload = json_decode($receipt->payload, true);
            // After reinstall, native local IDs can be reused. A replayed
            // client-only delete must not remove a different server task whose
            // matching echo has already established ownership of that local ID.
            if ($receipt->deleted && $this->clientDeleteHasNewOwner($receipt, $payload)) {
                continue;
            }
            if (isset($payload['_reset']) && !$this->clientDeleteHasNewOwner($receipt, $payload['_reset'])) $out[] = $payload['_reset'];
            unset($payload['_reset']);
            $out[] = $payload;
            DB::table('native_task_deliveries')->where('task_id', $receipt->task_id)->update([
                'last_sent_at' => now(), 'attempts' => $receipt->attempts + 1,
            ]);
            // These states mean sent-unconfirmed, never an execution ACK.
            app(RemoteActionService::class)->markLegacySent($receipt->task_id);
            app(NativeCalibrationScheduleService::class)->markSent($receipt->task_id);
            app(NativeDisplayProgram::class)->markSent($receipt->task_id);
            if ($receipt->deleted) DB::table('tasks')->where('id', $receipt->task_id)->where('deleted', 1)->delete();
        }
        return $out;
    }

    private function clientDeleteHasNewOwner(object $receipt, array $payload): bool
    {
        if (empty($payload['deleted']) || empty($payload['taskId']) || isset($payload['serverTaskId'])) return false;
        // UserScheduling.taskid is a database-wide SQLite primary key, including
        // rows for the workstation's other displays. Other workstations have
        // independent ID spaces and must not suppress this removal.
        return DB::table('tasks')->whereIn('display_id', fn ($q) => $q->select('id')->from('displays')
                ->where('workstation_id', $receipt->workstation_id)->whereNull('deleted_at')->where('is_deleted', 0))
            ->where('id', '!=', $receipt->task_id)->where('deleted', 0)->whereNull('deleted_at')
            ->where(function ($owner) use ($payload, $receipt) {
                // Managed policy rows bind client_id after a validated echo;
                // their legacy taskId/serverTaskId columns remain zero.
                $owner->where('client_id', (int) $payload['taskId'])
                    ->orWhere(fn ($legacy) => $legacy->where('taskId', (int) $payload['taskId'])
                        ->whereColumn('serverTaskId', 'id'))
                    // After a delivered deletion, SQLite may allocate that ID to
                    // a new server row before it sends its first compact echo.
                    // Defer the old deletion until the new identity is known.
                    ->orWhere(fn ($unknown) => $unknown->whereNull('client_id')
                        ->whereExists(fn ($sent) => $sent->selectRaw('1')->from('native_task_deliveries as owner_delivery')
                            ->whereColumn('owner_delivery.task_id', 'tasks.id')->where('owner_delivery.deleted', 0)
                            ->whereNotNull('owner_delivery.last_sent_at')
                            ->where('owner_delivery.created_at', '>=', $receipt->created_at)));
            })->exists();
    }

    private function same(string $field, mixed $a, mixed $b): bool
    {
        if ($field === 'startdate') return str_replace('.', '-', (string) $a) === str_replace('.', '-', (string) $b);
        if ($field === 'starttime') return substr((string) $a, 0, 5) === substr((string) $b, 0, 5);
        if (in_array($field, ['disabled', 'nthflag'], true)) return filter_var($a, FILTER_VALIDATE_BOOL) === filter_var($b, FILTER_VALIDATE_BOOL);
        return (string) ($a ?? '') === (string) ($b ?? '');
    }
}
