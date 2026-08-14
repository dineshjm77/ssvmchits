<?php
require_once __DIR__ . '/_bootstrap.php';

im_require_any($pdo, ['investments.return', 'investments.view', 'reports.investment_returns']);
im_require_tables($pdo);
im_require_return_extension($pdo);
[$businessId, $branchId] = im_scope();

$fromDate = trim((string)($_GET['from_date'] ?? date('Y-m-01')));
$toDate = trim((string)($_GET['to_date'] ?? date('Y-m-d')));
$status = trim((string)($_GET['status'] ?? ''));
$returnType = trim((string)($_GET['return_type'] ?? ''));
$search = trim((string)($_GET['search'] ?? ''));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
    $fromDate = date('Y-m-01');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
    $toDate = date('Y-m-d');
}

if ($fromDate > $toDate) {
    [$fromDate, $toDate] = [$toDate, $fromDate];
}

$where = [
    'r.business_id = ?',
    'r.branch_id = ?',
    'r.return_date BETWEEN ? AND ?',
];
$params = [$businessId, $branchId, $fromDate, $toDate];

if ($status !== '') {
    $where[] = 'r.status = ?';
    $params[] = $status;
}

if ($returnType !== '') {
    $where[] = 'r.return_type = ?';
    $params[] = $returnType;
}

if ($search !== '') {
    $where[] = '(
        r.return_no LIKE ?
        OR i.investment_no LIKE ?
        OR v.name LIKE ?
        OR v.phone LIKE ?
        OR p.plan_name LIKE ?
    )';
    $value = '%' . $search . '%';
    array_push($params, $value, $value, $value, $value, $value);
}

$statement = $pdo->prepare(
    "SELECT
        r.*,
        i.investment_no,
        i.status AS investment_status,
        v.investor_code,
        v.name AS investor_name,
        v.phone,
        p.plan_name
     FROM investment_returns r
     INNER JOIN investments i
        ON i.id = r.investment_id
       AND i.business_id = r.business_id
       AND i.branch_id = r.branch_id
     INNER JOIN investors v
        ON v.id = r.investor_id
       AND v.business_id = r.business_id
       AND v.branch_id = r.branch_id
     LEFT JOIN investment_plans p
        ON p.id = i.plan_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY r.return_date DESC, r.id DESC"
);
$statement->execute($params);
$rows = $statement->fetchAll(PDO::FETCH_ASSOC);

$totalPrincipal = 0.0;
$totalEligible = 0.0;
$totalDeductions = 0.0;
$totalSettlement = 0.0;
$totalPaid = 0.0;

foreach ($rows as $row) {
    $totalPrincipal += (float)$row['principal_return_amount'];
    $totalEligible += (float)$row['unpaid_eligible_return'];
    $totalDeductions += (float)$row['penalty_amount'] + (float)$row['other_deduction'];
    $totalSettlement += (float)$row['settlement_amount'];
    $totalPaid += (float)$row['paid_amount'];
}

