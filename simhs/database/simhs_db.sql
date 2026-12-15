-- ============================================================================
-- SIMHS (Sistem Informasi Manajemen Mahasiswa) - Database MySQL
-- Final Project Pemrograman Web (PHP Native + MySQL + Bootstrap 5)
-- Akun Demo:
--   Admin     : username `admin`       | password `admin123`
--   Mahasiswa : username `5025241001`  | password `mhs123`
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `simhs_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `simhs_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `aktivitas_log`;
DROP TABLE IF EXISTS `notifikasi`;
DROP TABLE IF EXISTS `pengumuman`;
DROP TABLE IF EXISTS `pengajuan_layanan`;
DROP TABLE IF EXISTS `tagihan_ukt`;
DROP TABLE IF EXISTS `nilai`;
DROP TABLE IF EXISTS `krs_detail`;
DROP TABLE IF EXISTS `krs`;
DROP TABLE IF EXISTS `kelas`;
DROP TABLE IF EXISTS `mata_kuliah`;
DROP TABLE IF EXISTS `tahun_akademik`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `mahasiswa`;
DROP TABLE IF EXISTS `program_studi`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Program Studi
CREATE TABLE `program_studi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode` VARCHAR(10) NOT NULL UNIQUE,
  `nama` VARCHAR(120) NOT NULL,
  `jenjang` ENUM('D3','D4','S1','S2','S3') NOT NULL DEFAULT 'S1',
  `fakultas` VARCHAR(100) NOT NULL DEFAULT 'FTEIC',
  `kaprodi` VARCHAR(120) DEFAULT '-',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tahun Akademik
