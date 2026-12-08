<?php
/**
 * Data DEMO tamu + survei IKM agar dashboard, penilaian, dan laporan punya isi.
 *
 *   php bin/seed-demo.php                      -> 1 Jan tahun ini s/d hari ini
 *   php bin/seed-demo.php --dari=2026-01-01 --sampai=2026-12-08
 *   php bin/seed-demo.php --hapus              -> hapus SEMUA data demo (survei ikut terhapus)
 *   php bin/seed-demo.php --paksa              -> wajib bila APP_ENV=production
 *
 * Setiap tamu demo ditandai kolom catatan = MARKER, sehingga bisa dihapus
 * bersih tanpa menyentuh data asli. Nomor HP memakai awalan 0800 (bukan
 * nomor seluler yang dialokasikan) agar tidak mengenai orang sungguhan.
 * Hasil acak deterministik (--seed), jadi menjalankan ulang memberi data sama.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Config;
use App\Database;
use App\Services\Audit;
use App\Services\Ikm;

const MARKER = 'DATA DEMO - bin/seed-demo.php';

$opt = getopt('', ['dari::', 'sampai::', 'hapus', 'paksa', 'seed::']);

if (Config::get('app.env') === 'production' && !isset($opt['paksa'])) {
    fwrite(STDERR, "APP_ENV=production. Tambahkan --paksa bila memang ingin mengubah data demo di server ini.\n");
    exit(1);
}

if (isset($opt['hapus'])) {
    $n = Database::run('DELETE FROM tamu WHERE catatan = ?', [MARKER])->rowCount();
    Audit::log('cli.seed_demo_hapus', ['tamu' => $n]);
    echo "Data demo dihapus: {$n} tamu (beserta survei & jawabannya).\n";
    exit(0);
}

$ada = (int) Database::value('SELECT COUNT(*) FROM tamu WHERE catatan = ?', [MARKER]);
if ($ada > 0) {
    fwrite(STDERR, "Sudah ada {$ada} tamu demo. Jalankan dulu: php bin/seed-demo.php --hapus\n");
    exit(1);
}

$tz = new DateTimeZone(date_default_timezone_get());
$sekarang = new DateTimeImmutable('now', $tz);
$dari = new DateTimeImmutable(($opt['dari'] ?? $sekarang->format('Y') . '-01-01') . ' 00:00:00', $tz);
$sampai = new DateTimeImmutable(($opt['sampai'] ?? $sekarang->format('Y-m-d')) . ' 23:59:59', $tz);
if ($sampai > $sekarang) {
    $sampai = $sekarang; // tidak membuat kunjungan di masa depan
}
mt_srand((int) ($opt['seed'] ?? 2026));

// ---------------------------------------------------------------- referensi
$keperluan = Database::all('SELECT id, nama FROM ref_keperluan WHERE aktif = 1 ORDER BY urutan, id');
$tujuan = Database::all('SELECT id, nama FROM ref_tujuan WHERE aktif = 1 ORDER BY urutan, id');
$pertanyaan = Database::all('SELECT id, nomor FROM pertanyaan WHERE aktif = 1 ORDER BY nomor, id');
if (!$keperluan || !$tujuan || !$pertanyaan) {
    fwrite(STDERR, "Master data kosong. Jalankan database/seed.sql terlebih dahulu.\n");
    exit(1);
}
$adminId = Database::value("SELECT id FROM users WHERE role = 'admin' AND aktif = 1 ORDER BY id LIMIT 1");
$adminId = $adminId === null ? null : (int) $adminId;

// Bobot keperluan (nama yang tidak tercantum = bobot 2). Musiman diatur di bawah.
$bobotKeperluan = [
    'Konsultasi' => 14, 'Kenaikan Pangkat' => 9, 'Cuti' => 9, 'Berkala' => 8, 'TPP' => 8,
    'SKP' => 6, 'Berkas PNS' => 6, 'Mutasi' => 5, 'Pensiun' => 5, 'Izin Belajar' => 4,
    'Karis Karsu' => 4, 'Pelatihan' => 4, 'Jafung' => 3, 'Berkas CPNS' => 3, 'Lainnya' => 3,
    'Tugas Belajar' => 2, 'Setya Lencana' => 2, 'ASN Berahlak' => 2, 'Perceraian' => 1,
];
// Pejabat struktural lebih sering dituju dibanding staf.
$bobotTujuan = static fn (string $nama): int => str_starts_with($nama, 'Kepala') || str_starts_with($nama, 'Sekretaris') ? 6 : 2;

// Libur nasional & cuti bersama 2026 (perkiraan, cukup untuk data demo).
$libur = array_flip([
    '2026-01-01', '2026-01-16', '2026-02-17', '2026-03-18', '2026-03-19', '2026-03-20',
    '2026-03-21', '2026-03-23', '2026-03-24', '2026-04-03', '2026-05-01', '2026-05-14',
    '2026-05-15', '2026-05-27', '2026-06-01', '2026-06-16', '2026-08-17', '2026-08-25',
    '2026-12-24', '2026-12-25',
]);

$namaL = ['Ahmad', 'Muhammad', 'Akhmad', 'Rahmadi', 'Syahrani', 'Fahrul', 'Rizky', 'Budi', 'Hendra', 'Fauzan', 'Arief', 'Rusdiansyah', 'Gusti', 'Hairul', 'Saipul', 'Abdul', 'Irfan', 'Taufik', 'Yusuf', 'Rahman', 'Junaidi', 'Hamdan', 'Fikri', 'Ridwan', 'Anang', 'Zainal', 'Noor', 'Mukhlis', 'Supian', 'Iwan'];
$namaP = ['Siti', 'Nur', 'Rahmah', 'Fitriani', 'Aulia', 'Hayati', 'Mariana', 'Rina', 'Dewi', 'Nurul', 'Salmah', 'Halimah', 'Yuliana', 'Normila', 'Rusmini', 'Masitah', 'Erna', 'Hj. Aminah', 'Fatimah', 'Lailatul', 'Raudah', 'Nadia', 'Annisa', 'Mahmudah', 'Wahyuni', 'Sri', 'Herlina', 'Diana', 'Hasanah', 'Zubaidah'];
$belakangUmum = ['Rahman', 'Hidayat', 'Fahmi', 'Ramadhani', 'Rizal', 'Mahdi', 'Anwar', 'Noor', 'Effendi', 'Gazali', 'Hasbullah', 'Rosyadi', 'Arsyad', 'Husin', 'Jamal', 'Ilmi', 'Ansyari'];
$belakangL = array_merge($belakangUmum, ['Saputra', 'Wahyudi', 'Syarifuddin', 'Maulana', 'Kurniawan', 'Pratama']);
$belakangP = array_merge($belakangUmum, ['Lestari', 'Hasanah', 'Yanti', 'Sari', 'Aini', 'Rahmawati', 'Zakiah']);
$kecamatan = ['Kandangan', 'Sungai Raya', 'Padang Batung', 'Loksado', 'Telaga Langsat', 'Angkinang', 'Simpur', 'Kalumpang', 'Daha Selatan', 'Daha Utara', 'Daha Barat'];
$desa = ['Kandangan Kota', 'Jambu Hilir', 'Baluti', 'Gambah', 'Tibung Raya', 'Amawang Kanan', 'Sungai Paring', 'Negara', 'Bayanan', 'Karang Jawa', 'Hamalau', 'Asam', 'Wasah Hilir', 'Ulin', 'Malinau', 'Banjarbaru Pemukiman'];
$instansiPola = [ // [nama, bobot, kelompok jabatan]
    ['Dinas Pendidikan dan Kebudayaan', 8, 'umum'], ['Dinas Kesehatan', 6, 'kes'], ['RSUD Hasan Basry Kandangan', 6, 'kes'],
    ['Sekretariat Daerah', 5, 'umum'], ['Badan Keuangan dan Aset Daerah', 3, 'umum'], ['Dinas Pekerjaan Umum dan Penataan Ruang', 3, 'umum'],
    ['Dinas Sosial', 2, 'umum'], ['Dinas Pertanian', 3, 'umum'], ['Dinas Kependudukan dan Pencatatan Sipil', 2, 'umum'],
    ['Inspektorat Daerah', 2, 'umum'], ['Bappelitbangda', 2, 'umum'], ['Satpol PP dan Damkar', 2, 'umum'], ['Dinas Perhubungan', 2, 'umum'],
    ['Kecamatan {kec}', 7, 'kec'], ['Puskesmas {kec}', 7, 'kes'], ['SDN {sd} {kec}', 12, 'guru'], ['SMPN {smp} {kec}', 6, 'guru'],
    ['Kelurahan Kandangan Kota', 1, 'kec'], ['Desa {desa}', 3, 'desa'], ['Umum / Perorangan', 3, 'perorangan'],
];
$jabatanPola = [ // per kelompok: [jabatan, bobot]
    'guru' => [['Guru Ahli Pertama', 8], ['Guru Ahli Muda', 7], ['Guru Ahli Madya', 2], ['Kepala Sekolah', 2], ['Pengadministrasi Perkantoran', 1]],
    'kes' => [['Perawat Terampil', 5], ['Perawat Ahli Pertama', 3], ['Bidan Ahli Pertama', 4], ['Dokter Ahli Pertama', 2], ['Apoteker Ahli Pertama', 1], ['Pengadministrasi Perkantoran', 2]],
    'kec' => [['Pengadministrasi Perkantoran', 5], ['Penata Layanan Operasional', 4], ['Kepala Seksi', 2], ['Sekretaris Camat', 1], ['Bendahara', 1]],
    'desa' => [['Kepala Desa', 2], ['Sekretaris Desa', 3], ['Perangkat Desa', 3]],
    'umum' => [['Pengadministrasi Perkantoran', 7], ['Penata Layanan Operasional', 5], ['Pengolah Data dan Informasi', 4], ['Analis Kebijakan Ahli Muda', 2], ['Kepala Seksi', 2], ['Kepala Sub Bagian Umum', 2], ['Bendahara', 2], ['Operator Layanan Operasional', 3], ['Pranata Komputer', 1]],
    'perorangan' => [['', 1]],
];
$kritikPola = [
    'Pelayanan sudah baik dan petugas ramah, pertahankan.',
    'Proses cepat, terima kasih BKPSDM.',
    'Mohon ruang tunggu ditambah kursi dan pendingin ruangan.',
    'Informasi persyaratan sebaiknya diumumkan juga lewat media sosial resmi.',
    'Antrean di jam istirahat agak lama, mohon ada petugas pengganti.',
    'Petugas sangat membantu menjelaskan alur kenaikan pangkat.',
    'Tempat parkir perlu diperluas.',
    'Sudah bebas pungli, sangat diapresiasi.',
    'Mohon status berkas bisa dipantau secara online.',
    'Toilet tamu perlu lebih dijaga kebersihannya.',
    'Pelayanan konsultasi jelas dan tidak berbelit.',
    'Jam layanan mohon ditempel di depan pintu masuk.',
    'Semoga sistem antrean nomor bisa diterapkan.',
    'Respon petugas cepat, terima kasih.',
    'Mohon disediakan formulir contoh pengisian berkas.',
];
// Selisih rata-rata skor per nomor pertanyaan (1-16): sarana & waktu sedikit lebih rendah,
// pungli/calo/imbalan lebih tinggi (sejalan dengan komitmen anti-suap).
$offsetSoal = [1 => -0.10, 2 => 0.00, 3 => -0.05, 4 => -0.05, 5 => 0.10, 6 => -0.20, 7 => 0.15, 8 => 0.25,
    9 => 0.25, 10 => 0.05, 11 => -0.05, 12 => 0.10, 13 => 0.10, 14 => 0.25, 15 => -0.10, 16 => -0.30];

// ---------------------------------------------------------------- helper acak
$acak = static fn (): float => mt_rand() / mt_getrandmax();
$pilih = static fn (array $a) => $a[mt_rand(0, count($a) - 1)];
$gauss = static function (float $mean, float $sd) use ($acak): float {
    $u = max($acak(), 1e-9);
    return $mean + $sd * sqrt(-2 * log($u)) * cos(2 * M_PI * $acak());
};
$berbobot = static function (array $items, callable $bobot) use ($acak) {
    $total = 0;
    foreach ($items as $it) {
        $total += $bobot($it);
    }
    $r = $acak() * $total;
    foreach ($items as $it) {
        $r -= $bobot($it);
        if ($r <= 0) {
            return $it;
        }
    }
    return end($items);
};

// ---------------------------------------------------------------- generator
$stmtTamu = Database::pdo()->prepare(
    'INSERT INTO tamu (tanggal, nama_lengkap, instansi, jabatan, no_hp, alamat, jenis_kelamin, umur, pendidikan,
        keperluan_id, tujuan_id, keterangan, catatan, komitmen_anti_suap, komitmen_at, status, sumber,
        created_by, created_at, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, \'form\', ?, ?, ?)'
);
$stmtSurvei = Database::pdo()->prepare(
    'INSERT INTO survei (tamu_id, kritik_saran, nilai_ikm, created_by, created_at) VALUES (?, ?, ?, ?, ?)'
);
$stmtJawab = Database::pdo()->prepare('INSERT INTO survei_jawaban (survei_id, pertanyaan_id, nilai) VALUES (?, ?, ?)');

$jumlahTamu = 0;
$jumlahSurvei = 0;
$hariIni = $sekarang->format('Y-m-d');
$totalHari = max(1, (int) $dari->diff($sampai)->days);

Database::pdo()->beginTransaction();
try {
    for ($hari = $dari; $hari <= $sampai; $hari = $hari->modify('+1 day')) {
        $tgl = $hari->format('Y-m-d');
        $dow = (int) $hari->format('N'); // 1 = Senin
        if ($dow >= 6 || isset($libur[$tgl])) {
            continue;
        }
        $bulan = (int) $hari->format('n');
        // Ramai di awal tahun (SKP), periode kenaikan pangkat (Mar-Apr, Sep-Okt), dan Desember.
        $musim = in_array($bulan, [1, 3, 4, 9, 10, 12], true) ? 1.3 : 1.0;
        $harian = ($dow === 1 ? 1.25 : ($dow === 5 ? 0.7 : 1.0)) * $musim;
        $n = max(2, (int) round($gauss(8 * $harian, 2.5)));
        // Kepuasan perlahan naik sepanjang tahun (efek perbaikan layanan).
        $tren = 0.35 * ((int) $dari->diff($hari)->days / $totalHari);

        $jamList = [];
        for ($i = 0; $i < $n; $i++) {
            // Jam layanan 08:00-15:30, Jumat sampai 11:00.
            $mulai = 8 * 60;
            $akhir = $dow === 5 ? 11 * 60 : 15 * 60 + 30;
            $jamList[] = mt_rand($mulai, $akhir);
        }
        sort($jamList);

        foreach ($jamList as $menit) {
            $waktu = $hari->setTime(intdiv($menit, 60), $menit % 60, mt_rand(0, 59));
            if ($waktu > $sekarang) {
                break;
            }
            $jk = $acak() < 0.55 ? 'P' : 'L';
            $nama = $jk === 'L' ? $pilih($namaL) . ' ' . $pilih($belakangL) : $pilih($namaP) . ' ' . $pilih($belakangP);
            $kec = $pilih($kecamatan);
            [$inst, , $kelompok] = $berbobot($instansiPola, static fn ($x) => $x[1]);
            $inst = strtr($inst, ['{kec}' => $kec, '{sd}' => (string) mt_rand(1, 12), '{smp}' => (string) mt_rand(1, 4), '{desa}' => $pilih($desa)]);
            $jab = $berbobot($jabatanPola[$kelompok], static fn ($x) => $x[1])[0];
            $umur = (int) min(60, max(21, round($gauss(39, 9))));
            $pend = $berbobot(
                [['SMA', 14], ['D3', 10], ['S1', 52], ['S2', 18], ['D1', 2], ['D2', 2], ['SMP', 1], ['S3', 1]],
                static fn ($x) => $x[1]
            )[0];
            $kep = $berbobot($keperluan, static function ($k) use ($bobotKeperluan, $bulan) {
                $b = $bobotKeperluan[$k['nama']] ?? 2;
                if ($k['nama'] === 'Kenaikan Pangkat' && in_array($bulan, [3, 4, 9, 10], true)) {
                    $b *= 3;
                }
                if ($k['nama'] === 'SKP' && in_array($bulan, [1, 12], true)) {
                    $b *= 3;
                }
                if ($k['nama'] === 'Pensiun' && $bulan === 12) {
                    $b *= 2;
                }
                return $b;
            });
            $tuj = $berbobot($tujuan, static fn ($t) => $bobotTujuan($t['nama']));
            $ket = $kep['nama'] === 'Lainnya'
                ? $pilih(['Legalisir SK', 'Konfirmasi data SIASN', 'Pengambilan SK', 'Menyerahkan surat dari kecamatan'])
                : ($acak() < 0.15 ? $pilih(['Membawa berkas lengkap', 'Konsultasi lanjutan', 'Mengambil SK', 'Perbaikan data']) : null);
            $hp = '0800' . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
            $alamat = 'Desa ' . $pilih($desa) . ', Kec. ' . $kec;

            // Hari ini: makin dekat ke jam sekarang makin banyak yang masih diproses.
            // 14 hari terakhir: sebagian berkas belum tuntas. Lebih lama: hampir semua selesai.
            $umurHari = (int) $hari->diff($sekarang)->days;
            if ($tgl === $hariIni) {
                $selisih = ($sekarang->getTimestamp() - $waktu->getTimestamp()) / 60;
                $status = $selisih > 90 ? 'selesai' : ($selisih > 30 ? 'diterima' : 'menunggu');
            } elseif ($umurHari <= 14) {
                $belum = 0.35 * (1 - $umurHari / 15); // makin baru makin banyak yang belum selesai
                $r = $acak();
                $status = $r < $belum * 0.45 ? 'menunggu' : ($r < $belum ? 'diterima' : 'selesai');
            } else {
                $status = $acak() < 0.99 ? 'selesai' : 'diterima';
            }
            $ts = $waktu->format('Y-m-d H:i:s');
            $stmtTamu->execute([
                $ts, $nama, $inst, $jab !== '' ? $jab : null, $hp, $alamat, $jk, $umur, $pend,
                (int) $kep['id'], (int) $tuj['id'], $ket, MARKER, $ts, $status, $adminId, $ts, $ts,
            ]);
            $tamuId = (int) Database::pdo()->lastInsertId();
            $jumlahTamu++;

            // ~78% tamu yang selesai mengisi survei.
            if ($status !== 'selesai' || $acak() >= 0.78) {
                continue;
            }
            $dasar = $gauss(3.20 + $tren, 0.28);
            $jawaban = [];
            foreach ($pertanyaan as $q) {
                $v = (int) round($gauss($dasar + ($offsetSoal[(int) $q['nomor']] ?? 0), 0.42));
                $jawaban[(int) $q['id']] = max(1, min(4, $v));
            }
            $kritik = $acak() < 0.35 ? $pilih($kritikPola) : null;
            $waktuSurvei = $waktu->modify('+' . mt_rand(15, 75) . ' minutes');
            if ($waktuSurvei > $sekarang) {
                $waktuSurvei = $sekarang;
            }
            $stmtSurvei->execute([$tamuId, $kritik, Ikm::dariJawaban($jawaban), $adminId, $waktuSurvei->format('Y-m-d H:i:s')]);
            $surveiId = (int) Database::pdo()->lastInsertId();
            foreach ($jawaban as $pid => $nilai) {
                $stmtJawab->execute([$surveiId, $pid, $nilai]);
            }
            $jumlahSurvei++;
        }
    }
    Database::pdo()->commit();
} catch (\Throwable $e) {
    Database::pdo()->rollBack();
    fwrite(STDERR, 'Gagal, tidak ada data yang disimpan: ' . $e->getMessage() . "\n");
    exit(1);
}

Audit::log('cli.seed_demo', ['tamu' => $jumlahTamu, 'survei' => $jumlahSurvei, 'dari' => $dari->format('Y-m-d'), 'sampai' => $sampai->format('Y-m-d')]);
printf(
    "Data demo dibuat: %d tamu, %d survei (%s s/d %s).\nHapus kapan saja: php bin/seed-demo.php --hapus\n",
    $jumlahTamu, $jumlahSurvei, $dari->format('d-m-Y'), $sampai->format('d-m-Y H:i')
);
