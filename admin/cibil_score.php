<?php
declare(strict_types=1);

ob_start();

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/includes/business-auth.php';

$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

$auditFile = __DIR__ . '/includes/audit-log.php';
if (is_file($auditFile)) {
    require_once $auditFile;
}

business_login_check(true);

/* --------------------------------------------------------------------------
   COMMON HELPERS
-------------------------------------------------------------------------- */

if (!function_exists('cs_h')) {
    function cs_h($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('cs_money')) {
    function cs_money($value): string
    {
        return '₹' . number_format((float)$value, 2);
    }
}

if (!function_exists('cs_date')) {
    function cs_date($value, bool $withTime = false): string
    {
        $value = trim((string)($value ?? ''));

        if (
            $value === '' ||
            $value === '0000-00-00' ||
            $value === '0000-00-00 00:00:00'
        ) {
            return '—';
        }

        $timestamp = strtotime($value);

        if (!$timestamp) {
            return $value;
        }

        return date($withTime ? 'd-m-Y h:i A' : 'd-m-Y', $timestamp);
    }
}

if (!function_exists('cs_business_id')) {
    function cs_business_id(): int
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('cs_branch_id')) {
    function cs_branch_id(): int
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

if (!function_exists('cs_user_id')) {
    function cs_user_id(): int
    {
        $candidates = array(
            $_SESSION['business_user']['id'] ?? 0,
            $_SESSION['user']['id'] ?? 0,
            $_SESSION['user_id'] ?? 0,
            $_SESSION['id'] ?? 0
        );

        foreach ($candidates as $candidate) {
            if ((int)$candidate > 0) {
                return (int)$candidate;
            }
        }

        return 0;
    }
}

if (!function_exists('cs_is_admin')) {
    function cs_is_admin(): bool
    {
        return (
            !empty($_SESSION['is_business_admin']) ||
            !empty($_SESSION['business_user']['is_business_admin']) ||
            !empty($_SESSION['is_super_admin']) ||
            !empty($_SESSION['platform_user']['is_super_admin'])
        );
    }
}

if (!function_exists('cs_can')) {
    function cs_can(PDO $pdo, string $permission): bool
    {
        if (cs_is_admin()) {
            return true;
        }

        if (!function_exists('business_can')) {
            return false;
        }

        try {
            $reflection = new ReflectionFunction('business_can');

            if ($reflection->getNumberOfParameters() >= 2) {
                return (bool)business_can($pdo, $permission);
            }

            return (bool)business_can($permission);
        } catch (Throwable $exception) {
            return false;
        }
    }
}

if (!function_exists('cs_require_access')) {
    function cs_require_access(PDO $pdo): void
    {
        $allowed = (
            cs_is_admin() ||
            cs_can($pdo, 'cibil_score.view') ||
            cs_can($pdo, 'customers.view') ||
            cs_can($pdo, 'reports.view')
        );

        if (!$allowed) {
            http_response_code(403);
            exit('You do not have permission to view the customer CIBIL score.');
        }
    }
}

if (!function_exists('cs_table_exists')) {
    function cs_table_exists(PDO $pdo, string $table): bool
    {
        static $cache = array();

        if (array_key_exists($table, $cache)) {
            return $cache[$table];
        }

        try {
            $statement = $pdo->query(
                'SHOW TABLES LIKE ' . $pdo->quote($table)
            );

            $cache[$table] = (bool)$statement->fetchColumn();
        } catch (Throwable $exception) {
            $cache[$table] = false;
        }

        return $cache[$table];
    }
}

if (!function_exists('cs_first_table')) {
    function cs_first_table(PDO $pdo, array $tables): string
    {
        foreach ($tables as $table) {
            if (cs_table_exists($pdo, (string)$table)) {
                return (string)$table;
            }
        }

        return '';
    }
}

if (!function_exists('cs_columns')) {
    function cs_columns(PDO $pdo, string $table): array
    {
        static $cache = array();

        if (isset($cache[$table])) {
            return $cache[$table];
        }

        $cache[$table] = array();

        try {
            $safeTable = str_replace('`', '``', $table);
            $rows = $pdo->query("SHOW COLUMNS FROM `{$safeTable}`")
                ->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $cache[$table][(string)$row['Field']] = true;
            }
        } catch (Throwable $exception) {
            $cache[$table] = array();
        }

        return $cache[$table];
    }
}

if (!function_exists('cs_first_column')) {
    function cs_first_column(array $columns, array $candidates): string
    {
        foreach ($candidates as $candidate) {
            if (isset($columns[$candidate])) {
                return (string)$candidate;
            }
        }

        return '';
    }
}

if (!function_exists('cs_ident')) {
    function cs_ident(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}

if (!function_exists('cs_active_sql')) {
    function cs_active_sql(string $alias, array $columns): string
    {
        $conditions = array();

        if (isset($columns['deleted_at'])) {
            $conditions[] = "{$alias}.deleted_at IS NULL";
        }

        if (isset($columns['status'])) {
            $conditions[] = "(
                {$alias}.status IS NULL
                OR TRIM(CAST({$alias}.status AS CHAR)) = ''
                OR LOWER(TRIM(CAST({$alias}.status AS CHAR)))
                    IN ('1','active','approved','enabled','yes','confirmed')
            )";
        }

        return $conditions
            ? implode(' AND ', $conditions)
            : '1 = 1';
    }
}

if (!function_exists('cs_scope_sql')) {
    function cs_scope_sql(
        string $alias,
        array $columns,
        int $businessId,
        int $branchId,
        array &$params
    ): array {
        $conditions = array();

        if (isset($columns['business_id'])) {
            $conditions[] = "{$alias}.business_id = ?";
            $params[] = $businessId;
        }

        if (isset($columns['branch_id'])) {
            $conditions[] = "{$alias}.branch_id = ?";
            $params[] = $branchId;
        }

        return $conditions;
    }
}

if (!function_exists('cs_score_limit')) {
    function cs_score_limit($value): int
    {
        return max(0, min(100, (int)round((float)$value)));
    }
}

if (!function_exists('cs_history_value')) {
    function cs_history_value(
        array $row,
        string $field,
        string $jsonKey,
        $default = 0
    ) {
        if (
            array_key_exists($field, $row) &&
            $row[$field] !== '' &&
            $row[$field] !== null
        ) {
            return $row[$field];
        }

        $decoded = array();

        if (!empty($row['score_json'])) {
            $json = json_decode((string)$row['score_json'], true);

            if (is_array($json)) {
                $decoded = $json;
            }
        }

        return array_key_exists($jsonKey, $decoded)
            ? $decoded[$jsonKey]
            : $default;
    }
}

if (!function_exists('cs_normalize_date')) {
    function cs_normalize_date($value): string
    {
        $value = trim((string)$value);

        if (
            $value === '' ||
            $value === '0000-00-00' ||
            $value === '0000-00-00 00:00:00'
        ) {
            return '';
        }

        $timestamp = strtotime($value);

        return $timestamp
            ? date('Y-m-d', $timestamp)
            : '';
    }
}

if (!function_exists('cs_history_install')) {
    function cs_history_install(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `customer_cibil_score_history` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `business_id` bigint(20) UNSIGNED NOT NULL,
                `branch_id` bigint(20) UNSIGNED NOT NULL,
                `customer_id` bigint(20) UNSIGNED NOT NULL,
                `score` int(11) NOT NULL DEFAULT 0,
                `score_level` varchar(50) DEFAULT NULL,
                `paid_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
                `payable_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
                `due_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
                `payment_count` int(11) NOT NULL DEFAULT 0,
                `overdue_count` int(11) NOT NULL DEFAULT 0,
                `delay_days` int(11) NOT NULL DEFAULT 0,
                `paid_ratio` decimal(8,2) NOT NULL DEFAULT 0.00,
                `advance_amount` decimal(18,2) NOT NULL DEFAULT 0.00,
                `available_advance` decimal(18,2) NOT NULL DEFAULT 0.00,
                `advance_payment_count` int(11) NOT NULL DEFAULT 0,
                `advance_bonus` decimal(8,2) NOT NULL DEFAULT 0.00,
                `score_json` longtext DEFAULT NULL,
                `created_by` bigint(20) UNSIGNED DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_ccsh_scope_customer`
                    (`business_id`, `branch_id`, `customer_id`, `created_at`),
                KEY `idx_ccsh_scope_score`
                    (`business_id`, `branch_id`, `score`, `created_at`)
            ) ENGINE=InnoDB
              DEFAULT CHARSET=utf8mb4
              COLLATE=utf8mb4_unicode_ci
        ");
    }
}

cs_require_access($pdo);

$businessId = cs_business_id();
$branchId = cs_branch_id();

if ($businessId <= 0 || $branchId <= 0) {
    http_response_code(400);
    exit('Select a valid business branch before checking the CIBIL score.');
}

/* --------------------------------------------------------------------------
   CURRENT TABLE DETECTION
-------------------------------------------------------------------------- */

$customerTable = cs_first_table(
    $pdo,
    array('customers', 'tbl_customer')
);

$schemeTable = cs_first_table(
    $pdo,
    array('chit_schemes', 'tbl_scheme')
);

$termTable = cs_first_table(
    $pdo,
    array(
        'chit_scheme_terms',
        'tbl_scheme_fixed_months',
        'tbl_scheme_terms'
    )
);

$bookingTable = cs_first_table(
    $pdo,
    array(
        'tbl_scheme_customer_bookings',
        'scheme_customer_bookings',
        'tbl_scheme_details'
    )
);

$paymentTable = cs_first_table(
    $pdo,
    array('tbl_scheme_payments', 'scheme_payments')
);

if ($customerTable === '') {
    http_response_code(500);
    exit('Customer table was not found.');
}

$customerColumns = cs_columns($pdo, $customerTable);
$schemeColumns = $schemeTable !== ''
    ? cs_columns($pdo, $schemeTable)
    : array();
