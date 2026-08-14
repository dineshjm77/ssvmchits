<?php
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/includes/business-auth.php';

$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);

if (!function_exists('tr_h')) {
    function tr_h($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('tr_money')) {
    function tr_money($value)
    {
        return number_format((float)$value, 2);
    }
}

if (!function_exists('tr_business_id')) {
    function tr_business_id()
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('tr_branch_id')) {
    function tr_branch_id()
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

if (!function_exists('tr_can_view')) {
    function tr_can_view(PDO $pdo)
    {
        if (
            !empty($_SESSION['is_business_admin']) ||
            !empty($_SESSION['business_user']['is_business_admin'])
        ) {
            return true;
        }

        if (function_exists('business_can')) {
            return (
                business_can($pdo, 'telecaller_reports.view') ||
                business_can($pdo, 'reports.view') ||
                business_can($pdo, 'call_reports.view') ||
                business_can($pdo, 'payments.view')
            );
        }

        return true;
    }
}

if (!function_exists('tr_table_exists')) {
    function tr_table_exists(PDO $pdo, $table)
    {
        static $cache = array();

        if (array_key_exists($table, $cache)) {
            return $cache[$table];
        }

        try {
            $statement = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));
            $cache[$table] = (bool)$statement->fetchColumn();
        } catch (Exception $exception) {
            $cache[$table] = false;
        }

        return $cache[$table];
    }
}

if (!function_exists('tr_columns')) {
    function tr_columns(PDO $pdo, $table)
    {
        static $cache = array();

        if (isset($cache[$table])) {
            return $cache[$table];
        }

        $cache[$table] = array();

        try {
            $safeTable = str_replace('`', '``', $table);
            $rows = $pdo->query("SHOW COLUMNS FROM `{$safeTable}`")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $cache[$table][(string)$row['Field']] = true;
            }
        } catch (Exception $exception) {
            $cache[$table] = array();
        }

        return $cache[$table];
    }
}

if (!function_exists('tr_first_table')) {
    function tr_first_table(PDO $pdo, array $tables)
    {
        foreach ($tables as $table) {
            if (tr_table_exists($pdo, $table)) {
                return $table;
            }
        }

        return '';
    }
}

if (!function_exists('tr_first_column')) {
    function tr_first_column(PDO $pdo, $table, array $columns)
    {
        $available = tr_columns($pdo, $table);

        foreach ($columns as $column) {
            if (isset($available[$column])) {
                return $column;
            }
        }

        return '';
    }
}

if (!function_exists('tr_date_value')) {
    function tr_date_value($value, $fallback)
    {
        $value = trim((string)$value);

        if ($value === '') {
            return $fallback;
        }

        $date = DateTime::createFromFormat('Y-m-d', $value);

        return ($date && $date->format('Y-m-d') === $value)
            ? $value
            : $fallback;
    }
}

if (!function_exists('tr_status_name')) {
    function tr_status_name($status)
    {
        $labels = array(
            'call_not_picked' => 'Call Not Picked',
            'callback' => 'Callback',
            'expected_payment' => 'Expected Payment',
            'forward_collection' => 'Forwarded to Collection',
            'paid' => 'Paid',
            'not_interested' => 'Not Interested',
            'wrong_number' => 'Wrong Number'
        );

        return $labels[$status] ?? ucwords(str_replace('_', ' ', (string)$status));
    }
}

if (!function_exists('tr_status_class')) {
    function tr_status_class($status)
    {
        $classes = array(
            'call_not_picked' => 'danger',
            'callback' => 'primary',
            'expected_payment' => 'warning',
            'forward_collection' => 'success',
            'paid' => 'success',
            'not_interested' => 'neutral',
            'wrong_number' => 'danger'
        );

        return $classes[$status] ?? 'neutral';
    }
}

if (!tr_can_view($pdo)) {
    http_response_code(403);
    exit('You do not have permission to view the Telecaller Report.');
}

$businessId = tr_business_id();
$branchId = tr_branch_id();

if ($businessId <= 0 || $branchId <= 0) {
    http_response_code(400);
    exit('Select a valid business branch first.');
}

$today = date('Y-m-d');
$fromDate = tr_date_value($_GET['from_date'] ?? '', $today);
$toDate = tr_date_value($_GET['to_date'] ?? '', $today);

if ($fromDate > $toDate) {
    $temporaryDate = $fromDate;
    $fromDate = $toDate;
    $toDate = $temporaryDate;
}

$staffId = max(0, (int)($_GET['staff_id'] ?? 0));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$searchFilter = trim((string)($_GET['search'] ?? ''));

/* --------------------------------------------------------------------------
   CURRENT AND OLD TABLE NAME SUPPORT
-------------------------------------------------------------------------- */
$userTable = tr_first_table($pdo, array('users', 'tbl_users'));
$roleTable = tr_first_table($pdo, array('roles', 'tbl_role'));
$customerTable = tr_first_table($pdo, array('customers', 'tbl_customer'));
$schemeTable = tr_first_table($pdo, array('chit_schemes', 'tbl_scheme'));
$termTable = tr_first_table($pdo, array('chit_scheme_terms', 'tbl_scheme_details'));
$assignmentTable = tr_first_table(
    $pdo,
    array('tbl_pending_customer_assignments', 'pending_customer_assignments')
);
$remarkTable = tr_first_table(
    $pdo,
    array('tbl_customer_call_remarks', 'customer_call_remarks')
);

$userColumns = $userTable !== '' ? tr_columns($pdo, $userTable) : array();
$roleColumns = $roleTable !== '' ? tr_columns($pdo, $roleTable) : array();
$customerColumns = $customerTable !== '' ? tr_columns($pdo, $customerTable) : array();
$schemeColumns = $schemeTable !== '' ? tr_columns($pdo, $schemeTable) : array();
$termColumns = $termTable !== '' ? tr_columns($pdo, $termTable) : array();
$assignmentColumns = $assignmentTable !== '' ? tr_columns($pdo, $assignmentTable) : array();
$remarkColumns = $remarkTable !== '' ? tr_columns($pdo, $remarkTable) : array();

