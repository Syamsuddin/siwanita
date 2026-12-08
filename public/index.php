<?php
/**
 * Halaman utama. Session dicek di server: belum login -> landing page publik
 * (src/Views/landing.php) dengan modal login; sudah login -> kerangka aplikasi.
 * Menu dan halaman hanya dirender sesuai peran.
 * Semua data dimuat app.js lewat API JSON (api/...).
 */
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Auth;
use App\Controllers\MasterController;
use App\Controllers\StatistikController;
use App\Core\Csrf;
use App\Core\Http;

Http::pageHeaders();
Auth::startSession();

$user = Auth::user();
$set = MasterController::ambilPengaturan();

// Belum login: tampilkan landing page publik (statistik agregat + modal login).
if ($user === null) {
    view('landing', ['set' => $set, 'stat' => StatistikController::ringkasPublik()]);
    exit;
}

$role = $user['role'];
$bisaInput = in_array($role, ['admin', 'operator'], true);
$isAdmin = $role === 'admin';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($set['nama_aplikasi']) ?> - <?= e($set['kepanjangan']) ?> | <?= e($set['instansi_singkat']) ?></title>
    <link rel="icon" href="<?= e(asset('img/logo.jpg')) ?>">
    <link href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body data-role="<?= e($role) ?>" data-user-id="<?= (int) $user['id'] ?>" data-wajib-ganti="<?= $user['wajib_ganti_password'] ? '1' : '0' ?>">
    <div class="loading-spinner">
        <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Memuat...</span></div>
    </div>

    <div id="main-app">
        <div class="container-fluid">
            <div class="row">
                <?php view('partials/sidebar', compact('set', 'bisaInput', 'isAdmin')); ?>

                <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                    <button class="btn btn-primary d-md-none mt-3" data-action="toggle-sidebar">
                        <i class="bi bi-list"></i> Menu
                    </button>

                    <div class="app-header">
                        <div>
                            <h1><i class="bi bi-building me-2"></i><?= e($set['instansi_singkat']) ?></h1>
                            <p><?= e($set['motto']) ?></p>
                        </div>
                        <div class="user-info">
                            <div class="text-end">
                                <div id="user-name" class="fw-bold"><?= e($user['nama_lengkap']) ?></div>
                                <small id="user-role" class="text-white-50"><?= e($user['role_label']) ?></small>
                            </div>
                            <div class="user-avatar" id="user-avatar"><?= e(mb_strtoupper(mb_substr($user['nama_lengkap'], 0, 1))) ?></div>
                        </div>
                    </div>

                    <?php
                    view('partials/page_dashboard', compact('set'));
                    if ($bisaInput) {
                        view('partials/page_daftar_tamu');
                    }
                    view('partials/page_data_tamu');
                    view('partials/page_penilaian');
                    if ($isAdmin) {
                        view('partials/page_pengguna');
                        view('partials/page_master');
                    }
                    ?>

                    <div class="app-footer">
                        <p class="mb-0">Tahun <?= date('Y') ?>, Copyright <a href="#">@TIM BKPSDM</a></p>
                    </div>
                </main>
            </div>
        </div>
    </div>

    <?php view('partials/modals', compact('bisaInput', 'isAdmin')); ?>

    <div id="toast-area" class="toast-container position-fixed bottom-0 end-0 p-3"></div>

    <script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
    <script src="<?= e(asset('vendor/chartjs/chart.umd.js')) ?>"></script>
    <script src="<?= e(asset('js/api.js')) ?>"></script>
    <script src="<?= e(asset('js/charts.js')) ?>"></script>
    <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
