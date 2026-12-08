-- =====================================================================
-- SIWANITA - Sistem Wawasan Informasi Tamu
-- Skema database MySQL 8.0.16+ / MariaDB 10.4+
--
-- Jalankan pada database kosong:
--   CREATE DATABASE siwanita CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--   mysql -u <user> -p siwanita < database/schema.sql
--   mysql -u <user> -p siwanita < database/seed.sql
--
-- Semua tabel memakai CREATE TABLE IF NOT EXISTS, jadi aman dijalankan ulang.
-- Tidak ada DROP TABLE di file ini.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Pengguna aplikasi. Tidak ada pendaftaran mandiri: akun dibuat admin
-- lewat menu Pengguna, atau lewat CLI `php bin/buat-admin.php`.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap          VARCHAR(150) NOT NULL,
  username              VARCHAR(50)  NOT NULL,
  email                 VARCHAR(150) NULL,
  password_hash         VARCHAR(255) NOT NULL,
  role                  ENUM('admin','operator','pimpinan') NOT NULL DEFAULT 'operator',
  aktif                 TINYINT(1)   NOT NULL DEFAULT 1,
  wajib_ganti_password  TINYINT(1)   NOT NULL DEFAULT 0,
  -- Naik setiap password diganti/direset; sesi dengan versi lama otomatis putus.
  sesi_versi            INT UNSIGNED NOT NULL DEFAULT 0,
  last_login_at         DATETIME     NULL,
  created_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catatan percobaan login gagal, untuk pembatasan (default 5x / 15 menit).
CREATE TABLE IF NOT EXISTS login_gagal (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username    VARCHAR(50) NOT NULL,
  ip          VARCHAR(45) NOT NULL,
  created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_gagal_user (username, created_at),
  KEY idx_login_gagal_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Master data (dulu ditulis langsung di <select> HTML).
-- Entri tidak dihapus, cukup dinonaktifkan, supaya data tamu lama tetap
-- menunjuk ke nama yang benar.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ref_keperluan (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama    VARCHAR(100) NOT NULL,
  urutan  SMALLINT     NOT NULL DEFAULT 0,
  aktif   TINYINT(1)   NOT NULL DEFAULT 1,
  UNIQUE KEY uq_ref_keperluan_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ref_tujuan (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama    VARCHAR(150) NOT NULL,
  urutan  SMALLINT     NOT NULL DEFAULT 0,
  aktif   TINYINT(1)   NOT NULL DEFAULT 1,
  UNIQUE KEY uq_ref_tujuan_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pertanyaan survei IKM. `skala` menentukan label pilihan jawaban:
--   setuju -> Sangat tidak setuju / Tidak setuju / Setuju / Sangat setuju
--   sesuai -> Sangat tidak sesuai / Tidak sesuai / Sesuai / Sangat sesuai
CREATE TABLE IF NOT EXISTS pertanyaan (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nomor   TINYINT UNSIGNED NOT NULL,
  teks    VARCHAR(255)     NOT NULL,
  skala   ENUM('setuju','sesuai') NOT NULL DEFAULT 'setuju',
  aktif   TINYINT(1)       NOT NULL DEFAULT 1,
  KEY idx_pertanyaan_nomor (nomor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Buku tamu
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tamu (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tanggal             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nama_lengkap        VARCHAR(150) NOT NULL,
  instansi            VARCHAR(150) NOT NULL,
  jabatan             VARCHAR(100) NULL,
  no_hp               VARCHAR(20)  NOT NULL,
  alamat              VARCHAR(255) NULL,          -- kolom ALAMAT di CSV lama
  jenis_kelamin       ENUM('L','P') NOT NULL,
  umur                TINYINT UNSIGNED NOT NULL,
  pendidikan          ENUM('SD','SMP','SMA','D1','D2','D3','S1','S2','S3') NOT NULL,
  keperluan_id        INT UNSIGNED NOT NULL,
  tujuan_id           INT UNSIGNED NOT NULL,
  keterangan          TEXT         NULL,
  catatan             TEXT         NULL,          -- kolom CATATAN di CSV lama
  komitmen_anti_suap  TINYINT(1)   NOT NULL DEFAULT 0,
  komitmen_at         DATETIME     NULL,
  status              ENUM('menunggu','diterima','selesai') NOT NULL DEFAULT 'menunggu',
  sumber              ENUM('form','import') NOT NULL DEFAULT 'form',
  created_by          INT UNSIGNED NULL,
  created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_tamu_umur CHECK (umur BETWEEN 1 AND 120),
  CONSTRAINT fk_tamu_keperluan FOREIGN KEY (keperluan_id) REFERENCES ref_keperluan(id),
  CONSTRAINT fk_tamu_tujuan    FOREIGN KEY (tujuan_id)    REFERENCES ref_tujuan(id),
  CONSTRAINT fk_tamu_user      FOREIGN KEY (created_by)   REFERENCES users(id) ON DELETE SET NULL,
  KEY idx_tamu_tanggal (tanggal),
  KEY idx_tamu_status (status),
  KEY idx_tamu_nama (nama_lengkap),
  KEY idx_tamu_nohp (no_hp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Survei IKM: satu tamu satu survei. Jawaban disimpan per baris
-- (bukan kolom q1..q16) supaya pertanyaan bisa ditambah/diganti
-- tanpa mengubah tabel.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS survei (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tamu_id       INT UNSIGNED NOT NULL,
  kritik_saran  TEXT         NULL,
  nilai_ikm     DECIMAL(5,2) NOT NULL,            -- dihitung server
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_survei_tamu (tamu_id),
  KEY idx_survei_created (created_at),
  CONSTRAINT fk_survei_tamu FOREIGN KEY (tamu_id)    REFERENCES tamu(id)  ON DELETE CASCADE,
  CONSTRAINT fk_survei_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS survei_jawaban (
  survei_id      INT UNSIGNED NOT NULL,
  pertanyaan_id  INT UNSIGNED NOT NULL,
  nilai          TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (survei_id, pertanyaan_id),
  KEY idx_jawaban_pertanyaan (pertanyaan_id),
  CONSTRAINT chk_jawaban_nilai CHECK (nilai BETWEEN 1 AND 4),
  CONSTRAINT fk_jawaban_survei     FOREIGN KEY (survei_id)     REFERENCES survei(id)     ON DELETE CASCADE,
  CONSTRAINT fk_jawaban_pertanyaan FOREIGN KEY (pertanyaan_id) REFERENCES pertanyaan(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Pengaturan bebas (kop laporan, pejabat penandatangan, dll.)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengaturan (
  kunci  VARCHAR(50) NOT NULL PRIMARY KEY,
  nilai  TEXT        NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Jejak audit. Tanpa foreign key ke users supaya log tetap utuh.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_log (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NULL,
  aksi        VARCHAR(50)  NOT NULL,
  detail      JSON         NULL,
  ip          VARCHAR(45)  NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_created (created_at),
  KEY idx_audit_user (user_id),
  KEY idx_audit_aksi (aksi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
