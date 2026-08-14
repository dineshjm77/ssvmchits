<?php
require_once __DIR__ . '/includes/business-auth.php';

$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);

if (function_exists('business_require_permission')) {
    business_require_permission($pdo, 'dashboard.view');
} elseif (function_exists('business_can') && !business_can($pdo, 'dashboard.view')) {
    http_response_code(403);
    exit('You do not have permission to view the dashboard.');
}

function db_h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function db_money($value)
{
    return '₹ ' . number_format((float)$value, 2);
}

function db_short_money($value)
{
    $value = (float)$value;
    $absolute = abs($value);

    if ($absolute >= 10000000) {
        return '₹ ' . rtrim(rtrim(number_format($value / 10000000, 2), '0'), '.') . ' Cr';
    }

    if ($absolute >= 100000) {
        return '₹ ' . rtrim(rtrim(number_format($value / 100000, 2), '0'), '.') . ' L';
    }

    if ($absolute >= 1000) {
        return '₹ ' . rtrim(rtrim(number_format($value / 1000, 1), '0'), '.') . ' K';
    }

    return '₹ ' . number_format($value, 0);
}

function db_date($value, $format = 'd M Y')
{
    if (!$value || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
        return '—';
    }

    $time = strtotime((string)$value);
    return $time ? date($format, $time) : '—';
}

function db_value(PDO $pdo, $sql, array $params = array(), $default = 0)
{
    try {
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $value = $statement->fetchColumn();
        return $value === false || $value === null ? $default : $value;
    } catch (Exception $exception) {
        return $default;
    }
}

function db_rows(PDO $pdo, $sql, array $params = array())
{
    try {
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $exception) {
        return array();
    }
}

function db_scope($alias, $businessId, $branchId, array &$params)
{
    $where = array($alias . '.business_id = ?');
    $params[] = $businessId;

    if ($branchId > 0) {
        $where[] = $alias . '.branch_id = ?';
        $params[] = $branchId;
    }

    return $where;
}

function db_status_class($status)
{
    $status = strtolower(trim((string)$status));

    if (in_array($status, array('success', 'paid', 'active', 'confirmed', 'completed'), true)) {
        return 'success';
    }

    if (in_array($status, array('pending', 'partial', 'due'), true)) {
        return 'warning';
    }

    if (in_array($status, array('failed', 'cancelled', 'inactive', 'overdue'), true)) {
        return 'danger';
    }

    return 'neutral';
}

$businessId = function_exists('business_current_id')
    ? (int)business_current_id()
    : (int)($_SESSION['business_id'] ?? 0);

$branchId = function_exists('business_current_branch_id')
    ? (int)business_current_branch_id()
    : (int)($_SESSION['branch_id'] ?? 0);

$currentUserName = trim((string)(
    $_SESSION['business_user']['name']
    ?? $_SESSION['user']['name']
    ?? $_SESSION['name']
    ?? $_SESSION['username']
    ?? 'Admin'
));

$pageTitle = 'Dashboard';
$pageHeading = 'Dashboard';

/* Summary values */
$params = array();
$where = db_scope('c', $businessId, $branchId, $params);
$where[] = 'c.deleted_at IS NULL';
$totalCustomers = (int)db_value(
    $pdo,
    'SELECT COUNT(*) FROM customers c WHERE ' . implode(' AND ', $where),
    $params,
    0
);

$params = array();
$where = db_scope('s', $businessId, $branchId, $params);
$where[] = 's.deleted_at IS NULL';
$where[] = "LOWER(TRIM(CAST(s.status AS CHAR))) IN ('1','active','yes','enabled')";
$activeSchemes = (int)db_value(
    $pdo,
    'SELECT COUNT(*) FROM chit_schemes s WHERE ' . implode(' AND ', $where),
    $params,
    0
);

$params = array();
$where = db_scope('cl', $businessId, $branchId, $params);
$where[] = 'cl.collection_date = CURDATE()';
$todayCollections = (float)db_value(
    $pdo,
    'SELECT COALESCE(SUM(cl.amount),0) FROM collections cl WHERE ' . implode(' AND ', $where),
    $params,
    0
);

$params = array();
$where = db_scope('cl', $businessId, $branchId, $params);
$where[] = 'YEAR(cl.collection_date) = YEAR(CURDATE())';
$where[] = 'MONTH(cl.collection_date) = MONTH(CURDATE())';
$monthlyRevenue = (float)db_value(
    $pdo,
    'SELECT COALESCE(SUM(cl.amount),0) FROM collections cl WHERE ' . implode(' AND ', $where),
    $params,
    0
);

