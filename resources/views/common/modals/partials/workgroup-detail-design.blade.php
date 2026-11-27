<template x-if="current.type === 'workgroup'">
    <div class="ed-workgroup-view">
        @include('common.modals.partials.entity-detail-header', ['entityType' => 'workgroup'])
        <div data-pl-skeleton="detail" role="status" aria-label="{{ __('Loading workgroup details...') }}" x-show="workgroupLoading" x-cloak class="ed-state">{{ __('Loading workgroup details...') }}</div>
        <div x-show="!workgroupLoading && workgroupError" class="ed-state ed-error" role="alert" x-text="workgroupError"></div>
        <template x-if="!workgroupLoading && !workgroupError && workgroupDetail">
            <div class="ed-workgroup-content">
                <aside class="ed-workgroup-aside">
                    @include('common.modals.partials.entity-hierarchy-tree', ['entityType' => 'workgroup'])
                    <dl class="ed-contact-facts">
                        <div><dt>{{ __('Address') }}</dt><dd x-text="workgroupDetail.address || '-'"></dd></div>
                        <div><dt>{{ __('Phone') }}</dt><dd x-text="workgroupDetail.phone || '-'"></dd></div>
                    </dl>
                    <button type="button" x-show="workgroupDetail.permissions?.edit" class="ed-configure" @click="editEntityProfile('workgroup', workgroupDetail.id)"><i data-lucide="square-pen"></i>{{ __('Edit / Configure') }}</button>
                </aside>
                <section class="ed-workgroup-main" aria-label="{{ __('Workgroup overview') }}">
                    <dl class="ed-metrics">
                        <div><dt>{{ __('Workstations') }}</dt><dd x-text="workgroupDetail.summary.workstationCount"></dd></div>
                        <div><dt>{{ __('Displays') }}</dt><dd x-text="workgroupDetail.summary.displayCount"></dd></div>
                        <div class="ed-metric-healthy"><dt>{{ __('No current issue') }}</dt><dd x-text="workgroupDetail.summary.healthyCount"></dd></div>
                        <div class="ed-metric-issue"><dt>{{ __('Display with issue') }}</dt><dd x-text="workgroupDetail.summary.attentionCount"></dd></div>
                    </dl>
                    <div class="ed-list-heading"><h3>{{ __('Registered Workstations') }}</h3><span aria-hidden="true"></span><p x-text="`${workgroupWorkstationsMeta.total ?? workgroupDetail.summary.workstationCount} workstations`"></p></div>
                    <div class="ed-list-filters">
                        <label class="ed-search"><input type="search" aria-label="{{ __('Search workstations') }}" placeholder="{{ __('Search workstations...') }}" x-model="workgroupListSearch" @input.debounce.250ms="refreshWorkgroupWorkstations()"><i data-lucide="search"></i></label>
                        <div class="ed-segmented" role="group" aria-label="{{ __('Workstation status') }}">
                            <button type="button" :aria-pressed="workgroupListStatus === 'all'" @click="workgroupListStatus='all'; refreshWorkgroupWorkstations()">{{ __('All') }}</button>
                            <button type="button" :aria-pressed="workgroupListStatus === 'healthy'" @click="workgroupListStatus='healthy'; refreshWorkgroupWorkstations()">{{ __('OK') }}</button>
                            <button type="button" :aria-pressed="workgroupListStatus === 'issues'" @click="workgroupListStatus='issues'; refreshWorkgroupWorkstations()">{{ __('Issue') }}</button>
                        </div>
                    </div>
                    <div x-show="workgroupListLoading && !(workgroupDetail.workstations || []).length" x-cloak>
                        <div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading workstations...') }}">{{ __('Loading workstations...') }}</div>
                    </div>
                    <div class="ed-workstation-list" :aria-busy="workgroupListLoading" role="list">
                        <template x-for="item in workgroupDetail.workstations" :key="`workgroup-workstation-${item.id}`">
                            <div role="listitem"><button type="button" class="ed-workstation-row" @click="pushView('workstation', item.id)">
                                <img class="ed-workstation-row-symbol" src="{{ asset('images/entity-details/workstation-row-glass.webp') }}" alt="" width="36.462" height="29">
                                <span class="ed-workstation-row-copy">
                                    <span class="ed-workstation-top"><strong x-text="item.name"></strong><span class="ed-status" :data-tone="Number(item.currentIssueCount || item.attentionCount || 0)>0 ? 'danger' : Number(item.pastIssueCount || 0)>0 ? 'warning' : 'success'" x-text="Number(item.currentIssueCount || item.attentionCount || 0)>0 ? @js(__('Current Issues')) : Number(item.pastIssueCount || 0)>0 ? @js(__('Past Issue')) : @js(__('Healthy'))"></span></span>
                                    <span class="ed-workstation-bottom"><span><span x-text="item.displayCount"></span> <span class="ed-muted">{{ __('Displays') }}</span></span><span><span class="ed-muted">{{ __('Last connected') }}:</span> <time x-text="item.lastConnected || '-'"></time></span></span>
                                </span>
                            </button></div>
                        </template>
                        <p x-show="!(workgroupDetail.workstations || []).length && !workgroupListLoading" class="ed-empty" x-text="workgroupListSearch.trim() || workgroupListStatus !== 'all' ? @js(__('No workstations match these filters.')) : @js(__('No workstations are registered in this workgroup.'))"></p>
                        <div x-show="workgroupWorkstationsMeta.hasMore" class="ed-list-more"><button type="button" @click="loadMoreWorkgroupWorkstations()" :disabled="workgroupWorkstationsLoadingMore" x-text="workgroupWorkstationsLoadingMore ? @js(__('Loading...')) : @js(__('Load more workstations'))"></button></div>
                    </div>
                </section>
            </div>
        </template>
    </div>
</template>
