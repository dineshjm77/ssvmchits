<?php

declare(strict_types=1);

/**
 * SSVM Chits - bidding aware payment collection engine.
 * Current schema: u966043993_chitsalem
 *
 * Source of truth:
 * - customers
 * - chit_schemes
 * - chit_scheme_terms
 * - tbl_scheme_customer_bookings
 * - scheme_biddings
 * - tbl_scheme_payments
 */
if (!defined('PCE_SCHEMA_BUILD')) {
    define('PCE_SCHEMA_BUILD', 'chitsalem-scheme-biddings-payment-v5');
}

if (!function_exists('pce_h')) {
    function pce_h($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('pce_money')) {
    function pce_money($value): string
    {
        return number_format((float)$value, 2);
    }
}

if (!function_exists('pce_number')) {
    function pce_number($value): float
    {
        $value = str_replace(array(',', '₹', ' '), '', (string)$value);
        return is_numeric($value) ? (float)$value : 0.0;
    }
}

if (!function_exists('pce_business_id')) {
    function pce_business_id(): int
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('pce_branch_id')) {
    function pce_branch_id(): int
    {
        if (function_exists('business_current_branch_id')) {
            return (int)business_current_branch_id();
        }

        foreach (array('business_branch_id', 'branch_id') as $key) {
            if (!empty($_SESSION[$key])) {
                return (int)$_SESSION[$key];
            }
        }

        return 0;
    }
}

if (!function_exists('pce_user_id')) {
    function pce_user_id(): int
    {
        $values = array(
            $_SESSION['business_user']['id'] ?? 0,
            $_SESSION['business_user_id'] ?? 0,
            $_SESSION['user']['id'] ?? 0,
            $_SESSION['user_id'] ?? 0,
            $_SESSION['id'] ?? 0
        );

        foreach ($values as $value) {
            if ((int)$value > 0) {
                return (int)$value;
            }
        }

        return 0;
    }
}

if (!function_exists('pce_user_name')) {
    function pce_user_name(): string
    {
        $values = array(
            $_SESSION['business_user']['name'] ?? '',
            $_SESSION['business_user_name'] ?? '',
            $_SESSION['user']['name'] ?? '',
            $_SESSION['name'] ?? '',
            $_SESSION['username'] ?? ''
        );

        foreach ($values as $value) {
            $value = trim((string)$value);
            if ($value !== '') {
                return $value;
            }
        }

        return 'Business User';
    }
}

if (!function_exists('pce_is_admin')) {
    function pce_is_admin(): bool
    {
        return !empty($_SESSION['is_business_admin'])
            || !empty($_SESSION['business_is_admin'])
            || !empty($_SESSION['business_user_is_admin'])
            || !empty($_SESSION['business_user']['is_business_admin'])
            || !empty($_SESSION['is_super_admin'])
            || !empty($_SESSION['platform_user']['is_super_admin']);
    }
}

if (!function_exists('pce_can')) {
    function pce_can(PDO $pdo, string $permission): bool
    {
        if (pce_is_admin()) {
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

if (!function_exists('pce_require')) {
    function pce_require(PDO $pdo, string $permission): void
    {
        if (!pce_can($pdo, $permission)) {
            http_response_code(403);
            exit('You do not have permission to perform this action.');
        }
    }
}

if (!function_exists('pce_table_exists')) {
    function pce_table_exists(PDO $pdo, string $table): bool
    {
        static $cache = array();

        if (array_key_exists($table, $cache)) {
            return $cache[$table];
        }

        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            $cache[$table] = false;
            return false;
        }

        try {
            $pdo->query('SELECT 1 FROM `' . $table . '` LIMIT 0');
            $cache[$table] = true;
        } catch (Throwable $exception) {
            $cache[$table] = false;
        }

        return $cache[$table];
    }
}

if (!function_exists('pce_columns')) {
    function pce_columns(PDO $pdo, string $table, bool $refresh = false): array
    {
        static $cache = array();

        if (!$refresh && isset($cache[$table])) {
            return $cache[$table];
        }

        $cache[$table] = array();
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return $cache[$table];
        }

        try {
            $rows = $pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                if (!empty($row['Field'])) {
                    $cache[$table][(string)$row['Field']] = $row;
                }
            }
        } catch (Throwable $exception) {
            $cache[$table] = array();
        }

        return $cache[$table];
    }
}

if (!function_exists('pce_current_database')) {
    function pce_current_database(PDO $pdo): string
    {
        try {
            return trim((string)$pdo->query('SELECT DATABASE()')->fetchColumn());
        } catch (Throwable $exception) {
            return '';
        }
    }
}

if (!function_exists('pce_json')) {
    function pce_json(array $payload, int $status = 200): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
        exit;
    }
}

