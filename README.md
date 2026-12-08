# SIWANITA: Sistem Wawasan Informasi Tamu

Buku tamu dan survei IKM untuk BKPSDM Hulu Sungai Selatan. Aplikasi ini adalah versi server
(PHP 8.1+, MySQL/MariaDB) dari `APLIKASI_SIWANITA.html`. Data tidak lagi tersimpan di
`localStorage` browser. Semua data disimpan di database dan diakses lewat API JSON.

## Persyaratan

- PHP 8.1 atau lebih baru, dengan ekstensi `pdo_mysql`, `mbstring`, dan `json`
- MySQL 8.0.16+ atau MariaDB 10.4+
- Apache (mod_rewrite) atau Nginx + PHP-FPM. Untuk pengembangan cukup server bawaan PHP.
- Composer **tidak wajib**. Aplikasi memakai autoloader sendiri bila folder `vendor/` tidak ada.

## Instalasi

```bash
# 1. Database
mysql -u root -p -e "CREATE DATABASE siwanita CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE USER 'siwanita'@'localhost' IDENTIFIED BY 'password-kuat'; GRANT SELECT,INSERT,UPDATE,DELETE ON siwanita.* TO 'siwanita'@'localhost';"
mysql -u root -p siwanita < database/schema.sql
mysql -u root -p siwanita < database/seed.sql

# 2. Konfigurasi
cp .env.example .env        # lalu isi DB_USER / DB_PASS

# 3. Akun admin pertama (password diketik di terminal, tidak ada password bawaan)
php bin/buat-admin.php admin "Administrator"

# 4. Jalankan (pengembangan)
php -S 127.0.0.1:8080 -t public public/router.php
# buka http://127.0.0.1:8080
```

`schema.sql` dan `seed.sql` aman dijalankan ulang karena memakai `IF NOT EXISTS` / `INSERT IGNORE`.
`bin/buat-admin.php` juga dipakai untuk **mereset password admin** yang lupa.

**Memperbarui database yang sudah berjalan**: `schema.sql` tidak mengubah tabel yang sudah ada.
Jalankan file di `database/migrasi/` yang lebih baru dari database Anda, berurutan menurut tanggal:

```bash
mysql -u root -p siwanita < database/migrasi/2026-12-08_users_sesi_versi.sql
```

## Deploy ke server

Arahkan **document root ke folder `public/`**. Folder `src/`, `database/`, `storage/`, dan file
`.env` harus berada di luar jangkauan web.

**Apache**: `public/.htaccess` dan `public/api/.htaccess` sudah disiapkan. Bila hosting tidak
mengizinkan document root diganti, file `.htaccess` di root proyek meneruskan permintaan ke `public/`
dan memblokir folder sensitif.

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

Wajib memakai **HTTPS**. Cookie sesi otomatis diberi atribut `Secure` saat diakses lewat HTTPS
(`SESSION_SECURE=auto`). Setelah HTTPS terpasang, aktifkan HSTS di `public/.htaccess`.

**Di belakang reverse proxy / load balancer** (Nginx depan, Cloudflare, dll.): isi `TRUSTED_PROXIES`
di `.env` dengan IP/CIDR proxy. Tanpa itu, semua pengguna terbaca ber-IP proxy (batas login per IP
berlaku untuk seluruh kantor sekaligus) dan cookie tidak diberi `Secure` bila HTTPS diputus di proxy.
`X-Forwarded-For` / `X-Forwarded-Proto` hanya dipercaya dari IP yang terdaftar di sana.

Pastikan folder `storage/logs/` bisa ditulis oleh user web server (PHP-FPM / Apache).

**Backup harian** (crontab):

```bash
0 23 * * * mysqldump --single-transaction -u siwanita -p'...' siwanita | gzip > /backup/siwanita_$(date +\%F).sql.gz
```

**Pembersihan log** (crontab): menghapus catatan login gagal yang sudah kedaluwarsa, dan audit log
yang lebih tua dari `AUDIT_RETENSI_HARI` bila diisi (default `0` = audit disimpan selamanya).

```bash
0 1 * * * php /var/www/siwanita/bin/bersihkan.php >> /var/www/siwanita/storage/logs/bersihkan.log 2>&1
```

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
`TEST_DB_PASS`. User MySQL tersebut harus boleh `CREATE DATABASE`. Kode keluar `0` berarti semua lulus.

## Struktur folder

