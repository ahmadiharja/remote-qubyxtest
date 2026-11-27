<div class="calibration-table-toolbar">
    <div class="calibration-table-search-wrap">
        <input type="text" id="gridjs-custom-search" placeholder="{{ __('Search calibration jobs...') }}" class="calibration-table-search transition-all placeholder-gray-400">
        <button type="button" id="calibration-table-search-clear" class="calibration-table-search-clear" aria-label="{{ __('Clear search') }}" hidden>
            <i data-lucide="x" class="h-4 w-4"></i>
        </button>
    </div>
    <div class="calibration-table-toolbar-side">
        <a class="sync-text-link" href="{{ route('displays.scheduler') }}">Manage schedules →</a>
        <div id="calibration-table-meta" class="text-[12px] font-semibold text-slate-500"></div>
    </div>
</div>
