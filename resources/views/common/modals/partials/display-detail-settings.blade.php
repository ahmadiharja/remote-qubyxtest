<form id="display-settings-form" class="dd-settings-form" novalidate @submit.prevent="if(hasUnsavedDisplaySettings() && !savingDisplaySettings) confirmSaveDisplaySettings()">
<section class="dd-alert" aria-label="Maximum luminance alert">
    <div class="dd-alert-heading"><h3>Maximum luminance alert</h3><details class="dd-alert-help"><summary aria-label="How this alert works"><i data-lucide="info" aria-hidden="true"></i></summary><div role="note"><p>Both options use this display’s numeric calibration target and measurement. A native or unavailable target cannot be assessed. No default limit is applied.</p><p>Changes apply to new measurements. Saving does not send emails for historical results.</p><p x-text="luminanceAlertAssessment()"></p></div></details></div>
        <div class="dd-alert-main"><p>Optional limit for this display only. Leave the value empty to disable this alert.</p>
        <fieldset :disabled="luminanceAlertLoading || savingDisplaySettings || luminanceAlertId===null || !displayDetail.permissions.edit">
            <label><span class="sr-only">Maximum deviation</span><input type="number" min="0" step="0.0001" :max="luminanceAlert.unit==='percent' ? 100 : 1000000" x-model="luminanceAlert.limit" placeholder="Not configured"></label>
            <label><span class="sr-only">Unit</span><select x-model="luminanceAlert.unit"><option value="">Choose a unit</option><option value="absolute">Absolute deviation (cd/m²)</option><option value="percent">Percentage of calibration target (%)</option></select></label>
        </fieldset></div>

        <div x-show="luminanceAlertError" role="alert" class="dd-alert-error"><p x-text="luminanceAlertError"></p><button x-show="luminanceAlertId===null && !luminanceAlertLoading" type="button" @click="loadLuminanceAlert(current.id)">Retry loading settings</button></div>
        <p x-show="luminanceAlertMessage" role="status" class="dd-alert-details" x-text="luminanceAlertMessage"></p>

</section>
<fieldset style="padding:0;margin:0;border:0;min-width:0" :disabled="savingDisplaySettings || !displayDetail.permissions.edit"><legend class="sr-only">{{ __('Display settings') }}</legend>

<section class="dd-form-section"><h3 class="dd-form-heading">{{ __('Display identity & Specifications') }}</h3>
<div class="dd-form-grid dd-settings-identity"><label class="dd-field" for="display-setting-manufacturer">
                <span class="dd-label">{{ __('Manufacturer') }}</span>
                <input id="display-setting-manufacturer" type="text" class="dd-control" x-model="displayForm.manufacturer" :title="displayForm.manufacturer">
            </label>
<label class="dd-field" for="display-setting-model">
                <span class="dd-label">{{ __('Model') }}</span>
                <input id="display-setting-model" type="text" class="dd-control" x-model="displayForm.model" :title="displayForm.model">
            </label>
<label class="dd-field display-settings-serial" for="display-setting-serial">
                <span class="dd-label">{{ __('Serial number') }}</span>
                <input id="display-setting-serial" type="text" class="dd-control" x-model="displayForm.serial" :title="displayForm.serial">
            </label></div>
<div class="dd-form-grid dd-specifications-grid"><label class="dd-field" for="display-setting-type">
                <span class="dd-label">{{ __('Display type') }}</span>
                <select id="display-setting-type" class="dd-control" x-model="displayForm.typeOfDisplay" aria-label="{{ __('Display type') }}">
                    <option value="">{{ __('Select display type') }}</option>
                    <template x-for="option in (displayDetail?.settingsOptions?.TypeOfDisplay || [])" :key="`display-type-${option.value}`">
                        <option :value="option.value" :selected="String(option.value) === String(displayForm.typeOfDisplay)" x-text="option.label"></option>
                    </template>
                </select>
            </label>
