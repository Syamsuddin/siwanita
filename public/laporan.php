<?php
/**
 * Laporan IKM siap cetak: laporan.php?awal=YYYY-MM-DD&akhir=YYYY-MM-DD[&cetak=1]
 * Bisa dibuka langsung di tab baru, atau lewat iframe dari menu "Cetak Laporan IKM".
 */
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Auth;
use App\Controllers\LaporanController;
use App\Core\Http;
use App\Core\HttpException;

Http::pageHeaders();
Auth::startSession();

$user = Auth::user();
if ($user === null) {
    header('Location: index.php#login');
    exit;
}
if ($user['wajib_ganti_password']) {
    header('Location: index.php');
    exit;
}

try {
    (new LaporanController())->ikm();
} catch (HttpException $e) {
    http_response_code($e->status);
    echo '<p>' . e($e->getMessage()) . '</p>';
}
