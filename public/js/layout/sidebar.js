(function () {
    const STORAGE_KEY = 'mylearning_sidebar_collapsed';

    function initSidebar() {
        const shell = document.querySelector('[data-app-shell]');
        const toggleButtons = document.querySelectorAll('[data-sidebar-toggle]');
        const backdrop = document.querySelector('[data-sidebar-backdrop]');

        if (!shell) {
            return;
        }

        // Restore persisted desktop collapse state
        const savedState = window.localStorage.getItem(STORAGE_KEY);
        if (savedState === 'true' && window.innerWidth >= 1024) {
            shell.classList.add('app-shell--collapsed');
        }

        toggleButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (window.innerWidth < 1024) {
                    shell.classList.toggle('app-shell--drawer-open');
                } else {
                    const isCollapsed = shell.classList.toggle('app-shell--collapsed');
                    window.localStorage.setItem(STORAGE_KEY, isCollapsed ? 'true' : 'false');
                }
            });
        });

        if (backdrop) {
            backdrop.addEventListener('click', () => {
                shell.classList.remove('app-shell--drawer-open');
            });
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && shell.classList.contains('app-shell--drawer-open')) {
                shell.classList.remove('app-shell--drawer-open');
            }
        });

        document.querySelectorAll('[data-sidebar-accordion-trigger]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const acc = trigger.closest('[data-sidebar-accordion]');
                if (acc) {
                    acc.classList.toggle('sidebar__accordion--open');
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', initSidebar);
})();

