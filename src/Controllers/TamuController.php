<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Core\Http;
use App\Core\HttpException;
use App\Core\Validator;
use App\Database;
use App\Services\Audit;
use App\Services\Periode;

/** Pengganti saveGuest / updateGuestsTable / updateGuestStatus / hapusSemuaData. */
final class TamuController
{
    public const PENDIDIKAN = ['SD', 'SMP', 'SMA', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3'];
    public const STATUS = ['menunggu', 'diterima', 'selesai'];

    /** Alur status hanya maju: menunggu -> diterima -> selesai. */
    private const STATUS_BERIKUT = ['menunggu' => 'diterima', 'diterima' => 'selesai'];

    public const TEKS_KOMITMEN = 'Saya Berkomitmen Tidak Melakukan Suap atau Gratifikasi Dalam Bentuk Apapun';

    /** GET /api/tamu?awal=&akhir=&status=&q=&page=&per_page= */
    public function index(): void
    {
        $periode = Periode::fromQuery();
        [$where, $params] = $periode->where('t.tanggal');

        $status = Http::query('status', '');
        if ($status !== '') {
            if (!in_array($status, self::STATUS, true)) {
                throw HttpException::badRequest('Status tidak valid.');
            }
            $where .= ' AND t.status = ?';
            $params[] = $status;
        }

        $q = mb_substr((string) Http::query('q', ''), 0, 100);
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where .= ' AND (t.nama_lengkap LIKE ? OR t.instansi LIKE ? OR t.no_hp LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $perPage = max(5, min(100, (int) Http::query('per_page', 20)));
        $total = (int) Database::value("SELECT COUNT(*) FROM tamu t WHERE 1=1 {$where}", $params);
        $pages = (int) max(1, ceil($total / $perPage));
        // Batasi ke halaman terakhir: angka raksasa membuat offset meluap jadi
        // float dan merusak SQL (HTTP 500).
        $page = min($pages, max(1, (int) Http::query('page', 1)));
        $offset = ($page - 1) * $perPage;

        $rows = Database::all(
            "SELECT t.id, t.tanggal, t.nama_lengkap, t.instansi, t.status,
                    k.nama AS keperluan, j.nama AS tujuan,
                    s.id AS survei_id, s.nilai_ikm
               FROM tamu t
               JOIN ref_keperluan k ON k.id = t.keperluan_id
               JOIN ref_tujuan j    ON j.id = t.tujuan_id
          LEFT JOIN survei s        ON s.tamu_id = t.id
              WHERE 1=1 {$where}
           ORDER BY t.tanggal DESC, t.id DESC
              LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['sudah_survei'] = $r['survei_id'] !== null;
            $r['nilai_ikm'] = $r['nilai_ikm'] !== null ? (float) $r['nilai_ikm'] : null;
            unset($r['survei_id']);
        }

        Http::ok([
            'items'    => $rows,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => $pages,
        ]);
    }

    /** GET /api/tamu/{id} — detail lengkap untuk modal */
    public function show(array $p): void
    {
        $row = Database::one(
            "SELECT t.*, k.nama AS keperluan, j.nama AS tujuan, u.nama_lengkap AS dicatat_oleh,
                    s.nilai_ikm, s.kritik_saran, s.created_at AS survei_at
               FROM tamu t
               JOIN ref_keperluan k ON k.id = t.keperluan_id
               JOIN ref_tujuan j    ON j.id = t.tujuan_id
          LEFT JOIN users u         ON u.id = t.created_by
          LEFT JOIN survei s        ON s.tamu_id = t.id
              WHERE t.id = ?",
            [(int) $p['id']]
        ) ?? throw HttpException::notFound('Data tamu tidak ditemukan.');

        $row['id'] = (int) $row['id'];
        $row['umur'] = (int) $row['umur'];
        $row['komitmen_anti_suap'] = (bool) $row['komitmen_anti_suap'];
        $row['nilai_ikm'] = $row['nilai_ikm'] !== null ? (float) $row['nilai_ikm'] : null;
        unset($row['keperluan_id'], $row['tujuan_id'], $row['created_by']);
        Http::ok($row);
    }

    /** POST /api/tamu */
    public function store(): void
    {
        $in = Http::input();
        $v = new Validator($in);

        $data = [
            'nama_lengkap'  => $v->str('nama_lengkap', 'Nama Lengkap', 150, true),
            'instansi'      => $v->str('instansi', 'Instansi', 150, true),
            'jabatan'       => $v->str('jabatan', 'Jabatan', 100),
            'no_hp'         => $v->str('no_hp', 'No HP', 20, true),
            'jenis_kelamin' => $v->enum('jenis_kelamin', 'Jenis Kelamin', ['L', 'P']),
            'umur'          => $v->int('umur', 'Umur', 1, 120),
            'pendidikan'    => $v->enum('pendidikan', 'Pendidikan', self::PENDIDIKAN),
            'keperluan_id'  => $v->int('keperluan_id', 'Keperluan', 1, PHP_INT_MAX),
            'tujuan_id'     => $v->int('tujuan_id', 'Yang Dituju', 1, PHP_INT_MAX),
            'keterangan'    => $v->str('keterangan', 'Keterangan Tambahan', 1000),
        ];

        if ($data['no_hp'] !== null && !preg_match('/^\+?[0-9][0-9\s\-]{5,19}$/', $data['no_hp'])) {
            $v->fail('no_hp', 'No HP hanya boleh berisi angka, spasi, tanda + atau -.');
        }
        if (!$v->bool('komitmen_anti_suap')) {
            $v->fail('komitmen_anti_suap', 'Anda harus menyetujui komitmen anti-suap dan gratifikasi terlebih dahulu!');
        }

        $keperluan = $data['keperluan_id']
            ? Database::one('SELECT id, nama FROM ref_keperluan WHERE id = ? AND aktif = 1', [$data['keperluan_id']])
            : null;
        if ($data['keperluan_id'] && !$keperluan) {
            $v->fail('keperluan_id', 'Keperluan tidak valid.');
        }
        if ($data['tujuan_id'] && !Database::value('SELECT id FROM ref_tujuan WHERE id = ? AND aktif = 1', [$data['tujuan_id']])) {
            $v->fail('tujuan_id', 'Yang Dituju tidak valid.');
        }
        if ($keperluan && strcasecmp($keperluan['nama'], 'Lainnya') === 0 && !$data['keterangan']) {
            $v->fail('keterangan', "Keterangan wajib diisi bila keperluan 'Lainnya'.");
        }
        $v->validate();

        $id = Database::insert(
            'INSERT INTO tamu (tanggal, nama_lengkap, instansi, jabatan, no_hp, jenis_kelamin, umur, pendidikan,
                               keperluan_id, tujuan_id, keterangan, komitmen_anti_suap, komitmen_at, status, sumber, created_by)
             VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), \'menunggu\', \'form\', ?)',
            [
                $data['nama_lengkap'], $data['instansi'], $data['jabatan'], $data['no_hp'], $data['jenis_kelamin'],
                $data['umur'], $data['pendidikan'], $data['keperluan_id'], $data['tujuan_id'], $data['keterangan'],
                Auth::id(),
            ]
        );

