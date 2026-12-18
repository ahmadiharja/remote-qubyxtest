@once
    @if(session('platform', 'perfectlum') === 'perfectlum')
        <link rel="stylesheet" href="{{ Vite::asset('public/assets/manual-task-panes.css') }}">
    @else
        <link rel="stylesheet" href="{{ asset('assets/manual-task-panes.css') }}?v={{ @filemtime(public_path('assets/manual-task-panes.css')) ?: 1 }}">
    @endif
    <div id="task-editor-overlay" class="fixed inset-0 hidden bg-slate-950/40" style="z-index: 2147483600;"></div>
    <div id="task-editor-panel" role="dialog" aria-modal="true" aria-labelledby="task-editor-title" class="task-creation-panel fixed hidden flex-col overflow-hidden bg-white shadow-2xl" style="z-index: 2147483610;">
        <div class="task-creation-header sticky top-0 z-10">
            <div class="task-creation-header-row flex items-start justify-between">
                <span class="task-creation-header-icon">@include('tasks.partials.creation-icon', ['kind' => 'calendar'])</span>
                <div class="task-creation-header-copy min-w-0">
                    <span class="task-creation-eyebrow">{{ __('Task creation') }}</span>
                    <h3 id="task-editor-title" class="text-lg font-bold tracking-tight text-slate-950">{{ __('Schedule Task') }}</h3>
                </div>
                <button type="button" onclick="window.closeTaskEditor()" class="task-creation-close inline-flex shrink-0 items-center justify-center">
                    <span class="sr-only">{{ __('Close') }}</span>
                    <span class="manual-task-close-icon" aria-hidden="true"><img src="{{ asset('images/modal-consistency/close.svg') }}" alt=""></span>
                </button>
            </div>
        </div>
        <div class="task-creation-content flex min-h-0 flex-1 flex-col">
            <div id="tasks_edit_box" class="flex min-h-0 flex-1 flex-col">
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                    <div data-pl-skeleton="form" role="status" aria-label="{{ __('Loading form...') }}">{{ __('Loading form...') }}</div>
                </div>
            </div>
        </div>
    </div>
    <div id="task-mobile-picker-overlay" aria-hidden="true">
        <section id="task-mobile-picker-sheet" role="dialog" aria-modal="true" aria-label="{{ __('Select option') }}">
            <div class="task-mobile-picker-handle"></div>
            <header class="task-mobile-picker-head">
                <h3 id="task-mobile-picker-title">{{ __('Select option') }}</h3>
                <button type="button" id="task-mobile-picker-close" aria-label="{{ __('Close') }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 6 6 18"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                </button>
            </header>
            <div class="task-mobile-picker-body">
                <div id="task-mobile-picker-options"></div>
            </div>
        </section>
    </div>

    <dialog id="manual-pattern-preview" class="manual-pattern-dialog" aria-labelledby="manual-pattern-preview-title">
        <header><div><h3 id="manual-pattern-preview-title">{{ __('Display test pattern') }}</h3><p data-pattern-preview-source></p></div><button type="button" data-pattern-preview-close aria-label="{{ __('Close pattern preview') }}">×</button></header>
        <div class="manual-pattern-dialog-image"><img alt="" data-pattern-preview-image></div>
        <footer>{{ __('Web preview — scaled for viewing. The PC client displays the actual test pattern.') }}</footer>
    </dialog>
    <style>
        #task-editor-overlay {
            opacity: 0;
            pointer-events: none;
            transition: opacity 180ms ease;
        }

        #task-editor-overlay.task-editor-visible {
            opacity: 1;
            pointer-events: auto;
        }

        #task-editor-panel {
            opacity: 0;
            transform: translateY(1.5rem);
            transition:
                opacity 180ms ease,
                transform 240ms cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }

        #task-editor-panel.task-editor-visible {
            opacity: 1;
            transform: translateY(0);
        }

        .task-editor-targets-trigger {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            margin-top: 0.35rem;
            color: #0369a1;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            line-height: 1.25;
        }

        .task-editor-targets-trigger[hidden],
        .task-editor-targets-popover[hidden] {
            display: none;
        }

        .task-editor-targets-trigger:hover {
            color: #075985;
            text-decoration: underline;
        }

        .task-editor-targets-trigger:focus-visible {
            outline: 3px solid rgba(14, 165, 233, 0.25);
            outline-offset: 3px;
            border-radius: 0.25rem;
        }

        .task-editor-targets-trigger svg {
            width: 0.875rem;
            height: 0.875rem;
            transition: transform 160ms ease;
        }

        .task-editor-targets-trigger[aria-expanded="true"] svg {
            transform: rotate(180deg);
        }

        .task-editor-targets-popover {
            position: absolute;
            top: calc(100% + 0.5rem);
            right: 2rem;
            left: 2rem;
            z-index: 20;
            max-height: min(19rem, 55vh);
            overflow-y: auto;
            border: 1px solid #cbd5e1;
            border-radius: 0.75rem;
            background: #fff;
            box-shadow: 0 18px 42px -24px rgba(15, 23, 42, 0.35);
            padding: 0.75rem;
        }

        .schedule-targets-heading {
            display: flex;
            justify-content: space-between;
            padding: 0.3rem 0.4rem 0.7rem;
            color: #64748b;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .schedule-targets-list {
            display: grid;
            gap: 0.25rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .schedule-targets-list li {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
            border-radius: 0.5rem;
            background: #f8fafc;
            padding: 0.6rem 0.7rem;
        }

        .schedule-targets-index {
            display: inline-flex;
            flex: 0 0 1.5rem;
            align-items: center;
            justify-content: center;
            height: 1.5rem;
            border-radius: 999px;
            background: #e0f2fe;
            color: #0369a1;
            font-size: var(--type-caption);
            font-weight: var(--type-weight-medium);
        }

        .schedule-targets-copy {
            display: grid;
            gap: 0.15rem;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .schedule-targets-copy strong {
            color: #0f172a;
            font-size: var(--type-small);
            font-weight: var(--type-weight-strong);
        }

        .schedule-targets-copy small {
            color: #64748b;
            font-size: var(--type-caption);
        }

        @media (max-width: 767px) {
            .task-editor-targets-popover {
                right: 1rem;
                left: 1rem;
            }
        }

        @media (min-width: 768px) {
            #task-editor-panel {
                transform: translateX(2.25rem);
            }

            #task-editor-panel.task-editor-visible {
                transform: translateX(0);
            }

            body:not([data-surface="mobile"]) #task-editor-panel > .flex.min-h-0 {
                overflow-y: auto;
                overscroll-behavior: contain;
                padding-bottom: 7rem;
            }

            body:not([data-surface="mobile"]) #task-editor-panel .schedule-task-footer {
                position: fixed;
                right: 0;
                bottom: 0;
                left: 0;
                z-index: 2;
                margin: 0;
                border-top: 1px solid #e2e8f0;
                background: #fff;
                padding: 1rem 2rem 1.5rem;
            }
        }

    @media (prefers-reduced-motion: reduce) {
        #task-editor-overlay,
        #task-editor-panel {
            transition: none;
        }
    }

    body[data-surface="mobile"] #task-editor-panel {
        left: 50% !important;
        right: auto !important;
        top: auto !important;
        bottom: 0 !important;
        width: min(100vw, 440px) !important;
        max-width: 440px !important;
        height: auto !important;
        max-height: 86dvh !important;
        border: 1px solid rgba(203, 213, 225, 0.78) !important;
        border-bottom: 0 !important;
        border-radius: 1.05rem 1.05rem 0 0 !important;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%) !important;
        box-shadow: 0 -24px 70px rgba(15, 23, 42, 0.2) !important;
        transform: translate3d(-50%, 105%, 0) !important;
    }

    body[data-surface="mobile"] #task-editor-panel.task-editor-visible {
        transform: translate3d(-50%, 0, 0) !important;
    }

    body[data-surface="mobile"] #task-editor-panel > .sticky {
        border-bottom-color: rgba(226, 232, 240, 0.94) !important;
        background: rgba(255, 255, 255, 0.98) !important;
    }

    body[data-surface="mobile"] #task-editor-panel > .sticky > .flex.items-start {
        align-items: center !important;
        padding: 0.78rem 1rem !important;
    }

    body[data-surface="mobile"] #task-editor-title {
        font-size: var(--type-section) !important;
        line-height: 1.12 !important;
        letter-spacing: -0.045em !important;
    }

    body[data-surface="mobile"] #task-editor-subtitle {
        margin-top: 0.18rem !important;
        max-width: 16rem !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        color: #64748b !important;
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
    }

    body[data-surface="mobile"] #task-editor-panel button[onclick="window.closeTaskEditor()"] {
        width: 2.55rem !important;
        height: 2.55rem !important;
        border: 1px solid rgba(203, 213, 225, 0.78) !important;
        border-radius: 0.72rem !important;
        background: #fff !important;
        color: #64748b !important;
    }

    body[data-surface="mobile"] #task-editor-panel > .flex.min-h-0 {
        min-height: 0 !important;
        overflow-y: auto !important;
        padding: 0.72rem 1rem 0 !important;
        overscroll-behavior: contain !important;
        -webkit-overflow-scrolling: touch !important;
    }

    body[data-surface="mobile"] #tasks_edit_box {
        min-height: 0 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-task-main {
        gap: 0.68rem !important;
        padding: 0 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-task-row {
        grid-template-columns: 1fr !important;
        gap: 0.34rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-task-row > span,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel h4,
    body[data-surface="mobile"] #task-editor-panel .schedule-weekday-heading p {
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
        letter-spacing: 0.05em !important;
        text-transform: uppercase !important;
        color: #64748b !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-task-control,
    body[data-surface="mobile"] #task-editor-panel .schedule-task-control-static,
    body[data-surface="mobile"] #task-editor-panel input[type="date"],
    body[data-surface="mobile"] #task-editor-panel input[type="time"],
    body[data-surface="mobile"] #task-editor-panel input[type="number"],
    body[data-surface="mobile"] #task-editor-panel select {
        min-height: 2.72rem !important;
        height: 2.72rem !important;
        border-radius: 0.72rem !important;
        border-color: rgba(203, 213, 225, 0.86) !important;
        background: rgba(255, 255, 255, 0.96) !important;
        font-size: var(--type-small) !important;
        font-weight: var(--type-weight-strong) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel {
        position: relative !important;
        overflow: hidden !important;
        margin-top: 0.48rem !important;
        border: 1px solid rgba(203, 213, 225, 0.78) !important;
        border-radius: 0.86rem !important;
        background:
            radial-gradient(circle at 92% 0%, rgba(14, 165, 233, 0.1), transparent 34%),
            rgba(255, 255, 255, 0.96) !important;
        padding: 0.82rem !important;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.035) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel::before {
        content: '' !important;
        position: absolute !important;
        inset: 0 auto 0 0 !important;
        width: 3px !important;
        background: linear-gradient(180deg, #38bdf8, #0284c7) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel h4 {
        display: inline-flex !important;
        align-items: center !important;
        min-height: 1.65rem !important;
        border-radius: 999px !important;
        background: rgba(14, 165, 233, 0.1) !important;
        padding: 0 0.62rem !important;
        color: #0284c7 !important;
        font-size: var(--type-caption) !important;
        letter-spacing: .06em !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel p {
        margin-top: 0.48rem !important;
        font-size: var(--type-caption) !important;
        line-height: 1.35 !important;
        color: #64748b !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel .mt-7 {
        margin-top: 0.76rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-patterns,
    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-row {
        grid-template-columns: 1fr !important;
        gap: 0.5rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-options {
        margin-top: 0.72rem !important;
        border-top: 1px solid rgba(203, 213, 225, 0.7) !important;
        padding-top: 0.72rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice {
        display: grid !important;
        min-height: auto !important;
        gap: 0.38rem !important;
        border: 1px solid rgba(203, 213, 225, 0.76) !important;
        border-radius: 0.76rem !important;
        background: rgba(255, 255, 255, 0.94) !important;
        padding: 0.68rem 0.72rem !important;
        color: #111827 !important;
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.025) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice > span:first-of-type,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice > span:first-of-type {
        font-size: var(--type-small) !important;
        font-weight: var(--type-weight-strong) !important;
        color: #111827 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice::after,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice::after {
        content: 'Tap to select' !important;
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
        color: #94a3b8 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice:has(input[type="radio"]:checked),
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice:has(input[type="radio"]:checked),
    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice.mobile-choice-selected,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice.mobile-choice-selected {
        border-color: rgba(14, 165, 233, 0.38) !important;
        background: rgba(14, 165, 233, 0.1) !important;
        color: #0284c7 !important;
        box-shadow: 0 10px 22px rgba(14, 165, 233, 0.08) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice:has(input[type="radio"]:checked) > span:first-of-type,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice:has(input[type="radio"]:checked) > span:first-of-type,
    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice.mobile-choice-selected > span:first-of-type,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice.mobile-choice-selected > span:first-of-type {
        color: #0284c7 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice:has(input[type="radio"]:checked)::after,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice:has(input[type="radio"]:checked)::after {
        content: 'Selected' !important;
        color: #0284c7 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-every-row {
        display: grid !important;
        grid-template-columns: auto minmax(0, 1fr) !important;
        align-items: center !important;
        gap: 0.52rem !important;
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
        color: #64748b !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-number,
    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-number,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-number {
        width: 4.4rem !important;
        min-height: 2.45rem !important;
        height: 2.45rem !important;
        border: 1px solid rgba(203, 213, 225, 0.82) !important;
        border-radius: 0.68rem !important;
        background: #fff !important;
        color: #111827 !important;
        font-size: var(--type-small) !important;
        font-weight: var(--type-weight-strong) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-row {
        border: 1px solid rgba(203, 213, 225, 0.76) !important;
        border-radius: 0.76rem !important;
        background: rgba(255, 255, 255, 0.94) !important;
        padding: 0.72rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-every {
        display: grid !important;
        grid-template-columns: auto auto minmax(0, 1fr) !important;
        gap: 0.52rem !important;
        align-items: center !important;
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
        color: #475569 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekday-heading {
        margin-top: 0.72rem !important;
        border-top: 0 !important;
        padding-top: 0 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekday-heading p {
        margin-bottom: 0.42rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekday-grid,
    body[data-surface="mobile"] #task-editor-panel .schedule-month-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 0.42rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekday-choice span,
    body[data-surface="mobile"] #task-editor-panel .schedule-month-choice span {
        min-height: 2.3rem !important;
        border: 1px solid rgba(203, 213, 225, 0.72) !important;
        border-radius: 0.62rem !important;
        background: #fff !important;
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
        color: #64748b !important;
        box-shadow: none !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekday-choice input:checked + span,
    body[data-surface="mobile"] #task-editor-panel .schedule-month-choice input:checked + span {
        border-color: rgba(14, 165, 233, 0.38) !important;
        background: rgba(14, 165, 233, 0.1) !important;
        color: #0284c7 !important;
        box-shadow: none !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekday-summary,
    body[data-surface="mobile"] #task-editor-panel .schedule-month-summary {
        margin-top: 0.42rem !important;
        border-radius: 0.62rem !important;
        background: rgba(241, 245, 249, 0.84) !important;
        padding: 0.46rem 0.58rem !important;
        color: #64748b !important;
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-ordinal-row {
        grid-template-columns: 1fr !important;
        gap: 0.42rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-task-footer {
        position: sticky !important;
        bottom: 0 !important;
        z-index: 2 !important;
        margin: 0 -1rem !important;
        border-top: 1px solid rgba(226, 232, 240, 0.94) !important;
        background: rgba(248, 250, 252, 0.98) !important;
        padding: 0.72rem 1rem calc(0.72rem + env(safe-area-inset-bottom)) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-task-footer .schedule-task-submit {
        flex: 1 1 0 !important;
        min-width: 0 !important;
        width: auto !important;
        height: 2.9rem !important;
        border-radius: 0.72rem !important;
        background: linear-gradient(180deg, #38bdf8, #0284c7) !important;
        font-size: var(--type-caption) !important;
        font-weight: var(--type-weight-medium) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-task-footer .schedule-task-cancel {
        flex: 0 0 5.75rem !important;
        min-width: 5.75rem !important;
        min-height: 2.9rem !important;
        border-radius: 0.72rem !important;
        background: #fff !important;
        color: #334155 !important;
        padding: 0 0.5rem !important;
        white-space: nowrap !important;
    }

    #task-mobile-picker-overlay {
        position: fixed;
        inset: 0;
        z-index: 2147483620;
        display: none;
        background: rgba(15, 23, 42, 0.38);
        opacity: 0;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        transition: opacity 180ms ease;
    }

    #task-mobile-picker-overlay.is-open {
        display: block;
        opacity: 1;
    }

    #task-mobile-picker-sheet {
        position: fixed;
        left: 50%;
        bottom: 0;
        width: min(100vw, 440px);
        max-height: 72dvh;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        border-radius: 1rem 1rem 0 0;
        border: 1px solid rgba(203, 213, 225, 0.78);
        border-bottom: 0;
        background: linear-gradient(180deg, #fff, #f8fafc);
        box-shadow: 0 -24px 70px rgba(15, 23, 42, 0.2);
        transform: translate3d(-50%, 105%, 0);
        transition: transform 260ms cubic-bezier(0.32, 0.72, 0, 1);
    }

    #task-mobile-picker-overlay.is-open #task-mobile-picker-sheet {
        transform: translate3d(-50%, 0, 0);
    }

    .task-mobile-picker-handle {
        width: 2.6rem;
        height: 0.26rem;
        flex: 0 0 auto;
        align-self: center;
        border-radius: 999px;
        background: #cbd5e1;
        margin: 0.62rem 0 0.32rem;
    }

    .task-mobile-picker-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        border-bottom: 1px solid rgba(226, 232, 240, 0.94);
        padding: 0.68rem 1rem;
    }

    .task-mobile-picker-head h3 {
        margin: 0;
        font-size: var(--type-section);
        font-weight: var(--type-weight-strong);
        letter-spacing: -0.045em;
        color: #111827;
    }

    #task-mobile-picker-close {
        display: inline-flex;
        width: 2.55rem;
        height: 2.55rem;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(203, 213, 225, 0.78);
        border-radius: 0.72rem;
        background: #fff;
        color: #64748b;
    }

    .task-mobile-picker-body {
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 0.76rem 1rem calc(1rem + env(safe-area-inset-bottom));
    }

    #task-mobile-picker-options {
        display: grid;
        gap: 0.42rem;
    }

    .task-mobile-picker-option {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 0.7rem;
        align-items: center;
        min-height: 2.9rem;
        border: 1px solid rgba(203, 213, 225, 0.78);
        border-radius: 0.72rem;
        background: rgba(255, 255, 255, 0.96);
        padding: 0.64rem 0.74rem;
        color: #111827;
        text-align: left;
    }

    .task-mobile-picker-option strong {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
    }

    .task-mobile-picker-option svg {
        display: none;
        color: #0284c7;
    }

    .task-mobile-picker-option.is-active {
        border-color: rgba(14, 165, 233, 0.42);
        background: rgba(14, 165, 233, 0.1);
        color: #0284c7;
    }

    .task-mobile-picker-option:focus-visible {
        outline: 2px solid #38bdf8;
        outline-offset: -2px;
    }

    .task-mobile-picker-option.is-active svg {
        display: block;
    }

    .task-mobile-picker-empty {
        border: 1px dashed rgba(148, 163, 184, 0.28);
        border-radius: 0.72rem;
        background: rgba(255, 255, 255, 0.78);
        padding: 0.84rem;
        color: #64748b;
        text-align: center;
        font-size: var(--type-caption);
        font-weight: var(--type-weight-medium);
    }

    body:not([data-surface="mobile"]) #task-editor-panel select.mobile-task-native-select {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }

    body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button {
        display: flex;
        min-width: 0;
        width: 100%;
        height: 2.625rem;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        border: 1px solid #cbd5e1;
        border-radius: 0.625rem;
        background: #fff;
        padding: 0 0.75rem;
        color: #0f172a;
        text-align: left;
        font-size: var(--type-small);
        font-weight: var(--type-weight-medium);
        transition: border-color 160ms ease, box-shadow 160ms ease, background 160ms ease;
    }

    body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button span {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    body:not([data-surface="mobile"]) #task-editor-panel .schedule-monthly-ordinal-row .mobile-task-select-button {
        height: 2rem;
        border-radius: 0.5rem;
        padding: 0 0.5rem;
        font-size: var(--type-caption);
    }

    body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button:hover:not(:disabled) {
        border-color: #94a3b8;
    }

    body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button:focus-visible,
    body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button[aria-expanded="true"] {
        outline: none;
        border-color: #0ea5e9;
        box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.18);
    }

    body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button:disabled {
        cursor: default;
        background: #f8fafc;
        color: #94a3b8;
    }

    body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button.is-placeholder span {
        color: #0369a1;
        font-weight: var(--type-weight-strong);
    }

    body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button.is-placeholder:not(:disabled) {
        border-color: #bae6fd;
        background: #f8fcff;
    }

    body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button svg {
        transition: transform 160ms ease;
    }

    body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button[aria-expanded="true"] svg {
        transform: rotate(180deg);
    }

    #task-mobile-picker-overlay.is-desktop {
        position: absolute;
        background: transparent;
        backdrop-filter: none;
        -webkit-backdrop-filter: none;
    }

    #task-mobile-picker-overlay.is-desktop #task-mobile-picker-sheet {
        position: absolute;
        top: var(--task-picker-top, auto);
        right: auto;
        bottom: var(--task-picker-bottom, auto);
        left: var(--task-picker-left, auto);
        width: var(--task-picker-width, 20rem);
        max-height: var(--task-picker-height, 22rem);
        border: 1px solid #dbe5ef;
        border-radius: 0.75rem;
        background: #fff;
        box-shadow: 0 14px 38px -20px rgba(15, 23, 42, 0.28);
        opacity: 0;
        transform: translateY(-4px) scale(0.99);
        transition: opacity 150ms ease, transform 150ms ease;
        transform-origin: top center;
    }

    #task-mobile-picker-overlay.is-desktop.is-open #task-mobile-picker-sheet {
        opacity: 1;
        transform: translateY(0) scale(1);
    }

    #task-mobile-picker-overlay.is-desktop .task-mobile-picker-handle {
        display: none;
    }

    #task-mobile-picker-overlay.is-desktop .task-mobile-picker-head {
        display: none;
    }

    #task-mobile-picker-overlay.is-desktop .task-mobile-picker-body {
        padding: 0.375rem;
    }

    #task-mobile-picker-overlay.is-desktop #task-mobile-picker-options {
        gap: 0.125rem;
    }

    #task-mobile-picker-overlay.is-desktop .task-mobile-picker-option {
        min-height: 2.25rem;
        border: 0;
        border-radius: 0.5rem;
        background: #fff;
        padding: 0.45rem 0.65rem;
        transition: background 150ms ease, color 150ms ease;
    }

    #task-mobile-picker-overlay.is-desktop .task-mobile-picker-option:hover,
    #task-mobile-picker-overlay.is-desktop .task-mobile-picker-option:focus-visible {
        outline: none;
        background: #f1f5f9;
    }

    #task-mobile-picker-overlay.is-desktop .task-mobile-picker-option.is-active {
        background: #eaf7ff;
        color: #0369a1;
    }

    #task-mobile-picker-overlay.is-desktop .task-mobile-picker-option strong {
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
    }

    @media (prefers-reduced-motion: reduce) {
        #task-mobile-picker-overlay.is-desktop #task-mobile-picker-sheet,
        body:not([data-surface="mobile"]) #task-editor-panel .mobile-task-select-button svg {
            transition: none;
        }
    }

    body[data-surface="mobile"] #task-editor-panel select.mobile-task-native-select {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        min-height: 1px !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }

    body[data-surface="mobile"] #task-editor-panel .mobile-task-select-button {
        display: flex;
        min-height: 2.72rem;
        width: 100%;
        align-items: center;
        justify-content: space-between;
        gap: 0.72rem;
        border: 1px solid rgba(203, 213, 225, 0.86);
        border-radius: 0.72rem;
        background: rgba(255, 255, 255, 0.96);
        padding: 0 0.78rem;
        color: #111827;
        text-align: left;
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.025);
    }

    body[data-surface="mobile"] #task-editor-panel .mobile-task-select-button:disabled {
        background: rgba(241, 245, 249, 0.76);
        color: #94a3b8;
    }

    body[data-surface="mobile"] #task-editor-panel .mobile-task-select-button span {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--type-small);
        font-weight: var(--type-weight-strong);
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-task-main {
        gap: 0.58rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel {
        border-radius: 0.78rem !important;
        background: #fff !important;
        padding: 0.72rem !important;
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.028) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel::before {
        width: 2px !important;
        opacity: 0.8 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel h4 {
        min-height: 1.42rem !important;
        border-radius: 0.42rem !important;
        background: rgba(14, 165, 233, 0.08) !important;
        padding: 0 0.48rem !important;
        font-size: var(--type-caption) !important;
        letter-spacing: .06em !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel p {
        margin-top: 0.38rem !important;
        font-size: var(--type-caption) !important;
        line-height: 1.34 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel .mt-7 {
        margin-top: 0.62rem !important;
        gap: 0.52rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel .date-field,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel .date-time-fields,
    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-time-field {
        display: grid !important;
        grid-template-columns: 1fr !important;
        align-items: stretch !important;
        gap: 0.34rem !important;
        border: 1px solid rgba(203, 213, 225, 0.72) !important;
        border-radius: 0.68rem !important;
        background: rgba(248, 250, 252, 0.72) !important;
        padding: 0.48rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel .date-field > span,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel .date-time-fields > span,
    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-time-field > span {
        min-width: 0 !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        font-size: var(--type-caption) !important;
        line-height: 1 !important;
        letter-spacing: .06em !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel .date-field .schedule-inline-input,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel .date-time-fields .schedule-inline-input,
    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-time-field .schedule-inline-input {
        min-width: 0 !important;
        max-width: none !important;
        width: 100% !important;
        justify-self: stretch !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel input[type="date"],
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel input[type="time"] {
        min-height: 2.18rem !important;
        height: 2.18rem !important;
        width: 100% !important;
        min-width: 0 !important;
        border-radius: 0.56rem !important;
        font-size: var(--type-small) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-row {
        display: grid !important;
        grid-template-columns: 1fr !important;
        gap: 0.48rem !important;
        border: 0 !important;
        border-top: 1px solid rgba(203, 213, 225, 0.72) !important;
        border-radius: 0 !important;
        background: transparent !important;
        padding: 0.58rem 0 0 !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-every {
        grid-template-columns: auto 4.4rem minmax(0, 1fr) !important;
        border: 1px solid rgba(203, 213, 225, 0.72) !important;
        border-radius: 0.68rem !important;
        background: rgba(248, 250, 252, 0.72) !important;
        padding: 0.48rem 0.56rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-options {
        margin-top: 0.58rem !important;
        padding-top: 0.58rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-options {
        display: flex !important;
        gap: 0.42rem !important;
        overflow-x: auto !important;
        margin-right: -0.72rem !important;
        padding-right: 0.72rem !important;
        padding-bottom: 0.1rem !important;
        cursor: grab !important;
        scroll-snap-type: x proximity !important;
        -webkit-overflow-scrolling: touch !important;
        scrollbar-width: none !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-options::-webkit-scrollbar {
        display: none !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-options.is-dragging {
        cursor: grabbing !important;
        scroll-snap-type: none !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice {
        flex: 0 0 9.7rem !important;
        scroll-snap-align: start !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice {
        border-radius: 0.68rem !important;
        padding: 0.58rem 0.62rem !important;
        box-shadow: none !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice::after,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice::after {
        content: '' !important;
        display: none !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-choice > span:first-of-type,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice > span:first-of-type {
        font-size: var(--type-small) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-patterns {
        grid-template-columns: 1fr !important;
        gap: 0.46rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-choice {
        min-height: 0 !important;
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) auto !important;
        align-items: center !important;
        gap: 0.58rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-day-choice .schedule-monthly-number {
        justify-self: end !important;
        align-self: center !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-ordinal-choice {
        grid-template-columns: minmax(0, 0.72fr) minmax(0, 1.28fr) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-ordinal-row {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) !important;
        gap: 0.4rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-ordinal-row .mobile-task-select-button {
        min-height: 2.38rem !important;
        height: 2.38rem !important;
        border-radius: 0.6rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-ordinal-row .mobile-task-select-button span {
        font-size: var(--type-caption) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-single .schedule-daily-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-interval .schedule-daily-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-interval .schedule-weekly-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-interval .schedule-monthly-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-weekly .schedule-daily-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-single .schedule-monthly-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-weekly .schedule-monthly-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-daily .schedule-weekly-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-daily .schedule-monthly-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-monthly .schedule-daily-options,
    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-monthly .schedule-weekly-options {
        display: none !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-single-run-panel.mobile-kind-single {
        padding-bottom: 0.72rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-daily-number,
    body[data-surface="mobile"] #task-editor-panel .schedule-weekly-number,
    body[data-surface="mobile"] #task-editor-panel .schedule-monthly-number {
        min-height: 2.38rem !important;
        height: 2.38rem !important;
        border-radius: 0.6rem !important;
        font-size: var(--type-small) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekday-grid,
    body[data-surface="mobile"] #task-editor-panel .schedule-month-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 0.36rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekday-choice span,
    body[data-surface="mobile"] #task-editor-panel .schedule-month-choice span {
        min-height: 2.08rem !important;
        border-radius: 0.55rem !important;
        font-size: var(--type-caption) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-weekday-summary,
    body[data-surface="mobile"] #task-editor-panel .schedule-month-summary {
        margin-top: 0.36rem !important;
        padding: 0.42rem 0.52rem !important;
        font-size: var(--type-caption) !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-enable-toggle-track {
        width: 3.24rem !important;
        height: 1.86rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-enable-toggle-knob {
        width: 1.38rem !important;
        height: 1.38rem !important;
        top: 0.24rem !important;
        left: 0.24rem !important;
    }

    body[data-surface="mobile"] #task-editor-panel .schedule-enable-toggle input:checked + .schedule-enable-toggle-track .schedule-enable-toggle-knob {
        transform: translateX(1.38rem) !important;
    }
</style>

    <script>
        (function () {
            const overlay = document.getElementById('task-editor-overlay');
            const panel = document.getElementById('task-editor-panel');
            const box = document.getElementById('tasks_edit_box');
            const titleEl = document.getElementById('task-editor-title');
            const mobilePickerOverlay = document.getElementById('task-mobile-picker-overlay');
            const mobilePickerSheet = document.getElementById('task-mobile-picker-sheet');
            const mobilePickerTitle = document.getElementById('task-mobile-picker-title');
            const mobilePickerOptions = document.getElementById('task-mobile-picker-options');
            const mobilePickerClose = document.getElementById('task-mobile-picker-close');
            const csrfToken = @json(csrf_token());
            const loadingLabel = @js(e(__('Loading form...')));
            const loadingMarkup = `<div data-pl-skeleton="form" role="status" aria-label="${loadingLabel}">${loadingLabel}</div>`;
            const defaultTitle = @json(__('Add scheduled task'));
            const transitionMs = 260;
            let closeTimer = null;
            let isPanelOpen = false;
            let focusReturn = null;
            let activeMobileSelect = null;
            let activeSelectTrigger = null;

            if (overlay && overlay.parentElement !== document.body) {
                document.body.appendChild(overlay);
            }

            if (panel && panel.parentElement !== document.body) {
                document.body.appendChild(panel);
            }

            if (mobilePickerOverlay && mobilePickerOverlay.parentElement !== document.body) {
                document.body.appendChild(mobilePickerOverlay);
            }

            if (!window.PerfectlumModalLock) {
                window.PerfectlumModalLock = {
                    count: 0,
                    previousHtmlOverflow: '',
                    previousBodyOverflow: '',
                    previousScrollAreaOverflowY: '',
                    previousPageStageOverflow: '',
                    lock() {
                        this.count += 1;
                        if (this.count > 1) {
                            return;
                        }

                        const scrollArea = document.getElementById('desktop-scroll-area');
                        const pageStage = document.getElementById('desktop-page-stage');
                        this.previousHtmlOverflow = document.documentElement.style.overflow || '';
                        this.previousBodyOverflow = document.body.style.overflow || '';
                        this.previousScrollAreaOverflowY = scrollArea?.style.overflowY || '';
                        this.previousPageStageOverflow = pageStage?.style.overflow || '';

                        document.documentElement.style.overflow = 'hidden';
                        document.body.style.overflow = 'hidden';
                        if (scrollArea) {
                            scrollArea.style.overflowY = 'hidden';
                        }
                        if (pageStage) {
                            pageStage.style.overflow = 'hidden';
                        }
                    },
                    unlock() {
                        this.count = Math.max(0, this.count - 1);
                        if (this.count !== 0) {
                            return;
                        }

                        const scrollArea = document.getElementById('desktop-scroll-area');
                        const pageStage = document.getElementById('desktop-page-stage');
                        document.documentElement.style.overflow = this.previousHtmlOverflow;
                        document.body.style.overflow = this.previousBodyOverflow;
                        if (scrollArea) {
                            scrollArea.style.overflowY = this.previousScrollAreaOverflowY;
                        }
                        if (pageStage) {
                            pageStage.style.overflow = this.previousPageStageOverflow;
                        }
                    },
                };
            }

            function flash(type, message) {
                if (typeof window.notify === 'function') {
                    window.notify(type, message);
                    return;
                }

                console[type === 'success' ? 'log' : 'error'](message);
            }

            function isMobileSurface() {
                return document.body?.dataset?.surface === 'mobile';
            }

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, (char) => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;',
                }[char]));
            }

            function selectedText(select) {
                const option = select?.selectedOptions?.[0];
                return option?.textContent?.trim() || select?.querySelector('option')?.textContent?.trim() || @json(__('Select option'));
            }

            function updateMobileSelectButton(select) {
                const button = select?.nextElementSibling?.matches?.('.mobile-task-select-button')
                    ? select.nextElementSibling
                    : null;
                if (!button) return;
                const label = button.querySelector('span');
                if (label) label.textContent = selectedText(select);
                button.disabled = !!select.disabled;
                button.classList.toggle('is-placeholder', !select.value);
                button.setAttribute('aria-label', `${selectFieldLabel(select)}: ${selectedText(select)}`);
            }

            function syncMobileSelectButtons(root = panel) {
                root.querySelectorAll('select.mobile-task-native-select').forEach(updateMobileSelectButton);
            }

            function currentScheduleTypeMeta(value, root = panel) {
                const select = root.querySelector('#scheduletype');
                const label = (select?.selectedOptions?.[0]?.textContent || '').trim().toLowerCase();
                const raw = String(value ?? select?.value ?? '');

                if (raw === '0' || label.includes('start-up') || label.includes('startup')) return 'startup';
                if (['5', '6', '7'].includes(raw)) return 'interval';
                if (label.includes('weekly')) return 'weekly';
                if (label.includes('daily')) return 'daily';
                if (label.includes('quarter') || label.includes('annual')) return 'interval';
                if (label.includes('monthly')) return 'monthly';
                if (label.includes('once') || label.includes('single') || label.includes('start')) return 'single';

                if (raw === '2') return 'daily';
                if (raw === '3') return 'weekly';
                if (raw === '4') return 'monthly';
                return 'single';
            }

            function scheduleTypeCopy(kind, select) {
                const selectedLabel = select?.selectedOptions?.[0]?.textContent?.trim() || '';
                if (kind === 'startup') {
                    return {
                        title: @json(__('Start-up schedule')),
                        body: @json(__('Runs whenever the PerfectLum PC client starts.')),
                    };
                }
                if (kind === 'daily') {
                    return {
                        title: @json(__('Daily schedule')),
                        body: @json(__('Choose the start date, time, and daily pattern.')),
                    };
                }

                if (kind === 'weekly') {
                    return {
                        title: @json(__('Weekly schedule')),
                        body: @json(__('Set the time, interval, and weekdays for this task.')),
                    };
                }

                if (kind === 'monthly') {
                    return {
                        title: `${selectedLabel || @json(__('Monthly'))} ${@json(__('schedule'))}`,
                        body: @json(__('Choose a calendar day or weekday pattern, then select active months.')),
                    };
                }

                if (kind === 'interval') {
                    return {
                        title: `${selectedLabel} ${@json(__('schedule'))}`,
                        body: @json(__('This task repeats from the start date and time at the selected interval.')),
                    };
                }

                return {
                    title: selectedLabel ? `${selectedLabel} ${@json(__('schedule'))}` : @json(__('Single run schedule')),
                    body: @json(__('Choose the date and time for this task.')),
                };
            }

            function selectFieldLabel(select) {
                return select?.getAttribute('aria-label')
                    || select?.closest('label')?.querySelector(':scope > span')?.textContent?.trim()
                    || select?.closest('.schedule-task-row')?.querySelector(':scope > span')?.textContent?.trim()
                    || @json(__('Select option'));
            }

            function renderMobilePickerOptions() {
                if (!activeMobileSelect || !mobilePickerOptions) return;
                const rows = Array.from(activeMobileSelect.options || [])
                    .map((option) => ({
                        value: option.value,
                        label: option.textContent.trim(),
                        disabled: option.disabled,
                        selected: option.selected,
                    }))
                    .filter((option) => option.value !== '');

                mobilePickerOptions.innerHTML = rows.length ? rows.map((option) => `
                    <button type="button"
                        class="task-mobile-picker-option ${option.selected ? 'is-active' : ''}"
                        data-mobile-picker-value="${escapeHtml(option.value)}"
                        ${option.disabled ? 'disabled' : ''}>
                        <strong>${escapeHtml(option.label)}</strong>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 6 9 17l-5-5"/>
                        </svg>
                    </button>
                `).join('') : `<div class="task-mobile-picker-empty">${@json(__('No option found.'))}</div>`;
            }

            function positionTaskSelectPicker() {
                if (isMobileSurface() || !activeSelectTrigger || !mobilePickerOverlay) return;
                const rect = activeSelectTrigger.getBoundingClientRect();
                const triggerStyle = window.getComputedStyle(activeSelectTrigger);
                mobilePickerOverlay.style.setProperty('--task-picker-font-size', triggerStyle.fontSize);
                mobilePickerOverlay.style.setProperty('--task-picker-line-height', triggerStyle.lineHeight);
                const panelRect = panel.getBoundingClientRect();
                const scaleX = panelRect.width / panel.offsetWidth || 1;
                const scaleY = panelRect.height / panel.offsetHeight || 1;
                const spaceBelow = (panelRect.bottom - rect.bottom) / scaleY - 12;
                const spaceAbove = (rect.top - panelRect.top) / scaleY - 12;
                const openAbove = spaceBelow < 260 && spaceAbove > spaceBelow;
                const availableHeight = Math.max(120, Math.min(360, (openAbove ? spaceAbove : spaceBelow) - 6));
                const width = Math.min(rect.width / scaleX, panel.offsetWidth - 24);
                const left = Math.max(12, Math.min((rect.left - panelRect.left) / scaleX, panel.offsetWidth - width - 12));
                mobilePickerOverlay.style.setProperty('--task-picker-width', `${width}px`);
                mobilePickerOverlay.style.setProperty('--task-picker-left', `${left}px`);
                mobilePickerOverlay.style.setProperty('--task-picker-height', `${availableHeight}px`);
                mobilePickerOverlay.style.setProperty('--task-picker-top', openAbove ? 'auto' : `${(rect.bottom - panelRect.top) / scaleY + 6}px`);
                mobilePickerOverlay.style.setProperty('--task-picker-bottom', openAbove ? `${(panelRect.bottom - rect.top) / scaleY + 6}px` : 'auto');
            }

            function openMobileSelectPicker(select) {
                if (!select || select.disabled) return;
                activeMobileSelect = select;
                activeSelectTrigger = select.nextElementSibling?.matches?.('.mobile-task-select-button')
                    ? select.nextElementSibling
                    : null;
                if (mobilePickerTitle) mobilePickerTitle.textContent = selectFieldLabel(select);
                mobilePickerSheet?.setAttribute('aria-label', selectFieldLabel(select));
                renderMobilePickerOptions();
                const pickerParent = isMobileSurface() ? document.body : panel;
                if (mobilePickerOverlay?.parentElement !== pickerParent) pickerParent.appendChild(mobilePickerOverlay);
                mobilePickerOverlay?.classList.toggle('is-desktop', !isMobileSurface());
                positionTaskSelectPicker();
                mobilePickerOverlay?.classList.add('is-open');
                mobilePickerOverlay?.setAttribute('aria-hidden', 'false');
                activeSelectTrigger?.setAttribute('aria-expanded', 'true');
                window.setTimeout(() => {
                    if (activeMobileSelect === select && mobilePickerOverlay?.classList.contains('is-open')) {
                        (mobilePickerOptions?.querySelector('.task-mobile-picker-option.is-active:not(:disabled)')
                            || mobilePickerOptions?.querySelector('.task-mobile-picker-option:not(:disabled)'))?.focus();
                    }
                }, isMobileSurface() ? 120 : 30);
            }

            function closeMobileSelectPicker(restoreFocus = false) {
                const trigger = activeSelectTrigger;
                mobilePickerOverlay?.classList.remove('is-open');
                mobilePickerOverlay?.setAttribute('aria-hidden', 'true');
                trigger?.setAttribute('aria-expanded', 'false');
                activeMobileSelect = null;
                activeSelectTrigger = null;
                if (restoreFocus && trigger?.isConnected) trigger.focus({ preventScroll: true });
            }

            function enhanceMobileSelects(form) {
                form.querySelectorAll('select:not(.task-creation-native-choice)').forEach((select) => {
                    if (select.dataset.mobilePickerEnhanced === '1') {
                        updateMobileSelectButton(select);
                        return;
                    }

                    select.dataset.mobilePickerEnhanced = '1';
                    select.classList.add('mobile-task-native-select');
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'mobile-task-select-button';
                    button.setAttribute('aria-haspopup', 'dialog');
                    button.setAttribute('aria-expanded', 'false');
                    button.innerHTML = `
                        <span>${escapeHtml(selectedText(select))}</span>
                        <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    `;
                    button.addEventListener('click', () => openMobileSelectPicker(select));
                    button.addEventListener('keydown', (event) => {
                        if (event.key !== 'ArrowDown') return;
                        event.preventDefault();
                        openMobileSelectPicker(select);
                    });
                    select.insertAdjacentElement('afterend', button);
                    select.tabIndex = -1;
                    select.setAttribute('aria-hidden', 'true');
                    select.addEventListener('change', () => updateMobileSelectButton(select));
                    select.addEventListener('invalid', (event) => {
                        event.preventDefault();
                        openMobileSelectPicker(select);
                    });
                    updateMobileSelectButton(select);
                });
            }

            function bindMouseDragScroller(scroller) {
                if (!scroller || scroller.dataset.mobileDragBound === '1') return;
                scroller.dataset.mobileDragBound = '1';
                let active = false;
                let startX = 0;
                let startLeft = 0;
                let dragMoved = false;
                let pressedChoice = null;

                scroller.addEventListener('pointerdown', (event) => {
                    if (event.pointerType === 'touch') return;
                    active = true;
                    dragMoved = false;
                    startX = event.clientX;
                    startLeft = scroller.scrollLeft;
                    pressedChoice = event.target.closest('.schedule-daily-choice, .schedule-monthly-choice');
                    scroller.setPointerCapture?.(event.pointerId);
                });

                scroller.addEventListener('pointermove', (event) => {
                    if (!active) return;
                    const delta = event.clientX - startX;
                    if (Math.abs(delta) > 8) {
                        dragMoved = true;
                        scroller.classList.add('is-dragging');
                    }
                    if (!dragMoved) return;
                    event.preventDefault();
                    scroller.scrollLeft = startLeft - delta;
                });

                const endDrag = (event) => {
                    if (!active) return;
                    const shouldSuppressClick = dragMoved;
                    active = false;
                    scroller.classList.remove('is-dragging');
                    scroller.releasePointerCapture?.(event.pointerId);
                    if (shouldSuppressClick) {
                        scroller.dataset.suppressNextClick = '1';
                        window.setTimeout(() => {
                            delete scroller.dataset.suppressNextClick;
                            dragMoved = false;
                        }, 0);
                    } else {
                        if (pressedChoice) {
                            chooseMobileRadioCard(pressedChoice);
                        }
                        dragMoved = false;
                    }
                    pressedChoice = null;
                };

                scroller.addEventListener('click', (event) => {
                    if (scroller.dataset.suppressNextClick !== '1') return;
                    event.preventDefault();
                    event.stopPropagation();
                    delete scroller.dataset.suppressNextClick;
                }, true);
                scroller.addEventListener('pointerup', endDrag);
                scroller.addEventListener('pointercancel', endDrag);
                scroller.addEventListener('pointerleave', endDrag);
            }

            function chooseMobileRadioCard(choice) {
                const input = choice?.querySelector?.('input[type="radio"]');
                if (!input || input.disabled) return;
                input.checked = true;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
                syncMobileRadioGroup(input.name, choice.closest('form') || panel);
            }

            function syncMobileRadioGroup(name, root = panel) {
                if (!name) return;
                root.querySelectorAll(`input[type="radio"][name="${CSS.escape(name)}"]`).forEach((radio) => {
                    const card = radio.closest('.schedule-daily-choice, .schedule-monthly-choice');
                    card?.classList.toggle('mobile-choice-selected', radio.checked);
                });
            }

            function syncMobileRadioCards(form) {
                if (!isMobileSurface()) return;
                const groups = [
                    Array.from(form.querySelectorAll('.schedule-daily-choice')),
                    Array.from(form.querySelectorAll('.schedule-monthly-choice')),
                ];

                groups.forEach((choices) => {
                    if (!choices.length) return;
                    const update = () => {
                        choices.forEach((choice) => {
                            const input = choice.querySelector('input[type="radio"]');
                            choice.classList.toggle('mobile-choice-selected', !!input?.checked);
                        });
                    };

                    choices.forEach((choice) => {
                        if (choice.dataset.mobileRadioBound === '1') return;
                        choice.dataset.mobileRadioBound = '1';
                        const input = choice.querySelector('input[type="radio"]');
                        if (!input) return;
                        choice.addEventListener('click', (event) => {
                            const target = event.target;
                            if (target?.matches?.('input, select, option, button') || target?.closest?.('.mobile-task-select-button')) {
                                return;
                            }
                            event.preventDefault();
                            chooseMobileRadioCard(choice);
                        });
                        input.addEventListener('change', () => {
                            update();
                            syncMobileRadioGroup(input.name, form);
                        });
                    });
                    update();
                });
            }

            function openPanel() {
                if (closeTimer) {
                    window.clearTimeout(closeTimer);
                    closeTimer = null;
                }

                overlay.classList.remove('hidden');
                panel.classList.remove('hidden');
                panel.classList.add('flex');

                if (!isPanelOpen) {
                    focusReturn = document.activeElement;
                    window.PerfectlumModalLock?.lock();
                }

                isPanelOpen = true;
                window.requestAnimationFrame(() => {
                    overlay.classList.add('task-editor-visible');
                    panel.classList.add('task-editor-visible');
                    panel.querySelector('button[onclick="window.closeTaskEditor()"]')?.focus({ preventScroll: true });
                });
            }

            function closePanel() {
                if (!isPanelOpen && panel.classList.contains('hidden')) {
                    return;
                }

                isPanelOpen = false;
                closeMobileSelectPicker();
                document.getElementById('manual-pattern-preview')?.close();
                overlay.classList.remove('task-editor-visible');
                panel.classList.remove('task-editor-visible');

                closeTimer = window.setTimeout(() => {
                    overlay.classList.add('hidden');
                    panel.classList.add('hidden');
                    panel.classList.remove('flex');
                    window.PerfectlumModalLock?.unlock();
                    box.innerHTML = loadingMarkup;
                    if (titleEl) titleEl.textContent = defaultTitle;
                    if (focusReturn?.isConnected) focusReturn.focus({ preventScroll: true });
                    focusReturn = null;
                    closeTimer = null;
                }, transitionMs);
            }

            function toggleTaskSections(selectValue) {
                const root = panel;
                const kind = currentScheduleTypeMeta(selectValue, root);
                const setFieldsEnabled = (container, enabled) => {
                    if (!container) {
                        return;
                    }
                    container.querySelectorAll('input, select, textarea').forEach((field) => {
                        if (field.type !== 'hidden') {
                            field.disabled = !enabled;
                        }
                    });
                };
                root.querySelectorAll('.date-time-fields').forEach((el) => {
                    el.style.display = 'none';
                    setFieldsEnabled(el, false);
                });
                root.querySelectorAll('.week_field_box').forEach((el) => {
                    el.style.display = 'none';
                    setFieldsEnabled(el, false);
                });

                const dailyBox = root.querySelector('#daily_field_box');
                const weeklyBox = root.querySelector('#weekly_field_box');
                const monthlyBox = root.querySelector('#monthly_field_box');
                const dateFields = root.querySelectorAll('.date-time-fields');
                const dateOnlyFields = root.querySelectorAll('.date-field');
                const recurrenceTitle = root.querySelector('#schedule-recurrence-title');
                const recurrencePanel = root.querySelector('.schedule-single-run-panel');

                if (dailyBox) dailyBox.style.display = 'none';
                if (weeklyBox) weeklyBox.style.display = 'none';
                if (monthlyBox) monthlyBox.style.display = 'none';
                setFieldsEnabled(dailyBox, false);
                setFieldsEnabled(weeklyBox, false);
                setFieldsEnabled(monthlyBox, false);
                dateOnlyFields.forEach((el) => {
                    el.style.display = '';
                    setFieldsEnabled(el, true);
                });
                if (recurrenceTitle) {
                    const copy = scheduleTypeCopy(kind, root.querySelector('#scheduletype'));
                    recurrenceTitle.textContent = copy.title;
                    const description = root.querySelector('.schedule-recurrence-description');
                    if (description) description.textContent = copy.body;
                }
                if (recurrencePanel) {
                    recurrencePanel.classList.remove('mobile-kind-startup', 'mobile-kind-single', 'mobile-kind-daily', 'mobile-kind-weekly', 'mobile-kind-monthly', 'mobile-kind-interval');
                    recurrencePanel.classList.add(`mobile-kind-${kind}`);
                }

                if (kind !== 'weekly' && kind !== 'startup') {
                    dateFields.forEach((el) => {
                        el.style.display = '';
                        setFieldsEnabled(el, true);
                    });
                }

                if (kind === 'daily') {
                    if (dailyBox) {
                        dailyBox.style.display = '';
                        setFieldsEnabled(dailyBox, true);
                    }
                }

                if (kind === 'weekly' || kind === 'startup') {
                    if (weeklyBox && kind === 'weekly') {
                        weeklyBox.style.display = '';
                        setFieldsEnabled(weeklyBox, true);
                    }
                    dateOnlyFields.forEach((el) => {
                        el.style.display = 'none';
                        setFieldsEnabled(el, false);
                    });
                }

                if (kind === 'monthly') {
                    if (monthlyBox) {
                        monthlyBox.style.display = '';
                        setFieldsEnabled(monthlyBox, true);
                    }
                }
                syncMobileSelectButtons(root);
            }

            function selectedScheduleChoices(form, selector) {
                return Array.from(form.querySelectorAll(selector))
                    .filter((choice) => choice.querySelector('input')?.checked)
                    .map((choice) => ({
                        value: choice.querySelector('input')?.value || '',
                        short: choice.querySelector('span')?.textContent?.trim() || '',
                    }));
            }

            function compactWeekdays(days) {
                const values = days.map((day) => day.value).join(',');
                if (values === '1,2,3,4,5,6,7') return `${days[0].short}–${days[6].short}`;
                if (values === '1,2,3,4,5') return `${days[0].short}–${days[4].short}`;
                return days.map((day) => day.short).join(', ');
            }

            function compactMonths(months) {
                if (months.length === 12) return @json(__('Every month'));
                return months.map((month) => month.short).join(', ');
            }

            function bindWeekdaySummary(form) {
                const summary = form.querySelector('#schedule-weekday-summary');
                const choices = Array.from(form.querySelectorAll('.schedule-weekday-choice'));
                if (!summary || choices.length === 0) {
                    return;
                }

                const syncSummary = () => {
                    const selected = selectedScheduleChoices(form, '.schedule-weekday-choice');
                    summary.textContent = selected.length
                        ? `${selected.length} ${@json(__('days selected'))} · ${compactWeekdays(selected)}`
                        : @json(__('No weekdays selected'));
                };

                choices.forEach((choice) => {
                    choice.querySelector('input')?.addEventListener('change', syncSummary);
                });
                syncSummary();
            }

            function bindMonthSummary(form) {
                const summary = form.querySelector('#schedule-month-summary');
                const choices = Array.from(form.querySelectorAll('.schedule-month-choice'));
                if (!summary || choices.length === 0) {
                    return;
                }

                const syncSummary = () => {
                    const selected = selectedScheduleChoices(form, '.schedule-month-choice');
                    summary.textContent = selected.length
                        ? compactMonths(selected)
                        : @json(__('No months selected'));
                };

                choices.forEach((choice) => {
                    choice.querySelector('input')?.addEventListener('change', syncSummary);
                });
                syncSummary();
            }

            function bindSchedulePreview(form) {
                const preview = form.querySelector('#schedule-preview-text');
                if (!preview) return;

                const formatDate = (value) => {
                    if (!value) return @json(__('a start date you choose'));
                    const date = new Date(`${value}T12:00:00`);
                    return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'short', year: 'numeric' }).format(date);
                };

                const update = () => {
                    const type = form.querySelector('#scheduletype');
                    const kind = currentScheduleTypeMeta(type?.value, form);
                    const typeLabel = type?.selectedOptions?.[0]?.textContent?.trim() || @json(__('Schedule'));
                    const startDate = formatDate(form.querySelector('input[name="startdate"]:not(:disabled)')?.value);
                    const time = Array.from(form.querySelectorAll('input[name="starttime"]')).find((field) => !field.disabled)?.value || @json(__('a time you choose'));
                    let sentence;

                    if (!type?.value) {
                        sentence = @json(__('Choose a schedule type to see when this task will run.'));
                    } else if (kind === 'startup') {
                        sentence = @json(__('Runs whenever the PerfectLum PC client starts.'));
                    } else if (kind === 'daily') {
                        const pattern = form.querySelector('input[name="dailytask"]:checked')?.value;
                        const interval = Math.max(2, Number(form.querySelector('#dayinmonth')?.value) || 2);
                        const frequency = pattern === '2' ? @json(__('Working days'))
                            : pattern === '3' ? `${@json(__('Every'))} ${interval} ${@json(__('days'))}`
                            : @json(__('Every day'));
                        sentence = `${typeLabel} · ${frequency} ${@json(__('at'))} ${time} · ${@json(__('Starts'))} ${startDate}`;
                    } else if (kind === 'weekly') {
                        const interval = Math.max(1, Number(form.querySelector('#week')?.value) || 1);
                        const days = selectedScheduleChoices(form, '.schedule-weekday-choice');
                        const weeklyUnit = form.querySelector('.schedule-weekly-unit');
                        if (weeklyUnit) weeklyUnit.textContent = interval === 1 ? @json(__('week')) : @json(__('weeks'));
                        sentence = days.length
                            ? `${typeLabel} · ${interval === 1 ? @json(__('Every week')) : `${@json(__('Every'))} ${interval} ${@json(__('weeks'))}`} · ${compactWeekdays(days)} ${@json(__('at'))} ${time}`
                            : @json(__('Select at least one weekday.'));
                    } else if (kind === 'monthly') {
                        const months = selectedScheduleChoices(form, '.schedule-month-choice');
                        const ordinal = form.querySelector('input[name="rdayinmonth"]:checked')?.value === '2';
                        const ordinalName = form.querySelector('#week_of_month')?.selectedOptions?.[0]?.textContent?.trim() || '';
                        const weekdayName = form.querySelector('select[name="dayofweek"]')?.selectedOptions?.[0]?.textContent?.trim() || '';
                        const day = Math.max(1, Number(form.querySelector('#dayofmonth')?.value) || 1);
                        const pattern = ordinal ? `${ordinalName} ${weekdayName}` : `${@json(__('Day'))} ${day}`;
                        sentence = months.length
                            ? `${typeLabel} · ${pattern} · ${compactMonths(months)} ${@json(__('at'))} ${time} · ${@json(__('Starts'))} ${startDate}`
                            : @json(__('Select at least one active month.'));
                    } else if (kind === 'interval') {
                        const months = { '5': 3, '6': 6, '7': 12 }[type.value] || 3;
                        sentence = `${typeLabel} · ${@json(__('Every'))} ${months} ${@json(__('months'))} ${@json(__('at'))} ${time} · ${@json(__('Starts'))} ${startDate}`;
                    } else {
                        sentence = `${typeLabel} · ${startDate} ${@json(__('at'))} ${time}`;
                    }

                    const activation = form.querySelector('[name="activation_choice"]');
                    const activationUnknown = activation && !activation.value;
                    const enabled = activation ? activation.value === 'enabled' : !!form.querySelector('#schedule-enable-task-toggle')?.checked;
                    preview.textContent = activationUnknown
                        ? `${@json(__('Enabled state not reported'))} · ${sentence}`
                        : (enabled ? sentence : `${@json(__('Disabled'))} · ${sentence}`);

                    const taskSelect = form.querySelector('#tasktype');
                    const taskLabel = taskSelect?.value ? selectedText(taskSelect) : form.dataset.taskLabel;
                    const taskKey = taskSelect?.value || form.querySelector('input[name="tasktype"]')?.value;
                    const put = (id, value) => {
                        const node = form.querySelector(`#${id}`);
                        if (node) node.textContent = value;
                    };
                    put('task-creation-summary-title', taskLabel || @json(__('Select a task')));
                    put('task-creation-summary-cadence', type?.value ? typeLabel : @json(__('Not selected')));
                    const startLabel = form.querySelector('#task-creation-summary-start-row div > span');
                    if (startLabel) startLabel.textContent = kind === 'startup' ? @json(__('Trigger'))
                        : kind === 'weekly' ? @json(__('Run time')) : @json(__('Starts'));
                    put('task-creation-summary-start', kind === 'startup'
                        ? @json(__('Each PC client start-up'))
                        : kind === 'weekly' ? `${@json(__('At'))} ${time}` : `${startDate} ${@json(__('at'))} ${time}`);
                    const patternSelect = form.querySelector('select[name="testpattern"]');
                    const pattern = patternSelect?.value ? selectedText(patternSelect) : form.querySelector('input[name="testpattern"]')?.value || 'SMPTE';
                    const patternRow = form.querySelector('#task-creation-summary-pattern-row');
                    if (patternRow) patternRow.hidden = taskKey !== 'dtp';
                    put('task-creation-summary-pattern', pattern);
                    let repeat = @json(__('Does not repeat'));
                    if (type?.value === '0') repeat = @json(__('Each PC client start-up'));
                    else if (kind === 'daily') {
                        const pattern = form.querySelector('input[name="dailytask"]:checked')?.value;
                        repeat = pattern === '2' ? @json(__('Weekdays only'))
                            : pattern === '3' ? `${@json(__('Every'))} ${Math.max(2, Number(form.querySelector('#dayinmonth')?.value) || 2)} ${@json(__('days'))}`
                            : @json(__('Every day'));
                    } else if (kind === 'weekly') {
                        const days = selectedScheduleChoices(form, '.schedule-weekday-choice');
                        const weeks = Math.max(1, Number(form.querySelector('#week')?.value) || 1);
                        repeat = `${weeks === 1 ? @json(__('Every week')) : `${@json(__('Every'))} ${weeks} ${@json(__('weeks'))}`} · ${days.length ? compactWeekdays(days) : @json(__('Choose weekdays'))}`;
                    } else if (kind === 'monthly') {
                        const months = selectedScheduleChoices(form, '.schedule-month-choice');
                        const ordinal = form.querySelector('input[name="rdayinmonth"]:checked')?.value === '2';
                        const pattern = ordinal
                            ? `${selectedText(form.querySelector('#week_of_month'))} ${selectedText(form.querySelector('select[name="dayofweek"]'))}`
                            : `${@json(__('Day'))} ${form.querySelector('#dayofmonth')?.value || '1'}`;
                        repeat = `${pattern} · ${months.length ? compactMonths(months) : @json(__('Choose active months'))}`;
                    } else if (kind === 'interval') {
                        repeat = `${@json(__('Every'))} ${{ '5': 3, '6': 6, '7': 12 }[type?.value] || 3} ${@json(__('months'))}`;
                    }
                    put('task-creation-summary-repeat', repeat);
                    const repeatRow = form.querySelector('#task-creation-summary-repeat-row');
                    if (repeatRow) repeatRow.hidden = kind === 'startup';
                    put('task-creation-summary-status', activationUnknown ? @json(__('Enabled state not reported')) : (enabled ? @json(__('Enabled')) : @json(__('Disabled'))));
                    form.querySelector('#task-creation-status-dot')?.classList.toggle('is-disabled', !enabled);
                    if (taskKey === 'dtp') preview.textContent += ` · ${@json(__('Test pattern'))}: ${pattern}`;
                };

                form.addEventListener('input', update);
                form.addEventListener('change', update);
                update();
            }

            function toggleTaskPattern(taskValue) {
                const target = panel.querySelector('#testpaternId');
                if (!target) {
                    return;
                }
                target.style.display = taskValue === 'dtp' ? '' : 'none';
            }

            function bindTaskCreationChoices(form) {
                ['tasktype', 'scheduletype', 'testpattern'].forEach((id) => {
                    const select = form.querySelector(`#${id}`);
                    if (!select) return;
                    const buttons = Array.from(form.querySelectorAll(`[data-choice-for="${id}"]`));
                    if (!buttons.length) {
                        select.removeAttribute('aria-hidden');
                        select.removeAttribute('tabindex');
                        return;
                    }
                    buttons.filter(button => button.disabled).forEach(button => {
                        const option = Array.from(select.options).find(option => option.value === button.dataset.choiceValue);
                        if (option) option.disabled = true;
                    });
                    const sync = () => buttons.forEach((button) => {
                        button.setAttribute('aria-pressed', String(button.dataset.choiceValue === select.value));
                    });
                    buttons.forEach((button) => button.addEventListener('click', () => {
                        select.value = button.dataset.choiceValue;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }));
                    select.addEventListener('change', sync);
                    select.addEventListener('invalid', (event) => {
                        event.preventDefault();
                        buttons[0]?.focus();
                        flash('failed', id === 'tasktype' ? @json(__('Choose a task type.')) : @json(__('Choose a schedule type.')));
                    });
                    // The buttons provide the keyboard interaction; the select retains the submitted value.
                    select.tabIndex = -1;
                    select.setAttribute('aria-hidden', 'true');
                    sync();
                });
            }

            function bindPatternPreview(form) {
                const select = form.querySelector('#testpattern');
                const open = form.querySelector('[data-pattern-preview-open]');
                const preview = document.getElementById('manual-pattern-preview');
                if (!select || !open || !preview) return;
                const selected = () => Array.from(form.querySelectorAll('[data-choice-for="testpattern"]')).find(card => card.dataset.choiceValue === select.value);
                const update = () => {
                    const card = selected();
                    open.disabled = !card?.dataset.previewSrc;
                    open.title = card?.dataset.previewSrc ? selectedText(select) : @json(__('No preview asset is available for this pattern.'));
                };
                open.addEventListener('click', () => {
                    const card = selected();
                    if (!card?.dataset.previewSrc) return;
                    const image = preview.querySelector('[data-pattern-preview-image]');
                    image.src = card.dataset.previewSrc;
                    image.alt = selectedText(select);
                    preview.querySelector('#manual-pattern-preview-title').textContent = selectedText(select);
                    preview.querySelector('[data-pattern-preview-source]').textContent = card.dataset.previewVersion || '';
                    preview.showModal();
                    preview.querySelector('[data-pattern-preview-close]').focus();
                });
                preview.querySelector('[data-pattern-preview-close]').onclick = () => { preview.close(); open.focus(); };
                select.addEventListener('change', update);
                update();
            }

            async function bindForm(options = {}) {
                const form = box.querySelector('#schedule_task_form');
                if (!form) {
                    return;
                }

                panel.dataset.manualGroup = form.dataset.manualGroup || (form.dataset.calibration === '1' ? 'calibration' : 'scheduler');
                if (titleEl) titleEl.textContent = options.title || (form.dataset.editing === '1'
                    ? @json(__('Edit Scheduled Task')) : form.dataset.calibration === '1'
                    ? @json(__('Add Calibration task')) : defaultTitle);
                const eyebrow = panel.querySelector('.task-creation-header-copy > .task-creation-eyebrow');
                if (eyebrow) eyebrow.textContent = form.dataset.editing === '1' ? @json(__('Task settings')) : panel.dataset.manualGroup === 'calibration' ? @json(__('Calibration task creation')) : @json(__('Task creation'));

                const scheduleSelect = form.querySelector('#scheduletype');
                const taskSelect = form.querySelector('#tasktype');
                const enableToggle = form.querySelector('#schedule-enable-task-toggle');
                const disableInput = form.querySelector('#schedule-disable-task');
                if (enableToggle && disableInput) {
                    const syncEnableState = () => {
                        disableInput.value = enableToggle.checked ? '0' : '1';
                    };
                    syncEnableState();
                    enableToggle.addEventListener('change', syncEnableState);
                }
                if (scheduleSelect) {
                    toggleTaskSections(scheduleSelect.value);
                }
                if (taskSelect) {
                    toggleTaskPattern(taskSelect.value);
                }
                bindWeekdaySummary(form);
                bindMonthSummary(form);
                bindTaskCreationChoices(form);
                bindSchedulePreview(form);
                bindPatternPreview(form);
                enhanceMobileSelects(form);
                // Keep the floating picker attached to its field while the form scrolls independently.
                ['.schedule-task-main', '.task-creation-layout', '.task-creation-body'].forEach((selector) => {
                    const scroller = form.querySelector(selector);
                    scroller?.addEventListener('scroll', () => {
                        if (!mobilePickerOverlay?.classList.contains('is-desktop') || !mobilePickerOverlay.classList.contains('is-open') || !activeSelectTrigger) return;
                        const field = activeSelectTrigger.getBoundingClientRect();
                        const bounds = scroller.getBoundingClientRect();
                        if (field.bottom <= bounds.top || field.top >= bounds.bottom) closeMobileSelectPicker();
                        else positionTaskSelectPicker();
                    }, { passive: true });
                });
                if (isMobileSurface()) {
                    bindMouseDragScroller(form.querySelector('.schedule-daily-options'));
                    syncMobileRadioCards(form);
                }

                const submitButton = form.querySelector('.schedule-task-submit');
                const disableVersion = form.elements.namedItem('disable_version');
                const activation = form.elements.namedItem('activation_choice');
                const scheduleValues = () => {
                    const fields = new FormData(form);
                    fields.delete('disabletask');
                    fields.delete('activation_choice');
                    return new URLSearchParams(fields).toString();
                };
                const originalSchedule = disableVersion && scheduleValues();
                const disablingOnly = () => disableVersion
                    && (activation ? activation.value === 'disabled' : !enableToggle.checked)
                    && originalSchedule === scheduleValues();
                if (disableVersion) {
                    const hint = form.querySelector('.schedule-enable-copy small');
                    const initialHint = hint.textContent;
                    const updateAction = () => {
                        const disable = disablingOnly();
                        // An unchanged historical start must not block a disable-only action.
                        submitButton.formNoValidate = disable;
                        submitButton.textContent = disable ? @js(__('Disable Task')) : @js(__('Save Changes'));
                        hint.textContent = disable ? @js(__('The schedule and past results will be kept.')) : initialHint;
                    };
                    form.addEventListener('change', updateAction);
                    form.addEventListener('input', updateAction);
                }

                let submitting = false;
                form.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    if (submitting) return;

                    const disable = disablingOnly();
                    const kind = currentScheduleTypeMeta(scheduleSelect?.value, form);
                    if (!disable && kind === 'weekly' && form.querySelector('.schedule-weekly-options') && !form.querySelector('input[name="weekdays[]"]:checked')) {
                        flash('failed', @js(__('Select at least one weekday.')));
                        return;
                    }
                    if (!disable && kind === 'monthly' && form.querySelector('.schedule-monthly-options') && !form.querySelector('input[name="monthly[]"]:checked')) {
                        flash('failed', @js(__('Select at least one active month.')));
                        return;
                    }

                    const data = new FormData(form);
                    if (disable) {
                        for (const key of Array.from(data.keys())) {
                            if (!['_token', 'id', 'disable_version'].includes(key)) data.delete(key);
                        }
                        data.set('task_action', 'disable');
                    }
                    const originalLabel = submitButton?.textContent || '';
                    submitting = true;
                    if (submitButton) {
                        submitButton.disabled = true;
                        submitButton.textContent = @js(__('Saving...'));
                    }

                    try {
                        const response = await fetch(@json(url('update-task')), {
                            method: 'POST',
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            body: data
                        });
                        const payload = await response.json();
                        if (!response.ok || !payload.success) {
                            flash('failed', payload.message || payload.msg || @js(__('Failed to save task.')));
                            return;
                        }

                        closePanel();
                        window.dispatchEvent(new CustomEvent('task-saved'));
                        flash('success', @js(__('Task saved successfully.')));
                    } catch (error) {
                        flash('failed', @js(__('Unable to save the task. Please try again.')));
                    } finally {
                        submitting = false;
                        if (submitButton) {
                            submitButton.disabled = false;
                            submitButton.textContent = originalLabel;
                        }
                    }
                });
            }

            async function loadTaskForm(url, formData, options = {}) {
                if (titleEl) titleEl.textContent = options.title || defaultTitle;
                panel.dataset.manualGroup = formData.get('manual_task_group') === 'calibration' ? 'calibration' : 'scheduler';
                openPanel();
                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData
                    });
                    const payload = await response.json();
                    if (!payload.success && payload.policyUrl) {
                        box.innerHTML = `<div class="rounded-2xl border border-sky-200 bg-sky-50 px-5 py-4 text-sm text-slate-700"><p>${Perfectlum.escapeHtml(payload.message || 'This task is managed by policy.')}</p><a class="sync-text-link mt-3 inline-block" href="${Perfectlum.escapeHtml(payload.policyUrl)}">View policy →</a></div>`;
                        return;
                    }
                    if (!payload.success) {
                        throw new Error(payload.message || @js(__('Failed to load task form.')));
                    }
                    box.innerHTML = payload.content;
                    await bindForm(options);
                } catch (error) {
                    box.innerHTML = `<div data-feedback-error role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-600">${@json(__('Failed to load task form.'))}</div>`;
                    flash('failed', error.message || @js(__('Failed to load task form.')));
                }
            }

            function appendPayload(formData, key, value) {
                if (Array.isArray(value)) {
                    value.forEach((item) => {
                        if (item !== undefined && item !== null && item !== '') {
                            formData.append(`${key}[]`, String(item));
                        }
                    });
                    return;
                }

                if (value !== undefined && value !== null && value !== '') {
                    formData.append(key, String(value));
                }
            }

            window.closeTaskEditor = closePanel;

            mobilePickerOverlay?.addEventListener('click', (event) => {
                if (event.target === mobilePickerOverlay) {
                    closeMobileSelectPicker(true);
                    return;
                }
                const option = event.target.closest('[data-mobile-picker-value]');
                if (!option || !activeMobileSelect) return;
                activeMobileSelect.value = option.dataset.mobilePickerValue || '';
                activeMobileSelect.dispatchEvent(new Event('change', { bubbles: true }));
                updateMobileSelectButton(activeMobileSelect);
                closeMobileSelectPicker(true);
            });
            mobilePickerClose?.addEventListener('click', () => closeMobileSelectPicker(true));
            mobilePickerOptions?.addEventListener('keydown', (event) => {
                if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
                const options = Array.from(mobilePickerOptions.querySelectorAll('.task-mobile-picker-option:not(:disabled)'));
                const currentIndex = options.indexOf(document.activeElement);
                const nextIndex = event.key === 'ArrowDown'
                    ? Math.min(options.length - 1, currentIndex + 1)
                    : Math.max(0, currentIndex - 1);
                if (!options[nextIndex]) return;
                event.preventDefault();
                options[nextIndex].focus();
            });
            panel.querySelector(':scope > .flex.min-h-0')?.addEventListener('scroll', () => {
                if (mobilePickerOverlay?.classList.contains('is-desktop') && mobilePickerOverlay.classList.contains('is-open')) {
                    positionTaskSelectPicker();
                }
            }, { passive: true });
            window.addEventListener('resize', () => {
                if (mobilePickerOverlay?.classList.contains('is-desktop') && mobilePickerOverlay.classList.contains('is-open')) {
                    positionTaskSelectPicker();
                }
            });

            window.schedule_type = function (el) {
                const value = typeof el === 'string'
                    ? (panel.querySelector(el)?.value || '0')
                    : (el?.value || '0');
                toggleTaskSections(value);
            };

            window.task_type = function (el) {
                const value = typeof el === 'string'
                    ? (panel.querySelector(el)?.value || '')
                    : (el?.value || '');
                toggleTaskPattern(value);
            };

            window.edit_task = function (_th, id, payload = {}, options = {}) {
                const formData = new FormData();
                formData.append('_token', csrfToken);
                formData.append('id', id);
                Object.entries(payload || {}).forEach(([key, value]) => {
                    appendPayload(formData, key, value);
                });
                loadTaskForm(@json(url('edit-task')), formData, options);
            };

            window.create_task = function (form) {
                const formData = new FormData(form);
                loadTaskForm(@json(url('create-task')), formData);
            };

            window.openTaskEditorWithPayload = function (payload = {}, options = {}) {
                const formData = new FormData();
                formData.append('_token', csrfToken);
                formData.append('id', payload.id ?? '0');

                Object.entries(payload).forEach(([key, value]) => {
                    if (key === 'id') {
                        return;
                    }

                    appendPayload(formData, key, value);
                });

                loadTaskForm(@json(url('create-task')), formData, options);
            };

            overlay.addEventListener('click', closePanel);
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Tab' && isPanelOpen && !mobilePickerOverlay?.classList.contains('is-open')) {
                    const focusable = Array.from(panel.querySelectorAll('button, input, select, textarea, summary, [tabindex="0"]'))
                        .filter((node) => !node.disabled && node.tabIndex >= 0 && node.getBoundingClientRect().width > 1 && node.getBoundingClientRect().height > 1);
                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];
                    if (event.shiftKey && (document.activeElement === first || !panel.contains(document.activeElement))) {
                        event.preventDefault(); last?.focus();
                    } else if (!event.shiftKey && (document.activeElement === last || !panel.contains(document.activeElement))) {
                        event.preventDefault(); first?.focus();
                    }
                }
                if (event.key !== 'Escape' || !isPanelOpen) return;
                event.preventDefault();
                event.stopPropagation();
                if (mobilePickerOverlay?.classList.contains('is-open')) closeMobileSelectPicker(true);
                else closePanel();
            });
        })();
    </script>
@endonce
