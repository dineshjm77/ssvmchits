<?php
require_once __DIR__ . "/_bootstrap.php";

$pageTitle = "Branches";
$pageHeading = "Branches";

$search = trim((string)($_GET["search"] ?? ""));
$businessFilter = max(0, (int)($_GET["business_id"] ?? 0));
$statusFilter = trim((string)($_GET["status"] ?? ""));

if (!in_array($statusFilter, ["", "Active", "Inactive"], true)) {
    $statusFilter = "";
}

$page = max(1, (int)($_GET["page"] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = ["1 = 1"];
$params = [];

if ($search !== "") {
    $where[] = "(
        br.branch_code LIKE ?
        OR br.branch_name LIKE ?
        OR br.mobile LIKE ?
        OR br.city LIKE ?
        OR b.business_name LIKE ?
        OR b.business_code LIKE ?
    )";

    $searchValue = "%" . $search . "%";
    array_push(
        $params,
        $searchValue,
        $searchValue,
        $searchValue,
        $searchValue,
        $searchValue,
        $searchValue
    );
}

if ($businessFilter > 0) {
    $where[] = "br.business_id = ?";
    $params[] = $businessFilter;
}

if ($statusFilter !== "") {
    $where[] = "br.status = ?";
    $params[] = $statusFilter;
}

$whereSql = implode(" AND ", $where);

$totalFiltered = (int)branch_scalar(
    $pdo,
    "
        SELECT COUNT(*)
        FROM branches br
        INNER JOIN businesses b ON b.id = br.business_id
        WHERE {$whereSql}
    ",
    $params
);

$totalPages = max(1, (int)ceil($totalFiltered / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$listSql = "
    SELECT
        br.id,
        br.business_id,
        br.branch_code,
        br.branch_name,
        br.mobile,
        br.city,
        br.state,
        br.status,
        br.created_at,
        b.business_code,
        b.business_name,
        b.max_branch,
        (
            SELECT COUNT(*)
            FROM users u
            WHERE u.branch_id = br.id
        ) AS user_count,
        (
            SELECT COUNT(*)
            FROM customers c
            WHERE c.branch_id = br.id
        ) AS customer_count
    FROM branches br
    INNER JOIN businesses b ON b.id = br.business_id
    WHERE {$whereSql}
    ORDER BY br.id DESC
    LIMIT {$perPage} OFFSET {$offset}
";

$branches = branch_rows($pdo, $listSql, $params);
$businesses = branch_businesses($pdo, false);

$totalBranches = (int)branch_scalar($pdo, "SELECT COUNT(*) FROM branches");
$activeBranches = (int)branch_scalar(
    $pdo,
    "SELECT COUNT(*) FROM branches WHERE status = 'Active'"
);
$inactiveBranches = (int)branch_scalar(
    $pdo,
    "SELECT COUNT(*) FROM branches WHERE status = 'Inactive'"
);
$businessesWithBranches = (int)branch_scalar(
    $pdo,
    "SELECT COUNT(DISTINCT business_id) FROM branches"
);

$queryBase = [
    "search" => $search,
    "business_id" => $businessFilter,
    "status" => $statusFilter
];

include __DIR__ . "/../includes/platform-header.php";
include __DIR__ . "/../includes/platform-sidebar.php";
?>

<div class="main-shell">
    <?php include __DIR__ . "/../includes/platform-topbar.php"; ?>

    <main class="page-content">
        <section class="branch-page-heading">
            <div>
                <h1>Branch Management</h1>
                <p>Create and manage business branches while enforcing each business branch limit.</p>
            </div>

            <div class="branch-heading-actions">
                <a href="add.php" class="branch-primary-button">
                    <i class="bi bi-plus-circle"></i>
                    Add Branch
                </a>
            </div>
        </section>

        <?php if ($branchFlash): ?>
            <div class="branch-alert <?= $branchFlash["type"] === "success" ? "success" : "error" ?>">
                <i class="bi <?= $branchFlash["type"] === "success"
                    ? "bi-check-circle-fill"
                    : "bi-exclamation-circle-fill" ?>"></i>
                <span><?= branch_escape($branchFlash["message"]) ?></span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        <?php endif; ?>

        <section class="branch-stats-grid">
            <article class="branch-stat-card">
                <span class="branch-stat-icon blue">
                    <i class="bi bi-diagram-3-fill"></i>
                </span>
                <div class="branch-stat-copy">
                    <span>Total Branches</span>
                    <strong><?= number_format($totalBranches) ?></strong>
                    <small>Across the complete platform</small>
                </div>
            </article>

            <article class="branch-stat-card">
                <span class="branch-stat-icon green">
                    <i class="bi bi-check-circle-fill"></i>
                </span>
                <div class="branch-stat-copy">
                    <span>Active Branches</span>
                    <strong><?= number_format($activeBranches) ?></strong>
                    <small>Available for business operations</small>
                </div>
            </article>

            <article class="branch-stat-card">
                <span class="branch-stat-icon orange">
                    <i class="bi bi-pause-circle-fill"></i>
                </span>
                <div class="branch-stat-copy">
                    <span>Inactive Branches</span>
                    <strong><?= number_format($inactiveBranches) ?></strong>
                    <small>Temporarily disabled branches</small>
                </div>
            </article>

            <article class="branch-stat-card">
                <span class="branch-stat-icon purple">
                    <i class="bi bi-buildings-fill"></i>
                </span>
                <div class="branch-stat-copy">
                    <span>Businesses with Branches</span>
                    <strong><?= number_format($businessesWithBranches) ?></strong>
                    <small>Businesses currently using branches</small>
                </div>
            </article>
        </section>

        <section class="branch-card">
            <div class="branch-card-header">
                <div>
                    <h2>Branch List</h2>
                    <p>Search, filter, view and update platform branches.</p>
                </div>
            </div>

            <form method="get" class="branch-filter-form">
                <div class="branch-filter-control has-icon">
                    <i class="bi bi-search"></i>
                    <input
                        type="search"
                        name="search"
                        value="<?= branch_escape($search) ?>"
                        placeholder="Search branch, business, code, mobile or city"
                    >
                </div>

                <div class="branch-filter-control">
                    <select name="business_id">
                        <option value="0">All Businesses</option>
                        <?php foreach ($businesses as $business): ?>
                            <option
                                value="<?= (int)$business["id"] ?>"
                                <?= $businessFilter === (int)$business["id"] ? "selected" : "" ?>
                            >
                                <?= branch_escape($business["business_name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="branch-filter-control">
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

                <div class="branch-filter-actions">
                    <button type="submit" class="branch-primary-button">
                        <i class="bi bi-funnel-fill"></i>
                        Filter
                    </button>

                    <a href="index.php" class="branch-secondary-button">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        Reset
                    </a>
                </div>
            </form>

            <div class="branch-table-wrap">
                <table class="branch-table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Branch</th>
                        <th>Business</th>
                        <th>Location</th>
                        <th>Mobile</th>
                        <th>Users</th>
                        <th>Customers</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if ($branches): ?>
                        <?php foreach ($branches as $index => $branch): ?>
                            <tr>
                                <td><?= $offset + $index + 1 ?></td>

                                <td>
                                    <div class="branch-name-cell">
                                        <span class="branch-list-icon">
                                            <i class="bi bi-diagram-3-fill"></i>
                                        </span>

                                        <div>
                                            <strong><?= branch_escape($branch["branch_name"]) ?></strong>
                                            <span><?= branch_escape($branch["branch_code"] ?: "No code") ?></span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <div class="branch-name-cell">
                                        <span class="branch-list-icon">
                                            <i class="bi bi-buildings-fill"></i>
                                        </span>

                                        <div>
                                            <strong><?= branch_escape($branch["business_name"]) ?></strong>
                                            <span><?= branch_escape($branch["business_code"] ?: "No code") ?></span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <?= branch_escape(
                                        trim(
                                            ($branch["city"] ?: "") .
                                            (($branch["city"] && $branch["state"]) ? ", " : "") .
                                            ($branch["state"] ?: "")
                                        ) ?: "—"
                                    ) ?>
                                </td>

                                <td><?= branch_escape($branch["mobile"] ?: "—") ?></td>
                                <td><?= number_format((int)$branch["user_count"]) ?></td>
                                <td><?= number_format((int)$branch["customer_count"]) ?></td>

                                <td>
                                    <span class="branch-status-badge <?= strtolower($branch["status"]) ?>">
                                        <i class="bi <?= $branch["status"] === "Active"
                                            ? "bi-check-circle-fill"
                                            : "bi-x-circle-fill" ?>"></i>
                                        <?= branch_escape($branch["status"]) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="branch-action-group">
                                        <a
                                            href="view.php?id=<?= (int)$branch["id"] ?>"
                                            class="branch-action-button"
                                            title="View"
                                        >
                                            <i class="bi bi-eye"></i>
                                        </a>

                                        <a
                                            href="edit.php?id=<?= (int)$branch["id"] ?>"
                                            class="branch-action-button"
                                            title="Edit"
                                        >
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form
                                            method="post"
                                            action="status.php"
                                            onsubmit="return confirm('Change this branch status?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= branch_escape($branchCsrfToken) ?>"
                                            >
                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$branch["id"] ?>"
                                            >
                                            <input
                                                type="hidden"
                                                name="status"
                                                value="<?= $branch["status"] === "Active" ? "Inactive" : "Active" ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="branch-action-button <?= $branch["status"] === "Active" ? "danger" : "" ?>"
                                                title="<?= $branch["status"] === "Active" ? "Deactivate" : "Activate" ?>"
                                            >
                                                <i class="bi <?= $branch["status"] === "Active"
                                                    ? "bi-pause-circle"
                                                    : "bi-play-circle" ?>"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9">
                                <div class="branch-empty-state">
                                    <i class="bi bi-diagram-3"></i>
                                    <strong>No branches found</strong>
                                    <span>Create a branch or modify the selected filters.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="branch-pagination-wrap">
                <span>
                    Showing
                    <?= $totalFiltered > 0 ? number_format($offset + 1) : 0 ?>
                    to
                    <?= number_format(min($offset + $perPage, $totalFiltered)) ?>
                    of
                    <?= number_format($totalFiltered) ?>
                    branches
                </span>

                <?php if ($totalPages > 1): ?>
                    <nav class="branch-pagination">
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
    <?php include __DIR__ . "/../includes/platform-footer.php"; ?>
