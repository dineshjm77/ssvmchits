<?php
require_once __DIR__ . "/_bootstrap.php";

$pageTitle = "Branch Details";
$pageHeading = "Branch Details";

$branchId = max(0, (int)($_GET["id"] ?? 0));

if ($branchId <= 0) {
    branch_flash("error", "Invalid branch selected.");
    branch_redirect("index.php");
}

$statement = $pdo->prepare("
    SELECT
        br.*,
        b.business_name,
        b.business_code,
        b.owner_name,
        b.max_branch,
        b.subscription_plan,
        b.status AS business_status,
        (
            SELECT COUNT(*)
            FROM branches br2
            WHERE br2.business_id = br.business_id
        ) AS business_branch_count,
        (
            SELECT COUNT(*)
            FROM users u
            WHERE u.branch_id = br.id
        ) AS user_count,
        (
            SELECT COUNT(*)
            FROM customers c
            WHERE c.branch_id = br.id
        ) AS customer_count,
        (
            SELECT COUNT(*)
            FROM chit_schemes cs
            WHERE cs.branch_id = br.id
        ) AS scheme_count,
        (
            SELECT COALESCE(SUM(col.amount), 0)
            FROM collections col
            WHERE col.branch_id = br.id
        ) AS collection_total
    FROM branches br
    INNER JOIN businesses b ON b.id = br.business_id
    WHERE br.id = ?
    LIMIT 1
");
$statement->execute([$branchId]);
$branch = $statement->fetch(PDO::FETCH_ASSOC);

if (!$branch) {
    branch_flash("error", "Branch not found.");
    branch_redirect("index.php");
}

include __DIR__ . "/../includes/platform-header.php";
include __DIR__ . "/../includes/platform-sidebar.php";
?>

<div class="main-shell">
    <?php include __DIR__ . "/../includes/platform-topbar.php"; ?>

    <main class="page-content">
        <section class="branch-page-heading">
            <div>
                <h1>Branch Details</h1>
                <p>Review branch identity, address, usage and business capacity.</p>
            </div>

            <div class="branch-heading-actions">
                <a href="edit.php?id=<?= $branchId ?>" class="branch-primary-button">
                    <i class="bi bi-pencil-square"></i>
                    Edit Branch
                </a>

                <a href="index.php" class="branch-secondary-button">
                    <i class="bi bi-arrow-left"></i>
                    Back
                </a>
            </div>
        </section>

        <?php if ($branchFlash): ?>
            <div class="branch-alert <?= $branchFlash["type"] === "success" ? "success" : "error" ?>">
                <i class="bi <?= $branchFlash["type"] === "success"
                    ? "bi-check-circle-fill"
                    : "bi-exclamation-circle-fill" ?>"></i>
                <span><?= branch_escape($branchFlash["message"]) ?></span>
            </div>
        <?php endif; ?>

        <section class="branch-detail-grid">
            <article class="branch-detail-card">
                <div class="branch-detail-header">
                    <span class="branch-detail-icon">
                        <i class="bi bi-diagram-3-fill"></i>
                    </span>

                    <div>
                        <h2><?= branch_escape($branch["branch_name"]) ?></h2>
                        <span>
                            <?= branch_escape($branch["branch_code"]) ?>
                            ·
                            <?= branch_escape($branch["business_name"]) ?>
                        </span>
                    </div>

                    <span
                        class="branch-status-badge <?= strtolower($branch["status"]) ?>"
                        style="margin-left:auto"
                    >
                        <i class="bi <?= $branch["status"] === "Active"
                            ? "bi-check-circle-fill"
                            : "bi-x-circle-fill" ?>"></i>
                        <?= branch_escape($branch["status"]) ?>
                    </span>
                </div>

                <div class="branch-detail-list">
                    <div class="branch-detail-item">
                        <span>Business</span>
                        <strong><?= branch_escape($branch["business_name"]) ?></strong>
                    </div>

                    <div class="branch-detail-item">
                        <span>Business Code</span>
                        <strong><?= branch_escape($branch["business_code"] ?: "—") ?></strong>
                    </div>

                    <div class="branch-detail-item">
                        <span>Branch Mobile</span>
                        <strong><?= branch_escape($branch["mobile"] ?: "—") ?></strong>
                    </div>

                    <div class="branch-detail-item">
                        <span>City / State</span>
                        <strong>
                            <?= branch_escape(
                                trim(
                                    ($branch["city"] ?: "") .
                                    (($branch["city"] && $branch["state"]) ? ", " : "") .
                                    ($branch["state"] ?: "")
                                ) ?: "—"
                            ) ?>
                        </strong>
                    </div>

                    <div class="branch-detail-item">
                        <span>Pincode</span>
                        <strong><?= branch_escape($branch["pincode"] ?: "—") ?></strong>
                    </div>

                    <div class="branch-detail-item">
                        <span>Created On</span>
                        <strong>
                            <?= !empty($branch["created_at"])
                                ? branch_escape(date("d M Y, h:i A", strtotime($branch["created_at"])))
                                : "—" ?>
                        </strong>
                    </div>

                    <div class="branch-detail-item full">
                        <span>Address</span>
                        <strong><?= nl2br(branch_escape($branch["address"] ?: "—")) ?></strong>
                    </div>
                </div>
            </article>

            <aside class="branch-detail-card">
                <div class="branch-card-header">
                    <div>
                        <h2>Branch Usage</h2>
                        <p>Current records assigned to this branch.</p>
                    </div>
                </div>

                <div class="branch-usage-grid">
                    <div class="branch-usage-box">
                        <span>Users</span>
                        <strong><?= number_format((int)$branch["user_count"]) ?></strong>
                        <small>Assigned platform users</small>
                    </div>

                    <div class="branch-usage-box">
                        <span>Customers</span>
                        <strong><?= number_format((int)$branch["customer_count"]) ?></strong>
                        <small>Registered customers</small>
                    </div>

                    <div class="branch-usage-box">
                        <span>Schemes</span>
                        <strong><?= number_format((int)$branch["scheme_count"]) ?></strong>
                        <small>Chit schemes</small>
                    </div>

                    <div class="branch-usage-box">
                        <span>Collections</span>
                        <strong>₹<?= number_format((float)$branch["collection_total"], 2) ?></strong>
                        <small>Total recorded amount</small>
                    </div>
                </div>

                <div style="padding:0 16px 16px">
                    <div class="branch-business-summary">
                        <strong>Business Branch Capacity</strong>
                        <span>
                            <?php
                            $currentCount = (int)$branch["business_branch_count"];
                            $maxBranch = $branch["max_branch"] !== null
                                ? (int)$branch["max_branch"]
                                : 0;
                            ?>
                            <?= $maxBranch > 0
                                ? $currentCount . " of " . $maxBranch . " branch slots are currently used."
                                : $currentCount . " branches currently exist. No branch limit is configured." ?>
                        </span>
                    </div>
                </div>
            </aside>
        </section>
    </main>

    <?php include __DIR__ . "/_styles.php"; ?>
    <?php include __DIR__ . "/../includes/platform-footer.php"; ?>
