<div x-cloak x-show="isOpen && current.type === 'facility'" class="hierarchy-facility-overlay fixed inset-0 z-[9020] pointer-events-none">
    <section x-show="isOpen && current.type === 'facility'" x-transition.opacity.duration.160ms
        class="hierarchy-facility-panel entity-detail-panel ed-facility-panel" role="dialog" aria-modal="true" aria-labelledby="ed-facility-title" @click.stop>
        <header class="ed-facility-header">
            <img class="ed-facility-symbol" src="{{ asset('images/entity-details/facility-glass.webp') }}" alt="" width="105.631" height="96.23">
            <p class="ed-kicker">{{ __('Facility Details') }}</p>
            <h2 id="ed-facility-title" x-text="facilityDetail?.name || @js(__('Loading facility…'))"></h2>
            <div class="ed-header-actions">
                <button type="button" x-show="viewStack.length > 1" @click="popView()" aria-label="{{ __('Go Back') }}"><i data-lucide="arrow-left"></i></button>
                <button type="button" @click="close()" aria-label="{{ __('Close facility details') }}"><i data-lucide="x"></i></button>
            </div>
        </header>
        <div data-pl-skeleton="detail" role="status" aria-label="{{ __('Loading facility details...') }}" x-show="facilityLoading" x-cloak class="ed-state">{{ __('Loading facility details...') }}</div>
        <div x-show="!facilityLoading && facilityError" class="ed-state ed-error" role="alert" x-text="facilityError"></div>
        <template x-if="!facilityLoading && !facilityError && facilityDetail">
            <div class="ed-facility-content">
                <section class="ed-facility-workgroups">
                    <h3>{{ __('Registered Workgroups') }}</h3>
                    <div class="ed-list" role="list">
                        <template x-for="item in facilityDetail.workgroups" :key="`facility-workgroup-${item.id}`">
                            <div role="listitem"><button type="button" class="ed-workgroup-row" @click="pushView('workgroup', item.id)">
                                <img class="ed-workgroup-row-symbol" src="{{ asset('images/entity-details/workgroup-row-glass.webp') }}" alt="" width="35.578" height="31.641">
                                <span class="ed-row-copy"><strong x-text="item.name"></strong><small><span x-text="item.address || '-'"></span><span aria-hidden="true"> · </span><span x-text="item.phone || '-'"></span></small></span>
                                <i data-lucide="chevron-right"></i>
                            </button></div>
                        </template>
                        <p x-show="!(facilityDetail.workgroups || []).length" class="ed-empty">{{ __('No workgroups are registered in this facility.') }}</p>
                    </div>
                </section>
                <aside class="ed-facility-facts">
                    <dl>
                        <div><dt>{{ __('Description') }}</dt><dd x-text="facilityDetail.description || '-'"></dd></div>
                        <div><dt>{{ __('Location') }}</dt><dd x-text="facilityDetail.location || '-'"></dd></div>
                        <div><dt>{{ __('Timezone') }}</dt><dd x-text="facilityDetail.timezone || '-'"></dd></div>
                        <div><dt>{{ __('Default asset currency') }}</dt><dd x-text="facilityDetail.assetCurrency || 'Not configured'"></dd></div>
                    </dl>
                    <button type="button" x-show="facilityDetail.permissions?.edit" class="ed-configure" @click="editEntityProfile('facility', facilityDetail.id)"><i data-lucide="square-pen"></i>{{ __('Edit / Configure') }}</button>
                </aside>
            </div>
        </template>
    </section>
</div>
