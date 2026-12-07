window.LMS = window.LMS || {};

window.LMS.http = {
    csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    },

    async request(url, options = {}) {
        const headers = Object.assign({
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': this.csrfToken(),
            'Accept': 'application/json',
        }, options.headers || {});

        if (options.body && !(options.body instanceof FormData) && typeof options.body === 'object') {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(options.body);
        }

        const response = await fetch(url, Object.assign({}, options, { headers }));
        const contentType = response.headers.get('content-type') || '';
        const payload = contentType.includes('application/json') ? await response.json() : await response.text();

        if (!response.ok) {
            const error = new Error((payload && payload.message) || 'Terjadi kesalahan pada permintaan server.');
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload;
    },

    post(url, body = {}) {
        return this.request(url, { method: 'POST', body });
    },
};

