<?php /** Form login bersama: dipakai modal di landing page dan login.php. Ditangani login.js. */ ?>
<div id="login-error" class="alert alert-danger d-none" role="alert"></div>

<form id="login-form" novalidate>
    <div class="form-floating mb-3">
        <input type="text" class="form-control" id="username" name="username" placeholder="Username" autocomplete="username" autocapitalize="none" required>
        <label for="username">Username</label>
    </div>
    <div class="input-group mb-3">
        <div class="form-floating">
            <input type="password" class="form-control" id="password" name="password" placeholder="Password" autocomplete="current-password" required>
            <label for="password">Password</label>
        </div>
        <button type="button" class="btn btn-outline-secondary" id="toggle-password" aria-label="Tampilkan password" title="Tampilkan password">
            <i class="bi bi-eye"></i>
        </button>
    </div>
    <div id="capslock-warning" class="form-text text-warning d-none mb-2"><i class="bi bi-exclamation-triangle me-1"></i>Caps Lock aktif</div>
    <button type="submit" class="btn btn-primary btn-login" id="login-btn">
        <span class="spinner-border spinner-border-sm me-2 d-none" aria-hidden="true"></span>
        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
    </button>
</form>
