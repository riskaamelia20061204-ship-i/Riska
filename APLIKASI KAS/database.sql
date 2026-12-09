-- ==========================================================
-- KasKita - Aplikasi Penerimaan Kas dan Pengeluaran Kas Kecil
-- Database Schema & Initial Data
-- ==========================================================

-- Buat database jika belum ada
CREATE DATABASE IF NOT EXISTS `kaskita_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `kaskita_db`;

-- ----------------------------------------------------------
-- 1. Tabel Users
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NULL,
    `foto_profil` VARCHAR(255) NULL DEFAULT NULL,
    `role` ENUM('admin', 'user') DEFAULT 'user',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 2. Tabel Transactions
-- ----------------------------------------------------------
CREATE TABLE `transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `tanggal` DATE NOT NULL,
    `no_bukti` VARCHAR(50) NOT NULL,
    `jenis` ENUM('masuk', 'keluar') NOT NULL,
    `kategori` VARCHAR(100) NOT NULL,
    `keterangan` TEXT NOT NULL,
    `nominal` BIGINT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_transactions_user` 
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_user_tanggal` (`user_id`, `tanggal`),
    INDEX `idx_user_jenis` (`user_id`, `jenis`),
    INDEX `idx_user_no_bukti` (`user_id`, `no_bukti`),
    INDEX `idx_user_kategori` (`user_id`, `kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 3. Data Awal (Seeding)
-- Akun Administrator: admin / admin123
-- Akun Demo Staff/Bendahara: bendahara / bendahara123
-- ----------------------------------------------------------
INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `email`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$YVAbIor8jPPnQBx4IoGODO9x6ti2rVwBzXH.tgpM2d4AeBpxXUpQy', 'Administrator KasKita', 'admin@kaskita.local', 'admin', NOW()),
(2, 'bendahara', '$2y$10$jXAhImlY.Q9Uo86QaxN0ReqQL08ewIDTRJrFDMz6fKus7D/Ptm5hi', 'Siti Rahmawati (Bendahara)', 'bendahara@kaskita.local', 'user', NOW());

-- ----------------------------------------------------------
-- 4. Transaksi Contoh untuk User 1 (Admin)
-- ----------------------------------------------------------
INSERT INTO `transactions` (`user_id`, `tanggal`, `no_bukti`, `jenis`, `kategori`, `keterangan`, `nominal`, `created_at`) VALUES
(1, '2026-10-01', 'KM-20261001-0001', 'masuk', 'Modal', 'Penyetoran modal awal kas kecil operasional', 5000000, NOW()),
(1, '2026-10-03', 'KM-20261003-0002', 'masuk', 'Penjualan', 'Penerimaan kas dari penjualan produk cetak batch 1', 1750000, NOW()),
(1, '2026-10-05', 'KK-20261005-0001', 'keluar', 'ATK', 'Pembelian kertas HVS A4, tinta printer, dan binder clips', 285000, NOW()),
(1, '2026-10-08', 'KK-20261008-0002', 'keluar', 'Konsumsi', 'Snack dan konsumsi rapat koordinasi mingguan tim', 150000, NOW()),
(1, '2026-10-12', 'KM-20261012-0003', 'masuk', 'Pendapatan Lainnya', 'Jasa instalasi perangkat lunak lab komputer', 850000, NOW()),
(1, '2026-10-15', 'KK-20261015-0003', 'keluar', 'Transportasi', 'Bensin dan biaya tol pengiriman dokumen legal', 125000, NOW()),
(1, '2026-10-18', 'KK-20261018-0004', 'keluar', 'Biaya Telepon & Internet', 'Pembelian kuota internet modem operasional kantor', 150000, NOW()),
(1, '2026-10-20', 'KM-20261020-0004', 'masuk', 'Pengembalian Dana', 'Pengembalian sisa kelebihan panjar seminar mahasiswa', 200000, NOW()),
(1, '2026-10-22', 'KK-20261022-0005', 'keluar', 'Biaya Operasional Lainnya', 'Pembelian sabun cuci tangan, tisu, dan perlengkapan sanitasi', 95000, NOW()),
(1, '2026-10-25', 'KM-20261025-0005', 'masuk', 'Penjualan', 'Penjualan merchandise modul praktikum kampus', 1200000, NOW());

-- ----------------------------------------------------------
-- 5. Transaksi Contoh untuk User 2 (Bendahara)
-- ----------------------------------------------------------
INSERT INTO `transactions` (`user_id`, `tanggal`, `no_bukti`, `jenis`, `kategori`, `keterangan`, `nominal`, `created_at`) VALUES
(2, '2026-10-02', 'KM-20261002-0001', 'masuk', 'Modal', 'Dana kas kecil pembukaan dari yayasan', 3000000, NOW()),
(2, '2026-10-06', 'KK-20261006-0001', 'keluar', 'ATK', 'Buku folio dan pulpen kantor 2 pak', 85000, NOW()),
(2, '2026-10-10', 'KM-20261010-0002', 'masuk', 'Penjualan', 'Penjualan formulir pendaftaran anggota', 450000, NOW()),
(2, '2026-10-14', 'KK-20261014-0002', 'keluar', 'Konsumsi', 'Makan siang tamu dinas pendidikan', 175000, NOW());

