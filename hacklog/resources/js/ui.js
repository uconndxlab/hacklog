/**
 * Lightweight vanilla JS UI module replacing Bootstrap 5 JS widgets.
 * Provides:
 * - window.bootstrap.Modal (API-compatible with Bootstrap 5 Modal + CustomEvents)
 * - Delegated Modal triggers & dismiss ([data-bs-toggle="modal"], [data-bs-dismiss="modal"])
 * - Delegated Dropdowns ([data-bs-toggle="dropdown"], data-bs-auto-close="outside")
 * - Delegated Tabs & Pills ([data-bs-toggle="tab"], [data-bs-toggle="pill"])
 * - Delegated Collapse ([data-bs-toggle="collapse"])
 * - Delegated Alert dismiss ([data-bs-dismiss="alert"])
 */

const modalInstances = new WeakMap();
const openModals = [];

function resolveElement(target) {
    if (!target) return null;
    if (typeof target === 'string') return document.querySelector(target);
    return target instanceof Element ? target : null;
}

class Modal {
    constructor(element) {
        const el = resolveElement(element);
        if (!el) {
            throw new Error('Modal element not found');
        }
        const existing = modalInstances.get(el);
        if (existing) return existing;

        this._el = el;
        this._backdrop = null;
        this._isShown = false;
        modalInstances.set(el, this);
    }

    static getInstance(element) {
        const el = resolveElement(element);
        return el ? modalInstances.get(el) || null : null;
    }

    static getOrCreateInstance(element) {
        const el = resolveElement(element);
        if (!el) return null;
        return modalInstances.get(el) || new Modal(el);
    }

    show() {
        if (this._isShown) return;

        const showEvent = new CustomEvent('show.bs.modal', { bubbles: true, cancelable: true });
        if (!this._el.dispatchEvent(showEvent)) return;

        this._isShown = true;
        const depth = openModals.length;
        openModals.push(this);

        // Backdrop
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop';
        backdrop.style.zIndex = String(1050 + depth * 10);
        document.body.appendChild(backdrop);
        this._backdrop = backdrop;

        // Modal surface
        this._el.style.zIndex = String(1055 + depth * 10);
        this._el.style.display = 'block';
        this._el.removeAttribute('aria-hidden');
        this._el.setAttribute('aria-modal', 'true');
        this._el.setAttribute('role', 'dialog');

        document.body.classList.add('modal-open');

        // Trigger transition
        void this._el.offsetWidth;
        backdrop.classList.add('show');
        this._el.classList.add('show');

        requestAnimationFrame(() => {
            if (this._isShown) {
                this._el.dispatchEvent(new CustomEvent('shown.bs.modal', { bubbles: true }));
            }
        });
    }

    hide() {
        if (!this._isShown) return;

        const hideEvent = new CustomEvent('hide.bs.modal', { bubbles: true, cancelable: true });
        if (!this._el.dispatchEvent(hideEvent)) return;

        this._isShown = false;
        this._el.classList.remove('show');
        this._el.style.display = 'none';
        this._el.setAttribute('aria-hidden', 'true');
        this._el.removeAttribute('aria-modal');

        if (this._backdrop && this._backdrop.parentNode) {
            this._backdrop.remove();
        }
        this._backdrop = null;

        const idx = openModals.indexOf(this);
        if (idx !== -1) openModals.splice(idx, 1);

        if (openModals.length === 0) {
            document.body.classList.remove('modal-open');
        }

        this._el.dispatchEvent(new CustomEvent('hidden.bs.modal', { bubbles: true }));
    }

    toggle() {
        if (this._isShown) {
            this.hide();
        } else {
            this.show();
        }
    }

    dispose() {
        this.hide();
        modalInstances.delete(this._el);
    }
}

// Expose Bootstrap-compatible Modal API globally
window.bootstrap = window.bootstrap || {};
window.bootstrap.Modal = Modal;

// ============================================================================
// Dropdown helpers
// ============================================================================

function findDropdownMenu(toggle) {
    const next = toggle.nextElementSibling;
    if (next && next.classList.contains('dropdown-menu')) return next;
    const container = toggle.closest('.dropdown, .btn-group, .dropup, .dropend, .dropstart') || toggle.parentElement;
    return container ? container.querySelector(':scope > .dropdown-menu') : null;
}

function findDropdownToggle(menu) {
    const prev = menu.previousElementSibling;
    if (prev && prev.matches('[data-bs-toggle="dropdown"]')) return prev;
    const container = menu.closest('.dropdown, .btn-group, .dropup, .dropend, .dropstart') || menu.parentElement;
    return container ? container.querySelector(':scope > [data-bs-toggle="dropdown"]') : null;
}

function closeAllDropdowns(exceptMenu = null) {
    document.querySelectorAll('.dropdown-menu.show').forEach((menu) => {
        if (menu === exceptMenu) return;
        menu.classList.remove('show');
        const toggle = findDropdownToggle(menu);
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
    });
}

// ============================================================================
// Delegated Document Event Listeners (works with HTMX-swapped DOM)
// ============================================================================

