<p align="center">
  <img src="docs/banner.svg" alt="SIWANITA — Sistem Wawasan Informasi Tamu, BKPSDM Kabupaten Hulu Sungai Selatan" width="100%">
</p>

<p align="center">
  <a href="https://github.com/Syamsuddin/siwanita/actions/workflows/tests.yml"><img src="https://github.com/Syamsuddin/siwanita/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <img src="https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/MySQL-8.0%2B-4479A1?logo=mysql&logoColor=white" alt="MySQL 8.0+">
  <img src="https://img.shields.io/badge/MariaDB-10.4%2B-003545?logo=mariadb&logoColor=white" alt="MariaDB 10.4+">
  <img src="https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white" alt="Bootstrap 5.3">
  <img src="https://img.shields.io/badge/Chart.js-4.4-FF6384?logo=chartdotjs&logoColor=white" alt="Chart.js 4.4">
  <br>
  <img src="https://img.shields.io/badge/dependensi-tanpa%20Composer-2ea44f" alt="Tanpa dependensi Composer">
  <img src="https://img.shields.io/badge/IKM-Permenpan%20RB%2014%2F2017-1e40af" alt="IKM Permenpan RB 14/2017">
  <img src="https://img.shields.io/badge/CSP-'self'%20·%20tanpa%20CDN-0f766e" alt="CSP self, tanpa CDN">
  <img src="https://img.shields.io/badge/lisensi-proprietary-lightgrey" alt="Lisensi proprietary">
  <img src="https://img.shields.io/github/last-commit/Syamsuddin/siwanita?label=commit%20terakhir" alt="Commit terakhir">
</p>

<p align="center">
  <b>Buku tamu digital dan survei Indeks Kepuasan Masyarakat (IKM)</b><br>
  untuk Badan Kepegawaian dan Pengembangan Sumber Daya Manusia (BKPSDM) Kabupaten Hulu Sungai Selatan.
</p>

<p align="center">
  <a href="#fitur">Fitur</a> ·
  <a href="#tangkapan-layar">Tangkapan Layar</a> ·
  <a href="#mulai-cepat">Mulai Cepat</a> ·
  <a href="#konfigurasi">Konfigurasi</a> ·
  <a href="#deploy-ke-server">Deploy</a> ·
  <a href="#dokumentasi-api">API</a> ·
  <a href="#keamanan">Keamanan</a>
</p>

---

## Tentang

SIWANITA mencatat setiap tamu yang datang ke kantor, mengikuti status pelayanannya, lalu mengumpulkan
survei kepuasan dari tamu yang sudah dilayani. Hasil survei diolah menjadi nilai IKM per periode dan
dicetak sebagai laporan resmi berkop instansi.

Ini adalah versi server dari aplikasi lama `APLIKASI_SIWANITA.html`. Di versi lama, data tersimpan di
`localStorage` browser masing-masing PC, sehingga mudah hilang dan tidak bisa digabung. Sekarang semua
data tersimpan di satu database MySQL/MariaDB dan diakses lewat API JSON dengan hak akses per peran.

## Fitur

### Buku tamu

- Form tamu dengan **komitmen anti-suap dan gratifikasi** yang wajib dicentang dan tercatat waktunya.
- Alur status yang hanya bisa maju: *menunggu → diterima → selesai*, aman dipakai beberapa petugas
  bersamaan.
- Pencarian (nama, instansi, No HP), filter status dan periode, serta detail kunjungan.

### Survei & IKM

- Survei 16 unsur dengan skala 1–4, diisi setelah tamu selesai dilayani. Satu tamu satu survei.
- Nilai IKM dihitung di server mengikuti pola **Permenpan RB 14/2017**: NRR per unsur, IKM = rata-rata
  NRR × 25, kategori mutu A/B/C/D tanpa celah di batas nilai.
- Profil responden (jenis kelamin, umur, pendidikan) dan daftar kritik & saran.

### Laporan & data

- Dashboard ringkas dan halaman penilaian dengan grafik (Chart.js).
- **Laporan IKM A4 siap cetak** berkop instansi dan blok tanda tangan pejabat; simpan sebagai PDF
  dari dialog cetak browser.
- Filter periode per bulan (atau semua waktu) di dashboard, data tamu, penilaian, export, dan laporan.
- **Import CSV** dari versi lama (pratinjau, deteksi duplikat, satu transaksi) dan **export CSV**
  35 kolom yang terbuka rapi di Excel.

