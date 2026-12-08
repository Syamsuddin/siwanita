<?php
/**
 * Filter periode per bulan yang dipakai ulang di beberapa halaman.
 * Variabel: $nama (dashboard|data-tamu|penilaian), $ekstra (HTML tambahan, opsional)
 * Nilai opsi 'YYYY-MM'; app.js mengubahnya menjadi ?awal=&akhir= (awal-akhir bulan).
 */
use App\Services\Periode;
?>
<div class="periode-bar d-flex flex-wrap gap-2 align-items-end" data-periode="<?= e($nama) ?>">
    <div>
        <label class="form-label">Periode</label>
        <select class="form-select form-select-sm" data-role="bulan">
            <option value="">Semua waktu</option>
            <?php foreach (Periode::daftarBulan() as $b): ?>
                <option value="<?= e($b['value']) ?>"><?= e($b['label']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?= $ekstra ?? '' ?>
</div>
