<?php
/**
 * Kalibrasi survei DEMO agar riwayat IKM per bulan 2026 mengikuti baseline resmi.
 *
 *   php bin/kalibrasi-ikm.php --cek       -> hanya tampilkan IKM per bulan saat ini
 *   php bin/kalibrasi-ikm.php             -> terapkan target (lokal)
 *   php bin/kalibrasi-ikm.php --paksa     -> wajib bila APP_ENV=production
 *
 * Baseline Januari-Juni: infografis "Nilai IKM Unit Layanan BKPSDM Tahun 2026
 * Januari - Juni" (bkp-sdm.hulusungaiselatankab.go.id, terbit 24 Juli 2026):
 * nilai IKM, jumlah responden, dan komposisi jenis kelamin per bulan.
 * Juli-Desember: proyeksi tren naik yang melambat (mendekati batas atas),
 * bukan data resmi. Desember memakai responden yang sudah ada (bulan berjalan).
 *
 * Hanya survei milik tamu demo (tamu.catatan = MARKER bin/seed-demo.php) yang
 * dibuat/diubah/dihapus. Survei asli tidak disentuh, tetapi ikut dihitung
 * sehingga IKM bulanan gabungan tetap tepat sasaran.
 * Deterministik (--seed); menjalankan ulang memberi hasil yang sama.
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
use App\Services\Periode;
use App\Services\StatistikIkm;

const MARKER = 'DATA DEMO - bin/seed-demo.php';
const TAHUN = 2026;

// bulan => [IKM, responden (null = semua yang tersedia, maks 100), laki-laki, perempuan]
const TARGET = [
    1  => [97.75, 100, 34, 66],   // resmi
    2  => [97.88, 100, 46, 54],   // resmi
    3  => [97.92, 150, 36, 114],  // resmi
    4  => [98.00, 100, 44, 56],   // resmi
    5  => [98.75, 100, 48, 52],   // resmi
    6  => [98.75, 50, 19, 31],    // resmi
    7  => [98.89, 100, null, null], // proyeksi
    8  => [99.00, 100, null, null],
    9  => [99.09, 100, null, null],
    10 => [99.17, 100, null, null],
    11 => [99.23, 100, null, null],
    12 => [99.28, null, null, null],
];

$opt = getopt('', ['cek', 'paksa', 'seed::']);

/** IKM per bulan memakai rumus aplikasi yang sama (StatistikIkm). */
$laporan = static function (): array {
    $out = [];
    foreach (array_keys(TARGET) as $b) {
        $awal = sprintf('%d-%02d-01', TAHUN, $b);
        $akhir = (new DateTimeImmutable($awal))->format('Y-m-t');
        $h = StatistikIkm::hitung(new Periode($awal, $akhir), 0);
        $out[$b] = $h;
    }
    return $out;
};
$cetak = static function (array $hasil): void {
    printf("%-7s %8s %8s %6s %6s\n", 'Bulan', 'IKM', 'Target', 'Resp', 'L/P');
    foreach ($hasil as $b => $h) {
        $g = $h['gender'] ?? [];
        printf("%-7s %8.2f %8.2f %6d %6s\n", sprintf('%02d', $b), $h['nilai_ikm'], TARGET[$b][0], $h['responden'],
            ($g['L'] ?? 0) . '/' . ($g['P'] ?? 0));
    }
};

if (isset($opt['cek'])) {
    $cetak($laporan());
    exit(0);
}
if (Config::get('app.env') === 'production' && !isset($opt['paksa'])) {
    fwrite(STDERR, "APP_ENV=production. Tambahkan --paksa bila memang ingin mengubah survei demo di server ini.\n");
    exit(1);
}

mt_srand((int) ($opt['seed'] ?? 2026));
$pertanyaan = Database::all('SELECT id, nomor FROM pertanyaan WHERE aktif = 1 ORDER BY nomor, id');
$q = count($pertanyaan);
if ($q === 0) {
    fwrite(STDERR, "Tidak ada pertanyaan aktif.\n");
    exit(1);
}
$adminId = Database::value("SELECT id FROM users WHERE role = 'admin' AND aktif = 1 ORDER BY id LIMIT 1");
$adminId = $adminId === null ? null : (int) $adminId;
$sekarang = new DateTimeImmutable('now');

// Unsur yang wajar sedikit lebih rendah (sarana, waktu, penanganan pengaduan)
// lebih sering mendapat nilai 3. Bobot = peluang relatif "turun satu poin".
$bobotTurun = [1 => 1.3, 2 => 1.0, 3 => 1.1, 4 => 1.1, 5 => 0.8, 6 => 1.6, 7 => 0.7, 8 => 0.5,
    9 => 0.5, 10 => 0.9, 11 => 1.1, 12 => 0.8, 13 => 0.8, 14 => 0.5, 15 => 1.3, 16 => 1.8];

