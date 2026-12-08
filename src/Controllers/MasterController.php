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

/**
 * Master data yang dulu tertulis di HTML: keperluan, yang dituju,
 * pertanyaan survei, serta pengaturan kop/penandatangan laporan.
 */
final class MasterController
{
    private const JENIS = [
        'keperluan'  => ['tabel' => 'ref_keperluan', 'maks' => 100, 'label' => 'Keperluan'],
        'tujuan'     => ['tabel' => 'ref_tujuan',    'maks' => 150, 'label' => 'Yang Dituju'],
        'pertanyaan' => ['tabel' => 'pertanyaan',    'maks' => 255, 'label' => 'Pertanyaan'],
    ];

    public const PENGATURAN = [
        'nama_aplikasi'    => 'Nama aplikasi',
        'kepanjangan'      => 'Kepanjangan',
        'pemda'            => 'Pemerintah daerah (kop baris 1)',
        'instansi'         => 'Nama instansi (kop baris 2)',
        'instansi_singkat' => 'Nama instansi singkat',
        'alamat'           => 'Alamat (kop baris 3)',
        'motto'            => 'Motto di header',
        'kota_ttd'         => 'Kota penandatanganan',
        'ttd_jabatan'      => 'Jabatan penandatangan',
        'ttd_nama'         => 'Nama penandatangan',
        'ttd_nip'          => 'NIP penandatangan',
    ];

    /** GET /api/master[?semua=1]  — semua=1 (admin) ikut menampilkan entri nonaktif */
    public function index(): void
    {
        $semua = Http::query('semua') === '1' && Auth::hasRole('admin');
        $filter = $semua ? '' : 'WHERE aktif = 1';

        Http::ok([
            'keperluan'  => $this->cast(Database::all("SELECT id, nama, urutan, aktif FROM ref_keperluan {$filter} ORDER BY urutan, nama")),
            'tujuan'     => $this->cast(Database::all("SELECT id, nama, urutan, aktif FROM ref_tujuan {$filter} ORDER BY urutan, nama")),
            'pertanyaan' => $this->cast(Database::all(
                $semua
                    // Halaman admin: ikut jumlah jawaban, untuk mengunci edit teks.
                    ? 'SELECT q.id, q.nomor, q.teks, q.skala, q.aktif,
                              (SELECT COUNT(*) FROM survei_jawaban j WHERE j.pertanyaan_id = q.id) AS jumlah_jawaban
                         FROM pertanyaan q ORDER BY q.nomor, q.id'
                    : "SELECT id, nomor, teks, skala, aktif FROM pertanyaan {$filter} ORDER BY nomor, id"
            )),
            'pendidikan' => TamuController::PENDIDIKAN,
            'status'     => TamuController::STATUS,
            'skala_ikm'  => Ikm::skala(),
        ]);
    }

    /** POST /api/master/{jenis} */
    public function store(array $p): void
    {
        $cfg = $this->jenis($p['jenis']);
        $data = $this->validasi($p['jenis'], Http::input(), true);
        if ($p['jenis'] === 'pertanyaan') {
            $this->cekNomorUnik((int) $data['nomor'], (bool) ($data['aktif'] ?? 1), null);
        }

        $kolom = array_keys($data);
        $id = $this->simpan(fn () => Database::insert(
            sprintf('INSERT INTO %s (%s) VALUES (%s)', $cfg['tabel'], implode(', ', $kolom), implode(', ', array_fill(0, count($kolom), '?'))),
            array_values($data)
        ), $cfg);

        Audit::log("master.{$p['jenis']}.tambah", ['id' => $id] + $data);
        Http::ok(['id' => $id], "{$cfg['label']} berhasil ditambahkan.", 201);
    }

    /** PATCH /api/master/{jenis}/{id} — ubah nama/teks, urutan, atau status aktif */
    public function update(array $p): void
    {
        $cfg = $this->jenis($p['jenis']);
        $id = (int) $p['id'];
        $lama = Database::one("SELECT * FROM {$cfg['tabel']} WHERE id = ?", [$id])
            ?? throw HttpException::notFound();
        $data = $this->validasi($p['jenis'], Http::input(), false);
        if (!$data) {
            throw HttpException::badRequest('Tidak ada perubahan yang dikirim.');
        }

        if ($p['jenis'] === 'pertanyaan') {
            // Teks/skala pertanyaan yang sudah dijawab tidak boleh diubah: laporan
            // periode lalu akan ikut berubah makna. Nonaktifkan, lalu buat baru.
            $berubah = (isset($data['teks']) && $data['teks'] !== $lama['teks'])
                || (isset($data['skala']) && $data['skala'] !== $lama['skala']);
            if ($berubah && Database::value('SELECT 1 FROM survei_jawaban WHERE pertanyaan_id = ? LIMIT 1', [$id])) {
                throw HttpException::unprocessable(
                    'Pertanyaan ini sudah dijawab responden, jadi teks dan label jawabannya tidak bisa diubah. '
                    . 'Nonaktifkan pertanyaan ini, lalu tambahkan pertanyaan baru.',
                    ['teks' => 'Sudah dijawab responden: nonaktifkan lalu buat pertanyaan baru.']
                );
            }
            $this->cekNomorUnik((int) ($data['nomor'] ?? $lama['nomor']), (bool) ($data['aktif'] ?? $lama['aktif']), $id);
        }

        $set = implode(', ', array_map(static fn ($k) => "{$k} = ?", array_keys($data)));
        $this->simpan(fn () => Database::run("UPDATE {$cfg['tabel']} SET {$set} WHERE id = ?", [...array_values($data), $id]), $cfg);

        Audit::log("master.{$p['jenis']}.ubah", ['id' => $id] + $data);
        Http::ok(null, "{$cfg['label']} berhasil diperbarui.");
    }

