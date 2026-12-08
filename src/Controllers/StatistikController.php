<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Http;
use App\Database;
use App\Services\Periode;
use App\Services\StatistikIkm;

/** Pengganti updateDashboard / updateAssessment. Agregasi dikerjakan MySQL. */
final class StatistikController
{
    /** GET /api/statistik/dashboard?awal=&akhir= */
    public function dashboard(): void
    {
        $periode = Periode::fromQuery();
        [$w, $p] = $periode->where('t.tanggal');

        $status = ['menunggu' => 0, 'diterima' => 0, 'selesai' => 0];
        foreach (Database::all("SELECT t.status, COUNT(*) AS n FROM tamu t WHERE 1=1 {$w} GROUP BY t.status", $p) as $r) {
            $status[$r['status']] = (int) $r['n'];
        }

        $terbaru = Database::all(
            "SELECT t.id, t.tanggal, t.nama_lengkap, t.instansi, t.status, k.nama AS keperluan
               FROM tamu t JOIN ref_keperluan k ON k.id = t.keperluan_id
              WHERE 1=1 {$w}
           ORDER BY t.tanggal DESC, t.id DESC LIMIT 5",
            $p
        );

        Http::ok([
            'periode'      => $periode->toArray(),
            'total'        => array_sum($status),
            'status'       => $status,
            'terbaru'      => $terbaru,
            // Jumlah keseluruhan (tanpa filter), dipakai modal Hapus Semua Data.
            'total_semua'  => (int) Database::value('SELECT COUNT(*) FROM tamu'),
            'survei_semua' => (int) Database::value('SELECT COUNT(*) FROM survei'),
        ]);
    }

    /**
     * Ringkasan untuk landing page publik (belum login). HANYA angka agregat:
     * tidak ada nama, instansi, nomor HP, atau komentar tamu.
     */
    public static function ringkasPublik(): array
    {
        $hariIni = new \DateTimeImmutable('today');
        $besok = $hariIni->modify('+1 day')->format('Y-m-d 00:00:00');
        $awalBulan = $hariIni->modify('first day of this month')->format('Y-m-d 00:00:00');

        $r = Database::one(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'menunggu'), 0) AS menunggu,
                    COALESCE(SUM(status = 'diterima'), 0) AS diterima,
                    COALESCE(SUM(status = 'selesai'), 0)  AS selesai,
                    COALESCE(SUM(tanggal >= ? AND tanggal < ?), 0) AS hari_ini,
                    COALESCE(SUM(tanggal >= ? AND tanggal < ?), 0) AS bulan_ini
               FROM tamu",
            [$hariIni->format('Y-m-d 00:00:00'), $besok, $awalBulan, $besok]
        ) ?? [];

        $tahun = $hariIni->format('Y');
        $ikm = StatistikIkm::hitung(new Periode("{$tahun}-01-01", "{$tahun}-12-31"), 0);

        return [
            'total'     => (int) ($r['total'] ?? 0),
            'menunggu'  => (int) ($r['menunggu'] ?? 0),
            'diterima'  => (int) ($r['diterima'] ?? 0),
            'selesai'   => (int) ($r['selesai'] ?? 0),
            'hari_ini'  => (int) ($r['hari_ini'] ?? 0),
            'bulan_ini' => (int) ($r['bulan_ini'] ?? 0),
            'ikm'       => [
                'tahun'     => $tahun,
                'responden' => $ikm['responden'],
                'nilai'     => $ikm['nilai_ikm'],
                'kategori'  => $ikm['kategori'],
            ],
        ];
    }

    /** GET /api/statistik/ikm?awal=&akhir= */
    public function ikm(): void
    {
        Http::ok(StatistikIkm::hitung(Periode::fromQuery()));
    }
}
