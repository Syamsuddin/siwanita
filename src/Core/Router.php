<?php
declare(strict_types=1);

namespace App\Core;

use App\Auth;

/**
 * Router sederhana untuk API. Setiap rute menyebut peran yang boleh
 * mengaksesnya; pemeriksaan peran dan CSRF dilakukan di sini, di server.
 */
final class Router
{
    /** Peran khusus: rute boleh diakses tanpa login. */
    public const PUBLIC = 'public';
    /** Peran khusus: semua pengguna yang sudah login. */
    public const ANY = 'any';

    private array $routes = [];

    /**
     * @param string[] $roles daftar peran, atau [Router::ANY] / [Router::PUBLIC]
     * @param bool $allowWhilePasswordChange rute tetap boleh dipakai saat user wajib ganti password
     */
    public function add(string $method, string $pattern, callable|array $handler, array $roles, bool $allowWhilePasswordChange = false): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($pattern, '/')) . '/?$#';
        $this->routes[] = compact('method', 'pattern', 'regex', 'handler', 'roles', 'allowWhilePasswordChange');
    }

    public function dispatch(string $method, string $path): never
    {
        $path = '/' . trim($path, '/');
        $methodMismatch = false;

        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) {
                continue;
            }
            if ($r['method'] !== $method) {
                $methodMismatch = true;
                continue;
            }

            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);

            if (!in_array(self::PUBLIC, $r['roles'], true)) {
                $user = Auth::user();
                if ($user === null) {
                    throw HttpException::unauthorized();
                }
                if (!in_array(self::ANY, $r['roles'], true) && !in_array($user['role'], $r['roles'], true)) {
                    throw HttpException::forbidden();
                }
                if ($user['wajib_ganti_password'] && !$r['allowWhilePasswordChange']) {
                    throw new HttpException(403, 'Anda wajib mengganti password terlebih dahulu.', ['wajib_ganti_password' => true]);
                }
            }

            // Semua permintaan yang mengubah data wajib membawa token CSRF.
            if ($method !== 'GET') {
                Csrf::verify();
            }

            $handler = $r['handler'];
            if (is_array($handler) && is_string($handler[0])) {
                $handler = [new $handler[0](), $handler[1]];
            }
            $handler($params);
            // Handler selalu mengakhiri dengan Http::ok()/json(); jaga-jaga:
            Http::ok();
        }

        if ($methodMismatch) {
            throw new HttpException(405, 'Metode tidak diizinkan.');
        }
        throw HttpException::notFound('Endpoint tidak ditemukan.');
    }
}
