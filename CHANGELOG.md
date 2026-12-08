# Changelog

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/), dan versi mengikuti
[Semantic Versioning](https://semver.org/lang/id/).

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

