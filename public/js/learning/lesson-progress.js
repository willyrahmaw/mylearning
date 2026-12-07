document.addEventListener('DOMContentLoaded', () => {
    const completeForms = document.querySelectorAll('[data-lesson-complete-form]');
    const studyTimerEl = document.querySelector('[data-study-timer]');
    const startTime = Date.now();

    const getElapsedSeconds = () => Math.max(1, Math.round((Date.now() - startTime) / 1000));

    if (studyTimerEl || completeForms.length > 0) {
        window.setInterval(() => {
            const secs = getElapsedSeconds();
            if (studyTimerEl) {
                const mins = String(Math.floor(secs / 60)).padStart(2, '0');
                const rem = String(secs % 60).padStart(2, '0');
                studyTimerEl.textContent = `Durasi Aktif: ${mins}:${rem}`;
            }
            completeForms.forEach((form) => {
                const elapsedInput = form.querySelector('input[name="time_spent_seconds"]');
                if (elapsedInput) {
                    elapsedInput.value = String(Math.max(30, secs));
                }
            });
        }, 1000);
    }

    completeForms.forEach((form) => {
        form.addEventListener('submit', () => {
            const elapsedInput = form.querySelector('input[name="time_spent_seconds"]');
            if (elapsedInput) {
                elapsedInput.value = String(Math.max(30, getElapsedSeconds()));
            }
        });
    });

    // Focus mode toggle
    const focusToggleBtn = document.querySelector('[data-focus-mode-toggle]');
    const appShell = document.querySelector('[data-app-shell]');

    if (focusToggleBtn && appShell) {
        focusToggleBtn.addEventListener('click', () => {
            const isFocus = appShell.classList.toggle('app-shell--focus-mode');
            focusToggleBtn.innerHTML = isFocus
                ? '<i data-lucide="minimize-2" class="btn__icon"></i> Keluar Fokus'
                : '<i data-lucide="maximize-2" class="btn__icon"></i> Mode Fokus';
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        });
    }

    // Discussion reply toggle
    document.addEventListener('click', (e) => {
        const toggleBtn = e.target.closest('[data-reply-toggle]');
        if (toggleBtn) {
            const id = toggleBtn.getAttribute('data-reply-toggle');
            const form = document.querySelector(`[data-reply-form="${id}"]`);
            if (form) {
                form.classList.toggle('hidden');
                if (!form.classList.contains('hidden')) {
                    if (window.lucide && typeof window.lucide.createIcons === 'function') {
                        window.lucide.createIcons();
                    }
                    form.querySelector('input[type="text"]')?.focus();
                }
            }
            return;
        }

        const cancelBtn = e.target.closest('[data-reply-cancel]');
        if (cancelBtn) {
            const id = cancelBtn.getAttribute('data-reply-cancel');
            const form = document.querySelector(`[data-reply-form="${id}"]`);
            if (form) form.classList.add('hidden');
        }
    });
});
