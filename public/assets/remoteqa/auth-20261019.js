(() => {
    'use strict';
    document.querySelectorAll('[data-reveal]').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.reveal);
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.textContent = reveal ? 'Hide' : 'Show';
            button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
            button.setAttribute('aria-pressed', String(reveal));
        });
    });
    const timezone = document.querySelector('[data-timezone-auto="true"]');
    if (timezone) {
        const detected = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if ([...timezone.options].some(option => option.value === detected)) timezone.value = detected;
    }
    const registration = document.querySelector('[data-qa-register]');
    if (registration) {
        const password = registration.elements.password;
        const confirmation = registration.elements.password_confirmation;
        const validate = () => confirmation.setCustomValidity(confirmation.value && password.value !== confirmation.value ? 'Passwords do not match.' : '');
        password.addEventListener('input', validate);
        confirmation.addEventListener('input', validate);
    }
    const form = document.querySelector('[data-qa-login]');
    if (!form) return;
    const error = form.querySelector('[data-login-error]');
    const status = form.querySelector('[data-login-status]');
    const submit = form.querySelector('[data-login-submit]');
    const submitMarkup = submit.innerHTML;
    const navigate = destination => {
        const target = new URL(destination, window.location.origin);
        if (target.origin !== window.location.origin) throw new Error('Unable to open your workspace. Please try again.');
        window.location.assign(target.href);
    };
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;
        error.hidden = true;
        status.hidden = true;
        submit.disabled = true;
        submit.textContent = 'Signing in…';
        form.setAttribute('aria-busy', 'true');
        try {
            const post = async () => {
                const response = await fetch(form.action, {
                    method: 'POST', body: new FormData(form), credentials: 'same-origin',
                    headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
                });
                if (response.status === 419) return {expired: true};
                const data = await response.json().catch(() => null);
                if (!response.ok || !data) throw new Error(data?.message || 'Unable to sign in. Please try again.');
                return data;
            };
            let data = await post();
            if (data.expired) {
                const fresh = await fetch(form.action, {credentials: 'same-origin', cache: 'no-store', headers: {'Accept': 'text/html'}});
                if (!fresh.ok) throw new Error('Your session expired. Refresh the page and try again.');
                const html = new DOMParser().parseFromString(await fresh.text(), 'text/html');
                const token = html.querySelector('form[action$="/login"] input[name="_token"]');
                if (!token && new URL(fresh.url).pathname !== new URL(form.action).pathname) {
                    navigate(fresh.url); return;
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
            navigate(data.next);
        } catch (failure) {
            error.textContent = failure.message || 'Unable to sign in. Please try again.';
            error.hidden = false;
        } finally {
            submit.disabled = false;
            submit.innerHTML = submitMarkup;
            form.removeAttribute('aria-busy');
        }
    });
})();
