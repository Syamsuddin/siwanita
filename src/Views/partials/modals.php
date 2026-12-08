<?php /** Semua modal. Variabel: $bisaInput, $isAdmin */ ?>

<?php if ($bisaInput): ?>
<!-- Survey IKM: pertanyaan dirender app.js dari tabel `pertanyaan` -->
<div class="modal fade" id="surveyModal" tabindex="-1" aria-labelledby="surveyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="surveyModalLabel">Survey Indeks Kepuasan Masyarakat (IKM)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Responden: <strong id="survey-nama-tamu">-</strong></p>
                <form id="survey-form" novalidate>
                    <input type="hidden" name="tamu_id" id="survey-guest-id">
                    <div id="survey-questions"></div>
                    <div class="mb-3">
                        <label class="form-label" for="kritik-saran">Kritik dan Saran</label>
                        <textarea class="form-control" id="kritik-saran" name="kritik_saran" rows="3" maxlength="2000"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" data-action="survey-submit"><i class="bi bi-check-circle me-2"></i>Submit Survey</button>
            </div>
        </div>
    </div>
</div>

<!-- Import CSV -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importModalLabel">Import Data Tamu dari CSV</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="csv-file" class="form-label">Pilih File CSV</label>
                    <input type="file" class="form-control" id="csv-file" accept=".csv,text/csv">
                    <div class="form-text">
                        Format sama dengan hasil tombol <strong>Export</strong> (aplikasi lama maupun baru): pemisah titik koma, 35 kolom
                        NO;TANGGAL;NAMA;NO HP;INSTANSI;JABATAN;ALAMAT;YANG DITUJU;KEPERLUAN;KETERANGAN;STATUS;CATATAN;KOMITMEN_ANTI_SUAP;KOMITMEN_ANTI_SUAP_TANGGAL;Q1..Q16;SARAN;PENDIDIKAN;JENIS_KELAMIN;UMUR;IKM.
                        Format lama 32 kolom dan format sederhana 10 kolom juga diterima. Baris yang sama persis (nama + no HP + tanggal) otomatis dilewati.
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Contoh Format CSV:</label>
                    <div class="border rounded p-3 bg-light small"><code>NO;TANGGAL;NAMA;NO HP;INSTANSI;...;UMUR;IKM<br>1;18/12/2025 09:30:00;Erni Yulia;085246861600;Kec. Sungai Raya;Sekretaris;;Kepala BKPSDM;Konsultasi;;menunggu;;YA;18/12/2025 09:30:00;;;;;;;;;;;;;;;;;;S1;Perempuan;55;</code></div>
                </div>

                <div id="import-summary" class="alert alert-info d-none"></div>

                <div id="import-preview" class="mb-3 d-none">
                    <h6>Preview Data (5 baris pertama):</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr><th>Nama</th><th>Instansi</th><th>No HP</th><th>JK</th><th>Umur</th><th>Keperluan</th><th>Status</th><th>Survei</th></tr>
                            </thead>
                            <tbody id="preview-tbody"></tbody>
                        </table>
                    </div>
                </div>

                <div id="import-errors" class="alert alert-danger d-none">
                    <h6>Error:</h6>
                    <ul id="error-list" class="mb-0 small"></ul>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" data-action="import-simpan" id="import-btn" disabled><i class="bi bi-upload me-2"></i>Import Data</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Detail tamu -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailModalLabel">Detail Tamu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body"><dl class="row detail-list mb-0" id="detail-body"></dl></div>
        </div>
    </div>
</div>

<!-- Ganti password (wajib saat login pertama dengan password dari admin) -->
<div class="modal fade" id="passwordModal" tabindex="-1" aria-labelledby="passwordModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="password-form" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="passwordModalLabel"><i class="bi bi-key me-2"></i>Ganti Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="password-wajib" class="alert alert-warning d-none">Password Anda dibuat oleh admin. Silakan ganti dengan password pribadi sebelum melanjutkan.</div>
                    <div class="mb-3">
                        <label class="form-label" for="pw-lama">Password saat ini</label>
                        <input type="password" class="form-control" id="pw-lama" name="password_lama" autocomplete="current-password" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="pw-baru">Password baru</label>
                        <input type="password" class="form-control" id="pw-baru" name="password_baru" autocomplete="new-password" minlength="8" required>
                        <div class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label" for="pw-konfirmasi">Ulangi password baru</label>
                        <input type="password" class="form-control" id="pw-konfirmasi" name="konfirmasi" autocomplete="new-password" required>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-danger me-auto d-none" data-action="logout" id="password-logout">Logout</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="password-batal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Hapus semua data (admin, wajib ketik konfirmasi + password) -->
