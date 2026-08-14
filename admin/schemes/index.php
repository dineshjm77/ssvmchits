<?php
require_once __DIR__ . '/_bootstrap.php';

scheme_require_permission($pdo, 'schemes.view');

$pageTitle = 'Chit Schemes';
$pageHeading = 'Chit Schemes';

$search = trim((string)($_GET['search'] ?? ''));
$modeFilter = in_array(
    (string)($_GET['mode'] ?? ''),
    ['', 'dynamic', 'fixed'],
    true
) ? (string)($_GET['mode'] ?? '') : '';
$frequencyFilter = in_array(
    (string)($_GET['frequency'] ?? ''),
    ['', 'Monthly', 'Weekly'],
    true
) ? (string)($_GET['frequency'] ?? '') : '';
$statusFilter = in_array(
    (string)($_GET['status'] ?? ''),
    ['', 'Active', 'Inactive'],
    true
) ? (string)($_GET['status'] ?? '') : '';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;
$where = ['s.business_id = ?', 's.branch_id = ?', 's.deleted_at IS NULL'];
$params = [business_current_id(), business_current_branch_id()];

if ($search !== '') {
    $where[] = '(
        s.scheme_code LIKE ?
        OR s.scheme_name LIKE ?
        OR CAST(s.scheme_amount AS CHAR) LIKE ?
    )';
    $value = '%' . $search . '%';
    array_push($params, $value, $value, $value);
}

if ($modeFilter !== '') {
    $where[] = 's.scheme_mode = ?';
    $params[] = $modeFilter;
}

if ($frequencyFilter !== '') {
    $where[] = 's.due_frequency = ?';
    $params[] = $frequencyFilter;
}

if ($statusFilter !== '') {
    $activeStatusCondition = scheme_status_active_condition($pdo, 's');
    $where[] = $statusFilter === 'Active'
        ? '(' . $activeStatusCondition . ')'
        : 'NOT (' . $activeStatusCondition . ')';
}

