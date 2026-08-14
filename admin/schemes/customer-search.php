<?php
require_once __DIR__ . '/_bootstrap.php';

scheme_require_permission($pdo, 'schemes.assign_customers');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

try {
    $schemeId = max(0, (int)($_GET['scheme_id'] ?? 0));
    $query = trim((string)($_GET['q'] ?? ''));

    if ($schemeId <= 0) {
        throw new RuntimeException('Invalid scheme selected.');
    }

    $scheme = scheme_find($pdo, $schemeId);

    if (!$scheme) {
        throw new RuntimeException('Scheme not found in the selected branch.');
    }

    $customerColumns = scheme_columns($pdo, 'customers');

    if (!$customerColumns || !isset($customerColumns['id']) || !isset($customerColumns['name'])) {
        throw new RuntimeException('The customers table is not ready.');
    }

    $phoneExpression = scheme_customer_phone_expression($pdo, 'c');
    $aadharExpression = scheme_customer_aadhar_expression($pdo, 'c');
    $deletedCondition = scheme_customer_deleted_condition($pdo, 'c');
    $activeCondition = scheme_customer_active_condition($pdo, 'c');
    $codeSelect = isset($customerColumns['customer_code']) ? 'c.customer_code' : "''";
    $citySelect = isset($customerColumns['city']) ? 'c.city' : "''";
    $stateSelect = isset($customerColumns['state']) ? 'c.state' : "''";

    $whereSearch = '';
    $params = [
        $schemeId,
        business_current_id(),
        business_current_branch_id(),
        business_current_id(),
        business_current_branch_id()
    ];

    if ($query !== '') {
        $whereSearch = " AND (
            c.name LIKE ?
            OR {$codeSelect} LIKE ?
            OR {$phoneExpression} LIKE ?
            OR {$aadharExpression} LIKE ?
            OR {$citySelect} LIKE ?
            OR {$stateSelect} LIKE ?
        ) ";

        $like = '%' . $query . '%';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    $statement = $pdo->prepare(
        "SELECT
            c.id,
            c.name,
            {$codeSelect} AS customer_code,
            {$phoneExpression} AS phone,
            {$aadharExpression} AS aadhar,
            {$citySelect} AS city,
            {$stateSelect} AS state,
            CASE WHEN b.id IS NULL THEN 0 ELSE 1 END AS is_assigned
         FROM customers c
         LEFT JOIN tbl_scheme_customer_bookings b
            ON b.scheme_id = ?
           AND b.customer_id = c.id
           AND b.business_id = ?
           AND b.branch_id = ?
           AND LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'
         WHERE c.business_id = ?
           AND c.branch_id = ?
           {$deletedCondition}
           {$activeCondition}
           {$whereSearch}
         ORDER BY
            CASE WHEN b.id IS NULL THEN 0 ELSE 1 END ASC,
            c.name ASC,
            c.id DESC
         LIMIT 200"
    );

    $statement->execute($params);
    $customers = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($customers as &$customer) {
        $customer['id'] = (int)$customer['id'];
        $customer['is_assigned'] = (bool)$customer['is_assigned'];
    }
    unset($customer);

    $confirmed = scheme_confirmed_customer_count($pdo, $schemeId);
    $available = max(0, (int)$scheme['member_limit'] - $confirmed);

    echo json_encode([
        'success' => true,
        'customers' => $customers,
        'member_limit' => (int)$scheme['member_limit'],
        'confirmed_count' => $confirmed,
        'available_slots' => $available
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $exception) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $exception->getMessage(),
        'customers' => []
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
