<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Token CSRF per sesi. Halaman menaruhnya di <meta name="csrf-token">,
 * api.js mengirimnya di header X-CSRF-Token untuk POST/PATCH/PUT/DELETE.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verify(): void
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
        $expected = $_SESSION['csrf'] ?? '';
        if (!is_string($sent) || $expected === '' || !hash_equals($expected, $sent)) {
            throw new HttpException(419, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
        }
    }

    /** Ganti token (dipanggil setelah login/logout). */
    public static function rotate(): string
    {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }
}
