@include('common.navigations.header')
<link rel="stylesheet" href="{{ asset('assets/alert-settings-panes.css') }}?v={{ @filemtime(public_path('assets/alert-settings-panes.css')) ?: '20261106' }}">

@php
    $canManageAlertSettings = in_array(($role ?? session('role')), ['super', 'admin'], true);
@endphp

@include('settings.display_luminance_script')

<main class="main-vertical-layout">
    <div class="container-fluid">
        <section class="py-3">
            @php
                $alertText = [
                    'searchAlertEmails' => __('Search alert emails...'),
                    'deleteThisAlert' => __('Delete this alert?'),
                    'failedToUpdateSmtpSettings' => __('Failed to update SMTP settings.'),
                ];
            @endphp
            <div x-data="alertSettingsPage()" x-init="init()" class="alert-settings-page settings-refinement space-y-4">
                <x-page-header
                    :title="__('Alert Settings')"
                    :description="__('Configure alert recipients, error thresholds, and SMTP delivery for this remote calibration platform.')"
                    icon="bell-ring"
                />

                <nav class="alert-settings-tabs" aria-label="{{ __('Alert settings sections') }}">
                    <button type="button" @click="activeTab='alerts'" :class="tabClass('alerts')" :aria-current="activeTab === 'alerts' ? 'page' : null" class="alert-settings-tab">
                        <i data-lucide="mail" class="h-4 w-4" aria-hidden="true"></i><span>{{ __('Alert emails') }}</span>
                    </button>
                    @if($role == 'super')
                        <button type="button" @click="activeTab='limits'" :class="tabClass('limits')" :aria-current="activeTab === 'limits' ? 'page' : null" class="alert-settings-tab">
                            <i data-lucide="triangle-alert" class="h-4 w-4" aria-hidden="true"></i><span>{{ __('Error limits') }}</span>
                        </button>
                    @endif
                    @if($role == 'super')
                        <button type="button" @click="activeTab='smtp'" :class="tabClass('smtp')" :aria-current="activeTab === 'smtp' ? 'page' : null" class="alert-settings-tab">
                            <i data-lucide="server-cog" class="h-4 w-4" aria-hidden="true"></i><span>{{ __('SMTP delivery') }}</span>
                        </button>
                    @endif
                    @if($canManageAlertSettings)
                    <button type="button" @click="activeTab='luminance'" :class="tabClass('luminance')" :aria-current="activeTab === 'luminance' ? 'page' : null" class="alert-settings-tab"><i data-lucide="monitor" class="h-4 w-4" aria-hidden="true"></i><span>{{ __('Luminance per display') }}</span></button>
                    @endif
                </nav>

                @if($canManageAlertSettings)
                <div x-show="activeTab === 'luminance'" x-cloak>@include('settings.display_luminance_alerts')</div>
                @endif
                <div x-show="activeTab === 'alerts'" x-cloak>
                    <section class="alert-settings-surface rounded-xl border border-slate-200 bg-white">
                        <div class="alert-settings-panel-heading">
                            <div class="min-w-0">
                                <h2 class="text-base font-semibold text-slate-900">{{ __('Recipient rules') }}</h2>
                                <p class="mt-0.5 text-xs text-slate-500" x-text="alertTotal === null ? @js(__('Loading recipients...')) : `${alertTotal} ${alertTotal === 1 ? @js(__('recipient')) : @js(__('recipients'))}`"></p>
                            </div>
                            <div class="flex items-center gap-3">
                                <details class="alert-settings-help relative">
                                    <summary class="cursor-pointer text-xs font-medium text-slate-500 hover:text-sky-700 focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-sky-500">{{ __('How it works') }}</summary>
                                    <div class="alert-settings-help-content">
                                        <p>{{ __('Add one recipient per rule. Daily Report sends summary emails; turn off Active to keep a rule without deleting it.') }}</p>
                                        <p class="mt-2">{{ $role === 'super' ? __('You can manage recipients across the platform.') : ($role === 'admin' ? __('You can manage recipients in your facility scope.') : __('Your access is read-only.')) }}</p>
                                    </div>
                                </details>
                                @if($canManageAlertSettings)
                                    <button type="button" data-tw-create-grid="#alerts-grid" onclick="window.alert_form && window.alert_form(this,'add',0)" class="inline-flex h-10 shrink-0 items-center justify-center rounded-lg bg-sky-500 px-4 text-sm font-semibold text-white transition hover:bg-sky-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-500">
                                        {{ __('Add Alert') }}
                                    </button>
                                @endif
                            </div>
                        </div>
                        <div class="alert-settings-results" data-tw-create-surface :class="{ 'is-empty': alertTotal === 0 }">
                            <x-data-table id="alerts-grid" class="alert-settings-table workstation-table-shell mb-0" />
                            <div x-show="alertTotal === 0" x-cloak class="alert-settings-empty">
                                <p class="text-sm font-semibold text-slate-900" x-text="alertSearch ? @js(__('No matching recipients')) : @js(__('No alert recipients yet'))"></p>
                                <p class="mt-1 text-sm text-slate-500" x-text="alertSearch ? @js(__('Try another email address or facility name.')) : @js(__('Add a recipient to start routing alert emails.'))"></p>
                            </div>
                        </div>
                    </section>
                </div>

                        @if($role == 'super')
                            <div x-show="activeTab === 'limits'" x-cloak class="rounded-[1.25rem] border border-slate-200 bg-white p-4 shadow-sm">
                                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-sky-500">Thresholds</p>
                                <h2 class="mt-1 text-[1.2rem] font-bold tracking-tight text-slate-900">Error limits</h2>
                                <p class="mt-1 text-sm leading-6 text-slate-500">Set the threshold values used to determine alert conditions.</p>

                                <form id="limit-form" @submit.prevent="submitLimits" class="mt-4 space-y-4">
                                    {{ csrf_field() }}
                                    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                        @forelse ($errorlimit as $error)
                                            <label class="block rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3.5">
                                                <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">{{ $error->name }}</span>
                                                <div class="relative">
                                                    {{ Form::text($error->id, $error->value, ['class' => 'h-11 w-full rounded-xl border border-slate-200 bg-white px-4 pr-16 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20']) }}
                                                    <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm text-slate-400">{{ $error->suffix }}</span>
                                                </div>
                                            </label>
                                        @empty
                                            <div class="settings-empty-state" role="status">
                                                <i data-lucide="sliders-horizontal" class="h-5 w-5" aria-hidden="true"></i>
                                                <div><h3>{{ __('No error limits configured') }}</h3>
                                                <p>{{ __('There are no threshold values available to edit. Contact your platform administrator if you expected limits here.') }}</p></div>
                                            </div>
                                        @endforelse
                                    </div>

                                    @if(count($errorlimit) > 0)
                                    <div class="settings-form-actions flex justify-end">
                                        <button type="submit" :disabled="savingLimits" class="inline-flex items-center justify-center rounded-xl bg-sky-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-400 disabled:cursor-not-allowed disabled:opacity-60">
                                            <span x-text="savingLimits ? @js(__('Saving...')) : @js(__('Save Error limits'))"></span>
                                        </button>
                                    </div>
                                    @endif
                                </form>
                            </div>
                        @endif

                        @if($role == 'super')
                            <div x-show="activeTab === 'smtp'" x-cloak class="rounded-[1.25rem] border border-slate-200 bg-white p-4 shadow-sm">
                                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-sky-500">{{ __('Mail delivery') }}</p>
                                <h2 class="mt-1 text-[1.2rem] font-bold tracking-tight text-slate-900">{{ __('SMTP transport') }}</h2>
                                <p class="mt-1 text-sm leading-6 text-slate-500">{{ __('Configure the outbound mail server used for alert notifications and test email.') }}</p>

                                <form id="smtp-form" @submit.prevent="submitSmtp" class="mt-4 space-y-4">
                                    {{ csrf_field() }}
                                    {{ Form::hidden('smtp_id', $smtp->id) }}
                                    {{ Form::hidden('ajax', 0) }}

