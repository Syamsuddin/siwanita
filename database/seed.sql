-- =====================================================================
-- SIWANITA - data awal
-- Dipindahkan dari APLIKASI_SIWANITA.html (opsi <select> dan 16
-- pertanyaan survei). Memakai INSERT IGNORE, aman dijalankan ulang.
--
-- Akun admin TIDAK dibuat di sini (tidak ada password bawaan).
-- Buat akun admin pertama dengan:
--   php bin/buat-admin.php admin "Administrator"
--
-- Nama & NIP pejabat penandatangan di bawah adalah PLACEHOLDER. Ubah lewat
-- menu Master Data > Pengaturan, atau lewat database/seed.lokal.sql.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Keperluan kunjungan
-- ---------------------------------------------------------------------
INSERT IGNORE INTO ref_keperluan (nama, urutan, aktif) VALUES
  ('Berkas CPNS', 1, 1),
  ('Berkas PNS', 2, 1),
  ('Kenaikan Pangkat', 3, 1),
  ('Pensiun', 4, 1),
  ('Mutasi', 5, 1),
  ('Pelatihan', 6, 1),
  ('Cuti', 7, 1),
  ('Berkala', 8, 1),
  ('Izin Belajar', 9, 1),
  ('Setya Lencana', 10, 1),
  ('Tugas Belajar', 11, 1),
  ('Jafung', 12, 1),
  ('ASN Berahlak', 13, 1),
  ('Karis Karsu', 14, 1),
  ('Perceraian', 15, 1),
  ('TPP', 16, 1),
  ('SKP', 17, 1),
  ('Konsultasi', 18, 1),
  ('Lainnya', 19, 1);

-- ---------------------------------------------------------------------
-- Yang dituju (jabatan). Nama pegawai TIDAK disimpan di repositori:
-- tambahkan lewat menu Master Data, atau lewat database/seed.lokal.sql
-- (tidak di-commit). Jika ada mutasi, nonaktifkan, jangan dihapus.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO ref_tujuan (nama, urutan, aktif) VALUES
  ('Kepala BKPSDM', 1, 1),
  ('Sekretaris BKPSDM', 2, 1),
  ('Kepala Bidang Pengadaan, Mutasi, Data dan Informasi Kepegawaian ASN', 3, 1),
  ('Kepala Bidang Disiplin, Penghargaan dan Penilaian Kinerja ASN', 4, 1),
  ('Kepala Bidang Pengembangan Sumber Daya Manusia', 5, 1),
  ('Staf BKPSDM', 99, 1)
;

-- ---------------------------------------------------------------------
-- 16 pertanyaan survei IKM (skala 1-4)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO pertanyaan (id, nomor, teks, skala, aktif) VALUES
  (1, 1, 'Informasi pelayanan tersedia melalui media elektronik maupun nonelektronik', 'setuju', 1),
  (2, 2, 'Kesesuaian persyaratan dengan informasi yang diberikan', 'sesuai', 1),
  (3, 3, 'Standar dan prosedur layanan diinformasikan dengan jelas', 'setuju', 1),
  (4, 4, 'Prosedur/Alur layanan mudah dipahami dan dilakukan', 'setuju', 1),
  (5, 5, 'Layanan diberikan sesuai prosedur tanpa kecurangan', 'setuju', 1),
  (6, 6, 'Jangka waktu layanan sesuai dengan yang diinformasikan', 'sesuai', 1),
  (7, 7, 'Biaya layanan sesuai dengan yang diinformasikan', 'sesuai', 1),
  (8, 8, 'Tidak ada pungutan liar (pungli) dalam pelayanan', 'setuju', 1),
  (9, 9, 'Tidak ada percaloan/perantara tidak resmi dalam pelayanan', 'setuju', 1),
  (10, 10, 'Produk layanan yang diterima sesuai dengan yang dipublikasikan', 'sesuai', 1),
  (11, 11, 'Petugas merespon kebutuhan dengan cepat', 'setuju', 1),
  (12, 12, 'Petugas melayani saya dengan ramah', 'setuju', 1),
  (13, 13, 'Seluruh pengguna layanan dilayani secara adil tanpa diskriminasi', 'setuju', 1),
  (14, 14, 'Pelayanan diberikan tanpa imbalan uang, barang, atau fasilitas di luar aturan', 'setuju', 1),
  (15, 15, 'Layanan konsultasi dan pengaduan mudah diakses', 'setuju', 1),
  (16, 16, 'Sarana prasarana nyaman dan mudah digunakan', 'setuju', 1);

-- ---------------------------------------------------------------------
-- Pengaturan kop dan penandatangan Laporan IKM
-- ---------------------------------------------------------------------
INSERT IGNORE INTO pengaturan (kunci, nilai) VALUES
  ('nama_aplikasi',    'SIWANITA'),
  ('kepanjangan',      'Sistem Wawasan Informasi Tamu'),
  ('pemda',            'Pemerintah Kabupaten Hulu Sungai Selatan'),
  ('instansi',         'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia'),
  ('instansi_singkat', 'BKPSDM Hulu Sungai Selatan'),
  ('alamat',           'Jl. Panglima Batur No. 33 Kandangan 71211'),
  ('motto',            'Kami berkomitmen Tidak Menerima Imbalan Dalam Jenis Apapun'),
  ('kota_ttd',         'Kandangan'),
  ('ttd_jabatan',      'Kepala BKPSDM'),
  ('ttd_nama',         'Nama Kepala BKPSDM'),
  ('ttd_nip',          '19XXXXXXXXXXXXXXXX');
