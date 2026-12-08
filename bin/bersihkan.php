<?php
/**
 * Pembersihan rutin tabel log. Jalankan lewat cron, mis. setiap hari 01:00:
 *
 *   0 1 * * * php /var/www/siwanita/bin/bersihkan.php >> /var/www/siwanita/storage/logs/bersihkan.log 2>&1
 *
 * - login_gagal : catatan yang sudah lewat masa kunci (disimpan minimal 1 hari).
 * - audit_log   : HANYA bila AUDIT_RETENSI_HARI di .env diisi > 0. Default 0 =
 *                 jejak audit disimpan selamanya (menghapus audit adalah
 *                 keputusan kebijakan instansi, bukan bawaan aplikasi).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Auth;
use App\Core\Config;
use App\Database;
use App\Services\Audit;

$hasil = ['login_gagal' => Auth::bersihkanLoginGagal(), 'audit_log' => 0];

$retensi = (int) Config::get('audit.retensi_hari', 0);
if ($retensi > 0) {
    // Hapus bertahap agar tidak mengunci tabel lama pada data besar.
    do {
        $n = Database::run(
            'DELETE FROM audit_log WHERE created_at < (NOW() - INTERVAL ? DAY) ORDER BY id LIMIT 5000',
            [$retensi]
        )->rowCount();
        $hasil['audit_log'] += $n;
    } while ($n === 5000);
}

if ($hasil['login_gagal'] || $hasil['audit_log']) {
    Audit::log('cli.bersihkan', $hasil + ['retensi_audit_hari' => $retensi ?: null]);
}

echo date('Y-m-d H:i:s') . " login_gagal dihapus: {$hasil['login_gagal']}, audit_log dihapus: {$hasil['audit_log']}"
    . ($retensi > 0 ? " (retensi {$retensi} hari)" : ' (audit disimpan selamanya)') . PHP_EOL;
