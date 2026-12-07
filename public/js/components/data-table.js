document.addEventListener('DOMContentLoaded', () => {
    function showTableLoading(form) {
        const container = form.closest('[data-table-container]');
        if (!container) {
            return;
        }
        const loading = container.querySelector('[data-table-loading]');
        const content = container.querySelector('[data-table-content]');
        if (loading && content) {
            loading.classList.remove('hidden');
            content.classList.add('opacity-50');
        }
    }

    document.querySelectorAll('form[data-server-table-form]').forEach((form) => {
        let debounceTimer = null;

        const searchInput = form.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.addEventListener('input', () => {
                window.clearTimeout(debounceTimer);
                debounceTimer = window.setTimeout(() => {
                    showTableLoading(form);
                    form.submit();
                }, 420);
            });
        }

        form.querySelectorAll('select[data-auto-submit]').forEach((select) => {
            select.addEventListener('change', () => {
                showTableLoading(form);
                form.submit();
            });
        });

        form.addEventListener('submit', () => {
            showTableLoading(form);
        });
    });
});
