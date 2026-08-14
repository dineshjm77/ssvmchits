<?php
ob_start();
require_once __DIR__ . '/../includes/business-auth.php';
$permissionFile = __DIR__ . '/../includes/business-permission.php';
if (is_file($permissionFile)) { require_once $permissionFile; }
require_once __DIR__ . '/../includes/payment-collection-engine.php';

business_login_check(true);
pce_require($pdo, 'payments.view');

$businessId = pce_business_id();
$branchId = pce_branch_id();
$selectedCustomerId = max(0, (int)($_GET['customer_id'] ?? 0));
$search = trim((string)($_GET['q'] ?? ''));
$format = strtolower(trim((string)($_GET['format'] ?? 'html')));

try {
    $customers = pce_payment_customers($pdo, $businessId, $branchId, $search);

    /* JSON mode is used by the new one-input live-search control. */
    if ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        $data = array();
        foreach ($customers as $customer) {
            $phone = trim((string)($customer['phone'] ?: ($customer['mobile'] ?: ($customer['whatsapp'] ?: $customer['phone2']))));
            $data[] = array(
                'id' => (int)$customer['id'],
                'customer_code' => (string)($customer['customer_code'] ?? ''),
                'name' => (string)($customer['name'] ?? ''),
                'phone' => $phone,
                'phone2' => (string)($customer['phone2'] ?? ''),
                'city' => (string)($customer['city'] ?? ''),
                'balance_amount' => round((float)($customer['balance_amount'] ?? 0), 2),
                'gross_balance' => round((float)($customer['gross_balance'] ?? 0), 2),
                'advance_amount' => round((float)($customer['advance_amount'] ?? 0), 2),
                'completed_terms' => (int)($customer['completed_terms'] ?? 0),
                'collectible_schemes' => (int)($customer['collectible_schemes'] ?? 0),
                'selected' => ((int)$customer['id'] === $selectedCustomerId) ? 1 : 0,
            );
        }
        echo json_encode(array('status' => 200, 'data' => $data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /* Keep legacy HTML <option> mode for any other existing page/API caller. */
    header('Content-Type: text/html; charset=utf-8');
    echo '<option value="">Select Customer</option>';
    foreach ($customers as $customer) {
        $id = (int)$customer['id'];
        $selected = $id === $selectedCustomerId ? ' selected' : '';
        $phone = trim((string)($customer['phone'] ?: ($customer['mobile'] ?: ($customer['whatsapp'] ?: $customer['phone2']))));
        $label = trim((string)$customer['name']);
        if ($phone !== '') { $label .= ' - ' . $phone; }
        $label .= ' - Balance: ₹' . pce_money($customer['balance_amount']);
        if ((float)$customer['advance_amount'] > 0) {
            $label .= ' - Advance: ₹' . pce_money($customer['advance_amount']);
        }
        echo '<option value="' . $id . '"' . $selected .
            ' data-balance="' . pce_h(number_format((float)$customer['balance_amount'], 2, '.', '')) . '"' .
            ' data-gross-balance="' . pce_h(number_format((float)$customer['gross_balance'], 2, '.', '')) . '"' .
            ' data-advance="' . pce_h(number_format((float)$customer['advance_amount'], 2, '.', '')) . '">' .
            pce_h($label) . '</option>';
    }
} catch (Throwable $exception) {
    if ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(422);
        echo json_encode(array('status' => 422, 'message' => $exception->getMessage(), 'data' => array()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    echo '<option value="">Unable to load customers</option>';
}
