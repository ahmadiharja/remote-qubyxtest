const workstation = () => document.querySelector('.lum-workstation-workspace[data-workstation]');

function showTasks(page) {
    if (!page?.isConnected) return;
    window.Perfectlum.navigateDesktop(page.dataset.tasksUrl, { push: location.href !== page.dataset.tasksUrl });
}

// The picker selects a single authorized display. The existing editor or calibration
// confirmation then handles validation, submission, and any client restrictions.
function openAction(page, trigger, choice) {
    const { facility, workgroup, workstation } = page.dataset;
    const displayId = choice.dataset.wsTarget;
    const action = trigger.dataset.wsAction;
    if (action === 'calibrate') {
        window.AdditionalCalibration.open({
            displays: [displayId], names: [choice.dataset.wsLabel], url: trigger.dataset.url,
            illustration: trigger.dataset.art,
            csrf: document.querySelector('meta[name="csrf-token"]').content,
            onQueued: () => showTasks(page),
        });
        return;
    }
    const qa = action === 'qa';
    window.openTaskEditorWithPayload({
        id: 0, displays: [displayId], facility2: facility, workgroup2: workgroup, workstation2: workstation,
        manual_task_group: qa ? 'calibration' : 'scheduler',
        ...(qa ? {tasktype: 'con'} : {}),
    }, {title: qa ? 'Run QA · Select a check' : 'Add scheduled task'});
}

document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-ws-action]');
    const page = trigger?.closest('.lum-workstation-workspace');
    const picker = page?.querySelector('dialog.ws-picker');
    if (!picker) return;

    const choices = picker.querySelectorAll('[data-ws-target]');
    if (choices.length === 1) return openAction(page, trigger, choices[0]);
    picker.onclick = event => {
        const choice = event.target.closest('[data-ws-target]');
        if (!choice && !event.target.closest('[data-ws-dismiss]') && event.target !== picker) return;
        picker.close();
        if (choice) openAction(page, trigger, choice);
    };
    picker.dataset.liveEditing = 'true';
    picker.addEventListener('close', () => { delete picker.dataset.liveEditing; }, {once: true});
    picker.showModal();
});

window.addEventListener('task-saved', () => showTasks(workstation()));
window.addEventListener('entity-profile-saved', event => {
    const page = workstation();
    if (page && event.detail?.type === 'workstation' && Number(page.dataset.workstation) === Number(event.detail.id)) {
        window.Perfectlum.navigateDesktop(location.href, {push: false, preserveScroll: true});
    }
});
