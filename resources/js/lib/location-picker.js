const LEVELS = ['facility', 'workgroup', 'workstation'];

function optionRows(select) {
    return Array.from(select?.options || [])
        .filter((option) => option.value)
        .map((option) => ({ id: String(option.value), name: option.textContent.trim() }));
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[character]);
}

export class LocationPicker {
    constructor(root, config) {
        this.root = root;
        this.config = config;
        root.classList.toggle('location-picker-workstation-only', Boolean(config.requireWorkstation));
        this.trigger = root.querySelector('.location-picker-trigger');
        this.triggerText = root.querySelector('.location-picker-trigger-text');
        this.panel = root.querySelector('.location-picker-panel');
        this.breadcrumb = root.querySelector('.location-picker-breadcrumb');
        this.search = root.querySelector('.location-picker-search');
        this.options = root.querySelector('.location-picker-options');
        this.hint = root.querySelector('.location-picker-hint');
        this.applyButton = root.querySelector('.location-picker-apply');
        this.selects = {
            facility: document.getElementById(config.facilitySelectId),
            workgroup: document.getElementById(config.workgroupSelectId),
            workstation: document.getElementById(config.workstationSelectId),
        };
        this.lockedFacility = String(root.dataset.lockedFacilityId || '');
        this.lockedFacilityName = root.dataset.lockedFacilityName || '';
        if (this.lockedFacility && this.selects.facility) this.selects.facility.value = this.lockedFacility;
        this.cache = { workgroup: new Map(), workstation: new Map() };
        this.applied = this.readApplied();
        this.stage = { ...this.applied };
        this.browse = { facility: '', workgroup: '' };
        this.level = this.lockedFacility ? 'workgroup' : 'facility';
        this.busy = false;
        this.requestId = 0;
        this.bind();
        this.syncFromNative();
    }

    readApplied() {
        return {
            facility: this.lockedFacility || this.selects.facility?.value || '',
            workgroup: this.selects.workgroup?.value || '',
            workstation: this.selects.workstation?.value || '',
        };
    }

    stagePlaceholder(type) {
        return this.root.dataset[`${type}Placeholder`] || `Select ${type}`;
    }

    syncFromNative() {
        this.applied = this.readApplied();
        const entry = LEVELS.slice().reverse().find((type) => this.applied[type] && (!this.lockedFacility || type !== 'facility'));
        const nextLevel = this.applied.workgroup ? 'workstation' : this.applied.facility ? 'workgroup' : 'facility';
        const label = this.config.requireWorkstation && !this.applied.workstation
            ? this.stagePlaceholder(nextLevel)
            : entry
            ? this.selects[entry]?.selectedOptions?.[0]?.textContent?.trim()
            : this.lockedFacility
                ? 'All workgroups'
                : this.config.placeholder || this.root.dataset.placeholder;
        this.triggerText.textContent = label || this.config.placeholder || 'Location';
        this.trigger.title = LEVELS.filter((type) => this.applied[type])
            .map((type) => this.selects[type]?.selectedOptions?.[0]?.textContent?.trim())
            .join(' / ') || this.triggerText.textContent;
    }

