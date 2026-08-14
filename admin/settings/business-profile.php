<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ob_start();
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/../includes/business-auth.php';

$permissionFile = __DIR__ . '/../includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

$auditFile = __DIR__ . '/../includes/audit-log.php';
if (is_file($auditFile)) {
    require_once $auditFile;
}

business_login_check(true);

if (!function_exists('bp_escape')) {
    function bp_escape($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('bp_business_id')) {
    function bp_business_id(): int
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('bp_branch_id')) {
    function bp_branch_id(): int
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

if (!function_exists('bp_user_id')) {
    function bp_user_id(): int
    {
        $candidates = [
            $_SESSION['business_user']['id'] ?? 0,
            $_SESSION['user']['id'] ?? 0,
            $_SESSION['user_id'] ?? 0,
            $_SESSION['id'] ?? 0,
        ];

        foreach ($candidates as $candidate) {
            if ((int)$candidate > 0) {
                return (int)$candidate;
            }
        }

        return 0;
    }
}

if (!function_exists('bp_is_business_admin')) {
    function bp_is_business_admin(): bool
    {
        return (
            !empty($_SESSION['business_is_admin']) ||
            !empty($_SESSION['is_business_admin']) ||
            !empty($_SESSION['business_user']['is_business_admin']) ||
            !empty($_SESSION['is_super_admin'])
        );
    }
}

if (!function_exists('bp_can')) {
    function bp_can(PDO $pdo, string $permission): bool
    {
        if (bp_is_business_admin()) {
            return true;
        }

        if (!function_exists('business_can')) {
            return false;
        }

        try {
            $reflection = new ReflectionFunction('business_can');

            if ($reflection->getNumberOfParameters() >= 2) {
                return (bool)business_can($pdo, $permission);
            }

            return (bool)business_can($permission);
        } catch (Throwable $exception) {
            return false;
        }
    }
}

if (!function_exists('bp_table_exists')) {
    function bp_table_exists(PDO $pdo, string $table): bool
    {
        try {
            $statement = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));
            return (bool)$statement->fetchColumn();
        } catch (Throwable $exception) {
            return false;
        }
    }
}

if (!function_exists('bp_columns')) {
    function bp_columns(PDO $pdo, string $table): array
    {
        $columns = [];

        try {
            $safeTable = str_replace('`', '``', $table);
            $rows = $pdo->query("SHOW COLUMNS FROM `{$safeTable}`")
                ->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $columns[(string)$row['Field']] = true;
            }
        } catch (Throwable $exception) {
            return [];
        }

        return $columns;
    }
}

if (!function_exists('bp_csrf_token')) {
    function bp_csrf_token(): string
    {
        if (empty($_SESSION['business_profile_csrf'])) {
            $_SESSION['business_profile_csrf'] = bin2hex(random_bytes(32));
        }

        return (string)$_SESSION['business_profile_csrf'];
    }
}

if (!function_exists('bp_verify_csrf')) {
    function bp_verify_csrf(): void
    {
        $posted = (string)($_POST['csrf_token'] ?? '');
        $stored = (string)($_SESSION['business_profile_csrf'] ?? '');

        if ($posted === '' || $stored === '' || !hash_equals($stored, $posted)) {
            throw new RuntimeException('Your session token expired. Refresh the page and try again.');
        }
    }
}

