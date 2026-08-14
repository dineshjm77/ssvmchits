SSVM INVESTOR AND INVESTMENT MODULE

Upload the folder:
admin/investors/

Run once in phpMyAdmin:
admin/investors/install.sql

Main pages:
admin/investors/index.php
admin/investors/investors.php
admin/investors/plans.php
admin/investors/investment-add.php
admin/investors/investment-view.php

Reference concept included:
Principal: 1,00,000 / 2,00,000 / 3,00,000 / 5,00,000 / 10,00,000 / 20,00,000
Monthly interest: 2%
Minimum duration: 1 year
Yearly profit share: 12%
Total maturity value: Principal + 12 monthly returns + annual profit share

For Rs. 1,00,000:
Monthly return = Rs. 2,000
12 monthly returns = Rs. 24,000
Yearly profit share = Rs. 12,000
Total maturity value = Rs. 1,36,000

Payout workflow:
- Monthly Interest: generated every month
- Yearly Profit Share: generated on each anniversary
- Maturity Principal: generated on maturity date

Add the supplied menu-snippet.php markup to business-sidebar.php.

Suggested permissions:
investors.view
investors.create
investors.edit
investment_plans.view
investment_plans.create
investment_plans.edit
investments.view
investments.create
investments.edit
investments.payout
