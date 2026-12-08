<?php
/**
 * Konfigurasi aplikasi. Nilai rahasia dibaca dari file .env di root
 * proyek (di LUAR folder public/). Salin .env.example menjadi .env.
 */
declare(strict_types=1);

$env = [];
// SIWANITA_ENV_FILE (variabel lingkungan proses) memilih file env lain,
// dipakai test otomatis agar berjalan di database sementara, bukan .env asli.
$envFile = getenv('SIWANITA_ENV_FILE') ?: APP_ROOT . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $env[$key] = $value;
    }
}

$get = static fn (string $key, mixed $default = null): mixed =>
    $env[$key] ?? (getenv($key) !== false ? getenv($key) : $default);

$bool = static fn (mixed $v): bool => in_array(strtolower((string) $v), ['1', 'true', 'yes', 'on'], true);

return [
    'app' => [
        'env'      => $get('APP_ENV', 'production'),
        'debug'    => $bool($get('APP_DEBUG', 'false')),
        // Kandangan, Kalimantan Selatan = WITA (UTC+8)
        'timezone' => $get('APP_TIMEZONE', 'Asia/Makassar'),
        'log_file' => $get('LOG_FILE', APP_ROOT . '/storage/logs/php-error.log'),
        // IP/CIDR reverse proxy tepercaya, dipisah koma (mis. 127.0.0.1,10.0.0.0/8).
        // Kosong = X-Forwarded-For/-Proto diabaikan.
        'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) $get('TRUSTED_PROXIES', ''))))),
    ],
    'db' => [
        'host'    => $get('DB_HOST', '127.0.0.1'),
        'port'    => (int) $get('DB_PORT', '3306'),
        'name'    => $get('DB_NAME', 'siwanita'),
        'user'    => $get('DB_USER', 'siwanita'),
        'pass'    => $get('DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name'         => $get('SESSION_NAME', 'SIWANITASESSID'),
        // auto = atribut Secure aktif otomatis bila diakses lewat HTTPS
        'secure'       => $get('SESSION_SECURE', 'auto'),
        // detik tanpa aktivitas sebelum otomatis logout
        'idle_timeout' => (int) $get('SESSION_IDLE_TIMEOUT', '7200'),
    ],
    'login' => [
        'max_attempts' => (int) $get('LOGIN_MAX_ATTEMPTS', '5'),
        'lock_minutes' => (int) $get('LOGIN_LOCK_MINUTES', '15'),
    ],
    'audit' => [
        // Hari penyimpanan audit_log untuk bin/bersihkan.php. 0 = simpan selamanya.
        'retensi_hari' => (int) $get('AUDIT_RETENSI_HARI', '0'),
    ],
    'import' => [
        'max_bytes' => (int) $get('IMPORT_MAX_BYTES', (string) (5 * 1024 * 1024)),
    ],
];
