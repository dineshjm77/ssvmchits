SSVM BUSINESS SETTINGS + ACCESS CONTROL MODULE
==============================================

Upload/replace
--------------
admin/settings/
admin/includes/business-permission.php
admin/includes/business-theme.php
admin/includes/business-sidebar.php

Pages
-----
/settings/index.php                 Settings dashboard
/settings/branches.php              Business branch creation and management
/settings/roles.php                 Role creation and status
/settings/role-permissions.php      Role permission matrix
/settings/permissions.php           Standard permission catalogue
/settings/users.php                 Users, role assignment and branch access
/settings/theme.php                 Business, branch and role themes

Access model
------------
Business Administrator:
- is_business_admin = 1
- can_access_all_branches = 1
- branch_id = NULL
- always has full access

All Branches Manager:
- is_business_admin = 0
- can_access_all_branches = 1
- branch_id = NULL
- role_id is required
- permissions are controlled by role_permissions

Specific Branch User:
- is_business_admin = 0
- can_access_all_branches = 0
- branch_id is required
- role_id is required
- can only use the assigned branch

Theme priority
--------------
1. Built-in default theme
2. Business-wide theme
3. Current branch theme
4. Current role theme

Permission enforcement
----------------------
The sidebar hides modules the role cannot view.
Every real module page must also enforce permission server-side.

Examples:

require_once __DIR__ . '/../includes/business-auth.php';
require_once __DIR__ . '/../includes/business-permission.php';
business_login_check(true);
business_require_permission($pdo, 'customers.view');

Create page:
business_require_permission($pdo, 'customers.create');

Edit page:
business_require_permission($pdo, 'customers.edit');

The helper business_enforce_current_route($pdo) can automatically enforce
basic view/create/edit/delete/export permissions based on the current file path.

Database
--------
The existing tables are used:
branches, roles, permissions, role_permissions, users,
tbl_ui_theme_settings, tbl_ui_role_themes.

Import settings-module.sql only if the theme tables or default permissions
are missing. The PHP module also synchronizes missing standard permission keys.

Important
---------
Branch creation still respects businesses.max_branch and the existing database
branch-limit trigger. Users, customers and schemes remain unlimited.