### Halaman depan

- **Landing page publik** di alamat utama: statistik tamu (total, menunggu, diterima, selesai, hari ini,
  bulan ini) dan nilai IKM tahun berjalan. Hanya angka agregat, tanpa nama atau data pribadi tamu.
- **Login lewat modal** (tampilkan password, peringatan Caps Lock); `index.php#login` membuka modal
  langsung, dan `login.php` tetap tersedia sebagai halaman cadangan.

### Administrasi

- Tiga peran: **admin**, **operator**, **pimpinan**. Akun dibuat admin; password awal wajib diganti.
- Master data keperluan, yang dituju, dan pertanyaan survei, serta pengaturan kop laporan.
- **Jejak audit** untuk login, input, perubahan status, survei, import/export, dan perubahan pengguna.

## Tangkapan layar

> Data pada gambar adalah data contoh fiktif.

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/dashboard.jpg" alt="Dashboard"><p align="center"><b>Dashboard</b></p></td>
    <td width="50%"><img src="docs/screenshots/penilaian.jpg" alt="Penilaian IKM"><p align="center"><b>Penilaian IKM</b></p></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs/screenshots/data-tamu.jpg" alt="Data tamu"><p align="center"><b>Data tamu & status</b></p></td>
    <td width="50%"><img src="docs/screenshots/form-tamu.jpg" alt="Form daftar tamu"><p align="center"><b>Form daftar tamu</b></p></td>
  </tr>
</table>

<details>
<summary><b>Halaman login dan Laporan IKM cetak</b></summary>
<br>
<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/login.jpg" alt="Halaman login"><p align="center"><b>Login</b></p></td>
    <td width="50%"><img src="docs/screenshots/laporan-ikm.jpg" alt="Laporan IKM A4"><p align="center"><b>Laporan IKM (A4)</b></p></td>
  </tr>
</table>
</details>

## Teknologi

| Lapisan | Pilihan |
|---|---|
| Backend | PHP 8.1+ native (tanpa framework), PDO MySQL, sesi PHP |
| Database | MySQL 8.0.16+ atau MariaDB 10.4+ (InnoDB, utf8mb4) |
| Frontend | HTML + JavaScript tanpa build step, Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Chart.js 4.4.1 (semua disajikan lokal) |
| Server web | Apache (mod_rewrite) atau Nginx + PHP-FPM; server bawaan PHP untuk pengembangan |
| Test | Runner sendiri tanpa dependensi (`tests/jalankan.php`), CI GitHub Actions |

Composer **tidak wajib**. Aplikasi memakai autoloader sendiri bila folder `vendor/` tidak ada.

## Mulai cepat

**Persyaratan:** PHP 8.1+ dengan ekstensi `pdo_mysql`, `mbstring`, `json`; MySQL 8.0.16+ atau
MariaDB 10.4+.

```bash
git clone https://github.com/Syamsuddin/siwanita.git
cd siwanita

# 1. Database & user khusus aplikasi (hak minimal)
mysql -u root -p -e "CREATE DATABASE siwanita CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE USER 'siwanita'@'localhost' IDENTIFIED BY 'password-kuat'; GRANT SELECT,INSERT,UPDATE,DELETE ON siwanita.* TO 'siwanita'@'localhost';"
mysql -u root -p siwanita < database/schema.sql
mysql -u root -p siwanita < database/seed.sql

# 2. Konfigurasi
cp .env.example .env          # lalu isi DB_USER / DB_PASS

# 3. Akun admin pertama (password diketik di terminal; tidak ada password bawaan)
php bin/buat-admin.php admin "Administrator"

# 4. Jalankan (pengembangan)
php -S 127.0.0.1:8080 -t public public/router.php
```

Buka <http://127.0.0.1:8080>, klik **Masuk**, lalu login dengan akun admin tadi.

Ingin melihat dashboard berisi data? `php bin/seed-demo.php` mengisi tamu dan survei DEMO (bertanda,
nomor HP berawalan `0800`); hapus semuanya dengan `php bin/seed-demo.php --hapus`. Di server dengan
`APP_ENV=production` keduanya butuh `--paksa`. **Hapus data demo sebelum aplikasi dipakai resmi.**

