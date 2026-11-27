@extends('layouts.operations')
@php
    $hideOperationsHeading = true;
    $compactPoliciesWorkspace = true;
    $operationsHeaderIcon = 'shield-check';
    $shownFacilities = $filterFacilityId ? $facilities->where('id', $filterFacilityId) : ($isSuper ? collect() : $facilities);
    $treeNodes = [];
    foreach ($shownFacilities as $facility) {
        $treeNodes[] = ['type'=>'facility','id'=>(int)$facility->id,'name'=>$facility->name,'depth'=>0,'facilityId'=>(int)$facility->id,'workgroupId'=>null];
        foreach ($workgroups->where('facility_id', $facility->id) as $group) {
            $treeNodes[] = ['type'=>'workgroup','id'=>(int)$group->id,'name'=>$group->name ?: 'Workgroup #'.$group->id,'depth'=>1,'facilityId'=>(int)$facility->id,'workgroupId'=>(int)$group->id];
            foreach ($workstations->where('workgroup_id', $group->id) as $station) {
                $treeNodes[] = ['type'=>'workstation','id'=>(int)$station->id,'name'=>$station->name ?: 'Workstation #'.$station->id,'depth'=>2,'facilityId'=>(int)$facility->id,'workgroupId'=>(int)$group->id];
            }
        }
    }
    $libraryItem = fn($policy) => [
        'id'=>(int)$policy->id,'name'=>$policy->name,'description'=>$policy->description,'kind'=>$policy->kind,
        'version'=>(int)$policy->current_version,'ready'=>(int)$policy->current_version > 0 && !$policy->archived_at,
        'archived'=>(bool)$policy->archived_at,'facilityId'=>$policy->facility_id === null ? null : (int)$policy->facility_id,
        'managedDefault'=>(bool)$policy->managed_default,
        'assignmentCount'=>(int)($policy->assignments_count ?? 0),
        'canEdit'=>$canWrite && ($policy->facility_id !== null || $isSuper) && !$policy->archived_at,
        'settings'=>$libraryDefinitions->get($policy->id)['settings'] ?? [],
        'schedule'=>$libraryDefinitions->get($policy->id)['schedule'] ?? [],
        'duplicateUrl'=>route('operations.policies.duplicate', $policy->id),
        'url'=>route('operations.policies',['policy_id'=>$policy->id,'kind'=>$policy->kind,'facility_id'=>$filterFacilityId]),
    ];
    $policyItems = $policies->map($libraryItem)->values()->all();
    $selectedNative = $selectedPolicy && (!$selectedPolicy->archived_at || $nativeDefinition) && ((int)$selectedPolicy->current_version === 0 || ($nativeDefinition['schema'] ?? null) === 'perfectlum-native-v1');
    $requestedKind = request()->query('kind', $selectedPolicy?->kind ?? 'qa');
    $selectedItem = $selectedPolicy && $selectedNative ? $libraryItem($selectedPolicy) : null;
    $referenceCurrent = $current ?? [];
    $workbenchConfig = [
        'policies'=>$policyItems,'nodes'=>$treeNodes,'assignments'=>collect($treeAssignments ?? [])->values()->all(),
        'managedDefaults'=>$managedDefaults->map($libraryItem)->all(),
        'isSuper'=>$isSuper,
        'selectedFacilityId'=>$filterFacilityId,
        'ownFacilityId'=>$isSuper ? null : (int) $facilities->first()?->id,
        'states'=>$targetStates ?? [],'selectedPolicy'=>$selectedItem,'selectedKind'=>$requestedKind ?? $selectedPolicy?->kind ?? 'qa',
        'requestedPolicyKind'=>$selectedPolicy?->kind ?? $requestedKind,
        'libraryQuery'=>request('q', ''),
        'referenceWorkstationId'=>$referenceWorkstationId ?? '', 'catalogs'=>$catalogs ?? [], 'current'=>$referenceCurrent,
        'settings'=>old('settings', $nativeDefinition['settings'] ?? []),'schedule'=>old('schedule', $nativeDefinition['schedule'] ?? []),
        'catalogUrl'=>url('/policies/catalog'),'referenceWorkstationsUrl'=>url('/policies/reference-workstations'),'impactUrlTemplate'=>url('/policies/__POLICY__/impact'),
        'assignUrlTemplate'=>url('/policies/__POLICY__/assign'),'unassignUrlTemplate'=>url('/policies/assignments/__ASSIGNMENT__/delete'),
        'reapplyUrlTemplate'=>url('/policies/__POLICY__/reapply'),
    ];
    $editorConfigPayload = ['policyId'=>$selectedPolicy?->id] + array_intersect_key($workbenchConfig,array_flip(['selectedPolicy','settings','schedule','catalogs','current','referenceWorkstationId']));
@endphp
@section('heading-actions')
@include('operations.partials.quality-actions')
@endsection
@section('content')
@include('operations.partials.policies-toolbar', ['policyKind' => $requestedKind, 'policyFacilityId' => $filterFacilityId])

