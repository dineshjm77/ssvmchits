<?php
require_once __DIR__ . '/bidding/_bootstrap.php';

bidding_require_permission($pdo, 'bidding.view');

$pageTitle = 'View Scheme Bidding';
$pageHeading = 'View Scheme Bidding';
$schemeId = bidding_resolve_scheme_id($_GET['key'] ?? $_GET['id'] ?? '');
$scheme = bidding_scheme($pdo, $schemeId);

if (!$scheme) {
    bidding_flash('error', 'Scheme details were not found in the selected branch.');
    bidding_redirect('updated_chit_taken_info.php');
}

$terms = bidding_terms($pdo, $schemeId);
$history = bidding_history($pdo, $schemeId);
$customers = bidding_confirmed_customers($pdo, $schemeId, false);
$nextTerm = bidding_next_term($pdo, $schemeId);
$completedCount = count($history);
$totalTerms = count($terms);
$pendingTerms = max(0, $totalTerms - $completedCount);
$customerCount = count($customers);
$schemeMode = strtolower((string)($scheme['scheme_mode'] ?? 'dynamic')) === 'fixed' ? 'fixed' : 'dynamic';

$winnerByCustomer = [];
foreach ($history as $historyRow) {
    $winnerByCustomer[(int)$historyRow['customer_id']] = $historyRow;
}

$notificationCount = 0;
try {
    $statement = $pdo->prepare("\n        SELECT COUNT(*)\n        FROM scheme_bidding_notifications\n        WHERE business_id = ?\n          AND branch_id = ?\n          AND scheme_id = ?\n    ");
    $statement->execute([bidding_business_id(), bidding_branch_id(), $schemeId]);
    $notificationCount = (int)$statement->fetchColumn();
} catch (Throwable $exception) {
    $notificationCount = 0;
}

