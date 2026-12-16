@include('common.modals.partials.report-chart-assets')
@php
    $user = session('id') ? \App\Models\User::find(session('id')) : auth()->user();
    $displayName = $user?->fullname ?: $user?->name ?: __('User');
    $profileUsername = $user?->name ?: $displayName;
    $profileRole = session('role', $user?->role ?: 'user');
    $profileRoleLabel = match ($profileRole) {
        'super' => __('super'),
        'admin' => __('admin'),
        default => __('operator'),
    };
    $consoleLabel = $profileRole === 'user' ? __('Operator Console') : __('Admin Console');
    $nameParts = preg_split('/\s+/', trim($profileUsername)) ?: [];
    $firstInitial = strtoupper(substr($nameParts[0] ?? 'U', 0, 1));
    $secondInitial = strtoupper(substr($nameParts[1] ?? '', 0, 1));
    $avatarInitials = trim($firstInitial . $secondInitial) ?: 'U';
    $notificationTranslations = [
        'noUnreadNotifications' => __('No unread notifications'),
        'noNotificationsYet' => __('No notifications yet'),
    ];
    $globalSearchTranslations = [
        'facility' => __('Facility'),
        'workgroup' => __('Workgroup'),
        'workstation' => __('Workstation'),
        'display' => __('Display'),
        'record' => __('Record'),
        'openRecord' => __('Open record'),
    ];
@endphp

