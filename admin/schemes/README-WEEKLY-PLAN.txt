SSVM BUSINESS CHIT SCHEME MODULE - WEEKLY PLAN UPDATE
=====================================================

New plan frequencies
--------------------
1. Monthly Plan
   - Enter Number of Months.
   - First term uses the selected Start Date.
   - Following terms use the corresponding date in each next month.

2. Weekly Plan
   - Enter Number of Weeks.
   - First term uses the selected Start Date.
   - Following terms are generated every 7 days.

Both frequencies support
------------------------
- Dynamic calculation
- Fixed manual term chart
- Payable amount
- Discount amount
- Payout amount
- Member limit
- Commission
- Daily and weekly marketing due values
- Branch-wise data isolation
- Role permissions
- Dynamic theme settings

Database
--------
The module automatically adds:

duration_weeks INT NOT NULL DEFAULT 0

It uses SHOW COLUMNS and normal ALTER TABLE statements. It does not use
INFORMATION_SCHEMA or stored procedures.

Optional manual migration:

admin/schemes/weekly-plan-update.sql

Run that SQL only once. It is not required when the module is allowed to
alter the table automatically.

Installation
------------
Replace the full folder:

ssvm/admin/schemes/

The package also keeps the previously corrected permission helpers and all
existing fixed/dynamic functionality.