$termColumns = $termTable !== ''
    ? cs_columns($pdo, $termTable)
    : array();
$bookingColumns = $bookingTable !== ''
    ? cs_columns($pdo, $bookingTable)
    : array();
$paymentColumns = $paymentTable !== ''
    ? cs_columns($pdo, $paymentTable)
    : array();

$customerNameColumn = cs_first_column(
    $customerColumns,
    array('name', 'customer_name', 'full_name')
);

if ($customerNameColumn === '') {
    http_response_code(500);
    exit('Customer name column was not found.');
}

$customerCodeColumn = cs_first_column(
    $customerColumns,
    array('customer_code', 'code')
);

$customerPhoneColumn = cs_first_column(
    $customerColumns,
    array('phone', 'mobile', 'phone_number')
);

$customerWhatsappColumn = cs_first_column(
    $customerColumns,
    array('whatsapp', 'whatsapp_number', 'whatsapp_no')
);

$customerStatusColumn = isset($customerColumns['status'])
    ? 'status'
    : '';

$customerEliteColumn = cs_first_column(
    $customerColumns,
    array('is_elite', 'elite_customer', 'is_vip')
);

$schemeNameColumn = cs_first_column(
    $schemeColumns,
    array('scheme_name', 'name')
);

$schemeCodeColumn = cs_first_column(
    $schemeColumns,
    array('scheme_code', 'code')
);

$schemeAmountColumn = cs_first_column(
    $schemeColumns,
    array('scheme_amount', 'amount', 'chit_amount')
);

$schemeMemberLimitColumn = cs_first_column(
    $schemeColumns,
    array('member_limit', 'months', 'duration_months', 'term_count')
);

$schemePerTermColumn = cs_first_column(
    $schemeColumns,
    array('per_term_amount', 'monthly_amount', 'installment_amount')
);

$termSchemeColumn = cs_first_column(
    $termColumns,
    array('scheme_id', 'tbl_scheme_id')
);

$termNumberColumn = cs_first_column(
    $termColumns,
    array('term_no', 'month_no', 'month_number', 'installment_no')
);

$termDateColumn = cs_first_column(
    $termColumns,
    array('term_date', 'schedule_date', 'due_date', 'payment_date', 'date')
);

$termPayableColumn = cs_first_column(
    $termColumns,
    array('payable_amount', 'monthly_amount', 'installment_amount', 'amount')
);

$termDiscountColumn = cs_first_column(
    $termColumns,
    array('discount_amount', 'discount')
);

$termPayoutColumn = cs_first_column(
    $termColumns,
    array('payout_amount', 'settle_amount', 'settlement_amount')
);

$bookingCustomerColumn = cs_first_column(
    $bookingColumns,
    array('customer_id', 'tbl_customer_id')
);

$bookingSchemeColumn = cs_first_column(
    $bookingColumns,
    array('scheme_id', 'tbl_scheme_id')
);

$paymentCustomerColumn = cs_first_column(
    $paymentColumns,
    array('customer_id', 'tbl_customer_id')
);

$paymentSchemeColumn = cs_first_column(
    $paymentColumns,
    array('tbl_scheme_id', 'scheme_master_id', 'chit_scheme_id')
);

$paymentTermColumn = cs_first_column(
    $paymentColumns,
    array('scheme_id', 'term_id', 'scheme_detail_id')
);

$paymentAmountColumn = cs_first_column(
    $paymentColumns,
    array('amount', 'paid_amount', 'collection_amount')
);

$paymentActualColumn = cs_first_column(
    $paymentColumns,
    array('actual_amount', 'payable_amount', 'chit_amount')
);

$paymentDateColumn = cs_first_column(
    $paymentColumns,
    array('date', 'payment_date', 'collected_at', 'created_at')
);

$paymentMethodColumn = cs_first_column(
    $paymentColumns,
    array('pay_method', 'payment_method', 'method')
);

$paymentTypeColumn = cs_first_column(
    $paymentColumns,
    array('payment_type', 'pay_type', 'type')
);

$paymentAdvanceColumn = cs_first_column(
    $paymentColumns,
    array('advance_amount', 'advance_paid')
);

$paymentAdvanceFlagColumn = cs_first_column(
    $paymentColumns,
    array('is_advance', 'advance_flag')
);

/* --------------------------------------------------------------------------
   PAGE DATA
-------------------------------------------------------------------------- */

$errorMessage = '';
$setupError = '';
$customers = array();
$customer = null;
$paymentRows = array();
$scheduleRows = array();
$historyRows = array();
$customerId = max(0, (int)($_GET['customer_id'] ?? 0));

$score = null;
$scoreLevel = 'Not Checked';
$scoreClass = 'average';

$totalPaid = 0.0;
$totalAppliedPaid = 0.0;
$totalPayable = 0.0;
$totalDue = 0.0;
$paymentCount = 0;
$overdueCount = 0;
$delayDays = 0;
$paidRatio = 0.0;
$lastPaymentDate = '—';

$baseScore = 50.0;
$paidScore = 0.0;
$regularityScore = 0.0;
$eliteBonus = 0.0;
$activeBonus = 0.0;
$advanceBonus = 0.0;
$delayPenalty = 0.0;
$duePenalty = 0.0;

$totalAdvancePaid = 0.0;
$totalAdvanceUsed = 0.0;
$availableAdvance = 0.0;
$advancePaymentCount = 0;
$advanceRatio = 0.0;

$historyReady = true;

try {
    cs_history_install($pdo);
} catch (Throwable $exception) {
    $historyReady = false;
    $setupError =
        'Score history table could not be created automatically. ' .
        'Run cibil-score-install.sql once. ' .
        $exception->getMessage();
}

/* --------------------------------------------------------------------------
   CUSTOMER LIST
-------------------------------------------------------------------------- */

try {
    $customerSelect = array(
        'c.id',
        "c." . cs_ident($customerNameColumn) . " AS customer_name",
        $customerCodeColumn !== ''
            ? "COALESCE(c." . cs_ident($customerCodeColumn) . ", '') AS customer_code"
            : "CONCAT('CUS-', LPAD(c.id, 5, '0')) AS customer_code",
        $customerPhoneColumn !== ''
            ? "COALESCE(c." . cs_ident($customerPhoneColumn) . ", '') AS customer_phone"
            : "'' AS customer_phone",
        $customerWhatsappColumn !== ''
            ? "COALESCE(c." . cs_ident($customerWhatsappColumn) . ", '') AS customer_whatsapp"
            : "'' AS customer_whatsapp",
        $customerStatusColumn !== ''
            ? "COALESCE(c.status, '') AS customer_status"
            : "'Active' AS customer_status",
        $customerEliteColumn !== ''
            ? "COALESCE(c." . cs_ident($customerEliteColumn) . ", 0) AS is_elite"
            : '0 AS is_elite'
    );

    $where = array(cs_active_sql('c', $customerColumns));
    $params = array();

    $where = array_merge(
        $where,
        cs_scope_sql(
            'c',
            $customerColumns,
            $businessId,
            $branchId,
            $params
        )
    );

    $statement = $pdo->prepare("
        SELECT " . implode(', ', $customerSelect) . "
        FROM " . cs_ident($customerTable) . " c
        WHERE " . implode(' AND ', $where) . "
        ORDER BY c." . cs_ident($customerNameColumn) . " ASC, c.id DESC
    ");
    $statement->execute($params);
    $customers = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    $errorMessage = 'Unable to load customers: ' . $exception->getMessage();
}

/* --------------------------------------------------------------------------
   SELECTED CUSTOMER
-------------------------------------------------------------------------- */

if ($customerId > 0) {
    try {
        $where = array(
            'c.id = ?',
            cs_active_sql('c', $customerColumns)
        );
        $params = array($customerId);

        $where = array_merge(
            $where,
            cs_scope_sql(
                'c',
                $customerColumns,
                $businessId,
                $branchId,
                $params
            )
        );

        $statement = $pdo->prepare("
            SELECT
                c.*,
                c." . cs_ident($customerNameColumn) . " AS customer_name,
                " . (
                    $customerCodeColumn !== ''
                        ? "COALESCE(c." . cs_ident($customerCodeColumn) . ", '')"
                        : "CONCAT('CUS-', LPAD(c.id, 5, '0'))"
                ) . " AS customer_code,
                " . (
                    $customerPhoneColumn !== ''
                        ? "COALESCE(c." . cs_ident($customerPhoneColumn) . ", '')"
                        : "''"
                ) . " AS customer_phone,
                " . (
                    $customerWhatsappColumn !== ''
                        ? "COALESCE(c." . cs_ident($customerWhatsappColumn) . ", '')"
                        : "''"
                ) . " AS customer_whatsapp,
                " . (
                    $customerStatusColumn !== ''
                        ? "COALESCE(c.status, '')"
                        : "'Active'"
                ) . " AS customer_status,
                " . (
                    $customerEliteColumn !== ''
                        ? "COALESCE(c." . cs_ident($customerEliteColumn) . ", 0)"
                        : '0'
                ) . " AS is_elite
            FROM " . cs_ident($customerTable) . " c
            WHERE " . implode(' AND ', $where) . "
            LIMIT 1
        ");
        $statement->execute($params);
        $customer = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $exception) {
        $customer = null;
        $errorMessage = 'Unable to load customer: ' . $exception->getMessage();
    }
}

/* --------------------------------------------------------------------------
   PAYMENT DATA
-------------------------------------------------------------------------- */

