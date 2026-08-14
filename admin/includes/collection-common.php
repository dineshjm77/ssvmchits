<?php
/**
 * Shared helpers for the SSVM collection pages.
 * Current multi-tenant tables:
 * - customers
 * - chit_schemes
 * - chit_scheme_terms
 * - tbl_scheme_customer_bookings
 * - tbl_scheme_payments
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

if (!function_exists('cc_h')) {
    function cc_h($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('cc_money')) {
    function cc_money($value): string
    {
        return number_format((float)$value, 2);
    }
}

if (!function_exists('cc_date')) {
    function cc_date($value, string $format = 'd-m-Y'): string
    {
        $value = trim((string)$value);

        if (
            $value === '' ||
            $value === '0000-00-00' ||
            $value === '0000-00-00 00:00:00'
        ) {
            return '—';
        }

        $timestamp = strtotime($value);
        return $timestamp ? date($format, $timestamp) : $value;
    }
}

if (!function_exists('cc_business_id')) {
    function cc_business_id(): int
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('cc_branch_id')) {
    function cc_branch_id(): int
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

if (!function_exists('cc_user_id')) {
    function cc_user_id(): int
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

if (!function_exists('cc_user_name')) {
    function cc_user_name(): string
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

if (!function_exists('cc_can')) {
    function cc_can(PDO $pdo, string $permission): bool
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

if (!function_exists('cc_require_any')) {
    function cc_require_any(PDO $pdo, array $permissions): void
    {
        foreach ($permissions as $permission) {
            if (cc_can($pdo, (string)$permission)) {
                return;
            }
        }

        http_response_code(403);
        exit('You do not have permission to access this collection page.');
    }
}

if (!function_exists('cc_table_exists')) {
    function cc_table_exists(PDO $pdo, string $table): bool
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

if (!function_exists('cc_columns')) {
    function cc_columns(PDO $pdo, string $table): array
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

if (!function_exists('cc_has')) {
    function cc_has(array $columns, string $column): bool
    {
        return isset($columns[$column]);
    }
}

if (!function_exists('cc_first_column')) {
    function cc_first_column(array $columns, array $candidates): string
    {
        foreach ($candidates as $candidate) {
            if (isset($columns[$candidate])) {
                return (string)$candidate;
            }
        }

        return '';
    }
}

if (!function_exists('cc_active_condition')) {
    function cc_active_condition(string $alias, array $columns): string
    {
        if (!cc_has($columns, 'status')) {
            return '1 = 1';
        }

        return "(
            {$alias}.status IS NULL
            OR TRIM(CAST({$alias}.status AS CHAR)) = ''
            OR LOWER(TRIM(CAST({$alias}.status AS CHAR)))
                IN ('1','active','yes','enabled','paid','completed')
        )";
    }
}

if (!function_exists('cc_not_deleted_condition')) {
    function cc_not_deleted_condition(string $alias, array $columns): string
    {
        return cc_has($columns, 'deleted_at')
            ? "{$alias}.deleted_at IS NULL"
            : '1 = 1';
    }
}

if (!function_exists('cc_valid_date')) {
    function cc_valid_date($value, string $fallback = ''): string
    {
        $value = trim((string)$value);

        if ($value === '') {
            return $fallback;
        }

        $date = DateTime::createFromFormat('Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value
            ? $value
            : $fallback;
    }
}

if (!function_exists('cc_payment_method_name')) {
    function cc_payment_method_name($value): string
    {
        $value = trim((string)$value);

        if ($value === '') {
            return 'Other';
        }

        $key = strtolower(
            str_replace(array(' ', '-', '_'), '', $value)
        );

        $map = array(
            'cash' => 'Cash',
            'gpay' => 'G-Pay',
            'googlepay' => 'G-Pay',
            'phonepe' => 'PhonePe',
            'phonepy' => 'PhonePe',
            'phonepay' => 'PhonePe',
            'paytm' => 'Paytm',
            'card' => 'Card',
            'upi' => 'UPI',
            'whatsapppay' => 'WhatsApp Pay',
            'netbanking' => 'Net Banking',
            'banktransfer' => 'Bank Transfer',
            'advance' => 'Advance Adjustment',
            'cheque' => 'Cheque'
        );

        return $map[$key] ?? ucwords(str_replace(array('-', '_'), ' ', $value));
    }
}

if (!function_exists('cc_csrf_token')) {
    function cc_csrf_token(): string
    {
        if (empty($_SESSION['collection_csrf_token'])) {
            $_SESSION['collection_csrf_token'] = bin2hex(random_bytes(24));
        }

        return (string)$_SESSION['collection_csrf_token'];
    }
}

if (!function_exists('cc_verify_csrf')) {
    function cc_verify_csrf($token): void
    {
        if (
            empty($_SESSION['collection_csrf_token']) ||
            !hash_equals(
                (string)$_SESSION['collection_csrf_token'],
                (string)$token
            )
        ) {
            throw new RuntimeException(
                'Your session token is invalid. Refresh the page and try again.'
            );
        }
    }
}

if (!function_exists('cc_build_update')) {
    function cc_build_update(
        PDO $pdo,
        string $table,
        array $values,
        string $whereSql,
        array $whereParams
    ): int {
        $columns = cc_columns($pdo, $table);
        $setParts = array();
        $params = array();

        foreach ($values as $column => $value) {
            if (!cc_has($columns, (string)$column)) {
                continue;
            }

            $safeColumn = str_replace('`', '``', (string)$column);
            $setParts[] = "`{$safeColumn}` = ?";
            $params[] = $value;
        }

        if (!$setParts) {
            throw new RuntimeException('No editable database columns were found.');
        }

        $params = array_merge($params, $whereParams);

        $statement = $pdo->prepare(
            "UPDATE `{$table}`
             SET " . implode(', ', $setParts) . "
             WHERE {$whereSql}"
        );
        $statement->execute($params);

        return $statement->rowCount();
    }
}

if (!function_exists('cc_export_filename')) {
    function cc_export_filename(string $prefix): string
    {
        return preg_replace('/[^a-z0-9_-]+/i', '_', $prefix)
            . '_' . date('Ymd_His') . '.xls';
    }
}
