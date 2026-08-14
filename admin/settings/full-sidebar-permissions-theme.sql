-- SSVM BUSINESS FULL SIDEBAR, PERMISSIONS AND THEME UPDATE
-- Import once in phpMyAdmin.
-- Existing records are preserved.

ALTER TABLE `tbl_ui_theme_settings`
    ADD COLUMN IF NOT EXISTS `sidebar_submenu_text_size` INT NOT NULL DEFAULT 10 AFTER `sidebar_text_size`,
    ADD COLUMN IF NOT EXISTS `sidebar_caption_size` INT NOT NULL DEFAULT 9 AFTER `sidebar_submenu_text_size`,
    ADD COLUMN IF NOT EXISTS `sidebar_brand_text_size` INT NOT NULL DEFAULT 15 AFTER `sidebar_caption_size`,
    ADD COLUMN IF NOT EXISTS `sidebar_profile_text_size` INT NOT NULL DEFAULT 11 AFTER `sidebar_brand_text_size`,
    ADD COLUMN IF NOT EXISTS `sidebar_icon_size` INT NOT NULL DEFAULT 15 AFTER `sidebar_profile_text_size`,
    ADD COLUMN IF NOT EXISTS `sidebar_item_height` INT NOT NULL DEFAULT 43 AFTER `sidebar_icon_size`,
    ADD COLUMN IF NOT EXISTS `sidebar_item_gap` INT NOT NULL DEFAULT 4 AFTER `sidebar_item_height`,
    ADD COLUMN IF NOT EXISTS `sidebar_menu_padding_x` INT NOT NULL DEFAULT 12 AFTER `sidebar_item_gap`;

