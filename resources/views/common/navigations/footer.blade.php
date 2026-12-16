@php
    $footerRole = $role ?? null;
    $canManageDesktop = in_array($footerRole, ['super', 'admin'], true);
    $canManageUsersDesktop = $canManageDesktop;
    $lumDesktop = session('platform', 'perfectlum') === 'perfectlum';
    $modalNavigationAsset = $lumDesktop
        ? Vite::asset('public/assets/modal-navigation.js')
        : asset('assets/modal-navigation.js').'?v=' . @filemtime(public_path('assets/modal-navigation.js'));
    $hierarchyModalEndpoint = url('partials/hierarchy-modal');
    if ($lumDesktop) {
        // The markup loads release-specific JS and CSS. Don't reuse an older cached partial.
        $modalVersion = implode('|', [
            $modalNavigationAsset, Vite::asset('resources/css/lum-settings-drawer.css'),
            Vite::asset('resources/js/lib/lum-report-preview.js'),
        ]);
        $hierarchyModalEndpoint .= '?v='.substr(hash('sha256', $modalVersion), 0, 16);
    }
    $menuLabels = array_filter([
        'Overview' => __('Overview'),
        'My Dashboard' => __('My Dashboard'),
        'Incidents & Event Log' => __('Incidents & Event Log'),
        'Organization Info' => __('Organization Info'),
        'Hierarchy' => __('Hierarchy'),
        'Facilities' => __('Facilities'),
        'Facility Information' => __('Facility Information'),
        'Workgroups' => __('Workgroups'),
        'Workstations' => __('Workstations'),
        'Displays' => __('Displays'),
        'Calibrate Display' => $canManageDesktop ? __('Calibrate Display') : null,
        'Scheduler' => $canManageDesktop ? __('Scheduler') : null,
        'Notifications' => __('Notifications'),
        'History & Reports' => __('History & Reports'),
        'Site Settings' => ($role ?? null) === 'super' ? __('Site Settings') : null,
        'Client Preferences' => $footerRole === 'super' ? __('Client Preferences') : null,
        'Alert Settings' => $canManageDesktop ? __('Alert Settings') : null,
        'QA Overview' => __('QA Overview'),
        'Policies' => __('Policies'),
        'QA Policy' => __('QA Policy'),
        'Calibration Policy' => __('Calibration Policy'),
        'Users' => $canManageUsersDesktop ? __('Users') : null,
    ]);
