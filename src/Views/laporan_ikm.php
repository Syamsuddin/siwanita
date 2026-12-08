<?php
/**
 * Template cetak Laporan IKM (A4), mengikuti tata letak laporan di
 * aplikasi lama. Variabel: $d (StatistikIkm::hitung), $set (pengaturan),
 * $periode, $tanggalTtd, $skala, $cetak.
 */
$kategori = $d['kategori']['label_laporan'] ?? '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan IKM - <?= e($set['instansi_singkat']) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/laporan.css')) ?>">
<script src="<?= e(asset('js/laporan.js')) ?>" defer></script>
</head>
<body<?= $cetak ? ' data-cetak="1"' : '' ?>>
    <div class="kop">
        <h1><?= e($set['pemda']) ?></h1>
        <h2><?= e($set['instansi']) ?></h2>
        <p><?= e($set['alamat']) ?></p>
    </div>
    <div class="kop-line"></div>

    <div class="judul">Laporan Indeks Kepuasan Masyarakat (IKM)</div>
    <div class="periode">Periode: <?= e($periode) ?></div>

<?php if ($d['responden'] === 0): ?>
    <p class="kosong">Belum ada data survei IKM pada periode ini.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th class="c-no">No</th>
                <th class="c-ind">Indikator Pelayanan</th>
                <th class="c-nil">Nilai</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($d['per_pertanyaan'] as $i => $q): ?>
            <tr>
                <td class="c-no"><?= $i + 1 ?></td>
                <td class="c-ind"><?= e($q['teks']) ?></td>
                <td class="c-nil"><?= number_format($q['rata'], 2, '.', '') ?></td>
            </tr>
        <?php endforeach; ?>
            <tr class="ikm-row">
                <td colspan="2" class="kanan">NILAI IKM (Indeks Kepuasan Masyarakat)</td>
                <td class="c-nil"><?= number_format($d['nilai_ikm'], 2, '.', '') ?></td>
            </tr>
        </tbody>
    </table>

    <table class="profil">
        <tbody>
            <tr>
                <td>Jenis Kelamin</td>
                <td>Laki-laki: <?= $d['gender']['L'] ?> orang &nbsp;|&nbsp; Perempuan: <?= $d['gender']['P'] ?> orang</td>
            </tr>
            <tr>
                <td>Rentang Umur</td>
                <td><?= implode(' &nbsp;|&nbsp; ', array_map(static fn ($k, $n) => e($k) . ': ' . (int) $n, array_keys($d['umur']), $d['umur'])) ?></td>
            </tr>
            <tr>
                <td>Pendidikan</td>
                <td><?= $d['pendidikan']
                    ? implode(' &nbsp;|&nbsp; ', array_map(static fn ($k, $n) => e($k) . ': ' . (int) $n, array_keys($d['pendidikan']), $d['pendidikan']))
                    : '-' ?></td>
            </tr>
        </tbody>
    </table>

    <div class="ringkas">
        <p>Kategori Kinerja: <strong><?= e($kategori) ?></strong><?= isset($d['kategori']['mutu']) ? ' (Mutu ' . e($d['kategori']['mutu']) . ')' : '' ?></p>
        <p>Jumlah Responden: <strong><?= (int) $d['responden'] ?> Orang</strong></p>
    </div>
<?php endif; ?>

    <div class="ket">
        <p><strong>Keterangan:</strong></p>
        <?php foreach ($skala as $s): ?>
        <p>* Nilai IKM <?= number_format($s['min'], 2, '.', '') ?> - <?= number_format($s['maks'], 2, '.', '') ?> : <?= e($s['label_laporan']) ?></p>
        <?php endforeach; ?>
    </div>

    <div class="ttd">
        <div><?= e($set['kota_ttd']) ?>, <?= e($tanggalTtd) ?></div>
        <div class="jabatan"><?= e($set['ttd_jabatan']) ?></div>
        <div class="nama"><?= e($set['ttd_nama']) ?></div>
        <div class="nip">NIP. <?= e($set['ttd_nip']) ?></div>
    </div>
</body>
</html>
