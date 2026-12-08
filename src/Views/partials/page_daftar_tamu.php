<?php use App\Controllers\TamuController; ?>
<div id="daftar-tamu-page" class="page-content d-none">
    <div class="page-title">
        <h2><i class="bi bi-person-plus me-2"></i>Daftar Tamu</h2>
        <p class="mb-0">Input data tamu yang berkunjung</p>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="guest-form" novalidate>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="f-nama">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="f-nama" name="nama_lengkap" maxlength="150" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="f-instansi">Instansi <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="f-instansi" name="instansi" maxlength="150" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="f-jabatan">Jabatan</label>
                        <input type="text" class="form-control" id="f-jabatan" name="jabatan" maxlength="100">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="f-nohp">No HP <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" id="f-nohp" name="no_hp" maxlength="20" inputmode="tel" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="f-jk">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select class="form-select" id="f-jk" name="jenis_kelamin" required>
                            <option value="">Pilih</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="f-umur">Umur <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="f-umur" name="umur" min="1" max="120" required>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="f-pendidikan">Pendidikan <span class="text-danger">*</span></label>
                        <select class="form-select" id="f-pendidikan" name="pendidikan" required>
                            <option value="">Pilih</option>
                            <?php foreach (TamuController::PENDIDIKAN as $p): ?>
                            <option value="<?= e($p) ?>"><?= e($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="f-keperluan">Keperluan <span class="text-danger">*</span></label>
                        <select class="form-select" id="f-keperluan" name="keperluan_id" required>
                            <option value="">Pilih Keperluan</option>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="f-tujuan">Yang Dituju <span class="text-danger">*</span></label>
                        <select class="form-select" id="f-tujuan" name="tujuan_id" required>
                            <option value="">Pilih Tujuan</option>
                        </select>
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="f-keterangan">Keterangan Tambahan</label>
                        <textarea class="form-control" id="f-keterangan" name="keterangan" rows="2" maxlength="1000" placeholder="Isi jika memilih 'Lainnya' atau ada keterangan tambahan"></textarea>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>

                <!-- Komitmen Anti-Suap & Gratifikasi -->
                <div id="commitment-banner" class="commitment-banner">
                    <div class="commitment-icon"><i class="bi bi-shield-lock-fill"></i></div>
                    <div class="commitment-body">
                        <div class="commitment-title">Komitmen Anti-Suap dan Gratifikasi</div>
                        <p class="commitment-text mb-0">
                            <strong><?= e(TamuController::TEKS_KOMITMEN) ?></strong><br>
                            <small class="text-muted">Dengan mencentang kotak ini, tamu menyatakan komitmen untuk tidak memberikan suap atau gratifikasi dalam bentuk apapun kepada petugas BKPSDM Hulu Sungai Selatan, sesuai dengan prinsip Zona Integritas dan Wilayah Bebas dari Korupsi (WBK).</small>
                        </p>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="komitmen-anti-suap" name="komitmen_anti_suap" value="1" required>
                            <label class="form-check-label" for="komitmen-anti-suap">Saya menyetujui dan berkomitmen pada pernyataan di atas</label>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