-- Add every new permission key without duplicating existing rows.
INSERT INTO `permissions` (`module_name`, `permission_key`)
SELECT source.module_name, source.permission_key
FROM (
    SELECT 'Dashboard' module_name, 'dashboard.view' permission_key UNION ALL
    SELECT 'Booking Customers', 'booking_customers.view' UNION ALL
    SELECT 'Booking Customers', 'booking_customers.create' UNION ALL
    SELECT 'Booking Customers', 'booking_customers.edit' UNION ALL
    SELECT 'Booking Customers', 'booking_customers.delete' UNION ALL
    SELECT 'Booking Customers', 'booking_customers.confirm' UNION ALL
    SELECT 'Customers', 'customers.view' UNION ALL
    SELECT 'Customers', 'customers.create' UNION ALL
    SELECT 'Customers', 'customers.edit' UNION ALL
    SELECT 'Customers', 'customers.delete' UNION ALL
    SELECT 'Customers', 'customers.export' UNION ALL
    SELECT 'CIBIL Score', 'cibil.view' UNION ALL
    SELECT 'CIBIL Score', 'cibil.manage' UNION ALL
    SELECT 'Schemes', 'schemes.view' UNION ALL
    SELECT 'Schemes', 'schemes.create' UNION ALL
    SELECT 'Schemes', 'schemes.edit' UNION ALL
    SELECT 'Schemes', 'schemes.delete' UNION ALL
    SELECT 'Collections', 'collections.view' UNION ALL
    SELECT 'Collections', 'collections.create' UNION ALL
    SELECT 'Collections', 'collections.edit' UNION ALL
    SELECT 'Collections', 'collections.delete' UNION ALL
    SELECT 'Collections', 'collections.approve' UNION ALL
    SELECT 'Collections', 'collections.export' UNION ALL
    SELECT 'Pending Collections', 'pending_collections.view' UNION ALL
    SELECT 'Pending Collections', 'pending_collections.update' UNION ALL
    SELECT 'Pending Collections', 'pending_collections.export' UNION ALL
    SELECT 'Bidding', 'bidding.view' UNION ALL
    SELECT 'Bidding', 'bidding.manage' UNION ALL
    SELECT 'Bidding', 'bidding.payment' UNION ALL
    SELECT 'Bidding', 'bidding.settlement' UNION ALL
    SELECT 'Payments', 'payments.view' UNION ALL
    SELECT 'Payments', 'payments.create' UNION ALL
    SELECT 'Payments', 'payments.edit' UNION ALL
    SELECT 'Payments', 'payments.delete' UNION ALL
    SELECT 'Payment Options', 'payment_options.view' UNION ALL
    SELECT 'Payment Options', 'payment_options.manage' UNION ALL
    SELECT 'Bidding SMS', 'bidding_sms.view' UNION ALL
    SELECT 'Bidding SMS', 'bidding_sms.send' UNION ALL
    SELECT 'Call Reports', 'call_reports.view' UNION ALL
    SELECT 'Call Reports', 'call_reports.manage' UNION ALL
    SELECT 'Call Reports', 'call_reports.export' UNION ALL
    SELECT 'Telecaller Reports', 'telecaller_reports.view' UNION ALL
    SELECT 'Telecaller Reports', 'telecaller_reports.export' UNION ALL
    SELECT 'Collection Staff Reports', 'collection_staff_reports.view' UNION ALL
    SELECT 'Collection Staff Reports', 'collection_staff_reports.export' UNION ALL
    SELECT 'Reports', 'reports.view' UNION ALL
    SELECT 'Reports', 'reports.customers' UNION ALL
    SELECT 'Reports', 'reports.schemes' UNION ALL
    SELECT 'Reports', 'reports.scheme_chit' UNION ALL
    SELECT 'Reports', 'reports.pending' UNION ALL
    SELECT 'Reports', 'reports.full' UNION ALL
    SELECT 'Reports', 'reports.daily_payment' UNION ALL
    SELECT 'Reports', 'reports.calls' UNION ALL
    SELECT 'Reports', 'reports.settlement' UNION ALL
    SELECT 'Reports', 'reports.export' UNION ALL
    SELECT 'Users', 'users.view' UNION ALL
    SELECT 'Users', 'users.create' UNION ALL
    SELECT 'Users', 'users.edit' UNION ALL
    SELECT 'Users', 'users.status' UNION ALL
    SELECT 'Users', 'users.reset_password' UNION ALL
    SELECT 'Roles', 'roles.view' UNION ALL
    SELECT 'Roles', 'roles.create' UNION ALL
    SELECT 'Roles', 'roles.edit' UNION ALL
    SELECT 'Roles', 'roles.status' UNION ALL
    SELECT 'Roles', 'roles.manage_permissions' UNION ALL
    SELECT 'Branches', 'branches.view' UNION ALL
    SELECT 'Branches', 'branches.create' UNION ALL
    SELECT 'Branches', 'branches.edit' UNION ALL
    SELECT 'Branches', 'branches.status' UNION ALL
    SELECT 'Permissions', 'permissions.view' UNION ALL
    SELECT 'Permissions', 'permissions.sync' UNION ALL
    SELECT 'Settings', 'settings.manage' UNION ALL
    SELECT 'Settings', 'theme.manage' UNION ALL
    SELECT 'Backup', 'backup.manage' UNION ALL
    SELECT 'Scheme Messages', 'scheme_messages.view' UNION ALL
    SELECT 'Scheme Messages', 'scheme_messages.send' UNION ALL
    SELECT 'Auditor Log', 'auditor_log.view' UNION ALL
    SELECT 'Auditor Log', 'auditor_log.export'
) source
WHERE NOT EXISTS (
    SELECT 1
    FROM `permissions` existing
    WHERE existing.permission_key = source.permission_key
);

-- Give existing Business Administrator system roles all permissions.
-- This is optional because is_business_admin=1 already bypasses role checks.
INSERT INTO `role_permissions` (`role_id`, `permission_id`, `access_value`)
SELECT r.id, p.id, 1
FROM `roles` r
CROSS JOIN `permissions` p
WHERE r.is_system_role = 1
  AND LOWER(r.role_name) IN ('business admin', 'business administrator', 'admin')
  AND NOT EXISTS (
      SELECT 1
      FROM `role_permissions` rp
      WHERE rp.role_id = r.id
        AND rp.permission_id = p.id
  );

SELECT module_name, permission_key
FROM permissions
ORDER BY module_name, permission_key;
