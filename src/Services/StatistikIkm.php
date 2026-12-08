<?php
declare(strict_types=1);

namespace App\Services;

use App\Controllers\TamuController;
use App\Database;

/**
 * Agregasi IKM lewat SQL GROUP BY. Dipakai halaman Penilaian (API)
 * dan template cetak Laporan IKM, jadi angkanya selalu sama.
 * Periode disaring berdasarkan tanggal survei diisi.
 */
final class StatistikIkm
{
    public const RENTANG_UMUR = ['17-25', '26-35', '36-45', '46-55', '56+'];

    public static function hitung(Periode $periode, int $batasKomentar = 100): array
    {
        [$w, $p] = $periode->where('s.created_at');

        $ringkas = Database::one(
            "SELECT COUNT(*) AS responden, MIN(s.created_at) AS pertama, MAX(s.created_at) AS terakhir
               FROM survei s WHERE 1=1 {$w}",
            $p
        );
        $responden = (int) $ringkas['responden'];

        // Rata-rata per pertanyaan (NRR per unsur). Pertanyaan nonaktif tetap
        // tampil bila punya jawaban pada periode ini.
        $perPertanyaan = Database::all(
            "SELECT q.id, q.nomor, q.teks, q.aktif, a.jumlah, COALESCE(a.n, 0) AS n
               FROM pertanyaan q
          LEFT JOIN (SELECT j.pertanyaan_id, SUM(j.nilai) AS jumlah, COUNT(*) AS n
                       FROM survei_jawaban j JOIN survei s ON s.id = j.survei_id
                      WHERE 1=1 {$w}
                   GROUP BY j.pertanyaan_id) a ON a.pertanyaan_id = q.id
              WHERE q.aktif = 1 OR a.n > 0
           ORDER BY q.nomor, q.id",
            $p
        );
        // NRR mentah (tanpa pembulatan) dipakai menghitung IKM; pembulatan 2
        // desimal hanya untuk tampilan. Membulatkan NRR per unsur lebih dulu
        // bisa menggeser IKM hingga ±0,125 dan mengubah kategori di batasnya.
        $nrrMentah = [];
        foreach ($perPertanyaan as &$r) {
            $r['id'] = (int) $r['id'];
            $r['nomor'] = (int) $r['nomor'];
            $r['aktif'] = (bool) $r['aktif'];
            $r['n'] = (int) $r['n'];
            // SUM/COUNT dibagi di PHP: AVG() MySQL sudah membulatkan ke 4 desimal.
            $rata = $r['n'] > 0 ? (float) $r['jumlah'] / $r['n'] : 0.0;
            $nrrMentah[] = $rata;
            $r['rata'] = round($rata, 2);
            unset($r['jumlah']);
        }
        unset($r);

        $nilaiIkm = $responden ? Ikm::dariNrr($nrrMentah) : 0.0;

        // Profil responden (tamu yang sudah mengisi survei)
        $gender = ['L' => 0, 'P' => 0];
        foreach (Database::all("SELECT t.jenis_kelamin AS k, COUNT(*) AS n FROM survei s JOIN tamu t ON t.id = s.tamu_id WHERE 1=1 {$w} GROUP BY t.jenis_kelamin", $p) as $r) {
            $gender[$r['k']] = (int) $r['n'];
        }

        $umur = array_fill_keys(self::RENTANG_UMUR, 0);
        $sqlUmur = "SELECT CASE WHEN t.umur <= 25 THEN '17-25' WHEN t.umur <= 35 THEN '26-35'
                                WHEN t.umur <= 45 THEN '36-45' WHEN t.umur <= 55 THEN '46-55' ELSE '56+' END AS g,
                           COUNT(*) AS n
                      FROM survei s JOIN tamu t ON t.id = s.tamu_id WHERE 1=1 {$w} GROUP BY g";
        foreach (Database::all($sqlUmur, $p) as $r) {
            $umur[$r['g']] = (int) $r['n'];
        }

        $pendidikan = [];
        $rows = Database::all("SELECT t.pendidikan AS k, COUNT(*) AS n FROM survei s JOIN tamu t ON t.id = s.tamu_id WHERE 1=1 {$w} GROUP BY t.pendidikan", $p);
        $map = array_column($rows, 'n', 'k');
        foreach (TamuController::PENDIDIKAN as $k) {
            if (!empty($map[$k])) {
                $pendidikan[$k] = (int) $map[$k];
            }
        }

        $komentar = $batasKomentar > 0 ? Database::all(
            "SELECT t.nama_lengkap AS nama, s.kritik_saran, s.created_at AS tanggal
               FROM survei s JOIN tamu t ON t.id = s.tamu_id
              WHERE s.kritik_saran IS NOT NULL AND s.kritik_saran <> '' {$w}
           ORDER BY s.created_at DESC LIMIT " . (int) $batasKomentar,
            $p
        ) : [];

        return [
            'periode'        => $periode->toArray(),
            'responden'      => $responden,
            'nilai_ikm'      => $nilaiIkm,
            'kategori'       => Ikm::kategori($nilaiIkm),
            'per_pertanyaan' => $perPertanyaan,
            'gender'         => $gender,
            'umur'           => $umur,
            'pendidikan'     => $pendidikan,
            'komentar'       => $komentar,
            'rentang'        => ['pertama' => $ringkas['pertama'], 'terakhir' => $ringkas['terakhir']],
        ];
    }
}
