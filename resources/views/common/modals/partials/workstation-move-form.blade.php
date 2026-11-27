<section id="workstation-move-form" aria-label="{{ __('Move Workstation') }}" x-show="showWorkstationHierarchyEdit" x-cloak class="workstation-move-form">
    <div data-pl-skeleton="list" role="status" aria-label="{{ __('Loading workgroups…') }}" x-show="workstationMoveLoading" x-cloak>{{ __('Loading workgroups…') }}</div>
    <p x-show="!workstationMoveLoading && !workstationMoveOptions.workgroups.length" role="status">{{ __('No other workgroups in this facility.') }}</p>
    <div x-show="!workstationMoveLoading && workstationMoveOptions.workgroups.length">
        <label for="workstation-move-target" class="workstation-move-label">{{ __('Destination workgroup') }}</label>
        <div @click.outside="closeInlineSelect()" @keydown.escape.stop="closeInlineSelect(); $refs.workstationMoveTarget.focus()">
            <button type="button" id="workstation-move-target" x-ref="workstationMoveTarget" aria-controls="workstation-move-options" :aria-expanded="isInlineSelectOpen('workstation-move-workgroups')" class="workstation-move-field" @click="toggleInlineSelect('workstation-move-workgroups')">
            <span class="truncate" x-text="workstationMoveForm.workgroupId ? selectedWorkstationWorkgroupName() : @js(__('Select workgroup'))"></span>
                <i data-lucide="chevron-down" class="h-4 w-4 shrink-0"></i>
            </button>
            <div id="workstation-move-options" x-show="isInlineSelectOpen('workstation-move-workgroups')" x-cloak class="workstation-move-options">
                <input x-ref="search-workstation-move-workgroups" x-model="workstationMoveSearch.workgroups" type="search" aria-label="{{ __('Search workgroups') }}" placeholder="{{ __('Search workgroups...') }}" class="workstation-move-field">
                <div class="workstation-move-results">
                    <template x-for="workgroup in filteredWorkstationMoveOptions('workgroups')" :key="workgroup.id">
                        <button type="button" :aria-pressed="workstationMoveForm.workgroupId === String(workgroup.id)" @click="workstationMoveForm.workgroupId = String(workgroup.id); closeInlineSelect(); $refs.workstationMoveTarget.focus()" x-text="workgroup.name"></button>
                    </template>
                    <p x-show="!filteredWorkstationMoveOptions('workgroups').length" role="status">{{ __('No matching workgroups.') }}</p>
                </div>
            </div>
        </div>
    </div>
    <div class="workstation-move-actions">
        <button type="button" class="workstation-move-button" @click="closeWorkstationHierarchyEdit()">{{ __('Cancel') }}</button>
        <button type="button" x-show="workstationMoveOptions.workgroups.length" x-ref="workstationMoveReview" :disabled="!workstationMoveForm.workgroupId || workstationMoveLoading" class="workstation-move-button is-primary" @click="confirmWorkstationMove()">{{ __('Review move') }}</button>
    </div>
</section>
