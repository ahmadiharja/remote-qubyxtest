@php
    // Contextual sidebar: only children of the active parent section.
    // Group definitions live in App\Support\ShellNavigation (shared with the top bar).
    $shellGroups = \App\Support\ShellNavigation::groups($role ?? session('role'));
    $shellActiveMenu = \App\Support\ShellNavigation::activeMenu($activeMenu ?? $title ?? 'Dashboard');
    $shellActiveParent = \App\Support\ShellNavigation::activeParent($shellActiveMenu, $shellGroups);
    $shellChildren = \App\Support\ShellNavigation::activeChildren($shellActiveParent, $shellGroups);
    $shellActiveIcon = 'layout-grid';
    foreach ($shellGroups as $shellGroup) {
        if ($shellGroup['name'] === $shellActiveParent) {
            $shellActiveIcon = $shellGroup['icon'];
            break;
        }
    }
    $sidebarGroupLookup = array_map(fn ($group) => ['name' => $group['name'], 'items' => array_column($group['items'], 'name')], $shellGroups);
@endphp

<script>
    window.PerfectlumSidebar = window.PerfectlumSidebar || {
        storageKey() {
            const account = document.body?.dataset.desktopShellSignature?.split('|')[0] || 'browser';
            return `perfectlum.sidebar.collapsed.v1.${account}`;
        },
        storedCollapsed() {
            try {
                const value = localStorage.getItem(this.storageKey());
                return value === 'true' ? true : (value === 'false' ? false : null);
            } catch {
                return null;
            }
        },
        initialCollapsed(theme) {
            if (window.innerWidth < 1024 || theme !== 'perfectlum') return true;
            return this.storedCollapsed() ?? window.innerWidth < 1200;
        },
        persist(theme, collapsed) {
            if (theme !== 'perfectlum') return;
            try { localStorage.setItem(this.storageKey(), String(collapsed)); } catch {}
        },
        alpine(theme) {
            return {
                isMobile: window.innerWidth < 1024,
                sidebarCollapsed: this.initialCollapsed(theme),
                sidebarSelectedGroup: null,
                sidebarExpandedGroup: null,
                sidebarStateReady: false,
                sidebarReturnFocus: null,
                sidebarGroupForMenu(menu) {
                    const groups = @js($sidebarGroupLookup);
                    if (menu === 'Dashboard') return 'Dashboard';
                    if (menu === 'Profile Settings' && groups.some(group => group.name === 'Settings')) return 'Settings';
                    return groups.find(group => group.items.includes(menu))?.name || null;
                },
                syncSidebarActiveMenu(menu) {
                    const group = this.sidebarGroupForMenu(menu);
                    if (!this.sidebarStateReady) {
                        this.sidebarExpandedGroup = group;
                        this.sidebarStateReady = true;
                        return;
                    }
                    if (group) {
                        // Accordion follows the active page; exploration is allowed afterwards.
                        this.sidebarExpandedGroup = group;
                    }
                },
                toggleSidebarGroup(group) {
                    // Single-open accordion: clicking the open section closes it.
                    this.sidebarExpandedGroup = this.sidebarExpandedGroup === group ? null : group;
                },
                openSidebarGroup(group) {
                    // Collapsed rail icon: expand the sidebar and open that section.
                    this.sidebarExpandedGroup = group;
                    if (!this.isMobile && this.sidebarCollapsed) {
                        this.setDesktopSidebarCollapsed(false);
                    }
                },
                enterSidebarGroup(group) {
                    this.openSidebarGroup(group);
                },
                leaveSidebarGroup() {
                },
                setDesktopSidebarCollapsed(collapsed) {
                    this.sidebarCollapsed = collapsed;
                    if (!this.isMobile) window.PerfectlumSidebar.persist(this.theme, collapsed);
                },
                toggleSidebar() {
                    if (this.isMobile) {
                        this.sidebarCollapsed ? this.openMobileSidebar(document.activeElement) : this.closeMobileSidebar();
                    } else {
                        this.setDesktopSidebarCollapsed(!this.sidebarCollapsed);
                    }
                },
                openMobileSidebar(trigger) {
                    if (!this.isMobile) return;
                    this.sidebarReturnFocus = trigger || document.activeElement;
                    this.sidebarCollapsed = false;
                    this.$nextTick(() => document.getElementById('desktop-mobile-sidebar-close')?.focus());
                },
                closeMobileSidebar(restoreFocus = true) {
                    if (!this.isMobile) return;
                    this.sidebarCollapsed = true;
                    const returnFocus = this.sidebarReturnFocus;
                    this.sidebarReturnFocus = null;
                    if (restoreFocus) {
                        this.$nextTick(() => {
                            const trigger = returnFocus?.isConnected
                                ? returnFocus
                                : document.getElementById('desktop-mobile-sidebar-toggle');
                            trigger?.focus();
                        });
                    }
                },
                handleSidebarResize() {
                    const mobile = window.innerWidth < 1024;
                    if (mobile === this.isMobile) {
                        if (!mobile && this.theme === 'perfectlum' && window.PerfectlumSidebar.storedCollapsed() === null) {
                            this.sidebarCollapsed = window.innerWidth < 1200;
                        }
                        return;
                    }
                    const focusedElement = document.activeElement;
                    const focusWasInSidebar = document.getElementById('desktop-sidebar-shell')?.contains(focusedElement);
                    const focusedControl = focusedElement?.id;
                    this.isMobile = mobile;
                    this.sidebarCollapsed = mobile ? true : window.PerfectlumSidebar.initialCollapsed(this.theme);
                    this.sidebarReturnFocus = null;
                    if (!mobile && (focusWasInSidebar || focusedControl === 'desktop-mobile-sidebar-toggle')) {
                        this.$nextTick(() => document.getElementById('desktop-sidebar-toggle')?.focus());
                    } else if (mobile && (focusWasInSidebar || focusedControl === 'desktop-sidebar-toggle')) {
                        this.$nextTick(() => document.getElementById('desktop-mobile-sidebar-toggle')?.focus());
                    }
                },
                handleSidebarKeydown(event) {
                    if (!this.isMobile || this.sidebarCollapsed) return;
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        this.closeMobileSidebar();
                        return;
                    }
                    if (event.key !== 'Tab') return;
                    const sidebar = document.getElementById('desktop-sidebar-shell');
                    const focusable = Array.from(sidebar?.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])') || [])
                        .filter(element => element.getClientRects().length && !element.closest('[inert]'));
                    if (!focusable.length) return;
                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];
                    if (!sidebar.contains(document.activeElement) || (event.shiftKey && document.activeElement === first)) {
                        event.preventDefault();
                        (event.shiftKey ? last : first).focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                },
            };
        },
    };
