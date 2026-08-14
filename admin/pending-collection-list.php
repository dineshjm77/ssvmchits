<?php
ob_start();
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/includes/business-auth.php';
require_once __DIR__ . '/includes/collection-common.php';

$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);
cc_require_any(
    $pdo,
    array(
        'pending_collections.view',
        'collections.view',
        'payments.view',
        'reports.pending'
    )
);

$businessId = cc_business_id();
$branchId = cc_branch_id();
$currentUserId = cc_user_id();
$currentUserName = cc_user_name();
$csrfToken = cc_csrf_token();

if ($businessId <= 0 || $branchId <= 0) {
    http_response_code(400);
    exit('Select a valid business branch first.');
}

$requiredTables = array(
    'customers',
    'chit_schemes',
    'chit_scheme_terms',
    'tbl_scheme_customer_bookings',
    'tbl_scheme_payments'
);

foreach ($requiredTables as $requiredTable) {
    if (!cc_table_exists($pdo, $requiredTable)) {
        http_response_code(500);
        exit('Required table is missing: ' . cc_h($requiredTable));
    }
}

$customerColumns = cc_columns($pdo, 'customers');
$schemeColumns = cc_columns($pdo, 'chit_schemes');
$termColumns = cc_columns($pdo, 'chit_scheme_terms');
$bookingColumns = cc_columns($pdo, 'tbl_scheme_customer_bookings');
$paymentColumns = cc_columns($pdo, 'tbl_scheme_payments');

$remarkTable = 'pending_collection_remarks';
$remarkTableAvailable = cc_table_exists($pdo, $remarkTable);
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        cc_verify_csrf($_POST['csrf_token'] ?? '');
        $action = trim((string)($_POST['action'] ?? ''));

        if ($action !== 'save_remark') {
            throw new RuntimeException('Invalid pending collection action.');
        }

        cc_require_any(
            $pdo,
            array(
                'pending_collections.update',
                'collections.update',
                'payments.update'
            )
        );

        if (!$remarkTableAvailable) {
            throw new RuntimeException(
                'Run collections-install.sql before saving collection remarks.'
            );
        }

        $customerId = max(0, (int)($_POST['customer_id'] ?? 0));
        $schemeId = max(0, (int)($_POST['scheme_id'] ?? 0));
        $termId = max(0, (int)($_POST['term_id'] ?? 0));
        $remark = trim((string)($_POST['remark'] ?? ''));
        $nextFollowupDate = cc_valid_date(
            $_POST['next_followup_date'] ?? '',
            ''
        );

        if ($customerId <= 0 || $schemeId <= 0 || $termId <= 0) {
            throw new RuntimeException('Invalid customer, scheme or schedule term.');
        }

        if ($remark === '') {
            throw new RuntimeException('Enter a collection remark.');
        }

        $statement = $pdo->prepare("
            INSERT INTO pending_collection_remarks (
                business_id,
                branch_id,
                customer_id,
                scheme_id,
                term_id,
                remark,
                next_followup_date,
                created_by,
                created_by_name,
                created_at,
                updated_by,
                updated_by_name,
                updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                remark = VALUES(remark),
                next_followup_date = VALUES(next_followup_date),
                updated_by = VALUES(updated_by),
                updated_by_name = VALUES(updated_by_name),
                updated_at = NOW()
        ");

        $statement->execute(array(
            $businessId,
            $branchId,
            $customerId,
            $schemeId,
            $termId,
            $remark,
            $nextFollowupDate !== '' ? $nextFollowupDate : null,
            $currentUserId,
            $currentUserName,
            $currentUserId,
            $currentUserName
        ));

        $_SESSION['pending_collection_notice'] = array(
            'type' => 'success',
            'message' => 'Pending collection remark saved successfully.'
        );

        $returnQuery = trim((string)($_POST['return_query'] ?? ''));
        header(
            'Location: ' .
            basename($_SERVER['PHP_SELF']) .
            ($returnQuery !== '' ? '?' . $returnQuery : '')
        );
        exit;
    } catch (Throwable $exception) {
        $errorMessage = $exception->getMessage();
    }
}

if (!empty($_SESSION['pending_collection_notice'])) {
    $notice = $_SESSION['pending_collection_notice'];
    unset($_SESSION['pending_collection_notice']);

    if (($notice['type'] ?? '') === 'success') {
        $successMessage = (string)($notice['message'] ?? '');
    } else {
        $errorMessage = (string)($notice['message'] ?? '');
    }
}

$today = date('Y-m-d');
$period = trim((string)($_GET['period'] ?? 'month'));
$allowedPeriods = array('today', 'month', 'overdue', 'between', 'all');

if (!in_array($period, $allowedPeriods, true)) {
    $period = 'month';
}

$fromDate = cc_valid_date($_GET['from_date'] ?? '', date('Y-m-01'));
$toDate = cc_valid_date($_GET['to_date'] ?? '', date('Y-m-t'));
$schemeIdFilter = max(0, (int)($_GET['scheme_id'] ?? 0));
$dueDayFilter = max(0, min(31, (int)($_GET['due_day'] ?? 0)));
$remarkStatus = trim((string)($_GET['remark_status'] ?? ''));
$searchFilter = trim((string)($_GET['search'] ?? ''));

if ($period === 'today') {
    $fromDate = $today;
    $toDate = $today;
} elseif ($period === 'month') {
    $fromDate = date('Y-m-01');
    $toDate = date('Y-m-t');
} elseif ($period === 'overdue') {
    $fromDate = '';
    $toDate = date('Y-m-d', strtotime('-1 day'));
} elseif ($period === 'all') {
    $fromDate = '';
    $toDate = '';
} elseif ($fromDate > $toDate) {
    $temporaryDate = $fromDate;
    $fromDate = $toDate;
    $toDate = $temporaryDate;
}

