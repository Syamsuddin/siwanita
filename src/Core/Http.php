<?php
declare(strict_types=1);

namespace App\Core;

/** Helper request/response untuk API JSON. */
final class Http
{
    private static ?array $jsonBody = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * IP klien. Header X-Forwarded-For HANYA dipercaya bila permintaan datang
     * dari proxy yang terdaftar di TRUSTED_PROXIES (.env); tanpa itu header
     * tersebut bisa dipalsukan siapa saja.
     */
    public static function ip(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        if (self::dariProxyTepercaya()) {
            // Telusuri dari kanan: alamat pertama yang bukan proxy kita = klien.
            $rantai = array_map('trim', explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')));
            foreach (array_reverse($rantai) as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP) && !self::ipTepercaya($ip)) {
                    return substr($ip, 0, 45);
                }
            }
        }
        return substr($remote, 0, 45);
    }

    public static function isHttps(): bool
    {
        if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443')) {
            return true;
        }
        // TLS diputus di reverse proxy tepercaya.
        return self::dariProxyTepercaya()
            && strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0])) === 'https';
    }

    private static function dariProxyTepercaya(): bool
    {
        return self::ipTepercaya((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    }

    /** Cocokkan IP dengan daftar TRUSTED_PROXIES (IP tunggal atau CIDR, IPv4/IPv6). */
    private static function ipTepercaya(string $ip): bool
    {
        $bin = @inet_pton($ip);
        if ($bin === false) {
            return false;
        }
        foreach ((array) Config::get('app.trusted_proxies', []) as $entri) {
            [$net, $bits] = array_pad(explode('/', $entri, 2), 2, null);
            $netBin = @inet_pton($net);
            if ($netBin === false || strlen($netBin) !== strlen($bin)) {
                continue;
            }
            $bits = $bits === null ? strlen($bin) * 8 : (int) $bits;
            $byte = intdiv($bits, 8);
            $sisa = $bits % 8;
            if (substr($bin, 0, $byte) !== substr($netBin, 0, $byte)) {
                continue;
            }
            if ($sisa === 0 || ((ord($bin[$byte]) ^ ord($netBin[$byte])) & (0xFF << (8 - $sisa)) & 0xFF) === 0) {
                return true;
            }
        }
        return false;
    }

    /** Body JSON (atau form biasa) sebagai array. */
    public static function input(): array
    {
        if (self::$jsonBody !== null) {
            return self::$jsonBody;
        }
        $type = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($type, 'application/json')) {
            $raw = file_get_contents('php://input') ?: '';
            $data = $raw === '' ? [] : json_decode($raw, true);
            if (!is_array($data)) {
                throw HttpException::badRequest('Format JSON tidak valid.');
            }
            return self::$jsonBody = $data;
        }
        return self::$jsonBody = $_POST;
    }

    /** Nilai query string. Bentuk array (?q[]=x) diabaikan = dianggap tidak dikirim. */
    public static function query(string $key, mixed $default = null): mixed
    {
        $v = $_GET[$key] ?? null;
        return is_string($v) ? trim($v) : $default;
    }

    public static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }

    /**
     * Header CSP untuk halaman HTML: tanpa skrip inline dan tanpa CDN.
     * Bootstrap, Bootstrap Icons, dan Chart.js disajikan dari assets/vendor/.
     */
    public static function pageHeaders(): void
    {
        self::securityHeaders();
        header("Content-Security-Policy: default-src 'self'; "
            . "script-src 'self'; "
            . "style-src 'self' 'unsafe-inline'; "
            . "font-src 'self'; "
            . "img-src 'self' data:; connect-src 'self'; "
            . "frame-src 'self'; frame-ancestors 'self'; form-action 'self'; base-uri 'self'");
    }

    public static function json(mixed $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        exit;
    }

    public static function ok(mixed $data = null, ?string $message = null, int $status = 200): never
    {
        $out = ['ok' => true, 'data' => $data];
        if ($message !== null) {
            $out['message'] = $message;
        }
        self::json($out, $status);
    }

    public static function error(string $message, int $status, array $errors = []): never
    {
        $out = ['ok' => false, 'message' => $message];
        if ($errors) {
            $out['errors'] = $errors;
        }
        self::json($out, $status);
    }
}
