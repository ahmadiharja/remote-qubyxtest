<script>
function alertLuminanceSettings() {
    return {
        canManage: @json($canManageAlertSettings),
        activeDisplayTab: 'settings',
        displaySearch: '',
        displayRows: [],
        displayPage: 1,
        displayTotal: 0,
        displayPageSize: 25,
        displayListLoading: false,
        displayListError: '',
        displayListRequest: 0,
        selectedId: '',
        selectedDisplay: null,
        luminanceAlertId: null,
        luminanceAlert: { limit: '', unit: '', evidence: { state: 'disabled' } },
        luminanceAlertLoading: false,
        luminanceAlertSaving: false,
        luminanceAlertRequest: 0,
        luminanceAlertError: '',
        luminanceAlertMessage: '',
        get current() { return { type: 'display', id: this.selectedId }; },
        get displayDetail() { return { permissions: { edit: this.canManage } }; },
        csrfToken() { return document.querySelector('meta[name="csrf-token"]')?.content || ''; },
        displayOptions() {
            const rows = [...this.displayRows];
            if (this.selectedDisplay && !rows.some(row => String(row.id) === String(this.selectedDisplay.id))) {
                rows.unshift(this.selectedDisplay);
            }
            return rows;
        },
        displayOptionLabel(row) {
            return `${row.name} · ${row.workstation} / ${row.workgroup} · ${row.facility} (#${row.id})`;
        },
        async loadDisplays(page = 1) {
            const request = ++this.displayListRequest;
            this.displayListLoading = true;
            this.displayListError = '';
            const params = new URLSearchParams({search: this.displaySearch.trim(), page: String(page)});
            try {
                const response = await Perfectlum.request(`/displaysettings/luminance?${params}`);
                if (request !== this.displayListRequest) { return; }
                this.displayRows = response.data || [];
                this.displayPage = response.page;
                this.displayTotal = response.total;
                this.displayPageSize = response.per_page;
            } catch (error) {
                if (request === this.displayListRequest) {
                    this.displayListError = error.message || 'Unable to load displays. Please retry.';
                }
            } finally {
                if (request === this.displayListRequest) { this.displayListLoading = false; }
            }
        },
        async selectDisplay() {
            const selected = this.displayOptions().find(row => String(row.id) === String(this.selectedId));
            this.selectedDisplay = selected || null;
            if (!selected) {
                ++this.luminanceAlertRequest;
                this.luminanceAlertId = null;
                this.luminanceAlert = { limit: '', unit: '', evidence: {state: 'disabled'} };
                this.luminanceAlertLoading = false;
                this.luminanceAlertError = '';
                this.luminanceAlertMessage = '';
                return;
            }
            await this.loadLuminanceAlert(selected.id);
        },
            async loadLuminanceAlert(id) {
                const request = ++this.luminanceAlertRequest;
                this.luminanceAlertId = null;
                this.luminanceAlert = { limit: '', unit: '', evidence: { state: 'disabled' } };
                this.luminanceAlertLoading = true;
                this.luminanceAlertError = '';
                this.luminanceAlertMessage = '';
                try {
                    const response = await Perfectlum.request(`/displaysettings/luminance/${id}`);
                    if (request !== this.luminanceAlertRequest || this.current.type !== 'display'
                        || String(this.current.id) !== String(id)) { return; }
                    this.luminanceAlert = {
                        limit: response.limit === null || response.limit === undefined ? '' : String(Number(response.limit)),
                        unit: response.unit ?? '',
                        evidence: response.evidence || { state: 'pending' },
                    };
                    this.luminanceAlertId = id;
                } catch (error) {
                    if (request === this.luminanceAlertRequest && String(this.current.id) === String(id)) {
                        this.luminanceAlertError = error.message || 'Unable to load luminance alert settings. Please retry.';
                    }
                } finally {
                    if (request === this.luminanceAlertRequest) { this.luminanceAlertLoading = false; }
                }
            },

            luminanceAlertAssessment() {
                if (this.luminanceAlertLoading) { return 'Loading luminance alert settings…'; }
                const evidence = this.luminanceAlert.evidence || {};
                if (evidence.state === 'disabled') { return 'No luminance limit is configured. This alert is disabled.'; }
                if (evidence.state === 'evaluated') {
                    return `Latest assessment: ${evidence.status === 2 ? 'Outside limit' : 'Within limit'}. Target ${evidence.target} cd/m², measured ${evidence.measured} cd/m²; deviation ${Number(evidence.value).toFixed(3)} ${evidence.unit === 'percent' ? '%' : 'cd/m²'}.`;
                }
                if (evidence.state === 'unavailable') {
                    return 'The latest report has no usable numeric target and measurement. A native target cannot be assessed.';
                }
                return 'The saved limit will be assessed when a new measurement arrives.';
            },

            async saveLuminanceAlert() {
                const id = this.current.id;
                if (this.current.type !== 'display' || !this.displayDetail?.permissions?.edit
                    || this.luminanceAlertLoading || this.luminanceAlertSaving
                    || this.luminanceAlertId === null || String(this.luminanceAlertId) !== String(id)) { return; }
                this.luminanceAlertError = '';
                this.luminanceAlertMessage = '';
                const value = String(this.luminanceAlert.limit ?? '').trim();
                const unit = this.luminanceAlert.unit;
                if (value !== '') {
                    const number = Number(value);
                    if (!Number.isFinite(number) || number < 0 || number > 1000000) {
                        this.luminanceAlertError = 'Enter a deviation from 0 to 1,000,000, or leave it empty to disable the alert.';
                        return;
                    }
                    if (!['absolute', 'percent'].includes(unit)) {
                        this.luminanceAlertError = 'Choose cd/m² or % for this limit.';
                        return;
                    }
                    if (unit === 'percent' && number > 100) {
                        this.luminanceAlertError = 'Percentage deviation must be between 0 and 100.';
                        return;
                    }
                }
                this.luminanceAlertSaving = true;
                const form = new FormData();
                form.append('_token', this.csrfToken());
                form.append('limit', value);
                form.append('unit', value === '' ? '' : unit);
                try {
                    const response = await Perfectlum.postForm(`/displaysettings/luminance/${id}`, form);
                    if (this.current.type !== 'display' || String(this.current.id) !== String(id)) { return; }
                    await this.loadLuminanceAlert(id);
                    if (this.current.type === 'display' && String(this.current.id) === String(id)) {
                        this.luminanceAlertMessage = response.message || 'Luminance alert saved for this display.';
                    }
                } catch (error) {
                    if (this.current.type === 'display' && String(this.current.id) === String(id)) {
                        this.luminanceAlertError = error.message || 'Unable to save luminance alert settings.';
                    }
                } finally {
                    this.luminanceAlertSaving = false;
                }
            },

    };
}
</script>
