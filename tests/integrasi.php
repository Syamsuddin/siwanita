<?php
/**
 * Uji integrasi: database sementara + server bawaan PHP + request HTTP nyata.
 * Semua sumber daya sementara dibersihkan di akhir (juga bila test terhenti).
 */
declare(strict_types=1);

use App\Auth;
use App\Core\Config;
use App\Database;

foreach (['curl', 'pdo_mysql'] as $ext) {
    if (!extension_loaded($ext)) {
        Uji::bagian('Integrasi');
        Uji::kasus("ekstensi {$ext} tersedia", static fn () => throw new GagalUji("ekstensi {$ext} tidak ada; jalankan dengan --unit"));
        return;
    }
}

// ---------------------------------------------------------------------
// Persiapan: database sementara, file env sementara, server bawaan PHP
// ---------------------------------------------------------------------

$db = Config::get('db');
$db = [
    'host' => getenv('TEST_DB_HOST') ?: $db['host'],
    'port' => (int) (getenv('TEST_DB_PORT') ?: $db['port']),
    'user' => getenv('TEST_DB_USER') ?: $db['user'],
    'pass' => getenv('TEST_DB_PASS') !== false ? getenv('TEST_DB_PASS') : $db['pass'],
    'name' => 'siwanita_test_' . bin2hex(random_bytes(4)),
];
$tmp = sys_get_temp_dir() . '/siwanita_test_' . bin2hex(random_bytes(4));
mkdir($tmp, 0700);
$envFile = "{$tmp}/env";
$logFile = "{$tmp}/php-error.log";

$tulisEnv = static function (string $dbPass) use ($envFile, $db, $logFile): void {
    file_put_contents($envFile, implode("\n", [
        'APP_ENV=testing', 'APP_DEBUG=false', 'APP_TIMEZONE=Asia/Makassar',
        "DB_HOST={$db['host']}", "DB_PORT={$db['port']}", "DB_NAME={$db['name']}",
        "DB_USER={$db['user']}", "DB_PASS={$dbPass}",
        // Server lokal = "proxy tepercaya", supaya tiap klien uji bisa punya IP sendiri.
        'TRUSTED_PROXIES=127.0.0.1,::1',
        'LOGIN_MAX_ATTEMPTS=5', 'LOGIN_LOCK_MINUTES=15', "LOG_FILE={$logFile}",
    ]) . "\n");
};
$tulisEnv($db['pass']);

$server = null;
$bersihkan = static function () use (&$server, $db, $tmp): void {
    static $sudah = false;
    if ($sudah) {
        return;
    }
    $sudah = true;
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    try {
        $admin = new PDO("mysql:host={$db['host']};port={$db['port']}", $db['user'], $db['pass']);
        $admin->exec("DROP DATABASE IF EXISTS `{$db['name']}`");
    } catch (\Throwable $e) {
        fwrite(STDERR, "Peringatan: database {$db['name']} gagal dihapus: {$e->getMessage()}\n");
    }
    array_map('unlink', glob("{$tmp}/*") ?: []);
    @rmdir($tmp);
};
register_shutdown_function($bersihkan);

Uji::bagian('Integrasi: persiapan');

$siap = true;
Uji::kasus("buat database sementara {$db['name']} dari schema.sql + seed.sql", function () use ($db, $envFile, &$siap) {
    try {
        $pdo = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec("CREATE DATABASE `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$db['name']}`");
        foreach (['schema.sql', 'seed.sql'] as $file) {
            $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents(APP_ROOT . "/database/{$file}"));
            foreach (preg_split('/;\s*(?:\n|$)/', $sql) as $stmt) {
                if (trim($stmt) !== '') {
                    $pdo->exec($stmt);
                }
            }
        }
        // Proses test ini juga memakai database sementara (Database::pdo()).
        putenv("SIWANITA_ENV_FILE={$envFile}");
        Config::load(require APP_ROOT . '/src/config.php');
        sama($db['name'], Config::get('db.name'));
        sama(16, (int) Database::value('SELECT COUNT(*) FROM pertanyaan WHERE aktif = 1'), 'pertanyaan aktif dari seed');
    } catch (\Throwable $e) {
        $siap = false;
        throw $e;
    }
});

