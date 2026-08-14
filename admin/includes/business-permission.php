<?php
if (!function_exists('business_permission_cache')) {
    function business_permission_cache(PDO $pdo): array
    {
        if (!empty($_SESSION['business_is_admin'])) {
            return ['*' => 1];
        }

        $roleId = (int)($_SESSION['business_role_id'] ?? 0);
        $businessId = (int)($_SESSION['business_id'] ?? 0);

        if (
            isset($_SESSION['business_permissions']) &&
            is_array($_SESSION['business_permissions']) &&
            (int)($_SESSION['business_permissions_role_id'] ?? 0) === $roleId &&
            (int)($_SESSION['business_permissions_business_id'] ?? 0) === $businessId
        ) {
            return $_SESSION['business_permissions'];
        }

        $permissions = [];

        if ($roleId > 0 && $businessId > 0) {
            try {
                $statement = $pdo->prepare('SELECT p.permission_key, rp.access_value FROM role_permissions rp INNER JOIN permissions p ON p.id = rp.permission_id INNER JOIN roles r ON r.id = rp.role_id WHERE rp.role_id = ? AND r.business_id = ? AND r.status = 1');
                $statement->execute([$roleId, $businessId]);

                foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $permissions[(string)$row['permission_key']] = (int)$row['access_value'];
                }
            } catch (Throwable $exception) {
                $permissions = [];
            }
        }

        $_SESSION['business_permissions'] = $permissions;
        $_SESSION['business_permissions_role_id'] = $roleId;
        $_SESSION['business_permissions_business_id'] = $businessId;
        return $permissions;
    }
}

if (!function_exists('business_can')) {
    function business_can(PDO $pdo, string $permissionKey): bool
    {
        if (!empty($_SESSION['business_is_admin'])) {
            return true;
        }

        $permissions = business_permission_cache($pdo);
        return !empty($permissions['*']) || !empty($permissions[$permissionKey]);
    }
}

if (!function_exists('business_can_any')) {
    function business_can_any(PDO $pdo, array $permissionKeys): bool
    {
        foreach ($permissionKeys as $permissionKey) {
            if (business_can($pdo, (string)$permissionKey)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('business_require_permission')) {
    function business_require_permission(PDO $pdo, string $permissionKey): void
    {
        if (!business_can($pdo, $permissionKey)) {
            http_response_code(403);
            die('Access denied. Missing permission: ' . htmlspecialchars($permissionKey, ENT_QUOTES, 'UTF-8'));
        }
    }
}

if (!function_exists('business_clear_permission_cache')) {
    function business_clear_permission_cache(): void
    {
        unset(
            $_SESSION['business_permissions'],
            $_SESSION['business_permissions_role_id'],
            $_SESSION['business_permissions_business_id']
        );
    }
}

if (!function_exists('business_route_permission')) {
    function business_route_permission(?string $scriptName = null): ?string
    {
        $path = strtolower(str_replace('\\', '/', $scriptName ?? ($_SERVER['SCRIPT_NAME'] ?? '')));
        $file = basename($path);

        $exact = [
            'dashboard.php' => 'dashboard.view',
            'booking_customer.php' => 'booking_customers.view',
            'customer.php' => 'customers.view',
            'cibil_score.php' => 'cibil.view',
            'chit_schemes.php' => 'schemes.view',
            'collection-history.php' => 'collections.view',
            'pending-collection-list.php' => 'pending_collections.view',
            'updated_chit_taken_info.php' => 'bidding.view',
            'a-payment-collect.php' => 'payments.view',
            'tbl_pay.php' => 'payment_options.view',
            'bid_info_sms.php' => 'bidding_sms.view',
            'call_report.php' => 'call_reports.view',
            'telecaller_report.php' => 'telecaller_reports.view',
            'collection_staff_report.php' => 'collection_staff_reports.view',
            'customers_scheme_list.php' => 'reports.customers',
            'view_schemes.php' => 'reports.schemes',
            'schemes_report.php' => 'reports.scheme_chit',
            'chit_wise_report.php' => 'reports.pending',
            'full-report.php' => 'reports.full',
            'daily_report.php' => 'reports.daily_payment',
            'call_list.php' => 'reports.calls',
            'settlementlist.php' => 'reports.settlement',
            'db_backup.php' => 'backup.manage',
            'new_scheme_msg.php' => 'scheme_messages.view',
            'auditor_log.php' => 'auditor_log.view',
        ];

        if (isset($exact[$file])) {
            return $exact[$file];
        }

        $settingsMap = [
            '/admin/settings/branches.php' => 'branches.view',
            '/admin/settings/users.php' => 'users.view',
            '/admin/settings/roles.php' => 'roles.view',
            '/admin/settings/role-permissions.php' => 'roles.manage_permissions',
            '/admin/settings/permissions.php' => 'permissions.view',
            '/admin/settings/theme.php' => 'theme.manage',
            '/admin/settings/index.php' => 'settings.manage',
        ];

        foreach ($settingsMap as $needle => $permission) {
            if (strpos($path, $needle) !== false) {
                return $permission;
            }
        }

        $moduleMap = [
            '/admin/customers/' => 'customers',
            '/admin/schemes/' => 'schemes',
            '/admin/bookings/' => 'booking_customers',
            '/admin/collections/' => 'collections',
            '/admin/reports/' => 'reports',
        ];

        foreach ($moduleMap as $needle => $module) {
            if (strpos($path, $needle) === false) {
                continue;
            }

            if (in_array($file, ['add.php', 'create.php'], true)) {
                return $module . '.create';
            }
            if (in_array($file, ['edit.php', 'update.php'], true)) {
                return $module . '.edit';
            }
            if (in_array($file, ['delete.php', 'remove.php'], true)) {
                return $module . '.delete';
            }
            if (strpos($file, 'export') !== false) {
                return $module . '.export';
            }
            return $module . '.view';
        }

        return null;
    }
}

if (!function_exists('business_enforce_current_route')) {
    function business_enforce_current_route(PDO $pdo): void
    {
        if (empty($_SESSION['business_user_id']) || empty($_SESSION['business_id'])) {
            return;
        }

        $permission = business_route_permission();
        if ($permission !== null) {
            business_require_permission($pdo, $permission);
        }
    }
}
