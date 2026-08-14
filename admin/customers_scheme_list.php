<?php
require_once __DIR__ . '/includes/business-auth.php';
$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) { require_once $permissionFile; }
business_login_check(true);
require_once __DIR__ . '/includes/report-common.php';
rp_require_reports($pdo);
$businessId = rp_business_id();
$branchId = rp_branch_id();
if ($businessId <= 0 || $branchId <= 0) { http_response_code(400); exit('Select a valid business branch first.'); }

$customerId = max(0, (int)($_GET['customer_id'] ?? 0));
$customers = rp_get_customers($pdo, $businessId, $branchId);
$rows = rp_schedule_rows($pdo, $businessId, $branchId, array('customer_id' => $customerId));
$reportRows = rp_aggregate_customer_rows($rows);
$totalPayable = array_sum(array_column($reportRows, 'actual_payable'));
$totalPaid = array_sum(array_column($reportRows, 'paid_amount'));
$totalBalance = array_sum(array_column($reportRows, 'balance_amount'));
$pageTitle = 'Customer Scheme List';
$pageHeading = 'Customer Scheme List';
include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>
<div class="business-main-shell">
<?php include __DIR__ . '/includes/business-topbar.php'; ?>
<main class="business-page-content">
<section class="rp-page-heading"><div><h1><i class="bi bi-people-fill"></i> Customer Scheme List</h1><p>Customer-wise payable, paid, balance and payment rating report.</p></div><div class="rp-heading-actions"><button class="rp-btn success" type="button" onclick="rpPrint_customerSchemeTable()"><i class="bi bi-printer-fill"></i> Print</button><button class="rp-btn primary" type="button" onclick="rpExport_customerSchemeTable()"><i class="bi bi-file-earmark-spreadsheet-fill"></i> Export Excel</button></div></section>
<section class="rp-summary-grid">
<article class="rp-summary-card"><span><i class="bi bi-people-fill"></i></span><div><small>Customers</small><strong><?= number_format(count($reportRows)) ?></strong></div></article>
<article class="rp-summary-card orange"><span><i class="bi bi-cash-stack"></i></span><div><small>Actual Payable</small><strong>₹<?= rp_money($totalPayable) ?></strong></div></article>
<article class="rp-summary-card green"><span><i class="bi bi-check-circle-fill"></i></span><div><small>Paid Amount</small><strong>₹<?= rp_money($totalPaid) ?></strong></div></article>
<article class="rp-summary-card red"><span><i class="bi bi-exclamation-circle-fill"></i></span><div><small>Balance Amount</small><strong>₹<?= rp_money($totalBalance) ?></strong></div></article>
</section>
<section class="rp-card rp-filter-card"><div class="rp-card-head"><div><h2>Customer Filter</h2><p>Select one customer or leave empty to show all customers.</p></div><a class="rp-btn" href="<?= rp_h(basename($_SERVER['PHP_SELF'])) ?>"><i class="bi bi-arrow-counterclockwise"></i> Reset</a></div><form method="get" class="rp-filter-grid"><div class="rp-field"><label>Customer</label><select name="customer_id" onchange="this.form.submit()"><option value="0">All Customers</option><?php foreach($customers as $customer): ?><option value="<?= (int)$customer['id'] ?>" <?= $customerId===(int)$customer['id']?'selected':'' ?>><?= rp_h($customer['name']) ?> - <?= rp_h($customer['phone']) ?></option><?php endforeach; ?></select></div></form></section>
<section class="rp-card"><div class="rp-card-head"><div><h2>Rating Guide</h2><p>Rating is calculated using the maximum overdue days.</p></div></div><div style="padding:14px"><?= rp_rating_guide() ?></div></section>
<section class="rp-card"><div class="rp-card-head"><div><h2>Customer Scheme Report</h2><p>Current business and selected branch records.</p></div></div><div class="rp-table-toolbar"><label>Show <select data-rp-size="customerSchemeTable"><option>10</option><option>25</option><option selected>50</option><option>100</option></select> entries</label><div>Search: <input type="search" data-rp-search="customerSchemeTable"></div></div><div class="rp-table-wrap"><table class="rp-table" id="customerSchemeTable"><thead><tr><th>S.No</th><th>Customer ID</th><th>Customer Name</th><th>Star</th><th>Phone 1</th><th>Phone 2</th><th>WhatsApp</th><th>Schemes</th><th>Actual Payable</th><th>Paid</th><th>Balance</th></tr></thead><tbody><?php if($reportRows): foreach($reportRows as $index=>$row): ?><tr data-report-row><td data-rp-serial><?= $index+1 ?></td><td><?= rp_h($row['customer_code']) ?></td><td><strong><?= rp_h($row['customer_name']) ?></strong></td><td><?= rp_stars((int)$row['star_rating']) ?></td><td><?= rp_h($row['customer_phone']) ?></td><td><?= rp_h($row['customer_phone2']) ?></td><td><?= rp_h($row['customer_whatsapp']) ?></td><td><?= number_format((int)$row['scheme_count']) ?></td><td>₹<?= rp_money($row['actual_payable']) ?></td><td class="rp-money-success">₹<?= rp_money($row['paid_amount']) ?></td><td class="rp-money-danger">₹<?= rp_money($row['balance_amount']) ?></td></tr><?php endforeach; else: ?><tr><td colspan="11" class="rp-empty">No customer scheme records found.</td></tr><?php endif; ?></tbody><tfoot><tr><th colspan="8">Total</th><th>₹<?= rp_money($totalPayable) ?></th><th>₹<?= rp_money($totalPaid) ?></th><th>₹<?= rp_money($totalBalance) ?></th></tr></tfoot></table></div><div class="rp-pagination"><span data-rp-info="customerSchemeTable"></span><div><button data-rp-prev="customerSchemeTable">Previous</button><button data-rp-next="customerSchemeTable">Next</button></div></div></section>
</main><?= rp_print_css() ?><?= rp_table_script('customerSchemeTable','Customer Scheme List') ?><?php include __DIR__ . '/includes/business-footer.php'; ?>
