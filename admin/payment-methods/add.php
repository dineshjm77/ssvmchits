<?php
require_once __DIR__ . "/_bootstrap.php";

payment_method_require_permission($pdo, "payment_options.create");

$pageTitle = "Add Payment Method";
$pageHeading = "Add Payment Method";

$method = payment_method_form_values([
    "sort_order" => (int)business_scalar(
        $pdo,
        "
            SELECT COALESCE(MAX(sort_order), 0) + 10
            FROM payment_methods
            WHERE business_id = ?
              AND branch_id = ?
              AND deleted_at IS NULL
        ",
        [business_current_id(), business_current_branch_id()],
        10
    )
]);
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $method = payment_method_read_post();

    try {
        business_verify_csrf();
        payment_method_validate($pdo, $method);

        $activeCount = (int)business_scalar(
            $pdo,
            "
                SELECT COUNT(*)
                FROM payment_methods
                WHERE business_id = ?
                  AND branch_id = ?
                  AND deleted_at IS NULL
                  AND status = 'Active'
            ",
            [business_current_id(), business_current_branch_id()],
            0
        );

        if ($activeCount === 0 && $method["status"] === "Active") {
            $method["is_default"] = 1;
        }

        $pdo->beginTransaction();

        $statement = $pdo->prepare("
            INSERT INTO payment_methods
            (
                business_id,
                branch_id,
                payment_name,
                payment_code,
                payment_type,
                icon,
                description,
                is_default,
                status,
                sort_order,
                created_by,
                updated_by,
                created_at,
                updated_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");

        $userId = business_current_user_id();

        $statement->execute([
            business_current_id(),
            business_current_branch_id(),
            $method["payment_name"],
            $method["payment_code"],
            $method["payment_type"],
            $method["icon"],
            $method["description"] ?: null,
            $method["is_default"],
            $method["status"],
            $method["sort_order"],
            $userId ?: null,
            $userId ?: null
        ]);

        $methodId = (int)$pdo->lastInsertId();

        if ($method["is_default"]) {
            payment_method_unset_other_defaults($pdo, $methodId);
        }

        payment_method_ensure_default($pdo);
        $pdo->commit();

        business_log_activity(
            $pdo,
            "Payment Options",
            "Create",
            "Created payment method " . $method["payment_name"] . ".",
            $methodId
        );

        payment_method_flash("success", "Payment method created successfully.");
        payment_method_redirect("index.php");
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = payment_method_duplicate_message($exception);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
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
        <section class="payment-method-page-heading">
            <div>
                <h1>Add Payment Method</h1>
                <p>Create a payment option for the currently selected branch.</p>
            </div>

            <div class="payment-method-heading-actions">
                <a href="index.php" class="payment-method-btn">
                    <i class="bi bi-arrow-left"></i>
                    Payment Method List
                </a>
            </div>
        </section>

        <?php if ($error !== ""): ?>
            <div class="payment-method-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span><?= payment_method_escape($error) ?></span>
            </div>
        <?php endif; ?>


        <section class="payment-method-form-card">
            <div class="payment-method-card-header">
                <div>
                    <h2>New Payment Method Details</h2>
                    <p>
                        Business: <?= payment_method_escape($_SESSION["business_name"] ?? "") ?>
                        · Branch: <?= payment_method_escape($_SESSION["business_branch_name"] ?? "") ?>
                    </p>
                </div>
            </div>

            <form method="post" id="paymentMethodForm" autocomplete="off">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= payment_method_escape($paymentMethodCsrfToken) ?>"
                >
                

                <section class="payment-method-form-section">
                    <div class="payment-method-section-heading">
                        <span><i class="bi bi-wallet2"></i></span>
                        <div>
                            <h3>Payment Method Information</h3>
                            <p>Enter the payment option shown during collection and payment entry.</p>
                        </div>
                    </div>

                    <div class="payment-method-form-grid two">
                        <div class="payment-method-field">
                            <label for="payment_name">
                                Payment Method Name <span class="required">*</span>
                            </label>
                            <input
                                type="text"
                                id="payment_name"
                                name="payment_name"
                                maxlength="120"
                                value="<?= payment_method_escape($method["payment_name"]) ?>"
                                placeholder="Example: Cash, Google Pay or Bank Transfer"
                                required
                            >
                        </div>

                        <div class="payment-method-field">
                            <label for="payment_code">Payment Code</label>
                            <input
                                type="text"
                                id="payment_code"
                                name="payment_code"
                                maxlength="60"
                                value="<?= payment_method_escape($method["payment_code"]) ?>"
                                placeholder="Automatically generated when blank"
                            >
                            <small>Use a short code such as CASH, UPI or BANK_TRANSFER.</small>
                        </div>

                        <div class="payment-method-field">
                            <label for="payment_type">
                                Payment Type <span class="required">*</span>
                            </label>
                            <select id="payment_type" name="payment_type" required>
                                <?php foreach (payment_method_types() as $type): ?>
                                    <option
                                        value="<?= payment_method_escape($type) ?>"
                                        <?= $method["payment_type"] === $type ? "selected" : "" ?>
                                    >
                                        <?= payment_method_escape($type) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="payment-method-field">
                            <label for="icon">Display Icon</label>
                            <select id="icon" name="icon">
                                <?php foreach (payment_method_icons() as $iconClass => $iconLabel): ?>
                                    <option
                                        value="<?= payment_method_escape($iconClass) ?>"
                                        <?= $method["icon"] === $iconClass ? "selected" : "" ?>
                                    >
                                        <?= payment_method_escape($iconLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="payment-method-field">
                            <label for="sort_order">Sort Order</label>
                            <input
                                type="number"
                                id="sort_order"
                                name="sort_order"
                                min="0"
                                step="1"
                                value="<?= (int)$method["sort_order"] ?>"
                            >
                            <small>Lower values appear first in payment dropdowns.</small>
                        </div>

                        <div class="payment-method-field">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="Active" <?= $method["status"] === "Active" ? "selected" : "" ?>>
                                    Active
                                </option>
                                <option value="Inactive" <?= $method["status"] === "Inactive" ? "selected" : "" ?>>
                                    Inactive
                                </option>
                            </select>
                        </div>

                        <div class="payment-method-field full">
                            <label for="description">Description</label>
                            <textarea
                                id="description"
                                name="description"
                                maxlength="1000"
                                placeholder="Enter optional instructions or internal notes"
                            ><?= payment_method_escape($method["description"]) ?></textarea>
                        </div>
                    </div>
                </section>

                <section class="payment-method-form-section">
                    <div class="payment-method-section-heading">
                        <span><i class="bi bi-sliders"></i></span>
                        <div>
                            <h3>Default and Display Settings</h3>
                            <p>Choose the method preselected when a payment is recorded.</p>
                        </div>
                    </div>

                    <div class="payment-method-form-grid two">
                        <label class="payment-method-default-card">
                            <input
                                type="checkbox"
                                name="is_default"
                                value="1"
                                <?= !empty($method["is_default"]) ? "checked" : "" ?>
                            >

                            <span>
                                <strong>Set as Default Payment Method</strong>
                                <small>
                                    The default method must remain active. Selecting this option
                                    removes the default flag from other methods in this branch.
                                </small>
                            </span>
                        </label>

                        <div class="payment-method-icon-preview">
                            <span><i id="paymentMethodIconPreview" class="bi <?= payment_method_escape($method["icon"]) ?>"></i></span>
                            <div>
                                <strong id="paymentMethodNamePreview">
                                    <?= payment_method_escape($method["payment_name"] ?: "Payment Method") ?>
                                </strong>
                                <small>Preview of the payment option icon and name.</small>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="payment-method-form-actions">
                    <a href="index.php" class="payment-method-btn">
                        <i class="bi bi-x-circle"></i>
                        Cancel
                    </a>

                    <button type="submit" class="payment-method-btn primary" id="paymentMethodSubmitButton">
                        <i class="bi bi-check2-circle"></i>
                        Save Payment Method
                    </button>
                </div>
            </form>
        </section>

        <script>
        (function () {
            "use strict";

            var nameInput = document.getElementById("payment_name");
            var codeInput = document.getElementById("payment_code");
            var iconSelect = document.getElementById("icon");
            var iconPreview = document.getElementById("paymentMethodIconPreview");
            var namePreview = document.getElementById("paymentMethodNamePreview");
            var form = document.getElementById("paymentMethodForm");
            var submitButton = document.getElementById("paymentMethodSubmitButton");
            var codeWasEdited = codeInput.value.trim() !== "";

            function createCode(value) {
                return String(value || "")
                    .toUpperCase()
                    .replace(/[^A-Z0-9]+/g, "_")
                    .replace(/^_+|_+$/g, "")
                    .substring(0, 60);
            }

            nameInput.addEventListener("input", function () {
                namePreview.textContent = nameInput.value.trim() || "Payment Method";

                if (!codeWasEdited) {
                    codeInput.value = createCode(nameInput.value);
                }
            });

            codeInput.addEventListener("input", function () {
                codeWasEdited = codeInput.value.trim() !== "";
                var cursor = codeInput.selectionStart;
                codeInput.value = createCode(codeInput.value);
                try {
                    codeInput.setSelectionRange(cursor, cursor);
                } catch (error) {
                    // Ignore browsers that do not support selection ranges.
                }
            });

            iconSelect.addEventListener("change", function () {
                iconPreview.className = "bi " + iconSelect.value;
            });

            form.addEventListener("submit", function () {
                submitButton.disabled = true;
                submitButton.innerHTML = '<span class="payment-method-spinner"></span> Processing...';
            });
        })();
        </script>

        <style>
            .payment-method-spinner {
                width: 14px;
                height: 14px;
                display: inline-block;
                border: 2px solid rgba(255,255,255,.45);
                border-top-color: #fff;
                border-radius: 50%;
                animation: payment-method-spin .75s linear infinite;
            }

            @keyframes payment-method-spin {
                to { transform: rotate(360deg); }
            }
        </style>

    </main>

    <?php include __DIR__ . "/_styles.php"; ?>
    <?php include __DIR__ . "/../includes/business-footer.php"; ?>
