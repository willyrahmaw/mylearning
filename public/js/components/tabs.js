document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-tabs]').forEach((tabsRoot) => {
        const triggers = tabsRoot.querySelectorAll('[data-tab-target]');
        const panels = tabsRoot.querySelectorAll('[data-tab-panel]');

        const activateTab = (target) => {
            triggers.forEach((t) => t.classList.toggle('tabs__trigger--active', t.getAttribute('data-tab-target') === target));
            panels.forEach((p) => {
                p.classList.toggle('tabs__panel--active', p.getAttribute('data-tab-panel') === target);
            });
        };

        const urlParams = new URLSearchParams(window.location.search);
        const urlTab = urlParams.get('tab');
        if (urlTab && tabsRoot.querySelector(`[data-tab-target="${urlTab}"]`)) {
            activateTab(urlTab);
        }

        triggers.forEach((trigger) => {
            trigger.addEventListener('click', () => {
                const target = trigger.getAttribute('data-tab-target');
                activateTab(target);
                try {
                    const url = new URL(window.location);
                    url.searchParams.set('tab', target);
                    window.history.replaceState({}, '', url);
                } catch (e) {}
            });
        });
    });
});
