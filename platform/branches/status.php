<?php
require_once __DIR__ . "/_bootstrap.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    branch_redirect("index.php");
}

try {
    branch_verify_csrf();

    $branchId = max(0, (int)($_POST["id"] ?? 0));
    $newStatus = branch_normalize_status($_POST["status"] ?? "Inactive");

    if ($branchId <= 0) {
        throw new RuntimeException("Invalid branch selected.");
    }

    $statement = $pdo->prepare("
        SELECT id, business_id, branch_name, status
        FROM branches
        WHERE id = ?
        LIMIT 1
    ");
    $statement->execute([$branchId]);
    $branch = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$branch) {
        throw new RuntimeException("Branch not found.");
    }

    $statement = $pdo->prepare("
        UPDATE branches
        SET status = ?,
            updated_by = ?,
            updated_at = NOW()
        WHERE id = ?
    ");

    $statement->execute([
        $newStatus,
        (int)($_SESSION["platform_admin_id"] ?? 0),
        $branchId
    ]);

    branch_log_activity(
        $pdo,
        $newStatus === "Active" ? "Activate" : "Deactivate",
        ($newStatus === "Active" ? "Activated branch " : "Deactivated branch ") .
            $branch["branch_name"] .
            ".",
        $branchId,
        (int)$branch["business_id"],
        $branchId
    );

    branch_flash(
        "success",
        "Branch status changed to " . $newStatus . "."
    );
} catch (Throwable $exception) {
    branch_flash("error", $exception->getMessage());
}

branch_redirect("index.php");
