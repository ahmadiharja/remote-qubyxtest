<?php

namespace App\Services\Operations;

use App\Models\ScheduleType;
use App\Models\Workstation;
use App\Support\PerfectLumClient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/** Read-only UI states: delivery, schedule and last outcome are independent. */
final class TaskSyncPresentation
{
    // Allow for measurement and the next client sync. CALTASKS has no start event.
    private const RESULT_WINDOW_SECONDS = 20 * 60;

    public static function markPerfectLum(Collection $rows): void
    {
        $ids = $rows->pluck('ws_id')->filter()->unique();
        if ($ids->isEmpty() || !Schema::hasColumn('workstations', 'app')) return;

        $stations = Workstation::query()->whereKey($ids->all());
        PerfectLumClient::workstations($stations);
        $lum = $stations->pluck('id')->flip();
        foreach ($rows as $row) {
            $row->perfectlum = $lum->has($row->ws_id ?? null);
        }
    }

    public static function isMeasurement(object $row): bool
    {
        return !empty($row->perfectlum) && ($row->record_type ?? 'task') === 'task'
            && in_array($row->task_type_key ?? $row->type ?? '', ['cal', 'awl', 'con', 'vwl'], true);
    }

    public static function awaitingResult(object $row, int $due, int $now): bool
    {
        return self::isMeasurement($row) && $due > 0 && $due <= $now && $now < $due + self::RESULT_WINDOW_SECONDS
            && !empty($row->delivery_observed_at) && (int) ($row->sync ?? 0) === 1
            && ($row->activation_known ?? true) && empty($row->disabled) && empty($row->deleted) && empty($row->deleted_at)
            && (int) ($row->schedule_type_id ?? $row->schtype ?? -1) !== ScheduleType::STARTUP
            && !self::completedOnce($row);
    }

    public static function timezone(?string $value): string
    {
        try { new \DateTimeZone($value ?: 'UTC'); return $value ?: 'UTC'; }
        catch (\Throwable) { return 'UTC'; }
    }

    public static function timestamp($value, string $timezone = 'UTC'): ?int
    {
        if ($value === null || $value === '' || $value === '0000-00-00') return null;
        if (is_numeric($value)) return (int) $value > 0 && (int) $value < 4294967295 ? (int) $value : null;
        try { return CarbonImmutable::parse($value, $timezone)->timestamp; } catch (\Throwable) { return null; }
    }

    public static function time($value, string $timezone, bool $epoch = false): ?string
    {
        $ts = $epoch ? self::timestamp($value, $timezone) : self::timestamp($value, 'UTC');
        return $ts ? CarbonImmutable::createFromTimestampUTC($ts)->setTimezone(\App\Support\ViewerClock::timezone($timezone))->format('d M Y, H:i') : null;
    }

    /** A previous result cannot close a later reminder, even for a Once task. */
    public static function completedOnce(object $row): bool
    {
        if (($row->record_type ?? 'task') !== 'task'
            || (int) ($row->schedule_type_id ?? $row->schtype ?? -1) !== ScheduleType::ONCE) {
            return false;
        }
        $last = self::timestamp($row->lastrun ?? null);
        $next = self::timestamp($row->nextrun ?? null);

        return $last && (!$next || $last >= $next);
    }