<fieldset class="settings-field-group"><legend>{{ __('Server connection') }}</legend><div class="settings-field-grid settings-server-grid">
<label class="settings-field settings-field-host">
                                            <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Host') }}</span>
                                            {{ Form::text('smtpserver', $smtp->host, ['class' => 'h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20']) }}
                                        </label>
<label class="settings-field settings-field-port">
                                            <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Port') }}</span>
                                            {{ Form::text('smtpport', $smtp->port, ['class' => 'h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20']) }}
                                        </label>
</div></fieldset><fieldset class="settings-field-group"><legend>{{ __('Authentication') }}</legend><div class="settings-field-grid ">
<label class="settings-field">
                                            <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Username') }}</span>
                                            {{ Form::text('smtpuser', $smtp->username, ['class' => 'h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20', 'autocomplete' => 'off']) }}
                                        </label>
<label class="settings-field">
                                            <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Password') }}</span>
                                            <input type="password" id="smtppassword" name="smtppassword" value="" aria-describedby="alert-smtp-password-help" autocomplete="new-password" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20">
                                        <span id="alert-smtp-password-help" class="settings-field-help">{{ __('Leave blank to keep the current SMTP password.') }}</span></label>
</div></fieldset><fieldset class="settings-field-group"><legend>{{ __('Sender details') }}</legend><div class="settings-field-grid ">
<label class="settings-field">
                                            <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Sender email') }}</span>
                                            {{ Form::text('senderemail', $smtp->senderemail, ['class' => 'h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20']) }}
                                        </label>
<label class="settings-field">
                                            <span class="mb-2 block text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Sender name') }}</span>
                                            {{ Form::text('sendername', $smtp->sendername, ['class' => 'h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20']) }}
                                        </label>
