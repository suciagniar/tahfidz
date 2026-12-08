-- Khusus kalau database lama (yang sudah ada tabel pertemuan & absensi) mau dipertahankan:
-- menambah fitur "murid absen sendiri dengan timer". Aman dijalankan lebih dari sekali.
-- Import lewat phpMyAdmin: pilih database `tahfidz` -> tab "Import" -> pilih file ini.
USE `tahfidz`;

ALTER TABLE `pertemuan`
  ADD COLUMN IF NOT EXISTS `mode` enum('guru','mandiri') NOT NULL DEFAULT 'guru' AFTER `materi`,
  ADD COLUMN IF NOT EXISTS `buka_sampai` datetime DEFAULT NULL AFTER `mode`,
  ADD COLUMN IF NOT EXISTS `final` tinyint(1) NOT NULL DEFAULT 1 AFTER `buka_sampai`;

ALTER TABLE `absensi`
  ADD COLUMN IF NOT EXISTS `via` enum('guru','mandiri','otomatis') NOT NULL DEFAULT 'guru' AFTER `keterangan`,
  ADD COLUMN IF NOT EXISTS `waktu_absen` datetime DEFAULT NULL AFTER `via`;
