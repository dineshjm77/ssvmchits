SSVM SCHEME CUSTOMER ASSIGNMENT UPDATE
======================================

Updated flow
------------
1. Open Chit Schemes.
2. Click the person-plus action on a scheme.
3. Live-search customers by name, code, phone, Aadhar or city.
4. Select one or multiple customers.
5. Choose booking date and optional notes.
6. Click Confirm Selected Customers.
7. Confirmed customers appear on the Scheme View page.

Files added
-----------
admin/schemes/customers.php
admin/schemes/customer-search.php
admin/schemes/assign-customers.php
admin/schemes/remove-customer.php
admin/schemes/scheme-customer-assignment.sql

Files updated
-------------
admin/schemes/_bootstrap.php
admin/schemes/_styles.php
admin/schemes/index.php
admin/schemes/view.php

The latest compact dropdown _form.php is included unchanged.

Capacity rules
--------------
- Confirmed customers cannot exceed chit_schemes.member_limit.
- The scheme row is locked during confirmation to prevent double booking.
- Already confirmed customers are disabled in live-search results.
- A cancelled booking can be confirmed again.
- The same customer cannot be confirmed twice in the same scheme.
- Customers are restricted to the logged-in business and selected branch.

Permissions
-----------
schemes.assign_customers
schemes.remove_customers

Business administrators have full access automatically.
For other roles, enable the new permissions from Role Permissions.

Database
--------
The module uses the existing tbl_scheme_customer_bookings table.
It creates the table when missing and adds missing columns using SHOW COLUMNS.
It does not use INFORMATION_SCHEMA or stored procedures.

Optional manual SQL:
admin/schemes/scheme-customer-assignment.sql