CREATE TABLE `tahun_akademik` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tahun` VARCHAR(20) NOT NULL,
  `semester` ENUM('Ganjil','Genap') NOT NULL,
  `periode_krs` VARCHAR(60) NOT NULL,
  `status` ENUM('Aktif','Selesai') NOT NULL DEFAULT 'Selesai',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Mahasiswa
CREATE TABLE `mahasiswa` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nim` VARCHAR(20) NOT NULL UNIQUE,
  `nisn` VARCHAR(20) DEFAULT NULL,
  `nama` VARCHAR(120) NOT NULL,
  `prodi_id` INT NOT NULL,
  `angkatan` YEAR NOT NULL,
  `status` ENUM('Aktif','Cuti','Lulus','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `tempat_lahir` VARCHAR(80) DEFAULT '-',
  `tanggal_lahir` DATE DEFAULT '2006-01-01',
  `jenis_kelamin` ENUM('Laki-laki','Perempuan') DEFAULT 'Laki-laki',
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `hp` VARCHAR(25) DEFAULT '-',
  `nama_wali` VARCHAR(120) DEFAULT '-',
  `hp_wali` VARCHAR(25) DEFAULT '-',
  `alamat` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_mhs_prodi` FOREIGN KEY (`prodi_id`) REFERENCES `program_studi`(`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 4. Users (Autentikasi + OTP Reset Password)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `nama` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','mahasiswa') NOT NULL DEFAULT 'mahasiswa',
  `status` ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `mahasiswa_id` INT DEFAULT NULL,
  `otp_code` VARCHAR(10) DEFAULT NULL,
  `otp_expires_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_user_mhs` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Mata Kuliah
CREATE TABLE `mata_kuliah` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode` VARCHAR(15) NOT NULL UNIQUE,
  `nama` VARCHAR(120) NOT NULL,
  `sks` TINYINT NOT NULL DEFAULT 3,
  `semester` TINYINT NOT NULL DEFAULT 1,
  `prodi_id` INT NOT NULL,
  `prasyarat` VARCHAR(50) DEFAULT '-',
  CONSTRAINT `fk_mk_prodi` FOREIGN KEY (`prodi_id`) REFERENCES `program_studi`(`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. Kelas & Jadwal
CREATE TABLE `kelas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `mata_kuliah_id` INT NOT NULL,
  `tahun_akademik_id` INT NOT NULL,
  `nama_kelas` VARCHAR(10) NOT NULL DEFAULT 'A',
  `dosen` VARCHAR(120) NOT NULL,
  `hari` ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  `jam` VARCHAR(30) NOT NULL,
  `ruang` VARCHAR(30) NOT NULL,
  `kuota` INT NOT NULL DEFAULT 40,
  `terisi` INT NOT NULL DEFAULT 0,
  CONSTRAINT `fk_kls_mk` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kls_ta` FOREIGN KEY (`tahun_akademik_id`) REFERENCES `tahun_akademik`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. KRS Header & Detail
CREATE TABLE `krs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `mahasiswa_id` INT NOT NULL,
  `tahun_akademik_id` INT NOT NULL,
  `status` ENUM('Draft','Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Draft',
  `catatan` TEXT,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_krs_mhs_ta` (`mahasiswa_id`, `tahun_akademik_id`),
  CONSTRAINT `fk_krs_mhs` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_krs_ta` FOREIGN KEY (`tahun_akademik_id`) REFERENCES `tahun_akademik`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `krs_detail` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `krs_id` INT NOT NULL,
  `kelas_id` INT NOT NULL,
  UNIQUE KEY `uq_krs_kelas` (`krs_id`, `kelas_id`),
  CONSTRAINT `fk_krsd_krs` FOREIGN KEY (`krs_id`) REFERENCES `krs`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_krsd_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Nilai (KHS & Transkrip)
CREATE TABLE `nilai` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `mahasiswa_id` INT NOT NULL,
  `mata_kuliah_id` INT NOT NULL,
  `tahun_akademik_id` INT NOT NULL,
  `angka` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `huruf` VARCHAR(3) NOT NULL DEFAULT 'E',
  `bobot` DECIMAL(3,1) NOT NULL DEFAULT 0.0,
  UNIQUE KEY `uq_nilai` (`mahasiswa_id`, `mata_kuliah_id`, `tahun_akademik_id`),
  CONSTRAINT `fk_nilai_mhs` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nilai_mk` FOREIGN KEY (`mata_kuliah_id`) REFERENCES `mata_kuliah`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nilai_ta` FOREIGN KEY (`tahun_akademik_id`) REFERENCES `tahun_akademik`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Tagihan UKT
CREATE TABLE `tagihan_ukt` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `mahasiswa_id` INT NOT NULL,
  `tahun_akademik_id` INT NOT NULL,
  `deskripsi` VARCHAR(160) NOT NULL,
  `nominal` BIGINT NOT NULL,
  `jatuh_tempo` DATE NOT NULL,
  `status` ENUM('Belum Lunas','Lunas') NOT NULL DEFAULT 'Belum Lunas',
  `virtual_account` VARCHAR(30) NOT NULL,
  `tanggal_bayar` DATE DEFAULT NULL,
  CONSTRAINT `fk_ukt_mhs` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ukt_ta` FOREIGN KEY (`tahun_akademik_id`) REFERENCES `tahun_akademik`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Pengajuan Layanan
CREATE TABLE `pengajuan_layanan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `mahasiswa_id` INT NOT NULL,
  `jenis` VARCHAR(120) NOT NULL,
  `keterangan` TEXT NOT NULL,
  `tanggal` DATE NOT NULL,
  `status` ENUM('Menunggu','Diproses','Selesai','Ditolak') NOT NULL DEFAULT 'Menunggu',
  `catatan_admin` TEXT,
  CONSTRAINT `fk_lyn_mhs` FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. Pengumuman, Notifikasi & Aktivitas Log
CREATE TABLE `pengumuman` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(200) NOT NULL,
  `kategori` ENUM('Akademik','Keuangan','Kegiatan','Umum') NOT NULL DEFAULT 'Akademik',
  `target` ENUM('Semua','Mahasiswa','Admin') NOT NULL DEFAULT 'Semua',
  `tanggal` DATE NOT NULL,
  `isi` TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE `notifikasi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `judul` VARCHAR(160) NOT NULL,
  `pesan` TEXT NOT NULL,
  `dibaca` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `aktivitas_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `teks` VARCHAR(255) NOT NULL,
  `tipe` VARCHAR(30) DEFAULT 'info',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================================
-- SEED DATA
-- ============================================================================
INSERT INTO `program_studi` (`id`,`kode`,`nama`,`jenjang`,`fakultas`,`kaprodi`) VALUES
(1,'IF','Teknik Informatika','S1','FTEIC','Dr. Eng. Darlis Herumurti, S.Kom., M.Kom.'),
(2,'SI','Sistem Informasi','S1','FTEIC','Dr. Edwin Riksakomara, S.Kom., M.T.'),
(3,'TI','Teknologi Informasi','S1','FTEIC','Dr. Henning Titi Ciptaningtyas, S.Kom., M.Kom.'),
(4,'RKA','Rekayasa Kecerdasan Artifisial','S1','FTEIC','Prof. Dr. Chastine Fatichah, S.Kom., M.Kom.'),
(5,'RPL','Rekayasa Perangkat Lunak','S1','FTEIC','Dr. Daniel Oranova Siahaan, S.Kom., M.Sc.');

INSERT INTO `tahun_akademik` (`id`,`tahun`,`semester`,`periode_krs`,`status`) VALUES
(1,'2024/2025','Ganjil','5–18 Agu 2024','Selesai'),
(2,'2024/2025','Genap','20 Jan–2 Feb 2025','Selesai'),
(3,'2025/2026','Ganjil','1–14 Agu 2025','Aktif');

INSERT INTO `mahasiswa` (`id`,`nim`,`nisn`,`nama`,`prodi_id`,`angkatan`,`status`,`tempat_lahir`,`tanggal_lahir`,`jenis_kelamin`,`email`,`hp`,`nama_wali`,`hp_wali`,`alamat`) VALUES
(1,'5025241001','0061234501','Bayu Setyo Nugroho',1,2024,'Aktif','Surabaya','2006-04-12','Laki-laki','bayu.nugroho@student.its.ac.id','081234567890','Setyo Wibowo','081298765432','Jl. Teknik Kimia No. 14, Sukolilo, Surabaya'),
(2,'5025241002','0061234502','Nadia Putri Rahmawati',1,2024,'Aktif','Malang','2006-08-21','Perempuan','nadia.putri@student.its.ac.id','081345678901','Rahmat Hidayat','081398761234','Jl. Keputih Tegal Timur No. 8, Surabaya'),
(3,'5026231015','0059876543','Raka Pratama Wijaya',2,2023,'Aktif','Sidoarjo','2005-01-19','Laki-laki','raka.wijaya@student.its.ac.id','082145678912','Hendra Wijaya','082199887766','Perum Pondok Tjandra Indah, Sidoarjo'),
(4,'5027231008','0058765432','Aulia Azzahra',3,2023,'Cuti','Gresik','2005-11-03','Perempuan','aulia.azzahra@student.its.ac.id','085612349876','Bambang Sutrisno','085678901234','Jl. Dr. Wahidin Sudirohusodo No. 22, Gresik'),
(5,'5054241012','0062345678','Dimas Arya Saputra',4,2024,'Aktif','Kediri','2006-02-28','Laki-laki','dimas.arya@student.its.ac.id','081933445566','Agus Saputra','081922334455','Jl. Mulyosari Utara No. 5, Surabaya'),
(6,'5053241009','0063456789','Salsabila Maharani',5,2024,'Aktif','Jember','2006-06-15','Perempuan','salsabila.m@student.its.ac.id','085233441122','Hadi Santoso','085211223344','Jl. Arief Rahman Hakim No. 41, Surabaya');

INSERT INTO `users` (`id`,`username`,`nama`,`email`,`password_hash`,`role`,`status`,`mahasiswa_id`) VALUES
(1,'admin','Admin Akademik SIMHS','admin@simhs.ac.id','$2y$10$zsFFVyNJJqPjLNdB4o0Q.eY0Fi.p7.jNt9dSMP2x90Tx4UaF/r94m','admin','Aktif',NULL),
(2,'5025241001','Bayu Setyo Nugroho','bayu.nugroho@student.its.ac.id','$2y$10$I5U89nZIMjHGmPzGZQOD7uXWTMDhccG.Xbas.0Oi3oVnyZyFJ92V.','mahasiswa','Aktif',1),
(3,'5025241002','Nadia Putri Rahmawati','nadia.putri@student.its.ac.id','$2y$10$I5U89nZIMjHGmPzGZQOD7uXWTMDhccG.Xbas.0Oi3oVnyZyFJ92V.','mahasiswa','Aktif',2),
(4,'5026231015','Raka Pratama Wijaya','raka.wijaya@student.its.ac.id','$2y$10$I5U89nZIMjHGmPzGZQOD7uXWTMDhccG.Xbas.0Oi3oVnyZyFJ92V.','mahasiswa','Aktif',3);

INSERT INTO `mata_kuliah` (`id`,`kode`,`nama`,`sks`,`semester`,`prodi_id`,`prasyarat`) VALUES
(1,'IF101','Algoritma & Pemrograman',3,1,1,'-'),
(2,'IF201','Struktur Data',3,3,1,'IF101'),
(3,'IF204','Basis Data',4,3,1,'-'),
(4,'IF302','Pemrograman Web',3,5,1,'IF204'),
(5,'IF305','Rekayasa Perangkat Lunak',3,5,1,'IF201'),
(6,'IF308','Jaringan Komputer',3,5,1,'-'),
(7,'SI201','Analisis Proses Bisnis',3,3,2,'-'),
(8,'TI203','Keamanan Siber Dasar',3,4,3,'-');

INSERT INTO `kelas` (`id`,`mata_kuliah_id`,`tahun_akademik_id`,`nama_kelas`,`dosen`,`hari`,`jam`,`ruang`,`kuota`,`terisi`) VALUES
(1,4,3,'A','Fajar Baskoro, S.Kom., M.T.','Senin','07.30 - 10.00','IF-105',40,34),
(2,5,3,'A','Dr. Siti Rochimah, M.T.','Selasa','10.00 - 12.30','IF-108',40,31),
(3,6,3,'B','Royyana Muslim Ijtihadie, Ph.D.','Rabu','13.30 - 16.00','Lab NCC',35,28),
(4,3,3,'A','Dr. Adhatus Solichah A., S.Kom., M.Sc.','Kamis','07.30 - 10.50','Lab MIS',40,38),
(5,2,3,'B','Rizky Januar Akbar, S.Kom., M.Eng.','Jumat','08.00 - 10.30','IF-102',30,30),
(6,7,3,'A','Febriliyan Samopa, S.Kom., M.Kom.','Selasa','07.30 - 10.00','SI-201',40,25),
(7,8,3,'A','Dr. Baskoro Adi Pratomo, S.Kom., M.Kom.','Kamis','13.30 - 16.00','TI-302',35,20);

INSERT INTO `krs` (`id`,`mahasiswa_id`,`tahun_akademik_id`,`status`,`catatan`) VALUES
(1,1,3,'Disetujui','KRS disetujui oleh Dosen Wali. Selamat menempuh semester baru.'),
(2,2,3,'Menunggu',''),
(3,3,3,'Menunggu','');

INSERT INTO `krs_detail` (`krs_id`,`kelas_id`) VALUES
(1,1),(1,2),(1,3),(1,4),
(2,1),(2,2),(2,4),
(3,6),(3,3);

INSERT INTO `nilai` (`mahasiswa_id`,`mata_kuliah_id`,`tahun_akademik_id`,`angka`,`huruf`,`bobot`) VALUES
(1,1,1,90,'A',4.0),(1,3,1,84,'AB',3.5),
(1,2,2,88,'A',4.0),(1,6,2,78,'B',3.0),
(1,4,3,92,'A',4.0),(1,5,3,85,'AB',3.5),
(2,1,1,86,'A',4.0),(2,4,3,81,'AB',3.5);

INSERT INTO `tagihan_ukt` (`mahasiswa_id`,`tahun_akademik_id`,`deskripsi`,`nominal`,`jatuh_tempo`,`status`,`virtual_account`,`tanggal_bayar`) VALUES
(1,2,'UKT Semester Genap 2024/2025',7500000,'2025-01-25','Lunas','880105025241001','2025-01-18'),
(1,3,'UKT Semester Ganjil 2025/2026',7500000,'2025-08-20','Belum Lunas','880105025241001',NULL),
(2,3,'UKT Semester Ganjil 2025/2026',5000000,'2025-08-20','Lunas','880105025241002','2025-08-04'),
(3,3,'UKT Semester Ganjil 2025/2026',6000000,'2025-08-20','Belum Lunas','880105026231015',NULL);

INSERT INTO `pengajuan_layanan` (`mahasiswa_id`,`jenis`,`keterangan`,`tanggal`,`status`,`catatan_admin`) VALUES
(1,'Surat Keterangan Aktif Kuliah','Keperluan pengajuan beasiswa unggulan Kemendikbud.','2025-08-05','Selesai','Surat digital sudah tersedia di loket akademik.'),
(2,'Surat Pengantar Magang','Magang kerja praktik di PT Telkom Indonesia Surabaya.','2025-08-08','Menunggu',''),
(4,'Pengajuan Cuti Akademik','Cuti 1 semester karena alasan kesehatan.','2025-08-02','Diproses','Menunggu tanda tangan Wakil Dekan.');

INSERT INTO `pengumuman` (`judul`,`kategori`,`target`,`tanggal`,`isi`) VALUES
('Batas Akhir Pengisian & Persetujuan KRS Ganjil 2025/2026','Akademik','Semua','2025-08-01','Seluruh mahasiswa wajib menyelesaikan pengisian KRS paling lambat 14 Agustus 2025 pukul 23.59 WIB melalui portal SIMHS.'),
('Jadwal Pembayaran UKT & Pengajuan Keringanan Semester Ganjil','Keuangan','Mahasiswa','2025-08-03','Pembayaran UKT dapat dilakukan melalui Virtual Account Bank Mandiri, BNI, atau BRI sebelum tanggal 20 Agustus 2025.'),
('Sosialisasi Ujian Praktik & Demo Final Project Pemrograman Web','Kegiatan','Semua','2025-08-07','Pelaksanaan demo aplikasi berlangsung 20 menit per kelompok meliputi presentasi, demo CRUD, dan tanya jawab.');

INSERT INTO `notifikasi` (`user_id`,`judul`,`pesan`,`dibaca`) VALUES
(2,'KRS Semester Ganjil 2025/2026 Disetujui','Pengajuan KRS Anda (13 SKS) telah disetujui oleh Admin/Dosen Wali.',0),
(2,'Pengajuan Surat Aktif Selesai','Surat Keterangan Aktif Kuliah Anda telah selesai diproses.',1),
(2,'Pengingat Tagihan UKT','Tagihan UKT Semester Ganjil 2025/2026 jatuh tempo 20 Agustus 2025.',0);

INSERT INTO `aktivitas_log` (`teks`,`tipe`) VALUES
('Nadia Putri Rahmawati mengajukan KRS (10 SKS)','krs'),
('Raka Pratama Wijaya mengajukan KRS (6 SKS)','krs'),
('Nadia Putri Rahmawati melunasi Tagihan UKT Ganjil','ukt'),
('Nadia Putri Rahmawati mengajukan Surat Pengantar Magang','layanan');
