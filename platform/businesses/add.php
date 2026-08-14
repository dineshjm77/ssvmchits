<?php
require_once __DIR__ . '/_bootstrap.php';

$pageTitle = 'Add Business';
$pageHeading = 'Add Business';
$defaults = business_get_platform_defaults($pdo);
$errors = array();
$createAdmin = false;
$uploadedLogo = null;

$business = array(
    'id' => 0,
    'business_code' => business_generate_code($pdo),
    'business_name' => '',
    'owner_name' => '',
    'mobile' => '',
    'email' => '',
    'address' => '',
    'city' => '',
    'state' => 'Tamil Nadu',
    'pincode' => '',
    'logo' => '',
    'subscription_plan' => $defaults['default_subscription_plan'],
    'subscription_validity' => 'limited',
    'subscription_start_date' => date('Y-m-d'),
    'subscription_end_date' => date('Y-m-d', strtotime('+1 year')),
    'max_branch' => max(1, (int)$defaults['default_max_branch']),
    'max_users' => max(1, (int)$defaults['default_max_users']),
    'max_customers' => max(1, (int)$defaults['default_max_customers']),
    'max_schemes' => max(1, (int)$defaults['default_max_schemes']),
    'status' => 'Active'
);

$adminInput = array(
    'name' => '',
    'username' => '',
    'email' => '',
    'mobile' => ''
);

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

    $createAdmin = !empty($_POST['create_admin']);
    $adminInput['name'] = trim((string)(isset($_POST['admin_name']) ? $_POST['admin_name'] : ''));
    $adminInput['username'] = trim((string)(isset($_POST['admin_username']) ? $_POST['admin_username'] : ''));
    $adminInput['email'] = trim((string)(isset($_POST['admin_email']) ? $_POST['admin_email'] : ''));
    $adminInput['mobile'] = business_clean_phone(isset($_POST['admin_mobile']) ? $_POST['admin_mobile'] : '');
    $adminPassword = isset($_POST['admin_password']) ? (string)$_POST['admin_password'] : '';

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
        'SELECT COUNT(*) FROM businesses WHERE business_code = ?',
        array($business['business_code']),
        0
    );

    if ($duplicateCode > 0) {
        $errors[] = 'The entered business code already exists.';
    }

    if ($createAdmin) {
        if ($adminInput['name'] === '') {
            $errors[] = 'Administrator name is required.';
        }
        if ($adminInput['username'] === '') {
            $errors[] = 'Administrator username is required.';
        }
        if ($adminInput['email'] !== '' && !filter_var($adminInput['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid administrator email address.';
        }
        if (strlen($adminPassword) < 8) {
            $errors[] = 'Administrator password must contain at least 8 characters.';
        }
    }

    if (!$errors) {
        try {
            $uploadedLogo = business_upload_logo('logo');
            $business['logo'] = $uploadedLogo;

            $pdo->beginTransaction();

            $insertBusiness = $pdo->prepare("INSERT INTO businesses
                (business_code, business_name, owner_name, mobile, email, address, city, state, pincode, logo,
                 subscription_plan, subscription_start_date, subscription_end_date, max_branch, max_users,
                 max_customers, max_schemes, status, created_by, created_by_super_admin_id, updated_by_super_admin_id,
                 created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");

            $insertBusiness->execute(array(
                $business['business_code'],
                $business['business_name'],
                $business['owner_name'] !== '' ? $business['owner_name'] : null,
                $business['mobile'] !== '' ? $business['mobile'] : null,
                $business['email'] !== '' ? $business['email'] : null,
                $business['address'] !== '' ? $business['address'] : null,
                $business['city'] !== '' ? $business['city'] : null,
                $business['state'] !== '' ? $business['state'] : null,
                $business['pincode'] !== '' ? $business['pincode'] : null,
                $business['logo'],
                $business['subscription_plan'],
                $business['subscription_start_date'] !== '' ? $business['subscription_start_date'] : null,
                $business['subscription_end_date'] !== '' ? $business['subscription_end_date'] : null,
                $business['max_branch'],
                $business['max_users'],
                $business['max_customers'],
                $business['max_schemes'],
                $business['status'],
                $platformAdminId,
                $platformAdminId,
                $platformAdminId
            ));

            $businessId = (int)$pdo->lastInsertId();

            $settingsStatement = $pdo->prepare('INSERT INTO business_settings (business_id, logo, created_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE logo = VALUES(logo)');
            $settingsStatement->execute(array($businessId, $business['logo']));

            if ($createAdmin) {
                $roleStatement = $pdo->prepare("INSERT INTO roles (business_id, role_name, description, is_system_role, status, created_at, updated_at)
                    VALUES (?, 'Business Admin', 'Full administrative access for the business.', 1, 1, NOW(), NOW())");
                $roleStatement->execute(array($businessId));
                $roleId = (int)$pdo->lastInsertId();

                $userStatement = $pdo->prepare("INSERT INTO users
                    (business_id, branch_id, role_id, is_business_admin, can_access_all_branches, name, username, email,
                     mobile, password, status, created_by, updated_by, created_at, updated_at)
                    VALUES (?, NULL, ?, 1, 1, ?, ?, ?, ?, ?, 'Active', ?, ?, NOW(), NOW())");

                $userStatement->execute(array(
                    $businessId,
                    $roleId,
                    $adminInput['name'],
                    $adminInput['username'],
                    $adminInput['email'] !== '' ? $adminInput['email'] : null,
                    $adminInput['mobile'] !== '' ? $adminInput['mobile'] : null,
                    password_hash($adminPassword, PASSWORD_DEFAULT),
                    $platformAdminId,
                    $platformAdminId
                ));
            }

            business_log_activity(
                $pdo,
                $businessId,
                'create',
                'Created business ' . $business['business_name'] . ' (' . $business['business_code'] . ').'
            );

            $pdo->commit();

            business_flash('success', 'Business created successfully.');
            business_redirect('view.php?id=' . $businessId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($uploadedLogo) {
                business_delete_logo($uploadedLogo);
                $business['logo'] = '';
            }
            $errors[] = 'Unable to create the business: ' . $exception->getMessage();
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
                <h1>Add Business</h1>
                <p>Register a new chit business and configure its initial subscription limits.</p>
            </div>

            <div class="heading-actions">
                <a class="business-button" href="index.php"><i class="bi bi-arrow-left"></i> Back to Businesses</a>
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

        <?php $mode = 'add'; include __DIR__ . '/_form.php'; ?>
    </main>

    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/platform-footer.php'; ?>
