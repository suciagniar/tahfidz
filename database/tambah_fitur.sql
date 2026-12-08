-- Khusus kalau database lama mau dipertahankan: hanya menambah tabel baru (absensi, penanda tuntas, lencana).
USE `tahfidz`;

-- Pertemuan / sesi belajar yang dibuat guru
CREATE TABLE IF NOT EXISTS `pertemuan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pengajar_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `judul` varchar(150) NOT NULL,
  `materi` text DEFAULT NULL,
  `mode` enum('guru','mandiri') NOT NULL DEFAULT 'guru',
  `buka_sampai` datetime DEFAULT NULL,
  `final` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `pengajar_id` (`pengajar_id`),
  KEY `tanggal` (`tanggal`),
  CONSTRAINT `pertemuan_ibfk_1` FOREIGN KEY (`pengajar_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Absensi murid per pertemuan
CREATE TABLE IF NOT EXISTS `absensi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pertemuan_id` int(11) NOT NULL,
  `siswa_id` int(11) NOT NULL,
  `status` enum('hadir','izin','sakit','alpa') NOT NULL DEFAULT 'hadir',
  `keterangan` varchar(255) DEFAULT NULL,
  `via` enum('guru','mandiri','otomatis') NOT NULL DEFAULT 'guru',
  `waktu_absen` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_absen` (`pertemuan_id`,`siswa_id`),
  KEY `siswa_id` (`siswa_id`),
  CONSTRAINT `absensi_ibfk_1` FOREIGN KEY (`pertemuan_id`) REFERENCES `pertemuan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `absensi_ibfk_2` FOREIGN KEY (`siswa_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Penanda tuntas manual oleh guru (juz atau surah yang sudah dihafal sebelumnya / di luar aplikasi)
CREATE TABLE IF NOT EXISTS `hafalan_manual` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `siswa_id` int(11) NOT NULL,
  `jenis` enum('juz','surah') NOT NULL,
  `nomor` int(11) NOT NULL,
  `ditandai_oleh` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_manual` (`siswa_id`,`jenis`,`nomor`),
  KEY `ditandai_oleh` (`ditandai_oleh`),
  CONSTRAINT `hm_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hm_ibfk_2` FOREIGN KEY (`ditandai_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Lencana yang sudah diraih murid
CREATE TABLE IF NOT EXISTS `lencana_murid` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `siswa_id` int(11) NOT NULL,
  `kode` varchar(30) NOT NULL,
  `diraih_pada` date NOT NULL,
  `dilihat` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_lencana` (`siswa_id`,`kode`),
  CONSTRAINT `lm_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Kalau tabel pertemuan/absensi sudah ada dari versi lama, jalankan juga database/tambah_absen_mandiri.sql