</div></fieldset>                                    <label class="settings-tls-option flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                        <input class="mt-1 h-4 w-4 rounded border-slate-300 text-sky-500 focus:ring-sky-500/30" type="checkbox" value="1" name="usetls" @if ($smtp->encryption == 'tls') checked @endif>
                                        <span>
                                            <span class="block font-semibold text-slate-900">{{ __('Use TLS encryption') }}</span>
                                            <span class="mt-0.5 block text-xs leading-5 text-slate-500">{{ __('Enable TLS if the SMTP provider requires secure transport.') }}</span>
                                        </span>
                                    </label>

                                    <div class="settings-test-delivery rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4">
                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">{{ __('Test delivery') }}</p><p class="settings-field-help">{{ __('Save SMTP changes before sending a test email. The test uses the saved configuration.') }}</p>
                                        <div class="mt-3 grid gap-3 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
                                            <label class="block">
                                                <span class="mb-2 block text-sm font-medium text-slate-700">{{ __('Send test email to') }}</span>
                                                <input x-model="testEmail" type="email" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-900 outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20" placeholder="{{ __('name@example.com') }}">
                                            </label>
                                            <button type="button" @click="sendTestEmail" :disabled="sendingTest" class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60">
                                                <span x-text="sendingTest ? @js(__('Sending...')) : @js(__('Send test email'))"></span>
                                            </button>
                                        </div>
                                        <p class="mt-3 text-sm" :class="testResultType === 'error' ? 'text-rose-600' : 'text-emerald-600'" x-text="testResult"></p>
                                    </div>

                                    <div class="settings-form-actions flex justify-end">
                                        <button type="submit" :disabled="savingSmtp" class="inline-flex items-center justify-center rounded-xl bg-sky-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-400 disabled:cursor-not-allowed disabled:opacity-60">
                                            <span x-text="savingSmtp ? @js(__('Saving...')) : @js(__('Save SMTP settings'))"></span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
            </div>
        </section>
    </div>
</main>

                <div id="alert-settings-form-modal" role="dialog" aria-modal="true" aria-labelledby="alert-rule-title" class="sp-modal fixed inset-0 z-[2147483200] hidden items-center justify-center bg-slate-950/40 p-6">
                    <div id="alert-settings-form-modal-panel" class="sp-pane flex max-h-[88vh] w-full max-w-4xl flex-col overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-[0_28px_90px_-44px_rgba(15,23,42,0.55)]">
                        <div class="sp-header">
                            <div>
                                <p id="alert-rule-kicker" class="sp-kicker">{{ __('Alert Rule') }}</p>
                                <h3 id="alert-rule-title" class="sp-title">{{ __('Alert recipient') }}</h3>
                            </div>
                            <button id="alert-settings-form-modal-close" type="button" class="sp-close">
                                <span class="sr-only">{{ __('Close panel') }}</span>
                                <span class="sp-close-glyph" aria-hidden="true">
                                    <img data-alert-close-part data-add-src="{{ asset(\App\Services\Operations\ScopeAccess::fromRequest(request())->isSuper() ? 'images/settings-panes/f1a4ce05-f964-4b53-adc4-f3ac3c3e184a.svg' : 'images/settings-panes/9191c1f7-0916-4d9b-aebb-1f07f5456f2e.svg') }}" data-edit-src="{{ asset('images/settings-panes/4ac2a98b-8c9d-4a95-a817-25906a94616f.svg') }}" src="{{ asset('images/settings-panes/9191c1f7-0916-4d9b-aebb-1f07f5456f2e.svg') }}" alt="">
                                    <img data-alert-close-part data-add-src="{{ asset(\App\Services\Operations\ScopeAccess::fromRequest(request())->isSuper() ? 'images/settings-panes/7aeeff40-c377-41d7-99cc-3a466384e9e3.svg' : 'images/settings-panes/34b0b1f3-b18d-44fe-8042-c48bad9bd4f1.svg') }}" data-edit-src="{{ asset('images/settings-panes/cefeed71-41ba-49cd-a352-637737ee0e2f.svg') }}" src="{{ asset('images/settings-panes/34b0b1f3-b18d-44fe-8042-c48bad9bd4f1.svg') }}" alt="">
                                </span>
                            </button>
                        </div>
                        <div class="alert-pane-content">
                            <div id="alert-settings-form-loading" class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-10 text-center text-sm text-slate-500 hidden"><div data-pl-skeleton="form" role="status" aria-label="{{ __('Loading form...') }}">{{ __('Loading form...') }}</div></div>
                            <div id="alert-settings-form-error" class="hidden rounded-2xl border border-rose-200 bg-rose-50 px-4 py-4 text-sm text-rose-700"></div>
                            <div id="alert-form-box" class="hidden"></div>
                        </div>
                    </div>
                </div>




