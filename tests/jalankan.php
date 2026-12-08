<?php
/**
 * Test otomatis SIWANITA, tanpa dependensi (tidak perlu Composer/PHPUnit).
 *
 *   php tests/jalankan.php              unit + integrasi
 *   php tests/jalankan.php --unit       unit saja (tanpa database)
 *
 * Integrasi membuat DATABASE SEMENTARA (siwanita_test_<acak>), menjalankan
 * server bawaan PHP di port acak, menguji lewat HTTP, lalu menghapus database
 * itu lagi. Database & .env asli tidak disentuh. Kredensial MySQL diambil dari
 * TEST_DB_HOST/TEST_DB_PORT/TEST_DB_USER/TEST_DB_PASS, atau dari .env proyek.
 * Butuh ekstensi curl & pdo_mysql, dan user MySQL yang boleh CREATE DATABASE.
 *
 * Kode keluar 0 = semua lulus, 1 = ada yang gagal.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

// Jangan pakai penangan error halaman dari bootstrap: test melapor sendiri.
restore_exception_handler();
// Warning/notice dijadikan exception supaya tidak lolos diam-diam.
set_error_handler(static function (int $no, string $pesan, string $file, int $baris): bool {
    if (!(error_reporting() & $no)) {
        return false; // dibungkam dengan @ secara sengaja
    }
    throw new ErrorException($pesan, 0, $no, $file, $baris);
});

final class Uji
{
    public static int $lulus = 0;
    /** @var list<string> */
    public static array $gagal = [];
    public static string $bagian = '';

    public static function bagian(string $nama): void
    {
        self::$bagian = $nama;
        echo PHP_EOL . "== {$nama}" . PHP_EOL;
    }

    public static function kasus(string $nama, callable $fn): void
    {
        try {
            $fn();
            self::$lulus++;
            echo "  ✓ {$nama}" . PHP_EOL;
        } catch (\Throwable $e) {
            $info = $e instanceof GagalUji ? $e->getMessage() : $e::class . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
            self::$gagal[] = self::$bagian . ' › ' . $nama . ' — ' . $info;
            echo "  ✗ {$nama}" . PHP_EOL . "      {$info}" . PHP_EOL;
        }
    }
}

final class GagalUji extends \RuntimeException
{
}

function sama(mixed $harap, mixed $dapat, string $pesan = ''): void
{
    if ($harap !== $dapat) {
        throw new GagalUji(($pesan ? "{$pesan}: " : '') . 'harap ' . var_export($harap, true) . ', dapat ' . var_export($dapat, true));
    }
}

function benar(bool $kondisi, string $pesan): void
{
    if (!$kondisi) {
        throw new GagalUji($pesan);
    }
}

/** Jalankan fn dan pastikan melempar exception kelas tertentu (opsional: status HTTP). */
function harusGagal(callable $fn, string $kelas, ?int $status = null): void
{
    try {
        $fn();
    } catch (\Throwable $e) {
        benar($e instanceof $kelas, "harap {$kelas}, dapat " . $e::class . ': ' . $e->getMessage());
        if ($status !== null) {
            sama($status, $e->status ?? null, 'status');
        }
        return;
    }
    throw new GagalUji("harap {$kelas} dilempar, ternyata tidak");
}

$hanyaUnit = in_array('--unit', $argv, true);

require __DIR__ . '/unit.php';
if (!$hanyaUnit) {
    require __DIR__ . '/integrasi.php';
}

$total = Uji::$lulus + count(Uji::$gagal);
echo PHP_EOL . str_repeat('-', 60) . PHP_EOL;
echo 'Lulus ' . Uji::$lulus . " dari {$total}" . ($hanyaUnit ? ' (unit saja)' : '') . PHP_EOL;
foreach (Uji::$gagal as $g) {
    echo "  GAGAL: {$g}" . PHP_EOL;
}
exit(Uji::$gagal ? 1 : 0);
