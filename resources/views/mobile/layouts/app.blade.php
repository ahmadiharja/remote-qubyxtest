@php
    $supportedLocales = config('app.supported_locales', []);
    $currentLocale = app()->getLocale();
    $mobileLocaleOptions = collect($supportedLocales)->map(function ($meta, $code) {
        return [
            'code' => $code,
            'label' => $meta['label'] ?? strtoupper($code),
            'native' => $meta['native'] ?? ($meta['label'] ?? strtoupper($code)),
            'flag' => $meta['flag'] ?? '🌐',
            'flagUrl' => isset($meta['flag_asset']) ? asset($meta['flag_asset']) : null,
        ];
    })->values()->all();
    $mobileCurrentLocaleMeta = [
        'code' => $currentLocale,
        'label' => $supportedLocales[$currentLocale]['label'] ?? strtoupper($currentLocale),
        'native' => $supportedLocales[$currentLocale]['native'] ?? strtoupper($currentLocale),
        'flag' => $supportedLocales[$currentLocale]['flag'] ?? '🌐',
        'flagUrl' => isset($supportedLocales[$currentLocale]['flag_asset']) ? asset($supportedLocales[$currentLocale]['flag_asset']) : null,
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Mobile Workspace' }} | {{ $siteName ?? ($settings['Site name'] ?? 'PerfectLum') }}</title>

    @php
        $_favicon = trim((string)($settings['favicon'] ?? ''));
        $_faviconUrl = $_favicon
            ? (preg_match('#^(https?:)?//#', $_favicon) ? $_favicon : url($_favicon))
            : asset('assets/images/perfectlum_circle.png');
    @endphp
    <link rel="icon" type="image/png" href="{{ $_faviconUrl }}">
    <link rel="shortcut icon" href="{{ $_faviconUrl }}">

    <script src="https://unpkg.com/lucide@latest"></script>

    @if(session('platform', 'perfectlum') === 'perfectlum')
    <link rel="stylesheet" href="{{ asset('assets/perfectlum-loading.css') }}?v=20261113-1">
    <script defer src="{{ asset('assets/perfectlum-loading.js') }}?v=20261113-1"></script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --mobile-bg: #eef3f8;
            --mobile-surface: #ffffff;
            --mobile-surface-2: #f4f7fa;
            --mobile-border: rgba(110, 123, 139, 0.16);
            --mobile-muted: #657282;
            --mobile-text: #101820;
            --mobile-accent: #047f8f;
            --mobile-card-radius: 0.82rem;
            --mobile-panel-radius: 0.95rem;
            --mobile-control-height: 2.55rem;
            --mobile-section-gap: 0.72rem;
            --mobile-heading-size: 14px;
        }

        body {
            font-family: 'DM Sans Variable', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background:
                linear-gradient(180deg, #f7fafc 0%, #edf2f6 38%, #e8eef3 100%);
            color: var(--mobile-text);
        }

        .mobile-shell {
            background: linear-gradient(180deg, rgba(248, 251, 253, 0.98) 0%, rgba(237, 243, 247, 0.98) 100%);
            box-shadow: 0 0 0 1px rgba(110, 123, 139, 0.08), 0 28px 70px rgba(16, 24, 32, 0.12);
        }

        .mobile-card {
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid var(--mobile-border);
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.035);
        }

        .mobile-chip {
            background: rgba(14, 165, 233, 0.08);
            border: 1px solid rgba(14, 165, 233, 0.14);
            color: #0369a1;
        }

        .mobile-input {
            background: rgba(255, 255, 255, 0.98);
            border: 1px solid rgba(148, 163, 184, 0.22);
            color: #0f172a;
        }

        .mobile-input:focus {
            border-color: rgba(56, 189, 248, 0.7);
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15);
            outline: none;
        }

        .mobile-panel {
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid var(--mobile-border);
            border-radius: var(--mobile-panel-radius);
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.035);
        }

        .mobile-panel.compact {
            padding: 0.9rem 0.95rem;
            border-radius: var(--mobile-card-radius);
        }

        .mobile-search-shell {
            background: rgba(255, 255, 255, 0.76);
            border: 1px solid rgba(226, 232, 240, 0.95);
            border-radius: var(--mobile-card-radius);
            padding: 0.68rem 0.74rem;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.025);
            backdrop-filter: blur(12px);
        }

        .mobile-searchbar {
            position: relative;
        }

        .mobile-search-input {
            width: 100%;
            height: var(--mobile-control-height);
            border-radius: 999px;
            padding-left: 2.35rem;
            padding-right: 0.92rem;
            font-size: var(--type-small);
            line-height: 1.2;
            color: #0f172a;
        }

        .mobile-search-input::placeholder {
            color: #94a3b8;
        }

        .mobile-searchbar-icon {
            position: absolute;
            left: 0.78rem;
            top: 50%;
            height: 0.9rem;
            width: 0.9rem;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
        }

        .mobile-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 0.65rem;
        }

        .mobile-action-link {
            color: #0284c7;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-stack {
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid var(--mobile-border);
            border-radius: var(--mobile-card-radius);
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.03);
        }

        .mobile-list-item {
            display: block;
            padding: 0.72rem 0.8rem;
        }

        .mobile-list-item.compact {
            padding: 0.64rem 0.78rem;
        }

        .mobile-list-item + .mobile-list-item {
            border-top: 1px solid rgba(148, 163, 184, 0.12);
        }

        .mobile-empty {
            border-radius: var(--mobile-card-radius);
            border: 1px dashed rgba(148, 163, 184, 0.26);
            padding: 0.8rem;
            color: #64748b;
            font-size: var(--type-caption);
            background: rgba(255, 255, 255, 0.72);
        }

        .mobile-facility-modal-overlay[aria-hidden="true"],
        .mobile-workgroups-modal-overlay[aria-hidden="true"] {
            display: none;
        }

        .mobile-pager {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            border-radius: var(--mobile-card-radius);
            border: 1px solid rgba(148, 163, 184, 0.16);
            background: rgba(255, 255, 255, 0.94);
            padding: 0.68rem 0.78rem;
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.03);
        }

        .mobile-pager-meta {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-pager-actions {
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .mobile-pager-status {
            min-width: 4.8rem;
            text-align: center;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-pager-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 3rem;
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.16);
            background: rgba(248, 250, 252, 0.95);
            padding: 0.42rem 0.7rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #334155;
        }

        .mobile-pager-button:disabled {
            opacity: 0.42;
        }

        .mobile-stat-rail {
            display: flex;
            gap: 0.6rem;
            overflow-x: auto;
            padding-bottom: 0.1rem;
        }

        .mobile-stat-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.55rem;
        }

        .mobile-stat-tile {
            min-width: 98px;
            border-radius: var(--mobile-card-radius);
            border: 1px solid rgba(148, 163, 184, 0.18);
            background: rgba(248, 250, 252, 0.96);
            padding: 0.66rem 0.72rem;
        }

        .mobile-section-gap {
            margin-top: var(--mobile-section-gap);
        }

        .mobile-section-title {
            font-size: var(--mobile-heading-size);
            font-weight: var(--type-weight-strong);
            line-height: 1.32;
            letter-spacing: -0.02em;
            color: #0f172a;
        }

        .mobile-section-copy {
            margin-top: 0.2rem;
            font-size: var(--type-caption);
            line-height: 1.45;
            color: #64748b;
        }

        .mobile-stat-tile.primary {
            border-color: rgba(56, 189, 248, 0.24);
            background: rgba(14, 165, 233, 0.1);
        }

        .mobile-stat-label {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #7b8ca1;
        }

        .mobile-stat-value {
            margin-top: 0.35rem;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            line-height: 1.1;
            color: #0f172a;
        }

        .mobile-stat-note {
            margin-top: 0.18rem;
            font-size: var(--type-caption);
            color: #64748b;
        }

        .mobile-type-pill {
            display: inline-flex;
            align-items: center;
            border-radius: 9999px;
            padding: 0.16rem 0.42rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .mobile-clamp-1,
        .mobile-clamp-2 {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .mobile-clamp-1 {
            -webkit-line-clamp: 1;
        }

        .mobile-clamp-2 {
            -webkit-line-clamp: 2;
        }

        .mobile-meta {
            font-size: var(--type-caption);
            line-height: 1.35;
            color: #64748b;
        }

        .mobile-type-pill.due {
            background: rgba(14, 165, 233, 0.1);
            color: #0369a1;
        }

        .mobile-type-pill.alert {
            background: rgba(244, 63, 94, 0.1);
            color: #be123c;
        }

        .mobile-type-pill.sync {
            background: rgba(245, 158, 11, 0.12);
            color: #b45309;
        }

        .mobile-type-pill.run {
            background: rgba(16, 185, 129, 0.1);
            color: #047857;
        }

        .mobile-filter-chip {
            white-space: nowrap;
            border-radius: 9999px;
            border: 1px solid rgba(148, 163, 184, 0.18);
            background: rgba(248, 250, 252, 0.95);
            padding: 0.42rem 0.76rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-filter-chip.active {
            border-color: rgba(56, 189, 248, 0.24);
            background: rgba(14, 165, 233, 0.14);
            color: #0c4a6e;
        }

        .mobile-metric-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.7rem;
        }

        .mobile-metric {
            border-radius: var(--mobile-card-radius);
            border: 1px solid rgba(148, 163, 184, 0.16);
            background: rgba(248, 250, 252, 0.94);
            padding: 0.85rem;
        }

        .mobile-accordion-item + .mobile-accordion-item {
            border-top: 1px solid rgba(148, 163, 184, 0.12);
        }

        .mobile-accordion-trigger {
            width: 100%;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.82rem 0.82rem 0.78rem;
            text-align: left;
            transition: background 160ms ease;
        }

        .mobile-accordion-trigger:active {
            background: rgba(14, 165, 233, 0.06);
        }

        .mobile-accordion-item.open .mobile-accordion-trigger {
            background: rgba(248, 250, 252, 0.72);
        }

        .mobile-accordion-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 1.65rem;
            width: 1.65rem;
            flex: 0 0 auto;
            border-radius: 999px;
            background: #0ea5e9;
            color: white;
            box-shadow: 0 6px 14px rgba(14, 165, 233, 0.22);
            transition: transform 180ms ease, background 180ms ease;
        }

        .mobile-accordion-toggle.alert {
            background: #f43f5e;
            box-shadow: 0 6px 14px rgba(244, 63, 94, 0.2);
        }

        .mobile-accordion-toggle.sync {
            background: #f59e0b;
            box-shadow: 0 6px 14px rgba(245, 158, 11, 0.2);
        }

        .mobile-accordion-toggle.run {
            background: #10b981;
            box-shadow: 0 6px 14px rgba(16, 185, 129, 0.2);
        }

        .mobile-accordion-item.open .mobile-accordion-toggle {
            transform: rotate(180deg);
        }

        .mobile-accordion-panel {
            display: none;
            padding: 0 0.82rem 0.88rem 3.22rem;
        }

        .mobile-accordion-item.open .mobile-accordion-panel {
            display: block;
        }

        .mobile-accordion-detail {
            display: grid;
            grid-template-columns: 84px minmax(0, 1fr);
            gap: 0.42rem 0.7rem;
            border-radius: 0.95rem;
            border: 1px solid rgba(148, 163, 184, 0.14);
            background: rgba(248, 250, 252, 0.9);
            padding: 0.8rem;
        }

        .mobile-accordion-label {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #7b8ca1;
        }

        .mobile-accordion-value {
            min-width: 0;
            font-size: var(--type-caption);
            line-height: 1.45;
            color: #0f172a;
        }

        .mobile-accordion-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 0.7rem;
            border-radius: 999px;
            border: 1px solid rgba(56, 189, 248, 0.22);
            background: rgba(14, 165, 233, 0.08);
            padding: 0.46rem 0.85rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #0369a1;
        }

        .mobile-accordion-action.secondary {
            border-color: rgba(148, 163, 184, 0.18);
            background: rgba(248, 250, 252, 0.9);
            color: #334155;
        }

        .mobile-accordion-action:active {
            transform: scale(0.992);
        }

        .mobile-sheet-backdrop {
            background: rgba(15, 23, 42, 0.16);
            backdrop-filter: blur(3px);
        }

        .mobile-sheet {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.98) 0%, rgba(248, 250, 252, 0.98) 100%);
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-top-left-radius: 1.35rem;
            border-top-right-radius: 1.35rem;
            box-shadow: 0 -18px 36px rgba(15, 23, 42, 0.1);
        }

        .mobile-sheet.compact {
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
            padding-bottom: calc(1rem + env(safe-area-inset-bottom));
        }

        .mobile-sheet-handle {
            height: 0.28rem;
            width: 2.8rem;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.45);
            margin: 0 auto;
        }

        .mobile-sheet-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            border-radius: var(--mobile-card-radius);
            border: 1px solid rgba(148, 163, 184, 0.14);
            background: rgba(255, 255, 255, 0.88);
            padding: 0.88rem 0.92rem;
        }

        .mobile-sheet-link:active {
            transform: scale(0.995);
        }

        .mobile-quick-sheet-grid {
            display: grid;
            grid-template-columns: 92px minmax(0, 1fr);
            gap: 0.5rem 0.75rem;
            border-radius: var(--mobile-card-radius);
            border: 1px solid rgba(148, 163, 184, 0.14);
            background: rgba(248, 250, 252, 0.94);
            padding: 0.9rem;
        }

        .mobile-sheet-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 2.2rem;
            width: 2.2rem;
            flex: 0 0 auto;
            border-radius: 999px;
        }

        .mobile-nav-surface {
            margin: 0 0.65rem;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(110, 123, 139, 0.16);
            backdrop-filter: blur(18px) saturate(1.04);
            -webkit-backdrop-filter: blur(18px) saturate(1.04);
            box-shadow: 0 -10px 24px rgba(16, 24, 32, 0.1);
            border-radius: 1.05rem 1.05rem 0 0;
        }

        .mobile-bottom-bar {
            display: flex;
            align-items: center;
            justify-content: space-around;
            gap: 0.2rem;
        }

        .mobile-bottom-link {
            position: relative;
            flex: 1 1 0;
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.14rem;
            padding: 0.38rem 0.14rem 0.34rem;
            border-radius: 0.76rem;
            color: #6b7785;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            transition: all 180ms ease;
        }

        .mobile-bottom-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 1.75rem;
            width: 1.75rem;
            border-radius: 999px;
            color: inherit;
            transition: all 180ms ease;
        }

        .mobile-bottom-link.active {
            color: #101820;
            background: rgba(4, 127, 143, 0.08);
        }

        .mobile-bottom-link.active .mobile-bottom-icon {
            background: #047f8f;
            color: white;
            box-shadow: 0 8px 16px rgba(4, 127, 143, 0.2);
        }

        .mobile-appbar {
            position: relative;
            z-index: 1;
            padding: max(0.62rem, env(safe-area-inset-top)) 0.82rem 0.42rem;
        }

        .mobile-appbar.compact {
            padding-bottom: 0.3rem;
        }

        .mobile-appbar-button {
            display: inline-flex;
            height: 2rem;
            width: 2rem;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            border: 1px solid rgba(110, 123, 139, 0.14);
            background: rgba(255, 255, 255, 0.82);
            color: #24313d;
            box-shadow: 0 6px 14px rgba(16, 24, 32, 0.035);
            backdrop-filter: blur(12px);
        }

        .mobile-locale-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 0.55rem);
            z-index: 80;
            width: min(16rem, calc(100vw - 2rem));
            border-radius: 1.2rem;
            border: 1px solid rgba(148, 163, 184, 0.18);
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.12);
            backdrop-filter: blur(12px);
            padding: 0.45rem;
        }

        .mobile-locale-item {
            display: flex;
            width: 100%;
            align-items: center;
            gap: 0.7rem;
            border-radius: 1rem;
            padding: 0.68rem 0.72rem;
            text-align: left;
            transition: background 160ms ease, color 160ms ease;
        }

        .mobile-locale-item.active {
            background: rgba(14, 165, 233, 0.1);
            color: #075985;
        }

        .mobile-locale-item:not(.active) {
            color: #334155;
        }

        .mobile-locale-item:not(.active):active {
            background: rgba(241, 245, 249, 0.95);
        }

        .mobile-locale-flag {
            display: inline-flex;
            height: 1.9rem;
            width: 1.9rem;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.18);
            background: rgba(248, 250, 252, 0.95);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
        }

        .mobile-locale-meta {
            min-width: 0;
            flex: 1;
        }

        .mobile-locale-title {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            line-height: 1.3;
        }

        .mobile-locale-code {
            margin-top: 0.1rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-appbar-title {
            font-size: var(--type-body);
            font-weight: var(--type-weight-strong);
            letter-spacing: 0;
            color: #101820;
        }

        .mobile-appbar-shell {
            position: sticky;
            top: 0;
            z-index: 20;
            isolation: isolate;
        }

        .mobile-appbar-shell::before {
            content: '';
            position: absolute;
            inset: 0 0 auto 0;
            height: calc(100% + 1.9rem);
            pointer-events: none;
            opacity: 0;
            transition: opacity 180ms ease;
            -webkit-mask-image: linear-gradient(180deg, rgba(0, 0, 0, 1) 0%, rgba(0, 0, 0, 0.92) 48%, rgba(0, 0, 0, 0.45) 76%, rgba(0, 0, 0, 0) 100%);
            mask-image: linear-gradient(180deg, rgba(0, 0, 0, 1) 0%, rgba(0, 0, 0, 0.92) 48%, rgba(0, 0, 0, 0.45) 76%, rgba(0, 0, 0, 0) 100%);
        }

        .mobile-appbar-shell.seamless::before {
            opacity: 1;
            background:
                linear-gradient(180deg, rgba(255, 255, 255, 0.34) 0%, rgba(248, 250, 252, 0.24) 42%, rgba(248, 250, 252, 0.12) 72%, rgba(248, 250, 252, 0) 100%);
            backdrop-filter: blur(14px) saturate(1.08);
            -webkit-backdrop-filter: blur(14px) saturate(1.08);
        }

        .mobile-appbar-shell.default::before {
            opacity: 1;
            background:
                linear-gradient(180deg, rgba(248, 251, 253, 0.92) 0%, rgba(248, 251, 253, 0.74) 62%, rgba(248, 251, 253, 0.12) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(16px) saturate(1.06);
            -webkit-backdrop-filter: blur(16px) saturate(1.06);
        }

        .mobile-page-stage {
            will-change: transform, opacity;
            transform: translateX(0);
            opacity: 1;
            overflow-x: clip;
        }

        .mobile-page-enter-forward {
            animation: mobilePageEnterForward 320ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .mobile-page-enter-back {
            animation: mobilePageEnterBack 320ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .mobile-page-exit-forward {
            animation: mobilePageExitForward 220ms cubic-bezier(0.4, 0, 1, 1) forwards;
        }

        .mobile-page-exit-back {
            animation: mobilePageExitBack 220ms cubic-bezier(0.4, 0, 1, 1) forwards;
        }

        .mobile-native-bottom-nav,
        .mobile-native-menu-overlay,
        .mobile-native-menu-sheet {
            font-family: 'DM Sans Variable', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        .mobile-native-bottom-nav {
            position: fixed;
            left: 50%;
            bottom: 0;
            z-index: 90;
            display: flex;
            width: 100%;
            max-width: 440px;
            height: 82px;
            transform: translateX(-50%);
            align-items: flex-start;
            justify-content: space-around;
            border-top: 1px solid rgba(110,123,139,0.13);
            background: linear-gradient(to top, rgba(255,255,255,0.98) 78%, rgba(255,255,255,0.72) 91%, rgba(255,255,255,0));
            padding: 10px 12px max(12px, env(safe-area-inset-bottom));
            box-shadow: 0 -14px 34px rgba(16,24,32,0.08);
            backdrop-filter: blur(14px);
        }

        .mobile-native-nav-item {
            display: flex;
            min-width: 58px;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            padding: 4px 6px;
            color: #7a8796;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.1;
            text-decoration: none;
        }

        .mobile-native-nav-icon {
            width: 20px;
            height: 20px;
        }

        .mobile-native-nav-item.active {
            color: #0284c7;
        }

        .mobile-native-menu-overlay {
            position: fixed;
            inset: 0;
            z-index: 120;
            background: rgba(15,23,42,0.28);
            opacity: 0;
            transition: opacity 260ms ease;
            backdrop-filter: blur(2px);
        }

        .mobile-native-menu-overlay.open {
            opacity: 1;
        }

        .mobile-native-menu-sheet {
            position: fixed;
            left: 50%;
            bottom: 0;
            z-index: 130;
            width: 100%;
            max-width: 440px;
            max-height: 65vh;
            transform: translate(-50%, 100%);
            overflow-y: auto;
            border: 1px solid rgba(110,123,139,0.14);
            border-radius: 24px 24px 0 0;
            background: #fff;
            color: #101820;
            box-shadow: 0 -24px 54px rgba(15,23,42,0.16);
            transition: transform 340ms cubic-bezier(0.32, 0.72, 0, 1);
        }

        .mobile-native-menu-sheet.open {
            transform: translate(-50%, 0);
        }

        .mobile-native-sheet-handle {
            width: 36px;
            height: 4px;
            margin: 10px auto 6px;
            border-radius: 999px;
            background: #94a3b8;
            opacity: 0.5;
        }

        .mobile-native-sheet-head {
            padding: 8px 24px 16px;
            border-bottom: 1px solid rgba(110,123,139,0.12);
        }

        .mobile-native-sheet-head h3 {
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            color: #101820;
        }

        .mobile-native-sheet-menu {
            padding: 8px 16px 32px;
        }

        .mobile-native-sheet-item {
            display: flex;
            width: 100%;
            align-items: center;
            gap: 14px;
            border-radius: 14px;
            padding: 14px 12px;
            color: #101820;
            text-align: left;
            text-decoration: none;
        }

        .mobile-native-sheet-item i,
        .mobile-native-sheet-item svg {
            width: 20px;
            height: 20px;
            color: #64748b;
        }

        .mobile-native-sheet-item.active-menu {
            background: rgba(2,132,199,0.08);
            color: #0284c7;
        }

        .mobile-native-sheet-item.active-menu svg {
            color: #0284c7;
        }

        .mobile-native-sheet-divider {
            height: 1px;
            margin: 6px 12px;
            background: rgba(110,123,139,0.12);
        }

        .mobile-global-confirm-overlay {
            position: fixed;
            inset: 0;
            z-index: 9900;
            display: grid;
            place-items: center;
            padding: 1.25rem;
            background: rgba(15,23,42,0.36);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: opacity 240ms ease, visibility 240ms ease;
        }

        .mobile-global-confirm-overlay.is-open {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        .mobile-global-confirm-card {
            width: min(100%, 360px);
            transform: translateY(12px) scale(0.96);
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 1.08rem;
            background: rgba(255,255,255,0.98);
            box-shadow: 0 28px 70px rgba(15,23,42,0.22);
            opacity: 0;
            overflow: hidden;
            transition: transform 280ms cubic-bezier(0.2,0.8,0.2,1), opacity 220ms ease;
        }

        .mobile-global-confirm-overlay.is-open .mobile-global-confirm-card {
            transform: translateY(0) scale(1);
            opacity: 1;
        }

        .mobile-global-confirm-body {
            display: grid;
            gap: 0.52rem;
            padding: 1.05rem 1.05rem 0.82rem;
            text-align: center;
        }

        .mobile-global-confirm-icon {
            display: inline-flex;
            width: 2.65rem;
            height: 2.65rem;
            align-items: center;
            justify-content: center;
            justify-self: center;
            border-radius: 999px;
            background: rgba(244,63,94,0.09);
            color: #e11d48;
        }

        .mobile-global-confirm-title {
            margin: 0;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.045em;
            color: #111827;
        }

        .mobile-global-confirm-message {
            margin: 0;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.42;
            color: #64748b;
        }

        .mobile-global-confirm-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1px;
            border-top: 1px solid rgba(226,232,240,0.92);
            background: rgba(226,232,240,0.92);
        }

        .mobile-global-confirm-actions button {
            min-height: 3rem;
            background: #fff;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #475569;
        }

        .mobile-global-confirm-actions .danger {
            color: #e11d48;
        }

        @keyframes mobilePageEnterForward {
            from {
                transform: translateX(100%);
                opacity: 0.92;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes mobilePageEnterBack {
            from {
                transform: translateX(-42%);
                opacity: 0.92;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes mobilePageExitForward {
            from {
                transform: translateX(0);
                opacity: 1;
            }

            to {
                transform: translateX(-22%);
                opacity: 0.74;
            }
        }

        @keyframes mobilePageExitBack {
            from {
                transform: translateX(0);
                opacity: 1;
            }

            to {
                transform: translateX(22%);
                opacity: 0.74;
            }
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
    <!-- mobile-page-head-start -->
    @stack('head')
    <!-- mobile-page-head-end -->
</head>
<body class="min-h-screen text-slate-900"
      data-surface="mobile"
      data-pl-loading-product="{{ session('platform', 'perfectlum') }}"
      data-idle-logout-minutes="{{ config('session.idle_timeout', 30) }}"
      data-idle-heartbeat-seconds="{{ config('session.idle_heartbeat_seconds', 60) }}"
      data-idle-heartbeat-url="{{ url('session/heartbeat') }}"
      data-idle-logout-url="{{ url('logout?reason=inactive') }}"
      data-idle-login-url="{{ route('mobile.login', ['surface' => 'mobile']) }}">
    @php
        $seamlessHeader = !empty($seamlessHeader);
        $hideAppbar = !empty($hideAppbar);
    @endphp
    <div class="mx-auto min-h-screen w-full max-w-[440px] mobile-shell">
        <div id="mobile-page-stage" class="mobile-page-stage">
            <header id="mobile-appbar-shell" class="mobile-appbar-shell {{ $seamlessHeader ? 'seamless' : 'default' }} {{ $hideAppbar ? 'hidden' : '' }}" @if($hideAppbar) style="display:none" @endif>
                <div class="mobile-appbar {{ $seamlessHeader ? 'compact' : '' }}">
                    <div class="flex items-center justify-between gap-3">
                        <div id="mobile-appbar-leading" class="min-w-0 flex items-center gap-2.5">
                            <a id="mobile-appbar-back"
                               href="{{ $backUrl ?? '#' }}"
                               data-mobile-nav="back"
                               class="mobile-appbar-button shrink-0 {{ empty($backUrl) ? 'hidden' : '' }}">
                                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                            </a>

                            <div class="min-w-0">
                                <h1 id="mobile-appbar-title" class="mobile-appbar-title truncate">{{ $screenTitle ?? 'Workspace' }}</h1>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" id="mobile-appbar-menu" class="mobile-appbar-button shrink-0" onclick="window.openMobileNativeMenu?.()" aria-label="Menu">
                                <i data-lucide="menu" class="h-4 w-4"></i>
                            </button>
                            <div class="relative" x-data="mobileLanguageSwitcher()" @click.outside="close()" @keydown.escape.window="close()">
                                <button type="button" class="mobile-appbar-button shrink-0" @click="toggle()" :aria-expanded="open ? 'true' : 'false'" title="{{ __('Language') }}">
                                    <span class="mobile-locale-flag !h-6 !w-6 border-none bg-transparent shadow-none">
                                        <template x-if="current.flagUrl">
                                            <img :src="current.flagUrl" :alt="current.native" class="h-full w-full object-cover">
                                        </template>
                                        <template x-if="!current.flagUrl">
                                            <span class="text-[14px] leading-none" x-text="current.flag"></span>
                                        </template>
                                    </span>
                                </button>

                                <div x-cloak x-show="open" class="mobile-locale-menu">
                                    <template x-for="item in locales" :key="item.code">
                                        <button type="button" class="mobile-locale-item" :class="{ 'active': item.code === current.code }" @click="select(item.code)">
                                            <span class="mobile-locale-flag">
                                                <template x-if="item.flagUrl">
                                                    <img :src="item.flagUrl" :alt="item.native" class="h-full w-full object-cover">
                                                </template>
                                                <template x-if="!item.flagUrl">
                                                    <span class="text-[14px] leading-none" x-text="item.flag"></span>
                                                </template>
                                            </span>
                                            <span class="mobile-locale-meta">
                                                <span class="mobile-locale-title block" x-text="item.native"></span>
                                                <span class="mobile-locale-code block" x-text="item.code"></span>
                                            </span>
                                            <i x-show="item.code === current.code" data-lucide="check" class="h-4 w-4 shrink-0 text-sky-600"></i>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <a id="mobile-appbar-profile" href="{{ route('mobile.profile') }}" class="mobile-appbar-button shrink-0">
                                <i data-lucide="user-round" class="h-4 w-4"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <main id="mobile-main-content" class="overflow-x-hidden px-3.5 pb-[calc(5rem+env(safe-area-inset-bottom))] {{ $hideAppbar ? 'pt-0' : ($seamlessHeader ? 'pt-0.25' : 'pt-2') }}">
                @yield('content')
                @include('common.partials.enterprise-footer', ['variant' => 'mobile'])
            </main>
        </div>

        <div id="mobile-modal-root">
            @stack('modals')
        </div>

        @include('mobile.partials.workgroup-modal')
        @include('mobile.partials.workstation-modal')
        @include('mobile.partials.facility-modal')
        @include('mobile.partials.entity-card')
        @include('mobile.partials.display-modal')
        @include('mobile.partials.display-issue-modal')
        @include('mobile.partials.scope-edit-modal')
        @include('tasks.schedule_task_modal')
        @include('common.modals.action-confirm-modal')

        @include('mobile.partials.bottom-nav', ['activeTab' => $activeTab ?? 'dashboard'])
    </div>

    <div id="mobile-global-delete-confirm" class="mobile-global-confirm-overlay" aria-hidden="true">
        <section class="mobile-global-confirm-card" role="dialog" aria-modal="true" aria-labelledby="mobile-global-confirm-title">
            <div class="mobile-global-confirm-body">
                <span class="mobile-global-confirm-icon"><i data-lucide="trash-2" class="h-5 w-5"></i></span>
                <h2 id="mobile-global-confirm-title" class="mobile-global-confirm-title">Delete item?</h2>
                <p id="mobile-global-confirm-message" class="mobile-global-confirm-message">This action cannot be undone.</p>
            </div>
            <div class="mobile-global-confirm-actions">
                <button type="button" id="mobile-global-confirm-cancel">Cancel</button>
                <button type="button" id="mobile-global-confirm-delete" class="danger">Delete</button>
            </div>
        </section>
    </div>

    <div id="mobile-notification-center" class="pointer-events-none fixed inset-x-0 top-4 z-[9700] mx-auto flex w-full max-w-[440px] flex-col gap-2 px-4"></div>

    <!-- mobile-page-scripts-start -->
    @stack('scripts')
    <!-- mobile-page-scripts-end -->
    <div id="mobile-page-runtime-scripts" hidden></div>
    <script>
        if (!window.mobileLanguageSwitcher) {
            window.mobileLanguageSwitcher = function () {
                return {
                    open: false,
                    locales: @json($mobileLocaleOptions),
                    current: @json($mobileCurrentLocaleMeta),
                    endpoint: @json(route('locale.update')),
                    csrf: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',

                    toggle() {
                        this.open = !this.open;
                    },

                    close() {
                        this.open = false;
                    },

                    async select(code) {
                        if (!code || code === this.current.code) {
                            this.close();
                            return;
                        }

                        const response = await fetch(this.endpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({ locale: code }),
                        });

                        if (!response.ok) {
                            window.notify?.('error', 'Language could not be updated.');
                            return;
                        }

                        window.location.reload();
                    },
                };
            };
        }
    </script>
    <script>
        if (typeof window.notify !== 'function') {
            window.notify = function (type, msg) {
                const container = document.getElementById('mobile-notification-center');
                if (!container) {
                    return;
                }

                const tone = type === 'success'
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                    : 'border-rose-200 bg-rose-50 text-rose-700';
                const icon = type === 'success' ? 'check-circle-2' : 'circle-alert';
                const alertId = `mobile-alert-${Date.now()}`;
                const html = `
                    <div id="${alertId}" class="pointer-events-auto translate-y-2 opacity-0 transition-all duration-300 rounded-2xl border ${tone} px-4 py-3 shadow-[0_18px_40px_rgba(15,23,42,0.12)]">
                        <div class="flex items-start gap-3">
                            <i data-lucide="${icon}" class="mt-0.5 h-4 w-4 shrink-0"></i>
                            <p class="text-sm font-semibold leading-5">${String(msg || '')}</p>
                        </div>
                    </div>
                `;

                container.insertAdjacentHTML('beforeend', html);
                lucide.createIcons();

                const el = document.getElementById(alertId);
                requestAnimationFrame(() => {
                    el?.classList.remove('translate-y-2', 'opacity-0');
                });

                setTimeout(() => {
                    el?.classList.add('translate-y-2', 'opacity-0');
                    setTimeout(() => el?.remove(), 260);
                }, 3800);
            };
        }
    </script>
    <script>
        if (typeof window.mobileConfirmDelete !== 'function') {
            window.mobileConfirmDelete = function (options = {}) {
                const overlay = document.getElementById('mobile-global-delete-confirm');
                const title = document.getElementById('mobile-global-confirm-title');
                const message = document.getElementById('mobile-global-confirm-message');
                const cancel = document.getElementById('mobile-global-confirm-cancel');
                const del = document.getElementById('mobile-global-confirm-delete');

                if (!overlay || !cancel || !del) {
                    return Promise.resolve(false);
                }

                title.textContent = options.title || 'Delete item?';
                message.textContent = options.message || 'This action cannot be undone.';
                del.textContent = options.confirmLabel || 'Delete';
                cancel.textContent = options.cancelLabel || 'Cancel';

                return new Promise((resolve) => {
                    let settled = false;
                    const cleanup = (result) => {
                        if (settled) return;
                        settled = true;
                        overlay.classList.remove('is-open');
                        overlay.setAttribute('aria-hidden', 'true');
                        document.documentElement.style.overflow = '';
                        document.body.style.overflow = '';
                        cancel.removeEventListener('click', onCancel);
                        del.removeEventListener('click', onDelete);
                        overlay.removeEventListener('click', onOverlay);
                        document.removeEventListener('keydown', onKey);
                        window.setTimeout(() => resolve(result), 180);
                    };
                    const onCancel = () => cleanup(false);
                    const onDelete = () => cleanup(true);
                    const onOverlay = (event) => {
                        if (event.target === overlay) cleanup(false);
                    };
                    const onKey = (event) => {
                        if (event.key === 'Escape') cleanup(false);
                    };

                    cancel.addEventListener('click', onCancel);
                    del.addEventListener('click', onDelete);
                    overlay.addEventListener('click', onOverlay);
                    document.addEventListener('keydown', onKey);
                    overlay.setAttribute('aria-hidden', 'false');
                    document.documentElement.style.overflow = 'hidden';
                    document.body.style.overflow = 'hidden';
                    requestAnimationFrame(() => overlay.classList.add('is-open'));
                    lucide.createIcons();
                });
            };
        }
    </script>
    <script>
        window.MobileModals = window.MobileModals || {
            openFacility: (id, options = {}) => window.MobileFacilityModal?.open?.(id, options),
            openWorkgroup: (id, options = {}) => window.MobileWorkgroupModal?.open?.(id, options),
            openWorkstation: (id, options = {}) => window.MobileWorkstationModal?.open?.(id, options),
            openDisplay: (id, options = {}) => window.MobileDisplayModal?.open?.(id, options),
            openDisplayNotOk: (scope, id, options = {}) => window.MobileDisplayIssueModal?.open?.({ ...options, scope, id, mode: 'failed' }),
            openPastIssue: (scope, id, options = {}) => window.MobileDisplayIssueModal?.open?.({ ...options, scope, id, mode: 'past_issue' }),
            editScope: (type, id, options = {}) => window.MobileScopeEdit?.open?.(type, id, options),
        };
    </script>
    <script>
        window.Perfectlum?.bootMobileShell?.();
        lucide.createIcons();
    </script>
<script defer src="{{ asset('assets/modal-navigation.js') }}?v={{ @filemtime(public_path('assets/modal-navigation.js')) }}"></script>
</body>
</html>
