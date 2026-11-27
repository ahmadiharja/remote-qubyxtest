<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\Task;
use App\Models\Workstation;
use App\Support\IntegrationSafety;
use App\Support\PerfectLumStagingControls;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Web policy compiler for existing native tasks. Never defines new native QA tests. */
final class NativeDisplayProgram
{
    public const KINDS = ['qa' => 'QA', 'calibration' => 'Calibration'];
    public const TASKS = ['con' => 'Display Conformance', 'vwl' => 'Display Luminance Conformance',
        'mmi' => 'MQSA Monitor Inspection (operator required)', 'fbs' => 'Full Black Surface Test (operator required)',
        'ela' => 'Everlight ANZ QA (operator required)', 'sur' => 'SMPTE US Rad (operator required)',
        'tqq' => 'TG18-QC QA Test (operator required)', 'dtp' => 'Display Test Pattern (operator required, unscored)',
        'cal' => 'Display Calibration', 'awl' => 'Display Luminance Calibration (manual brightness)'];
    public const CALIBRATION_TASKS = ['cal', 'awl'];
    public const USES = ['unassigned' => 'Unassigned', 'general_radiology' => 'General radiology',
        'reviewing' => 'Reviewing', 'mammography' => 'Mammography', 'dental' => 'Dental',
        'pathology' => 'Pathology', 'nonclinical' => 'Nonclinical'];
    public const FREQUENCIES = ['once' => 1, 'daily' => 2, 'weekly' => 3, 'monthly' => 4,
        'quarterly' => 5, 'semiannual' => 6, 'annual' => 7];
    public const SCOPES = ['facility', 'workgroup', 'workstation', 'display'];
    private const FIELDS = ['type', 'testpattern', 'schtype', 'startdate', 'starttime', 'dayofmonth',
        'daysofweek', 'everynday', 'everynweek', 'monthes', 'nthflag', 'weekofmonth', 'disabled'];

    public function enabled(): bool { return (bool) config('native_policy.programs_enabled'); }

