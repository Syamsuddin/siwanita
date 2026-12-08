<?php
/**
 * Landing page publik (belum login). Variabel: $set (pengaturan), $stat
 * (StatistikController::ringkasPublik, hanya angka agregat).
 * Login lewat modal (#loginModal) yang dikirim login.js ke POST api/login.
 * Alamat index.php#login membuka modal otomatis; login.php tetap ada sebagai
 * halaman cadangan.
 */
use App\Core\Csrf;

$angka = static fn (int $n): string => number_format($n, 0, ',', '.');
$ikm = $stat['ikm'];
$kat = $ikm['kategori'];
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
<body class="landing">
    <nav class="landing-nav">
        <div class="container d-flex align-items-center justify-content-between">
            <a class="landing-brand" href="./">
                <img src="<?= e(asset('img/logo.jpg')) ?>" alt="Logo">
                <span>
                    <strong><?= e($set['nama_aplikasi']) ?></strong>
                    <small><?= e($set['instansi_singkat']) ?></small>
                </span>
            </a>
            <button type="button" class="btn btn-light btn-masuk" data-bs-toggle="modal" data-bs-target="#loginModal">
                <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
            </button>
        </div>
    </nav>

    <main class="container landing-main">
        <section class="landing-hero text-center text-white">
            <img src="<?= e(asset('img/logo.jpg')) ?>" alt="" class="landing-hero-logo">
            <h1><?= e($set['nama_aplikasi']) ?></h1>
            <p class="lead mb-1"><?= e($set['kepanjangan']) ?></p>
            <p class="landing-instansi"><?= e($set['instansi_singkat']) ?></p>
            <?php if (!empty($set['motto'])): ?>
            <p class="landing-motto"><i class="bi bi-shield-check me-1"></i><?= e($set['motto']) ?></p>
            <?php endif; ?>
        </section>

        <section aria-labelledby="judul-statistik">
            <div class="d-flex flex-wrap align-items-end justify-content-between mb-3 text-white">
                <h2 id="judul-statistik" class="h5 mb-0"><i class="bi bi-bar-chart-line me-2"></i>Statistik Layanan Tamu</h2>
                <small class="text-white-50">Diperbarui <?= e(date('d/m/Y H:i')) ?></small>
            </div>

            <div class="row">
                <div class="col-sm-6 col-lg-3 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <h6 class="card-title">Total Tamu</h6>
                            <h2 class="mb-0"><?= $angka($stat['total']) ?></h2>
                            <small><i class="bi bi-people"></i> Keseluruhan</small>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3 mb-3">
                    <div class="card stat-card v-menunggu h-100">
                        <div class="card-body">
                            <h6 class="card-title">Menunggu</h6>
                            <h2 class="mb-0"><?= $angka($stat['menunggu']) ?></h2>
                            <small><i class="bi bi-clock"></i> Proses</small>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3 mb-3">
                    <div class="card stat-card v-diterima h-100">
                        <div class="card-body">
                            <h6 class="card-title">Diterima</h6>
                            <h2 class="mb-0"><?= $angka($stat['diterima']) ?></h2>
                            <small><i class="bi bi-check-circle"></i> Dilayani</small>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3 mb-3">
                    <div class="card stat-card v-selesai h-100">
                        <div class="card-body">
                            <h6 class="card-title">Selesai</h6>
                            <h2 class="mb-0"><?= $angka($stat['selesai']) ?></h2>
                            <small><i class="bi bi-check2-all"></i> Selesai</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="card landing-info h-100">
                        <div class="card-body">
                            <i class="bi bi-calendar-day landing-info-ikon"></i>
                            <div>
                                <div class="landing-info-label">Tamu Hari Ini</div>
                                <div class="landing-info-angka"><?= $angka($stat['hari_ini']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card landing-info h-100">
                        <div class="card-body">
                            <i class="bi bi-calendar3 landing-info-ikon"></i>
                            <div>
                                <div class="landing-info-label">Tamu Bulan Ini</div>
                                <div class="landing-info-angka"><?= $angka($stat['bulan_ini']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <div class="card landing-info h-100">
                        <div class="card-body">
                            <i class="bi bi-star-half landing-info-ikon"></i>
                            <div>
                                <div class="landing-info-label">IKM Tahun <?= e($ikm['tahun']) ?></div>
                                <?php if ($ikm['responden'] > 0 && $kat): ?>
                                <div class="landing-info-angka">
                                    <?= e(number_format($ikm['nilai'], 2, ',', '.')) ?>
                                    <span class="badge landing-mutu <?= e($kat['css']) ?>"><?= e($kat['mutu']) ?> · <?= e($kat['label']) ?></span>
                                </div>
                                <small class="text-muted"><?= $angka($ikm['responden']) ?> responden survei</small>
                                <?php else: ?>
                                <div class="landing-info-angka">&ndash;</div>
                                <small class="text-muted">Belum ada survei tahun ini</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="landing-cta text-center">
            <p class="text-white-50 mb-3">Petugas dan pimpinan silakan masuk untuk mengelola buku tamu dan melihat laporan IKM.</p>
            <button type="button" class="btn btn-primary btn-lg px-4" data-bs-toggle="modal" data-bs-target="#loginModal">
                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Aplikasi
            </button>
        </section>
    </main>

    <footer class="landing-footer text-center">
        Tahun <?= date('Y') ?>, Copyright @TIM BKPSDM
    </footer>

    <!-- Modal login -->
    <div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content login-card login-modal">
                <button type="button" class="btn-close login-modal-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                <div class="login-logo">
                    <img src="<?= e(asset('img/logo.jpg')) ?>" alt="Logo">
                    <h3 class="login-title" id="loginModalLabel">Masuk <?= e($set['nama_aplikasi']) ?></h3>
                    <p class="login-subtitle mb-0"><?= e($set['kepanjangan']) ?></p>
                </div>
                <?php view('partials/form_login'); ?>
                <div class="mt-4 text-center">
                    <small class="text-muted">Belum punya akun? Hubungi admin <?= e($set['instansi_singkat']) ?>.</small>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
    <script src="<?= e(asset('js/login.js')) ?>"></script>
</body>
</html>
