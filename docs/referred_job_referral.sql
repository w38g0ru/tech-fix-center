-- Run manually in phpMyAdmin. No CodeIgniter migration is required.
-- Check existing constraint names first if this database was restored from a custom backup.
ALTER TABLE `referred`
    ADD COLUMN `job_id` INT UNSIGNED NULL AFTER `id`,
    ADD COLUMN `referral_type` ENUM('Local','Company') NULL AFTER `service_center_id`,
    ADD COLUMN `courier_number` VARCHAR(100) NULL AFTER `referral_type`,
    ADD COLUMN `sent_at` DATETIME NULL AFTER `courier_number`,
    ADD COLUMN `received_at` DATETIME NULL AFTER `sent_at`;

ALTER TABLE `referred`
    MODIFY `customer_name` VARCHAR(100) NULL,
    MODIFY `customer_phone` VARCHAR(20) NULL,
    MODIFY `device_name` VARCHAR(100) NULL,
    MODIFY `problem_description` TEXT NULL,
    MODIFY `status` VARCHAR(50) NOT NULL DEFAULT 'Pending';

ALTER TABLE `referred`
    ADD INDEX `idx_referred_job_id` (`job_id`),
    ADD CONSTRAINT `fk_referred_job_id`
        FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- Existing legacy rows remain valid because job_id and referral_type are nullable.
