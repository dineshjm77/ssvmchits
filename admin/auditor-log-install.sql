-- SSVM Business Auditor Log
-- Run once in phpMyAdmin when automatic table creation is not permitted.

CREATE TABLE IF NOT EXISTS `business_audit_logs` (
    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `business_id` bigint(20) UNSIGNED NOT NULL,
    `branch_id` bigint(20) UNSIGNED DEFAULT NULL,
    `user_id` bigint(20) UNSIGNED DEFAULT NULL,
    `user_name` varchar(190) DEFAULT NULL,
    `user_role` varchar(190) DEFAULT NULL,
    `action` varchar(60) NOT NULL,
    `module` varchar(120) NOT NULL,
    `entity_type` varchar(120) DEFAULT NULL,
    `entity_id` varchar(190) DEFAULT NULL,
    `description` text DEFAULT NULL,
    `old_values` longtext DEFAULT NULL,
    `new_values` longtext DEFAULT NULL,
    `metadata` longtext DEFAULT NULL,
    `ip_address` varchar(64) DEFAULT NULL,
    `user_agent` varchar(500) DEFAULT NULL,
    `request_method` varchar(20) DEFAULT NULL,
    `request_uri` varchar(1000) DEFAULT NULL,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_bal_business_branch_date`
        (`business_id`, `branch_id`, `created_at`),
    KEY `idx_bal_business_user`
        (`business_id`, `user_id`, `created_at`),
    KEY `idx_bal_business_action`
        (`business_id`, `action`, `created_at`),
    KEY `idx_bal_business_module`
        (`business_id`, `module`, `created_at`),
    KEY `idx_bal_entity`
        (`business_id`, `entity_type`, `entity_id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
