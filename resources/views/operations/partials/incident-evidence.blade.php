<section class="op-panel overflow-hidden" aria-labelledby="client-evidence">
    <div class="border-b border-slate-200 px-4 py-3">
        <h2 class="op-card-title" id="client-evidence">PerfectLum reports and overdue tasks</h2>
        <p class="op-muted">Live evidence for the selected facility scope. State, severity and search apply to recorded findings below.</p>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <span class="op-badge" data-tone="{{ $evidence['counts']['failed'] ? 'bad' : 'neutral' }}">Latest result failed · {{ $evidence['counts']['failed'] }}</span>
            <span class="op-badge" data-tone="{{ $evidence['counts']['overdue'] ? 'warn' : 'neutral' }}">Overdue tasks · {{ $evidence['counts']['overdue'] }}</span>
            <span class="op-badge" data-tone="{{ $evidence['counts']['passed_since'] ? 'good' : 'neutral' }}">Passed since failure · {{ $evidence['counts']['passed_since'] }}</span>
        </div>
        <p class="op-muted mt-2">{{ $evidence['failed_runs'] }} failed calibration or conformance runs, grouped by display and test. Only a later pass on the same test clears a failure here.</p>
    </div>
    @if($evidence['rows']->isNotEmpty())
        @php
            $evidenceZone = \App\Support\ViewerClock::timezone();
        @endphp
        <div class="overflow-x-auto">
            <table class="op-table">
                <thead><tr><th>Display</th><th>Test or task</th><th>Status</th><th>Last failure or due date · {{ $evidenceZone }}</th><th>Evidence</th></tr></thead>
                <tbody>
                @foreach($evidence['rows'] as $item)
                    @php
                        $display = $item['display'];
                        $overdue = $item['state'] === 'overdue';
                        $passed = $item['state'] === 'passed_since';
                    @endphp
                    <tr>
                        <td><a class="op-link" href="{{ route('lum.display.show', $display->id) }}">{{ trim($display->manufacturer.' '.$display->model) ?: 'Display #'.$display->id }}</a>
                            <div class="op-muted">{{ $display->serial }} · {{ $display->workstation->name }} · {{ $display->workstation->workgroup->facility->name }}</div>
                        </td>
                        <td>{{ $item['name'] ?: 'Display test' }}
                            @if(!$overdue)<div class="op-muted">{{ $item['count'] }} {{ $item['count'] === 1 ? 'failed run' : 'failed runs' }}</div>@endif
                        </td>
                        <td><span class="op-badge" data-tone="{{ $overdue ? 'warn' : ($passed ? 'good' : 'bad') }}">{{ $overdue ? 'Overdue' : ($passed ? 'Passed since failure' : 'Failed') }}</span></td>
                        <td class="tabular-nums">{{ \Carbon\Carbon::createFromTimestampUTC($item['at'])->setTimezone($evidenceZone)->format('d M Y H:i') }}</td>
                        <td><a class="op-link" href="{{ $item['url'] }}">{{ $overdue ? 'View task #'.$item['task_id'] : 'Failed report #'.$item['id'] }}</a>
                            @if($passed)
                                <div><a class="op-link" href="{{ route('history.reports', ['history_id' => $item['pass']['id']]) }}">Passed · {{ \Carbon\Carbon::createFromTimestampUTC($item['pass']['at'])->setTimezone($evidenceZone)->format('d M Y H:i') }}</a></div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($evidence['rows']->hasPages())<x-table-pagination :paginator="$evidence['rows']" label="Client evidence pagination" />@endif
    @endif
</section>
