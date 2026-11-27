import { scanDropdownFields } from './dropdown-field';

// Keep the real select as the form/Alpine source of truth. Only its UI is replaced.
const instances = new Map();
const optionHooks = new WeakSet();
let active = null;
let scanFrame = 0;
let positionFrame = 0;
let sequence = 0;

const chevron = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
const check = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';
const normalize = (value) => String(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
const setAttribute = (node, name, value) => {
    if (value == null) { if (node.hasAttribute(name)) node.removeAttribute(name); }
    else if (node.getAttribute(name) !== String(value)) node.setAttribute(name, String(value));
};

class EnterpriseSelect {
    constructor(select) {
        this.select = select;
        this.id = `enterprise-select-${++sequence}`;
        this.originalTabIndex = select.getAttribute('tabindex');
        this.originalAriaHidden = select.getAttribute('aria-hidden');
        this.disposers = [];
        this.activeIndex = -1;
        this.signature = '';
        this.queued = false;
        this.typeahead = '';
        this.typeaheadTimer = null;
        // Type selectors (for example `.md-dialog select`) don't match the shell.
        // Move their outer spacing to the shell before hiding the native control.
        const originalStyle = getComputedStyle(select);
        this.outerMargins = Object.fromEntries(['marginTop', 'marginRight', 'marginBottom', 'marginLeft'].map((property) => [property, originalStyle[property]]));

        // Copy layout utility classes so flex/grid sizing remains responsive.
        this.shell = document.createElement('div');
        this.shell.className = `${select.className} enterprise-select-shell`;
        select.before(this.shell);
        this.shell.append(select);
        select.classList.add('enterprise-select-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        this.trigger = document.createElement('button');
        this.trigger.type = 'button';
        this.trigger.className = 'enterprise-select-trigger qbx-select-field';
        this.trigger.id = `${this.id}-trigger`;
        this.trigger.setAttribute('role', 'combobox');
        this.trigger.setAttribute('aria-haspopup', 'listbox');
        this.trigger.setAttribute('aria-expanded', 'false');
        this.trigger.setAttribute('aria-controls', `${this.id}-list`);
        this.caption = document.createElement('span');
        this.caption.className = 'enterprise-select-caption';
        this.trigger.append(this.caption);
        this.trigger.insertAdjacentHTML('beforeend', chevron);
        this.shell.append(this.trigger);

        this.panel = document.createElement('div');
        this.panel.className = 'enterprise-select-panel';
        this.panel.hidden = true;
        if (typeof this.panel.showPopover === 'function') this.panel.setAttribute('popover', 'manual');
        this.panel.innerHTML = '<div class="enterprise-select-search-wrap"><input type="search" autocomplete="off" spellcheck="false" class="enterprise-select-search"></div><div class="enterprise-select-list" role="listbox"></div><div class="enterprise-select-empty" role="status"></div><div class="enterprise-select-error" role="alert" hidden></div>';
        this.search = this.panel.querySelector('input');
        this.search.setAttribute('role', 'combobox');
        this.search.setAttribute('aria-autocomplete', 'list');
        this.search.setAttribute('aria-expanded', 'false');
        this.list = this.panel.querySelector('[role="listbox"]');
        this.list.id = `${this.id}-list`;
        this.empty = this.panel.querySelector('.enterprise-select-empty');
        this.error = this.panel.querySelector('.enterprise-select-error');
        this.shell.append(this.panel);

        this.listen(this.trigger, 'pointerdown', (event) => { if (event.button === 0 && this.isOpen) event.preventDefault(); });
        this.listen(this.trigger, 'click', (event) => {
            event.preventDefault();
            this.isOpen ? this.close(true) : this.open();
        });
        this.listen(this.trigger, 'keydown', (event) => this.keydown(event));
        this.listen(this.search, 'keydown', (event) => this.keydown(event));
        this.listen(this.search, 'input', () => this.renderOptions());
        this.listen(this.list, 'pointerdown', (event) => event.preventDefault());
        this.listen(this.list, 'click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            const row = event.target.closest('[data-option-index]');
            if (row) this.choose(Number(row.dataset.optionIndex));
        });
        this.listen(select, 'change', () => this.queueSync());
        this.listen(select, 'input', () => this.queueSync());
        this.listen(select, 'focus', () => this.trigger.focus());
        this.listen(select, 'invalid', (event) => {
            event.preventDefault();
            this.trigger.setAttribute('aria-invalid', 'true');
            // A form can dispatch several invalid events in one validation pass.
            if (active && active !== this && !active.error.hidden && active.select.form === select.form) return;
            this.open();
            this.error.textContent = select.validationMessage;
            this.error.hidden = false;
        });
        this.listen(this.shell, 'focusout', () => {
            queueMicrotask(() => {
                if (this.isOpen && !this.shell.contains(document.activeElement)) this.close();
            });
        });
        this.resize = new ResizeObserver(() => {
            if (this.isOpen) this.position();
        });
        this.resize.observe(this.shell);
        this.hookProperty(select, HTMLSelectElement.prototype, 'value');
        this.hookProperty(select, HTMLSelectElement.prototype, 'selectedIndex');
        this.sync();
    }

    listen(node, event, callback) {
        node.addEventListener(event, callback);
        this.disposers.push(() => node.removeEventListener(event, callback));
    }

    hookProperty(node, prototype, property) {
        if (Object.hasOwn(node, property)) return;
        const descriptor = Object.getOwnPropertyDescriptor(prototype, property);
        if (!descriptor?.set || !descriptor?.get) return;
        Object.defineProperty(node, property, {
            configurable: true,
            get() { return descriptor.get.call(this); },
            set: (value) => { descriptor.set.call(node, value); this.queueSync(); },
        });
        this.disposers.push(() => { delete node[property]; });
    }

    queueSync() {
        if (this.queued) return;
        this.queued = true;
        queueMicrotask(() => {
            this.queued = false;
            if (this.select.isConnected) this.sync();
        });
    }

    label() {
        const explicit = this.select.getAttribute('aria-label');
        if (explicit) return explicit;
        const labelledby = this.select.getAttribute('aria-labelledby');
        if (labelledby) return labelledby.split(/\s+/).map((id) => document.getElementById(id)?.textContent || '').join(' ').trim();
        const label = this.select.labels?.[0];
        if (label) {
            const copy = label.cloneNode(true);
            copy.querySelectorAll('select, button, input, .enterprise-select-shell, small, template').forEach((node) => node.remove());
            const text = copy.textContent.trim();
            if (text) return text;
        }
        return this.select.dataset.selectLabel || this.select.name || 'Select an option';
    }

    sync() {
        const select = this.select;
        const label = this.label();
        const classes = `${select.className.replace(/\benterprise-select-native\b/g, '').trim()} enterprise-select-shell`;
        if (this.shell.className !== classes) this.shell.className = classes;
        // Match the existing input dimensions/type rather than resize every form.
        const style = getComputedStyle(select);
        for (const [property, value] of Object.entries(this.outerMargins)) {
            if (this.shell.style[property] !== value) this.shell.style[property] = value;
        }
        for (const property of ['flexGrow', 'flexShrink', 'flexBasis', 'alignSelf', 'order', 'gridColumn', 'gridRow']) {
            if (this.shell.style[property] !== style[property]) this.shell.style[property] = style[property];
        }
        const display = style.display === 'none' ? 'none' : '';
        if (this.shell.style.display !== display) this.shell.style.display = display;
        const disabled = select.disabled || select.matches(':disabled');
        if (this.trigger.disabled !== disabled) this.trigger.disabled = disabled;
        const tabIndex = this.originalTabIndex == null ? 0 : Number(this.originalTabIndex);
        if (this.trigger.tabIndex !== tabIndex) this.trigger.tabIndex = tabIndex;
        setAttribute(this.trigger, 'aria-label', label);
        setAttribute(this.trigger, 'aria-describedby', select.getAttribute('aria-describedby'));
        setAttribute(this.trigger, 'aria-required', select.required ? 'true' : null);
        if (select.validity.valid) this.trigger.removeAttribute('aria-invalid');
        setAttribute(this.trigger, 'title', select.title || null);
        this.search.placeholder = select.dataset.searchPlaceholder || 'Search options…';
        setAttribute(this.search, 'aria-label', `Search ${label}`);
        setAttribute(this.search, 'aria-controls', this.list.id);
        setAttribute(this.list, 'aria-label', label);
        setAttribute(this.list, 'aria-multiselectable', select.multiple ? 'true' : null);
        this.caption.textContent = Array.from(select.selectedOptions).map((option) => option.textContent.trim()).join(', ') || select.dataset.placeholder || 'Select an option';
        for (const option of select.options) {
            if (!optionHooks.has(option)) {
                optionHooks.add(option);
                this.hookProperty(option, HTMLOptionElement.prototype, 'selected');
                this.disposers.push(() => optionHooks.delete(option));
            }
        }
        const signature = JSON.stringify(Array.from(select.options, (option) => [option.value, option.textContent, option.disabled, option.hidden, option.selected, option.parentElement?.label, option.parentElement?.disabled]));
        if (signature !== this.signature) {
            this.signature = signature;
            if (this.isOpen) this.renderOptions();
        }
        if (this.isOpen && (this.trigger.disabled || !this.shell.getClientRects().length || style.display === 'none')) this.close();
    }

    renderOptions() {
        const query = normalize(this.search.value.trim());
        const selected = this.select.selectedIndex;
        const fragment = document.createDocumentFragment();
        this.rows = [];
        let previousGroup = null;
        Array.from(this.select.options).forEach((option, index) => {
            const group = option.parentElement?.tagName === 'OPTGROUP' ? option.parentElement : null;
            if (option.hidden || group?.hidden || query && !normalize(`${group?.label || ''} ${option.textContent}`).includes(query)) return;
            if (group && group !== previousGroup) {
                const heading = document.createElement('div');
                heading.className = 'enterprise-select-group';
                heading.textContent = group.label;
                fragment.append(heading);
            }
            previousGroup = group;
            const row = document.createElement('div');
            row.id = `${this.id}-option-${index}`;
            row.className = 'enterprise-select-option';
            row.setAttribute('role', 'option');
            row.setAttribute('aria-selected', String(option.selected));
            row.dataset.optionIndex = index;
            const disabled = option.disabled || group?.disabled;
            if (disabled) row.setAttribute('aria-disabled', 'true');
            const text = document.createElement('span');
            text.textContent = option.textContent.trim();
            row.append(text);
            if (option.selected) row.insertAdjacentHTML('beforeend', check);
            fragment.append(row);
            if (!disabled) this.rows.push(row);
        });
        this.list.replaceChildren(fragment);
        this.empty.textContent = query ? 'No matching options' : 'No options available';
        this.empty.hidden = this.list.childNodes.length > 0;
        const selectedRow = this.rows.findIndex((row) => Number(row.dataset.optionIndex) === selected);
        this.setActive(selectedRow >= 0 ? selectedRow : 0, false);
        if (this.isOpen) this.position();
    }

    setActive(index, scroll = true) {
        this.rows?.forEach((row) => row.classList.remove('is-active'));
        this.activeIndex = Math.max(0, Math.min(index, (this.rows?.length || 1) - 1));
        const row = this.rows?.[this.activeIndex];
        row?.classList.add('is-active');
        setAttribute(this.trigger, 'aria-activedescendant', row?.id);
        setAttribute(this.search, 'aria-activedescendant', row?.id);
        if (row && scroll) row.scrollIntoView({ block: 'nearest' });
    }

    open() {
        this.sync();
        if (this.trigger.disabled || this.isOpen) return;
        active?.close();
        active = this;
        this.isOpen = true;
        this.search.value = '';
        this.error.hidden = true;
        this.search.parentElement.hidden = this.select.options.length > 7 ? false : this.select.dataset.searchable !== 'true';
        this.panel.hidden = false;
        this.panel.classList.toggle('is-dark', document.body.classList.contains('theme-chroma') || !!this.select.closest('.auth-page'));
        if (this.panel.hasAttribute('popover')) this.panel.showPopover();
        this.trigger.setAttribute('aria-expanded', 'true');
        this.search.setAttribute('aria-expanded', 'true');
        this.renderOptions();
        this.position();
        if (!this.search.parentElement.hidden) this.search.focus({ preventScroll: true });
        else this.trigger.focus({ preventScroll: true });
        this.setActive(this.activeIndex);
    }

    close(restoreFocus = false) {
        if (!this.isOpen) return;
        this.isOpen = false;
        if (this.panel.hasAttribute('popover') && this.panel.matches(':popover-open')) this.panel.hidePopover();
        this.panel.hidden = true;
        this.trigger.setAttribute('aria-expanded', 'false');
        this.search.setAttribute('aria-expanded', 'false');
        this.trigger.removeAttribute('aria-activedescendant');
        this.search.removeAttribute('aria-activedescendant');
        if (active === this) active = null;
        if (restoreFocus && this.trigger.isConnected) this.trigger.focus({ preventScroll: true });
    }

    choose(index) {
        const option = this.select.options[index];
        if (!option || option.disabled || option.parentElement?.disabled || this.trigger.disabled) return;
        if (this.select.multiple) option.selected = !option.selected;
        else this.select.selectedIndex = index;
        this.select.dispatchEvent(new Event('input', { bubbles: true }));
        this.select.dispatchEvent(new Event('change', { bubbles: true }));
        // Change handlers may reset a template selector or populate dependent fields.
        this.sync();
        if (!this.select.multiple) this.close(true);
    }

    keydown(event) {
        if (event.key === 'Escape' && this.isOpen) { event.preventDefault(); event.stopPropagation(); this.close(true); return; }
        if (event.key === 'Tab') { this.close(); return; }
        if (event.target === this.search && ['Home', 'End'].includes(event.key)) return;
        if (['ArrowDown', 'ArrowUp', 'Home', 'End', 'Enter'].includes(event.key) || event.key === ' ' && event.target === this.trigger) {
            event.preventDefault();
            const wasOpen = this.isOpen;
            this.open();
            if (event.key === 'ArrowDown' && wasOpen) this.setActive(this.activeIndex + 1);
            if (event.key === 'ArrowUp') this.setActive(wasOpen ? this.activeIndex - 1 : this.rows.length - 1);
            if (event.key === 'Home') this.setActive(0);
            if (event.key === 'End') this.setActive(this.rows.length - 1);
            if (wasOpen && (event.key === 'Enter' || event.key === ' ')) {
                const row = this.rows[this.activeIndex];
                if (row) this.choose(Number(row.dataset.optionIndex));
            }
            return;
        }
        if (event.target === this.trigger && event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
            event.preventDefault();
            this.open();
            this.typeahead += normalize(event.key);
            clearTimeout(this.typeaheadTimer);
            this.typeaheadTimer = setTimeout(() => { this.typeahead = ''; }, 600);
            const index = this.rows.findIndex((row) => normalize(row.textContent).startsWith(this.typeahead));
            if (index >= 0) this.setActive(index);
        }
    }

    position() {
        const rect = this.trigger.getBoundingClientRect();
        if (!this.trigger.isConnected || !rect.width || !rect.height) { this.close(); return; }
        const centerX = rect.left + rect.width / 2;
        const centerY = rect.top + rect.height / 2;
        if (centerX < 0 || centerX > innerWidth || centerY < 0 || centerY > innerHeight) { this.close(); return; }
        for (let parent = this.shell.parentElement; parent && parent !== document.body; parent = parent.parentElement) {
            const style = getComputedStyle(parent);
            const bounds = parent.getBoundingClientRect();
            if (/(auto|scroll|hidden|clip)/.test(style.overflowY) && (centerY < bounds.top || centerY > bounds.bottom) || /(auto|scroll|hidden|clip)/.test(style.overflowX) && (centerX < bounds.left || centerX > bounds.right)) { this.close(); return; }
        }
        const viewport = window.visualViewport;
        const leftEdge = viewport?.offsetLeft || 0;
        const topEdge = viewport?.offsetTop || 0;
        const width = viewport?.width || window.innerWidth;
        const height = viewport?.height || window.innerHeight;
        const matchField = document.body.matches('.theme-lum[data-compact-desktop], .auth-page[data-compact-desktop]');
        // A narrow setting field is still the width authority. The 220px floor
        // made its top-layer menu visibly wider than the field in edit panes.
        const panelWidth = Math.min(matchField ? rect.width : Math.max(rect.width, 220), width - 16);
        let usableTop = topEdge + 8;
        let usableBottom = topEdge + height - 8;
        const dialog = this.shell.closest('[role="dialog"], dialog, [data-select-boundary], .mobile-profile-sheet');
        if (dialog) {
            const bounds = dialog.getBoundingClientRect();
            usableTop = Math.max(usableTop, bounds.top + 8);
            usableBottom = Math.min(usableBottom, bounds.bottom - 8);
            // Keep close/cancel/save controls accessible while a dropdown is open.
            for (const header of dialog.querySelectorAll('[data-select-header], .md-dialog-head, .native-policy-dialog-header, .mobile-profile-sheet-head, .modal-header')) {
                const area = header.getBoundingClientRect();
                if (area.height && area.bottom <= rect.top) usableTop = Math.max(usableTop, area.bottom + 8);
            }
            for (const footer of dialog.querySelectorAll('[data-select-footer], .md-dialog-actions, .native-policy-dialog-actions, .mobile-profile-sheet-actions, .modal-footer')) {
                const area = footer.getBoundingClientRect();
                if (area.height && area.top >= rect.bottom) usableBottom = Math.min(usableBottom, area.top - 8);
            }
        }
        const below = Math.max(0, usableBottom - rect.bottom - 6);
        const above = Math.max(0, rect.top - usableTop - 6);
        const flip = below < 360 && above > below;
        const maxHeight = Math.min(360, flip ? above : below);
        const cssWidth = Number.parseFloat(getComputedStyle(this.panel).width);
        const measuredScale = this.panel.getBoundingClientRect().width / cssWidth;
        const scale = Number.isFinite(measuredScale) && measuredScale > 0 ? measuredScale : 1;
        this.panel.style.width = `${panelWidth / scale}px`;
        this.panel.style.maxHeight = `${maxHeight / scale}px`;
        this.panel.style.left = `${Math.max(leftEdge + 8, Math.min(rect.left, leftEdge + width - panelWidth - 8)) / scale}px`;
        // Read the final flex height after sizing: the option list scrolls within
        // the available space rather than extending over the dialog footer.
        const panelHeight = this.panel.getBoundingClientRect().height;
        const top = flip ? rect.top - panelHeight - 6 : rect.bottom + 6;
        this.panel.style.top = `${Math.max(usableTop, top) / scale}px`;
    }

    destroy() {
        this.close();
        this.resize.disconnect();
        clearTimeout(this.typeaheadTimer);
        this.disposers.forEach((dispose) => dispose());
        this.select.classList.remove('enterprise-select-native');
        setAttribute(this.select, 'tabindex', this.originalTabIndex);
        setAttribute(this.select, 'aria-hidden', this.originalAriaHidden);
        // Removed SPA fragments need no retained listener or body-mounted panel.
        this.panel.remove();
        this.trigger.remove();
        if (this.shell.isConnected) this.shell.replaceWith(...this.shell.childNodes);
    }
}

function scan() {
    scanFrame = 0;
    for (const [select, instance] of instances) {
        if (!select.isConnected || select.hidden || select.classList.contains('hidden') || select.dataset.customSelect === 'off' || !instance.shell.contains(select)) { instance.destroy(); instances.delete(select); }
        else instance.sync();
    }
    document.querySelectorAll('select').forEach((select) => {
        if (instances.has(select) || select.closest('template') || select.hidden || select.classList.contains('hidden') || select.dataset.customSelect === 'off') return;
        // Existing location pickers and searchable editors have hidden backing selects.
        const rect = select.getBoundingClientRect();
        if (!rect.width || !rect.height || getComputedStyle(select).display === 'none') return;
        instances.set(select, new EnterpriseSelect(select));
    });
    scanDropdownFields();
}

function scheduleScan() {
    if (!scanFrame) scanFrame = requestAnimationFrame(scan);
}

function boot() {
    if (window.__enterpriseSelectBooted) return;
    window.__enterpriseSelectBooted = true;
    const observer = new MutationObserver((records) => {
        if (records.some((record) => {
            const target = record.target instanceof Element ? record.target : record.target.parentElement;
            if (target?.closest('.enterprise-select-panel, .enterprise-select-trigger')) return false;
            return record.type === 'childList' || target?.tagName === 'SELECT' || target?.tagName === 'OPTION' || target?.tagName === 'OPTGROUP' || record.attributeName === 'style' || record.attributeName === 'class' || record.attributeName === 'disabled';
        })) scheduleScan();
    });
    observer.observe(document.body, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ['class', 'style', 'disabled', 'hidden', 'required', 'selected', 'value', 'label', 'aria-label', 'aria-labelledby', 'aria-describedby'] });
    document.addEventListener('pointerdown', (event) => { if (active && !active.shell.contains(event.target)) active.close(); }, true);
    document.addEventListener('reset', () => setTimeout(scheduleScan, 0), true);
    document.addEventListener('scroll', (event) => {
        if (active && !active.panel.contains(event.target) && !positionFrame) {
            positionFrame = requestAnimationFrame(() => { positionFrame = 0; active?.position(); });
        }
    }, { capture: true, passive: true });
    window.addEventListener('resize', () => active?.position());
    window.visualViewport?.addEventListener('resize', () => active?.position());
    window.visualViewport?.addEventListener('scroll', () => active?.position());
    scheduleScan();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, { once: true });
else boot();
