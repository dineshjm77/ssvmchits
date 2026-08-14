SSVM BUSINESS CUSTOMER MODULE
=============================

Included structure
------------------
admin/customers/
├── index.php
├── add.php
├── edit.php
├── view.php
├── status.php
├── _bootstrap.php
├── _form.php
├── _styles.php
├── customer-module.sql
└── README.txt

admin/uploads/customers/
└── index.php

Installation
------------
1. Upload the "customers" folder into:

   ssvm/admin/customers/

2. Upload the uploads folder into:

   ssvm/admin/uploads/customers/

3. Open:

   /ssvm/admin/customers/

Database
--------
The module automatically:

- creates the customers table when it does not exist
- checks existing columns with SHOW COLUMNS
- adds missing columns with ALTER TABLE
- adds useful non-unique indexes

It does not use INFORMATION_SCHEMA or stored procedures.

The optional customer-module.sql file is included for fresh installations.

Business and branch scope
-------------------------
Every query is filtered using:

business_id = logged-in business
branch_id   = currently selected branch

A customer created in one branch does not appear in another branch.

Duplicate logic
---------------
Allowed:
- same phone number + different customer name

Blocked:
- same branch + same customer name + same phone number

This supports family members who share one mobile number.

Fields included
---------------
- Customer name
- Father name
- Husband name
- Introducer name
- Introducer phone 1 and 2
- Aadhar number
- Primary and secondary phone
- WhatsApp number
- Email
- Address
- City, state and pincode
- Photo proof
- Aadhar proof
- Other proof
- Google Maps link
- Status
- Relation flag
- Late-payment flag
- Joined date
- Notes

Documents
---------
Allowed:
JPG, JPEG, PNG, WEBP and PDF

Maximum:
5 MB per document

Uploaded documents are separated by business and branch:

admin/uploads/customers/{business_id}/{branch_id}/

Permissions
-----------
customers.view
customers.create
customers.edit
customers.status

Business administrators continue to have full access.

The module attempts to add missing customer permissions to the permission
catalogue. You can also sync defaults from:

Admin > Settings > Permission Catalogue

Dynamic theme
-------------
The customer list, summary cards, filters, forms, table, buttons, headings,
paragraphs and details page use the saved Business Theme values.

Required existing files
-----------------------
admin/includes/business-auth.php
admin/includes/business-permission.php
admin/includes/business-header.php
admin/includes/business-sidebar.php
admin/includes/business-topbar.php
admin/includes/business-footer.php
