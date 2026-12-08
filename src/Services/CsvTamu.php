<?php
declare(strict_types=1);

namespace App\Services;

use App\Controllers\TamuController;
use App\Database;

/**
 * Format CSV buku tamu, sama dengan tombol Export di aplikasi lama:
 * pemisah titik koma, 35 kolom (NO ... IKM). Dipakai sebagai jembatan
 * migrasi: export dari tiap browser lama, lalu import ke server.
 *
 * Format yang dikenali saat import:
 *  - dengan baris header  -> kolom dicocokkan berdasarkan NAMA kolom
 *  - tanpa header, >=34 kolom -> format baru (dengan komitmen anti-suap)
 *  - tanpa header, >=32 kolom -> format lama tanpa kolom komitmen
 *  - tanpa header, >=10 kolom -> format sederhana (nama..keterangan)
 */
final class CsvTamu
{
    public const HEADER = [
        'NO', 'TANGGAL', 'NAMA', 'NO HP', 'INSTANSI', 'JABATAN', 'ALAMAT', 'YANG DITUJU', 'KEPERLUAN',
        'KETERANGAN', 'STATUS', 'CATATAN', 'KOMITMEN_ANTI_SUAP', 'KOMITMEN_ANTI_SUAP_TANGGAL',
        'Q1', 'Q2', 'Q3', 'Q4', 'Q5', 'Q6', 'Q7', 'Q8', 'Q9', 'Q10', 'Q11', 'Q12', 'Q13', 'Q14', 'Q15', 'Q16',
        'SARAN', 'PENDIDIKAN', 'JENIS_KELAMIN', 'UMUR', 'IKM',
    ];

    private const POSISI_LAMA = [ // 32/33 kolom, tanpa komitmen
        'NO', 'TANGGAL', 'NAMA', 'NO HP', 'INSTANSI', 'JABATAN', 'ALAMAT', 'YANG DITUJU', 'KEPERLUAN',
        'KETERANGAN', 'STATUS', 'CATATAN',
        'Q1', 'Q2', 'Q3', 'Q4', 'Q5', 'Q6', 'Q7', 'Q8', 'Q9', 'Q10', 'Q11', 'Q12', 'Q13', 'Q14', 'Q15', 'Q16',
        'SARAN', 'PENDIDIKAN', 'JENIS_KELAMIN', 'UMUR', 'IKM',
    ];

    private const POSISI_SEDERHANA = [
        'NAMA', 'INSTANSI', 'JABATAN', 'NO HP', 'JENIS_KELAMIN', 'UMUR', 'PENDIDIKAN', 'KEPERLUAN', 'YANG DITUJU', 'KETERANGAN',
    ];

    /** Kolom teks bebas yang dilindungi dari CSV/formula injection saat export. */
    private const KOLOM_TEKS = ['NAMA', 'INSTANSI', 'JABATAN', 'ALAMAT', 'YANG DITUJU', 'KEPERLUAN', 'KETERANGAN', 'CATATAN', 'SARAN'];

    private const ALIAS_PENDIDIKAN = [
        'SLTA' => 'SMA', 'SMU' => 'SMA', 'SMK' => 'SMA', 'MA' => 'SMA', 'STM' => 'SMA',
        'SLTP' => 'SMP', 'MTS' => 'SMP', 'MI' => 'SD',
        'DI' => 'D1', 'DII' => 'D2', 'DIII' => 'D3',
    ];

    private const MAKS_ERROR = 200;

    private const TABEL_MASTER = ['keperluan' => 'ref_keperluan', 'tujuan' => 'ref_tujuan'];

    // ==================================================================
    // IMPORT
    // ==================================================================