$params = array();
$where = db_scope('ci', $businessId, $branchId, $params);
$where[] = 'COALESCE(ci.amount,0) > COALESCE(ci.paid_amount,0)';
$pendingDue = (float)db_value(
    $pdo,
    'SELECT COALESCE(SUM(GREATEST(COALESCE(ci.amount,0)-COALESCE(ci.paid_amount,0),0)),0)
     FROM chit_installments ci WHERE ' . implode(' AND ', $where),
    $params,
    0
);

$params = array();
$where = db_scope('ci', $businessId, $branchId, $params);
$where[] = 'YEAR(ci.due_date) = YEAR(CURDATE())';
$where[] = 'MONTH(ci.due_date) = MONTH(CURDATE())';
$monthlyTarget = (float)db_value(
    $pdo,
    'SELECT COALESCE(SUM(ci.amount),0) FROM chit_installments ci WHERE ' . implode(' AND ', $where),
    $params,
    0
);

$params = array();
$where = db_scope('a', $businessId, $branchId, $params);
$where[] = 'YEARWEEK(a.auction_date,1) = YEARWEEK(CURDATE(),1)';
$auctionsThisWeek = (int)db_value(
    $pdo,
    'SELECT COUNT(*) FROM auctions a WHERE ' . implode(' AND ', $where),
    $params,
    0
);

/* Collection trend */
$daysInMonth = (int)date('t');
$trendLabels = array();
$trendValues = array();

for ($day = 1; $day <= $daysInMonth; $day++) {
    $trendLabels[] = $day . ' ' . date('M');
    $trendValues[$day] = 0;
}

$params = array();
$where = db_scope('cl', $businessId, $branchId, $params);
$where[] = 'YEAR(cl.collection_date) = YEAR(CURDATE())';
$where[] = 'MONTH(cl.collection_date) = MONTH(CURDATE())';
$trendRows = db_rows(
    $pdo,
    'SELECT DAY(cl.collection_date) AS day_no, COALESCE(SUM(cl.amount),0) AS total_amount
     FROM collections cl
     WHERE ' . implode(' AND ', $where) . '
     GROUP BY DAY(cl.collection_date)
     ORDER BY DAY(cl.collection_date)',
    $params
);

foreach ($trendRows as $trendRow) {
    $dayNo = (int)$trendRow['day_no'];
    if ($dayNo >= 1 && $dayNo <= $daysInMonth) {
        $trendValues[$dayNo] = (float)$trendRow['total_amount'];
    }
}

$trendValues = array_values($trendValues);

/* Scheme performance */
$params = array();
$where = db_scope('s', $businessId, $branchId, $params);
$where[] = 's.deleted_at IS NULL';
$schemePerformance = db_rows(
    $pdo,
    "SELECT
        s.id,
        s.scheme_name,
        s.scheme_code,
        s.member_limit,
        (
            SELECT COUNT(*)
            FROM tbl_scheme_customer_bookings b
            WHERE b.business_id = s.business_id
              AND b.branch_id = s.branch_id
              AND b.scheme_id = s.id
              AND LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'
              AND b.deleted_at IS NULL
        ) AS confirmed_members,
        (
            SELECT COALESCE(SUM(sp.amount),0)
            FROM tbl_scheme_payments sp
            WHERE sp.business_id = s.business_id
              AND sp.branch_id = s.branch_id
              AND sp.tbl_scheme_id = s.id
              AND LOWER(TRIM(CAST(sp.status AS CHAR))) IN ('1','active','yes','enabled')
        ) AS collected_amount
     FROM chit_schemes s
     WHERE " . implode(' AND ', $where) . "
     ORDER BY collected_amount DESC, confirmed_members DESC, s.id DESC
     LIMIT 5",
    $params
);

/* Upcoming dates */
$params = array();
$where = db_scope('t', $businessId, $branchId, $params);
$where[] = 't.term_date >= CURDATE()';
$upcomingDates = db_rows(
    $pdo,
    'SELECT t.term_no, t.term_date, t.payable_amount, s.scheme_name, s.scheme_code
     FROM chit_scheme_terms t
     INNER JOIN chit_schemes s
        ON s.id = t.scheme_id
       AND s.business_id = t.business_id
       AND s.branch_id = t.branch_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY t.term_date ASC, t.term_no ASC
     LIMIT 3',
    $params
);

