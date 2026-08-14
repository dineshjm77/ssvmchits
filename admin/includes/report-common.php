<?php
/**
 * Shared helpers for the SSVM business report pages.
 * Uses the current multi-tenant tables and selected branch scope.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

if (!function_exists('rp_h')) {
    function rp_h($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('rp_money')) {
    function rp_money($value): string
    {
        return number_format((float)$value, 2);
    }
}

if (!function_exists('rp_date')) {
    function rp_date($value, string $format = 'd-m-Y'): string
    {
        if (empty($value) || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
            return '—';
        }

        $timestamp = strtotime((string)$value);
        return $timestamp ? date($format, $timestamp) : (string)$value;
    }
}

if (!function_exists('rp_business_id')) {
    function rp_business_id(): int
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('rp_branch_id')) {
    function rp_branch_id(): int
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

if (!function_exists('rp_user_id')) {
    function rp_user_id(): int
    {
        foreach (array(
            $_SESSION['business_user']['id'] ?? 0,
            $_SESSION['user']['id'] ?? 0,
            $_SESSION['user_id'] ?? 0,
            $_SESSION['id'] ?? 0
        ) as $candidate) {
            if ((int)$candidate > 0) {
                return (int)$candidate;
            }
        }

        return 0;
    }
}

if (!function_exists('rp_user_name')) {
    function rp_user_name(): string
    {
        foreach (array(
            $_SESSION['business_user']['name'] ?? '',
            $_SESSION['user']['name'] ?? '',
            $_SESSION['name'] ?? '',
            $_SESSION['username'] ?? ''
        ) as $candidate) {
            if (trim((string)$candidate) !== '') {
                return trim((string)$candidate);
            }
        }

        return 'Business User';
    }
}

if (!function_exists('rp_can')) {
    function rp_can(PDO $pdo, string $permission): bool
    {
        if (
            !empty($_SESSION['is_business_admin']) ||
            !empty($_SESSION['business_user']['is_business_admin'])
        ) {
            return true;
        }

        if (function_exists('business_can')) {
            return (bool)business_can($pdo, $permission);
        }

        return true;
    }
}

if (!function_exists('rp_require_reports')) {
    function rp_require_reports(PDO $pdo): void
    {
        foreach (array('reports.view', 'payments.view', 'schemes.view') as $permission) {
            if (rp_can($pdo, $permission)) {
                return;
            }
        }

        http_response_code(403);
        exit('You do not have permission to view reports.');
    }
}

if (!function_exists('rp_table_exists')) {
    function rp_table_exists(PDO $pdo, string $table): bool
    {
        static $cache = array();

        if (array_key_exists($table, $cache)) {
            return $cache[$table];
        }

        try {
            $statement = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));
            $cache[$table] = (bool)$statement->fetchColumn();
        } catch (Throwable $exception) {
            $cache[$table] = false;
        }

        return $cache[$table];
    }
}

if (!function_exists('rp_columns')) {
    function rp_columns(PDO $pdo, string $table): array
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
        } catch (Throwable $exception) {
            $cache[$table] = array();
        }

        return $cache[$table];
    }
}

if (!function_exists('rp_first_table')) {
    function rp_first_table(PDO $pdo, array $candidates): string
    {
        foreach ($candidates as $candidate) {
            if (rp_table_exists($pdo, $candidate)) {
                return $candidate;
            }
        }

        return '';
    }
}

if (!function_exists('rp_first_column')) {
    function rp_first_column(PDO $pdo, string $table, array $candidates): string
    {
        $columns = rp_columns($pdo, $table);

        foreach ($candidates as $candidate) {
            if (isset($columns[$candidate])) {
                return $candidate;
            }
        }

        return '';
    }
}

if (!function_exists('rp_active_condition')) {
    function rp_active_condition(string $alias, array $columns): string
    {
        if (!isset($columns['status'])) {
            return '1 = 1';
        }

        return "(
            {$alias}.status IS NULL
            OR TRIM(CAST({$alias}.status AS CHAR)) = ''
            OR LOWER(TRIM(CAST({$alias}.status AS CHAR))) IN ('1','active','yes','enabled')
        )";
    }
}

if (!function_exists('rp_scope')) {
    function rp_scope(string $alias, array $columns, int $businessId, int $branchId, array &$params): array
    {
        $where = array();

        if (isset($columns['business_id'])) {
            $where[] = "{$alias}.business_id = ?";
            $params[] = $businessId;
        }

        if (isset($columns['branch_id'])) {
            $where[] = "{$alias}.branch_id = ?";
            $params[] = $branchId;
        }

        if (isset($columns['deleted_at'])) {
            $where[] = "{$alias}.deleted_at IS NULL";
        }

        return $where;
    }
}

if (!function_exists('rp_get_customers')) {
    function rp_get_customers(PDO $pdo, int $businessId, int $branchId, ?int $schemeId = null): array
    {
        $customerColumns = rp_columns($pdo, 'customers');
        $bookingColumns = rp_columns($pdo, 'tbl_scheme_customer_bookings');

        if (!$customerColumns) {
            return array();
        }

        $phoneExpr = isset($customerColumns['phone'])
            ? "COALESCE(c.phone, '')"
            : (isset($customerColumns['mobile']) ? "COALESCE(c.mobile, '')" : "''");
        $phone2Expr = isset($customerColumns['phone2']) ? "COALESCE(c.phone2, '')" : "''";
        $whatsappExpr = isset($customerColumns['whatsapp']) ? "COALESCE(c.whatsapp, '')" : "''";
        $codeExpr = isset($customerColumns['customer_code'])
            ? "COALESCE(c.customer_code, '')"
            : "CONCAT('CUS-', LPAD(c.id, 6, '0'))";

        $params = array();
        $where = rp_scope('c', $customerColumns, $businessId, $branchId, $params);
        $where[] = rp_active_condition('c', $customerColumns);

        $join = '';
        if ($schemeId !== null && $schemeId > 0 && $bookingColumns) {
            $join = "
                INNER JOIN tbl_scheme_customer_bookings b
                    ON b.customer_id = c.id
                   AND b.business_id = c.business_id
                   AND b.branch_id = c.branch_id
            ";
            $where[] = 'b.scheme_id = ?';
            $params[] = $schemeId;
            $where[] = "LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'";
            if (isset($bookingColumns['deleted_at'])) {
                $where[] = 'b.deleted_at IS NULL';
            }
        }

        $statement = $pdo->prepare("
            SELECT DISTINCT
                c.id,
                {$codeExpr} AS customer_code,
                c.name,
                {$phoneExpr} AS phone,
                {$phone2Expr} AS phone2,
                {$whatsappExpr} AS whatsapp
            FROM customers c
            {$join}
            WHERE " . implode(' AND ', $where) . "
            ORDER BY c.name ASC, c.id ASC
        ");
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('rp_get_schemes')) {
    function rp_get_schemes(PDO $pdo, int $businessId, int $branchId): array
    {
        $columns = rp_columns($pdo, 'chit_schemes');
        if (!$columns) {
            return array();
        }

        $params = array();
        $where = rp_scope('s', $columns, $businessId, $branchId, $params);
        $where[] = rp_active_condition('s', $columns);

        $statement = $pdo->prepare("
            SELECT
                s.id,
                " . (isset($columns['scheme_code']) ? "COALESCE(s.scheme_code, '')" : "CONCAT('SCH-', LPAD(s.id, 5, '0'))") . " AS scheme_code,
                s.scheme_name,
                COALESCE(s.scheme_amount, 0) AS scheme_amount,
                " . (isset($columns['scheme_mode']) ? "COALESCE(s.scheme_mode, 'dynamic')" : "'dynamic'") . " AS scheme_mode,
                " . (isset($columns['due_frequency']) ? "COALESCE(s.due_frequency, 'Monthly')" : "'Monthly'") . " AS due_frequency,
                " . (isset($columns['member_limit']) ? "COALESCE(s.member_limit, 0)" : "0") . " AS member_limit,
                " . (isset($columns['per_term_amount']) ? "COALESCE(s.per_term_amount, 0)" : "0") . " AS per_term_amount,
                " . (isset($columns['start_date']) ? "s.start_date" : "NULL") . " AS start_date,
                " . (isset($columns['end_date']) ? "s.end_date" : "NULL") . " AS end_date
            FROM chit_schemes s
            WHERE " . implode(' AND ', $where) . "
            ORDER BY s.scheme_amount ASC, s.scheme_name ASC
        ");
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('rp_get_users')) {
    function rp_get_users(PDO $pdo, int $businessId, int $branchId): array
    {
        $table = rp_first_table($pdo, array('users', 'tbl_users'));
        if ($table === '') {
            return array();
        }

        $columns = rp_columns($pdo, $table);
        $nameColumn = rp_first_column($pdo, $table, array('name', 'first_name', 'username'));
        if ($nameColumn === '') {
            return array();
        }

        $mobileColumn = rp_first_column($pdo, $table, array('mobile', 'phone', 'phone_number'));
        $params = array();
        $where = rp_scope('u', $columns, $businessId, $branchId, $params);
        $where[] = rp_active_condition('u', $columns);

        $statement = $pdo->prepare("
            SELECT
                u.id,
                COALESCE(u.`{$nameColumn}`, '') AS name,
                " . ($mobileColumn !== '' ? "COALESCE(u.`{$mobileColumn}`, '')" : "''") . " AS mobile
            FROM `{$table}` u
            WHERE " . implode(' AND ', $where) . "
            ORDER BY u.`{$nameColumn}` ASC
        ");
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('rp_schedule_rows')) {
    function rp_schedule_rows(PDO $pdo, int $businessId, int $branchId, array $filters = array()): array
    {
        if (
            !rp_table_exists($pdo, 'customers') ||
            !rp_table_exists($pdo, 'chit_schemes') ||
            !rp_table_exists($pdo, 'chit_scheme_terms') ||
            !rp_table_exists($pdo, 'tbl_scheme_customer_bookings')
        ) {
            return array();
        }

        $customerColumns = rp_columns($pdo, 'customers');
        $schemeColumns = rp_columns($pdo, 'chit_schemes');
        $bookingColumns = rp_columns($pdo, 'tbl_scheme_customer_bookings');
        $paymentColumns = rp_columns($pdo, 'tbl_scheme_payments');

        $customerCodeExpr = isset($customerColumns['customer_code'])
            ? "COALESCE(c.customer_code, '')"
            : "CONCAT('CUS-', LPAD(c.id, 6, '0'))";
        $phoneExpr = isset($customerColumns['phone'])
            ? "COALESCE(c.phone, '')"
            : (isset($customerColumns['mobile']) ? "COALESCE(c.mobile, '')" : "''");
        $phone2Expr = isset($customerColumns['phone2']) ? "COALESCE(c.phone2, '')" : "''";
        $whatsappExpr = isset($customerColumns['whatsapp']) ? "COALESCE(c.whatsapp, '')" : "''";
        $schemeCodeExpr = isset($schemeColumns['scheme_code'])
            ? "COALESCE(s.scheme_code, '')"
            : "CONCAT('SCH-', LPAD(s.id, 5, '0'))";
        $schemeModeExpr = isset($schemeColumns['scheme_mode'])
            ? "COALESCE(s.scheme_mode, 'dynamic')"
            : "'dynamic'";
        $frequencyExpr = isset($schemeColumns['due_frequency'])
            ? "COALESCE(s.due_frequency, 'Monthly')"
            : "'Monthly'";
        $memberLimitExpr = isset($schemeColumns['member_limit'])
            ? 'COALESCE(s.member_limit, 0)'
            : '0';
        $perTermExpr = isset($schemeColumns['per_term_amount'])
            ? 'COALESCE(s.per_term_amount, 0)'
            : '0';

        $paymentsJoin = '';
        if ($paymentColumns) {
            $paymentActive = isset($paymentColumns['status'])
                ? "AND (p.status = 'Active' OR p.status IS NULL OR p.status = '')"
                : '';

            $paymentsJoin = "
                LEFT JOIN (
                    SELECT
                        p.business_id,
                        p.branch_id,
                        p.customer_id,
                        p.tbl_scheme_id,
                        p.scheme_id,
                        SUM(COALESCE(p.amount, 0)) AS paid_amount,
                        MAX(p.`date`) AS last_payment_date,
                        MAX(p.collection_time) AS last_collection_time
                    FROM tbl_scheme_payments p
                    WHERE p.business_id = " . (int)$businessId . "
                      AND p.branch_id = " . (int)$branchId . "
                      {$paymentActive}
                    GROUP BY
                        p.business_id,
                        p.branch_id,
                        p.customer_id,
                        p.tbl_scheme_id,
                        p.scheme_id
                ) pay
                    ON pay.business_id = b.business_id
                   AND pay.branch_id = b.branch_id
                   AND pay.customer_id = b.customer_id
                   AND pay.tbl_scheme_id = b.scheme_id
                   AND pay.scheme_id = t.id
            ";
        } else {
            $paymentsJoin = "
                LEFT JOIN (
                    SELECT
                        0 AS business_id,
                        0 AS branch_id,
                        0 AS customer_id,
                        0 AS tbl_scheme_id,
                        0 AS scheme_id,
                        0 AS paid_amount,
                        NULL AS last_payment_date,
                        NULL AS last_collection_time
                ) pay ON 1 = 0
            ";
        }

        $params = array($businessId, $branchId);
        $where = array(
            'b.business_id = ?',
            'b.branch_id = ?',
            "LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'",
            rp_active_condition('c', $customerColumns),
            rp_active_condition('s', $schemeColumns)
        );

        if (isset($bookingColumns['deleted_at'])) {
            $where[] = 'b.deleted_at IS NULL';
        }
        if (isset($customerColumns['deleted_at'])) {
            $where[] = 'c.deleted_at IS NULL';
        }
        if (isset($schemeColumns['deleted_at'])) {
            $where[] = 's.deleted_at IS NULL';
        }

        if (!empty($filters['scheme_id'])) {
            $where[] = 's.id = ?';
            $params[] = (int)$filters['scheme_id'];
        }

        if (!empty($filters['customer_id'])) {
            $where[] = 'c.id = ?';
            $params[] = (int)$filters['customer_id'];
        }

        if (!empty($filters['term_id'])) {
            $where[] = 't.id = ?';
            $params[] = (int)$filters['term_id'];
        }

        $sql = "
            SELECT
                b.id AS booking_id,
                c.id AS customer_id,
                {$customerCodeExpr} AS customer_code,
                c.name AS customer_name,
                {$phoneExpr} AS customer_phone,
                {$phone2Expr} AS customer_phone2,
                {$whatsappExpr} AS customer_whatsapp,
                s.id AS scheme_id,
                {$schemeCodeExpr} AS scheme_code,
                s.scheme_name,
                COALESCE(s.scheme_amount, 0) AS scheme_amount,
                {$schemeModeExpr} AS scheme_mode,
                {$frequencyExpr} AS due_frequency,
                {$memberLimitExpr} AS member_limit,
                t.id AS term_id,
                t.term_no,
                t.term_date,
                COALESCE(t.payable_amount, 0) AS payable_amount,
                COALESCE(t.discount_amount, 0) AS discount_amount,
                COALESCE(t.payout_amount, 0) AS payout_amount,
                CASE
                    WHEN COALESCE(t.payable_amount, 0) > 0 THEN t.payable_amount
                    WHEN {$perTermExpr} > 0 THEN {$perTermExpr}
                    WHEN {$memberLimitExpr} > 0 THEN COALESCE(s.scheme_amount, 0) / {$memberLimitExpr}
                    ELSE 0
                END AS scheduled_amount,
                COALESCE(pay.paid_amount, 0) AS paid_amount,
                GREATEST(
                    CASE
                        WHEN COALESCE(t.payable_amount, 0) > 0 THEN t.payable_amount
                        WHEN {$perTermExpr} > 0 THEN {$perTermExpr}
                        WHEN {$memberLimitExpr} > 0 THEN COALESCE(s.scheme_amount, 0) / {$memberLimitExpr}
                        ELSE 0
                    END - COALESCE(pay.paid_amount, 0),
                    0
                ) AS balance_amount,
                pay.last_payment_date,
                pay.last_collection_time,
                CASE
                    WHEN GREATEST(
                        CASE
                            WHEN COALESCE(t.payable_amount, 0) > 0 THEN t.payable_amount
                            WHEN {$perTermExpr} > 0 THEN {$perTermExpr}
                            WHEN {$memberLimitExpr} > 0 THEN COALESCE(s.scheme_amount, 0) / {$memberLimitExpr}
                            ELSE 0
                        END - COALESCE(pay.paid_amount, 0),
                        0
                    ) > 0
                    AND t.term_date < CURDATE()
                    THEN DATEDIFF(CURDATE(), t.term_date)
                    ELSE 0
                END AS overdue_days
            FROM tbl_scheme_customer_bookings b
            INNER JOIN customers c
                ON c.id = b.customer_id
               AND c.business_id = b.business_id
               AND c.branch_id = b.branch_id
            INNER JOIN chit_schemes s
                ON s.id = b.scheme_id
               AND s.business_id = b.business_id
               AND s.branch_id = b.branch_id
            INNER JOIN chit_scheme_terms t
                ON t.scheme_id = s.id
               AND t.business_id = s.business_id
               AND t.branch_id = s.branch_id
            {$paymentsJoin}
            WHERE " . implode(' AND ', $where) . "
            ORDER BY s.scheme_amount ASC, s.scheme_name ASC, t.term_no ASC, c.name ASC
        ";

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        $filteredRows = array();
        foreach ($rows as $row) {
            $days = max(0, (int)$row['overdue_days']);
            $row['star_rating'] = rp_star_rating($days);
            $row['payment_status'] = (float)$row['balance_amount'] <= 0.009
                ? 'Paid'
                : ((float)$row['paid_amount'] > 0 ? 'Partial' : 'Pending');

            if (isset($filters['pending_days']) && $filters['pending_days'] !== '') {
                if ($days < (int)$filters['pending_days']) {
                    continue;
                }
            }

            if (isset($filters['star']) && $filters['star'] !== '') {
                if ((int)$row['star_rating'] !== (int)$filters['star']) {
                    continue;
                }
            }

            $filteredRows[] = $row;
        }

        return $filteredRows;
    }
}

if (!function_exists('rp_star_rating')) {
    function rp_star_rating(int $days): int
    {
        if ($days <= 5) {
            return 5;
        }
        if ($days <= 8) {
            return 4;
        }
        if ($days <= 11) {
            return 3;
        }
        if ($days <= 15) {
            return 2;
        }

        return 1;
    }
}

if (!function_exists('rp_stars')) {
    function rp_stars(int $count): string
    {
        $count = max(0, min(5, $count));
        $html = '<span class="rp-stars" aria-label="' . $count . ' star rating">';
        for ($index = 1; $index <= 5; $index++) {
            $html .= '<i class="bi bi-star-fill' . ($index > $count ? ' empty' : '') . '"></i>';
        }
        return $html . '</span>';
    }
}

if (!function_exists('rp_aggregate_customer_rows')) {
    function rp_aggregate_customer_rows(array $rows): array
    {
        $result = array();

        foreach ($rows as $row) {
            $key = (int)$row['customer_id'];
            if (!isset($result[$key])) {
                $result[$key] = array(
                    'customer_id' => $row['customer_id'],
                    'customer_code' => $row['customer_code'],
                    'customer_name' => $row['customer_name'],
                    'customer_phone' => $row['customer_phone'],
                    'customer_phone2' => $row['customer_phone2'],
                    'customer_whatsapp' => $row['customer_whatsapp'],
                    'scheme_count' => array(),
                    'actual_payable' => 0.0,
                    'paid_amount' => 0.0,
                    'balance_amount' => 0.0,
                    'max_overdue_days' => 0
                );
            }

            $result[$key]['scheme_count'][(int)$row['scheme_id']] = true;
            $result[$key]['actual_payable'] += (float)$row['scheduled_amount'];
            $result[$key]['paid_amount'] += (float)$row['paid_amount'];
            $result[$key]['balance_amount'] += (float)$row['balance_amount'];
            $result[$key]['max_overdue_days'] = max(
                $result[$key]['max_overdue_days'],
                (int)$row['overdue_days']
            );
        }

        $output = array();
        foreach ($result as $row) {
            $row['scheme_count'] = count($row['scheme_count']);
            $row['star_rating'] = rp_star_rating((int)$row['max_overdue_days']);
            $output[] = $row;
        }

        usort($output, function (array $left, array $right): int {
            return strcasecmp($left['customer_name'], $right['customer_name']);
        });

        return $output;
    }
}

if (!function_exists('rp_aggregate_scheme_rows')) {
    function rp_aggregate_scheme_rows(array $rows): array
    {
        $result = array();

        foreach ($rows as $row) {
            $key = (int)$row['scheme_id'];
            if (!isset($result[$key])) {
                $result[$key] = array(
                    'scheme_id' => $row['scheme_id'],
                    'scheme_code' => $row['scheme_code'],
                    'scheme_name' => $row['scheme_name'],
                    'scheme_amount' => $row['scheme_amount'],
                    'scheme_mode' => $row['scheme_mode'],
                    'due_frequency' => $row['due_frequency'],
                    'member_limit' => $row['member_limit'],
                    'customers' => array(),
                    'terms' => array(),
                    'actual_payable' => 0.0,
                    'paid_amount' => 0.0,
                    'balance_amount' => 0.0
                );
            }

            $result[$key]['customers'][(int)$row['customer_id']] = true;
            $result[$key]['terms'][(int)$row['term_id']] = true;
            $result[$key]['actual_payable'] += (float)$row['scheduled_amount'];
            $result[$key]['paid_amount'] += (float)$row['paid_amount'];
            $result[$key]['balance_amount'] += (float)$row['balance_amount'];
        }

        $output = array();
        foreach ($result as $row) {
            $row['customer_count'] = count($row['customers']);
            $row['term_count'] = count($row['terms']);
            unset($row['customers'], $row['terms']);
            $output[] = $row;
        }

        usort($output, function (array $left, array $right): int {
            return ((float)$left['scheme_amount'] <=> (float)$right['scheme_amount']);
        });

        return $output;
    }
}

if (!function_exists('rp_payment_rows')) {
    function rp_payment_rows(PDO $pdo, int $businessId, int $branchId, array $filters = array()): array
    {
        if (!rp_table_exists($pdo, 'tbl_scheme_payments')) {
            return array();
        }

        $paymentColumns = rp_columns($pdo, 'tbl_scheme_payments');
        $customerColumns = rp_columns($pdo, 'customers');
        $schemeColumns = rp_columns($pdo, 'chit_schemes');
        $termColumns = rp_columns($pdo, 'chit_scheme_terms');

        $params = array($businessId, $branchId);
        $where = array('p.business_id = ?', 'p.branch_id = ?');

        if (isset($paymentColumns['status'])) {
            $where[] = "(p.status = 'Active' OR p.status IS NULL OR p.status = '')";
        }

        if (!empty($filters['start_date'])) {
            $where[] = 'p.`date` >= ?';
            $params[] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $where[] = 'p.`date` <= ?';
            $params[] = $filters['end_date'];
        }

        if (!empty($filters['scheme_id'])) {
            $where[] = 'p.tbl_scheme_id = ?';
            $params[] = (int)$filters['scheme_id'];
        }

        if (!empty($filters['customer_id'])) {
            $where[] = 'p.customer_id = ?';
            $params[] = (int)$filters['customer_id'];
        }

        if (!empty($filters['pay_method'])) {
            $where[] = 'LOWER(COALESCE(p.pay_method, \'\')) LIKE ?';
            $params[] = '%' . strtolower($filters['pay_method']) . '%';
        }

        if (!empty($filters['collector'])) {
            $where[] = 'LOWER(TRIM(CAST(p.collection_user_id AS CHAR))) = LOWER(TRIM(?))';
            $params[] = $filters['collector'];
        }

        $customerJoin = $customerColumns ? "
            LEFT JOIN customers c
                ON c.id = p.customer_id
               AND c.business_id = p.business_id
               AND c.branch_id = p.branch_id
        " : '';
        $schemeJoin = $schemeColumns ? "
            LEFT JOIN chit_schemes s
                ON s.id = p.tbl_scheme_id
               AND s.business_id = p.business_id
               AND s.branch_id = p.branch_id
        " : '';
        $termJoin = $termColumns ? "
            LEFT JOIN chit_scheme_terms t
                ON t.id = p.scheme_id
               AND t.business_id = p.business_id
               AND t.branch_id = p.branch_id
        " : '';

        $statement = $pdo->prepare("
            SELECT
                p.id,
                p.`date` AS payment_date,
                COALESCE(p.amount, 0) AS amount,
                " . (isset($paymentColumns['actual_amount']) ? 'COALESCE(p.actual_amount, 0)' : '0') . " AS actual_amount,
                COALESCE(p.pay_method, '') AS pay_method,
                COALESCE(p.collection_user_id, '') AS collection_user,
                " . (isset($paymentColumns['pay_type']) ? "COALESCE(p.pay_type, '')" : "''") . " AS pay_type,
                " . (isset($paymentColumns['is_advance']) ? 'COALESCE(p.is_advance, 0)' : '0') . " AS is_advance,
                " . (isset($paymentColumns['advance_amount']) ? 'COALESCE(p.advance_amount, 0)' : '0') . " AS advance_amount,
                " . (isset($paymentColumns['send_sms']) ? 'COALESCE(p.send_sms, 0)' : '0') . " AS send_sms,
                " . (isset($paymentColumns['send_whatsapp']) ? 'COALESCE(p.send_whatsapp, 0)' : '0') . " AS send_whatsapp,
                " . (isset($paymentColumns['payment_proof']) ? "COALESCE(p.payment_proof, '')" : "''") . " AS payment_proof,
                " . ($customerColumns ? "COALESCE(c.name, '')" : "''") . " AS customer_name,
                " . ($customerColumns && isset($customerColumns['phone']) ? "COALESCE(c.phone, '')" : "''") . " AS customer_phone,
                " . ($schemeColumns ? "COALESCE(s.scheme_name, '')" : "''") . " AS scheme_name,
                " . ($schemeColumns && isset($schemeColumns['scheme_mode']) ? "COALESCE(s.scheme_mode, 'dynamic')" : "'dynamic'") . " AS scheme_mode,
                " . ($termColumns ? 'COALESCE(t.term_no, 0)' : '0') . " AS term_no,
                " . ($termColumns ? 't.term_date' : 'NULL') . " AS term_date
            FROM tbl_scheme_payments p
            {$customerJoin}
            {$schemeJoin}
            {$termJoin}
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.`date` DESC, p.id DESC
        ");
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('rp_print_css')) {
    function rp_print_css(): string
    {
        return <<<'CSS'
<style>
:root{
    --rp-card:var(--card-bg,#fff);--rp-page:var(--page-bg,#f7f8fc);--rp-border:var(--border,#e7e7ef);
    --rp-heading:var(--heading,#18152e);--rp-text:var(--secondary,#56536a);--rp-muted:var(--muted,#8a879a);
    --rp-primary:var(--primary,#5b2df4);--rp-success:var(--success,#0aa85d);--rp-danger:var(--danger,#d92d20);
    --rp-warning:var(--warning,#ff8800);--rp-radius:var(--card-radius,14px);--rp-button-radius:var(--button-radius,8px);
}
.rp-page-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:14px}
.rp-page-heading h1{margin:0;color:var(--rp-heading);font-size:var(--page-heading-size,23px);font-weight:800;letter-spacing:-.025em}
.rp-page-heading h1 i{color:var(--rp-primary);margin-right:6px}.rp-page-heading p{margin:6px 0 0;color:var(--rp-text);font-size:var(--paragraph-size,11px)}
.rp-heading-actions,.rp-inline-actions{display:flex;align-items:center;flex-wrap:wrap;gap:8px}.rp-btn{min-height:38px;display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:8px 12px;border:1px solid var(--rp-border);border-radius:var(--rp-button-radius);color:var(--rp-text);background:var(--rp-card);text-decoration:none;cursor:pointer;font-size:var(--button-text-size,10px);font-weight:750}
.rp-btn.primary{color:#fff;background:var(--rp-primary);border-color:var(--rp-primary)}.rp-btn.success{color:#fff;background:var(--rp-success);border-color:var(--rp-success)}.rp-btn.danger{color:#fff;background:var(--rp-danger);border-color:var(--rp-danger)}
.rp-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px}.rp-summary-card{min-height:92px;display:flex;align-items:center;gap:12px;padding:14px;background:var(--rp-card);border:1px solid var(--rp-border);border-radius:var(--rp-radius);box-shadow:var(--card-shadow,0 8px 24px rgba(35,25,83,.05))}
.rp-summary-card>span{flex:0 0 44px;width:44px;height:44px;display:grid;place-items:center;border-radius:50%;color:#fff;font-size:17px;background:linear-gradient(135deg,#7a4df5,#5b2df4)}.rp-summary-card.green>span{background:linear-gradient(135deg,#1bc97d,#0aa85d)}.rp-summary-card.orange>span{background:linear-gradient(135deg,#ffad2c,#ff7900)}.rp-summary-card.red>span{background:linear-gradient(135deg,#f06464,#d92d20)}
.rp-summary-card small{display:block;color:var(--rp-muted);font-size:10px;font-weight:650}.rp-summary-card strong{display:block;margin-top:7px;color:var(--rp-heading);font-size:20px;line-height:1;font-weight:800}
.rp-card{margin-bottom:14px;overflow:hidden;background:var(--rp-card);border:1px solid var(--rp-border);border-radius:var(--rp-radius);box-shadow:var(--card-shadow,0 8px 24px rgba(35,25,83,.05))}.rp-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid var(--rp-border)}.rp-card-head h2{margin:0;color:var(--rp-heading);font-size:var(--section-heading-size,14px);font-weight:800}.rp-card-head p{margin:5px 0 0;color:var(--rp-muted);font-size:11px}
.rp-filter-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;align-items:end;padding:16px}.rp-field label{display:block;margin-bottom:7px;color:var(--rp-text);font-size:10px;font-weight:750}.rp-field input,.rp-field select{width:100%;min-height:40px;padding:8px 10px;color:var(--input-text,var(--rp-heading));background:var(--input-bg,#fff);border:1px solid var(--input-border,var(--rp-border));border-radius:var(--input-radius,8px);outline:0;font-size:10px}.rp-field input:focus,.rp-field select:focus{border-color:var(--input-focus,var(--rp-primary));box-shadow:0 0 0 3px color-mix(in srgb,var(--rp-primary) 11%,transparent)}
.rp-rating-guide{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:1px;background:var(--rp-border);border:1px solid var(--rp-border);border-radius:10px;overflow:hidden}.rp-rating-guide>div{padding:10px;text-align:center;background:var(--rp-card)}.rp-rating-guide strong{display:block;color:var(--rp-heading);font-size:10px}.rp-rating-guide .rp-stars{margin-top:6px}.rp-stars{display:inline-flex;gap:2px;color:#ffb800}.rp-stars i.empty{color:#e0e0e7}
.rp-table-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 14px;border-bottom:1px solid var(--rp-border)}.rp-table-toolbar label,.rp-table-toolbar>div{display:flex;align-items:center;gap:7px;color:var(--rp-text);font-size:10px}.rp-table-toolbar select,.rp-table-toolbar input{min-height:34px;padding:6px 8px;color:var(--input-text,var(--rp-heading));background:var(--input-bg,#fff);border:1px solid var(--input-border,var(--rp-border));border-radius:var(--input-radius,8px);outline:0;font-size:10px}.rp-table-toolbar input{width:min(280px,42vw)}
.rp-table-wrap{width:100%;overflow-x:auto}.rp-table{width:100%;min-width:1100px;border-collapse:collapse}.rp-table th,.rp-table td{padding:10px 11px;color:var(--rp-text);text-align:left;vertical-align:middle;white-space:nowrap;border-bottom:1px solid color-mix(in srgb,var(--rp-border) 78%,transparent);font-size:var(--table-text-size,10px)}.rp-table th{background:color-mix(in srgb,var(--rp-page) 58%,var(--rp-card));font-weight:750}.rp-table td strong{color:var(--rp-heading);font-weight:750}.rp-table td small{display:block;margin-top:3px;color:var(--rp-muted);font-size:9px}.rp-table tfoot th{color:var(--rp-heading);background:color-mix(in srgb,var(--rp-page) 82%,var(--rp-card));font-weight:800}.rp-money-success{color:var(--rp-success)!important;font-weight:800}.rp-money-danger{color:var(--rp-danger)!important;font-weight:800}.rp-badge{display:inline-flex;align-items:center;justify-content:center;min-width:70px;padding:5px 8px;border-radius:999px;font-size:9px;font-weight:750}.rp-badge.paid,.rp-badge.confirmed{color:#087a43;background:#e5f8ee}.rp-badge.partial,.rp-badge.pending{color:#955f00;background:#fff2d8}.rp-badge.cancelled,.rp-badge.overdue{color:#b42318;background:#fee9e7}.rp-badge.dynamic{color:#1769f6;background:#e8f0ff}.rp-badge.fixed{color:#6a35d4;background:#efe9ff}
.rp-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 14px;border-top:1px solid var(--rp-border)}.rp-pagination>span{color:var(--rp-muted);font-size:10px}.rp-pagination>div{display:flex;gap:6px}.rp-pagination button{min-height:32px;padding:6px 10px;color:var(--rp-text);background:var(--rp-card);border:1px solid var(--rp-border);border-radius:var(--rp-button-radius);cursor:pointer;font-size:10px}.rp-pagination button:disabled{opacity:.45;cursor:not-allowed}.rp-empty{padding:28px 16px!important;text-align:center!important;color:var(--rp-muted)!important}.rp-alert{margin-bottom:14px;padding:11px 13px;color:#b42318;background:#fee9e7;border:1px solid #f6c4bf;border-radius:var(--rp-radius);font-size:11px;font-weight:700}
@media(max-width:1050px){.rp-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.rp-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.rp-rating-guide{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:700px){.rp-page-heading,.rp-card-head,.rp-table-toolbar,.rp-pagination{align-items:stretch;flex-direction:column}.rp-summary-grid,.rp-filter-grid,.rp-rating-guide{grid-template-columns:1fr}.rp-table-toolbar input{width:100%}.rp-heading-actions .rp-btn{flex:1}}
@media print{.business-sidebar,.business-topbar,.rp-heading-actions,.rp-filter-card,.rp-table-toolbar,.rp-pagination,.not-print{display:none!important}.business-main-shell,.business-page-content{margin:0!important;padding:0!important}.rp-card{border:0!important;box-shadow:none!important}.rp-table{min-width:0!important}.rp-table th,.rp-table td{padding:4px!important;color:#000!important;border:1px solid #000!important;font-size:8px!important}.rp-summary-grid{grid-template-columns:repeat(4,1fr)}}
</style>
CSS;
    }
}

if (!function_exists('rp_rating_guide')) {
    function rp_rating_guide(): string
    {
        return '<div class="rp-rating-guide">'
            . '<div><strong>1 - 5 days</strong>' . rp_stars(5) . '</div>'
            . '<div><strong>6 - 8 days</strong>' . rp_stars(4) . '</div>'
            . '<div><strong>9 - 11 days</strong>' . rp_stars(3) . '</div>'
            . '<div><strong>12 - 15 days</strong>' . rp_stars(2) . '</div>'
            . '<div><strong>Above 15 days</strong>' . rp_stars(1) . '</div>'
            . '</div>';
    }
}

if (!function_exists('rp_table_script')) {
    function rp_table_script(string $tableId, string $title, int $defaultSize = 50): string
    {
        $safeTable = json_encode($tableId);
        $safeTitle = json_encode($title);
        $size = max(10, $defaultSize);

        return <<<HTML
<script>
(function(){
    "use strict";
    var tableId={$safeTable}, reportTitle={$safeTitle};
    var table=document.getElementById(tableId);
    if(!table){return;}
    var rows=Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-report-row]'));
    var sizeSelect=document.querySelector('[data-rp-size="'+tableId+'"]');
    var searchInput=document.querySelector('[data-rp-search="'+tableId+'"]');
    var info=document.querySelector('[data-rp-info="'+tableId+'"]');
    var previous=document.querySelector('[data-rp-prev="'+tableId+'"]');
    var next=document.querySelector('[data-rp-next="'+tableId+'"]');
    var state={page:1,size:sizeSelect?parseInt(sizeSelect.value||{$size},10):{$size},search:''};
    function filtered(){
        if(!state.search){return rows.slice();}
        return rows.filter(function(row){return row.textContent.toLowerCase().indexOf(state.search)!==-1;});
    }
    function render(){
        var data=filtered(),pages=Math.max(1,Math.ceil(data.length/state.size));
        if(state.page>pages){state.page=pages;}
        var start=(state.page-1)*state.size,end=Math.min(start+state.size,data.length);
        rows.forEach(function(row){row.hidden=true;});
        data.slice(start,end).forEach(function(row,index){row.hidden=false;var serial=row.querySelector('[data-rp-serial]');if(serial){serial.textContent=start+index+1;}});
        if(info){info.textContent=data.length?'Showing '+(start+1)+' to '+end+' of '+data.length+' entries':'Showing 0 to 0 of 0 entries';}
        if(previous){previous.disabled=state.page<=1;}
        if(next){next.disabled=state.page>=pages;}
    }
    if(sizeSelect){sizeSelect.addEventListener('change',function(){state.size=parseInt(sizeSelect.value||{$size},10);state.page=1;render();});}
    if(searchInput){searchInput.addEventListener('input',function(){state.search=searchInput.value.toLowerCase().trim();state.page=1;render();});}
    if(previous){previous.addEventListener('click',function(){if(state.page>1){state.page--;render();}});}
    if(next){next.addEventListener('click',function(){if(state.page*state.size<filtered().length){state.page++;render();}});}
    window['rpPrint_'+tableId]=function(){
        var clone=table.cloneNode(true);clone.querySelectorAll('tr[hidden]').forEach(function(row){row.removeAttribute('hidden');});
        var printWindow=window.open('','_blank');
        printWindow.document.write('<html><head><title>'+reportTitle+'</title><style>@page{size:A4 landscape;margin:8mm}body{font-family:Arial,sans-serif;font-size:10px;color:#111}h2{margin:0 0 8px}p{margin:0 0 12px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #000;padding:4px;text-align:left}th{background:#eee}</style></head><body>');
        printWindow.document.write('<h2>'+reportTitle+'</h2><p>Generated: '+new Date().toLocaleString()+'</p>'+clone.outerHTML+'</body></html>');
        printWindow.document.close();printWindow.focus();printWindow.print();printWindow.close();
    };
    window['rpExport_'+tableId]=function(){
        var clone=table.cloneNode(true);clone.querySelectorAll('tr[hidden]').forEach(function(row){row.removeAttribute('hidden');});
        var html='<html><head><meta charset="UTF-8"></head><body>'+clone.outerHTML+'</body></html>';
        var blob=new Blob([html],{type:'application/vnd.ms-excel;charset=utf-8;'}),url=URL.createObjectURL(blob),link=document.createElement('a');
        link.href=url;link.download=reportTitle.toLowerCase().replace(/[^a-z0-9]+/g,'_').replace(/^_|_$/g,'')+'.xls';document.body.appendChild(link);link.click();link.remove();setTimeout(function(){URL.revokeObjectURL(url);},500);
    };
    render();
})();
</script>
HTML;
    }
}
