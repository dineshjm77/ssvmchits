<?php
require_once __DIR__ . "/_bootstrap.php";

customer_require_permission($pdo, "customers.create");

$pageTitle = "Add Customer";
$pageHeading = "Add Customer";

$customer = customer_form_values();
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customer = customer_form_values([
        "name" => trim((string)($_POST["name"] ?? "")),
        "father_name" => trim((string)($_POST["father_name"] ?? "")),
        "husband_name" => trim((string)($_POST["husband_name"] ?? "")),
        "introducer_name" => trim((string)($_POST["introducer_name"] ?? "")),
        "introducer_phone1" => customer_digits($_POST["introducer_phone1"] ?? ""),
        "introducer_phone2" => customer_digits($_POST["introducer_phone2"] ?? ""),
        "aadhar" => customer_digits($_POST["aadhar"] ?? ""),
        "phone" => customer_digits($_POST["phone"] ?? ""),
        "phone2" => customer_digits($_POST["phone2"] ?? ""),
        "whatsapp" => customer_digits($_POST["whatsapp"] ?? ""),
        "email" => trim((string)($_POST["email"] ?? "")),
        "address" => trim((string)($_POST["address"] ?? "")),
        "city" => trim((string)($_POST["city"] ?? "")),
        "state" => trim((string)($_POST["state"] ?? "")),
        "pincode" => customer_digits($_POST["pincode"] ?? ""),
        "map_link" => trim((string)($_POST["map_link"] ?? "")),
        "status" => customer_normalize_status($_POST["status"] ?? "Active"),
        "relation" => !empty($_POST["relation"]) ? 1 : 0,
        "late_payment" => !empty($_POST["late_payment"]) ? 1 : 0,
        "joined_date" => trim((string)($_POST["joined_date"] ?? "")),
        "notes" => trim((string)($_POST["notes"] ?? ""))
    ]);

    $uploadedFiles = [];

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
                $customer["phone"]
            )
        ) {
            throw new RuntimeException(
                "The same customer name and phone number already exist in this branch. " .
                "The same phone number is allowed only when the customer name is different."
            );
        }

        foreach (["photo_proof", "aadhar_proof", "other_proof"] as $field) {
            $uploaded = customer_upload_file($field);

            if ($uploaded) {
                $customer[$field] = $uploaded;
                $uploadedFiles[] = $uploaded;
            }
        }

        $customerCode = customer_generate_code($pdo);

        $statement = $pdo->prepare("
            INSERT INTO customers
            (
                business_id,
                branch_id,
                customer_code,
                name,
                father_name,
                husband_name,
                introducer_name,
                introducer_phone1,
                introducer_phone2,
                aadhar,
                phone,
                phone2,
                whatsapp,
                email,
                address,
                city,
                state,
                pincode,
                photo_proof,
                aadhar_proof,
                other_proof,
                map_link,
                status,
                relation,
                late_payment,
                joined_date,
                notes,
                created_by,
                updated_by,
                created_at,
                updated_at
            )
            VALUES
            (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
            )
        ");

        $userId = business_current_user_id();

        $statement->execute([
            business_current_id(),
            business_current_branch_id(),
            $customerCode,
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
            $userId ?: null,
            $userId ?: null
        ]);

        $customerId = (int)$pdo->lastInsertId();

        business_log_activity(
            $pdo,
            "Customers",
            "Create",
            "Created customer " . $customer["name"] . " (" . $customerCode . ").",
            $customerId
        );

        customer_flash("success", "Customer created successfully.");
        customer_redirect("view.php?id=" . $customerId);
    } catch (Throwable $exception) {
        foreach ($uploadedFiles as $uploadedFile) {
            customer_delete_uploaded_file($uploadedFile);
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
                <h1>Add Customer</h1>
                <p>Create a customer under the currently selected branch.</p>
            </div>

            <div class="customer-heading-actions">
                <a href="index.php" class="customer-btn">
                    <i class="bi bi-arrow-left"></i>
                    Customer List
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
                    <h2>New Customer Details</h2>
                    <p>
                        Business: <?= customer_escape($_SESSION["business_name"] ?? "") ?>
                        · Branch: <?= customer_escape($_SESSION["business_branch_name"] ?? "") ?>
                    </p>
                </div>
            </div>

            <?php include __DIR__ . "/_form.php"; ?>
        </section>
    </main>

    <?php include __DIR__ . "/_styles.php"; ?>
    <?php include __DIR__ . "/../includes/business-footer.php"; ?>
