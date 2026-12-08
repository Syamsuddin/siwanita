<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validasi input sederhana. Kumpulkan semua error per field, lalu
 * panggil ->validate() untuk melempar 422 bila ada yang salah.
 *
 *   $v = new Validator(Http::input());
 *   $nama = $v->str('nama_lengkap', 'Nama Lengkap', 150, true);
 *   $v->validate();
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private readonly array $data)
    {
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function str(string $key, string $label, int $max, bool $required = false): ?string
    {
        $v = $this->data[$key] ?? null;
        if (is_int($v) || is_float($v)) {
            $v = (string) $v;
        }
        if ($v !== null && !is_string($v)) {
            $this->fail($key, "{$label} tidak valid.");
            return null;
        }
        // Buang karakter kontrol kecuali baris baru & tab.
        $v = $v === null ? '' : trim(preg_replace('/[^\P{C}\n\t]/u', '', $v) ?? '');
        if ($v === '') {
            if ($required) {
                $this->fail($key, "{$label} wajib diisi.");
            }
            return null;
        }
        if (mb_strlen($v) > $max) {
            $this->fail($key, "{$label} maksimal {$max} karakter.");
        }
        return $v;
    }

    public function int(string $key, string $label, int $min, int $max, bool $required = true): ?int
    {
        $v = $this->data[$key] ?? null;
        if ($v === null || $v === '') {
            if ($required) {
                $this->fail($key, "{$label} wajib diisi.");
            }
            return null;
        }
        if (filter_var($v, FILTER_VALIDATE_INT) === false) {
            $this->fail($key, "{$label} harus berupa angka.");
            return null;
        }
        $v = (int) $v;
        if ($v < $min || $v > $max) {
            $this->fail($key, "{$label} harus antara {$min} dan {$max}.");
        }
        return $v;
    }

    public function enum(string $key, string $label, array $allowed, bool $required = true): ?string
    {
        $v = $this->data[$key] ?? null;
        if ($v === null || $v === '') {
            if ($required) {
                $this->fail($key, "{$label} wajib dipilih.");
            }
            return null;
        }
        if (!is_string($v) || !in_array($v, $allowed, true)) {
            $this->fail($key, "{$label} tidak valid.");
            return null;
        }
        return $v;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->data[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    public function fail(string $key, string $message): void
    {
        $this->errors[$key] ??= $message;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validate(string $message = 'Periksa kembali isian Anda.'): void
    {
        if ($this->errors) {
            throw HttpException::unprocessable($message, $this->errors);
        }
    }
}
