<!doctype html>
<html><head><meta charset="utf-8"><title>{{ $report['title'] }}</title>
<style>
@page{margin:20px 24px 38px}body{font-family:'DejaVu Sans',sans-serif;font-size:10px;color:#24394e;line-height:1.5}header{margin-bottom:18px;border-bottom:1px solid #dbe3eb;padding-bottom:12px}header img{height:34px}h1{font-size:20px;margin:10px 0 4px}p{margin:3px 0;color:#60748a}.metadata{margin:14px 0;font-size:9px}table{width:100%;border-collapse:collapse;table-layout:fixed}thead{display:table-header-group}th{padding:9px 10px;text-align:left;background:#eaf3fb;border:1px solid #dbe3eb;font-size:9px}td{padding:9px 10px;vertical-align:top;border:1px solid #e2e8ef;word-wrap:break-word;white-space:pre-line}tbody tr:nth-child(even){background:#f8fafc}footer{position:fixed;bottom:-23px;left:0;right:0;border-top:1px solid #dbe3eb;padding-top:6px;color:#718399;font-size:8px}
</style></head><body>
<header>@if($logo)<img src="{{ $logo }}" alt="PerfectChroma">@else<strong>PerfectChroma</strong>@endif<h1>{{ $report['title'] }}</h1><p>{{ $report['subtitle'] }}</p></header>
<p class="metadata">Generated {{ $report['generatedAt'] }} · {{ $report['total'] }} records</p>
<table><thead><tr>@foreach($report['columns'] as $column)<th>{{ $column }}</th>@endforeach</tr></thead><tbody>@forelse($report['rows'] as $row)<tr>@foreach($row as $value)<td>{{ is_array($value) ? ($value['value'] ?? '') : $value }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($report['columns']) }}">No matching records.</td></tr>@endforelse</tbody></table>
<footer>PerfectChroma · QUBYX</footer>
</body></html>
