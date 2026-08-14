<?php
$isEdit = !empty($scheme['id']);
$isWeekly = ($scheme['due_frequency'] ?? 'Monthly') === 'Weekly';
?>
<form method="post" autocomplete="off" id="schemeForm">
    <input
        type="hidden"
        name="csrf_token"
        value="<?= scheme_escape($schemeCsrfToken) ?>"
    >

    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int)$scheme['id'] ?>">
    <?php endif; ?>

    <section class="scheme-form-section">
        <div class="scheme-section-heading">
            <span><i class="bi bi-sliders"></i></span>
            <div>
                <h3>Scheme Setup</h3>
            </div>
        </div>

        <div class="scheme-form-grid two">
            <div class="scheme-field">
                <label for="scheme_mode">
                    Calculation Type <span class="required">*</span>
                </label>
                <select id="scheme_mode" name="scheme_mode" required>
                    <option
                        value="dynamic"
                        <?= ($scheme['scheme_mode'] ?? 'dynamic') === 'dynamic' ? 'selected' : '' ?>
                    >
                        Dynamic Scheme
                    </option>
                    <option
                        value="fixed"
                        <?= ($scheme['scheme_mode'] ?? 'dynamic') === 'fixed' ? 'selected' : '' ?>
                    >
                        Fixed Scheme
                    </option>
                </select>
            </div>

            <div class="scheme-field">
                <label for="due_frequency">
                    Plan Frequency <span class="required">*</span>
                </label>
                <select id="due_frequency" name="due_frequency" required>
                    <option value="Monthly" <?= !$isWeekly ? 'selected' : '' ?>>
                        Monthly Plan
                    </option>
                    <option value="Weekly" <?= $isWeekly ? 'selected' : '' ?>>
                        Weekly Plan
                    </option>
                </select>
            </div>
        </div>
    </section>

    <section class="scheme-form-section">
        <div class="scheme-section-heading">
            <span><i class="bi bi-file-earmark-text-fill"></i></span>
            <div>
                <h3>Basic Scheme Information</h3>
            </div>
        </div>

        <div class="scheme-form-grid three">
            <div class="scheme-field">
                <label for="scheme_name">
                    Scheme Name <span class="required">*</span>
                </label>
                <input
                    type="text"
                    id="scheme_name"
                    name="scheme_name"
                    maxlength="180"
                    value="<?= scheme_escape($scheme['scheme_name']) ?>"
                    placeholder="Example: 10 Lakh × 40 Weeks"
                    required
                >
            </div>

            <div class="scheme-field">
                <label for="scheme_code">Scheme Code</label>
                <input
                    type="text"
                    id="scheme_code"
                    name="scheme_code"
                    maxlength="60"
                    value="<?= scheme_escape($scheme['scheme_code']) ?>"
                    placeholder="Auto generated when blank"
                >
            </div>

            <div class="scheme-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="Active" <?= $scheme['status'] === 'Active' ? 'selected' : '' ?>>
                        Active
                    </option>
                    <option value="Inactive" <?= $scheme['status'] === 'Inactive' ? 'selected' : '' ?>>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="scheme-field">
                <label for="scheme_amount">
                    Scheme Amount <span class="required">*</span>
                </label>
                <input
                    type="number"
                    id="scheme_amount"
                    name="scheme_amount"
                    min="1"
                    step="0.01"
                    value="<?= scheme_escape($scheme['scheme_amount']) ?>"
                    placeholder="Example: 1000000"
                    required
                >
            </div>

            <div class="scheme-field">
                <label for="member_limit">
                    Member Limit <span class="required">*</span>
                </label>
                <input
                    type="number"
                    id="member_limit"
                    name="member_limit"
                    min="1"
                    max="500"
                    value="<?= (int)$scheme['member_limit'] ?>"
                    required
                >
            </div>

            <div class="scheme-field monthly-duration-field">
                <label for="duration_months">
                    Number of Months <span class="required">*</span>
                </label>
                <input
                    type="number"
                    id="duration_months"
                    name="duration_months"
                    min="1"
                    max="240"
                    value="<?= max(1, (int)$scheme['duration_months']) ?>"
                    <?= !$isWeekly ? 'required' : '' ?>
                >
            </div>

            <div class="scheme-field weekly-duration-field">
                <label for="duration_weeks">
                    Number of Weeks <span class="required">*</span>
                </label>
                <input
                    type="number"
                    id="duration_weeks"
                    name="duration_weeks"
                    min="1"
                    max="520"
                    value="<?= max(1, (int)$scheme['duration_weeks']) ?>"
                    <?= $isWeekly ? 'required' : '' ?>
                >
            </div>

            <div class="scheme-field">
                <label for="start_date">
                    Start Date <span class="required">*</span>
                </label>
                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="<?= scheme_escape($scheme['start_date']) ?>"
                    required
                >
            </div>

            <div class="scheme-field">
                <label for="commission_percentage">Commission Percentage</label>
                <input
                    type="number"
                    id="commission_percentage"
                    name="commission_percentage"
                    min="0"
                    max="100"
                    step="0.001"
                    value="<?= scheme_escape($scheme['commission_percentage']) ?>"
                >
            </div>
        </div>
    </section>

    <section class="scheme-form-section">
        <div class="scheme-section-heading">
            <span><i class="bi bi-calculator-fill"></i></span>
            <div>
                <h3>Plan Amount Configuration</h3>
            </div>
        </div>

        <div class="scheme-form-grid four">
            <div class="scheme-field">
                <label for="daily_due_amount">Daily Due Amount</label>
                <input
                    type="number"
                    id="daily_due_amount"
                    name="daily_due_amount"
                    min="0"
                    step="0.01"
                    value="<?= scheme_escape($scheme['daily_due_amount']) ?>"
                    placeholder="Example: 820"
                >
            </div>

            <div class="scheme-field">
                <label for="weekly_due_amount">Weekly Due Amount</label>
                <input
                    type="number"
                    id="weekly_due_amount"
                    name="weekly_due_amount"
                    min="0"
                    step="0.01"
                    value="<?= scheme_escape($scheme['weekly_due_amount']) ?>"
                    placeholder="Example: 5000"
                >
            </div>

            <div class="scheme-field dynamic-only-field">
                <label for="interest_percentage">Interest Percentage</label>
                <input
                    type="number"
                    id="interest_percentage"
                    name="interest_percentage"
                    min="0"
                    max="100"
                    step="0.001"
                    value="<?= scheme_escape($scheme['interest_percentage']) ?>"
                >
            </div>

            <div class="scheme-field dynamic-only-field">
                <label for="after_bidding_amount">After Bidding Amount</label>
                <input
                    type="number"
                    id="after_bidding_amount"
                    name="after_bidding_amount"
                    min="0"
                    step="0.01"
                    value="<?= scheme_escape($scheme['after_bidding_amount']) ?>"
                    placeholder="Optional"
                >
            </div>
        </div>

        <div class="scheme-summary-grid" style="margin-top:16px">
            <div class="scheme-summary-box">
                <span>Scheme Amount</span>
                <strong id="summarySchemeAmount">₹0</strong>
            </div>

            <div class="scheme-summary-box">
                <span>Base Amount Per Member</span>
                <strong id="summaryPerTerm">₹0</strong>
            </div>

            <div class="scheme-summary-box">
                <span>Commission Amount</span>
                <strong id="summaryCommission">₹0</strong>
            </div>

            <div class="scheme-summary-box">
                <span>Plan Duration</span>
                <strong id="summaryDuration">0 Months</strong>
            </div>
        </div>

    </section>

    <section class="scheme-form-section">
        <div class="scheme-section-heading">
            <span><i class="bi bi-calendar3"></i></span>
            <div>
                <h3>Term Schedule</h3>
            </div>
        </div>

        <div class="scheme-term-toolbar">
            <p id="termScheduleHelp">Generate the schedule using the selected start date.</p>

            <button type="button" class="scheme-btn" id="generateTermsButton">
                <i class="bi bi-calendar2-plus-fill"></i>
                Generate Schedule
            </button>
        </div>

        <div class="scheme-term-table-wrap">
            <table class="scheme-term-table">
                <thead>
                <tr>
                    <th style="width:80px">Term No.</th>
                    <th style="width:180px" id="termDateHeader">Month / Date</th>
                    <th>Payable Amount</th>
                    <th class="fixed-only-column">Discount Amount</th>
                    <th class="fixed-only-column">Payout Amount</th>
                </tr>
                </thead>

                <tbody id="schemeTermsBody">
                <?php foreach ($schemeTerms as $term): ?>
                    <tr>
                        <td><?= (int)$term['term_no'] ?></td>
                        <td>
                            <input
                                type="date"
                                name="term_date[]"
                                class="scheme-term-input term-date-input"
                                value="<?= scheme_escape($term['term_date']) ?>"
                                readonly
                            >
                        </td>
                        <td>
                            <input
                                type="number"
                                name="payable_amount[]"
                                class="scheme-term-input payable-input"
                                min="0"
                                step="0.01"
                                value="<?= scheme_escape($term['payable_amount']) ?>"
                                <?= $scheme['scheme_mode'] === 'dynamic' ? 'readonly' : '' ?>
                            >
                        </td>
                        <td class="fixed-only-cell">
                            <input
                                type="number"
                                name="discount_amount[]"
                                class="scheme-term-input discount-input"
                                min="0"
                                step="0.01"
                                value="<?= scheme_escape($term['discount_amount']) ?>"
                            >
                        </td>
                        <td class="fixed-only-cell">
                            <input
                                type="number"
                                name="payout_amount[]"
                                class="scheme-term-input payout-input"
                                min="0"
                                step="0.01"
                                value="<?= scheme_escape($term['payout_amount']) ?>"
                            >
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="scheme-form-section">
        <div class="scheme-section-heading">
            <span><i class="bi bi-card-text"></i></span>
            <div>
                <h3>Notes</h3>
            </div>
        </div>

        <div class="scheme-form-grid">
            <div class="scheme-field full">
                <label for="notes">Scheme Notes</label>
                <textarea
                    id="notes"
                    name="notes"
                    placeholder="Enter plan notes, rules or explanation"
                ><?= scheme_escape($scheme['notes']) ?></textarea>
            </div>
        </div>
    </section>

    <div class="scheme-form-actions">
        <a href="index.php" class="scheme-btn">
            <i class="bi bi-x-circle"></i>
            Cancel
        </a>

        <button type="submit" class="scheme-btn primary" id="schemeSubmitButton">
            <i class="bi bi-check2-circle"></i>
            <?= $isEdit ? 'Update Scheme' : 'Save Scheme' ?>
        </button>
    </div>
