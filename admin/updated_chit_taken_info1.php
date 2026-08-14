<?php
require_once __DIR__ . '/bidding/_bootstrap.php';

bidding_require_permission($pdo, 'bidding.create');

$pageTitle = 'Create Bidding';
$pageHeading = 'Create Bidding';
$schemeId = bidding_resolve_scheme_id($_GET['key'] ?? $_GET['id'] ?? '');
$scheme = bidding_scheme($pdo, $schemeId);

if (!$scheme) {
    bidding_flash('error', 'Scheme details were not found in the selected branch.');
    bidding_redirect('updated_chit_taken_info.php');
}

$nextTerm = bidding_next_term($pdo, $schemeId);
if (!$nextTerm) {
    bidding_flash('error', 'All available terms already have bidding entries.');
    bidding_redirect('view_scheme_details.php?key=' . $schemeId);
}

$customers = bidding_confirmed_customers($pdo, $schemeId, true);
$history = bidding_history($pdo, $schemeId);
$terms = bidding_terms($pdo, $schemeId);
$schemeMode = strtolower((string)($scheme['scheme_mode'] ?? 'dynamic')) === 'fixed' ? 'fixed' : 'dynamic';
$schemeAmount = (float)($scheme['scheme_amount'] ?? 0);
$memberLimit = max(1, (int)($scheme['member_limit'] ?? 1));
$commissionAmount = (float)($scheme['commission_amount'] ?? 0);
$baseAmount = (float)($scheme['per_term_amount'] ?? 0);
if ($baseAmount <= 0) {
    $baseAmount = $schemeAmount / $memberLimit;
}

if ($schemeMode === 'fixed') {
    /* New project schedule mapping:
       payable_amount  -> No Bidding / Subscriber Share
       discount_amount -> Bidding Paid
       payout_amount   -> Settlement Amount */
    $defaultNoBidding = max(0, (float)($nextTerm['payable_amount'] ?? 0));
    $defaultBiddingPaid = max(0, (float)($nextTerm['discount_amount'] ?? 0));
    $defaultSettlement = max(0, (float)($nextTerm['payout_amount'] ?? 0));

    if ($defaultNoBidding <= 0) {
        $defaultNoBidding = $baseAmount;
    }
    if ($defaultSettlement <= 0) {
        $defaultSettlement = max(0, $schemeAmount - $defaultBiddingPaid);
    }

    $defaultDiscount = max(0, $schemeAmount - $defaultSettlement);
    $defaultTotalDividend = 0;
    $defaultSubscriberDividend = 0;
    $defaultSubscriberShare = $defaultNoBidding;
} else {
    $defaultNoBidding = 0;
    $defaultBiddingPaid = 0;
    $defaultDiscount = max(0, $commissionAmount);
    $defaultTotalDividend = max(0, $defaultDiscount - $commissionAmount);
    $defaultSubscriberDividend = $defaultTotalDividend / $memberLimit;
    $defaultSubscriberShare = ($schemeAmount - $defaultTotalDividend) / $memberLimit;
    $defaultSettlement = max(0, $schemeAmount - $defaultDiscount);
}

