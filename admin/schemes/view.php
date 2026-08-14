<?php
require_once __DIR__ . '/_bootstrap.php';

scheme_require_permission($pdo, 'schemes.view');

$pageTitle = 'Scheme Details';
$pageHeading = 'Scheme Details';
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

$schemeTerms = scheme_terms($pdo, $schemeId);
$schemeCustomers = scheme_confirmed_customers($pdo, $schemeId);
$isWeekly = $scheme['due_frequency'] === 'Weekly';
$termCount = scheme_term_count($scheme);
$durationText = scheme_duration_label($scheme);
$confirmedCount = count($schemeCustomers);
$availableSlots = max(0, (int)$scheme['member_limit'] - $confirmedCount);

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>

    <main class="business-page-content">
        <section class="scheme-page-heading">
            <div>
                <h1>Scheme Details</h1>
                <p>Review the scheme, term schedule and confirmed customers.</p>
            </div>

            <div class="scheme-heading-actions">
                <?php if (scheme_can($pdo, 'schemes.assign_customers')): ?>
                    <a href="customers.php?id=<?= $schemeId ?>" class="scheme-btn primary">
                        <i class="bi bi-person-plus-fill"></i>
                        <?= $availableSlots > 0 ? 'Add Customer' : 'Manage Customers' ?>
                    </a>
                <?php endif; ?>

                <?php if (scheme_can($pdo, 'schemes.edit')): ?>
                    <a href="edit.php?id=<?= $schemeId ?>" class="scheme-btn">
                        <i class="bi bi-pencil-square"></i>
                        Edit Scheme
                    </a>
                <?php endif; ?>

                <a href="index.php" class="scheme-btn">
                    <i class="bi bi-arrow-left"></i>
                    Back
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

        <section class="scheme-detail-grid">
            <article class="scheme-card">
                <div class="scheme-profile-header">
                    <span class="scheme-profile-icon">
                        <i class="bi <?= $isWeekly ? 'bi-calendar-week-fill' : 'bi-calendar3' ?>"></i>
                    </span>

                    <div>
                        <h2><?= scheme_escape($scheme['scheme_name']) ?></h2>
                        <span>
                            <?= scheme_escape($scheme['scheme_code']) ?> ·
                            <?= ucfirst(scheme_escape($scheme['scheme_mode'])) ?> ·
                            <?= scheme_escape($scheme['due_frequency']) ?> Plan
                        </span>
                    </div>

                    <span class="scheme-badge <?= strtolower($scheme['status']) ?>" style="margin-left:auto">
                        <?= scheme_escape($scheme['status']) ?>
                    </span>
                </div>

                <div class="scheme-detail-list">
                    <div class="scheme-detail-item">
                        <span>Scheme Amount</span>
                        <strong>₹<?= number_format((float)$scheme['scheme_amount'], 2) ?></strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>Member Limit</span>
                        <strong><?= number_format((int)$scheme['member_limit']) ?> members</strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>Confirmed Customers</span>
                        <strong><?= number_format($confirmedCount) ?></strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>Available Slots</span>
                        <strong><?= number_format($availableSlots) ?></strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>Plan Frequency</span>
                        <strong><?= scheme_escape($scheme['due_frequency']) ?></strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>Duration</span>
                        <strong><?= scheme_escape($durationText) ?></strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>Start Date</span>
                        <strong><?= $scheme['start_date'] ? scheme_escape(date('d M Y', strtotime($scheme['start_date']))) : '—' ?></strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>End Date</span>
                        <strong><?= $scheme['end_date'] ? scheme_escape(date('d M Y', strtotime($scheme['end_date']))) : '—' ?></strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>Daily Due</span>
                        <strong>₹<?= number_format((float)$scheme['daily_due_amount'], 2) ?></strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>Weekly Due</span>
                        <strong>₹<?= number_format((float)$scheme['weekly_due_amount'], 2) ?></strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>Commission Amount</span>
                        <strong>₹<?= number_format((float)$scheme['commission_amount'], 2) ?></strong>
                    </div>
                    <div class="scheme-detail-item">
                        <span>Base Amount Per Member</span>
                        <strong>₹<?= number_format((float)$scheme['per_term_amount'], 2) ?></strong>
                    </div>
                    <div class="scheme-detail-item full">
                        <span>Notes</span>
                        <strong><?= nl2br(scheme_escape($scheme['notes'] ?: '—')) ?></strong>
                    </div>
                </div>
            </article>

            <aside class="scheme-side-stack">
                <article class="scheme-card">
                    <div class="scheme-card-header">
                        <div>
                            <h2>Plan Summary</h2>
                            <p>Important values from this chit plan.</p>
                        </div>
                    </div>
                    <div class="scheme-side-body">
                        <div class="scheme-metric-list">
                            <div class="scheme-metric-box">
                                <span>Calculation</span>
                                <strong><?= ucfirst(scheme_escape($scheme['scheme_mode'])) ?></strong>
                            </div>
                            <div class="scheme-metric-box">
                                <span>Frequency</span>
                                <strong><?= scheme_escape($scheme['due_frequency']) ?></strong>
                            </div>
                            <div class="scheme-metric-box">
                                <span>Total Terms</span>
                                <strong><?= number_format($termCount) ?></strong>
                            </div>
                            <div class="scheme-metric-box">
                                <span>Customer Usage</span>
                                <strong><?= number_format($confirmedCount) ?>/<?= number_format((int)$scheme['member_limit']) ?></strong>
                            </div>
                        </div>

                        <div class="scheme-capacity-progress" style="--capacity:<?= (int)$scheme['member_limit'] > 0 ? min(100, round(($confirmedCount / (int)$scheme['member_limit']) * 100)) : 0 ?>%">
                            <div><span></span></div>
                            <small><?= number_format($availableSlots) ?> slot(s) available</small>
                        </div>
                    </div>
                </article>
            </aside>
        </section>

        <section class="scheme-card" style="margin-top:var(--section-gap,17px)">
            <div class="scheme-card-header">
                <div>
                    <h2>Confirmed Customers</h2>
                    <p>Customers currently enrolled and confirmed in this scheme.</p>
                </div>

                <?php if (scheme_can($pdo, 'schemes.assign_customers')): ?>
                    <a href="customers.php?id=<?= $schemeId ?>" class="scheme-btn primary">
                        <i class="bi bi-person-plus-fill"></i>
                        Add Customer
                    </a>
                <?php endif; ?>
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
                        <th>Notes</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($schemeCustomers): ?>
                        <?php foreach ($schemeCustomers as $index => $customer): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <div class="scheme-customer-name-cell">
                                        <span><?= scheme_escape(strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $customer['customer_name']), 0, 2)) ?: 'CU') ?></span>
                                        <div>
                                            <strong><?= scheme_escape($customer['customer_name']) ?></strong>
                                            <small><?= scheme_escape($customer['customer_code'] ?: 'No code') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= scheme_escape($customer['customer_phone'] ?: '—') ?></td>
                                <td><?= scheme_escape(trim(($customer['city'] ?: '') . (($customer['city'] && $customer['state']) ? ', ' : '') . ($customer['state'] ?: '')) ?: '—') ?></td>
                                <td><?= $customer['booking_date'] ? scheme_escape(date('d M Y', strtotime($customer['booking_date']))) : '—' ?></td>
                                <td><?= $customer['confirmed_at'] ? scheme_escape(date('d M Y, h:i A', strtotime($customer['confirmed_at']))) : '—' ?></td>
                                <td><?= scheme_escape($customer['notes'] ?: '—') ?></td>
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
                            <td colspan="8">
                                <div class="scheme-empty">
                                    <i class="bi bi-people"></i>
                                    <strong>No confirmed customers</strong>
                                    <span>Add customers to this scheme using live search.</span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="scheme-card" style="margin-top:var(--section-gap,17px)">
            <div class="scheme-card-header">
                <div>
                    <h2><?= $isWeekly ? 'Weekly' : 'Monthly' ?> Term Schedule</h2>
                    <p>
                        <?= $scheme['scheme_mode'] === 'fixed'
                            ? 'Manual payable, discount and payout chart.'
                            : 'Automatically generated dynamic schedule.' ?>
                    </p>
                </div>
            </div>

            <div class="scheme-table-wrap">
                <table class="scheme-table">
                    <thead>
                    <tr>
                        <th>Term No.</th>
                        <th><?= $isWeekly ? 'Week / Date' : 'Month / Date' ?></th>
                        <th>Payable Amount</th>
                        <th>Discount Amount</th>
                        <th>Payout Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($schemeTerms): ?>
                        <?php foreach ($schemeTerms as $term): ?>
                            <tr>
                                <td><?= (int)$term['term_no'] ?></td>
                                <td><?= scheme_escape(date('d M Y', strtotime($term['term_date']))) ?></td>
                                <td>₹<?= number_format((float)$term['payable_amount'], 2) ?></td>
                                <td>₹<?= number_format((float)$term['discount_amount'], 2) ?></td>
                                <td>₹<?= number_format((float)$term['payout_amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">
                                <div class="scheme-empty">
                                    <i class="bi bi-calendar-x"></i>
                                    <strong>No term schedule</strong>
                                    <span>Edit the scheme and generate the schedule.</span>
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
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
