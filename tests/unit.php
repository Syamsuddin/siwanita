<?php
/** Uji unit: logika murni, tanpa database dan tanpa server. */
declare(strict_types=1);

use App\Auth;
use App\Core\Config;
use App\Core\Http;
use App\Core\HttpException;
use App\Core\Validator;
use App\Services\CsvTamu;
use App\Services\Ikm;
use App\Services\Periode;

$muatUlangConfig = static fn () => Config::load(require APP_ROOT . '/src/config.php');

Uji::bagian('Unit: rumus & kategori IKM (Permenpan RB 14/2017)');

Uji::kasus('IKM per responden = rata-rata × 25', function () {
    sama(100.0, Ikm::dariJawaban([4, 4, 4]));
    sama(75.0, Ikm::dariJawaban([3, 3, 3, 3]));
    sama(83.33, Ikm::dariJawaban([4, 3, 3]));
    sama(0.0, Ikm::dariJawaban([]));
});

Uji::kasus('IKM gabungan dari NRR mengabaikan unsur tanpa jawaban', function () {
    sama(87.5, Ikm::dariNrr([3.5, 0.0, 3.5]));
    sama(0.0, Ikm::dariNrr([]));
});

Uji::kasus('Batas kategori tanpa celah (D/C/B/A)', function () {
    $mutu = static fn (float $v) => Ikm::kategori($v)['mutu'] ?? null;
    sama(null, $mutu(0.0));
    sama('D', $mutu(64.99));
    sama('C', $mutu(64.995));   // dulu jatuh di celah, kini dibulatkan ke 65.00
    sama('C', $mutu(65.00));
    sama('C', $mutu(76.60));
    sama('B', $mutu(76.61));
    sama('B', $mutu(88.30));
    sama('A', $mutu(88.31));
    sama('A', $mutu(100.0));
});

Uji::kasus('Pembulatan NRR lebih dulu memang menggeser IKM (alasan perbaikan)', function () {
    $nrr = array_fill(0, 16, 10 / 3);  // tiap unsur dijawab 4,3,3
    sama(83.33, Ikm::dariNrr($nrr));
    sama(83.25, Ikm::dariNrr(array_map(static fn ($v) => round($v, 2), $nrr)));
});

Uji::kasus('Tabel skala dimulai 25.00 dan bersambung', function () {
    $s = Ikm::skala();
    sama(25.0, $s[0]['min']);
    sama(65.0, $s[1]['min']);
    sama(76.61, $s[2]['min']);
    sama(88.31, $s[3]['min']);
});

Uji::bagian('Unit: filter periode');

Uji::kasus('Tanggal valid & batas akhir inklusif (+1 hari, eksklusif)', function () {
    $_GET = ['awal' => '2026-01-31', 'akhir' => '2026-02-28'];
    $p = Periode::fromQuery();
    [$sql, $param] = $p->where('t.tanggal');
    sama(' AND t.tanggal >= ? AND t.tanggal < ?', $sql);
    sama(['2026-01-31 00:00:00', '2026-03-01 00:00:00'], $param);
    $_GET = [];
});

Uji::kasus('Format salah, tanggal mustahil, array, dan awal > akhir ditolak 400', function () {
    foreach ([['awal' => '31/01/2026'], ['awal' => '2026-02-30'], ['awal' => ['x']], ['awal' => '2026-02-02', 'akhir' => '2026-02-01']] as $q) {
        $_GET = $q;
        harusGagal(static fn () => Periode::fromQuery(), HttpException::class, 400);
    }
    $_GET = [];
});

Uji::kasus('Tanggal panjang Bahasa Indonesia', function () {
    sama('Selasa, 8 Desember 2026', Periode::tglPanjang(new DateTimeImmutable('2026-12-08')));
});

Uji::bagian('Unit: validator & query string');

Uji::kasus('str: wajib, trim, buang karakter kontrol, batas panjang', function () {
    $v = new Validator(['a' => "  Budi\x07  ", 'b' => '', 'c' => str_repeat('x', 11), 'd' => ['x']]);
    sama('Budi', $v->str('a', 'A', 10, true));
    sama(null, $v->str('b', 'B', 10, true));
    $v->str('c', 'C', 10);
    sama(null, $v->str('d', 'D', 10));
    sama(['b', 'c', 'd'], array_keys($v->errors()));
});

Uji::kasus('int & enum menolak nilai di luar ketentuan', function () {
    $v = new Validator(['u' => '200', 'x' => 'abc', 'e' => 'Z', 'ok' => '30']);
    $v->int('u', 'Umur', 1, 120);
    $v->int('x', 'X', 1, 9);
    $v->enum('e', 'E', ['L', 'P']);
    sama(30, $v->int('ok', 'OK', 1, 120));
    sama(['u', 'x', 'e'], array_keys($v->errors()));
    harusGagal(static fn () => $v->validate(), HttpException::class, 422);
});

