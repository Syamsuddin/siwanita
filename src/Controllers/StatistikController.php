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

    /** GET /api/statistik/ikm?awal=&akhir= */
    public function ikm(): void
    {
        Http::ok(StatistikIkm::hitung(Periode::fromQuery()));
    }
}
