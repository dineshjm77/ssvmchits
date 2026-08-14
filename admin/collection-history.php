<?php
ob_start();
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/includes/business-auth.php';
require_once __DIR__ . '/includes/collection-common.php';

$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);
cc_require_any(
    $pdo,
    array(
        'collections.view',
        'payments.view',
        'reports.daily_payment'
    )
);

$businessId = cc_business_id();
$branchId = cc_branch_id();
$csrfToken = cc_csrf_token();

if ($businessId <= 0 || $branchId <= 0) {
    http_response_code(400);
    exit('Select a valid business branch first.');
}

$requiredTables = array(
    'customers',
    'chit_schemes',
    'chit_scheme_terms',
    'tbl_scheme_payments'
);

foreach ($requiredTables as $requiredTable) {
    if (!cc_table_exists($pdo, $requiredTable)) {
        http_response_code(500);
        exit('Required table is missing: ' . cc_h($requiredTable));
    }
}

$customerColumns = cc_columns($pdo, 'customers');
$schemeColumns = cc_columns($pdo, 'chit_schemes');
$termColumns = cc_columns($pdo, 'chit_scheme_terms');
$paymentColumns = cc_columns($pdo, 'tbl_scheme_payments');

$userTable = cc_table_exists($pdo, 'users')
    ? 'users'
    : (cc_table_exists($pdo, 'tbl_users') ? 'tbl_users' : '');

$userColumns = $userTable !== ''
    ? cc_columns($pdo, $userTable)
    : array();

$userNameColumn = cc_first_column(
    $userColumns,
    array('name', 'full_name', 'first_name', 'username')
);

$userMobileColumn = cc_first_column(
    $userColumns,
    array('mobile', 'phone', 'phone_number')
);

$userUsernameColumn = cc_first_column(
    $userColumns,
    array('username', 'email')
);

$paymentDateColumn = cc_first_column(
    $paymentColumns,
    array('date', 'payment_date', 'collection_date', 'created_at')
);

$paymentMethodColumn = cc_first_column(
    $paymentColumns,
    array('pay_method', 'payment_method', 'method')
);

$paymentDetailsColumn = cc_first_column(
    $paymentColumns,
    array('payment_details', 'reference_number', 'reference_no', 'notes')
);

$collectorColumn = cc_first_column(
    $paymentColumns,
    array('collection_user_id', 'collected_by', 'created_by', 'user_id')
);

$advanceAmountColumn = cc_first_column(
    $paymentColumns,
    array('advance_amount', 'extra_amount')
);

$receiptNumberColumn = cc_first_column(
    $paymentColumns,
    array('receipt_no', 'receipt_number', 'payment_no', 'collection_no')
);

$termNoColumn = cc_first_column(
    $termColumns,
    array('term_no', 'month_no', 'installment_no', 'chit_no')
);

$termDateColumn = cc_first_column(
    $termColumns,
    array('schedule_date', 'due_date', 'term_date', 'payment_date', 'date')
);

$canEdit = (
    cc_can($pdo, 'collections.update') ||
    cc_can($pdo, 'payments.update')
);

$canDelete = (
    cc_can($pdo, 'collections.delete') ||
    cc_can($pdo, 'payments.delete')
);

$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        cc_verify_csrf($_POST['csrf_token'] ?? '');

        $action = trim((string)($_POST['action'] ?? ''));
        $paymentId = max(0, (int)($_POST['payment_id'] ?? 0));

        if ($paymentId <= 0) {
            throw new RuntimeException('Invalid collection payment selected.');
        }

        $scopeWhere = array(
            'id = ?',
            'business_id = ?',
            'branch_id = ?'
        );
        $scopeParams = array($paymentId, $businessId, $branchId);

        if (cc_has($paymentColumns, 'deleted_at')) {
            $scopeWhere[] = 'deleted_at IS NULL';
        }

        if ($action === 'update') {
            if (!$canEdit) {
                throw new RuntimeException(
                    'You do not have permission to edit collection payments.'
                );
            }

            $paymentDate = cc_valid_date(
                $_POST['payment_date'] ?? '',
                ''
            );

            $amount = (float)($_POST['amount'] ?? 0);
            $advanceAmount = max(0, (float)($_POST['advance_amount'] ?? 0));
            $payMethod = trim((string)($_POST['pay_method'] ?? ''));
            $paymentDetails = trim((string)($_POST['payment_details'] ?? ''));

            if ($paymentDate === '') {
                throw new RuntimeException('Select a valid payment date.');
            }

            if ($amount <= 0) {
                throw new RuntimeException('Payment amount must be greater than zero.');
            }

            if ($advanceAmount > $amount) {
                throw new RuntimeException(
                    'Advance amount cannot be greater than the payment amount.'
                );
            }

            $values = array(
                'amount' => $amount,
                'actual_amount' => $amount,
                'advance_amount' => $advanceAmount,
                'is_advance' => $advanceAmount >= $amount && $amount > 0 ? 1 : 0,
                'pay_method' => $payMethod,
                'payment_method' => $payMethod,
                'method' => $payMethod,
                'payment_details' => $paymentDetails,
                'reference_number' => $paymentDetails,
                'reference_no' => $paymentDetails,
                'notes' => $paymentDetails,
                'updated_at' => date('Y-m-d H:i:s')
            );

            if ($paymentDateColumn !== '') {
                $values[$paymentDateColumn] = $paymentDate;
            }

            cc_build_update(
                $pdo,
                'tbl_scheme_payments',
                $values,
                implode(' AND ', $scopeWhere),
                $scopeParams
            );

            $_SESSION['collection_history_notice'] = array(
                'type' => 'success',
                'message' => 'Collection payment updated successfully.'
            );
        } elseif ($action === 'delete') {
            if (!$canDelete) {
                throw new RuntimeException(
                    'You do not have permission to delete collection payments.'
                );
            }

            if (cc_has($paymentColumns, 'deleted_at')) {
                cc_build_update(
                    $pdo,
                    'tbl_scheme_payments',
                    array(
                        'deleted_at' => date('Y-m-d H:i:s'),
                        'status' => 'Deleted',
                        'updated_at' => date('Y-m-d H:i:s')
                    ),
                    implode(' AND ', $scopeWhere),
                    $scopeParams
                );
            } else {
                $deleteStatement = $pdo->prepare("
                    DELETE FROM tbl_scheme_payments
                    WHERE " . implode(' AND ', $scopeWhere) . "
                    LIMIT 1
                ");
                $deleteStatement->execute($scopeParams);
            }

            $_SESSION['collection_history_notice'] = array(
                'type' => 'success',
                'message' => 'Collection payment deleted successfully.'
            );
        } else {
            throw new RuntimeException('Invalid collection history action.');
        }

        $returnQuery = trim((string)($_POST['return_query'] ?? ''));

        header(
            'Location: ' .
            basename($_SERVER['PHP_SELF']) .
            ($returnQuery !== '' ? '?' . $returnQuery : '')
        );
        exit;
    } catch (Throwable $exception) {
        $errorMessage = $exception->getMessage();
    }
}

if (!empty($_SESSION['collection_history_notice'])) {
    $notice = $_SESSION['collection_history_notice'];
    unset($_SESSION['collection_history_notice']);

    if (($notice['type'] ?? '') === 'success') {
        $successMessage = (string)($notice['message'] ?? '');
    } else {
        $errorMessage = (string)($notice['message'] ?? '');
    }
}

$today = date('Y-m-d');
$period = trim((string)($_GET['period'] ?? 'today'));
$allowedPeriods = array(
    'today',
    'yesterday',
    'week',
    'month',
    'between',
    'all'
);

if (!in_array($period, $allowedPeriods, true)) {
    $period = 'today';
}