$userNameColumn = $userTable !== ''
    ? tr_first_column($pdo, $userTable, array('name', 'first_name', 'username'))
    : '';

$userMobileColumn = $userTable !== ''
    ? tr_first_column($pdo, $userTable, array('mobile', 'phone', 'phone_number'))
    : '';

$userRoleColumn = $userTable !== ''
    ? tr_first_column($pdo, $userTable, array('role_id', 'user_role_id'))
    : '';

$roleNameColumn = $roleTable !== ''
    ? tr_first_column($pdo, $roleTable, array('role_name', 'name'))
    : '';

$customerNameColumn = $customerTable !== ''
    ? tr_first_column($pdo, $customerTable, array('name', 'customer_name'))
    : '';

$customerPhoneColumn = $customerTable !== ''
    ? tr_first_column($pdo, $customerTable, array('phone', 'mobile'))
    : '';

$customerPhone2Column = $customerTable !== ''
    ? tr_first_column($pdo, $customerTable, array('phone2', 'alternate_phone'))
    : '';

$customerWhatsappColumn = $customerTable !== ''
    ? tr_first_column($pdo, $customerTable, array('whatsapp', 'whatsapp_number'))
    : '';

$schemeNameColumn = $schemeTable !== ''
    ? tr_first_column($pdo, $schemeTable, array('scheme_name', 'name'))
    : '';

$schemeAmountColumn = $schemeTable !== ''
    ? tr_first_column($pdo, $schemeTable, array('scheme_amount', 'amount'))
    : '';

$termIdColumn = $termTable !== ''
    ? tr_first_column($pdo, $termTable, array('id', 'scheme_detail_id'))
    : '';

$termNoColumn = $termTable !== ''
    ? tr_first_column($pdo, $termTable, array('term_no', 'chit_no', 'month_no'))
    : '';

$telecallers = array();
$records = array();
$assignedRecords = array();
$pageWarnings = array();

/* --------------------------------------------------------------------------
   TELECALLER LIST
-------------------------------------------------------------------------- */
if ($userTable !== '' && $userNameColumn !== '') {
    try {
        $select = array(
            'u.id',
            "u.`{$userNameColumn}` AS name",
            $userMobileColumn !== ''
                ? "COALESCE(u.`{$userMobileColumn}`, '') AS mobile"
                : "'' AS mobile"
        );

        $joins = array();
        $where = array('1 = 1');
        $params = array();

        if (isset($userColumns['business_id'])) {
            $where[] = 'u.business_id = ?';
            $params[] = $businessId;
        }

        if (isset($userColumns['branch_id'])) {
            $where[] = '(u.branch_id = ? OR u.branch_id IS NULL OR u.branch_id = 0)';
            $params[] = $branchId;
        }

        if (isset($userColumns['status'])) {
            $where[] = "LOWER(TRIM(CAST(u.status AS CHAR))) IN ('1','active','yes','enabled')";
        }

        if (isset($userColumns['deleted_at'])) {
            $where[] = 'u.deleted_at IS NULL';
        }

        if (
            $roleTable !== '' &&
            $userRoleColumn !== '' &&
            $roleNameColumn !== ''
        ) {
            $joins[] = "
                LEFT JOIN `{$roleTable}` r
                    ON r.id = u.`{$userRoleColumn}`
            ";

            $select[] = "COALESCE(r.`{$roleNameColumn}`, '') AS role_name";

            $where[] = "(
                LOWER(COALESCE(r.`{$roleNameColumn}`, '')) LIKE '%tele%'
                OR LOWER(COALESCE(r.`{$roleNameColumn}`, '')) LIKE '%call%'
            )";
        } else {
            $select[] = "'' AS role_name";
        }

        $sql = "
            SELECT " . implode(', ', $select) . "
            FROM `{$userTable}` u
            " . implode(' ', $joins) . "
            WHERE " . implode(' AND ', $where) . "
            ORDER BY u.`{$userNameColumn}` ASC
        ";

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $telecallers = $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $exception) {
        $pageWarnings[] = 'Telecaller users could not be loaded: ' . $exception->getMessage();
    }
}

