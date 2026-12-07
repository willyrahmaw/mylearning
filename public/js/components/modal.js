window.LmsModal = {
    open(targetId) {
        const modal = document.getElementById(targetId);
        if (modal) {
            modal.classList.add('modal-backdrop--open');
        }
    },
    close(targetId) {
        const modal = document.getElementById(targetId);
        if (modal) {
            modal.classList.remove('modal-backdrop--open');
        }
    },
};

document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', (event) => {
        const openBtn = event.target.closest('[data-modal-open]');
        if (openBtn) {
            event.preventDefault();
            const targetId = openBtn.getAttribute('data-modal-open');
            window.LmsModal.open(targetId);
            return;
        }

        const closeBtn = event.target.closest('[data-modal-close]');
        if (closeBtn) {
            event.preventDefault();
            const backdrop = closeBtn.closest('.modal-backdrop');
            if (backdrop) {
                backdrop.classList.remove('modal-backdrop--open');
            }
            return;
        }

        if (event.target.classList.contains('modal-backdrop')) {
            event.target.classList.remove('modal-backdrop--open');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop--open').forEach((m) => {
                m.classList.remove('modal-backdrop--open');
            });
        }
    });
});