if (!function_exists('pce_active_sql')) {
    function pce_active_sql(string $column): string
    {
        return "LOWER(TRIM(CAST({$column} AS CHAR))) IN ('1','active','yes','enabled','confirmed','approved')";
    }
}

if (!function_exists('pce_payment_active_sql')) {
    function pce_payment_active_sql(string $alias = 'p'): string
    {
        return "({$alias}.status = 'Active' OR {$alias}.status IS NULL OR {$alias}.status = '') AND {$alias}.deleted_at IS NULL";
    }
}

if (!function_exists('pce_csrf_token')) {
    function pce_csrf_token(): string
    {
        if (function_exists('business_csrf_token')) {
            try {
                return (string)business_csrf_token();
            } catch (Throwable $exception) {
            }
        }

        if (empty($_SESSION['payment_csrf_token'])) {
            $_SESSION['payment_csrf_token'] = bin2hex(random_bytes(24));
        }

        return (string)$_SESSION['payment_csrf_token'];
    }
}

if (!function_exists('pce_verify_csrf')) {
    function pce_verify_csrf(): void
    {
        if (function_exists('business_verify_csrf')) {
            try {
                business_verify_csrf();
                return;
            } catch (Throwable $exception) {
                throw new RuntimeException($exception->getMessage());
            }
        }

        $posted = (string)($_POST['csrf_token'] ?? '');
        $stored = (string)($_SESSION['payment_csrf_token'] ?? '');
        if ($stored === '' || !hash_equals($stored, $posted)) {
            throw new RuntimeException('Your session token is invalid. Refresh the page and try again.');
        }
    }
}

if (!function_exists('pce_required_tables')) {
    function pce_required_tables(): array
    {
        return array(
            'customers',
            'chit_schemes',
            'chit_scheme_terms',
            'tbl_scheme_customer_bookings',
            'scheme_biddings',
            'tbl_scheme_payments'
        );
    }
}

if (!function_exists('pce_validate_schema')) {
    function pce_validate_schema(PDO $pdo): array
    {
        $missing = array();
        foreach (pce_required_tables() as $table) {
            if (!pce_table_exists($pdo, $table)) {
                $missing[] = $table;
            }
        }
        return $missing;
    }
}