<div id="alert-delete-confirm-overlay" class="fixed inset-0 hidden bg-slate-950/45 backdrop-blur-[2px]" style="z-index: 2147483700;"></div>
<div id="alert-delete-confirm-modal" class="fixed inset-0 hidden items-center justify-center px-4 py-8" style="z-index: 2147483710;">
    <div class="w-full max-w-md rounded-[2rem] border border-slate-200 bg-white shadow-2xl">
        <div class="flex items-start gap-4 px-6 py-5">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 shadow-sm">
                <i data-lucide="trash-2" class="h-5 w-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-slate-400">{{ __('Delete Alert') }}</p>
                <h3 id="alert-delete-confirm-title" class="mt-1 text-xl font-bold tracking-tight text-slate-900">{{ __('Remove this alert recipient?') }}</h3>
                <p id="alert-delete-confirm-description" class="mt-2 text-sm leading-6 text-slate-500">{{ __('This action removes the alert routing rule and the recipient will no longer receive notifications or daily reports.') }}</p>
            </div>
        </div>
        <div class="flex items-center justify-end gap-3 border-t border-slate-200 px-6 py-4">
            <button type="button" id="alert-delete-confirm-cancel" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                {{ __('Cancel') }}
            </button>
            <button type="button" id="alert-delete-confirm-submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700">
                <i data-lucide="trash-2" class="h-4 w-4"></i>
                {{ __('Delete Alert') }}
            </button>
        </div>
    </div>