$completedCount = count($history);
$totalTerms = count($terms);
$remainingCustomerCount = count($customers);

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content">
        <section class="bidding-page-heading">
            <div>
                <h1>Bidding / Settlement Entry</h1>
                <p><?= bidding_h($scheme['scheme_name']) ?> · <?= ucfirst(bidding_h($schemeMode)) ?> scheme · Term <?= number_format((int)$nextTerm['term_no']) ?></p>
            </div>

            <div class="bidding-actions">
                <span class="bidding-badge <?= bidding_h($schemeMode) ?>">
                    <i class="bi <?= $schemeMode === 'fixed' ? 'bi-calendar-check-fill' : 'bi-hammer' ?>"></i>
                    <?= ucfirst(bidding_h($schemeMode)) ?> Scheme
                </span>
                <a href="updated_chit_taken_info1.php?key=<?= $schemeId ?>" class="bidding-btn success">
                    <i class="bi bi-arrow-clockwise"></i>
                    Reset Form
                </a>
                <a href="view_scheme_details.php?key=<?= $schemeId ?>" class="bidding-btn">
                    <i class="bi bi-arrow-left"></i>
                    Back to Scheme Details
                </a>
            </div>
        </section>

        <section class="bidding-stat-grid">
            <article class="bidding-stat-card">
                <span class="bidding-stat-icon blue"><i class="bi bi-grid-3x3-gap-fill"></i></span>
                <div>
                    <small>Scheme Name</small>
                    <strong><?= bidding_h($scheme['scheme_name']) ?></strong>
                    <em><?= bidding_h($scheme['scheme_code'] ?: 'No code') ?></em>
                </div>
            </article>

            <article class="bidding-stat-card">
                <span class="bidding-stat-icon green"><i class="bi bi-currency-rupee"></i></span>
                <div>
                    <small>Chit Amount</small>
                    <strong>₹<?= bidding_money($schemeAmount) ?></strong>
                    <em><?= number_format($memberLimit) ?> members</em>
                </div>
            </article>

            <article class="bidding-stat-card">
                <span class="bidding-stat-icon orange"><i class="bi bi-wallet2"></i></span>
                <div>
                    <small>Base Subscription</small>
                    <strong>₹<?= bidding_money($baseAmount) ?></strong>
                    <em><?= bidding_h($scheme['due_frequency'] ?? 'Monthly') ?> plan</em>
                </div>
            </article>

            <article class="bidding-stat-card">
                <span class="bidding-stat-icon purple"><i class="bi bi-calendar-check-fill"></i></span>
                <div>
                    <small>Installment</small>
                    <strong><?= number_format((int)$nextTerm['term_no']) ?> / <?= number_format($totalTerms) ?></strong>
                    <em><?= number_format($remainingCustomerCount) ?> customers remaining</em>
                </div>
            </article>
        </section>

        <section class="bidding-card" id="biddingEntryCard">
            <div class="bidding-card-header">
                <div>
                    <h2><?= $schemeMode === 'fixed' ? 'Fixed Scheme Settlement' : 'Dynamic Scheme Bidding' ?></h2>
                    <p>Values are based on the selected scheme schedule and current term.</p>
                </div>
                <span class="bidding-badge <?= bidding_h($schemeMode) ?>">
                    Scheduled: <?= bidding_date($nextTerm['term_date']) ?>
                </span>
            </div>

            <div class="bidding-card-body">
                <?php if (!$customers): ?>
                    <div class="bidding-empty">
                        <i class="bi bi-person-x"></i>
                        <strong>No eligible customers</strong>
                        <span>Confirm customers in this scheme, or every confirmed customer has already completed bidding.</span>
                    </div>
                <?php else: ?>
                    <form id="biddingForm" method="post" action="bidding-save.php" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= bidding_h($biddingCsrfToken) ?>">
                        <input type="hidden" name="scheme_id" value="<?= $schemeId ?>">
                        <input type="hidden" name="term_id" value="<?= (int)$nextTerm['id'] ?>">
                        <input type="hidden" name="term_no" value="<?= (int)$nextTerm['term_no'] ?>">
                        <input type="hidden" name="scheme_mode" value="<?= bidding_h($schemeMode) ?>">
                        <input type="hidden" name="customer_id" id="selectedCustomerId" data-combo-value value="">
                        <input type="hidden" name="commission_amount" id="commission_amount" value="<?= bidding_h($commissionAmount) ?>">
                        <input type="hidden" name="total_dividend" id="total_dividend" value="<?= bidding_h($defaultTotalDividend) ?>">
                        <input type="hidden" name="subscriber_dividend" id="subscriber_dividend" value="<?= bidding_h($defaultSubscriberDividend) ?>">
                        <input type="hidden" name="no_bidding_amount" id="no_bidding_amount" value="<?= bidding_h($defaultNoBidding) ?>">
                        <input type="hidden" name="bidding_paid_amount" id="bidding_paid_amount" value="<?= bidding_h($defaultBiddingPaid) ?>">

                        <div class="bidding-schedule-strip">
                            <div class="bidding-schedule-chip highlight">
                                <small>Term Number</small>
                                <strong><?= number_format((int)$nextTerm['term_no']) ?></strong>
                            </div>
                            <div class="bidding-schedule-chip">
                                <small>Scheduled Date</small>
                                <strong><?= bidding_date($nextTerm['term_date']) ?></strong>
                            </div>
                            <div class="bidding-schedule-chip">
                                <small>Payable Amount</small>
                                <strong>₹<?= bidding_money($nextTerm['payable_amount'] ?? 0) ?></strong>
                            </div>
                            <div class="bidding-schedule-chip">
                                <small>Discount / Bidding Paid</small>
                                <strong>₹<?= bidding_money($nextTerm['discount_amount'] ?? 0) ?></strong>
                            </div>
                            <div class="bidding-schedule-chip">
                                <small>Payout / Settlement</small>
                                <strong>₹<?= bidding_money($nextTerm['payout_amount'] ?? 0) ?></strong>
                            </div>
                        </div>

                        <div class="bidding-form-grid two" style="margin-bottom:14px">
                            <div class="bidding-field">
                                <label for="bidding_date">Bidding / Settlement Date <span>*</span></label>
                                <input type="date" id="bidding_date" name="bidding_date" value="<?= bidding_h($nextTerm['term_date']) ?>" required>
                            </div>

                            <div class="bidding-field">
                                <label for="customerComboInput">Select Customer <span>*</span></label>
                                <div class="bidding-combo" id="customerCombo">
                                    <div class="bidding-combo-control">
                                        <i class="bi bi-search"></i>
                                        <input
                                            type="search"
                                            id="customerComboInput"
                                            data-combo-input
                                            placeholder="Search and select customer name, phone or code"
                                            autocomplete="off"
                                            aria-expanded="false"
                                            aria-controls="customerComboPanel"
                                        >
                                        <button type="button" class="bidding-combo-toggle" data-combo-toggle aria-label="Show customers">
                                            <i class="bi bi-chevron-down"></i>
                                        </button>
                                    </div>

                                    <div class="bidding-combo-panel" id="customerComboPanel" data-combo-panel hidden>
                                        <?php foreach ($customers as $customer): ?>
                                            <?php
                                            $customerSearch = strtolower(
                                                ($customer['customer_name'] ?? '') . ' ' .
                                                ($customer['customer_code'] ?? '') . ' ' .
                                                ($customer['phone'] ?? '') . ' ' .
                                                ($customer['city'] ?? '') . ' ' .
                                                ($customer['state'] ?? '')
                                            );
                                            $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $customer['customer_name']), 0, 2)) ?: 'CU';
                                            ?>
                                            <button
                                                type="button"
                                                class="bidding-combo-option"
                                                data-combo-option
                                                data-value="<?= (int)$customer['customer_id'] ?>"
                                                data-label="<?= bidding_h($customer['customer_name'] . ($customer['phone'] ? ' - ' . $customer['phone'] : '')) ?>"
                                                data-name="<?= bidding_h($customer['customer_name']) ?>"
                                                data-search="<?= bidding_h($customerSearch) ?>"
                                                data-code="<?= bidding_h($customer['customer_code'] ?: 'No code') ?>"
                                                data-phone="<?= bidding_h($customer['phone'] ?: 'No phone') ?>"
                                                data-location="<?= bidding_h(trim(($customer['city'] ?: '') . (($customer['city'] && $customer['state']) ? ', ' : '') . ($customer['state'] ?: '')) ?: 'No location') ?>"
                                                aria-selected="false"
                                            >
                                                <span class="bidding-combo-avatar"><?= bidding_h($initials) ?></span>
                                                <span>
                                                    <strong><?= bidding_h($customer['customer_name']) ?></strong>
                                                    <small>
                                                        <?= bidding_h($customer['customer_code'] ?: 'No code') ?> ·
                                                        <?= bidding_h($customer['phone'] ?: 'No phone') ?> ·
                                                        <?= bidding_h($customer['city'] ?: 'No city') ?>
                                                    </small>
                                                </span>
                                                <span class="bidding-combo-meta">Select</span>
                                            </button>
                                        <?php endforeach; ?>

                                        <div class="bidding-combo-empty" data-combo-empty hidden>No matching customer found.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="bidding-selection-summary" id="customerSelectionSummary" hidden style="margin-top:0;margin-bottom:14px">
                            <div class="bidding-selection-box">
                                <span>Customer Name</span>
                                <strong id="selectedCustomerName">—</strong>
                            </div>
                            <div class="bidding-selection-box">
                                <span>Customer Code</span>
                                <strong id="selectedCustomerCode">—</strong>
                            </div>
                            <div class="bidding-selection-box">
                                <span>Phone Number</span>
                                <strong id="selectedCustomerPhone">—</strong>
                            </div>
                            <div class="bidding-selection-box">
                                <span>Location</span>
                                <strong id="selectedCustomerLocation">—</strong>
                            </div>
                        </div>

                        <div class="bidding-entry-table-wrap">
                            <table class="bidding-entry-table <?= $schemeMode === 'fixed' ? 'fixed-mode' : 'dynamic-mode' ?>">
                                <thead>
                                <?php if ($schemeMode === 'fixed'): ?>
                                    <tr>
                                        <th>Month / Term No</th>
                                        <th>Schedule Date</th>
                                        <th>Payable Amount <small>(No Bidding)</small></th>
                                        <th>Discount Amount <small>(Bidding Paid)</small></th>
                                        <th class="highlight">Payout Amount <small>(Settlement)</small></th>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <th>Amount of Discount</th>
                                        <th>Commission</th>
                                        <th>Total Dividend</th>
                                        <th class="highlight">Settlement Amount</th>
                                        <th class="highlight">Subscriber Share</th>
                                        <th>Subscriber Dividend</th>
                                    </tr>
                                <?php endif; ?>
                                </thead>
                                <tbody>
                                <?php if ($schemeMode === 'fixed'): ?>
                                    <tr>
                                        <td><input type="text" value="<?= (int)$nextTerm['term_no'] ?>" readonly></td>
                                        <td><input type="text" value="<?= bidding_h($nextTerm['term_date']) ?>" readonly></td>
                                        <td><input type="number" value="<?= bidding_h($defaultNoBidding) ?>" step="0.01" readonly></td>
                                        <td><input type="number" value="<?= bidding_h($defaultBiddingPaid) ?>" step="0.01" readonly></td>
                                        <td><input type="number" value="<?= bidding_h($defaultSettlement) ?>" step="0.01" readonly></td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td><input type="number" name="discount_amount" id="discount_amount" value="<?= bidding_h($defaultDiscount) ?>" step="0.01" min="0" max="<?= bidding_h($schemeAmount) ?>" required></td>
                                        <td><input type="number" value="<?= bidding_h($commissionAmount) ?>" step="0.01" readonly></td>
                                        <td><input type="number" id="total_dividend_view" value="<?= bidding_h($defaultTotalDividend) ?>" step="0.01" readonly></td>
                                        <td><input type="number" name="settlement_amount" id="settlement_amount" value="<?= bidding_h($defaultSettlement) ?>" step="0.01" readonly></td>
                                        <td><input type="number" name="subscriber_share" id="subscriber_share" value="<?= bidding_h($defaultSubscriberShare) ?>" step="0.01" readonly></td>
                                        <td><input type="number" id="subscriber_dividend_view" value="<?= bidding_h($defaultSubscriberDividend) ?>" step="0.01" readonly></td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($schemeMode === 'fixed'): ?>
                            <!-- Fixed scheme values always come from chit_scheme_terms.
                                 These hidden fields keep the existing bidding-save.php payload compatible. -->
                            <input type="hidden" name="payable_amount" id="payable_amount" value="<?= bidding_h($defaultNoBidding) ?>">
                            <input type="hidden" name="discount_amount" id="discount_amount" value="<?= bidding_h($defaultBiddingPaid) ?>">
                            <input type="hidden" name="payout_amount" id="payout_amount" value="<?= bidding_h($defaultSettlement) ?>">
                            <input type="hidden" name="settlement_amount" id="settlement_amount" value="<?= bidding_h($defaultSettlement) ?>">
                            <input type="hidden" name="subscriber_share" id="subscriber_share" value="<?= bidding_h($defaultSubscriberShare) ?>">
                        <?php endif; ?>

                        <div class="bidding-form-grid" style="margin-top:14px">
                            <div class="bidding-field full">
                                <label for="notes">Bidding / Settlement Notes</label>
                                <textarea id="notes" name="notes" maxlength="1000" placeholder="Optional customer, auction, settlement or follow-up notes..."></textarea>
                            </div>
                        </div>

                        <div class="bidding-checkbox-row">
                            <label><input type="checkbox" name="send_sms" id="send_sms" value="1"> Send SMS</label>
                            <label><input type="checkbox" name="send_whatsapp" id="send_whatsapp" value="1" checked> Send WhatsApp</label>
                            <button type="submit" class="bidding-btn success" id="saveBiddingButton">
                                <i class="bi bi-check2-circle"></i>
                                Save Bidding Details
                            </button>
                        </div>

                        <div class="bidding-note">
                            <i class="bi bi-info-circle-fill"></i>
                            <span>
                                The bidding record is saved first. Selected SMS and WhatsApp messages are added to the notification queue. After the template and API are configured, the same queue can send messages automatically.
                            </span>
                        </div>
                    </form>

                    <div class="bidding-loading" id="biddingLoading">
                        <span class="bidding-spinner"></span>
                        Saving bidding and preparing the notification queue...
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($history): ?>
            <section class="bidding-card">
                <div class="bidding-card-header">
                    <div>
                        <h2>Recent Completed Bidding</h2>
                        <p>Latest entries in this scheme.</p>
                    </div>
                    <a href="view_scheme_details.php?key=<?= $schemeId ?>" class="bidding-btn compact">View Full History</a>
                </div>
                <div class="bidding-table-wrap">
                    <table class="bidding-table">
                        <thead>
                        <tr>
                            <th>Term</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Settlement Amount</th>
                            <th>Notification</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach (array_slice(array_reverse($history), 0, 5) as $row): ?>
                            <tr>
                                <td><?= number_format((int)$row['term_no']) ?></td>
                                <td><strong><?= bidding_h($row['customer_name']) ?></strong><small><?= bidding_h($row['phone'] ?: $row['customer_code'] ?: 'No details') ?></small></td>
                                <td><?= bidding_date($row['bidding_date']) ?></td>
                                <td><strong>₹<?= bidding_money($row['settlement_amount']) ?></strong></td>
                                <td><span class="bidding-badge pending"><?= bidding_h($row['notification_status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/bidding/_styles.php'; ?>
    <style>
        /* Page-local customer dropdown fix. This page no longer depends on bidding-ui.js. */
        #biddingEntryCard,
        #biddingEntryCard .bidding-card-body,
        #biddingEntryCard .bidding-form-grid {
            overflow: visible !important;
        }
        #customerCombo {
            position: relative !important;
            z-index: 5000 !important;
        }
        #customerCombo.open {
            z-index: 9999 !important;
        }
        #customerComboPanel {
            position: absolute !important;
            top: calc(100% + 6px) !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 10000 !important;
            max-height: 300px !important;
            overflow-y: auto !important;
            background: var(--card-bg, #fff) !important;
            border: 1px solid var(--input-border, #d0d5dd) !important;
            border-radius: 10px !important;
            box-shadow: 0 16px 35px rgba(16, 24, 40, .18) !important;
        }
        #customerComboPanel[hidden] {
            display: none !important;
        }
        #customerCombo.open #customerComboPanel {
            display: block !important;
        }
        .bidding-entry-table.fixed-mode {
            min-width: 720px !important;
        }
        .bidding-entry-table th small {
            display: block;
            margin-top: 3px;
            font-size: 9px;
            font-weight: 600;
            opacity: .78;
        }
    </style>

    <?php if ($customers): ?>
    <script>
    (function () {
        'use strict';

        var comboRoot = document.getElementById('customerCombo');
        var selectionSummary = document.getElementById('customerSelectionSummary');
        var form = document.getElementById('biddingForm');
        var loading = document.getElementById('biddingLoading');
        var card = document.getElementById('biddingEntryCard');
        var saveButton = document.getElementById('saveBiddingButton');
        var mode = <?= json_encode($schemeMode) ?>;
        var schemeAmount = <?= json_encode($schemeAmount) ?>;
        var memberLimit = <?= json_encode($memberLimit) ?>;
        var commission = <?= json_encode($commissionAmount) ?>;
        var discountInput = document.getElementById('discount_amount');
        var settlementInput = document.getElementById('settlement_amount');
        var shareInput = document.getElementById('subscriber_share');
        var totalDividendInput = document.getElementById('total_dividend');
        var subscriberDividendInput = document.getElementById('subscriber_dividend');
        var totalDividendView = document.getElementById('total_dividend_view');
        var subscriberDividendView = document.getElementById('subscriber_dividend_view');

        /*
         * Self-contained customer dropdown.
         * This fixes the deployed page even when bidding/bidding-ui.js is missing,
         * cached, or an older copy is present on the server.
         */
        var comboInput = document.getElementById('customerComboInput');
        var comboPanel = document.getElementById('customerComboPanel');
        var comboToggle = comboRoot ? comboRoot.querySelector('[data-combo-toggle]') : null;
        var comboEmpty = comboRoot ? comboRoot.querySelector('[data-combo-empty]') : null;
        var comboOptions = comboRoot
            ? Array.prototype.slice.call(comboRoot.querySelectorAll('[data-combo-option]'))
            : [];
        var selectedCustomerId = document.getElementById('selectedCustomerId');

        function customerComboOpen() {
            if (!comboRoot || !comboPanel) return;
            comboPanel.hidden = false;
            comboRoot.classList.add('open');
            comboInput.setAttribute('aria-expanded', 'true');
        }

        function customerComboClose() {
            if (!comboRoot || !comboPanel) return;
            comboPanel.hidden = true;
            comboRoot.classList.remove('open');
            comboInput.setAttribute('aria-expanded', 'false');
        }

        function customerComboFilter() {
            var term = String(comboInput.value || '').trim().toLowerCase();
            var visibleCount = 0;

            comboOptions.forEach(function (option) {
                var searchText = String(option.getAttribute('data-search') || option.textContent || '').toLowerCase();
                var matched = term === '' || searchText.indexOf(term) !== -1;
                option.hidden = !matched;
                option.style.display = matched ? '' : 'none';
                if (matched) visibleCount++;
            });

            if (comboEmpty) {
                comboEmpty.hidden = visibleCount > 0;
            }

            customerComboOpen();
        }

        function customerComboSelect(option) {
            if (!option) return;

            comboOptions.forEach(function (item) {
                var active = item === option;
                item.classList.toggle('selected', active);
                item.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            selectedCustomerId.value = option.getAttribute('data-value') || '';
            comboInput.value = option.getAttribute('data-label') || '';
            comboInput.setAttribute('data-selected-label', comboInput.value);

            selectionSummary.hidden = selectedCustomerId.value === '';
            document.getElementById('selectedCustomerName').textContent = option.getAttribute('data-name') || '—';
            document.getElementById('selectedCustomerCode').textContent = option.getAttribute('data-code') || '—';
            document.getElementById('selectedCustomerPhone').textContent = option.getAttribute('data-phone') || '—';
            document.getElementById('selectedCustomerLocation').textContent = option.getAttribute('data-location') || '—';

            customerComboClose();
        }

        comboOptions.forEach(function (option) {
            option.addEventListener('click', function (event) {
                event.preventDefault();
                customerComboSelect(option);
            });
        });

        if (comboInput) {
            comboInput.addEventListener('focus', customerComboFilter);
            comboInput.addEventListener('click', customerComboFilter);
            comboInput.addEventListener('input', function () {
                var selectedLabel = comboInput.getAttribute('data-selected-label') || '';
                if (selectedLabel !== '' && comboInput.value !== selectedLabel) {
                    selectedCustomerId.value = '';
                    selectionSummary.hidden = true;
                    comboInput.removeAttribute('data-selected-label');
                    comboOptions.forEach(function (item) {
                        item.classList.remove('selected');
                        item.setAttribute('aria-selected', 'false');
                    });
                }
                customerComboFilter();
            });

            comboInput.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    customerComboClose();
                }
                if (event.key === 'Enter') {
                    var firstVisible = comboOptions.find(function (option) {
                        return option.style.display !== 'none' && !option.hidden;
                    });
                    if (firstVisible && !comboPanel.hidden) {
                        event.preventDefault();
                        customerComboSelect(firstVisible);
                    }
                }
            });
        }

        if (comboToggle) {
            comboToggle.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                if (comboPanel.hidden) {
                    customerComboFilter();
                    comboInput.focus();
                } else {
                    customerComboClose();
                }
            });
        }

        document.addEventListener('click', function (event) {
            if (comboRoot && !comboRoot.contains(event.target)) {
                customerComboClose();
            }
        });

        function calculateDynamic() {
            if (mode !== 'dynamic') {
                return;
            }

            var discount = parseFloat(discountInput.value || '0') || 0;
            discount = Math.max(0, Math.min(schemeAmount, discount));
            var totalDividend = Math.max(0, discount - commission);
            var settlement = Math.max(0, schemeAmount - discount);
            var share = memberLimit > 0 ? (schemeAmount - totalDividend) / memberLimit : 0;
            var subscriberDividend = memberLimit > 0 ? totalDividend / memberLimit : 0;

            totalDividendInput.value = totalDividend.toFixed(2);
            subscriberDividendInput.value = subscriberDividend.toFixed(2);
            settlementInput.value = settlement.toFixed(2);
            shareInput.value = share.toFixed(2);
            totalDividendView.value = totalDividend.toFixed(2);
            subscriberDividendView.value = subscriberDividend.toFixed(2);
        }

        if (mode === 'dynamic') {
            discountInput.addEventListener('input', calculateDynamic);
            calculateDynamic();
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            if (!document.getElementById('selectedCustomerId').value) {
                alert('Select a customer from the search input.');
                document.getElementById('customerComboInput').focus();
                return;
            }

            if (!document.getElementById('bidding_date').value) {
                alert('Select the bidding or settlement date.');
                return;
            }

            saveButton.disabled = true;
            loading.style.display = 'block';
            card.style.opacity = '0.72';

            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {'Accept': 'application/json'}
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        if (!response.ok) {
                            throw new Error(data.message || 'Unable to save bidding.');
                        }
                        return data;
                    });
                })
                .then(function (data) {
                    alert(data.message || 'Bidding saved successfully.');
                    window.location.href = data.redirect || ('view_scheme_details.php?key=' + <?= json_encode($schemeId) ?>);
                })
                .catch(function (error) {
                    alert(error.message);
                    saveButton.disabled = false;
                    loading.style.display = 'none';
                    card.style.opacity = '1';
                });
        });
    })();
    </script>
    <?php endif; ?>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
