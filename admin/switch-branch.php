<?php
require_once __DIR__ . "/includes/business-auth.php";

business_login_check(false);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: select-branch.php");
    exit;
}

try {
    business_verify_csrf();

    if (!business_user_has_all_branch_access()) {
        throw new RuntimeException("You are not allowed to switch branches.");
    }

    $branchId = max(0, (int)($_POST["branch_id"] ?? 0));

    if ($branchId <= 0) {
        throw new RuntimeException("Select a valid branch.");
    }

    $branch = business_set_current_branch($pdo, $branchId);

    business_log_activity(
        $pdo,
        "Authentication",
        "Switch Branch",
        "Switched to branch " . $branch["branch_name"] . ".",
        (int)$branch["id"]
    );

    header("Location: dashboard.php");
    exit;
} catch (Throwable $exception) {
    $_SESSION["business_branch_error"] = $exception->getMessage();
    header("Location: select-branch.php");
    exit;
}
