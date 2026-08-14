<?php
$isEdit = !empty($branch["id"]);
$selectedBusinessId = (int)($branch["business_id"] ?? 0);
?>

<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= branch_escape($branchCsrfToken) ?>">

    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int)$branch["id"] ?>">
        <input type="hidden" name="business_id" value="<?= $selectedBusinessId ?>">
    <?php endif; ?>

    <section class="branch-form-section">
        <div class="branch-section-heading">
            <span><i class="bi bi-buildings-fill"></i></span>
            <div>
                <h3>Business Assignment</h3>
                <p>Select the business that owns this branch.</p>
            </div>
        </div>

        <div class="branch-form-grid two">
            <div class="branch-form-group">
                <label for="business_id">
                    Business <span class="required">*</span>
                </label>

                <?php if ($isEdit): ?>
                    <input
                        type="text"
                        value="<?= branch_escape($branch["business_name"] ?? "") ?>"
                        readonly
                    >
                    <small class="branch-field-help">
                        A branch cannot be moved to another business after creation.
                    </small>
                <?php else: ?>
                    <select id="business_id" name="business_id" required>
                        <option value="">Select business</option>

                        <?php foreach ($businesses as $businessOption): ?>
                            <?php
                            $businessOptionId = (int)$businessOption["id"];
                            $maxBranch = $businessOption["max_branch"] !== null
                                ? (int)$businessOption["max_branch"]
                                : 0;
                            $branchCount = (int)$businessOption["branch_count"];
                            $limitReached = $maxBranch > 0 && $branchCount >= $maxBranch;
                            ?>
                            <option
                                value="<?= $businessOptionId ?>"
                                data-current-count="<?= $branchCount ?>"
                                data-max-branch="<?= $maxBranch ?>"
                                data-business-status="<?= branch_escape($businessOption["status"]) ?>"
                                <?= $selectedBusinessId === $businessOptionId ? "selected" : "" ?>
                                <?= $limitReached ? "disabled" : "" ?>
                            >
                                <?= branch_escape($businessOption["business_name"]) ?>
                                <?= !empty($businessOption["business_code"])
                                    ? " (" . branch_escape($businessOption["business_code"]) . ")"
                                    : "" ?>
                                —
                                <?= $maxBranch > 0
                                    ? $branchCount . "/" . $maxBranch . " branches"
                                    : $branchCount . " branches" ?>
                                <?= $limitReached ? " — Limit reached" : "" ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <small class="branch-field-help">
                        Businesses that reached their branch limit cannot be selected.
                    </small>
                <?php endif; ?>
            </div>

            <div
                class="branch-capacity-card"
                id="branchCapacityCard"
                data-edit-mode="<?= $isEdit ? "1" : "0" ?>"
            >
                <span class="branch-capacity-icon">
                    <i class="bi bi-diagram-3-fill"></i>
                </span>

                <div class="branch-capacity-copy">
                    <strong id="branchCapacityTitle">
                        <?= $isEdit ? "Business branch capacity" : "Select a business" ?>
                    </strong>
                    <span id="branchCapacityText">
                        <?php if ($isEdit): ?>
                            <?php
                            $currentBusinessBranches = (int)($branch["business_branch_count"] ?? 0);
                            $businessMaxBranches = $branch["business_max_branch"] !== null
                                ? (int)$branch["business_max_branch"]
                                : 0;
                            ?>
                            <?= $businessMaxBranches > 0
                                ? $currentBusinessBranches . " of " . $businessMaxBranches . " branches are currently used."
                                : "This business has no configured branch limit." ?>
                        <?php else: ?>
                            The available branch capacity will appear here.
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <section class="branch-form-section">
        <div class="branch-section-heading">
            <span><i class="bi bi-diagram-3-fill"></i></span>
            <div>
                <h3>Branch Information</h3>
                <p>Enter the branch identity and contact details.</p>
            </div>
        </div>

        <div class="branch-form-grid two">
            <div class="branch-form-group">
                <label for="branch_code">
                    Branch Code <span class="required">*</span>
                </label>
                <input
                    type="text"
                    id="branch_code"
                    name="branch_code"
                    maxlength="50"
                    value="<?= branch_escape($branch["branch_code"] ?? "") ?>"
                    placeholder="Example: SLM-01"
                    required
                >
                <small class="branch-field-help">
                    The branch code must be unique inside the selected business.
                </small>
            </div>

            <div class="branch-form-group">
                <label for="branch_name">
                    Branch Name <span class="required">*</span>
                </label>
                <input
                    type="text"
                    id="branch_name"
                    name="branch_name"
                    maxlength="150"
                    value="<?= branch_escape($branch["branch_name"] ?? "") ?>"
                    placeholder="Example: Salem Main Branch"
                    required
                >
            </div>

            <div class="branch-form-group">
                <label for="mobile">Mobile Number</label>
                <input
                    type="text"
                    id="mobile"
                    name="mobile"
                    maxlength="20"
                    value="<?= branch_escape($branch["mobile"] ?? "") ?>"
                    placeholder="Enter branch mobile number"
                >
            </div>

            <div class="branch-form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="Active" <?= ($branch["status"] ?? "Active") === "Active" ? "selected" : "" ?>>
                        Active
                    </option>
                    <option value="Inactive" <?= ($branch["status"] ?? "") === "Inactive" ? "selected" : "" ?>>
                        Inactive
                    </option>
                </select>
            </div>
        </div>
    </section>

    <section class="branch-form-section">
        <div class="branch-section-heading">
            <span><i class="bi bi-geo-alt-fill"></i></span>
            <div>
                <h3>Branch Address</h3>
                <p>Enter the branch location used in reports and business records.</p>
            </div>
        </div>

        <div class="branch-form-grid three">
            <div class="branch-form-group full">
                <label for="address">Address</label>
                <textarea
                    id="address"
                    name="address"
                    rows="3"
                    placeholder="Enter complete branch address"
                ><?= branch_escape($branch["address"] ?? "") ?></textarea>
            </div>

            <div class="branch-form-group">
                <label for="city">City</label>
                <input
                    type="text"
                    id="city"
                    name="city"
                    maxlength="100"
                    value="<?= branch_escape($branch["city"] ?? "") ?>"
                    placeholder="City"
                >
            </div>

            <div class="branch-form-group">
                <label for="state">State</label>
                <input
                    type="text"
                    id="state"
                    name="state"
                    maxlength="100"
                    value="<?= branch_escape($branch["state"] ?? "") ?>"
                    placeholder="State"
                >
            </div>

            <div class="branch-form-group">
                <label for="pincode">Pincode</label>
                <input
                    type="text"
                    id="pincode"
                    name="pincode"
                    maxlength="20"
                    value="<?= branch_escape($branch["pincode"] ?? "") ?>"
                    placeholder="Pincode"
                >
            </div>
        </div>
    </section>

    <div class="branch-form-actions">
        <a href="index.php" class="branch-secondary-button">
            <i class="bi bi-x-circle"></i>
            Cancel
        </a>

        <button type="submit" class="branch-primary-button">
            <i class="bi bi-check2-circle"></i>
            <?= $isEdit ? "Update Branch" : "Create Branch" ?>
        </button>
    </div>
