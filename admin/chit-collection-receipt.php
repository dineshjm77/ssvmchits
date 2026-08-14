<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/includes/business-auth.php';
require_once __DIR__ . '/includes/payment-collection-engine.php';

business_login_check(true);
pce_require($pdo, 'payments.view');

$businessId = pce_business_id();
$branchId = pce_branch_id();
$paymentId = max(0, (int)($_GET['id'] ?? ($_GET['payment_id'] ?? 0)));

if ($paymentId <= 0) {
    http_response_code(400);
    exit('Invalid payment receipt.');
}

$columns = pce_columns($pdo, 'tbl_scheme_payments');
$transactionSelect = isset($columns['transaction_ref'])
    ? "COALESCE(p.transaction_ref, '') AS transaction_ref,"
    : "'' AS transaction_ref,";
$remarksSelect = isset($columns['remarks'])
    ? "COALESCE(p.remarks, '') AS remarks,"
    : "'' AS remarks,";

$statement = $pdo->prepare("
    SELECT
        p.*,
        {$transactionSelect}
        {$remarksSelect}
        c.name AS customer_name,
        c.customer_code,
        COALESCE(NULLIF(c.phone,''), NULLIF(c.mobile,''), NULLIF(c.whatsapp,''), '') AS customer_phone,
        s.scheme_name,
        s.scheme_code,
        s.scheme_amount,
        s.member_limit,
        t.term_no,
        t.term_date,
        COALESCE(t.payable_amount, s.per_term_amount, 0) AS term_payable
    FROM tbl_scheme_payments p
    INNER JOIN customers c
        ON c.id = p.customer_id
       AND c.business_id = p.business_id
       AND c.branch_id = p.branch_id
    INNER JOIN chit_schemes s
        ON s.id = p.tbl_scheme_id
       AND s.business_id = p.business_id
       AND s.branch_id = p.branch_id
    LEFT JOIN chit_scheme_terms t
        ON t.id = NULLIF(p.scheme_id, 0)
       AND t.business_id = p.business_id
       AND t.branch_id = p.branch_id
    WHERE p.id = ?
      AND p.business_id = ?
      AND p.branch_id = ?
      AND " . pce_payment_active_sql('p') . "
    LIMIT 1
");
$statement->execute(array($paymentId, $businessId, $branchId));
$payment = $statement->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    http_response_code(404);
    exit('Payment receipt was not found.');
}

$where = array('p.business_id = ?', 'p.branch_id = ?');
$params = array($businessId, $branchId);

if (
    isset($columns['transaction_ref']) &&
    trim((string)$payment['transaction_ref']) !== ''
) {
    $where[] = 'p.transaction_ref = ?';
    $params[] = (string)$payment['transaction_ref'];
} elseif (!empty($payment['collection_time'])) {
    $where[] = 'p.customer_id = ?';
    $where[] = 'p.tbl_scheme_id = ?';
    $where[] = 'p.collection_time = ?';
    $params[] = (int)$payment['customer_id'];
    $params[] = (int)$payment['tbl_scheme_id'];
    $params[] = (string)$payment['collection_time'];
} else {
    $where[] = 'p.id = ?';
    $params[] = $paymentId;
}
$where[] = pce_payment_active_sql('p');

