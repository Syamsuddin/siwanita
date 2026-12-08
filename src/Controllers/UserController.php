<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Core\Http;
use App\Core\HttpException;
use App\Core\Validator;
use App\Database;
use App\Services\Audit;

/**
 * Pengganti handleRegister. Tidak ada lagi daftar mandiri:
 * hanya admin yang membuat akun dan menentukan perannya.
 */
final class UserController
{
    /** GET /api/users */
    public function index(): void
    {
        $rows = Database::all('SELECT id, nama_lengkap, username, email, role, aktif, wajib_ganti_password, last_login_at, created_at FROM users ORDER BY aktif DESC, role, nama_lengkap');
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['aktif'] = (bool) $r['aktif'];
            $r['wajib_ganti_password'] = (bool) $r['wajib_ganti_password'];
            $r['role_label'] = Auth::ROLE_LABEL[$r['role']] ?? $r['role'];
        }
        Http::ok($rows);
    }

    /** POST /api/users  {nama_lengkap, username, email, role, password} */
    public function store(): void
    {
        $in = Http::input();
        $v = new Validator($in);
        $nama = $v->str('nama_lengkap', 'Nama Lengkap', 150, true);
        $username = strtolower((string) $v->str('username', 'Username', 50, true));
        $email = $v->str('email', 'Email', 150);
        $role = $v->enum('role', 'Peran', Auth::ROLES);
        $password = (string) ($in['password'] ?? '');

        if ($username !== '' && !preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $v->fail('username', 'Username 3-50 karakter: huruf kecil, angka, titik, minus, garis bawah.');
        }
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $v->fail('email', 'Format email tidak valid.');
        }
        if ($p = Auth::passwordProblem($password)) {
            $v->fail('password', $p);
        }
        if ($username !== '' && Database::value('SELECT id FROM users WHERE username = ?', [$username])) {
            $v->fail('username', 'Username sudah digunakan!');
        }
        $v->validate();

        // Password awal dari admin bersifat sementara: user wajib menggantinya saat login pertama.
        $id = Database::insert(
            'INSERT INTO users (nama_lengkap, username, email, password_hash, role, aktif, wajib_ganti_password) VALUES (?, ?, ?, ?, ?, 1, 1)',
            [$nama, $username, $email, Auth::hashPassword($password), $role]
        );
        Audit::log('user.tambah', ['user_id' => $id, 'username' => $username, 'role' => $role]);
        Http::ok(['id' => $id], "Akun {$username} berhasil dibuat. Password awal wajib diganti saat login pertama.", 201);
    }

    /** PATCH /api/users/{id}  {nama_lengkap?, email?, role?, aktif?, password?} */
    public function update(array $p): void
    {
        $id = (int) $p['id'];
        $user = Database::one('SELECT id, username, role, aktif FROM users WHERE id = ?', [$id])
            ?? throw HttpException::notFound('Pengguna tidak ditemukan.');

        $in = Http::input();
        $v = new Validator($in);
        $set = [];
        if ($v->has('nama_lengkap')) {
            $set['nama_lengkap'] = $v->str('nama_lengkap', 'Nama Lengkap', 150, true);
        }
        if ($v->has('email')) {
            $set['email'] = $v->str('email', 'Email', 150);
            if ($set['email'] !== null && !filter_var($set['email'], FILTER_VALIDATE_EMAIL)) {
                $v->fail('email', 'Format email tidak valid.');
            }
        }
        if ($v->has('role')) {
            $set['role'] = $v->enum('role', 'Peran', Auth::ROLES);
        }
        if ($v->has('aktif')) {
            $set['aktif'] = $v->bool('aktif') ? 1 : 0;
        }
        if (($in['password'] ?? '') !== '') {
            if ($pp = Auth::passwordProblem((string) $in['password'])) {
                $v->fail('password', $pp);
            }
            $set['password_hash'] = Auth::hashPassword((string) $in['password']);
            $set['wajib_ganti_password'] = 1;
        }
        $v->validate();
        if (!$set) {
            throw HttpException::badRequest('Tidak ada perubahan yang dikirim.');
        }

        // Cegah admin mengunci dirinya sendiri / menghapus admin terakhir.
        $turunDariAdmin = $user['role'] === 'admin' && (($set['role'] ?? 'admin') !== 'admin' || ($set['aktif'] ?? 1) === 0);
        if ($turunDariAdmin) {
            if ($id === Auth::id()) {
                throw HttpException::unprocessable('Anda tidak bisa menonaktifkan atau menurunkan peran akun Anda sendiri.');
            }
            $adminLain = (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND aktif = 1 AND id <> ?", [$id]);
            if ($adminLain === 0) {
                throw HttpException::unprocessable('Harus ada minimal satu admin aktif.');
            }
        }

        $sql = implode(', ', array_map(static fn ($k) => "{$k} = ?", array_keys($set)));
        Database::run("UPDATE users SET {$sql} WHERE id = ?", [...array_values($set), $id]);
        if (isset($set['password_hash'])) {
            // Password direset admin: semua sesi akun tsb yang masih terbuka diputus.
            Auth::putuskanSesiLain($id);
        }

        $log = $set;
        if (isset($log['password_hash'])) {
            $log['password_hash'] = '(direset)';
        }
        Audit::log('user.ubah', ['user_id' => $id, 'username' => $user['username']] + $log);
        Http::ok(null, 'Data pengguna berhasil diperbarui.');
    }

    /** GET /api/audit?page= — 50 aktivitas per halaman */
    public function audit(): void
    {
        $total = (int) Database::value('SELECT COUNT(*) FROM audit_log');
        // Batasi ke halaman terakhir (angka raksasa = offset meluap = HTTP 500).
        $page = min((int) max(1, ceil($total / 50)), max(1, (int) Http::query('page', 1)));
        $offset = ($page - 1) * 50;
        $rows = Database::all(
            "SELECT a.id, a.created_at, a.aksi, a.detail, a.ip, u.username
               FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
           ORDER BY a.id DESC LIMIT 50 OFFSET {$offset}"
        );
        foreach ($rows as &$r) {
            $r['detail'] = $r['detail'] !== null ? json_decode($r['detail'], true) : null;
        }
        Http::ok(['items' => $rows, 'page' => $page, 'total' => $total]);
    }
}
