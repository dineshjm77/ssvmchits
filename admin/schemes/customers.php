<?php
require_once __DIR__ . '/_bootstrap.php';

scheme_require_permission($pdo, 'schemes.assign_customers');

$pageTitle = 'Add Scheme Customers';
$pageHeading = 'Add Scheme Customers';
$schemeId = max(0, (int)($_GET['id'] ?? 0));

if ($schemeId <= 0) {
    scheme_flash('error', 'Invalid scheme selected.');
    scheme_redirect('index.php');
}

$scheme = scheme_find($pdo, $schemeId);

if (!$scheme) {
    scheme_flash('error', 'Scheme not found in the selected branch.');
    scheme_redirect('index.php');
}

$schemeIsActive = scheme_status_is_active($scheme['status'] ?? null);
$schemeDisplayStatus = scheme_status($scheme['status'] ?? null);
$confirmedCount = scheme_confirmed_customer_count($pdo, $schemeId);
$availableSlots = max(0, (int)$scheme['member_limit'] - $confirmedCount);
$confirmedCustomers = scheme_confirmed_customers($pdo, $schemeId);

$customerColumns = scheme_columns($pdo, 'customers');
$phoneExpression = scheme_customer_phone_expression($pdo, 'c');
$aadharExpression = scheme_customer_aadhar_expression($pdo, 'c');
$deletedCondition = scheme_customer_deleted_condition($pdo, 'c');
$activeCondition = scheme_customer_active_condition($pdo, 'c');
$codeSelect = isset($customerColumns['customer_code']) ? 'c.customer_code' : "''";
$citySelect = isset($customerColumns['city']) ? 'c.city' : "''";
$stateSelect = isset($customerColumns['state']) ? 'c.state' : "''";

