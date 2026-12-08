<?php
declare(strict_types=1);

namespace App;

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Http;
use App\Core\HttpException;
use App\Services\Audit;

/**
 * Login berbasis session PHP.
 * - password_hash()/password_verify()
 * - cookie HttpOnly, SameSite=Lax, Secure (otomatis di HTTPS)
 * - session_regenerate_id() setelah login
 * - pembatasan percobaan login (default 5x gagal = kunci 15 menit)
 * - status aktif & peran dibaca ulang dari database di setiap request
 */
final class Auth
{
    public const ROLES = ['admin', 'operator', 'pimpinan'];

    public const ROLE_LABEL = [
        'admin'    => 'Administrator',
        'operator' => 'Operator',
        'pimpinan' => 'Pimpinan',
    ];

    /**
     * Algoritma & cost hash ditetapkan eksplisit (bukan PASSWORD_DEFAULT),
     * supaya waktu verifikasi tidak berubah diam-diam saat PHP di-upgrade
     * (PHP 8.4 menaikkan cost bawaan bcrypt dari 10 ke 12).
     */
    public const HASH_ALGO = PASSWORD_BCRYPT;
    public const HASH_OPTIONS = ['cost' => 12];

    /**
     * Hash pengganti saat username tidak ditemukan. WAJIB ber-cost sama dengan
     * HASH_OPTIONS agar waktu respons user ada/tidak ada sama (anti enumerasi).
     * Bukan hash dari password mana pun yang dipakai.
     */
    private const DUMMY_HASH = '$2y$12$dfSGgl17i9qDC7/ZexOyD.yBrXH9LPkkV8fsB47Cq2/TlPx.NnttS';

    private static ?array $user = null;
    private static bool $loaded = false;

