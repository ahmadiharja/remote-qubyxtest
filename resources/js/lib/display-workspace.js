import '../../css/display-workspace.css';

// Delegate once. The desktop shell can replace the workspace or refresh its data in place.
const workspace = () => document.querySelector('.lum-display-workspace[data-display-id]');
const showTasks = (page) => {
    if (page?.isConnected) {
        window.Perfectlum.navigateDesktop(page.dataset.tasksUrl, { push: location.href !== page.dataset.tasksUrl });
    }
};

document.addEventListener('click', event => {
    const button = event.target.closest('[data-ld-calibrate],[data-ld-create],[data-ld-trends]');
    const page = button?.closest('.lum-display-workspace[data-display-id]');
    if (!page) return;
    const {displayId, displayName, facility, workgroup, workstation} = page.dataset;

    if (button.hasAttribute('data-ld-calibrate')) {
        window.AdditionalCalibration.open({
            displays: [displayId], names: [displayName], url: button.dataset.url,
            illustration: button.dataset.art,
            csrf: document.querySelector('meta[name="csrf-token"]').content,
            onQueued: () => showTasks(page),
        });
    } else if (button.hasAttribute('data-ld-trends')) {
        window.dispatchEvent(new CustomEvent('open-hierarchy', {
            detail: {type:'display', id:Number(displayId), tab:'history', inspect:true, view:'metrics'},
        }));
    } else {
        const qa = button.dataset.ldCreate === 'qa';
        window.openTaskEditorWithPayload({
            id: 0, displays: [displayId], facility2: facility, workgroup2: workgroup, workstation2: workstation,
            manual_task_group: qa ? 'calibration' : 'scheduler',
            ...(qa ? {tasktype:'con'} : {}),
        }, {title: qa ? 'Run QA · Select a check' : 'Add scheduled task'});
    }
});

window.addEventListener('task-saved', () => showTasks(workspace()));
window.addEventListener('display-record-saved', event => {
    const page = workspace();
    if (page && Number(page.dataset.displayId) === Number(event.detail?.id)) page.dataset.changed = 'true';
});
window.addEventListener('hierarchy-closed', () => {
    if (workspace()?.dataset.changed === 'true') {
        window.Perfectlum.navigateDesktop(location.href, { push: false, preserveScroll: true });
    }
});
