-- SSVM Platform Settings module
-- Import manually only when automatic table creation is disabled.

CREATE TABLE IF NOT EXISTS `platform_settings` (
  `id` tinyint unsigned NOT NULL DEFAULT 1,
  `platform_name` varchar(150) NOT NULL DEFAULT 'Sriramajayam',
  `short_name` varchar(50) NOT NULL DEFAULT 'SSVM',
  `support_email` varchar(150) DEFAULT NULL,
  `support_phone` varchar(30) DEFAULT NULL,
  `office_address` text DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `favicon` varchar(255) DEFAULT NULL,
  `primary_color` varchar(20) NOT NULL DEFAULT '#1769F6',
  `sidebar_start` varchar(20) NOT NULL DEFAULT '#031B42',
  `sidebar_end` varchar(20) NOT NULL DEFAULT '#074E91',
  `currency_code` varchar(10) NOT NULL DEFAULT 'INR',
  `currency_symbol` varchar(10) NOT NULL DEFAULT '₹',
  `timezone` varchar(100) NOT NULL DEFAULT 'Asia/Kolkata',
  `date_format` varchar(30) NOT NULL DEFAULT 'd-m-Y',
  `default_subscription_plan` varchar(50) NOT NULL DEFAULT 'Standard',
  `default_max_branch` int NOT NULL DEFAULT 1,
  `default_max_users` int NOT NULL DEFAULT 5,
  `default_max_customers` int NOT NULL DEFAULT 1000,
  `default_max_schemes` int NOT NULL DEFAULT 100,
  `allow_business_registration` tinyint(1) NOT NULL DEFAULT 0,
  `maintenance_mode` tinyint(1) NOT NULL DEFAULT 0,
  `session_timeout_minutes` int NOT NULL DEFAULT 120,
  `login_footer_text` varchar(255) DEFAULT '© Sriramajayam. All Rights Reserved.',
  `updated_by` bigint DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `platform_settings` (`id`)
VALUES (1)
ON DUPLICATE KEY UPDATE `id` = VALUES(`id`);
