-- database.sql
-- Skema database BagiPangan untuk Development Lokal (XAMPP)
-- Termasuk data seed untuk testing
-- Responsi Praktikum Pemrograman Web - BagiPangan

CREATE DATABASE IF NOT EXISTS `bagipangan_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bagipangan_db`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 1. Tabel users
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `no_hp` VARCHAR(20) NOT NULL,
    `alamat` TEXT NOT NULL,
    `role` ENUM('penyedia', 'penerima', 'admin') NOT NULL DEFAULT 'penerima',
    `foto` VARCHAR(255) DEFAULT 'default-avatar.png',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel kategori
CREATE TABLE IF NOT EXISTS `kategori` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama_kategori` VARCHAR(50) NOT NULL UNIQUE,
    `slug` VARCHAR(50) NOT NULL UNIQUE,
    `deskripsi` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Data Awal Kategori
INSERT IGNORE INTO `kategori` (`id`, `nama_kategori`, `slug`, `deskripsi`) VALUES 
(1, 'Makanan berat', 'makanan-berat', 'Nasi kotak, lauk pauk, hidangan pokok berkalori'),
(2, 'Roti & kue', 'roti-kue', 'Roti segar, bolu, kue basah, dan pastry'),
(3, 'Buah & sayur', 'buah-sayur', 'Buah segar, sayuran mentah, dan hasil kebun');

-- 4. Tabel donasi
CREATE TABLE IF NOT EXISTS `donasi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `kategori_id` INT NOT NULL,
    `nama_makanan` VARCHAR(150) NOT NULL,
    `deskripsi` TEXT NULL,
    `porsi_awal` INT NOT NULL,
    `porsi_tersisa` INT NOT NULL,
    `batas_waktu` DATETIME NOT NULL,
    `alamat_ambil` TEXT NOT NULL,
    `foto` VARCHAR(255) NULL,
    `status` ENUM('tersedia', 'habis', 'kedaluwarsa', 'dibatalkan') DEFAULT 'tersedia',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`kategori_id`) REFERENCES `kategori`(`id`) ON DELETE RESTRICT,
    INDEX `idx_donasi_status_waktu` (`status`, `batas_waktu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel pesanan
CREATE TABLE IF NOT EXISTS `pesanan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_pesanan` VARCHAR(20) NOT NULL UNIQUE,
    `user_id` INT NOT NULL,
    `donasi_id` INT NOT NULL,
    `jumlah_porsi` INT NOT NULL DEFAULT 1,
    `status` ENUM('menunggu', 'selesai', 'dibatalkan', 'kedaluwarsa') DEFAULT 'menunggu',
    `catatan` TEXT NULL,
    `waktu_pesan` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `waktu_ambil` DATETIME NULL,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`donasi_id`) REFERENCES `donasi`(`id`) ON DELETE CASCADE,
    INDEX `idx_pesanan_user_status` (`user_id`, `status`),
    INDEX `idx_pesanan_donasi_status` (`donasi_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel ulasan
CREATE TABLE IF NOT EXISTS `ulasan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pesanan_id` INT NOT NULL UNIQUE,
    `user_id` INT NOT NULL,
    `donasi_id` INT NOT NULL,
    `rating` TINYINT NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
    `komentar` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`donasi_id`) REFERENCES `donasi`(`id`) ON DELETE CASCADE,
    INDEX `idx_ulasan_donasi` (`donasi_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel notifikasi
CREATE TABLE IF NOT EXISTS `notifikasi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `judul` VARCHAR(100) NOT NULL,
    `pesan` TEXT NOT NULL,
    `link` VARCHAR(255) NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_notifikasi_user_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Data Seed HANYA UNTUK DEVELOPMENT LOKAL
-- PERINGATAN: Password default 'password123' TIDAK AMAN untuk production!
-- Gunakan database_hosting.sql untuk deployment hosting (tanpa user seed).
-- Buat akun admin manual di hosting dengan password KUAT.

-- Password hash untuk 'password123' (BCRYPT cost 12)
-- $2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG

INSERT IGNORE INTO `users` (`id`, `nama`, `email`, `password`, `no_hp`, `alamat`, `role`, `foto`) VALUES
(1, 'Katering Sari Boga', 'katering@bagipangan.com', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '081234567890', 'Jl. Kampus No. 12, Purwokerto', 'penyedia', 'default-avatar.png'),
(2, 'Budi Santoso', 'budi@bagipangan.com', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '089876543210', 'Asrama Mahasiswa Unsoed, Purwokerto', 'penerima', 'default-avatar.png'),
(3, 'Admin BagiPangan', 'admin@bagipangan.com', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '081122334455', 'Kantor Komunitas BagiPangan, Purwokerto', 'admin', 'default-avatar.png');

-- Contoh donasi awal yang sinkron dengan tampilan index.html
INSERT IGNORE INTO `donasi` (`id`, `user_id`, `kategori_id`, `nama_makanan`, `deskripsi`, `porsi_awal`, `porsi_tersisa`, `batas_waktu`, `alamat_ambil`, `foto`, `status`) VALUES
(1, 1, 1, 'Nasi kotak ayam bakar', 'Nasi kotak surplus acara makan siang, lengkap sambal & lalapan, higienis dan hangat.', 15, 12, DATE_ADD(NOW(), INTERVAL 5 HOUR), 'Jl. Kampus No. 12, Grendeng, Purwokerto', NULL, 'tersedia'),
(2, 1, 2, 'Roti manis campur', 'Roti manis aneka rasa (coklat, keju, srikaya) baru selesai display hari ini.', 25, 20, DATE_ADD(NOW(), INTERVAL 6 HOUR), 'Toko Roti Kenanga, Jl. Dr. Soeparno No. 45', NULL, 'tersedia'),
(3, 1, 3, 'Paket buah segar', 'Buah jeruk dan apel manis dalam wadah mika siap santap.', 10, 8, DATE_ADD(NOW(), INTERVAL 4 HOUR), 'Lapak Buah Pak Darmo, Pasar Wage Kios 14', NULL, 'tersedia');

-- 9. Data contoh untuk halaman dampak (juga hanya untuk development lokal)
-- Tanggalnya dihitung dari hari impor, supaya grafik 6 bulan terakhir selalu terisi.
-- Id dimulai dari 101 dan kodenya BP-0xxx, supaya tidak bentrok dengan data yang dibuat lewat aplikasi.
SET @b0 = DATE_FORMAT(NOW(), '%Y-%m-01'); -- tanggal 1 bulan ini
SET @b1 = @b0 - INTERVAL 1 MONTH;
SET @b2 = @b0 - INTERVAL 2 MONTH;
SET @b3 = @b0 - INTERVAL 3 MONTH;
SET @b4 = @b0 - INTERVAL 4 MONTH;
SET @b5 = @b0 - INTERVAL 5 MONTH;
SET @tadi = NOW() - INTERVAL 2 HOUR; -- data bulan ini tidak boleh melewati waktu sekarang

INSERT IGNORE INTO `users` (`id`, `nama`, `email`, `password`, `no_hp`, `alamat`, `role`, `created_at`) VALUES
(101, 'Toko Roti Kenanga', 'kenanga@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500101', 'Jl. Dr. Soeparno No. 45, Purwokerto', 'penyedia', @b5),
(102, 'Warung Soto Bu Tin', 'butin@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500102', 'Jl. Kampus No. 30, Grendeng', 'penyedia', @b5),
(103, 'Lapak Buah Pak Darmo', 'darmo@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500103', 'Pasar Wage Kios 14, Purwokerto', 'penyedia', @b5),
(104, 'Dapur Mbak Rina', 'rina@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500104', 'Jl. Gunung Muria No. 8, Grendeng', 'penyedia', @b5),
(105, 'Kios Sayur Bu Wati', 'wati@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500105', 'Pasar Manis Blok C, Purwokerto', 'penyedia', @b5),
(106, 'Rani Maharani', 'rani@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500106', 'Kos Melati, Jl. Gunung Slamet, Grendeng', 'penerima', @b5),
(107, 'Dewi Lestari', 'dewi@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500107', 'Jl. Riyanto No. 17, Sumampir', 'penerima', @b5),
(108, 'Panti Harapan Bersama', 'panti@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500108', 'Jl. Overste Isdiman No. 21, Purwokerto', 'penerima', @b5),
(109, 'Pengurus RW 05 Karangwangkal', 'rw05@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500109', 'Balai RW 05 Karangwangkal, Purwokerto', 'penerima', @b5),
(110, 'Agus Prasetyo', 'agus@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500110', 'Jl. Kober No. 9, Purwokerto', 'penerima', @b5),
(111, 'Siti Aminah', 'siti@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500111', 'Jl. Pahlawan No. 33, Tanjung', 'penerima', @b5),
(112, 'Fajar Nugroho', 'fajar@contoh.id', '$2y$12$MajKx4hOlQaWsdxXiF5dgeQ08BAxinMhiut9HOCRWnP7d6.2glnNG', '085755500112', 'Asrama Putra, Jl. Kampus, Grendeng', 'penerima', @b5);

-- Akun contoh ikut dimundurkan, karena punya riwayat sejak 5 bulan lalu
UPDATE `users` SET `created_at` = @b5 WHERE `email` LIKE '%@bagipangan.com' AND `created_at` > @b5;

-- Donasi yang sudah lewat
INSERT IGNORE INTO `donasi` (`id`, `user_id`, `kategori_id`, `nama_makanan`, `porsi_awal`, `porsi_tersisa`, `batas_waktu`, `alamat_ambil`, `status`, `created_at`) VALUES
(101, 1, 1, 'Nasi kotak ayam bakar', 4, 0, @b5 + INTERVAL '4 18:00' DAY_MINUTE, 'Jl. Kampus No. 12, Grendeng, Purwokerto', 'habis', @b5 + INTERVAL '4 13:00' DAY_MINUTE),
(102, 101, 2, 'Roti manis campur', 5, 0, @b5 + INTERVAL '10 18:30' DAY_MINUTE, 'Jl. Dr. Soeparno No. 45, Purwokerto', 'habis', @b5 + INTERVAL '10 13:30' DAY_MINUTE),
(103, 102, 1, 'Soto ayam', 9, 0, @b5 + INTERVAL '12 20:00' DAY_MINUTE, 'Jl. Kampus No. 30, Grendeng', 'habis', @b5 + INTERVAL '12 15:00' DAY_MINUTE),
(104, 103, 3, 'Paket buah segar', 13, 2, @b4 + INTERVAL '2 20:00' DAY_MINUTE, 'Pasar Wage Kios 14, Purwokerto', 'kedaluwarsa', @b4 + INTERVAL '2 15:00' DAY_MINUTE),
(105, 104, 2, 'Kue basah aneka', 11, 3, @b4 + INTERVAL '21 18:30' DAY_MINUTE, 'Jl. Gunung Muria No. 8, Grendeng', 'kedaluwarsa', @b4 + INTERVAL '21 13:30' DAY_MINUTE),
(106, 1, 1, 'Nasi kuning', 11, 3, @b4 + INTERVAL '24 21:00' DAY_MINUTE, 'Jl. Kampus No. 12, Grendeng, Purwokerto', 'kedaluwarsa', @b4 + INTERVAL '24 16:00' DAY_MINUTE),
(107, 105, 3, 'Sayur mentah pilihan', 9, 3, @b3 + INTERVAL '3 19:30' DAY_MINUTE, 'Pasar Manis Blok C, Purwokerto', 'kedaluwarsa', @b3 + INTERVAL '3 14:30' DAY_MINUTE),
(108, 104, 1, 'Nasi rames', 13, 2, @b3 + INTERVAL '11 20:00' DAY_MINUTE, 'Jl. Gunung Muria No. 8, Grendeng', 'kedaluwarsa', @b3 + INTERVAL '11 15:00' DAY_MINUTE),
(109, 101, 2, 'Roti tawar gandum', 7, 0, @b3 + INTERVAL '15 18:30' DAY_MINUTE, 'Jl. Dr. Soeparno No. 45, Purwokerto', 'habis', @b3 + INTERVAL '15 13:30' DAY_MINUTE),
(110, 1, 1, 'Nasi goreng acara rapat', 12, 2, @b3 + INTERVAL '19 20:00' DAY_MINUTE, 'Jl. Kampus No. 12, Grendeng, Purwokerto', 'kedaluwarsa', @b3 + INTERVAL '19 15:00' DAY_MINUTE),
(111, 103, 3, 'Jeruk dan apel', 10, 0, @b2 + INTERVAL '1 19:30' DAY_MINUTE, 'Pasar Wage Kios 14, Purwokerto', 'habis', @b2 + INTERVAL '1 14:30' DAY_MINUTE),
(112, 102, 1, 'Soto ayam porsi kecil', 7, 0, @b2 + INTERVAL '3 21:00' DAY_MINUTE, 'Jl. Kampus No. 30, Grendeng', 'habis', @b2 + INTERVAL '3 16:00' DAY_MINUTE),
(113, 1, 1, 'Nasi kotak ayam bakar', 11, 3, @b2 + INTERVAL '6 18:30' DAY_MINUTE, 'Jl. Kampus No. 12, Grendeng, Purwokerto', 'kedaluwarsa', @b2 + INTERVAL '6 13:30' DAY_MINUTE),
(114, 101, 2, 'Roti manis campur', 8, 0, @b2 + INTERVAL '8 18:00' DAY_MINUTE, 'Jl. Dr. Soeparno No. 45, Purwokerto', 'habis', @b2 + INTERVAL '8 13:00' DAY_MINUTE),
(115, 102, 1, 'Soto ayam', 11, 3, @b2 + INTERVAL '24 21:00' DAY_MINUTE, 'Jl. Kampus No. 30, Grendeng', 'kedaluwarsa', @b2 + INTERVAL '24 16:00' DAY_MINUTE),
(116, 103, 3, 'Paket buah segar', 9, 0, @b1 + INTERVAL '1 18:30' DAY_MINUTE, 'Pasar Wage Kios 14, Purwokerto', 'habis', @b1 + INTERVAL '1 13:30' DAY_MINUTE),
(117, 104, 2, 'Kue basah aneka', 11, 3, @b1 + INTERVAL '6 21:00' DAY_MINUTE, 'Jl. Gunung Muria No. 8, Grendeng', 'kedaluwarsa', @b1 + INTERVAL '6 16:00' DAY_MINUTE),
(118, 1, 1, 'Nasi kuning', 8, 0, @b1 + INTERVAL '7 18:00' DAY_MINUTE, 'Jl. Kampus No. 12, Grendeng, Purwokerto', 'habis', @b1 + INTERVAL '7 13:00' DAY_MINUTE),
(119, 105, 3, 'Sayur mentah pilihan', 14, 3, @b1 + INTERVAL '9 19:30' DAY_MINUTE, 'Pasar Manis Blok C, Purwokerto', 'kedaluwarsa', @b1 + INTERVAL '9 14:30' DAY_MINUTE),
(120, 104, 1, 'Nasi rames', 10, 0, @b1 + INTERVAL '10 19:30' DAY_MINUTE, 'Jl. Gunung Muria No. 8, Grendeng', 'habis', @b1 + INTERVAL '10 14:30' DAY_MINUTE),
(121, 101, 2, 'Roti tawar gandum', 12, 2, @b1 + INTERVAL '17 19:30' DAY_MINUTE, 'Jl. Dr. Soeparno No. 45, Purwokerto', 'kedaluwarsa', @b1 + INTERVAL '17 14:30' DAY_MINUTE),
(122, 1, 1, 'Nasi goreng acara rapat', 11, 0, LEAST(@b0 + INTERVAL '0 18:30' DAY_MINUTE, @tadi), 'Jl. Kampus No. 12, Grendeng, Purwokerto', 'habis', LEAST(@b0 + INTERVAL '0 13:30' DAY_MINUTE, @tadi)),
(123, 103, 3, 'Jeruk dan apel', 10, 0, LEAST(@b0 + INTERVAL '6 18:30' DAY_MINUTE, @tadi), 'Pasar Wage Kios 14, Purwokerto', 'habis', LEAST(@b0 + INTERVAL '6 13:30' DAY_MINUTE, @tadi)),
(124, 102, 1, 'Soto ayam porsi kecil', 7, 0, LEAST(@b0 + INTERVAL '11 21:00' DAY_MINUTE, @tadi), 'Jl. Kampus No. 30, Grendeng', 'habis', LEAST(@b0 + INTERVAL '11 16:00' DAY_MINUTE, @tadi)),
(125, 1, 1, 'Nasi kotak ayam bakar', 10, 3, LEAST(@b0 + INTERVAL '12 21:00' DAY_MINUTE, @tadi), 'Jl. Kampus No. 12, Grendeng, Purwokerto', 'kedaluwarsa', LEAST(@b0 + INTERVAL '12 16:00' DAY_MINUTE, @tadi)),
(126, 101, 2, 'Roti manis campur', 11, 0, LEAST(@b0 + INTERVAL '13 18:30' DAY_MINUTE, @tadi), 'Jl. Dr. Soeparno No. 45, Purwokerto', 'habis', LEAST(@b0 + INTERVAL '13 13:30' DAY_MINUTE, @tadi)),
(127, 102, 1, 'Soto ayam', 11, 0, LEAST(@b0 + INTERVAL '17 18:00' DAY_MINUTE, @tadi), 'Jl. Kampus No. 30, Grendeng', 'habis', LEAST(@b0 + INTERVAL '17 13:00' DAY_MINUTE, @tadi)),
(128, 103, 3, 'Paket buah segar', 8, 0, LEAST(@b0 + INTERVAL '20 21:00' DAY_MINUTE, @tadi), 'Pasar Wage Kios 14, Purwokerto', 'habis', LEAST(@b0 + INTERVAL '20 16:00' DAY_MINUTE, @tadi)),
(129, 104, 2, 'Kue basah aneka', 7, 0, LEAST(@b0 + INTERVAL '24 19:30' DAY_MINUTE, @tadi), 'Jl. Gunung Muria No. 8, Grendeng', 'habis', LEAST(@b0 + INTERVAL '24 14:30' DAY_MINUTE, @tadi));

INSERT IGNORE INTO `pesanan` (`id`, `kode_pesanan`, `user_id`, `donasi_id`, `jumlah_porsi`, `status`, `waktu_pesan`, `waktu_ambil`) VALUES
(101, 'BP-0101', 108, 101, 4, 'selesai', @b5 + INTERVAL '4 15:30' DAY_MINUTE, @b5 + INTERVAL '4 17:42' DAY_MINUTE),
(102, 'BP-0102', 109, 102, 3, 'selesai', @b5 + INTERVAL '10 15:51' DAY_MINUTE, @b5 + INTERVAL '10 17:07' DAY_MINUTE),
(103, 'BP-0103', 107, 102, 2, 'selesai', @b5 + INTERVAL '10 16:06' DAY_MINUTE, @b5 + INTERVAL '10 17:07' DAY_MINUTE),
(104, 'BP-0104', 2, 103, 2, 'selesai', @b5 + INTERVAL '12 17:29' DAY_MINUTE, @b5 + INTERVAL '12 19:12' DAY_MINUTE),
(105, 'BP-0105', 107, 103, 3, 'selesai', @b5 + INTERVAL '12 17:50' DAY_MINUTE, @b5 + INTERVAL '12 19:19' DAY_MINUTE),
(106, 'BP-0106', 106, 103, 3, 'selesai', @b5 + INTERVAL '12 17:24' DAY_MINUTE, @b5 + INTERVAL '12 18:53' DAY_MINUTE),
(107, 'BP-0107', 111, 103, 1, 'selesai', @b5 + INTERVAL '12 17:17' DAY_MINUTE, @b5 + INTERVAL '12 19:29' DAY_MINUTE),
(108, 'BP-0108', 2, 104, 1, 'selesai', @b4 + INTERVAL '2 17:00' DAY_MINUTE, @b4 + INTERVAL '2 19:16' DAY_MINUTE),
(109, 'BP-0109', 106, 104, 1, 'selesai', @b4 + INTERVAL '2 17:21' DAY_MINUTE, @b4 + INTERVAL '2 19:43' DAY_MINUTE),
(110, 'BP-0110', 111, 104, 2, 'selesai', @b4 + INTERVAL '2 17:16' DAY_MINUTE, @b4 + INTERVAL '2 19:01' DAY_MINUTE),
(111, 'BP-0111', 108, 104, 3, 'selesai', @b4 + INTERVAL '2 17:53' DAY_MINUTE, @b4 + INTERVAL '2 18:47' DAY_MINUTE),
(112, 'BP-0112', 109, 104, 4, 'selesai', @b4 + INTERVAL '2 17:10' DAY_MINUTE, @b4 + INTERVAL '2 19:00' DAY_MINUTE),
(113, 'BP-0113', 107, 104, 1, 'dibatalkan', @b4 + INTERVAL '2 16:50' DAY_MINUTE, NULL),
(114, 'BP-0114', 106, 105, 1, 'selesai', @b4 + INTERVAL '21 16:01' DAY_MINUTE, @b4 + INTERVAL '21 18:01' DAY_MINUTE),
(115, 'BP-0115', 112, 105, 1, 'selesai', @b4 + INTERVAL '21 15:54' DAY_MINUTE, @b4 + INTERVAL '21 17:47' DAY_MINUTE),
(116, 'BP-0116', 2, 105, 3, 'selesai', @b4 + INTERVAL '21 15:50' DAY_MINUTE, @b4 + INTERVAL '21 17:08' DAY_MINUTE),
(117, 'BP-0117', 111, 105, 3, 'selesai', @b4 + INTERVAL '21 15:11' DAY_MINUTE, @b4 + INTERVAL '21 17:15' DAY_MINUTE),
(118, 'BP-0118', 109, 106, 4, 'selesai', @b4 + INTERVAL '24 18:34' DAY_MINUTE, @b4 + INTERVAL '24 20:42' DAY_MINUTE),
(119, 'BP-0119', 106, 106, 1, 'selesai', @b4 + INTERVAL '24 19:00' DAY_MINUTE, @b4 + INTERVAL '24 20:37' DAY_MINUTE),
(120, 'BP-0120', 107, 106, 3, 'selesai', @b4 + INTERVAL '24 18:51' DAY_MINUTE, @b4 + INTERVAL '24 20:47' DAY_MINUTE),
(121, 'BP-0121', 110, 106, 1, 'kedaluwarsa', @b4 + INTERVAL '24 18:16' DAY_MINUTE, NULL),
(122, 'BP-0122', 110, 107, 2, 'selesai', @b3 + INTERVAL '3 16:24' DAY_MINUTE, @b3 + INTERVAL '3 19:00' DAY_MINUTE),
(123, 'BP-0123', 111, 107, 1, 'selesai', @b3 + INTERVAL '3 17:27' DAY_MINUTE, @b3 + INTERVAL '3 18:11' DAY_MINUTE),
(124, 'BP-0124', 109, 107, 3, 'selesai', @b3 + INTERVAL '3 16:57' DAY_MINUTE, @b3 + INTERVAL '3 19:09' DAY_MINUTE),
(125, 'BP-0125', 111, 108, 3, 'selesai', @b3 + INTERVAL '11 17:15' DAY_MINUTE, @b3 + INTERVAL '11 18:47' DAY_MINUTE),
(126, 'BP-0126', 2, 108, 1, 'selesai', @b3 + INTERVAL '11 17:00' DAY_MINUTE, @b3 + INTERVAL '11 19:15' DAY_MINUTE),
(127, 'BP-0127', 107, 108, 2, 'selesai', @b3 + INTERVAL '11 17:14' DAY_MINUTE, @b3 + INTERVAL '11 19:06' DAY_MINUTE),
(128, 'BP-0128', 112, 108, 1, 'selesai', @b3 + INTERVAL '11 17:34' DAY_MINUTE, @b3 + INTERVAL '11 19:07' DAY_MINUTE),
(129, 'BP-0129', 110, 108, 2, 'selesai', @b3 + INTERVAL '11 17:50' DAY_MINUTE, @b3 + INTERVAL '11 19:06' DAY_MINUTE),
(130, 'BP-0130', 106, 108, 1, 'selesai', @b3 + INTERVAL '11 17:35' DAY_MINUTE, @b3 + INTERVAL '11 19:01' DAY_MINUTE),
(131, 'BP-0131', 109, 108, 1, 'selesai', @b3 + INTERVAL '11 17:10' DAY_MINUTE, @b3 + INTERVAL '11 19:39' DAY_MINUTE),
(132, 'BP-0132', 2, 109, 3, 'selesai', @b3 + INTERVAL '15 16:14' DAY_MINUTE, @b3 + INTERVAL '15 17:10' DAY_MINUTE),
(133, 'BP-0133', 111, 109, 3, 'selesai', @b3 + INTERVAL '15 15:35' DAY_MINUTE, @b3 + INTERVAL '15 18:03' DAY_MINUTE),
(134, 'BP-0134', 112, 109, 1, 'selesai', @b3 + INTERVAL '15 16:27' DAY_MINUTE, @b3 + INTERVAL '15 17:53' DAY_MINUTE),
(135, 'BP-0135', 110, 110, 3, 'selesai', @b3 + INTERVAL '19 16:54' DAY_MINUTE, @b3 + INTERVAL '19 18:36' DAY_MINUTE),
(136, 'BP-0136', 111, 110, 3, 'selesai', @b3 + INTERVAL '19 16:53' DAY_MINUTE, @b3 + INTERVAL '19 19:31' DAY_MINUTE),
(137, 'BP-0137', 107, 110, 3, 'selesai', @b3 + INTERVAL '19 17:41' DAY_MINUTE, @b3 + INTERVAL '19 19:50' DAY_MINUTE),
(138, 'BP-0138', 2, 110, 1, 'selesai', @b3 + INTERVAL '19 17:53' DAY_MINUTE, @b3 + INTERVAL '19 18:39' DAY_MINUTE),
(139, 'BP-0139', 106, 110, 1, 'kedaluwarsa', @b3 + INTERVAL '19 17:29' DAY_MINUTE, NULL),
(140, 'BP-0140', 2, 111, 3, 'selesai', @b2 + INTERVAL '1 16:29' DAY_MINUTE, @b2 + INTERVAL '1 18:12' DAY_MINUTE),
(141, 'BP-0141', 111, 111, 2, 'selesai', @b2 + INTERVAL '1 17:05' DAY_MINUTE, @b2 + INTERVAL '1 18:09' DAY_MINUTE),
(142, 'BP-0142', 110, 111, 1, 'selesai', @b2 + INTERVAL '1 17:15' DAY_MINUTE, @b2 + INTERVAL '1 18:27' DAY_MINUTE),
(143, 'BP-0143', 112, 111, 1, 'selesai', @b2 + INTERVAL '1 17:21' DAY_MINUTE, @b2 + INTERVAL '1 18:26' DAY_MINUTE),
(144, 'BP-0144', 109, 111, 3, 'selesai', @b2 + INTERVAL '1 17:12' DAY_MINUTE, @b2 + INTERVAL '1 18:34' DAY_MINUTE),
(145, 'BP-0145', 2, 112, 2, 'selesai', @b2 + INTERVAL '3 18:35' DAY_MINUTE, @b2 + INTERVAL '3 19:57' DAY_MINUTE),
(146, 'BP-0146', 112, 112, 1, 'selesai', @b2 + INTERVAL '3 17:50' DAY_MINUTE, @b2 + INTERVAL '3 20:07' DAY_MINUTE),
(147, 'BP-0147', 107, 112, 2, 'selesai', @b2 + INTERVAL '3 17:41' DAY_MINUTE, @b2 + INTERVAL '3 19:44' DAY_MINUTE),
(148, 'BP-0148', 109, 112, 2, 'selesai', @b2 + INTERVAL '3 18:50' DAY_MINUTE, @b2 + INTERVAL '3 20:37' DAY_MINUTE),
(149, 'BP-0149', 2, 113, 2, 'selesai', @b2 + INTERVAL '6 16:07' DAY_MINUTE, @b2 + INTERVAL '6 18:13' DAY_MINUTE),
(150, 'BP-0150', 110, 113, 3, 'selesai', @b2 + INTERVAL '6 15:57' DAY_MINUTE, @b2 + INTERVAL '6 18:09' DAY_MINUTE),
(151, 'BP-0151', 107, 113, 2, 'selesai', @b2 + INTERVAL '6 15:32' DAY_MINUTE, @b2 + INTERVAL '6 18:05' DAY_MINUTE),
(152, 'BP-0152', 111, 113, 1, 'selesai', @b2 + INTERVAL '6 16:14' DAY_MINUTE, @b2 + INTERVAL '6 17:01' DAY_MINUTE),
(153, 'BP-0153', 2, 114, 2, 'selesai', @b2 + INTERVAL '8 15:58' DAY_MINUTE, @b2 + INTERVAL '8 17:06' DAY_MINUTE),
(154, 'BP-0154', 109, 114, 3, 'selesai', @b2 + INTERVAL '8 15:58' DAY_MINUTE, @b2 + INTERVAL '8 17:49' DAY_MINUTE),
(155, 'BP-0155', 112, 114, 3, 'selesai', @b2 + INTERVAL '8 14:55' DAY_MINUTE, @b2 + INTERVAL '8 17:26' DAY_MINUTE),
(156, 'BP-0156', 106, 115, 2, 'selesai', @b2 + INTERVAL '24 18:43' DAY_MINUTE, @b2 + INTERVAL '24 20:25' DAY_MINUTE),
(157, 'BP-0157', 2, 115, 1, 'selesai', @b2 + INTERVAL '24 18:51' DAY_MINUTE, @b2 + INTERVAL '24 20:49' DAY_MINUTE),
(158, 'BP-0158', 110, 115, 1, 'selesai', @b2 + INTERVAL '24 18:50' DAY_MINUTE, @b2 + INTERVAL '24 20:43' DAY_MINUTE),
(159, 'BP-0159', 107, 115, 3, 'selesai', @b2 + INTERVAL '24 17:44' DAY_MINUTE, @b2 + INTERVAL '24 20:14' DAY_MINUTE),
(160, 'BP-0160', 111, 115, 1, 'selesai', @b2 + INTERVAL '24 18:26' DAY_MINUTE, @b2 + INTERVAL '24 20:30' DAY_MINUTE),
(161, 'BP-0161', 106, 116, 3, 'selesai', @b1 + INTERVAL '1 16:19' DAY_MINUTE, @b1 + INTERVAL '1 18:20' DAY_MINUTE),
(162, 'BP-0162', 112, 116, 3, 'selesai', @b1 + INTERVAL '1 15:40' DAY_MINUTE, @b1 + INTERVAL '1 18:15' DAY_MINUTE),
(163, 'BP-0163', 109, 116, 3, 'selesai', @b1 + INTERVAL '1 15:23' DAY_MINUTE, @b1 + INTERVAL '1 17:06' DAY_MINUTE),
(164, 'BP-0164', 109, 117, 6, 'selesai', @b1 + INTERVAL '6 18:43' DAY_MINUTE, @b1 + INTERVAL '6 19:46' DAY_MINUTE),
(165, 'BP-0165', 2, 117, 2, 'selesai', @b1 + INTERVAL '6 18:58' DAY_MINUTE, @b1 + INTERVAL '6 19:38' DAY_MINUTE),
(166, 'BP-0166', 111, 117, 3, 'kedaluwarsa', @b1 + INTERVAL '6 18:50' DAY_MINUTE, NULL),
(167, 'BP-0167', 106, 118, 2, 'selesai', @b1 + INTERVAL '7 16:00' DAY_MINUTE, @b1 + INTERVAL '7 17:17' DAY_MINUTE),
(168, 'BP-0168', 109, 118, 3, 'selesai', @b1 + INTERVAL '7 15:52' DAY_MINUTE, @b1 + INTERVAL '7 16:43' DAY_MINUTE),
(169, 'BP-0169', 107, 118, 2, 'selesai', @b1 + INTERVAL '7 15:51' DAY_MINUTE, @b1 + INTERVAL '7 17:18' DAY_MINUTE),
(170, 'BP-0170', 111, 118, 1, 'selesai', @b1 + INTERVAL '7 15:31' DAY_MINUTE, @b1 + INTERVAL '7 17:24' DAY_MINUTE),
(171, 'BP-0171', 112, 119, 3, 'selesai', @b1 + INTERVAL '9 16:48' DAY_MINUTE, @b1 + INTERVAL '9 19:02' DAY_MINUTE),
(172, 'BP-0172', 111, 119, 3, 'selesai', @b1 + INTERVAL '9 17:13' DAY_MINUTE, @b1 + INTERVAL '9 18:08' DAY_MINUTE),
(173, 'BP-0173', 109, 119, 3, 'selesai', @b1 + INTERVAL '9 16:28' DAY_MINUTE, @b1 + INTERVAL '9 18:53' DAY_MINUTE),
(174, 'BP-0174', 2, 119, 2, 'selesai', @b1 + INTERVAL '9 17:15' DAY_MINUTE, @b1 + INTERVAL '9 18:21' DAY_MINUTE),
(175, 'BP-0175', 107, 119, 2, 'dibatalkan', @b1 + INTERVAL '9 17:28' DAY_MINUTE, NULL),
(176, 'BP-0176', 110, 120, 3, 'selesai', @b1 + INTERVAL '10 16:57' DAY_MINUTE, @b1 + INTERVAL '10 18:13' DAY_MINUTE),
(177, 'BP-0177', 111, 120, 1, 'selesai', @b1 + INTERVAL '10 16:10' DAY_MINUTE, @b1 + INTERVAL '10 18:03' DAY_MINUTE),
(178, 'BP-0178', 2, 120, 1, 'selesai', @b1 + INTERVAL '10 16:28' DAY_MINUTE, @b1 + INTERVAL '10 18:17' DAY_MINUTE),
(179, 'BP-0179', 109, 120, 5, 'selesai', @b1 + INTERVAL '10 16:52' DAY_MINUTE, @b1 + INTERVAL '10 18:29' DAY_MINUTE),
(180, 'BP-0180', 108, 121, 3, 'selesai', @b1 + INTERVAL '17 17:29' DAY_MINUTE, @b1 + INTERVAL '17 18:55' DAY_MINUTE),
(181, 'BP-0181', 109, 121, 5, 'selesai', @b1 + INTERVAL '17 16:43' DAY_MINUTE, @b1 + INTERVAL '17 18:48' DAY_MINUTE),
(182, 'BP-0182', 106, 121, 1, 'selesai', @b1 + INTERVAL '17 16:36' DAY_MINUTE, @b1 + INTERVAL '17 18:34' DAY_MINUTE),
(183, 'BP-0183', 110, 121, 1, 'selesai', @b1 + INTERVAL '17 17:17' DAY_MINUTE, @b1 + INTERVAL '17 18:45' DAY_MINUTE),
(184, 'BP-0184', 112, 121, 2, 'dibatalkan', @b1 + INTERVAL '17 16:50' DAY_MINUTE, NULL),
(185, 'BP-0185', 112, 122, 1, 'selesai', LEAST(@b0 + INTERVAL '0 16:14' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '0 17:10' DAY_MINUTE, @tadi)),
(186, 'BP-0186', 109, 122, 5, 'selesai', LEAST(@b0 + INTERVAL '0 15:57' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '0 17:48' DAY_MINUTE, @tadi)),
(187, 'BP-0187', 107, 122, 3, 'selesai', LEAST(@b0 + INTERVAL '0 16:15' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '0 17:30' DAY_MINUTE, @tadi)),
(188, 'BP-0188', 106, 122, 2, 'selesai', LEAST(@b0 + INTERVAL '0 15:20' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '0 17:17' DAY_MINUTE, @tadi)),
(189, 'BP-0189', 109, 123, 5, 'selesai', LEAST(@b0 + INTERVAL '6 16:05' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '6 17:08' DAY_MINUTE, @tadi)),
(190, 'BP-0190', 112, 123, 3, 'selesai', LEAST(@b0 + INTERVAL '6 15:41' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '6 17:28' DAY_MINUTE, @tadi)),
(191, 'BP-0191', 110, 123, 2, 'selesai', LEAST(@b0 + INTERVAL '6 16:23' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '6 17:37' DAY_MINUTE, @tadi)),
(192, 'BP-0192', 2, 124, 2, 'selesai', LEAST(@b0 + INTERVAL '11 18:44' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '11 20:48' DAY_MINUTE, @tadi)),
(193, 'BP-0193', 110, 124, 3, 'selesai', LEAST(@b0 + INTERVAL '11 19:00' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '11 19:48' DAY_MINUTE, @tadi)),
(194, 'BP-0194', 111, 124, 2, 'selesai', LEAST(@b0 + INTERVAL '11 18:47' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '11 20:19' DAY_MINUTE, @tadi)),
(195, 'BP-0195', 108, 125, 4, 'selesai', LEAST(@b0 + INTERVAL '12 18:28' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '12 19:30' DAY_MINUTE, @tadi)),
(196, 'BP-0196', 107, 125, 1, 'selesai', LEAST(@b0 + INTERVAL '12 18:22' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '12 20:41' DAY_MINUTE, @tadi)),
(197, 'BP-0197', 111, 125, 2, 'selesai', LEAST(@b0 + INTERVAL '12 17:44' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '12 20:22' DAY_MINUTE, @tadi)),
(198, 'BP-0198', 112, 125, 2, 'kedaluwarsa', LEAST(@b0 + INTERVAL '12 18:00' DAY_MINUTE, @tadi), NULL),
(199, 'BP-0199', 106, 126, 3, 'selesai', LEAST(@b0 + INTERVAL '13 16:20' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '13 17:27' DAY_MINUTE, @tadi)),
(200, 'BP-0200', 109, 126, 4, 'selesai', LEAST(@b0 + INTERVAL '13 16:26' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '13 17:17' DAY_MINUTE, @tadi)),
(201, 'BP-0201', 111, 126, 3, 'selesai', LEAST(@b0 + INTERVAL '13 15:44' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '13 17:27' DAY_MINUTE, @tadi)),
(202, 'BP-0202', 112, 126, 1, 'selesai', LEAST(@b0 + INTERVAL '13 15:53' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '13 18:20' DAY_MINUTE, @tadi)),
(203, 'BP-0203', 110, 127, 2, 'selesai', LEAST(@b0 + INTERVAL '17 14:41' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '17 17:37' DAY_MINUTE, @tadi)),
(204, 'BP-0204', 2, 127, 2, 'selesai', LEAST(@b0 + INTERVAL '17 15:53' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '17 16:57' DAY_MINUTE, @tadi)),
(205, 'BP-0205', 108, 127, 4, 'selesai', LEAST(@b0 + INTERVAL '17 15:54' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '17 17:00' DAY_MINUTE, @tadi)),
(206, 'BP-0206', 109, 127, 3, 'selesai', LEAST(@b0 + INTERVAL '17 15:53' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '17 17:44' DAY_MINUTE, @tadi)),
(207, 'BP-0207', 2, 128, 2, 'selesai', LEAST(@b0 + INTERVAL '20 18:13' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '20 20:02' DAY_MINUTE, @tadi)),
(208, 'BP-0208', 108, 128, 6, 'selesai', LEAST(@b0 + INTERVAL '20 18:47' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '20 20:29' DAY_MINUTE, @tadi)),
(209, 'BP-0209', 106, 129, 1, 'selesai', LEAST(@b0 + INTERVAL '24 16:21' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '24 18:33' DAY_MINUTE, @tadi)),
(210, 'BP-0210', 109, 129, 4, 'selesai', LEAST(@b0 + INTERVAL '24 16:44' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '24 18:39' DAY_MINUTE, @tadi)),
(211, 'BP-0211', 2, 129, 2, 'selesai', LEAST(@b0 + INTERVAL '24 16:10' DAY_MINUTE, @tadi), LEAST(@b0 + INTERVAL '24 19:17' DAY_MINUTE, @tadi));

INSERT IGNORE INTO `ulasan` (`id`, `pesanan_id`, `user_id`, `donasi_id`, `rating`, `komentar`, `created_at`) VALUES
(101, 101, 108, 101, 5, 'Sangat membantu di akhir bulan.', @b5 + INTERVAL '4 18:27' DAY_MINUTE),
(102, 102, 109, 102, 4, 'Rasanya enak, antrenya sebentar.', @b5 + INTERVAL '10 17:52' DAY_MINUTE),
(103, 103, 107, 102, 5, 'Enak dan porsinya pas.', @b5 + INTERVAL '10 17:52' DAY_MINUTE),
(104, 105, 107, 103, 5, 'Penyedianya ramah.', @b5 + INTERVAL '12 20:04' DAY_MINUTE),
(105, 106, 106, 103, 5, 'Sangat membantu di akhir bulan.', @b5 + INTERVAL '12 19:38' DAY_MINUTE),
(106, 107, 111, 103, 5, 'Enak dan porsinya pas.', @b5 + INTERVAL '12 20:14' DAY_MINUTE),
(107, 109, 106, 104, 3, '', @b4 + INTERVAL '2 20:28' DAY_MINUTE),
(108, 110, 111, 104, 5, 'Masih hangat waktu diambil, terima kasih!', @b4 + INTERVAL '2 19:46' DAY_MINUTE),
(109, 111, 108, 104, 5, '', @b4 + INTERVAL '2 19:32' DAY_MINUTE),
(110, 114, 106, 105, 5, 'Sangat membantu di akhir bulan.', @b4 + INTERVAL '21 18:46' DAY_MINUTE),
(111, 115, 112, 105, 5, 'Penyedianya ramah.', @b4 + INTERVAL '21 18:32' DAY_MINUTE),
(112, 117, 111, 105, 4, '', @b4 + INTERVAL '21 18:00' DAY_MINUTE),
(113, 118, 109, 106, 5, 'Sangat membantu di akhir bulan.', @b4 + INTERVAL '24 21:27' DAY_MINUTE),
(114, 119, 106, 106, 5, 'Penyedianya ramah.', @b4 + INTERVAL '24 21:22' DAY_MINUTE),
(115, 122, 110, 107, 3, '', @b3 + INTERVAL '3 19:45' DAY_MINUTE),
(116, 124, 109, 107, 3, '', @b3 + INTERVAL '3 19:54' DAY_MINUTE),
(117, 126, 2, 108, 4, 'Cukup untuk makan malam.', @b3 + INTERVAL '11 20:00' DAY_MINUTE),
(118, 127, 107, 108, 5, 'Bersih dan dikemas rapi.', @b3 + INTERVAL '11 19:51' DAY_MINUTE),
(119, 128, 112, 108, 3, 'Lumayan, sudah agak dingin.', @b3 + INTERVAL '11 19:52' DAY_MINUTE),
(120, 130, 106, 108, 5, '', @b3 + INTERVAL '11 19:46' DAY_MINUTE),
(121, 131, 109, 108, 4, 'Rasanya enak, antrenya sebentar.', @b3 + INTERVAL '11 20:24' DAY_MINUTE),
(122, 132, 2, 109, 4, 'Rasanya enak, antrenya sebentar.', @b3 + INTERVAL '15 17:55' DAY_MINUTE),
(123, 134, 112, 109, 5, 'Masih hangat waktu diambil, terima kasih!', @b3 + INTERVAL '15 18:38' DAY_MINUTE),
(124, 135, 110, 110, 3, 'Lumayan, sudah agak dingin.', @b3 + INTERVAL '19 19:21' DAY_MINUTE),
(125, 136, 111, 110, 4, 'Masih segar.', @b3 + INTERVAL '19 20:16' DAY_MINUTE),
(126, 137, 107, 110, 5, '', @b3 + INTERVAL '19 20:35' DAY_MINUTE),
(127, 138, 2, 110, 5, 'Sangat membantu di akhir bulan.', @b3 + INTERVAL '19 19:24' DAY_MINUTE),
(128, 140, 2, 111, 5, 'Sangat membantu di akhir bulan.', @b2 + INTERVAL '1 18:57' DAY_MINUTE),
(129, 142, 110, 111, 5, '', @b2 + INTERVAL '1 19:12' DAY_MINUTE),
(130, 143, 112, 111, 5, 'Enak dan porsinya pas.', @b2 + INTERVAL '1 19:11' DAY_MINUTE),
(131, 144, 109, 111, 5, 'Bersih dan dikemas rapi.', @b2 + INTERVAL '1 19:19' DAY_MINUTE),
(132, 145, 2, 112, 5, 'Penyedianya ramah.', @b2 + INTERVAL '3 20:42' DAY_MINUTE),
(133, 146, 112, 112, 4, '', @b2 + INTERVAL '3 20:52' DAY_MINUTE),
(134, 147, 107, 112, 3, 'Lumayan, sudah agak dingin.', @b2 + INTERVAL '3 20:29' DAY_MINUTE),
(135, 148, 109, 112, 5, 'Masih hangat waktu diambil, terima kasih!', @b2 + INTERVAL '3 21:22' DAY_MINUTE),
(136, 149, 2, 113, 5, 'Enak dan porsinya pas.', @b2 + INTERVAL '6 18:58' DAY_MINUTE),
(137, 150, 110, 113, 4, 'Rasanya enak, antrenya sebentar.', @b2 + INTERVAL '6 18:54' DAY_MINUTE),
(138, 151, 107, 113, 3, '', @b2 + INTERVAL '6 18:50' DAY_MINUTE),
(139, 152, 111, 113, 4, 'Rasanya enak, antrenya sebentar.', @b2 + INTERVAL '6 17:46' DAY_MINUTE),
(140, 155, 112, 114, 3, 'Lumayan, sudah agak dingin.', @b2 + INTERVAL '8 18:11' DAY_MINUTE),
(141, 156, 106, 115, 5, 'Enak dan porsinya pas.', @b2 + INTERVAL '24 21:10' DAY_MINUTE),
(142, 157, 2, 115, 4, '', @b2 + INTERVAL '24 21:34' DAY_MINUTE),
(143, 158, 110, 115, 5, 'Sangat membantu di akhir bulan.', @b2 + INTERVAL '24 21:28' DAY_MINUTE),
(144, 159, 107, 115, 5, 'Bersih dan dikemas rapi.', @b2 + INTERVAL '24 20:59' DAY_MINUTE),
(145, 160, 111, 115, 5, 'Penyedianya ramah.', @b2 + INTERVAL '24 21:15' DAY_MINUTE),
(146, 161, 106, 116, 5, 'Bersih dan dikemas rapi.', @b1 + INTERVAL '1 19:05' DAY_MINUTE),
(147, 162, 112, 116, 5, 'Masih hangat waktu diambil, terima kasih!', @b1 + INTERVAL '1 19:00' DAY_MINUTE),
(148, 167, 106, 118, 5, 'Sangat membantu di akhir bulan.', @b1 + INTERVAL '7 18:02' DAY_MINUTE),
(149, 171, 112, 119, 4, 'Cukup untuk makan malam.', @b1 + INTERVAL '9 19:47' DAY_MINUTE),
(150, 172, 111, 119, 5, 'Penyedianya ramah.', @b1 + INTERVAL '9 18:53' DAY_MINUTE),
(151, 173, 109, 119, 5, 'Bersih dan dikemas rapi.', @b1 + INTERVAL '9 19:38' DAY_MINUTE),
(152, 177, 111, 120, 4, 'Cukup untuk makan malam.', @b1 + INTERVAL '10 18:48' DAY_MINUTE),
(153, 178, 2, 120, 5, 'Bersih dan dikemas rapi.', @b1 + INTERVAL '10 19:02' DAY_MINUTE),
(154, 181, 109, 121, 5, 'Sangat membantu di akhir bulan.', @b1 + INTERVAL '17 19:33' DAY_MINUTE),
(155, 183, 110, 121, 4, 'Masih segar.', @b1 + INTERVAL '17 19:30' DAY_MINUTE),
(156, 185, 112, 122, 5, 'Penyedianya ramah.', LEAST(@b0 + INTERVAL '0 17:55' DAY_MINUTE, @tadi)),
(157, 186, 109, 122, 5, 'Bersih dan dikemas rapi.', LEAST(@b0 + INTERVAL '0 18:33' DAY_MINUTE, @tadi)),
(158, 187, 107, 122, 5, 'Masih hangat waktu diambil, terima kasih!', LEAST(@b0 + INTERVAL '0 18:15' DAY_MINUTE, @tadi)),
(159, 188, 106, 122, 3, '', LEAST(@b0 + INTERVAL '0 18:02' DAY_MINUTE, @tadi)),
(160, 190, 112, 123, 5, 'Bersih dan dikemas rapi.', LEAST(@b0 + INTERVAL '6 18:13' DAY_MINUTE, @tadi)),
(161, 191, 110, 123, 5, 'Penyedianya ramah.', LEAST(@b0 + INTERVAL '6 18:22' DAY_MINUTE, @tadi)),
(162, 192, 2, 124, 4, '', LEAST(@b0 + INTERVAL '11 21:33' DAY_MINUTE, @tadi)),
(163, 193, 110, 124, 3, '', LEAST(@b0 + INTERVAL '11 20:33' DAY_MINUTE, @tadi)),
(164, 194, 111, 124, 5, '', LEAST(@b0 + INTERVAL '11 21:04' DAY_MINUTE, @tadi)),
(165, 195, 108, 125, 5, 'Enak dan porsinya pas.', LEAST(@b0 + INTERVAL '12 20:15' DAY_MINUTE, @tadi)),
(166, 196, 107, 125, 5, 'Bersih dan dikemas rapi.', LEAST(@b0 + INTERVAL '12 21:26' DAY_MINUTE, @tadi)),
(167, 197, 111, 125, 5, 'Bersih dan dikemas rapi.', LEAST(@b0 + INTERVAL '12 21:07' DAY_MINUTE, @tadi)),
(168, 199, 106, 126, 4, 'Cukup untuk makan malam.', LEAST(@b0 + INTERVAL '13 18:12' DAY_MINUTE, @tadi)),
(169, 203, 110, 127, 5, 'Masih hangat waktu diambil, terima kasih!', LEAST(@b0 + INTERVAL '17 18:22' DAY_MINUTE, @tadi)),
(170, 205, 108, 127, 3, 'Lumayan, sudah agak dingin.', LEAST(@b0 + INTERVAL '17 17:45' DAY_MINUTE, @tadi)),
(171, 206, 109, 127, 5, '', LEAST(@b0 + INTERVAL '17 18:29' DAY_MINUTE, @tadi)),
(172, 208, 108, 128, 5, 'Penyedianya ramah.', LEAST(@b0 + INTERVAL '20 21:14' DAY_MINUTE, @tadi)),
(173, 211, 2, 129, 4, '', LEAST(@b0 + INTERVAL '24 20:02' DAY_MINUTE, @tadi));

-- Donasi yang masih tersedia, dan pesanan yang menunggu diambil
INSERT IGNORE INTO `donasi` (`id`, `user_id`, `kategori_id`, `nama_makanan`, `deskripsi`, `porsi_awal`, `porsi_tersisa`, `batas_waktu`, `alamat_ambil`, `status`) VALUES
(130, 102, 1, 'Soto ayam', 'Kuah dan isi dipisah, tinggal dihangatkan.', 10, 6, NOW() + INTERVAL 9 HOUR, 'Jl. Kampus No. 30, Grendeng', 'tersedia'),
(131, 104, 2, 'Kue basah aneka', 'Lemper, risoles, dan dadar gulung.', 20, 15, NOW() + INTERVAL 7 HOUR, 'Jl. Gunung Muria No. 8, Grendeng', 'tersedia'),
(132, 105, 3, 'Sayur mentah pilihan', 'Bayam, kangkung, dan wortel, dipanen pagi ini.', 12, 10, NOW() + INTERVAL 12 HOUR, 'Pasar Manis Blok C, Purwokerto', 'tersedia');

INSERT IGNORE INTO `pesanan` (`id`, `kode_pesanan`, `user_id`, `donasi_id`, `jumlah_porsi`, `status`) VALUES
(212, 'BP-0212', 2, 1, 2, 'menunggu'),
(213, 'BP-0213', 106, 1, 1, 'menunggu'),
(214, 'BP-0214', 109, 2, 5, 'menunggu'),
(215, 'BP-0215', 110, 3, 2, 'menunggu'),
(216, 'BP-0216', 2, 130, 1, 'menunggu'),
(217, 'BP-0217', 111, 130, 3, 'menunggu'),
(218, 'BP-0218', 108, 131, 5, 'menunggu'),
(219, 'BP-0219', 107, 132, 2, 'menunggu');
