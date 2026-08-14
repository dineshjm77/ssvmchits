-- SSVM Collection Management Module
-- Run once in phpMyAdmin.
-- This table stores pending collection remarks and next follow-up dates.

CREATE TABLE IF NOT EXISTS `pending_collection_remarks` (
    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` bigint(20) UNSIGNED NOT NULL,
    `branch_id` bigint(20) UNSIGNED NOT NULL,
    `customer_id` bigint(20) UNSIGNED NOT NULL,
    `scheme_id` bigint(20) UNSIGNED NOT NULL,
    `term_id` bigint(20) UNSIGNED NOT NULL,
    `remark` text NOT NULL,
    `next_followup_date` date DEFAULT NULL,
    `created_by` bigint(20) UNSIGNED DEFAULT NULL,
    `created_by_name` varchar(190) DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
    `updated_by_name` varchar(190) DEFAULT NULL,
    `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pending_collection_remark` (
        `business_id`,
        `branch_id`,
        `customer_id`,
        `scheme_id`,
        `term_id`
    ),
    KEY `idx_pending_collection_followup` (
        `business_id`,
        `branch_id`,
        `next_followup_date`
    ),
    KEY `idx_pending_collection_customer` (
        `business_id`,
        `branch_id`,
        `customer_id`
    ),
    KEY `idx_pending_collection_scheme` (
        `business_id`,
        `branch_id`,
        `scheme_id`,
        `term_id`
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
