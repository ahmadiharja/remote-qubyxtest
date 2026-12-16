@php
    $currentPlatform = session('platform', 'perfectlum');
    $bodyThemeClass = $currentPlatform === 'perfectlum' 
        ? 'bg-[#F5F7FA] text-gray-900 theme-lum'
        : 'bg-[#0A0A0C] text-[#E2E1E6] theme-chroma';
    $desktopShellUser = session('id') ? \App\Models\User::find(session('id')) : auth()->user();
    $desktopShellSignature = implode('|', array_filter([
        $desktopShellUser?->id,
        session('role'),
        app()->getLocale(),
        $currentPlatform,
        'policies-workspace-v2-dashboard-overview',
        $desktopShellUser?->fullname ?: $desktopShellUser?->name,
    ], static fn ($value) => filled($value)));

    $desktopBrandSettings = [];
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
            $desktopBrandSettings = \App\Models\Setting::pluck('value', 'title')->toArray();
        }
    } catch (\Throwable $exception) {
        $desktopBrandSettings = [];
    }

    $desktopBrandAsset = static function (string $key, string $fallback) use ($desktopBrandSettings): string {
        $path = trim((string) ($desktopBrandSettings[$key] ?? ''));

        if ($path === '') {
            return asset($fallback);
        }

        if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://', '//', 'data:'])) {
            return $path;
        }

        return url($path);
    };

    $desktopBrandName = trim((string) ($desktopBrandSettings['Site name'] ?? '')) ?: 'PerfectLum';
    if ($desktopBrandName === 'Remote Display') {
        $portal = app(\App\Services\Administration\ProductPresentation::class)->brand('portal');
        $desktopBrandName = trim($portal['company'].' '.$portal['name']);
    }
    $desktopBrandLogo = $desktopBrandAsset('Site logo', 'assets/images/perfectlum-logo.png');
    $desktopBrandFavicon = $desktopBrandAsset('favicon', 'assets/images/perfectlum_circle.png');
    $desktopBrandCompactLogo = $desktopBrandAsset('Sidebar collapsed logo', 'assets/images/perfectlum_circle.png');
    $productBrandOverrides = app(\App\Services\Administration\ProductPresentation::class)->configuration()['branding']['perfectlum'] ?? [];
    if(!empty($productBrandOverrides['name'])) $desktopBrandName = $productBrandOverrides['name'];
    if(!empty($productBrandOverrides['logo'])) $desktopBrandLogo = asset($productBrandOverrides['logo']);
    if(!empty($productBrandOverrides['icon'])) $desktopBrandFavicon = $desktopBrandCompactLogo = asset($productBrandOverrides['icon']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ $desktopBrandFavicon }}">
    <link rel="shortcut icon" href="{{ $desktopBrandFavicon }}">
    <link rel="apple-touch-icon" href="{{ $desktopBrandCompactLogo }}">
    <title>{{ __($title ?? $desktopBrandName) }} | {{ $desktopBrandName }}</title>
    <!-- Tailwind & Lucide -->
    @include('common.partials.live-refresh')
    <script src="https://unpkg.com/lucide@latest"></script>
    
    @if(session('platform', 'perfectlum') === 'perfectlum')
    <link rel="stylesheet" href="{{ asset('assets/perfectlum-loading.css') }}?v=20261113-1">
    <script defer src="{{ asset('assets/perfectlum-loading.js') }}?v=20261113-1"></script>
    @if(request()->routeIs('lum.display.show', 'lum.workstation.show'))
        @include('common.partials.lum-map-startup')
    @endif
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
    <link rel="stylesheet" href="{{ asset('assets/desktop-refinements.css') }}?v=20261104-9">