```
siwanita/
├── public/                     ← document root
│   ├── index.php               kerangka aplikasi (cek sesi, menu sesuai peran)
│   ├── login.php               halaman login
│   ├── laporan.php             Laporan IKM siap cetak A4
│   ├── router.php              router khusus `php -S` (tidak dipakai di Apache/Nginx)
│   ├── api/index.php           front controller semua endpoint JSON
│   └── assets/
│       ├── css/app.css         gaya dari <style> lama + tambahan
│       ├── css/laporan.css     gaya laporan cetak
│       ├── js/api.js           pembungkus fetch + token CSRF
│       ├── js/app.js           logika halaman (pengganti <script> lama)
│       ├── js/charts.js        semua grafik Chart.js
│       ├── js/login.js, laporan.js
│       ├── img/logo.jpg, bg.jpg   gambar yang dulu di-embed base64
│       └── vendor/             Bootstrap, Bootstrap Icons, Chart.js (lokal, tanpa CDN)
├── src/
│   ├── bootstrap.php, config.php, helpers.php
│   ├── Database.php            koneksi PDO + helper query (prepared statement)
│   ├── Auth.php                login, sesi, peran, pembatasan login gagal
│   ├── Core/                   Config, Http, HttpException, Router, Csrf, Validator
│   ├── Services/               Audit, Ikm (rumus & kategori), Periode, StatistikIkm, CsvTamu
│   ├── Controllers/            Auth, Tamu, Survei, Statistik, Master, Import, Export, User, Laporan
│   └── Views/                  laporan_ikm.php + partials/ (halaman & modal)
├── database/schema.sql, seed.sql
│   └── migrasi/                perubahan skema untuk database yang sudah berjalan
├── bin/buat-admin.php, bersihkan.php
├── tests/                      test otomatis (php tests/jalankan.php)
├── storage/logs/
├── .env.example
└── composer.json               opsional
```

## Peran dan hak akses

Hak akses diperiksa di server (`public/api/index.php`), bukan hanya disembunyikan di menu.

| Fitur | Admin | Operator | Pimpinan |
|---|:-:|:-:|:-:|
| Dashboard, Data Tamu (lihat), Penilaian, Cetak Laporan, Export CSV | ✓ | ✓ | ✓ |
| Daftar tamu, ubah status, isi survei, import CSV | ✓ | ✓ | |
| Pengguna, master data, pengaturan kop, log aktivitas | ✓ | | |
| Hapus semua data (ketik `HAPUS SEMUA` + password) | ✓ | | |

Akun baru dibuat admin dengan password sementara. Pengguna wajib menggantinya saat login pertama.

## Endpoint API

Semua di bawah `/api`. Format respons: `{"ok": true, "data": ...}` atau `{"ok": false, "message": ..., "errors": {...}}`.
Permintaan selain GET wajib membawa header `X-CSRF-Token`.

| Fungsi lama (HTML) | Endpoint |
|---|---|
| `handleLogin` / `logout` / `checkAuth` | `POST /login`, `POST /logout`, `GET /me` |
| (baru) ganti password | `POST /password` |
| `handleRegister` | `GET/POST /users`, `PATCH /users/{id}` (khusus admin) |
| `<select>` keperluan, tujuan, pertanyaan | `GET /master`, `POST /master/{jenis}`, `PATCH /master/{jenis}/{id}` (teks pertanyaan yang sudah dijawab dikunci; nomor unik di antara pertanyaan aktif) |
| (baru) kop & penandatangan laporan | `GET /pengaturan`, `PUT /pengaturan` |
| `saveGuest` | `POST /tamu` |
| `updateGuestsTable` | `GET /tamu?awal=&akhir=&status=&q=&page=` |
| (baru) detail tamu | `GET /tamu/{id}` |
| `updateGuestStatus` | `PATCH /tamu/{id}/status` (hanya maju: menunggu → diterima → selesai) |
| `submitSurvey` | `POST /survei` (IKM dihitung server) |
| `updateDashboard` | `GET /statistik/dashboard?awal=&akhir=` |
| `updateAssessment` | `GET /statistik/ikm?awal=&akhir=` |
| `importCSV` | `POST /import?mode=preview\|simpan` (multipart, field `file`) |
| `exportData` | `GET /export?awal=&akhir=&status=` |
| `cetakLaporanIKM` | `laporan.php?awal=&akhir=` |
| `hapusSemuaData` | `POST /tamu/hapus-semua` (admin + konfirmasi + password) |
| (baru) log aktivitas | `GET /audit?page=` |

## Memindahkan data lama dari browser

1. Di setiap PC/browser yang masih memakai `APLIKASI_SIWANITA.html`, klik **Export Data**.
   **Jangan** bersihkan cache browser sebelum ekspor.
2. Login ke aplikasi baru sebagai admin/operator, buka **Import CSV**, lalu pilih file tersebut.
3. Periksa pratinjau. Sistem menampilkan jumlah baris, survei yang ikut terbawa, error per baris,
   dan nama "Yang Dituju"/"Keperluan" yang belum ada di master.
4. Klik **Import Data**. Proses berjalan dalam satu transaksi: semua baris masuk, atau tidak satu pun.

