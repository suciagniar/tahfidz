-- ============================================================
-- Database Aplikasi Tahfidz (lengkap, siap import)
-- Import lewat phpMyAdmin: tab "Import" -> pilih file ini -> Kirim.
-- File ini membuat database `tahfidz` dari nol. Kalau database lama
-- masih berisi data penting, backup dulu karena tabelnya akan dibuat ulang.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `tahfidz` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `tahfidz`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `lencana_murid`;
DROP TABLE IF EXISTS `hafalan_manual`;
DROP TABLE IF EXISTS `absensi`;
DROP TABLE IF EXISTS `pertemuan`;
DROP TABLE IF EXISTS `setoran`;
DROP TABLE IF EXISTS `master_surah`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- Pengguna: admin, pengajar, siswa (murid)
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('admin','pengajar','siswa') DEFAULT 'siswa',
  `pembimbing_id` int(11) DEFAULT NULL,
  `target_mingguan` int(11) NOT NULL DEFAULT 0,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `pembimbing_id` (`pembimbing_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`pembimbing_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Pertemuan / sesi belajar yang dibuat guru
--   mode 'guru'    : guru yang menandai absen semua murid (tanpa timer)
--   mode 'mandiri' : guru membuka absen, murid absen sendiri sebelum timer (buka_sampai) habis;
--                    yang tidak absen otomatis Alpa saat timer habis (final = 1)
CREATE TABLE `pertemuan` (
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
CREATE TABLE `absensi` (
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
CREATE TABLE `hafalan_manual` (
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
CREATE TABLE `lencana_murid` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `siswa_id` int(11) NOT NULL,
  `kode` varchar(30) NOT NULL,
  `diraih_pada` date NOT NULL,
  `dilihat` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_lencana` (`siswa_id`,`kode`),
  CONSTRAINT `lm_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Daftar 114 surah
CREATE TABLE `master_surah` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_surah` varchar(50) NOT NULL,
  `jumlah_ayat` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Setoran hafalan
CREATE TABLE `setoran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `siswa_id` int(11) NOT NULL,
  `pengajar_id` int(11) DEFAULT NULL,
  `surah_id` int(11) NOT NULL,
  `ayat_mulai` int(11) NOT NULL,
  `ayat_selesai` int(11) NOT NULL,
  `jenis` enum('ziyadah','murajaah','tahsin') NOT NULL DEFAULT 'ziyadah',
  `tanggal_setor` date DEFAULT curdate(),
  `status` enum('pending','valid','ulang','alpa') NOT NULL DEFAULT 'pending',
  `nilai_kelancaran` tinyint(3) unsigned DEFAULT NULL,
  `nilai_tajwid` tinyint(3) unsigned DEFAULT NULL,
  `catatan_pengajar` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `siswa_id` (`siswa_id`),
  KEY `pengajar_id` (`pengajar_id`),
  KEY `surah_id` (`surah_id`),
  KEY `tanggal_setor` (`tanggal_setor`),
  CONSTRAINT `setoran_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `users` (`id`),
  CONSTRAINT `setoran_ibfk_2` FOREIGN KEY (`pengajar_id`) REFERENCES `users` (`id`),
  CONSTRAINT `setoran_ibfk_3` FOREIGN KEY (`surah_id`) REFERENCES `master_surah` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Isi 114 surah (total 6236 ayat)
INSERT INTO `master_surah` (`id`,`nama_surah`,`jumlah_ayat`) VALUES
(1,'Al-Fatihah',7),
(2,'Al-Baqarah',286),
(3,'Ali ''Imran',200),
(4,'An-Nisa''',176),
(5,'Al-Ma''idah',120),
(6,'Al-An''am',165),
(7,'Al-A''raf',206),
(8,'Al-Anfal',75),
(9,'At-Taubah',129),
(10,'Yunus',109),
(11,'Hud',123),
(12,'Yusuf',111),
(13,'Ar-Ra''d',43),
(14,'Ibrahim',52),
(15,'Al-Hijr',99),
(16,'An-Nahl',128),
(17,'Al-Isra''',111),
(18,'Al-Kahf',110),
(19,'Maryam',98),
(20,'Taha',135),
(21,'Al-Anbiya''',112),
(22,'Al-Hajj',78),
(23,'Al-Mu''minun',118),
(24,'An-Nur',64),
(25,'Al-Furqan',77),
(26,'Asy-Syu''ara''',227),
(27,'An-Naml',93),
(28,'Al-Qasas',88),
(29,'Al-''Ankabut',69),
(30,'Ar-Rum',60),
(31,'Luqman',34),
(32,'As-Sajdah',30),
(33,'Al-Ahzab',73),
(34,'Saba''',54),
(35,'Fatir',45),
(36,'Yasin',83),
(37,'As-Saffat',182),
(38,'Sad',88),
(39,'Az-Zumar',75),
(40,'Gafir',85),
(41,'Fussilat',54),
(42,'Asy-Syura',53),
(43,'Az-Zukhruf',89),
(44,'Ad-Dukhan',59),
(45,'Al-Jasiyah',37),
(46,'Al-Ahqaf',35),
(47,'Muhammad',38),
(48,'Al-Fath',29),
(49,'Al-Hujurat',18),
(50,'Qaf',45),
(51,'Az-Zariyat',60),
(52,'At-Tur',49),
(53,'An-Najm',62),
(54,'Al-Qamar',55),
(55,'Ar-Rahman',78),
(56,'Al-Waqi''ah',96),
(57,'Al-Hadid',29),
(58,'Al-Mujadalah',22),
(59,'Al-Hasyr',24),
(60,'Al-Mumtahanah',13),
(61,'As-Saff',14),
(62,'Al-Jumu''ah',11),
(63,'Al-Munafiqun',11),
(64,'At-Tagabun',18),
(65,'At-Talaq',12),
(66,'At-Tahrim',12),
(67,'Al-Mulk',30),
(68,'Al-Qalam',52),
(69,'Al-Haqqah',52),
(70,'Al-Ma''arij',44),
(71,'Nuh',28),
(72,'Al-Jinn',28),
(73,'Al-Muzzammil',20),
(74,'Al-Muddassir',56),
(75,'Al-Qiyamah',40),
(76,'Al-Insan',31),
(77,'Al-Mursalat',50),
(78,'An-Naba''',40),
(79,'An-Nazi''at',46),
(80,'''Abasa',42),
(81,'At-Takwir',29),
(82,'Al-Infitar',19),
(83,'Al-Mutaffifin',36),
(84,'Al-Insyiqaq',25),
(85,'Al-Buruj',22),
(86,'At-Tariq',17),
(87,'Al-A''la',19),
(88,'Al-Gasyiyah',26),
(89,'Al-Fajr',30),
(90,'Al-Balad',20),
(91,'Asy-Syams',15),
(92,'Al-Lail',21),
(93,'Ad-Duha',11),
(94,'Asy-Syarh',8),
(95,'At-Tin',8),
(96,'Al-''Alaq',19),
(97,'Al-Qadr',5),
(98,'Al-Bayyinah',8),
(99,'Az-Zalzalah',8),
(100,'Al-''Adiyat',11),
(101,'Al-Qari''ah',11),
(102,'At-Takasur',8),
(103,'Al-''Asr',3),
(104,'Al-Humazah',9),
(105,'Al-Fil',5),
(106,'Quraisy',4),
(107,'Al-Ma''un',7),
(108,'Al-Kausar',3),
(109,'Al-Kafirun',6),
(110,'An-Nasr',3),
(111,'Al-Lahab',5),
(112,'Al-Ikhlas',4),
(113,'Al-Falaq',5),
(114,'An-Nas',6);

-- Akun contoh (password sudah di-hash). GANTI passwordnya lewat menu Profil setelah login.
--   admin    / admin123   (Admin)
--   ustadzah / guru123    (Pengajar)
--   suci     / suci123    (Murid, dibimbing ustadzah)
INSERT INTO `users` (`id`,`username`,`password`,`nama_lengkap`,`role`,`pembimbing_id`,`target_mingguan`,`aktif`) VALUES
(1,'admin','$2y$10$z8rRemPlpcJSRfaJyUfthOhCJxEK7wp76BYOQ7u5m7plnqiU17AeW','Administrator','admin',NULL,0,1),
(2,'ustadzah','$2y$10$F7PDRU/zbZ0SPfCw5zl.5ebmw16dfx3oXqtVSho0tDojUsvyeDIlS','Ustadzah Maryam','pengajar',NULL,0,1),
(3,'suci','$2y$10$Wa.T97jbKx6M348l4YKioe3lzL8kRVY.XVJL3xnGBkeciRuugC/LW','Suci Agnia Rahmah','siswa',2,2,1);
