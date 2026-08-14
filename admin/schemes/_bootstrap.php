<?php
require_once __DIR__ . '/../includes/business-auth.php';
require_once __DIR__ . '/../includes/business-permission.php';

business_login_check(true);

function scheme_escape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function scheme_redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function scheme_flash(string $type, string $message): void
{
    $_SESSION['scheme_flash'] = ['type' => $type, 'message' => $message];
}

function scheme_get_flash(): ?array
{
    $flash = $_SESSION['scheme_flash'] ?? null;
    unset($_SESSION['scheme_flash']);
    return is_array($flash) ? $flash : null;
}

function scheme_columns(PDO $pdo, string $table): array
{
    try {
        $safe = str_replace('`', '``', $table);
        $rows = $pdo->query("SHOW COLUMNS FROM `{$safe}`")->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $row) {
            $out[(string)$row['Field']] = $row;
        }
        return $out;
    } catch (Throwable $e) {
        return [];
    }
}

function scheme_indexes(PDO $pdo, string $table): array
{
    try {
        $safe = str_replace('`', '``', $table);
        $rows = $pdo->query("SHOW INDEX FROM `{$safe}`")->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $row) {
            $out[(string)$row['Key_name']] = true;
        }
        return $out;
    } catch (Throwable $e) {
        return [];
    }
}

function scheme_ensure_schema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS `chit_schemes` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `business_id` BIGINT NOT NULL DEFAULT 0,
        `branch_id` BIGINT NOT NULL DEFAULT 0,
        `scheme_code` VARCHAR(60) DEFAULT NULL,
        `scheme_name` VARCHAR(180) NOT NULL DEFAULT '',
        `scheme_mode` VARCHAR(20) NOT NULL DEFAULT 'dynamic',
        `scheme_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `member_limit` INT NOT NULL DEFAULT 1,
        `duration_months` INT NOT NULL DEFAULT 1,
        `duration_weeks` INT NOT NULL DEFAULT 0,
        `start_date` DATE DEFAULT NULL,
        `end_date` DATE DEFAULT NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $schemeColumns = [
        'business_id' => 'BIGINT NOT NULL DEFAULT 0',
        'branch_id' => 'BIGINT NOT NULL DEFAULT 0',
        'scheme_code' => 'VARCHAR(60) DEFAULT NULL',
        'scheme_name' => "VARCHAR(180) NOT NULL DEFAULT ''",
        'scheme_mode' => "VARCHAR(20) NOT NULL DEFAULT 'dynamic'",
        'scheme_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
        'member_limit' => 'INT NOT NULL DEFAULT 1',
        'duration_months' => 'INT NOT NULL DEFAULT 1',
        'duration_weeks' => 'INT NOT NULL DEFAULT 0',
        'start_date' => 'DATE DEFAULT NULL',
        'end_date' => 'DATE DEFAULT NULL',
        'due_frequency' => "VARCHAR(30) NOT NULL DEFAULT 'Monthly'",
        'daily_due_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
        'weekly_due_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
        'commission_percentage' => 'DECIMAL(8,3) NOT NULL DEFAULT 0',
        'commission_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
        'interest_percentage' => 'DECIMAL(8,3) NOT NULL DEFAULT 0',
        'per_term_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
        'after_bidding_amount' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
        'status' => "VARCHAR(20) NOT NULL DEFAULT 'Active'",
        'notes' => 'TEXT DEFAULT NULL',
        'created_by' => 'BIGINT DEFAULT NULL',
        'updated_by' => 'BIGINT DEFAULT NULL',
        'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        'deleted_at' => 'DATETIME DEFAULT NULL'
    ];

    $existing = scheme_columns($pdo, 'chit_schemes');
    foreach ($schemeColumns as $column => $definition) {
        if (!isset($existing[$column])) {
            $safeColumn = str_replace('`', '``', $column);
            $pdo->exec("ALTER TABLE `chit_schemes` ADD COLUMN `{$safeColumn}` {$definition}");
        }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS `chit_scheme_terms` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `business_id` BIGINT NOT NULL,
        `branch_id` BIGINT NOT NULL,
        `scheme_id` BIGINT UNSIGNED NOT NULL,
        `term_no` INT NOT NULL,
        `term_date` DATE NOT NULL,
        `payable_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `payout_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_chit_scheme_term` (`scheme_id`,`term_no`),
        KEY `idx_chit_scheme_term_scope` (`business_id`,`branch_id`,`scheme_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    try {
        $pdo->exec("UPDATE `chit_schemes`
            SET `duration_weeks` = `duration_months`,
                `duration_months` = 0
            WHERE `due_frequency` = 'Weekly'
              AND (`duration_weeks` IS NULL OR `duration_weeks` = 0)
              AND `duration_months` > 0");
    } catch (Throwable $e) {
        // Existing rows remain usable even if the normalization cannot run.
    }

    $schemeIndexes = scheme_indexes($pdo, 'chit_schemes');
    if (!isset($schemeIndexes['idx_chit_schemes_scope'])) {
        try {
            $pdo->exec("ALTER TABLE `chit_schemes` ADD INDEX `idx_chit_schemes_scope` (`business_id`,`branch_id`,`status`)");
        } catch (Throwable $e) {
        }
    }
}

