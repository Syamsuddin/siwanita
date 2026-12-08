-- =====================================================================
-- Migrasi 2026-12-08: kolom users.sesi_versi
--
-- Untuk database yang dibuat dari schema.sql SEBELUM tanggal ini.
-- Database baru dari schema.sql terbaru sudah memiliki kolom ini.
--
--   mysql -u <user> -p siwanita < database/migrasi/2026-12-08_users_sesi_versi.sql
--
-- Dampak: setelah kode baru dipasang, semua pengguna yang sedang login
-- akan diminta login ulang satu kali.
--
-- Rollback (bila kode dikembalikan ke versi lama):
--   ALTER TABLE users DROP COLUMN sesi_versi;
-- =====================================================================

ALTER TABLE users
  ADD COLUMN sesi_versi INT UNSIGNED NOT NULL DEFAULT 0 AFTER wajib_ganti_password;
