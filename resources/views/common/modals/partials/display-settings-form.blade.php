<form id="display-settings-form" x-show="activeDisplayTab === 'settings' && isEditingDisplaySettings" x-cloak
    class="hierarchy-settings-form hierarchy-display-settings display-settings-editor" novalidate
    @submit.prevent="if (hasUnsavedDisplaySettings() && !savingDisplaySettings) confirmSaveDisplaySettings()">
    <section class="display-settings-section" aria-labelledby="display-identity-heading">
        <h5 id="display-identity-heading" class="display-settings-heading"><i data-lucide="tag" aria-hidden="true"></i><span>{{ __('Display identity') }}</span></h5>
        <div class="display-settings-grid display-settings-identity-grid">
            <label class="display-settings-field" for="display-setting-manufacturer">
                <span class="display-settings-label">{{ __('Manufacturer') }}</span>
                <input id="display-setting-manufacturer" type="text" class="display-settings-control" x-model="displayForm.manufacturer" :title="displayForm.manufacturer">
            </label>
            <label class="display-settings-field" for="display-setting-model">
                <span class="display-settings-label">{{ __('Model') }}</span>
                <input id="display-setting-model" type="text" class="display-settings-control" x-model="displayForm.model" :title="displayForm.model">
            </label>
            <label class="display-settings-field display-settings-serial" for="display-setting-serial">
                <span class="display-settings-label">{{ __('Serial number') }}</span>
                <input id="display-setting-serial" type="text" class="display-settings-control" x-model="displayForm.serial" :title="displayForm.serial">
            </label>
        </div>
    </section>

    <section class="display-settings-section" aria-labelledby="display-specifications-heading">
        <h5 id="display-specifications-heading" class="display-settings-heading"><i data-lucide="settings" aria-hidden="true"></i><span>{{ __('Specifications') }}</span></h5>
        <div class="display-settings-grid display-settings-specifications-grid">
            <label class="display-settings-field" for="display-setting-type">
                <span class="display-settings-label">{{ __('Display type') }}</span>
                <select id="display-setting-type" class="display-settings-control" x-model="displayForm.typeOfDisplay" aria-label="{{ __('Display type') }}">
                    <option value="">{{ __('Select display type') }}</option>
                    <template x-for="option in (displayDetail?.settingsOptions?.TypeOfDisplay || [])" :key="`display-type-${option.value}`">
                        <option :value="option.value" :selected="String(option.value) === String(displayForm.typeOfDisplay)" x-text="option.label"></option>
                    </template>
                </select>
            </label>
            <label class="display-settings-field" for="display-setting-technology">
                <span class="display-settings-label">{{ __('Technology') }}</span>
                <select id="display-setting-technology" class="display-settings-control" x-model="displayForm.displayTechnology" aria-label="{{ __('Display technology') }}">
                    <option value="">{{ __('Select technology') }}</option>
                    <template x-for="option in (displayDetail?.settingsOptions?.DisplayTechnology || [])" :key="`display-tech-${option.value}`">
                        <option :value="option.value" :selected="String(option.value) === String(displayForm.displayTechnology)" x-text="option.label"></option>
                    </template>
                </select>
            </label>
            <label class="display-settings-field" for="display-setting-screen-size">
                <span class="display-settings-label">{{ __('Screen size') }}</span>
                <select id="display-setting-screen-size" class="display-settings-control" x-model="displayForm.screenSize" aria-label="{{ __('Screen size') }}">
                    <option value="">{{ __('Select size') }}</option>
                    <template x-for="option in (displayDetail?.settingsOptions?.ScreenSize || [])" :key="`display-screen-${option.value}`">
                        <option :value="option.value" :selected="String(option.value) === String(displayForm.screenSize)" x-text="option.label"></option>
                    </template>
                </select>
            </label>
            <fieldset class="display-settings-field display-settings-resolution">
                <legend class="display-settings-label">{{ __('Resolution') }} <span class="display-settings-unit">(px)</span></legend>
                <div class="display-settings-resolution-pair">
                    <label for="display-setting-resolution-h">
                        <span class="sr-only">{{ __('Horizontal resolution') }}</span>
                        <input id="display-setting-resolution-h" type="text" inputmode="numeric" class="display-settings-control" x-model="displayForm.resolutionHorizontal" placeholder="{{ __('Width') }}">
                    </label>
                    <span class="display-settings-resolution-divider" aria-hidden="true">×</span>
                    <label for="display-setting-resolution-v">
                        <span class="sr-only">{{ __('Vertical resolution') }}</span>
                        <input id="display-setting-resolution-v" type="text" inputmode="numeric" class="display-settings-control" x-model="displayForm.resolutionVertical" placeholder="{{ __('Height') }}">
                    </label>
                </div>
            </fieldset>
        </div>
    </section>

    <section class="display-settings-section" aria-labelledby="display-calibration-heading">
        <h5 id="display-calibration-heading" class="display-settings-heading"><i data-lucide="sliders-horizontal" aria-hidden="true"></i><span>{{ __('Calibration & asset') }}</span></h5>
        <div class="display-settings-panel-grid display-settings-configuration-panels">
            <div class="display-settings-subpanel" role="group" aria-labelledby="display-calibration-options-heading">
                <h6 id="display-calibration-options-heading" class="display-settings-group-heading">{{ __('Calibration options') }}</h6>
                <fieldset class="display-settings-checks">
                    <legend class="sr-only">{{ __('Calibration options') }}</legend>
                    <label class="display-settings-check" :class="{ 'is-selected': displayForm.exclude }">
                        <input type="checkbox" x-model="displayForm.exclude">
                        <span>{{ __('Exclude from calibration') }}</span>
                    </label>
                    <label class="display-settings-check" :class="{ 'is-selected': displayForm.graphicboardOnly }">
                        <input type="checkbox" :checked="displayForm.graphicboardOnly" @change="setDisplayGraphicboardOnly($event.target.checked)" :disabled="displayDetail.communicationMode?.graphicboard == null || (displayDetail.communicationMode.checked && !displayDetail.communicationMode.hardware.length)">
                        <span>{{ __('Graphicboard LUTs only') }}</span>
                    </label>
                    <p x-show="displayDetail.communicationMode?.graphicboard == null && !displayDetail.communicationMode?.hardware.length" class="text-xs text-slate-500">{{ __('No communication modes available for this display.') }}</p>
                    <label x-show="displayDetail.communicationMode?.hardware.length && !displayForm.graphicboardOnly" class="space-y-2">
                        <span class="block text-sm font-medium text-slate-600">{{ __('Display communication mode') }}</span>
                        <select x-model="displayForm.hardwareCommunicationMode" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm">
                            <option value="">{{ __('Select a mode') }}</option>
                            <template x-for="mode in displayDetail.communicationMode?.hardware || []" :key="mode.value">
                                <option :value="mode.value" :selected="mode.value === displayForm.hardwareCommunicationMode" x-text="mode.label"></option>
                            </template>
                        </select>
                    </label>
                    <label class="display-settings-check" :class="{ 'is-selected': displayForm.internalSensor }">
                        <input type="checkbox" :checked="displayForm.internalSensor" @change="setDisplayInternalSensor($event.target.checked)" :disabled="!displayDetail.communicationMode?.hardware.length">
                        <span>{{ __('Internal sensor') }}</span>
                    </label>
                </fieldset>
            </div>
            <div class="display-settings-subpanel" role="group" aria-labelledby="display-calibration-settings-heading">
                <h6 id="display-calibration-settings-heading" class="display-settings-group-heading">{{ __('Calibration settings') }}</h6>
                <div class="display-settings-grid display-settings-calibration-grid">
                    <label class="display-settings-field" for="display-setting-lut">
                        <span class="display-settings-label">{{ __('Current LUT index') }}</span>
                        <select id="display-setting-lut" class="display-settings-control" x-model="displayForm.currentLut" aria-label="{{ __('Current LUT index') }}">
                            <option value="">{{ __('Select LUT index') }}</option>
                            <template x-for="option in (displayDetail?.settingsOptions?.lut_names || [])" :key="`display-lut-${option.value}`">
                                <option :value="option.value" :selected="String(option.value) === String(displayForm.currentLut)" x-text="option.label"></option>
                            </template>
                        </select>
                    </label>
                    <label class="display-settings-field" for="display-setting-backlight">
                        <span class="display-settings-label">{{ __('Backlight stabilization') }}</span>
                        <select id="display-setting-backlight" class="display-settings-control" x-model="displayForm.backlightStabilization" aria-label="{{ __('Backlight stabilization') }}">
                            <option value="">{{ __('Select stabilization') }}</option>
                            <template x-for="option in (displayDetail?.settingsOptions?.BacklightStabilization || [])" :key="`display-backlight-${option.value}`">
                                <option :value="option.value" :selected="String(option.value) === String(displayForm.backlightStabilization)" x-text="option.label"></option>
                            </template>
                        </select>
                    </label>
                </div>
            </div>
            <div class="display-settings-subpanel" role="group" aria-labelledby="display-assets-heading">
                <h6 id="display-assets-heading" class="display-settings-group-heading">{{ __('Asset information') }}</h6>
                <div class="display-settings-grid display-settings-assets-grid">
                    <label class="display-settings-field" for="display-setting-inventory">
                        <span class="display-settings-label">{{ __('Inventory number') }}</span>
                        <input id="display-setting-inventory" type="text" class="display-settings-control" x-model="displayForm.inventoryNumber" :title="displayForm.inventoryNumber">
                    </label>
                    <label class="display-settings-field" for="display-setting-installation">
                        <span class="display-settings-label">{{ __('Installation date') }}</span>
                        <span class="asset-date-control" :class="{ 'is-empty': !displayForm.installationDate }">
                            <input id="display-setting-installation" type="date" class="display-settings-control" x-model="displayForm.installationDate">
                            <span aria-hidden="true" x-cloak x-show="!displayForm.installationDate">{{ __('Choose date') }}</span>
                        </span>
                    </label>
                </div>
            </div>
        </div>
    </section>

    <section class="display-settings-section display-settings-financial-section" aria-labelledby="display-financial-heading">
        <div class="display-settings-financial-header">
            <h5 id="display-financial-heading" class="display-settings-heading"><i data-lucide="circle-dollar-sign" aria-hidden="true"></i><span>{{ __('Financial details') }}</span><span class="display-settings-optional">{{ __('Optional') }}</span></h5>
            <p id="display-settings-currency-help" class="display-settings-help" style="font-size:12px;margin:6px 0" x-text="displayDetail?.assetCurrency?.currency ? ('Currency: ' + displayDetail.assetCurrency.currency + (displayDetail.assetCurrency.recorded_currency ? ' · Recorded on this asset' : ' · Facility default')) : 'Set the default asset currency in Facility settings before entering monetary values.'"></p>
        </div>
        <div id="display-settings-financial-fields" class="display-settings-panel-grid display-settings-financial-panels" aria-describedby="display-settings-currency-help">
            <div class="display-settings-subpanel" role="group" aria-labelledby="display-financial-dates-heading">
                <h6 id="display-financial-dates-heading" class="display-settings-group-heading">{{ __('Dates') }}</h6>
                <div class="display-settings-grid display-settings-financial-grid">
                    <label class="display-settings-field" for="display-setting-purchase">
                        <span class="display-settings-label">{{ __('Purchase date') }}</span>
                        <span class="asset-date-control" :class="{ 'is-empty': !financialForm.purchaseDate }">
                            <input id="display-setting-purchase" type="date" class="display-settings-control" x-model="financialForm.purchaseDate">
                            <span aria-hidden="true" x-cloak x-show="!financialForm.purchaseDate">{{ __('Choose date') }}</span>
                        </span>
                    </label>
                    <label class="display-settings-field" for="display-setting-replacement">
                        <span class="display-settings-label">{{ __('Expected replacement date') }}</span>
                        <span class="asset-date-control" :class="{ 'is-empty': !financialForm.expectedReplacementDate }">
                            <input id="display-setting-replacement" type="date" class="display-settings-control" x-model="financialForm.expectedReplacementDate">
                            <span aria-hidden="true" x-cloak x-show="!financialForm.expectedReplacementDate">{{ __('Choose date') }}</span>
                        </span>
                    </label>
                </div>
            </div>
            <div class="display-settings-subpanel" role="group" aria-labelledby="display-financial-values-heading">
                <h6 id="display-financial-values-heading" class="display-settings-group-heading">{{ __('Asset values') }}</h6>
                <div class="display-settings-grid display-settings-values-grid">
                    <label class="display-settings-field" for="display-setting-initial-value">
                        <span class="display-settings-label">{{ __('Initial value') }}</span>
                        <input id="display-setting-initial-value" type="text" inputmode="decimal" class="display-settings-control" x-model="financialForm.initialValue" aria-describedby="display-settings-currency-help">
                    </label>
                    <label class="display-settings-field" for="display-setting-current-value">
                        <span class="display-settings-label">{{ __('Current value') }}</span>
                        <input id="display-setting-current-value" type="text" inputmode="decimal" class="display-settings-control" x-model="financialForm.currentValue" aria-describedby="display-settings-currency-help">
                    </label>
                    <label class="display-settings-field" for="display-setting-expected-value">
                        <span class="display-settings-label">{{ __('Expected value') }}</span>
                        <input id="display-setting-expected-value" type="text" inputmode="decimal" class="display-settings-control" x-model="financialForm.expectedValue" aria-describedby="display-settings-currency-help">
                    </label>
                </div>
            </div>
            <div class="display-settings-subpanel" role="group" aria-labelledby="display-financial-depreciation-heading">
                <h6 id="display-financial-depreciation-heading" class="display-settings-group-heading">{{ __('Depreciation') }}</h6>
                <div class="display-settings-grid display-settings-financial-grid">
                    <label class="display-settings-field" for="display-setting-annual-value">
                        <span class="display-settings-label">{{ __('Annual amount') }} <span class="display-settings-unit">/ {{ __('year') }}</span></span>
                        <input id="display-setting-annual-value" type="text" inputmode="decimal" class="display-settings-control" x-model="financialForm.annualStraightLine" aria-describedby="display-settings-currency-help">
                    </label>
                    <label class="display-settings-field" for="display-setting-monthly-value">
                        <span class="display-settings-label">{{ __('Monthly amount') }} <span class="display-settings-unit">/ {{ __('month') }}</span></span>
                        <input id="display-setting-monthly-value" type="text" inputmode="decimal" class="display-settings-control" x-model="financialForm.monthlyStraightLine" aria-describedby="display-settings-currency-help">
                    </label>
                </div>
            </div>
        </div>
    </section>
</form>
