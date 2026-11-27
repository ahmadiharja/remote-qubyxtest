<style>
[data-recovery-form] .qa-password { margin-bottom: 20px; }
[data-recovery-form] .qa-hint { margin: -10px 0 20px; }
[data-recovery-form] .qa-primary { margin-top: 8px; }
</style>
<script>
(() => {
    const form = document.querySelector('[data-recovery-form]');
    if (!form) return;
    const reset = form.dataset.mode === 'reset';
    const button = form.querySelector('[type="submit"]');
    const error = form.querySelector('[data-recovery-error]');
    const status = form.querySelector('[data-recovery-status]');
    const label = button.textContent;
    const validate = () => {
        if (!reset) return;
        const password = form.elements.password;
        password.setCustomValidity(new TextEncoder().encode(password.value).length > 72 ? 'Password must not exceed 72 bytes.' : Array.from(password.value).length > 0 && Array.from(password.value).length < 12 ? 'Use at least 12 characters.' : '');
        const confirmation = form.elements.password_confirmation;
        confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value ? 'Passwords do not match.' : '');
    };
    form.addEventListener('click', event => {
        const reveal = event.target.closest('[data-reveal]');
        if (!reveal) return;
        event.stopPropagation();
        const input = form.querySelector('#' + reveal.dataset.reveal);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        reveal.textContent = show ? 'Hide' : 'Show';
        reveal.setAttribute('aria-label', (show ? 'Hide ' : 'Show ') + (input.name === 'password_confirmation' ? 'password confirmation' : 'password'));
        reveal.setAttribute('aria-pressed', String(show));
    });
    form.addEventListener('input', validate);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        validate();
        if (!form.reportValidity() || button.disabled) return;
        button.disabled = true;
        button.textContent = 'Please wait…';
        error.hidden = true;
        status.hidden = true;
        try {
            const response = await fetch(form.action, {method: 'POST', credentials: 'same-origin', headers: {'Accept': 'application/json'}, body: new FormData(form)});
            const data = await response.json();
            const ok = response.ok && (reset ? data.success === true : data.success === 'passwords.sent');
            if (!ok) {
                const fieldError = Object.values(data.errors || {}).flat()[0];
                throw new Error(fieldError || data.message || data.msg || 'The request could not be completed. Please try again.');
            }
            status.textContent = reset ? 'Password updated. You can now sign in.' : 'If this account can receive email, a reset link has been requested. Check your inbox.';
            status.hidden = false;
            if (reset) form.reset();
        } catch (err) {
            error.textContent = err instanceof SyntaxError ? 'The server could not complete this request. Please try again.' : err.message;
            error.hidden = false;
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    });
})();
</script>
