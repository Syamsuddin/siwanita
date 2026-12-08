<?php use App\Services\Ikm; ?>
<div id="penilaian-page" class="page-content d-none">
    <div class="page-title">
        <h2><i class="bi bi-bar-chart-line me-2"></i>Penilaian &amp; Analisis</h2>
        <p class="mb-0">Hasil survey Indeks Kepuasan Masyarakat</p>
    </div>

    <div class="card mb-4">
        <div class="card-body py-2">
            <?php view('partials/periode_filter', ['nama' => 'penilaian', 'ekstra' => '
                <div class="ms-auto">
                    <button type="button" class="btn btn-sm btn-primary" data-action="cetak"><i class="bi bi-printer me-1"></i>Cetak Laporan IKM</button>
                </div>']); ?>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Nilai IKM</h5>
                    <h1 class="text-primary mb-0" id="ikm-value">0</h1>
                    <small>Indeks Kepuasan Masyarakat</small>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Total Responden</h5>
                    <h1 class="text-success mb-0" id="total-responden">0</h1>
                    <small>Sudah Mengisi Survey</small>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h5 class="card-title">Kategori</h5>
                    <h3 class="mb-0" id="ikm-category">-</h3>
                    <small>Hasil Penilaian</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Skala Penilaian IKM</h5>
            <div class="row">
                <?php foreach (Ikm::skala() as $s): ?>
                <div class="col-md-3 text-center mb-2 mb-md-0">
                    <div class="p-3 border rounded <?= e($s['css']) ?>">
                        <strong><?= e($s['label']) ?></strong> <small>(<?= e($s['mutu']) ?>)</small><br>
                        <small><?= number_format($s['min'], 2, '.', '') ?> - <?= number_format($s['maks'], 2, '.', '') ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card"><div class="card-body">
                <h5 class="card-title">Distribusi Jenis Kelamin</h5>
                <div class="chart-container"><canvas id="genderChart"></canvas></div>
            </div></div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card"><div class="card-body">
                <h5 class="card-title">Rentang Umur</h5>
                <div class="chart-container"><canvas id="ageChart"></canvas></div>
            </div></div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card"><div class="card-body">
                <h5 class="card-title">Statistik Pendidikan</h5>
                <div class="chart-container"><canvas id="educationChart"></canvas></div>
            </div></div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card"><div class="card-body">
                <h5 class="card-title">Analisis Pertanyaan</h5>
                <div class="chart-container"><canvas id="questionChart"></canvas></div>
            </div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Kritik dan Saran</h5>
            <div id="comments-section"></div>
        </div>
    </div>
</div>
