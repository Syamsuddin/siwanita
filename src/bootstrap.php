<?php
/**
 * Titik awal semua skrip (halaman, API, CLI).
 * Memuat autoloader, konfigurasi, zona waktu, dan penanganan error.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

// Autoloader: pakai Composer bila ada, kalau tidak pakai PSR-4 sederhana
// untuk namespace App\ -> src/.
if (is_file(APP_ROOT . '/vendor/autoload.php')) {
    require APP_ROOT . '/vendor/autoload.php';
} else {
    spl_autoload_register(static function (string $class): void {
        if (str_starts_with($class, 'App\\')) {
            $file = APP_ROOT . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
}

require_once APP_ROOT . '/src/helpers.php';

$config = require APP_ROOT . '/src/config.php';
App\Core\Config::load($config);

date_default_timezone_set(App\Core\Config::get('app.timezone'));

error_reporting(E_ALL);
ini_set('display_errors', App\Core\Config::get('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', App\Core\Config::get('app.log_file'));

// Jaring pengaman untuk error yang tidak tertangkap di halaman HTML
// (index.php, login.php, laporan.php), mis. database mati. Tanpa ini
// pengguna hanya melihat halaman putih. API punya penangan sendiri di
// public/api/index.php, jadi tidak sampai ke sini.
set_exception_handler(static function (\Throwable $e): void {
    error_log('[page] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
    }
    $detail = App\Core\Config::get('app.debug') ? '<pre>' . e((string) $e) . '</pre>' : '';
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Terjadi kesalahan</title></head>'
        . '<body style="font-family:sans-serif;max-width:560px;margin:4rem auto;padding:0 1rem;color:#333">'
        . '<h1 style="font-size:1.4rem">Maaf, terjadi kesalahan pada server</h1>'
        . '<p>Halaman belum bisa ditampilkan. Coba muat ulang beberapa saat lagi. '
        . 'Bila masih terjadi, hubungi admin aplikasi.</p>' . $detail . '</body></html>';
});
