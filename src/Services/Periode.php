<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;

/**
 * Filter periode dari query string ?awal=YYYY-MM-DD&akhir=YYYY-MM-DD.
 * Keduanya opsional; kosong berarti "semua waktu".
 */
final class Periode
{
    private const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public function __construct(
        public readonly ?string $awal,   // 'Y-m-d' atau null
        public readonly ?string $akhir,  // 'Y-m-d' atau null
    ) {
    }

    public static function fromQuery(): self
    {
        $awal = self::parse($_GET['awal'] ?? null, 'awal');
        $akhir = self::parse($_GET['akhir'] ?? null, 'akhir');
        if ($awal && $akhir && $awal > $akhir) {
            throw HttpException::badRequest('Tanggal awal tidak boleh setelah tanggal akhir.');
        }
        return new self($awal, $akhir);
    }

    private static function parse(mixed $v, string $nama): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (!is_string($v)) {
            throw HttpException::badRequest("Format tanggal {$nama} harus YYYY-MM-DD.");
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) {
            throw HttpException::badRequest("Format tanggal {$nama} harus YYYY-MM-DD.");
        }
        return $v;
    }

    /**
     * Potongan WHERE untuk kolom DATETIME tertentu.
     * @return array{0:string,1:array} [sql, params]; sql diawali ' AND ' atau kosong
     */
    public function where(string $kolom): array
    {
        $sql = '';
        $params = [];
        if ($this->awal) {
            $sql .= " AND {$kolom} >= ?";
            $params[] = $this->awal . ' 00:00:00';
        }
        if ($this->akhir) {
            $sql .= " AND {$kolom} < ?";
            $params[] = (new \DateTimeImmutable($this->akhir))->modify('+1 day')->format('Y-m-d 00:00:00');
        }
        return [$sql, $params];
    }

    public function toArray(): array
    {
        return ['awal' => $this->awal, 'akhir' => $this->akhir];
    }

    // ---- format tanggal Bahasa Indonesia (dipakai laporan) ----

    public static function tglPanjang(\DateTimeInterface $d): string
    {
        return self::HARI[(int) $d->format('w')] . ', ' . self::tglPendek($d);
    }

    public static function tglPendek(\DateTimeInterface $d): string
    {
        return $d->format('j') . ' ' . self::BULAN[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
    }
}
