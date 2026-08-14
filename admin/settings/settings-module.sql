-- Business Settings / Roles / Permissions / Theme module
-- Existing core tables are used. This script safely creates optional theme tables
-- and inserts the standard permission catalogue when keys are missing.

CREATE TABLE IF NOT EXISTS `tbl_ui_theme_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `business_id` bigint DEFAULT NULL,
  `branch_id` bigint DEFAULT NULL,
  `theme_name` varchar(100) NOT NULL DEFAULT 'Chits Blue',
  `font_family` varchar(50) NOT NULL DEFAULT 'Inter',
  `base_font_size` int NOT NULL DEFAULT 13,
  `sidebar_width` int NOT NULL DEFAULT 250,
  `topbar_height` int NOT NULL DEFAULT 74,
  `sidebar_bg` varchar(20) NOT NULL DEFAULT '#06366D',
  `sidebar_bg_2` varchar(20) NOT NULL DEFAULT '#07508F',
  `sidebar_text` varchar(20) NOT NULL DEFAULT '#D7E7FB',
  `sidebar_active` varchar(20) NOT NULL DEFAULT '#1677FF',
  `sidebar_active_text` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `topbar_bg` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `page_bg` varchar(20) NOT NULL DEFAULT '#F4F7FB',
  `card_bg` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `heading_color` varchar(20) NOT NULL DEFAULT '#14213D',
  `text_color` varchar(20) NOT NULL DEFAULT '#1F2A44',
  `secondary_text` varchar(20) NOT NULL DEFAULT '#667085',
  `muted_text` varchar(20) NOT NULL DEFAULT '#98A2B3',
  `primary_color` varchar(20) NOT NULL DEFAULT '#1677FF',
  `success_color` varchar(20) NOT NULL DEFAULT '#12B76A',
  `danger_color` varchar(20) NOT NULL DEFAULT '#F04438',
  `warning_color` varchar(20) NOT NULL DEFAULT '#F79009',
  `border_color` varchar(20) NOT NULL DEFAULT '#DDE5F0',
  `input_bg` varchar(20) NOT NULL DEFAULT '#FFFFFF',
  `input_text` varchar(20) NOT NULL DEFAULT '#1F2A44',
  `input_border` varchar(20) NOT NULL DEFAULT '#D5DEEB',
  `input_focus` varchar(20) NOT NULL DEFAULT '#1677FF',
  `input_radius` int NOT NULL DEFAULT 8,
  `card_radius` int NOT NULL DEFAULT 12,
  `button_radius` int NOT NULL DEFAULT 8,
  `card_shadow` varchar(20) NOT NULL DEFAULT 'soft',
  `sidebar_style` varchar(20) NOT NULL DEFAULT 'gradient',
  `compact_mode` tinyint(1) NOT NULL DEFAULT 0,
  `show_top_search` tinyint(1) NOT NULL DEFAULT 1,
  `show_quick_actions` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` int NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_business_branch_theme` (`business_id`,`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_ui_role_themes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `business_id` bigint DEFAULT NULL,
  `role_id` int NOT NULL,
  `settings_json` longtext DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` int NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_business_role_theme` (`business_id`,`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Standard permissions
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Dashboard','dashboard.view' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='dashboard.view');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Customers','customers.view' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='customers.view');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Customers','customers.create' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='customers.create');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Customers','customers.edit' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='customers.edit');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Customers','customers.delete' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='customers.delete');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Customers','customers.export' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='customers.export');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Schemes','schemes.view' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='schemes.view');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Schemes','schemes.create' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='schemes.create');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Schemes','schemes.edit' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='schemes.edit');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Schemes','schemes.delete' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='schemes.delete');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Bookings','bookings.view' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='bookings.view');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Bookings','bookings.create' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='bookings.create');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Bookings','bookings.edit' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='bookings.edit');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Bookings','bookings.cancel' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='bookings.cancel');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Bookings','bookings.confirm' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='bookings.confirm');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Collections','collections.view' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='collections.view');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Collections','collections.create' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='collections.create');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Collections','collections.edit' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='collections.edit');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Collections','collections.delete' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='collections.delete');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Collections','collections.approve' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='collections.approve');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Collections','collections.export' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='collections.export');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Reports','reports.view' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='reports.view');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Reports','reports.export' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='reports.export');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Users','users.view' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='users.view');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Users','users.create' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='users.create');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Users','users.edit' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='users.edit');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Users','users.status' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='users.status');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Users','users.reset_password' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='users.reset_password');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Branches','branches.view' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='branches.view');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Branches','branches.create' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='branches.create');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Branches','branches.edit' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='branches.edit');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Branches','branches.status' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='branches.status');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Settings','settings.manage' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='settings.manage');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Settings','roles.manage' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='roles.manage');
INSERT INTO `permissions` (`module_name`,`permission_key`) SELECT 'Settings','theme.manage' WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `permission_key`='theme.manage');
