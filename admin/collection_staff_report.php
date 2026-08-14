<?php
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/includes/business-auth.php';

$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);

if (!function_exists('csr_h')) {
    function csr_h($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csr_money')) {
    function csr_money($value)
    {
        return number_format((float)$value, 2);
    }
}

if (!function_exists('csr_business_id')) {
    function csr_business_id()
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('csr_branch_id')) {
    function csr_branch_id()
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

if (!function_exists('csr_can_view')) {
    function csr_can_view(PDO $pdo)
    {
        if (
            !empty($_SESSION['is_business_admin']) ||
            !empty($_SESSION['business_user']['is_business_admin'])
        ) {
            return true;
        }

        if (function_exists('business_can')) {
            return (
                business_can($pdo, 'collection_staff_reports.view') ||
                business_can($pdo, 'collection_reports.view') ||
                business_can($pdo, 'reports.view') ||
                business_can($pdo, 'payments.view')
            );
        }

        return true;
    }
}

if (!function_exists('csr_table_exists')) {
    function csr_table_exists(PDO $pdo, $table)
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

if (!function_exists('csr_columns')) {
    function csr_columns(PDO $pdo, $table)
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

if (!function_exists('csr_first_table')) {
    function csr_first_table(PDO $pdo, array $tables)
    {
        foreach ($tables as $table) {
            if (csr_table_exists($pdo, $table)) {
                return $table;
            }
        }

        return '';
    }
}

if (!function_exists('csr_first_column')) {
    function csr_first_column(PDO $pdo, $table, array $columns)
    {
        $available = csr_columns($pdo, $table);

        foreach ($columns as $column) {
            if (isset($available[$column])) {
                return $column;
            }
        }

        return '';
    }
}

if (!function_exists('csr_date')) {
    function csr_date($value, $fallback)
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

if (!function_exists('csr_status_name')) {
    function csr_status_name($status)
    {
        $labels = array(
            'pending' => 'Pending',
            'partial' => 'Partially Paid',
            'paid' => 'Paid',
            'advance' => 'Advance',
            'advance_adjustment' => 'Advance Adjustment',
            'term_collection' => 'Term Collection',
            'collection' => 'Collection'
        );

        $key = strtolower(trim((string)$status));
        $key = str_replace(' ', '_', $key);

        return $labels[$key] ?? ucwords(str_replace('_', ' ', $key));
    }
}

if (!function_exists('csr_status_class')) {
    function csr_status_class($status)
    {
        $status = strtolower(trim((string)$status));
        $status = str_replace(' ', '_', $status);

        if (in_array($status, array('paid', 'term_collection', 'collection'), true)) {
            return 'success';
        }

        if (in_array($status, array('partial', 'advance_adjustment'), true)) {
            return 'warning';
        }

        if ($status === 'advance') {
            return 'primary';
        }

        return 'danger';
    }
}

if (!csr_can_view($pdo)) {
    http_response_code(403);
    exit('You do not have permission to view the Collection Staff Report.');
}

$businessId = csr_business_id();
$branchId = csr_branch_id();

if ($businessId <= 0 || $branchId <= 0) {
    http_response_code(400);
    exit('Select a valid business branch first.');
}

$today = date('Y-m-d');
$fromDate = csr_date($_GET['from_date'] ?? '', $today);
$toDate = csr_date($_GET['to_date'] ?? '', $today);

if ($fromDate > $toDate) {
    $swap = $fromDate;
    $fromDate = $toDate;
    $toDate = $swap;
}

$staffId = max(0, (int)($_GET['staff_id'] ?? 0));
$statusFilter = strtolower(trim((string)($_GET['status'] ?? '')));
$paymentMethodFilter = trim((string)($_GET['payment_method'] ?? ''));
$searchFilter = trim((string)($_GET['search'] ?? ''));

/* --------------------------------------------------------------------------
   SUPPORT CURRENT AND OLD TABLE NAMES
-------------------------------------------------------------------------- */
$userTable = csr_first_table($pdo, array('users', 'tbl_users'));
$roleTable = csr_first_table($pdo, array('roles', 'tbl_role'));
$customerTable = csr_first_table($pdo, array('customers', 'tbl_customer'));
$schemeTable = csr_first_table($pdo, array('chit_schemes', 'tbl_scheme'));
$termTable = csr_first_table($pdo, array('chit_scheme_terms', 'tbl_scheme_details'));
$assignmentTable = csr_first_table(
    $pdo,
    array('tbl_pending_customer_assignments', 'pending_customer_assignments')
);
$paymentTable = csr_first_table(
    $pdo,
    array('tbl_scheme_payments', 'scheme_payments', 'collections')
);
$paymentMethodTable = csr_first_table(
    $pdo,
    array('payment_methods', 'tbl_pay')
);

$userColumns = $userTable !== '' ? csr_columns($pdo, $userTable) : array();
$roleColumns = $roleTable !== '' ? csr_columns($pdo, $roleTable) : array();
$customerColumns = $customerTable !== '' ? csr_columns($pdo, $customerTable) : array();
$schemeColumns = $schemeTable !== '' ? csr_columns($pdo, $schemeTable) : array();
$termColumns = $termTable !== '' ? csr_columns($pdo, $termTable) : array();
$assignmentColumns = $assignmentTable !== '' ? csr_columns($pdo, $assignmentTable) : array();
$paymentColumns = $paymentTable !== '' ? csr_columns($pdo, $paymentTable) : array();
$paymentMethodColumns = $paymentMethodTable !== '' ? csr_columns($pdo, $paymentMethodTable) : array();

$userNameColumn = $userTable !== ''
    ? csr_first_column($pdo, $userTable, array('name', 'first_name', 'username'))
    : '';
$userLastNameColumn = $userTable !== ''
    ? csr_first_column($pdo, $userTable, array('last_name'))
    : '';
$userMobileColumn = $userTable !== ''
    ? csr_first_column($pdo, $userTable, array('mobile', 'phone', 'phone_number'))
    : '';
$userRoleColumn = $userTable !== ''
    ? csr_first_column($pdo, $userTable, array('role_id', 'user_role_id'))
    : '';
$roleNameColumn = $roleTable !== ''
    ? csr_first_column($pdo, $roleTable, array('role_name', 'name'))
    : '';

$customerNameColumn = $customerTable !== ''
    ? csr_first_column($pdo, $customerTable, array('name', 'customer_name'))
    : '';
$customerCodeColumn = $customerTable !== ''
    ? csr_first_column($pdo, $customerTable, array('customer_code', 'code'))
    : '';
$customerPhoneColumn = $customerTable !== ''
    ? csr_first_column($pdo, $customerTable, array('phone', 'mobile'))
    : '';
$customerPhone2Column = $customerTable !== ''
    ? csr_first_column($pdo, $customerTable, array('phone2', 'alternate_phone'))
    : '';
$customerWhatsappColumn = $customerTable !== ''
    ? csr_first_column($pdo, $customerTable, array('whatsapp', 'whatsapp_number'))
    : '';

$schemeNameColumn = $schemeTable !== ''
    ? csr_first_column($pdo, $schemeTable, array('scheme_name', 'name'))
    : '';
$schemeCodeColumn = $schemeTable !== ''
    ? csr_first_column($pdo, $schemeTable, array('scheme_code', 'code'))
    : '';
$schemeAmountColumn = $schemeTable !== ''
    ? csr_first_column($pdo, $schemeTable, array('scheme_amount', 'amount'))
    : '';
$schemePerTermColumn = $schemeTable !== ''
    ? csr_first_column($pdo, $schemeTable, array('per_term_amount', 'subscription_amount'))
    : '';
$schemeMemberColumn = $schemeTable !== ''
    ? csr_first_column($pdo, $schemeTable, array('member_limit', 'scheme_members'))
    : '';

$termPrimaryColumn = $termTable !== ''
    ? csr_first_column($pdo, $termTable, array('id', 'scheme_detail_id'))
    : '';
$termSchemeColumn = $termTable !== ''
    ? csr_first_column($pdo, $termTable, array('scheme_id', 'tbl_scheme_id'))
    : '';
$termNoColumn = $termTable !== ''
    ? csr_first_column($pdo, $termTable, array('term_no', 'chit_no', 'month_no'))
    : '';
$termDateColumn = $termTable !== ''
    ? csr_first_column($pdo, $termTable, array('term_date', 'bidding_date', 'month_date'))
    : '';
$termPayableColumn = $termTable !== ''
    ? csr_first_column($pdo, $termTable, array('payable_amount', 'subscriber_share'))
    : '';

$collectionStaff = array();
$assignedRecords = array();
$collectionRecords = array();
$paymentMethods = array();
$pageWarnings = array();

/* --------------------------------------------------------------------------
   COLLECTION STAFF FILTER LIST
-------------------------------------------------------------------------- */
if ($userTable !== '' && $userNameColumn !== '') {
    try {
        $nameExpression = $userLastNameColumn !== ''
            ? "TRIM(CONCAT(COALESCE(u.`{$userNameColumn}`, ''), ' ', COALESCE(u.`{$userLastNameColumn}`, '')))"
            : "COALESCE(u.`{$userNameColumn}`, '')";

        $select = array(
            'u.id',
            "{$nameExpression} AS name",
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

        if ($roleTable !== '' && $userRoleColumn !== '' && $roleNameColumn !== '') {
            $joins[] = "
                LEFT JOIN `{$roleTable}` r
                    ON r.id = u.`{$userRoleColumn}`
            ";

            $select[] = "COALESCE(r.`{$roleNameColumn}`, '') AS role_name";

            $where[] = "(
                LOWER(COALESCE(r.`{$roleNameColumn}`, '')) LIKE '%collection%'
                OR LOWER(COALESCE(r.`{$roleNameColumn}`, '')) LIKE '%collector%'
                OR LOWER(COALESCE(r.`{$roleNameColumn}`, '')) LIKE '%field%'
            )";
        } else {
            $select[] = "'' AS role_name";
        }

        $sql = "
            SELECT " . implode(', ', $select) . "
            FROM `{$userTable}` u
            " . implode(' ', $joins) . "
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$nameExpression} ASC
        ";

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $collectionStaff = $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $exception) {
        $pageWarnings[] = 'Collection staff list could not be loaded: ' . $exception->getMessage();
    }
}

$selectedStaffName = '';
foreach ($collectionStaff as $staffRow) {
    if ((int)$staffRow['id'] === $staffId) {
        $selectedStaffName = trim((string)$staffRow['name']);
        break;
    }
}

/* --------------------------------------------------------------------------
   PAYMENT METHOD FILTER LIST
-------------------------------------------------------------------------- */
if ($paymentTable !== '') {
    try {
        $methodColumn = isset($paymentColumns['pay_method'])
            ? 'pay_method'
            : (isset($paymentColumns['payment_method']) ? 'payment_method' : '');

        if ($methodColumn !== '') {
            $where = array("TRIM(COALESCE(p.`{$methodColumn}`, '')) != ''");
            $params = array();

            if (isset($paymentColumns['business_id'])) {
                $where[] = 'p.business_id = ?';
                $params[] = $businessId;
            }

            if (isset($paymentColumns['branch_id'])) {
                $where[] = 'p.branch_id = ?';
                $params[] = $branchId;
            }

            $statement = $pdo->prepare("
                SELECT DISTINCT p.`{$methodColumn}` AS method_name
                FROM `{$paymentTable}` p
                WHERE " . implode(' AND ', $where) . "
                ORDER BY p.`{$methodColumn}` ASC
            ");
            $statement->execute($params);
            $paymentMethods = $statement->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (Exception $exception) {
        $pageWarnings[] = 'Payment methods could not be loaded: ' . $exception->getMessage();
    }
}

/* --------------------------------------------------------------------------
   ASSIGNED CUSTOMER REPORT
-------------------------------------------------------------------------- */
if (
    $assignmentTable !== '' &&
    $customerTable !== '' &&
    $schemeTable !== '' &&
    $customerNameColumn !== '' &&
    $schemeNameColumn !== ''
) {
    try {
        $assignedDateColumn = csr_first_column(
            $pdo,
            $assignmentTable,
            array('assigned_at', 'created_at', 'assignment_date')
        );
        $assignedStaffColumn = csr_first_column(
            $pdo,
            $assignmentTable,
            array('assigned_staff_id', 'staff_id', 'collection_staff_id')
        );
        $assignedCustomerColumn = csr_first_column(
            $pdo,
            $assignmentTable,
            array('customer_id')
        );
        $assignedSchemeColumn = csr_first_column(
            $pdo,
            $assignmentTable,
            array('scheme_id', 'tbl_scheme_id')
        );
        $assignedTermColumn = csr_first_column(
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
            throw new Exception('The assignment table does not contain the required collection assignment columns.');
        }

        $userNameExpression = "''";
        if ($userTable !== '' && $userNameColumn !== '') {
            $userNameExpression = $userLastNameColumn !== ''
                ? "TRIM(CONCAT(COALESCE(u.`{$userNameColumn}`, ''), ' ', COALESCE(u.`{$userLastNameColumn}`, '')))"
                : "COALESCE(u.`{$userNameColumn}`, '')";
        }

        $termJoinAvailable = (
            $termTable !== '' &&
            $assignedTermColumn !== '' &&
            $termPrimaryColumn !== ''
        );

        $fallbackTermPayable = '0';
        if ($termJoinAvailable && $termPayableColumn !== '') {
            $fallbackTermPayable = "COALESCE(t.`{$termPayableColumn}`, 0)";
        } elseif ($schemePerTermColumn !== '') {
            $fallbackTermPayable = "COALESCE(s.`{$schemePerTermColumn}`, 0)";
        } elseif ($schemeAmountColumn !== '' && $schemeMemberColumn !== '') {
            $fallbackTermPayable = "CASE WHEN COALESCE(s.`{$schemeMemberColumn}`, 0) > 0 THEN s.`{$schemeAmountColumn}` / s.`{$schemeMemberColumn}` ELSE 0 END";
        }

        $actualPayableExpression = isset($assignmentColumns['actual_payable'])
            ? "CASE WHEN COALESCE(a.actual_payable, 0) > 0 THEN a.actual_payable ELSE {$fallbackTermPayable} END"
            : $fallbackTermPayable;

        $paymentPaidSubquery = '0';
        if (
            $paymentTable !== '' &&
            isset($paymentColumns['customer_id']) &&
            isset($paymentColumns['amount'])
        ) {
            $paymentWhere = array(
                "p2.customer_id = a.`{$assignedCustomerColumn}`"
            );

            if (isset($paymentColumns['business_id']) && isset($assignmentColumns['business_id'])) {
                $paymentWhere[] = 'p2.business_id = a.business_id';
            }

            if (isset($paymentColumns['branch_id']) && isset($assignmentColumns['branch_id'])) {
                $paymentWhere[] = 'p2.branch_id = a.branch_id';
            }

            if (isset($paymentColumns['tbl_scheme_id'])) {
                $paymentWhere[] = "p2.tbl_scheme_id = a.`{$assignedSchemeColumn}`";
            } elseif (isset($paymentColumns['scheme_id']) && !$termJoinAvailable) {
                $paymentWhere[] = "p2.scheme_id = a.`{$assignedSchemeColumn}`";
            }

            if (
                $assignedTermColumn !== '' &&
                isset($paymentColumns['scheme_id'])
            ) {
                $paymentWhere[] = "p2.scheme_id = a.`{$assignedTermColumn}`";
            }

            if (isset($paymentColumns['status'])) {
                $paymentWhere[] = "(p2.status = 'Active' OR p2.status IS NULL OR p2.status = '')";
            }

            $paymentPaidSubquery = "COALESCE((
                SELECT SUM(p2.amount)
                FROM `{$paymentTable}` p2
                WHERE " . implode(' AND ', $paymentWhere) . "
            ), 0)";
        }

        $paidExpression = isset($assignmentColumns['paid_amount'])
            ? "CASE WHEN COALESCE(a.paid_amount, 0) > 0 THEN a.paid_amount ELSE {$paymentPaidSubquery} END"
            : $paymentPaidSubquery;

        $balanceExpression = isset($assignmentColumns['balance_amount'])
            ? "CASE WHEN COALESCE(a.balance_amount, 0) > 0 THEN a.balance_amount ELSE GREATEST(({$actualPayableExpression}) - ({$paidExpression}), 0) END"
            : "GREATEST(({$actualPayableExpression}) - ({$paidExpression}), 0)";

        $select = array(
            'a.id',
            "a.`{$assignedDateColumn}` AS assigned_at",
            "a.`{$assignedStaffColumn}` AS assigned_staff_id",
            "a.`{$assignedCustomerColumn}` AS customer_id",
            "a.`{$assignedSchemeColumn}` AS scheme_id",
            "{$actualPayableExpression} AS actual_payable",
            "{$paidExpression} AS paid_amount",
            "{$balanceExpression} AS balance_amount",
            "COALESCE(c.`{$customerNameColumn}`, '') AS customer_name",
            $customerCodeColumn !== ''
                ? "COALESCE(c.`{$customerCodeColumn}`, '') AS customer_code"
                : "'' AS customer_code",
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
            $schemeCodeColumn !== ''
                ? "COALESCE(s.`{$schemeCodeColumn}`, '') AS scheme_code"
                : "'' AS scheme_code",
            $schemeAmountColumn !== ''
                ? "COALESCE(s.`{$schemeAmountColumn}`, 0) AS scheme_amount"
                : '0 AS scheme_amount'
        );

        $joins = array(
            "LEFT JOIN `{$customerTable}` c ON c.id = a.`{$assignedCustomerColumn}`",
            "LEFT JOIN `{$schemeTable}` s ON s.id = a.`{$assignedSchemeColumn}`"
        );

        if ($userTable !== '' && $userNameColumn !== '') {
            $joins[] = "LEFT JOIN `{$userTable}` u ON u.id = a.`{$assignedStaffColumn}`";
            $select[] = "{$userNameExpression} AS assigned_staff_name";
            $select[] = $userMobileColumn !== ''
                ? "COALESCE(u.`{$userMobileColumn}`, '') AS assigned_staff_mobile"
                : "'' AS assigned_staff_mobile";
        } else {
            $select[] = "'' AS assigned_staff_name";
            $select[] = "'' AS assigned_staff_mobile";
        }

        if ($termJoinAvailable) {
            $joins[] = "LEFT JOIN `{$termTable}` t ON t.`{$termPrimaryColumn}` = a.`{$assignedTermColumn}`";
            $select[] = $termNoColumn !== ''
                ? "COALESCE(t.`{$termNoColumn}`, '') AS term_no"
                : "'' AS term_no";
            $select[] = $termDateColumn !== ''
                ? "t.`{$termDateColumn}` AS term_date"
                : 'NULL AS term_date';
        } else {
            $select[] = "'' AS term_no";
            $select[] = 'NULL AS term_date';
        }

        $where = array("DATE(a.`{$assignedDateColumn}`) BETWEEN ? AND ?");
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
            $where[] = "LOWER(TRIM(a.assigned_staff_type)) IN ('collection','collection_staff','collector')";
        }

        if ($staffId > 0) {
            $where[] = "a.`{$assignedStaffColumn}` = ?";
            $params[] = $staffId;
        }

        if ($statusFilter === 'paid') {
            $where[] = "({$balanceExpression}) <= 0.009";
        } elseif ($statusFilter === 'partial') {
            $where[] = "({$paidExpression}) > 0 AND ({$balanceExpression}) > 0.009";
        } elseif ($statusFilter === 'pending') {
            $where[] = "({$paidExpression}) <= 0.009 AND ({$balanceExpression}) > 0.009";
        }

        if ($searchFilter !== '') {
            $like = '%' . $searchFilter . '%';
            $searchParts = array(
                "c.`{$customerNameColumn}` LIKE ?",
                "s.`{$schemeNameColumn}` LIKE ?"
            );
            $params[] = $like;
            $params[] = $like;

            if ($customerCodeColumn !== '') {
                $searchParts[] = "c.`{$customerCodeColumn}` LIKE ?";
                $params[] = $like;
            }

            if ($customerPhoneColumn !== '') {
                $searchParts[] = "c.`{$customerPhoneColumn}` LIKE ?";
                $params[] = $like;
            }

            if ($customerPhone2Column !== '') {
                $searchParts[] = "c.`{$customerPhone2Column}` LIKE ?";
                $params[] = $like;
            }

            if ($customerWhatsappColumn !== '') {
                $searchParts[] = "c.`{$customerWhatsappColumn}` LIKE ?";
                $params[] = $like;
            }

            if ($userTable !== '' && $userNameColumn !== '') {
                $searchParts[] = "{$userNameExpression} LIKE ?";
                $params[] = $like;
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

        foreach ($assignedRecords as &$assignedRecord) {
            $paid = (float)$assignedRecord['paid_amount'];
            $balance = (float)$assignedRecord['balance_amount'];

            $assignedRecord['collection_status'] = $balance <= 0.009
                ? 'paid'
                : ($paid > 0 ? 'partial' : 'pending');
        }
        unset($assignedRecord);
    } catch (Exception $exception) {
        $pageWarnings[] = 'Assigned collection customers could not be loaded: ' . $exception->getMessage();
    }
} else {
    $pageWarnings[] = 'The collection assignment table or related customer/scheme tables are not available yet.';
}

/* --------------------------------------------------------------------------
   COLLECTION TRANSACTION REPORT
-------------------------------------------------------------------------- */
if ($paymentTable !== '' && isset($paymentColumns['amount'])) {
    try {
        $paymentDateColumn = csr_first_column(
            $pdo,
            $paymentTable,
            array('date', 'payment_date', 'collection_date', 'created_at')
        );
        $paymentCustomerColumn = csr_first_column(
            $pdo,
            $paymentTable,
            array('customer_id')
        );
        $paymentSchemeColumn = csr_first_column(
            $pdo,
            $paymentTable,
            array('tbl_scheme_id', 'chit_scheme_id')
        );
        $paymentTermColumn = csr_first_column(
            $pdo,
            $paymentTable,
            array('scheme_id', 'term_id', 'scheme_detail_id')
        );
        $collectionUserColumn = csr_first_column(
            $pdo,
            $paymentTable,
            array('collection_user_id', 'collected_by', 'user_id', 'staff_id')
        );
        $methodColumn = csr_first_column(
            $pdo,
            $paymentTable,
            array('pay_method', 'payment_method')
        );
        $payTypeColumn = csr_first_column(
            $pdo,
            $paymentTable,
            array('pay_type', 'payment_type')
        );

        if ($paymentDateColumn === '' || $paymentCustomerColumn === '') {
            throw new Exception('The payment table does not contain the required payment date and customer columns.');
        }

        $actualAmountExpression = isset($paymentColumns['actual_amount'])
            ? "CASE WHEN COALESCE(p.actual_amount, 0) > 0 THEN p.actual_amount ELSE COALESCE(p.amount, 0) END"
            : 'COALESCE(p.amount, 0)';

        $advanceAmountExpression = isset($paymentColumns['advance_amount'])
            ? 'COALESCE(p.advance_amount, 0)'
            : (isset($paymentColumns['is_advance'])
                ? 'CASE WHEN COALESCE(p.is_advance, 0) = 1 THEN COALESCE(p.amount, 0) ELSE 0 END'
                : '0');

        $select = array(
            'p.id',
            "p.`{$paymentDateColumn}` AS payment_date",
            'COALESCE(p.amount, 0) AS chit_amount',
            "{$actualAmountExpression} AS actual_amount",
            "{$advanceAmountExpression} AS advance_amount",
            $methodColumn !== ''
                ? "COALESCE(p.`{$methodColumn}`, '') AS payment_method"
                : "'' AS payment_method",
            $payTypeColumn !== ''
                ? "COALESCE(p.`{$payTypeColumn}`, 'Collection') AS pay_type"
                : "'Collection' AS pay_type",
            isset($paymentColumns['collection_time'])
                ? 'p.collection_time'
                : 'NULL AS collection_time',
            isset($paymentColumns['payment_proof'])
                ? "COALESCE(p.payment_proof, '') AS payment_proof"
                : "'' AS payment_proof",
            isset($paymentColumns['remarks'])
                ? "COALESCE(p.remarks, '') AS remarks"
                : "'' AS remarks",
            isset($paymentColumns['send_sms'])
                ? 'COALESCE(p.send_sms, 0) AS send_sms'
                : '0 AS send_sms',
            isset($paymentColumns['send_whatsapp'])
                ? 'COALESCE(p.send_whatsapp, 0) AS send_whatsapp'
                : '0 AS send_whatsapp',
            $collectionUserColumn !== ''
                ? "COALESCE(p.`{$collectionUserColumn}`, '') AS collection_user_reference"
                : "'' AS collection_user_reference"
        );

        $joins = array();

        if ($customerTable !== '' && $customerNameColumn !== '') {
            $joins[] = "LEFT JOIN `{$customerTable}` c ON c.id = p.`{$paymentCustomerColumn}`";
            $select[] = "COALESCE(c.`{$customerNameColumn}`, '') AS customer_name";
            $select[] = $customerCodeColumn !== ''
                ? "COALESCE(c.`{$customerCodeColumn}`, '') AS customer_code"
                : "'' AS customer_code";
            $select[] = $customerPhoneColumn !== ''
                ? "COALESCE(c.`{$customerPhoneColumn}`, '') AS customer_phone"
                : "'' AS customer_phone";
        } else {
            $select[] = "'' AS customer_name";
            $select[] = "'' AS customer_code";
            $select[] = "'' AS customer_phone";
        }

        if ($schemeTable !== '' && $schemeNameColumn !== '' && $paymentSchemeColumn !== '') {
            $joins[] = "LEFT JOIN `{$schemeTable}` s ON s.id = p.`{$paymentSchemeColumn}`";
            $select[] = "COALESCE(s.`{$schemeNameColumn}`, '') AS scheme_name";
            $select[] = $schemeCodeColumn !== ''
                ? "COALESCE(s.`{$schemeCodeColumn}`, '') AS scheme_code"
                : "'' AS scheme_code";
        } else {
            $select[] = "'' AS scheme_name";
            $select[] = "'' AS scheme_code";
        }

        if (
            $termTable !== '' &&
            $termPrimaryColumn !== '' &&
            $paymentTermColumn !== ''
        ) {
            $joins[] = "LEFT JOIN `{$termTable}` t ON t.`{$termPrimaryColumn}` = p.`{$paymentTermColumn}`";
            $select[] = $termNoColumn !== ''
                ? "COALESCE(t.`{$termNoColumn}`, '') AS term_no"
                : "'' AS term_no";
            $select[] = $termDateColumn !== ''
                ? "t.`{$termDateColumn}` AS term_date"
                : 'NULL AS term_date';
        } else {
            $select[] = "'' AS term_no";
            $select[] = 'NULL AS term_date';
        }

        $staffNameExpression = "COALESCE(p.`{$collectionUserColumn}`, '')";
        if (
            $userTable !== '' &&
            $userNameColumn !== '' &&
            $collectionUserColumn !== ''
        ) {
            $joins[] = "LEFT JOIN `{$userTable}` u ON u.id = CAST(p.`{$collectionUserColumn}` AS UNSIGNED)";

            $joinedUserName = $userLastNameColumn !== ''
                ? "TRIM(CONCAT(COALESCE(u.`{$userNameColumn}`, ''), ' ', COALESCE(u.`{$userLastNameColumn}`, '')))"
                : "COALESCE(u.`{$userNameColumn}`, '')";

            $staffNameExpression = "COALESCE(NULLIF({$joinedUserName}, ''), NULLIF(CAST(p.`{$collectionUserColumn}` AS CHAR), ''), 'Business User')";
            $select[] = "{$staffNameExpression} AS collection_staff_name";
            $select[] = $userMobileColumn !== ''
                ? "COALESCE(u.`{$userMobileColumn}`, '') AS collection_staff_mobile"
                : "'' AS collection_staff_mobile";
        } else {
            $select[] = $collectionUserColumn !== ''
                ? "COALESCE(CAST(p.`{$collectionUserColumn}` AS CHAR), 'Business User') AS collection_staff_name"
                : "'Business User' AS collection_staff_name";
            $select[] = "'' AS collection_staff_mobile";
        }

        $where = array("DATE(p.`{$paymentDateColumn}`) BETWEEN ? AND ?");
        $params = array($fromDate, $toDate);

        if (isset($paymentColumns['business_id'])) {
            $where[] = 'p.business_id = ?';
            $params[] = $businessId;
        }

        if (isset($paymentColumns['branch_id'])) {
            $where[] = 'p.branch_id = ?';
            $params[] = $branchId;
        }

        if (isset($paymentColumns['status'])) {
            $where[] = "(p.status = 'Active' OR p.status IS NULL OR p.status = '')";
        }

        if ($staffId > 0 && $collectionUserColumn !== '') {
            if ($selectedStaffName !== '') {
                $where[] = "(CAST(p.`{$collectionUserColumn}` AS UNSIGNED) = ? OR TRIM(CAST(p.`{$collectionUserColumn}` AS CHAR)) = ?)";
                $params[] = $staffId;
                $params[] = $selectedStaffName;
            } else {
                $where[] = "CAST(p.`{$collectionUserColumn}` AS UNSIGNED) = ?";
                $params[] = $staffId;
            }
        }

        if ($paymentMethodFilter !== '' && $methodColumn !== '') {
            $where[] = "p.`{$methodColumn}` = ?";
            $params[] = $paymentMethodFilter;
        }

        if ($searchFilter !== '') {
            $like = '%' . $searchFilter . '%';
            $searchParts = array();

            if ($customerTable !== '' && $customerNameColumn !== '') {
                $searchParts[] = "c.`{$customerNameColumn}` LIKE ?";
                $params[] = $like;
            }

            if ($customerTable !== '' && $customerCodeColumn !== '') {
                $searchParts[] = "c.`{$customerCodeColumn}` LIKE ?";
                $params[] = $like;
            }

            if ($customerTable !== '' && $customerPhoneColumn !== '') {
                $searchParts[] = "c.`{$customerPhoneColumn}` LIKE ?";
                $params[] = $like;
            }

            if ($schemeTable !== '' && $schemeNameColumn !== '') {
                $searchParts[] = "s.`{$schemeNameColumn}` LIKE ?";
                $params[] = $like;
            }

            if ($methodColumn !== '') {
                $searchParts[] = "p.`{$methodColumn}` LIKE ?";
                $params[] = $like;
            }

            if ($payTypeColumn !== '') {
                $searchParts[] = "p.`{$payTypeColumn}` LIKE ?";
                $params[] = $like;
            }

            if ($collectionUserColumn !== '') {
                $searchParts[] = "CAST(p.`{$collectionUserColumn}` AS CHAR) LIKE ?";
                $params[] = $like;
            }

            if ($searchParts) {
                $where[] = '(' . implode(' OR ', $searchParts) . ')';
            }
        }

        $sql = "
            SELECT " . implode(', ', $select) . "
            FROM `{$paymentTable}` p
            " . implode(' ', $joins) . "
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.`{$paymentDateColumn}` DESC, p.id DESC
        ";

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $collectionRecords = $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $exception) {
        $pageWarnings[] = 'Collection transactions could not be loaded: ' . $exception->getMessage();
    }
} else {
    $pageWarnings[] = 'The scheme payment table is not available yet.';
}

/* --------------------------------------------------------------------------
   SUMMARY TOTALS
-------------------------------------------------------------------------- */
$totalAssignedCustomers = count($assignedRecords);
$totalAssignedPayable = 0;
$totalAssignedPaid = 0;
$totalAssignedBalance = 0;
$totalPaidAssignments = 0;
$totalPartialAssignments = 0;
$totalPendingAssignments = 0;

foreach ($assignedRecords as $assignedRecord) {
    $totalAssignedPayable += (float)($assignedRecord['actual_payable'] ?? 0);
    $totalAssignedPaid += (float)($assignedRecord['paid_amount'] ?? 0);
    $totalAssignedBalance += (float)($assignedRecord['balance_amount'] ?? 0);

    if (($assignedRecord['collection_status'] ?? '') === 'paid') {
        $totalPaidAssignments++;
    } elseif (($assignedRecord['collection_status'] ?? '') === 'partial') {
        $totalPartialAssignments++;
    } else {
        $totalPendingAssignments++;
    }
}

$totalCollectionEntries = count($collectionRecords);
$totalCollectedAmount = 0;
$totalChitAmount = 0;
$totalAdvanceAmount = 0;

foreach ($collectionRecords as $collectionRecord) {
    $totalCollectedAmount += (float)($collectionRecord['actual_amount'] ?? 0);
    $totalChitAmount += (float)($collectionRecord['chit_amount'] ?? 0);
    $totalAdvanceAmount += (float)($collectionRecord['advance_amount'] ?? 0);
}

$pageTitle = 'Collection Staff Report';
$pageHeading = 'Collection Staff Report';

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content collection-report-page">
        <section class="collection-report-heading">
            <div>
                <h1><i class="bi bi-geo-alt-fill"></i> Collection Staff Report</h1>
                <p>
                    View assigned customers, received collections, pending balance,
                    payment methods and staff-wise collection performance.
                </p>
            </div>

            <div class="collection-heading-actions">
                <a href="a-payment-collect.php" class="collection-button success">
                    <i class="bi bi-cash-stack"></i>
                    New Collection
                </a>

                <button type="button" class="collection-button primary" onclick="window.print()">
                    <i class="bi bi-printer-fill"></i>
                    Print
                </button>
            </div>
        </section>

        <?php if ($pageWarnings): ?>
            <section class="collection-warning">
                <strong><i class="bi bi-exclamation-triangle-fill"></i> Report notice</strong>

                <?php foreach ($pageWarnings as $warning): ?>
                    <span><?= csr_h($warning) ?></span>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <section class="collection-summary-grid">
            <article class="collection-summary-card purple">
                <span><i class="bi bi-person-check-fill"></i></span>
                <div>
                    <small>Assigned Customers</small>
                    <strong><?= number_format($totalAssignedCustomers) ?></strong>
                </div>
            </article>

            <article class="collection-summary-card blue">
                <span><i class="bi bi-receipt-cutoff"></i></span>
                <div>
                    <small>Collection Entries</small>
                    <strong><?= number_format($totalCollectionEntries) ?></strong>
                </div>
            </article>

            <article class="collection-summary-card green">
                <span><i class="bi bi-currency-rupee"></i></span>
                <div>
                    <small>Total Collected</small>
                    <strong>₹<?= csr_money($totalCollectedAmount) ?></strong>
                </div>
            </article>

            <article class="collection-summary-card orange">
                <span><i class="bi bi-wallet2"></i></span>
                <div>
                    <small>Advance Collected</small>
                    <strong>₹<?= csr_money($totalAdvanceAmount) ?></strong>
                </div>
            </article>

            <article class="collection-summary-card red">
                <span><i class="bi bi-exclamation-circle-fill"></i></span>
                <div>
                    <small>Pending Balance</small>
                    <strong>₹<?= csr_money($totalAssignedBalance) ?></strong>
                </div>
            </article>

            <article class="collection-summary-card teal">
                <span><i class="bi bi-check2-circle"></i></span>
                <div>
                    <small>Fully Paid</small>
                    <strong><?= number_format($totalPaidAssignments) ?></strong>
                </div>
            </article>
        </section>

        <section class="collection-report-card collection-filter-card">
            <div class="collection-card-header">
                <div>
                    <h2><i class="bi bi-funnel-fill"></i> Filter Collection Report</h2>
                    <p>Filter by date, collection staff, payment status, method and customer details.</p>
                </div>

                <a href="<?= csr_h(basename($_SERVER['PHP_SELF'])) ?>" class="collection-button neutral">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Reset
                </a>
            </div>

            <form method="get" class="collection-filter-grid">
                <div class="collection-field">
                    <label for="from_date">From Date</label>
                    <input type="date" id="from_date" name="from_date" value="<?= csr_h($fromDate) ?>">
                </div>

                <div class="collection-field">
                    <label for="to_date">To Date</label>
                    <input type="date" id="to_date" name="to_date" value="<?= csr_h($toDate) ?>">
                </div>

                <div class="collection-field">
                    <label for="staff_id">Collection Staff</label>
                    <select id="staff_id" name="staff_id">
                        <option value="0">All Collection Staff</option>

                        <?php foreach ($collectionStaff as $staff): ?>
                            <option
                                value="<?= (int)$staff['id'] ?>"
                                <?= $staffId === (int)$staff['id'] ? 'selected' : '' ?>
                            >
                                <?= csr_h($staff['name']) ?>
                                <?= trim((string)$staff['mobile']) !== ''
                                    ? ' - ' . csr_h($staff['mobile'])
                                    : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="collection-field">
                    <label for="status">Payment Status</label>
                    <select id="status" name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="partial" <?= $statusFilter === 'partial' ? 'selected' : '' ?>>Partially Paid</option>
                        <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>Paid</option>
                    </select>
                </div>

                <div class="collection-field">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method">
                        <option value="">All Payment Methods</option>

                        <?php foreach ($paymentMethods as $paymentMethod): ?>
                            <option
                                value="<?= csr_h($paymentMethod) ?>"
                                <?= $paymentMethodFilter === (string)$paymentMethod ? 'selected' : '' ?>
                            >
                                <?= csr_h($paymentMethod) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="collection-field search-field">
                    <label for="search">Search</label>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="<?= csr_h($searchFilter) ?>"
                        placeholder="Customer, phone, scheme, staff or method"
                    >
                </div>

                <button type="submit" class="collection-button primary filter-button">
                    <i class="bi bi-search"></i>
                    Filter
                </button>
            </form>
        </section>

        <section class="collection-report-card">
            <div class="collection-card-header">
                <div>
                    <h2><i class="bi bi-person-lines-fill"></i> Assigned Customer List</h2>
                    <p>Customers assigned to collection staff for the selected period.</p>
                </div>

                <div class="collection-header-tools">
                    <span class="collection-pill"><?= number_format($totalAssignedCustomers) ?> Assigned</span>
                    <span class="collection-pill warning"><?= number_format($totalPartialAssignments) ?> Partial</span>
                    <span class="collection-pill danger"><?= number_format($totalPendingAssignments) ?> Pending</span>

                    <button type="button" class="collection-button primary" onclick="exportCollectionTable('assignedCollectionTable', 'collection_staff_assigned_<?= date('Ymd_His') ?>.xls')">
                        <i class="bi bi-download"></i>
                        Export Assigned
                    </button>
                </div>
            </div>

            <div class="collection-table-toolbar">
                <label>
                    Show
                    <select data-table-size="assignedCollectionTable">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50" selected>50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>

                <div>
                    <span>Search:</span>
                    <input type="search" data-table-search="assignedCollectionTable">
                </div>
            </div>

            <div class="collection-table-wrap">
                <table id="assignedCollectionTable" class="collection-table">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Assigned Date</th>
                        <th>Collection Staff</th>
                        <th>Customer</th>
                        <th>Phone 1</th>
                        <th>Phone 2</th>
                        <th>WhatsApp</th>
                        <th>Scheme</th>
                        <th>Term</th>
                        <th>Schedule Date</th>
                        <th>Actual Payable</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($assignedRecords): ?>
                        <?php foreach ($assignedRecords as $index => $assigned): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= csr_h($assigned['assigned_at']) ?></td>
                                <td>
                                    <strong><?= csr_h($assigned['assigned_staff_name']) ?></strong>
                                    <small><?= csr_h($assigned['assigned_staff_mobile']) ?></small>
                                </td>
                                <td>
                                    <strong><?= csr_h($assigned['customer_name']) ?></strong>
                                    <small><?= csr_h($assigned['customer_code']) ?></small>
                                </td>
                                <td><?= csr_h($assigned['phone']) ?></td>
                                <td><?= csr_h($assigned['phone2']) ?></td>
                                <td><?= csr_h($assigned['whatsapp']) ?></td>
                                <td>
                                    <strong><?= csr_h($assigned['scheme_name']) ?></strong>
                                    <small><?= csr_h($assigned['scheme_code']) ?></small>
                                </td>
                                <td><?= csr_h($assigned['term_no']) ?></td>
                                <td><?= !empty($assigned['term_date']) ? csr_h($assigned['term_date']) : '—' ?></td>
                                <td>₹<?= csr_money($assigned['actual_payable']) ?></td>
                                <td>₹<?= csr_money($assigned['paid_amount']) ?></td>
                                <td class="danger-text">₹<?= csr_money($assigned['balance_amount']) ?></td>
                                <td>
                                    <span class="collection-status <?= csr_h(csr_status_class($assigned['collection_status'])) ?>">
                                        <?= csr_h(csr_status_name($assigned['collection_status'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="14">No assigned collection customers found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>

                    <?php if ($assignedRecords): ?>
                        <tfoot>
                        <tr>
                            <th colspan="10">Total</th>
                            <th>₹<?= csr_money($totalAssignedPayable) ?></th>
                            <th>₹<?= csr_money($totalAssignedPaid) ?></th>
                            <th>₹<?= csr_money($totalAssignedBalance) ?></th>
                            <th>—</th>
                        </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>

            <div class="collection-pagination" data-table-pagination="assignedCollectionTable">
                <span>Showing 0 to 0 of 0 entries</span>
                <div>
                    <button type="button" data-page-previous>Previous</button>
                    <button type="button" data-page-next>Next</button>
                </div>
            </div>
        </section>

        <section class="collection-report-card">
            <div class="collection-card-header">
                <div>
                    <h2><i class="bi bi-cash-coin"></i> Collection Transaction List</h2>
                    <p>Payments collected by staff for the selected date range.</p>
                </div>

                <div class="collection-header-tools">
                    <span class="collection-pill success">Collected ₹<?= csr_money($totalCollectedAmount) ?></span>
                    <span class="collection-pill">Chit ₹<?= csr_money($totalChitAmount) ?></span>
                    <span class="collection-pill warning">Advance ₹<?= csr_money($totalAdvanceAmount) ?></span>

                    <button type="button" class="collection-button primary" onclick="exportCollectionTable('collectionTransactionTable', 'collection_staff_transactions_<?= date('Ymd_His') ?>.xls')">
                        <i class="bi bi-download"></i>
                        Export Collections
                    </button>
                </div>
            </div>

            <div class="collection-table-toolbar">
                <label>
                    Show
                    <select data-table-size="collectionTransactionTable">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50" selected>50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>

                <div>
                    <span>Search:</span>
                    <input type="search" data-table-search="collectionTransactionTable">
                </div>
            </div>

            <div class="collection-table-wrap">
                <table id="collectionTransactionTable" class="collection-table transaction-table">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Payment Date</th>
                        <th>Collection Staff</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Scheme</th>
                        <th>Term</th>
                        <th>Pay Type</th>
                        <th>Payment Method</th>
                        <th>Actual Collected</th>
                        <th>Chit Amount</th>
                        <th>Advance Amount</th>
                        <th>SMS</th>
                        <th>WhatsApp</th>
                        <th>Proof</th>
                        <th>Remarks</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($collectionRecords): ?>
                        <?php foreach ($collectionRecords as $index => $collection): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <strong><?= csr_h($collection['payment_date']) ?></strong>
                                    <small><?= !empty($collection['collection_time']) ? csr_h($collection['collection_time']) : '' ?></small>
                                </td>
                                <td>
                                    <strong><?= csr_h($collection['collection_staff_name']) ?></strong>
                                    <small><?= csr_h($collection['collection_staff_mobile']) ?></small>
                                </td>
                                <td>
                                    <strong><?= csr_h($collection['customer_name']) ?></strong>
                                    <small><?= csr_h($collection['customer_code']) ?></small>
                                </td>
                                <td><?= csr_h($collection['customer_phone']) ?></td>
                                <td>
                                    <strong><?= csr_h($collection['scheme_name']) ?></strong>
                                    <small><?= csr_h($collection['scheme_code']) ?></small>
                                </td>
                                <td><?= csr_h($collection['term_no']) ?></td>
                                <td>
                                    <span class="collection-status <?= csr_h(csr_status_class($collection['pay_type'])) ?>">
                                        <?= csr_h(csr_status_name($collection['pay_type'])) ?>
                                    </span>
                                </td>
                                <td><?= csr_h($collection['payment_method']) ?></td>
                                <td class="success-text">₹<?= csr_money($collection['actual_amount']) ?></td>
                                <td>₹<?= csr_money($collection['chit_amount']) ?></td>
                                <td>₹<?= csr_money($collection['advance_amount']) ?></td>
                                <td><?= (int)$collection['send_sms'] === 1 ? '<span class="yes-badge">Yes</span>' : 'No' ?></td>
                                <td><?= (int)$collection['send_whatsapp'] === 1 ? '<span class="yes-badge">Yes</span>' : 'No' ?></td>
                                <td>
                                    <?php if (trim((string)$collection['payment_proof']) !== ''): ?>
                                        <a
                                            href="<?= csr_h($collection['payment_proof']) ?>"
                                            target="_blank"
                                            class="proof-link"
                                        >
                                            <i class="bi bi-paperclip"></i> View
                                        </a>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                                <td class="remarks-cell" title="<?= csr_h($collection['remarks']) ?>">
                                    <?= trim((string)$collection['remarks']) !== ''
                                        ? csr_h($collection['remarks'])
                                        : '—' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="16">No collection transactions found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>

                    <?php if ($collectionRecords): ?>
                        <tfoot>
                        <tr>
                            <th colspan="9">Total</th>
                            <th>₹<?= csr_money($totalCollectedAmount) ?></th>
                            <th>₹<?= csr_money($totalChitAmount) ?></th>
                            <th>₹<?= csr_money($totalAdvanceAmount) ?></th>
                            <th colspan="4">—</th>
                        </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>

            <div class="collection-pagination" data-table-pagination="collectionTransactionTable">
                <span>Showing 0 to 0 of 0 entries</span>
                <div>
                    <button type="button" data-page-previous>Previous</button>
                    <button type="button" data-page-next>Next</button>
                </div>
            </div>
        </section>
    </main>

    <style>
        .collection-report-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: var(--section-gap, 14px);
            margin-bottom: var(--section-gap, 14px);
        }

        .collection-report-heading h1 {
            margin: 0;
            color: var(--heading);
            font-size: var(--page-heading-size, 23px);
            font-weight: 800;
            letter-spacing: -.025em;
        }

        .collection-report-heading h1 i {
            margin-right: 6px;
            color: var(--primary);
        }

        .collection-report-heading p {
            margin: 6px 0 0;
            color: var(--secondary);
            font-size: var(--paragraph-size, 11px);
        }

        .collection-heading-actions,
        .collection-header-tools {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .collection-button {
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

        .collection-button.primary {
            color: #fff;
            background: var(--primary);
            border-color: var(--primary);
        }

        .collection-button.success {
            color: #fff;
            background: var(--success);
            border-color: var(--success);
        }

        .collection-button.neutral {
            color: var(--secondary);
            background: var(--card-bg);
        }

        .collection-warning {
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

        .collection-warning strong {
            color: #6e4500;
        }

        .collection-summary-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: var(--summary-card-gap, 12px);
            margin-bottom: var(--section-gap, 14px);
        }

        .collection-summary-card {
            min-width: 0;
            min-height: 96px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px;
            background: var(--summary-card-bg, var(--card-bg));
            border: 1px solid var(--summary-card-border, var(--border));
            border-radius: var(--summary-card-radius, 14px);
            box-shadow: var(--card-shadow);
        }

        .collection-summary-card > span {
            flex: 0 0 44px;
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 50%;
            font-size: 17px;
        }

        .collection-summary-card.blue > span {
            background: linear-gradient(135deg, #3180fb, #1769f6);
        }

        .collection-summary-card.green > span {
            background: linear-gradient(135deg, #1bc97d, #0aa85d);
        }

        .collection-summary-card.red > span {
            background: linear-gradient(135deg, #f06464, #d92d20);
        }

        .collection-summary-card.orange > span {
            background: linear-gradient(135deg, #ffad2c, #ff7900);
        }

        .collection-summary-card.purple > span {
            background: linear-gradient(135deg, #7a4df5, #5b2df4);
        }

        .collection-summary-card.teal > span {
            background: linear-gradient(135deg, #19b9b0, #0a8f88);
        }

        .collection-summary-card > div {
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .collection-summary-card small {
            color: var(--summary-label-color, var(--secondary));
            font-size: var(--summary-label-size, 10px);
            font-weight: 650;
        }

        .collection-summary-card strong {
            margin-top: 7px;
            color: var(--summary-value-color, var(--heading));
            font-size: var(--summary-value-size, 20px);
            line-height: 1;
            font-weight: 800;
        }

        .collection-report-card {
            margin-bottom: var(--section-gap, 14px);
            overflow: hidden;
            background: var(--content-card-bg, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }

        .collection-card-header {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            background: var(--content-card-header-bg, var(--card-bg));
            border-bottom: 1px solid var(--border);
        }

        .collection-card-header h2 {
            margin: 0;
            color: var(--heading);
            font-size: var(--section-heading-size, 14px);
            font-weight: 800;
        }

        .collection-card-header h2 i {
            margin-right: 6px;
            color: var(--primary);
        }

        .collection-card-header p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: var(--paragraph-size, 11px);
        }

        .collection-filter-grid {
            display: grid;
            grid-template-columns: 145px 145px minmax(190px, 1fr) 170px 190px minmax(230px, 1.2fr) auto;
            gap: 12px;
            align-items: end;
            padding: 16px;
        }

        .collection-field label {
            display: block;
            margin-bottom: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .collection-field input,
        .collection-field select {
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

        .collection-field input:focus,
        .collection-field select:focus {
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
        }

        .filter-button {
            min-height: 40px;
        }

        .collection-pill {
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

        .collection-pill.success {
            color: #087a43;
            background: #e8f8ef;
            border-color: #b8e7cc;
        }

        .collection-pill.warning {
            color: #955f00;
            background: #fff2d8;
            border-color: #f4d79d;
        }

        .collection-pill.danger {
            color: #b42318;
            background: #fee9e7;
            border-color: #f3c1bc;
        }

        .collection-table-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-bottom: 1px solid var(--border);
        }

        .collection-table-toolbar label,
        .collection-table-toolbar > div {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
        }

        .collection-table-toolbar select,
        .collection-table-toolbar input {
            min-height: 34px;
            padding: 6px 8px;
            color: var(--input-text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            outline: 0;
            font-size: var(--label-size, 10px);
        }

        .collection-table-toolbar input {
            width: min(260px, 40vw);
        }

        .collection-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .collection-table {
            width: 100%;
            min-width: 1480px;
            border-collapse: collapse;
        }

        .transaction-table {
            min-width: 1750px;
        }

        .collection-table th,
        .collection-table td {
            padding: 10px 11px;
            color: var(--secondary);
            text-align: left;
            vertical-align: middle;
            white-space: nowrap;
            border-bottom: 1px solid color-mix(in srgb, var(--border) 78%, transparent);
            font-size: var(--table-text-size, 10px);
        }

        .collection-table th {
            color: var(--secondary);
            background: color-mix(in srgb, var(--page-bg) 58%, var(--card-bg));
            font-weight: 750;
        }

        .collection-table td strong {
            color: var(--heading);
            font-weight: 750;
        }

        .collection-table td small {
            display: block;
            margin-top: 3px;
            color: var(--muted);
            font-size: max(calc(var(--table-text-size, 10px) - 1px), 8px);
        }

        .collection-table tfoot th {
            color: var(--heading);
            background: color-mix(in srgb, var(--page-bg) 82%, var(--card-bg));
            font-weight: 800;
        }

        .danger-text {
            color: var(--danger) !important;
            font-weight: 750;
        }

        .success-text {
            color: #087a43 !important;
            font-weight: 800;
        }

        .collection-status {
            display: inline-flex;
            align-items: center;
            padding: 5px 8px;
            border-radius: 999px;
            font-size: max(calc(var(--table-text-size, 10px) - 1px), 8px);
            font-weight: 750;
        }

        .collection-status.primary {
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
        }

        .collection-status.success {
            color: #087a43;
            background: #e5f8ee;
        }

        .collection-status.warning {
            color: #955f00;
            background: #fff2d8;
        }

        .collection-status.danger {
            color: #b42318;
            background: #fee9e7;
        }

        .yes-badge {
            display: inline-flex;
            padding: 4px 7px;
            color: #087a43;
            background: #e5f8ee;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 750;
        }

        .proof-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 750;
        }

        .remarks-cell {
            max-width: 260px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .empty-row td {
            padding: 28px 16px;
            color: var(--muted);
            text-align: center;
        }

        .collection-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-top: 1px solid var(--border);
        }

        .collection-pagination > span {
            color: var(--muted);
            font-size: var(--label-size, 10px);
        }

        .collection-pagination > div {
            display: flex;
            gap: 6px;
        }

        .collection-pagination button {
            min-height: 32px;
            padding: 6px 10px;
            color: var(--secondary);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            cursor: pointer;
            font-size: var(--button-text-size, 10px);
        }

        .collection-pagination button:disabled {
            cursor: not-allowed;
            opacity: .45;
        }

        @media (max-width: 1450px) {
            .collection-summary-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .collection-filter-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        @media (max-width: 850px) {
            .collection-report-heading,
            .collection-card-header,
            .collection-table-toolbar,
            .collection-pagination {
                align-items: stretch;
                flex-direction: column;
            }

            .collection-summary-grid,
            .collection-filter-grid {
                grid-template-columns: 1fr;
            }

            .collection-table-toolbar input {
                width: 100%;
            }

            .collection-heading-actions .collection-button,
            .collection-header-tools .collection-button {
                flex: 1;
            }
        }

        @media print {
            .business-sidebar,
            .business-topbar,
            .collection-heading-actions,
            .collection-filter-card,
            .collection-table-toolbar,
            .collection-pagination,
            .collection-warning {
                display: none !important;
            }

            .business-main-shell,
            .business-page-content {
                margin: 0 !important;
                padding: 0 !important;
            }

            .collection-summary-grid {
                grid-template-columns: repeat(3, 1fr);
            }

            .collection-report-card,
            .collection-summary-card {
                box-shadow: none !important;
            }

            .collection-table {
                min-width: 0;
            }

            .collection-table th,
            .collection-table td {
                padding: 4px;
                font-size: 8px;
            }
        }
    </style>

    <script>
    (function () {
        "use strict";

        var states = {};

        function getRows(tableId) {
            var table = document.getElementById(tableId);

            if (!table) {
                return [];
            }

            return Array.prototype.slice.call(
                table.querySelectorAll("tbody tr:not(.empty-row)")
            );
        }

        function getFilteredRows(tableId) {
            var state = states[tableId];
            var rows = getRows(tableId);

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
            var state = states[tableId];
            var allRows = getRows(tableId);
            var filteredRows = getFilteredRows(tableId);
            var totalPages = Math.max(1, Math.ceil(filteredRows.length / state.size));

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

            pagination.querySelector("span").textContent = filteredRows.length
                ? "Showing " + (start + 1) + " to " + end +
                  " of " + filteredRows.length + " entries"
                : "Showing 0 to 0 of 0 entries";

            pagination.querySelector("[data-page-previous]").disabled = state.page <= 1;
            pagination.querySelector("[data-page-next]").disabled = state.page >= totalPages;
        }

        function initializeTable(tableId) {
            var table = document.getElementById(tableId);

            if (!table) {
                return;
            }

            states[tableId] = {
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
                states[tableId].size = parseInt(sizeSelect.value || 50, 10);

                sizeSelect.addEventListener("change", function () {
                    states[tableId].size = parseInt(sizeSelect.value || 50, 10);
                    states[tableId].page = 1;
                    renderTable(tableId);
                });
            }

            if (searchInput) {
                searchInput.addEventListener("input", function () {
                    states[tableId].search = searchInput.value.toLowerCase().trim();
                    states[tableId].page = 1;
                    renderTable(tableId);
                });
            }

            if (pagination) {
                pagination.querySelector("[data-page-previous]").addEventListener("click", function () {
                    if (states[tableId].page > 1) {
                        states[tableId].page--;
                        renderTable(tableId);
                    }
                });

                pagination.querySelector("[data-page-next]").addEventListener("click", function () {
                    var totalRows = getFilteredRows(tableId).length;
                    var totalPages = Math.max(1, Math.ceil(totalRows / states[tableId].size));

                    if (states[tableId].page < totalPages) {
                        states[tableId].page++;
                        renderTable(tableId);
                    }
                });
            }

            renderTable(tableId);
        }

        window.exportCollectionTable = function (tableId, filename) {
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
        };

        initializeTable("assignedCollectionTable");
        initializeTable("collectionTransactionTable");
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
