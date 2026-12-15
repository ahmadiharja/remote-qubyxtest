<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Support\DisplayConnectionStatus;
use Illuminate\Support\Collection;

/** One row per authorized display, shared by the status page and dashboard drill-downs. */
final class QaOverviewRows
{
    public function __construct(
        private readonly QaStatusService $status,
        private readonly DisplayConnectionStatus $connections,
    ) {}

    public function forDisplays(Collection $displays): Collection
    {
        if ($displays->isEmpty()) return collect();

        $this->status->warm($displays);
        $connections = $this->connections->forInventoryRows($displays->map(fn (Display $display) => [
            'id' => $display->id,
            'workstation_id' => $display->workstation_id,
            'ws_last_connected' => $display->workstation?->getRawOriginal('last_connected'),
            'connected' => $display->getRawOriginal('connected'),
        ]));

        return $displays->map(fn (Display $display) => [
            'display' => $display,
            'status' => $this->status->forDisplay($display),
            'connection' => $connections[$display->id],
        ]);
    }

    public static function resultLabel(array $status): string
    {
        return match ($status['result']) {
            'pass' => 'Passed',
            'failed' => 'Failed',
            'run_error' => 'Run error',
            'not_applicable' => 'Not applicable',
            default => self::notTested($status) ? 'Not tested' : 'Incomplete',
        };
    }

    public static function scheduleLabel(array $status): string
    {
        return match ($status['schedule']) {
            'overdue' => 'Overdue',
            'due_today' => 'Due today',
            'on_time' => 'On time',
            'not_applicable' => 'Not applicable',
            default => !empty($status['program_completed']) ? 'Program completed' : 'No schedule',
        };
    }

    private static function notTested(array $status): bool
    {
        return $status['result'] === 'no_result' && !$status['evidence_count'];
    }

    public function matches(array $row, string $filter): bool
    {
        $status = $row['status'];

        return match ($filter) {
            'issue' => in_array($status['result'], ['failed', 'run_error'], true),
            'not_tested' => self::notTested($status),
            'overdue' => $status['schedule'] === 'overdue',
            'offline' => $row['connection']['state'] === 'offline',
            'attention' => $this->matches($row, 'issue')
                || ($status['result'] === 'no_result' && $status['expected_count'] > 0)
                || in_array($status['schedule'], ['overdue', 'due_today'], true)
                || $row['connection']['state'] !== 'online'
                || $status['policy_application'] === 'native_blocked'
                || collect($status['program_tasks'] ?? [])->contains(fn ($task) =>
                    in_array($task['state'], ['blocked', 'conflict', 'needs_reschedule', 'web_override'], true)),
            default => $status['result'] === $filter,
        };
    }

    public function counts(Collection $rows): array
    {
        $counts = ['total' => $rows->count()];
        foreach (['pass', 'failed', 'run_error', 'issue', 'no_result', 'not_tested', 'not_applicable', 'overdue', 'offline', 'attention'] as $filter) {
            $counts[$filter] = $rows->filter(fn ($row) => $this->matches($row, $filter))->count();
        }
        return $counts;
    }
}
