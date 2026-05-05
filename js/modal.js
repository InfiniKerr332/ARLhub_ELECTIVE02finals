/**
 * WMSU ARL Hub: Global Confirmation Modal System
 * Premium modal component for all critical user actions
 * Replaces browser confirm() with styled institutional modals
 */

const ARLModal = (() => {
    let modalEl = null;
    let resolvePromise = null;

    // Icon presets for different action types
    const PRESETS = {
        logout: {
            icon: 'logout',
            iconBg: 'rgba(184, 28, 46, 0.08)',
            iconColor: '#B81C2E',
            title: 'Sign Out',
            message: 'Are you sure you want to sign out of your account?',
            confirmText: 'Sign Out',
            confirmClass: 'arl-modal__btn--danger',
        },
        delete: {
            icon: 'delete_forever',
            iconBg: 'rgba(220, 38, 38, 0.08)',
            iconColor: '#DC2626',
            title: 'Delete Item',
            message: 'This action cannot be undone. Are you sure you want to proceed?',
            confirmText: 'Delete',
            confirmClass: 'arl-modal__btn--danger',
        },
        softDelete: {
            icon: 'delete',
            iconBg: 'rgba(245, 158, 11, 0.08)',
            iconColor: '#F59E0B',
            title: 'Move to Trash',
            message: 'This item will be moved to the trash. You can restore it later.',
            confirmText: 'Move to Trash',
            confirmClass: 'arl-modal__btn--warning',
        },
        restore: {
            icon: 'restore_from_trash',
            iconBg: 'rgba(16, 185, 129, 0.08)',
            iconColor: '#10B981',
            title: 'Restore Item',
            message: 'This item will be restored and made active again.',
            confirmText: 'Restore',
            confirmClass: 'arl-modal__btn--success',
        },
        approve: {
            icon: 'check_circle',
            iconBg: 'rgba(16, 185, 129, 0.08)',
            iconColor: '#10B981',
            title: 'Approve Material',
            message: 'This material will be published and visible to all users.',
            confirmText: 'Approve',
            confirmClass: 'arl-modal__btn--success',
        },
        reject: {
            icon: 'cancel',
            iconBg: 'rgba(220, 38, 38, 0.08)',
            iconColor: '#DC2626',
            title: 'Reject Material',
            message: 'This material will be rejected and the contributor will be notified.',
            confirmText: 'Reject',
            confirmClass: 'arl-modal__btn--danger',
        },
        upload: {
            icon: 'cloud_upload',
            iconBg: 'rgba(99, 102, 241, 0.08)',
            iconColor: '#6366F1',
            title: 'Upload Material',
            message: 'Are you sure you want to submit this material for review?',
            confirmText: 'Upload',
            confirmClass: 'arl-modal__btn--primary',
        },
        save: {
            icon: 'save',
            iconBg: 'rgba(99, 102, 241, 0.08)',
            iconColor: '#6366F1',
            title: 'Save Changes',
            message: 'Are you sure you want to save these changes?',
            confirmText: 'Save',
            confirmClass: 'arl-modal__btn--primary',
        },
        promote: {
            icon: 'admin_panel_settings',
            iconBg: 'rgba(99, 102, 241, 0.08)',
            iconColor: '#6366F1',
            title: 'Promote to Admin',
            message: 'This user will be granted administrator privileges.',
            confirmText: 'Promote',
            confirmClass: 'arl-modal__btn--primary',
        },
        demote: {
            icon: 'person_off',
            iconBg: 'rgba(245, 158, 11, 0.08)',
            iconColor: '#F59E0B',
            title: 'Demote from Admin',
            message: 'This user will lose administrator privileges and revert to student role.',
            confirmText: 'Demote',
            confirmClass: 'arl-modal__btn--warning',
        },
        permanentDelete: {
            icon: 'warning',
            iconBg: 'rgba(220, 38, 38, 0.1)',
            iconColor: '#DC2626',
            title: 'Permanent Delete',
            message: 'This action is irreversible. The item will be permanently removed from the system.',
            confirmText: 'Delete Permanently',
            confirmClass: 'arl-modal__btn--danger',
        },
        review: {
            icon: 'rate_review',
            iconBg: 'rgba(245, 158, 11, 0.08)',
            iconColor: '#F59E0B',
            title: 'Submit Review',
            message: 'Your feedback will be published and visible to the community.',
            confirmText: 'Submit',
            confirmClass: 'arl-modal__btn--primary',
        },
        report: {
            icon: 'flag',
            iconBg: 'rgba(220, 38, 38, 0.08)',
            iconColor: '#DC2626',
            title: 'Report Material',
            message: 'Your report will be sent to administrators for review.',
            confirmText: 'Submit Report',
            confirmClass: 'arl-modal__btn--danger',
        }
    };

    function _buildModal() {
        if (document.getElementById('arl-modal-overlay')) return;

        const overlay = document.createElement('div');
        overlay.id = 'arl-modal-overlay';
        overlay.className = 'arl-modal__overlay';
        overlay.innerHTML = `
            <div class="arl-modal__container" id="arl-modal-container">
                <div class="arl-modal__icon-wrap" id="arl-modal-icon-wrap">
                    <span class="material-symbols-outlined arl-modal__icon" id="arl-modal-icon">info</span>
                </div>
                <h3 class="arl-modal__title" id="arl-modal-title">Confirm Action</h3>
                <p class="arl-modal__message" id="arl-modal-message">Are you sure?</p>
                <div class="arl-modal__actions">
                    <button type="button" class="arl-modal__btn arl-modal__btn--cancel" id="arl-modal-cancel">Cancel</button>
                    <button type="button" class="arl-modal__btn arl-modal__btn--confirm" id="arl-modal-confirm">Confirm</button>
                </div>
            </div>
        `;
        document.body.appendChild(overlay);
        modalEl = overlay;

        // Event listeners
        document.getElementById('arl-modal-cancel').addEventListener('click', () => _close(false));
        document.getElementById('arl-modal-confirm').addEventListener('click', () => _close(true));
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) _close(false);
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalEl && !modalEl.classList.contains('arl-modal__overlay--hidden')) {
                _close(false);
            }
        });
    }

    function _close(result) {
        if (!modalEl) return;
        const container = document.getElementById('arl-modal-container');
        container.style.animation = 'arlModalOut 0.2s ease forwards';
        modalEl.style.animation = 'arlFadeOut 0.2s ease forwards';
        setTimeout(() => {
            modalEl.classList.add('arl-modal__overlay--hidden');
            modalEl.style.display = 'none';
            modalEl.style.animation = '';
            container.style.animation = '';
            if (resolvePromise) resolvePromise(result);
        }, 200);
    }

    /**
     * Show a confirmation modal
     * @param {string|object} presetOrOptions - Preset name or custom options object
     * @param {object} overrides - Override specific preset properties
     * @returns {Promise<boolean>} - Resolves true if confirmed, false if cancelled
     */
    function confirm(presetOrOptions, overrides = {}) {
        _buildModal();

        let options;
        if (typeof presetOrOptions === 'string') {
            options = { ...(PRESETS[presetOrOptions] || PRESETS.save), ...overrides };
        } else {
            options = { ...PRESETS.save, ...presetOrOptions };
        }

        const iconWrap = document.getElementById('arl-modal-icon-wrap');
        const icon = document.getElementById('arl-modal-icon');
        const title = document.getElementById('arl-modal-title');
        const message = document.getElementById('arl-modal-message');
        const confirmBtn = document.getElementById('arl-modal-confirm');

        iconWrap.style.background = options.iconBg;
        icon.textContent = options.icon;
        icon.style.color = options.iconColor;
        title.textContent = options.title;
        message.textContent = options.message;
        confirmBtn.textContent = options.confirmText;

        // Reset confirm button classes
        confirmBtn.className = 'arl-modal__btn arl-modal__btn--confirm ' + (options.confirmClass || '');

        // Show modal
        modalEl.style.display = 'flex';
        modalEl.classList.remove('arl-modal__overlay--hidden');
        modalEl.style.animation = 'arlFadeIn 0.25s ease forwards';
        document.getElementById('arl-modal-container').style.animation = 'arlModalIn 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) forwards';

        return new Promise((resolve) => {
            resolvePromise = resolve;
        });
    }

    /**
     * Attach modal confirmation to a form's submit event
     * @param {HTMLFormElement|string} form - Form element or selector
     * @param {string|object} presetOrOptions - Preset name or options
     * @param {object} overrides - Override properties
     */
    function confirmForm(form, presetOrOptions, overrides = {}) {
        const formEl = typeof form === 'string' ? document.querySelector(form) : form;
        if (!formEl) return;

        formEl.addEventListener('submit', async function (e) {
            e.preventDefault();
            const result = await confirm(presetOrOptions, overrides);
            if (result) {
                // Remove the listener to avoid infinite loop, then submit
                formEl.submit();
            }
        });
    }

    /**
     * Attach modal confirmation to a link click
     * @param {HTMLAnchorElement|string} link - Link element or selector
     * @param {string|object} presetOrOptions - Preset name or options
     * @param {object} overrides - Override properties
     */
    function confirmLink(link, presetOrOptions, overrides = {}) {
        const linkEl = typeof link === 'string' ? document.querySelector(link) : link;
        if (!linkEl) return;

        linkEl.addEventListener('click', async function (e) {
            e.preventDefault();
            const href = linkEl.getAttribute('href');
            const result = await confirm(presetOrOptions, overrides);
            if (result && href) {
                window.location.href = href;
            }
        });
    }

    // Auto-initialize on DOM ready
    function init() {
        // Auto-attach to elements with data-confirm attribute
        document.querySelectorAll('[data-confirm]').forEach(el => {
            const preset = el.dataset.confirm;
            const customTitle = el.dataset.confirmTitle || '';
            const customMsg = el.dataset.confirmMessage || '';
            const overrides = {};
            if (customTitle) overrides.title = customTitle;
            if (customMsg) overrides.message = customMsg;

            if (el.tagName === 'FORM') {
                confirmForm(el, preset, overrides);
            } else if (el.tagName === 'A') {
                confirmLink(el, preset, overrides);
            } else if (el.type === 'submit' || el.tagName === 'BUTTON') {
                el.addEventListener('click', async function (e) {
                    const parentForm = el.closest('form');
                    if (parentForm) {
                        e.preventDefault();
                        const result = await confirm(preset, overrides);
                        if (result) {
                            // Always inject the button's name/value so the server
                            // knows which button triggered the submit (critical for
                            // forms with multiple submit buttons like approve/reject)
                            if (el.name) {
                                const hidden = document.createElement('input');
                                hidden.type = 'hidden';
                                hidden.name = el.name;
                                hidden.value = el.value || '1';
                                parentForm.appendChild(hidden);
                            }
                            parentForm.submit();
                        }
                    }
                });
            }
        });
    }

    document.addEventListener('DOMContentLoaded', init);

    return { confirm, confirmForm, confirmLink, init };
})();