<!-- TOP HEADER -->
<header id="desktop-top-header"
        data-desktop-shell-signature="{{ $desktopShellSignature ?? '' }}"
        class="app-chrome shrink-0 relative z-40">

    <div class="app-chrome-brand">
        <!-- Mobile Sidebar Toggle -->
        <button id="desktop-mobile-sidebar-toggle" type="button" @click="openMobileSidebar($el)"
                aria-label="{{ __('Open navigation') }}" aria-controls="desktop-sidebar-shell"
                :aria-expanded="(isMobile && !sidebarCollapsed).toString()"
                class="p-2 rounded-lg lg:hidden transition-all active:scale-95 text-white/70 bg-white/5 hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-sky-500">
            <i data-lucide="menu" class="w-5 h-5" aria-hidden="true"></i>
        </button>

        <!-- Brand (full-width header shell) -->
        <a href="{{ url('dashboard') }}" class="flex shrink-0 items-center" aria-label="{{ $desktopBrandName ?? 'PerfectLum' }}">
            <img src="{{ $desktopBrandLogo ?? asset('assets/images/perfectlum-logo.png') }}"
                 alt="{{ $desktopBrandName ?? 'PerfectLum' }}"
                 class="h-8 w-auto object-contain">
        </a>

    </div>

    @include('admin.partials.primary-nav')

    <!-- Header Actions -->
    <div class="app-chrome-main">


        <!-- Search Bar (Premium Design) -->
        <div class="app-chrome-search relative hidden md:flex" x-data="globalWorkspaceSearch()" x-init="init()" @click.outside="close()" @keydown.escape.window="close()">
            <div class="relative group">
                <div class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-[#A7AFBE] opacity-70 group-focus-within:opacity-100 transition-opacity">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input
                    x-ref="input"
                    x-model="query"
                    @focus="handleFocus()"
                    @input="handleInput()"
                    @keydown.arrow-down.prevent="focusNext()"
                    @keydown.arrow-up.prevent="focusPrev()"
                    @keydown.enter.prevent="confirmSelection()"
                    type="text"
                    aria-label="{{ __('Search workspace') }}"
                    :aria-expanded="open.toString()"
                    aria-controls="desktop-workspace-search-results"
                    placeholder="{{ __('Search workspace') }}"
                    class="w-full h-9 pl-9 pr-10 xl:pr-16 rounded-lg text-[12px] font-medium border border-white/[0.08] bg-white/[0.05] text-white placeholder:text-[#A7AFBE] transition-all focus:bg-white/[0.08] focus:border-white/20 focus:outline-none focus:ring-4 focus:ring-sky-500/10"
                >

                <button
                    x-show="query.length > 0"
                    type="button"
                    @click="clear()"
                    aria-label="{{ __('Clear search') }}"
                    class="absolute right-3 top-1/2 -translate-y-1/2 inline-flex h-6 w-6 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                >
                    <i data-lucide="x" class="h-3.5 w-3.5"></i>
                </button>

                <div class="app-chrome-shortcut absolute right-3 top-1/2 -translate-y-1/2 hidden xl:flex items-center group-focus-within:hidden" x-show="query.length === 0" aria-hidden="true">
                    <kbd x-text="shortcutLabel">Ctrl K</kbd>
                </div>
            </div>

            <div id="desktop-workspace-search-results"
                x-cloak
                x-show="open"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                class="app-chrome-popover absolute right-0 top-[calc(100%+0.75rem)] z-[1450] w-[32rem] rounded-[1.6rem] border border-slate-200 bg-white p-3 shadow-[0_28px_80px_-36px_rgba(15,23,42,0.35)]"
            >
                <div class="flex items-start justify-between gap-4 px-1 pb-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-slate-400">{{ __('Global Search') }}</p>
                        <h3 class="mt-1 text-lg font-semibold text-slate-900">{{ __('Jump to workspace records') }}</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ __('Search across facilities, workgroups, workstations, and displays inside your current scope.') }}</p>
                    </div>
                    <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11px] font-semibold text-slate-500">
                        <span x-text="results.length"></span>
                        <span class="ml-1">{{ __('results') }}</span>
                    </span>
                </div>

                <div class="max-h-[26rem] overflow-y-auto pr-1">
                    <template x-if="query.trim().length < 2">
                        <div class="rounded-[1.25rem] border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm" x-html="iconSvg('search')"></div>
                            <p class="mt-4 text-sm font-semibold text-slate-700">{{ __('Start typing to search') }}</p>
                            <p class="mt-2 text-xs leading-5 text-slate-500">{{ __('Use at least two characters to search facilities, workgroups, workstations, or displays.') }}</p>
                        </div>
                    </template>

                    <template x-if="query.trim().length >= 2 && loading">
                        <div class="space-y-2">
                            <template x-for="index in 4" :key="index">
                                <div class="rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3">
                                    <div class="h-3 w-24 rounded-full bg-slate-200"></div>
                                    <div class="mt-3 h-3 w-full rounded-full bg-slate-200"></div>
                                    <div class="mt-2 h-3 w-2/3 rounded-full bg-slate-200"></div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="query.trim().length >= 2 && !loading && results.length === 0">
                        <div class="rounded-[1.25rem] border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm" x-html="iconSvg('search-x')"></div>
                            <p class="mt-4 text-sm font-semibold text-slate-700">{{ __('No matching records') }}</p>
                            <p class="mt-2 text-xs leading-5 text-slate-500">{{ __('Try a different keyword or broaden the visible scope from the current workspace filters.') }}</p>
                        </div>
                    </template>

                    <div class="space-y-2" x-show="query.trim().length >= 2 && !loading && results.length > 0">
                        <template x-for="(item, index) in results" :key="item.id">
                            <button
                                type="button"
                                @mouseenter="activeIndex = index"
                                @click="openItem(item)"
                                class="flex w-full items-start gap-3 rounded-[1.25rem] border px-4 py-3 text-left transition"
                                :class="activeIndex === index ? 'border-sky-200 bg-sky-50/70' : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50'"
                            >
                                <div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl" :class="typeSurface(item.type)" x-html="typeIcon(item.type)"></div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-900" x-text="item.title"></p>
                                            <p class="mt-1 truncate text-xs text-slate-500" x-text="item.subtitle || translations.openRecord"></p>
                                        </div>
                                        <span class="inline-flex shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="typeTag(item.type)" x-text="typeLabel(item.type)"></span>
                                    </div>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-chrome-actions">
        <div class="relative" x-data="appFullscreen()"
            data-fullscreen-error="{{ __('Fullscreen is unavailable. Please try again.') }}"
            @click.outside="error = ''" @keydown.escape.window="error = ''"
            x-cloak x-show="available">
            <button
                id="desktop-fullscreen-toggle"
                type="button"
                @click="toggle()"
                :disabled="busy"
                :aria-pressed="active.toString()"
                :aria-label="active ? @js(__('Exit fullscreen')) : @js(__('Enter fullscreen'))"
                :title="active ? @js(__('Exit fullscreen (Esc)')) : @js(__('Enter fullscreen'))"
                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-transparent text-white/70 transition-colors duration-150 hover:bg-white/[0.07] hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-500 disabled:cursor-wait"
                :class="active ? 'bg-white/[0.1] text-white' : ''">
                <span x-show="!active" aria-hidden="true">
                    <i data-lucide="maximize" class="h-[18px] w-[18px]"></i>
                </span>
                <span x-show="active" aria-hidden="true">
                    <i data-lucide="minimize" class="h-[18px] w-[18px]"></i>
                </span>
            </button>
            <p x-cloak x-show="error" x-text="error" role="alert"
                class="absolute right-0 top-[calc(100%+0.5rem)] z-50 w-60 rounded-lg bg-slate-800 px-3 py-2 text-sm text-white shadow-lg"></p>
        </div>
        <div class="w-px h-5 mx-1 bg-white/10"></div>

        <div class="relative" x-data="notificationBell()" x-init="init()" @click.outside="close()" @keydown.escape.window="close()">
            <button
                id="desktop-notification-toggle"
                type="button"
                @click="toggle()"
                class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg border border-transparent text-white/70 transition-colors duration-150 hover:bg-white/[0.07] hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-500"
                :class="open ? 'bg-white/[0.1] text-white' : ''"
                :aria-expanded="open.toString()"
                aria-controls="desktop-notification-panel"
                aria-haspopup="true"
                aria-label="{{ __('Notifications') }}"
                title="{{ __('Notifications') }}">
                <i data-lucide="bell" class="h-[18px] w-[18px]" aria-hidden="true"></i>
                <template x-if="unreadCount > 0">
                    <span
                        class="absolute -right-1 -top-1 inline-flex min-h-[1.1rem] min-w-[1.1rem] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white shadow-sm"
                        x-text="unreadBadge()"></span>
                </template>
            </button>

            <div id="desktop-notification-panel"
                x-cloak
                x-show="open"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                class="app-chrome-popover absolute right-0 top-[calc(100%+0.75rem)] z-[1400] w-[25rem] rounded-[1.6rem] border border-slate-200 bg-white p-3 shadow-[0_28px_80px_-36px_rgba(15,23,42,0.35)]">
                <div class="flex items-start justify-between gap-4 px-1 pb-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-slate-400">{{ __('Notifications') }}</p>
                        <h3 class="mt-1 text-lg font-semibold text-slate-900">{{ __('Workspace updates') }}</h3>
                        <p class="mt-1 text-xs text-slate-500">{{ __('Alerts, account reminders, and activity assigned to your scope.') }}</p>
                    </div>
                    <button
                        x-show="unreadCount > 0"
                        type="button"
                        @click="markAllRead()"
                        class="inline-flex shrink-0 items-center rounded-full border border-slate-200 px-3 py-1.5 text-[11px] font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50">
                        {{ __('Mark all read') }}
                    </button>
                </div>

                <div class="mb-3 flex items-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 p-1">
                    <button type="button" @click="setFilter('unread')" class="flex-1 rounded-[0.9rem] px-3 py-2 text-sm font-semibold transition" :class="tabClasses('unread')">{{ __('Unread') }}</button>
                    <button type="button" @click="setFilter('all')" class="flex-1 rounded-[0.9rem] px-3 py-2 text-sm font-semibold transition" :class="tabClasses('all')">{{ __('All') }}</button>
                </div>

                <div class="max-h-[26rem] overflow-y-auto pr-1">
                    <template x-if="loading">
                        <div class="space-y-2">
                            <template x-for="index in 4" :key="index">
                                <div class="rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3">
                                    <div class="h-3 w-24 rounded-full bg-slate-200"></div>
                                    <div class="mt-3 h-3 w-full rounded-full bg-slate-200"></div>
                                    <div class="mt-2 h-3 w-3/4 rounded-full bg-slate-200"></div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="!loading && items.length === 0">
                        <div class="rounded-[1.25rem] border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm" x-html="iconSvg('bell')"></div>
                            <p class="mt-4 text-sm font-semibold text-slate-700" x-text="filter === 'unread' ? translations.noUnreadNotifications : translations.noNotificationsYet"></p>
                            <p class="mt-2 text-xs leading-5 text-slate-500">{{ __('New alerts and account reminders assigned to your workspace will appear here.') }}</p>
                        </div>
                    </template>

                    <div class="space-y-2" x-show="!loading && items.length > 0">
                        <template x-for="item in items" :key="item.id">
                            <button
                                type="button"
                                @click="openItem(item)"
                                class="flex w-full items-start gap-3 rounded-[1.25rem] border px-4 py-3 text-left transition"
                                :class="item.read ? 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50' : 'border-sky-100 bg-sky-50/60 hover:border-sky-200 hover:bg-sky-50'">
                                <div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl" :class="severityClasses(item)" x-html="iconSvg(item.icon)"></div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400" x-text="item.category"></p>
                                            <p class="mt-1 text-sm font-semibold text-slate-900" x-text="item.title"></p>
                                        </div>
                                        <span x-show="!item.read" class="mt-1 inline-flex h-2.5 w-2.5 shrink-0 rounded-full bg-sky-500"></span>
                                    </div>
                                    <p class="mt-2 text-sm leading-6 text-slate-600" x-text="item.body"></p>
                                    <div class="mt-3 flex items-center gap-2 text-xs text-slate-500">
                                        <span x-show="item.scope" class="inline-flex rounded-full bg-slate-100 px-2 py-1 font-medium text-slate-600" x-text="item.scope"></span>
                                        <span x-text="item.relativeTime"></span>
                                    </div>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="mt-3 border-t border-slate-200 px-1 pt-3">
                    <a
                        href="{{ url('notifications') }}"
                        @click="close()"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-2xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                        {{ __('View all notifications') }}
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- User Profile Dropdown -->
        <div class="relative ml-1" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
            <button
                id="desktop-account-toggle"
                type="button"
                @click="open = !open"
                aria-label="{{ __('Account menu for :name', ['name' => $profileUsername]) }}"
                aria-controls="desktop-account-panel"
                class="group relative flex items-center gap-2.5 rounded-lg px-1.5 py-1 transition-colors hover:bg-white/[0.06]"
                :aria-expanded="open.toString()">
                <div
                    class="relative flex h-9 w-9 items-center justify-center rounded-full bg-[#2B3342] text-xs font-bold text-white ring-1 ring-white/15">
                    {{ $avatarInitials }}
                </div>

                <div class="app-chrome-profile-label hidden min-w-0 max-w-[9.5rem] text-left lg:block xl:max-w-[12rem]">
                    <p class="truncate text-[13px] font-semibold leading-tight text-white" title="{{ $profileUsername }}">{{ $profileUsername }}</p>
                    <p class="truncate text-[11px] leading-tight text-[#A7AFBE]">{{ $profileRoleLabel }}</p>
                </div>

                <i data-lucide="chevron-down" class="hidden h-4 w-4 text-[#8E98A8] lg:block"></i>
            </button>

            <div id="desktop-account-panel"
                x-cloak
                x-show="open"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                class="app-chrome-popover absolute right-0 top-[calc(100%+0.75rem)] z-50 w-72 rounded-[1.5rem] border border-slate-200 bg-white p-3 shadow-[0_24px_60px_-30px_rgba(15,23,42,0.35)]">
                <div class="flex items-center gap-3 rounded-[1.25rem] bg-slate-50 p-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 text-sm font-bold text-white shadow-lg shadow-sky-500/20">
                        {{ $avatarInitials }}
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900" title="{{ $profileUsername }}">{{ $profileUsername }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $profileRoleLabel }}</p>
                    </div>
                </div>

                <div class="mt-3 space-y-1">
                    @if ($profileRole !== 'user')
                        <a
                            href="{{ url('profile-settings') }}"
                            @click="open = false"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-sky-50 hover:text-sky-700">
                            <i data-lucide="user-round" class="h-4 w-4"></i>
                            {{ __('Profile Settings') }}
                        </a>
                    @endif
                    <a
                        href="{{ url('logout') }}"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                        <i data-lucide="log-out" class="h-4 w-4"></i>
                        {{ __('Logout') }}
                    </a>
                </div>
            </div>
        </div>
        </div>
    </div>
