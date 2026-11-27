(() => {
    if (window.PerfectlumWorkstationPatch) return;
    const application = ['name', 'workgroup_id', 'Language', 'RemindMinutes', 'units', 'LumUnits', 'AmbientLight', 'AmbientStable', 'StartEnergySaveMode', 'EndEnergySaveMode', 'DataBaseSynchronizationInterval', 'backupPeriod', 'UseScheduler', 'PutDisplaysToEnergySaveMode', 'AutoSwitchOffDisplay', 'UpdateSoftwareAutomaticaly'];
    const location = ['Facility', 'Department', 'Room', 'ResponsiblePersonName', 'ResponsiblePersonCity', 'ResponsiblePersonAddress', 'ResponsiblePersonEmail', 'ResponsiblePersonPhoneNumber'];
    const booleans = new Set(['UseScheduler', 'PutDisplaysToEnergySaveMode', 'AutoSwitchOffDisplay', 'UpdateSoftwareAutomaticaly']);
    const serialize = (key, value) => booleans.has(key)
        ? ([true, 1, '1', 'true'].includes(value) ? '1' : '0') : String(value ?? '');

    // The editor owns these two sections only. An old loaded value is never an edit.
    function build(current, baseline, touched, canMove = false) {
        const changes = new Set(touched);
        const result = {};
        for (const [section, fields] of [['app', application], ['location', location]]) {
            const patch = {};
            for (const key of fields) {
                if (!changes.has(key) || (key === 'workgroup_id' && !canMove)) continue;
                const value = serialize(key, current[key]);
                if (value !== serialize(key, baseline[key])) patch[key] = value;
            }
            if (section === 'app' && Object.hasOwn(patch, 'AmbientLight')) patch._ambient_unit = String(current.LumUnits || 'cd');
            if (Object.keys(patch).length) result[section] = patch;
        }
        return result;
    }
    window.PerfectlumWorkstationPatch = Object.freeze({build});
})();
