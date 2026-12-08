<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\Ikm;
use App\Services\Periode;
use App\Services\StatistikIkm;

/**
 * Pengganti cetakLaporanIKM(). Laporan A4 dirender server dari template
 * src/Views/laporan_ikm.php, lalu dibuka di iframe dan dicetak browser
 * ("Save as PDF" untuk menyimpan).
 *
 * Dipanggil dari public/laporan.php?awal=&akhir=[&cetak=1]
 */
final class LaporanController
{
    public function ikm(): void
    {
        $periode = Periode::fromQuery();
        $data = StatistikIkm::hitung($periode, 0);
        $set = MasterController::ambilPengaturan();

        // Teks periode: dari filter, atau rentang tanggal survei bila "semua waktu".
        $awal = $periode->awal ?? ($data['rentang']['pertama'] ? substr($data['rentang']['pertama'], 0, 10) : null);
        $akhir = $periode->akhir ?? ($data['rentang']['terakhir'] ? substr($data['rentang']['terakhir'], 0, 10) : null);
        $teksPeriode = '-';
        if ($awal && $akhir) {
            $teksPeriode = $awal === $akhir
                ? Periode::tglPanjang(new \DateTimeImmutable($awal))
                : Periode::tglPendek(new \DateTimeImmutable($awal)) . ' s/d ' . Periode::tglPendek(new \DateTimeImmutable($akhir));
        }

        view('laporan_ikm', [
            'd'           => $data,
            'set'         => $set,
            'periode'     => $teksPeriode,
            'tanggalTtd'  => Periode::tglPanjang(new \DateTimeImmutable()),
            'skala'       => Ikm::skala(),
            'cetak'       => ($_GET['cetak'] ?? '') === '1',
        ]);
    }
}
