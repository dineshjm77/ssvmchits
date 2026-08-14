SSVM INVESTOR MODULE - EARLY RETURN / WITHDRAWAL

UPLOAD / REPLACE
----------------
Upload the complete admin/investors folder from this package.
Replace admin/includes/business-menu.php using the provided admin/business-menu.php.

DATABASE
--------
1. Existing installation: run admin/investors/early-return-install.sql once.
2. New installation: run admin/investors/install.sql, then early-return-install.sql.

RETURN CONCEPT
--------------
A. Full Early Closure
- Returns the complete remaining principal.
- Completed months are counted from the investment start date to the return date.
- Eligible return can be selected as:
  1. Principal Only
  2. Completed Monthly Returns
  3. Completed Monthly Returns + Completed Year Profit
  4. Completed Monthly Returns + Prorated Profit
- Returns already paid are deducted from eligible accrued returns.
- Penalty and other deductions are deducted.
- Future unpaid monthly, yearly and maturity payouts are cancelled.
- Investment status becomes Closed.

B. Partial Principal Withdrawal
- Returns only the entered principal amount.
- Partial withdrawal uses Principal Only to avoid duplicate interest settlement.
- Remaining principal is reduced.
- Future monthly interest, yearly profit share and maturity principal are recalculated using the remaining principal.
- Investment remains Active until the remaining principal becomes zero.

FINAL SETTLEMENT
----------------
Settlement Amount = Principal Return
                  + Unpaid Eligible Accrued Return
                  - Penalty Amount
                  - Other Deduction

Unpaid Eligible Accrued Return = Eligible Accrued Return - Returns Already Paid

EXAMPLE
-------
Investment Principal: 100000
Monthly Return: 2% = 2000
Return after 6 completed months
Policy: Completed Monthly + Prorated Profit
Monthly eligibility: 2000 x 6 = 12000
Prorated yearly profit: 100000 x 12% x 6/12 = 6000
Eligible accrued return: 18000
Already paid monthly returns: 12000
Unpaid eligible return: 6000
Penalty: 0
Final settlement: 100000 + 6000 = 106000

PAGES
-----
investment-return.php  - Create request, approve, pay, reject or cancel return
returns-report.php      - Return and withdrawal report
investment-view.php     - Updated investment view with return history
plans.php               - Minimum holding months and penalty configuration
investment-add.php      - Copies return policy from plan to investment
payout-update.php       - Keeps closed investments closed and includes return payments in total paid

PERMISSIONS
-----------
investments.return
investments.edit
investments.payout
investments.view
reports.investment_returns

Business administrators continue to have access through the existing admin bypass.
