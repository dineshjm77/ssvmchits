<?php

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/../includes/business-auth.php';

$permissionFile = __DIR__ . '/../includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    exit('Database connection is not available.');
}

if (!function_exists('iv_h')) {
    function iv_h($value)
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('iv_money')) {
    function iv_money($value)
    {
        return number_format((float)$value, 2);
    }
}

if (!function_exists('iv_business_id')) {
    function iv_business_id()
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('iv_branch_id')) {
    function iv_branch_id()
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

if (!function_exists('iv_scope')) {
    function iv_scope()
    {
        $businessId = iv_business_id();
        $branchId = iv_branch_id();

        if ($businessId <= 0 || $branchId <= 0) {
            http_response_code(400);
            exit('Select a valid business branch first.');
        }

        return array($businessId, $branchId);
    }
}

if (!function_exists('iv_user_id')) {
    function iv_user_id()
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

if (!function_exists('iv_user_name_session')) {
    function iv_user_name_session()
    {
        $candidates = array(
            $_SESSION['business_user']['name'] ?? '',
            $_SESSION['user']['name'] ?? '',
            $_SESSION['name'] ?? '',
            $_SESSION['username'] ?? ''
        );

        foreach ($candidates as $candidate) {
            if (trim((string)$candidate) !== '') {
                return trim((string)$candidate);
            }
        }

        return 'Business User';
    }
}

if (!function_exists('iv_is_business_admin')) {
    function iv_is_business_admin()
    {
        return !empty($_SESSION['is_business_admin'])
            || !empty($_SESSION['business_user']['is_business_admin']);
    }
}

if (!function_exists('iv_can')) {
    function iv_can(PDO $pdo, $permission)
    {
        if (iv_is_business_admin()) {
            return true;
        }

        if (function_exists('business_can')) {
            try {
                return (bool)business_can($pdo, $permission);
            } catch (Throwable $exception) {
                try {
                    return (bool)business_can($permission);
                } catch (Throwable $ignored) {
                    return false;
                }
            }
        }

        return true;
    }
}

if (!function_exists('iv_require_any')) {
    function iv_require_any(PDO $pdo, array $permissions)
    {
        foreach ($permissions as $permission) {
            if (iv_can($pdo, (string)$permission)) {
                return;
            }
        }

        http_response_code(403);
        exit('You do not have permission to access this Investment Module page.');
    }
}

if (!function_exists('iv_table_exists')) {
    function iv_table_exists(PDO $pdo, $table)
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

if (!function_exists('iv_columns')) {
    function iv_columns(PDO $pdo, $table, $refresh = false)
    {
        static $cache = array();

        if (!$refresh && isset($cache[$table])) {
            return $cache[$table];
        }

        $cache[$table] = array();

        try {
            $safe = str_replace('`', '``', (string)$table);
            $rows = $pdo->query("SHOW COLUMNS FROM `{$safe}`")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $cache[$table][(string)$row['Field']] = true;
            }
        } catch (Throwable $exception) {
            $cache[$table] = array();
        }

        return $cache[$table];
    }
}

if (!function_exists('iv_first_column')) {
    function iv_first_column(array $columns, array $candidates)
    {
        foreach ($candidates as $candidate) {
            if (isset($columns[$candidate])) {
                return (string)$candidate;
            }
        }

        return '';
    }
}

if (!function_exists('iv_require_tables')) {
    function iv_require_tables(PDO $pdo)
    {
        $required = array(
            'investment_plans',
            'investors',
            'investments',
            'investment_payouts'
        );

        $missing = array();

        foreach ($required as $table) {
            if (!iv_table_exists($pdo, $table)) {
                $missing[] = $table;
            }
        }

        if ($missing) {
            http_response_code(500);
            exit(
                'Investment Module tables are missing: ' .
                iv_h(implode(', ', $missing)) .
                '. Run admin/investors/install.sql once in phpMyAdmin.'
            );
        }

        iv_ensure_investment_columns($pdo);
    }
}

if (!function_exists('iv_ensure_investment_columns')) {
    function iv_ensure_investment_columns(PDO $pdo)
    {
        if (!iv_table_exists($pdo, 'investments')) {
            return;
        }

        $columns = iv_columns($pdo, 'investments');
        $changes = array(
            'investment_payment_method' => "varchar(100) DEFAULT NULL AFTER `maturity_date`",
            'investment_reference_no' => "varchar(150) DEFAULT NULL AFTER `investment_payment_method`"
        );

        foreach ($changes as $column => $definition) {
            if (isset($columns[$column])) {
                continue;
            }

            try {
                $pdo->exec(
                    "ALTER TABLE `investments` ADD COLUMN `{$column}` {$definition}"
                );
                $columns[$column] = true;
            } catch (Throwable $exception) {
                // Run install.sql manually when ALTER permission is restricted.
            }
        }

        iv_columns($pdo, 'investments', true);
    }
}

if (!function_exists('iv_csrf_token')) {
    function iv_csrf_token()
    {
        if (empty($_SESSION['investment_module_csrf'])) {
            $_SESSION['investment_module_csrf'] = bin2hex(random_bytes(24));
        }

        return (string)$_SESSION['investment_module_csrf'];
    }
}

if (!function_exists('iv_verify_csrf')) {
    function iv_verify_csrf()
    {
        $posted = (string)($_POST['csrf_token'] ?? '');
        $stored = (string)($_SESSION['investment_module_csrf'] ?? '');

        if ($stored === '' || !hash_equals($stored, $posted)) {
            throw new RuntimeException(
                'Your session token is invalid. Refresh the page and try again.'
            );
        }
    }
}

if (!function_exists('iv_flash')) {
    function iv_flash($type, $message)
    {
        $_SESSION['investment_module_flash'] = array(
            'type' => (string)$type,
            'message' => (string)$message
        );
    }
}

if (!function_exists('iv_take_flash')) {
    function iv_take_flash()
    {
        if (empty($_SESSION['investment_module_flash'])) {
            return null;
        }

        $flash = $_SESSION['investment_module_flash'];
        unset($_SESSION['investment_module_flash']);

        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists('iv_redirect')) {
    function iv_redirect($path)
    {
        header('Location: ' . $path);
        exit;
    }
}

if (!function_exists('iv_json')) {
    function iv_json(array $payload, $status = 200)
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code((int)$status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode($payload);
        exit;
    }
}

if (!function_exists('iv_investor_code')) {
    function iv_investor_code(PDO $pdo, $businessId, $branchId)
    {
        $statement = $pdo->prepare(
            "SELECT COALESCE(MAX(id), 0) + 1
             FROM investors
             WHERE business_id = ? AND branch_id = ?"
        );
        $statement->execute(array($businessId, $branchId));

        return 'INV-' . str_pad(
            (string)(int)$statement->fetchColumn(),
            6,
            '0',
            STR_PAD_LEFT
        );
    }
}

if (!function_exists('iv_investment_no')) {
    function iv_investment_no(PDO $pdo, $businessId, $branchId)
    {
        $prefix = 'INVEST-' . date('Ym') . '-';

        $statement = $pdo->prepare(
            "SELECT COUNT(*) + 1
             FROM investments
             WHERE business_id = ?
               AND branch_id = ?
               AND DATE_FORMAT(created_at, '%Y%m') = ?"
        );
        $statement->execute(array($businessId, $branchId, date('Ym')));

        return $prefix . str_pad(
            (string)(int)$statement->fetchColumn(),
            4,
            '0',
            STR_PAD_LEFT
        );
    }
}

if (!function_exists('iv_plan_calculation')) {
    function iv_plan_calculation($principal, $monthlyPercent, $years, $yearlyPercent)
    {
        $principal = max(0, (float)$principal);
        $monthlyPercent = max(0, (float)$monthlyPercent);
        $years = max(1, (int)$years);
        $yearlyPercent = max(0, (float)$yearlyPercent);
        $months = $years * 12;

        $monthlyInterest = round($principal * $monthlyPercent / 100, 2);
        $yearlyInterest = round($principal * $yearlyPercent / 100, 2);
        $totalMonthlyInterest = round($monthlyInterest * $months, 2);
        $totalYearlyInterest = round($yearlyInterest * $years, 2);
        $totalInterest = round($totalMonthlyInterest + $totalYearlyInterest, 2);
        $maturityAmount = round($principal + $totalInterest, 2);

        return array(
            'months' => $months,
            'monthly_interest' => $monthlyInterest,
            'yearly_interest' => $yearlyInterest,
            'total_monthly_interest' => $totalMonthlyInterest,
            'total_yearly_interest' => $totalYearlyInterest,
            'total_interest' => $totalInterest,
            'maturity_amount' => $maturityAmount
        );
    }
}

if (!function_exists('iv_status_class')) {
    function iv_status_class($status)
    {
        $status = strtolower(trim((string)$status));

        if (in_array($status, array('active', 'paid', 'matured'), true)) {
            return 'success';
        }

        if (in_array($status, array('pending', 'partial'), true)) {
            return 'warning';
        }

        if (in_array($status, array('closed', 'cancelled', 'overdue'), true)) {
            return 'danger';
        }

        return 'neutral';
    }
}

if (!function_exists('iv_user_name')) {
    function iv_user_name(PDO $pdo, $userId)
    {
        $userId = (int)$userId;

        if ($userId <= 0) {
            return 'System';
        }

        foreach (array('users', 'tbl_users') as $table) {
            if (!iv_table_exists($pdo, $table)) {
                continue;
            }

            $columns = iv_columns($pdo, $table);
            $nameColumn = iv_first_column(
                $columns,
                array('name', 'full_name', 'first_name', 'username', 'email')
            );

            if ($nameColumn === '') {
                continue;
            }

            try {
                $statement = $pdo->prepare(
                    "SELECT `{$nameColumn}` FROM `{$table}` WHERE id = ? LIMIT 1"
                );
                $statement->execute(array($userId));
                $name = trim((string)$statement->fetchColumn());

                if ($name !== '') {
                    return $name;
                }
            } catch (Throwable $exception) {
                // Continue to the next supported user table.
            }
        }

        return 'User #' . $userId;
    }
}
