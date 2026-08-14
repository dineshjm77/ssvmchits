<?php
require_once __DIR__ . "/_bootstrap.php";

customer_require_permission($pdo, "customers.view");

$pageTitle = "Customers";
$pageHeading = "Customers";

$search = trim((string)($_GET["search"] ?? ""));
$statusFilter = trim((string)($_GET["status"] ?? ""));
$relationFilter = trim((string)($_GET["relation"] ?? ""));
$lateFilter = trim((string)($_GET["late_payment"] ?? ""));

if (!in_array($statusFilter, ["", "Active", "Inactive"], true)) {
    $statusFilter = "";
}

if (!in_array($relationFilter, ["", "1", "0"], true)) {
    $relationFilter = "";
}

if (!in_array($lateFilter, ["", "1", "0"], true)) {
    $lateFilter = "";
}

$page = max(1, (int)($_GET["page"] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = [
    "business_id = ?",
    "branch_id = ?",
    "deleted_at IS NULL"
];

$params = [
    business_current_id(),
    business_current_branch_id()
];

if ($search !== "") {
    $where[] = "(
        customer_code LIKE ?
        OR name LIKE ?
        OR father_name LIKE ?
        OR husband_name LIKE ?
        OR phone LIKE ?
        OR phone2 LIKE ?
        OR whatsapp LIKE ?
        OR aadhar LIKE ?
        OR city LIKE ?
    )";

    $searchValue = "%" . $search . "%";

    for ($index = 0; $index < 9; $index++) {
        $params[] = $searchValue;
    }
}

if ($statusFilter !== "") {
    $where[] = "status = ?";
    $params[] = $statusFilter;
}

if ($relationFilter !== "") {
    $where[] = "relation = ?";
    $params[] = (int)$relationFilter;
}

if ($lateFilter !== "") {
    $where[] = "late_payment = ?";
    $params[] = (int)$lateFilter;
}

$whereSql = implode(" AND ", $where);

$totalFiltered = (int)business_scalar(
    $pdo,
    "SELECT COUNT(*) FROM customers WHERE {$whereSql}",
    $params,
    0
);

$totalPages = max(1, (int)ceil($totalFiltered / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$customers = business_rows(
    $pdo,
    "
        SELECT
            id,
            customer_code,
            name,
            father_name,
            phone,
            phone2,
            whatsapp,
            city,
            state,
            status,
            relation,
            late_payment,
            joined_date,
            created_at
        FROM customers
        WHERE {$whereSql}
        ORDER BY id DESC
        LIMIT {$perPage} OFFSET {$offset}
    ",
    $params
);

$summaryParams = [
    business_current_id(),
    business_current_branch_id()
];

$totalCustomers = (int)business_scalar(
    $pdo,
    "
        SELECT COUNT(*)
        FROM customers
        WHERE business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
    ",
    $summaryParams,
    0
);

$activeCustomers = (int)business_scalar(
    $pdo,
    "
        SELECT COUNT(*)
        FROM customers
        WHERE business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
          AND status = 'Active'
    ",
    $summaryParams,
    0
);

$lateCustomers = (int)business_scalar(
    $pdo,
    "
        SELECT COUNT(*)
        FROM customers
        WHERE business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
          AND late_payment = 1
    ",
    $summaryParams,
    0
);

$relationCustomers = (int)business_scalar(
    $pdo,
    "
        SELECT COUNT(*)
        FROM customers
        WHERE business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
          AND relation = 1
    ",
    $summaryParams,
    0
);

$queryBase = [
    "search" => $search,
    "status" => $statusFilter,
    "relation" => $relationFilter,
    "late_payment" => $lateFilter
];

include __DIR__ . "/../includes/business-header.php";
include __DIR__ . "/../includes/business-sidebar.php";
?>

<div class="business-main-shell">
    <?php include __DIR__ . "/../includes/business-topbar.php"; ?>

    <main class="business-page-content">
        <section class="customer-page-heading">
            <div>
                <h1>Customer Management</h1>
                <p>
                    Manage customers for
                    <strong><?= customer_escape($_SESSION["business_branch_name"] ?? "") ?></strong>.
                </p>
            </div>

            <div class="customer-heading-actions">
                <?php if (customer_can($pdo, "customers.create")): ?>
                    <a href="add.php" class="customer-btn primary">
                        <i class="bi bi-person-plus-fill"></i>
                        Add Customer
                    </a>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($customerFlash): ?>
            <div class="customer-alert <?= $customerFlash["type"] === "success" ? "success" : "error" ?>">
                <i class="bi <?= $customerFlash["type"] === "success"
                    ? "bi-check-circle-fill"
                    : "bi-exclamation-circle-fill" ?>"></i>
                <span><?= customer_escape($customerFlash["message"]) ?></span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        <?php endif; ?>

        <section class="customer-stat-grid">
            <article class="customer-stat-card">
                <span class="customer-stat-icon blue">
                    <i class="bi bi-people-fill"></i>
                </span>
                <div class="customer-stat-copy">
                    <span>Total Customers</span>
                    <strong><?= number_format($totalCustomers) ?></strong>
                    <small>Selected branch</small>
                </div>
            </article>

            <article class="customer-stat-card">
                <span class="customer-stat-icon green">
                    <i class="bi bi-check-circle-fill"></i>
                </span>
                <div class="customer-stat-copy">
                    <span>Active Customers</span>
                    <strong><?= number_format($activeCustomers) ?></strong>
                    <small>Available for transactions</small>
                </div>
            </article>

            <article class="customer-stat-card">
                <span class="customer-stat-icon orange">
                    <i class="bi bi-clock-history"></i>
                </span>
                <div class="customer-stat-copy">
                    <span>Late Payment</span>
                    <strong><?= number_format($lateCustomers) ?></strong>
                    <small>Requires follow-up</small>
                </div>
            </article>

            <article class="customer-stat-card">
                <span class="customer-stat-icon purple">
                    <i class="bi bi-people"></i>
                </span>
                <div class="customer-stat-copy">
                    <span>Relation Customers</span>
                    <strong><?= number_format($relationCustomers) ?></strong>
                    <small>Family or related records</small>
                </div>
            </article>
        </section>

        <section class="customer-card">
            <div class="customer-card-header">
                <div>
                    <h2>Customer List</h2>
                    <p>Search and filter customers within the selected branch.</p>
                </div>
            </div>

            <form method="get" class="customer-filter-form">
                <div class="customer-filter-control has-icon">
                    <i class="bi bi-search"></i>
                    <input
                        type="search"
                        name="search"
                        value="<?= customer_escape($search) ?>"
                        placeholder="Search name, phone, code, Aadhar or city"
                    >
                </div>

                <div class="customer-filter-control">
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

                <div class="customer-filter-control">
                    <select name="relation">
                        <option value="">All Relation Types</option>
                        <option value="1" <?= $relationFilter === "1" ? "selected" : "" ?>>
                            Relation Customers
                        </option>
                        <option value="0" <?= $relationFilter === "0" ? "selected" : "" ?>>
                            Normal Customers
                        </option>
                    </select>
                </div>

                <div class="customer-filter-control">
                    <select name="late_payment">
                        <option value="">All Payment Behaviour</option>
                        <option value="1" <?= $lateFilter === "1" ? "selected" : "" ?>>
                            Late Payment
                        </option>
                        <option value="0" <?= $lateFilter === "0" ? "selected" : "" ?>>
                            Regular Payment
                        </option>
                    </select>
                </div>

                <div class="customer-filter-actions">
                    <button type="submit" class="customer-btn primary">
                        <i class="bi bi-funnel-fill"></i>
                        Filter
                    </button>

                    <a href="index.php" class="customer-btn">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        Reset
                    </a>
                </div>
            </form>

            <div class="customer-table-wrap">
                <table class="customer-table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Location</th>
                        <th>Flags</th>
                        <th>Joined Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($customers): ?>
                        <?php foreach ($customers as $index => $customerRow): ?>
                            <?php
                            $initials = strtoupper(
                                substr(
                                    preg_replace('/[^A-Za-z0-9]/', '', (string)$customerRow["name"]),
                                    0,
                                    2
                                )
                            );
                            ?>
                            <tr>
                                <td><?= $offset + $index + 1 ?></td>

                                <td>
                                    <div class="customer-name-cell">
                                        <span class="customer-list-avatar">
                                            <?= customer_escape($initials ?: "CU") ?>
                                        </span>

                                        <div>
                                            <strong><?= customer_escape($customerRow["name"]) ?></strong>
                                            <span>
                                                <?= customer_escape($customerRow["customer_code"] ?: "Code not generated") ?>
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <strong><?= customer_escape($customerRow["phone"]) ?></strong>
                                    <?php if (!empty($customerRow["phone2"])): ?>
                                        <br>
                                        <small><?= customer_escape($customerRow["phone2"]) ?></small>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= customer_escape(
                                        trim(
                                            ($customerRow["city"] ?: "") .
                                            (($customerRow["city"] && $customerRow["state"]) ? ", " : "") .
                                            ($customerRow["state"] ?: "")
                                        ) ?: "—"
                                    ) ?>
                                </td>

                                <td>
                                    <div class="customer-inline-actions">
                                        <?php if (!empty($customerRow["relation"])): ?>
                                            <span class="customer-badge active">
                                                <i class="bi bi-people-fill"></i>
                                                Relation
                                            </span>
                                        <?php endif; ?>

                                        <?php if (!empty($customerRow["late_payment"])): ?>
                                            <span class="customer-badge warning">
                                                <i class="bi bi-clock-history"></i>
                                                Late
                                            </span>
                                        <?php endif; ?>

                                        <?php if (empty($customerRow["relation"]) && empty($customerRow["late_payment"])): ?>
                                            —
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td>
                                    <?= !empty($customerRow["joined_date"])
                                        ? customer_escape(date("d M Y", strtotime($customerRow["joined_date"])))
                                        : "—" ?>
                                </td>

                                <td>
                                    <span class="customer-badge <?= strtolower($customerRow["status"]) ?>">
                                        <i class="bi <?= $customerRow["status"] === "Active"
                                            ? "bi-check-circle-fill"
                                            : "bi-x-circle-fill" ?>"></i>
                                        <?= customer_escape($customerRow["status"]) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="customer-action-group">
                                        <a
                                            href="view.php?id=<?= (int)$customerRow["id"] ?>"
                                            class="customer-action-button"
                                            title="View Customer"
                                        >
                                            <i class="bi bi-eye"></i>
                                        </a>

                                        <?php if (customer_can($pdo, "customers.edit")): ?>
                                            <a
                                                href="edit.php?id=<?= (int)$customerRow["id"] ?>"
                                                class="customer-action-button"
                                                title="Edit Customer"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if (customer_can($pdo, "customers.status")): ?>
                                            <form
                                                method="post"
                                                action="status.php"
                                                onsubmit="return confirm('Change this customer status?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= customer_escape($customerCsrfToken) ?>"
                                                >
                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int)$customerRow["id"] ?>"
                                                >
                                                <input
                                                    type="hidden"
                                                    name="status"
                                                    value="<?= $customerRow["status"] === "Active" ? "Inactive" : "Active" ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="customer-action-button <?= $customerRow["status"] === "Active" ? "danger" : "" ?>"
                                                    title="<?= $customerRow["status"] === "Active"
                                                        ? "Deactivate Customer"
                                                        : "Activate Customer" ?>"
                                                >
                                                    <i class="bi <?= $customerRow["status"] === "Active"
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
                                <div class="customer-empty">
                                    <i class="bi bi-person-vcard"></i>
                                    <strong>No customers found</strong>
                                    <span>Create a customer or modify the selected filters.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="customer-pagination-wrap">
                <span>
                    Showing
                    <?= $totalFiltered > 0 ? number_format($offset + 1) : 0 ?>
                    to
                    <?= number_format(min($offset + $perPage, $totalFiltered)) ?>
                    of
                    <?= number_format($totalFiltered) ?>
                    customers
                </span>

                <?php if ($totalPages > 1): ?>
                    <nav class="customer-pagination">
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
