SSVM BUSINESS ADMIN LOGIN + BRANCH STARTER
==========================================

Included structure
------------------
admin/
├── index.php
├── login.php
├── logout.php
├── select-branch.php
├── switch-branch.php
├── dashboard.php
├── README.txt
└── includes/
    ├── business-auth.php
    ├── business-theme.php
    ├── business-header.php
    ├── business-footer.php
    ├── business-sidebar.php
    ├── business-topbar.php
    └── business-permission.php

Installation
------------
Upload the complete admin folder into:

ssvm/admin/

Required common database file:

ssvm/includes/database.php

The database file must create a PDO variable named:

$pdo

Login URL
---------
/ssvm/admin/login.php

Login ID
--------
The login accepts any one of these values from the users table:

- username
- email
- mobile

Password
--------
The users.password column must contain a password_hash() value.

Example PHP password creation:

password_hash("Admin@123", PASSWORD_DEFAULT)

Business and branch flow
------------------------
1. Login uses the users table.
2. User must belong to an Active business.
3. User must be Active.
4. A NULL subscription_end_date is treated as Lifetime.
5. A branch user is automatically locked to users.branch_id.
6. A business admin or all-branch user can select any Active branch.
7. When a business has only one Active branch, it is selected automatically.
8. The selected branch is stored in:
   $_SESSION["business_branch_id"]
9. Dashboard data is filtered using both business_id and branch_id.
10. Business admins can switch branches from the topbar.

Recommended business admin record
---------------------------------
is_business_admin = 1
can_access_all_branches = 1
branch_id = NULL

Recommended branch user record
------------------------------
is_business_admin = 0
can_access_all_branches = 0
branch_id = the assigned branch ID

Theme support
-------------
The business pages read tbl_ui_theme_settings.

Theme lookup order:
1. Matching business_id + current branch_id
2. Matching business_id + NULL branch_id
3. Built-in default theme

This allows the same dynamic font, text size, colours, sidebar width,
topbar height, corner radius, compact mode and card shadow to continue
through the Business Admin module.

Security
--------
- password_verify()
- session_regenerate_id()
- CSRF tokens
- user status validation
- business status validation
- lifetime/limited subscription validation
- branch ownership validation
- fixed-branch user protection
- inactivity timeout
- prepared SQL statements
- activity logging

No new database migration is required.
