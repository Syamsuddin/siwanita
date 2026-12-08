<?php
/**
 * Buat atau reset akun admin dari terminal (tidak ada password bawaan di kode).
 *
 *   php bin/buat-admin.php                       -> username "admin", nama "Administrator"
 *   php bin/buat-admin.php budi "Budi Santoso"   -> username & nama sendiri
 *   echo 'Rahasia123' | php bin/buat-admin.php admin --stdin   -> password dari stdin (skrip/otomasi)
 *
 * Jika username sudah ada, password-nya direset dan perannya dijadikan admin aktif.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Auth;
use App\Database;
use App\Services\Audit;

$args = array_values(array_filter(array_slice($argv, 1), static fn ($a) => $a !== '--stdin'));
$dariStdin = in_array('--stdin', $argv, true);
$username = strtolower($args[0] ?? 'admin');
$nama = $args[1] ?? 'Administrator';

if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
    fwrite(STDERR, "Username tidak valid (3-50 karakter: huruf kecil, angka, . _ -)\n");
    exit(1);
}

function bacaPassword(string $prompt): string
{
    fwrite(STDOUT, $prompt);
    $tty = stream_isatty(STDIN);
    if ($tty) {
        shell_exec('stty -echo');
    }
    $p = rtrim((string) fgets(STDIN), "\r\n");
    if ($tty) {
        shell_exec('stty echo');
        fwrite(STDOUT, "\n");
    }
    return $p;
}

if ($dariStdin) {
    $password = rtrim((string) fgets(STDIN), "\r\n");
} else {
    $password = bacaPassword("Password baru untuk '{$username}': ");
    if ($password !== bacaPassword('Ulangi password: ')) {
        fwrite(STDERR, "Password tidak sama.\n");
        exit(1);
    }
}

if ($masalah = Auth::passwordProblem($password)) {
    fwrite(STDERR, $masalah . "\n");
    exit(1);
}

try {
    $hash = Auth::hashPassword($password);
    $ada = Database::value('SELECT id FROM users WHERE username = ?', [$username]);
    if ($ada) {
        // sesi_versi dinaikkan: sesi lama akun ini (bila ada) langsung terputus.
        Database::run("UPDATE users SET password_hash = ?, role = 'admin', aktif = 1, wajib_ganti_password = 0, sesi_versi = sesi_versi + 1 WHERE id = ?", [$hash, $ada]);
        Audit::log('cli.reset_admin', ['username' => $username]);
        echo "Password akun '{$username}' direset; peran admin aktif.\n";
    } else {
        $id = Database::insert(
            "INSERT INTO users (nama_lengkap, username, password_hash, role, aktif, wajib_ganti_password) VALUES (?, ?, ?, 'admin', 1, 0)",
            [$nama, $username, $hash]
        );
        Audit::log('cli.buat_admin', ['user_id' => $id, 'username' => $username]);
        echo "Akun admin '{$username}' dibuat.\n";
    }
} catch (\PDOException $e) {
    fwrite(STDERR, 'Gagal terhubung/menulis ke database: ' . $e->getMessage() . "\nPeriksa isi .env dan pastikan schema.sql sudah dijalankan.\n");
    exit(1);
}
