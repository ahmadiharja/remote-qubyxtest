(() => {
    // Keep one persistent editor pair outside content replaced by desktop navigation.
    // Both list pages and the lazy hierarchy endpoint can supply this template.
    function mountEditors() {
        let root = document.querySelector('[data-entity-editors-root]');
        if (!root) {
            root = document.createElement('div');
            root.setAttribute('data-entity-editors-root', '');
            document.body.appendChild(root);
        }
        document.querySelectorAll('template[data-entity-editor-template]').forEach(template => {
            template.content.querySelectorAll('[data-entity-editor]').forEach(editor => {
                const type = editor.dataset.entityEditor;
                if (['facility', 'workgroup'].includes(type) && !root.querySelector(`[data-entity-editor="${type}"]`)) {
                    root.appendChild(editor);
                }
            });
            template.remove();
        });
    }
    mountEditors();
    if (window.PerfectlumEntityEditor) return;
    let active = null, sequence = 0;
    const token = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const modalFor = type => document.querySelector(`[data-entity-editors-root] [data-entity-editor="${type}"]`);
    const visible = element => element.getClientRects().length > 0;

    function close(type) {
        if (!active || (type && active.type !== type) || active.saving) return;
        const previous = active;
        sequence++;
        active = null;
        previous.modal.classList.add('hidden');
        previous.modal.classList.remove('flex');
        previous.host.replaceChildren();
        previous.focus?.isConnected && previous.focus.focus();
    }

    function bindFacilityValidation(form) {
        const name = form.querySelector('[data-facility-name]');
        const description = form.querySelector('[data-facility-description]');
        const originalDescription = String(description?.defaultValue || '').trim();
        const validate = field => {
            const isName = field === name;
            const value = String(field?.value || '').trim();
            let message = '';
            if (isName) {
                if (!value) message = 'Facility Name is required.';
                else if (value.length > Number(form.dataset.nameMax || 100)) message = `Facility Name must not exceed ${form.dataset.nameMax || 100} characters.`;
                else if (!/^[A-Za-z0-9][A-Za-z0-9\s._,'()/-]*$/.test(value)) message = 'Facility Name may only contain letters, numbers, spaces, and basic punctuation.';
            } else if (value && value.length < Number(form.dataset.descriptionMin || 3) && value !== originalDescription) {
                message = `Description must contain at least ${form.dataset.descriptionMin || 3} characters when provided.`;
            }
            const help = form.querySelector(isName ? '[data-facility-name-message]' : '[data-facility-description-message]');
            if (help) { help.textContent = message; help.classList.toggle('hidden', !message); }
            field?.classList.toggle('workgroup-field-invalid', Boolean(message));
            field?.setAttribute('aria-invalid', String(Boolean(message)));
            return !message;
        };
        [name, description].filter(Boolean).forEach(field => {
            field.addEventListener('input', () => validate(field));
            field.addEventListener('blur', () => validate(field));
        });
        return () => {
            const checks = [name, description].filter(Boolean).map(field => [field, validate(field)]);
            checks.find(([, valid]) => !valid)?.[0].focus();
            return checks.every(([, valid]) => valid);
        };
    }

    async function open(type, id, options = {}) {
        if (!['facility', 'workgroup'].includes(type) || !Number.isInteger(Number(id)) || Number(id) < 0) return;
        if (active?.saving) return;
        close();
        const modal = modalFor(type);
        if (!modal) return;
        const current = ++sequence;
        const host = modal.querySelector(`#${type}-edit-form`);
        const loading = modal.querySelector(`#${type}-edit-loading`);
        const error = modal.querySelector(`#${type}-edit-error`);
        const submit = modal.querySelector('[data-entity-editor-submit]');
        submit.textContent = Number(id) === 0 ? submit.dataset.addLabel : submit.dataset.saveLabel;
        active = {type, id:Number(id), modal, host, saving:false, focus:document.activeElement, options};
        window.closeFacilityPanel = () => close('facility');
        window.closeWorkgroupPanel = () => close('workgroup');
        modal.querySelector(`#${type}-edit-title`).textContent = options.title || modal.dataset.editTitle;
        modal.querySelector(`#${type}-edit-kicker`).textContent = options.kicker || modal.dataset.editLabel;
        host.replaceChildren(); error.textContent = ''; error.classList.add('hidden');
        loading.classList.remove('hidden'); submit.disabled = true;
        modal.classList.remove('hidden'); modal.classList.add('flex');
        modal.querySelector('[data-entity-editor-close]').focus();
        window.lucide?.createIcons();
        try {
            const data = new FormData(); data.append('_token',token()); data.append('id',String(id));
            if (type === 'workgroup' && !Number(id) && options.facilityId) data.append('facility_id',String(options.facilityId));
            const payload = await Perfectlum.postForm(`/${type}-form`,data);
            if (current !== sequence || !active || !modal.isConnected) return;
            host.innerHTML = payload.content || '';
            const form = host.querySelector('form');
            if (!form) throw new Error('The form could not be loaded.');
            form.id = `${type}-shared-form`;
            form.action = type === 'facility' ? '/facilities-management' : '/workgroups-management';
            // The existing initializer queries its scope for forms as well as fields.
            if (type === 'workgroup') window.WorkgroupFormUI?.init(host);
            const validate = type === 'facility' ? bindFacilityValidation(form) : () => true;
            form.querySelectorAll('label').forEach((label,index) => {
                const container = label.parentElement;
                const field = container.querySelector('input:not([type=hidden]),textarea,select');
                if (!field) return;
                field.id ||= `${type}-field-${index}`;
                label.htmlFor = field.id;
            });
            form.addEventListener('submit', async event => {
                event.preventDefault();
                if (current !== sequence || !active || active.saving || !validate() || !form.reportValidity()) return;
                const state = active;
                state.saving = true; submit.disabled = true;
                modal.querySelectorAll('[data-entity-editor-close]').forEach(button => button.disabled = true);
                error.classList.add('hidden'); error.textContent = '';
                try {
                    const data = new FormData(form);
                    if (!data.has('_token')) data.append('_token',token());
                    const result = await Perfectlum.postForm(form.action,data);
                    if (current !== sequence || active !== state) return;
                    state.saving = false;
                    close(type);
                    window.dispatchEvent(new CustomEvent('entity-profile-saved',{detail:{type,id:Number(id)}}));
                    if (options.onSaved) options.onSaved(result);
                    else if (result.message) window.notify?.('success',result.message);
                } catch (failure) {
                    if (current !== sequence || active !== state) return;
                    const errors = failure.errors || failure.data?.errors;
                    const details = errors ? Object.values(errors).flat().join(' ') : '';
                    error.textContent = details || failure.message || 'The changes could not be saved.';
                    error.classList.remove('hidden'); error.tabIndex = -1; error.focus();
                } finally {
                    state.saving = false; submit.disabled = false;
                    modal.querySelectorAll('[data-entity-editor-close]').forEach(button => button.disabled = false);
                }
            });
            submit.disabled = false;
            window.lucide?.createIcons();
        } catch (failure) {
            if (current !== sequence || !active) return;
            error.textContent = failure.message || 'The form could not be loaded.';
            error.classList.remove('hidden');
        } finally { if (current === sequence) loading.classList.add('hidden'); }
    }

    document.addEventListener('click', event => {
        if (!active) return;
        if (event.target === active.modal || event.target.closest('[data-entity-editor-close]')?.closest('[data-entity-editor]') === active.modal) close();
    });
    document.addEventListener('keydown', event => {
        if (!active) return;
        if (event.key === 'Escape') {
            event.preventDefault(); event.stopImmediatePropagation();
            const dropdown = active.modal.querySelector('[data-phone-panel]:not(.hidden),[data-facility-panel]:not(.hidden)');
            if (dropdown) {
                dropdown.classList.add('hidden');
                active.modal.querySelectorAll('[aria-expanded=true]').forEach(trigger => trigger.setAttribute('aria-expanded','false'));
            } else close();
        } else if (event.key === 'Tab') {
            const fields = [...active.modal.querySelectorAll('button:not([disabled]),input:not([type=hidden]):not([disabled]),select:not([disabled]),textarea:not([disabled]),a[href]')].filter(visible);
            const first = fields[0], last = fields.at(-1);
            if (!first) return;
            if (event.shiftKey && (document.activeElement === first || !active.modal.contains(document.activeElement))) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && (document.activeElement === last || !active.modal.contains(document.activeElement))) { event.preventDefault(); first.focus(); }
        }
    },true);
    window.PerfectlumEntityEditor = {open,close};
})();
