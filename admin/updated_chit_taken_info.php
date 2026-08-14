<?php
require_once __DIR__ . '/bidding/_bootstrap.php';

bidding_require_permission($pdo, 'bidding.view');

$pageTitle = 'Bidding';
$pageHeading = 'Bidding';
$errorMessage = '';
$schemes = [];

try {
    if (!bidding_table_exists($pdo, 'chit_schemes')) {
        throw new RuntimeException('The chit_schemes table is missing. Create the Scheme module first.');
    }

    $columns = bidding_columns($pdo, 'chit_schemes');
    $where = [
        's.business_id = ?',
        's.branch_id = ?',
    ];
    $params = [bidding_business_id(), bidding_branch_id()];

    if (isset($columns['deleted_at'])) {
        $where[] = 's.deleted_at IS NULL';
    }
    if (isset($columns['status'])) {
        $where[] = bidding_active_sql('s.status');
    }

    $termsCount = bidding_table_exists($pdo, 'chit_scheme_terms')
        ? '(SELECT COUNT(*) FROM chit_scheme_terms t WHERE t.business_id=s.business_id AND t.branch_id=s.branch_id AND t.scheme_id=s.id)'
        : '0';

    $completedCount = '(SELECT COUNT(*) FROM scheme_biddings b WHERE b.business_id=s.business_id AND b.branch_id=s.branch_id AND b.scheme_id=s.id AND b.deleted_at IS NULL)';

    $confirmedCount = bidding_table_exists($pdo, 'tbl_scheme_customer_bookings')
        ? "(SELECT COUNT(*) FROM tbl_scheme_customer_bookings cb WHERE cb.business_id=s.business_id AND cb.branch_id=s.branch_id AND cb.scheme_id=s.id AND LOWER(TRIM(CAST(cb.booking_status AS CHAR)))='confirmed' AND cb.deleted_at IS NULL)"
        : '0';

    $statement = $pdo->prepare("\n        SELECT\n            s.id, s.scheme_code, s.scheme_name, s.scheme_mode, s.scheme_amount,\n            s.member_limit, s.duration_months, s.duration_weeks, s.due_frequency,\n            s.start_date, s.end_date, s.status, s.commission_amount, s.per_term_amount,\n            {$termsCount} AS total_terms,\n            {$completedCount} AS completed_terms,\n            {$confirmedCount} AS confirmed_customers\n        FROM chit_schemes s\n        WHERE " . implode(' AND ', $where) . "\n        ORDER BY s.id DESC\n    ");
    $statement->execute($params);
    $schemes = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    $errorMessage = $exception->getMessage();
}

$totalSchemes = count($schemes);
$totalTerms = 0;
$completedTerms = 0;
$pendingTerms = 0;
$totalCustomers = 0;

