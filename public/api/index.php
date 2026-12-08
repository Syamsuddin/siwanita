<?php
/**
 * Front controller semua endpoint JSON: /api/<rute>
 *
 * Apache : public/api/.htaccess mengarahkan semua permintaan ke file ini.
 * Nginx  : location /api/ { try_files $uri /api/index.php?$query_string; }
 * Dev    : php -S 127.0.0.1:8080 -t public public/router.php
 * Tanpa rewrite pun bisa: /api/index.php/tamu
 */
declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/bootstrap.php';

use App\Auth;
use App\Controllers\AuthController;
use App\Controllers\ExportController;
use App\Controllers\ImportController;
use App\Controllers\MasterController;
use App\Controllers\StatistikController;
use App\Controllers\SurveiController;
use App\Controllers\TamuController;
use App\Controllers\UserController;
use App\Core\Http;
use App\Core\HttpException;
use App\Core\Router as R;

Http::securityHeaders();

try {
    Auth::startSession();

    $r = new R();
    $semua = [R::ANY];
    $petugas = ['admin', 'operator'];
    $admin = ['admin'];

    // --- Autentikasi -------------------------------------------------
    $r->add('POST', '/login', [AuthController::class, 'login'], [R::PUBLIC]);
    $r->add('POST', '/logout', [AuthController::class, 'logout'], $semua, true);
    $r->add('GET', '/me', [AuthController::class, 'me'], $semua, true);
    $r->add('POST', '/password', [AuthController::class, 'gantiPassword'], $semua, true);

    // --- Master data & pengaturan -----------------------------------
    $r->add('GET', '/master', [MasterController::class, 'index'], $semua);
    $r->add('POST', '/master/{jenis}', [MasterController::class, 'store'], $admin);
    $r->add('PATCH', '/master/{jenis}/{id}', [MasterController::class, 'update'], $admin);
    $r->add('GET', '/pengaturan', [MasterController::class, 'pengaturan'], $semua);
    $r->add('PUT', '/pengaturan', [MasterController::class, 'simpanPengaturan'], $admin);

    // --- Buku tamu ---------------------------------------------------
    $r->add('GET', '/tamu', [TamuController::class, 'index'], $semua);
    $r->add('POST', '/tamu', [TamuController::class, 'store'], $petugas);
    $r->add('POST', '/tamu/hapus-semua', [TamuController::class, 'hapusSemua'], $admin);
    $r->add('GET', '/tamu/{id}', [TamuController::class, 'show'], $semua);
    $r->add('PATCH', '/tamu/{id}/status', [TamuController::class, 'updateStatus'], $petugas);

    // --- Survei IKM & statistik -------------------------------------
    $r->add('POST', '/survei', [SurveiController::class, 'store'], $petugas);
    $r->add('GET', '/statistik/dashboard', [StatistikController::class, 'dashboard'], $semua);
    $r->add('GET', '/statistik/ikm', [StatistikController::class, 'ikm'], $semua);

    // --- Import / export --------------------------------------------
    $r->add('POST', '/import', [ImportController::class, 'import'], $petugas);
    $r->add('GET', '/export', [ExportController::class, 'csv'], $semua);

    // --- Pengguna & audit (khusus admin) ----------------------------
    $r->add('GET', '/users', [UserController::class, 'index'], $admin);
    $r->add('POST', '/users', [UserController::class, 'store'], $admin);
    $r->add('PATCH', '/users/{id}', [UserController::class, 'update'], $admin);
    $r->add('GET', '/audit', [UserController::class, 'audit'], $admin);

    // Ambil rute dari URL: bagian setelah "/api" terakhir, buang "index.php".
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $pos = strrpos($uri, '/api/');
    $path = $pos === false ? '/' : substr($uri, $pos + 4);
    $path = preg_replace('#^/index\.php#', '', $path) ?: '/';

    $r->dispatch(Http::method(), $path);
} catch (HttpException $e) {
    Http::error($e->getMessage(), $e->status, $e->errors);
} catch (\PDOException $e) {
    error_log('[db] ' . $e->getMessage());
    Http::error('Terjadi kesalahan database. Hubungi admin.', 500);
} catch (\Throwable $e) {
    error_log('[app] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Http::error('Terjadi kesalahan pada server.', 500);
}
