document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-notification-read]').forEach((item) => {
        item.addEventListener('click', async () => {
            const endpoint = item.getAttribute('data-notification-read');
            if (endpoint && window.LMS && window.LMS.http) {
                try {
                    await window.LMS.http.post(endpoint);
                } catch (_) {
                    // Navigation continues smoothly
                }
            }
        });
    });

    document.querySelectorAll('[data-global-search]').forEach((searchWrap) => {
        const endpoint = searchWrap.getAttribute('data-global-search');
        const input = searchWrap.querySelector('[data-global-search-input]');
        const resultsBox = searchWrap.querySelector('[data-global-search-results]');
        let timer = null;

        if (!endpoint || !input || !resultsBox) return;

        input.addEventListener('input', () => {
            const q = input.value.trim();
            if (timer) window.clearTimeout(timer);

            if (q.length < 2) {
                resultsBox.classList.add('hidden');
                resultsBox.innerHTML = '';
                return;
            }

            timer = window.setTimeout(() => {
                fetch(`${endpoint}?q=${encodeURIComponent(q)}`, {
                    headers: { Accept: 'application/json' },
                })
                    .then((res) => res.ok ? res.json() : Promise.reject(res))
                    .then((data) => {
                        const items = Array.isArray(data.items) ? data.items : [];
                        if (items.length === 0) {
                            resultsBox.innerHTML = '<div class="dropdown__item text-muted">Tidak ditemukan hasil yang cocok.</div>';
                        } else {
                            resultsBox.innerHTML = items
                                .map(
                                    (item) =>
                                        `<a href="${item.url}" class="dropdown__item"><div><div class="text-caption text-muted">${item.category}</div><div class="font-semibold">${item.title}</div></div></a>`
                                )
                                .join('');
                        }
                        resultsBox.classList.remove('hidden');
                    })
                    .catch(() => {
                        resultsBox.classList.add('hidden');
                    });
            }, 250);
        });

        document.addEventListener('keydown', (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                input.focus();
                input.select();
            } else if (event.key === 'Escape' && !resultsBox.classList.contains('hidden')) {
                resultsBox.classList.add('hidden');
                input.blur();
            }
        });

        document.addEventListener('click', (event) => {
            if (!searchWrap.contains(event.target)) {
                resultsBox.classList.add('hidden');
            }
        });
    });
});
