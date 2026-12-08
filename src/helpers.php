<?php
/** Fungsi bantu global untuk template PHP. */
declare(strict_types=1);

/** Escape HTML. Wajib dipakai untuk setiap data yang dicetak ke halaman. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Render template dari src/Views/<nama>.php dengan variabel $vars.
 * Nama variabel lokal sengaja diawali "__": extract() memakai EXTR_SKIP, jadi
 * kunci $vars yang bentrok dengan variabel lokal (dulu $nama/$file) diam-diam
 * diabaikan. Itu yang membuat filter periode selalu ber-data-periode
 * "partials/periode_filter".
 */
function view(string $__view, array $__vars = []): void
{
    $__file = APP_ROOT . '/src/Views/' . $__view . '.php';
    if (!preg_match('#^[a-z0-9_/]+$#', $__view) || !is_file($__file)) {
        throw new RuntimeException("View tidak ditemukan: {$__view}");
    }
    extract($__vars, EXTR_SKIP);
    require $__file;
}

/** URL aset dengan penanda versi (cache busting) dari waktu ubah file. */
function asset(string $path): string
{
    $file = APP_ROOT . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 0;
    return 'assets/' . ltrim($path, '/') . '?v=' . $v;
}
