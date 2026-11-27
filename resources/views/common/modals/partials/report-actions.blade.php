<div class="report-actions" data-report-actions>
    <button type="button" class="report-actions-trigger" data-report-menu-toggle aria-haspopup="menu" aria-expanded="false">
        <i data-lucide="file-text" aria-hidden="true"></i>{{ __('Report') }}<i data-lucide="chevron-down" aria-hidden="true"></i>
    </button>
    <div class="report-actions-menu" data-report-menu role="menu" hidden>
        <a @if(isset($prefix)) id="{{ $prefix }}-print" @endif
           @if(isset($printBinding)) :href="{{ $printBinding }}" @else href="#" @endif
           data-report-preview role="menuitem" target="_blank" rel="noopener"><i data-lucide="eye" aria-hidden="true"></i>{{ __('Report preview') }}</a>
        <a @if(isset($prefix)) id="{{ $prefix }}-download" @endif
           @if(isset($printBinding)) :href="({{ $printBinding }}) ? ({{ $printBinding }}) + (({{ $printBinding }}).includes('?') ? '&' : '?') + 'download=1' : null" @else href="#" @endif
           data-report-download role="menuitem" download><i data-lucide="download" aria-hidden="true"></i>{{ __('Download PDF') }}</a>
        <button type="button" data-report-customize role="menuitem"><i data-lucide="sliders-horizontal" aria-hidden="true"></i>{{ __('Customize report') }}</button>
    </div>
</div>
