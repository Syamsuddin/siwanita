<?php use App\Controllers\MasterController; ?>
<div id="master-page" class="page-content d-none">
    <div class="page-title">
        <h2><i class="bi bi-list-check me-2"></i>Master Data</h2>
        <p class="mb-0">Pilihan keperluan, yang dituju, pertanyaan survei, dan kop laporan. Entri tidak dihapus, cukup dinonaktifkan.</p>
    </div>

    <div class="row">
        <?php foreach (['keperluan' => 'Keperluan', 'tujuan' => 'Yang Dituju'] as $jenis => $judul): ?>
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title mb-0"><?= e($judul) ?></h5>
                        <button type="button" class="btn btn-sm btn-primary" data-action="master-baru" data-jenis="<?= e($jenis) ?>"><i class="bi bi-plus-lg"></i> Tambah</button>
                    </div>
                    <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>#</th><th>Nama</th><th>Status</th><th></th></tr></thead>
                            <tbody id="master-<?= e($jenis) ?>"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">Pertanyaan Survei IKM</h5>
                <button type="button" class="btn btn-sm btn-primary" data-action="master-baru" data-jenis="pertanyaan"><i class="bi bi-plus-lg"></i> Tambah</button>
            </div>
            <p class="small text-muted">Mengubah teks pertanyaan yang sudah punya jawaban akan mengubah arti data lama. Lebih aman: nonaktifkan pertanyaan lama, lalu tambah pertanyaan baru.</p>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>No</th><th>Pertanyaan</th><th>Skala</th><th>Status</th><th></th></tr></thead>
                    <tbody id="master-pertanyaan"></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Kop &amp; Penandatangan Laporan</h5>
            <form id="pengaturan-form" class="row g-3" novalidate>
                <?php foreach (MasterController::PENGATURAN as $kunci => $label): ?>
                <div class="col-md-6">
                    <label class="form-label small" for="set-<?= e($kunci) ?>"><?= e($label) ?></label>
                    <input type="text" class="form-control form-control-sm" id="set-<?= e($kunci) ?>" name="<?= e($kunci) ?>" maxlength="255">
                    <div class="invalid-feedback"></div>
                </div>
                <?php endforeach; ?>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>
</div>
