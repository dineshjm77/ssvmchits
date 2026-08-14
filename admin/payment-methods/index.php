<?php
require_once __DIR__ . "/_bootstrap.php";

payment_method_require_permission($pdo, "payment_options.view");

$pageTitle = "Payment Methods";
$pageHeading = "Payment Methods";

$search = trim((string)($_GET["search"] ?? ""));
$typeFilter = trim((string)($_GET["type"] ?? ""));
$statusFilter = trim((string)($_GET["status"] ?? ""));

if (!in_array($typeFilter, array_merge([""], payment_method_types()), true)) {
    $typeFilter = "";
}

if (!in_array($statusFilter, ["", "Active", "Inactive"], true)) {
    $statusFilter = "";
}

$page = max(1, (int)($_GET["page"] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = [
    "business_id = ?",
    "branch_id = ?",
    "deleted_at IS NULL"
];
$params = [business_current_id(), business_current_branch_id()];

if ($search !== "") {
    $where[] = "(
        payment_name LIKE ?
        OR payment_code LIKE ?
        OR payment_type LIKE ?
        OR description LIKE ?
    )";
    $searchValue = "%" . $search . "%";
    array_push($params, $searchValue, $searchValue, $searchValue, $searchValue);
}

if ($typeFilter !== "") {
    $where[] = "payment_type = ?";
    $params[] = $typeFilter;
}

if ($statusFilter !== "") {
    $where[] = "status = ?";
    $params[] = $statusFilter;
}

$whereSql = implode(" AND ", $where);

$totalFiltered = (int)business_scalar(
    $pdo,
    "SELECT COUNT(*) FROM payment_methods WHERE {$whereSql}",
    $params,
    0
);

$totalPages = max(1, (int)ceil($totalFiltered / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$methods = business_rows(
    $pdo,
    "
        SELECT
            id,
            payment_name,
            payment_code,
            payment_type,
            icon,
            description,
            is_default,
            status,
            sort_order,
            created_at
        FROM payment_methods
        WHERE {$whereSql}
        ORDER BY is_default DESC, sort_order ASC, payment_name ASC
        LIMIT {$perPage} OFFSET {$offset}
    ",
    $params
);

$scopeParams = [business_current_id(), business_current_branch_id()];

$totalMethods = (int)business_scalar(
    $pdo,
    "
        SELECT COUNT(*)
        FROM payment_methods
        WHERE business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
    ",
    $scopeParams,
    0
);

$activeMethods = (int)business_scalar(
    $pdo,
    "
        SELECT COUNT(*)
        FROM payment_methods
        WHERE business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
          AND status = 'Active'
    ",
    $scopeParams,
    0
);

$onlineMethods = (int)business_scalar(
    $pdo,
    "
        SELECT COUNT(*)
        FROM payment_methods
        WHERE business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
          AND status = 'Active'
          AND payment_type IN ('UPI', 'Card', 'Bank Transfer', 'Wallet', 'Online')
    ",
    $scopeParams,
    0
);

$defaultMethodName = (string)business_scalar(
    $pdo,
    "
        SELECT payment_name
        FROM payment_methods
        WHERE business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
          AND status = 'Active'
          AND is_default = 1
        ORDER BY id ASC
        LIMIT 1
    ",
    $scopeParams,
    "Not Set"
);

$queryBase = [
    "search" => $search,
    "type" => $typeFilter,
    "status" => $statusFilter
];

include __DIR__ . "/../includes/business-header.php";
include __DIR__ . "/../includes/business-sidebar.php";
?>

<div class="business-main-shell">
    <?php include __DIR__ . "/../includes/business-topbar.php"; ?>

    <main class="business-page-content">
        <section class="payment-method-page-heading">
            <div>
                <h1>Payment Method Management</h1>
                <p>
                    Create payment options for
                    <strong><?= payment_method_escape($_SESSION["business_branch_name"] ?? "") ?></strong>.
                </p>
            </div>

            <div class="payment-method-heading-actions">
                <?php if (payment_method_can($pdo, "payment_options.create")): ?>
                    <a href="add.php" class="payment-method-btn primary">
                        <i class="bi bi-plus-circle-fill"></i>
                        Add Payment Method
                    </a>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($paymentMethodFlash): ?>
            <div class="payment-method-alert <?= $paymentMethodFlash["type"] === "success" ? "success" : "error" ?>">
                <i class="bi <?= $paymentMethodFlash["type"] === "success"
                    ? "bi-check-circle-fill"
                    : "bi-exclamation-circle-fill" ?>"></i>
                <span><?= payment_method_escape($paymentMethodFlash["message"]) ?></span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        <?php endif; ?>

        <section class="payment-method-stat-grid">
            <article class="payment-method-stat-card">
                <span class="payment-method-stat-icon blue">
                    <i class="bi bi-wallet2"></i>
                </span>
                <div class="payment-method-stat-copy">
                    <span>Total Methods</span>
                    <strong><?= number_format($totalMethods) ?></strong>
                    <small>Selected branch</small>
                </div>
            </article>

            <article class="payment-method-stat-card">
                <span class="payment-method-stat-icon green">
                    <i class="bi bi-check-circle-fill"></i>
                </span>
                <div class="payment-method-stat-copy">
                    <span>Active Methods</span>
                    <strong><?= number_format($activeMethods) ?></strong>
                    <small>Available during payment entry</small>
                </div>
            </article>

            <article class="payment-method-stat-card">
                <span class="payment-method-stat-icon orange">
                    <i class="bi bi-globe2"></i>
                </span>
                <div class="payment-method-stat-copy">
                    <span>Digital Methods</span>
                    <strong><?= number_format($onlineMethods) ?></strong>
                    <small>UPI, card, bank and online</small>
                </div>
            </article>

            <article class="payment-method-stat-card">
                <span class="payment-method-stat-icon purple">
                    <i class="bi bi-star-fill"></i>
                </span>
                <div class="payment-method-stat-copy">
                    <span>Default Method</span>
                    <strong style="font-size:min(var(--summary-value-size,22px),18px)">
                        <?= payment_method_escape($defaultMethodName) ?>
                    </strong>
                    <small>Preselected during payment entry</small>
                </div>
            </article>
        </section>

        <section class="payment-method-card">
            <div class="payment-method-card-header">
                <div>
                    <h2>Payment Method List</h2>
                    <p>Search, edit and activate branch payment options.</p>
                </div>
            </div>

            <form method="get" class="payment-method-filter-form">
                <div class="payment-method-filter-control has-icon">
                    <i class="bi bi-search"></i>
                    <input
                        type="search"
                        name="search"
                        value="<?= payment_method_escape($search) ?>"
                        placeholder="Search method name, code, type or description"
                    >
                </div>

                <div class="payment-method-filter-control">
                    <select name="type">
                        <option value="">All Payment Types</option>
                        <?php foreach (payment_method_types() as $type): ?>
                            <option
                                value="<?= payment_method_escape($type) ?>"
                                <?= $typeFilter === $type ? "selected" : "" ?>
                            >
                                <?= payment_method_escape($type) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="payment-method-filter-control">
                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="Active" <?= $statusFilter === "Active" ? "selected" : "" ?>>
                            Active
                        </option>
                        <option value="Inactive" <?= $statusFilter === "Inactive" ? "selected" : "" ?>>
                            Inactive
                        </option>
                    </select>
                </div>

                <div class="payment-method-filter-actions">
                    <button type="submit" class="payment-method-btn primary">
                        <i class="bi bi-funnel-fill"></i>
                        Filter
                    </button>

                    <a href="index.php" class="payment-method-btn">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        Reset
                    </a>
                </div>
            </form>

            <div class="payment-method-table-wrap">
                <table class="payment-method-table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Payment Method</th>
                        <th>Type</th>
                        <th>Default</th>
                        <th>Sort Order</th>
                        <th>Status</th>
                        <th>Created On</th>
                        <th>Actions</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($methods): ?>
                        <?php foreach ($methods as $index => $method): ?>
                            <tr>
                                <td><?= $offset + $index + 1 ?></td>

                                <td>
                                    <div class="payment-method-name-cell">
                                        <span class="payment-method-list-icon">
                                            <i class="bi <?= payment_method_escape($method["icon"]) ?>"></i>
                                        </span>

                                        <div>
                                            <strong><?= payment_method_escape($method["payment_name"]) ?></strong>
                                            <span><?= payment_method_escape($method["payment_code"]) ?></span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="payment-method-badge type">
                                        <?= payment_method_escape($method["payment_type"]) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if (!empty($method["is_default"])): ?>
                                        <span class="payment-method-badge default">
                                            <i class="bi bi-star-fill"></i>
                                            Default
                                        </span>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>

                                <td><?= number_format((int)$method["sort_order"]) ?></td>

                                <td>
                                    <span class="payment-method-badge <?= strtolower($method["status"]) ?>">
                                        <i class="bi <?= $method["status"] === "Active"
                                            ? "bi-check-circle-fill"
                                            : "bi-x-circle-fill" ?>"></i>
                                        <?= payment_method_escape($method["status"]) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= !empty($method["created_at"])
                                        ? payment_method_escape(date("d M Y", strtotime($method["created_at"])))
                                        : "—" ?>
                                </td>

                                <td>
                                    <div class="payment-method-action-group">
                                        <?php if (payment_method_can($pdo, "payment_options.edit")): ?>
                                            <a
                                                href="edit.php?id=<?= (int)$method["id"] ?>"
                                                class="payment-method-action-button"
                                                title="Edit Payment Method"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if (payment_method_can($pdo, "payment_options.status")): ?>
                                            <form
                                                method="post"
                                                action="status.php"
                                                onsubmit="return confirm('Change this payment method status?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= payment_method_escape($paymentMethodCsrfToken) ?>"
                                                >
                                                <input type="hidden" name="id" value="<?= (int)$method["id"] ?>">
                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="<?= $method["status"] === "Active" ? "Inactive" : "Active" ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="payment-method-action-button <?= $method["status"] === "Active" ? "danger" : "" ?>"
                                                    title="<?= $method["status"] === "Active" ? "Deactivate" : "Activate" ?>"
                                                >
                                                    <i class="bi <?= $method["status"] === "Active"
                                                        ? "bi-pause-circle"
                                                        : "bi-play-circle" ?>"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">
                                <div class="payment-method-empty">
                                    <i class="bi bi-wallet2"></i>
                                    <strong>No payment methods found</strong>
                                    <span>Create a payment method or modify the selected filters.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="payment-method-pagination-wrap">
                <span>
                    Showing
                    <?= $totalFiltered > 0 ? number_format($offset + 1) : 0 ?>
                    to
                    <?= number_format(min($offset + $perPage, $totalFiltered)) ?>
                    of
                    <?= number_format($totalFiltered) ?>
                    methods
                </span>

                <?php if ($totalPages > 1): ?>
                    <nav class="payment-method-pagination">
                        <?php if ($page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($queryBase, ["page" => $page - 1])) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);

                        for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++):
                        ?>
                            <?php if ($pageNumber === $page): ?>
                                <span class="active"><?= $pageNumber ?></span>
                            <?php else: ?>
                                <a href="?<?= http_build_query(array_merge($queryBase, ["page" => $pageNumber])) ?>">
                                    <?= $pageNumber ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= http_build_query(array_merge($queryBase, ["page" => $page + 1])) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include __DIR__ . "/_styles.php"; ?>
    <?php include __DIR__ . "/../includes/business-footer.php"; ?>
