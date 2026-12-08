// Login: kirim kredensial ke POST api/login, lalu masuk ke aplikasi.
(function () {
    'use strict';

    const form = document.getElementById('login-form');
    const btn = document.getElementById('login-btn');
    const box = document.getElementById('login-error');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    function tampilkanError(pesan) {
        box.textContent = pesan;
        box.classList.remove('d-none');
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        box.classList.add('d-none');

        const username = form.username.value.trim();
        const password = form.password.value;
        if (!username || !password) {
            tampilkanError('Username dan password wajib diisi.');
            return;
        }

        btn.disabled = true;
        try {
            const res = await fetch('api/login', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf },
                body: JSON.stringify({ username, password })
            });
            const body = await res.json().catch(() => ({}));
            if (res.ok && body.ok) {
                window.location.replace('index.php');
                return;
            }
            if (res.status === 419) {
                tampilkanError('Sesi halaman kedaluwarsa. Halaman akan dimuat ulang...');
                setTimeout(() => window.location.reload(), 1200);
                return;
            }
            tampilkanError(body.message || 'Login gagal.');
            form.password.value = '';
            form.password.focus();
        } catch (err) {
            tampilkanError('Tidak dapat terhubung ke server.');
        } finally {
            btn.disabled = false;
        }
    });
})();