$port = 0;
Uji::kasus('jalankan server bawaan PHP', function () use (&$server, &$port, $envFile, &$siap) {
    if (!$siap) {
        throw new GagalUji('database belum siap');
    }
    $s = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($s, false), ':'), 1);
    fclose($s);
    $env = getenv();
    $env['SIWANITA_ENV_FILE'] = $envFile;
    $server = proc_open(
        [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', APP_ROOT . '/public', APP_ROOT . '/public/router.php'],
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
        $pipes, APP_ROOT, $env
    );
    for ($i = 0; $i < 50; $i++) {
        if ($c = @fsockopen('127.0.0.1', $port, $eno, $estr, 0.1)) {
            fclose($c);
            return;
        }
        usleep(100_000);
    }
    $siap = false;
    throw new GagalUji('server tidak merespons');
});

if (!$siap) {
    return;
}

// ---------------------------------------------------------------------
// Klien HTTP dengan cookie sendiri dan IP sendiri (lewat X-Forwarded-For)
// ---------------------------------------------------------------------

final class Klien
{
    private static int $nomor = 0;
    private \CurlShareHandle $share;
    public string $csrf = '';
    public string $ip;

    public function __construct(private readonly string $base, ?string $ip = null)
    {
        $this->share = curl_share_init();
        curl_share_setopt($this->share, CURLSHOPT_SHARE, CURL_LOCK_DATA_COOKIE);
        $this->ip = $ip ?? '10.99.' . intdiv(++self::$nomor, 250) . '.' . (self::$nomor % 250 + 1);
    }

    /** @return array{status:int, header:string, body:string, json:?array} */
    public function minta(string $method, string $path, mixed $body = null, array $header = []): array
    {
        $ch = curl_init($this->base . '/' . ltrim($path, '/'));
        $header[] = "X-Forwarded-For: {$this->ip}";
        $opsi = [
            CURLOPT_SHARE => $this->share, CURLOPT_COOKIEFILE => '', CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 20,
        ];
        if ($method !== 'GET') {
            $header[] = "X-CSRF-Token: {$this->csrf}";
            if (is_array($body) && isset($body['__multipart'])) {
                $opsi[CURLOPT_POSTFIELDS] = $body['__multipart'];
            } else {
                $header[] = 'Content-Type: application/json';
                $opsi[CURLOPT_POSTFIELDS] = json_encode($body ?? new stdClass());
            }
        }
        $opsi[CURLOPT_HTTPHEADER] = $header;
        curl_setopt_array($ch, $opsi);
        $res = curl_exec($ch);
        if ($res === false) {
            throw new GagalUji('curl: ' . curl_error($ch));
        }
        $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $out = [
            'status' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
            'header' => substr($res, 0, $hs),
            'body'   => substr($res, $hs),
        ];
        $out['json'] = json_decode($out['body'], true);
        if (isset($out['json']['data']['csrf'])) {
            $this->csrf = $out['json']['data']['csrf'];
        }
        return $out;
    }

    public function api(string $method, string $path, mixed $body = null): array
    {
        return $this->minta($method, 'api/' . ltrim($path, '/'), $body);
    }

    public function login(string $user, string $pass): array
    {
        $hal = $this->minta('GET', 'login.php');
        if (preg_match('/name="csrf-token" content="([^"]+)"/', $hal['body'], $m)) {
            $this->csrf = $m[1];
        }
        return $this->api('POST', 'login', ['username' => $user, 'password' => $pass]);
    }

    public function upload(string $mode, string $csv): array
    {
        return $this->api('POST', "import?mode={$mode}", ['__multipart' => ['file' => new CURLStringFile($csv, 'data.csv', 'text/csv')]]);
    }
}

function status(int $harap, array $res, string $pesan = ''): void
{
    sama($harap, $res['status'], trim($pesan . ' ' . ($res['json']['message'] ?? substr($res['body'], 0, 120))));
}

function buatUser(string $username, string $role, string $pass): int
{
    return Database::insert(
        'INSERT INTO users (nama_lengkap, username, password_hash, role, aktif, wajib_ganti_password) VALUES (?, ?, ?, ?, 1, 0)',
        ['Uji ' . $username, $username, Auth::hashPassword($pass), $role]
    );
}

