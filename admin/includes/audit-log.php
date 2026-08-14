<?php
/**
 * Shared audit-log writer for the SSVM business workspace.
 *
 * Usage:
 *
 * require_once __DIR__ . '/includes/audit-log.php';
 *
 * audit_log_write($pdo, array(
 *     'action' => 'update',
 *     'module' => 'customers',
 *     'entity_type' => 'customer',
 *     'entity_id' => $customerId,
 *     'description' => 'Customer details updated.',
 *     'old_values' => $oldRow,
 *     'new_values' => $newRow
 * ));
 */

if (!function_exists('audit_log_table_install')) {
    function audit_log_table_install(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `business_audit_logs` (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `business_id` bigint(20) UNSIGNED NOT NULL,
                `branch_id` bigint(20) UNSIGNED DEFAULT NULL,
                `user_id` bigint(20) UNSIGNED DEFAULT NULL,
                `user_name` varchar(190) DEFAULT NULL,
                `user_role` varchar(190) DEFAULT NULL,
                `action` varchar(60) NOT NULL,
                `module` varchar(120) NOT NULL,
                `entity_type` varchar(120) DEFAULT NULL,
                `entity_id` varchar(190) DEFAULT NULL,
                `description` text DEFAULT NULL,
                `old_values` longtext DEFAULT NULL,
                `new_values` longtext DEFAULT NULL,
                `metadata` longtext DEFAULT NULL,
                `ip_address` varchar(64) DEFAULT NULL,
                `user_agent` varchar(500) DEFAULT NULL,
                `request_method` varchar(20) DEFAULT NULL,
                `request_uri` varchar(1000) DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_bal_business_branch_date`
                    (`business_id`, `branch_id`, `created_at`),
                KEY `idx_bal_business_user`
                    (`business_id`, `user_id`, `created_at`),
                KEY `idx_bal_business_action`
                    (`business_id`, `action`, `created_at`),
                KEY `idx_bal_business_module`
                    (`business_id`, `module`, `created_at`),
                KEY `idx_bal_entity`
                    (`business_id`, `entity_type`, `entity_id`)
            ) ENGINE=InnoDB
              DEFAULT CHARSET=utf8mb4
              COLLATE=utf8mb4_unicode_ci
        ");
    }
}

if (!function_exists('audit_log_business_id')) {
    function audit_log_business_id(): int
    {
        return function_exists('business_current_id')
            ? (int)business_current_id()
            : (int)($_SESSION['business_id'] ?? 0);
    }
}

if (!function_exists('audit_log_branch_id')) {
    function audit_log_branch_id(): int
    {
        return function_exists('business_current_branch_id')
            ? (int)business_current_branch_id()
            : (int)($_SESSION['branch_id'] ?? 0);
    }
}

if (!function_exists('audit_log_user_id')) {
    function audit_log_user_id(): int
    {
        $candidates = array(
            $_SESSION['business_user']['id'] ?? 0,
            $_SESSION['user']['id'] ?? 0,
            $_SESSION['user_id'] ?? 0,
            $_SESSION['id'] ?? 0
        );

        foreach ($candidates as $candidate) {
            if ((int)$candidate > 0) {
                return (int)$candidate;
            }
        }

        return 0;
    }
}

if (!function_exists('audit_log_user_name')) {
    function audit_log_user_name(): string
    {
        $candidates = array(
            $_SESSION['business_user']['name'] ?? '',
            $_SESSION['user']['name'] ?? '',
            $_SESSION['name'] ?? '',
            $_SESSION['username'] ?? ''
        );

        foreach ($candidates as $candidate) {
            $candidate = trim((string)$candidate);

            if ($candidate !== '') {
                return $candidate;
            }
        }

        return 'System';
    }
}

if (!function_exists('audit_log_user_role')) {
    function audit_log_user_role(): string
    {
        $candidates = array(
            $_SESSION['business_user']['role_name'] ?? '',
            $_SESSION['user']['role_name'] ?? '',
            $_SESSION['role_name'] ?? '',
            $_SESSION['role'] ?? ''
        );

        foreach ($candidates as $candidate) {
            $candidate = trim((string)$candidate);

            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }
}

if (!function_exists('audit_log_client_ip')) {
    function audit_log_client_ip(): string
    {
        $keys = array(
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR'
        );

        foreach ($keys as $key) {
            $value = trim((string)($_SERVER[$key] ?? ''));

            if ($value === '') {
                continue;
            }

            if ($key === 'HTTP_X_FORWARDED_FOR') {
                $value = trim(explode(',', $value)[0] ?? '');
            }

            return substr($value, 0, 64);
        }

        return '';
    }
}

if (!function_exists('audit_log_json')) {
    function audit_log_json($value): ?string
    {
        if ($value === null || $value === '' || $value === array()) {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return json_encode(
                    $decoded,
                    JSON_UNESCAPED_UNICODE |
                    JSON_UNESCAPED_SLASHES |
                    JSON_INVALID_UTF8_SUBSTITUTE
                );
            }

            return json_encode(
                array('value' => $value),
                JSON_UNESCAPED_UNICODE |
                JSON_UNESCAPED_SLASHES |
                JSON_INVALID_UTF8_SUBSTITUTE
            );
        }

        return json_encode(
            $value,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}

if (!function_exists('audit_log_write')) {
    function audit_log_write(PDO $pdo, array $data): int
    {
        audit_log_table_install($pdo);

        $businessId = isset($data['business_id'])
            ? (int)$data['business_id']
            : audit_log_business_id();

        if ($businessId <= 0) {
            return 0;
        }

        $branchId = array_key_exists('branch_id', $data)
            ? (int)$data['branch_id']
            : audit_log_branch_id();

        $userId = array_key_exists('user_id', $data)
            ? (int)$data['user_id']
            : audit_log_user_id();

        $action = strtolower(trim((string)($data['action'] ?? 'view')));
        $module = strtolower(trim((string)($data['module'] ?? 'system')));

        if ($action === '') {
            $action = 'view';
        }

        if ($module === '') {
            $module = 'system';
        }

        $statement = $pdo->prepare("
            INSERT INTO business_audit_logs (
                business_id,
                branch_id,
                user_id,
                user_name,
                user_role,
                action,
                module,
                entity_type,
                entity_id,
                description,
                old_values,
                new_values,
                metadata,
                ip_address,
                user_agent,
                request_method,
                request_uri,
                created_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
            )
        ");

        $statement->execute(array(
            $businessId,
            $branchId > 0 ? $branchId : null,
            $userId > 0 ? $userId : null,
            trim((string)($data['user_name'] ?? audit_log_user_name())),
            trim((string)($data['user_role'] ?? audit_log_user_role())),
            substr($action, 0, 60),
            substr($module, 0, 120),
            trim((string)($data['entity_type'] ?? '')),
            trim((string)($data['entity_id'] ?? '')),
            trim((string)($data['description'] ?? '')),
            audit_log_json($data['old_values'] ?? null),
            audit_log_json($data['new_values'] ?? null),
            audit_log_json($data['metadata'] ?? null),
            audit_log_client_ip(),
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            substr((string)($_SERVER['REQUEST_METHOD'] ?? ''), 0, 20),
            substr((string)($_SERVER['REQUEST_URI'] ?? ''), 0, 1000)
        ));

        return (int)$pdo->lastInsertId();
    }
}