$fromDate = cc_valid_date($_GET['from_date'] ?? '', $today);
$toDate = cc_valid_date($_GET['to_date'] ?? '', $today);
$collectorId = max(0, (int)($_GET['collector_id'] ?? 0));
$schemeIdFilter = max(0, (int)($_GET['scheme_id'] ?? 0));
$paymentMethodFilter = trim((string)($_GET['pay_method'] ?? ''));
$searchFilter = trim((string)($_GET['search'] ?? ''));

if ($period === 'today') {
    $fromDate = $today;
    $toDate = $today;
} elseif ($period === 'yesterday') {
    $fromDate = date('Y-m-d', strtotime('-1 day'));
    $toDate = $fromDate;
} elseif ($period === 'week') {
    $fromDate = date('Y-m-d', strtotime('monday this week'));
    $toDate = date('Y-m-d', strtotime('sunday this week'));
} elseif ($period === 'month') {
    $fromDate = date('Y-m-01');
    $toDate = date('Y-m-t');
} elseif ($period === 'all') {
    $fromDate = '';
    $toDate = '';
} elseif ($fromDate > $toDate) {
    $temporaryDate = $fromDate;
    $fromDate = $toDate;
    $toDate = $temporaryDate;
}

$schemes = array();
$collectors = array();
$paymentMethods = array();