foreach ($schemes as $schemeRow) {
    $totalTerms += (int)$schemeRow['total_terms'];
    $completedTerms += (int)$schemeRow['completed_terms'];
    $pendingTerms += max(0, (int)$schemeRow['total_terms'] - (int)$schemeRow['completed_terms']);
    $totalCustomers += (int)$schemeRow['confirmed_customers'];
}

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content">
        <section class="bidding-page-heading">
            <div>
                <h1>Bidding Management</h1>
                <p>Select an active scheme, review its schedule and create the next bidding or fixed settlement entry.</p>
            </div>

            <div class="bidding-actions">
                <a href="schemes/" class="bidding-btn">
                    <i class="bi bi-grid-3x3-gap-fill"></i>
                    Back to Scheme List
                </a>
            </div>
        </section>

        <?php if ($biddingFlash): ?>
            <div class="bidding-alert <?= $biddingFlash['type'] === 'success' ? 'success' : 'error' ?>">
                <i class="bi <?= $biddingFlash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>"></i>
                <span><?= bidding_h($biddingFlash['message']) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="bidding-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span><?= bidding_h($errorMessage) ?></span>
            </div>
        <?php endif; ?>

        <section class="bidding-stat-grid">
            <article class="bidding-stat-card">
                <span class="bidding-stat-icon blue"><i class="bi bi-grid-3x3-gap-fill"></i></span>
                <div>
                    <small>Active Schemes</small>
                    <strong><?= number_format($totalSchemes) ?></strong>
                    <em>Available for bidding</em>
                </div>
            </article>

            <article class="bidding-stat-card">
                <span class="bidding-stat-icon purple"><i class="bi bi-calendar3"></i></span>
                <div>
                    <small>Total Terms</small>
                    <strong><?= number_format($totalTerms) ?></strong>
                    <em>Monthly and weekly schedule</em>
                </div>
            </article>

            <article class="bidding-stat-card">
                <span class="bidding-stat-icon green"><i class="bi bi-check-circle-fill"></i></span>
                <div>
                    <small>Completed Bidding</small>
                    <strong><?= number_format($completedTerms) ?></strong>
                    <em>Saved bidding entries</em>
                </div>
            </article>

            <article class="bidding-stat-card">
                <span class="bidding-stat-icon orange"><i class="bi bi-hourglass-split"></i></span>
                <div>
                    <small>Pending Terms</small>
                    <strong><?= number_format($pendingTerms) ?></strong>
                    <em><?= number_format($totalCustomers) ?> confirmed customers</em>
                </div>
            </article>
        </section>

        <section class="bidding-card">
            <div class="bidding-card-header">
                <div>
                    <h2>Select Scheme</h2>
                    <p>Search and select from the same input box. Only active schemes from the selected branch are shown.</p>
                </div>
                <span class="bidding-badge dynamic"><i class="bi bi-search"></i> Live Search</span>
            </div>

            <div class="bidding-card-body">
                <form method="get" action="view_scheme_details.php" id="schemeSelectForm" autocomplete="off">
                    <div class="bidding-split-grid">
                        <div>
                            <div class="bidding-field">
                                <label for="schemeComboInput">Select Scheme <span>*</span></label>
                                <div class="bidding-combo" id="schemeCombo">
                                    <input type="hidden" name="key" id="selectedSchemeId" data-combo-value value="">

                                    <div class="bidding-combo-control">
                                        <i class="bi bi-search"></i>
                                        <input
                                            type="search"
                                            id="schemeComboInput"
                                            data-combo-input
                                            placeholder="Search scheme name, code, amount or frequency"
                                            autocomplete="off"
                                            aria-expanded="false"
                                            aria-controls="schemeComboPanel"
                                        >
                                        <button type="button" class="bidding-combo-toggle" data-combo-toggle aria-label="Show schemes">
                                            <i class="bi bi-chevron-down"></i>
                                        </button>
                                    </div>

                                    <div class="bidding-combo-panel" id="schemeComboPanel" data-combo-panel hidden>
                                        <?php foreach ($schemes as $schemeRow): ?>
                                            <?php
                                            $termCount = (int)$schemeRow['total_terms'];
                                            $completed = (int)$schemeRow['completed_terms'];
                                            $pending = max(0, $termCount - $completed);
                                            $searchText = strtolower(
                                                ($schemeRow['scheme_name'] ?? '') . ' ' .
                                                ($schemeRow['scheme_code'] ?? '') . ' ' .
                                                ($schemeRow['scheme_amount'] ?? '') . ' ' .
                                                ($schemeRow['due_frequency'] ?? '') . ' ' .
                                                ($schemeRow['scheme_mode'] ?? '')
                                            );
                                            ?>
                                            <button
                                                type="button"
                                                class="bidding-combo-option"
                                                data-combo-option
                                                data-value="<?= (int)$schemeRow['id'] ?>"
                                                data-label="<?= bidding_h($schemeRow['scheme_name']) ?>"
                                                data-search="<?= bidding_h($searchText) ?>"
                                                data-code="<?= bidding_h($schemeRow['scheme_code'] ?: 'No code') ?>"
                                                data-amount="<?= bidding_h($schemeRow['scheme_amount']) ?>"
                                                data-frequency="<?= bidding_h($schemeRow['due_frequency'] ?: 'Monthly') ?>"
                                                data-mode="<?= bidding_h($schemeRow['scheme_mode'] ?: 'dynamic') ?>"
                                                data-members="<?= (int)$schemeRow['member_limit'] ?>"
                                                data-confirmed="<?= (int)$schemeRow['confirmed_customers'] ?>"
                                                data-completed="<?= $completed ?>"
                                                data-total="<?= $termCount ?>"
                                                data-pending="<?= $pending ?>"
                                                aria-selected="false"
                                            >
                                                <span class="bidding-combo-avatar">
                                                    <i class="bi <?= ($schemeRow['due_frequency'] ?? 'Monthly') === 'Weekly' ? 'bi-calendar-week-fill' : 'bi-calendar3' ?>"></i>
                                                </span>
                                                <span>
                                                    <strong><?= bidding_h($schemeRow['scheme_name']) ?></strong>
                                                    <small>
                                                        <?= bidding_h($schemeRow['scheme_code'] ?: 'No code') ?> ·
                                                        ₹<?= bidding_money($schemeRow['scheme_amount']) ?> ·
                                                        <?= bidding_h($schemeRow['due_frequency'] ?: 'Monthly') ?> ·
                                                        <?= ucfirst(bidding_h($schemeRow['scheme_mode'] ?: 'dynamic')) ?>
                                                    </small>
                                                </span>
                                                <span class="bidding-combo-meta">
                                                    <?= number_format($completed) ?>/<?= number_format($termCount) ?> done<br>
                                                    <?= number_format($pending) ?> pending
                                                </span>
                                            </button>
                                        <?php endforeach; ?>

                                        <div class="bidding-combo-empty" data-combo-empty <?= $schemes ? 'hidden' : '' ?>>
                                            No active schemes found.
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bidding-selection-summary" id="schemeSelectionSummary" hidden>
                                <div class="bidding-selection-box">
                                    <span>Scheme Code</span>
                                    <strong id="selectedSchemeCode">—</strong>
                                </div>
                                <div class="bidding-selection-box">
                                    <span>Scheme Amount</span>
                                    <strong id="selectedSchemeAmount">—</strong>
                                </div>
                                <div class="bidding-selection-box">
                                    <span>Customers</span>
                                    <strong id="selectedSchemeCustomers">—</strong>
                                </div>
                                <div class="bidding-selection-box">
                                    <span>Bidding Progress</span>
                                    <strong id="selectedSchemeProgress">—</strong>
                                </div>
                            </div>

                            <div class="bidding-actions" style="justify-content:flex-end;margin-top:15px">
                                <button type="submit" class="bidding-btn primary" id="openSchemeButton" disabled>
                                    <i class="bi bi-arrow-right-circle-fill"></i>
                                    Get Scheme Details
                                </button>
                            </div>
                        </div>

                        <aside class="bidding-side-list">
                            <div class="bidding-side-item">
                                <span>Workflow</span>
                                <strong>Select Scheme</strong>
                            </div>
                            <div class="bidding-side-item">
                                <span>Next Step</span>
                                <strong>View Customers &amp; Schedule</strong>
                            </div>
                            <div class="bidding-side-item">
                                <span>Final Step</span>
                                <strong>Create Bidding / Settlement</strong>
                            </div>
                            <div class="bidding-note" style="margin-top:0">
                                <i class="bi bi-info-circle-fill"></i>
                                <span>Fixed schemes load values directly from the term schedule. Dynamic schemes calculate settlement and subscriber values from the entered discount.</span>
                            </div>
                        </aside>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/bidding/_styles.php'; ?>
    <script src="bidding/bidding-ui.js"></script>
    <script>
    (function () {
        'use strict';

        var comboRoot = document.getElementById('schemeCombo');
        var form = document.getElementById('schemeSelectForm');
        var button = document.getElementById('openSchemeButton');
        var summary = document.getElementById('schemeSelectionSummary');

        if (window.BiddingUI && comboRoot) {
            BiddingUI.initCombo(comboRoot);
        }

        comboRoot.addEventListener('combo:change', function (event) {
            var option = event.detail.option;
            var selected = event.detail.value !== '';
            button.disabled = !selected;
            summary.hidden = !selected;

            if (!selected || !option) {
                return;
            }

            var amount = Number(option.getAttribute('data-amount') || 0).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

            document.getElementById('selectedSchemeCode').textContent = option.getAttribute('data-code') || '—';
            document.getElementById('selectedSchemeAmount').textContent = '₹' + amount;
            document.getElementById('selectedSchemeCustomers').textContent =
                (option.getAttribute('data-confirmed') || '0') + '/' + (option.getAttribute('data-members') || '0') + ' confirmed';
            document.getElementById('selectedSchemeProgress').textContent =
                (option.getAttribute('data-completed') || '0') + '/' + (option.getAttribute('data-total') || '0') + ' completed';
        });

        form.addEventListener('submit', function (event) {
            if (!document.getElementById('selectedSchemeId').value) {
                event.preventDefault();
                alert('Select a scheme first.');
            }
        });
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
