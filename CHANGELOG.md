# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/), dan versi mengikuti
[Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

### Ditambahkan

- `bin/kalibrasi-ikm.php`: menyelaraskan survei DEMO agar IKM per bulan 2026 mengikuti baseline
  resmi Januari-Juni (97,75; 97,88; 97,92; 98,00; 98,75; 98,75 beserta jumlah responden dan
  komposisi jenis kelamin) dan proyeksi tren naik Juli-Desember (98,89 s/d 99,28). Survei asli tidak
  diubah tetapi ikut dihitung; hasil diverifikasi dengan rumus aplikasi (`--cek` untuk melihat saja).

### Diubah

- Filter periode di Dashboard, Data Tamu, dan Penilaian kini berupa dropdown per bulan
  ("Semua waktu", lalu bulan-bulan dari data tamu tertua sampai bulan ini, terbaru di atas).
  Pilihan hari ini, triwulan, tahun, dan rentang tanggal dihapus. Export CSV dan Cetak Laporan IKM
  mengikuti bulan yang dipilih.

### Diperbaiki

- Filter periode tidak berfungsi di semua halaman: helper `view()` mengabaikan variabel `$nama`
  milik partial (bentrok dengan parameternya sendiri), sehingga atribut `data-periode` selalu
  bernilai `partials/periode_filter` dan dropdown tidak pernah memicu pemuatan ulang data. Export
  CSV dan Cetak Laporan IKM pun selalu memakai seluruh data. Ditambah test regresi.

## [1.1.0] - 2026-12-08

### Ditambahkan

- Landing page publik di alamat utama (`index.php` saat belum login): kartu statistik total tamu,
  menunggu, diterima, dan selesai, ditambah tamu hari ini, tamu bulan ini, serta nilai dan mutu IKM
  tahun berjalan. Angka dihitung di server dan hanya berupa agregat, tanpa nama, instansi, nomor HP,
  atau komentar tamu.
- Login lewat modal di landing page, dengan tombol tampilkan/sembunyikan password, peringatan Caps
  Lock, dan indikator proses. Alamat `index.php#login` membuka modal secara otomatis.
- `bin/seed-demo.php` untuk mengisi data DEMO tamu dan survei IKM (bertanda, deterministik, nomor HP
  berawalan `0800`) serta menghapusnya kembali dengan `--hapus`.
- Test integrasi landing page: statistik tampil, data pribadi tidak bocor, login dari landing berhasil.

### Diubah

- Pengunjung yang belum login tidak lagi dialihkan ke `login.php`, tetapi melihat landing page.
- Logout kembali ke landing page; sesi berakhir (API 401) dan `laporan.php` tanpa login diarahkan ke
  `index.php#login`.
- Form login dipindah ke `src/Views/partials/form_login.php` dan dipakai bersama oleh modal dan
  `login.php`, yang kini menjadi halaman cadangan dengan tautan kembali ke beranda.

## [1.0.0] - 2026-12-08

Rilis pertama versi server (PHP + MySQL), pengganti `APLIKASI_SIWANITA.html` yang menyimpan data di
`localStorage` browser.

### Ditambahkan

- Login berbasis sesi dengan tiga peran (admin, operator, pimpinan) dan wajib ganti password awal.
- Buku tamu dengan komitmen anti-suap/gratifikasi, alur status menunggu → diterima → selesai.
- Survei IKM 16 unsur; nilai dihitung server mengikuti Permenpan RB 14/2017.
- Dashboard, halaman penilaian dengan grafik, dan Laporan IKM A4 siap cetak.
- Filter periode (hari, bulan, triwulan, tahun, rentang) di semua laporan.
- Import CSV dari versi lama (pratinjau, deteksi duplikat, satu transaksi) dan export CSV 35 kolom.
- Master data (keperluan, yang dituju, pertanyaan) dan pengaturan kop/penandatangan laporan.
- Manajemen pengguna dan jejak audit.
- `bin/buat-admin.php` untuk akun admin pertama/reset, `bin/bersihkan.php` untuk cron pembersihan log.
- Test otomatis tanpa dependensi (`php tests/jalankan.php`) dan CI GitHub Actions (PHP 8.1, 8.3, 8.4).

### Keamanan

- Pembatasan login per username+IP dan per IP; akun tidak bisa dikunci orang luar.
- Hash bcrypt cost 12 ditetapkan eksplisit, termasuk hash pengganti (anti enumerasi username).
- Sesi diputus saat password diganti/direset (`users.sesi_versi`).
- Verifikasi ulang password ikut dibatasi percobaannya.
- Aset Bootstrap, Bootstrap Icons, dan Chart.js disajikan lokal; CSP hanya `'self'`.
- Dukungan `TRUSTED_PROXIES` untuk IP klien dan HTTPS di balik reverse proxy.

### Migrasi database

- `database/migrasi/2026-12-08_users_sesi_versi.sql` untuk database yang dibuat sebelum rilis ini.

[Unreleased]: https://github.com/Syamsuddin/siwanita/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/Syamsuddin/siwanita/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Syamsuddin/siwanita/releases/tag/v1.0.0
