<section class="ld-panel">
    <div class="ld-panel-head">
        <h2>{{ $tab === 'overview' ? __('Recent reports') : __('History') }} <span class="ld-total">{{ number_format($historyCount) }}</span></h2>
        <div class="ld-actions">
            @if($tab === 'history' && $historyCount)
                <a class="ld-link" href="{{ route('history.reports', $reportScope + ['export'=>'pdf']) }}"><i data-lucide="file-text"></i>{{ __('PDF report') }}</a>
            @endif
            <a class="ld-link" href="{{ $tab === 'overview' ? $pageUrl('history') : $reportsUrl }}">{{ __('All reports') }} <i data-lucide="arrow-right"></i></a>
        </div>
    </div>
    @if($history->isNotEmpty())
        <div class="ld-scroll">
            <table class="ld-adaptive">
                <thead><tr>
                    <th>{{ __('Measurement') }}</th><th>{{ __('Display') }}</th><th>{{ __('GSDF deviation') }}</th>
                    <th>{{ __('L max') }}</th><th>{{ __('Result') }}</th><th><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr></thead>
                <tbody>
                    @foreach($history as $row)
                        <tr>
                            <td data-label="{{ __('Measurement') }}">
                                <strong class="ld-test-name">{{ $row['name'] }}</strong>
                                <small>{{ $row['at'] }}@if($row['regulation']) · {{ $row['regulation'] }}@endif</small>
                            </td>
                            <td data-label="{{ __('Display') }}"><a class="ld-link" href="{{ route('lum.display.show', $row['displayId']) }}">{{ $displayNames[$row['displayId']] }}</a></td>
                            <td data-label="{{ __('GSDF deviation') }}">{{ $row['gsdf'] ?? '—' }}</td>
                            <td data-label="{{ __('L max') }}">{{ $row['lmax'] ?? '—' }}</td>
                            <td data-label="{{ __('Result') }}">@include('displays.workspace-badge', ['badge'=>$row['result']])</td>
                            <td data-label="{{ __('Actions') }}">
                                <a class="ld-link" href="{{ $reportUrl($row['id']) }}" aria-label="{{ __('View report') }} · {{ $row['name'] }} · {{ $row['at'] }}">{{ __('View report') }} <i data-lucide="arrow-up-right"></i></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($tab === 'history' && $historyCount > $history->count())
            <a class="ld-link ld-more" href="{{ $reportsUrl }}">{{ __('See all :count reports', ['count'=>number_format($historyCount)]) }} <i data-lucide="arrow-right"></i></a>
        @endif
    @else
        <p class="ld-empty">{{ __('No reports for this workstation yet.') }}</p>
    @endif
</section>
