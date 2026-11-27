@once
<script>
window.qbxLuminanceAlertState = () => ({
    luminanceAlertId: null, luminanceAlertRequestedId: null,
    luminanceAlert: {limit: '', unit: ''}, luminanceAlertSnapshot: null, luminanceAlertEvidence: {state: 'disabled'},
    luminanceAlertLoading: false, luminanceAlertSaving: false,
    luminanceAlertError: '', luminanceAlertMessage: '',
    async loadLuminanceAlert(id) {
        const requested = Number(String(id || '').replace(/^di-/, ''));
        this.luminanceAlertRequestedId = requested;
        this.luminanceAlertId = null; this.luminanceAlert = {limit: '', unit: ''}; this.luminanceAlertSnapshot = null;
        this.luminanceAlertError = ''; this.luminanceAlertMessage = '';
        if (!Number.isSafeInteger(requested) || requested < 1) return;
        this.luminanceAlertLoading = true;
        try {
            const response = await fetch(`/displaysettings/luminance/${requested}`, {headers: {'Accept':'application/json'}, cache:'no-store'});
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Unable to load luminance settings.');
            if (this.luminanceAlertRequestedId !== requested) return;
            this.luminanceAlert = {limit: data.limit === null ? '' : String(Number(data.limit)), unit: data.unit || ''};
            this.luminanceAlertEvidence = data.evidence || {state:'disabled'};
            this.luminanceAlertId = requested;
            this.luminanceAlertSnapshot = JSON.stringify(this.luminanceAlert);
        } catch (error) {
            if (this.luminanceAlertRequestedId === requested) this.luminanceAlertError = error.message;
        } finally {
            if (this.luminanceAlertRequestedId === requested) this.luminanceAlertLoading = false;
        }
    },
    hasUnsavedLuminanceAlert() {
        return this.luminanceAlertId !== null && this.luminanceAlertSnapshot !== null
            && this.luminanceAlertSnapshot !== JSON.stringify(this.luminanceAlert);
    },
    discardLuminanceAlert() {
        if (this.luminanceAlertSnapshot !== null) this.luminanceAlert = JSON.parse(this.luminanceAlertSnapshot);
        this.luminanceAlertError = ''; this.luminanceAlertMessage = '';
    },
    async saveLuminanceAlert() {
        if (!this.luminanceAlertId || this.luminanceAlertSaving || !this.displayDetail?.permissions?.edit) return;
        const id = this.luminanceAlertId;
        this.luminanceAlertSaving = true; this.luminanceAlertError = ''; this.luminanceAlertMessage = '';
        try {
            const response = await fetch(`/displaysettings/luminance/${id}`, {method:'POST',
                headers: {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':@json(csrf_token())},
                body: JSON.stringify({limit:this.luminanceAlert.limit,unit:this.luminanceAlert.unit})});
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Unable to save luminance settings.');
            if (this.luminanceAlertRequestedId !== id) return;
            await this.loadLuminanceAlert(id);
            this.luminanceAlertMessage = data.message;
        } catch (error) {
            if (this.luminanceAlertRequestedId === id) this.luminanceAlertError = error.message;
        } finally { this.luminanceAlertSaving = false; }
    },
    luminanceAlertAssessment() {
        const evidence = this.luminanceAlertEvidence || {};
        if (this.luminanceAlertLoading) return 'Loading luminance settings…';
        if (evidence.state === 'disabled') return 'No luminance limit configured for this display.';
        if (evidence.state === 'evaluated') return `Latest deviation: ${evidence.value} ${evidence.unit === 'percent' ? '%' : 'cd/m²'} (limit ${evidence.limit}).`;
        return 'Waiting for a new measurement with a numeric calibration target.';
    }
});
</script>
@endonce
