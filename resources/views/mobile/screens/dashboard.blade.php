@extends('mobile.layouts.app')

@php
    $summary = $dashboardSummary ?? [
        'displaysOk' => 0,
        'displaysFailed' => 0,
        'workstations' => 0,
        'dueTasks' => 0,
        'staleWorkstations' => 0,
    ];
    $dashboardRole = session('role');
    $isUserDashboard = $dashboardRole === 'user';
    $isAdminDashboard = $dashboardRole === 'admin';
    $isSuperDashboard = $dashboardRole === 'super';

    $dashboardDescription = $isSuperDashboard
        ? 'Monitor cross-facility display health, fleet activity, and upcoming tasks from one operational surface.'
        : ($isAdminDashboard
            ? 'Track display health, recent activity, and schedule pressure inside your assigned facility.'
            : 'Review display health, recent activity, and upcoming tasks in a read-only workspace.');

    $failedSectionDescription = $isUserDashboard
        ? 'The latest displays currently reported as Not OK inside your visible scope.'
        : 'The most recent displays currently reported as Not OK across the visible scope.';

    $pastIssueSectionDescription = $isUserDashboard
        ? 'Failed task classifications from the past that still have not been resolved by the same task passing later.'
        : 'Historical failed task classifications that remain unresolved across the visible scope.';

    $recentSectionDescription = $isUserDashboard
        ? 'The latest ten completed test results available to your account.'
        : 'The latest ten completed test results in the current scope.';

    $dueSectionDescription = $isUserDashboard
        ? 'Up to ten due tasks in a read-only schedule overview.'
        : 'Up to ten due tasks across calibration and QA schedules.';

    $scopePill = $isSuperDashboard
        ? ['label' => 'Super scope', 'class' => 'mobile-chip']
        : ($isAdminDashboard
            ? ['label' => 'Facility scope', 'class' => 'rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-[11px] font-semibold text-emerald-700']
            : ['label' => 'Read only', 'class' => 'rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11px] font-semibold text-slate-600']);
@endphp

