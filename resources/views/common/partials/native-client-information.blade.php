<section data-client-information class="rounded-xl bg-white p-5 shadow-sm" aria-label="{{ __('Client & sync') }}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <h3 class="text-base font-semibold text-slate-900">{{ __('Client & sync') }}</h3>
        <span class="max-w-full break-words rounded-md bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700"
              x-text="[clientInfo?.application, clientInfo?.version].filter(Boolean).join(' ') || @js(__('Version not reported'))"></span>
    </div>
    <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
        <div><dt class="text-xs text-slate-500">{{ __('Task mode') }}</dt><dd class="mt-1 break-words text-sm font-medium text-slate-900" x-text="clientInfo?.runMode || @js(__('Not reported'))"></dd></div>
        <div><dt class="text-xs text-slate-500">{{ __('Sync interval') }}</dt><dd class="mt-1 text-sm font-medium text-slate-900" x-text="clientInfo?.intervalMinutes ? `${clientInfo.intervalMinutes} min` : @js(__('Not reported'))"></dd></div>
        <div><dt class="text-xs text-slate-500">{{ __('Server last contact') }}</dt><dd class="mt-1 text-sm font-medium tabular-nums text-slate-900" x-text="clientInfo?.serverContact || @js(__('Not yet received'))"></dd><dd class="mt-1 text-xs text-slate-500" x-text="clientInfo?.contactAge || ''"></dd></div>
        <div><dt class="text-xs text-slate-500">{{ __('Client last sync') }}</dt><dd class="mt-1 text-sm font-medium tabular-nums text-slate-900" x-text="clientInfo?.clientSync || @js(__('Not reported'))"></dd></div>
    </dl>
    <p class="mt-4 text-xs leading-5 text-slate-500"><span x-text="clientInfo?.timezone || 'UTC'"></span> · {{ __('Client last sync uses the time reported by the PC.') }}</p>
    <details class="client-capabilities">
        <summary>Task catalog <span x-text="clientInfo?.reportedTasks?.length ? ` · ${clientInfo.reportedTasks.length} reported` : ' · Not reported'"></span></summary>
        <p class="sync-help">Task types advertised by this workstation. Availability also depends on the selected display and your permissions.</p>
        <ul class="client-task-catalog"><template x-for="(task, index) in (clientInfo?.reportedTasks || [])" :key="index"><li x-text="task"></li></template></ul>
    </details>
    <template x-if="clientInfo?.luminanceLimits">
        <details class="mt-3 border-t border-slate-100 pt-3">
            <summary class="cursor-pointer text-sm font-medium text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-sky-500">{{ __('Luminance configuration limits') }}</summary>
            <p class="mt-2 text-sm tabular-nums text-slate-800" x-text="`${clientInfo.luminanceLimits.min} – ${clientInfo.luminanceLimits.max}`"></p>
            <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('Limits reported by the client application. These are not measured display luminance values.') }}</p>
        </details>
    </template>
</section>
