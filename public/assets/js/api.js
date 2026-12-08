/**
 * Pembungkus fetch untuk API SIWANITA.
 * - Menambahkan header X-CSRF-Token untuk POST/PATCH/PUT/DELETE
 * - Mengurai respons {ok, data, message, errors}
 * - 401 (sesi habis) -> kembali ke halaman login
 *
 * Pemakaian:
 *   const tamu = await api.get('tamu', { status: 'menunggu' });
 *   await api.post('tamu', { nama_lengkap: '...' });
 */
(function (global) {
    'use strict';

    const BASE = 'api/';
    let csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    class ApiError extends Error {
        constructor(message, status, errors) {
            super(message);
            this.status = status;
            this.errors = errors || {};
        }
    }

    function buildUrl(path, params) {
        const url = new URL(BASE + path.replace(/^\/+/, ''), window.location.href);
        if (params) {
            Object.entries(params).forEach(([k, v]) => {
                if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v);
            });
        }
        return url.toString();
    }

    async function request(method, path, { params, body, form } = {}) {
        const headers = { 'Accept': 'application/json' };
        let payload;
        if (method !== 'GET') headers['X-CSRF-Token'] = csrf;
        if (form) {
            payload = form; // FormData: biarkan browser mengisi Content-Type
        } else if (body !== undefined) {
            headers['Content-Type'] = 'application/json';
            payload = JSON.stringify(body);
        }

        let res;
        try {
            res = await fetch(buildUrl(path, params), { method, headers, body: payload, credentials: 'same-origin' });
        } catch (e) {
            throw new ApiError('Tidak dapat terhubung ke server. Periksa jaringan Anda.', 0);
        }

        const data = await res.json().catch(() => ({ ok: false, message: 'Respons server tidak valid.' }));

        if (res.status === 401) {
            window.location.replace('index.php#login');
            throw new ApiError(data.message || 'Sesi berakhir.', 401);
        }
        if (res.status === 403 && data.errors && data.errors.wajib_ganti_password) {
            document.dispatchEvent(new CustomEvent('siwanita:wajib-ganti-password'));
        }
        if (!res.ok || data.ok === false) {
            throw new ApiError(data.message || ('Permintaan gagal (' + res.status + ')'), res.status, data.errors);
        }
        if (data.data && data.data.csrf) csrf = data.data.csrf; // token bisa berganti setelah ganti password
        return data;
    }

    global.api = {
        ApiError,
        url: buildUrl,
        get: (path, params) => request('GET', path, { params }).then(r => r.data),
        post: (path, body, params) => request('POST', path, { body, params }),
        patch: (path, body) => request('PATCH', path, { body }),
        put: (path, body) => request('PUT', path, { body }),
        del: (path, body) => request('DELETE', path, { body }),
        upload: (path, formData, params) => request('POST', path, { form: formData, params }),
    };
})(window);
