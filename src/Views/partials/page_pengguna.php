<div id="pengguna-page" class="page-content d-none">
    <div class="page-title">
        <h2><i class="bi bi-person-gear me-2"></i>Pengguna</h2>
        <p class="mb-0">Kelola akun petugas. Tidak ada pendaftaran mandiri: akun hanya dibuat oleh admin.</p>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">Daftar Akun</h5>
                <button type="button" class="btn btn-sm btn-primary" data-action="user-baru"><i class="bi bi-person-plus me-1"></i>Tambah Akun</button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th>Login terakhir</th><th>Aksi</th></tr>
                    </thead>
                    <tbody id="users-table"></tbody>
                </table>
            </div>
            <small class="text-muted">
                <strong>Admin</strong>: semua menu, pengguna, master data.
                <strong>Operator</strong>: input tamu, ubah status, isi survei, import/export.
                <strong>Pimpinan</strong>: hanya melihat dashboard, data tamu, penilaian, dan laporan.
            </small>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">Log Aktivitas</h5>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-action="audit-muat"><i class="bi bi-arrow-clockwise"></i></button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead>
                    <tbody id="audit-table"></tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-action="audit-prev">&laquo; Lebih baru</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-action="audit-next">Lebih lama &raquo;</button>
            </div>
        </div>
    </div>
</div>
