<?php
require_once __DIR__ . '/_bootstrap.php';

$pageTitle = 'Businesses';
$pageHeading = 'Businesses';
$flash = business_get_flash();

$search = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$status = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$plan = isset($_GET['plan']) ? trim((string)$_GET['plan']) : '';
$subscription = isset($_GET['subscription']) ? trim((string)$_GET['subscription']) : '';
$page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1);
$perPage = 10;

$allowedStatuses = array('', 'Active', 'Inactive');
if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$allowedSubscriptionFilters = array('', 'active', 'lifetime', 'expiring', 'expired');
if (!in_array($subscription, $allowedSubscriptionFilters, true)) {
    $subscription = '';
}

$where = array();
$params = array();

if ($search !== '') {
    $where[] = '(b.business_name LIKE :search OR b.business_code LIKE :search OR b.owner_name LIKE :search OR b.email LIKE :search OR b.mobile LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

if ($status !== '') {
    $where[] = 'b.status = :status';
    $params[':status'] = $status;
}

if ($plan !== '') {
    $where[] = 'b.subscription_plan = :plan';
    $params[':plan'] = $plan;
}

if ($subscription === 'active') {
    $where[] = "b.status = 'Active' AND (b.subscription_end_date IS NULL OR b.subscription_end_date >= CURDATE())";
} elseif ($subscription === 'lifetime') {
    $where[] = "b.subscription_end_date IS NULL";
} elseif ($subscription === 'expiring') {
    $where[] = "b.status = 'Active' AND b.subscription_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
} elseif ($subscription === 'expired') {
    $where[] = 'b.subscription_end_date IS NOT NULL AND b.subscription_end_date < CURDATE()';
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStatement = $pdo->prepare('SELECT COUNT(*) FROM businesses b' . $whereSql);
foreach ($params as $key => $value) {
    $countStatement->bindValue($key, $value, PDO::PARAM_STR);
}
$countStatement->execute();
$totalFiltered = (int)$countStatement->fetchColumn();
$totalPages = max(1, (int)ceil($totalFiltered / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listSql = "SELECT b.*,
    (SELECT COUNT(*) FROM branches br WHERE br.business_id = b.id) AS branch_count,
    (SELECT COUNT(*) FROM users u WHERE u.business_id = b.id) AS user_count,
    (SELECT COUNT(*) FROM customers c WHERE c.business_id = b.id) AS customer_count
    FROM businesses b" . $whereSql . "
    ORDER BY b.id DESC
    LIMIT :limit OFFSET :offset";

$listStatement = $pdo->prepare($listSql);
foreach ($params as $key => $value) {
    $listStatement->bindValue($key, $value, PDO::PARAM_STR);
}
$listStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStatement->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStatement->execute();
$businesses = $listStatement->fetchAll(PDO::FETCH_ASSOC);

$plans = array();
try {
    $planStatement = $pdo->query("SELECT DISTINCT subscription_plan FROM businesses WHERE subscription_plan IS NOT NULL AND subscription_plan <> '' ORDER BY subscription_plan");
    $plans = $planStatement->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $exception) {
    $plans = array();
}

$totalBusinesses = (int)business_query_value($pdo, 'SELECT COUNT(*) FROM businesses', array(), 0);
$activeBusinesses = (int)business_query_value($pdo, "SELECT COUNT(*) FROM businesses WHERE status = 'Active'", array(), 0);
$inactiveBusinesses = (int)business_query_value($pdo, "SELECT COUNT(*) FROM businesses WHERE status = 'Inactive'", array(), 0);
$expiringBusinesses = (int)business_query_value(
    $pdo,
    "SELECT COUNT(*) FROM businesses WHERE status = 'Active' AND subscription_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)",
    array(),
    0
);
$lifetimeBusinesses = (int)business_query_value(
    $pdo,
    "SELECT COUNT(*) FROM businesses WHERE status = 'Active' AND subscription_end_date IS NULL",
    array(),
    0
);

$queryBase = $_GET;
unset($queryBase['page']);

include __DIR__ . '/../includes/platform-header.php';
include __DIR__ . '/../includes/platform-sidebar.php';
?>

<div class="main-shell">
    <?php include __DIR__ . '/../includes/platform-topbar.php'; ?>

    <main class="page-content">
        <section class="business-page-heading">
            <div>
                <h1>Businesses</h1>
                <p>Create, manage and monitor all chit businesses registered on the platform.</p>
            </div>

            <div class="heading-actions">
                <a class="business-button primary" href="add.php">
                    <i class="bi bi-building-add"></i>
                    Add Business
                </a>
            </div>
        </section>

        <?php if ($flash): ?>
            <div class="module-alert <?= business_h($flash['type']) ?>">
                <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>"></i>
                <span><?= business_h($flash['message']) ?></span>
                <button type="button" onclick="this.parentElement.remove()"><i class="bi bi-x-lg"></i></button>
            </div>
        <?php endif; ?>

        <section class="business-stat-grid">
            <article class="business-stat-card">
                <span class="business-stat-icon blue"><i class="bi bi-buildings-fill"></i></span>
                <div class="business-stat-copy">
                    <span>Total Businesses</span>
                    <strong><?= number_format($totalBusinesses) ?></strong>
                    <small>Registered on this platform</small>
                </div>
            </article>

            <article class="business-stat-card">
                <span class="business-stat-icon green"><i class="bi bi-check-circle-fill"></i></span>
                <div class="business-stat-copy">
                    <span>Active Businesses</span>
                    <strong><?= number_format($activeBusinesses) ?></strong>
                    <small>Currently allowed to operate</small>
                </div>
            </article>

            <article class="business-stat-card">
                <span class="business-stat-icon purple"><i class="bi bi-infinity"></i></span>
                <div class="business-stat-copy">
                    <span>Lifetime Businesses</span>
                    <strong><?= number_format($lifetimeBusinesses) ?></strong>
                    <small>No subscription expiry date</small>
                </div>
            </article>

            <article class="business-stat-card">
                <span class="business-stat-icon orange"><i class="bi bi-hourglass-split"></i></span>
                <div class="business-stat-copy">
                    <span>Expiring Soon</span>
                    <strong><?= number_format($expiringBusinesses) ?></strong>
                    <small>Within the next 30 days</small>
                </div>
            </article>
        </section>

        <section class="filter-card">
            <form method="get" class="business-filter-grid">
                <div class="field-group">
                    <label for="q">Search Business</label>
                    <input type="search" id="q" name="q" value="<?= business_h($search) ?>" placeholder="Name, code, owner, mobile or email">
                </div>

                <div class="field-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
                        <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="field-group">
                    <label for="plan">Plan</label>
                    <select id="plan" name="plan">
                        <option value="">All plans</option>
                        <?php foreach ($plans as $planOption): ?>
                            <option value="<?= business_h($planOption) ?>" <?= $plan === $planOption ? 'selected' : '' ?>><?= business_h($planOption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field-group">
                    <label for="subscription">Subscription</label>
                    <select id="subscription" name="subscription">
                        <option value="">All subscriptions</option>
                        <option value="active" <?= $subscription === 'active' ? 'selected' : '' ?>>Active subscription</option>
                        <option value="lifetime" <?= $subscription === 'lifetime' ? 'selected' : '' ?>>Lifetime</option>
                        <option value="expiring" <?= $subscription === 'expiring' ? 'selected' : '' ?>>Expiring soon</option>
                        <option value="expired" <?= $subscription === 'expired' ? 'selected' : '' ?>>Expired</option>
                    </select>
                </div>

                <div class="heading-actions filter-actions">
                    <button class="business-button primary" type="submit"><i class="bi bi-funnel-fill"></i> Filter</button>
                    <a class="business-button" href="index.php"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
                </div>
            </form>
        </section>

        <section class="table-card">
            <div class="table-card-header">
                <div>
                    <h2>Business List</h2>
                    <span><?= number_format($totalFiltered) ?> matching record<?= $totalFiltered === 1 ? '' : 's' ?></span>
                </div>
            </div>

            <div class="business-table-wrap">
                <table class="business-table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Business</th>
                        <th>Owner / Contact</th>
                        <th>Plan</th>
                        <th>Resources</th>
                        <th>Subscription End</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($businesses): ?>
                        <?php foreach ($businesses as $index => $business): ?>
                            <?php list($subscriptionLabel, $subscriptionClass) = business_status_meta($business); ?>
                            <tr>
                                <td><?= $offset + $index + 1 ?></td>
                                <td>
                                    <div class="business-name-cell">
                                        <div class="business-list-logo">
                                            <?php if (!empty($business['logo'])): ?>
                                                <img src="<?= business_h(business_logo_url($business['logo'])) ?>" alt="">
                                            <?php else: ?>
                                                <?= business_h(business_initials($business['business_name'])) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="business-name-copy">
                                            <strong><?= business_h($business['business_name']) ?></strong>
                                            <span><?= business_h($business['business_code']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-stack">
                                        <strong><?= business_h($business['owner_name'] ?: 'Not provided') ?></strong>
                                        <span><?= business_h($business['mobile'] ?: ($business['email'] ?: 'No contact')) ?></span>
                                    </div>
                                </td>
                                <td><?= business_h($business['subscription_plan'] ?: 'Unassigned') ?></td>
                                <td>
                                    <div class="action-group">
                                        <span class="count-pill" title="Branches"><i class="bi bi-diagram-3"></i><?= (int)$business['branch_count'] ?></span>
                                        <span class="count-pill" title="Users"><i class="bi bi-people"></i><?= (int)$business['user_count'] ?></span>
                                        <span class="count-pill" title="Customers"><i class="bi bi-person-vcard"></i><?= (int)$business['customer_count'] ?></span>
                                    </div>
                                </td>
                                <td><?= !empty($business['subscription_end_date']) ? business_h(date('d M Y', strtotime($business['subscription_end_date']))) : '<span class="lifetime-text"><i class="bi bi-infinity"></i> Lifetime</span>' ?></td>
                                <td><span class="badge-soft badge-<?= business_h($subscriptionClass) ?>"><?= business_h($subscriptionLabel) ?></span></td>
                                <td>
                                    <div class="action-group">
                                        <a class="icon-action" href="view.php?id=<?= (int)$business['id'] ?>" title="View"><i class="bi bi-eye-fill"></i></a>
                                        <a class="icon-action" href="edit.php?id=<?= (int)$business['id'] ?>" title="Edit"><i class="bi bi-pencil-fill"></i></a>

                                        <form method="post" action="status.php" onsubmit="return confirm('Change this business status?');">
                                            <input type="hidden" name="csrf_token" value="<?= business_h($businessCsrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$business['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $business['status'] === 'Active' ? 'Inactive' : 'Active' ?>">
                                            <button type="submit" class="icon-action <?= $business['status'] === 'Active' ? 'danger' : '' ?>" title="<?= $business['status'] === 'Active' ? 'Deactivate' : 'Activate' ?>">
                                                <i class="bi <?= $business['status'] === 'Active' ? 'bi-pause-fill' : 'bi-play-fill' ?>"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-table-state">
                                    <i class="bi bi-buildings"></i>
                                    No businesses match the selected filters.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalFiltered > 0): ?>
                <div class="pagination-row">
                    <span>Showing <?= $offset + 1 ?> to <?= min($offset + $perPage, $totalFiltered) ?> of <?= number_format($totalFiltered) ?></span>

                    <div class="pagination-links">
                        <?php if ($page > 1): ?>
                            <?php $previousQuery = array_merge($queryBase, array('page' => $page - 1)); ?>
                            <a href="?<?= business_h(http_build_query($previousQuery)) ?>"><i class="bi bi-chevron-left"></i></a>
                        <?php endif; ?>

                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++):
                            $pageQuery = array_merge($queryBase, array('page' => $pageNumber));
                        ?>
                            <?php if ($pageNumber === $page): ?>
                                <span class="active"><?= $pageNumber ?></span>
                            <?php else: ?>
                                <a href="?<?= business_h(http_build_query($pageQuery)) ?>"><?= $pageNumber ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <?php $nextQuery = array_merge($queryBase, array('page' => $page + 1)); ?>
                            <a href="?<?= business_h(http_build_query($nextQuery)) ?>"><i class="bi bi-chevron-right"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/platform-footer.php'; ?>
