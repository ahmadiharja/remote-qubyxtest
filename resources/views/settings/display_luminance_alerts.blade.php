<div x-data="alertLuminanceSettings()" x-init="loadDisplays()" class="space-y-4">
    <section class="rounded-[1.25rem] border border-slate-200 bg-white p-5 shadow-sm" aria-label="Luminance per display">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-sky-500">Luminance per display</p>
        <h2 class="mt-1 text-[1.2rem] font-bold tracking-tight text-slate-900">Choose a display</h2>
        <p class="mt-1 text-sm leading-6 text-slate-500">Set an optional maximum luminance deviation in cd/m² or %. These are the same settings available in the display detail modal.</p>
        <form @submit.prevent="loadDisplays(1)" class="mt-4 flex flex-wrap items-end gap-3">
            <label class="block min-w-0 flex-1">
                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Search displays</span>
                <input type="search" x-model="displaySearch" maxlength="160" placeholder="Model, serial, workstation, workgroup or facility" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
            </label>
            <button type="submit" :disabled="displayListLoading" class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-60" x-text="displayListLoading ? 'Searching…' : 'Search'">Search</button>
        </form>
        <p x-show="displayListError" x-cloak role="alert" class="mt-3 text-sm text-rose-700" x-text="displayListError"></p>
        <label class="mt-4 block">
            <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Display</span>
            <select x-model="selectedId" @change="selectDisplay()" :disabled="displayListLoading || luminanceAlertSaving" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 disabled:bg-slate-50">
                <option value="">Select a display</option>
                <template x-for="row in displayOptions()" :key="row.id">
                    <option :value="String(row.id)" x-text="displayOptionLabel(row)"></option>
                </template>
            </select>
        </label>
        <div data-pl-skeleton="list" role="status" aria-label="Loading displays…" x-show="displayListLoading" x-cloak>Loading displays…</div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
            <p aria-live="polite" x-text="displayListLoading ? 'Loading displays…' : (displayTotal ? `${displayTotal} display(s) found. Page ${displayPage} of ${Math.ceil(displayTotal / displayPageSize)}.` : 'No displays found in your facility scope.')"></p>
            <div class="flex gap-2" x-show="displayTotal > displayPageSize">
                <button type="button" @click="loadDisplays(displayPage - 1)" :disabled="displayListLoading || displayPage <= 1" class="rounded-lg border border-slate-200 px-3 py-1.5 font-semibold disabled:opacity-40">Previous</button>
                <button type="button" @click="loadDisplays(displayPage + 1)" :disabled="displayListLoading || displayPage * displayPageSize >= displayTotal" class="rounded-lg border border-slate-200 px-3 py-1.5 font-semibold disabled:opacity-40">Next</button>
            </div>
        </div>
        <div x-show="selectedDisplay" x-cloak class="mt-4 rounded-xl border border-sky-100 bg-sky-50 px-4 py-3 text-sm">
            <p class="font-semibold text-slate-900" x-text="selectedDisplay?.name || ''"></p>
            <p class="mt-1 text-xs text-slate-600" x-text="selectedDisplay ? `${selectedDisplay.facility} / ${selectedDisplay.workgroup} / ${selectedDisplay.workstation} · Display #${selectedDisplay.id}` : ''"></p>
        </div>
    </section>
    <div x-show="selectedDisplay" x-cloak>
        @include('common.modals.display-luminance-alert')
    </div>
</div>