$pageTitle = 'Investment Returns Report';
$pageHeading = 'Investment Returns Report';
include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>

    <main class="business-page-content investor-page">
        <section class="investor-heading">
            <div>
                <h1><i class="bi bi-arrow-left-right"></i> Investment Returns Report</h1>
                <p>Full closures, partial withdrawals, settlement amounts and payment status.</p>
            </div>

            <div class="investor-actions">
                <button type="button" onclick="window.print()" class="investor-button neutral">
                    <i class="bi bi-printer-fill"></i> Print
                </button>
                <button type="button" id="exportReturns" class="investor-button success">
                    <i class="bi bi-file-earmark-spreadsheet-fill"></i> Export
                </button>
                <a href="index.php" class="investor-button neutral">Investor Dashboard</a>
            </div>
        </section>

        <section class="investor-summary-grid">
            <article><span class="purple"><i class="bi bi-arrow-return-left"></i></span><div><small>Return Records</small><strong><?= number_format(count($rows)) ?></strong></div></article>
            <article><span class="blue"><i class="bi bi-wallet2"></i></span><div><small>Principal Returned</small><strong>₹<?= im_money($totalPrincipal) ?></strong></div></article>
            <article><span class="green"><i class="bi bi-cash-stack"></i></span><div><small>Settlement Value</small><strong>₹<?= im_money($totalSettlement) ?></strong></div></article>
            <article><span class="orange"><i class="bi bi-check-circle-fill"></i></span><div><small>Amount Paid</small><strong>₹<?= im_money($totalPaid) ?></strong></div></article>
        </section>

        <section class="investor-card report-filter-card">
            <div class="investor-card-header">
                <div><h2>Return Report Filters</h2><p>Filter using date, return type, status, investor or investment number.</p></div>
                <a href="returns-report.php" class="investor-button neutral"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>

            <form method="get" class="return-report-filters">
                <div class="investor-field"><label>From Date</label><input type="date" name="from_date" value="<?= im_h($fromDate) ?>"></div>
                <div class="investor-field"><label>To Date</label><input type="date" name="to_date" value="<?= im_h($toDate) ?>"></div>
                <div class="investor-field"><label>Return Type</label><select name="return_type"><option value="">All Types</option><option value="Full Closure" <?= $returnType === 'Full Closure' ? 'selected' : '' ?>>Full Closure</option><option value="Partial Withdrawal" <?= $returnType === 'Partial Withdrawal' ? 'selected' : '' ?>>Partial Withdrawal</option></select></div>
                <div class="investor-field"><label>Status</label><select name="status"><option value="">All Status</option><?php foreach(['Requested','Approved','Paid','Rejected','Cancelled'] as $item):?><option value="<?= im_h($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= im_h($item) ?></option><?php endforeach;?></select></div>
                <div class="investor-field"><label>Search</label><input type="search" name="search" value="<?= im_h($search) ?>" placeholder="Investor, phone, investment or return no"></div>
                <button class="investor-button primary"><i class="bi bi-search"></i> Filter</button>
            </form>
        </section>

        <section class="investor-card">
            <div class="investor-card-header">
                <div><h2>Return / Withdrawal List</h2><p><?= number_format(count($rows)) ?> records found.</p></div>
            </div>

            <div class="report-toolbar">
                <label>Show <select id="pageSize"><option>10</option><option>25</option><option selected>50</option><option>100</option></select> entries</label>
                <div>Search: <input id="tableSearch" type="search"></div>
            </div>

            <div class="investor-table-wrap">
                <table class="investor-table return-report-table" id="returnsTable">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Return No</th>
                        <th>Return Date</th>
                        <th>Investor</th>
                        <th>Investment</th>
                        <th>Type</th>
                        <th>Holding</th>
                        <th>Principal</th>
                        <th>Eligible Return</th>
                        <th>Deduction</th>
                        <th>Settlement</th>
                        <th>Paid</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($rows): ?>
                        <?php foreach ($rows as $index => $row): ?>
                            <tr>
                                <td class="serial"><?= $index + 1 ?></td>
                                <td><strong><?= im_h($row['return_no']) ?></strong><small><?= im_h($row['interest_policy']) ?></small></td>
                                <td><?= im_h(date('d-m-Y', strtotime($row['return_date']))) ?></td>
                                <td><strong><?= im_h($row['investor_name']) ?></strong><small><?= im_h($row['investor_code']) ?> · <?= im_h($row['phone']) ?></small></td>
                                <td><strong><?= im_h($row['investment_no']) ?></strong><small><?= im_h($row['plan_name'] ?: 'Custom Plan') ?></small></td>
                                <td><?= im_h($row['return_type']) ?></td>
                                <td><?= (int)$row['completed_months'] ?> Months</td>
                                <td>₹<?= im_money($row['principal_return_amount']) ?></td>
                                <td>₹<?= im_money($row['unpaid_eligible_return']) ?></td>
                                <td>₹<?= im_money((float)$row['penalty_amount'] + (float)$row['other_deduction']) ?></td>
                                <td><strong>₹<?= im_money($row['settlement_amount']) ?></strong></td>
                                <td>₹<?= im_money($row['paid_amount']) ?></td>
                                <td><span class="status-pill <?= im_h(im_status_class($row['status'])) ?>"><?= im_h($row['status']) ?></span></td>
                                <td><a href="investment-return.php?id=<?= (int)$row['investment_id'] ?>" class="table-action"><i class="bi bi-eye-fill"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="14" class="empty-cell">No investment return records match the selected filters.</td></tr>
                    <?php endif; ?>
                    </tbody>
                    <?php if ($rows): ?>
                        <tfoot>
                        <tr>
                            <th colspan="7">Total</th>
                            <th>₹<?= im_money($totalPrincipal) ?></th>
                            <th>₹<?= im_money($totalEligible) ?></th>
                            <th>₹<?= im_money($totalDeductions) ?></th>
                            <th>₹<?= im_money($totalSettlement) ?></th>
                            <th>₹<?= im_money($totalPaid) ?></th>
                            <th colspan="2"></th>
                        </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>

            <div class="report-pagination"><span id="pageInfo"></span><div><button id="previous">Previous</button><button id="next">Next</button></div></div>
        </section>
    </main>

    <?php include __DIR__ . '/styles.php'; ?>
    <style>
        .return-report-filters{display:grid;grid-template-columns:150px 150px 190px 170px minmax(240px,1fr) auto;gap:12px;align-items:end;padding:16px}.return-report-table{min-width:1550px}.return-report-table tfoot th{color:var(--heading);background:color-mix(in srgb,var(--page-bg) 80%,var(--card-bg));font-weight:800}@media(max-width:1200px){.return-report-filters{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:760px){.return-report-filters{grid-template-columns:1fr}}
    </style>
    <script>
    (function(){
        var rows=[].slice.call(document.querySelectorAll('#returnsTable tbody tr:not(:only-child)'));
        if(!rows.length){rows=[].slice.call(document.querySelectorAll('#returnsTable tbody tr')).filter(function(r){return !r.querySelector('.empty-cell');});}
        var page=1,size=50,search='';
        function filtered(){return rows.filter(function(row){return !search||row.textContent.toLowerCase().indexOf(search)!==-1;});}
        function render(){var data=filtered(),pages=Math.max(1,Math.ceil(data.length/size));page=Math.min(page,pages);rows.forEach(function(row){row.hidden=true;});var start=(page-1)*size;data.slice(start,start+size).forEach(function(row,index){row.hidden=false;var serial=row.querySelector('.serial');if(serial)serial.textContent=start+index+1;});document.getElementById('pageInfo').textContent=data.length?'Showing '+(start+1)+' to '+Math.min(start+size,data.length)+' of '+data.length+' entries':'Showing 0 to 0 of 0 entries';document.getElementById('previous').disabled=page<=1;document.getElementById('next').disabled=page>=pages;}
        document.getElementById('pageSize').onchange=function(e){size=parseInt(e.target.value,10);page=1;render();};
        document.getElementById('tableSearch').oninput=function(e){search=e.target.value.toLowerCase().trim();page=1;render();};
        document.getElementById('previous').onclick=function(){if(page>1){page--;render();}};
        document.getElementById('next').onclick=function(){var pages=Math.max(1,Math.ceil(filtered().length/size));if(page<pages){page++;render();}};
        document.getElementById('exportReturns').onclick=function(){var table=document.getElementById('returnsTable').cloneNode(true);table.querySelectorAll('tr[hidden]').forEach(function(row){row.hidden=false;});var blob=new Blob(['<html><head><meta charset="UTF-8"></head><body>'+table.outerHTML+'</body></html>'],{type:'application/vnd.ms-excel;charset=utf-8'});var url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download='investment_returns_<?= date('Ymd_His') ?>.xls';document.body.appendChild(link);link.click();link.remove();setTimeout(function(){URL.revokeObjectURL(url);},500);};
        render();
    })();
    </script>
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