/* --------------------------------------------------------------------------
   CALL REMARK REPORT
-------------------------------------------------------------------------- */
if ($remarkTable !== '') {
    try {
        $createdColumn = tr_first_column(
            $pdo,
            $remarkTable,
            array('created_at', 'call_date', 'updated_at')
        );

        $actionColumn = tr_first_column(
            $pdo,
            $remarkTable,
            array('action_type', 'call_status', 'status')
        );

        $staffColumn = tr_first_column(
            $pdo,
            $remarkTable,
            array('staff_id', 'telecaller_id', 'user_id')
        );

        $remarkCustomerNameColumn = tr_first_column(
            $pdo,
            $remarkTable,
            array('customer_name')
        );

        $remarkPhoneColumn = tr_first_column(
            $pdo,
            $remarkTable,
            array('phone', 'customer_phone')
        );

        $remarkSchemeNameColumn = tr_first_column(
            $pdo,
            $remarkTable,
            array('scheme_name')
        );

        $remarkTextColumn = tr_first_column(
            $pdo,
            $remarkTable,
            array('remark', 'remarks', 'notes')
        );

        if ($createdColumn === '' || $actionColumn === '') {
            throw new Exception(
                'The call remarks table needs a date column and action/status column.'
            );
        }

        $select = array(
            'r.id',
            $staffColumn !== ''
                ? "COALESCE(r.`{$staffColumn}`, 0) AS staff_id"
                : '0 AS staff_id',
            $actionColumn !== ''
                ? "COALESCE(r.`{$actionColumn}`, '') AS action_type"
                : "'' AS action_type",
            $remarkCustomerNameColumn !== ''
                ? "COALESCE(r.`{$remarkCustomerNameColumn}`, '') AS customer_name"
                : "'' AS customer_name",
            $remarkPhoneColumn !== ''
                ? "COALESCE(r.`{$remarkPhoneColumn}`, '') AS phone"
                : "'' AS phone",
            $remarkSchemeNameColumn !== ''
                ? "COALESCE(r.`{$remarkSchemeNameColumn}`, '') AS scheme_name"
                : "'' AS scheme_name",
            $remarkTextColumn !== ''
                ? "COALESCE(r.`{$remarkTextColumn}`, '') AS remark"
                : "'' AS remark",
            isset($remarkColumns['callback_datetime'])
                ? "r.callback_datetime"
                : 'NULL AS callback_datetime',
            isset($remarkColumns['expected_payment_date'])
                ? "r.expected_payment_date"
                : 'NULL AS expected_payment_date',
            isset($remarkColumns['actual_payable'])
                ? 'COALESCE(r.actual_payable, 0) AS actual_payable'
                : '0 AS actual_payable',
            isset($remarkColumns['paid_amount'])
                ? 'COALESCE(r.paid_amount, 0) AS paid_amount'
                : '0 AS paid_amount',
            isset($remarkColumns['balance_amount'])
                ? 'COALESCE(r.balance_amount, 0) AS balance_amount'
                : '0 AS balance_amount',
            "r.`{$createdColumn}` AS created_at"
        );

        $joins = array();
        $where = array("DATE(r.`{$createdColumn}`) BETWEEN ? AND ?");
        $params = array($fromDate, $toDate);

        if (isset($remarkColumns['business_id'])) {
            $where[] = 'r.business_id = ?';
            $params[] = $businessId;
        }

        if (isset($remarkColumns['branch_id'])) {
            $where[] = 'r.branch_id = ?';
            $params[] = $branchId;
        }

        if ($userTable !== '' && $staffColumn !== '' && $userNameColumn !== '') {
            $joins[] = "
                LEFT JOIN `{$userTable}` u
                    ON u.id = r.`{$staffColumn}`
            ";

            $select[] = "COALESCE(u.`{$userNameColumn}`, '') AS telecaller_name";
            $select[] = $userMobileColumn !== ''
                ? "COALESCE(u.`{$userMobileColumn}`, '') AS telecaller_mobile"
                : "'' AS telecaller_mobile";
        } else {
            $select[] = "'' AS telecaller_name";
            $select[] = "'' AS telecaller_mobile";
        }

        if ($staffId > 0 && $staffColumn !== '') {
            $where[] = "r.`{$staffColumn}` = ?";
            $params[] = $staffId;
        }

        if ($statusFilter !== '') {
            $where[] = "r.`{$actionColumn}` = ?";
            $params[] = $statusFilter;
        }

        if ($searchFilter !== '') {
            $searchParts = array();
            $searchValue = '%' . $searchFilter . '%';

            if ($remarkCustomerNameColumn !== '') {
                $searchParts[] = "r.`{$remarkCustomerNameColumn}` LIKE ?";
                $params[] = $searchValue;
            }

            if ($remarkPhoneColumn !== '') {
                $searchParts[] = "r.`{$remarkPhoneColumn}` LIKE ?";
                $params[] = $searchValue;
            }

            if ($remarkSchemeNameColumn !== '') {
                $searchParts[] = "r.`{$remarkSchemeNameColumn}` LIKE ?";
                $params[] = $searchValue;
            }

            if ($remarkTextColumn !== '') {
                $searchParts[] = "r.`{$remarkTextColumn}` LIKE ?";
                $params[] = $searchValue;
            }

            if ($userTable !== '' && $staffColumn !== '' && $userNameColumn !== '') {
                $searchParts[] = "u.`{$userNameColumn}` LIKE ?";
                $params[] = $searchValue;
            }

            if ($searchParts) {
                $where[] = '(' . implode(' OR ', $searchParts) . ')';
            }
        }

        $sql = "
            SELECT " . implode(', ', $select) . "
            FROM `{$remarkTable}` r
            " . implode(' ', $joins) . "
            WHERE " . implode(' AND ', $where) . "
            ORDER BY r.`{$createdColumn}` DESC, r.id DESC
        ";

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $records = $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $exception) {
        $pageWarnings[] = 'Call remark records could not be loaded: ' . $exception->getMessage();
    }
} else {
    $pageWarnings[] = 'The customer call remarks table is not available yet.';
}

