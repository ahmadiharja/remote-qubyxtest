(() => {
    'use strict';

    const authPath = /^\/(?:login(?:\/email)?|signup|forgot-password|register\/(?:perfectlum|perfectchroma)(?:\/(?:sent|email-code))?)\/?$/;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let routeSequence = 0;
    let resendTimer = null;
    let routeRequest = null;
    let panelAnimation = null;
    let renderedUrl = new URL(window.location.href);
    const drafts = new Map();
    const draftFields = ['fullname', 'username', 'email', 'facility_name', 'workgroup_name', 'timezone'];

    function formScope(url) {
        if (/^\/login(?:\/email)?\/?$/.test(url.pathname)) return 'login';
        if (/^\/forgot-password\/?$/.test(url.pathname)) return 'recovery';
        const product = url.pathname.match(/^\/register\/(perfectlum|perfectchroma)\/?$/);
        return product ? `register:${product[1]}` : null;
    }

    function rememberDraft(url) {
        const scope = formScope(url);
        const form = document.querySelector('.qa-form-panel form');
        if (!scope || !form) return;
        const values = {...drafts.get(scope)};
        for (const name of draftFields) {
            const field = form.elements.namedItem(name);
            if (field && !field.disabled) values[name] = field.value;
        }
        // Keep contact details only in this page's memory. Passwords, codes,
        // CSRF tokens and Terms consent are never copied between forms.
        drafts.set(scope, values);
    }

    function restoreDraft(url) {
        const values = drafts.get(formScope(url));
        const form = document.querySelector('.qa-form-panel form');
        if (!values || !form) return;
        for (const [name, value] of Object.entries(values)) {
            const field = form.elements.namedItem(name);
            if (!field || field.disabled) continue;
            if (field.type === 'email' && value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) continue;
            field.value = value;
        }
    }

    function mountPage() {
        if (resendTimer) clearInterval(resendTimer);
        const resend = document.querySelector('[data-otp-resend]');
        if (resend) {
            const update = () => {
                if (!document.body.contains(resend)) { clearInterval(resendTimer); return; }
                const remaining = Math.max(0, Number(resend.dataset.otpResend) - Math.floor(Date.now() / 1000));
                resend.disabled = remaining > 0;
                resend.textContent = remaining > 0 ? `Resend code in ${remaining}s` : 'Resend code';
                if (!remaining) clearInterval(resendTimer);
            };
            update();
            resendTimer = setInterval(update, 1000);
        }
        const timezone = document.querySelector('[data-timezone-auto="true"]');
        if (timezone) {
            const detected = Intl.DateTimeFormat().resolvedOptions().timeZone;
            if ([...timezone.options].some(option => option.value === detected)) timezone.value = detected;
        }

        const registration = document.querySelector('[data-qa-register]');
        if (registration) {
            const password = registration.elements.password;
            const confirmation = registration.elements.password_confirmation;
            const validate = () => confirmation.setCustomValidity(
                confirmation.value && password.value !== confirmation.value ? 'Passwords do not match.' : ''
            );
            if (password && confirmation) {
                password.addEventListener('input', validate);
                confirmation.addEventListener('input', validate);
            }
        }

        const recovery = document.querySelector('[data-recovery-form][data-mode="request"]');
        if (recovery && !recovery.dataset.recoveryReady) {
            recovery.dataset.recoveryReady = 'true';
            recovery.addEventListener('submit', sendRecoveryLink);
        }
    }

    async function sendRecoveryLink(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const button = form.querySelector('[type="submit"]');
        if (button.disabled || !form.reportValidity()) return;
        const error = form.querySelector('[data-recovery-error]');
        const status = form.querySelector('[data-recovery-status]');
        const label = button.textContent;
        button.disabled = true;
        button.textContent = 'Sending…';
        form.setAttribute('aria-busy', 'true');
        error.hidden = true;
        status.hidden = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST', credentials: 'same-origin',
                headers: {Accept: 'application/json'}, body: new FormData(form)
            });
            const data = await response.json();
            if (!response.ok || data.success !== 'passwords.sent') {
                const fieldError = Object.values(data.errors || {}).flat()[0];
                throw new Error(fieldError || data.message || data.msg || 'The request could not be completed. Please try again.');
            }
            status.textContent = 'If this account can receive email, a reset link has been requested. Check your inbox.';
            status.hidden = false;
        } catch (failure) {
            error.textContent = failure instanceof SyntaxError
                ? 'The server could not complete this request. Please try again.'
                : failure.message;
            error.hidden = false;
        } finally {
            button.disabled = false;
            button.textContent = label;
            form.removeAttribute('aria-busy');
        }
    }

    function authUrl(value) {
        const url = new URL(value, window.location.href);
        return url.origin === window.location.origin && authPath.test(url.pathname) ? url : null;
    }

    async function navigateAuth(destination, push) {
        const target = authUrl(destination);
        if (!target) {
            window.location.assign(destination);
            return;
        }
        if (push && target.href === renderedUrl.href) {
            if (routeRequest) {
                ++routeSequence;
                routeRequest.abort();
                routeRequest = null;
                document.querySelector('.qa-form-panel').removeAttribute('aria-busy');
            }
            return;
        }

        const sequence = ++routeSequence;
        const previous = renderedUrl;
        const panel = document.querySelector('.qa-form-panel');
        rememberDraft(previous);
        routeRequest?.abort();
        routeRequest = new AbortController();
        panel.setAttribute('aria-busy', 'true');
        let response;
        let next;
        let finalUrl;
        try {
            response = await fetch(target.href, {
                credentials: 'same-origin', cache: 'no-store',
                headers: {Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest'},
                signal: routeRequest.signal
            });
            if (!response.ok) throw new Error('Page unavailable');
            finalUrl = authUrl(response.url);
            if (!finalUrl) {
                if (sequence === routeSequence) window.location.assign(response.url);
                return;
            }
            next = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (!next.body.classList.contains('remoteqa-auth') || !next.querySelector('.qa-form-panel')) {
                throw new Error('Unexpected page');
            }
        } catch (_) {
            if (sequence === routeSequence) {
                panel.removeAttribute('aria-busy');
                window.location.assign(target.href);
            }
            return;
        }
        if (sequence !== routeSequence) return;

        panelAnimation?.cancel();
        document.body.className = next.body.className;
        // The brand panel, images, footer and shell remain the same DOM nodes.
        // Only the form changes, so method switches never replay the left side.
        panel.replaceChildren(...next.querySelector('.qa-form-panel').childNodes);
        document.title = next.title;
        if (push) history.pushState(null, '', finalUrl.href);
        renderedUrl = finalUrl;
        routeRequest = null;
        mountPage();
        restoreDraft(finalUrl);
        panel.removeAttribute('aria-busy');

        const sameForm = formScope(previous) && formScope(previous) === formScope(finalUrl);
        if (!sameForm) {
            document.querySelector('.qa-content').scrollTop = 0;
            if (!reducedMotion.matches && panel.animate) {
                panelAnimation = panel.animate(
                    [{opacity: .6, transform: 'translateY(4px)'}, {opacity: 1, transform: 'translateY(0)'}],
                    {duration: 160, easing: 'ease-out'}
                );
            }
        }
        const focus = sameForm ? panel.querySelector('.qa-auth-methods [aria-current="page"]') : panel.querySelector('h1');
        if (focus) {
            if (focus.tagName === 'H1') focus.tabIndex = -1;
            focus.focus({preventScroll: true});
        }
    }

    document.addEventListener('click', event => {
        const reveal = event.target.closest('[data-reveal]');
        if (reveal) {
            const input = document.getElementById(reveal.dataset.reveal);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            reveal.textContent = show ? 'Hide' : 'Show';
            reveal.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            reveal.setAttribute('aria-pressed', String(show));
            return;
        }

        const link = event.target.closest('.qa-layout a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const target = authUrl(link.href);
        if (!target) return;
        event.preventDefault();
        navigateAuth(target.href, true);
    });

    window.addEventListener('popstate', () => {
        if (authUrl(window.location.href)) navigateAuth(window.location.href, false);
        else window.location.reload();
    });

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('[data-qa-login]')) return;
        event.preventDefault();
        const error = form.querySelector('[data-login-error]');
        const status = form.querySelector('[data-login-status]');
        const submit = form.querySelector('[data-login-submit]');
        if (submit.disabled) return;
        const submitMarkup = submit.innerHTML;
        error.hidden = true;
        status.hidden = true;
        submit.disabled = true;
        submit.textContent = 'Signing in…';
        form.setAttribute('aria-busy', 'true');
        const openWorkspace = destination => {
            const target = new URL(destination, window.location.origin);
            if (target.origin !== window.location.origin) throw new Error('Unable to open your workspace. Please try again.');
            window.location.assign(target.href);
        };
        try {
            const post = async () => {
                const response = await fetch(form.action, {
                    method: 'POST', body: new FormData(form), credentials: 'same-origin',
                    headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
                });
                if (response.status === 419) return {expired: true};
                const data = await response.json().catch(() => null);
                if (!response.ok || !data) throw new Error(data?.message || 'Unable to sign in. Please try again.');
                return data;
            };
            let data = await post();
            if (data.expired) {
                const passwordPage = new URL(form.action, window.location.href);
                passwordPage.searchParams.set('method', 'password');
                const fresh = await fetch(passwordPage.href, {credentials: 'same-origin', cache: 'no-store', headers: {Accept: 'text/html'}});
                if (!fresh.ok) throw new Error('Your session expired. Refresh the page and try again.');
                const html = new DOMParser().parseFromString(await fresh.text(), 'text/html');
                const token = html.querySelector('form[action$="/login"] input[name="_token"]');
                if (!token && new URL(fresh.url).pathname !== new URL(form.action).pathname) {
                    openWorkspace(fresh.url); return;
                }
                if (!token) throw new Error('Your session expired. Refresh the page and try again.');
                form.elements._token.value = token.value;
                data = await post();
            }
            if (data.expired) throw new Error('Your session expired. Refresh the page and try again.');
            if (!data.success) throw new Error(data.msg || data.message || 'Invalid email or password.');
            if (typeof data.next !== 'string' || !data.next) throw new Error('Unable to open your workspace. Please try again.');
            status.textContent = 'Signed in. Opening your workspace…';
            status.hidden = false;
            openWorkspace(data.next);
        } catch (failure) {
            error.textContent = failure.message || 'Unable to sign in. Please try again.';
            error.hidden = false;
        } finally {
            submit.disabled = false;
            submit.innerHTML = submitMarkup;
            form.removeAttribute('aria-busy');
        }
    });

    mountPage();
})();
