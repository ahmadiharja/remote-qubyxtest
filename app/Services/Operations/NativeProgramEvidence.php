<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\ScheduleType;
use App\Support\ViewerClock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Read-only, scoped evidence for the currently assigned display QA revision. */
final class NativeProgramEvidence
{
    public function forDisplays(Collection $displays): array
    {
        if (!config('native_policy.programs_enabled') || $displays->isEmpty()) return [];
        $displays->each(fn (Display $d) => $d->loadMissing('workstation.workgroup.facility'));
        $displays = $displays->filter(function (Display $d) {
            $w = $d->workstation; $g = $w?->workgroup; $f = $g?->facility;
            return $w && $g && $f && strcasecmp((string) $w->app, 'PerfectLum') === 0
                && (int) $d->active === 1 && !$d->deleted_at && !$d->is_deleted && !$w->deleted_at && !$g->deleted_at && !$f->deleted_at;
        })->keyBy('id');
        if ($displays->isEmpty()) return [];
        $ids = $displays->keys()->all();
        $facilities = $displays->map(fn ($d) => $d->workstation->workgroup->facility_id)->unique()->values();
        $uses = DB::table('operations_display_uses')->whereIn('display_id', $ids)->get()->keyBy('display_id');
        $assignments = DB::table('operations_native_program_assignments as a')
            ->join('operations_native_programs as p', fn ($q) => $q->on('p.id', '=', 'a.program_id')
                ->on('p.facility_id', '=', 'a.facility_id')->on('p.kind', '=', 'a.kind'))
            ->join('operations_native_program_revisions as r', fn ($q) => $q->on('r.program_id', '=', 'a.program_id')->on('r.version', '=', 'a.version'))
            ->whereIn('a.facility_id', $facilities)->where('a.kind', 'qa')
            ->get(['a.*', 'p.name', 'r.definition'])->groupBy('facility_id');
        $targets = DB::table('operations_native_program_targets')->whereIn('display_id', $ids)
            ->whereIn('facility_id', $facilities)->get()->groupBy('display_id');
        $taskIds = $targets->flatten(1)->pluck('task_id')->filter()->unique()->values();
        $tasks = $taskIds->isEmpty() ? collect() : DB::table('tasks')->whereIn('id', $taskIds)
            ->whereIn('display_id', $ids)->where('deleted', 0)->whereNull('deleted_at')->get()->keyBy('id');
        $receipts = $taskIds->isEmpty() ? collect() : DB::table('native_task_deliveries')->whereIn('task_id', $taskIds)
            ->get(['task_id', 'display_id', 'workstation_id', 'observed_at'])->keyBy('task_id');
        $histories = $this->latestHistories($tasks, $displays);
        $result = [];
        foreach ($displays as $display) {
            $facility = $display->workstation->workgroup->facility_id;
            $useRow = $uses[$display->id] ?? null;
            $use = $useRow && (int) $useRow->facility_id === (int) $facility ? $useRow->clinical_use : 'unassigned';
            $effective = $this->effective($display, $use, $assignments[$facility] ?? collect());
            if (!$effective) continue;
            $rules = [];
            foreach (['*', $use] as $candidate) foreach ($effective['definition']['rules'] ?? [] as $rule) {
                if (($rule['use'] ?? null) === $candidate && isset(NativeDisplayProgram::TASKS[$rule['task'] ?? ''])
                    && !in_array($rule['task'], NativeDisplayProgram::CALIBRATION_TASKS, true)) $rules[$rule['task']] = $rule;
            }
            $evidence = []; $due = []; $states = []; $complete = $rules !== [];
            foreach ($rules as $type => $rule) {
                $target = ($targets[$display->id] ?? collect())->first(fn ($t) => $t->task_type === $type
                    && (int) $t->workstation_id === (int) $display->workstation_id
                    && (int) $t->facility_id === (int) $facility
                    && (int) $t->program_id === $effective['program_id'] && (int) $t->version === $effective['version']);
                $task = $target ? ($tasks[$target->task_id] ?? null) : null;
                if ($task && ((int) $task->display_id !== (int) $display->id || $task->type !== $type)) $task = null;
                $history = $task && $type !== 'dtp' ? ($histories[$task->id] ?? null) : null;
                if ($history) $evidence[] = $history + ['task_type' => $type, 'program_id' => $effective['program_id'], 'version' => $effective['version']];
                $receipt = $task ? ($receipts[$task->id] ?? null) : null;
                $received = $receipt && (int) $receipt->display_id === (int) $display->id
                    && (int) $receipt->workstation_id === (int) $display->workstation_id && $receipt->observed_at;
                if ($task && ($task->activation_known ?? true) && !$task->disabled && (int) $task->nextrun > 0) $due[] = (int) $task->nextrun;
                $complete = $complete && $task && !$task->disabled && (int) $task->schtype === ScheduleType::ONCE
                    && (int) $task->lastrun > 0 && (int) $task->nextrun === 0;
                $complete = $complete && ($type === 'dtp' || ($history && in_array($history['result'], ['pass', 'failed'], true)));
                $states[] = ['type' => $type, 'name' => NativeDisplayProgram::TASKS[$type], 'task_id' => $task?->id,
                    'state' => $target?->state ?? 'pending', 'received' => (bool) $received,
                    'result' => $type === 'dtp' ? 'unscored' : ($history['result'] ?? 'no_result'), 'history_id' => $history['id'] ?? null];
            }
            usort($evidence, fn ($a, $b) => $b['observed_at'] <=> $a['observed_at'] ?: $b['id'] <=> $a['id']);
            $scored = array_values(array_diff(array_keys($rules), ['dtp']));
            $result[$display->id] = ['effective' => $effective, 'scored_types' => $scored, 'expected' => count($scored),
                'evidence' => $evidence, 'due' => $due, 'completed' => (bool) $complete && $scored !== [], 'tasks' => $states];
        }
        return $result;
    }