<script type="application/json" id="live-policy-snapshot">@json($workbenchConfig)</script>
<div class="native-policy-workbench" x-data="nativePolicyWorkbench(@js($workbenchConfig))" :class="{ 'is-kind-active': activeKind }" data-native-policy-workbench>
    <div x-show="persistError && !createOpen && !impactOpen" class="native-policy-callout is-error" role="alert" x-text="persistError"></div>
    <div x-show="persistNotice && !impactOpen" x-cloak class="native-policy-toast" role="status"><span aria-hidden="true">✓</span><span x-text="persistNotice"></span><button type="button" @click="persistNotice = ''" aria-label="Dismiss notification">×</button></div>

    <section class="native-policy-landing" x-show="!activeKind" aria-label="Policy types" x-cloak>
        <h2>Policies</h2>
        <div class="native-policy-kind-grid">
            @foreach([
                ['kind' => 'qa', 'title' => 'QA Policies', 'description' => 'Configure quality assurance settings and schedules.'],
                ['kind' => 'calibration', 'title' => 'Calibration Policies', 'description' => 'Configure calibration settings and schedules.'],
            ] as $category)
                <a class="native-policy-kind-card" data-product-accent="{{ $category['kind'] }}" href="{{ route('operations.policies', ['kind' => $category['kind'], 'facility_id' => $filterFacilityId]) }}" aria-labelledby="policy-kind-{{ $category['kind'] }}-title" aria-describedby="policy-kind-{{ $category['kind'] }}-description">
                    <x-product-illustration :kind="$category['kind']" class="policy-category-art" />
                    <span class="native-policy-kind-top">
                        <span class="native-policy-kind-icon" aria-hidden="true">@include('operations.partials.policy-kind-icon', ['kind' => $category['kind']])</span>
                        <span class="native-policy-kind-arrow" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
                    </span>
                    <span class="native-policy-kind-copy">
                        <span class="native-policy-kind-title" id="policy-kind-{{ $category['kind'] }}-title">{{ $category['title'] }}</span>
                        <span class="native-policy-kind-description" id="policy-kind-{{ $category['kind'] }}-description">{{ $category['description'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="native-policy-kind-workspace" x-show="activeKind" x-cloak>
        <div class="native-policy-workspace-main">
        <div class="native-policy-workspace-heading">
            <a class="native-policy-back" href="{{ route('operations.policies', ['facility_id' => $filterFacilityId]) }}" aria-label="Back to Policies" title="Back to Policies"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg></a>
            <h2 x-text="activeKind === 'qa' ? 'QA Policies' : 'Calibration Policies'"></h2>
        </div>
        <div class="native-policy-stage" aria-label="Policy assignment workspace">
            <section class="native-policy-library" :class="{ 'is-previewing': detailOpen }" aria-label="Policy library">
                <div class="np-library-heading" :inert="detailOpen">
                    <div class="np-pane-title">
                        <span class="np-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6v18h12V7l-4-4Z"/><path d="M14 3v5h4M9 12h6M9 15h6M9 18h4"/></svg></span>
                        <div><h3>Presets</h3><span>{{ $policies->total() }} {{ $policies->total() === 1 ? 'preset' : 'presets' }}</span></div>
                    </div>
                    @if($canWrite)<button type="button" class="op-btn op-btn-primary" @click="openCreate()" data-policy-create><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Create preset</button>@endif
                </div>
                <div class="np-library-search-row" :inert="detailOpen" x-show="hasLibraryPresets">
                    <form method="get" action="{{ route('operations.policies') }}"><input type="hidden" name="facility_id" value="{{ $filterFacilityId }}">@if($requestedKind)<input type="hidden" name="kind" value="{{ $requestedKind }}">@endif<label class="native-policy-search"><span class="sr-only">Search policies; press Enter to search all pages</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg><input type="search" name="q" maxlength="120" placeholder="Search presets… (Enter: all pages)" x-model="search" aria-label="Search policies"></label></form>
                    <div class="np-library-filter" @click.outside="libraryFilterOpen = false" @keydown.escape.stop="closeLibraryFilter()">
                        <button x-ref="libraryFilterButton" type="button" class="np-library-filter-button" :class="{ 'is-active': libraryStatus !== 'all' }" @click="toggleLibraryFilter()" :aria-expanded="libraryFilterOpen" aria-controls="np-library-status-filter" :aria-label="libraryStatus === 'all' ? 'Filter presets by status' : `Filter presets by status: ${libraryStatus}`" title="Filter presets by status"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h11M4 18h6"/></svg></button>
                        <fieldset x-ref="libraryFilters" id="np-library-status-filter" class="np-library-filter-panel" x-show="libraryFilterOpen" x-cloak>
                            <legend class="sr-only">Preset status</legend>
                            @foreach(['all' => 'All presets', 'ready' => 'Ready', 'draft' => 'Draft', 'archived' => 'Archived'] as $status => $label)
                                <label><input type="radio" name="library_status" value="{{ $status }}" x-model="libraryStatus" @click="closeLibraryFilter()"><span>{{ $label }}</span></label>
                            @endforeach
                        </fieldset>
                    </div>
                </div>
                <article class="native-policy-card native-policy-pinned-default is-managed" :inert="detailOpen" x-show="managedDefaultFor(activeKind)" :class="{ 'is-selected': selectedPolicy?.id === managedDefaultFor(activeKind)?.id }" role="listitem" aria-label="Qubyx managed default">
                    <button type="button" @click="previewPolicy(managedDefaultFor(activeKind))" class="native-policy-card-main" :aria-expanded="detailOpen && selectedPolicy?.id === managedDefaultFor(activeKind)?.id"><strong x-text="managedDefaultFor(activeKind)?.name"></strong><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></button>
                    <p class="np-card-summary" x-text="policySummary(managedDefaultFor(activeKind))"></p>
                    <div class="native-policy-card-bottom"><span class="native-policy-chip" data-tone="info">Default</span><span class="native-policy-card-count native-policy-locked-label"><svg viewBox="0 0 16 16" width="12" height="12" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3.5" y="7" width="9" height="7" rx="1.5"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/></svg>Qubyx managed · All Facilities</span></div>
                </article>
                <div class="native-policy-list" :inert="detailOpen" role="list">
                    <template x-for="policy in visiblePolicies" :key="policy.id">
                        <article class="native-policy-card" role="listitem" :class="{ 'is-selected': selectedPolicy?.id === policy.id, 'is-dragging': dragPolicy?.id === policy.id, 'is-managed': policy.managedDefault }" :draggable="policy.ready && !policy.managedDefault && {{ $canWrite ? 'true' : 'false' }}" @dragstart="startDrag($event, policy)" @dragend="endDrag()" data-policy-card>
                            <div class="np-card-heading">
                                <button type="button" @click="previewPolicy(policy)" class="native-policy-card-main" :aria-label="`Review ${policy.name}`" :aria-expanded="detailOpen && selectedPolicy?.id === policy.id" :title="policy.name"><strong x-text="policy.name"></strong></button>
                                <button type="button" class="np-card-options" @click="previewPolicy(policy)" :aria-label="`Review ${policy.name} and policy actions`" title="Policy details and actions"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg></button>
                            </div>
                            <p class="np-card-summary" x-show="policySummary(policy) !== policy.name" x-text="policySummary(policy)"></p>
                            <div class="native-policy-card-bottom" x-show="policy.ready || policy.archived">
                                <span class="native-policy-chip" :data-tone="policy.archived ? 'muted' : 'good'" :aria-label="policy.archived ? 'Archived preset' : `Preset ready, version ${policy.version}`"><svg x-show="!policy.archived" viewBox="0 0 16 16" width="13" height="13" fill="currentColor" aria-hidden="true"><circle cx="8" cy="8" r="7"/><path d="m4.5 8 2.2 2.2 4.8-5" fill="none" stroke="white" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg><span x-text="policy.archived ? 'Archived' : `Ready · v${policy.version}`"></span></span>
                                <span class="native-policy-card-count" title="Direct assignments" :aria-label="`${policy.assignmentCount} direct assignments`"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 16l9 5 9-5"/></svg><span x-text="`${policy.assignmentCount} direct`"></span></span>
                                @if($canWrite)<button type="button" class="native-policy-card-attach" @click="openPicker(policy)" :disabled="!policy.ready" :aria-label="`Attach ${policy.name}`">Attach<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15m-5-5 5 5-5 5"/></svg></button>@endif
                            </div>
                        </article>
                    </template>
                    <div class="native-policy-empty-small" x-show="visiblePolicies.length === 0"><span class="np-empty-icon" aria-hidden="true">@include('operations.partials.policy-kind-icon', ['kind' => $requestedKind === 'calibration' ? 'calibration' : 'qa'])</span><strong x-text="search || libraryStatus !== 'all' ? 'No matching presets' : 'Create your first preset'"></strong><p x-text="search || libraryStatus !== 'all' ? 'Try another search or status filter.' : 'Save a policy once, then reuse it across your organization.'"></p>@if($canWrite)<button type="button" class="np-empty-create" x-show="!search && libraryStatus === 'all'" @click="openCreate()">Create policy <span aria-hidden="true">→</span></button>@endif</div>
                </div>
                @if($policies->hasPages())
                    <nav class="native-policy-pagination qaw-preset-pages" :inert="detailOpen" aria-label="Preset pages">
                        <span>{{ $policies->firstItem() }}–{{ $policies->lastItem() }} of {{ $policies->total() }}</span>
                        <div role="group" aria-label="Pagination">
                            @if($policies->onFirstPage())<button type="button" disabled aria-label="Previous preset page">‹</button>@else<a href="{{ $policies->previousPageUrl() }}" aria-label="Previous preset page" rel="prev">‹</a>@endif
                            <span>{{ $policies->currentPage() }} / {{ $policies->lastPage() }}</span>
                            @if($policies->hasMorePages())<a href="{{ $policies->nextPageUrl() }}" aria-label="Next preset page" rel="next">›</a>@else<button type="button" disabled aria-label="Next preset page">›</button>@endif
                        </div>
                    </nav>
                @endif
                    <dialog class="np-policy-preview qaw-policy-drawer np-preset-pane np-preset-detail-pane" x-effect="if (detailOpen && !$el.open) $el.showModal(); else if (!detailOpen && $el.open) $el.close()" role="dialog" aria-modal="true" aria-labelledby="policy-preview-heading" @keydown.tab="trapTab($event)" @cancel.prevent="closePreview()" @click="if ($event.target === $el) { const box=$el.getBoundingClientRect(); if ($event.clientX < box.left || $event.clientX > box.right || $event.clientY < box.top || $event.clientY > box.bottom) closePreview(); }">
                        <header class="np-preview-top np-preset-header"><div><p class="native-policy-eyebrow np-preset-kicker">Policy details</p><h3 id="policy-preview-heading" class="np-preset-title" x-text="selectedPolicy?.name"></h3></div><button x-ref="previewClose" type="button" @click="closePreview()" class="native-policy-close np-preset-close" aria-label="Close policy preview"><span class="np-preset-close-glyph" aria-hidden="true"><img src="{{ asset('images/policy-preset-panes/80d657d5-b738-4549-a57d-0d8ec2a2f095.svg') }}" alt=""><img src="{{ asset('images/policy-preset-panes/5fd936d0-5e57-4652-92ac-53d6f5fa48a2.svg') }}" alt=""></span></button></header>
                        <div class="np-preview-content np-preset-body">
                        <div data-pl-skeleton="form" role="status" aria-label="Loading policy settings…" x-cloak x-show="configurationBusy">Loading policy settings…</div>
                        <p x-show="configurationError" x-text="configurationError" role="alert" class="native-policy-callout is-error"></p>
                        <div class="qaw-section-heading np-preset-heading"><h4>Settings</h4></div>
                        <dl class="np-preview-settings"><template x-for="row in policyFacts(selectedPolicy)" :key="row.label"><div><dt x-text="row.label"></dt><dd x-text="row.value"></dd></div></template></dl>
                        <details class="qaw-form-disclosure" x-show="selectedPolicy?.description"><summary>Description</summary><p class="np-preview-description" x-text="selectedPolicy?.description"></p></details>
                        <div class="np-preview-note" x-show="selectedPolicy?.managedDefault" x-text="isSuper ? 'Default for all Facilities. Explicit assignments can override it.' : 'Managed by Qubyx. These settings are locked. Attach your own policy to override the default.'"></div>
                        <div class="qaw-section-heading np-preset-heading np-preview-assignment-heading"><h4>Assignments <span x-text="`(${previewTargets.length})`"></span></h4>@include('operations.partials.policy-info', ['label'=>'Assignments','text'=>'Includes inherited assignments within the selected facility. Client receipt is shown on the workstation.','placement'=>'start','iconAsset'=>asset('images/policy-preset-panes/1e37e120-ec71-4cae-abac-55d15d950b61.svg')])</div>
                        <ul class="np-preview-targets"><template x-for="node in previewTargets" :key="`${node.type}-${node.id}`"><li><span x-text="node.name"></span><small x-text="node.type"></small></li></template></ul>
                        <p class="np-preview-scope" x-show="previewTargets.length === 0" x-text="nodes.length ? 'No assignments in this facility.' : 'Select a facility to see assignments.'"></p>
                        </div>
                        <footer class="np-preview-actions np-preset-actions">
                            @if($canWrite)<form class="qaw-preview-duplicate" method="post" :action="selectedPolicy?.duplicateUrl" x-show="selectedPolicy?.canEdit" @submit.prevent="saveAction($event, 'duplicate')">@csrf<button type="submit" class="qaw-secondary-action" :disabled="persistBusy || configurationBusy">Duplicate</button></form>@endif
                            <div class="qaw-footer-primary"><button type="button" class="op-btn" :disabled="configurationBusy" @click="configurePreview($event)" x-text="configurationBusy ? 'Opening…' : selectedPolicy?.canEdit ? 'Configure' : 'View settings'"></button>@if($canWrite)<button type="button" class="op-btn op-btn-primary" x-show="!selectedPolicy?.managedDefault" :disabled="configurationBusy || !selectedPolicy?.ready || !nodes.length" @click="closePreview(); openPicker(selectedPolicy)">Attach</button>@endif</div>
                        </footer>
                    </dialog>
                @if($canWrite)
                    <div class="native-policy-library-actions" :inert="detailOpen">
                        <p @class(['sr-only' => $isSuper])>Drag a ready preset to a target, or use Attach.</p>
                        @if($isSuper)
                            <button type="button" class="native-policy-managed-create-button" @click="openCreate(true)" :disabled="!!managedDefaultFor(activeKind)">
                                <span class="np-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6v18h12V7l-4-4Z"/><path d="M14 3v5h4M9 12h6M9 15h6M9 18h4"/></svg></span>
                                <span class="np-managed-copy"><strong x-text="managedDefaultFor(activeKind) ? 'Qubyx managed default active' : 'Create Qubyx managed default'"></strong><span x-text="managedDefaultFor(activeKind) ? 'Default policy for all facilities.' : 'Set a default policy for all facilities.'"></span></span>
                                <svg class="np-managed-arrow" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                            </button>
                        @endif
                    </div>
                @endif
            </section>
            <section class="native-policy-tree" aria-label="Organization assignment tree">
                <div class="native-policy-tree-toolbar">
                    <div class="np-map-heading np-pane-title"><span class="np-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-4h12v4"/></svg></span><h3>Organization map</h3></div>
                    <div class="native-policy-tree-tools">
                        @if($isSuper)
                            <div class="native-policy-scopebar"><label for="native-policy-facility">Facility</label><div class="np-facility-field"><svg class="np-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V5l9-2v18M13 9h7v12M2 21h20M8 7v1m0 3v1m0 3v1m0 3v2m9-8v1m0 3v1"/></svg><select id="native-policy-facility" class="op-input" @change="setFacility($event.target.value)"><option value="" @selected(!$filterFacilityId)>Select a Facility</option>@foreach($facilities as $facility)<option value="{{ $facility->id }}" @selected((int)$filterFacilityId === (int)$facility->id)>{{ $facility->name }}</option>@endforeach</select></div></div>
                        @else
                            <span class="native-policy-own-facility" title="{{ $facilities->first()?->name }}">{{ $facilities->first()?->name }}</span>
                        @endif
                        <label class="native-policy-tree-search"><span class="sr-only">Search organization targets</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg><input type="search" x-model="treeSearch" placeholder="Find target…" aria-label="Search organization targets" :disabled="nodes.length === 0"></label>
                    </div>
                </div>
                <div class="native-policy-map-shell" :class="{ 'is-empty': nodes.length === 0 }">
                    <div x-ref="policyMap" class="native-policy-map" x-show="nodes.length > 0" aria-label="Interactive organization policy map"></div>
                    <div class="native-policy-map-empty np-map-facility-empty" x-show="nodes.length === 0">@include('operations.partials.policy-map-empty-illustration')@if($isSuper && !$filterFacilityId)<strong>Select a Facility</strong><span>Choose a facility to explore its workgroups and workstations.</span>@else<strong>No organization targets</strong><span>There are no authorized facilities or workstations in this view.</span>@endif</div>
                    <div data-pl-skeleton="chart" role="status" aria-label="Loading organization map…" x-cloak x-show="nodes.length > 0 && !policyMap && !policyMapError" style="position: absolute; inset: 12px">Loading organization map…</div>
                    <div class="native-policy-map-error" data-feedback-error x-show="policyMapError" role="alert" x-text="policyMapError"></div>
                    <div class="native-policy-map-controls" x-show="nodes.length > 0" role="group" aria-label="Map controls"><button type="button" @click="policyMap?.zoomIn()" aria-label="Zoom in" title="Zoom in">+</button><button type="button" @click="policyMap?.zoomOut()" aria-label="Zoom out" title="Zoom out">−</button><button type="button" @click="policyMap?.fit()" aria-label="Fit visible nodes" title="Fit visible nodes">⤢</button><button type="button" @click="policyMap?.reset()" aria-label="Collapse all branches" title="Collapse all branches">↺</button></div>

                </div>
            </section>
        </div>
        </div>
        <script type="application/json" data-policy-editor-config>@json($editorConfigPayload)</script>
        <div data-policy-editor-host>
        @if($selectedPolicy)
            <dialog id="policy-configuration" class="native-policy-detail qaw-policy-drawer qaw-policy-configuration np-preset-pane np-preset-edit-pane" role="dialog" aria-modal="true" aria-labelledby="policy-configuration-heading" tabindex="-1"
                x-data="{ discardOpen: false, editStep: 1, editAux: false,
                    nextEdit() {
                        const form = $el.querySelector('[data-policy-editor]');
                        const invalid = [...(form?.elements || [])].find(item => ['name','description'].includes(item.name) &amp;&amp; item.willValidate &amp;&amp; !item.checkValidity());
                        if (invalid) { invalid.reportValidity(); return; }
                        this.editAux = false; this.editStep = 2; this.activeTab = 'settings';
                        this.$nextTick(() => form?.querySelector('[data-edit-preset-step=&quot;2&quot;] input:not([type=hidden]):not(:disabled),[data-edit-preset-step=&quot;2&quot;] select:not(:disabled)')?.focus());
                    },
                    showEditAux(view) { this.editStep = 2; this.editAux = true; this.activeTab = view; },
                    trapFocus(event) {
                    const controls = [...$el.querySelectorAll('button:not(:disabled), input:not(:disabled), select:not(:disabled), textarea:not(:disabled), a[href]')].filter(item => item.offsetParent !== null && !item.closest('[inert]'));
                    const first = controls[0], last = controls[controls.length - 1];
                    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
                    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
                } }" @keydown.tab="trapFocus($event)" x-init="editAux = ['schedule','assigned','activity'].includes(activeTab); if (editAux) editStep = 2; $nextTick(() => $el.showModal())"
                @cancel.prevent="if (discardOpen) { discardOpen = false; $refs.configurationClose.focus(); } else { $refs.configurationClose.click(); }">
                <header class="qaw-drawer-heading np-preset-header">
                    <div><p class="native-policy-eyebrow np-preset-kicker">{{ $canEditSelectedPolicy && !$selectedPolicy->archived_at ? 'EDIT' : 'VIEW' }} {{ $selectedPolicy->kind === 'qa' ? 'QA' : 'CALIBRATION' }} POLICY</p><h2 class="np-preset-title" id="policy-configuration-heading">{{ $selectedNative ? ($canEditSelectedPolicy && !$selectedPolicy->archived_at ? 'Edit a settings preset' : 'Settings preset') : $selectedPolicy->name }}</h2></div>
                    <button type="button" class="native-policy-close np-preset-close" x-ref="configurationClose" aria-label="Close policy settings" @click="if (dirty) { discardOpen = true; $nextTick(() => $refs.keepEditing.focus()); } else { $refs.discardChanges.click(); }"><span class="np-preset-close-glyph" aria-hidden="true"><img src="{{ asset('images/policy-preset-panes/80d657d5-b738-4549-a57d-0d8ec2a2f095.svg') }}" alt=""><img src="{{ asset('images/policy-preset-panes/5fd936d0-5e57-4652-92ac-53d6f5fa48a2.svg') }}" alt=""></span></button>
                    @if($selectedNative)
                    <div class="native-policy-wizard-steps np-preset-steps" aria-label="Edit progress"><span :class="{ 'is-current': editStep === 1 &amp;&amp; !editAux }"><b>1</b><span>Details</span></span><img src="{{ asset('images/policy-preset-panes/408b61de-abfe-484c-b6ba-a654865be027.svg') }}" alt="" aria-hidden="true"><span :class="{ 'is-current': editStep === 2 }"><b>2</b><span>Settings</span></span></div>
                    @endif
                </header>
                <dialog class="qaw-discard-confirm" data-feedback-surface data-feedback-tone="warning" role="alertdialog" aria-modal="true" aria-labelledby="policy-discard-title" aria-describedby="policy-discard-description"
                    x-effect="if (discardOpen && !$el.open) { $el.showModal(); $nextTick(() => $refs.keepEditing.focus()); } else if (!discardOpen && $el.open) { $el.close(); }"
                    @keydown.tab.stop @keydown.escape.stop
                    @cancel.prevent.stop="discardOpen = false; $nextTick(() => $refs.configurationClose.focus())"
                    @close="if (!$el.open && discardOpen) { discardOpen = false; $nextTick(() => $refs.configurationClose.focus()); }"
                    @click="if ($event.target === $el) { const bounds = $el.getBoundingClientRect(); if ($event.clientX < bounds.left || $event.clientX > bounds.right || $event.clientY < bounds.top || $event.clientY > bounds.bottom) { discardOpen = false; $nextTick(() => $refs.configurationClose.focus()); } }">
                    <header data-feedback-header><h3 id="policy-discard-title">Discard unsaved changes?</h3></header>
                    <div data-feedback-body><p id="policy-discard-description">Your saved preset will stay unchanged.</p></div>
                    <footer data-feedback-actions><button type="button" class="op-btn" x-ref="keepEditing" @click="discardOpen = false; $nextTick(() => $refs.configurationClose.focus())">Keep editing</button><button type="button" class="op-btn op-btn-danger" data-feedback-action="danger" x-ref="discardChanges" @click="dirty = false; discardOpen = false; $el.closest('dialog').close(); closeConfiguration()">Discard changes</button></footer>
                </dialog>
                <div class="qaw-drawer-content" :inert="discardOpen">
                @if($selectedNative)
                    @include('operations.partials.policy-form')
                @else<div class="native-policy-historical"><p class="native-policy-eyebrow">HISTORICAL DEFINITION</p><h3>{{ $selectedPolicy->name }}</h3><p>This policy uses an earlier schema. Its definition remains available for audit but cannot be attached as native PerfectLum settings. Create a Calibration or QA policy to configure native settings.</p></div>@endif
                </div>
                <footer class="qaw-drawer-footer np-preset-actions" :inert="discardOpen">
                    <div class="qaw-footer-options np-preset-edit-more" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="if (open) { $event.preventDefault(); $event.stopPropagation(); open = false; $refs.more.focus(); }">
                        <button type="button" class="qaw-secondary-action" x-ref="more" @click="open = !open" :aria-expanded="open">More actions <i data-lucide="chevron-down" aria-hidden="true"></i></button>
                        <div class="qaw-footer-menu" x-show="open" x-cloak>
                            <p class="np-preset-edit-revision">{{ $selectedPolicy->current_version ? 'Revision '.$selectedPolicy->current_version : 'Draft' }}</p>
                            @if($selectedNative)
                                <button type="button" @click="editAux = false; editStep = 1; open = false">Preset details</button>
                                <button type="button" @click="editAux = false; editStep = 2; activeTab = 'settings'; open = false">Settings</button>
                                <button type="button" @click="showEditAux('schedule'); open = false">{{ $selectedPolicy->kind === 'qa' ? 'PC test suite' : 'Schedule status' }}</button>
                                <button type="button" @click="showEditAux('assigned'); open = false">{{ $selectedPolicy->managed_default ? 'Default coverage' : 'Assigned to' }}</button>
                                <button type="button" @click="showEditAux('activity'); open = false">Activity</button>
                            @endif
                            @if($canEditSelectedPolicy && !$selectedPolicy->archived_at)
                                <form method="post" action="{{ route('operations.policies.duplicate', $selectedPolicy->id) }}" @submit.prevent="saveAction($event, 'duplicate')">@csrf<button type="submit">Duplicate preset</button></form>
                                @unless($selectedPolicy->managed_default)<form method="post" action="{{ route('operations.policies.archive', $selectedPolicy->id) }}" @submit.prevent="saveAction($event, 'archive')">@csrf<button type="submit" class="qaw-danger-action">Archive preset</button></form>@endunless
                            @endif
                        </div>
                    </div>
                    <span class="qaw-save-state np-preset-edit-save-state" x-show="dirty" x-cloak>Unsaved changes</span>
                    <div class="qaw-footer-primary">
                        <button type="button" class="op-btn" @click="$refs.configurationClose.click()">{{ $canEditSelectedPolicy && !$selectedPolicy->archived_at ? 'Cancel' : 'Close' }}</button>
                        @if($selectedNative)
                            <button type="button" class="op-btn" x-show="editStep === 2 || editAux" @click="if (editAux) { editAux = false; editStep = 2; activeTab = 'settings'; } else { editStep = 1; }">Back</button>
                            <button type="button" class="op-btn op-btn-primary np-preset-primary" x-show="!editAux &amp;&amp; editStep === 1" @click="nextEdit()">Next</button>
                            @if($canEditSelectedPolicy && !$selectedPolicy->archived_at)<button form="policy-settings-form-{{ $selectedPolicy->id }}" type="submit" class="op-btn op-btn-primary np-preset-primary" x-show="editStep === 2 &amp;&amp; !editAux" :disabled="saving"><span x-text="saving ? 'Saving…' : 'Save revision'"></span></button>@endif
                        @endif
                    </div>
                </footer>
            </dialog>
        @endif
        </div>
    </div>
    @if($canWrite)
        <form x-ref="attachForm" method="post" class="hidden">@csrf<input type="hidden" name="scope_type"><input type="hidden" name="scope_id"><input type="hidden" name="confirm_impact" value="1"><input type="hidden" name="expected_policy_version" :value="impact?.expected_policy_version || ''"><input type="hidden" name="impact_token" :value="impact?.impact_token || ''"></form>
        <form x-ref="removeForm" method="post" class="hidden">@csrf<input type="hidden" name="expected_policy_id"><input type="hidden" name="expected_policy_version"></form>
        <form x-ref="reapplyForm" method="post" class="hidden">@csrf<input type="hidden" name="workstation_id"><input type="hidden" name="expected_version"><input type="hidden" name="confirm_override" value="1"></form>
        @include('operations.partials.policy-create-wizard')
        <div class="native-policy-modal-layer" @keydown.tab="trapTab($event)" x-show="pickerOpen" x-cloak @keydown.escape.window="escape($event,'picker')"><div class="native-policy-modal-scrim" @click="closePicker()"></div><div class="native-policy-dialog" role="dialog" aria-modal="true" aria-labelledby="native-policy-picker-heading" data-feedback-surface="target-picker"><div class="native-policy-dialog-header" data-feedback-header><div><p class="native-policy-eyebrow" data-feedback-eyebrow>ATTACH POLICY</p><h3 id="native-policy-picker-heading">Choose a target</h3></div><button type="button" class="native-policy-close" data-feedback-close @click="closePicker()" aria-label="Close"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div><div data-feedback-body><div class="qaw-picker-context"><strong x-text="pendingPolicy?.name"></strong></div><div class="native-policy-picker-list"><template x-for="node in targetOptions" :key="`${node.type}-${node.id}`"><button type="button" class="native-policy-picker-target" x-ref="pickerFirst" :data-depth="node.depth" @click="openImpact(pendingPolicy,node)"><span x-text="node.type"></span><strong x-text="node.name"></strong><span aria-hidden="true">→</span></button></template></div></div></div></div>
        <div class="native-policy-modal-layer" @keydown.tab="trapTab($event)" x-show="impactOpen" x-cloak @keydown.escape.window="escape($event,'impact')"><div class="native-policy-modal-scrim" @click="closeImpact()"></div><div class="native-policy-dialog native-policy-impact" role="dialog" aria-modal="true" aria-labelledby="native-policy-impact-heading" data-feedback-surface="assignment-impact"><div class="native-policy-dialog-header" data-feedback-header><div><p class="native-policy-eyebrow" data-feedback-eyebrow>Assignment preview</p><h3 id="native-policy-impact-heading">Attach <span x-text="pendingPolicy?.name"></span>?</h3></div><button x-ref="closeImpact" type="button" class="native-policy-close" data-feedback-close @click="closeImpact()" aria-label="Close"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div><div data-feedback-body class="confirmation-policy-body"><div class="qaw-picker-context"><span>Target</span><strong x-text="pendingTarget?.name"></strong>@include('operations.partials.policy-info', ['label'=>'Inheritance','text'=>'Workstations inherit this assignment unless a closer assignment overrides it.','placement'=>'start'])</div><div data-pl-skeleton="list" role="status" aria-label="Checking workstations and native catalog support…" x-cloak x-show="impactBusy" class="native-policy-impact-loading">Checking workstations and native catalog support…</div><div x-show="impactError" class="native-policy-callout is-error" role="alert" x-text="impactError"></div><div x-show="persistNotice" class="native-policy-callout" role="status" x-text="persistNotice"></div><div x-show="impact"><div class="native-policy-impact-stats"><div><strong x-text="impact?.total ?? 0"></strong><span>workstations</span></div><div><strong x-text="impact?.inherited ?? 0"></strong><span>will inherit</span></div><div><strong x-text="impact?.overridden ?? 0"></strong><span>closer overrides</span></div><div><strong x-text="impact?.blocked ?? 0"></strong><span>blocked</span></div></div><div class="qaw-impact-help">@include('operations.partials.policy-info', ['label'=>'Impact counts','text'=>'Blocked workstations may be counted as inheriting. Their current settings stay in place until the issue is resolved.','placement'=>'start'])</div><div class="native-policy-impact-sample" x-show="impact?.sample?.length"><template x-for="item in impact?.sample || []" :key="item.workstation_id"><div><span x-text="item.name || `Workstation #${item.workstation_id}`"></span><span class="native-policy-chip" :data-tone="item.status === 'blocked' ? 'bad' : 'info'" x-text="({supported: 'Supported by client catalog', blocked: 'Not supported by this client', unknown: 'Client support not confirmed'})[item.status] || item.status"></span><small x-show="item.reason" x-text="item.reason"></small><small x-show="item.replaced_policy_name" x-text="`Replaces ${item.replaced_policy_name}`"></small></div></template></div></div></div><div class="native-policy-dialog-actions" data-feedback-actions><button type="button" class="op-btn" @click="closeImpact()">Cancel</button><button x-ref="confirmAttach" type="button" class="op-btn op-btn-primary" :disabled="!impact || impactBusy || persistBusy" @click="confirmAttach()">Confirm attachment</button></div></div></div>
        <div class="native-policy-modal-layer" @keydown.tab="trapTab($event)" x-show="removeOpen" x-cloak @keydown.escape.window="escape($event,'remove')"><div class="native-policy-modal-scrim" @click="closeRemove()"></div><div class="native-policy-dialog" role="dialog" aria-modal="true" aria-labelledby="native-policy-remove-heading" data-feedback-surface="assignment-remove"><div class="native-policy-dialog-header" data-feedback-header><div><p class="native-policy-eyebrow" data-feedback-eyebrow>REMOVE OVERRIDE</p><h3 id="native-policy-remove-heading">Remove direct assignment?</h3></div><button type="button" class="native-policy-close" data-feedback-close @click="closeRemove()" aria-label="Close"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></div><div data-feedback-body class="confirmation-policy-body"><p class="native-policy-dialog-intro"><strong x-text="removePending?.nodeName"></strong> will stop using this direct policy.</p><div class="native-policy-callout"><span x-show="removeFallback">It will use <strong x-text="removeFallback?.policy_name"></strong><span x-show="removeFallback?.managedDefault"> as the Qubyx default.</span><span x-show="!removeFallback?.managedDefault"> from the nearest ancestor.</span></span><span x-show="!removeFallback">There is no fallback policy for this kind. Managed settings will be released, with any manual changes preserved.</span></div><div x-show="persistError" class="native-policy-callout is-error" role="alert" x-text="persistError"></div></div><div class="native-policy-dialog-actions" data-feedback-actions><button type="button" class="op-btn" @click="closeRemove()">Cancel</button><button x-ref="confirmRemove" type="button" class="op-btn op-btn-danger" :disabled="persistBusy" @click="confirmRemove()">Remove override</button></div></div></div>
    @endif
</div>
@endsection