include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content">
        <section class="bidding-page-heading">
            <div>
                <h1>View Scheme Bidding</h1>
                <p><?= bidding_h($scheme['scheme_name']) ?> · <?= bidding_h($scheme['scheme_code'] ?: 'No code') ?></p>
            </div>

            <div class="bidding-actions">
                <?php if ($nextTerm && bidding_can($pdo, 'bidding.create')): ?>
                    <a href="updated_chit_taken_info1.php?key=<?= $schemeId ?>" class="bidding-btn primary">
                        <i class="bi bi-hammer"></i>
                        Bidding / Settlement
                    </a>
                <?php endif; ?>

                <a href="updated_chit_taken_info.php" class="bidding-btn">
                    <i class="bi bi-arrow-left"></i>
                    Back to Bidding List
                </a>
            </div>
        </section>

        <?php if ($biddingFlash): ?>
            <div class="bidding-alert <?= $biddingFlash['type'] === 'success' ? 'success' : 'error' ?>">
                <i class="bi <?= $biddingFlash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>"></i>
                <span><?= bidding_h($biddingFlash['message']) ?></span>
            </div>
        <?php endif; ?>

        <section class="bidding-stat-grid">
            <article class="bidding-stat-card">
                <span class="bidding-stat-icon blue"><i class="bi bi-currency-rupee"></i></span>
                <div>
                    <small>Scheme Amount</small>
                    <strong>₹<?= bidding_money($scheme['scheme_amount'] ?? 0) ?></strong>
                    <em><?= ucfirst(bidding_h($schemeMode)) ?> scheme</em>
                </div>
            </article>

            <article class="bidding-stat-card">
                <span class="bidding-stat-icon purple"><i class="bi bi-people-fill"></i></span>
                <div>
                    <small>Confirmed Customers</small>
                    <strong><?= number_format($customerCount) ?>/<?= number_format((int)($scheme['member_limit'] ?? 0)) ?></strong>
                    <em>Eligible scheme members</em>
                </div>
            </article>

            <article class="bidding-stat-card">
                <span class="bidding-stat-icon green"><i class="bi bi-check-circle-fill"></i></span>
                <div>
                    <small>Completed Bidding</small>
                    <strong><?= number_format($completedCount) ?></strong>
                    <em>Saved bidding entries</em>
                </div>
            </article>

            <article class="bidding-stat-card">
                <span class="bidding-stat-icon orange"><i class="bi bi-hourglass-split"></i></span>
                <div>
                    <small>Pending Terms</small>
                    <strong><?= number_format($pendingTerms) ?></strong>
                    <em><?= number_format($notificationCount) ?> queued messages</em>
                </div>
            </article>
        </section>

        <section class="bidding-card">
            <div class="bidding-card-header">
                <div>
                    <h2>Scheme Information</h2>
                    <p>Current plan configuration and the next scheduled term.</p>
                </div>
                <span class="bidding-badge <?= bidding_h($schemeMode) ?>"><?= ucfirst(bidding_h($schemeMode)) ?> Scheme</span>
            </div>

            <div class="bidding-card-body">
                <div class="bidding-detail-grid">
                    <div class="bidding-detail-box"><span>Scheme Name</span><strong><?= bidding_h($scheme['scheme_name']) ?></strong></div>
                    <div class="bidding-detail-box"><span>Member Limit</span><strong><?= number_format((int)($scheme['member_limit'] ?? 0)) ?></strong></div>
                    <div class="bidding-detail-box"><span>Frequency</span><strong><?= bidding_h($scheme['due_frequency'] ?? 'Monthly') ?></strong></div>
                    <div class="bidding-detail-box"><span>Start Date</span><strong><?= bidding_date($scheme['start_date'] ?? '') ?></strong></div>
                    <div class="bidding-detail-box"><span>Per Term Amount</span><strong>₹<?= bidding_money($scheme['per_term_amount'] ?? 0) ?></strong></div>
                    <div class="bidding-detail-box"><span>Commission Amount</span><strong>₹<?= bidding_money($scheme['commission_amount'] ?? 0) ?></strong></div>
                    <div class="bidding-detail-box"><span>Total Terms</span><strong><?= number_format($totalTerms) ?></strong></div>
                    <div class="bidding-detail-box"><span>Next Scheduled Date</span><strong><?= $nextTerm ? bidding_date($nextTerm['term_date']) : 'Completed' ?></strong></div>
                </div>

                <?php if ($nextTerm): ?>
                    <div class="bidding-schedule-strip" style="margin-top:13px;margin-bottom:0">
                        <div class="bidding-schedule-chip highlight"><small>Next Term</small><strong><?= number_format((int)$nextTerm['term_no']) ?></strong></div>
                        <div class="bidding-schedule-chip"><small>Scheduled Date</small><strong><?= bidding_date($nextTerm['term_date']) ?></strong></div>
                        <div class="bidding-schedule-chip"><small>Payable / No Bidding</small><strong>₹<?= bidding_money($nextTerm['payable_amount'] ?? 0) ?></strong></div>
                        <div class="bidding-schedule-chip"><small>Bidding Paid / Discount</small><strong>₹<?= bidding_money($nextTerm['discount_amount'] ?? 0) ?></strong></div>
                        <div class="bidding-schedule-chip"><small>Settlement / Payout</small><strong>₹<?= bidding_money($nextTerm['payout_amount'] ?? 0) ?></strong></div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if (bidding_can($pdo, 'bidding.notify') && $history): ?>
            <section class="bidding-card">
                <div class="bidding-card-header">
                    <div>
                        <h2>Resend Latest Bidding Message</h2>
                        <p>Select the required channel. WhatsApp is enabled by default.</p>
                    </div>
                </div>
                <div class="bidding-card-body">
                    <div class="bidding-checkbox-row" style="margin-top:0;justify-content:flex-start">
                        <label><input type="checkbox" id="resendSms"> Send SMS</label>
                        <label><input type="checkbox" id="resendWhatsapp" checked> Send WhatsApp</label>
                        <button type="button" class="bidding-btn warning" id="resendBiddingButton" data-scheme-id="<?= $schemeId ?>">
                            <i class="bi bi-send-fill"></i>
                            Resend Message
                        </button>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <section class="bidding-card">
            <div class="bidding-card-header">
                <div>
                    <h2>Bidding History</h2>
                    <p>Completed customer bidding and settlement entries.</p>
                </div>
            </div>

            <div class="bidding-table-toolbar">
                <label class="bidding-table-length">
                    Show
                    <select id="historyLength">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50" selected>50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>

                <div class="bidding-table-actions">
                    <button type="button" class="bidding-btn compact success" id="historyPrint"><i class="bi bi-printer-fill"></i> Print</button>
                    <button type="button" class="bidding-btn compact primary" id="historyCsv"><i class="bi bi-filetype-csv"></i> Export CSV</button>
                    <div class="bidding-table-search">
                        <i class="bi bi-search"></i>
                        <input type="search" id="historySearch" placeholder="Search bidding history...">
                    </div>
                </div>
            </div>

            <div class="bidding-table-wrap">
                <table class="bidding-table" id="historyTable">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Customer</th>
                        <th>Term</th>
                        <th>Schedule Date</th>
                        <th>Bidding Date</th>
                        <?php if ($schemeMode === 'fixed'): ?>
                            <th>No Bidding</th>
                            <th>Bidding Paid</th>
                        <?php else: ?>
                            <th>Discount</th>
                            <th>Total Dividend</th>
                        <?php endif; ?>
                        <th>Settlement Amount</th>
                        <th>Subscriber Share</th>
                        <th>Notification</th>
                        <?php if (bidding_can($pdo, 'bidding.delete')): ?><th>Action</th><?php endif; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($history): ?>
                        <?php foreach ($history as $index => $row): ?>
                            <tr>
                                <td data-table-serial><?= $index + 1 ?></td>
                                <td>
                                    <div class="bidding-customer-cell">
                                        <span><?= bidding_h(strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $row['customer_name']), 0, 2)) ?: 'CU') ?></span>
                                        <div>
                                            <strong><?= bidding_h($row['customer_name']) ?></strong>
                                            <small><?= bidding_h($row['customer_code'] ?: $row['phone'] ?: 'No details') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= number_format((int)$row['term_no']) ?></td>
                                <td><?= bidding_date($row['scheduled_term_date']) ?></td>
                                <td><?= bidding_date($row['bidding_date']) ?></td>
                                <?php if ($schemeMode === 'fixed'): ?>
                                    <td>₹<?= bidding_money($row['no_bidding_amount']) ?></td>
                                    <td>₹<?= bidding_money($row['bidding_paid_amount']) ?></td>
                                <?php else: ?>
                                    <td>₹<?= bidding_money($row['discount_amount']) ?></td>
                                    <td>₹<?= bidding_money($row['total_dividend']) ?></td>
                                <?php endif; ?>
                                <td><strong>₹<?= bidding_money($row['settlement_amount']) ?></strong></td>
                                <td>₹<?= bidding_money($row['subscriber_share']) ?></td>
                                <td><span class="bidding-badge pending"><?= bidding_h($row['notification_status']) ?></span></td>
                                <?php if (bidding_can($pdo, 'bidding.delete')): ?>
                                    <td>
                                        <form method="post" action="bidding-delete.php" onsubmit="return confirm('Delete this bidding entry and reopen the term?');">
                                            <input type="hidden" name="csrf_token" value="<?= bidding_h($biddingCsrfToken) ?>">
                                            <input type="hidden" name="scheme_id" value="<?= $schemeId ?>">
                                            <input type="hidden" name="bidding_id" value="<?= (int)$row['id'] ?>">
                                            <button type="submit" class="bidding-btn danger compact" title="Delete Bidding">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="table-empty-row">
                            <td colspan="<?= bidding_can($pdo, 'bidding.delete') ? 11 : 10 ?>">
                                <div class="bidding-empty">
                                    <i class="bi bi-hammer"></i>
                                    <strong>No bidding entries</strong>
                                    <span>Click Bidding / Settlement to create the first term entry.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="bidding-table-footer">
                <span id="historyCount">Showing 0 records</span>
                <div class="bidding-pagination" id="historyPagination"></div>
            </div>
        </section>

        <section class="bidding-card">
            <div class="bidding-card-header">
                <div>
                    <h2>Associated Customers</h2>
                    <p>Confirmed scheme customers and their bidding completion status.</p>
                </div>
            </div>

            <div class="bidding-table-toolbar">
                <label class="bidding-table-length">
                    Show
                    <select id="customerLength">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50" selected>50</option>
                        <option value="100">100</option>
                    </select>
                    entries
                </label>

                <div class="bidding-table-actions">
                    <button type="button" class="bidding-btn compact success" id="customerPrint"><i class="bi bi-printer-fill"></i> Print</button>
                    <button type="button" class="bidding-btn compact primary" id="customerCsv"><i class="bi bi-filetype-csv"></i> Export CSV</button>
                    <div class="bidding-table-search">
                        <i class="bi bi-search"></i>
                        <input type="search" id="customerSearch" placeholder="Search customer, phone or location...">
                    </div>
                </div>
            </div>

            <div class="bidding-table-wrap">
                <table class="bidding-table" id="customerTable">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Customer Details</th>
                        <th>Phone</th>
                        <th>Location</th>
                        <th>Bidding Status</th>
                        <th>Won Term</th>
                        <th>Bidding Date</th>
                        <th>Settlement Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($customers): ?>
                        <?php foreach ($customers as $index => $customer): ?>
                            <?php $winner = $winnerByCustomer[(int)$customer['customer_id']] ?? null; ?>
                            <tr>
                                <td data-table-serial><?= $index + 1 ?></td>
                                <td>
                                    <div class="bidding-customer-cell">
                                        <span><?= bidding_h(strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $customer['customer_name']), 0, 2)) ?: 'CU') ?></span>
                                        <div>
                                            <strong><?= bidding_h($customer['customer_name']) ?></strong>
                                            <small><?= bidding_h($customer['customer_code'] ?: 'No code') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= bidding_h($customer['phone'] ?: '—') ?></td>
                                <td><?= bidding_h(trim(($customer['city'] ?: '') . (($customer['city'] && $customer['state']) ? ', ' : '') . ($customer['state'] ?: '')) ?: '—') ?></td>
                                <td>
                                    <span class="bidding-badge <?= $winner ? 'completed' : 'pending' ?>">
                                        <?= $winner ? 'Completed' : 'Waiting' ?>
                                    </span>
                                </td>
                                <td><?= $winner ? number_format((int)$winner['term_no']) : '—' ?></td>
                                <td><?= $winner ? bidding_date($winner['bidding_date']) : '—' ?></td>
                                <td><?= $winner ? '₹' . bidding_money($winner['settlement_amount']) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="table-empty-row">
                            <td colspan="8">
                                <div class="bidding-empty">
                                    <i class="bi bi-people"></i>
                                    <strong>No confirmed customers</strong>
                                    <span>Add and confirm customers in this scheme before bidding.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="bidding-table-footer">
                <span id="customerCount">Showing 0 records</span>
                <div class="bidding-pagination" id="customerPagination"></div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/bidding/_styles.php'; ?>
    <script src="bidding/bidding-ui.js"></script>
    <script>
    (function () {
        'use strict';

        if (window.BiddingUI) {
            BiddingUI.initSmartTable({
                table: '#historyTable',
                search: '#historySearch',
                length: '#historyLength',
                count: '#historyCount',
                pagination: '#historyPagination'
            });

            BiddingUI.initSmartTable({
                table: '#customerTable',
                search: '#customerSearch',
                length: '#customerLength',
                count: '#customerCount',
                pagination: '#customerPagination'
            });
        }

        document.getElementById('historyCsv').addEventListener('click', function () {
            BiddingUI.tableCsv('#historyTable', <?= json_encode(($scheme['scheme_code'] ?: 'scheme') . '-bidding-history.csv') ?>);
        });

        document.getElementById('historyPrint').addEventListener('click', function () {
            BiddingUI.printTable('#historyTable', <?= json_encode($scheme['scheme_name'] . ' - Bidding History') ?>);
        });

        document.getElementById('customerCsv').addEventListener('click', function () {
            BiddingUI.tableCsv('#customerTable', <?= json_encode(($scheme['scheme_code'] ?: 'scheme') . '-customers.csv') ?>);
        });

        document.getElementById('customerPrint').addEventListener('click', function () {
            BiddingUI.printTable('#customerTable', <?= json_encode($scheme['scheme_name'] . ' - Associated Customers') ?>);
        });

        var resend = document.getElementById('resendBiddingButton');
        if (resend) {
            resend.addEventListener('click', function () {
                var sendSms = document.getElementById('resendSms').checked;
                var sendWhatsapp = document.getElementById('resendWhatsapp').checked;

                if (!sendSms && !sendWhatsapp) {
                    alert('Select SMS or WhatsApp.');
                    return;
                }

                if (!confirm('Queue the latest bidding message again for confirmed customers?')) {
                    return;
                }

                resend.disabled = true;
                var oldText = resend.innerHTML;
                resend.innerHTML = '<span class="bidding-spinner"></span> Queuing...';

                var body = new FormData();
                body.append('csrf_token', <?= json_encode($biddingCsrfToken) ?>);
                body.append('scheme_id', resend.getAttribute('data-scheme-id'));
                if (sendSms) body.append('send_sms', '1');
                if (sendWhatsapp) body.append('send_whatsapp', '1');

                fetch('bidding-resend.php', {
                    method: 'POST',
                    body: body,
                    headers: {'Accept': 'application/json'}
                })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            if (!response.ok) throw new Error(data.message || 'Unable to queue the message.');
                            return data;
                        });
                    })
                    .then(function (data) {
                        alert(data.message || 'Message request processed.');
                        window.location.reload();
                    })
                    .catch(function (error) {
                        alert(error.message);
                        resend.disabled = false;
                        resend.innerHTML = oldText;
                    });
            });
        }
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