$rowsStatement = $pdo->prepare("
    SELECT p.*
    FROM tbl_scheme_payments p
    WHERE " . implode(' AND ', $where) . "
    ORDER BY p.id ASC
");
$rowsStatement->execute($params);
$rows = $rowsStatement->fetchAll(PDO::FETCH_ASSOC);

$cashReceived = 0.0;
$advanceAdjusted = 0.0;
$advanceDeposit = 0.0;

foreach ($rows as $row) {
    if ((int)($row['is_advance'] ?? 0) === 1) {
        if ((int)($row['scheme_id'] ?? 0) === 0) {
            $advanceDeposit += (float)$row['amount'];
        } else {
            $advanceAdjusted += (float)$row['amount'];
        }
    } else {
        $cashReceived += (float)$row['amount'];
    }
}

$termId = (int)($payment['scheme_id'] ?? 0);
$scheduled = max((float)($payment['term_payable'] ?? 0), 0);
$termPaid = 0.0;

if ($termId > 0) {
    $totals = pce_term_totals(
        $pdo,
        $businessId,
        $branchId,
        (int)$payment['customer_id'],
        (int)$payment['tbl_scheme_id'],
        $termId
    );
    $termPaid = (float)$totals['cash_paid'] + (float)$totals['advance_applied'];
}

$balance = max($scheduled - $termPaid, 0);
$availableAdvance = pce_available_advance(
    $pdo,
    $businessId,
    $branchId,
    (int)$payment['customer_id'],
    (int)$payment['tbl_scheme_id']
);

$business = array(
    'name' => 'SSVM CHITS AND FINANCE PVT. LTD.',
    'address' => '',
    'mobile' => '',
    'website' => '',
    'logo' => ''
);

try {
    if (pce_table_exists($pdo, 'businesses')) {
        $columns = pce_columns($pdo, 'businesses');
        $wanted = array(
            'business_name', 'name', 'display_name', 'legal_name',
            'address', 'address_line1', 'address_line2', 'city', 'district',
            'state', 'pincode', 'phone', 'mobile', 'alternate_phone',
            'alternate_mobile', 'website', 'logo', 'logo_path', 'business_logo'
        );
        $select = array('id');
        foreach ($wanted as $column) {
            if (isset($columns[$column])) {
                $select[] = '`' . $column . '`';
            }
        }

        $statement = $pdo->prepare(
            'SELECT ' . implode(',', array_unique($select)) .
            ' FROM businesses WHERE id = ? LIMIT 1'
        );
        $statement->execute(array($businessId));
        $row = $statement->fetch(PDO::FETCH_ASSOC) ?: array();

        foreach (array('business_name', 'display_name', 'name', 'legal_name') as $column) {
            if (trim((string)($row[$column] ?? '')) !== '') {
                $business['name'] = trim((string)$row[$column]);
                break;
            }
        }

        $addressParts = array();
        foreach (array('address', 'address_line1', 'address_line2', 'city', 'district', 'state', 'pincode') as $column) {
            if (trim((string)($row[$column] ?? '')) !== '') {
                $addressParts[] = trim((string)$row[$column]);
            }
        }
        $business['address'] = implode(', ', array_unique($addressParts));
        $business['mobile'] = trim((string)($row['phone'] ?? $row['mobile'] ?? ''));
        $business['website'] = trim((string)($row['website'] ?? ''));

        foreach (array('logo', 'logo_path', 'business_logo') as $column) {
            if (trim((string)($row[$column] ?? '')) !== '') {
                $business['logo'] = trim((string)$row[$column]);
                break;
            }
        }
    }

    if (pce_table_exists($pdo, 'branches')) {
        $columns = pce_columns($pdo, 'branches');
        $wanted = array(
            'address', 'address_line1', 'address_line2', 'city', 'district',
            'state', 'pincode', 'phone', 'mobile'
        );
        $select = array('id');
        foreach ($wanted as $column) {
            if (isset($columns[$column])) {
                $select[] = '`' . $column . '`';
            }
        }

        $statement = $pdo->prepare(
            'SELECT ' . implode(',', array_unique($select)) .
            ' FROM branches WHERE id = ? AND business_id = ? LIMIT 1'
        );
        $statement->execute(array($branchId, $businessId));
        $row = $statement->fetch(PDO::FETCH_ASSOC) ?: array();

        if ($business['address'] === '') {
            $addressParts = array();
            foreach (array('address', 'address_line1', 'address_line2', 'city', 'district', 'state', 'pincode') as $column) {
                if (trim((string)($row[$column] ?? '')) !== '') {
                    $addressParts[] = trim((string)$row[$column]);
                }
            }
            $business['address'] = implode(', ', array_unique($addressParts));
        }
        if ($business['mobile'] === '') {
            $business['mobile'] = trim((string)($row['phone'] ?? $row['mobile'] ?? ''));
        }
    }

    if (pce_table_exists($pdo, 'business_profile_settings')) {
        $profileColumns = pce_columns($pdo, 'business_profile_settings');
        $wanted = array(
            'legal_name', 'business_display_name', 'address', 'address_line2',
            'city', 'district', 'state', 'pincode', 'primary_mobile',
            'alternate_mobile', 'whatsapp', 'website', 'logo_path'
        );
        $select = array();
        foreach ($wanted as $column) {
            if (isset($profileColumns[$column])) {
                $select[] = '`' . $column . '`';
            }
        }
        if ($select) {
            $profileStatement = $pdo->prepare(
                'SELECT ' . implode(',', $select) .
                ' FROM business_profile_settings WHERE business_id = ? LIMIT 1'
            );
            $profileStatement->execute(array($businessId));
            $profile = $profileStatement->fetch(PDO::FETCH_ASSOC) ?: array();

            foreach (array('legal_name', 'business_display_name') as $column) {
                if (trim((string)($profile[$column] ?? '')) !== '') {
                    $business['name'] = trim((string)$profile[$column]);
                    break;
                }
            }

            $profileAddress = array();
            foreach (array('address', 'address_line2', 'city', 'district', 'state', 'pincode') as $column) {
                if (trim((string)($profile[$column] ?? '')) !== '') {
                    $profileAddress[] = trim((string)$profile[$column]);
                }
            }
            if ($profileAddress) {
                $business['address'] = implode(', ', array_unique($profileAddress));
            }

            if (trim((string)($profile['primary_mobile'] ?? '')) !== '') {
                $business['mobile'] = trim((string)$profile['primary_mobile']);
            } elseif (trim((string)($profile['whatsapp'] ?? '')) !== '') {
                $business['mobile'] = trim((string)$profile['whatsapp']);
            }
            if (trim((string)($profile['website'] ?? '')) !== '') {
                $business['website'] = trim((string)$profile['website']);
            }
            if (trim((string)($profile['logo_path'] ?? '')) !== '') {
                $business['logo'] = trim((string)$profile['logo_path']);
            }
        }
    }
} catch (Throwable $exception) {
    // Receipt keeps the best business details already loaded.
}

$logoUrl = trim((string)$business['logo']);
if (
    $logoUrl !== '' &&
    !preg_match('#^(?:https?:)?//#i', $logoUrl) &&
    stripos($logoUrl, 'data:') !== 0
) {
    $logoUrl = '../' . ltrim($logoUrl, '/');
}

$receiptNo = trim((string)($payment['transaction_ref'] ?? ''));
if (trim((string)($payment['receipt_no'] ?? '')) !== '') {
    $receiptNo = trim((string)$payment['receipt_no']);
}
if ($receiptNo === '') {
    $receiptNo = 'REC-' . str_pad((string)$paymentId, 8, '0', STR_PAD_LEFT);
}

$collectorName = trim((string)($payment['collected_by_name'] ?? ''));
if ($collectorName === '') {
    $collectorName = trim((string)($payment['created_by_name'] ?? ''));
}
if ($collectorName === '') {
    $collectorName = trim((string)($payment['collection_user_id'] ?? ''));
}
$paymentMethod = ucwords(str_replace(array('_', '-'), ' ', trim((string)($payment['pay_method'] ?? ''))));
$transactionReceived = $cashReceived + $advanceDeposit;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Collection Receipt <?= pce_h($receiptNo) ?></title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:24px;background:#eef1f5;color:#172033;font-family:Arial,sans-serif}.receipt{width:100%;max-width:760px;margin:auto;background:#fff;border:1px solid #d7dce5;box-shadow:0 15px 45px rgba(20,30,55,.12)}.head{display:flex;align-items:center;gap:15px;padding:20px;border-bottom:3px solid #251c75}.logo{width:70px;height:70px;object-fit:contain;border:1px solid #ddd;border-radius:10px}.head h1{margin:0;font-size:20px}.head p{margin:5px 0 0;color:#667085;font-size:12px;line-height:1.5}.title{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 20px;background:#f7f7fb;border-bottom:1px solid #ddd}.title h2{margin:0;font-size:16px}.receipt-number{font-size:12px;font-weight:700;text-align:right}.section{padding:18px 20px}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 20px}.item{padding-bottom:9px;border-bottom:1px dashed #d8dce4}.item small,.item strong{display:block}.item small{color:#667085;font-size:10px;text-transform:uppercase;letter-spacing:.04em}.item strong{margin-top:5px;font-size:13px}.amounts{width:100%;margin-top:16px;border-collapse:collapse;page-break-inside:avoid}.amounts th,.amounts td{padding:10px;border:1px solid #d8dce4;font-size:12px;text-align:left}.amounts th{background:#f1f3f8}.amounts th:last-child,.amounts td:last-child{text-align:right;width:34%}.total td{font-size:14px;font-weight:800;background:#eef7f1;border-top:2px solid #198754}.remarks{margin:16px 0 0;padding:10px 12px;background:#f7f7fb;border-left:3px solid #251c75;font-size:12px}.footer{display:flex;justify-content:space-between;gap:20px;padding:28px 20px 20px;border-top:1px solid #ddd;font-size:11px;color:#667085}.signature{min-width:160px;text-align:center;border-top:1px solid #667085;padding-top:6px;margin-top:18px}.actions{max-width:760px;margin:14px auto;display:flex;justify-content:center;gap:8px}.actions button,.actions a{padding:10px 14px;border:0;border-radius:7px;color:#fff;background:#251c75;text-decoration:none;cursor:pointer;font-weight:700}.actions a{background:#475467}@media(max-width:600px){body{padding:8px}.grid{grid-template-columns:1fr}.head{align-items:flex-start}.footer{flex-direction:column}}@page{size:A4;margin:10mm}@media print{body{padding:0;background:#fff;-webkit-print-color-adjust:exact;print-color-adjust:exact}.receipt{max-width:none;border:1px solid #777;box-shadow:none;page-break-inside:avoid}.actions{display:none}}
    </style>
</head>
<body>
<div class="receipt">
    <div class="head">
        <?php if ($logoUrl !== ''): ?>
            <img class="logo" src="<?= pce_h($logoUrl) ?>" alt="Business Logo">
        <?php endif; ?>
        <div>
            <h1><?= pce_h($business['name']) ?></h1>
            <?php if ($business['address'] !== ''): ?><p><?= pce_h($business['address']) ?></p><?php endif; ?>
            <p><?= pce_h($business['mobile']) ?><?= $business['website'] !== '' ? ' | ' . pce_h($business['website']) : '' ?></p>
        </div>
    </div>

    <div class="title">
        <h2>CHIT COLLECTION RECEIPT</h2>
        <div class="receipt-number">Receipt No.<br><?= pce_h($receiptNo) ?></div>
    </div>

    <div class="section">
        <div class="grid">
            <div class="item"><small>Customer</small><strong><?= pce_h($payment['customer_name']) ?></strong></div>
            <div class="item"><small>Customer Code</small><strong><?= pce_h($payment['customer_code']) ?></strong></div>
            <div class="item"><small>Phone</small><strong><?= pce_h($payment['customer_phone']) ?></strong></div>
            <div class="item"><small>Scheme</small><strong><?= pce_h($payment['scheme_name']) ?></strong></div>
            <div class="item"><small>Term</small><strong><?= (int)$payment['term_no'] > 0 ? 'Term ' . (int)$payment['term_no'] : 'Advance' ?></strong></div>
            <div class="item"><small>Payment Date</small><strong><?= pce_h(date('d-m-Y', strtotime((string)$payment['date']))) ?></strong></div>
            <div class="item"><small>Collected By</small><strong><?= pce_h($collectorName !== '' ? $collectorName : '-') ?></strong></div>
            <div class="item"><small>Payment Method</small><strong><?= pce_h($paymentMethod !== '' ? $paymentMethod : '-') ?></strong></div>
        </div>

        <table class="amounts">
            <thead><tr><th>Particular</th><th>Amount</th></tr></thead>
            <tbody>
                <tr><td>Term Payable</td><td>₹<?= pce_money($scheduled) ?></td></tr>
                <tr><td>Cash / Bank Received</td><td>₹<?= pce_money($cashReceived) ?></td></tr>
                <tr><td>Advance Adjusted</td><td>₹<?= pce_money($advanceAdjusted) ?></td></tr>
                <tr><td>New Advance Deposited</td><td>₹<?= pce_money($advanceDeposit) ?></td></tr>
                <tr><td>Term Balance</td><td>₹<?= pce_money($balance) ?></td></tr>
                <tr><td>Available Advance Balance</td><td>₹<?= pce_money($availableAdvance) ?></td></tr>
                <tr class="total"><td>Total Received in This Transaction</td><td>₹<?= pce_money($transactionReceived) ?></td></tr>
            </tbody>
        </table>

        <?php if (trim((string)$payment['remarks']) !== ''): ?>
            <p class="remarks"><strong>Remarks:</strong> <?= pce_h($payment['remarks']) ?></p>
        <?php endif; ?>
    </div>

    <div class="footer">
        <span>Thank you for your payment.</span>
        <span class="signature">Authorized Signature</span>
    </div>
</div>
<div class="actions">
    <button type="button" onclick="window.print()">Print Receipt</button>
    <a href="a-payment-collect.php">Back to Collection</a>
</div>
<?php if (!isset($_GET['manual'])): ?>
<script>window.addEventListener('load',function(){setTimeout(function(){window.print()},350)});</script>
<?php endif; ?>
</body>
</html>
