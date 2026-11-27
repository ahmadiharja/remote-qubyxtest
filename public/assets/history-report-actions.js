(() => {
    'use strict';
    if (window.PerfectlumReportActions) { window.PerfectlumReportActions.mount(); return; }
    let customRoot = document.getElementById('report-customizer');
    let activeMenu = null, sourceButton = null, reportUrl = null, inactivePanel = null, exporting = false;
    const reports = new Map();
    const root = () => customRoot;
    const form = () => root()?.querySelector('#report-custom-form');
    function mount() {
        if (!customRoot?.isConnected) customRoot = document.getElementById('report-customizer');
        document.querySelectorAll('#report-customizer').forEach(node => { if (node !== customRoot) node.remove(); });
        if (customRoot) document.body.append(customRoot);
    }
    function closeMenu(focus = false) {
        if (!activeMenu) return;
        activeMenu.querySelector('[data-report-menu]').hidden = true;
        const button = activeMenu.querySelector('[data-report-menu-toggle]');
        button.setAttribute('aria-expanded', 'false');
        activeMenu = null;
        if (focus) button.focus();
    }
    function validUrl(value) {
        try {
            const url = new URL(value, location.href);
            return url.origin === location.origin && /\/histories\/\d+\/preview$/.test(url.pathname) ? url : null;
        } catch { return null; }
    }
    function optionsUrl(download) {
        if (!reportUrl) return null;
        const url = new URL(reportUrl);
        const data = new FormData(form());
        ['template','paper','orientation'].forEach(key => url.searchParams.set(key, data.get(key)));
        if (data.get('template') === 'template2') url.searchParams.set('grid', data.get('grid'));
        else url.searchParams.delete('grid');
        [...url.searchParams.keys()].filter(key => key === 'sections' || key.startsWith('sections[')).forEach(key => url.searchParams.delete(key));
        data.getAll('sections[]').forEach(value => url.searchParams.append('sections[]', value));
        if (download) { url.searchParams.set('download', '1'); url.searchParams.delete('format'); }
        else { url.searchParams.delete('format'); url.searchParams.delete('download'); }
        return url;
    }
    function updatePreview() {
        root().querySelector('[data-report-grid-options]').hidden = form().elements.template.value === 'template1';
        const any = form().querySelector('input[name="sections[]"]:checked');
        root().querySelector('.report-custom-error').hidden = !!any;
        root().querySelector('[data-report-custom-preview]').href = any ? optionsUrl(false).href : '#';
        return !!any;
    }
    function remember(payload) {
        if (!payload?.id) return;
        reports.set(String(payload.id), payload);
        if (reports.size > 4) reports.delete(reports.keys().next().value);
    }
    async function exportPdf(url, download) {
        if (exporting) return;
        exporting = true;
        // Open synchronously within the user's click to retain normal popup permissions.
        const preview = download ? null : window.open('about:blank', '_blank');
        if (preview) preview.opener = null;
        const status = document.createElement('div'); status.className = 'report-export-status';
        status.setAttribute('role', 'status'); status.dataset.liveEditing = 'true'; status.textContent = 'Preparing PDF…'; document.body.append(status);
        try {
            const id = url.pathname.match(/\/histories\/(\d+)\/preview$/)[1];
            let report = reports.get(id);
            if (!report) {
                const response = await fetch(`/api/history-modal/${id}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('The report could not be loaded. Please sign in again if your session has expired.');
                report = await response.json(); remember(report);
            }
            const data = Object.fromEntries(['template','paper','orientation','grid'].map(key => [key,url.searchParams.get(key) || ({template:'template2',paper:'A4',orientation:'landscape',grid:'2x3'})[key]]));
            const sections = url.searchParams.getAll('sections[]');
            data.sections = sections.length ? sections : ['charts','measurements','questions','comments','signature'];
            if (data.template === 'template2' && data.sections.includes('charts')) {
                if (!window.PerfectlumReportPdfCharts) throw new Error('The chart renderer has not loaded. Please reload the page and try again.');
                data.charts = await window.PerfectlumReportPdfCharts.prepare(report,data);
            }
            url.searchParams.delete('format');
            const response = await fetch(url.href, { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json',Accept:'application/pdf','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content}, body:JSON.stringify(data) });
            if (!response.ok) throw new Error(response.status === 413 || response.status === 422 ? 'The report export is too large or invalid. Please adjust the selected sections and try again.' : 'The PDF could not be created. Please try again.');
            const blob = await response.blob();
            if (!blob.type.includes('application/pdf')) throw new Error('The server did not return a PDF. Please sign in again and retry.');
            const objectUrl = URL.createObjectURL(blob);
            if (download) {
                const link = document.createElement('a'); link.href = objectUrl;
                link.download = response.headers.get('Content-Disposition')?.match(/filename="([^"]+)"/)?.[1] || 'PerfectLum-report.pdf';
                document.body.append(link); link.click(); link.remove();
            } else if (preview) preview.location.replace(objectUrl);
            else { URL.revokeObjectURL(objectUrl); throw new Error('Allow popups for this site to open the report preview.'); }
            setTimeout(() => URL.revokeObjectURL(objectUrl), 300000);
            status.remove();
        } catch (error) {
            preview?.close(); status.removeAttribute('data-live-editing'); status.setAttribute('role','alert'); status.textContent = error.message;
            const close = document.createElement('button'); close.type='button'; close.textContent='Close'; close.addEventListener('click',()=>status.remove()); status.append(close);
        } finally { exporting = false; }
    }
    function closeCustomizer() {
        if (!root() || root().hidden) return;
        root().hidden = true;
        root().querySelector('[data-live-editing]').dataset.liveEditing = 'false';
        if (inactivePanel) inactivePanel.inert = false;
        inactivePanel = null;
        sourceButton?.focus({preventScroll:true});
    }
    function customize(group) {
        const url = validUrl(group.querySelector('[data-report-preview]').getAttribute('href'));
        if (!url || !root()) return;
        sourceButton = group.querySelector('[data-report-menu-toggle]');
        inactivePanel = group.closest('.rr-panel');
        closeMenu(); reportUrl = url.href; form().reset(); root().hidden = false;
        root().querySelector('[data-live-editing]').dataset.liveEditing = 'true';
        if (inactivePanel) inactivePanel.inert = true;
        updatePreview(); window.lucide?.createIcons();
        root().querySelector('[data-report-custom-close]').focus({preventScroll:true});
    }
    // Nested Alpine report panes stop bubbling clicks; capture keeps the same
    // delegated controls available in both standalone and nested reports.
    document.addEventListener('click', event => {
        const toggle = event.target.closest('[data-report-menu-toggle]');
        if (toggle) {
            const group = toggle.closest('[data-report-actions]');
            if (activeMenu === group) { closeMenu(true); return; }
            closeMenu();
            if (!validUrl(group.querySelector('[data-report-preview]').getAttribute('href'))) return;
            activeMenu = group; group.querySelector('[data-report-menu]').hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
            group.querySelector('[data-report-preview]').focus(); return;
        }
        if (event.target.closest('[data-report-customize]')) { customize(event.target.closest('[data-report-actions]')); return; }
        if (!event.target.closest('[data-report-actions]')) closeMenu();
        const exportLink = event.target.closest('[data-report-preview],[data-report-download],[data-report-custom-preview]');
        if (exportLink) {
            if (exportLink.hasAttribute('data-report-custom-preview') && !updatePreview()) { event.preventDefault(); return; }
            const url = validUrl(exportLink.getAttribute('href'));
            closeMenu();
            if (url) {
                event.preventDefault(); exportPdf(url, exportLink.hasAttribute('data-report-download')); return;
            }
        }
        if (event.target.closest('[data-report-custom-close]')) closeCustomizer();
        if (event.target.closest('[data-report-custom-reset]')) { form().reset(); updatePreview(); }
        if (event.target.closest('[data-report-custom-preview]') && !updatePreview()) event.preventDefault();
    }, true);
    document.addEventListener('change', event => {
        if (!event.target.closest('#report-custom-form')) return;
        if (event.target.name === 'template') form().elements.orientation.value = event.target.value === 'template1' ? 'portrait' : 'landscape';
        updatePreview();
    });
    document.addEventListener('submit', event => {
        if (event.target.id !== 'report-custom-form') return;
        event.preventDefault(); if (!updatePreview()) return;
        // A same-origin attachment keeps the report and customizer in place.
        const url = optionsUrl(true);
        exportPdf(url,true);
    });
    document.addEventListener('keydown', event => {
        if (root() && !root().hidden) {
            if (event.key === 'Escape') { event.preventDefault(); event.stopImmediatePropagation(); closeCustomizer(); }
            if (event.key === 'Tab') {
                const all = [...root().querySelectorAll('button,input,select,a[href]')].filter(el => !el.disabled && el.getClientRects().length);
                const first = all[0], last = all[all.length-1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            }
            return;
        }
        if (!activeMenu) return;
        if (event.key === 'Escape') { event.preventDefault(); event.stopImmediatePropagation(); closeMenu(true); }
        if (['ArrowDown','ArrowUp','Home','End'].includes(event.key)) {
            event.preventDefault(); const items = [...activeMenu.querySelectorAll('[role=menuitem]')];
            const i = items.indexOf(document.activeElement);
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? items.length-1 : (i + (event.key === 'ArrowUp' ? -1 : 1) + items.length) % items.length;
            items[next].focus();
        }
        if (event.key === 'Tab') closeMenu();
    }, true);
    window.PerfectlumReportActions = {close:closeCustomizer, mount, remember};
    mount();
})();
