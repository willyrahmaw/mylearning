/**
 * Admin Management Page Script
 * Handles dynamic edit modal population and administrative interactions.
 */
(function () {
    'use strict';

    function initAdminManagement() {
        document.addEventListener('click', function (e) {
            const editTrigger = e.target.closest('[data-edit-trigger]');
            if (!editTrigger) return;

            const modalId = editTrigger.getAttribute('data-edit-trigger');
            const modal = document.getElementById(modalId);
            if (!modal) return;

            const form = modal.querySelector('form[data-edit-form]');
            if (form) {
                const actionUrl = editTrigger.getAttribute('data-edit-action');
                if (actionUrl) {
                    form.setAttribute('action', actionUrl);
                }

                const payloadRaw = editTrigger.getAttribute('data-edit-payload');
                if (payloadRaw) {
                    try {
                        const payload = JSON.parse(payloadRaw);
                        Object.keys(payload).forEach(function (key) {
                            const field = form.querySelector('[name="' + key + '"]');
                            if (!field) return;

                            if (field.type === 'checkbox') {
                                field.checked = Boolean(payload[key]);
                            } else {
                                field.value = payload[key] !== null && payload[key] !== undefined ? payload[key] : '';
                                field.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                        });
                    } catch (err) {
                        console.error('Failed to parse edit payload', err);
                    }
                }
            }

            modal.classList.add('modal-backdrop--open');
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAdminManagement);
    } else {
        initAdminManagement();
    }
})();