    /**
     * Baca & validasi isi CSV tanpa menyimpan apa pun.
     * @return array{format:string,total:int,valid:array,errors:array,duplikat:int,kosong:int,dengan_survei:int,master_baru:array}
     */
    public static function baca(string $isi): array
    {
        $isi = self::keUtf8($isi);
        [$baris, $pemisah] = self::pecahBaris($isi);

        $hasil = [
            'format' => '-', 'total' => 0, 'valid' => [], 'errors' => [],
            'duplikat' => 0, 'kosong' => 0, 'dengan_survei' => 0, 'tanpa_tanggal' => 0,
            'master_baru' => ['keperluan' => [], 'tujuan' => []],
        ];
        if (!$baris) {
            $hasil['errors'][] = 'File CSV kosong.';
            return $hasil;
        }

        // Deteksi header
        $peta = null;
        $awal = 0;
        $kepala = array_map(static fn ($h) => strtoupper(trim((string) $h)), $baris[0]['kolom']);
        if (in_array('NAMA', $kepala, true)) {
            $peta = [];
            foreach ($kepala as $i => $h) {
                $h = str_replace('_', ' ', $h) === 'NO HP' ? 'NO HP' : $h;
                $peta[$h] ??= $i;
            }
            $awal = 1;
            $hasil['format'] = count($kepala) . ' kolom dengan header';
        }

        $adaMaster = self::pencariMaster();
        $kunciDiFile = [];
        $cekDuplikat = Database::pdo()->prepare('SELECT 1 FROM tamu WHERE nama_lengkap = ? AND no_hp = ? AND tanggal = ? LIMIT 1');
        // Baris tanpa TANGGAL diberi waktu import, jadi tanggal tidak bisa jadi
        // kunci duplikat (import ulang file yang sama akan lolos). Untuk baris
        // seperti ini, duplikat = nama + No HP yang sudah pernah masuk lewat import.
        $cekDuplikatTanpaTanggal = Database::pdo()->prepare("SELECT 1 FROM tamu WHERE nama_lengkap = ? AND no_hp = ? AND sumber = 'import' LIMIT 1");

        for ($i = $awal, $n = count($baris); $i < $n; $i++) {
            $noBaris = $baris[$i]['baris'];
            $kolom = $baris[$i]['kolom'];
            if (count(array_filter($kolom, static fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $hasil['total']++;

            // Petakan kolom -> nama field
            if ($peta !== null) {
                $f = static fn (string $nama) => isset($peta[$nama]) ? trim((string) ($kolom[$peta[$nama]] ?? '')) : '';
            } else {
                $jumlah = count($kolom);
                $urutan = match (true) {
                    $jumlah >= 34 => self::HEADER,
                    $jumlah >= 32 => self::POSISI_LAMA,
                    $jumlah >= 10 => self::POSISI_SEDERHANA,
                    default       => null,
                };
                if ($urutan === null) {
                    self::err($hasil, "Baris {$noBaris}: Format data tidak valid. Minimal 10 kolom diperlukan (ditemukan {$jumlah}).");
                    continue;
                }
                if ($hasil['format'] === '-') {
                    $hasil['format'] = $jumlah . ' kolom tanpa header';
                }
                $idx = array_flip($urutan);
                $f = static fn (string $nama) => isset($idx[$nama]) ? trim((string) ($kolom[$idx[$nama]] ?? '')) : '';
            }

            $r = self::normalisasi($f, $noBaris, $hasil);
            if ($r === null) {
                continue;
            }

            // Duplikat: nama + no HP + tanggal kunjungan sama persis
            // (baris tanpa tanggal: nama + no HP, lihat $cekDuplikatTanpaTanggal).
            if ($r['tanpa_tanggal']) {
                $kunci = mb_strtolower($r['nama_lengkap']) . '|' . $r['no_hp'] . '|-';
                $cekDuplikatTanpaTanggal->execute([$r['nama_lengkap'], $r['no_hp']]);
                $diDb = $cekDuplikatTanpaTanggal->fetchColumn();
                $cekDuplikatTanpaTanggal->closeCursor();
            } else {
                $kunci = mb_strtolower($r['nama_lengkap']) . '|' . $r['no_hp'] . '|' . $r['tanggal'];
                $cekDuplikat->execute([$r['nama_lengkap'], $r['no_hp'], $r['tanggal']]);
                $diDb = $cekDuplikat->fetchColumn();
                $cekDuplikat->closeCursor();
            }
            if (isset($kunciDiFile[$kunci]) || $diDb) {
                $hasil['duplikat']++;
                continue;
            }
            $kunciDiFile[$kunci] = true;

            // Master baru = nama yang belum ada menurut collation MySQL
            // (bukan mb_strtolower PHP, yang menganggap "é" ≠ "e").
            foreach (['keperluan', 'tujuan'] as $jenis) {
                if (!$adaMaster($jenis, $r[$jenis])) {
                    $hasil['master_baru'][$jenis][] = $r[$jenis];
                }
            }

            if ($r['tanpa_tanggal']) {
                $hasil['tanpa_tanggal']++;
            }
            if ($r['jawaban']) {
                $hasil['dengan_survei']++;
            }
            $hasil['valid'][] = $r;
        }

        $hasil['master_baru']['keperluan'] = array_values(array_unique($hasil['master_baru']['keperluan']));
        $hasil['master_baru']['tujuan'] = array_values(array_unique($hasil['master_baru']['tujuan']));
        return $hasil;
    }

    /** Simpan baris valid hasil baca(). Satu transaksi: semua atau tidak sama sekali. */
    public static function simpan(array $hasil, ?int $userId): array
    {
        return Database::transaction(function () use ($hasil, $userId) {
            // 1. Master baru dimasukkan sebagai NONAKTIF (data lama tetap utuh,
            //    tapi tidak muncul di form). Admin bisa mengaktifkannya.
            foreach (self::TABEL_MASTER as $jenis => $tabel) {
                foreach ($hasil['master_baru'][$jenis] as $nama) {
                    Database::run("INSERT IGNORE INTO {$tabel} (nama, urutan, aktif) SELECT ?, COALESCE(MAX(urutan),0)+1, 0 FROM {$tabel}", [$nama]);
                }
            }
            // id dicari dengan WHERE nama = ? supaya pencocokan memakai
            // collation MySQL yang sama dengan UNIQUE KEY (huruf besar/kecil
            // dan aksen dianggap sama), bukan peta mb_strtolower di PHP.
            $idMaster = self::pencariMaster();

            $nomorKeId = self::petaPertanyaan();
            $insTamu = Database::pdo()->prepare(
                'INSERT INTO tamu (tanggal, nama_lengkap, instansi, jabatan, no_hp, alamat, jenis_kelamin, umur, pendidikan,
                                   keperluan_id, tujuan_id, keterangan, catatan, komitmen_anti_suap, komitmen_at, status, sumber, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'import\', ?)'
            );
            $insSurvei = Database::pdo()->prepare('INSERT INTO survei (tamu_id, kritik_saran, nilai_ikm, created_by, created_at) VALUES (?, ?, ?, ?, ?)');
            $insJawab = Database::pdo()->prepare('INSERT INTO survei_jawaban (survei_id, pertanyaan_id, nilai) VALUES (?, ?, ?)');

            $jmlTamu = 0;
            $jmlSurvei = 0;
            foreach ($hasil['valid'] as $r) {
                $insTamu->execute([
                    $r['tanggal'], $r['nama_lengkap'], $r['instansi'], $r['jabatan'], $r['no_hp'], $r['alamat'],
                    $r['jenis_kelamin'], $r['umur'], $r['pendidikan'],
                    $idMaster('keperluan', $r['keperluan']) ?? throw new \RuntimeException("Keperluan '{$r['keperluan']}' tidak ditemukan setelah disimpan."),
                    $idMaster('tujuan', $r['tujuan']) ?? throw new \RuntimeException("Tujuan '{$r['tujuan']}' tidak ditemukan setelah disimpan."),
                    $r['keterangan'], $r['catatan'], $r['komitmen'] ? 1 : 0, $r['komitmen_at'], $r['status'], $userId,
                ]);
                $tamuId = (int) Database::pdo()->lastInsertId();
                $jmlTamu++;

                if ($r['jawaban']) {
                    // Waktu survei asli tidak ada di CSV; pakai tanggal kunjungan
                    // supaya periode laporan tidak bergeser ke tanggal import.
                    $insSurvei->execute([$tamuId, $r['saran'], Ikm::dariJawaban($r['jawaban']), $userId, $r['tanggal']]);
                    $surveiId = (int) Database::pdo()->lastInsertId();
                    foreach ($r['jawaban'] as $nomor => $nilai) {
                        $insJawab->execute([$surveiId, $nomorKeId[$nomor], $nilai]);
                    }
                    $jmlSurvei++;
                }
            }
            return ['tamu' => $jmlTamu, 'survei' => $jmlSurvei];
        });
    }

    private static function normalisasi(callable $f, int $no, array &$hasil): ?array
    {
        $teks = static fn (string $kolom) => self::bukaProteksi($f($kolom));

        $r = [
            'nama_lengkap'  => $teks('NAMA'),
            'instansi'      => $teks('INSTANSI'),
            'jabatan'       => $teks('JABATAN') ?: null,
            'no_hp'         => self::noHp($f('NO HP')),
            'alamat'        => $teks('ALAMAT') ?: null,
            'tujuan'        => $teks('YANG DITUJU'),
            'keperluan'     => $teks('KEPERLUAN'),
            'keterangan'    => $teks('KETERANGAN') ?: null,
            'catatan'       => $teks('CATATAN') ?: null,
            'saran'         => $teks('SARAN') ?: null,
            'jenis_kelamin' => self::jenisKelamin($f('JENIS_KELAMIN')),
            'umur'          => $f('UMUR'),
            'pendidikan'    => self::pendidikan($f('PENDIDIKAN')),
            'status'        => strtolower($f('STATUS')) ?: 'menunggu',
            'jawaban'       => [],
        ];

        if ($r['nama_lengkap'] === '' && $r['instansi'] === '' && $r['no_hp'] === '') {
            $hasil['kosong']++;
            return null;
        }

        $err = [];
        foreach (['nama_lengkap' => 'Nama Lengkap', 'instansi' => 'Instansi', 'no_hp' => 'No HP',
                  'jenis_kelamin' => 'Jenis Kelamin', 'umur' => 'Umur', 'pendidikan' => 'Pendidikan',
                  'keperluan' => 'Keperluan', 'tujuan' => 'Yang Dituju'] as $k => $label) {
            if ($r[$k] === '' || $r[$k] === null) {
                $err[] = "{$label} wajib diisi";
            }
        }
        foreach (['nama_lengkap' => 150, 'instansi' => 150, 'jabatan' => 100, 'alamat' => 255, 'keperluan' => 100, 'tujuan' => 150] as $k => $maks) {
            if ($r[$k] !== null && mb_strlen($r[$k]) > $maks) {
                $err[] = "{$k} melebihi {$maks} karakter";
            }
        }
        if ($r['no_hp'] !== '' && !preg_match('/^\+?[0-9][0-9\s\-]{5,19}$/', $r['no_hp'])) {
            $err[] = "No HP tidak valid ({$r['no_hp']})";
        }
        if ($r['jenis_kelamin'] !== '' && !in_array($r['jenis_kelamin'], ['L', 'P'], true)) {
            $err[] = "Jenis Kelamin harus 'L' atau 'P' (ditemukan: {$r['jenis_kelamin']})";
        }
        if ($r['umur'] !== '') {
            $u = filter_var($r['umur'], FILTER_VALIDATE_INT);
            if ($u === false || $u < 1 || $u > 120) {
                $err[] = "Umur harus angka antara 1-120 (ditemukan: {$r['umur']})";
            } else {
                $r['umur'] = $u;
            }
        }
        if ($r['pendidikan'] !== '' && !in_array($r['pendidikan'], TamuController::PENDIDIKAN, true)) {
            $err[] = "Pendidikan tidak dikenal ({$r['pendidikan']}); gunakan " . implode('/', TamuController::PENDIDIKAN);
        }
        if (!in_array($r['status'], TamuController::STATUS, true)) {
            $err[] = "Status harus menunggu/diterima/selesai (ditemukan: {$r['status']})";
        }

        // Tanggal kunjungan & komitmen
        $tgl = $f('TANGGAL');
        $r['tanpa_tanggal'] = $tgl === '';
        $r['tanggal'] = $tgl === '' ? date('Y-m-d H:i:s') : self::tanggal($tgl);
        if ($r['tanggal'] === null) {
            $err[] = "Tanggal tidak dikenali ({$tgl}); gunakan DD/MM/YYYY";
        }
        $r['komitmen'] = in_array(strtoupper($f('KOMITMEN_ANTI_SUAP')), ['YA', 'Y', 'TRUE', '1'], true);
        $tglKomitmen = $f('KOMITMEN_ANTI_SUAP_TANGGAL');
        $r['komitmen_at'] = null;
        if ($r['komitmen']) {
            $r['komitmen_at'] = $tglKomitmen !== '' ? self::tanggal($tglKomitmen) : $r['tanggal'];
            if ($r['komitmen_at'] === null) {
                $err[] = "Tanggal komitmen tidak dikenali ({$tglKomitmen})";
            }
        }

        // Jawaban survei Q1..Q16: semua diisi 1-4, atau semua kosong.
        $q = [];
        for ($i = 1; $i <= 16; $i++) {
            $q[$i] = $f('Q' . $i);
        }
        $terisi = array_filter($q, static fn ($v) => $v !== '');
        if ($terisi) {
            foreach ($q as $nomor => $v) {
                $nilai = filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4]]);
                if ($nilai === false) {
                    $err[] = "Jawaban survey Q{$nomor} harus angka 1-4 (ditemukan: " . ($v === '' ? 'kosong' : $v) . ')';
                } else {
                    $r['jawaban'][$nomor] = $nilai;
                }
            }
        }

        if ($err) {
            self::err($hasil, "Baris {$no}: " . implode('; ', $err));
            return null;
        }
        return $r;
    }