@if($currentPlatform === 'perfectlum')
{{-- The desktop router owns page changes. Opt out of app.css document snapshots, including on reload. --}}
<style data-lum-spa-navigation>@view-transition { navigation: none; }</style>
<link rel="stylesheet" href="{{ Vite::asset('public/assets/lum-qa-status.css') }}">
<script type="module" src="{{ Vite::asset('resources/js/lib/lum-report-preview.js') }}"></script>
<link rel="stylesheet" href="{{ Vite::asset('resources/css/lum-report-preview.css') }}">
<link rel="stylesheet" data-workstation-editor-style href="{{ Vite::asset('resources/css/lum-settings-drawer.css') }}">
@endif
<link rel="stylesheet" href="{{ asset('assets/table-workspace.css') }}?v=20261104-4">
<script defer src="{{ $currentPlatform === 'perfectlum' ? Vite::asset('public/assets/table-workspace.js') : asset('assets/table-workspace.js').'?v=20261108-2' }}"></script>
<link rel="stylesheet" href="{{ asset('assets/table-editorial.css') }}?v=20261109-datetime-4">
<link rel="stylesheet" href="{{ asset('assets/table-editorial-secondary.css') }}?v=20261106-1">
<link rel="stylesheet" href="{{ asset('assets/table-action-editorial.css') }}?v=20261106-1">
<link rel="stylesheet" href="{{ asset('assets/table-filters.css') }}?v=20261108-1">
<link rel="stylesheet" href="{{ asset('assets/modal-consistency.css') }}?v=20261108-2">
<script defer data-entity-images="{{ asset('images/table-entities') }}/" src="{{ $currentPlatform === 'perfectlum' ? Vite::asset('public/assets/table-editorial.js') : asset('assets/table-editorial.js').'?v=20261109-datetime-2' }}"></script>
<link rel="stylesheet" href="{{ $currentPlatform === 'perfectlum' ? Vite::asset('public/assets/dashboard-workspace.css') : asset('assets/dashboard-workspace.css').'?v=20261215-1' }}">
<link rel="stylesheet" href="{{ asset('assets/dashboard-metric-modals.css') }}?v=20261109-5">
</head>

<body x-data="adminApp()" 
      @resize.window="handleSidebarResize()"
      data-compact-desktop
      data-table-user="{{ (int)session('id') }}"
      data-table-facility-context="{{ $desktopShellUser && \App\Services\Operations\ScopeAccess::fromRequest(request())->isSuper() ? 'true' : 'false' }}"
      data-idle-logout-minutes="{{ config('session.idle_timeout', 30) }}"
      data-idle-heartbeat-seconds="{{ config('session.idle_heartbeat_seconds', 60) }}"
      data-idle-heartbeat-url="{{ url('session/heartbeat') }}"
      data-idle-logout-url="{{ url('logout?reason=inactive') }}"
      data-idle-login-url="{{ route('login') }}"
      data-desktop-shell-signature="{{ $desktopShellSignature }}"
      data-desktop-active-menu="{{ \App\Support\ShellNavigation::activeMenu($activeMenu ?? $title ?? 'Dashboard') }}"
      class="app-body w-screen font-sans {{ $bodyThemeClass }}"
      :class="theme === 'perfectlum' ? 'text-gray-900 theme-lum' : 'text-[#E2E1E6] theme-chroma'">

    <div class="app-frame">
    @include('admin.partials.header')

    <div id="desktop-shell-row" class="flex min-h-0 flex-1">
    <button id="desktop-sidebar-toggle" type="button" @click="toggleSidebar()"
            class="sidebar-edge-toggle hidden lg:inline-flex"
            :aria-label="sidebarCollapsed ? @js(__('Expand sidebar')) : @js(__('Collapse sidebar'))"
            :aria-expanded="(!sidebarCollapsed).toString()" aria-controls="desktop-sidebar-shell"
            :style="{ left: (sidebarCollapsed ? 'var(--app-sidebar-rail-width)' : 'var(--app-sidebar-width)') }">
        <i x-show="sidebarCollapsed" x-cloak data-lucide="chevron-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
        <i x-show="!sidebarCollapsed" x-cloak data-lucide="chevron-left" class="h-3.5 w-3.5" aria-hidden="true"></i>
    </button>
    @include('admin.partials.sidebar')

    <main id="desktop-page-stage" :inert="isMobile && !sidebarCollapsed && !['Overview', 'My Dashboard', 'Incidents & Event Log'].includes(activeMenu)" class="flex-1 flex flex-col h-full min-w-0 overflow-hidden transition-colors duration-500 relative">
        {{-- SCROLL AREA FOR PAGE CONTENT --}}
        <div id="desktop-scroll-area" class="flex-1 overflow-y-auto px-7 lg:px-8 pb-16 pt-7">
            <div id="desktop-main-content" class="max-w-[1600px] mx-auto w-full h-full">
