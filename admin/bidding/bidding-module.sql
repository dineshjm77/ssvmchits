-- SSVM BUSINESS BIDDING WORKFLOW
-- Optional SQL. The PHP helper also creates these tables automatically.
-- No INFORMATION_SCHEMA and no stored procedures are required.

CREATE TABLE IF NOT EXISTS `scheme_biddings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL DEFAULT 0,
    `branch_id` BIGINT NOT NULL DEFAULT 0,
    `scheme_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `term_id` BIGINT UNSIGNED DEFAULT NULL,
    `term_no` INT NOT NULL DEFAULT 1,
    `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `bidding_date` DATE NOT NULL,
    `scheme_mode` VARCHAR(20) NOT NULL DEFAULT 'dynamic',
    `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `commission_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `total_dividend` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `settlement_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `subscriber_share` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `subscriber_dividend` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `no_bidding_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `bidding_paid_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `send_sms` TINYINT(1) NOT NULL DEFAULT 0,
    `send_whatsapp` TINYINT(1) NOT NULL DEFAULT 0,
    `notification_status` VARCHAR(60) NOT NULL DEFAULT 'Not Requested',
    `notes` TEXT DEFAULT NULL,
    `created_by` BIGINT DEFAULT NULL,
    `updated_by` BIGINT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_scheme_bidding_term` (`business_id`,`branch_id`,`scheme_id`,`term_no`),
    KEY `idx_scheme_biddings_scope` (`business_id`,`branch_id`,`scheme_id`),
    KEY `idx_scheme_biddings_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scheme_bidding_notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` BIGINT NOT NULL DEFAULT 0,
    `branch_id` BIGINT NOT NULL DEFAULT 0,
    `bidding_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `scheme_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `channel` VARCHAR(20) NOT NULL,
    `template_key` VARCHAR(100) NOT NULL DEFAULT 'bidding_information',
    `payload_json` LONGTEXT DEFAULT NULL,
    `status` VARCHAR(40) NOT NULL DEFAULT 'Pending Configuration',
    `error_message` TEXT DEFAULT NULL,
    `created_by` BIGINT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `sent_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_bidding_notification_scope` (`business_id`,`branch_id`,`bidding_id`),
    KEY `idx_bidding_notification_status` (`status`,`channel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
