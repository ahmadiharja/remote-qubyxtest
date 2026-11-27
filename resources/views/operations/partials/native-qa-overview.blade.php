<section class="op-panel" style="margin-bottom:20px;overflow:hidden">
<div class="qa-regulation-heading">
    <h1 class="sr-only">{{ __($title) }}</h1>
    <div class="qa-regulation-copy">
        <h2 class="op-card-title">Regulation QA</h2>
        <p>Effective workstation policy and schedules by display. Settings receipt does not confirm QA completion.</p>
    </div>
    @include('operations.partials.quality-actions')
</div>
<div style="overflow-x:auto"><table data-tw-table="qa-regulation" data-tw-total="{{ $displays->total() }}" data-tw-title="Regulation QA" class="op-table" style="width:100%;font-size:13px;text-align:left"><thead><tr><th>Display</th><th>QA policy / configured regulation</th><th>Assignment</th><th>Settings delivery</th><th>QA schedules</th></tr></thead><tbody>
@forelse($nativeQa ?? [] as $qa)<tr><td><a class="op-link" href="{{ url('displays-management?display_id='.$qa['display']->id) }}">{{ trim($qa['display']->manufacturer.' '.$qa['display']->model) }}</a><small style="display:block">{{ $qa['display']->serial }}</small></td><td>{{ $qa['policy']['policy_name'] ?? 'Not managed by policy' }}<small style="display:block">{{ $qa['regulation'] ?: 'Not reported' }}</small></td><td>{{ $qa['policy'] ? ucfirst($qa['policy']['scope_type']) : 'PC settings retained' }}</td><td>{{ ['matching'=>'Client reported matching settings','queued'=>'Awaiting sync','sent'=>'Sent; confirmation pending','conflict'=>'Needs review','blocked'=>'Unsupported settings','unmanaged'=>'No assignment'][$qa['delivery']] ?? ucfirst($qa['delivery']) }}</td><td><a class="op-link" href="{{ route('displays.scheduler',['task_family'=>'qatasks','display_id'=>$qa['display']->id]) }}">{{ $qa['schedules'] }} reported</a></td></tr>@empty<tr><td colspan="5" style="padding:20px">No displays match these filters.</td></tr>@endforelse
</tbody></table></div>
</section>