$availableCustomers = business_rows(
    $pdo,
    "SELECT
        c.id,
        c.name,
        {$codeSelect} AS customer_code,
        {$phoneExpression} AS phone,
        {$aadharExpression} AS aadhar,
        {$citySelect} AS city,
        {$stateSelect} AS state,
        CASE WHEN b.id IS NULL THEN 0 ELSE 1 END AS is_assigned
     FROM customers c
     LEFT JOIN tbl_scheme_customer_bookings b
        ON b.scheme_id = ?
       AND b.customer_id = c.id
       AND b.business_id = ?
       AND b.branch_id = ?
       AND LOWER(TRIM(CAST(b.booking_status AS CHAR))) = 'confirmed'
     WHERE c.business_id = ?
       AND c.branch_id = ?
       {$deletedCondition}
       {$activeCondition}
     ORDER BY
        CASE WHEN b.id IS NULL THEN 0 ELSE 1 END ASC,
        c.name ASC,
        c.id DESC
     LIMIT 1000",
    [
        $schemeId,
        business_current_id(),
        business_current_branch_id(),
        business_current_id(),
        business_current_branch_id()
    ]
);

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>

    <main class="business-page-content">
        <section class="scheme-page-heading">
            <div>
                <h1>Add Customers to Scheme</h1>
                <p>
                    Search and select active branch customers for
                    <strong><?= scheme_escape($scheme['scheme_name']) ?></strong>.
                </p>
            </div>

            <div class="scheme-heading-actions">
                <a href="view.php?id=<?= $schemeId ?>" class="scheme-btn">
                    <i class="bi bi-eye"></i>
                    View Scheme
                </a>
                <a href="index.php" class="scheme-btn">
                    <i class="bi bi-arrow-left"></i>
                    Scheme List
                </a>
            </div>
        </section>

        <?php if ($schemeFlash): ?>
            <div class="scheme-alert <?= $schemeFlash['type'] === 'success' ? 'success' : 'error' ?>">
                <i class="bi <?= $schemeFlash['type'] === 'success'
                    ? 'bi-check-circle-fill'
                    : 'bi-exclamation-circle-fill' ?>"></i>
                <span><?= scheme_escape($schemeFlash['message']) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$schemeIsActive): ?>
            <div class="scheme-alert error">
                <i class="bi bi-pause-circle-fill"></i>
                <span>
                    This scheme is currently <strong><?= scheme_escape($schemeDisplayStatus) ?></strong>.
                    Activate the scheme from the Scheme List before confirming customers.
                </span>
            </div>
        <?php endif; ?>

        <section class="scheme-customer-capacity-grid">
            <article class="scheme-customer-capacity-card">
                <span><i class="bi bi-people-fill"></i></span>
                <div>
                    <small>Member Limit</small>
                    <strong><?= number_format((int)$scheme['member_limit']) ?></strong>
                </div>
            </article>

            <article class="scheme-customer-capacity-card confirmed">
                <span><i class="bi bi-person-check-fill"></i></span>
                <div>
                    <small>Confirmed Customers</small>
                    <strong><?= number_format($confirmedCount) ?></strong>
                </div>
            </article>

            <article class="scheme-customer-capacity-card <?= $availableSlots > 0 ? 'available' : 'full' ?>">
                <span><i class="bi <?= $availableSlots > 0 ? 'bi-person-plus-fill' : 'bi-lock-fill' ?>"></i></span>
                <div>
                    <small>Available Slots</small>
                    <strong><?= number_format($availableSlots) ?></strong>
                </div>
            </article>
        </section>

        <section class="scheme-customer-layout">
            <article class="scheme-card">
                <div class="scheme-card-header">
                    <div>
                        <h2>Customer Selection</h2>
                        <p>Click the box to show options, then type in the same box to filter.</p>
                    </div>
                </div>

                <?php if ($availableSlots <= 0): ?>
                    <div class="scheme-customer-full-message">
                        <i class="bi bi-lock-fill"></i>
                        <div>
                            <strong>This scheme is full</strong>
                            <span>Remove a confirmed customer before adding another customer.</span>
                        </div>
                    </div>
                <?php elseif (!$schemeIsActive): ?>
                    <div class="scheme-customer-full-message">
                        <i class="bi bi-pause-circle-fill"></i>
                        <div>
                            <strong>Scheme is inactive</strong>
                            <span>Activate this scheme before selecting customers.</span>
                        </div>
                    </div>
                <?php else: ?>
                    <form method="post" action="assign-customers.php" id="schemeCustomerConfirmForm">
                        <input type="hidden" name="csrf_token" value="<?= scheme_escape($schemeCsrfToken) ?>">
                        <input type="hidden" name="scheme_id" value="<?= $schemeId ?>">

                        <div class="scheme-customer-search-panel">
                            <div class="scheme-field">
                                <label for="schemeCustomerSearch">Select Customers</label>

                                <div class="scheme-searchable-select" id="schemeSearchableSelect">
                                    <div class="scheme-searchable-select-input">
                                        <i class="bi bi-search"></i>
                                        <input
                                            type="search"
                                            id="schemeCustomerSearch"
                                            placeholder="Click to show customers or type name, phone, code, Aadhar or city"
                                            autocomplete="off"
                                        >
                                        <span id="schemeCustomerSearchStatus">
                                            <?= number_format(count($availableCustomers)) ?> customer(s)
                                        </span>
                                        <button type="button" id="schemeCustomerDropdownToggle" aria-label="Show customer options">
                                            <i class="bi bi-chevron-down"></i>
                                        </button>
                                    </div>

                                    <div class="scheme-searchable-options" id="schemeCustomerOptions" hidden>
                                        <?php if ($availableCustomers): ?>
                                            <?php foreach ($availableCustomers as $customer): ?>
                                                <?php
                                                $customerId = (int)$customer['id'];
                                                $isAssigned = !empty($customer['is_assigned']);
                                                $location = trim(
                                                    ($customer['city'] ?: '') .
                                                    (($customer['city'] && $customer['state']) ? ', ' : '') .
                                                    ($customer['state'] ?: '')
                                                );
                                                $searchText = strtolower(trim(implode(' ', [
                                                    $customer['name'] ?? '',
                                                    $customer['customer_code'] ?? '',
                                                    $customer['phone'] ?? '',
                                                    $customer['aadhar'] ?? '',
                                                    $customer['city'] ?? '',
                                                    $customer['state'] ?? ''
                                                ])));
                                                $initials = strtoupper(substr(
                                                    preg_replace('/[^A-Za-z0-9]/', '', (string)$customer['name']),
                                                    0,
                                                    2
                                                )) ?: 'CU';
                                                ?>
                                                <button
                                                    type="button"
                                                    class="scheme-searchable-option <?= $isAssigned ? 'assigned' : '' ?>"
                                                    data-customer-id="<?= $customerId ?>"
                                                    data-customer-name="<?= scheme_escape($customer['name']) ?>"
                                                    data-customer-code="<?= scheme_escape($customer['customer_code']) ?>"
                                                    data-customer-phone="<?= scheme_escape($customer['phone']) ?>"
                                                    data-search="<?= scheme_escape($searchText) ?>"
                                                    <?= $isAssigned ? 'disabled' : '' ?>
                                                >
                                                    <span class="scheme-option-avatar"><?= scheme_escape($initials) ?></span>

                                                    <span class="scheme-option-copy">
                                                        <strong><?= scheme_escape($customer['name']) ?></strong>
                                                        <small>
                                                            <?= scheme_escape($customer['customer_code'] ?: 'No code') ?>
                                                            · <?= scheme_escape($customer['phone'] ?: 'No phone') ?>
                                                        </small>
                                                        <em><?= scheme_escape($location ?: 'Location not added') ?></em>
                                                    </span>

                                                    <?php if ($isAssigned): ?>
                                                        <span class="scheme-badge active">
                                                            <i class="bi bi-check-circle-fill"></i>
                                                            Confirmed
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="scheme-option-select-state">
                                                            <i class="bi bi-plus-circle"></i>
                                                            Select
                                                        </span>
                                                    <?php endif; ?>
                                                </button>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="scheme-searchable-empty">
                                                <i class="bi bi-people"></i>
                                                <strong>No active customers available</strong>
                                                <span>Create or activate customers in this branch first.</span>
                                            </div>
                                        <?php endif; ?>

                                        <div class="scheme-searchable-empty" id="schemeCustomerNoMatch" hidden>
                                            <i class="bi bi-search"></i>
                                            <strong>No matching customers</strong>
                                            <span>Try another name, phone, code, Aadhar or city.</span>
                                        </div>
                                    </div>
                                </div>
                                <small>Select up to <?= number_format($availableSlots) ?> available customer(s).</small>
                            </div>

                            <div class="scheme-form-grid two" style="margin-top:16px">
                                <div class="scheme-field">
                                    <label for="booking_date">Booking Date</label>
                                    <input
                                        type="date"
                                        id="booking_date"
                                        name="booking_date"
                                        value="<?= date('Y-m-d') ?>"
                                        required
                                    >
                                </div>

                                <div class="scheme-field">
                                    <label for="booking_notes">Booking Notes</label>
                                    <input
                                        type="text"
                                        id="booking_notes"
                                        name="notes"
                                        maxlength="500"
                                        placeholder="Optional customer booking notes"
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="scheme-selected-customers-wrap">
                            <div class="scheme-selected-customers-head">
                                <div>
                                    <strong>Selected Customers</strong>
                                    <span id="schemeSelectedCount">0 selected</span>
                                </div>
                                <button type="button" id="clearSelectedCustomers" class="scheme-btn">
                                    <i class="bi bi-x-circle"></i>
                                    Clear
                                </button>
                            </div>

                            <div id="schemeSelectedCustomers" class="scheme-selected-customers">
                                <span class="scheme-selected-empty">No customers selected.</span>
                            </div>

                            <div id="schemeSelectedInputs"></div>
                        </div>

                        <div class="scheme-form-actions">
                            <a href="view.php?id=<?= $schemeId ?>" class="scheme-btn">Cancel</a>
                            <button
                                type="submit"
                                class="scheme-btn primary"
                                id="confirmSchemeCustomersButton"
                                disabled
                            >
                                <i class="bi bi-person-check-fill"></i>
                                Confirm Selected Customers
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </article>

            <aside class="scheme-card">
                <div class="scheme-card-header">
                    <div>
                        <h2>Scheme Information</h2>
                        <p>Current plan and booking capacity.</p>
                    </div>
                </div>

                <div class="scheme-side-body">
                    <div class="scheme-customer-scheme-summary">
                        <span class="scheme-profile-icon">
                            <i class="bi <?= $scheme['due_frequency'] === 'Weekly'
                                ? 'bi-calendar-week-fill'
                                : 'bi-calendar3' ?>"></i>
                        </span>
                        <div>
                            <strong><?= scheme_escape($scheme['scheme_name']) ?></strong>
                            <span><?= scheme_escape($scheme['scheme_code']) ?></span>
                        </div>
                    </div>

                    <div class="scheme-metric-list" style="margin-top:14px">
                        <div class="scheme-metric-box">
                            <span>Scheme Amount</span>
                            <strong>₹<?= number_format((float)$scheme['scheme_amount'], 2) ?></strong>
                        </div>
                        <div class="scheme-metric-box">
                            <span>Frequency</span>
                            <strong><?= scheme_escape($scheme['due_frequency']) ?></strong>
                        </div>
                        <div class="scheme-metric-box">
                            <span>Calculation</span>
                            <strong><?= ucfirst(scheme_escape($scheme['scheme_mode'])) ?></strong>
                        </div>
                        <div class="scheme-metric-box">
                            <span>Status</span>
                            <strong><?= scheme_escape($schemeDisplayStatus) ?></strong>
                        </div>
                    </div>
                </div>
            </aside>
        </section>

        <section class="scheme-card" style="margin-top:var(--section-gap,17px)">
            <div class="scheme-card-header">
                <div>
                    <h2>Confirmed Scheme Customers</h2>
                    <p>Customers currently confirmed in this scheme.</p>
                </div>
            </div>

            <div class="scheme-table-wrap">
                <table class="scheme-table">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Location</th>
                        <th>Booking Date</th>
                        <th>Confirmed On</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($confirmedCustomers): ?>
                        <?php foreach ($confirmedCustomers as $index => $customer): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <div class="scheme-customer-name-cell">
                                        <span><?= scheme_escape(strtoupper(substr(
                                            preg_replace('/[^A-Za-z0-9]/', '', $customer['customer_name']),
                                            0,
                                            2
                                        )) ?: 'CU') ?></span>
                                        <div>
                                            <strong><?= scheme_escape($customer['customer_name']) ?></strong>
                                            <small><?= scheme_escape($customer['customer_code'] ?: 'No code') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= scheme_escape($customer['customer_phone'] ?: '—') ?></td>
                                <td><?= scheme_escape(trim(
                                    ($customer['city'] ?: '') .
                                    (($customer['city'] && $customer['state']) ? ', ' : '') .
                                    ($customer['state'] ?: '')
                                ) ?: '—') ?></td>
                                <td><?= $customer['booking_date']
                                    ? scheme_escape(date('d M Y', strtotime($customer['booking_date'])))
                                    : '—' ?></td>
                                <td><?= $customer['confirmed_at']
                                    ? scheme_escape(date('d M Y, h:i A', strtotime($customer['confirmed_at'])))
                                    : '—' ?></td>
                                <td>
                                    <?php if (scheme_can($pdo, 'schemes.remove_customers')): ?>
                                        <form method="post" action="remove-customer.php" onsubmit="return confirm('Remove this customer from the scheme?');">
                                            <input type="hidden" name="csrf_token" value="<?= scheme_escape($schemeCsrfToken) ?>">
                                            <input type="hidden" name="scheme_id" value="<?= $schemeId ?>">
                                            <input type="hidden" name="booking_id" value="<?= (int)$customer['booking_id'] ?>">
                                            <button type="submit" class="scheme-action-button danger" title="Remove Customer">
                                                <i class="bi bi-person-dash-fill"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div class="scheme-empty">
                                    <i class="bi bi-people"></i>
                                    <strong>No confirmed customers</strong>
                                    <span>Use the searchable customer box above to add customers.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/_styles.php'; ?>

    <style>
        .scheme-searchable-select { position: relative; }
        .scheme-searchable-select-input {
            min-height: 46px;
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 0 8px 0 13px;
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--input-radius);
        }
        .scheme-searchable-select-input:focus-within {
            border-color: var(--input-focus);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--input-focus) 11%, transparent);
        }
        .scheme-searchable-select-input > i { color: var(--muted); }
        .scheme-searchable-select-input input {
            min-width: 0;
            flex: 1;
            height: 43px;
            padding: 0;
            color: var(--input-text);
            background: transparent;
            border: 0;
            outline: 0;
            font-size: var(--label-size, 10px);
        }
        .scheme-searchable-select-input > span {
            color: var(--muted);
            white-space: nowrap;
            font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
        }
        .scheme-searchable-select-input button {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            color: var(--secondary);
            background: transparent;
            border: 0;
            border-radius: 8px;
            cursor: pointer;
        }
        .scheme-searchable-options {
            position: absolute;
            z-index: 40;
            top: calc(100% + 7px);
            left: 0;
            right: 0;
            max-height: 370px;
            overflow-y: auto;
            padding: 7px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 11px;
            box-shadow: 0 18px 45px rgba(16,33,61,.18);
        }
        .scheme-searchable-option {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px;
            color: var(--text);
            background: transparent;
            border: 0;
            border-bottom: 1px solid color-mix(in srgb, var(--border) 70%, transparent);
            border-radius: 8px;
            text-align: left;
            cursor: pointer;
        }
        .scheme-searchable-option:last-of-type { border-bottom: 0; }
        .scheme-searchable-option:hover,
        .scheme-searchable-option.selected {
            background: color-mix(in srgb, var(--primary) 7%, var(--card-bg));
        }
        .scheme-searchable-option.assigned { opacity: .62; cursor: not-allowed; }
        .scheme-option-avatar {
            flex: 0 0 38px;
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            color: var(--primary);
            background: color-mix(in srgb, var(--primary) 9%, var(--card-bg));
            border-radius: 50%;
            font-size: 10px;
            font-weight: 800;
        }
        .scheme-option-copy {
            min-width: 0;
            display: flex;
            flex: 1;
            flex-direction: column;
        }
        .scheme-option-copy strong {
            overflow: hidden;
            color: var(--heading);
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: var(--label-size, 10px);
        }
        .scheme-option-copy small,
        .scheme-option-copy em {
            margin-top: 3px;
            overflow: hidden;
            color: var(--muted);
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
            font-style: normal;
        }
        .scheme-option-select-state {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--primary);
            font-size: max(calc(var(--label-size, 10px) - 1px), 9px);
            font-weight: 700;
        }
        .scheme-searchable-empty {
            padding: 26px 14px;
            color: var(--muted);
            text-align: center;
        }
        .scheme-searchable-empty i { display: block; margin-bottom: 7px; font-size: 24px; }
        .scheme-searchable-empty strong { display: block; color: var(--secondary); font-size: var(--label-size, 10px); }
        .scheme-searchable-empty span { display: block; margin-top: 5px; font-size: max(calc(var(--label-size, 10px) - 1px), 9px); }
        .scheme-selected-chip {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 9px 6px 6px;
            color: var(--heading);
            background: color-mix(in srgb, var(--primary) 8%, var(--card-bg));
            border: 1px solid color-mix(in srgb, var(--primary) 22%, var(--border));
            border-radius: 999px;
            cursor: pointer;
            font-size: var(--label-size, 10px);
        }
        .scheme-selected-chip > span {
            width: 26px;
            height: 26px;
            display: grid;
            place-items: center;
            color: #fff;
            background: var(--primary);
            border-radius: 50%;
            font-size: 8px;
            font-weight: 800;
        }
        .scheme-selected-chip strong { font-size: inherit; }
        @media (max-width: 640px) {
            .scheme-searchable-select-input > span { display: none; }
            .scheme-searchable-options { max-height: 310px; }
        }
    </style>

    <?php if ($availableSlots > 0 && $schemeIsActive): ?>
    <script>
    (function () {
        "use strict";

        var availableSlots = <?= $availableSlots ?>;
        var root = document.getElementById("schemeSearchableSelect");
        var searchInput = document.getElementById("schemeCustomerSearch");
        var toggleButton = document.getElementById("schemeCustomerDropdownToggle");
        var optionsPanel = document.getElementById("schemeCustomerOptions");
        var optionButtons = Array.from(optionsPanel.querySelectorAll(".scheme-searchable-option"));
        var noMatch = document.getElementById("schemeCustomerNoMatch");
        var status = document.getElementById("schemeCustomerSearchStatus");
        var selectedWrap = document.getElementById("schemeSelectedCustomers");
        var selectedInputs = document.getElementById("schemeSelectedInputs");
        var selectedCount = document.getElementById("schemeSelectedCount");
        var clearButton = document.getElementById("clearSelectedCustomers");
        var confirmButton = document.getElementById("confirmSchemeCustomersButton");
        var form = document.getElementById("schemeCustomerConfirmForm");
        var selected = new Map();

        function initials(name) {
            var clean = String(name || "").replace(/[^A-Za-z0-9]/g, "");
            return clean.substring(0, 2).toUpperCase() || "CU";
        }

        function openOptions() {
            optionsPanel.hidden = false;
            toggleButton.querySelector("i").className = "bi bi-chevron-up";
        }

        function closeOptions() {
            optionsPanel.hidden = true;
            toggleButton.querySelector("i").className = "bi bi-chevron-down";
        }

        function renderSelected() {
            selectedInputs.innerHTML = "";

            if (selected.size === 0) {
                selectedWrap.innerHTML = '<span class="scheme-selected-empty">No customers selected.</span>';
            } else {
                selectedWrap.innerHTML = "";

                selected.forEach(function (customer) {
                    var chip = document.createElement("button");
                    chip.type = "button";
                    chip.className = "scheme-selected-chip";
                    chip.setAttribute("data-remove-id", customer.id);
                    chip.innerHTML =
                        "<span>" + initials(customer.name) + "</span>" +
                        "<strong></strong>" +
                        '<i class="bi bi-x"></i>';
                    chip.querySelector("strong").textContent = customer.name;
                    selectedWrap.appendChild(chip);

                    var hidden = document.createElement("input");
                    hidden.type = "hidden";
                    hidden.name = "customer_ids[]";
                    hidden.value = customer.id;
                    selectedInputs.appendChild(hidden);
                });
            }

            optionButtons.forEach(function (button) {
                button.classList.toggle(
                    "selected",
                    selected.has(button.getAttribute("data-customer-id"))
                );

                var state = button.querySelector(".scheme-option-select-state");
                if (state) {
                    state.innerHTML = selected.has(button.getAttribute("data-customer-id"))
                        ? '<i class="bi bi-check-circle-fill"></i> Selected'
                        : '<i class="bi bi-plus-circle"></i> Select';
                }
            });

            selectedCount.textContent = selected.size + " selected";
            confirmButton.disabled = selected.size === 0 || selected.size > availableSlots;
        }

        function filterOptions() {
            var query = searchInput.value.trim().toLowerCase();
            var visibleCount = 0;

            optionButtons.forEach(function (button) {
                var matches = query === "" ||
                    String(button.getAttribute("data-search") || "").indexOf(query) !== -1;

                button.hidden = !matches;
                if (matches) {
                    visibleCount += 1;
                }
            });

            noMatch.hidden = visibleCount !== 0;
            status.textContent = visibleCount + " customer(s) shown";
            openOptions();
        }

        searchInput.addEventListener("focus", function () {
            filterOptions();
        });

        searchInput.addEventListener("input", filterOptions);

        toggleButton.addEventListener("click", function () {
            if (optionsPanel.hidden) {
                filterOptions();
                searchInput.focus();
            } else {
                closeOptions();
            }
        });

        optionButtons.forEach(function (button) {
            if (button.disabled) {
                return;
            }

            button.addEventListener("click", function () {
                var id = button.getAttribute("data-customer-id");

                if (selected.has(id)) {
                    selected.delete(id);
                } else {
                    if (selected.size >= availableSlots) {
                        alert("Only " + availableSlots + " available slot(s) remain in this scheme.");
                        return;
                    }

                    selected.set(id, {
                        id: id,
                        name: button.getAttribute("data-customer-name") || "Customer",
                        code: button.getAttribute("data-customer-code") || "",
                        phone: button.getAttribute("data-customer-phone") || ""
                    });
                }

                renderSelected();
                searchInput.value = "";
                filterOptions();
            });
        });

        selectedWrap.addEventListener("click", function (event) {
            var chip = event.target.closest("[data-remove-id]");
            if (!chip) {
                return;
            }

            selected.delete(chip.getAttribute("data-remove-id"));
            renderSelected();
        });

        clearButton.addEventListener("click", function () {
            selected.clear();
            renderSelected();
        });

        document.addEventListener("click", function (event) {
            if (!root.contains(event.target)) {
                closeOptions();
            }
        });

        form.addEventListener("submit", function (event) {
            if (selected.size === 0) {
                event.preventDefault();
                alert("Select at least one customer.");
                return;
            }

            if (selected.size > availableSlots) {
                event.preventDefault();
                alert("Selected customers exceed the available scheme slots.");
                return;
            }

            confirmButton.disabled = true;
            confirmButton.innerHTML = '<span class="scheme-spinner"></span> Confirming...';
        });

        renderSelected();
    })();
    </script>
    <?php endif; ?>

    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