</form>

<script>
(function () {
    "use strict";

    var modeSelect = document.getElementById("scheme_mode");
    var frequencyInput = document.getElementById("due_frequency");
    var termsBody = document.getElementById("schemeTermsBody");
    var amountInput = document.getElementById("scheme_amount");
    var membersInput = document.getElementById("member_limit");
    var monthsInput = document.getElementById("duration_months");
    var weeksInput = document.getElementById("duration_weeks");
    var startInput = document.getElementById("start_date");
    var commissionInput = document.getElementById("commission_percentage");
    var generateButton = document.getElementById("generateTermsButton");
    var form = document.getElementById("schemeForm");
    var submitButton = document.getElementById("schemeSubmitButton");
    var termDateHeader = document.getElementById("termDateHeader");
    var scheduleHelp = document.getElementById("termScheduleHelp");

    function numberValue(input) {
        var value = parseFloat(input && input.value ? input.value : "0");
        return isFinite(value) ? value : 0;
    }

    function integerValue(input) {
        var value = parseInt(input && input.value ? input.value : "0", 10);
        return isFinite(value) ? value : 0;
    }

    function formatMoney(value) {
        return new Intl.NumberFormat("en-IN", {
            style: "currency",
            currency: "INR",
            maximumFractionDigits: 2
        }).format(value || 0);
    }

    function pad2(value) {
        return String(value).padStart(2, "0");
    }

    function monthlyDate(value, offset) {
        var parts = String(value || "").split("-");

        if (parts.length !== 3) {
            return "";
        }

        var year = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10) - 1;
        var day = parseInt(parts[2], 10);
        var first = new Date(year, month + offset, 1);
        var lastDay = new Date(
            first.getFullYear(),
            first.getMonth() + 1,
            0
        ).getDate();

        return (
            first.getFullYear() +
            "-" +
            pad2(first.getMonth() + 1) +
            "-" +
            pad2(Math.min(day, lastDay))
        );
    }

    function weeklyDate(value, offset) {
        var parts = String(value || "").split("-");

        if (parts.length !== 3) {
            return "";
        }

        var date = new Date(
            parseInt(parts[0], 10),
            parseInt(parts[1], 10) - 1,
            parseInt(parts[2], 10)
        );

        date.setDate(date.getDate() + (offset * 7));

        return (
            date.getFullYear() +
            "-" +
            pad2(date.getMonth() + 1) +
            "-" +
            pad2(date.getDate())
        );
    }

    function currentMode() {
        return modeSelect.value === "fixed" ? "fixed" : "dynamic";
    }

    function currentFrequency() {
        return frequencyInput.value === "Weekly" ? "Weekly" : "Monthly";
    }

    function currentDuration() {
        return currentFrequency() === "Weekly"
            ? integerValue(weeksInput)
            : integerValue(monthsInput);
    }

    function collectCurrentAmounts() {
        return Array.from(termsBody.querySelectorAll("tr")).map(function (row) {
            return {
                payable: row.querySelector(".payable-input")
                    ? row.querySelector(".payable-input").value
                    : "",
                discount: row.querySelector(".discount-input")
                    ? row.querySelector(".discount-input").value
                    : "",
                payout: row.querySelector(".payout-input")
                    ? row.querySelector(".payout-input").value
                    : ""
            };
        });
    }

    function updateSummary() {
        var amount = numberValue(amountInput);
        var members = integerValue(membersInput);
        var duration = currentDuration();
        var commission = numberValue(commissionInput);
        var weekly = currentFrequency() === "Weekly";
        var unit = weekly ? "Week" : "Month";

        document.getElementById("summarySchemeAmount").textContent =
            formatMoney(amount);
        document.getElementById("summaryPerTerm").textContent =
            formatMoney(members > 0 ? amount / members : 0);
        document.getElementById("summaryCommission").textContent =
            formatMoney(amount * commission / 100);
        document.getElementById("summaryDuration").textContent =
            duration + " " + unit + (duration === 1 ? "" : "s");
    }

    function applyFrequency() {
        var weekly = currentFrequency() === "Weekly";

        document.querySelectorAll(".monthly-duration-field").forEach(function (field) {
            field.style.display = weekly ? "none" : "";
        });

        document.querySelectorAll(".weekly-duration-field").forEach(function (field) {
            field.style.display = weekly ? "" : "none";
        });

        monthsInput.required = !weekly;
        weeksInput.required = weekly;
        termDateHeader.textContent = weekly ? "Week / Date" : "Month / Date";

        scheduleHelp.textContent = weekly
            ? "The first term uses the start date. Each next term is exactly seven days later."
            : "The first term uses the start date. Each next term uses the corresponding date of the next month.";
    }

    function applyMode() {
        var mode = currentMode();

        document.querySelectorAll(".dynamic-only-field").forEach(function (field) {
            field.style.display = mode === "dynamic" ? "" : "none";
        });

        document.querySelectorAll(".fixed-only-column, .fixed-only-cell").forEach(function (cell) {
            cell.style.display = mode === "fixed" ? "" : "none";
        });

        document.querySelectorAll(".payable-input").forEach(function (input) {
            input.readOnly = mode === "dynamic";
        });
    }

    function buildTerms(preserveAmounts) {
        var termCount = currentDuration();
        var startDate = startInput.value;
        var mode = currentMode();
        var frequency = currentFrequency();

        if (termCount <= 0) {
            alert(
                frequency === "Weekly"
                    ? "Enter a valid number of weeks."
                    : "Enter a valid number of months."
            );
            (frequency === "Weekly" ? weeksInput : monthsInput).focus();
            return;
        }

        if (!startDate) {
            alert("Select the scheme start date.");
            startInput.focus();
            return;
        }

        var saved = preserveAmounts ? collectCurrentAmounts() : [];
        var dynamicAmount = integerValue(membersInput) > 0
            ? numberValue(amountInput) / integerValue(membersInput)
            : 0;
        var html = "";

        for (var index = 0; index < termCount; index++) {
            var old = saved[index] || {};
            var termDate = frequency === "Weekly"
                ? weeklyDate(startDate, index)
                : monthlyDate(startDate, index);
            var payable = mode === "dynamic"
                ? dynamicAmount.toFixed(2)
                : (old.payable || "");

            html += "<tr>";
            html += "<td>" + (index + 1) + "</td>";
            html += '<td><input type="date" name="term_date[]" class="scheme-term-input term-date-input" value="' + termDate + '" readonly></td>';
            html += '<td><input type="number" name="payable_amount[]" class="scheme-term-input payable-input" min="0" step="0.01" value="' + payable + '"' + (mode === "dynamic" ? " readonly" : "") + '></td>';
            html += '<td class="fixed-only-cell"><input type="number" name="discount_amount[]" class="scheme-term-input discount-input" min="0" step="0.01" value="' + (old.discount || "") + '"></td>';
            html += '<td class="fixed-only-cell"><input type="number" name="payout_amount[]" class="scheme-term-input payout-input" min="0" step="0.01" value="' + (old.payout || "") + '"></td>';
            html += "</tr>";
        }

        termsBody.innerHTML = html;
        applyMode();
    }

    modeSelect.addEventListener("change", function () {
        applyMode();
        buildTerms(true);
    });

    frequencyInput.addEventListener("change", function () {
        applyFrequency();
        updateSummary();
        buildTerms(true);
    });

    [amountInput, membersInput, monthsInput, weeksInput, commissionInput].forEach(
        function (input) {
            input.addEventListener("input", updateSummary);
        }
    );

    amountInput.addEventListener("change", function () {
        if (currentMode() === "dynamic") {
            buildTerms(true);
        }
    });

    membersInput.addEventListener("change", function () {
        if (currentMode() === "dynamic") {
            buildTerms(true);
        }
    });

    monthsInput.addEventListener("change", function () {
        if (currentFrequency() === "Monthly") {
            buildTerms(true);
        }
    });

    weeksInput.addEventListener("change", function () {
        if (currentFrequency() === "Weekly") {
            buildTerms(true);
        }
    });

    startInput.addEventListener("change", function () {
        buildTerms(true);
    });

    generateButton.addEventListener("click", function () {
        buildTerms(true);
    });

    applyFrequency();
    applyMode();
    updateSummary();

    if (!termsBody.querySelector("tr")) {
        buildTerms(false);
    }

    form.addEventListener("submit", function (event) {
        var expected = currentDuration();
        var actual = termsBody.querySelectorAll("tr").length;

        if (expected <= 0 || actual !== expected) {
            event.preventDefault();
            alert("Generate the complete term schedule before saving.");
            return;
        }

        submitButton.disabled = true;
        submitButton.innerHTML =
            '<span class="scheme-spinner"></span> Processing...';
    });
})();
</script>

<style>
    .scheme-spinner {
        width: 14px;
        height: 14px;
        display: inline-block;
        border: 2px solid rgba(255,255,255,.45);
        border-top-color: #fff;
        border-radius: 50%;
        animation: scheme-spin .75s linear infinite;
    }

    @keyframes scheme-spin {
        to { transform: rotate(360deg); }
    }
</style>
