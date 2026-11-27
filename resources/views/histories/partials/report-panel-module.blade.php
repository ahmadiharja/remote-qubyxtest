<div class="rp-module" style="height:{{ ($moduleHeight ?? 168)-16*($s ?? 1) }}pt;padding:{{ 8*($s ?? 1) }}pt;">
    <h2>{{ preg_replace('/[Δ∆]\s*E/u', 'Delta E', $module['title']) }}</h2>
    @if($module['kind'] === 'chart')
        @if(!empty($module['graph']['image']))
            <img class="rp-chart" style="width:{{ $graphWidth }}pt;height:{{ $graphHeight }}pt;" src="{{ $module['graph']['image'] }}" alt="{{ $module['title'] }}">
        @elseif(!empty($module['graph']['svg']))
            @php $chartWidth = min($graphWidth,$graphHeight*760/420); @endphp
            <img class="rp-chart" style="width:{{ $chartWidth }}pt;height:{{ $chartWidth*420/760 }}pt;" src="data:image/svg+xml;base64,{{ base64_encode($module['graph']['svg']) }}" alt="{{ $module['title'] }}">
        @else
            <p class="rp-muted">No printable chart data was reported.</p>
        @endif
    @elseif($module['kind'] === 'scores')
        <table class="rp-results" width="100%" cellspacing="0" cellpadding="0" style="font-size:{{ $moduleFont ?? 6.6 }}pt;line-height:{{ ($moduleFont ?? 6.6)*1.35 }}pt;">
            <thead><tr><th width="37%">Score</th><th width="22%">Limit</th><th width="25%">Measured</th><th width="16%">Status</th></tr></thead>
            <tbody>@foreach($module['rows'] as $row)<tr>
                <td>{{ $row['name'] }}</td><td>{{ $row['limit'] }}</td><td>{{ $row['measured'] }}</td>
                <td class="rp-{{ $row['statusTone'] }}">{{ $row['statusLabel'] }}</td>
            </tr>@endforeach</tbody>
        </table>
    @elseif($module['kind'] === 'questions')
        <table class="rp-results" width="100%" cellspacing="0" cellpadding="0" style="font-size:{{ $moduleFont ?? 6.6 }}pt;line-height:{{ ($moduleFont ?? 6.6)*1.35 }}pt;">
            <thead><tr><th width="62%">Question</th><th width="20%">Answer</th><th width="18%">Status</th></tr></thead>
            <tbody>@foreach($module['rows'] as $row)<tr>
                <td>{{ $row['text'] }}</td><td>{{ $row['answer'] }}</td><td class="rp-{{ $row['tone'] }}">{{ $row['statusLabel'] }}</td>
            </tr>@endforeach</tbody>
        </table>
    @elseif($module['kind'] === 'comment')
        <p class="rp-comment">{{ $module['comment'] }}</p>
    @elseif($module['kind'] === 'signature')
        <div class="rp-signature">&nbsp;</div><p class="rp-muted">Name / signature &nbsp;&nbsp;&nbsp; Date</p>
    @else
        <p class="rp-muted">No structured data is available for the selected report sections.</p>
    @endif
</div>