document.addEventListener('click', (e) => {
    const target = e.target;
    if (!(target instanceof Element)) return;

    // 1. Alert dismiss
    const alertDismiss = target.closest('[data-bs-dismiss="alert"]');
    if (alertDismiss) {
        const alertEl = alertDismiss.closest('.alert, [role="alert"]');
        if (alertEl) alertEl.remove();
        return;
    }

    // 2. Modal dismiss (checked BEFORE modal toggle so dual-attribute buttons close then open)
    const modalDismiss = target.closest('[data-bs-dismiss="modal"]');
    if (modalDismiss) {
        const modalEl = modalDismiss.closest('.modal');
        if (modalEl) {
            Modal.getOrCreateInstance(modalEl)?.hide();
        }
    }

    // 3. Modal toggle
    const modalToggle = target.closest('[data-bs-toggle="modal"]');
    if (modalToggle) {
        const selector = modalToggle.getAttribute('data-bs-target') || modalToggle.getAttribute('href');
        if (modalToggle.tagName === 'A' && selector && selector.startsWith('#')) {
            e.preventDefault();
        }
        const modalEl = selector ? document.querySelector(selector) : null;
        if (modalEl) {
            Modal.getOrCreateInstance(modalEl)?.show();
        }
        return;
    }

    // 4. Backdrop click on open modal
    if (target.classList.contains('modal') && target.classList.contains('show')) {
        if (target.getAttribute('data-bs-backdrop') !== 'static') {
            Modal.getInstance(target)?.hide();
        }
        return;
    }

    // 5. Dropdown toggle
    const dropdownToggle = target.closest('[data-bs-toggle="dropdown"]');
    if (dropdownToggle) {
        e.preventDefault();
        const menu = findDropdownMenu(dropdownToggle);
        if (menu) {
            const willOpen = !menu.classList.contains('show');
            closeAllDropdowns(menu);
            menu.classList.toggle('show', willOpen);
            dropdownToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
        return;
    }

    // 6. Clicks inside an open dropdown menu
    const insideMenu = target.closest('.dropdown-menu.show');
    if (insideMenu) {
        const toggle = findDropdownToggle(insideMenu);
        const autoClose = toggle?.getAttribute('data-bs-auto-close');
        const isFormControl = Boolean(target.closest('input, select, textarea, label, .form-check'));
        if (autoClose === 'outside' || autoClose === 'false' || isFormControl) {
            return;
        }
        // Close after clicking a regular menu item/action
        closeAllDropdowns();
    } else {
        // Click outside any dropdown closes all open dropdowns
        closeAllDropdowns();
    }

    // 7. Tabs & Pills
    const tabTrigger = target.closest('[data-bs-toggle="tab"], [data-bs-toggle="pill"]');
    if (tabTrigger) {
        e.preventDefault();
        const selector = tabTrigger.getAttribute('data-bs-target') || tabTrigger.getAttribute('href');
        const navContainer = tabTrigger.closest('.nav, [role="tablist"]');
        if (navContainer) {
            navContainer.querySelectorAll('.nav-link.active, [data-bs-toggle="tab"].active, [data-bs-toggle="pill"].active').forEach((link) => {
                link.classList.remove('active');
                link.setAttribute('aria-selected', 'false');
            });
        }
        tabTrigger.classList.add('active');
        tabTrigger.setAttribute('aria-selected', 'true');

        if (selector && selector.startsWith('#')) {
            const pane = document.querySelector(selector);
            if (pane) {
                const tabContent = pane.parentElement;
                if (tabContent) {
                    tabContent.querySelectorAll(':scope > .tab-pane').forEach((p) => {
                        p.classList.remove('show', 'active');
                    });
                }
                pane.classList.add('show', 'active');
            }
        }
        tabTrigger.dispatchEvent(new CustomEvent('shown.bs.tab', { bubbles: true }));
        return;
    }

    // 8. Collapse
    const collapseTrigger = target.closest('[data-bs-toggle="collapse"]');
    if (collapseTrigger) {
        const selector = collapseTrigger.getAttribute('data-bs-target') || collapseTrigger.getAttribute('href');
        if (collapseTrigger.tagName === 'A') {
            e.preventDefault();
        }
        if (selector) {
            const targets = document.querySelectorAll(selector);
            let isOpen = false;
            targets.forEach((el) => {
                isOpen = el.classList.toggle('show');
            });
            document.querySelectorAll(`[data-bs-toggle="collapse"][data-bs-target="${selector}"], [data-bs-toggle="collapse"][href="${selector}"]`).forEach((btn) => {
                btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });
        }
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;

    // Close open dropdowns first if any
    const hasOpenDropdown = document.querySelector('.dropdown-menu.show') !== null;
    if (hasOpenDropdown) {
        closeAllDropdowns();
    }

    // Close topmost open modal
    if (openModals.length > 0) {
        const top = openModals[openModals.length - 1];
        if (top._el.getAttribute('data-bs-keyboard') !== 'false') {
            top.hide();
        }
    }
});
