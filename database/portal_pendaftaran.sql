-- =============================================================================
-- Database: portal_pendaftaran
-- Sistem Portal Pendaftaran Berbasis Web (PHP Native + MySQL/MariaDB)
-- Kompatibel dengan MySQL 8.0+ / MariaDB 10.6+ (Laragon & Linux/Azure)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `portal_pendaftaran`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `portal_pendaftaran`;

-- Nonaktifkan foreign key check sementara untuk clean import
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `riwayat_status`;
DROP TABLE IF EXISTS `dokumen`;
DROP TABLE IF EXISTS `orang_tua`;
DROP TABLE IF EXISTS `pendidikan`;
DROP TABLE IF EXISTS `pendaftaran`;
DROP TABLE IF EXISTS `peserta`;
DROP TABLE IF EXISTS `pengumuman`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. Tabel users (Akun Autentikasi Peserta & Admin)
-- -----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_lengkap` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `no_telepon` VARCHAR(30) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('peserta', 'admin') NOT NULL DEFAULT 'peserta',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Tabel peserta (Data Pribadi Calon Peserta)
-- -----------------------------------------------------------------------------
CREATE TABLE `peserta` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `nama_lengkap` VARCHAR(150) NOT NULL,
  `nik` VARCHAR(16) NULL DEFAULT NULL,
  `tempat_lahir` VARCHAR(100) NULL DEFAULT NULL,
  `tanggal_lahir` DATE NULL DEFAULT NULL,
  `jenis_kelamin` ENUM('L', 'P') NULL DEFAULT NULL,
  `alamat` TEXT NULL,
  `no_telepon` VARCHAR(30) NULL DEFAULT NULL,
  `email` VARCHAR(190) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_peserta_user_id` (`user_id`),
  UNIQUE KEY `uq_peserta_nik` (`nik`),
  CONSTRAINT `fk_peserta_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Tabel pendidikan (Data Pendidikan Asal Peserta)
-- -----------------------------------------------------------------------------
CREATE TABLE `pendidikan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `peserta_id` INT UNSIGNED NOT NULL,
  `asal_sekolah` VARCHAR(150) NULL DEFAULT NULL,
  `jurusan` VARCHAR(100) NULL DEFAULT NULL,
  `tahun_lulus` SMALLINT UNSIGNED NULL DEFAULT NULL,
  `nilai_rata_rata` DECIMAL(5,2) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pendidikan_peserta` (`peserta_id`),
  CONSTRAINT `fk_pendidikan_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. Tabel orang_tua (Data Orang Tua / Wali Peserta)
-- -----------------------------------------------------------------------------
CREATE TABLE `orang_tua` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `peserta_id` INT UNSIGNED NOT NULL,
  `nama_ayah` VARCHAR(150) NULL DEFAULT NULL,
  `nama_ibu` VARCHAR(150) NULL DEFAULT NULL,
  `pekerjaan_ortu` VARCHAR(150) NULL DEFAULT NULL,
  `no_telepon_ortu` VARCHAR(30) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orang_tua_peserta` (`peserta_id`),
  CONSTRAINT `fk_orang_tua_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. Tabel dokumen (Metadata Dokumen Persyaratan yang Diunggah)
-- -----------------------------------------------------------------------------
CREATE TABLE `dokumen` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `peserta_id` INT UNSIGNED NOT NULL,
  `jenis_dokumen` ENUM('foto', 'kartu_identitas', 'ijazah', 'pendukung') NOT NULL,
  `nama_file_asli` VARCHAR(255) NOT NULL,
  `nama_file_simpan` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `ukuran_file` INT UNSIGNED NOT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dokumen_peserta_jenis` (`peserta_id`, `jenis_dokumen`),
  UNIQUE KEY `uq_dokumen_nama_simpan` (`nama_file_simpan`),
  CONSTRAINT `fk_dokumen_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. Tabel pendaftaran (Status, Nomor Pendaftaran, dan Catatan Verifikasi)
