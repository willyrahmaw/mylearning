document.addEventListener('DOMContentLoaded', () => {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (typeof window.AOS !== 'undefined' && typeof window.AOS.init === 'function') {
        window.AOS.init({
            duration: prefersReduced ? 0 : 180,
            easing: 'ease-out',
            once: true,
            disable: prefersReduced,
        });
    }
});

