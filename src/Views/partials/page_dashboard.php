<div id="dashboard-page" class="page-content">
    <div class="page-title">
        <h2><i class="bi bi-speedometer2 me-2"></i>Dashboard</h2>
        <p class="mb-0">Selamat datang di <?= e($set['nama_aplikasi']) ?> - <?= e($set['kepanjangan']) ?></p>
    </div>

    <div class="card mb-4">
        <div class="card-body py-2">
            <?php view('partials/periode_filter', ['nama' => 'dashboard']); ?>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <h6 class="card-title">Total Tamu</h6>
                    <h2 class="mb-0" id="total-tamu">0</h2>
                    <small><i class="bi bi-people"></i> Keseluruhan</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card v-menunggu">
                <div class="card-body">
                    <h6 class="card-title">Menunggu</h6>
                    <h2 class="mb-0" id="tamu-menunggu">0</h2>
                    <small><i class="bi bi-clock"></i> Proses</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card v-diterima">
                <div class="card-body">
                    <h6 class="card-title">Diterima</h6>
                    <h2 class="mb-0" id="tamu-diterima">0</h2>
                    <small><i class="bi bi-check-circle"></i> Dilayani</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card v-selesai">
                <div class="card-body">
                    <h6 class="card-title">Selesai</h6>
                    <h2 class="mb-0" id="tamu-selesai">0</h2>
                    <small><i class="bi bi-check2-all"></i> Selesai</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Grafik Status Tamu</h5>
                    <div class="chart-container"><canvas id="statusChart"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Tamu Terbaru</h5>
                    <div id="recent-guests" class="mt-3"></div>
                </div>
            </div>
        </div>
    </div>
</div>