</form>

<?php if (!$isEdit): ?>
<script>
(function () {
    var businessSelect = document.getElementById("business_id");
    var capacityCard = document.getElementById("branchCapacityCard");
    var capacityTitle = document.getElementById("branchCapacityTitle");
    var capacityText = document.getElementById("branchCapacityText");

    if (!businessSelect || !capacityCard || !capacityTitle || !capacityText) {
        return;
    }

    function updateCapacity() {
        var selectedOption = businessSelect.options[businessSelect.selectedIndex];

        capacityCard.classList.remove("limit-reached");

        if (!selectedOption || !selectedOption.value) {
            capacityTitle.textContent = "Select a business";
            capacityText.textContent = "The available branch capacity will appear here.";
            return;
        }

        var currentCount = parseInt(selectedOption.getAttribute("data-current-count") || "0", 10);
        var maxBranch = parseInt(selectedOption.getAttribute("data-max-branch") || "0", 10);
        var limitReached = maxBranch > 0 && currentCount >= maxBranch;

        if (limitReached) {
            capacityCard.classList.add("limit-reached");
            capacityTitle.textContent = "Branch limit reached";
            capacityText.textContent = currentCount + " of " + maxBranch + " branches are already used.";
            return;
        }

        capacityTitle.textContent = "Branch capacity available";

        if (maxBranch > 0) {
            capacityText.textContent =
                currentCount +
                " of " +
                maxBranch +
                " branches are currently used. " +
                (maxBranch - currentCount) +
                " slot(s) remain.";
        } else {
            capacityText.textContent =
                currentCount +
                " branches currently exist. No branch limit is configured.";
        }
    }

    businessSelect.addEventListener("change", updateCapacity);
    updateCapacity();
})();
</script>
<?php endif; ?>