/** Tamu baru (status selesai) lewat API; kembalikan id. */
function tamuSelesai(Klien $k, string $nama = 'Tamu Uji'): int
{
    $r = $k->api('POST', 'tamu', [
        'nama_lengkap' => $nama, 'instansi' => 'Dinas Uji', 'no_hp' => '0812' . random_int(1000000, 9999999),
        'jenis_kelamin' => 'P', 'umur' => 30, 'pendidikan' => 'S1', 'keperluan_id' => 1, 'tujuan_id' => 1,
        'komitmen_anti_suap' => true,
    ]);
    status(201, $r, 'tambah tamu');
    $id = $r['json']['data']['id'];
    status(200, $k->api('PATCH', "tamu/{$id}/status", ['status' => 'diterima']));
    status(200, $k->api('PATCH', "tamu/{$id}/status", ['status' => 'selesai']));
    return $id;
}

/** Isi survei: semua pertanyaan aktif dijawab $nilai. */
function isiSurvei(Klien $k, int $tamuId, int $nilai): array
{
    $jawaban = [];
    foreach ($k->api('GET', 'master')['json']['data']['pertanyaan'] as $q) {
        $jawaban[$q['id']] = $nilai;
    }
    return $k->api('POST', 'survei', ['tamu_id' => $tamuId, 'jawaban' => $jawaban, 'kritik_saran' => 'uji']);
}

$base = "http://127.0.0.1:{$port}";
buatUser('admin', 'admin', 'Rahasia123');
buatUser('op1', 'operator', 'Operator123');
buatUser('pim', 'pimpinan', 'Pimpinan123');
$admin = new Klien($base);
$op = new Klien($base);
$pim = new Klien($base);

// ---------------------------------------------------------------------

Uji::bagian('Integrasi: login & hak akses');

Uji::kasus('ketiga peran bisa login', function () use ($admin, $op, $pim) {
    status(200, $admin->login('admin', 'Rahasia123'));
    status(200, $op->login('op1', 'Operator123'));
    status(200, $pim->login('pim', 'Pimpinan123'));
});

Uji::kasus('tanpa sesi = 401, tanpa token CSRF = 419', function () use ($base, $admin) {
    status(401, (new Klien($base))->api('GET', 'tamu'));
    $tanpaToken = clone $admin;
    $tanpaToken->csrf = 'salah';
    status(419, $tanpaToken->api('POST', 'tamu', []));
});

Uji::kasus('matriks peran ditegakkan server (403)', function () use ($op, $pim) {
    status(403, $pim->api('POST', 'tamu', []), 'pimpinan input tamu');
    status(403, $pim->api('POST', 'import?mode=preview', []), 'pimpinan import');
    status(403, $op->api('GET', 'users'), 'operator lihat pengguna');
    status(403, $op->api('POST', 'tamu/hapus-semua', []), 'operator hapus semua');
    status(403, $op->api('PUT', 'pengaturan', []), 'operator ubah pengaturan');
    status(200, $pim->api('GET', 'statistik/ikm'), 'pimpinan lihat IKM');
});

Uji::kasus('pesan & waktu gagal login sama untuk user ada/tidak ada', function () use ($base) {
    $k = new Klien($base);
    $a = $k->login('op1', 'salah-sekali1');
    $b = $k->login('tidak-ada-xyz', 'salah-sekali1');
    status(401, $a);
    sama($a['json']['message'], $b['json']['message']);
});

Uji::kasus('5x salah dari satu IP mengunci IP itu saja; admin dari IP lain tetap masuk', function () use ($base) {
    $penyerang = new Klien($base);
    for ($i = 0; $i < 5; $i++) {
        status(401, $penyerang->login('admin', 'tebakan' . $i));
    }
    status(429, $penyerang->login('admin', 'Rahasia123'), 'penyerang dgn password benar');
    status(200, (new Klien($base))->login('admin', 'Rahasia123'), 'admin dari IP lain');
});

