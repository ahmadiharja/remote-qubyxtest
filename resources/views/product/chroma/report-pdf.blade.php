<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>PerfectChroma report</title>
<style>
@page { margin: 30px 32px 42px; } body { font: 10px 'DejaVu Sans', sans-serif; color: #243a4c; }
h1 { font-size: 22px; font-weight: normal; margin: 18px 0 6px; } h2 { font-size: 13px; margin: 20px 0 8px; page-break-after: avoid; }
p { margin: 5px 0; } .muted { color: #657986; } .brand { height: 28px; margin-bottom: 12px; }
.meta { width: 100%; border-top: 1px solid #dbe3e8; margin: 16px 0; } .meta td { width: 50%; vertical-align: top; padding: 7px 0; }
table.results { width: 100%; border-collapse: collapse; margin: 10px 0 18px; table-layout: fixed; }
.results th { text-align: left; background: #edf2f5; font-size: 9px; } .results td, .results th { border-bottom: 1px solid #dbe3e8; padding: 8px 6px; vertical-align: top; word-wrap: break-word; }
tr { page-break-inside: avoid; } .state { font-weight: bold; } .passed { color: #187548; } .review { color: #995921; }
.graph { page-break-inside: avoid; margin: 12px 0; } .graph img { width: 100%; height: auto; }
.footer { position: fixed; bottom: -26px; font-size: 8px; color: #657986; width: 100%; } .note { font-size: 9px; color: #657986; }
</style></head><body>
<div class="footer">QUBYX / PerfectChroma Remote Management · Generated {{ $printedAt }}</div>
@if($logo)<img class="brand" style="width:200px;height:32px" width="200" height="32" src="{{ $logo }}" alt="PerfectChroma">@else <strong>PerfectChroma</strong>@endif
<h1>{{ $list ? 'History & Reports' : $data['history']['label'].' report' }}</h1>
<p>{{ $data['facility'] }} / {{ $data['workstation']['workgroupName'] }} / {{ $data['workstation']['WorkstationName'] }}</p>
@if($list)
@php($f=$data['historyFilters'])
<p class="muted">{{ count($data['historyExport']) }} results · {{ $f['from'] ?: 'Any start date' }} — {{ $f['to'] ?: 'Any end date' }} · {{ ucfirst($f['category'] ?: 'All categories') }}@if($f['type']) · {{ $data['reportTypes'][$f['type']] }}@endif @if($f['status']) · {{ App\Http\Controllers\ChromaReportsController::result($f['status']) }}@endif @if($f['q']) · Search: {{ $f['q'] }}@endif</p>
<table class="results"><thead><tr><th style="width:6%">ID</th><th style="width:30%">Report</th><th style="width:17%">Display</th><th style="width:24%">Performed</th><th style="width:12%">Result</th><th style="width:11%">Task</th></tr></thead><tbody>
@foreach($data['historyExport'] as $row)
@php($display=collect($data['displays'])->firstWhere('id',$row['displayid']))
<tr><td>#{{ $row['id'] }}</td><td>{{ $row['name'] }}<br><span class="muted">{{ ucfirst($row['category']) }}</span></td><td>{{ $display['Model'] ?? 'Display '.$row['displayid'] }}<br><span class="muted">{{ $display['SerialNumber'] ?? '' }}</span></td><td>{{ $row['date'] ?: 'Not reported' }}</td><td>{{ App\Http\Controllers\ChromaReportsController::result($row['result']) }}</td><td>{{ $row['task'] ? '#'.$row['task']['id'] : 'No linked task' }}</td></tr>
@endforeach
@if(!$data['historyExport'])<tr><td colspan="6">No reports match these filters.</td></tr>@endif
</tbody></table>
@else
@php($report=$data['history'])
@php($display=collect($data['displays'])->firstWhere('id',$report['displayid']))
<p class="muted">Report #{{ $report['id'] }} · {{ $report['name'] }}</p>
<table class="meta"><tr><td><strong>Display</strong><br>{{ $display['Manufacturer'] ?? '' }} {{ $display['Model'] ?? '' }}<br>Serial: {{ $display['SerialNumber'] ?? 'Not reported' }}</td><td><strong>Performed</strong><br>{{ $report['date'] ?: 'Not reported' }}<br><span class="state {{ $report['result']==='2'?'passed':'review' }}">{{ App\Http\Controllers\ChromaReportsController::result($report['result']) }}</span></td></tr>
<tr><td><strong>Linked task</strong><br>{{ $report['task'] ? '#'.$report['task']['id'].' · '.$report['task']['label'].' · '.App\Http\Controllers\ChromaReportsController::schedule($report['task']['scheduleType']) : 'No linked task received' }}</td><td><strong>Sensor</strong><br>{{ trim(($report['header']['Sensor Manufacturer']??'').' '.($report['header']['Sensor Model']??'')) ?: 'Not reported' }}<br>{{ $report['header']['Software Version'] ?? '' }}</td></tr></table>
@foreach($sections as $section)
@if($section['scores']||$section['questions'])<h2>{{ $section['name'] }}</h2>@endif
@if($section['scores'])<table class="results"><thead><tr><th style="width:34%">Metric</th><th style="width:24%">Measured</th><th style="width:25%">Limit / target</th><th style="width:17%">Result</th></tr></thead><tbody>
@foreach($section['scores'] as $score)<tr><td>{{ $score['name'] }}</td><td>{{ $score['measured'] ?: '—' }}</td><td>{{ $score['limit'] ?: '—' }}</td><td>{{ $score['status'] }}</td></tr>@endforeach
</tbody></table>@endif
@if($section['questions'])<table class="results"><thead><tr><th style="width:65%">Check</th><th style="width:15%">Answer</th><th style="width:20%">Result</th></tr></thead><tbody>
@foreach($section['questions'] as $q)<tr><td>{{ $q['name'] }}</td><td>{{ $q['answer'] ?: '—' }}</td><td>{{ $q['status'] }}</td></tr>@endforeach
</tbody></table>@endif
@foreach($section['graphs'] as $graph)<div class="graph"><h2>{{ $graph['name'] }}</h2><img src="{{ $graph['image'] }}" alt="{{ $graph['name'] }}"></div>@endforeach
@endforeach
@if(!$sections)<p>No measurements or checks were included in this client report.</p>@endif
@if(in_array($report['taskType'],['cal','con','awl','vwl'],true)&&!$report['dataQuality']['tristimulusAvailable'])<p class="note">{{ $report['dataQuality']['note'] }}</p>@endif
@endif
<p class="note">{{ $data['historyTimeNote'] }} Results reflect the report received from the PerfectChroma client.</p>
</body></html>