function scheme_sync_permissions(PDO $pdo): void
{
    if (!empty($_SESSION['scheme_permissions_synced_v2'])) {
        return;
    }

    $items = [
        ['schemes.view', 'View schemes', 'View fixed and dynamic chit schemes.'],
        ['schemes.create', 'Create schemes', 'Create fixed and dynamic chit schemes.'],
        ['schemes.edit', 'Edit schemes', 'Update scheme details and term schedules.'],
        ['schemes.status', 'Activate or deactivate schemes', 'Change scheme status.'],
        ['schemes.assign_customers', 'Add customers to schemes', 'Search and confirm customers into a chit scheme.'],
        ['schemes.remove_customers', 'Remove customers from schemes', 'Cancel a confirmed customer assignment from a chit scheme.']
    ];

    try {
        $columns = scheme_columns($pdo, 'permissions');
        if (!$columns || !isset($columns['permission_key'])) {
            $_SESSION['scheme_permissions_synced_v2'] = true;
            return;
        }

        foreach ($items as $item) {
            $check = $pdo->prepare('SELECT id FROM permissions WHERE permission_key=? LIMIT 1');
            $check->execute([$item[0]]);
            if ($check->fetchColumn()) {
                continue;
            }

            $insertColumns = ['permission_key'];
            $insertValues = [$item[0]];

            if (isset($columns['permission_name'])) {
                $insertColumns[] = 'permission_name';
                $insertValues[] = $item[1];
            } elseif (isset($columns['name'])) {
                $insertColumns[] = 'name';
                $insertValues[] = $item[1];
            }

            if (isset($columns['module'])) {
                $insertColumns[] = 'module';
                $insertValues[] = 'Schemes';
            }
            if (isset($columns['description'])) {
                $insertColumns[] = 'description';
                $insertValues[] = $item[2];
            }
            if (isset($columns['status'])) {
                $insertColumns[] = 'status';
                $insertValues[] = 'Active';
            }

            $quoted = array_map(static function ($column) {
                return '`' . str_replace('`', '``', $column) . '`';
            }, $insertColumns);
            $placeholders = implode(',', array_fill(0, count($insertColumns), '?'));
            $insert = $pdo->prepare('INSERT INTO permissions (' . implode(',', $quoted) . ") VALUES ({$placeholders})");
            $insert->execute($insertValues);
        }
    } catch (Throwable $e) {
    }

    $_SESSION['scheme_permissions_synced_v2'] = true;
}

if (!function_exists('scheme_can')) {
    function scheme_can(PDO $pdo, string $permission): bool
    {
        // Business administrators always have full module access.
        if (!empty($_SESSION['business_is_admin'])) {
            return true;
        }

        if (!function_exists('business_can')) {
            return false;
        }

        try {
            // Current Business Permission helper signature.
            return (bool)business_can($pdo, $permission);
        } catch (ArgumentCountError $exception) {
            // Compatibility with older helper versions that accepted only
            // the permission key.
            return (bool)business_can($permission);
        }
    }
}

