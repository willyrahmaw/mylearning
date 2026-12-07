/**
 * Teacher Course & Lesson Editor Page Script
 * Handles chapter edit modals, course settings modal, and YouTube live URL preview.
 */
(function () {
    'use strict';

    function initTeacherEditor() {
        document.addEventListener('click', function (e) {
            const editBtn = e.target.closest('[data-edit-trigger]');
            if (!editBtn) return;

            const modalId = editBtn.getAttribute('data-edit-trigger');
            const modal = document.getElementById(modalId);
            if (!modal) return;

            const form = modal.querySelector('form[data-edit-form]');
            if (form) {
                const actionUrl = editBtn.getAttribute('data-edit-action');
                if (actionUrl) form.setAttribute('action', actionUrl);

                const payloadRaw = editBtn.getAttribute('data-edit-payload');
                if (payloadRaw) {
                    try {
                        const payload = JSON.parse(payloadRaw);
                        Object.keys(payload).forEach(function (key) {
                            const field = form.querySelector('[name="' + key + '"]');
                            if (!field) return;
                            if (field.type === 'checkbox') {
                                field.checked = Boolean(payload[key]);
                            } else {
                                field.value = payload[key] ?? '';
                            }
                        });
                    } catch (err) {
                        console.error('Invalid chapter/course edit payload', err);
                    }
                }
            }

            modal.classList.add('modal-backdrop--open');
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTeacherEditor);
    } else {
        initTeacherEditor();
    }
})();