    public function definition(array $rules, string $kind = 'qa'): array
    {
        abort_unless(isset(self::KINDS[$kind]), 422);
        $data = validator(['rules' => $rules], [
            'rules' => ['required', 'array', 'min:1', 'max:'.($kind === 'qa' ? 64 : 16)],
            'rules.*' => ['required', 'array:use,task,frequency,start_date,start_time,pattern'],
            'rules.*.use' => ['required', \Illuminate\Validation\Rule::in(array_merge(['*'], array_keys(self::USES)))],
            'rules.*.task' => ['required', \Illuminate\Validation\Rule::in(array_keys($this->tasks($kind)))],
            'rules.*.pattern' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pN _.+()\/-]+$/u'],
            'rules.*.frequency' => ['required', \Illuminate\Validation\Rule::in(array_keys(self::FREQUENCIES))],
            'rules.*.start_date' => ['required', 'date_format:Y-m-d'],
            'rules.*.start_time' => ['required', 'date_format:H:i'],
        ])->validate();
        $seen = []; $normalized = [];
        foreach ($data['rules'] as $i => $rule) {
            $key = $rule['use'].':'.$rule['task'];
            if (isset($seen[$key])) throw ValidationException::withMessages(['rules' => 'Use each task only once for the same display use.']);
            $seen[$key] = true;
            // Canonical order preserves existing con/vwl fingerprints, even for reordered JSON input.
            $item = [];
            foreach (['use', 'task', 'frequency', 'start_date', 'start_time'] as $field) $item[$field] = $rule[$field];
            if ($rule['task'] === 'dtp') $item['pattern'] = trim($rule['pattern'] ?? '') ?: 'SMPTE';
            $normalized[] = $item;
        }
        return ['schema' => 'perfectlum-native-program-v2', 'kind' => $kind, 'native_settings' => 'preserve_current', 'rules' => $normalized];
    }

    public function tasks(string $kind): array
    {
        return array_filter(self::TASKS, fn ($type) => ($kind === 'calibration') === in_array($type, self::CALIBRATION_TASKS, true), ARRAY_FILTER_USE_KEY);
    }

    public function clinicalUse(Display $display): string
    {
        return DB::table('operations_display_uses')->where('display_id', $display->id)
            ->where('facility_id', $display->workstation->workgroup->facility_id)->value('clinical_use') ?? 'unassigned';
    }

    /** Closest scope wins; exact use beats wildcard only within the same scope. Revisions are pinned. */
    public function effective(Display $display, ?array $change = null, string $kind = 'qa'): ?array
    {
        $display->loadMissing('workstation.workgroup.facility');
        $w = $display->workstation; $g = $w?->workgroup; $f = $g?->facility;
        if (!$w || !$g || !$f || $display->deleted_at || $display->is_deleted || $w->deleted_at || $g->deleted_at || $f->deleted_at) return null;
        if (!app(FacilityQualityMode::class)->policy((int)$f->id)) return null;
        $use = $change && ($change['operation'] ?? '') === 'use' && $change['scope_id'] === (int) $display->id
            ? $change['selected_use'] : $this->clinicalUse($display);
        $scopes = ['display' => (int) $display->id, 'workstation' => (int) $w->id, 'workgroup' => (int) $g->id, 'facility' => (int) $f->id];
        $cutoff = PerfectLumStagingControls::cutoff($w);
        $rows = DB::table('operations_native_program_assignments')->where('facility_id', $f->id)->where('kind', $kind)
            ->when($cutoff !== null, fn ($query) => $query->where('updated_at', '>=', $cutoff))
            ->get()->map(fn ($r) => (array) $r)->all();
        if ($change && ($change['kind'] ?? 'qa') === $kind && in_array($change['operation'] ?? '', ['assign', 'detach'], true)) {
            $rows = array_values(array_filter($rows, fn ($r) => !($r['scope_type'] === $change['scope_type']
                && (int) $r['scope_id'] === $change['scope_id'] && $r['clinical_use'] === $change['clinical_use'])));
            if ($change['operation'] === 'assign') $rows[] = $change + ['id' => 0];
        }
        foreach ($scopes as $level => $scopeId) {
            foreach ([$use, '*'] as $candidateUse) {
                foreach ($rows as $row) {
                    if ($row['scope_type'] !== $level || (int) $row['scope_id'] !== $scopeId || $row['clinical_use'] !== $candidateUse) continue;
                    $revision = DB::table('operations_native_program_revisions as r')->join('operations_native_programs as p', 'p.id', '=', 'r.program_id')
                        ->where('p.facility_id', $f->id)->where('p.kind', $kind)->where('p.id', $row['program_id'])->where('r.version', $row['version'])
                        ->first(['r.definition', 'p.name']);
                    if (!$revision) continue;
                    $def = json_decode($revision->definition, true);
                    if (($def['schema'] ?? '') !== 'perfectlum-native-program-v2') continue;
                    return ['program_id' => (int) $row['program_id'], 'version' => (int) $row['version'],
                        'assignment_id' => (int) $row['id'], 'name' => $revision->name, 'scope_type' => $level,
                        'scope_id' => $scopeId, 'use' => $use, 'kind' => $kind, 'definition' => $def];
                }
            }
        }
        return null;
    }

    public function rules(array $effective): array
    {
        $rules = [];
        foreach (['*', $effective['use']] as $use) {
            foreach ($effective['definition']['rules'] as $rule) if ($rule['use'] === $use) $rules[$rule['task']] = $rule;
        }
        ksort($rules);
        return $rules;
    }

    public function capability(Workstation $station, string $type): ?string
    {
        if (strtolower(trim((string) $station->app)) !== 'perfectlum') return 'Only PerfectLum workstations can receive this program.';
        if (!PerfectLumStagingControls::permits($station)) return 'This workstation is outside the staging test scope.';
        if (!array_key_exists($type, self::TASKS)) return 'Task type has not been verified for native policy delivery.';
        $rows = DB::table('settings_names')->where('workstation_id', $station->id)->where('setting_name', 'taskName')->get();
        if ($rows->count() !== 1) return 'Connect the client to report an unambiguous native task catalog.';
        $catalog = json_decode((string) $rows[0]->setting_value, true);
        if (!is_array($catalog) || !isset($catalog[$type]) || !is_string($catalog[$type])) return 'The client does not advertise this task.';
        return null;
    }

    public function assessment(Display $d, string $type, array $rule, ?object $owned = null): ?string
    {
        if ($reason = $this->capability($d->workstation, $type)) return $reason;
        $cutoff = PerfectLumStagingControls::cutoff($d->workstation);
        if ($owned && !$this->isStagingProgramTarget($owned, $cutoff)) {
            return 'A copied program target is retained for reference. Choose another test display or task type.';
        }
        if ($type === 'awl') {
            $prefs = DB::table('workstation_preferences')->where('workstation_id', $d->workstation_id)
                ->whereIn('name', ['SetWhiteLevel', 'WhiteLevel'])->get()->groupBy('name');
            if (($prefs['SetWhiteLevel'] ?? collect())->count() !== 1 || ($prefs['WhiteLevel'] ?? collect())->count() !== 1
                || !in_array(strtolower((string) $prefs['SetWhiteLevel'][0]->value), ['true', '1'], true)
                || !is_numeric($prefs['WhiteLevel'][0]->value) || (float) $prefs['WhiteLevel'][0]->value < 1) {
                return 'Luminance calibration requires an explicitly enabled numeric maximum luminance target. Review the shared preset; manual brightness adjustment may be needed.';
            }
        }
        if ($type === 'dtp') {
            $catalog = app(NativePolicyMapper::class)->catalogs($d->workstation);
            if (!isset($catalog['schedtestpattern'][$rule['pattern'] ?? 'SMPTE'])) return 'The client does not advertise this test pattern.';
        }
        if (!$d->active || !$d->connected) return 'Display is inactive or disconnected; no new task will be dispatched.';
        if (DB::table('display_preferences')->where('display_id', $d->id)->where('name', 'exclude')
            ->whereIn('value', ['true', '1'])->exists()) return 'Display is excluded from calibration.';
        if (DB::table('operations_native_targets')->where('workstation_id', $d->workstation_id)
            ->whereIn('kind', ['calibration', 'qa'])->whereNotIn('state', ['matching', 'released'])->exists()) {
            return 'Waiting for the shared native preset to be reported matching by the client.';
        }
        if (DB::table('tasks')->where('display_id', $d->id)->where('type', $type)->where('deleted', 0)
            ->where('disabled', 0)->where('nextrun', '>', 0)->whereNull('deleted_at')
            ->when($type === 'cal', fn ($q) => app(AdditionalCalibration::class)->excludeFromRoutineConflict($q))
            ->when($owned?->task_id, fn ($q) => $q->where('id', '!=', $owned->task_id))->exists()) {
            return 'An existing schedule for this task is active. Review it in Scheduler before adding policy work.';
        }
        try {
            $this->start($d, $rule);
        } catch (\Throwable) { return 'Invalid local start time for the facility timezone.'; }
        return null;
    }

    public function start(Display $d, array $rule): CarbonImmutable
    {
        $text = $rule['start_date'].' '.$rule['start_time'];
        $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $text, $d->workstation->workgroup->facility->timezone ?: 'UTC');
        if (!$start || $start->format('Y-m-d H:i') !== $text) throw new \InvalidArgumentException('Invalid local time');
        return $start;
    }

    public function hash(Display $d, array $rule): string
    {
        return hash('sha256', json_encode([$rule, $d->workstation->workgroup->facility->timezone ?: 'UTC'], JSON_UNESCAPED_SLASHES));
    }

    public function reconcileWorkstation(int $id): void
    {
        if (!$this->enabled()) return;
        DB::transaction(function () use ($id) {
            $w = Workstation::query()->with('workgroup.facility')->whereKey($id)->lockForUpdate()->first();
            if (!$w || strtolower(trim((string) $w->app)) !== 'perfectlum') return;
            $cutoff = PerfectLumStagingControls::cutoff($w);
            $displays = Display::query()->with('workstation.workgroup.facility')->where('workstation_id', $id)->orderBy('id')->get();
            if (!app(FacilityQualityMode::class)->policy((int)$w->workgroup->facility_id)) { app(FacilityQualityMode::class)->pauseLocked($w); return; }
            $seen = [];
            foreach ($displays as $d) {
                $rules = []; $effectiveByTask = [];
                foreach (array_keys(self::KINDS) as $kind) {
                    $effective = $this->effective($d, null, $kind);
                    foreach ($effective ? $this->rules($effective) : [] as $type => $rule) {
                        $rules[$type] = $rule; $effectiveByTask[$type] = $effective;
                    }
                }
                foreach ($rules as $type => $rule) {
                    $effective = $effectiveByTask[$type];
                    $seen[] = $d->id.':'.$type;
                    $row = DB::table('operations_native_program_targets')->where('display_id', $d->id)->where('task_type', $type)->first();
                    // The unique display/task key can belong to a copied target.
                    // Do not overwrite its association or queue a removal for its task.
                    if ($row && !$this->isStagingProgramTarget($row, $cutoff)) continue;
                    $hash = $this->hash($d, $rule); $same = $row && $row->desired_hash === $hash && !in_array($row->state, ['released', 'removal_queued', 'removal_unconfirmed'], true);
                    $task = $row?->task_id ? Task::find($row->task_id) : null;
                    if ($task && $task->disabled && \Illuminate\Support\Facades\Schema::hasTable('operations_qa_mode_tasks')
                        && DB::table('operations_qa_mode_tasks')->where('task_id',$task->id)->whereNull('resumed_at')->exists()) continue;
                    $reason = $this->assessment($d, $type, $rule, $row);
                    if ($same && in_array($row->state, ['conflict', 'web_override'], true)) continue;
                    if ($same && $task && (int) $task->schtype === 1 && (int) $task->nextrun === 0 && (int) $task->lastrun > 0) {
                        $this->save($d, $effective, $type, $hash, $task->id, $row->state, $row->reason, $row->sent_at);
                        continue;
                    }
                    if ($same && $task && $rule['frequency'] === 'once' && !$row->sent_at
                        && $this->start($d, $rule)->timestamp <= now()->timestamp + 60) {
                        $this->retire($row);
                        $this->save($d, $effective, $type, $hash, null, 'needs_reschedule', 'One-time start passed before dispatch. Publish and apply a future schedule.', null);
                        continue;
                    }
                    if ($reason) {
                        if ($task && !$task->disabled && !$task->deleted) {
                            $task->disabled = 1; $task->sync = 0; $task->save();
                        }
                        $this->save($d, $effective, $type, $hash, $row?->task_id, 'blocked', $reason, $row?->sent_at);
                        continue;
                    }
                    // Stable tasks survive reconnect, revision-only edits and later manual runs.
                    // In particular, a finished Once task is never enabled or scheduled again.
                    if ($same && $task && $row->state !== 'blocked') {
                        $override = !$this->matchesRule($task, $rule);
                        $this->save($d, $effective, $type, $hash, $task->id,
                            $override ? 'web_override' : $row->state,
                            $override ? 'Schedule edited outside this program. The explicit web edit is retained; review the policy.' : $row->reason,
                            $row->sent_at);
                        continue;
                    }
                    if ($same && $row->task_id && !$task && $row->sent_at) {
                        $this->save($d, $effective, $type, $hash, $row->task_id, 'conflict', 'Managed task was removed; automatic recreation is disabled.', $row->sent_at);
                        continue;
                    }
                    $start = $this->start($d, $rule);
                    if ($rule['frequency'] === 'once' && $start->timestamp <= now()->timestamp + 60) {
                        if ($row) $this->retire($row);
                        $this->save($d, $effective, $type, $hash, null, 'needs_reschedule', 'One-time start passed before dispatch. Publish and apply a future schedule.', null);
                        continue;
                    }
                    // A changed rule retires its old task, retaining that task's history and identity.
                    if ($row && $task) $this->retire($row);
                    $task = new Task(['display_id' => $d->id, 'client_id' => null, 'type' => $type,
                        'testpattern' => $rule['pattern'] ?? 'SMPTE', 'schtype' => self::FREQUENCIES[$rule['frequency']],
                        'startdate' => $start->format('Y.m.d'), 'starttime' => $start->format('H:i'),
                        'daysofweek' => $rule['frequency'] === 'weekly' ? (string) $start->dayOfWeekIso : ($rule['frequency'] === 'daily' ? '1;2;3;4;5;6;7' : null),
                        'dayofmonth' => $rule['frequency'] === 'monthly' ? $start->day : null,
                        'monthes' => $rule['frequency'] === 'monthly' ? '1;2;3;4;5;6;7;8;9;10;11;12' : null,
                        'nthflag' => in_array($rule['frequency'], ['daily', 'monthly'], true) ? 1 : null,
                        'everynweek' => $rule['frequency'] === 'weekly' ? 1 : null,
                        'status' => 0, 'lastrun' => 0, 'disabled' => 0, 'deleted' => 0, 'sync' => 0, 'activation_known' => 1,
                        'created_at' => now(), 'updated_at' => now()]);
                    $task->save(); $task->refresh();
                    if ((int) $task->nextrun <= now()->timestamp) {
                        $task->disabled = 1; $task->sync = 0; $task->save();
                        $this->save($d, $effective, $type, $hash, $task->id, 'needs_reschedule', 'Schedule has no future next run.', null);
                        continue;
                    }
                    $this->save($d, $effective, $type, $hash, $task->id, 'queued', 'Queued for native sync; no execution evidence yet.', null);
                    app(EventRecorder::class)->record((int) $d->workstation->workgroup->facility_id, null, 'system',
                        'policy.program_task_created', 'task', (int) $task->id, 'Native program task created from a pinned revision', [
                            'policy_id' => $effective['program_id'], 'policy_version' => $effective['version'],
                            'assignment_id' => $effective['assignment_id'], 'display_id' => (int) $d->id,
                            'workstation_id' => (int) $w->id, 'task_id' => (int) $task->id]);
                }
            }
            foreach (DB::table('operations_native_program_targets')->where('workstation_id', $id)->get() as $row) {
                if ($this->isStagingProgramTarget($row, $cutoff)
                    && !in_array($row->display_id.':'.$row->task_type, $seen, true)) $this->retire($row);
            }
        }, 3);
    }

    private function isStagingProgramTarget(object $target, ?string $cutoff): bool
    {
        return $cutoff === null || ($target->created_at !== null && $target->created_at >= $cutoff);
    }

    private function save(Display $d, array $e, string $type, string $hash, ?int $task, string $state, string $reason, ?string $sent): void
    {
        $key = ['display_id' => $d->id, 'task_type' => $type];
        $data = ['facility_id' => $d->workstation->workgroup->facility_id, 'workstation_id' => $d->workstation_id,
            'program_id' => $e['program_id'], 'version' => $e['version'], 'assignment_id' => $e['assignment_id'],
            'desired_hash' => $hash, 'task_id' => $task, 'state' => $state, 'reason' => mb_substr($reason, 0, 240), 'sent_at' => $sent];
        $old = DB::table('operations_native_program_targets')->where($key)->first();
        if ($old && !array_diff_assoc($data, array_intersect_key((array) $old, $data))) return;
        if ($old) DB::table('operations_native_program_targets')->where('id', $old->id)->update($data + ['updated_at' => now()]);
        else DB::table('operations_native_program_targets')->insert($key + $data + ['created_at' => now(), 'updated_at' => now()]);
    }

    private function matchesRule(Task $task, array $rule): bool
    {
        if ($rule['task'] === 'dtp' && (string) $task->testpattern !== ($rule['pattern'] ?? 'SMPTE')) return false;
        if ((string) $task->type !== $rule['task'] || (int) $task->schtype !== self::FREQUENCIES[$rule['frequency']]
            || str_replace('.', '-', (string) $task->getRawOriginal('startdate')) !== $rule['start_date']
            || substr((string) $task->starttime, 0, 5) !== $rule['start_time'] || $task->disabled || $task->deleted) return false;
        if ($rule['frequency'] === 'monthly' && (int) $task->dayofmonth !== (int) substr($rule['start_date'], -2)) return false;
        if ($rule['frequency'] === 'weekly') {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $rule['start_date'], 'UTC')->dayOfWeekIso;
            if ((string) $task->daysofweek !== (string) $day || (int) $task->everynweek !== 1) return false;
        }
        return true;
    }

    private function retire(object $row): void
    {
        if (in_array($row->state, ['released', 'removal_queued', 'removal_unconfirmed'], true)) return;
        $task = $row->task_id ? Task::find($row->task_id) : null;
        if ($task && (int) $task->display_id === (int) $row->display_id) {
            // Completed work stays a historical record; it cannot be restarted on detach.
            if ((int) $task->lastrun > 0 && (int) $task->nextrun === 0) {
                DB::table('operations_native_program_targets')->where('id', $row->id)->update(['state' => 'released', 'reason' => 'Completed task retained as history.', 'updated_at' => now()]);
                return;
            }
            if (!$row->sent_at) {
                DB::table('native_task_deliveries')->where('task_id', $task->id)->delete();
                DB::table('tasks')->where('id', $task->id)->delete();
            } else {
                $task->deleted = 1; $task->disabled = 1; $task->sync = 0; $task->save();
            }
        }
        DB::table('operations_native_program_targets')->where('id', $row->id)->update([
            'state' => $row->sent_at ? 'removal_queued' : 'released',
            'reason' => $row->sent_at ? 'Removal queued; execution on an offline client is unconfirmed.' : 'Undelivered task removed.', 'updated_at' => now()]);
    }

    /** Observe deliberate client edits without an infinite server-wins retry loop. */
    public function acceptsIncoming(Task $task, array $echo): bool
    {
        if (!$this->enabled()) return true;
        $target = DB::table('operations_native_program_targets')->where('task_id', $task->id)->first();
        if (!$target) return true;
        if (IntegrationSafety::perfectLumSyncOpenedAt() !== null) {
            $station = $task->display?->workstation;
            if (!$station || !$this->isStagingProgramTarget($target, PerfectLumStagingControls::cutoff($station))) return false;
        }
        if (in_array($target->state, ['released', 'removal_queued', 'removal_unconfirmed', 'blocked'], true)) return true;
        if ($target->state === 'conflict') return false;
        $receipt = DB::table('native_task_deliveries')->where('task_id', $task->id)->first();
        if (!$receipt?->observed_at || !(int) $task->sync) return true;
        $changed = filter_var($echo['deleted'] ?? false, FILTER_VALIDATE_BOOL);
        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $echo)) continue;
            $a = $echo[$field]; $b = $task->getRawOriginal($field);
            if ($field === 'disabled' && (int) $task->schtype === 1 && (int) $task->nextrun === 0 && (int) $task->lastrun > 0) continue;
            if ($field === 'startdate') { $a = str_replace('.', '-', (string) $a); $b = str_replace('.', '-', (string) $b); }
            if ($field === 'starttime') { $a = substr((string) $a, 0, 5); $b = substr((string) $b, 0, 5); }
            if (in_array($field, ['nthflag', 'disabled'], true)) { $a = filter_var($a, FILTER_VALIDATE_BOOL); $b = filter_var($b, FILTER_VALIDATE_BOOL); }
            if ((string) ($a ?? '') !== (string) ($b ?? '')) $changed = true;
        }
        if (!$changed) return true;
        DB::table('operations_native_program_targets')->where('id', $target->id)->update([
            'state' => 'conflict', 'reason' => 'Client changed or removed this schedule. Review before applying a new revision.', 'updated_at' => now()]);
        return false;
    }

    public function permitsDispatch(int $taskId): bool
    {
        if ($this->enabled() && IntegrationSafety::perfectLumSyncOpenedAt() !== null) {
            $target = DB::table('operations_native_program_targets')->where('task_id', $taskId)->first();
            if ($target) {
                $station = Workstation::find($target->workstation_id);
                if (!$station || !$this->isStagingProgramTarget($target, PerfectLumStagingControls::cutoff($station))) return false;
            }
        }
        // A stop requested by Classic mode must reach the PC even when the
        // managed task was already in conflict. This exception cannot enable it.
        if (\Illuminate\Support\Facades\Schema::hasTable('operations_qa_mode_tasks')
            && DB::table('operations_qa_mode_tasks')->where('task_id',$taskId)->whereNull('resumed_at')->exists()
            && DB::table('tasks')->where('id',$taskId)->where('disabled',1)->exists()) return true;
        return !$this->enabled() || !DB::table('operations_native_program_targets')->where('task_id', $taskId)->where('state', 'conflict')->exists();
    }

    public function markSent(int $taskId): void
    {
        if (!$this->enabled()) return;
        DB::table('operations_native_program_targets')->where('task_id', $taskId)->whereIn('state', ['queued', 'removal_queued'])->update([
            'sent_at' => now(), 'state' => DB::raw("CASE WHEN state = 'queued' THEN 'sent_unconfirmed' ELSE 'removal_unconfirmed' END"), 'updated_at' => now()]);
    }

    /** Precise history/task links only: a settings echo or a pattern display is never a QA pass. */
    public function evidence(object $target): array
    {
        $task = $target->task_id ? DB::table('tasks')->where('id', $target->task_id)->first() : null;
        $receipt = $target->task_id ? DB::table('native_task_deliveries')->where('task_id', $target->task_id)->first() : null;
        $history = $target->task_id ? DB::table('native_history_task_links as l')->join('histories as h', 'h.id', '=', 'l.history_id')
            ->where('l.task_id', $target->task_id)->where('l.display_id', $target->display_id)->where('h.display_id', $target->display_id)->where('h.disabled', 0)
            ->whereNull('h.deleted_at')->whereIn('h.result', [2, 3])->orderByDesc('h.time')->first(['h.id', 'h.result', 'h.time']) : null;
        return ['delivery' => $receipt?->observed_at ? 'Client reported matching task' : ($target->sent_at ? 'Sent; receipt unconfirmed' : 'Awaiting sync'),
            'result' => $target->task_type === 'dtp' ? 'Unscored pattern' : ($history ? ((int) $history->result === 2 ? 'Passed' : 'Failed') : 'No linked result'),
            'history_id' => $history?->id, 'observed_at' => $receipt?->observed_at,
            'schedule' => !$task ? 'No active task' : ($task->disabled ? 'Disabled' : ((int) $task->nextrun > 0
                ? ((int) $task->nextrun < now()->timestamp ? 'Overdue' : 'Scheduled') : ((int) $task->lastrun > 0 ? 'Completed' : 'No next run'))),
            'nextrun' => (int) ($task?->nextrun ?? 0)];
    }
}
