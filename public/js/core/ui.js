window.LMS = window.LMS || {};

window.LMS.ui = {
    toast(title, icon = 'success') {
        if (typeof window.Swal === 'undefined') {
            return;
        }
        window.Swal.fire({
            toast: true,
            position: 'top-end',
            icon,
            title,
            showConfirmButton: false,
            timer: 3200,
            timerProgressBar: true,
        });
    },

    confirmAction({ title, text, confirmText = 'Ya, Lanjutkan', cancelText = 'Batal', icon = 'question' }) {
        if (typeof window.Swal === 'undefined') {
            return Promise.resolve(window.confirm(text || title));
        }
        return window.Swal.fire({
            title,
            text,
            icon,
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
            reverseButtons: true,
        }).then((result) => Boolean(result.isConfirmed));
    },

    initConfirmForms() {
        document.addEventListener('submit', async (event) => {
            const form = event.target.closest('form[data-confirm]');
            if (!form || form.dataset.confirmed === 'true') {
                return;
            }
            event.preventDefault();
            const message = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            const title = form.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan';
            const confirmText = form.getAttribute('data-confirm-ok') || 'Ya, Lanjutkan';
            const confirmed = await this.confirmAction({ title, text: message, confirmText, icon: 'warning' });
            if (confirmed) {
                form.dataset.confirmed = 'true';
                form.submit();
            }
        });
    },

    initFlashMessages() {
        const flashEl = document.querySelector('[data-flash-message]');
        if (flashEl) {
            const message = flashEl.getAttribute('data-flash-message');
            const type = flashEl.getAttribute('data-flash-type') || 'success';
            if (message) {
                this.toast(message, type);
            }
        }
    },

    initDemoCredentials() {
        const buttons = document.querySelectorAll('[data-demo-email]');
        const emailInput = document.querySelector('input[name="email"]');
        const passwordInput = document.querySelector('input[name="password"]');

        const syncActive = (currentEmail) => {
            buttons.forEach((btn) => {
                const isMatch = (btn.getAttribute('data-demo-email') || '') === currentEmail;
                btn.classList.toggle('demo-credential-btn--active', isMatch);
            });
        };

        if (emailInput && buttons.length > 0) {
            syncActive(emailInput.value.trim());
            emailInput.addEventListener('input', () => syncActive(emailInput.value.trim()));
        }

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (emailInput && passwordInput) {
                    const email = btn.getAttribute('data-demo-email') || '';
                    emailInput.value = email;
                    passwordInput.value = btn.getAttribute('data-demo-password') || 'password';
                    syncActive(email);
                    emailInput.focus();
                }
            });
        });
    },

    initPasswordToggles() {
        document.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-password-toggle]');
            if (!btn) return;

            const wrap = btn.closest('.password-input-wrap');
            if (!wrap) return;

            const input = wrap.querySelector('input');
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            btn.setAttribute('title', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

            btn.innerHTML = isPassword
                ? '<i data-lucide="eye-off" class="w-4 h-4"></i>'
                : '<i data-lucide="eye" class="w-4 h-4"></i>';

            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        });
    },
};

document.addEventListener('DOMContentLoaded', () => {
    window.LMS.ui.initConfirmForms();
    window.LMS.ui.initFlashMessages();
    window.LMS.ui.initDemoCredentials();
    window.LMS.ui.initPasswordToggles();
});