if (!function_exists('scheme_require_permission')) {
    function scheme_require_permission(PDO $pdo, string $permission): void
    {
        if (scheme_can($pdo, $permission)) {
            return;
        }

        http_response_code(403);

        $safePermission = htmlspecialchars(
            $permission,
            ENT_QUOTES,
            'UTF-8'
        );

        die(
            '<div style="max-width:620px;margin:70px auto;padding:24px;' .
            'font-family:Arial,sans-serif;border:1px solid #f1b7b7;' .
            'border-radius:12px;background:#fff7f7;color:#9f1d1d">' .
            '<h2 style="margin:0 0 10px;font-size:20px">Access denied</h2>' .
            '<p style="margin:0;line-height:1.6">Your assigned role does not have ' .
            'the required permission: <strong>' . $safePermission . '</strong>.</p>' .
            '</div>'
        );
    }
}

function scheme_number($value): float
{
    $value = str_replace([',', '₹', ' '], '', (string)$value);
    return is_numeric($value) ? (float)$value : 0.0;
}

function scheme_mode($value): string
{
    return (string)$value === 'fixed' ? 'fixed' : 'dynamic';
}

function scheme_status_is_active($value): bool
{
    if (is_bool($value)) {
        return $value;
    }

    if (is_int($value) || is_float($value)) {
        return (int)$value === 1;
    }

    $normalized = strtolower(trim((string)$value));

    return in_array(
        $normalized,
        ['active', '1', 'yes', 'enabled', 'enable', 'true'],
        true
    );
}

function scheme_status($value): string
{
    return scheme_status_is_active($value) ? 'Active' : 'Inactive';
}

function scheme_status_db_value(PDO $pdo, string $requestedStatus)
{
    $isActive = scheme_status_is_active($requestedStatus);
    $columns = scheme_columns($pdo, 'chit_schemes');
    $type = strtolower((string)($columns['status']['Type'] ?? 'varchar(20)'));

    if (preg_match('/^(tinyint|smallint|mediumint|int|bigint|bit|bool|boolean)/', $type)) {
        return $isActive ? 1 : 0;
    }

    if (preg_match('/^(enum|set)\((.*)\)$/i', $type, $matches)) {
        preg_match_all("/'((?:[^'\\]|\\.)*)'/", $matches[2], $values);
        $allowed = array_map(
            static fn($value) => stripcslashes($value),
            $values[1] ?? []
        );

        $candidates = $isActive
            ? ['Active', 'active', '1', 'Yes', 'yes', 'Enabled', 'enabled']
            : ['Inactive', 'inactive', 'In-Active', '0', 'No', 'no', 'Disabled', 'disabled'];

        foreach ($candidates as $candidate) {
            foreach ($allowed as $allowedValue) {
                if (strcasecmp($candidate, $allowedValue) === 0) {
                    return $allowedValue;
                }
            }
        }
    }

    return $isActive ? 'Active' : 'Inactive';
}

function scheme_status_active_condition(PDO $pdo, string $alias = 's'): string
{
    $columns = scheme_columns($pdo, 'chit_schemes');
    $type = strtolower((string)($columns['status']['Type'] ?? 'varchar(20)'));
    $safeAlias = preg_replace('/[^a-zA-Z0-9_]/', '', $alias) ?: 's';

    if (preg_match('/^(tinyint|smallint|mediumint|int|bigint|bit|bool|boolean)/', $type)) {
        return "COALESCE({$safeAlias}.`status`, 0) = 1";
    }

    return "LOWER(TRIM(CAST({$safeAlias}.`status` AS CHAR))) " .
        "IN ('active','1','yes','enabled','enable','true')";
}

function scheme_safe_month_date(string $startDate, int $offset): string
{
    $parts = explode('-', $startDate);

    if (count($parts) !== 3) {
        throw new RuntimeException('Invalid start date.');
    }

    $year = (int)$parts[0];
    $month = (int)$parts[1];
    $day = (int)$parts[2];
    $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
    $target = $first->modify(($offset >= 0 ? '+' : '') . $offset . ' month');
    $safeDay = min($day, (int)$target->format('t'));

    return sprintf(
        '%04d-%02d-%02d',
        (int)$target->format('Y'),
        (int)$target->format('m'),
        $safeDay
    );
}