</script>

<aside id="desktop-sidebar-shell"
       @keydown.window="handleSidebarKeydown($event)"
       x-init="syncSidebarActiveMenu(activeMenu); $watch('activeMenu', value => syncSidebarActiveMenu(value))"
       data-desktop-shell-signature="{{ $desktopShellSignature ?? '' }}"
       data-collapsed="true"
        :data-collapsed="sidebarCollapsed ? 'true' : 'false'"
        :role="isMobile ? 'dialog' : null"
        :aria-modal="isMobile && !sidebarCollapsed ? 'true' : null"
        aria-label="{{ __('Main navigation') }}"
        :inert="isMobile && sidebarCollapsed"
        class="relative flex flex-col self-stretch shrink-0 overflow-hidden border-r transition-[width] duration-300"
        style="width: var(--app-sidebar-rail-width, 68px)"
        :style="{ width: (isMobile || !sidebarCollapsed) ? 'var(--app-sidebar-width)' : 'var(--app-sidebar-rail-width)' }"
        :class="theme === 'perfectlum' ? 'border-[#E8EBF0] bg-white' : 'border-white/5 bg-[#0A0A0B]/95'">
     <script>
         (() => {
             const sidebar = document.currentScript.parentElement;
             const collapsed = window.PerfectlumSidebar.initialCollapsed(@js($currentPlatform ?? ($theme ?? 'perfectlum')));
             sidebar.dataset.collapsed = String(collapsed);
             sidebar.style.width = collapsed ? 'var(--app-sidebar-rail-width)' : 'var(--app-sidebar-width)';
         })();
     </script>
    <div class="sidebar-shell-body flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="flex justify-end px-3 pt-3 lg:hidden" x-show="isMobile" x-cloak>
            <button id="desktop-mobile-sidebar-close" type="button"
                    @click="closeMobileSidebar()" aria-label="{{ __('Close navigation') }}"
                    class="sidebar-mobile-close">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>
        {{-- Mobile drawer: parent shortcuts above the contextual list --}}
        <div class="sidebar-parent-chips lg:hidden" x-show="isMobile" x-cloak>
            @foreach ($shellGroups as $group)
                <a href="{{ \App\Support\ShellNavigation::landingFor($group['name'], $shellGroups) }}"
                   @click="if (isMobile) closeMobileSidebar(false)"
                   class="sidebar-chip{{ $group['name'] === $shellActiveParent ? ' is-active' : '' }}"
                   @if ($group['name'] === $shellActiveParent) aria-current="page" @endif>
                    {{ __($group['name']) }}
                </a>
            @endforeach
        </div>
        <div x-show="isMobile || !sidebarCollapsed" x-cloak class="sidebar-context">
            <span class="sidebar-context-icon"><i data-lucide="{{ $shellActiveIcon }}" aria-hidden="true"></i></span>
            <span class="sidebar-context-text">
                <strong>{{ __($shellActiveParent) }}</strong>
                <small>{{ count($shellChildren) }} {{ \Illuminate\Support\Str::plural('page', count($shellChildren)) }}</small>
            </span>
        </div>
        <nav class="sidebar-nav sidebar-context-nav min-h-0 flex-1 overflow-y-auto" :class="theme === 'perfectlum' ? 'sidebar-nav-scroll' : 'no-scrollbar'" aria-label="{{ __($shellActiveParent) }}">
            {{-- Expanded: children of the active parent only --}}
            <div x-show="isMobile || !sidebarCollapsed" x-cloak>
                <div class="sidebar-items" role="group" aria-label="{{ __($shellActiveParent) }}">
                    @foreach ($shellChildren as $item)
                        @if (!empty($item['url']))
                            <a href="{{ $item['url'] }}"
                               @click="if (isMobile) closeMobileSidebar(false)"
                               class="sidebar-item{{ $item['name'] === $shellActiveMenu ? ' is-active' : '' }}"
                               data-sidebar-hover-label="{{ __($item['name']) }}"
                               aria-label="{{ __($item['name']) }}"
                               @if ($item['name'] === $shellActiveMenu) aria-current="page" @endif
                               :aria-current="activeMenu === @js($item['name']) ? 'page' : null"
                               :class="{ 'is-active': activeMenu === @js($item['name']) }">
                                <i data-lucide="{{ $item['icon'] }}" class="shrink-0" aria-hidden="true"></i>
                                <span class="sidebar-item-label">{{ __($item['name']) }}</span>
                                @if ($item['name'] === 'Policies')
                                    <span class="sidebar-item-new" aria-hidden="true">{{ __('New') }}</span>
                                @endif
                            </a>
                        @else
                            <span class="sidebar-item is-disabled" aria-disabled="true" title="{{ __('Planned') }}" aria-label="{{ __($item['name']) }}">
                                <i data-lucide="{{ $item['icon'] }}" class="shrink-0" aria-hidden="true"></i>
                                <span class="sidebar-item-label">{{ __($item['name']) }}</span>
                                <span class="sidebar-item-soon">{{ __('Soon') }}</span>
                            </span>
                        @endif
                    @endforeach
                </div>
            </div>
            {{-- Collapsed: icon-only children of the active parent --}}
            <div x-show="!isMobile && sidebarCollapsed" x-cloak class="sidebar-railicons" role="group" aria-label="{{ __($shellActiveParent) }}">
                @foreach ($shellChildren as $item)
                    @if (!empty($item['url']))
                        <a href="{{ $item['url'] }}"
                           class="sidebar-railicon{{ $item['name'] === $shellActiveMenu ? ' is-active' : '' }}"
                           data-sidebar-hover-label="{{ __($item['name']) }}"
                           aria-label="{{ __($item['name']) }}"
                           @if ($item['name'] === $shellActiveMenu) aria-current="page" @endif
                           :aria-current="activeMenu === @js($item['name']) ? 'page' : null"
                           :class="{ 'is-active': activeMenu === @js($item['name']) }">
                            <i data-lucide="{{ $item['icon'] }}" aria-hidden="true"></i>
                        </a>
                    @endif
                @endforeach
            </div>
        </nav>
    </div>
</aside>
<div x-show="isMobile && !sidebarCollapsed" x-cloak
     @click="closeMobileSidebar()"
     class="fixed inset-0 z-50 bg-slate-950/45 lg:hidden"
     aria-hidden="true"></div>
