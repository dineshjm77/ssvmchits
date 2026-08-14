<?php
/*
 * Reuse the SSVM project's existing PDO connection.
 * This module must not create a second database connection.
 */
$adminRoot = dirname(__DIR__);
$authFile = $adminRoot . '/includes/business-auth.php';
$permissionFile = $adminRoot . '/includes/business-permission.php';

if (!isset($pdo) || !($pdo instanceof PDO) || !function_exists('business_login_check')) {
    if (!is_file($authFile)) {
        http_response_code(500);
        exit('Business authentication file was not found.');
    }

    require_once $authFile;
}

if (is_file($permissionFile)) {
    require_once $permissionFile;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    exit('The project database connection is not available.');
}

business_login_check(true);

if (!function_exists('bidding_h')) {
    function bidding_h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('bidding_business_id')) {
    function bidding_business_id(): int
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('bidding_branch_id')) {
    function bidding_branch_id(): int
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

if (!function_exists('bidding_user_id')) {
    function bidding_user_id(): int
    {
        return function_exists('business_current_user_id')
            ? (int)business_current_user_id()
            : (int)($_SESSION['user_id'] ?? 0);
    }
}

if (!function_exists('bidding_require_permission')) {
    function bidding_require_permission(PDO $pdo, string $permission): void
    {
        if (function_exists('business_require_permission')) {
            business_require_permission($pdo, $permission);
            return;
        }

        if (function_exists('business_can') && !business_can($pdo, $permission)) {
            http_response_code(403);
            exit('You do not have permission to access this page.');
        }
    }
}

if (!function_exists('bidding_can')) {
    function bidding_can(PDO $pdo, string $permission): bool
    {
        return !function_exists('business_can') || business_can($pdo, $permission);
    }
}

if (!function_exists('bidding_redirect')) {
    function bidding_redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('bidding_flash')) {
    function bidding_flash(string $type, string $message): void
    {
        $_SESSION['bidding_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

if (!function_exists('bidding_get_flash')) {
    function bidding_get_flash(): ?array
    {
        $flash = $_SESSION['bidding_flash'] ?? null;
        unset($_SESSION['bidding_flash']);
        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists('bidding_table_exists')) {
    function bidding_table_exists(PDO $pdo, string $table): bool
    {
        try {
            $statement = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));
            return (bool)$statement->fetchColumn();
        } catch (Throwable $exception) {
            return false;
        }
    }
}

if (!function_exists('bidding_columns')) {
    function bidding_columns(PDO $pdo, string $table): array
    {
        try {
            $safeTable = str_replace('`', '``', $table);
            $rows = $pdo->query("SHOW COLUMNS FROM `{$safeTable}`")
                ->fetchAll(PDO::FETCH_ASSOC);
            $columns = [];
            foreach ($rows as $row) {
                $columns[(string)$row['Field']] = $row;
            }
            return $columns;
        } catch (Throwable $exception) {
            return [];
        }
    }
}

if (!function_exists('bidding_indexes')) {
    function bidding_indexes(PDO $pdo, string $table): array
    {
        try {
            $safeTable = str_replace('`', '``', $table);
            $rows = $pdo->query("SHOW INDEX FROM `{$safeTable}`")
                ->fetchAll(PDO::FETCH_ASSOC);
            $indexes = [];
            foreach ($rows as $row) {
                $indexes[(string)$row['Key_name']] = true;
            }
            return $indexes;
        } catch (Throwable $exception) {
            return [];
        }
    }
}

if (!function_exists('bidding_add_missing_columns')) {
    function bidding_add_missing_columns(PDO $pdo, string $table, array $definitions): void
    {
        $columns = bidding_columns($pdo, $table);
        foreach ($definitions as $column => $definition) {
            if (!isset($columns[$column])) {
                $safeColumn = str_replace('`', '``', $column);
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$safeColumn}` {$definition}");
            }
        }
    }
}

if (!function_exists('bidding_ensure_schema')) {
    function bidding_ensure_schema(PDO $pdo): void
    {
        $pdo->exec("\n            CREATE TABLE IF NOT EXISTS `scheme_biddings` (\n                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n                `business_id` BIGINT NOT NULL DEFAULT 0,\n                `branch_id` BIGINT NOT NULL DEFAULT 0,\n                `scheme_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,\n                `term_id` BIGINT UNSIGNED DEFAULT NULL,\n                `term_no` INT NOT NULL DEFAULT 1,\n                `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,\n                `bidding_date` DATE NOT NULL,\n                `scheme_mode` VARCHAR(20) NOT NULL DEFAULT 'dynamic',\n                `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,\n                `commission_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,\n                `total_dividend` DECIMAL(15,2) NOT NULL DEFAULT 0,\n                `settlement_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,\n                `subscriber_share` DECIMAL(15,2) NOT NULL DEFAULT 0,\n                `subscriber_dividend` DECIMAL(15,2) NOT NULL DEFAULT 0,\n                `no_bidding_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,\n                `bidding_paid_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,\n                `send_sms` TINYINT(1) NOT NULL DEFAULT 0,\n                `send_whatsapp` TINYINT(1) NOT NULL DEFAULT 0,\n                `notification_status` VARCHAR(60) NOT NULL DEFAULT 'Not Requested',\n                `notes` TEXT DEFAULT NULL,\n                `created_by` BIGINT DEFAULT NULL,\n                `updated_by` BIGINT DEFAULT NULL,\n                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,\n                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n                `deleted_at` DATETIME DEFAULT NULL,\n                PRIMARY KEY (`id`),\n                UNIQUE KEY `uq_scheme_bidding_term` (`business_id`,`branch_id`,`scheme_id`,`term_no`),\n                KEY `idx_scheme_biddings_scope` (`business_id`,`branch_id`,`scheme_id`),\n                KEY `idx_scheme_biddings_customer` (`customer_id`)\n            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci\n        ");

        bidding_add_missing_columns($pdo, 'scheme_biddings', [
            'business_id' => 'BIGINT NOT NULL DEFAULT 0',
            'branch_id' => 'BIGINT NOT NULL DEFAULT 0',
            'scheme_id' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'term_id' => 'BIGINT UNSIGNED DEFAULT NULL',
            'term_no' => 'INT NOT NULL DEFAULT 1',
            'customer_id' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'bidding_date' => 'DATE DEFAULT NULL',
            'scheme_mode' => "VARCHAR(20) NOT NULL DEFAULT 'dynamic'",
            'discount_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'commission_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'total_dividend' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'settlement_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'subscriber_share' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'subscriber_dividend' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'no_bidding_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'bidding_paid_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'send_sms' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'send_whatsapp' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'notification_status' => "VARCHAR(60) NOT NULL DEFAULT 'Not Requested'",
            'notes' => 'TEXT DEFAULT NULL',
            'created_by' => 'BIGINT DEFAULT NULL',
            'updated_by' => 'BIGINT DEFAULT NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
            'deleted_at' => 'DATETIME DEFAULT NULL',
        ]);

        $pdo->exec("\n            CREATE TABLE IF NOT EXISTS `scheme_bidding_notifications` (\n                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n                `business_id` BIGINT NOT NULL DEFAULT 0,\n                `branch_id` BIGINT NOT NULL DEFAULT 0,\n                `bidding_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,\n                `scheme_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,\n                `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,\n                `channel` VARCHAR(20) NOT NULL,\n                `template_key` VARCHAR(100) NOT NULL DEFAULT 'bidding_information',\n                `payload_json` LONGTEXT DEFAULT NULL,\n                `status` VARCHAR(40) NOT NULL DEFAULT 'Pending Configuration',\n                `error_message` TEXT DEFAULT NULL,\n                `created_by` BIGINT DEFAULT NULL,\n                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,\n                `sent_at` DATETIME DEFAULT NULL,\n                PRIMARY KEY (`id`),\n                KEY `idx_bidding_notification_scope` (`business_id`,`branch_id`,`bidding_id`),\n                KEY `idx_bidding_notification_status` (`status`,`channel`)\n            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci\n        ");

        bidding_add_missing_columns($pdo, 'scheme_bidding_notifications', [
            'business_id' => 'BIGINT NOT NULL DEFAULT 0',
            'branch_id' => 'BIGINT NOT NULL DEFAULT 0',
            'bidding_id' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'scheme_id' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'customer_id' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'channel' => 'VARCHAR(20) NOT NULL',
            'template_key' => "VARCHAR(100) NOT NULL DEFAULT 'bidding_information'",
            'payload_json' => 'LONGTEXT DEFAULT NULL',
            'status' => "VARCHAR(40) NOT NULL DEFAULT 'Pending Configuration'",
            'error_message' => 'TEXT DEFAULT NULL',
            'created_by' => 'BIGINT DEFAULT NULL',
            'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'sent_at' => 'DATETIME DEFAULT NULL',
        ]);
    }
}

if (!function_exists('bidding_sync_permissions')) {
    function bidding_sync_permissions(PDO $pdo): void
    {
        if (!bidding_table_exists($pdo, 'permissions')) {
            return;
        }

        $columns = bidding_columns($pdo, 'permissions');
        if (!isset($columns['permission_key'])) {
            return;
        }

        $permissions = [
            ['bidding.view', 'View Bidding', 'View schemes and bidding history.'],
            ['bidding.create', 'Create Bidding', 'Create bidding or settlement entries.'],
            ['bidding.delete', 'Delete Bidding', 'Delete bidding entries.'],
            ['bidding.notify', 'Bidding Notifications', 'Queue SMS and WhatsApp bidding messages.'],
        ];

        foreach ($permissions as $permission) {
            try {
                $check = $pdo->prepare('SELECT id FROM permissions WHERE permission_key = ? LIMIT 1');
                $check->execute([$permission[0]]);
                if ($check->fetchColumn()) {
                    continue;
                }

                $insertColumns = ['permission_key'];
                $insertValues = [$permission[0]];

                if (isset($columns['permission_name'])) {
                    $insertColumns[] = 'permission_name';
                    $insertValues[] = $permission[1];
                } elseif (isset($columns['name'])) {
                    $insertColumns[] = 'name';
                    $insertValues[] = $permission[1];
                }

                if (isset($columns['module'])) {
                    $insertColumns[] = 'module';
                    $insertValues[] = 'Bidding';
                }

                if (isset($columns['description'])) {
                    $insertColumns[] = 'description';
                    $insertValues[] = $permission[2];
                }

                if (isset($columns['status'])) {
                    $insertColumns[] = 'status';
                    $insertValues[] = 'Active';
                }

                $quoted = array_map(static function ($column) {
                    return '`' . str_replace('`', '``', $column) . '`';
                }, $insertColumns);

                $placeholders = implode(',', array_fill(0, count($insertValues), '?'));
                $insert = $pdo->prepare(
                    'INSERT INTO permissions (' . implode(',', $quoted) . ') VALUES (' . $placeholders . ')'
                );
                $insert->execute($insertValues);
            } catch (Throwable $exception) {
                // Permission syncing is optional and must not block the page.
            }
        }
    }
}

if (!function_exists('bidding_resolve_scheme_id')) {
    function bidding_resolve_scheme_id($value): int
    {
        $value = trim((string)$value);
        if ($value === '') {
            return 0;
        }

        if (ctype_digit($value)) {
            return (int)$value;
        }

        if (function_exists('id_decrypt')) {
            try {
                return (int)id_decrypt($value);
            } catch (Throwable $exception) {
                return 0;
            }
        }

        return 0;
    }
}

if (!function_exists('bidding_active_sql')) {
    function bidding_active_sql(string $column): string
    {
        return "LOWER(TRIM(CAST({$column} AS CHAR))) IN ('active','1','yes','enabled')";
    }
}

if (!function_exists('bidding_scheme')) {
    function bidding_scheme(PDO $pdo, int $schemeId): ?array
    {
        if ($schemeId <= 0 || !bidding_table_exists($pdo, 'chit_schemes')) {
            return null;
        }

        $columns = bidding_columns($pdo, 'chit_schemes');
        $where = [
            'id = ?',
            'business_id = ?',
            'branch_id = ?',
        ];

        if (isset($columns['deleted_at'])) {
            $where[] = 'deleted_at IS NULL';
        }

        $statement = $pdo->prepare(
            'SELECT * FROM chit_schemes WHERE ' . implode(' AND ', $where) . ' LIMIT 1'
        );
        $statement->execute([
            $schemeId,
            bidding_business_id(),
            bidding_branch_id(),
        ]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

if (!function_exists('bidding_terms')) {
    function bidding_terms(PDO $pdo, int $schemeId): array
    {
        if (!bidding_table_exists($pdo, 'chit_scheme_terms')) {
            return [];
        }

        $statement = $pdo->prepare("\n            SELECT *\n            FROM chit_scheme_terms\n            WHERE business_id = ?\n              AND branch_id = ?\n              AND scheme_id = ?\n            ORDER BY term_no ASC\n        ");
        $statement->execute([
            bidding_business_id(),
            bidding_branch_id(),
            $schemeId,
        ]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('bidding_next_term')) {
    function bidding_next_term(PDO $pdo, int $schemeId): ?array
    {
        if (!bidding_table_exists($pdo, 'chit_scheme_terms')) {
            return null;
        }

        $statement = $pdo->prepare("\n            SELECT t.*\n            FROM chit_scheme_terms t\n            LEFT JOIN scheme_biddings b\n              ON b.business_id = t.business_id\n             AND b.branch_id = t.branch_id\n             AND b.scheme_id = t.scheme_id\n             AND b.term_no = t.term_no\n             AND b.deleted_at IS NULL\n            WHERE t.business_id = ?\n              AND t.branch_id = ?\n              AND t.scheme_id = ?\n              AND b.id IS NULL\n            ORDER BY t.term_no ASC\n            LIMIT 1\n        ");
        $statement->execute([
            bidding_business_id(),
            bidding_branch_id(),
            $schemeId,
        ]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

if (!function_exists('bidding_customer_table')) {
    function bidding_customer_table(PDO $pdo): string
    {
        foreach (['customers', 'tbl_customer'] as $table) {
            if (bidding_table_exists($pdo, $table)) {
                return $table;
            }
        }
        return '';
    }
}

if (!function_exists('bidding_customer_column_map')) {
    function bidding_customer_column_map(PDO $pdo, string $table): array
    {
        $columns = bidding_columns($pdo, $table);
        return [
            'name' => isset($columns['name']) ? 'name' : (isset($columns['customer_name']) ? 'customer_name' : ''),
            'code' => isset($columns['customer_code']) ? 'customer_code' : (isset($columns['code']) ? 'code' : ''),
            'phone' => isset($columns['phone']) ? 'phone' : (isset($columns['mobile']) ? 'mobile' : ''),
            'whatsapp' => isset($columns['whatsapp']) ? 'whatsapp' : '',
            'city' => isset($columns['city']) ? 'city' : '',
            'state' => isset($columns['state']) ? 'state' : '',
            'business_id' => isset($columns['business_id']) ? 'business_id' : '',
            'branch_id' => isset($columns['branch_id']) ? 'branch_id' : '',
            'status' => isset($columns['status']) ? 'status' : '',
            'deleted_at' => isset($columns['deleted_at']) ? 'deleted_at' : '',
        ];
    }
}

if (!function_exists('bidding_confirmed_customers')) {
    function bidding_confirmed_customers(PDO $pdo, int $schemeId, bool $excludeWinners = false): array
    {
        if (!bidding_table_exists($pdo, 'tbl_scheme_customer_bookings')) {
            return [];
        }

        $customerTable = bidding_customer_table($pdo);
        if ($customerTable === '') {
            return [];
        }

        $bookingColumns = bidding_columns($pdo, 'tbl_scheme_customer_bookings');
        $map = bidding_customer_column_map($pdo, $customerTable);
        if ($map['name'] === '' || $map['phone'] === '') {
            return [];
        }

        $select = [
            'c.id AS customer_id',
            "c.`{$map['name']}` AS customer_name",
            "c.`{$map['phone']}` AS phone",
            $map['code'] !== '' ? "c.`{$map['code']}` AS customer_code" : "'' AS customer_code",
            $map['whatsapp'] !== '' ? "c.`{$map['whatsapp']}` AS whatsapp" : "'' AS whatsapp",
            $map['city'] !== '' ? "c.`{$map['city']}` AS city" : "'' AS city",
            $map['state'] !== '' ? "c.`{$map['state']}` AS state" : "'' AS state",
        ];

        $where = ['b.scheme_id = ?'];
        $params = [$schemeId];

        if (isset($bookingColumns['business_id'])) {
            $where[] = 'b.business_id = ?';
            $params[] = bidding_business_id();
        }
        if (isset($bookingColumns['branch_id'])) {
            $where[] = 'b.branch_id = ?';
            $params[] = bidding_branch_id();
        }
        if (isset($bookingColumns['booking_status'])) {
            $where[] = "LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'";
        }
        if ($map['business_id'] !== '') {
            $where[] = "c.`{$map['business_id']}` = ?";
            $params[] = bidding_business_id();
        }
        if ($map['branch_id'] !== '') {
            $where[] = "c.`{$map['branch_id']}` = ?";
            $params[] = bidding_branch_id();
        }
        if ($map['status'] !== '') {
            $where[] = bidding_active_sql("c.`{$map['status']}`");
        }
        if ($map['deleted_at'] !== '') {
            $where[] = "c.`{$map['deleted_at']}` IS NULL";
        }
        if ($excludeWinners) {
            $where[] = "NOT EXISTS (\n                SELECT 1\n                FROM scheme_biddings sb\n                WHERE sb.business_id = ?\n                  AND sb.branch_id = ?\n                  AND sb.scheme_id = b.scheme_id\n                  AND sb.customer_id = b.customer_id\n                  AND sb.deleted_at IS NULL\n            )";
            $params[] = bidding_business_id();
            $params[] = bidding_branch_id();
        }

        $sql = "\n            SELECT DISTINCT " . implode(', ', $select) . "\n            FROM tbl_scheme_customer_bookings b\n            INNER JOIN `{$customerTable}` c ON c.id = b.customer_id\n            WHERE " . implode(' AND ', $where) . "\n            ORDER BY c.`{$map['name']}` ASC\n        ";

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('bidding_history')) {
    function bidding_history(PDO $pdo, int $schemeId): array
    {
        $customerTable = bidding_customer_table($pdo);
        if ($customerTable === '') {
            return [];
        }

        $map = bidding_customer_column_map($pdo, $customerTable);
        if ($map['name'] === '') {
            return [];
        }

        $selectCode = $map['code'] !== '' ? "c.`{$map['code']}` AS customer_code" : "'' AS customer_code";
        $selectPhone = $map['phone'] !== '' ? "c.`{$map['phone']}` AS phone" : "'' AS phone";

        $statement = $pdo->prepare("\n            SELECT\n                b.*,\n                c.`{$map['name']}` AS customer_name,\n                {$selectCode},\n                {$selectPhone},\n                t.term_date AS scheduled_term_date\n            FROM scheme_biddings b\n            INNER JOIN `{$customerTable}` c ON c.id = b.customer_id\n            LEFT JOIN chit_scheme_terms t\n              ON t.id = b.term_id\n             AND t.business_id = b.business_id\n             AND t.branch_id = b.branch_id\n            WHERE b.business_id = ?\n              AND b.branch_id = ?\n              AND b.scheme_id = ?\n              AND b.deleted_at IS NULL\n            ORDER BY b.term_no ASC, b.id ASC\n        ");
        $statement->execute([
            bidding_business_id(),
            bidding_branch_id(),
            $schemeId,
        ]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('bidding_money')) {
    function bidding_money($value): string
    {
        return number_format((float)$value, 2);
    }
}

if (!function_exists('bidding_date')) {
    function bidding_date($value): string
    {
        $timestamp = $value ? strtotime((string)$value) : false;
        return $timestamp ? date('d M Y', $timestamp) : '—';
    }
}

if (!function_exists('bidding_csrf_token')) {
    function bidding_csrf_token(): string
    {
        if (function_exists('business_csrf_token')) {
            return (string)business_csrf_token();
        }

        if (empty($_SESSION['bidding_csrf_token'])) {
            $_SESSION['bidding_csrf_token'] = bin2hex(random_bytes(24));
        }
        return (string)$_SESSION['bidding_csrf_token'];
    }
}

if (!function_exists('bidding_verify_csrf')) {
    function bidding_verify_csrf(): void
    {
        if (function_exists('business_verify_csrf')) {
            business_verify_csrf();
            return;
        }

        $token = (string)($_POST['csrf_token'] ?? '');
        if (!hash_equals((string)($_SESSION['bidding_csrf_token'] ?? ''), $token)) {
            throw new RuntimeException('Invalid security token. Refresh and try again.');
        }
    }
}

if (!function_exists('bidding_log')) {
    function bidding_log(PDO $pdo, string $action, string $message, int $recordId = 0): void
    {
        if (function_exists('business_log_activity')) {
            try {
                business_log_activity($pdo, 'Bidding', $action, $message, $recordId);
            } catch (Throwable $exception) {
                // Activity logging must not block the workflow.
            }
        }
    }
}

if (!function_exists('bidding_queue_notifications')) {
    function bidding_queue_notifications(PDO $pdo, int $biddingId, array $scheme, array $bidding, array $channels): int
    {
        if (!$channels) {
            return 0;
        }

        $customers = bidding_confirmed_customers($pdo, (int)$scheme['id'], false);
        if (!$customers) {
            return 0;
        }

        $insert = $pdo->prepare("\n            INSERT INTO scheme_bidding_notifications\n            (\n                business_id, branch_id, bidding_id, scheme_id, customer_id,\n                channel, template_key, payload_json, status, created_by, created_at\n            )\n            VALUES (?, ?, ?, ?, ?, ?, 'bidding_information', ?, 'Pending Configuration', ?, NOW())\n        ");

        $queued = 0;
        foreach ($customers as $customer) {
            $payload = [
                'customer_name' => $customer['customer_name'],
                'customer_code' => $customer['customer_code'],
                'phone' => $customer['phone'],
                'whatsapp' => $customer['whatsapp'],
                'scheme_name' => $scheme['scheme_name'],
                'scheme_code' => $scheme['scheme_code'] ?? '',
                'scheme_amount' => (float)$scheme['scheme_amount'],
                'term_no' => (int)$bidding['term_no'],
                'bidding_date' => $bidding['bidding_date'],
                'winner_customer_id' => (int)$bidding['customer_id'],
                'settlement_amount' => (float)$bidding['settlement_amount'],
                'subscriber_share' => (float)$bidding['subscriber_share'],
                'subscriber_dividend' => (float)$bidding['subscriber_dividend'],
            ];

            foreach ($channels as $channel) {
                $insert->execute([
                    bidding_business_id(),
                    bidding_branch_id(),
                    $biddingId,
                    (int)$scheme['id'],
                    (int)$customer['customer_id'],
                    $channel,
                    json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    bidding_user_id() ?: null,
                ]);
                $queued++;
            }
        }

        return $queued;
    }
}

try {
    bidding_ensure_schema($pdo);
    bidding_sync_permissions($pdo);
} catch (Throwable $exception) {
    die('Bidding module setup failed: ' . bidding_h($exception->getMessage()));
}

$biddingFlash = bidding_get_flash();
$biddingCsrfToken = bidding_csrf_token();