/* --------------------------------------------------------------------------
   ASSIGNED CUSTOMER REPORT
-------------------------------------------------------------------------- */
if (
    $assignmentTable !== '' &&
    $customerTable !== '' &&
    $schemeTable !== ''
) {
    try {
        $assignedDateColumn = tr_first_column(
            $pdo,
            $assignmentTable,
            array('assigned_at', 'created_at', 'assignment_date')
        );

        $assignedStaffColumn = tr_first_column(
            $pdo,
            $assignmentTable,
            array('assigned_staff_id', 'staff_id', 'telecaller_id')
        );

        $assignedCustomerColumn = tr_first_column(
            $pdo,
            $assignmentTable,
            array('customer_id')
        );

        $assignedSchemeColumn = tr_first_column(
            $pdo,
            $assignmentTable,
            array('scheme_id')
        );

        $assignedTermColumn = tr_first_column(
            $pdo,
            $assignmentTable,
            array('scheme_detail_id', 'term_id')
        );

        if (
            $assignedDateColumn === '' ||
            $assignedStaffColumn === '' ||
            $assignedCustomerColumn === '' ||
            $assignedSchemeColumn === ''
        ) {
            throw new Exception('The assignment table does not contain the required assignment columns.');
        }

        $select = array(
            'a.id',
            "a.`{$assignedDateColumn}` AS assigned_at",
            "a.`{$assignedStaffColumn}` AS assigned_staff_id",
            "a.`{$assignedCustomerColumn}` AS customer_id",
            "a.`{$assignedSchemeColumn}` AS scheme_id",
            isset($assignmentColumns['actual_payable'])
                ? 'COALESCE(a.actual_payable, 0) AS actual_payable'
                : '0 AS actual_payable',
            isset($assignmentColumns['paid_amount'])
                ? 'COALESCE(a.paid_amount, 0) AS paid_amount'
                : '0 AS paid_amount',
            isset($assignmentColumns['balance_amount'])
                ? 'COALESCE(a.balance_amount, 0) AS balance_amount'
                : '0 AS balance_amount',
            "COALESCE(c.`{$customerNameColumn}`, '') AS customer_name",
            $customerPhoneColumn !== ''
                ? "COALESCE(c.`{$customerPhoneColumn}`, '') AS phone"
                : "'' AS phone",
            $customerPhone2Column !== ''
                ? "COALESCE(c.`{$customerPhone2Column}`, '') AS phone2"
                : "'' AS phone2",
            $customerWhatsappColumn !== ''
                ? "COALESCE(c.`{$customerWhatsappColumn}`, '') AS whatsapp"
                : "'' AS whatsapp",
            "COALESCE(s.`{$schemeNameColumn}`, '') AS scheme_name",
            $schemeAmountColumn !== ''
                ? "COALESCE(s.`{$schemeAmountColumn}`, 0) AS scheme_amount"
                : '0 AS scheme_amount'
        );

        $joins = array(
            "
            LEFT JOIN `{$customerTable}` c
                ON c.id = a.`{$assignedCustomerColumn}`
            ",
            "
            LEFT JOIN `{$schemeTable}` s
                ON s.id = a.`{$assignedSchemeColumn}`
            "
        );

        if ($userTable !== '' && $userNameColumn !== '') {
            $joins[] = "
                LEFT JOIN `{$userTable}` u
                    ON u.id = a.`{$assignedStaffColumn}`
            ";

            $select[] = "COALESCE(u.`{$userNameColumn}`, '') AS assigned_staff_name";
            $select[] = $userMobileColumn !== ''
                ? "COALESCE(u.`{$userMobileColumn}`, '') AS assigned_staff_mobile"
                : "'' AS assigned_staff_mobile";
        } else {
            $select[] = "'' AS assigned_staff_name";
            $select[] = "'' AS assigned_staff_mobile";
        }

        if (
            $termTable !== '' &&
            $assignedTermColumn !== '' &&
            $termIdColumn !== ''
        ) {
            $joins[] = "
                LEFT JOIN `{$termTable}` t
                    ON t.`{$termIdColumn}` = a.`{$assignedTermColumn}`
            ";

            $select[] = $termNoColumn !== ''
                ? "COALESCE(t.`{$termNoColumn}`, '') AS term_no"
                : "'' AS term_no";
        } else {
            $select[] = "'' AS term_no";
        }

        $where = array(
            "DATE(a.`{$assignedDateColumn}`) BETWEEN ? AND ?"
        );

        $params = array($fromDate, $toDate);

        if (isset($assignmentColumns['business_id'])) {
            $where[] = 'a.business_id = ?';
            $params[] = $businessId;
        }

        if (isset($assignmentColumns['branch_id'])) {
            $where[] = 'a.branch_id = ?';
            $params[] = $branchId;
        }

        if (isset($assignmentColumns['status'])) {
            $where[] = "LOWER(TRIM(CAST(a.status AS CHAR))) IN ('1','active','yes','enabled')";
        }

        if (isset($assignmentColumns['assigned_staff_type'])) {
            $where[] = "LOWER(TRIM(a.assigned_staff_type)) = 'telecaller'";
        }

        if ($staffId > 0) {
            $where[] = "a.`{$assignedStaffColumn}` = ?";
            $params[] = $staffId;
        }

        if ($searchFilter !== '') {
            $searchValue = '%' . $searchFilter . '%';
            $searchParts = array(
                "c.`{$customerNameColumn}` LIKE ?",
                "s.`{$schemeNameColumn}` LIKE ?"
            );

            $params[] = $searchValue;
            $params[] = $searchValue;

            if ($customerPhoneColumn !== '') {
                $searchParts[] = "c.`{$customerPhoneColumn}` LIKE ?";
                $params[] = $searchValue;
            }

            if ($customerPhone2Column !== '') {
                $searchParts[] = "c.`{$customerPhone2Column}` LIKE ?";
                $params[] = $searchValue;
            }

            if ($customerWhatsappColumn !== '') {
                $searchParts[] = "c.`{$customerWhatsappColumn}` LIKE ?";
                $params[] = $searchValue;
            }

            if ($userTable !== '' && $userNameColumn !== '') {
                $searchParts[] = "u.`{$userNameColumn}` LIKE ?";
                $params[] = $searchValue;
            }

            $where[] = '(' . implode(' OR ', $searchParts) . ')';
        }

        $sql = "
            SELECT " . implode(', ', $select) . "
            FROM `{$assignmentTable}` a
            " . implode(' ', $joins) . "
            WHERE " . implode(' AND ', $where) . "
            ORDER BY a.`{$assignedDateColumn}` DESC, a.id DESC
        ";

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $assignedRecords = $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $exception) {
        $pageWarnings[] = 'Assigned customers could not be loaded: ' . $exception->getMessage();
    }
} else {
    $pageWarnings[] = 'The telecaller assignment table is not available yet.';
}

/* --------------------------------------------------------------------------
   SUMMARY TOTALS
-------------------------------------------------------------------------- */
$totalUpdates = count($records);
$totalNotPicked = 0;
$totalCallback = 0;
$totalExpectedPayment = 0;
$totalForwarded = 0;

foreach ($records as $record) {
    $action = (string)($record['action_type'] ?? '');

    if ($action === 'call_not_picked') {
        $totalNotPicked++;
    } elseif ($action === 'callback') {
        $totalCallback++;
    } elseif ($action === 'expected_payment') {
        $totalExpectedPayment++;
    } elseif ($action === 'forward_collection') {
        $totalForwarded++;
    }
}

$totalAssignedCustomers = count($assignedRecords);
$totalAssignedPayable = 0;
$totalAssignedPaid = 0;
$totalAssignedBalance = 0;

