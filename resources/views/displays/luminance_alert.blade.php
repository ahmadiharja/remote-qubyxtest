<section class="mt-6 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="luminance-alert-title">
    <h2 id="luminance-alert-title" class="text-lg font-semibold text-slate-900">Maximum luminance alert</h2>
    <p class="mt-2 text-sm text-slate-600">Optional limit for this display only. Leave the value empty to disable this alert. No limit is applied automatically.</p>
    <form id="luminance-alert-form" class="mt-4 grid gap-4 md:grid-cols-2">
        @csrf
        <label class="block">
            <span class="mb-2 block text-sm font-semibold">Maximum deviation</span>
            <input type="number" name="limit" id="luminance-limit" min="0" step="0.0001" max="1000000" placeholder="Not configured"
                class="h-11 w-full rounded-xl border border-slate-200 px-4" @disabled(!$canManageDisplaySettings)>
        </label>
        <label class="block">
            <span class="mb-2 block text-sm font-semibold">Unit</span>
            <select name="unit" id="luminance-unit" class="h-11 w-full rounded-xl border border-slate-200 px-4" @disabled(!$canManageDisplaySettings)>
                <option value="">Choose a unit</option>
                <option value="absolute">Absolute deviation (cd/m²)</option>
                <option value="percent">Percentage of calibration target (%)</option>
            </select>
        </label>
        <p class="text-sm text-slate-600 md:col-span-2">Both modes use the target and measurement in this display’s calibration or conformance report. A native or unavailable target cannot be assessed. Changes apply to new measurements and do not send emails for historical results.</p>
        <p id="luminance-alert-status" class="text-sm text-slate-600 md:col-span-2" aria-live="polite">Loading luminance alert settings…</p>
        @if($canManageDisplaySettings)
            <div class="md:col-span-2"><button type="submit" id="luminance-alert-save" class="rounded-xl bg-sky-500 px-4 py-2 text-sm font-semibold text-white">Save luminance alert</button></div>
        @endif
    </form>
</section>