    /** GET /api/pengaturan */
    public function pengaturan(): void
    {
        Http::ok(['nilai' => self::ambilPengaturan(), 'label' => self::PENGATURAN]);
    }

    /** PUT /api/pengaturan  {kunci: nilai, ...} */
    public function simpanPengaturan(): void
    {
        $in = Http::input();
        $v = new Validator($in);
        $ubah = [];
        foreach (self::PENGATURAN as $kunci => $label) {
            if ($v->has($kunci)) {
                $ubah[$kunci] = $v->str($kunci, $label, 255) ?? '';
            }
        }
        $v->validate();

        Database::transaction(function () use ($ubah) {
            foreach ($ubah as $k => $nilai) {
                Database::run('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)', [$k, $nilai]);
            }
        });
        Audit::log('pengaturan.ubah', $ubah);
        Http::ok(self::ambilPengaturan(), 'Pengaturan berhasil disimpan.');
    }

    public static function ambilPengaturan(): array
    {
        $rows = Database::all('SELECT kunci, nilai FROM pengaturan');
        $out = array_fill_keys(array_keys(self::PENGATURAN), '');
        foreach ($rows as $r) {
            $out[$r['kunci']] = (string) $r['nilai'];
        }
        return $out;
    }

    // ------------------------------------------------------------------

    private function jenis(string $jenis): array
    {
        return self::JENIS[$jenis] ?? throw HttpException::notFound('Jenis master tidak dikenal.');
    }

    /** @return array<string,mixed> kolom => nilai yang sudah bersih */
    private function validasi(string $jenis, array $in, bool $baru): array
    {
        $cfg = self::JENIS[$jenis];
        $v = new Validator($in);
        $data = [];

        if ($jenis === 'pertanyaan') {
            if ($baru || $v->has('teks')) {
                $data['teks'] = $v->str('teks', 'Teks pertanyaan', $cfg['maks'], true);
            }
            if ($baru || $v->has('nomor')) {
                $data['nomor'] = $v->int('nomor', 'Nomor', 1, 255, true);
            }
            if ($baru || $v->has('skala')) {
                $data['skala'] = $v->enum('skala', 'Skala', ['setuju', 'sesuai'], false) ?? 'setuju';
            }
        } else {
            if ($baru || $v->has('nama')) {
                $data['nama'] = $v->str('nama', $cfg['label'], $cfg['maks'], true);
            }
            if ($baru || $v->has('urutan')) {
                $data['urutan'] = $v->int('urutan', 'Urutan', 0, 9999, false)
                    ?? (int) Database::value("SELECT COALESCE(MAX(urutan), 0) + 1 FROM {$cfg['tabel']}");
            }
        }
        if ($v->has('aktif')) {
            $data['aktif'] = $v->bool('aktif') ? 1 : 0;
        }
        $v->validate();
        return $data;
    }

    /**
     * Nomor pertanyaan wajib unik di antara pertanyaan AKTIF. Pertanyaan
     * nonaktif boleh bernomor sama (pola "nonaktifkan lalu buat baru").
     */
    private function cekNomorUnik(int $nomor, bool $aktif, ?int $kecualiId): void
    {
        if (!$aktif) {
            return;
        }
        $bentrok = Database::value(
            'SELECT id FROM pertanyaan WHERE nomor = ? AND aktif = 1 AND id <> ? LIMIT 1',
            [$nomor, $kecualiId ?? 0]
        );
        if ($bentrok) {
            throw HttpException::conflict("Nomor {$nomor} sudah dipakai pertanyaan aktif lain. Pilih nomor lain atau nonaktifkan pertanyaan tersebut.");
        }
    }

    private function simpan(callable $fn, array $cfg): mixed
    {
        try {
            return $fn();
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                throw HttpException::conflict("{$cfg['label']} dengan nama tersebut sudah ada.");
            }
            throw $e;
        }
    }

    private function cast(array $rows): array
    {
        foreach ($rows as &$r) {
            foreach (['id', 'urutan', 'nomor', 'jumlah_jawaban'] as $k) {
                if (isset($r[$k])) {
                    $r[$k] = (int) $r[$k];
                }
            }
            $r['aktif'] = (bool) $r['aktif'];
        }
        return $rows;
    }
}
