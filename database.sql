-- =====================================================================
-- Database: db_label_barang
-- Aplikasi Label Barang / Inventaris BMD
-- Import lewat phpMyAdmin, atau otomatis lewat halaman install.php
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `db_label_barang`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `db_label_barang`;

-- ---------------------------------------------------------------------
-- Tabel user (login admin)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `username`   VARCHAR(50)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `nama`       VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel pengaturan (kop instansi, logo, ukuran label, base URL QR)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pengaturan` (
  `nama_key` VARCHAR(50) NOT NULL PRIMARY KEY,
  `nilai`    TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel barang
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `barang` (
  `id`              INT AUTO_INCREMENT PRIMARY KEY,
  `kode_barang`     VARCHAR(120) NOT NULL,
  `nama_barang`     VARCHAR(150) NOT NULL,
  `merek`           VARCHAR(150) NULL,
  `tahun_pembelian` SMALLINT     NULL,
  `asal_usul`       ENUM('Belanja Modal','Hibah','Pembelian') NOT NULL DEFAULT 'Belanja Modal',
  `kondisi`         ENUM('Baik','Rusak Ringan','Rusak Berat') NOT NULL DEFAULT 'Baik',
  `harga`           DECIMAL(15,2) NOT NULL DEFAULT 0,
  `tempat`          VARCHAR(150) NULL,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_kode_barang` (`kode_barang`),
  KEY `idx_nama`   (`nama_barang`),
  KEY `idx_tempat` (`tempat`),
  KEY `idx_tahun`  (`tahun_pembelian`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Data awal
-- ---------------------------------------------------------------------

-- Login default -> username: admin | password: admin123
INSERT INTO `users` (`username`, `password`, `nama`) VALUES
('admin', '$2y$10$r55WxBoHpPk9p1zDiDqJpeGZvjERiTm9HsXrF/M6q9i0jRKRBUlGi', 'Administrator')
ON DUPLICATE KEY UPDATE `username` = `username`;

INSERT INTO `pengaturan` (`nama_key`, `nilai`) VALUES
('nama_instansi',   'DINAS PERPUSTAKAAN DAN KEARSIPAN'),
('nama_pemda',      'PEMERINTAH KOTA MAGELANG'),
('logo',            'logo.png'),
('base_url',        ''),
('prefix_kode',     '12.01.33.71.050301.00000.00000.{TAHUN} - 1.3.2.05.01.05.'),
('digit_urut',      '3'),
('label_lebar',     '90'),
('label_tinggi',    '35'),
('label_margin_x',  '10'),
('label_margin_y',  '10'),
('label_jarak_x',   '4'),
('label_jarak_y',   '4')
ON DUPLICATE KEY UPDATE `nama_key` = `nama_key`;

-- Contoh data (boleh dihapus)
INSERT INTO `barang`
  (`kode_barang`, `nama_barang`, `merek`, `tahun_pembelian`, `asal_usul`, `kondisi`, `harga`, `tempat`)
VALUES
  ('12.01.33.71.050301.00000.00000.2025 - 1.3.2.05.01.05.001', 'Hikvision 2MP PoE', 'CCTV / Kamera Pengawas', 2025, 'Belanja Modal', 'Baik', 2750000.00, 'Ruang Server'),
  ('12.01.33.71.050301.00000.00000.2025 - 1.3.2.05.01.05.002', 'Laptop ThinkPad E14', 'Lenovo / Laptop',        2025, 'Belanja Modal', 'Baik', 12500000.00, 'Ruang Kepala Dinas'),
  ('12.01.33.71.050301.00000.00000.2024 - 1.3.2.05.01.05.001', 'Rak Arsip Besi 4 Susun', 'Brother / Rak Arsip', 2024, 'Hibah', 'Rusak Ringan', 1850000.00, 'Ruang Arsip')
ON DUPLICATE KEY UPDATE `kode_barang` = `kode_barang`;
