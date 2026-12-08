// Login: kirim kredensial ke POST api/login, lalu masuk ke aplikasi.
// Dipakai modal login di landing page (index.php) dan halaman login.php.
(function () {
    'use strict';

    const form = document.getElementById('login-form');
    if (!form) return;
    const btn = document.getElementById('login-btn');
    const spinner = btn.querySelector('.spinner-border');
    const box = document.getElementById('login-error');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const modalEl = document.getElementById('loginModal');

    function tampilkanError(pesan) {
        box.textContent = pesan;
        box.classList.remove('d-none');
    }

    function sibuk(ya) {
        btn.disabled = ya;
        if (spinner) spinner.classList.toggle('d-none', !ya);
    }

    // Tampilkan / sembunyikan password
    const toggle = document.getElementById('toggle-password');
    if (toggle) {
        toggle.addEventListener('click', function () {
            const terlihat = form.password.type === 'text';
            form.password.type = terlihat ? 'password' : 'text';
            const label = terlihat ? 'Tampilkan password' : 'Sembunyikan password';
            toggle.setAttribute('aria-label', label);
            toggle.title = label;
            toggle.querySelector('i').className = terlihat ? 'bi bi-eye' : 'bi bi-eye-slash';
            form.password.focus();
        });
    }

    // Peringatan Caps Lock
    const caps = document.getElementById('capslock-warning');
    if (caps) {
        ['keydown', 'keyup'].forEach(function (ev) {
            form.password.addEventListener(ev, function (e) {
                if (e.getModifierState) caps.classList.toggle('d-none', !e.getModifierState('CapsLock'));
            });
        });
    }

    if (modalEl && window.bootstrap) {
        // Modal: fokus ke username saat terbuka; buka otomatis bila alamat berakhiran #login
        modalEl.addEventListener('shown.bs.modal', function () { form.username.focus(); });
        modalEl.addEventListener('hidden.bs.modal', function () {
            box.classList.add('d-none');
            if (window.location.hash === '#login') history.replaceState(null, '', window.location.pathname + window.location.search);
        });
        const bukaBilaHash = function () {
            if (window.location.hash === '#login') bootstrap.Modal.getOrCreateInstance(modalEl).show();
        };
        window.addEventListener('hashchange', bukaBilaHash);
        bukaBilaHash();
    } else {
        form.username.focus();
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        box.classList.add('d-none');

        const username = form.username.value.trim();
        const password = form.password.value;
        if (!username || !password) {
            tampilkanError('Username dan password wajib diisi.');
            (username ? form.password : form.username).focus();
            return;
        }

        sibuk(true);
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
            sibuk(false);
        }
    });
})();
