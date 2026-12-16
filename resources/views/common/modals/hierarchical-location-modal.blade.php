@include('common.modals.partials.luminance-alert-state')
<style>
    .hierarchy-report-overlay > .hierarchy-report-panel {
        align-self: stretch;
        width: min(502px, 100%) !important;
        height: auto !important;
    }

    .hierarchy-report-chart > svg {
        display: block;
        max-width: 100%;
        height: auto;
    }
    @media (min-width:1024px) { body[data-compact-desktop] .hierarchy-report-panel { zoom:1.111111111; } }
    .hierarchy-report-panel .hr-header { position:relative; flex:none; padding:34px 28px 14px; border-bottom:1px solid #e8edf5; background:#f3f1ff; }
    .hr-header > p:first-child { margin:0; color:#90a1b9; font-size:10.8px; font-weight:600; line-height:15.12px; letter-spacing:.06em; text-transform:uppercase; }
    .hr-header h3 { margin:6px 20px 0 0; color:#151d34; font-size:18px; font-weight:600; line-height:23.4px; letter-spacing:-.02em; }
    .hr-header .hr-subtitle { margin:4px 0 0; color:#5f6f85; font-size:10.8px; line-height:16.2px; }
    .hr-header .hr-close { position:absolute; top:22px; right:20px; display:grid; place-items:center; width:30px; height:30px; border:1px solid #fff; border-radius:8px; color:#70809a; background:#ffffff99; }
    .hr-close svg { width:16px; height:16px; }
    .hr-scroll { flex:1; min-height:0; overflow-y:auto; background:#fff; }
    .hr-intro { display:flex; align-items:center; gap:12px; padding:16px 28px; border-bottom:1px solid #e9eef5; color:#64748b; font-size:11px; line-height:17.5px; }
    .hr-content { padding:24px 30px; }
    .hr-section + .hr-section { margin-top:16px; }
    .hr-section > h4 { margin:0; padding:5px 8px; border-radius:5px; background:#f1f0ff; color:#0f172a; font-size:12px; font-weight:700; line-height:18px; text-align:center; }
    .hierarchy-report-panel .hr-scores { width:100%; table-layout:fixed; border-collapse:collapse; margin-top:12px; text-align:center; }
    .hierarchy-report-panel .hr-scores :is(th,td) { padding:2.5px 3px; color:#0f172a !important; font-size:11px !important; font-weight:600 !important; line-height:17.5px !important; letter-spacing:0 !important; overflow-wrap:anywhere; }
    .hierarchy-report-panel .hr-scores th:first-child { width:36%; padding-left:0; text-align:left; }
    .hierarchy-report-panel .hr-scores th:nth-child(2) { width:13%; }
    .hierarchy-report-panel .hr-scores th:nth-child(3) { width:38%; }
    .hierarchy-report-panel .hr-scores th:nth-child(4) { width:13%; }
    .hierarchy-report-panel .hr-scores thead th { padding-bottom:8px; color:#94a3b8 !important; font-size:10.8px !important; font-weight:500 !important; line-height:16.2px !important; letter-spacing:.08em !important; text-transform:uppercase; }
    .hierarchy-report-panel .hr-scores td:last-child { padding-inline:0; }
    .hr-badge { display:inline-flex; align-items:center; justify-content:center; border-radius:4.5px; padding:2px 5px; font-size:10px; font-weight:500; line-height:14px; white-space:nowrap; }
    .hr-badge.bg-emerald-100 { background:#ecfdf5; color:#047857; }
    .hr-badge.bg-rose-100 { background:#fce7ed; color:#b0193b; }
    .hr-scores .hr-badge { width:min(100%,58px); padding-inline:0; }
    .hr-scores .hr-badge.hr-unscored { width:24px; }
    .hr-graph { display:grid; place-items:center; min-width:0; aspect-ratio:1.6; margin:8px 0 0; overflow:hidden; border:1px solid #e2e8f0; border-radius:5px; background:#fbfbfb; }
    .hr-graph > img,.hr-graph .hierarchy-report-chart { display:block; width:100%; height:auto; }
    .hr-graph svg { display:block; width:100%; height:auto; }
    .hr-footer { display:flex; flex:none; justify-content:space-between; gap:12px; padding:16px 24px; border-top:1px solid #e8edf5; background:#fff; }
    .hr-footer a { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:9px 14px; border:1px solid #cbd5e1; border-radius:999px; color:#475569; font-size:10.8px; font-weight:500; line-height:16px; text-transform:uppercase; letter-spacing:.06em; }
    .hr-footer svg { width:14px; height:14px; }
    .hierarchy-report-panel :is(button,a):focus-visible { outline:2px solid #159bd5; outline-offset:3px; }
</style>
@include('common.modals.partials.report-summary-renderer')
@include('common.modals.partials.display-detail-design-style')

<!-- HIERARCHICAL LOCATION MODAL SYSTEM (Alpine.js) -->
@include('common.modals.partials.entity-edit-modals')
@include('common.modals.partials.workstation-edit-modal')

<div x-data="hierarchyModal()"
     data-hierarchy-modal-root
     @open-hierarchy.window="open($event.detail)"
     @open-hierarchy-report.window="openHistoryReport({id:$event.detail.id,name:$event.detail.title})"
     @entity-profile-saved.window="refreshEntityProfile($event.detail)"
     class="font-sans">
     
    <!-- OVERLAY -->
    <div x-cloak x-show="isOpen" 
         x-transition.opacity.duration.160ms
         class="hierarchy-modal-scrim fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-[9000]"
         @click="close()"></div>

    @include('common.modals.partials.facility-detail-design')

    <!-- 2. WORKGROUP / WORKSTATION / DISPLAY: SIDE PANEL DRAWER -->
    <div x-cloak x-show="isOpen && current.type !== 'facility'" 
         class="fixed inset-0 z-[9030] flex justify-end pointer-events-none"
         :class="{ 'hierarchy-display-detail-overlay': current.type === 'display', 'hierarchy-drawer-empty': !current.type }">
         
        <!-- Drawer Panel -->
        <div x-cloak x-show="isOpen && current.type !== 'facility'"
             x-transition:enter="transform transition duration-[240ms] ease-[cubic-bezier(.22,1,.36,1)]"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transform transition duration-[180ms] ease-in"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="translate-x-full"
             @click.stop
             role="dialog" aria-modal="true" :aria-label="displaySettingsOnly ? @js(__('Display Settings')) : current.type + ' details'" class="hierarchy-drawer-panel h-full rounded-none bg-[#F4F6F9] shadow-[-20px_0_60px_-15px_rgba(0,0,0,0.3)] pointer-events-auto flex flex-col relative overflow-hidden"
             :class="current.type === 'display' ? 'hierarchy-display-detail-panel' : (current.type === 'workgroup' ? 'entity-detail-panel ed-workgroup-panel' : (current.type === 'workstation' ? 'entity-detail-panel ed-workstation-panel' : ''))"
             style="width: min(1080px, 100vw);">
            
            <!-- Global Nav Buttons for Drawer -->
            <div x-show="current.type !== 'workgroup' && current.type !== 'workstation' && current.type !== 'display'" class="hierarchy-drawer-actions absolute top-6 right-6 flex items-center gap-3 z-50" :class="current.type === 'display' ? 'hierarchy-display-detail-actions' : ''">
                <button x-show="viewStack.length > 1" @click="popView()" class="p-2 rounded-full bg-black/10 hover:bg-black/20 text-white transition-colors backdrop-blur-sm" title="{{ __('Go Back') }}">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </button>
                <button x-show="current.type === 'display'" @click="openDisplayStructureMap()" class="inline-flex items-center gap-2 rounded-full bg-black/10 hover:bg-black/20 px-4 py-2 text-xs font-semibold text-white transition-colors backdrop-blur-sm" title="{{ __('Open structure map') }}">
                    <i data-lucide="workflow" class="w-4 h-4"></i>
                    {{ __('Map') }}
                </button>
                <button x-show="current.type === 'workgroup'" @click="openWorkgroupStructureMap()" class="inline-flex items-center gap-2 rounded-full bg-black/10 hover:bg-black/20 px-4 py-2 text-xs font-semibold text-white transition-colors backdrop-blur-sm" title="{{ __('Open workgroup map') }}">
                    <i data-lucide="workflow" class="w-4 h-4"></i>
                    {{ __('Map') }}
                </button>
                <button x-show="current.type === 'workstation'" @click="openWorkstationStructureMap()" class="inline-flex items-center gap-2 rounded-full bg-black/10 hover:bg-black/20 px-4 py-2 text-xs font-semibold text-white transition-colors backdrop-blur-sm" title="{{ __('Open workstation map') }}">
                    <i data-lucide="workflow" class="w-4 h-4"></i>
                    {{ __('Map') }}
                </button>
                <button @click="close()" class="p-2 rounded-full bg-black/10 hover:bg-black/20 text-white transition-colors backdrop-blur-sm" title="{{ __('Close') }}">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- ============================== -->
            <!-- 2. WORKGROUP VIEW -->
            <!-- ============================== -->
            @include('common.modals.partials.workgroup-detail-design')

            <!-- ============================== -->
            <!-- 3. WORKSTATION VIEW -->
            <!-- ============================== -->
            @include('common.modals.partials.workstation-detail-design')

            <!-- ============================== -->
            <!-- 4. DISPLAY VIEW (Settings) -->
            <!-- ============================== -->
            <template x-if="current.type === 'display'">
                @include('common.modals.partials.display-detail-design')
            </template>

        </div>
    </div>

    <template x-teleport="body">
    <div x-cloak x-show="historyReportOpen"
         x-transition.opacity.duration.200ms
         class="hierarchy-report-overlay fixed inset-0 z-[12000] flex items-stretch justify-end bg-slate-950/45 backdrop-blur-sm p-3"
         style="z-index: 2147483400;"
         @keydown.escape.window="if (historyReportOpen && !document.querySelector('dialog[open]')) closeHistoryReport()"
         @click.self="closeHistoryReport()">
        <div x-cloak x-show="historyReportOpen"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             role="dialog" aria-modal="true" :aria-label="historyReportTitle" class="rr-panel hierarchy-report-panel relative z-[12010] flex flex-col overflow-hidden rounded-[1.25rem] border border-slate-200 bg-white shadow-[0_30px_90px_-20px_rgba(15,23,42,0.45)]"
             style="z-index: 2147483401;"
             @click.stop>
            <header class="hr-header rr-toolbar">
                <p>{{ __('Report Summary') }}</p>
                <h3 x-text="historyReportTitle"></h3>
                <p x-show="historyReportDetail" class="hr-subtitle rr-hidden-subtitle">
                    <span x-text="historyReportDetail?.performedAt || '-'"></span>
                    <span class="mx-1">&middot;</span>
                    <span x-text="historyReportDetail?.display?.display || '-'"></span>
                </p>
                <button type="button" aria-label="Close report" class="hr-close" @click="closeHistoryReport()">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </header>
            <div class="hr-scroll rr-scroll">
                <template x-if="historyReportLoading">
                    <div class="flex h-full min-h-[320px] items-center justify-center">
                                                <div class="rounded-2xl border border-slate-200 bg-white px-6 py-5 text-sm font-semibold text-slate-500 shadow-sm"><div data-pl-skeleton="report" role="status" aria-label="{{ __('Loading history report...') }}">{{ __('Loading history report...') }}</div></div>
                    </div>
                </template>
                <template x-if="!historyReportLoading && historyReportError">
                    <div data-feedback-error role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-6 py-5 text-sm text-rose-700" x-text="historyReportError"></div>
                </template>
                <template x-if="!historyReportLoading && !historyReportError && historyReportDetail">
                    <div x-html="window.PerfectlumReportSummary.render(historyReportDetail)"></div>
                </template>
            </div>
            <footer x-show="historyReportDetail?.printUrl" class="hr-footer rr-footer">
                @include('common.modals.partials.report-actions', ['printBinding' => 'historyReportDetail?.printUrl'])
            </footer>
        </div>
    </div>
    </template>

    <template x-teleport="body">
        <div x-cloak x-show="workstationMoveConfirmOpen"
             class="fixed inset-0 flex items-center justify-center bg-slate-950/35 px-4"
             style="z-index: 2147483210;"
             x-transition.opacity
             @click.self="closeWorkstationMoveConfirm()"
             @keydown.escape.stop="closeWorkstationMoveConfirm()">
            <section role="dialog" aria-modal="true" aria-labelledby="workstation-move-title" class="workstation-move-confirm" data-feedback-surface="workstation-move">
                <header data-feedback-header>
                    <div class="min-w-0">
                    <h3 id="workstation-move-title">{{ __('Confirm workstation move') }}</h3>
                    <p><span x-text="workstationDetail?.name || '-'"></span> <span aria-hidden="true">·</span> <span x-text="selectedWorkstationFacilityName()"></span></p>
                    </div>
                </header>
                <dl data-feedback-body>
                    <div>
                        <dt>{{ __('Current workgroup') }}</dt>
                        <dd x-text="workstationDetail?.workgroup?.name || '-'"></dd>
                    </div>
                    <div class="workstation-move-destination">
                        <dt>{{ __('Destination workgroup') }}</dt>
                        <dd x-text="selectedWorkstationWorkgroupName()"></dd>
                    </div>
                </dl>
                <footer class="workstation-move-actions" data-feedback-actions>
                    <button type="button" x-ref="workstationMoveConfirmCancel" class="workstation-move-button" :disabled="workstationMoveLoading" @click="closeWorkstationMoveConfirm()">{{ __('Back') }}</button>
                    <button type="button" class="workstation-move-button is-primary" data-feedback-action="primary" :disabled="workstationMoveLoading" @click="saveWorkstationHierarchyMove()" x-text="workstationMoveLoading ? @js(__('Moving…')) : @js(__('Move Workstation'))"></button>
                </footer>
            </section>
        </div>
    </template>

    <template x-teleport="body">
        <div x-cloak x-show="settingsConfirmOpen"
             class="fixed inset-0 flex items-center justify-end bg-slate-950/35 px-4"
             style="z-index: 2147483150;"
             x-transition.opacity
             @click.self="closeSettingsSaveConfirm()">
            <div x-cloak x-show="settingsConfirmOpen" data-feedback-surface="display-settings-save"
                 role="dialog" aria-modal="true" aria-labelledby="display-settings-confirm-title"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="translate-y-2 scale-[0.98] opacity-0"
                 x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                 x-transition:leave-end="translate-y-2 scale-[0.98] opacity-0"
                 class="w-full max-w-md overflow-hidden rounded-[1.5rem] border border-slate-200 bg-white shadow-[0_24px_80px_rgba(15,23,42,0.24)]"
                 style="z-index: 2147483151; margin-right: max(20px, calc((min(1080px, 100vw - 120px) - min(28rem, 100vw - 2rem)) / 2 - 28px));">
                <div class="border-b border-slate-100 px-6 py-5" data-feedback-header>
                    <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400" data-feedback-eyebrow>{{ __('Confirm Save') }}</p>
                    <h3 id="display-settings-confirm-title" class="mt-2 text-xl font-extrabold tracking-tight text-slate-900">{{ __('Save Display Settings?') }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ __('This will update the display settings, luminance alert and financial values shown in this modal.') }}</p>
                    </div>
                </div>

                <div class="space-y-4 px-6 py-5" data-feedback-body>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ __('Display') }}</p>
                        <p class="mt-3 text-base font-bold text-slate-900" x-text="displayDetail?.name || '-'"></p>
                        <p x-show="displayFirmwareFile" class="mt-2 break-words text-sm text-slate-600">
                            {{ __('Firmware for all displays of this model:') }} <span x-text="displayFirmwareFile?.name"></span>
                        </p>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ __('Technical') }}</p>
                            <div class="mt-3 space-y-2 text-sm text-slate-600">
                                <p><span class="font-semibold text-slate-900">{{ __('Manufacturer:') }}</span> <span x-text="displayForm.manufacturer || '-'"></span></p>
                                <p><span class="font-semibold text-slate-900">{{ __('Model:') }}</span> <span x-text="displayForm.model || '-'"></span></p>
                                <p><span class="font-semibold text-slate-900">{{ __('Serial:') }}</span> <span x-text="displayForm.serial || '-'"></span></p>
                            </div>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">{{ __('Financial') }}</p>
                            <div class="mt-3 space-y-2 text-sm text-slate-600">
                                <p><span class="font-semibold text-slate-900">{{ __('Purchase Date:') }}</span> <span x-text="financialForm.purchaseDate || '-'"></span></p>
                                <p><span class="font-semibold text-slate-900">{{ __('Current Value:') }}</span> <span x-text="financialForm.currentValue || '-'"></span></p>
                                <p><span class="font-semibold text-slate-900">{{ __('Replacement:') }}</span> <span x-text="financialForm.expectedReplacementDate || '-'"></span></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 px-6 py-4" data-feedback-actions>
                    <button type="button" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50" @click="closeSettingsSaveConfirm()">{{ __('Cancel') }}</button>
                    <button type="button" class="inline-flex items-center gap-2 rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-600 disabled:cursor-not-allowed disabled:opacity-60" data-feedback-action="primary" :disabled="savingDisplaySettings" @click="saveDisplayModal()">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        <span x-text="savingDisplaySettings ? @js(__('Saving...')) : @js(__('Confirm Save'))"></span>
                    </button>
                </div>
            </div>
        </div>
    </template>

    <template x-teleport="body">
        <div x-cloak x-show="displayStructureMapOpen || workstationStructureMapOpen || workgroupStructureMapOpen"
             class="structure-map-overlay fixed inset-0 flex items-center justify-center bg-slate-950/55 p-4"
             style="z-index: 2147483180;"
             :data-live-editing="pageStructureMap && (displayStructureMapOpen || workstationStructureMapOpen) ? 'true' : null"
             @keydown="handlePageMapKey($event)"
             x-transition:enter.opacity.duration.200ms
             x-transition:leave.opacity.duration.200ms
             @click.self="closeDisplayStructureMap()">
            <div x-cloak x-show="displayStructureMapOpen || workstationStructureMapOpen || workgroupStructureMapOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="translate-y-2 scale-[0.98] opacity-0"
                 x-transition:enter-end="translate-y-0 scale-100 opacity-100"
                 x-transition:leave="transition ease-in duration-180"
                 x-transition:leave-start="translate-y-0 scale-100 opacity-100"
                 x-transition:leave-end="translate-y-2 scale-[0.98] opacity-0"
                  class="structure-map-modal flex h-[92vh] w-[92vw] max-w-none flex-col overflow-hidden rounded-[1.5rem] border border-slate-200 bg-[#F4F6F9] shadow-[0_24px_80px_rgba(15,23,42,0.23)]"
                 role="dialog" aria-modal="true" :aria-label="structureMapTitle()"
                 style="z-index: 2147483181;">
                <div class="structure-map-header flex shrink-0 items-center justify-between gap-5 border-b border-blue-700/20 px-6 py-3.5">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/75">{{ __('Structure Map') }}</p>
                        <h3 class="mt-0.5 truncate text-lg font-bold tracking-tight text-white" x-text="structureMapTitle()">{{ __('Display Hierarchy Map') }}</h3>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                            <template x-if="structureMapType === 'workstation' || structureMapType === 'workgroup'">
                                <div class="structure-map-filters inline-flex items-center rounded-lg border border-white/20 bg-white/10 p-1">
                                    <button type="button" class="rounded-md px-3 py-1.5 text-xs font-semibold transition" :class="structureMapFilter === 'all' ? 'bg-white text-blue-700 shadow-sm' : 'text-white/90 hover:bg-white/15'" @click="setStructureMapFilter('all')"><span x-text="(pageStructureMap ? @js(__('All workstations')) : @js(__('All'))) + ' (' + workstationStructureMapStats().all + ')'"></span></button>
                                    <button type="button" class="rounded-md px-3 py-1.5 text-xs font-semibold transition" :class="structureMapFilter === 'attention' ? 'bg-white text-rose-700 shadow-sm' : 'text-white/90 hover:bg-white/15'" @click="setStructureMapFilter('attention')"><span x-text="structureMapAttentionLabel()"></span></button>
                                    <button type="button" class="rounded-md px-3 py-1.5 text-xs font-semibold transition" :class="structureMapFilter === 'healthy' ? 'bg-white text-emerald-700 shadow-sm' : 'text-white/90 hover:bg-white/15'" @click="setStructureMapFilter('healthy')"><span x-text="structureMapHealthyLabel()"></span></button>
                                </div>
                            </template>
                        <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-white/25 bg-white/10 text-white transition hover:bg-white/25" x-ref="structureMapDismiss" @click="closeDisplayStructureMap()" aria-label="{{ __('Close map') }}">
                            <i data-lucide="x" class="h-4 w-4"></i>
                        </button>
                    </div>
                </div>

                <div class="structure-map-canvas relative min-h-0 flex-1 overflow-hidden">
                    <div x-ref="structureGraphContainer" class="h-full w-full"></div>
                    <div x-cloak x-show="(structureMapType === 'workstation' || structureMapType === 'workgroup') && structureMapFilter !== 'all' && workstationStructureMapStats()[structureMapFilter] === 0"
                         class="pointer-events-none absolute left-[78%] top-1/2 z-10 -translate-x-1/2 -translate-y-1/2 rounded-xl border border-slate-200 bg-white/95 px-6 py-5 text-center shadow-[0_12px_35px_rgba(30,60,90,0.1)] backdrop-blur-md">
                        <i data-lucide="scan-search" class="mx-auto mb-2 h-5 w-5 text-blue-500"></i>
                        <p class="text-sm font-semibold text-slate-700" x-text="structureMapType === 'workgroup' ? @js(__('No workgroups match this filter')) : @js(__('No workstations match this filter'))"></p>
                    </div>
                    <div class="structure-map-toolbar absolute right-5 top-5 z-10 flex items-center gap-1 rounded-xl border border-slate-200 bg-white/95 p-1.5 shadow-[0_6px_22px_rgba(30,60,90,0.09)] backdrop-blur-md">
                        <button type="button" class="structure-map-tool inline-flex items-center gap-2 px-3" @click="autoLayoutStructureMap()" aria-label="{{ __('Focus selected branch') }}" title="{{ __('Focus selected branch') }}">
                            <i data-lucide="focus" class="h-4 w-4"></i><span>{{ __('Focus branch') }}</span>
                        </button>
                        <span class="mx-1 h-5 w-px bg-slate-200"></span>
                        <button type="button" class="structure-map-tool" @click="zoomStructureMapOut()" aria-label="{{ __('Zoom out') }}" title="{{ __('Zoom out') }}"><i data-lucide="minus" class="h-4 w-4"></i></button>
                        <span class="min-w-12 text-center text-[11px] font-bold tabular-nums text-slate-600" x-text="`${Math.round(structureMap.zoom * 100)}%`"></span>
                        <button type="button" class="structure-map-tool" @click="zoomStructureMapIn()" aria-label="{{ __('Zoom in') }}" title="{{ __('Zoom in') }}"><i data-lucide="plus" class="h-4 w-4"></i></button>
                        <button type="button" class="structure-map-tool ml-1 inline-flex items-center gap-2 px-3" @click="resetStructureMapView()" aria-label="{{ __('View entire map') }}" title="{{ __('View entire map') }}"><i data-lucide="maximize" class="h-4 w-4"></i><span>{{ __('View entire map') }}</span></button>
                    </div>
                    <div class="structure-map-legend absolute bottom-5 left-5 z-10 flex items-center gap-4 rounded-lg border border-slate-200 bg-white/95 px-3.5 py-2 text-[11px] font-medium text-slate-600 shadow-sm backdrop-blur-md">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-[3px] border border-blue-500 bg-blue-100"></span>{{ __('Current') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-sky-400"></span>{{ __('Expanded path') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>{{ __('Healthy') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-rose-400"></span>{{ __('Issue') }}</span>
                    </div>
                    <p class="structure-map-hint absolute bottom-6 right-6 z-10 text-[11px] font-medium text-slate-500">{{ __('Drag the canvas to see more nodes · Scroll to zoom · Click a node to explore') }}</p>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
    function hierarchyModal() {
        return {
            isOpen: false,
            closeTimer: null,
            displayConnectionTimer: null,
            displayConnectionReceivedAt: 0,
            viewStack: [],
            facilityLoading: false,
            facilityError: '',
            facilityDetail: null,
            facilityEditing: false,
            savingFacility: false,
            facilityForm: {
                name: '',
                description: '',
                location: '',
                timezone: '',
            },
            displayLoading: false,
            historyLoading: false,
            displayError: '',
            ...window.qbxLuminanceAlertState(),
            displayDetail: null,
            quickCalibratingDisplay: false,
            workgroupLoading: false,
            workgroupError: '',
            workgroupDetail: null,
            activeWorkgroupTab: 'overview',
            workgroupSettingsEditing: false,
            workgroupSettingsSnapshot: '',
            savingWorkgroupSettings: false,
            workgroupWorkstationsMeta: {
                page: 1,
                limit: 24,
                total: 0,
                hasMore: false,
            },
            workgroupWorkstationsLoadingMore: false,
            workgroupListSearch: '',
            workgroupListStatus: 'all',
            workgroupListLoading: false,
            workgroupListRequestId: 0,
            workgroupOptionSearch: {
                facilities: '',
            },
            workgroupSettingsForm: {
                name: '',
                address: '',
                phone: '',
                facility_id: '',
            },
            workstationLoading: false,
            workstationError: '',
            workstationDetail: null,
            workstationDisplaySearch: '',
            workstationDisplayStatus: 'all',
            activeWorkstationTab: 'overview',
            activeWorkstationSettingsTab: 'application',
            workstationSettingsLoading: false,
            workstationSettingsError: '',
            workstationSettingsReady: false,
            workstationSettingsEditing: false,
            savingWorkstationSettings: false,
            showWorkstationHierarchyEdit: false,
            workstationMoveLoading: false,
            workstationMoveConfirmOpen: false,
            workstationSettingsTabs: [
                { key: 'application', label: @js(__('Application')) },
                { key: 'location', label: @js(__('Location')) },
            ],
            workstationQaClassificationOptions: [],
            workstationLocationFields: [
                { key: 'Facility', label: @js(__('Facility Label')) },
                { key: 'Department', label: @js(__('Department')) },
                { key: 'Room', label: @js(__('Room')) },
                { key: 'ResponsiblePersonName', label: @js(__('Responsible Person')) },
                { key: 'ResponsiblePersonCity', label: @js(__('Address')) },
                { key: 'ResponsiblePersonAddress', label: @js(__('City')) },
                { key: 'ResponsiblePersonEmail', label: @js(__('Email')) },
                { key: 'ResponsiblePersonPhoneNumber', label: @js(__('Phone Number')) },
            ],
            workstationSettingsOptions: {},
            workstationOptionSearch: {},
            workstationMoveOptions: {
                facilities: [],
                workgroups: [],
            },
            workstationMoveSearch: {
                facilities: '',
                workgroups: '',
            },
            workstationMoveForm: {
                facilityId: '',
                workgroupId: '',
            },
            moveOptionSearch: {
                facilities: '',
                workgroups: '',
                workstations: '',
            },
            activeInlineSelect: null,
            workstationSettingsForm: {
                application: {},
                calibration: {},
                qa: {},
                location: {},
            },
            historyReportRequest: 0,
            historyReportOpen: false,
            historyReportLoading: false,
            historyReportError: '',
            historyReportDetail: null,
            historyReportTitle: @js(__('History Report')),
            activeDisplayTab: 'overview',
            displayPeriod: 'all',
            isEditingDisplaySettings: false,
            savingDisplaySettings: false,
            settingsConfirmOpen: false,
            pageStructureMap: null,
            displayStructureMapOpen: false,
            workgroupStructureMapOpen: false,
            workstationStructureMapOpen: false,
            structureGraphInstance: null,
            structureMapRenderGeneration: 0,
            structureMapMountPromise: null,
            structureMapCloseTimer: null,
            structureMap: { zoom: 1 },
            structureMapFilter: 'all',
            structureMapExpandedWorkstationId: null,
            structureMapExpandedWorkgroupId: null,
            showDisplayMovePanel: false,
            moveLoading: false,
            selectedPerformanceTrendBucket: null,
            displayHistoryView: 'recent',
            displayRecentPage: 1,
            displayDetailRequest: 0,
            moveOptions: {
                facilities: [],
                workgroups: [],
                workstations: [],
            },
            moveForm: {
                facilityId: '',
                workgroupId: '',
                workstationId: '',
            },
            displaySettingsSnapshot: '',
            displayFirmwareFile: null,
            displayForm: {
                exclude: false,
                graphicboardOnly: false,
                hardwareCommunicationMode: '',
                internalSensor: false,
                currentLut: '',
                backlightStabilization: '',
                installationDate: '',
                manufacturer: '',
                model: '',
                serial: '',
                inventoryNumber: '',
                typeOfDisplay: '',
                displayTechnology: '',
                screenSize: '',
                resolutionHorizontal: '',
                resolutionVertical: '',
            },
            financialForm: {
                purchaseDate: '',
                initialValue: '',
                expectedValue: '',
                annualStraightLine: '',
                monthlyStraightLine: '',
                currentValue: '',
                expectedReplacementDate: '',
            },
            
            get displaySettingsOnly() {
                return this.current.type === 'display' && window.PerfectlumModalNavigation?.isSettings?.(this.current) === true;
            },

            get current() {
                return this.viewStack.length ? this.viewStack[this.viewStack.length - 1] : { type: null, id: null };
            },
            
            open(detail) {
                clearTimeout(this.closeTimer);
                this.closeTimer = null;
                this.viewStack = [{ ...detail }];
                this.isOpen = true;
                this.syncCurrentView();
            },
            
            pushView(type, id) {
                if ((type === 'display' || (type === 'workstation' && !location.pathname.startsWith('/m/')))
                    && document.body.classList.contains('theme-lum')) {
                    window.dispatchEvent(new CustomEvent('open-hierarchy', {detail:{type, id}}));
                    return;
                }
                this.viewStack.push({ type, id });
                this.syncCurrentView();
            },
            
            popView() {
                if (this.viewStack.length > 1) {
                    this.viewStack.pop();
                    this.syncCurrentView();
                } else {
                    this.close();
                }
            },

            syncCurrentView() {
                if (this.current.type === 'facility' && this.current.id) {
                    this.facilityEditing = false;
                    this.loadFacilityDetail(this.current.id);
                } else if (this.current.type === 'display' && this.current.id) {
                    if(Number(this.displayDetail?.id)!==Number(this.current.id)) {
                        this.selectedPerformanceTrendBucket=null;
                        this.displayRecentPage=1;
                        this.displayHistoryView=this.current.view==='metrics' ? 'metrics' : 'recent';
                    }
                    this.activeDisplayTab = ['overview','history','settings'].includes(this.current.tab) ? this.current.tab : 'overview';
                    this.isEditingDisplaySettings = false;
                    this.displayStructureMapOpen = false;
                    this.workgroupStructureMapOpen = false;
                    this.workstationStructureMapOpen = false;
                    this.loadDisplayDetail(this.current.id);
                } else if (this.current.type === 'workgroup' && this.current.id) {
                    this.activeWorkgroupTab = 'overview';
                    this.workgroupSettingsEditing = false;
                    this.workgroupWorkstationsMeta = { page: 1, limit: 24, total: 0, hasMore: false };
                    this.workgroupWorkstationsLoadingMore = false;
                    this.workgroupListSearch = '';
                    this.workgroupListStatus = 'all';
                    this.workgroupListLoading = false;
                    this.workgroupListRequestId++;
                    this.displayStructureMapOpen = false;
                    this.workgroupStructureMapOpen = false;
                    this.workstationStructureMapOpen = false;
                    this.loadWorkgroupDetail(this.current.id);
                } else if (this.current.type === 'workstation' && this.current.id) {
                    this.activeWorkstationTab = 'overview';
                    this.workstationDisplaySearch = '';
                    this.workstationDisplayStatus = 'all';
                    this.activeWorkstationSettingsTab = this.current.settingsTab || 'application';
                    this.workstationSettingsEditing = false;
                    this.showWorkstationHierarchyEdit = false;
                    this.workstationMoveConfirmOpen = false;
                    this.displayStructureMapOpen = false;
                    this.workgroupStructureMapOpen = false;
                    this.workstationStructureMapOpen = false;
                    this.loadWorkstationDetail(this.current.id);
                } else {
                    this.facilityLoading = false;
                    this.facilityError = '';
                    this.displayLoading = false;
                    this.displayError = '';
                    this.workgroupLoading = false;
                    this.workgroupError = '';
                    this.workstationLoading = false;
                    this.workstationError = '';
                    this.showWorkstationHierarchyEdit = false;
                    this.workstationMoveConfirmOpen = false;
                    this.displayStructureMapOpen = false;
                    this.workgroupStructureMapOpen = false;
                    this.workstationStructureMapOpen = false;
                }

            },

            editEntityProfile(type, id) {
                const detail = type === 'facility' ? this.facilityDetail : this.workgroupDetail;
                if (!detail?.permissions?.edit) return;
                window.PerfectlumEntityEditor?.open(type, Number(id));
            },

            refreshEntityProfile(detail) {
                if (!this.isOpen || !detail || Number(detail.id) !== Number(this.current.id)) return;
                if (detail.type === 'facility' && this.current.type === 'facility') this.loadFacilityDetail(this.current.id);
                if (detail.type === 'workgroup' && this.current.type === 'workgroup') this.loadWorkgroupDetail(this.current.id);
                if (detail.type === 'workstation' && this.current.type === 'workstation') this.loadWorkstationDetail(this.current.id);
            },

            async refreshLiveDetail() {
                if (!this.isOpen || this.displayLoading || this.historyLoading || this.workstationLoading || this.workgroupLoading || this.facilityLoading) return false;
                const kind=this.current.type,id=Number(this.current.id);
                if (this.facilityEditing || this.workgroupSettingsEditing || this.isEditingDisplaySettings || this.activeDisplayTab==='settings' && kind==='display') return false;
                if (kind==='display') return this.loadDisplayDetail(id,{preserveView:true,syncForms:false,silent:true});
                if (kind==='workgroup') return this.loadWorkgroupDetail(id,{merge:true,silent:true,wsPage:this.workgroupWorkstationsMeta.page,wsLimit:this.workgroupWorkstationsMeta.limit});
                if (!['facility','workstation'].includes(kind)) return false;
                const response=await Perfectlum.request(`/api/${kind}-modal/${id}`);
                if(!this.isOpen || this.current.type!==kind || Number(this.current.id)!==id)return false;
                this[kind+'Detail']=response;
            },

            async loadFacilityDetail(id) {
                this.facilityLoading = true;
                this.facilityError = '';

                try {
                    const response = await Perfectlum.request(`/api/facility-modal/${id}`);
                    this.facilityDetail = response;
                    this.facilityForm = {
                        name: response.name || '',
                        description: response.description || '',
                        location: response.location || '',
                        timezone: response.timezone || '',
                    };
                } catch (error) {
                    this.facilityDetail = null;
                    this.facilityError = error.message || 'Facility detail could not be loaded.';
                } finally {
                    this.facilityLoading = false;
                    this.$nextTick(() => lucide.createIcons());
                }
            },

            beginFacilityEdit() {
                if (!this.facilityDetail?.permissions?.edit) {
                    return;
                }
                this.facilityEditing = true;
                this.$nextTick(() => lucide.createIcons());
            },

            async cancelFacilityEdit() {
                this.facilityEditing = false;
                if (this.current.id) {
                    await this.loadFacilityDetail(this.current.id);
                }
                this.$nextTick(() => lucide.createIcons());
            },

            confirmSaveFacility() {
                if (this.savingFacility) {
                    return;
                }

                this.saveFacility();
            },

            async saveFacility() {
                if (!this.current.id) {
                    return;
                }

                this.savingFacility = true;
                try {
                    const formData = new FormData();
                    formData.append('_token', this.csrfToken());
                    formData.append('name', this.facilityForm.name || '');
                    formData.append('description', this.facilityForm.description || '');
                    formData.append('location', this.facilityForm.location || '');
                    formData.append('timezone', this.facilityForm.timezone || '');
                    if(this.facilityDetail?.assetCurrency)formData.append('asset_currency', this.facilityDetail.assetCurrency);

                    await Perfectlum.postForm(`/api/facility-modal/${this.current.id}/save`, formData);
                    notify('success', 'Facility updated successfully.');
                    this.facilityEditing = false;
                    await this.loadFacilityDetail(this.current.id);
                } catch (error) {
                    notify('failed', error.message || 'Failed to update facility.');
                } finally {
                    this.savingFacility = false;
                    this.$nextTick(() => lucide.createIcons());
                }
            },

            async loadWorkgroupDetail(id, options = {}) {
                const includeStructure = options.includeStructure === true;
                const merge = options.merge === true;
                const silent = options.silent === true;
                const appendWorkstations = options.appendWorkstations === true;
                const wsPage = Number(options.wsPage || 1) || 1;
                const wsLimit = Number(options.wsLimit || this.workgroupWorkstationsMeta.limit || 24) || 24;
                const wsSearch = String(options.wsSearch ?? this.workgroupListSearch).trim();
                const wsStatus = options.wsStatus ?? this.workgroupListStatus;

                if (!silent) {
                    this.workgroupLoading = true;
                    this.workgroupError = '';
                }

                try {
                    const params = new URLSearchParams();
                    params.set('ws_page', String(wsPage));
                    params.set('ws_limit', String(wsLimit));
                    if (wsSearch) params.set('ws_search', wsSearch);
                    if (['issues', 'healthy'].includes(wsStatus)) params.set('ws_status', wsStatus);
                    if (includeStructure) {
                        params.set('include_structure', '1');
                    }

                    const response = await Perfectlum.request(`/api/workgroup-modal/${id}?${params.toString()}`);
                    if (options.requestId != null && options.requestId !== this.workgroupListRequestId) return;
                    const nextDetail = (merge && this.workgroupDetail)
                        ? {
                            ...this.workgroupDetail,
                            ...response,
                            structure: response.structure || this.workgroupDetail.structure,
                        }
                        : response;

                    if (appendWorkstations && this.workgroupDetail) {
                        const existing = Array.isArray(this.workgroupDetail.workstations) ? this.workgroupDetail.workstations : [];
                        const incoming = Array.isArray(response.workstations) ? response.workstations : [];
                        const seen = new Set(existing.map((item) => String(item.id)));
                        nextDetail.workstations = [...existing];
                        incoming.forEach((item) => {
                            const key = String(item.id);
                            if (!seen.has(key)) {
                                seen.add(key);
                                nextDetail.workstations.push(item);
                            }
                        });
                    }

                    this.workgroupDetail = nextDetail;
                    this.workgroupWorkstationsMeta = response.workstationsMeta || this.workgroupWorkstationsMeta;
                    if (!options.listOnly) {
                        this.workgroupSettingsForm = {
                            name: this.workgroupDetail.settings?.name || '',
                            address: this.workgroupDetail.settings?.address || '',
                            phone: this.workgroupDetail.settings?.phone || '',
                            facility_id: this.workgroupDetail.settings?.facility_id || '',
                        };
                        this.workgroupSettingsSnapshot = JSON.stringify(this.workgroupSettingsForm);
                    }
                } catch (error) {
                    if (options.requestId != null && options.requestId !== this.workgroupListRequestId) return;
                    if (!merge) {
                        this.workgroupDetail = null;
                    }
                    if (!silent) {
                        this.workgroupError = error.message || 'Workgroup detail could not be loaded.';
                    } else {
                        notify('failed', error.message || 'Workgroup structure could not be loaded.');
                    }
                } finally {
                    if (!silent) {
                        this.workgroupLoading = false;
                    }
                    if (!appendWorkstations) {
                        this.$nextTick(() => lucide.createIcons());
                    }
                }
            },

            async ensureWorkgroupStructureLoaded() {
                const structureWorkgroups = this.workgroupDetail?.structure?.workgroups;
                if (Array.isArray(structureWorkgroups) && structureWorkgroups.length > 0) {
                    return true;
                }

                if (!this.current?.id) {
                    return false;
                }

                await this.loadWorkgroupDetail(this.current.id, {
                    includeStructure: true,
                    merge: true,
                    silent: true,
                    appendWorkstations: true,
                    wsPage: Number(this.workgroupWorkstationsMeta.page || 1),
                    wsLimit: Number(this.workgroupWorkstationsMeta.limit || 24),
                });

                return Array.isArray(this.workgroupDetail?.structure?.workgroups) && this.workgroupDetail.structure.workgroups.length > 0;
            },

            async loadMoreWorkgroupWorkstations() {
                if (this.workgroupWorkstationsLoadingMore || !this.workgroupWorkstationsMeta?.hasMore || !this.current?.id) {
                    return;
                }

                this.workgroupWorkstationsLoadingMore = true;
                try {
                    await this.loadWorkgroupDetail(this.current.id, {
                        silent: true,
                        merge: true,
                        listOnly: true,
                        appendWorkstations: true,
                        requestId: this.workgroupListRequestId,
                        wsPage: Number(this.workgroupWorkstationsMeta.page || 1) + 1,
                        wsLimit: Number(this.workgroupWorkstationsMeta.limit || 24),
                    });
                } finally {
                    this.workgroupWorkstationsLoadingMore = false;
                }
            },

            async refreshWorkgroupWorkstations() {
                if (!this.current?.id || this.current.type !== 'workgroup' || !this.workgroupDetail) return;
                const requestId = ++this.workgroupListRequestId;
                this.workgroupListLoading = true;
                try {
                    await this.loadWorkgroupDetail(this.current.id, {
                        silent: true,
                        merge: true,
                        listOnly: true,
                        requestId,
                        wsPage: 1,
                    });
                } finally {
                    if (requestId === this.workgroupListRequestId) this.workgroupListLoading = false;
                }
            },

            beginWorkgroupSettingsEdit() {
                if (!this.workgroupDetail?.permissions?.edit) {
                    return;
                }
                this.workgroupSettingsEditing = true;
                this.$nextTick(() => lucide.createIcons());
            },

            hasUnsavedWorkgroupSettings() {
                return this.workgroupSettingsSnapshot !== JSON.stringify(this.workgroupSettingsForm);
            },

            cancelWorkgroupSettingsEdit() {
                this.workgroupSettingsEditing = false;
                this.workgroupSettingsForm = JSON.parse(this.workgroupSettingsSnapshot || '{}');
                this.$nextTick(() => lucide.createIcons());
            },

            filteredWorkgroupFacilityOptions() {
                const options = this.sortedNamedOptions(this.workgroupDetail?.settings?.facilities || []);
                const term = (this.workgroupOptionSearch.facilities || '').trim().toLowerCase();
                if (!term) {
                    return options;
                }

                return options.filter((item) => String(item.name || '').toLowerCase().includes(term));
            },

            workgroupFacilityOptionHint() {
                const total = (this.workgroupDetail?.settings?.facilities || []).length;
                const filtered = this.filteredWorkgroupFacilityOptions().length;
                if (filtered === 0) {
                    return @js(__('No options found'));
                }

                return filtered === total ? `${total} options` : `${filtered} of ${total} options`;
            },

            selectedWorkgroupFacilityName() {
                return this.findMoveOptionName(this.workgroupDetail?.settings?.facilities || [], this.workgroupSettingsForm.facility_id);
            },

            async loadWorkstationDetail(id) {
                this.workstationLoading = true;
                this.workstationError = '';
                this.workstationSettingsReady = false;
                this.workstationSettingsError = '';

                try {
                    this.workstationDetail = await Perfectlum.request(`/api/workstation-modal/${id}`);
                    if(this.current.tab==='move' && this.workstationDetail.permissions?.changeWorkgroup) {
                        this.viewStack[this.viewStack.length-1].tab='overview';
                        this.$nextTick(()=>this.openWorkstationHierarchyEdit());
                    }
                    if(this.current.tab==='edit' && this.workstationDetail.permissions?.edit) {
                        this.viewStack[this.viewStack.length-1].tab='overview';
                        this.$nextTick(()=>this.openWorkstationEditor());
                    }
                } catch (error) {
                    this.workstationDetail = null;
                    this.workstationError = error.message || 'Workstation detail could not be loaded.';
                } finally {
                    this.workstationLoading = false;
                    setTimeout(() => lucide.createIcons(), 50);
                }
            },

            openWorkstationEditor() {
                if (this.current.type !== 'workstation' || !this.workstationDetail?.permissions?.edit) return;
                const id = Number(this.current.id);
                this.close();
                this.$nextTick(() => window.PerfectlumWorkstationEditor?.open(id));
            },

            workstationClientIsPerfectLum() {
                return /^PerfectLum/i.test(this.workstationDetail?.clientInfo?.application || this.workstationDetail?.clientVersion || '');
            },

            workstationClientVersion() {
                return this.workstationDetail?.clientInfo?.version || String(this.workstationDetail?.clientVersion || '-').replace(/^[^(]*\((.*)\)$/, '$1');
            },

            workstationContactLabel(key) {
                return String(this.workstationDetail?.clientInfo?.[key] || '-').replace(/(\d{2}:\d{2}):\d{2}$/, '$1');
            },

            filteredWorkstationDisplays() {
                const term = this.workstationDisplaySearch.trim().toLowerCase();
                return (this.workstationDetail?.displays || []).filter(display => {
                    if (this.workstationDisplayStatus === 'issues' && display.statusTone !== 'danger') return false;
                    if (this.workstationDisplayStatus === 'healthy' && display.statusTone === 'danger') return false;
                    return !term || [display.label, display.name, display.serial].some(value => String(value || '').toLowerCase().includes(term));
                });
            },

            workstationOverviewStats() {
                const displays = this.workstationDetail?.displays || [];
                return {
                    totalDisplays: displays.length,
                    healthyDisplays: displays.filter((display) => display.statusTone !== 'danger').length,
                    attentionDisplays: displays.filter((display) => display.statusTone === 'danger').length,
                    pastIssueDisplays: displays.filter((display) => display.statusTone === 'warning').length,
                };
            },

            workstationStructureMapStats() {
                const items = this.structureMapType === 'workgroup'
                    ? (this.structureMapData?.workgroups || [])
                    : (this.structureMapData?.workstations || []);
                return {
                    all: items.length,
                    attention: items.filter((item) => Number(item.currentIssueCount || item.attentionCount || 0) > 0).length,
                    healthy: items.filter((item) => Number(item.currentIssueCount || item.attentionCount || 0) === 0).length,
                };
            },

            openWorkstationSettingsTab() {
                this.openWorkstationEditor();
            },

            setWorkstationSettingsSubtab(tab) {
                this.activeWorkstationSettingsTab = tab;
                this.ensureWorkstationSettingsLoaded();
            },

            async ensureWorkstationSettingsLoaded(force = false) {
                if (!this.current.id) {
                    return;
                }

                if (this.workstationSettingsReady && !force) {
                    return;
                }

                await this.loadWorkstationSettings(this.current.id);
            },

            parseSettingsOptions(raw) {
                if (!raw) {
                    return [];
                }

                let parsed = raw;
                if (typeof raw === 'string') {
                    try {
                        parsed = JSON.parse(raw);
                    } catch (error) {
                        return [];
                    }
                }

                if (Array.isArray(parsed)) {
                    return parsed.map((item) => {
                        if (typeof item === 'object') {
                            return { value: String(item.key ?? item.value ?? ''), label: item.value ?? item.label ?? item.key ?? '' };
                        }
                        return { value: String(item), label: item };
                    });
                }

                const options = Object.entries(parsed).map(([value, label]) => ({
                    value: String(value),
                    label: label === '' ? (value === '' ? 'Select' : value) : label,
                }));

                return options.sort((left, right) => {
                    const leftBlank = left.value === '' ? 1 : 0;
                    const rightBlank = right.value === '' ? 1 : 0;
                    if (leftBlank !== rightBlank) {
                        return rightBlank - leftBlank;
                    }

                    return left.label.localeCompare(right.label, undefined, { sensitivity: 'base' });
                });
            },

            workstationOptionList(field) {
                return this.parseSettingsOptions(this.workstationSettingsOptions[field]);
            },

            filteredWorkstationOptionList(field, options = null) {
                const list = options || this.workstationOptionList(field);
                const term = (this.workstationOptionSearch[field] || '').trim().toLowerCase();
                if (!term) {
                    return list;
                }

                return list.filter((option) => {
                    return String(option.label).toLowerCase().includes(term) || String(option.value).toLowerCase().includes(term);
                });
            },

            workstationOptionLabel(field, value) {
                const options = this.workstationOptionList(field);
                const match = options.find((option) => String(option.value) === String(value ?? ''));
                return match?.label || (value === '' || value == null ? '-' : String(value));
            },

            dropdownDisplayLabel(field, value, options = null, placeholder = 'Select') {
                const list = options || this.workstationOptionList(field);
                const match = list.find((option) => String(option.value) === String(value ?? ''));
                return match?.label || (value === '' || value == null ? placeholder : String(value));
            },

            workstationOptionHint(field, options = null) {
                const total = (options || this.workstationOptionList(field)).length;
                const filtered = this.filteredWorkstationOptionList(field, options).length;
                if (filtered === 0) {
                    return @js(__('No options found'));
                }

                return filtered === total ? `${total} options` : `${filtered} of ${total} options`;
            },

            toggleInlineSelect(key) {
                this.activeInlineSelect = this.activeInlineSelect === key ? null : key;
                if (this.activeInlineSelect === key) {
                    this.$nextTick(() => {
                        this.$refs[`search-${key}`]?.focus();
                    });
                }
            },

            closeInlineSelect() {
                this.activeInlineSelect = null;
            },

            isInlineSelectOpen(key) {
                return this.activeInlineSelect === key;
            },

            sortedNamedOptions(options = []) {
                return [...options].sort((left, right) => String(left.name || '').localeCompare(String(right.name || ''), undefined, { sensitivity: 'base' }));
            },

            filteredWorkstationMoveOptions(type) {
                const options = this.sortedNamedOptions(this.workstationMoveOptions[type] || []);
                const term = (this.workstationMoveSearch[type] || '').trim().toLowerCase();
                if (!term) {
                    return options;
                }

                return options.filter((item) => String(item.name || '').toLowerCase().includes(term));
            },

            selectedWorkstationFacilityName() {
                return this.findMoveOptionName(this.workstationMoveOptions.facilities, this.workstationMoveForm.facilityId);
            },

            selectedWorkstationWorkgroupName() {
                return this.findMoveOptionName(this.workstationMoveOptions.workgroups, this.workstationMoveForm.workgroupId);
            },

            filteredMoveOptions(type) {
                const options = this.sortedNamedOptions(this.moveOptions[type] || []);
                const term = (this.moveOptionSearch[type] || '').trim().toLowerCase();
                if (!term) {
                    return options;
                }

                return options.filter((item) => String(item.name || '').toLowerCase().includes(term));
            },

            moveOptionHint(type) {
                const total = (this.moveOptions[type] || []).length;
                const filtered = this.filteredMoveOptions(type).length;
                if (filtered === 0) {
                    return @js(__('No options found'));
                }

                return filtered === total ? `${total} options` : `${filtered} of ${total} options`;
            },

            workstationBooleanLabel(value, trueLabel = 'Enabled', falseLabel = 'Disabled') {
                return value === true || value === 1 || value === '1' || value === 'true' ? trueLabel : falseLabel;
            },

            async loadWorkstationSettings(id) {
                this.workstationSettingsLoading = true;
                this.workstationSettingsError = '';

                try {
                    const response = await Perfectlum.request(`/app-settings/ws-${id}`);
                    const data = response?.data || {};
                    this.workstationSettingsOptions = response?.options || {};

                    const whiteLevelOptions = this.workstationOptionList('WhiteLevel_u_extcombo');
                    const whiteLevelValue = data.WhiteLevel_u_extcombo ?? data.WhiteLevel ?? '';
                    const blackLevelValue = data.BlackLevel_u_extcombo ?? data.BlackLevel ?? '';
                    const matchingBlackLevel = this.workstationOptionList('BlackLevel_u_extcombo').find(option => String(option.value) === String(blackLevelValue));
                    const matchingWhiteLevel = whiteLevelOptions.find((option) => String(option.value) === String(whiteLevelValue));

                    this.workstationSettingsForm = {
                        application: {
                            name: this.workstationDetail?.name || '',
                            workgroup_id: String(data.workgroup_id ?? this.workstationDetail?.workgroup?.id ?? ''),
                            Language: data.Language ?? '',
                            DataBaseSynchronizationInterval: data.DataBaseSynchronizationInterval ?? '',
                            RemindMinutes: data.RemindMinutes ?? '',
                            backupPeriod: data.backupPeriod ?? '',
                            UseScheduler: data.UseScheduler === 'true' || data.UseScheduler === '1' || data.UseScheduler === true,
                            UpdateSoftwareAutomaticaly: data.UpdateSoftwareAutomaticaly === 'true' || data.UpdateSoftwareAutomaticaly === '1' || data.UpdateSoftwareAutomaticaly === true,
                            units: data.units ?? '',
                            LumUnits: data.LumUnits ?? '',
                            AmbientLight: data.AmbientLight ?? '',
                            AmbientStable: data.AmbientStable ?? '',
                            PutDisplaysToEnergySaveMode: data.PutDisplaysToEnergySaveMode === 'true' || data.PutDisplaysToEnergySaveMode === '1' || data.PutDisplaysToEnergySaveMode === true,
                            StartEnergySaveMode: data.StartEnergySaveMode ?? '',
                            EndEnergySaveMode: data.EndEnergySaveMode ?? '',
                        },
                        calibration: {
                            CalibrationPresents: data.CalibrationPresents ?? '',
                            CalibrationType: data.CalibrationType ?? '',
                            ColorTemperatureAdjustment: data.ColorTemperatureAdjustment ?? '',
                            ColorTemperatureAdjustment_ext: data.ColorTemperatureAdjustment_ext ?? '',
                            WhiteLevel_u_extcombo: matchingWhiteLevel ? String(whiteLevelValue) : (whiteLevelValue ? 'custom' : ''),
                            WhiteLevel_u_input: matchingWhiteLevel ? '' : whiteLevelValue,
                            WhiteLevel: whiteLevelValue,
                            SetWhiteLevel: data.SetWhiteLevel ?? '',
                            BlackLevel: data.BlackLevel ?? '',
                            BlackLevel_u_extcombo: matchingBlackLevel ? String(blackLevelValue) : (blackLevelValue ? 'custom' : ''),
                            BlackLevel_u_input: matchingBlackLevel ? '' : blackLevelValue,
                            SetBlackLevel: data.SetBlackLevel ?? '',
                            Gamma: data.Gamma ?? '',
                            gamut_name: data.gamut_name ?? '',
                            CreateICCICMProfile: data.CreateICCICMProfile === 'true' || data.CreateICCICMProfile === '1' || data.CreateICCICMProfile === true,
                        },
                        qa: {
                            UsedRegulation: data.UsedRegulation ?? '',
                            UsedClassification: data.UsedClassification ?? '',
                            UsedClassificationForLastScheduling: data.UsedClassificationForLastScheduling ?? '',
                            UsedRegulationForLastScheduling: data.UsedRegulationForLastScheduling ?? '',
                            bodyRegion: data.bodyRegion ?? '',
                            AutoDailyTests: data.AutoDailyTests === 'true' || data.AutoDailyTests === '1' || data.AutoDailyTests === true,
                        },
                        location: {
                            Facility: data.Facility ?? '',
                            Department: data.Department ?? '',
                            Room: data.Room ?? '',
                            ResponsiblePersonName: data.ResponsiblePersonName ?? '',
                            ResponsiblePersonCity: data.ResponsiblePersonCity ?? '',
                            ResponsiblePersonAddress: data.ResponsiblePersonAddress ?? '',
                            ResponsiblePersonEmail: data.ResponsiblePersonEmail ?? '',
                            ResponsiblePersonPhoneNumber: data.ResponsiblePersonPhoneNumber ?? '',
                        },
                    };

                    await this.refreshWorkstationClassificationOptions(false);
                    this.workstationSettingsReady = true;
                } catch (error) {
                    this.workstationSettingsError = error.message || 'Workstation settings could not be loaded.';
                    this.workstationSettingsReady = false;
                } finally {
                    this.workstationSettingsLoading = false;
                    this.$nextTick(() => lucide.createIcons());
                }
            },

            async refreshWorkstationClassificationOptions(resetSelection = true) {
                const regulation = this.workstationSettingsForm?.qa?.UsedRegulation;
                if (!this.current.id || !regulation) {
                    this.workstationQaClassificationOptions = [];
                    return;
                }

                try {
                    const response = await Perfectlum.request(`/app-settings/get/categories?id=${encodeURIComponent(`ws-${this.current.id}`)}&regulation=${encodeURIComponent(regulation)}`);
                    this.workstationQaClassificationOptions = this.parseSettingsOptions(response);
                    if (resetSelection && this.workstationQaClassificationOptions.length) {
                        this.workstationSettingsForm.qa.UsedClassification = this.workstationQaClassificationOptions[0].value;
                    }
                } catch (error) {
                    this.workstationQaClassificationOptions = [];
                }
            },

            beginWorkstationSettingsEdit() {
                if (!this.workstationDetail?.permissions?.edit) {
                    return;
                }
                this.workstationSettingsEditing = true;
                this.$nextTick(() => lucide.createIcons());
            },

            async cancelWorkstationSettingsEdit() {
                this.workstationSettingsEditing = false;
                await this.ensureWorkstationSettingsLoaded(true);
                this.$nextTick(() => lucide.createIcons());
            },

            async openWorkstationHierarchyEdit() {
                if (!this.current.id || !this.workstationDetail?.permissions?.changeWorkgroup) {
                    return;
                }

                this.showWorkstationHierarchyEdit = true;
                this.workstationMoveLoading = true;

                try {
                    const response = await Perfectlum.request(`/api/workstation-modal/${this.current.id}/move-options`);
                    this.workstationMoveOptions.facilities = this.sortedNamedOptions(response.facilities || []);
                    const currentWorkgroup = String(response.current?.workgroupId ?? '');
                    this.workstationMoveOptions.workgroups = this.sortedNamedOptions(
                        (response.workgroups || []).filter(workgroup => String(workgroup.id) !== currentWorkgroup)
                    );
                    this.workstationMoveForm.facilityId = response.current?.facilityId ? String(response.current.facilityId) : '';
                    this.workstationMoveForm.workgroupId = '';
                } catch (error) {
                    notify('failed', error.message || 'Failed to load workstation hierarchy options.');
                    this.showWorkstationHierarchyEdit = false;
                } finally {
                    this.workstationMoveLoading = false;
                    this.$nextTick(() => lucide.createIcons());
                }
            },

            closeWorkstationHierarchyEdit() {
                this.showWorkstationHierarchyEdit = false;
                this.workstationMoveConfirmOpen = false;
                this.workstationMoveLoading = false;
                this.workstationMoveOptions = { facilities: [], workgroups: [] };
                this.workstationMoveSearch = { facilities: '', workgroups: '' };
                this.workstationMoveForm = { facilityId: '', workgroupId: '' };
                this.closeInlineSelect();
                this.$nextTick(() => this.$refs.workstationMoveTrigger?.focus());
            },

            async changeWorkstationMoveFacility() {
                this.workstationMoveForm.workgroupId = '';
                this.workstationMoveSearch.workgroups = '';
                this.workstationMoveOptions.workgroups = [];

                if (!this.workstationMoveForm.facilityId) {
                    return;
                }

                this.workstationMoveLoading = true;
                try {
                    const response = await Perfectlum.request(`/api/workstation-modal/workgroups/${this.workstationMoveForm.facilityId}`);
                    this.workstationMoveOptions.workgroups = this.sortedNamedOptions(response || []);
                } catch (error) {
                    notify('failed', error.message || 'Failed to load workgroups.');
                } finally {
                    this.workstationMoveLoading = false;
                    this.$nextTick(() => lucide.createIcons());
                }
            },

            confirmWorkstationMove() {
                if (!this.workstationMoveForm.workgroupId || this.workstationMoveLoading) {
                    return;
                }

                this.workstationMoveConfirmOpen = true;
                this.$nextTick(() => this.$refs.workstationMoveConfirmCancel?.focus());
            },

            closeWorkstationMoveConfirm() {
                if (this.workstationMoveLoading) return;
                this.workstationMoveConfirmOpen = false;
                this.$nextTick(() => this.$refs.workstationMoveReview?.focus());
            },

            async saveWorkstationHierarchyMove() {
                if (!this.current.id || !this.workstationMoveForm.workgroupId) {
                    return;
                }

                this.workstationMoveLoading = true;
                try {
                    const formData = new FormData();
                    formData.append('_token', this.csrfToken());
                    formData.append('workgroup_id', this.workstationMoveForm.workgroupId);

                    await Perfectlum.postForm(`/api/workstation-modal/${this.current.id}/move`, formData);
                    notify('success', 'Workstation hierarchy updated.');
                    this.workstationMoveConfirmOpen = false;
                    this.showWorkstationHierarchyEdit = false;
                    await Promise.all([
                        this.loadWorkstationDetail(this.current.id),
                        this.loadWorkstationSettings(this.current.id),
                    ]);
                } catch (error) {
                    notify('failed', error.message || 'Failed to move workstation.');
                } finally {
                    this.workstationMoveLoading = false;
                    this.$nextTick(() => lucide.createIcons());
                }
            },

            workstationReadonlyItems(tab) {
                const application = this.workstationSettingsForm.application || {};
                const calibration = this.workstationSettingsForm.calibration || {};
                const qa = this.workstationSettingsForm.qa || {};
                const location = this.workstationSettingsForm.location || {};
                const whiteLevelValue = calibration.WhiteLevel_u_extcombo === 'custom' ? calibration.WhiteLevel_u_input : calibration.WhiteLevel_u_extcombo;

                const map = {
                    application: [
                        { label: 'Workstation Name', value: application.name || this.workstationDetail?.name || '-' },
                        { label: 'Workgroup', value: this.workstationOptionLabel('workgroup_id', application.workgroup_id) },
                        { label: 'Language', value: this.workstationOptionLabel('Language', application.Language) },
                        { label: 'Database Sync Interval', value: this.workstationOptionLabel('DataBaseSynchronizationInterval', application.DataBaseSynchronizationInterval) },
                        { label: 'Reminder Interval', value: this.workstationOptionLabel('RemindMinutes', application.RemindMinutes) },
                        { label: 'Backup Period', value: this.workstationOptionLabel('backupPeriod', application.backupPeriod) },
                        { label: 'Scheduler', value: this.workstationBooleanLabel(application.UseScheduler) },
                        { label: 'Software Updates', value: this.workstationBooleanLabel(application.UpdateSoftwareAutomaticaly, 'Automatic', 'Manual') },
                        { label: @js(__('Units of Length')), value: this.workstationOptionLabel('units', application.units) },
                        { label: @js(__('Units of Luminance')), value: this.workstationOptionLabel('LumUnits', application.LumUnits) },
                        { label: 'Veiling Luminance', value: application.AmbientLight || '-' },
                        { label: @js(__('Ambient Conditions Stable')), value: this.workstationOptionLabel('AmbientStable', application.AmbientStable) },
                        { label: 'Energy Save Mode', value: this.workstationBooleanLabel(application.PutDisplaysToEnergySaveMode) },
                        { label: 'Energy Save Start', value: application.StartEnergySaveMode || '-' },
                        { label: 'Energy Save End', value: application.EndEnergySaveMode || '-' },
                    ],
                    calibration: [
                        { label: @js(__('Preset')), value: this.workstationOptionLabel('CalibrationPresents', calibration.CalibrationPresents) },
                        { label: @js(__('Luminance Response')), value: this.workstationOptionLabel('CalibrationType', calibration.CalibrationType) },
                        { label: 'Color Temperature', value: calibration.ColorTemperatureAdjustment === '20' ? (calibration.ColorTemperatureAdjustment_ext || 'Custom') : this.workstationOptionLabel('ColorTemperatureAdjustment', calibration.ColorTemperatureAdjustment) },
                        { label: @js(__('Max Luminance')), value: this.workstationOptionLabel('WhiteLevel_u_extcombo', whiteLevelValue) },
                        { label: 'Min Luminance', value: calibration.BlackLevel_u_extcombo === 'custom' ? calibration.BlackLevel_u_input : (calibration.BlackLevel_u_extcombo || 'Not configured') },
                        { label: @js(__('Gamut')), value: this.workstationOptionLabel('gamut_name', calibration.gamut_name) },
                        { label: 'ICC Profile', value: this.workstationBooleanLabel(calibration.CreateICCICMProfile, 'Create', 'Disabled') },
                    ],
                    qa: [
                        { label: @js(__('Regulation')), value: this.workstationOptionLabel('UsedRegulation', qa.UsedRegulation) },
                        { label: @js(__('Display Category')), value: this.workstationQaClassificationOptions.find((option) => String(option.value) === String(qa.UsedClassification))?.label || qa.UsedClassification || '-' },
                        { label: 'Body Region', value: qa.bodyRegion || '-' },
                        { label: 'Daily Tests', value: this.workstationBooleanLabel(qa.AutoDailyTests, 'Automatic', 'Manual') },
                    ],
                    location: this.workstationLocationFields.map((field) => ({
                        label: field.label,
                        value: location[field.key] || '-',
                    })),
                };

                return map[tab] || [];
            },

            async loadDisplayDetail(id, options = {}) {
                const preserveView = !!options.preserveView;
                const syncForms = options.syncForms !== false;
                const requestToken = ++this.displayDetailRequest;

                if (preserveView) {
                    if (!options.silent) this.historyLoading = true;
                } else {
                    this.displayLoading = true;
                    this.displayError = '';
                }

                try {
                    const query = new URLSearchParams({period:this.displayPeriod,recent_page:String(this.displayRecentPage)});
                    if(this.selectedPerformanceTrendBucket?.key) query.set('recent_bucket',this.selectedPerformanceTrendBucket.key);
                    const response = await Perfectlum.request(`/api/display-modal/${id}?${query}`);
                    if(requestToken !== this.displayDetailRequest || Number(id)!==Number(this.current.id) || this.current.type!=='display') return;
                    this.displayRecentPage = response.history?.recentPagination?.page || 1;

                    if (preserveView && this.displayDetail) {
                        this.displayDetail = {
                            ...this.displayDetail,
                            history: response.history,
                            runningHours: response.runningHours,
                            connection: response.connection,
                            connectedTone: response.connectedTone,
                            latestError: response.latestError,
                            liveErrors: response.liveErrors,
                            lastSync: response.lastSync,
                            statusLabel: response.statusLabel,
                            statusSectionLabel: response.statusSectionLabel,
                            statusSummary: response.statusSummary,
                            statusTone: response.statusTone,
                            connectedLabel: response.connectedLabel,
                            links: response.links,
                        };
                    } else {
                        this.displayDetail = response;
                        this.loadLuminanceAlert(id);
                    }

                    this.watchDisplayConnection();

                    if (this.selectedPerformanceTrendBucket) {
                        const nextBucket = (response.history?.timeline || []).find((bucket) => bucket.key === this.selectedPerformanceTrendBucket.key);
                        this.selectedPerformanceTrendBucket = nextBucket || null;
                    }

                    if (syncForms) {
                        this.syncDisplayForms();
                    }
                } catch (error) {
                    if (options.silent) throw error;
                    if(requestToken !== this.displayDetailRequest) return;
                    if (!preserveView) {
                        this.displayDetail = null;
                        this.displayError = error.message || 'Display detail could not be loaded.';
                    } else {
                        this.displayPeriod=this.displayDetail?.history?.period || 'all';
                        this.displayRecentPage=this.displayDetail?.history?.recentPagination?.page || 1;
                        notify('failed', error.message || 'Failed to refresh display history.');
                    }
                } finally {
                    if(requestToken !== this.displayDetailRequest) return;
                    this.displayLoading = false;
                    this.historyLoading = false;
                    setTimeout(() => lucide.createIcons(), 50);
                }
            },

            changeDisplayPeriod(period) {
                if (this.displayPeriod === period || !this.current.id) {
                    return;
                }

                this.displayPeriod = period;
                this.displayRecentPage = 1;
                this.selectedPerformanceTrendBucket = null;
                this.loadDisplayDetail(this.current.id, { preserveView: true, syncForms: false });
            },

            async loadDisplayFirmware(section) {
                if (section.loading || section.firmware || !this.displayDetail?.permissions?.edit) return;
                const id = this.current.id;
                section.loading = true;
                section.failed = false;
                try {
                    const { fields } = await Perfectlum.request(`/api/display-modal/${id}/edit`);
                    if (this.current.type !== 'display' || this.current.id !== id) return;
                    section.firmware = { name: fields.firmware_name, url: fields.firmware_url };
                } catch {
                    section.failed = true;
                } finally {
                    section.loading = false;
                }
            },

            syncDisplayForms() {
                if (!this.displayDetail) {
                    return;
                }

                this.displayFirmwareFile = null;
                const firmwareInput = this.$root.querySelector('#display-setting-firmware');
                if (firmwareInput) firmwareInput.value = '';
                const resolutionParts = (this.displayDetail.resolution || '').split(' x ');

                this.displayForm = {
                    exclude: !!this.displayDetail.exclude,
                    graphicboardOnly: !!this.displayDetail.graphicboardOnly,
                    hardwareCommunicationMode: this.displayDetail.graphicboardOnly ? '' : (this.displayDetail.communicationMode?.selected ?? ''),
                    internalSensor: !this.displayDetail.graphicboardOnly && !!this.displayDetail.internalSensor,
                    currentLut: this.displayDetail.currentLut === '-' ? '' : (this.displayDetail.currentLut || ''),
                    backlightStabilization: this.displayDetail.backlightStabilization === '-' ? '' : (this.displayDetail.backlightStabilization || ''),
                    installationDate: this.displayDetail.installationDate === '-' ? '' : (this.displayDetail.installationDate || ''),
                    manufacturer: this.displayDetail.manufacturer === '-' ? '' : (this.displayDetail.manufacturer || ''),
                    model: this.displayDetail.model === '-' ? '' : (this.displayDetail.model || ''),
                    serial: this.displayDetail.serial === '-' ? '' : (this.displayDetail.serial || ''),
                    inventoryNumber: this.displayDetail.inventoryNumber === '-' ? '' : (this.displayDetail.inventoryNumber || ''),
                    typeOfDisplay: this.displayDetail.typeOfDisplay === '-' ? '' : (this.displayDetail.typeOfDisplay || ''),
                    displayTechnology: this.displayDetail.displayTechnology === '-' ? '' : (this.displayDetail.displayTechnology || ''),
                    screenSize: this.displayDetail.screenSize === '-' ? '' : (this.displayDetail.screenSize || ''),
                    resolutionHorizontal: resolutionParts[0] && resolutionParts[0] !== '-' ? resolutionParts[0] : '',
                    resolutionVertical: resolutionParts[1] && resolutionParts[1] !== '-' ? resolutionParts[1] : '',
                };

                // Match the list editor's input values, including zero amounts and legacy dotted dates.
                const inputValue = value => value === '-' ? '' : String(value ?? '');
                this.financialForm = {
                    purchaseDate: inputValue(this.displayDetail.purchaseDate).replaceAll('.', '-'),
                    initialValue: inputValue(this.displayDetail.initialValue),
                    expectedValue: inputValue(this.displayDetail.expectedValue),
                    annualStraightLine: inputValue(this.displayDetail.annualStraightLine),
                    monthlyStraightLine: inputValue(this.displayDetail.monthlyStraightLine),
                    currentValue: inputValue(this.displayDetail.currentValue),
                    expectedReplacementDate: inputValue(this.displayDetail.expectedReplacementDate).replaceAll('.', '-'),
                };
                this.displaySettingsSnapshot = JSON.stringify({ display: this.displayForm, financial: this.financialForm });
            },

            setDisplayGraphicboardOnly(checked) {
                this.displayForm.graphicboardOnly = checked;
                if (checked) {
                    this.displayForm.internalSensor = false;
                } else if (!this.displayForm.hardwareCommunicationMode) {
                    const modes = this.displayDetail.communicationMode?.hardware || [];
                    this.displayForm.hardwareCommunicationMode = modes.find(mode => mode.value === '3')?.value
                        ?? (modes.length === 1 ? modes[0].value : '');
                }
            },

            setDisplayInternalSensor(checked) {
                this.displayForm.internalSensor = checked;
                if (checked) this.setDisplayGraphicboardOnly(false);
            },

            hasUnsavedDisplayFields() {
                return !!this.displayFirmwareFile || this.displaySettingsSnapshot !== JSON.stringify({ display: this.displayForm, financial: this.financialForm });
            },

            hasUnsavedDisplaySettings() {
                return this.hasUnsavedDisplayFields() || this.hasUnsavedLuminanceAlert();
            },

            discardDisplaySettings() {
                this.syncDisplayForms();
                this.discardLuminanceAlert();
            },

            setDisplayTab(tab) {
                if (this.activeDisplayTab === tab && (tab !== 'settings' || this.isEditingDisplaySettings)) return;
                this.activeDisplayTab = tab;
                if (tab === 'settings') this.isEditingDisplaySettings = true;
                this.$nextTick(() => {
                    const main = this.$root.querySelector('.hierarchy-display-scroll');
                    if (main) main.scrollTop = 0;
                    lucide.createIcons();
                });
            },

            displayTechnicalItems() {
                if (!this.displayDetail) {
                    return [];
                }

                return [
                    { label: @js(__('Manufacturer')), value: this.displayDetail.manufacturer },
                    { label: @js(__('Model')), value: this.displayDetail.model },
                    { label: @js(__('Serial')), value: this.displayDetail.serial },
                ].filter((item) => {
                    const value = String(item.value ?? '').trim();
                    return value !== '' && value !== '-' && value !== '- x -';
                });
            },

            cancelDisplayEditing() {
                this.isEditingDisplaySettings = false;
                this.settingsConfirmOpen = false;
                this.syncDisplayForms();
                this.$nextTick(() => lucide.createIcons());
            },

            // A page map owns only its graph. Keep current, viewStack and the
            // detail editor untouched, even when they are still leaving.
            get structureMapType() {
                return this.pageStructureMap?.type ?? this.current.type;
            },

            get structureMapData() {
                if (this.pageStructureMap) return this.pageStructureMap.structure;
                if (this.current.type === 'workstation') return this.workstationDetail?.structure;
                if (this.current.type === 'workgroup') return this.workgroupDetail?.structure;
                return this.displayDetail?.structure;
            },

            async openPageStructureMap({ type, id, structure, button }) {
                clearTimeout(this.structureMapCloseTimer);
                this.structureMapCloseTimer = null;
                this.pageStructureMap = { type, structure, button };
                this.displayStructureMapOpen = type === 'display';
                this.workstationStructureMapOpen = type === 'workstation';
                this.workgroupStructureMapOpen = false;
                this.structureMapFilter = 'all';
                this.structureMapExpandedWorkgroupId = null;
                this.structureMapExpandedWorkstationId = type === 'workstation' ? id : null;
                await this.$nextTick();
                if (!this.displayStructureMapOpen && !this.workstationStructureMapOpen) return;
                this.$refs.structureMapDismiss?.focus({ preventScroll: true });
                lucide.createIcons();
                try {
                    await this.renderStructureMapGraph();
                } catch (error) {
                    if (this.pageStructureMap?.button !== button) return;
                    this.closeDisplayStructureMap();
                    throw error;
                }
            },

            handlePageMapKey(event) {
                if (!this.pageStructureMap) return;
                if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopPropagation();
                    this.closeDisplayStructureMap();
                } else if (event.key === 'Tab') {
                    const items = [...event.currentTarget.querySelectorAll('button:not(:disabled), [tabindex="0"]')]
                        .filter(el => el.getClientRects().length);
                    const [first, last] = [items[0], items.at(-1)];
                    if (event.target === (event.shiftKey ? first : last)) {
                        event.preventDefault();
                        (event.shiftKey ? last : first)?.focus();
                    }
                }
            },

            async openDisplayStructureMap() {
                this.pageStructureMap = null;
                clearTimeout(this.structureMapCloseTimer);
                this.structureMapCloseTimer = null;
                this.displayStructureMapOpen = true;
                this.workgroupStructureMapOpen = false;
                this.workstationStructureMapOpen = false;
                this.structureMapFilter = 'all';
                this.$nextTick(async () => {
                    await this.renderStructureMapGraph();
                    lucide.createIcons();
                });
            },

            async openWorkstationStructureMap() {
                this.pageStructureMap = null;
                clearTimeout(this.structureMapCloseTimer);
                this.structureMapCloseTimer = null;
                this.workstationStructureMapOpen = true;
                this.displayStructureMapOpen = false;
                this.workgroupStructureMapOpen = false;
                this.structureMapFilter = 'all';
                this.structureMapExpandedWorkstationId = this.current.type === 'workstation' ? this.current.id : null;
                this.$nextTick(async () => {
                    await this.renderStructureMapGraph();
                    lucide.createIcons();
                });
            },

            async openWorkgroupStructureMap() {
                this.pageStructureMap = null;
                clearTimeout(this.structureMapCloseTimer);
                this.structureMapCloseTimer = null;
                this.workgroupStructureMapOpen = true;
                this.displayStructureMapOpen = false;
                this.workstationStructureMapOpen = false;
                this.structureMapFilter = 'all';
                this.structureMapExpandedWorkstationId = null;
                this.structureMapExpandedWorkgroupId = null;

                await this.ensureWorkgroupStructureLoaded();

                this.$nextTick(async () => {
                    await this.renderStructureMapGraph();
                    lucide.createIcons();
                });
            },

            setStructureMapFilter(filter) {
                if (!['workstation', 'workgroup'].includes(this.structureMapType) || this.structureMapFilter === filter) {
                    return;
                }

                this.structureMapFilter = filter;
                this.$nextTick(async () => {
                    await this.renderStructureMapGraph(true);
                    lucide.createIcons();
                });
            },

            structureMapTitle() {
                if (this.structureMapType === 'workstation') {
                    return @js(__('Workstation Hierarchy Map'));
                }

                if (this.structureMapType === 'workgroup') {
                    return @js(__('Workgroup Hierarchy Map'));
                }

                return @js(__('Display Hierarchy Map'));
            },

            structureMapAttentionLabel() {
                return @js(__('Current Issues')) + ' (' + this.workstationStructureMapStats().attention + ')';
            },

            structureMapHealthyLabel() {
                return @js(__('Healthy')) + ' (' + this.workstationStructureMapStats().healthy + ')';
            },

            closeDisplayStructureMap() {
                if (!this.displayStructureMapOpen && !this.workgroupStructureMapOpen && !this.workstationStructureMapOpen) {
                    return;
                }
                this.structureMapRenderGeneration += 1;
                const opener = this.pageStructureMap?.button;
                if (opener?.isConnected) opener.focus({ preventScroll: true });
                this.displayStructureMapOpen = false;
                this.workgroupStructureMapOpen = false;
                this.workstationStructureMapOpen = false;
                this.structureMapFilter = 'all';
                this.structureMapExpandedWorkstationId = null;
                this.structureMapExpandedWorkgroupId = null;
                clearTimeout(this.structureMapCloseTimer);
                this.structureMapCloseTimer = setTimeout(() => {
                    this.structureMapCloseTimer = null;
                    if (!this.displayStructureMapOpen && !this.workgroupStructureMapOpen && !this.workstationStructureMapOpen) {
                        this.destroyStructureMapGraph();
                        this.pageStructureMap = null;
                    }
                }, 220);
            },

            async renderStructureMapGraph(preserveViewport = false) {
                const generation = ++this.structureMapRenderGeneration;
                let structure = this.structureMapData;

                if (this.structureMapType === 'workstation' && structure) {
                    structure = {
                        ...structure,
                        workstations: (structure.workstations || []).filter((workstation) => {
                            if (this.structureMapFilter === 'attention') {
                                return Number(workstation.currentIssueCount || workstation.attentionCount || 0) > 0;
                            }
                            if (this.structureMapFilter === 'healthy') {
                                return Number(workstation.currentIssueCount || workstation.attentionCount || 0) === 0;
                            }
                            return true;
                        }),
                    };
                }

                if (this.structureMapType === 'workgroup' && structure) {
                    const filterWorkstations = (workstations = []) => workstations.filter((workstation) => {
                        if (this.structureMapFilter === 'attention') {
                            return Number(workstation.currentIssueCount || workstation.attentionCount || 0) > 0;
                        }
                        if (this.structureMapFilter === 'healthy') {
                            return Number(workstation.currentIssueCount || workstation.attentionCount || 0) === 0;
                        }
                        return true;
                    });

                    structure = {
                        ...structure,
                        workgroups: (structure.workgroups || [])
                            .filter((workgroup) => {
                                if (this.structureMapFilter === 'attention') {
                                    return Number(workgroup.currentIssueCount || workgroup.attentionCount || 0) > 0;
                                }
                                if (this.structureMapFilter === 'healthy') {
                                    return Number(workgroup.currentIssueCount || workgroup.attentionCount || 0) === 0;
                                }
                                return true;
                            })
                            .map((workgroup) => ({
                                ...workgroup,
                                workstations: filterWorkstations(workgroup.workstations || []),
                            })),
                    };

                    if (
                        this.structureMapExpandedWorkgroupId &&
                        !structure.workgroups.some((workgroup) => String(workgroup.id) === String(this.structureMapExpandedWorkgroupId))
                    ) {
                        this.structureMapExpandedWorkgroupId = null;
                        this.structureMapExpandedWorkstationId = null;
                    }

                    if (this.structureMapExpandedWorkgroupId && this.structureMapExpandedWorkstationId) {
                        const expandedGroup = structure.workgroups.find((workgroup) => String(workgroup.id) === String(this.structureMapExpandedWorkgroupId));
                        if (!expandedGroup || !(expandedGroup.workstations || []).some((workstation) => String(workstation.id) === String(this.structureMapExpandedWorkstationId))) {
                            this.structureMapExpandedWorkstationId = null;
                        }
                    }
                }

                if (!this.$refs.structureGraphContainer || !structure) {
                    return;
                }

                if (preserveViewport && this.structureGraphInstance?.updateStructure) {
                    this.structureGraphInstance.updateStructure(structure, {
                        expandedWorkstationId: this.structureMapExpandedWorkstationId,
                        expandedWorkgroupId: this.structureMapExpandedWorkgroupId,
                    });
                    return;
                }

                const previousViewport = preserveViewport && this.structureGraphInstance?.getViewport
                    ? this.structureGraphInstance.getViewport()
                    : null;

                // A lazy import can outlive a close/reopen. Serialize mounts so one
                // React root is always unmounted before another uses this container.
                if (this.structureMapMountPromise) {
                    try { await this.structureMapMountPromise; } catch (_) { /* A newer render can proceed. */ }
                }
                if (generation !== this.structureMapRenderGeneration ||
                    !(this.displayStructureMapOpen || this.workgroupStructureMapOpen || this.workstationStructureMapOpen)) {
                    return;
                }
                this.destroyStructureMapGraph();

                const mountPromise = Perfectlum.createStructureMapGraph({
                    container: this.$refs.structureGraphContainer,
                    structure,
                    expandedWorkstationId: this.structureMapType === 'display'
                        ? null
                        : this.structureMapExpandedWorkstationId,
                    expandedWorkgroupId: this.structureMapType === 'workgroup'
                        ? this.structureMapExpandedWorkgroupId
                        : null,
                    onExpandedWorkstationChange: (workstationId) => {
                        this.structureMapExpandedWorkstationId = workstationId ? Number(workstationId) : null;
                    },
                    onExpandedWorkgroupChange: (workgroupId) => {
                        this.structureMapExpandedWorkgroupId = workgroupId ? Number(workgroupId) : null;
                        this.structureMapExpandedWorkstationId = null;
                    },
                    onOpenDisplay: (id) => {
                        this.closeDisplayStructureMap();
                        this.pushView('display', Number(id));
                    },
                    onZoomChange: (zoom) => {
                        this.structureMap.zoom = zoom;
                    },
                });
                this.structureMapMountPromise = mountPromise;
                let nextGraphInstance;
                try {
                    nextGraphInstance = await mountPromise;
                } finally {
                    if (this.structureMapMountPromise === mountPromise) this.structureMapMountPromise = null;
                }

                if (generation !== this.structureMapRenderGeneration ||
                    !(this.displayStructureMapOpen || this.workgroupStructureMapOpen || this.workstationStructureMapOpen)) {
                    nextGraphInstance?.destroy();
                    return;
                }

                this.structureGraphInstance = nextGraphInstance;

                if (previousViewport && this.structureGraphInstance?.setViewport) {
                    this.structureGraphInstance.setViewport(previousViewport);
                    this.structureMap.zoom = previousViewport.zoom || 1;
                }
            },

            destroyStructureMapGraph() {
                if (this.structureGraphInstance) {
                    this.structureGraphInstance.destroy();
                    this.structureGraphInstance = null;
                }
            },

            async autoLayoutStructureMap() {
                if (this.structureGraphInstance?.autoLayout) {
                    this.structureGraphInstance.autoLayout();
                    return;
                }
                await this.renderStructureMapGraph();
                this.$nextTick(() => lucide.createIcons());
            },

            resetStructureMapView() {
                if (!this.structureGraphInstance) {
                    return;
                }

                this.structureGraphInstance.fit();
            },

            zoomStructureMapIn() {
                if (!this.structureGraphInstance) {
                    return;
                }

                this.structureGraphInstance.zoomIn();
            },

            zoomStructureMapOut() {
                if (!this.structureGraphInstance) {
                    return;
                }

                this.structureGraphInstance.zoomOut();
            },

            confirmSaveDisplaySettings() {
                if (this.savingDisplaySettings) {
                    return;
                }

                this.settingsConfirmOpen = true;
                this.$nextTick(() => lucide.createIcons());
            },

            closeSettingsSaveConfirm() {
                this.settingsConfirmOpen = false;
                this.$nextTick(() => lucide.createIcons());
            },

            async openDisplayMovePanel() {
                if (!this.displayDetail?.permissions?.move) {
                    return;
                }
                if (!this.current.id) {
                    return;
                }

                this.showDisplayMovePanel = true;
                this.moveLoading = true;

                try {
                    const response = await Perfectlum.request(`/api/display-modal/${this.current.id}/move-options`);
                    this.moveOptions.facilities = this.sortedNamedOptions(response.facilities || []);
                    this.moveOptions.workgroups = this.sortedNamedOptions(response.workgroups || []);
                    this.moveOptions.workstations = this.sortedNamedOptions(response.workstations || []);
                    this.moveForm.facilityId = response.current?.facilityId ? String(response.current.facilityId) : '';
                    this.moveForm.workgroupId = response.current?.workgroupId ? String(response.current.workgroupId) : '';
                    this.moveForm.workstationId = response.current?.workstationId ? String(response.current.workstationId) : '';
                } catch (error) {
                    notify('failed', error.message || 'Failed to load display move options.');
                    this.showDisplayMovePanel = false;
                } finally {
                    this.moveLoading = false;
                    this.$nextTick(() => lucide.createIcons());
                }
            },

            closeDisplayMovePanel() {
                this.showDisplayMovePanel = false;
                this.moveLoading = false;
                this.moveOptions = {
                    facilities: [],
                    workgroups: [],
                    workstations: [],
                };
                this.moveOptionSearch = {
                    facilities: '',
                    workgroups: '',
                    workstations: '',
                };
                this.moveForm = {
                    facilityId: '',
                    workgroupId: '',
                    workstationId: '',
                };
                this.$nextTick(() => lucide.createIcons());
            },

            selectedMoveFacilityName() {
                return this.findMoveOptionName(this.moveOptions.facilities, this.moveForm.facilityId);
            },

            selectedMoveWorkgroupName() {
                return this.findMoveOptionName(this.moveOptions.workgroups, this.moveForm.workgroupId);
            },

            selectedMoveWorkstationName() {
                return this.findMoveOptionName(this.moveOptions.workstations, this.moveForm.workstationId);
            },

            findMoveOptionName(options, value) {
                const match = (options || []).find((item) => String(item.id) === String(value));
                return match?.name || '-';
            },

            async changeMoveFacility() {
                this.moveForm.workgroupId = '';
                this.moveForm.workstationId = '';
                this.moveOptions.workstations = [];
                this.moveOptionSearch.workgroups = '';
                this.moveOptionSearch.workstations = '';

                if (!this.moveForm.facilityId) {
                    this.moveOptions.workgroups = [];
                    return;
                }

                this.moveLoading = true;
                try {
                    const workgroups = await Perfectlum.request(`/api/display-modal/workgroups/${this.moveForm.facilityId}`);
                    this.moveOptions.workgroups = this.sortedNamedOptions(workgroups || []);
                } catch (error) {
                    notify('failed', error.message || 'Failed to load workgroups.');
                } finally {
                    this.moveLoading = false;
                }
            },

            async changeMoveWorkgroup() {
                this.moveForm.workstationId = '';
                this.moveOptionSearch.workstations = '';

                if (!this.moveForm.workgroupId) {
                    this.moveOptions.workstations = [];
                    return;
                }

                this.moveLoading = true;
                try {
                    const workstations = await Perfectlum.request(`/api/display-modal/workstations/${this.moveForm.workgroupId}`);
                    this.moveOptions.workstations = this.sortedNamedOptions(workstations || []);
                } catch (error) {
                    notify('failed', error.message || 'Failed to load workstations.');
                } finally {
                    this.moveLoading = false;
                }
            },

            openHistoryReport(item) {
                if (!item || !item.id) {
                    return;
                }

                const request = ++this.historyReportRequest;
                this.historyReportTitle = item.name || @js(__('History Report'));
                this.historyReportOpen = true;
                this.historyReportLoading = true;
                this.historyReportError = '';
                this.historyReportDetail = null;

                Perfectlum.request(`/api/history-modal/${item.id}`)
                    .then((response) => {
                        if (request !== this.historyReportRequest || !this.historyReportOpen) return;
                        this.historyReportDetail = response;
                        this.historyReportTitle = response.name || this.historyReportTitle;
                    })
                    .catch((error) => {
                        if (request !== this.historyReportRequest || !this.historyReportOpen) return;
                        this.historyReportError = error.message || @js(__('Failed to load history report.'));
                    })
                    .finally(() => {
                        if (request !== this.historyReportRequest || !this.historyReportOpen) return;
                        this.historyReportLoading = false;
                        this.$nextTick(() => lucide.createIcons());
                    });
            },

            closeHistoryReport() {
                ++this.historyReportRequest;
                this.historyReportOpen = false;
                window.dispatchEvent(new CustomEvent('hierarchy-closed',{detail:{type:'history'}}));
                this.historyReportLoading = false;
                this.historyReportError = '';
                this.historyReportDetail = null;
                this.historyReportTitle = @js(__('History Report'));
            },

            csrfToken() {
                return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            },

            openDisplaySchedulerEditor() {
                this.openDisplayManualTask('scheduler');
            },

            async quickCalibrateDisplay() {
                this.openDisplayManualTask('calibration');
            },

            openDisplayManualTask(group) {
                if (!this.displayDetail?.permissions?.edit || this.displayDetail.exclude || !this.current.id) return;
                if (typeof window.openTaskEditorWithPayload !== 'function') {
                    window.location.href = group === 'calibration'
                        ? @json(route('displays.calibration')) : (this.displayDetail?.links?.scheduler || '#');
                    return;
                }
                const payload = {
                    id: 0, displays: [this.current.id], manual_task_group: group,
                    facility2: this.displayDetail?.hierarchy?.facility?.id || '',
                    workgroup2: this.displayDetail?.hierarchy?.workgroup?.id || '',
                    workstation2: this.displayDetail?.hierarchy?.workstation?.id || '',
                };
                this.close();
                window.openTaskEditorWithPayload(payload, {
                    title: group === 'calibration' ? @json(__('Add Calibration task')) : @json(__('Add scheduled task'))
                });
            },

            async saveDisplayModal() {
                const displayId = Number(this.current.id);
                if (!this.displayDetail?.permissions?.edit || this.savingDisplaySettings ||
                    this.current.type !== 'display' || !displayId || displayId !== Number(this.displayDetail.id)) {
                    return;
                }

                this.savingDisplaySettings = true;
                this.settingsConfirmOpen = false;
                const formData = new FormData();
                formData.append('_token', this.csrfToken());
                formData.append('exclude', this.displayForm.exclude ? '1' : '0');
                const communication = this.displayDetail.communicationMode;
                const mode = this.displayForm.graphicboardOnly ? communication?.graphicboard : this.displayForm.hardwareCommunicationMode;
                if (!mode && communication?.checked) {
                    this.savingDisplaySettings = false;
                    window.notify?.('error', @js(__('Select a display communication mode.')));
                    return;
                }
                if (mode && mode !== communication?.selected) {
                    formData.append('CommunicationType', mode);
                }
                formData.append('InternalSensor', this.displayForm.internalSensor ? '1' : '0');
                formData.append('CurrentLUTIndex', this.displayForm.currentLut === 'N/A' ? '' : this.displayForm.currentLut || '');
                formData.append('BacklightStabilization', this.displayForm.backlightStabilization || '');
                formData.append('InstalationDate', this.displayForm.installationDate || '');
                formData.append('Manufacturer', this.displayForm.manufacturer || '');
                formData.append('Model', this.displayForm.model || '');
                formData.append('SerialNumber', this.displayForm.serial || '');
                formData.append('InventoryNumber', this.displayForm.inventoryNumber || '');
                formData.append('TypeOfDisplay', this.displayForm.typeOfDisplay || '');
                formData.append('DisplayTechnology', this.displayForm.displayTechnology || '');
                formData.append('ScreenSize', this.displayForm.screenSize || '');
                formData.append('ResolutionHorizontal', this.displayForm.resolutionHorizontal || '');
                formData.append('ResolutionVertical', this.displayForm.resolutionVertical || '');
                formData.append('asset_currency', this.displayDetail?.assetCurrency?.currency || '');
                formData.append('purchase_date', this.financialForm.purchaseDate || '');
                formData.append('initial_value', this.financialForm.initialValue || '');
                formData.append('expected_value', this.financialForm.expectedValue || '');
                formData.append('annual_straight_line', this.financialForm.annualStraightLine || '');
                formData.append('monthly_straight_line', this.financialForm.monthlyStraightLine || '');
                formData.append('current_value', this.financialForm.currentValue || '');
                formData.append('expected_replacement_date', this.financialForm.expectedReplacementDate || '');
                if (this.displayFirmwareFile) formData.append('firmware_package', this.displayFirmwareFile);
                if (this.hasUnsavedLuminanceAlert()) {
                    if (Number(this.luminanceAlertId) !== Number(this.current.id)) {
                        this.savingDisplaySettings = false;
                        return;
                    }
                    formData.append('luminance_alert[limit]', this.luminanceAlert.limit);
                    formData.append('luminance_alert[unit]', this.luminanceAlert.unit);
                    if (!this.hasUnsavedDisplayFields()) formData.append('save_luminance_only', '1');
                }

                try {
                    const payload = await Perfectlum.postForm(`/api/display-modal/${displayId}/save`, formData);
                    if (!payload?.success) throw new Error(payload?.message || 'Failed to update display settings.');
                    notify('success', 'Display settings updated.');
                    window.dispatchEvent(new CustomEvent('display-record-saved',{detail:{id:displayId}}));
                    if (!this.isOpen || this.current.type !== 'display' || Number(this.current.id) !== displayId) return;
                    await this.loadDisplayDetail(displayId);
                    this.isEditingDisplaySettings = false;
                } catch (error) {
                    notify('failed', error.message || 'Failed to update display settings.');
                    return;
                } finally {
                    this.savingDisplaySettings = false;
                }
            },

            displayOverviewSections() {
                const d=this.displayDetail || {};
                const value = v => v === null || v === undefined || v === '' ? '-' : v;
                const option = (key,v) => (d.settingsOptions?.[key] || []).find(item=>String(item.value)===String(v))?.label ?? value(v);
                const date = v => /^\d{4}-\d{2}-\d{2}$/.test(String(v)) ? new Intl.DateTimeFormat('en-GB',{day:'2-digit',month:'short',year:'numeric',timeZone:'UTC'}).format(new Date(`${v}T00:00:00Z`)) : value(v);
                const rows = pairs => pairs.map(([label,v])=>({label,value:value(v)}));
                return [
                    {title:'Display specifications',items:rows([['Manufacturer',d.manufacturer],['Model',d.model],['Serial number',d.serial],['Display type',d.typeOfDisplay],['Technology',option('DisplayTechnology',d.displayTechnology)],['Screen size',option('ScreenSize',d.screenSize)],['Resolution (px)',d.resolution]])},
                    {title:'Asset information',items:rows([['Inventory number',d.inventoryNumber],['Installation date',date(d.installationDate)],['Purchase date',date(d.purchaseDate)],['Replacement date',date(d.expectedReplacementDate)]])},
                    {title:'Asset values & depreciation',items:rows([['Initial value',d.initialValue],['Expected value',d.expectedValue],['Current value',d.currentValue],['Annual depreciation',d.annualStraightLine],['Monthly depreciation',d.monthlyStraightLine]])},
                ];
            },
            displayHistoryGroupingNote() {
                const h=this.displayDetail?.history;
                const grouping={day:'day',week:'week',month:'month'}[h?.range?.aggregation];
                return grouping ? `Grouped by ${grouping} · ${h.total} results in this range.` : '';
            },
            watchDisplayConnection() {
                clearTimeout(this.displayConnectionTimer);
                this.displayConnectionReceivedAt=Date.now();
                this.displayConnectionTimer=setTimeout(()=>this.refreshDisplayConnection(),30000);
            },
            async refreshDisplayConnection() {
                if(!this.isOpen || this.current.type!=='display' || !this.displayDetail) return;
                const id=Number(this.current.id);
                const connection=this.displayDetail.connection;
                const serverTime=(connection?.serverNow || 0)+(Date.now()-this.displayConnectionReceivedAt)/1000;
                if(connection?.state==='online' && connection.deadline && serverTime>connection.deadline) {
                    this.displayDetail.connectedLabel='Offline';
                    this.displayDetail.connectedTone='warning';
                    if(this.displayDetail.statusTone==='danger') this.displayDetail.statusLabel='Last Reported Alert';
                }
                try {
                    if(!document.hidden && !window.RemoteRefresh) {
                        const response=await Perfectlum.request(`/api/display-modal/${id}?connection_only=1`);
                        if(!this.isOpen || this.current.type!=='display' || Number(this.current.id)!==id || !this.displayDetail) return;
                        Object.assign(this.displayDetail,response);
                        this.displayConnectionReceivedAt=Date.now();
                    }
                } catch (_) { /* Keep the last evidence; its deadline still expires. */ }
                if(this.isOpen && this.current.type==='display') this.displayConnectionTimer=setTimeout(()=>this.refreshDisplayConnection(),60000);
            },
            setDisplayHistoryView(view) {
                if(!['recent','timeline','metrics'].includes(view)) return;
                this.displayHistoryView=view;
                this.$nextTick(()=> {const main=this.$root.querySelector('.dd-history .dd-content'); if(main) main.scrollTop=0; lucide.createIcons();});
            },
            togglePerformanceTrendBucket(bucket) {
                if(!bucket?.key || this.historyLoading) return;
                this.selectedPerformanceTrendBucket=this.selectedPerformanceTrendBucket?.key===bucket.key ? null : bucket;
                this.displayRecentPage=1;
                this.activeDisplayTab='history';
                this.displayHistoryView='recent';
                this.loadDisplayDetail(this.current.id,{preserveView:true,syncForms:false});
            },
            clearPerformanceTrendBucket() {
                this.selectedPerformanceTrendBucket=null;
                this.displayRecentPage=1;
                this.loadDisplayDetail(this.current.id,{preserveView:true,syncForms:false});
            },
            filteredRecentHistory() { return this.displayDetail?.history?.recent || []; },
            displayRecentPages() { return this.displayDetail?.history?.recentPagination?.lastPage || 1; },
            displayHistoryPageLabel() {
                const p=this.displayDetail?.history?.recentPagination;
                return p ? `${p.from}–${p.to} of ${p.total}` : '0–0 of 0';
            },
            async changeDisplayRecentPage(page) {
                if(this.historyLoading || page<1 || page>this.displayRecentPages()) return;
                const previous=this.displayRecentPage;
                this.displayRecentPage=page;
                await this.loadDisplayDetail(this.current.id,{preserveView:true,syncForms:false});
                this.displayRecentPage=this.displayDetail?.history?.recentPagination?.page || previous;
                this.$nextTick(()=> {const main=this.$root.querySelector('.dd-history .dd-content'); if(main) main.scrollTop=0;});
            },

            historyBarClass(tone) {
                if (tone === 'success') return 'bg-emerald-500';
                if (tone === 'danger') return 'bg-rose-500';
                if (tone === 'warning') return 'bg-amber-500';
                return 'bg-slate-400';
            },

            historyBadgeClass(tone) {
                if (tone === 'success') return 'bg-emerald-100 text-emerald-700';
                if (tone === 'danger') return 'bg-rose-100 text-rose-700';
                if (tone === 'warning') return 'bg-amber-100 text-amber-700';
                return 'bg-slate-100 text-slate-600';
            },

            formatMetricValue(value, unit = '') {
                const parsed = Number(value);
                if (Number.isNaN(parsed)) {
                    return '-';
                }

                const formatted = parsed % 1 === 0 ? parsed.toString() : parsed.toFixed(2);
                return unit ? `${formatted} ${unit}` : formatted;
            },
            
            close() {
                if (!this.isOpen) {
                    return;
                }

                const duration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 220;
                this.isOpen = false;
                window.dispatchEvent(new CustomEvent('hierarchy-closed',{detail:{...this.current}}));
                clearTimeout(this.displayConnectionTimer);
                clearTimeout(this.closeTimer);
                this.closeTimer = setTimeout(() => {
                    this.closeTimer = null;
                    if (this.isOpen) {
                        return;
                    }
                    this.viewStack = [];
                    this.facilityDetail = null;
                    this.facilityError = '';
                    this.facilityLoading = false;
                    this.facilityEditing = false;
                    this.savingFacility = false;
                    this.facilityForm = { name: '', description: '', location: '', timezone: '' };
                    this.displayDetail = null;
                    this.displayFirmwareFile = null;
                    this.displayError = '';
                    this.displayLoading = false;
                    this.historyLoading = false;
                    this.displayPeriod = 'all';
                    this.workgroupDetail = null;
                    this.workgroupError = '';
                    this.workgroupLoading = false;
                    this.activeWorkgroupTab = 'overview';
                    this.workgroupSettingsEditing = false;
                    this.savingWorkgroupSettings = false;
                    this.workgroupWorkstationsMeta = { page: 1, limit: 24, total: 0, hasMore: false };
                    this.workgroupWorkstationsLoadingMore = false;
                    this.workgroupListSearch = '';
                    this.workgroupListStatus = 'all';
                    this.workgroupListLoading = false;
                    this.workgroupListRequestId++;
                    this.workgroupOptionSearch = { facilities: '' };
                    this.workgroupSettingsForm = { name: '', address: '', phone: '', facility_id: '' };
                    this.workgroupSettingsSnapshot = '';
                    this.workstationDetail = null;
                    this.workstationError = '';
                    this.workstationLoading = false;
                    this.activeWorkstationTab = 'overview';
                    this.activeWorkstationSettingsTab = 'application';
                    this.workstationSettingsLoading = false;
                    this.workstationSettingsError = '';
                    this.workstationSettingsReady = false;
                    this.workstationSettingsEditing = false;
                    this.savingWorkstationSettings = false;
                    this.showWorkstationHierarchyEdit = false;
                    this.workstationMoveConfirmOpen = false;
                    this.workstationMoveLoading = false;
                    this.workstationQaClassificationOptions = [];
                    this.workstationSettingsOptions = {};
                    this.workstationOptionSearch = {};
                    this.workstationMoveOptions = { facilities: [], workgroups: [] };
                    this.workstationMoveSearch = { facilities: '', workgroups: '' };
                    this.workstationMoveForm = { facilityId: '', workgroupId: '' };
                    this.workstationSettingsForm = { application: {}, calibration: {}, qa: {}, location: {} };
                    this.isEditingDisplaySettings = false;
                    this.savingDisplaySettings = false;
                    this.settingsConfirmOpen = false;
                    if (!this.pageStructureMap) {
                        this.displayStructureMapOpen = false;
                        this.workgroupStructureMapOpen = false;
                        this.workstationStructureMapOpen = false;
                        this.structureMapFilter = 'all';
                        this.structureMapExpandedWorkstationId = null;
                        this.structureMapExpandedWorkgroupId = null;
                        this.structureMap = { zoom: 1 };
                    }
                    this.showDisplayMovePanel = false;
                    this.moveLoading = false;
                    this.selectedPerformanceTrendBucket = null;
                    this.displayHistoryView = 'recent';
                    this.displayRecentPage = 1;
                    this.moveOptions = { facilities: [], workgroups: [], workstations: [] };
                    this.moveForm = { facilityId: '', workgroupId: '', workstationId: '' };
                    this.historyReportOpen = false;
                    this.historyReportLoading = false;
                    this.historyReportError = '';
                    this.historyReportDetail = null;
                    this.historyReportTitle = @js(__('History Report'));
                    window.dispatchEvent(new CustomEvent('hierarchy-modal-closed'));
                }, duration);
            }
        }
    }
</script>