Riwayat IKM per bulan 2026 untuk data demo bisa diselaraskan dengan baseline resmi lewat
`php bin/kalibrasi-ikm.php` (cek dulu dengan `--cek`): Januari-Juni mengikuti infografis IKM BKPSDM
HSS (nilai, jumlah responden, komposisi jenis kelamin), Juli-Desember proyeksi tren naik. Hanya survei
tamu demo yang diubah.

- `schema.sql` dan `seed.sql` aman dijalankan ulang (`IF NOT EXISTS` / `INSERT IGNORE`).
- `bin/buat-admin.php` juga dipakai untuk **mereset password admin** yang lupa.
- `seed.sql` hanya berisi data umum: keperluan, jabatan yang dituju, 16 pertanyaan survei, dan kop.
  **Nama pegawai serta nama/NIP pejabat penandatangan sengaja tidak disimpan di repositori.** Isi lewat
  menu **Master Data** setelah login, atau simpan di `database/seed.lokal.sql` (tidak di-commit,
  sudah ada di `.gitignore`) lalu jalankan setelah `seed.sql`:

  ```bash
  mysql -u root -p siwanita < database/seed.lokal.sql
  ```

### Memperbarui database yang sudah berjalan

`schema.sql` tidak mengubah tabel yang sudah ada. Jalankan file di `database/migrasi/` yang lebih baru
dari database Anda, berurutan menurut tanggal:

```bash
mysql -u root -p siwanita < database/migrasi/2026-12-08_users_sesi_versi.sql
```

## Konfigurasi

Semua konfigurasi ada di file `.env` di root proyek (di luar `public/`, tidak di-commit). Salin dari
[`.env.example`](.env.example).