$whereSql = implode(' AND ', $where);
$totalFiltered = (int)business_scalar(
    $pdo,
    "SELECT COUNT(*) FROM chit_schemes s WHERE {$whereSql}",
    $params,
    0
);
$totalPages = max(1, (int)ceil($totalFiltered / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$schemes = business_rows(
    $pdo,
    "SELECT
        s.id,
        s.scheme_code,
        s.scheme_name,
        s.scheme_mode,
        s.scheme_amount,
        s.member_limit,
        s.duration_months,
        s.duration_weeks,
        s.due_frequency,
        s.start_date,
        s.per_term_amount,
        s.status,
        (
            SELECT COUNT(*)
            FROM tbl_scheme_customer_bookings b
            WHERE b.business_id = s.business_id
              AND b.branch_id = s.branch_id
              AND b.scheme_id = s.id
              AND LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'
        ) AS confirmed_customer_count
    FROM chit_schemes s
    WHERE {$whereSql}
    ORDER BY s.id DESC
    LIMIT {$perPage} OFFSET {$offset}",
    $params
);

$scope = [business_current_id(), business_current_branch_id()];
$totalSchemes = (int)business_scalar(
    $pdo,
    "SELECT COUNT(*) FROM chit_schemes
     WHERE business_id = ? AND branch_id = ? AND deleted_at IS NULL",
    $scope,
    0
);
$activeStatusCondition = scheme_status_active_condition($pdo, 's');
$activeSchemes = (int)business_scalar(
    $pdo,
    "SELECT COUNT(*) FROM chit_schemes s
     WHERE s.business_id = ?
       AND s.branch_id = ?
       AND s.deleted_at IS NULL
       AND ({$activeStatusCondition})",
    $scope,
    0
);
$monthlySchemes = (int)business_scalar(
    $pdo,
    "SELECT COUNT(*) FROM chit_schemes
     WHERE business_id = ? AND branch_id = ? AND deleted_at IS NULL
       AND due_frequency = 'Monthly'",
    $scope,
    0
);
$weeklySchemes = (int)business_scalar(
    $pdo,
    "SELECT COUNT(*) FROM chit_schemes
     WHERE business_id = ? AND branch_id = ? AND deleted_at IS NULL
       AND due_frequency = 'Weekly'",
    $scope,
    0
);

$queryBase = [
    'search' => $search,
    'mode' => $modeFilter,
    'frequency' => $frequencyFilter,
    'status' => $statusFilter
];

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>

    <main class="business-page-content">
        <section class="scheme-page-heading">
            <div>
                <h1>Chit Scheme Management</h1>
                <p>Create schemes and confirm customers into each plan.</p>
            </div>

            <div class="scheme-heading-actions">
                <?php if (scheme_can($pdo, 'schemes.create')): ?>
                    <a href="add.php" class="scheme-btn primary">
                        <i class="bi bi-plus-circle-fill"></i>
                        Add Scheme
                    </a>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($schemeFlash): ?>
            <div class="scheme-alert <?= $schemeFlash['type'] === 'success' ? 'success' : 'error' ?>">
                <i class="bi <?= $schemeFlash['type'] === 'success'
                    ? 'bi-check-circle-fill'
                    : 'bi-exclamation-circle-fill' ?>"></i>
                <span><?= scheme_escape($schemeFlash['message']) ?></span>
                <button type="button" onclick="this.parentElement.remove()">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        <?php endif; ?>

        <section class="scheme-stat-grid">
            <article class="scheme-stat-card">
                <span class="scheme-stat-icon blue"><i class="bi bi-grid-3x3-gap-fill"></i></span>
                <div class="scheme-stat-copy">
                    <span>Total Schemes</span>
                    <strong><?= number_format($totalSchemes) ?></strong>
                    <small>Selected branch</small>
                </div>
            </article>

            <article class="scheme-stat-card">
                <span class="scheme-stat-icon green"><i class="bi bi-check-circle-fill"></i></span>
                <div class="scheme-stat-copy">
                    <span>Active Schemes</span>
                    <strong><?= number_format($activeSchemes) ?></strong>
                    <small>Available for booking</small>
                </div>
            </article>

            <article class="scheme-stat-card">
                <span class="scheme-stat-icon purple"><i class="bi bi-calendar3"></i></span>
                <div class="scheme-stat-copy">
                    <span>Monthly Plans</span>
                    <strong><?= number_format($monthlySchemes) ?></strong>
                    <small>Month-based schedules</small>
                </div>
            </article>

            <article class="scheme-stat-card">
                <span class="scheme-stat-icon orange"><i class="bi bi-calendar-week-fill"></i></span>
                <div class="scheme-stat-copy">
                    <span>Weekly Plans</span>
                    <strong><?= number_format($weeklySchemes) ?></strong>
                    <small>Seven-day schedules</small>
                </div>
            </article>
        </section>

        <section class="scheme-card">
            <div class="scheme-card-header">
                <div>
                    <h2>Scheme List</h2>
                    <p>Manage schemes and their confirmed customers.</p>
                </div>
            </div>

            <form method="get" class="scheme-filter-form">
                <div class="scheme-filter-control has-icon">
                    <i class="bi bi-search"></i>
                    <input
                        type="search"
                        name="search"
                        value="<?= scheme_escape($search) ?>"
                        placeholder="Search scheme name, code or amount"
                    >
                </div>

                <div class="scheme-filter-control">
                    <select name="mode">
                        <option value="">All Calculation Types</option>
                        <option value="dynamic" <?= $modeFilter === 'dynamic' ? 'selected' : '' ?>>Dynamic</option>
                        <option value="fixed" <?= $modeFilter === 'fixed' ? 'selected' : '' ?>>Fixed</option>
                    </select>
                </div>

                <div class="scheme-filter-control">
                    <select name="frequency">
                        <option value="">All Plan Frequencies</option>
                        <option value="Monthly" <?= $frequencyFilter === 'Monthly' ? 'selected' : '' ?>>Monthly Plan</option>
                        <option value="Weekly" <?= $frequencyFilter === 'Weekly' ? 'selected' : '' ?>>Weekly Plan</option>
                    </select>
                </div>

                <div class="scheme-filter-control">
                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= $statusFilter === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="scheme-filter-actions">
                    <button type="submit" class="scheme-btn primary">
                        <i class="bi bi-funnel-fill"></i>
                        Filter
                    </button>
                    <a href="index.php" class="scheme-btn">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        Reset
                    </a>
                </div>
            </form>

            <div class="scheme-table-wrap">
                <table class="scheme-table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Scheme</th>
                        <th>Calculation</th>
                        <th>Frequency</th>
                        <th>Amount</th>
                        <th>Members</th>
                        <th>Confirmed</th>
                        <th>Available</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($schemes): ?>
                        <?php foreach ($schemes as $index => $row): ?>
                            <?php
                            $termCount = $row['due_frequency'] === 'Weekly'
                                ? (int)$row['duration_weeks']
                                : (int)$row['duration_months'];
                            $unit = $row['due_frequency'] === 'Weekly' ? 'week' : 'month';
                            $confirmedCount = (int)$row['confirmed_customer_count'];
                            $availableCount = max(0, (int)$row['member_limit'] - $confirmedCount);
                            $rowStatus = scheme_status($row['status'] ?? null);
                            $rowIsActive = $rowStatus === 'Active';
                            ?>
                            <tr>
                                <td><?= $offset + $index + 1 ?></td>
                                <td>
                                    <div class="scheme-name-cell">
                                        <span class="scheme-list-icon">
                                            <i class="bi <?= $row['due_frequency'] === 'Weekly'
                                                ? 'bi-calendar-week-fill'
                                                : 'bi-calendar3' ?>"></i>
                                        </span>
                                        <div>
                                            <strong><?= scheme_escape($row['scheme_name']) ?></strong>
                                            <span><?= scheme_escape($row['scheme_code'] ?: 'No code') ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="scheme-badge <?= scheme_escape($row['scheme_mode']) ?>">
                                        <?= ucfirst(scheme_escape($row['scheme_mode'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="scheme-badge <?= $row['due_frequency'] === 'Weekly' ? 'weekly' : 'monthly' ?>">
                                        <?= scheme_escape($row['due_frequency']) ?>
                                    </span>
                                </td>
                                <td><strong>₹<?= number_format((float)$row['scheme_amount'], 2) ?></strong></td>
                                <td><?= number_format((int)$row['member_limit']) ?></td>
                                <td>
                                    <span class="scheme-customer-count confirmed">
                                        <?= number_format($confirmedCount) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="scheme-customer-count <?= $availableCount > 0 ? 'available' : 'full' ?>">
                                        <?= number_format($availableCount) ?>
                                    </span>
                                </td>
                                <td><?= number_format($termCount) ?> <?= $unit . ($termCount === 1 ? '' : 's') ?></td>
                                <td>
                                    <span class="scheme-badge <?= strtolower($rowStatus) ?>">
                                        <?= scheme_escape($rowStatus) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="scheme-action-group">
                                        <?php if (scheme_can($pdo, 'schemes.assign_customers')): ?>
                                            <a
                                                href="customers.php?id=<?= (int)$row['id'] ?>"
                                                class="scheme-action-button customer-add"
                                                title="<?= $availableCount > 0 ? 'Add Customers' : 'View Scheme Customers' ?>"
                                            >
                                                <i class="bi <?= $availableCount > 0 ? 'bi-person-plus-fill' : 'bi-people-fill' ?>"></i>
                                            </a>
                                        <?php endif; ?>

                                        <a href="export-excel.php?id=<?= (int)$row['id'] ?>" class="scheme-action-button excel-download" title="Download Scheme Excel - No Customer Data">
                                            <i class="bi bi-file-earmark-excel-fill"></i>
                                        </a>

                                        <a href="view.php?id=<?= (int)$row['id'] ?>" class="scheme-action-button" title="View Scheme">
                                            <i class="bi bi-eye"></i>
                                        </a>

                                        <?php if (scheme_can($pdo, 'schemes.edit')): ?>
                                            <a href="edit.php?id=<?= (int)$row['id'] ?>" class="scheme-action-button" title="Edit Scheme">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if (scheme_can($pdo, 'schemes.status')): ?>
                                            <form method="post" action="status.php" onsubmit="return confirm('Change this scheme status?');">
                                                <input type="hidden" name="csrf_token" value="<?= scheme_escape($schemeCsrfToken) ?>">
                                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                                <input type="hidden" name="status" value="<?= $rowIsActive ? 'Inactive' : 'Active' ?>">
                                                <button type="submit" class="scheme-action-button <?= $rowIsActive ? 'danger' : '' ?>">
                                                    <i class="bi <?= $rowIsActive ? 'bi-pause-circle' : 'bi-play-circle' ?>"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11">
                                <div class="scheme-empty">
                                    <i class="bi bi-grid-3x3-gap"></i>
                                    <strong>No schemes found</strong>
                                    <span>Create a scheme or modify the selected filters.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="scheme-pagination-wrap">
                <span>
                    Showing <?= $totalFiltered > 0 ? number_format($offset + 1) : 0 ?>
                    to <?= number_format(min($offset + $perPage, $totalFiltered)) ?>
                    of <?= number_format($totalFiltered) ?> schemes
                </span>

                <?php if ($totalPages > 1): ?>
                    <nav class="scheme-pagination">
                        <?php if ($page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($queryBase, ['page' => $page - 1])) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                            <?php if ($p === $page): ?>
                                <span class="active"><?= $p ?></span>
                            <?php else: ?>
                                <a href="?<?= http_build_query(array_merge($queryBase, ['page' => $p])) ?>"><?= $p ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= http_build_query(array_merge($queryBase, ['page' => $page + 1])) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <style>
        .scheme-action-button.excel-download{color:#087a43;background:#e7f7ef;border-color:#b7ead1}
        .scheme-action-button.excel-download:hover{color:#fff;background:#00a65a;border-color:#00a65a}
    </style>
    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