/* Recent transactions */
$params = array();
$where = db_scope('cl', $businessId, $branchId, $params);
$recentTransactions = db_rows(
    $pdo,
    "SELECT
        cl.id,
        cl.receipt_no,
        cl.collection_date,
        cl.amount,
        cl.payment_mode,
        cl.status,
        COALESCE(NULLIF(cu.name,''),'Unknown Customer') AS customer_name,
        COALESCE((
            SELECT s2.scheme_name
            FROM tbl_scheme_customer_bookings b2
            INNER JOIN chit_schemes s2 ON s2.id = b2.scheme_id
            WHERE b2.business_id = cl.business_id
              AND b2.branch_id = cl.branch_id
              AND b2.customer_id = cl.customer_id
              AND LOWER(TRIM(CAST(b2.booking_status AS CHAR))) = 'confirmed'
            ORDER BY b2.id DESC
            LIMIT 1
        ),'—') AS scheme_name
     FROM collections cl
     LEFT JOIN customers cu ON cu.id = cl.customer_id
     WHERE " . implode(' AND ', $where) . "
     ORDER BY cl.collection_date DESC, cl.id DESC
     LIMIT 5",
    $params
);

/* Due collections */
$params = array();
$where = db_scope('ci', $businessId, $branchId, $params);
$where[] = 'COALESCE(ci.amount,0) > COALESCE(ci.paid_amount,0)';
$dueCollections = db_rows(
    $pdo,
    'SELECT
        ci.due_date,
        GREATEST(COALESCE(ci.amount,0)-COALESCE(ci.paid_amount,0),0) AS due_amount,
        COALESCE(NULLIF(cu.name,\'\'),\'Unknown Customer\') AS customer_name,
        COALESCE(NULLIF(cs.scheme_name,\'\'),\'—\') AS scheme_name
     FROM chit_installments ci
     INNER JOIN chit_members cm ON cm.id = ci.member_id
     INNER JOIN customers cu ON cu.id = cm.customer_id
     LEFT JOIN chit_groups cg ON cg.id = cm.group_id
     LEFT JOIN chit_schemes cs ON cs.id = cg.scheme_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY ci.due_date ASC
     LIMIT 5',
    $params
);

/* Activities */
$params = array();
$where = db_scope('al', $businessId, $branchId, $params);
$recentActivities = db_rows(
    $pdo,
    'SELECT al.module, al.activity_type, al.description, al.employee_name, al.created_at
     FROM activity_logs al
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY al.created_at DESC, al.id DESC
     LIMIT 4',
    $params
);

/* Calendar */
$calendarYear = (int)date('Y');
$calendarMonth = (int)date('n');
$calendarToday = (int)date('j');
$firstDayTimestamp = mktime(0, 0, 0, $calendarMonth, 1, $calendarYear);
$calendarStartWeekday = (int)date('w', $firstDayTimestamp);
$calendarDays = (int)date('t', $firstDayTimestamp);
$calendarCells = array();

for ($i = 0; $i < $calendarStartWeekday; $i++) {
    $calendarCells[] = '';
}

for ($day = 1; $day <= $calendarDays; $day++) {
    $calendarCells[] = $day;
}

while (count($calendarCells) % 7 !== 0) {
    $calendarCells[] = '';
}

$collectionProgress = $monthlyTarget > 0
    ? min(100, round(($monthlyRevenue / $monthlyTarget) * 100))
    : ($monthlyRevenue > 0 ? 100 : 0);

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content dash-page">
        <section class="dash-welcome">
            <div>
                <h1>Welcome back, <?= db_h($currentUserName) ?>! <span>👋</span></h1>
                <p>Here is what is happening with your chit business today.</p>
            </div>

            <div class="dash-date"><i class="bi bi-calendar3"></i><?= db_h(date('d M Y')) ?></div>
        </section>

        <section class="dash-stats">
            <article class="dash-stat"><span class="dash-stat-icon purple"><i class="bi bi-people-fill"></i></span><div><small>Total Customers</small><strong><?= number_format($totalCustomers) ?></strong><em class="good"><i class="bi bi-arrow-up"></i> Active records</em></div></article>
            <article class="dash-stat"><span class="dash-stat-icon blue"><i class="bi bi-layers-fill"></i></span><div><small>Active Schemes</small><strong><?= number_format($activeSchemes) ?></strong><em class="good"><i class="bi bi-arrow-up"></i> Available schemes</em></div></article>
            <article class="dash-stat"><span class="dash-stat-icon green"><i class="bi bi-currency-rupee"></i></span><div><small>Today Collections</small><strong><?= db_h(db_short_money($todayCollections)) ?></strong><em class="good"><i class="bi bi-arrow-up"></i> Collected today</em></div></article>
            <article class="dash-stat"><span class="dash-stat-icon orange"><i class="bi bi-receipt-cutoff"></i></span><div><small>Pending Due</small><strong><?= db_h(db_short_money($pendingDue)) ?></strong><em class="bad"><i class="bi bi-arrow-up"></i> Pending amount</em></div></article>
            <article class="dash-stat"><span class="dash-stat-icon violet"><i class="bi bi-wallet2"></i></span><div><small>Monthly Revenue</small><strong><?= db_h(db_short_money($monthlyRevenue)) ?></strong><em class="good"><i class="bi bi-arrow-up"></i> Current month</em></div></article>
            <article class="dash-stat"><span class="dash-stat-icon indigo"><i class="bi bi-hammer"></i></span><div><small>Auctions This Week</small><strong><?= number_format($auctionsThisWeek) ?></strong><em>Current week</em></div></article>
        </section>

        <section class="dash-grid-top">
            <article class="dash-card trend-card">
                <div class="dash-card-head"><h2>Collections Trend <span>(This Month)</span></h2><span class="dash-chip"><?= db_h(date('F Y')) ?><i class="bi bi-chevron-down"></i></span></div>
                <div class="chart-wrap"><canvas id="collectionTrend"></canvas></div>
            </article>

            <article class="dash-card">
                <div class="dash-card-head"><h2>Scheme Performance <span>(Top 5)</span></h2><a href="schemes/">View All</a></div>
                <div class="dash-table-wrap">
                    <table class="dash-table">
                        <thead><tr><th>Scheme Name</th><th>Members</th><th>Collection</th><th>Progress</th></tr></thead>
                        <tbody>
                        <?php if ($schemePerformance): ?>
                            <?php foreach ($schemePerformance as $scheme): ?>
                                <?php
                                $limit = max(1, (int)$scheme['member_limit']);
                                $members = (int)$scheme['confirmed_members'];
                                $progress = min(100, round(($members / $limit) * 100));
                                ?>
                                <tr>
                                    <td><strong><?= db_h($scheme['scheme_name']) ?></strong><small><?= db_h($scheme['scheme_code'] ?: 'No code') ?></small></td>
                                    <td><?= number_format($members) ?>/<?= number_format($limit) ?></td>
                                    <td><?= db_h(db_short_money($scheme['collected_amount'])) ?></td>
                                    <td><div class="progress-row"><span><i style="width:<?= (int)$progress ?>%"></i></span><b><?= (int)$progress ?>%</b></div></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="dash-empty">No scheme performance data.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <aside class="dash-card upcoming-card">
                <div class="dash-card-head"><h2>Upcoming Chit Dates</h2><a href="schemes/">View Calendar</a></div>
                <div class="upcoming-list">
                    <?php if ($upcomingDates): ?>
                        <?php foreach ($upcomingDates as $index => $item): ?>
                            <div class="upcoming-item">
                                <span class="upcoming-date <?= $index === 1 ? 'green' : ($index === 2 ? 'orange' : 'purple') ?>"><small><?= db_h(strtoupper(date('M', strtotime($item['term_date'])))) ?></small><strong><?= db_h(date('d', strtotime($item['term_date']))) ?></strong></span>
                                <div><strong><?= db_h($item['scheme_name']) ?></strong><span>Term <?= number_format((int)$item['term_no']) ?></span><small><?= db_h(db_date($item['term_date'], 'd M Y (D)')) ?></small></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="dash-empty">No upcoming chit dates.</div>
                    <?php endif; ?>
                </div>
                <a class="dash-footer-link" href="schemes/">View All Upcoming <i class="bi bi-chevron-right"></i></a>
            </aside>
        </section>

        <section class="dash-grid-middle">
            <article class="dash-card transactions-card">
                <div class="dash-card-head"><h2>Recent Transactions</h2><a href="collection-history.php">View All</a></div>
                <div class="dash-table-wrap">
                    <table class="dash-table">
                        <thead><tr><th>Receipt No.</th><th>Date</th><th>Customer</th><th>Scheme</th><th>Amount</th><th>Payment Mode</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if ($recentTransactions): ?>
                            <?php foreach ($recentTransactions as $row): ?>
                                <tr>
                                    <td><a class="receipt-link" href="collection-history.php"><?= db_h($row['receipt_no'] ?: ('RCPT-' . str_pad((string)$row['id'], 6, '0', STR_PAD_LEFT))) ?></a></td>
                                    <td><?= db_h(db_date($row['collection_date'])) ?></td>
                                    <td><strong><?= db_h($row['customer_name']) ?></strong></td>
                                    <td><?= db_h($row['scheme_name']) ?></td>
                                    <td><strong><?= db_h(db_money($row['amount'])) ?></strong></td>
                                    <td><?= db_h($row['payment_mode'] ?: '—') ?></td>
                                    <td><span class="status-pill <?= db_h(db_status_class($row['status'])) ?>"><?= db_h($row['status'] ?: 'Success') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="dash-empty">No recent collection transactions.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="dash-card due-card">
                <div class="dash-card-head"><h2>Due Collections</h2><a href="pending-collection-list.php">View All</a></div>
                <div class="dash-table-wrap">
                    <table class="dash-table">
                        <thead><tr><th>Customer</th><th>Scheme</th><th>Due Amount</th><th>Due Date</th></tr></thead>
                        <tbody>
                        <?php if ($dueCollections): ?>
                            <?php foreach ($dueCollections as $row): ?>
                                <tr><td><strong><?= db_h($row['customer_name']) ?></strong></td><td><?= db_h($row['scheme_name']) ?></td><td class="danger-text"><?= db_h(db_money($row['due_amount'])) ?></td><td class="danger-text"><?= db_h(db_date($row['due_date'])) ?></td></tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="dash-empty">No pending installment dues.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <aside class="dash-side-stack">
                <article class="dash-card">
                    <div class="dash-card-head"><h2>Quick Actions</h2></div>
                    <div class="quick-grid">
                        <a href="customers/add.php"><i class="bi bi-person-plus-fill purple"></i><strong>Add Customer</strong></a>
                        <a href="schemes/add.php"><i class="bi bi-layers-fill green"></i><strong>Create Scheme</strong></a>
                        <a href="a-payment-collect.php"><i class="bi bi-currency-rupee blue"></i><strong>Record Collection</strong></a>
                        <a href="updated_chit_taken_info.php"><i class="bi bi-hammer orange"></i><strong>New Auction</strong></a>
                        <a href="a-payment-collect.php"><i class="bi bi-wallet2 violet"></i><strong>Receive Payment</strong></a>
                        <a href="full-report.php"><i class="bi bi-bar-chart-fill indigo"></i><strong>View Reports</strong></a>
                    </div>
                </article>

                <article class="dash-card calendar-card">
                    <div class="dash-card-head"><h2>Calendar</h2></div>
                    <div class="calendar-head"><button type="button"><i class="bi bi-chevron-left"></i></button><strong><?= db_h(date('F Y', $firstDayTimestamp)) ?></strong><button type="button"><i class="bi bi-chevron-right"></i></button></div>
                    <div class="calendar-grid weekdays"><?php foreach (array('Sun','Mon','Tue','Wed','Thu','Fri','Sat') as $weekDay): ?><span><?= db_h($weekDay) ?></span><?php endforeach; ?></div>
                    <div class="calendar-grid days"><?php foreach ($calendarCells as $calendarDay): ?><span class="<?= $calendarDay === $calendarToday ? 'today' : '' ?>"><?= $calendarDay !== '' ? (int)$calendarDay : '' ?></span><?php endforeach; ?></div>
                </article>
            </aside>
        </section>

        <section class="dash-grid-bottom">
            <article class="dash-card activities-card">
                <div class="dash-card-head"><h2><i class="bi bi-bell-fill"></i> Recent Activities &amp; Reminders</h2></div>
                <div class="activity-grid">
                    <?php if ($recentActivities): ?>
                        <?php
                        $activityIcons = array('bi-bell-fill','bi-hammer','bi-receipt-cutoff','bi-people-fill');
                        $activityColors = array('purple','orange','green','blue');
                        ?>
                        <?php foreach ($recentActivities as $index => $activity): ?>
                            <div class="activity-item"><span class="activity-icon <?= db_h($activityColors[$index % 4]) ?>"><i class="bi <?= db_h($activityIcons[$index % 4]) ?>"></i></span><div><strong><?= db_h($activity['module'] ?: $activity['activity_type']) ?></strong><span><?= db_h($activity['description']) ?></span><small><?= db_h(db_date($activity['created_at'], 'd M Y h:i A')) ?></small></div></div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="dash-empty">No recent activities recorded.</div>
                    <?php endif; ?>
                </div>
            </article>

            <article class="dash-card progress-card">
                <div class="dash-card-head"><h2>Collection Progress <span>(This Month)</span></h2></div>
                <div class="progress-content">
                    <div class="donut" style="--angle:<?= (int)round($collectionProgress * 3.6) ?>deg"><div><strong><?= (int)$collectionProgress ?>%</strong><span>Collected</span></div></div>
                    <div class="legend">
                        <div><i class="green"></i><span>Collected</span><strong><?= db_h(db_short_money($monthlyRevenue)) ?></strong></div>
                        <div><i class="purple"></i><span>Pending</span><strong><?= db_h(db_short_money(max($monthlyTarget - $monthlyRevenue, 0))) ?></strong></div>
                        <div><i class="gray"></i><span>Total Target</span><strong><?= db_h(db_short_money($monthlyTarget)) ?></strong></div>
                    </div>
                </div>
            </article>
        </section>
    </main>

    <style>
        .dash-page{color:var(--text,#2b3654)}
        .dash-welcome{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:14px}.dash-welcome h1{margin:0;color:var(--heading,#111b3a);font-size:var(--page-heading-size,23px);font-weight:800;letter-spacing:-.03em}.dash-welcome p{margin:5px 0 0;color:var(--secondary,#667085);font-size:var(--paragraph-size,11px)}.dash-date{min-height:42px;display:flex;align-items:center;gap:8px;padding:9px 13px;background:var(--card-bg,#fff);border:1px solid var(--border,#e7e9f1);border-radius:var(--button-radius,9px);box-shadow:var(--card-shadow);font-size:var(--label-size,10px);font-weight:700}
        .dash-stats{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:var(--summary-card-gap,12px);margin-bottom:14px}.dash-stat{min-width:0;min-height:var(--summary-card-height,105px);display:flex;align-items:center;gap:12px;padding:var(--summary-card-padding-y,15px) var(--summary-card-padding-x,15px);background:var(--summary-card-bg,#fff);border:1px solid var(--summary-card-border,#e8eaf2);border-radius:var(--summary-card-radius,14px);box-shadow:var(--card-shadow);overflow:hidden}.dash-stat-icon{flex:0 0 var(--summary-icon-box-size,44px);width:var(--summary-icon-box-size,44px);height:var(--summary-icon-box-size,44px);display:grid;place-items:center;color:#fff;border-radius:50%;font-size:var(--summary-icon-size,18px);box-shadow:0 8px 20px rgba(60,35,166,.16)}.dash-stat-icon.purple{background:linear-gradient(135deg,#7a4df5,#5b2df4)}.dash-stat-icon.blue{background:linear-gradient(135deg,#2f7cf7,#1769f6)}.dash-stat-icon.green{background:linear-gradient(135deg,#18c77a,#0da85e)}.dash-stat-icon.orange{background:linear-gradient(135deg,#ffad28,#ff7900)}.dash-stat-icon.violet{background:linear-gradient(135deg,#886cff,#6247e8)}.dash-stat-icon.indigo{background:linear-gradient(135deg,#3478f6,#1f57d7)}.dash-stat>div{min-width:0;display:flex;flex-direction:column}.dash-stat small{color:var(--summary-label-color,#667085);font-size:var(--summary-label-size,10px);font-weight:650;white-space:nowrap}.dash-stat strong{margin-top:7px;color:var(--summary-value-color,#111b3a);font-size:var(--summary-value-size,20px);font-weight:800;line-height:1.05;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.dash-stat em{margin-top:7px;color:var(--summary-subtext-color,#98a2b3);font-size:var(--summary-subtext-size,8px);font-style:normal;font-weight:600;white-space:nowrap}.dash-stat em.good{color:var(--success,#12b76a)}.dash-stat em.bad{color:var(--danger,#f04438)}
        .dash-grid-top{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1.02fr) minmax(270px,.64fr);gap:14px;margin-bottom:14px}.dash-grid-middle{display:grid;grid-template-columns:minmax(0,1.28fr) minmax(0,.92fr) minmax(270px,.64fr);gap:14px;margin-bottom:14px}.dash-grid-bottom{display:grid;grid-template-columns:minmax(0,1.9fr) minmax(310px,.65fr);gap:14px}.dash-card{min-width:0;background:var(--content-card-bg,#fff);border:1px solid var(--border,#e7e9f1);border-radius:var(--card-radius,14px);box-shadow:var(--card-shadow);overflow:hidden}.dash-card-head{min-height:54px;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:var(--content-card-header-padding-y,13px) var(--content-card-header-padding-x,15px);background:var(--content-card-header-bg,#fff);border-bottom:1px solid var(--border,#e7e9f1)}.dash-card-head h2{margin:0;color:var(--heading,#111b3a);font-size:var(--section-heading-size,14px);font-weight:800}.dash-card-head h2 span{color:var(--secondary,#667085);font-weight:600}.dash-card-head>a,.dash-footer-link{color:var(--primary,#5b2df4);text-decoration:none;font-size:var(--label-size,10px);font-weight:750}.dash-chip{display:inline-flex;align-items:center;gap:7px;padding:7px 10px;border:1px solid var(--border,#e7e9f1);border-radius:var(--button-radius,9px);font-size:var(--label-size,10px);font-weight:700}.chart-wrap{height:300px;padding:14px}.chart-wrap canvas{width:100%!important;height:100%!important}
        .dash-table-wrap{overflow-x:auto}.dash-table{width:100%;border-collapse:collapse}.dash-table th,.dash-table td{padding:11px 13px;text-align:left;vertical-align:middle;white-space:nowrap;border-bottom:1px solid color-mix(in srgb,var(--border,#e7e9f1) 78%,transparent);color:var(--secondary,#667085);font-size:var(--table-text-size,10px)}.dash-table th{background:color-mix(in srgb,var(--page-bg,#f7f8fc) 55%,var(--card-bg,#fff));font-weight:750}.dash-table td strong{color:var(--heading,#111b3a);font-weight:750}.dash-table td small{display:block;margin-top:3px;color:var(--muted,#98a2b3);font-size:max(calc(var(--table-text-size,10px) - 1px),8px)}.progress-row{min-width:140px;display:flex;align-items:center;gap:8px}.progress-row span{flex:1;height:6px;background:#eceaf7;border-radius:999px;overflow:hidden}.progress-row span i{display:block;height:100%;background:linear-gradient(90deg,var(--primary,#5b2df4),#9a7cff);border-radius:inherit}.progress-row b{min-width:32px;color:var(--heading,#111b3a);font-size:var(--table-text-size,10px)}
        .upcoming-list{padding:4px 14px}.upcoming-item{display:flex;align-items:center;gap:11px;padding:11px 0;border-bottom:1px solid var(--border,#e7e9f1)}.upcoming-item:last-child{border-bottom:0}.upcoming-date{flex:0 0 48px;overflow:hidden;text-align:center;background:#fff;border:1px solid var(--border,#e7e9f1);border-radius:8px}.upcoming-date small{display:block;padding:4px;color:#fff;background:var(--primary,#5b2df4);font-size:8px;font-weight:800}.upcoming-date.green small{background:var(--success,#12b76a)}.upcoming-date.orange small{background:var(--warning,#ff8a00)}.upcoming-date strong{display:block;padding:5px;color:var(--heading,#111b3a);font-size:17px;font-weight:800}.upcoming-item>div{min-width:0;display:flex;flex-direction:column}.upcoming-item>div strong{color:var(--heading,#111b3a);font-size:var(--table-text-size,10px);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.upcoming-item>div span,.upcoming-item>div small{margin-top:3px;color:var(--secondary,#667085);font-size:9px}.upcoming-item>div small{color:var(--muted,#98a2b3)}.dash-footer-link{display:flex;align-items:center;justify-content:space-between;padding:11px 14px;background:#faf9ff;border-top:1px solid var(--border,#e7e9f1)}
        .receipt-link{color:var(--primary,#5b2df4);text-decoration:none;font-weight:750}.status-pill{display:inline-flex;padding:5px 8px;border-radius:999px;font-size:9px;font-weight:750}.status-pill.success{color:#087a43;background:#e5f8ee}.status-pill.warning{color:#9a5a00;background:#fff2d8}.status-pill.danger{color:#b42318;background:#fee9e7}.status-pill.neutral{color:var(--secondary,#667085);background:var(--page-bg,#f7f8fc)}.danger-text{color:var(--danger,#f04438)!important;font-weight:750}.dash-side-stack{display:flex;flex-direction:column;gap:14px}.quick-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px;padding:12px}.quick-grid a{min-height:78px;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:7px;padding:9px 6px;color:var(--secondary,#667085);text-align:center;text-decoration:none;border:1px solid var(--border,#e7e9f1);border-radius:10px;background:#fff}.quick-grid a:hover{border-color:var(--primary,#5b2df4);transform:translateY(-2px)}.quick-grid i{font-size:20px}.quick-grid strong{font-size:9px;font-weight:700}.quick-grid .purple{color:#6d3df5}.quick-grid .green{color:var(--success,#12b76a)}.quick-grid .blue{color:#1769f6}.quick-grid .orange{color:var(--warning,#ff8a00)}.quick-grid .violet{color:#8268f4}.quick-grid .indigo{color:#4d46df}
        .calendar-card{padding-bottom:12px}.calendar-head{display:flex;align-items:center;justify-content:space-between;padding:12px 14px 7px}.calendar-head button{width:30px;height:30px;display:grid;place-items:center;color:var(--secondary,#667085);background:transparent;border:0}.calendar-head strong{color:var(--heading,#111b3a);font-size:var(--label-size,10px)}.calendar-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:2px;padding:0 13px}.calendar-grid.weekdays span{padding:5px 0;color:var(--muted,#98a2b3);text-align:center;font-size:9px;font-weight:700}.calendar-grid.days span{min-height:28px;display:grid;place-items:center;color:var(--secondary,#667085);border-radius:50%;font-size:9px;font-weight:700}.calendar-grid.days span.today{color:#fff;background:var(--primary,#5b2df4)}
        .activities-card .dash-card-head i{margin-right:7px;color:var(--primary,#5b2df4)}.activity-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr))}.activity-item{min-width:0;display:flex;align-items:center;gap:11px;padding:16px;border-right:1px solid var(--border,#e7e9f1)}.activity-item:last-child{border-right:0}.activity-icon{flex:0 0 42px;width:42px;height:42px;display:grid;place-items:center;border-radius:50%;font-size:17px}.activity-icon.purple{color:#6333f0;background:#f0ebff}.activity-icon.orange{color:#ff8700;background:#fff2df}.activity-icon.green{color:var(--success,#12b76a);background:#e7f8ef}.activity-icon.blue{color:#1769f6;background:#e9f2ff}.activity-item>div{min-width:0;display:flex;flex-direction:column}.activity-item strong,.activity-item span,.activity-item small{overflow:hidden;white-space:nowrap;text-overflow:ellipsis}.activity-item strong{color:var(--heading,#111b3a);font-size:var(--label-size,10px)}.activity-item span,.activity-item small{margin-top:4px;color:var(--secondary,#667085);font-size:9px}.activity-item small{color:var(--muted,#98a2b3)}
        .progress-content{display:flex;align-items:center;justify-content:space-between;gap:19px;padding:18px}.donut{flex:0 0 118px;width:118px;height:118px;display:grid;place-items:center;background:conic-gradient(var(--success,#12b76a) 0 var(--angle),#e8e5f7 var(--angle) 360deg);border-radius:50%}.donut:before{content:"";grid-area:1/1;width:78px;height:78px;background:#fff;border-radius:50%}.donut>div{z-index:1;grid-area:1/1;display:flex;align-items:center;flex-direction:column}.donut strong{color:var(--heading,#111b3a);font-size:22px}.donut span{margin-top:3px;color:var(--muted,#98a2b3);font-size:9px}.legend{flex:1;display:flex;flex-direction:column;gap:12px}.legend>div{display:grid;grid-template-columns:10px minmax(0,1fr) auto;align-items:center;gap:8px}.legend i{width:8px;height:8px;border-radius:50%}.legend i.green{background:var(--success,#12b76a)}.legend i.purple{background:var(--primary,#5b2df4)}.legend i.gray{background:var(--border,#e7e9f1)}.legend span{color:var(--secondary,#667085);font-size:var(--label-size,10px)}.legend strong{color:var(--heading,#111b3a);font-size:var(--label-size,10px);white-space:nowrap}.dash-empty{padding:26px 16px!important;color:var(--muted,#98a2b3)!important;text-align:center!important;font-size:var(--paragraph-size,11px)!important;font-weight:650}
        @media(max-width:1450px){.dash-stats{grid-template-columns:repeat(3,minmax(0,1fr))}.dash-grid-top,.dash-grid-middle{grid-template-columns:repeat(2,minmax(0,1fr))}.upcoming-card,.dash-side-stack{grid-column:1/-1}.dash-side-stack{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:1050px){.dash-grid-top,.dash-grid-middle,.dash-grid-bottom{grid-template-columns:1fr}.upcoming-card,.dash-side-stack{grid-column:auto}.activity-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:760px){.dash-welcome{align-items:flex-start;flex-direction:column}.dash-stats,.dash-side-stack{grid-template-columns:1fr}.activity-grid{grid-template-columns:1fr}.activity-item{border-right:0;border-bottom:1px solid var(--border,#e7e9f1)}.progress-content{flex-direction:column}}
        @media(max-width:520px){.quick-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.dash-card-head{align-items:flex-start;flex-direction:column}}
    </style>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
    (function () {
        var canvas = document.getElementById('collectionTrend');
        if (!canvas || typeof Chart === 'undefined') {
            return;
        }

        var labels = <?= json_encode($trendLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        var values = <?= json_encode($trendValues, JSON_NUMERIC_CHECK) ?>;
        var rootStyles = getComputedStyle(document.documentElement);
        var primary = rootStyles.getPropertyValue('--primary').trim() || '#5B2DF4';
        var border = rootStyles.getPropertyValue('--border').trim() || '#E7E9F1';
        var muted = rootStyles.getPropertyValue('--muted').trim() || '#98A2B3';

        new Chart(canvas, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    borderColor: primary,
                    backgroundColor: 'rgba(91,45,244,.10)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: .35,
                    pointRadius: 2.8,
                    pointHoverRadius: 5,
                    pointBackgroundColor: primary,
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {mode: 'index', intersect: false},
                plugins: {
                    legend: {display: false},
                    tooltip: {
                        displayColors: false,
                        callbacks: {
                            label: function (context) {
                                return '₹ ' + Number(context.parsed.y || 0).toLocaleString('en-IN');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {display: false},
                        ticks: {color: muted, maxTicksLimit: 7, font: {size: 10, weight: '600'}}
                    },
                    y: {
                        beginAtZero: true,
                        grid: {color: border, borderDash: [4, 4]},
                        ticks: {
                            color: muted,
                            font: {size: 10, weight: '600'},
                            callback: function (value) {
                                if (value >= 100000) return '₹' + (value / 100000).toFixed(1) + 'L';
                                if (value >= 1000) return '₹' + (value / 1000).toFixed(0) + 'K';
                                return '₹' + value;
                            }
                        }
                    }
                }
            }
        });
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