@push('head')
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @keyframes mobile-dashboard-shimmer {
            100% {
                transform: translateX(100%);
            }
        }

        .mobile-dashboard-screen {
            display: grid;
            gap: var(--mobile-section-gap);
        }

        .mobile-dashboard-hero {
            position: relative;
            overflow: hidden;
            padding: 1rem;
            background:
                radial-gradient(circle at top right, rgba(14, 165, 233, 0.18), transparent 34%),
                radial-gradient(circle at bottom left, rgba(16, 185, 129, 0.1), transparent 30%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(248, 250, 252, 0.94));
            border-color: rgba(191, 219, 254, 0.45);
            box-shadow: 0 18px 34px rgba(15, 23, 42, 0.06);
        }

        .mobile-dashboard-hero::before {
            content: '';
            position: absolute;
            inset: -32% auto auto 52%;
            height: 12rem;
            width: 12rem;
            transform: translateX(-50%);
            border-radius: 999px;
            background: radial-gradient(circle, rgba(125, 211, 252, 0.28), transparent 72%);
            pointer-events: none;
        }

        .mobile-dashboard-hero::after {
            content: '';
            position: absolute;
            inset: auto -18% -42% auto;
            height: 14rem;
            width: 14rem;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(14, 165, 233, 0.12), transparent 72%);
            pointer-events: none;
        }

        .mobile-dashboard-hero-head,
        .mobile-dashboard-hero-foot {
            position: relative;
            z-index: 1;
        }

        .mobile-dashboard-hero-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.9rem;
        }

        .mobile-dashboard-ribbon {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            border-radius: 999px;
            border: 1px solid rgba(191, 219, 254, 0.9);
            background: rgba(255, 255, 255, 0.8);
            padding: 0.34rem 0.66rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #0369a1;
            backdrop-filter: blur(10px);
        }

        .mobile-dashboard-hero-title {
            margin-top: 0.68rem;
            font-size: var(--type-page);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.045em;
            line-height: 0.98;
            color: #0f172a;
        }

        .mobile-dashboard-hero-copy {
            margin-top: 0.7rem;
            max-width: 18.5rem;
            font-size: var(--type-small);
            line-height: 1.58;
            color: #475569;
        }

        .mobile-dashboard-refresh {
            display: inline-flex;
            height: 2.7rem;
            width: 2.7rem;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            border: 1px solid rgba(226, 232, 240, 0.95);
            background: rgba(255, 255, 255, 0.9);
            color: #475569;
            box-shadow: 0 14px 24px rgba(15, 23, 42, 0.06);
            backdrop-filter: blur(10px);
            transition: transform 160ms ease, box-shadow 160ms ease;
        }

        .mobile-dashboard-refresh:active {
            transform: scale(0.97);
        }

        .mobile-dashboard-hero-status {
            display: inline-flex;
            align-items: center;
            gap: 0.46rem;
            margin-top: 0.82rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.4;
            color: #334155;
        }

        .mobile-dashboard-scope-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.88rem;
        }

        .mobile-dashboard-chip {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-dashboard-screen .mobile-stat-grid {
            gap: 0.65rem;
        }

        .mobile-dashboard-screen .mobile-stat-tile {
            position: relative;
            overflow: hidden;
            min-width: 0;
            border-radius: 1.12rem;
            border: 1px solid rgba(203, 213, 225, 0.72);
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(248, 250, 252, 0.94));
            padding: 0.86rem 0.88rem;
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.045);
        }

        .mobile-dashboard-screen .mobile-stat-tile::after {
            content: '';
            position: absolute;
            inset: auto -18% -35% auto;
            height: 4rem;
            width: 4rem;
            border-radius: 999px;
            background: radial-gradient(circle, rgba(148, 163, 184, 0.12), transparent 72%);
            pointer-events: none;
        }

        .mobile-dashboard-screen .mobile-stat-tile.primary {
            border-color: rgba(125, 211, 252, 0.52);
            background:
                radial-gradient(circle at top right, rgba(14, 165, 233, 0.18), transparent 42%),
                linear-gradient(180deg, rgba(239, 246, 255, 0.98), rgba(250, 252, 255, 0.98));
        }

        .mobile-dashboard-screen .mobile-stat-label {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            color: #94a3b8;
        }

        .mobile-dashboard-screen .mobile-stat-value {
            margin-top: 0.42rem;
            font-size: 1.92rem;
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.045em;
            line-height: 0.98;
            color: #0f172a;
        }

        .mobile-dashboard-screen .mobile-stat-note {
            margin-top: 0.32rem;
            max-width: 7rem;
            font-size: var(--type-caption);
            line-height: 1.42;
            color: #64748b;
        }

        .mobile-dashboard-module {
            padding: 0.95rem;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(250, 252, 255, 0.94));
            border-color: rgba(226, 232, 240, 0.9);
        }

        .mobile-dashboard-section-bar {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.8rem;
            margin-bottom: 0.8rem;
        }

        .mobile-dashboard-section-title {
            font-size: var(--type-body);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.025em;
            color: #0f172a;
        }

        .mobile-dashboard-section-copy {
            margin-top: 0.25rem;
            max-width: 18rem;
            font-size: var(--type-caption);
            line-height: 1.48;
            color: #64748b;
        }

        .mobile-dashboard-section-tools {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            flex: 0 0 auto;
        }

        .mobile-dashboard-section-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2.2rem;
            height: 2rem;
            border-radius: 999px;
            border: 1px solid rgba(191, 219, 254, 0.95);
            background: rgba(239, 246, 255, 0.96);
            padding: 0 0.68rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1;
            color: #0f172a;
        }

        .mobile-dashboard-section-count.neutral {
            border-color: rgba(226, 232, 240, 0.95);
            background: rgba(248, 250, 252, 0.98);
            color: #475569;
        }

        .mobile-dashboard-section-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 2rem;
            min-width: 2rem;
            border-radius: 999px;
            border: 1px solid rgba(226, 232, 240, 0.95);
            background: rgba(255, 255, 255, 0.96);
            padding: 0 0.72rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #334155;
            box-shadow: 0 10px 22px rgba(15, 23, 42, 0.04);
            transition: transform 160ms ease, box-shadow 160ms ease;
        }

        .mobile-dashboard-section-action.icon-only {
            width: 2rem;
            padding: 0;
        }

        .mobile-dashboard-section-action:active {
            transform: scale(0.97);
        }

        .mobile-dashboard-section-action.text {
            min-width: auto;
            padding: 0 0.86rem;
        }

        .mobile-dashboard-list,
        .mobile-dashboard-skeleton-list {
            display: grid;
            gap: 0.58rem;
        }

        .mobile-dashboard-card,
        .mobile-dashboard-skeleton-card {
            position: relative;
            overflow: hidden;
            border-radius: 1.02rem;
            border: 1px solid rgba(226, 232, 240, 0.88);
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(248, 250, 252, 0.94));
            padding: 0.88rem 0.9rem;
            box-shadow: 0 10px 22px rgba(15, 23, 42, 0.035);
        }

        .mobile-dashboard-card::before,
        .mobile-dashboard-skeleton-card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0.78rem;
            bottom: 0.78rem;
            width: 3px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.3);
        }

        .mobile-dashboard-card.run::before,
        .mobile-dashboard-skeleton-card.run::before {
            background: linear-gradient(180deg, rgba(16, 185, 129, 0.9), rgba(5, 150, 105, 0.45));
        }

        .mobile-dashboard-card.alert::before,
        .mobile-dashboard-skeleton-card.alert::before {
            background: linear-gradient(180deg, rgba(244, 63, 94, 0.92), rgba(225, 29, 72, 0.46));
        }

        .mobile-dashboard-card.info::before,
        .mobile-dashboard-card.due::before,
        .mobile-dashboard-skeleton-card.due::before {
            background: linear-gradient(180deg, rgba(14, 165, 233, 0.9), rgba(2, 132, 199, 0.45));
        }

        .mobile-dashboard-card.sync::before,
        .mobile-dashboard-skeleton-card.sync::before {
            background: linear-gradient(180deg, rgba(245, 158, 11, 0.92), rgba(217, 119, 6, 0.46));
        }

        .mobile-dashboard-card.is-link {
            transition: transform 160ms ease, box-shadow 160ms ease, border-color 160ms ease;
        }

        .mobile-dashboard-card.is-link:active {
            transform: scale(0.992);
        }

        .mobile-dashboard-card {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.82rem;
            align-items: center;
        }

        .mobile-dashboard-skeleton-card {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.82rem;
            align-items: center;
        }

        .mobile-dashboard-card-main,
        .mobile-dashboard-skeleton-main {
            min-width: 0;
        }

        .mobile-dashboard-card-side,
        .mobile-dashboard-skeleton-side {
            display: flex;
            min-width: 4.85rem;
            flex-direction: column;
            align-items: flex-end;
            justify-content: space-between;
            gap: 0.48rem;
            align-self: stretch;
        }

        .mobile-dashboard-card-kicker {
            display: inline-flex;
            align-items: center;
            gap: 0.38rem;
            min-width: 0;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-dashboard-card-dot {
            height: 0.42rem;
            width: 0.42rem;
            border-radius: 999px;
            flex: 0 0 auto;
            background: #94a3b8;
        }

        .mobile-dashboard-card-dot.run {
            background: #10b981;
        }

        .mobile-dashboard-card-dot.alert {
            background: #f43f5e;
        }

        .mobile-dashboard-card-dot.info,
        .mobile-dashboard-card-dot.due {
            background: #0ea5e9;
        }

        .mobile-dashboard-card-dot.sync {
            background: #f59e0b;
        }

        .mobile-dashboard-card-title {
            margin-top: 0.36rem;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            overflow: hidden;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            line-height: 1.34;
            letter-spacing: -0.015em;
            color: #0f172a;
        }

        .mobile-dashboard-card-context,
        .mobile-dashboard-card-detail {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .mobile-dashboard-card-context {
            margin-top: 0.24rem;
            -webkit-line-clamp: 1;
            font-size: var(--type-caption);
            line-height: 1.42;
            color: #64748b;
        }

        .mobile-dashboard-card-detail {
            margin-top: 0.3rem;
            -webkit-line-clamp: 2;
            font-size: var(--type-caption);
            line-height: 1.48;
            color: #475569;
        }

        .mobile-dashboard-card-detail.problem {
            color: #dc2626;
            font-weight: var(--type-weight-strong);
        }

        .mobile-dashboard-card-time {
            text-align: right;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.35;
            color: #64748b;
        }

        .mobile-dashboard-card-state {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 4.2rem;
            border-radius: 999px;
            padding: 0.3rem 0.58rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            border: 1px solid rgba(148, 163, 184, 0.16);
            color: #475569;
            background: rgba(248, 250, 252, 0.95);
        }

        .mobile-dashboard-card-state.run {
            border-color: rgba(16, 185, 129, 0.18);
            color: #047857;
            background: rgba(16, 185, 129, 0.08);
        }

        .mobile-dashboard-card-state.alert {
            border-color: rgba(244, 63, 94, 0.18);
            color: #be123c;
            background: rgba(244, 63, 94, 0.08);
        }

        .mobile-dashboard-card-state.due {
            border-color: rgba(14, 165, 233, 0.18);
            color: #0369a1;
            background: rgba(14, 165, 233, 0.08);
        }

        .mobile-dashboard-card-state.sync {
            border-color: rgba(245, 158, 11, 0.18);
            color: #b45309;
            background: rgba(245, 158, 11, 0.08);
        }

        .mobile-dashboard-skeleton-card::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.75), transparent);
            transform: translateX(-100%);
            animation: mobile-dashboard-shimmer 1.35s infinite;
        }

        .mobile-dashboard-skeleton-pill,
        .mobile-dashboard-skeleton-line,
        .mobile-dashboard-skeleton-badge {
            display: block;
            border-radius: 999px;
            background: rgba(226, 232, 240, 0.92);
        }

        .mobile-dashboard-skeleton-pill {
            height: 0.7rem;
            width: 4.9rem;
        }

        .mobile-dashboard-skeleton-line {
            margin-top: 0.46rem;
            height: 0.74rem;
        }

        .mobile-dashboard-skeleton-line.lg {
            width: 76%;
        }

        .mobile-dashboard-skeleton-line.md {
            width: 58%;
        }

        .mobile-dashboard-skeleton-line.sm {
            width: 42%;
        }

        .mobile-dashboard-skeleton-line.xs {
            width: 3.2rem;
            margin-top: auto;
            align-self: flex-end;
        }

        .mobile-dashboard-skeleton-badge {
            height: 1.45rem;
            width: 4.2rem;
            margin-top: 0.18rem;
        }

        .mobile-dashboard-screen .mobile-accordion-label {
            font-size: var(--type-caption);
            letter-spacing: .06em;
        }

        .mobile-dashboard-screen .mobile-accordion-value {
            font-size: var(--type-caption);
            line-height: 1.5;
        }

        .mobile-dashboard-screen .mobile-panel p.text-\[10px\],
        .mobile-dashboard-screen .rounded-\[1rem\] p.text-\[10px\],
        .mobile-dashboard-screen .rounded-\[1\.1rem\] p.text-\[10px\] {
            font-size: var(--type-caption);
        }

        .mobile-dashboard-screen .mobile-panel p.text-\[12px\],
        .mobile-dashboard-screen .rounded-\[1rem\] p.text-\[12px\],
        .mobile-dashboard-screen .rounded-\[1\.1rem\] p.text-\[12px\] {
            font-size: var(--type-caption);
            line-height: 1.45;
        }

        .mobile-dashboard-viewall-shell {
            position: fixed;
            inset: 0;
            z-index: 55;
            pointer-events: none;
        }

        .mobile-dashboard-viewall-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.26);
            opacity: 0;
            transition: opacity 220ms ease;
        }

        .mobile-dashboard-viewall-drawer {
            position: absolute;
            left: 50%;
            right: auto;
            bottom: calc(5rem + env(safe-area-inset-bottom) + 0.35rem);
            width: min(calc(100% - 1rem), 428px);
            max-height: min(78vh, calc(100vh - var(--mobile-dashboard-overlay-top, 4.4rem) - 5.75rem));
            transform: translate3d(-50%, calc(100% + 5.75rem), 0);
            opacity: 0;
            transition: transform 340ms cubic-bezier(0.22, 1, 0.36, 1), opacity 220ms ease;
            border-radius: 1.35rem 1.35rem 1.05rem 1.05rem;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(248, 250, 252, 0.96));
            border: 1px solid rgba(226, 232, 240, 0.95);
            box-shadow: 0 -18px 48px rgba(15, 23, 42, 0.22);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            pointer-events: auto;
            overscroll-behavior: contain;
            touch-action: pan-y;
        }

        .mobile-dashboard-viewall-shell.open {
            pointer-events: auto;
        }

        .mobile-dashboard-viewall-shell.open .mobile-dashboard-viewall-backdrop {
            opacity: 1;
        }

        .mobile-dashboard-viewall-shell.open .mobile-dashboard-viewall-drawer {
            transform: translate3d(-50%, 0, 0);
            opacity: 1;
        }

        .mobile-dashboard-viewall-head {
            position: sticky;
            top: 0;
            z-index: 2;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.8rem;
            padding: 0.95rem 0.95rem 0.78rem;
            border-bottom: 1px solid rgba(226, 232, 240, 0.82);
            background:
                radial-gradient(circle at top right, rgba(14, 165, 233, 0.12), transparent 42%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(248, 250, 252, 0.94));
            backdrop-filter: blur(16px);
        }

        .mobile-dashboard-viewall-nav {
            display: inline-flex;
            align-items: center;
            gap: 0.42rem;
            margin-bottom: 0.58rem;
            border-radius: 999px;
            border: 1px solid rgba(226, 232, 240, 0.92);
            background: rgba(255, 255, 255, 0.92);
            padding: 0.42rem 0.72rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #334155;
            box-shadow: 0 10px 22px rgba(15, 23, 42, 0.04);
        }

        .mobile-dashboard-viewall-head-copy {
            min-width: 0;
            flex: 1 1 auto;
        }

        .mobile-dashboard-viewall-kicker {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-dashboard-viewall-title {
            margin-top: 0.35rem;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.025em;
            color: #0f172a;
        }

        .mobile-dashboard-viewall-copy {
            margin-top: 0.3rem;
            font-size: var(--type-caption);
            line-height: 1.48;
            color: #64748b;
        }

        .mobile-dashboard-viewall-body {
            display: flex;
            min-height: 0;
            max-height: 100%;
            flex: 1 1 auto;
            flex-direction: column;
            gap: 0.8rem;
            overflow-y: auto;
            padding: 0.85rem 0.95rem 0.95rem;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            touch-action: pan-y;
        }

        .mobile-dashboard-screen {
            gap: 0.72rem;
        }

        .mobile-dashboard-hero {
            padding: 0;
            border: 0;
            background: transparent;
            box-shadow: none;
            overflow: visible;
        }

        .mobile-dashboard-hero::before,
        .mobile-dashboard-hero::after {
            display: none;
        }

        .mobile-dashboard-hub {
            display: grid;
            gap: 0.7rem;
            border-radius: 1.05rem;
            border: 1px solid rgba(110, 123, 139, 0.14);
            background: rgba(255, 255, 255, 0.88);
            padding: 0.82rem;
            box-shadow: 0 12px 28px rgba(16, 24, 32, 0.055);
            backdrop-filter: blur(14px);
        }

        .mobile-dashboard-hub-top {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: start;
            gap: 0.72rem;
        }

        .mobile-dashboard-ribbon {
            padding: 0;
            border: 0;
            background: transparent;
            color: #047f8f;
            font-size: var(--type-caption);
            letter-spacing: .06em;
        }

        .mobile-dashboard-hero-title {
            margin-top: 0.3rem;
            font-size: var(--type-modal);
            font-weight: var(--type-weight-strong);
            letter-spacing: 0;
            line-height: 1.05;
            color: #101820;
        }

        .mobile-dashboard-hero-copy {
            margin-top: 0.35rem;
            max-width: 19rem;
            font-size: var(--type-caption);
            line-height: 1.42;
            color: #657282;
        }

        .mobile-dashboard-refresh {
            height: 2.3rem;
            width: 2.3rem;
            border-radius: 0.82rem;
            border-color: rgba(110, 123, 139, 0.14);
            box-shadow: none;
            color: #24313d;
        }

        .mobile-dashboard-alert-strip {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            align-items: center;
            gap: 0.6rem;
            border-radius: 0.82rem;
            border: 1px solid rgba(110, 123, 139, 0.12);
            background: #f4f7fa;
            padding: 0.62rem 0.68rem;
        }

        .mobile-dashboard-alert-mark {
            display: inline-flex;
            height: 1.85rem;
            width: 1.85rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.65rem;
            background: rgba(4, 127, 143, 0.1);
            color: #047f8f;
        }

        .mobile-dashboard-alert-title {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.22;
            color: #101820;
        }

        .mobile-dashboard-alert-copy {
            margin-top: 0.12rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.28;
            color: #657282;
        }

        .mobile-dashboard-alert-value {
            min-width: 2.15rem;
            border-radius: 999px;
            background: #101820;
            padding: 0.38rem 0.56rem;
            text-align: center;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #fff;
        }

        .mobile-dashboard-scope-row {
            margin-top: 0;
            gap: 0.42rem;
        }

        .mobile-dashboard-chip,
        .mobile-dashboard-scope-row .mobile-chip {
            border-radius: 999px;
            padding: 0.34rem 0.58rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-dashboard-jumpbar {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.42rem;
        }

        .mobile-dashboard-jumpbar a {
            display: flex;
            min-width: 0;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.22rem;
            border-radius: 0.78rem;
            border: 1px solid rgba(110, 123, 139, 0.12);
            background: rgba(255, 255, 255, 0.74);
            padding: 0.52rem 0.3rem;
            color: #526170;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.1;
        }

        .mobile-dashboard-jumpbar i {
            color: #047f8f;
        }

        .mobile-dashboard-screen .mobile-stat-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.42rem;
        }

        .mobile-dashboard-screen .mobile-stat-tile {
            min-width: 0;
            border-radius: 0.82rem;
            border-color: rgba(110, 123, 139, 0.12);
            background: rgba(255, 255, 255, 0.78);
            padding: 0.58rem 0.48rem;
            box-shadow: none;
        }

        .mobile-dashboard-screen .mobile-stat-tile::after {
            display: none;
        }

        .mobile-dashboard-screen .mobile-stat-tile.primary {
            border-color: rgba(4, 127, 143, 0.26);
            background: rgba(4, 127, 143, 0.08);
        }

        .mobile-dashboard-screen .mobile-stat-label {
            min-height: 1.85rem;
            font-size: var(--type-caption);
            letter-spacing: 0;
            line-height: 1.16;
            color: #657282;
        }

        .mobile-dashboard-screen .mobile-stat-value {
            margin-top: 0.22rem;
            font-size: var(--type-modal);
            font-weight: var(--type-weight-strong);
            letter-spacing: 0;
            color: #101820;
        }

        .mobile-dashboard-screen .mobile-stat-note {
            display: none;
        }

        .mobile-dashboard-module {
            padding: 0.78rem;
            border-radius: 0.95rem;
            border-color: rgba(110, 123, 139, 0.14);
            background: rgba(255, 255, 255, 0.86);
            box-shadow: 0 10px 24px rgba(16, 24, 32, 0.04);
        }

        .mobile-dashboard-section-bar {
            align-items: center;
            margin-bottom: 0.62rem;
        }

        .mobile-dashboard-section-title {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: 0;
            color: #101820;
        }

        .mobile-dashboard-section-copy {
            margin-top: 0.16rem;
            font-size: var(--type-caption);
            line-height: 1.32;
            color: #657282;
        }

        .mobile-dashboard-section-count {
            height: 1.72rem;
            min-width: 1.9rem;
            border-color: rgba(110, 123, 139, 0.12);
            background: #f4f7fa;
            padding: 0 0.54rem;
            font-size: var(--type-caption);
        }

        .mobile-dashboard-section-action {
            height: 1.72rem;
            min-width: 1.72rem;
            border-color: rgba(110, 123, 139, 0.12);
            box-shadow: none;
            font-size: var(--type-caption);
        }

        .mobile-dashboard-card,
        .mobile-dashboard-skeleton-card {
            border-radius: 0.82rem;
            border-color: rgba(110, 123, 139, 0.12);
            background: rgba(250, 252, 253, 0.9);
            padding: 0.68rem 0.72rem;
            box-shadow: none;
        }

        .mobile-dashboard-card::before,
        .mobile-dashboard-skeleton-card::before {
            top: 0.62rem;
            bottom: 0.62rem;
            width: 2px;
        }

        .mobile-dashboard-card {
            gap: 0.58rem;
        }

        .mobile-dashboard-card-side,
        .mobile-dashboard-skeleton-side {
            min-width: 4.25rem;
        }

        .mobile-dashboard-card-kicker {
            font-size: var(--type-caption);
            letter-spacing: 0.08em;
        }

        .mobile-dashboard-card-title {
            margin-top: 0.22rem;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: 0;
            line-height: 1.25;
        }

        .mobile-dashboard-card-context,
        .mobile-dashboard-card-detail {
            font-size: var(--type-caption);
            line-height: 1.3;
        }

        .mobile-dashboard-card-state {
            min-width: 3.65rem;
            padding: 0.25rem 0.46rem;
            font-size: var(--type-caption);
            letter-spacing: 0.06em;
        }

        .mobile-dashboard-card-time {
            font-size: var(--type-caption);
        }

        :root {
            --native-bg-deep: #08090d;
            --native-bg-surface: #10121a;
            --native-bg-card: #171a25;
            --native-bg-elevated: #1e2130;
            --native-border: rgba(255,255,255,0.07);
            --native-border-light: rgba(255,255,255,0.12);
            --native-text: #f0f1f5;
            --native-muted: #8b8fa3;
            --native-dim: #555870;
            --native-green: #22c55e;
            --native-green-dim: rgba(34,197,94,0.12);
            --native-amber: #f59e0b;
            --native-amber-dim: rgba(245,158,11,0.12);
            --native-red: #ef4444;
            --native-red-dim: rgba(239,68,68,0.12);
            --native-blue: #3b82f6;
            --native-blue-dim: rgba(59,130,246,0.12);
            --native-teal: #14b8a6;
            --native-teal-dim: rgba(20,184,166,0.12);
        }

        body {
            background: #05060a !important;
            color: var(--native-text);
            font-family: 'DM Sans', sans-serif !important;
        }

        .mobile-shell {
            position: relative;
            max-width: 440px;
            background: var(--native-bg-deep) !important;
            color: var(--native-text);
            box-shadow: 0 0 0 1px rgba(255,255,255,0.04), 0 28px 80px rgba(0,0,0,0.58) !important;
            overflow: hidden;
        }

        .mobile-appbar-shell {
            display: none;
        }

        #mobile-main-content {
            padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
            background: var(--native-bg-deep);
        }

        .mobile-dashboard-screen {
            min-height: 100vh;
            display: block;
            padding: max(1.1rem, env(safe-area-inset-top)) 22px 1.2rem;
            background:
                radial-gradient(circle at 82% 0%, rgba(20,184,166,0.12), transparent 28%),
                linear-gradient(180deg, #08090d 0%, #090a0f 100%);
        }

        .mobile-dashboard-native-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.1rem;
            animation: mobileDashboardRise 420ms ease both;
        }

        .mobile-dashboard-greeting {
            font-size: var(--type-small);
            color: #aab0c8;
        }

        .mobile-dashboard-title-row {
            display: flex;
            align-items: center;
            gap: 0.62rem;
            margin-top: 0.2rem;
        }

        .mobile-dashboard-title-row h1,
        .mobile-dashboard-section-title,
        .mobile-dashboard-viewall-title {
            font-family: 'Space Grotesk', sans-serif;
        }

        .mobile-dashboard-title-row h1 {
            font-size: var(--type-modal);
            font-weight: var(--type-weight-strong);
            line-height: 1;
            letter-spacing: -0.04em;
            color: var(--native-text);
        }

        .mobile-dashboard-live-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.28rem;
            border-radius: 999px;
            background: var(--native-green-dim);
            padding: 0.2rem 0.5rem;
            color: var(--native-green);
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .mobile-dashboard-live-badge::before {
            content: '';
            width: 5px;
            height: 5px;
            border-radius: 999px;
            background: currentColor;
            animation: mobileDashboardPulse 2s ease infinite;
        }

        .mobile-dashboard-header-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .mobile-dashboard-header-btn {
            position: relative;
            display: inline-flex;
            width: 38px;
            height: 38px;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            border: 1px solid var(--native-border);
            background: var(--native-bg-card);
            color: var(--native-muted);
            transition: transform 160ms ease, background 160ms ease;
        }

        .mobile-dashboard-header-btn:active {
            transform: scale(0.93);
            background: var(--native-bg-elevated);
        }

        .mobile-dashboard-header-btn .notif-dot {
            position: absolute;
            top: 7px;
            right: 7px;
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: var(--native-red);
            border: 1.5px solid var(--native-bg-card);
        }

        .mobile-dashboard-search {
            display: flex;
            height: 46px;
            align-items: center;
            gap: 0.65rem;
            margin-bottom: 1.2rem;
            border: 1px solid var(--native-border);
            border-radius: 14px;
            background: var(--native-bg-card);
            padding: 0 0.95rem;
            color: var(--native-dim);
            animation: mobileDashboardRise 460ms 80ms ease both;
        }

        .mobile-dashboard-search span {
            flex: 1;
            font-size: var(--type-body);
        }

        .mobile-dashboard-search-kbd {
            flex: 0 0 auto !important;
            border: 1px solid var(--native-border);
            border-radius: 6px;
            background: var(--native-bg-elevated);
            padding: 0.22rem 0.46rem;
            font-size: var(--type-caption) !important;
            color: var(--native-dim);
        }

        .mobile-dashboard-hero.mobile-panel,
        .mobile-dashboard-module.mobile-panel {
            border: 0;
            background: transparent;
            box-shadow: none;
        }

        .mobile-dashboard-hero,
        .mobile-dashboard-hub {
            margin: 0;
            padding: 0;
        }

        .mobile-dashboard-ribbon,
        .mobile-dashboard-hero-title,
        .mobile-dashboard-hero-copy,
        .mobile-dashboard-alert-strip,
        .mobile-dashboard-scope-row,
        .mobile-dashboard-jumpbar,
        .mobile-dashboard-refresh {
            display: none !important;
        }

        .mobile-stat-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 1.5rem;
            animation: mobileDashboardRise 500ms 150ms ease both;
        }

        .mobile-dashboard-screen .mobile-stat-tile {
            position: relative;
            min-height: 152px;
            overflow: hidden;
            border: 1px solid var(--native-border-light);
            border-radius: 16px;
            background: var(--native-bg-card);
            padding: 1rem;
            box-shadow: none;
            animation: mobileDashboardCardIn 420ms ease both;
        }

        .mobile-dashboard-screen .mobile-stat-tile:nth-child(2) { animation-delay: 80ms; }
        .mobile-dashboard-screen .mobile-stat-tile:nth-child(3) { animation-delay: 160ms; }
        .mobile-dashboard-screen .mobile-stat-tile:nth-child(4) { animation-delay: 240ms; }

        .mobile-dashboard-screen .mobile-stat-tile::before {
            content: '';
            position: absolute;
            inset: 0 0 auto 0;
            height: 2px;
            background: linear-gradient(90deg, var(--native-green), transparent);
        }

        .mobile-dashboard-screen .mobile-stat-tile.primary::before {
            background: linear-gradient(90deg, var(--native-amber), transparent);
        }

        .mobile-dashboard-screen .mobile-stat-tile:nth-child(3)::before {
            background: linear-gradient(90deg, var(--native-blue), transparent);
        }

        .mobile-dashboard-screen .mobile-stat-tile:nth-child(4)::before {
            background: linear-gradient(90deg, var(--native-teal), transparent);
        }

        .mobile-dashboard-screen .mobile-stat-label {
            margin-top: 3.2rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.07em;
            color: var(--native-dim);
        }

        .mobile-dashboard-screen .mobile-stat-value {
            margin-top: 0.22rem;
            font-family: 'Space Grotesk', sans-serif;
            font-size: var(--type-page);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.06em;
            line-height: 1;
            color: var(--native-text);
        }

        .mobile-dashboard-screen .mobile-stat-note {
            margin-top: 0.42rem;
            max-width: none;
            font-size: var(--type-caption);
            color: var(--native-muted);
        }

        .mobile-dashboard-screen .mobile-stat-tile::after {
            content: '';
            position: absolute;
            left: 1rem;
            top: 1rem;
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: var(--native-green-dim);
        }

        .mobile-dashboard-screen .mobile-stat-tile.primary::after { background: var(--native-amber-dim); }
        .mobile-dashboard-screen .mobile-stat-tile:nth-child(3)::after { background: var(--native-blue-dim); }
        .mobile-dashboard-screen .mobile-stat-tile:nth-child(4)::after { background: var(--native-teal-dim); }

        .mobile-dashboard-quick-actions {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin: 0 0 1.45rem;
            animation: mobileDashboardRise 520ms 260ms ease both;
        }

        .mobile-dashboard-quick-action {
            display: flex;
            min-width: 0;
            flex: 1;
            flex-direction: column;
            align-items: center;
            gap: 0.45rem;
            color: var(--native-muted);
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-dashboard-quick-icon {
            display: inline-flex;
            width: 52px;
            height: 52px;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            color: var(--native-green);
            background: linear-gradient(135deg, rgba(34,197,94,0.16), rgba(34,197,94,0.05));
        }

        .mobile-dashboard-quick-action:nth-child(2) .mobile-dashboard-quick-icon { color: var(--native-blue); background: linear-gradient(135deg, rgba(59,130,246,0.16), rgba(59,130,246,0.05)); }
        .mobile-dashboard-quick-action:nth-child(3) .mobile-dashboard-quick-icon { color: var(--native-amber); background: linear-gradient(135deg, rgba(245,158,11,0.16), rgba(245,158,11,0.05)); }
        .mobile-dashboard-quick-action:nth-child(4) .mobile-dashboard-quick-icon { color: var(--native-teal); background: linear-gradient(135deg, rgba(20,184,166,0.16), rgba(20,184,166,0.05)); }

        .mobile-dashboard-module {
            margin-bottom: 1.35rem;
            padding: 0;
        }

        .mobile-dashboard-section-bar {
            margin-bottom: 0.78rem;
        }

        .mobile-dashboard-section-title {
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.04em;
            color: var(--native-text);
        }

        .mobile-dashboard-section-copy {
            display: none;
        }

        .mobile-dashboard-section-count {
            min-width: auto;
            height: auto;
            border: 0;
            background: transparent;
            padding: 0;
            color: var(--native-muted);
        }

        .mobile-dashboard-section-action {
            height: auto;
            min-width: auto;
            border: 0;
            background: transparent;
            padding: 0;
            box-shadow: none;
            color: var(--native-teal);
            font-size: var(--type-caption);
        }

        .mobile-dashboard-section-action.text::after {
            content: '›';
            margin-left: 0.18rem;
            font-size: var(--type-body);
            line-height: 1;
        }

        .mobile-dashboard-list,
        .mobile-dashboard-skeleton-list {
            gap: 8px;
        }

        .mobile-dashboard-card,
        .mobile-dashboard-skeleton-card {
            border: 1px solid var(--native-border);
            border-radius: 14px;
            background: var(--native-bg-card);
            padding: 0.88rem;
            box-shadow: none;
        }

        .mobile-dashboard-card::before,
        .mobile-dashboard-skeleton-card::before {
            display: none;
        }

        .mobile-dashboard-card-title { color: var(--native-text); font-size: var(--type-small); }
        .mobile-dashboard-card-context,
        .mobile-dashboard-card-time { color: var(--native-dim); }
        .mobile-dashboard-card-detail { color: var(--native-muted); }
        .mobile-dashboard-card-detail.problem { color: #f87171; }

        .mobile-dashboard-card-state {
            border: 0;
            border-radius: 6px;
            background: var(--native-green-dim);
            color: var(--native-green);
        }

        .mobile-dashboard-card-state.alert { background: var(--native-red-dim); color: var(--native-red); }
        .mobile-dashboard-card-state.due,
        .mobile-dashboard-card-state.sync { background: var(--native-amber-dim); color: var(--native-amber); }

        .mobile-empty {
            border-color: var(--native-border);
            background: var(--native-bg-card);
            color: var(--native-muted);
        }

        .mobile-dashboard-viewall-backdrop { background: rgba(0,0,0,0.56); }
        .mobile-dashboard-viewall-drawer {
            background: var(--native-bg-surface);
            border: 1px solid var(--native-border-light);
            color: var(--native-text);
            box-shadow: 0 -24px 52px rgba(0,0,0,0.52);
        }
        .mobile-dashboard-viewall-head {
            background: linear-gradient(180deg, rgba(16,18,26,0.98), rgba(16,18,26,0.9));
            border-bottom-color: var(--native-border);
        }
        .mobile-dashboard-viewall-kicker,
        .mobile-dashboard-viewall-copy,
        .mobile-dashboard-viewall-nav { color: var(--native-muted); }
        .mobile-dashboard-viewall-title { color: var(--native-text); }

        .mobile-native-bottom-nav,
        .mobile-native-menu-overlay,
        .mobile-native-menu-sheet {
            font-family: 'DM Sans', sans-serif;
        }

        .mobile-native-bottom-nav {
            position: fixed;
            left: 50%;
            bottom: 0;
            z-index: 90;
            display: flex;
            width: 100%;
            max-width: 440px;
            height: 88px;
            transform: translateX(-50%);
            align-items: flex-start;
            justify-content: space-around;
            padding: 10px 12px max(12px, env(safe-area-inset-bottom));
            background: linear-gradient(to top, var(--native-bg-deep) 70%, rgba(8,9,13,0));
            border-top: 1px solid var(--native-border);
        }

        .mobile-native-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            min-width: 58px;
            padding: 4px 6px;
            color: var(--native-dim);
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-native-nav-icon {
            width: 20px;
            height: 20px;
        }

        .mobile-native-nav-item.active {
            color: var(--native-teal);
        }

        .mobile-native-center-btn {
            display: inline-flex;
            width: 50px;
            height: 50px;
            align-items: center;
            justify-content: center;
            margin-top: -18px;
            border-radius: 17px;
            background: linear-gradient(135deg, var(--native-teal), #0d9488);
            color: white;
            box-shadow: 0 8px 26px rgba(20,184,166,0.35);
        }

        .mobile-native-menu-overlay {
            position: fixed;
            inset: 0;
            z-index: 120;
            background: rgba(0,0,0,0.56);
            opacity: 0;
            transition: opacity 260ms ease;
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
            border-radius: 24px 24px 0 0;
            border: 1px solid var(--native-border-light);
            background: var(--native-bg-surface);
            color: var(--native-text);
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
            background: var(--native-dim);
            opacity: 0.5;
        }

        .mobile-native-sheet-head {
            padding: 8px 24px 16px;
            border-bottom: 1px solid var(--native-border);
        }

        .mobile-native-sheet-head h3 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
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
            color: var(--native-text);
            text-align: left;
        }

        .mobile-native-sheet-item i,
        .mobile-native-sheet-item svg {
            width: 20px;
            height: 20px;
            color: var(--native-muted);
        }

        .mobile-native-sheet-item.active-menu {
            background: var(--native-bg-elevated);
            color: var(--native-teal);
        }

        .mobile-native-sheet-item.active-menu svg {
            color: var(--native-teal);
        }

        .mobile-native-sheet-divider {
            height: 1px;
            margin: 6px 12px;
            background: var(--native-border);
        }

        @keyframes mobileDashboardPulse {
            50% { opacity: 0.42; transform: scale(0.74); }
        }

        @keyframes mobileDashboardRise {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes mobileDashboardCardIn {
            from { opacity: 0; transform: translateY(16px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* Light native shell: keeps the template structure but aligns the surface with desktop. */
        :root {
            --native-bg-deep: #eef3f8;
            --native-bg-surface: #ffffff;
            --native-bg-card: #ffffff;
            --native-bg-elevated: #f4f7fa;
            --native-border: rgba(110,123,139,0.16);
            --native-border-light: rgba(110,123,139,0.22);
            --native-text: #101820;
            --native-muted: #657282;
            --native-dim: #8b99aa;
            --native-green: #009b72;
            --native-green-dim: rgba(0,155,114,0.11);
            --native-amber: #d97706;
            --native-amber-dim: rgba(217,119,6,0.11);
            --native-red: #e11d48;
            --native-red-dim: rgba(225,29,72,0.1);
            --native-blue: #0284c7;
            --native-blue-dim: rgba(2,132,199,0.11);
            --native-teal: #047f8f;
            --native-teal-dim: rgba(4,127,143,0.11);
        }

        body {
            background: #edf2f6 !important;
            color: var(--native-text);
        }

        .mobile-shell {
            background: linear-gradient(180deg, #f8fbfd 0%, #edf3f7 100%) !important;
            box-shadow: 0 0 0 1px rgba(110,123,139,0.08), 0 24px 64px rgba(16,24,32,0.12) !important;
        }

        #mobile-main-content,
        .mobile-dashboard-screen {
            background:
                radial-gradient(circle at 86% 0%, rgba(4,127,143,0.1), transparent 30%),
                linear-gradient(180deg, #f8fbfd 0%, #eef3f8 100%) !important;
        }

        .mobile-dashboard-greeting {
            color: #607082;
        }

        .mobile-dashboard-title-row h1,
        .mobile-dashboard-section-title,
        .mobile-dashboard-card-title,
        .mobile-dashboard-viewall-title {
            color: var(--native-text) !important;
        }

        .mobile-dashboard-header-btn,
        .mobile-dashboard-search,
        .mobile-dashboard-screen .mobile-stat-tile,
        .mobile-dashboard-card,
        .mobile-dashboard-skeleton-card,
        .mobile-empty {
            border-color: var(--native-border);
            background: rgba(255,255,255,0.94);
            box-shadow: 0 10px 24px rgba(15,23,42,0.04);
        }

        .mobile-dashboard-search {
            color: #7b8796;
        }

        .mobile-dashboard-search-kbd {
            border-color: rgba(110,123,139,0.14);
            background: #f4f7fa;
            color: #7b8796;
        }

        .mobile-dashboard-screen .mobile-stat-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 10px !important;
            border-top: 0 !important;
            padding-top: 0 !important;
        }

        .mobile-dashboard-screen .mobile-stat-tile {
            min-height: 142px !important;
            border-radius: 18px !important;
            padding: 1rem !important;
        }

        .mobile-dashboard-screen .mobile-stat-tile.primary {
            border-color: rgba(217,119,6,0.24);
            background:
                radial-gradient(circle at top right, rgba(217,119,6,0.08), transparent 44%),
                rgba(255,255,255,0.96);
        }

        .mobile-dashboard-screen .mobile-stat-label {
            margin-top: 3rem !important;
            min-height: auto !important;
            font-size: var(--type-caption) !important;
            letter-spacing: 0.07em !important;
            color: #7b8796 !important;
        }

        .mobile-dashboard-screen .mobile-stat-value {
            font-size: var(--type-page) !important;
            color: #101820 !important;
        }

        .mobile-dashboard-screen .mobile-stat-note {
            display: block !important;
            color: #607082 !important;
        }

        .mobile-dashboard-quick-icon {
            box-shadow: 0 10px 18px rgba(15,23,42,0.035);
        }

        .mobile-dashboard-card-context,
        .mobile-dashboard-card-time,
        .mobile-dashboard-card-detail,
        .mobile-dashboard-card-kicker {
            color: #6f7f91 !important;
        }

        .mobile-dashboard-card-detail.problem {
            color: #e11d48 !important;
        }

        .mobile-native-bottom-nav {
            background: linear-gradient(to top, rgba(248,251,253,0.98) 72%, rgba(248,251,253,0));
            border-top-color: rgba(110,123,139,0.13);
            box-shadow: 0 -14px 34px rgba(16,24,32,0.08);
        }

        .mobile-native-nav-item {
            color: #7a8796;
        }

        .mobile-native-menu-overlay {
            background: rgba(15,23,42,0.22);
        }

        .mobile-native-menu-sheet,
        .mobile-dashboard-viewall-drawer {
            background: #ffffff;
            border-color: rgba(110,123,139,0.14);
            color: #101820;
            box-shadow: 0 -24px 54px rgba(15,23,42,0.16);
        }

        .mobile-dashboard-viewall-head {
            background: linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,251,253,0.94));
            border-bottom-color: rgba(110,123,139,0.12);
        }

        .mobile-native-sheet-head,
        .mobile-native-sheet-divider {
            border-color: rgba(110,123,139,0.12);
            background-color: transparent;
        }

        .mobile-native-sheet-item {
            color: #101820;
        }

        .mobile-native-sheet-item.active-menu {
            background: rgba(4,127,143,0.08);
            color: var(--native-teal);
        }

        /* Visual polish pass: denser cards, clearer hierarchy, less empty air. */
        .mobile-dashboard-screen {
            padding-inline: 20px !important;
            padding-bottom: 7.4rem !important;
        }

        .mobile-dashboard-native-header {
            margin-bottom: 1rem;
        }

        .mobile-dashboard-greeting {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.01em;
        }

        .mobile-dashboard-title-row h1 {
            font-size: var(--type-page);
            letter-spacing: -0.055em;
        }

        .mobile-dashboard-search {
            width: min(100%, 15.2rem);
            height: 48px;
            margin-bottom: 1.05rem;
            border-color: rgba(110,123,139,0.11);
            border-radius: 16px;
            background: rgba(255,255,255,0.96);
            box-shadow: 0 16px 34px rgba(15,23,42,0.06);
        }

        .mobile-stat-grid {
            margin-bottom: 1.2rem !important;
        }

        .mobile-dashboard-screen .mobile-stat-tile {
            min-height: 132px !important;
            padding: 0.92rem 1rem !important;
            border-color: rgba(110,123,139,0.1);
            box-shadow: 0 16px 34px rgba(15,23,42,0.055);
            background:
                radial-gradient(circle at 85% 10%, rgba(0,155,114,0.08), transparent 38%),
                linear-gradient(180deg, rgba(255,255,255,0.98), rgba(250,252,255,0.96));
        }

        .mobile-dashboard-screen .mobile-stat-tile.primary {
            background:
                radial-gradient(circle at 85% 10%, rgba(217,119,6,0.1), transparent 38%),
                linear-gradient(180deg, rgba(255,255,255,0.98), rgba(255,252,247,0.96));
        }

        .mobile-dashboard-screen .mobile-stat-tile:nth-child(3) {
            background:
                radial-gradient(circle at 85% 10%, rgba(2,132,199,0.1), transparent 38%),
                linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,252,255,0.96));
        }

        .mobile-dashboard-screen .mobile-stat-tile:nth-child(4) {
            background:
                radial-gradient(circle at 85% 10%, rgba(4,127,143,0.1), transparent 38%),
                linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,253,253,0.96));
        }

        .mobile-dashboard-screen .mobile-stat-tile::after {
            width: 34px;
            height: 34px;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.54);
        }

        .mobile-dashboard-screen .mobile-stat-tile .mobile-stat-label::before {
            position: absolute;
            left: 1.62rem;
            top: 1.49rem;
            z-index: 1;
            font-family: 'Space Grotesk', sans-serif;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            line-height: 1;
            color: var(--native-green);
        }

        .mobile-dashboard-screen .mobile-stat-tile:nth-child(1) .mobile-stat-label::before { content: 'OK'; font-size: var(--type-caption); }
        .mobile-dashboard-screen .mobile-stat-tile:nth-child(2) .mobile-stat-label::before { content: '!'; color: var(--native-amber); }
        .mobile-dashboard-screen .mobile-stat-tile:nth-child(3) .mobile-stat-label::before { content: 'WS'; font-size: var(--type-caption); color: var(--native-blue); }
        .mobile-dashboard-screen .mobile-stat-tile:nth-child(4) .mobile-stat-label::before { content: 'Q'; font-size: var(--type-caption); color: var(--native-teal); }

        .mobile-dashboard-screen .mobile-stat-label {
            margin-top: 3.05rem !important;
            font-size: var(--type-caption) !important;
            font-weight: var(--type-weight-medium) !important;
            letter-spacing: .06em !important;
        }

        .mobile-dashboard-screen .mobile-stat-value {
            margin-top: 0.16rem !important;
            font-size: 31px !important;
            letter-spacing: -0.075em !important;
        }

        .mobile-dashboard-screen .mobile-stat-note {
            margin-top: 0.4rem !important;
            font-size: var(--type-caption) !important;
            font-weight: var(--type-weight-medium);
        }

        .mobile-dashboard-quick-actions {
            margin-bottom: 1.65rem;
            padding-inline: 0.25rem;
        }

        .mobile-dashboard-quick-icon {
            width: 54px;
            height: 54px;
            border-radius: 17px;
        }

        .mobile-dashboard-quick-action {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-dashboard-section-bar {
            align-items: center;
            margin-bottom: 0.9rem;
        }

        .mobile-dashboard-section-title {
            font-size: var(--type-card);
            letter-spacing: -0.055em;
        }

        .mobile-dashboard-section-count {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-dashboard-section-action {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        .mobile-dashboard-list,
        .mobile-dashboard-skeleton-list {
            gap: 10px;
        }

        .mobile-dashboard-card,
        .mobile-dashboard-skeleton-card {
            border-radius: 17px;
            border-color: rgba(110,123,139,0.12);
            background: rgba(255,255,255,0.96);
            padding: 1rem 0.95rem;
            box-shadow: 0 12px 28px rgba(15,23,42,0.045);
        }

        .mobile-dashboard-card::after {
            content: '';
            position: absolute;
            inset: 0 auto 0 0;
            width: 3px;
            border-radius: 999px 0 0 999px;
            background: var(--native-red);
            opacity: 0.85;
        }

        .mobile-dashboard-card.run::after { background: var(--native-green); }
        .mobile-dashboard-card.info::after,
        .mobile-dashboard-card.due::after { background: var(--native-blue); }
        .mobile-dashboard-card-state.info { background: var(--native-blue-dim); color: var(--native-blue); }
        .mobile-dashboard-card.sync::after { background: var(--native-amber); }

        .mobile-dashboard-card-kicker {
            font-size: var(--type-caption);
            color: #98a5b5 !important;
        }

        .mobile-dashboard-card-title {
            margin-top: 0.38rem;
            font-size: var(--type-body) !important;
            letter-spacing: -0.025em;
        }

        .mobile-dashboard-card-context {
            margin-top: 0.26rem;
            font-size: var(--type-caption);
        }

        .mobile-dashboard-card-detail {
            margin-top: 0.42rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-dashboard-card-state {
            padding: 0.46rem 0.76rem;
            font-size: var(--type-caption);
            letter-spacing: 0.07em;
        }

        .mobile-dashboard-card-side {
            min-width: 5.3rem;
        }

        .mobile-dashboard-card-time {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-native-bottom-nav {
            height: 86px;
            padding-top: 9px;
            background: linear-gradient(to top, rgba(248,251,253,0.98) 76%, rgba(248,251,253,0.58) 92%, rgba(248,251,253,0));
        }

        .mobile-native-center-btn {
            width: 54px;
            height: 54px;
            margin-top: -20px;
            border-radius: 18px;
            background: linear-gradient(135deg, #0f9f9a, #047f8f);
            box-shadow: 0 12px 30px rgba(4,127,143,0.28);
        }

        /* Final dashboard pass: closer to desktop, sharper mobile density. */
        .mobile-dashboard-screen {
            background:
                radial-gradient(circle at 88% 0%, rgba(14,165,233,0.14), transparent 28%),
                linear-gradient(180deg, #f8fbfd 0%, #eef4f8 42%, #f5f8fb 100%) !important;
        }

        .mobile-dashboard-native-header {
            align-items: flex-end;
        }

        .mobile-dashboard-greeting {
            color: #6c7b8e;
        }

        .mobile-dashboard-title-row h1 {
            font-size: var(--type-page);
            color: #111827 !important;
        }

        .mobile-dashboard-live-badge {
            background: rgba(0,155,114,0.12);
            color: #009b72;
            box-shadow: inset 0 0 0 1px rgba(0,155,114,0.08);
        }

        .mobile-dashboard-header-btn {
            border: 0;
            background: rgba(255,255,255,0.96);
            color: #526174;
            box-shadow: 0 12px 28px rgba(15,23,42,0.08);
        }

        .mobile-dashboard-search {
            width: 100%;
            max-width: none;
            height: 44px;
            margin-bottom: 1rem;
            border-radius: 14px;
            box-shadow: 0 12px 26px rgba(15,23,42,0.045);
        }

        .mobile-dashboard-screen .mobile-stat-grid {
            gap: 12px !important;
            margin-bottom: 1.35rem !important;
        }

        .mobile-dashboard-screen .mobile-stat-tile {
            min-height: 154px !important;
            border-radius: 22px !important;
            padding: 1rem 1rem 0.95rem !important;
            border-width: 1.5px;
            background: rgba(255,255,255,0.98);
            box-shadow: 0 18px 38px rgba(15,23,42,0.07);
        }

        .mobile-dashboard-screen .mobile-stat-tile::after,
        .mobile-dashboard-screen .mobile-stat-tile .mobile-stat-label::before {
            display: none;
        }

        .mobile-dashboard-screen .mobile-stat-tile.stat-ok {
            border-color: rgba(0,155,114,0.18);
        }

        .mobile-dashboard-screen .mobile-stat-tile.stat-alert {
            border-color: rgba(225,29,72,0.24);
        }

        .mobile-dashboard-screen .mobile-stat-tile.stat-fleet {
            border-color: rgba(14,165,233,0.18);
        }

        .mobile-dashboard-screen .mobile-stat-tile.stat-pipeline {
            border-color: rgba(245,158,11,0.28);
        }

        .mobile-stat-icon {
            display: inline-flex;
            width: 38px;
            height: 38px;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            color: #009b72;
            background: rgba(0,155,114,0.1);
            box-shadow: 0 8px 18px rgba(15,23,42,0.06);
        }

        .stat-alert .mobile-stat-icon {
            color: #e11d48;
            background: rgba(225,29,72,0.09);
        }

        .stat-fleet .mobile-stat-icon {
            color: #0284c7;
            background: rgba(2,132,199,0.1);
        }

        .stat-pipeline .mobile-stat-icon {
            color: #d97706;
            background: rgba(217,119,6,0.1);
        }

        .mobile-stat-pill {
            position: absolute;
            top: 1rem;
            right: 0.92rem;
            border-radius: 999px;
            background: rgba(0,155,114,0.08);
            padding: 0.26rem 0.58rem;
            color: #009b72;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .stat-alert .mobile-stat-pill {
            background: rgba(225,29,72,0.08);
            color: #e11d48;
        }

        .stat-fleet .mobile-stat-pill {
            background: rgba(2,132,199,0.08);
            color: #0284c7;
        }

        .stat-pipeline .mobile-stat-pill {
            background: rgba(217,119,6,0.08);
            color: #d97706;
        }

        .mobile-dashboard-screen .mobile-stat-label {
            margin-top: 1.7rem !important;
            color: #8ba0b8 !important;
            font-size: var(--type-caption) !important;
            letter-spacing: .06em !important;
        }

        .mobile-dashboard-screen .mobile-stat-value {
            margin-top: 0.28rem !important;
            font-size: 34px !important;
            letter-spacing: -0.08em !important;
        }

        .mobile-dashboard-screen .mobile-stat-note {
            color: #607286 !important;
            font-size: var(--type-caption) !important;
        }

        .mobile-dashboard-quick-actions {
            margin-bottom: 1.75rem;
        }

        .mobile-dashboard-quick-icon {
            width: 50px;
            height: 50px;
            border-radius: 17px;
            background: rgba(255,255,255,0.78);
            box-shadow: 0 14px 28px rgba(15,23,42,0.055);
            backdrop-filter: blur(10px);
        }

        .mobile-dashboard-section-bar {
            padding: 0 0.05rem;
        }

        .mobile-dashboard-section-title {
            font-size: var(--type-card);
        }

        .mobile-dashboard-section-tools {
            gap: 1rem;
        }

        .mobile-dashboard-list,
        .mobile-dashboard-skeleton-list {
            gap: 11px;
        }

        .mobile-dashboard-card {
            grid-template-columns: minmax(0, 1fr);
            gap: 0.55rem;
            border-radius: 18px;
            border-color: rgba(203,213,225,0.72);
            background:
                linear-gradient(180deg, rgba(255,255,255,0.99), rgba(250,252,255,0.96));
            padding: 1rem 1rem 0.95rem;
            box-shadow: 0 14px 30px rgba(15,23,42,0.06);
        }

        .mobile-dashboard-card-main {
            padding-left: 0.1rem;
        }

        .mobile-dashboard-card-side {
            min-width: 0;
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            padding-left: 0.1rem;
        }

        .mobile-dashboard-card-kicker {
            font-size: var(--type-caption);
            letter-spacing: .06em;
        }

        .mobile-dashboard-card-title {
            font-size: var(--type-body) !important;
            line-height: 1.25;
        }

        .mobile-dashboard-card-context {
            font-size: var(--type-caption);
        }

        .mobile-dashboard-card-detail {
            max-width: 18rem;
            font-size: var(--type-small);
            line-height: 1.32;
        }

        .mobile-dashboard-card-time {
            order: 2;
            text-align: left;
        }

        .mobile-dashboard-card-state {
            order: 1;
            padding: 0.46rem 0.82rem;
            font-size: var(--type-caption);
        }

        .mobile-native-bottom-nav {
            height: 82px;
            background: linear-gradient(to top, rgba(255,255,255,0.98) 78%, rgba(255,255,255,0.72) 91%, rgba(255,255,255,0));
            backdrop-filter: blur(14px);
        }

        .mobile-native-nav-item {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-native-center-btn {
            width: 52px;
            height: 52px;
            margin-top: -19px;
        }

        /* Desktop-aligned palette: white/slate with subtle blue, no green dominance. */
        :root {
            --native-green: #0284c7;
            --native-green-dim: rgba(2,132,199,0.09);
            --native-teal: #0284c7;
            --native-teal-dim: rgba(2,132,199,0.09);
        }

        .mobile-dashboard-screen {
            background:
                radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
                linear-gradient(180deg, #f9fbfd 0%, #f1f5f9 44%, #f8fafc 100%) !important;
        }

        .mobile-dashboard-live-badge {
            background: rgba(14,165,233,0.09);
            color: #0369a1;
            box-shadow: inset 0 0 0 1px rgba(14,165,233,0.1);
        }

        .mobile-dashboard-live-badge::before {
            background: #38bdf8;
        }

        .mobile-dashboard-screen .mobile-stat-tile.stat-ok {
            border-color: rgba(148,163,184,0.22);
        }

        .mobile-dashboard-screen .mobile-stat-tile.stat-ok::before {
            background: linear-gradient(90deg, #64748b, transparent);
        }

        .mobile-stat-icon {
            color: #0284c7;
            background: rgba(14,165,233,0.09);
        }

        .stat-ok .mobile-stat-icon {
            color: #0f766e;
            background: rgba(15,118,110,0.08);
        }

        .mobile-stat-pill {
            background: rgba(14,165,233,0.08);
            color: #0369a1;
        }

        .stat-ok .mobile-stat-pill {
            background: rgba(100,116,139,0.08);
            color: #475569;
        }

        .mobile-dashboard-quick-action:nth-child(1) .mobile-dashboard-quick-icon,
        .mobile-dashboard-quick-action:nth-child(4) .mobile-dashboard-quick-icon {
            color: #0284c7;
            background: rgba(255,255,255,0.82);
        }

        .mobile-native-nav-item.active,
        .mobile-dashboard-section-action {
            color: #0369a1;
        }

        .mobile-native-center-btn {
            background: linear-gradient(135deg, #38bdf8, #0284c7);
            box-shadow: 0 12px 30px rgba(2,132,199,0.24);
        }

        .mobile-native-sheet-item.active-menu {
            background: rgba(14,165,233,0.08);
            color: #0369a1;
        }

        .mobile-native-sheet-item.active-menu svg {
            color: #0369a1;
        }

        /* Compact row cards: light version of the dense native card reference. */
        .mobile-dashboard-card {
            grid-template-columns: 42px minmax(0, 1fr) auto;
            align-items: center;
            gap: 0.75rem;
            min-height: 72px;
            border-radius: 14px;
            padding: 0.72rem 0.82rem;
        }

        .mobile-dashboard-card::after {
            display: none;
        }

        .mobile-dashboard-card-icon {
            display: inline-flex;
            width: 40px;
            height: 40px;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: rgba(100,116,139,0.08);
            color: #64748b;
        }

        .mobile-dashboard-card-icon.alert {
            background: rgba(225,29,72,0.09);
            color: #e11d48;
        }

        .mobile-dashboard-card-icon.run {
            background: rgba(14,165,233,0.09);
            color: #0284c7;
        }

        .mobile-dashboard-card-icon.due {
            background: rgba(217,119,6,0.09);
            color: #d97706;
        }

        .mobile-dashboard-card-icon.sync {
            background: rgba(100,116,139,0.09);
            color: #64748b;
        }

        .mobile-dashboard-card-main {
            min-width: 0;
            padding-left: 0;
        }

        .mobile-dashboard-card-kicker,
        .mobile-dashboard-card-detail {
            display: none;
        }

        .mobile-dashboard-card-title {
            margin-top: 0;
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-body) !important;
            line-height: 1.18;
        }

        .mobile-dashboard-card-context {
            display: block;
            margin-top: 0.22rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            line-height: 1.2;
        }

        .mobile-dashboard-card-side {
            min-width: 4.7rem;
            flex-direction: column-reverse;
            align-items: flex-end;
            justify-content: center;
            gap: 0.35rem;
            padding-left: 0;
        }

        .mobile-dashboard-card-time {
            max-width: 4.8rem;
            overflow: hidden;
            text-align: right;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
        }

        .mobile-dashboard-card-state {
            padding: 0.36rem 0.64rem;
            border-radius: 8px;
            font-size: var(--type-caption);
            letter-spacing: 0.08em;
        }

        .mobile-dashboard-card-state.alert {
            background: rgba(225,29,72,0.09);
            color: #e11d48;
        }

        .mobile-dashboard-list,
        .mobile-dashboard-skeleton-list {
            gap: 9px;
        }

        .mobile-dashboard-card {
            grid-template-columns: minmax(0, 1fr) auto;
            min-height: 78px;
            align-items: start;
            gap: 0.8rem;
            padding: 0.86rem 0.92rem;
            width: 100%;
            text-align: left;
        }

        .mobile-dashboard-card-detail {
            display: block;
            margin-top: 0.55rem;
            padding-top: 0.5rem;
            border-top: 1px solid rgba(203,213,225,0.74);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            line-height: 1.25;
        }

        .mobile-dashboard-card-side {
            min-width: 4.35rem;
            gap: 0.42rem;
        }

        .mobile-dashboard-card-time {
            max-width: 4.7rem;
            font-size: var(--type-caption);
        }

        .mobile-dashboard-card-state {
            padding: 0.38rem 0.62rem;
        }

        .mobile-dashboard-viewall-backdrop {
            background: rgba(15,23,42,0.34);
            backdrop-filter: blur(2px);
        }

        .mobile-dashboard-viewall-drawer {
            width: min(calc(100% - 1.25rem), 428px);
            max-height: min(78vh, calc(100vh - var(--mobile-dashboard-overlay-top, 4.4rem) - 5.6rem));
            bottom: calc(5.15rem + env(safe-area-inset-bottom));
            border-radius: 1.45rem 1.45rem 1.2rem 1.2rem;
            border-color: rgba(203,213,225,0.78);
            background:
                linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,250,252,0.98));
            box-shadow: 0 -24px 54px rgba(15,23,42,0.18);
        }

        .mobile-dashboard-viewall-head {
            align-items: flex-start;
            gap: 0.72rem;
            padding: 0.88rem 0.92rem 0.78rem;
            border-bottom-color: rgba(203,213,225,0.58);
            background:
                linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,250,252,0.94));
        }

        .mobile-dashboard-viewall-head > .mobile-dashboard-section-action.icon-only {
            height: 2rem;
            width: 2rem;
            color: #0369a1;
        }

        .mobile-dashboard-viewall-nav {
            height: 2rem;
            margin-bottom: 0.5rem;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 999px;
            background: rgba(255,255,255,0.76);
            padding: 0 0.78rem;
            color: #64748b;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-dashboard-viewall-kicker {
            font-size: var(--type-caption);
            letter-spacing: .06em;
            color: #8ba0b8;
        }

        .mobile-dashboard-viewall-title {
            margin-top: 0.32rem;
            font-size: var(--type-section);
            letter-spacing: -0.045em;
            color: #111827;
        }

        .mobile-dashboard-viewall-copy {
            margin-top: 0.36rem;
            max-width: 18.5rem;
            font-size: var(--type-caption);
            line-height: 1.45;
            color: #64748b;
        }

        .mobile-dashboard-viewall-head .mobile-dashboard-section-count {
            margin-top: 0.2rem;
            color: #475569;
            font-size: var(--type-caption);
        }

        .mobile-dashboard-viewall-body {
            gap: 0.58rem;
            padding: 0.78rem 0.82rem 1.05rem;
            background:
                linear-gradient(180deg, rgba(241,245,249,0.52), rgba(248,250,252,0.92));
        }

        .mobile-dashboard-viewall-body .mobile-dashboard-list {
            gap: 0.58rem;
        }

        .mobile-dashboard-viewall-body .mobile-dashboard-card {
            min-height: 76px;
            border-radius: 15px;
            padding: 0.78rem 0.82rem;
            box-shadow: 0 10px 22px rgba(15,23,42,0.045);
        }

        .mobile-dashboard-viewall-body .mobile-dashboard-card-title {
            font-size: var(--type-body) !important;
        }

        .mobile-dashboard-viewall-body .mobile-dashboard-card-detail {
            margin-top: 0.46rem;
            padding-top: 0.42rem;
            font-size: var(--type-caption);
        }

        .mobile-dashboard-viewall-body .mobile-dashboard-card-side {
            min-width: 4.25rem;
        }

        .mobile-dashboard-viewall-body .mobile-dashboard-card-time {
            max-width: 4.55rem;
            font-size: var(--type-caption);
        }

        .mobile-dashboard-viewall-body .mobile-dashboard-card-state {
            padding: 0.34rem 0.58rem;
            font-size: var(--type-caption);
        }

        /* Native sheet header: one control row, content-first list. */
        .mobile-dashboard-viewall-drawer {
            max-height: min(80vh, calc(100vh - var(--mobile-dashboard-overlay-top, 4.4rem) - 5.35rem));
            bottom: calc(5.45rem + env(safe-area-inset-bottom));
            border-radius: 1.35rem 1.35rem 1.05rem 1.05rem;
        }

        .mobile-dashboard-viewall-head {
            position: relative;
            display: grid;
            grid-template-columns: 2rem minmax(0, 1fr) auto;
            align-items: center;
            gap: 0.68rem;
            min-height: 3.55rem;
            padding: 0.72rem 0.82rem;
        }

        .mobile-dashboard-viewall-head > .mobile-dashboard-section-action.icon-only {
            height: 2rem;
            width: 2rem;
            border-radius: 999px;
        }

        .mobile-dashboard-viewall-nav,
        .mobile-dashboard-viewall-kicker,
        .mobile-dashboard-viewall-copy {
            display: none !important;
        }

        .mobile-dashboard-viewall-title {
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-section);
            line-height: 1.1;
        }

        .mobile-dashboard-viewall-head-copy {
            min-width: 0;
        }

        .mobile-dashboard-viewall-head .mobile-dashboard-section-count {
            margin: 0;
            min-width: 2.3rem;
            border-radius: 999px;
            background: rgba(241,245,249,0.95);
            padding: 0.42rem 0.68rem;
            text-align: center;
        }

        .mobile-dashboard-viewall-body {
            padding-top: 0.64rem;
        }

        .mobile-dashboard-modal-trigger {
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
        }

        .mobile-dashboard-modal-trigger:active {
            transform: scale(0.992);
        }

        .mobile-dashboard-detail-body {
            display: grid;
            gap: 0.72rem;
            overflow-y: auto;
            padding: 0.72rem 0.82rem 1rem;
            background: linear-gradient(180deg, rgba(241,245,249,0.52), rgba(248,250,252,0.94));
            -webkit-overflow-scrolling: touch;
        }

        .mobile-dashboard-detail-hero,
        .mobile-dashboard-detail-panel {
            border: 1px solid rgba(203,213,225,0.74);
            border-radius: 1rem;
            background: rgba(255,255,255,0.98);
            padding: 0.9rem;
            box-shadow: 0 10px 22px rgba(15,23,42,0.045);
        }

        .mobile-dashboard-detail-hero {
            border-left: 0;
        }

        .mobile-dashboard-detail-name {
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            line-height: 1.2;
            letter-spacing: -0.045em;
            color: #111827;
        }

        .mobile-dashboard-detail-scope,
        .mobile-dashboard-detail-muted {
            margin-top: 0.34rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.35;
            color: #64748b;
        }

        .mobile-dashboard-detail-alert {
            margin-top: 0.7rem;
            border-top: 1px solid rgba(203,213,225,0.72);
            padding-top: 0.62rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.35;
            color: #e11d48;
        }

        .mobile-dashboard-detail-kicker {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-dashboard-detail-sync {
            display: flex;
            align-items: center;
            gap: 0.38rem;
            margin-top: 0.48rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-dashboard-detail-sync::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: #10b981;
        }

        .mobile-dashboard-detail-section-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.8rem;
        }

        .mobile-dashboard-detail-health-title {
            margin-top: 0.48rem;
            font-size: var(--type-body);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-dashboard-detail-health-date {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-dashboard-detail-scope-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.6rem;
            margin-top: 0.85rem;
        }

        .mobile-dashboard-detail-evidence {
            border-top: 1px solid rgba(203,213,225,0.78);
            border-bottom: 1px solid rgba(203,213,225,0.78);
            margin-top: 0.72rem;
        }

        .mobile-dashboard-detail-evidence-row {
            display: flex;
            gap: 0.55rem;
            align-items: center;
            justify-content: space-between;
        }

        .mobile-dashboard-detail-evidence-head {
            display: none;
        }

        .mobile-dashboard-detail-evidence-row {
            padding: 0.66rem 0;
            border-bottom: 1px solid rgba(226,232,240,0.86);
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #111827;
        }

        .mobile-dashboard-detail-evidence-row:last-child {
            border-bottom: 0;
        }

        .mobile-dashboard-detail-center {
            text-align: center;
        }

        .mobile-dashboard-detail-check {
            min-width: 0;
            flex: 1 1 auto;
        }

        .mobile-dashboard-detail-check-name {
            display: block;
            font-size: var(--type-caption);
            line-height: 1.28;
            color: #111827;
        }

        .mobile-dashboard-detail-check-value {
            display: block;
            margin-top: 0.22rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #94a3b8;
        }

        .mobile-dashboard-detail-related {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.9rem;
        }

        .mobile-dashboard-detail-related strong {
            display: block;
            font-size: var(--type-small);
            line-height: 1.25;
            color: #111827;
        }

        .mobile-dashboard-detail-outline {
            flex: 0 0 auto;
            border: 1px solid rgba(148,163,184,0.62);
            border-radius: 0.82rem;
            background: #fff;
            padding: 0.68rem 0.82rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-dashboard-detail-footer {
            position: sticky;
            bottom: 0.58rem;
            z-index: 3;
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            gap: 0.5rem;
            margin: 0.3rem 0 0;
            border: 1px solid rgba(203,213,225,0.72);
            border-radius: 1.15rem;
            background: rgba(255,255,255,0.9);
            padding: 0.42rem;
            box-shadow: 0 16px 34px rgba(15,23,42,0.16);
            backdrop-filter: blur(18px);
        }

        .mobile-dashboard-detail-footer a,
        .mobile-dashboard-detail-footer button {
            display: inline-flex;
            min-height: 2.75rem;
            align-items: center;
            justify-content: center;
            gap: 0.42rem;
            border-radius: 0.9rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
            transition: transform 150ms ease, background 150ms ease;
        }

        .mobile-dashboard-detail-footer a:active,
        .mobile-dashboard-detail-footer button:active {
            transform: scale(0.97);
        }

        .mobile-dashboard-detail-footer .primary-action {
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            color: #fff;
            box-shadow: 0 10px 22px rgba(14,165,233,0.24);
        }

        .mobile-dashboard-detail-footer .secondary-action {
            background: rgba(241,245,249,0.86);
            color: #475569;
        }

        .mobile-dashboard-detail-footer svg {
            width: 15px;
            height: 15px;
        }

        .mobile-dashboard-report-intro {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            gap: 0.8rem;
            align-items: center;
        }

        .mobile-dashboard-report-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 0.42rem 0.7rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-dashboard-report-badge.success {
            background: rgba(16,185,129,0.1);
            color: #047857;
        }

        .mobile-dashboard-report-badge.danger {
            background: rgba(225,29,72,0.1);
            color: #e11d48;
        }

        .mobile-dashboard-report-response {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            border-top: 1px solid rgba(203,213,225,0.72);
            padding: 0.7rem 0;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-dashboard-report-answer {
            flex: 0 0 auto;
            border-radius: 999px;
            background: rgba(16,185,129,0.1);
            padding: 0.3rem 0.6rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #047857;
        }

        .mobile-dashboard-report-answer.fail {
            background: rgba(225,29,72,0.1);
            color: #e11d48;
        }

        .mobile-dashboard-detail-list {
            display: grid;
            gap: 0.55rem;
        }

        .mobile-dashboard-detail-list-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            border: 1px solid rgba(203,213,225,0.68);
            border-radius: 0.9rem;
            background: rgba(248,250,252,0.82);
            padding: 0.72rem;
            text-align: left;
        }

        .mobile-dashboard-detail-list-item strong {
            display: block;
            font-size: var(--type-small);
            line-height: 1.25;
            color: #111827;
        }

        .mobile-dashboard-detail-list-item span {
            display: block;
            margin-top: 0.2rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-dashboard-kv-list {
            display: grid;
            gap: 0;
            margin-top: 0.62rem;
            overflow: hidden;
            border: 1px solid rgba(203,213,225,0.58);
            border-radius: 0.92rem;
            background: rgba(248,250,252,0.82);
        }

        .mobile-dashboard-kv-row {
            display: grid;
            grid-template-columns: minmax(0, 0.82fr) minmax(0, 1.18fr);
            gap: 0.7rem;
            align-items: center;
            min-height: 2.35rem;
            border-top: 1px solid rgba(226,232,240,0.9);
            padding: 0.58rem 0.72rem;
        }

        .mobile-dashboard-kv-row:first-child {
            border-top: 0;
        }

        .mobile-dashboard-kv-label {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-dashboard-kv-value {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            text-align: right;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #111827;
        }

        .mobile-dashboard-mini-metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.45rem;
            margin-top: 0.72rem;
        }

        .mobile-dashboard-mini-metric {
            border-radius: 0.82rem;
            background: rgba(248,250,252,0.9);
            padding: 0.62rem 0.42rem;
            text-align: center;
        }

        .mobile-dashboard-mini-metric strong {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            color: #111827;
        }

        .mobile-dashboard-mini-metric span {
            display: block;
            margin-top: 0.2rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-display-config-hero {
            position: relative;
            overflow: hidden;
            border: 0;
            border-radius: 1.18rem;
            background:
                radial-gradient(circle at 10% 10%, rgba(255,255,255,0.26) 0 1.5px, transparent 1.8px) 0 0 / 18px 18px,
                linear-gradient(135deg, #0ea5e9, #2563eb);
            padding: 1rem;
            color: #fff;
            box-shadow: 0 18px 34px rgba(37,99,235,0.22);
        }

        .mobile-display-config-hero .mobile-dashboard-detail-kicker,
        .mobile-display-config-hero .mobile-dashboard-detail-name,
        .mobile-display-config-hero .mobile-dashboard-detail-sync {
            color: #fff !important;
        }

        .mobile-display-config-hero .mobile-dashboard-detail-sync::before {
            background: #86efac;
        }

        .mobile-display-config-mark {
            display: inline-flex;
            width: 2.65rem;
            height: 2.65rem;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(255,255,255,0.28);
            border-radius: 1rem;
            background: rgba(255,255,255,0.14);
            margin-bottom: 0.72rem;
        }

        .mobile-display-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.45rem;
            border-radius: 1rem;
            background: rgba(226,232,240,0.7);
            padding: 0.28rem;
        }

        .mobile-display-tab {
            display: inline-flex;
            min-height: 2.35rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.76rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-display-tab.active {
            background: #fff;
            color: #0284c7;
            box-shadow: 0 8px 18px rgba(15,23,42,0.08);
        }

        .mobile-display-hierarchy {
            display: grid;
            gap: 0.55rem;
            margin-top: 0.72rem;
        }

        .mobile-display-hierarchy-row {
            border: 1px solid rgba(203,213,225,0.62);
            border-radius: 0.8rem;
            background: rgba(248,250,252,0.86);
            padding: 0.62rem 0.72rem;
        }

        .mobile-display-hierarchy-row.active {
            border-color: rgba(16,185,129,0.5);
            background: rgba(236,253,245,0.8);
            color: #047857;
        }

        .mobile-display-action-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.48rem;
            margin-top: 0.72rem;
        }

        .mobile-display-soft-action {
            display: inline-flex;
            min-height: 2.25rem;
            align-items: center;
            justify-content: center;
            gap: 0.38rem;
            border: 1px solid rgba(14,165,233,0.18);
            border-radius: 0.8rem;
            background: rgba(240,249,255,0.86);
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #0369a1;
        }

        .mobile-display-health-card {
            border: 1px solid rgba(203,213,225,0.68);
            border-radius: 1rem;
            background: rgba(248,250,252,0.9);
            padding: 0.82rem;
        }

        .mobile-display-health-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.72rem;
        }

        .mobile-display-health-title {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-display-health-title::before {
            content: '';
            width: 0.55rem;
            height: 0.55rem;
            border-radius: 999px;
            background: #f43f5e;
        }

        .mobile-display-trend {
            margin-top: 0.74rem;
            border: 1px solid rgba(203,213,225,0.56);
            border-radius: 1rem;
            background: #f8fafc;
            padding: 0.72rem;
        }

        .mobile-display-trend-bars {
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: 1fr;
            align-items: end;
            gap: 0.35rem;
            height: 7.8rem;
            margin-top: 0.7rem;
        }

        .mobile-display-trend-bar {
            display: flex;
            min-width: 2.6rem;
            height: 100%;
            flex-direction: column;
            justify-content: flex-end;
            overflow: hidden;
            border-radius: 0.32rem;
            background: #e2e8f0;
        }

        .mobile-display-trend-pass { background: #10b981; }
        .mobile-display-trend-fail { background: #f43f5e; }
        .mobile-display-trend-other { background: #f59e0b; }

        .mobile-display-trend-labels {
            display: grid;
            grid-auto-flow: column;
            grid-auto-columns: 1fr;
            gap: 0.35rem;
            margin-top: 0.48rem;
            text-align: center;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #94a3b8;
        }

        .mobile-display-native-shell {
            display: grid;
            gap: 0.8rem;
        }

        .mobile-display-native-head {
            border: 1px solid rgba(203,213,225,0.72);
            border-radius: 1.18rem;
            background:
                radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 34%),
                linear-gradient(180deg, #ffffff, #f8fafc);
            padding: 0.95rem;
        }

        .mobile-display-native-title-row {
            display: grid;
            grid-template-columns: 2.85rem minmax(0, 1fr);
            gap: 0.75rem;
            align-items: center;
        }

        .mobile-display-native-icon {
            display: inline-flex;
            width: 2.85rem;
            height: 2.85rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.95rem;
            background: rgba(14,165,233,0.1);
            color: #0284c7;
        }

        .mobile-display-native-title {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.04em;
            color: #111827;
        }

        .mobile-display-native-subtitle {
            margin-top: 0.16rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-display-native-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 0.42rem;
            margin-top: 0.78rem;
        }

        .mobile-display-native-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.32rem;
            border-radius: 999px;
            padding: 0.34rem 0.62rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-display-native-badge.ok {
            background: rgba(16,185,129,0.1);
            color: #047857;
        }

        .mobile-display-native-badge.blue {
            background: rgba(14,165,233,0.1);
            color: #0369a1;
        }

        .mobile-display-native-badge.warn {
            background: rgba(245,158,11,0.12);
            color: #b45309;
        }

        .mobile-display-native-badge.danger {
            background: rgba(225,29,72,0.1);
            color: #e11d48;
        }

        .mobile-display-native-path {
            display: flex;
            flex-wrap: wrap;
            gap: 0.28rem;
            align-items: center;
            border: 1px solid rgba(203,213,225,0.68);
            border-radius: 0.92rem;
            background: rgba(248,250,252,0.88);
            padding: 0.58rem;
        }

        .mobile-display-native-node {
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            border: 1px solid rgba(203,213,225,0.72);
            border-radius: 0.48rem;
            background: #fff;
            padding: 0.27rem 0.52rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-display-native-node.current {
            border-color: rgba(14,165,233,0.24);
            background: rgba(14,165,233,0.08);
            color: #0369a1;
        }

        .mobile-display-native-tabs {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            border-bottom: 1px solid rgba(203,213,225,0.68);
            padding: 0 0.2rem;
        }

        .mobile-display-native-tab {
            position: relative;
            min-height: 2.55rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #94a3b8;
        }

        .mobile-display-native-tab.active {
            color: #111827;
        }

        .mobile-display-native-tab.active::after {
            content: '';
            position: absolute;
            left: 24%;
            right: 24%;
            bottom: -1px;
            height: 2px;
            border-radius: 999px;
            background: #0284c7;
        }

        .mobile-display-native-panel {
            display: none;
        }

        .mobile-display-native-panel.active {
            display: grid;
            gap: 0.8rem;
        }

        .mobile-display-spec-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1px;
            overflow: hidden;
            border: 1px solid rgba(203,213,225,0.68);
            border-radius: 0.92rem;
            background: rgba(203,213,225,0.68);
        }

        .mobile-display-spec-cell {
            min-width: 0;
            background: rgba(255,255,255,0.96);
            padding: 0.62rem 0.68rem;
        }

        .mobile-display-spec-cell.full {
            grid-column: 1 / -1;
        }

        .mobile-display-spec-key {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-display-spec-val {
            margin-top: 0.18rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-display-month-list {
            display: grid;
            gap: 0.38rem;
        }

        .mobile-display-month-row {
            display: grid;
            grid-template-columns: 3.2rem minmax(0, 1fr) 2rem;
            gap: 0.5rem;
            align-items: center;
            border: 1px solid rgba(203,213,225,0.62);
            border-radius: 0.72rem;
            background: rgba(255,255,255,0.92);
            padding: 0.48rem 0.58rem;
        }

        .mobile-display-month-label,
        .mobile-display-month-count {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-display-month-track {
            display: flex;
            height: 0.5rem;
            overflow: hidden;
            border-radius: 999px;
            background: #e2e8f0;
        }

        .mobile-display-month-pass { background: #10b981; }
        .mobile-display-month-fail { background: #f43f5e; }

        .mobile-display-runtime-hero {
            border: 1px solid rgba(14,165,233,0.16);
            border-radius: 1rem;
            background: linear-gradient(135deg, rgba(14,165,233,0.08), #ffffff);
            padding: 1rem;
            text-align: center;
        }

        .mobile-display-runtime-big {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: var(--type-page);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.06em;
            color: #0284c7;
        }

        .mobile-display-native-shell {
            --display-blue: #0284c7;
            --display-slate: #111827;
            --display-muted: #64748b;
            --display-line: rgba(203,213,225,0.74);
            gap: 0.7rem;
            padding-bottom: 0.2rem;
        }

        .mobile-display-native-head,
        .mobile-display-trend,
        .mobile-display-runtime-hero {
            box-shadow: 0 14px 34px rgba(15,23,42,0.08);
        }

        .mobile-display-native-head {
            padding: 0.82rem;
            border-radius: 1rem;
            background:
                radial-gradient(circle at 100% 0%, rgba(14,165,233,0.11), transparent 34%),
                linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,250,252,0.96));
        }

        .mobile-display-native-icon {
            width: 2.55rem;
            height: 2.55rem;
            border-radius: 0.78rem;
            background: rgba(2,132,199,0.09);
            color: var(--display-blue);
        }

        .mobile-display-native-title-row {
            grid-template-columns: 2.55rem minmax(0, 1fr);
            gap: 0.68rem;
        }

        .mobile-display-native-badges {
            margin-top: 0.66rem;
            gap: 0.36rem;
        }

        .mobile-display-native-badge {
            padding: 0.28rem 0.54rem;
            font-size: var(--type-caption);
            letter-spacing: 0.01em;
        }

        .mobile-display-native-path {
            border-radius: 0.82rem;
            padding: 0.48rem;
            background: rgba(255,255,255,0.72);
        }

        .mobile-display-native-node {
            max-width: 8.4rem;
            border-radius: 0.42rem;
            padding: 0.22rem 0.46rem;
            font-size: var(--type-caption);
        }

        .mobile-display-native-tabs {
            position: sticky;
            top: 0;
            z-index: 2;
            margin: 0 -0.15rem;
            border-radius: 0.9rem;
            border: 1px solid var(--display-line);
            background: rgba(255,255,255,0.88);
            padding: 0.18rem;
            backdrop-filter: blur(16px);
        }

        .mobile-display-native-tab {
            min-height: 2.12rem;
            border-radius: 0.72rem;
            font-size: var(--type-caption);
            color: #64748b;
        }

        .mobile-display-native-tab.active {
            background: #f1f5f9;
            color: var(--display-blue);
            box-shadow: inset 0 0 0 1px rgba(2,132,199,0.09);
        }

        .mobile-display-native-tab.active::after {
            display: none;
        }

        .mobile-display-native-panel.active {
            gap: 0.68rem;
            animation: mobileDisplayPanelIn 220ms ease both;
        }

        @keyframes mobileDisplayPanelIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .mobile-display-native-shell .section-label {
            display: flex;
            align-items: center;
            gap: 0.36rem;
            margin: 0.34rem 0 -0.18rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-display-native-shell .mobile-dashboard-mini-metrics {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.48rem;
            margin-top: 0;
        }

        .mobile-display-native-shell .mobile-dashboard-mini-metric {
            border: 1px solid var(--display-line);
            border-radius: 0.86rem;
            background:
                linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,250,252,0.92));
            padding: 0.66rem 0.68rem;
            text-align: left;
        }

        .mobile-display-native-shell .mobile-dashboard-mini-metric strong {
            font-size: var(--type-modal);
            letter-spacing: -0.05em;
            line-height: 1;
        }

        .mobile-display-native-shell .mobile-dashboard-mini-metric span {
            margin-top: 0.28rem;
            font-size: var(--type-caption);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-display-spec-grid {
            border-radius: 0.86rem;
        }

        .mobile-display-spec-cell {
            padding: 0.56rem 0.62rem;
        }

        .mobile-display-spec-val {
            font-size: var(--type-caption);
        }

        .mobile-display-trend {
            border-radius: 1rem;
            background:
                radial-gradient(circle at 90% 0%, rgba(2,132,199,0.07), transparent 36%),
                #fff;
        }

        .mobile-display-trend-bars {
            height: 8.6rem;
        }

        .mobile-display-runtime-hero {
            border-radius: 1rem;
            background:
                radial-gradient(circle at 88% 16%, rgba(2,132,199,0.14), transparent 40%),
                linear-gradient(135deg, #fff, #f1f5f9);
            padding: 0.9rem;
        }

        /* Detail display refinement: crisper mobile-native geometry, less bubbly chrome. */
        .mobile-display-native-shell {
            gap: 0.58rem;
            padding-bottom: 4.4rem;
        }

        .mobile-display-native-head,
        .mobile-display-trend,
        .mobile-display-runtime-hero {
            box-shadow: 0 8px 20px rgba(15,23,42,0.055);
        }

        .mobile-display-native-head {
            border-radius: 0.78rem;
            padding: 0.72rem;
        }

        .mobile-display-native-icon {
            width: 2.25rem;
            height: 2.25rem;
            border-radius: 0.58rem;
        }

        .mobile-display-native-title-row {
            grid-template-columns: 2.25rem minmax(0, 1fr);
            gap: 0.58rem;
        }

        .mobile-display-native-title {
            font-size: var(--type-section);
            letter-spacing: -0.035em;
        }

        .mobile-display-native-badge {
            border-radius: 0.48rem;
            padding: 0.24rem 0.48rem;
            font-size: var(--type-caption);
        }

        .mobile-display-native-path {
            border-radius: 0.68rem;
            padding: 0.38rem;
        }

        .mobile-display-native-node {
            border-radius: 0.36rem;
            padding: 0.2rem 0.42rem;
        }

        .mobile-display-native-tabs {
            border-radius: 0.72rem;
            padding: 0.14rem;
        }

        .mobile-display-native-tab {
            min-height: 1.95rem;
            border-radius: 0.52rem;
            font-size: var(--type-caption);
        }

        .mobile-display-native-shell .mobile-dashboard-mini-metrics {
            gap: 0.4rem;
        }

        .mobile-display-native-shell .mobile-dashboard-mini-metric {
            border-radius: 0.68rem;
            padding: 0.58rem 0.62rem;
            box-shadow: none;
        }

        .mobile-display-native-shell .mobile-dashboard-mini-metric strong {
            font-size: var(--type-card);
        }

        .mobile-display-spec-grid {
            display: block;
            overflow: hidden;
            border-radius: 0.7rem;
            background: #fff;
        }

        .mobile-display-spec-cell,
        .mobile-display-spec-cell.full {
            display: grid;
            grid-template-columns: minmax(0, 0.86fr) minmax(0, 1.14fr);
            gap: 0.68rem;
            align-items: center;
            min-height: 2.42rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding: 0.48rem 0.62rem;
        }

        .mobile-display-spec-cell:first-child {
            border-top: 0;
        }

        .mobile-display-spec-key {
            margin: 0;
            font-size: var(--type-caption);
            letter-spacing: .06em;
        }

        .mobile-display-spec-val {
            margin: 0;
            text-align: right;
            font-size: var(--type-caption);
        }

        .mobile-display-trend,
        .mobile-display-runtime-hero,
        .mobile-display-month-row {
            border-radius: 0.72rem;
        }

        .mobile-dashboard-detail-footer {
            bottom: 0.48rem;
            grid-template-columns: 0.82fr 1fr;
            gap: 0.34rem;
            margin: 0.1rem 0 0;
            border-radius: 0.86rem;
            padding: 0.26rem;
            box-shadow: 0 10px 24px rgba(15,23,42,0.12);
        }

        .mobile-dashboard-detail-footer a,
        .mobile-dashboard-detail-footer button {
            min-height: 2.34rem;
            border-radius: 0.64rem;
            font-size: var(--type-caption);
        }

        .mobile-dashboard-detail-footer .secondary-action {
            background: transparent;
        }

        .mobile-display-history-shell {
            display: grid;
            gap: 0.58rem;
            padding-bottom: 4.4rem;
        }

        .mobile-display-history-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.34rem;
        }

        .mobile-display-history-stat {
            min-width: 0;
            border: 1px solid rgba(203,213,225,0.74);
            border-radius: 0.62rem;
            background: linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,250,252,0.92));
            padding: 0.52rem 0.4rem;
        }

        .mobile-display-history-stat strong {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-body);
            font-weight: var(--type-weight-strong);
            line-height: 1;
            letter-spacing: -0.04em;
            color: #111827;
        }

        .mobile-display-history-stat span {
            display: block;
            margin-top: 0.32rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-display-history-panel {
            border: 1px solid rgba(203,213,225,0.74);
            border-radius: 0.74rem;
            background: rgba(255,255,255,0.96);
            padding: 0.72rem;
        }

        .mobile-display-history-panel .mobile-dashboard-detail-list {
            margin-top: 0.62rem;
        }

        .mobile-dashboard-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.55rem;
        }

        .mobile-dashboard-detail-stat {
            border-radius: 0.82rem;
            background: #f8fafc;
            padding: 0.68rem;
        }

        .mobile-dashboard-detail-label {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-dashboard-detail-value {
            margin-top: 0.28rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #1f2937;
        }

        .mobile-dashboard-detail-panel-title {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.025em;
            color: #111827;
        }

        .mobile-dashboard-detail-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
            border-top: 1px solid rgba(203,213,225,0.62);
            padding: 0.62rem 0 0;
            margin-top: 0.62rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-dashboard-detail-row strong {
            max-width: 68%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #111827;
        }

        .mobile-dashboard-detail-status {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            background: rgba(225,29,72,0.08);
            padding: 0.38rem 0.62rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #e11d48;
        }

        /* Unified native modal sheet: match hamburger menu and cover bottom navigation. */
        .mobile-dashboard-viewall-shell {
            z-index: 120;
        }

        .mobile-dashboard-viewall-backdrop {
            background: rgba(15,23,42,0.36);
            backdrop-filter: blur(3px);
        }

        .mobile-dashboard-viewall-drawer {
            bottom: 0 !important;
            width: 100%;
            max-width: 440px;
            max-height: min(86vh, calc(100vh - 0.85rem));
            transform: translate3d(-50%, 100%, 0);
            border-radius: 1.18rem 1.18rem 0 0;
            border-right: 1px solid rgba(203,213,225,0.78);
            border-bottom: 0;
            border-left: 1px solid rgba(203,213,225,0.78);
            box-shadow: 0 -18px 46px rgba(15,23,42,0.2);
        }

        .mobile-dashboard-viewall-drawer::before {
            content: '';
            flex: 0 0 auto;
            width: 2.35rem;
            height: 0.24rem;
            align-self: center;
            margin: 0.62rem 0 0.25rem;
            border-radius: 999px;
            background: #cbd5e1;
        }

        .mobile-dashboard-viewall-head {
            min-height: 3.1rem;
            padding-top: 0.58rem;
        }

        .mobile-dashboard-viewall-body,
        .mobile-dashboard-detail-body {
            padding-bottom: calc(5.4rem + env(safe-area-inset-bottom));
        }

        .mobile-display-native-shell,
        .mobile-display-history-shell {
            padding-bottom: calc(5.8rem + env(safe-area-inset-bottom));
        }

        .mobile-dashboard-detail-footer {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            z-index: 6;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0;
            margin: 0;
            border-width: 1px 0 0;
            border-color: rgba(203,213,225,0.82);
            border-radius: 0;
            background: rgba(255,255,255,0.96);
            padding: 0.48rem 0.58rem calc(0.48rem + env(safe-area-inset-bottom));
            box-shadow: none;
            backdrop-filter: blur(18px);
        }

        .mobile-dashboard-detail-footer a,
        .mobile-dashboard-detail-footer button {
            min-height: 2.55rem;
            border-radius: 0;
            font-size: var(--type-caption);
        }

        .mobile-dashboard-detail-footer .primary-action {
            border-radius: 0.68rem;
            background: #0284c7;
            box-shadow: none;
        }

        .mobile-dashboard-detail-footer .secondary-action {
            background: transparent;
            color: #475569;
        }

        .mobile-display-native-tabs {
            position: sticky;
            top: 0;
            z-index: 5;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            margin: -0.64rem -0.82rem 0.68rem;
            border-width: 0 0 1px;
            border-color: rgba(203,213,225,0.82);
            border-radius: 0;
            background: rgba(255,255,255,0.96);
            padding: 0;
            box-shadow: none;
            backdrop-filter: blur(16px);
        }

        .mobile-display-native-tab {
            min-height: 2.58rem;
            border-radius: 0;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-display-native-tab.active {
            background: transparent;
            color: #0284c7;
            box-shadow: none;
        }

        .mobile-display-native-tab.active::after {
            display: block;
            left: 28%;
            right: 28%;
            bottom: 0;
            height: 2px;
            background: #0284c7;
        }

        #mobile-dashboard-display-detail-body {
            padding-top: 0;
        }

        #mobile-dashboard-display-detail-body .mobile-display-native-tabs {
            margin-top: 0;
        }
    </style>
@endpush

@section('content')
    <div class="mobile-dashboard-screen">
        <header class="mobile-dashboard-native-header">
            <div class="min-w-0">
                <p class="mobile-dashboard-greeting">Good morning, {{ $mobileUser->name ?? 'Operator' }}</p>
                <div class="mobile-dashboard-title-row">
                    <h1>Dashboard</h1>
                    <span class="mobile-dashboard-live-badge">Live</span>
                </div>
            </div>
            <div class="mobile-dashboard-header-actions">
                <button type="button" class="mobile-dashboard-header-btn" onclick="window.openMobileNativeMenu && window.openMobileNativeMenu()" aria-label="Open menu">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>
                <button type="button" class="mobile-dashboard-header-btn" onclick="window.notify && window.notify('success', 'No new notifications')" aria-label="Notifications">
                    <i data-lucide="bell" class="h-5 w-5"></i>
                    <span class="notif-dot"></span>
                </button>
            </div>
        </header>

        <button type="button" class="mobile-dashboard-search" onclick="window.notify && window.notify('success', 'Search will be connected after dashboard shell')">
            <i data-lucide="search" class="h-4 w-4"></i>
            <span>Search displays...</span>
        </button>

        <section class="mobile-dashboard-hero mobile-panel">
            <div class="mobile-dashboard-hub">
                <div class="mobile-dashboard-hub-top">
                    <div class="min-w-0">
                        <span class="mobile-dashboard-ribbon">Operations</span>
                        <h1 class="mobile-dashboard-hero-title">Dashboard</h1>
                        <p class="mobile-dashboard-hero-copy">{{ $dashboardDescription }}</p>
                    </div>
                    <button
                        type="button"
                        onclick="window.refreshMobileDashboard && window.refreshMobileDashboard()"
                        class="mobile-dashboard-refresh"
                        aria-label="Refresh dashboard"
                    >
                        <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                    </button>
                </div>

                <div class="mobile-dashboard-alert-strip">
                    <span class="mobile-dashboard-alert-mark">
                        <i data-lucide="{{ $summary['displaysFailed'] > 0 ? 'triangle-alert' : 'circle-check' }}" class="h-4 w-4"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="mobile-dashboard-alert-title">{{ $summary['displaysFailed'] > 0 ? 'Follow-up required' : 'Fleet is stable' }}</p>
                        <p class="mobile-dashboard-alert-copy">Current visible scope</p>
                    </div>
                    <span class="mobile-dashboard-alert-value">{{ $summary['displaysFailed'] }}</span>
                </div>

                <div class="mobile-dashboard-scope-row">
                    <span class="{{ $scopePill['class'] }} mobile-dashboard-chip">{{ $scopePill['label'] }}</span>
                    @if (optional($mobileUser?->facility)->name)
                        <span class="mobile-dashboard-chip rounded-full border border-slate-200 bg-white/90 px-3 py-1.5 text-slate-600 shadow-sm">{{ $mobileUser->facility->name }}</span>
                    @endif
                </div>

                <nav class="mobile-dashboard-jumpbar" aria-label="Dashboard shortcuts">
                    <a href="#mobile-dashboard-failed-section"><i data-lucide="activity" class="h-3.5 w-3.5"></i><span>Issues</span></a>
                    <a href="#mobile-dashboard-latest-section"><i data-lucide="history" class="h-3.5 w-3.5"></i><span>Recent</span></a>
                    <a href="#mobile-dashboard-past-section"><i data-lucide="history" class="h-3.5 w-3.5"></i><span>Past</span></a>
                    <a href="#mobile-dashboard-due-section"><i data-lucide="calendar-clock" class="h-3.5 w-3.5"></i><span>Due</span></a>
                </nav>
            </div>
        </section>

        <section class="mobile-stat-grid">
            <article class="mobile-stat-tile stat-ok">
                <span class="mobile-stat-icon"><i data-lucide="monitor-check" class="h-4 w-4"></i></span>
                <span class="mobile-stat-pill">Displays OK</span>
                <p class="mobile-stat-label">Displays OK</p>
                <p class="mobile-stat-value">{{ $summary['displaysOk'] }}</p>
                <p class="mobile-stat-note">in service</p>
            </article>
            <article class="mobile-stat-tile primary stat-alert mobile-dashboard-modal-trigger" data-dashboard-open="failed" role="button" tabindex="0" aria-label="Open Display Not OK modal">
                <span class="mobile-stat-icon"><i data-lucide="octagon-alert" class="h-4 w-4"></i></span>
                <span class="mobile-stat-pill">Displays Not OK</span>
                <p class="mobile-stat-label">Displays Not OK</p>
                <p class="mobile-stat-value">{{ $summary['displaysFailed'] }}</p>
                <p class="mobile-stat-note">require follow-up</p>
            </article>
            <article class="mobile-stat-tile stat-fleet">
                <span class="mobile-stat-icon"><i data-lucide="layout-grid" class="h-4 w-4"></i></span>
                <span class="mobile-stat-pill">Workstations</span>
                <p class="mobile-stat-label">Workstations</p>
                <p class="mobile-stat-value">{{ $summary['workstations'] }}</p>
                <p class="mobile-stat-note">active records</p>
            </article>
            <article class="mobile-stat-tile stat-pipeline">
                <span class="mobile-stat-icon"><i data-lucide="calendar-clock" class="h-4 w-4"></i></span>
                <span class="mobile-stat-pill">Due Tasks</span>
                <p class="mobile-stat-label">Due Tasks</p>
                <p class="mobile-stat-value">{{ $summary['dueTasks'] }}</p>
                <p class="mobile-stat-note">scheduled items</p>
            </article>
        </section>

        <nav class="mobile-dashboard-quick-actions" aria-label="Quick actions">
            <a href="{{ route('mobile.facilities') }}" class="mobile-dashboard-quick-action">
                <span class="mobile-dashboard-quick-icon"><i data-lucide="building-2" class="h-5 w-5"></i></span>
                <span>Facilities</span>
            </a>
            <a href="{{ route('mobile.workgroups') }}" class="mobile-dashboard-quick-action">
                <span class="mobile-dashboard-quick-icon"><i data-lucide="network" class="h-5 w-5"></i></span>
                <span>Workgroups</span>
            </a>
            <a href="{{ route('mobile.workstations') }}" class="mobile-dashboard-quick-action">
                <span class="mobile-dashboard-quick-icon"><i data-lucide="hard-drive" class="h-5 w-5"></i></span>
                <span>Workstations</span>
            </a>
            <a href="{{ route('mobile.displays') }}" class="mobile-dashboard-quick-action">
                <span class="mobile-dashboard-quick-icon"><i data-lucide="monitor" class="h-5 w-5"></i></span>
                <span>Displays</span>
            </a>
        </nav>

        <section class="mobile-section-gap mobile-dashboard-module mobile-panel" id="mobile-dashboard-failed-section" data-dashboard-section="failed">
            <div class="mobile-dashboard-section-bar">
                <div class="min-w-0">
                    <h2 class="mobile-dashboard-section-title">Displays that need attention</h2>
                    <p class="mobile-dashboard-section-copy">{{ $failedSectionDescription }}</p>
                </div>
                <div class="mobile-dashboard-section-tools">
                    <span class="mobile-dashboard-section-count">{{ $summary['displaysFailed'] }}</span>
                    <button type="button" class="mobile-dashboard-section-action text" data-dashboard-open="failed">View All</button>
                </div>
            </div>
            <div id="mobile-dashboard-failed-displays" class="mobile-dashboard-list">
                @for ($i = 0; $i < 3; $i++)
                    <div class="mobile-dashboard-skeleton-card alert">
                        <div class="mobile-dashboard-skeleton-main">
                            <span class="mobile-dashboard-skeleton-pill"></span>
                            <span class="mobile-dashboard-skeleton-line lg"></span>
                            <span class="mobile-dashboard-skeleton-line md"></span>
                            <span class="mobile-dashboard-skeleton-line sm"></span>
                        </div>
                        <div class="mobile-dashboard-skeleton-side">
                            <span class="mobile-dashboard-skeleton-badge"></span>
                            <span class="mobile-dashboard-skeleton-line xs"></span>
                        </div>
                    </div>
                @endfor
            </div>
        </section>

        <section class="mobile-section-gap mobile-dashboard-module mobile-panel" id="mobile-dashboard-latest-section" data-dashboard-section="latest">
            <div class="mobile-dashboard-section-bar mobile-dashboard-modal-trigger" data-dashboard-open="latest" role="button" tabindex="0" aria-label="Open Recent Activity modal">
                <div class="min-w-0">
                    <h2 class="mobile-dashboard-section-title">Recent activity</h2>
                    <p class="mobile-dashboard-section-copy">{{ $recentSectionDescription }}</p>
                </div>
                <div class="mobile-dashboard-section-tools">
                    <span id="mobile-dashboard-latest-count" class="mobile-dashboard-section-count neutral">0</span>
                    <button type="button" class="mobile-dashboard-section-action text" data-dashboard-open="latest">View All</button>
                </div>
            </div>
            <div id="mobile-dashboard-latest-performed" class="mobile-dashboard-list">
                @for ($i = 0; $i < 3; $i++)
                    <div class="mobile-dashboard-skeleton-card run">
                        <div class="mobile-dashboard-skeleton-main">
                            <span class="mobile-dashboard-skeleton-pill"></span>
                            <span class="mobile-dashboard-skeleton-line lg"></span>
                            <span class="mobile-dashboard-skeleton-line md"></span>
                            <span class="mobile-dashboard-skeleton-line sm"></span>
                        </div>
                        <div class="mobile-dashboard-skeleton-side">
                            <span class="mobile-dashboard-skeleton-badge"></span>
                            <span class="mobile-dashboard-skeleton-line xs"></span>
                        </div>
                    </div>
                @endfor
            </div>
        </section>

        <section class="mobile-section-gap mobile-dashboard-module mobile-panel" id="mobile-dashboard-past-section" data-dashboard-section="pastIssue">
            <div class="mobile-dashboard-section-bar mobile-dashboard-modal-trigger" data-dashboard-open="pastIssue" role="button" tabindex="0" aria-label="Open Past Issue modal">
                <div class="min-w-0">
                    <h2 class="mobile-dashboard-section-title">Displays awaiting a retest</h2>
                    <p class="mobile-dashboard-section-copy">{{ $pastIssueSectionDescription }}</p>
                </div>
                <div class="mobile-dashboard-section-tools">
                    <span id="mobile-dashboard-past-count" class="mobile-dashboard-section-count neutral">0</span>
                    <button type="button" class="mobile-dashboard-section-action text" data-dashboard-open="pastIssue">View All</button>
                </div>
            </div>
            <div id="mobile-dashboard-past-issues" class="mobile-dashboard-list">
                @for ($i = 0; $i < 3; $i++)
                    <div class="mobile-dashboard-skeleton-card sync">
                        <div class="mobile-dashboard-skeleton-main">
                            <span class="mobile-dashboard-skeleton-pill"></span>
                            <span class="mobile-dashboard-skeleton-line lg"></span>
                            <span class="mobile-dashboard-skeleton-line md"></span>
                            <span class="mobile-dashboard-skeleton-line sm"></span>
                        </div>
                        <div class="mobile-dashboard-skeleton-side">
                            <span class="mobile-dashboard-skeleton-badge"></span>
                            <span class="mobile-dashboard-skeleton-line xs"></span>
                        </div>
                    </div>
                @endfor
            </div>
        </section>

        <section class="mobile-section-gap mobile-dashboard-module mobile-panel" id="mobile-dashboard-due-section" data-dashboard-section="due">
            <div class="mobile-dashboard-section-bar">
                <div class="min-w-0">
                    <h2 class="mobile-dashboard-section-title">Due maintenance tasks</h2>
                    <p class="mobile-dashboard-section-copy">{{ $dueSectionDescription }}</p>
                </div>
                <div class="mobile-dashboard-section-tools">
                    <span id="mobile-dashboard-due-count" class="mobile-dashboard-section-count">{{ $summary['dueTasks'] }}</span>
                    <button type="button" class="mobile-dashboard-section-action text" data-dashboard-open="due">View All</button>
                </div>
            </div>
            <div id="mobile-dashboard-due-tasks" class="mobile-dashboard-list">
                @for ($i = 0; $i < 3; $i++)
                    <div class="mobile-dashboard-skeleton-card due">
                        <div class="mobile-dashboard-skeleton-main">
                            <span class="mobile-dashboard-skeleton-pill"></span>
                            <span class="mobile-dashboard-skeleton-line lg"></span>
                            <span class="mobile-dashboard-skeleton-line md"></span>
                            <span class="mobile-dashboard-skeleton-line sm"></span>
                        </div>
                        <div class="mobile-dashboard-skeleton-side">
                            <span class="mobile-dashboard-skeleton-badge"></span>
                            <span class="mobile-dashboard-skeleton-line xs"></span>
                        </div>
                    </div>
                @endfor
            </div>
        </section>

    @if($isAdminDashboard)
        <section class="mobile-section-gap mobile-dashboard-module mobile-panel">
            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">Facility Admin Scope</p>
            <h3 class="mt-2 mobile-section-title">You are managing one facility workspace</h3>
            <p class="mt-1 text-[12px] leading-5 text-slate-500">Bulk actions, task scheduling, and workstation changes remain scoped to {{ optional($mobileUser?->facility)->name ?? 'your assigned facility' }}.</p>
            <div class="mt-3 grid grid-cols-3 gap-2">
                <div class="rounded-[1rem] border border-slate-200 bg-slate-50/80 px-3 py-2.5">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Facility</p>
                    <p class="mt-2 text-[12px] font-semibold leading-5 text-slate-800">{{ optional($mobileUser?->facility)->name ?? 'Assigned facility' }}</p>
                </div>
                <div class="rounded-[1rem] border border-slate-200 bg-slate-50/80 px-3 py-2.5">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Workstations</p>
                    <p class="mt-2 text-[12px] font-semibold leading-5 text-slate-800">{{ $summary['workstations'] }} active</p>
                </div>
                <div class="rounded-[1rem] border border-slate-200 bg-slate-50/80 px-3 py-2.5">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Due Tasks</p>
                    <p class="mt-2 text-[12px] font-semibold leading-5 text-slate-800">{{ $summary['dueTasks'] }} scheduled</p>
                </div>
            </div>
        </section>
    @elseif($isUserDashboard)
        <section class="mobile-section-gap mobile-dashboard-module mobile-panel">
            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">Read-only Workspace</p>
            <h3 class="mt-2 mobile-section-title">This dashboard is designed for monitoring</h3>
            <p class="mt-1 text-[12px] leading-5 text-slate-500">You can review workstation health, schedule pressure, and recent activity, but task management stays hidden.</p>
            <div class="mt-3 grid grid-cols-3 gap-2">
                <div class="rounded-[1rem] border border-slate-200 bg-slate-50/80 px-3 py-2.5">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Facility</p>
                    <p class="mt-2 text-[12px] font-semibold leading-5 text-slate-800">{{ optional($mobileUser?->facility)->name ?? 'Assigned facility' }}</p>
                </div>
                <div class="rounded-[1rem] border border-slate-200 bg-slate-50/80 px-3 py-2.5">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Displays Not OK</p>
                    <p class="mt-2 text-[12px] font-semibold leading-5 text-slate-800">{{ $summary['displaysFailed'] }} to review</p>
                </div>
                <div class="rounded-[1rem] border border-slate-200 bg-slate-50/80 px-3 py-2.5">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Due Tasks</p>
                    <p class="mt-2 text-[12px] font-semibold leading-5 text-slate-800">{{ $summary['dueTasks'] }} due</p>
                </div>
            </div>
        </section>
    @endif

    </div>

    @push('modals')
        <div id="mobile-dashboard-viewall-shell" class="mobile-dashboard-viewall-shell" aria-hidden="true">
            <div class="mobile-dashboard-viewall-backdrop" data-dashboard-close="1"></div>
            <section class="mobile-dashboard-viewall-drawer" aria-label="Dashboard detail panel">
                <div class="mobile-dashboard-viewall-head">
                    <button type="button" class="mobile-dashboard-section-action icon-only" data-dashboard-close="1" aria-label="Back to dashboard">
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    </button>
                    <div class="mobile-dashboard-viewall-head-copy">
                        <button type="button" class="mobile-dashboard-viewall-nav" data-dashboard-close="1" aria-label="Back to dashboard">
                            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                            <span>Back to dashboard</span>
                        </button>
                        <p id="mobile-dashboard-viewall-kicker" class="mobile-dashboard-viewall-kicker">Dashboard detail</p>
                        <h2 id="mobile-dashboard-viewall-title" class="mobile-dashboard-viewall-title">All items</h2>
                        <p id="mobile-dashboard-viewall-copy" class="mobile-dashboard-viewall-copy">Review the full list without leaving the dashboard.</p>
                    </div>
                    <span id="mobile-dashboard-viewall-count" class="mobile-dashboard-section-count neutral">0</span>
                </div>
                <div class="mobile-dashboard-viewall-body">
                    <div id="mobile-dashboard-viewall-list" class="mobile-dashboard-list"></div>
                </div>
            </section>
        </div>

        <div id="mobile-dashboard-display-detail-shell" class="mobile-dashboard-viewall-shell" aria-hidden="true">
            <div class="mobile-dashboard-viewall-backdrop" data-dashboard-detail-close="1"></div>
            <section class="mobile-dashboard-viewall-drawer" aria-label="Display detail panel">
                <div class="mobile-dashboard-viewall-head">
                    <button type="button" class="mobile-dashboard-section-action icon-only" data-dashboard-detail-close="1" aria-label="Back to dashboard">
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    </button>
                    <div class="mobile-dashboard-viewall-head-copy">
                        <p class="mobile-dashboard-viewall-kicker">Display detail</p>
                        <h2 id="mobile-dashboard-display-detail-title" class="mobile-dashboard-viewall-title">Display detail</h2>
                    </div>
                    <span id="mobile-dashboard-display-detail-status" class="mobile-dashboard-section-count">...</span>
                </div>
                <div id="mobile-dashboard-display-detail-body" class="mobile-dashboard-detail-body">
                    <div class="mobile-dashboard-skeleton-list">
                        <div class="mobile-dashboard-skeleton-card alert"></div>
                        <div class="mobile-dashboard-skeleton-card alert"></div>
                    </div>
                </div>
            </section>
        </div>

        <div id="mobile-dashboard-history-summary-shell" class="mobile-dashboard-viewall-shell" aria-hidden="true">
            <div class="mobile-dashboard-viewall-backdrop" data-dashboard-history-close="1"></div>
            <section class="mobile-dashboard-viewall-drawer" aria-label="Report summary panel">
                <div class="mobile-dashboard-viewall-head">
                    <button type="button" class="mobile-dashboard-section-action icon-only" data-dashboard-history-close="1" aria-label="Back to dashboard">
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    </button>
                    <div class="mobile-dashboard-viewall-head-copy">
                        <p class="mobile-dashboard-viewall-kicker">Report summary</p>
                        <h2 id="mobile-dashboard-history-summary-title" class="mobile-dashboard-viewall-title">Report summary</h2>
                    </div>
                    <span id="mobile-dashboard-history-summary-status" class="mobile-dashboard-section-count">...</span>
                </div>
                <div id="mobile-dashboard-history-summary-body" class="mobile-dashboard-detail-body">
                    <div class="mobile-dashboard-skeleton-list">
                        <div class="mobile-dashboard-skeleton-card run"></div>
                        <div class="mobile-dashboard-skeleton-card run"></div>
                    </div>
                </div>
            </section>
        </div>
    @endpush

    @push('scripts')
        <script>
            (() => {
                const boot = () => window.Perfectlum.mountMobilePage('mobileDashboard', () => {
                    const failedRoot = document.getElementById('mobile-dashboard-failed-displays');
                    const latestRoot = document.getElementById('mobile-dashboard-latest-performed');
                    const pastIssueRoot = document.getElementById('mobile-dashboard-past-issues');
                    const dueRoot = document.getElementById('mobile-dashboard-due-tasks');
                    const latestCount = document.getElementById('mobile-dashboard-latest-count');
                    const pastIssueCount = document.getElementById('mobile-dashboard-past-count');
                    const dueCount = document.getElementById('mobile-dashboard-due-count');
                    const viewAllShell = document.getElementById('mobile-dashboard-viewall-shell');
                    const viewAllKicker = document.getElementById('mobile-dashboard-viewall-kicker');
                    const viewAllTitle = document.getElementById('mobile-dashboard-viewall-title');
                    const viewAllCopy = document.getElementById('mobile-dashboard-viewall-copy');
                    const viewAllCount = document.getElementById('mobile-dashboard-viewall-count');
                    const viewAllList = document.getElementById('mobile-dashboard-viewall-list');
                    const viewAllBody = viewAllShell?.querySelector('.mobile-dashboard-viewall-body') || null;
                    const detailShell = document.getElementById('mobile-dashboard-display-detail-shell');
                    const detailTitle = document.getElementById('mobile-dashboard-display-detail-title');
                    const detailStatus = document.getElementById('mobile-dashboard-display-detail-status');
                    const detailBody = document.getElementById('mobile-dashboard-display-detail-body');
                    const historyShell = document.getElementById('mobile-dashboard-history-summary-shell');
                    const historyTitle = document.getElementById('mobile-dashboard-history-summary-title');
                    const historyStatus = document.getElementById('mobile-dashboard-history-summary-status');
                    const historyBody = document.getElementById('mobile-dashboard-history-summary-body');
                    const appbarBack = document.getElementById('mobile-appbar-back');
                    const appbarTitle = document.getElementById('mobile-appbar-title');
                    const escapeHtml = window.Perfectlum.escapeHtml;

                    let sectionObserver = null;
                    let currentViewAllKey = null;
                    let viewAllState = null;
                    let previousHtmlOverflow = '';
                    let previousBodyOverflow = '';
                    let appbarCloseHandler = null;
                    let activeDisplayPayload = null;
                    const displayPayloadCache = new Map();
                    const appbarSnapshot = {
                        title: appbarTitle?.textContent || 'Dashboard',
                        backHref: appbarBack?.getAttribute('href') || '',
                        backHidden: appbarBack?.classList.contains('hidden') || false,
                    };

                    const emptyState = (message) => `<div class="mobile-empty">${escapeHtml(message)}</div>`;
                    const skeletonMarkup = (count = 3, tone = 'run') => `
                        <div class="mobile-dashboard-skeleton-list">
                            ${Array.from({ length: count }, () => `
                                <div class="mobile-dashboard-skeleton-card ${tone}">
                                    <div class="mobile-dashboard-skeleton-main">
                                        <span class="mobile-dashboard-skeleton-pill"></span>
                                        <span class="mobile-dashboard-skeleton-line lg"></span>
                                        <span class="mobile-dashboard-skeleton-line md"></span>
                                        <span class="mobile-dashboard-skeleton-line sm"></span>
                                    </div>
                                    <div class="mobile-dashboard-skeleton-side">
                                        <span class="mobile-dashboard-skeleton-badge"></span>
                                        <span class="mobile-dashboard-skeleton-line xs"></span>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `;

                    const compactCard = ({
                        tone = 'due',
                        label = '',
                        title,
                        context = '',
                        detail = '',
                        time = '',
                        status = '',
                        href = null,
                        openKey = '',
                        detailId = '',
                        detailMode = 'current',
                        historyId = '',
                    }) => {
                        const Tag = href ? 'a' : 'button';
                        const hrefAttr = href ? ` href="${href}"` : '';
                        const typeAttr = href ? '' : ' type="button"';
                        const openAttr = openKey ? ` data-dashboard-open="${escapeHtml(openKey)}"` : '';
                        const detailAttr = detailId
                            ? ` data-dashboard-detail="${Number(detailId || 0)}" data-dashboard-detail-name="${escapeHtml(title || 'Display detail')}" data-dashboard-detail-mode="${escapeHtml(detailMode || 'current')}"`
                            : '';
                        const historyAttr = historyId
                            ? ` data-dashboard-history="${Number(historyId || 0)}" data-dashboard-history-name="${escapeHtml(title || 'Report summary')}"`
                            : '';
                        return `
                            <${Tag}${hrefAttr}${typeAttr}${openAttr}${detailAttr}${historyAttr} class="mobile-dashboard-card ${tone} ${href || openKey || detailId || historyId ? 'is-link' : ''}">
                                <div class="mobile-dashboard-card-main">
                                    ${label ? `<span class="mobile-dashboard-card-kicker"><span class="mobile-dashboard-card-dot ${tone}"></span>${escapeHtml(label)}</span>` : ''}
                                    <p class="mobile-dashboard-card-title">${escapeHtml(title)}</p>
                                    ${context ? `<p class="mobile-dashboard-card-context">${escapeHtml(context)}</p>` : ''}
                                    ${detail ? `<p class="mobile-dashboard-card-detail ${tone === 'alert' ? 'problem' : ''}">${escapeHtml(detail)}</p>` : ''}
                                </div>
                                <div class="mobile-dashboard-card-side">
                                    ${time ? `<p class="mobile-dashboard-card-time">${escapeHtml(formatCompactDate(time))}</p>` : ''}
                                    ${status ? `<span class="mobile-dashboard-card-state ${tone}">${escapeHtml(status)}</span>` : ''}
                                </div>
                            </${Tag}>
                        `;
                    };

                    const formatCompactDate = (value) => {
                        if (!value) {
                            return '';
                        }

                        const raw = String(value).trim();
                        const direct = raw.match(/^(\d{1,2})\s+([A-Za-z]{3,})\s+(\d{4})\s+(\d{1,2}):(\d{2})/);
                        const months = {
                            jan: '01', january: '01',
                            feb: '02', february: '02',
                            mar: '03', march: '03',
                            apr: '04', april: '04',
                            may: '05',
                            jun: '06', june: '06',
                            jul: '07', july: '07',
                            aug: '08', august: '08',
                            sep: '09', sept: '09', september: '09',
                            oct: '10', october: '10',
                            nov: '11', november: '11',
                            dec: '12', december: '12',
                        };

                        if (direct) {
                            const day = direct[1].padStart(2, '0');
                            const month = months[direct[2].toLowerCase()] || direct[2];
                            const year = direct[3].slice(-2);
                            const hour = direct[4].padStart(2, '0');
                            return `${day}/${month}/${year} ${hour}:${direct[5]}`;
                        }

                        return raw.replace(/^Today,\s*/i, '').replace(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2}).*$/, '$3/$2/$1 $4:$5').replace(/\/(\d{4})\s/, (_, year) => `/${year.slice(-2)} `);
                    };

                    const renderFailedDisplays = (rows) => {
                        failedRoot.innerHTML = rows.length
                            ? rows.map((item) => compactCard({
                                tone: 'alert',
                                label: 'Display',
                                title: item.displayName,
                                context: [item.wsName, item.wgName, item.facName].filter(Boolean).join(' - '),
                                detail: item.attentionText || 'No alert detail',
                                time: item.updatedAt,
                                status: 'Failed',
                                href: null,
                                detailId: item.id,
                                detailMode: 'current',
                            })).join('')
                            : emptyState('No failed displays detected.');
                    };

                    const renderLatestPerformed = (rows) => {
                        if (latestCount) {
                            latestCount.textContent = rows.length;
                        }
                        latestRoot.innerHTML = rows.length
                            ? rows.map((item) => compactCard({
                                tone: item.result === 'ok' ? 'run' : 'alert',
                                label: 'Run',
                                title: item.name,
                                context: item.displayName,
                                detail: [item.wsName, item.wgName, item.facName].filter(Boolean).join(' • '),
                                time: item.timeFormatted,
                                status: item.result === 'ok' ? 'Pass' : 'Fail',
                                href: null,
                                historyId: item.historyId || item.id,
                            })).join('')
                            : emptyState('No recent activity is available.');
                    };

                    const renderDueTasks = (rows) => {
                        dueRoot.innerHTML = rows.length
                            ? rows.map((item) => compactCard({
                                tone: item.dueColor === 'info' ? 'info' : 'due',
                                label: 'Task',
                                title: item.taskName,
                                context: item.displayName,
                                detail: [item.wsName, item.wgName, item.scheduleName].filter(Boolean).join(' • '),
                                time: item.dueAt,
                                status: item.overdue || item.status || 'Due',
                                href: null,
                                openKey: 'due',
                            })).join('')
                            : emptyState('No due tasks are waiting right now.');
                    };

                    const renderPastIssues = (rows) => {
                        pastIssueRoot.innerHTML = rows.length
                            ? rows.map((item) => compactCard({
                                tone: 'sync',
                                label: 'Past issue',
                                title: item.displayName,
                                context: [item.wsName, item.wgName, item.facName].filter(Boolean).join(' • '),
                                detail: item.pastIssueText || item.attentionText || 'Past issue on record',
                                time: item.latestFailedHistoryAt || item.updatedAt,
                                status: 'Open',
                                href: null,
                                detailId: item.id,
                                detailMode: 'past',
                            })).join('')
                            : emptyState('No unresolved past issues.');
                    };

                    const renderWatchlist = (rows) => {
                        return;
                        watchlistRoot.innerHTML = rows.length
                            ? rows.map((item) => compactCard({
                                tone: 'sync',
                                label: 'Client',
                                title: item.name,
                                context: [item.wgName, item.facName].filter(Boolean).join(' • '),
                                detail: item.lastConnected && item.lastConnected !== '-'
                                    ? `Last seen ${item.lastSeenRelative}`
                                    : 'No sync data received',
                                time: item.lastConnected && item.lastConnected !== '-' ? item.lastConnected : 'No sync',
                                status: `${item.displaysCount} displays`,
                                href: '#',
                            })).join('')
                            : emptyState('No stale connection records were found.');
                    };

                    const sectionDefs = {
                        failed: {
                            root: failedRoot,
                            countEl: null,
                            countValue: null,
                            tone: 'alert',
                            skeletonCount: 3,
                            endpoint: '/api/displays?type=failed&sort=updated_at&order=desc&limit=10&page=1',
                            transform: (payload) => payload.data || [],
                            render: renderFailedDisplays,
                            errorMessage: 'Unable to load failed displays.',
                        },
                        latest: {
                            root: latestRoot,
                            countEl: latestCount,
                            countValue: (_payload, rows) => rows.length,
                            tone: 'run',
                            skeletonCount: 3,
                            endpoint: '/api/latest-performed?limit=10',
                            transform: (payload) => payload || [],
                            render: renderLatestPerformed,
                            errorMessage: 'Unable to load recent activity.',
                        },
                        due: {
                            root: dueRoot,
                            countEl: dueCount,
                            countValue: (payload, rows) => payload.total ?? rows.length,
                            tone: 'due',
                            skeletonCount: 3,
                            endpoint: '/api/due-tasks?limit=10&without_total=1',
                            transform: (payload) => payload.data || [],
                            render: renderDueTasks,
                            errorMessage: 'Unable to load due tasks.',
                        },
                        pastIssue: {
                            root: pastIssueRoot,
                            countEl: pastIssueCount,
                            countValue: (payload, rows) => payload.total ?? rows.length,
                            tone: 'sync',
                            skeletonCount: 3,
                            endpoint: '/api/displays?type=past_issue&sort=updated_at&order=desc&limit=10&page=1',
                            transform: (payload) => payload.data || [],
                            render: renderPastIssues,
                            errorMessage: 'Unable to load past issues.',
                        },
                    };

                    const viewAllDefs = {
                        failed: {
                            kicker: 'Home / displays',
                            title: 'All displays needing attention',
                            copy: 'Review the full failed-display queue without leaving the dashboard.',
                            countLabel: 'Displays',
                            tone: 'alert',
                            mode: 'page',
                            pageSize: 20,
                            buildUrl: (page, pageSize) => `/api/displays?type=failed&sort=updated_at&order=desc&limit=${pageSize}&page=${page}`,
                            transform: (payload, state) => ({
                                rows: payload.data || [],
                                total: payload.total ?? (payload.data || []).length,
                                hasMore: (payload.total ?? 0) > ((state?.page || 1) * (state?.pageSize || 20)),
                            }),
                            renderRows: (rows) => rows.map((item) => compactCard({
                                tone: 'alert',
                                label: 'Display',
                                title: item.displayName,
                                context: [item.wsName, item.wgName, item.facName].filter(Boolean).join(' • '),
                                detail: item.attentionText || 'No alert detail',
                                time: item.updatedAt,
                                status: 'Failed',
                                href: null,
                                detailId: item.id,
                                detailMode: 'current',
                            })).join(''),
                            empty: 'No failed displays detected.',
                            error: 'Unable to load the full failed-display list.',
                        },
                        latest: {
                            kicker: 'Home / activity',
                            title: 'All recent activity',
                            copy: 'Browse the latest completed runs in the current scope.',
                            countLabel: 'Runs',
                            tone: 'run',
                            mode: 'single',
                            buildUrl: () => '/api/latest-performed?limit=50',
                            transform: (payload) => ({
                                rows: payload || [],
                                total: (payload || []).length,
                                hasMore: false,
                            }),
                            renderRows: (rows) => rows.map((item) => compactCard({
                                tone: item.result === 'ok' ? 'run' : 'alert',
                                label: 'Run',
                                title: item.name,
                                context: item.displayName,
                                detail: [item.wsName, item.wgName, item.facName].filter(Boolean).join(' • '),
                                time: item.timeFormatted,
                                status: item.result === 'ok' ? 'Pass' : 'Fail',
                                href: null,
                                historyId: item.historyId || item.id,
                            })).join(''),
                            empty: 'No recent activity is available.',
                            error: 'Unable to load the full recent activity list.',
                        },
                        due: {
                            kicker: 'Home / maintenance',
                            title: 'All due maintenance',
                            copy: 'Work through the full due-task pipeline from the dashboard surface.',
                            countLabel: 'Tasks',
                            tone: 'due',
                            mode: 'page',
                            pageSize: 20,
                            buildUrl: (page, pageSize) => `/api/due-tasks?limit=${pageSize}&page=${page}`,
                            transform: (payload, state) => ({
                                rows: payload.data || [],
                                total: payload.total ?? (payload.data || []).length,
                                hasMore: (payload.total ?? 0) > ((state?.page || 1) * (state?.pageSize || 20)),
                            }),
                            renderRows: (rows) => rows.map((item) => compactCard({
                                tone: item.dueColor === 'info' ? 'info' : 'due',
                                label: 'Task',
                                title: item.taskName,
                                context: item.displayName,
                                detail: [item.wsName, item.wgName, item.scheduleName].filter(Boolean).join(' • '),
                                time: item.dueAt,
                                status: item.overdue || item.status || 'Due',
                                href: null,
                                openKey: 'due',
                            })).join(''),
                            empty: 'No due tasks are waiting right now.',
                            error: 'Unable to load the full maintenance pipeline.',
                        },
                        pastIssue: {
                            kicker: 'Home / past issues',
                            title: 'Displays awaiting a retest',
                            copy: 'Review historical failed task classifications that remain unresolved.',
                            countLabel: 'Displays',
                            tone: 'sync',
                            mode: 'page',
                            pageSize: 20,
                            buildUrl: (page, pageSize) => `/api/displays?type=past_issue&sort=updated_at&order=desc&limit=${pageSize}&page=${page}`,
                            transform: (payload, state) => ({
                                rows: payload.data || [],
                                total: payload.total ?? (payload.data || []).length,
                                hasMore: (payload.total ?? 0) > ((state?.page || 1) * (state?.pageSize || 20)),
                            }),
                            renderRows: (rows) => rows.map((item) => compactCard({
                                tone: 'sync',
                                label: 'Past issue',
                                title: item.displayName,
                                context: [item.wsName, item.wgName, item.facName].filter(Boolean).join(' - '),
                                detail: item.pastIssueText || item.attentionText || 'Past issue on record',
                                time: item.latestFailedHistoryAt || item.updatedAt,
                                status: 'Open',
                                href: null,
                                detailId: item.id,
                                detailMode: 'past',
                            })).join(''),
                            empty: 'No unresolved past issues.',
                            error: 'Unable to load the full past-issue list.',
                        },
                        watchlist: {
                            kicker: 'Home / connections',
                            title: 'All stale connections',
                            copy: 'Scan the full watchlist of workstations with stale or missing sync activity.',
                            countLabel: 'Clients',
                            tone: 'sync',
                            mode: 'single',
                            buildUrl: () => '/api/connection-watchlist?limit=20',
                            transform: (payload) => ({
                                rows: payload.data || [],
                                total: payload.total ?? (payload.data || []).length,
                                hasMore: false,
                            }),
                            renderRows: (rows) => rows.map((item) => compactCard({
                                tone: 'sync',
                                label: 'Client',
                                title: item.name,
                                context: [item.wgName, item.facName].filter(Boolean).join(' • '),
                                detail: item.lastConnected && item.lastConnected !== '-'
                                    ? `Last seen ${item.lastSeenRelative}`
                                    : 'No sync data received',
                                time: item.lastConnected && item.lastConnected !== '-' ? item.lastConnected : 'No sync',
                                status: `${item.displaysCount} displays`,
                                href: '#',
                            })).join(''),
                            empty: 'No stale connection records were found.',
                            error: 'Unable to load the full connection watchlist.',
                        },
                    };

                    const renderSkeleton = (key) => {
                        const section = sectionDefs[key];
                        if (!section?.root) {
                            return;
                        }

                        section.root.innerHTML = skeletonMarkup(section.skeletonCount, section.tone);
                    };

                    const loadSection = async (key, { force = false } = {}) => {
                        const section = sectionDefs[key];
                        if (!section?.root) {
                            return;
                        }

                        if (section.loading) {
                            return;
                        }

                        if (section.loaded && !force) {
                            return;
                        }

                        section.loading = true;
                        renderSkeleton(key);

                        try {
                            const payload = await window.Perfectlum.request(section.endpoint);
                            const rows = section.transform(payload);
                            section.render(rows);

                            if (section.countEl && typeof section.countValue === 'function') {
                                section.countEl.textContent = section.countValue(payload, rows);
                            }

                            section.loaded = true;
                        } catch (error) {
                            section.root.innerHTML = emptyState(section.errorMessage);
                        } finally {
                            section.loading = false;
                        }
                    };

                    const setupLazySections = () => {
                        if (sectionObserver) {
                            sectionObserver.disconnect();
                        }

                        sectionObserver = new IntersectionObserver((entries) => {
                            entries.forEach((entry) => {
                                if (!entry.isIntersecting) {
                                    return;
                                }

                                const key = entry.target.dataset.dashboardSection;
                                if (!key || !sectionDefs[key]) {
                                    return;
                                }

                                loadSection(key);
                                sectionObserver.unobserve(entry.target);
                            });
                        }, { rootMargin: '180px 0px' });

                        ['pastIssue', 'due'].forEach((key) => {
                            const node = document.querySelector(`[data-dashboard-section="${key}"]`);
                            if (node) {
                                sectionObserver.observe(node);
                            }
                        });
                    };

                    const setViewAllLoading = (key) => {
                        const view = viewAllDefs[key];
                        if (!view || !viewAllList) {
                            return;
                        }

                        viewAllList.innerHTML = skeletonMarkup(view.mode === 'page' ? 5 : 4, view.tone);
                    };

                    const lockDashboardScroll = () => {
                        previousHtmlOverflow = document.documentElement.style.overflow;
                        previousBodyOverflow = document.body.style.overflow;
                        document.documentElement.style.overflow = 'hidden';
                        document.body.style.overflow = 'hidden';
                    };

                    const unlockDashboardScroll = () => {
                        document.documentElement.style.overflow = previousHtmlOverflow;
                        document.body.style.overflow = previousBodyOverflow;
                    };

                    const restoreAppbar = () => {
                        if (appbarTitle) {
                            appbarTitle.textContent = appbarSnapshot.title;
                        }

                        if (appbarBack) {
                            appbarBack.setAttribute('href', appbarSnapshot.backHref || '#');
                            if (appbarSnapshot.backHidden) {
                                appbarBack.classList.add('hidden');
                            } else {
                                appbarBack.classList.remove('hidden');
                            }

                            if (appbarCloseHandler) {
                                appbarBack.removeEventListener('click', appbarCloseHandler);
                                appbarCloseHandler = null;
                            }
                        }
                    };

                    const activateViewAllAppbar = (view, closeCallback = closeViewAll) => {
                        if (appbarTitle) {
                            appbarTitle.textContent = view.title;
                        }

                        if (!appbarBack) {
                            return;
                        }

                        appbarBack.classList.remove('hidden');
                        appbarBack.setAttribute('href', '#');

                        if (appbarCloseHandler) {
                            appbarBack.removeEventListener('click', appbarCloseHandler);
                        }

                        appbarCloseHandler = (event) => {
                            event.preventDefault();
                            closeCallback();
                        };

                        appbarBack.addEventListener('click', appbarCloseHandler);
                    };

                    const closeViewAll = () => {
                        if (!viewAllShell) {
                            return;
                        }

                        viewAllShell.classList.remove('open');
                        viewAllShell.setAttribute('aria-hidden', 'true');
                        currentViewAllKey = null;
                        viewAllState = null;
                        unlockDashboardScroll();
                        restoreAppbar();
                    };

                    const fetchViewAll = async ({ append = false } = {}) => {
                        if (!currentViewAllKey || !viewAllState || !viewAllList) {
                            return;
                        }

                        const view = viewAllDefs[currentViewAllKey];
                        if (!view || viewAllState.loading) {
                            return;
                        }

                        viewAllState.loading = true;

                        if (!append) {
                            setViewAllLoading(currentViewAllKey);
                        }

                        try {
                            const payload = await window.Perfectlum.request(view.buildUrl(viewAllState.page, viewAllState.pageSize));
                            const result = view.transform(payload, viewAllState);
                            const rows = result.rows || [];

                            viewAllState.rows = append ? viewAllState.rows.concat(rows) : rows;
                            viewAllState.total = result.total ?? viewAllState.rows.length;
                            viewAllState.hasMore = Boolean(result.hasMore);

                            viewAllList.innerHTML = viewAllState.rows.length
                                ? view.renderRows(viewAllState.rows)
                                : emptyState(view.empty);

                            if (viewAllCount) {
                                viewAllCount.textContent = viewAllState.total ?? viewAllState.rows.length;
                            }

                            return true;
                        } catch (error) {
                            if (!append || !viewAllState.rows.length) {
                                viewAllList.innerHTML = emptyState(view.error);
                            }
                            return false;
                        } finally {
                            viewAllState.loading = false;
                            window.requestAnimationFrame(maybeAutoLoadViewAll);
                        }
                    };

                    const loadNextViewAllPage = async () => {
                        if (!currentViewAllKey || !viewAllState || viewAllState.loading || !viewAllState.hasMore) {
                            return;
                        }

                        if (viewAllDefs[currentViewAllKey]?.mode !== 'page') {
                            return;
                        }

                        const previousPage = viewAllState.page;
                        viewAllState.page += 1;
                        const loaded = await fetchViewAll({ append: true });
                        if (!loaded && viewAllState) {
                            viewAllState.page = previousPage;
                        }
                    };

                    const maybeAutoLoadViewAll = () => {
                        if (!viewAllBody || !currentViewAllKey || !viewAllState || viewAllState.loading || !viewAllState.hasMore) {
                            return;
                        }

                        const distanceFromBottom = viewAllBody.scrollHeight - viewAllBody.scrollTop - viewAllBody.clientHeight;
                        if (distanceFromBottom <= 180) {
                            loadNextViewAllPage();
                        }
                    };

                    const openViewAll = (key) => {
                        const view = viewAllDefs[key];
                        if (!view || !viewAllShell || !viewAllTitle || !viewAllCopy || !viewAllCount) {
                            return;
                        }

                        currentViewAllKey = key;
                        viewAllState = {
                            key,
                            page: 1,
                            pageSize: view.pageSize || 50,
                            rows: [],
                            total: 0,
                            hasMore: false,
                            loading: false,
                        };

                        if (viewAllKicker) {
                            viewAllKicker.textContent = view.kicker || 'Dashboard detail';
                        }
                        viewAllTitle.textContent = view.title;
                        viewAllCopy.textContent = view.copy;
                        viewAllCount.textContent = '0';
                        viewAllShell.setAttribute('aria-hidden', 'false');
                        viewAllShell.classList.add('open');
                        if (viewAllBody) {
                            viewAllBody.scrollTop = 0;
                        }

                        const appbarBottom = document.getElementById('mobile-appbar-shell')?.getBoundingClientRect().bottom || 64;
                        viewAllShell.style.setProperty('--mobile-dashboard-overlay-top', `${Math.max(16, appbarBottom + 6)}px`);

                        lockDashboardScroll();
                        activateViewAllAppbar(view);
                        fetchViewAll();
                    };

                    const renderDisplayDetail = (payload) => {
                        activeDisplayPayload = payload || null;
                        const hierarchy = payload?.hierarchy || {};
                        const history = payload?.history || {};
                        const links = payload?.links || {};
                        const latestFailed = history.latestFailed || null;
                        const latestEvaluation = history.latestEvaluation || null;
                        const unresolved = Array.isArray(history.unresolved) ? history.unresolved : [];
                        const liveErrors = Array.isArray(payload?.liveErrors) ? payload.liveErrors : [];
                        const matchingIssue = unresolved.find((item) => Number(item?.historyId || 0) === Number(latestFailed?.id || 0)) || unresolved[0] || null;
                        const detailRows = Array.isArray(matchingIssue?.detailRows)
                            ? matchingIssue.detailRows.map((entry) => ({
                                label: String(entry?.label || '').trim(),
                                value: String(entry?.value || '').trim() || '-',
                                status: String(entry?.status || 'Not OK').trim(),
                            })).filter((entry) => entry.label)
                            : [];
                        const reasonItems = detailRows.length
                            ? detailRows
                            : (liveErrors.length
                                ? liveErrors.map((message) => ({ label: message, value: 'Yes', status: 'Not OK' }))
                                : [{ label: payload.latestError || latestEvaluation?.highlights?.[0]?.name || 'No active issue detail was reported.', value: '-', status: 'Not OK' }]);
                        const scopeItems = [
                            { label: 'Facility', value: hierarchy.facility?.name || '-' },
                            { label: 'Workgroup', value: hierarchy.workgroup?.name || '-' },
                            { label: 'Workstation', value: hierarchy.workstation?.name || '-' },
                        ];
                        const relatedName = latestFailed?.name || latestEvaluation?.name || 'No related failed report found';
                        const relatedTime = latestFailed?.performedAt || latestEvaluation?.performedAt || '-';
                        const relatedUrl = latestFailed?.url || latestEvaluation?.url || '';

                        return `
                            <section class="mobile-dashboard-detail-hero">
                                <p class="mobile-dashboard-detail-kicker">Investigation</p>
                                <h3 class="mobile-dashboard-detail-name">${escapeHtml(payload.name || 'Display detail')}</h3>
                                <p class="mobile-dashboard-detail-sync">${escapeHtml(payload.connectedLabel || 'Online')} · Last sync ${escapeHtml(formatCompactDate(payload.lastSync || '') || payload.lastSync || '-')}</p>
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <div class="mobile-dashboard-detail-section-top">
                                    <div>
                                        <p class="mobile-dashboard-detail-kicker">Device health</p>
                                        <div class="flex items-center gap-2">
                                            <h4 class="mobile-dashboard-detail-health-title">${escapeHtml(payload.statusLabel || 'Live Device Alert')}</h4>
                                            <span class="mobile-dashboard-detail-status">Not OK</span>
                                        </div>
                                    </div>
                                    <span class="mobile-dashboard-detail-health-date">${escapeHtml(formatCompactDate(payload.lastSync || '') || payload.lastSync || '-')}</span>
                                </div>
                                <div class="mobile-dashboard-detail-scope-grid">
                                    ${scopeItems.map((item) => `
                                        <div>
                                            <p class="mobile-dashboard-detail-label">${escapeHtml(item.label)}</p>
                                            <p class="mobile-dashboard-detail-value">${escapeHtml(item.value)}</p>
                                        </div>
                                    `).join('')}
                                </div>
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <div class="mobile-dashboard-detail-section-top">
                                    <p class="mobile-dashboard-detail-kicker">Evidence · Reported reason</p>
                                    <span class="mobile-dashboard-section-count">${reasonItems.length} item${reasonItems.length === 1 ? '' : 's'}</span>
                                </div>
                                <div class="mobile-dashboard-detail-evidence">
                                    <div class="mobile-dashboard-detail-evidence-head">
                                        <span>Check</span>
                                        <span class="mobile-dashboard-detail-center">Value</span>
                                        <span class="mobile-dashboard-detail-center">Status</span>
                                    </div>
                                    ${reasonItems.slice(0, 6).map((entry) => `
                                        <div class="mobile-dashboard-detail-evidence-row">
                                            <span class="mobile-dashboard-detail-check">
                                                <strong class="mobile-dashboard-detail-check-name">${escapeHtml(entry.label || '-')}</strong>
                                                <span class="mobile-dashboard-detail-check-value">${escapeHtml(entry.value || '-')}</span>
                                            </span>
                                            <span class="mobile-dashboard-detail-center"><span class="mobile-dashboard-detail-status">${escapeHtml(entry.status || 'Not OK')}</span></span>
                                        </div>
                                    `).join('')}
                                </div>
                            </section>

                            <section class="mobile-dashboard-detail-panel mobile-dashboard-detail-related">
                                <div class="min-w-0">
                                    <p class="mobile-dashboard-detail-kicker">Latest related result</p>
                                    <strong>${escapeHtml(relatedName)}</strong>
                                    <p class="mobile-dashboard-detail-muted">${escapeHtml(formatCompactDate(relatedTime) || relatedTime)}</p>
                                </div>
                                ${relatedUrl ? `<a class="mobile-dashboard-detail-outline" href="${relatedUrl}">Open report →</a>` : ''}
                            </section>

                            <footer class="mobile-dashboard-detail-footer">
                                <button type="button" class="primary-action" data-dashboard-display-tab="overview" data-dashboard-display-id="${Number(payload.id || 0)}"><i data-lucide="external-link"></i><span>Display</span></button>
                                <button type="button" class="secondary-action" data-dashboard-display-tab="history" data-dashboard-display-id="${Number(payload.id || 0)}"><i data-lucide="history"></i><span>History</span></button>
                            </footer>
                        `;
                    };

                    const renderDisplayOverview = (payload) => {
                        activeDisplayPayload = payload || null;
                        const hierarchy = payload?.hierarchy || {};
                        const renderSpecGrid = (items) => `
                            <div class="mobile-display-spec-grid">
                                ${items.map((item) => `
                                    <div class="mobile-display-spec-cell ${item.full ? 'full' : ''}">
                                        <p class="mobile-display-spec-key">${escapeHtml(item.label)}</p>
                                        <p class="mobile-display-spec-val">${escapeHtml(item.value || '-')}</p>
                                    </div>
                                `).join('')}
                            </div>
                        `;
                        const technicalSummary = [
                            { label: 'Manufacturer', value: payload.manufacturer || '-' },
                            { label: 'Model', value: payload.model || '-' },
                            { label: 'Serial', value: payload.serial || '-' },
                            { label: 'Inventory', value: payload.inventoryNumber || '-' },
                            { label: 'Resolution', value: payload.resolution || '-' },
                            { label: 'Type', value: payload.typeOfDisplay || '-' },
                            { label: 'Technology', value: payload.displayTechnology || '-' },
                            { label: 'Screen size', value: payload.screenSize || '-' },
                        ];
                        const running = payload.runningHours || {};
                        const performance = payload.history || {};
                        const timeline = Array.isArray(performance.timeline) ? performance.timeline.slice(-4) : [];
                        const maxTimelineTotal = Math.max(1, ...timeline.map((item) => Number(item.total || 0)));
                        const monthlyRows = timeline.map((bucket) => {
                            const total = Math.max(1, Number(bucket.total || 0));
                            return {
                                label: bucket.label || '-',
                                total,
                                passed: Number(bucket.passed || 0),
                                failed: Number(bucket.failed || 0),
                            };
                        });
                        const renderTrend = () => timeline.length ? `
                            <div class="chart-box mobile-display-trend">
                                <div class="mobile-dashboard-detail-section-top">
                                    <div>
                                        <p class="mobile-dashboard-detail-panel-title">${escapeHtml(performance.timelineTitle || 'Recent calibration history')}</p>
                                        <p class="mobile-dashboard-detail-muted">Stacked bars show run volume by outcome.</p>
                                    </div>
                                    <span class="mobile-dashboard-section-count">${escapeHtml(performance.bucket || 'month')}</span>
                                </div>
                                <div class="mobile-display-trend-bars">
                                    ${timeline.map((bucket) => {
                                        const total = Math.max(1, Number(bucket.total || 0));
                                        const height = Math.max(18, Math.round((total / maxTimelineTotal) * 100));
                                        const passPct = Math.round(((Number(bucket.passed || 0)) / total) * height);
                                        const failPct = Math.round(((Number(bucket.failed || 0)) / total) * height);
                                        const otherPct = Math.max(0, height - passPct - failPct);
                                        return `
                                            <div class="mobile-display-trend-bar" title="${escapeHtml(bucket.rangeLabel || bucket.label || '-')}">
                                                <span class="mobile-display-trend-fail" style="height:${failPct}%"></span>
                                                <span class="mobile-display-trend-other" style="height:${otherPct}%"></span>
                                                <span class="mobile-display-trend-pass" style="height:${passPct}%"></span>
                                            </div>
                                        `;
                                    }).join('')}
                                </div>
                                <div class="mobile-display-trend-labels">
                                    ${timeline.map((bucket) => `<span>${escapeHtml(bucket.label || '-')}</span>`).join('')}
                                </div>
                            </div>
                        ` : `<div class="mobile-display-trend"><p class="mobile-dashboard-detail-muted">No history data available yet.</p></div>`;

                        return `
                            <section class="mobile-display-native-shell" data-mobile-display-tabs-root>
                                <div class="mobile-display-native-tabs" role="tablist">
                                    <button type="button" class="mobile-display-native-tab active" data-mobile-display-inner-tab="overview">Overview</button>
                                    <button type="button" class="mobile-display-native-tab" data-mobile-display-inner-tab="calibration">Calibration</button>
                                    <button type="button" class="mobile-display-native-tab" data-mobile-display-inner-tab="runtime">Runtime</button>
                                </div>

                                <div class="mobile-display-native-head">
                                    <div class="mobile-display-native-title-row">
                                        <span class="mobile-display-native-icon"><i data-lucide="monitor" class="h-5 w-5"></i></span>
                                        <div class="min-w-0">
                                            <p class="mobile-dashboard-detail-kicker">Display settings</p>
                                            <h3 class="mobile-display-native-title">${escapeHtml(payload.name || 'Display detail')}</h3>
                                            <p class="mobile-display-native-subtitle">${escapeHtml(payload.serial || payload.model || '-')}</p>
                                        </div>
                                    </div>
                                    <div class="mobile-display-native-badges">
                                        <span class="mobile-display-native-badge ${payload.connectedTone === 'success' ? 'ok' : 'warn'}"><i data-lucide="circle" class="h-2.5 w-2.5"></i>${escapeHtml(payload.connectedLabel || 'Online')}</span>
                                        <span class="mobile-display-native-badge blue"><i data-lucide="refresh-cw" class="h-3 w-3"></i>Synced</span>
                                        <span class="mobile-display-native-badge warn"><i data-lucide="clock" class="h-3 w-3"></i>${escapeHtml(running.latestReported || '0 h')}</span>
                                        <span class="mobile-display-native-badge ${payload.statusTone === 'success' ? 'ok' : 'danger'}">${escapeHtml(payload.statusTone === 'success' ? 'OK' : 'Not OK')}</span>
                                    </div>
                                </div>

                                <div class="mobile-display-native-path">
                                    <span class="mobile-display-native-node">${escapeHtml(hierarchy.facility?.name || '-')}</span>
                                    <span class="mobile-dashboard-detail-muted">›</span>
                                    <span class="mobile-display-native-node">${escapeHtml(hierarchy.workgroup?.name || '-')}</span>
                                    <span class="mobile-dashboard-detail-muted">›</span>
                                    <span class="mobile-display-native-node">${escapeHtml(hierarchy.workstation?.name || '-')}</span>
                                    <span class="mobile-dashboard-detail-muted">›</span>
                                    <span class="mobile-display-native-node current">${escapeHtml(payload.model || payload.name || '-')}</span>
                                </div>

                                <div class="mobile-display-native-panel active" data-mobile-display-panel="overview">
                                    <div class="mobile-dashboard-mini-metrics">
                                        ${[
                                            { label: 'Passed', value: String(performance.passed ?? 0) },
                                            { label: 'Failed', value: String(performance.failed ?? 0) },
                                            { label: 'Pass rate', value: `${performance.passRate ?? 0}%` },
                                            { label: 'Records', value: String(performance.total ?? 0) },
                                        ].map((item) => `
                                            <div class="mobile-dashboard-mini-metric">
                                                <strong>${escapeHtml(item.value)}</strong>
                                                <span>${escapeHtml(item.label)}</span>
                                            </div>
                                        `).join('')}
                                    </div>

                                    <p class="section-label"><i data-lucide="cpu" class="h-3 w-3"></i>Technical Summary</p>
                                    ${renderSpecGrid(technicalSummary.map((item) => ({ ...item, full: ['Serial', 'Inventory'].includes(item.label) })))}

                                    <p class="section-label"><i data-lucide="settings" class="h-3 w-3"></i>Display Options</p>
                                    ${renderSpecGrid([
                                        { label: 'Exclude', value: payload.exclude ? 'Yes' : 'No' },
                                        { label: 'Graphicboard LUTs', value: payload.graphicboardOnly ? 'Enabled' : 'Disabled' },
                                        { label: 'Internal Sensor', value: payload.internalSensor ? 'Enabled' : 'Disabled' },
                                        { label: 'Current LUT', value: payload.currentLut || '-' },
                                        { label: 'Backlight Stabilization', value: payload.backlightStabilization || '-', full: true },
                                        { label: 'Installation Date', value: payload.installationDate || '-', full: true },
                                    ])}
                                </div>

                                <div class="mobile-display-native-panel" data-mobile-display-panel="calibration">
                                    ${renderTrend()}
                                    <p class="section-label"><i data-lucide="bar-chart-3" class="h-3 w-3"></i>Monthly Breakdown</p>
                                    <div class="mobile-display-month-list">
                                        ${monthlyRows.length ? monthlyRows.map((row) => {
                                            const passPct = Math.round((row.passed / Math.max(row.total, 1)) * 100);
                                            return `
                                                <div class="mobile-display-month-row">
                                                    <span class="mobile-display-month-label">${escapeHtml(row.label)}</span>
                                                    <span class="mobile-display-month-track">
                                                        <span class="mobile-display-month-pass" style="width:${passPct}%"></span>
                                                        <span class="mobile-display-month-fail" style="width:${100 - passPct}%"></span>
                                                    </span>
                                                    <span class="mobile-display-month-count">${row.total}</span>
                                                </div>
                                            `;
                                        }).join('') : `<p class="mobile-dashboard-detail-muted">No monthly calibration data available.</p>`}
                                    </div>
                                </div>

                                <div class="mobile-display-native-panel" data-mobile-display-panel="runtime">
                                    <div class="mobile-display-runtime-hero">
                                        <div class="mobile-display-runtime-big">${escapeHtml(String(running.latestReported || '0 h'))}</div>
                                        <p class="mobile-dashboard-detail-label">Latest Reported Runtime</p>
                                    </div>
                                    <div class="mobile-dashboard-mini-metrics">
                                        ${[
                                            { label: 'Peak', value: running.peakReported || '-' },
                                            { label: 'Entries', value: String(running.recordCount ?? 0) },
                                            { label: 'Last report', value: formatCompactDate(running.lastReportedAt || '') || running.lastReportedAt || '-' },
                                            { label: 'Last sync', value: formatCompactDate(running.lastSyncUpdate || '') || running.lastSyncUpdate || '-' },
                                        ].map((item) => `
                                            <div class="mobile-dashboard-mini-metric">
                                                <strong>${escapeHtml(item.value)}</strong>
                                                <span>${escapeHtml(item.label)}</span>
                                            </div>
                                        `).join('')}
                                    </div>
                                    <p class="section-label"><i data-lucide="clock" class="h-3 w-3"></i>Sync Info</p>
                                    ${renderSpecGrid([
                                        { label: 'Tracking Window', value: running.trackingWindow || '-', full: true },
                                        { label: 'Purchase Date', value: payload.purchaseDate || '-' },
                                        { label: 'Replacement', value: payload.expectedReplacementDate || '-' },
                                        { label: 'Initial Value', value: payload.initialValue || '-' },
                                        { label: 'Expected Value', value: payload.expectedValue || '-' },
                                        { label: 'Annual Straight Line', value: payload.annualStraightLine || '-' },
                                        { label: 'Monthly Straight Line', value: payload.monthlyStraightLine || '-' },
                                        { label: 'Current Value', value: payload.currentValue || '-', full: true },
                                    ])}
                                </div>

                                <footer class="mobile-dashboard-detail-footer">
                                    <button type="button" class="secondary-action" data-dashboard-display-tab="investigation" data-dashboard-display-id="${Number(payload.id || 0)}"><i data-lucide="arrow-left"></i><span>Back</span></button>
                                    <button type="button" class="primary-action" data-dashboard-display-tab="history" data-dashboard-display-id="${Number(payload.id || 0)}"><i data-lucide="history"></i><span>History</span></button>
                                </footer>
                            </section>
                        `;
                    };
                    /*
                                        </div>
                                    `).join('')}
                                </div>
                            </section>

                            <section class="mobile-display-health-card">
                                <div class="mobile-display-health-row">
                                    <div>
                                        <p class="mobile-dashboard-detail-kicker">Current Device Health</p>
                                        <p class="mobile-display-health-title">${escapeHtml(payload.statusLabel || 'Display')}</p>
                                    </div>
                                    <span class="mobile-dashboard-detail-status">${escapeHtml(payload.statusTone === 'success' ? 'OK' : 'Not OK')}</span>
                                </div>
                                <p class="mobile-dashboard-detail-muted mt-3">${escapeHtml(payload.statusSummary || '-')}</p>
                                <div class="mobile-dashboard-kv-list">
                                    <div class="mobile-dashboard-kv-row">
                                        <span class="mobile-dashboard-kv-label">Connection</span>
                                        <span class="mobile-dashboard-kv-value">${escapeHtml(payload.connectedLabel || '-')}</span>
                                    </div>
                                    <div class="mobile-dashboard-kv-row">
                                        <span class="mobile-dashboard-kv-label">Last sync</span>
                                        <span class="mobile-dashboard-kv-value">${escapeHtml(formatCompactDate(payload.lastSync || '') || payload.lastSync || '-')}</span>
                                    </div>
                                    <div class="mobile-dashboard-kv-row">
                                        <span class="mobile-dashboard-kv-label">Latest alert</span>
                                        <span class="mobile-dashboard-kv-value">${escapeHtml(payload.latestError || '-')}</span>
                                    </div>
                                </div>
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <p class="mobile-dashboard-detail-kicker">Performance trend</p>
                                <h4 class="mobile-dashboard-detail-health-title">Recent calibration history</h4>
                                ${renderTrend()}
                                <div class="mobile-dashboard-mini-metrics">
                                    ${[
                                        { label: 'Pass rate', value: `${performance.passRate ?? 0}%` },
                                        { label: 'Total', value: String(performance.total ?? 0) },
                                        { label: 'Passed', value: String(performance.passed ?? 0) },
                                        { label: 'Failed', value: String(performance.failed ?? 0) },
                                    ].map((item) => `
                                        <div class="mobile-dashboard-mini-metric">
                                            <strong>${escapeHtml(item.value)}</strong>
                                            <span>${escapeHtml(item.label)}</span>
                                        </div>
                                    `).join('')}
                                </div>
                                ${latestEvaluation ? `<p class="mobile-dashboard-detail-muted mt-3">Latest evaluation: ${escapeHtml(latestEvaluation.name || '-')} · ${escapeHtml(latestEvaluation.performedAt || '-')}</p>` : ''}
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <p class="mobile-dashboard-detail-kicker">Technical summary</p>
                                ${renderKvList(technicalSummary)}
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <p class="mobile-dashboard-detail-kicker">Calibration options</p>
                                ${renderKvList(calibrationOptions)}
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <p class="mobile-dashboard-detail-kicker">Running hours</p>
                                ${renderKvList([
                                    { label: 'Latest', value: running.latestReported || '-' },
                                    { label: 'Peak', value: running.peakReported || '-' },
                                    { label: 'Records', value: String(running.recordCount ?? 0) },
                                    { label: 'Last report', value: formatCompactDate(running.lastReportedAt || '') || running.lastReportedAt || '-' },
                                    { label: 'Last sync update', value: formatCompactDate(running.lastSyncUpdate || '') || running.lastSyncUpdate || '-' },
                                    { label: 'Tracking window', value: running.trackingWindow || '-' },
                                ])}
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <p class="mobile-dashboard-detail-kicker">Financial lifecycle</p>
                                ${renderKvList(finance)}
                            </section>

                            <footer class="mobile-dashboard-detail-footer">
                                <button type="button" class="secondary-action" data-dashboard-display-tab="investigation" data-dashboard-display-id="${Number(payload.id || 0)}"><i data-lucide="arrow-left"></i><span>Back</span></button>
                                <button type="button" class="primary-action" data-dashboard-display-tab="history" data-dashboard-display-id="${Number(payload.id || 0)}"><i data-lucide="history"></i><span>History</span></button>
                            </footer>
                        `;
                    };

                    */
                    const renderDisplayHistory = (payload) => {
                        activeDisplayPayload = payload || null;
                        const history = payload?.history || {};
                        const recent = Array.isArray(history.recent) ? history.recent : [];
                        const unresolved = Array.isArray(history.unresolved) ? history.unresolved : [];

                        return `
                            <section class="mobile-display-history-shell">
                            <template>
                            <section class="mobile-display-config-hero">
                                <span class="mobile-display-config-mark"><i data-lucide="history" class="h-5 w-5"></i></span>
                                <p class="mobile-dashboard-detail-kicker">Display settings configuration</p>
                                <h3 class="mobile-dashboard-detail-name">${escapeHtml(payload.name || 'Display history')}</h3>
                                <p class="mobile-dashboard-detail-scope">${escapeHtml(history.total ?? 0)} total runs · ${escapeHtml(history.passRate ?? 0)}% pass rate</p>
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <div class="mobile-display-tabs">
                                    <button type="button" class="mobile-display-tab" data-dashboard-display-tab="overview" data-dashboard-display-id="${Number(payload.id || 0)}">Overview</button>
                                    <button type="button" class="mobile-display-tab active" data-dashboard-display-tab="history" data-dashboard-display-id="${Number(payload.id || 0)}">History</button>
                                </div>
                            </section>

                            </template>
                            <section class="mobile-display-history-summary">
                                ${[
                                    { label: 'Passed', value: String(history.passed ?? 0) },
                                    { label: 'Failed', value: String(history.failed ?? 0) },
                                    { label: 'Pass rate', value: `${history.passRate ?? 0}%` },
                                    { label: 'Period', value: history.period || 'all' },
                                ].map((item) => `
                                    <div class="mobile-display-history-stat">
                                        <strong>${escapeHtml(item.value)}</strong>
                                        <span>${escapeHtml(item.label)}</span>
                                    </div>
                                `).join('')}
                            </section>

                            <section class="mobile-display-history-panel">
                                <p class="mobile-dashboard-detail-kicker">Recent results</p>
                                <div class="mobile-dashboard-detail-list">
                                    ${recent.length ? recent.slice(0, 12).map((item) => `
                                        <button type="button" class="mobile-dashboard-detail-list-item" data-dashboard-history="${Number(item.id || 0)}" data-dashboard-history-name="${escapeHtml(item.name || 'Report summary')}">
                                            <span class="min-w-0">
                                                <strong>${escapeHtml(item.name || '-')}</strong>
                                                <span>${escapeHtml(item.performedAt || '-')}</span>
                                            </span>
                                            <span class="mobile-dashboard-detail-status">${escapeHtml(item.resultLabel || '-')}</span>
                                        </button>
                                    `).join('') : `<p class="mobile-dashboard-detail-muted">No recent history is available.</p>`}
                                </div>
                            </section>

                            <section class="mobile-display-history-panel">
                                <p class="mobile-dashboard-detail-kicker">Unresolved failed tasks</p>
                                <div class="mobile-dashboard-detail-list">
                                    ${unresolved.length ? unresolved.slice(0, 6).map((item) => `
                                        <button type="button" class="mobile-dashboard-detail-list-item" data-dashboard-history="${Number(item.historyId || 0)}" data-dashboard-history-name="${escapeHtml(item.title || 'Report summary')}">
                                            <span class="min-w-0">
                                                <strong>${escapeHtml(item.title || '-')}</strong>
                                                <span>${escapeHtml(item.performedAt || '-')}</span>
                                            </span>
                                            <span class="mobile-dashboard-detail-status">Open</span>
                                        </button>
                                    `).join('') : `<p class="mobile-dashboard-detail-muted">No unresolved failed tasks for this display.</p>`}
                                </div>
                            </section>

                            <footer class="mobile-dashboard-detail-footer">
                                <button type="button" class="secondary-action" data-dashboard-display-tab="investigation" data-dashboard-display-id="${Number(payload.id || 0)}"><i data-lucide="arrow-left"></i><span>Back</span></button>
                                <button type="button" class="primary-action" data-dashboard-display-tab="overview" data-dashboard-display-id="${Number(payload.id || 0)}"><i data-lucide="external-link"></i><span>Display</span></button>
                            </footer>
                            </section>
                        `;
                    };

                    const closeDisplayDetail = () => {
                        if (!detailShell) {
                            return;
                        }

                        detailShell.classList.remove('open');
                        detailShell.setAttribute('aria-hidden', 'true');
                        unlockDashboardScroll();
                        restoreAppbar();
                    };

                    const openDisplayDetail = async (displayId, displayName = 'Display detail') => {
                        if (!detailShell || !detailBody || !detailTitle || !detailStatus || !displayId) {
                            return;
                        }

                        if (viewAllShell?.classList.contains('open')) {
                            closeViewAll();
                        }

                        detailTitle.textContent = displayName || 'Display detail';
                        detailStatus.textContent = '...';
                        detailBody.innerHTML = skeletonMarkup(2, 'alert');
                        detailShell.setAttribute('aria-hidden', 'false');
                        detailShell.classList.add('open');

                        const appbarBottom = document.getElementById('mobile-appbar-shell')?.getBoundingClientRect().bottom || 64;
                        detailShell.style.setProperty('--mobile-dashboard-overlay-top', `${Math.max(16, appbarBottom + 6)}px`);

                        lockDashboardScroll();
                        activateViewAllAppbar({ title: displayName || 'Display detail' }, closeDisplayDetail);

                        try {
                            const payload = await window.Perfectlum.request(`/api/display-modal/${Number(displayId || 0)}`);
                            displayPayloadCache.set(String(Number(displayId || 0)), payload || {});
                            detailTitle.textContent = payload?.name || displayName || 'Display detail';
                            detailStatus.textContent = payload?.statusTone === 'success' ? 'OK' : 'Not OK';
                            detailBody.innerHTML = renderDisplayDetail(payload || {});
                            if (window.lucide) {
                                window.lucide.createIcons();
                            }
                        } catch (error) {
                            detailStatus.textContent = 'Error';
                            detailBody.innerHTML = emptyState('Unable to load display detail.');
                        }
                    };

                    const getDisplayPayload = async (displayId) => {
                        const key = String(Number(displayId || 0));
                        if (!key || key === '0') {
                            return activeDisplayPayload || null;
                        }

                        if (displayPayloadCache.has(key)) {
                            return displayPayloadCache.get(key);
                        }

                        const payload = await window.Perfectlum.request(`/api/display-modal/${Number(displayId || 0)}`);
                        displayPayloadCache.set(key, payload || {});
                        return payload || {};
                    };

                    const openDisplayTab = async (tab, displayId) => {
                        if (!detailShell || !detailBody || !detailTitle || !detailStatus) {
                            return;
                        }

                        const payload = await getDisplayPayload(displayId || activeDisplayPayload?.id);
                        if (!payload) {
                            return;
                        }

                        detailTitle.textContent = payload.name || 'Display detail';
                        detailStatus.textContent = tab === 'history'
                            ? 'History'
                            : (tab === 'overview' ? 'Display' : (payload.statusTone === 'success' ? 'OK' : 'Not OK'));

                        if (tab === 'overview') {
                            detailBody.innerHTML = renderDisplayOverview(payload);
                        } else if (tab === 'history') {
                            detailBody.innerHTML = renderDisplayHistory(payload);
                        } else {
                            detailBody.innerHTML = renderDisplayDetail(payload);
                        }

                        if (window.lucide) {
                            window.lucide.createIcons();
                        }

                        detailBody.scrollTop = 0;
                    };

                    const reportBadgeClass = (tone) => tone === 'success' ? 'success' : (tone === 'danger' ? 'danger' : '');
                    const renderReportAnswer = (answer, tone) => `<span class="mobile-dashboard-report-answer ${tone === 'danger' ? 'fail' : ''}">${escapeHtml(answer || '-')}</span>`;
                    const renderHistorySummary = (payload) => {
                        const display = payload?.display || {};
                        const info = [
                            { label: 'Facility', value: display.facility || '-' },
                            { label: 'Workgroup', value: display.workgroup || '-' },
                            { label: 'Workstation', value: display.workstation || '-' },
                            { label: 'Display', value: display.display || '-' },
                            { label: 'Performed at', value: payload.performedAt || '-' },
                            { label: 'Result', value: payload.resultLabel || '-' },
                        ];
                        const sections = Array.isArray(payload?.sections) ? payload.sections : [];
                        const responses = sections.flatMap((section) => {
                            const scores = Array.isArray(section?.scores) ? section.scores.map((score) => ({
                                section: section?.name || 'Detailed responses',
                                label: score?.name || '-',
                                answer: score?.statusLabel || score?.measured || '-',
                                tone: score?.statusTone || 'neutral',
                            })) : [];
                            const questions = Array.isArray(section?.questions) ? section.questions.map((question) => ({
                                section: section?.name || 'Detailed responses',
                                label: question?.text || '-',
                                answer: question?.answer || '-',
                                tone: question?.tone || 'neutral',
                            })) : [];
                            return scores.concat(questions);
                        });
                        const firstSectionName = sections?.[0]?.name || 'Detailed responses';

                        return `
                            <section class="mobile-dashboard-detail-hero">
                                <p class="mobile-dashboard-detail-kicker">Report summary</p>
                                <h3 class="mobile-dashboard-detail-name">${escapeHtml(payload.name || 'Report summary')}</h3>
                                <p class="mobile-dashboard-detail-scope">${escapeHtml(payload.performedAt || '-')} · ${escapeHtml(display.display || '-')}</p>
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <div class="mobile-dashboard-report-intro">
                                    <span class="mobile-dashboard-report-badge ${reportBadgeClass(payload.resultTone)}">${escapeHtml(payload.resultLabel || 'Unknown')}</span>
                                    <p class="mobile-dashboard-detail-muted">Detailed summary for the selected task execution.</p>
                                </div>
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <div class="mobile-dashboard-detail-scope-grid">
                                    ${info.map((item) => `
                                        <div>
                                            <p class="mobile-dashboard-detail-label">${escapeHtml(item.label)}</p>
                                            <p class="mobile-dashboard-detail-value">${escapeHtml(item.value)}</p>
                                        </div>
                                    `).join('')}
                                </div>
                            </section>

                            <section class="mobile-dashboard-detail-panel">
                                <p class="mobile-dashboard-detail-kicker">Detailed responses</p>
                                <h4 class="mobile-dashboard-detail-health-title">${escapeHtml(firstSectionName)}</h4>
                                <div class="mt-3">
                                    ${responses.length ? responses.slice(0, 12).map((item) => `
                                        <div class="mobile-dashboard-report-response">
                                            <span>${escapeHtml(item.label || '-')}</span>
                                            ${renderReportAnswer(item.answer || '-', item.tone || 'neutral')}
                                        </div>
                                    `).join('') : `<p class="mobile-dashboard-detail-muted">No structured summary is available for this history record.</p>`}
                                </div>
                            </section>

                            <footer class="mobile-dashboard-detail-footer">
                                ${payload.printUrl ? `<a class="primary-action" href="${payload.printUrl}"><i data-lucide="printer"></i><span>Preview</span></a>` : `<button type="button" class="primary-action"><i data-lucide="printer"></i><span>Preview</span></button>`}
                                ${payload.printUrl ? `<a class="secondary-action" href="${payload.printUrl}${String(payload.printUrl).includes('?') ? '&' : '?'}download=1"><i data-lucide="download"></i><span>Download</span></a>` : `<button type="button" class="secondary-action"><i data-lucide="download"></i><span>Download</span></button>`}
                            </footer>
                        `;
                    };

                    const closeHistorySummary = () => {
                        if (!historyShell) {
                            return;
                        }

                        historyShell.classList.remove('open');
                        historyShell.setAttribute('aria-hidden', 'true');
                        unlockDashboardScroll();
                        restoreAppbar();
                    };

                    const openHistorySummary = async (historyId, historyName = 'Report summary') => {
                        if (!historyShell || !historyBody || !historyTitle || !historyStatus || !historyId) {
                            return;
                        }

                        if (viewAllShell?.classList.contains('open')) {
                            closeViewAll();
                        }

                        historyTitle.textContent = historyName || 'Report summary';
                        historyStatus.textContent = '...';
                        historyBody.innerHTML = skeletonMarkup(2, 'run');
                        historyShell.setAttribute('aria-hidden', 'false');
                        historyShell.classList.add('open');

                        const appbarBottom = document.getElementById('mobile-appbar-shell')?.getBoundingClientRect().bottom || 64;
                        historyShell.style.setProperty('--mobile-dashboard-overlay-top', `${Math.max(16, appbarBottom + 6)}px`);

                        lockDashboardScroll();
                        activateViewAllAppbar({ title: historyName || 'Report summary' }, closeHistorySummary);

                        try {
                            const payload = await window.Perfectlum.request(`/api/history-modal/${Number(historyId || 0)}`);
                            historyTitle.textContent = payload?.display?.display || payload?.name || historyName || 'Report summary';
                            historyStatus.textContent = payload?.resultLabel || 'Result';
                            historyBody.innerHTML = renderHistorySummary(payload || {});
                            if (window.lucide) {
                                window.lucide.createIcons();
                            }
                        } catch (error) {
                            historyStatus.textContent = 'Error';
                            historyBody.innerHTML = emptyState('Unable to load report summary.');
                        }
                    };

                    const loadDashboardSections = async ({ force = false, eagerAll = false } = {}) => {
                        Object.keys(sectionDefs).forEach((key) => {
                            if (force) {
                                sectionDefs[key].loaded = false;
                            }
                            renderSkeleton(key);
                        });

                        await Promise.all([
                            loadSection('failed', { force }),
                            loadSection('latest', { force }),
                        ]);

                        if (eagerAll) {
                            await Promise.all([
                                loadSection('pastIssue', { force }),
                                loadSection('due', { force }),
                            ]);
                            return;
                        }

                        setupLazySections();
                    };

                    window.refreshMobileDashboard = () => loadDashboardSections({ force: true, eagerAll: true });
                    const dashboardOpenHandler = (event) => {
                        const trigger = event.target.closest('[data-dashboard-open]');
                        if (!trigger) {
                            return;
                        }

                        event.preventDefault();
                        event.stopPropagation();
                        openViewAll(trigger.dataset.dashboardOpen);
                    };

                    const dashboardOpenKeyHandler = (event) => {
                        if (event.key !== 'Enter' && event.key !== ' ') {
                            return;
                        }

                        const trigger = event.target.closest('[data-dashboard-open]');
                        if (!trigger) {
                            return;
                        }

                        event.preventDefault();
                        openViewAll(trigger.dataset.dashboardOpen);
                    };

                    const dashboardDetailHandler = (event) => {
                        const trigger = event.target.closest('[data-dashboard-detail]');
                        if (!trigger) {
                            return;
                        }

                        event.preventDefault();
                        event.stopPropagation();
                        openDisplayDetail(trigger.dataset.dashboardDetail, trigger.dataset.dashboardDetailName || 'Display detail');
                    };

                    const dashboardDetailKeyHandler = (event) => {
                        if (event.key !== 'Enter' && event.key !== ' ') {
                            return;
                        }

                        const trigger = event.target.closest('[data-dashboard-detail]');
                        if (!trigger) {
                            return;
                        }

                        event.preventDefault();
                        openDisplayDetail(trigger.dataset.dashboardDetail, trigger.dataset.dashboardDetailName || 'Display detail');
                    };

                    const dashboardHistoryHandler = (event) => {
                        const trigger = event.target.closest('[data-dashboard-history]');
                        if (!trigger) {
                            return;
                        }

                        event.preventDefault();
                        event.stopPropagation();
                        openHistorySummary(trigger.dataset.dashboardHistory, trigger.dataset.dashboardHistoryName || 'Report summary');
                    };

                    const dashboardHistoryKeyHandler = (event) => {
                        if (event.key !== 'Enter' && event.key !== ' ') {
                            return;
                        }

                        const trigger = event.target.closest('[data-dashboard-history]');
                        if (!trigger) {
                            return;
                        }

                        event.preventDefault();
                        openHistorySummary(trigger.dataset.dashboardHistory, trigger.dataset.dashboardHistoryName || 'Report summary');
                    };

                    const mobileDisplayInnerTabHandler = (event) => {
                        const trigger = event.target.closest('[data-mobile-display-inner-tab]');
                        if (!trigger) {
                            return;
                        }

                        const root = trigger.closest('[data-mobile-display-tabs-root]');
                        if (!root) {
                            return;
                        }

                        event.preventDefault();
                        event.stopPropagation();
                        const tab = trigger.dataset.mobileDisplayInnerTab || 'overview';
                        root.querySelectorAll('[data-mobile-display-inner-tab]').forEach((button) => {
                            const isActive = button.dataset.mobileDisplayInnerTab === tab;
                            button.classList.toggle('active', isActive);
                            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
                        });
                        root.querySelectorAll('[data-mobile-display-panel]').forEach((panel) => {
                            panel.classList.toggle('active', panel.dataset.mobileDisplayPanel === tab);
                        });
                        if (detailBody) {
                            detailBody.scrollTo({ top: 0, behavior: 'smooth' });
                        }
                        if (window.lucide) {
                            window.lucide.createIcons();
                        }
                    };

                    const dashboardDisplayTabHandler = (event) => {
                        const trigger = event.target.closest('[data-dashboard-display-tab]');
                        if (!trigger) {
                            return;
                        }

                        event.preventDefault();
                        event.stopPropagation();
                        openDisplayTab(trigger.dataset.dashboardDisplayTab || 'investigation', trigger.dataset.dashboardDisplayId || activeDisplayPayload?.id);
                    };

                    document.addEventListener('click', mobileDisplayInnerTabHandler);
                    document.addEventListener('click', dashboardDisplayTabHandler);
                    document.addEventListener('click', dashboardHistoryHandler);
                    document.addEventListener('keydown', dashboardHistoryKeyHandler);
                    document.addEventListener('click', dashboardDetailHandler);
                    document.addEventListener('keydown', dashboardDetailKeyHandler);
                    document.addEventListener('click', dashboardOpenHandler);
                    document.addEventListener('keydown', dashboardOpenKeyHandler);

                    document.querySelectorAll('[data-dashboard-close]').forEach((button) => {
                        button.addEventListener('click', closeViewAll);
                    });

                    document.querySelectorAll('[data-dashboard-detail-close]').forEach((button) => {
                        button.addEventListener('click', closeDisplayDetail);
                    });

                    document.querySelectorAll('[data-dashboard-history-close]').forEach((button) => {
                        button.addEventListener('click', closeHistorySummary);
                    });

                    if (viewAllBody) {
                        viewAllBody.addEventListener('scroll', maybeAutoLoadViewAll, { passive: true });
                    }

                    lucide.createIcons();
                    loadDashboardSections();
                    return () => {
                        if (sectionObserver) {
                            sectionObserver.disconnect();
                        }
                        if (viewAllBody) {
                            viewAllBody.removeEventListener('scroll', maybeAutoLoadViewAll);
                        }
                        document.removeEventListener('click', dashboardOpenHandler);
                        document.removeEventListener('keydown', dashboardOpenKeyHandler);
                        document.removeEventListener('click', dashboardDetailHandler);
                        document.removeEventListener('keydown', dashboardDetailKeyHandler);
                        document.removeEventListener('click', dashboardHistoryHandler);
                        document.removeEventListener('keydown', dashboardHistoryKeyHandler);
                        document.removeEventListener('click', mobileDisplayInnerTabHandler);
                        document.removeEventListener('click', dashboardDisplayTabHandler);
                        closeViewAll();
                        closeDisplayDetail();
                        closeHistorySummary();
                        delete window.refreshMobileDashboard;
                    };
                });

                if (window.Perfectlum?.mountMobilePage) {
                    boot();
                    return;
                }

                (window.__perfectlumPageBoot = window.__perfectlumPageBoot || []).push(boot);
            })();
        </script>
    @endpush
@endsection