$termDateColumn = cc_first_column(
    $termColumns,
    array('schedule_date', 'due_date', 'term_date', 'payment_date', 'date')
);

$termNoColumn = cc_first_column(
    $termColumns,
    array('term_no', 'month_no', 'installment_no', 'chit_no')
);

$termPayableColumn = cc_first_column(
    $termColumns,
    array('payable_amount', 'per_term_amount', 'amount', 'monthly_amount')
);

$termDiscountColumn = cc_first_column(
    $termColumns,
    array('discount_amount', 'discount')
);

$termPayoutColumn = cc_first_column(
    $termColumns,
    array('payout_amount', 'settlement_amount')
);

if ($termDateColumn === '') {
    $errorMessage = $errorMessage !== ''
        ? $errorMessage
        : 'The chit_scheme_terms table needs a schedule date column.';
}

if (
    !cc_has($paymentColumns, 'customer_id') ||
    !cc_has($paymentColumns, 'tbl_scheme_id') ||
    !cc_has($paymentColumns, 'scheme_id') ||
    !cc_has($paymentColumns, 'amount')
) {
    $errorMessage = $errorMessage !== ''
        ? $errorMessage
        : 'The payment table is missing customer, scheme, term or amount columns.';
}

$schemes = array();

try {
    $schemeWhere = array(
        's.business_id = ?',
        's.branch_id = ?',
        cc_active_condition('s', $schemeColumns),
        cc_not_deleted_condition('s', $schemeColumns)
    );

    $schemeStatement = $pdo->prepare("
        SELECT
            s.id,
            s.scheme_name,
            " . (
                cc_has($schemeColumns, 'scheme_code')
                    ? "COALESCE(s.scheme_code, '')"
                    : "CONCAT('SCH-', LPAD(s.id, 5, '0'))"
            ) . " AS scheme_code,
            COALESCE(s.scheme_amount, 0) AS scheme_amount
        FROM chit_schemes s
        WHERE " . implode(' AND ', $schemeWhere) . "
        ORDER BY s.scheme_name ASC
    ");
    $schemeStatement->execute(array($businessId, $branchId));
    $schemes = $schemeStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    $errorMessage = $errorMessage !== ''
        ? $errorMessage
        : 'Unable to load schemes: ' . $exception->getMessage();
}

$rows = array();

