@php
    $s = $layout['scale'];
    $x = $layout['sideX']; $w = $layout['sideWidth'];
    $box = fn($left,$top,$width,$height) => \App\Services\Reports\HistoryReportLayout::box($left,$top,$width,$height);
    $asset = fn($name) => \App\Services\Reports\HistoryReportLayout::asset($name);
@endphp
<div class="rp-fixed" style="{{ $box(27.91308594*$s,28.33886719*$s,159.4999084*$s,34.8281517*$s) }}"><img style="display:block;width:{{ 159.4999084*$s }}pt;height:{{ 34.8281517*$s }}pt;max-width:none;" src="{{ $asset('perfectlum-brand.png') }}" alt="PerfectLum, Powered by QUBYX"></div>
@php $nameLines=max(1,(int)ceil(mb_strwidth($report['name'])*10.9*.5/(($w/$s)-20))); $titleHeight=(10+13*$nameLines)*$s; $statusY=126*$s+max(0,$titleHeight-23*$s); @endphp
<div class="rp-fixed rp-name" style="{{ $box($x,92*$s,$w,$titleHeight) }}"><div style="padding:{{ 5*$s }}pt {{ 10*$s }}pt;line-height:{{ 13*$s }}pt;"><span style="font-size:{{ 10.9*$s }}pt;font-weight:bold;color:#fff;">{{ $report['name'] }}</span></div></div>
<div class="rp-fixed rp-status rp-{{ $report['resultTone'] }}" style="{{ $box($x,$statusY,57*$s,20*$s) }}"><div style="padding:{{ 4*$s }}pt {{ 10*$s }}pt;line-height:{{ 12*$s }}pt;"><span style="font-size:{{ 9.9*$s }}pt;font-weight:bold;">{{ $report['resultLabel'] }}</span></div></div>
<div class="rp-fixed rp-date" style="{{ $box($x+101*$s,$statusY+4.5*$s,$w-101*$s,26*$s) }}"><span style="font-size:{{ 7.4*$s }}pt;line-height:{{ 10.5*$s }}pt;">{{ $report['performedAt'] }} | {{ $report['timezone'] }}</span></div>
@foreach(\App\Services\Reports\HistoryReportLayout::sidebarPlan($document,$layout) as $group)
    <div class="rp-fixed rp-rule" style="{{ $box($x,$group['ruleY']-.25*$s,$w,.5*$s) }}"><img src="{{ $asset('sidebar-rule.svg') }}" width="{{ $w }}pt" height="{{ .5*$s }}pt" alt=""></div>
    <div class="rp-fixed rp-side-group" style="{{ $box($x,$group['y'],$w,$group['height']+2*$s) }};font-size:{{ $group['font'] }}pt;line-height:{{ $group['line'] }}pt;">
        @if($group['client'])
            <div style="font-size:{{ $group['font'] }}pt;line-height:{{ 8*$group['factor'] }}pt;margin-bottom:{{ 4*$group['factor'] }}pt;color:#607583;"><span style="font-size:{{ $group['font'] }}pt;font-weight:bold;">Client version:</span></div>
            <div style="width:{{ min($w,156*$s) }}pt;overflow-wrap:break-word;">{{ $document['softwareVersion'] }}</div>
        @else
            <div style="line-height:{{ 9*$group['factor'] }}pt;margin-bottom:{{ 4*$group['factor'] }}pt;color:#607583;"><span style="font-size:{{ 6.9*$group['factor'] }}pt;font-weight:bold;letter-spacing:.2156pt;">{{ mb_strtoupper($group['title']) }}</span></div>
            <table class="rp-facts" width="100%" cellspacing="0" cellpadding="0" style="font-size:{{ $group['font'] }}pt;line-height:{{ $group['line'] }}pt;">
                @foreach($group['facts'] as $fact)<tr><td class="rp-label" width="34.123%" style="padding-bottom:{{ $loop->last ? 0 : 2*$group['factor'] }}pt;">{{ $fact['label'] }}</td><td width="6.161%"></td><td class="rp-value" width="59.716%" style="padding-bottom:{{ $loop->last ? 0 : 2*$group['factor'] }}pt;">{{ $fact['value'] }}</td></tr>@endforeach
            </table>
        @endif
    </div>
@endforeach
@if($document['signature'] && $pageIndex === count($document['pages'])-1)
    <div class="rp-fixed rp-signature-box" style="{{ $box($x,$layout['signatureY'],$w,71*$s) }};border-radius:{{ 5*$s }}pt;">
        <div style="padding:{{ 5*$s }}pt {{ 10*$s }}pt;font-size:{{ 6.9*$s }}pt;line-height:{{ 12*$s }}pt;">Tester signature</div>
    </div>
    <div class="rp-fixed rp-signature-caption" style="{{ $box($x+.5*$s,$layout['signatureY']+51.5*$s,$w-$s,14*$s) }}"><div style="padding:{{ 4*$s }}pt {{ 10*$s }}pt;line-height:{{ 9*$s }}pt;"><span style="font-size:{{ 6.9*$s }}pt;">Name / signature &nbsp;| Date:</span></div></div>
@endif
