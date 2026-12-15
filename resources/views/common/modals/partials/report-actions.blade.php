<div class="report-actions" data-report-actions>
    <button type="button" data-report-customize><i data-lucide="sliders-horizontal" aria-hidden="true"></i>{{ __('Customize') }}</button>
    <a @if(isset($prefix)) id="{{ $prefix }}-print" @endif
       @if(isset($printBinding)) :href="{{ $printBinding }}" @else href="#" @endif
       data-report-preview target="_blank" rel="noopener"><i data-lucide="eye" aria-hidden="true"></i>{{ __('Preview') }}</a>
    <a @if(isset($prefix)) id="{{ $prefix }}-download" @endif
       @if(isset($printBinding)) :href="({{ $printBinding }}) ? ({{ $printBinding }}) + (({{ $printBinding }}).includes('?') ? '&' : '?') + 'download=1' : null" @else href="#" @endif
       data-report-download download><i data-lucide="download" aria-hidden="true"></i>{{ __('Download PDF') }}</a>
</div>
