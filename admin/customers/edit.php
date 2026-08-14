<?php
require_once __DIR__ . "/_bootstrap.php";

customer_require_permission($pdo, "customers.edit");

$pageTitle = "Edit Customer";
$pageHeading = "Edit Customer";

$customerId = max(0, (int)($_GET["id"] ?? $_POST["id"] ?? 0));

if ($customerId <= 0) {
    customer_flash("error", "Invalid customer selected.");
    customer_redirect("index.php");
}

$customer = customer_find($pdo, $customerId);

if (!$customer) {
    customer_flash("error", "Customer not found in the selected branch.");
    customer_redirect("index.php");
}

$customer = customer_form_values($customer);
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customer["name"] = trim((string)($_POST["name"] ?? ""));
    $customer["father_name"] = trim((string)($_POST["father_name"] ?? ""));
    $customer["husband_name"] = trim((string)($_POST["husband_name"] ?? ""));
    $customer["introducer_name"] = trim((string)($_POST["introducer_name"] ?? ""));
    $customer["introducer_phone1"] = customer_digits($_POST["introducer_phone1"] ?? "");
    $customer["introducer_phone2"] = customer_digits($_POST["introducer_phone2"] ?? "");
    $customer["aadhar"] = customer_digits($_POST["aadhar"] ?? "");
    $customer["phone"] = customer_digits($_POST["phone"] ?? "");
    $customer["phone2"] = customer_digits($_POST["phone2"] ?? "");
    $customer["whatsapp"] = customer_digits($_POST["whatsapp"] ?? "");
    $customer["email"] = trim((string)($_POST["email"] ?? ""));
    $customer["address"] = trim((string)($_POST["address"] ?? ""));
    $customer["city"] = trim((string)($_POST["city"] ?? ""));
    $customer["state"] = trim((string)($_POST["state"] ?? ""));
    $customer["pincode"] = customer_digits($_POST["pincode"] ?? "");
    $customer["map_link"] = trim((string)($_POST["map_link"] ?? ""));
    $customer["status"] = customer_normalize_status($_POST["status"] ?? "Active");
    $customer["relation"] = !empty($_POST["relation"]) ? 1 : 0;
    $customer["late_payment"] = !empty($_POST["late_payment"]) ? 1 : 0;
    $customer["joined_date"] = trim((string)($_POST["joined_date"] ?? ""));
    $customer["notes"] = trim((string)($_POST["notes"] ?? ""));

    $newUploadedFiles = [];
    $oldFilesToDelete = [];

    try {
        customer_verify_csrf();

        if ($customer["name"] === "") {
            throw new RuntimeException("Customer name is required.");
        }

        customer_validate_phone($customer["phone"], true, "Primary phone number");
        customer_validate_phone($customer["phone2"], false, "Secondary phone number");
        customer_validate_phone($customer["whatsapp"], false, "WhatsApp number");
        customer_validate_phone($customer["introducer_phone1"], false, "Introducer phone 1");
        customer_validate_phone($customer["introducer_phone2"], false, "Introducer phone 2");

        if ($customer["aadhar"] !== "" && !preg_match('/^[0-9]{12}$/', $customer["aadhar"])) {
            throw new RuntimeException("Aadhar number must contain exactly 12 digits.");
        }

        if ($customer["email"] !== "" && !filter_var($customer["email"], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Enter a valid email address.");
        }

        if (
            customer_duplicate_exists(
                $pdo,
                $customer["name"],
                $customer["phone"],
                $customerId
            )
        ) {
            throw new RuntimeException(
                "The same customer name and phone number already exist in this branch."
            );
        }

        foreach (["photo_proof", "aadhar_proof", "other_proof"] as $field) {
            $currentFile = $customer[$field] ?: null;
            $newFile = customer_upload_file($field);

            if ($newFile) {
                $customer[$field] = $newFile;
                $newUploadedFiles[] = $newFile;

                if ($currentFile) {
                    $oldFilesToDelete[] = $currentFile;
                }
            } elseif (!empty($_POST["remove_" . $field])) {
                $customer[$field] = null;

                if ($currentFile) {
                    $oldFilesToDelete[] = $currentFile;
                }
            }
        }

        $statement = $pdo->prepare("
            UPDATE customers
            SET
                name = ?,
                father_name = ?,
                husband_name = ?,
                introducer_name = ?,
                introducer_phone1 = ?,
                introducer_phone2 = ?,
                aadhar = ?,
                phone = ?,
                phone2 = ?,
                whatsapp = ?,
                email = ?,
                address = ?,
                city = ?,
                state = ?,
                pincode = ?,
                photo_proof = ?,
                aadhar_proof = ?,
                other_proof = ?,
                map_link = ?,
                status = ?,
                relation = ?,
                late_payment = ?,
                joined_date = ?,
                notes = ?,
                updated_by = ?,
                updated_at = NOW()
            WHERE id = ?
              AND business_id = ?
              AND branch_id = ?
              AND deleted_at IS NULL
        ");

        $statement->execute([
            $customer["name"],
            $customer["father_name"] ?: null,
            $customer["husband_name"] ?: null,
            $customer["introducer_name"] ?: null,
            $customer["introducer_phone1"] ?: null,
            $customer["introducer_phone2"] ?: null,
            $customer["aadhar"] ?: null,
            $customer["phone"],
            $customer["phone2"] ?: null,
            $customer["whatsapp"] ?: null,
            $customer["email"] ?: null,
            $customer["address"] ?: null,
            $customer["city"] ?: null,
            $customer["state"] ?: null,
            $customer["pincode"] ?: null,
            $customer["photo_proof"] ?: null,
            $customer["aadhar_proof"] ?: null,
            $customer["other_proof"] ?: null,
            $customer["map_link"] ?: null,
            $customer["status"],
            $customer["relation"],
            $customer["late_payment"],
            $customer["joined_date"] ?: null,
            $customer["notes"] ?: null,
            business_current_user_id() ?: null,
            $customerId,
            business_current_id(),
            business_current_branch_id()
        ]);

        foreach ($oldFilesToDelete as $oldFile) {
            customer_delete_uploaded_file($oldFile);
        }

        business_log_activity(
            $pdo,
            "Customers",
            "Update",
            "Updated customer " . $customer["name"] . ".",
            $customerId
        );

        customer_flash("success", "Customer updated successfully.");
        customer_redirect("view.php?id=" . $customerId);
    } catch (Throwable $exception) {
        foreach ($newUploadedFiles as $newUploadedFile) {
            customer_delete_uploaded_file($newUploadedFile);
        }

        $error = $exception->getMessage();
    }
}

include __DIR__ . "/../includes/business-header.php";
include __DIR__ . "/../includes/business-sidebar.php";
?>

<div class="business-main-shell">
    <?php include __DIR__ . "/../includes/business-topbar.php"; ?>

    <main class="business-page-content">
        <section class="customer-page-heading">
            <div>
                <h1>Edit Customer</h1>
                <p>
                    Update <?= customer_escape($customer["name"]) ?>
                    · <?= customer_escape($customer["customer_code"]) ?>
                </p>
            </div>

            <div class="customer-heading-actions">
                <a href="view.php?id=<?= $customerId ?>" class="customer-btn">
                    <i class="bi bi-eye"></i>
                    View Customer
                </a>

                <a href="index.php" class="customer-btn">
                    <i class="bi bi-arrow-left"></i>
                    Back
                </a>
            </div>
        </section>

        <?php if ($error !== ""): ?>
            <div class="customer-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span><?= customer_escape($error) ?></span>
            </div>
        <?php endif; ?>

        <section class="customer-form-card">
            <div class="customer-card-header">
                <div>
                    <h2><?= customer_escape($customer["name"]) ?></h2>
                    <p>
                        <?= customer_escape($customer["customer_code"]) ?>
                        · <?= customer_escape($_SESSION["business_branch_name"] ?? "") ?>
                    </p>
                </div>
            </div>

            <?php include __DIR__ . "/_form.php"; ?>
        </section>
    </main>

    <?php include __DIR__ . "/_styles.php"; ?>
    <?php include __DIR__ . "/../includes/business-footer.php"; ?>
