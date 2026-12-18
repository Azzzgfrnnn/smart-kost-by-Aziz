SET FOREIGN_KEY_CHECKS=0;

-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.0.30 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

-- Dumping structure for table kost_pintar.complaints
CREATE TABLE IF NOT EXISTS `complaints` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('baru','proses','selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'baru',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table kost_pintar.complaints: ~0 rows (approximately)

-- Dumping structure for table kost_pintar.payments
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` int unsigned NOT NULL,
  `period` char(7) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'format YYYY-MM',
  `amount` decimal(12,2) NOT NULL,
  `due_date` date NOT NULL,
  `paid_date` date DEFAULT NULL,
  `status` enum('belum','lunas','nunggak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tenant_period` (`tenant_id`,`period`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table kost_pintar.payments: ~10 rows (approximately)
INSERT INTO `payments` (`id`, `tenant_id`, `period`, `amount`, `due_date`, `paid_date`, `status`, `created_at`) VALUES
	(1, 5, '2026-12', 600000.00, '2026-12-21', '2026-12-14', 'lunas', '2026-12-14 15:39:08'),
	(2, 6, '2026-12', 900000.00, '2026-12-21', '2026-12-14', 'lunas', '2026-12-14 15:39:53'),
	(3, 5, '2026-11', 600000.00, '2026-12-14', '2026-12-14', 'lunas', '2026-12-14 15:41:50'),
	(4, 5, '2026-10', 300000.00, '2026-12-14', '2026-12-15', 'lunas', '2026-12-14 15:44:42'),
	(5, 6, '2026-11', 300000.00, '2026-12-15', '2026-12-15', 'lunas', '2026-12-15 09:47:27'),
	(6, 6, '2026-10', 150000.00, '2026-12-15', '2026-12-15', 'lunas', '2026-12-15 10:08:40'),
	(7, 5, '2026-09', 150000.00, '2026-12-15', '2026-12-15', 'lunas', '2026-12-15 10:42:34'),
	(8, 6, '2026-09', 449979.00, '2026-12-15', '2026-12-15', 'lunas', '2026-12-15 10:44:02'),
	(9, 5, '2026-08', 100000.00, '2026-08-14', '2026-12-15', 'lunas', '2026-12-15 11:03:53'),
	(10, 7, '2026-11', 900000.00, '2026-11-15', '2026-12-15', 'lunas', '2026-12-15 11:41:15'),
	(11, 7, '2026-12', 900000.00, '2026-12-08', '2026-12-15', 'lunas', '2026-12-15 11:47:57');

-- Dumping structure for table kost_pintar.payment_installments
CREATE TABLE IF NOT EXISTS `payment_installments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` int unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `paid_date` date NOT NULL,
  `note` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `payment_id` (`payment_id`),
  CONSTRAINT `payment_installments_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table kost_pintar.payment_installments: ~12 rows (approximately)
INSERT INTO `payment_installments` (`id`, `payment_id`, `amount`, `paid_date`, `note`, `created_at`) VALUES
	(1, 1, 600000.00, '2026-12-14', 'Pelunasan (data lama)', '2026-12-15 11:10:20'),
	(2, 2, 900000.00, '2026-12-14', 'Pelunasan (data lama)', '2026-12-15 11:10:20'),
	(3, 3, 600000.00, '2026-12-14', 'Pelunasan (data lama)', '2026-12-15 11:10:20'),
	(4, 4, 300000.00, '2026-12-15', 'Pelunasan (data lama)', '2026-12-15 11:10:20'),
	(5, 5, 300000.00, '2026-12-15', 'Pelunasan (data lama)', '2026-12-15 11:10:20'),
	(6, 6, 150000.00, '2026-12-15', 'Pelunasan (data lama)', '2026-12-15 11:10:20'),
	(7, 7, 150000.00, '2026-12-15', 'Pelunasan (data lama)', '2026-12-15 11:10:20'),
	(8, 8, 449979.00, '2026-12-15', 'Pelunasan (data lama)', '2026-12-15 11:10:20'),
	(9, 9, 100000.00, '2026-12-15', 'Pelunasan (data lama)', '2026-12-15 11:10:20'),
	(16, 10, 600000.00, '2026-12-15', 'cash, nyicil', '2026-12-15 11:46:55'),
	(17, 10, 300000.00, '2026-12-15', 'transfer BCA, pelunasan', '2026-12-15 11:47:29'),
	(18, 11, 900000.00, '2026-12-15', 'transfer BRI, lunas', '2026-12-15 11:48:33');

-- Dumping structure for table kost_pintar.rooms
CREATE TABLE IF NOT EXISTS `rooms` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `room_number` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `status` enum('kosong','terisi') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'kosong',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `room_number` (`room_number`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table kost_pintar.rooms: ~6 rows (approximately)
INSERT INTO `rooms` (`id`, `room_number`, `type`, `price`, `status`, `created_at`) VALUES
	(1, 'A01', 'Standar', 600000.00, 'terisi', '2026-12-14 07:50:55'),
	(2, 'A02', 'Standar', 600000.00, 'kosong', '2026-12-14 07:50:55'),
	(3, 'A03', 'Standar', 600000.00, 'kosong', '2026-12-14 07:50:55'),
	(4, 'B01', 'AC', 900000.00, 'terisi', '2026-12-14 07:50:55'),
	(5, 'B02', 'AC', 900000.00, 'terisi', '2026-12-14 07:50:55'),
	(6, 'B03', 'AC', 900000.00, 'kosong', '2026-12-14 07:50:55');

-- Dumping structure for table kost_pintar.tenants
CREATE TABLE IF NOT EXISTS `tenants` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `room_id` int unsigned NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_date` date NOT NULL,
  `exit_date` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `room_id` (`room_id`),
  CONSTRAINT `tenants_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tenants_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table kost_pintar.tenants: ~3 rows (approximately)
INSERT INTO `tenants` (`id`, `user_id`, `room_id`, `name`, `phone`, `entry_date`, `exit_date`, `is_active`, `created_at`) VALUES
	(5, 11, 1, 'budi', '086230145921', '2026-12-14', NULL, 1, '2026-12-14 15:39:08'),
	(6, 12, 4, 'sinta', '087124125712', '2026-12-14', NULL, 1, '2026-12-14 15:39:53'),
	(7, 13, 5, 'Agus', '085121348123', '2026-11-08', NULL, 1, '2026-12-15 11:41:15');

-- Dumping structure for table kost_pintar.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','penghuni') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'penghuni',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table kost_pintar.users: ~5 rows (approximately)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
	(1, 'Admin', 'admin@kost.test', '$2y$10$YfF9PPiH8fjQ3u0IviBcrus/SxOf/NEwjluOt0x2lgwyZUA3Dabiu', 'admin', '2026-12-14 07:54:44'),
	(4, 'Admin', 'usersadmin@kost.test', '$2y$10$j6oIKl/qXls2rA.1MtXbXe.z0fL2Zext6YtTeunrFS3SmAedPh3QS', 'admin', '2026-12-14 07:57:01'),
	(11, 'budi', 'budi@kost.test', '$2y$10$K0KB.KFO55XLQnnqms33cernLvQhrtw3wwU4KQ/SDrhLeCdGvGVuq', 'penghuni', '2026-12-14 15:39:08'),
	(12, 'sinta', 'sinta@kost.test', '$2y$10$aFKC1tLTNB49IflMmQuHe.FXocHT7Vg6pKzreAWwC73aJq5AbQXzi', 'penghuni', '2026-12-14 15:39:53'),
	(13, 'Agus', 'agus@kost.test', '$2y$10$yr4JwWAxJZEU/L05mkbkPudEGLAg07F7UQbwXd0I4.70Ji.DBf/1K', 'penghuni', '2026-12-15 11:41:15');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
SET FOREIGN_KEY_CHECKS=1;