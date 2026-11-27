<nav id="mobile-bottom-nav" class="mobile-native-bottom-nav" aria-label="Mobile navigation">
    <a href="{{ route('mobile.dashboard') }}" class="mobile-native-nav-item {{ ($activeTab ?? 'dashboard') === 'dashboard' ? 'active' : '' }}" data-mobile-bottom-key="dashboard">
        <i data-lucide="layout-grid" class="mobile-native-nav-icon"></i>
        <span>Home</span>
    </a>
    <a href="{{ route('mobile.calibration') }}" class="mobile-native-nav-item {{ ($activeTab ?? '') === 'calibration' ? 'active' : '' }}" data-mobile-bottom-key="calibration">
        <i data-lucide="crosshair" class="mobile-native-nav-icon"></i>
        <span>Calibrations</span>
    </a>
    <a href="{{ route('mobile.schedule') }}" class="mobile-native-nav-item {{ ($activeTab ?? '') === 'schedule' ? 'active' : '' }}" data-mobile-bottom-key="schedule">
        <i data-lucide="calendar-clock" class="mobile-native-nav-icon"></i>
        <span>Schedule</span>
    </a>
    <a href="{{ route('mobile.profile') }}" class="mobile-native-nav-item {{ ($activeTab ?? '') === 'profile' ? 'active' : '' }}" data-mobile-bottom-key="profile">
        <i data-lucide="user-round" class="mobile-native-nav-icon"></i>
        <span>Profile</span>
    </a>
</nav>

<div id="mobile-native-menu-overlay" class="mobile-native-menu-overlay" hidden></div>
<aside id="mobile-native-menu-sheet" class="mobile-native-menu-sheet" aria-hidden="true" aria-label="Mobile menu">
    <div class="mobile-native-sheet-handle"></div>
    <div class="mobile-native-sheet-head">
        <h3>Navigation</h3>
    </div>
    <div class="mobile-native-sheet-menu">
        <a href="{{ route('mobile.workspace') }}" class="mobile-native-sheet-item">
            <i data-lucide="search"></i>
            <span>Workspace</span>
        </a>
        <a href="{{ route('mobile.facilities') }}" class="mobile-native-sheet-item">
            <i data-lucide="building-2"></i>
            <span>Facilities</span>
        </a>
        <a href="{{ route('mobile.displays') }}" class="mobile-native-sheet-item">
            <i data-lucide="monitor"></i>
            <span>Displays</span>
        </a>
        <a href="{{ route('mobile.histories') }}" class="mobile-native-sheet-item">
            <i data-lucide="file-text"></i>
            <span>Reports</span>
        </a>
        <a href="{{ route('mobile.tasks') }}" class="mobile-native-sheet-item">
            <i data-lucide="list-checks"></i>
            <span>Tasks</span>
        </a>
        <a href="{{ route('mobile.alerts') }}" class="mobile-native-sheet-item">
            <i data-lucide="bell"></i>
            <span>Alerts</span>
        </a>
        <div class="mobile-native-sheet-divider"></div>
        @if(in_array(session('role'), ['super', 'admin']))
        <a href="{{ route('mobile.settings') }}" class="mobile-native-sheet-item">
            <i data-lucide="settings"></i>
            <span>Settings</span>
        </a>
        @endif
    </div>
</aside>

@once
    @push('scripts')
        <script>
            (() => {
                const bootNativeMenu = () => {
                    const overlay = document.getElementById('mobile-native-menu-overlay');
                    const sheet = document.getElementById('mobile-native-menu-sheet');
                    if (!overlay || !sheet || sheet.dataset.bound === '1') return;
                    sheet.dataset.bound = '1';

                    const closeSheet = () => {
                        overlay.hidden = true;
                        overlay.classList.remove('open');
                        sheet.classList.remove('open');
                        sheet.setAttribute('aria-hidden', 'true');
                    };

                    const openSheet = () => {
                        overlay.hidden = false;
                        requestAnimationFrame(() => {
                            overlay.classList.add('open');
                            sheet.classList.add('open');
                            sheet.setAttribute('aria-hidden', 'false');
                        });
                    };

                    window.openMobileNativeMenu = openSheet;
                    window.closeMobileNativeMenu = closeSheet;
                    overlay.addEventListener('click', closeSheet);

                    // close sheet when navigating to a link inside it
                    sheet.querySelectorAll('a').forEach(a => {
                        a.addEventListener('click', closeSheet);
                    });
                };

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', bootNativeMenu, { once: true });
                } else {
                    bootNativeMenu();
                }
            })();
        </script>
    @endpush
@endonce