</div>
<script>
function alertSettingsPage() {
    return {
        activeTab: 'alerts',
        formOpen: false,
        formLoading: false,
        formHtml: '',
        formReturnFocus: null,
        formModal: null,
        formLoadController: null,
        formLoadVersion: 0,
        formUiDispose: null,
        formScrollState: null,
        pageHandlers: null,
        initialized: false,
        destroyed: false,
        setFormLoading(loading) {
            this.formLoading = loading;
            const loadingEl = this.formModal?.querySelector('#alert-settings-form-loading');
            const errorEl = this.formModal?.querySelector('#alert-settings-form-error');
            const box = this.formModal?.querySelector('#alert-form-box');
            if (loadingEl) loadingEl.classList.toggle('hidden', !loading);
            if (errorEl && loading) errorEl.classList.add('hidden');
            if (box && loading) box.classList.add('hidden');
        },
        setFormContent(html) {
            this.disposeLoadedFormUi();
            this.formHtml = html || '';
            const box = this.formModal?.querySelector('#alert-form-box');
            const errorEl = this.formModal?.querySelector('#alert-settings-form-error');
            if (errorEl) errorEl.classList.add('hidden');
            if (!box) return;
            box.innerHTML = this.formHtml;
            box.classList.toggle('hidden', !String(this.formHtml).trim());
        },
        setFormError(message) {
            this.disposeLoadedFormUi();
            const errorEl = this.formModal?.querySelector('#alert-settings-form-error');
            const box = this.formModal?.querySelector('#alert-form-box');
            if (box) {
                box.innerHTML = '';
                box.classList.add('hidden');
            }
            if (!errorEl) return;
            errorEl.textContent = message || 'Failed to load the alert form.';
            errorEl.classList.remove('hidden');
        },
        formCloseTimer: null,
        savingLimits: false,
        savingSmtp: false,
        sendingTest: false,
        testEmail: '',
        testResult: '',
        testResultType: 'success',
        alertTotal: null,
        alertSearch: '',
        alertsGrid: null,
        tabClass(tab) {
            return this.activeTab === tab
                ? 'is-active'
                : '';
        },
        init() {
            if (this.initialized || this.destroyed) return;
            this.initialized = true;
            this.initAlertsGrid();
            this.mountFormModal();
            this.pageHandlers = {
                closeAlertPanel: () => this.closeForm(),
                alert_form: (_trigger, _action, id = 0) => this.openForm(id),
                delete_record: (_trigger, id) => this.askDeleteAlert(id),
                update_alert: (input, id, column) => this.toggleAlert(input, id, column),
            };
            Object.entries(this.pageHandlers).forEach(([name, handler]) => { window[name] = handler; });
        },
        destroy() {
            if (this.destroyed) return;
            this.destroyed = true;
            this.cancelFormLoad();
            if (this.formCloseTimer) clearTimeout(this.formCloseTimer);
            this.formCloseTimer = null;
            this.disposeLoadedFormUi();
            this.hideFormModal(false);
            this.formModal?.remove();
            this.formModal = null;
            this.formOpen = false;
            this.formLoading = false;
            this.formHtml = '';
            Object.entries(this.pageHandlers || {}).forEach(([name, handler]) => {
                if (window[name] === handler) delete window[name];
            });
            this.pageHandlers = null;
            this.alertsGrid?.destroy?.();
            this.alertsGrid = null;
        },
        cancelFormLoad() {
            this.formLoadVersion += 1;
            this.formLoadController?.abort();
            this.formLoadController = null;
        },
        disposeLoadedFormUi() {
            this.formUiDispose?.();
            this.formUiDispose = null;
        },
        mountFormModal() {
            if (this.destroyed) return;
            if (!this.formModal) {
                const page = this.$el?.closest('#desktop-main-content,#mobile-main-content');
                this.formModal = page?.querySelector('#alert-settings-form-modal') || document.getElementById('alert-settings-form-modal');
            }
            const modal = this.formModal;
            const closeButton = modal?.querySelector('#alert-settings-form-modal-close');
            const panel = modal?.querySelector('#alert-settings-form-modal-panel');
            if (modal && modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
            if (modal) modal.onclick = (event) => {
                if (event.target === modal) this.closeForm();
            };
            if (panel) panel.onclick = (event) => event.stopPropagation();
            if (closeButton) closeButton.onclick = () => this.closeForm();
            if (modal) modal.onkeydown = (event) => {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    this.closeForm();
                    return;
                }
                if (event.key !== 'Tab') return;
                const controls = Array.from(panel?.querySelectorAll('button:not(:disabled),input:not([type="hidden"]):not(:disabled),select:not(:disabled),a[href]') || [])
                    .filter((item) => item.offsetParent !== null && !item.closest('[hidden]'));
                const first = controls[0], last = controls[controls.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
            };
        },
        showFormModal() {
            const modal = this.formModal;
            if (!modal) return;
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
            modal.style.zIndex = '2147483601';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            if (!this.formScrollState) this.formScrollState = {
                html: document.documentElement.classList.contains('overflow-hidden'),
                body: document.body.classList.contains('overflow-hidden'),
            };
            document.documentElement.classList.add('overflow-hidden');
            document.body.classList.add('overflow-hidden');
            modal.querySelector('#alert-settings-form-modal-close')?.focus();
        },
        hideFormModal(restoreFocus = true) {
            const modal = this.formModal;
            modal?.classList.add('hidden');
            modal?.classList.remove('flex');
            if (this.formScrollState) {
                document.documentElement.classList.toggle('overflow-hidden', this.formScrollState.html);
                document.body.classList.toggle('overflow-hidden', this.formScrollState.body);
                this.formScrollState = null;
            }
            if (restoreFocus && this.formReturnFocus?.isConnected) this.formReturnFocus.focus();
            this.formReturnFocus = null;
        },
        initAlertsGrid() {
            const el = document.getElementById('alerts-grid');
            if (!el || this.alertsGrid) return;
            this.alertsGrid = Perfectlum.createGrid(el, {
                columns: [
                    { name: 'Recipient', formatter: (_, row) => gridjs.html(`<div><div class=\"text-sm font-semibold text-slate-900\">${this.escapeHtml(row.cells[0].data.email)}</div><div class=\"text-xs text-slate-500\">${this.escapeHtml(row.cells[0].data.facName || 'No facility scope')}</div></div>`) },
                    { name: 'Daily Report', width: '140px', sort: false, formatter: (_, row) => gridjs.html(this.renderToggle(row.cells[0].data.id, row.cells[0].data.dailyReport, 'daily_report')) },
                    { name: 'Active', width: '120px', sort: false, formatter: (_, row) => gridjs.html(this.renderToggle(row.cells[0].data.id, row.cells[0].data.active, 'active')) },
                    { name: 'Actions', width: '120px', sort: false, formatter: (_, row) => { const item=row.cells[0].data; const editButton=`<button aria-label=\"Edit alert recipient\" onclick=\"window.alert_form(this,'edit',${item.id})\" class=\"inline-flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600 transition hover:bg-sky-100\"><svg class=\"h-4 w-4\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\"><path d=\"M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7\"/><path d=\"M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z\"/></svg></button>`; const deleteButton=@json($canManageAlertSettings)?`<button aria-label=\"Delete alert recipient\" onclick=\"window.delete_record(this,${item.id})\" class=\"inline-flex h-8 w-8 items-center justify-center rounded-lg bg-rose-50 text-rose-600 transition hover:bg-rose-100\"><svg class=\"h-4 w-4\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\"><path d=\"M3 6h18\"/><path d=\"M8 6V4h8v2\"/><path d=\"m19 6-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6\"/><path d=\"M10 11v6\"/><path d=\"M14 11v6\"/></svg></button>`:''; return gridjs.html(`<div class=\"flex items-center gap-2\">${editButton}${deleteButton}</div>`); } }
                ],
                server: { url: '/api/alerts', then: (payload) => { this.alertTotal = Number(payload.total) || 0; return payload.data.map((item) => [item]); }, total: (payload) => payload.total },
                search: { enabled: true, server: { url: (prev, keyword) => { this.alertSearch = String(keyword || '').trim(); this.alertTotal = null; return `${prev}${prev.includes('?') ? '&' : '?'}search=${encodeURIComponent(keyword)}`; } } },
                pagination: { enabled: true, limit: 10, server: { url: (prev, page, limit) => `${prev}${prev.includes('?') ? '&' : '?'}page=${page + 1}&limit=${limit}` } },
                sort: true,
                className: { td: 'align-middle' },
                language: { search: { placeholder: @json($alertText['searchAlertEmails']) } }
            });
        },
        renderToggle(id, enabled, column) {
            const checked = enabled ? 'checked' : '';
            const disabled = @json(!$canManageAlertSettings) ? 'disabled' : '';
            return `<label class=\"relative inline-flex items-center ${disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer'}\"><input type=\"checkbox\" aria-label=\"${column === 'daily_report' ? 'Daily report' : 'Active alert'}\" class=\"peer sr-only\" ${checked} ${disabled} onchange=\"window.update_alert(this, ${id}, '${column}')\"><span class=\"h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-sky-500\"></span><span class=\"absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow-sm transition peer-checked:translate-x-5\"></span></label>`;
        },
        async openForm(id) {
            if (this.destroyed) return;
            this.cancelFormLoad();
            this.mountFormModal();
            if (!this.formModal) return;
            const loadVersion = this.formLoadVersion;
            const controller = new AbortController();
            this.formLoadController = controller;
            const editing = Number(id) > 0;
            this.formReturnFocus = document.activeElement;
            const kicker = this.formModal.querySelector('#alert-rule-kicker');
            const title = this.formModal.querySelector('#alert-rule-title');
            if (kicker) kicker.textContent = editing ? @json(__('Edit Rule')) : @json(__('Alert Rule'));
            if (title) title.textContent = editing ? @json(__('Edit Alert recipient')) : @json(__('Alert recipient'));
            this.formModal.querySelectorAll('[data-alert-close-part]').forEach((image) => { image.src = editing ? image.dataset.editSrc : image.dataset.addSrc; });
            if (this.formCloseTimer) {
                clearTimeout(this.formCloseTimer);
                this.formCloseTimer = null;
            }
            this.formOpen = true; this.formLoading = true; this.formHtml = '';
            this.setFormContent('');
            this.showFormModal();
            this.setFormLoading(true);
            const formData = new FormData(); formData.append('_token', @json(csrf_token())); formData.append('id', id);
            try {
                const payload = await Perfectlum.request(@json(url('alert-form')), { method: 'POST', body: formData, signal: controller.signal });
                if (this.destroyed || !this.formOpen || loadVersion !== this.formLoadVersion) return;
                this.setFormContent(payload.content || '');
                this.$nextTick(() => {
                    if (!this.destroyed && this.formOpen && loadVersion === this.formLoadVersion) this.bindLoadedForm();
                });
            }
            catch (error) {
                if (error.name === 'AbortError' || this.destroyed || !this.formOpen || loadVersion !== this.formLoadVersion) return;
                this.setFormError(@json(__('Failed to load the alert form.')));
            }
            finally {
                if (!this.destroyed && loadVersion === this.formLoadVersion) {
                    this.formLoadController = null;
                    this.setFormLoading(false);
                }
            }
        },
        bindLoadedForm() {
            if (this.destroyed) return;
            const form = this.formModal?.querySelector('#alert-form-box form'); if (!form) return;
            if (form.dataset.alertFormBound === 'true') return;
            form.dataset.alertFormBound = 'true';
            this.initLoadedFormUi(form);
            const loadVersion = this.formLoadVersion;
            let saving = false;
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (saving || this.destroyed || loadVersion !== this.formLoadVersion) return;
                saving = true;
                const submit = form.querySelector('[type="submit"]');
                const errorBox = form.querySelector('[data-alert-submit-error]');
                if (errorBox) { errorBox.textContent = ''; errorBox.classList.add('hidden'); }
                if (submit) submit.disabled = true;
                try {
                    const payload = await Perfectlum.postForm(@json(url('alert-settings')), new FormData(form));
                    if (this.destroyed || loadVersion !== this.formLoadVersion) return;
                    if (payload.success === false) throw new Error(payload.msg || payload.message || @json(__('Failed to save the alert.')));
                    this.closeForm(); this.reloadAlertsGrid(); notify('success', @json(__('Alert saved successfully.')));
                } catch (error) {
                    if (this.destroyed || loadVersion !== this.formLoadVersion) return;
                    const message = error.message || @json(__('Failed to save the alert.'));
                    if (errorBox) { errorBox.textContent = message; errorBox.classList.remove('hidden'); errorBox.scrollIntoView({ block: 'nearest' }); }
                    notify('error', message);
                } finally {
                    saving = false;
                    if (submit) submit.disabled = false;
                }
            });
        },
        initLoadedFormUi(form) {
            this.disposeLoadedFormUi();
            const root = form.querySelector('[data-searchable-select="facility"]');
            if (!root) return;
            const hiddenInput = root.querySelector('input[name="facility_id"]');
            const trigger = root.querySelector('[data-role="trigger"]');
            const label = root.querySelector('[data-role="label"]');
            const panel = root.querySelector('[data-role="panel"]');
            const search = root.querySelector('[data-role="search"]');
            const empty = root.querySelector('[data-role="empty"]');
            const options = Array.from(root.querySelectorAll('[data-role="option"]'));

            const syncLabel = () => {
                const current = options.find((item) => item.dataset.value === String(hiddenInput?.value ?? ''));
                if (label) label.textContent = current?.dataset.label || @json(__('All facilities'));
                trigger?.classList.toggle('is-placeholder', !hiddenInput?.value);
            };

            const applySearch = () => {
                const keyword = String(search?.value || '').trim().toLowerCase();
                let visible = 0;
                options.forEach((option) => {
                    const matches = !keyword || String(option.dataset.label || '').toLowerCase().includes(keyword);
                    option.classList.toggle('hidden', !matches);
                    if (matches) visible += 1;
                });
                if (empty) empty.classList.toggle('hidden', visible > 0);
            };

            const closePanel = () => {
                panel?.classList.add('hidden');
                trigger?.setAttribute('aria-expanded', 'false');
                if (search) search.value = '';
                applySearch();
            };

            trigger?.addEventListener('click', () => {
                panel?.classList.toggle('hidden');
                trigger?.setAttribute('aria-expanded', String(panel && !panel.classList.contains('hidden')));
                if (panel && !panel.classList.contains('hidden')) {
                    search?.focus();
                    applySearch();
                }
            });

            options.forEach((option) => {
                option.addEventListener('click', () => {
                    if (hiddenInput) hiddenInput.value = option.dataset.value || '';
                    syncLabel();
                    closePanel();
                });
            });

            search?.addEventListener('input', applySearch);
            root.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape' || !panel || panel.classList.contains('hidden')) return;
                event.preventDefault(); event.stopPropagation(); closePanel(); trigger?.focus();
            });

            const outsideClick = (event) => {
                if (!root.contains(event.target)) closePanel();
            };
            document.addEventListener('click', outsideClick);
            this.formUiDispose = () => document.removeEventListener('click', outsideClick);

            syncLabel();
            applySearch();
        },
        closeForm() {
            this.cancelFormLoad();
            this.disposeLoadedFormUi();
            if (!this.formOpen && !this.formLoading && !this.formHtml) return;
            if (this.formCloseTimer) {
                clearTimeout(this.formCloseTimer);
                this.formCloseTimer = null;
            }
            this.formOpen = false;
            this.formLoading = false;
            this.hideFormModal();
            if (this.destroyed) return;
            this.formCloseTimer = setTimeout(() => {
                if (this.destroyed) return;
                this.setFormContent('');
                this.setFormLoading(false);
                this.formCloseTimer = null;
            }, 240);
        },
        askDeleteAlert(id) {
            const numericId = Number(id) || 0;
            if (!numericId || !window.openAlertDeleteConfirm) return;
            window.openAlertDeleteConfirm({
                onConfirm: async () => {
                    await this.deleteAlert(numericId);
                }
            });
        },
        async deleteAlert(id) {
            const formData = new FormData();
            formData.append('_token', @json(csrf_token()));
            formData.append('id', id);
            try {
                const payload = await Perfectlum.postForm(@json(url('delete-alert')), formData);
                if (!payload.success) {
                    notify('error', payload.msg || 'Failed to delete alert.');
                    return false;
                }
                this.reloadAlertsGrid();
                notify('success', payload.msg || 'Alert deleted successfully.');
                return true;
            }
            catch (_) {
                notify('error', 'Failed to delete alert.');
                return false;
            }
        },
        async toggleAlert(input, id, column) {
            if (@json(!$canManageAlertSettings)) { input.checked = !input.checked; return; }
            const formData = new FormData(); formData.append('_token', @json(csrf_token())); formData.append('id', id); formData.append('column', column); formData.append('value', input.checked ? 1 : 0);
            try { const payload = await Perfectlum.postForm(@json(url('update-alert')), formData); if (!payload.success) throw new Error(); }
            catch (_) { input.checked = !input.checked; notify('error', 'Failed to update the alert state.'); }
        },
        async submitLimits() {
            if (!document.querySelector('#limit-form input:not([type="hidden"])')) return;
            this.savingLimits = true;
            try { const payload = await Perfectlum.postForm(@json(url('errorlimit-update')), new FormData(document.getElementById('limit-form'))); notify(payload.success ? 'success' : 'error', payload.msg || 'Failed to update error limits.'); }
            catch (_) { notify('error', 'Failed to update error limits.'); }
            finally { this.savingLimits = false; }
        },
        async submitSmtp() {
            this.savingSmtp = true;
            try { const payload = await Perfectlum.postForm(@json(url('errorsmtp-update')), new FormData(document.getElementById('smtp-form'))); notify(payload.success ? 'success' : 'error', payload.msg || @json($alertText['failedToUpdateSmtpSettings'])); }
            catch (_) { notify('error', @json($alertText['failedToUpdateSmtpSettings'])); }
            finally { this.savingSmtp = false; }
        },
        async sendTestEmail() {
            if (!this.testEmail) { this.testResultType = 'error'; this.testResult = 'Please enter an email address for the test message.'; return; }
            this.sendingTest = true; this.testResult = 'Sending test email...'; this.testResultType = 'success';
            const formData = new FormData(); formData.append('_token', @json(csrf_token())); formData.append('email', this.testEmail);
            try {
                const response = await fetch(@json(url('sendtestmail')), { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: formData });
                const contentType = response.headers.get('content-type') || '';
                if (!response.ok) { const payload = contentType.includes('application/json') ? await response.json() : { message: await response.text() }; throw new Error(payload.message || 'Failed to send test email.'); }
                this.testResult = contentType.includes('application/json') ? ((await response.json()).message || 'Test email sent.') : await response.text();
                this.testResultType = 'success';
            } catch (error) { this.testResultType = 'error'; this.testResult = error.message || 'Failed to send test email.'; }
            finally { this.sendingTest = false; }
        },
        reloadAlertsGrid() {
            const wrapper = document.getElementById('alerts-grid');
            if (!wrapper) return;
            this.alertTotal = null;
            this.alertSearch = '';
            const fresh = wrapper.cloneNode(false);
            fresh.id = 'alerts-grid';
            wrapper.parentNode?.replaceChild(fresh, wrapper);
            this.alertsGrid = null;
            this.$nextTick(() => this.initAlertsGrid());
        },
        escapeHtml(value) { return String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\"/g, '&quot;').replace(/'/g, '&#039;'); }
    };
}


