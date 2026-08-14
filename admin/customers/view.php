<?php
require_once __DIR__ . "/_bootstrap.php";

customer_require_permission($pdo, "customers.view");

$pageTitle = "Customer Details";
$pageHeading = "Customer Details";

$customerId = max(0, (int)($_GET["id"] ?? 0));

if ($customerId <= 0) {
    customer_flash("error", "Invalid customer selected.");
    customer_redirect("index.php");
}

$customer = customer_find($pdo, $customerId);

if (!$customer) {
    customer_flash("error", "Customer not found in the selected branch.");
    customer_redirect("index.php");
}

$familyCustomers = [];

if (!empty($customer["phone"])) {
    $familyCustomers = business_rows(
        $pdo,
        "
            SELECT id, customer_code, name, phone, status
            FROM customers
            WHERE business_id = ?
              AND branch_id = ?
              AND deleted_at IS NULL
              AND phone = ?
              AND id <> ?
            ORDER BY name ASC
            LIMIT 10
        ",
        [
            business_current_id(),
            business_current_branch_id(),
            $customer["phone"],
            $customerId
        ]
    );
}

$initials = strtoupper(
    substr(
        preg_replace('/[^A-Za-z0-9]/', '', (string)$customer["name"]),
        0,
        2
    )
);

include __DIR__ . "/../includes/business-header.php";
include __DIR__ . "/../includes/business-sidebar.php";
?>

