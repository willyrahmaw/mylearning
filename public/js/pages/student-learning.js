/**
 * Student Learning & Assessment Page Script
 * Enhances lesson navigation, formula rendering re-checks, and assignment submission UX.
 */
(function () {
    'use strict';

    function initStudentLearning() {
        if (window.LmsMathRender && typeof window.LmsMathRender.renderAll === 'function') {
            window.LmsMathRender.renderAll(document.body);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initStudentLearning);
    } else {
        initStudentLearning();
    }
})();

