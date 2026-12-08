<?php
/** Fungsi bantu global untuk template PHP. */
declare(strict_types=1);

/** Escape HTML. Wajib dipakai untuk setiap data yang dicetak ke halaman. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Render template dari src/Views/<nama>.php dengan variabel $vars. */
function view(string $nama, array $vars = []): void
{
    $file = APP_ROOT . '/src/Views/' . $nama . '.php';
    if (!preg_match('#^[a-z0-9_/]+$#', $nama) || !is_file($file)) {
        throw new RuntimeException("View tidak ditemukan: {$nama}");
    }
    extract($vars, EXTR_SKIP);
    require $file;
}

/** URL aset dengan penanda versi (cache busting) dari waktu ubah file. */
function asset(string $path): string
{
    $file = APP_ROOT . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 0;
    return 'assets/' . ltrim($path, '/') . '?v=' . $v;
}
