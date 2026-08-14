SSVM PLATFORM BUSINESSES MODULE
================================

Included files
--------------
platform/businesses/_bootstrap.php
platform/businesses/_form.php
platform/businesses/_styles.php
platform/businesses/index.php
platform/businesses/add.php
platform/businesses/edit.php
platform/businesses/view.php
platform/businesses/status.php
platform/businesses/README.txt
platform/uploads/businesses/index.php

Installation
------------
1. Upload the "platform/businesses" folder into:
   ssvm/platform/businesses/

2. Upload the "platform/uploads/businesses" folder into:
   ssvm/platform/uploads/businesses/

3. Confirm the following existing files are available:
   ssvm/includes/database.php
   ssvm/platform/includes/platform-auth.php
   ssvm/platform/includes/platform-theme.php
   ssvm/platform/includes/platform-header.php
   ssvm/platform/includes/platform-sidebar.php
   ssvm/platform/includes/platform-topbar.php
   ssvm/platform/includes/platform-footer.php

4. Open:
   /ssvm/platform/businesses/

What this module does
---------------------
- Business dashboard counters
- Search and filters
- Pagination
- Add business
- Optional first Business Admin creation
- Edit business
- View business details
- Activate/deactivate business
- Business logo upload
- Subscription dates and limits
- Branch, user, customer and scheme counts
- Recent branches and users
- Activity logging
- CSRF protection
- Prepared SQL queries
- Fully responsive dynamic theme support

Database tables used
--------------------
businesses
business_settings
branches
users
roles
customers
chit_schemes
activity_logs

Important notes
---------------
- This module uses the new multi-tenant tables, not the legacy tbl_* tables.
- Hard deletion is intentionally not included. Deactivate a business instead,
  so historical records remain safe.
- The uploads/businesses directory must be writable by PHP. Normally 755 is
  enough; use 775 only when your hosting environment requires it.
- Creating the first administrator inserts a Business Admin role and a user
  with is_business_admin=1 and can_access_all_branches=1.
- The next recommended flow is the platform/branches module.


LIFETIME SUBSCRIPTION UPDATE
----------------------------
- Subscription validity now supports Limited Time and Lifetime.
- Limited Time requires an end date.
- Lifetime clears subscription_end_date and stores it as NULL.
- No database migration is required because businesses.subscription_end_date already allows NULL.
- Business list, filter, status badge and detail page display Lifetime correctly.
