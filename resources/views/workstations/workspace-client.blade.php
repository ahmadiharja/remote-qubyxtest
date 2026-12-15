<section class="ld-panel mb-4">
    <div class="ld-panel-head">
        <h2>{{ __('Client & hardware') }}</h2>
        @if($canManage)
            <a class="ld-link" href="{{ \App\Support\ModalNavigation::url('workstation', $station->id, 'move') }}">
                <i data-lucide="move-horizontal"></i>{{ __('Move') }}
            </a>
        @endif
    </div>
    <dl class="ld-facts">
        @foreach($facts + ['Client version'=>$version, 'Client last sync'=>$clientSync, 'Time zone'=>$timezone] + $policies as $label => $value)
            <div><dt>{{ __($label) }}</dt><dd>{{ filled($value) ? $value : (array_key_exists($label, $policies) ? __('None assigned') : '—') }}</dd></div>
        @endforeach
    </dl>
</section>
<section class="ld-panel mb-4">
    <div class="ld-panel-head">
        <h2>{{ __('Attached displays') }} <small>{{ $rows->count() }}</small></h2>
        @if($rows->isNotEmpty())
            <a class="ld-link" href="{{ route('history.reports', $reportScope + ['export' => 'pdf']) }}">
                <i data-lucide="file-text"></i>{{ __('PDF report') }}
            </a>
        @endif
    </div>
    @if($rows->isNotEmpty())
        <div class="ld-scroll">
            <table class="ld-adaptive">
                <thead><tr>
                    <th>{{ __('Display') }}</th><th>{{ __('QA result') }}</th><th>{{ __('QA schedule') }}</th>
                    <th>{{ __('Connection') }}</th><th>{{ __('History') }}</th>
                </tr></thead>
                <tbody>
                    @foreach($rows as $row)
                        @php
                            $display = $row['display'];
                            $qa = $row['status'];
                            $skip = $excluded->has($display->id);
                            $resultTone = match ($qa['result']) { 'pass' => 'success', 'failed', 'run_error' => 'danger', default => 'neutral' };
                            $scheduleTone = match ($qa['schedule']) { 'overdue' => 'danger', 'due_today' => 'warning', 'on_time' => 'success', default => 'neutral' };
                        @endphp
                        <tr>
                            <td data-label="{{ __('Display') }}">
                                <a class="ld-link" href="{{ route('lum.display.show', $display->id) }}">{{ $displayNames[$display->id] }}</a>
                                <small>{{ $display->serial ?: __('Unknown serial') }}</small>
                            </td>
                            <td data-label="{{ __('QA result') }}">
                                <span class="ld-badge" data-tone="{{ $skip ? 'neutral' : $resultTone }}">{{ $skip ? __('Excluded') : __(\App\Services\Operations\QaOverviewRows::resultLabel($qa)) }}</span>
                            </td>
                            <td data-label="{{ __('QA schedule') }}">
                                @if($skip)
                                    —
                                @else
                                    <span class="ld-badge" data-tone="{{ $scheduleTone }}">{{ __(\App\Services\Operations\QaOverviewRows::scheduleLabel($qa)) }}</span>
                                    @if($qa['next_due_at'])<small>{{ \App\Services\Operations\TaskSyncPresentation::time($qa['next_due_at'], $timezone) }}</small>@endif
                                @endif
                            </td>
                            <td data-label="{{ __('Connection') }}"><span class="ld-contact" title="{{ $row['connection']['explanation'] }}" data-tone="{{ $row['connection']['tone'] }}">{{ __($row['connection']['label']) }}</span></td>
                            <td data-label="{{ __('History') }}"><a class="ld-link" href="{{ route('lum.display.show', ['id' => $display->id, 'tab' => 'history']) }}">{{ __('View results') }} <i data-lucide="arrow-right"></i></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="ld-empty">{{ __('No displays have been reported by this workstation.') }}</p>
    @endif
</section>