Catatan import:
- Kolom dicocokkan berdasarkan **nama header**, jadi urutan kolom boleh berbeda. File tanpa
  header tetap dikenali berdasarkan jumlah kolom (format 35/34, 33/32, atau 10 kolom).
- Baris yang sama persis (nama + no HP + tanggal) **otomatis dilewati**, jadi file dari beberapa
  PC aman diimport walaupun isinya tumpang tindih.
- Nama keperluan/tujuan yang belum ada ditambahkan ke master sebagai **nonaktif**. Data lama tetap
  utuh, tapi nama itu tidak muncul di form. Aktifkan lewat Master Data bila memang masih dipakai.
- `SLTA/SMU/SMK` dikenali sebagai `SMA`, `SLTP/MTs` sebagai `SMP`, dan `D-III` sebagai `D3`. Angka 0
  di depan no HP yang dibuang Excel dipulihkan.
- Waktu survei asli tidak tersimpan di CSV, jadi tanggal survei diisi dengan tanggal kunjungan.

## Perbedaan dari versi HTML lama

- Header CSV lama sebenarnya berisi **35 kolom** (bukan 34 seperti tertulis). Format ekspor tetap
  sama, dengan dua tambahan: kolom TANGGAL kini menyertakan jam, dan file diawali BOM UTF-8 supaya
  terbaca benar di Excel.
- Kategori IKM dihitung setelah nilai dibulatkan ke 2 desimal. Di versi lama, nilai seperti 64,995
  tidak masuk kategori mana pun.
- Grafik tidak lagi hilang permanen setelah tampil "Belum ada data".
- Survei hasil impor memakai tanggal kunjungan, bukan tanggal impor, sehingga periode laporan tidak
  bergeser.
- Rumus IKM: NRR per unsur × 1/n × 25 (pola Permenpan RB 14/2017). Hasilnya identik dengan rumus
  lama selama semua pertanyaan dijawab. NRR dipakai tanpa pembulatan; angka 2 desimal hanya untuk
  tampilan, sehingga kategori di batas (mis. 88,30 / 88,31) tidak tergeser pembulatan.
- Filter periode (hari/bulan/triwulan/tahun/rentang) di Dashboard, Data Tamu, Penilaian, Export,
  dan Laporan.
- Keperluan "Lainnya" wajib disertai keterangan.
- Blok reset sekali jalan `ikmDataReset_20261204` dihapus.

## Keamanan yang sudah diterapkan

- `password_hash()` / `password_verify()` dan rehash otomatis. Tidak ada password bawaan di kode.
- Sesi memakai cookie `HttpOnly`, `SameSite=Lax`, `Secure` (di HTTPS), mode ketat (strict mode),
  `session_regenerate_id()` setelah login, dan logout otomatis bila tidak aktif (default 2 jam).
- Token CSRF di setiap permintaan yang mengubah data.
- Pembatasan login: 5 kali gagal untuk satu username dari satu IP → kunci 15 menit; 20 kali gagal
  dari satu IP (username apa pun) → IP itu dikunci 15 menit. Penguncian tidak berlaku global per
  username, supaya orang luar tidak bisa mengunci akun admin.
- Waktu respons login sama untuk username yang ada maupun tidak (hash bcrypt cost 12 ditetapkan
  eksplisit, termasuk hash pengganti), sehingga username tidak bisa ditebak dari waktu respons.
- Semua query memakai prepared statement PDO.
- Output di-escape, baik di PHP (`e()`) maupun di JS (`esc()`). Tidak ada `onclick` inline.
- Header CSP hanya `'self'` (tanpa skrip inline, tanpa CDN), `X-Frame-Options`, dan `nosniff`.
  Bootstrap 5.3.3, Bootstrap Icons 1.11.3, dan Chart.js 4.4.1 disajikan dari `public/assets/vendor/`
  (diambil dari tarball resmi npm dan dicocokkan hash `sha512`-nya).
- Peran dan status aktif dibaca ulang dari database di setiap permintaan, sehingga akun yang
  dinonaktifkan langsung terputus. Ganti password (sendiri) atau reset password (oleh admin/CLI)
  menaikkan `users.sesi_versi`, sehingga semua sesi lain akun tersebut ikut terputus.
- Verifikasi ulang password (ganti password, hapus semua data) memakai batas percobaan yang sama
  dengan login.
- Ekspor CSV melindungi dari formula injection (`=`, `+`, `-`, `@`).
- Jejak audit untuk login, input, ubah status, survei, impor, ekspor, hapus data, serta perubahan
  pengguna dan master.

## Pengembangan lanjutan

- **Mode kios** (`/isi-tamu` di tablet resepsionis): tamu mengisi data dan survei sendiri tanpa login.
- Export Excel `.xlsx` (`phpoffice/phpspreadsheet`) atau PDF di server (`dompdf/dompdf`).
