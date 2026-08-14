<?php
$isEdit = isset($mode) && $mode === 'edit';
$createAdminChecked = !empty($createAdmin);
$currentLogo = !empty($business['logo']) ? business_logo_url($business['logo']) : '';
$subscriptionValidity = isset($business['subscription_validity'])
    ? $business['subscription_validity']
    : (empty($business['subscription_end_date']) ? 'lifetime' : 'limited');
?>

<div class="business-form-card">
    <div class="form-card-header">
        <div>
            <h2><?= $isEdit ? 'Edit Business' : 'Create New Business' ?></h2>
            <p><?= $isEdit ? 'Update company, subscription and platform limit information.' : 'Register a new chit business and optionally create its first business administrator.' ?></p>
        </div>
        <span class="header-symbol"><i class="bi <?= $isEdit ? 'bi-pencil-square' : 'bi-building-add' ?>"></i></span>
    </div>

    <form method="post" enctype="multipart/form-data" id="businessForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= business_h($businessCsrfToken) ?>">

        <section class="business-form-section">
            <div class="form-section-heading">
                <span><i class="bi bi-buildings-fill"></i></span>
                <div>
                    <h3>Business Information</h3>
                    <p>Enter the legal and contact information of the chit business.</p>
                </div>
            </div>

            <div class="form-grid two">
                <div class="field-group">
                    <label for="business_name">Business Name <span class="required">*</span></label>
                    <input type="text" id="business_name" name="business_name" maxlength="150" value="<?= business_h($business['business_name']) ?>" required>
                </div>

                <div class="field-group">
                    <label for="business_code">Business Code <span class="required">*</span></label>
                    <div class="input-with-button">
                        <input type="text" id="business_code" name="business_code" maxlength="50" value="<?= business_h($business['business_code']) ?>" required>
                        <?php if (!$isEdit): ?>
                            <button type="button" class="input-addon-button" id="generateCodeButton" title="Generate business code">
                                <i class="bi bi-magic"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    <small class="field-help">Must be unique across the complete platform.</small>
                </div>

                <div class="field-group">
                    <label for="owner_name">Owner Name</label>
                    <input type="text" id="owner_name" name="owner_name" maxlength="100" value="<?= business_h($business['owner_name']) ?>">
                </div>

                <div class="field-group">
                    <label for="status">Business Status</label>
                    <select id="status" name="status">
                        <option value="Active" <?= $business['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= $business['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="field-group">
                    <label for="mobile">Mobile Number</label>
                    <input type="text" id="mobile" name="mobile" maxlength="20" value="<?= business_h($business['mobile']) ?>" placeholder="9876543210">
                </div>

                <div class="field-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" maxlength="150" value="<?= business_h($business['email']) ?>" placeholder="owner@example.com">
                </div>

                <div class="field-group full">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="3" placeholder="Enter the complete registered address"><?= business_h($business['address']) ?></textarea>
                </div>

                <div class="field-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" maxlength="100" value="<?= business_h($business['city']) ?>">
                </div>

                <div class="field-group">
                    <label for="state">State</label>
                    <input type="text" id="state" name="state" maxlength="100" value="<?= business_h($business['state']) ?>">
                </div>

                <div class="field-group">
                    <label for="pincode">Pincode</label>
                    <input type="text" id="pincode" name="pincode" maxlength="20" value="<?= business_h($business['pincode']) ?>">
                </div>
            </div>
        </section>

        <section class="business-form-section">
            <div class="form-section-heading">
                <span><i class="bi bi-image-fill"></i></span>
                <div>
                    <h3>Business Logo</h3>
                    <p>Upload a clean logo for business identification in reports and administrative pages.</p>
                </div>
            </div>

            <div class="logo-upload-box">
                <div class="logo-preview" id="logoPreview">
                    <?php if ($currentLogo !== ''): ?>
                        <img src="<?= business_h($currentLogo) ?>" alt="Business logo">
                    <?php else: ?>
                        <span id="logoInitials"><?= business_h(business_initials($business['business_name'])) ?></span>
                    <?php endif; ?>
                </div>

                <div class="logo-upload-copy">
                    <strong>Upload Business Logo</strong>
                    <span>JPG, PNG or WEBP. Maximum size 2 MB.</span>

                    <label class="file-picker">
                        <i class="bi bi-cloud-arrow-up-fill"></i>
                        Choose Logo
                        <input type="file" name="logo" id="logoInput" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    </label>

                    <?php if ($isEdit && !empty($business['logo'])): ?>
                        <label class="checkbox-line" style="margin-top:10px;">
                            <input type="checkbox" name="remove_logo" value="1">
                            Remove current logo
                        </label>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="business-form-section">
            <div class="form-section-heading">
                <span><i class="bi bi-credit-card-2-front-fill"></i></span>
                <div>
                    <h3>Subscription Information</h3>
                    <p>Assign the initial plan and subscription validity period.</p>
                </div>
            </div>

            <div class="form-grid four">
                <div class="field-group">
                    <label for="subscription_plan">Subscription Plan <span class="required">*</span></label>
                    <input type="text" id="subscription_plan" name="subscription_plan" maxlength="50" value="<?= business_h($business['subscription_plan']) ?>" required>
                </div>

                <div class="field-group">
                    <label for="subscription_validity">Validity Type <span class="required">*</span></label>
                    <select id="subscription_validity" name="subscription_validity" required>
                        <option value="limited" <?= $subscriptionValidity === 'limited' ? 'selected' : '' ?>>Limited Time</option>
                        <option value="lifetime" <?= $subscriptionValidity === 'lifetime' ? 'selected' : '' ?>>Lifetime</option>
                    </select>
                    <small class="field-help">Lifetime subscriptions never expire.</small>
                </div>

                <div class="field-group">
                    <label for="subscription_start_date">Start Date</label>
                    <input type="date" id="subscription_start_date" name="subscription_start_date" value="<?= business_h($business['subscription_start_date']) ?>">
                </div>

                <div class="field-group" id="subscriptionEndGroup">
                    <label for="subscription_end_date">End Date <span class="required" id="endDateRequired">*</span></label>
                    <input type="date" id="subscription_end_date" name="subscription_end_date" value="<?= business_h($business['subscription_end_date']) ?>">
                </div>
            </div>

            <div class="lifetime-note <?= $subscriptionValidity === 'lifetime' ? 'show' : '' ?>" id="lifetimeNote">
                <i class="bi bi-infinity"></i>
                <div>
                    <strong>Lifetime subscription selected</strong>
                    <span>The business will remain active without an expiry date. The end date will be stored as NULL.</span>
                </div>
            </div>
        </section>

        <section class="business-form-section">
            <div class="form-section-heading">
                <span><i class="bi bi-speedometer2"></i></span>
                <div>
                    <h3>Platform Limits</h3>
                    <p>Define the maximum resources available to this business.</p>
                </div>
            </div>

            <div class="form-grid four">
                <div class="field-group">
                    <label for="max_branch">Maximum Branches <span class="required">*</span></label>
                    <input type="number" id="max_branch" name="max_branch" min="1" value="<?= (int)$business['max_branch'] ?>" required>
                </div>

                <div class="field-group">
                    <label for="max_users">Maximum Users <span class="required">*</span></label>
                    <input type="number" id="max_users" name="max_users" min="1" value="<?= (int)$business['max_users'] ?>" required>
                </div>

                <div class="field-group">
                    <label for="max_customers">Maximum Customers <span class="required">*</span></label>
                    <input type="number" id="max_customers" name="max_customers" min="1" value="<?= (int)$business['max_customers'] ?>" required>
                </div>

                <div class="field-group">
                    <label for="max_schemes">Maximum Schemes <span class="required">*</span></label>
                    <input type="number" id="max_schemes" name="max_schemes" min="1" value="<?= (int)$business['max_schemes'] ?>" required>
                </div>
            </div>
        </section>

        <?php if (!$isEdit): ?>
            <section class="business-form-section">
                <div class="form-section-heading">
                    <span><i class="bi bi-person-badge-fill"></i></span>
                    <div>
                        <h3>Initial Business Administrator</h3>
                        <p>Create the first administrator who can access all branches of this business.</p>
                    </div>
                </div>

                <div class="admin-toggle-card">
                    <label class="admin-toggle-row">
                        <input type="checkbox" name="create_admin" id="createAdmin" value="1" <?= $createAdminChecked ? 'checked' : '' ?>>
                        <span>
                            <strong>Create business administrator now</strong>
                            <small>A Business Admin role and user account will be created automatically.</small>
                        </span>
                    </label>

                    <div class="admin-fields <?= $createAdminChecked ? 'show' : '' ?>" id="adminFields">
                        <div class="form-grid two">
                            <div class="field-group">
                                <label for="admin_name">Administrator Name <span class="required">*</span></label>
                                <input type="text" id="admin_name" name="admin_name" maxlength="100" value="<?= business_h($adminInput['name']) ?>">
                            </div>

                            <div class="field-group">
                                <label for="admin_username">Username <span class="required">*</span></label>
                                <input type="text" id="admin_username" name="admin_username" maxlength="100" value="<?= business_h($adminInput['username']) ?>">
                            </div>

                            <div class="field-group">
                                <label for="admin_email">Email Address</label>
                                <input type="email" id="admin_email" name="admin_email" maxlength="150" value="<?= business_h($adminInput['email']) ?>">
                            </div>

                            <div class="field-group">
                                <label for="admin_mobile">Mobile Number</label>
                                <input type="text" id="admin_mobile" name="admin_mobile" maxlength="20" value="<?= business_h($adminInput['mobile']) ?>">
                            </div>

                            <div class="field-group full">
                                <label for="admin_password">Temporary Password <span class="required">*</span></label>
                                <input type="password" id="admin_password" name="admin_password" minlength="8" autocomplete="new-password">
                                <small class="field-help">Use at least 8 characters. The administrator can change it after login.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <div class="form-actions">
            <a class="business-button" href="<?= $isEdit ? 'view.php?id=' . (int)$business['id'] : 'index.php' ?>">
                <i class="bi bi-x-circle"></i>
                Cancel
            </a>

            <button type="submit" class="business-button primary">
                <i class="bi <?= $isEdit ? 'bi-check2-circle' : 'bi-building-check' ?>"></i>
                <?= $isEdit ? 'Update Business' : 'Create Business' ?>
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    var businessName = document.getElementById('business_name');
    var businessCode = document.getElementById('business_code');
    var generateButton = document.getElementById('generateCodeButton');
    var logoInput = document.getElementById('logoInput');
    var logoPreview = document.getElementById('logoPreview');
    var createAdmin = document.getElementById('createAdmin');
    var adminFields = document.getElementById('adminFields');
    var subscriptionValidity = document.getElementById('subscription_validity');
    var subscriptionEndDate = document.getElementById('subscription_end_date');
    var subscriptionEndGroup = document.getElementById('subscriptionEndGroup');
    var endDateRequired = document.getElementById('endDateRequired');
    var lifetimeNote = document.getElementById('lifetimeNote');

    function buildCode() {
        var name = businessName ? businessName.value.trim() : '';
        var slug = name
            .toUpperCase()
            .replace(/[^A-Z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .substring(0, 12);

        var random = Math.floor(1000 + Math.random() * 9000);
        return (slug || 'BUS') + '-' + random;
    }

    if (generateButton && businessCode) {
        generateButton.addEventListener('click', function () {
            businessCode.value = buildCode();
            businessCode.focus();
        });
    }

    if (businessName) {
        businessName.addEventListener('input', function () {
            var initialsTarget = document.getElementById('logoInitials');
            if (!initialsTarget) return;

            var parts = businessName.value.trim().split(/\s+/);
            var initials = '';
            for (var index = 0; index < parts.length && initials.length < 2; index++) {
                if (parts[index]) initials += parts[index].charAt(0).toUpperCase();
            }
            initialsTarget.textContent = initials || 'BU';
        });
    }

    if (logoInput && logoPreview) {
        logoInput.addEventListener('change', function () {
            var file = logoInput.files && logoInput.files[0] ? logoInput.files[0] : null;
            if (!file) return;

            var reader = new FileReader();
            reader.onload = function (event) {
                logoPreview.innerHTML = '<img src="' + event.target.result + '" alt="Logo preview">';
            };
            reader.readAsDataURL(file);
        });
    }

    function toggleAdminFields() {
        if (!createAdmin || !adminFields) return;
        adminFields.classList.toggle('show', createAdmin.checked);

        var requiredIds = ['admin_name', 'admin_username', 'admin_password'];
        requiredIds.forEach(function (id) {
            var input = document.getElementById(id);
            if (input) input.required = createAdmin.checked;
        });
    }

    function toggleSubscriptionValidity() {
        if (!subscriptionValidity || !subscriptionEndDate) return;

        var isLifetime = subscriptionValidity.value === 'lifetime';
        subscriptionEndDate.disabled = isLifetime;
        subscriptionEndDate.required = !isLifetime;

        if (isLifetime) {
            subscriptionEndDate.value = '';
        }

        if (subscriptionEndGroup) {
            subscriptionEndGroup.classList.toggle('is-disabled', isLifetime);
        }

        if (endDateRequired) {
            endDateRequired.style.display = isLifetime ? 'none' : '';
        }

        if (lifetimeNote) {
            lifetimeNote.classList.toggle('show', isLifetime);
        }
    }

    if (subscriptionValidity) {
        subscriptionValidity.addEventListener('change', toggleSubscriptionValidity);
        toggleSubscriptionValidity();
    }

    if (createAdmin) {
        createAdmin.addEventListener('change', toggleAdminFields);
        toggleAdminFields();
    }
})();
</script>