    // ---- helper normalisasi -------------------------------------------

    private static function jenisKelamin(string $v): string
    {
        return match (strtolower(trim($v))) {
            'l', 'laki-laki', 'laki laki', 'pria' => 'L',
            'p', 'perempuan', 'wanita' => 'P',
            default => strtoupper(trim($v)),
        };
    }

    private static function pendidikan(string $v): string
    {
        $v = strtoupper(str_replace([' ', '.', '-', '/'], '', $v));
        return self::ALIAS_PENDIDIKAN[$v] ?? $v;
    }

    private static function noHp(string $v): string
    {
        $v = trim($v, " \t'\"");
        // Excel sering membuang angka 0 di depan: 81234567890 -> 081234567890
        if (preg_match('/^8\d{8,12}$/', $v)) {
            $v = '0' . $v;
        }
        return $v;
    }

    /** Terima DD/MM/YYYY [HH:MM[:SS]], DD-MM-YYYY, YYYY-MM-DD [HH:MM:SS], atau ISO 8601. */
    private static function tanggal(string $v): ?string
    {
        $v = trim(str_replace(['.', ','], [':', ''], $v));
        foreach (['!d/m/Y H:i:s', '!d/m/Y H:i', '!d/m/Y', '!d-m-Y H:i:s', '!d-m-Y', '!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d'] as $fmt) {
            $d = \DateTimeImmutable::createFromFormat($fmt, $v);
            $e = \DateTimeImmutable::getLastErrors();
            if ($d && (!$e || ($e['warning_count'] === 0 && $e['error_count'] === 0))) {
                return $d->format('Y-m-d H:i:s');
            }
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}T/', $v)) {
            try {
                return (new \DateTimeImmutable($v))->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s');
            } catch (\Exception) {
            }
        }
        return null;
    }

    /**
     * Fungsi pencari id master: fn(jenis, nama): ?int. Pencocokan memakai
     * collation kolom di MySQL (sama dengan UNIQUE KEY-nya). Hasil disimpan
     * per teks persis, jadi aman di-cache: teks sama => hasil sama.
     */
    private static function pencariMaster(): \Closure
    {
        $stmt = [];
        foreach (self::TABEL_MASTER as $jenis => $tabel) {
            $stmt[$jenis] = Database::pdo()->prepare("SELECT id FROM {$tabel} WHERE nama = ? LIMIT 1");
        }
        $cache = [];
        return static function (string $jenis, string $nama) use ($stmt, &$cache): ?int {
            if (!array_key_exists($nama, $cache[$jenis] ?? [])) {
                $stmt[$jenis]->execute([$nama]);
                $id = $stmt[$jenis]->fetchColumn();
                $stmt[$jenis]->closeCursor();
                $cache[$jenis][$nama] = $id === false ? null : (int) $id;
            }
            return $cache[$jenis][$nama];
        };
    }

    /** nomor pertanyaan -> id (utamakan yang aktif). */
    private static function petaPertanyaan(): array
    {
        $map = [];
        foreach (Database::all('SELECT id, nomor FROM pertanyaan ORDER BY aktif DESC, id') as $r) {
            $map[(int) $r['nomor']] ??= (int) $r['id'];
        }
        for ($i = 1; $i <= 16; $i++) {
            if (!isset($map[$i])) {
                throw new \RuntimeException("Pertanyaan nomor {$i} belum ada di tabel pertanyaan; jalankan seed.sql.");
            }
        }
        return $map;
    }

    private static function err(array &$hasil, string $pesan): void
    {
        if (count($hasil['errors']) < self::MAKS_ERROR) {
            $hasil['errors'][] = $pesan;
        } elseif (count($hasil['errors']) === self::MAKS_ERROR) {
            $hasil['errors'][] = '... dan error lainnya (daftar dipotong).';
        }
    }

    private static function keUtf8(string $s): string
    {
        $s = preg_replace('/^\xEF\xBB\xBF/', '', $s) ?? $s; // buang BOM
        if (!mb_check_encoding($s, 'UTF-8')) {
            $s = mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
        }
        return str_replace(["\r\n", "\r"], "\n", $s);
    }

    /** @return array{0: list<array{baris:int,kolom:array}>, 1: string} */
    private static function pecahBaris(string $isi): array
    {
        $pertama = strtok($isi, "\n") ?: '';
        $pemisah = ';';
        if (substr_count($pertama, ';') === 0) {
            $pemisah = substr_count($pertama, "\t") > substr_count($pertama, ',') ? "\t" : ',';
        }

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $isi);
        rewind($fh);
        $out = [];
        $baris = 0;
        while (($kolom = fgetcsv($fh, null, $pemisah, '"', '')) !== false) {
            $baris++;
            if ($kolom === [null]) {
                continue; // baris kosong
            }
            $out[] = ['baris' => $baris, 'kolom' => $kolom];
        }
        fclose($fh);
        return [$out, $pemisah];
    }

    private static function bukaProteksi(string $v): string
    {
        // Kebalikan dari proteksi() saat export: buang tanda ' di depan =,+,-,@
        return preg_match("/^'[=+\-@]/", $v) ? substr($v, 1) : $v;
    }

    // ==================================================================
    // EXPORT
    // ==================================================================

    /** Tulis CSV ke output stream. */
    public static function tulis($out, array $tamu, array $jawabanPerSurvei): void
    {
        fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar
        fputcsv($out, self::HEADER, ';', '"', '');
        $no = 0;
        foreach ($tamu as $t) {
            $j = $t['survei_id'] ? ($jawabanPerSurvei[$t['survei_id']] ?? []) : [];
            $baris = [
                'NO'                         => ++$no,
                'TANGGAL'                    => self::fmtTanggal($t['tanggal']),
                'NAMA'                       => $t['nama_lengkap'],
                'NO HP'                      => $t['no_hp'],
                'INSTANSI'                   => $t['instansi'],
                'JABATAN'                    => $t['jabatan'],
                'ALAMAT'                     => $t['alamat'],
                'YANG DITUJU'                => $t['tujuan'],
                'KEPERLUAN'                  => $t['keperluan'],
                'KETERANGAN'                 => $t['keterangan'],
                'STATUS'                     => $t['status'],
                'CATATAN'                    => $t['catatan'],
                'KOMITMEN_ANTI_SUAP'         => $t['komitmen_anti_suap'] ? 'YA' : 'TIDAK',
                'KOMITMEN_ANTI_SUAP_TANGGAL' => $t['komitmen_at'] ? self::fmtTanggal($t['komitmen_at']) : '',
            ];
            for ($i = 1; $i <= 16; $i++) {
                $baris['Q' . $i] = $j[$i] ?? '';
            }
            $baris += [
                'SARAN'         => $t['kritik_saran'],
                'PENDIDIKAN'    => $t['pendidikan'],
                'JENIS_KELAMIN' => $t['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($t['jenis_kelamin'] === 'P' ? 'Perempuan' : ''),
                'UMUR'          => $t['umur'],
                'IKM'           => $t['nilai_ikm'] !== null ? number_format((float) $t['nilai_ikm'], 2, '.', '') : '',
            ];
            foreach (self::KOLOM_TEKS as $k) {
                $baris[$k] = self::proteksi((string) $baris[$k]);
            }
            fputcsv($out, array_values($baris), ';', '"', '');
        }
    }

    private static function fmtTanggal(string $dt): string
    {
        return (new \DateTimeImmutable($dt))->format('d/m/Y H:i:s');
    }

    /** Cegah CSV injection: teks yang diawali =,+,-,@ diberi awalan tanda kutip. */
    private static function proteksi(string $v): string
    {
        return $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'" . $v : $v;
    }
}
