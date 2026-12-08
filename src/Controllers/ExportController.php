<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Http;
use App\Core\HttpException;
use App\Database;
use App\Services\Audit;
use App\Services\CsvTamu;
use App\Services\Periode;

/** Pengganti exportData(). Format CSV identik dengan versi lama (35 kolom). */
final class ExportController
{
    /** GET /api/export?awal=&akhir=&status= */
    public function csv(): void
    {
        $periode = Periode::fromQuery();
        [$where, $params] = $periode->where('t.tanggal');
        $status = Http::query('status', '');
        if ($status !== '') {
            if (!in_array($status, TamuController::STATUS, true)) {
                throw HttpException::badRequest('Status tidak valid.');
            }
            $where .= ' AND t.status = ?';
            $params[] = $status;
        }

        $tamu = Database::all(
            "SELECT t.*, k.nama AS keperluan, j.nama AS tujuan, s.id AS survei_id, s.kritik_saran, s.nilai_ikm
               FROM tamu t
               JOIN ref_keperluan k ON k.id = t.keperluan_id
               JOIN ref_tujuan j    ON j.id = t.tujuan_id
          LEFT JOIN survei s        ON s.tamu_id = t.id
              WHERE 1=1 {$where}
           ORDER BY t.tanggal, t.id",
            $params
        );

        // Jawaban survei, dipetakan ke nomor pertanyaan (Q1..Q16)
        $jawaban = [];
        $ids = array_values(array_filter(array_column($tamu, 'survei_id')));
        foreach (array_chunk($ids, 1000) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            foreach (Database::all("SELECT j.survei_id, q.nomor, j.nilai FROM survei_jawaban j JOIN pertanyaan q ON q.id = j.pertanyaan_id WHERE j.survei_id IN ({$in})", $chunk) as $r) {
                $jawaban[$r['survei_id']][(int) $r['nomor']] = (int) $r['nilai'];
            }
        }

        Audit::log('export', ['jumlah' => count($tamu)] + $periode->toArray() + ['status' => $status ?: null]);

        $nama = 'data_tamu_bkpsdm_' . date('Ymd') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nama . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        CsvTamu::tulis($out, $tamu, $jawaban);
        fclose($out);
        exit;
    }
}