Uji::kasus('Http::query mengabaikan parameter berbentuk array', function () {
    $_GET = ['q' => ['x'], 'page' => ' 3 '];
    sama('', Http::query('q', ''));
    sama('3', Http::query('page', 1));
    sama(7, Http::query('tidak_ada', 7));
    $_GET = [];
});

Uji::bagian('Unit: hash password & proxy');

Uji::kasus('Hash dummy ber-algoritma & cost sama dengan hash asli (anti enumerasi)', function () {
    $dummy = (new ReflectionClassConstant(Auth::class, 'DUMMY_HASH'))->getValue();
    $infoDummy = password_get_info($dummy);
    $infoAsli = password_get_info(Auth::hashPassword('Contoh123'));
    sama($infoAsli['algo'], $infoDummy['algo'], 'algoritma');
    sama(Auth::HASH_OPTIONS['cost'], $infoDummy['options']['cost'] ?? null, 'cost dummy');
    sama(Auth::HASH_OPTIONS['cost'], $infoAsli['options']['cost'] ?? null, 'cost asli');
    benar(!password_needs_rehash($dummy, Auth::HASH_ALGO, Auth::HASH_OPTIONS), 'dummy tidak perlu rehash');
});

Uji::kasus('IP & HTTPS: X-Forwarded-* hanya dipercaya dari TRUSTED_PROXIES', function () use ($muatUlangConfig) {
    $c = require APP_ROOT . '/src/config.php';
    $c['app']['trusted_proxies'] = ['127.0.0.1', '10.0.0.0/8', '2001:db8::/32'];
    Config::load($c);
    $simpan = $_SERVER;
    try {
        $_SERVER = ['REMOTE_ADDR' => '203.0.113.5', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4', 'HTTP_X_FORWARDED_PROTO' => 'https'];
        sama('203.0.113.5', Http::ip(), 'klien tak tepercaya memalsukan XFF');
        sama(false, Http::isHttps(), 'klien tak tepercaya memalsukan proto');
        $_SERVER = ['REMOTE_ADDR' => '10.20.30.40', 'HTTP_X_FORWARDED_FOR' => '6.6.6.6, 198.51.100.7, 10.0.0.2', 'HTTP_X_FORWARDED_PROTO' => 'https'];
        sama('198.51.100.7', Http::ip(), 'rantai 2 proxy');
        sama(true, Http::isHttps(), 'proto dari proxy tepercaya');
        $_SERVER = ['REMOTE_ADDR' => '2001:db8::1', 'HTTP_X_FORWARDED_FOR' => '2400:cb00::9'];
        sama('2400:cb00::9', Http::ip(), 'IPv6 CIDR');
        $_SERVER = ['REMOTE_ADDR' => '11.0.0.1', 'HTTP_X_FORWARDED_FOR' => '1.1.1.1'];
        sama('11.0.0.1', Http::ip(), 'di luar CIDR');
    } finally {
        $_SERVER = $simpan;
        $muatUlangConfig();
    }
});

Uji::bagian('Unit: export CSV');

Uji::kasus('Formula injection dinetralkan, BOM & 35 kolom', function () {
    $f = fopen('php://memory', 'w+');
    CsvTamu::tulis($f, [[
        'tanggal' => '2026-12-01 09:00:00', 'nama_lengkap' => '=HYPERLINK("x")', 'no_hp' => '0812', 'instansi' => '@SUM(1)',
        'jabatan' => '-1+2', 'alamat' => '+cmd', 'tujuan' => 'T', 'keperluan' => 'K', 'keterangan' => null, 'status' => 'selesai',
        'catatan' => null, 'komitmen_anti_suap' => 1, 'komitmen_at' => '2026-12-01 09:00:00', 'survei_id' => null,
        'kritik_saran' => null, 'pendidikan' => 'S1', 'jenis_kelamin' => 'P', 'umur' => 30, 'nilai_ikm' => null,
    ]], []);
    rewind($f);
    $isi = stream_get_contents($f);
    benar(str_starts_with($isi, "\xEF\xBB\xBF"), 'BOM UTF-8');
    $baris = str_getcsv(explode("\n", $isi)[1], ';', '"', '');
    sama(35, count($baris), 'jumlah kolom');
    sama("'=HYPERLINK(\"x\")", $baris[2]);
    sama("'@SUM(1)", $baris[4]);
    sama("'-1+2", $baris[5]);
    sama("'+cmd", $baris[6]);
});