@endphp

            </div>
        </div>
        @include('common.partials.enterprise-footer')
    </main>
    </div>
    </div>

    <!-- App Scripts -->
    <script src="{{url('assets/js/badge-helper.js')}}"></script>

    <!-- Global Application Logic -->
    <script>
        function adminApp() {
            return {
                ...window.PerfectlumSidebar.alpine(@js(session('platform', 'perfectlum'))),
                activeMenu: @js(\App\Support\ShellNavigation::activeMenu($activeMenu ?? $title ?? 'Dashboard')),
                viewState: 'list', 
                theme: '{{ session("platform", "perfectlum") }}',
                menuLabels: @json($menuLabels),
                
                routes: {
                    'Overview': '{{ url("dashboard") }}',
                    'My Dashboard': '{{ route("operations.my-dashboard") }}',
                    'Incidents & Event Log': '{{ route("operations.incidents") }}',
                    'Organization Info': '{{ route("organization.info") }}',
                    'Hierarchy': '{{ url("scope-explorer") }}',
                    'Facilities': '{{ route("facilities.management") }}',
                    'Facility Information': '{{ url("facility-info") }}',
                    'Workgroups': '{{ route("workgroups.management") }}',
                    'Workstations': '{{ route("workstations.management") }}',
                    'Displays': '{{ route("displays.management") }}',
                    @if ($canManageDesktop)
                    'Calibrate Display': '{{ route("displays.calibration") }}',
                    'Scheduler': '{{ route("displays.scheduler") }}',
                    @endif
                    'Notifications': '{{ url("notifications") }}',
                    'History & Reports': '{{ route("history.reports") }}',
                    'QA Overview': '{{ route("operations.overview") }}',
                    'Policies': '{{ route("operations.policies") }}',
                    'QA Policy': '{{ route("operations.policies",["kind"=>"qa"]) }}',
                    'Calibration Policy': '{{ route("operations.policies",["kind"=>"calibration"]) }}',
                    @if ($footerRole === 'super')
                    'Site Settings': '{{ url("site-settings") }}',
                    'Client Preferences': '{{ url("global-settings") }}',
                    @endif
                    @if ($canManageDesktop)
                    'Alert Settings': '{{ url("alert-settings") }}',
                    @endif
                    @if ($canManageUsersDesktop)
                    'Users': '{{ url("users-management") }}'
                    @endif
                },
                navigate(name) {
                    if (this.routes[name]) {
                        if (window.Perfectlum?.openDesktopLink) return window.Perfectlum.openDesktopLink(this.routes[name]);
                        window.location.href = this.routes[name];
                    }
                },
                menuLabel(name) {
                    return this.menuLabels[name] || name;
                },
                isActive(name) {
                    return this.activeMenu === name;
                }
            }
        }
    </script>
    
    <!-- Custom Notifications -->
    <div id="notification-center" class="fixed top-6 right-6 z-[9999] flex flex-col gap-3"></div>

    @include('tasks.schedule_task_modal')
    @include('common.modals.action-confirm-modal')
    <script>
        window.PerfectlumHierarchyModalLoader = window.PerfectlumHierarchyModalLoader || {
            endpoint: @json($hierarchyModalEndpoint),
            promise: null,
            loadingShell: null,
            hasModal() {
                return !!document.querySelector('[data-hierarchy-modal-root]');
            },
            async load({ quiet = false } = {}) {
                if (this.hasModal()) {
                    return true;
                }

                if (!this.promise) {
                    this.promise = fetch(this.endpoint, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html',
                        },
                        credentials: 'same-origin',
                    })
                        .then((response) => {
                            if (!response.ok) {
                                throw new Error('Unable to load hierarchy modal.');
                            }
                            return response.text();
                        })
                        .then((html) => {
                            const template = document.createElement('template');
                            template.innerHTML = html.trim();
                            const scripts = Array.from(template.content.querySelectorAll('script'));
                            scripts.forEach((script) => script.remove());
                            const lum = document.body.classList.contains('theme-lum');
                            const editorScripts = [];
                            document.body.appendChild(template.content);
                            scripts.forEach((script) => {
                                const executable = document.createElement('script');
                                Array.from(script.attributes).forEach((attr) => executable.setAttribute(attr.name, attr.value));
                                if (lum && script.src && (script.hasAttribute('data-workstation-editor-script')
                                    || new URL(script.src).pathname.endsWith('/workstation-settings-patch.js'))) {
                                    executable.async = false;
                                    editorScripts.push(new Promise(resolve => {
                                        executable.onload = executable.onerror = () => resolve();
                                    }));
                                }
                                executable.textContent = script.textContent;
                                document.body.appendChild(executable);
                            });
                            this.editorReady = Promise.all(editorScripts);

                            const root = document.querySelector('[data-hierarchy-modal-root]');
                            if (root && window.Alpine?.initTree) {
                                window.Alpine.initTree(root);
                            }

                            if (window.lucide) {
                                window.lucide.createIcons();
                            }

                            return true;
                        })
                        .catch((error) => {
                            this.promise = null;
                            throw error;
                        });
                }

                if (quiet) return this.promise;
                if (!this.loadingShell || this.loadingShell.cancelled) {
                    this.loadingShell = window.PerfectlumLoading?.pane?.({ type: 'detail', label: @json(__('Loading details…')) });
                }
                const loadingShell = this.loadingShell;
                const sourceUrl = window.location.href;
                try {
                    const result = await this.promise;
                    if (loadingShell?.cancelled || window.location.href !== sourceUrl) throw new DOMException('Opening details cancelled.', 'AbortError');
                    return result;
                } catch (error) {
                    if (loadingShell?.cancelled || window.location.href !== sourceUrl) throw new DOMException('Opening details cancelled.', 'AbortError');
                    throw error;
                } finally {
                    loadingShell?.stop();
                    if (this.loadingShell === loadingShell) this.loadingShell = null;
                }
            },
        };

        window.addEventListener('open-hierarchy', (event) => {
            // Display identities open the operator page. Explicit settings links still open the editor.
            if (window.PerfectlumModalNavigation?.routeSettings?.(event)) return;
            const target = event.detail;
            if (target?.type === 'workstation' && (!target.tab || target.tab === 'overview')
                && !target.inspect && !target.settingsTab && Number.isSafeInteger(Number(target.id)) && Number(target.id) > 0
                && document.body.classList.contains('theme-lum') && !location.pathname.startsWith('/m/')) {
                event.stopImmediatePropagation();
                const url = new URL(@js(url('/workstations')) + '/' + Number(target.id));
                const current = new URL(location.href);
                // Avoid reopening an auto-launched bookmark each time the user goes back.
                if (current.searchParams.get('modal_type') === 'workstation'
                    && Number(current.searchParams.get('modal_id')) === Number(target.id)) {
                    window.Perfectlum.navigateDesktop(url.href, { push: false, replace: true });
                } else {
                    window.Perfectlum.navigateDesktop(url.href);
                }
                return;
            }
            if (target?.type === 'display' && (!target.tab || ['overview','history'].includes(target.tab))
                && !target.inspect && Number.isSafeInteger(Number(target.id)) && Number(target.id) > 0
                && document.body.classList.contains('theme-lum')) {
                event.stopImmediatePropagation();
                const url = new URL(@js(url('/displays')) + '/' + Number(target.id));
                if (target.tab === 'history') url.searchParams.set('tab', 'history');
                window.Perfectlum.navigateDesktop(url.href);
                return;
            }
            const loader = window.PerfectlumHierarchyModalLoader;
            if (!loader || loader.hasModal()) {
                return;
            }

            const detail = event.detail ? { ...event.detail } : {};
            event.stopImmediatePropagation();

            loader.load()
                .then(() => {
                    window.dispatchEvent(new CustomEvent('open-hierarchy', { detail }));
                })
                .catch((error) => {
                    if (error?.name === 'AbortError') return;
                    if (typeof window.notify === 'function') {
                        window.notify('failed', 'Unable to open hierarchy detail.');
                    }
                });
        }, true);

        // Modern Notification System
        function notify(type, msg) {
            const container = document.getElementById('notification-center');
            const alertId = 'alert-' + Date.now();
            
            const bgColor = type === 'success' ? 'bg-emerald-500' : 'bg-red-500';
            const icon = type === 'success' ? 'check-circle' : 'alert-circle';
            
            const html = `
                <div id="${alertId}" class="flex items-center gap-4 px-6 py-4 rounded-[1.25rem] text-white shadow-2xl transition-all duration-500 translate-x-12 opacity-0 ${bgColor}">
                    <i data-lucide="${icon}" class="w-5 h-5"></i>
                    <p class="text-[13px] font-bold tracking-wide">${msg}</p>
                </div>
            `;
            
            container.insertAdjacentHTML('beforeend', html);
            lucide.createIcons();
            
            const el = document.getElementById(alertId);
            setTimeout(() => {
                el.classList.remove('translate-x-12', 'opacity-0');
            }, 10);
            
            setTimeout(() => {
                el.classList.add('translate-x-12', 'opacity-0');
                setTimeout(() => el.remove(), 500);
            }, 4000);
        }

        // Field Clipping
        function copy_field(fieldId) {
            const val = document.querySelector(fieldId).value;
            navigator.clipboard.writeText(val).then(() => {
                notify('success', 'Copied to clipboard');
            });
        }

        // Initialize Icons
        document.addEventListener('DOMContentLoaded', () => {
            lucide.createIcons();

            @if (session('success'))
                notify('success', @json(session('success')));
            @endif

            @if (session('error'))
                notify('error', @json(session('error')));
            @endif
        });
    </script>

    <div id="desktop-page-runtime-scripts" class="hidden" aria-hidden="true">
        <!-- desktop-page-scripts-start -->
        @stack('scripts')
        <!-- desktop-page-scripts-end -->
    </div>
    @include('operations.partials.quality-compatibility')
    <script src="{{ asset('assets/security-policy-ui.js') }}?v=20261113-nav-1" defer></script>
    <script defer src="{{ $modalNavigationAsset }}"></script>
</body>
</html>

<style>#task-mobile-picker-overlay:not(.is-open){display:none !important;visibility:hidden !important;pointer-events:none !important;}</style>