if (!function_exists('pce_customer')) {
    function pce_customer(PDO $pdo, int $businessId, int $branchId, int $customerId): ?array
    {
        $stmt = $pdo->prepare("\n            SELECT id, business_id, branch_id, customer_code, name,\n                   COALESCE(NULLIF(whatsapp,''), NULLIF(phone,''), NULLIF(mobile,''), NULLIF(phone2,''), '') AS customer_mobile,\n                   COALESCE(phone,'') AS phone, COALESCE(phone2,'') AS phone2,\n                   COALESCE(mobile,'') AS mobile, COALESCE(whatsapp,'') AS whatsapp,\n                   COALESCE(address,'') AS address, COALESCE(city,'') AS city,\n                   COALESCE(state,'') AS state, COALESCE(photo,'') AS photo, status\n            FROM customers\n            WHERE id = ? AND business_id = ? AND branch_id = ?\n              AND deleted_at IS NULL\n              AND " . pce_active_sql('status') . "\n            LIMIT 1\n        ");
        $stmt->execute(array($customerId, $businessId, $branchId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

if (!function_exists('pce_scheme')) {
    function pce_scheme(PDO $pdo, int $businessId, int $branchId, int $schemeId): ?array
    {
        $stmt = $pdo->prepare("\n            SELECT * FROM chit_schemes\n            WHERE id = ? AND business_id = ? AND branch_id = ?\n              AND deleted_at IS NULL\n              AND " . pce_active_sql('status') . "\n            LIMIT 1\n        ");
        $stmt->execute(array($schemeId, $businessId, $branchId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

if (!function_exists('pce_confirmed_booking')) {
    function pce_confirmed_booking(PDO $pdo, int $businessId, int $branchId, int $customerId, int $schemeId): ?array
    {
        $stmt = $pdo->prepare("\n            SELECT *\n            FROM tbl_scheme_customer_bookings\n            WHERE business_id = ? AND branch_id = ?\n              AND customer_id = ? AND scheme_id = ?\n              AND LOWER(TRIM(CAST(booking_status AS CHAR))) = 'confirmed'\n              AND deleted_at IS NULL\n            ORDER BY id DESC\n            LIMIT 1\n        ");
        $stmt->execute(array($businessId, $branchId, $customerId, $schemeId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

if (!function_exists('pce_customer_winner_term')) {
    function pce_customer_winner_term(PDO $pdo, int $businessId, int $branchId, int $schemeId, int $customerId): int
    {
        $stmt = $pdo->prepare("\n            SELECT COALESCE(MIN(term_no), 0)\n            FROM scheme_biddings\n            WHERE business_id = ? AND branch_id = ? AND scheme_id = ?\n              AND customer_id = ? AND deleted_at IS NULL\n        ");
        $stmt->execute(array($businessId, $branchId, $schemeId, $customerId));
        return max(0, (int)$stmt->fetchColumn());
    }
}

if (!function_exists('pce_completed_terms')) {
    function pce_completed_terms(PDO $pdo, int $businessId, int $branchId, int $schemeId): array
    {
        $stmt = $pdo->prepare("\n            SELECT\n                t.id AS term_id, t.term_no, t.term_date,\n                COALESCE(t.payable_amount,0) AS term_payable_amount,\n                COALESCE(t.discount_amount,0) AS term_discount_amount,\n                COALESCE(t.payout_amount,0) AS term_payout_amount,\n                b.id AS bidding_id, b.customer_id AS winner_customer_id,\n                b.bidding_date, b.scheme_mode AS bidding_scheme_mode,\n                COALESCE(b.discount_amount,0) AS discount_amount,\n                COALESCE(b.commission_amount,0) AS commission_amount,\n                COALESCE(b.total_dividend,0) AS total_dividend,\n                COALESCE(b.settlement_amount,0) AS settlement_amount,\n                COALESCE(b.subscriber_share,0) AS subscriber_share,\n                COALESCE(b.subscriber_dividend,0) AS subscriber_dividend,\n                COALESCE(b.no_bidding_amount,0) AS no_bidding_amount,\n                COALESCE(b.bidding_paid_amount,0) AS bidding_paid_amount,\n                COALESCE(c.name,'') AS winner_name,\n                COALESCE(c.customer_code,'') AS winner_code\n            FROM chit_scheme_terms t\n            INNER JOIN scheme_biddings b\n                ON b.business_id = t.business_id\n               AND b.branch_id = t.branch_id\n               AND b.scheme_id = t.scheme_id\n               AND (b.term_id = t.id OR (b.term_id IS NULL AND b.term_no = t.term_no))\n               AND b.deleted_at IS NULL\n            LEFT JOIN customers c\n                ON c.id = b.customer_id\n               AND c.business_id = b.business_id\n               AND c.branch_id = b.branch_id\n            WHERE t.business_id = ? AND t.branch_id = ? AND t.scheme_id = ?\n            ORDER BY t.term_no ASC, t.id ASC\n        ");
        $stmt->execute(array($businessId, $branchId, $schemeId));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('pce_term_payable_for_customer')) {
    function pce_term_payable_for_customer(array $scheme, array $term, int $customerId, int $winnerTerm): float
    {
        $mode = strtolower(trim((string)($scheme['scheme_mode'] ?? 'dynamic'))) === 'fixed' ? 'fixed' : 'dynamic';
        $termNo = (int)($term['term_no'] ?? 0);
        $memberLimit = max(1, (int)($scheme['member_limit'] ?? 1));
        $schemeAmount = max(0, (float)($scheme['scheme_amount'] ?? 0));
        $perTerm = max(0, (float)($scheme['per_term_amount'] ?? 0));
        if ($perTerm <= 0 && $memberLimit > 0) {
            $perTerm = $schemeAmount / $memberLimit;
        }

        if ($mode === 'fixed') {
            /*
             * IMPORTANT COLLECTION RULE
             * -------------------------
             * A completed bidding belongs to the SCHEME TERM, not only to the
             * customer who won that bidding. Therefore every currently confirmed
             * customer in the scheme gets a collectible amount for that completed
             * term.
             *
             * The current chit_scheme_terms schedule is authoritative for the
             * normal/no-bidding amount. The scheme_biddings compatibility columns
             * are only fallbacks. This prevents another confirmed customer from
             * incorrectly showing Rs.0 after somebody else wins the term.
             */
            $normal = max(0, (float)($term['term_payable_amount'] ?? 0));
            if ($normal <= 0) {
                $normal = max(0, (float)($term['no_bidding_amount'] ?? 0));
            }
            if ($normal <= 0) {
                $normal = $perTerm;
            }

            /* Winning term itself still uses the normal installment. */
            if ($winnerTerm > 0 && $termNo > $winnerTerm) {
                $after = max(0, (float)($term['bidding_paid_amount'] ?? 0));
                if ($after <= 0) {
                    $after = max(0, (float)($term['term_discount_amount'] ?? 0));
                }
                if ($after <= 0) {
                    $after = max(0, (float)($scheme['after_bidding_amount'] ?? 0));
                }
                if ($after > 0) {
                    return round($after, 2);
                }
            }

            return round($normal, 2);
        }

        /*
         * Dynamic scheme: the completed bidding stores the subscriber share for
         * that term. That amount is collectible for every confirmed member unless
         * the member has already won and the scheme defines an after-bidding rate.
         */
        $normal = max(0, (float)($term['subscriber_share'] ?? 0));
        if ($normal <= 0) {
            $normal = max(0, (float)($term['term_payable_amount'] ?? 0));
        }
        if ($normal <= 0) {
            $normal = $perTerm;
        }

        if ($winnerTerm > 0 && $termNo > $winnerTerm) {
            $after = max(0, (float)($scheme['after_bidding_amount'] ?? 0));
            if ($after > 0) {
                return round($after, 2);
            }
        }

        return round($normal, 2);
    }
}

if (!function_exists('pce_term_payment_totals')) {
    function pce_term_payment_totals(
        PDO $pdo,
        int $businessId,
        int $branchId,
        int $customerId,
        int $schemeId,
        int $termId,
        int $termNo
    ): array {
        $stmt = $pdo->prepare("\n            SELECT\n                COALESCE(SUM(CASE WHEN COALESCE(is_advance,0)=0 THEN COALESCE(amount,0) ELSE 0 END),0) AS cash_paid,\n                COALESCE(SUM(CASE WHEN COALESCE(is_advance,0)=1 AND COALESCE(scheme_id,0)<>0 THEN COALESCE(NULLIF(advance_amount,0),amount,0) ELSE 0 END),0) AS advance_applied\n            FROM tbl_scheme_payments p\n            WHERE p.business_id = ? AND p.branch_id = ?\n              AND p.customer_id = ? AND p.tbl_scheme_id = ?\n              AND (p.scheme_id = ? OR p.fixed_month_id = ? OR p.fixed_month_order = ?)\n              AND " . pce_payment_active_sql('p') . "\n        ");
        $stmt->execute(array(
            $businessId,
            $branchId,
            $customerId,
            $schemeId,
            $termId,
            $termId,
            $termNo
        ));
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: array();
        return array(
            'cash_paid' => max(0, (float)($row['cash_paid'] ?? 0)),
            'advance_applied' => max(0, (float)($row['advance_applied'] ?? 0))
        );
    }
}

if (!function_exists('pce_available_advance')) {
    function pce_available_advance(PDO $pdo, int $businessId, int $branchId, int $customerId, int $schemeId): float
    {
        $scheme = pce_scheme($pdo, $businessId, $branchId, $schemeId);
        $schemeLimit = $scheme ? max(0, (float)($scheme['scheme_amount'] ?? 0)) : 0.0;
        $value = 'COALESCE(NULLIF(p.advance_amount,0),p.amount,0)';
        $validDeposit = $schemeLimit > 0
            ? 'ABS(' . $value . ') <= ' . number_format($schemeLimit, 2, '.', '')
            : '1=1';

        $stmt = $pdo->prepare("\n            SELECT\n                COALESCE(SUM(CASE\n                    WHEN COALESCE(p.scheme_id,0)=0 AND COALESCE(p.is_advance,0)=1 AND {$validDeposit}\n                    THEN {$value} ELSE 0 END),0) AS advance_pool,\n                COALESCE(SUM(CASE\n                    WHEN COALESCE(p.scheme_id,0)<>0 AND COALESCE(p.is_advance,0)=1\n                    THEN {$value} ELSE 0 END),0) AS advance_used\n            FROM tbl_scheme_payments p\n            WHERE p.business_id = ? AND p.branch_id = ?\n              AND p.customer_id = ? AND p.tbl_scheme_id = ?\n              AND " . pce_payment_active_sql('p') . "\n        ");
        $stmt->execute(array($businessId, $branchId, $customerId, $schemeId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: array();
        return round(max(0, (float)($row['advance_pool'] ?? 0) - (float)($row['advance_used'] ?? 0)), 2);
    }
}

if (!function_exists('pce_customer_term_rows')) {
    function pce_customer_term_rows(PDO $pdo, int $businessId, int $branchId, int $customerId, int $schemeId): array
    {
        $scheme = pce_scheme($pdo, $businessId, $branchId, $schemeId);
        if (!$scheme || !pce_confirmed_booking($pdo, $businessId, $branchId, $customerId, $schemeId)) {
            return array();
        }

        $winnerTerm = pce_customer_winner_term($pdo, $businessId, $branchId, $schemeId, $customerId);
        $rows = array();
        foreach (pce_completed_terms($pdo, $businessId, $branchId, $schemeId) as $term) {
            $payable = pce_term_payable_for_customer($scheme, $term, $customerId, $winnerTerm);
            $paid = pce_term_payment_totals(
                $pdo,
                $businessId,
                $branchId,
                $customerId,
                $schemeId,
                (int)$term['term_id'],
                (int)$term['term_no']
            );
            $paidTotal = (float)$paid['cash_paid'] + (float)$paid['advance_applied'];
            $term['customer_payable_amount'] = round($payable, 2);
            $term['cash_paid'] = round((float)$paid['cash_paid'], 2);
            $term['advance_applied'] = round((float)$paid['advance_applied'], 2);
            $term['paid_amount'] = round($paidTotal, 2);
            $term['balance_amount'] = round(max($payable - $paidTotal, 0), 2);
            $term['winner_term_no'] = $winnerTerm;
            $term['is_customer_winner'] = ((int)$term['winner_customer_id'] === $customerId) ? 1 : 0;
            $term['customer_has_won'] = $winnerTerm > 0 ? 1 : 0;
            $rows[] = $term;
        }
        return $rows;
    }
}

if (!function_exists('pce_scheme_customer_summary')) {
    function pce_scheme_customer_summary(PDO $pdo, int $businessId, int $branchId, int $customerId, int $schemeId): array
    {
        $scheme = pce_scheme($pdo, $businessId, $branchId, $schemeId);
        $rows = pce_customer_term_rows($pdo, $businessId, $branchId, $customerId, $schemeId);
        $payable = 0.0;
        $paid = 0.0;
        $balance = 0.0;
        foreach ($rows as $row) {
            $payable += (float)$row['customer_payable_amount'];
            $paid += (float)$row['paid_amount'];
            $balance += (float)$row['balance_amount'];
        }
        $advance = pce_available_advance($pdo, $businessId, $branchId, $customerId, $schemeId);
        $netBalance = max($balance - $advance, 0);
        $winnerTerm = pce_customer_winner_term($pdo, $businessId, $branchId, $schemeId, $customerId);
        $completedTerms = count($rows);

        return array(
            'scheme' => $scheme,
            'completed_terms' => $completedTerms,
            'payable_amount' => round($payable, 2),
            'paid_amount' => round($paid, 2),
            'balance_amount' => round($balance, 2),
            'available_advance' => round($advance, 2),
            'net_balance' => round($netBalance, 2),
            'winner_term_no' => $winnerTerm,
            /* scheme_taken = any bidding exists in the scheme */
            'scheme_taken' => $completedTerms > 0 ? 1 : 0,
            /* customer_taken = this particular customer has won a bidding */
            'customer_taken' => $winnerTerm > 0 ? 1 : 0,
            /* backward-compatible key; now means scheme is collectible/taken */
            'taken' => $completedTerms > 0 ? 1 : 0
        );
    }
}

if (!function_exists('pce_customer_schemes')) {
    function pce_customer_schemes(PDO $pdo, int $businessId, int $branchId, int $customerId): array
    {
        $stmt = $pdo->prepare("\n            SELECT DISTINCT s.id\n            FROM tbl_scheme_customer_bookings b\n            INNER JOIN chit_schemes s\n              ON s.id=b.scheme_id AND s.business_id=b.business_id AND s.branch_id=b.branch_id\n            WHERE b.business_id=? AND b.branch_id=? AND b.customer_id=?\n              AND LOWER(TRIM(CAST(b.booking_status AS CHAR)))='confirmed'\n              AND b.deleted_at IS NULL AND s.deleted_at IS NULL\n              AND " . pce_active_sql('s.status') . "\n              AND EXISTS (\n                  SELECT 1 FROM scheme_biddings sb\n                  WHERE sb.business_id=s.business_id AND sb.branch_id=s.branch_id\n                    AND sb.scheme_id=s.id AND sb.deleted_at IS NULL\n              )\n            ORDER BY s.id\n        ");
        $stmt->execute(array($businessId, $branchId, $customerId));
        $result = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $summary = pce_scheme_customer_summary($pdo, $businessId, $branchId, $customerId, (int)$row['id']);
            if ($summary['scheme']) {
                $result[] = $summary;
            }
        }
        return $result;
    }
}

if (!function_exists('pce_customer_collectible_summary')) {
    function pce_customer_collectible_summary(PDO $pdo, int $businessId, int $branchId, int $customerId): array
    {
        $net = 0.0;
        $gross = 0.0;
        $advance = 0.0;
        $completedTerms = 0;
        $schemeCount = 0;

        foreach (pce_customer_schemes($pdo, $businessId, $branchId, $customerId) as $summary) {
            if (empty($summary['scheme']) || (int)($summary['completed_terms'] ?? 0) <= 0) {
                continue;
            }
            $schemeCount++;
            $completedTerms += (int)$summary['completed_terms'];
            $net += (float)$summary['net_balance'];
            $gross += (float)$summary['balance_amount'];
            $advance += (float)$summary['available_advance'];
        }

        return array(
            'balance_amount' => round(max($net, 0), 2),
            'gross_balance' => round(max($gross, 0), 2),
            'advance_amount' => round(max($advance, 0), 2),
            'completed_terms' => $completedTerms,
            'collectible_schemes' => $schemeCount
        );
    }
}

if (!function_exists('pce_payment_customers')) {
    function pce_payment_customers(PDO $pdo, int $businessId, int $branchId, string $search = ''): array
    {
        $where = array(
            'b.business_id=?',
            'b.branch_id=?',
            "LOWER(TRIM(CAST(b.booking_status AS CHAR)))='confirmed'",
            'b.deleted_at IS NULL',
            'c.deleted_at IS NULL',
            's.deleted_at IS NULL',
            pce_active_sql('c.status'),
            pce_active_sql('s.status'),
            'EXISTS (SELECT 1 FROM scheme_biddings sb WHERE sb.business_id=b.business_id AND sb.branch_id=b.branch_id AND sb.scheme_id=b.scheme_id AND sb.deleted_at IS NULL)'
        );
        $params = array($businessId, $branchId);
        if ($search !== '') {
            $where[] = '(c.name LIKE ? OR c.customer_code LIKE ? OR c.phone LIKE ? OR c.phone2 LIKE ? OR c.mobile LIKE ? OR c.whatsapp LIKE ?)';
            $like = '%' . $search . '%';
            for ($i = 0; $i < 6; $i++) {
                $params[] = $like;
            }
        }

        $stmt = $pdo->prepare("\n            SELECT DISTINCT c.id,c.customer_code,c.name,c.phone,c.phone2,c.mobile,c.whatsapp,c.city\n            FROM tbl_scheme_customer_bookings b\n            INNER JOIN customers c ON c.id=b.customer_id AND c.business_id=b.business_id AND c.branch_id=b.branch_id\n            INNER JOIN chit_schemes s ON s.id=b.scheme_id AND s.business_id=b.business_id AND s.branch_id=b.branch_id\n            WHERE " . implode(' AND ', $where) . "\n            ORDER BY c.name ASC,c.id ASC\n        ");
        $stmt->execute($params);
        $customers = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $customer) {
            $summary = pce_customer_collectible_summary(
                $pdo,
                $businessId,
                $branchId,
                (int)$customer['id']
            );
            $customer['balance_amount'] = (float)$summary['balance_amount'];
            $customer['gross_balance'] = (float)$summary['gross_balance'];
            $customer['advance_amount'] = (float)$summary['advance_amount'];
            $customer['completed_terms'] = (int)$summary['completed_terms'];
            $customer['collectible_schemes'] = (int)$summary['collectible_schemes'];
            $customers[] = $customer;
        }
        return $customers;
    }
}

if (!function_exists('pce_snapshot')) {
    function pce_snapshot(
        PDO $pdo,
        int $businessId,
        int $branchId,
        int $customerId,
        int $schemeId,
        int $termId,
        bool $useAdvance = true
    ): array {
        $customer = pce_customer($pdo, $businessId, $branchId, $customerId);
        $scheme = pce_scheme($pdo, $businessId, $branchId, $schemeId);
        $booking = pce_confirmed_booking($pdo, $businessId, $branchId, $customerId, $schemeId);
        if (!$customer || !$scheme || !$booking) {
            throw new RuntimeException('The selected customer is not confirmed in this scheme.');
        }

        $rows = pce_customer_term_rows($pdo, $businessId, $branchId, $customerId, $schemeId);
        $selected = null;
        $previousDue = 0.0;
        foreach ($rows as $row) {
            if ((int)$row['term_id'] === $termId) {
                $selected = $row;
                break;
            }
        }
        if (!$selected) {
            throw new RuntimeException('This term is not yet available for collection. Complete bidding for the term first.');
        }

        foreach ($rows as $row) {
            if ((int)$row['term_no'] < (int)$selected['term_no']) {
                $previousDue += (float)$row['balance_amount'];
            }
        }

        $currentBalance = max((float)$selected['balance_amount'], 0);

        /*
         * Legacy collection behavior is selected-term strict: previous unpaid
         * terms are shown separately, but this transaction never silently moves
         * the collector's cash to another term. Advance is also applied only to
         * the selected term.
         */
        $totalDue = $currentBalance;
        $availableAdvance = pce_available_advance($pdo, $businessId, $branchId, $customerId, $schemeId);
        $advanceToApply = $useAdvance ? min($availableAdvance, $currentBalance) : 0.0;
        $finalPayable = max($currentBalance - $advanceToApply, 0);

        $selected['customer_id'] = $customerId;
        $selected['scheme_id'] = $schemeId;
        $selected['customer_name'] = $customer['name'];
        $selected['customer_code'] = $customer['customer_code'];
        $selected['customer_mobile'] = $customer['customer_mobile'];
        $selected['scheme_name'] = $scheme['scheme_name'];
        $selected['scheme_code'] = $scheme['scheme_code'];
        $selected['scheme_amount'] = (float)$scheme['scheme_amount'];
        $selected['member_limit'] = (int)$scheme['member_limit'];
        $selected['scheme_mode'] = $scheme['scheme_mode'];
        $selected['due_frequency'] = $scheme['due_frequency'];

        return array(
            'term' => $selected,
            'scheduled_amount' => round((float)$selected['customer_payable_amount'], 2),
            'cash_paid' => round((float)$selected['cash_paid'], 2),
            'advance_already_applied' => round((float)$selected['advance_applied'], 2),
            'already_paid' => round((float)$selected['paid_amount'], 2),
            'current_balance' => round($currentBalance, 2),
            'previous_due_amount' => round($previousDue, 2),
            'total_due_before_advance' => round($totalDue, 2),
            'available_advance' => round($availableAdvance, 2),
            'advance_to_apply' => round($advanceToApply, 2),
            'final_payable' => round($finalPayable, 2),
            'month_complete' => $currentBalance <= 0.009 ? 1 : 0,
            'scheme_summary' => pce_scheme_customer_summary($pdo, $businessId, $branchId, $customerId, $schemeId)
        );
    }
}

if (!function_exists('pce_pending_terms_up_to')) {
    function pce_pending_terms_up_to(PDO $pdo, int $businessId, int $branchId, int $customerId, int $schemeId, int $selectedTermId): array
    {
        $rows = pce_customer_term_rows($pdo, $businessId, $branchId, $customerId, $schemeId);
        $selectedNo = 0;
        foreach ($rows as $row) {
            if ((int)$row['term_id'] === $selectedTermId) {
                $selectedNo = (int)$row['term_no'];
                break;
            }
        }
        if ($selectedNo <= 0) {
            throw new RuntimeException('Selected bidding term is invalid.');
        }
        $pending = array();
        foreach ($rows as $row) {
            if ((int)$row['term_no'] <= $selectedNo && (float)$row['balance_amount'] > 0.009) {
                $pending[] = $row;
            }
        }
        return $pending;
    }
}

if (!function_exists('pce_insert_payment')) {
    function pce_insert_payment(PDO $pdo, array $values): int
    {
        $available = pce_columns($pdo, 'tbl_scheme_payments');
        $columns = array();
        $params = array();
        foreach ($values as $column => $value) {
            if (isset($available[$column])) {
                $columns[] = '`' . str_replace('`', '``', $column) . '`';
                $params[] = $value;
            }
        }
        if (!$columns) {
            throw new RuntimeException('Payment table columns are unavailable.');
        }
        $sql = 'INSERT INTO tbl_scheme_payments (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$pdo->lastInsertId();
    }
}

if (!function_exists('pce_transaction_ref')) {
    function pce_transaction_ref(int $businessId, int $branchId): string
    {
        return 'COL-' . $businessId . '-' . $branchId . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}

if (!function_exists('pce_receipt_no')) {
    function pce_receipt_no(): string
    {
        return 'CHIT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}

if (!function_exists('pce_store_proof')) {
    function pce_store_proof(int $businessId, int $branchId): string
    {
        if (empty($_FILES['payment_proof']) || !is_array($_FILES['payment_proof']) || (int)$_FILES['payment_proof']['error'] === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        $file = $_FILES['payment_proof'];
        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Payment proof upload failed.');
        }
        if ((int)$file['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException('Payment proof must not exceed 5 MB.');
        }
        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, array('jpg','jpeg','png','webp','pdf'), true)) {
            throw new RuntimeException('Payment proof supports JPG, PNG, WEBP and PDF only.');
        }
        $relative = 'uploads/payment-proofs/' . $businessId . '/' . $branchId;
        $absolute = dirname(__DIR__) . '/' . $relative;
        if (!is_dir($absolute) && !mkdir($absolute, 0775, true) && !is_dir($absolute)) {
            throw new RuntimeException('Unable to create payment proof directory.');
        }
        $filename = 'payment_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $extension;
        if (!move_uploaded_file((string)$file['tmp_name'], $absolute . '/' . $filename)) {
            throw new RuntimeException('Unable to save payment proof.');
        }
        return $relative . '/' . $filename;
    }
}

if (!function_exists('pce_payment_methods')) {
    function pce_payment_methods(PDO $pdo, int $businessId, int $branchId): array
    {
        if (!pce_table_exists($pdo, 'payment_methods')) {
            return array(
                array('id'=>0,'payment_name'=>'Cash','payment_code'=>'CASH','payment_type'=>'Cash','icon'=>'bi-cash-stack','description'=>'Cash collection','is_default'=>1),
                array('id'=>-2,'payment_name'=>'UPI','payment_code'=>'UPI','payment_type'=>'UPI','icon'=>'bi-phone','description'=>'UPI collection','is_default'=>0),
                array('id'=>-3,'payment_name'=>'Bank Transfer','payment_code'=>'BANK','payment_type'=>'Bank','icon'=>'bi-bank','description'=>'Bank transfer','is_default'=>0)
            );
        }
        $stmt = $pdo->prepare("\n            SELECT id,payment_name,payment_code,payment_type,icon,description,is_default\n            FROM payment_methods\n            WHERE business_id=? AND branch_id=? AND deleted_at IS NULL AND " . pce_active_sql('status') . "\n            ORDER BY is_default DESC,sort_order ASC,payment_name ASC\n        ");
        $stmt->execute(array($businessId, $branchId));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            return $rows;
        }
        return array(array('id'=>0,'payment_name'=>'Cash','payment_code'=>'CASH','payment_type'=>'Cash','icon'=>'bi-cash-stack','description'=>'Cash collection','is_default'=>1));
    }
}

if (!function_exists('pce_resolve_payment_method')) {
    function pce_resolve_payment_method(PDO $pdo, int $businessId, int $branchId, int $methodId): array
    {
        foreach (pce_payment_methods($pdo, $businessId, $branchId) as $method) {
            if ((int)$method['id'] === $methodId) {
                return $method;
            }
        }
        throw new RuntimeException('Selected payment method is invalid.');
    }
}

if (!function_exists('pce_payment_history')) {
    function pce_payment_history(PDO $pdo, int $businessId, int $branchId, int $customerId, int $schemeId, int $termId = 0): array
    {
        $where = array('p.business_id=?','p.branch_id=?','p.customer_id=?','p.tbl_scheme_id=?',pce_payment_active_sql('p'));
        $params = array($businessId,$branchId,$customerId,$schemeId);
        if ($termId > 0) {
            $termStmt = $pdo->prepare('SELECT term_no FROM chit_scheme_terms WHERE id=? AND business_id=? AND branch_id=? AND scheme_id=? LIMIT 1');
            $termStmt->execute(array($termId,$businessId,$branchId,$schemeId));
            $termNo = (int)$termStmt->fetchColumn();
            $where[] = '(p.scheme_id=? OR p.fixed_month_id=? OR p.fixed_month_order=?)';
            $params[] = $termId;
            $params[] = $termId;
            $params[] = $termNo;
        }
        $stmt = $pdo->prepare("\n            SELECT p.*, COALESCE(t.term_no,p.fixed_month_order,0) AS resolved_term_no,\n                   COALESCE(t.term_date,p.date) AS resolved_term_date\n            FROM tbl_scheme_payments p\n            LEFT JOIN chit_scheme_terms t\n              ON t.id=p.scheme_id AND t.business_id=p.business_id AND t.branch_id=p.branch_id AND t.scheme_id=p.tbl_scheme_id\n            WHERE " . implode(' AND ', $where) . "\n            ORDER BY p.collection_time DESC,p.id DESC\n            LIMIT 300\n        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('pce_internal_score')) {
    function pce_internal_score(array $termRows): array
    {
        $payable = 0.0;
        $paid = 0.0;
        $completed = 0;
        foreach ($termRows as $row) {
            $payable += (float)$row['customer_payable_amount'];
            $paid += min((float)$row['paid_amount'], (float)$row['customer_payable_amount']);
            if ((float)$row['balance_amount'] <= 0.009) {
                $completed++;
            }
        }
        $count = count($termRows);
        $ratio = $payable > 0 ? min(1, $paid / $payable) : 0;
        $completion = $count > 0 ? $completed / $count : 0;
        $score = (int)round(($ratio * 70) + ($completion * 30));
        $level = $score >= 85 ? 'Excellent' : ($score >= 70 ? 'Good' : ($score >= 50 ? 'Average' : 'Needs Attention'));
        return array('score'=>$score,'level'=>$level,'paid_ratio'=>round($ratio*100,2),'completed_terms'=>$completed,'total_terms'=>$count);
    }
}

if (!function_exists('pce_audit')) {
    function pce_audit(PDO $pdo, string $action, int $entityId, string $description, array $data = array()): void
    {
        if (function_exists('business_log_activity')) {
            try {
                business_log_activity($pdo, 'Collections', ucfirst($action), $description, $entityId);
            } catch (Throwable $exception) {
            }
        }
        if (function_exists('audit_log_write')) {
            try {
                audit_log_write($pdo, array(
                    'action'=>$action,
                    'module'=>'collections',
                    'entity_type'=>'scheme_payment',
                    'entity_id'=>$entityId,
                    'description'=>$description,
                    'new_values'=>$data
                ));
            } catch (Throwable $exception) {
            }
        }
    }
}