if ($errorMessage === '' || $termDateColumn !== '') {
    try {
        $customerCodeExpression = cc_has($customerColumns, 'customer_code')
            ? "COALESCE(c.customer_code, '')"
            : "CONCAT('CUS-', LPAD(c.id, 6, '0'))";

        $customerPhoneExpression = cc_has($customerColumns, 'phone')
            ? "COALESCE(c.phone, '')"
            : (
                cc_has($customerColumns, 'mobile')
                    ? "COALESCE(c.mobile, '')"
                    : "''"
            );

        $customerPhone2Expression = cc_has($customerColumns, 'phone2')
            ? "COALESCE(c.phone2, '')"
            : "''";

        $customerWhatsappExpression = cc_has($customerColumns, 'whatsapp')
            ? "COALESCE(c.whatsapp, '')"
            : "''";

        $schemeCodeExpression = cc_has($schemeColumns, 'scheme_code')
            ? "COALESCE(s.scheme_code, '')"
            : "CONCAT('SCH-', LPAD(s.id, 5, '0'))";

        $termNoExpression = $termNoColumn !== ''
            ? "COALESCE(t.`{$termNoColumn}`, 0)"
            : 't.id';

        if ($termPayableColumn !== '') {
            $payableExpression = "COALESCE(t.`{$termPayableColumn}`, 0)";
        } elseif (cc_has($schemeColumns, 'member_limit')) {
            $payableExpression = "
                CASE
                    WHEN COALESCE(s.member_limit, 0) > 0
                    THEN COALESCE(s.scheme_amount, 0) / s.member_limit
                    ELSE 0
                END
            ";
        } else {
            $payableExpression = '0';
        }

        $discountExpression = $termDiscountColumn !== ''
            ? "COALESCE(t.`{$termDiscountColumn}`, 0)"
            : '0';

        $payoutExpression = $termPayoutColumn !== ''
            ? "COALESCE(t.`{$termPayoutColumn}`, 0)"
            : '0';

        $paymentWhere = array(
            'p.business_id = ?',
            'p.branch_id = ?'
        );

        $paymentParams = array($businessId, $branchId);

        if (cc_has($paymentColumns, 'status')) {
            $paymentWhere[] = "
                LOWER(TRIM(CAST(p.status AS CHAR)))
                    NOT IN ('inactive','deleted','cancelled','failed')
            ";
        }

        if (cc_has($paymentColumns, 'deleted_at')) {
            $paymentWhere[] = 'p.deleted_at IS NULL';
        }

        $where = array(
            'b.business_id = ?',
            'b.branch_id = ?',
            "LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'",
            'c.business_id = b.business_id',
            'c.branch_id = b.branch_id',
            's.business_id = b.business_id',
            's.branch_id = b.branch_id',
            't.business_id = b.business_id',
            't.branch_id = b.branch_id',
            cc_active_condition('c', $customerColumns),
            cc_active_condition('s', $schemeColumns),
            cc_not_deleted_condition('b', $bookingColumns),
            cc_not_deleted_condition('c', $customerColumns),
            cc_not_deleted_condition('s', $schemeColumns),
            cc_not_deleted_condition('t', $termColumns)
        );

        if (cc_has($termColumns, 'status')) {
            $where[] = "
                (
                    t.status IS NULL
                    OR TRIM(CAST(t.status AS CHAR)) = ''
                    OR LOWER(TRIM(CAST(t.status AS CHAR)))
                        IN ('1','active','yes','enabled','pending','scheduled')
                )
            ";
        }

        $params = array_merge(
            $paymentParams,
            array($businessId, $branchId)
        );

        if ($fromDate !== '') {
            $where[] = "DATE(t.`{$termDateColumn}`) >= ?";
            $params[] = $fromDate;
        }

        if ($toDate !== '') {
            $where[] = "DATE(t.`{$termDateColumn}`) <= ?";
            $params[] = $toDate;
        }

        if ($schemeIdFilter > 0) {
            $where[] = 's.id = ?';
            $params[] = $schemeIdFilter;
        }

        if ($dueDayFilter > 0) {
            $where[] = "DAY(t.`{$termDateColumn}`) = ?";
            $params[] = $dueDayFilter;
        }

        if ($remarkStatus === 'with_remark' && $remarkTableAvailable) {
            $where[] = "COALESCE(TRIM(r.remark), '') <> ''";
        } elseif ($remarkStatus === 'without_remark' && $remarkTableAvailable) {
            $where[] = "COALESCE(TRIM(r.remark), '') = ''";
        }

        if ($searchFilter !== '') {
            $searchValue = '%' . $searchFilter . '%';
            $searchParts = array(
                'c.name LIKE ?',
                's.scheme_name LIKE ?'
            );
            $params[] = $searchValue;
            $params[] = $searchValue;

            foreach (array('customer_code', 'phone', 'phone2', 'whatsapp') as $column) {
                if (cc_has($customerColumns, $column)) {
                    $searchParts[] = "c.`{$column}` LIKE ?";
                    $params[] = $searchValue;
                }
            }

            if (cc_has($schemeColumns, 'scheme_code')) {
                $searchParts[] = 's.scheme_code LIKE ?';
                $params[] = $searchValue;
            }

            if ($remarkTableAvailable) {
                $searchParts[] = 'r.remark LIKE ?';
                $params[] = $searchValue;
            }

            $where[] = '(' . implode(' OR ', $searchParts) . ')';
        }

        $remarkJoin = $remarkTableAvailable
            ? "
                LEFT JOIN pending_collection_remarks r
                    ON r.business_id = b.business_id
                   AND r.branch_id = b.branch_id
                   AND r.customer_id = b.customer_id
                   AND r.scheme_id = b.scheme_id
                   AND r.term_id = t.id
            "
            : '';

        $remarkSelect = $remarkTableAvailable
            ? "
                COALESCE(r.remark, '') AS remark,
                r.next_followup_date,
                r.updated_at AS remark_updated_at,
                COALESCE(r.updated_by_name, r.created_by_name, '') AS remark_by
            "
            : "
                '' AS remark,
                NULL AS next_followup_date,
                NULL AS remark_updated_at,
                '' AS remark_by
            ";

        $sql = "
            SELECT
                b.id AS booking_id,
                c.id AS customer_id,
                {$customerCodeExpression} AS customer_code,
                c.name AS customer_name,
                {$customerPhoneExpression} AS customer_phone,
                {$customerPhone2Expression} AS customer_phone2,
                {$customerWhatsappExpression} AS customer_whatsapp,
                s.id AS scheme_id,
                {$schemeCodeExpression} AS scheme_code,
                s.scheme_name,
                COALESCE(s.scheme_amount, 0) AS scheme_amount,
                t.id AS term_id,
                {$termNoExpression} AS term_no,
                DATE(t.`{$termDateColumn}`) AS due_date,
                {$payableExpression} AS payable_amount,
                {$discountExpression} AS discount_amount,
                {$payoutExpression} AS payout_amount,
                COALESCE(pay.paid_amount, 0) AS paid_amount,
                GREATEST(
                    ({$payableExpression}) - COALESCE(pay.paid_amount, 0),
                    0
                ) AS balance_amount,
                {$remarkSelect}
            FROM tbl_scheme_customer_bookings b
            INNER JOIN customers c
                ON c.id = b.customer_id
            INNER JOIN chit_schemes s
                ON s.id = b.scheme_id
            INNER JOIN chit_scheme_terms t
                ON t.scheme_id = b.scheme_id
            LEFT JOIN (
                SELECT
                    p.customer_id,
                    p.tbl_scheme_id AS scheme_id,
                    p.scheme_id AS term_id,
                    SUM(COALESCE(p.amount, 0)) AS paid_amount
                FROM tbl_scheme_payments p
                WHERE " . implode(' AND ', $paymentWhere) . "
                GROUP BY
                    p.customer_id,
                    p.tbl_scheme_id,
                    p.scheme_id
            ) pay
                ON pay.customer_id = b.customer_id
               AND pay.scheme_id = b.scheme_id
               AND pay.term_id = t.id
            {$remarkJoin}
            WHERE " . implode(' AND ', $where) . "
            HAVING balance_amount > 0.009
            ORDER BY
                due_date ASC,
                s.scheme_name ASC,
                t.id ASC,
                c.name ASC
            LIMIT 5000
        ";

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        $rows = array();
        $errorMessage = 'Unable to load pending collections: ' . $exception->getMessage();
    }
}

$totalPendingAmount = 0.0;
$totalPayableAmount = 0.0;
$totalPaidAmount = 0.0;
$customerMap = array();
$schemeMap = array();
$overdueCount = 0;

foreach ($rows as $row) {
    $totalPendingAmount += (float)$row['balance_amount'];
    $totalPayableAmount += (float)$row['payable_amount'];
    $totalPaidAmount += (float)$row['paid_amount'];
    $customerMap[(int)$row['customer_id']] = true;
    $schemeMap[(int)$row['scheme_id']] = true;

    if (
        !empty($row['due_date']) &&
        $row['due_date'] < $today
    ) {
        $overdueCount++;
    }
}

$totalPendingRows = count($rows);
$totalCustomers = count($customerMap);
$totalSchemes = count($schemeMap);

$queryData = array(
    'period' => $period,
    'from_date' => $fromDate,
    'to_date' => $toDate,
    'scheme_id' => $schemeIdFilter,
    'due_day' => $dueDayFilter,
    'remark_status' => $remarkStatus,
    'search' => $searchFilter
);