/**
 * Cari jumlah total skor S (untuk N responden demo + survei asli) yang
 * menghasilkan IKM tepat target setelah pembulatan 2 desimal.
 * @return int|null S untuk responden demo saja
 */
$cariSkor = static function (float $target, int $nDemo, int $nAsli, int $sAsli, int $q): ?int {
    $n = $nDemo + $nAsli;
    $ideal = (int) round($target / 25 * $q * $n) - $sAsli;
    foreach ([0, -1, 1, -2, 2, -3, 3] as $d) {
        $s = $ideal + $d;
        if ($s < $nDemo * $q || $s > $nDemo * $q * 4) {
            continue;
        }
        // Simulasi rumus aplikasi: rata-rata seluruh jawaban x 25 (semua menjawab semua soal).
        if (round(($s + $sAsli) / ($q * $n) * 25, 2) === round($target, 2)) {
            return $s;
        }
    }
    return null;
};

$stmtSurvei = Database::pdo()->prepare('INSERT INTO survei (tamu_id, kritik_saran, nilai_ikm, created_by, created_at) VALUES (?, NULL, ?, ?, ?)');
$stmtJawab = Database::pdo()->prepare('INSERT INTO survei_jawaban (survei_id, pertanyaan_id, nilai) VALUES (?, ?, ?)');
$ringkas = [];

