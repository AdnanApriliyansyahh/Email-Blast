-- Nonaktifkan foreign key checks sementara untuk instalasi bersih
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Tabel Users (Autentikasi Admin)
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `email` VARCHAR(150) NULL,
    `is_default_password` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Server SMTP
DROP TABLE IF EXISTS `smtp_servers`;
CREATE TABLE `smtp_servers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(100) NOT NULL COMMENT 'Label pengenal (misal: SES Utama, Brevo Cadangan)',
    `host` VARCHAR(150) NOT NULL,
    `port` INT NOT NULL DEFAULT 587,
    `encryption` ENUM('tls', 'ssl', 'none') DEFAULT 'tls',
    `username` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `from_name` VARCHAR(100) NOT NULL,
    `from_email` VARCHAR(150) NOT NULL,
    `reply_to` VARCHAR(150) NULL,
    `daily_limit` INT NOT NULL DEFAULT 500 COMMENT 'Batas maksimal pengiriman per hari',
    `sent_today` INT NOT NULL DEFAULT 0 COMMENT 'Jumlah email yang berhasil dikirim hari ini',
    `last_reset_date` DATE NOT NULL DEFAULT (CURRENT_DATE),
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `fail_count` INT NOT NULL DEFAULT 0 COMMENT 'Akumulasi error koneksi',
    `last_error_message` TEXT NULL,
    `last_used_at` DATETIME(6) NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_smtp_active_limit` (`is_active`, `sent_today`, `daily_limit`),
    INDEX `idx_smtp_rotation` (`is_active`, `sent_today`, `daily_limit`, `last_used_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Kontak (Subscribers)
DROP TABLE IF EXISTS `subscribers`;
CREATE TABLE `subscribers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(150) NULL UNIQUE,
    `phone` VARCHAR(30) NULL,
    `name` VARCHAR(100) NULL,
    `status` ENUM('active', 'unsubscribed', 'bounced') NOT NULL DEFAULT 'active',
    `unsubscribe_token` VARCHAR(64) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_subscriber_status` (`status`),
    INDEX `idx_subscriber_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Kampanye Email
DROP TABLE IF EXISTS `campaigns`;
CREATE TABLE `campaigns` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `body_html` LONGTEXT NOT NULL,
    `total_recipients` INT DEFAULT 0,
    `sent_count` INT DEFAULT 0,
    `failed_count` INT DEFAULT 0,
    `status` ENUM('draft', 'queued', 'processing', 'completed', 'paused') NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Antrean Pengiriman (Email Queue)
DROP TABLE IF EXISTS `email_queue`;
CREATE TABLE `email_queue` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` INT NOT NULL,
    `subscriber_id` INT NOT NULL,
    `smtp_id` INT NULL,
    `status` ENUM('pending', 'processing', 'sent', 'failed', 'exhausted') NOT NULL DEFAULT 'pending',
    `attempts` INT DEFAULT 0,
    `error_message` TEXT NULL,
    `sent_at` DATETIME NULL,
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`smtp_id`) REFERENCES `smtp_servers`(`id`) ON DELETE SET NULL,
    INDEX `idx_queue_status` (`status`, `campaign_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Gateway WhatsApp Multi-Provider
DROP TABLE IF EXISTS `wa_gateways`;
CREATE TABLE `wa_gateways` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(100) NOT NULL COMMENT 'Label gateway (misal: Fonnte CS 1, WAHA VPS)',
    `provider` ENUM('fonnte', 'wablas', 'waha', 'gowa', 'meta', 'custom') NOT NULL DEFAULT 'fonnte',
    `api_url` VARCHAR(500) NOT NULL,
    `api_token` VARCHAR(500) NULL,
    `sender_number` VARCHAR(100) NULL COMMENT 'Nomor WA / Session Name / Phone Number ID Meta',
    `extra_config` TEXT NULL COMMENT 'Konfigurasi JSON / Secret Key opsional untuk Custom API',
    `daily_limit` INT NOT NULL DEFAULT 300,
    `sent_today` INT NOT NULL DEFAULT 0,
    `last_reset_date` DATE NOT NULL DEFAULT (CURRENT_DATE),
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `fail_count` INT NOT NULL DEFAULT 0,
    `last_error_message` TEXT NULL,
    `last_used_at` DATETIME(6) NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_wa_rotation` (`is_active`, `sent_today`, `daily_limit`, `last_used_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Kampanye WhatsApp
DROP TABLE IF EXISTS `wa_campaigns`;
CREATE TABLE `wa_campaigns` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `message_text` LONGTEXT NOT NULL,
    `media_type` ENUM('none', 'image', 'document') NOT NULL DEFAULT 'none',
    `media_url` VARCHAR(500) NULL,
    `media_caption` VARCHAR(255) NULL,
    `total_recipients` INT DEFAULT 0,
    `sent_count` INT DEFAULT 0,
    `failed_count` INT DEFAULT 0,
    `status` ENUM('draft', 'queued', 'processing', 'completed', 'paused') NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Antrean Pengiriman WhatsApp (WA Queue)
DROP TABLE IF EXISTS `wa_queue`;
CREATE TABLE `wa_queue` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `wa_campaign_id` INT NOT NULL,
    `subscriber_id` INT NOT NULL,
    `wa_gateway_id` INT NULL,
    `status` ENUM('pending', 'processing', 'sent', 'failed', 'exhausted') NOT NULL DEFAULT 'pending',
    `attempts` INT DEFAULT 0,
    `error_message` TEXT NULL,
    `sent_at` DATETIME NULL,
    FOREIGN KEY (`wa_campaign_id`) REFERENCES `wa_campaigns`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`wa_gateway_id`) REFERENCES `wa_gateways`(`id`) ON DELETE SET NULL,
    INDEX `idx_wa_queue_status` (`status`, `wa_campaign_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel Pengaturan Sistem Global
DROP TABLE IF EXISTS `app_settings`;
CREATE TABLE `app_settings` (
    `key_name` VARCHAR(50) PRIMARY KEY,
    `value_content` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Data Awal
-- Password default: 'admin' di-hash menggunakan BCRYPT (PASSWORD_BCRYPT)
INSERT INTO `users` (`username`, `password`, `is_default_password`) 
VALUES ('admin', '$2y$12$HK3j4cKC/JZDSIp7ZB4hNO9MoHdRWkg/ck3W3yUeIEGahiNSK35jq', 1);

INSERT INTO `app_settings` (`key_name`, `value_content`) VALUES
('app_title', 'Multi-SMTP & WA Blaster Pro'),
('global_batch_size', '15'),
('batch_delay_seconds', '2'),
('wa_batch_size', '5'),
('wa_min_delay_seconds', '4'),
('wa_max_delay_seconds', '9'),
('track_unsubscribes', '1');

SET FOREIGN_KEY_CHECKS = 1;