function scheme_safe_week_date(string $startDate, int $offset): string
{
    $date = DateTimeImmutable::createFromFormat('Y-m-d', $startDate);

    if (!$date || $date->format('Y-m-d') !== $startDate) {
        throw new RuntimeException('Invalid start date.');
    }

    return $date->modify('+' . ($offset * 7) . ' days')->format('Y-m-d');
}

function scheme_schedule_date(
    string $startDate,
    int $offset,
    string $frequency
): string {
    return $frequency === 'Weekly'
        ? scheme_safe_week_date($startDate, $offset)
        : scheme_safe_month_date($startDate, $offset);
}

function scheme_term_count(array $scheme): int
{
    return ($scheme['due_frequency'] ?? 'Monthly') === 'Weekly'
        ? max(0, (int)($scheme['duration_weeks'] ?? 0))
        : max(0, (int)($scheme['duration_months'] ?? 0));
}

function scheme_duration_label(array $scheme): string
{
    $count = scheme_term_count($scheme);
    $weekly = ($scheme['due_frequency'] ?? 'Monthly') === 'Weekly';
    $unit = $weekly ? 'week' : 'month';

    return $count . ' ' . $unit . ($count === 1 ? '' : 's');
}

function scheme_generate_code(PDO $pdo): string
{
    $branchCode = (string)business_scalar(
        $pdo,
        'SELECT branch_code FROM branches WHERE business_id=? AND id=? LIMIT 1',
        [business_current_id(), business_current_branch_id()],
        'BR'
    );

    $branchCode = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $branchCode));
    if ($branchCode === '') {
        $branchCode = 'BR' . business_current_branch_id();
    }

    $next = (int)business_scalar(
        $pdo,
        'SELECT COALESCE(MAX(id),0)+1 FROM chit_schemes WHERE business_id=? AND branch_id=?',
        [business_current_id(), business_current_branch_id()],
        1
    );

    return 'SCH-' . $branchCode . '-' . str_pad((string)$next, 5, '0', STR_PAD_LEFT);
}

