@extends('layouts.operations')
@php
 $subtitle=null;
 $hideOperationsHeading=true;
 $resultNames=['pass'=>'Passed','failed'=>'Failed','run_error'=>'Run error','no_result'=>'No result','not_applicable'=>'Not applicable','skipped'=>'Skipped','canceled'=>'Cancelled','excluded'=>'Excluded','unknown'=>'Not reported'];
 $scheduleNames=['overdue'=>'Overdue','due_today'=>'Due today','on_time'=>'Upcoming','completed'=>'Completed','no_schedule'=>'No schedule','not_applicable'=>'Not applicable'];
 $visibleWidgets=collect($widgets)->filter(fn($w)=>$w['visible'])->values();
 $hiddenWidgets=collect($widgets)->reject(fn($w)=>$w['visible'])->values();
 $catalog=['workstation_status'=>$widgetCatalog['workstation_status'],'display_status'=>$widgetCatalog['display_status'],'latest_incidents'=>$widgetCatalog['latest_incidents']]+$widgetCatalog;
 $descriptions=[
 'workstation_status'=>'Workstation status reported by the PC client, grouped by last sync.',
 'display_status'=>'Display status reported by the PC client, including displays with no reported status.',
 'latest_incidents'=>'Recent issues for the selected location. This is not an email delivery log.',
 'qa_results'=>'Recorded QA checks per display. A passed check does not certify the full Acceptance or Constancy suite.',
 'qa_schedule'=>'Display-level QA schedule, including completed one-time programs.',
 'scheduled_tasks'=>'Pending calibration, regulation QA and other scheduled tasks. Counts represent tasks, not displays.',
 'connectivity'=>'Displays grouped by their workstation’s last sync. An old sync does not prove the PC is offline.',
 'models_uses'=>'Display models and usage selected on the web. Usage is separate from the PC Room Class setting.',
 'usage_hours'=>'Daily usage reported by PerfectLum; not hardware backlight lifetime.',
 'result_trend'=>'Calibration and test history within the selected period, using your account’s facility timezone.'
 ];