        Audit::log('tamu.tambah', ['tamu_id' => $id, 'nama' => $data['nama_lengkap']]);
        Http::ok(['id' => $id], 'Data tamu berhasil disimpan! Komitmen anti-suap telah dicatat.', 201);
    }

    /** PATCH /api/tamu/{id}/status  {status} */
    public function updateStatus(array $p): void
    {
        $id = (int) $p['id'];
        $baru = (string) (Http::input()['status'] ?? '');
        $lama = Database::value('SELECT status FROM tamu WHERE id = ?', [$id])
            ?? throw HttpException::notFound('Data tamu tidak ditemukan.');

        if ((self::STATUS_BERIKUT[$lama] ?? null) !== $baru) {
            throw HttpException::unprocessable("Status tidak bisa diubah dari '{$lama}' menjadi '{$baru}'.");
        }

        // Klausul status = ? mencegah dua petugas mengubah bersamaan.
        $n = Database::run('UPDATE tamu SET status = ? WHERE id = ? AND status = ?', [$baru, $id, $lama])->rowCount();
        if ($n === 0) {
            throw HttpException::conflict('Status tamu sudah diubah petugas lain. Muat ulang data.');
        }

        Audit::log('tamu.status', ['tamu_id' => $id, 'dari' => $lama, 'ke' => $baru]);
        Http::ok(['status' => $baru], "Status tamu berhasil diubah menjadi {$baru}");
    }

    /**
     * POST /api/tamu/hapus-semua  {konfirmasi: "HAPUS SEMUA", password}
     * Khusus admin, wajib ketik ulang password, dan tercatat di audit_log.
     */
    public function hapusSemua(): void
    {
        $in = Http::input();
        if (($in['konfirmasi'] ?? '') !== 'HAPUS SEMUA') {
            throw HttpException::unprocessable('Ketik HAPUS SEMUA untuk konfirmasi.', ['konfirmasi' => 'Ketik HAPUS SEMUA (huruf besar).']);
        }
        // Percobaan salah dibatasi seperti login (429 bila terlalu sering).
        if (!Auth::verifikasiPasswordSendiri(is_string($in['password'] ?? null) ? $in['password'] : '')) {
            throw HttpException::unprocessable('Password salah.', ['password' => 'Password salah.']);
        }

        $hasil = Database::transaction(function () {
            $jml = [
                'tamu'   => (int) Database::value('SELECT COUNT(*) FROM tamu'),
                'survei' => (int) Database::value('SELECT COUNT(*) FROM survei'),
            ];
            Database::run('DELETE FROM survei_jawaban');
            Database::run('DELETE FROM survei');
            Database::run('DELETE FROM tamu');
            return $jml;
        });

        Audit::log('tamu.hapus_semua', $hasil);
        Http::ok($hasil, "Semua data tamu ({$hasil['tamu']}) dan survey IKM ({$hasil['survei']}) berhasil dihapus.");
    }
}
