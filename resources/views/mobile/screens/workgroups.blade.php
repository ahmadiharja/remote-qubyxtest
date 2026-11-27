@extends('mobile.layouts.app')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/js/intlTelInput.min.js"></script>
    <style>
        #mobile-main-content {
            padding: 0 0 calc(6.2rem + env(safe-area-inset-bottom)) !important;
            background:
                radial-gradient(circle at 88% 0%, rgba(14,165,233,0.12), transparent 28%),
                linear-gradient(180deg, #f9fbfd 0%, #eef5fa 46%, #f8fafc 100%) !important;
        }

        .mobile-workgroups-screen {
            box-sizing: border-box;
            display: grid;
            gap: 0.64rem;
            align-content: start;
            grid-auto-rows: max-content;
            width: 100%;
            max-width: 100%;
            min-height: calc(100vh - 5rem);
            padding: max(1.1rem, env(safe-area-inset-top)) 20px 1rem;
            overflow-x: hidden;
        }

        .mobile-workgroups-screen > * {
            min-width: 0;
            max-width: 100%;
        }

        .mobile-workgroups-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .mobile-workgroups-top h1 {
            margin: 0;
            font-size: var(--type-page);
            font-weight: var(--type-weight-strong);
            line-height: 1;
            letter-spacing: -0.06em;
            color: #111827;
        }

        .mobile-workgroups-header-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .mobile-workgroups-header-btn {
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

        .mobile-workgroups-header-btn .notif-dot {
            position: absolute;
            top: 0.52rem;
            right: 0.5rem;
            width: 0.42rem;
            height: 0.42rem;
            border: 1.5px solid #fff;
            border-radius: 999px;
            background: #e11d48;
        }

        .mobile-workgroups-search {
            display: flex;
            align-items: center;
            gap: 0.56rem;
            height: 2.72rem;
            border: 1px solid rgba(203,213,225,0.74);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0 0.78rem;
            color: #64748b;
            box-shadow: 0 8px 20px rgba(15,23,42,0.035);
        }

        .mobile-workgroups-search input {
            min-width: 0;
            width: 100%;
            border: 0;
            outline: 0;
            background: transparent;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-workgroups-control-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.52rem;
        }

        .mobile-workgroups-facility-button {
            display: flex;
            width: 100%;
            height: 2.58rem;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 999px;
            background: rgba(255,255,255,0.94);
            padding: 0 0.86rem;
            box-shadow: 0 8px 20px rgba(15,23,42,0.03);
            color: #475569;
        }

        .mobile-workgroups-facility-button span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .mobile-workgroups-picker-search {
            display: flex;
            align-items: center;
            gap: 0.52rem;
            min-height: 2.52rem;
            border: 1px solid rgba(203,213,225,0.76);
            border-radius: 0.74rem;
            background: #fff;
            padding: 0 0.74rem;
            color: #64748b;
        }

        .mobile-workgroups-picker-search input {
            min-width: 0;
            width: 100%;
            border: 0;
            outline: 0;
            background: transparent;
            font-size: var(--type-section);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-workgroups-picker-list {
            display: grid;
            gap: 0.34rem;
            margin-top: 0.64rem;
            padding-bottom: 0.6rem;
        }

        .mobile-workgroups-picker-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.74rem;
            min-height: 2.74rem;
            border: 1px solid rgba(203,213,225,0.68);
            border-radius: 0.78rem;
            background: rgba(255,255,255,0.96);
            padding: 0 0.82rem;
            text-align: left;
            color: #334155;
        }

        .mobile-workgroups-picker-item strong {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        .mobile-workgroups-picker-item.is-active {
            border-color: rgba(2,132,199,0.34);
            background: rgba(2,132,199,0.08);
            color: #0284c7;
        }

        .mobile-workgroups-filters {
            display: flex;
            gap: 0.42rem;
            align-items: center;
            overflow-x: auto;
            padding: 0.04rem 0 0.12rem;
            scrollbar-width: none;
        }

        .mobile-workgroups-filters::-webkit-scrollbar { display: none; }

        .mobile-workgroups-filter {
            flex: 0 0 auto;
            height: 2rem;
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

        .mobile-workgroups-filter.is-active {
            border-color: rgba(2,132,199,0.34);
            background: rgba(2,132,199,0.09);
            color: #0284c7;
        }

        .mobile-workgroups-list {
            display: grid;
            gap: 0.56rem;
            align-content: start;
        }

        .mobile-workgroups-card {
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.82rem;
            background: rgba(255,255,255,0.96);
            box-shadow: 0 8px 20px rgba(15,23,42,0.035);
            overflow: hidden;
            align-self: start;
        }

        .mobile-workgroups-row {
            display: grid;
            grid-template-columns: auto minmax(0,1fr);
            gap: 0.62rem;
            align-items: start;
            width: 100%;
            min-height: 0;
            padding: 0.62rem 0.68rem;
            text-align: left;
            cursor: pointer;
        }

        .mobile-workgroups-icon {
            display: inline-flex;
            width: 2.28rem;
            height: 2.28rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.64rem;
            background: rgba(14,165,233,0.1);
            color: #0284c7;
            margin-top: 0.18rem;
        }

        .mobile-workgroups-name {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.035em;
            color: #111827;
        }

        .mobile-workgroups-meta {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            margin-top: 0.12rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-workgroups-divider {
            height: 1px;
            margin: 0.42rem 0 0.34rem;
            background: rgba(203,213,225,0.74);
        }

        .mobile-workgroups-counts {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.34rem;
            align-items: center;
            overflow: hidden;
        }

        .mobile-workgroups-subtle {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-workgroups-issue-actions {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.34rem;
            margin-top: 0.4rem;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .mobile-workgroups-issue-actions::-webkit-scrollbar { display: none; }

        .mobile-workgroups-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 999px;
            padding: 0.28rem 0.55rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.04em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .mobile-workgroups-pill.ok { background: #ecfdf5; color: #047857; }
        .mobile-workgroups-pill.failed { background: #fff1f2; color: #e11d48; }
        .mobile-workgroups-pill.past { background: #fff7ed; color: #c2410c; }
        .mobile-workgroups-pill.neutral { background: #f1f5f9; color: #475569; }

        .mobile-workgroups-empty,
        .mobile-workgroups-loading {
            border: 1px dashed rgba(148,163,184,0.3);
            border-radius: 0.82rem;
            background: rgba(255,255,255,0.76);
            padding: 0.85rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
            text-align: center;
        }

        .mobile-workgroups-skeleton {
            min-height: 5.7rem;
            border-radius: 0.78rem;
            background: linear-gradient(90deg, rgba(255,255,255,0.82), rgba(226,232,240,0.82), rgba(255,255,255,0.82));
            background-size: 220% 100%;
            animation: mobileWorkgroupsShimmer 1.15s linear infinite;
        }

        @keyframes mobileWorkgroupsShimmer {
            to { background-position: -220% 0; }
        }

        .mobile-workgroups-modal-overlay {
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

        .mobile-workgroups-modal-overlay.is-open {
            visibility: visible;
            opacity: 1;
            pointer-events: auto;
        }

        .mobile-workgroups-sheet {
            position: fixed;
            left: 50%;
            right: auto;
            bottom: 0;
            z-index: 9801;
            width: min(100vw, 440px);
            height: min(78dvh, 680px);
            max-height: 84dvh;
            display: flex;
            flex-direction: column;
            border-radius: 1.1rem 1.1rem 0 0;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            box-shadow: 0 -22px 60px rgba(15,23,42,0.18);
            overflow: hidden;
            transform: translate3d(-50%, 105%, 0);
            opacity: 0.98;
            transition: transform 360ms cubic-bezier(0.32, 0.72, 0, 1), opacity 220ms ease;
            will-change: transform;
        }

        .mobile-workgroups-modal-overlay.is-open .mobile-workgroups-sheet {
            transform: translate3d(-50%, 0, 0);
            opacity: 1;
        }

        .mobile-workgroups-handle {
            width: 2.2rem;
            height: 0.22rem;
            margin: 0.58rem auto 0.28rem;
            border-radius: 999px;
            background: #cbd5e1;
            flex: 0 0 auto;
        }

        .mobile-workgroups-sheet-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            padding: 0.48rem 1rem 0.8rem;
            border-bottom: 1px solid rgba(203,213,225,0.65);
            background: rgba(255,255,255,0.96);
        }

        .mobile-workgroups-sheet-title {
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-card);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.055em;
            color: #111827;
        }

        .mobile-workgroups-close {
            display: inline-flex;
            width: 2.55rem;
            height: 2.55rem;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(203,213,225,0.72);
            border-radius: 0.78rem;
            background: rgba(248,250,252,0.95);
            color: #475569;
            flex: 0 0 auto;
        }

        .mobile-workgroups-sheet-body {
            min-height: 0;
            overflow: auto;
            padding: 0.82rem 1rem calc(1.1rem + env(safe-area-inset-bottom));
            background: linear-gradient(180deg, #f8fafc 0%, #eef4f8 100%);
        }

        .mobile-workgroups-detail-card,
        .mobile-workgroups-attention-card {
            border: 1px solid rgba(203,213,225,0.78);
            border-radius: 0.82rem;
            background: rgba(255,255,255,0.96);
            padding: 0.78rem;
            box-shadow: 0 8px 18px rgba(15,23,42,0.035);
        }

        .mobile-workgroups-detail-grid {
            display: grid;
            grid-template-columns: repeat(2,minmax(0,1fr));
            gap: 1px;
            overflow: hidden;
            padding: 0;
            background: rgba(203,213,225,0.72);
        }

        .mobile-workgroups-detail-cell {
            background: #fff;
            padding: 0.64rem 0.72rem;
        }

        .mobile-workgroups-kicker {
            display: block;
            margin: 0 0 0.2rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #94a3b8;
        }

        .mobile-workgroups-detail-cell strong,
        .mobile-workgroups-attention-card strong {
            font-size: var(--type-small);
            color: #111827;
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

        .mobile-workgroup-detail-titlebar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.7rem;
        }

        .mobile-workgroup-detail-chips {
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            gap: 0.36rem;
            overflow-x: auto;
            scrollbar-width: none;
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

        .mobile-workgroup-detail-icon-action:active {
            transform: scale(0.92);
        }

        .mobile-workgroup-detail-icon-action.danger {
            color: #e11d48;
        }

        .mobile-workgroup-detail-chip {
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

        .mobile-workgroup-detail-chip.ok { background: rgba(16,185,129,0.1); color: #059669; }
        .mobile-workgroup-detail-chip.warn { background: rgba(245,158,11,0.12); color: #b45309; }
        .mobile-workgroup-detail-chip.danger { background: rgba(244,63,94,0.09); color: #e11d48; }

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

        .mobile-workgroup-station-name {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
        }

        .mobile-workgroup-station-meta {
            display: block;
            margin-top: 0.08rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-workgroup-edit-form {
            display: grid;
            gap: 0.72rem;
            min-height: calc(78dvh - 7.6rem);
            grid-template-rows: repeat(4, max-content) 1fr;
            padding-bottom: 0;
            animation: mobileWorkgroupEditIn 240ms cubic-bezier(0.2,0.8,0.2,1);
        }

        @keyframes mobileWorkgroupEditIn {
            from { opacity: 0; transform: translateY(10px) scale(0.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .mobile-workgroup-field {
            display: grid;
            gap: 0.36rem;
        }

        .mobile-workgroup-field span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.01em;
            color: #64748b;
        }

        .mobile-workgroup-field input,
        .mobile-workgroup-field select {
            width: 100%;
            height: 2.72rem;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.78rem;
            background: #fff;
            padding: 0 0.82rem;
            font-size: var(--type-small) !important;
            font-weight: var(--type-weight-strong) !important;
            color: #111827;
            outline: 0;
        }

        .mobile-workgroup-picker-button {
            width: 100%;
            height: 2.72rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            border: 1px solid rgba(203,213,225,0.82);
            border-radius: 0.78rem;
            background: #fff;
            padding: 0 0.82rem;
            text-align: left;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            color: #111827;
            outline: 0;
            -webkit-tap-highlight-color: transparent;
        }

        .mobile-workgroup-picker-button span {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: inherit;
            font-weight: inherit;
            letter-spacing: -0.01em;
            color: inherit;
        }

        .mobile-workgroup-picker-button i {
            flex-shrink: 0;
            color: #64748b;
        }

        .mobile-workgroup-picker-button:focus-visible,
        .mobile-workgroup-picker-button:active {
            border-color: rgba(14,165,233,0.72);
            box-shadow: 0 0 0 3px rgba(14,165,233,0.12);
        }

        .mobile-workgroup-field input:focus,
        .mobile-workgroup-field select:focus {
            border-color: rgba(14,165,233,0.72);
            box-shadow: 0 0 0 3px rgba(14,165,233,0.12);
        }

        .mobile-workgroup-field-error {
            display: none;
            margin-top: -0.14rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #e11d48;
        }

        .mobile-workgroup-field.has-error input,
        .mobile-workgroup-field.has-error select,
        .mobile-workgroup-phone.has-error {
            border-color: rgba(244,63,94,0.55);
            box-shadow: 0 0 0 3px rgba(244,63,94,0.08);
        }

        .mobile-workgroup-field.has-error .mobile-workgroup-field-error {
            display: block;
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
            font-size: var(--type-caption) !important;
            font-weight: var(--type-weight-medium) !important;
            color: #111827;
            -webkit-tap-highlight-color: transparent;
        }

        .mobile-workgroup-phone-code span {
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #111827;
            letter-spacing: -0.01em;
        }

        .mobile-workgroup-phone-code i {
            width: 0.8rem;
            height: 0.8rem;
            color: #64748b;
        }

        .mobile-workgroup-phone input {
            padding-left: 0.92rem;
        }

        .mobile-workgroup-phone:focus-within {
            border-color: rgba(14,165,233,0.72);
            box-shadow: 0 0 0 3px rgba(14,165,233,0.12);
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
            margin: 0;
            border-top: 1px solid rgba(226,232,240,0.92);
            background: rgba(255,255,255,0.96);
            padding: 0.72rem 1rem calc(0.72rem + env(safe-area-inset-bottom));
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .mobile-workgroup-cancel {
            width: 100%;
            min-height: 2.82rem;
            border-radius: 0.78rem;
            background: rgba(248,250,252,0.96);
            color: #475569;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        #mobileWorkgroupDetailModal.is-editing .mobile-workgroups-sheet-body {
            padding-bottom: calc(5.2rem + env(safe-area-inset-bottom));
        }

        .mobile-workgroup-edit-panel {
            border: 0;
            border-radius: 0;
            background: transparent;
            box-shadow: none;
            padding: 0.1rem 0 0.6rem;
        }

        .mobile-workgroup-edit-picker-list {
            display: grid;
            gap: 0.42rem;
            margin-top: 0.64rem;
            padding-bottom: 0.72rem;
        }

        .mobile-workgroup-edit-picker-item {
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

        .mobile-workgroup-edit-picker-item strong {
            display: block;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.025em;
            color: #111827;
        }

        .mobile-workgroup-edit-picker-item span {
            display: block;
            margin-top: 0.08rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
        }

        .mobile-workgroup-edit-picker-item.is-active {
            border-color: rgba(14,165,233,0.35);
            background: rgba(224,242,254,0.68);
        }

        .mobile-workgroups-attention-list {
            display: grid;
            gap: 0.52rem;
        }

        .mobile-workgroups-attention-top {
            display: flex;
            justify-content: space-between;
            gap: 0.64rem;
        }

        .mobile-workgroups-attention-title {
            border: 0;
            background: transparent;
            padding: 0;
            text-align: left;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            letter-spacing: -0.035em;
            color: #111827;
        }

        .mobile-workgroups-evidence {
            margin-top: 0.55rem;
            padding-top: 0.5rem;
            border-top: 1px solid rgba(203,213,225,0.74);
        }

        .mobile-workgroups-evidence-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            min-height: 2.12rem;
            border-radius: 0.5rem;
            background: rgba(248,250,252,0.92);
            padding: 0.38rem 0.48rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-workgroups-evidence-row + .mobile-workgroups-evidence-row { margin-top: 0.18rem; }

        .mobile-workgroups-related {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            margin-top: 0.58rem;
            padding-top: 0.52rem;
            border-top: 1px solid rgba(203,213,225,0.68);
        }

        .mobile-workgroups-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.3rem;
            border: 1px solid rgba(148,163,184,0.42);
            border-radius: 0.7rem;
            background: #fff;
            padding: 0 0.72rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #475569;
        }

        .mobile-workgroups-action.icon {
            width: 2.3rem;
            padding: 0;
            color: #0284c7;
        }

        .mobile-facility-attention-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: rgba(241,245,249,0.92);
            padding: 0.22rem 0.52rem;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            color: #64748b;
            white-space: nowrap;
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
            grid-template-columns: auto minmax(0,1fr) auto;
            gap: 0.54rem;
            align-items: center;
            min-height: 2.75rem;
            padding: 0.52rem 0.62rem;
            list-style: none;
            cursor: pointer;
        }

        .mobile-facility-current-summary::-webkit-details-marker { display: none; }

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

        .mobile-facility-current-serial { margin-left: 0.2rem; color: #94a3b8; font-weight: var(--type-weight-strong); }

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
            grid-template-columns: repeat(3,minmax(0,1fr));
            gap: 0.5rem;
        }

        .mobile-facility-current-scope span { min-width: 0; }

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
            grid-template-columns: minmax(0,1fr) auto auto;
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

        .mobile-facility-current-value { font-size: var(--type-caption); font-weight: var(--type-weight-medium); color: #64748b; }

        .mobile-facility-current-related {
            display: grid;
            grid-template-columns: minmax(0,1fr) auto;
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

        .mobile-facility-current-open.is-wide { width: auto; padding: 0 0.62rem; }
        .mobile-facility-current-open.pdf { border-color: rgba(244,63,94,0.2); background: rgba(255,241,242,0.86); color: #e11d48; }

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
            grid-template-columns: minmax(0,1fr) auto;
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

        button.mobile-facility-past-title { width: 100%; text-align: left; }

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
            grid-template-columns: minmax(0,1fr) auto;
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

        .mobile-facility-past-detail-list {
            display: grid;
            gap: 0.34rem;
            border-top: 1px solid rgba(226,232,240,0.92);
            padding: 0.56rem 0.76rem 0.7rem;
        }

        .mobile-facility-past-detail {
            display: grid;
            grid-template-columns: minmax(0,1fr) auto;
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
    </style>
@endpush

@section('content')
<section class="mobile-workgroups-screen" data-mobile-workgroups>
    <header class="mobile-workgroups-top">
        <h1>Workgroups</h1>
        <div class="mobile-workgroups-header-actions">
            <button type="button" class="mobile-workgroups-header-btn" onclick="window.openMobileNativeMenu && window.openMobileNativeMenu()" aria-label="Open navigation">
                <i data-lucide="menu" class="h-5 w-5"></i>
            </button>
            <button type="button" class="mobile-workgroups-header-btn" data-mobile-toast="No new notifications" aria-label="Notifications">
                <i data-lucide="bell" class="h-5 w-5"></i>
                <span class="notif-dot"></span>
            </button>
        </div>
    </header>

    <label class="mobile-workgroups-search">
        <i data-lucide="search" class="h-4 w-4"></i>
        <input id="mobileWorkgroupSearch" type="search" placeholder="Search workgroups..." autocomplete="off">
    </label>

    @if (($facilityFilters['canChooseFacility'] ?? false) || count($facilityFilters['facilities'] ?? []) > 0)
        <div class="mobile-workgroups-control-row">
            <button type="button" class="mobile-workgroups-facility-button" id="mobileWorkgroupFacilityButton" aria-label="Facility" @if(empty($facilityFilters['canChooseFacility'])) disabled data-fixed-facility aria-readonly="true" @endif>
                <span id="mobileWorkgroupFacilityLabel">{{ ($facilityFilters['selectedFacilityName'] ?? '') !== '' ? $facilityFilters['selectedFacilityName'] : 'All facilities' }}</span>
                @if(!empty($facilityFilters['canChooseFacility']))<i data-lucide="chevron-down" class="h-4 w-4"></i>@endif
            </button>
        </div>
    @endif

    <nav class="mobile-workgroups-filters" aria-label="Workgroup filters">
        <button type="button" class="mobile-workgroups-filter is-active" data-workgroup-filter="all">All</button>
        <button type="button" class="mobile-workgroups-filter" data-workgroup-filter="ok">OK</button>
        <button type="button" class="mobile-workgroups-filter" data-workgroup-filter="failed">Not OK</button>
        <button type="button" class="mobile-workgroups-filter" data-workgroup-filter="past_issue">Past Issue</button>
    </nav>

    <div id="mobileWorkgroupList" class="mobile-workgroups-list">
        <div class="mobile-workgroups-skeleton"></div>
        <div class="mobile-workgroups-skeleton"></div>
        <div class="mobile-workgroups-skeleton"></div>
    </div>
    <div id="mobileWorkgroupLoading" class="mobile-workgroups-loading" hidden>Loading workgroups...</div>
</section>

<div class="mobile-workgroups-modal-overlay" id="mobileWorkgroupFacilityPicker" aria-hidden="true">
    <section class="mobile-workgroups-sheet" role="dialog" aria-modal="true">
        <div class="mobile-workgroups-handle"></div>
        <header class="mobile-workgroups-sheet-head">
            <h2 class="mobile-workgroups-sheet-title">Select facility</h2>
            <button type="button" class="mobile-workgroups-close" data-close-workgroup-facility-picker><i data-lucide="x" class="h-5 w-5"></i></button>
        </header>
        <div class="mobile-workgroups-sheet-body">
            <label class="mobile-workgroups-picker-search">
                <i data-lucide="search" class="h-4 w-4"></i>
                <input id="mobileWorkgroupFacilitySearch" type="search" placeholder="Search facilities..." autocomplete="off">
            </label>
            <div class="mobile-workgroups-picker-list" id="mobileWorkgroupFacilityList"></div>
        </div>
    </section>
</div>

<div class="mobile-workgroups-modal-overlay" id="mobileWorkgroupEditPicker" aria-hidden="true">
    <section class="mobile-workgroups-sheet" role="dialog" aria-modal="true">
        <div class="mobile-workgroups-handle"></div>
        <header class="mobile-workgroups-sheet-head">
            <h2 class="mobile-workgroups-sheet-title" id="mobileWorkgroupEditPickerTitle">Select option</h2>
            <button type="button" class="mobile-workgroups-close" data-close-workgroup-edit-picker><i data-lucide="x" class="h-5 w-5"></i></button>
        </header>
        <div class="mobile-workgroups-sheet-body">
            <label class="mobile-workgroups-picker-search">
                <i data-lucide="search" class="h-4 w-4"></i>
                <input type="search" id="mobileWorkgroupEditPickerSearch" placeholder="Search..." autocomplete="off" inputmode="search">
            </label>
            <div class="mobile-workgroup-edit-picker-list" id="mobileWorkgroupEditPickerList"></div>
        </div>
    </section>
</div>

@endsection

@push('scripts')
    <script>
        (() => {
            const list = document.getElementById('mobileWorkgroupList');
            const loading = document.getElementById('mobileWorkgroupLoading');
            const search = document.getElementById('mobileWorkgroupSearch');
            const facilityButton = document.getElementById('mobileWorkgroupFacilityButton');
            const facilityLabel = document.getElementById('mobileWorkgroupFacilityLabel');
            const facilityPicker = document.getElementById('mobileWorkgroupFacilityPicker');
            const facilityList = document.getElementById('mobileWorkgroupFacilityList');
            const facilitySearch = document.getElementById('mobileWorkgroupFacilitySearch');
            const editPicker = document.getElementById('mobileWorkgroupEditPicker');
            const editPickerTitle = document.getElementById('mobileWorkgroupEditPickerTitle');
            const editPickerSearch = document.getElementById('mobileWorkgroupEditPickerSearch');
            const editPickerList = document.getElementById('mobileWorkgroupEditPickerList');
            const detailModal = document.getElementById('mobileWorkgroupDetailModal');
            const detailTitle = document.getElementById('mobileWorkgroupDetailTitle');
            const detailBody = document.getElementById('mobileWorkgroupDetailBody');
            const attentionModal = document.getElementById('mobileWorkgroupAttentionModal');
            const attentionTitle = document.getElementById('mobileWorkgroupAttentionTitle');
            const attentionBody = document.getElementById('mobileWorkgroupAttentionBody');
            const displayModal = document.getElementById('mobileWorkgroupDisplayModal');
            const displayTitle = document.getElementById('mobileWorkgroupDisplayTitle');
            const displayBody = document.getElementById('mobileWorkgroupDisplayBody');
            const facilityFilters = @json($facilityFilters ?? []);
            const facilities = [
                ...((facilityFilters.canChooseFacility ? [{ id: '', name: 'All facilities' }] : [])),
                ...((facilityFilters.facilities || []).map((item) => ({ id: String(item.id || ''), name: item.name || '-' })))
            ];
            const state = {
                page: 1,
                limit: 10,
                total: 0,
                loading: false,
                hasMore: true,
                filter: 'all',
                search: '',
                facilityId: facilityFilters.selectedFacilityId || '',
                facilitySearch: '',
                timer: null
            };

            const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
            const n = (value) => Number(value || 0);
            const typeMap = { all: '', ok: 'ok', failed: 'failed', past_issue: 'past_issue' };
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
                { iso: 'MY', name: 'Malaysia', code: '+60' },
                { iso: 'TH', name: 'Thailand', code: '+66' },
                { iso: 'PH', name: 'Philippines', code: '+63' },
                { iso: 'VN', name: 'Vietnam', code: '+84' },
                { iso: 'IN', name: 'India', code: '+91' },
                { iso: 'JP', name: 'Japan', code: '+81' },
                { iso: 'KR', name: 'South Korea', code: '+82' },
                { iso: 'CN', name: 'China', code: '+86' },
                { iso: 'HK', name: 'Hong Kong', code: '+852' },
                { iso: 'TW', name: 'Taiwan', code: '+886' },
                { iso: 'NZ', name: 'New Zealand', code: '+64' },
                { iso: 'BE', name: 'Belgium', code: '+32' },
                { iso: 'CH', name: 'Switzerland', code: '+41' },
                { iso: 'AT', name: 'Austria', code: '+43' },
                { iso: 'ES', name: 'Spain', code: '+34' },
                { iso: 'IT', name: 'Italy', code: '+39' },
                { iso: 'PT', name: 'Portugal', code: '+351' },
                { iso: 'IE', name: 'Ireland', code: '+353' },
                { iso: 'DK', name: 'Denmark', code: '+45' },
                { iso: 'SE', name: 'Sweden', code: '+46' },
                { iso: 'NO', name: 'Norway', code: '+47' },
                { iso: 'FI', name: 'Finland', code: '+358' },
                { iso: 'PL', name: 'Poland', code: '+48' },
                { iso: 'CZ', name: 'Czech Republic', code: '+420' },
                { iso: 'TR', name: 'Turkey', code: '+90' },
                { iso: 'AE', name: 'United Arab Emirates', code: '+971' },
                { iso: 'SA', name: 'Saudi Arabia', code: '+966' },
                { iso: 'QA', name: 'Qatar', code: '+974' },
                { iso: 'ZA', name: 'South Africa', code: '+27' },
                { iso: 'BR', name: 'Brazil', code: '+55' },
                { iso: 'MX', name: 'Mexico', code: '+52' },
                { iso: 'AR', name: 'Argentina', code: '+54' },
                { iso: 'CL', name: 'Chile', code: '+56' },
                { iso: 'CO', name: 'Colombia', code: '+57' },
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
            let activeEditPicker = null;
            let currentWorkgroupPayload = null;

            function setSheetOpen(modal, open) {
                if (!open && modal === detailModal) {
                    detailModal?.classList.remove('is-editing');
                }
                modal?.classList.toggle('is-open', open);
                modal?.setAttribute('aria-hidden', open ? 'false' : 'true');
                const anyOpen = !!document.querySelector('.mobile-workgroups-modal-overlay.is-open');
                document.documentElement.style.overflow = anyOpen ? 'hidden' : '';
                document.body.style.overflow = anyOpen ? 'hidden' : '';
            }

            function setEditMode(open) {
                detailModal?.classList.toggle('is-editing', open);
            }

            function selectedFacilityName() {
                return facilities.find((item) => String(item.id) === String(state.facilityId))?.name || 'All facilities';
            }

            function renderFacilityPicker() {
                if (!facilityList) return;
                const query = String(state.facilitySearch || '').toLowerCase();
                const visible = facilities.filter((item) => !query || String(item.name).toLowerCase().includes(query));
                facilityList.innerHTML = visible.length ? visible.map((item) => `
                    <button type="button" class="mobile-workgroups-picker-item ${String(item.id) === String(state.facilityId) ? 'is-active' : ''}" data-pick-workgroup-facility="${esc(item.id)}" data-facility-name="${esc(item.name)}">
                        <strong>${esc(item.name)}</strong>
                        ${String(item.id) === String(state.facilityId) ? '<i data-lucide="check" class="h-4 w-4"></i>' : ''}
                    </button>
                `).join('') : '<div class="mobile-workgroups-empty">No facilities found.</div>';
                if (window.lucide) window.lucide.createIcons();
            }

            function applyFacility(id, name) {
                state.facilityId = String(id || '');
                if (facilityLabel) facilityLabel.textContent = name || selectedFacilityName();
                const url = new URL(window.location.href);
                if (state.facilityId) url.searchParams.set('facility_id', state.facilityId);
                else url.searchParams.delete('facility_id');
                window.history.replaceState({}, '', url.toString());
                setSheetOpen(facilityPicker, false);
                fetchWorkgroups({ reset: true });
            }

            function renderEditPicker() {
                if (!editPickerList || !activeEditPicker) return;
                const query = String(activeEditPicker.search || '').toLowerCase();
                const visible = activeEditPicker.items.filter((item) => {
                    const haystack = `${item.label || ''} ${item.meta || ''} ${item.value || ''}`.toLowerCase();
                    return !query || haystack.includes(query);
                });
                editPickerList.innerHTML = visible.length ? visible.map((item) => `
                    <button type="button" class="mobile-workgroup-edit-picker-item ${String(item.key || item.value) === String(activeEditPicker.key || activeEditPicker.value) ? 'is-active' : ''}" data-edit-picker-key="${esc(item.key || item.value)}">
                        <span class="min-w-0">
                            <strong>${esc(item.label)}</strong>
                            ${item.meta ? `<span>${esc(item.meta)}</span>` : ''}
                        </span>
                        ${String(item.key || item.value) === String(activeEditPicker.key || activeEditPicker.value) ? '<i data-lucide="check" class="h-4 w-4"></i>' : ''}
                    </button>
                `).join('') : '<div class="mobile-workgroups-empty">No options found.</div>';
                if (window.lucide) window.lucide.createIcons();
            }

            function openEditPicker(config) {
                activeEditPicker = { search: '', ...config };
                if (editPickerTitle) editPickerTitle.textContent = activeEditPicker.title || 'Select option';
                if (editPickerSearch) {
                    editPickerSearch.value = '';
                    editPickerSearch.placeholder = activeEditPicker.placeholder || 'Search...';
                }
                renderEditPicker();
                setSheetOpen(editPicker, true);
            }

            function closeEditPicker() {
                setSheetOpen(editPicker, false);
                activeEditPicker = null;
            }

            function issueBadges(item) {
                const failed = n(item.currentIssueCount);
                const past = n(item.pastIssueCount);
                const badges = [];
                if (failed) badges.push({ tag: 'button', label: `${failed} Not OK`, tone: 'failed', attrs: { 'data-open-workgroup-attention': 'failed', 'data-workgroup-id': n(item.id), 'data-workgroup-name': item.name, 'data-count': failed } });
                if (past) badges.push({ tag: 'button', label: `${past} Past Issue`, tone: 'past', attrs: { 'data-open-workgroup-attention': 'past_issue', 'data-workgroup-id': n(item.id), 'data-workgroup-name': item.name, 'data-count': past } });
                return badges.length ? badges : [{ label: 'OK', tone: 'ok' }];
            }

            function renderCard(item) {
                const scopeLine = [item.facName, item.address && item.address !== '-' ? item.address : ''].filter(Boolean).join('  |  ') || '-';
                return window.MobileEntityCard.render({
                    icon: 'network',
                    title: item.name || '-',
                    scope: scopeLine,
                    meta: `${n(item.workstationsCount)} workstations, ${n(item.displaysCount)} displays`,
                    badges: issueBadges(item),
                    attrs: { 'data-open-workgroup-card': n(item.id) },
                });
            }

            async function fetchWorkgroups({ reset = false } = {}) {
                if (state.loading) return;
                if (reset) {
                    state.page = 1;
                    state.hasMore = true;
                    list.innerHTML = '<div class="mobile-workgroups-skeleton"></div><div class="mobile-workgroups-skeleton"></div><div class="mobile-workgroups-skeleton"></div>';
                }
                if (!state.hasMore) return;
                state.loading = true;
                loading.hidden = false;
                try {
                    const url = new URL('{{ url('api/workgroups') }}', window.location.origin);
                    url.searchParams.set('page', state.page);
                    url.searchParams.set('limit', state.limit);
                    url.searchParams.set('sort', 'name');
                    url.searchParams.set('order', 'asc');
                    if (state.facilityId) url.searchParams.set('facility_id', state.facilityId);
                    if (typeMap[state.filter]) url.searchParams.set('type', typeMap[state.filter]);
                    if (state.search) url.searchParams.set('search', state.search);
                    const response = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load workgroups.');
                    const rows = Array.isArray(payload.data) ? payload.data : [];
                    state.total = n(payload.total);
                    if (reset) list.innerHTML = '';
                    list.insertAdjacentHTML('beforeend', rows.map(renderCard).join(''));
                    state.hasMore = (state.page * state.limit) < state.total;
                    state.page += 1;
                    if (!list.children.length) {
                        list.innerHTML = '<div class="mobile-workgroups-empty">No workgroups found.</div>';
                    }
                    if (window.lucide) window.lucide.createIcons();
                } catch (error) {
                    if (!list.children.length) list.innerHTML = `<div class="mobile-workgroups-empty">${esc(error.message || 'Unable to load workgroups.')}</div>`;
                } finally {
                    state.loading = false;
                    loading.hidden = true;
                }
            }

            function renderDetail(payload) {
                const summary = payload.summary || {};
                const stations = Array.isArray(payload.workstations) ? payload.workstations : [];
                const attention = n(summary.attentionCount);
                const healthy = n(summary.healthyCount);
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
                                            ${canEdit ? `<button type="button" class="mobile-workgroup-detail-icon-action" data-edit-workgroup aria-label="Edit workgroup"><i data-lucide="pencil" class="h-4 w-4"></i></button>` : ''}
                                            ${canDelete ? `<button type="button" class="mobile-workgroup-detail-icon-action danger" data-delete-workgroup aria-label="Delete workgroup"><i data-lucide="trash-2" class="h-4 w-4"></i></button>` : ''}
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
                        <div class="mobile-workgroup-detail-metric"><strong>${n(summary.workstationCount)}</strong><span>Stations</span></div>
                        <div class="mobile-workgroup-detail-metric"><strong>${n(summary.displayCount)}</strong><span>Displays</span></div>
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
                                    <span class="mobile-workgroup-station-meta">${n(item.displayCount)} displays${item.lastConnected && item.lastConnected !== '-' ? ` | ${esc(item.lastConnected)}` : ''}</span>
                                </span>
                                <span class="mobile-workgroups-pill ${n(item.currentIssueCount) ? 'failed' : (n(item.pastIssueCount) ? 'past' : 'ok')}">${n(item.currentIssueCount) ? n(item.currentIssueCount) + ' Not OK' : (n(item.pastIssueCount) ? n(item.pastIssueCount) + ' Past' : 'OK')}</span>
                            </div>
                        `).join('') : '<div class="mobile-workgroups-empty">No workstations in this workgroup.</div>'}
                    </section>
                `;
            }

            function renderEditForm(payload) {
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
                    <section class="mobile-workgroup-edit-panel">
                        <form class="mobile-workgroup-edit-form" id="mobileWorkgroupEditForm">
                            <label class="mobile-workgroup-field">
                                <span>Workgroup Name</span>
                                <input name="name" required maxlength="100" pattern="[A-Za-z0-9][A-Za-z0-9\\s._,'()\\/\\-]*" value="${esc(settings.name || payload.name || '')}">
                                <b class="mobile-workgroup-field-error" data-error-for="name"></b>
                            </label>
                            <label class="mobile-workgroup-field">
                                <span>Address</span>
                                <input name="address" maxlength="255" value="${esc(settings.address || payload.address || '')}">
                                <b class="mobile-workgroup-field-error" data-error-for="address"></b>
                            </label>
                            <label class="mobile-workgroup-field">
                                <span>Phone Number</span>
                                <span class="mobile-workgroup-phone">
                                    <input type="hidden" name="phone_country_code" value="${esc(selectedCode)}">
                                    <button type="button" class="mobile-workgroup-phone-code" data-open-edit-picker="country" aria-label="Select country code">
                                        <span data-country-code-label>${esc(selectedCountry.iso)} ${esc(selectedCountry.code)}</span>
                                        <i data-lucide="chevron-down" class="h-3 w-3"></i>
                                    </button>
                                    <input type="tel" name="phone_local" inputmode="tel" autocomplete="tel-national" maxlength="20" placeholder="Phone number" value="${esc(localPhone)}">
                                </span>
                                <b class="mobile-workgroup-field-error" data-error-for="phone"></b>
                            </label>
                            ${payload.permissions?.changeFacility ? `
                                <label class="mobile-workgroup-field">
                                    <span>Facility</span>
                                    <input type="hidden" name="facility_id" value="${esc(selectedFacilityId)}">
                                    <button type="button" class="mobile-workgroup-picker-button" data-open-edit-picker="facility" aria-label="Select facility">
                                        <span data-facility-label>${esc(selectedFacility?.name || payload.facility?.name || 'Select facility')}</span>
                                        <i data-lucide="chevron-down" class="h-4 w-4"></i>
                                    </button>
                                    <b class="mobile-workgroup-field-error" data-error-for="facility_id"></b>
                                </label>
                            ` : `<input type="hidden" name="facility_id" value="${esc(settings.facility_id || payload.facility?.id || '')}">`}
                            <div class="mobile-workgroup-edit-footer">
                                <button type="button" class="mobile-workgroup-cancel" data-cancel-workgroup-edit>Cancel</button>
                                <button type="submit" class="mobile-workgroup-submit">Save changes</button>
                            </div>
                        </form>
                    </section>
                `;
            }

            async function openWorkgroupDetail(id) {
                if (!id) return;
                loading.hidden = false;
                try {
                    const response = await fetch(`{{ url('api/workgroup-modal') }}/${id}`, { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load workgroup detail.');
                    currentWorkgroupPayload = payload;
                    setEditMode(false);
                    detailTitle.textContent = payload.name || 'Workgroup detail';
                    detailBody.innerHTML = renderDetail(payload);
                    setSheetOpen(detailModal, true);
                } catch (error) {
                    detailTitle.textContent = 'Workgroup detail';
                    detailBody.innerHTML = `<div class="mobile-workgroups-empty">${esc(error.message || 'Unable to load workgroup detail.')}</div>`;
                    setSheetOpen(detailModal, true);
                } finally {
                    loading.hidden = true;
                    if (window.lucide) window.lucide.createIcons();
                }
            }

            function detailsFor(item, mode) {
                const issueItems = Array.isArray(item.attentionItems) ? item.attentionItems : [];
                const details = issueItems.flatMap((issue) => Array.isArray(issue.details) ? issue.details : []).filter(Boolean);
                const errors = String(item.errors || '').split(/\r?\n|;/).map((row) => row.trim()).filter(Boolean);
                const merged = [...new Set([...details, ...errors])];
                if (merged.length) return merged;
                return [item.latestFailedCheckText || item.pastIssueText || item.attentionText || (mode === 'past_issue' ? 'Unresolved past issue' : 'Current failed test')];
            }

            function renderAttentionRows(rows, mode) {
                if (!rows.length) return '<div class="mobile-workgroups-empty">No displays found.</div>';
                const sortedRows = [...rows].sort((a, b) => String(b.updatedAt || '').localeCompare(String(a.updatedAt || '')));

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
                                const historyId = n(primaryIssue.historyId || item.latestFailedHistoryId || 0);
                                const displayId = n(item.id || item.displayId || 0);
                                return `
                                    <article class="mobile-facility-past-card">
                                        <div class="mobile-facility-past-main">
                                            <span class="min-w-0">
                                                <span class="mobile-facility-past-kicker">Display</span>
                                                <button type="button" class="mobile-facility-past-title" data-open-workgroup-display="${displayId}">${esc(item.displayName || item.name || '-')}</button>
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
                            const latestIssue = issueItems.find((issue) => n(issue?.historyId || 0)) || issueItems[0] || null;
                            const reportId = n(latestIssue?.historyId || item.latestFailedHistoryId || 0);
                            const readableErrorRows = Array.isArray(item.errors)
                                ? item.errors.map((entry) => {
                                    if (typeof entry === 'string') return entry;
                                    return entry?.text || entry?.error || entry?.message || entry?.name || '';
                                }).map((entry) => String(entry || '').trim()).filter((entry) => entry && !/^[0-9]+$/.test(entry)).map((label) => ({ label, value: '-', status: 'Not OK' }))
                                : [];
                            const fallbackRows = [item.latestFailedCheckText, item.attentionText].filter((value, pos, arr) => value && arr.indexOf(value) === pos).map((raw) => {
                                const text = String(raw || '').trim();
                                const parts = text.includes(':') ? text.split(':') : [];
                                return { label: parts.length > 1 ? parts.shift().trim() : text, value: parts.length ? parts.join(':').trim() : '-', status: 'Not OK' };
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
                                                <button type="button" class="mobile-facility-current-open is-wide" data-open-workgroup-display="${n(item.id || item.displayId || 0)}">Open Display</button>
                                            </span>
                                        </div>
                                    </div>
                                </details>
                            `;
                        }).join('')}
                    </section>
                `;
            }

            async function openAttention(id, name, mode, total) {
                loading.hidden = false;
                try {
                    const url = new URL('{{ url('api/displays') }}', window.location.origin);
                    url.searchParams.set('workgroup_id', n(id));
                    url.searchParams.set('type', mode === 'past_issue' ? 'past_issue' : 'failed');
                    url.searchParams.set('sort', 'updated_at');
                    url.searchParams.set('order', 'desc');
                    url.searchParams.set('limit', Math.max(10, n(total) || 10));
                    url.searchParams.set('page', 1);
                    const response = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();
                    if (!response.ok) throw new Error(payload.message || 'Unable to load displays.');
                    attentionTitle.textContent = `${mode === 'past_issue' ? 'Past issue' : 'Not OK'} - ${name || 'Workgroup'}`;
                    attentionBody.innerHTML = renderAttentionRows(Array.isArray(payload.data) ? payload.data : [], mode);
                    setSheetOpen(attentionModal, true);
                } catch (error) {
                    attentionTitle.textContent = mode === 'past_issue' ? 'Past issue displays' : 'Displays not OK';
                    attentionBody.innerHTML = `<div class="mobile-workgroups-empty">${esc(error.message || 'Unable to load displays.')}</div>`;
                    setSheetOpen(attentionModal, true);
                } finally {
                    loading.hidden = true;
                    if (window.lucide) window.lucide.createIcons();
                }
            }

            async function saveWorkgroup(form) {
                if (!currentWorkgroupPayload?.id) return;
                clearWorkgroupFormErrors(form);
                validateWorkgroupForm(form);
                const response = await fetch(`{{ url('api/workgroup-modal') }}/${n(currentWorkgroupPayload.id)}/save`, {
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
                    const error = new Error(payload.message || 'Failed to update workgroup.');
                    error.errors = payload.errors || null;
                    throw error;
                }
                return payload;
            }

            function clearWorkgroupFormErrors(form) {
                form.querySelectorAll('.mobile-workgroup-field').forEach((field) => field.classList.remove('has-error'));
                form.querySelectorAll('[data-error-for]').forEach((item) => { item.textContent = ''; });
            }

            function setWorkgroupFormError(form, name, message) {
                const error = form.querySelector(`[data-error-for="${name}"]`);
                const field = error?.closest('.mobile-workgroup-field');
                field?.classList.add('has-error');
                if (error) error.textContent = message;
            }

            function validateWorkgroupForm(form) {
                const name = String(form.elements.name?.value || '').trim();
                const phoneLocal = String(form.elements.phone_local?.value || '').replace(/\D+/g, '');
                let valid = true;
                if (!name) {
                    setWorkgroupFormError(form, 'name', 'Workgroup Name is required.');
                    valid = false;
                } else if (name.length > 100 || !/^[A-Za-z0-9][A-Za-z0-9\s._,'()\/-]*$/.test(name)) {
                    setWorkgroupFormError(form, 'name', 'Use letters, numbers, spaces, and basic punctuation only.');
                    valid = false;
                }
                if (phoneLocal && phoneLocal.length > 20) {
                    setWorkgroupFormError(form, 'phone', 'Phone number may contain up to 20 digits.');
                    valid = false;
                }
                if (!String(form.elements.facility_id?.value || '').trim()) {
                    setWorkgroupFormError(form, 'facility_id', 'Facility is required.');
                    valid = false;
                }
                if (!valid) {
                    throw new Error('Please check the highlighted fields.');
                }
            }

            async function deleteWorkgroup(id) {
                const formData = new FormData();
                formData.append('id', n(id));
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
                if (!response.ok || n(payload.success) !== 1) {
                    throw new Error(payload.msg || payload.message || 'Failed to delete workgroup.');
                }
                return payload;
            }

            async function openDisplay(displayId) {
                if (!displayId) return;
                window.MobileDisplayModal?.open?.(displayId);
            }

            search?.addEventListener('input', function () {
                state.search = this.value || '';
                window.clearTimeout(state.timer);
                state.timer = window.setTimeout(() => fetchWorkgroups({ reset: true }), 220);
            });

            facilityButton?.addEventListener('click', () => {
                if (!facilityFilters.canChooseFacility) return;
                state.facilitySearch = '';
                if (facilitySearch) facilitySearch.value = '';
                renderFacilityPicker();
                setSheetOpen(facilityPicker, true);
            });

            facilitySearch?.addEventListener('input', function () {
                state.facilitySearch = this.value || '';
                renderFacilityPicker();
            });

            facilityList?.addEventListener('click', (event) => {
                const item = event.target.closest('[data-pick-workgroup-facility]');
                if (!item) return;
                applyFacility(item.dataset.pickWorkgroupFacility || '', item.dataset.facilityName || 'All facilities');
            });

            document.querySelectorAll('[data-workgroup-filter]').forEach((button) => {
                button.addEventListener('click', function () {
                    state.filter = this.dataset.workgroupFilter || 'all';
                    document.querySelectorAll('[data-workgroup-filter]').forEach((item) => item.classList.toggle('is-active', item === this));
                    fetchWorkgroups({ reset: true });
                });
            });

            document.querySelectorAll('.mobile-workgroups-modal-overlay').forEach((modal) => {
                if (modal.parentElement !== document.body) {
                    document.body.appendChild(modal);
                }
            });

            list?.addEventListener('click', (event) => {
                const attention = event.target.closest('[data-open-workgroup-attention]');
                if (attention) {
                    event.preventDefault();
                    event.stopPropagation();
                    window.MobileDisplayIssueModal?.open?.({
                        scope: 'workgroup',
                        id: attention.dataset.workgroupId,
                        name: attention.dataset.workgroupName,
                        mode: attention.dataset.openWorkgroupAttention,
                        count: attention.dataset.count,
                    });
                    return;
                }
                const card = event.target.closest('[data-open-workgroup-card]');
                if (card) {
                    window.MobileWorkgroupModal?.open?.(card.dataset.openWorkgroupCard, {
                        afterChange: () => fetchWorkgroups({ reset: true }),
                    });
                }
            });

            detailBody?.addEventListener('click', async (event) => {
                const pickerButton = event.target.closest('[data-open-edit-picker]');
                if (pickerButton) {
                    const form = pickerButton.closest('#mobileWorkgroupEditForm');
                    if (!form) return;
                    const type = pickerButton.dataset.openEditPicker;
                    if (type === 'country') {
                        const current = form.elements.phone_country_code?.value || '+1';
                        openEditPicker({
                            type: 'country',
                            title: 'International number',
                            placeholder: 'Search country or code...',
                            value: current,
                            key: (countryCodes.find((country) => country.code === current) || countryCodes[0]).iso,
                            items: countryCodes.map((country) => ({
                                key: country.iso,
                                value: country.code,
                                label: `${country.iso} ${country.code}`,
                                meta: country.name,
                            })),
                            onPick(item) {
                                if (form.elements.phone_country_code) form.elements.phone_country_code.value = item.value;
                                const label = form.querySelector('[data-country-code-label]');
                                if (label) label.textContent = item.label;
                            },
                        });
                    } else if (type === 'facility') {
                        const settings = currentWorkgroupPayload?.settings || {};
                        const options = Array.isArray(settings.facilities) ? settings.facilities : [];
                        const current = form.elements.facility_id?.value || '';
                        openEditPicker({
                            type: 'facility',
                            title: 'Select facility',
                            placeholder: 'Search facilities...',
                            value: current,
                            items: options.map((facility) => ({
                                key: String(facility.id || ''),
                                value: String(facility.id || ''),
                                label: facility.name || '-',
                                meta: 'Facility',
                            })),
                            onPick(item) {
                                if (form.elements.facility_id) form.elements.facility_id.value = item.value;
                                const label = form.querySelector('[data-facility-label]');
                                if (label) label.textContent = item.label;
                            },
                        });
                    }
                    return;
                }
                if (event.target.closest('[data-edit-workgroup]')) {
                    if (!currentWorkgroupPayload) return;
                    setEditMode(true);
                    detailTitle.textContent = `Edit ${currentWorkgroupPayload.name || 'workgroup'}`;
                    detailBody.innerHTML = renderEditForm(currentWorkgroupPayload);
                    if (window.lucide) window.lucide.createIcons();
                    return;
                }
                if (event.target.closest('[data-cancel-workgroup-edit]')) {
                    if (!currentWorkgroupPayload) return;
                    setEditMode(false);
                    detailTitle.textContent = currentWorkgroupPayload.name || 'Workgroup detail';
                    detailBody.innerHTML = renderDetail(currentWorkgroupPayload);
                    if (window.lucide) window.lucide.createIcons();
                    return;
                }
                if (event.target.closest('[data-delete-workgroup]')) {
                    if (!currentWorkgroupPayload?.id) return;
                    const confirmed = await window.mobileConfirmDelete?.({
                        title: 'Delete workgroup?',
                        message: `Delete "${currentWorkgroupPayload.name || 'this workgroup'}"? This cannot be undone.`,
                        confirmLabel: 'Delete',
                    });
                    if (!confirmed) return;
                    try {
                        const payload = await deleteWorkgroup(currentWorkgroupPayload.id);
                        window.notify?.('success', payload.msg || 'Workgroup deleted successfully.');
                        setSheetOpen(detailModal, false);
                        fetchWorkgroups({ reset: true });
                    } catch (error) {
                        window.notify?.('failed', error.message || 'Failed to delete workgroup.');
                    }
                }
            });

            detailBody?.addEventListener('submit', async (event) => {
                const form = event.target.closest('#mobileWorkgroupEditForm');
                if (!form) return;
                event.preventDefault();
                try {
                    await saveWorkgroup(form);
                    window.notify?.('success', 'Workgroup updated successfully.');
                    await openWorkgroupDetail(currentWorkgroupPayload.id);
                    fetchWorkgroups({ reset: true });
                } catch (error) {
                    if (error?.errors) {
                        Object.entries(error.errors).forEach(([name, messages]) => setWorkgroupFormError(form, name, Array.isArray(messages) ? messages[0] : String(messages)));
                    }
                    window.notify?.('failed', error.message || 'Failed to update workgroup.');
                }
            });

            attentionBody?.addEventListener('click', (event) => {
                const display = event.target.closest('[data-open-workgroup-display]');
                if (display) openDisplay(display.dataset.openWorkgroupDisplay);
            });

            window.addEventListener('scroll', () => {
                if (document.querySelector('.mobile-workgroups-modal-overlay.is-open')) return;
                if ((window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 180)) fetchWorkgroups();
            }, { passive: true });

            document.querySelector('[data-close-workgroup-detail]')?.addEventListener('click', () => setSheetOpen(detailModal, false));
            document.querySelector('[data-close-workgroup-attention]')?.addEventListener('click', () => setSheetOpen(attentionModal, false));
            document.querySelector('[data-close-workgroup-display]')?.addEventListener('click', () => setSheetOpen(displayModal, false));
            document.querySelector('[data-close-workgroup-facility-picker]')?.addEventListener('click', () => setSheetOpen(facilityPicker, false));
            document.querySelector('[data-close-workgroup-edit-picker]')?.addEventListener('click', closeEditPicker);
            editPickerSearch?.addEventListener('input', function () {
                if (!activeEditPicker) return;
                activeEditPicker.search = this.value || '';
                renderEditPicker();
            });
            editPickerList?.addEventListener('click', (event) => {
                const itemButton = event.target.closest('[data-edit-picker-key]');
                if (!itemButton || !activeEditPicker) return;
                const key = itemButton.dataset.editPickerKey || '';
                const item = activeEditPicker.items.find((entry) => String(entry.key || entry.value) === String(key));
                if (!item) return;
                activeEditPicker.onPick?.(item);
                closeEditPicker();
            });
            [detailModal, attentionModal, displayModal, facilityPicker, editPicker].forEach((modal) => {
                modal?.addEventListener('click', (event) => {
                    if (event.target !== modal) return;
                    if (modal === editPicker) closeEditPicker();
                    else setSheetOpen(modal, false);
                });
            });

            fetchWorkgroups({ reset: true });
        })();
    </script>
@endpush
