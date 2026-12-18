<div class="report-row-actions">
    <a class="report-row-view" href="{{ $reportUrl($historyId) }}" aria-label="{{ __('View report') }} · {{ $label }}">{{ __('View report') }}</a>
    <a class="report-row-pdf" href="{{ url('histories/'.$historyId.'/preview?download=1') }}" download
       aria-label="{{ __('Download PDF') }} · {{ $label }}" title="{{ __('Download PDF') }}">
        @include('common.partials.report-pdf-icon')
    </a>
</div>
