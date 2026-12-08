<?php
declare(strict_types=1);

namespace App\Services;

use App\Auth;
use App\Core\Http;
use App\Database;

/** Pencatat jejak audit: siapa melakukan apa, kapan, dari IP mana. */
final class Audit
{
    public static function log(string $aksi, array $detail = []): void
    {
        try {
            Database::run(
                'INSERT INTO audit_log (user_id, aksi, detail, ip) VALUES (?, ?, ?, ?)',
                [
                    Auth::id(),
                    substr($aksi, 0, 50),
                    $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE) : null,
                    PHP_SAPI === 'cli' ? 'cli' : Http::ip(),
                ]
            );
        } catch (\Throwable $e) {
            // Audit tidak boleh menggagalkan proses utama; cukup dicatat di log.
            error_log('[audit] ' . $e->getMessage());
        }
    }
}
