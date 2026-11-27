<section x-show="activeDisplayTab === 'settings'" x-cloak class="mb-6 rounded-[1.25rem] border border-gray-200 bg-white p-6 shadow-sm" aria-label="Maximum luminance alert">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h5 class="text-[11px] font-bold uppercase tracking-widest text-gray-600">Maximum luminance alert</h5>
            <p class="mt-2 text-sm text-slate-600">Optional limit for this display only. Leave the value empty to disable this alert.</p>
        </div>
        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Per display</span>
    </div>
    <form class="mt-5 space-y-4" @submit.prevent="saveLuminanceAlert()">
        <fieldset class="grid gap-4 md:grid-cols-2" :disabled="luminanceAlertLoading || luminanceAlertSaving || luminanceAlertId === null || !displayDetail?.permissions?.edit">
            <label class="block">
                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Maximum deviation</span>
                <input type="number" min="0" step="0.0001" :max="luminanceAlert.unit === 'percent' ? 100 : 1000000" x-model="luminanceAlert.limit" placeholder="Not configured" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 disabled:bg-slate-50">
            </label>
            <label class="block">
                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Unit</span>
                <select x-model="luminanceAlert.unit" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20 disabled:bg-slate-50">
                    <option value="">Choose a unit</option>
                    <option value="absolute">Absolute deviation (cd/m²)</option>
                    <option value="percent">Percentage of calibration target (%)</option>
                </select>
            </label>
        </fieldset>
        <details class="text-xs text-slate-500"><summary class="cursor-pointer">How this alert works</summary>        <p class="text-xs leading-5 text-slate-500">Both options use this display’s numeric calibration target and measurement. A native or unavailable target cannot be assessed. No default limit is applied.</p><p class="mt-2">Changes apply to new measurements. Saving does not send emails for historical results.</p></details>
        <p class="text-sm text-slate-600" x-show="!luminanceAlertError" x-text="luminanceAlertAssessment()" aria-live="polite"></p>
        <div x-show="luminanceAlertError" x-cloak role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <p x-text="luminanceAlertError"></p>
            <button x-show="luminanceAlertId === null && !luminanceAlertLoading" type="button" @click="loadLuminanceAlert($data.selectedId || $data.current?.id)" class="mt-2 font-semibold underline">Retry loading settings</button>
        </div>
        <p x-show="luminanceAlertMessage" x-cloak role="status" class="text-sm text-emerald-700" x-text="luminanceAlertMessage"></p>
        <div class="flex flex-wrap items-center justify-between gap-3" x-show="displayDetail?.permissions?.edit">

            <button type="submit" :disabled="luminanceAlertLoading || luminanceAlertSaving || luminanceAlertId === null" class="inline-flex items-center justify-center rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-sky-600 disabled:cursor-not-allowed disabled:opacity-60" x-text="luminanceAlertSaving ? 'Saving…' : 'Save luminance alert'">Save luminance alert</button>
        </div>
    </form>
</section>
