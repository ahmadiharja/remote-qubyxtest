<template x-if="current.type === 'workstation'">
    <div class="ed-workstation-view">
        @include('common.modals.partials.entity-detail-header', ['entityType' => 'workstation'])
        <div data-pl-skeleton="detail" role="status" aria-label="{{ __('Loading workstation details...') }}" x-show="workstationLoading" x-cloak class="ed-state">{{ __('Loading workstation details...') }}</div>
        <p x-show="!workstationLoading && workstationError" class="ed-state ed-error" role="alert" x-text="workstationError"></p>
        <template x-if="!workstationLoading && !workstationError && workstationDetail">
            <div class="ed-workstation-content">
                <aside class="ed-workstation-rail">
                    @include('common.modals.partials.entity-hierarchy-tree', ['entityType' => 'workstation'])
                    <dl class="ed-workstation-client">
                        <div><dt>{{ __('Client') }}</dt><dd><img x-show="workstationClientIsPerfectLum()" src="{{ asset('images/entity-details/perfectlum-client-figma.svg') }}" width="95" height="19" alt="PerfectLum"><span x-show="!workstationClientIsPerfectLum()" x-text="workstationDetail.clientInfo?.application || '-'"></span></dd></div>
                        <div><dt>{{ __('Version') }}</dt><dd x-text="workstationClientVersion()"></dd></div>
                    </dl>
                    <div class="ed-workstation-tools">
                        <button type="button" x-ref="workstationMoveTrigger" class="ed-configure" aria-controls="workstation-move-form" :aria-expanded="showWorkstationHierarchyEdit" :disabled="!workstationDetail.permissions?.changeWorkgroup" @click="showWorkstationHierarchyEdit ? closeWorkstationHierarchyEdit() : openWorkstationHierarchyEdit()"><i data-lucide="move-horizontal"></i>{{ __('Move Workstation') }}</button>
                        @include('common.modals.partials.workstation-move-form')
                        <button type="button" x-show="workstationDetail.permissions?.edit" class="ed-configure" @click="openWorkstationEditor()"><i data-lucide="square-pen"></i>{{ __('Edit / Configure') }}</button>
                    </div>
                </aside>
                <section class="ed-workstation-main" aria-label="{{ __('Workstation overview') }}">
                    <dl class="ed-workstation-sync">
                        <div><dt>{{ __('Task mode') }}</dt><dd x-text="workstationDetail.clientInfo?.runMode || '-'"></dd></div>
                        <div><dt>{{ __('Sync interval') }}</dt><dd x-text="workstationDetail.clientInfo?.intervalMinutes ? workstationDetail.clientInfo.intervalMinutes + ' min' : '-'"></dd></div>
                        <div><dt :title="workstationDetail.clientInfo?.timezone || ''">{{ __('Server last contact') }}</dt><dd x-text="workstationContactLabel('serverContact')"></dd></div>
                        <div><dt :title="@js(__('Uses the time reported by the PC.')) + ' · ' + (workstationDetail.clientInfo?.timezone || '')">{{ __('Client last sync') }}</dt><dd x-text="workstationContactLabel('clientSync')"></dd></div>
                    </dl>
                    <dl class="ed-metrics ed-workstation-metrics">
                        <div><dt>{{ __('Attached displays') }}</dt><dd x-text="workstationOverviewStats().totalDisplays"></dd></div>
                        <div class="ed-metric-healthy"><dt>{{ __('No current issue') }}</dt><dd x-text="workstationOverviewStats().healthyDisplays"></dd></div>
                        <div class="ed-metric-issue"><dt>{{ __('Current issue') }}</dt><dd x-text="workstationOverviewStats().attentionDisplays"></dd></div>
                        <div class="ed-metric-past"><dt>{{ __('Past issue') }}</dt><dd x-text="workstationOverviewStats().pastIssueDisplays"></dd></div>
                    </dl>
                    <div class="ed-list-heading"><h3>{{ __('Attached Displays') }}</h3><span aria-hidden="true"></span><p x-text="`${filteredWorkstationDisplays().length} ${filteredWorkstationDisplays().length === 1 ? @js(__('display')) : @js(__('displays'))}`"></p></div>
                    <div class="ed-list-filters">
                        <label class="ed-search"><input type="search" aria-label="{{ __('Search displays') }}" placeholder="{{ __('Search display...') }}" x-model="workstationDisplaySearch"><i data-lucide="search"></i></label>
                        <div class="ed-segmented" role="group" aria-label="{{ __('Display status') }}">
                            <button type="button" :aria-pressed="workstationDisplayStatus === 'all'" @click="workstationDisplayStatus='all'">{{ __('All') }}</button>
                            <button type="button" :aria-pressed="workstationDisplayStatus === 'healthy'" @click="workstationDisplayStatus='healthy'">{{ __('OK') }}</button>
                            <button type="button" :aria-pressed="workstationDisplayStatus === 'issues'" @click="workstationDisplayStatus='issues'">{{ __('Issue') }}</button>
                        </div>
                    </div>
                    <div class="ed-workstation-displays" role="list">
                        <template x-for="display in filteredWorkstationDisplays()" :key="`workstation-display-${display.id}`">
                            <div role="listitem"><button type="button" class="ed-display-row" @click="pushView('display', display.id)">
                                <img src="{{ asset('images/entity-details/display-row-glass.webp') }}" width="34" height="27.645" alt="">
                                <span class="ed-display-identity"><strong x-text="display.label || display.name"></strong><small><span>{{ __('Serial') }}: </span><span x-text="display.serial || '-'"></span></small></span>
                                <span class="ed-status" :data-tone="display.statusTone" :title="display.attentionText || display.statusLabel" x-text="display.statusTone === 'danger' ? @js(__('Current issue')) : display.statusTone === 'warning' ? @js(__('Past issue')) : @js(__('No current issue'))"></span>
                            </button></div>
                        </template>
                        <p x-show="!filteredWorkstationDisplays().length" class="ed-empty" x-text="workstationDisplaySearch.trim() || workstationDisplayStatus !== 'all' ? @js(__('No displays match these filters.')) : @js(__('No displays are attached to this workstation.'))"></p>
                    </div>
                </section>
            </div>
        </template>
    </div>
</template>
