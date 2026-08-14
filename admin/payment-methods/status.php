<?php
require_once __DIR__ . "/_bootstrap.php";

payment_method_require_permission($pdo, "payment_options.status");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    payment_method_redirect("index.php");
}

try {
    business_verify_csrf();

    $methodId = max(0, (int)($_POST["id"] ?? 0));
    $status = payment_method_normalize_status($_POST["status"] ?? "Inactive");

    if ($methodId <= 0) {
        throw new RuntimeException("Invalid payment method selected.");
    }

    $method = payment_method_find($pdo, $methodId);

    if (!$method) {
        throw new RuntimeException("Payment method not found in the selected branch.");
    }

    $pdo->beginTransaction();

    $isDefault = !empty($method["is_default"]);

    $statement = $pdo->prepare("
        UPDATE payment_methods
        SET
            status = ?,
            is_default = ?,
            updated_by = ?,
            updated_at = NOW()
        WHERE id = ?
          AND business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
    ");

    $statement->execute([
        $status,
        $status === "Inactive" ? 0 : (int)$isDefault,
        business_current_user_id() ?: null,
        $methodId,
        business_current_id(),
        business_current_branch_id()
    ]);

    payment_method_ensure_default($pdo);
    $pdo->commit();

    business_log_activity(
        $pdo,
        "Payment Options",
        $status === "Active" ? "Activate" : "Deactivate",
        ($status === "Active" ? "Activated payment method " : "Deactivated payment method ") .
            $method["payment_name"] .
            ".",
        $methodId
    );

    payment_method_flash(
        "success",
        "Payment method status changed to " . $status . "."
    );
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    payment_method_flash("error", $exception->getMessage());
}

payment_method_redirect("index.php");