Uji::kasus('20x gagal dari satu IP (username acak) mengunci IP itu', function () use ($base) {
    $k = new Klien($base);
    for ($i = 0; $i < 20; $i++) {
        status(401, $k->login("acak{$i}", 'x1234567'));
    }
    status(429, $k->login('acak-lain', 'x1234567'));
});

Uji::bagian('Integrasi: sesi & password');

Uji::kasus('ganti password memutus sesi lain, sesi sendiri tetap', function () use ($base) {
    buatUser('sesi1', 'operator', 'Awal12345');
    $pc1 = new Klien($base);
    $pc2 = new Klien($base);
    status(200, $pc1->login('sesi1', 'Awal12345'));
    status(200, $pc2->login('sesi1', 'Awal12345'));
    status(200, $pc1->api('POST', 'password', ['password_lama' => 'Awal12345', 'password_baru' => 'Baru12345', 'konfirmasi' => 'Baru12345']));
    status(200, $pc1->api('GET', 'me'), 'sesi yang mengganti');
    status(401, $pc2->api('GET', 'me'), 'sesi di PC lain');
});

Uji::kasus('reset password oleh admin memutus sesi pengguna itu', function () use ($base, $admin) {
    $id = buatUser('sesi2', 'operator', 'Awal12345');
    $k = new Klien($base);
    status(200, $k->login('sesi2', 'Awal12345'));
    status(200, $admin->api('PATCH', "users/{$id}", ['password' => 'Reset12345']));
    status(401, $k->api('GET', 'me'));
    status(200, $admin->api('GET', 'me'), 'sesi admin');
});

Uji::kasus('menonaktifkan akun langsung memutus sesinya', function () use ($base, $admin) {
    $id = buatUser('sesi3', 'operator', 'Awal12345');
    $k = new Klien($base);
    status(200, $k->login('sesi3', 'Awal12345'));
    status(200, $admin->api('PATCH', "users/{$id}", ['aktif' => false]));
    status(401, $k->api('GET', 'me'));
});

Uji::kasus('menebak password lama dibatasi seperti login (429)', function () use ($base) {
    buatUser('tebak', 'operator', 'Awal12345');
    $k = new Klien($base);
    status(200, $k->login('tebak', 'Awal12345'));
    for ($i = 0; $i < 5; $i++) {
        status(422, $k->api('POST', 'password', ['password_lama' => "salah{$i}xx", 'password_baru' => 'Baru12345', 'konfirmasi' => 'Baru12345']));
    }
    status(429, $k->api('POST', 'password', ['password_lama' => 'Awal12345', 'password_baru' => 'Baru12345', 'konfirmasi' => 'Baru12345']));
});

Uji::kasus('admin tidak bisa menurunkan perannya sendiri', function () use ($admin) {
    status(422, $admin->api('PATCH', 'users/1', ['role' => 'operator']));
});

Uji::bagian('Integrasi: buku tamu & survei');

Uji::kasus('hapus semua data: password salah 422, benar 200', function () use ($admin) {
    status(422, $admin->api('POST', 'tamu/hapus-semua', ['konfirmasi' => 'HAPUS SEMUA', 'password' => 'salah']));
    status(200, $admin->api('POST', 'tamu/hapus-semua', ['konfirmasi' => 'HAPUS SEMUA', 'password' => 'Rahasia123']));
});

Uji::kasus('status hanya maju; komitmen anti-suap wajib', function () use ($op) {
    $r = $op->api('POST', 'tamu', ['nama_lengkap' => 'X', 'instansi' => 'Y', 'no_hp' => '0812345678', 'jenis_kelamin' => 'L',
        'umur' => 30, 'pendidikan' => 'S1', 'keperluan_id' => 1, 'tujuan_id' => 1, 'komitmen_anti_suap' => false]);
    status(422, $r);
    benar(isset($r['json']['errors']['komitmen_anti_suap']), 'error komitmen');
    $id = $op->api('POST', 'tamu', ['nama_lengkap' => 'X', 'instansi' => 'Y', 'no_hp' => '0812345678', 'jenis_kelamin' => 'L',
        'umur' => 30, 'pendidikan' => 'S1', 'keperluan_id' => 1, 'tujuan_id' => 1, 'komitmen_anti_suap' => true])['json']['data']['id'];
    status(422, $op->api('PATCH', "tamu/{$id}/status", ['status' => 'selesai']), 'lompat status');
    status(422, isiSurvei($op, $id, 4), 'survei sebelum selesai');
});

