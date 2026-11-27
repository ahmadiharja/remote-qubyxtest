@php
    $edTreeIsWorkgroup = $entityType === 'workgroup';
    $edTreeDetail = $edTreeIsWorkgroup ? 'workgroupDetail' : 'workstationDetail';
    $edTreeMap = $edTreeIsWorkgroup ? 'openWorkgroupStructureMap()' : 'openWorkstationStructureMap()';
@endphp
<section class="ed-tree {{ $edTreeIsWorkgroup ? 'ed-workgroup-tree' : 'ed-workstation-tree' }}">
    <div class="ed-tree-heading">
        <h3>{{ __('Display Hierarchy') }}</h3>
        <button type="button" class="ed-tree-map" @click="{{ $edTreeMap }}"><i data-lucide="workflow"></i>{{ __('Map') }}</button>
    </div>
    <ol>
        <li>
            <button type="button" @click="pushView('facility', {{ $edTreeDetail }}.facility.id)"><span><small>{{ __('Facility') }}</small><strong x-text="{{ $edTreeDetail }}.facility.name"></strong></span><i data-lucide="chevron-right"></i></button>
            <ol><li>
                @if($edTreeIsWorkgroup)
                    <button type="button" aria-current="true"><span><small>{{ __('Workgroup') }}</small><strong x-text="workgroupDetail.name"></strong></span><i data-lucide="chevron-right"></i></button>
                @else
                    <button type="button" @click="pushView('workgroup', workstationDetail.workgroup.id)"><span><small>{{ __('Workgroup') }}</small><strong x-text="workstationDetail.workgroup.name"></strong></span><i data-lucide="chevron-right"></i></button>
                    <ol><li><button type="button" aria-current="true"><span><small>{{ __('Workstation') }}</small><strong x-text="workstationDetail.name"></strong></span><i data-lucide="chevron-right"></i></button></li></ol>
                @endif
            </li></ol>
        </li>
    </ol>
</section>
