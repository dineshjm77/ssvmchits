<?php
require_once __DIR__ . "/_bootstrap.php";

customer_require_permission($pdo, "customers.status");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    customer_redirect("index.php");
}

try {
    customer_verify_csrf();

    $customerId = max(0, (int)($_POST["id"] ?? 0));
    $status = customer_normalize_status($_POST["status"] ?? "Inactive");

    if ($customerId <= 0) {
        throw new RuntimeException("Invalid customer selected.");
    }

    $customer = customer_find($pdo, $customerId);

    if (!$customer) {
        throw new RuntimeException("Customer not found in the selected branch.");
    }

    $statement = $pdo->prepare("
        UPDATE customers
        SET
            status = ?,
            updated_by = ?,
            updated_at = NOW()
        WHERE id = ?
          AND business_id = ?
          AND branch_id = ?
          AND deleted_at IS NULL
    ");

    $statement->execute([
        $status,
        business_current_user_id() ?: null,
        $customerId,
        business_current_id(),
        business_current_branch_id()
    ]);

    business_log_activity(
        $pdo,
        "Customers",
        $status === "Active" ? "Activate" : "Deactivate",
        ($status === "Active" ? "Activated customer " : "Deactivated customer ") .
            $customer["name"] .
            ".",
        $customerId
    );

    customer_flash("success", "Customer status changed to " . $status . ".");
} catch (Throwable $exception) {
    customer_flash("error", $exception->getMessage());
}

customer_redirect("index.php");
