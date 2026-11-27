@once
<script defer src="https://cdn.jsdelivr.net/npm/intl-tel-input@25.3.1/build/js/intlTelInput.min.js"></script>
<script>
window.WorkgroupFormUI = window.WorkgroupFormUI || (() => {
    const closePanels = (root) => {
        root.querySelectorAll('[data-phone-panel], [data-facility-panel]').forEach((panel) => {
            panel.classList.add('hidden');
        });
        root.querySelectorAll('[data-phone-trigger], [data-facility-trigger]').forEach((trigger) => trigger.setAttribute('aria-expanded', 'false'));
    };

    const matches = (node, query) => {
        const haystack = `${node.dataset.name || ''} ${node.dataset.code || ''}`.toLowerCase();
        return haystack.includes(query.toLowerCase());
    };

    const countryName = (() => {
        if (typeof Intl === 'undefined' || !Intl.DisplayNames) {
            return null;
        }
        return new Intl.DisplayNames(['en'], { type: 'region' });
    })();

    const flagEmoji = (iso2) => {
        const code = String(iso2 || '').toUpperCase();
        if (!/^[A-Z]{2}$/.test(code)) return '';
        return String.fromCodePoint(...[...code].map((char) => 127397 + char.charCodeAt(0)));
    };

    const pluginCountryOptions = () => {
        const data = window.intlTelInputGlobals?.getCountryData?.() || window.intlTelInput?.getCountryData?.();
        if (!Array.isArray(data) || data.length === 0) return [];
        return data
            .map((country) => {
                const iso2 = String(country.iso2 || '').toUpperCase();
                const code = `+${String(country.dialCode || '').replace(/\D+/g, '')}`;
                return {
                    iso2,
                    code,
                    name: country.name || countryName?.of(iso2) || iso2,
                    flag: flagEmoji(iso2),
                };
            })
            .filter((country) => country.iso2 && country.code !== '+')
            .sort((a, b) => String(a.name).localeCompare(String(b.name)));
    };

    const hydratePhoneOptions = (root, selectedCode) => {
        const optionsRoot = root.querySelector('[data-phone-options]');
        const countries = pluginCountryOptions();
        if (!optionsRoot || countries.length === 0 || optionsRoot.dataset.hydrated === '1') return;
        optionsRoot.dataset.hydrated = '1';
        optionsRoot.innerHTML = countries.map((country) => `
            <button
                type="button"
                data-phone-option
                data-code="${country.code}"
                data-flag="${country.flag}"
                data-name="${country.name}"
                class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-[13px] text-gray-700 transition hover:bg-sky-50 hover:text-sky-700 ${country.code === selectedCode ? 'bg-sky-50 text-sky-700' : ''}">
                <span class="w-6 text-base">${country.flag}</span>
                <span class="min-w-0 flex-1 truncate font-semibold">${country.name}</span>
                <span class="text-gray-400">${country.code}</span>
            </button>
        `).join('');
    };

    const initPhone = (scope) => {
        scope.querySelectorAll('[data-workgroup-phone]').forEach((root) => {
            if (root.dataset.bound === '1') return;
            root.dataset.bound = '1';

            const trigger = root.querySelector('[data-phone-trigger]');
            const panel = root.querySelector('[data-phone-panel]');
            const search = root.querySelector('[data-phone-search]');
            const input = root.querySelector('[data-phone-code-input]');
            const flag = root.querySelector('[data-phone-flag]');
            const code = root.querySelector('[data-phone-code]');
            const localInput = root.querySelector('[data-phone-local-input]');
            hydratePhoneOptions(root, input?.value || '');
            const matchingOptions = [...root.querySelectorAll('[data-phone-option]')].filter((option) => option.dataset.code === input?.value);
            const selectedOption = matchingOptions.length === 1 ? matchingOptions[0] : null;
            // A shared dialing code cannot identify a country. Keep the stored number.
            if (matchingOptions.length > 1) flag.textContent = '🌐';
            if (selectedOption) {
                flag.textContent = selectedOption.dataset.flag || '';
                code.textContent = selectedOption.dataset.code || input?.value || '';
            }
            const normalizeLocalPhone = () => {
                if (!localInput) return;
                const digits = String(localInput.value || '').replace(/\D+/g, '').replace(/^0+/, '');
                localInput.value = digits;
            };

            localInput?.addEventListener('input', normalizeLocalPhone);
            localInput?.addEventListener('blur', normalizeLocalPhone);

            trigger?.addEventListener('click', (event) => {
                event.preventDefault();
                const opening = panel?.classList.contains('hidden');
                closePanels(document);
                panel?.classList.toggle('hidden', !opening);
                trigger.setAttribute('aria-expanded', opening ? 'true' : 'false');
                if (opening) window.setTimeout(() => {
                    search?.focus();
                }, 0);
            });

            search?.addEventListener('input', () => {
                const query = search.value.trim();
                root.querySelectorAll('[data-phone-option]').forEach((option) => {
                    option.classList.toggle('hidden', !matches(option, query));
                });
            });

            root.querySelectorAll('[data-phone-option]').forEach((option) => {
                option.addEventListener('click', () => {
                    input.value = option.dataset.code || '';
                    flag.textContent = option.dataset.flag || '';
                    code.textContent = option.dataset.code || '';
                    root.querySelectorAll('[data-phone-option]').forEach((node) => node.classList.remove('bg-sky-50', 'text-sky-700'));
                    option.classList.add('bg-sky-50', 'text-sky-700');
                    normalizeLocalPhone();
                    panel?.classList.add('hidden');
                    trigger?.setAttribute('aria-expanded', 'false');
                });
            });
        });
    };

    const initFacility = (scope) => {
        scope.querySelectorAll('[data-workgroup-facility-select]').forEach((root) => {
            if (root.dataset.bound === '1') return;
            root.dataset.bound = '1';

            const trigger = root.querySelector('[data-facility-trigger]');
            const panel = root.querySelector('[data-facility-panel]');
            const search = root.querySelector('[data-facility-search]');
            const input = root.querySelector('[data-facility-id-input]');
            const label = root.querySelector('[data-facility-label]');

            trigger?.addEventListener('click', (event) => {
                event.preventDefault();
                const opening = panel?.classList.contains('hidden');
                closePanels(document);
                panel?.classList.toggle('hidden', !opening);
                trigger.setAttribute('aria-expanded', opening ? 'true' : 'false');
                if (opening) window.setTimeout(() => {
                    search?.focus();
                }, 0);
            });

            search?.addEventListener('input', () => {
                const query = search.value.trim().toLowerCase();
                root.querySelectorAll('[data-facility-option]').forEach((option) => {
                    option.classList.toggle('hidden', !(option.dataset.name || '').toLowerCase().includes(query));
                });
            });

            root.querySelectorAll('[data-facility-option]').forEach((option) => {
                option.addEventListener('click', () => {
                    input.value = option.dataset.id || '';
                    label.textContent = option.dataset.name || '';
                    root.querySelectorAll('[data-facility-option]').forEach((node) => node.classList.remove('bg-sky-50', 'text-sky-700'));
                    option.classList.add('bg-sky-50', 'text-sky-700');
                    panel?.classList.add('hidden');
                    trigger?.setAttribute('aria-expanded', 'false');
                });
            });
        });
    };

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-workgroup-phone], [data-workgroup-facility-select]')) {
            closePanels(document);
        }
    });

    window.addEventListener('resize', () => closePanels(document));

    const initValidation = (scope) => {
        scope.querySelectorAll('[data-workgroup-form]').forEach((form) => {
            if (form.dataset.validationBound === '1') return;
            form.dataset.validationBound = '1';

            const nameInput = form.querySelector('[data-workgroup-name]');
            const nameMessage = form.querySelector('[data-workgroup-name-message]');
            const phoneInput = form.querySelector('[data-phone-local-input]');
            const phoneMessage = form.querySelector('[data-phone-local-message]');
            const nameMax = Number(form.dataset.nameMax || 100);
            const setFieldState = (input, invalid) => {
                input?.classList.toggle('workgroup-field-invalid', invalid);
            };
            const validateName = (force = false) => {
                if (!nameInput || !nameMessage) return true;
                const trimmed = String(nameInput.value || '').trim();
                let message = '';

                if (trimmed.length === 0) {
                    message = 'Workgroup Name is required.';
                } else if (trimmed.length > nameMax) {
                    message = `Workgroup Name must not exceed ${nameMax} characters.`;
                } else if (!/^[A-Za-z0-9][A-Za-z0-9\s._,'()/-]*$/.test(trimmed)) {
                    message = 'Workgroup Name may only contain letters, numbers, spaces, and basic punctuation.';
                }

                const invalid = message !== '';
                nameMessage.textContent = message;
                nameMessage.classList.toggle('hidden', !invalid && !force);
                setFieldState(nameInput, invalid);
                return !invalid;
            };
            const validatePhone = (force = false) => {
                if (!phoneInput || !phoneMessage) return true;
                const value = String(phoneInput.value || '');
                const invalid = value !== '' && !/^[0-9]{1,10}$/.test(value);
                phoneMessage.textContent = invalid
                    ? 'Phone number must contain digits only and must not exceed 10 digits.'
                    : '';
                phoneMessage.classList.toggle('hidden', !invalid && !force);
                setFieldState(phoneInput, invalid);
                return !invalid;
            };

            nameInput?.addEventListener('input', () => validateName());
            nameInput?.addEventListener('blur', () => validateName(true));
            phoneInput?.addEventListener('input', () => validatePhone());
            phoneInput?.addEventListener('blur', () => validatePhone(true));
            form.addEventListener('submit', (event) => {
                form.querySelectorAll('[data-phone-local-input]').forEach((input) => {
                    input.value = String(input.value || '').replace(/\D+/g, '').replace(/^0+/, '');
                });

                if (!validateName(true) || !validatePhone(true)) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
            });
        });
    };

    return {
        init(scope = document) {
            initPhone(scope);
            initFacility(scope);
            initValidation(scope);
            window.lucide?.createIcons();
        },
    };
})();
</script>
@endonce