try {
    $schemeWhere = array(
        's.business_id = ?',
        's.branch_id = ?',
        cc_active_condition('s', $schemeColumns),
        cc_not_deleted_condition('s', $schemeColumns)
    );

    $schemeStatement = $pdo->prepare("
        SELECT
            s.id,
            s.scheme_name,
            COALESCE(s.scheme_amount, 0) AS scheme_amount
        FROM chit_schemes s
        WHERE " . implode(' AND ', $schemeWhere) . "
        ORDER BY s.scheme_name ASC
    ");
    $schemeStatement->execute(array($businessId, $branchId));
    $schemes = $schemeStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    $errorMessage = $errorMessage !== ''
        ? $errorMessage
        : 'Unable to load schemes: ' . $exception->getMessage();
}

if (
    $userTable !== '' &&
    $collectorColumn !== '' &&
    $userNameColumn !== ''
) {
    try {
        $collectorJoinConditions = array(
            "CAST(u.id AS CHAR) = CAST(p.`{$collectorColumn}` AS CHAR)"
        );

        if ($userNameColumn !== '') {
            $collectorJoinConditions[] = "
                LOWER(TRIM(u.`{$userNameColumn}`))
                =
                LOWER(TRIM(CAST(p.`{$collectorColumn}` AS CHAR)))
            ";
        }

        if ($userUsernameColumn !== '') {
            $collectorJoinConditions[] = "
                LOWER(TRIM(u.`{$userUsernameColumn}`))
                =
                LOWER(TRIM(CAST(p.`{$collectorColumn}` AS CHAR)))
            ";
        }

        $collectorWhere = array(
            'p.business_id = ?',
            'p.branch_id = ?'
        );

        if (cc_has($paymentColumns, 'deleted_at')) {
            $collectorWhere[] = 'p.deleted_at IS NULL';
        }

        $collectorStatement = $pdo->prepare("
            SELECT DISTINCT
                u.id,
                u.`{$userNameColumn}` AS name,
                " . (
                    $userMobileColumn !== ''
                        ? "COALESCE(u.`{$userMobileColumn}`, '')"
                        : "''"
                ) . " AS mobile
            FROM `{$userTable}` u
            INNER JOIN tbl_scheme_payments p
                ON (" . implode(' OR ', $collectorJoinConditions) . ")
            WHERE " . implode(' AND ', $collectorWhere) . "
            ORDER BY u.`{$userNameColumn}` ASC
        ");
        $collectorStatement->execute(array($businessId, $branchId));
        $collectors = $collectorStatement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        $collectors = array();
    }
}

if ($paymentMethodColumn !== '') {
    try {
        $methodWhere = array(
            'business_id = ?',
            'branch_id = ?',
            "`{$paymentMethodColumn}` IS NOT NULL",
            "TRIM(`{$paymentMethodColumn}`) <> ''"
        );

        if (cc_has($paymentColumns, 'deleted_at')) {
            $methodWhere[] = 'deleted_at IS NULL';
        }

        $methodStatement = $pdo->prepare("
            SELECT DISTINCT `{$paymentMethodColumn}` AS pay_method
            FROM tbl_scheme_payments
            WHERE " . implode(' AND ', $methodWhere) . "
            ORDER BY `{$paymentMethodColumn}` ASC
        ");
        $methodStatement->execute(array($businessId, $branchId));

        foreach ($methodStatement->fetchAll(PDO::FETCH_COLUMN) as $method) {
            $paymentMethods[] = array(
                'value' => (string)$method,
                'label' => cc_payment_method_name($method)
            );
        }
    } catch (Throwable $exception) {
        $paymentMethods = array();
    }
}

$rows = array();

try {
    $customerCodeExpression = cc_has($customerColumns, 'customer_code')
        ? "COALESCE(c.customer_code, '')"
        : "CONCAT('CUS-', LPAD(c.id, 6, '0'))";

    $customerPhoneExpression = cc_has($customerColumns, 'phone')
        ? "COALESCE(c.phone, '')"
        : (
            cc_has($customerColumns, 'mobile')
                ? "COALESCE(c.mobile, '')"
                : "''"
        );

    $customerPhone2Expression = cc_has($customerColumns, 'phone2')
        ? "COALESCE(c.phone2, '')"
        : "''";

    $schemeCodeExpression = cc_has($schemeColumns, 'scheme_code')
        ? "COALESCE(s.scheme_code, '')"
        : "CONCAT('SCH-', LPAD(s.id, 5, '0'))";

    $termNoExpression = $termNoColumn !== ''
        ? "COALESCE(t.`{$termNoColumn}`, 0)"
        : 'COALESCE(t.id, 0)';

    $termDateExpression = $termDateColumn !== ''
        ? "DATE(t.`{$termDateColumn}`)"
        : 'NULL';

    $dateExpression = $paymentDateColumn !== ''
        ? (
            $paymentDateColumn === 'created_at'
                ? 'DATE(p.created_at)'
                : "DATE(p.`{$paymentDateColumn}`)"
        )
        : 'NULL';

    $dateTimeExpression = cc_has($paymentColumns, 'created_at')
        ? 'p.created_at'
        : (
            $paymentDateColumn !== ''
                ? "p.`{$paymentDateColumn}`"
                : 'NULL'
        );

    $payMethodExpression = $paymentMethodColumn !== ''
        ? "COALESCE(p.`{$paymentMethodColumn}`, '')"
        : "''";

    $detailsExpression = $paymentDetailsColumn !== ''
        ? "COALESCE(p.`{$paymentDetailsColumn}`, '')"
        : "''";

    $advanceExpression = $advanceAmountColumn !== ''
        ? "COALESCE(p.`{$advanceAmountColumn}`, 0)"
        : (
            cc_has($paymentColumns, 'is_advance')
                ? "CASE WHEN COALESCE(p.is_advance, 0) = 1 THEN COALESCE(p.amount, 0) ELSE 0 END"
                : '0'
        );

    $receiptExpression = $receiptNumberColumn !== ''
        ? "COALESCE(p.`{$receiptNumberColumn}`, '')"
        : "CONCAT('COL-', LPAD(p.id, 6, '0'))";

    $collectorSelect = "'' AS collector_name, '' AS collector_mobile";
    $collectorJoin = '';

    if (
        $userTable !== '' &&
        $collectorColumn !== '' &&
        $userNameColumn !== ''
    ) {
        $collectorJoinConditions = array(
            "CAST(u.id AS CHAR) = CAST(p.`{$collectorColumn}` AS CHAR)",
            "
                LOWER(TRIM(u.`{$userNameColumn}`))
                =
                LOWER(TRIM(CAST(p.`{$collectorColumn}` AS CHAR)))
            "
        );

        if ($userUsernameColumn !== '') {
            $collectorJoinConditions[] = "
                LOWER(TRIM(u.`{$userUsernameColumn}`))
                =
                LOWER(TRIM(CAST(p.`{$collectorColumn}` AS CHAR)))
            ";
        }

        $collectorJoin = "
            LEFT JOIN `{$userTable}` u
                ON (" . implode(' OR ', $collectorJoinConditions) . ")
        ";

        $collectorSelect = "
            COALESCE(u.`{$userNameColumn}`, CAST(p.`{$collectorColumn}` AS CHAR), '') AS collector_name,
            " . (
                $userMobileColumn !== ''
                    ? "COALESCE(u.`{$userMobileColumn}`, '')"
                    : "''"
            ) . " AS collector_mobile
        ";
    } elseif ($collectorColumn !== '') {
        $collectorSelect = "
            COALESCE(CAST(p.`{$collectorColumn}` AS CHAR), '') AS collector_name,
            '' AS collector_mobile
        ";
    }

    $where = array(
        'p.business_id = ?',
        'p.branch_id = ?',
        cc_not_deleted_condition('p', $paymentColumns)
    );

    $params = array($businessId, $branchId);

    if (cc_has($paymentColumns, 'status')) {
        $where[] = "
            LOWER(TRIM(CAST(p.status AS CHAR)))
                NOT IN ('inactive','deleted','cancelled','failed')
        ";
    }

    if ($fromDate !== '' && $dateExpression !== 'NULL') {
        $where[] = "{$dateExpression} >= ?";
        $params[] = $fromDate;
    }

    if ($toDate !== '' && $dateExpression !== 'NULL') {
        $where[] = "{$dateExpression} <= ?";
        $params[] = $toDate;
    }

    if ($schemeIdFilter > 0) {
        $where[] = 'p.tbl_scheme_id = ?';
        $params[] = $schemeIdFilter;
    }

    if (
        $collectorId > 0 &&
        $collectorColumn !== '' &&
        $userTable !== '' &&
        $userNameColumn !== ''
    ) {
        $collectorFilterParts = array(
            "CAST(p.`{$collectorColumn}` AS CHAR) = CAST(? AS CHAR)"
        );
        $params[] = $collectorId;

        $collectorFilterParts[] = "
            EXISTS (
                SELECT 1
                FROM `{$userTable}` fu
                WHERE fu.id = ?
                  AND LOWER(TRIM(fu.`{$userNameColumn}`))
                      =
                      LOWER(TRIM(CAST(p.`{$collectorColumn}` AS CHAR)))
            )
        ";
        $params[] = $collectorId;

        if ($userUsernameColumn !== '') {
            $collectorFilterParts[] = "
                EXISTS (
                    SELECT 1
                    FROM `{$userTable}` fu2
                    WHERE fu2.id = ?
                      AND LOWER(TRIM(fu2.`{$userUsernameColumn}`))
                          =
                          LOWER(TRIM(CAST(p.`{$collectorColumn}` AS CHAR)))
                )
            ";
            $params[] = $collectorId;
        }

        $where[] = '(' . implode(' OR ', $collectorFilterParts) . ')';
    }

    if ($paymentMethodFilter !== '' && $paymentMethodColumn !== '') {
        $where[] = "p.`{$paymentMethodColumn}` = ?";
        $params[] = $paymentMethodFilter;
    }

    if ($searchFilter !== '') {
        $searchValue = '%' . $searchFilter . '%';
        $searchParts = array(
            'c.name LIKE ?',
            's.scheme_name LIKE ?',
            'CAST(p.amount AS CHAR) LIKE ?'
        );

        $params[] = $searchValue;
        $params[] = $searchValue;
        $params[] = $searchValue;

        foreach (array('customer_code', 'phone', 'phone2', 'whatsapp') as $column) {
            if (cc_has($customerColumns, $column)) {
                $searchParts[] = "c.`{$column}` LIKE ?";
                $params[] = $searchValue;
            }
        }

        if (cc_has($schemeColumns, 'scheme_code')) {
            $searchParts[] = 's.scheme_code LIKE ?';
            $params[] = $searchValue;
        }

        if ($paymentMethodColumn !== '') {
            $searchParts[] = "p.`{$paymentMethodColumn}` LIKE ?";
            $params[] = $searchValue;
        }

        if ($paymentDetailsColumn !== '') {
            $searchParts[] = "p.`{$paymentDetailsColumn}` LIKE ?";
            $params[] = $searchValue;
        }

        if ($collectorJoin !== '') {
            $searchParts[] = "u.`{$userNameColumn}` LIKE ?";
            $params[] = $searchValue;
        }

        $where[] = '(' . implode(' OR ', $searchParts) . ')';
    }

    $sql = "
        SELECT
            p.id,
            {$receiptExpression} AS receipt_number,
            {$dateExpression} AS payment_date,
            {$dateTimeExpression} AS created_at,
            COALESCE(p.amount, 0) AS amount,
            {$advanceExpression} AS advance_amount,
            GREATEST(
                COALESCE(p.amount, 0) - ({$advanceExpression}),
                0
            ) AS collection_amount,
            {$payMethodExpression} AS pay_method,
            {$detailsExpression} AS payment_details,
            c.id AS customer_id,
            {$customerCodeExpression} AS customer_code,
            c.name AS customer_name,
            {$customerPhoneExpression} AS customer_phone,
            {$customerPhone2Expression} AS customer_phone2,
            s.id AS scheme_id,
            {$schemeCodeExpression} AS scheme_code,
            s.scheme_name,
            COALESCE(s.scheme_amount, 0) AS scheme_amount,
            t.id AS term_id,
            {$termNoExpression} AS term_no,
            {$termDateExpression} AS schedule_date,
            {$collectorSelect}
        FROM tbl_scheme_payments p
        LEFT JOIN customers c
            ON c.id = p.customer_id
           AND c.business_id = p.business_id
           AND c.branch_id = p.branch_id
        LEFT JOIN chit_schemes s
            ON s.id = p.tbl_scheme_id
           AND s.business_id = p.business_id
           AND s.branch_id = p.branch_id
        LEFT JOIN chit_scheme_terms t
            ON t.id = p.scheme_id
           AND t.business_id = p.business_id
           AND t.branch_id = p.branch_id
        {$collectorJoin}
        WHERE " . implode(' AND ', $where) . "
        ORDER BY
            " . (
                $paymentDateColumn !== ''
                    ? "p.`{$paymentDateColumn}` DESC,"
                    : ''
            ) . "
            p.id DESC
        LIMIT 5000
    ";

    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    $rows = array();
    $errorMessage = 'Unable to load collection history: ' . $exception->getMessage();
}

$totalAmount = 0.0;
$totalCollectionAmount = 0.0;
$totalAdvanceAmount = 0.0;
$customerMap = array();
$collectorMap = array();
$paymentMethodSummary = array();

foreach ($rows as $row) {
    $amount = (float)$row['amount'];
    $collectionAmount = (float)$row['collection_amount'];
    $advanceAmount = (float)$row['advance_amount'];

    $totalAmount += $amount;
    $totalCollectionAmount += $collectionAmount;
    $totalAdvanceAmount += $advanceAmount;

    if ((int)$row['customer_id'] > 0) {
        $customerMap[(int)$row['customer_id']] = true;
    }

    if (trim((string)$row['collector_name']) !== '') {
        $collectorMap[(string)$row['collector_name']] = true;
    }

    $methodName = cc_payment_method_name($row['pay_method']);
    $methodKey = strtolower($methodName);

    if (!isset($paymentMethodSummary[$methodKey])) {
        $paymentMethodSummary[$methodKey] = array(
            'name' => $methodName,
            'count' => 0,
            'amount' => 0.0,
            'collection' => 0.0,
            'advance' => 0.0
        );
    }

    $paymentMethodSummary[$methodKey]['count']++;
    $paymentMethodSummary[$methodKey]['amount'] += $amount;
    $paymentMethodSummary[$methodKey]['collection'] += $collectionAmount;
    $paymentMethodSummary[$methodKey]['advance'] += $advanceAmount;
}