<div class="modal fade" id="hapusDataModal" tabindex="-1" aria-labelledby="hapusDataModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="hapus-form" novalidate>
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="hapusDataModalLabel"><i class="bi bi-exclamation-triangle me-2"></i>Konfirmasi Hapus Data</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="fw-bold">Anda akan menghapus seluruh data tamu dan survey IKM secara permanen.</p>
                    <ul class="mb-2">
                        <li>Data tamu yang akan dihapus: <strong id="hapus-jumlah-tamu">0</strong> orang</li>
                        <li>Data survey IKM yang akan dihapus: <strong id="hapus-jumlah-survey">0</strong> survey</li>
                    </ul>
                    <p class="text-danger"><i class="bi bi-info-circle me-1"></i>Tindakan ini tidak dapat dibatalkan dan tercatat di log aktivitas. Ekspor data terlebih dahulu bila masih dibutuhkan.</p>
                    <div class="mb-3">
                        <label class="form-label" for="hapus-konfirmasi">Ketik <code>HAPUS SEMUA</code></label>
                        <input type="text" class="form-control" id="hapus-konfirmasi" name="konfirmasi" autocomplete="off" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div>
                        <label class="form-label" for="hapus-password">Password Anda</label>
                        <input type="password" class="form-control" id="hapus-password" name="password" autocomplete="current-password" required>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-2"></i>Ya, Hapus Semua</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tambah / ubah akun -->
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="user-form" novalidate>
                <input type="hidden" name="id">
                <div class="modal-header">
                    <h5 class="modal-title" id="userModalLabel">Akun</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="u-nama">Nama Lengkap</label>
                        <input type="text" class="form-control" id="u-nama" name="nama_lengkap" maxlength="150" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="u-username">Username</label>
                        <input type="text" class="form-control" id="u-username" name="username" maxlength="50" autocapitalize="none" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="u-email">Email</label>
                        <input type="email" class="form-control" id="u-email" name="email" maxlength="150">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="row">
                        <div class="col-7 mb-3">
                            <label class="form-label" for="u-role">Peran</label>
                            <select class="form-select" id="u-role" name="role" required>
                                <option value="operator">Operator</option>
                                <option value="pimpinan">Pimpinan</option>
                                <option value="admin">Administrator</option>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>
                        <div class="col-5 mb-3 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="u-aktif" name="aktif" checked>
                                <label class="form-check-label" for="u-aktif">Aktif</label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label" for="u-password" id="u-password-label">Password awal</label>
                        <input type="password" class="form-control" id="u-password" name="password" autocomplete="new-password">
                        <div class="form-text" id="u-password-help">Minimal 8 karakter, huruf dan angka. Pengguna wajib menggantinya saat login pertama.</div>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tambah / ubah master data -->
<div class="modal fade" id="masterModal" tabindex="-1" aria-labelledby="masterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="master-form" novalidate>
                <input type="hidden" name="id">
                <input type="hidden" name="jenis">
                <div class="modal-header">
                    <h5 class="modal-title" id="masterModalLabel">Master Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3" data-untuk="keperluan tujuan">
                        <label class="form-label" for="m-nama">Nama</label>
                        <input type="text" class="form-control" id="m-nama" name="nama" maxlength="150">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3" data-untuk="keperluan tujuan">
                        <label class="form-label" for="m-urutan">Urutan tampil</label>
                        <input type="number" class="form-control" id="m-urutan" name="urutan" min="0" max="9999">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3" data-untuk="pertanyaan">
                        <label class="form-label" for="m-nomor">Nomor</label>
                        <input type="number" class="form-control" id="m-nomor" name="nomor" min="1" max="255">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3" data-untuk="pertanyaan">
                        <label class="form-label" for="m-teks">Teks pertanyaan</label>
                        <textarea class="form-control" id="m-teks" name="teks" rows="2" maxlength="255"></textarea>
                        <div class="invalid-feedback"></div>
                        <div class="form-text text-warning-emphasis d-none" id="m-terkunci">
                            Pertanyaan ini sudah dijawab responden, jadi teks dan label jawabannya dikunci agar
                            laporan periode lalu tidak berubah. Untuk mengganti isinya, nonaktifkan pertanyaan ini
                            lalu tambahkan pertanyaan baru.
                        </div>
                    </div>
                    <div class="mb-3" data-untuk="pertanyaan">
                        <label class="form-label" for="m-skala">Label jawaban</label>
                        <select class="form-select" id="m-skala" name="skala">
                            <option value="setuju">Sangat tidak setuju ... Sangat setuju</option>
                            <option value="sesuai">Sangat tidak sesuai ... Sangat sesuai</option>
                        </select>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="m-aktif" name="aktif" checked>
                        <label class="form-check-label" for="m-aktif">Aktif (tampil di form)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