| Variabel | Bawaan | Keterangan |
|---|---|---|
| `APP_ENV` | `production` | `production` atau `local` |
| `APP_DEBUG` | `false` | `true` menampilkan detail error. **Wajib `false` di produksi** |
| `APP_TIMEZONE` | `Asia/Makassar` | Zona waktu PHP dan MySQL (WITA) |
| `TRUSTED_PROXIES` | *(kosong)* | IP/CIDR reverse proxy tepercaya, dipisah koma. Lihat [Deploy](#di-belakang-reverse-proxy) |
| `DB_HOST`, `DB_PORT` | `127.0.0.1`, `3306` | Server database |
| `DB_NAME`, `DB_USER`, `DB_PASS` | `siwanita`, `siwanita`, – | Database dan user aplikasi |
| `SESSION_NAME` | `SIWANITASESSID` | Nama cookie sesi |
| `SESSION_SECURE` | `auto` | `auto` = cookie `Secure` otomatis saat HTTPS |
| `SESSION_IDLE_TIMEOUT` | `7200` | Logout otomatis setelah sekian detik tanpa aktivitas |
| `LOGIN_MAX_ATTEMPTS` | `5` | Batas gagal per username+IP (per IP = 4× nilai ini) |
| `LOGIN_LOCK_MINUTES` | `15` | Lama penguncian |
| `IMPORT_MAX_BYTES` | `5242880` | Ukuran maksimal file import CSV (5 MB) |
| `AUDIT_RETENSI_HARI` | `0` | Masa simpan audit log untuk `bin/bersihkan.php`; `0` = selamanya |
| `LOG_FILE` | `storage/logs/php-error.log` | Lokasi log error PHP |

## Deploy ke server

Arahkan **document root ke folder `public/`**. Folder `src/`, `database/`, `storage/`, `bin/`, dan
file `.env` harus berada di luar jangkauan web.

**Apache**: `public/.htaccess` dan `public/api/.htaccess` sudah disiapkan. Bila hosting tidak
mengizinkan document root diganti, `.htaccess` di root proyek meneruskan permintaan ke `public/` dan
memblokir folder sensitif.

**Nginx**:

```nginx
server {
    server_name siwanita.example.go.id;
    root /var/www/siwanita/public;
    index index.php;

    location /api/ { try_files $uri /api/index.php?$query_string; }
    location / { try_files $uri $uri/ =404; }
    location ~ /\. { deny all; }
    location = /router.php { deny all; }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }
}
```

**HTTPS wajib.** Cookie sesi otomatis diberi atribut `Secure` saat diakses lewat HTTPS. Setelah HTTPS
terpasang, aktifkan HSTS di `public/.htaccess`.

### Di belakang reverse proxy

Bila ada Nginx depan, load balancer, atau Cloudflare, isi `TRUSTED_PROXIES` dengan IP/CIDR proxy
tersebut. Tanpa itu, semua pengguna terbaca ber-IP proxy (batas login per IP berlaku untuk seluruh
kantor sekaligus) dan cookie tidak diberi `Secure` bila HTTPS diputus di proxy. `X-Forwarded-For` dan
`X-Forwarded-Proto` hanya dipercaya dari IP yang terdaftar.

### Cron

```bash
# Backup harian
0 23 * * * mysqldump --single-transaction -u siwanita -p'...' siwanita | gzip > /backup/siwanita_$(date +\%F).sql.gz

# Pembersihan log (login gagal kedaluwarsa; audit log bila AUDIT_RETENSI_HARI > 0)
0 1 * * * php /var/www/siwanita/bin/bersihkan.php >> /var/www/siwanita/storage/logs/bersihkan.log 2>&1
```

### Daftar periksa produksi

- [ ] `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, user database khusus (bukan `root`)
- [ ] Document root mengarah ke `public/`
- [ ] HTTPS aktif, lalu HSTS dinyalakan di `public/.htaccess`
- [ ] `TRUSTED_PROXIES` diisi bila di belakang reverse proxy
- [ ] `storage/logs/` bisa ditulis oleh user web server
- [ ] Migrasi di `database/migrasi/` sudah dijalankan
- [ ] Cron backup dan pembersihan terpasang; **restore backup sudah pernah diuji**
- [ ] `php tests/jalankan.php` lulus

## Test otomatis

Tanpa Composer/PHPUnit. Jalankan sebelum setiap rilis:

```bash
php tests/jalankan.php          # unit + integrasi
php tests/jalankan.php --unit   # unit saja (tanpa database)
```

Integrasi membuat database sementara `siwanita_test_<acak>`, menjalankan server bawaan PHP di port
acak, menguji lewat HTTP (hak akses, CSRF, penguncian login, sesi, alur tamu & survei, IKM, import,
export, halaman error), lalu menghapus database itu lagi. Database dan `.env` asli tidak disentuh.

Kredensial MySQL diambil dari `.env`, atau dari `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_USER`,
`TEST_DB_PASS`. User tersebut harus boleh `CREATE DATABASE`. Kode keluar `0` berarti semua lulus.
Test yang sama berjalan otomatis di GitHub Actions pada PHP 8.1, 8.3, dan 8.4 untuk setiap push dan
pull request.

## Peran dan hak akses

Hak akses diperiksa di server (`public/api/index.php`), bukan hanya disembunyikan di menu.

| Fitur | Admin | Operator | Pimpinan |
|---|:-:|:-:|:-:|
| Dashboard, Data Tamu (lihat), Penilaian, Cetak Laporan, Export CSV | ✓ | ✓ | ✓ |
| Daftar tamu, ubah status, isi survei, import CSV | ✓ | ✓ | |
| Pengguna, master data, pengaturan kop, log aktivitas | ✓ | | |
| Hapus semua data (ketik `HAPUS SEMUA` + password) | ✓ | | |

## Dokumentasi API

Semua endpoint di bawah `/api`. Respons berbentuk `{"ok": true, "data": ...}` atau
`{"ok": false, "message": ..., "errors": {...}}`. Request selain `GET` wajib membawa header
`X-CSRF-Token` (diambil dari `<meta name="csrf-token">`).

<details>
<summary><b>Daftar endpoint</b></summary>
<br>

| Fungsi | Metode & endpoint | Peran |
|---|---|---|
| Login / logout / sesi | `POST /login`, `POST /logout`, `GET /me` | publik / semua |
| Ganti password | `POST /password` | semua |
| Pengguna | `GET /users`, `POST /users`, `PATCH /users/{id}` | admin |
| Log aktivitas | `GET /audit?page=` | admin |
| Master data | `GET /master` (semua), `POST /master/{jenis}`, `PATCH /master/{jenis}/{id}` (admin) | |
| Pengaturan kop | `GET /pengaturan` (semua), `PUT /pengaturan` (admin) | |
| Daftar tamu | `GET /tamu?awal=&akhir=&status=&q=&page=` | semua |
| Detail tamu | `GET /tamu/{id}` | semua |
| Tambah tamu | `POST /tamu` | admin, operator |
| Ubah status | `PATCH /tamu/{id}/status` (hanya maju) | admin, operator |
| Hapus semua data | `POST /tamu/hapus-semua` (konfirmasi + password) | admin |
| Isi survei | `POST /survei` | admin, operator |
| Statistik | `GET /statistik/dashboard`, `GET /statistik/ikm` (`?awal=&akhir=`) | semua |
| Import CSV | `POST /import?mode=preview\|simpan` (multipart, field `file`) | admin, operator |
| Export CSV | `GET /export?awal=&akhir=&status=` | semua |
| Laporan cetak | `laporan.php?awal=&akhir=` | semua |

`{jenis}` = `keperluan`, `tujuan`, atau `pertanyaan`. Teks pertanyaan yang sudah dijawab dikunci, dan
nomor pertanyaan harus unik di antara pertanyaan aktif.
</details>

## Memindahkan data dari versi HTML lama

1. Di setiap PC/browser yang masih memakai `APLIKASI_SIWANITA.html`, klik **Export Data**.
   **Jangan** bersihkan cache browser sebelum ekspor.
2. Login ke SIWANITA sebagai admin/operator, buka **Import CSV**, lalu pilih file tersebut.
3. Periksa pratinjau: jumlah baris, survei yang ikut terbawa, error per baris, dan nama keperluan/tujuan
   yang belum ada di master.
4. Klik **Import Data**. Proses berjalan dalam satu transaksi: semua baris masuk, atau tidak satu pun.

<details>
<summary><b>Catatan import dan perbedaan dari versi lama</b></summary>

#### Catatan import

- Kolom dicocokkan berdasarkan **nama header**, jadi urutan kolom boleh berbeda. File tanpa header
  dikenali dari jumlah kolomnya (format 35/34, 33/32, atau 10 kolom).
- Baris yang sama (nama + No HP + tanggal) **otomatis dilewati**, jadi file dari beberapa PC aman
  diimport walau isinya tumpang tindih. Baris tanpa tanggal dianggap duplikat bila nama + No HP yang
  sama sudah pernah diimport.
- Nama keperluan/tujuan dicocokkan tanpa membedakan huruf besar/kecil dan aksen. Nama yang belum ada
  ditambahkan ke master sebagai **nonaktif**; aktifkan lewat Master Data bila masih dipakai.
- `SLTA/SMU/SMK` dikenali sebagai `SMA`, `SLTP/MTs` sebagai `SMP`, dan `D-III` sebagai `D3`. Angka 0
  di depan No HP yang dibuang Excel dipulihkan.
- Waktu survei asli tidak tersimpan di CSV, jadi tanggal survei diisi dengan tanggal kunjungan.

#### Perbedaan dari versi HTML lama

- Header CSV lama sebenarnya berisi **35 kolom** (bukan 34). Format ekspor tetap sama, dengan dua
  tambahan: kolom TANGGAL kini menyertakan jam, dan file diawali BOM UTF-8 agar terbaca benar di Excel.
- Kategori IKM tidak lagi punya celah (di versi lama, nilai seperti 64,995 tidak masuk kategori mana
  pun), dan NRR dipakai tanpa pembulatan sehingga kategori di batas tidak tergeser.
- Grafik tidak lagi hilang permanen setelah tampil "Belum ada data".
- Filter periode di Dashboard, Data Tamu, Penilaian, Export, dan Laporan.
- Keperluan "Lainnya" wajib disertai keterangan.
- Blok reset sekali jalan `ikmDataReset_20261204` dihapus.
</details>

## Keamanan

- `password_hash()` bcrypt cost 12 yang ditetapkan eksplisit, rehash otomatis, dan tidak ada password
  bawaan di kode.
- Waktu respons login sama untuk username yang ada maupun tidak, sehingga username tidak bisa ditebak.
- Pembatasan login: 5 kali gagal untuk satu username dari satu IP, atau 20 kali dari satu IP, berarti
  kunci 15 menit. Akun tidak bisa dikunci orang luar. Verifikasi ulang password (ganti password, hapus
  semua data) memakai batas yang sama.
- Cookie sesi `HttpOnly`, `SameSite=Lax`, `Secure` (di HTTPS), strict mode, `session_regenerate_id()`
  setelah login, dan logout otomatis saat tidak aktif.
- Peran dan status aktif dibaca ulang dari database di setiap request. Menonaktifkan akun, mengganti,
  atau mereset password langsung memutus sesi lain akun tersebut.
- Token CSRF di setiap request yang mengubah data; prepared statement PDO untuk semua query.
- Output di-escape di PHP (`e()`) maupun JavaScript (`esc()`), tanpa `onclick` inline.
- CSP hanya `'self'` (tanpa skrip inline, tanpa CDN), `X-Frame-Options`, `nosniff`. Library frontend
  disajikan lokal dari `public/assets/vendor/` (diambil dari tarball resmi npm, hash `sha512`
  dicocokkan).
- Export CSV dilindungi dari formula injection (`=`, `+`, `-`, `@`).
- Jejak audit untuk aksi penting.

Menemukan celah keamanan? Laporkan secara privat sesuai [SECURITY.md](SECURITY.md), jangan lewat Issue
publik.

## Struktur folder

<details>
<summary><b>Lihat struktur</b></summary>

```text
siwanita/
├── public/                     ← document root
│   ├── index.php               landing page publik (belum login) / kerangka aplikasi (sudah login)
│   ├── login.php               halaman login cadangan (utama: modal di landing page)
│   ├── laporan.php             Laporan IKM siap cetak A4
│   ├── router.php              router khusus `php -S` (tidak dipakai di Apache/Nginx)
│   ├── api/index.php           front controller semua endpoint JSON
│   └── assets/
│       ├── css/                app.css, laporan.css
│       ├── js/                 api.js (fetch + CSRF), app.js, charts.js, login.js, laporan.js
│       ├── img/                logo.jpg, bg.jpg
│       └── vendor/             Bootstrap, Bootstrap Icons, Chart.js (lokal, tanpa CDN)
├── src/
│   ├── bootstrap.php, config.php, helpers.php
│   ├── Database.php            koneksi PDO + helper query
│   ├── Auth.php                login, sesi, peran, pembatasan percobaan
│   ├── Core/                   Config, Http, HttpException, Router, Csrf, Validator
│   ├── Services/               Audit, Ikm, Periode, StatistikIkm, CsvTamu
│   ├── Controllers/            Auth, Tamu, Survei, Statistik, Master, Import, Export, User, Laporan
│   └── Views/                  landing.php, laporan_ikm.php + partials/ (halaman, modal, form login)
├── database/
│   ├── schema.sql, seed.sql
│   ├── seed.lokal.sql          data pegawai & penandatangan (lokal, tidak di-commit)
│   └── migrasi/                perubahan skema untuk database yang sudah berjalan
├── bin/                        buat-admin.php, bersihkan.php, seed-demo.php
├── tests/                      jalankan.php, unit.php, integrasi.php
├── docs/                       banner, social preview, tangkapan layar
├── storage/logs/
└── .env.example
```

</details>

## Rencana pengembangan

- **Mode kios** (`/isi-tamu` di tablet resepsionis): tamu mengisi data dan survei sendiri tanpa login.
- Export Excel `.xlsx` (`phpoffice/phpspreadsheet`) atau PDF langsung dari server (`dompdf/dompdf`).

Riwayat perubahan ada di [CHANGELOG.md](CHANGELOG.md).

## Kontribusi

1. Buat branch dari `main`.
2. Ikuti gaya kode yang ada: PHP `declare(strict_types=1)`, semua query lewat prepared statement, semua
   output di-escape, tanpa skrip inline.
3. Tambahkan atau sesuaikan test di `tests/`, lalu pastikan `php tests/jalankan.php` lulus.
4. Perubahan skema database disertai file baru di `database/migrasi/` dan pembaruan `schema.sql`.
5. Buka pull request; CI akan menjalankan test otomatis.

## Lisensi

Proprietary. Hak cipta © 2026 Tim BKPSDM Kabupaten Hulu Sungai Selatan. Kode sumber dapat dilihat di
repositori ini, tetapi penggunaan, penggandaan, atau distribusi memerlukan izin pemilik.

Library pihak ketiga di `public/assets/vendor/` memakai lisensi MIT masing-masing:
[Bootstrap](https://github.com/twbs/bootstrap/blob/main/LICENSE),
[Bootstrap Icons](https://github.com/twbs/icons/blob/main/LICENSE),
[Chart.js](https://github.com/chartjs/Chart.js/blob/master/LICENSE.md).

---

<p align="center">
  Dikembangkan untuk pelayanan publik yang bersih dan terukur di<br>
  <b>BKPSDM Kabupaten Hulu Sungai Selatan</b> · Kandangan, Kalimantan Selatan
</p>
