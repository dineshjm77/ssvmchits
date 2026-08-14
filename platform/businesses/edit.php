<?php
require_once __DIR__ . '/_bootstrap.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
$business = business_fetch($pdo, $id);

if (!$business) {
    business_flash('error', 'The selected business was not found.');
    business_redirect('index.php');
}

$pageTitle = 'Edit Business';
$pageHeading = 'Edit Business';
$errors = array();
$createAdmin = false;
$adminInput = array('name' => '', 'username' => '', 'email' => '', 'mobile' => '');
$oldLogo = $business['logo'];
$newUploadedLogo = null;
$business['subscription_validity'] = empty($business['subscription_end_date']) ? 'lifetime' : 'limited';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!business_verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
        $errors[] = 'Your form session expired. Refresh the page and try again.';
    }

    $business['business_code'] = strtoupper(trim((string)(isset($_POST['business_code']) ? $_POST['business_code'] : '')));
    $business['business_name'] = trim((string)(isset($_POST['business_name']) ? $_POST['business_name'] : ''));
    $business['owner_name'] = trim((string)(isset($_POST['owner_name']) ? $_POST['owner_name'] : ''));
    $business['mobile'] = business_clean_phone(isset($_POST['mobile']) ? $_POST['mobile'] : '');
    $business['email'] = trim((string)(isset($_POST['email']) ? $_POST['email'] : ''));
    $business['address'] = trim((string)(isset($_POST['address']) ? $_POST['address'] : ''));
    $business['city'] = trim((string)(isset($_POST['city']) ? $_POST['city'] : ''));
    $business['state'] = trim((string)(isset($_POST['state']) ? $_POST['state'] : ''));
    $business['pincode'] = trim((string)(isset($_POST['pincode']) ? $_POST['pincode'] : ''));
    $business['subscription_plan'] = trim((string)(isset($_POST['subscription_plan']) ? $_POST['subscription_plan'] : ''));
    $business['subscription_validity'] = (isset($_POST['subscription_validity']) && $_POST['subscription_validity'] === 'lifetime') ? 'lifetime' : 'limited';
    $business['subscription_start_date'] = trim((string)(isset($_POST['subscription_start_date']) ? $_POST['subscription_start_date'] : ''));
    $business['subscription_end_date'] = trim((string)(isset($_POST['subscription_end_date']) ? $_POST['subscription_end_date'] : ''));

    if ($business['subscription_validity'] === 'lifetime') {
        $business['subscription_end_date'] = '';
    }
    $business['max_branch'] = max(1, (int)(isset($_POST['max_branch']) ? $_POST['max_branch'] : 1));
    $business['max_users'] = max(1, (int)(isset($_POST['max_users']) ? $_POST['max_users'] : 1));
    $business['max_customers'] = max(1, (int)(isset($_POST['max_customers']) ? $_POST['max_customers'] : 1));
    $business['max_schemes'] = max(1, (int)(isset($_POST['max_schemes']) ? $_POST['max_schemes'] : 1));
    $business['status'] = isset($_POST['status']) && $_POST['status'] === 'Inactive' ? 'Inactive' : 'Active';

    if ($business['business_name'] === '') {
        $errors[] = 'Business name is required.';
    }

    if ($business['business_code'] === '') {
        $errors[] = 'Business code is required.';
    }

    if ($business['subscription_plan'] === '') {
        $errors[] = 'Subscription plan is required.';
    }

    if ($business['email'] !== '' && !filter_var($business['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid business email address.';
    }

    if ($business['subscription_validity'] === 'limited' && $business['subscription_end_date'] === '') {
        $errors[] = 'Subscription end date is required for a limited-time subscription.';
    }

    if (
        $business['subscription_validity'] === 'limited' &&
        $business['subscription_start_date'] !== '' &&
        $business['subscription_end_date'] !== '' &&
        $business['subscription_end_date'] < $business['subscription_start_date']
    ) {
        $errors[] = 'Subscription end date must be on or after the start date.';
    }

    $duplicateCode = (int)business_query_value(
        $pdo,
        'SELECT COUNT(*) FROM businesses WHERE business_code = ? AND id <> ?',
        array($business['business_code'], $id),
        0
    );

    if ($duplicateCode > 0) {
        $errors[] = 'The entered business code already exists.';
    }

    if (!$errors) {
        try {
            $newUploadedLogo = business_upload_logo('logo');
            $logoPath = $oldLogo;

            if (!empty($_POST['remove_logo'])) {
                $logoPath = null;
            }

            if ($newUploadedLogo) {
                $logoPath = $newUploadedLogo;
            }

            $pdo->beginTransaction();

            $updateStatement = $pdo->prepare("UPDATE businesses SET
                business_code = ?, business_name = ?, owner_name = ?, mobile = ?, email = ?, address = ?, city = ?, state = ?, pincode = ?,
                logo = ?, subscription_plan = ?, subscription_start_date = ?, subscription_end_date = ?, max_branch = ?, max_users = ?,
                max_customers = ?, max_schemes = ?, status = ?, updated_by_super_admin_id = ?, updated_at = NOW()
                WHERE id = ?");

            $updateStatement->execute(array(
                $business['business_code'],
                $business['business_name'],
                $business['owner_name'] !== '' ? $business['owner_name'] : null,
                $business['mobile'] !== '' ? $business['mobile'] : null,
                $business['email'] !== '' ? $business['email'] : null,
                $business['address'] !== '' ? $business['address'] : null,
                $business['city'] !== '' ? $business['city'] : null,
                $business['state'] !== '' ? $business['state'] : null,
                $business['pincode'] !== '' ? $business['pincode'] : null,
                $logoPath,
                $business['subscription_plan'],
                $business['subscription_start_date'] !== '' ? $business['subscription_start_date'] : null,
                $business['subscription_end_date'] !== '' ? $business['subscription_end_date'] : null,
                $business['max_branch'],
                $business['max_users'],
                $business['max_customers'],
                $business['max_schemes'],
                $business['status'],
                $platformAdminId,
                $id
            ));

            $settingsStatement = $pdo->prepare('INSERT INTO business_settings (business_id, logo, created_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE logo = VALUES(logo)');
            $settingsStatement->execute(array($id, $logoPath));

            business_log_activity(
                $pdo,
                $id,
                'update',
                'Updated business ' . $business['business_name'] . ' (' . $business['business_code'] . ').'
            );

            $pdo->commit();

            if ($oldLogo && $oldLogo !== $logoPath) {
                business_delete_logo($oldLogo);
            }

            business_flash('success', 'Business updated successfully.');
            business_redirect('view.php?id=' . $id);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($newUploadedLogo) {
                business_delete_logo($newUploadedLogo);
            }
            $business['logo'] = $oldLogo;
            $errors[] = 'Unable to update the business: ' . $exception->getMessage();
        }
    }
}

include __DIR__ . '/../includes/platform-header.php';
include __DIR__ . '/../includes/platform-sidebar.php';
?>

<div class="main-shell">
    <?php include __DIR__ . '/../includes/platform-topbar.php'; ?>

    <main class="page-content">
        <section class="business-page-heading">
            <div>
                <h1>Edit Business</h1>
                <p>Update <?= business_h($business['business_name']) ?> and its platform access limits.</p>
            </div>

            <div class="heading-actions">
                <a class="business-button" href="view.php?id=<?= (int)$id ?>"><i class="bi bi-arrow-left"></i> Back to Details</a>
            </div>
        </section>

        <?php if ($errors): ?>
            <div class="module-alert error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li><?= business_h($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php $mode = 'edit'; include __DIR__ . '/_form.php'; ?>
    </main>

    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/platform-footer.php'; ?>