@endphp
@section('content')
<link rel="stylesheet" href="{{ asset('assets/dashboard-widgets.css') }}?v=20261104-2">
<div class="my-dashboard dashboard-workspace" data-my-dashboard data-dashboard-page="my-dashboard">
 @include('dashboard.partials.navigation', ['dashboardPage' => 'my-dashboard'])
 <p class="md-form-error" data-dashboard-error role="alert" tabindex="-1" hidden></p><p class="sr-only" data-layout-status role="status" aria-live="polite"></p>
 @if($visibleWidgets->isEmpty())<div class="md-empty"><h2>{{ __('Your dashboard is empty') }}</h2><p>{{ __('Add a widget to see status and activity for your facility.') }}</p><button class="md-primary" type="button" data-widget-open>{{ __('Add widget') }}</button></div>
 @else
 <div class="md-grid grid-stack" data-dashboard-grid data-layout-url="{{ route('operations.my-dashboard.widgets') }}" data-csrf="{{ csrf_token() }}">
 @foreach($visibleWidgets as $widget)
 @php
 $data=$widget['data']??[];$key=$widget['key'];$name=$widget['title'];$displayName=$name===$widgetCatalog[$key]?__($name):$name;$position=collect($widgets)->search(fn($w)=>$w['id']===$widget['id']);
 $detailUrl=route('operations.my-dashboard.widget-detail',['id'=>$widget['id']]);
 if($key==='result_trend' && isset($data['from'],$data['to'])) $detailUrl.='?'.http_build_query(['from'=>$data['from'],'to'=>$data['to']]);
 @endphp
 <article class="grid-stack-item" gs-id="{{ $widget['id'] }}" gs-w="{{ $widget['layout']['w'] ?? (in_array($key,['models_uses','result_trend','scheduled_tasks','usage_hours'])?6:4) }}" gs-h="{{ $widget['layout']['h']??4 }}" @if(isset($widget['layout']['x'],$widget['layout']['y'])) gs-x="{{ $widget['layout']['x'] }}" gs-y="{{ $widget['layout']['y'] }}" @endif gs-min-w="3" gs-min-h="3" gs-max-h="12" data-widget-id="{{ $widget['id'] }}">
 <div class="grid-stack-item-content md-card" aria-labelledby="widget-{{ $widget['id'] }}"><div class="md-card-head"><div class="md-card-copy"><h2 id="widget-{{ $widget['id'] }}">{{ $displayName }}</h2><p class="md-scope" title="{{ $widget['scope_label'] }}">{{ $widget['scope_label'] }}</p></div>
 <div class="md-card-actions"><button class="md-drag-handle" type="button" data-layout-handle aria-label="Move {{ $name }}. Use arrow keys to move; hold Shift to resize."><i data-lucide="grip" class="h-4 w-4" aria-hidden="true"></i></button>
 <details class="md-menu-wrap" data-widget-menu><summary class="md-menu-trigger" aria-label="{{ __('Options for :name',['name'=>$displayName]) }}"><i data-lucide="ellipsis" class="h-4 w-4" aria-hidden="true"></i></summary><div class="md-menu">
 <button type="button" data-widget-edit data-id="{{ $widget['id'] }}" data-key="{{ $key }}" data-title="{{ $name }}" data-facility="{{ $widget['facility_id'] }}" data-workgroup="{{ $widget['workgroup_id'] }}" data-workstation="{{ $widget['workstation_id'] }}" data-display="{{ $widget['display_id']??'' }}" data-period="{{ $widget['period_days']??30 }}">{{ __('Edit widget') }}</button>
 @foreach(['up'=>'Move earlier','down'=>'Move later','remove'=>'Remove widget'] as $operation=>$label)<form method="post" action="{{ route('operations.my-dashboard.widgets') }}">@csrf<input type="hidden" name="operation" value="{{ $operation }}"><input type="hidden" name="id" value="{{ $widget['id'] }}"><button type="submit" @class(['md-danger'=>$operation==='remove']) @disabled(($operation==='up'&&$position===0)||($operation==='down'&&$position===count($widgets)-1))>{{ __($label) }}</button></form>@endforeach
 </div></details></div></div>
 <div class="md-card-body" data-live-fragment="widget-{{ $widget['id'] }}">
 @if($widget['scope_unavailable'])<p class="md-empty-copy">{{ __('This location is unavailable. Edit the widget to choose another location.') }}</p>
 @else
 @switch($key)
 @case('workstation_status') @php $status=$data['workstationStatus']; @endphp @include('operations.partials.status-matrix') @break
 @case('display_status') @php $status=$data['displayStatus']; @endphp @include('operations.partials.status-matrix') @break
 @case('latest_incidents')
 <ul class="md-list">@forelse(collect($data['latestIncidents'])->take(3) as $issue)<li><div>{{ $issue->summary }}<small class="md-scope">{{ __(ucfirst($issue->state)) }}</small></div><span>{{ __(ucfirst($issue->severity)) }}</span></li>@empty<li>{{ __('No issues reported for this location.') }}</li>@endforelse</ul>@break
 @case('qa_results')<ul class="md-list">@foreach(['pass','failed','run_error','no_result','not_applicable'] as $state)<li><span>{{ __($resultNames[$state]) }}</span><strong>{{ $data['resultCounts'][$state]??0 }}</strong></li>@endforeach</ul>@break
 @case('qa_schedule')<ul class="md-list">@foreach($scheduleNames as $state=>$label)<li><span>{{ __($label) }}</span><strong>{{ $data['scheduleCounts'][$state]??0 }}</strong></li>@endforeach</ul>@break
 @case('scheduled_tasks') @include('operations.partials.scheduled-task-widget') @break
 @case('connectivity')<ul class="md-list">@foreach(['recent'=>'Synced within 15 min','stale'=>'Last sync over 15 min ago','unknown'=>'No sync recorded'] as $state=>$label)<li><span>{{ __($label) }}</span><strong>{{ $data['connectionCounts'][$state]??0 }}</strong></li>@endforeach</ul>@break
 @case('models_uses')<div class="md-two"><div><span class="md-small-title">{{ __('Display models') }}</span><ul class="md-small-list">@forelse($data['modelCounts'] as $model=>$count)<li><span>{{ $model }}</span><strong>{{ $count }}</strong></li>@empty<li>{{ __('No active displays') }}</li>@endforelse</ul></div><div><span class="md-small-title">{{ __('Usage') }}</span><ul class="md-small-list">@foreach($data['useCounts'] as $use=>$count)<li><span>{{ __(ucwords(str_replace('_',' ',$use))) }}</span><strong>{{ $count }}</strong></li>@endforeach</ul></div></div>@break
 @case('usage_hours')<table class="md-records"><thead><tr><th>{{ __('Display') }}</th><th>{{ __('Usage date') }}</th><th>{{ __('Hours') }}</th></tr></thead><tbody>@foreach($data['rows'] as $row) @php $d=$row['display'];$usage=$data['usageByDisplay'][$d->id]??null; @endphp<tr><td>{{ trim($d->manufacturer.' '.$d->model) }}<small>{{ $d->serial }}</small></td><td>{{ $usage['date']??'—' }}</td><td>{{ isset($usage['duration'])?number_format($usage['duration'],1):__('Not reported') }}</td></tr>@endforeach</tbody></table>@break
 @case('result_trend')
 <p class="md-note">{{ $data['from'] }} — {{ $data['to'] }} · {{ $data['timezone'] }}</p><table class="md-records"><thead><tr><th>{{ __('Date / Task') }}</th><th>{{ __('Result') }}</th><th>{{ __('Count') }}</th></tr></thead><tbody>@forelse($data['trend']->take(8) as $item)<tr><td><span>{{ $item->day }}</span><small><a class="md-link" data-widget-detail data-detail-title="{{ $displayName }}" href="{{ $detailUrl.(str_contains($detailUrl,'?')?'&':'?').http_build_query(['day'=>$item->day,'category'=>$item->category,'result'=>$item->result]) }}">{{ $item->category }}</a></small></td><td><span class="md-status" data-result="{{ $item->result }}">{{ __($resultNames[$item->result]) }}</span></td><td>{{ $item->total }}</td></tr>@empty<tr><td colspan="3">{{ __('No results for this period.') }}</td></tr>@endforelse</tbody></table>@if($data['trend']->count()>8)<p class="md-note">{{ __('Latest 8 groups of :count. Open details for all results.',['count'=>$data['trend']->count()]) }}</p>@endif @break
 @endswitch
 @endif</div>
 <div class="md-card-footer">@unless($widget['scope_unavailable'])<a class="md-link" href="{{ $detailUrl }}" data-widget-detail data-detail-title="{{ $displayName }}">{{ __('View details') }}</a>@else<span></span>@endunless<button class="md-info" type="button" data-help="{{ __($descriptions[$key]) }}" aria-label="{{ __($descriptions[$key]) }}">i</button></div>
 </div></article>
 @endforeach</div>@endif
 <div class="md-layer" data-dialog-layer hidden><div class="md-dialog" role="dialog" aria-modal="true" aria-labelledby="md-dialog-title" data-dialog><div class="md-dialog-head"><h2 id="md-dialog-title">{{ __('Add widget') }}</h2><button class="md-close" type="button" data-dialog-close aria-label="{{ __('Close dialog') }}">×</button></div>
 <form method="post" action="{{ route('operations.my-dashboard.widgets') }}" data-widget-form>@csrf<input type="hidden" name="operation" value="create" data-operation><input type="hidden" name="id" value="" data-id><div class="md-dialog-body">
 <p class="md-form-error" data-dialog-error role="alert" tabindex="-1" hidden></p>
 <div><label>{{ __('Widget type') }}<select name="widget" required data-type>@foreach($catalog as $key=>$label)<option value="{{ $key }}">{{ __($label) }}</option>@endforeach</select></label><p class="md-help" data-widget-description></p></div>
 <div class="md-scope-fields">@if($widgetRequiresFacility)<label>{{ __('Facility') }}<select name="facility_id" data-facility required><option value="">{{ __('Choose a Facility') }}</option>@foreach($facilities as $facility)<option value="{{ $facility->id }}">{{ $facility->name }}</option>@endforeach</select></label>@else<input type="hidden" name="facility_id" data-facility value="{{ $widgetOwnFacilityId }}"><p class="md-help">{{ $widgetOwnFacilityName }}</p>@endif
 <label>{{ __('Workgroup') }}<select name="workgroup_id" data-workgroup disabled><option value="">{{ __('All workgroups in facility') }}</option>@foreach($workgroups as $group)<option value="{{ $group->id }}" data-parent="{{ $group->facility_id }}">{{ $group->name }}</option>@endforeach</select></label>
 <label>{{ __('Workstation') }}<select name="workstation_id" data-workstation disabled><option value="">{{ __('All workstations in workgroup') }}</option>@foreach($workstations as $station)<option value="{{ $station->id }}" data-parent="{{ $station->workgroup_id }}">{{ $station->name }}</option>@endforeach</select></label>
 <label>{{ __('Display') }}<select name="display_id" data-display disabled><option value="">{{ __('All displays in workstation') }}</option>@foreach($widgetDisplays as $display)<option value="{{ $display->id }}" data-parent="{{ $display->workstation_id }}">{{ trim($display->manufacturer.' '.$display->model) }} ({{ $display->serial }})</option>@endforeach</select></label></div>
 <label data-period-field hidden>{{ __('Period') }}<select name="period_days" data-period>@foreach([7,30,90,365] as $days)<option value="{{ $days }}" @selected($days===30)>{{ __('Last :days days',['days'=>$days]) }}</option>@endforeach</select></label>
 <label>{{ __('Custom title (optional)') }}<input name="title" type="text" maxlength="80" placeholder="{{ __('Uses the widget name when empty') }}" data-title></label>
 </div><div class="md-dialog-actions"><button class="md-secondary" type="button" data-dialog-close>{{ __('Cancel') }}</button><button class="md-primary" type="submit" data-submit>{{ __('Add widget') }}</button></div></form>
 @if($hiddenWidgets->isNotEmpty())<details class="md-hidden"><summary>{{ __('Hidden widgets') }} ({{ $hiddenWidgets->count() }})</summary><ul class="md-hidden-list">@foreach($hiddenWidgets as $hiddenWidget)<li>{{ $hiddenWidget['title'] }}<form method="post" action="{{ route('operations.my-dashboard.widgets') }}">@csrf<input type="hidden" name="operation" value="show"><input type="hidden" name="id" value="{{ $hiddenWidget['id'] }}"><button class="md-secondary" type="submit">{{ __('Restore') }}</button></form></li>@endforeach</ul></details>@endif
 </div></div>
 <div class="md-layer" data-detail-layer hidden><section class="md-dialog md-detail-dialog" role="dialog" aria-modal="true" aria-labelledby="md-detail-title"><div class="md-dialog-head"><h2 id="md-detail-title"></h2><button class="md-close" data-detail-close type="button" aria-label="{{ __('Close details') }}">×</button></div><div class="md-detail-content" data-detail-content></div></section></div>
