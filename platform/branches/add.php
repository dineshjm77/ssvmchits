<?php
require_once __DIR__ . "/_bootstrap.php";

$pageTitle = "Add Branch";
$pageHeading = "Add Branch";

$businesses = branch_businesses($pdo, true);

$branch = [
    "business_id" => max(0, (int)($_GET["business_id"] ?? 0)),
    "branch_code" => "",
    "branch_name" => "",
    "mobile" => "",
    "address" => "",
    "city" => "",
    "state" => "",
    "pincode" => "",
    "status" => "Active"
];

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $branch["business_id"] = max(0, (int)($_POST["business_id"] ?? 0));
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

        if ($branch["business_id"] <= 0) {
            throw new RuntimeException("Select a business.");
        }

        if ($branch["branch_code"] === "") {
            throw new RuntimeException("Branch code is required.");
        }

        if ($branch["branch_name"] === "") {
            throw new RuntimeException("Branch name is required.");
        }

        $pdo->beginTransaction();

        $business = branch_validate_business_capacity($pdo, $branch["business_id"]);

        $statement = $pdo->prepare("
            INSERT INTO branches
            (
                business_id,
                branch_code,
                branch_name,
                mobile,
                address,
                city,
                state,
                pincode,
                status,
                created_by,
                updated_by,
                created_at,
                updated_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");

        $adminId = (int)($_SESSION["platform_admin_id"] ?? 0);

        $statement->execute([
            $branch["business_id"],
            $branch["branch_code"],
            $branch["branch_name"],
            $branch["mobile"] !== "" ? $branch["mobile"] : null,
            $branch["address"] !== "" ? $branch["address"] : null,
            $branch["city"] !== "" ? $branch["city"] : null,
            $branch["state"] !== "" ? $branch["state"] : null,
            $branch["pincode"] !== "" ? $branch["pincode"] : null,
            $branch["status"],
            $adminId,
            $adminId
        ]);

        $branchId = (int)$pdo->lastInsertId();

        $pdo->commit();

        branch_log_activity(
            $pdo,
            "Create",
            "Created branch " . $branch["branch_name"] . " for " . $business["business_name"] . ".",
            $branchId,
            $branch["business_id"],
            $branchId
        );

        branch_flash("success", "Branch created successfully.");
        branch_redirect("view.php?id=" . $branchId);
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = branch_duplicate_message($exception);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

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
                <h1>Add Branch</h1>
                <p>Create a branch under an active business without exceeding its maximum branch limit.</p>
            </div>

            <div class="branch-heading-actions">
                <a href="index.php" class="branch-secondary-button">
                    <i class="bi bi-arrow-left"></i>
                    Back to Branches
                </a>
            </div>
        </section>

        <?php if ($error !== ""): ?>
            <div class="branch-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span><?= branch_escape($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$businesses): ?>
            <div class="branch-alert error">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>
                    No active businesses are available. Create or activate a business before adding a branch.
                </span>
            </div>
        <?php endif; ?>

        <section class="branch-form-card">
            <div class="branch-form-header">
                <div>
                    <h2>New Branch Information</h2>
                    <p>Complete the required fields to create a branch.</p>
                </div>
            </div>

            <?php include __DIR__ . "/_form.php"; ?>
        </section>
    </main>

    <?php include __DIR__ . "/_styles.php"; ?>
    <?php include __DIR__ . "/../includes/platform-footer.php"; ?>
