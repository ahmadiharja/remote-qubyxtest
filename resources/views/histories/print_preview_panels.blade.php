<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $historyReport['name'] }} Report</title>
@php
    $layout = \App\Services\Reports\HistoryReportLayout::geometry($reportOptions);
    $report = $historyReport; $document = $reportDocument;
    $box = fn($x,$y,$w,$h) => \App\Services\Reports\HistoryReportLayout::box($x,$y,$w,$h);
    $s = $layout['scale'];
@endphp
<style>
    @page { size:{{ $reportOptions['paper'] }} {{ $reportOptions['orientation'] }}; margin:0; }
    *{box-sizing:border-box} body{margin:0;font-family:interreport,sans-serif;color:#172b3b;font-size:6.6pt;line-height:8pt;background:#f7f7f7} table{border-collapse:collapse} .rp-fixed{margin:0;padding:0;font-family:interreport,sans-serif} .rp-name{background:#657781;color:#fff;font-weight:bold;letter-spacing:.3406pt} .rp-status-line{table-layout:fixed}.rp-status-line td{vertical-align:middle;padding:0}.rp-status{font-weight:bold;white-space:nowrap}.rp-date{color:#607583}.rp-success{color:#087f66}.rp-status.rp-success{background:#d6ffd9}.rp-danger{color:#b4233c}.rp-status.rp-danger{background:#ffe1e7}.rp-warning{color:#9a6700}.rp-status.rp-warning{background:#fff1ce}.rp-neutral,.rp-muted{color:#607583}.rp-status.rp-neutral{background:#edf1f4}.rp-rule img{display:block}.rp-side-group h2{margin:0;color:#607583;font-weight:bold;letter-spacing:.2156pt}.rp-facts{table-layout:fixed;width:100%;font-family:interreport,sans-serif}.rp-facts td{vertical-align:top;padding:0;word-wrap:break-word}.rp-label{color:#607583}.rp-signature-box{border:.5pt solid #cbd5db;background:#fff}.rp-signature-caption{border-top:.5pt solid #a6a6a6;color:#607583}.rp-module{box-sizing:content-box;background:#fff;padding:8pt;color:#172b3b;font-family:interreport,sans-serif}.rp-module h2{font-family:interreport,sans-serif;margin:0 0 6pt;font-size:8pt;line-height:10pt;font-weight:bold}.rp-chart{display:block;margin:0 auto}.rp-results{width:100%;table-layout:fixed;font-family:interreport,sans-serif}.rp-results th,.rp-results td{padding:3pt 2pt;border-bottom:.5pt solid #e3e9ed;text-align:left;vertical-align:top;word-wrap:break-word}.rp-results th{font-weight:normal;color:#607583}.rp-comment{margin:0;white-space:pre-wrap;word-wrap:break-word}.rp-footer{color:#667085;font-family:interreport,sans-serif;font-size:6.6pt;line-height:8pt}.rp-footer td{padding:0;vertical-align:top}.rp-preview-page{position:relative;width:{{ $layout['width'] }}pt;height:{{ $layout['height'] }}pt;background:#f7f7f7;overflow:hidden}.rp-preview-sidebar{position:absolute;top:0;left:0;width:{{ $layout['sidebar'] }}pt;height:100%;background:#fff}
    @if($browserPreview ?? false)
    @font-face{font-family:interreport;src:url('{{ asset('assets/history-report-font.woff2') }}')}body{background:#e8edf0;padding:16px}.rp-preview-bar{display:flex;justify-content:space-between;align-items:center;max-width:{{ $layout['width'] }}pt;margin:0 auto 16px;font:13px system-ui}.rp-preview-bar a,.rp-preview-bar button{border:1px solid #cbd5db;border-radius:5px;padding:8px 12px;background:#fff;color:#172b3b;text-decoration:none;cursor:pointer}.rp-preview-page{margin:0 auto 24px;box-shadow:0 2px 14px #172b3b14}@media print{body{background:#fff;padding:0}.rp-preview-bar{display:none}.rp-preview-page{margin:0;box-shadow:none;break-after:page}.rp-preview-page:last-child{break-after:auto}}
    @endif
</style></head><body>
@if($browserPreview ?? false)<nav class="rp-preview-bar" aria-label="Report actions"><strong>Template 2 · {{ $reportOptions['paper'] }} · {{ ucfirst($reportOptions['orientation']) }} · {{ $reportOptions['grid'] }}</strong><span><button type="button" onclick="window.print()">Print</button> <a href="{{ $downloadUrl }}">Download PDF</a></span></nav>@endif
<?php foreach ($document['pages'] as $pageIndex => $rows): ?>
<!-- report-sheet-start -->
<section class="rp-preview-page" aria-label="Report page {{ $pageIndex+1 }}"><div class="rp-preview-sidebar"></div>
@include('histories.partials.report-panel-sidebar')
@foreach($rows as $rowIndex=>$row)
@foreach($row as $column=>$module)
    @php
        $moduleFont = min(8,max(6.6,$layout['cellWidth']/265*6.6));
        $moduleWidth = $layout['cellWidth']; $moduleHeight = $layout['cellHeight'];
        $graphWidth = $moduleWidth-16*$s; $graphHeight = $moduleHeight-32*$s;
    @endphp
    <div class="rp-fixed" style="{{ $box($layout['gridX']+$column*($moduleWidth+$layout['gap']),$layout['gridY']+$rowIndex*($moduleHeight+$layout['gap']),$moduleWidth,$moduleHeight) }};font-size:{{ $moduleFont }}pt;line-height:{{ $moduleFont*1.35 }}pt;">
        @include('histories.partials.report-panel-module')
    </div>
@endforeach
@endforeach
<div class="rp-fixed rp-rule" style="{{ $box($layout['gridX'],$layout['footerY']-.25*$s,$layout['gridWidth'],.5*$s) }}"><img src="{{ \App\Services\Reports\HistoryReportLayout::asset('footer-rule.svg') }}" width="{{ $layout['gridWidth'] }}pt" height="{{ .5*$s }}pt" alt=""></div>
<div class="rp-fixed rp-footer" style="{{ $box($layout['gridX'],$layout['footerY']+4*$s,$layout['gridWidth'],16*$s) }};font-size:{{ 6.6*$s }}pt;line-height:{{ 8*$s }}pt;">
    <table width="100%" cellspacing="0" cellpadding="0"><tr><td width="46%">www.qubyx.com | QUBYX Software Technologies LLC</td><td width="34%" align="center">Printed {{ $report['printedAt'] }}</td><td width="20%" align="right">Page {{ $pageIndex+1 }} of {{ count($document['pages']) }}</td></tr></table>
</div>
</section>
<!-- report-sheet-end -->
<?php endforeach; ?>
</body></html>
