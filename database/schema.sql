-- ============================================================================
-- Skema Database JajanKu Bausasran (Web UMKM Kelurahan Bausasran)
-- Engine: MySQL / MariaDB (XAMPP) — Charset: utf8mb4
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `jajanku_bausasran`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `jajanku_bausasran`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `chatbot_logs`;
DROP TABLE IF EXISTS `knowledge_entries`;
DROP TABLE IF EXISTS `umkm_photos`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `umkm_profiles`;
DROP TABLE IF EXISTS `village_profile`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Pengguna (Super Admin & Admin UMKM)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('super_admin', 'umkm_admin') NOT NULL DEFAULT 'umkm_admin',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_active` (`role`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Profil UMKM (1:1 dengan users role umkm_admin)
CREATE TABLE `umkm_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `umkm_code` VARCHAR(32) NOT NULL,
  `umkm_name` VARCHAR(150) NOT NULL,
  `whatsapp_number` VARCHAR(20) NOT NULL,
  `producer_location` TEXT NOT NULL,
  `rw_area` VARCHAR(20) NULL DEFAULT NULL,
  `operating_hours` VARCHAR(80) NOT NULL DEFAULT '07.00 – 20.00 WIB',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_umkm_user` (`user_id`),
  UNIQUE KEY `uq_umkm_code` (`umkm_code`),
  CONSTRAINT `fk_umkm_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Produk UMKM
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `umkm_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(140) NOT NULL,
  `category` ENUM('minuman', 'makanan', 'jajanan') NOT NULL,
  `price` INT UNSIGNED NOT NULL,
  `photo_url` VARCHAR(255) NOT NULL DEFAULT 'assets/img/placeholder.svg',
  `description` TEXT NOT NULL,
  `location_override` TEXT NULL DEFAULT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `wa_clicks` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_umkm` (`umkm_id`),
  KEY `idx_products_filter` (`category`, `is_available`, `price`),
  CONSTRAINT `fk_products_umkm`
    FOREIGN KEY (`umkm_id`) REFERENCES `umkm_profiles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3b. Tabel Galeri Foto Usaha / Tempat / Pemilik (untuk Studio Poster & Profil UMKM)
CREATE TABLE `umkm_photos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `umkm_id` INT UNSIGNED NOT NULL,
  `label` VARCHAR(100) NULL DEFAULT NULL,
  `category` ENUM('tempat_usaha', 'pemilik', 'galeri') NOT NULL DEFAULT 'tempat_usaha',
  `photo_url` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_umkm_photos_umkm` (`umkm_id`, `category`),
  CONSTRAINT `fk_umkm_photos_umkm`
    FOREIGN KEY (`umkm_id`) REFERENCES `umkm_profiles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Knowledge Base Chatbot
CREATE TABLE `knowledge_entries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(32) NOT NULL,
  `owner_role` ENUM('super_admin', 'umkm_admin') NOT NULL DEFAULT 'super_admin',
  `umkm_id` INT UNSIGNED NULL DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `category` ENUM(
    'profil_kelurahan',
    'katalog_produk',
    'pemesanan',
    'aksesibilitas',
    'admin_umkm',
    'super_admin',
    'chatbot_kebijakan'
  ) NOT NULL DEFAULT 'katalog_produk',
  `keywords` VARCHAR(500) NOT NULL,
  `content` TEXT NOT NULL,
  `verification_status` ENUM('approved', 'pending', 'rejected') NOT NULL DEFAULT 'approved',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kb_code` (`code`),
  KEY `idx_kb_active_status_cat` (`is_active`, `verification_status`, `category`),
  KEY `idx_kb_umkm` (`umkm_id`),
  CONSTRAINT `fk_kb_umkm`
    FOREIGN KEY (`umkm_id`) REFERENCES `umkm_profiles` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Profil Singkat Kelurahan (Beranda)
CREATE TABLE `village_profile` (
  `id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `subtitle` VARCHAR(180) NOT NULL,
  `content` TEXT NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Log Interaksi Chatbot (Audit Kualitas KB — tanpa data sensitif)
CREATE TABLE `chatbot_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question` VARCHAR(500) NOT NULL,
  `matched_kb_code` VARCHAR(32) NULL DEFAULT NULL,
  `mode` ENUM('local_kb', 'gemini_grounded', 'fallback', 'privacy_blocked') NOT NULL DEFAULT 'local_kb',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_chatbot_logs_mode` (`mode`),
  KEY `idx_chatbot_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
