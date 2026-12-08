<?php
/**
 * Router KHUSUS server bawaan PHP untuk pengembangan lokal:
 *   php -S 127.0.0.1:8080 -t public public/router.php
 * Di Apache/Nginx file ini tidak dipakai (lihat .htaccess / README).
 */
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Jangan pernah sajikan dotfile (.htaccess, dll.)
if (preg_match('#/\.#', $path)) {
    http_response_code(404);
    return true;
}

if (preg_match('#^/api(/|$)#', $path)) {
    $_SERVER['SCRIPT_NAME'] = '/api/index.php';
    require __DIR__ . '/api/index.php';
    return true;
}

// File statis atau skrip .php yang ada: biarkan server bawaan menanganinya.
return false;
