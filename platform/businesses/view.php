<?php
require_once __DIR__ . '/_bootstrap.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$statement = $pdo->prepare("SELECT b.*,
    (SELECT COUNT(*) FROM branches br WHERE br.business_id = b.id) AS branch_count,
    (SELECT COUNT(*) FROM users u WHERE u.business_id = b.id) AS user_count,
    (SELECT COUNT(*) FROM customers c WHERE c.business_id = b.id) AS customer_count,
    (SELECT COUNT(*) FROM chit_schemes s WHERE s.business_id = b.id) AS scheme_count
    FROM businesses b
    WHERE b.id = ?
    LIMIT 1");
$statement->execute(array($id));
$business = $statement->fetch(PDO::FETCH_ASSOC);

if (!$business) {
    business_flash('error', 'The selected business was not found.');
    business_redirect('index.php');
}

$pageTitle = $business['business_name'];
$pageHeading = 'Business Details';
$flash = business_get_flash();

$branchStatement = $pdo->prepare("SELECT id, branch_code, branch_name, city, state, status, created_at
    FROM branches WHERE business_id = ? ORDER BY id DESC LIMIT 5");
$branchStatement->execute(array($id));
$recentBranches = $branchStatement->fetchAll(PDO::FETCH_ASSOC);

$userStatement = $pdo->prepare("SELECT u.id, u.name, u.username, u.email, u.mobile, u.status, u.is_business_admin, r.role_name
    FROM users u
    LEFT JOIN roles r ON r.id = u.role_id
    WHERE u.business_id = ?
    ORDER BY u.id DESC LIMIT 5");
$userStatement->execute(array($id));
$recentUsers = $userStatement->fetchAll(PDO::FETCH_ASSOC);

list($subscriptionLabel, $subscriptionClass) = business_status_meta($business);
$isLifetimeSubscription = empty($business['subscription_end_date']);
$subscriptionProgress = $isLifetimeSubscription ? 100 : business_subscription_progress($business['subscription_start_date'], $business['subscription_end_date']);
$daysRemaining = null;
if (!empty($business['subscription_end_date'])) {
    $remainingSeconds = strtotime($business['subscription_end_date']) - strtotime(date('Y-m-d'));
    $daysRemaining = (int)floor($remainingSeconds / 86400);
}

include __DIR__ . '/../includes/platform-header.php';
include __DIR__ . '/../includes/platform-sidebar.php';
?>

<div class="main-shell">
    <?php include __DIR__ . '/../includes/platform-topbar.php'; ?>

    <main class="page-content">
        <?php if ($flash): ?>
            <div class="module-alert <?= business_h($flash['type']) ?>">
                <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>"></i>
                <span><?= business_h($flash['message']) ?></span>
                <button type="button" onclick="this.parentElement.remove()"><i class="bi bi-x-lg"></i></button>
            </div>
        <?php endif; ?>

        <section class="business-view-header">
            <div class="business-identity">
                <div class="business-avatar large">
                    <?php if (!empty($business['logo'])): ?>
                        <img src="<?= business_h(business_logo_url($business['logo'])) ?>" alt="<?= business_h($business['business_name']) ?>">
                    <?php else: ?>
                        <?= business_h(business_initials($business['business_name'])) ?>
                    <?php endif; ?>
                </div>

                <div class="business-identity-copy">
                    <h1><?= business_h($business['business_name']) ?></h1>
                    <div class="identity-meta">
                        <span><?= business_h($business['business_code']) ?></span>
                        <span>•</span>
                        <span><?= business_h($business['subscription_plan'] ?: 'No plan') ?></span>
                        <span class="badge-soft badge-<?= business_h($subscriptionClass) ?>"><?= business_h($subscriptionLabel) ?></span>
                    </div>
                </div>
            </div>

            <div class="business-view-actions">
                <a class="business-button" href="index.php"><i class="bi bi-arrow-left"></i> Back</a>
                <a class="business-button primary" href="edit.php?id=<?= (int)$id ?>"><i class="bi bi-pencil-square"></i> Edit Business</a>

                <form method="post" action="status.php" onsubmit="return confirm('Change this business status?');">
                    <input type="hidden" name="csrf_token" value="<?= business_h($businessCsrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int)$id ?>">
                    <input type="hidden" name="status" value="<?= $business['status'] === 'Active' ? 'Inactive' : 'Active' ?>">
                    <button class="business-button <?= $business['status'] === 'Active' ? 'danger' : 'success' ?>" type="submit">
                        <i class="bi <?= $business['status'] === 'Active' ? 'bi-pause-circle' : 'bi-play-circle' ?>"></i>
                        <?= $business['status'] === 'Active' ? 'Deactivate' : 'Activate' ?>
                    </button>
                </form>
            </div>
        </section>

        <section class="business-stat-grid">
            <article class="business-stat-card">
                <span class="business-stat-icon blue"><i class="bi bi-diagram-3-fill"></i></span>
                <div class="business-stat-copy">
                    <span>Branches</span>
                    <strong><?= number_format((int)$business['branch_count']) ?></strong>
                    <small>Limit: <?= number_format((int)$business['max_branch']) ?></small>
                </div>
            </article>

            <article class="business-stat-card">
                <span class="business-stat-icon purple"><i class="bi bi-people-fill"></i></span>
                <div class="business-stat-copy">
                    <span>Users</span>
                    <strong><?= number_format((int)$business['user_count']) ?></strong>
                    <small>Limit: <?= number_format((int)$business['max_users']) ?></small>
                </div>
            </article>

            <article class="business-stat-card">
                <span class="business-stat-icon green"><i class="bi bi-person-vcard-fill"></i></span>
                <div class="business-stat-copy">
                    <span>Customers</span>
                    <strong><?= number_format((int)$business['customer_count']) ?></strong>
                    <small>Limit: <?= number_format((int)$business['max_customers']) ?></small>
                </div>
            </article>

            <article class="business-stat-card">
                <span class="business-stat-icon orange"><i class="bi bi-journal-richtext"></i></span>
                <div class="business-stat-copy">
                    <span>Schemes</span>
                    <strong><?= number_format((int)$business['scheme_count']) ?></strong>
                    <small>Limit: <?= number_format((int)$business['max_schemes']) ?></small>
                </div>
            </article>
        </section>

        <section class="detail-grid">
            <article class="business-detail-card">
                <div class="detail-card-header">
                    <h2>Business Information</h2>
                    <a class="business-button small" href="edit.php?id=<?= (int)$id ?>"><i class="bi bi-pencil"></i> Edit</a>
                </div>

                <div class="detail-card-body">
                    <div class="information-list">
                        <div class="information-item">
                            <i class="bi bi-person-fill"></i>
                            <div><span>Owner Name</span><strong><?= business_h($business['owner_name'] ?: 'Not provided') ?></strong></div>
                        </div>

                        <div class="information-item">
                            <i class="bi bi-telephone-fill"></i>
                            <div><span>Mobile Number</span><strong><?= business_h($business['mobile'] ?: 'Not provided') ?></strong></div>
                        </div>

                        <div class="information-item">
                            <i class="bi bi-envelope-fill"></i>
                            <div><span>Email Address</span><strong><?= business_h($business['email'] ?: 'Not provided') ?></strong></div>
                        </div>

                        <div class="information-item">
                            <i class="bi bi-geo-alt-fill"></i>
                            <div><span>City / State</span><strong><?= business_h(trim(($business['city'] ?: '') . (($business['city'] && $business['state']) ? ', ' : '') . ($business['state'] ?: '')) ?: 'Not provided') ?></strong></div>
                        </div>

                        <div class="information-item">
                            <i class="bi bi-signpost-fill"></i>
                            <div><span>Pincode</span><strong><?= business_h($business['pincode'] ?: 'Not provided') ?></strong></div>
                        </div>

                        <div class="information-item">
                            <i class="bi bi-calendar-check-fill"></i>
                            <div><span>Created On</span><strong><?= !empty($business['created_at']) ? business_h(date('d M Y, h:i A', strtotime($business['created_at']))) : '—' ?></strong></div>
                        </div>

                        <div class="information-item" style="grid-column:1/-1;">
                            <i class="bi bi-map-fill"></i>
                            <div><span>Registered Address</span><strong><?= business_h($business['address'] ?: 'Not provided') ?></strong></div>
                        </div>
                    </div>
                </div>
            </article>

            <article class="business-detail-card">
                <div class="detail-card-header">
                    <h2>Subscription & Limits</h2>
                    <a class="business-button small" href="../subscriptions/?business_id=<?= (int)$id ?>"><i class="bi bi-credit-card"></i> Manage</a>
                </div>

                <div class="detail-card-body">
                    <div class="subscription-summary">
                        <div class="subscription-box">
                            <span>Subscription Plan</span>
                            <strong><?= business_h($business['subscription_plan'] ?: 'Unassigned') ?></strong>
                        </div>
                        <div class="subscription-box">
                            <span>Subscription Status</span>
                            <strong><?= business_h($subscriptionLabel) ?></strong>
                        </div>
                        <div class="subscription-box">
                            <span>Start Date</span>
                            <strong><?= !empty($business['subscription_start_date']) ? business_h(date('d M Y', strtotime($business['subscription_start_date']))) : '—' ?></strong>
                        </div>
                        <div class="subscription-box">
                            <span>End Date</span>
                            <strong><?= !empty($business['subscription_end_date']) ? business_h(date('d M Y', strtotime($business['subscription_end_date']))) : '<span class="lifetime-text"><i class="bi bi-infinity"></i> Lifetime</span>' ?></strong>
                        </div>
                    </div>

                    <div class="progress-wrap">
                        <div class="progress-label">
                            <span><?= $isLifetimeSubscription ? 'Subscription validity' : 'Subscription usage' ?></span>
                            <strong><?= $isLifetimeSubscription ? 'Lifetime' : $subscriptionProgress . '%' ?></strong>
                        </div>
                        <div class="progress-bar"><span style="width:<?= $subscriptionProgress ?>%;"></span></div>
                        <small class="field-help">
                            <?php if ($isLifetimeSubscription): ?>
                                Lifetime access enabled. This subscription has no expiry date.
                            <?php elseif ($daysRemaining === null): ?>
                                No subscription end date configured.
                            <?php elseif ($daysRemaining < 0): ?>
                                Expired <?= abs($daysRemaining) ?> day<?= abs($daysRemaining) === 1 ? '' : 's' ?> ago.
                            <?php else: ?>
                                <?= $daysRemaining ?> day<?= $daysRemaining === 1 ? '' : 's' ?> remaining.
                            <?php endif; ?>
                        </small>
                    </div>

                    <div class="limits-grid">
                        <div class="limit-box"><strong><?= (int)$business['max_branch'] ?></strong><span>Branches</span></div>
                        <div class="limit-box"><strong><?= (int)$business['max_users'] ?></strong><span>Users</span></div>
                        <div class="limit-box"><strong><?= number_format((int)$business['max_customers']) ?></strong><span>Customers</span></div>
                        <div class="limit-box"><strong><?= number_format((int)$business['max_schemes']) ?></strong><span>Schemes</span></div>
                    </div>
                </div>
            </article>
        </section>

        <section class="detail-grid">
            <article class="business-detail-card">
                <div class="detail-card-header">
                    <h2>Recent Branches</h2>
                    <a class="business-button small" href="../branches/?business_id=<?= (int)$id ?>">View All</a>
                </div>

                <div class="compact-list">
                    <?php if ($recentBranches): ?>
                        <?php foreach ($recentBranches as $branch): ?>
                            <div class="compact-list-row">
                                <span class="compact-list-icon"><i class="bi bi-diagram-3-fill"></i></span>
                                <div class="compact-list-copy">
                                    <strong><?= business_h($branch['branch_name'] ?: 'Unnamed Branch') ?></strong>
                                    <span><?= business_h(($branch['branch_code'] ?: 'No code') . ' • ' . trim(($branch['city'] ?: '') . (($branch['city'] && $branch['state']) ? ', ' : '') . ($branch['state'] ?: ''))) ?></span>
                                </div>
                                <span class="compact-list-status badge-soft <?= $branch['status'] === 'Active' ? 'badge-success' : 'badge-danger' ?>"><?= business_h($branch['status']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-table-state"><i class="bi bi-diagram-3"></i>No branches created yet.</div>
                    <?php endif; ?>
                </div>
            </article>

            <article class="business-detail-card">
                <div class="detail-card-header">
                    <h2>Recent Users</h2>
                    <a class="business-button small" href="../users/?business_id=<?= (int)$id ?>">View All</a>
                </div>

                <div class="compact-list">
                    <?php if ($recentUsers): ?>
                        <?php foreach ($recentUsers as $user): ?>
                            <div class="compact-list-row">
                                <span class="compact-list-icon"><?= business_h(business_initials($user['name'])) ?></span>
                                <div class="compact-list-copy">
                                    <strong><?= business_h($user['name'] ?: 'Unnamed User') ?></strong>
                                    <span><?= business_h(($user['role_name'] ?: ($user['is_business_admin'] ? 'Business Admin' : 'No role')) . ' • ' . ($user['username'] ?: ($user['email'] ?: 'No login'))) ?></span>
                                </div>
                                <span class="compact-list-status badge-soft <?= $user['status'] === 'Active' ? 'badge-success' : 'badge-danger' ?>"><?= business_h($user['status']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-table-state"><i class="bi bi-people"></i>No business users created yet.</div>
                    <?php endif; ?>
                </div>
            </article>
        </section>
    </main>

    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/platform-footer.php'; ?>