$queryString = http_build_query(
    array_filter(
        $queryData,
        static function ($value) {
            return $value !== '' && $value !== 0 && $value !== '0';
        }
    )
);

$pageTitle = 'Pending Collection';
$pageHeading = 'Pending Collection';

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content collection-page">
        <section class="collection-heading">
            <div>
                <h1><i class="bi bi-calendar2-check-fill"></i> Pending Collection</h1>
                <p>
                    View unpaid schedule terms, update follow-up remarks and
                    open the payment collection page.
                </p>
            </div>

            <div class="collection-heading-actions">
                <button type="button" class="collection-button success" onclick="printCollectionTable()">
                    <i class="bi bi-printer-fill"></i>
                    Print
                </button>

                <button type="button" class="collection-button primary" onclick="exportPendingCollection()">
                    <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                    Export Excel
                </button>
            </div>
        </section>

        <?php if (!$remarkTableAvailable): ?>
            <div class="collection-alert warning">
                <i class="bi bi-exclamation-triangle-fill"></i>
                Run <strong>collections-install.sql</strong> to enable collection remarks and follow-up dates.
            </div>
        <?php endif; ?>

        <?php if ($successMessage !== ''): ?>
            <div class="collection-alert success">
                <i class="bi bi-check-circle-fill"></i>
                <?= cc_h($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="collection-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= cc_h($errorMessage) ?>
            </div>
        <?php endif; ?>

        <section class="collection-summary-grid">
            <article class="collection-summary-card blue">
                <span><i class="bi bi-list-check"></i></span>
                <div>
                    <small>Pending Schedules</small>
                    <strong><?= number_format($totalPendingRows) ?></strong>
                </div>
            </article>

            <article class="collection-summary-card red">
                <span><i class="bi bi-currency-rupee"></i></span>
                <div>
                    <small>Pending Amount</small>
                    <strong>₹<?= cc_money($totalPendingAmount) ?></strong>
                </div>
            </article>

            <article class="collection-summary-card orange">
                <span><i class="bi bi-clock-history"></i></span>
                <div>
                    <small>Overdue Schedules</small>
                    <strong><?= number_format($overdueCount) ?></strong>
                </div>
            </article>

            <article class="collection-summary-card green">
                <span><i class="bi bi-people-fill"></i></span>
                <div>
                    <small>Pending Customers</small>
                    <strong><?= number_format($totalCustomers) ?></strong>
                </div>
            </article>

            <article class="collection-summary-card purple">
                <span><i class="bi bi-layers-fill"></i></span>
                <div>
                    <small>Schemes</small>
                    <strong><?= number_format($totalSchemes) ?></strong>
                </div>
            </article>
        </section>

        <section class="collection-card filter-card">
            <div class="collection-card-header">
                <div>
                    <h2><i class="bi bi-funnel-fill"></i> Pending Collection Filters</h2>
                    <p>Filter by due period, scheme, due day, remark and customer details.</p>
                </div>

                <a href="<?= cc_h(basename($_SERVER['PHP_SELF'])) ?>" class="collection-button neutral">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Reset
                </a>
            </div>

            <form method="get" class="collection-filter-grid" id="pendingFilterForm">
                <div class="collection-field">
                    <label for="period">Period</label>
                    <select name="period" id="period">
                        <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>This Month</option>
                        <option value="overdue" <?= $period === 'overdue' ? 'selected' : '' ?>>All Overdue</option>
                        <option value="between" <?= $period === 'between' ? 'selected' : '' ?>>Between Dates</option>
                        <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>All Schedules</option>
                    </select>
                </div>

                <div class="collection-field">
                    <label for="from_date">From Date</label>
                    <input
                        type="date"
                        name="from_date"
                        id="from_date"
                        value="<?= cc_h($fromDate) ?>"
                    >
                </div>

                <div class="collection-field">
                    <label for="to_date">To Date</label>
                    <input
                        type="date"
                        name="to_date"
                        id="to_date"
                        value="<?= cc_h($toDate) ?>"
                    >
                </div>

                <div class="collection-field">
                    <label for="scheme_id">Scheme</label>
                    <select name="scheme_id" id="scheme_id">
                        <option value="0">All Schemes</option>

                        <?php foreach ($schemes as $scheme): ?>
                            <option
                                value="<?= (int)$scheme['id'] ?>"
                                <?= $schemeIdFilter === (int)$scheme['id'] ? 'selected' : '' ?>
                            >
                                <?= cc_h($scheme['scheme_name']) ?>
                                · ₹<?= cc_money($scheme['scheme_amount']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="collection-field">
                    <label for="due_day">Due Day</label>
                    <select name="due_day" id="due_day">
                        <option value="0">All Due Days</option>
                        <?php for ($day = 1; $day <= 31; $day++): ?>
                            <option
                                value="<?= $day ?>"
                                <?= $dueDayFilter === $day ? 'selected' : '' ?>
                            >
                                Day <?= $day ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="collection-field">
                    <label for="remark_status">Remark</label>
                    <select name="remark_status" id="remark_status">
                        <option value="">All</option>
                        <option value="with_remark" <?= $remarkStatus === 'with_remark' ? 'selected' : '' ?>>
                            With Remark
                        </option>
                        <option value="without_remark" <?= $remarkStatus === 'without_remark' ? 'selected' : '' ?>>
                            Without Remark
                        </option>
                    </select>
                </div>

                <div class="collection-field search-field">
                    <label for="search">Customer / Phone</label>
                    <input
                        type="search"
                        name="search"
                        id="search"
                        value="<?= cc_h($searchFilter) ?>"
                        placeholder="Customer, code, phone, scheme or remark"
                    >
                </div>

                <div class="live-filter-note" aria-live="polite">
                    <i class="bi bi-lightning-charge-fill"></i>
                    Filters update automatically
                </div>
            </form>
        </section>

        <section class="collection-card">
            <div class="collection-card-header">
                <div>
                    <h2><i class="bi bi-cash-coin"></i> Pending Collection Records</h2>
                    <p>Only schedules with a remaining payable balance are shown.</p>
                </div>

                <div class="collection-card-tools">
                    <span class="collection-pill">
                        <span id="visiblePendingCount"><?= number_format($totalPendingRows) ?></span>
                        Records
                    </span>

                    <span class="collection-pill danger">
                        ₹<?= cc_money($totalPendingAmount) ?> Pending
                    </span>
                </div>
            </div>

            <div class="collection-table-toolbar">
                <label>
                    Show
                    <select id="pendingPageSize">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50" selected>50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>

                <div class="toolbar-live-status">
                    <i class="bi bi-search"></i>
                    Use the Customer / Phone field above for live search
                </div>
            </div>

            <div class="collection-table-wrap" id="printablePendingCollection">
                <table class="collection-table" id="pendingCollectionTable">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Due</th>
                        <th>Term</th>
                        <th>Scheme</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Payable</th>
                        <th>Paid</th>
                        <th>Pending</th>
                        <th>Remark</th>
                        <th>Follow-up</th>
                        <th class="no-print">Actions</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($rows): ?>
                        <?php foreach ($rows as $index => $row): ?>
                            <?php
                            $isOverdue = !empty($row['due_date'])
                                && $row['due_date'] < $today;

                            $phoneForWhatsapp = preg_replace(
                                '/\D+/',
                                '',
                                (string)(
                                    $row['customer_whatsapp']
                                    ?: $row['customer_phone']
                                )
                            );
                            ?>
                            <tr class="pending-data-row">
                                <td class="serial-number"><?= $index + 1 ?></td>

                                <td>
                                    <strong class="<?= $isOverdue ? 'danger-text' : '' ?>">
                                        <?= cc_h(cc_date($row['due_date'])) ?>
                                    </strong>
                                    <small>
                                        <?= $isOverdue
                                            ? number_format(
                                                max(
                                                    0,
                                                    (int)floor(
                                                        (strtotime($today) - strtotime($row['due_date'])) / 86400
                                                    )
                                                )
                                            ) . ' days overdue'
                                            : 'Scheduled' ?>
                                    </small>
                                </td>

                                <td>
                                    <strong>Term <?= (int)$row['term_no'] ?></strong>
                                    <small>ID: <?= (int)$row['term_id'] ?></small>
                                </td>

                                <td>
                                    <strong><?= cc_h($row['scheme_name']) ?></strong>
                                    <small><?= cc_h($row['scheme_code']) ?></small>
                                </td>

                                <td>
                                    <strong><?= cc_h($row['customer_name']) ?></strong>
                                    <small><?= cc_h($row['customer_code']) ?></small>
                                </td>

                                <td>
                                    <?= cc_h($row['customer_phone'] ?: '—') ?>
                                    <?php if (!empty($row['customer_phone2'])): ?>
                                        <small><?= cc_h($row['customer_phone2']) ?></small>
                                    <?php endif; ?>
                                </td>

                                <td>₹<?= cc_money($row['payable_amount']) ?></td>
                                <td class="success-text">₹<?= cc_money($row['paid_amount']) ?></td>
                                <td class="danger-text">₹<?= cc_money($row['balance_amount']) ?></td>

                                <td class="remark-cell" title="<?= cc_h($row['remark']) ?>">
                                    <?= trim((string)$row['remark']) !== ''
                                        ? cc_h($row['remark'])
                                        : '—' ?>

                                    <?php if (!empty($row['remark_updated_at'])): ?>
                                        <small>
                                            <?= cc_h(cc_date($row['remark_updated_at'], 'd-m-Y h:i A')) ?>
                                            <?= trim((string)$row['remark_by']) !== ''
                                                ? ' · ' . cc_h($row['remark_by'])
                                                : '' ?>
                                        </small>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= cc_h(cc_date($row['next_followup_date'])) ?>
                                </td>

                                <td class="no-print">
                                    <div class="collection-actions">
                                        <?php if (!empty($row['customer_phone'])): ?>
                                            <a
                                                class="collection-action call"
                                                href="tel:<?= cc_h($row['customer_phone']) ?>"
                                                title="Call customer"
                                            >
                                                <i class="bi bi-telephone-fill"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($phoneForWhatsapp !== ''): ?>
                                            <a
                                                class="collection-action whatsapp"
                                                href="https://wa.me/<?= cc_h($phoneForWhatsapp) ?>"
                                                target="_blank"
                                                rel="noopener"
                                                title="Open WhatsApp"
                                            >
                                                <i class="bi bi-whatsapp"></i>
                                            </a>
                                        <?php endif; ?>

                                        <button
                                            type="button"
                                            class="collection-action remark"
                                            title="Add remark"
                                            data-remark-row="<?= cc_h(json_encode(array(
                                                'customer_id' => (int)$row['customer_id'],
                                                'scheme_id' => (int)$row['scheme_id'],
                                                'term_id' => (int)$row['term_id'],
                                                'customer_name' => $row['customer_name'],
                                                'scheme_name' => $row['scheme_name'],
                                                'term_no' => $row['term_no'],
                                                'due_date' => $row['due_date'],
                                                'remark' => $row['remark'],
                                                'next_followup_date' => $row['next_followup_date'],
                                                'remark_updated_at' => $row['remark_updated_at'],
                                                'remark_by' => $row['remark_by']
                                            ), JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                                        >
                                            <i class="bi bi-chat-left-text-fill"></i>
                                        </button>

                                        <a
                                            class="collection-action collect"
                                            href="a-payment-collect.php?customer_id=<?= (int)$row['customer_id'] ?>&scheme_id=<?= (int)$row['scheme_id'] ?>&term_id=<?= (int)$row['term_id'] ?>&scheme_details_id=<?= (int)$row['term_id'] ?>&payable_amount=<?= urlencode((string)$row['balance_amount']) ?>"
                                            title="Collect payment"
                                        >
                                            <i class="bi bi-currency-rupee"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="12">No pending collection records found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>

                    <?php if ($rows): ?>
                        <tfoot>
                        <tr>
                            <th colspan="6">Filtered Total</th>
                            <th>₹<?= cc_money($totalPayableAmount) ?></th>
                            <th>₹<?= cc_money($totalPaidAmount) ?></th>
                            <th>₹<?= cc_money($totalPendingAmount) ?></th>
                            <th colspan="3"></th>
                        </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>

            <div class="collection-pagination">
                <span id="pendingPageInfo">Showing 0 to 0 of 0 entries</span>

                <div>
                    <button type="button" id="pendingPrevious">Previous</button>
                    <button type="button" id="pendingNext">Next</button>
                </div>
            </div>
        </section>
    </main>

    <div class="live-filter-loading" id="pendingFilterLoading" hidden>
        <div>
            <span class="live-filter-spinner"></span>
            <strong>Updating pending collections...</strong>
        </div>
    </div>

    <div class="collection-modal-backdrop" id="remarkModalBackdrop" hidden>
        <div class="collection-modal" role="dialog" aria-modal="true" aria-labelledby="remarkModalTitle">
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= cc_h($csrfToken) ?>">
                <input type="hidden" name="action" value="save_remark">
                <input type="hidden" name="return_query" value="<?= cc_h($queryString) ?>">
                <input type="hidden" name="customer_id" id="remarkCustomerId">
                <input type="hidden" name="scheme_id" id="remarkSchemeId">
                <input type="hidden" name="term_id" id="remarkTermId">

                <div class="collection-modal-header">
                    <div>
                        <h2 id="remarkModalTitle">Pending Collection Remark</h2>
                        <p id="remarkModalSubtitle"></p>
                    </div>

                    <button type="button" id="closeRemarkModal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="collection-modal-body">
                    <div class="remark-history-box">
                        <strong>Previous Remark</strong>
                        <p id="previousRemark">No previous remark.</p>
                        <small id="previousRemarkMeta"></small>
                    </div>

                    <div class="collection-field">
                        <label for="remarkText">Reason / Remark</label>
                        <textarea
                            name="remark"
                            id="remarkText"
                            rows="4"
                            maxlength="1000"
                            placeholder="Called customer. Customer will pay tomorrow..."
                            required
                        ></textarea>
                    </div>

                    <div class="collection-field">
                        <label for="nextFollowupDate">Next Follow-up Date</label>
                        <input
                            type="date"
                            name="next_followup_date"
                            id="nextFollowupDate"
                        >
                    </div>
                </div>

                <div class="collection-modal-footer">
                    <button type="button" class="collection-button neutral" id="cancelRemarkModal">
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="collection-button success"
                        <?= !$remarkTableAvailable ? 'disabled' : '' ?>
                    >
                        <i class="bi bi-check2-circle"></i>
                        Save Remark
                    </button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .collection-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: var(--section-gap, 14px);
            margin-bottom: var(--section-gap, 14px);
        }

        .collection-heading h1 {
            margin: 0;
            color: var(--heading);
            font-size: var(--page-heading-size, 23px);
            font-weight: 800;
            letter-spacing: -.025em;
        }

        .collection-heading h1 i {
            margin-right: 6px;
            color: var(--primary);
        }

        .collection-heading p {
            margin: 6px 0 0;
            color: var(--secondary);
            font-size: var(--paragraph-size, 11px);
        }

        .collection-heading-actions,
        .collection-card-tools {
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
            color: var(--secondary);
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

        .collection-button:disabled {
            cursor: not-allowed;
            opacity: .45;
        }

        .collection-alert {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: var(--section-gap, 14px);
            padding: 11px 13px;
            border: 1px solid;
            border-radius: var(--card-radius);
            font-size: var(--paragraph-size, 11px);
            font-weight: 650;
        }

        .collection-alert.success {
            color: #087a43;
            background: #e8f8ef;
            border-color: #b8e7cc;
        }

        .collection-alert.error {
            color: #b42318;
            background: #fee9e7;
            border-color: #f6c4bf;
        }

        .collection-alert.warning {
            color: #8a5a00;
            background: #fff7df;
            border-color: #f1d58a;
        }

        .collection-summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: var(--summary-card-gap, 12px);
            margin-bottom: var(--section-gap, 14px);
        }

        .collection-summary-card {
            min-width: 0;
            min-height: 94px;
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
            font-size: var(--summary-value-size, 19px);
            line-height: 1;
            font-weight: 800;
        }

        .collection-card {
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
            grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 11px;
            align-items: end;
            padding: 16px;
        }

        .collection-filter-grid .search-field {
            grid-column: span 2;
        }

        .live-filter-note {
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 11px;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
            border: 1px dashed color-mix(in srgb, var(--primary) 32%, var(--border));
            border-radius: var(--input-radius);
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .toolbar-live-status {
            display: inline-flex !important;
            align-items: center;
            gap: 7px;
            color: var(--muted) !important;
            font-size: var(--label-size, 10px);
        }

        .collection-field label {
            display: block;
            margin-bottom: 7px;
            color: var(--secondary);
            font-size: var(--label-size, 10px);
            font-weight: 750;
        }

        .collection-field input,
        .collection-field select,
        .collection-field textarea {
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

        .collection-field textarea {
            min-height: 90px;
            resize: vertical;
        }

        .collection-field input:focus,
        .collection-field select:focus,
        .collection-field textarea:focus {
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
        }

        .filter-button {
            min-height: 40px;
        }

        .collection-pill {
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

        .collection-pill.danger {
            color: #b42318;
            background: #fee9e7;
            border-color: #f6c4bf;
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
            width: min(270px, 40vw);
        }

        .collection-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .collection-table {
            width: 100%;
            min-width: 1450px;
            border-collapse: collapse;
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

        .remark-cell {
            max-width: 270px;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .success-text {
            color: #087a43 !important;
            font-weight: 750;
        }

        .danger-text {
            color: var(--danger) !important;
            font-weight: 750;
        }

        .collection-actions {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .collection-action {
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            color: #fff;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            font-size: 11px;
        }

        .collection-action.call {
            background: #1769f6;
        }

        .collection-action.whatsapp {
            background: #16a34a;
        }

        .collection-action.remark {
            background: var(--warning);
        }

        .collection-action.collect {
            background: var(--success);
        }

        .empty-row td {
            padding: 30px 16px;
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

        .collection-modal-backdrop {
            position: fixed;
            z-index: 3000;
            inset: 0;
            display: grid;
            place-items: center;
            padding: 18px;
            background: rgba(15, 23, 42, .48);
            backdrop-filter: blur(4px);
        }

        .collection-modal-backdrop[hidden] {
            display: none;
        }

        .collection-modal {
            width: min(620px, 100%);
            max-height: calc(100vh - 36px);
            overflow-y: auto;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: 0 24px 70px rgba(15, 23, 42, .24);
        }

        .collection-modal-header,
        .collection-modal-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
        }

        .collection-modal-footer {
            justify-content: flex-end;
            border-top: 1px solid var(--border);
            border-bottom: 0;
        }

        .collection-modal-header h2 {
            margin: 0;
            color: var(--heading);
            font-size: 16px;
            font-weight: 800;
        }

        .collection-modal-header p {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 10px;
        }

        .collection-modal-header > button {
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

        .collection-modal-body {
            display: grid;
            gap: 14px;
            padding: 16px;
        }

        .remark-history-box {
            padding: 12px;
            color: var(--secondary);
            background: color-mix(in srgb, var(--page-bg) 68%, var(--card-bg));
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        .remark-history-box strong {
            color: var(--heading);
            font-size: 11px;
        }

        .remark-history-box p {
            margin: 7px 0 4px;
            font-size: 11px;
            line-height: 1.5;
        }

        .remark-history-box small {
            color: var(--muted);
            font-size: 9px;
        }

        .collection-page,
        .collection-card,
        .collection-card-header,
        .collection-table-wrap {
            min-width: 0;
            max-width: 100%;
        }

        .collection-card-header {
            flex-wrap: wrap;
        }

        .collection-table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
        }

        .collection-actions {
            flex-wrap: wrap;
        }

        .live-filter-loading {
            position: fixed;
            z-index: 4100;
            inset: 0;
            display: grid;
            place-items: center;
            padding: 18px;
            background: rgba(15, 23, 42, .38);
            backdrop-filter: blur(3px);
        }

        .live-filter-loading[hidden] {
            display: none;
        }

        .live-filter-loading > div {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 14px 18px;
            color: var(--heading);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 18px 55px rgba(15, 23, 42, .2);
            font-size: 11px;
        }

        .live-filter-spinner {
            width: 22px;
            height: 22px;
            border: 3px solid color-mix(in srgb, var(--primary) 18%, var(--border));
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: liveFilterSpin .7s linear infinite;
        }

        @keyframes liveFilterSpin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 1350px) {
            .collection-summary-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            .collection-filter-grid {
                grid-template-columns: repeat(3, minmax(165px, 1fr));
            }
        }

        @media (max-width: 850px) {
            .collection-heading,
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

            .collection-heading-actions .collection-button {
                flex: 1;
            }
        }

        @media (max-width: 980px) {
            .collection-filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .collection-filter-grid .search-field {
                grid-column: 1 / -1;
            }

            .collection-summary-card {
                min-height: 82px;
            }
        }

        @media (max-width: 580px) {
            .business-page-content.collection-page {
                padding-left: 8px !important;
                padding-right: 8px !important;
            }

            .collection-filter-grid,
            .collection-summary-grid {
                grid-template-columns: 1fr !important;
            }

            .collection-filter-grid .search-field {
                grid-column: auto;
            }

            .collection-heading-actions,
            .collection-card-tools,
            .collection-heading-actions .collection-button,
            .collection-card-tools .collection-pill {
                width: 100%;
            }

            .collection-heading-actions .collection-button,
            .collection-card-tools .collection-pill {
                justify-content: center;
            }

            .collection-table-toolbar label,
            .toolbar-live-status {
                width: 100%;
                justify-content: space-between;
            }

            .collection-modal-backdrop {
                padding: 8px;
            }

            .collection-modal {
                width: 100%;
                max-height: calc(100vh - 16px);
                border-radius: 10px;
            }

            .collection-modal-footer {
                flex-direction: column-reverse;
            }

            .collection-modal-footer .collection-button {
                width: 100%;
            }
        }

        @media print {
            .business-sidebar,
            .business-topbar,
            .collection-heading-actions,
            .filter-card,
            .collection-table-toolbar,
            .collection-pagination,
            .collection-alert,
            .no-print {
                display: none !important;
            }

            .business-main-shell,
            .business-page-content {
                margin: 0 !important;
                padding: 0 !important;
            }

            .collection-summary-grid {
                grid-template-columns: repeat(5, 1fr);
            }

            .collection-summary-card,
            .collection-card {
                box-shadow: none !important;
            }

            .collection-table {
                min-width: 0;
                width: 100%;
            }

            .collection-table th,
            .collection-table td {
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

        var dataRows = Array.prototype.slice.call(
            document.querySelectorAll(
                "#pendingCollectionTable tbody tr.pending-data-row"
            )
        );

        var state = {
            page: 1,
            size: 50,
            search: document.getElementById("search").value.toLowerCase().trim()
        };

        function escapeHtml(value) {
            return String(value == null ? "" : value)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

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

            document.getElementById("visiblePendingCount").textContent =
                rows.length.toLocaleString();

            document.getElementById("pendingPageInfo").textContent =
                rows.length
                    ? "Showing " + (start + 1) + " to " +
                      (start + visibleRows.length) + " of " +
                      rows.length + " entries"
                    : "Showing 0 to 0 of 0 entries";

            document.getElementById("pendingPrevious").disabled =
                state.page <= 1;

            document.getElementById("pendingNext").disabled =
                state.page >= totalPages;
        }

        document.getElementById("pendingPageSize")
            .addEventListener("change", function (event) {
                state.size = parseInt(event.target.value || 50, 10);
                state.page = 1;
                renderRows();
            });

        var pendingFilterForm = document.getElementById("pendingFilterForm");
        var pendingSearch = document.getElementById("search");
        var pendingFilterTimer = null;
        var pendingInitialSearch = pendingSearch.value.trim();

        function showPendingFilterLoading() {
            document.getElementById("pendingFilterLoading").hidden = false;
        }

        function submitPendingFilters(delay) {
            window.clearTimeout(pendingFilterTimer);
            pendingFilterTimer = window.setTimeout(function () {
                showPendingFilterLoading();
                pendingFilterForm.submit();
            }, delay || 0);
        }

        pendingSearch.addEventListener("input", function (event) {
            state.search = event.target.value.toLowerCase().trim();
            state.page = 1;
            renderRows();

            if (event.target.value.trim() !== pendingInitialSearch) {
                submitPendingFilters(650);
            }
        });

        document.getElementById("pendingPrevious")
            .addEventListener("click", function () {
                if (state.page > 1) {
                    state.page--;
                    renderRows();
                }
            });

        document.getElementById("pendingNext")
            .addEventListener("click", function () {
                var rows = filteredRows();

                if (state.page * state.size < rows.length) {
                    state.page++;
                    renderRows();
                }
            });

        var period = document.getElementById("period");
        var fromDate = document.getElementById("from_date");
        var toDate = document.getElementById("to_date");

        function updateDateFields() {
            var enabled = period.value === "between";
            fromDate.disabled = !enabled;
            toDate.disabled = !enabled;
        }

        period.addEventListener("change", function () {
            updateDateFields();

            if (period.value !== "between") {
                submitPendingFilters(80);
            } else if (fromDate.value && toDate.value) {
                submitPendingFilters(80);
            }
        });

        [fromDate, toDate].forEach(function (input) {
            input.addEventListener("change", function () {
                if (period.value === "between" && fromDate.value && toDate.value) {
                    submitPendingFilters(80);
                }
            });
        });

        ["scheme_id", "due_day", "remark_status"].forEach(function (id) {
            document.getElementById(id).addEventListener("change", function () {
                submitPendingFilters(80);
            });
        });

        pendingFilterForm.addEventListener("submit", function () {
            showPendingFilterLoading();
        });

        updateDateFields();

        var modalBackdrop = document.getElementById("remarkModalBackdrop");
        var closeButtons = [
            document.getElementById("closeRemarkModal"),
            document.getElementById("cancelRemarkModal")
        ];

        function closeRemarkModal() {
            modalBackdrop.hidden = true;
            document.body.style.overflow = "";
        }

        document.querySelectorAll("[data-remark-row]")
            .forEach(function (button) {
                button.addEventListener("click", function () {
                    var row = {};

                    try {
                        row = JSON.parse(
                            button.getAttribute("data-remark-row") || "{}"
                        );
                    } catch (error) {
                        alert("Unable to open this collection remark.");
                        return;
                    }

                    document.getElementById("remarkCustomerId").value =
                        row.customer_id || "";

                    document.getElementById("remarkSchemeId").value =
                        row.scheme_id || "";

                    document.getElementById("remarkTermId").value =
                        row.term_id || "";

                    document.getElementById("remarkModalSubtitle").textContent =
                        (row.customer_name || "") +
                        " · " +
                        (row.scheme_name || "") +
                        " · Term " +
                        (row.term_no || "") +
                        " · Due " +
                        (row.due_date || "");

                    document.getElementById("remarkText").value =
                        row.remark || "";

                    document.getElementById("nextFollowupDate").value =
                        row.next_followup_date || "";

                    document.getElementById("previousRemark").textContent =
                        row.remark || "No previous remark.";

                    document.getElementById("previousRemarkMeta").textContent =
                        row.remark_updated_at
                            ? row.remark_updated_at +
                              (row.remark_by ? " · " + row.remark_by : "")
                            : "";

                    modalBackdrop.hidden = false;
                    document.body.style.overflow = "hidden";
                });
            });

        closeButtons.forEach(function (button) {
            button.addEventListener("click", closeRemarkModal);
        });

        modalBackdrop.addEventListener("click", function (event) {
            if (event.target === modalBackdrop) {
                closeRemarkModal();
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && !modalBackdrop.hidden) {
                closeRemarkModal();
            }
        });

        window.exportPendingCollection = function () {
            var table = document.getElementById("pendingCollectionTable");
            var clone = table.cloneNode(true);

            clone.querySelectorAll(".no-print").forEach(function (element) {
                element.remove();
            });

            clone.querySelectorAll("tr[hidden]").forEach(function (row) {
                row.hidden = false;
            });

            var html =
                '<html><head><meta charset="UTF-8"></head><body>' +
                '<h2>Pending Collection Report</h2>' +
                clone.outerHTML +
                '</body></html>';

            var blob = new Blob([html], {
                type: "application/vnd.ms-excel;charset=utf-8;"
            });

            var url = URL.createObjectURL(blob);
            var link = document.createElement("a");

            link.href = url;
            link.download = <?= json_encode(cc_export_filename('pending_collection')) ?>;
            document.body.appendChild(link);
            link.click();
            link.remove();

            window.setTimeout(function () {
                URL.revokeObjectURL(url);
            }, 500);
        };

        window.printCollectionTable = function () {
            window.print();
        };

        renderRows();
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
