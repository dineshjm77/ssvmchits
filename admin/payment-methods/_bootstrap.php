<?php
require_once __DIR__ . "/../includes/business-auth.php";
require_once __DIR__ . "/../includes/business-permission.php";

business_login_check(true);

if (!function_exists("payment_method_escape")) {
    function payment_method_escape($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

if (!function_exists("payment_method_redirect")) {
    function payment_method_redirect(string $location): void
    {
        header("Location: " . $location);
        exit;
    }
}

if (!function_exists("payment_method_flash")) {
    function payment_method_flash(string $type, string $message): void
    {
        $_SESSION["payment_method_flash"] = [
            "type" => $type,
            "message" => $message
        ];
    }
}

if (!function_exists("payment_method_get_flash")) {
    function payment_method_get_flash(): ?array
    {
        $flash = $_SESSION["payment_method_flash"] ?? null;
        unset($_SESSION["payment_method_flash"]);

        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists("payment_method_columns")) {
    function payment_method_columns(PDO $pdo, string $table): array
    {
        $columns = [];

        try {
            $safeTable = str_replace("`", "``", $table);
            $rows = $pdo->query("SHOW COLUMNS FROM `{$safeTable}`")
                ->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $columns[(string)$row["Field"]] = $row;
            }
        } catch (Throwable $exception) {
            return [];
        }

        return $columns;
    }
}

if (!function_exists("payment_method_indexes")) {
    function payment_method_indexes(PDO $pdo, string $table): array
    {
        $indexes = [];

        try {
            $safeTable = str_replace("`", "``", $table);
            $rows = $pdo->query("SHOW INDEX FROM `{$safeTable}`")
                ->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $indexes[(string)$row["Key_name"]] = true;
            }
        } catch (Throwable $exception) {
            return [];
        }

        return $indexes;
    }
}

if (!function_exists("payment_method_ensure_schema")) {
    function payment_method_ensure_schema(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `payment_methods` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `business_id` BIGINT NOT NULL DEFAULT 0,
                `branch_id` BIGINT NOT NULL DEFAULT 0,
                `payment_name` VARCHAR(120) NOT NULL DEFAULT '',
                `payment_code` VARCHAR(60) NOT NULL DEFAULT '',
                `payment_type` VARCHAR(40) NOT NULL DEFAULT 'Other',
                `icon` VARCHAR(80) NOT NULL DEFAULT 'bi-wallet2',
                `description` TEXT DEFAULT NULL,
                `is_default` TINYINT(1) NOT NULL DEFAULT 0,
                `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
                `sort_order` INT NOT NULL DEFAULT 0,
                `created_by` BIGINT DEFAULT NULL,
                `updated_by` BIGINT DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
                `deleted_at` DATETIME DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $requiredColumns = [
            "business_id" => "BIGINT NOT NULL DEFAULT 0",
            "branch_id" => "BIGINT NOT NULL DEFAULT 0",
            "payment_name" => "VARCHAR(120) NOT NULL DEFAULT ''",
            "payment_code" => "VARCHAR(60) NOT NULL DEFAULT ''",
            "payment_type" => "VARCHAR(40) NOT NULL DEFAULT 'Other'",
            "icon" => "VARCHAR(80) NOT NULL DEFAULT 'bi-wallet2'",
            "description" => "TEXT DEFAULT NULL",
            "is_default" => "TINYINT(1) NOT NULL DEFAULT 0",
            "status" => "VARCHAR(20) NOT NULL DEFAULT 'Active'",
            "sort_order" => "INT NOT NULL DEFAULT 0",
            "created_by" => "BIGINT DEFAULT NULL",
            "updated_by" => "BIGINT DEFAULT NULL",
            "created_at" => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP",
            "updated_at" => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
            "deleted_at" => "DATETIME DEFAULT NULL"
        ];

        $existingColumns = payment_method_columns($pdo, "payment_methods");

        foreach ($requiredColumns as $column => $definition) {
            if (!isset($existingColumns[$column])) {
                $safeColumn = str_replace("`", "``", $column);
                $pdo->exec(
                    "ALTER TABLE `payment_methods` ADD COLUMN `{$safeColumn}` {$definition}"
                );
            }
        }

        $indexes = payment_method_indexes($pdo, "payment_methods");

        if (!isset($indexes["idx_payment_methods_scope"])) {
            try {
                $pdo->exec("
                    ALTER TABLE `payment_methods`
                    ADD INDEX `idx_payment_methods_scope`
                    (`business_id`, `branch_id`, `status`, `deleted_at`)
                ");
            } catch (Throwable $exception) {
                // Non-critical index preparation.
            }
        }

        if (!isset($indexes["uq_payment_method_code_scope"])) {
            try {
                $pdo->exec("
                    ALTER TABLE `payment_methods`
                    ADD UNIQUE INDEX `uq_payment_method_code_scope`
                    (`business_id`, `branch_id`, `payment_code`)
                ");
            } catch (Throwable $exception) {
                // Existing duplicates may prevent the optional unique index.
            }
        }
    }
}

if (!function_exists("payment_method_permission_status_value")) {
    function payment_method_permission_status_value(array $column)
    {
        $type = strtolower((string)($column["Type"] ?? ""));

        if (
            strpos($type, "int") !== false ||
            strpos($type, "bit") !== false ||
            strpos($type, "bool") !== false
        ) {
            return 1;
        }

        return "Active";
    }
}

if (!function_exists("payment_method_sync_permissions")) {
    function payment_method_sync_permissions(PDO $pdo): void
    {
        if (!empty($_SESSION["payment_method_permissions_synced"])) {
            return;
        }

        $definitions = [
            [
                "key" => "payment_options.view",
                "name" => "View payment methods",
                "description" => "View payment methods for the selected branch."
            ],
            [
                "key" => "payment_options.create",
                "name" => "Create payment methods",
                "description" => "Create branch payment methods."
            ],
            [
                "key" => "payment_options.edit",
                "name" => "Edit payment methods",
                "description" => "Update payment method configuration."
            ],
            [
                "key" => "payment_options.status",
                "name" => "Change payment method status",
                "description" => "Activate or deactivate payment methods."
            ]
        ];

        try {
            $columns = payment_method_columns($pdo, "permissions");

            if (!$columns || !isset($columns["permission_key"])) {
                $_SESSION["payment_method_permissions_synced"] = true;
                return;
            }

            foreach ($definitions as $definition) {
                $check = $pdo->prepare("
                    SELECT id
                    FROM permissions
                    WHERE permission_key = ?
                    LIMIT 1
                ");
                $check->execute([$definition["key"]]);

                if ($check->fetchColumn()) {
                    continue;
                }

                $insertColumns = ["permission_key"];
                $insertValues = [$definition["key"]];

                if (isset($columns["permission_name"])) {
                    $insertColumns[] = "permission_name";
                    $insertValues[] = $definition["name"];
                } elseif (isset($columns["name"])) {
                    $insertColumns[] = "name";
                    $insertValues[] = $definition["name"];
                }

                if (isset($columns["module"])) {
                    $insertColumns[] = "module";
                    $insertValues[] = "Payment Options";
                }

                if (isset($columns["description"])) {
                    $insertColumns[] = "description";
                    $insertValues[] = $definition["description"];
                }

                if (isset($columns["status"])) {
                    $insertColumns[] = "status";
                    $insertValues[] = payment_method_permission_status_value(
                        $columns["status"]
                    );
                }

                $quotedColumns = array_map(
                    static fn($column) =>
                        "`" . str_replace("`", "``", $column) . "`",
                    $insertColumns
                );

                $placeholders = implode(
                    ", ",
                    array_fill(0, count($insertColumns), "?")
                );

                $insert = $pdo->prepare(
                    "INSERT INTO `permissions` (" .
                    implode(", ", $quotedColumns) .
                    ") VALUES ({$placeholders})"
                );
                $insert->execute($insertValues);
            }
        } catch (Throwable $exception) {
            // Permissions can also be synchronized from Settings.
        }

        $_SESSION["payment_method_permissions_synced"] = true;
    }
}

if (!function_exists("payment_method_require_permission")) {
    function payment_method_require_permission(PDO $pdo, string $permission): void
    {
        business_require_permission($pdo, $permission);
    }
}

if (!function_exists("payment_method_can")) {
    function payment_method_can(PDO $pdo, string $permission): bool
    {
        return business_can($pdo, $permission);
    }
}

if (!function_exists("payment_method_types")) {
    function payment_method_types(): array
    {
        return [
            "Cash",
            "UPI",
            "Card",
            "Bank Transfer",
            "Cheque",
            "Wallet",
            "Online",
            "Other"
        ];
    }
}

if (!function_exists("payment_method_icons")) {
    function payment_method_icons(): array
    {
        return [
            "bi-cash-stack" => "Cash",
            "bi-qr-code-scan" => "QR / UPI",
            "bi-credit-card-2-front-fill" => "Card",
            "bi-bank2" => "Bank",
            "bi-receipt-cutoff" => "Cheque",
            "bi-wallet2" => "Wallet",
            "bi-globe2" => "Online",
            "bi-three-dots-circle-fill" => "Other"
        ];
    }
}

if (!function_exists("payment_method_normalize_type")) {
    function payment_method_normalize_type($type): string
    {
        $type = trim((string)$type);
        return in_array($type, payment_method_types(), true) ? $type : "Other";
    }
}

if (!function_exists("payment_method_normalize_icon")) {
    function payment_method_normalize_icon($icon): string
    {
        $icon = trim((string)$icon);
        return array_key_exists($icon, payment_method_icons())
            ? $icon
            : "bi-wallet2";
    }
}

if (!function_exists("payment_method_normalize_status")) {
    function payment_method_normalize_status($status): string
    {
        return in_array((string)$status, ["Inactive", "In-Active", "0"], true)
            ? "Inactive"
            : "Active";
    }
}

if (!function_exists("payment_method_code_from_name")) {
    function payment_method_code_from_name(string $name): string
    {
        $code = strtoupper(trim($name));
        $code = preg_replace('/[^A-Z0-9]+/', '_', $code);
        $code = trim((string)$code, '_');

        return substr($code !== "" ? $code : "PAYMENT", 0, 60);
    }
}

if (!function_exists("payment_method_form_values")) {
    function payment_method_form_values(array $source = []): array
    {
        return array_merge([
            "id" => 0,
            "payment_name" => "",
            "payment_code" => "",
            "payment_type" => "Cash",
            "icon" => "bi-cash-stack",
            "description" => "",
            "is_default" => 0,
            "status" => "Active",
            "sort_order" => 0
        ], $source);
    }
}

if (!function_exists("payment_method_read_post")) {
    function payment_method_read_post(array $existing = []): array
    {
        $method = payment_method_form_values($existing);
        $method["payment_name"] = trim((string)($_POST["payment_name"] ?? ""));
        $method["payment_code"] = strtoupper(
            trim((string)($_POST["payment_code"] ?? ""))
        );
        $method["payment_type"] = payment_method_normalize_type(
            $_POST["payment_type"] ?? "Other"
        );
        $method["icon"] = payment_method_normalize_icon(
            $_POST["icon"] ?? "bi-wallet2"
        );
        $method["description"] = trim((string)($_POST["description"] ?? ""));
        $method["is_default"] = !empty($_POST["is_default"]) ? 1 : 0;
        $method["status"] = payment_method_normalize_status(
            $_POST["status"] ?? "Active"
        );
        $method["sort_order"] = max(0, (int)($_POST["sort_order"] ?? 0));

        if ($method["payment_code"] === "") {
            $method["payment_code"] = payment_method_code_from_name(
                $method["payment_name"]
            );
        } else {
            $method["payment_code"] = payment_method_code_from_name(
                $method["payment_code"]
            );
        }

        if ($method["is_default"]) {
            $method["status"] = "Active";
        }

        return $method;
    }
}

if (!function_exists("payment_method_validate")) {
    function payment_method_validate(
        PDO $pdo,
        array $method,
        int $excludeId = 0
    ): void {
        if ($method["payment_name"] === "") {
            throw new RuntimeException("Payment method name is required.");
        }

        if ($method["payment_code"] === "") {
            throw new RuntimeException("Payment method code is required.");
        }

        $nameSql = "
            SELECT COUNT(*)
            FROM payment_methods
            WHERE business_id = ?
              AND branch_id = ?
              AND deleted_at IS NULL
              AND LOWER(TRIM(payment_name)) = LOWER(TRIM(?))
        ";
        $nameParams = [
            business_current_id(),
            business_current_branch_id(),
            $method["payment_name"]
        ];

        $codeSql = "
            SELECT COUNT(*)
            FROM payment_methods
            WHERE business_id = ?
              AND branch_id = ?
              AND deleted_at IS NULL
              AND payment_code = ?
        ";
        $codeParams = [
            business_current_id(),
            business_current_branch_id(),
            $method["payment_code"]
        ];

        if ($excludeId > 0) {
            $nameSql .= " AND id <> ? ";
            $codeSql .= " AND id <> ? ";
            $nameParams[] = $excludeId;
            $codeParams[] = $excludeId;
        }

        if ((int)business_scalar($pdo, $nameSql, $nameParams, 0) > 0) {
            throw new RuntimeException(
                "A payment method with the same name already exists in this branch."
            );
        }

        if ((int)business_scalar($pdo, $codeSql, $codeParams, 0) > 0) {
            throw new RuntimeException(
                "The payment method code is already used in this branch."
            );
        }
    }
}

if (!function_exists("payment_method_find")) {
    function payment_method_find(PDO $pdo, int $methodId): ?array
    {
        $statement = $pdo->prepare("
            SELECT *
            FROM payment_methods
            WHERE id = ?
              AND business_id = ?
              AND branch_id = ?
              AND deleted_at IS NULL
            LIMIT 1
        ");
        $statement->execute([
            $methodId,
            business_current_id(),
            business_current_branch_id()
        ]);

        $method = $statement->fetch(PDO::FETCH_ASSOC);
        return $method ?: null;
    }
}

if (!function_exists("payment_method_unset_other_defaults")) {
    function payment_method_unset_other_defaults(PDO $pdo, int $keepId): void
    {
        $statement = $pdo->prepare("
            UPDATE payment_methods
            SET
                is_default = 0,
                updated_by = ?,
                updated_at = NOW()
            WHERE business_id = ?
              AND branch_id = ?
              AND deleted_at IS NULL
              AND id <> ?
              AND is_default = 1
        ");
        $statement->execute([
            business_current_user_id() ?: null,
            business_current_id(),
            business_current_branch_id(),
            $keepId
        ]);
    }
}

if (!function_exists("payment_method_ensure_default")) {
    function payment_method_ensure_default(PDO $pdo): void
    {
        $defaultCount = (int)business_scalar(
            $pdo,
            "
                SELECT COUNT(*)
                FROM payment_methods
                WHERE business_id = ?
                  AND branch_id = ?
                  AND deleted_at IS NULL
                  AND status = 'Active'
                  AND is_default = 1
            ",
            [business_current_id(), business_current_branch_id()],
            0
        );

        if ($defaultCount > 0) {
            return;
        }

        $methodId = (int)business_scalar(
            $pdo,
            "
                SELECT id
                FROM payment_methods
                WHERE business_id = ?
                  AND branch_id = ?
                  AND deleted_at IS NULL
                  AND status = 'Active'
                ORDER BY sort_order ASC, id ASC
                LIMIT 1
            ",
            [business_current_id(), business_current_branch_id()],
            0
        );

        if ($methodId > 0) {
            $statement = $pdo->prepare("
                UPDATE payment_methods
                SET
                    is_default = 1,
                    updated_by = ?,
                    updated_at = NOW()
                WHERE id = ?
                  AND business_id = ?
                  AND branch_id = ?
            ");
            $statement->execute([
                business_current_user_id() ?: null,
                $methodId,
                business_current_id(),
                business_current_branch_id()
            ]);
        }
    }
}

if (!function_exists("payment_method_duplicate_message")) {
    function payment_method_duplicate_message(PDOException $exception): string
    {
        if ((string)$exception->getCode() === "23000") {
            return "A payment method with the same code already exists in this branch.";
        }

        return $exception->getMessage();
    }
}

try {
    payment_method_ensure_schema($pdo);
    payment_method_sync_permissions($pdo);
    payment_method_ensure_default($pdo);
} catch (Throwable $exception) {
    die(
        "Payment method module database preparation failed: " .
        payment_method_escape($exception->getMessage())
    );
}

$paymentMethodFlash = payment_method_get_flash();
$paymentMethodCsrfToken = business_csrf_token();
