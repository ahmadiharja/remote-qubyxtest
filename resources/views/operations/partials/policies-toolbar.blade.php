@php
    $policyContext = array_filter(['facility_id' => $policyFacilityId ?? null, 'kind' => $policyKind], fn ($value) => $value !== null && $value !== '');
@endphp
<header class="qaw-policies-toolbar" aria-label="Policies workspace">
    <div class="qaw-policies-title"><i data-lucide="shield-check" aria-hidden="true"></i><h1>Policies</h1></div>
    <nav class="qaw-kind" aria-label="Policy kind">
        @foreach(['qa' => 'QA', 'calibration' => 'Calibration'] as $code => $label)
            <a href="{{ route('operations.policies', array_merge($policyContext, ['kind' => $code])) }}" @if($policyKind === $code) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="qaw-policy-actions" role="group" aria-label="Policy actions">
        <button type="button" class="op-btn" data-quality-compatibility-open title="Policy and regulation compatibility with the PC client">Experimental <i data-lucide="info" aria-hidden="true"></i></button>
        <button type="button" class="op-btn" data-policy-guide-open><i data-lucide="book-open" aria-hidden="true"></i><span>Policy guide</span></button>
        <a class="op-btn" href="{{ route('operations.overview', array_filter(['facility_id' => $policyFacilityId ?? null])) }}">QA results</a>
        <div class="qaw-policy-more" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false; $refs.actions.focus()">
            <button type="button" class="op-btn" x-ref="actions" @click="open = !open" :aria-expanded="open" aria-controls="policy-more-actions"><span>More</span><i data-lucide="chevron-down" aria-hidden="true"></i></button>
            <div id="policy-more-actions" class="qaw-policy-menu" x-show="open" x-cloak>
                <a href="{{ route('displays.scheduler', ['task_family' => $policyKind === 'qa' ? 'qatasks' : 'caltasks']) }}"><i data-lucide="calendar-days" aria-hidden="true"></i>Open Scheduler</a>
                @if($referenceWorkstationId)<a href="{{ route('operations.policies.library', ['workstation_id' => $referenceWorkstationId]) }}"><i data-lucide="monitor" aria-hidden="true"></i>Browse PC templates</a>@endif
                <div class="qaw-menu-section">Additional test plans</div>
                <a href="{{ route('operations.programs', $policyContext) }}">Manage additional plans</a>
                <a href="{{ route('operations.programs.assignments', $policyContext) }}">Assignments &amp; results</a>
                <p>Additional plans schedule individual tasks separately from the PC regulation suite.</p>
            </div>
        </div>
    </div>
</header>
