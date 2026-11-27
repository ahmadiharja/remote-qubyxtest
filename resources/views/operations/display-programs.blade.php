@extends('layouts.operations')
@php
    $hideOperationsHeading = true;
@endphp
@section('content')
@php
    $p = \App\Services\Operations\NativeDisplayProgram::class;
    $uses = $p::USES; $tasks = app($p)->tasks($kind);
    $defaultDate = now($facility->timezone ?: 'UTC')->addDay()->format('Y-m-d');
    $rules = old('rules', $definition['rules'] ?? [['use' => '*', 'task' => $kind === 'qa' ? 'vwl' : 'cal', 'frequency' => 'once', 'start_date' => $defaultDate, 'start_time' => '09:00']]);
    $section = $section ?? 'programs';
    $pageRoute = $section === 'assignments' ? 'operations.programs.assignments' : 'operations.programs';
    $legacyAssignmentsUrl = route('operations.programs.assignments', array_filter(['facility_id'=>$facility->id,'kind'=>$kind,'program_id'=>$selected?->id]));
@endphp
<link rel="stylesheet" href="{{ asset('assets/policies-layout.css') }}?v={{ filemtime(public_path('assets/policies-layout.css')) }}">
@include('operations.partials.policies-toolbar', ['policyKind'=>$kind, 'policyFacilityId'=>$facility->id, 'referenceWorkstationId'=>null])
<nav class="audit-plan-nav" aria-label="Additional plans"><a class="op-btn {{ $section === 'programs' ? 'op-btn-primary' : '' }}" href="{{ route('operations.programs',['facility_id'=>$facility->id,'kind'=>$kind]) }}">Additional plans</a><a class="op-btn {{ $section === 'assignments' ? 'op-btn-primary' : '' }}" href="{{ route('operations.programs.assignments',['facility_id'=>$facility->id,'kind'=>$kind]) }}">Assignments &amp; results</a><span class="op-muted" title="Additional checks do not establish completion of a regulation QA suite.">Individual tasks · separate from regulation QA</span></nav>
<style>
.np-layout{display:grid;grid-template-columns:minmax(260px,1fr) minmax(420px,2fr);gap:20px}.np-section{padding:20px}.np-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.np-stack{display:grid;gap:14px}.np-rule{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:14px;border:1px solid #d8e2ea;border-radius:10px;background:#f8fafc}.np-rule .np-rule-actions{grid-column:1/-1;display:flex;justify-content:flex-end}.np-toolbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px}.np-notice{border-left:3px solid #0ea5e9;padding:10px 14px;background:#f0f9ff;color:#334155;font-size:13px;line-height:1.6}.np-library-link{display:block;padding:12px;border-bottom:1px solid #e2e8f0}.np-library-link[aria-current="page"]{background:#f0f9ff;border-left:3px solid #0284c7}.np-subtle{font-size:12px;color:#64748b;line-height:1.5}.np-display-name{font-weight:600;color:#0f172a}.np-status{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.np-overflow{overflow-x:auto}.np-status-list{display:grid;gap:12px;min-width:260px}.np-section h3{margin-bottom:12px}.np-section .op-btn:disabled{opacity:.5;cursor:not-allowed}@media(max-width:1000px){.np-layout{grid-template-columns:1fr}.np-grid{grid-template-columns:1fr}}@media(max-width:560px){.np-rule{grid-template-columns:1fr}.np-section{padding:14px}}
</style>
<style>#program-assignment,#program-preview,[id^="program-display-"]{scroll-margin-top:90px}[id^="program-display-"]:target>td{background:#f0f9ff}.np-status-table{min-width:960px;table-layout:fixed}.np-scroll-hint{display:none}@media(max-width:1000px){.np-scroll-hint{display:block}}</style>

<form method="get" action="{{ route($pageRoute) }}" class="np-toolbar">
    <input type="hidden" name="kind" value="{{ $kind }}">
    <label class="op-label">Facility <select class="op-input" name="facility_id" onchange="this.form.submit()">@foreach($facilities as $f)<option value="{{ $f->id }}" @selected($facility->id === $f->id)>{{ $f->name }}</option>@endforeach</select></label>
    <span class="op-muted">Schedule timezone: <strong>{{ $facility->timezone ?: 'UTC' }}</strong></span>
</form>
@if($preview)
<section class="op-panel np-section np-stack" id="program-preview" aria-label="Review policy change">
    <div><h3 class="op-card-title">Review {{ $preview['change']['operation'] === 'use' ? 'display use' : 'program assignment' }} change</h3><p class="op-muted">{{ count($preview['rows']) }} display(s). Existing manual schedules are preserved. Blocked tasks are listed below and will not be created.</p></div>
    <div class="np-overflow"><table data-tw-compact class="op-table"><thead><tr><th>Display</th><th>Current program</th><th>Proposed program</th><th>Task checks</th></tr></thead><tbody>
    @forelse($preview['rows'] as $r)<tr><td>{{ $r['display']->model }} (#{{ $r['display']->id }})</td><td>{{ $r['before']['name'] ?? 'None' }} @if($r['before'])r{{ $r['before']['version'] }}@endif @if(array_key_exists('other_before', $r))<br><span class="np-subtle">Other kind: {{ $r['other_before']['name'] ?? 'None' }}</span>@endif</td><td>{{ $r['after']['name'] ?? 'None' }} @if($r['after'])r{{ $r['after']['version'] }} · {{ $uses[$r['after']['use']] ?? $r['after']['use'] }}@endif @if(array_key_exists('other_program', $r))<br><span class="np-subtle">Other kind after use change: {{ $r['other_program']['name'] ?? 'None' }}. Both kinds are reconciled.</span>@endif</td><td>@forelse($r['checks'] as $check)<div class="mb-2"><strong>{{ $tasks[$check['task']] }}</strong><br><span class="{{ $check['reason'] ? 'text-amber-800' : 'op-muted' }}">{{ $check['reason'] ?? 'Supported · '.$check['rule']['frequency'].' · '.$check['rule']['start_date'].' '.$check['rule']['start_time'] }}</span></div>@empty<span class="op-muted">No native task for this use. Any old program task is retired; inherited assignment may become effective.</span>@endforelse</td></tr>
    @empty<tr><td colspan="4">No active PerfectLum displays in the selected scope.</td></tr>@endforelse
    </tbody></table></div>
    <form method="post" action="{{ route('operations.programs.apply') }}">@csrf
        <input type="hidden" name="change" value="{{ json_encode($preview['change']) }}"><input type="hidden" name="expires" value="{{ $preview['expires'] }}"><input type="hidden" name="token" value="{{ $preview['token'] }}">
        <button class="op-btn op-btn-primary" type="submit">Apply reviewed change</button> <a class="op-btn" href="{{ route('operations.programs.assignments', ['facility_id' => $facility->id, 'kind' => $kind]) }}">Cancel</a>
    </form>
</section>
@endif
@if($section === 'programs')
<div class="np-layout">
<section class="op-panel" aria-label="Test plan library">
    <div class="np-section np-toolbar"><h3 class="op-card-title">Test plan library</h3>@if($canWrite)<a class="op-btn" href="{{ route('operations.programs', ['facility_id' => $facility->id, 'kind' => $kind]) }}#program-editor">New plan</a>@endif</div>
    @forelse($library as $item)<a class="np-library-link" href="{{ route('operations.programs', ['facility_id' => $facility->id, 'kind' => $kind, 'program_id' => $item->id]) }}#program-editor" @if($selected?->id === $item->id) aria-current="page" @endif><strong>{{ $item->name }}</strong><br><span class="np-subtle">Version {{ $item->latest_version }} · {{ $item->description }}</span></a>@empty<p class="np-section op-muted">Create your first test plan. Publishing saves it for review; tasks are sent only after assignment.</p>@endforelse
    <div class="np-section np-subtle">Priority: display → workstation → workgroup → facility. At the same level, a matching display use takes priority over “All uses”. Assignments keep their selected revision when a new revision is published.</div>
</section>
<section class="op-panel np-section np-stack" id="program-editor" aria-label="Program editor">
<h3 class="op-card-title">{{ $selected ? 'Edit '.$selected->name : 'Create a test plan' }}</h3>
@if($selected)<a class="op-link" href="{{ route('operations.programs.assignments', ['facility_id' => $facility->id, 'kind' => $kind, 'program_id' => $selected->id]) }}#program-assignment">Apply this plan to displays →</a>@endif
<p class="op-muted">Add the checks you need. Each task runs on its own schedule using the PC’s current settings. Review the display and start time before applying.</p>
@if($canWrite)
<form method="post" action="{{ route('operations.programs.publish') }}" class="np-stack" id="program-publish">@csrf
<input type="hidden" name="facility_id" value="{{ $facility->id }}"><input type="hidden" name="expected_version" value="{{ $selected?->latest_version ?? 0 }}">@if($selected)<input type="hidden" name="program_id" value="{{ $selected->id }}">@endif
<input type="hidden" name="kind" value="{{ $kind }}">
<div class="np-grid"><label class="op-label">Plan name<input class="op-input" name="name" required maxlength="120" value="{{ old('name', $selected?->name) }}"></label><label class="op-label">Description<input class="op-input" name="description" maxlength="2000" value="{{ old('description', $selected?->description) }}"></label></div>
<div class="np-stack" id="native-program-rules">
@foreach($rules as $i => $rule)
<div class="np-rule"><div class="qaw-task-heading"><span>Scheduled task</span><small>Runs independently</small></div>
<label class="op-label">Display use<select class="op-input" name="rules[{{ $i }}][use]" required><option value="*">All uses</option>@foreach($uses as $code => $label)<option value="{{ $code }}" @selected(($rule['use'] ?? '*') === $code)>{{ $label }}</option>@endforeach</select></label>
<label class="op-label">Task<select class="op-input" name="rules[{{ $i }}][task]" required>@foreach($tasks as $code => $label)<option value="{{ $code }}" @selected(($rule['task'] ?? 'vwl') === $code)>{{ $label }}</option>@endforeach</select></label>
<label class="op-label">Frequency<select class="op-input" name="rules[{{ $i }}][frequency]" required>@foreach($p::FREQUENCIES as $code => $native)<option value="{{ $code }}" @selected(($rule['frequency'] ?? 'once') === $code)>{{ ucfirst($code) }}</option>@endforeach</select></label>
<label class="op-label">Start date<input class="op-input" type="date" name="rules[{{ $i }}][start_date]" required value="{{ $rule['start_date'] ?? $defaultDate }}"></label>
<label class="op-label">Start time ({{ $facility->timezone ?: 'UTC' }})<input class="op-input" type="time" name="rules[{{ $i }}][start_time]" required value="{{ $rule['start_time'] ?? '09:00' }}"></label>
<label class="op-label">Pattern (Display Test Pattern only)<input class="op-input" name="rules[{{ $i }}][pattern]" maxlength="100" value="{{ $rule['pattern'] ?? 'SMPTE' }}"></label>
<div class="np-rule-actions"><button class="op-btn" type="button" data-remove-rule>Remove task</button></div>
</div>
@endforeach
</div>
<div class="np-toolbar"><button class="op-btn" type="button" id="native-program-add">Add task</button><button class="op-btn op-btn-primary" type="submit">Publish {{ $selected ? 'new revision' : 'revision' }}</button></div>
<details class="qaw-plan-help"><summary>Execution requirements</summary><p>The client uses its current native test configuration. Calibration uses the shared native targets and requires a sensor. Visual QA and test-pattern verification require an operator; patterns remain unscored in this program. Close each desktop result with Finish before starting another task. Uniformity and online visual workflows are not available in these plans.</p></details>
</form>
@else<p class="op-muted">Your role can view programs. An administrator can publish and assign them.</p>@endif
</section>
</div>
@else
@if($canWrite)
<details class="op-panel np-section tw-section" id="program-assignment" @if($selected || $preview) open @endif><summary class="qaw-apply-summary"><div><strong>Apply a test plan</strong><br><span>Choose a target and version, then preview the affected displays.</span></div></summary>
<form method="post" action="{{ route('operations.programs.preview') }}" class="np-stack" data-program-assignment>@csrf<input type="hidden" name="kind" value="{{ $kind }}">
<input type="hidden" name="facility_id" value="{{ $facility->id }}"><input type="hidden" name="scope_type" value="facility"><input type="hidden" name="scope_id" value="{{ $facility->id }}"><input type="hidden" name="program_id"><input type="hidden" name="version">
<div class="np-grid"><label class="op-label">Target<select class="op-input" name="target" id="native-program-target"><option value="facility:{{ $facility->id }}">Facility · {{ $facility->name }}</option>@foreach($workgroups as $g)<option value="workgroup:{{ $g->id }}">Workgroup · {{ $g->name }}</option>@endforeach @foreach($workstations as $w)<option value="workstation:{{ $w->id }}">Workstation · {{ $w->name }}</option>@endforeach @foreach($displayRows as $r)<option value="display:{{ $r['display']->id }}">Display · {{ $r['display']->model }} (#{{ $r['display']->id }})</option>@endforeach</select></label>
<label class="op-label">Apply to display use<select class="op-input" name="clinical_use"><option value="*">All uses</option>@foreach($uses as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select></label>
<label class="op-label">Plan version<select class="op-input" name="program_ref"><option value="">Select a published revision</option>@foreach($library as $item)@foreach($revisions->where('program_id', $item->id) as $revision)<option value="{{ $item->id }}:{{ $revision->version }}" @selected($selected?->id === $item->id && (int) $selected->latest_version === (int) $revision->version)>{{ $item->name }} · revision {{ $revision->version }}</option>@endforeach @endforeach</select></label>
<label class="op-label">Action<select class="op-input" name="operation"><option value="assign">Apply selected version</option><option value="detach">Remove direct assignment</option></select></label></div>
<div><button class="op-btn op-btn-primary" type="submit">Preview assignment</button></div>
</form>
@if($assignments->isNotEmpty())<div class="np-overflow"><table data-tw-compact class="op-table"><thead><tr><th>Direct target</th><th>Display use</th><th>Assigned version</th></tr></thead><tbody>@foreach($assignments as $a)<tr><td>{{ ucfirst($a->scope_type) }} · {{ match($a->scope_type) { 'facility'=>$facility->name, 'workgroup'=>$workgroups->firstWhere('id',$a->scope_id)?->name, 'workstation'=>$workstations->firstWhere('id',$a->scope_id)?->name, 'display'=>$displayRows->first(fn($row)=>(int)$row['display']->id===(int)$a->scope_id)['display']->model ?? null, default=>null } ?? '#'.$a->scope_id }}</td><td>{{ $a->clinical_use === '*' ? 'All uses' : ($uses[$a->clinical_use] ?? $a->clinical_use) }}</td><td>{{ $a->name }} · revision {{ $a->version }}</td></tr>@endforeach</tbody></table></div>@endif
</details>
@endif
<section class="op-panel np-section np-stack" aria-label="Display deployment">
<div class="np-toolbar"><h3 class="op-card-title">Display deployment</h3><a class="op-btn" href="{{ route('operations.programs.assignments', ['facility_id' => $facility->id, 'kind' => $kind]) }}">Refresh status</a></div>
<p class="np-subtle np-scroll-hint">Scroll sideways to see display use, the assigned program and its results.</p>
<div class="np-overflow"><table data-tw-table="policy-delivery" data-tw-total="{{ $displayRows->count() }}" data-tw-title="Display deployment" class="op-table np-status-table"><colgroup><col style="width:20%"><col style="width:24%"><col style="width:21%"><col style="width:35%"></colgroup><thead><tr><th>Display / PC</th><th>Display use</th><th>Applied test plan</th><th>Delivery & results</th></tr></thead><tbody>
@forelse($displayRows as $r)<tr id="program-display-{{ $r['display']->id }}"><td><span class="np-display-name">{{ $r['display']->model }}</span><br><span class="np-subtle">#{{ $r['display']->id }} · {{ $r['display']->workstation->name }}</span><br>@if($canWrite)<button type="button" class="op-link text-xs" data-select-display="{{ $r['display']->id }}">Change test plan</button>@endif<br><a class="op-link np-subtle" href="{{ route('history.reports', ['display_id' => $r['display']->id]) }}">View history</a></td>
<td><span>{{ $uses[$r['use']] ?? $r['use'] }}</span>@if($canWrite)<details class="qaw-use-edit"><summary>Change use</summary><form method="post" action="{{ route('operations.programs.preview') }}" class="np-stack">@csrf<input type="hidden" name="facility_id" value="{{ $facility->id }}"><input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="operation" value="use"><input type="hidden" name="scope_type" value="display"><input type="hidden" name="scope_id" value="{{ $r['display']->id }}"><input type="hidden" name="clinical_use" value="*"><label class="op-label">Use for display #{{ $r['display']->id }}<select class="op-input" name="selected_use">@foreach($uses as $code => $label)<option value="{{ $code }}" @selected($r['use'] === $code)>{{ $label }}</option>@endforeach</select></label><button class="op-btn" type="submit">Preview use change</button></form></details>@endif</td>
<td>@if($r['effective'])<strong>{{ $r['effective']['name'] }}</strong><br>Revision {{ $r['effective']['version'] }}<br><span class="np-subtle">{{ ucfirst($r['effective']['scope_type']) }} #{{ $r['effective']['scope_id'] }}</span>@else<span class="op-muted">No test plan assigned</span>@endif</td>
<td><div class="np-status-list">@forelse($r['targets'] as $t)@php($e=$t['evidence'])<div><strong>{{ $tasks[$t['row']->task_type] ?? $t['row']->task_type }}</strong><div class="np-status"><span class="op-badge" data-tone="{{ in_array($t['row']->state, ['blocked','conflict','needs_reschedule','web_override']) ? 'warn' : 'info' }}">{{ $e['observed_at'] && $t['row']->state === 'sent_unconfirmed' ? 'Task received' : str_replace('_', ' ', ucfirst($t['row']->state)) }}</span><span class="op-badge" data-tone="{{ $e['result'] === 'Passed' ? 'good' : ($e['result'] === 'Failed' ? 'bad' : '') }}">{{ $e['result'] }}</span><span class="op-badge">{{ $e['schedule'] }}</span></div><p class="np-subtle">{{ $e['delivery'] }}<br>{{ $e['observed_at'] && $t['row']->state === 'sent_unconfirmed' ? 'Received by the PC. Review the recorded result for completion.' : $t['row']->reason }}<br>@if($t['row']->task_id)Task #{{ $t['row']->task_id }} · revision {{ $t['row']->version }}@endif @if($e['history_id']) · <a class="op-link" href="{{ route('history.reports',['history_id'=>$e['history_id']]) }}">View report</a>@endif @if($e['nextrun'])<br>Next run: {{ \Carbon\Carbon::createFromTimestampUTC($e['nextrun'])->setTimezone(\App\Support\ViewerClock::timezone($facility->timezone ?: 'UTC'))->format('d M Y H:i') }}@endif</p></div>@empty<span class="op-muted">No program task. No pass or failure is inferred.</span>@endforelse</div></td></tr>
@empty<tr><td colspan="4">No active PerfectLum displays in this facility.</td></tr>@endforelse
</tbody></table></div>
<p class="np-subtle">A physical display moved to another PC has a new server identity. No policy automatically restores a deleted display or rewrites its history. Luminance notification limits remain optional in each display's settings.</p>
</section>
@endif
<script>
(() => {
 const assignmentPanel=document.getElementById('program-assignment');
 if(location.hash === '#program-assignment' && assignmentPanel) assignmentPanel.open=true;
 document.querySelectorAll('[data-select-display]').forEach(button=>button.addEventListener('click',()=>{if(assignmentPanel)assignmentPanel.open=true;}));
 @if($section === 'programs')
 if (['#program-assignment','#program-preview'].includes(window.location.hash) || /^#program-display-\d+$/.test(window.location.hash)) {
  const destination = @json($legacyAssignmentsUrl) + window.location.hash;
  const redirect = () => {
   if (typeof window.PerfectlumDesktopNavigate === 'function') {
    window.PerfectlumDesktopNavigate(destination, { push: false, replace: true })
     .catch(() => window.location.replace(destination));
   } else {
    window.location.replace(destination);
   }
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', redirect, { once: true });
  else queueMicrotask(redirect);
  return;
 }
 @endif
 const rules=document.getElementById('native-program-rules');
 const ruleTemplate=rules?.firstElementChild?.cloneNode(true);
 const renumber=()=>rules?.querySelectorAll('.np-rule').forEach((row,i)=>{
  row.querySelectorAll('[name]').forEach(el=>el.name=el.name.replace(/rules\[\d+\]/,`rules[${i}]`));
  row.querySelector('.qaw-task-heading span').textContent=`Task ${i+1}`;
  row.querySelector('[data-remove-rule]').disabled=rules.children.length===1;
  const task=row.querySelector('select[name$="[task]"]');
  const pattern=row.querySelector('input[name$="[pattern]"]');
  if(pattern)pattern.closest('label').hidden=task?.value!=='dtp';
 });
 renumber(); rules?.addEventListener('change',renumber);
 document.getElementById('native-program-add')?.addEventListener('click',()=>{if(rules.children.length>=@json($kind === 'qa' ? 64 : 16))return;const row=ruleTemplate?.cloneNode(true);if(row){row.querySelectorAll('.enterprise-select-shell').forEach(shell=>{const select=shell.querySelector('select');if(select){select.classList.remove('enterprise-select-native');select.removeAttribute('aria-hidden');select.removeAttribute('tabindex');shell.replaceWith(select);}});rules.appendChild(row);renumber();row.querySelector('select')?.focus();}});
 rules?.addEventListener('click',e=>{if(e.target.closest('[data-remove-rule]') && rules.children.length>1){e.target.closest('.np-rule').remove();renumber();}});
 document.querySelector('[data-program-assignment]')?.addEventListener('submit',e=>{const f=e.target;const target=f.elements.target.value.split(':');f.elements.scope_type.value=target[0];f.elements.scope_id.value=target[1];const ref=f.elements.program_ref.value.split(':');f.elements.program_id.value=ref[0]||'';f.elements.version.value=ref[1]||'';});
 document.querySelectorAll('[data-select-display]').forEach(button=>button.addEventListener('click',()=>{const target=document.getElementById('native-program-target');target.value='display:'+button.dataset.selectDisplay;document.getElementById('program-assignment')?.scrollIntoView({behavior:'smooth',block:'start'});target.focus();}));
 document.getElementById('program-preview')?.scrollIntoView({block:'start'});
})();
</script>
@endsection
