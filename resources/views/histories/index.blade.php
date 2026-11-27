@include('common.navigations.header')
@include('common.modals.partials.report-summary-renderer')


<div class="history-page flex flex-col gap-6 pb-8">

    <x-page-header title="{{ __('History and Reports') }}" description="{{ __('Browse and export calibration history records.') }}" icon="files">
    </x-page-header>

    @php
        $initialDisplayId = (int) request('display_id');
        $historyText = [
            'display' => __('Display'),
            'historySummary' => __('History Summary'),
            'loadingReportSummary' => __('Loading report summary...'),
            'failedToLoadHistorySummary' => __('Failed to load history summary.'),
            'detailedSummaryForTask' => __('Detailed summary for the selected task execution.'),
            'noStructuredSummary' => __('No structured summary is available for this history record.'),
            'facility' => __('Facility'),
            'workgroup' => __('Workgroup'),
            'workstation' => __('Workstation'),
            'displayLabel' => __('Display'),
            'performedAt' => __('Performed At'),
            'result' => __('Result'),
            'syncResolution' => __('Sync Resolution'),
            'historyMatchedByServer' => __('This history was matched by the web server because the client reported a virtual or unmapped display id.'),
            'resolutionConfidence' => __('Confidence'),
            'section' => __('Section'),
            'reviewScoredChecks' => __('Review scored checks, question answers, and comments captured for this task.'),
            'score' => __('Score'),
            'limit' => __('Limit'),
            'measured' => __('Measured'),
            'status' => __('Status'),
            'comment' => __('Comment'),
        ];
    @endphp

    <style>
        .history-directory-shell {
            border-radius: 2rem;
            border: 1px solid #d5e0ec;
            background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
            box-shadow: 0 26px 64px -46px rgba(15, 23, 42, 0.34);
        }
        .history-unified-controls { padding: 10px 14px; border-bottom: 1px solid #e5ebf2; background: #f8fbff; }
        .history-jobs-shell {
            position: relative;
            z-index: 1;
            border-radius: 2rem;
            border: 1px solid #d5e0ec;
            background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
            box-shadow: 0 26px 64px -46px rgba(15, 23, 42, 0.34);
            overflow: hidden;
        }
        .history-jobs-head {
            padding: 18px 18px 12px;
        }
        .history-table-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 14px 18px;
            border-top: 1px solid #e3ecf5;
            border-bottom: 1px solid #e3ecf5;
            background: #f8fbff;
        }
        .history-table-search-wrap {
            position: relative;
            width: min(440px, 100%);
        }
        .history-table-search {
            width: 100%;
            height: 42px;
            border-radius: 999px;
            border: 1px solid #c9d8e8;
            padding: 0 46px 0 16px;
            font-size: var(--type-body);
            font-weight: var(--type-weight-strong);
            color: #12263a;
            background: #fff;
        }
        .history-table-search:focus {
            outline: none;
            border-color: #1d9bf0;
            box-shadow: 0 0 0 3px rgba(29, 155, 240, 0.16);
        }
        .history-table-search-clear {
            position: absolute;
            top: 50%;
            right: 8px;
            display: inline-flex;
            width: 28px;
            height: 28px;
            align-items: center;
            justify-content: center;
            transform: translateY(-50%);
            border: 0;
            border-radius: 999px;
            color: #64748b;
            background: transparent;
            transition: background .18s ease, color .18s ease;
        }
        .history-table-search-clear:hover,
        .history-table-search-clear:focus {
            color: #0f172a;
            background: #e8f2fb;
            outline: none;
        }
        .history-table-search-clear[hidden] {
            display: none;
        }
        .history-unified-toolbar {
            display: grid;
            grid-template-columns: minmax(220px, 420px) max-content minmax(0, 1fr);
            align-items: center;
            gap: 10px;
        }
        .history-unified-toolbar .history-table-search-wrap {
            width: 100%;
            min-width: 0;
        }
        .history-unified-toolbar .history-table-search {
            height: 40px;
            border-radius: 8px;
        }
        body[data-compact-desktop] #desktop-main-content .history-unified-toolbar .history-table-search {
            height: 40px;
        }
        .history-unified-toolbar #reset-history-filters {
            height: 40px;
            border-radius: 8px;
            font-size: var(--type-small);
            white-space: nowrap;
        }
        .history-toolbar-trailing {
            display: flex;
            min-width: 0;
            height: 40px;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }
        .history-toolbar-trailing #history-table-meta {
            min-width: 0;
            text-align: right;
        }
        .history-filter-open {
            display: inline-flex;
            height: 40px;
            align-items: center;
            gap: 9px;
            border: 1px solid #c9d8e8;
            border-radius: 8px;
            background: #fff;
            padding: 0 15px;
            color: #36516d;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
            transition: border-color .18s ease, background .18s ease, color .18s ease;
        }
        .history-filter-open:hover, .history-filter-open:focus-visible {
            border-color: #2d9ee7;
            background: #f1f9ff;
            color: #087abb;
            outline: none;
        }
        .history-filter-badge { display: none; min-width: 19px; height: 19px; align-items: center; justify-content: center; border-radius: 999px; background: #dff2ff; color: #087abb; font-size: var(--type-caption); }
        .history-filter-badge:not(:empty) { display: inline-flex; }
        .history-active-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; margin-top: 12px; padding-top: 10px; border-top: 1px solid #e8eef5; }
        .history-active-filters[hidden] { display: none; }
        .history-filter-chip { display: inline-flex; height: 26px; align-items: center; gap: 6px; max-width: 250px; border: 1px solid #c9dfef; border-radius: 6px; background: #edf8ff; padding: 0 8px; color: #236391; font-size: var(--type-caption); font-weight: var(--type-weight-medium); }
        .history-filter-chip span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .history-filter-modal[hidden] { display: none; }
        .history-filter-modal { position: fixed; inset: 0; z-index: 130; }
        .history-filter-overlay { position: absolute; inset: 0; background: rgba(15, 23, 42, .34); -webkit-backdrop-filter: blur(4px); backdrop-filter: blur(4px); opacity: 0; transition: opacity .22s ease; }
        .history-filter-panel { position: absolute; top: 0; right: 0; display: flex; width: min(480px, 100%); height: 100%; flex-direction: column; border-left: 1px solid #d7e3ef; background: #fff; box-shadow: -18px 0 55px rgba(15, 23, 42, .13); transform: translateX(22px); opacity: 0; transition: transform .22s ease, opacity .22s ease; }
        .history-filter-modal.is-open .history-filter-overlay { opacity: 1; }
        .history-filter-modal.is-open .history-filter-panel { transform: translateX(0); opacity: 1; }
        .history-filter-panel-head, .history-filter-panel-foot { flex: 0 0 auto; padding: 20px 22px; }
        .history-filter-panel-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; border-bottom: 1px solid #e4edf5; }
        .history-filter-panel-foot { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; border-top: 1px solid #e4edf5; background: #fff; }
        .history-filter-selection-summary { width: 100%; color: #64748b; font-size: var(--type-caption); font-weight: var(--type-weight-medium); }
        .history-filter-panel-body { display: flex; min-height: 0; flex: 1; flex-direction: column; gap: 16px; overflow: hidden; padding: 20px 22px; }
        .history-filter-section { display: flex; min-height: 0; flex-direction: column; border: 1px solid #dce7f1; border-radius: 10px; overflow: hidden; }
        .history-filter-section:first-of-type { flex: 0 1 auto; max-height: 37%; min-height: 164px; }
        .history-filter-section:nth-of-type(2) { flex: 1 1 0; min-height: 200px; }
        .history-filter-section-head { flex: 0 0 auto; padding: 14px 15px; border-bottom: 1px solid #e4edf5; background: #f7fbff; }
        .history-filter-search { width: 100%; height: 38px; border: 1px solid #cbdbea; border-radius: 7px; background: #fff; padding: 0 12px; color: #243b53; font-size: var(--type-small); outline: none; }
        .history-filter-search:focus { border-color: #229be5; box-shadow: 0 0 0 3px rgba(34,155,229,.12); }
        .history-filter-list { min-height: 0; flex: 1; overflow-y: auto; padding: 6px; scrollbar-gutter: stable; }
        .history-filter-option { display: flex; align-items: center; gap: 9px; min-height: 42px; padding: 7px 8px; border-radius: 6px; color: #344a63; font-size: var(--type-small); line-height: 1.4; }
        .history-filter-option:hover, .history-filter-option.is-selected { background: #edf8ff; }
        .history-filter-option:focus-within { outline: 2px solid #7dd3fc; outline-offset: -2px; }
        .history-filter-option input { width: 16px; height: 16px; accent-color: #1498e4; flex: 0 0 auto; }
        .history-filter-option input:disabled { opacity: .55; }
        .history-filter-option-label { min-width: 0; overflow-wrap: anywhere; }
        .history-filter-display-copy { display: block; min-width: 0; }
        .history-filter-display-name { display: block; color: #1e293b; font-weight: var(--type-weight-strong); overflow-wrap: anywhere; }
        .history-filter-display-meta { display: block; margin-top: 2px; color: #64748b; font-size: var(--type-caption); line-height: 1.35; overflow-wrap: anywhere; }
        .history-filter-expand { display: inline-flex; width: 28px; height: 28px; flex: 0 0 auto; align-items: center; justify-content: center; border: 0; border-radius: 5px; background: transparent; color: #64748b; cursor: pointer; font-size: var(--type-section); }
        .history-filter-expand:hover { background: #e5f3fd; color: #087abb; }
        .history-filter-empty { padding: 16px; color: #7d8da1; font-size: var(--type-small); text-align: center; }
        @media (prefers-reduced-motion: reduce) {
            .history-filter-overlay, .history-filter-panel { transition: none; }
        }
        @media (max-width: 980px) {
            .history-unified-toolbar {
                grid-template-columns: minmax(0, 1fr) auto;
            }
            .history-toolbar-trailing {
                grid-column: 1 / -1;
                justify-content: space-between;
            }
        }
        @media (max-width: 640px) {
            .history-unified-toolbar {
                grid-template-columns: minmax(0, 1fr);
            }
            .history-filter-open { justify-content: center; }
            .history-toolbar-trailing { grid-column: 1; }
        }
        @media (max-height: 650px) {
            .history-filter-panel-body { overflow-y: auto; }
            .history-filter-section:first-of-type { flex: 0 0 auto; max-height: 220px; min-height: 0; }
            .history-filter-section:nth-of-type(2) { flex: 0 0 auto; height: 260px; min-height: 0; }
        }
        .history-table-wrap {
            overflow-x: auto;
            background: #fff;
        }
        .history-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 940px;
            table-layout: fixed;
        }
        .history-table th {
            padding: 13px 16px;
            text-align: left;
            border-bottom: 1px solid #d8e4f0;
            background: #e9f1fa;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #4d647d;
            white-space: nowrap;
        }
        .history-table td {
            padding: 11px 16px;
            border-bottom: 1px solid #edf2f8;
            font-size: var(--type-body);
            color: #334155;
            vertical-align: middle;
            background: #fff;
        }
        .history-table tbody tr:hover td {
            background: #f7fbff;
        }
        .history-table th:nth-child(1), .history-table td:nth-child(1) { width: 24%; }
        .history-table th:nth-child(2), .history-table td:nth-child(2) { width: 14%; }
        .history-table th:nth-child(3), .history-table td:nth-child(3) { width: 34%; }
        .history-table th:nth-child(4), .history-table td:nth-child(4) { width: 18%; text-align: center; }
        .history-table th:nth-child(5), .history-table td:nth-child(5) { width: 10%; text-align: center; }
        .history-table td:nth-child(4) {
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            padding-right: 10px;
        }
        .history-table td:nth-child(5) {
            padding-left: 24px;
            padding-right: 14px;
        }
        .history-table th:nth-child(4),
        .history-table th:nth-child(5) {
            padding-left: 16px;
            padding-right: 16px;
        }
        .history-table th:nth-child(4) .history-sort-btn,
        .history-table th:nth-child(5) .history-sort-btn {
            margin: 0 auto;
            justify-content: center;
            width: auto;
        }
        .history-table td:nth-child(2) {
            color: #475569;
            line-height: 1.45;
        }
        .history-table td:nth-child(3) {
            line-height: 1.45;
        }
        .history-record-title {
            display: block;
            width: 100%;
            text-align: left;
            font-size: var(--type-body);
            font-weight: var(--type-weight-strong);
            line-height: 1.45;
            color: #0284c7;
        }
        .history-record-title:hover {
            color: #0369a1;
        }
        .history-scope-cell {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }
        .history-scope-title {
            display: block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            text-align: left;
            font-size: var(--type-body);
            font-weight: var(--type-weight-strong);
            line-height: 1.2;
            color: #0284c7;
        }
        .history-scope-title:hover {
            color: #0369a1;
        }
        .history-scope-meta {
            margin-top: 0.2rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.2rem 0.36rem;
            min-width: 0;
            font-size: var(--type-caption);
            color: #94a3b8;
        }
        .history-scope-meta-button {
            display: inline-flex;
            align-items: center;
            gap: 0;
            border: 0;
            background: transparent;
            padding: 0;
            font: inherit;
            font-weight: var(--type-weight-strong);
            color: #64748b;
            transition: color 160ms ease;
            min-width: 0;
            cursor: pointer;
        }
        .history-scope-meta-button:hover,
        .history-scope-meta-button:focus-visible {
            color: #0284c7;
            outline: none;
        }
        .history-scope-meta-badge {
            width: 0;
            height: 18px;
            border-radius: 999px;
            background: #1d9bf0;
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1;
            opacity: 0;
            transform: translateX(-6px);
            overflow: hidden;
            margin-right: 0;
            transition: width 180ms ease, opacity 180ms ease, transform 180ms ease, margin-right 180ms ease;
            flex: 0 0 auto;
        }
        .history-scope-meta-button:hover .history-scope-meta-badge,
        .history-scope-meta-button:focus-visible .history-scope-meta-badge {
            width: 18px;
            opacity: 1;
            transform: translateX(0);
            margin-right: 6px;
        }
        .history-scope-meta-label {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .history-scope-separator {
            color: #cbd5e1;
            font-weight: var(--type-weight-strong);
        }
        .history-result-pill {
            min-width: 82px;
            justify-content: center;
        }
        .history-table-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 16px 14px;
            border-top: 1px solid #dbe7f3;
            background: #f7fbff;
        }
        .history-pager {
            display: inline-flex;
            gap: 8px;
            align-items: center;
        }
        .history-page-btn {
            height: 32px;
            min-width: 32px;
            border-radius: 999px;
            border: 1px solid #c7d6e7;
            background: #ffffff;
            color: #2c4158;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            cursor: pointer;
            padding: 0 12px;
            transition: all .18s ease;
        }
        .history-page-btn:hover:not(:disabled) {
            border-color: #1d9bf0;
            color: #0f5f9f;
            background: #f0f8ff;
        }
        .history-page-btn:disabled {
            opacity: .45;
            cursor: not-allowed;
        }
        .history-empty {
            padding: 24px 16px;
            text-align: center;
            color: #5f7388;
            font-size: var(--type-body);
            border-bottom: 1px solid #edf2f8;
        }
        .history-sort-btn {
            border: 0;
            background: transparent;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #5a7087;
            font: inherit;
            letter-spacing: inherit;
            text-transform: inherit;
            cursor: pointer;
            border-radius: 999px;
            padding: 2px 8px;
            margin-left: -8px;
            transition: all .18s ease;
        }
        .history-sort-btn:hover {
            background: #f2f7fd;
            color: #2f4d6a;
        }
        .history-sort-btn.is-active {
            background: #e2edf9;
            color: #24486b;
        }
        .history-sort-indicator {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            border-radius: 999px;
            background: #d4e3f4;
            color: #2f5477;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1;
            letter-spacing: 0;
            transition: all .18s ease;
        }
        .history-sort-btn.is-active .history-sort-indicator {
            background: #2f6fae;
            color: #fff;
        }
        @media (max-width: 768px) {
            .history-table-toolbar {
                flex-direction: column;
                align-items: stretch;
            }
            .history-table-search-wrap {
                width: 100%;
            }
            .history-table-footer {
                flex-direction: column;
                align-items: stretch;
            }
            .history-pager {
                justify-content: flex-end;
            }
            #history-table-meta {
                text-align: left !important;
            }
        }
        .history-report-chart {
            min-width: 0;
        }

        .history-report-chart > svg {
            display: block;
            max-width: 100%;
            height: auto;
        }

        @media (min-width: 1024px) {
            .theme-lum #history-summary-modal [data-history-summary-panel] {
                align-self: stretch;
                width: 100%;
                max-width: 960px !important;
                height: auto;
                max-height: none !important;
            }
        }
    </style>

    @include('histories.partials.table-workspace-style')
    <section id="history-table-workspace" class="history-directory-shell" aria-label="{{ __('History results') }}">
    <div class="history-jobs-shell history-workspace">
        <nav class="history-tool-rail" aria-label="{{ __('Table tools') }}">
            <button id="history-filter-open" type="button" class="history-tool-button" aria-label="{{ __('Filter results') }}" title="{{ __('Filter results') }}" aria-controls="history-filter-modal" aria-expanded="false"><i data-lucide="filter" aria-hidden="true"></i><span id="history-filter-badge" class="history-filter-badge" aria-label="{{ __('Active filters') }}"></span></button>
            <span class="history-tool-separator" aria-hidden="true"></span>
            <button type="button" class="history-tool-button" data-history-export="excel" aria-label="{{ __('Export Excel (.xlsx)') }}" title="{{ __('Export Excel (.xlsx)') }}" aria-haspopup="dialog"><svg aria-hidden="true" viewBox="-48 -48 608 608" fill="currentColor"><path d="M453.547 273.449H372.12v-40.714h81.427zm0 23.264H372.12v40.714h81.427zm0-191.934H372.12v40.713h81.427zm0 63.978H372.12v40.713h81.427zm0 191.934H372.12v40.714h81.427zm56.242 80.264c-2.326 12.098-16.867 12.388-26.58 12.796H302.326v52.345h-36.119L0 459.566V52.492L267.778 5.904h34.548v46.355h174.66c9.83.407 20.648-.291 29.197 5.583c5.991 8.608 5.41 19.543 5.817 29.43l-.233 302.791c-.29 16.925 1.57 34.2-1.978 50.892m-296.51-91.256c-16.052-32.57-32.395-64.909-48.39-97.48c15.82-31.698 31.408-63.512 46.937-95.327c-13.203.64-26.406 1.454-39.55 2.385c-9.83 23.904-21.288 47.169-28.965 71.888c-7.154-23.323-16.634-45.774-25.3-68.515c-12.796.698-25.592 1.454-38.387 2.21c13.493 29.78 27.86 59.15 40.946 89.104c-15.413 29.081-29.837 58.57-44.785 87.825c12.737.523 25.475 1.047 38.212 1.221c9.074-23.148 20.357-45.424 28.267-69.038c7.096 25.359 19.135 48.798 29.023 73.051c14.017.99 27.976 1.862 41.993 2.676M484.26 79.882H302.326v24.897h46.53v40.713h-46.53v23.265h46.53v40.713h-46.53v23.265h46.53v40.714h-46.53v23.264h46.53v40.714h-46.53v23.264h46.53v40.714h-46.53v26.897H484.26z"/></svg></button>
            <button type="button" class="history-tool-button" data-history-export="pdf" aria-label="{{ __('Export PDF') }}" title="{{ __('Export PDF') }}" aria-haspopup="dialog"><svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><path d="M13 9h5.5L13 3.5V9M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2m4.1 9.4c-.02.04-.29 1.76-2.1 4.69c0 0-3.5 1.82-2.67 3.18c.67 1.08 2.32-.04 3.74-2.68c0 0 1.82-.64 4.24-.82c0 0 3.86 1.73 4.39-.11c.52-1.86-3.06-1.44-3.7-1.25c0 0-2-1.35-2.5-3.21c0 0 1.14-3.95-.61-3.9c-1.75.05-1.09 3.13-.79 4.1m.81 1.04c.03.01.47 1.21 1.89 2.46c0 0-2.33.46-3.39.9c0 0 1-1.73 1.5-3.36m3.93 2.72c.58-.16 2.33.15 2.26.48c-.06.33-2.26-.48-2.26-.48M7.77 17c-.53 1.24-1.44 2-1.67 2c-.23 0 .7-1.6 1.67-2m3.14-6.93c0-.07-.36-2.2 0-2.15c.54.08 0 2.08 0 2.15z"/></svg></button>
            <span class="history-tool-separator" aria-hidden="true"></span>
            <button id="history-columns-open" type="button" class="history-tool-button" aria-label="{{ __('Customize columns') }}" title="{{ __('Customize columns') }}" aria-controls="history-columns-panel" aria-expanded="false"><i data-lucide="columns-3" aria-hidden="true"></i></button>
        </nav>
        <section id="history-filter-modal" class="history-inline-panel" role="region" aria-labelledby="history-filter-title" aria-hidden="true" hidden>
            <header class="history-inline-panel-head"><h2 id="history-filter-title">{{ __('Filter results') }}</h2><button type="button" data-history-filter-close class="history-icon-close" aria-label="{{ __('Close filters') }}"><i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i></button></header>
            <div class="history-inline-panel-body">
            <div class="history-unified-controls">
                <div class="history-unified-toolbar">
                    <div class="history-table-search-wrap"><input id="history-table-search" type="search" class="history-table-search" placeholder="{{ __('Search histories...') }}" aria-label="{{ __('Search histories') }}"><button id="history-table-search-clear" type="button" class="history-table-search-clear" aria-label="{{ __('Clear search') }}" hidden><i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i></button></div>
                    <div class="history-toolbar-trailing"><div id="history-table-meta" role="status" aria-live="polite" aria-atomic="true" aria-busy="false"></div><button id="reset-history-filters" type="button" class="inline-flex items-center gap-2 border border-slate-200 bg-white text-slate-600"><i data-lucide="rotate-ccw" class="h-3 w-3" aria-hidden="true"></i>{{ __('Reset filters') }}</button></div>
                </div>
                <div id="history-active-filters" class="history-active-filters" aria-label="{{ __('Active filters') }}" hidden></div>
            </div>
                <section class="history-filter-section" aria-labelledby="history-location-title">
                    <div class="history-filter-section-head"><div class="flex items-center justify-between gap-3"><h3 id="history-location-title">{{ __('Location') }}</h3><span id="history-location-count" class="text-xs text-slate-500"></span></div><input id="history-location-search" type="search" class="history-filter-search" placeholder="{{ __('Search locations...') }}" aria-label="{{ __('Search locations') }}"></div>
                    <div id="history-location-options" class="history-filter-list" role="group" aria-label="{{ __('Locations') }}"></div>
                </section>
                <section class="history-filter-section" aria-labelledby="history-display-title">
                    <div class="history-filter-section-head"><div class="flex items-center justify-between gap-3"><h3 id="history-display-title">{{ __('Displays') }}</h3><span id="history-display-count" class="text-xs text-slate-500"></span></div><input id="history-display-search" type="search" class="history-filter-search" placeholder="{{ __('Search displays...') }}" aria-label="{{ __('Search displays') }}"></div>
                    <div id="history-display-options" class="history-filter-list" role="group" aria-label="{{ __('Displays') }}"></div>
                </section>
                <p id="history-filter-message" class="text-xs text-slate-500" role="status" aria-live="polite"></p>
            </div>
            <footer class="history-inline-panel-foot"><p id="history-filter-selection-summary" class="history-filter-selection-summary" aria-live="polite"></p><div class="history-panel-actions"><button id="history-filter-clear" type="button" class="history-panel-action">{{ __('Clear all') }}</button><button id="history-filter-apply" type="button" class="history-panel-action primary">{{ __('Show results') }}</button></div></footer>
        </section>
        <section id="history-columns-panel" class="history-inline-panel" aria-labelledby="history-columns-title" hidden>
            <header class="history-inline-panel-head"><h2 id="history-columns-title">{{ __('Columns') }}</h2><button id="history-columns-close" type="button" class="history-icon-close" aria-label="{{ __('Close columns') }}"><i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i></button></header>
            <p class="history-column-note">{{ __('Drag to reorder. Save to keep your layout.') }}</p>
            <span id="history-column-drag-help" class="sr-only">{{ __('Press Space to pick up a column, use arrow keys to move, Space to drop, or Escape to cancel.') }}</span>
            <span id="history-column-announcement" class="sr-only" role="status" aria-live="polite"></span>
            <ul id="history-column-list" class="history-column-list" aria-label="{{ __('Column order and visibility') }}"></ul>
            <footer class="history-inline-panel-foot"><p id="history-columns-status" role="status" aria-live="polite"></p><div class="history-panel-actions"><button id="history-columns-reset" type="button" class="history-panel-action">{{ __('Reset') }}</button><button id="history-columns-save" type="button" class="history-panel-action primary">{{ __('Save layout') }}</button></div></footer>
        </section>
        <div class="history-results-pane">
            <div class="history-table-wrap"><table class="history-table" aria-label="{{ __('History records') }}"><colgroup id="history-table-columns"></colgroup><thead><tr id="history-table-head"></tr></thead><tbody id="history-table-body"></tbody></table></div>
            <div class="history-table-footer"><div id="history-table-summary" class="text-xs text-slate-500"></div><div class="history-pager"><button id="history-page-prev" type="button" class="history-page-btn">{{ __('Previous') }}</button><span id="history-page-label" class="text-xs text-slate-500"></span><button id="history-page-next" type="button" class="history-page-btn">{{ __('Next') }}</button></div></div>
        </div>
    </div>
    </section>
</div>

<dialog id="history-export-confirm" class="history-export-dialog" aria-labelledby="history-export-title" aria-describedby="history-export-description">
    <header><h2 id="history-export-title">{{ __('Export history?') }}</h2><button type="button" data-history-export-close class="history-export-close" aria-label="{{ __('Close export confirmation') }}">×</button></header>
    <div class="history-export-copy"><p id="history-export-count" class="history-export-count" role="status"></p><p id="history-export-description">{{ __('Download all filtered records across all pages, using the visible columns and order in this table.') }}</p><p id="history-export-error" role="alert" hidden></p></div>
    <footer><button type="button" id="history-export-cancel" data-history-export-close>{{ __('Cancel') }}</button><button type="button" id="history-export-download" class="primary">{{ __('Download') }}</button></footer>
</dialog>

<div id="history-summary-modal" role="dialog" aria-modal="true" aria-labelledby="history-summary-title" class="fixed inset-0 z-[120] hidden">
    <div data-history-summary-overlay class="absolute inset-0 bg-slate-950/45 backdrop-blur-[2px] opacity-0 transition-opacity duration-200"></div>
    <div data-history-summary-stage class="absolute inset-0 flex items-center justify-center p-4 md:p-6">
        <div data-history-summary-panel class="rr-panel relative flex max-h-[88vh] w-full max-w-5xl translate-y-4 scale-[0.985] flex-col overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-[0_32px_90px_rgba(15,23,42,0.24)] opacity-0 transition-all duration-200">
            <div class="rr-toolbar">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-sky-500">{{ __('Report Summary') }}</p>
                    <h2 id="history-summary-title" class="mt-1 truncate text-2xl font-semibold text-slate-900">{{ __('Loading report...') }}</h2>
                    <p id="history-summary-subtitle" class="rr-hidden-subtitle mt-2 text-sm text-slate-500">{{ __('Preparing history summary.') }}</p>
                </div>
                <button type="button" data-history-summary-close aria-label="Close report" class="inline-flex h-11 w-11 items-center justify-center rounded-2xl border border-slate-200 text-slate-400 transition hover:border-slate-300 hover:text-slate-700">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <div id="history-summary-body" class="rr-scroll flex-1 overflow-y-auto px-6 py-5">
                <div class="rounded-[1.5rem] border border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                    <div data-pl-skeleton="report" role="status" aria-label="{{ __('Loading history summary...') }}">{{ __('Loading history summary...') }}</div>
                </div>
            </div>

            <div class="rr-footer">
                @include('common.modals.partials.report-actions', ['prefix' => 'history-summary'])

            </div>
        </div>
    </div>
</div>

<script>
(function(){
    function formatHistoryDateTime(value, fallback = '-', timezone = 'UTC') {
        if (!value) return fallback;
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return fallback;
        try { return new Intl.DateTimeFormat('en-GB', {day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit',hour12:false,timeZone:timezone}).format(date); }
        catch { return fallback; }
    }

    const text = @json($historyText);
    @include('histories.partials.filter-script')

    const historiesTableState = {
        page: 1,
        limit: 25,
        total: 0,
        rows: [],
        loading: false,
        errorMessage: '',
        fetching: false,
        pendingRefresh: false,
        loadedUrl: null,
        search: '',
        searchTimer: null,
        sortKey: 'time',
        sortOrder: 'desc',
        autoRefreshTimer: null,
        autoRefreshIntervalVisibleMs: 15000,
        autoRefreshIntervalHiddenMs: 45000,
        autoRefreshTicks: 0,
    };
    const initialHistoryModalId = Number(@json(request('history_id') ?? request('open_history_id') ?? 0)) || 0;
    let initialHistoryModalOpened = false;

    @include('histories.partials.table-workspace-script')

    function refreshHistoriesGrid() {
        historiesTableState.page = 1;
        loadHistoriesTable();
    }

    const historySummaryModal = {
        root: null,
        overlay: null,
        stage: null,
        panel: null,
        body: null,
        title: null,
        subtitle: null,
        printLink: null,
        downloadLink: null,
        activeId: null,
        requestToken: 0,
        init() {
            this.root = document.getElementById('history-summary-modal');
            if (!this.root) return;
            if (this.root.parentElement !== document.body) {
                document.body.appendChild(this.root);
            }
            this.overlay = this.root.querySelector('[data-history-summary-overlay]');
            this.stage = this.root.querySelector('[data-history-summary-stage]');
            this.panel = this.root.querySelector('[data-history-summary-panel]');
            this.body = document.getElementById('history-summary-body');
            this.title = document.getElementById('history-summary-title');
            this.subtitle = document.getElementById('history-summary-subtitle');
            this.printLink = document.getElementById('history-summary-print');
            this.downloadLink = document.getElementById('history-summary-download');

            [this.printLink, this.downloadLink].forEach((link) => {
                link?.addEventListener('click', (event) => {
                    if (link.getAttribute('aria-disabled') === 'true' || link.getAttribute('href') === '#') {
                        event.preventDefault();
                    }
                });
            });

            this.root.querySelectorAll('[data-history-summary-close]').forEach((button) => {
                button.addEventListener('click', () => this.close());
            });

            this.overlay?.addEventListener('click', () => this.close());
            this.stage?.addEventListener('click', (event) => {
                if (event.target === this.stage) {
                    this.close();
                }
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && this.root && !this.root.classList.contains('hidden')) {
                    this.close();
                }
            });
        },
        openSkeleton(id, name) {
            this.activeId = id;
            this.requestToken += 1;
            this.title.textContent = name || text.historySummary;
            this.subtitle.textContent = text.loadingReportSummary;
            this.body.innerHTML = `<div data-pl-skeleton="report" role="status" aria-label="${Perfectlum.escapeHtml(text.loadingReportSummary)}">${Perfectlum.escapeHtml(text.loadingReportSummary)}</div>`;
            this.printLink.setAttribute('href', '#');
            this.downloadLink?.setAttribute('href', '#');
            this.setActionLinksReady(false);
            this.root.classList.remove('hidden');
            requestAnimationFrame(() => {
                this.overlay?.classList.remove('opacity-0');
                this.panel?.classList.remove('translate-y-4', 'scale-[0.985]', 'opacity-0');
            });
            document.body.classList.add('overflow-hidden');
            if (window.lucide) window.lucide.createIcons();
            return this.requestToken;
        },
        close() {
            if (!this.root || this.root.classList.contains('hidden')) return;
            this.activeId = null;
            this.requestToken += 1;
            this.setActionLinksReady(false);
            this.overlay?.classList.add('opacity-0');
            this.panel?.classList.add('translate-y-4', 'scale-[0.985]', 'opacity-0');
            window.setTimeout(() => {
                this.root.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }, 200);
        },
        setActionLinksReady(isReady) {
            [this.printLink, this.downloadLink].forEach((link) => {
                if (!link) return;
                link.setAttribute('aria-disabled', isReady ? 'false' : 'true');
                link.tabIndex = isReady ? 0 : -1;
                link.classList.toggle('pointer-events-none', !isReady);
                link.classList.toggle('cursor-not-allowed', !isReady);
                link.classList.toggle('opacity-50', !isReady);
            });
        },
        waitForBodyContentReady() {
            return new Promise((resolve) => {
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        const images = Array.from(this.body?.querySelectorAll('img') || []);
                        const pendingImages = images.filter((image) => !image.complete);
                        if (!pendingImages.length) {
                            resolve();
                            return;
                        }

                        let remaining = pendingImages.length;
                        let resolved = false;
                        const finish = () => {
                            if (resolved) return;
                            remaining -= 1;
                            if (remaining <= 0) {
                                resolved = true;
                                window.clearTimeout(timeout);
                                resolve();
                            }
                        };

                        const timeout = window.setTimeout(() => {
                            if (resolved) return;
                            resolved = true;
                            resolve();
                        }, 8000);

                        pendingImages.forEach((image) => {
                            const done = () => finish();
                            image.addEventListener('load', done, { once: true });
                            image.addEventListener('error', done, { once: true });
                            if (image.complete) done();
                        });
                    });
                });
            });
        },
        renderBadge(label, tone) {
            const map = {
                success: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                danger: 'bg-rose-50 text-rose-700 ring-rose-200',
                warning: 'bg-amber-50 text-amber-700 ring-amber-200',
                neutral: 'bg-slate-100 text-slate-600 ring-slate-200',
            };
            const cls = map[tone] || map.neutral;
            return `<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ${cls}">${Perfectlum.escapeHtml(this.normalizeDisplayText(label))}</span>`;
        },
        normalizeDisplayText(value) {
            const source = String(value ?? '').trim();
            if (!source) {
                return '-';
            }

            const probe = document.createElement('div');
            probe.innerHTML = source
                .replace(/<sup>\s*([^<]+?)\s*<\/sup>/gi, '$1')
                .replace(/<sub>\s*([^<]+?)\s*<\/sub>/gi, '$1');

            const normalized = (probe.textContent || probe.innerText || '')
                .replace(/ /g, ' ')
                .trim();

            return normalized || '-';
        },
        renderSyncResolution(resolution) {
            if (!resolution || resolution.method === 'exact') {
                return '';
            }

            const methodLabelMap = {
                single_display_fallback: 'Single-display fallback',
                stored_mapping: 'Stored workstation mapping',
                signal_match: 'Signal match',
                unresolved: 'Unresolved',
            };

            const confidenceTone = {
                high: 'success',
                medium: 'warning',
                low: 'danger',
            };

            const methodLabel = methodLabelMap[resolution.method] || resolution.method || 'Fallback';
            const confidenceLabel = resolution.confidence
                ? `${text.resolutionConfidence}: ${resolution.confidence}`
                : text.resolutionConfidence;

            return `
                <section class="rounded-[1.5rem] border border-amber-200 bg-amber-50 px-4 py-4">
                    <div class="flex flex-wrap items-center gap-2">
                        ${this.renderBadge(text.syncResolution, 'warning')}
                        ${this.renderBadge(methodLabel, 'warning')}
                        ${this.renderBadge(confidenceLabel, confidenceTone[resolution.confidence] || 'neutral')}
                    </div>
                    <p class="mt-3 text-sm leading-6 text-amber-900">${Perfectlum.escapeHtml(this.normalizeDisplayText(resolution.notes || text.historyMatchedByServer))}</p>
                    ${resolution.requestedClientId ? `<p class="mt-2 text-xs font-medium text-amber-800">Client display id: ${Perfectlum.escapeHtml(String(resolution.requestedClientId))}</p>` : ''}
                </section>
            `;
        },
        renderInfoGrid(items) {
            if (!items?.length) return '';
            return `<section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">${items.map((item) => `
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">${Perfectlum.escapeHtml(this.normalizeDisplayText(item.label))}</p>
                    <p class="mt-2 break-words text-sm font-medium text-slate-800">${Perfectlum.escapeHtml(this.normalizeDisplayText(item.value))}</p>
                </div>`).join('')}</section>`;
        },
        normalizeInfoLabel(value) {
            return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, '');
        },
        filterHeaderInfo(items) {
            if (!Array.isArray(items) || !items.length) return [];

            const hiddenLabels = new Set([
                text.facility,
                text.workgroup,
                text.workstation,
                text.display,
                text.displayLabel,
                text.performedAt,
                text.result,
                'Report Name',
                'Performed Date',
            ].map((label) => this.normalizeInfoLabel(label)));
            const seen = new Set();

            return items.filter((item) => {
                const labelKey = this.normalizeInfoLabel(item?.label);
                const valueKey = String(item?.value || '').trim().toLowerCase();
                const pairKey = `${labelKey}:${valueKey}`;

                if (!labelKey || hiddenLabels.has(labelKey) || seen.has(pairKey)) {
                    return false;
                }

                seen.add(pairKey);
                return true;
            });
        },
        renderGraphs(graphs) {
            if (!Array.isArray(graphs) || !graphs.length) return '';
            return `<div class="mt-5 grid gap-4">${graphs.map((graph) => {
                const title = Perfectlum.escapeHtml(this.normalizeDisplayText(graph.name || 'Graph'));
                const body = graph.url
                    ? `<img src="${graph.url}" alt="${title}" class="block w-full rounded-xl border border-slate-200 bg-white" />`
                    : (graph.svg || `<div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">No chart preview available.</div>`);
                return `<div class="history-report-chart overflow-hidden rounded-[1.25rem] border border-slate-200 bg-slate-50/60 p-4"><p class="mb-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">${title}</p>${body}</div>`;
            }).join('')}</div>`;
        },
        renderSection(section) {
            const scores = Array.isArray(section.scores) ? section.scores : [];
            const questions = Array.isArray(section.questions) ? section.questions : [];
            const graphs = Array.isArray(section.graphs) ? section.graphs : [];
            const comment = section.comment || '';
            const failed = scores.some(x => x.statusTone === 'danger') || questions.some(x => x.tone === 'danger');
            return `
                <section ${scores.length ? 'data-tw-compact-section' : ''} data-history-section data-has-failures="${failed}" class="rounded-lg border border-slate-200 bg-white p-4">
                    <div data-tw-section-heading><h3 class="text-lg font-semibold text-slate-900">${Perfectlum.escapeHtml(this.normalizeDisplayText(section.name || text.section))}</h3></div>
                    ${scores.length ? `
                        <div class="mt-5 overflow-hidden rounded-[1.25rem] border border-slate-200">
                            <table data-tw-compact data-tw-no-search class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr class="text-left text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">
                                        <th class="px-4 py-3">${Perfectlum.escapeHtml(text.score)}</th>
                                        <th class="px-4 py-3">${Perfectlum.escapeHtml(text.limit)}</th>
                                        <th class="px-4 py-3">${Perfectlum.escapeHtml(text.measured)}</th>
                                        <th class="px-4 py-3">${Perfectlum.escapeHtml(text.status)}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 bg-white">
                                    ${scores.map((score) => `
                                        <tr data-history-check data-check-failed="${score.statusTone === 'danger'}">
                                            <td class="px-4 py-3 font-medium text-slate-800">${Perfectlum.escapeHtml(this.normalizeDisplayText(score.name))}</td>
                                            <td class="px-4 py-3 text-slate-600">${Perfectlum.escapeHtml(this.normalizeDisplayText(score.limit))}</td>
                                            <td class="px-4 py-3 text-slate-600">${Perfectlum.escapeHtml(this.normalizeDisplayText(score.measured))}</td>
                                            <td class="px-4 py-3">${this.renderBadge(score.statusLabel || '-', score.statusTone || 'neutral')}</td>
                                        </tr>`).join('')}
                                </tbody>
                            </table>
                        </div>` : ''}
                    ${questions.length ? `<div class="mt-5 grid gap-3">${questions.map((question) => `
                        <div data-history-check data-check-failed="${question.tone === 'danger'}" class="rounded-lg border border-slate-200 px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-sm font-medium text-slate-800">${Perfectlum.escapeHtml(this.normalizeDisplayText(question.text))}</p>
                                ${this.renderBadge(question.answer || '-', question.tone || 'neutral')}
                            </div>
                        </div>`).join('')}</div>` : ''}
                    ${comment ? `
                        <div class="mt-5 rounded-[1.25rem] border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">${Perfectlum.escapeHtml(text.comment)}</p>
                            <p class="mt-2 text-sm leading-6 text-slate-700">${Perfectlum.escapeHtml(this.normalizeDisplayText(comment))}</p>
                        </div>` : ''}
                    ${graphs.length ? this.renderGraphs(graphs) : ''}
                </section>`;
        },
        render(payload) {
            const performedAt = payload.performedAtIso
                ? formatHistoryDateTime(payload.performedAtIso, payload.performedAt || '-', payload.timezone || 'UTC')
                : (payload.performedAt || '-');
            this.title.textContent = payload.name || text.historySummary;
            this.subtitle.textContent = `${performedAt} · ${payload.timezone || 'UTC'} · ${payload.display?.display || '-'}`;
            const printUrl = payload.printUrl || '#';
            const downloadUrl = printUrl && printUrl !== '#'
                ? `${printUrl}${String(printUrl).includes('?') ? '&' : '?'}download=1`
                : '#';
            this.setActionLinksReady(false);
            this.printLink.setAttribute('href', printUrl);
            this.downloadLink?.setAttribute('href', downloadUrl);
            this.body.innerHTML = window.PerfectlumReportSummary.render(payload);
            if (window.lucide) window.lucide.createIcons();
        },
        async load(id, name) {
            const token = this.openSkeleton(id, name);
            try {
                const payload = await Perfectlum.request(`/api/history-modal/${id}`);
                if (this.activeId !== id || this.requestToken !== token) return;
                this.render(payload);
                await this.waitForBodyContentReady();
                if (this.activeId !== id || this.requestToken !== token) return;
                this.setActionLinksReady(true);
            } catch (error) {
                if (this.activeId !== id || this.requestToken !== token) return;
                this.setActionLinksReady(false);
                this.body.innerHTML = `<div data-feedback-error role="alert" class="rounded-[1.5rem] border border-rose-200 bg-rose-50 px-4 py-8 text-center text-sm text-rose-600">${Perfectlum.escapeHtml(text.failedToLoadHistorySummary)}</div>`;
            }
        }
    };

    function appendHistoryFilterParams(url, options = {}) {
        const filters = options.filters || historyFilterState.applied;
        if (filters.locations.length) url.searchParams.set('location_nodes', filters.locations.join(','));
        if (filters.displays.length) url.searchParams.set('display_ids', filters.displays.join(','));
        if (historiesTableState.search) url.searchParams.set('search', historiesTableState.search);
        if (historiesTableState.sortKey) {
            url.searchParams.set('sort', historiesTableState.sortKey);
            url.searchParams.set('order', historiesTableState.sortOrder);
        }
        if (options.includePaging !== false) {
            url.searchParams.set('page', String(historiesTableState.page));
            url.searchParams.set('limit', String(historiesTableState.limit));
        }
    }

    function historiesApiUrl() {
        const url = new URL('{{ url("api/histories") }}', window.location.origin);
        appendHistoryFilterParams(url, { includePaging: true });
        return `${url.pathname}${url.search}`;
    }

    function buildHistoryExportUrl(exportType) {
        const url = new URL('{{ url("reports/histories-reports") }}', window.location.origin);
        const loaded = new URL(historiesTableState.loadedUrl || historiesApiUrl(), window.location.origin);
        url.search = loaded.search;
        url.searchParams.delete('page');
        url.searchParams.delete('limit');
        url.searchParams.set('history_columns', visibleHistoryColumns().map(column => column.key).join(','));
        url.searchParams.set('export_type', exportType);
        return `${url.pathname}${url.search}`;
    }

    function renderHistoryResultBadge(result) {
        const key = String(result || '').toLowerCase();
        const labels = {passed:'Passed',failed:'Failed',skipped:'Skipped',canceled:'Canceled',excluded:'Excluded',unknown:'Unknown'};
        return Perfectlum.badge(labels[key] || 'Unknown', key === 'passed' ? 'success' : key === 'failed' ? 'danger' : 'neutral');
    }

    function renderHistoryScopeButton(type, id, label, badge) {
        const safeLabel = String(label || '').trim();
        const numericId = Number(id) || 0;
        if (!numericId || !safeLabel || safeLabel === '-') {
            return '';
        }

        return `
            <button type="button" data-history-open="${Perfectlum.escapeHtml(type)}" data-history-id="${numericId}" title="${Perfectlum.escapeHtml(safeLabel)}" class="history-scope-meta-button">
                <span class="history-scope-meta-badge">${Perfectlum.escapeHtml(badge)}</span>
                <span class="history-scope-meta-label">${Perfectlum.escapeHtml(safeLabel)}</span>
            </button>
        `;
    }

    function renderHistoryScopeStatic(label, badge) {
        const safeLabel = String(label || '').trim();
        if (!safeLabel || safeLabel === '-') {
            return '';
        }

        return `
            <span class="history-scope-meta-button" title="${Perfectlum.escapeHtml(safeLabel)}">
                <span class="history-scope-meta-badge">${Perfectlum.escapeHtml(badge)}</span>
                <span class="history-scope-meta-label">${Perfectlum.escapeHtml(safeLabel)}</span>
            </span>
        `;
    }

    function renderHistoryCell(key,r) {
        if(key==='name') {
            const id=Number(r.id)||0;
            const label=Perfectlum.escapeHtml(r.name||'-');
            return `<button type="button" data-history-summary-open="${id}" data-history-summary-name="${label}" title="${label}" class="history-record-title transition hover:underline">${label}</button>`;
        }
        if(key==='pattern')return `<span class="history-pattern-label" title="${Perfectlum.escapeHtml(r.pattern||'-')}">${Perfectlum.escapeHtml(r.pattern||'-')}</span>`;
        if(key==='scope'){
            return `<div class="history-scope-cell"><button type="button" data-history-open="display" data-history-id="${Number(r.displayId)||0}" title="${Perfectlum.escapeHtml(r.displayName||'-')}" class="history-scope-title transition hover:underline">${Perfectlum.displayIdentity(r.displayName)}</button></div>`;
        }
        if(key==='time')return `<span class="type-data-date text-slate-600">${Perfectlum.escapeHtml(r.timeIso?formatHistoryDateTime(r.timeIso,r.time||'-',r.timezone||'UTC'):(r.time||'-'))}</span><span class="sync-help">${Perfectlum.escapeHtml(r.timezone||'UTC')}</span>`;
        if(key==='result')return renderHistoryResultBadge(r.result);
        if(key==='workstation')return renderHistoryScopeButton('workstation',r.wsId,r.wsName,'WS');
        if(key==='workgroup')return renderHistoryScopeButton('workgroup',r.wgId,r.wgName,'WG');
        if(key==='facility')return Perfectlum.escapeHtml(r.facName||'-');
        return '';
    }
    function renderHistoriesRows() {
        const body=document.getElementById('history-table-body');if(!body)return;
        const cols=visibleHistoryColumns();
        let message='';
        if(historiesTableState.loading)message='<div data-pl-skeleton="table" role="status" aria-label="Loading history…">Loading history…</div>';
        else if(historiesTableState.errorMessage)message=Perfectlum.tableMessage('Unable to load records',historiesTableState.errorMessage,{retry:true,error:true});
        else if(!historiesTableState.rows.length)message=Perfectlum.tableMessage('No matching history','Adjust the search or filters to see other records.');
        if(message){body.innerHTML=`<tr><td colspan="${cols.length}" class="history-empty">${message}</td></tr>`;return;}
        body.innerHTML=historiesTableState.rows.map(r=>`<tr>${cols.map(c=>`<td data-history-column="${c.key}">${renderHistoryCell(c.key,r)}</td>`).join('')}</tr>`).join('');
    }

    function renderHistoriesPager() {
        const totalPages = Math.max(1, Math.ceil(historiesTableState.total / historiesTableState.limit));
        const currentPage = Math.min(historiesTableState.page, totalPages);
        const from = historiesTableState.total === 0 ? 0 : ((currentPage - 1) * historiesTableState.limit) + 1;
        const to = Math.min(historiesTableState.total, currentPage * historiesTableState.limit);
        const meta = document.getElementById('history-table-meta');
        const summary = document.getElementById('history-table-summary');
        const label = document.getElementById('history-page-label');
        const prev = document.getElementById('history-page-prev');
        const next = document.getElementById('history-page-next');
        if (meta) {
            meta.textContent = historiesTableState.errorMessage ? 'Unable to load' : historiesTableState.loading ? 'Loading...' : `${historiesTableState.total} results`;
            meta.classList.toggle('is-loading', historiesTableState.loading);
            meta.setAttribute('aria-busy', historiesTableState.loading ? 'true' : 'false');
        }
        if (summary) summary.textContent = historiesTableState.errorMessage ? 'Records unavailable' : historiesTableState.loading ? 'Loading page…' : `Showing ${from}-${to} of ${historiesTableState.total} results`;
        if (label) label.textContent = `Page ${currentPage} / ${totalPages}`;
        if (prev) prev.disabled = historiesTableState.loading || Boolean(historiesTableState.errorMessage) || historiesTableState.fetching || currentPage <= 1;
        if (next) next.disabled = historiesTableState.loading || Boolean(historiesTableState.errorMessage) || historiesTableState.fetching || currentPage >= totalPages;
    }

    function updateHistorySortIndicators() {
        document.querySelectorAll('[data-history-sort]').forEach((button) => {
            const key = button.getAttribute('data-history-sort');
            button.classList.toggle('is-active', key === historiesTableState.sortKey);
        });
        document.querySelectorAll('[data-history-sort-indicator]').forEach((node) => {
            const key = node.getAttribute('data-history-sort-indicator');
            if (key === historiesTableState.sortKey) {
                node.textContent = historiesTableState.sortOrder === 'asc' ? 'â†‘' : 'â†“';
            } else {
                node.textContent = 'â†•';
            }
        });
    }

    function updateHistorySortIndicatorsV2() {
        document.querySelectorAll('[data-history-sort]').forEach((button) => {
            const key = button.getAttribute('data-history-sort');
            button.classList.toggle('is-active', key === historiesTableState.sortKey);
        });
        document.querySelectorAll('[data-history-sort-indicator]').forEach((node) => {
            const key = node.getAttribute('data-history-sort-indicator');
            if (key === historiesTableState.sortKey) {
                node.innerHTML = historiesTableState.sortOrder === 'asc' ? '&#8593;' : '&#8595;';
            } else {
                node.innerHTML = '&#8597;';
            }
        });
    }

    function queueHistoriesAutoRefresh() {
            if (window.RemoteRefresh) {
                clearTimeout(historiesTableState.autoRefreshTimer);
                historiesTableState.autoRefreshTimer = null;
                window.RemoteRefresh.register('history-table-body', {root:'#history-table-body', clock:false, blocked:()=>historiesTableState.fetching, refresh:()=>loadHistoriesTable({silent:true})});
                return;
            }
        if (historiesTableState.autoRefreshTimer) {
            clearTimeout(historiesTableState.autoRefreshTimer);
            historiesTableState.autoRefreshTimer = null;
        }

        const interval = document.visibilityState === 'visible'
            ? historiesTableState.autoRefreshIntervalVisibleMs
            : historiesTableState.autoRefreshIntervalHiddenMs;

        historiesTableState.autoRefreshTimer = window.setTimeout(async () => {
            if (!document.body?.contains(document.getElementById('history-table-body'))) return;
            historiesTableState.autoRefreshTicks += 1;
            await loadHistoriesTable({ silent: true });
            queueHistoriesAutoRefresh();
        }, interval);
    }

    async function loadHistoriesTable(options = {}) {
        const silent = Boolean(options.silent);
        if (historiesTableState.fetching) { historiesTableState.pendingRefresh = true; return; }
        historiesTableState.fetching = true;
        if (!silent) {
            historiesTableState.loading = true;
            historiesTableState.errorMessage = '';
            renderHistoriesPager();
            renderHistoriesRows();
        }
        historiesTableState.errorMessage = '';
        try {
            const loadedUrl = historiesApiUrl();
            const payload = await Perfectlum.request(loadedUrl);
            historiesTableState.loadedUrl = loadedUrl;
            historiesTableState.rows = Array.isArray(payload?.data) ? payload.data : [];
            historiesTableState.total = Number(payload?.total || historiesTableState.rows.length || 0);
            const totalPages = Math.max(1, Math.ceil(historiesTableState.total / historiesTableState.limit));
            if (historiesTableState.page > totalPages) {
                historiesTableState.page = totalPages;
                historiesTableState.pendingRefresh = true;
                return;
            }
        } catch (error) {
                if (silent) throw error;
            if (error?.name === 'AbortError') return;
            historiesTableState.rows = [];
            historiesTableState.total = 0;
            historiesTableState.errorMessage = error.message || 'Check your connection and try again.';
        } finally {
            historiesTableState.fetching = false;
            historiesTableState.loading = false;
            renderHistoriesRows();
            renderHistoriesPager();
            if (historiesTableState.pendingRefresh) {
                historiesTableState.pendingRefresh = false;
                loadHistoriesTable();
            }
        }
    }

    function openHistoryHierarchy(type, id) {
        const numericId = Number(id) || 0;
        if (!numericId) return;
        window.dispatchEvent(new CustomEvent('open-hierarchy', {
            detail: { type, id: numericId }
        }));
    }

    function updateHistorySearchClearButton() {
        const input = document.getElementById('history-table-search');
        const button = document.getElementById('history-table-search-clear');
        if (!input || !button) return;

        if (String(input.value || '').length > 0) {
            button.removeAttribute('hidden');
        } else {
            button.setAttribute('hidden', 'hidden');
        }
    }

    function initHistoriesGrid() {
        const tableBody = document.getElementById('history-table-body');
        if (!tableBody || tableBody.dataset.historyInitialized === '1') return;
        tableBody.dataset.historyInitialized = '1';
        tableBody.addEventListener('click', (event) => {
            if (event.target.closest('[data-table-retry]')) loadHistoriesTable();
        });
        historySummaryModal.init();
        initHistoryTableTools();
        initHistoryFilterDrawer();
        document.getElementById('history-table-search')?.addEventListener('input', (event) => {
            updateHistorySearchClearButton();
            clearTimeout(historiesTableState.searchTimer);
            historiesTableState.search = String(event.target.value || '').trim();
            renderHistoryFilterChips();
            scheduleHistoryFilterPreview();
            historiesTableState.searchTimer = window.setTimeout(() => {
                historiesTableState.page = 1;
                historiesTableState.autoRefreshTicks = 0;
                loadHistoriesTable();
                queueHistoriesAutoRefresh();
            }, 350);
        });
        document.getElementById('history-table-search-clear')?.addEventListener('click', () => {
            const input = document.getElementById('history-table-search');
            if (!input) return;

            clearTimeout(historiesTableState.searchTimer);
            historiesTableState.searchTimer = null;
            const hadSearch = input.value.length > 0 || historiesTableState.search.length > 0;
            input.value = '';
            historiesTableState.search = '';
            historiesTableState.page = 1;
            historiesTableState.autoRefreshTicks = 0;
            updateHistorySearchClearButton();
            input.focus();

            if (hadSearch) {
                renderHistoryFilterChips();
                scheduleHistoryFilterPreview();
                loadHistoriesTable();
                queueHistoriesAutoRefresh();
            }
        });
        document.getElementById('history-table-head').addEventListener('click', (event) => {
                const button=event.target.closest('[data-history-sort]');if(!button)return;
                event.preventDefault();
                const key = button.getAttribute('data-history-sort');
                if (!key) return;
                if (historiesTableState.sortKey === key) {
                    historiesTableState.sortOrder = historiesTableState.sortOrder === 'asc' ? 'desc' : 'asc';
                } else {
                    historiesTableState.sortKey = key;
                    historiesTableState.sortOrder = key === 'time' ? 'desc' : 'asc';
                }
                historiesTableState.page = 1;
                historiesTableState.autoRefreshTicks = 0;
                updateHistorySortIndicatorsV2();
                loadHistoriesTable();
                queueHistoriesAutoRefresh();
        });
        document.getElementById('history-page-prev')?.addEventListener('click', () => {
            if (historiesTableState.page <= 1 || historiesTableState.loading || historiesTableState.fetching) return;
            historiesTableState.page -= 1;
            historiesTableState.autoRefreshTicks = 0;
            loadHistoriesTable();
            queueHistoriesAutoRefresh();
        });
        document.getElementById('history-page-next')?.addEventListener('click', () => {
            const totalPages = Math.max(1, Math.ceil(historiesTableState.total / historiesTableState.limit));
            if (historiesTableState.page >= totalPages || historiesTableState.loading || historiesTableState.fetching) return;
            historiesTableState.page += 1;
            historiesTableState.autoRefreshTicks = 0;
            loadHistoriesTable();
            queueHistoriesAutoRefresh();
        });

        document.getElementById('reset-history-filters')?.addEventListener('click', () => {
            clearTimeout(historiesTableState.searchTimer);
            document.getElementById('history-table-search').value = '';
            historiesTableState.search = '';
            historyFilterState.applied = { locations: [], displays: [] };
            historyFilterState.draft = historyFilterCopy(historyFilterState.applied);
            renderHistoryFilterTree();
            renderHistoryFilterDisplays();
            renderHistoryFilterSelectionSummary();
            scheduleHistoryFilterPreview();
            clearHistoryDisplayDeepLink();
            renderHistoryFilterChips();
            updateHistorySearchClearButton();
            refreshHistoriesGrid();
        });

        document.getElementById('history-table-body')?.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-history-summary-open]');
            if (trigger) {
                event.preventDefault();
                historySummaryModal.load(Number(trigger.dataset.historySummaryOpen), trigger.dataset.historySummaryName || 'History Summary');
                return;
            }
            const openTrigger = event.target.closest('[data-history-open]');
            if (!openTrigger) return;
            event.preventDefault();
            openHistoryHierarchy(openTrigger.dataset.historyOpen, openTrigger.dataset.historyId);
        });

        updateHistorySortIndicatorsV2();
        updateHistorySearchClearButton();
        loadHistoriesTable();
        if (initialHistoryModalId > 0 && !initialHistoryModalOpened) {
            initialHistoryModalOpened = true;
            window.setTimeout(() => {
                historySummaryModal.load(initialHistoryModalId, text.historySummary);
                const cleanUrl = new URL(window.location.href);
                cleanUrl.searchParams.delete('history_id');
                cleanUrl.searchParams.delete('open_history_id');
                window.history.replaceState(window.history.state, document.title, `${cleanUrl.pathname}${cleanUrl.search}${cleanUrl.hash}`);
            }, 120);
        }
        queueHistoriesAutoRefresh();
        document.addEventListener('visibilitychange', queueHistoriesAutoRefresh);
        window.addEventListener('focus', queueHistoriesAutoRefresh);
    }

    window.historyPageCleanup = function () {
        cleanupHistoryTableTools();
        if (historiesTableState.autoRefreshTimer) {
            clearTimeout(historiesTableState.autoRefreshTimer);
            historiesTableState.autoRefreshTimer = null;
        }
        try {
            closeHistoryFilter();
            closeHistoryExport();
            document.getElementById('history-export-confirm')?.remove();
            historySummaryModal.close();
        } catch (_) {}
        try {
            if (historySummaryModal.root && historySummaryModal.root.parentElement === document.body) {
                historySummaryModal.root.remove();
            }
        } catch (_) {}
    };

    window.addEventListener('beforeunload', () => {
        if (historiesTableState.autoRefreshTimer) {
            clearTimeout(historiesTableState.autoRefreshTimer);
            historiesTableState.autoRefreshTimer = null;
        }
    });

    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', initHistoriesGrid) : initHistoriesGrid();
})();
</script>

@include('common.navigations.footer')
