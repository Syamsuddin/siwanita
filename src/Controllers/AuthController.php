<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Core\Csrf;
use App\Core\Http;
use App\Core\HttpException;
use App\Core\Validator;
use App\Database;
use App\Services\Audit;

/** Pengganti handleLogin / logout / checkAuth di aplikasi lama. */
final class AuthController
{
    /** POST /api/login  {username, password} */
    public function login(): void
    {
        $v = new Validator(Http::input());
        $username = $v->str('username', 'Username', 50, true);
        $password = (string) (Http::input()['password'] ?? '');
        if ($password === '') {
            $v->fail('password', 'Password wajib diisi.');
        }
        $v->validate();

        $user = Auth::attempt($username, $password);
        Http::ok(['user' => $user, 'csrf' => Csrf::token()], 'Login berhasil! Selamat datang, ' . $user['nama_lengkap']);
    }

    /** POST /api/logout */
    public function logout(): void
    {
        Auth::logout();
        Http::ok(null, 'Anda telah logout');
    }

    /** GET /api/me */
    public function me(): void
    {
        Http::ok(['user' => Auth::user(), 'csrf' => Csrf::token()]);
    }

    /** POST /api/password  {password_lama, password_baru, konfirmasi} */
    public function gantiPassword(): void
    {
        $in = Http::input();
        $teks = static fn (string $k): string => is_string($in[$k] ?? null) ? $in[$k] : '';
        $lama = $teks('password_lama');
        $baru = $teks('password_baru');
        $konf = $teks('konfirmasi');

        $errors = [];
        // Percobaan salah dibatasi seperti login (429 bila terlalu sering).
        if (!Auth::verifikasiPasswordSendiri($lama)) {
            $errors['password_lama'] = 'Password lama salah.';
        }
        if ($p = Auth::passwordProblem($baru)) {
            $errors['password_baru'] = $p;
        } elseif ($baru === $lama) {
            $errors['password_baru'] = 'Password baru harus berbeda dari password lama.';
        }
        if ($baru !== $konf) {
            $errors['konfirmasi'] = 'Konfirmasi password tidak cocok.';
        }
        if ($errors) {
            throw HttpException::unprocessable('Password belum bisa diganti.', $errors);
        }

        Database::run(
            'UPDATE users SET password_hash = ?, wajib_ganti_password = 0 WHERE id = ?',
            [Auth::hashPassword($baru), Auth::id()]
        );
        // Sesi lain akun ini (mis. di PC lain / sesi yang dicuri) ikut terputus.
        Auth::putuskanSesiLain(Auth::id());
        session_regenerate_id(true);
        Audit::log('password.ganti');
        Http::ok(['csrf' => Csrf::token()], 'Password berhasil diganti.');
    }
}
