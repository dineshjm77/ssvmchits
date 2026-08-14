<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/business-auth.php';
require_once __DIR__ . '/../includes/business-permission.php';

business_login_check(true);

if (!function_exists('settings_escape')) {
    function settings_escape($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('settings_redirect')) {
    function settings_redirect(string $location): void
    {
        header('Location: ' . $location);
        exit;
    }
}

if (!function_exists('settings_flash')) {
    function settings_flash(string $type, string $message): void
    {
        $_SESSION['business_settings_flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

if (!function_exists('settings_get_flash')) {
    function settings_get_flash(): ?array
    {
        $flash = $_SESSION['business_settings_flash'] ?? null;
        unset($_SESSION['business_settings_flash']);
        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists('settings_csrf_token')) {
    function settings_csrf_token(): string
    {
        if (empty($_SESSION['business_settings_csrf'])) {
            $_SESSION['business_settings_csrf'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['business_settings_csrf'];
    }
}

if (!function_exists('settings_verify_csrf')) {
    function settings_verify_csrf(): void
    {
        $posted = (string)($_POST['csrf_token'] ?? '');
        $saved = (string)($_SESSION['business_settings_csrf'] ?? '');

        if ($posted === '' || $saved === '' || !hash_equals($saved, $posted)) {
            throw new RuntimeException('Your session token expired. Refresh the page and try again.');
        }
    }
}

if (!function_exists('settings_page_permission')) {
    function settings_page_permission(): ?string
    {
        $file = strtolower(basename($_SERVER['SCRIPT_NAME'] ?? ''));
        $map = [
            'branches.php' => 'branches.view',
            'users.php' => 'users.view',
            'roles.php' => 'roles.view',
            'role-permissions.php' => 'roles.manage_permissions',
            'permissions.php' => 'permissions.view',
            'theme.php' => 'theme.manage',
        ];
        return $map[$file] ?? null;
    }
}

if (!function_exists('settings_require_access')) {
    function settings_require_access(PDO $pdo): void
    {
        if (empty($_SESSION['business_is_admin']) && !business_user_has_all_branch_access()) {
            http_response_code(403);
            die('Only a business administrator or an all-branch manager can open business settings.');
        }

        if (!empty($_SESSION['business_is_admin'])) {
            return;
        }

        $permission = settings_page_permission();
        if ($permission !== null) {
            business_require_permission($pdo, $permission);
            return;
        }

        $settingsPermissions = [
            'settings.manage', 'branches.view', 'users.view', 'roles.view',
            'permissions.view', 'theme.manage'
        ];

        if (!business_can_any($pdo, $settingsPermissions)) {
            http_response_code(403);
            die('You do not have permission to open business settings.');
        }
    }
}

if (!function_exists('settings_scalar')) {
    function settings_scalar(PDO $pdo, string $sql, array $params = [], $default = 0)
    {
        try {
            $statement = $pdo->prepare($sql);
            $statement->execute($params);
            $value = $statement->fetchColumn();
            return ($value !== false && $value !== null) ? $value : $default;
        } catch (Throwable $exception) {
            return $default;
        }
    }
}

if (!function_exists('settings_rows')) {
    function settings_rows(PDO $pdo, string $sql, array $params = []): array
    {
        try {
            $statement = $pdo->prepare($sql);
            $statement->execute($params);
            return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $exception) {
            return [];
        }
    }
}

if (!function_exists('settings_row')) {
    function settings_row(PDO $pdo, string $sql, array $params = []): ?array
    {
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

if (!function_exists('settings_default_permissions')) {
    function settings_default_permissions(): array
    {
        return [
            'Dashboard' => [
                'dashboard.view' => 'View dashboard',
            ],
            'Booking Customers' => [
                'booking_customers.view' => 'View booked customers',
                'booking_customers.create' => 'Book a customer',
                'booking_customers.edit' => 'Edit customer bookings',
                'booking_customers.delete' => 'Delete customer bookings',
                'booking_customers.confirm' => 'Confirm customer bookings',
            ],
            'Customers' => [
                'customers.view' => 'View customers',
                'customers.create' => 'Create customers',
                'customers.edit' => 'Edit customers',
                'customers.delete' => 'Delete customers',
                'customers.export' => 'Export customers',
            ],
            'CIBIL Score' => [
                'cibil.view' => 'View CIBIL score details',
                'cibil.manage' => 'Create or update CIBIL score details',
            ],
            'Schemes' => [
                'schemes.view' => 'View schemes',
                'schemes.create' => 'Create schemes',
                'schemes.edit' => 'Edit schemes',
                'schemes.delete' => 'Delete schemes',
            ],
            'Collections' => [
                'collections.view' => 'View collection history',
                'collections.create' => 'Record collections',
                'collections.edit' => 'Edit collections',
                'collections.delete' => 'Delete collections',
                'collections.approve' => 'Approve collections',
                'collections.export' => 'Export collections',
            ],
            'Pending Collections' => [
                'pending_collections.view' => 'View pending collection list',
                'pending_collections.update' => 'Update pending collections',
                'pending_collections.export' => 'Export pending collections',
            ],
            'Bidding' => [
                'bidding.view' => 'View bidding details',
                'bidding.manage' => 'Create or update bidding details',
                'bidding.payment' => 'Update bidding payment',
                'bidding.settlement' => 'Manage bidding settlement',
            ],
            'Payments' => [
                'payments.view' => 'View payments',
                'payments.create' => 'Record payments',
                'payments.edit' => 'Edit payments',
                'payments.delete' => 'Delete payments',
            ],
            'Payment Options' => [
                'payment_options.view' => 'View payment options',
                'payment_options.manage' => 'Manage payment options',
            ],
            'Bidding SMS' => [
                'bidding_sms.view' => 'View bidding SMS page',
                'bidding_sms.send' => 'Send bidding information SMS',
            ],
            'Call Reports' => [
                'call_reports.view' => 'View call report',
                'call_reports.manage' => 'Create or update call report',
                'call_reports.export' => 'Export call report',
            ],
            'Telecaller Reports' => [
                'telecaller_reports.view' => 'View telecaller report',
                'telecaller_reports.export' => 'Export telecaller report',
            ],
            'Collection Staff Reports' => [
                'collection_staff_reports.view' => 'View collection staff report',
                'collection_staff_reports.export' => 'Export collection staff report',
            ],
            'Reports' => [
                'reports.view' => 'View reports menu',
                'reports.customers' => 'View customer-wise report',
                'reports.schemes' => 'View scheme-wise report',
                'reports.scheme_chit' => 'View scheme and chit report',
                'reports.pending' => 'View pending report',
                'reports.full' => 'View full report',
                'reports.daily_payment' => 'View daily payment list',
                'reports.calls' => 'View call list report',
                'reports.settlement' => 'View settlement report',
                'reports.export' => 'Export reports',
            ],
            'Users' => [
                'users.view' => 'View users',
                'users.create' => 'Create users',
                'users.edit' => 'Edit users',
                'users.status' => 'Activate or deactivate users',
                'users.reset_password' => 'Reset user passwords',
            ],
            'Roles' => [
                'roles.view' => 'View roles',
                'roles.create' => 'Create roles',
                'roles.edit' => 'Edit roles',
                'roles.status' => 'Activate or deactivate roles',
                'roles.manage_permissions' => 'Assign role permissions',
            ],
            'Branches' => [
                'branches.view' => 'View branches',
                'branches.create' => 'Create branches',
                'branches.edit' => 'Edit branches',
                'branches.status' => 'Activate or deactivate branches',
            ],
            'Permissions' => [
                'permissions.view' => 'View permission catalogue',
                'permissions.sync' => 'Synchronize default permissions',
            ],
            'Settings' => [
                'settings.manage' => 'Open business settings home',
                'theme.manage' => 'Manage business, branch and role themes',
            ],
            'Backup' => [
                'backup.manage' => 'Create and download database backups',
            ],
            'Scheme Messages' => [
                'scheme_messages.view' => 'View new scheme message page',
                'scheme_messages.send' => 'Send new scheme messages',
            ],
            'Auditor Log' => [
                'auditor_log.view' => 'View auditor log',
                'auditor_log.export' => 'Export auditor log',
            ],
        ];
    }
}

if (!function_exists('settings_sync_permissions')) {
    function settings_sync_permissions(PDO $pdo): void
    {
        $statement = $pdo->prepare('
            INSERT INTO permissions (module_name, permission_key)
            SELECT ?, ?
            WHERE NOT EXISTS (
                SELECT 1 FROM permissions WHERE permission_key = ?
            )
        ');

        foreach (settings_default_permissions() as $module => $permissions) {
            foreach ($permissions as $key => $label) {
                $statement->execute([$module, $key, $key]);
            }
        }
    }
}

if (!function_exists('settings_business_branches')) {
    function settings_business_branches(PDO $pdo, bool $activeOnly = false): array
    {
        $sql = '
            SELECT id, branch_code, branch_name, mobile, address, city, state, pincode, status,
                   created_at, updated_at
            FROM branches
            WHERE business_id = ?
        ';

        if ($activeOnly) {
            $sql .= " AND status = 'Active' ";
        }

        $sql .= ' ORDER BY branch_name ASC ';
        return settings_rows($pdo, $sql, [business_current_id()]);
    }
}

if (!function_exists('settings_business_roles')) {
    function settings_business_roles(PDO $pdo, bool $activeOnly = false): array
    {
        $sql = '
            SELECT r.*,
                   (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id AND u.business_id = r.business_id) AS user_count,
                   (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id AND rp.access_value = 1) AS permission_count
            FROM roles r
            WHERE r.business_id = ?
        ';

        if ($activeOnly) {
            $sql .= ' AND r.status = 1 ';
        }

        $sql .= ' ORDER BY r.is_system_role DESC, r.role_name ASC ';
        return settings_rows($pdo, $sql, [business_current_id()]);
    }
}

if (!function_exists('settings_require_role')) {
    function settings_require_role(PDO $pdo, int $roleId): array
    {
        $role = settings_row(
            $pdo,
            'SELECT * FROM roles WHERE id = ? AND business_id = ? LIMIT 1',
            [$roleId, business_current_id()]
        );

        if (!$role) {
            throw new RuntimeException('The selected role does not belong to this business.');
        }

        return $role;
    }
}

if (!function_exists('settings_require_branch')) {
    function settings_require_branch(PDO $pdo, int $branchId): array
    {
        $branch = settings_row(
            $pdo,
            'SELECT * FROM branches WHERE id = ? AND business_id = ? LIMIT 1',
            [$branchId, business_current_id()]
        );

        if (!$branch) {
            throw new RuntimeException('The selected branch does not belong to this business.');
        }

        return $branch;
    }
}

if (!function_exists('settings_clear_permission_cache')) {
    function settings_clear_permission_cache(): void
    {
        business_clear_permission_cache();
    }
}

settings_require_access($pdo);
settings_sync_permissions($pdo);

$settingsCsrfToken = settings_csrf_token();
$settingsFlash = settings_get_flash();