<label class="dd-field" for="display-setting-technology">
                <span class="dd-label">{{ __('Technology') }}</span>
                <select id="display-setting-technology" class="dd-control" x-model="displayForm.displayTechnology" aria-label="{{ __('Display technology') }}">
                    <option value="">{{ __('Select technology') }}</option>
                    <template x-for="option in (displayDetail?.settingsOptions?.DisplayTechnology || [])" :key="`display-tech-${option.value}`">
                        <option :value="option.value" :selected="String(option.value) === String(displayForm.displayTechnology)" x-text="option.label"></option>
                    </template>
                </select>
            </label>
<label class="dd-field" for="display-setting-screen-size">
                <span class="dd-label">{{ __('Screen size') }}</span>
                <select id="display-setting-screen-size" class="dd-control" x-model="displayForm.screenSize" aria-label="{{ __('Screen size') }}">
                    <option value="">{{ __('Select size') }}</option>
                    <template x-for="option in (displayDetail?.settingsOptions?.ScreenSize || [])" :key="`display-screen-${option.value}`">
                        <option :value="option.value" :selected="String(option.value) === String(displayForm.screenSize)" x-text="option.label"></option>
                    </template>
                </select>
            </label><fieldset class="dd-field dd-resolution">
                <legend class="dd-label">{{ __('Resolution') }} <span class="dd-unit">(px)</span></legend>
                <div class="dd-resolution-pair">
                    <label for="display-setting-resolution-h">
                        <span class="sr-only">{{ __('Horizontal resolution') }}</span>
                        <input id="display-setting-resolution-h" type="text" inputmode="numeric" class="dd-control" x-model="displayForm.resolutionHorizontal" placeholder="{{ __('Width') }}">
                    </label>
                    <span class="dd-resolution-divider" aria-hidden="true">×</span>
                    <label for="display-setting-resolution-v">
                        <span class="sr-only">{{ __('Vertical resolution') }}</span>
                        <input id="display-setting-resolution-v" type="text" inputmode="numeric" class="dd-control" x-model="displayForm.resolutionVertical" placeholder="{{ __('Height') }}">
                    </label>
                </div>
            </fieldset></div></section>
<section class="dd-form-section"><div class="dd-calibration-grid"><div><h3 class="dd-form-heading">{{ __('Calibration') }}</h3><fieldset class="dd-checks">
                    <legend class="sr-only">{{ __('Calibration options') }}</legend>
                    <label class="dd-check" :class="{ 'is-selected': displayForm.exclude }">
                        <input type="checkbox" x-model="displayForm.exclude">
                        <span>{{ __('Exclude from calibration') }}</span>
                    </label>
                    <label class="dd-check" :class="{ 'is-selected': displayForm.graphicboardOnly }">
                        <input type="checkbox" :checked="displayForm.graphicboardOnly" @change="setDisplayGraphicboardOnly($event.target.checked)" :disabled="displayDetail.communicationMode?.graphicboard == null || (displayDetail.communicationMode.checked && !displayDetail.communicationMode.hardware.length)">
                        <span>{{ __('Graphicboard LUTs only') }}</span>
                    </label>
                    <p x-show="displayDetail.communicationMode?.graphicboard == null && !displayDetail.communicationMode?.hardware.length" class="text-xs text-slate-500">{{ __('No communication modes available for this display.') }}</p>
                    
                    <label class="dd-check" :class="{ 'is-selected': displayForm.internalSensor }">
                        <input type="checkbox" :checked="displayForm.internalSensor" @change="setDisplayInternalSensor($event.target.checked)" :disabled="!displayDetail.communicationMode?.hardware.length">
                        <span>{{ __('Internal sensor') }}</span>
                    </label>
                </fieldset></div><div class="dd-calibration-fields"><label class="dd-field" for="display-setting-lut">
                        <span class="dd-label">{{ __('Current LUT index') }}</span>
                        <select id="display-setting-lut" class="dd-control" x-model="displayForm.currentLut" aria-label="{{ __('Current LUT index') }}">
                            <option value="">{{ __('Select LUT index') }}</option>
                            <template x-for="option in (displayDetail?.settingsOptions?.lut_names || [])" :key="`display-lut-${option.value}`">
                                <option :value="option.value" :selected="String(option.value) === String(displayForm.currentLut)" x-text="option.label"></option>
                            </template>
                        </select>
                    </label>
