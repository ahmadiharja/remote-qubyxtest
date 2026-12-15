<?php

namespace App\Services\Operations;

use App\Models\Display;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/** Display-level operational status; result, schedule, and connectivity stay independent. */
final class QaStatusService
{
    private ?array $warmTasks = null;
    private ?array $warmNativeTargets = null;
    private array $statusCache = [];
    private ?array $warmSchedulerQa = null;
    private ?array $warmPrograms = null;

    public function __construct(private readonly PolicyResolver $policies, private readonly NativePolicyResolver $nativePolicies)
    {
    }

    public function warm(Collection $displays): void
    {
        $this->statusCache = [];
        $this->policies->warm($displays);
        $this->nativePolicies->warm($displays->map(fn ($display) => $display->workstation)->filter()->unique('id')->values());
        $ids = $displays->pluck('id')->all();
        $this->warmSchedulerQa = app(NativeQaEvidence::class)->forDisplays($displays);
        $this->warmPrograms = app(NativeProgramEvidence::class)->forDisplays($displays);
        $stationIds = $displays->pluck('workstation_id')->filter()->unique()->all();
        $this->warmTasks = [];
        $this->warmNativeTargets = [];
        if (!$ids) {
            return;
        }
        $tasks = DB::table('qa_tasks')->whereIn('display_id', $ids)->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('deleted')->orWhere('deleted', 0))
            ->get(['id', 'display_id', 'name', 'taskStatus', 'lastrundate', 'nextdate']);
        foreach ($tasks as $task) {
            $this->warmTasks[$task->display_id][] = $task;
        }
        if ($stationIds) {
            foreach (DB::table('operations_native_targets')->whereIn('workstation_id', $stationIds)
                ->where('kind', 'qa')->get() as $target) {
                $this->warmNativeTargets[$target->workstation_id] = $target;
            }
        }
    }

    public function forDisplay(Display $display): array
    {
        if (isset($this->statusCache[$display->id])) {
            return $this->statusCache[$display->id];
        }
        $display->loadMissing('workstation.workgroup.facility');
        $facility = $display->workstation?->workgroup?->facility;
        $timezone = $facility?->timezone ?: 'UTC';
        try {
            $todayStart = CarbonImmutable::now($timezone)->startOfDay()->getTimestamp();
            $tomorrowStart = CarbonImmutable::now($timezone)->addDay()->startOfDay()->getTimestamp();
        } catch (\Throwable) {
            $timezone = 'UTC';
            $todayStart = CarbonImmutable::now('UTC')->startOfDay()->getTimestamp();
            $tomorrowStart = CarbonImmutable::now('UTC')->addDay()->startOfDay()->getTimestamp();
        }

        $use = $this->policies->clinicalUse($display);
        $tasks = $this->warmTasks !== null ? collect($this->warmTasks[$display->id] ?? []) : DB::table('qa_tasks')
            ->where('display_id', $display->id)
            ->whereNull('deleted_at')
            ->where(function ($query) {
                $query->whereNull('deleted')->orWhere('deleted', 0);
            })
            ->get(['id', 'name', 'taskStatus', 'lastrundate', 'nextdate']);

        $schedulerQa = ($this->warmSchedulerQa ?? app(NativeQaEvidence::class)->forDisplays(collect([$display])))[$display->id] ?? [];
        $program = ($this->warmPrograms ?? app(NativeProgramEvidence::class)->forDisplays(collect([$display])))[$display->id] ?? null;
        // Keep independent reports visible without giving them program credit.
        $standaloneReports = [];
        $creditedIds = array_column($program['evidence'] ?? [], 'id');
        foreach ($program['scored_types'] ?? [] as $type) {
            $report = $schedulerQa[$type]['evidence'] ?? null;
            if ($report && !in_array($report['id'], $creditedIds, true)) {
                $standaloneReports[] = $report;
            }
            unset($schedulerQa[$type]);
        }
        usort($standaloneReports, fn ($a, $b) => $b['observed_at'] <=> $a['observed_at'] ?: $b['id'] <=> $a['id']);
        $schedulerEvidence = array_column($schedulerQa, 'evidence');
        $schedule = 'no_schedule';
        $nextDue = null;
        $nextCheck = null;
        if ($use === 'nonclinical') {
            $schedule = 'not_applicable';
        } else {
            foreach ($tasks as $task) {
                $due = filter_var($task->nextdate, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967294]]);
                if ($due === false || $due === null) {
                    continue;
                }
                $nextDue = $nextDue === null ? (int) $due : min($nextDue, (int) $due);
            }
            foreach ($program['due'] ?? [] as $due) $nextDue = $nextDue === null ? $due : min($nextDue, $due);
            foreach ($schedulerQa as $type => $check) {
                if (isset($check['due']) && ($nextDue === null || $check['due'] < $nextDue)) {
                    $nextDue = $check['due'];
                    $nextCheck = ['name' => NativeDisplayProgram::TASKS[$type], 'frequency' => $check['frequency'], 'task_id' => $check['task_id']];
                }
            }
            if ($nextDue !== null) {
                $overdue = $nextCheck ? $nextDue <= now()->timestamp : $nextDue < $todayStart;
                $schedule = $overdue ? 'overdue' : ($nextDue < $tomorrowStart ? 'due_today' : 'on_time');
            }
        }

        $nativePolicy = $display->workstation
            ? $this->nativePolicies->effectiveForWorkstation($display->workstation, 'qa') : null;
        $policy = $nativePolicy ? null : $this->policies->effectiveForDisplay($display, 'qa');
        $legacyEvidence = [];
        $legacyIncomplete = false;
        foreach ($tasks as $task) {
            $lastRun = $this->legacyRunTimestamp($task->lastrundate);
            if ($lastRun === null) {
                $legacyIncomplete = true;
                continue;
            }
            $status = filter_var($task->taskStatus, FILTER_VALIDATE_INT);
            $legacyEvidence[] = [
                'source' => 'legacy_qa_task', 'id' => (int) $task->id,
                'result' => match ($status) { 0 => 'pass', 1 => 'failed', 2 => 'run_error', default => 'unknown' },
                'observed_at' => (int) $lastRun, 'name' => $task->name,
            ];
        }
        usort($legacyEvidence, fn ($a, $b) => $b['observed_at'] <=> $a['observed_at'] ?: $b['id'] <=> $a['id']);
        $legacyResults = array_column($legacyEvidence, 'result');
        $legacyResult = $this->aggregateResult($legacyResults, $legacyIncomplete || $legacyEvidence === [], $use);
        $legacyLatest = $this->representativeEvidence($legacyEvidence, $legacyResult);

        $evidence = array_merge($legacyEvidence, $schedulerEvidence);
        foreach ($program['evidence'] ?? [] as $item) $evidence[] = $item;
        $evidence = collect($evidence)->unique(fn ($item) => $item['source'].':'.$item['id'])->values()->all();
        usort($evidence, fn ($a, $b) => $b['observed_at'] <=> $a['observed_at'] ?: $b['id'] <=> $a['id']);
        $incomplete = $legacyIncomplete || count($schedulerEvidence) < count($schedulerQa)
            || ($program && count($program['evidence']) < $program['expected']);
        $result = $this->aggregateResult(array_column($evidence, 'result'), $incomplete || $evidence === [], $use);
        $latest = $this->representativeEvidence($evidence, $result);

        $expectedKeys = $policy ? array_column($policy['definition']['tests'] ?? [], 'key') : [];
        $policyApplication = 'none';
        if ($nativePolicy) {
            $nativeState = $this->warmNativeTargets !== null
                ? ($this->warmNativeTargets[$display->workstation_id] ?? null)
                : DB::table('operations_native_targets')->where('workstation_id', $display->workstation_id)
                    ->where('kind', 'qa')->first();
            if ($nativeState && ((int) $nativeState->policy_id !== (int) $nativePolicy['policy_id']
                || (int) $nativeState->policy_version !== (int) $nativePolicy['version'])) $nativeState = null;
            $policyApplication = match ($nativeState?->state) {
                'matching' => 'native_client_reported_matching',
                'queued' => 'native_queued',
                'sent' => 'native_sent_unconfirmed',
                'blocked', 'conflict' => 'native_blocked',
                default => 'native_pending',
            };
        } elseif ($policy) {
            $policyApplication = 'unsupported_by_current_client';
        }

        $lastConnected = $display->workstation?->getRawOriginal('last_connected');
        $connectedAt = $lastConnected ? CarbonImmutable::parse($lastConnected, 'UTC') : null;
        $connection = $connectedAt ? ($connectedAt->greaterThanOrEqualTo(now()->subMinutes(15)) ? 'recent' : 'stale') : 'unknown';

        return $this->statusCache[$display->id] = [
            'display_id' => (int) $display->id,
            'clinical_use' => $use,
            'result' => $result,
            'schedule' => $schedule,
            'connection' => $connection,
            'last_connected_at' => $connectedAt?->toIso8601String(),
            'next_due_at' => $nextDue ? CarbonImmutable::createFromTimestampUTC($nextDue)->setTimezone($timezone)->toIso8601String() : null,
            'next_check' => $nextCheck,
            'evidence' => $latest,
            'scheduler_checks' => $schedulerQa,
            'standalone_reports' => $standaloneReports,
            'evidence_count' => count($evidence),
            'expected_count' => $tasks->count() + count($schedulerQa) + ($program['expected'] ?? 0),
            'legacy_task_count' => $tasks->count(),
            'result_source' => $schedulerEvidence || !empty($program['evidence']) ? ($legacyEvidence ? 'mixed_native' : 'native_history') : 'legacy',
            'legacy_result' => $legacyResult,
            'legacy_evidence' => $legacyLatest,
            'policy_application' => $policyApplication,
            'policy_coverage' => 'unverified',
            'policy_expected_count' => count($expectedKeys),
            'effective_policy' => $nativePolicy ?? $policy,
            'effective_program' => $program['effective'] ?? null,
            'program_tasks' => $program['tasks'] ?? [],
            'program_completed' => ($program['completed'] ?? false) && $tasks->isEmpty() && !$schedulerQa,
        ];
    }

    private function aggregateResult(array $results, bool $incomplete, string $use): string
    {
        return match (true) {
            $use === 'nonclinical' => 'not_applicable',
            in_array('failed', $results, true) => 'failed',
            in_array('run_error', $results, true) => 'run_error',
            in_array('unknown', $results, true), count(array_diff($results, ['pass'])) > 0, $incomplete => 'no_result',
            default => 'pass',
        };
    }

    private function representativeEvidence(array $evidence, string $result): ?array
    {
        return in_array($result, ['failed', 'run_error'], true)
            ? (collect($evidence)->firstWhere('result', $result) ?? ($evidence[0] ?? null))
            : ($evidence[0] ?? null);
    }

    private function legacyRunTimestamp(mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        $epoch = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($epoch !== false) {
            return (int) $epoch;
        }
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}:\d{2})?\z/', (string) $raw)) {
            return null;
        }
        try {
            $date = CarbonImmutable::parse((string) $raw, 'UTC');
            return $date->year >= 1970 && $date->format(strlen((string) $raw) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s') === str_replace('T', ' ', (string) $raw)
                ? $date->getTimestamp() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
