<?php
/**
 * Filter periode yang dipakai ulang di beberapa halaman.
 * Variabel: $nama (dashboard|data-tamu|penilaian), $ekstra (HTML tambahan, opsional)
 */
?>
<div class="periode-bar d-flex flex-wrap gap-2 align-items-end" data-periode="<?= e($nama) ?>">
    <div>
        <label class="form-label">Periode</label>
        <select class="form-select form-select-sm" data-role="preset">
            <option value="semua">Semua waktu</option>
            <option value="hari">Hari ini</option>
            <option value="bulan">Bulan ini</option>
            <option value="triwulan">Triwulan ini</option>
            <option value="tahun">Tahun ini</option>
            <option value="custom">Rentang tanggal...</option>
        </select>
    </div>
    <div class="d-none" data-role="rentang">
        <label class="form-label">Dari</label>
        <input type="date" class="form-control form-control-sm" data-role="awal">
    </div>
    <div class="d-none" data-role="rentang">
        <label class="form-label">Sampai</label>
        <input type="date" class="form-control form-control-sm" data-role="akhir">
    </div>
    <?= $ekstra ?? '' ?>
</div>
