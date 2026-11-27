<?php

namespace App\Services\Operations;

use App\Models\ScheduleType;
use App\Models\Task;
use App\Models\Workstation;
use App\Support\PerfectLumStagingControls;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Publishes one legacy CALTASKS schedule per owned display, only after settings echo. */
final class NativeCalibrationScheduleService
{
    private const TYPES = [
        'once' => ScheduleType::ONCE, 'daily' => ScheduleType::DAILY,
        'weekly' => ScheduleType::WEEKLY, 'monthly' => ScheduleType::MONTHLY,
        'quarterly' => ScheduleType::QUARTERLY, 'semiannual' => ScheduleType::SEMIANNUAL,
        'annual' => ScheduleType::ANNUAL,
    ];

    public function __construct(private readonly NativePolicyResolver $resolver, private readonly EventRecorder $events)
    {
    }

    /** Caller holds the workstation row lock and an open transaction. */
    public function reconcileLocked(Workstation $station): void
    {
        $station->loadMissing('workgroup.facility');
        $facility = $station->workgroup?->facility;
        if ($facility && !app(FacilityQualityMode::class)->policy((int)$facility->id)) return;
        if (!$facility || $station->deleted_at || $station->workgroup->deleted_at || $facility->deleted_at) return;
        $effective = $this->resolver->effectiveForWorkstation($station, 'calibration');
        $plan = $effective['definition']['schedule'] ?? ['type' => 'none'];
        $target = DB::table('operations_native_targets')->where('workstation_id', $station->id)->where('kind', 'calibration')->first();
        $ready = $effective && $target && $target->state === 'matching'
            && (int) $target->policy_id === $effective['policy_id']
            && (int) $target->policy_version === $effective['version'];
        $displays = DB::table('displays')->where('workstation_id', $station->id)->whereNull('deleted_at')
            ->where('is_deleted', 0)->orderBy('id')->get(['id']);
        $activeIds = $displays->pluck('id')->all();
        $existing = DB::table('operations_native_schedule_targets')->where('workstation_id', $station->id)
            ->get()->keyBy('display_id');

        $cutoff = PerfectLumStagingControls::cutoff($station);
        foreach ($existing as $displayId => $row) {
            if ($cutoff && (string) $row->created_at < $cutoff) continue;
            if (!$effective || ($plan['type'] ?? 'none') === 'none' || !in_array((int) $displayId, $activeIds, true)) {
                $this->retire($row);
            }
        }
        if (!$effective || ($plan['type'] ?? 'none') === 'none') return;

        foreach ($displays as $display) {
            $row = $existing[$display->id] ?? null;
            if ($cutoff && $row && (string) $row->created_at < $cutoff) continue;
            if ($row && $row->state === 'conflict'
                && (int) $row->policy_id === $effective['policy_id']
                && (int) $row->policy_version === $effective['version']) continue;
            if (!$ready) {
                if ($row && $row->task_id) $this->pauseExisting($row);
                $this->saveTarget($station, (int) $display->id, $effective, $row?->task_id,
                    'waiting_settings', 'Waiting for client-reported matching calibration settings', $row?->sent_at);
                continue;
            }
            $timezone = $facility->timezone ?: 'UTC';
            try {
                $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $plan['start_date'].' '.$plan['start_time'], $timezone);
                if (!$start || $start->format('Y-m-d H:i') !== $plan['start_date'].' '.$plan['start_time']) {
                    throw new \InvalidArgumentException('Invalid facility-local start time');
                }
            } catch (\Throwable) {
                $this->saveTarget($station, (int) $display->id, $effective, $row?->task_id,
                    'needs_reschedule', 'Start time is invalid in the facility timezone', $row?->sent_at);
                continue;
            }
            $task = $row && $row->task_id ? Task::query()->whereKey($row->task_id)->first() : null;
            if ($task && (int) $task->display_id !== (int) $display->id) {
                $this->saveTarget($station, (int) $display->id, $effective, $row->task_id,
                    'blocked', 'Managed task display ownership changed', $row->sent_at);
                continue;
            }
            $definition = $this->scheduleDefinition($plan, $start);
            $sameSchedule = $task && $this->matchesSchedule($task, $definition);
            $pausedDisabled = $row->paused_disabled ?? null;
            if ($sameSchedule && (int) $task->schtype === ScheduleType::ONCE
                && (int) $task->lastrun > 0 && (int) $task->nextrun === 0) {
                // A label/target revision does not request another execution.
                $this->saveTarget($station, (int) $display->id, $effective, (int) $task->id,
                    'completed', 'Previous one-time schedule completed; no new run requested', $row->sent_at, true);
                continue;
            }
            if ($sameSchedule && (int) $task->disabled && ($pausedDisabled === null || (bool) $pausedDisabled)) {
                $this->saveTarget($station, (int) $display->id, $effective, (int) $task->id,
                    'disabled', 'Client-disabled schedule retained', $row->sent_at, true);
                continue;
            }
            $sameConfiguredTask = $task && (int) $row->policy_id === $effective['policy_id']
                && (int) $row->policy_version === $effective['version']
                && !in_array($row->state, ['waiting_settings', 'needs_reschedule', 'blocked'], true)
                && !(int) $task->disabled && !(int) $task->deleted;
            // 'queued' has not crossed CALTASKS yet. A one-shot that becomes
            // past due while waiting must never be dispatched later as work now.
            if ($sameConfiguredTask && in_array($row->state, ['sent_unconfirmed', 'observed'], true)) continue;
            if ($sameConfiguredTask && $row->state === 'queued'
                && (int) $task->nextrun > now()->timestamp + 60
                && ($plan['type'] !== 'once' || $start->timestamp > now()->timestamp + 60)) continue;
            if ($plan['type'] === 'once' && $start->timestamp <= now()->timestamp + 60) {
                if ($row && $row->task_id) $this->disableExisting($row);
                $this->saveTarget($station, (int) $display->id, $effective, $row?->task_id,
                    'needs_reschedule', 'One-time start passed before settings were confirmed; choose a future time', $row?->sent_at);
                continue;
            }

            $created = !$task;
            if (!$task) {
                $task = new Task(['display_id' => $display->id, 'client_id' => null,
                    'created_at' => now()]);
            }
            $task->fill($definition);
            if ($created) $task->status = 0;
            $task->disabled = 0;
            $task->deleted = 0;
            $task->sync = 0;
            $task->updated_at = now();
            $task->save();
            // The old observer resolves timezone through a persisted task ID.
            // Recompute after insert, then verify its actual planned time.
            if ($created) $task->save();
            $task->refresh();
            if ((int) $task->nextrun <= now()->timestamp) {
                $task->disabled = 1;
                $task->sync = 0;
                $task->save();
                $this->saveTarget($station, (int) $display->id, $effective, (int) $task->id,
                    'needs_reschedule', 'The client schedule did not produce a future next run', $row?->sent_at);
                continue;
            }
            $this->saveTarget($station, (int) $display->id, $effective, (int) $task->id,
                'queued', 'Calibration schedule queued for PerfectLum sync; execution unconfirmed', $row?->sent_at, true);
            $this->events->record((int) $facility->id, null, 'system', $created ? 'policy.schedule_created' : 'policy.schedule_revised',
                'task', (int) $task->id, 'Native calibration schedule queued', [
                    'policy_id' => $effective['policy_id'], 'policy_version' => $effective['version'],
                    'workstation_id' => (int) $station->id, 'display_id' => (int) $display->id, 'task_id' => (int) $task->id]);
        }
    }

    public function markSent(int $taskId): void
    {
        DB::table('operations_native_schedule_targets')->where('task_id', $taskId)->update([
            'sent_at' => now(), 'state' => DB::raw("CASE WHEN state = 'queued' THEN 'sent_unconfirmed' WHEN state = 'retire_queued' THEN 'removal_unconfirmed' ELSE state END"),
            'updated_at' => now(),
        ]);
    }

    public function observe(int $taskId): void
    {
        $row = DB::table('operations_native_schedule_targets')->where('task_id', $taskId)->first();
        if (!$row || !in_array($row->state, ['queued', 'sent_unconfirmed', 'observed', 'completed'], true)) return;
        $task = Task::find($taskId);
        if (!$task || $task->deleted || $task->disabled || (int) $task->display_id !== (int) $row->display_id) return;
        $receipt = DB::table('native_task_deliveries')->where('task_id', $taskId)->first();
        if (!$receipt || !$receipt->observed_at) return;
        $completed = (int) $task->schtype === ScheduleType::ONCE && (int) $task->nextrun === 0
            && (int) $task->lastrun > 0 && DB::table('native_history_task_links')->where('task_id', $taskId)->exists();
        DB::table('operations_native_schedule_targets')->where('id', $row->id)->update([
            'state' => $completed ? 'completed' : 'observed',
            'reason' => $completed ? 'Calibration completed; report received' : 'Client reported matching schedule; execution unconfirmed',
            'updated_at' => now(),
        ]);
    }

    /** Caller holds the workstation lock after explicit operator confirmation. */
    public function reapplyLocked(Workstation $station): void
    {
        $effective = $this->resolver->effectiveForWorkstation($station, 'calibration');
        if (!$effective) return;
        $rows = DB::table('operations_native_schedule_targets')->where('workstation_id', $station->id)
            ->where('policy_id', $effective['policy_id'])->where('policy_version', $effective['version'])
            ->where('state', 'conflict')
            ->when(PerfectLumStagingControls::cutoff($station), fn ($query, $cutoff) => $query
                ->where('created_at', '>=', $cutoff))->get();
        foreach ($rows as $row) {
            if ($row->task_id) $this->disableExisting($row);
            DB::table('operations_native_schedule_targets')->where('id', $row->id)->update([
                'state' => 'waiting_settings', 'reason' => 'Operator requested reapply; waiting for matching settings',
                'paused_disabled' => false, 'updated_at' => now(),
            ]);
        }
    }

    private function pauseExisting(object $row): void
    {
        $task = Task::find($row->task_id);
        if (!$task || $task->deleted || (int) $task->display_id !== (int) $row->display_id) return;
        if ((int) $task->schtype === ScheduleType::ONCE && (int) $task->nextrun === 0 && (int) $task->lastrun > 0) return;
        if (($row->paused_disabled ?? null) === null) {
            DB::table('operations_native_schedule_targets')->where('id', $row->id)->update(['paused_disabled' => (bool) $task->disabled]);
        }
        $this->disableExisting($row);
    }

    private function scheduleDefinition(array $plan, CarbonImmutable $start): array
    {
        return [
            'type' => 'cal', 'testpattern' => 'SMPTE', 'schtype' => self::TYPES[$plan['type']],
            'startdate' => $start->format('Y.m.d'), 'starttime' => $start->format('H:i'),
            'daysofweek' => $plan['type'] === 'weekly' ? (string) $plan['day_of_week'] : ($plan['type'] === 'daily' ? '1;2;3;4;5;6;7' : null),
            'dayofmonth' => $plan['type'] === 'monthly' ? (int) $plan['day_of_month'] : null,
            'nthflag' => in_array($plan['type'], ['daily', 'monthly'], true) ? 1 : 0,
            'everynweek' => $plan['type'] === 'weekly' ? 1 : null, 'everynday' => null,
            'monthes' => $plan['type'] === 'monthly' ? '1;2;3;4;5;6;7;8;9;10;11;12' : null,
            'weekofmonth' => null,
        ];
    }

    private function matchesSchedule(Task $task, array $definition): bool
    {
        foreach ($definition as $name => $value) {
            $stored = $task->getRawOriginal($name);
            if ($name === 'startdate') $stored = str_replace('-', '.', (string) $stored);
            if ($name === 'starttime') $stored = substr((string) $stored, 0, 5);
            if ((string) ($stored ?? '') !== (string) ($value ?? '')) return false;
        }
        return true;
    }

    private function disableExisting(object $row): void
    {
        $task = Task::query()->whereKey($row->task_id)->first();
        if (!$task || (int) $task->display_id !== (int) $row->display_id || (int) $task->deleted) return;
        if (!(int) $task->disabled || (int) $task->sync !== 0) {
            $task->disabled = 1;
            $task->sync = 0;
            $task->updated_at = now();
            $task->save();
        }
    }

    private function retire(object $row): void
    {
        if (in_array($row->state, ['released', 'removal_unconfirmed', 'retire_queued'], true)) return;
        $task = $row->task_id ? Task::query()->whereKey($row->task_id)->first() : null;
        if ($task && (int) $task->display_id === (int) $row->display_id) {
            if (!$row->sent_at) {
                DB::table('tasks')->where('id', $task->id)->delete();
                DB::table('operations_native_schedule_targets')->where('id', $row->id)->update([
                    'task_id' => null, 'state' => 'released', 'reason' => 'Undelivered schedule removed', 'updated_at' => now(),
                ]);
                return;
            }
            $task->deleted = 1;
            $task->disabled = 1;
            $task->sync = 0;
            $task->updated_at = now();
            $task->save();
        }
        DB::table('operations_native_schedule_targets')->where('id', $row->id)->update([
            'state' => $row->sent_at ? 'retire_queued' : 'released',
            'reason' => $row->sent_at ? 'Removal queued; prior client execution cannot be ruled out' : 'No active schedule',
            'updated_at' => now(),
        ]);
    }

    private function saveTarget(Workstation $station, int $displayId, array $effective, ?int $taskId,
        string $state, string $reason, ?string $sentAt, bool $clearPause = false): void
    {
        DB::table('operations_native_schedule_targets')->updateOrInsert([
            'workstation_id' => $station->id, 'display_id' => $displayId,
        ], [
            'facility_id' => (int) $station->workgroup->facility_id,
            'policy_id' => $effective['policy_id'], 'policy_version' => $effective['version'],
            'task_id' => $taskId, 'state' => $state, 'reason' => mb_substr($reason, 0, 240),
            'sent_at' => $sentAt, 'created_at' => now(), 'updated_at' => now(),
            ...($clearPause ? ['paused_disabled' => null] : []),
        ]);
    }
}