Uji::kasus('IKM dihitung dari NRR mentah (3 responden 4,3,3 → 83.33, bukan 83.25)', function () use ($op) {
    foreach ([4, 3, 3] as $i => $nilai) {
        status(201, isiSurvei($op, tamuSelesai($op, "Responden {$i}"), $nilai));
    }
    $d = $op->api('GET', 'statistik/ikm')['json']['data'];
    sama(3, $d['responden']);
    sama(83.33, $d['nilai_ikm']);
    sama('B', $d['kategori']['mutu']);
    sama(3.33, $d['per_pertanyaan'][0]['rata'], 'tampilan per unsur tetap 2 desimal');
});

Uji::kasus('survei kedua untuk tamu yang sama ditolak 409', function () use ($op) {
    $id = tamuSelesai($op);
    status(201, isiSurvei($op, $id, 4));
    status(409, isiSurvei($op, $id, 4));
});

Uji::kasus('halaman & parameter ekstrem tidak menghasilkan 500', function () use ($admin) {
    status(200, $admin->api('GET', 'tamu?page=99999999999999999999'));
    status(200, $admin->api('GET', 'audit?page=99999999999999999999'));
    status(200, $admin->api('GET', 'tamu?q[]=x&status[]=y&page[]=1'));
    status(400, $admin->api('GET', 'tamu?awal[]=x'));
    status(404, $admin->api('GET', 'tamu/abc'));
});

Uji::kasus('laporan IKM tercetak dengan nilai yang sama', function () use ($pim) {
    $r = $pim->minta('GET', 'laporan.php');
    status(200, $r);
    $api = $pim->api('GET', 'statistik/ikm')['json']['data']['nilai_ikm'];
    benar(str_contains($r['body'], '<td class="c-nil">' . number_format($api, 2, '.', '') . '</td>'), "laporan memuat nilai IKM {$api} yang sama dengan API");
});

Uji::kasus('export CSV (pimpinan) berisi header & data', function () use ($pim) {
    $r = $pim->minta('GET', 'api/export');
    status(200, $r);
    benar(str_contains($r['body'], 'NO;TANGGAL;NAMA'), 'header CSV');
    benar(substr_count($r['body'], "\n") >= 5, 'baris data');
});

Uji::bagian('Integrasi: master pertanyaan');

Uji::kasus('teks pertanyaan yang sudah dijawab tidak bisa diubah (422)', function () use ($admin) {
    status(422, $admin->api('PATCH', 'master/pertanyaan/1', ['teks' => 'Teks baru yang berbeda']));
    $q = Database::one('SELECT teks, skala FROM pertanyaan WHERE id = 1');
    status(200, $admin->api('PATCH', 'master/pertanyaan/1', ['teks' => $q['teks'], 'skala' => $q['skala'], 'nomor' => 1]), 'simpan tanpa mengubah teks');
});

Uji::kasus('nomor ganda di antara pertanyaan aktif ditolak; boleh setelah yang lama nonaktif', function () use ($admin, $op) {
    status(409, $admin->api('POST', 'master/pertanyaan', ['nomor' => 1, 'teks' => 'Pengganti nomor 1']));
    status(200, $admin->api('PATCH', 'master/pertanyaan/1', ['aktif' => false]));
    status(201, $admin->api('POST', 'master/pertanyaan', ['nomor' => 1, 'teks' => 'Pengganti nomor 1']));
    status(409, $admin->api('PATCH', 'master/pertanyaan/1', ['aktif' => true]), 'aktifkan lagi yang lama');
    status(201, isiSurvei($op, tamuSelesai($op), 4), 'survei dengan daftar pertanyaan baru');
    $admin2 = $admin->api('GET', 'master?semua=1')['json']['data']['pertanyaan'];
    benar($admin2[0]['jumlah_jawaban'] > 0, 'jumlah_jawaban tersedia untuk admin');
});

