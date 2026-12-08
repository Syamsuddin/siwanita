<?php
declare(strict_types=1);

namespace App\Core;

/** Error yang aman ditampilkan ke pengguna, dengan kode status HTTP. */
final class HttpException extends \RuntimeException
{
    public function __construct(
        public readonly int $status,
        string $message,
        public readonly array $errors = [],
    ) {
        parent::__construct($message, $status);
    }

    public static function badRequest(string $msg, array $errors = []): self { return new self(400, $msg, $errors); }
    public static function unauthorized(string $msg = 'Sesi berakhir, silakan login kembali.'): self { return new self(401, $msg); }
    public static function forbidden(string $msg = 'Anda tidak memiliki akses untuk tindakan ini.'): self { return new self(403, $msg); }
    public static function notFound(string $msg = 'Data tidak ditemukan.'): self { return new self(404, $msg); }
    public static function conflict(string $msg): self { return new self(409, $msg); }
    public static function unprocessable(string $msg, array $errors = []): self { return new self(422, $msg, $errors); }
    public static function tooMany(string $msg): self { return new self(429, $msg); }
}
