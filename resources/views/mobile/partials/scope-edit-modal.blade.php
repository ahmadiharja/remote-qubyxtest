@once
    <script>
        window.MobileScopeEdit = window.MobileScopeEdit || {
            open(type, id, options = {}) {
                const scopeType = String(type || '').toLowerCase();
                if (scopeType === 'facility') {
                    return window.MobileFacilityModal?.open?.(id, { ...options, mode: 'edit' });
                }
                if (scopeType === 'workgroup') {
                    return window.MobileWorkgroupModal?.open?.(id, { ...options, mode: 'edit' });
                }
                if (scopeType === 'workstation') {
                    return window.MobileWorkstationModal?.open?.(id, { ...options, mode: 'edit' });
                }
                window.notify?.('failed', 'Unsupported mobile scope edit.');
                return null;
            },
        };
    </script>
@endonce
