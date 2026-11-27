<div id="release-welcome-modal" class="release-welcome-root" role="dialog" aria-modal="true" aria-labelledby="release-welcome-title" aria-describedby="release-welcome-intro" aria-hidden="true" hidden>
    <div class="release-welcome-backdrop" data-release-welcome-close></div>
    <section class="release-welcome-dialog" tabindex="-1">
        <header class="release-welcome-header">
            <img src="{{ asset('assets/images/perfectlum-logo.png') }}" alt="PerfectLum" class="release-welcome-logo">
            <span class="release-welcome-release">{{ __('September 2026 release') }}</span>
            <button type="button" class="release-welcome-close" data-release-welcome-close aria-label="{{ __('Close welcome message') }}">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </header>

        <div class="release-welcome-content">
            <p class="release-welcome-eyebrow">{{ __('Product update') }}</p>
            <h2 id="release-welcome-title">{{ __($welcomeRelease['title']) }}</h2>
            <p id="release-welcome-intro" class="release-welcome-intro">{{ __($welcomeRelease['intro']) }}</p>
            <div class="release-welcome-content-head">
                <h3>{{ __('In this release') }}</h3>
            </div>
            <div class="release-welcome-changes">
                @foreach ($welcomeRelease['changes'] as $index => $change)
                    <div class="release-welcome-change">
                        <span class="release-welcome-change-index" aria-hidden="true">{{ sprintf('%02d', $index + 1) }}</span>
                        <div>
                            <h4>{{ __($change['title']) }}</h4>
                            <p>{{ __($change['description']) }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <footer class="release-welcome-footer">
            <label class="release-welcome-optout">
                <input id="release-welcome-optout" type="checkbox">
                <span>
                    <strong>{{ __('Do not show this update again') }}</strong>
                    <small>{{ __('Otherwise, this notice ends :date.', ['date' => $welcomeRelease['ends_at']->format('d M Y')]) }}</small>
                </span>
            </label>
            <button id="release-welcome-continue" type="button" class="release-welcome-primary">
                {{ __('Continue') }}
            </button>
        </footer>
        <p id="release-welcome-error" class="release-welcome-error" role="alert" hidden></p>
    </section>
</div>

<style>
    .release-welcome-root[hidden] { display: none; }
    .release-welcome-root { position: fixed; inset: 0; z-index: 2147483900; display: grid; place-items: center; padding: 24px; opacity: 0; visibility: hidden; transition: opacity .2s ease, visibility .2s ease; }
    .release-welcome-root.is-visible { opacity: 1; visibility: visible; }
    .release-welcome-backdrop { position: absolute; inset: 0; background: rgba(15, 23, 42, .46); -webkit-backdrop-filter: blur(5px); backdrop-filter: blur(5px); }
    .release-welcome-dialog { position: relative; width: min(800px, 100%); max-height: min(760px, calc(100dvh - 32px)); overflow-y: auto; border: 0; outline: 0; border-radius: 14px; background: #fff; box-shadow: 0 24px 70px rgba(15, 23, 42, .24); color: #17233a; transform: translateY(12px) scale(.985); transition: transform .2s ease; }
    .release-welcome-root.is-visible .release-welcome-dialog { transform: translateY(0) scale(1); }
    .release-welcome-header { display: flex; min-height: 72px; align-items: center; gap: 15px; border-bottom: 1px solid #e4eaf0; padding: 15px 34px; }
    .release-welcome-logo { display: block; width: 151px; height: auto; max-height: 38px; object-fit: contain; object-position: left center; }
    .release-welcome-release { margin-left: auto; padding-right: 36px; color: #718198; font-size: var(--type-caption); font-weight: var(--type-weight-medium); letter-spacing: .06em; text-transform: uppercase; white-space: nowrap; }
    .release-welcome-close { position: absolute; top: 18px; right: 22px; display: inline-flex; width: 32px; height: 32px; align-items: center; justify-content: center; border: 0; border-radius: 7px; background: transparent; color: #60738d; cursor: pointer; }
    .release-welcome-close:hover { background: #f1f5f9; color: #17233a; }
    .release-welcome-close:focus-visible, .release-welcome-primary:focus-visible, .release-welcome-optout input:focus-visible { outline: 2px solid #0284c7; outline-offset: 2px; }
    .release-welcome-content { padding: 29px 34px 25px; }
    .release-welcome-eyebrow { margin: 0 0 10px; color: #007db6; font-size: var(--type-caption); font-weight: var(--type-weight-medium); letter-spacing: .06em; text-transform: uppercase; }
    .release-welcome-content h2 { max-width: 520px; margin: 0; color: #17233a; font-size: clamp(24px, 3vw, 31px); font-weight: var(--type-weight-strong); letter-spacing: -.035em; line-height: 1.18; }
    .release-welcome-intro { max-width: 520px; margin: 12px 0 0; color: #52647b; font-size: var(--type-body); line-height: 1.6; }
    .release-welcome-content-head { margin-top: 28px; border-top: 1px solid #dbe4ed; padding-top: 17px; }
    .release-welcome-content-head h3 { margin: 0; color: #17233a; font-size: var(--type-small); font-weight: var(--type-weight-strong); }
    .release-welcome-changes { margin-top: 3px; }
    .release-welcome-change { display: grid; grid-template-columns: 38px minmax(0, 1fr); align-items: start; gap: 12px; padding: 14px 0; border-bottom: 1px solid #e5edf5; }
    .release-welcome-change:last-child { border-bottom: 0; padding-bottom: 0; }
    .release-welcome-change-index { padding-top: 1px; color: #0086bd; font-size: var(--type-caption); font-weight: var(--type-weight-medium); font-variant-numeric: tabular-nums; letter-spacing: .08em; }
    .release-welcome-change h4 { margin: 0; color: #17233a; font-size: var(--type-small); font-weight: var(--type-weight-strong); line-height: 1.35; }
    .release-welcome-change p { margin: 3px 0 0; color: #56677e; font-size: var(--type-small); line-height: 1.45; }
    .release-welcome-footer { display: flex; align-items: center; justify-content: space-between; gap: 20px; border-top: 1px solid #e5edf5; background: #f8fafc; padding: 17px 34px; }
    .release-welcome-optout { display: flex; min-width: 0; align-items: flex-start; gap: 10px; cursor: pointer; }
    .release-welcome-optout input { width: 16px; height: 16px; flex: 0 0 auto; margin: 3px 0 0; accent-color: #0284c7; }
    .release-welcome-optout strong { display: block; color: #263c57; font-size: var(--type-small); font-weight: var(--type-weight-strong); }
    .release-welcome-optout small { display: block; margin-top: 3px; color: #718198; font-size: var(--type-caption); line-height: 1.35; }
    .release-welcome-primary { display: inline-flex; min-height: 40px; min-width: 112px; flex: 0 0 auto; align-items: center; justify-content: center; border: 1px solid #0284c7; border-radius: 7px; background: #0284c7; padding: 9px 16px; color: #fff; cursor: pointer; font-size: var(--type-small); font-weight: var(--type-weight-strong); }
    .release-welcome-primary:hover { border-color: #0369a1; background: #0369a1; }
    .release-welcome-primary:disabled { opacity: .6; cursor: wait; }
    .release-welcome-error { margin: 0; border-top: 1px solid #fecaca; background: #fff1f2; padding: 10px 34px; color: #9f1239; font-size: var(--type-caption); }
    .release-welcome-error[hidden] { display: none; }
    @media (max-width: 600px) {
        .release-welcome-root { padding: 12px; }
        .release-welcome-dialog { max-height: calc(100dvh - 24px); border-radius: 13px; }
        .release-welcome-header { min-height: 66px; padding: 13px 22px; }
        .release-welcome-logo { width: 136px; }
        .release-welcome-release { display: none; }
        .release-welcome-close { top: 17px; right: 17px; }
        .release-welcome-content { padding: 22px; }
        .release-welcome-footer { align-items: stretch; flex-direction: column; gap: 15px; padding: 18px 22px; }
        .release-welcome-primary { width: 100%; }
        .release-welcome-error { padding: 10px 22px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .release-welcome-root, .release-welcome-dialog { transition: none; }
    }
</style>

<script>
    (() => {
        const root = document.getElementById('release-welcome-modal');
        const optOut = document.getElementById('release-welcome-optout');
        const continueButton = document.getElementById('release-welcome-continue');
        const errorMessage = document.getElementById('release-welcome-error');
        const releaseId = @json($welcomeRelease['id']);
        const expiresAt = Date.parse(@json($welcomeRelease['ends_at']->toIso8601String()));
        const dismissUrl = @json(route('release-welcome.dismiss'));
        let previousFocus = null;
        let submitting = false;

        function hide() {
            root.classList.remove('is-visible');
            root.setAttribute('aria-hidden', 'true');
            window.setTimeout(() => {
                root.hidden = true;
                previousFocus?.focus?.();
            }, 200);
        }

        async function dismiss() {
            if (submitting || root.hidden) return;
            const remember = optOut.checked;
            if (!remember) hide();
            submitting = true;
            continueButton.disabled = true;
            errorMessage.hidden = true;

            try {
                const response = await fetch(dismissUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({ release_id: releaseId, dont_show_again: remember }),
                });
                if (response.status === 409) {
                    hide();
                    return;
                }
                if (!response.ok) throw new Error('Could not save your preference. Please try again.');
                if (remember) hide();
            } catch (error) {
                if (remember) {
                    errorMessage.textContent = error.message || 'Could not save your preference. Please try again.';
                    errorMessage.hidden = false;
                }
            } finally {
                submitting = false;
                continueButton.disabled = false;
            }
        }

        root.querySelectorAll('[data-release-welcome-close]').forEach((button) => button.addEventListener('click', dismiss));
        continueButton.addEventListener('click', dismiss);
        root.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                dismiss();
            }
            if (event.key !== 'Tab') return;
            const controls = Array.from(root.querySelectorAll('button:not(:disabled), input:not(:disabled)'));
            if (!controls.length) return;
            if (event.shiftKey && document.activeElement === controls[0]) {
                event.preventDefault();
                controls.at(-1).focus();
            } else if (!event.shiftKey && document.activeElement === controls.at(-1)) {
                event.preventDefault();
                controls[0].focus();
            }
        });

        function show() {
            if (Date.now() >= expiresAt) return;
            if (root.parentElement !== document.body) document.body.appendChild(root);
            previousFocus = document.activeElement;
            root.hidden = false;
            root.setAttribute('aria-hidden', 'false');
            requestAnimationFrame(() => root.classList.add('is-visible'));
            root.querySelector('.release-welcome-close')?.focus();
            window.lucide?.createIcons?.();
            window.setInterval(() => {
                if (!root.hidden && Date.now() >= expiresAt) hide();
            }, 60000);
        }

        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', show, { once: true });
        else show();
    })();
</script>
