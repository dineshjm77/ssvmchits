<?php
ob_start();
require_once __DIR__ . '/../includes/business-auth.php';
$permissionFile = __DIR__ . '/../includes/business-permission.php';
if (is_file($permissionFile)) { require_once $permissionFile; }
require_once __DIR__ . '/../includes/payment-collection-engine.php';

business_login_check(true);
pce_require($pdo, 'payments.view');
header('Content-Type: text/html; charset=utf-8');

$businessId = pce_business_id();
$branchId = pce_branch_id();
$customerId = max(0, (int)($_GET['customer_id'] ?? 0));
$selectedSchemeId = max(0, (int)($_GET['select_scheme_id'] ?? 0));

echo '<option value="">Select Scheme</option>';
if ($customerId <= 0) { exit; }

try {
    $schemes = pce_customer_schemes($pdo, $businessId, $branchId, $customerId);
    $firstSelected = false;
    foreach ($schemes as $summary) {
        $scheme = $summary['scheme'];
        if (!$scheme) { continue; }
        $schemeId = (int)$scheme['id'];
        $selected = '';
        if ($selectedSchemeId > 0 && $schemeId === $selectedSchemeId) {
            $selected = ' selected';
            $firstSelected = true;
        } elseif ($selectedSchemeId <= 0 && !$firstSelected) {
            $selected = ' selected';
            $firstSelected = true;
        }
        $label = '(' . $scheme['scheme_name'] . ') - Balance: ₹' . pce_money($summary['net_balance']) .
            ', Advance: ₹' . pce_money($summary['available_advance']) .
            ', ' . (!empty($summary['scheme_taken']) ? 'Taken' : 'Not Taken') .
            ', Customer: ' . (!empty($summary['customer_taken']) ? 'Bidding Taken' : 'Not Taken') .
            ', Completed Chit: ' . (int)$summary['completed_terms'];

        echo '<option value="' . $schemeId . '"' . $selected .
            ' data-scheme-mode="' . pce_h($scheme['scheme_mode']) . '"' .
            ' data-scheme-amount="' . pce_h(number_format((float)$scheme['scheme_amount'], 2, '.', '')) . '"' .
            ' data-balance="' . pce_h(number_format((float)$summary['net_balance'], 2, '.', '')) . '"' .
            ' data-gross-balance="' . pce_h(number_format((float)$summary['balance_amount'], 2, '.', '')) . '"' .
            ' data-advance="' . pce_h(number_format((float)$summary['available_advance'], 2, '.', '')) . '"' .
            ' data-completed-terms="' . (int)$summary['completed_terms'] . '"' .
            ' data-winner-term="' . (int)$summary['winner_term_no'] . '"' .
            ' data-scheme-taken="' . (!empty($summary['scheme_taken']) ? '1' : '0') . '"' .
            ' data-customer-taken="' . (!empty($summary['customer_taken']) ? '1' : '0') . '">' . pce_h($label) . '</option>';
    }
} catch (Throwable $exception) {
    echo '<option value="">Unable to load customer schemes</option>';
}