<label class="dd-field" for="display-setting-backlight">
                        <span class="dd-label">{{ __('Backlight stabilization') }}</span>
                        <select id="display-setting-backlight" class="dd-control" x-model="displayForm.backlightStabilization" aria-label="{{ __('Backlight stabilization') }}">
                            <option value="">{{ __('Select stabilization') }}</option>
                            <template x-for="option in (displayDetail?.settingsOptions?.BacklightStabilization || [])" :key="`display-backlight-${option.value}`">
                                <option :value="option.value" :selected="String(option.value) === String(displayForm.backlightStabilization)" x-text="option.label"></option>
                            </template>
                        </select>
                    </label><label class="dd-field" x-show="displayDetail.communicationMode?.hardware.length">
                        <span class="dd-label">{{ __('Display communication mode') }}</span>
                        <select x-model="displayForm.hardwareCommunicationMode" class="dd-control" :disabled="displayForm.graphicboardOnly">
                            <option value="" x-text="displayForm.graphicboardOnly ? @js(__('Graphicboard LUTs only')) : @js(__('Select a mode'))"></option>
                            <template x-for="mode in displayDetail.communicationMode?.hardware || []" :key="mode.value">
                                <option :value="mode.value" :selected="mode.value === displayForm.hardwareCommunicationMode" x-text="mode.label"></option>
                            </template>
                        </select>
                    </label></div></div></section>
<section class="dd-form-section"><h3 class="dd-form-heading">{{ __('Asset information') }}</h3><div class="dd-asset-row"><label class="dd-field" for="display-setting-inventory">
                        <span class="dd-label">{{ __('Inventory number') }}</span>
                        <input id="display-setting-inventory" type="text" class="dd-control" x-model="displayForm.inventoryNumber" :title="displayForm.inventoryNumber">
                    </label>
<label class="dd-field" for="display-setting-installation">
                        <span class="dd-label">{{ __('Installation date') }}</span>
                        <span class="asset-date-control" :class="{ 'is-empty': !displayForm.installationDate }">
                            <input id="display-setting-installation" type="date" class="dd-control" x-model="displayForm.installationDate">
                            <span aria-hidden="true" x-cloak x-show="!displayForm.installationDate">{{ __('Choose date') }}</span>
                        </span>
                    </label></div>
<section class="dd-asset-section"><h4>{{ __('Dates') }}</h4><div class="dd-asset-row"><label class="dd-field" for="display-setting-purchase">
                        <span class="dd-label">{{ __('Purchase date') }}</span>
                        <span class="asset-date-control" :class="{ 'is-empty': !financialForm.purchaseDate }">
                            <input id="display-setting-purchase" type="date" class="dd-control" x-model="financialForm.purchaseDate">
                            <span aria-hidden="true" x-cloak x-show="!financialForm.purchaseDate">{{ __('Choose date') }}</span>
                        </span>
                    </label>
<label class="dd-field" for="display-setting-replacement">
                        <span class="dd-label">{{ __('Expected replacement date') }}</span>
                        <span class="asset-date-control" :class="{ 'is-empty': !financialForm.expectedReplacementDate }">
                            <input id="display-setting-replacement" type="date" class="dd-control" x-model="financialForm.expectedReplacementDate">
                            <span aria-hidden="true" x-cloak x-show="!financialForm.expectedReplacementDate">{{ __('Choose date') }}</span>
                        </span>
                    </label></div></section>