Database::pdo()->beginTransaction();
try {
    foreach (TARGET as $bulan => [$ikm, $resp, $kuotaL, $kuotaP]) {
        $awal = sprintf('%d-%02d-01 00:00:00', TAHUN, $bulan);
        $akhir = (new DateTimeImmutable($awal))->modify('+1 month')->format('Y-m-d 00:00:00');

        // Survei asli (bukan demo) pada bulan ini: tetap, tapi ikut dihitung.
        $asli = Database::one(
            'SELECT COUNT(DISTINCT s.id) AS n, COALESCE(SUM(j.nilai), 0) AS s
               FROM survei s JOIN tamu t ON t.id = s.tamu_id JOIN survei_jawaban j ON j.survei_id = s.id
              WHERE (t.catatan IS NULL OR t.catatan <> ?) AND s.created_at >= ? AND s.created_at < ?',
            [MARKER, $awal, $akhir]
        );
        $nAsli = (int) $asli['n'];
        $sAsli = (int) $asli['s'];

        // Kandidat: tamu demo berstatus selesai pada bulan ini (survei dicatat di hari yang sama).
        $pool = Database::all(
            "SELECT t.id, t.tanggal, t.jenis_kelamin, s.id AS survei_id
               FROM tamu t LEFT JOIN survei s ON s.tamu_id = t.id
              WHERE t.catatan = ? AND t.status = 'selesai' AND t.tanggal >= ? AND t.tanggal < ?
           ORDER BY t.tanggal, t.id",
            [MARKER, $awal, $akhir]
        );
        if (!$pool) {
            $ringkas[$bulan] = 'tidak ada tamu demo';
            continue;
        }
        // Acak deterministik; utamakan yang sudah punya survei agar perubahan minimal.
        $urut = [];
        foreach ($pool as $p) {
            $urut[] = [($p['survei_id'] ? 0 : 1), mt_rand(), $p];
        }
        usort($urut, static fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $pool = array_column($urut, 2);

        $nDemo = min(count($pool), max(0, ($resp ?? min(100, count($pool) + $nAsli)) - $nAsli));
        // Pilih responden sesuai kuota jenis kelamin (bila ada), sisanya bebas.
        $pilih = [];
        if ($kuotaL !== null) {
            $sisaL = max(0, $kuotaL - (int) Database::value(
                "SELECT COUNT(*) FROM survei s JOIN tamu t ON t.id = s.tamu_id WHERE (t.catatan IS NULL OR t.catatan <> ?) AND t.jenis_kelamin = 'L' AND s.created_at >= ? AND s.created_at < ?",
                [MARKER, $awal, $akhir]
            ));
            $sisaP = $nDemo - $sisaL;
            foreach ($pool as $p) {
                if ($p['jenis_kelamin'] === 'L' && $sisaL > 0) {
                    $pilih[$p['id']] = $p;
                    $sisaL--;
                } elseif ($p['jenis_kelamin'] === 'P' && $sisaP > 0) {
                    $pilih[$p['id']] = $p;
                    $sisaP--;
                }
            }
        }
        foreach ($pool as $p) { // isi kekurangan (kuota tak terpenuhi atau tanpa kuota)
            if (count($pilih) >= $nDemo) {
                break;
            }
            $pilih[$p['id']] ??= $p;
        }

        // Pastikan IKM tepat bisa dicapai; bila tidak, geser jumlah responden sedikit.
        $s = $cariSkor($ikm, count($pilih), $nAsli, $sAsli, $q);
        for ($geser = 1; $s === null && $geser <= 5; $geser++) {
            array_pop($pilih);
            $s = $cariSkor($ikm, count($pilih), $nAsli, $sAsli, $q);
        }
        if ($s === null) {
            throw new RuntimeException("Bulan {$bulan}: IKM {$ikm} tidak dapat dicapai tepat.");
        }

        // Hapus survei demo yang tidak terpilih (jawaban ikut terhapus via FK CASCADE).
        $hapus = array_values(array_filter(array_map(
            static fn ($p) => isset($pilih[$p['id']]) ? null : $p['survei_id'], $pool
        )));
        foreach (array_chunk($hapus, 500) as $c) {
            Database::run('DELETE FROM survei WHERE id IN (' . implode(',', array_fill(0, count($c), '?')) . ')', $c);
        }

        // Bagikan "pengurangan" dari nilai 4: total turun = N*q*4 - S, tiap jawaban paling rendah 2.
        $n = count($pilih);
        $jawab = array_fill(0, $n, array_fill(0, $q, 4));
        $turun = $n * $q * 4 - $s;
        $bobot = array_map(static fn ($p) => $bobotTurun[(int) $p['nomor']] ?? 1.0, $pertanyaan);
        $totalBobot = array_sum($bobot);
        while ($turun > 0) {
            $i = mt_rand(0, $n - 1);
            $r = mt_rand() / mt_getrandmax() * $totalBobot;
            $k = 0;
            while ($k < $q - 1 && ($r -= $bobot[$k]) > 0) {
                $k++;
            }
            // Nilai 2 jarang: hanya bila jawaban sudah 3 dan peluang kecil.
            if ($jawab[$i][$k] === 4 || ($jawab[$i][$k] === 3 && mt_rand(1, 100) <= 4)) {
                $jawab[$i][$k]--;
                $turun--;
            }
        }

        // Tulis ulang jawaban survei terpilih (buat survei baru bila tamu belum punya).
        $idx = 0;
        foreach ($pilih as $p) {
            $nilaiPerId = [];
            foreach ($pertanyaan as $k => $qq) {
                $nilaiPerId[(int) $qq['id']] = $jawab[$idx][$k];
            }
            $ikmResp = Ikm::dariJawaban($nilaiPerId);
            if ($p['survei_id']) {
                $sid = (int) $p['survei_id'];
                Database::run('UPDATE survei SET nilai_ikm = ? WHERE id = ?', [$ikmResp, $sid]);
                Database::run('DELETE FROM survei_jawaban WHERE survei_id = ?', [$sid]);
            } else {
                $waktu = (new DateTimeImmutable($p['tanggal']))->modify('+' . mt_rand(15, 75) . ' minutes');
                if ($waktu > $sekarang) {
                    $waktu = $sekarang;
                }
                $stmtSurvei->execute([(int) $p['id'], $ikmResp, $adminId, $waktu->format('Y-m-d H:i:s')]);
                $sid = (int) Database::pdo()->lastInsertId();
            }
            foreach ($nilaiPerId as $pid => $v) {
                $stmtJawab->execute([$sid, $pid, $v]);
            }
            $idx++;
        }
        $ringkas[$bulan] = ['responden' => $n + $nAsli, 'asli' => $nAsli, 'dihapus' => count($hapus)];
    }
    Database::pdo()->commit();
} catch (Throwable $e) {
    Database::pdo()->rollBack();
    fwrite(STDERR, 'Gagal, tidak ada perubahan: ' . $e->getMessage() . "\n");
    exit(1);
}

Audit::log('cli.kalibrasi_ikm', ['tahun' => TAHUN, 'bulan' => $ringkas]);
$hasil = $laporan();
$cetak($hasil);
$meleset = array_filter($hasil, static fn ($h, $b) => round($h['nilai_ikm'], 2) !== round(TARGET[$b][0], 2), ARRAY_FILTER_USE_BOTH);
if ($meleset) {
    fwrite(STDERR, 'PERINGATAN: IKM meleset dari target pada bulan ' . implode(', ', array_keys($meleset)) . "\n");
    exit(2);
}
echo "Semua bulan tepat sasaran.\n";
