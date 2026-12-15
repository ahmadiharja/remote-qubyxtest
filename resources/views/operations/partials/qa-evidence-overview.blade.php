@php
    $scopeParams = array_filter($filters + ['monitored' => $monitorOnly ? 1 : null]);
    $tabs = [
        [$monitorOnly ? 'Monitored' : 'All displays', 'total', []],
        ['QA failed', 'issue', ['result' => 'issue']],
        ['Overdue', 'overdue', ['schedule' => 'overdue']],
        ['Not tested', 'not_tested', ['result' => 'not_tested']],
        ['Offline', 'offline', ['connection' => 'offline']],
        ['Passed', 'pass', ['result' => 'pass']],
        ['Needs attention', 'attention', ['attention' => '1']],
    ];
    $customSelection = !in_array($selected, array_column($tabs, 2));
    $timezone = \App\Support\ViewerClock::timezone();
    $exporting = request()->attributes->get('table_workspace_export') === true;
@endphp
@if($exporting)
    {{-- Keep pre-existing regulation exports available without duplicating the operator's list. --}}
    @include('operations.partials.native-qa-overview')
@endif
<div class="qa-overview ui-content-flow">
    <link rel="stylesheet" href="{{ asset('assets/lum-qa-status.css') }}?v={{ filemtime(public_path('assets/lum-qa-status.css')) }}">
    <x-page-header :title="$title" icon="scan-eye">
        <x-slot name="actions">@include('operations.partials.quality-actions')</x-slot>
    </x-page-header>
    <form method="get" class="op-panel ui-filter-panel qa-filter-panel" aria-label="Filter QA overview">
        @foreach($selected as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
        <label><span class="op-label">Facility</span><x-facility-field :facilities="$facilities" :selected="$filters['facility_id']" /></label>
        <label><span class="op-label">Workgroup</span><select class="op-input" name="workgroup_id"><option value="">All workgroups</option>@foreach($workgroups as $group)<option value="{{ $group->id }}" @selected((string)$filters['workgroup_id']===(string)$group->id)>{{ $group->name ?? 'Workgroup #'.$group->id }}</option>@endforeach</select></label>
        <label><span class="op-label">Workstation</span><select class="op-input" name="workstation_id"><option value="">All workstations</option>@foreach($workstations as $station)<option value="{{ $station->id }}" @selected((string)$filters['workstation_id']===(string)$station->id)>{{ $station->name }}</option>@endforeach</select></label>
        <label class="lqa-monitored"><input type="checkbox" name="monitored" value="1" @checked($monitorOnly)> Monitored displays only</label>
        <button class="op-btn op-btn-primary" type="submit">Apply filters</button>
    </form>

    <div class="lqa-summary" data-live-fragment="lum-qa-filters">
        @if($monitorOnly || $customSelection || $filters['workstation_id'] || $filters['workgroup_id'] || request()->filled('facility_id') && $facilities->count() > 1)
            <div class="lqa-scope">
                @if($monitorOnly)<strong>Monitored displays only</strong>@endif
                @if($filters['facility_id'])<span>{{ $facilities->firstWhere('id', $filters['facility_id'])?->name }}</span>@endif
                @if($filters['workgroup_id'])<span>{{ $workgroups->firstWhere('id', $filters['workgroup_id'])?->name }}</span>@endif
                @if($filters['workstation_id'])<span>{{ $workstations->firstWhere('id', $filters['workstation_id'])?->name }}</span>@endif
                @if($customSelection)<span>{{ $resultLabels[$selected['result'] ?? ''] ?? 'Filtered results' }} · {{ $displays->total() }}</span>@endif
                <a class="op-link" href="{{ route('operations.overview') }}">Clear filters</a>
            </div>
        @endif
        <nav class="lqa-chips" aria-label="Filter displays by QA status">
            @foreach($tabs as [$label, $key, $params])
                <a href="{{ route('operations.overview', $scopeParams + $params) }}" @if($selected == $params) aria-current="page" @endif
                    @if($key === 'issue') title="Failed checks or run errors" @endif>
                    {{ $label }} <span>{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>
    </div>

    <section class="op-panel qa-evidence-panel" aria-label="QA status by display">
        <div class="ui-table-scroll">
            <table data-tw-table="qa-results" data-tw-total="{{ $displays->total() }}" data-tw-title="QA Overview" class="op-table qa-evidence-table">
            <thead><tr>
                <th>Display</th><th hidden>Clinical use</th><th>Location</th><th>QA result</th><th>Schedule</th>
                <th>Connection</th><th>Policy</th><th><span class="sr-only">Evidence details</span></th>
            </tr></thead>
            <tbody>
            @forelse($rows as $row)
                @php
                    $display = $row['display'];
                    $s = $row['status'];
                    $connection = $row['connection'];
                    $qa = $nativeQa[$display->id];
                    $station = $display->workstation;
                    $group = $station->workgroup;
                    $path = implode(' / ', [$group->facility->name, $group->name, $station->name]);
                    $name = trim(($display->manufacturer ?: 'Unknown').' '.($display->model ?: 'model'));
                    $clinicalLabel = str_replace('_', ' ', ucfirst($s['clinical_use']));
                    $qaTone = match ($s['result']) { 'pass' => 'good', 'failed','run_error' => 'bad', default => 'neutral' };
                    $scheduleTone = match ($s['schedule']) { 'overdue' => 'bad', 'due_today' => 'warn', 'on_time' => 'good', default => 'neutral' };
                    $hasEvidence = $s['evidence'] && in_array($s['evidence']['source'] ?? null, ['legacy_qa_task','native_history'], true);
                    $standalone = $s['result'] === 'not_applicable' ? [] : ($s['standalone_reports'] ?? []);
                    $program = $s['effective_program'];
                    $policy = $program ?? $s['effective_policy'];
                    $policyName = $policy['name'] ?? $policy['policy_name'] ?? null;
                    $source = match ($policy['scope_type'] ?? '') {
                        'managed_default' => 'Managed default', 'display' => 'This display',
                        'workstation' => 'Workstation · '.$station->name, 'workgroup' => 'Workgroup · '.$group->name,
                        'facility' => 'Facility · '.$group->facility->name, default => null,
                    };
                @endphp
                <tr>
                    <td>
                        <a class="op-link ui-table-primary ui-truncate" title="{{ $name }}" href="{{ route('lum.display.show', $display->id) }}">{{ $name }}</a>
                        <span class="ui-table-secondary ui-truncate" title="{{ $display->serial ?: 'Serial unknown' }}">{{ $display->serial ?: 'Serial unknown' }}</span>
                        @if($qa['excluded'])<span class="ui-table-secondary">Excluded from testing</span>@endif
                    </td>
                    <td hidden>{{ $clinicalLabel }}</td>
                    <td title="{{ $path }}"><span class="ui-truncate">{{ $group->name }}</span><span class="ui-table-secondary ui-truncate">{{ $station->name }}</span></td>
                    <td>
                        <span class="op-badge" data-tone="{{ $qaTone }}">{{ \App\Services\Operations\QaOverviewRows::resultLabel($s) }}</span>
                        @if($s['expected_count'])
                            <span class="ui-table-secondary">{{ $s['evidence_count'] }}/{{ $s['expected_count'] }} {{ $standalone ? 'credited' : 'recorded' }}</span>
                        @endif
                        @if($standalone)
                            <a class="op-link ui-table-secondary" title="{{ $standalone[0]['name'] }} · Outside the assigned program" href="{{ route('history.reports', ['history_id' => $standalone[0]['id']]) }}">Standalone · {{ $resultLabels[$standalone[0]['result']] }}</a>
                        @endif
                    </td>
                    <td>
                        <a class="lqa-schedule" title="Tasks and schedule for {{ $name }}" href="{{ route('lum.display.show', ['id' => $display->id, 'tab' => 'tasks']) }}">
                            <span class="op-badge" data-tone="{{ $scheduleTone }}">{{ \App\Services\Operations\QaOverviewRows::scheduleLabel($s) }}</span>
                        </a>
                        @if($s['next_due_at'])<time class="ui-table-secondary" datetime="{{ $s['next_due_at'] }}" title="Next QA · {{ $timezone }}">{{ \Carbon\Carbon::parse($s['next_due_at'])->setTimezone($timezone)->format('d M Y, H:i') }}</time>@endif
                    </td>
                    <td>
                        <span class="op-badge" data-tone="{{ $connection['tone'] }}" title="{{ $connection['explanation'] }}">{{ $connection['label'] }}</span>
                        @if($connection['lastContactFormatted'])<span class="ui-table-secondary" title="Last server contact · {{ $timezone }}">{{ $connection['lastContactFormatted'] }}</span>@endif
                    </td>
                    <td>
                        @if($policy)
                            <a class="op-link ui-truncate" title="{{ $policyName }}" href="{{ $program ? route('operations.programs.assignments', ['facility_id' => $group->facility_id, 'kind' => 'qa']).'#program-display-'.$display->id : route('operations.policies', ['policy_id' => $policy['policy_id']]) }}">{{ $policyName }}</a>
                            <span class="ui-table-secondary ui-truncate" title="{{ $source }}">{{ $source }}</span>
                        @else
                            <span class="ui-table-secondary">{{ $s['clinical_use'] === 'nonclinical' ? 'Not applicable' : 'None assigned' }}</span>
                            @if($qa['regulation'] && $s['clinical_use'] !== 'nonclinical')
                                <span class="ui-table-secondary ui-truncate" title="Client regulation">PC &#183; {{ $qa['regulation'] }}</span>
                            @endif
                        @endif
                    </td>
                    <td class="lqa-actions">
                        <button id="qa-evidence-toggle-{{ $display->id }}" type="button" class="ui-detail-button" data-ui-disclosure="qa-evidence-{{ $display->id }}" aria-controls="qa-evidence-{{ $display->id }}" aria-expanded="false" aria-label="Show tests for {{ $name }} {{ $display->serial }}">Tests <i data-lucide="chevron-down" aria-hidden="true"></i></button>
                        @if($hasEvidence && $s['evidence']['source'] === 'native_history' && $s['result'] !== 'not_applicable')
                            <a class="op-link" title="{{ $s['evidence']['name'] }}" href="{{ route('history.reports', ['history_id' => $s['evidence']['id']]) }}">View report</a>
                        @endif
                    </td>
                </tr>
                @unless($exporting)
                    @include('operations.partials.qa-evidence-detail')
                @endunless
            @empty
                <tr><td colspan="8"><div class="ui-empty-state"><strong>No displays match these filters</strong><a class="op-link" href="{{ route('operations.overview', $scopeParams) }}">Show all displays in scope</a></div></td></tr>
            @endforelse
            </tbody>
            </table>
        </div>
        <x-table-pagination :paginator="$displays" label="Display evidence pagination" />
    </section>
    <p class="qaw-footnote">Results cover recorded checks. Open Tests to verify program coverage and separate client reports. Times in {{ $timezone }}.</p>
</div>