if (
    $customer &&
    $paymentTable !== '' &&
    $paymentCustomerColumn !== '' &&
    $paymentAmountColumn !== ''
) {
    try {
        $select = array(
            'p.*',
            "p." . cs_ident($paymentAmountColumn) . " AS paid_amount",
            $paymentActualColumn !== ''
                ? "COALESCE(p." . cs_ident($paymentActualColumn) . ", 0) AS actual_payable"
                : '0 AS actual_payable',
            $paymentDateColumn !== ''
                ? "p." . cs_ident($paymentDateColumn) . " AS payment_date"
                : 'NULL AS payment_date',
            $paymentMethodColumn !== ''
                ? "COALESCE(p." . cs_ident($paymentMethodColumn) . ", '') AS payment_method"
                : "'' AS payment_method",
            $paymentTypeColumn !== ''
                ? "COALESCE(p." . cs_ident($paymentTypeColumn) . ", '') AS payment_type_text"
                : "'' AS payment_type_text",
            $paymentAdvanceColumn !== ''
                ? "COALESCE(p." . cs_ident($paymentAdvanceColumn) . ", 0) AS advance_amount_value"
                : '0 AS advance_amount_value',
            $paymentAdvanceFlagColumn !== ''
                ? "COALESCE(p." . cs_ident($paymentAdvanceFlagColumn) . ", 0) AS is_advance_value"
                : '0 AS is_advance_value',
            $paymentSchemeColumn !== ''
                ? "COALESCE(p." . cs_ident($paymentSchemeColumn) . ", 0) AS payment_scheme_id"
                : '0 AS payment_scheme_id',
            $paymentTermColumn !== ''
                ? "COALESCE(p." . cs_ident($paymentTermColumn) . ", 0) AS payment_term_id"
                : '0 AS payment_term_id'
        );

        $joins = array();

        if (
            $schemeTable !== '' &&
            $schemeNameColumn !== '' &&
            $paymentSchemeColumn !== ''
        ) {
            $joins[] = "
                LEFT JOIN " . cs_ident($schemeTable) . " s
                    ON s.id = p." . cs_ident($paymentSchemeColumn);

            $select[] =
                "COALESCE(s." . cs_ident($schemeNameColumn) . ", '') AS scheme_name";

            $select[] =
                $schemeCodeColumn !== ''
                    ? "COALESCE(s." . cs_ident($schemeCodeColumn) . ", '') AS scheme_code"
                    : "'' AS scheme_code";
        } else {
            $select[] = "'' AS scheme_name";
            $select[] = "'' AS scheme_code";
        }

        if (
            $termTable !== '' &&
            $paymentTermColumn !== ''
        ) {
            $joins[] = "
                LEFT JOIN " . cs_ident($termTable) . " t
                    ON t.id = p." . cs_ident($paymentTermColumn);

            $select[] =
                $termNumberColumn !== ''
                    ? "COALESCE(t." . cs_ident($termNumberColumn) . ", 0) AS term_no"
                    : '0 AS term_no';

            $select[] =
                $termDateColumn !== ''
                    ? "t." . cs_ident($termDateColumn) . " AS term_date"
                    : 'NULL AS term_date';
        } else {
            $select[] = '0 AS term_no';
            $select[] = 'NULL AS term_date';
        }

        $where = array(
            "p." . cs_ident($paymentCustomerColumn) . " = ?"
        );
        $params = array($customerId);

        $where = array_merge(
            $where,
            cs_scope_sql(
                'p',
                $paymentColumns,
                $businessId,
                $branchId,
                $params
            )
        );

        if (isset($paymentColumns['deleted_at'])) {
            $where[] = 'p.deleted_at IS NULL';
        }

        if (isset($paymentColumns['status'])) {
            $where[] = "(
                p.status IS NULL
                OR TRIM(CAST(p.status AS CHAR)) = ''
                OR LOWER(TRIM(CAST(p.status AS CHAR)))
                    IN ('1','active','approved','completed','paid','success')
            )";
        }

        $orderSql = $paymentDateColumn !== ''
            ? "p." . cs_ident($paymentDateColumn) . " DESC, p.id DESC"
            : 'p.id DESC';

        $statement = $pdo->prepare("
            SELECT " . implode(', ', $select) . "
            FROM " . cs_ident($paymentTable) . " p
            " . implode("\n", $joins) . "
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$orderSql}
        ");
        $statement->execute($params);
        $paymentRows = $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        $paymentRows = array();
        $errorMessage =
            'Unable to load payment data: ' .
            $exception->getMessage();
    }
}

/* --------------------------------------------------------------------------
   SCHEDULE DATA
-------------------------------------------------------------------------- */

if (
    $customer &&
    $schemeTable !== '' &&
    $termTable !== '' &&
    $bookingTable !== '' &&
    $bookingCustomerColumn !== '' &&
    $bookingSchemeColumn !== '' &&
    $termSchemeColumn !== '' &&
    $schemeNameColumn !== ''
) {
    try {
        $select = array(
            's.id AS scheme_id',
            "s." . cs_ident($schemeNameColumn) . " AS scheme_name",
            $schemeCodeColumn !== ''
                ? "COALESCE(s." . cs_ident($schemeCodeColumn) . ", '') AS scheme_code"
                : "'' AS scheme_code",
            $schemeAmountColumn !== ''
                ? "COALESCE(s." . cs_ident($schemeAmountColumn) . ", 0) AS scheme_amount"
                : '0 AS scheme_amount',
            $schemeMemberLimitColumn !== ''
                ? "COALESCE(s." . cs_ident($schemeMemberLimitColumn) . ", 0) AS member_limit"
                : '0 AS member_limit',
            $schemePerTermColumn !== ''
                ? "COALESCE(s." . cs_ident($schemePerTermColumn) . ", 0) AS per_term_amount"
                : '0 AS per_term_amount',
            't.id AS term_id',
            $termNumberColumn !== ''
                ? "COALESCE(t." . cs_ident($termNumberColumn) . ", 0) AS term_no"
                : '0 AS term_no',
            $termDateColumn !== ''
                ? "t." . cs_ident($termDateColumn) . " AS term_date"
                : 'NULL AS term_date',
            $termPayableColumn !== ''
                ? "COALESCE(t." . cs_ident($termPayableColumn) . ", 0) AS term_payable"
                : '0 AS term_payable',
            $termDiscountColumn !== ''
                ? "COALESCE(t." . cs_ident($termDiscountColumn) . ", 0) AS discount_amount"
                : '0 AS discount_amount',
            $termPayoutColumn !== ''
                ? "COALESCE(t." . cs_ident($termPayoutColumn) . ", 0) AS payout_amount"
                : '0 AS payout_amount'
        );

        $where = array(
            "b." . cs_ident($bookingCustomerColumn) . " = ?",
            "t." . cs_ident($termSchemeColumn) . " = s.id",
            cs_active_sql('s', $schemeColumns)
        );
        $params = array($customerId);

        $where = array_merge(
            $where,
            cs_scope_sql(
                'b',
                $bookingColumns,
                $businessId,
                $branchId,
                $params
            )
        );

        if (isset($bookingColumns['deleted_at'])) {
            $where[] = 'b.deleted_at IS NULL';
        }

        if (isset($bookingColumns['booking_status'])) {
            $where[] = "(
                b.booking_status IS NULL
                OR TRIM(CAST(b.booking_status AS CHAR)) = ''
                OR LOWER(TRIM(CAST(b.booking_status AS CHAR)))
                    IN ('1','active','confirmed','approved')
            )";
        }

        $where = array_merge(
            $where,
            cs_scope_sql(
                's',
                $schemeColumns,
                $businessId,
                $branchId,
                $params
            )
        );

        $where = array_merge(
            $where,
            cs_scope_sql(
                't',
                $termColumns,
                $businessId,
                $branchId,
                $params
            )
        );

        if (isset($termColumns['deleted_at'])) {
            $where[] = 't.deleted_at IS NULL';
        }

        $orderParts = array('s.id ASC');

        if ($termNumberColumn !== '') {
            $orderParts[] =
                "t." . cs_ident($termNumberColumn) . " ASC";
        }

        if ($termDateColumn !== '') {
            $orderParts[] =
                "t." . cs_ident($termDateColumn) . " ASC";
        }

        $orderParts[] = 't.id ASC';

        $statement = $pdo->prepare("
            SELECT DISTINCT " . implode(', ', $select) . "
            FROM " . cs_ident($bookingTable) . " b
            INNER JOIN " . cs_ident($schemeTable) . " s
                ON s.id = b." . cs_ident($bookingSchemeColumn) . "
            INNER JOIN " . cs_ident($termTable) . " t
                ON t." . cs_ident($termSchemeColumn) . " = s.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY " . implode(', ', $orderParts) . "
        ");
        $statement->execute($params);
        $scheduleRows = $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        $scheduleRows = array();
        $errorMessage =
            'Unable to load scheme schedule: ' .
            $exception->getMessage();
    }
}

/* --------------------------------------------------------------------------
   SCORE CALCULATION
-------------------------------------------------------------------------- */

$paymentsByTerm = array();
$paymentsByScheme = array();
$today = date('Y-m-d');