    private function effective(Display $display, string $use, Collection $assignments): ?array
    {
        $scopes = ['display' => $display->id, 'workstation' => $display->workstation_id,
            'workgroup' => $display->workstation->workgroup_id, 'facility' => $display->workstation->workgroup->facility_id];
        foreach ($scopes as $scope => $id) foreach (array_unique([$use, '*']) as $candidate) {
            foreach ($assignments as $assignment) {
                if ($assignment->scope_type !== $scope || (int) $assignment->scope_id !== (int) $id || $assignment->clinical_use !== $candidate) continue;
                $definition = json_decode($assignment->definition, true);
                if (($definition['schema'] ?? null) !== 'perfectlum-native-program-v2') continue;
                return ['program_id' => (int) $assignment->program_id, 'version' => (int) $assignment->version,
                    'name' => $assignment->name, 'scope_type' => $scope, 'scope_id' => (int) $id,
                    'use' => $use, 'kind' => 'qa', 'definition' => $definition];
            }
        }
        return null;
    }

    private function latestHistories(Collection $tasks, Collection $displays): array
    {
        if ($tasks->isEmpty()) return [];
        $query = DB::table('native_history_task_links as l')->join('histories as h', fn ($q) => $q->on('h.id', '=', 'l.history_id')->on('h.display_id', '=', 'l.display_id'))
            ->whereIn('l.task_id', $tasks->keys())->whereIn('h.display_id', $displays->keys())
            ->where('h.disabled', 0)->whereNull('h.deleted_at')->where('h.time', '>', 0)->whereIn('h.result', [2, 3]);
        $known = array_fill_keys(\DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true);
        if ($displays->every(fn ($d) => isset($known[$d->workstation->workgroup->facility->timezone ?: 'UTC']))) {
            // A four-day raw-clock window covers both sides of the existing
            // conservative IANA decoding bound, without reading years of runs.
            $maxima = (clone $query)->select('l.task_id')->selectRaw('MAX(CAST(h.time AS SIGNED)) AS last_raw_time')->groupBy('l.task_id');
            $query->joinSub($maxima, 'latest_run', fn ($q) => $q->on('latest_run.task_id', '=', 'l.task_id'))
                ->whereRaw('CAST(h.time AS SIGNED) >= latest_run.last_raw_time - 345600');
        }
        $rows = $query->get(['h.id', 'h.display_id', 'h.name', 'h.type', 'h.time', 'h.result', 'h.header', 'l.task_id']);
        $result = [];
        foreach ($rows as $history) {
            $task = $tasks[$history->task_id] ?? null; $display = $displays[$history->display_id] ?? null;
            if (!$task || !$display || (int) $task->display_id !== (int) $history->display_id
                || in_array((int) $history->type, [1, 2, 10, 41], true)
                || ($task->type === 'con' && (int) $history->type !== 3)
                || ($task->type === 'vwl' && (int) $history->type !== 11)) continue;
            $at = ViewerClock::historyTimestamp($history, TaskSyncPresentation::timezone($display->workstation->workgroup->facility->timezone));
            $old = $result[$task->id] ?? null;
            if ($old && [$old['observed_at'], $old['id']] >= [$at, (int) $history->id]) continue;
            $result[$task->id] = ['source' => 'native_history', 'id' => (int) $history->id, 'task_id' => (int) $task->id,
                'name' => $history->name, 'observed_at' => $at,
                'result' => $at > now()->timestamp + 300 ? 'unknown' : match ((int) $history->result) { 2 => 'pass', 3 => 'failed', default => 'unknown' }];
        }
        return $result;
    }
}
