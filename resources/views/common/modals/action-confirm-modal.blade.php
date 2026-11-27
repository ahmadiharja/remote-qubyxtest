@once
    <link rel="stylesheet" href="{{ asset('assets/confirmation-dialogs.css') }}?v={{ @filemtime(public_path('assets/confirmation-dialogs.css')) ?: '20261106' }}">
    <link rel="stylesheet" href="{{ asset('assets/form-dropdowns.css') }}?v={{ @filemtime(public_path('assets/form-dropdowns.css')) ?: '20261106' }}">
    <link rel="stylesheet" href="{{ asset('assets/dialog-warnings.css') }}?v={{ @filemtime(public_path('assets/dialog-warnings.css')) ?: '20261106.1' }}">
    <link rel="stylesheet" href="{{ asset('assets/settings-panes.css') }}?v={{ @filemtime(public_path('assets/settings-panes.css')) ?: '20261106.1' }}">
    <div id="action-confirm-overlay" class="fixed inset-0 hidden bg-slate-950/45 backdrop-blur-sm" style="z-index: 30040;"></div>
    <dialog id="action-confirm-panel" aria-modal="true" aria-labelledby="action-confirm-title" aria-describedby="action-confirm-message" class="fixed inset-0 hidden items-center justify-center p-4 sm:p-6" style="z-index: 30050;">
        <div class="w-full max-w-md rounded-[1.75rem] border border-slate-200 bg-white p-6 shadow-[0_32px_80px_rgba(15,23,42,0.24)]">
            <div class="flex items-start gap-4">
                <div id="action-confirm-icon" class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sky-600">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 9v4"/>
                        <path d="M12 17h.01"/>
                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p id="action-confirm-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.22em] text-slate-400">{{ __('Confirmation') }}</p>
                    <h3 id="action-confirm-title" class="mt-2 text-xl font-semibold tracking-tight text-slate-900">{{ __('Confirm action') }}</h3>
                    <p id="action-confirm-message" class="mt-3 text-sm leading-6 text-slate-500">{{ __('Please confirm the action you are about to run.') }}</p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3 border-t border-slate-200 pt-5">
                <button id="action-confirm-cancel" type="button" class="rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-200">{{ __('Cancel') }}</button>
                <button id="action-confirm-approve" type="button" class="rounded-xl bg-sky-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-600">{{ __('Continue') }}</button>
            </div>
        </div>
    </dialog>

    <script>
        (function () {
            const overlay = document.getElementById('action-confirm-overlay');
            const panel = document.getElementById('action-confirm-panel');
            const title = document.getElementById('action-confirm-title');
            const message = document.getElementById('action-confirm-message');
            const eyebrow = document.getElementById('action-confirm-eyebrow');
            const approveButton = document.getElementById('action-confirm-approve');
            const cancelButton = document.getElementById('action-confirm-cancel');
            const icon = document.getElementById('action-confirm-icon');

            if (overlay && overlay.parentElement !== document.body) {
                document.body.appendChild(overlay);
            }

            if (panel && panel.parentElement !== document.body) {
                document.body.appendChild(panel);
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

            const tones = {
                amber: {
                    icon: 'bg-amber-50 text-amber-700',
                    button: 'bg-sky-500 hover:bg-sky-600 text-white',
                },
                sky: {
                    icon: 'bg-sky-50 text-sky-600',
                    button: 'bg-sky-500 hover:bg-sky-600 text-white',
                },
                rose: {
                    icon: 'bg-rose-50 text-rose-600',
                    button: 'bg-rose-500 hover:bg-rose-600 text-white',
                },
                emerald: {
                    icon: 'bg-emerald-50 text-emerald-600',
                    button: 'bg-emerald-500 hover:bg-emerald-600 text-white',
                },
            };

            let resolver = null;
            let returnFocus = null;

            function cleanup(result) {
                if (panel.open && typeof panel.close === 'function') panel.close();
                else panel.removeAttribute('open');
                panel.classList.add('hidden');
                panel.classList.remove('flex');
                overlay.classList.add('hidden');
                window.PerfectlumModalLock?.unlock();

                if (resolver) {
                    resolver(result);
                    resolver = null;
                }
                if (returnFocus?.isConnected) returnFocus.focus();
                returnFocus = null;
            }

            function applyTone(tone) {
                const toneConfig = tones[tone] || tones.sky;
                panel.dataset.confirmTone = Object.hasOwn(tones, tone) ? tone : 'sky';
                icon.className = `flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl ${toneConfig.icon}`;
                approveButton.className = `rounded-xl px-4 py-2.5 text-sm font-semibold transition ${toneConfig.button}`;
            }

            window.PerfectlumConfirm = {
                open(options = {}) {
                    if (resolver) cleanup(false);
                    returnFocus = document.activeElement;
                    title.textContent = options.title || @json(__('Confirm action'));
                    message.textContent = options.message || @json(__('Please confirm the action you are about to run.'));
                    eyebrow.textContent = options.eyebrow || @json(__('Confirmation'));
                    approveButton.textContent = options.confirmLabel || @json(__('Continue'));
                    cancelButton.textContent = options.cancelLabel || @json(__('Cancel'));
                    applyTone(options.tone || 'sky');
                    const isNotice = Boolean(options.notice);
                    panel.dataset.feedbackNotice = String(isNotice);
                    approveButton.hidden = isNotice;

                    panel.classList.remove('hidden');
                    panel.classList.add('flex');
                    // The confirmation must enter the top layer above a policy
                    // editor opened with showModal(); z-index alone cannot do so.
                    let nativeModal = false;
                    if (typeof panel.showModal === 'function') {
                        try { panel.showModal(); nativeModal = true; } catch (_) { /* Non-modal fallback below. */ }
                    }
                    overlay.classList.toggle('hidden', nativeModal);
                    if (!nativeModal) panel.setAttribute('open', '');
                    window.PerfectlumModalLock?.lock();

                    return new Promise((resolve) => {
                        resolver = resolve;
                        cancelButton.focus();
                    });
                },
                close(result = false) {
                    cleanup(result);
                },
            };

            // Read-only acknowledgements share the same top-layer/focus behavior.
            window.PerfectlumNotice = {
                open(options = {}) {
                    const tone = ({warning:'amber', error:'rose', info:'sky'})[options.tone] || 'amber';
                    return window.PerfectlumConfirm.open({
                        title: options.title || @json(__('Warning')),
                        message: options.message || '',
                        eyebrow: options.eyebrow || (options.tone === 'error' ? @json(__('Unable to complete action')) : @json(__('Warning'))),
                        tone,
                        cancelLabel: options.closeLabel || @json(__('Close')),
                        notice: true,
                    });
                },
            };

            approveButton.addEventListener('click', () => cleanup(true));
            cancelButton.addEventListener('click', () => cleanup(false));
            overlay.addEventListener('click', () => cleanup(false));
            panel.addEventListener('click', (event) => {
                if (event.target === panel) cleanup(false);
            });
            panel.addEventListener('cancel', (event) => {
                event.preventDefault();
                event.stopPropagation();
                cleanup(false);
            });
            panel.addEventListener('close', () => {
                if (resolver && !panel.open) cleanup(false);
            });
            window.addEventListener('keydown', (event) => {
                if (!resolver) return;
                if (event.key === 'Escape') {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    cleanup(false);
                }
                if (event.key === 'Tab') {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    const destination = !approveButton.hidden && document.activeElement === cancelButton ? approveButton : cancelButton;
                    destination.focus();
                }
            }, true);
        })();
    </script>
@endonce
