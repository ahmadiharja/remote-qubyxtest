<div class="scheduler-table-toolbar">
    <input id="scheduler-table-search" type="text" class="scheduler-table-search transition-all placeholder-gray-400" placeholder="{{ __('Search scheduler tasks...') }}">
    <div class="scheduler-table-toolbar-side">
        <div class="scheduler-table-filters">
            @if(request('task_family','caltasks')!=='qatasks')
            <label><span class="sr-only">Schedule source</span><select id="scheduler-source-filter" class="scheduler-source-select"><option value="">All sources</option><option value="manual" @selected(request('task_source')==='manual')>Manual</option><option value="policy" @selected(request('task_source')==='policy')>Policy</option></select></label>
            @endif
            <label><span class="sr-only">Task view</span><select id="scheduler-status-filter" class="scheduler-source-select"><option value="all" @selected(request('status_scope','all')==='all')>All tasks</option><option value="active" @selected(request('status_scope')==='active')>Scheduled tasks</option><option value="completed" @selected(request('status_scope')==='completed')>Completed tasks</option></select></label>
            <div class="scheduler-table-scope-toggle" role="group" aria-label="{{ __('Due scope') }}">
                <button type="button" id="scheduler-scope-all" data-scheduler-scope="all" class="scheduler-table-scope-button is-active">{{ __('All') }}</button>
                <button type="button" id="scheduler-scope-due" data-scheduler-scope="due" class="scheduler-table-scope-button">{{ __('Due') }}</button>
            </div>
            <div class="scheduler-table-filter-picker">
                <select id="scheduler-table-task-type" class="hidden">
                    <option value="">{{ __('All task types') }}</option>
                    <option value="start-up">{{ __('Start-up') }}</option>
                    <option value="once">{{ __('Once') }}</option>
                    <option value="daily">{{ __('Daily') }}</option>
                    <option value="weekly">{{ __('Weekly') }}</option>
                    <option value="monthly">{{ __('Monthly') }}</option>
                    <option value="quarterly">{{ __('Quarterly') }}</option>
                    <option value="semiannually">{{ __('Semiannually') }}</option>
                    <option value="annually">{{ __('Annually') }}</option>
                </select>
                <button type="button" id="scheduler-task-type-trigger" class="scheduler-table-filter-trigger">
                    <span id="scheduler-task-type-label" class="scheduler-table-filter-trigger-label">{{ __('All task types') }}</span>
                    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
                </button>
                <div id="scheduler-task-type-panel" class="scheduler-table-filter-panel hidden">
                    <div id="scheduler-task-type-options" class="space-y-1"></div>
                </div>
            </div>
        </div>
        <div id="scheduler-table-meta" class="text-[12px] font-semibold text-slate-500"></div>
    </div>
</div>
