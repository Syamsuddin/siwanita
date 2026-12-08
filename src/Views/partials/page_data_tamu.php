<div id="data-tamu-page" class="page-content d-none">
    <div class="page-title">
        <h2><i class="bi bi-people me-2"></i>Data Tamu</h2>
        <p class="mb-0">Kelola data tamu dan status kunjungan</p>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="tamu-filter" class="mb-3" autocomplete="off">
                <?php view('partials/periode_filter', ['nama' => 'data-tamu', 'ekstra' => '
                    <div>
                        <label class="form-label" for="filter-status">Status</label>
                        <select class="form-select form-select-sm" id="filter-status" name="status">
                            <option value="">Semua status</option>
                            <option value="menunggu">Menunggu</option>
                            <option value="diterima">Diterima</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="flex-grow-1">
                        <label class="form-label" for="filter-q">Cari</label>
                        <input type="search" class="form-control form-control-sm" id="filter-q" name="q" placeholder="Nama, instansi, atau no HP">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Cari</button>
                    </div>']); ?>
            </form>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Nama</th>
                            <th>Instansi</th>
                            <th>Keperluan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="guests-table"></tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-muted" id="guests-info"></small>
                <nav><ul class="pagination pagination-sm mb-0" id="guests-pagination"></ul></nav>
            </div>
        </div>
    </div>
</div>