Uji::bagian('Integrasi: import CSV');

$csv = static fn (string ...$baris) => "NAMA;INSTANSI;NO HP;JENIS_KELAMIN;UMUR;PENDIDIKAN;KEPERLUAN;YANG DITUJU;TANGGAL\n" . implode("\n", $baris) . "\n";

Uji::kasus('nama master beraksen/beda huruf memakai master yang sudah ada', function () use ($op, $csv) {
    $isi = $csv('Siti;Dinas X;081211112222;P;40;S1;Bérkas CPNS;KEPALA BKPSDM;01/12/2026');
    $p = $op->upload('preview', $isi)['json']['data'];
    sama([], $p['master_baru']['keperluan'], 'tidak dianggap master baru');
    status(201, $op->upload('simpan', $isi));
    sama('Berkas CPNS', Database::value("SELECT k.nama FROM tamu t JOIN ref_keperluan k ON k.id = t.keperluan_id WHERE t.nama_lengkap = 'Siti'"));
});

Uji::kasus('master baru masuk sebagai nonaktif', function () use ($op, $csv) {
    status(201, $op->upload('simpan', $csv('Rudi;Dinas Z;081299990000;L;35;S1;Keperluan Sangat Baru;Kepala BKPSDM;02/12/2026')));
    sama(0, (int) Database::value("SELECT aktif FROM ref_keperluan WHERE nama = 'Keperluan Sangat Baru'"));
});

Uji::kasus('import ulang file yang sama dilewati sebagai duplikat (dengan & tanpa tanggal)', function () use ($op) {
    $tanpaTgl = "NAMA;INSTANSI;NO HP;JENIS_KELAMIN;UMUR;PENDIDIKAN;KEPERLUAN;YANG DITUJU\nAni;Dinas Y;081233334444;P;33;S1;Berkas CPNS;Kepala BKPSDM\n";
    sama(1, $op->upload('preview', $tanpaTgl)['json']['data']['tanpa_tanggal']);
    status(201, $op->upload('simpan', $tanpaTgl));
    status(422, $op->upload('simpan', $tanpaTgl), 'tanpa tanggal, ulang');
    status(422, $op->upload('simpan', "NAMA;INSTANSI;NO HP;JENIS_KELAMIN;UMUR;PENDIDIKAN;KEPERLUAN;YANG DITUJU;TANGGAL\nSiti;Dinas X;081211112222;P;40;S1;Berkas CPNS;Kepala BKPSDM;01/12/2026\n"), 'dengan tanggal, ulang');
    sama(1, (int) Database::value("SELECT COUNT(*) FROM tamu WHERE nama_lengkap = 'Ani'"));
});

Uji::kasus('baris error menolak seluruh import', function () use ($op, $csv) {
    $r = $op->upload('simpan', $csv('Budi;Dinas;081200000000;X;200;S9;Berkas CPNS;Kepala BKPSDM;01/12/2026'));
    status(422, $r);
    benar(count($r['json']['errors']['baris'] ?? []) === 1, 'satu baris error dilaporkan');
});

Uji::bagian('Integrasi: halaman, aset & keandalan');

Uji::kasus('landing page publik: statistik agregat tanpa data pribadi + modal login', function () use ($base, $op) {
    $nama = 'Landing Rahasia ' . random_int(1000, 9999);
    tamuSelesai($op, $nama);
    $total = (int) Database::value('SELECT COUNT(*) FROM tamu');

    $tamu = new Klien($base);
    $r = $tamu->minta('GET', 'index.php');
    status(200, $r, 'landing');
    benar(str_contains($r['body'], 'id="loginModal"'), 'modal login ada');
    benar(str_contains($r['body'], 'id="login-form"'), 'form login ada');
    benar(str_contains($r['body'], '>' . number_format($total, 0, ',', '.') . '<'), 'total tamu tampil');
    benar(!str_contains($r['body'], $nama), 'nama tamu tidak bocor');
    benar(!str_contains($r['body'], 'id="main-app"'), 'kerangka aplikasi tidak dirender');

    // Login memakai token CSRF dari landing (bukan login.php), lalu index.php = aplikasi
    preg_match('/name="csrf-token" content="([^"]+)"/', $r['body'], $m);
    $tamu->csrf = $m[1];
    status(200, $tamu->api('POST', 'login', ['username' => 'pim', 'password' => 'Pimpinan123']), 'login dari landing');
    benar(str_contains($tamu->minta('GET', 'index.php')['body'], 'id="main-app"'), 'setelah login tampil aplikasi');
});