    /** Only the first occurrence can fall back to the configured start time. */
    public static function pendingTimestamp(object $row, ?string $facilityTimezone = null): ?int
    {
        if (!($row->activation_known ?? true) || !empty($row->disabled) || !empty($row->deleted)
            || !empty($row->deleted_at)) return null;

        $next = self::timestamp($row->nextrun ?? $row->nextdate ?? $row->due_at ?? null);
        if (($row->record_type ?? 'task') === 'qa_task') return $next;
        if ((int) ($row->schedule_type_id ?? $row->schtype ?? -1) === ScheduleType::STARTUP
            || self::completedOnce($row)) return null;
        if ($next || !empty($row->lastrun) || !empty($row->nextrun)) return $next;

        $date = str_replace('.', '-', trim((string) ($row->startdate ?? '')));
        $time = substr(trim((string) ($row->starttime ?? '')), 0, 5);
        if (!$date || !$time) return null;
        try {
            $tz = self::timezone($facilityTimezone ?: ($row->fac_timezone ?? null));
            $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', "$date $time", $tz);
            return $start && $start->format('Y-m-d H:i') === "$date $time" ? self::timestamp($start->timestamp) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function states(object $row): array
    {
        $sourceTz = self::timezone($row->fac_timezone ?? null);
        $tz = \App\Support\ViewerClock::timezone($sourceTz);
        $last = self::timestamp($row->lastrun ?? null, $sourceTz);
        $next = self::timestamp($row->nextrun ?? null);
        $disabled = (bool) ($row->disabled ?? false);
        $sync = (int) ($row->sync ?? 0) === 1;
        // An observed older delivery does not confirm a newly queued edit.
        $sent = empty($row->delivery_observed_at) ? ($row->delivery_sent_at ?? null) : null;
        $qa = ($row->record_type ?? 'task') === 'qa_task';
        $registered = self::timestamp($row->created_at ?? null, 'UTC');
        // Native clients seed a newly scheduled row with the display's previous
        // result. Preserve that protocol timestamp without crediting a new run.
        $inheritedResult = !$qa && $last && $next && $next > $last && $registered && $last < $registered;
        $onceComplete = self::completedOnce($row);
        $activationKnown = $qa || (bool) ($row->activation_known ?? true);
        if ($activationKnown) $next = self::pendingTimestamp($row, $sourceTz);
        elseif ($onceComplete) $next = null;
        $state = static fn ($key, $label, $tone) => compact('key', 'label', 'tone');
        $delivery = $sync
            ? (($qa || !empty($row->delivery_observed_at)) ? $state('reported', 'Client reported', 'info') : $state('no_pending', 'No pending changes', 'neutral'))
            : ($sent ? $state('sent', 'Sent · awaiting confirmation', 'warning') : $state('pending', 'Awaiting sync', 'neutral'));
        if ($qa && !$sync) $delivery = $state('unknown', 'Not confirmed', 'neutral');
        $execution = (!$last || $inheritedResult) ? $state('not_run', 'Not run', 'neutral') : match ((int) ($row->status ?? -1)) {
            0 => $state('completed', 'Completed', 'success'),
            1 => $state('failed', 'Failed', 'danger'),
            2 => $state('error', 'Run error', 'danger'),
            default => $state('unknown', 'Result unknown', 'neutral'),
        };
        $startup = !$qa && (int) ($row->schedule_type_id ?? $row->schtype ?? -1) === ScheduleType::STARTUP;
        $activation = !$activationKnown ? $state('unknown', 'Enabled state not reported', 'neutral')
            : ($disabled ? $state('disabled', 'Disabled', 'neutral') : $state('enabled', 'Enabled', 'info'));
        // A reported reminder is evidence of its date, not of the Enable Task checkbox.
        $schedule = !$activationKnown ? $state('activation_unknown', $startup ? 'Client start-up' : ($next ? 'Next run reported' : 'Next run not reported'), 'neutral')
            : ($disabled ? $state('disabled', 'Disabled', 'neutral')
            : ($startup ? $state('startup', 'At client start-up', 'info')
            : (!$next ? $state('none', $last ? 'No next run' : 'Not reported', 'neutral')
            : ($next <= now()->timestamp ? $state('due', 'Overdue', 'danger') : $state('scheduled', 'Scheduled', 'neutral')))));
        $awaiting = $schedule['key'] === 'due' && self::awaitingResult($row, $next, now()->timestamp);
        if ($awaiting) $schedule = $state('awaiting', 'Awaiting result', 'info');
        $lastLabel = self::time($last, $tz, true);
        if ($inheritedResult) $lastLabel = null;
        if ($last && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($row->lastrun ?? ''))) {
            $lastLabel = CarbonImmutable::createFromTimestampUTC($last)->setTimezone($tz)->format('d M Y').' · time not reported';
        }
        $note = $inheritedResult ? 'The client supplied a previous display result; this schedule has not reported its own execution.' : null;
        if ($awaiting) {
            $until = self::time($next + self::RESULT_WINDOW_SECONDS, $tz, true);
            $note = "The client received this task. Measurement progress is unavailable. If no result arrives by $until ($tz), the task will show as overdue.";
        }
        return [
            // The table shows one current state. Delivery and previous results remain in details.
            'current' => $onceComplete ? $execution : (!$activationKnown ? $activation : $schedule),
            'delivery' => $delivery, 'execution' => $execution, 'schedule' => $schedule,
            'lastRun' => $lastLabel, 'nextRun' => (!$activationKnown || !$disabled) ? self::time($next, $tz, true) : null,
            'activation' => $activation, 'atStartup' => $startup,
            'activationKnown' => $activationKnown,
            'executionNote' => $note,
            'activationNote' => $activationKnown ? null : 'The client did not report whether Enable Task is on or off. A reported next run does not confirm that the task is enabled.',
            'timezone' => $tz,
        ];
    }
}
