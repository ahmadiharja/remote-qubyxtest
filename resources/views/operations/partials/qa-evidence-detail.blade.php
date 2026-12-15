<tr id="qa-evidence-{{ $display->id }}" class="qa-evidence-row" data-ui-disclosure-panel hidden><td colspan="8">
    <div class="qa-evidence-detail">
        <div class="qa-evidence-detail-heading"><h3>Tests & reports · {{ $name }}</h3><button class="ui-icon-button" type="button" data-ui-disclosure-close="qa-evidence-{{ $display->id }}" aria-label="Close evidence details"><i data-lucide="x" aria-hidden="true"></i></button></div>
        <dl class="qa-evidence-detail-grid">
            <div><dt>Display and location</dt><dd>#{{ $display->id }} · {{ $display->serial ?: 'Serial unknown' }}</dd><dd>{{ $display->workstation?->workgroup?->facility?->name }} → {{ $display->workstation?->workgroup?->name }} → {{ $display->workstation?->name }}</dd></div>
            <div><dt>QA result and clinical use</dt><dd>{{ \App\Services\Operations\QaOverviewRows::resultLabel($s) }} · {{ $clinicalLabel }}</dd>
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
            <div><dt>Policy application</dt>
            @if($qa['regulation'])<dd>Client regulation · {{ $qa['regulation'] }}</dd>@endif
            <dd><a class="op-link" href="{{ route('displays.scheduler', ['task_family' => 'qatasks', 'display_id' => $display->id]) }}">Regulation QA schedules ({{ $qa['schedules'] }})</a></dd>
            @if($s['next_check'])<dd><a class="op-link" href="{{ route('displays.scheduler', ['task_family' => 'caltasks', 'display_id' => $display->id]) }}">{{ ucfirst($s['next_check']['frequency'] ?: 'Scheduled') }} · {{ $s['next_check']['name'] }}</a></dd>@endif
            @if($s['effective_program'] ?? null)<dd>{{ $s['effective_program']['name'] }} · r{{ $s['effective_program']['version'] }} · {{ ucfirst($s['effective_program']['scope_type']) }}</dd>@endif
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
        <p class="ui-table-secondary">{{ $connection['explanation'] }} Times shown in {{ $timezone }}.</p>
    </div>
</td></tr>
