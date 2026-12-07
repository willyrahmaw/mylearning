window.LMS = window.LMS || {};

window.LMS.icons = {
    refresh() {
        if (typeof window.lucide !== 'undefined' && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    },
};

document.addEventListener('DOMContentLoaded', () => {
    window.LMS.icons.refresh();
});