if ($customer) {
    foreach ($paymentRows as $index => $paymentRow) {
        $amount = max(
            (float)($paymentRow['paid_amount'] ?? 0),
            0
        );

        $actualPayable = max(
            (float)($paymentRow['actual_payable'] ?? 0),
            0
        );

        $totalPaid += $amount;
        $paymentCount++;

        $schemeId = (int)($paymentRow['payment_scheme_id'] ?? 0);
        $termId = (int)($paymentRow['payment_term_id'] ?? 0);

        if ($termId > 0) {
            if (!isset($paymentsByTerm[$termId])) {
                $paymentsByTerm[$termId] = 0.0;
            }

            $paymentsByTerm[$termId] += $amount;
            $totalAppliedPaid += $amount;
        }

        if ($schemeId > 0) {
            if (!isset($paymentsByScheme[$schemeId])) {
                $paymentsByScheme[$schemeId] = 0.0;
            }

            $paymentsByScheme[$schemeId] += $amount;
        }

        $paymentTypeText = strtolower(
            trim((string)($paymentRow['payment_type_text'] ?? ''))
        );

        $advanceAmount = max(
            (float)($paymentRow['advance_amount_value'] ?? 0),
            0
        );

        $isAdvance = (
            (int)($paymentRow['is_advance_value'] ?? 0) === 1 ||
            $advanceAmount > 0 ||
            strpos($paymentTypeText, 'advance') !== false ||
            $termId === 0
        );

        if ($advanceAmount <= 0 && $isAdvance) {
            $advanceAmount = $amount;
        }

        $isAdvanceAdjustment = (
            $isAdvance &&
            $termId > 0 &&
            (
                strpos($paymentTypeText, 'adjust') !== false ||
                strpos($paymentTypeText, 'use') !== false ||
                strpos($paymentTypeText, 'advance') !== false
            )
        );

        if ($isAdvanceAdjustment) {
            $totalAdvanceUsed += $advanceAmount;
        } elseif ($isAdvance && $advanceAmount > 0) {
            $totalAdvancePaid += $advanceAmount;
            $advancePaymentCount++;
        }

        if (
            $index === 0 &&
            !empty($paymentRow['payment_date'])
        ) {
            $lastPaymentDate = cs_date(
                $paymentRow['payment_date'],
                true
            );
        }
    }

    $availableAdvance = max(
        $totalAdvancePaid - $totalAdvanceUsed,
        0
    );

    foreach ($scheduleRows as &$scheduleRow) {
        $scheduledAmount = max(
            (float)($scheduleRow['term_payable'] ?? 0),
            0
        );

        if (
            $scheduledAmount <= 0 &&
            (float)($scheduleRow['per_term_amount'] ?? 0) > 0
        ) {
            $scheduledAmount =
                (float)$scheduleRow['per_term_amount'];
        }

        if (
            $scheduledAmount <= 0 &&
            (float)($scheduleRow['scheme_amount'] ?? 0) > 0 &&
            (int)($scheduleRow['member_limit'] ?? 0) > 0
        ) {
            $scheduledAmount =
                (float)$scheduleRow['scheme_amount'] /
                (int)$scheduleRow['member_limit'];
        }

        $termId = (int)$scheduleRow['term_id'];
        $paidAmount = max(
            (float)($paymentsByTerm[$termId] ?? 0),
            0
        );

        $balanceAmount = max(
            $scheduledAmount - $paidAmount,
            0
        );

        $termDate = cs_normalize_date(
            $scheduleRow['term_date'] ?? ''
        );

        $isDueNow = (
            $termDate === '' ||
            $termDate <= $today
        );

        $isOverdue = (
            $termDate !== '' &&
            $termDate < $today &&
            $balanceAmount > 0.009
        );

        $scheduleRow['scheduled_amount'] = $scheduledAmount;
        $scheduleRow['paid_amount'] = $paidAmount;
        $scheduleRow['balance_amount'] = $balanceAmount;
        $scheduleRow['is_due_now'] = $isDueNow ? 1 : 0;
        $scheduleRow['is_overdue'] = $isOverdue ? 1 : 0;

        if ($isDueNow) {
            $totalPayable += $scheduledAmount;
            $totalDue += $balanceAmount;
        }

        if ($isOverdue) {
            $overdueCount++;

            $dueTimestamp = strtotime($termDate);
            $todayTimestamp = strtotime($today);

            if ($dueTimestamp && $todayTimestamp) {
                $delayDays += max(
                    0,
                    (int)floor(
                        ($todayTimestamp - $dueTimestamp) / 86400
                    )
                );
            }
        }
    }
    unset($scheduleRow);

    /*
     * Fallback for older databases without a usable scheme schedule.
     */
    if ($totalPayable <= 0) {
        foreach ($paymentRows as $paymentRow) {
            $actualPayable = max(
                (float)($paymentRow['actual_payable'] ?? 0),
                0
            );

            if ($actualPayable > 0) {
                $totalPayable += $actualPayable;
            }
        }
    }

    if ($totalAppliedPaid <= 0) {
        $totalAppliedPaid = max(
            $totalPaid - $totalAdvancePaid,
            0
        );
    }

    if (
        $totalDue <= 0 &&
        $totalPayable > 0 &&
        $totalAppliedPaid < $totalPayable
    ) {
        $totalDue = max(
            $totalPayable - $totalAppliedPaid,
            0
        );
    }

    if ($totalPayable > 0) {
        $paidRatio = min(
            100,
            max(
                0,
                ($totalAppliedPaid / $totalPayable) * 100
            )
        );
    } elseif ($paymentCount > 0) {
        $paidRatio = 100.0;
    }

    $paidScore = min(
        25,
        ($paidRatio / 100) * 25
    );

    $regularityScore = min(
        15,
        ($paymentCount / 12) * 15
    );

    $eliteBonus =
        (int)($customer['is_elite'] ?? 0) === 1
            ? 5
            : 0;

    $statusText = strtolower(
        trim((string)($customer['customer_status'] ?? 'active'))
    );

    $activeBonus = in_array(
        $statusText,
        array('', '1', 'active', 'approved', 'enabled', 'yes'),
        true
    ) ? 5 : 0;

    if ($totalAdvancePaid > 0) {
        $advanceRatio = $totalPayable > 0
            ? min(
                100,
                max(
                    0,
                    ($totalAdvancePaid / $totalPayable) * 100
                )
            )
            : 100;

        $advanceAmountBonus = min(
            7,
            ($advanceRatio / 100) * 7
        );

        $advanceFrequencyBonus = min(
            3,
            $advancePaymentCount * 0.75
        );

        $advanceBonus = min(
            10,
            max(
                1,
                $advanceAmountBonus + $advanceFrequencyBonus
            )
        );
    }

    $delayPenalty = min(
        30,
        ($overdueCount * 3) +
        ($delayDays * 0.20)
    );

    $dueRatio = $totalPayable > 0
        ? min(
            100,
            max(
                0,
                ($totalDue / $totalPayable) * 100
            )
        )
        : 0;

    $duePenalty = min(
        20,
        ($dueRatio / 100) * 20
    );

    $score = cs_score_limit(
        $baseScore +
        $paidScore +
        $regularityScore +
        $eliteBonus +
        $activeBonus +
        $advanceBonus -
        $delayPenalty -
        $duePenalty
    );

    if ($score >= 85) {
        $scoreLevel = 'Excellent';
        $scoreClass = 'excellent';
    } elseif ($score >= 70) {
        $scoreLevel = 'Good';
        $scoreClass = 'good';
    } elseif ($score >= 50) {
        $scoreLevel = 'Average';
        $scoreClass = 'average';
    } else {
        $scoreLevel = 'Poor';
        $scoreClass = 'poor';
    }

    if ($historyReady) {
        try {
            $scoreData = array(
                'base_score' => round($baseScore, 2),
                'paid_score' => round($paidScore, 2),
                'regularity_score' => round($regularityScore, 2),
                'elite_bonus' => round($eliteBonus, 2),
                'active_bonus' => round($activeBonus, 2),
                'advance_paid' => round($totalAdvancePaid, 2),
                'advance_used' => round($totalAdvanceUsed, 2),
                'available_advance' => round($availableAdvance, 2),
                'advance_payment_count' => $advancePaymentCount,
                'advance_ratio' => round($advanceRatio, 2),
                'advance_bonus' => round($advanceBonus, 2),
                'delay_penalty' => round($delayPenalty, 2),
                'due_penalty' => round($duePenalty, 2)
            );

            $lastStatement = $pdo->prepare("
                SELECT *
                FROM customer_cibil_score_history
                WHERE business_id = ?
                  AND branch_id = ?
                  AND customer_id = ?
                ORDER BY id DESC
                LIMIT 1
            ");
            $lastStatement->execute(
                array($businessId, $branchId, $customerId)
            );
            $lastHistory = $lastStatement->fetch(PDO::FETCH_ASSOC);

            $shouldStore = !$lastHistory;

            if ($lastHistory) {
                $sameResult = (
                    (int)$lastHistory['score'] === (int)$score &&
                    abs(
                        (float)$lastHistory['paid_amount'] -
                        (float)$totalPaid
                    ) < 0.01 &&
                    abs(
                        (float)$lastHistory['due_amount'] -
                        (float)$totalDue
                    ) < 0.01 &&
                    (int)$lastHistory['payment_count'] ===
                        (int)$paymentCount &&
                    (int)$lastHistory['overdue_count'] ===
                        (int)$overdueCount
                );

                $lastCreated = strtotime(
                    (string)$lastHistory['created_at']
                );

                $recent = (
                    $lastCreated &&
                    (time() - $lastCreated) < 300
                );

                $shouldStore = !($sameResult && $recent);
            }

            if ($shouldStore) {
                $insertStatement = $pdo->prepare("
                    INSERT INTO customer_cibil_score_history (
                        business_id,
                        branch_id,
                        customer_id,
                        score,
                        score_level,
                        paid_amount,
                        payable_amount,
                        due_amount,
                        payment_count,
                        overdue_count,
                        delay_days,
                        paid_ratio,
                        advance_amount,
                        available_advance,
                        advance_payment_count,
                        advance_bonus,
                        score_json,
                        created_by,
                        created_at
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
                    )
                ");

                $insertStatement->execute(array(
                    $businessId,
                    $branchId,
                    $customerId,
                    $score,
                    $scoreLevel,
                    $totalPaid,
                    $totalPayable,
                    $totalDue,
                    $paymentCount,
                    $overdueCount,
                    $delayDays,
                    $paidRatio,
                    $totalAdvancePaid,
                    $availableAdvance,
                    $advancePaymentCount,
                    $advanceBonus,
                    json_encode(
                        $scoreData,
                        JSON_UNESCAPED_UNICODE |
                        JSON_UNESCAPED_SLASHES
                    ),
                    cs_user_id() ?: null
                ));

                if (function_exists('audit_log_write')) {
                    try {
                        audit_log_write($pdo, array(
                            'action' => 'score',
                            'module' => 'customers',
                            'entity_type' => 'customer_cibil_score',
                            'entity_id' => $customerId,
                            'description' =>
                                'Customer internal CIBIL score calculated.',
                            'new_values' => array(
                                'customer_id' => $customerId,
                                'score' => $score,
                                'score_level' => $scoreLevel,
                                'paid_amount' => $totalPaid,
                                'due_amount' => $totalDue
                            )
                        ));
                    } catch (Throwable $exception) {
                        // Audit logging must not block score calculation.
                    }
                }
            }

            $historyStatement = $pdo->prepare("
                SELECT *
                FROM customer_cibil_score_history
                WHERE business_id = ?
                  AND branch_id = ?
                  AND customer_id = ?
                ORDER BY id DESC
                LIMIT 10
            ");
            $historyStatement->execute(
                array($businessId, $branchId, $customerId)
            );
            $historyRows = $historyStatement->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $exception) {
            $setupError =
                'Score was calculated, but history could not be stored: ' .
                $exception->getMessage();
        }
    }
}

/* --------------------------------------------------------------------------
   CHART DATA
-------------------------------------------------------------------------- */

$componentBars = array(
    array('Base', $baseScore, 'positive'),
    array('Paid', $paidScore, 'positive'),
    array('Regularity', $regularityScore, 'positive'),
    array('Elite', $eliteBonus, 'positive'),
    array('Active', $activeBonus, 'positive'),
    array('Advance', $advanceBonus, 'advance'),
    array('Delay', -$delayPenalty, 'negative'),
    array('Due', -$duePenalty, 'negative')
);

$monthlyPayable = array();
$monthlyPaid = array();
$monthlyDue = array();
$monthlyDueDate = array();
$monthlyScore = array();

foreach ($scheduleRows as $scheduleRow) {
    $termDate = cs_normalize_date(
        $scheduleRow['term_date'] ?? ''
    );

    if ($termDate === '') {
        continue;
    }

    $monthKey = date(
        'Y-m',
        strtotime($termDate)
    );

    if (!isset($monthlyPayable[$monthKey])) {
        $monthlyPayable[$monthKey] = 0.0;
        $monthlyPaid[$monthKey] = 0.0;
        $monthlyDue[$monthKey] = 0.0;
    }

    $monthlyPayable[$monthKey] +=
        (float)($scheduleRow['scheduled_amount'] ?? 0);

    $monthlyPaid[$monthKey] +=
        (float)($scheduleRow['paid_amount'] ?? 0);

    $monthlyDue[$monthKey] +=
        (float)($scheduleRow['balance_amount'] ?? 0);

    if (!isset($monthlyDueDate[$monthKey])) {
        $monthlyDueDate[$monthKey] = $termDate;
    } elseif ($termDate < $monthlyDueDate[$monthKey]) {
        $monthlyDueDate[$monthKey] = $termDate;
    }
}

foreach ($paymentRows as $paymentRow) {
    $paymentDate = cs_normalize_date(
        $paymentRow['payment_date'] ?? ''
    );

    if ($paymentDate === '') {
        continue;
    }

    $monthKey = date(
        'Y-m',
        strtotime($paymentDate)
    );

    if (!isset($monthlyPaid[$monthKey])) {
        $monthlyPaid[$monthKey] = 0.0;
    }

    if (!isset($monthlyPayable[$monthKey])) {
        $monthlyPayable[$monthKey] = 0.0;
    }

    if (!isset($monthlyDue[$monthKey])) {
        $monthlyDue[$monthKey] = 0.0;
    }

    if (
        empty($scheduleRows) ||
        (int)($paymentRow['payment_term_id'] ?? 0) <= 0
    ) {
        $monthlyPaid[$monthKey] +=
            (float)($paymentRow['paid_amount'] ?? 0);

        $monthlyPayable[$monthKey] +=
            (float)($paymentRow['actual_payable'] ?? 0);
    }
}

foreach (array_reverse($historyRows) as $historyRow) {
    $historyTimestamp = strtotime(
        (string)($historyRow['created_at'] ?? '')
    );

    if (!$historyTimestamp) {
        continue;
    }

    $monthKey = date('Y-m', $historyTimestamp);
    $monthlyScore[$monthKey] =
        (float)($historyRow['score'] ?? 0);
}

if ($customer && $score !== null) {
    $monthlyScore[date('Y-m')] = (float)$score;
}

$monthKeys = array_values(
    array_unique(
        array_merge(
            array_keys($monthlyPayable),
            array_keys($monthlyPaid),
            array_keys($monthlyDue),
            array_keys($monthlyScore)
        )
    )
);

sort($monthKeys);

if (count($monthKeys) > 12) {
    $monthKeys = array_slice($monthKeys, -12);
}

$chartLabels = array();
$chartPayable = array();
$chartPaid = array();
$chartDue = array();
$chartScores = array();
$chartDueDates = array();
$lastKnownScore = 0.0;

foreach ($monthKeys as $monthKey) {
    if (isset($monthlyScore[$monthKey])) {
        $lastKnownScore =
            (float)$monthlyScore[$monthKey];
    }

    $monthPayable =
        (float)($monthlyPayable[$monthKey] ?? 0);

    $monthPaid =
        (float)($monthlyPaid[$monthKey] ?? 0);

    $monthDue =
        (float)($monthlyDue[$monthKey] ?? 0);

    if (
        $monthDue <= 0 &&
        $monthPayable > 0
    ) {
        $monthDue = max(
            $monthPayable - $monthPaid,
            0
        );
    }

    $chartLabels[] = date(
        'M Y',
        strtotime($monthKey . '-01')
    );

    $chartPayable[] = round($monthPayable, 2);
    $chartPaid[] = round($monthPaid, 2);
    $chartDue[] = round($monthDue, 2);
    $chartScores[] = round($lastKnownScore, 2);
    $chartDueDates[] = isset($monthlyDueDate[$monthKey])
        ? cs_date($monthlyDueDate[$monthKey])
        : '—';
}

if ($customer && !$chartLabels) {
    $chartLabels[] = date('M Y');
    $chartPayable[] = round($totalPayable, 2);
    $chartPaid[] = round($totalAppliedPaid, 2);
    $chartDue[] = round($totalDue, 2);
    $chartScores[] = (float)$score;
    $chartDueDates[] = '—';
}

$pageTitle = 'Customer CIBIL Score';
$pageHeading = 'Customer CIBIL Score';

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content cibil-page">
        <section class="cibil-heading">
            <div>
                <h1>
                    <i class="bi bi-speedometer2"></i>
                    Customer CIBIL Score
                </h1>
                <p>
                    Internal payment-behaviour score calculated from scheme
                    payments, overdue terms, delays and advance payments.
                </p>
            </div>

            <a href="customers/" class="cibil-button neutral">
                <i class="bi bi-arrow-left"></i>
                Back to Customers
            </a>
        </section>

        <div class="cibil-disclaimer">
            <i class="bi bi-info-circle-fill"></i>
            <span>
                This is an internal chit-fund customer score. It is not an
                official TransUnion CIBIL or credit-bureau score.
            </span>
        </div>

        <?php if ($errorMessage !== ''): ?>
            <div class="cibil-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= cs_h($errorMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($setupError !== ''): ?>
            <div class="cibil-alert warning">
                <i class="bi bi-database-exclamation"></i>
                <?= cs_h($setupError) ?>
            </div>
        <?php endif; ?>

        <section class="cibil-card customer-filter-card">
            <div class="cibil-card-header">
                <div>
                    <h2>
                        <i class="bi bi-person-search"></i>
                        Select Customer
                    </h2>
                    <p>
                        Search by customer name, code or phone number.
                    </p>
                </div>

                <?php if ($customer): ?>
                    <span class="stored-pill">
                        <i class="bi bi-check-circle-fill"></i>
                        Score Calculated
                    </span>
                <?php endif; ?>
            </div>

            <form method="get" class="customer-filter-form">
                <div class="cibil-field">
                    <label for="customer_id">Customer</label>

                    <select
                        name="customer_id"
                        id="customer_id"
                        required
                    >
                        <option value="">Select Customer</option>

                        <?php foreach ($customers as $customerRow): ?>
                            <?php
                            $label = trim(
                                (string)$customerRow['customer_name']
                            );

                            if (
                                trim(
                                    (string)$customerRow['customer_code']
                                ) !== ''
                            ) {
                                $label .=
                                    ' · ' .
                                    $customerRow['customer_code'];
                            }

                            $phone = trim(
                                (string)$customerRow['customer_phone']
                            );

                            if ($phone === '') {
                                $phone = trim(
                                    (string)$customerRow['customer_whatsapp']
                                );
                            }

                            if ($phone !== '') {
                                $label .= ' · ' . $phone;
                            }

                            if (
                                (int)$customerRow['is_elite'] === 1
                            ) {
                                $label .= ' · Elite';
                            }
                            ?>
                            <option
                                value="<?= (int)$customerRow['id'] ?>"
                                <?= $customerId === (int)$customerRow['id'] ? 'selected' : '' ?>
                            >
                                <?= cs_h($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="cibil-button primary">
                    <i class="bi bi-search"></i>
                    Check Score
                </button>
            </form>
        </section>

        <?php if ($customerId > 0 && !$customer): ?>
            <section class="cibil-empty">
                <i class="bi bi-person-x-fill"></i>
                Customer was not found in the current business branch.
            </section>
        <?php endif; ?>

        <?php if ($customer && $score !== null): ?>
            <section class="cibil-result-grid">
                <article class="score-gauge-card <?= cs_h($scoreClass) ?>">
                    <div
                        class="score-circle"
                        style="--score:<?= (int)$score ?>"
                    >
                        <div>
                            <strong><?= (int)$score ?></strong>
                            <small>out of 100</small>
                        </div>
                    </div>

                    <span class="score-level">
                        <i class="bi bi-star-fill"></i>
                        <?= cs_h($scoreLevel) ?>
                    </span>

                    <h2><?= cs_h($customer['customer_name']) ?></h2>

                    <p>
                        <?= cs_h($customer['customer_code']) ?>
                        <?php if (trim((string)$customer['customer_phone']) !== ''): ?>
                            · <?= cs_h($customer['customer_phone']) ?>
                        <?php endif; ?>
                    </p>

                    <div class="score-formula">
                        <b>Score Formula</b>
                        <span>
                            50 Base + Paid + Regularity + Elite/Active +
                            Advance − Delay − Due
                        </span>
                    </div>
                </article>

                <div class="metric-grid">
                    <article class="metric-card green">
                        <small>Total Collected</small>
                        <strong><?= cs_h(cs_money($totalPaid)) ?></strong>
                    </article>

                    <article class="metric-card blue">
                        <small>Applied to Terms</small>
                        <strong><?= cs_h(cs_money($totalAppliedPaid)) ?></strong>
                    </article>

                    <article class="metric-card purple">
                        <small>Payable Till Date</small>
                        <strong><?= cs_h(cs_money($totalPayable)) ?></strong>
                    </article>

                    <article class="metric-card red">
                        <small>Current Due</small>
                        <strong><?= cs_h(cs_money($totalDue)) ?></strong>
                    </article>

                    <article class="metric-card blue">
                        <small>Paid Ratio</small>
                        <strong><?= number_format($paidRatio, 2) ?>%</strong>
                    </article>

                    <article class="metric-card purple">
                        <small>Payment Count</small>
                        <strong><?= number_format($paymentCount) ?></strong>
                    </article>

                    <article class="metric-card orange">
                        <small>Overdue Terms</small>
                        <strong><?= number_format($overdueCount) ?></strong>
                    </article>

                    <article class="metric-card red">
                        <small>Total Delay Days</small>
                        <strong><?= number_format($delayDays) ?></strong>
                    </article>

                    <article class="metric-card green">
                        <small>Last Payment</small>
                        <strong><?= cs_h($lastPaymentDate) ?></strong>
                    </article>

                    <article class="metric-card orange">
                        <small>Advance Paid</small>
                        <strong><?= cs_h(cs_money($totalAdvancePaid)) ?></strong>
                    </article>

                    <article class="metric-card teal">
                        <small>Available Advance</small>
                        <strong><?= cs_h(cs_money($availableAdvance)) ?></strong>
                    </article>

                    <article class="metric-card orange">
                        <small>Advance Bonus</small>
                        <strong>+<?= number_format($advanceBonus, 2) ?></strong>
                    </article>
                </div>
            </section>

            <section class="cibil-card">
                <div class="cibil-card-header">
                    <div>
                        <h2>
                            <i class="bi bi-graph-up-arrow"></i>
                            CIBIL Score Flow
                        </h2>
                        <p>
                            Month-wise payable, paid, due amount and score.
                        </p>
                    </div>
                </div>

                <div class="chart-body">
                    <div class="chart-legend">
                        <span>
                            <i class="bar payable"></i>
                            Payable
                        </span>

                        <span>
                            <i class="bar paid"></i>
                            Paid
                        </span>

                        <span>
                            <i class="bar due"></i>
                            Due
                        </span>

                        <span>
                            <i class="line score"></i>
                            CIBIL Score
                        </span>
                    </div>

                    <div class="chart-scroll">
                        <canvas id="cibilFlowChart"></canvas>
                    </div>
                </div>
            </section>

            <section class="cibil-card">
                <div class="cibil-card-header">
                    <div>
                        <h2>
                            <i class="bi bi-bar-chart-fill"></i>
                            Score Component Breakdown
                        </h2>
                        <p>
                            Positive components increase the score. Penalties
                            reduce the score.
                        </p>
                    </div>
                </div>

                <div class="component-chart">
                    <?php foreach ($componentBars as $component): ?>
                        <?php
                        $componentValue = (float)$component[1];
                        $componentHeight = max(
                            8,
                            min(
                                100,
                                abs($componentValue) * 2
                            )
                        );
                        ?>
                        <div class="component-item">
                            <strong>
                                <?= $componentValue >= 0 ? '+' : '' ?>
                                <?= number_format($componentValue, 1) ?>
                            </strong>

                            <span
                                class="component-bar <?= cs_h($component[2]) ?>"
                                style="height:<?= $componentHeight ?>%"
                            ></span>

                            <small><?= cs_h($component[0]) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="cibil-card">
                <div class="cibil-card-header">
                    <div>
                        <h2>
                            <i class="bi bi-clock-history"></i>
                            Score History
                        </h2>
                        <p>
                            Latest ten calculated scores for this customer.
                        </p>
                    </div>

                    <span class="record-pill">
                        <?= number_format(count($historyRows)) ?> Records
                    </span>
                </div>

                <div class="cibil-table-wrap">
                    <table class="cibil-table">
                        <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Score</th>
                            <th>Level</th>
                            <th>Paid</th>
                            <th>Payable</th>
                            <th>Due</th>
                            <th>Advance</th>
                            <th>Advance Bonus</th>
                            <th>Payments</th>
                            <th>Overdue</th>
                            <th>Delay Days</th>
                        </tr>
                        </thead>

                        <tbody>
                        <?php if ($historyRows): ?>
                            <?php foreach ($historyRows as $historyRow): ?>
                                <tr>
                                    <td>
                                        <?= cs_h(
                                            cs_date(
                                                $historyRow['created_at'],
                                                true
                                            )
                                        ) ?>
                                    </td>
                                    <td>
                                        <strong><?= (int)$historyRow['score'] ?></strong>
                                    </td>
                                    <td><?= cs_h($historyRow['score_level']) ?></td>
                                    <td><?= cs_h(cs_money($historyRow['paid_amount'])) ?></td>
                                    <td><?= cs_h(cs_money($historyRow['payable_amount'])) ?></td>
                                    <td><?= cs_h(cs_money($historyRow['due_amount'])) ?></td>
                                    <td><?= cs_h(cs_money($historyRow['advance_amount'])) ?></td>
                                    <td>
                                        +<?= number_format(
                                            (float)$historyRow['advance_bonus'],
                                            2
                                        ) ?>
                                    </td>
                                    <td><?= (int)$historyRow['payment_count'] ?></td>
                                    <td><?= (int)$historyRow['overdue_count'] ?></td>
                                    <td><?= (int)$historyRow['delay_days'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="empty-cell">
                                    No score history found.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="cibil-card">
                <div class="cibil-card-header">
                    <div>
                        <h2>
                            <i class="bi bi-calendar2-check-fill"></i>
                            Scheme Schedule and Due Status
                        </h2>
                        <p>
                            Term-wise schedule used for payable, due and delay calculation.
                        </p>
                    </div>

                    <span class="record-pill">
                        <?= number_format(count($scheduleRows)) ?> Terms
                    </span>
                </div>

                <div class="cibil-table-wrap">
                    <table class="cibil-table">
                        <thead>
                        <tr>
                            <th>Scheme</th>
                            <th>Term</th>
                            <th>Due Date</th>
                            <th>Payable</th>
                            <th>Paid</th>
                            <th>Balance</th>
                            <th>Status</th>
                        </tr>
                        </thead>

                        <tbody>
                        <?php if ($scheduleRows): ?>
                            <?php foreach ($scheduleRows as $scheduleRow): ?>
                                <?php
                                $balance =
                                    (float)$scheduleRow['balance_amount'];

                                $statusLabel = 'Pending';
                                $statusClass = 'pending';

                                if ($balance <= 0.009) {
                                    $statusLabel = 'Paid';
                                    $statusClass = 'paid';
                                } elseif (
                                    (int)$scheduleRow['is_overdue'] === 1
                                ) {
                                    $statusLabel = 'Overdue';
                                    $statusClass = 'overdue';
                                } elseif (
                                    (float)$scheduleRow['paid_amount'] > 0
                                ) {
                                    $statusLabel = 'Partial';
                                    $statusClass = 'partial';
                                } elseif (
                                    (int)$scheduleRow['is_due_now'] !== 1
                                ) {
                                    $statusLabel = 'Upcoming';
                                    $statusClass = 'upcoming';
                                }
                                ?>
                                <tr>
                                    <td>
                                        <strong>
                                            <?= cs_h($scheduleRow['scheme_name']) ?>
                                        </strong>
                                        <small>
                                            <?= cs_h($scheduleRow['scheme_code']) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?= (int)$scheduleRow['term_no'] > 0
                                            ? 'Term ' . (int)$scheduleRow['term_no']
                                            : 'Term #' . (int)$scheduleRow['term_id'] ?>
                                    </td>
                                    <td><?= cs_h(cs_date($scheduleRow['term_date'])) ?></td>
                                    <td><?= cs_h(cs_money($scheduleRow['scheduled_amount'])) ?></td>
                                    <td><?= cs_h(cs_money($scheduleRow['paid_amount'])) ?></td>
                                    <td><?= cs_h(cs_money($scheduleRow['balance_amount'])) ?></td>
                                    <td>
                                        <span class="status-badge <?= cs_h($statusClass) ?>">
                                            <?= cs_h($statusLabel) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="empty-cell">
                                    No scheme schedule found for this customer.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="cibil-card">
                <div class="cibil-card-header">
                    <div>
                        <h2>
                            <i class="bi bi-cash-stack"></i>
                            Recent Payment Data
                        </h2>
                        <p>
                            Latest twenty payments used for score calculation.
                        </p>
                    </div>

                    <span class="record-pill">
                        <?= number_format(count($paymentRows)) ?> Payments
                    </span>
                </div>

                <div class="cibil-table-wrap">
                    <table class="cibil-table">
                        <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Scheme</th>
                            <th>Term</th>
                            <th>Collected Amount</th>
                            <th>Actual Payable</th>
                            <th>Advance</th>
                            <th>Method</th>
                            <th>Type</th>
                        </tr>
                        </thead>

                        <tbody>
                        <?php if ($paymentRows): ?>
                            <?php foreach (array_slice($paymentRows, 0, 20) as $paymentRow): ?>
                                <?php
                                $recentAdvance = max(
                                    (float)$paymentRow['advance_amount_value'],
                                    0
                                );

                                if (
                                    $recentAdvance <= 0 &&
                                    (
                                        (int)$paymentRow['is_advance_value'] === 1 ||
                                        (int)$paymentRow['payment_term_id'] === 0
                                    )
                                ) {
                                    $recentAdvance = max(
                                        (float)$paymentRow['paid_amount'],
                                        0
                                    );
                                }
                                ?>
                                <tr>
                                    <td><?= cs_h(cs_date($paymentRow['payment_date'], true)) ?></td>
                                    <td>
                                        <strong>
                                            <?= cs_h(
                                                $paymentRow['scheme_name'] ?: 'Advance / Unassigned'
                                            ) ?>
                                        </strong>
                                        <small><?= cs_h($paymentRow['scheme_code']) ?></small>
                                    </td>
                                    <td>
                                        <?= (int)$paymentRow['term_no'] > 0
                                            ? 'Term ' . (int)$paymentRow['term_no']
                                            : '—' ?>
                                    </td>
                                    <td><?= cs_h(cs_money($paymentRow['paid_amount'])) ?></td>
                                    <td><?= cs_h(cs_money($paymentRow['actual_payable'])) ?></td>
                                    <td><?= cs_h(cs_money($recentAdvance)) ?></td>
                                    <td><?= cs_h($paymentRow['payment_method'] ?: '—') ?></td>
                                    <td><?= cs_h($paymentRow['payment_type_text'] ?: '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="empty-cell">
                                    No payment records found.
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <style>
        .cibil-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: var(--section-gap, 14px);
            margin-bottom: var(--section-gap, 14px);
        }

        .cibil-heading h1 {
            margin: 0;
            color: var(--heading);
            font-size: var(--page-heading-size, 23px);
            font-weight: 800;
            letter-spacing: -.025em;
        }

        .cibil-heading h1 i {
            margin-right: 7px;
            color: var(--primary);
        }

        .cibil-heading p {
            margin: 6px 0 0;
            color: var(--secondary);
            font-size: var(--paragraph-size, 11px);
        }

        .cibil-button {
            min-height: 39px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 13px;
            color: var(--secondary);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            cursor: pointer;
            text-decoration: none;
            font-size: var(--button-text-size, 10px);
            font-weight: 750;
        }

        .cibil-button.primary {
            color: #fff;
            background: var(--primary);
            border-color: var(--primary);
        }

        .cibil-button.neutral {
            color: var(--secondary);
            background: var(--card-bg);
        }

        .cibil-disclaimer,
        .cibil-alert {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-bottom: var(--section-gap, 14px);
            padding: 11px 13px;
            border: 1px solid;
            border-radius: var(--card-radius);
            font-size: var(--paragraph-size, 11px);
            line-height: 1.5;
        }

        .cibil-disclaimer {
            color: #1769f6;
            background: #eaf2ff;
            border-color: #c8dcff;
        }

        .cibil-alert.error {
            color: #b42318;
            background: #fee9e7;
            border-color: #f6c4bf;
        }

        .cibil-alert.warning {
            color: #8a5a00;
            background: #fff7df;
            border-color: #f1d58a;
        }

        .cibil-card {
            margin-bottom: var(--section-gap, 14px);
            overflow: hidden;
            background: var(--content-card-bg, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }

        .cibil-card-header {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            background: var(--content-card-header-bg, var(--card-bg));
            border-bottom: 1px solid var(--border);
        }

        .cibil-card-header h2 {
            margin: 0;
            color: var(--heading);
            font-size: var(--section-heading-size, 14px);
            font-weight: 800;
        }

        .cibil-card-header h2 i {
            margin-right: 6px;
            color: var(--primary);
        }

        .cibil-card-header p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: var(--paragraph-size, 11px);
        }

        .stored-pill,
        .record-pill {
            min-height: 29px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 9px;
            color: #087a43;
            background: #e8f8ef;
            border: 1px solid #b8e7cc;
            border-radius: 999px;
            white-space: nowrap;
            font-size: 9px;
            font-weight: 800;
        }

        .record-pill {
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
            border-color: color-mix(in srgb, var(--primary) 20%, var(--border));
        }

        .customer-filter-form {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: end;
            gap: 11px;
            padding: 16px;
        }

        .cibil-field label {
            display: block;
            margin-bottom: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .cibil-field select {
            width: 100%;
            min-height: 42px;
            padding: 9px 10px;
            color: var(--input-text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            outline: 0;
            font-size: var(--label-size, 10px);
        }

        .cibil-field select:focus {
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
        }

        .cibil-empty {
            display: grid;
            place-items: center;
            gap: 8px;
            min-height: 150px;
            margin-bottom: var(--section-gap, 14px);
            padding: 24px;
            color: var(--muted);
            text-align: center;
            background: var(--card-bg);
            border: 1px dashed var(--border);
            border-radius: var(--card-radius);
            font-size: var(--paragraph-size, 11px);
        }

        .cibil-empty i {
            font-size: 24px;
        }

        .cibil-result-grid {
            display: grid;
            grid-template-columns: minmax(280px, 330px) minmax(0, 1fr);
            gap: var(--section-gap, 14px);
            margin-bottom: var(--section-gap, 14px);
        }

        .score-gauge-card {
            display: flex;
            align-items: center;
            flex-direction: column;
            padding: 18px;
            text-align: center;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-top: 3px solid var(--score-color);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }

        .score-gauge-card.excellent {
            --score-color: #0aa85d;
        }

        .score-gauge-card.good {
            --score-color: #1769f6;
        }

        .score-gauge-card.average {
            --score-color: #ff8800;
        }

        .score-gauge-card.poor {
            --score-color: #d92d20;
        }

        .score-circle {
            width: 178px;
            height: 178px;
            display: grid;
            place-items: center;
            margin-bottom: 12px;
            background:
                radial-gradient(
                    circle at center,
                    var(--card-bg) 0 58%,
                    transparent 59%
                ),
                conic-gradient(
                    var(--score-color) calc(var(--score) * 1%),
                    color-mix(in srgb, var(--border) 70%, transparent) 0
                );
            border: 1px solid var(--border);
            border-radius: 50%;
        }

        .score-circle strong,
        .score-circle small {
            display: block;
        }

        .score-circle strong {
            color: var(--heading);
            font-size: 43px;
            line-height: 1;
            font-weight: 800;
        }

        .score-circle small {
            margin-top: 5px;
            color: var(--muted);
            font-size: 10px;
        }

        .score-level {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 10px;
            color: var(--score-color);
            background: color-mix(in srgb, var(--score-color) 9%, var(--card-bg));
            border: 1px solid color-mix(in srgb, var(--score-color) 25%, var(--border));
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
        }

        .score-gauge-card h2 {
            margin: 13px 0 0;
            color: var(--heading);
            font-size: 15px;
            font-weight: 800;
        }

        .score-gauge-card > p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 10px;
        }

        .score-formula {
            width: 100%;
            margin-top: 15px;
            padding: 11px;
            color: var(--secondary);
            text-align: left;
            background: color-mix(in srgb, var(--page-bg) 64%, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: 9px;
        }

        .score-formula b,
        .score-formula span {
            display: block;
        }

        .score-formula b {
            color: var(--heading);
            font-size: 10px;
        }

        .score-formula span {
            margin-top: 5px;
            font-size: 9px;
            line-height: 1.5;
        }

        .metric-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: var(--summary-card-gap, 12px);
        }

        .metric-card {
            min-width: 0;
            min-height: 91px;
            display: flex;
            justify-content: center;
            flex-direction: column;
            padding: 13px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-top: 3px solid var(--metric-color);
            border-radius: var(--summary-card-radius, 12px);
            box-shadow: var(--card-shadow);
        }

        .metric-card.green {
            --metric-color: #0aa85d;
        }

        .metric-card.blue {
            --metric-color: #1769f6;
        }

        .metric-card.purple {
            --metric-color: #6c42e8;
        }

        .metric-card.red {
            --metric-color: #d92d20;
        }

        .metric-card.orange {
            --metric-color: #ff8800;
        }

        .metric-card.teal {
            --metric-color: #009688;
        }

        .metric-card small {
            color: var(--muted);
            font-size: var(--summary-label-size, 10px);
            font-weight: 650;
        }

        .metric-card strong {
            margin-top: 7px;
            overflow-wrap: anywhere;
            color: var(--heading);
            font-size: var(--summary-value-size, 18px);
            line-height: 1.15;
            font-weight: 800;
        }

        .chart-body {
            padding: 15px;
        }

        .chart-legend {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 12px;
            color: var(--secondary);
            font-size: 10px;
            font-weight: 700;
        }

        .chart-legend span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .chart-legend i.bar {
            width: 26px;
            height: 9px;
            display: inline-block;
        }

        .chart-legend i.payable {
            background: #4472c4;
        }

        .chart-legend i.paid {
            background: #0aa85d;
        }

        .chart-legend i.due {
            background: #ed7d31;
        }

        .chart-legend i.line {
            position: relative;
            width: 28px;
            height: 3px;
            display: inline-block;
            background: #7030a0;
        }

        .chart-legend i.line::after {
            content: "";
            position: absolute;
            top: -3px;
            left: 11px;
            width: 8px;
            height: 8px;
            background: #7030a0;
            border-radius: 50%;
        }

        .chart-scroll {
            width: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        #cibilFlowChart {
            display: block;
            width: 100%;
            min-width: 820px;
            height: 400px;
            background: var(--card-bg);
        }

        .component-chart {
            min-height: 285px;
            display: flex;
            align-items: flex-end;
            gap: 16px;
            padding: 22px 18px 16px;
            overflow-x: auto;
        }

        .component-item {
            flex: 1 0 76px;
            min-width: 76px;
            height: 230px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-direction: column;
        }

        .component-item strong {
            margin-bottom: 6px;
            color: var(--heading);
            font-size: 10px;
        }

        .component-item small {
            margin-top: 7px;
            color: var(--muted);
            font-size: 9px;
            font-weight: 700;
        }

        .component-bar {
            width: 43px;
            min-height: 7px;
            display: block;
            background: #0aa85d;
            border-radius: 5px 5px 0 0;
        }

        .component-bar.advance {
            background: #ff8800;
        }

        .component-bar.negative {
            background: #d92d20;
        }

        .cibil-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .cibil-table {
            width: 100%;
            min-width: 930px;
            border-collapse: collapse;
        }

        .cibil-table th,
        .cibil-table td {
            padding: 10px 11px;
            color: var(--secondary);
            text-align: left;
            vertical-align: middle;
            white-space: nowrap;
            border-bottom: 1px solid color-mix(in srgb, var(--border) 78%, transparent);
            font-size: var(--table-text-size, 10px);
        }

        .cibil-table th {
            background: color-mix(in srgb, var(--page-bg) 58%, var(--card-bg));
            font-weight: 750;
        }

        .cibil-table td strong {
            color: var(--heading);
            font-weight: 750;
        }

        .cibil-table td small {
            display: block;
            margin-top: 3px;
            color: var(--muted);
            font-size: max(calc(var(--table-text-size, 10px) - 1px), 8px);
        }

        .empty-cell {
            padding: 30px 14px !important;
            color: var(--muted) !important;
            text-align: center !important;
        }

        .status-badge {
            display: inline-flex;
            min-width: 68px;
            justify-content: center;
            padding: 5px 8px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 800;
        }

        .status-badge.paid {
            color: #087a43;
            background: #e8f8ef;
        }

        .status-badge.partial {
            color: #1769f6;
            background: #eaf2ff;
        }

        .status-badge.overdue {
            color: #b42318;
            background: #fee9e7;
        }

        .status-badge.pending {
            color: #8a5a00;
            background: #fff7df;
        }

        .status-badge.upcoming {
            color: var(--secondary);
            background: var(--page-bg);
        }

        @media (max-width: 1150px) {
            .metric-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 900px) {
            .cibil-result-grid {
                grid-template-columns: 1fr;
            }

            .score-gauge-card {
                max-width: none;
            }
        }

        @media (max-width: 700px) {
            .cibil-heading,
            .cibil-card-header {
                align-items: stretch;
                flex-direction: column;
            }

            .customer-filter-form,
            .metric-grid {
                grid-template-columns: 1fr;
            }

            .customer-filter-form .cibil-button,
            .cibil-heading .cibil-button {
                width: 100%;
            }

            .score-circle {
                width: 158px;
                height: 158px;
            }

            .score-circle strong {
                font-size: 37px;
            }
        }
    </style>

    <script>
    (function () {
        "use strict";

        var labels = <?= json_encode(
            $chartLabels,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        ) ?>;

        var payable = <?= json_encode(
            $chartPayable,
            JSON_NUMERIC_CHECK
        ) ?>;

        var paid = <?= json_encode(
            $chartPaid,
            JSON_NUMERIC_CHECK
        ) ?>;

        var due = <?= json_encode(
            $chartDue,
            JSON_NUMERIC_CHECK
        ) ?>;

        var scores = <?= json_encode(
            $chartScores,
            JSON_NUMERIC_CHECK
        ) ?>;

        var dueDates = <?= json_encode(
            $chartDueDates,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        ) ?>;

        function formatMoney(value) {
            return "₹" + Number(value || 0).toLocaleString(
                "en-IN",
                {
                    maximumFractionDigits: 0
                }
            );
        }

        function niceMaximum(value) {
            value = Number(value || 0);

            if (value <= 0) {
                return 1000;
            }

            var power = Math.pow(
                10,
                Math.max(
                    0,
                    String(Math.floor(value)).length - 1
                )
            );

            return Math.ceil(value / power) * power;
        }

        function drawChart() {
            var canvas = document.getElementById(
                "cibilFlowChart"
            );

            if (
                !canvas ||
                !canvas.getContext ||
                !labels.length
            ) {
                return;
            }

            var scrollBox = canvas.parentElement;
            var width = Math.max(
                900,
                labels.length * 145,
                (scrollBox ? scrollBox.clientWidth : 900) - 2
            );

            var height = 400;
            var ratio = window.devicePixelRatio || 1;

            canvas.style.width = width + "px";
            canvas.style.height = height + "px";
            canvas.width = Math.floor(width * ratio);
            canvas.height = Math.floor(height * ratio);

            var context = canvas.getContext("2d");

            context.setTransform(
                ratio,
                0,
                0,
                ratio,
                0,
                0
            );

            context.clearRect(0, 0, width, height);

            var margin = {
                left: 82,
                right: 70,
                top: 38,
                bottom: 105
            };

            var plotWidth =
                width -
                margin.left -
                margin.right;

            var plotHeight =
                height -
                margin.top -
                margin.bottom;

            var count = labels.length;
            var groupWidth =
                plotWidth / Math.max(count, 1);

            var barWidth = Math.max(
                15,
                Math.min(27, groupWidth * 0.18)
            );

            var maximumAmount = Math.max.apply(
                null,
                payable
                    .concat(paid)
                    .concat(due)
                    .concat([0])
            );

            var amountMaximum =
                niceMaximum(maximumAmount);

            context.fillStyle = "#ffffff";
            context.fillRect(0, 0, width, height);
            context.font = "11px Arial";
            context.textBaseline = "middle";

            for (var step = 0; step <= 5; step++) {
                var currentRatio = step / 5;
                var y =
                    margin.top +
                    plotHeight -
                    currentRatio * plotHeight;

                context.beginPath();
                context.strokeStyle = "#d9dde3";
                context.lineWidth = 1;
                context.moveTo(margin.left, y);
                context.lineTo(
                    margin.left + plotWidth,
                    y
                );
                context.stroke();

                context.fillStyle = "#4b5563";
                context.textAlign = "right";
                context.fillText(
                    formatMoney(
                        currentRatio * amountMaximum
                    ),
                    margin.left - 9,
                    y
                );

                context.textAlign = "left";
                context.fillText(
                    String(
                        Math.round(
                            currentRatio * 100
                        )
                    ),
                    margin.left + plotWidth + 9,
                    y
                );
            }

            context.beginPath();
            context.strokeStyle = "#9ca3af";
            context.moveTo(margin.left, margin.top);
            context.lineTo(
                margin.left,
                margin.top + plotHeight
            );
            context.lineTo(
                margin.left + plotWidth,
                margin.top + plotHeight
            );
            context.stroke();

            var scorePoints = [];

            for (var index = 0; index < count; index++) {
                var centerX =
                    margin.left +
                    groupWidth * index +
                    groupWidth / 2;

                var values = [
                    Math.max(0, Number(payable[index] || 0)),
                    Math.max(0, Number(paid[index] || 0)),
                    Math.max(0, Number(due[index] || 0))
                ];

                var colors = [
                    "#4472c4",
                    "#0aa85d",
                    "#ed7d31"
                ];

                var offsets = [
                    -barWidth * 1.5 - 6,
                    -barWidth / 2,
                    barWidth / 2 + 6
                ];

                values.forEach(function (value, valueIndex) {
                    var barHeight =
                        (value / amountMaximum) *
                        plotHeight;

                    var x =
                        centerX +
                        offsets[valueIndex];

                    var y =
                        margin.top +
                        plotHeight -
                        barHeight;

                    context.fillStyle =
                        colors[valueIndex];

                    context.fillRect(
                        x,
                        y,
                        barWidth,
                        barHeight
                    );

                    if (value > 0) {
                        context.fillStyle =
                            colors[valueIndex];

                        context.textAlign = "center";
                        context.font =
                            "bold 9px Arial";

                        context.fillText(
                            formatMoney(value),
                            x + barWidth / 2,
                            Math.max(
                                margin.top + 8,
                                y - 9
                            )
                        );
                    }
                });

                var scoreValue = Math.max(
                    0,
                    Math.min(
                        100,
                        Number(scores[index] || 0)
                    )
                );

                scorePoints.push({
                    x: centerX,
                    y:
                        margin.top +
                        plotHeight -
                        (scoreValue / 100) *
                        plotHeight,
                    value: scoreValue
                });

                context.fillStyle = "#374151";
                context.textAlign = "center";
                context.font = "bold 10px Arial";

                context.fillText(
                    String(labels[index] || ""),
                    centerX,
                    margin.top + plotHeight + 20
                );

                context.fillStyle = "#b45309";
                context.font = "9px Arial";

                context.fillText(
                    "Due: " +
                    String(dueDates[index] || "—"),
                    centerX,
                    margin.top + plotHeight + 41
                );
            }

            if (scorePoints.length) {
                context.beginPath();
                context.strokeStyle = "#7030a0";
                context.lineWidth = 3;

                scorePoints.forEach(function (point, index) {
                    if (index === 0) {
                        context.moveTo(
                            point.x,
                            point.y
                        );
                    } else {
                        context.lineTo(
                            point.x,
                            point.y
                        );
                    }
                });

                context.stroke();

                scorePoints.forEach(function (point) {
                    context.beginPath();
                    context.fillStyle = "#7030a0";
                    context.arc(
                        point.x,
                        point.y,
                        4,
                        0,
                        Math.PI * 2
                    );
                    context.fill();

                    context.fillStyle = "#4c1d6f";
                    context.textAlign = "center";
                    context.font = "bold 10px Arial";

                    context.fillText(
                        String(
                            Math.round(point.value)
                        ),
                        point.x,
                        Math.max(
                            margin.top + 8,
                            point.y - 11
                        )
                    );
                });
            }
        }

        var customerSelect =
            document.getElementById("customer_id");

        if (
            customerSelect &&
            window.jQuery &&
            jQuery.fn &&
            jQuery.fn.select2
        ) {
            jQuery(customerSelect).select2({
                width: "100%",
                placeholder: "Search customer"
            });
        }

        drawChart();

        var resizeTimer = null;

        window.addEventListener("resize", function () {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(
                drawChart,
                150
            );
        });
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
