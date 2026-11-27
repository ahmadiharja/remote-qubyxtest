@php
    $policySection = $policySection ?? 'settings';
    $policyKind = $policyKind ?? 'qa';
    $policyContext = array_filter(['facility_id' => $policyFacilityId ?? null, 'kind' => $policyKind], fn ($v) => $v !== null && $v !== '');
    $policySections = [
        'settings' => ['label'=>'Settings presets','route'=>'operations.policies','heading'=>'Set the values. Apply them on the map.','description'=>'Reusable QA or calibration settings for a workstation. Drag a preset onto an entity, or choose Attach, then review the impact.','scope'=>'Shared by workstation'],
        'programs' => ['label'=>'Test plans','route'=>'operations.programs','heading'=>'Define the checks and their schedules.','description'=>'Build a reusable plan using tasks supported by PerfectLum. Each display can have its own plan. Publishing saves a version; applying it sends the tasks.','scope'=>'Configurable per display'],
        'assignments' => ['label'=>'Apply & monitor','route'=>'operations.programs.assignments','heading'=>'Apply a plan. Follow its delivery and results.','description'=>'Select a target and published version, preview the change, then confirm. Review each display below to see what the PC received and completed.','scope'=>'Per-display deployment'],
    ];
    $current = $policySections[$policySection];
@endphp
<div class="qaw-nav"><nav class="qaw-kind" aria-label="Policy kind">
@foreach(['qa'=>'QA Policies','calibration'=>'Calibration Policies'] as $code=>$label)<a href="{{ route('operations.policies',array_merge($policyContext,['kind'=>$code])) }}" @if($policyKind===$code && $policySection==='settings') aria-current="true" @endif>{{ $label }}</a>@endforeach
</nav><a class="op-btn" href="{{ route('displays.scheduler',['task_family'=>$policyKind==='qa' ? 'qatasks':'caltasks']) }}">Open Scheduler</a></div>
@if($policySection==='settings')
<div class="qaw-context"><div><h2>{{ $policyKind==='qa' ? 'Choose a regulation. Apply it to your workstations.' : 'Set calibration targets. Apply them consistently.' }}</h2><p>Drag a preset onto a facility, workgroup or workstation, then review the impact. Workstation assignments take priority over workgroup and facility assignments. Schedules and results are recorded per display.</p></div><span class="qaw-scope">Workstation settings</span></div>
<details style="margin:12px 0"><summary class="text-sm">Existing additional test plans</summary><p class="text-sm">These plans schedule individual calibration and verification tasks. They remain separate from the PC regulation suite.</p><a class="op-btn" href="{{ route('operations.programs',$policyContext) }}">Manage additional plans</a> <a class="op-btn" href="{{ route('operations.programs.assignments',$policyContext) }}">Assignments & results</a></details>
@else
<div class="qaw-context"><div><h2>{{ $current['heading'] }}</h2><p>Additional tasks use their own schedules. They do not establish completion of a regulation suite.</p></div></div>
<nav class="qaw-nav-pages"><a href="{{ route('operations.programs',$policyContext) }}">Additional plans</a><a href="{{ route('operations.programs.assignments',$policyContext) }}">Assignments & results</a></nav>
@endif
