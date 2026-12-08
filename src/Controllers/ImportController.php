<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Core\Config;
use App\Core\Http;
use App\Core\HttpException;
use App\Services\Audit;
use App\Services\CsvTamu;

/**
 * Pengganti handleFileSelect / validateAndPreviewCSV / importCSV.
 * Parsing dan validasi dikerjakan server, jadi aturan sama untuk semua klien.
 */
final class ImportController
{
    /**
     * POST /api/import?mode=preview|simpan   (multipart/form-data, field "file")
     * preview : hanya membaca & memvalidasi, tidak menyimpan
     * simpan  : menyimpan semua baris valid dalam satu transaksi;
     *           ditolak bila masih ada baris error
     */
    public function import(): void
    {
        $mode = Http::query('mode', 'preview');
        if (!in_array($mode, ['preview', 'simpan'], true)) {
            throw HttpException::badRequest('Mode import tidak dikenal.');
        }

        $file = $_FILES['file'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw HttpException::badRequest('Pilih file CSV terlebih dahulu.');
        }
        $maks = (int) Config::get('import.max_bytes');
        if ($file['size'] > $maks) {
            throw HttpException::badRequest('Ukuran file maksimal ' . round($maks / 1048576, 1) . ' MB.');
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'], true)) {
            throw HttpException::badRequest('File harus berformat .csv');
        }

        $hasil = CsvTamu::baca((string) file_get_contents($file['tmp_name']));

        $ringkasan = [
            'format'        => $hasil['format'],
            'total'         => $hasil['total'],
            'valid'         => count($hasil['valid']),
            'dengan_survei' => $hasil['dengan_survei'],
            'duplikat'      => $hasil['duplikat'],
            'kosong'        => $hasil['kosong'],
            'tanpa_tanggal' => $hasil['tanpa_tanggal'],
            'master_baru'   => $hasil['master_baru'],
            'errors'        => $hasil['errors'],
            'preview'       => array_map(static fn ($r) => [
                'nama'          => $r['nama_lengkap'],
                'instansi'      => $r['instansi'],
                'no_hp'         => $r['no_hp'],
                'jenis_kelamin' => $r['jenis_kelamin'],
                'umur'          => $r['umur'],
                'keperluan'     => $r['keperluan'],
                'status'        => $r['status'],
                'survei'        => (bool) $r['jawaban'],
            ], array_slice($hasil['valid'], 0, 5)),
        ];

        if ($mode === 'preview') {
            Http::ok($ringkasan);
        }

        if ($hasil['errors']) {
            throw HttpException::unprocessable('Masih ada baris yang error. Perbaiki file CSV lalu coba lagi.', ['baris' => $hasil['errors']]);
        }
        if (!$hasil['valid']) {
            throw HttpException::unprocessable('Tidak ada data baru untuk diimport' . ($hasil['duplikat'] ? " ({$hasil['duplikat']} baris duplikat dilewati)." : '.'));
        }

        $jml = CsvTamu::simpan($hasil, Auth::id());
        Audit::log('import', $jml + ['file' => mb_substr((string) $file['name'], 0, 100), 'duplikat' => $hasil['duplikat']]);

        $pesan = "Berhasil mengimport {$jml['tamu']} data tamu" . ($jml['survei'] ? " dan {$jml['survei']} survey" : '') . '!';
        if ($hasil['duplikat']) {
            $pesan .= " {$hasil['duplikat']} baris duplikat dilewati.";
        }
        Http::ok($jml + ['duplikat' => $hasil['duplikat']], $pesan, 201);
    }
}