-- -----------------------------------------------------------------------------
CREATE TABLE `pendaftaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `peserta_id` INT UNSIGNED NOT NULL,
  `nomor_pendaftaran` VARCHAR(30) NOT NULL,
  `periode` VARCHAR(80) NOT NULL DEFAULT 'Gelombang 1 - 2026/2027',
  `status` ENUM('draft', 'menunggu_verifikasi', 'diverifikasi', 'ditolak', 'diterima') NOT NULL DEFAULT 'draft',
  `catatan_admin` TEXT NULL,
  `submitted_at` DATETIME NULL DEFAULT NULL,
  `verified_at` DATETIME NULL DEFAULT NULL,
  `verified_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pendaftaran_peserta` (`peserta_id`),
  UNIQUE KEY `uq_pendaftaran_nomor` (`nomor_pendaftaran`),
  KEY `idx_pendaftaran_status` (`status`),
  KEY `idx_pendaftaran_periode` (`periode`),
  KEY `fk_pendaftaran_verified_by` (`verified_by`),
  CONSTRAINT `fk_pendaftaran_peserta` FOREIGN KEY (`peserta_id`) REFERENCES `peserta` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pendaftaran_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. Tabel pengumuman (Informasi & Pengumuman Seleksi)
-- -----------------------------------------------------------------------------
CREATE TABLE `pengumuman` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `judul` VARCHAR(200) NOT NULL,
  `ringkasan` VARCHAR(300) NULL DEFAULT NULL,
  `isi` TEXT NOT NULL,
  `kategori` ENUM('umum', 'jadwal', 'seleksi', 'penting') NOT NULL DEFAULT 'umum',
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `published_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pengumuman_published` (`is_published`, `published_at`),
  KEY `fk_pengumuman_created_by` (`created_by`),
  CONSTRAINT `fk_pengumuman_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. Tabel riwayat_status (Audit Trail Perubahan Status Pendaftaran)
-- -----------------------------------------------------------------------------
CREATE TABLE `riwayat_status` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pendaftaran_id` INT UNSIGNED NOT NULL,
  `status_lama` ENUM('draft', 'menunggu_verifikasi', 'diverifikasi', 'ditolak', 'diterima') NULL DEFAULT NULL,
  `status_baru` ENUM('draft', 'menunggu_verifikasi', 'diverifikasi', 'ditolak', 'diterima') NOT NULL,
  `catatan` TEXT NULL,
  `diubah_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_riwayat_pendaftaran` (`pendaftaran_id`, `created_at`),
  KEY `fk_riwayat_diubah_oleh` (`diubah_oleh`),
  CONSTRAINT `fk_riwayat_pendaftaran` FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_riwayat_diubah_oleh` FOREIGN KEY (`diubah_oleh`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Data Awal Non-Sensitif: Pengumuman Publik
-- Catatan Keamanan: Akun Admin TIDAK dimasukkan dengan password hardcode di SQL.
-- Gunakan skrip CLI: php scripts/create_admin.php untuk membuat akun admin awal.
-- -----------------------------------------------------------------------------
INSERT INTO `pengumuman` (`judul`, `ringkasan`, `isi`, `kategori`, `is_published`, `published_at`) VALUES
(
  'Pembukaan Pendaftaran Peserta Baru Gelombang 1 Tahun 2026/2027',
  'Portal pendaftaran online resmi dibuka. Calon peserta dapat membuat akun dan melengkapi berkas sebelum batas akhir.',
  'Pendaftaran peserta baru Gelombang 1 Tahun Akademik 2026/2027 resmi dibuka secara online melalui Portal Pendaftaran.\n\nPastikan seluruh data pribadi, data pendidikan, data orang tua, serta dokumen persyaratan (Pas Foto, Kartu Identitas, dan Ijazah/SKL) telah diunggah dengan jelas sebelum melakukan pengiriman formulir final.\n\nStatus pendaftaran dapat dipantau secara berkala melalui Dashboard Peserta.',
  'jadwal',
  1,
  NOW()
),
(
  'Ketentuan Format dan Ukuran Dokumen Persyaratan',
  'Pastikan dokumen yang diunggah berformat JPG, PNG, atau PDF dengan ukuran maksimal 2 MB per berkas.',
  'Untuk kelancaran proses verifikasi berkas oleh panitia seleksi, perhatikan ketentuan dokumen berikut:\n1. Pas Foto resmi terbaru berformat JPG atau PNG.\n2. Kartu Identitas (KTP/Kartu Pelajar/KK) terlihat jelas dan tidak terpotong.\n3. Ijazah atau Surat Keterangan Lulus (SKL) berformat PDF, JPG, atau PNG.\n4. Ukuran maksimal setiap file adalah 2 MB.\n\nData yang sudah dikirim ke panitia akan terkunci untuk menjaga integritas proses verifikasi.',
  'penting',
  1,
  DATE_SUB(NOW(), INTERVAL 1 DAY)
),
(
  'Alur Verifikasi dan Pengumuman Hasil Seleksi',
  'Panitia akan melakukan verifikasi berkas dalam 1-3 hari kerja setelah formulir dikirimkan oleh peserta.',
  'Setelah peserta menekan tombol Kirim Pendaftaran Final, status akan berubah menjadi Menunggu Verifikasi.\n\nTim admin akan memeriksa kelengkapan biodata serta keabsahan dokumen yang diunggah. Catatan hasil pemeriksaan maupun pengumuman kelulusan seleksi dapat langsung dilihat pada halaman Status Pendaftaran masing-masing peserta.',
  'seleksi',
  1,
  DATE_SUB(NOW(), INTERVAL 2 DAY)
);
