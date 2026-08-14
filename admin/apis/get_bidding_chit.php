<?php
ob_start();
require_once __DIR__ . '/../includes/business-auth.php';
$permissionFile = __DIR__ . '/../includes/business-permission.php';
if (is_file($permissionFile)) { require_once $permissionFile; }
require_once __DIR__ . '/../includes/payment-collection-engine.php';

business_login_check(true);
pce_require($pdo, 'payments.view');
header('Content-Type: application/json; charset=utf-8');

try {
    $businessId = pce_business_id();
    $branchId = pce_branch_id();
    $schemeId = max(0, (int)($_REQUEST['scheme_id'] ?? 0));
    $customerId = max(0, (int)($_REQUEST['customer_id'] ?? 0));
    $requestedTermId = max(0, (int)($_REQUEST['chit_id'] ?? $_REQUEST['term_id'] ?? 0));

    if ($schemeId <= 0 || $customerId <= 0) {
        throw new RuntimeException('Scheme and customer are required.');
    }

    $scheme = pce_scheme($pdo, $businessId, $branchId, $schemeId);
    if (!$scheme || !pce_confirmed_booking($pdo, $businessId, $branchId, $customerId, $schemeId)) {
        throw new RuntimeException('Customer is not confirmed in the selected scheme.');
    }

    $rows = pce_customer_term_rows($pdo, $businessId, $branchId, $customerId, $schemeId);
    if (!$rows) {
        throw new RuntimeException('No completed bidding/installment is available for collection.');
    }

    $selectedIndex = 0;
    if ($requestedTermId > 0) {
        foreach ($rows as $index => $row) {
            if ((int)$row['term_id'] === $requestedTermId) {
                $selectedIndex = $index;
                break;
            }
        }
    } else {
        foreach ($rows as $index => $row) {
            if ((float)$row['balance_amount'] > 0.009) {
                $selectedIndex = $index;
                break;
            }
        }
    }

    $html = '<option value="">Select Bidding / Term</option>';
    foreach ($rows as $index => $row) {
        $selected = $index === $selectedIndex ? ' selected' : '';
        $pending = (float)$row['balance_amount'] > 0.009;
        $label = '(' . ($scheme['due_frequency'] === 'Weekly' ? 'Week' : 'Chit.No') . ':' . (int)$row['term_no'] . ') - ' .
            date('d-m-Y', strtotime((string)$row['term_date'])) . ' - ₹' . pce_money($row['balance_amount']);
        if ((int)$row['is_customer_winner'] === 1) { $label .= ' - YOUR BIDDING'; }
        $attrs = array(
            'settle_amount' => $row['settlement_amount'],
            'taken_amount' => $row['discount_amount'],
            'subscriber_divedend' => $row['subscriber_dividend'],
            'subscriber_share' => $row['customer_payable_amount'],
            'pay_amount' => $row['balance_amount'],
            'current_due_amount' => $row['balance_amount'],
            'original_month_amount' => $row['customer_payable_amount'],
            'data-summary-chit-amount' => $row['balance_amount'],
            'scheme_amount' => $scheme['scheme_amount'],
            'data-scheme-amount' => $scheme['scheme_amount'],
            'scheme_mode' => $scheme['scheme_mode'],
            'is_fixed' => strtolower((string)$scheme['scheme_mode']) === 'fixed' ? '1' : '0',
            'fixed_month_id' => $row['term_id'],
            'fixed_month_order' => $row['term_no'],
            'month' => $row['term_no'],
            'paid_amount' => $row['paid_amount'],
            'winner_customer_id' => $row['winner_customer_id'],
            'is_bidding_customer' => $row['is_customer_winner'],
            'data-mark-background' => $pending ? 'red' : 'green'
        );
        $attributeHtml = '';
        foreach ($attrs as $name => $value) {
            $attributeHtml .= ' ' . $name . '="' . pce_h(is_numeric($value) ? number_format((float)$value, 2, '.', '') : $value) . '"';
        }
        $optionStyle = $pending ? ' style="background:#dd4b39;color:#fff;"' : ' style="background:#00a65a;color:#fff;"';
        $html .= '<option value="' . (int)$row['term_id'] . '"' . $selected . $optionStyle . $attributeHtml . '>' . pce_h($label) . '</option>';
    }

    pce_json(array(
        'error' => false,
        'message' => 'Details fetched successfully.',
        'data' => $html,
        'rows' => $rows,
        'selected_term_id' => (int)$rows[$selectedIndex]['term_id'],
        'scheme' => array(
            'id' => (int)$scheme['id'],
            'name' => $scheme['scheme_name'],
            'amount' => (float)$scheme['scheme_amount'],
            'mode' => $scheme['scheme_mode'],
            'frequency' => $scheme['due_frequency']
        )
    ));
} catch (Throwable $exception) {
    pce_json(array('error'=>true,'message'=>$exception->getMessage(),'data'=>'','rows'=>array()), 422);
}
