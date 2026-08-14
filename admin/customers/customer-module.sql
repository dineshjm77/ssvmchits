-- SSVM BUSINESS CUSTOMER MODULE
-- Optional manual schema file.
-- The module also creates/adds missing columns automatically using SHOW COLUMNS.

CREATE TABLE IF NOT EXISTS `customers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL DEFAULT 0,
    `branch_id` BIGINT NOT NULL DEFAULT 0,
    `customer_code` VARCHAR(50) DEFAULT NULL,
    `name` VARCHAR(150) NOT NULL DEFAULT '',
    `father_name` VARCHAR(150) DEFAULT NULL,
    `husband_name` VARCHAR(150) DEFAULT NULL,
    `introducer_name` VARCHAR(150) DEFAULT NULL,
    `introducer_phone1` VARCHAR(20) DEFAULT NULL,
    `introducer_phone2` VARCHAR(20) DEFAULT NULL,
    `aadhar` VARCHAR(20) DEFAULT NULL,
    `phone` VARCHAR(20) NOT NULL DEFAULT '',
    `phone2` VARCHAR(20) DEFAULT NULL,
    `whatsapp` VARCHAR(20) DEFAULT NULL,
    `email` VARCHAR(150) DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `city` VARCHAR(100) DEFAULT NULL,
    `state` VARCHAR(100) DEFAULT NULL,
    `pincode` VARCHAR(20) DEFAULT NULL,
    `photo_proof` VARCHAR(255) DEFAULT NULL,
    `aadhar_proof` VARCHAR(255) DEFAULT NULL,
    `other_proof` VARCHAR(255) DEFAULT NULL,
    `map_link` TEXT DEFAULT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
    `relation` TINYINT(1) NOT NULL DEFAULT 0,
    `late_payment` TINYINT(1) NOT NULL DEFAULT 0,
    `joined_date` DATE DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `created_by` BIGINT DEFAULT NULL,
    `updated_by` BIGINT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_customers_business_branch` (`business_id`, `branch_id`),
    KEY `idx_customers_phone` (`business_id`, `branch_id`, `phone`),
    KEY `idx_customers_status` (`business_id`, `branch_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