    public static function hashPassword(string $password): string
    {
        return password_hash($password, self::HASH_ALGO, self::HASH_OPTIONS);
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secureCfg = Config::get('session.secure', 'auto');
        $secure = $secureCfg === 'auto' ? Http::isHttps() : in_array(strtolower((string) $secureCfg), ['1', 'true', 'yes', 'on'], true);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name(Config::get('session.name', 'SIWANITASESSID'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // Logout otomatis bila tidak ada aktivitas terlalu lama.
        $idle = (int) Config::get('session.idle_timeout', 7200);
        $now = time();
        if (isset($_SESSION['uid'], $_SESSION['last_activity']) && $now - $_SESSION['last_activity'] > $idle) {
            self::destroySession();
            session_start();
        }
        $_SESSION['last_activity'] = $now;
    }

    /** Pengguna yang sedang login (dibaca ulang dari DB), atau null. */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $uid = $_SESSION['uid'] ?? null;
        if (!$uid) {
            return null;
        }
        $row = Database::one(
            'SELECT id, nama_lengkap, username, email, role, aktif, wajib_ganti_password, sesi_versi FROM users WHERE id = ?',
            [$uid]
        );
        // Akun dihapus/dinonaktifkan, atau password diganti/direset sejak sesi
        // ini dibuat (sesi_versi naik): putuskan sesi.
        if (!$row || !(int) $row['aktif'] || (int) ($_SESSION['sv'] ?? -1) !== (int) $row['sesi_versi']) {
            unset($_SESSION['uid'], $_SESSION['sv']);
            return null;
        }
        $row['id'] = (int) $row['id'];
        $row['wajib_ganti_password'] = (bool) $row['wajib_ganti_password'];
        $row['role_label'] = self::ROLE_LABEL[$row['role']] ?? $row['role'];
        unset($row['aktif'], $row['sesi_versi']);
        return self::$user = $row;
    }

    /**
     * Naikkan versi sesi akun: semua sesi lain akun tsb langsung terputus.
     * Bila akun itu adalah pengguna yang sedang login, sesi INI dipertahankan.
     */
    public static function putuskanSesiLain(int $userId): void
    {
        Database::run('UPDATE users SET sesi_versi = sesi_versi + 1 WHERE id = ?', [$userId]);
        if (($_SESSION['uid'] ?? null) === $userId) {
            $_SESSION['sv'] = (int) Database::value('SELECT sesi_versi FROM users WHERE id = ?', [$userId]);
        }
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $u = self::user();
        return $u !== null && in_array($u['role'], $roles, true);
    }

    /**
     * Coba login. Melempar HttpException bila gagal atau terkunci.
     * Pesan gagal sengaja sama untuk username salah maupun password salah.
     */
    public static function attempt(string $username, string $password): array
    {
        $username = strtolower(trim($username));
        self::cekKunci($username);

        $row = Database::one('SELECT id, password_hash, aktif, sesi_versi FROM users WHERE username = ?', [$username]);

        // Tetap jalankan password_verify walau user tidak ada (samakan waktu respons).
        $hash = $row['password_hash'] ?? self::DUMMY_HASH;
        $valid = password_verify($password, $hash);

        if (!$row || !$valid || !(int) $row['aktif']) {
            self::catatGagal($username);
            throw HttpException::unauthorized('Username atau password salah.');
        }

        if (password_needs_rehash($row['password_hash'], self::HASH_ALGO, self::HASH_OPTIONS)) {
            Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [self::hashPassword($password), $row['id']]);
        }

        Database::run('DELETE FROM login_gagal WHERE username = ? AND ip = ?', [$username, Http::ip()]);
        Database::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$row['id']]);

        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $row['id'];
        $_SESSION['sv'] = (int) $row['sesi_versi'];
        $_SESSION['last_activity'] = time();
        Csrf::rotate();
        self::$loaded = false;

        $user = self::user();
        Audit::log('login', ['username' => $username]);
        return $user;
    }

    /**
     * Verifikasi ulang password pengguna yang sedang login (ganti password,
     * hapus semua data). Memakai penghitung & batas yang sama dengan login,
     * supaya sesi yang dicuri tidak bisa dipakai menebak password pemiliknya.
     * Melempar 429 bila terkunci.
     */
    public static function verifikasiPasswordSendiri(string $password): bool
    {
        $u = self::user() ?? throw HttpException::unauthorized();
        self::cekKunci($u['username']);
        $hash = (string) Database::value('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
        if (password_verify($password, $hash)) {
            return true;
        }
        self::catatGagal($u['username']);
        return false;
    }

    /**
     * Tolak (429) bila terlalu banyak gagal. Kunci per pasangan username+IP
     * (default 5x), BUKAN per username saja: kalau per username, siapa pun bisa
     * mengunci akun admin dari luar cukup dengan 5x salah password. Per IP
     * diberi batas 4x lebih longgar (banyak PC kantor keluar lewat satu IP),
     * untuk menahan tebak massal ke banyak username.
     */
    private static function cekKunci(string $username): void
    {
        $max = (int) Config::get('login.max_attempts', 5);
        $lock = (int) Config::get('login.lock_minutes', 15);
        $gagal = Database::one(
            'SELECT SUM(username = ?) AS per_user_ip, COUNT(*) AS per_ip FROM login_gagal
              WHERE ip = ? AND created_at > (NOW() - INTERVAL ? MINUTE)',
            [$username, Http::ip(), $lock]
        );
        if ((int) $gagal['per_user_ip'] >= $max || (int) $gagal['per_ip'] >= $max * 4) {
            throw HttpException::tooMany("Terlalu banyak percobaan password salah. Coba lagi dalam {$lock} menit.");
        }
    }

    private static function catatGagal(string $username): void
    {
        Database::run('INSERT INTO login_gagal (username, ip) VALUES (?, ?)', [substr($username, 0, 50), Http::ip()]);
        // Bersih-bersih ringan (±1 dari 50 kegagalan) supaya tabel tidak terus
        // membesar walau cron bin/bersihkan.php belum dipasang.
        if (random_int(1, 50) === 1) {
            self::bersihkanLoginGagal();
        }
    }

    /** Hapus catatan gagal yang sudah lewat masa kunci (minimal disimpan 1 hari). */
    public static function bersihkanLoginGagal(): int
    {
        $menit = max(1440, (int) Config::get('login.lock_minutes', 15));
        return Database::run('DELETE FROM login_gagal WHERE created_at < (NOW() - INTERVAL ? MINUTE)', [$menit])->rowCount();
    }

    public static function logout(): void
    {
        if (self::check()) {
            Audit::log('logout');
        }
        self::destroySession();
    }

    private static function destroySession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
                'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
        self::$user = null;
        self::$loaded = false;
    }

    /** Validasi kekuatan password minimum. Mengembalikan pesan error atau null. */
    public static function passwordProblem(string $password): ?string
    {
        if (strlen($password) < 8) {
            return 'Password minimal 8 karakter.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            return 'Password harus mengandung huruf dan angka.';
        }
        return null;
    }
}