Uji::kasus('filter periode per bulan: data-periode benar & dropdown berisi bulan ini', function () use ($admin) {
    $r = $admin->minta('GET', 'index.php');
    status(200, $r);
    // Regresi: view() dulu menimpa $nama sehingga semua filter ber-data-periode="partials/periode_filter".
    foreach (['dashboard', 'data-tamu', 'penilaian'] as $nama) {
        benar(str_contains($r['body'], "data-periode=\"{$nama}\""), "filter {$nama} dirender");
    }
    benar(!str_contains($r['body'], 'data-periode="partials/'), 'nama view tidak bocor ke data-periode');
    benar(str_contains($r['body'], 'value="' . date('Y-m') . '"'), 'opsi bulan ini tersedia');
    $bulan = date('Y-m');
    status(200, $admin->minta('GET', "api/tamu?awal={$bulan}-01&akhir=" . date('Y-m-t')), 'API menerima rentang satu bulan');
});

Uji::kasus('CSP tanpa CDN dan aset vendor lokal tersaji', function () use ($admin) {
    $r = $admin->minta('GET', 'index.php');
    status(200, $r);
    benar(!str_contains($r['body'], 'jsdelivr'), 'tidak ada rujukan CDN');
    benar((bool) preg_match("/Content-Security-Policy: [^\r\n]*script-src 'self';/i", $r['header']), 'CSP script-src self');
    preg_match_all('#(assets/vendor/[^"?]+)#', $r['body'], $m);
    benar(count($m[1]) === 4, 'empat aset vendor dirujuk');
    foreach ([...$m[1], 'assets/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2'] as $aset) {
        status(200, $admin->minta('GET', $aset), $aset);
    }
});

Uji::kasus('bin/bersihkan.php menghapus catatan login gagal lama', function () use ($envFile) {
    Database::run("INSERT INTO login_gagal (username, ip, created_at) VALUES ('lama', '10.0.0.1', NOW() - INTERVAL 3 DAY)");
    $out = shell_exec('SIWANITA_ENV_FILE=' . escapeshellarg($envFile) . ' ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(APP_ROOT . '/bin/bersihkan.php') . ' 2>&1');
    benar(str_contains((string) $out, 'login_gagal dihapus:'), 'output: ' . $out);
    sama(0, (int) Database::value("SELECT COUNT(*) FROM login_gagal WHERE username = 'lama'"));
});

Uji::kasus('database mati: halaman menampilkan pesan ramah 500, API JSON 500', function () use ($admin, $tulisEnv, $db) {
    $tulisEnv('password-salah-sengaja');
    try {
        foreach (['index.php', 'login.php', 'laporan.php'] as $hal) {
            $r = $admin->minta('GET', $hal);
            status(500, $r, $hal);
            benar(str_contains($r['body'], 'terjadi kesalahan pada server'), "{$hal} berpesan ramah");
        }
        $r = $admin->api('GET', 'me');
        status(500, $r, 'API');
        sama(false, $r['json']['ok'] ?? null);
    } finally {
        $tulisEnv($db['pass']);
    }
    status(200, $admin->api('GET', 'me'), 'pulih setelah database kembali');
});

Uji::kasus('logout memutus sesi', function () use ($admin) {
    status(200, $admin->api('POST', 'logout'));
    status(401, $admin->api('GET', 'me'));
});

Uji::kasus('tidak ada warning/error PHP tak terduga di log server', function () use ($logFile) {
    $log = is_file($logFile) ? (string) file_get_contents($logFile) : '';
    // Satu-satunya error yang diharapkan: koneksi ditolak saat uji "database mati".
    $baris = array_filter(explode("\n", $log), static fn ($b) => $b !== '' && !str_contains($b, 'Access denied'));
    sama([], array_values($baris));
});

$bersihkan();
