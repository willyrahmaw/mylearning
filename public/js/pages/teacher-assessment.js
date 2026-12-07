/**
 * Teacher Assessment Page Script
 * Handles question type field switching, edit modals for assignments/quizzes/banks, and essay grading validation.
 */
(function () {
    'use strict';

    function toggleQuestionTypeSections(selectEl) {
        const form = selectEl.closest('form');
        if (!form) return;

        const selectedType = selectEl.value;
        form.querySelectorAll('[data-question-type-section]').forEach(function (sec) {
            const types = (sec.getAttribute('data-question-type-section') || '').split(',');
            if (types.includes(selectedType)) {
                sec.classList.remove('hidden');
            } else {
                sec.classList.add('hidden');
            }
        });
    }

    function initTeacherAssessment() {
        document.querySelectorAll('select[name="question_type"]').forEach(function (selectEl) {
            toggleQuestionTypeSections(selectEl);
            selectEl.addEventListener('change', function () {
                toggleQuestionTypeSections(selectEl);
            });
        });

        let activeOptionInput = null;
        document.addEventListener('focusin', function (e) {
            if (e.target && e.target.matches('[data-option-input]')) {
                activeOptionInput = e.target;
            }
        });

        document.addEventListener('click', function (e) {
            const snippetBtn = e.target.closest('[data-option-snippet]');
            if (snippetBtn) {
                e.preventDefault();
                const container = snippetBtn.closest('[data-options-group]') || document;
                const targetInput = (activeOptionInput && container.contains(activeOptionInput))
                    ? activeOptionInput
                    : container.querySelector('[data-option-input]');
                if (!targetInput) return;

                const snippet = snippetBtn.getAttribute('data-option-snippet') || '';
                const start = targetInput.selectionStart ?? targetInput.value.length;
                const end = targetInput.selectionEnd ?? targetInput.value.length;
                targetInput.value = targetInput.value.substring(0, start) + snippet + targetInput.value.substring(end);
                targetInput.focus();
                if (typeof targetInput.setSelectionRange === 'function') {
                    const pos = start + snippet.length;
                    targetInput.setSelectionRange(pos, pos);
                }
                return;
            }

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
                            if (field) {
                                if (field.type === 'checkbox') {
                                    field.checked = Boolean(payload[key]);
                                } else if (typeof payload[key] === 'object' && payload[key] !== null) {
                                    field.value = JSON.stringify(payload[key]);
                                } else {
                                    field.value = payload[key] ?? '';
                                }

                                // If this field is inside a <x-content-editor>, update the visual block studio
                                const editorRoot = field.closest('[data-content-editor]');
                                if (editorRoot && typeof editorRoot.setEditorContent === 'function' && field.hasAttribute('data-editor-json')) {
                                    editorRoot.setEditorContent(payload[key]);
                                }
                            }
                        });

                        const qTypeSelect = form.querySelector('select[name="question_type"]');
                        if (qTypeSelect) {
                            toggleQuestionTypeSections(qTypeSelect);
                        }
                    } catch (err) {
                        console.error('Invalid assessment edit payload', err);
                    }
                }
            }

            modal.classList.add('modal-backdrop--open');
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTeacherAssessment);
    } else {
        initTeacherAssessment();
    }
})();
