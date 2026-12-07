window.LMS = window.LMS || {};

window.LMS.math = {
    renderAll(root = document.body) {
        if (typeof window.renderMathInElement !== 'function') {
            return;
        }
        try {
            window.renderMathInElement(root, {
                delimiters: [
                    { left: '\\[', right: '\\]', display: true },
                    { left: '$$', right: '$$', display: true },
                    { left: '\\(', right: '\\)', display: false },
                ],
                throwOnError: false,
                trust: true,
            });
        } catch (_) {
            // Ignore malformed user input while typing
        }
    },
};

document.addEventListener('DOMContentLoaded', () => {
    window.LMS.math.renderAll(document.body);
});