    bind() {
        this.trigger.addEventListener('click', () => this.panel.classList.contains('hidden') ? this.open() : this.close());
        this.search.addEventListener('input', () => this.render());
        this.breadcrumb.addEventListener('click', (event) => {
            const button = event.target.closest('[data-location-level]');
            if (!button) return;
            if (this.lockedFacility && button.dataset.locationLevel === 'facility') return;
            event.stopPropagation();
            this.level = button.dataset.locationLevel;
            if (this.level === 'facility') {
                this.browse = { facility: '', workgroup: '' };
                this.stage = { facility: '', workgroup: '', workstation: '' };
            }
            if (this.level === 'workgroup') {
                this.browse.workgroup = '';
                this.stage = { facility: this.browse.facility, workgroup: '', workstation: '' };
            }
            this.search.value = '';
            this.render();
        });
        this.options.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-location-action]');
            if (!button) return;
            event.stopPropagation();
            const { locationAction: action, locationId: id, locationType: type } = button.dataset;
            if (!LEVELS.includes(type) || this.lockedFacility && type === 'facility') return;
            this.stage[type] = id;
            if (type === 'facility') { this.stage.workgroup = ''; this.stage.workstation = ''; }
            if (type === 'workgroup') this.stage.workstation = '';
            if ((action === 'browse' || this.config.requireWorkstation) && type !== 'workstation' && id) {
                if (type === 'facility') this.browse = { facility: id, workgroup: '' };
                if (type === 'workgroup') this.browse.workgroup = id;
                this.level = type === 'facility' ? 'workgroup' : 'workstation';
                this.search.value = '';
                await this.render();
                this.search.focus();
                return;
            }
            if (this.config.requireWorkstation && type === 'workstation' && id) {
                await this.applyStage();
                return;
            }
            this.render();
        });
        this.applyButton.addEventListener('click', () => this.applyStage());
        document.addEventListener('click', (event) => {
            if (!this.root.contains(event.target)) this.close();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !this.panel.classList.contains('hidden')) {
                this.close();
                this.trigger.focus();
            }
        });
    }

    async applyStage() {
        if (this.lockedFacility) this.stage.facility = this.lockedFacility;
        if (this.busy || this.config.requireWorkstation && !this.stage.workstation || !this.config.allowAll && !this.stage.facility) return;
        this.busy = true;
        this.applyButton.disabled = true;
        this.hint.textContent = this.config.loadingLabel || 'Applying location...';
        if (this.config.requireWorkstation) this.options.innerHTML = window.PerfectlumLoading?.markup('list', 'Loading displays...') || '<div class="location-picker-empty">Loading displays...</div>';
        try {
            await this.config.onApply({ ...this.stage });
            this.syncFromNative();
            this.close();
        } catch (error) {
            this.options.innerHTML = `<div class="location-picker-empty">${escapeHtml(error?.message || 'Unable to apply location.')}</div>`;
        } finally {
            this.busy = false;
            this.applyButton.disabled = false;
        }
    }

    open() {
        this.stage = { ...this.applied };
        this.browse = { facility: this.stage.facility, workgroup: this.stage.workgroup };
        this.level = this.stage.workgroup ? 'workstation' : this.stage.facility ? 'workgroup' : 'facility';
        this.search.value = '';
        this.panel.classList.remove('hidden');
        this.root.closest('.scheduler-create-shell, .calibration-create-shell, .history-create-shell')?.classList.add('location-picker-open');
        this.trigger.setAttribute('aria-expanded', 'true');
        this.render();
        this.search.focus();
    }

    close() {
        this.panel.classList.add('hidden');
        this.root.closest('.scheduler-create-shell, .calibration-create-shell, .history-create-shell')?.classList.remove('location-picker-open');
        this.trigger.setAttribute('aria-expanded', 'false');
        this.search.value = '';
        if (this.config.requireWorkstation) this.syncFromNative();
    }

    async children(type, parentId) {
        if (!parentId) return [];
        const map = this.cache[type];
        if (map.has(parentId)) return map.get(parentId);
        const request = async () => {
            const form = new FormData();
            form.append('_token', this.config.csrfToken);
            form.append('id', parentId);
            const response = await fetch(type === 'workgroup' ? this.config.groupsUrl : this.config.workstationsUrl, {
                method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: form,
            });
            if (!response.ok) throw new Error('Unable to load locations.');
            const data = await response.json();
            if (!data.success) throw new Error('Unable to load locations.');
            const select = document.createElement('select');
            select.innerHTML = data.content || '';
            return optionRows(select);
        };
        const pending = request();
        map.set(parentId, pending);
        try {
            const rows = await pending;
            map.set(parentId, rows);
            return rows;
        } catch (error) {
            map.delete(parentId);
            throw error;
        }
    }

    async render() {
        const requestId = ++this.requestId;
        if (this.lockedFacility) {
            this.browse.facility = this.lockedFacility;
            this.stage.facility = this.lockedFacility;
            if (this.level === 'facility') this.level = 'workgroup';
        }
        if (this.config.requireWorkstation) {
            this.triggerText.textContent = this.stagePlaceholder(this.level);
            this.trigger.title = this.triggerText.textContent;
        }
        const facilityName = optionRows(this.selects.facility).find((item) => item.id === this.browse.facility)?.name;
        const workgroupName = this.cache.workgroup.get(this.browse.facility);
        const workgroupRows = Array.isArray(workgroupName) ? workgroupName : [];
        const selectedWorkgroupName = workgroupRows.find((item) => item.id === this.browse.workgroup)?.name;
        this.breadcrumb.innerHTML = (this.lockedFacility
            ? `<span class="location-picker-fixed-facility" data-fixed-facility>${escapeHtml(this.lockedFacilityName || facilityName || 'Facility')}</span>`
            : `<button type="button" data-location-level="facility">${escapeHtml(this.config.facilitiesLabel || 'Facilities')}</button>`)
            + (this.browse.facility ? `<span>›</span><button type="button" data-location-level="workgroup">${escapeHtml(this.lockedFacility ? 'Workgroups' : facilityName || 'Workgroups')}</button>` : '')
            + (this.browse.workgroup ? `<span>›</span><button type="button" data-location-level="workstation">${escapeHtml(selectedWorkgroupName || 'Workstations')}</button>` : '');
        this.options.innerHTML = window.PerfectlumLoading?.markup('list', 'Loading locations…') || '<div class="location-picker-empty">Loading...</div>';
        let rows;
        try {
            rows = this.level === 'facility' ? optionRows(this.selects.facility)
                : this.level === 'workgroup' ? await this.children('workgroup', this.browse.facility)
                    : await this.children('workstation', this.browse.workgroup);
        } catch (error) {
            if (requestId === this.requestId) this.options.innerHTML = `<div class="location-picker-empty">${escapeHtml(error.message)}</div>`;
            return;
        }
        if (requestId !== this.requestId || this.panel.classList.contains('hidden')) return;
        const query = this.search.value.trim().toLocaleLowerCase();
        if (this.level === 'facility' && this.config.allowAll) {
            rows = [{ id: '', name: this.config.allLabel || 'All locations' }, ...rows];
        }
        rows = rows.filter((item) => item.name.toLocaleLowerCase().includes(query));
        this.options.innerHTML = rows.length ? rows.map((item) => {
            const selected = this.stage[this.level] === item.id;
            const entityLabel = item.id && this.config.entityLabels?.[this.level];
            return `<div class="location-picker-row ${selected ? 'is-selected' : ''}">
                <button type="button" data-location-action="select" data-location-type="${this.level}" data-location-id="${escapeHtml(item.id)}" title="${escapeHtml(item.name)}">
                    <span class="location-picker-row-label">${escapeHtml(item.name)}</span>
                    ${entityLabel ? `<span class="location-picker-entity">${escapeHtml(entityLabel)}</span>` : ''}
                </button>
                ${this.level !== 'workstation' && item.id && !this.config.requireWorkstation ? `<button type="button" class="location-picker-next" data-location-action="browse" data-location-type="${this.level}" data-location-id="${escapeHtml(item.id)}" aria-label="${escapeHtml(`Browse ${item.name}`)}">›</button>` : ''}
            </div>`;
        }).join('') : `<div class="location-picker-empty">${escapeHtml(this.config.emptyLabel || 'No locations found')}</div>`;
        const selectedType = LEVELS.slice().reverse().find((type) => this.stage[type]);
        this.hint.textContent = selectedType ? `${rows.length} ${rows.length === 1 ? 'option' : 'options'}` : (this.config.allowAll ? this.config.allLabel || 'All locations' : this.config.chooseLabel || 'Choose a location');
        this.applyButton.textContent = selectedType ? `Use this ${selectedType}` : this.config.allowAll ? this.config.useAllLabel || 'Use all locations' : this.config.chooseLabel || 'Choose a facility';
        this.applyButton.disabled = !this.config.allowAll && !this.stage.facility;
    }
}

window.PerfectlumLocationPicker = LocationPicker;
