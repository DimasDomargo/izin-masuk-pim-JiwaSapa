window.JiwaApi = {
    /**
     * Satu pintu untuk seluruh panggilan API.
     * Selalu mengembalikan objek { success, message, data } — tidak pernah melempar exception,
     * sehingga halaman cukup memeriksa res.success.
     */
    async request(endpoint, options = {}) {
        const csrf = (window.JIWASAPA_CONFIG && window.JIWASAPA_CONFIG.csrfToken) || '';
        const headers = {
            'X-CSRF-Token': csrf,
            ...(options.headers || {}),
        };
        const isFormData = (typeof FormData !== 'undefined') && (options.body instanceof FormData);
        if (!isFormData && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }
        const config = {
            credentials: 'same-origin',
            ...options,
            headers,
        };
        if (config.body && !isFormData && typeof config.body !== 'string') {
            config.body = JSON.stringify(config.body);
        }

        let res;
        try {
            res = await fetch(`${window.APP_URL}/api/${endpoint}`, config);
        } catch (_) {
            return { success: false, message: 'Tidak dapat terhubung ke server. Periksa koneksi Anda.', data: {} };
        }

        const text = await res.text();
        let json = null;
        try {
            json = JSON.parse(text);
        } catch (_) {
            json = null;
        }
        if (!json || typeof json !== 'object') {
            return { success: false, message: `Respons server tidak valid (HTTP ${res.status}).`, data: {} };
        }
        if (typeof json.success !== 'boolean') json.success = res.ok;
        if (!json.data || typeof json.data !== 'object') json.data = {};
        if (!json.message) json.message = json.success ? 'Berhasil.' : 'Permintaan gagal.';
        return json;
    },
    get(endpoint) {
        return this.request(endpoint, { method: 'GET' });
    },
    post(endpoint, body = {}) {
        return this.request(endpoint, { method: 'POST', body });
    }
};
