<?php
/**
 * Halaman login. Form dikirim lewat fetch ke POST api/login (login.js).
 * Tidak ada lagi tombol "Daftar Akun Baru" dan teks password bawaan:
 * akun dibuat admin dari menu Pengguna.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Auth;
use App\Controllers\MasterController;
use App\Core\Csrf;
use App\Core\Http;

Http::pageHeaders();
Auth::startSession();

if (Auth::check()) {
    header('Location: index.php');
    exit;
}

try {
    $set = MasterController::ambilPengaturan();
} catch (\Throwable $e) {
    error_log('[login] ' . $e->getMessage());
    $set = ['nama_aplikasi' => 'SIWANITA', 'kepanjangan' => 'Sistem Wawasan Informasi Tamu', 'instansi_singkat' => ''];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title>Login - <?= e($set['nama_aplikasi']) ?></title>
    <link rel="icon" href="<?= e(asset('img/logo.jpg')) ?>">
    <link href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body>
    <div id="login-page" class="login-container">
        <div class="login-card">
            <div class="login-logo">
                <img src="<?= e(asset('img/logo.jpg')) ?>" alt="Logo">
                <h3 class="login-title"><?= e($set['nama_aplikasi']) ?></h3>
                <p class="login-subtitle"><?= e($set['kepanjangan']) ?></p>
            </div>

            <div id="login-error" class="alert alert-danger d-none" role="alert"></div>

            <form id="login-form" novalidate>
                <div class="form-floating mb-3">
                    <input type="text" class="form-control" id="username" name="username" placeholder="Username" autocomplete="username" autocapitalize="none" required autofocus>
                    <label for="username">Username</label>
                </div>
                <div class="form-floating mb-3">
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" autocomplete="current-password" required>
                    <label for="password">Password</label>
                </div>
                <button type="submit" class="btn btn-primary btn-login" id="login-btn">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                </button>
            </form>

            <div class="mt-4 text-center">
                <small class="text-muted">Belum punya akun? Hubungi admin <?= e($set['instansi_singkat']) ?>.</small>
            </div>
        </div>
    </div>

    <script src="<?= e(asset('js/login.js')) ?>"></script>
</body>
</html>
