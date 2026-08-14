<?php
require_once __DIR__ . '/includes/business-auth.php';
require_once __DIR__ . '/includes/business-permission.php';

business_login_check(true);

$pageTitle = 'Booking Customer';
$pageHeading = 'Booking Customer';

if (!function_exists('booking_escape')) {
    function booking_escape($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('booking_business_id')) {
    function booking_business_id(): int
    {
        if (function_exists('business_current_id')) {
            return (int)business_current_id();
        }

        return (int)($_SESSION['business_id'] ?? $_SESSION['user']['business_id'] ?? 0);
    }
}

if (!function_exists('booking_branch_id')) {
    function booking_branch_id(): int
    {
        if (function_exists('business_current_branch_id')) {
            return (int)business_current_branch_id();
        }

        return (int)(
            $_SESSION['business_branch_id']
            ?? $_SESSION['branch_id']
            ?? $_SESSION['user']['branch_id']
            ?? 0
        );
    }
}

if (!function_exists('booking_user_id')) {
    function booking_user_id(): int
    {
        if (function_exists('business_current_user_id')) {
            return (int)business_current_user_id();
        }

        return (int)(
            $_SESSION['business_user_id']
            ?? $_SESSION['user_id']
            ?? $_SESSION['user']['id']
            ?? 0
        );
    }
}

if (!function_exists('booking_can')) {
    function booking_can(PDO $pdo, string $permission): bool
    {
        if (function_exists('business_can')) {
            return (bool)business_can($pdo, $permission);
        }

        return true;
    }
}

if (!function_exists('booking_require_permission')) {
    function booking_require_permission(PDO $pdo, string $permission): void
    {
        if (function_exists('business_require_permission')) {
            business_require_permission($pdo, $permission);
        }
    }
}

if (!function_exists('booking_csrf_token')) {
    function booking_csrf_token(): string
    {
        if (empty($_SESSION['booking_customer_csrf'])) {
            $_SESSION['booking_customer_csrf'] = bin2hex(random_bytes(32));
        }

        return (string)$_SESSION['booking_customer_csrf'];
    }
}

if (!function_exists('booking_verify_csrf')) {
    function booking_verify_csrf(): void
    {
        $submitted = (string)($_POST['csrf_token'] ?? '');
        $expected = (string)($_SESSION['booking_customer_csrf'] ?? '');

        if ($expected === '' || $submitted === '' || !hash_equals($expected, $submitted)) {
            throw new RuntimeException('The page token expired. Refresh the page and try again.');
        }
    }
}

if (!function_exists('booking_flash')) {
    function booking_flash(string $type, string $message): void
    {
        $_SESSION['booking_customer_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

if (!function_exists('booking_get_flash')) {
    function booking_get_flash(): ?array
    {
        $flash = $_SESSION['booking_customer_flash'] ?? null;
        unset($_SESSION['booking_customer_flash']);

        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists('booking_redirect')) {
    function booking_redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('booking_table_columns')) {
    function booking_table_columns(PDO $pdo, string $table): array
    {
        $columns = [];
        $safeTable = str_replace('`', '``', $table);

        try {
            $rows = $pdo->query("SHOW COLUMNS FROM `{$safeTable}`")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $columns[(string)$row['Field']] = $row;
            }
        } catch (Throwable $exception) {
            return [];
        }

        return $columns;
    }
}

if (!function_exists('booking_table_indexes')) {
    function booking_table_indexes(PDO $pdo, string $table): array
    {
        $indexes = [];
        $safeTable = str_replace('`', '``', $table);

        try {
            $rows = $pdo->query("SHOW INDEX FROM `{$safeTable}`")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $indexes[(string)$row['Key_name']] = true;
            }
        } catch (Throwable $exception) {
            return [];
        }

        return $indexes;
    }
}

if (!function_exists('booking_active_condition')) {
    function booking_active_condition(PDO $pdo, string $table, string $alias): string
    {
        $columns = booking_table_columns($pdo, $table);

        if (!isset($columns['status'])) {
            return '1 = 1';
        }

        $type = strtolower((string)($columns['status']['Type'] ?? ''));
        $qualified = $alias !== '' ? $alias . '.status' : 'status';

        if (
            strpos($type, 'int') !== false
            || strpos($type, 'bit') !== false
            || strpos($type, 'bool') !== false
            || strpos($type, 'decimal') !== false
        ) {
            return "COALESCE({$qualified}, 0) = 1";
        }

        return "LOWER(TRIM(CAST({$qualified} AS CHAR))) IN ('active', '1', 'yes', 'enabled')";
    }
}

if (!function_exists('booking_ensure_schema')) {
    function booking_ensure_schema(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `tbl_scheme_customer_bookings` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `business_id` BIGINT NOT NULL DEFAULT 0,
                `branch_id` BIGINT NOT NULL DEFAULT 0,
                `scheme_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `customer_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `booking_date` DATE NOT NULL,
                `booking_status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
                `notes` VARCHAR(500) DEFAULT NULL,
                `created_by` BIGINT DEFAULT NULL,
                `confirmed_by` BIGINT DEFAULT NULL,
                `confirmed_scheme_id` BIGINT DEFAULT NULL,
                `confirmed_at` DATETIME DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT NULL,
                `deleted_at` DATETIME DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_booking_scope` (`business_id`, `branch_id`, `scheme_id`),
                KEY `idx_booking_customer` (`business_id`, `branch_id`, `customer_id`),
                KEY `idx_booking_status` (`business_id`, `branch_id`, `booking_status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $columns = booking_table_columns($pdo, 'tbl_scheme_customer_bookings');
        $required = [
            'business_id' => 'BIGINT NOT NULL DEFAULT 0',
            'branch_id' => 'BIGINT NOT NULL DEFAULT 0',
            'scheme_id' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'customer_id' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
            'booking_date' => 'DATE DEFAULT NULL',
            'booking_status' => "VARCHAR(20) NOT NULL DEFAULT 'Pending'",
            'notes' => 'VARCHAR(500) DEFAULT NULL',
            'created_by' => 'BIGINT DEFAULT NULL',
            'confirmed_by' => 'BIGINT DEFAULT NULL',
            'confirmed_scheme_id' => 'BIGINT DEFAULT NULL',
            'confirmed_at' => 'DATETIME DEFAULT NULL',
            'created_at' => 'DATETIME DEFAULT NULL',
            'updated_at' => 'DATETIME DEFAULT NULL',
            'deleted_at' => 'DATETIME DEFAULT NULL',
        ];

        foreach ($required as $column => $definition) {
            if (!isset($columns[$column])) {
                $safeColumn = str_replace('`', '``', $column);
                $pdo->exec("ALTER TABLE `tbl_scheme_customer_bookings` ADD COLUMN `{$safeColumn}` {$definition}");
            }
        }

        $indexes = booking_table_indexes($pdo, 'tbl_scheme_customer_bookings');

        if (!isset($indexes['idx_booking_scope'])) {
            try {
                $pdo->exec("
                    ALTER TABLE `tbl_scheme_customer_bookings`
                    ADD INDEX `idx_booking_scope` (`business_id`, `branch_id`, `scheme_id`)
                ");
            } catch (Throwable $exception) {
                // Non-critical index update.
            }
        }
    }
}

if (!function_exists('booking_sync_permissions')) {
    function booking_sync_permissions(PDO $pdo): void
    {
        if (!empty($_SESSION['booking_customer_permissions_synced'])) {
            return;
        }

        $columns = booking_table_columns($pdo, 'permissions');

        if (!isset($columns['permission_key'])) {
            $_SESSION['booking_customer_permissions_synced'] = true;
            return;
        }

        $permissions = [
            ['booking_customers.view', 'View booking customers'],
            ['booking_customers.create', 'Create customer bookings'],
            ['booking_customers.edit', 'Edit customer bookings'],
            ['booking_customers.status', 'Change booking status'],
            ['booking_customers.delete', 'Delete customer bookings'],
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
                    $insertValues[] = 'Booking Customers';
                }

                if (isset($columns['status'])) {
                    $insertColumns[] = 'status';
                    $insertValues[] = 'Active';
                }

                $quoted = [];
                foreach ($insertColumns as $column) {
                    $quoted[] = '`' . str_replace('`', '``', $column) . '`';
                }

                $statement = $pdo->prepare(
                    'INSERT INTO permissions (' . implode(', ', $quoted) . ') VALUES ('
                    . implode(', ', array_fill(0, count($insertColumns), '?')) . ')'
                );
                $statement->execute($insertValues);
            } catch (Throwable $exception) {
                // Permission catalogue may use a different schema.
            }
        }

        $_SESSION['booking_customer_permissions_synced'] = true;
    }
}

if (!function_exists('booking_status_class')) {
    function booking_status_class(string $status): string
    {
        $status = strtolower(trim($status));

        if ($status === 'confirmed') {
            return 'confirmed';
        }

        if ($status === 'cancelled') {
            return 'cancelled';
        }

        return 'pending';
    }
}

if (!function_exists('booking_log_activity')) {
    function booking_log_activity(PDO $pdo, string $action, string $message, int $recordId): void
    {
        if (!function_exists('business_log_activity')) {
            return;
        }

        try {
            business_log_activity(
                $pdo,
                'Booking Customers',
                $action,
                $message,
                $recordId
            );
        } catch (Throwable $exception) {
            // Logging must not block the booking workflow.
        }
    }
}

booking_ensure_schema($pdo);
booking_sync_permissions($pdo);
booking_require_permission($pdo, 'booking_customers.view');

$businessId = booking_business_id();
$branchId = booking_branch_id();
$currentUserId = booking_user_id();
$csrfToken = booking_csrf_token();
$flash = booking_get_flash();
$errorMessage = '';

$canCreate = booking_can($pdo, 'booking_customers.create');
$canEdit = booking_can($pdo, 'booking_customers.edit');
$canStatus = booking_can($pdo, 'booking_customers.status');
$canDelete = booking_can($pdo, 'booking_customers.delete');

$editBookingId = max(0, (int)($_GET['edit'] ?? $_POST['booking_id'] ?? 0));
$editBooking = null;

if ($editBookingId > 0) {
    $statement = $pdo->prepare("
        SELECT *
        FROM tbl_scheme_customer_bookings
        WHERE id = ?
          AND business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
        LIMIT 1
    ");
    $statement->execute([$editBookingId, $businessId, $branchId]);
    $editBooking = $statement->fetch(PDO::FETCH_ASSOC) ?: null;

    if (!$editBooking) {
        $editBookingId = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        booking_verify_csrf();

        $action = trim((string)($_POST['action'] ?? 'save'));

        if ($action === 'save') {
            $bookingId = max(0, (int)($_POST['booking_id'] ?? 0));

            if ($bookingId > 0 && !$canEdit) {
                throw new RuntimeException('You do not have permission to edit customer bookings.');
            }

            if ($bookingId === 0 && !$canCreate) {
                throw new RuntimeException('You do not have permission to create customer bookings.');
            }

            $schemeId = max(0, (int)($_POST['scheme_id'] ?? 0));
            $customerId = max(0, (int)($_POST['customer_id'] ?? 0));
            $bookingDate = trim((string)($_POST['booking_date'] ?? ''));
            $bookingStatus = trim((string)($_POST['booking_status'] ?? 'Pending'));
            $notes = trim((string)($_POST['notes'] ?? ''));

            if (!in_array($bookingStatus, ['Pending', 'Confirmed', 'Cancelled'], true)) {
                $bookingStatus = 'Pending';
            }

            if ($schemeId <= 0) {
                throw new RuntimeException('Select a scheme.');
            }

            if ($customerId <= 0) {
                throw new RuntimeException('Select a customer.');
            }

            $bookingDateObject = DateTimeImmutable::createFromFormat('Y-m-d', $bookingDate);

            if (!$bookingDateObject || $bookingDateObject->format('Y-m-d') !== $bookingDate) {
                throw new RuntimeException('Select a valid booking date.');
            }

            $schemeActive = booking_active_condition($pdo, 'chit_schemes', 's');
            $schemeStatement = $pdo->prepare("
                SELECT
                    s.id,
                    s.scheme_name,
                    s.member_limit,
                    s.status
                FROM chit_schemes s
                WHERE s.id = ?
                  AND s.business_id = ?
                  AND s.branch_id = ?
                  AND s.deleted_at IS NULL
                  AND ({$schemeActive})
                LIMIT 1
            ");
            $schemeStatement->execute([$schemeId, $businessId, $branchId]);
            $selectedScheme = $schemeStatement->fetch(PDO::FETCH_ASSOC);

            if (!$selectedScheme) {
                throw new RuntimeException('The selected scheme is not active in this branch.');
            }

            $customerActive = booking_active_condition($pdo, 'customers', 'c');
            $customerStatement = $pdo->prepare("
                SELECT c.id, c.name, c.phone
                FROM customers c
                WHERE c.id = ?
                  AND c.business_id = ?
                  AND c.branch_id = ?
                  AND c.deleted_at IS NULL
                  AND ({$customerActive})
                LIMIT 1
            ");
            $customerStatement->execute([$customerId, $businessId, $branchId]);
            $selectedCustomer = $customerStatement->fetch(PDO::FETCH_ASSOC);

            if (!$selectedCustomer) {
                throw new RuntimeException('The selected customer is not active in this branch.');
            }

            $duplicate = $pdo->prepare("
                SELECT id
                FROM tbl_scheme_customer_bookings
                WHERE business_id = ?
                  AND branch_id = ?
                  AND scheme_id = ?
                  AND customer_id = ?
                  AND id <> ?
                  AND deleted_at IS NULL
                  AND booking_status <> 'Cancelled'
                LIMIT 1
            ");
            $duplicate->execute([
                $businessId,
                $branchId,
                $schemeId,
                $customerId,
                $bookingId,
            ]);

            if ($duplicate->fetchColumn()) {
                throw new RuntimeException(
                    $selectedCustomer['name'] . ' is already booked in this scheme.'
                );
            }

            if ($bookingStatus === 'Confirmed') {
                $capacityStatement = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM tbl_scheme_customer_bookings
                    WHERE business_id = ?
                      AND branch_id = ?
                      AND scheme_id = ?
                      AND booking_status = 'Confirmed'
                      AND deleted_at IS NULL
                      AND id <> ?
                ");
                $capacityStatement->execute([$businessId, $branchId, $schemeId, $bookingId]);
                $confirmedCount = (int)$capacityStatement->fetchColumn();
                $memberLimit = max(0, (int)$selectedScheme['member_limit']);

                if ($memberLimit > 0 && $confirmedCount >= $memberLimit) {
                    throw new RuntimeException('This scheme is full. Another customer cannot be confirmed.');
                }
            }

            $confirmedBy = $bookingStatus === 'Confirmed' ? $currentUserId : null;
            $confirmedSchemeId = $bookingStatus === 'Confirmed' ? $schemeId : null;
            $confirmedAt = $bookingStatus === 'Confirmed' ? date('Y-m-d H:i:s') : null;

            if ($bookingId > 0) {
                $statement = $pdo->prepare("
                    UPDATE tbl_scheme_customer_bookings
                    SET
                        scheme_id = ?,
                        customer_id = ?,
                        booking_date = ?,
                        booking_status = ?,
                        notes = ?,
                        confirmed_by = ?,
                        confirmed_scheme_id = ?,
                        confirmed_at = ?,
                        updated_at = NOW()
                    WHERE id = ?
                      AND business_id = ?
                      AND branch_id = ?
                      AND deleted_at IS NULL
                ");
                $statement->execute([
                    $schemeId,
                    $customerId,
                    $bookingDate,
                    $bookingStatus,
                    $notes !== '' ? $notes : null,
                    $confirmedBy,
                    $confirmedSchemeId,
                    $confirmedAt,
                    $bookingId,
                    $businessId,
                    $branchId,
                ]);

                booking_log_activity(
                    $pdo,
                    'Update',
                    'Updated booking for ' . $selectedCustomer['name'] . ' in ' . $selectedScheme['scheme_name'] . '.',
                    $bookingId
                );
                booking_flash('success', 'Customer booking updated successfully.');
            } else {
                $statement = $pdo->prepare("
                    INSERT INTO tbl_scheme_customer_bookings
                    (
                        business_id,
                        branch_id,
                        scheme_id,
                        customer_id,
                        booking_date,
                        booking_status,
                        notes,
                        created_by,
                        confirmed_by,
                        confirmed_scheme_id,
                        confirmed_at,
                        created_at,
                        updated_at
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");
                $statement->execute([
                    $businessId,
                    $branchId,
                    $schemeId,
                    $customerId,
                    $bookingDate,
                    $bookingStatus,
                    $notes !== '' ? $notes : null,
                    $currentUserId ?: null,
                    $confirmedBy,
                    $confirmedSchemeId,
                    $confirmedAt,
                ]);

                $newBookingId = (int)$pdo->lastInsertId();

                booking_log_activity(
                    $pdo,
                    'Create',
                    'Booked ' . $selectedCustomer['name'] . ' in ' . $selectedScheme['scheme_name'] . '.',
                    $newBookingId
                );
                booking_flash('success', 'Customer booked successfully.');
            }

            booking_redirect('booking_customer.php');
        }

        if ($action === 'status') {
            if (!$canStatus) {
                throw new RuntimeException('You do not have permission to change booking status.');
            }

            $bookingId = max(0, (int)($_POST['booking_id'] ?? 0));
            $newStatus = trim((string)($_POST['booking_status'] ?? ''));

            if ($bookingId <= 0 || !in_array($newStatus, ['Pending', 'Confirmed', 'Cancelled'], true)) {
                throw new RuntimeException('Invalid booking status request.');
            }

            $statement = $pdo->prepare("
                SELECT b.*, s.member_limit, s.scheme_name, c.name AS customer_name
                FROM tbl_scheme_customer_bookings b
                INNER JOIN chit_schemes s
                    ON s.id = b.scheme_id
                   AND s.business_id = b.business_id
                   AND s.branch_id = b.branch_id
                INNER JOIN customers c
                    ON c.id = b.customer_id
                   AND c.business_id = b.business_id
                   AND c.branch_id = b.branch_id
                WHERE b.id = ?
                  AND b.business_id = ?
                  AND b.branch_id = ?
                  AND b.deleted_at IS NULL
                LIMIT 1
            ");
            $statement->execute([$bookingId, $businessId, $branchId]);
            $bookingRow = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$bookingRow) {
                throw new RuntimeException('Booking record not found.');
            }

            if ($newStatus === 'Confirmed' && $bookingRow['booking_status'] !== 'Confirmed') {
                $capacity = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM tbl_scheme_customer_bookings
                    WHERE business_id = ?
                      AND branch_id = ?
                      AND scheme_id = ?
                      AND booking_status = 'Confirmed'
                      AND deleted_at IS NULL
                      AND id <> ?
                ");
                $capacity->execute([$businessId, $branchId, $bookingRow['scheme_id'], $bookingId]);
                $confirmedCount = (int)$capacity->fetchColumn();

                if ((int)$bookingRow['member_limit'] > 0 && $confirmedCount >= (int)$bookingRow['member_limit']) {
                    throw new RuntimeException('This scheme is full. Another customer cannot be confirmed.');
                }
            }

            $confirmedBy = $newStatus === 'Confirmed' ? $currentUserId : null;
            $confirmedSchemeId = $newStatus === 'Confirmed' ? (int)$bookingRow['scheme_id'] : null;
            $confirmedAt = $newStatus === 'Confirmed' ? date('Y-m-d H:i:s') : null;

            $update = $pdo->prepare("
                UPDATE tbl_scheme_customer_bookings
                SET
                    booking_status = ?,
                    confirmed_by = ?,
                    confirmed_scheme_id = ?,
                    confirmed_at = ?,
                    updated_at = NOW()
                WHERE id = ?
                  AND business_id = ?
                  AND branch_id = ?
                  AND deleted_at IS NULL
            ");
            $update->execute([
                $newStatus,
                $confirmedBy,
                $confirmedSchemeId,
                $confirmedAt,
                $bookingId,
                $businessId,
                $branchId,
            ]);

            booking_log_activity(
                $pdo,
                'Status',
                'Changed ' . $bookingRow['customer_name'] . ' booking status to ' . $newStatus . '.',
                $bookingId
            );
            booking_flash('success', 'Booking status changed to ' . $newStatus . '.');
            booking_redirect('booking_customer.php');
        }

        if ($action === 'delete') {
            if (!$canDelete) {
                throw new RuntimeException('You do not have permission to delete customer bookings.');
            }

            $bookingId = max(0, (int)($_POST['booking_id'] ?? 0));

            if ($bookingId <= 0) {
                throw new RuntimeException('Invalid booking selected.');
            }

            $statement = $pdo->prepare("
                UPDATE tbl_scheme_customer_bookings
                SET deleted_at = NOW(), updated_at = NOW()
                WHERE id = ?
                  AND business_id = ?
                  AND branch_id = ?
                  AND deleted_at IS NULL
            ");
            $statement->execute([$bookingId, $businessId, $branchId]);

            booking_log_activity($pdo, 'Delete', 'Deleted a customer booking.', $bookingId);
            booking_flash('success', 'Customer booking deleted successfully.');
            booking_redirect('booking_customer.php');
        }
    } catch (Throwable $exception) {
        $errorMessage = $exception->getMessage();
    }
}

if ($errorMessage !== '' && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $editBooking = [
        'id' => max(0, (int)($_POST['booking_id'] ?? 0)),
        'scheme_id' => max(0, (int)($_POST['scheme_id'] ?? 0)),
        'customer_id' => max(0, (int)($_POST['customer_id'] ?? 0)),
        'booking_date' => trim((string)($_POST['booking_date'] ?? date('Y-m-d'))),
        'booking_status' => trim((string)($_POST['booking_status'] ?? 'Pending')),
        'notes' => trim((string)($_POST['notes'] ?? '')),
    ];
    $editBookingId = (int)$editBooking['id'];
}

$selectedSchemeId = (int)($editBooking['scheme_id'] ?? 0);
$selectedCustomerId = (int)($editBooking['customer_id'] ?? 0);
$formBookingDate = (string)($editBooking['booking_date'] ?? date('Y-m-d'));
$formBookingStatus = (string)($editBooking['booking_status'] ?? 'Pending');
$formNotes = (string)($editBooking['notes'] ?? '');

$schemeActive = booking_active_condition($pdo, 'chit_schemes', 's');
$schemeStatement = $pdo->prepare("
    SELECT
        s.id,
        s.scheme_code,
        s.scheme_name,
        s.scheme_amount,
        s.member_limit,
        s.duration_months,
        s.duration_weeks,
        s.due_frequency,
        s.start_date,
        s.status,
        (
            SELECT COUNT(*)
            FROM tbl_scheme_customer_bookings b
            WHERE b.business_id = s.business_id
              AND b.branch_id = s.branch_id
              AND b.scheme_id = s.id
              AND b.booking_status = 'Confirmed'
              AND b.deleted_at IS NULL
        ) AS confirmed_count
    FROM chit_schemes s
    WHERE s.business_id = ?
      AND s.branch_id = ?
      AND s.deleted_at IS NULL
      AND (({$schemeActive}) OR s.id = ?)
    ORDER BY s.id DESC
");
$schemeStatement->execute([$businessId, $branchId, $selectedSchemeId]);
$schemes = $schemeStatement->fetchAll(PDO::FETCH_ASSOC);

$customerColumns = booking_table_columns($pdo, 'customers');
$customerCodeColumn = isset($customerColumns['customer_code']) ? 'c.customer_code' : "''";
$customerPhoneColumn = isset($customerColumns['phone']) ? 'c.phone' : "''";
$customerCityColumn = isset($customerColumns['city']) ? 'c.city' : "''";
$customerStateColumn = isset($customerColumns['state']) ? 'c.state' : "''";
$customerAadharColumn = isset($customerColumns['aadhar']) ? 'c.aadhar' : "''";
$customerActive = booking_active_condition($pdo, 'customers', 'c');

$customerStatement = $pdo->prepare("
    SELECT
        c.id,
        c.name,
        {$customerCodeColumn} AS customer_code,
        {$customerPhoneColumn} AS phone,
        {$customerCityColumn} AS city,
        {$customerStateColumn} AS state,
        {$customerAadharColumn} AS aadhar
    FROM customers c
    WHERE c.business_id = ?
      AND c.branch_id = ?
      AND c.deleted_at IS NULL
      AND (({$customerActive}) OR c.id = ?)
    ORDER BY c.name ASC, c.id ASC
");
$customerStatement->execute([$businessId, $branchId, $selectedCustomerId]);
$customers = $customerStatement->fetchAll(PDO::FETCH_ASSOC);

$summaryStatement = $pdo->prepare("
    SELECT
        COUNT(*) AS total_count,
        SUM(CASE WHEN booking_status = 'Pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN booking_status = 'Confirmed' THEN 1 ELSE 0 END) AS confirmed_count,
        SUM(CASE WHEN booking_status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled_count
    FROM tbl_scheme_customer_bookings
    WHERE business_id = ?
      AND branch_id = ?
      AND deleted_at IS NULL
");
$summaryStatement->execute([$businessId, $branchId]);
$summary = $summaryStatement->fetch(PDO::FETCH_ASSOC) ?: [];

$totalBookings = (int)($summary['total_count'] ?? 0);
$pendingBookings = (int)($summary['pending_count'] ?? 0);
$confirmedBookings = (int)($summary['confirmed_count'] ?? 0);
$cancelledBookings = (int)($summary['cancelled_count'] ?? 0);

$listStatement = $pdo->prepare("
    SELECT
        b.id,
        b.scheme_id,
        b.customer_id,
        b.booking_date,
        b.booking_status,
        b.notes,
        b.confirmed_at,
        b.created_at,
        c.name AS customer_name,
        {$customerPhoneColumn} AS customer_phone,
        {$customerCityColumn} AS customer_city,
        {$customerStateColumn} AS customer_state,
        {$customerCodeColumn} AS customer_code,
        s.scheme_name,
        s.scheme_code,
        s.scheme_amount,
        s.member_limit,
        s.duration_months,
        s.duration_weeks,
        s.due_frequency
    FROM tbl_scheme_customer_bookings b
    INNER JOIN customers c
        ON c.id = b.customer_id
       AND c.business_id = b.business_id
       AND c.branch_id = b.branch_id
    INNER JOIN chit_schemes s
        ON s.id = b.scheme_id
       AND s.business_id = b.business_id
       AND s.branch_id = b.branch_id
    WHERE b.business_id = ?
      AND b.branch_id = ?
      AND b.deleted_at IS NULL
    ORDER BY b.booking_date DESC, b.id DESC
");
$listStatement->execute([$businessId, $branchId]);
$bookingRows = $listStatement->fetchAll(PDO::FETCH_ASSOC);

$customersForJs = [];
foreach ($customers as $customer) {
    $customersForJs[] = [
        'id' => (int)$customer['id'],
        'name' => (string)$customer['name'],
        'code' => (string)($customer['customer_code'] ?? ''),
        'phone' => (string)($customer['phone'] ?? ''),
        'city' => (string)($customer['city'] ?? ''),
        'state' => (string)($customer['state'] ?? ''),
        'aadhar' => (string)($customer['aadhar'] ?? ''),
    ];
}

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content booking-page">
        <section class="booking-page-heading">
            <div>
                <h1>Booking Customer</h1>
                <p>Create, confirm and manage customer bookings for the selected branch.</p>
            </div>

            <a href="customers/add.php" class="booking-btn primary">
                <i class="bi bi-person-plus-fill"></i>
                Add Customer
            </a>
        </section>

        <?php if ($flash): ?>
            <div class="booking-alert <?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
                <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>"></i>
                <span><?= booking_escape($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="booking-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span><?= booking_escape($errorMessage) ?></span>
            </div>
        <?php endif; ?>

        <section class="booking-stat-grid">
            <article class="booking-stat-card">
                <span class="booking-stat-icon blue"><i class="bi bi-people-fill"></i></span>
                <div><small>Total Bookings</small><strong><?= number_format($totalBookings) ?></strong></div>
            </article>
            <article class="booking-stat-card">
                <span class="booking-stat-icon orange"><i class="bi bi-hourglass-split"></i></span>
                <div><small>Pending Bookings</small><strong><?= number_format($pendingBookings) ?></strong></div>
            </article>
            <article class="booking-stat-card">
                <span class="booking-stat-icon green"><i class="bi bi-person-check-fill"></i></span>
                <div><small>Confirmed Bookings</small><strong><?= number_format($confirmedBookings) ?></strong></div>
            </article>
            <article class="booking-stat-card">
                <span class="booking-stat-icon red"><i class="bi bi-person-x-fill"></i></span>
                <div><small>Cancelled Bookings</small><strong><?= number_format($cancelledBookings) ?></strong></div>
            </article>
        </section>

        <?php if (($editBookingId > 0 && $canEdit) || ($editBookingId === 0 && $canCreate)): ?>
            <section class="booking-card">
                <div class="booking-card-header">
                    <div>
                        <h2><?= $editBookingId > 0 ? 'Edit Customer Booking' : 'Book Customer' ?></h2>
                        <p>Select the scheme first, then search and select a customer.</p>
                    </div>
                </div>

                <form method="post" id="bookingForm" class="booking-form-body" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= booking_escape($csrfToken) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="booking_id" value="<?= $editBookingId ?>">
                    <input type="hidden" name="customer_id" id="customer_id" value="<?= $selectedCustomerId ?>">

                    <div class="booking-form-grid">
                        <div class="booking-field">
                            <label for="scheme_id">Scheme <span>*</span></label>
                            <select name="scheme_id" id="scheme_id" required>
                                <option value="">Select Scheme</option>
                                <?php foreach ($schemes as $scheme): ?>
                                    <?php
                                    $limit = max(0, (int)$scheme['member_limit']);
                                    $confirmed = max(0, (int)$scheme['confirmed_count']);
                                    $available = max(0, $limit - $confirmed);
                                    $full = $limit > 0 && $available <= 0;
                                    $isSelected = $selectedSchemeId === (int)$scheme['id'];

                                    if ($full && !$isSelected) {
                                        continue;
                                    }
                                    ?>
                                    <option
                                        value="<?= (int)$scheme['id'] ?>"
                                        data-amount="<?= booking_escape($scheme['scheme_amount']) ?>"
                                        data-limit="<?= $limit ?>"
                                        data-confirmed="<?= $confirmed ?>"
                                        data-start="<?= booking_escape($scheme['start_date']) ?>"
                                        data-frequency="<?= booking_escape($scheme['due_frequency']) ?>"
                                        data-duration="<?= $scheme['due_frequency'] === 'Weekly' ? (int)$scheme['duration_weeks'] : (int)$scheme['duration_months'] ?>"
                                        <?= $isSelected ? 'selected' : '' ?>
                                    >
                                        <?= booking_escape($scheme['scheme_name']) ?>
                                        (<?= $confirmed ?>/<?= $limit ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="booking-scheme-info" id="bookingSchemeInfo"></div>
                        </div>

                        <div class="booking-field booking-customer-picker-wrap">
                            <label for="customer_search">Customer <span>*</span></label>
                            <div class="booking-customer-picker" id="bookingCustomerPicker">
                                <i class="bi bi-search"></i>
                                <input
                                    type="search"
                                    id="customer_search"
                                    placeholder="Search customer name, phone, code, Aadhar or city"
                                    autocomplete="off"
                                >
                                <button type="button" id="clearCustomerButton" aria-label="Clear customer">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                                <div class="booking-customer-options" id="customerOptions"></div>
                            </div>
                            <div class="booking-selected-customer" id="selectedCustomerBox"></div>
                            <small id="customerPickerHelp">Select a scheme before selecting the customer.</small>
                        </div>

                        <div class="booking-field">
                            <label for="booking_date">Booking Date <span>*</span></label>
                            <input
                                type="date"
                                name="booking_date"
                                id="booking_date"
                                value="<?= booking_escape($formBookingDate) ?>"
                                required
                            >
                        </div>

                        <div class="booking-field">
                            <label for="booking_status">Booking Status <span>*</span></label>
                            <select name="booking_status" id="booking_status" required>
                                <?php foreach (['Pending', 'Confirmed', 'Cancelled'] as $status): ?>
                                    <option value="<?= booking_escape($status) ?>" <?= $formBookingStatus === $status ? 'selected' : '' ?>>
                                        <?= booking_escape($status) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="booking-field full">
                            <label for="notes">Booking Notes</label>
                            <textarea
                                name="notes"
                                id="notes"
                                maxlength="500"
                                placeholder="Enter booking notes, customer request or follow-up details"
                            ><?= booking_escape($formNotes) ?></textarea>
                        </div>
                    </div>

                    <div class="booking-form-actions">
                        <?php if ($editBookingId > 0): ?>
                            <a href="booking_customer.php" class="booking-btn">
                                <i class="bi bi-x-circle"></i>
                                Cancel Edit
                            </a>
                        <?php endif; ?>

                        <button type="submit" class="booking-btn primary" id="saveBookingButton">
                            <i class="bi bi-check2-circle"></i>
                            <?= $editBookingId > 0 ? 'Update Booking' : 'Save Booking' ?>
                        </button>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <section class="booking-card booking-list-card">
            <div class="booking-card-header booking-list-heading">
                <div>
                    <h2>Customer Booking List</h2>
                    <p><span id="visibleBookingCount"><?= number_format(count($bookingRows)) ?></span> record(s) displayed</p>
                </div>

                <div class="booking-table-search">
                    <i class="bi bi-search"></i>
                    <input type="search" id="booking_search" placeholder="Search bookings">
                </div>
            </div>

            <div class="booking-filter-grid">
                <div class="booking-field">
                    <label for="scheme_filter">Scheme</label>
                    <select id="scheme_filter">
                        <option value="">All Schemes</option>
                        <?php foreach ($schemes as $scheme): ?>
                            <option value="<?= (int)$scheme['id'] ?>">
                                <?= booking_escape($scheme['scheme_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="booking-field">
                    <label for="status_filter">Status</label>
                    <select id="status_filter">
                        <option value="">All Statuses</option>
                        <option value="Pending">Pending</option>
                        <option value="Confirmed">Confirmed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="booking-field">
                    <label for="from_date">From Date</label>
                    <input type="date" id="from_date">
                </div>

                <div class="booking-field">
                    <label for="to_date">To Date</label>
                    <input type="date" id="to_date">
                </div>

                <button type="button" class="booking-btn" id="resetBookingFilters">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Reset
                </button>
            </div>

            <div class="booking-table-wrap">
                <table class="booking-table" id="bookingTable">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Scheme</th>
                        <th>Amount</th>
                        <th>Booking Date</th>
                        <th>Status</th>
                        <th>Notes</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($bookingRows): ?>
                        <?php foreach ($bookingRows as $index => $row): ?>
                            <?php
                            $location = trim(
                                (string)($row['customer_city'] ?? '')
                                . (!empty($row['customer_city']) && !empty($row['customer_state']) ? ', ' : '')
                                . (string)($row['customer_state'] ?? '')
                            );
                            $duration = $row['due_frequency'] === 'Weekly'
                                ? (int)$row['duration_weeks'] . ' weeks'
                                : (int)$row['duration_months'] . ' months';
                            ?>
                            <tr
                                data-scheme="<?= (int)$row['scheme_id'] ?>"
                                data-status="<?= booking_escape($row['booking_status']) ?>"
                                data-date="<?= booking_escape($row['booking_date']) ?>"
                            >
                                <td class="serial-cell"><?= $index + 1 ?></td>
                                <td>
                                    <div class="booking-customer-cell">
                                        <span><?= booking_escape(strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $row['customer_name']), 0, 2)) ?: 'CU') ?></span>
                                        <div>
                                            <strong><?= booking_escape($row['customer_name']) ?></strong>
                                            <small>
                                                <?= booking_escape($row['customer_phone'] ?: 'No phone') ?>
                                                <?= $location !== '' ? ' · ' . booking_escape($location) : '' ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= booking_escape($row['scheme_name']) ?></strong>
                                    <small class="booking-subtext">
                                        <?= booking_escape($row['scheme_code'] ?: 'No code') ?> · <?= booking_escape($duration) ?>
                                    </small>
                                </td>
                                <td>₹<?= number_format((float)$row['scheme_amount'], 2) ?></td>
                                <td><?= booking_escape(date('d M Y', strtotime($row['booking_date']))) ?></td>
                                <td>
                                    <span class="booking-status <?= booking_status_class($row['booking_status']) ?>">
                                        <?= booking_escape($row['booking_status']) ?>
                                    </span>
                                </td>
                                <td class="booking-notes-cell"><?= booking_escape($row['notes'] ?: '—') ?></td>
                                <td>
                                    <?= !empty($row['created_at']) ? booking_escape(date('d M Y, h:i A', strtotime($row['created_at']))) : '—' ?>
                                </td>
                                <td>
                                    <div class="booking-action-group">
                                        <?php if ($canEdit): ?>
                                            <a href="booking_customer.php?edit=<?= (int)$row['id'] ?>" class="booking-action" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($canStatus && $row['booking_status'] !== 'Confirmed'): ?>
                                            <form method="post" onsubmit="return confirm('Confirm this customer booking?');">
                                                <input type="hidden" name="csrf_token" value="<?= booking_escape($csrfToken) ?>">
                                                <input type="hidden" name="action" value="status">
                                                <input type="hidden" name="booking_id" value="<?= (int)$row['id'] ?>">
                                                <input type="hidden" name="booking_status" value="Confirmed">
                                                <button type="submit" class="booking-action success" title="Confirm">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($canStatus && $row['booking_status'] !== 'Cancelled'): ?>
                                            <form method="post" onsubmit="return confirm('Cancel this customer booking?');">
                                                <input type="hidden" name="csrf_token" value="<?= booking_escape($csrfToken) ?>">
                                                <input type="hidden" name="action" value="status">
                                                <input type="hidden" name="booking_id" value="<?= (int)$row['id'] ?>">
                                                <input type="hidden" name="booking_status" value="Cancelled">
                                                <button type="submit" class="booking-action warning" title="Cancel">
                                                    <i class="bi bi-ban"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($canDelete): ?>
                                            <form method="post" onsubmit="return confirm('Delete this booking?');">
                                                <input type="hidden" name="csrf_token" value="<?= booking_escape($csrfToken) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="booking_id" value="<?= (int)$row['id'] ?>">
                                                <button type="submit" class="booking-action danger" title="Delete">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="booking-empty-row">
                            <td colspan="9">No customer booking records found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <style>
        .booking-page-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:var(--section-gap,17px)}
        .booking-page-heading h1{margin:0;color:var(--heading);font-size:var(--page-heading-size,24px);font-weight:800;letter-spacing:-.025em}
        .booking-page-heading p{margin:7px 0 0;color:var(--secondary);font-size:var(--paragraph-size,11px)}
        .booking-btn{min-height:40px;display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:9px 14px;color:var(--text);background:var(--card-bg);border:1px solid var(--border);border-radius:var(--button-radius,8px);font-size:var(--button-text-size,10px);font-weight:750;text-decoration:none;cursor:pointer}
        .booking-btn.primary{color:#fff;background:var(--primary);border-color:var(--primary)}
        .booking-alert{display:flex;align-items:center;gap:9px;margin-bottom:var(--section-gap,17px);padding:12px 14px;border:1px solid;border-radius:10px;font-size:var(--paragraph-size,11px);font-weight:650}
        .booking-alert.success{color:#166534;background:#effcf3;border-color:#b7e7c3}.booking-alert.error{color:#991b1b;background:#fff3f3;border-color:#f0b9b9}
        .booking-stat-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:var(--summary-card-gap,15px);margin-bottom:var(--section-gap,17px)}
        .booking-stat-card{min-height:var(--summary-card-height,105px);display:flex;align-items:center;gap:13px;padding:var(--summary-card-padding-y,16px) var(--summary-card-padding-x,16px);background:var(--summary-card-bg,var(--card-bg));border:1px solid var(--summary-card-border,var(--border));border-radius:var(--summary-card-radius,var(--card-radius));box-shadow:var(--card-shadow)}
        .booking-stat-card>div{display:flex;flex-direction:column}.booking-stat-card small{color:var(--summary-label-color,var(--secondary));font-size:var(--summary-label-size,10px)}.booking-stat-card strong{margin-top:7px;color:var(--summary-value-color,var(--heading));font-size:var(--summary-value-size,22px);font-weight:800}
        .booking-stat-icon{flex:0 0 var(--summary-icon-box-size,44px);width:var(--summary-icon-box-size,44px);height:var(--summary-icon-box-size,44px);display:grid;place-items:center;border-radius:50%;font-size:var(--summary-icon-size,18px)}.booking-stat-icon.blue{color:var(--primary);background:color-mix(in srgb,var(--primary) 10%,var(--card-bg))}.booking-stat-icon.orange{color:var(--warning);background:color-mix(in srgb,var(--warning) 11%,var(--card-bg))}.booking-stat-icon.green{color:var(--success);background:color-mix(in srgb,var(--success) 10%,var(--card-bg))}.booking-stat-icon.red{color:var(--danger);background:color-mix(in srgb,var(--danger) 9%,var(--card-bg))}
        .booking-card{overflow:visible;margin-bottom:var(--section-gap,17px);background:var(--content-card-bg,var(--card-bg));border:1px solid var(--border);border-radius:var(--card-radius);box-shadow:var(--card-shadow)}
        .booking-card-header{min-height:66px;display:flex;align-items:center;justify-content:space-between;gap:15px;padding:var(--content-card-header-padding-y,14px) var(--content-card-header-padding-x,17px);border-bottom:1px solid var(--border)}.booking-card-header h2{margin:0;color:var(--heading);font-size:var(--section-heading-size,14px);font-weight:800}.booking-card-header p{margin:5px 0 0;color:var(--muted);font-size:var(--paragraph-size,11px)}
        .booking-form-body{padding:var(--content-card-body-padding-y,17px) var(--content-card-body-padding-x,18px)}.booking-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.booking-field{position:relative;min-width:0}.booking-field.full{grid-column:1/-1}.booking-field label{display:block;margin-bottom:7px;color:var(--secondary);font-size:var(--label-size,10px);font-weight:700}.booking-field label span{color:var(--danger)}.booking-field input,.booking-field select,.booking-field textarea{width:100%;min-height:42px;padding:10px 12px;color:var(--input-text);background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--input-radius);outline:0;font-size:var(--label-size,10px)}.booking-field textarea{min-height:86px;resize:vertical}.booking-field small{display:block;margin-top:6px;color:var(--muted);font-size:9px}.booking-field input:focus,.booking-field select:focus,.booking-field textarea:focus{border-color:var(--input-focus);box-shadow:0 0 0 3px color-mix(in srgb,var(--input-focus) 10%,transparent)}
        .booking-scheme-info{display:none;margin-top:8px;padding:11px 12px;color:var(--secondary);background:color-mix(in srgb,var(--primary) 5%,var(--card-bg));border:1px solid color-mix(in srgb,var(--primary) 18%,var(--border));border-radius:9px;font-size:var(--paragraph-size,10px);line-height:1.65}
        .booking-form-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:16px;padding-top:15px;border-top:1px solid var(--border)}
        .booking-customer-picker{position:relative}.booking-customer-picker>i{position:absolute;top:13px;left:12px;color:var(--muted);z-index:2}.booking-customer-picker input{padding-left:36px;padding-right:36px}.booking-customer-picker button{position:absolute;top:7px;right:7px;width:28px;height:28px;display:none;place-items:center;color:var(--muted);background:transparent;border:0;border-radius:6px;cursor:pointer}.booking-customer-options{position:absolute;top:calc(100% + 5px);left:0;right:0;z-index:1000;max-height:280px;display:none;overflow-y:auto;background:var(--card-bg);border:1px solid var(--border);border-radius:10px;box-shadow:0 14px 32px rgba(15,23,42,.14)}.booking-customer-option{width:100%;display:flex;align-items:center;gap:10px;padding:11px 12px;color:var(--text);background:transparent;border:0;border-bottom:1px solid var(--border);text-align:left;cursor:pointer}.booking-customer-option:last-child{border-bottom:0}.booking-customer-option:hover{background:color-mix(in srgb,var(--primary) 6%,var(--card-bg))}.booking-customer-option>span{flex:0 0 34px;width:34px;height:34px;display:grid;place-items:center;color:var(--primary);background:color-mix(in srgb,var(--primary) 10%,var(--card-bg));border-radius:9px;font-size:10px;font-weight:800}.booking-customer-option>div{min-width:0;display:flex;flex-direction:column}.booking-customer-option strong{color:var(--heading);font-size:var(--table-text-size,10px)}.booking-customer-option small{margin-top:3px;color:var(--muted);font-size:9px}.booking-option-empty{padding:18px;color:var(--muted);text-align:center;font-size:10px}.booking-selected-customer{display:none;align-items:center;gap:10px;margin-top:8px;padding:10px 11px;background:color-mix(in srgb,var(--success) 7%,var(--card-bg));border:1px solid color-mix(in srgb,var(--success) 22%,var(--border));border-radius:9px}.booking-selected-customer>span{flex:0 0 34px;width:34px;height:34px;display:grid;place-items:center;color:var(--success);background:var(--card-bg);border-radius:9px;font-size:10px;font-weight:800}.booking-selected-customer>div{display:flex;flex-direction:column}.booking-selected-customer strong{color:var(--heading);font-size:10px}.booking-selected-customer small{margin-top:3px;color:var(--muted);font-size:9px}
        .booking-list-heading{flex-wrap:wrap}.booking-table-search{position:relative;min-width:245px}.booking-table-search i{position:absolute;top:50%;left:12px;color:var(--muted);transform:translateY(-50%)}.booking-table-search input{width:100%;min-height:40px;padding:9px 12px 9px 35px;color:var(--input-text);background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--input-radius);outline:0}
        .booking-filter-grid{display:grid;grid-template-columns:repeat(4,minmax(140px,1fr)) auto;gap:10px;align-items:end;padding:15px 17px;background:color-mix(in srgb,var(--page-bg) 55%,var(--card-bg));border-bottom:1px solid var(--border)}
        .booking-table-wrap{overflow-x:auto}.booking-table{width:100%;min-width:1120px;border-collapse:collapse}.booking-table th,.booking-table td{padding:12px 13px;color:var(--secondary);text-align:left;vertical-align:middle;border-bottom:1px solid var(--border);font-size:var(--table-text-size,10px);line-height:1.45}.booking-table th{color:var(--heading);background:color-mix(in srgb,var(--page-bg) 57%,var(--card-bg));font-weight:750;white-space:nowrap}.booking-table tbody tr:hover{background:color-mix(in srgb,var(--primary) 3%,var(--card-bg))}.booking-customer-cell{display:flex;align-items:center;gap:10px}.booking-customer-cell>span{flex:0 0 36px;width:36px;height:36px;display:grid;place-items:center;color:var(--primary);background:color-mix(in srgb,var(--primary) 9%,var(--card-bg));border-radius:9px;font-size:10px;font-weight:800}.booking-customer-cell>div{display:flex;flex-direction:column}.booking-customer-cell strong,.booking-table td>strong{color:var(--heading);font-size:10px}.booking-customer-cell small,.booking-subtext{display:block;margin-top:4px;color:var(--muted);font-size:9px}.booking-status{display:inline-flex;padding:5px 8px;border-radius:999px;font-size:9px;font-weight:750}.booking-status.pending{color:#9a6700;background:#fff5cf}.booking-status.confirmed{color:#166534;background:#dcfce7}.booking-status.cancelled{color:#991b1b;background:#fee2e2}.booking-notes-cell{max-width:210px;white-space:normal}.booking-action-group{display:flex;align-items:center;gap:5px}.booking-action-group form{margin:0}.booking-action{width:31px;height:31px;display:grid;place-items:center;color:var(--secondary);background:var(--card-bg);border:1px solid var(--border);border-radius:8px;text-decoration:none;cursor:pointer}.booking-action.success{color:var(--success)}.booking-action.warning{color:var(--warning)}.booking-action.danger{color:var(--danger)}.booking-action:hover{background:color-mix(in srgb,var(--primary) 6%,var(--card-bg));border-color:color-mix(in srgb,var(--primary) 25%,var(--border))}.booking-empty-row td{padding:34px;text-align:center;color:var(--muted)}
        @media(max-width:1180px){.booking-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.booking-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.booking-filter-grid .booking-btn{width:100%}}
        @media(max-width:760px){.booking-page-heading{flex-direction:column}.booking-page-heading .booking-btn{width:100%}.booking-form-grid,.booking-filter-grid{grid-template-columns:1fr}.booking-form-actions{flex-direction:column-reverse}.booking-form-actions>*{width:100%}.booking-table-search{width:100%;min-width:0}}
        @media(max-width:520px){.booking-stat-grid{grid-template-columns:1fr}}
    </style>

    <script>
    (function () {
        'use strict';

        var customers = <?= json_encode($customersForJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        var selectedCustomerId = String(<?= $selectedCustomerId ?> || '');
        var customerInput = document.getElementById('customer_search');
        var customerIdInput = document.getElementById('customer_id');
        var optionsBox = document.getElementById('customerOptions');
        var selectedBox = document.getElementById('selectedCustomerBox');
        var clearCustomerButton = document.getElementById('clearCustomerButton');
        var schemeSelect = document.getElementById('scheme_id');
        var schemeInfo = document.getElementById('bookingSchemeInfo');
        var customerHelp = document.getElementById('customerPickerHelp');
        var bookingForm = document.getElementById('bookingForm');
        var saveButton = document.getElementById('saveBookingButton');

        function escapeHtml(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function initials(name) {
            var cleaned = String(name || '').replace(/[^A-Za-z0-9]/g, '');
            return cleaned.substring(0, 2).toUpperCase() || 'CU';
        }

        function findCustomer(id) {
            id = String(id || '');

            for (var index = 0; index < customers.length; index++) {
                if (String(customers[index].id) === id) {
                    return customers[index];
                }
            }

            return null;
        }

        function renderSelectedCustomer() {
            var customer = findCustomer(selectedCustomerId);

            if (!selectedBox || !customerIdInput || !customerInput) {
                return;
            }

            if (!customer) {
                customerIdInput.value = '';
                selectedBox.style.display = 'none';
                selectedBox.innerHTML = '';
                clearCustomerButton.style.display = 'none';
                return;
            }

            customerIdInput.value = customer.id;
            customerInput.value = customer.name;
            clearCustomerButton.style.display = 'grid';
            selectedBox.style.display = 'flex';
            selectedBox.innerHTML =
                '<span>' + initials(customer.name) + '</span>' +
                '<div><strong>' + escapeHtml(customer.name) + '</strong>' +
                '<small>' + escapeHtml(customer.code || 'No code') + ' · ' +
                escapeHtml(customer.phone || 'No phone') + '</small></div>';
        }

        function customerMatches(customer, query) {
            var haystack = [
                customer.name,
                customer.code,
                customer.phone,
                customer.city,
                customer.state,
                customer.aadhar
            ].join(' ').toLowerCase();

            return haystack.indexOf(query) !== -1;
        }

        function renderCustomerOptions() {
            if (!optionsBox || !customerInput || !schemeSelect) {
                return;
            }

            if (!schemeSelect.value) {
                optionsBox.style.display = 'none';
                optionsBox.innerHTML = '';
                customerInput.disabled = true;
                customerHelp.textContent = 'Select a scheme before selecting the customer.';
                return;
            }

            customerInput.disabled = false;
            customerHelp.textContent = 'Type in the same input to search and select a customer.';

            var query = customerInput.value.trim().toLowerCase();
            var filtered = customers.filter(function (customer) {
                return query === '' || customerMatches(customer, query);
            }).slice(0, 80);

            if (filtered.length === 0) {
                optionsBox.innerHTML = '<div class="booking-option-empty">No matching customers found.</div>';
                optionsBox.style.display = 'block';
                return;
            }

            var html = '';
            filtered.forEach(function (customer) {
                var location = [customer.city, customer.state].filter(Boolean).join(', ');

                html += '<button type="button" class="booking-customer-option" data-customer-id="' + customer.id + '">';
                html += '<span>' + initials(customer.name) + '</span>';
                html += '<div><strong>' + escapeHtml(customer.name) + '</strong>';
                html += '<small>' + escapeHtml(customer.code || 'No code') + ' · ' + escapeHtml(customer.phone || 'No phone');
                html += location ? ' · ' + escapeHtml(location) : '';
                html += '</small></div></button>';
            });

            optionsBox.innerHTML = html;
            optionsBox.style.display = 'block';
        }

        function clearSelectedCustomer() {
            selectedCustomerId = '';
            customerIdInput.value = '';
            customerInput.value = '';
            renderSelectedCustomer();
            renderCustomerOptions();
            customerInput.focus();
        }

        function updateSchemeInfo() {
            if (!schemeSelect || !schemeInfo) {
                return;
            }

            var option = schemeSelect.options[schemeSelect.selectedIndex];

            if (!option || !option.value) {
                schemeInfo.style.display = 'none';
                schemeInfo.innerHTML = '';
                clearSelectedCustomer();
                renderCustomerOptions();
                return;
            }

            var amount = parseFloat(option.getAttribute('data-amount') || '0');
            var limit = parseInt(option.getAttribute('data-limit') || '0', 10);
            var confirmed = parseInt(option.getAttribute('data-confirmed') || '0', 10);
            var available = Math.max(0, limit - confirmed);
            var frequency = option.getAttribute('data-frequency') || 'Monthly';
            var duration = parseInt(option.getAttribute('data-duration') || '0', 10);
            var start = option.getAttribute('data-start') || '—';

            schemeInfo.innerHTML =
                '<strong>Scheme Amount:</strong> ₹' + amount.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) +
                ' &nbsp; | &nbsp; <strong>Confirmed:</strong> ' + confirmed + '/' + limit +
                ' &nbsp; | &nbsp; <strong>Available:</strong> ' + available +
                ' &nbsp; | &nbsp; <strong>Duration:</strong> ' + duration + ' ' + (frequency === 'Weekly' ? 'weeks' : 'months') +
                ' &nbsp; | &nbsp; <strong>Start Date:</strong> ' + escapeHtml(start);
            schemeInfo.style.display = 'block';
            renderCustomerOptions();
        }

        if (schemeSelect) {
            schemeSelect.addEventListener('change', updateSchemeInfo);
        }

        if (customerInput) {
            customerInput.addEventListener('focus', renderCustomerOptions);
            customerInput.addEventListener('input', function () {
                if (selectedCustomerId) {
                    selectedCustomerId = '';
                    customerIdInput.value = '';
                    selectedBox.style.display = 'none';
                    clearCustomerButton.style.display = customerInput.value ? 'grid' : 'none';
                }
                renderCustomerOptions();
            });
        }

        if (optionsBox) {
            optionsBox.addEventListener('click', function (event) {
                var button = event.target.closest('[data-customer-id]');

                if (!button) {
                    return;
                }

                selectedCustomerId = String(button.getAttribute('data-customer-id'));
                renderSelectedCustomer();
                optionsBox.style.display = 'none';
            });
        }

        if (clearCustomerButton) {
            clearCustomerButton.addEventListener('click', clearSelectedCustomer);
        }

        document.addEventListener('click', function (event) {
            var picker = document.getElementById('bookingCustomerPicker');

            if (picker && !picker.contains(event.target)) {
                optionsBox.style.display = 'none';
            }
        });

        if (bookingForm) {
            bookingForm.addEventListener('submit', function (event) {
                if (!schemeSelect.value) {
                    event.preventDefault();
                    alert('Select a scheme.');
                    schemeSelect.focus();
                    return;
                }

                if (!customerIdInput.value) {
                    event.preventDefault();
                    alert('Search and select a customer.');
                    customerInput.focus();
                    return;
                }

                saveButton.disabled = true;
                saveButton.innerHTML = '<span class="booking-spinner"></span> Processing...';
            });
        }

        renderSelectedCustomer();
        updateSchemeInfo();

        var bookingSearch = document.getElementById('booking_search');
        var schemeFilter = document.getElementById('scheme_filter');
        var statusFilter = document.getElementById('status_filter');
        var fromDate = document.getElementById('from_date');
        var toDate = document.getElementById('to_date');
        var resetFilters = document.getElementById('resetBookingFilters');
        var table = document.getElementById('bookingTable');
        var visibleCount = document.getElementById('visibleBookingCount');

        function applyFilters() {
            if (!table) {
                return;
            }

            var search = String(bookingSearch.value || '').trim().toLowerCase();
            var scheme = String(schemeFilter.value || '');
            var status = String(statusFilter.value || '').toLowerCase();
            var from = String(fromDate.value || '');
            var to = String(toDate.value || '');
            var rows = table.querySelectorAll('tbody tr:not(.booking-empty-row)');
            var visible = 0;

            rows.forEach(function (row) {
                var rowScheme = String(row.getAttribute('data-scheme') || '');
                var rowStatus = String(row.getAttribute('data-status') || '').toLowerCase();
                var rowDate = String(row.getAttribute('data-date') || '');
                var rowText = row.textContent.toLowerCase();
                var show =
                    (!scheme || rowScheme === scheme)
                    && (!status || rowStatus === status)
                    && (!from || rowDate >= from)
                    && (!to || rowDate <= to)
                    && (!search || rowText.indexOf(search) !== -1);

                row.style.display = show ? '' : 'none';

                if (show) {
                    visible += 1;
                    var serial = row.querySelector('.serial-cell');
                    if (serial) {
                        serial.textContent = visible;
                    }
                }
            });

            var existingEmpty = table.querySelector('.booking-filter-empty');

            if (visible === 0 && rows.length > 0) {
                if (!existingEmpty) {
                    existingEmpty = document.createElement('tr');
                    existingEmpty.className = 'booking-empty-row booking-filter-empty';
                    existingEmpty.innerHTML = '<td colspan="9">No matching customer booking records found.</td>';
                    table.querySelector('tbody').appendChild(existingEmpty);
                }
                existingEmpty.style.display = '';
            } else if (existingEmpty) {
                existingEmpty.style.display = 'none';
            }

            if (visibleCount) {
                visibleCount.textContent = visible.toLocaleString('en-IN');
            }
        }

        [bookingSearch, schemeFilter, statusFilter, fromDate, toDate].forEach(function (control) {
            if (!control) {
                return;
            }
            control.addEventListener(control.tagName === 'INPUT' ? 'input' : 'change', applyFilters);
            control.addEventListener('change', applyFilters);
        });

        if (resetFilters) {
            resetFilters.addEventListener('click', function () {
                bookingSearch.value = '';
                schemeFilter.value = '';
                statusFilter.value = '';
                fromDate.value = '';
                toDate.value = '';
                applyFilters();
            });
        }

        applyFilters();
    })();
    </script>

    <style>
        .booking-spinner{width:14px;height:14px;display:inline-block;border:2px solid rgba(255,255,255,.45);border-top-color:#fff;border-radius:50%;animation:booking-spin .75s linear infinite}@keyframes booking-spin{to{transform:rotate(360deg)}}
    </style>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
