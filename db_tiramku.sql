-- ============================================================================
-- DATABASE: db_tiramku (v3.1 — Multi-Tenant SaaS Final, 13 Entitas 3NF)
-- Sistem Monitoring & Otomasi Budidaya Jamur Tiram Berbasis IoT
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

CREATE DATABASE IF NOT EXISTS `db_tiramku` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_tiramku`;

-- Hapus tabel jika sudah ada (urutan memperhatikan Foreign Key)
DROP TABLE IF EXISTS `notifikasi_peringatan`;
DROP TABLE IF EXISTS `log_aktivitas_aktuator`;
DROP TABLE IF EXISTS `aktuator`;
DROP TABLE IF EXISTS `log_sensor`;
DROP TABLE IF EXISTS `perangkat_iot`;
DROP TABLE IF EXISTS `riwayat_panen`;
DROP TABLE IF EXISTS `batch_baglog`;
DROP TABLE IF EXISTS `konfigurasi_iklim`;
DROP TABLE IF EXISTS `ruang_budidaya`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `langganan_tenant`;
DROP TABLE IF EXISTS `tenants`;
DROP TABLE IF EXISTS `paket_langganan`;

-- ============================================================================
-- 1. TABEL MASTER: paket_langganan
-- ============================================================================
CREATE TABLE `paket_langganan` (
  `id_paket` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_paket` VARCHAR(50) NOT NULL,
  `harga_bulanan` INT NOT NULL,
  `maks_ruang` INT NOT NULL,
  `maks_perangkat` INT NOT NULL
) ENGINE=InnoDB;