<section class="dd-asset-section dd-values-section"><h4>{{ __('Asset values') }}</h4><div class="dd-asset-values"><p id="display-settings-currency-help" class="display-settings-help" style="grid-column:1/-1;font-size:10.8px;margin:0 0 4px" x-text="displayDetail?.assetCurrency?.currency ? ('Currency: ' + displayDetail.assetCurrency.currency + (displayDetail.assetCurrency.recorded_currency ? ' · Recorded on this asset' : ' · Facility default')) : 'Set the default asset currency in Facility settings before entering monetary values.'"></p><label class="dd-field" for="display-setting-initial-value">
                        <span class="dd-label">{{ __('Initial value') }}</span>
                        <input id="display-setting-initial-value" type="text" inputmode="decimal" class="dd-control" x-model="financialForm.initialValue" aria-describedby="display-settings-currency-help">
                    </label>
<label class="dd-field" for="display-setting-current-value">
                        <span class="dd-label">{{ __('Current value') }}</span>
                        <input id="display-setting-current-value" type="text" inputmode="decimal" class="dd-control" x-model="financialForm.currentValue" aria-describedby="display-settings-currency-help">
                    </label>
<label class="dd-field" for="display-setting-expected-value">
                        <span class="dd-label">{{ __('Expected value') }}</span>
                        <input id="display-setting-expected-value" type="text" inputmode="decimal" class="dd-control" x-model="financialForm.expectedValue" aria-describedby="display-settings-currency-help">
                    </label></div></section>
<section class="dd-asset-section"><h4>{{ __('Depreciation') }}</h4><div class="dd-asset-row"><label class="dd-field" for="display-setting-annual-value">
                        <span class="dd-label">{{ __('Annual amount') }} <span class="dd-unit">/ {{ __('year') }}</span></span>
                        <input id="display-setting-annual-value" type="text" inputmode="decimal" class="dd-control" x-model="financialForm.annualStraightLine" aria-describedby="display-settings-currency-help">
                    </label>
<label class="dd-field" for="display-setting-monthly-value">
                        <span class="dd-label">{{ __('Monthly amount') }} <span class="dd-unit">/ {{ __('month') }}</span></span>
                        <input id="display-setting-monthly-value" type="text" inputmode="decimal" class="dd-control" x-model="financialForm.monthlyStraightLine" aria-describedby="display-settings-currency-help">
                    </label></div></section>
</section>
@if(session('platform', 'perfectlum') === 'perfectlum' && in_array(session('role'), ['super', 'admin'], true))
<details class="dd-form-section" x-show="displayDetail.permissions.edit"
         x-data="{ firmware: null, loading: false, failed: false }"
         @toggle="if ($el.open) loadDisplayFirmware($data)">
    <summary class="cursor-pointer font-semibold">{{ __('Firmware updates') }}</summary>
    <div class="dd-form-grid mt-2">
        <span x-show="loading" role="status">{{ __('Checking for firmware…') }}</span>
        <span x-show="failed" role="alert">{{ __('Unable to check firmware. Reopen this section to retry.') }}</span>
        <span x-show="firmware && !firmware.url">{{ __('No firmware available for this model.') }}</span>
        <a x-show="firmware?.url" :href="firmware?.url" target="_blank" rel="noopener" download class="underline">
            {{ __('Download') }} <span x-text="firmware?.name"></span>
        </a>
        @if(session('role') === 'super')
            <label class="dd-field">
                <span class="dd-label">{{ __('Firmware package for this model') }}</span>
                <input id="display-setting-firmware" class="dd-control" type="file" accept=".bin,.hex,.fw,.zip,.pkg,.rom,.img"
                       @change="displayFirmwareFile = $event.target.files[0] || null">
            </label>
        @endif
    </div>
</details>
@endif
</fieldset></form>
