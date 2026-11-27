@extends('mobile.layouts.app')

@php
    $facilityRows = collect($facilityRows ?? []);
    $facilitySummary = $facilitySummary ?? [
        'scopeLabel' => 'Visible scope',
        'facilities' => 0,
        'workgroups' => 0,
        'workstations' => 0,
        'displays' => 0,
    ];
    $canCreateFacility = (bool) ($canCreateFacility ?? false);
    $mobileTimezoneOptions = collect(timezone_identifiers_list())->map(function ($timezone) {
        return [
            'value' => $timezone,
            'label' => str_replace('_', ' ', $timezone),
        ];
    })->values()->all();
@endphp

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/js/intlTelInput.min.js"></script>
    <style>
        #mobile-main-content {
            padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
            background:
                radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
                linear-gradient(180deg, #f9fbfd 0%, #f1f5f9 44%, #f8fafc 100%) !important;
        }

        .mobile-facilities-screen {
            display: grid;
            gap: 0.64rem;
            min-height: calc(100vh - 5rem);
            padding: max(1.1rem, env(safe-area-inset-top)) 20px 1rem;
        }

        .mobile-facilities-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .mobile-facilities-top h1 {
            margin: 0;
            font-size: var(--type-page);
            font-weight: var(--type-weight-strong);
            line-height: 1;
            letter-spacing: -0.06em;
            color: #111827;
        }

        .mobile-facilities-header-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .mobile-facilities-header-btn {
            position: relative;
            display: inline-flex;
            width: 2.65rem;
            height: 2.65rem;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(203,213,225,0.74);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.94);
            color: #475569;
            box-shadow: 0 8px 22px rgba(15,23,42,0.06);
        }

        .mobile-facilities-header-btn .notif-dot {
            position: absolute;
            top: 0.52rem;
            right: 0.5rem;
            width: 0.42rem;
            height: 0.42rem;
            border: 1.5px solid #fff;
            border-radius: 999px;
            background: #e11d48;
        }

        .mobile-facilities-stack {
            display: grid;
            gap: 0.54rem;
        }

        .mobile-facilities-card {
            overflow: hidden;
            border: 1px solid rgba(203,213,225,0.72);
            border-radius: 0.82rem;
            background: rgba(255,255,255,0.94);
            box-shadow: 0 8px 20px rgba(15,23,42,0.035);
        }

        .mobile-facilities-search {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.5rem;
            align-items: center;
        }

        .mobile-facilities-searchbox {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            min-height: 2.72rem;
            border: 1px solid rgba(203,213,225,0.74);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0 0.72rem;
            color: #64748b;
            box-shadow: 0 8px 20px rgba(15,23,42,0.035);
        }

        .mobile-facilities-searchbox input {
            min-width: 0;
            width: 100%;
            border: 0;
            outline: 0;
            background: transparent;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-facilities-add {
            display: inline-flex;
            width: 2.72rem;
            height: 2.72rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.78rem;
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            color: #fff;
            box-shadow: 0 12px 28px rgba(14,165,233,0.22);
        }

        .mobile-facilities-filters {
            display: flex;
            gap: 0.42rem;
            overflow-x: auto;
            padding: 0.04rem 0 0.12rem;
            scrollbar-width: none;
        }

        .mobile-facilities-filters::-webkit-scrollbar {
            display: none;
        }

        .mobile-facilities-filter {
            flex: 0 0 auto;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 999px;
            background: rgba(255,255,255,0.9);
            padding: 0.42rem 0.7rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
        }

        .mobile-facilities-filter.is-active {
            border-color: rgba(2,132,199,0.34);
            background: rgba(2,132,199,0.09);
            color: #0284c7;
        }

        .mobile-facilities-hero {
            padding: 0.72rem;
            background:
                radial-gradient(circle at 100% 0%, rgba(2,132,199,0.1), transparent 38%),
                linear-gradient(180deg, #ffffff, #f8fafc);
        }

        .mobile-facilities-kicker {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-facilities-scope {
            margin-top: 0.18rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.04em;
            color: #111827;
        }

        .mobile-facilities-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1px;
            margin-top: 0.66rem;
            overflow: hidden;
            border: 1px solid rgba(226,232,240,0.94);
            border-radius: 0.68rem;
            background: rgba(226,232,240,0.94);
        }

        .mobile-facilities-summary-cell {
            min-width: 0;
            background: rgba(255,255,255,0.9);
            padding: 0.54rem 0.42rem;
        }

        .mobile-facilities-summary-cell strong {
            display: block;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
        }

        .mobile-facilities-summary-cell span {
            display: block;
            margin-top: 0.12rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-facilities-section-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            padding: 0.22rem 0.1rem 0.08rem;
        }

        .mobile-facilities-section-title h2 {
            margin: 0;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.06em;
            color: #111827;
        }

        .mobile-facilities-section-title span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facilities-list {
            display: grid;
            gap: 0.5rem;
        }

        .mobile-facility-row {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            gap: 0.62rem;
            align-items: start;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0.62rem 0.68rem;
            box-shadow: 0 8px 20px rgba(15,23,42,0.035);
        }

        .mobile-facility-icon {
            display: inline-flex;
            width: 2.28rem;
            height: 2.28rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.64rem;
            background: rgba(2,132,199,0.08);
            color: #0284c7;
        }

        .mobile-facility-name,
        .mobile-facility-meta {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-facility-name {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-facility-meta {
            margin-top: 0.12rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-counts {
            display: block;
            margin-top: 0.42rem;
            border-top: 1px solid rgba(203,213,225,0.74);
            padding-top: 0.34rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #94a3b8;
        }

        .mobile-facility-counts strong {
            color: #64748b;
            font-weight: var(--type-weight-strong);
        }

        .mobile-facilities-empty {
            padding: 1rem;
            text-align: center;
            color: #64748b;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-facility-issue-actions {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.34rem;
            margin-top: 0.4rem;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .mobile-facility-issue-actions::-webkit-scrollbar {
            display: none;
        }

        .mobile-facility-issue-button {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            padding: 0.28rem 0.56rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .mobile-facility-issue-button.failed {
            background: rgba(244,63,94,0.09);
            color: #e11d48;
        }

        .mobile-facility-issue-button.past_issue {
            background: rgba(245,158,11,0.12);
            color: #b45309;
        }

        .mobile-facility-name-button {
            display: block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            text-align: left;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-facility-skeleton {
            min-height: 5.7rem;
            border-radius: 0.78rem;
            background: linear-gradient(90deg, rgba(255,255,255,0.82), rgba(226,232,240,0.82), rgba(255,255,255,0.82));
            background-size: 220% 100%;
            animation: mobileFacilitiesShimmer 1.15s linear infinite;
        }

        @keyframes mobileFacilitiesShimmer {
            to { background-position: -220% 0; }
        }

        .mobile-facilities-loader {
            display: none;
            justify-content: center;
            padding: 0.7rem 0 0.3rem;
            color: #94a3b8;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-facilities-loader.is-visible {
            display: flex;
        }

        .mobile-facility-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 9800;
            visibility: hidden;
            opacity: 0;
            background: rgba(15,23,42,0.38);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            pointer-events: none;
            transition: opacity 260ms ease, visibility 260ms ease;
        }

        .mobile-facility-modal-overlay.is-open {
            visibility: visible;
            opacity: 1;
            pointer-events: auto;
        }

        .mobile-facility-modal-overlay.is-picker-top {
            z-index: 9900;
        }

        .mobile-facility-modal-overlay.is-picker-top .mobile-facility-modal {
            z-index: 9901;
        }

        .mobile-facility-modal {
            position: fixed;
            left: 50%;
            right: auto;
            bottom: 0;
            z-index: 9801;
            width: min(100vw, 440px);
            height: min(78dvh, 680px);
            max-height: 84dvh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            border-radius: 1.05rem 1.05rem 0 0;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            box-shadow: 0 -22px 60px rgba(15,23,42,0.18);
            opacity: 0.98;
            transform: translate3d(-50%, 105%, 0);
            transition: transform 360ms cubic-bezier(0.32, 0.72, 0, 1), opacity 220ms ease;
            will-change: transform;
        }

        .mobile-facility-modal-overlay.is-open .mobile-facility-modal {
            opacity: 1;
            transform: translate3d(-50%, 0, 0);
        }

        .mobile-facility-modal-overlay.is-compact .mobile-facility-modal {
            height: min(62dvh, 520px);
        }

        .mobile-facility-modal-handle {
            width: 2.4rem;
            height: 0.24rem;
            margin: 0.64rem auto 0.48rem;
            border-radius: 999px;
            background: #cbd5e1;
        }

        .mobile-facility-modal-header {
            position: sticky;
            top: 0;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(226,232,240,0.9);
            background: rgba(255,255,255,0.96);
            padding: 0.16rem 1rem 0.66rem;
        }

        .mobile-facility-modal-header h2 {
            margin: 0;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-facility-form {
            display: grid;
            gap: 0.62rem;
            padding: 0.86rem 1.1rem calc(1.2rem + env(safe-area-inset-bottom));
        }

        .mobile-facility-edit-form {
            min-height: calc(78dvh - 7.6rem);
            grid-template-rows: repeat(4, max-content) 1fr;
            padding: 0.1rem 0 0;
        }

        .mobile-workgroup-edit-form {
            display: grid;
            gap: 0.72rem;
            min-height: calc(78dvh - 7.6rem);
            grid-template-rows: repeat(4, max-content) 1fr;
            padding-bottom: 0;
            animation: mobileFacilityEditIn 240ms cubic-bezier(0.2,0.8,0.2,1);
        }

        @keyframes mobileFacilityEditIn {
            from { opacity: 0; transform: translateY(10px) scale(0.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .mobile-facility-field {
            display: grid;
            gap: 0.28rem;
        }

        .mobile-workgroup-field {
            display: grid;
            gap: 0.36rem;
        }

        .mobile-facility-field span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-workgroup-field span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.01em;
            color: #64748b;
        }

        .mobile-facility-field input,
        .mobile-facility-field textarea,
        .mobile-facility-picker-button,
        .mobile-workgroup-field input,
        .mobile-workgroup-picker-button {
            width: 100%;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.72rem;
            background: #fff;
            padding: 0.68rem 0.78rem;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
            outline: 0;
        }

        .mobile-workgroup-field input,
        .mobile-workgroup-picker-button {
            height: 2.72rem;
            border-radius: 0.78rem;
            padding: 0 0.82rem;
            font-size: var(--type-small) !important;
            font-weight: var(--type-weight-strong) !important;
        }

        .mobile-facility-picker-button {
            min-height: 2.82rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.72rem;
            text-align: left;
        }

        .mobile-workgroup-picker-button {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            text-align: left;
        }

        .mobile-workgroup-picker-button span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-workgroup-phone {
            display: grid;
            grid-template-columns: 6.15rem minmax(0,1fr);
            overflow: hidden;
            height: 2.72rem;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.78rem;
            background: #fff;
        }

        .mobile-workgroup-phone input {
            height: 100%;
            border: 0;
            border-radius: 0;
            box-shadow: none;
            padding-left: 0.92rem;
        }

        .mobile-workgroup-phone-code {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            border-right: 1px solid rgba(203,213,225,0.82);
            background: #f8fafc;
            padding: 0 0.5rem;
            color: #111827;
        }

        .mobile-workgroup-phone-code span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #111827;
        }

        .mobile-facility-picker-button span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
            letter-spacing: -0.01em;
            text-transform: none;
        }

        .mobile-facility-picker-button i {
            flex-shrink: 0;
            color: #64748b;
        }

        .mobile-facility-field textarea {
            min-height: 4.2rem;
            resize: vertical;
        }

        .mobile-facility-submit {
            min-height: 2.8rem;
            border-radius: 0.78rem;
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            color: #fff;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        .mobile-facility-edit-footer {
            position: fixed;
            left: 50%;
            bottom: 0;
            z-index: 5;
            width: min(100vw, 440px);
            transform: translateX(-50%);
            display: grid;
            grid-template-columns: minmax(0, 0.86fr) minmax(0, 1.14fr);
            gap: 0.58rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            background: rgba(255,255,255,0.96);
            padding: 0.72rem 1rem calc(0.72rem + env(safe-area-inset-bottom));
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .mobile-workgroup-edit-footer {
            position: fixed;
            left: 50%;
            bottom: 0;
            z-index: 5;
            width: min(100vw, 440px);
            transform: translateX(-50%);
            display: grid;
            grid-template-columns: minmax(0, 0.86fr) minmax(0, 1.14fr);
            gap: 0.58rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            background: rgba(255,255,255,0.96);
            padding: 0.72rem 1rem calc(0.72rem + env(safe-area-inset-bottom));
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .mobile-facility-edit-cancel,
        .mobile-workgroup-cancel {
            width: 100%;
            min-height: 2.8rem;
            border-radius: 0.78rem;
            background: rgba(248,250,252,0.96);
            color: #475569;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        .mobile-workgroup-submit {
            width: 100%;
            min-height: 2.82rem;
            border-radius: 0.78rem;
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            color: #fff;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        #mobileFacilityDetailModal.is-editing .mobile-facility-sheet-body {
            padding-bottom: calc(5.2rem + env(safe-area-inset-bottom));
        }

        #mobileFacilityWorkgroupModal.is-editing .mobile-facility-sheet-body {
            padding-bottom: calc(5.2rem + env(safe-area-inset-bottom));
        }

        .mobile-facility-picker-list {
            display: grid;
            gap: 0.42rem;
            margin-top: 0.64rem;
            padding-bottom: 0.72rem;
        }

        .mobile-facility-picker-item {
            width: 100%;
            min-height: 3.05rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            border: 1px solid rgba(203,213,225,0.8);
            border-radius: 0.9rem;
            background: rgba(255,255,255,0.92);
            padding: 0.62rem 0.74rem;
            text-align: left;
            color: #111827;
            box-shadow: 0 0.35rem 1rem rgba(15,23,42,0.035);
        }

        .mobile-facility-picker-item strong {
            display: block;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.025em;
            color: #111827;
        }

        .mobile-facility-picker-item span {
            display: block;
            margin-top: 0.08rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-picker-item.is-active {
            border-color: rgba(14,165,233,0.35);
            background: rgba(224,242,254,0.68);
        }

        .mobile-facility-inline-loading {
            display: none;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            border: 1px solid rgba(203,213,225,0.74);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.94);
            padding: 0.66rem 0.78rem;
            color: #64748b;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-facility-inline-loading.is-visible {
            display: flex;
        }

        .mobile-facility-spinner {
            width: 0.9rem;
            height: 0.9rem;
            border: 2px solid rgba(148,163,184,0.28);
            border-top-color: #0284c7;
            border-radius: 999px;
            animation: mobileFacilitySpin 760ms linear infinite;
        }

        @keyframes mobileFacilitySpin {
            to { transform: rotate(360deg); }
        }

        .mobile-facility-sheet-body {
            display: grid;
            gap: 0.54rem;
            align-content: start;
            grid-auto-rows: max-content;
            min-height: 0;
            flex: 1;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 0.86rem 1.1rem calc(1.2rem + env(safe-area-inset-bottom));
        }

        .mobile-facility-sheet-body.has-footer {
            padding-bottom: 0.86rem;
        }

        .mobile-facility-modal-footer {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
            border-top: 1px solid rgba(203,213,225,0.78);
            background: rgba(255,255,255,0.96);
            padding: 0.62rem 1rem max(0.7rem, env(safe-area-inset-bottom));
            box-shadow: 0 -14px 30px rgba(15,23,42,0.06);
        }

        .mobile-facility-footer-primary {
            display: inline-flex;
            min-height: 2.72rem;
            align-items: center;
            justify-content: center;
            gap: 0.48rem;
            border-radius: 0.78rem;
            background: linear-gradient(135deg, #0284c7, #0ea5e9);
            color: #fff;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            box-shadow: 0 10px 24px rgba(14,165,233,0.22);
        }

        .mobile-facility-footer-primary:disabled {
            background: #e2e8f0;
            color: #94a3b8;
            box-shadow: none;
        }

        .mobile-facility-footer-secondary,
        .mobile-facility-footer-danger {
            display: inline-flex;
            min-height: 2.72rem;
            align-items: center;
            justify-content: center;
            gap: 0.48rem;
            border-radius: 0.78rem;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        .mobile-facility-footer-secondary {
            border: 1px solid rgba(203,213,225,0.86);
            background: #fff;
            color: #475569;
        }

        .mobile-facility-footer-danger {
            border: 1px solid rgba(254,205,211,0.9);
            background: rgba(255,241,242,0.95);
            color: #e11d48;
        }

        .mobile-facility-detail-card,
        .mobile-facility-attention-card {
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0.72rem;
        }

        .mobile-facility-detail-hero {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            gap: 0.68rem;
            align-items: center;
            background:
                radial-gradient(circle at 100% 0%, rgba(2,132,199,0.1), transparent 38%),
                linear-gradient(180deg, #ffffff, #f8fafc);
        }

        .mobile-facility-detail-titlebar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
        }

        .mobile-facility-detail-actions {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 0.34rem;
            margin-left: auto;
        }

        .mobile-facility-detail-icon-action {
            display: inline-flex;
            width: 1.72rem;
            height: 1.72rem;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: #64748b;
        }

        .mobile-facility-detail-icon-action:active {
            transform: scale(0.92);
        }

        .mobile-facility-detail-icon-action.danger {
            color: #e11d48;
        }

        .mobile-facility-detail-icon {
            display: inline-flex;
            width: 2.72rem;
            height: 2.72rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.72rem;
            background: rgba(2,132,199,0.08);
            color: #0284c7;
        }

        .mobile-facility-detail-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1px;
            overflow: hidden;
            border: 1px solid rgba(226,232,240,0.92);
            border-radius: 0.68rem;
            background: rgba(226,232,240,0.92);
        }

        .mobile-facility-detail-card.mobile-facility-detail-grid {
            padding: 0;
        }

        .mobile-facility-detail-cell {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            min-width: 0;
            background: #fff;
            padding: 0.54rem 0.64rem;
        }

        .mobile-facility-detail-cell span,
        .mobile-facility-attention-kicker {
            display: inline-flex;
            flex: 0 0 auto;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-facility-detail-cell strong {
            display: block;
            min-width: 0;
            margin-top: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            text-align: right;
            color: #111827;
        }

        .mobile-facility-workgroup-row {
            display: grid;
            width: 100%;
            gap: 0.16rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding: 0.54rem 0;
            text-align: left;
            -webkit-tap-highlight-color: transparent;
        }

        button.mobile-facility-workgroup-row:active {
            opacity: 0.72;
        }

        .mobile-facility-workgroup-row:first-child {
            border-top: 0;
            padding-top: 0;
        }

        .mobile-facility-workgroup-row strong,
        .mobile-facility-attention-title {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-facility-workgroup-row span,
        .mobile-facility-attention-meta {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-workgroup-hero {
            display: grid;
            grid-template-columns: auto minmax(0,1fr);
            gap: 0.68rem;
            align-items: center;
            background:
                radial-gradient(circle at 100% 0%, rgba(14,165,233,0.12), transparent 40%),
                linear-gradient(180deg, #ffffff, #f8fbff);
        }

        .mobile-facility-workgroup-icon {
            display: inline-flex;
            width: 2.58rem;
            height: 2.58rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.72rem;
            background: rgba(14,165,233,0.1);
            color: #0284c7;
        }

        .mobile-facility-workgroup-title {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.045em;
            color: #111827;
        }

        .mobile-facility-workgroup-scope {
            display: -webkit-box;
            margin-top: 0.12rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: normal;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            line-clamp: 2;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.32;
            color: #64748b;
        }

        .mobile-facility-workgroup-chips {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.36rem;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .mobile-facility-workgroup-chip {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 0.28rem;
            border-radius: 999px;
            background: rgba(2,132,199,0.08);
            padding: 0.28rem 0.52rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #0284c7;
        }

        .mobile-facility-workgroup-chip.ok { background: rgba(16,185,129,0.1); color: #059669; }
        .mobile-facility-workgroup-chip.warn { background: rgba(245,158,11,0.12); color: #b45309; }
        .mobile-facility-workgroup-chip.danger { background: rgba(244,63,94,0.09); color: #e11d48; }

        .mobile-facility-workgroup-metrics {
            display: grid;
            grid-template-columns: repeat(4,minmax(0,1fr));
            gap: 1px;
            overflow: hidden;
            border: 1px solid rgba(226,232,240,0.95);
            border-radius: 0.78rem;
            background: rgba(226,232,240,0.95);
        }

        .mobile-facility-workgroup-metric {
            min-width: 0;
            background: rgba(255,255,255,0.92);
            padding: 0.5rem 0.54rem;
        }

        .mobile-facility-workgroup-metric strong {
            display: block;
            font-size: var(--type-body);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-facility-workgroup-metric span {
            display: block;
            margin-top: 0.08rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-workgroups-kicker {
            display: block;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-workgroups-detail-card {
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0.72rem;
        }

        .mobile-workgroup-detail-hero {
            display: grid;
            gap: 0.58rem;
            padding: 0.86rem;
            background:
                radial-gradient(circle at 100% 0%, rgba(14,165,233,0.13), transparent 42%),
                linear-gradient(180deg, #ffffff, #f8fbff);
        }

        .mobile-workgroup-detail-main {
            display: grid;
            grid-template-columns: auto minmax(0,1fr);
            gap: 0.66rem;
            align-items: center;
        }

        .mobile-workgroup-detail-icon {
            display: inline-flex;
            width: 2.58rem;
            height: 2.58rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.72rem;
            background: rgba(14,165,233,0.1);
            color: #0284c7;
        }

        .mobile-workgroup-detail-titlebar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
        }

        .mobile-workgroup-detail-title {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.045em;
            color: #111827;
        }

        .mobile-workgroup-detail-scope {
            display: -webkit-box;
            margin-top: 0.12rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: normal;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            line-clamp: 2;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.32;
            color: #64748b;
        }

        .mobile-workgroup-detail-actions {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 0.34rem;
            margin-left: auto;
        }

        .mobile-workgroup-detail-icon-action {
            display: inline-flex;
            width: 1.72rem;
            height: 1.72rem;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 999px;
            background: transparent;
            color: #64748b;
        }

        .mobile-workgroup-detail-icon-action.danger {
            color: #e11d48;
        }

        .mobile-workgroup-detail-chips {
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            gap: 0.36rem;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .mobile-workgroup-detail-chip,
        .mobile-workgroups-pill {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            gap: 0.28rem;
            border-radius: 999px;
            background: rgba(2,132,199,0.08);
            padding: 0.28rem 0.52rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #0284c7;
        }

        .mobile-workgroup-detail-chip.ok,
        .mobile-workgroups-pill.ok { background: rgba(16,185,129,0.1); color: #059669; }
        .mobile-workgroup-detail-chip.warn,
        .mobile-workgroups-pill.past { background: rgba(245,158,11,0.12); color: #b45309; }
        .mobile-workgroup-detail-chip.danger,
        .mobile-workgroups-pill.failed { background: rgba(244,63,94,0.09); color: #e11d48; }

        .mobile-workgroup-detail-metrics {
            display: grid;
            grid-template-columns: repeat(4,minmax(0,1fr));
            gap: 1px;
            margin-top: 0.58rem;
            overflow: hidden;
            border: 1px solid rgba(226,232,240,0.95);
            border-radius: 0.78rem;
            background: rgba(226,232,240,0.95);
        }

        .mobile-workgroup-detail-metric {
            min-width: 0;
            background: rgba(255,255,255,0.96);
            padding: 0.58rem 0.42rem;
        }

        .mobile-workgroup-detail-metric strong {
            display: block;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
        }

        .mobile-workgroup-detail-metric span {
            display: block;
            margin-top: 0.08rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-workgroup-detail-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
            margin: 0.72rem 0 0.42rem;
        }

        .mobile-workgroup-detail-section-head h3 {
            margin: 0;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.03em;
            color: #111827;
        }

        .mobile-workgroup-detail-section-head span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-workgroup-station-list {
            display: grid;
            gap: 0.4rem;
        }

        .mobile-workgroup-station-row {
            display: grid;
            grid-template-columns: auto minmax(0,1fr) auto;
            gap: 0.58rem;
            align-items: center;
            min-height: 3.2rem;
            border: 1px solid rgba(226,232,240,0.86);
            border-radius: 0.72rem;
            background: rgba(255,255,255,0.94);
            padding: 0.46rem 0.58rem;
        }

        .mobile-workgroup-station-icon {
            display: inline-flex;
            width: 2rem;
            height: 2rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.6rem;
            background: rgba(14,165,233,0.08);
            color: #0284c7;
        }

        .mobile-workgroup-station-name,
        .mobile-workgroup-station-meta {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-workgroup-station-name {
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-workgroup-station-meta {
            margin-top: 0.08rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-attention-card {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.18rem 0.68rem;
            align-items: center;
            align-self: start;
            transition: border-color 160ms ease, box-shadow 160ms ease, transform 160ms ease;
        }

        .mobile-facility-attention-card.is-selected {
            border-color: rgba(2,132,199,0.38);
            box-shadow: 0 0 0 3px rgba(2,132,199,0.08), 0 8px 20px rgba(15,23,42,0.035);
        }

        .mobile-facility-attention-card .mobile-facility-attention-kicker {
            display: block;
        }

        .mobile-facility-attention-reason {
            grid-column: 1 / -1;
            margin-top: 0.1rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            border-top: 1px solid rgba(203,213,225,0.74);
            padding-top: 0.36rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #e11d48;
        }

        .mobile-facility-attention-reason.past_issue {
            color: #b45309;
        }

        .mobile-facility-attention-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            padding: 0.28rem 0.58rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .mobile-facility-attention-pill.failed {
            background: rgba(244,63,94,0.09);
            color: #e11d48;
        }

        .mobile-facility-attention-pill.past_issue {
            background: rgba(245,158,11,0.12);
            color: #b45309;
        }

        .mobile-facility-current-list {
            display: grid;
            gap: 0.42rem;
            align-content: start;
            grid-auto-rows: max-content;
        }

        .mobile-facility-current-card {
            overflow: hidden;
            align-self: start;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.74rem;
            background: rgba(255,255,255,0.98);
            box-shadow: 0 7px 16px rgba(15,23,42,0.035);
        }

        .mobile-facility-current-card[open] {
            border-color: rgba(14,165,233,0.28);
            box-shadow: 0 0 0 3px rgba(14,165,233,0.06), 0 8px 20px rgba(15,23,42,0.04);
        }

        .mobile-facility-current-summary {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            gap: 0.54rem;
            align-items: center;
            min-height: 2.75rem;
            padding: 0.52rem 0.62rem;
            list-style: none;
            cursor: pointer;
        }

        .mobile-facility-current-summary::-webkit-details-marker {
            display: none;
        }

        .mobile-facility-current-chevron {
            display: inline-flex;
            width: 1.35rem;
            height: 1.35rem;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            color: #94a3b8;
            transition: transform 180ms ease, background 180ms ease;
        }

        .mobile-facility-current-card[open] .mobile-facility-current-chevron {
            transform: rotate(180deg);
            background: rgba(14,165,233,0.08);
            color: #0284c7;
        }

        .mobile-facility-current-title {
            display: block;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-facility-current-serial {
            margin-left: 0.2rem;
            color: #94a3b8;
            font-weight: var(--type-weight-strong);
        }

        .mobile-facility-current-side {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 0.22rem;
            min-width: 5.2rem;
        }

        .mobile-facility-current-date {
            max-width: 5.4rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #8aa0bd;
        }

        .mobile-facility-current-body {
            display: grid;
            gap: 0.48rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding: 0.58rem 0.72rem 0.7rem;
            background: linear-gradient(180deg, rgba(248,250,252,0.72), rgba(255,255,255,0.98));
        }

        .mobile-facility-current-scope {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .mobile-facility-current-scope span {
            min-width: 0;
        }

        .mobile-facility-current-scope b {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #111827;
        }

        .mobile-facility-current-context {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-current-detail-list {
            display: grid;
            gap: 1px;
            overflow: hidden;
            border: 1px solid rgba(226,232,240,0.9);
            border-radius: 0.58rem;
            background: rgba(226,232,240,0.9);
        }

        .mobile-facility-current-detail {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto auto;
            gap: 0.34rem;
            align-items: center;
            background: #f8fafc;
            padding: 0.34rem 0.46rem;
        }

        .mobile-facility-current-detail span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-facility-current-value {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-current-related {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.6rem;
            align-items: center;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding-top: 0.48rem;
        }

        .mobile-facility-current-open {
            display: inline-flex;
            width: 2.25rem;
            height: 2.25rem;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(203,213,225,0.9);
            border-radius: 0.58rem;
            background: #fff;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
            white-space: nowrap;
        }

        .mobile-facility-current-open.is-wide {
            width: auto;
            padding: 0 0.62rem;
        }

        .mobile-facility-current-open.pdf {
            border-color: rgba(244,63,94,0.2);
            background: rgba(255,241,242,0.86);
            color: #e11d48;
        }

        .mobile-facility-past-list {
            display: grid;
            gap: 0.58rem;
            align-content: start;
            grid-auto-rows: max-content;
        }

        .mobile-facility-past-card {
            align-self: start;
            overflow: hidden;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.86rem;
            background: rgba(255,255,255,0.97);
            box-shadow: 0 8px 20px rgba(15,23,42,0.035);
        }

        .mobile-facility-past-main {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.7rem;
            align-items: start;
            padding: 0.7rem 0.76rem 0.62rem;
        }

        .mobile-facility-past-kicker {
            display: block;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-facility-past-title {
            display: block;
            margin-top: 0.12rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            line-height: 1.25;
            color: #111827;
        }

        button.mobile-facility-past-title {
            width: 100%;
            text-align: left;
        }

        .mobile-facility-past-meta,
        .mobile-facility-past-date {
            display: block;
            margin-top: 0.14rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.25;
            color: #64748b;
        }

        .mobile-facility-past-issue {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.58rem;
            align-items: center;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding: 0.58rem 0.76rem;
            background: linear-gradient(180deg, rgba(248,250,252,0.72), rgba(255,255,255,0.96));
        }

        .mobile-facility-past-issue-title {
            display: block;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.28;
            color: #111827;
        }

        .mobile-facility-report-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(203,213,225,0.9);
            border-radius: 0.58rem;
            background: #fff;
            padding: 0.48rem 0.62rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #334155;
            white-space: nowrap;
        }

        .mobile-facility-report-button:active {
            transform: scale(0.98);
        }

        .mobile-facility-past-detail-list {
            display: grid;
            gap: 0.34rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding: 0.56rem 0.76rem 0.7rem;
        }

        .mobile-facility-past-detail {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 0.5rem;
            align-items: center;
            min-height: 2rem;
            border-radius: 0.62rem;
            background: #f8fafc;
            padding: 0.42rem 0.52rem;
        }

        .mobile-facility-past-detail span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-facility-past-status {
            flex: 0 0 auto;
            border-radius: 999px;
            background: rgba(244,63,94,0.09);
            padding: 0.16rem 0.42rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #e11d48;
        }

        .mobile-facility-display-tabs {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            border-bottom: 1px solid rgba(203,213,225,0.78);
            background: rgba(255,255,255,0.98);
        }

        .mobile-facility-display-tab {
            position: relative;
            min-height: 2.76rem;
            color: #64748b;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-facility-display-tab.is-active {
            color: #0284c7;
        }

        .mobile-facility-display-tab.is-active::after {
            content: '';
            position: absolute;
            left: 18%;
            right: 18%;
            bottom: 0;
            height: 2px;
            border-radius: 999px;
            background: #0ea5e9;
        }

        .mobile-facility-display-header {
            display: grid;
            grid-template-columns: 2rem minmax(0, 1fr) auto;
            gap: 0.55rem;
            align-items: center;
        }

        .mobile-facility-display-back {
            display: inline-flex;
            width: 2rem;
            height: 2rem;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            color: #0284c7;
        }

        .mobile-facility-display-pill {
            border-radius: 999px;
            background: rgba(241,245,249,0.96);
            padding: 0.42rem 0.7rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-facility-display-body {
            background: linear-gradient(180deg, #f8fafc 0%, #eef4f8 100%);
            padding: 0.78rem 0.82rem calc(5.5rem + env(safe-area-inset-bottom));
        }

        .mobile-facility-display-panel {
            display: none;
            gap: 0.58rem;
        }

        .mobile-facility-display-panel.is-active {
            display: grid;
        }

        .mobile-facility-display-hero {
            display: grid;
            gap: 0.58rem;
            border: 1px solid rgba(186,216,235,0.86);
            border-radius: 0.86rem;
            background:
                radial-gradient(circle at 100% 0%, rgba(14,165,233,0.12), transparent 40%),
                linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,252,255,0.98));
            padding: 0.74rem;
        }

        .mobile-facility-display-title-row {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            gap: 0.64rem;
            align-items: center;
        }

        .mobile-facility-display-icon {
            display: inline-flex;
            width: 2.35rem;
            height: 2.35rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.7rem;
            background: rgba(14,165,233,0.1);
            color: #0284c7;
        }

        .mobile-facility-display-title {
            margin: 0.08rem 0 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.05em;
            color: #111827;
        }

        .mobile-facility-display-subtitle {
            margin-top: 0.12rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-display-badges {
            display: flex;
            gap: 0.34rem;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .mobile-facility-display-badges::-webkit-scrollbar {
            display: none;
        }

        .mobile-facility-display-badge {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            border-radius: 0.44rem;
            padding: 0.34rem 0.54rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-facility-display-badge.ok {
            background: rgba(16,185,129,0.1);
            color: #047857;
        }

        .mobile-facility-display-badge.blue {
            background: rgba(14,165,233,0.1);
            color: #0284c7;
        }

        .mobile-facility-display-badge.warn {
            background: rgba(245,158,11,0.12);
            color: #b45309;
        }

        .mobile-facility-display-badge.danger {
            background: rgba(244,63,94,0.09);
            color: #e11d48;
        }

        .mobile-facility-display-path {
            display: flex;
            gap: 0.28rem;
            overflow-x: auto;
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0.46rem;
            scrollbar-width: none;
        }

        .mobile-facility-display-path::-webkit-scrollbar {
            display: none;
        }

        .mobile-facility-display-node {
            flex: 0 0 auto;
            border: 1px solid rgba(203,213,225,0.86);
            border-radius: 0.46rem;
            background: #fff;
            padding: 0.28rem 0.48rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-display-node.current {
            border-color: rgba(14,165,233,0.42);
            background: rgba(14,165,233,0.08);
            color: #0284c7;
        }

        .mobile-facility-display-metrics {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.42rem;
        }

        .mobile-facility-display-metric {
            min-width: 0;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.72rem;
            background: rgba(255,255,255,0.94);
            padding: 0.56rem 0.68rem;
        }

        .mobile-facility-display-metric strong {
            display: block;
            font-size: var(--type-modal);
            font-weight: var(--type-weight-strong);
            line-height: 1;
            letter-spacing: -0.06em;
            color: #111827;
        }

        .mobile-facility-display-metric span,
        .mobile-facility-display-section-label,
        .mobile-facility-display-spec-key {
            display: block;
            margin-top: 0.34rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-facility-display-section-label {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            margin: 0.3rem 0 -0.12rem;
        }

        .mobile-facility-display-spec-grid {
            overflow: hidden;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.74rem;
            background: rgba(203,213,225,0.72);
        }

        .mobile-facility-display-spec-cell {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, auto);
            gap: 0.7rem;
            align-items: center;
            min-height: 2.38rem;
            border-bottom: 1px solid rgba(203,213,225,0.72);
            background: rgba(255,255,255,0.96);
            padding: 0.56rem 0.68rem;
        }

        .mobile-facility-display-spec-cell:last-child {
            border-bottom: 0;
        }

        .mobile-facility-display-spec-key {
            margin-top: 0;
        }

        .mobile-facility-display-spec-val {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            text-align: right;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #111827;
        }

        .mobile-facility-display-trend,
        .mobile-facility-display-runtime-hero {
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0.72rem;
        }

        .mobile-facility-display-month-list {
            display: grid;
            gap: 0.34rem;
        }

        .mobile-facility-display-month-row {
            display: grid;
            grid-template-columns: 3.2rem minmax(0, 1fr) 2rem;
            gap: 0.5rem;
            align-items: center;
            border: 1px solid rgba(226,232,240,0.9);
            border-radius: 0.58rem;
            background: rgba(255,255,255,0.96);
            padding: 0.44rem 0.54rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-facility-display-month-track {
            display: flex;
            overflow: hidden;
            height: 0.42rem;
            border-radius: 999px;
            background: #e2e8f0;
        }

        .mobile-facility-display-month-pass {
            background: #10b981;
        }

        .mobile-facility-display-month-fail {
            background: #f43f5e;
        }

        .mobile-facility-display-runtime-big {
            font-size: var(--type-page);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.07em;
            color: #0284c7;
        }

        .mobile-facility-confirm-copy {
            margin-top: 0.38rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.45;
            color: #64748b;
        }
    </style>
@endpush

@section('content')
    <section class="mobile-facilities-screen">
        <header class="mobile-facilities-top">
            <h1>Facilities</h1>
            <div class="mobile-facilities-header-actions">
                <button type="button" class="mobile-facilities-header-btn" onclick="window.openMobileNativeMenu && window.openMobileNativeMenu()" aria-label="Open menu">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>
                <button type="button" class="mobile-facilities-header-btn" onclick="window.notify && window.notify('success', 'No new notifications')" aria-label="Notifications">
                    <i data-lucide="bell" class="h-5 w-5"></i>
                    <span class="notif-dot"></span>
                </button>
            </div>
        </header>

        <div class="mobile-facilities-stack">
            <div class="mobile-facilities-search">
                <label class="mobile-facilities-searchbox">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    <input id="mobileFacilitiesSearch" type="search" placeholder="Search facilities..." autocomplete="off">
                </label>
                @if ($canCreateFacility)
                    <button type="button" class="mobile-facilities-add" id="mobileFacilityAddButton" aria-label="Add facility">
                        <i data-lucide="plus" class="h-5 w-5"></i>
                    </button>
                @endif
            </div>

            <nav class="mobile-facilities-filters" aria-label="Facility filters">
                <button type="button" class="mobile-facilities-filter is-active" data-facility-filter="all">All</button>
                <button type="button" class="mobile-facilities-filter" data-facility-filter="ok">OK</button>
                <button type="button" class="mobile-facilities-filter" data-facility-filter="failed">Not OK</button>
                <button type="button" class="mobile-facilities-filter" data-facility-filter="past_issue">Past issue</button>
            </nav>

            <section class="mobile-facilities-card mobile-facilities-hero">
                <p class="mobile-facilities-kicker">Visible scope</p>
                <h2 class="mobile-facilities-scope">{{ $facilitySummary['scopeLabel'] }}</h2>
                <div class="mobile-facilities-summary">
                    <div class="mobile-facilities-summary-cell">
                        <strong>{{ $facilitySummary['facilities'] }}</strong>
                        <span>Facilities</span>
                    </div>
                    <div class="mobile-facilities-summary-cell">
                        <strong>{{ $facilitySummary['workgroups'] }}</strong>
                        <span>Workgroups</span>
                    </div>
                    <div class="mobile-facilities-summary-cell">
                        <strong>{{ $facilitySummary['workstations'] }}</strong>
                        <span>Stations</span>
                    </div>
                    <div class="mobile-facilities-summary-cell">
                        <strong>{{ $facilitySummary['displays'] }}</strong>
                        <span>Displays</span>
                    </div>
                </div>
            </section>

            <div class="mobile-facilities-section-title">
                <h2>Facility list</h2>
                <span id="mobileFacilitiesCount">{{ $facilityRows->count() }}</span>
            </div>

            <section class="mobile-facilities-list" id="mobileFacilitiesList" aria-label="Facilities">
                <div class="mobile-facility-skeleton"></div>
                <div class="mobile-facility-skeleton"></div>
                <div class="mobile-facility-skeleton"></div>
            </section>
            <div class="mobile-facility-inline-loading" id="mobileFacilityInlineLoading">
                <span class="mobile-facility-spinner"></span>
                <span>Preparing details...</span>
            </div>
            <div class="mobile-facilities-loader" id="mobileFacilitiesLoader">Loading more facilities...</div>
        </div>
    </section>

    @if ($canCreateFacility)
        <div class="mobile-facility-modal-overlay" id="mobileFacilityAddModal" aria-hidden="true">
            <section class="mobile-facility-modal" role="dialog" aria-modal="true" aria-labelledby="mobileFacilityAddTitle">
                <div class="mobile-facility-modal-handle"></div>
                <header class="mobile-facility-modal-header">
                    <h2 id="mobileFacilityAddTitle">Add facility</h2>
                    <button type="button" class="mobile-facilities-header-btn" id="mobileFacilityAddClose" aria-label="Close add facility">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </header>
                <form class="mobile-facility-form" id="mobileFacilityAddForm">
                    <input type="hidden" name="id" value="0">
                    <label class="mobile-facility-field">
                        <span>Name</span>
                        <input name="name" required maxlength="100" placeholder="Facility name">
                    </label>
                    <label class="mobile-facility-field">
                        <span>Timezone</span>
                        <input name="timezone" required maxlength="255" placeholder="Europe/London">
                    </label>
                    <label class="mobile-facility-field">
                        <span>Location</span>
                        <input name="location" maxlength="255" placeholder="Optional location">
                    </label>
                    <label class="mobile-facility-field">
                        <span>Description</span>
                        <textarea name="description" maxlength="255" placeholder="Optional description, minimum 10 characters if filled"></textarea>
                    </label>
                    <button type="submit" class="mobile-facility-submit">Create facility</button>
                </form>
            </section>
        </div>
    @endif

    <div class="mobile-facility-modal-overlay" id="mobileFacilityTimezonePicker" aria-hidden="true">
        <section class="mobile-facility-modal" role="dialog" aria-modal="true" aria-labelledby="mobileFacilityTimezonePickerTitle">
            <div class="mobile-facility-modal-handle"></div>
            <header class="mobile-facility-modal-header">
                <h2 id="mobileFacilityTimezonePickerTitle">Select timezone</h2>
                <button type="button" class="mobile-facilities-header-btn" data-close-facility-timezone-picker aria-label="Close timezone picker">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </header>
            <div class="mobile-facility-sheet-body">
                <label class="mobile-facilities-searchbox">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    <input id="mobileFacilityTimezoneSearch" type="search" placeholder="Search timezone..." autocomplete="off" inputmode="search">
                </label>
                <div class="mobile-facility-picker-list" id="mobileFacilityTimezoneList"></div>
            </div>
        </section>
    </div>

@endsection

@push('scripts')
    <script>
        (function () {
            let rows = [];
            const canCreate = @json($canCreateFacility);
            const state = { filter: 'all', search: '', page: 1, pageSize: 10, total: 0, loading: false, hasMore: false, searchTimer: null };
            const list = document.getElementById('mobileFacilitiesList');
            const count = document.getElementById('mobileFacilitiesCount');
            const loader = document.getElementById('mobileFacilitiesLoader');
            const inlineLoading = document.getElementById('mobileFacilityInlineLoading');
            const search = document.getElementById('mobileFacilitiesSearch');

            function esc(value) {
                const div = document.createElement('div');
                div.textContent = value == null ? '' : String(value);
                return div.innerHTML;
            }

            function normalizeFacilityRow(row) {
                return {
                    id: row.id,
                    name: row.name || 'Unnamed facility',
                    timezone: row.timezone || 'UTC',
                    location: row.location || '',
                    description: row.description || '',
                    workgroups: Number(row.workgroups ?? row.workgroupsCount ?? 0),
                    workstations: Number(row.workstations ?? row.workstationsCount ?? 0),
                    displays: Number(row.displays ?? row.displaysCount ?? 0),
                    okDisplays: Number(row.okDisplays ?? row.okDisplaysCount ?? 0),
                    currentIssueCount: Number(row.currentIssueCount ?? row.failedDisplaysCount ?? 0),
                    pastIssueCount: Number(row.pastIssueCount ?? 0),
                    canManage: Boolean(row.canManage),
                    canDelete: Boolean(row.canDelete),
                };
            }

            async function fetchFacilities({ reset = false } = {}) {
                if (state.loading) return;
                state.loading = true;
                const page = reset ? 1 : state.page + 1;
                if (reset) {
                    rows = [];
                    state.page = 1;
                    state.total = 0;
                    state.hasMore = false;
                    list.innerHTML = '<div class="mobile-facility-skeleton"></div><div class="mobile-facility-skeleton"></div><div class="mobile-facility-skeleton"></div>';
                }
                loader.classList.toggle('is-visible', !reset);

                try {
                    const url = new URL('{{ url('api/facilities') }}', window.location.origin);
                    const type = state.filter === 'all' ? '' : state.filter;
                    if (type) url.searchParams.set('type', type);
                    if (state.search.trim()) url.searchParams.set('search', state.search.trim());
                    url.searchParams.set('page', page);
                    url.searchParams.set('limit', state.pageSize);
                    url.searchParams.set('sort', 'name');
                    url.searchParams.set('order', 'asc');

                    const response = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load facilities.');
                    const nextRows = Array.isArray(payload.data) ? payload.data.map(normalizeFacilityRow) : [];
                    rows = reset ? nextRows : rows.concat(nextRows);
                    state.page = page;
                    state.total = Number(payload.total ?? rows.length);
                    state.hasMore = rows.length < state.total;
                    render();
                } catch (error) {
                    if (reset || !rows.length) {
                        list.innerHTML = `<div class="mobile-facilities-card mobile-facilities-empty">${esc(error.message || 'Unable to load facilities.')}</div>`;
                    }
                    state.hasMore = false;
                } finally {
                    state.loading = false;
                    loader.classList.toggle('is-visible', state.hasMore);
                }
            }

            function statusFor(row) {
                if (Number(row.currentIssueCount || 0) > 0) return 'failed';
                if (Number(row.pastIssueCount || 0) > 0) return 'past_issue';
                if (Number(row.displays || 0) > 0 && Number(row.okDisplays || 0) === Number(row.displays || 0)) return 'ok';
                return 'all';
            }

            function statusLabel(status) {
                if (status === 'failed') return 'Not OK';
                if (status === 'past_issue') return 'Past issue';
                if (status === 'ok') return 'OK';
                return 'No displays';
            }

            function render() {
                const visibleRows = rows;
                count.textContent = state.total;

                if (visibleRows.length === 0) {
                    list.innerHTML = '<div class="mobile-facilities-card mobile-facilities-empty">No facilities match this view.</div>';
                    loader.classList.remove('is-visible');
                    if (window.lucide) window.lucide.createIcons();
                    return;
                }

                list.innerHTML = visibleRows.map((row) => {
                    const status = statusFor(row);
                    const currentIssues = Number(row.currentIssueCount || 0);
                    const pastIssues = Number(row.pastIssueCount || 0);
                    const badges = [];
                    if (currentIssues > 0) {
                        badges.push({
                            tag: 'button',
                            label: `${currentIssues} Not OK`,
                            tone: 'failed',
                            attrs: {
                                'data-open-attention': 'failed',
                                'data-facility-id': Number(row.id || 0),
                                'data-facility-name': row.name,
                                'data-count': currentIssues,
                            },
                        });
                    }
                    if (pastIssues > 0) {
                        badges.push({
                            tag: 'button',
                            label: `${pastIssues} Past issue`,
                            tone: 'past',
                            attrs: {
                                'data-open-attention': 'past_issue',
                                'data-facility-id': Number(row.id || 0),
                                'data-facility-name': row.name,
                                'data-count': pastIssues,
                            },
                        });
                    }
                    if (!badges.length) badges.push({ label: 'OK', tone: 'ok' });
                    return window.MobileEntityCard.render({
                        icon: 'building-2',
                        title: row.name || '-',
                        scope: row.timezone || 'UTC',
                        meta: `${Number(row.workgroups || 0)} workgroups, ${Number(row.workstations || 0)} workstations, ${Number(row.displays || 0)} displays`,
                        badges,
                        attrs: { 'data-open-facility-card': Number(row.id || 0) },
                    });
                }).join('');

                loader.classList.toggle('is-visible', state.hasMore);
                if (window.lucide) window.lucide.createIcons();
            }

            function loadMore() {
                if (!state.hasMore || state.loading) return;
                fetchFacilities({ reset: false });
            }

            fetchFacilities({ reset: true });

            search?.addEventListener('input', function () {
                state.search = this.value || '';
                if (state.searchTimer) window.clearTimeout(state.searchTimer);
                state.searchTimer = window.setTimeout(() => fetchFacilities({ reset: true }), 220);
            });

            document.querySelectorAll('[data-facility-filter]').forEach((button) => {
                button.addEventListener('click', function () {
                    state.filter = this.dataset.facilityFilter || 'all';
                    document.querySelectorAll('[data-facility-filter]').forEach((item) => item.classList.toggle('is-active', item === this));
                    fetchFacilities({ reset: true });
                });
            });

            window.addEventListener('scroll', function () {
                if (document.querySelector('.mobile-facility-modal-overlay.is-open')) {
                    return;
                }
                if ((window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 180)) {
                    loadMore();
                }
            }, { passive: true });

            document.querySelectorAll('.mobile-facility-modal-overlay').forEach((modal) => {
                if (modal.parentElement !== document.body) {
                    document.body.appendChild(modal);
                }
            });

            const detailModal = document.getElementById('mobileFacilityDetailModal');
            const detailBody = document.getElementById('mobileFacilityDetailBody');
            const detailTitle = document.getElementById('mobileFacilityDetailTitle');
            const attentionModal = document.getElementById('mobileFacilityAttentionModal');
            const attentionBody = document.getElementById('mobileFacilityAttentionBody');
            const attentionTitle = document.getElementById('mobileFacilityAttentionTitle');
            const displayModal = document.getElementById('mobileFacilityDisplayModal');
            const displayBody = document.getElementById('mobileFacilityDisplayBody');
            const displayTitle = document.getElementById('mobileFacilityDisplayTitle');
            const displayHistoryButton = document.getElementById('mobileFacilityDisplayHistoryButton');
            const timezonePicker = document.getElementById('mobileFacilityTimezonePicker');
            const timezoneSearch = document.getElementById('mobileFacilityTimezoneSearch');
            const timezoneList = document.getElementById('mobileFacilityTimezoneList');
            const workgroupModal = document.getElementById('mobileFacilityWorkgroupModal');
            const workgroupTitle = document.getElementById('mobileFacilityWorkgroupTitle');
            const workgroupBody = document.getElementById('mobileFacilityWorkgroupBody');
            const confirmModal = document.getElementById('mobileFacilityConfirmModal');
            const confirmTitle = document.getElementById('mobileFacilityConfirmTitle');
            const confirmKicker = document.getElementById('mobileFacilityConfirmKicker');
            const confirmCopy = document.getElementById('mobileFacilityConfirmCopy');
            const confirmCancel = document.getElementById('mobileFacilityConfirmCancel');
            const confirmClose = document.getElementById('mobileFacilityConfirmClose');
            const confirmProceed = document.getElementById('mobileFacilityConfirmProceed');
            const timezoneOptions = @json($mobileTimezoneOptions);
            const fallbackCountryCodes = [
                { iso: 'US', name: 'United States', code: '+1' },
                { iso: 'CA', name: 'Canada', code: '+1' },
                { iso: 'GB', name: 'United Kingdom', code: '+44' },
                { iso: 'ID', name: 'Indonesia', code: '+62' },
                { iso: 'NL', name: 'Netherlands', code: '+31' },
                { iso: 'DE', name: 'Germany', code: '+49' },
                { iso: 'FR', name: 'France', code: '+33' },
                { iso: 'AU', name: 'Australia', code: '+61' },
                { iso: 'SG', name: 'Singapore', code: '+65' },
            ];
            const countryCodes = (() => {
                const pluginData = window.intlTelInputGlobals?.getCountryData?.() || window.intlTelInput?.getCountryData?.();
                const displayNames = typeof Intl !== 'undefined' && Intl.DisplayNames
                    ? new Intl.DisplayNames(['en'], { type: 'region' })
                    : null;
                if (Array.isArray(pluginData) && pluginData.length) {
                    return pluginData
                        .map((country) => ({
                            iso: String(country.iso2 || '').toUpperCase(),
                            name: country.name || (displayNames ? displayNames.of(String(country.iso2 || '').toUpperCase()) : ''),
                            code: `+${String(country.dialCode || '').replace(/\D+/g, '')}`,
                        }))
                        .filter((country) => country.iso && country.code !== '+')
                        .sort((a, b) => a.name.localeCompare(b.name));
                }
                return fallbackCountryCodes;
            })();
            let currentFacilityPayload = null;
            let currentNestedWorkgroupPayload = null;
            let pendingConfirmAction = null;
            let activeTimezoneForm = null;
            let activeCountryForm = null;

            function setSheetOpen(modal, open) {
                if (!open && modal === detailModal) {
                    detailModal?.classList.remove('is-editing');
                }
                modal?.classList.toggle('is-open', open);
                modal?.setAttribute('aria-hidden', open ? 'false' : 'true');
                const anyOpen = !!document.querySelector('.mobile-facility-modal-overlay.is-open');
                document.documentElement.style.overflow = anyOpen ? 'hidden' : '';
                document.body.style.overflow = anyOpen ? 'hidden' : '';
            }

            function setFacilityEditMode(open) {
                detailModal?.classList.toggle('is-editing', open);
            }

            function setNestedWorkgroupEditMode(open) {
                workgroupModal?.classList.toggle('is-editing', open);
            }

            function setInlineLoading(open, label) {
                if (!inlineLoading) return;
                inlineLoading.classList.toggle('is-visible', open);
                const text = inlineLoading.querySelector('span:last-child');
                if (text && label) text.textContent = label;
            }

            function attentionDateToEpoch(value) {
                if (!value || value === '-') return 0;
                const parts = String(value).trim().split(' ');
                if (parts.length < 4) return 0;
                const day = Number(parts[0]);
                const monthMap = { Jan: 0, Feb: 1, Mar: 2, Apr: 3, May: 4, Jun: 5, Jul: 6, Aug: 7, Sep: 8, Oct: 9, Nov: 10, Dec: 11 };
                const month = monthMap[parts[1]] ?? -1;
                const year = Number(parts[2]);
                const hm = String(parts[3] || '').split(':');
                const hour = Number(hm[0] || 0);
                const minute = Number(hm[1] || 0);
                if (month < 0 || !Number.isFinite(day) || !Number.isFinite(year)) return 0;
                const parsed = new Date(year, month, day, hour, minute, 0);
                return Number.isNaN(parsed.getTime()) ? 0 : parsed.getTime();
            }

            function sortAttentionRows(rows) {
                return [...(rows || [])].sort((a, b) => attentionDateToEpoch(b.updatedAt) - attentionDateToEpoch(a.updatedAt));
            }

            function activateDisplayTab(name) {
                const tabName = name || 'overview';
                displayModal?.querySelectorAll('[data-facility-display-tab]').forEach((button) => {
                    button.classList.toggle('is-active', button.dataset.facilityDisplayTab === tabName);
                });
                displayBody?.querySelectorAll('[data-facility-display-panel]').forEach((panel) => {
                    panel.classList.toggle('is-active', panel.dataset.facilityDisplayPanel === tabName);
                });
                if (displayBody) displayBody.scrollTop = 0;
            }

            function renderDetail(payload) {
                const workgroups = Array.isArray(payload.workgroups) ? payload.workgroups : [];
                const canEdit = !!payload.permissions?.edit;
                const canDelete = !!payload.permissions?.delete;
                return `
                    <section class="mobile-facility-detail-card mobile-facility-detail-hero">
                        <span class="mobile-facility-detail-icon"><i data-lucide="building-2" class="h-5 w-5"></i></span>
                        <span class="min-w-0">
                            <span class="mobile-facility-detail-titlebar">
                                <span class="mobile-facilities-kicker">Facility</span>
                                ${(canEdit || canDelete) ? `
                                    <span class="mobile-facility-detail-actions">
                                        ${canEdit ? `<button type="button" class="mobile-facility-detail-icon-action" data-edit-facility aria-label="Edit facility"><i data-lucide="pencil" class="h-4 w-4"></i></button>` : ''}
                                        ${canDelete ? `<button type="button" class="mobile-facility-detail-icon-action danger" data-delete-facility aria-label="Delete facility"><i data-lucide="trash-2" class="h-4 w-4"></i></button>` : ''}
                                    </span>
                                ` : ''}
                            </span>
                            <h3 class="mobile-facilities-scope">${esc(payload.name || '-')}</h3>
                            <p class="mobile-facility-meta">${esc(payload.timezone || 'UTC')}</p>
                        </span>
                    </section>
                    <section class="mobile-facility-detail-card mobile-facility-detail-grid">
                        <div class="mobile-facility-detail-cell"><span>Location</span><strong>${esc(payload.location || '-')}</strong></div>
                        <div class="mobile-facility-detail-cell"><span>Timezone</span><strong>${esc(payload.timezone || '-')}</strong></div>
                        <div class="mobile-facility-detail-cell"><span>Workgroups</span><strong>${Number(payload.summary?.workgroupCount || workgroups.length || 0)}</strong></div>
                        <div class="mobile-facility-detail-cell"><span>Permission</span><strong>${payload.permissions?.edit ? 'Editable' : 'Read only'}</strong></div>
                    </section>
                    <section class="mobile-facility-detail-card">
                        <p class="mobile-facilities-kicker">Description</p>
                        <p class="mobile-facility-meta" style="white-space:normal;margin-top:.35rem">${esc(payload.description || 'No description provided.')}</p>
                    </section>
                    <section class="mobile-facility-detail-card">
                        <p class="mobile-facilities-kicker" style="margin-bottom:.34rem">Workgroups</p>
                        ${workgroups.length ? workgroups.map((item) => `
                            <button type="button" class="mobile-facility-workgroup-row" data-open-nested-workgroup="${Number(item.id || 0)}">
                                <strong>${esc(item.name || '-')}</strong>
                                <span>${esc(item.address || '-')} ${item.phone && item.phone !== '-' ? '&middot; ' + esc(item.phone) : ''}</span>
                            </button>
                        `).join('') : '<div class="mobile-facilities-empty">No workgroups in this facility.</div>'}
                    </section>
                `;
            }

            function renderEditForm(payload) {
                return `
                    <form class="mobile-facility-form mobile-facility-edit-form" id="mobileFacilityEditForm">
                        <input type="hidden" name="id" value="${Number(payload.id || 0)}">
                        <label class="mobile-facility-field">
                            <span>Name</span>
                            <input name="name" required maxlength="100" value="${esc(payload.name || '')}">
                        </label>
                        <label class="mobile-facility-field">
                            <span>Timezone</span>
                            <input type="hidden" name="timezone" required maxlength="255" value="${esc(payload.timezone || '')}">
                            <button type="button" class="mobile-facility-picker-button" data-open-facility-timezone-picker>
                                <span data-facility-timezone-label>${esc(payload.timezone || 'Select timezone')}</span>
                                <i data-lucide="chevron-down" class="h-4 w-4"></i>
                            </button>
                        </label>
                        <label class="mobile-facility-field">
                            <span>Location</span>
                            <input name="location" maxlength="255" value="${esc(payload.location || '')}">
                        </label>
                        <label class="mobile-facility-field">
                            <span>Description</span>
                            <textarea name="description" maxlength="255">${esc(payload.description || '')}</textarea>
                        </label>
                        <div class="mobile-facility-edit-footer">
                            <button type="button" class="mobile-facility-edit-cancel" data-cancel-facility-edit>Cancel</button>
                            <button type="submit" class="mobile-facility-submit">Save changes</button>
                        </div>
                    </form>
                `;
            }

            function renderNestedWorkgroup(payload) {
                const summary = payload.summary || {};
                const stations = Array.isArray(payload.workstations) ? payload.workstations : [];
                const attention = Number(summary.attentionCount || 0);
                const healthy = Number(summary.healthyCount || 0);
                const statusTone = attention > 0 ? 'danger' : (healthy > 0 ? 'ok' : 'warn');
                const statusLabel = attention > 0 ? `${attention} Not OK` : (healthy > 0 ? 'Healthy' : 'No displays');
                const canEdit = !!payload.permissions?.edit;
                const canDelete = !!payload.permissions?.delete;
                return `
                    <section class="mobile-workgroups-detail-card mobile-workgroup-detail-hero">
                        <div class="mobile-workgroup-detail-main">
                            <span class="mobile-workgroup-detail-icon"><i data-lucide="network" class="h-5 w-5"></i></span>
                            <span class="min-w-0">
                                <span class="mobile-workgroup-detail-titlebar">
                                    <span class="mobile-workgroups-kicker">Workgroup</span>
                                    ${(canEdit || canDelete) ? `
                                        <span class="mobile-workgroup-detail-actions">
                                            ${canEdit ? `<button type="button" class="mobile-workgroup-detail-icon-action" data-edit-nested-workgroup aria-label="Edit workgroup"><i data-lucide="pencil" class="h-4 w-4"></i></button>` : ''}
                                            ${canDelete ? `<button type="button" class="mobile-workgroup-detail-icon-action danger" data-delete-nested-workgroup aria-label="Delete workgroup"><i data-lucide="trash-2" class="h-4 w-4"></i></button>` : ''}
                                        </span>
                                    ` : ''}
                                </span>
                                <strong class="mobile-workgroup-detail-title">${esc(payload.name || '-')}</strong>
                                <span class="mobile-workgroup-detail-scope">${esc([payload.facility?.name, payload.address].filter((value) => value && value !== '-').join(' | ') || '-')}</span>
                            </span>
                        </div>
                        <div class="mobile-workgroup-detail-chips">
                            <span class="mobile-workgroup-detail-chip ${statusTone}">${esc(statusLabel)}</span>
                            <span class="mobile-workgroup-detail-chip"><i data-lucide="building-2" class="h-3 w-3"></i>${esc(payload.facility?.name || '-')}</span>
                            ${payload.phone && payload.phone !== '-' ? `<span class="mobile-workgroup-detail-chip"><i data-lucide="phone" class="h-3 w-3"></i>${esc(payload.phone)}</span>` : ''}
                        </div>
                    </section>
                    <section class="mobile-workgroup-detail-metrics">
                        <div class="mobile-workgroup-detail-metric"><strong>${Number(summary.workstationCount || 0)}</strong><span>Stations</span></div>
                        <div class="mobile-workgroup-detail-metric"><strong>${Number(summary.displayCount || 0)}</strong><span>Displays</span></div>
                        <div class="mobile-workgroup-detail-metric"><strong>${healthy}</strong><span>OK</span></div>
                        <div class="mobile-workgroup-detail-metric"><strong>${attention}</strong><span>Not OK</span></div>
                    </section>
                    <div class="mobile-workgroup-detail-section-head">
                        <h3>Workstations</h3>
                        <span>${stations.length} shown</span>
                    </div>
                    <section class="mobile-workgroup-station-list">
                        ${stations.length ? stations.map((item) => `
                            <div class="mobile-workgroup-station-row">
                                <span class="mobile-workgroup-station-icon"><i data-lucide="hard-drive" class="h-4 w-4"></i></span>
                                <span class="min-w-0">
                                    <strong class="mobile-workgroup-station-name">${esc(item.name || '-')}</strong>
                                    <span class="mobile-workgroup-station-meta">${Number(item.displayCount || 0)} displays${item.lastConnected && item.lastConnected !== '-' ? ` | ${esc(item.lastConnected)}` : ''}</span>
                                </span>
                                <span class="mobile-workgroups-pill ${Number(item.currentIssueCount || 0) ? 'failed' : (Number(item.pastIssueCount || 0) ? 'past' : 'ok')}">${Number(item.currentIssueCount || 0) ? Number(item.currentIssueCount || 0) + ' Not OK' : (Number(item.pastIssueCount || 0) ? Number(item.pastIssueCount || 0) + ' Past' : 'OK')}</span>
                            </div>
                        `).join('') : '<div class="mobile-facilities-empty">No workstations in this workgroup.</div>'}
                    </section>
                `;
            }

            function renderNestedWorkgroupEditForm(payload) {
                const settings = payload.settings || {};
                const facilities = Array.isArray(settings.facilities) ? settings.facilities : [];
                const rawPhone = String(settings.phone || payload.phone || '').trim();
                const phoneDigits = rawPhone.replace(/\D+/g, '');
                let selectedCode = '+1';
                let localPhone = phoneDigits;
                countryCodes.forEach((country) => {
                    const digits = country.code.replace(/\D+/g, '');
                    if (rawPhone.startsWith(country.code)) {
                        selectedCode = country.code;
                        localPhone = rawPhone.slice(country.code.length).replace(/\D+/g, '').replace(/^0+/, '');
                    } else if (phoneDigits.startsWith(digits) && phoneDigits.length > digits.length) {
                        selectedCode = country.code;
                        localPhone = phoneDigits.slice(digits.length).replace(/^0+/, '');
                    }
                });
                const selectedCountry = countryCodes.find((country) => country.code === selectedCode) || countryCodes[0];
                const selectedFacilityId = String(settings.facility_id || payload.facility?.id || '');
                const selectedFacility = facilities.find((facility) => String(facility.id) === selectedFacilityId);
                return `
                    <section>
                        <form class="mobile-workgroup-edit-form" id="mobileNestedWorkgroupEditForm">
                            <label class="mobile-workgroup-field">
                                <span>Workgroup Name</span>
                                <input name="name" required maxlength="100" pattern="[A-Za-z0-9][A-Za-z0-9\\s._,'()\\/\\-]*" value="${esc(settings.name || payload.name || '')}">
                            </label>
                            <label class="mobile-workgroup-field">
                                <span>Address</span>
                                <input name="address" maxlength="255" value="${esc(settings.address || payload.address || '')}">
                            </label>
                            <label class="mobile-workgroup-field">
                                <span>Phone Number</span>
                                <span class="mobile-workgroup-phone">
                                    <input type="hidden" name="phone_country_code" value="${esc(selectedCode)}">
                                    <button type="button" class="mobile-workgroup-phone-code" data-open-nested-workgroup-country-picker aria-label="Select country code">
                                        <span data-nested-country-code-label>${esc(selectedCountry.iso)} ${esc(selectedCountry.code)}</span>
                                        <i data-lucide="chevron-down" class="h-3 w-3"></i>
                                    </button>
                                    <input type="tel" name="phone_local" inputmode="tel" autocomplete="tel-national" maxlength="20" placeholder="Phone number" value="${esc(localPhone)}">
                                </span>
                            </label>
                            ${payload.permissions?.changeFacility ? `
                                <label class="mobile-workgroup-field">
                                    <span>Facility</span>
                                    <input type="hidden" name="facility_id" value="${esc(selectedFacilityId)}">
                                    <button type="button" class="mobile-workgroup-picker-button" disabled aria-label="Selected facility">
                                        <span>${esc(selectedFacility?.name || payload.facility?.name || 'Select facility')}</span>
                                    </button>
                                </label>
                            ` : `<input type="hidden" name="facility_id" value="${esc(settings.facility_id || payload.facility?.id || '')}">`}
                            <div class="mobile-workgroup-edit-footer">
                                <button type="button" class="mobile-workgroup-cancel" data-cancel-nested-workgroup-edit>Cancel</button>
                                <button type="submit" class="mobile-workgroup-submit">Save changes</button>
                            </div>
                        </form>
                    </section>
                `;
            }

            async function openNestedWorkgroup(id) {
                if (!id) return;
                if (workgroupBody) workgroupBody.innerHTML = '<div class="mobile-facility-skeleton"></div>';
                setSheetOpen(workgroupModal, true);
                try {
                    const response = await fetch(`{{ url('api/workgroup-modal') }}/${Number(id)}`, { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load workgroup detail.');
                    currentNestedWorkgroupPayload = payload;
                    setNestedWorkgroupEditMode(false);
                    if (workgroupTitle) workgroupTitle.textContent = payload.name || 'Workgroup detail';
                    if (workgroupBody) workgroupBody.innerHTML = renderNestedWorkgroup(payload);
                } catch (error) {
                    currentNestedWorkgroupPayload = null;
                    setNestedWorkgroupEditMode(false);
                    if (workgroupTitle) workgroupTitle.textContent = 'Workgroup detail';
                    if (workgroupBody) workgroupBody.innerHTML = `<div class="mobile-facilities-card mobile-facilities-empty">${esc(error.message || 'Unable to load workgroup detail.')}</div>`;
                } finally {
                    if (window.lucide) window.lucide.createIcons();
                }
            }

            function showConfirm({ title, kicker, copy, proceedLabel, action }) {
                pendingConfirmAction = action;
                if (confirmTitle) confirmTitle.textContent = title || 'Confirm action';
                if (confirmKicker) confirmKicker.textContent = kicker || 'Confirmation';
                if (confirmCopy) confirmCopy.textContent = copy || 'Continue?';
                if (confirmProceed) confirmProceed.textContent = proceedLabel || 'Continue';
                setSheetOpen(confirmModal, true);
            }

            function closeConfirm() {
                pendingConfirmAction = null;
                setSheetOpen(confirmModal, false);
            }

            function renderTimezonePicker(query = '') {
                if (!timezoneList || !activeTimezoneForm) return;
                const current = activeTimezoneForm.elements.timezone?.value || '';
                const needle = String(query || '').toLowerCase();
                const visible = timezoneOptions.filter((item) => {
                    const haystack = `${item.value || ''} ${item.label || ''}`.toLowerCase();
                    return !needle || haystack.includes(needle);
                });
                timezoneList.innerHTML = visible.length ? visible.map((item) => `
                    <button type="button" class="mobile-facility-picker-item ${String(item.value) === String(current) ? 'is-active' : ''}" data-pick-facility-timezone="${esc(item.value)}" data-timezone-label="${esc(item.label || item.value)}">
                        <span class="min-w-0">
                            <strong>${esc(item.value)}</strong>
                            <span>${esc(item.label || item.value)}</span>
                        </span>
                        ${String(item.value) === String(current) ? '<i data-lucide="check" class="h-4 w-4"></i>' : ''}
                    </button>
                `).join('') : '<div class="mobile-facilities-card mobile-facilities-empty">No timezones found.</div>';
                if (window.lucide) window.lucide.createIcons();
            }

            function openTimezonePicker(form) {
                activeTimezoneForm = form;
                timezonePicker?.classList.remove('is-picker-top');
                if (timezoneSearch) timezoneSearch.value = '';
                renderTimezonePicker('');
                setSheetOpen(timezonePicker, true);
            }

            function closeTimezonePicker() {
                setSheetOpen(timezonePicker, false);
                timezonePicker?.classList.remove('is-picker-top');
                activeTimezoneForm = null;
                activeCountryForm = null;
                const title = document.getElementById('mobileFacilityTimezonePickerTitle');
                if (title) title.textContent = 'Select timezone';
                if (timezoneSearch) timezoneSearch.placeholder = 'Search timezone...';
            }

            function renderCountryPicker(query = '') {
                if (!timezoneList || !activeCountryForm) return;
                const current = activeCountryForm.elements.phone_country_code?.value || '';
                const needle = String(query || '').toLowerCase();
                const visible = countryCodes.filter((item) => {
                    const haystack = `${item.iso || ''} ${item.name || ''} ${item.code || ''}`.toLowerCase();
                    return !needle || haystack.includes(needle);
                });
                timezoneList.innerHTML = visible.length ? visible.map((item) => `
                    <button type="button" class="mobile-facility-picker-item ${String(item.code) === String(current) ? 'is-active' : ''}" data-pick-workgroup-country="${esc(item.code)}" data-country-label="${esc(item.iso)} ${esc(item.code)}">
                        <span class="min-w-0">
                            <strong>${esc(item.iso)} ${esc(item.code)}</strong>
                            <span>${esc(item.name || item.iso)}</span>
                        </span>
                        ${String(item.code) === String(current) ? '<i data-lucide="check" class="h-4 w-4"></i>' : ''}
                    </button>
                `).join('') : '<div class="mobile-facilities-card mobile-facilities-empty">No country codes found.</div>';
                if (window.lucide) window.lucide.createIcons();
            }

            function openCountryPicker(form) {
                activeCountryForm = form;
                activeTimezoneForm = null;
                timezonePicker?.classList.add('is-picker-top');
                if (timezoneSearch) {
                    timezoneSearch.value = '';
                    timezoneSearch.placeholder = 'Search country or code...';
                }
                const title = document.getElementById('mobileFacilityTimezonePickerTitle');
                if (title) title.textContent = 'International number';
                renderCountryPicker('');
                setSheetOpen(timezonePicker, true);
            }

            async function postFacilityForm(formData) {
                const response = await fetch('{{ route('facilities.management') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || Number(payload.success || 0) !== 1) {
                    throw new Error(payload.message || 'Failed to save facility.');
                }
                return payload;
            }

            async function deleteFacility(id) {
                const formData = new FormData();
                formData.append('id', Number(id || 0));
                const response = await fetch('{{ url('delete-facility') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || Number(payload.success || 0) !== 1) {
                    throw new Error(payload.msg || payload.message || 'Failed to delete facility.');
                }
                return payload;
            }

            async function deleteWorkgroup(id) {
                const formData = new FormData();
                formData.append('id', Number(id || 0));
                const response = await fetch('{{ url('delete-workgroup') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || Number(payload.success || 0) !== 1) {
                    throw new Error(payload.msg || payload.message || 'Failed to delete workgroup.');
                }
                return payload;
            }

            async function saveNestedWorkgroup(form) {
                if (!currentNestedWorkgroupPayload?.id) return;
                const response = await fetch(`{{ url('api/workgroup-modal') }}/${Number(currentNestedWorkgroupPayload.id)}/save`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: new FormData(form),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || payload.success === false) {
                    throw new Error(payload.message || 'Failed to update workgroup.');
                }
                return payload;
            }

            async function openFacilityDetail(id) {
                if (!id) return;
                window.MobileFacilityModal?.open?.(id, { afterChange: () => fetchFacilities({ reset: true }) });
            }

            function renderAttentionRows(rows, mode) {
                if (!rows.length) {
                    return '<div class="mobile-facilities-card mobile-facilities-empty">No displays found.</div>';
                }
                const sortedRows = sortAttentionRows(rows);

                if (mode === 'past_issue') {
                    return `
                        <section class="mobile-facility-past-list" aria-label="Past issue displays">
                            ${sortedRows.map((item) => {
                                const issues = Array.isArray(item.attentionItems) && item.attentionItems.length
                                    ? item.attentionItems
                                    : [{
                                        title: item.latestFailedHistoryName || item.pastIssueText || item.attentionText || 'Past issue on record',
                                        performedAt: item.latestFailedHistoryAt || item.updatedAt || '-',
                                        details: item.unresolvedHistoryNames || [],
                                    }];
                                const primaryIssue = issues[0] || {};
                                const detailItems = issues.flatMap((issue) => Array.isArray(issue.details) ? issue.details : []).filter(Boolean);
                                const fallbackDetails = detailItems.length ? detailItems : [item.latestFailedCheckText || item.pastIssueText || item.attentionText || 'Unresolved issue'];
                                const historyId = Number(primaryIssue.historyId || item.latestFailedHistoryId || 0);
                                const displayId = Number(item.id || item.displayId || 0);
                                return `
                                    <article class="mobile-facility-past-card">
                                        <div class="mobile-facility-past-main">
                                            <span class="min-w-0">
                                                <span class="mobile-facility-past-kicker">Display</span>
                                                <button type="button" class="mobile-facility-past-title" data-open-display-detail="${displayId}">${esc(item.displayName || item.name || '-')}</button>
                                                <span class="mobile-facility-past-meta">${esc([item.facName, item.wgName, item.wsName].filter(Boolean).join(' • ') || '-')}</span>
                                                <span class="mobile-facility-past-meta">Last Sync: ${esc(item.updatedAt || '-')}</span>
                                            </span>
                                            <span class="mobile-facility-attention-pill past_issue">Past</span>
                                        </div>
                                        <div class="mobile-facility-past-issue">
                                            <span class="min-w-0">
                                                <span class="mobile-facility-past-kicker">Past issue</span>
                                                <strong class="mobile-facility-past-issue-title">${esc(primaryIssue.title || item.latestFailedHistoryName || 'Past issue')}</strong>
                                                <span class="mobile-facility-past-date">${esc(primaryIssue.performedAt || item.latestFailedHistoryAt || '-')}</span>
                                            </span>
                                            ${historyId ? `<a class="mobile-facility-report-button" href="/histories/${historyId}/preview" target="_blank" rel="noopener">Full Report</a>` : ''}
                                        </div>
                                        <div class="mobile-facility-past-detail-list">
                                            <span class="mobile-facility-past-kicker">Unresolved details</span>
                                            ${fallbackDetails.slice(0, 5).map((detail) => `
                                                <div class="mobile-facility-past-detail">
                                                    <span>${esc(detail || '-')}</span>
                                                    <b class="mobile-facility-past-status">Not OK</b>
                                                </div>
                                            `).join('')}
                                        </div>
                                    </article>
                                `;
                            }).join('')}
                        </section>
                    `;
                }

                return `
                    <section class="mobile-facility-current-list" aria-label="Current Not OK displays">
                        ${sortedRows.map((item) => {
                            const displayLabel = String(item.displayName || item.name || '-');
                            const labelMatch = displayLabel.match(/^(.*?)\s*\(([^()]*)\)\s*$/);
                            const displayName = labelMatch ? labelMatch[1] : displayLabel;
                            const serial = labelMatch ? labelMatch[2] : '';
                            const issueItems = Array.isArray(item.attentionItems) ? item.attentionItems : [];
                            const detailRows = issueItems.flatMap((issue) => {
                                const details = Array.isArray(issue.details) ? issue.details : [];
                                return details.map((detail) => ({ label: detail, value: '-', status: 'Not OK' }));
                            }).filter((entry) => entry.label);
                            const latestIssue = issueItems.find((issue) => Number(issue?.historyId || 0)) || issueItems[0] || null;
                            const reportId = Number(latestIssue?.historyId || item.latestFailedHistoryId || 0);
                            const readableErrorRows = Array.isArray(item.errors)
                                ? item.errors.map((entry) => {
                                    if (typeof entry === 'string') return entry;
                                    return entry?.text || entry?.error || entry?.message || entry?.name || '';
                                }).map((entry) => String(entry || '').trim())
                                    .filter((entry) => entry && !/^[0-9]+$/.test(entry))
                                    .map((label) => ({ label, value: '-', status: 'Not OK' }))
                                : [];
                            const fallbackRows = [
                                item.latestFailedCheckText,
                                item.attentionText,
                            ].filter((value, pos, arr) => value && arr.indexOf(value) === pos).map((raw) => {
                                const text = String(raw || '').trim();
                                const parts = text.includes(':') ? text.split(':') : [];
                                return {
                                    label: parts.length > 1 ? parts.shift().trim() : text,
                                    value: parts.length ? parts.join(':').trim() : '-',
                                    status: 'Not OK',
                                };
                            });
                            const mergedRows = detailRows.concat(readableErrorRows).filter((entry, index, source) => {
                                const label = String(entry.label || '').trim();
                                return label && source.findIndex((candidate) => String(candidate.label || '').trim() === label) === index;
                            });
                            const details = mergedRows.length ? mergedRows : fallbackRows;
                            const relatedName = item.latestFailedHistoryName || latestIssue?.title || item.attentionText || 'Latest failed result';
                            const relatedAt = item.latestFailedHistoryAt || latestIssue?.performedAt || item.updatedAt || '-';
                            const context = [item.facName, item.wgName, item.wsName].filter(Boolean).join(' - ') || '-';
                            return `
                                <details class="mobile-facility-current-card">
                                    <summary class="mobile-facility-current-summary">
                                        <span class="mobile-facility-current-chevron"><i data-lucide="chevron-down" class="h-4 w-4"></i></span>
                                        <span class="min-w-0">
                                            <span class="mobile-facility-current-title">${esc(displayName)}${serial ? `<span class="mobile-facility-current-serial">${esc(serial)}</span>` : ''}</span>
                                            <span class="mobile-facility-current-context">${esc(context)}</span>
                                        </span>
                                        <span class="mobile-facility-current-side">
                                            <span class="mobile-facility-current-date">${esc(item.updatedAt || item.latestFailedHistoryAt || '-')}</span>
                                            <span class="mobile-facility-attention-pill failed">Not OK</span>
                                        </span>
                                    </summary>
                                    <div class="mobile-facility-current-body">
                                        <div class="mobile-facility-current-scope">
                                            <span><span class="mobile-facility-past-kicker">Facility</span><b>${esc(item.facName || '-')}</b></span>
                                            <span><span class="mobile-facility-past-kicker">Workgroup</span><b>${esc(item.wgName || '-')}</b></span>
                                            <span><span class="mobile-facility-past-kicker">Workstation</span><b>${esc(item.wsName || '-')}</b></span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="mobile-facility-past-kicker">Evidence - Reported reason</span>
                                            <span class="mobile-facility-attention-pill">${details.length || 1} item${details.length === 1 ? '' : 's'}</span>
                                        </div>
                                        <div class="mobile-facility-current-detail-list">
                                            ${(details.length ? details : [{ label: 'Display status requires review.', value: '-', status: 'Not OK' }]).slice(0, 6).map((detail) => `
                                                <div class="mobile-facility-current-detail">
                                                    <span>${esc(detail.label || '-')}</span>
                                                    <b class="mobile-facility-current-value">${esc(detail.value || '-')}</b>
                                                    <b class="mobile-facility-past-status">${esc(detail.status || 'Not OK')}</b>
                                                </div>
                                            `).join('')}
                                        </div>
                                        <div class="mobile-facility-current-related">
                                            <span class="min-w-0">
                                                <span class="mobile-facility-past-kicker">Latest related result</span>
                                                <b class="mobile-facility-current-title">${esc(relatedName)}</b>
                                                <span class="mobile-facility-current-context">${esc(relatedAt)}</span>
                                            </span>
                                            <span class="flex shrink-0 items-center gap-2">
                                                ${reportId ? `<a class="mobile-facility-current-open pdf" href="/histories/${reportId}/preview" target="_blank" rel="noopener" aria-label="Open PDF report"><i data-lucide="file-text" class="h-4 w-4"></i></a>` : ''}
                                                <button type="button" class="mobile-facility-current-open is-wide" data-open-display-detail="${Number(item.id || item.displayId || 0)}">Open Display</button>
                                            </span>
                                        </div>
                                    </div>
                                </details>
                            `;
                        }).join('')}
                    </section>
                `;
            }

            function renderDisplayDetail(payload) {
                const hierarchy = payload.hierarchy || {};
                const history = payload.history || {};
                const running = payload.runningHours || {};
                const specGrid = (items) => `
                    <section class="mobile-facility-display-spec-grid">
                        ${items.map(([label, value]) => `
                            <div class="mobile-facility-display-spec-cell">
                                <span class="mobile-facility-display-spec-key">${esc(label)}</span>
                                <strong class="mobile-facility-display-spec-val">${esc(value || '-')}</strong>
                            </div>
                        `).join('')}
                    </section>
                `;
                const metrics = [
                    ['Passed', Number(history.passed || 0)],
                    ['Failed', Number(history.failed || 0)],
                    ['Pass rate', `${Number(history.passRate || 0)}%`],
                    ['Records', Number(history.total || 0)],
                ];
                const technicalFields = [
                    ['Manufacturer', payload.manufacturer || '-'],
                    ['Model', payload.model || '-'],
                    ['Serial', payload.serial || '-'],
                    ['Inventory', payload.inventoryNumber || '-'],
                    ['Resolution', payload.resolution || '-'],
                    ['Type', payload.typeOfDisplay || '-'],
                    ['Technology', payload.displayTechnology || '-'],
                    ['Screen size', payload.screenSize || '-'],
                ];
                const runtimeFields = [
                    ['Latest reported', running.latestReported || '-'],
                    ['Peak runtime', running.peakReported || '-'],
                    ['Entries', running.recordCount || 0],
                    ['Last report', running.lastReportedAt || '-'],
                    ['Last sync', running.lastSyncUpdate || payload.lastSync || '-'],
                    ['Tracking window', running.trackingWindow || '-'],
                    ['Purchase date', payload.purchaseDate || '-'],
                    ['Replacement', payload.expectedReplacementDate || '-'],
                ];
                const timeline = Array.isArray(history.timeline) ? history.timeline.slice(-6) : [];
                const renderMetrics = () => `
                    <div class="mobile-facility-display-metrics">
                        ${metrics.map(([label, value]) => `
                            <div class="mobile-facility-display-metric">
                                <strong>${esc(value)}</strong>
                                <span>${esc(label)}</span>
                            </div>
                        `).join('')}
                    </div>
                `;

                return `
                    <div class="mobile-facility-display-panel is-active" data-facility-display-panel="overview">
                        <section class="mobile-facility-display-hero">
                            <div class="mobile-facility-display-title-row">
                                <span class="mobile-facility-display-icon"><i data-lucide="monitor" class="h-5 w-5"></i></span>
                                <span class="min-w-0">
                                    <p class="mobile-facilities-kicker">Display settings</p>
                                    <h3 class="mobile-facility-display-title">${esc(payload.name || 'Display detail')}</h3>
                                    <p class="mobile-facility-display-subtitle">${esc(payload.serial || payload.model || '-')}</p>
                                </span>
                            </div>
                            <div class="mobile-facility-display-badges">
                                <span class="mobile-facility-display-badge ${payload.connectedTone === 'success' ? 'ok' : 'warn'}"><i data-lucide="circle" class="h-2.5 w-2.5"></i>${esc(payload.connectedLabel || 'Online')}</span>
                                <span class="mobile-facility-display-badge blue"><i data-lucide="refresh-cw" class="h-3 w-3"></i>Synced</span>
                                <span class="mobile-facility-display-badge warn"><i data-lucide="clock" class="h-3 w-3"></i>${esc(running.latestReported || '0 h')}</span>
                                <span class="mobile-facility-display-badge ${payload.statusTone === 'success' ? 'ok' : 'danger'}">${esc(payload.statusTone === 'success' ? 'OK' : 'Not OK')}</span>
                            </div>
                        </section>
                        <section class="mobile-facility-display-path">
                            <span class="mobile-facility-display-node">${esc(hierarchy.facility?.name || '-')}</span>
                            <span class="mobile-facility-meta">&rsaquo;</span>
                            <span class="mobile-facility-display-node">${esc(hierarchy.workgroup?.name || '-')}</span>
                            <span class="mobile-facility-meta">&rsaquo;</span>
                            <span class="mobile-facility-display-node">${esc(hierarchy.workstation?.name || '-')}</span>
                            <span class="mobile-facility-meta">&rsaquo;</span>
                            <span class="mobile-facility-display-node current">${esc(payload.model || payload.name || '-')}</span>
                        </section>
                        ${renderMetrics()}
                        <p class="mobile-facility-display-section-label"><i data-lucide="cpu" class="h-3 w-3"></i>Technical summary</p>
                        ${specGrid(technicalFields)}
                        <p class="mobile-facility-display-section-label"><i data-lucide="settings" class="h-3 w-3"></i>Display options</p>
                        ${specGrid([
                            ['Exclude', payload.exclude ? 'Yes' : 'No'],
                            ['Graphicboard LUTs', payload.graphicboardOnly ? 'Enabled' : 'Disabled'],
                            ['Internal Sensor', payload.internalSensor ? 'Enabled' : 'Disabled'],
                            ['Current LUT', payload.currentLut || '-'],
                            ['Backlight Stabilization', payload.backlightStabilization || '-'],
                            ['Installation Date', payload.installationDate || '-'],
                        ])}
                    </div>
                    <div class="mobile-facility-display-panel" data-facility-display-panel="calibration">
                        <section class="mobile-facility-display-trend">
                            <p class="mobile-facilities-kicker">Recent calibration history</p>
                            <h3 class="mobile-facility-display-title">${esc(history.timelineTitle || 'Calibration performance')}</h3>
                            <p class="mobile-facility-meta" style="white-space:normal">Current success ratio in selected period.</p>
                        </section>
                        ${renderMetrics()}
                        <p class="mobile-facility-display-section-label"><i data-lucide="bar-chart-3" class="h-3 w-3"></i>Monthly breakdown</p>
                        ${timeline.length ? `
                            <section class="mobile-facility-display-month-list">
                                ${timeline.map((row) => {
                                    const total = Math.max(1, Number(row.total || 0));
                                    const passPct = Math.round((Number(row.passed || 0) / total) * 100);
                                    return `
                                        <div class="mobile-facility-display-month-row">
                                            <span>${esc(row.label || row.rangeLabel || '-')}</span>
                                            <span class="mobile-facility-display-month-track">
                                                <span class="mobile-facility-display-month-pass" style="width:${passPct}%"></span>
                                                <span class="mobile-facility-display-month-fail" style="width:${100 - passPct}%"></span>
                                            </span>
                                            <strong>${Number(row.total || 0)}</strong>
                                        </div>
                                    `;
                                }).join('')}
                            </section>
                        ` : '<div class="mobile-facilities-card mobile-facilities-empty">No calibration history available.</div>'}
                    </div>
                    <div class="mobile-facility-display-panel" data-facility-display-panel="runtime">
                        <section class="mobile-facility-display-runtime-hero">
                            <p class="mobile-facilities-kicker">Latest reported runtime</p>
                            <div class="mobile-facility-display-runtime-big">${esc(running.latestReported || '0 h')}</div>
                            <p class="mobile-facility-meta">Latest synced device runtime.</p>
                        </section>
                        ${specGrid(runtimeFields)}
                        <p class="mobile-facility-display-section-label"><i data-lucide="calendar" class="h-3 w-3"></i>Lifecycle</p>
                        ${specGrid([
                            ['Initial Value', payload.initialValue || '-'],
                            ['Expected Value', payload.expectedValue || '-'],
                            ['Annual Straight Line', payload.annualStraightLine || '-'],
                            ['Monthly Straight Line', payload.monthlyStraightLine || '-'],
                            ['Current Value', payload.currentValue || '-'],
                        ])}
                    </div>
                `;
            }

            async function openDisplayDetail(displayId) {
                const id = Number(displayId || 0);
                if (!id) return;
                setInlineLoading(true, 'Preparing display detail...');
                try {
                    const response = await fetch(`{{ url('api/display-modal') }}/${id}`, { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load display detail.');
                    displayTitle.textContent = payload.name || 'Display detail';
                    displayBody.innerHTML = renderDisplayDetail(payload);
                    activateDisplayTab('overview');
                    if (displayBody) displayBody.scrollTop = 0;
                    setSheetOpen(attentionModal, false);
                    displayModal.classList.remove('is-compact');
                    setSheetOpen(displayModal, true);
                } catch (error) {
                    displayTitle.textContent = 'Display detail';
                    displayBody.innerHTML = `<div class="mobile-facilities-card mobile-facilities-empty">${esc(error.message || 'Unable to load display detail.')}</div>`;
                    setSheetOpen(attentionModal, false);
                    displayModal.classList.add('is-compact');
                    setSheetOpen(displayModal, true);
                } finally {
                    setInlineLoading(false);
                }
                if (window.lucide) window.lucide.createIcons();
            }
            async function openAttention(id, name, mode, total) {
                setInlineLoading(true, mode === 'past_issue' ? 'Preparing past issues...' : 'Preparing Not OK displays...');
                try {
                    const url = new URL('{{ url('api/displays') }}', window.location.origin);
                    url.searchParams.set('facility_id', Number(id));
                    url.searchParams.set('type', mode === 'past_issue' ? 'past_issue' : 'failed');
                    url.searchParams.set('sort', 'updated_at');
                    url.searchParams.set('order', 'desc');
                    url.searchParams.set('limit', Math.max(10, Number(total || 10)));
                    url.searchParams.set('page', 1);
                    const response = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load displays.');
                    const rows = Array.isArray(payload.data) ? payload.data : [];
                    attentionTitle.textContent = `${mode === 'past_issue' ? 'Past issue' : 'Not OK'} - ${name || 'Facility'}`;
                    attentionBody.innerHTML = renderAttentionRows(rows, mode);
                    attentionModal.classList.remove('is-compact');
                    setSheetOpen(attentionModal, true);
                } catch (error) {
                    attentionTitle.textContent = mode === 'past_issue' ? 'Past issue displays' : 'Displays not OK';
                    attentionBody.innerHTML = `<div class="mobile-facilities-card mobile-facilities-empty">${esc(error.message || 'Unable to load displays.')}</div>`;
                    attentionModal.classList.add('is-compact');
                    setSheetOpen(attentionModal, true);
                } finally {
                    setInlineLoading(false);
                }
                if (window.lucide) window.lucide.createIcons();
            }

            list?.addEventListener('click', function (event) {
                const attentionButton = event.target.closest('[data-open-attention]');
                if (attentionButton) {
                    event.preventDefault();
                    event.stopPropagation();
                    window.MobileDisplayIssueModal?.open?.({
                        scope: 'facility',
                        id: Number(attentionButton.dataset.facilityId || 0),
                        name: attentionButton.dataset.facilityName || '',
                        mode: attentionButton.dataset.openAttention || 'failed',
                        count: Number(attentionButton.dataset.count || 10),
                    });
                    return;
                }
                const detailButton = event.target.closest('[data-open-facility-detail]');
                if (detailButton) {
                    openFacilityDetail(Number(detailButton.dataset.openFacilityDetail || 0));
                    return;
                }
                const card = event.target.closest('[data-open-facility-card]');
                if (card) {
                    openFacilityDetail(Number(card.dataset.openFacilityCard || 0));
                }
            });

            document.querySelector('[data-close-facility-detail]')?.addEventListener('click', () => setSheetOpen(detailModal, false));
            document.querySelector('[data-close-facility-attention]')?.addEventListener('click', () => setSheetOpen(attentionModal, false));
            document.querySelectorAll('[data-close-facility-display]').forEach((button) => {
                button.addEventListener('click', () => setSheetOpen(displayModal, false));
            });
            displayModal?.querySelectorAll('[data-facility-display-tab]').forEach((button) => {
                button.addEventListener('click', () => activateDisplayTab(button.dataset.facilityDisplayTab || 'overview'));
            });
            displayHistoryButton?.addEventListener('click', () => activateDisplayTab('calibration'));
            detailModal?.addEventListener('click', (event) => { if (event.target === detailModal) setSheetOpen(detailModal, false); });
            attentionModal?.addEventListener('click', (event) => { if (event.target === attentionModal) setSheetOpen(attentionModal, false); });
            displayModal?.addEventListener('click', (event) => { if (event.target === displayModal) setSheetOpen(displayModal, false); });
            timezonePicker?.addEventListener('click', (event) => { if (event.target === timezonePicker) closeTimezonePicker(); });
            workgroupModal?.addEventListener('click', (event) => { if (event.target === workgroupModal) setSheetOpen(workgroupModal, false); });
            document.querySelector('[data-close-facility-workgroup]')?.addEventListener('click', () => setSheetOpen(workgroupModal, false));
            workgroupBody?.addEventListener('click', async (event) => {
                if (event.target.closest('[data-edit-nested-workgroup]')) {
                    if (!currentNestedWorkgroupPayload) return;
                    setNestedWorkgroupEditMode(true);
                    if (workgroupTitle) workgroupTitle.textContent = `Edit ${currentNestedWorkgroupPayload.name || 'workgroup'}`;
                    if (workgroupBody) workgroupBody.innerHTML = renderNestedWorkgroupEditForm(currentNestedWorkgroupPayload);
                    if (window.lucide) window.lucide.createIcons();
                    return;
                }
                const countryPicker = event.target.closest('[data-open-nested-workgroup-country-picker]');
                if (countryPicker) {
                    const form = countryPicker.closest('#mobileNestedWorkgroupEditForm');
                    if (form) openCountryPicker(form);
                    return;
                }
                if (event.target.closest('[data-cancel-nested-workgroup-edit]')) {
                    if (!currentNestedWorkgroupPayload) return;
                    setNestedWorkgroupEditMode(false);
                    if (workgroupTitle) workgroupTitle.textContent = currentNestedWorkgroupPayload.name || 'Workgroup detail';
                    if (workgroupBody) workgroupBody.innerHTML = renderNestedWorkgroup(currentNestedWorkgroupPayload);
                    if (window.lucide) window.lucide.createIcons();
                    return;
                }
                if (event.target.closest('[data-delete-nested-workgroup]')) {
                    if (!currentNestedWorkgroupPayload?.id) return;
                    const confirmed = await window.mobileConfirmDelete?.({
                        title: 'Delete workgroup?',
                        message: `Delete "${currentNestedWorkgroupPayload.name || 'this workgroup'}"? This cannot be undone.`,
                        confirmLabel: 'Delete',
                    });
                    if (!confirmed) return;
                    try {
                        const payload = await deleteWorkgroup(currentNestedWorkgroupPayload.id);
                        window.notify && window.notify('success', payload.msg || 'Workgroup deleted successfully.');
                        setSheetOpen(workgroupModal, false);
                        if (currentFacilityPayload?.id) openFacilityDetail(currentFacilityPayload.id);
                    } catch (error) {
                        window.notify && window.notify('failed', error.message || 'Failed to delete workgroup.');
                    }
                }
            });
            workgroupBody?.addEventListener('submit', async (event) => {
                const form = event.target.closest('#mobileNestedWorkgroupEditForm');
                if (!form) return;
                event.preventDefault();
                try {
                    await saveNestedWorkgroup(form);
                    window.notify && window.notify('success', 'Workgroup updated successfully.');
                    await openNestedWorkgroup(currentNestedWorkgroupPayload.id);
                    if (currentFacilityPayload?.id) openFacilityDetail(currentFacilityPayload.id);
                } catch (error) {
                    window.notify && window.notify('failed', error.message || 'Failed to update workgroup.');
                }
            });
            document.querySelector('[data-close-facility-timezone-picker]')?.addEventListener('click', closeTimezonePicker);
            timezoneSearch?.addEventListener('input', function () {
                if (activeCountryForm) renderCountryPicker(this.value || '');
                else renderTimezonePicker(this.value || '');
            });
            timezoneList?.addEventListener('click', (event) => {
                const country = event.target.closest('[data-pick-workgroup-country]');
                if (country && activeCountryForm) {
                    const value = country.dataset.pickWorkgroupCountry || '';
                    if (activeCountryForm.elements.phone_country_code) activeCountryForm.elements.phone_country_code.value = value;
                    const label = activeCountryForm.querySelector('[data-nested-country-code-label]');
                    if (label) label.textContent = country.dataset.countryLabel || value;
                    closeTimezonePicker();
                    return;
                }
                const item = event.target.closest('[data-pick-facility-timezone]');
                if (!item || !activeTimezoneForm) return;
                const value = item.dataset.pickFacilityTimezone || '';
                if (activeTimezoneForm.elements.timezone) activeTimezoneForm.elements.timezone.value = value;
                const label = activeTimezoneForm.querySelector('[data-facility-timezone-label]');
                if (label) label.textContent = value || item.dataset.timezoneLabel || 'Select timezone';
                closeTimezonePicker();
            });
            attentionBody?.addEventListener('click', (event) => {
                const trigger = event.target.closest('[data-open-display-detail]');
                if (trigger) {
                    event.preventDefault();
                    event.stopPropagation();
                    const displayId = Number(trigger.dataset.openDisplayDetail || 0);
                    if (window.MobileDisplayModal?.open) {
                        window.MobileDisplayModal.open(displayId);
                    } else {
                        openDisplayDetail(displayId);
                    }
                }
            });
            detailBody?.addEventListener('click', async (event) => {
                if (event.target.closest('[data-edit-facility]')) {
                    if (!currentFacilityPayload) return;
                    setFacilityEditMode(true);
                    detailTitle.textContent = `Edit ${currentFacilityPayload.name || 'facility'}`;
                    detailBody.innerHTML = renderEditForm(currentFacilityPayload);
                    if (window.lucide) window.lucide.createIcons();
                    return;
                }

                const timezoneTrigger = event.target.closest('[data-open-facility-timezone-picker]');
                if (timezoneTrigger) {
                    const form = timezoneTrigger.closest('#mobileFacilityEditForm');
                    if (form) openTimezonePicker(form);
                    return;
                }

                if (event.target.closest('[data-cancel-facility-edit]')) {
                    if (!currentFacilityPayload) return;
                    setFacilityEditMode(false);
                    detailTitle.textContent = currentFacilityPayload.name || 'Facility detail';
                    detailBody.innerHTML = renderDetail(currentFacilityPayload);
                    if (window.lucide) window.lucide.createIcons();
                    return;
                }

                if (event.target.closest('[data-delete-facility]')) {
                    if (!currentFacilityPayload) return;
                    const confirmed = await window.mobileConfirmDelete?.({
                        title: 'Delete facility?',
                        message: `Delete "${currentFacilityPayload.name || 'this facility'}"? This cannot be undone.`,
                        confirmLabel: 'Delete',
                    });
                    if (!confirmed) return;
                    try {
                        const payload = await deleteFacility(currentFacilityPayload.id);
                        window.notify && window.notify('success', payload.msg || 'Facility deleted successfully.');
                        window.location.reload();
                    } catch (error) {
                        window.notify && window.notify('failed', error.message || 'Failed to delete facility.');
                    }
                }

                const nestedWorkgroup = event.target.closest('[data-open-nested-workgroup]');
                if (nestedWorkgroup) {
                    event.preventDefault();
                    event.stopPropagation();
                    window.MobileWorkgroupModal?.open?.(Number(nestedWorkgroup.dataset.openNestedWorkgroup || 0), {
                        afterChange: () => currentFacilityPayload?.id && openFacilityDetail(currentFacilityPayload.id),
                    });
                }
            });
            confirmCancel?.addEventListener('click', closeConfirm);
            confirmClose?.addEventListener('click', closeConfirm);
            confirmModal?.addEventListener('click', (event) => { if (event.target === confirmModal) closeConfirm(); });
            confirmProceed?.addEventListener('click', async () => {
                if (!pendingConfirmAction) return;
                const action = pendingConfirmAction;
                pendingConfirmAction = null;
                confirmProceed.disabled = true;
                try {
                    await action();
                    closeConfirm();
                } finally {
                    confirmProceed.disabled = false;
                }
            });
            detailBody?.addEventListener('submit', (event) => {
                const form = event.target.closest('#mobileFacilityEditForm');
                if (!form) return;
                event.preventDefault();
                const formData = new FormData(form);
                showConfirm({
                    title: 'Save changes',
                    kicker: 'Confirm update',
                    copy: `Save changes to "${formData.get('name') || 'this facility'}"?`,
                    proceedLabel: 'Save',
                    action: async () => {
                        try {
                            const payload = await postFacilityForm(formData);
                            window.notify && window.notify('success', payload.message || 'Facility updated successfully.');
                            window.location.reload();
                        } catch (error) {
                            window.notify && window.notify('failed', error.message || 'Failed to update facility.');
                        }
                    },
                });
            });

            if (canCreate) {
                const modal = document.getElementById('mobileFacilityAddModal');
                const open = document.getElementById('mobileFacilityAddButton');
                const close = document.getElementById('mobileFacilityAddClose');
                const form = document.getElementById('mobileFacilityAddForm');
                const setOpen = (value) => setSheetOpen(modal, value);

                open?.addEventListener('click', () => setOpen(true));
                close?.addEventListener('click', () => setOpen(false));
                modal?.addEventListener('click', (event) => {
                    if (event.target === modal) setOpen(false);
                });
                form?.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    const button = form.querySelector('button[type="submit"]');
                    button.disabled = true;
                    button.textContent = 'Creating...';
                    try {
                        const response = await fetch('{{ route('facilities.management') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                            },
                            body: new FormData(form),
                        });
                        const payload = await response.json().catch(() => ({}));
                        if (!response.ok || Number(payload.success || 0) !== 1) {
                            throw new Error(payload.message || 'Failed to create facility.');
                        }
                        window.notify && window.notify('success', payload.message || 'Facility created successfully.');
                        window.location.reload();
                    } catch (error) {
                        window.notify && window.notify('failed', error.message || 'Failed to create facility.');
                    } finally {
                        button.disabled = false;
                        button.textContent = 'Create facility';
                    }
                });
            }
        })();
    </script>
@endpush