foreach ($assignedRecords as $assignedRecord) {
    $totalAssignedPayable += (float)($assignedRecord['actual_payable'] ?? 0);
    $totalAssignedPaid += (float)($assignedRecord['paid_amount'] ?? 0);
    $totalAssignedBalance += (float)($assignedRecord['balance_amount'] ?? 0);
}

$pageTitle = 'Telecaller Report';
$pageHeading = 'Telecaller Report';

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content telecaller-report-page">
        <section class="report-heading">
            <div>
                <h1><i class="bi bi-headset"></i> Telecaller Report</h1>
                <p>
                    View assigned customers, call updates, callback details and
                    expected collections.
                </p>
            </div>

            <div class="report-heading-actions">
                <button type="button" class="report-button success" onclick="window.print()">
                    <i class="bi bi-printer-fill"></i>
                    Print
                </button>

                <button type="button" class="report-button primary" onclick="exportTelecallerReport()">
                    <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                    Export Report
                </button>
            </div>
        </section>

        <?php if ($pageWarnings): ?>
            <section class="report-warning">
                <strong><i class="bi bi-exclamation-triangle-fill"></i> Report notice</strong>

                <?php foreach ($pageWarnings as $warning): ?>
                    <span><?= tr_h($warning) ?></span>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <section class="report-summary-grid">
            <article class="report-summary-card blue">
                <span><i class="bi bi-telephone-fill"></i></span>
                <div>
                    <small>Total Updates</small>
                    <strong><?= number_format($totalUpdates) ?></strong>
                </div>
            </article>

            <article class="report-summary-card purple">
                <span><i class="bi bi-person-check-fill"></i></span>
                <div>
                    <small>Assigned Customers</small>
                    <strong><?= number_format($totalAssignedCustomers) ?></strong>
                </div>
            </article>

            <article class="report-summary-card red">
                <span><i class="bi bi-telephone-x-fill"></i></span>
                <div>
                    <small>Call Not Picked</small>
                    <strong><?= number_format($totalNotPicked) ?></strong>
                </div>
            </article>

            <article class="report-summary-card blue">
                <span><i class="bi bi-clock-fill"></i></span>
                <div>
                    <small>Callbacks</small>
                    <strong><?= number_format($totalCallback) ?></strong>
                </div>
            </article>

            <article class="report-summary-card orange">
                <span><i class="bi bi-calendar-check-fill"></i></span>
                <div>
                    <small>Expected Payment</small>
                    <strong><?= number_format($totalExpectedPayment) ?></strong>
                </div>
            </article>

            <article class="report-summary-card green">
                <span><i class="bi bi-send-fill"></i></span>
                <div>
                    <small>Forwarded</small>
                    <strong><?= number_format($totalForwarded) ?></strong>
                </div>
            </article>
        </section>

        <section class="report-card report-filter-card">
            <div class="report-card-header">
                <div>
                    <h2><i class="bi bi-funnel-fill"></i> Filter Telecaller Report</h2>
                    <p>Filter by date, telecaller, call status and customer details.</p>
                </div>

                <a href="<?= tr_h(basename($_SERVER['PHP_SELF'])) ?>" class="report-button neutral">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Reset
                </a>
            </div>

            <form method="get" class="report-filter-grid">
                <div class="report-field">
                    <label for="from_date">From Date</label>
                    <input
                        type="date"
                        id="from_date"
                        name="from_date"
                        value="<?= tr_h($fromDate) ?>"
                    >
                </div>

                <div class="report-field">
                    <label for="to_date">To Date</label>
                    <input
                        type="date"
                        id="to_date"
                        name="to_date"
                        value="<?= tr_h($toDate) ?>"
                    >
                </div>

                <div class="report-field">
                    <label for="staff_id">Telecaller</label>
                    <select id="staff_id" name="staff_id">
                        <option value="0">All Telecallers</option>

                        <?php foreach ($telecallers as $telecaller): ?>
                            <option
                                value="<?= (int)$telecaller['id'] ?>"
                                <?= $staffId === (int)$telecaller['id'] ? 'selected' : '' ?>
                            >
                                <?= tr_h($telecaller['name']) ?>
                                <?= trim((string)$telecaller['mobile']) !== ''
                                    ? ' - ' . tr_h($telecaller['mobile'])
                                    : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="report-field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All Status</option>
                        <option value="call_not_picked" <?= $statusFilter === 'call_not_picked' ? 'selected' : '' ?>>
                            Call Not Picked
                        </option>
                        <option value="callback" <?= $statusFilter === 'callback' ? 'selected' : '' ?>>
                            Callback
                        </option>
                        <option value="expected_payment" <?= $statusFilter === 'expected_payment' ? 'selected' : '' ?>>
                            Expected Payment
                        </option>
                        <option value="forward_collection" <?= $statusFilter === 'forward_collection' ? 'selected' : '' ?>>
                            Forwarded to Collection
                        </option>
                        <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>
                            Paid
                        </option>
                    </select>
                </div>

                <div class="report-field search-field">
                    <label for="search">Search</label>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="<?= tr_h($searchFilter) ?>"
                        placeholder="Customer, phone, scheme, remark or staff"
                    >
                </div>

                <button type="submit" class="report-button primary filter-button">
                    <i class="bi bi-search"></i>
                    Filter
                </button>
            </form>
        </section>

        <section class="report-card">
            <div class="report-card-header">
                <div>
                    <h2><i class="bi bi-person-lines-fill"></i> Assigned Customers List</h2>
                    <p>Customers assigned to telecallers for the selected period.</p>
                </div>

                <div class="report-header-tools">
                    <span class="report-pill">
                        <?= number_format($totalAssignedCustomers) ?> Assigned
                    </span>

                    <span class="report-pill success">
                        Balance ₹<?= tr_money($totalAssignedBalance) ?>
                    </span>

                    <button type="button" class="report-button primary" onclick="exportAssignedCustomers()">
                        <i class="bi bi-download"></i>
                        Export Assigned
                    </button>
                </div>
            </div>

            <div class="report-table-toolbar">
                <label>
                    Show
                    <select data-table-size="assignedTable">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50" selected>50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>

                <div>
                    <span>Search:</span>
                    <input type="search" data-table-search="assignedTable">
                </div>
            </div>

            <div class="report-table-wrap">
                <table id="assignedTable" class="report-table">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Assigned Date</th>
                        <th>Telecaller</th>
                        <th>Customer</th>
                        <th>Phone 1</th>
                        <th>Phone 2</th>
                        <th>WhatsApp</th>
                        <th>Scheme</th>
                        <th>Term No</th>
                        <th>Actual Payable</th>
                        <th>Paid</th>
                        <th>Balance</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($assignedRecords): ?>
                        <?php foreach ($assignedRecords as $index => $assigned): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= tr_h($assigned['assigned_at']) ?></td>
                                <td>
                                    <strong><?= tr_h($assigned['assigned_staff_name']) ?></strong>
                                    <small><?= tr_h($assigned['assigned_staff_mobile']) ?></small>
                                </td>
                                <td><strong><?= tr_h($assigned['customer_name']) ?></strong></td>
                                <td><?= tr_h($assigned['phone']) ?></td>
                                <td><?= tr_h($assigned['phone2']) ?></td>
                                <td><?= tr_h($assigned['whatsapp']) ?></td>
                                <td><?= tr_h($assigned['scheme_name']) ?></td>
                                <td><?= tr_h($assigned['term_no']) ?></td>
                                <td>₹<?= tr_money($assigned['actual_payable']) ?></td>
                                <td>₹<?= tr_money($assigned['paid_amount']) ?></td>
                                <td class="danger-text">₹<?= tr_money($assigned['balance_amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="12">No assigned customer records found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>

                    <?php if ($assignedRecords): ?>
                        <tfoot>
                        <tr>
                            <th colspan="9">Total</th>
                            <th>₹<?= tr_money($totalAssignedPayable) ?></th>
                            <th>₹<?= tr_money($totalAssignedPaid) ?></th>
                            <th>₹<?= tr_money($totalAssignedBalance) ?></th>
                        </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>

            <div class="report-pagination" data-table-pagination="assignedTable">
                <span>Showing 0 to 0 of 0 entries</span>
                <div>
                    <button type="button" data-page-previous>Previous</button>
                    <button type="button" data-page-next>Next</button>
                </div>
            </div>
        </section>

        <section class="report-card">
            <div class="report-card-header">
                <div>
                    <h2><i class="bi bi-list-check"></i> Telecaller Report List</h2>
                    <p>Call status, callback, expected payment and forwarded customer remarks.</p>
                </div>

                <span class="report-pill">
                    <?= number_format(count($records)) ?> Records
                </span>
            </div>

            <div class="report-table-toolbar">
                <label>
                    Show
                    <select data-table-size="telecallerTable">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50" selected>50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>

                <div>
                    <span>Search:</span>
                    <input type="search" data-table-search="telecallerTable">
                </div>
            </div>

            <div class="report-table-wrap">
                <table id="telecallerTable" class="report-table">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Date</th>
                        <th>Telecaller</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Scheme</th>
                        <th>Status</th>
                        <th>Remark</th>
                        <th>Callback</th>
                        <th>Expected Payment</th>
                        <th>Actual Payable</th>
                        <th>Paid</th>
                        <th>Balance</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($records): ?>
                        <?php foreach ($records as $index => $record): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= tr_h($record['created_at']) ?></td>
                                <td>
                                    <strong><?= tr_h($record['telecaller_name']) ?></strong>
                                    <small><?= tr_h($record['telecaller_mobile']) ?></small>
                                </td>
                                <td><strong><?= tr_h($record['customer_name']) ?></strong></td>
                                <td><?= tr_h($record['phone']) ?></td>
                                <td><?= tr_h($record['scheme_name']) ?></td>
                                <td>
                                    <span class="status-badge <?= tr_h(tr_status_class($record['action_type'])) ?>">
                                        <?= tr_h(tr_status_name($record['action_type'])) ?>
                                    </span>
                                </td>
                                <td class="remark-cell" title="<?= tr_h($record['remark']) ?>">
                                    <?= tr_h($record['remark']) ?>
                                </td>
                                <td>
                                    <?= !empty($record['callback_datetime'])
                                        && $record['callback_datetime'] !== '0000-00-00 00:00:00'
                                        ? tr_h($record['callback_datetime'])
                                        : '—' ?>
                                </td>
                                <td>
                                    <?= !empty($record['expected_payment_date'])
                                        && $record['expected_payment_date'] !== '0000-00-00'
                                        ? tr_h($record['expected_payment_date'])
                                        : '—' ?>
                                </td>
                                <td>₹<?= tr_money($record['actual_payable']) ?></td>
                                <td>₹<?= tr_money($record['paid_amount']) ?></td>
                                <td class="danger-text">₹<?= tr_money($record['balance_amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="13">No telecaller report records found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="report-pagination" data-table-pagination="telecallerTable">
                <span>Showing 0 to 0 of 0 entries</span>
                <div>
                    <button type="button" data-page-previous>Previous</button>
                    <button type="button" data-page-next>Next</button>
                </div>
            </div>
        </section>
    </main>

    <style>
        .report-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: var(--section-gap, 14px);
            margin-bottom: var(--section-gap, 14px);
        }

        .report-heading h1 {
            margin: 0;
            color: var(--heading);
            font-size: var(--page-heading-size, 23px);
            font-weight: 800;
            letter-spacing: -.025em;
        }

        .report-heading h1 i {
            margin-right: 6px;
            color: var(--primary);
        }

        .report-heading p {
            margin: 6px 0 0;
            color: var(--secondary);
            font-size: var(--paragraph-size, 11px);
        }

        .report-heading-actions,
        .report-header-tools {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .report-button {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 12px;
            color: var(--text);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            cursor: pointer;
            text-decoration: none;
            font-size: var(--button-text-size, 10px);
            font-weight: 750;
        }

        .report-button.primary {
            color: #fff;
            background: var(--primary);
            border-color: var(--primary);
        }

        .report-button.success {
            color: #fff;
            background: var(--success);
            border-color: var(--success);
        }

        .report-button.neutral {
            color: var(--secondary);
            background: var(--card-bg);
        }

        .report-warning {
            display: flex;
            flex-direction: column;
            gap: 5px;
            margin-bottom: var(--section-gap, 14px);
            padding: 12px 14px;
            color: #8a5a00;
            background: #fff7df;
            border: 1px solid #f1d58a;
            border-radius: var(--card-radius);
            font-size: var(--paragraph-size, 11px);
        }

        .report-warning strong {
            color: #6e4500;
        }

        .report-summary-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: var(--summary-card-gap, 12px);
            margin-bottom: var(--section-gap, 14px);
        }

        .report-summary-card {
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

        .report-summary-card > span {
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 50%;
            font-size: 17px;
        }

        .report-summary-card.blue > span {
            background: linear-gradient(135deg, #3180fb, #1769f6);
        }

        .report-summary-card.green > span {
            background: linear-gradient(135deg, #1bc97d, #0aa85d);
        }

        .report-summary-card.red > span {
            background: linear-gradient(135deg, #f06464, #d92d20);
        }

        .report-summary-card.orange > span {
            background: linear-gradient(135deg, #ffad2c, #ff7900);
        }

        .report-summary-card.purple > span {
            background: linear-gradient(135deg, #7a4df5, #5b2df4);
        }

        .report-summary-card > div {
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .report-summary-card small {
            color: var(--summary-label-color, var(--secondary));
            font-size: var(--summary-label-size, 10px);
            font-weight: 650;
        }

        .report-summary-card strong {
            margin-top: 7px;
            color: var(--summary-value-color, var(--heading));
            font-size: var(--summary-value-size, 20px);
            line-height: 1;
            font-weight: 800;
        }

        .report-card {
            margin-bottom: var(--section-gap, 14px);
            overflow: hidden;
            background: var(--content-card-bg, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }

        .report-card-header {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            background: var(--content-card-header-bg, var(--card-bg));
            border-bottom: 1px solid var(--border);
        }

        .report-card-header h2 {
            margin: 0;
            color: var(--heading);
            font-size: var(--section-heading-size, 14px);
            font-weight: 800;
        }

        .report-card-header h2 i {
            margin-right: 6px;
            color: var(--primary);
        }

        .report-card-header p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: var(--paragraph-size, 11px);
        }

        .report-filter-grid {
            display: grid;
            grid-template-columns: 150px 150px minmax(190px, 1fr) 190px minmax(240px, 1.3fr) auto;
            gap: 12px;
            align-items: end;
            padding: 16px;
        }

        .report-field label {
            display: block;
            margin-bottom: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .report-field input,
        .report-field select {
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

        .report-field input:focus,
        .report-field select:focus {
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
        }

        .filter-button {
            min-height: 40px;
        }

        .report-pill {
            display: inline-flex;
            align-items: center;
            min-height: 30px;
            padding: 5px 9px;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
            border: 1px solid color-mix(in srgb, var(--primary) 20%, var(--border));
            border-radius: 999px;
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .report-pill.success {
            color: #087a43;
            background: #e8f8ef;
            border-color: #b8e7cc;
        }

        .report-table-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-bottom: 1px solid var(--border);
        }

        .report-table-toolbar label,
        .report-table-toolbar > div {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
        }

        .report-table-toolbar select,
        .report-table-toolbar input {
            min-height: 34px;
            padding: 6px 8px;
            color: var(--input-text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            outline: 0;
            font-size: var(--label-size, 10px);
        }

        .report-table-toolbar input {
            width: min(260px, 40vw);
        }

        .report-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .report-table {
            width: 100%;
            min-width: 1260px;
            border-collapse: collapse;
        }

        .report-table th,
        .report-table td {
            padding: 10px 11px;
            color: var(--secondary);
            text-align: left;
            vertical-align: middle;
            white-space: nowrap;
            border-bottom: 1px solid color-mix(in srgb, var(--border) 78%, transparent);
            font-size: var(--table-text-size, 10px);
        }

        .report-table th {
            color: var(--secondary);
            background: color-mix(in srgb, var(--page-bg) 58%, var(--card-bg));
            font-weight: 750;
        }

        .report-table td strong {
            color: var(--heading);
            font-weight: 750;
        }

        .report-table td small {
            display: block;
            margin-top: 3px;
            color: var(--muted);
            font-size: max(calc(var(--table-text-size, 10px) - 1px), 8px);
        }

        .report-table tfoot th {
            color: var(--heading);
            background: color-mix(in srgb, var(--page-bg) 82%, var(--card-bg));
            font-weight: 800;
        }

        .remark-cell {
            max-width: 260px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .danger-text {
            color: var(--danger) !important;
            font-weight: 750;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 5px 8px;
            border-radius: 999px;
            font-size: max(calc(var(--table-text-size, 10px) - 1px), 8px);
            font-weight: 750;
        }

        .status-badge.primary {
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
        }

        .status-badge.success {
            color: #087a43;
            background: #e5f8ee;
        }

        .status-badge.warning {
            color: #955f00;
            background: #fff2d8;
        }

        .status-badge.danger {
            color: #b42318;
            background: #fee9e7;
        }

        .status-badge.neutral {
            color: var(--secondary);
            background: var(--page-bg);
        }

        .empty-row td {
            padding: 28px 16px;
            color: var(--muted);
            text-align: center;
        }

        .report-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-top: 1px solid var(--border);
        }

        .report-pagination > span {
            color: var(--muted);
            font-size: var(--label-size, 10px);
        }

        .report-pagination > div {
            display: flex;
            gap: 6px;
        }

        .report-pagination button {
            min-height: 32px;
            padding: 6px 10px;
            color: var(--secondary);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            cursor: pointer;
            font-size: var(--button-text-size, 10px);
        }

        .report-pagination button:disabled {
            cursor: not-allowed;
            opacity: .45;
        }

        @media (max-width: 1350px) {
            .report-summary-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .report-filter-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 760px) {
            .report-heading,
            .report-card-header,
            .report-table-toolbar,
            .report-pagination {
                align-items: stretch;
                flex-direction: column;
            }

            .report-summary-grid,
            .report-filter-grid {
                grid-template-columns: 1fr;
            }

            .report-table-toolbar input {
                width: 100%;
            }

            .report-heading-actions .report-button,
            .report-header-tools .report-button {
                flex: 1;
            }
        }

        @media print {
            .business-sidebar,
            .business-topbar,
            .report-heading-actions,
            .report-filter-card,
            .report-table-toolbar,
            .report-pagination,
            .report-warning {
                display: none !important;
            }

            .business-main-shell,
            .business-page-content {
                margin: 0 !important;
                padding: 0 !important;
            }

            .report-summary-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .report-card,
            .report-summary-card {
                box-shadow: none !important;
            }

            .report-table {
                min-width: 0;
                font-size: 8px;
            }

            .report-table th,
            .report-table td {
                padding: 4px;
                font-size: 8px;
            }
        }
    </style>

    <script>
    (function () {
        "use strict";

        var tableState = {};

        function initializeTable(tableId) {
            var table = document.getElementById(tableId);

            if (!table) {
                return;
            }

            tableState[tableId] = {
                page: 1,
                size: 50,
                search: ""
            };

            var sizeSelect = document.querySelector(
                '[data-table-size="' + tableId + '"]'
            );

            var searchInput = document.querySelector(
                '[data-table-search="' + tableId + '"]'
            );

            var pagination = document.querySelector(
                '[data-table-pagination="' + tableId + '"]'
            );

            if (sizeSelect) {
                tableState[tableId].size = parseInt(sizeSelect.value || 50, 10);

                sizeSelect.addEventListener("change", function () {
                    tableState[tableId].size = parseInt(sizeSelect.value || 50, 10);
                    tableState[tableId].page = 1;
                    renderTable(tableId);
                });
            }

            if (searchInput) {
                searchInput.addEventListener("input", function () {
                    tableState[tableId].search = searchInput.value
                        .toLowerCase()
                        .trim();

                    tableState[tableId].page = 1;
                    renderTable(tableId);
                });
            }

            if (pagination) {
                var previousButton = pagination.querySelector("[data-page-previous]");
                var nextButton = pagination.querySelector("[data-page-next]");

                previousButton.addEventListener("click", function () {
                    if (tableState[tableId].page > 1) {
                        tableState[tableId].page--;
                        renderTable(tableId);
                    }
                });

                nextButton.addEventListener("click", function () {
                    var rows = getFilteredRows(tableId);
                    var totalPages = Math.max(
                        1,
                        Math.ceil(rows.length / tableState[tableId].size)
                    );

                    if (tableState[tableId].page < totalPages) {
                        tableState[tableId].page++;
                        renderTable(tableId);
                    }
                });
            }

            renderTable(tableId);
        }

        function getDataRows(tableId) {
            var table = document.getElementById(tableId);

            return Array.prototype.slice.call(
                table.querySelectorAll("tbody tr:not(.empty-row)")
            );
        }

        function getFilteredRows(tableId) {
            var state = tableState[tableId];
            var rows = getDataRows(tableId);

            if (!state.search) {
                return rows;
            }

            return rows.filter(function (row) {
                return row.textContent
                    .toLowerCase()
                    .indexOf(state.search) !== -1;
            });
        }

        function renderTable(tableId) {
            var state = tableState[tableId];
            var allRows = getDataRows(tableId);
            var filteredRows = getFilteredRows(tableId);
            var totalPages = Math.max(
                1,
                Math.ceil(filteredRows.length / state.size)
            );

            if (state.page > totalPages) {
                state.page = totalPages;
            }

            var start = (state.page - 1) * state.size;
            var end = Math.min(start + state.size, filteredRows.length);

            allRows.forEach(function (row) {
                row.hidden = true;
            });

            filteredRows.slice(start, end).forEach(function (row) {
                row.hidden = false;
            });

            var pagination = document.querySelector(
                '[data-table-pagination="' + tableId + '"]'
            );

            if (!pagination) {
                return;
            }

            pagination.querySelector("span").textContent =
                filteredRows.length
                    ? "Showing " + (start + 1) + " to " + end +
                      " of " + filteredRows.length + " entries"
                    : "Showing 0 to 0 of 0 entries";

            pagination.querySelector("[data-page-previous]").disabled =
                state.page <= 1;

            pagination.querySelector("[data-page-next]").disabled =
                state.page >= totalPages;
        }

        function exportTable(tableId, filename) {
            var table = document.getElementById(tableId);

            if (!table) {
                alert("Report table was not found.");
                return;
            }

            var clone = table.cloneNode(true);

            clone.querySelectorAll("tr[hidden]").forEach(function (row) {
                row.removeAttribute("hidden");
            });

            var html =
                '<html><head><meta charset="UTF-8"></head><body>' +
                clone.outerHTML +
                '</body></html>';

            var blob = new Blob([html], {
                type: "application/vnd.ms-excel;charset=utf-8;"
            });

            var url = URL.createObjectURL(blob);
            var link = document.createElement("a");

            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();

            window.setTimeout(function () {
                URL.revokeObjectURL(url);
            }, 500);
        }

        window.exportAssignedCustomers = function () {
            exportTable(
                "assignedTable",
                "telecaller_assigned_customers_<?= date('Ymd_His') ?>.xls"
            );
        };

        window.exportTelecallerReport = function () {
            exportTable(
                "telecallerTable",
                "telecaller_report_<?= date('Ymd_His') ?>.xls"
            );
        };

        initializeTable("assignedTable");
        initializeTable("telecallerTable");
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
