<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Core\Http;
use App\Core\HttpException;
use App\Core\Validator;
use App\Database;
use App\Services\Audit;
use App\Services\Ikm;

/** Pengganti submitSurvey. Nilai IKM dihitung di server, bukan di browser. */
final class SurveiController
{
    /** POST /api/survei  {tamu_id, jawaban: {pertanyaan_id: 1..4}, kritik_saran} */
    public function store(): void
    {
        $in = Http::input();
        $v = new Validator($in);
        $tamuId = $v->int('tamu_id', 'Tamu', 1, PHP_INT_MAX);
        $kritik = $v->str('kritik_saran', 'Kritik dan Saran', 2000);
        $v->validate();

        $tamu = Database::one('SELECT id, nama_lengkap, status FROM tamu WHERE id = ?', [$tamuId])
            ?? throw HttpException::notFound('Data tamu tidak ditemukan.');
        if ($tamu['status'] !== 'selesai') {
            throw HttpException::unprocessable('Survei hanya bisa diisi setelah status tamu "selesai".');
        }
        if (Database::value('SELECT id FROM survei WHERE tamu_id = ?', [$tamuId])) {
            throw HttpException::conflict('Tamu ini sudah mengisi survei.');
        }

        // Semua pertanyaan aktif wajib dijawab dengan nilai 1-4.
        $jawaban = is_array($in['jawaban'] ?? null) ? $in['jawaban'] : [];
        $aktif = Database::all('SELECT id, nomor FROM pertanyaan WHERE aktif = 1 ORDER BY nomor, id');
        $bersih = [];
        foreach ($aktif as $q) {
            $pid = (int) $q['id'];
            $nilai = $jawaban[$pid] ?? $jawaban[(string) $pid] ?? null;
            if (filter_var($nilai, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4]]) === false) {
                throw HttpException::unprocessable('Harap jawab semua pertanyaan!', ['jawaban' => "Pertanyaan nomor {$q['nomor']} belum dijawab."]);
            }
            $bersih[$pid] = (int) $nilai;
        }
        if (!$bersih) {
            throw HttpException::unprocessable('Belum ada pertanyaan survei yang aktif.');
        }

        $ikm = Ikm::dariJawaban($bersih);

        try {
            $surveiId = Database::transaction(function () use ($tamuId, $kritik, $ikm, $bersih) {
                $id = Database::insert(
                    'INSERT INTO survei (tamu_id, kritik_saran, nilai_ikm, created_by) VALUES (?, ?, ?, ?)',
                    [$tamuId, $kritik, $ikm, Auth::id()]
                );
                $stmt = Database::pdo()->prepare('INSERT INTO survei_jawaban (survei_id, pertanyaan_id, nilai) VALUES (?, ?, ?)');
                foreach ($bersih as $pid => $nilai) {
                    $stmt->execute([$id, $pid, $nilai]);
                }
                return $id;
            });
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                throw HttpException::conflict('Tamu ini sudah mengisi survei.');
            }
            throw $e;
        }

        Audit::log('survei.tambah', ['survei_id' => $surveiId, 'tamu_id' => $tamuId, 'nilai_ikm' => $ikm]);
        Http::ok(['id' => $surveiId, 'nilai_ikm' => $ikm], 'Survey berhasil disimpan!', 201);
    }
}
