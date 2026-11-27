(() => {
    function mount() {
        for (const template of document.querySelectorAll('template[data-workstation-editor-template]')) {
            if (!document.querySelector('[data-workstation-editor]')) document.body.appendChild(template.content);
            template.remove();
        }
    }
    mount();
    if (window.PerfectlumWorkstationEditor) return;
    let active = false, generation = 0, returnFocus = null, text = {}, els = {};
    let state = {edit:{}};
    const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const tabs = ['workstation-detail', 'application', 'location', 'other'];
    const tokenCurrent = token => active && token === generation;
    const visible = element => element.getClientRects().length > 0;

    function boolValue(value) {
        return value === true || value === 'true' || value === 1 || value === '1';
    }

    function applicationOptionDisplayLabel(name, value) {
        const raw = String(value ?? '').trim();
        const normalized = raw.toLowerCase().replace(/\s+/g, '');

        if (name === 'LumUnits') {
            if (['cd/m²', 'cd/m2', 'cd/m^2', 'cdm2', 'cd'].includes(normalized) || raw === 'cd/m²') {
                return 'cd/m²';
            }
            if (normalized === 'fl') {
                return 'fL';
            }
        }

        if (name === 'AmbientStable') {
            if (['1', 'true', 'yes'].includes(normalized)) {
                return 'Yes';
            }
            if (['0', 'false', 'no'].includes(normalized)) {
                return 'No';
            }
        }

        return raw;
    }

    function parseOptionList(raw, preferredOrder = [], fieldName = '') {
        let parsed = raw;
        if (typeof parsed === 'string') {
            try {
                parsed = JSON.parse(parsed);
            } catch (error) {
                parsed = [];
            }
        }

        let options = [];
        if (Array.isArray(parsed)) {
            options = parsed.map((item) => ({
                value: String(item.key ?? item.id ?? item.value ?? item),
                label: applicationOptionDisplayLabel(fieldName, String(item.label ?? item.name ?? item.value ?? item)),
            }));
        } else if (parsed && typeof parsed === 'object') {
            options = Object.entries(parsed).map(([value, label]) => ({
                value: String(value),
                label: applicationOptionDisplayLabel(fieldName, String(label)),
            }));
        }

        options.sort((a, b) => a.label.localeCompare(b.label, undefined, { sensitivity: 'base' }));

        if (preferredOrder.length) {
            options.sort((a, b) => {
                const aIndex = preferredOrder.indexOf(a.value);
                const bIndex = preferredOrder.indexOf(b.value);
                if (aIndex !== -1 || bIndex !== -1) {
                    return (aIndex === -1 ? 999 : aIndex) - (bIndex === -1 ? 999 : bIndex);
                }
                return a.label.localeCompare(b.label, undefined, { sensitivity: 'base' });
            });
        }

        return options;
    }

    function inputValue(name, fallback = '') {
        return Perfectlum.escapeHtml(String(state.edit.settings?.[name] ?? fallback ?? ''));
    }

    function checkedAttr(name) {
        return boolValue(state.edit.settings?.[name]) ? 'checked' : '';
    }

    function isValidEmail(value) {
        const email = String(value ?? '').trim();
        if (!email) return true;
        return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email);
    }

    function isValidPhone(value) {
        const phone = String(value ?? '').trim();
        if (!phone) return true;
        return /^\d{1,15}$/.test(phone);
    }

    function locationValidationErrors() {
        const errors = {};
        if (!isValidEmail(state.edit.settings?.ResponsiblePersonEmail)) {
            errors.ResponsiblePersonEmail = text.invalidEmail;
        }
        if (!isValidPhone(state.edit.settings?.ResponsiblePersonPhoneNumber)) {
            errors.ResponsiblePersonPhoneNumber = text.invalidPhone;
        }
        return errors;
    }

    function locationFieldError(name) {
        return state.edit.tab === 'location' ? (locationValidationErrors()[name] || '') : '';
    }

    function validationClass(name) {
        return locationFieldError(name) ? 'border-rose-300 bg-rose-50 focus:border-rose-400 focus:ring-rose-200' : 'border-slate-200 focus:border-sky-500 focus:ring-sky-500/20';
    }

    function selectOptionsHtml(name, placeholder = 'Select an option', preferredOrder = []) {
        const current = String(state.edit.settings?.[name] ?? '');
        const options = parseOptionList(state.edit.options?.[name], preferredOrder, name);
        const hasCurrentOption = options.some((option) => option.value === current);
        const placeholderOption = `<option value="">${Perfectlum.escapeHtml(placeholder)}</option>`;
        return placeholderOption + options.map((option) => `
            <option value="${Perfectlum.escapeHtml(option.value)}" ${option.value === current ? 'selected' : ''}>
                ${Perfectlum.escapeHtml(option.label)}
            </option>
        `).join('') + (current && !hasCurrentOption ? `
            <option value="${Perfectlum.escapeHtml(current)}" selected>${Perfectlum.escapeHtml(applicationOptionDisplayLabel(name, current))}</option>
        ` : '');
    }

    function renderWorkstationDetailTab() {
        const canChangeWorkgroup = !!state.edit.meta?.permissions?.changeWorkgroup;
        return `
            <div class="ws-editor-fields ws-editor-detail">
                <label class="ws-editor-field">
                    <span>${Perfectlum.escapeHtml(text.workstationName)}</span>
                    <input name="name" value="${inputValue('name', state.edit.meta?.name || '')}" type="text">
                </label>
                <label class="ws-editor-field">
                    <span>${Perfectlum.escapeHtml(text.workgroup)}</span>
                    <select name="workgroup_id" ${canChangeWorkgroup ? '' : 'disabled'}>
                        ${selectOptionsHtml('workgroup_id', text.selectWorkgroup)}
                    </select>
                    ${canChangeWorkgroup ? '' : `<span class="ws-editor-help">${Perfectlum.escapeHtml(text.onlySuperUsersCanChangeWorkgroup)}</span>`}
                </label>
            </div>
        `;
    }

    function renderApplicationTab() {
        return `
            <div class="ws-editor-fields ws-editor-application">
                <div class="ws-editor-grid">
                    <label class="ws-editor-field">
                        <span>${Perfectlum.escapeHtml(text.language)}</span>
                        <select name="Language">${selectOptionsHtml('Language', text.selectLanguage)}</select>
                    </label>
                    <label class="ws-editor-field">
                        <span>${Perfectlum.escapeHtml(text.reminderInterval)}*</span>
                        <select name="RemindMinutes" title="${Perfectlum.escapeHtml(state.edit.settings.UseScheduler ? text.schedulerAppliedOnNextSync : text.reminderRequiresScheduler)}" ${state.edit.settings.UseScheduler ? '' : 'disabled'}>
                            ${selectOptionsHtml('RemindMinutes', text.selectReminderInterval)}
                        </select>
                    </label>
                    <label class="ws-editor-field">
                        <span>${Perfectlum.escapeHtml(text.unitsOfLength)}</span>
                        <select name="units">${selectOptionsHtml('units', text.selectLengthUnit)}</select>
                    </label>
                    <label class="ws-editor-field">
                        <span>${Perfectlum.escapeHtml(text.unitsOfLuminance)}</span>
                        <select name="LumUnits">${selectOptionsHtml('LumUnits', text.selectLuminanceUnit)}</select>
                    </label>
                    <label class="ws-editor-field">
                        <span>${Perfectlum.escapeHtml(text.veilingLuminance)}</span>
                        <input name="AmbientLight" value="${inputValue('AmbientLight')}" type="text">
                    </label>
                    <label class="ws-editor-field">
                        <span>${Perfectlum.escapeHtml(text.ambientConditionsStable)}</span>
                        <select name="AmbientStable">${selectOptionsHtml('AmbientStable', text.selectValue, ['no', 'yes', '0', '1'])}</select>
                    </label>
                </div>
                <div class="ws-editor-checks">
                    <label class="ws-editor-check">
                        <input name="UseScheduler" type="checkbox" ${checkedAttr('UseScheduler')}>
                        <span>${Perfectlum.escapeHtml(text.enableScheduler)}</span>
                    </label>
                    <label class="ws-editor-check">
                        <input name="AutoSwitchOffDisplay" type="checkbox" ${checkedAttr('AutoSwitchOffDisplay')}>
                        <span>${Perfectlum.escapeHtml(text.autoSwitchOffDisplayDuringAmbientTest)}</span>
                    </label>
                    <div class="ws-editor-check ws-editor-energy">
                        <label class="ws-editor-energy-label">
                            <input name="PutDisplaysToEnergySaveMode" type="checkbox" ${checkedAttr('PutDisplaysToEnergySaveMode')}>
                            <span>${Perfectlum.escapeHtml(text.enableDisplayEnergySaveMode)}*</span>
                        </label>
                        ${state.edit.settings.PutDisplaysToEnergySaveMode ? `
                            <div class="ws-editor-energy-times">
                                <label><span>${Perfectlum.escapeHtml(text.energySaveStart)}</span><input name="StartEnergySaveMode" value="${inputValue('StartEnergySaveMode')}" type="text"></label>
                                <label><span>${Perfectlum.escapeHtml(text.energySaveEnd)}</span><input name="EndEnergySaveMode" value="${inputValue('EndEnergySaveMode')}" type="text"></label>
                            </div>
                        ` : ''}
                    </div>
                </div>
                <p class="ws-editor-footnote">*${Perfectlum.escapeHtml(text.schedulerAppliedOnNextSync)}</p>
            </div>
        `;
    }

    function renderOtherTab() {
        return `
            <div class="ws-editor-fields ws-editor-other">
                <div class="ws-editor-grid">
                    <label class="ws-editor-field">
                        <span>${Perfectlum.escapeHtml(text.databaseSynchronizationInterval)}</span>
                        <select name="DataBaseSynchronizationInterval">${selectOptionsHtml('DataBaseSynchronizationInterval', text.selectSyncInterval)}</select>
                    </label>
                    <label class="ws-editor-field">
                        <span>${Perfectlum.escapeHtml(text.backupPeriod)}</span>
                        <select name="backupPeriod">${selectOptionsHtml('backupPeriod', text.selectBackupPeriod)}</select>
                    </label>
                </div>
                <label class="ws-editor-check ws-editor-auto-update">
                    <input name="UpdateSoftwareAutomaticaly" type="checkbox" ${checkedAttr('UpdateSoftwareAutomaticaly')}>
                    <span><strong>${Perfectlum.escapeHtml(text.updateSoftwareAutomatically)}</strong><span>${Perfectlum.escapeHtml(text.updateSoftwareAutomaticallyDescription)}</span></span>
                </label>
            </div>
        `;
    }

    function renderLocationTab() {
        return `
            <div class="ws-editor-fields ws-editor-location ws-editor-grid">
                <label class="ws-editor-field">
                    <span>${Perfectlum.escapeHtml(text.facilityLabel)}</span>
                    <input name="Facility" value="${inputValue('Facility')}" type="text">
                </label>
                <label class="ws-editor-field">
                    <span>${Perfectlum.escapeHtml(text.department)}</span>
                    <input name="Department" value="${inputValue('Department')}" type="text">
                </label>
                <label class="ws-editor-field">
                    <span>${Perfectlum.escapeHtml(text.room)}</span>
                    <input name="Room" value="${inputValue('Room')}" type="text">
                </label>
                <label class="ws-editor-field">
                    <span>${Perfectlum.escapeHtml(text.responsiblePerson)}</span>
                    <input name="ResponsiblePersonName" value="${inputValue('ResponsiblePersonName')}" type="text">
                </label>
                <label class="ws-editor-field">
                    <span>${Perfectlum.escapeHtml(text.address)}</span>
                    <input name="ResponsiblePersonAddress" value="${inputValue('ResponsiblePersonAddress')}" type="text">
                </label>
                <label class="ws-editor-field">
                    <span>${Perfectlum.escapeHtml(text.city)}</span>
                    <input name="ResponsiblePersonCity" value="${inputValue('ResponsiblePersonCity')}" type="text">
                </label>
                <label class="ws-editor-field">
                    <span>${Perfectlum.escapeHtml(text.email)}</span>
                    <input name="ResponsiblePersonEmail" value="${inputValue('ResponsiblePersonEmail')}" type="email" inputmode="email" autocomplete="email" class="${validationClass('ResponsiblePersonEmail')}">
                    ${locationFieldError('ResponsiblePersonEmail') ? `<span class="ws-editor-field-error">${Perfectlum.escapeHtml(locationFieldError('ResponsiblePersonEmail'))}</span>` : ''}
                </label>
                <label class="ws-editor-field">
                    <span>${Perfectlum.escapeHtml(text.phoneNumber)}</span>
                    <input name="ResponsiblePersonPhoneNumber" value="${inputValue('ResponsiblePersonPhoneNumber')}" type="tel" inputmode="numeric" maxlength="15" pattern="[0-9]{0,15}" class="${validationClass('ResponsiblePersonPhoneNumber')}">
                    ${locationFieldError('ResponsiblePersonPhoneNumber') ? `<span class="ws-editor-field-error">${Perfectlum.escapeHtml(locationFieldError('ResponsiblePersonPhoneNumber'))}</span>` : ''}
                </label>
            </div>
        `;
    }

    function captureEditFormState() {
        els.form.querySelectorAll('input[name]:not(:disabled),select[name]:not(:disabled),textarea[name]:not(:disabled)').forEach(input => {
            state.edit.settings[input.name] = input.type === 'checkbox' ? input.checked : input.value;
        });
    }

    function render() {
        const labels = [text.workstationDetail, text.application, text.location, text.other];
        els.modal.querySelector('.ws-editor-frame').dataset.wsActive = state.edit.tab;
        els.tabs.innerHTML = tabs.map((key,index) => `<button type="button" role="tab" id="ws-tab-${key}" aria-controls="workstation-editor-section" aria-selected="${state.edit.tab === key}" tabindex="${state.edit.tab === key ? 0 : -1}" data-ws-tab="${key}">${Perfectlum.escapeHtml(labels[index])}</button>`).join('');
        const renderers = {'workstation-detail':renderWorkstationDetailTab, application:renderApplicationTab, location:renderLocationTab, other:renderOtherTab};
        els.form.innerHTML = `<form id="workstation-quick-edit-form"><section id="workstation-editor-section" role="tabpanel" aria-labelledby="ws-tab-${state.edit.tab}">${renderers[state.edit.tab]()}</section></form>`;
        els.form.classList.remove('hidden');
        els.form.querySelectorAll('input[name],select[name],textarea[name]').forEach((input,index) => {
            input.id ||= `ws-field-${input.name}-${index}`;
            input.addEventListener(input.type === 'checkbox' || input.tagName === 'SELECT' ? 'change' : 'input', () => {
                if (input.name === 'ResponsiblePersonPhoneNumber') input.value = input.value.replace(/\D/g,'').slice(0,15);
                state.edit.settings[input.name] = input.type === 'checkbox' ? input.checked : input.value;
                state.edit.touched.add(input.name);
                if (['UseScheduler','PutDisplaysToEnergySaveMode'].includes(input.name)) { captureEditFormState(); render(); els.form.querySelector(`[name="${input.name}"]`)?.focus(); }
            });
        });
        els.form.querySelector('form').addEventListener('submit', save);
        window.lucide?.createIcons();
    }

    async function open(id, options = {}) {
        if (!Number.isInteger(Number(id)) || Number(id) <= 0 || state.edit.saving) return;
        mount();
        const modal = document.querySelector('[data-workstation-editor]');
        if (!modal) return;
        const token = ++generation;
        active = true;
        window.closeWorkstationPanel = close;
        returnFocus = document.activeElement;
        els = {modal, tabs:modal.querySelector('#workstation-edit-tabs'), form:modal.querySelector('#workstation-edit-form'), error:modal.querySelector('#workstation-edit-error'), loading:modal.querySelector('#workstation-edit-loading'), save:modal.querySelector('#workstation-edit-save'), title:modal.querySelector('#workstation-edit-title'), review:modal.querySelector('#workstation-conflict-review')};
        text = JSON.parse(modal.dataset.editorText);
        state.edit = {id:Number(id),tab:'workstation-detail',meta:null,settings:{},options:{},baseline:{},touched:new Set(),saving:false,optionsForOpen:options};
        els.title.textContent = text.updateWorkstationDetails;
        els.tabs.replaceChildren(); els.form.replaceChildren(); els.form.classList.add('hidden');
        els.error.textContent = ''; els.error.classList.add('hidden'); els.loading.classList.remove('hidden'); els.save.disabled = true;
        window.PreferenceConflictReview?.clear(els.review);
        modal.classList.remove('hidden');
        modal.querySelector('[data-workstation-editor-close]').focus();
        try {
            const [meta,payload] = await Promise.all([Perfectlum.request(`/api/workstation-modal/${id}`),Perfectlum.request(`/app-settings/ws-${id}`)]);
            if (!tokenCurrent(token)) return;
            if (!meta.permissions?.edit) throw new Error(text.unableToLoadWorkstationSettings);
            state.edit.meta = meta;
            state.edit.settings = {...payload.data,name:payload.data?.name ?? meta.name ?? '',workgroup_id:String(payload.data?.workgroup_id ?? meta.workgroup?.id ?? '')};
            for (const key of ['UseScheduler','UpdateSoftwareAutomaticaly','PutDisplaysToEnergySaveMode','AutoSwitchOffDisplay']) state.edit.settings[key] = boolValue(payload.data?.[key]);
            state.edit.options = payload.options || {};
            state.edit.baseline = {...state.edit.settings};
            render(); els.save.disabled = false;
            window.PreferenceConflictReview?.mount(els.review, Number(id), {hasUnsaved:()=>!!state.edit.touched.size,resolved:async()=>{if (tokenCurrent(token)) await open(Number(id),options);}});
        } catch (error) {
            if (tokenCurrent(token)) showError(error.message || text.unableToLoadWorkstationSettings);
        } finally { if (tokenCurrent(token)) els.loading.classList.add('hidden'); }
    }

    function showError(message) {
        els.error.textContent = message; els.error.classList.remove('hidden'); els.error.tabIndex=-1; els.error.focus();
    }

    async function save(event) {
        event.preventDefault();
        if (!active || state.edit.saving || !state.edit.meta?.permissions?.edit) return;
        captureEditFormState();
        const errors = locationValidationErrors();
        const relevant = Object.keys(errors).find(key => state.edit.touched.has(key));
        if (relevant) { showError(errors[relevant]); return; }
        const form = els.form.querySelector('form');
        if (!form.reportValidity()) return;
        const token = generation;
        state.edit.saving = true; els.save.disabled = true; els.save.textContent = text.saving;
        els.modal.querySelectorAll('[data-workstation-editor-close]').forEach(button=>button.disabled=true);
        els.error.classList.add('hidden');
        try {
            const patches = window.PerfectlumWorkstationPatch.build(state.edit.settings,state.edit.baseline,state.edit.touched,!!state.edit.meta.permissions.changeWorkgroup);
            for (const [section,patch] of Object.entries(patches)) {
                const data = new FormData(); data.append('_token',csrfToken());
                for (const [key,value] of Object.entries(patch)) data.append(key,value);
                await Perfectlum.postForm(`/app-settings/save/${section}/ws-${state.edit.id}`,data);
                if (!tokenCurrent(token)) return;
                // A later section failure must not resend fields already saved successfully.
                for (const key of Object.keys(patch)) if (key !== '_ambient_unit') state.edit.baseline[key] = state.edit.settings[key];
            }
            const savedId = state.edit.id;
            const onSaved = state.edit.optionsForOpen.onSaved;
            state.edit.saving=false; close();
            window.dispatchEvent(new CustomEvent('entity-profile-saved',{detail:{type:'workstation',id:savedId}}));
            onSaved?.(); window.notify?.('success',text.workstationSettingsSaved);
        } catch (error) {
            if (tokenCurrent(token)) showError(error.message || text.unableToSaveWorkstation);
        } finally {
            state.edit.saving=false;
            els.save.disabled=false; els.save.textContent=text.saveChanges;
            els.modal.querySelectorAll('[data-workstation-editor-close]').forEach(button=>button.disabled=false);
        }
    }

    function close() {
        if (!active || state.edit.saving) return;
        active=false; generation++;
        window.PreferenceConflictReview?.clear(els.review);
        els.modal.classList.add('hidden'); els.form.replaceChildren();
        returnFocus?.isConnected && returnFocus.focus();
    }

    document.addEventListener('click', event=>{
        if (!active) return;
        if (event.target === els.modal || event.target.closest('[data-workstation-editor-close]')?.closest('[data-workstation-editor]') === els.modal) { close(); return; }
        const button = event.target.closest('[data-ws-tab]');
        if (!button || !els.modal.contains(button) || state.edit.saving) return;
        captureEditFormState(); state.edit.tab=button.dataset.wsTab; render();
    });
    document.addEventListener('keydown',event=>{
        if (!active) return;
        if (event.key === 'Escape') {
            event.preventDefault(); event.stopImmediatePropagation();
            const select = els.modal.querySelector('.enterprise-select-trigger[aria-expanded="true"]');
            if (select) select.click();
            else close();
        } else if (event.target.matches('[data-ws-tab]') && ['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) {
            event.preventDefault();
            const current = tabs.indexOf(state.edit.tab);
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length-1 : (current + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
            captureEditFormState(); state.edit.tab=tabs[next]; render();
            els.tabs.querySelector(`[data-ws-tab="${state.edit.tab}"]`)?.focus();
        } else if (event.key === 'Tab') {
            const controls=[...els.modal.querySelectorAll('button:not(:disabled),input:not([type=hidden]):not(:disabled),select:not(:disabled),textarea:not(:disabled),a[href]')].filter(visible);
            const first=controls[0], last=controls.at(-1);
            if (event.shiftKey && (document.activeElement===first || !els.modal.contains(document.activeElement))) {event.preventDefault();last?.focus();}
            else if (!event.shiftKey && (document.activeElement===last || !els.modal.contains(document.activeElement))) {event.preventDefault();first?.focus();}
        }
    },true);
    window.PerfectlumWorkstationEditor={open,close};
})();