</div>

<script>
(() => {
    const root = document.querySelector('[data-my-dashboard]'); if (!root) return;
    if (root.dataset.widgetControlsMounted) return;
    root.dataset.widgetControlsMounted = 'true';
    const documentListeners = new AbortController();
    const disconnectionObserver = new MutationObserver(() => { if (!root.isConnected) { documentListeners.abort(); disconnectionObserver.disconnect(); root.dashboardLayoutCleanup?.(); } });
    disconnectionObserver.observe(document.body, { childList: true, subtree: true });
    const layer = root.querySelector('[data-dialog-layer]'), dialog = root.querySelector('[data-dialog]'), form = root.querySelector('[data-widget-form]');
    const facility = form.querySelector('[data-facility]'), group = form.querySelector('[data-workgroup]'), station = form.querySelector('[data-workstation]'), type = form.querySelector('[data-type]');
    const display = form.querySelector('[data-display]'), period = form.querySelector('[data-period]');
    @php $translatedDescriptions=array_map(fn($text)=>__($text),$descriptions); @endphp
    const descriptions = @json($translatedDescriptions);
    @php $widgetUiText=['add'=>__('Add widget'),'edit'=>__('Edit widget'),'save'=>__('Save changes'),'loading'=>__('Loading…'),'failed'=>__('Unable to load details. Please try again.'),'saving'=>__('Saving…'),'saveFailed'=>__('Unable to save this widget. Please try again.'),'expired'=>__('Your session may have expired. Please reload and sign in again.')]; @endphp
    const uiText = @json($widgetUiText);
    const dashboardError = root.querySelector('[data-dashboard-error]'), dialogError = root.querySelector('[data-dialog-error]');
    const requiresFacility = @json($widgetRequiresFacility), ownFacilityId = @json($widgetOwnFacilityId);
    const widgetActionPath = new URL(form.action, window.location.href).pathname;
    let opener = null;
    let posting = false;
    function syncDisplay() { const enabled=!!station.value; display.disabled=!enabled; Array.from(display.options).forEach(o=>{if(o.value)o.hidden=o.dataset.parent!==station.value;}); if(!enabled || display.selectedOptions[0]?.hidden)display.value=''; }
    function syncType() { form.querySelector('[data-widget-description]').textContent=descriptions[type.value]||''; form.querySelector('[data-period-field]').hidden=type.value!=='result_trend'; }
    function syncStation() { const enabled = !!group.value; station.disabled = !enabled; Array.from(station.options).forEach(o => { if (o.value) o.hidden = o.dataset.parent !== group.value; }); if (!enabled || station.selectedOptions[0]?.hidden) station.value = ''; syncDisplay(); }
    function syncSubmit() { form.querySelector('[data-submit]').disabled = posting || (requiresFacility && !facility.value); }
    function syncGroup() { const enabled = !!facility.value; group.disabled = !enabled; Array.from(group.options).forEach(o => { if (o.value) o.hidden = o.dataset.parent !== facility.value; }); if (!enabled || group.selectedOptions[0]?.hidden) group.value = ''; syncStation(); syncSubmit(); }
    function open(button) { opener = button || document.activeElement; form.reset(); dialogError.hidden = true; const edit = !!button?.hasAttribute('data-widget-edit'); form.querySelector('[data-operation]').value = edit ? 'update' : 'create'; form.querySelector('[data-id]').value = button?.dataset.id || ''; form.querySelector('[data-title]').value = button?.dataset.title || ''; type.value = button?.dataset.key || type.options[0]?.value || ''; type.disabled = edit; facility.value = requiresFacility ? (button?.dataset.facility || '') : String(ownFacilityId); syncGroup(); group.value = button?.dataset.workgroup || ''; syncStation(); station.value = button?.dataset.workstation || ''; syncDisplay(); display.value=button?.dataset.display||''; period.value=button?.dataset.period||'30'; syncType(); dialog.querySelector('h2').textContent = edit ? uiText.edit : uiText.add; form.querySelector('[data-submit]').textContent = edit ? uiText.save : uiText.add; layer.hidden = false; document.body.style.overflow = 'hidden'; (requiresFacility && !facility.value ? facility : (edit ? group : type)).focus(); }
    function close() { layer.hidden = true; document.body.style.overflow = ''; opener?.focus(); }
    root.querySelectorAll('[data-widget-open]').forEach(b => b.addEventListener('click', () => open(b)));
    root.querySelectorAll('[data-widget-edit]').forEach(b => b.addEventListener('click', () => { const menu = b.closest('details'); if (menu) menu.open = false; open(b); }));
    root.querySelectorAll('[data-dialog-close]').forEach(b => b.addEventListener('click', close));
    layer.addEventListener('click', e => { if (e.target === layer) close(); }); facility.addEventListener('change', syncGroup); group.addEventListener('change', syncStation); station.addEventListener('change',syncDisplay); type.addEventListener('change',syncType);
    document.addEventListener('keydown', e => { if (layer.hidden) return; if (e.key === 'Escape') { e.preventDefault(); close(); return; } if (e.key !== 'Tab') return; const items = Array.from(dialog.querySelectorAll('button:not([disabled]),input:not([disabled]),select:not([disabled]),summary')).filter(el => el.offsetParent !== null); if (e.shiftKey && document.activeElement === items[0]) { e.preventDefault(); items.at(-1).focus(); } else if (!e.shiftKey && document.activeElement === items.at(-1)) { e.preventDefault(); items[0].focus(); } }, { signal: documentListeners.signal });
    root.querySelectorAll('[data-widget-menu]').forEach(menu => menu.addEventListener('toggle', () => { if (menu.open) root.querySelectorAll('[data-widget-menu]').forEach(other => { if (other !== menu) other.open = false; }); }));
    document.addEventListener('click', e => { if (!e.target.closest('[data-widget-menu]')) root.querySelectorAll('[data-widget-menu]').forEach(menu => { menu.open = false; }); }, { signal: documentListeners.signal });
    root.addEventListener('submit', async event => {
        const submitted = event.target;
        if (!(submitted instanceof HTMLFormElement) || typeof window.PerfectlumDesktopNavigate !== 'function') return;

        if (submitted.method.toLowerCase() !== 'post' || new URL(submitted.action, window.location.href).pathname !== widgetActionPath) return;
        event.preventDefault();
        if (posting) return;
        posting = true;
        dashboardError.hidden = true;
        dialogError.hidden = true;
        const button = event.submitter;
        const buttonText = button?.textContent;
        if (button) { button.disabled = true; button.textContent = uiText.saving; }
        submitted.setAttribute('aria-busy', 'true');
        const feedback = submitted.closest('[data-dialog]') ? dialogError : dashboardError;
        try {
            const response = await fetch(submitted.action, {
                method: 'POST',
                body: new FormData(submitted),
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                const payload = await response.json().catch(() => null);
                const messages = Object.values(payload?.errors || {}).flat().filter(Boolean);
                throw new Error(messages.join(' ') || payload?.message || uiText.saveFailed);
            }
            if (response.redirected && new URL(response.url).pathname !== @json(parse_url(route('operations.my-dashboard'), PHP_URL_PATH))) {
                throw new Error(uiText.expired);
            }
            const dashboardUrl = window.location.href;
            document.body.style.overflow = '';
            await window.PerfectlumDesktopNavigate(dashboardUrl, { push: false });
        } catch (error) {
            feedback.textContent = error.message || uiText.saveFailed;
            feedback.hidden = false;
            feedback.focus?.();
            if (feedback === dialogError) document.body.style.overflow = 'hidden';
        } finally {
            posting = false;
            submitted.removeAttribute('aria-busy');
            if (button) { button.disabled = false; button.textContent = buttonText; }
            syncSubmit();
        }
    });
    @if($errors->any() && in_array(old('operation'), ['create','update'], true))
    const priorId = @json(old('id'));
    const priorButton = priorId ? Array.from(root.querySelectorAll('[data-widget-edit]')).find(button => button.dataset.id === String(priorId)) : null;
    open(priorButton);
    form.querySelector('[data-operation]').value = @json(old('operation'));
    form.querySelector('[data-id]').value = priorId || '';
    form.querySelector('[data-title]').value = @json(old('title', ''));
    type.value = @json(old('widget', 'workstation_status'));
    facility.value = requiresFacility ? @json(old('facility_id', '')) : String(ownFacilityId);
    syncGroup(); group.value = @json(old('workgroup_id', ''));
    syncStation(); station.value = @json(old('workstation_id', '')); syncDisplay(); display.value=@json(old('display_id','')); period.value=@json(old('period_days',30)); syncType();
    @endif
    
    const detailLayer=root.querySelector('[data-detail-layer]'), detailContent=root.querySelector('[data-detail-content]');
    let detailOpener=null, detailAbort=null;
    function closeDetail(){detailAbort?.abort();detailLayer.hidden=true;document.body.style.overflow='';detailOpener?.focus();}
    root.querySelector('[data-detail-close]').addEventListener('click',closeDetail);
    detailLayer.addEventListener('click',event=>{if(event.target===detailLayer)closeDetail();});
    root.querySelectorAll('[data-widget-detail]').forEach(link=>link.addEventListener('click',async event=>{
        event.preventDefault();detailAbort?.abort();detailAbort=new AbortController();detailOpener=link;
        root.querySelector('#md-detail-title').textContent=link.dataset.detailTitle;
        detailContent.innerHTML=`<div data-pl-skeleton="detail" role="status" aria-label="${Perfectlum.escapeHtml(uiText.loading)}">${Perfectlum.escapeHtml(uiText.loading)}</div>`;detailLayer.hidden=false;document.body.style.overflow='hidden';root.querySelector('[data-detail-close]').focus();
        try{const response=await fetch(link.href,{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',signal:detailAbort.signal});
            if(!response.ok||response.headers.get('X-Widget-Detail')!=='1')throw new Error(uiText.failed);
            const content=await response.text();if(!detailLayer.hidden)detailContent.innerHTML=content;
        }catch(error){if(error.name!=='AbortError')detailContent.textContent=uiText.failed;}
    }));
    document.addEventListener('keydown',event=>{
        if(detailLayer.hidden)return;
        if(event.key==='Escape'){event.preventDefault();closeDetail();return;}
        if(event.key==='Tab'){const items=Array.from(detailLayer.querySelectorAll('button,a[href]')).filter(e=>e.offsetParent!==null);if(event.shiftKey&&document.activeElement===items[0]){event.preventDefault();items.at(-1)?.focus();}else if(!event.shiftKey&&document.activeElement===items.at(-1)){event.preventDefault();items[0]?.focus();}}
    },{signal:documentListeners.signal});

    if (window.lucide) window.lucide.createIcons({ nodes: [root] });
    window.dashboardLayoutMount?.(root);
})();
</script>
@endsection
