-- ============================================================================
-- PRasta Solusi Indonesia (IZINYOU) - SQL Lengkap Autentikasi & Keamanan
-- Mencakup seluruh perubahan database dari prompt pertama sampai terbaru:
--   1. Kolom verifikasi & lockout login pada tabel `users` + UNIQUE `phone`
--   2. Tabel `login_attempts` (audit riwayat login gagal & berhasil)
--   3. Tabel `client_verification_logs` (riwayat verifikasi oleh marketing)
--   4. Tabel `registration_logs` (limit daftar 1x/hari email+perangkat, max 2x/hari/perangkat)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 1. PERUBAHAN TABEL `users`
--    (Catatan: jika menggunakan `php artisan migrate`, bagian ini sudah otomatis)
-- ----------------------------------------------------------------------------
ALTER TABLE `users`
    ADD COLUMN `account_status` VARCHAR(30) NOT NULL DEFAULT 'approved' AFTER `is_staff_verified`,
    ADD COLUMN `verified_at` TIMESTAMP NULL DEFAULT NULL AFTER `account_status`,
    ADD COLUMN `verified_by` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `verified_at`,
    ADD COLUMN `rejection_reason` TEXT NULL DEFAULT NULL AFTER `verified_by`,
    ADD COLUMN `failed_login_attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER `rejection_reason`,
    ADD COLUMN `locked_until` TIMESTAMP NULL DEFAULT NULL AFTER `failed_login_attempts`,
    ADD INDEX `users_account_status_index` (`account_status`),
    ADD CONSTRAINT `users_verified_by_foreign`
        FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Pastikan kolom `phone` unik (tidak boleh dipakai ganda).
-- Sebelum menjalankan baris ini, pastikan tidak ada nomor HP duplikat di data lama.
ALTER TABLE `users`
    ADD UNIQUE KEY `users_phone_unique` (`phone`);

-- Sinkronisasi akun klien lama yang belum diverifikasi staf
UPDATE `users`
SET `account_status` = 'pending_verification'
WHERE `role` IN ('klien', 'klient', 'client')
  AND `is_staff_verified` = 0;

-- ----------------------------------------------------------------------------
-- 2. TABEL BARU: `login_attempts`
--    Menyimpan riwayat seluruh percobaan login gagal & berhasil untuk audit
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `identifier` VARCHAR(255) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` TEXT NULL DEFAULT NULL,
    `successful` TINYINT(1) NOT NULL DEFAULT 0,
    `failure_reason` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `login_attempts_user_id_foreign` (`user_id`),
    KEY `login_attempts_identifier_index` (`identifier`),
    KEY `login_attempts_ip_address_index` (`ip_address`),
    KEY `login_attempts_created_at_index` (`created_at`),
    CONSTRAINT `login_attempts_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. TABEL BARU: `client_verification_logs`
--    Menyimpan riwayat aktivitas registrasi, persetujuan, penolakan, & pengajuan ulang
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `client_verification_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_user_id` BIGINT UNSIGNED NOT NULL,
    `actor_user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `action` VARCHAR(40) NOT NULL,
    `previous_status` VARCHAR(30) NULL DEFAULT NULL,
    `new_status` VARCHAR(30) NOT NULL,
    `reason` TEXT NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` TEXT NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `client_verification_logs_client_user_id_foreign` (`client_user_id`),
    KEY `client_verification_logs_actor_user_id_foreign` (`actor_user_id`),
    KEY `client_verification_logs_action_index` (`action`),
    KEY `client_verification_logs_created_at_index` (`created_at`),
    CONSTRAINT `client_verification_logs_client_user_id_foreign`
        FOREIGN KEY (`client_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `client_verification_logs_actor_user_id_foreign`
        FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. TABEL BARU: `registration_logs`
--    Mencatat perangkat & tanggal registrasi untuk membatasi:
--    - Maksimal 1x/hari untuk email + perangkat yang sama
--    - Maksimal 2x/hari untuk perangkat yang sama (email & no HP berbeda)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `registration_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `email` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `device_fingerprint` VARCHAR(64) NOT NULL,
    `device_name` VARCHAR(150) NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` TEXT NULL DEFAULT NULL,
    `registered_date` DATE NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `registration_logs_user_id_foreign` (`user_id`),
    KEY `registration_logs_email_index` (`email`),
    KEY `registration_logs_phone_index` (`phone`),
    KEY `registration_logs_device_fingerprint_index` (`device_fingerprint`),
    KEY `registration_logs_ip_address_index` (`ip_address`),
    KEY `registration_logs_registered_date_index` (`registered_date`),
    KEY `registration_logs_created_at_index` (`created_at`),
    KEY `reg_logs_device_date_idx` (`device_fingerprint`, `registered_date`),
    KEY `reg_logs_device_email_date_idx` (`device_fingerprint`, `email`, `registered_date`),
    CONSTRAINT `registration_logs_user_id_foreign`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
