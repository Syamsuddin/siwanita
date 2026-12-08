<?php /** Sidebar. Variabel: $set, $bisaInput, $isAdmin */ ?>
<nav class="col-md-3 col-lg-2 d-md-block sidebar" id="sidebar">
    <div class="position-sticky pt-3 pb-4">
        <div class="text-center mb-4">
            <img src="<?= e(asset('img/logo.jpg')) ?>" alt="Logo" class="img-fluid rounded-circle mb-3 sidebar-logo">
            <h4 class="text-white mb-0"><?= e($set['nama_aplikasi']) ?></h4>
            <small class="text-white-50"><?= e($set['kepanjangan']) ?></small>
            <div class="text-white-50 mt-1 sidebar-instansi"><?= e($set['instansi_singkat']) ?></div>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="#dashboard" data-page="dashboard"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
            </li>
            <?php if ($bisaInput): ?>
            <li class="nav-item">
                <a class="nav-link" href="#daftar-tamu" data-page="daftar-tamu"><i class="bi bi-person-plus me-2"></i>Daftar Tamu</a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link" href="#data-tamu" data-page="data-tamu"><i class="bi bi-people me-2"></i>Data Tamu</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#penilaian" data-page="penilaian"><i class="bi bi-bar-chart-line me-2"></i>Penilaian</a>
            </li>
            <?php if ($bisaInput): ?>
            <li class="nav-item">
                <a class="nav-link" href="#" data-action="import"><i class="bi bi-upload me-2"></i>Import CSV</a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link" href="#" data-action="export"><i class="bi bi-download me-2"></i>Export Data</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#" data-action="cetak"><i class="bi bi-printer me-2"></i>Cetak Laporan IKM</a>
            </li>

            <?php if ($isAdmin): ?>
            <li class="nav-section">Administrasi</li>
            <li class="nav-item">
                <a class="nav-link" href="#pengguna" data-page="pengguna"><i class="bi bi-person-gear me-2"></i>Pengguna</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#master" data-page="master"><i class="bi bi-list-check me-2"></i>Master Data</a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-danger" href="#" data-action="hapus-semua"><i class="bi bi-trash me-2"></i>Hapus Semua Data</a>
            </li>
            <?php endif; ?>

            <li class="nav-item mt-4">
                <a class="nav-link" href="#" data-action="ganti-password"><i class="bi bi-key me-2"></i>Ganti Password</a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-danger" href="#" data-action="logout"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
            </li>
        </ul>
    </div>
</nav>
