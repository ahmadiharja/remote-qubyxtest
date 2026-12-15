@once
<link rel="stylesheet" href="{{ asset('assets/history-report-actions.css') }}?v=20261109-figma-3">
<script src="{{ asset('assets/history-report-pdf-charts.js') }}?v=20261109-figma-3" defer></script>
<script src="{{ session('platform', 'perfectlum') === 'perfectlum' ? Vite::asset('public/assets/history-report-actions.js') : asset('assets/history-report-actions.js').'?v=20261109-figma-3' }}" defer></script>
<div id="report-customizer" class="report-customizer" hidden>
    <div class="report-customizer-scrim" data-report-custom-close></div>
    <section role="dialog" aria-modal="true" aria-labelledby="report-custom-title" class="report-customizer-panel" data-live-editing="false">
        <header><div><span>{{ __('PDF report') }}</span><h2 id="report-custom-title">{{ __('Customize report') }}</h2></div><button type="button" data-report-custom-close aria-label="{{ __('Close report settings') }}"><i data-lucide="x" aria-hidden="true"></i></button></header>
        <form id="report-custom-form">
            <div class="report-customizer-body">
                <fieldset><legend>{{ __('Template') }}</legend>
                    <label class="report-template-choice"><input type="radio" name="template" value="template2" checked><span><strong>{{ __('Template 2') }} <small>{{ __('Default') }}</small></strong><span>{{ __('Display information and a grid of recorded results and charts.') }}</span></span><span class="report-template-icon" aria-hidden="true"><b></b><i></i><i></i><i></i><i></i></span></label>
                    <label class="report-template-choice"><input type="radio" name="template" value="template1"><span><strong>{{ __('Template 1') }}</strong><span>{{ __('The original report, with results arranged in a continuous document.') }}</span></span><span class="report-template-icon report-template-icon-classic" aria-hidden="true"><i></i><i></i><i></i><i></i></span></label>
                </fieldset>
                <fieldset><legend>{{ __('Document') }}</legend><div class="report-custom-fields">
                    <label>{{ __('Paper size') }}<select name="paper"><option value="A4">A4</option><option value="Letter">Letter</option><option value="A3">A3</option></select></label>
                    <label>{{ __('Orientation') }}<select name="orientation"><option value="landscape">{{ __('Landscape') }}</option><option value="portrait">{{ __('Portrait') }}</option></select></label>
                </div></fieldset>
                <fieldset data-report-grid-options><legend>{{ __('Chart layout') }}</legend><div class="report-grid-options">
                    @foreach(['2x3' => [2,3], '1x2' => [1,2], '2x2' => [2,2]] as $value => [$columns,$rows])
                        <label><input type="radio" name="grid" value="{{ $value }}" @checked($value==='2x3')><span class="report-grid-icon" style="--report-grid-columns:{{ $columns }};--report-grid-rows:{{ $rows }}" aria-hidden="true">@for($cell=0;$cell<$columns*$rows;$cell++)<i></i>@endfor</span><strong>{{ $columns }} × {{ $rows }}</strong><small>{{ $columns }} {{ $columns===1 ? 'column' : 'columns' }} · {{ $rows }} rows</small></label>
                    @endforeach
                </div></fieldset>
                <fieldset><legend>{{ __('Include in report') }}</legend>
                    @foreach(['charts' => 'Charts', 'measurements' => 'Measurements and results', 'questions' => 'Questions and answers', 'comments' => 'Comments', 'signature' => 'Signature space'] as $value => $label)
                        <label class="report-section-choice"><input type="checkbox" name="sections[]" value="{{ $value }}" checked>{{ __($label) }}</label>
                    @endforeach
                    <p class="report-custom-help">{{ __('Only data recorded in this report is included. Report settings do not change the saved history.') }}</p>
                </fieldset>
                <p class="report-custom-error" role="alert" hidden>{{ __('Select at least one report section.') }}</p>
            </div>
            <footer><button type="button" data-report-custom-reset>{{ __('Reset') }}</button><div><a data-report-custom-preview target="_blank" rel="noopener">{{ __('Report preview') }}</a><button type="submit" class="report-custom-download"><i data-lucide="download" aria-hidden="true"></i>{{ __('Download PDF') }}</button></div></footer>
        </form>
    </section>
</div>
@endonce