if (!function_exists('bp_flash')) {
    function bp_flash(string $type, string $message): void
    {
        $_SESSION['business_profile_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

if (!function_exists('bp_get_flash')) {
    function bp_get_flash(): ?array
    {
        $flash = $_SESSION['business_profile_flash'] ?? null;
        unset($_SESSION['business_profile_flash']);

        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists('bp_install_table')) {
    function bp_install_table(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `business_profile_settings` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `business_id` bigint(20) UNSIGNED NOT NULL,
                `main_branch_id` bigint(20) UNSIGNED NOT NULL,
                `legal_name` varchar(190) DEFAULT NULL,
                `registration_number` varchar(100) DEFAULT NULL,
                `gstin` varchar(30) DEFAULT NULL,
                `pan` varchar(20) DEFAULT NULL,
                `cin` varchar(30) DEFAULT NULL,
                `alternate_mobile` varchar(30) DEFAULT NULL,
                `whatsapp` varchar(30) DEFAULT NULL,
                `support_email` varchar(190) DEFAULT NULL,
                `website` varchar(255) DEFAULT NULL,
                `address_line2` varchar(255) DEFAULT NULL,
                `district` varchar(120) DEFAULT NULL,
                `country` varchar(120) NOT NULL DEFAULT 'India',
                `contact_person` varchar(190) DEFAULT NULL,
                `contact_designation` varchar(120) DEFAULT NULL,
                `working_hours` varchar(190) DEFAULT NULL,
                `bank_name` varchar(190) DEFAULT NULL,
                `account_name` varchar(190) DEFAULT NULL,
                `account_number` varchar(100) DEFAULT NULL,
                `ifsc_code` varchar(30) DEFAULT NULL,
                `upi_id` varchar(190) DEFAULT NULL,
                `receipt_header` varchar(255) DEFAULT NULL,
                `receipt_footer` text DEFAULT NULL,
                `logo_path` varchar(500) DEFAULT NULL,
                `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_business_profile_settings_business` (`business_id`),
                KEY `idx_business_profile_settings_branch` (`main_branch_id`)
            ) ENGINE=InnoDB
              DEFAULT CHARSET=utf8mb4
              COLLATE=utf8mb4_unicode_ci
        ");
    }
}

if (!function_exists('bp_sync_permission')) {
    function bp_sync_permission(PDO $pdo): void
    {
        if (!bp_table_exists($pdo, 'permissions')) {
            return;
        }

        try {
            $statement = $pdo->prepare("
                INSERT INTO permissions (module_name, permission_key)
                SELECT 'Business Settings', 'business_profile.manage'
                WHERE NOT EXISTS (
                    SELECT 1
                    FROM permissions
                    WHERE permission_key = 'business_profile.manage'
                )
            ");
            $statement->execute();
        } catch (Throwable $exception) {
            // Permission can also be inserted using the supplied SQL file.
        }
    }
}

if (!function_exists('bp_clean')) {
    function bp_clean(string $key, int $maximum = 255): string
    {
        $value = trim((string)($_POST[$key] ?? ''));
        return mb_substr($value, 0, $maximum);
    }
}

if (!function_exists('bp_profile_logo_url')) {
    function bp_profile_logo_url(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        return $path === '' ? '' : '../../' . $path;
    }
}

$businessId = bp_business_id();
$currentBranchId = bp_branch_id();

if ($businessId <= 0 || $currentBranchId <= 0) {
    http_response_code(400);
    exit('Select a valid business and branch before opening Business Profile.');
}

if (!bp_table_exists($pdo, 'businesses') || !bp_table_exists($pdo, 'branches')) {
    http_response_code(500);
    exit('The businesses or branches table was not found.');
}

$mainBranchStatement = $pdo->prepare("
    SELECT *
    FROM branches
    WHERE business_id = ?
    ORDER BY id ASC
    LIMIT 1
");
$mainBranchStatement->execute([$businessId]);
$mainBranch = $mainBranchStatement->fetch(PDO::FETCH_ASSOC);

if (!$mainBranch) {
    http_response_code(404);
    exit('The main branch was not found for this business.');
}

$mainBranchId = (int)$mainBranch['id'];

if ($currentBranchId !== $mainBranchId) {
    http_response_code(403);
    exit('Business Profile can be edited only after logging in to the main branch.');
}

$hasAccess = (
    bp_is_business_admin() ||
    bp_can($pdo, 'business_profile.manage') ||
    bp_can($pdo, 'settings.manage')
);

if (!$hasAccess) {
    http_response_code(403);
    exit('You do not have permission to edit the business profile.');
}

$setupError = '';

try {
    bp_install_table($pdo);
    bp_sync_permission($pdo);
} catch (Throwable $exception) {
    $setupError = $exception->getMessage();
}

$businessStatement = $pdo->prepare('SELECT * FROM businesses WHERE id = ? LIMIT 1');
$businessStatement->execute([$businessId]);
$business = $businessStatement->fetch(PDO::FETCH_ASSOC);

if (!$business) {
    http_response_code(404);
    exit('Business record was not found.');
}

$profile = null;

if (bp_table_exists($pdo, 'business_profile_settings')) {
    $profileStatement = $pdo->prepare("
        SELECT *
        FROM business_profile_settings
        WHERE business_id = ?
        LIMIT 1
    ");
    $profileStatement->execute([$businessId]);
    $profile = $profileStatement->fetch(PDO::FETCH_ASSOC) ?: null;
}

$businessColumns = bp_columns($pdo, 'businesses');
$branchColumns = bp_columns($pdo, 'branches');
$error = '';
$flash = bp_get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        bp_verify_csrf();

        if ($setupError !== '') {
            throw new RuntimeException('Run business-profile-install.sql before saving.');
        }

        $businessName = bp_clean('business_name', 150);
        $businessCode = bp_clean('business_code', 50);
        $legalName = bp_clean('legal_name', 190);
        $ownerName = bp_clean('owner_name', 100);
        $mobile = bp_clean('mobile', 30);
        $alternateMobile = bp_clean('alternate_mobile', 30);
        $whatsapp = bp_clean('whatsapp', 30);
        $email = bp_clean('email', 190);
        $supportEmail = bp_clean('support_email', 190);
        $website = bp_clean('website', 255);
        $address = bp_clean('address', 1000);
        $addressLine2 = bp_clean('address_line2', 255);
        $city = bp_clean('city', 120);
        $district = bp_clean('district', 120);
        $state = bp_clean('state', 120);
        $pincode = bp_clean('pincode', 20);
        $country = bp_clean('country', 120) ?: 'India';
        $registrationNumber = bp_clean('registration_number', 100);
        $gstin = strtoupper(bp_clean('gstin', 30));
        $pan = strtoupper(bp_clean('pan', 20));
        $cin = strtoupper(bp_clean('cin', 30));
        $contactPerson = bp_clean('contact_person', 190);
        $contactDesignation = bp_clean('contact_designation', 120);
        $workingHours = bp_clean('working_hours', 190);
        $branchName = bp_clean('branch_name', 150);
        $branchCode = bp_clean('branch_code', 50);
        $bankName = bp_clean('bank_name', 190);
        $accountName = bp_clean('account_name', 190);
        $accountNumber = bp_clean('account_number', 100);
        $ifscCode = strtoupper(bp_clean('ifsc_code', 30));
        $upiId = bp_clean('upi_id', 190);
        $receiptHeader = bp_clean('receipt_header', 255);
        $receiptFooter = bp_clean('receipt_footer', 2000);

        if ($businessName === '') {
            throw new RuntimeException('Business name is required.');
        }

        if ($branchName === '') {
            throw new RuntimeException('Main branch name is required.');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid business email address.');
        }

        if ($supportEmail !== '' && !filter_var($supportEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid support email address.');
        }

        $oldLogo = (string)($profile['logo_path'] ?? $business['logo'] ?? '');
        $logoPath = $oldLogo;

        if (!empty($_POST['remove_logo'])) {
            if (strpos($oldLogo, 'uploads/business-profiles/') === 0) {
                $oldLogoAbsolute = dirname(__DIR__, 2) . '/' . $oldLogo;
                if (is_file($oldLogoAbsolute)) {
                    @unlink($oldLogoAbsolute);
                }
            }
            $logoPath = '';
        }

        if (!empty($_FILES['business_logo']['name'])) {
            $upload = $_FILES['business_logo'];

            if ((int)$upload['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('The business logo upload failed.');
            }

            if ((int)$upload['size'] > 3 * 1024 * 1024) {
                throw new RuntimeException('Business logo must be 3 MB or smaller.');
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($upload['tmp_name']);
            $extensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];

            if (!isset($extensions[$mime])) {
                throw new RuntimeException('Upload a JPG, PNG or WEBP business logo.');
            }

            $relativeDirectory = 'uploads/business-profiles/' . $businessId;
            $absoluteDirectory = dirname(__DIR__, 2) . '/' . $relativeDirectory;

            if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true) && !is_dir($absoluteDirectory)) {
                throw new RuntimeException('Unable to create the business logo directory.');
            }

            $filename = 'business-logo-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extensions[$mime];
            $absolutePath = $absoluteDirectory . '/' . $filename;

            if (!move_uploaded_file($upload['tmp_name'], $absolutePath)) {
                throw new RuntimeException('Unable to store the business logo.');
            }

            if ($oldLogo !== '' && $oldLogo !== $relativeDirectory . '/' . $filename && strpos($oldLogo, 'uploads/business-profiles/') === 0) {
                $oldLogoAbsolute = dirname(__DIR__, 2) . '/' . $oldLogo;
                if (is_file($oldLogoAbsolute)) {
                    @unlink($oldLogoAbsolute);
                }
            }

            $logoPath = $relativeDirectory . '/' . $filename;
        }

        $pdo->beginTransaction();

        $businessUpdates = [];
        $businessParams = [];
        $businessMap = [
            'business_name' => $businessName,
            'business_code' => $businessCode,
            'owner_name' => $ownerName,
            'mobile' => $mobile,
            'email' => $email,
            'address' => $address,
            'city' => $city,
            'state' => $state,
            'pincode' => $pincode,
            'logo' => $logoPath,
        ];

        foreach ($businessMap as $column => $value) {
            if (isset($businessColumns[$column])) {
                $businessUpdates[] = '`' . $column . '` = ?';
                $businessParams[] = $value !== '' ? $value : null;
            }
        }

        if (isset($businessColumns['updated_at'])) {
            $businessUpdates[] = '`updated_at` = NOW()';
        }

        if ($businessUpdates) {
            $businessParams[] = $businessId;
            $statement = $pdo->prepare(
                'UPDATE businesses SET ' . implode(', ', $businessUpdates) . ' WHERE id = ?'
            );
            $statement->execute($businessParams);
        }

        $branchUpdates = [];
        $branchParams = [];
        $branchMap = [
            'branch_name' => $branchName,
            'branch_code' => $branchCode,
            'mobile' => $mobile,
            'address' => $address,
            'city' => $city,
            'state' => $state,
            'pincode' => $pincode,
        ];

        foreach ($branchMap as $column => $value) {
            if (isset($branchColumns[$column])) {
                $branchUpdates[] = '`' . $column . '` = ?';
                $branchParams[] = $value !== '' ? $value : null;
            }
        }

        if (isset($branchColumns['updated_by'])) {
            $branchUpdates[] = '`updated_by` = ?';
            $branchParams[] = bp_user_id() ?: null;
        }

        if (isset($branchColumns['updated_at'])) {
            $branchUpdates[] = '`updated_at` = NOW()';
        }

        if ($branchUpdates) {
            $branchParams[] = $mainBranchId;
            $branchParams[] = $businessId;
            $statement = $pdo->prepare(
                'UPDATE branches SET ' . implode(', ', $branchUpdates) . ' WHERE id = ? AND business_id = ?'
            );
            $statement->execute($branchParams);
        }

        $profileStatement = $pdo->prepare("
            INSERT INTO business_profile_settings (
                business_id,
                main_branch_id,
                legal_name,
                registration_number,
                gstin,
                pan,
                cin,
                alternate_mobile,
                whatsapp,
                support_email,
                website,
                address_line2,
                district,
                country,
                contact_person,
                contact_designation,
                working_hours,
                bank_name,
                account_name,
                account_number,
                ifsc_code,
                upi_id,
                receipt_header,
                receipt_footer,
                logo_path,
                updated_by,
                created_at,
                updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
            )
            ON DUPLICATE KEY UPDATE
                main_branch_id = VALUES(main_branch_id),
                legal_name = VALUES(legal_name),
                registration_number = VALUES(registration_number),
                gstin = VALUES(gstin),
                pan = VALUES(pan),
                cin = VALUES(cin),
                alternate_mobile = VALUES(alternate_mobile),
                whatsapp = VALUES(whatsapp),
                support_email = VALUES(support_email),
                website = VALUES(website),
                address_line2 = VALUES(address_line2),
                district = VALUES(district),
                country = VALUES(country),
                contact_person = VALUES(contact_person),
                contact_designation = VALUES(contact_designation),
                working_hours = VALUES(working_hours),
                bank_name = VALUES(bank_name),
                account_name = VALUES(account_name),
                account_number = VALUES(account_number),
                ifsc_code = VALUES(ifsc_code),
                upi_id = VALUES(upi_id),
                receipt_header = VALUES(receipt_header),
                receipt_footer = VALUES(receipt_footer),
                logo_path = VALUES(logo_path),
                updated_by = VALUES(updated_by),
                updated_at = NOW()
        ");

        $profileStatement->execute([
            $businessId,
            $mainBranchId,
            $legalName ?: null,
            $registrationNumber ?: null,
            $gstin ?: null,
            $pan ?: null,
            $cin ?: null,
            $alternateMobile ?: null,
            $whatsapp ?: null,
            $supportEmail ?: null,
            $website ?: null,
            $addressLine2 ?: null,
            $district ?: null,
            $country,
            $contactPerson ?: null,
            $contactDesignation ?: null,
            $workingHours ?: null,
            $bankName ?: null,
            $accountName ?: null,
            $accountNumber ?: null,
            $ifscCode ?: null,
            $upiId ?: null,
            $receiptHeader ?: null,
            $receiptFooter ?: null,
            $logoPath ?: null,
            bp_user_id() ?: null,
        ]);

        $pdo->commit();

        if (function_exists('audit_log_write')) {
            try {
                audit_log_write($pdo, [
                    'action' => 'update',
                    'module' => 'business_settings',
                    'entity_type' => 'business_profile',
                    'entity_id' => $businessId,
                    'description' => 'Business profile and main branch details updated.',
                    'old_values' => [
                        'business_name' => $business['business_name'] ?? '',
                        'mobile' => $business['mobile'] ?? '',
                        'email' => $business['email'] ?? '',
                        'address' => $business['address'] ?? '',
                    ],
                    'new_values' => [
                        'business_name' => $businessName,
                        'mobile' => $mobile,
                        'email' => $email,
                        'address' => $address,
                        'main_branch_id' => $mainBranchId,
                    ],
                ]);
            } catch (Throwable $exception) {
                // Audit log failure must not block profile saving.
            }
        }

        bp_flash('success', 'Business profile and main branch details updated successfully.');
        header('Location: business-profile.php');
        exit;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    }
}

/* Reload after a failed save or normal page load. */
$businessStatement->execute([$businessId]);
$business = $businessStatement->fetch(PDO::FETCH_ASSOC) ?: $business;

$mainBranchStatement->execute([$businessId]);
$mainBranch = $mainBranchStatement->fetch(PDO::FETCH_ASSOC) ?: $mainBranch;

if (bp_table_exists($pdo, 'business_profile_settings')) {
    $profileStatement = $pdo->prepare('SELECT * FROM business_profile_settings WHERE business_id = ? LIMIT 1');
    $profileStatement->execute([$businessId]);
    $profile = $profileStatement->fetch(PDO::FETCH_ASSOC) ?: $profile;
}

$value = static function (string $profileKey, string $businessKey = '', string $branchKey = '') use ($profile, $business, $mainBranch): string {
    if ($profileKey !== '' && isset($profile[$profileKey]) && $profile[$profileKey] !== null && $profile[$profileKey] !== '') {
        return (string)$profile[$profileKey];
    }

    if ($businessKey !== '' && isset($business[$businessKey]) && $business[$businessKey] !== null) {
        return (string)$business[$businessKey];
    }

    if ($branchKey !== '' && isset($mainBranch[$branchKey]) && $mainBranch[$branchKey] !== null) {
        return (string)$mainBranch[$branchKey];
    }

    return '';
};

$logoPath = $value('logo_path', 'logo');
$pageTitle = 'Business Profile';
$pageHeading = 'Business Profile';
$csrfToken = bp_csrf_token();
$flash = $flash ?: bp_get_flash();

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>

    <main class="business-page-content business-profile-page">
        <section class="bp-page-head">
            <div>
                <h1><i class="bi bi-building-gear"></i> Business Profile</h1>
                <p>Edit the business, main branch, address, tax, bank and receipt details used across the application.</p>
            </div>

            <a href="index.php" class="bp-btn neutral">
                <i class="bi bi-arrow-left"></i>
                Settings Home
            </a>
        </section>

        <div class="bp-main-branch-notice">
            <i class="bi bi-geo-alt-fill"></i>
            <div>
                <strong>Main Branch Settings</strong>
                <span>
                    You are editing <?= bp_escape($mainBranch['branch_name'] ?? 'Main Branch') ?>.
                    This page is available only while logged in to the first/main branch.
                </span>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="bp-alert <?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
                <?= bp_escape($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="bp-alert error"><?= bp_escape($error) ?></div>
        <?php endif; ?>

        <?php if ($setupError !== ''): ?>
            <div class="bp-alert warning">
                Run <strong>business-profile-install.sql</strong> once before saving.
                <?= bp_escape($setupError) ?>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="bp-card" id="businessProfileForm">
            <input type="hidden" name="csrf_token" value="<?= bp_escape($csrfToken) ?>">

            <div class="bp-card-head">
                <div>
                    <h2><i class="bi bi-building-fill-check"></i> Business and Main Branch Details</h2>
                    <p>These values will be used in receipts, messages, reports and business documents.</p>
                </div>

                <button type="submit" class="bp-btn primary">
                    <i class="bi bi-check2-circle"></i>
                    Save Business Profile
                </button>
            </div>

            <nav class="bp-tabs" aria-label="Business profile sections">
                <button type="button" class="active" data-tab="identity"><i class="bi bi-building"></i> Identity</button>
                <button type="button" data-tab="contact"><i class="bi bi-telephone"></i> Address & Contact</button>
                <button type="button" data-tab="compliance"><i class="bi bi-file-earmark-check"></i> Tax & Registration</button>
                <button type="button" data-tab="bank"><i class="bi bi-bank"></i> Bank Details</button>
                <button type="button" data-tab="receipt"><i class="bi bi-receipt"></i> Receipt Details</button>
            </nav>

            <section class="bp-tab-panel active" data-panel="identity">
                <div class="bp-section-title">
                    <h3>Business Identity</h3>
                    <p>Basic business and main branch information.</p>
                </div>

                <div class="bp-grid two">
                    <div class="bp-field">
                        <label for="business_name">Business Display Name <span>*</span></label>
                        <input type="text" id="business_name" name="business_name" maxlength="150" required value="<?= bp_escape($business['business_name'] ?? '') ?>">
                    </div>

                    <div class="bp-field">
                        <label for="legal_name">Legal / Registered Name</label>
                        <input type="text" id="legal_name" name="legal_name" maxlength="190" value="<?= bp_escape($value('legal_name')) ?>" placeholder="SSVM CHITS AND FINANCE PVT. LTD.">
                    </div>

                    <div class="bp-field">
                        <label for="business_code">Business Code</label>
                        <input type="text" id="business_code" name="business_code" maxlength="50" value="<?= bp_escape($business['business_code'] ?? '') ?>">
                    </div>

                    <div class="bp-field">
                        <label for="owner_name">Owner / Director Name</label>
                        <input type="text" id="owner_name" name="owner_name" maxlength="100" value="<?= bp_escape($business['owner_name'] ?? '') ?>">
                    </div>

                    <div class="bp-field">
                        <label for="branch_name">Main Branch Name <span>*</span></label>
                        <input type="text" id="branch_name" name="branch_name" maxlength="150" required value="<?= bp_escape($mainBranch['branch_name'] ?? '') ?>">
                    </div>

                    <div class="bp-field">
                        <label for="branch_code">Main Branch Code</label>
                        <input type="text" id="branch_code" name="branch_code" maxlength="50" value="<?= bp_escape($mainBranch['branch_code'] ?? '') ?>">
                    </div>

                    <div class="bp-field">
                        <label for="contact_person">Contact Person</label>
                        <input type="text" id="contact_person" name="contact_person" maxlength="190" value="<?= bp_escape($value('contact_person')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="contact_designation">Contact Designation</label>
                        <input type="text" id="contact_designation" name="contact_designation" maxlength="120" value="<?= bp_escape($value('contact_designation')) ?>" placeholder="Managing Director / Branch Manager">
                    </div>

                    <div class="bp-field full">
                        <label for="business_logo">Business Logo</label>
                        <div class="bp-logo-row">
                            <div class="bp-logo-preview" id="logoPreview">
                                <?php if ($logoPath !== ''): ?>
                                    <img src="<?= bp_escape(bp_profile_logo_url($logoPath)) ?>" alt="Business logo">
                                <?php else: ?>
                                    <i class="bi bi-image"></i>
                                <?php endif; ?>
                            </div>

                            <div class="bp-logo-controls">
                                <input type="file" id="business_logo" name="business_logo" accept="image/jpeg,image/png,image/webp">
                                <small>JPG, PNG or WEBP. Maximum file size: 3 MB.</small>

                                <?php if ($logoPath !== ''): ?>
                                    <label class="bp-checkbox">
                                        <input type="checkbox" name="remove_logo" value="1">
                                        Remove current logo
                                    </label>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="bp-tab-panel" data-panel="contact">
                <div class="bp-section-title">
                    <h3>Address and Contact</h3>
                    <p>Main branch address and communication details.</p>
                </div>

                <div class="bp-grid two">
                    <div class="bp-field">
                        <label for="mobile">Primary Mobile</label>
                        <input type="tel" id="mobile" name="mobile" maxlength="30" value="<?= bp_escape($value('', 'mobile', 'mobile')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="alternate_mobile">Alternate Mobile</label>
                        <input type="tel" id="alternate_mobile" name="alternate_mobile" maxlength="30" value="<?= bp_escape($value('alternate_mobile')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="whatsapp">WhatsApp Number</label>
                        <input type="tel" id="whatsapp" name="whatsapp" maxlength="30" value="<?= bp_escape($value('whatsapp')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="working_hours">Working Hours</label>
                        <input type="text" id="working_hours" name="working_hours" maxlength="190" value="<?= bp_escape($value('working_hours')) ?>" placeholder="Monday to Saturday, 9:30 AM to 6:30 PM">
                    </div>

                    <div class="bp-field">
                        <label for="email">Business Email</label>
                        <input type="email" id="email" name="email" maxlength="190" value="<?= bp_escape($business['email'] ?? '') ?>">
                    </div>

                    <div class="bp-field">
                        <label for="support_email">Support Email</label>
                        <input type="email" id="support_email" name="support_email" maxlength="190" value="<?= bp_escape($value('support_email')) ?>">
                    </div>

                    <div class="bp-field full">
                        <label for="website">Website</label>
                        <input type="text" id="website" name="website" maxlength="255" value="<?= bp_escape($value('website')) ?>" placeholder="https://www.example.com">
                    </div>

                    <div class="bp-field full">
                        <label for="address">Address Line 1</label>
                        <textarea id="address" name="address" rows="3" maxlength="1000"><?= bp_escape($value('', 'address', 'address')) ?></textarea>
                    </div>

                    <div class="bp-field full">
                        <label for="address_line2">Address Line 2 / Landmark</label>
                        <input type="text" id="address_line2" name="address_line2" maxlength="255" value="<?= bp_escape($value('address_line2')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="city">City / Town</label>
                        <input type="text" id="city" name="city" maxlength="120" value="<?= bp_escape($value('', 'city', 'city')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="district">District</label>
                        <input type="text" id="district" name="district" maxlength="120" value="<?= bp_escape($value('district')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="state">State</label>
                        <input type="text" id="state" name="state" maxlength="120" value="<?= bp_escape($value('', 'state', 'state')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="pincode">Pincode</label>
                        <input type="text" id="pincode" name="pincode" maxlength="20" value="<?= bp_escape($value('', 'pincode', 'pincode')) ?>">
                    </div>

                    <div class="bp-field full">
                        <label for="country">Country</label>
                        <input type="text" id="country" name="country" maxlength="120" value="<?= bp_escape($value('country') ?: 'India') ?>">
                    </div>
                </div>
            </section>

            <section class="bp-tab-panel" data-panel="compliance">
                <div class="bp-section-title">
                    <h3>Tax and Registration</h3>
                    <p>Optional statutory information for receipts and official documents.</p>
                </div>

                <div class="bp-grid two">
                    <div class="bp-field">
                        <label for="registration_number">Business Registration Number</label>
                        <input type="text" id="registration_number" name="registration_number" maxlength="100" value="<?= bp_escape($value('registration_number')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="gstin">GSTIN</label>
                        <input type="text" id="gstin" name="gstin" maxlength="30" value="<?= bp_escape($value('gstin')) ?>" style="text-transform:uppercase">
                    </div>

                    <div class="bp-field">
                        <label for="pan">PAN</label>
                        <input type="text" id="pan" name="pan" maxlength="20" value="<?= bp_escape($value('pan')) ?>" style="text-transform:uppercase">
                    </div>

                    <div class="bp-field">
                        <label for="cin">CIN</label>
                        <input type="text" id="cin" name="cin" maxlength="30" value="<?= bp_escape($value('cin')) ?>" style="text-transform:uppercase">
                    </div>
                </div>
            </section>

            <section class="bp-tab-panel" data-panel="bank">
                <div class="bp-section-title">
                    <h3>Bank and UPI Details</h3>
                    <p>Optional payment details for receipts and customer communication.</p>
                </div>

                <div class="bp-grid two">
                    <div class="bp-field">
                        <label for="bank_name">Bank Name</label>
                        <input type="text" id="bank_name" name="bank_name" maxlength="190" value="<?= bp_escape($value('bank_name')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="account_name">Account Name</label>
                        <input type="text" id="account_name" name="account_name" maxlength="190" value="<?= bp_escape($value('account_name')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="account_number">Account Number</label>
                        <input type="text" id="account_number" name="account_number" maxlength="100" value="<?= bp_escape($value('account_number')) ?>">
                    </div>

                    <div class="bp-field">
                        <label for="ifsc_code">IFSC Code</label>
                        <input type="text" id="ifsc_code" name="ifsc_code" maxlength="30" value="<?= bp_escape($value('ifsc_code')) ?>" style="text-transform:uppercase">
                    </div>

                    <div class="bp-field full">
                        <label for="upi_id">UPI ID</label>
                        <input type="text" id="upi_id" name="upi_id" maxlength="190" value="<?= bp_escape($value('upi_id')) ?>" placeholder="business@upi">
                    </div>
                </div>
            </section>

            <section class="bp-tab-panel" data-panel="receipt">
                <div class="bp-section-title">
                    <h3>Receipt and Message Details</h3>
                    <p>Common business text used in collection receipts, investment receipts and WhatsApp messages.</p>
                </div>

                <div class="bp-grid one">
                    <div class="bp-field">
                        <label for="receipt_header">Receipt Header</label>
                        <input type="text" id="receipt_header" name="receipt_header" maxlength="255" value="<?= bp_escape($value('receipt_header')) ?>" placeholder="SSVM CHITS AND FINANCE PVT. LTD.">
                    </div>

                    <div class="bp-field">
                        <label for="receipt_footer">Receipt Footer / Thank You Message</label>
                        <textarea id="receipt_footer" name="receipt_footer" rows="5" maxlength="2000" placeholder="Thank you for your business."><?= bp_escape($value('receipt_footer')) ?></textarea>
                    </div>
                </div>

                <div class="bp-receipt-preview">
                    <div class="bp-preview-logo">
                        <?php if ($logoPath !== ''): ?>
                            <img src="<?= bp_escape(bp_profile_logo_url($logoPath)) ?>" alt="Business logo">
                        <?php else: ?>
                            <i class="bi bi-building"></i>
                        <?php endif; ?>
                    </div>
                    <div>
                        <strong id="previewBusinessName"><?= bp_escape($business['business_name'] ?? '') ?></strong>
                        <span id="previewAddress"><?= bp_escape(trim(($business['address'] ?? '') . ' ' . ($business['city'] ?? '') . ' ' . ($business['state'] ?? '') . ' ' . ($business['pincode'] ?? ''))) ?></span>
                        <small id="previewContact"><?= bp_escape(trim(($business['mobile'] ?? '') . ' · ' . ($business['email'] ?? ''))) ?></small>
                    </div>
                </div>
            </section>

            <div class="bp-form-actions">
                <a href="index.php" class="bp-btn neutral">Cancel</a>
                <button type="submit" class="bp-btn primary">
                    <i class="bi bi-shield-check"></i>
                    Save Business Profile
                </button>
            </div>
        </form>
    </main>

    <style>
        .bp-page-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:14px}.bp-page-head h1{margin:0;color:var(--heading);font-size:var(--page-heading-size,23px);font-weight:800;letter-spacing:-.025em}.bp-page-head h1 i{margin-right:7px;color:var(--primary)}.bp-page-head p{margin:6px 0 0;color:var(--secondary);font-size:var(--paragraph-size,11px)}.bp-btn{min-height:38px;display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:8px 12px;color:var(--secondary);background:var(--card-bg);border:1px solid var(--border);border-radius:var(--button-radius);cursor:pointer;text-decoration:none;font-size:var(--button-text-size,10px);font-weight:750}.bp-btn.primary{color:#fff;background:var(--primary);border-color:var(--primary)}.bp-btn.neutral{color:var(--secondary);background:var(--card-bg)}.bp-main-branch-notice{display:flex;align-items:center;gap:11px;margin-bottom:14px;padding:12px 14px;color:#1769f6;background:#eaf2ff;border:1px solid #c8dcff;border-radius:var(--card-radius)}.bp-main-branch-notice>i{font-size:20px}.bp-main-branch-notice strong,.bp-main-branch-notice span{display:block}.bp-main-branch-notice strong{font-size:11px}.bp-main-branch-notice span{margin-top:3px;font-size:10px}.bp-alert{margin-bottom:14px;padding:11px 13px;border:1px solid;border-radius:var(--card-radius);font-size:11px}.bp-alert.success{color:#087a43;background:#e8f8ef;border-color:#b8e7cc}.bp-alert.error{color:#b42318;background:#fee9e7;border-color:#f6c4bf}.bp-alert.warning{color:#8a5a00;background:#fff7df;border-color:#f1d58a}.bp-card{overflow:hidden;background:var(--content-card-bg,var(--card-bg));border:1px solid var(--border);border-radius:var(--card-radius);box-shadow:var(--card-shadow)}.bp-card-head{min-height:64px;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;background:var(--content-card-header-bg,var(--card-bg));border-bottom:1px solid var(--border)}.bp-card-head h2{margin:0;color:var(--heading);font-size:var(--section-heading-size,14px);font-weight:800}.bp-card-head h2 i{margin-right:6px;color:var(--primary)}.bp-card-head p{margin:5px 0 0;color:var(--muted);font-size:var(--paragraph-size,11px)}.bp-tabs{display:flex;gap:5px;padding:10px 12px;overflow-x:auto;background:color-mix(in srgb,var(--page-bg) 58%,var(--card-bg));border-bottom:1px solid var(--border)}.bp-tabs button{min-height:36px;display:inline-flex;align-items:center;gap:6px;padding:7px 11px;color:var(--secondary);white-space:nowrap;background:var(--card-bg);border:1px solid var(--border);border-radius:8px;cursor:pointer;font-size:10px;font-weight:700}.bp-tabs button.active{color:#fff;background:var(--primary);border-color:var(--primary)}.bp-tab-panel{display:none;padding:17px}.bp-tab-panel.active{display:block}.bp-section-title{margin-bottom:15px}.bp-section-title h3{margin:0;color:var(--heading);font-size:13px;font-weight:800}.bp-section-title p{margin:4px 0 0;color:var(--muted);font-size:10px}.bp-grid{display:grid;gap:13px}.bp-grid.two{grid-template-columns:repeat(2,minmax(0,1fr))}.bp-grid.one{grid-template-columns:1fr}.bp-field.full{grid-column:1/-1}.bp-field label{display:block;margin-bottom:7px;color:var(--secondary);font-size:var(--label-size,10px);font-weight:750}.bp-field label span{color:var(--danger)}.bp-field input,.bp-field textarea{width:100%;min-width:0;padding:9px 10px;color:var(--input-text);background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--input-radius);outline:0;box-sizing:border-box;font-size:var(--label-size,10px)}.bp-field input{min-height:42px}.bp-field textarea{resize:vertical;line-height:1.5}.bp-field input:focus,.bp-field textarea:focus{border-color:var(--input-focus);box-shadow:0 0 0 3px color-mix(in srgb,var(--input-focus) 11%,transparent)}.bp-logo-row{display:flex;align-items:center;gap:14px;padding:12px;background:color-mix(in srgb,var(--page-bg) 62%,var(--card-bg));border:1px solid var(--border);border-radius:10px}.bp-logo-preview{flex:0 0 108px;width:108px;height:86px;display:grid;place-items:center;overflow:hidden;color:var(--muted);background:var(--card-bg);border:1px dashed var(--border);border-radius:9px;font-size:25px}.bp-logo-preview img{width:100%;height:100%;object-fit:contain}.bp-logo-controls{display:grid;gap:7px}.bp-logo-controls small{color:var(--muted);font-size:9px}.bp-checkbox{display:flex!important;align-items:center;gap:7px;margin:0!important;cursor:pointer}.bp-checkbox input{width:16px!important;min-height:16px!important;height:16px!important;accent-color:var(--primary)}.bp-receipt-preview{display:flex;align-items:center;gap:13px;margin-top:16px;padding:15px;background:color-mix(in srgb,var(--page-bg) 62%,var(--card-bg));border:1px solid var(--border);border-radius:11px}.bp-preview-logo{flex:0 0 66px;width:66px;height:66px;display:grid;place-items:center;overflow:hidden;color:var(--primary);background:var(--card-bg);border:1px solid var(--border);border-radius:10px;font-size:24px}.bp-preview-logo img{width:100%;height:100%;object-fit:contain}.bp-receipt-preview strong,.bp-receipt-preview span,.bp-receipt-preview small{display:block}.bp-receipt-preview strong{color:var(--heading);font-size:13px}.bp-receipt-preview span{margin-top:4px;color:var(--secondary);font-size:10px}.bp-receipt-preview small{margin-top:4px;color:var(--muted);font-size:9px}.bp-form-actions{display:flex;justify-content:flex-end;gap:8px;padding:14px 16px;border-top:1px solid var(--border)}@media(max-width:760px){.bp-page-head,.bp-card-head{align-items:stretch;flex-direction:column}.bp-page-head .bp-btn,.bp-card-head .bp-btn,.bp-form-actions .bp-btn{width:100%}.bp-grid.two{grid-template-columns:1fr}.bp-field.full{grid-column:auto}.bp-logo-row{align-items:stretch;flex-direction:column}.bp-logo-preview{width:100%;height:120px}.bp-form-actions{flex-direction:column-reverse}}
    </style>

    <script>
    (function(){
        'use strict';
        var tabs=document.querySelectorAll('.bp-tabs [data-tab]');
        var panels=document.querySelectorAll('.bp-tab-panel[data-panel]');
        tabs.forEach(function(tab){tab.addEventListener('click',function(){var key=tab.getAttribute('data-tab');tabs.forEach(function(item){item.classList.toggle('active',item===tab)});panels.forEach(function(panel){panel.classList.toggle('active',panel.getAttribute('data-panel')===key)})})});
        var fileInput=document.getElementById('business_logo');
        var logoPreview=document.getElementById('logoPreview');
        if(fileInput&&logoPreview){fileInput.addEventListener('change',function(){var file=fileInput.files&&fileInput.files[0];if(!file){return}if(!/^image\/(jpeg|png|webp)$/.test(file.type)){window.alert('Select a JPG, PNG or WEBP image.');fileInput.value='';return}if(file.size>3*1024*1024){window.alert('Logo must be 3 MB or smaller.');fileInput.value='';return}var reader=new FileReader();reader.onload=function(event){logoPreview.innerHTML='<img src="'+event.target.result+'" alt="Business logo preview">'};reader.readAsDataURL(file)})}
        var businessName=document.getElementById('business_name');
        var address=document.getElementById('address');
        var city=document.getElementById('city');
        var state=document.getElementById('state');
        var pincode=document.getElementById('pincode');
        var mobile=document.getElementById('mobile');
        var email=document.getElementById('email');
        function updatePreview(){var name=document.getElementById('previewBusinessName');var addressBox=document.getElementById('previewAddress');var contact=document.getElementById('previewContact');if(name){name.textContent=businessName.value||'Business Name'}if(addressBox){addressBox.textContent=[address.value,city.value,state.value,pincode.value].filter(Boolean).join(', ')}if(contact){contact.textContent=[mobile.value,email.value].filter(Boolean).join(' · ')}}
        [businessName,address,city,state,pincode,mobile,email].forEach(function(input){if(input){input.addEventListener('input',updatePreview)}});
    })();
    </script>

    <?php
    $settingsStyle = __DIR__ . '/_styles.php';
    if (is_file($settingsStyle)) {
        include $settingsStyle;
    }
    ?>
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
