const policyDragType = 'application/x-perfectlum-native-policy';

// Use the portal's accessible, styled confirmation; retain the native fallback
// when this library is embedded without the shared desktop shell.
const confirmPolicyAction = async (options) => window.PerfectlumConfirm
    ? window.PerfectlumConfirm.open(options)
    : window.confirm(options.message);

// Labels and wire values observed in the installed PerfectLum 4 settings catalog.
// The mapper still checks each workstation catalog before applying a policy.
const calibrationChoices = {
    response: [
        { key: 'DICOM', label: 'DICOM' },
        { key: 'Gamma', label: 'Gamma (1.0 to 2.8)' },
        { key: 'CIE L*', label: 'CIE L*' },
        { key: 'REC709', label: 'BT.709 / BT.2020' },
        { key: 'BT1886', label: 'BT.1886' },
    ],
    gamut: ['native', 'sRGB', 'Adobe RGB', 'Apple RGB', 'CIE RGB', 'ColorMatch RGB',
        'ECI RGB v2', 'NTSC RGB', 'PAL/SECAM RGB', 'SMPTE-C RGB']
        .map((key) => ({ key, label: key === 'native' ? 'Native' : key })),
    temperature: [
        { key: 'native', label: 'Native' },
        { key: '0', label: 'CIE D50' }, { key: '1', label: 'CIE D55' },
        { key: '2', label: 'CIE D65' }, { key: '3', label: 'CIE D75' },
        { key: '4', label: 'CIE P93' }, { key: 'custom', label: 'Custom Kelvin' },
    ],
};

const parseNativePairs = (source) => {
    const parts = source.split('|');
    const choices = [];
    for (let i = 0; i + 1 < parts.length; i += 2) choices.push({ label: parts[i], key: parts[i + 1] });
    return choices;
};

// Snapshot of the installed PerfectLum 4 QA catalog. Per-workstation catalog
// validation still decides whether a saved choice can be sent to a target.
const qaChoices = {
    regulations: parseNativePairs('DIN 6868-157|DIN 6868-157|AAPM TG18|AAPM|AAPM TG 270|AAPM_TG_270|IEC62563-2|IEC62563-2|IEC62563-1|4|DIN 6868-57|DIN 6868-57|NY PDM|NYPDM|NYC PDM|NYCPDM|MQSA Monitor Inspection|MQSA Monitor Inspection|ACR|ACR|Everlight ANZ QA|Everlight ANZ QA|RCR Standart|RCR|RANZCR Standart|RANZCR|Full Black Surface Test|Full Black Surface Test|TG18-QC QA Test|TG18-QC QA Test|SMPTE US Rad|SMPTE US Rad'),
    classes: Object.fromEntries(Object.entries({
        'DIN 6868-157': 'Mammography|5|Mammographic stereotaxy|7|RC 1|1|RC 2|3|RC 3|2|RC 4|6|RC 5|4|RC 6|8',
        AAPM: 'Primary|1|Secondary|2',
        AAPM_TG_270: 'Diagnostic Mammography|1|Diagnostic|2|Modality|3|Clinical Specialist|4|Electronic Health Record|5',
        'IEC62563-2': 'Category I-A|1|Category I-B|2|Category II|3|Category III|4',
        4: 'Diagnostic|1|Reviewing Monochrome|2|Reviewing Color|3',
        'DIN 6868-57': 'A|2|Mammography|1|B|3|Dental|4',
        NYPDM: 'Mammography|1|No mammography|2',
        NYCPDM: 'Mammography|1|Hospitals, Radiology|2|Other Facilities|3',
        'MQSA Monitor Inspection': 'Main|1',
        ACR: 'Diagnostic|1|Mammography|2|Other|3',
        'Everlight ANZ QA': 'Main|1',
        RCR: 'Primary (X-ray)|1|Primary (CT, MRI)|2|Primary (Ultrasound, Fluoroscopy, Nuclear medicine)|3|Mammo Diagnostic|4|Clinical/Mobile Display|5',
        RANZCR: 'CR/DR|1|CT|2|Mammography|3|MRI|4',
        'Full Black Surface Test': 'Main|1',
        'TG18-QC QA Test': 'Main|1',
        'SMPTE US Rad': 'Main|1',
    }).map(([regulation, catalog]) => [regulation, parseNativePairs(catalog)])),
};

