<?php

namespace App\Services\Operations;

use Carbon\CarbonImmutable;

/** Read-only UI states: delivery, schedule and last outcome are independent. */
final class TaskSyncPresentation
{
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
        $onceComplete = !$qa && (int) ($row->schedule_type_id ?? $row->schtype ?? -1) === \App\Models\ScheduleType::ONCE
            && $last && (!$next || $last >= $next);
        if ($onceComplete) $next = null;
        $activationKnown = $qa || (bool) ($row->activation_known ?? true);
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
        $startup = !$qa && (int) ($row->schedule_type_id ?? $row->schtype ?? -1) === \App\Models\ScheduleType::STARTUP;
        $activation = !$activationKnown ? $state('unknown', 'Enabled state not reported', 'neutral')
            : ($disabled ? $state('disabled', 'Disabled', 'neutral') : $state('enabled', 'Enabled', 'info'));
        // A reported reminder is evidence of its date, not of the Enable Task checkbox.
        $schedule = !$activationKnown ? $state('activation_unknown', $startup ? 'Client start-up' : ($next ? 'Next run reported' : 'Next run not reported'), 'neutral')
            : ($disabled ? $state('disabled', 'Disabled', 'neutral')
            : ($startup ? $state('startup', 'At client start-up', 'info')
            : (!$next ? $state('none', $last ? 'No next run' : 'Not reported', 'neutral')
            : ($next <= now()->timestamp ? $state('due', 'Due', 'danger') : $state('scheduled', 'Scheduled', 'neutral')))));
        $lastLabel = self::time($last, $tz, true);
        if ($inheritedResult) $lastLabel = null;
        if ($last && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($row->lastrun ?? ''))) {
            $lastLabel = CarbonImmutable::createFromTimestampUTC($last)->setTimezone($tz)->format('d M Y').' · time not reported';
        }
        return [
            'delivery' => $delivery, 'execution' => $execution, 'schedule' => $schedule,
            'lastRun' => $lastLabel, 'nextRun' => (!$activationKnown || !$disabled) ? self::time($next, $tz, true) : null,
            'activation' => $activation, 'atStartup' => $startup,
            'activationKnown' => $activationKnown,
            'executionNote' => $inheritedResult ? 'The client supplied a previous display result; this schedule has not reported its own execution.' : null,
            'activationNote' => $activationKnown ? null : 'The client did not report whether Enable Task is on or off. A reported next run does not confirm that the task is enabled.',
            'timezone' => $tz,
        ];
    }
}
