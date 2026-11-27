@php
    $syncFooterVersionFile = base_path('version.txt');
    $syncFooterVersion = is_file($syncFooterVersionFile) ? trim((string) file_get_contents($syncFooterVersionFile)) : '';
    $syncFooterFields = [
        'server' => [__('Server URL'), $syncFooterCredentials['serverAddress'] ?? '', __('Copy server URL')],
        'user' => [__('User'), $syncFooterCredentials['username'] ?? '', __('Copy sync user')],
        'password' => [__('Password'), $syncFooterCredentials['password'] ?? '', __('Copy sync password')],
    ];
@endphp
<style>
    .workspace-sync-footer {
        container-type: inline-size;
        flex: none;
        box-sizing: border-box;
        min-width: 0;
        color: #435c71;
        font-size: 11px;
        line-height: 1.35;
    }
    body.soft-slate .app-shell:has(> .workspace-sync-footer) {
        grid-template-rows: var(--chroma-header-height) minmax(0, 1fr) auto;
        padding-bottom: 0;
    }
    body.soft-slate .workspace-sync-footer-inner { background: #dfeaf3; border-color: #ecf3f9; }
    .workspace-sync-footer-inner {
        box-sizing: border-box;
        background: #f5f7fa;
        border-top: 1px solid #e1e7ed;
        padding: 4px clamp(12px, 2vw, 24px);
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(max-content, 1fr);
        align-items: center;
        gap: 5px 18px;
        min-height: 34px;
    }
    .workspace-sync-footer-connection { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .workspace-sync-footer-title {
        flex: none;
        padding-inline-end: 12px;
        border-inline-end: 1px solid #cedce8;
        color: #203b53;
        font-weight: 650;
        white-space: nowrap;
    }
    .workspace-sync-fields {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 2px 14px;
        margin: 0;
        min-width: 0;
    }
    .workspace-sync-field { display: flex; flex-wrap: wrap; align-items: center; gap: 1px 6px; min-width: 0; }
    .workspace-sync-field dt { white-space: nowrap; }
    .workspace-sync-field dd { display: flex; align-items: center; gap: 2px; min-width: 0; margin: 0; }
    .workspace-sync-field [data-sync-footer-value] {
        color: #203b53;
        font-weight: 550;
        overflow-wrap: anywhere;
        white-space: pre-wrap;
    }
    .workspace-sync-footer [hidden] { display: none !important; }
    .workspace-sync-footer button {
        box-sizing: border-box;
        display: inline-grid;
        flex: none;
        place-items: center;
        width: 24px;
        height: 24px;
        padding: 0;
        border: 0;
        border-radius: 5px;
        background: transparent;
        color: #426681;
        cursor: pointer;
    }
    .workspace-sync-footer button:disabled { opacity: .35; cursor: default; }
    .workspace-sync-footer button:not(:disabled):hover,
    .workspace-sync-footer button[data-copied] { background: #d7eaf6; color: #07597d; }
    .workspace-sync-footer :is(button, a):focus-visible { outline: 2px solid #127ba7; outline-offset: 1px; }
    .workspace-sync-footer svg { width: 13px; height: 13px; }
    .workspace-sync-branding { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 2px 7px; }
    .workspace-sync-branding img { display: block; object-fit: contain; width: 54px; height: 12px; }
    .workspace-sync-branding a { color: inherit; text-decoration: none; white-space: nowrap; }
    .workspace-sync-branding a:hover { color: #07597d; text-decoration: underline; }
    .workspace-sync-separator { color: #61798d; }
    .workspace-sync-status {
        position: absolute;
        width: 1px;
        height: 1px;
        margin: -1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }
    .workspace-sync-error { margin: 2px 0; color: #992b2b; }
    @container (max-width: 1048px) {
        .workspace-sync-footer-title { display: none; }
    }
    @container (max-width: 850px) {
        .workspace-sync-footer-inner { grid-template-columns: minmax(0, 1fr); }
        .workspace-sync-footer-connection,
        .workspace-sync-status,
        .workspace-sync-error { display: none; }
        .workspace-sync-branding { justify-content: center; }
    }
    @media (max-width: 1023px) {
        .workspace-sync-footer-inner { grid-template-columns: minmax(0, 1fr); }
        .workspace-sync-footer-connection,
        .workspace-sync-status,
        .workspace-sync-error { display: none; }
        .workspace-sync-branding { justify-content: center; }
    }
    @container (max-width: 310px) {
        .workspace-sync-footer-inner { padding-inline: 6px; }
        .workspace-sync-branding { column-gap: 4px; font-size: 10px; }
        .workspace-sync-branding img { width: 48px; }
    }
</style>
<footer class="workspace-sync-footer" aria-label="{{ __('Application information') }}">
    <div class="workspace-sync-footer-inner">
        <div class="workspace-sync-footer-connection">
            <span class="workspace-sync-footer-title">{{ __('Remote Management') }}</span>
            <dl class="workspace-sync-fields" aria-label="{{ __('Desktop sync connection details') }}">
                @foreach($syncFooterFields as $syncField => [$syncLabel, $syncValue, $syncCopyLabel])
                    <div class="workspace-sync-field">
                        <dt>{{ $syncLabel }}</dt>
                        <dd>
                            @if($syncField === 'password' && filled($syncValue))
                                <span id="workspace-sync-password" data-sync-footer-value hidden>{{ $syncValue }}</span>
                                <span data-sync-footer-mask aria-label="{{ __('Hidden password') }}">••••••••</span>
                                <button type="button" data-sync-footer-action="toggle"
                                        aria-label="{{ __('Show sync password') }}" title="{{ __('Show sync password') }}"
                                        aria-controls="workspace-sync-password" data-hide-label="{{ __('Hide sync password') }}"
                                        data-show-label="{{ __('Show sync password') }}">
                                    <svg data-icon-show aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg data-icon-hide hidden aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m3 3 18 18M10.6 5.1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-2.2 3M6.2 6.3A17 17 0 0 0 2 12s3.6 7 10 7a11 11 0 0 0 5.7-1.6m-7.8-7.5a3 3 0 0 0 4.2 4.2"/>
                                    </svg>
                                </button>
                            @else
                                <span data-sync-footer-value>{{ filled($syncValue) ? $syncValue : '—' }}</span>
                            @endif
                            <button type="button" data-sync-footer-action="copy" @disabled(blank($syncValue))
                                    aria-label="{{ $syncCopyLabel }}" title="{{ $syncCopyLabel }}"
                                    data-copy-success="{{ __('Copied: :field', ['field' => $syncLabel]) }}">
                                <svg data-icon-copy aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>
                                </svg>
                                <svg data-icon-copied hidden aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m5 12 4 4L19 6"/>
                                </svg>
                            </button>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
        <div class="workspace-sync-branding">
            <img src="{{ asset('assets/images/qubyx-black.png') }}" alt="QUBYX" width="54" height="12">
            <span>© {{ now()->year }}</span>
            @if($syncFooterVersion !== '')
                <span class="workspace-sync-separator" aria-hidden="true">•</span>
                <span>{{ __('Ver') }} {{ $syncFooterVersion }}</span>
            @endif
            <span class="workspace-sync-separator" aria-hidden="true">•</span>
            <a href="https://qubyx.com/company/terms/" target="_blank" rel="noopener noreferrer">{{ __('Terms & Conditions') }}</a>
        </div>
    </div>
    <span class="workspace-sync-status" role="status" data-sync-footer-status></span>
    <p class="workspace-sync-error" role="alert" data-sync-footer-error hidden>{{ __('Could not copy. You can select and copy the value manually.') }}</p>
</footer>
<script>
    (() => {
        if (window.workspaceSyncFooterReady) return;
        window.workspaceSyncFooterReady = true;
        const timers = new WeakMap();

        document.addEventListener('click', async (event) => {
            const button = event.target.closest?.('button[data-sync-footer-action]');
            if (!button || button.disabled) return;
            const footer = button.closest('.workspace-sync-footer');
            const row = button.closest('dd');
            const value = row.querySelector('[data-sync-footer-value]');
            if (button.dataset.syncFooterAction === 'toggle') {
                const showing = value.hidden;
                value.hidden = !showing;
                row.querySelector('[data-sync-footer-mask]').hidden = showing;
                button.querySelector('[data-icon-show]').toggleAttribute('hidden', showing);
                button.querySelector('[data-icon-hide]').toggleAttribute('hidden', !showing);
                const label = showing ? button.dataset.hideLabel : button.dataset.showLabel;
                button.setAttribute('aria-label', label);
                button.title = label;
                return;
            }

            const error = footer.querySelector('[data-sync-footer-error]');
            error.hidden = true;
            try {
                await navigator.clipboard.writeText(value.textContent);
                const status = footer.querySelector('[data-sync-footer-status]');
                status.textContent = button.dataset.copySuccess;
                button.setAttribute('data-copied', '');
                button.querySelector('[data-icon-copy]').setAttribute('hidden', '');
                button.querySelector('[data-icon-copied]').removeAttribute('hidden');
                clearTimeout(timers.get(button));
                timers.set(button, setTimeout(() => {
                    button.removeAttribute('data-copied');
                    button.querySelector('[data-icon-copy]').removeAttribute('hidden');
                    button.querySelector('[data-icon-copied]').setAttribute('hidden', '');
                    if (status.textContent === button.dataset.copySuccess) status.textContent = '';
                }, 1800));
            } catch {
                error.hidden = false;
            }
        });
    })();
</script>
