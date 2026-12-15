<div class="qa-overview ui-content-flow">
    <form method="get" class="op-panel ui-filter-panel qa-filter-panel" aria-label="Filter QA overview">
        @if($resultFilter)<input type="hidden" name="result" value="{{ $resultFilter }}">@endif
        @if($attention ?? false)<input type="hidden" name="attention" value="1">@endif
        <label><span class="op-label">Facility</span><x-facility-field :facilities="$facilities" :selected="$filters['facility_id']" /></label>
        <label><span class="op-label">Workgroup</span><select class="op-input" name="workgroup_id"><option value="">All workgroups</option>@foreach($workgroups as $group)<option value="{{ $group->id }}" @selected((string)$filters['workgroup_id']===(string)$group->id)>{{ $group->name ?? 'Workgroup #'.$group->id }}</option>@endforeach</select></label>
        <label><span class="op-label">Workstation</span><select class="op-input" name="workstation_id"><option value="">All workstations</option>@foreach($workstations as $station)<option value="{{ $station->id }}" @selected((string)$filters['workstation_id']===(string)$station->id)>{{ $station->name }}</option>@endforeach</select></label>
        <button class="op-btn op-btn-primary" type="submit">Apply filters</button>
    </form>
    @include('operations.partials.native-qa-overview')
    <div class="qa-summary-grid" aria-label="Filter displays by QA result">
        @php
            $summaryItems = [
                ['label'=>'All displays', 'count'=>$scopeTotal, 'result'=>null, 'accent'=>'scope', 'icon'=>'monitor'],
                ['label'=>'Failed / run error', 'count'=>($counts['failed'] ?? 0)+($counts['run_error'] ?? 0), 'result'=>'issue', 'accent'=>'issue', 'icon'=>'shield-alert'],
                ['label'=>'No result', 'count'=>$counts['no_result'] ?? 0, 'result'=>'no_result', 'accent'=>'unknown', 'icon'=>'circle-dashed'],
                ['label'=>'Pass', 'count'=>$counts['pass'] ?? 0, 'result'=>'pass', 'accent'=>'pass', 'icon'=>'shield-check'],
            ];
        @endphp
        @foreach($summaryItems as $item)
            @php
                $active = ($resultFilter ?: null) === $item['result'];
            @endphp
            <a class="op-panel qa-summary-card" data-product-accent="{{ $item['accent'] }}" data-active="{{ $active ? 'true' : 'false' }}"
               href="{{ route('operations.overview',array_merge(request()->except('page','result'),$item['result'] ? ['result'=>$item['result']] : [])) }}"
               @if($active) aria-current="true" @endif aria-label="{{ $item['label'] }}: {{ $item['count'] }} displays. Filter results.">
                <span class="qa-summary-symbol" aria-hidden="true"><i data-lucide="{{ $item['icon'] }}"></i></span>
                <span class="qa-summary-copy"><span class="ui-table-secondary">{{ $item['label'] }}</span><strong class="qa-summary-value tabular-nums">{{ $item['count'] }}</strong></span>
                <i data-lucide="arrow-up-right" class="qa-summary-action" aria-hidden="true"></i>
            </a>
        @endforeach
    </div>
    @if($resultFilter)
        <div class="ui-active-filter" role="status"><span>Showing <strong>{{ $resultLabels[$resultFilter] ?? 'Failed / run error' }}</strong> · {{ $displays->total() }} displays</span><a class="op-link" href="{{ route('operations.overview',request()->except('result','page')) }}">Clear result filter <i data-lucide="x" aria-hidden="true"></i></a></div>
    @endif
    @if($attention ?? false)<div class="ui-active-filter" role="status"><span>Needs attention · {{ $displays->total() }} displays. Pending results, due tasks, blocked policies or missing client contact.</span><a class="op-link" href="{{ route('operations.overview',request()->except('attention','page')) }}">Clear attention filter</a></div>@endif
    <section class="op-panel qa-evidence-panel" aria-label="QA status by display">
        <div class="ui-section-heading"><div><h2 class="op-card-title">Additional check results</h2><p class="ui-table-secondary">Includes conformance checks, TG18-QC and assigned QA tests. Calibration runs are separate. These results do not certify completion of the regulation QA suite.</p></div><div class="flex flex-wrap items-center gap-3"><a class="op-btn" href="{{ route('operations.overview',array_merge(request()->except('page','attention'), ($attention ?? false) ? [] : ['attention'=>'1'])) }}" @if($attention ?? false) aria-current="true" @endif>Needs attention · {{ $attentionCount ?? 0 }}</a><span class="ui-result-count">{{ $displays->total() }} displays</span></div></div>
        <p class="ui-table-scroll-hint">Scroll sideways to see all columns.</p>
        <div class="ui-table-scroll"><table data-tw-table="qa-results" data-tw-total="{{ $displays->total() }}" data-tw-title="Additional check results" class="op-table qa-evidence-table"><colgroup><col class="qa-col-display"><col class="qa-col-scope"><col class="qa-col-clinical"><col class="qa-col-result"><col class="qa-col-schedule"><col class="qa-col-contact"><col class="qa-col-policy"><col class="qa-col-details"></colgroup><thead><tr><th>Display</th><th>Location</th><th>Clinical use</th><th>Recorded result</th><th>Schedule</th><th>Connection</th><th>Additional test plan / settings</th><th><span class="sr-only">Evidence details</span></th></tr></thead><tbody>
        @forelse($rows as $row)
            @php
                $display=$row['display']; $s=$row['status'];
                $timezone=\App\Support\ViewerClock::timezone(\App\Services\Operations\TaskSyncPresentation::timezone($display->workstation?->workgroup?->facility?->timezone));
                $name=trim(($display->manufacturer ?: 'Unknown').' '.($display->model ?: 'model'));
                $clinicalLabel=str_replace('_',' ',ucfirst($s['clinical_use']));
                $qaTone=$s['result']==='pass'?'good':(in_array($s['result'],['failed','run_error'])?'bad':'neutral');
                $programCompleted=($s['program_completed'] ?? false) && $s['schedule']==='no_schedule';
                $scheduleTone=$programCompleted?'good':match($s['schedule']) { 'overdue'=>'bad', 'due_today'=>'warn', 'on_time'=>'good', default=>'neutral' };
                $hasEvidence=$s['evidence'] && in_array($s['evidence']['source'] ?? null, ['legacy_qa_task', 'native_history'], true);
                $standalone = $s['result'] === 'not_applicable' ? [] : ($s['standalone_reports'] ?? []);
            @endphp
            <tr>
                <td><a class="op-link ui-table-primary ui-truncate" title="#{{ $display->id }} · {{ $name }}" href="{{ url('displays-management?display_id='.$display->id) }}">{{ $name }}</a><span class="ui-table-secondary ui-truncate" title="{{ $display->serial ?: 'Serial unknown' }}">{{ $display->serial ?: 'Serial unknown' }}</span></td>
                <td><span class="ui-truncate" title="{{ $display->workstation?->workgroup?->facility?->name }}">{{ $display->workstation?->workgroup?->facility?->name ?: '—' }}</span><span class="ui-table-secondary ui-truncate" title="{{ $display->workstation?->workgroup?->name }} / {{ $display->workstation?->name }}">{{ $display->workstation?->workgroup?->name }} / {{ $display->workstation?->name }}</span></td>
                <td><span class="ui-clinical-use">{{ $clinicalLabel }}</span></td>
                <td><span class="op-badge" data-tone="{{ $qaTone }}">{{ $resultLabels[$s['result']] ?? $s['result'] }}</span>
                    @if($s['expected_count'])<span class="ui-table-secondary qa-test-count">{{ $s['evidence_count'] }}/{{ $s['expected_count'] }} {{ $standalone ? 'tests credited' : 'tests recorded' }}</span>@endif
                    @if($standalone)
                        <a class="op-link ui-table-secondary" title="{{ $standalone[0]['name'] }} · Outside the assigned program" href="{{ route('history.reports', ['history_id' => $standalone[0]['id']]) }}">Standalone · {{ $resultLabels[$standalone[0]['result']] }} · {{ \Carbon\Carbon::createFromTimestampUTC($standalone[0]['observed_at'])->setTimezone($timezone)->format('d M') }}</a>
                    @endif
                    @if($s['expected_count'] === 1 && $hasEvidence && $s['evidence']['source'] === 'native_history' && $s['result'] !== 'not_applicable')
                        <a class="op-link ui-table-secondary ui-truncate" title="{{ $s['evidence']['name'] }}" href="{{ route('history.reports', ['history_id' => $s['evidence']['id']]) }}">{{ $s['evidence']['name'] }}</a>
                    @endif
                </td>
                <td><span class="op-badge" data-tone="{{ $scheduleTone }}">{{ $programCompleted ? 'Program completed' : ($scheduleLabels[$s['schedule']] ?? $s['schedule']) }}</span>
                    @if($s['next_check'] ?? null)
                        <a class="op-link ui-table-secondary" title="{{ $s['next_check']['name'] }}" href="{{ route('displays.scheduler', ['display_id' => $display->id, 'task_family' => 'caltasks']) }}">{{ ucfirst($s['next_check']['frequency'] ?: 'View schedule') }}</a>
                    @endif
                    @if($s['next_due_at'])<time class="ui-table-secondary ui-date" datetime="{{ $s['next_due_at'] }}">{{ \Carbon\Carbon::parse($s['next_due_at'])->setTimezone($timezone)->format('d M Y H:i') }}</time>@endif
                </td>
                <td><span class="op-badge" data-tone="{{ $s['connection']==='recent'?'good':($s['connection']==='stale'?'warn':'neutral') }}">{{ $connectionLabels[$s['connection']] }}</span>@if($s['last_connected_at'])<time class="ui-table-secondary ui-date" datetime="{{ $s['last_connected_at'] }}" title="Last contact · {{ $timezone }}">{{ \Carbon\Carbon::parse($s['last_connected_at'])->setTimezone($timezone)->format('d M Y H:i') }}</time>@endif</td>
                <td>@if($s['effective_program'] ?? null)<a class="op-link ui-truncate" title="{{ $s['effective_program']['name'] }}" href="{{ route('operations.programs.assignments',['facility_id'=>$display->workstation->workgroup->facility_id,'kind'=>'qa']) }}#program-display-{{ $display->id }}">{{ $s['effective_program']['name'] }}</a><span class="ui-table-secondary">r{{ $s['effective_program']['version'] }} · {{ ucfirst($s['effective_program']['scope_type']) }}</span>@endif
                @if($s['effective_policy'])<a class="op-link ui-truncate" title="{{ $s['effective_policy']['policy_name'] }}" href="{{ route('operations.policies',['policy_id'=>$s['effective_policy']['policy_id']]) }}">{{ $s['effective_policy']['policy_name'] }}</a><span class="ui-table-secondary">Settings v{{ $s['effective_policy']['version'] }}</span>@elseif(!($s['effective_program'] ?? null))<span class="ui-table-secondary">{{ $s['clinical_use']==='nonclinical' ? 'Not applicable' : 'None assigned' }}</span>@endif</td>
                <td><button id="qa-evidence-toggle-{{ $display->id }}" type="button" class="ui-detail-button" data-ui-disclosure="qa-evidence-{{ $display->id }}" aria-controls="qa-evidence-{{ $display->id }}" aria-expanded="false" aria-label="Evidence details for {{ $name }}">Show tests <i data-lucide="chevron-down" aria-hidden="true"></i></button></td>
            </tr>
            @unless(request()->attributes->get('table_workspace_export') === true)
            <tr id="qa-evidence-{{ $display->id }}" class="qa-evidence-row" data-ui-disclosure-panel hidden><td colspan="8">
                <div class="qa-evidence-detail">
                    <div class="qa-evidence-detail-heading"><h3>Tests & reports · {{ $name }}</h3><button class="ui-icon-button" type="button" data-ui-disclosure-close="qa-evidence-{{ $display->id }}" aria-label="Close evidence details"><i data-lucide="x" aria-hidden="true"></i></button></div>
                    <dl class="qa-evidence-detail-grid">
                        <div><dt>Display and location</dt><dd>#{{ $display->id }} · {{ $display->serial ?: 'Serial unknown' }}</dd><dd>{{ $display->workstation?->workgroup?->facility?->name }} → {{ $display->workstation?->workgroup?->name }} → {{ $display->workstation?->name }}</dd></div>
                        <div><dt>QA result and clinical use</dt><dd>{{ $resultLabels[$s['result']] ?? $s['result'] }} · {{ $clinicalLabel }}</dd>
                            @if($standalone)
                                <dd>{{ $s['evidence_count'] }} of {{ $s['expected_count'] }} tests credited. Only linked reports count toward the assigned program.</dd>
                            @else
                                <dd>{{ $s['result']==='not_applicable' ? 'QA not applicable' : ($s['result']!=='no_result' && $hasEvidence ? 'PerfectLum PC client-reported QA' : 'No current PC client QA result') }}</dd><dd>{{ $s['expected_count'] ? $s['evidence_count'].' of '.$s['expected_count'].' tests have recorded results' : 'No configured tests' }}</dd>
                            @endif
                            @if($s['clinical_use']==='unassigned')<dd>Clinical use needs explicit selection.</dd>@endif
                        </div>
                        <div>
                            @if($hasEvidence)<dt>Run evidence</dt><dd>{{ $s['evidence']['name'] ?: 'QA test' }} · @if($s['evidence']['source']==='native_history')<a class="op-link" href="{{ url('history-reports?history_id='.$s['evidence']['id']) }}">History #{{ $s['evidence']['id'] }}</a>@else PC client QA task #{{ $s['evidence']['id'] }}@endif</dd><dd class="ui-date">{{ \Carbon\Carbon::createFromTimestampUTC($s['evidence']['observed_at'])->setTimezone($timezone)->format('d M Y H:i') }} · {{ $timezone }}</dd>@elseif(!$standalone)<dt>Run evidence</dt><dd>No PC client QA run evidence.</dd>@endif
                            @if($standalone)
                                <dt>Standalone client reports</dt>
                                @foreach($standalone as $report)
                                    <dd><a class="op-link" href="{{ route('history.reports', ['history_id' => $report['id']]) }}">{{ $report['name'] }}</a> · {{ $resultLabels[$report['result']] }} · {{ \Carbon\Carbon::createFromTimestampUTC($report['observed_at'])->setTimezone($timezone)->format('d M Y H:i') }}</dd>
                                @endforeach
                            @endif
                        </div>
                        <div><dt>Policy application</dt>@if($s['effective_program'] ?? null)<dd>{{ $s['effective_program']['name'] }} · r{{ $s['effective_program']['version'] }} · {{ ucfirst($s['effective_program']['scope_type']) }}</dd>@endif
                        @if($s['effective_policy'])<dd>Shared settings: {{ $s['effective_policy']['policy_name'] }} · v{{ $s['effective_policy']['version'] }}</dd><dd>@if($s['policy_application']==='native_client_reported_matching')PerfectLum reported matching settings; QA result remains separate.@elseif($s['policy_application']==='native_queued')Native settings queued for sync.@elseif($s['policy_application']==='native_sent_unconfirmed')Settings sent; awaiting client echo.@elseif($s['policy_application']==='native_blocked')Native settings blocked; open policy target details.@elseif($s['policy_application']==='native_pending')Awaiting native settings reconciliation.@else Historical definition; not supported by the current PerfectLum client.@endif</dd>@else<dd>{{ ($s['effective_program'] ?? null) ? 'Shared QA settings: client configuration retained.' : ($s['clinical_use']==='nonclinical' ? 'QA not applicable.' : 'No policy assigned.') }}</dd>@endif</div>
                    </dl>
                    @if(!empty($s['scheduler_checks']) && $s['result'] !== 'not_applicable')
                    <div class="ui-table-scroll"><table class="op-table" aria-label="Client checks for {{ $name }}">
                        <thead><tr><th>Client check</th><th>Latest result</th><th>Report</th><th>Next run</th></tr></thead>
                        <tbody>@foreach($s['scheduler_checks'] as $type => $check)
                            @php($report = $check['evidence'] ?? null)
                            <tr>
                                <td>{{ $report['name'] ?? \App\Services\Operations\NativeDisplayProgram::TASKS[$type] }}</td>
                                <td>{{ $resultLabels[$report['result'] ?? 'no_result'] }}</td>
                                <td>@if($report)<a class="op-link" href="{{ route('history.reports', ['history_id' => $report['id']]) }}">History #{{ $report['id'] }}</a> · {{ \Carbon\Carbon::createFromTimestampUTC($report['observed_at'])->setTimezone($timezone)->format('d M Y H:i') }}@else — @endif</td>
                                <td>@if(isset($check['due'])){{ ucfirst($check['frequency'] ?: 'Scheduled') }} · {{ \Carbon\Carbon::createFromTimestampUTC($check['due'])->setTimezone($timezone)->format('d M Y H:i') }}@else No pending run @endif</td>
                            </tr>
                        @endforeach</tbody>
                    </table></div>
                    @endif
                    @if(!empty($s['program_tasks']))
                    <div class="ui-table-scroll"><table class="op-table" aria-label="Assigned QA tasks for {{ $name }}"><thead><tr><th>Assigned task</th><th>Delivery</th><th>Recorded result</th><th>Report</th></tr></thead><tbody>
                    @foreach($s['program_tasks'] as $task)
                        @php($review=in_array($task['state'],['blocked','conflict','needs_reschedule','web_override'],true))
                        <tr><td>{{ $task['name'] }}</td><td><span class="op-badge" data-tone="{{ $review?'warn':'info' }}">{{ $review?ucfirst(str_replace('_',' ',$task['state'])):($task['received']?'Client reported':ucfirst(str_replace('_',' ',$task['state']))) }}</span></td><td><span class="op-badge" data-tone="{{ $task['result']==='pass'?'good':($task['result']==='failed'?'bad':'neutral') }}">{{ $task['result']==='unscored'?'Unscored pattern':($resultLabels[$task['result']] ?? 'No result') }}</span></td><td>@if($task['history_id'])<a class="op-link" href="{{ route('history.reports',['history_id'=>$task['history_id']]) }}">History #{{ $task['history_id'] }}</a>@else<span class="ui-table-secondary">No linked result</span>@endif</td></tr>
                    @endforeach
                    </tbody></table></div>
                    @endif
                    <p class="ui-table-secondary">Times shown in {{ $timezone }}. Results reflect the latest evidence received from the client.</p>
                </div>
            </td></tr>
            @endunless
        @empty<tr><td colspan="8"><div class="ui-empty-state"><i data-lucide="monitor" aria-hidden="true"></i><strong>No displays match this scope and result</strong><span>Adjust the filters to see other displays.</span></div></td></tr>@endforelse
        </tbody></table></div>
        <x-table-pagination :paginator="$displays" label="Display evidence pagination" />
    </section>
    <p class="qaw-footnote"><i data-lucide="info" aria-hidden="true"></i><span>Results cover the configured checks with client evidence. A passed test plan does not establish completion of a full Acceptance or Constancy suite. Times follow your account’s facility timezone.</span></p>
</div>