function scheme_find(PDO $pdo, int $schemeId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM chit_schemes WHERE id=? AND business_id=? AND branch_id=? AND deleted_at IS NULL LIMIT 1');
    $stmt->execute([$schemeId, business_current_id(), business_current_branch_id()]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function scheme_terms(PDO $pdo, int $schemeId): array
{
    return business_rows(
        $pdo,
        'SELECT id,term_no,term_date,payable_amount,discount_amount,payout_amount FROM chit_scheme_terms WHERE business_id=? AND branch_id=? AND scheme_id=? ORDER BY term_no',
        [business_current_id(), business_current_branch_id(), $schemeId]
    );
}

function scheme_form_values(array $source = []): array
{
    return array_merge([
        'id' => 0,
        'scheme_code' => '',
        'scheme_name' => '',
        'scheme_mode' => 'dynamic',
        'scheme_amount' => '',
        'member_limit' => 40,
        'duration_months' => 40,
        'duration_weeks' => 40,
        'start_date' => date('Y-m-d'),
        'end_date' => '',
        'due_frequency' => 'Monthly',
        'daily_due_amount' => '',
        'weekly_due_amount' => '',
        'commission_percentage' => '3',
        'commission_amount' => '',
        'interest_percentage' => '0',
        'per_term_amount' => '',
        'after_bidding_amount' => '',
        'status' => 'Active',
        'notes' => ''
    ], $source);
}

function scheme_read_post(array $existing = []): array
{
    $scheme = scheme_form_values($existing);
    $scheme['scheme_code'] = strtoupper(
        trim((string)($_POST['scheme_code'] ?? $scheme['scheme_code']))
    );
    $scheme['scheme_name'] = trim((string)($_POST['scheme_name'] ?? ''));
    $scheme['scheme_mode'] = scheme_mode($_POST['scheme_mode'] ?? 'dynamic');
    $scheme['scheme_amount'] = scheme_number($_POST['scheme_amount'] ?? 0);
    $scheme['member_limit'] = max(1, (int)($_POST['member_limit'] ?? 1));
    $scheme['start_date'] = trim((string)($_POST['start_date'] ?? ''));

    $frequency = (string)($_POST['due_frequency'] ?? 'Monthly');
    $scheme['due_frequency'] = in_array($frequency, ['Monthly', 'Weekly'], true)
        ? $frequency
        : 'Monthly';

    if ($scheme['due_frequency'] === 'Weekly') {
        $scheme['duration_weeks'] = max(
            1,
            min(520, (int)($_POST['duration_weeks'] ?? 1))
        );
        $scheme['duration_months'] = 0;
    } else {
        $scheme['duration_months'] = max(
            1,
            min(240, (int)($_POST['duration_months'] ?? 1))
        );
        $scheme['duration_weeks'] = 0;
    }

    $scheme['daily_due_amount'] = max(
        0,
        scheme_number($_POST['daily_due_amount'] ?? 0)
    );
    $scheme['weekly_due_amount'] = max(
        0,
        scheme_number($_POST['weekly_due_amount'] ?? 0)
    );
    $scheme['commission_percentage'] = max(
        0,
        scheme_number($_POST['commission_percentage'] ?? 0)
    );
    $scheme['interest_percentage'] = max(
        0,
        scheme_number($_POST['interest_percentage'] ?? 0)
    );
    $scheme['after_bidding_amount'] = max(
        0,
        scheme_number($_POST['after_bidding_amount'] ?? 0)
    );
    $scheme['status'] = scheme_status($_POST['status'] ?? 'Active');
    $scheme['notes'] = trim((string)($_POST['notes'] ?? ''));

    $scheme['commission_amount'] =
        ($scheme['scheme_amount'] * $scheme['commission_percentage']) / 100;

    $scheme['per_term_amount'] = $scheme['member_limit'] > 0
        ? $scheme['scheme_amount'] / $scheme['member_limit']
        : 0;

    $termCount = scheme_term_count($scheme);
    $scheme['end_date'] = scheme_schedule_date(
        $scheme['start_date'],
        max(0, $termCount - 1),
        $scheme['due_frequency']
    );

    return $scheme;
}

function scheme_validate(PDO $pdo, array $scheme, int $excludeId = 0): void
{
    if ($scheme['scheme_name'] === '') {
        throw new RuntimeException('Scheme name is required.');
    }
    if ((float)$scheme['scheme_amount'] <= 0) {
        throw new RuntimeException('Scheme amount must be greater than zero.');
    }
    if ((int)$scheme['member_limit'] <= 0) {
        throw new RuntimeException('Member limit must be greater than zero.');
    }

    if (scheme_term_count($scheme) <= 0) {
        throw new RuntimeException(
            $scheme['due_frequency'] === 'Weekly'
                ? 'Number of weeks must be greater than zero.'
                : 'Number of months must be greater than zero.'
        );
    }

    $date = DateTimeImmutable::createFromFormat('Y-m-d', $scheme['start_date']);
    if (!$date || $date->format('Y-m-d') !== $scheme['start_date']) {
        throw new RuntimeException('Select a valid start date.');
    }

    $sql = 'SELECT COUNT(*) FROM chit_schemes WHERE business_id=? AND branch_id=? AND deleted_at IS NULL AND LOWER(TRIM(scheme_name))=LOWER(TRIM(?))';
    $params = [business_current_id(), business_current_branch_id(), $scheme['scheme_name']];
    if ($excludeId > 0) {
        $sql .= ' AND id<>?';
        $params[] = $excludeId;
    }
    if ((int)business_scalar($pdo, $sql, $params, 0) > 0) {
        throw new RuntimeException('The same scheme name already exists in this branch.');
    }

    if ($scheme['scheme_code'] !== '') {
        $sql = 'SELECT COUNT(*) FROM chit_schemes WHERE business_id=? AND branch_id=? AND deleted_at IS NULL AND scheme_code=?';
        $params = [business_current_id(), business_current_branch_id(), $scheme['scheme_code']];
        if ($excludeId > 0) {
            $sql .= ' AND id<>?';
            $params[] = $excludeId;
        }
        if ((int)business_scalar($pdo, $sql, $params, 0) > 0) {
            throw new RuntimeException('The scheme code is already used in this branch.');
        }
    }
}

function scheme_build_terms(array $scheme): array
{
    $dates = isset($_POST['term_date']) && is_array($_POST['term_date']) ? array_values($_POST['term_date']) : [];
    $payables = isset($_POST['payable_amount']) && is_array($_POST['payable_amount']) ? array_values($_POST['payable_amount']) : [];
    $discounts = isset($_POST['discount_amount']) && is_array($_POST['discount_amount']) ? array_values($_POST['discount_amount']) : [];
    $payouts = isset($_POST['payout_amount']) && is_array($_POST['payout_amount']) ? array_values($_POST['payout_amount']) : [];

    $terms = [];
    $termCount = scheme_term_count($scheme);

    for ($i = 0; $i < $termCount; $i++) {
        $termDate = scheme_schedule_date(
            $scheme['start_date'],
            $i,
            $scheme['due_frequency']
        );
        if (!empty($dates[$i])) {
            $postedDate = trim((string)$dates[$i]);
            $date = DateTimeImmutable::createFromFormat('Y-m-d', $postedDate);
            if (!$date || $date->format('Y-m-d') !== $postedDate) {
                throw new RuntimeException('Invalid date in term ' . ($i + 1) . '.');
            }
            $termDate = $postedDate;
        }

        if ($scheme['scheme_mode'] === 'fixed') {
            if (!array_key_exists($i, $payables)) {
                throw new RuntimeException('Generate the complete fixed scheme table before saving.');
            }
            $payable = max(0, scheme_number($payables[$i] ?? 0));
            $discount = max(0, scheme_number($discounts[$i] ?? 0));
            $payout = max(0, scheme_number($payouts[$i] ?? 0));
        } else {
            $payable = round((float)$scheme['per_term_amount'], 2);
            $discount = 0;
            $payout = 0;
        }

        $terms[] = [
            'term_no' => $i + 1,
            'term_date' => $termDate,
            'payable_amount' => $payable,
            'discount_amount' => $discount,
            'payout_amount' => $payout
        ];
    }

    return $terms;
}

function scheme_save_terms(PDO $pdo, int $schemeId, array $terms): void
{
    $pdo->prepare('DELETE FROM chit_scheme_terms WHERE business_id=? AND branch_id=? AND scheme_id=?')
        ->execute([business_current_id(), business_current_branch_id(), $schemeId]);

    $insert = $pdo->prepare('INSERT INTO chit_scheme_terms (business_id,branch_id,scheme_id,term_no,term_date,payable_amount,discount_amount,payout_amount,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())');

    foreach ($terms as $term) {
        $insert->execute([
            business_current_id(),
            business_current_branch_id(),
            $schemeId,
            $term['term_no'],
            $term['term_date'],
            $term['payable_amount'],
            $term['discount_amount'],
            $term['payout_amount']
        ]);
    }
}


function scheme_customer_booking_ensure_schema(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS `tbl_scheme_customer_bookings` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `business_id` BIGINT NOT NULL,
        `branch_id` BIGINT NOT NULL,
        `scheme_id` BIGINT NOT NULL,
        `customer_id` BIGINT NOT NULL,
        `booking_date` DATE NOT NULL,
        `booking_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
        `notes` VARCHAR(500) DEFAULT NULL,
        `created_by` BIGINT DEFAULT NULL,
        `confirmed_by` BIGINT DEFAULT NULL,
        `confirmed_scheme_id` BIGINT DEFAULT NULL,
        `confirmed_at` DATETIME DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_booking_tenant_scheme_customer`
            (`business_id`,`branch_id`,`scheme_id`,`customer_id`),
        KEY `idx_booking_tenant_status`
            (`business_id`,`branch_id`,`booking_status`),
        KEY `idx_booking_scheme` (`scheme_id`),
        KEY `idx_booking_customer` (`customer_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $required = [
        'business_id' => 'BIGINT NOT NULL DEFAULT 0',
        'branch_id' => 'BIGINT NOT NULL DEFAULT 0',
        'scheme_id' => 'BIGINT NOT NULL DEFAULT 0',
        'customer_id' => 'BIGINT NOT NULL DEFAULT 0',
        'booking_date' => 'DATE DEFAULT NULL',
        'booking_status' => "VARCHAR(20) NOT NULL DEFAULT 'Pending'",
        'notes' => 'VARCHAR(500) DEFAULT NULL',
        'created_by' => 'BIGINT DEFAULT NULL',
        'confirmed_by' => 'BIGINT DEFAULT NULL',
        'confirmed_scheme_id' => 'BIGINT DEFAULT NULL',
        'confirmed_at' => 'DATETIME DEFAULT NULL',
        'created_at' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'DATETIME DEFAULT NULL'
    ];

    $columns = scheme_columns($pdo, 'tbl_scheme_customer_bookings');

    foreach ($required as $column => $definition) {
        if (!isset($columns[$column])) {
            $safeColumn = str_replace('`', '``', $column);
            $pdo->exec(
                "ALTER TABLE `tbl_scheme_customer_bookings` " .
                "ADD COLUMN `{$safeColumn}` {$definition}"
            );
        }
    }

    $indexes = scheme_indexes($pdo, 'tbl_scheme_customer_bookings');

    if (!isset($indexes['idx_booking_tenant_status'])) {
        try {
            $pdo->exec("ALTER TABLE `tbl_scheme_customer_bookings`
                ADD INDEX `idx_booking_tenant_status`
                (`business_id`,`branch_id`,`booking_status`)");
        } catch (Throwable $exception) {
        }
    }

    if (!isset($indexes['idx_booking_scheme'])) {
        try {
            $pdo->exec("ALTER TABLE `tbl_scheme_customer_bookings`
                ADD INDEX `idx_booking_scheme` (`scheme_id`)");
        } catch (Throwable $exception) {
        }
    }

    if (!isset($indexes['idx_booking_customer'])) {
        try {
            $pdo->exec("ALTER TABLE `tbl_scheme_customer_bookings`
                ADD INDEX `idx_booking_customer` (`customer_id`)");
        } catch (Throwable $exception) {
        }
    }
}

function scheme_customer_phone_expression(PDO $pdo, string $alias = 'c'): string
{
    $columns = scheme_columns($pdo, 'customers');
    $parts = [];

    if (isset($columns['phone'])) {
        $parts[] = "NULLIF({$alias}.`phone`, '')";
    }

    if (isset($columns['mobile'])) {
        $parts[] = "NULLIF({$alias}.`mobile`, '')";
    }

    if (isset($columns['phone2'])) {
        $parts[] = "NULLIF({$alias}.`phone2`, '')";
    }

    if (!$parts) {
        return "''";
    }

    return 'COALESCE(' . implode(', ', $parts) . ", '')";
}

function scheme_customer_aadhar_expression(PDO $pdo, string $alias = 'c'): string
{
    $columns = scheme_columns($pdo, 'customers');
    $parts = [];

    if (isset($columns['aadhar'])) {
        $parts[] = "NULLIF({$alias}.`aadhar`, '')";
    }

    if (isset($columns['aadhar_number'])) {
        $parts[] = "NULLIF({$alias}.`aadhar_number`, '')";
    }

    if (!$parts) {
        return "''";
    }

    return 'COALESCE(' . implode(', ', $parts) . ", '')";
}

function scheme_customer_deleted_condition(PDO $pdo, string $alias = 'c'): string
{
    $columns = scheme_columns($pdo, 'customers');
    return isset($columns['deleted_at'])
        ? " AND {$alias}.`deleted_at` IS NULL "
        : '';
}

function scheme_customer_active_condition(PDO $pdo, string $alias = 'c'): string
{
    $columns = scheme_columns($pdo, 'customers');

    if (!isset($columns['status'])) {
        return '';
    }

    $type = strtolower((string)($columns['status']['Type'] ?? 'varchar(20)'));
    $safeAlias = preg_replace('/[^a-zA-Z0-9_]/', '', $alias) ?: 'c';

    if (preg_match('/^(tinyint|smallint|mediumint|int|bigint|bit|bool|boolean)/', $type)) {
        return " AND COALESCE({$safeAlias}.`status`, 1) = 1 ";
    }

    return " AND (" .
        "{$safeAlias}.`status` IS NULL " .
        "OR TRIM(CAST({$safeAlias}.`status` AS CHAR)) = '' " .
        "OR LOWER(TRIM(CAST({$safeAlias}.`status` AS CHAR))) " .
        "IN ('active','1','yes','enabled','enable','true')" .
        ") ";
}

function scheme_confirmed_customer_count(PDO $pdo, int $schemeId): int
{
    return (int)business_scalar(
        $pdo,
        "SELECT COUNT(*)
         FROM tbl_scheme_customer_bookings
         WHERE business_id = ?
           AND branch_id = ?
           AND scheme_id = ?
           AND LOWER(TRIM(CAST(booking_status AS CHAR))) = 'confirmed'",
        [
            business_current_id(),
            business_current_branch_id(),
            $schemeId
        ],
        0
    );
}

function scheme_available_customer_slots(PDO $pdo, array $scheme): int
{
    $memberLimit = max(0, (int)($scheme['member_limit'] ?? 0));
    $confirmed = scheme_confirmed_customer_count(
        $pdo,
        (int)$scheme['id']
    );

    return max(0, $memberLimit - $confirmed);
}

function scheme_confirmed_customers(PDO $pdo, int $schemeId): array
{
    $phoneExpression = scheme_customer_phone_expression($pdo, 'c');
    $columns = scheme_columns($pdo, 'customers');
    $citySelect = isset($columns['city']) ? 'c.city' : "''";
    $stateSelect = isset($columns['state']) ? 'c.state' : "''";
    $codeSelect = isset($columns['customer_code']) ? 'c.customer_code' : "''";

    return business_rows(
        $pdo,
        "SELECT
            b.id AS booking_id,
            b.booking_date,
            b.booking_status,
            b.notes,
            b.confirmed_at,
            c.id AS customer_id,
            {$codeSelect} AS customer_code,
            c.name AS customer_name,
            {$phoneExpression} AS customer_phone,
            {$citySelect} AS city,
            {$stateSelect} AS state
         FROM tbl_scheme_customer_bookings b
         INNER JOIN customers c ON c.id = b.customer_id
         WHERE b.business_id = ?
           AND b.branch_id = ?
           AND b.scheme_id = ?
           AND LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'
         ORDER BY b.confirmed_at DESC, b.id DESC",
        [
            business_current_id(),
            business_current_branch_id(),
            $schemeId
        ]
    );
}

function scheme_customer_find_for_assignment(PDO $pdo, int $customerId): ?array
{
    $phoneExpression = scheme_customer_phone_expression($pdo, 'c');
    $deletedCondition = scheme_customer_deleted_condition($pdo, 'c');
    $activeCondition = scheme_customer_active_condition($pdo, 'c');
    $columns = scheme_columns($pdo, 'customers');
    $codeSelect = isset($columns['customer_code']) ? 'c.customer_code' : "''";

    $statement = $pdo->prepare(
        "SELECT
            c.id,
            c.name,
            {$codeSelect} AS customer_code,
            {$phoneExpression} AS customer_phone
         FROM customers c
         WHERE c.id = ?
           AND c.business_id = ?
           AND c.branch_id = ?
           {$deletedCondition}
           {$activeCondition}
         LIMIT 1"
    );
    $statement->execute([
        $customerId,
        business_current_id(),
        business_current_branch_id()
    ]);

    $customer = $statement->fetch(PDO::FETCH_ASSOC);
    return $customer ?: null;
}


scheme_ensure_schema($pdo);
scheme_customer_booking_ensure_schema($pdo);
scheme_sync_permissions($pdo);

$schemeFlash = scheme_get_flash();
$schemeCsrfToken = business_csrf_token();