<div class="business-main-shell">
    <?php include __DIR__ . "/../includes/business-topbar.php"; ?>

    <main class="business-page-content">
        <section class="customer-page-heading">
            <div>
                <h1>Customer Details</h1>
                <p>Review customer contact, address, documents and operational flags.</p>
            </div>

            <div class="customer-heading-actions">
                <?php if (customer_can($pdo, "customers.edit")): ?>
                    <a href="edit.php?id=<?= $customerId ?>" class="customer-btn primary">
                        <i class="bi bi-pencil-square"></i>
                        Edit Customer
                    </a>
                <?php endif; ?>

                <a href="index.php" class="customer-btn">
                    <i class="bi bi-arrow-left"></i>
                    Back
                </a>
            </div>
        </section>

        <?php if ($customerFlash): ?>
            <div class="customer-alert <?= $customerFlash["type"] === "success" ? "success" : "error" ?>">
                <i class="bi <?= $customerFlash["type"] === "success"
                    ? "bi-check-circle-fill"
                    : "bi-exclamation-circle-fill" ?>"></i>
                <span><?= customer_escape($customerFlash["message"]) ?></span>
            </div>
        <?php endif; ?>

        <section class="customer-detail-grid">
            <article class="customer-card">
                <div class="customer-profile-header">
                    <span class="customer-profile-avatar">
                        <?= customer_escape($initials ?: "CU") ?>
                    </span>

                    <div>
                        <h2><?= customer_escape($customer["name"]) ?></h2>
                        <span>
                            <?= customer_escape($customer["customer_code"] ?: "No customer code") ?>
                            · <?= customer_escape($customer["phone"]) ?>
                        </span>
                    </div>

                    <span
                        class="customer-badge <?= strtolower($customer["status"]) ?>"
                        style="margin-left:auto"
                    >
                        <i class="bi <?= $customer["status"] === "Active"
                            ? "bi-check-circle-fill"
                            : "bi-x-circle-fill" ?>"></i>
                        <?= customer_escape($customer["status"]) ?>
                    </span>
                </div>

                <div class="customer-detail-list">
                    <div class="customer-detail-item">
                        <span>Father Name</span>
                        <strong><?= customer_escape($customer["father_name"] ?: "—") ?></strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>Husband Name</span>
                        <strong><?= customer_escape($customer["husband_name"] ?: "—") ?></strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>Primary Phone</span>
                        <strong><?= customer_escape($customer["phone"]) ?></strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>Secondary Phone</span>
                        <strong><?= customer_escape($customer["phone2"] ?: "—") ?></strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>WhatsApp Number</span>
                        <strong><?= customer_escape($customer["whatsapp"] ?: "—") ?></strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>Email Address</span>
                        <strong><?= customer_escape($customer["email"] ?: "—") ?></strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>Aadhar Number</span>
                        <strong><?= customer_escape($customer["aadhar"] ?: "—") ?></strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>Joined Date</span>
                        <strong>
                            <?= !empty($customer["joined_date"])
                                ? customer_escape(date("d M Y", strtotime($customer["joined_date"])))
                                : "—" ?>
                        </strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>Introducer Name</span>
                        <strong><?= customer_escape($customer["introducer_name"] ?: "—") ?></strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>Introducer Phone</span>
                        <strong>
                            <?= customer_escape(
                                trim(
                                    ($customer["introducer_phone1"] ?: "") .
                                    (($customer["introducer_phone1"] && $customer["introducer_phone2"]) ? " / " : "") .
                                    ($customer["introducer_phone2"] ?: "")
                                ) ?: "—"
                            ) ?>
                        </strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>City / State</span>
                        <strong>
                            <?= customer_escape(
                                trim(
                                    ($customer["city"] ?: "") .
                                    (($customer["city"] && $customer["state"]) ? ", " : "") .
                                    ($customer["state"] ?: "")
                                ) ?: "—"
                            ) ?>
                        </strong>
                    </div>

                    <div class="customer-detail-item">
                        <span>Pincode</span>
                        <strong><?= customer_escape($customer["pincode"] ?: "—") ?></strong>
                    </div>

                    <div class="customer-detail-item full">
                        <span>Address</span>
                        <strong><?= nl2br(customer_escape($customer["address"] ?: "—")) ?></strong>
                    </div>

                    <div class="customer-detail-item full">
                        <span>Notes</span>
                        <strong><?= nl2br(customer_escape($customer["notes"] ?: "—")) ?></strong>
                    </div>
                </div>
            </article>

            <aside class="customer-side-stack">
                <article class="customer-card">
                    <div class="customer-card-header">
                        <div>
                            <h2>Customer Flags</h2>
                            <p>Operational indicators for this customer.</p>
                        </div>
                    </div>

                    <div class="customer-side-body">
                        <div class="customer-checkbox-grid">
                            <div class="customer-toggle-card">
                                <i class="bi bi-people-fill"></i>
                                <span>
                                    <strong>Relation Customer</strong>
                                    <small><?= !empty($customer["relation"]) ? "Yes" : "No" ?></small>
                                </span>
                            </div>

                            <div class="customer-toggle-card">
                                <i class="bi bi-clock-history"></i>
                                <span>
                                    <strong>Late Payment</strong>
                                    <small><?= !empty($customer["late_payment"]) ? "Yes" : "No" ?></small>
                                </span>
                            </div>
                        </div>
                    </div>
                </article>

                <article class="customer-card">
                    <div class="customer-card-header">
                        <div>
                            <h2>Documents and Location</h2>
                            <p>Uploaded proof documents and map location.</p>
                        </div>
                    </div>

                    <div class="customer-side-body">
                        <div class="customer-proof-grid">
                            <?php
                            $proofLinks = [
                                "photo_proof" => ["Photo Proof", "bi-person-bounding-box"],
                                "aadhar_proof" => ["Aadhar Proof", "bi-person-vcard"],
                                "other_proof" => ["Other Proof", "bi-file-earmark-lock"]
                            ];
                            ?>

                            <?php foreach ($proofLinks as $field => $proofDetails): ?>
                                <?php if (!empty($customer[$field])): ?>
                                    <a
                                        href="../<?= customer_escape($customer[$field]) ?>"
                                        target="_blank"
                                        rel="noopener"
                                        class="customer-proof-link"
                                    >
                                        <i class="bi <?= customer_escape($proofDetails[1]) ?>"></i>
                                        <?= customer_escape($proofDetails[0]) ?>
                                    </a>
                                <?php endif; ?>
                            <?php endforeach; ?>

                            <?php if (!empty($customer["map_link"])): ?>
                                <a
                                    href="<?= customer_escape($customer["map_link"]) ?>"
                                    target="_blank"
                                    rel="noopener"
                                    class="customer-proof-link"
                                >
                                    <i class="bi bi-geo-alt-fill"></i>
                                    Open Map Location
                                </a>
                            <?php endif; ?>

                            <?php if (
                                empty($customer["photo_proof"]) &&
                                empty($customer["aadhar_proof"]) &&
                                empty($customer["other_proof"]) &&
                                empty($customer["map_link"])
                            ): ?>
                                <div class="customer-empty" style="padding:20px 10px">
                                    <i class="bi bi-folder2-open"></i>
                                    <strong>No documents</strong>
                                    <span>No proof documents or map link were added.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>

                <?php if ($familyCustomers): ?>
                    <article class="customer-card">
                        <div class="customer-card-header">
                            <div>
                                <h2>Same Phone Family Records</h2>
                                <p>Different customer names sharing this phone number.</p>
                            </div>
                        </div>

                        <div class="customer-side-body">
                            <div class="customer-family-list">
                                <?php foreach ($familyCustomers as $familyCustomer): ?>
                                    <?php
                                    $familyInitials = strtoupper(
                                        substr(
                                            preg_replace(
                                                '/[^A-Za-z0-9]/',
                                                '',
                                                (string)$familyCustomer["name"]
                                            ),
                                            0,
                                            2
                                        )
                                    );
                                    ?>

                                    <a
                                        href="view.php?id=<?= (int)$familyCustomer["id"] ?>"
                                        class="customer-family-item"
                                    >
                                        <span><?= customer_escape($familyInitials ?: "CU") ?></span>

                                        <div>
                                            <strong><?= customer_escape($familyCustomer["name"]) ?></strong>
                                            <small>
                                                <?= customer_escape($familyCustomer["customer_code"] ?: "No code") ?>
                                                · <?= customer_escape($familyCustomer["status"]) ?>
                                            </small>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </article>
                <?php endif; ?>
            </aside>
        </section>
    </main>

    <?php include __DIR__ . "/_styles.php"; ?>
    <?php include __DIR__ . "/../includes/business-footer.php"; ?>
