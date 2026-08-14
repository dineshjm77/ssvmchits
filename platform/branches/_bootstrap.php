<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../includes/database.php";
require_once __DIR__ . "/../includes/platform-auth.php";

platform_login_check();

if (!function_exists("branch_escape")) {
    function branch_escape($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

if (!function_exists("branch_redirect")) {
    function branch_redirect(string $location): void
    {
        header("Location: " . $location);
        exit;
    }
}

if (!function_exists("branch_flash")) {
    function branch_flash(string $type, string $message): void
    {
        $_SESSION["platform_branch_flash"] = [
            "type" => $type,
            "message" => $message
        ];
    }
}

if (!function_exists("branch_get_flash")) {
    function branch_get_flash(): ?array
    {
        $flash = $_SESSION["platform_branch_flash"] ?? null;
        unset($_SESSION["platform_branch_flash"]);
        return is_array($flash) ? $flash : null;
    }
}

if (!function_exists("branch_csrf_token")) {
    function branch_csrf_token(): string
    {
        if (empty($_SESSION["platform_branch_csrf"])) {
            $_SESSION["platform_branch_csrf"] = bin2hex(random_bytes(32));
        }

        return $_SESSION["platform_branch_csrf"];
    }
}

if (!function_exists("branch_verify_csrf")) {
    function branch_verify_csrf(): void
    {
        $postedToken = isset($_POST["csrf_token"]) ? (string)$_POST["csrf_token"] : "";
        $sessionToken = isset($_SESSION["platform_branch_csrf"])
            ? (string)$_SESSION["platform_branch_csrf"]
            : "";

        if (
            $postedToken === "" ||
            $sessionToken === "" ||
            !hash_equals($sessionToken, $postedToken)
        ) {
            throw new RuntimeException("Your session token has expired. Please refresh and try again.");
        }
    }
}

if (!function_exists("branch_scalar")) {
    function branch_scalar(PDO $pdo, string $sql, array $params = [], $default = 0)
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

if (!function_exists("branch_rows")) {
    function branch_rows(PDO $pdo, string $sql, array $params = []): array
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

if (!function_exists("branch_log_activity")) {
    function branch_log_activity(
        PDO $pdo,
        string $activityType,
        string $description,
        ?int $referenceId = null,
        ?int $businessId = null,
        ?int $branchId = null
    ): void {
        try {
            $statement = $pdo->prepare("
                INSERT INTO activity_logs
                (
                    business_id,
                    branch_id,
                    module,
                    activity_type,
                    description,
                    reference_id,
                    employee_id,
                    employee_name,
                    ip_address,
                    created_at
                )
                VALUES (?, ?, 'Branches', ?, ?, ?, ?, ?, ?, NOW())
            ");

            $statement->execute([
                $businessId,
                $branchId,
                $activityType,
                $description,
                $referenceId,
                (int)($_SESSION["platform_admin_id"] ?? 0),
                (string)($_SESSION["platform_admin_name"] ?? "Super Admin"),
                $_SERVER["REMOTE_ADDR"] ?? null
            ]);
        } catch (Throwable $exception) {
            // Logging must not block the requested action.
        }
    }
}

if (!function_exists("branch_businesses")) {
    function branch_businesses(PDO $pdo, bool $activeOnly = false): array
    {
        $sql = "
            SELECT
                b.id,
                b.business_code,
                b.business_name,
                b.max_branch,
                b.status,
                COUNT(br.id) AS branch_count
            FROM businesses b
            LEFT JOIN branches br ON br.business_id = b.id
        ";

        if ($activeOnly) {
            $sql .= " WHERE b.status = 'Active' ";
        }

        $sql .= "
            GROUP BY
                b.id,
                b.business_code,
                b.business_name,
                b.max_branch,
                b.status
            ORDER BY b.business_name ASC
        ";

        return branch_rows($pdo, $sql);
    }
}

if (!function_exists("branch_find_business")) {
    function branch_find_business(PDO $pdo, int $businessId, bool $forUpdate = false): ?array
    {
        $sql = "
            SELECT
                id,
                business_code,
                business_name,
                max_branch,
                status
            FROM businesses
            WHERE id = ?
            LIMIT 1
        ";

        if ($forUpdate) {
            $sql .= " FOR UPDATE";
        }

        $statement = $pdo->prepare($sql);
        $statement->execute([$businessId]);
        $business = $statement->fetch(PDO::FETCH_ASSOC);

        return $business ?: null;
    }
}

if (!function_exists("branch_validate_business_capacity")) {
    function branch_validate_business_capacity(PDO $pdo, int $businessId): array
    {
        $business = branch_find_business($pdo, $businessId, true);

        if (!$business) {
            throw new RuntimeException("The selected business does not exist.");
        }

        if (($business["status"] ?? "") !== "Active") {
            throw new RuntimeException("A branch cannot be created for an inactive business.");
        }

        $currentCount = (int)branch_scalar(
            $pdo,
            "SELECT COUNT(*) FROM branches WHERE business_id = ?",
            [$businessId]
        );

        $maxBranch = $business["max_branch"] !== null
            ? (int)$business["max_branch"]
            : null;

        if ($maxBranch !== null && $maxBranch > 0 && $currentCount >= $maxBranch) {
            throw new RuntimeException(
                "Branch creation limit reached. This business allows a maximum of " .
                $maxBranch .
                " branch" .
                ($maxBranch === 1 ? "" : "es") .
                "."
            );
        }

        $business["branch_count"] = $currentCount;
        return $business;
    }
}

if (!function_exists("branch_normalize_status")) {
    function branch_normalize_status($status): string
    {
        return ((string)$status === "Inactive") ? "Inactive" : "Active";
    }
}

if (!function_exists("branch_duplicate_message")) {
    function branch_duplicate_message(PDOException $exception): string
    {
        if ((string)$exception->getCode() === "23000") {
            $message = strtolower($exception->getMessage());

            if (strpos($message, "uq_branch_code_per_business") !== false) {
                return "The branch code is already used by another branch in this business.";
            }

            if (strpos($message, "uq_branch_name_per_business") !== false) {
                return "The branch name is already used by another branch in this business.";
            }

            return "A branch with the same code or name already exists in this business.";
        }

        return $exception->getMessage();
    }
}

$branchCsrfToken = branch_csrf_token();
$branchFlash = branch_get_flash();
