SSVM BUSINESS FULL SIDEBAR + PERMISSIONS + THEME UPDATE
========================================================

What this package changes
-------------------------
- Replaces the Business Admin sidebar with all menu options supplied.
- Adds collapsible Reports, Business Settings, Users and Role Management menus.
- Hides each menu/page when the logged-in role lacks its permission.
- Adds automatic direct-URL permission enforcement through business-auth.php.
- Adds all permission labels to the role-permission matrix.
- Adds action-level checks for branch, user, role, permission and theme actions.
- Keeps Business Administrator access unrestricted.
- Adds dynamic sidebar typography and spacing controls to Theme Settings.

Files included
--------------
admin/includes/
- business-auth.php
- business-menu.php
- business-permission.php
- business-theme.php
- business-header.php
- business-sidebar.php

admin/settings/
- _bootstrap.php
- _styles.php
- index.php
- branches.php
- users.php
- roles.php
- role-permissions.php
- permissions.php
- theme.php
- full-sidebar-permissions-theme.sql

Installation order
------------------
1. Import admin/settings/full-sidebar-permissions-theme.sql.
2. Replace the included admin/includes files.
3. Replace the included admin/settings files.
4. Open Admin > Settings > Permissions and click Sync Defaults once.
5. Open each role and assign the required permissions.
6. Open Admin > Settings > Theme to adjust the sidebar sizes.

New dynamic sidebar controls
----------------------------
- Sidebar Menu Size
- Sidebar Submenu Size
- Sidebar Caption Size
- Sidebar Brand Size
- Sidebar Profile Size
- Sidebar Icon Size
- Sidebar Item Height
- Sidebar Item Gap
- Sidebar Item Horizontal Padding
- Sidebar Width
- Sidebar colours and active colours

Important page integration rule
-------------------------------
Every protected business page should begin with:

require_once __DIR__ . '/includes/business-auth.php';
business_login_check(true);

Pages inside a folder should use the correct relative path.
The updated business-auth.php automatically maps the current page to its
permission and blocks direct URL access.

The legacy filenames from the supplied sidebar are used as links:
booking_customer.php, customer.php, cibil_score.php, chit_schemes.php,
collection-history.php, pending-collection-list.php,
updated_chit_taken_info.php, a-payment-collect.php, tbl_pay.php,
bid_info_sms.php, call_report.php, telecaller_report.php,
collection_staff_report.php and the supplied report filenames.

When those page files are provided, their internal buttons and actions can
also be connected to the detailed create/edit/delete/export permissions.
