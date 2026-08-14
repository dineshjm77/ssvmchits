<?php
require_once __DIR__ . "/../includes/business-auth.php";
require_once __DIR__ . "/../includes/business-permission.php";

business_login_check(true);

if (!function_exists("customer_escape")) {
    function customer_escape($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

if (!function_exists("customer_redirect")) {
    function customer_redirect(string $location): void
    {
        header("Location: " . $location);
        exit;
    }
}

if (!function_exists("customer_flash")) {
    function customer_flash(string $type, string $message): void
    {
        $_SESSION["customer_flash"] = [
            "type" => $type,
            "message" => $message
        ];
    }
}

if (!function_exists("customer_get_flash")) {
    function customer_get_flash(): ?array
    {
        $flash = $_SESSION["customer_flash"] ?? null;
        unset($_SESSION["customer_flash"]);
        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists("customer_csrf_token")) {
    function customer_csrf_token(): string
    {
        return business_csrf_token();
    }
}

if (!function_exists("customer_verify_csrf")) {
    function customer_verify_csrf(): void
    {
        business_verify_csrf();
    }
}

if (!function_exists("customer_columns")) {
    function customer_columns(PDO $pdo, string $table): array
    {
        $columns = [];

        try {
            $rows = $pdo->query("SHOW COLUMNS FROM `" . str_replace("`", "``", $table) . "`")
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

if (!function_exists("customer_indexes")) {
    function customer_indexes(PDO $pdo, string $table): array
    {
        $indexes = [];

        try {
            $rows = $pdo->query("SHOW INDEX FROM `" . str_replace("`", "``", $table) . "`")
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

if (!function_exists("customer_ensure_schema")) {
    function customer_ensure_schema(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `customers` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `business_id` BIGINT NOT NULL DEFAULT 0,
                `branch_id` BIGINT NOT NULL DEFAULT 0,
                `customer_code` VARCHAR(50) DEFAULT NULL,
                `name` VARCHAR(150) NOT NULL DEFAULT '',
                `phone` VARCHAR(20) NOT NULL DEFAULT '',
                `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $requiredColumns = [
            "business_id" => "BIGINT NOT NULL DEFAULT 0",
            "branch_id" => "BIGINT NOT NULL DEFAULT 0",
            "customer_code" => "VARCHAR(50) DEFAULT NULL",
            "name" => "VARCHAR(150) NOT NULL DEFAULT ''",
            "father_name" => "VARCHAR(150) DEFAULT NULL",
            "husband_name" => "VARCHAR(150) DEFAULT NULL",
            "introducer_name" => "VARCHAR(150) DEFAULT NULL",
            "introducer_phone1" => "VARCHAR(20) DEFAULT NULL",
            "introducer_phone2" => "VARCHAR(20) DEFAULT NULL",
            "aadhar" => "VARCHAR(20) DEFAULT NULL",
            "phone" => "VARCHAR(20) NOT NULL DEFAULT ''",
            "phone2" => "VARCHAR(20) DEFAULT NULL",
            "whatsapp" => "VARCHAR(20) DEFAULT NULL",
            "email" => "VARCHAR(150) DEFAULT NULL",
            "address" => "TEXT DEFAULT NULL",
            "city" => "VARCHAR(100) DEFAULT NULL",
            "state" => "VARCHAR(100) DEFAULT NULL",
            "pincode" => "VARCHAR(20) DEFAULT NULL",
            "photo_proof" => "VARCHAR(255) DEFAULT NULL",
            "aadhar_proof" => "VARCHAR(255) DEFAULT NULL",
            "other_proof" => "VARCHAR(255) DEFAULT NULL",
            "map_link" => "TEXT DEFAULT NULL",
            "status" => "VARCHAR(20) NOT NULL DEFAULT 'Active'",
            "relation" => "TINYINT(1) NOT NULL DEFAULT 0",
            "late_payment" => "TINYINT(1) NOT NULL DEFAULT 0",
            "joined_date" => "DATE DEFAULT NULL",
            "notes" => "TEXT DEFAULT NULL",
            "created_by" => "BIGINT DEFAULT NULL",
            "updated_by" => "BIGINT DEFAULT NULL",
            "created_at" => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP",
            "updated_at" => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
            "deleted_at" => "DATETIME DEFAULT NULL"
        ];

        $columns = customer_columns($pdo, "customers");

        foreach ($requiredColumns as $column => $definition) {
            if (!isset($columns[$column])) {
                $pdo->exec(
                    "ALTER TABLE `customers` ADD COLUMN `" .
                    str_replace("`", "``", $column) .
                    "` " .
                    $definition
                );
            }
        }

        $indexes = customer_indexes($pdo, "customers");

        if (!isset($indexes["idx_customers_business_branch"])) {
            try {
                $pdo->exec("
                    ALTER TABLE `customers`
                    ADD INDEX `idx_customers_business_branch`
                    (`business_id`, `branch_id`)
                ");
            } catch (Throwable $exception) {
                // Non-critical.
            }
        }

        if (!isset($indexes["idx_customers_phone"])) {
            try {
                $pdo->exec("
                    ALTER TABLE `customers`
                    ADD INDEX `idx_customers_phone`
                    (`business_id`, `branch_id`, `phone`)
                ");
            } catch (Throwable $exception) {
                // Non-critical.
            }
        }

        if (!isset($indexes["idx_customers_status"])) {
            try {
                $pdo->exec("
                    ALTER TABLE `customers`
                    ADD INDEX `idx_customers_status`
                    (`business_id`, `branch_id`, `status`)
                ");
            } catch (Throwable $exception) {
                // Non-critical.
            }
        }
    }
}

if (!function_exists("customer_sync_permissions")) {
    function customer_sync_permissions(PDO $pdo): void
    {
        if (!empty($_SESSION["customer_permissions_synced"])) {
            return;
        }

        $definitions = [
            [
                "key" => "customers.view",
                "name" => "View customers",
                "description" => "View customer records for the assigned branch."
            ],
            [
                "key" => "customers.create",
                "name" => "Create customers",
                "description" => "Create customer records in the assigned branch."
            ],
            [
                "key" => "customers.edit",
                "name" => "Edit customers",
                "description" => "Update customer details and documents."
            ],
            [
                "key" => "customers.status",
                "name" => "Activate or deactivate customers",
                "description" => "Change the active status of customer records."
            ]
        ];

        try {
            $columns = customer_columns($pdo, "permissions");

            if (!$columns || !isset($columns["permission_key"])) {
                $_SESSION["customer_permissions_synced"] = true;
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
                    $insertValues[] = "Customers";
                }

                if (isset($columns["description"])) {
                    $insertColumns[] = "description";
                    $insertValues[] = $definition["description"];
                }

                if (isset($columns["status"])) {
                    $insertColumns[] = "status";
                    $insertValues[] = "Active";
                }

                $quotedColumns = array_map(
                    static fn($column) => "`" . str_replace("`", "``", $column) . "`",
                    $insertColumns
                );

                $placeholders = implode(", ", array_fill(0, count($insertColumns), "?"));

                $statement = $pdo->prepare(
                    "INSERT INTO `permissions` (" .
                    implode(", ", $quotedColumns) .
                    ") VALUES (" .
                    $placeholders .
                    ")"
                );
                $statement->execute($insertValues);
            }
        } catch (Throwable $exception) {
            // The permissions catalogue can also be synced from Settings.
        }

        $_SESSION["customer_permissions_synced"] = true;
    }
}

if (!function_exists("customer_require_permission")) {
    function customer_require_permission(PDO $pdo, string $permission): void
    {
        business_require_permission($pdo, $permission);
    }
}

if (!function_exists("customer_can")) {
    function customer_can(PDO $pdo, string $permission): bool
    {
        return business_can($pdo, $permission);
    }
}

if (!function_exists("customer_normalize_status")) {
    function customer_normalize_status($status): string
    {
        return in_array((string)$status, ["Inactive", "In-Active"], true)
            ? "Inactive"
            : "Active";
    }
}

if (!function_exists("customer_digits")) {
    function customer_digits($value): string
    {
        return preg_replace('/\D+/', '', (string)$value);
    }
}

if (!function_exists("customer_validate_phone")) {
    function customer_validate_phone(string $phone, bool $required = false, string $label = "Phone number"): void
    {
        if ($phone === "") {
            if ($required) {
                throw new RuntimeException($label . " is required.");
            }
            return;
        }

        if (!preg_match('/^[0-9]{10,15}$/', $phone)) {
            throw new RuntimeException($label . " must contain 10 to 15 digits.");
        }
    }
}

if (!function_exists("customer_upload_file")) {
    function customer_upload_file(string $fieldName): ?string
    {
        if (
            empty($_FILES[$fieldName]) ||
            !isset($_FILES[$fieldName]["error"]) ||
            $_FILES[$fieldName]["error"] === UPLOAD_ERR_NO_FILE
        ) {
            return null;
        }

        if ($_FILES[$fieldName]["error"] !== UPLOAD_ERR_OK) {
            throw new RuntimeException("Unable to upload the selected document.");
        }

        if ((int)$_FILES[$fieldName]["size"] > 5 * 1024 * 1024) {
            throw new RuntimeException("Each uploaded document must not exceed 5 MB.");
        }

        $extension = strtolower(
            pathinfo((string)$_FILES[$fieldName]["name"], PATHINFO_EXTENSION)
        );

        $allowedExtensions = ["jpg", "jpeg", "png", "webp", "pdf"];

        if (!in_array($extension, $allowedExtensions, true)) {
            throw new RuntimeException("Only JPG, PNG, WEBP and PDF documents are allowed.");
        }

        $businessId = business_current_id();
        $branchId = business_current_branch_id();

        $absoluteDirectory =
            dirname(__DIR__) .
            "/uploads/customers/" .
            $businessId .
            "/" .
            $branchId;

        if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true)) {
            throw new RuntimeException("Unable to create the customer upload directory.");
        }

        $fileName =
            $fieldName .
            "_" .
            date("YmdHis") .
            "_" .
            bin2hex(random_bytes(5)) .
            "." .
            $extension;

        $destination = $absoluteDirectory . "/" . $fileName;

        if (!move_uploaded_file($_FILES[$fieldName]["tmp_name"], $destination)) {
            throw new RuntimeException("Unable to save the uploaded customer document.");
        }

        return "uploads/customers/" .
            $businessId .
            "/" .
            $branchId .
            "/" .
            $fileName;
    }
}

if (!function_exists("customer_delete_uploaded_file")) {
    function customer_delete_uploaded_file(?string $relativePath): void
    {
        if (!$relativePath || strpos($relativePath, "uploads/customers/") !== 0) {
            return;
        }

        $absolutePath = dirname(__DIR__) . "/" . ltrim($relativePath, "/");

        if (is_file($absolutePath)) {
            @unlink($absolutePath);
        }
    }
}

if (!function_exists("customer_generate_code")) {
    function customer_generate_code(PDO $pdo): string
    {
        $businessId = business_current_id();
        $branchId = business_current_branch_id();

        $branchCode = (string)business_scalar(
            $pdo,
            "
                SELECT branch_code
                FROM branches
                WHERE id = ?
                  AND business_id = ?
                LIMIT 1
            ",
            [$branchId, $businessId],
            (string)$branchId
        );

        $branchCode = strtoupper(
            preg_replace('/[^A-Z0-9]/i', '', $branchCode)
        );

        if ($branchCode === "") {
            $branchCode = "B" . $branchId;
        }

        $nextNumber = (int)business_scalar(
            $pdo,
            "
                SELECT COALESCE(MAX(id), 0) + 1
                FROM customers
                WHERE business_id = ?
                  AND branch_id = ?
            ",
            [$businessId, $branchId],
            1
        );

        return "CUS-" . $branchCode . "-" . str_pad((string)$nextNumber, 6, "0", STR_PAD_LEFT);
    }
}

if (!function_exists("customer_duplicate_exists")) {
    function customer_duplicate_exists(
        PDO $pdo,
        string $name,
        string $phone,
        int $excludeId = 0
    ): bool {
        $sql = "
            SELECT COUNT(*)
            FROM customers
            WHERE business_id = ?
              AND branch_id = ?
              AND deleted_at IS NULL
              AND LOWER(TRIM(name)) = LOWER(TRIM(?))
              AND phone = ?
        ";

        $params = [
            business_current_id(),
            business_current_branch_id(),
            $name,
            $phone
        ];

        if ($excludeId > 0) {
            $sql .= " AND id <> ? ";
            $params[] = $excludeId;
        }

        return (int)business_scalar($pdo, $sql, $params, 0) > 0;
    }
}

if (!function_exists("customer_find")) {
    function customer_find(PDO $pdo, int $customerId): ?array
    {
        $statement = $pdo->prepare("
            SELECT *
            FROM customers
            WHERE id = ?
              AND business_id = ?
              AND branch_id = ?
              AND deleted_at IS NULL
            LIMIT 1
        ");
        $statement->execute([
            $customerId,
            business_current_id(),
            business_current_branch_id()
        ]);

        $customer = $statement->fetch(PDO::FETCH_ASSOC);
        return $customer ?: null;
    }
}

if (!function_exists("customer_form_values")) {
    function customer_form_values(array $source = []): array
    {
        return array_merge([
            "id" => 0,
            "customer_code" => "",
            "name" => "",
            "father_name" => "",
            "husband_name" => "",
            "introducer_name" => "",
            "introducer_phone1" => "",
            "introducer_phone2" => "",
            "aadhar" => "",
            "phone" => "",
            "phone2" => "",
            "whatsapp" => "",
            "email" => "",
            "address" => "",
            "city" => "",
            "state" => "Tamil Nadu",
            "pincode" => "",
            "photo_proof" => "",
            "aadhar_proof" => "",
            "other_proof" => "",
            "map_link" => "",
            "status" => "Active",
            "relation" => 0,
            "late_payment" => 0,
            "joined_date" => date("Y-m-d"),
            "notes" => ""
        ], $source);
    }
}

try {
    customer_ensure_schema($pdo);
    customer_sync_permissions($pdo);
} catch (Throwable $exception) {
    die(
        "Customer module database preparation failed: " .
        customer_escape($exception->getMessage())
    );
}

$customerFlash = customer_get_flash();
$customerCsrfToken = customer_csrf_token();
