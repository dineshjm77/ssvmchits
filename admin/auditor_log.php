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
require_once __DIR__ . '/includes/audit-log.php';

$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);

if (!function_exists('al_h')) {
    function al_h($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('al_business_id')) {
    function al_business_id(): int
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('al_branch_id')) {
    function al_branch_id(): int
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

if (!function_exists('al_is_admin')) {
    function al_is_admin(): bool
    {
        return (
            !empty($_SESSION['is_business_admin']) ||
            !empty($_SESSION['business_user']['is_business_admin']) ||
            !empty($_SESSION['is_super_admin']) ||
            !empty($_SESSION['platform_user']['is_super_admin'])
        );
    }
}

if (!function_exists('al_can')) {
    function al_can(PDO $pdo, string $permission): bool
    {
        if (al_is_admin()) {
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

if (!function_exists('al_has_all_branch_access')) {
    function al_has_all_branch_access(): bool
    {
        if (function_exists('business_user_has_all_branch_access')) {
            return (bool)business_user_has_all_branch_access();
        }

        return al_is_admin();
    }
}

if (!function_exists('al_table_exists')) {
    function al_table_exists(PDO $pdo, string $table): bool
    {
        try {
            $statement = $pdo->query(
                'SHOW TABLES LIKE ' . $pdo->quote($table)
            );

            return (bool)$statement->fetchColumn();
        } catch (Throwable $exception) {
            return false;
        }
    }
}

if (!function_exists('al_columns')) {
    function al_columns(PDO $pdo, string $table): array
    {
        $columns = array();

        try {
            $safeTable = str_replace('`', '``', $table);
            $rows = $pdo->query("SHOW COLUMNS FROM `{$safeTable}`")
                ->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $columns[(string)$row['Field']] = true;
            }
        } catch (Throwable $exception) {
            return array();
        }

        return $columns;
    }
}

if (!function_exists('al_valid_date')) {
    function al_valid_date($value, string $fallback = ''): string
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

if (!function_exists('al_action_label')) {
    function al_action_label($action): string
    {
        $action = strtolower(trim((string)$action));

        $labels = array(
            'create' => 'Created',
            'insert' => 'Created',
            'add' => 'Added',
            'update' => 'Updated',
            'edit' => 'Edited',
            'delete' => 'Deleted',
            'remove' => 'Removed',
            'view' => 'Viewed',
            'login' => 'Login',
            'logout' => 'Logout',
            'collect' => 'Collected',
            'payment' => 'Payment',
            'approve' => 'Approved',
            'reject' => 'Rejected',
            'restore' => 'Restored',
            'export' => 'Exported',
            'download' => 'Downloaded',
            'backup' => 'Backup',
            'status' => 'Status Changed'
        );

        return $labels[$action] ?? ucwords(str_replace(array('-', '_'), ' ', $action));
    }
}

if (!function_exists('al_action_class')) {
    function al_action_class($action): string
    {
        $action = strtolower(trim((string)$action));

        if (in_array($action, array('create', 'insert', 'add', 'approve', 'restore'), true)) {
            return 'success';
        }

        if (in_array($action, array('update', 'edit', 'status', 'collect', 'payment'), true)) {
            return 'warning';
        }

        if (in_array($action, array('delete', 'remove', 'reject'), true)) {
            return 'danger';
        }

        if (in_array($action, array('login', 'logout', 'view'), true)) {
            return 'info';
        }

        return 'neutral';
    }
}

if (!function_exists('al_json_pretty')) {
    function al_json_pretty($value): string
    {
        $value = trim((string)$value);

        if ($value === '') {
            return '';
        }

        $decoded = json_decode($value, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $value;
        }

        return (string)json_encode(
            $decoded,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );
    }
}

if (!function_exists('al_build_filters')) {
    function al_build_filters(
        int $businessId,
        bool $allBranchAccess,
        int $currentBranchId,
        array $filters
    ): array {
        $where = array('l.business_id = ?');
        $params = array($businessId);

        if ($allBranchAccess) {
            if ((int)$filters['branch_id'] > 0) {
                $where[] = 'l.branch_id = ?';
                $params[] = (int)$filters['branch_id'];
            }
        } elseif ($currentBranchId > 0) {
            $where[] = 'l.branch_id = ?';
            $params[] = $currentBranchId;
        }

        if ($filters['from_date'] !== '') {
            $where[] = 'DATE(l.created_at) >= ?';
            $params[] = $filters['from_date'];
        }

        if ($filters['to_date'] !== '') {
            $where[] = 'DATE(l.created_at) <= ?';
            $params[] = $filters['to_date'];
        }

        if ((int)$filters['user_id'] > 0) {
            $where[] = 'l.user_id = ?';
            $params[] = (int)$filters['user_id'];
        }

        if ($filters['action'] !== '') {
            $where[] = 'l.action = ?';
            $params[] = $filters['action'];
        }

        if ($filters['module'] !== '') {
            $where[] = 'l.module = ?';
            $params[] = $filters['module'];
        }

        if ($filters['search'] !== '') {
            $search = '%' . $filters['search'] . '%';
            $where[] = "(
                l.user_name LIKE ?
                OR l.user_role LIKE ?
                OR l.action LIKE ?
                OR l.module LIKE ?
                OR l.entity_type LIKE ?
                OR l.entity_id LIKE ?
                OR l.description LIKE ?
                OR l.ip_address LIKE ?
                OR l.request_uri LIKE ?
            )";

            for ($i = 0; $i < 9; $i++) {
                $params[] = $search;
            }
        }

        return array($where, $params);
    }
}

$hasAccess = (
    al_is_admin() ||
    al_can($pdo, 'auditor_log.view') ||
    al_can($pdo, 'audit_logs.view') ||
    al_can($pdo, 'settings.manage')
);

if (!$hasAccess) {
    http_response_code(403);
    exit('You do not have permission to view the auditor log.');
}

$businessId = al_business_id();
$currentBranchId = al_branch_id();
$allBranchAccess = al_has_all_branch_access();

if ($businessId <= 0) {
    http_response_code(400);
    exit('Select a valid business before opening the auditor log.');
}

$tableReady = true;
$setupError = '';

try {
    audit_log_table_install($pdo);
} catch (Throwable $exception) {
    $tableReady = false;
    $setupError = $exception->getMessage();
}

$today = date('Y-m-d');
$period = trim((string)($_GET['period'] ?? 'today'));
$allowedPeriods = array(
    'today',
    'yesterday',
    'week',
    'month',
    'between',
    'all'
);

if (!in_array($period, $allowedPeriods, true)) {
    $period = 'today';
}

$fromDate = al_valid_date($_GET['from_date'] ?? '', $today);
$toDate = al_valid_date($_GET['to_date'] ?? '', $today);

if ($period === 'today') {
    $fromDate = $today;
    $toDate = $today;
} elseif ($period === 'yesterday') {
    $fromDate = date('Y-m-d', strtotime('-1 day'));
    $toDate = $fromDate;
} elseif ($period === 'week') {
    $fromDate = date('Y-m-d', strtotime('monday this week'));
    $toDate = date('Y-m-d', strtotime('sunday this week'));
} elseif ($period === 'month') {
    $fromDate = date('Y-m-01');
    $toDate = date('Y-m-t');
} elseif ($period === 'all') {
    $fromDate = '';
    $toDate = '';
} elseif ($fromDate > $toDate) {
    $temporaryDate = $fromDate;
    $fromDate = $toDate;
    $toDate = $temporaryDate;
}

$filters = array(
    'period' => $period,
    'from_date' => $fromDate,
    'to_date' => $toDate,
    'branch_id' => max(0, (int)($_GET['branch_id'] ?? 0)),
    'user_id' => max(0, (int)($_GET['user_id'] ?? 0)),
    'action' => trim((string)($_GET['action'] ?? '')),
    'module' => trim((string)($_GET['module'] ?? '')),
    'search' => trim((string)($_GET['search'] ?? ''))
);

$branchJoin = '';
$branchSelect = "CONCAT('Branch #', COALESCE(l.branch_id, 0)) AS branch_name";
$branches = array();

if ($allBranchAccess && al_table_exists($pdo, 'branches')) {
    $branchColumns = al_columns($pdo, 'branches');
    $branchNameColumn = isset($branchColumns['branch_name'])
        ? 'branch_name'
        : (isset($branchColumns['name']) ? 'name' : '');

    if ($branchNameColumn !== '') {
        $branchJoin = "
            LEFT JOIN branches br
                ON br.id = l.branch_id
               AND br.business_id = l.business_id
        ";

        $branchSelect = "
            COALESCE(
                br.`{$branchNameColumn}`,
                CONCAT('Branch #', COALESCE(l.branch_id, 0))
            ) AS branch_name
        ";

        try {
            $branchStatement = $pdo->prepare("
                SELECT
                    id,
                    `{$branchNameColumn}` AS branch_name
                FROM branches
                WHERE business_id = ?
                ORDER BY `{$branchNameColumn}` ASC
            ");
            $branchStatement->execute(array($businessId));
            $branches = $branchStatement->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $exception) {
            $branches = array();
        }
    }
}

$users = array();
$actions = array();
$modules = array();
$rows = array();
$totalLogs = 0;
$todayLogs = 0;
$deleteLogs = 0;
$activeUsers = 0;
$errorMessage = $setupError;

if ($tableReady) {
    try {
        $selectorWhere = array('business_id = ?');
        $selectorParams = array($businessId);

        if (!$allBranchAccess && $currentBranchId > 0) {
            $selectorWhere[] = 'branch_id = ?';
            $selectorParams[] = $currentBranchId;
        }

        $userStatement = $pdo->prepare("
            SELECT DISTINCT
                user_id,
                COALESCE(NULLIF(user_name, ''), 'System') AS user_name
            FROM business_audit_logs
            WHERE " . implode(' AND ', $selectorWhere) . "
              AND user_id IS NOT NULL
            ORDER BY user_name ASC
        ");
        $userStatement->execute($selectorParams);
        $users = $userStatement->fetchAll(PDO::FETCH_ASSOC);

        $actionStatement = $pdo->prepare("
            SELECT DISTINCT action
            FROM business_audit_logs
            WHERE " . implode(' AND ', $selectorWhere) . "
              AND action <> ''
            ORDER BY action ASC
        ");
        $actionStatement->execute($selectorParams);
        $actions = $actionStatement->fetchAll(PDO::FETCH_COLUMN);

        $moduleStatement = $pdo->prepare("
            SELECT DISTINCT module
            FROM business_audit_logs
            WHERE " . implode(' AND ', $selectorWhere) . "
              AND module <> ''
            ORDER BY module ASC
        ");
        $moduleStatement->execute($selectorParams);
        $modules = $moduleStatement->fetchAll(PDO::FETCH_COLUMN);

        list($where, $params) = al_build_filters(
            $businessId,
            $allBranchAccess,
            $currentBranchId,
            $filters
        );

        $statement = $pdo->prepare("
            SELECT
                l.*,
                {$branchSelect}
            FROM business_audit_logs l
            {$branchJoin}
            WHERE " . implode(' AND ', $where) . "
            ORDER BY l.created_at DESC, l.id DESC
            LIMIT 5000
        ");
        $statement->execute($params);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        $summaryWhere = array('business_id = ?');
        $summaryParams = array($businessId);

        if (!$allBranchAccess && $currentBranchId > 0) {
            $summaryWhere[] = 'branch_id = ?';
            $summaryParams[] = $currentBranchId;
        } elseif ($allBranchAccess && $filters['branch_id'] > 0) {
            $summaryWhere[] = 'branch_id = ?';
            $summaryParams[] = $filters['branch_id'];
        }

        $summaryStatement = $pdo->prepare("
            SELECT
                COUNT(*) AS total_logs,
                SUM(DATE(created_at) = CURDATE()) AS today_logs,
                SUM(
                    LOWER(action)
                    IN ('delete', 'remove', 'reject')
                ) AS delete_logs,
                COUNT(
                    DISTINCT CASE
                        WHEN DATE(created_at) = CURDATE()
                        THEN user_id
                        ELSE NULL
                    END
                ) AS active_users
            FROM business_audit_logs
            WHERE " . implode(' AND ', $summaryWhere)
        );
        $summaryStatement->execute($summaryParams);
        $summary = $summaryStatement->fetch(PDO::FETCH_ASSOC) ?: array();

        $totalLogs = (int)($summary['total_logs'] ?? 0);
        $todayLogs = (int)($summary['today_logs'] ?? 0);
        $deleteLogs = (int)($summary['delete_logs'] ?? 0);
        $activeUsers = (int)($summary['active_users'] ?? 0);
    } catch (Throwable $exception) {
        $errorMessage = 'Unable to load auditor logs: ' . $exception->getMessage();
    }
}

if (isset($_GET['export']) && $_GET['export'] === 'csv' && $tableReady) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $filename = 'auditor_log_' . date('Ymd_His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header(
        'Content-Disposition: attachment; filename="' .
        $filename .
        '"'
    );

    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, array(
        'Log ID',
        'Date',
        'Time',
        'Branch',
        'User',
        'Role',
        'Action',
        'Module',
        'Entity Type',
        'Entity ID',
        'Description',
        'IP Address',
        'Request Method',
        'Request URI'
    ));

    foreach ($rows as $row) {
        $timestamp = strtotime((string)$row['created_at']);

        fputcsv($output, array(
            $row['id'],
            $timestamp ? date('d-m-Y', $timestamp) : '',
            $timestamp ? date('h:i:s A', $timestamp) : '',
            $row['branch_name'],
            $row['user_name'],
            $row['user_role'],
            al_action_label($row['action']),
            $row['module'],
            $row['entity_type'],
            $row['entity_id'],
            $row['description'],
            $row['ip_address'],
            $row['request_method'],
            $row['request_uri']
        ));
    }

    fclose($output);
    exit;
}

$queryData = $filters;
$queryData['export'] = 'csv';

$pageTitle = 'Auditor Log';
$pageHeading = 'Auditor Log';

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content audit-page">
        <section class="audit-heading">
            <div>
                <h1>
                    <i class="bi bi-shield-check"></i>
                    Auditor Log
                </h1>
                <p>
                    Review user activity, data changes, payment operations,
                    security events and system actions.
                </p>
            </div>

            <div class="audit-heading-actions">
                <button
                    type="button"
                    class="audit-button success"
                    onclick="window.print()"
                >
                    <i class="bi bi-printer-fill"></i>
                    Print
                </button>

                <a
                    href="?<?= al_h(http_build_query($queryData)) ?>"
                    class="audit-button primary"
                >
                    <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                    Export CSV
                </a>
            </div>
        </section>

        <?php if ($errorMessage !== ''): ?>
            <div class="audit-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <div>
                    <strong>Auditor log could not be loaded.</strong>
                    <span><?= al_h($errorMessage) ?></span>

                    <?php if (!$tableReady): ?>
                        <small>
                            Run <b>auditor-log-install.sql</b> once in phpMyAdmin.
                        </small>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <section class="audit-summary-grid">
            <article class="audit-summary-card blue">
                <span><i class="bi bi-list-ul"></i></span>
                <div>
                    <small>Total Logged Events</small>
                    <strong><?= number_format($totalLogs) ?></strong>
                </div>
            </article>

            <article class="audit-summary-card green">
                <span><i class="bi bi-calendar-check-fill"></i></span>
                <div>
                    <small>Today's Events</small>
                    <strong><?= number_format($todayLogs) ?></strong>
                </div>
            </article>

            <article class="audit-summary-card purple">
                <span><i class="bi bi-person-check-fill"></i></span>
                <div>
                    <small>Today's Active Users</small>
                    <strong><?= number_format($activeUsers) ?></strong>
                </div>
            </article>

            <article class="audit-summary-card red">
                <span><i class="bi bi-trash3-fill"></i></span>
                <div>
                    <small>Delete / Reject Events</small>
                    <strong><?= number_format($deleteLogs) ?></strong>
                </div>
            </article>
        </section>

        <section class="audit-card filter-card">
            <div class="audit-card-header">
                <div>
                    <h2>
                        <i class="bi bi-funnel-fill"></i>
                        Live Auditor Log Filters
                    </h2>
                    <p>
                        Filters reload automatically. No Apply button is required.
                    </p>
                </div>

                <a
                    href="<?= al_h(basename($_SERVER['PHP_SELF'])) ?>"
                    class="audit-button neutral"
                >
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Reset
                </a>
            </div>

            <form
                method="get"
                id="auditFilterForm"
                class="audit-filter-grid"
                autocomplete="off"
                onsubmit="return false;"
            >
                <div class="audit-field">
                    <label for="period">Period</label>
                    <select
                        name="period"
                        id="period"
                        onchange="auditPeriodChanged()"
                    >
                        <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>
                            Today
                        </option>
                        <option value="yesterday" <?= $period === 'yesterday' ? 'selected' : '' ?>>
                            Yesterday
                        </option>
                        <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>
                            This Week
                        </option>
                        <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>
                            This Month
                        </option>
                        <option value="between" <?= $period === 'between' ? 'selected' : '' ?>>
                            Between Dates
                        </option>
                        <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>
                            All
                        </option>
                    </select>
                </div>

                <div class="audit-field">
                    <label for="from_date">From Date</label>
                    <input
                        type="date"
                        name="from_date"
                        id="from_date"
                        value="<?= al_h($fromDate) ?>"
                        onchange="auditDateChanged()"
                    >
                </div>

                <div class="audit-field">
                    <label for="to_date">To Date</label>
                    <input
                        type="date"
                        name="to_date"
                        id="to_date"
                        value="<?= al_h($toDate) ?>"
                        onchange="auditDateChanged()"
                    >
                </div>

                <?php if ($allBranchAccess && $branches): ?>
                    <div class="audit-field">
                        <label for="branch_id">Branch</label>
                        <select
                            name="branch_id"
                            id="branch_id"
                            onchange="auditReloadNow()"
                        >
                            <option value="0">All Branches</option>

                            <?php foreach ($branches as $branch): ?>
                                <option
                                    value="<?= (int)$branch['id'] ?>"
                                    <?= $filters['branch_id'] === (int)$branch['id'] ? 'selected' : '' ?>
                                >
                                    <?= al_h($branch['branch_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="audit-field">
                    <label for="user_id">User</label>
                    <select
                        name="user_id"
                        id="user_id"
                        onchange="auditReloadNow()"
                    >
                        <option value="0">All Users</option>

                        <?php foreach ($users as $user): ?>
                            <option
                                value="<?= (int)$user['user_id'] ?>"
                                <?= $filters['user_id'] === (int)$user['user_id'] ? 'selected' : '' ?>
                            >
                                <?= al_h($user['user_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="audit-field">
                    <label for="action">Action</label>
                    <select
                        name="action"
                        id="action"
                        onchange="auditReloadNow()"
                    >
                        <option value="">All Actions</option>

                        <?php foreach ($actions as $action): ?>
                            <option
                                value="<?= al_h($action) ?>"
                                <?= $filters['action'] === $action ? 'selected' : '' ?>
                            >
                                <?= al_h(al_action_label($action)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="audit-field">
                    <label for="module">Module</label>
                    <select
                        name="module"
                        id="module"
                        onchange="auditReloadNow()"
                    >
                        <option value="">All Modules</option>

                        <?php foreach ($modules as $module): ?>
                            <option
                                value="<?= al_h($module) ?>"
                                <?= $filters['module'] === $module ? 'selected' : '' ?>
                            >
                                <?= al_h(ucwords(str_replace(array('-', '_'), ' ', $module))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="audit-field search-field">
                    <label for="search">Search</label>
                    <input
                        type="search"
                        name="search"
                        id="search"
                        value="<?= al_h($filters['search']) ?>"
                        placeholder="User, module, entity, description, IP or URL"
                        oninput="auditSearchChanged(this.value)"
                    >
                </div>

                <div class="audit-live-note" id="auditLiveStatus">
                    <i class="bi bi-lightning-charge-fill"></i>
                    <span>Filters update automatically</span>
                </div>
            </form>
        </section>

        <section class="audit-card">
            <div class="audit-card-header">
                <div>
                    <h2>
                        <i class="bi bi-clock-history"></i>
                        Audit Event Timeline
                    </h2>
                    <p>
                        Showing the latest 5,000 events matching the selected filters.
                    </p>
                </div>

                <span class="audit-pill">
                    <span id="visibleAuditCount"><?= number_format(count($rows)) ?></span>
                    Records
                </span>
            </div>

            <div class="audit-table-toolbar">
                <label>
                    Show
                    <select id="auditPageSize">
                        <option value="10">10</option>
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>

                <div>
                    <span>Search current records:</span>
                    <input type="search" id="auditLiveSearch">
                </div>
            </div>

            <div class="audit-table-wrap">
                <table class="audit-table" id="auditLogTable">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Date & Time</th>
                        <th>User</th>
                        <th>Branch</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Entity</th>
                        <th>Description</th>
                        <th>IP Address</th>
                        <th class="no-print">View</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($rows): ?>
                        <?php foreach ($rows as $index => $row): ?>
                            <?php
                            $payload = base64_encode(
                                json_encode(
                                    array(
                                        'id' => $row['id'],
                                        'created_at' => $row['created_at'],
                                        'branch_name' => $row['branch_name'],
                                        'user_name' => $row['user_name'],
                                        'user_role' => $row['user_role'],
                                        'action' => al_action_label($row['action']),
                                        'action_key' => $row['action'],
                                        'module' => $row['module'],
                                        'entity_type' => $row['entity_type'],
                                        'entity_id' => $row['entity_id'],
                                        'description' => $row['description'],
                                        'old_values' => al_json_pretty($row['old_values']),
                                        'new_values' => al_json_pretty($row['new_values']),
                                        'metadata' => al_json_pretty($row['metadata']),
                                        'ip_address' => $row['ip_address'],
                                        'user_agent' => $row['user_agent'],
                                        'request_method' => $row['request_method'],
                                        'request_uri' => $row['request_uri']
                                    ),
                                    JSON_UNESCAPED_UNICODE |
                                    JSON_UNESCAPED_SLASHES
                                )
                            );
                            ?>
                            <tr class="audit-data-row">
                                <td class="serial-number"><?= $index + 1 ?></td>

                                <td>
                                    <strong>
                                        <?= al_h(date('d-m-Y', strtotime((string)$row['created_at']))) ?>
                                    </strong>
                                    <small>
                                        <?= al_h(date('h:i:s A', strtotime((string)$row['created_at']))) ?>
                                    </small>
                                </td>

                                <td>
                                    <strong><?= al_h($row['user_name'] ?: 'System') ?></strong>
                                    <small><?= al_h($row['user_role'] ?: 'No role') ?></small>
                                </td>

                                <td><?= al_h($row['branch_name']) ?></td>

                                <td>
                                    <span class="action-badge <?= al_h(al_action_class($row['action'])) ?>">
                                        <?= al_h(al_action_label($row['action'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <strong>
                                        <?= al_h(ucwords(str_replace(array('-', '_'), ' ', (string)$row['module']))) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= al_h($row['entity_type'] ?: '—') ?>
                                    <?php if (trim((string)$row['entity_id']) !== ''): ?>
                                        <small>ID: <?= al_h($row['entity_id']) ?></small>
                                    <?php endif; ?>
                                </td>

                                <td class="description-cell" title="<?= al_h($row['description']) ?>">
                                    <?= trim((string)$row['description']) !== ''
                                        ? al_h($row['description'])
                                        : '—' ?>
                                </td>

                                <td><?= al_h($row['ip_address'] ?: '—') ?></td>

                                <td class="no-print">
                                    <button
                                        type="button"
                                        class="audit-view-button"
                                        data-audit-row="<?= al_h($payload) ?>"
                                        title="View complete audit details"
                                    >
                                        <i class="bi bi-eye-fill"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="10">
                                No auditor log records found for the selected filters.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="audit-pagination">
                <span id="auditPageInfo">Showing 0 to 0 of 0 entries</span>

                <div>
                    <button type="button" id="auditPrevious">Previous</button>
                    <button type="button" id="auditNext">Next</button>
                </div>
            </div>
        </section>
    </main>

    <div class="audit-modal-backdrop" id="auditDetailsModal" hidden>
        <div class="audit-modal" role="dialog" aria-modal="true">
            <div class="audit-modal-header">
                <div>
                    <h2>Audit Event Details</h2>
                    <p id="auditModalSubtitle"></p>
                </div>

                <button type="button" data-close-audit-modal>
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <div class="audit-modal-body">
                <div class="audit-detail-grid" id="auditDetailGrid"></div>

                <section class="audit-json-section" id="oldValuesSection" hidden>
                    <h3>Previous Values</h3>
                    <pre id="oldValuesBox"></pre>
                </section>

                <section class="audit-json-section" id="newValuesSection" hidden>
                    <h3>New Values</h3>
                    <pre id="newValuesBox"></pre>
                </section>

                <section class="audit-json-section" id="metadataSection" hidden>
                    <h3>Metadata</h3>
                    <pre id="metadataBox"></pre>
                </section>
            </div>

            <div class="audit-modal-footer">
                <button
                    type="button"
                    class="audit-button neutral"
                    data-close-audit-modal
                >
                    Close
                </button>
            </div>
        </div>
    </div>

    <div class="audit-loading" id="auditLoading" hidden>
        <div>
            <span></span>
            <strong>Updating auditor logs...</strong>
        </div>
    </div>

    <style>
        .audit-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: var(--section-gap, 14px);
            margin-bottom: var(--section-gap, 14px);
        }

        .audit-heading h1 {
            margin: 0;
            color: var(--heading);
            font-size: var(--page-heading-size, 23px);
            font-weight: 800;
            letter-spacing: -.025em;
        }

        .audit-heading h1 i {
            margin-right: 7px;
            color: var(--primary);
        }

        .audit-heading p {
            margin: 6px 0 0;
            color: var(--secondary);
            font-size: var(--paragraph-size, 11px);
        }

        .audit-heading-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .audit-button {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 12px;
            color: var(--secondary);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            cursor: pointer;
            text-decoration: none;
            font-size: var(--button-text-size, 10px);
            font-weight: 750;
        }

        .audit-button.primary {
            color: #fff;
            background: var(--primary);
            border-color: var(--primary);
        }

        .audit-button.success {
            color: #fff;
            background: var(--success);
            border-color: var(--success);
        }

        .audit-button.neutral {
            color: var(--secondary);
            background: var(--card-bg);
        }

        .audit-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: var(--section-gap, 14px);
            padding: 12px 14px;
            border: 1px solid;
            border-radius: var(--card-radius);
            font-size: var(--paragraph-size, 11px);
        }

        .audit-alert.error {
            color: #b42318;
            background: #fee9e7;
            border-color: #f6c4bf;
        }

        .audit-alert strong,
        .audit-alert span,
        .audit-alert small {
            display: block;
        }

        .audit-alert span,
        .audit-alert small {
            margin-top: 4px;
        }

        .audit-summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: var(--summary-card-gap, 12px);
            margin-bottom: var(--section-gap, 14px);
        }

        .audit-summary-card {
            min-width: 0;
            min-height: 96px;
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 15px;
            background: var(--summary-card-bg, var(--card-bg));
            border: 1px solid var(--summary-card-border, var(--border));
            border-radius: var(--summary-card-radius, 14px);
            box-shadow: var(--card-shadow);
        }

        .audit-summary-card > span {
            flex: 0 0 46px;
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 50%;
            font-size: 18px;
        }

        .audit-summary-card.blue > span {
            background: linear-gradient(135deg, #3180fb, #1769f6);
        }

        .audit-summary-card.green > span {
            background: linear-gradient(135deg, #1bc97d, #0aa85d);
        }

        .audit-summary-card.purple > span {
            background: linear-gradient(135deg, #7a4df5, #5b2df4);
        }

        .audit-summary-card.red > span {
            background: linear-gradient(135deg, #f06464, #d92d20);
        }

        .audit-summary-card > div {
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        .audit-summary-card small {
            color: var(--summary-label-color, var(--secondary));
            font-size: var(--summary-label-size, 10px);
            font-weight: 650;
        }

        .audit-summary-card strong {
            margin-top: 7px;
            color: var(--summary-value-color, var(--heading));
            font-size: var(--summary-value-size, 20px);
            line-height: 1;
            font-weight: 800;
        }

        .audit-card {
            margin-bottom: var(--section-gap, 14px);
            overflow: hidden;
            background: var(--content-card-bg, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }

        .audit-card-header {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            background: var(--content-card-header-bg, var(--card-bg));
            border-bottom: 1px solid var(--border);
        }

        .audit-card-header h2 {
            margin: 0;
            color: var(--heading);
            font-size: var(--section-heading-size, 14px);
            font-weight: 800;
        }

        .audit-card-header h2 i {
            margin-right: 6px;
            color: var(--primary);
        }

        .audit-card-header p {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: var(--paragraph-size, 11px);
        }

        .audit-filter-grid {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 11px;
            padding: 16px;
        }

        .audit-field {
            flex: 1 1 155px;
            min-width: 0;
        }

        .audit-field.search-field {
            flex: 2 1 300px;
        }

        .audit-field label {
            display: block;
            margin-bottom: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .audit-field input,
        .audit-field select {
            width: 100%;
            min-width: 0;
            min-height: 40px;
            padding: 9px 10px;
            color: var(--input-text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            outline: 0;
            box-sizing: border-box;
            font-size: var(--label-size, 10px);
        }

        .audit-field input:focus,
        .audit-field select:focus {
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
        }

        .audit-field.disabled {
            opacity: .52;
        }

        .audit-live-note {
            flex: 1 1 205px;
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 10px;
            color: #087a43;
            background: #e8f8ef;
            border: 1px solid #b8e7cc;
            border-radius: var(--input-radius);
            font-size: 10px;
            font-weight: 750;
        }

        .audit-live-note.loading {
            color: #8a5a00;
            background: #fff7df;
            border-color: #f1d58a;
        }

        .audit-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            min-height: 30px;
            padding: 5px 9px;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
            border: 1px solid color-mix(in srgb, var(--primary) 20%, var(--border));
            border-radius: 999px;
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .audit-table-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-bottom: 1px solid var(--border);
        }

        .audit-table-toolbar label,
        .audit-table-toolbar > div {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
        }

        .audit-table-toolbar select,
        .audit-table-toolbar input {
            min-height: 34px;
            padding: 6px 8px;
            color: var(--input-text);
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
            outline: 0;
            font-size: var(--label-size, 10px);
        }

        .audit-table-toolbar input {
            width: min(290px, 42vw);
        }

        .audit-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .audit-table {
            width: 100%;
            min-width: 1260px;
            border-collapse: collapse;
        }

        .audit-table th,
        .audit-table td {
            padding: 10px 11px;
            color: var(--secondary);
            text-align: left;
            vertical-align: middle;
            white-space: nowrap;
            border-bottom: 1px solid color-mix(in srgb, var(--border) 78%, transparent);
            font-size: var(--table-text-size, 10px);
        }

        .audit-table th {
            background: color-mix(in srgb, var(--page-bg) 58%, var(--card-bg));
            font-weight: 750;
        }

        .audit-table td strong {
            color: var(--heading);
            font-weight: 750;
        }

        .audit-table td small {
            display: block;
            margin-top: 3px;
            color: var(--muted);
            font-size: max(calc(var(--table-text-size, 10px) - 1px), 8px);
        }

        .description-cell {
            max-width: 310px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .action-badge {
            display: inline-flex;
            min-width: 74px;
            justify-content: center;
            padding: 5px 8px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 800;
        }

        .action-badge.success {
            color: #087a43;
            background: #e8f8ef;
        }

        .action-badge.warning {
            color: #8a5a00;
            background: #fff7df;
        }

        .action-badge.danger {
            color: #b42318;
            background: #fee9e7;
        }

        .action-badge.info {
            color: #1769f6;
            background: #eaf2ff;
        }

        .action-badge.neutral {
            color: var(--secondary);
            background: var(--page-bg);
        }

        .audit-view-button {
            width: 31px;
            height: 31px;
            display: grid;
            place-items: center;
            color: #fff;
            background: var(--primary);
            border: 0;
            border-radius: 7px;
            cursor: pointer;
        }

        .empty-row td {
            padding: 32px 16px;
            color: var(--muted);
            text-align: center;
        }

        .audit-pagination {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 14px;
            border-top: 1px solid var(--border);
        }

        .audit-pagination > span {
            color: var(--muted);
            font-size: var(--label-size, 10px);
        }

        .audit-pagination > div {
            display: flex;
            gap: 6px;
        }

        .audit-pagination button {
            min-height: 32px;
            padding: 6px 10px;
            color: var(--secondary);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            cursor: pointer;
            font-size: var(--button-text-size, 10px);
        }

        .audit-pagination button:disabled {
            cursor: not-allowed;
            opacity: .45;
        }

        .audit-modal-backdrop {
            position: fixed;
            z-index: 4000;
            inset: 0;
            display: grid;
            place-items: center;
            padding: 18px;
            background: rgba(15, 23, 42, .56);
            backdrop-filter: blur(4px);
        }

        .audit-modal-backdrop[hidden] {
            display: none;
        }

        .audit-modal {
            width: min(900px, 100%);
            max-height: calc(100vh - 36px);
            overflow-y: auto;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: 0 24px 70px rgba(15, 23, 42, .26);
        }

        .audit-modal-header,
        .audit-modal-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
        }

        .audit-modal-footer {
            justify-content: flex-end;
            border-top: 1px solid var(--border);
            border-bottom: 0;
        }

        .audit-modal-header h2 {
            margin: 0;
            color: var(--heading);
            font-size: 16px;
            font-weight: 800;
        }

        .audit-modal-header p {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 10px;
        }

        .audit-modal-header > button {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            color: var(--secondary);
            background: var(--page-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            cursor: pointer;
        }

        .audit-modal-body {
            display: grid;
            gap: 14px;
            padding: 16px;
        }

        .audit-detail-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .audit-detail-item {
            min-height: 70px;
            padding: 11px;
            background: color-mix(in srgb, var(--page-bg) 60%, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: 9px;
        }

        .audit-detail-item small {
            display: block;
            color: var(--muted);
            font-size: 9px;
            font-weight: 650;
        }

        .audit-detail-item strong {
            display: block;
            margin-top: 6px;
            color: var(--heading);
            font-size: 11px;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .audit-json-section {
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: 9px;
        }

        .audit-json-section h3 {
            margin: 0;
            padding: 10px 12px;
            color: var(--heading);
            background: var(--page-bg);
            border-bottom: 1px solid var(--border);
            font-size: 11px;
        }

        .audit-json-section pre {
            max-height: 280px;
            margin: 0;
            padding: 12px;
            overflow: auto;
            color: var(--secondary);
            background: #111827;
            font-size: 10px;
            line-height: 1.55;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .audit-loading {
            position: fixed;
            z-index: 4500;
            inset: 0;
            display: grid;
            place-items: center;
            background: rgba(15, 23, 42, .34);
            backdrop-filter: blur(2px);
        }

        .audit-loading[hidden] {
            display: none;
        }

        .audit-loading > div {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 18px;
            color: var(--heading);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 18px 50px rgba(15, 23, 42, .22);
            font-size: 11px;
        }

        .audit-loading > div > span {
            width: 23px;
            height: 23px;
            border: 3px solid color-mix(in srgb, var(--primary) 18%, transparent);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: audit-spin .7s linear infinite;
        }

        @keyframes audit-spin {
            to {
                transform: rotate(360deg);
            }
        }

        @media (max-width: 1050px) {
            .audit-summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .audit-detail-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .audit-heading,
            .audit-card-header,
            .audit-table-toolbar,
            .audit-pagination {
                align-items: stretch;
                flex-direction: column;
            }

            .audit-summary-grid,
            .audit-detail-grid {
                grid-template-columns: 1fr;
            }

            .audit-filter-grid {
                padding: 12px;
            }

            .audit-field,
            .audit-field.search-field,
            .audit-live-note {
                flex: 1 1 100%;
            }

            .audit-table-toolbar input {
                width: 100%;
            }

            .audit-heading-actions .audit-button {
                flex: 1;
            }
        }

        @media print {
            .business-sidebar,
            .business-topbar,
            .audit-heading-actions,
            .filter-card,
            .audit-table-toolbar,
            .audit-pagination,
            .no-print {
                display: none !important;
            }

            .business-main-shell,
            .business-page-content {
                margin: 0 !important;
                padding: 0 !important;
            }

            .audit-summary-card,
            .audit-card {
                box-shadow: none !important;
            }

            .audit-table {
                min-width: 0;
            }

            .audit-table th,
            .audit-table td {
                padding: 4px;
                color: #000;
                border: 1px solid #777;
                font-size: 8px;
            }
        }
    </style>

    <script>
    (function () {
        "use strict";

        var form = document.getElementById("auditFilterForm");
        var period = document.getElementById("period");
        var fromDate = document.getElementById("from_date");
        var toDate = document.getElementById("to_date");
        var filterTimer = null;

        var dataRows = Array.prototype.slice.call(
            document.querySelectorAll("#auditLogTable tbody tr.audit-data-row")
        );

        var state = {
            page: 1,
            size: 25,
            search: ""
        };

        function filteredRows() {
            if (!state.search) {
                return dataRows;
            }

            return dataRows.filter(function (row) {
                return row.textContent
                    .toLowerCase()
                    .indexOf(state.search) !== -1;
            });
        }

        function renderRows() {
            var rows = filteredRows();
            var totalPages = Math.max(1, Math.ceil(rows.length / state.size));

            if (state.page > totalPages) {
                state.page = totalPages;
            }

            var start = (state.page - 1) * state.size;
            var visibleRows = rows.slice(start, start + state.size);

            dataRows.forEach(function (row) {
                row.hidden = true;
            });

            visibleRows.forEach(function (row, index) {
                row.hidden = false;

                var serial = row.querySelector(".serial-number");

                if (serial) {
                    serial.textContent = start + index + 1;
                }
            });

            document.getElementById("visibleAuditCount").textContent =
                rows.length.toLocaleString();

            document.getElementById("auditPageInfo").textContent =
                rows.length
                    ? "Showing " + (start + 1) + " to " +
                      (start + visibleRows.length) + " of " +
                      rows.length + " entries"
                    : "Showing 0 to 0 of 0 entries";

            document.getElementById("auditPrevious").disabled =
                state.page <= 1;

            document.getElementById("auditNext").disabled =
                state.page >= totalPages;
        }

        document.getElementById("auditPageSize")
            .addEventListener("change", function (event) {
                state.size = parseInt(event.target.value || 25, 10);
                state.page = 1;
                renderRows();
            });

        document.getElementById("auditLiveSearch")
            .addEventListener("input", function (event) {
                state.search = event.target.value.toLowerCase().trim();
                state.page = 1;
                renderRows();
            });

        document.getElementById("auditPrevious")
            .addEventListener("click", function () {
                if (state.page > 1) {
                    state.page--;
                    renderRows();
                }
            });

        document.getElementById("auditNext")
            .addEventListener("click", function () {
                var rows = filteredRows();

                if (state.page * state.size < rows.length) {
                    state.page++;
                    renderRows();
                }
            });

        function updateDateFields() {
            var enabled = period.value === "between";

            fromDate.disabled = !enabled;
            toDate.disabled = !enabled;

            [fromDate, toDate].forEach(function (input) {
                var field = input.closest(".audit-field");

                if (field) {
                    field.classList.toggle("disabled", !enabled);
                }
            });
        }

        function showLoading() {
            document.getElementById("auditLoading").hidden = false;

            var status = document.getElementById("auditLiveStatus");
            status.classList.add("loading");
            status.querySelector("span").textContent =
                "Updating auditor logs...";
        }

        function currentFilterUrl() {
            var url = new URL(window.location.href);
            var params = new URLSearchParams(new FormData(form));

            url.search = params.toString();
            url.hash = "";

            return url.toString();
        }

        function reloadFilters(delay) {
            window.clearTimeout(filterTimer);

            filterTimer = window.setTimeout(function () {
                showLoading();
                window.location.assign(currentFilterUrl());
            }, delay || 0);
        }

        window.auditReloadNow = function () {
            reloadFilters(40);
        };

        window.auditPeriodChanged = function () {
            updateDateFields();

            if (
                period.value !== "between" ||
                (fromDate.value && toDate.value)
            ) {
                reloadFilters(40);
            }
        };

        window.auditDateChanged = function () {
            if (
                period.value === "between" &&
                fromDate.value &&
                toDate.value
            ) {
                reloadFilters(40);
            }
        };

        window.auditSearchChanged = function (value) {
            state.search = String(value || "").toLowerCase().trim();
            state.page = 1;
            renderRows();

            window.clearTimeout(filterTimer);
            reloadFilters(700);
        };

        function decodePayload(button) {
            try {
                var encoded = button.getAttribute("data-audit-row") || "";
                var binary = atob(encoded);
                var escaped = "";

                for (var index = 0; index < binary.length; index++) {
                    escaped += "%" +
                        ("00" + binary.charCodeAt(index).toString(16)).slice(-2);
                }

                return JSON.parse(decodeURIComponent(escaped));
            } catch (error) {
                return {};
            }
        }

        function detailItem(label, value) {
            var wrapper = document.createElement("div");
            wrapper.className = "audit-detail-item";

            var title = document.createElement("small");
            title.textContent = label;

            var content = document.createElement("strong");
            content.textContent =
                value === null || value === undefined || value === ""
                    ? "—"
                    : String(value);

            wrapper.appendChild(title);
            wrapper.appendChild(content);

            return wrapper;
        }

        function setJsonSection(sectionId, boxId, value) {
            var section = document.getElementById(sectionId);
            var box = document.getElementById(boxId);

            if (value) {
                section.hidden = false;
                box.textContent = value;
            } else {
                section.hidden = true;
                box.textContent = "";
            }
        }

        var modal = document.getElementById("auditDetailsModal");

        document.querySelectorAll(".audit-view-button")
            .forEach(function (button) {
                button.addEventListener("click", function () {
                    var row = decodePayload(button);

                    var details = [
                        ["Log ID", row.id],
                        ["Date & Time", row.created_at],
                        ["Branch", row.branch_name],
                        ["User", row.user_name],
                        ["User Role", row.user_role],
                        ["Action", row.action],
                        ["Module", row.module],
                        ["Entity Type", row.entity_type],
                        ["Entity ID", row.entity_id],
                        ["IP Address", row.ip_address],
                        ["Request Method", row.request_method],
                        ["Request URL", row.request_uri],
                        ["Description", row.description],
                        ["User Agent", row.user_agent]
                    ];

                    var grid = document.getElementById("auditDetailGrid");
                    grid.innerHTML = "";

                    details.forEach(function (item) {
                        grid.appendChild(detailItem(item[0], item[1]));
                    });

                    document.getElementById("auditModalSubtitle").textContent =
                        (row.action || "Activity") +
                        " · " +
                        (row.module || "System") +
                        " · Log #" +
                        (row.id || "");

                    setJsonSection(
                        "oldValuesSection",
                        "oldValuesBox",
                        row.old_values
                    );

                    setJsonSection(
                        "newValuesSection",
                        "newValuesBox",
                        row.new_values
                    );

                    setJsonSection(
                        "metadataSection",
                        "metadataBox",
                        row.metadata
                    );

                    modal.hidden = false;
                    document.body.style.overflow = "hidden";
                });
            });

        function closeModal() {
            modal.hidden = true;
            document.body.style.overflow = "";
        }

        document.querySelectorAll("[data-close-audit-modal]")
            .forEach(function (button) {
                button.addEventListener("click", closeModal);
            });

        modal.addEventListener("click", function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && !modal.hidden) {
                closeModal();
            }
        });

        updateDateFields();
        renderRows();
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