</header>

<script>
if (!window.PerfectlumHistoryModal) {
    window.PerfectlumHistoryModal = {
        root: null,
        activeId: null,
        escape(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },
        normalize(value) {
            const entities = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'", nbsp: ' ' };
            const plain = String(value ?? '').replace(/<[^>]*>/g, '');
            return plain.replace(/&(#x[0-9a-f]+|#[0-9]+|amp|lt|gt|quot|apos|nbsp);/gi, (match, entity) => {
                if (entity[0] === '#') {
                    const hex = entity[1]?.toLowerCase() === 'x';
                    const codePoint = Number.parseInt(entity.slice(hex ? 2 : 1), hex ? 16 : 10);
                    return codePoint > 0 && codePoint <= 0x10ffff && !(codePoint >= 0xd800 && codePoint <= 0xdfff)
                        ? String.fromCodePoint(codePoint) : match;
                }
                return entities[entity.toLowerCase()] || match;
            }).replace(/\u00a0/g, ' ').trim() || '-';
        },
        badge(label, tone = 'neutral') {
            const classes = {
                success: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                danger: 'bg-rose-50 text-rose-700 ring-rose-200',
                warning: 'bg-amber-50 text-amber-700 ring-amber-200',
                neutral: 'bg-slate-100 text-slate-600 ring-slate-200',
            };
            return `<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ${classes[tone] || classes.neutral}">${this.escape(this.normalize(label))}</span>`;
        },
        ensure() {
            if (this.root) return;
            const wrapper = document.createElement('div');
            wrapper.id = 'global-history-summary-modal';
            wrapper.className = 'fixed inset-0 z-[1800] hidden';
            wrapper.style.position = 'fixed';
            wrapper.style.inset = '0';
            wrapper.style.zIndex = '2147483647';
            wrapper.innerHTML = `
                <div data-ghm-overlay class="absolute inset-0 bg-slate-950/45 backdrop-blur-[2px] opacity-0 transition-opacity duration-200"></div>
                <div data-ghm-stage class="absolute inset-0 flex items-center justify-center p-4 md:p-6">
                    <div data-ghm-panel role="dialog" aria-modal="true" aria-labelledby="global-history-summary-title" class="relative flex max-h-[88vh] w-full max-w-5xl translate-y-4 scale-[0.985] flex-col overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-[0_32px_90px_rgba(15,23,42,0.24)] opacity-0 transition-all duration-200">
                        <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-5">
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-sky-500">History Summary</p>
                                <h2 id="global-history-summary-title" data-ghm-title class="mt-1 truncate text-2xl font-semibold text-slate-900">Loading report...</h2>
                                <p data-ghm-subtitle class="mt-2 text-sm text-slate-500">Preparing history summary.</p>
                            </div>
                            <button type="button" data-ghm-close aria-label="Close report" class="inline-flex h-11 w-11 items-center justify-center rounded-2xl border border-slate-200 text-slate-400 transition hover:border-slate-300 hover:text-slate-700">
                                <i data-lucide="x" class="h-5 w-5"></i>
                            </button>
                        </div>
                        <div data-ghm-body class="flex-1 overflow-y-auto px-6 py-5"></div>
                        <div class="flex items-center justify-end gap-3 border-t border-slate-200 px-6 py-4">
                            <a data-ghm-print href="#" target="_blank" rel="noopener" class="inline-flex h-11 items-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:text-slate-900">
                                <i data-lucide="printer" class="h-4 w-4"></i>
                                Print Preview
                            </a>
                            <button type="button" data-ghm-close class="inline-flex h-11 items-center rounded-2xl bg-sky-500 px-5 text-sm font-semibold text-white transition hover:bg-sky-600">Close</button>
                        </div>
                    </div>
                </div>`;
            document.body.appendChild(wrapper);
            this.root = wrapper;
            this.root.querySelectorAll('[data-ghm-close]').forEach((button) => button.addEventListener('click', () => this.close()));
            this.root.querySelector('[data-ghm-overlay]')?.addEventListener('click', () => this.close());
            this.root.querySelector('[data-ghm-stage]')?.addEventListener('click', (event) => {
                if (event.target === event.currentTarget) this.close();
            });
        },
        openSkeleton(id, title = 'History Summary') {
            this.ensure();
            this.activeId = Number(id);
            this.root.querySelector('[data-ghm-title]').textContent = title || 'History Summary';
            this.root.querySelector('[data-ghm-subtitle]').textContent = 'Preparing history summary.';
            this.root.querySelector('[data-ghm-body]').innerHTML = '<div data-pl-skeleton="report" role="status" aria-live="polite" aria-label="Loading history summary...">Loading history summary...</div>';
            this.root.querySelector('[data-ghm-print]').setAttribute('href', '#');
            this.root.classList.remove('hidden');
            requestAnimationFrame(() => {
                this.root.querySelector('[data-ghm-overlay]')?.classList.remove('opacity-0');
                this.root.querySelector('[data-ghm-panel]')?.classList.remove('translate-y-4', 'scale-[0.985]', 'opacity-0');
            });
            document.body.classList.add('overflow-hidden');
            window.lucide?.createIcons?.();
        },
        close() {
            if (!this.root || this.root.classList.contains('hidden')) return;
            this.root.querySelector('[data-ghm-overlay]')?.classList.add('opacity-0');
            this.root.querySelector('[data-ghm-panel]')?.classList.add('translate-y-4', 'scale-[0.985]', 'opacity-0');
            window.setTimeout(() => {
                this.root?.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }, 180);
        },
        infoGrid(items = []) {
            if (!items.length) return '';
            return `<section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">${items.map((item) => `
                <div class="rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">${this.escape(this.normalize(item.label))}</p>
                    <p class="mt-2 break-words text-sm font-medium text-slate-800">${this.escape(this.normalize(item.value))}</p>
                </div>`).join('')}</section>`;
        },
        section(section) {
            const scores = Array.isArray(section.scores) ? section.scores : [];
            const questions = Array.isArray(section.questions) ? section.questions : [];
            const graphs = Array.isArray(section.graphs) ? section.graphs : [];
            const comment = section.comment || '';
            return `
                <section class="rounded-[1.5rem] border border-slate-200 bg-white p-5 shadow-[0_12px_40px_-32px_rgba(15,23,42,0.24)]">
                    <h3 class="text-lg font-semibold text-slate-900">${this.escape(this.normalize(section.name || 'Section'))}</h3>
                    ${scores.length ? `<div class="mt-5 overflow-hidden rounded-[1.25rem] border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50"><tr class="text-left text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">
                                <th class="px-4 py-3">Score</th><th class="px-4 py-3">Limit</th><th class="px-4 py-3">Measured</th><th class="px-4 py-3">Status</th>
                            </tr></thead>
                            <tbody class="divide-y divide-slate-200 bg-white">${scores.map((score) => `
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-800">${this.escape(this.normalize(score.name))}</td>
                                    <td class="px-4 py-3 text-slate-600">${this.escape(this.normalize(score.limit))}</td>
                                    <td class="px-4 py-3 text-slate-600">${this.escape(this.normalize(score.measured))}</td>
                                    <td class="px-4 py-3">${this.badge(score.statusLabel || '-', score.statusTone || 'neutral')}</td>
                                </tr>`).join('')}</tbody>
                        </table>
                    </div>` : ''}
                    ${questions.length ? `<div class="mt-5 grid gap-3">${questions.map((question) => `
                        <div class="rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-sm font-medium text-slate-800">${this.escape(this.normalize(question.text))}</p>
                                ${this.badge(question.answer || '-', question.tone || 'neutral')}
                            </div>
                        </div>`).join('')}</div>` : ''}
                    ${comment ? `<div class="mt-5 rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-4"><p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Comment</p><p class="mt-2 text-sm leading-6 text-slate-700">${this.escape(this.normalize(comment))}</p></div>` : ''}
                    ${graphs.length ? `<div class="mt-5 grid gap-4">${graphs.map((graph) => {
                        const title = this.escape(this.normalize(graph.name || 'Graph'));
                        const body = graph.url
                            ? `<img src="${graph.url}" alt="${title}" class="block w-full rounded-xl border border-slate-200 bg-white" />`
                            : `<figure data-report-chart="${this.escape(JSON.stringify({name:graph.name,type:graph.type,lines:graph.lines,horizontals:graph.horizontals,xMin:graph.xMin,xMax:graph.xMax,yMin:graph.yMin,yMax:graph.yMax}))}">${graph.svg || ''}</figure>`;
                        return `<div class="overflow-hidden rounded-[1.25rem] border border-slate-200 bg-slate-50/60 p-4"><p class="mb-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">${title}</p>${body}</div>`;
                    }).join('')}</div>` : ''}
                </section>`;
        },
        render(payload) {
            const title = payload.name || 'History Summary';
            const displayName = payload.display?.display || '-';
            this.root.querySelector('[data-ghm-title]').textContent = title;
            this.root.querySelector('[data-ghm-subtitle]').textContent = `${payload.performedAt || '-'} - ${displayName}`;
            this.root.querySelector('[data-ghm-print]').setAttribute('href', payload.printUrl || '#');
            const displayInfo = [
                { label: 'Facility', value: payload.display?.facility || '-' },
                { label: 'Workgroup', value: payload.display?.workgroup || '-' },
                { label: 'Workstation', value: payload.display?.workstation || '-' },
                { label: 'Display', value: displayName },
                { label: 'Performed At', value: payload.performedAt || '-' },
                { label: 'Result', value: payload.resultLabel || '-' },
            ];
            this.root.querySelector('[data-ghm-body]').innerHTML = `
                <div class="space-y-5">
                    <section class="flex flex-wrap items-center gap-3 rounded-[1.5rem] border border-slate-200 bg-slate-50 px-4 py-4">
                        ${this.badge(payload.resultLabel || 'Unknown', payload.resultTone || 'neutral')}
                        <span class="text-sm text-slate-500">Detailed summary for the selected task execution.</span>
                    </section>
                    ${this.infoGrid(displayInfo)}
                    ${Array.isArray(payload.sections) && payload.sections.length
                        ? payload.sections.map((section) => this.section(section)).join('')
                        : '<div class="rounded-[1.5rem] border border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">No structured summary is available.</div>'}
                </div>`;
            window.lucide?.createIcons?.();
        },
        async open(id, title = 'History Summary') {
            this.openSkeleton(id, title);
            try {
                const response = await fetch(`/api/history-modal/${encodeURIComponent(id)}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                });
                if (!response.ok) throw new Error('Failed to load history summary.');
                const payload = await response.json();
                if (this.activeId !== Number(id)) return;
                this.render(payload);
            } catch (_) {
                this.root.querySelector('[data-ghm-body]').innerHTML = '<div class="rounded-[1.5rem] border border-rose-200 bg-rose-50 px-4 py-8 text-center text-sm text-rose-600">Failed to load history summary.</div>';
            }
        },
    };
}

if (!window.notificationBell) {
    window.notificationBell = function () {
        return {
            open: false,
            loading: false,
            filter: 'unread',
            items: [],
            unreadCount: 0,
            pollHandle: null,
            focusHandle: null,
            visibilityHandle: null,
            apiUrl: @json(url('api/notifications')),
            readAllUrl: @json(url('api/notifications/read-all')),
            csrf: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            translations: @json($notificationTranslations),

            init() {
                this.load(true);
                if (window.RemoteRefresh) {
                    this.liveUnregister = window.RemoteRefresh.register('notification-bell', {root:()=>document.body, clock:true, refresh:()=>this.load(true)});
                    return;
                }
                this.pollHandle = window.setInterval(() => this.load(true), 15000);
                this.focusHandle = () => this.load(true);
                this.visibilityHandle = () => {
                    if (document.visibilityState === 'visible') {
                        this.load(true);
                    }
                };
                window.addEventListener('focus', this.focusHandle);
                document.addEventListener('visibilitychange', this.visibilityHandle);
            },

            destroy() {
                this.liveUnregister?.();
                if (this.pollHandle) {
                    window.clearInterval(this.pollHandle);
                    this.pollHandle = null;
                }
                if (this.focusHandle) {
                    window.removeEventListener('focus', this.focusHandle);
                    this.focusHandle = null;
                }
                if (this.visibilityHandle) {
                    document.removeEventListener('visibilitychange', this.visibilityHandle);
                    this.visibilityHandle = null;
                }
            },

            close() {
                this.open = false;
            },

            toggle() {
                this.open = !this.open;
                if (this.open) {
                    this.load();
                }
            },

            unreadBadge() {
                return this.unreadCount > 9 ? '9+' : String(this.unreadCount);
            },

            tabClasses(target) {
                return target === this.filter
                    ? 'bg-white text-sky-700 shadow-[0_8px_24px_-18px_rgba(14,165,233,0.45)]'
                    : 'text-slate-500 hover:bg-white hover:text-slate-800';
            },

            severityClasses(item) {
                switch (item.severity) {
                    case 'success':
                        return 'bg-emerald-100 text-emerald-700';
                    case 'warning':
                        return 'bg-amber-100 text-amber-700';
                    case 'danger':
                        return 'bg-rose-100 text-rose-700';
                    default:
                        return 'bg-sky-100 text-sky-700';
                }
            },

            iconSvg(name) {
                const icons = {
                    bell: '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .738-1.674C19.41 13.874 18 12.1 18 8a6 6 0 1 0-12 0c0 4.1-1.411 5.874-2.738 7.326"/></svg>',
                    'user-round': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>',
                    'package-check': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16.5 9.4 7.55 4.24"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/><path d="m9 17 2 2 4-4"/></svg>',
                    'clipboard-check': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="2" width="6" height="4" rx="1"/><path d="M4 7a2 2 0 0 1 2-2h2"/><path d="M16 5h2a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2Z"/><path d="m9 14 2 2 4-4"/></svg>',
                    'clipboard-x': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="2" width="6" height="4" rx="1"/><path d="M4 7a2 2 0 0 1 2-2h2"/><path d="M16 5h2a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2Z"/><path d="m10 14 4 4"/><path d="m14 14-4 4"/></svg>',
                    'monitor-warning': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/><path d="m12 8 .01 4"/><path d="M12 15h.01"/></svg>',
                    'monitor-check': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/><path d="m9 11 2 2 4-4"/></svg>',
                    'plug-zap': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 6 12h5l-1 10 8-12h-5l0-8Z"/><path d="M10 7H5a2 2 0 0 0-2 2v3"/><path d="M14 7h5a2 2 0 0 1 2 2v3"/></svg>',
                    'calendar-clock': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18"/><circle cx="17" cy="17" r="3"/><path d="M17 15.5V17l1 1"/></svg>',
                    'settings-2': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7h-9"/><path d="M14 17H5"/><circle cx="17" cy="17" r="3"/><circle cx="7" cy="7" r="3"/></svg>',
                    'mail-search': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 7.5v6.75a2.25 2.25 0 0 1-2.25 2.25H16"/><path d="M2 7.5v6.75A2.25 2.25 0 0 0 4.25 16.5H8"/><path d="m22 6-8.97 5.7a2 2 0 0 1-2.06 0L2 6"/><path d="M4.25 4h15.5A2.25 2.25 0 0 1 22 6v1.5H2V6A2.25 2.25 0 0 1 4.25 4Z"/><circle cx="11.5" cy="16.5" r="2.5"/><path d="m13.3 18.3 1.7 1.7"/></svg>',
                };

                return icons[name] || icons.bell;
            },

            async load(summaryOnly = false) {
                if (!summaryOnly) {
                    this.loading = true;
                }

                try {
                    const params = new URLSearchParams({
                        filter: summaryOnly ? 'unread' : this.filter,
                        limit: '8',
                    });

                    const response = await fetch(`${this.apiUrl}?${params.toString()}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) {
                        throw new Error('Failed to load notifications.');
                    }

                    const payload = await response.json();
                    this.unreadCount = Number(payload.unreadCount || 0);

                    if (!summaryOnly) {
                        this.items = Array.isArray(payload.data) ? payload.data : [];
                    }
                } catch (_) {
                    if (!summaryOnly) {
                        this.items = [];
                    }
                } finally {
                    this.loading = false;
                }
            },

            setFilter(filter) {
                if (this.filter === filter) {
                    return;
                }

                this.filter = filter;
                this.load();
            },

            async post(url) {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error('Request failed.');
                }

                return response.json();
            },

            async markAllRead() {
                try {
                    const payload = await this.post(this.readAllUrl);
                    this.unreadCount = Number(payload.unreadCount || 0);
                    this.items = this.items.map((item) => ({ ...item, read: true }));
                    if (this.filter === 'unread') {
                        this.load();
                    }
                } catch (_) {}
            },

            async openItem(item) {
                if (!item.read) {
                    try {
                        const payload = await this.post(`${this.apiUrl}/${encodeURIComponent(item.id)}/read`);
                        this.unreadCount = Number(payload.unreadCount || 0);
                        item.read = true;
                    } catch (_) {}
                }

                const historyMatch = String(item.url || '').match(/\/histories\/(\d+)(?:$|[/?#])/);
                if (historyMatch && window.PerfectlumHistoryModal?.open) {
                    this.close();
                    window.PerfectlumHistoryModal.open(historyMatch[1], item.title || 'History Summary');
                    return;
                }

                if ((item.category || '').toLowerCase() === 'task schedule') {
                    const target = new URL(item.url || @json(route('displays.scheduler')), window.location.origin);
                    target.searchParams.set('due_scope', 'due');
                    target.hash = target.pathname.includes('displays-calibration')
                        ? 'calibration-tasks-shell'
                        : 'scheduler-jobs-shell';
                    this.close();
                    window.Perfectlum?.navigateDesktop
                        ? window.Perfectlum.navigateDesktop(target.toString(), { push: true })
                        : window.location.href = target.toString();
                    return;
                }

                if (item.url) {
                    if (window.Perfectlum?.openDesktopLink) {
                        this.close();
                        return window.Perfectlum.openDesktopLink(item.url);
                    }
                    if (!window.PerfectlumModalNavigation?.openUrl(item.url)) window.location.href = item.url;
                }
            },
        };
    };
}

if (!window.globalWorkspaceSearch) {
    window.globalWorkspaceSearch = function () {
        return {
            query: '',
            open: false,
            loading: false,
            results: [],
            activeIndex: -1,
            debounceHandle: null,
            searchUrl: @json(url('api/global-search')),
            translations: @json($globalSearchTranslations),
            shortcutLabel: /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘ K' : 'Ctrl K',
            shortcutHandler: null,

            init() {
                this.shortcutHandler = (event) => {
                    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                        if (!this.$refs.input?.isConnected || !this.$refs.input.getClientRects().length) return;
                        event.preventDefault();
                        this.$refs.input?.focus();
                        this.handleFocus();
                    }
                };
                window.addEventListener('keydown', this.shortcutHandler);
            },

            destroy() {
                window.removeEventListener('keydown', this.shortcutHandler);
                window.clearTimeout(this.debounceHandle);
            },

            handleFocus() {
                if (this.query.trim().length > 0) {
                    this.open = true;
                }
            },

            handleInput() {
                this.open = true;
                this.activeIndex = -1;

                window.clearTimeout(this.debounceHandle);
                this.debounceHandle = window.setTimeout(() => {
                    this.load();
                }, 220);
            },

            clear() {
                this.query = '';
                this.results = [];
                this.loading = false;
                this.activeIndex = -1;
                this.open = false;
                this.$refs.input?.focus();
            },

            close() {
                this.open = false;
                this.activeIndex = -1;
            },

            async load() {
                const q = this.query.trim();
                if (q.length < 2) {
                    this.results = [];
                    this.loading = false;
                    return;
                }

                this.loading = true;
                try {
                    const params = new URLSearchParams({
                        q,
                        limit: '12',
                    });
                    const response = await fetch(`${this.searchUrl}?${params.toString()}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) {
                        throw new Error('Failed to search.');
                    }

                    const payload = await response.json();
                    this.results = Array.isArray(payload.data) ? payload.data : [];
                    this.activeIndex = this.results.length > 0 ? 0 : -1;
                } catch (_) {
                    this.results = [];
                    this.activeIndex = -1;
                } finally {
                    this.loading = false;
                }
            },

            focusNext() {
                if (!this.open || this.results.length === 0) {
                    return;
                }

                this.activeIndex = this.activeIndex >= this.results.length - 1 ? 0 : this.activeIndex + 1;
            },

            focusPrev() {
                if (!this.open || this.results.length === 0) {
                    return;
                }

                this.activeIndex = this.activeIndex <= 0 ? this.results.length - 1 : this.activeIndex - 1;
            },

            confirmSelection() {
                if (this.activeIndex >= 0 && this.results[this.activeIndex]) {
                    this.openItem(this.results[this.activeIndex]);
                }
            },

            openItem(item) {
                if (!item) {
                    return;
                }

                const supportedType = ['facility', 'workgroup', 'workstation', 'display'].includes(item.type)
                    ? item.type
                    : null;
                const recordId = Number(item.recordId || 0);

                this.open = false;
                this.activeIndex = -1;

                if (supportedType && recordId > 0) {
                    window.dispatchEvent(new CustomEvent('open-hierarchy', {
                        detail: {
                            type: supportedType,
                            id: recordId,
                        }
                    }));
                    return;
                }

                if (item.url) {
                    if (window.Perfectlum?.openDesktopLink) return window.Perfectlum.openDesktopLink(item.url);
                    if (!window.PerfectlumModalNavigation?.openUrl(item.url)) window.location.href = item.url;
                }
            },

            typeLabel(type) {
                switch (type) {
                    case 'facility': return this.translations.facility;
                    case 'workgroup': return this.translations.workgroup;
                    case 'workstation': return this.translations.workstation;
                    case 'display': return this.translations.display;
                    default: return this.translations.record;
                }
            },

            typeSurface(type) {
                switch (type) {
                    case 'facility': return 'bg-sky-50 text-sky-700';
                    case 'workgroup': return 'bg-violet-50 text-violet-700';
                    case 'workstation': return 'bg-emerald-50 text-emerald-700';
                    case 'display': return 'bg-amber-50 text-amber-700';
                    default: return 'bg-slate-100 text-slate-700';
                }
            },

            typeTag(type) {
                switch (type) {
                    case 'facility': return 'bg-sky-50 text-sky-700';
                    case 'workgroup': return 'bg-violet-50 text-violet-700';
                    case 'workstation': return 'bg-emerald-50 text-emerald-700';
                    case 'display': return 'bg-amber-50 text-amber-700';
                    default: return 'bg-slate-100 text-slate-700';
                }
            },

            typeIcon(type) {
                switch (type) {
                    case 'facility':
                        return this.iconSvg('building');
                    case 'workgroup':
                        return this.iconSvg('git-branch');
                    case 'workstation':
                        return this.iconSvg('computer');
                    case 'display':
                        return this.iconSvg('monitor');
                    default:
                        return this.iconSvg('search');
                }
            },

            iconSvg(name) {
                const icons = {
                    search: '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>',
                    'search-x': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="m9 9 4 4"/><path d="m13 9-4 4"/></svg>',
                    building: '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 22V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v18"/><path d="M6 12H4a1 1 0 0 0-1 1v9"/><path d="M18 9h2a1 1 0 0 1 1 1v12"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>',
                    'git-branch': '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><path d="M6 9v12"/><circle cx="18" cy="6" r="3"/><circle cx="18" cy="18" r="3"/><path d="M9 6h6"/><path d="M18 9v6"/><path d="M6 18h9"/></svg>',
                    computer: '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="12" rx="2"/><path d="M12 16v4"/><path d="M8 20h8"/></svg>',
                    monitor: '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>',
                };

                return icons[name] || icons.search;
            },
        };
    };
}
</script>
