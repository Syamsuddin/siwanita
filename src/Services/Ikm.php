<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Rumus Indeks Kepuasan Masyarakat, mengikuti pola Permenpan RB 14/2017:
 *   NRR per unsur   = rata-rata nilai jawaban unsur tsb (skala 1-4)
 *   NRR tertimbang  = Σ (NRR unsur × 1/n)
 *   IKM             = NRR tertimbang × 25            (skala 25-100)
 *
 * Bila setiap responden menjawab semua pertanyaan, hasilnya sama persis
 * dengan rumus di aplikasi lama: (rata-rata seluruh jawaban ÷ 4) × 100.
 */
final class Ikm
{
    /** Batas atas tiap kategori (inklusif), setelah dibulatkan 2 desimal. */
    private const KATEGORI = [
        ['maks' => 64.99,  'mutu' => 'D', 'label' => 'Tidak Baik',  'label_laporan' => 'Buruk/Kurang', 'css' => 'category-tidak-baik'],
        ['maks' => 76.60,  'mutu' => 'C', 'label' => 'Kurang Baik', 'label_laporan' => 'Cukup',        'css' => 'category-kurang-baik'],
        ['maks' => 88.30,  'mutu' => 'B', 'label' => 'Baik',        'label_laporan' => 'Baik',         'css' => 'category-baik'],
        ['maks' => 100.00, 'mutu' => 'A', 'label' => 'Sangat Baik', 'label_laporan' => 'Sangat Baik',  'css' => 'category-sangat-baik'],
    ];

    /** Nilai IKM satu responden dari daftar nilai jawabannya. */
    public static function dariJawaban(array $nilai): float
    {
        $nilai = array_values(array_filter($nilai, static fn ($v) => $v !== null && $v !== ''));
        if (!$nilai) {
            return 0.0;
        }
        return round(array_sum($nilai) / count($nilai) * 25, 2);
    }

    /** IKM gabungan dari rata-rata per unsur (NRR). */
    public static function dariNrr(array $nrrPerUnsur): float
    {
        $nrr = array_values(array_filter($nrrPerUnsur, static fn ($v) => $v !== null && $v > 0));
        if (!$nrr) {
            return 0.0;
        }
        return round(array_sum($nrr) / count($nrr) * 25, 2);
    }

    /**
     * Kategori mutu pelayanan. Nilai dibulatkan dulu ke 2 desimal agar tidak
     * ada celah (versi lama: 64,995 tidak masuk kategori mana pun).
     */
    public static function kategori(float $ikm): ?array
    {
        if ($ikm <= 0) {
            return null;
        }
        $ikm = round($ikm, 2);
        foreach (self::KATEGORI as $k) {
            if ($ikm <= $k['maks']) {
                unset($k['maks']);
                return $k;
            }
        }
        return null;
    }

    /** Tabel skala untuk ditampilkan di UI/laporan. */
    public static function skala(): array
    {
        $out = [];
        $min = 25.00;
        foreach (self::KATEGORI as $k) {
            $out[] = ['min' => $min] + $k;
            $min = round($k['maks'] + 0.01, 2);
        }
        return $out;
    }
}
