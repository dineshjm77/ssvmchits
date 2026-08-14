<?php
$isEdit = !empty($customer["id"]);
?>

<form method="post" enctype="multipart/form-data" autocomplete="off">
    <input
        type="hidden"
        name="csrf_token"
        value="<?= customer_escape($customerCsrfToken) ?>"
    >

    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int)$customer["id"] ?>">
    <?php endif; ?>

    <section class="customer-form-section">
        <div class="customer-section-heading">
            <span><i class="bi bi-person-vcard-fill"></i></span>
            <div>
                <h3>Personal Information</h3>
                <p>Enter the customer and family identification details.</p>
            </div>
        </div>

        <div class="customer-form-grid three">
            <div class="customer-field">
                <label for="name">
                    Name (பெயர்) <span class="required">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    maxlength="150"
                    value="<?= customer_escape($customer["name"]) ?>"
                    placeholder="Enter customer name"
                    required
                >
            </div>

            <div class="customer-field">
                <label for="father_name">Father Name (தந்தை பெயர்)</label>
                <input
                    type="text"
                    id="father_name"
                    name="father_name"
                    maxlength="150"
                    value="<?= customer_escape($customer["father_name"]) ?>"
                    placeholder="Enter father name"
                >
            </div>

            <div class="customer-field">
                <label for="husband_name">Husband Name (கணவர் பெயர்)</label>
                <input
                    type="text"
                    id="husband_name"
                    name="husband_name"
                    maxlength="150"
                    value="<?= customer_escape($customer["husband_name"]) ?>"
                    placeholder="Enter husband name"
                >
            </div>

            <div class="customer-field">
                <label for="aadhar">Aadhar Number (ஆதார் எண்)</label>
                <input
                    type="text"
                    id="aadhar"
                    name="aadhar"
                    maxlength="12"
                    inputmode="numeric"
                    value="<?= customer_escape($customer["aadhar"]) ?>"
                    placeholder="Enter 12 digit Aadhar number"
                >
            </div>

            <div class="customer-field">
                <label for="joined_date">Customer Joined Date</label>
                <input
                    type="date"
                    id="joined_date"
                    name="joined_date"
                    value="<?= customer_escape($customer["joined_date"]) ?>"
                >
            </div>

            <div class="customer-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option
                        value="Active"
                        <?= $customer["status"] === "Active" ? "selected" : "" ?>
                    >
                        Active
                    </option>
                    <option
                        value="Inactive"
                        <?= $customer["status"] === "Inactive" ? "selected" : "" ?>
                    >
                        Inactive
                    </option>
                </select>
            </div>
        </div>
    </section>

    <section class="customer-form-section">
        <div class="customer-section-heading">
            <span><i class="bi bi-telephone-fill"></i></span>
            <div>
                <h3>Contact Information</h3>
                <p>The same phone number is allowed for different family-member names.</p>
            </div>
        </div>

        <div class="customer-form-grid three">
            <div class="customer-field">
                <label for="phone">
                    Phone Number 1 (போன் எண்) <span class="required">*</span>
                </label>
                <input
                    type="text"
                    id="phone"
                    name="phone"
                    maxlength="15"
                    inputmode="numeric"
                    value="<?= customer_escape($customer["phone"]) ?>"
                    placeholder="Enter primary phone number"
                    required
                >
            </div>

            <div class="customer-field">
                <label for="phone2">Phone Number 2 (போன் எண்)</label>
                <input
                    type="text"
                    id="phone2"
                    name="phone2"
                    maxlength="15"
                    inputmode="numeric"
                    value="<?= customer_escape($customer["phone2"]) ?>"
                    placeholder="Enter alternate phone number"
                >
            </div>

            <div class="customer-field">
                <label for="whatsapp">WhatsApp Number (வாட்ஸ்அப் எண்)</label>
                <input
                    type="text"
                    id="whatsapp"
                    name="whatsapp"
                    maxlength="15"
                    inputmode="numeric"
                    value="<?= customer_escape($customer["whatsapp"]) ?>"
                    placeholder="Enter WhatsApp number"
                >
            </div>

            <div class="customer-field">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="150"
                    value="<?= customer_escape($customer["email"]) ?>"
                    placeholder="Enter email address"
                >
            </div>

            <div class="customer-field">
                <label for="introducer_name">Introducer Name (அறிமுகர் பெயர்)</label>
                <input
                    type="text"
                    id="introducer_name"
                    name="introducer_name"
                    maxlength="150"
                    value="<?= customer_escape($customer["introducer_name"]) ?>"
                    placeholder="Enter introducer name"
                >
            </div>

            <div class="customer-field">
                <label for="introducer_phone1">Introducer Phone 1</label>
                <input
                    type="text"
                    id="introducer_phone1"
                    name="introducer_phone1"
                    maxlength="15"
                    inputmode="numeric"
                    value="<?= customer_escape($customer["introducer_phone1"]) ?>"
                    placeholder="Enter introducer phone number"
                >
            </div>

            <div class="customer-field">
                <label for="introducer_phone2">Introducer Phone 2</label>
                <input
                    type="text"
                    id="introducer_phone2"
                    name="introducer_phone2"
                    maxlength="15"
                    inputmode="numeric"
                    value="<?= customer_escape($customer["introducer_phone2"]) ?>"
                    placeholder="Enter alternate introducer phone"
                >
            </div>
        </div>
    </section>

    <section class="customer-form-section">
        <div class="customer-section-heading">
            <span><i class="bi bi-geo-alt-fill"></i></span>
            <div>
                <h3>Address Information</h3>
                <p>Enter the customer residence and map-location details.</p>
            </div>
        </div>

        <div class="customer-form-grid three">
            <div class="customer-field full">
                <label for="address">Address (முகவரி)</label>
                <textarea
                    id="address"
                    name="address"
                    placeholder="Enter complete address"
                ><?= customer_escape($customer["address"]) ?></textarea>
            </div>

            <div class="customer-field">
                <label for="city">City (ஊர்)</label>
                <input
                    type="text"
                    id="city"
                    name="city"
                    maxlength="100"
                    value="<?= customer_escape($customer["city"]) ?>"
                    placeholder="Enter city"
                >
            </div>

            <div class="customer-field">
                <label for="state">State (மாநிலம்)</label>
                <input
                    type="text"
                    id="state"
                    name="state"
                    maxlength="100"
                    value="<?= customer_escape($customer["state"]) ?>"
                    placeholder="Enter state"
                >
            </div>

            <div class="customer-field">
                <label for="pincode">Pincode</label>
                <input
                    type="text"
                    id="pincode"
                    name="pincode"
                    maxlength="10"
                    inputmode="numeric"
                    value="<?= customer_escape($customer["pincode"]) ?>"
                    placeholder="Enter pincode"
                >
            </div>

            <div class="customer-field full">
                <label for="map_link">Google Map Link</label>
                <input
                    type="url"
                    id="map_link"
                    name="map_link"
                    value="<?= customer_escape($customer["map_link"]) ?>"
                    placeholder="Paste Google Maps location link"
                >
            </div>
        </div>
    </section>

    <section class="customer-form-section">
        <div class="customer-section-heading">
            <span><i class="bi bi-file-earmark-lock-fill"></i></span>
            <div>
                <h3>Customer Documents</h3>
                <p>Upload JPG, PNG, WEBP or PDF files up to 5 MB each.</p>
            </div>
        </div>

        <div class="customer-form-grid three">
            <?php
            $proofFields = [
                "photo_proof" => "Photo Proof",
                "aadhar_proof" => "Aadhar Proof",
                "other_proof" => "Other Proof"
            ];
            ?>

            <?php foreach ($proofFields as $proofField => $proofLabel): ?>
                <div class="customer-field">
                    <label for="<?= customer_escape($proofField) ?>">
                        <?= customer_escape($proofLabel) ?>
                    </label>

                    <input
                        type="file"
                        id="<?= customer_escape($proofField) ?>"
                        name="<?= customer_escape($proofField) ?>"
                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                    >

                    <?php if ($isEdit && !empty($customer[$proofField])): ?>
                        <div class="customer-existing-file">
                            <i class="bi bi-paperclip"></i>

                            <a
                                href="../<?= customer_escape($customer[$proofField]) ?>"
                                target="_blank"
                                rel="noopener"
                            >
                                View current document
                            </a>

                            <label>
                                <input
                                    type="checkbox"
                                    name="remove_<?= customer_escape($proofField) ?>"
                                    value="1"
                                >
                                Remove
                            </label>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="customer-form-section">
        <div class="customer-section-heading">
            <span><i class="bi bi-sliders"></i></span>
            <div>
                <h3>Customer Flags and Notes</h3>
                <p>Mark relationship and late-payment indicators for operational follow-up.</p>
            </div>
        </div>

        <div class="customer-checkbox-grid">
            <label class="customer-toggle-card">
                <input
                    type="checkbox"
                    name="relation"
                    value="1"
                    <?= !empty($customer["relation"]) ? "checked" : "" ?>
                >

                <span>
                    <strong>Relation Customer</strong>
                    <small>Mark this customer as a related or family-linked customer.</small>
                </span>
            </label>

            <label class="customer-toggle-card">
                <input
                    type="checkbox"
                    name="late_payment"
                    value="1"
                    <?= !empty($customer["late_payment"]) ? "checked" : "" ?>
                >

                <span>
                    <strong>Late Payment</strong>
                    <small>Highlight the customer for late-payment follow-up.</small>
                </span>
            </label>
        </div>

        <div class="customer-form-grid one" style="margin-top:16px">
            <div class="customer-field full">
                <label for="notes">Notes</label>
                <textarea
                    id="notes"
                    name="notes"
                    placeholder="Enter customer notes, requests or follow-up information"
                ><?= customer_escape($customer["notes"]) ?></textarea>
            </div>
        </div>
    </section>

    <div class="customer-form-actions">
        <a href="index.php" class="customer-btn">
            <i class="bi bi-x-circle"></i>
            Cancel
        </a>

        <button type="submit" class="customer-btn primary" id="customerSubmitButton">
            <i class="bi bi-check2-circle"></i>
            <?= $isEdit ? "Update Customer" : "Save Customer" ?>
        </button>
    </div>
</form>

<script>
(function () {
    var form = document.querySelector(".customer-form-card form");
    var submitButton = document.getElementById("customerSubmitButton");

    if (!form || !submitButton) {
        return;
    }

    form.addEventListener("submit", function () {
        submitButton.disabled = true;
        submitButton.innerHTML =
            '<span class="spinner-border"></span> Processing...';
    });
})();
</script>

<style>
    .spinner-border {
        width: 14px;
        height: 14px;
        display: inline-block;
        border: 2px solid rgba(255,255,255,.45);
        border-top-color: #fff;
        border-radius: 50%;
        animation: customer-spin .75s linear infinite;
    }

    @keyframes customer-spin {
        to { transform: rotate(360deg); }
    }
</style>