document.addEventListener('alpine:init', () => window.Alpine.data('nativePolicyWorkbench', (config) => ({
    ...config,
    createOpen: false,
    pickerOpen: false,
    impactOpen: false,
    removeOpen: false,
    removePending: null,
    removeFallback: null,
    impactBusy: false,
    impactError: '',
    persistError: '',
    persistBusy: false,
    persistNotice: '',
    highlightTarget: '',
    impactRequest: null,
    impactGeneration: 0,
    returnFocus: null,
    impact: null,
    pendingTarget: null,
    pendingPolicy: null,
    activeTab: 'settings',
    activeKind: new URLSearchParams(window.location.search).get('kind') || config.requestedPolicyKind || '',
    createKind: new URLSearchParams(window.location.search).get('kind') || config.requestedPolicyKind || 'qa',
    createStep: 1,
    createManaged: false,
    createFacilityId: '',
    createName: '',
    createDescription: '',
    calibrationChoices,
    qaChoices,
    createWhiteSelection: 'native',
    createBlackSelection: 'native',
    createTemperatureSelection: 'native',
    createSettings: { white_mode: 'native', black_mode: 'native', temperature_mode: 'native', auto_daily_tests: false, icc: false, template_origin: 'custom', regulation: '', classification: '', body_region: '', response: 'DICOM', gamut: 'native' },
    createSchedule: { type: 'none', start_date: '', start_time: '', day_of_week: '', day_of_month: '' },
    search: config.libraryQuery || '',
    libraryFilterOpen: false,
    libraryStatus: 'all',
    treeSearch: '',
    collapsedNodes: {},
    dragPolicy: null,
    dragPreviewCleanup: null,
    hoverTarget: null,
    hoverExpandTimer: null,
    policyMap: null,
    policyMapGeneration: 0,
    policyMapError: '',
    detailOpen: false,
    previewReturnFocus: null,
    editorPolicyId: config.selectedPolicy?.id || null,
    rootElement: null,
    editorConfig: JSON.parse(JSON.stringify(config)),
    configurationBusy: false,
    configurationError: '',
    configurationRequest: null,
    configurationGeneration: 0,
    dirty: false,
    saving: false,
    catalogBusy: false,
    catalogError: '',
    selectObserver: null,
    editorReferenceQuery: '',
    editorReferences: [],
    editorReferencesBusy: false,
    catalogWorkstation: config.referenceWorkstationId || '',
    catalogs: config.catalogs || {},
    current: config.current || {},
    settings: { white_mode: 'native', black_mode: 'native', temperature_mode: 'native', auto_daily_tests: false, icc: false, template_origin: 'custom', ...(config.settings || {}) },
    schedule: { type: 'none', ...(config.schedule || {}) },
    init() {
        this.rootElement = this.$el;
        if (!['qa', 'calibration'].includes(this.activeKind)) this.activeKind = '';
        this.$watch('activeTab', () => { this.$nextTick(() => window.lucide?.createIcons()); });
        this.$watch('treeSearch', () => this.refreshPolicyMap());
        this.$watch('dragPolicy', () => this.refreshPolicyMap());
        this.$watch('highlightTarget', () => this.refreshPolicyMap());
        this.$watch('selectedPolicy', () => this.refreshPolicyMap());
        this.$nextTick(() => this.mountPolicyMap());
        this.$nextTick(() => {
            this.hydrateSelects();
            const editor = this.$el.querySelector('[data-policy-editor]');
            if (editor) {
                this.selectObserver = new MutationObserver(() => this.hydrateSelects());
                this.selectObserver.observe(editor, { childList: true, subtree: true });
                this.loadEditorReferences();
            }
        });
        try {
            const saved = JSON.parse(window.sessionStorage.getItem('native-policy-feedback') || 'null');
            window.sessionStorage.removeItem('native-policy-feedback');
            if (saved?.notice) {
                this.highlightTarget = saved.key || '';
                this.persistNotice = saved.notice;
                if (saved.tab) this.activeTab = saved.tab;
                window.setTimeout(() => { this.highlightTarget = ''; }, 4200);
            }
        } catch { /* Session storage may be unavailable. */ }
    },
    destroy() { this.endDrag(); this.policyMapGeneration++; this.policyMap?.destroy(); this.policyMap = null; this.selectObserver?.disconnect(); this.impactRequest?.abort(); this.configurationRequest?.abort(); this.configurationGeneration++; },
    policyMapData() {
        return {
            items: this.nodes.map((node) => ({ ...node, source: this.sourceFor(node, this.activeKind), status: node.type === 'workstation' ? this.targetState(node) : null })),
            search: this.treeSearch,
            dragPolicy: this.dragPolicy ? { id: this.dragPolicy.id, facilityId: this.dragPolicy.facilityId } : null,
            highlightKey: this.highlightTarget,
            canWrite: !!this.$el.querySelector('[data-policy-create]'),
            canAttach: (node) => this.canAttach(this.selectedPolicy, node),
            canDrop: (node) => this.canAttach(this.dragPolicy, node),
            onAttach: (node) => this.openImpact(this.selectedPolicy, node),
            onDrop: (event, node) => this.drop(event, node),
            onRemove: (assignment) => this.removeAssignment(assignment),
            onReapply: (node) => this.reapply(node),
            stateText: (state) => this.stateText(state),
        };
    },
    async mountPolicyMap() {
        if (!this.activeKind || !this.nodes?.length || !this.$refs.policyMap) return;
        const generation = ++this.policyMapGeneration;
        try {
            const { createNativePolicyMap } = await import('./native-policy-map-react.jsx');
            if (generation !== this.policyMapGeneration || !this.$refs.policyMap?.isConnected) return;
            this.policyMap = createNativePolicyMap(this.$refs.policyMap, this.policyMapData());
        } catch (error) { if (generation === this.policyMapGeneration) this.policyMapError = 'Organization map could not load. Use Choose target to attach a policy.'; }
    },
    refreshPolicyMap() { this.policyMap?.update(this.policyMapData()); },
    editorRoot() { return this.rootElement || this.$el.closest?.('[data-native-policy-workbench]') || this.$el; },
    hydrateSelects() {
        const editor = this.editorRoot().querySelector('#policy-configuration');
        if (!editor) return;
        for (const field of ['regulation', 'classification', 'response', 'gamut', 'temperature_choice']) {
            const select = editor.querySelector(`select[name="settings[${field}]"]`);
            if (!select) continue;
            const value = String(this.settings[field] ?? '');
            if ([...select.options].some((option) => option.value === value) && select.value !== value) select.value = value;
        }
    },
    get visiblePolicies() {
        const search = this.search.trim().toLocaleLowerCase();
        return this.policies.filter((policy) => !policy.managedDefault && (!this.activeKind || policy.kind === this.activeKind)
            && (this.libraryStatus === 'all'
                || (this.libraryStatus === 'ready' && policy.ready && !policy.archived)
                || (this.libraryStatus === 'draft' && !policy.ready && !policy.archived)
                || (this.libraryStatus === 'archived' && policy.archived))
            && (!search || `${policy.name} ${policy.description || ''}`.toLocaleLowerCase().includes(search)));
    },
    toggleLibraryFilter() {
        if (this.libraryFilterOpen) return this.closeLibraryFilter();
        this.libraryFilterOpen = true;
        this.$nextTick(() => this.$refs.libraryFilters?.querySelector('input:checked')?.focus());
    },
    closeLibraryFilter() {
        this.libraryFilterOpen = false;
        this.$refs.libraryFilterButton?.focus();
    },
    get hasLibraryPresets() { return this.policies.some((policy) => policy.kind === this.activeKind) || !!this.managedDefaultFor(); },
    get mapSummary() {
        if (!this.nodes.length) return 'Facility → Workgroup → Workstation';
        const groups = this.nodes.filter((node) => node.type === 'workgroup').length;
        const stations = this.nodes.filter((node) => node.type === 'workstation').length;
        return `${groups} ${groups === 1 ? 'workgroup' : 'workgroups'} · ${stations} ${stations === 1 ? 'workstation' : 'workstations'}`;
    },
    managedDefaultFor(kind = this.activeKind) { return this.managedDefaults?.[kind] || null; },
    previewPolicy(policy) {
        if (!policy) return;
        this.previewReturnFocus = document.activeElement;
        this.configurationError = '';
        this.selectedPolicy = policy;
        this.detailOpen = true;
        this.$nextTick(() => {
            this.$refs.previewClose?.focus({ preventScroll: true });
            if (window.matchMedia('(max-width: 760px)').matches) {
                this.$el.querySelector('.native-policy-library')?.scrollIntoView({ behavior: 'instant', block: 'start' });
            }
        });
    },
    closePreview(options = {}) {
        if (!options.fromConfiguration) {
            this.configurationRequest?.abort();
            this.configurationGeneration++;
            this.configurationBusy = false;
        }
        this.detailOpen = false;
        if (options.restoreFocus !== false) this.$nextTick(() => this.previewReturnFocus?.isConnected && this.previewReturnFocus.focus({ preventScroll: !window.matchMedia('(max-width: 760px)').matches }));
    },
    applyEditorConfiguration(data) {
        this.editorConfig = JSON.parse(JSON.stringify(data));
        this.editorPolicyId = Number(data.policyId || data.selectedPolicy?.id) || null;
        this.settings = { white_mode: 'native', black_mode: 'native', temperature_mode: 'native', auto_daily_tests: false, icc: false, template_origin: 'custom', ...(data.settings || {}) };
        this.schedule = { type: 'none', ...(data.schedule || {}) };
        this.catalogs = data.catalogs || {};
        this.current = data.current || {};
        this.catalogWorkstation = data.referenceWorkstationId || '';
        this.editorReferenceQuery = '';
        this.editorReferences = [];
        this.catalogBusy = false;
        this.catalogError = '';
        this.editorReferencesBusy = false;
        this.activeTab = 'settings';
        this.dirty = false;
        this.saving = false;
        this.persistError = '';
    },
    setupEditorPane(editor) {
        this.selectObserver?.disconnect();
        this.hydrateSelects();
        const form = editor.querySelector('[data-policy-editor]');
        if (form) {
            this.selectObserver = new MutationObserver(() => this.hydrateSelects());
            this.selectObserver.observe(form, { childList: true, subtree: true });
            this.loadEditorReferences();
        }
        window.lucide?.createIcons();
        if (!editor.open) editor.showModal();
        editor.querySelector('[aria-label="Close policy settings"]')?.focus({ preventScroll: true });
    },
    async configurePreview(event) {
        event?.preventDefault();
        if (!this.selectedPolicy?.url || this.configurationBusy) return;
        const policy = this.selectedPolicy;
        const existing = this.editorRoot().querySelector('#policy-configuration');
        if (Number(policy.id) === Number(this.editorPolicyId) && existing) {
            this.closePreview({ restoreFocus: false, fromConfiguration: true });
            const local = window.Alpine.$data(existing);
            local.editStep = 1; local.editAux = false; local.discardOpen = false;
            this.$nextTick(() => this.setupEditorPane(existing));
            return;
        }
        const generation = ++this.configurationGeneration;
        this.configurationRequest?.abort();
        this.configurationRequest = new AbortController();
        this.configurationBusy = true;
        this.configurationError = '';
        try {
            const url = new URL(policy.url, window.location.href);
            if (url.origin !== window.location.origin || url.pathname !== '/policies') throw new Error('Policy settings could not be opened.');
            const current = new URL(window.location.href);
            for (const key of ['page', 'q']) if (current.searchParams.has(key)) url.searchParams.set(key, current.searchParams.get(key));
            const response = await fetch(url.toString(), { credentials: 'same-origin', signal: this.configurationRequest.signal, headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) throw new Error(response.status === 403 || response.status === 404 ? 'These policy settings are not available for your account.' : 'Policy settings could not be loaded. Please try again.');
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const editor = parsed.querySelector('#policy-configuration');
            const config = parsed.querySelector('[data-policy-editor-config]');
            if (!editor || !config) throw new Error('Your session may have expired. Sign in again to open policy settings.');
            const data = JSON.parse(config.textContent);
            if (Number(data.policyId) !== Number(policy.id)) throw new Error('The requested policy settings could not be verified.');
            if (generation !== this.configurationGeneration || !this.detailOpen || Number(this.selectedPolicy?.id) !== Number(policy.id)) return;
            const host = this.editorRoot().querySelector('[data-policy-editor-host]');
            if (!host) throw new Error('Policy settings could not be opened.');
            this.selectObserver?.disconnect();
            this.applyEditorConfiguration(data);
            this.configurationRequest = null;
            this.closePreview({ restoreFocus: false, fromConfiguration: true });
            window.Alpine.mutateDom(() => {
                const old = host.querySelector('#policy-configuration');
                if (old) window.Alpine.destroyTree(old);
                host.replaceChildren(document.importNode(editor, true));
                window.Alpine.initTree(host.firstElementChild);
            });
            this.$nextTick(() => this.setupEditorPane(host.firstElementChild));
        } catch (error) {
            if (generation === this.configurationGeneration && error.name !== 'AbortError') this.configurationError = error.message;
        } finally {
            if (generation === this.configurationGeneration) { this.configurationBusy = false; this.configurationRequest = null; }
        }
    },
    closeConfiguration() {
        const editor = this.editorRoot().querySelector('#policy-configuration');
        editor?.close();
        editor?.querySelector('[data-policy-editor]')?.reset();
        this.applyEditorConfiguration(this.editorConfig);
        const url = new URL(window.location.href);
        if (url.searchParams.has('policy_id')) {
            url.searchParams.delete('policy_id');
            url.searchParams.delete('reference_workstation_id');
            url.hash = '';
            window.history.replaceState(window.history.state, '', url);
        }
        this.$nextTick(() => {
            this.hydrateSelects();
            if (this.previewReturnFocus?.isConnected) this.previewReturnFocus.focus({ preventScroll: true });
        });
    },
    get previewTargets() {
        if (!this.selectedPolicy) return [];
        return this.nodes.filter((node) => Number(this.sourceFor(node, this.activeKind)?.policy_id) === Number(this.selectedPolicy.id));
    },
    policyFacts(policy) {
        if (!policy?.ready) return [{ label: 'Status', value: policy?.archived ? 'Archived' : 'Draft · configure before attaching' }];
        const settings = policy.settings || {};
        const choice = (options, key) => options.find((option) => option.key === String(key))?.label || String(key || 'Not set');
        if (policy.kind === 'qa') return [
            { label: 'Regulation', value: choice(qaChoices.regulations, settings.regulation) },
            { label: 'Room class', value: choice(qaChoices.classes[settings.regulation] || [], settings.classification) },
            { label: 'Auto daily tests', value: settings.auto_daily_tests ? 'Enabled' : 'Disabled' },
            { label: 'Schedule', value: 'Generated by PerfectLum client' },
        ];
        const temperature = settings.temperature_mode === 'custom' ? `${settings.custom_kelvin} K`
            : settings.temperature_mode === 'preset' ? choice(calibrationChoices.temperature, settings.temperature_choice) : 'Native';
        const schedule = ({ none: 'No scheduled calibration', once: 'Once', daily: 'Daily', weekly: 'Weekly', monthly: 'Monthly', quarterly: 'Quarterly', semiannual: 'Half yearly', annual: 'Yearly' })[policy.schedule?.type] || 'Not set';
        return [
            { label: 'Response', value: settings.response === 'Gamma' ? `Gamma ${settings.gamma}` : choice(calibrationChoices.response, settings.response) },
            { label: 'Gamut', value: choice(calibrationChoices.gamut, settings.gamut) },
            { label: 'White point', value: temperature },
            { label: 'Luminance', value: `${settings.black_mode === 'target' ? settings.black_value : 'Native'} – ${settings.white_mode === 'target' ? settings.white_value + ' cd/m²' : 'Native'}` },
            { label: 'Schedule', value: schedule },
        ];
    },
    policySummary(policy) {
        if (!policy?.ready) return policy?.archived ? 'Archived preset' : 'Configure settings to finish this preset';
        const facts = this.policyFacts(policy);
        return (policy.kind === 'qa' ? facts.slice(0, 2) : [facts[0], facts[2], facts[4]]).map((fact) => fact.value).join(' · ');
    },
    setFilter(kind) {
        if (kind === this.activeKind) return;
        const url = new URL(window.location.href);
        if (!kind) url.searchParams.delete('kind');
        else url.searchParams.set('kind', kind);
        url.searchParams.delete('policy_id');
        url.searchParams.delete('page');
        url.searchParams.delete('reference_workstation_id');
        window.Perfectlum.navigateDesktop(url.toString());
    },
    setFacility(id) {
        const url = new URL(window.location.href);
        if (id) url.searchParams.set('facility_id', id);
        else url.searchParams.delete('facility_id');
        if (this.activeKind) url.searchParams.set('kind', this.activeKind);
        url.searchParams.delete('policy_id');
        url.searchParams.delete('reference_workstation_id');
        url.searchParams.delete('page');
        window.Perfectlum.navigateDesktop(url.toString());
    },
    get targetOptions() {
        return this.nodes.filter((node) => !this.pendingPolicy || this.pendingPolicy.facilityId == null || Number(node.facilityId) === Number(this.pendingPolicy.facilityId));
    },
    toggleNode(node) { this.collapsedNodes = { ...this.collapsedNodes, [`${node.type}-${node.id}`]: !this.collapsedNodes[`${node.type}-${node.id}`] }; },
    nodeVisible(node) {
        const query = this.treeSearch.trim().toLocaleLowerCase();
        if (query) {
            const matches = (item) => item.name.toLocaleLowerCase().includes(query);
            if (matches(node)) return true;
            if (node.type === 'facility') return this.nodes.some((item) => Number(item.facilityId) === Number(node.id) && matches(item));
            if (node.type === 'workgroup') return this.nodes.some((item) => Number(item.workgroupId) === Number(node.id) && matches(item));
            return false;
        }
        if (node.type === 'facility') return true;
        if (this.collapsedNodes[`facility-${node.facilityId}`]) return false;
        if (node.type === 'workstation' && this.collapsedNodes[`workgroup-${node.workgroupId}`]) return false;
        return true;
    },
    options(name) {
        const raw = this.catalogs?.[name];
        const value = typeof raw === 'string' ? (() => { try { return JSON.parse(raw); } catch { return {}; } })() : raw;
        const items = Object.entries(value || {}).map(([key, label]) => ({ key: String(key), label: String(label) }));
        const saved = name === 'UsedRegulation' ? this.settings.regulation
            : name === this.settings.regulation ? this.settings.classification
            : name === 'CalibrationType' ? this.settings.response
            : name === 'gamut_name' ? this.settings.gamut
            : name === 'ColorTemperatureAdjustment' ? this.settings.temperature_choice : null;
        if (saved != null && String(saved) !== '' && !items.some((option) => option.key === String(saved))) items.push({ key: String(saved), label: `${saved} (saved)` });
        return items;
    },
    classificationOptions() { return this.options(this.settings.regulation || ''); },
    temperatureOptions() { return this.options('ColorTemperatureAdjustment').filter((option) => option.key !== '20' && !/custom/i.test(option.label)); },
    applyTemplate(template) {
        if (!template) return;
        const response = template === 'cie_l_d65' ? 'CIE L*' : 'DICOM';
        const actualResponse = this.options('CalibrationType').find((option) => option.key === response || option.label === response);
        const nativeGamut = this.options('gamut_name').find((option) => option.key.toLocaleLowerCase() === 'native' || option.label.toLocaleLowerCase() === 'native');
        const d65 = this.options('ColorTemperatureAdjustment').find((option) => /(^|\s)(CIE\s+)?D65$/i.test(option.label) || option.key.toLocaleUpperCase() === 'D65');
        this.catalogError = '';
        Object.assign(this.settings, {
            response: actualResponse?.key || response, gamma: '', gamut: nativeGamut?.key || 'native',
            white_mode: 'native', white_value: '', black_mode: 'native', black_value: '',
            temperature_mode: template === 'dicom_gray' ? 'native' : 'preset',
            temperature_choice: template === 'dicom_gray' ? '' : d65?.key || '2',
            custom_kelvin: '',
            template_origin: template,
        });
        this.dirty = true;
    },
    regulationChanged() {
        const allowed = this.classificationOptions().some((option) => option.key === String(this.settings.classification || ''));
        if (!allowed) this.settings.classification = '';
        this.dirty = true;
    },
    async loadCatalog() {
        if (!this.catalogWorkstation) {
            this.catalogs = {};
            const url = new URL(window.location.href);
            url.searchParams.delete('reference_workstation_id');
            window.history.replaceState(window.history.state, '', url);
            return;
        }
        this.catalogBusy = true;
        this.catalogError = '';
        try {
            const response = await fetch(`${this.catalogUrl}?workstation_id=${encodeURIComponent(this.catalogWorkstation)}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(response.status === 403 ? 'This workstation is outside your scope.' : 'Could not load this workstation’s native settings.');
            const data = await response.json();
            this.catalogs = data.catalogs || {};
            this.current = data.current || {};
            this.$nextTick(() => this.hydrateSelects());
            const url = new URL(window.location.href);
            url.searchParams.set('reference_workstation_id', this.catalogWorkstation);
            window.history.replaceState(window.history.state, '', url);
        } catch (error) {
            this.catalogError = error.message;
            this.catalogs = {};
        } finally { this.catalogBusy = false; }
    },
    policyById(id) { return this.policies.find((policy) => Number(policy.id) === Number(id)); },
    directAssignment(node, kind = this.selectedKind) {
        return this.assignments.find((assignment) => assignment.kind === kind
            && assignment.scope_type === node.type && Number(assignment.scope_id) === Number(node.id));
    },
    sourceFor(node, kind = this.selectedKind) {
        const paths = [node];
        if (node.type === 'workstation') {
            paths.push({ type: 'workgroup', id: node.workgroupId }, { type: 'facility', id: node.facilityId });
        } else if (node.type === 'workgroup') paths.push({ type: 'facility', id: node.facilityId });
        for (const path of paths) {
            const assignment = this.directAssignment(path, kind);
            if (assignment) return { ...assignment, inherited: path.type !== node.type };
        }
        const managed = this.managedDefaultFor(kind);
        return managed ? { policy_id: managed.id, policy_name: managed.name, policy_version: managed.version,
            kind, scope_type: 'managed_default', scope_id: null, inherited: true, managedDefault: true } : null;
    },
    targetState(node) {
        if (node.type !== 'workstation') return null;
        const state = this.states?.[node.id]?.[this.selectedKind] || null;
        if (!state) return null;
        const source = this.sourceFor(node, this.activeKind || this.selectedKind);
        if ((source && (Number(source.policy_id) !== Number(state.policy_id) || Number(source.policy_version) !== Number(state.policy_version)))
            || (!source && state.policy_id)) {
            return { state: 'reevaluating', reason: 'Policy inheritance changed; native settings are awaiting reevaluation.' };
        }
        return state;
    },
    stateText(state) {
        if (!state) return 'Awaiting policy';
        return ({ blocked: 'Blocked', queued: 'Queued for sync', sent: 'Sent, awaiting confirmation', matching: 'Client reported matching settings', conflict: 'Conflict', restore_queued: 'Restoration pending', released: 'Released', reevaluating: 'Awaiting reevaluation' })[state.state] || state.state || 'Awaiting policy';
    },
    canAttach(policy, node) {
        return !!policy && !policy.managedDefault && !!node && policy.ready && (policy.facilityId == null || Number(policy.facilityId) === Number(node.facilityId))
            && ['facility', 'workgroup', 'workstation'].includes(node.type);
    },
    openCreate(managed = false) {
        if (managed && (!this.isSuper || this.managedDefaultFor(this.activeKind))) return;
        this.returnFocus = document.activeElement;
        this.createKind = this.activeKind || 'qa';
        this.createManaged = !!managed;
        this.createFacilityId = managed ? 'global' : String(this.isSuper ? (this.selectedFacilityId || '') : (this.ownFacilityId || ''));
        this.createStep = 1;
        this.createName = managed ? 'Qubyx managed policy' : '';
        this.createDescription = '';
        this.createWhiteSelection = 'native';
        this.createBlackSelection = 'native';
        this.createTemperatureSelection = 'native';
        this.createSettings = { white_mode: 'native', black_mode: 'native', temperature_mode: 'native', auto_daily_tests: false, icc: false, template_origin: 'custom', regulation: '', classification: '', body_region: '', response: 'DICOM', gamut: 'native' };
        this.createSchedule = { type: 'none', start_date: '', start_time: '', day_of_week: '', day_of_month: '' };
        this.persistError = '';
        this.createOpen = true;
        this.$nextTick(() => this.$refs.createName?.focus());
    },
    closeCreate() { if (this.persistBusy) return; this.createOpen = false; this.restoreFocus(); },
    async nextCreate() {
        if (!this.createManaged && this.$refs.createFacility && !this.$refs.createFacility.reportValidity()) return;
        if (!this.$refs.createName?.reportValidity()) return;
        this.persistError = '';
        this.createStep = 2;
        this.$nextTick(() => (this.createKind === 'qa' ? this.$refs.createFirstSetting : this.$refs.createFirstCalibrationSetting)?.focus());
    },
    backCreate() { this.persistError = ''; this.createStep = 1; this.$nextTick(() => this.$refs.createName?.focus()); },
    async loadEditorReferences() {
        const editorId = this.editorPolicyId;
        this.editorReferencesBusy = true;
        try {
            const response = await fetch(`${this.referenceWorkstationsUrl}?q=${encodeURIComponent(this.editorReferenceQuery.trim())}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Could not search reference workstations.');
            const data = await response.json();
            if (editorId !== this.editorPolicyId) return;
            this.editorReferences = data.workstations || [];
            this.$nextTick(() => this.hydrateSelects());
        } catch (error) { if (editorId === this.editorPolicyId) this.catalogError = error.message; }
        finally { if (editorId === this.editorPolicyId) this.editorReferencesBusy = false; }
    },
    createClassOptions() { return this.qaChoices.classes[this.createSettings.regulation] || []; },
    createRegulationChanged() {
        this.createSettings.classification = '';
        this.createSettings.body_region = '';
    },
    setCreateWhiteSelection() {
        const selection = this.createWhiteSelection;
        this.createSettings.white_mode = selection === 'native' ? 'native' : 'target';
        this.createSettings.white_value = selection === '200' ? '200' : '';
        this.createSettings.template_origin = 'custom';
    },
    setCreateBlackSelection() {
        const selection = this.createBlackSelection;
        this.createSettings.black_mode = selection === 'native' ? 'native' : 'target';
        this.createSettings.black_value = selection === '0.3' ? '0.3' : '';
        this.createSettings.template_origin = 'custom';
    },
    setCreateTemperatureSelection() {
        const selection = this.createTemperatureSelection;
        this.createSettings.temperature_mode = selection === 'native' ? 'native' : selection === 'custom' ? 'custom' : 'preset';
        this.createSettings.temperature_choice = this.createSettings.temperature_mode === 'preset' ? selection : '';
        this.createSettings.custom_kelvin = '';
        this.createSettings.template_origin = 'custom';
    },
    applyCreateTemplate(template) {
        if (!template) return;
        const response = template === 'cie_l_d65' ? 'CIE L*' : 'DICOM';
        this.createWhiteSelection = 'native';
        this.createBlackSelection = 'native';
        this.createTemperatureSelection = template === 'dicom_gray' ? 'native' : '2';
        Object.assign(this.createSettings, { response, gamma: '', gamut: 'native', white_mode: 'native', white_value: '', black_mode: 'native', black_value: '', temperature_mode: template === 'dicom_gray' ? 'native' : 'preset', temperature_choice: template === 'dicom_gray' ? '' : '2', custom_kelvin: '', template_origin: template });
    },
    openPicker(policy = this.selectedPolicy) {
        if (!policy?.ready || policy.managedDefault) return;
        this.returnFocus = this.pickerOpen ? this.returnFocus : document.activeElement;
        this.pendingPolicy = policy;
        this.pickerOpen = true;
        this.$nextTick(() => this.$refs.pickerFirst?.focus());
    },
    closePicker() { this.pickerOpen = false; this.pendingPolicy = null; this.restoreFocus(); },
    startDrag(event, policy) {
        if (!policy.ready || policy.managedDefault) { event.preventDefault(); return; }
        this.endDrag();
        this.dragPolicy = policy;
        event.dataTransfer.effectAllowed = 'copy';
        event.dataTransfer.setData(policyDragType, String(policy.id));
        event.dataTransfer.setData('text/plain', policy.name);
        const preview = document.createElement('div');
        preview.className = 'native-policy-drag-preview';
        preview.setAttribute('aria-hidden', 'true');
        const icon = document.createElement('span');
        icon.className = 'np-drag-preview-icon';
        icon.innerHTML = policy.kind === 'qa'
            ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 8 4v6c0 5-8 9-8 9s-8-4-8-9V7l8-4Z"/><path d="m8 12 3 3 5-6"/></svg>'
            : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v4m0 12v4M2 12h4m12 0h4"/></svg>';
        const copy = document.createElement('div');
        copy.className = 'np-drag-preview-copy';
        const title = document.createElement('strong');
        title.textContent = policy.name;
        const summary = document.createElement('span');
        summary.textContent = `${policy.kind === 'qa' ? 'QA' : 'Calibration'} preset · v${policy.version}`;
        copy.append(title, summary);
        preview.append(icon, copy);
        preview.classList.toggle('theme-chroma', !!this.$el.closest('.theme-chroma'));
        document.body.append(preview);
        const origin = preview.getBoundingClientRect();
        // The browser fades its drag image. Render our own opaque, non-interactive
        // follower while preserving native HTML drag/drop and its copy cursor.
        const dragImage = document.createElement('canvas');
        dragImage.width = dragImage.height = 1;
        dragImage.style.cssText = 'position:fixed;top:0;left:0;pointer-events:none';
        document.body.append(dragImage);
        event.dataTransfer.setDragImage(dragImage, 0, 0);
        const move = ({ clientX, clientY, target }) => {
            const size = preview.getBoundingClientRect();
            // The desktop shell uses CSS zoom; drag coordinates are viewport pixels.
            const scale = size.width / preview.offsetWidth || 1;
            const x = Math.max(8, Math.min(clientX + 18, window.innerWidth - size.width - 8));
            const node = target?.closest?.('[data-policy-target]');
            const bounds = node?.getBoundingClientRect();
            let nextY = bounds ? Math.max(clientY + 20, bounds.bottom + 12) : clientY + 20;
            if (bounds && nextY + size.height > window.innerHeight - 8) nextY = bounds.top - size.height - 12;
            const y = Math.max(8, Math.min(nextY, window.innerHeight - size.height - 8));
            preview.style.transform = `translate3d(${(x - origin.left) / scale}px, ${(y - origin.top) / scale}px, 0)`;
        };
        move(event);
        document.addEventListener('dragover', move, true);
        this.dragPreviewCleanup = () => {
            document.removeEventListener('dragover', move, true);
            preview.remove();
            dragImage.remove();
        };
    },
    endDrag() { this.dragPreviewCleanup?.(); this.dragPreviewCleanup = null; window.clearTimeout(this.hoverExpandTimer); this.hoverExpandTimer = null; this.dragPolicy = null; this.hoverTarget = null; },
    dragOver(event, node) {
        const policy = this.dragPolicy;
        if (!this.canAttach(policy, node)) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'copy';
        this.hoverTarget = `${node.type}-${node.id}`;
        if (node.type !== 'workstation' && this.collapsedNodes[`${node.type}-${node.id}`] && !this.hoverExpandTimer) {
            this.hoverExpandTimer = window.setTimeout(() => {
                this.collapsedNodes = { ...this.collapsedNodes, [`${node.type}-${node.id}`]: false };
                this.hoverExpandTimer = null;
            }, 350);
        }
    },
    dragLeave(event, node) {
        if (!event.currentTarget.contains(event.relatedTarget)) {
            this.hoverTarget = null;
            window.clearTimeout(this.hoverExpandTimer);
            this.hoverExpandTimer = null;
        }
    },
    drop(event, node) {
        const id = event.dataTransfer.getData(policyDragType);
        const policy = this.policyById(id);
        this.endDrag();
        if (!this.canAttach(policy, node)) return;
        event.preventDefault();
        this.openImpact(policy, node);
    },
    async openImpact(policy, node) {
        if (!this.canAttach(policy, node)) return;
        if (!this.pickerOpen) this.returnFocus = document.activeElement;
        this.impactRequest?.abort();
        const generation = ++this.impactGeneration;
        this.impactRequest = new AbortController();
        this.pendingPolicy = policy;
        this.pendingTarget = node;
        this.pickerOpen = false;
        this.impactOpen = true;
        this.$nextTick(() => this.$refs.closeImpact?.focus());
        this.impactBusy = true;
        this.impactError = '';
        this.impact = null;
        try {
            const path = this.impactUrlTemplate.replace('__POLICY__', encodeURIComponent(policy.id));
            const url = `${path}?scope_type=${encodeURIComponent(node.type)}&scope_id=${encodeURIComponent(node.id)}`;
            const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: this.impactRequest.signal });
            const data = await response.json();
            if (generation !== this.impactGeneration) return;
            if (!response.ok) throw new Error(data.message || 'Impact preview is unavailable.');
            this.impact = data;
        } catch (error) { if (generation === this.impactGeneration && error.name !== 'AbortError') this.impactError = error.message; }
        finally { if (generation === this.impactGeneration) { this.impactBusy = false; if (this.impact) this.$nextTick(() => this.$refs.confirmAttach?.focus()); } }
    },
    closeImpact() { this.impactRequest?.abort(); this.impactGeneration++; this.impactOpen = false; this.pendingTarget = null; this.pendingPolicy = null; this.impact = null; this.restoreFocus(); },
    async persist(form, successMeta = null) {
        this.persistBusy = true;
        this.persistError = '';
        this.persistNotice = '';
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) {
                const data = await response.json().catch(() => ({}));
                const firstError = Object.values(data.errors || {}).flat()[0];
                throw new Error(firstError || data.message || (response.status === 409 ? 'This policy changed. Refresh and review the latest revision.' : 'Could not save this change.'));
            }
            if (successMeta) {
                try { window.sessionStorage.setItem('native-policy-feedback', JSON.stringify(successMeta)); } catch { /* Navigation still works. */ }
            }
            this.persistNotice = 'Saved. Updating policy view…';
            await new Promise((resolve) => window.setTimeout(resolve, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 150));
            const destination = new URL(response.url || window.location.href, window.location.href);
            if (destination.pathname === '/policies') {
                const current = new URL(window.location.href);
                if (current.searchParams.has('facility_id')) destination.searchParams.set('facility_id', current.searchParams.get('facility_id'));
                if (destination.searchParams.has('policy_id') || this.activeKind) destination.searchParams.set('kind', this.activeKind || this.createKind);
                if (this.selectedPolicy && Number(destination.searchParams.get('policy_id')) === Number(this.selectedPolicy.id) && this.catalogWorkstation) destination.searchParams.set('reference_workstation_id', this.catalogWorkstation);
            }
            await window.Perfectlum.navigateDesktop(destination.toString());
        } catch (error) { this.persistError = error.message; }
        finally { this.persistBusy = false; this.saving = false; }
    },
    async confirmAttach() {
        if (!this.impact || !this.pendingTarget || !this.pendingPolicy || this.persistBusy) return;
        const form = this.$refs.attachForm;
        form.action = this.assignUrlTemplate.replace('__POLICY__', encodeURIComponent(this.pendingPolicy.id));
        form.elements.scope_type.value = this.pendingTarget.type;
        form.elements.scope_id.value = this.pendingTarget.id;
        await this.persist(form, { key: `${this.pendingTarget.type}-${this.pendingTarget.id}`, notice: `${this.pendingPolicy.name} attached to ${this.pendingTarget.name}.` });
        if (this.persistError) this.impactError = this.persistError;
    },
    removeAssignment(assignment) {
        if (!assignment) return;
        const node = this.nodes.find((item) => item.type === assignment.scope_type && Number(item.id) === Number(assignment.scope_id));
        const candidates = node?.type === 'workstation'
            ? [{ type: 'workgroup', id: node.workgroupId }, { type: 'facility', id: node.facilityId }]
            : node?.type === 'workgroup' ? [{ type: 'facility', id: node.facilityId }] : [];
        const managed = this.managedDefaultFor(assignment.kind);
        this.removeFallback = candidates.map((item) => this.directAssignment(item, assignment.kind)).find(Boolean)
            || (managed ? { policy_name: managed.name, policy_version: managed.version, managedDefault: true } : null);
        this.removePending = { ...assignment, nodeName: node?.name || `${assignment.scope_type} #${assignment.scope_id}` };
        this.returnFocus = document.activeElement;
        this.removeOpen = true;
        this.$nextTick(() => this.$refs.confirmRemove?.focus());
    },
    closeRemove() { this.removeOpen = false; this.removePending = null; this.removeFallback = null; this.restoreFocus(); },
    async confirmRemove() {
        const assignment = this.removePending;
        if (!assignment || this.persistBusy) return;
        const form = this.$refs.removeForm;
        form.action = this.unassignUrlTemplate.replace('__ASSIGNMENT__', encodeURIComponent(assignment.id));
        form.elements.expected_policy_id.value = assignment.policy_id;
        form.elements.expected_policy_version.value = assignment.policy_version;
        await this.persist(form, { key: `${assignment.scope_type}-${assignment.scope_id}`, notice: `Override removed from ${assignment.nodeName}. ${this.removeFallback ? `${this.removeFallback.policy_name} now takes effect.` : 'No ancestor policy is assigned.'}` });
    },
    async reapply(node) {
        const state = this.targetState(node);
        if (!state || state.state !== 'conflict' || !state.policy_id || !state.policy_version) return;
        const managedItems = state.kind === 'calibration' ? 'settings and managed calibration schedule' : 'settings';
        if (!await confirmPolicyAction({ title: 'Reapply policy?', message: `Reapply policy ${managedItems} to ${node.name}? This overwrites the conflicting manual or client values named in its status.`, confirmLabel: 'Reapply policy' })) return;
        const form = this.$refs.reapplyForm;
        form.action = this.reapplyUrlTemplate.replace('__POLICY__', encodeURIComponent(state.policy_id));
        form.elements.workstation_id.value = node.id;
        form.elements.expected_version.value = state.policy_version;
        await this.persist(form, { notice: 'Policy reapply queued. Awaiting client confirmation.' });
    },
    markDirty(event) {
        this.dirty = true;
        if (event?.target?.name?.startsWith('settings[')) this.settings.template_origin = 'custom';
    },
    async saveEditor(event) {
        const form = event.target;
        const invalid = [...form.elements].find((element) => element.willValidate && !element.checkValidity());
        if (invalid) {
            this.activeTab = invalid.name.startsWith('schedule[') ? 'schedule' : 'settings';
            this.$nextTick(() => invalid.reportValidity());
            return;
        }
        this.saving = true;
        await this.persist(form, { notice: 'Policy revision saved. Assigned workstations are being reevaluated.' });
    },
    async saveCreate(event) {
        event.preventDefault();
        if (this.createStep !== 2) { await this.nextCreate(); return; }
        const invalid = [...event.target.elements].find((element) => element.willValidate && !element.checkValidity());
        if (invalid) {
            if (invalid === this.$refs.createFacility || invalid === this.$refs.createName) {
                this.createStep = 1;
                this.$nextTick(() => invalid.reportValidity());
            } else invalid.reportValidity();
            return;
        }
        await this.persist(event.target, { notice: this.createManaged ? 'Qubyx managed default published for all Facilities.' : 'Policy saved. Attach it to a target to use these settings.' });
    },
    async saveQaNextDate(event) {
        const form = event.target;
        if (!form.reportValidity()) return;
        await this.persist(form, { notice: 'Next QA date queued for PerfectLum sync. Client execution is unconfirmed.', tab: 'schedule' });
    },
    async saveAction(event, action) {
        if (action === 'archive' && !await confirmPolicyAction({ title: 'Archive this policy?', message: 'Archive this policy? Workstations will fall back to the nearest ancestor policy.', confirmLabel: 'Archive policy', tone: 'rose' })) return;
        await this.persist(event.target, { notice: action === 'archive' ? 'Policy archived. Assigned workstations are being reevaluated.' : 'Policy duplicated as an unassigned preset.' });
    },
    async restoreRevision(event, version) {
        if (!await confirmPolicyAction({ title: 'Restore revision?', message: `Restore revision ${version} as a new revision? Assigned workstations will be reevaluated.`, confirmLabel: 'Restore revision' })) return;
        await this.persist(event.target, { notice: `Revision ${version} restored as a new revision.`, tab: 'activity' });
    },
    restoreFocus() { this.$nextTick(() => this.returnFocus?.isConnected && this.returnFocus.focus()); },
    trapTab(event) {
        if (event.key !== 'Tab') return;
        const dialog = event.target.closest('[role="dialog"]');
        if (!dialog) return;
        const focusable = [...dialog.querySelectorAll('button:not(:disabled),input:not(:disabled),select:not(:disabled),textarea:not(:disabled),a[href]')].filter((element) => element.offsetParent !== null);
        if (!focusable.length) return;
        const first = focusable[0], last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    },
    escape(event, modal) {
        if (event.key !== 'Escape') return;
        if (modal === 'impact' && this.impactOpen) this.closeImpact();
        if (modal === 'create' && this.createOpen) this.closeCreate();
        if (modal === 'picker' && this.pickerOpen) this.closePicker();
        if (modal === 'remove' && this.removeOpen) this.closeRemove();
    },
})), { once: true });
