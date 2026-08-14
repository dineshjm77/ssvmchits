<?php
require_once __DIR__ . "/_bootstrap.php";

$pageTitle = "Edit Branch";
$pageHeading = "Edit Branch";

$branchId = max(0, (int)($_GET["id"] ?? $_POST["id"] ?? 0));

if ($branchId <= 0) {
    branch_flash("error", "Invalid branch selected.");
    branch_redirect("index.php");
}

$statement = $pdo->prepare("
    SELECT
        br.*,
        b.business_name,
        b.business_code,
        b.max_branch AS business_max_branch,
        (
            SELECT COUNT(*)
            FROM branches br2
            WHERE br2.business_id = br.business_id
        ) AS business_branch_count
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

$businesses = [];
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $branch["branch_code"] = strtoupper(trim((string)($_POST["branch_code"] ?? "")));
    $branch["branch_name"] = trim((string)($_POST["branch_name"] ?? ""));
    $branch["mobile"] = trim((string)($_POST["mobile"] ?? ""));
    $branch["address"] = trim((string)($_POST["address"] ?? ""));
    $branch["city"] = trim((string)($_POST["city"] ?? ""));
    $branch["state"] = trim((string)($_POST["state"] ?? ""));
    $branch["pincode"] = trim((string)($_POST["pincode"] ?? ""));
    $branch["status"] = branch_normalize_status($_POST["status"] ?? "Active");

    try {
        branch_verify_csrf();

        if ($branch["branch_code"] === "") {
            throw new RuntimeException("Branch code is required.");
        }

        if ($branch["branch_name"] === "") {
            throw new RuntimeException("Branch name is required.");
        }

        $statement = $pdo->prepare("
            UPDATE branches
            SET
                branch_code = ?,
                branch_name = ?,
                mobile = ?,
                address = ?,
                city = ?,
                state = ?,
                pincode = ?,
                status = ?,
                updated_by = ?,
                updated_at = NOW()
            WHERE id = ?
        ");

        $statement->execute([
            $branch["branch_code"],
            $branch["branch_name"],
            $branch["mobile"] !== "" ? $branch["mobile"] : null,
            $branch["address"] !== "" ? $branch["address"] : null,
            $branch["city"] !== "" ? $branch["city"] : null,
            $branch["state"] !== "" ? $branch["state"] : null,
            $branch["pincode"] !== "" ? $branch["pincode"] : null,
            $branch["status"],
            (int)($_SESSION["platform_admin_id"] ?? 0),
            $branchId
        ]);

        branch_log_activity(
            $pdo,
            "Update",
            "Updated branch " . $branch["branch_name"] . ".",
            $branchId,
            (int)$branch["business_id"],
            $branchId
        );

        branch_flash("success", "Branch updated successfully.");
        branch_redirect("view.php?id=" . $branchId);
    } catch (PDOException $exception) {
        $error = branch_duplicate_message($exception);
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

include __DIR__ . "/../includes/platform-header.php";
include __DIR__ . "/../includes/platform-sidebar.php";
?>

<div class="main-shell">
    <?php include __DIR__ . "/../includes/platform-topbar.php"; ?>

    <main class="page-content">
        <section class="branch-page-heading">
            <div>
                <h1>Edit Branch</h1>
                <p>Update branch contact, address and status information.</p>
            </div>

            <div class="branch-heading-actions">
                <a href="view.php?id=<?= $branchId ?>" class="branch-secondary-button">
                    <i class="bi bi-eye"></i>
                    View Branch
                </a>

                <a href="index.php" class="branch-secondary-button">
                    <i class="bi bi-arrow-left"></i>
                    Back
                </a>
            </div>
        </section>

        <?php if ($error !== ""): ?>
            <div class="branch-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span><?= branch_escape($error) ?></span>
            </div>
        <?php endif; ?>

        <section class="branch-form-card">
            <div class="branch-form-header">
                <div>
                    <h2><?= branch_escape($branch["branch_name"]) ?></h2>
                    <p>
                        <?= branch_escape($branch["business_name"]) ?>
                        ·
                        <?= branch_escape($branch["branch_code"]) ?>
                    </p>
                </div>
            </div>

            <?php include __DIR__ . "/_form.php"; ?>
        </section>
    </main>

    <?php include __DIR__ . "/_styles.php"; ?>
    <?php include __DIR__ . "/../includes/platform-footer.php"; ?>
