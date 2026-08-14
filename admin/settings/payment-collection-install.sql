-- IMPORTANT: Select the SAME database used by the SSVM website before running this SQL.
-- For the current installation shown in the error page, that database is:
-- u966043993_chitsalem
-- Do not run this SQL inside u966043993_finance_chits.

-- SSVM multi-tenant payment collection additions.
-- Run once in phpMyAdmin before using the complete payment workflow.

ALTER TABLE `tbl_scheme_payments`
    ADD COLUMN IF NOT EXISTS `transaction_ref` varchar(100) DEFAULT NULL AFTER `id`,
    ADD COLUMN IF NOT EXISTS `receipt_no` varchar(100) DEFAULT NULL AFTER `transaction_ref`,
    ADD COLUMN IF NOT EXISTS `payment_method_id` bigint(20) DEFAULT NULL AFTER `pay_method`,
    ADD COLUMN IF NOT EXISTS `payment_proof` varchar(255) DEFAULT NULL AFTER `payment_method_id`,
    ADD COLUMN IF NOT EXISTS `remarks` varchar(500) DEFAULT NULL AFTER `payment_proof`,
    ADD COLUMN IF NOT EXISTS `send_whatsapp` tinyint(1) NOT NULL DEFAULT 0 AFTER `remarks`,
    ADD COLUMN IF NOT EXISTS `whatsapp_status` varchar(30) DEFAULT NULL AFTER `send_whatsapp`,
    ADD COLUMN IF NOT EXISTS `whatsapp_response` longtext DEFAULT NULL AFTER `whatsapp_status`,
    ADD COLUMN IF NOT EXISTS `created_by` bigint(20) DEFAULT NULL AFTER `collection_user_id`,
    ADD COLUMN IF NOT EXISTS `created_by_name` varchar(190) DEFAULT NULL AFTER `created_by`,
    ADD COLUMN IF NOT EXISTS `collected_by` bigint(20) DEFAULT NULL AFTER `created_by_name`,
    ADD COLUMN IF NOT EXISTS `collected_by_name` varchar(190) DEFAULT NULL AFTER `collected_by`,
    ADD COLUMN IF NOT EXISTS `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD COLUMN IF NOT EXISTS `deleted_at` datetime DEFAULT NULL AFTER `status`,
    ADD COLUMN IF NOT EXISTS `deleted_by` bigint(20) DEFAULT NULL AFTER `deleted_at`;

-- Optional indexes were omitted for maximum Hostinger compatibility.

CREATE TABLE IF NOT EXISTS `tbl_notification_logs` (
    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` bigint(20) DEFAULT NULL,
    `branch_id` bigint(20) DEFAULT NULL,
    `module` varchar(100) DEFAULT NULL,
    `reference_id` bigint(20) DEFAULT NULL,
    `customer_id` bigint(20) DEFAULT NULL,
    `scheme_id` bigint(20) DEFAULT NULL,
    `scheme_detail_id` bigint(20) DEFAULT NULL,
    `notification_type` varchar(30) DEFAULT NULL,
    `mobile_number` varchar(30) DEFAULT NULL,
    `template_id` varchar(150) DEFAULT NULL,
    `message` text DEFAULT NULL,
    `payload` longtext DEFAULT NULL,
    `api_response` longtext DEFAULT NULL,
    `status` varchar(30) DEFAULT NULL,
    `error_message` text DEFAULT NULL,
    `sent_by` bigint(20) DEFAULT NULL,
    `sent_at` datetime DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notification_scope` (`business_id`, `branch_id`, `created_at`),
    KEY `idx_notification_reference` (`reference_id`, `notification_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permissions` (`module_name`, `permission_key`)
SELECT 'Payments', 'payments.view'
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE `permission_key` = 'payments.view'
);

INSERT INTO `permissions` (`module_name`, `permission_key`)
SELECT 'Payments', 'payments.create'
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE `permission_key` = 'payments.create'
);

INSERT INTO `permissions` (`module_name`, `permission_key`)
SELECT 'Payments', 'payments.delete'
WHERE NOT EXISTS (
    SELECT 1 FROM `permissions` WHERE `permission_key` = 'payments.delete'
);