uasort(
    $paymentMethodSummary,
    static function (array $left, array $right): int {
        return $right['amount'] <=> $left['amount'];
    }
);

$totalRecords = count($rows);
$totalCustomers = count($customerMap);
$totalCollectors = count($collectorMap);

$queryData = array(
    'period' => $period,
    'from_date' => $fromDate,
    'to_date' => $toDate,
    'collector_id' => $collectorId,
    'scheme_id' => $schemeIdFilter,
    'pay_method' => $paymentMethodFilter,
    'search' => $searchFilter
);

$queryString = http_build_query(
    array_filter(
        $queryData,
        static function ($value) {
            return $value !== '' && $value !== 0 && $value !== '0';
        }
    )
);

$pageTitle = 'Collection History';
$pageHeading = 'Collection History';

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content collection-history-page">
        <section class="history-heading">
            <div>
                <h1><i class="bi bi-clock-history"></i> Collection History</h1>
                <p>
                    Review branch collection transactions, advances, payment methods,
                    collectors and printable receipts.
                </p>
            </div>

            <div class="history-heading-actions">
                <button type="button" class="history-button success" onclick="window.print()">
                    <i class="bi bi-printer-fill"></i>
                    Print
                </button>

                <button type="button" class="history-button primary" onclick="exportCollectionHistory()">
                    <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                    Export Excel
                </button>
            </div>
        </section>

        <?php if ($successMessage !== ''): ?>
            <div class="history-alert success">
                <i class="bi bi-check-circle-fill"></i>
                <?= cc_h($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="history-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= cc_h($errorMessage) ?>
            </div>
        <?php endif; ?>

        <section class="history-summary-grid">
            <article class="history-summary-card blue">
                <span><i class="bi bi-receipt-cutoff"></i></span>
                <div>
                    <small>Transactions</small>
                    <strong><?= number_format($totalRecords) ?></strong>
                </div>
            </article>

            <article class="history-summary-card green">
                <span><i class="bi bi-cash-stack"></i></span>
                <div>
                    <small>Total Collected</small>
                    <strong>₹<?= cc_money($totalCollectionAmount) ?></strong>
                </div>
            </article>

            <article class="history-summary-card purple">
                <span><i class="bi bi-wallet2"></i></span>
                <div>
                    <small>Advance Amount</small>
                    <strong>₹<?= cc_money($totalAdvanceAmount) ?></strong>
                </div>
            </article>

            <article class="history-summary-card orange">
                <span><i class="bi bi-people-fill"></i></span>
                <div>
                    <small>Customers</small>
                    <strong><?= number_format($totalCustomers) ?></strong>
                </div>
            </article>

            <article class="history-summary-card blue">
                <span><i class="bi bi-person-badge-fill"></i></span>
                <div>
                    <small>Collectors</small>
                    <strong><?= number_format($totalCollectors) ?></strong>
                </div>
            </article>
        </section>

        <section class="history-card filter-card">
            <div class="history-card-header">
                <div>
                    <h2><i class="bi bi-funnel-fill"></i> Collection History Filters</h2>
                    <p>Filter transactions by date, collector, scheme and payment method.</p>
                </div>

                <a href="<?= cc_h(basename($_SERVER['PHP_SELF'])) ?>" class="history-button neutral">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Reset
                </a>
            </div>

            <form method="get" class="history-filter-grid" id="historyFilterForm">
                <div class="history-field">
                    <label for="period">Period</label>
                    <select name="period" id="period">
                        <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="yesterday" <?= $period === 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                        <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>This Week</option>
                        <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>This Month</option>
                        <option value="between" <?= $period === 'between' ? 'selected' : '' ?>>Between Dates</option>
                        <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>All</option>
                    </select>
                </div>

                <div class="history-field">
                    <label for="from_date">From Date</label>
                    <input
                        type="date"
                        name="from_date"
                        id="from_date"
                        value="<?= cc_h($fromDate) ?>"
                    >
                </div>

                <div class="history-field">
                    <label for="to_date">To Date</label>
                    <input
                        type="date"
                        name="to_date"
                        id="to_date"
                        value="<?= cc_h($toDate) ?>"
                    >
                </div>

                <div class="history-field">
                    <label for="collector_id">Collected By</label>
                    <select name="collector_id" id="collector_id">
                        <option value="0">All Collectors</option>

                        <?php foreach ($collectors as $collector): ?>
                            <option
                                value="<?= (int)$collector['id'] ?>"
                                <?= $collectorId === (int)$collector['id'] ? 'selected' : '' ?>
                            >
                                <?= cc_h($collector['name']) ?>
                                <?= trim((string)$collector['mobile']) !== ''
                                    ? ' · ' . cc_h($collector['mobile'])
                                    : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="history-field">
                    <label for="scheme_id">Scheme</label>
                    <select name="scheme_id" id="scheme_id">
                        <option value="0">All Schemes</option>

                        <?php foreach ($schemes as $scheme): ?>
                            <option
                                value="<?= (int)$scheme['id'] ?>"
                                <?= $schemeIdFilter === (int)$scheme['id'] ? 'selected' : '' ?>
                            >
                                <?= cc_h($scheme['scheme_name']) ?>
                                · ₹<?= cc_money($scheme['scheme_amount']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="history-field">
                    <label for="pay_method">Payment Method</label>
                    <select name="pay_method" id="pay_method">
                        <option value="">All Methods</option>

                        <?php foreach ($paymentMethods as $method): ?>
                            <option
                                value="<?= cc_h($method['value']) ?>"
                                <?= $paymentMethodFilter === $method['value'] ? 'selected' : '' ?>
                            >
                                <?= cc_h($method['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="history-field search-field">
                    <label for="search">Search</label>
                    <input
                        type="search"
                        name="search"
                        id="search"
                        value="<?= cc_h($searchFilter) ?>"
                        placeholder="Customer, phone, scheme, amount, method or collector"
                    >
                </div>

                <div class="live-filter-note" aria-live="polite">
                    <i class="bi bi-lightning-charge-fill"></i>
                    Filters update automatically
                </div>
            </form>
        </section>

        <?php if ($paymentMethodSummary): ?>
            <section class="history-card">
                <div class="history-card-header">
                    <div>
                        <h2><i class="bi bi-credit-card-2-front-fill"></i> Payment Method Summary</h2>
                        <p>Transaction, collection and advance totals for each payment method.</p>
                    </div>

                    <span class="history-pill">
                        <?= number_format(count($paymentMethodSummary)) ?> Methods
                    </span>
                </div>

                <div class="method-summary-grid">
                    <?php foreach ($paymentMethodSummary as $method): ?>
                        <article class="method-summary-item">
                            <div>
                                <strong><?= cc_h($method['name']) ?></strong>
                                <small><?= number_format($method['count']) ?> transactions</small>
                            </div>

                            <span>₹<?= cc_money($method['amount']) ?></span>

                            <div class="method-split">
                                <small>Collection ₹<?= cc_money($method['collection']) ?></small>
                                <small>Advance ₹<?= cc_money($method['advance']) ?></small>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="history-card">
            <div class="history-card-header">
                <div>
                    <h2><i class="bi bi-list-ul"></i> Collection Transactions</h2>
                    <p>Branch payment transactions matching the selected filters.</p>
                </div>

                <div class="history-card-tools">
                    <span class="history-pill">
                        <span id="visibleHistoryCount"><?= number_format($totalRecords) ?></span>
                        Records
                    </span>

                    <span class="history-pill success">
                        ₹<?= cc_money($totalAmount) ?> Total
                    </span>
                </div>
            </div>

            <div class="history-table-toolbar">
                <label>
                    Show
                    <select id="historyPageSize">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50" selected>50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>

                <div class="toolbar-live-status">
                    <i class="bi bi-search"></i>
                    Use the Search field above for live search
                </div>
            </div>

            <div class="history-table-wrap">
                <table class="history-table" id="collectionHistoryTable">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Receipt</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Scheme / Term</th>
                        <th>Collection</th>
                        <th>Advance</th>
                        <th>Total</th>
                        <th>Method</th>
                        <th>Collected By</th>
                        <th>Details</th>
                        <th class="no-print">Actions</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($rows): ?>
                        <?php foreach ($rows as $index => $row): ?>
                            <?php
                            $rowPayload = base64_encode(
                                json_encode(
                                    $row,
                                    JSON_UNESCAPED_UNICODE |
                                    JSON_UNESCAPED_SLASHES
                                )
                            );
                            ?>
                            <tr class="history-data-row">
                                <td class="serial-number"><?= $index + 1 ?></td>

                                <td>
                                    <strong><?= cc_h($row['receipt_number']) ?></strong>
                                    <small>ID: <?= (int)$row['id'] ?></small>
                                </td>

                                <td>
                                    <strong><?= cc_h(cc_date($row['payment_date'])) ?></strong>
                                    <small><?= cc_h(cc_date($row['created_at'], 'd-m-Y h:i A')) ?></small>
                                </td>

                                <td>
                                    <strong><?= cc_h($row['customer_name'] ?: 'Unknown Customer') ?></strong>
                                    <small>
                                        <?= cc_h($row['customer_code']) ?>
                                        <?= trim((string)$row['customer_phone']) !== ''
                                            ? ' · ' . cc_h($row['customer_phone'])
                                            : '' ?>
                                    </small>
                                </td>

                                <td>
                                    <strong><?= cc_h($row['scheme_name'] ?: 'Unknown Scheme') ?></strong>
                                    <small>
                                        <?= cc_h($row['scheme_code']) ?>
                                        · Term <?= (int)$row['term_no'] ?>
                                        <?= !empty($row['schedule_date'])
                                            ? ' · Due ' . cc_h(cc_date($row['schedule_date']))
                                            : '' ?>
                                    </small>
                                </td>

                                <td class="success-text">₹<?= cc_money($row['collection_amount']) ?></td>
                                <td class="purple-text">₹<?= cc_money($row['advance_amount']) ?></td>
                                <td><strong>₹<?= cc_money($row['amount']) ?></strong></td>

                                <td>
                                    <span class="method-badge">
                                        <?= cc_h(cc_payment_method_name($row['pay_method'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <strong><?= cc_h($row['collector_name'] ?: 'System / Unknown') ?></strong>
                                    <?php if (!empty($row['collector_mobile'])): ?>
                                        <small><?= cc_h($row['collector_mobile']) ?></small>
                                    <?php endif; ?>
                                </td>

                                <td class="details-cell" title="<?= cc_h($row['payment_details']) ?>">
                                    <?= trim((string)$row['payment_details']) !== ''
                                        ? cc_h($row['payment_details'])
                                        : '—' ?>
                                </td>

                                <td class="no-print">
                                    <div class="history-actions">
                                        <button
                                            type="button"
                                            class="history-action view"
                                            data-row="<?= cc_h($rowPayload) ?>"
                                            title="View collection"
                                        >
                                            <i class="bi bi-eye-fill"></i>
                                        </button>

                                        <a
                                            class="history-action receipt"
                                            href="chit-collection-receipt.php?id=<?= (int)$row['id'] ?>"
                                            target="_blank"
                                            title="Print receipt"
                                        >
                                            <i class="bi bi-printer-fill"></i>
                                        </a>

                                        <?php if ($canEdit): ?>
                                            <button
                                                type="button"
                                                class="history-action edit"
                                                data-row="<?= cc_h($rowPayload) ?>"
                                                title="Edit collection"
                                            >
                                                <i class="bi bi-pencil-fill"></i>
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($canDelete): ?>
                                            <form method="post" class="delete-history-form">
                                                <input type="hidden" name="csrf_token" value="<?= cc_h($csrfToken) ?>">
                                                <input type="hidden" name="return_query" value="<?= cc_h($queryString) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="payment_id" value="<?= (int)$row['id'] ?>">

                                                <button
                                                    type="submit"
                                                    class="history-action delete"
                                                    title="Delete collection"
                                                >
                                                    <i class="bi bi-trash3-fill"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="12">No collection history records found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>

                    <?php if ($rows): ?>
                        <tfoot>
                        <tr>
                            <th colspan="5">Filtered Total</th>
                            <th>₹<?= cc_money($totalCollectionAmount) ?></th>
                            <th>₹<?= cc_money($totalAdvanceAmount) ?></th>
                            <th>₹<?= cc_money($totalAmount) ?></th>
                            <th colspan="4"></th>
                        </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>

            <div class="history-pagination">
                <span id="historyPageInfo">Showing 0 to 0 of 0 entries</span>

                <div>
                    <button type="button" id="historyPrevious">Previous</button>
                    <button type="button" id="historyNext">Next</button>
                </div>
            </div>
        </section>
    </main>

    <div class="live-filter-loading" id="historyFilterLoading" hidden>
        <div>
            <span class="live-filter-spinner"></span>
            <strong>Updating collection history...</strong>
        </div>
    </div>

    <div class="history-modal-backdrop" id="viewHistoryModal" hidden>
        <div class="history-modal" role="dialog" aria-modal="true">
            <div class="history-modal-header">
                <div>
                    <h2>Collection Details</h2>
                    <p>Complete payment and customer information.</p>
                </div>

                <button type="button" data-close-modal="viewHistoryModal">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="history-modal-body">
                <div class="history-detail-grid" id="historyDetailGrid"></div>
            </div>

            <div class="history-modal-footer">
                <button type="button" class="history-button neutral" data-close-modal="viewHistoryModal">
                    Close
                </button>

                <a href="#" id="viewReceiptLink" class="history-button primary" target="_blank">
                    <i class="bi bi-printer-fill"></i>
                    Print Receipt
                </a>
            </div>
        </div>
    </div>

    <?php if ($canEdit): ?>
        <div class="history-modal-backdrop" id="editHistoryModal" hidden>
            <div class="history-modal" role="dialog" aria-modal="true">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= cc_h($csrfToken) ?>">
                    <input type="hidden" name="return_query" value="<?= cc_h($queryString) ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="payment_id" id="editPaymentId">

                    <div class="history-modal-header">
                        <div>
                            <h2>Edit Collection Payment</h2>
                            <p id="editCollectionSubtitle"></p>
                        </div>

                        <button type="button" data-close-modal="editHistoryModal">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>

                    <div class="history-modal-body edit-grid">
                        <div class="history-field">
                            <label for="editPaymentDate">Payment Date</label>
                            <input
                                type="date"
                                name="payment_date"
                                id="editPaymentDate"
                                required
                            >
                        </div>

                        <div class="history-field">
                            <label for="editAmount">Total Amount</label>
                            <input
                                type="number"
                                name="amount"
                                id="editAmount"
                                min="0.01"
                                step="0.01"
                                required
                            >
                        </div>

                        <div class="history-field">
                            <label for="editAdvanceAmount">Advance Amount</label>
                            <input
                                type="number"
                                name="advance_amount"
                                id="editAdvanceAmount"
                                min="0"
                                step="0.01"
                            >
                        </div>

                        <div class="history-field">
                            <label for="editPayMethod">Payment Method</label>
                            <input
                                type="text"
                                name="pay_method"
                                id="editPayMethod"
                            >
                        </div>

                        <div class="history-field full">
                            <label for="editPaymentDetails">Payment Details / Reference</label>
                            <textarea
                                name="payment_details"
                                id="editPaymentDetails"
                                rows="3"
                            ></textarea>
                        </div>
                    </div>

                    <div class="history-modal-footer">
                        <button type="button" class="history-button neutral" data-close-modal="editHistoryModal">
                            Cancel
                        </button>

                        <button type="submit" class="history-button success">
                            <i class="bi bi-check2-circle"></i>
                            Update Collection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <style>
        .history-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: var(--section-gap, 14px);
            margin-bottom: var(--section-gap, 14px);
        }

        .history-heading h1 {
            margin: 0;
            color: var(--heading);
            font-size: var(--page-heading-size, 23px);
            font-weight: 800;
            letter-spacing: -.025em;
        }

        .history-heading h1 i {
            margin-right: 6px;
            color: var(--primary);
        }

        .history-heading p {
            margin: 6px 0 0;
            color: var(--secondary);
            font-size: var(--paragraph-size, 11px);
        }

        .history-heading-actions,
        .history-card-tools {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .history-button {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 12px;
            color: var(--secondary);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            cursor: pointer;
            text-decoration: none;
            font-size: var(--button-text-size, 10px);
            font-weight: 750;
        }

        .history-button.primary {
            color: #fff;
            background: var(--primary);
            border-color: var(--primary);
        }

        .history-button.success {
            color: #fff;
            background: var(--success);
            border-color: var(--success);
        }

        .history-button.neutral {
            color: var(--secondary);
            background: var(--card-bg);
        }

        .history-alert {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: var(--section-gap, 14px);
            padding: 11px 13px;
            border: 1px solid;
            border-radius: var(--card-radius);
            font-size: var(--paragraph-size, 11px);
            font-weight: 650;
        }

        .history-alert.success {
            color: #087a43;
            background: #e8f8ef;
            border-color: #b8e7cc;
        }

        .history-alert.error {
            color: #b42318;
            background: #fee9e7;
            border-color: #f6c4bf;
        }

        .history-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: var(--summary-card-gap, 12px);
            margin-bottom: var(--section-gap, 14px);
        }

        .history-summary-card {
            min-width: 0;
            min-height: 94px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px;
            background: var(--summary-card-bg, var(--card-bg));
            border: 1px solid var(--summary-card-border, var(--border));
            border-radius: var(--summary-card-radius, 14px);
            box-shadow: var(--card-shadow);
        }

        .history-summary-card > span {
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 50%;
            font-size: 17px;
        }

        .history-summary-card.blue > span {
            background: linear-gradient(135deg, #3180fb, #1769f6);
        }

        .history-summary-card.green > span {
            background: linear-gradient(135deg, #1bc97d, #0aa85d);
        }

        .history-summary-card.purple > span {
            background: linear-gradient(135deg, #7a4df5, #5b2df4);
        }

        .history-summary-card.orange > span {
            background: linear-gradient(135deg, #ffad2c, #ff7900);
        }

        .history-summary-card > div {
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .history-summary-card small {
            color: var(--summary-label-color, var(--secondary));
            font-size: var(--summary-label-size, 10px);
            font-weight: 650;
        }

        .history-summary-card strong {
            margin-top: 7px;
            color: var(--summary-value-color, var(--heading));
            font-size: var(--summary-value-size, 19px);
            line-height: 1;
            font-weight: 800;
        }

        .history-card {
            margin-bottom: var(--section-gap, 14px);
            overflow: hidden;
            background: var(--content-card-bg, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }

        .history-card-header {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            background: var(--content-card-header-bg, var(--card-bg));
            border-bottom: 1px solid var(--border);
        }

        .history-card-header h2 {
            margin: 0;
            color: var(--heading);
            font-size: var(--section-heading-size, 14px);
            font-weight: 800;
        }

        .history-card-header h2 i {
            margin-right: 6px;
            color: var(--primary);
        }

        .history-card-header p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: var(--paragraph-size, 11px);
        }

        .history-filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 11px;
            align-items: end;
            padding: 16px;
        }

        .history-filter-grid .search-field {
            grid-column: span 2;
        }

        .live-filter-note {
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 11px;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
            border: 1px dashed color-mix(in srgb, var(--primary) 32%, var(--border));
            border-radius: var(--input-radius);
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .toolbar-live-status {
            display: inline-flex !important;
            align-items: center;
            gap: 7px;
            color: var(--muted) !important;
            font-size: var(--label-size, 10px);
        }

        .history-field label {
            display: block;
            margin-bottom: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .history-field input,
        .history-field select,
        .history-field textarea {
            width: 100%;
            min-height: 40px;
            padding: 9px 10px;
            color: var(--input-text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            outline: 0;
            font-size: var(--label-size, 10px);
        }

        .history-field textarea {
            min-height: 84px;
            resize: vertical;
        }

        .history-field input:focus,
        .history-field select:focus,
        .history-field textarea:focus {
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
        }

        .filter-button {
            min-height: 40px;
        }

        .history-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            min-height: 30px;
            padding: 5px 9px;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
            border: 1px solid color-mix(in srgb, var(--primary) 20%, var(--border));
            border-radius: 999px;
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .history-pill.success {
            color: #087a43;
            background: #e8f8ef;
            border-color: #b8e7cc;
        }

        .method-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 10px;
            padding: 14px;
        }

        .method-summary-item {
            padding: 12px;
            background: color-mix(in srgb, var(--page-bg) 58%, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        .method-summary-item > div:first-child {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }

        .method-summary-item strong {
            color: var(--heading);
            font-size: 11px;
        }

        .method-summary-item small {
            color: var(--muted);
            font-size: 9px;
        }

        .method-summary-item > span {
            display: block;
            margin-top: 10px;
            color: var(--primary);
            font-size: 17px;
            font-weight: 800;
        }

        .method-split {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-top: 7px;
        }

        .history-table-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-bottom: 1px solid var(--border);
        }

        .history-table-toolbar label,
        .history-table-toolbar > div {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
        }

        .history-table-toolbar select,
        .history-table-toolbar input {
            min-height: 34px;
            padding: 6px 8px;
            color: var(--input-text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            outline: 0;
            font-size: var(--label-size, 10px);
        }

        .history-table-toolbar input {
            width: min(270px, 40vw);
        }

        .history-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .history-table {
            width: 100%;
            min-width: 1520px;
            border-collapse: collapse;
        }

        .history-table th,
        .history-table td {
            padding: 10px 11px;
            color: var(--secondary);
            text-align: left;
            vertical-align: middle;
            white-space: nowrap;
            border-bottom: 1px solid color-mix(in srgb, var(--border) 78%, transparent);
            font-size: var(--table-text-size, 10px);
        }

        .history-table th {
            background: color-mix(in srgb, var(--page-bg) 58%, var(--card-bg));
            font-weight: 750;
        }

        .history-table td strong {
            color: var(--heading);
            font-weight: 750;
        }

        .history-table td small {
            display: block;
            margin-top: 3px;
            color: var(--muted);
            font-size: max(calc(var(--table-text-size, 10px) - 1px), 8px);
        }

        .history-table tfoot th {
            color: var(--heading);
            background: color-mix(in srgb, var(--page-bg) 82%, var(--card-bg));
            font-weight: 800;
        }

        .success-text {
            color: #087a43 !important;
            font-weight: 750;
        }

        .purple-text {
            color: #6d3ce8 !important;
            font-weight: 750;
        }

        .details-cell {
            max-width: 250px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .method-badge {
            display: inline-flex;
            padding: 5px 8px;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
            border-radius: 999px;
            font-size: 9px;
            font-weight: 750;
        }

        .history-actions {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .history-actions form {
            margin: 0;
        }

        .history-action {
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            color: #fff;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            font-size: 11px;
        }

        .history-action.view {
            background: #1769f6;
        }

        .history-action.receipt {
            background: var(--success);
        }

        .history-action.edit {
            background: var(--warning);
        }

        .history-action.delete {
            background: var(--danger);
        }

        .empty-row td {
            padding: 30px 16px;
            color: var(--muted);
            text-align: center;
        }

        .history-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-top: 1px solid var(--border);
        }

        .history-pagination > span {
            color: var(--muted);
            font-size: var(--label-size, 10px);
        }

        .history-pagination > div {
            display: flex;
            gap: 6px;
        }

        .history-pagination button {
            min-height: 32px;
            padding: 6px 10px;
            color: var(--secondary);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            cursor: pointer;
            font-size: var(--button-text-size, 10px);
        }

        .history-pagination button:disabled {
            cursor: not-allowed;
            opacity: .45;
        }

        .history-modal-backdrop {
            position: fixed;
            z-index: 3000;
            inset: 0;
            display: grid;
            place-items: center;
            padding: 18px;
            background: rgba(15, 23, 42, .48);
            backdrop-filter: blur(4px);
        }

        .history-modal-backdrop[hidden] {
            display: none;
        }

        .history-modal {
            width: min(720px, 100%);
            max-height: calc(100vh - 36px);
            overflow-y: auto;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: 0 24px 70px rgba(15, 23, 42, .24);
        }

        .history-modal-header,
        .history-modal-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
        }

        .history-modal-footer {
            justify-content: flex-end;
            border-top: 1px solid var(--border);
            border-bottom: 0;
        }

        .history-modal-header h2 {
            margin: 0;
            color: var(--heading);
            font-size: 16px;
            font-weight: 800;
        }

        .history-modal-header p {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 10px;
        }

        .history-modal-header > button {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            color: var(--secondary);
            background: var(--page-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            cursor: pointer;
        }

        .history-modal-body {
            padding: 16px;
        }

        .history-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .history-detail-item {
            min-height: 70px;
            padding: 11px;
            background: color-mix(in srgb, var(--page-bg) 60%, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: 9px;
        }

        .history-detail-item small {
            display: block;
            color: var(--muted);
            font-size: 9px;
            font-weight: 650;
        }

        .history-detail-item strong {
            display: block;
            margin-top: 6px;
            color: var(--heading);
            font-size: 11px;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .edit-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .edit-grid .full {
            grid-column: 1 / -1;
        }

        .collection-history-page,
        .history-card,
        .history-card-header,
        .history-table-wrap {
            min-width: 0;
            max-width: 100%;
        }

        .history-card-header {
            flex-wrap: wrap;
        }

        .history-table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
        }

        .history-actions {
            flex-wrap: wrap;
        }

        .live-filter-loading {
            position: fixed;
            z-index: 4100;
            inset: 0;
            display: grid;
            place-items: center;
            padding: 18px;
            background: rgba(15, 23, 42, .38);
            backdrop-filter: blur(3px);
        }

        .live-filter-loading[hidden] {
            display: none;
        }

        .live-filter-loading > div {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 14px 18px;
            color: var(--heading);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 18px 55px rgba(15, 23, 42, .2);
            font-size: 11px;
        }

        .live-filter-spinner {
            width: 22px;
            height: 22px;
            border: 3px solid color-mix(in srgb, var(--primary) 18%, var(--border));
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: liveFilterSpin .7s linear infinite;
        }

        @keyframes liveFilterSpin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 1400px) {
            .history-summary-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .history-filter-grid {
                grid-template-columns: repeat(3, minmax(165px, 1fr));
            }
        }

        @media (max-width: 850px) {
            .history-heading,
            .history-card-header,
            .history-table-toolbar,
            .history-pagination {
                align-items: stretch;
                flex-direction: column;
            }

            .history-summary-grid,
            .history-filter-grid,
            .history-detail-grid,
            .edit-grid {
                grid-template-columns: 1fr;
            }

            .edit-grid .full {
                grid-column: auto;
            }

            .history-table-toolbar input {
                width: 100%;
            }

            .history-heading-actions .history-button {
                flex: 1;
            }
        }

        @media (max-width: 980px) {
            .history-filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .history-filter-grid .search-field {
                grid-column: 1 / -1;
            }

            .history-summary-card {
                min-height: 82px;
            }
        }

        @media (max-width: 580px) {
            .business-page-content.collection-history-page {
                padding-left: 8px !important;
                padding-right: 8px !important;
            }

            .history-filter-grid,
            .history-summary-grid {
                grid-template-columns: 1fr !important;
            }

            .history-filter-grid .search-field {
                grid-column: auto;
            }

            .history-heading-actions,
            .history-card-tools,
            .history-heading-actions .history-button,
            .history-card-tools .history-pill {
                width: 100%;
            }

            .history-heading-actions .history-button,
            .history-card-tools .history-pill {
                justify-content: center;
            }

            .history-table-toolbar label,
            .toolbar-live-status {
                width: 100%;
                justify-content: space-between;
            }

            .method-summary-grid {
                grid-template-columns: 1fr;
                padding: 10px;
            }

            .history-modal-backdrop {
                padding: 8px;
            }

            .history-modal {
                width: 100%;
                max-height: calc(100vh - 16px);
                border-radius: 10px;
            }

            .history-modal-footer {
                flex-direction: column-reverse;
            }

            .history-modal-footer .history-button {
                width: 100%;
            }
        }

        @media print {
            .business-sidebar,
            .business-topbar,
            .history-heading-actions,
            .filter-card,
            .method-summary-grid,
            .history-table-toolbar,
            .history-pagination,
            .history-alert,
            .no-print {
                display: none !important;
            }

            .business-main-shell,
            .business-page-content {
                margin: 0 !important;
                padding: 0 !important;
            }

            .history-summary-grid {
                grid-template-columns: repeat(5, 1fr);
            }

            .history-summary-card,
            .history-card {
                box-shadow: none !important;
            }

            .history-table {
                min-width: 0;
                width: 100%;
            }

            .history-table th,
            .history-table td {
                padding: 4px;
                color: #000;
                border: 1px solid #777;
                font-size: 8px;
            }
        }
    </style>

    <script>
    (function () {
        "use strict";

        var dataRows = Array.prototype.slice.call(
            document.querySelectorAll(
                "#collectionHistoryTable tbody tr.history-data-row"
            )
        );

        var state = {
            page: 1,
            size: 50,
            search: document.getElementById("search").value.toLowerCase().trim()
        };

        function decodeRow(button) {
            try {
                var encoded = button.getAttribute("data-row") || "";
                return JSON.parse(
                    decodeURIComponent(
                        Array.prototype.map.call(
                            atob(encoded),
                            function (character) {
                                return "%" +
                                    ("00" + character.charCodeAt(0).toString(16))
                                        .slice(-2);
                            }
                        ).join("")
                    )
                );
            } catch (error) {
                return {};
            }
        }

        function money(value) {
            return "₹" + Number(value || 0).toLocaleString("en-IN", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function filteredRows() {
            if (!state.search) {
                return dataRows;
            }

            return dataRows.filter(function (row) {
                return row.textContent
                    .toLowerCase()
                    .indexOf(state.search) !== -1;
            });
        }

        function renderRows() {
            var rows = filteredRows();
            var totalPages = Math.max(1, Math.ceil(rows.length / state.size));

            if (state.page > totalPages) {
                state.page = totalPages;
            }

            var start = (state.page - 1) * state.size;
            var visibleRows = rows.slice(start, start + state.size);

            dataRows.forEach(function (row) {
                row.hidden = true;
            });

            visibleRows.forEach(function (row, index) {
                row.hidden = false;

                var serial = row.querySelector(".serial-number");
                if (serial) {
                    serial.textContent = start + index + 1;
                }
            });

            document.getElementById("visibleHistoryCount").textContent =
                rows.length.toLocaleString();

            document.getElementById("historyPageInfo").textContent =
                rows.length
                    ? "Showing " + (start + 1) + " to " +
                      (start + visibleRows.length) + " of " +
                      rows.length + " entries"
                    : "Showing 0 to 0 of 0 entries";

            document.getElementById("historyPrevious").disabled =
                state.page <= 1;

            document.getElementById("historyNext").disabled =
                state.page >= totalPages;
        }

        document.getElementById("historyPageSize")
            .addEventListener("change", function (event) {
                state.size = parseInt(event.target.value || 50, 10);
                state.page = 1;
                renderRows();
            });

        var historyFilterForm = document.getElementById("historyFilterForm");
        var historySearch = document.getElementById("search");
        var historyFilterTimer = null;
        var historyInitialSearch = historySearch.value.trim();

        function showHistoryFilterLoading() {
            document.getElementById("historyFilterLoading").hidden = false;
        }

        function submitHistoryFilters(delay) {
            window.clearTimeout(historyFilterTimer);
            historyFilterTimer = window.setTimeout(function () {
                showHistoryFilterLoading();
                historyFilterForm.submit();
            }, delay || 0);
        }

        historySearch.addEventListener("input", function (event) {
            state.search = event.target.value.toLowerCase().trim();
            state.page = 1;
            renderRows();

            if (event.target.value.trim() !== historyInitialSearch) {
                submitHistoryFilters(650);
            }
        });

        document.getElementById("historyPrevious")
            .addEventListener("click", function () {
                if (state.page > 1) {
                    state.page--;
                    renderRows();
                }
            });

        document.getElementById("historyNext")
            .addEventListener("click", function () {
                var rows = filteredRows();

                if (state.page * state.size < rows.length) {
                    state.page++;
                    renderRows();
                }
            });

        var period = document.getElementById("period");
        var fromDate = document.getElementById("from_date");
        var toDate = document.getElementById("to_date");

        function updateDateFields() {
            var enabled = period.value === "between";
            fromDate.disabled = !enabled;
            toDate.disabled = !enabled;
        }

        period.addEventListener("change", function () {
            updateDateFields();

            if (period.value !== "between") {
                submitHistoryFilters(80);
            } else if (fromDate.value && toDate.value) {
                submitHistoryFilters(80);
            }
        });

        [fromDate, toDate].forEach(function (input) {
            input.addEventListener("change", function () {
                if (period.value === "between" && fromDate.value && toDate.value) {
                    submitHistoryFilters(80);
                }
            });
        });

        ["collector_id", "scheme_id", "pay_method"].forEach(function (id) {
            document.getElementById(id).addEventListener("change", function () {
                submitHistoryFilters(80);
            });
        });

        historyFilterForm.addEventListener("submit", function () {
            showHistoryFilterLoading();
        });

        updateDateFields();

        function openModal(id) {
            var modal = document.getElementById(id);
            modal.hidden = false;
            document.body.style.overflow = "hidden";
        }

        function closeModal(id) {
            var modal = document.getElementById(id);
            modal.hidden = true;
            document.body.style.overflow = "";
        }

        document.querySelectorAll("[data-close-modal]")
            .forEach(function (button) {
                button.addEventListener("click", function () {
                    closeModal(button.getAttribute("data-close-modal"));
                });
            });

        document.querySelectorAll(".history-modal-backdrop")
            .forEach(function (backdrop) {
                backdrop.addEventListener("click", function (event) {
                    if (event.target === backdrop) {
                        closeModal(backdrop.id);
                    }
                });
            });

        document.addEventListener("keydown", function (event) {
            if (event.key !== "Escape") {
                return;
            }

            document.querySelectorAll(".history-modal-backdrop:not([hidden])")
                .forEach(function (modal) {
                    closeModal(modal.id);
                });
        });

        document.querySelectorAll(".history-action.view")
            .forEach(function (button) {
                button.addEventListener("click", function () {
                    var row = decodeRow(button);

                    var details = [
                        ["Receipt Number", row.receipt_number],
                        ["Payment Date", row.payment_date],
                        ["Created At", row.created_at],
                        ["Customer", row.customer_name],
                        ["Customer Code", row.customer_code],
                        ["Phone", row.customer_phone],
                        ["Phone 2", row.customer_phone2],
                        ["Scheme", row.scheme_name],
                        ["Scheme Code", row.scheme_code],
                        ["Term", "Term " + (row.term_no || 0)],
                        ["Schedule Date", row.schedule_date],
                        ["Collection Amount", money(row.collection_amount)],
                        ["Advance Amount", money(row.advance_amount)],
                        ["Total Amount", money(row.amount)],
                        ["Payment Method", row.pay_method],
                        ["Collected By", row.collector_name],
                        ["Collector Mobile", row.collector_mobile],
                        ["Payment Details", row.payment_details]
                    ];

                    document.getElementById("historyDetailGrid").innerHTML =
                        details.map(function (detail) {
                            var value = detail[1];

                            if (
                                value === null ||
                                value === undefined ||
                                value === ""
                            ) {
                                value = "—";
                            }

                            var wrapper = document.createElement("div");
                            wrapper.className = "history-detail-item";

                            var label = document.createElement("small");
                            label.textContent = detail[0];

                            var content = document.createElement("strong");
                            content.textContent = String(value);

                            wrapper.appendChild(label);
                            wrapper.appendChild(content);

                            return wrapper.outerHTML;
                        }).join("");

                    document.getElementById("viewReceiptLink").href =
                        "chit-collection-receipt.php?id=" +
                        encodeURIComponent(row.id || 0);

                    openModal("viewHistoryModal");
                });
            });

        document.querySelectorAll(".history-action.edit")
            .forEach(function (button) {
                button.addEventListener("click", function () {
                    var row = decodeRow(button);

                    document.getElementById("editPaymentId").value =
                        row.id || "";

                    document.getElementById("editPaymentDate").value =
                        row.payment_date || "";

                    document.getElementById("editAmount").value =
                        row.amount || "";

                    document.getElementById("editAdvanceAmount").value =
                        row.advance_amount || 0;

                    document.getElementById("editPayMethod").value =
                        row.pay_method || "";

                    document.getElementById("editPaymentDetails").value =
                        row.payment_details || "";

                    document.getElementById("editCollectionSubtitle").textContent =
                        (row.customer_name || "Customer") +
                        " · " +
                        (row.scheme_name || "Scheme") +
                        " · " +
                        (row.receipt_number || "");

                    openModal("editHistoryModal");
                });
            });

        document.querySelectorAll(".delete-history-form")
            .forEach(function (form) {
                form.addEventListener("submit", function (event) {
                    if (
                        !window.confirm(
                            "Delete this collection payment? Pending balances will be recalculated."
                        )
                    ) {
                        event.preventDefault();
                    }
                });
            });

        window.exportCollectionHistory = function () {
            var table = document.getElementById("collectionHistoryTable");
            var clone = table.cloneNode(true);

            clone.querySelectorAll(".no-print").forEach(function (element) {
                element.remove();
            });

            clone.querySelectorAll("tr[hidden]").forEach(function (row) {
                row.hidden = false;
            });

            var html =
                '<html><head><meta charset="UTF-8"></head><body>' +
                '<h2>Collection History</h2>' +
                clone.outerHTML +
                '</body></html>';

            var blob = new Blob([html], {
                type: "application/vnd.ms-excel;charset=utf-8;"
            });

            var url = URL.createObjectURL(blob);
            var link = document.createElement("a");

            link.href = url;
            link.download = <?= json_encode(cc_export_filename('collection_history')) ?>;
            document.body.appendChild(link);
            link.click();
            link.remove();

            window.setTimeout(function () {
                URL.revokeObjectURL(url);
            }, 500);
        };

        renderRows();
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