(function () {
    if (window.openAlertDeleteConfirm) {
        return;
    }

    const overlay = document.getElementById('alert-delete-confirm-overlay');
    const modal = document.getElementById('alert-delete-confirm-modal');
    const cancel = document.getElementById('alert-delete-confirm-cancel');
    const submit = document.getElementById('alert-delete-confirm-submit');
    const title = document.getElementById('alert-delete-confirm-title');
    const description = document.getElementById('alert-delete-confirm-description');

    if (overlay && overlay.parentElement !== document.body) {
        document.body.appendChild(overlay);
    }

    if (modal && modal.parentElement !== document.body) {
        document.body.appendChild(modal);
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
                if (this.count > 1) return;
                const scrollArea = document.getElementById('desktop-scroll-area');
                const pageStage = document.getElementById('desktop-page-stage');
                this.previousHtmlOverflow = document.documentElement.style.overflow || '';
                this.previousBodyOverflow = document.body.style.overflow || '';
                this.previousScrollAreaOverflowY = scrollArea?.style.overflowY || '';
                this.previousPageStageOverflow = pageStage?.style.overflow || '';
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
                if (scrollArea) scrollArea.style.overflowY = 'hidden';
                if (pageStage) pageStage.style.overflow = 'hidden';
            },
            unlock() {
                this.count = Math.max(0, this.count - 1);
                if (this.count !== 0) return;
                const scrollArea = document.getElementById('desktop-scroll-area');
                const pageStage = document.getElementById('desktop-page-stage');
                document.documentElement.style.overflow = this.previousHtmlOverflow;
                document.body.style.overflow = this.previousBodyOverflow;
                if (scrollArea) scrollArea.style.overflowY = this.previousScrollAreaOverflowY;
                if (pageStage) pageStage.style.overflow = this.previousPageStageOverflow;
            },
        };
    }

    let confirmHandler = null;
    let isSubmitting = false;

    function closeModal(force = false) {
        if (!overlay || !modal || (isSubmitting && !force)) return;
        overlay.classList.add('hidden');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        submit?.removeAttribute('disabled');
        cancel?.removeAttribute('disabled');
        isSubmitting = false;
        confirmHandler = null;
        window.PerfectlumModalLock?.unlock();
    }

    async function handleConfirm() {
        if (typeof confirmHandler !== 'function' || isSubmitting) return;
        isSubmitting = true;
        submit?.setAttribute('disabled', 'disabled');
        cancel?.setAttribute('disabled', 'disabled');
        try {
            await confirmHandler();
            closeModal(true);
        } catch (_) {
            submit?.removeAttribute('disabled');
            cancel?.removeAttribute('disabled');
            isSubmitting = false;
        }
    }

    window.openAlertDeleteConfirm = function (options = {}) {
        if (!overlay || !modal) return;
        title.textContent = options.title || @json(__('Remove this alert recipient?'));
        description.textContent = options.description || @json(__('This action removes the alert routing rule and the recipient will no longer receive notifications or daily reports.'));
        confirmHandler = typeof options.onConfirm === 'function' ? options.onConfirm : null;
        overlay.classList.remove('hidden');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        window.PerfectlumModalLock?.lock();
        if (window.lucide) window.lucide.createIcons();
    };

    overlay?.addEventListener('click', closeModal);
    cancel?.addEventListener('click', closeModal);
    submit?.addEventListener('click', handleConfirm);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });
})();
</script>

@include('common.navigations.footer')