-- ============================================================================
-- 2. TABEL MASTER: tenants (Identitas Mitra Kebun)
-- ============================================================================
CREATE TABLE `tenants` (
  `id_tenant` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_usaha` VARCHAR(100) NOT NULL,
  `alamat_kebun` TEXT NOT NULL,
  `status_akun` ENUM('pending', 'aktif', 'nonaktif') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================================
-- 3. TABEL TRANSAKSI: langganan_tenant (Billing & Bukti Transfer)
-- ============================================================================
CREATE TABLE `langganan_tenant` (
  `id_langganan` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tenant` INT NOT NULL,
  `id_paket` INT NOT NULL,
  `kode_invoice` VARCHAR(30) NOT NULL UNIQUE,
  `tgl_mulai` DATE NOT NULL,
  `tgl_berakhir` DATE NOT NULL,
  `total_bayar` INT NOT NULL,
  `bukti_transfer` VARCHAR(255) NOT NULL DEFAULT '-',
  `status_bayar` ENUM('menunggu', 'lunas', 'expired') NOT NULL DEFAULT 'menunggu',
  CONSTRAINT `fk_langganan_tenant` FOREIGN KEY (`id_tenant`) REFERENCES `tenants`(`id_tenant`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_langganan_paket` FOREIGN KEY (`id_paket`) REFERENCES `paket_langganan`(`id_paket`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 4. TABEL PENGGUNA: users
-- ============================================================================
CREATE TABLE `users` (
  `id_user` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tenant` INT NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `role` ENUM('admin', 'petani') NOT NULL,
  CONSTRAINT `fk_users_tenant` FOREIGN KEY (`id_tenant`) REFERENCES `tenants`(`id_tenant`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 5. TABEL LOKASI: ruang_budidaya
-- ============================================================================
CREATE TABLE `ruang_budidaya` (
  `id_ruang` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tenant` INT NOT NULL,
  `nama_ruang` VARCHAR(100) NOT NULL,
  `kapasitas_baglog` INT NOT NULL,
  `luas_m2` DECIMAL(5,2) NOT NULL,
  `keterangan` TEXT NOT NULL,
  CONSTRAINT `fk_ruang_tenant` FOREIGN KEY (`id_tenant`) REFERENCES `tenants`(`id_tenant`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 6. TABEL PARAMETER OTOMASI: konfigurasi_iklim (Relasi 1:1 dengan Ruang)
-- ============================================================================
CREATE TABLE `konfigurasi_iklim` (
  `id_konfigurasi` INT AUTO_INCREMENT PRIMARY KEY,
  `id_ruang` INT NOT NULL UNIQUE,
  `mode_sistem` ENUM('otomatis', 'manual') NOT NULL DEFAULT 'otomatis',
  `suhu_min` DECIMAL(4,1) NOT NULL DEFAULT 24.0,
  `suhu_max` DECIMAL(4,1) NOT NULL DEFAULT 28.0,
  `lembab_min` DECIMAL(4,1) NOT NULL DEFAULT 80.0,
  `lembab_max` DECIMAL(4,1) NOT NULL DEFAULT 90.0,
  CONSTRAINT `fk_konfigurasi_ruang` FOREIGN KEY (`id_ruang`) REFERENCES `ruang_budidaya`(`id_ruang`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 7. TABEL BUDIDAYA: batch_baglog
-- ============================================================================
CREATE TABLE `batch_baglog` (
  `id_batch` INT AUTO_INCREMENT PRIMARY KEY,
  `id_ruang` INT NOT NULL,
  `kode_batch` VARCHAR(30) NOT NULL UNIQUE,
  `jumlah_baglog` INT NOT NULL,
  `tanggal_masuk` DATE NOT NULL,
  `estimasi_akhir` DATE NOT NULL,
  `status_batch` ENUM('inkubasi', 'produktif', 'afkir') NOT NULL DEFAULT 'inkubasi',
  CONSTRAINT `fk_batch_ruang` FOREIGN KEY (`id_ruang`) REFERENCES `ruang_budidaya`(`id_ruang`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 8. TABEL PRODUKSI: riwayat_panen
-- ============================================================================
CREATE TABLE `riwayat_panen` (
  `id_panen` INT AUTO_INCREMENT PRIMARY KEY,
  `id_batch` INT NOT NULL,
  `id_user` INT NOT NULL,
  `tanggal_panen` DATE NOT NULL,
  `berat_bersih_kg` DECIMAL(6,2) NOT NULL,
  `grade_kualitas` ENUM('A', 'B', 'C') NOT NULL,
  `catatan` TEXT NOT NULL,
  CONSTRAINT `fk_panen_batch` FOREIGN KEY (`id_batch`) REFERENCES `batch_baglog`(`id_batch`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_panen_user` FOREIGN KEY (`id_user`) REFERENCES `users`(`id_user`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 9. TABEL HARDWARE IOT: perangkat_iot
-- ============================================================================
CREATE TABLE `perangkat_iot` (
  `id_perangkat` INT AUTO_INCREMENT PRIMARY KEY,
  `id_ruang` INT NOT NULL,
  `serial_number` VARCHAR(50) NOT NULL UNIQUE,
  `api_key` VARCHAR(100) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL DEFAULT '0.0.0.0',
  `status_koneksi` ENUM('online', 'offline') NOT NULL DEFAULT 'offline',
  `ping_terakhir` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_perangkat_ruang` FOREIGN KEY (`id_ruang`) REFERENCES `ruang_budidaya`(`id_ruang`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 10. TABEL TELEMETRI: log_sensor
-- ============================================================================
CREATE TABLE `log_sensor` (
  `id_log` INT AUTO_INCREMENT PRIMARY KEY,
  `id_perangkat` INT NOT NULL,
  `suhu` DECIMAL(4,1) NOT NULL,
  `kelembapan` DECIMAL(4,1) NOT NULL,
  `waktu_catat` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_sensor_perangkat_waktu` (`id_perangkat`, `waktu_catat`),
  CONSTRAINT `fk_sensor_perangkat` FOREIGN KEY (`id_perangkat`) REFERENCES `perangkat_iot`(`id_perangkat`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 11. TABEL OUTPUT IOT: aktuator
-- ============================================================================
CREATE TABLE `aktuator` (
  `id_aktuator` INT AUTO_INCREMENT PRIMARY KEY,
  `id_perangkat` INT NOT NULL,
  `nama_aktuator` VARCHAR(50) NOT NULL,
  `jenis` ENUM('mist', 'kipas', 'lampu') NOT NULL,
  `status` ENUM('ON', 'OFF') NOT NULL DEFAULT 'OFF',
  CONSTRAINT `fk_aktuator_perangkat` FOREIGN KEY (`id_perangkat`) REFERENCES `perangkat_iot`(`id_perangkat`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 12. TABEL AUDIT KONTROL: log_aktivitas_aktuator
-- ============================================================================
CREATE TABLE `log_aktivitas_aktuator` (
  `id_aktivitas` INT AUTO_INCREMENT PRIMARY KEY,
  `id_aktuator` INT NOT NULL,
  `id_user` INT NULL,
  `aksi` ENUM('ON', 'OFF') NOT NULL,
  `pemicu` ENUM('otomatis', 'manual') NOT NULL,
  `waktu_aksi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_log_aktuator` FOREIGN KEY (`id_aktuator`) REFERENCES `aktuator`(`id_aktuator`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users`(`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- 13. TABEL PERINGATAN DINI: notifikasi_peringatan
-- ============================================================================
CREATE TABLE `notifikasi_peringatan` (
  `id_notifikasi` INT AUTO_INCREMENT PRIMARY KEY,
  `id_perangkat` INT NOT NULL,
  `jenis_peringatan` ENUM('suhu_tinggi', 'suhu_rendah', 'lembab_rendah', 'lembab_tinggi') NOT NULL,
  `pesan` TEXT NOT NULL,
  `status_baca` ENUM('belum', 'sudah') NOT NULL DEFAULT 'belum',
  `waktu_notif` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_notif_perangkat` FOREIGN KEY (`id_perangkat`) REFERENCES `perangkat_iot`(`id_perangkat`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- DATA AWAL (SEEDER UNTUK TESTING & DEMO)
-- Password default untuk semua akun dummy di bawah adalah: password123
-- ============================================================================

INSERT INTO `paket_langganan` (`id_paket`, `nama_paket`, `harga_bulanan`, `maks_ruang`, `maks_perangkat`) VALUES
(1, 'Starter Kebun', 150000, 1, 1),
(2, 'Pro Agritech', 350000, 5, 5),
(3, 'Enterprise Kumbung', 750000, 15, 15);

INSERT INTO `tenants` (`id_tenant`, `nama_usaha`, `alamat_kebun`, `status_akun`, `created_at`) VALUES
(1, 'TiramKu Pusat (System Admin)', 'Jl. Telekomunikasi No. 1, Bandung', 'aktif', NOW()),
(2, 'Kebun Tiram Lembang Jaya', 'Jl. Maribaya No. 45, Lembang, Kab. Bandung Barat', 'aktif', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(3, 'Jamur Sejahtera Ciwidey', 'Jl. Raya Ciwidey Km. 12, Kab. Bandung', 'pending', NOW());

INSERT INTO `langganan_tenant` (`id_langganan`, `id_tenant`, `id_paket`, `kode_invoice`, `tgl_mulai`, `tgl_berakhir`, `total_bayar`, `bukti_transfer`, `status_bayar`) VALUES
(1, 2, 2, 'INV-20261115-001', DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 350000, 'sample_bukti_lunas.jpg', 'lunas'),
(2, 3, 1, 'INV-20261130-002', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 150000, 'sample_bukti_pending.jpg', 'menunggu');

INSERT INTO `users` (`id_user`, `id_tenant`, `nama_lengkap`, `username`, `password`, `no_hp`, `role`) VALUES
(1, 1, 'Administrator TiramKu', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081200000001', 'admin'),
(2, 2, 'Budi Santoso', 'budi_tiram', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567890', 'petani'),
(3, 3, 'Siti Aminah', 'siti_jamur', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081298765432', 'petani');

INSERT INTO `ruang_budidaya` (`id_ruang`, `id_tenant`, `nama_ruang`, `kapasitas_baglog`, `luas_m2`, `keterangan`) VALUES
(1, 2, 'Kumbung Utama A1', 1000, 48.00, 'Kumbung utama produksi jamur tiram putih dengan rak bambu 5 tingkat'),
(2, 2, 'Kumbung Inkubasi B1', 1500, 60.00, 'Ruang khusus pertumbuhan miselium bibit baru');

INSERT INTO `konfigurasi_iklim` (`id_konfigurasi`, `id_ruang`, `mode_sistem`, `suhu_min`, `suhu_max`, `lembab_min`, `lembab_max`) VALUES
(1, 1, 'otomatis', 24.0, 28.0, 80.0, 90.0),
(2, 2, 'otomatis', 25.0, 29.0, 75.0, 85.0);

INSERT INTO `batch_baglog` (`id_batch`, `id_ruang`, `kode_batch`, `jumlah_baglog`, `tanggal_masuk`, `estimasi_akhir`, `status_batch`) VALUES
(1, 1, 'BCH-2026-01', 500, DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_ADD(CURDATE(), INTERVAL 75 DAY), 'produktif'),
(2, 1, 'BCH-2026-02', 450, DATE_SUB(CURDATE(), INTERVAL 114 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'produktif'),
(3, 2, 'BCH-2026-03', 800, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 110 DAY), 'inkubasi');

INSERT INTO `riwayat_panen` (`id_panen`, `id_batch`, `id_user`, `tanggal_panen`, `berat_bersih_kg`, `grade_kualitas`, `catatan`) VALUES
(1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 18.50, 'A', 'Tudung jamur lebar, putih bersih, panen pagi'),
(2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 16.20, 'A', 'Kualitas super untuk suplai restoran'),
(3, 2, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 9.80, 'B', 'Ukuran sedang, mendekati masa afkir'),
(4, 2, 2, CURDATE(), 4.00, 'C', 'Panen sisa kloter kedua');

INSERT INTO `perangkat_iot` (`id_perangkat`, `id_ruang`, `serial_number`, `api_key`, `ip_address`, `status_koneksi`, `ping_terakhir`) VALUES
(1, 1, 'ESP32-TIRAM-01', 'tk_live_98a7b6c5d4e3f2a10987654321fedcba', '192.168.1.105', 'online', NOW());

INSERT INTO `aktuator` (`id_aktuator`, `id_perangkat`, `nama_aktuator`, `jenis`, `status`) VALUES
(1, 1, 'Pengabut Embun A1', 'mist', 'OFF'),
(2, 1, 'Kipas Sirkulasi A1', 'kipas', 'OFF');

INSERT INTO `log_sensor` (`id_perangkat`, `suhu`, `kelembapan`, `waktu_catat`) VALUES
(1, 26.8, 84.5, DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(1, 27.1, 83.2, DATE_SUB(NOW(), INTERVAL 20 MINUTE)),
(1, 27.6, 81.8, DATE_SUB(NOW(), INTERVAL 10 MINUTE)),
(1, 27.4, 83.0, NOW());

INSERT INTO `log_aktivitas_aktuator` (`id_aktuator`, `id_user`, `aksi`, `pemicu`, `waktu_aksi`) VALUES
(1, NULL, 'ON', 'otomatis', DATE_SUB(NOW(), INTERVAL 25 MINUTE)),
(1, NULL, 'OFF', 'otomatis', DATE_SUB(NOW(), INTERVAL 22 MINUTE)),
(2, 2, 'ON', 'manual', DATE_SUB(NOW(), INTERVAL 15 MINUTE)),
(2, 2, 'OFF', 'manual', DATE_SUB(NOW(), INTERVAL 12 MINUTE));

INSERT INTO `notifikasi_peringatan` (`id_perangkat`, `jenis_peringatan`, `pesan`, `status_baca`, `waktu_notif`) VALUES
(1, 'lembab_rendah', 'Kelembapan Kumbung Utama A1 turun ke 78.5% (di bawah batas 80.0%). Pengabut diaktifkan otomatis.', 'belum', DATE_SUB(NOW(), INTERVAL 25 MINUTE));

COMMIT;