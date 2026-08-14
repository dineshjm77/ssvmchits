-- SSVM BUSINESS CHIT SCHEME MODULE
-- Optional fresh-install schema. The PHP module also adds missing columns with SHOW COLUMNS.

CREATE TABLE IF NOT EXISTS `chit_schemes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL DEFAULT 0,
    `branch_id` BIGINT NOT NULL DEFAULT 0,
    `scheme_code` VARCHAR(60) DEFAULT NULL,
    `scheme_name` VARCHAR(180) NOT NULL DEFAULT '',
    `scheme_mode` VARCHAR(20) NOT NULL DEFAULT 'dynamic',
    `scheme_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `member_limit` INT NOT NULL DEFAULT 1,
    `duration_months` INT NOT NULL DEFAULT 1,
    `duration_weeks` INT NOT NULL DEFAULT 0,
    `start_date` DATE DEFAULT NULL,
    `end_date` DATE DEFAULT NULL,
    `due_frequency` VARCHAR(30) NOT NULL DEFAULT 'Monthly',
    `daily_due_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `weekly_due_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `commission_percentage` DECIMAL(8,3) NOT NULL DEFAULT 0,
    `commission_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `interest_percentage` DECIMAL(8,3) NOT NULL DEFAULT 0,
    `per_term_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `after_bidding_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
    `notes` TEXT DEFAULT NULL,
    `created_by` BIGINT DEFAULT NULL,
    `updated_by` BIGINT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_chit_scheme_code_branch` (`business_id`,`branch_id`,`scheme_code`),
    KEY `idx_chit_schemes_scope` (`business_id`,`branch_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chit_scheme_terms` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL,
    `branch_id` BIGINT NOT NULL,
    `scheme_id` BIGINT UNSIGNED NOT NULL,
    `term_no` INT NOT NULL,
    `term_date` DATE NOT NULL,
    `payable_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `payout_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_chit_scheme_term` (`scheme_id`,`term_no`),
    KEY `idx_chit_scheme_term_scope` (`business_id`,`branch_id`,`scheme_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
