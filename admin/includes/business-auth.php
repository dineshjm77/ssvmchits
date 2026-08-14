<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../includes/database.php";

if (!function_exists("business_auth_escape")) {
    function business_auth_escape($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }
}

if (!function_exists("business_base_url")) {
    function business_base_url()
    {
        $script = str_replace("\\", "/", $_SERVER["SCRIPT_NAME"] ?? "");
        $position = strpos($script, "/admin/");

        if ($position !== false) {
            return substr($script, 0, $position + strlen("/admin"));
        }

        return "/ssvm/admin";
    }
}

if (!function_exists("business_login_url")) {
    function business_login_url($reason = "")
    {
        $url = business_base_url() . "/login.php";

        if ($reason !== "") {
            $url .= "?reason=" . urlencode($reason);
        }

        return $url;
    }
}

if (!function_exists("business_logout_session")) {
    function business_logout_session()
    {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $parameters = session_get_cookie_params();
            setcookie(
                session_name(),
                "",
                time() - 42000,
                $parameters["path"],
                $parameters["domain"],
                $parameters["secure"],
                $parameters["httponly"]
            );
        }

        session_destroy();
    }
}

if (!function_exists("business_redirect_login")) {
    function business_redirect_login($reason = "")
    {
        business_logout_session();
        header("Location: " . business_login_url($reason));
        exit;
    }
}

if (!function_exists("business_query_one")) {
    function business_query_one(PDO $pdo, $sql, array $params = [])
    {
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

if (!function_exists("business_scalar")) {
    function business_scalar(PDO $pdo, $sql, array $params = [], $default = 0)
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

if (!function_exists("business_rows")) {
    function business_rows(PDO $pdo, $sql, array $params = [])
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

if (!function_exists("business_csrf_token")) {
    function business_csrf_token()
    {
        if (empty($_SESSION["business_csrf_token"])) {
            $_SESSION["business_csrf_token"] = bin2hex(random_bytes(32));
        }

        return $_SESSION["business_csrf_token"];
    }
}

if (!function_exists("business_verify_csrf")) {
    function business_verify_csrf()
    {
        $sessionToken = (string)($_SESSION["business_csrf_token"] ?? "");
        $postedToken = (string)($_POST["csrf_token"] ?? "");

        if (
            $sessionToken === "" ||
            $postedToken === "" ||
            !hash_equals($sessionToken, $postedToken)
        ) {
            throw new RuntimeException("Your session token has expired. Please refresh and try again.");
        }
    }
}

if (!function_exists("business_session_timeout")) {
    function business_session_timeout(PDO $pdo)
    {
        try {
            $minutes = (int)$pdo->query("
                SELECT session_timeout_minutes
                FROM platform_settings
                WHERE id = 1
                LIMIT 1
            ")->fetchColumn();

            return max(15, min(1440, $minutes > 0 ? $minutes : 120));
        } catch (Throwable $exception) {
            return 120;
        }
    }
}

if (!function_exists("business_subscription_is_valid")) {
    function business_subscription_is_valid(array $business)
    {
        $today = date("Y-m-d");
        $startDate = $business["subscription_start_date"] ?? null;
        $endDate = $business["subscription_end_date"] ?? null;

        if ($startDate && $startDate > $today) {
            return false;
        }

        // NULL or blank end date means lifetime subscription.
        if ($endDate && $endDate < $today) {
            return false;
        }

        return true;
    }
}

if (!function_exists("business_user_has_all_branch_access")) {
    function business_user_has_all_branch_access()
    {
        return !empty($_SESSION["business_is_admin"]) ||
            !empty($_SESSION["business_can_access_all_branches"]);
    }
}

if (!function_exists("business_active_branches")) {
    function business_active_branches(PDO $pdo)
    {
        $businessId = (int)($_SESSION["business_id"] ?? 0);

        if ($businessId <= 0) {
            return [];
        }

        return business_rows(
            $pdo,
            "
                SELECT id, branch_code, branch_name, city, state
                FROM branches
                WHERE business_id = ?
                  AND status = 'Active'
                ORDER BY branch_name ASC
            ",
            [$businessId]
        );
    }
}

if (!function_exists("business_set_current_branch")) {
    function business_set_current_branch(PDO $pdo, $branchId)
    {
        $businessId = (int)($_SESSION["business_id"] ?? 0);
        $userBranchId = (int)($_SESSION["business_assigned_branch_id"] ?? 0);
        $canAccessAll = business_user_has_all_branch_access();

        $branch = business_query_one(
            $pdo,
            "
                SELECT id, business_id, branch_code, branch_name, city, state, status
                FROM branches
                WHERE id = ?
                  AND business_id = ?
                LIMIT 1
            ",
            [(int)$branchId, $businessId]
        );

        if (!$branch || $branch["status"] !== "Active") {
            throw new RuntimeException("The selected branch is unavailable.");
        }

        if (!$canAccessAll && $userBranchId !== (int)$branch["id"]) {
            throw new RuntimeException("You do not have access to the selected branch.");
        }

        $_SESSION["business_branch_id"] = (int)$branch["id"];
        $_SESSION["business_branch_code"] = (string)($branch["branch_code"] ?? "");
        $_SESSION["business_branch_name"] = (string)($branch["branch_name"] ?? "");
        $_SESSION["business_branch_city"] = (string)($branch["city"] ?? "");
        $_SESSION["business_branch_state"] = (string)($branch["state"] ?? "");
        $_SESSION["business_branch_selected_at"] = time();

        return $branch;
    }
}

if (!function_exists("business_refresh_session")) {
    function business_refresh_session(PDO $pdo, $requireBranch = true)
    {
        $userId = (int)($_SESSION["business_user_id"] ?? 0);
        $businessId = (int)($_SESSION["business_id"] ?? 0);

        if ($userId <= 0 || $businessId <= 0) {
            business_redirect_login("login_required");
        }

        $timeoutMinutes = business_session_timeout($pdo);
        $lastActivity = (int)($_SESSION["business_last_activity"] ?? time());

        if ((time() - $lastActivity) > ($timeoutMinutes * 60)) {
            business_redirect_login("session_expired");
        }

        $context = business_query_one(
            $pdo,
            "
                SELECT
                    u.id,
                    u.business_id,
                    u.branch_id,
                    u.role_id,
                    u.is_business_admin,
                    u.can_access_all_branches,
                    u.name,
                    u.username,
                    u.email,
                    u.mobile,
                    u.photo,
                    u.status AS user_status,
                    r.role_name,
                    b.business_code,
                    b.business_name,
                    b.owner_name,
                    b.logo AS business_logo,
                    b.subscription_plan,
                    b.subscription_start_date,
                    b.subscription_end_date,
                    b.status AS business_status
                FROM users u
                INNER JOIN businesses b ON b.id = u.business_id
                LEFT JOIN roles r ON r.id = u.role_id
                WHERE u.id = ?
                  AND u.business_id = ?
                LIMIT 1
            ",
            [$userId, $businessId]
        );

        if (!$context || $context["user_status"] !== "Active") {
            business_redirect_login("account_inactive");
        }

        if ($context["business_status"] !== "Active") {
            business_redirect_login("business_inactive");
        }

        if (!business_subscription_is_valid($context)) {
            business_redirect_login("subscription_expired");
        }

        $_SESSION["business_id"] = (int)$context["business_id"];
        $_SESSION["business_code"] = (string)($context["business_code"] ?? "");
        $_SESSION["business_name"] = (string)$context["business_name"];
        $_SESSION["business_owner_name"] = (string)($context["owner_name"] ?? "");
        $_SESSION["business_logo"] = (string)($context["business_logo"] ?? "");
        $_SESSION["business_subscription_plan"] = (string)($context["subscription_plan"] ?? "");
        $_SESSION["business_subscription_end_date"] = $context["subscription_end_date"];
        $_SESSION["business_user_name"] = (string)($context["name"] ?? "User");
        $_SESSION["business_user_email"] = (string)($context["email"] ?? "");
        $_SESSION["business_user_photo"] = (string)($context["photo"] ?? "");
        $_SESSION["business_role_id"] = (int)($context["role_id"] ?? 0);
        $_SESSION["business_role_name"] = (string)($context["role_name"] ?? "");
        $_SESSION["business_is_admin"] = (int)$context["is_business_admin"];
        $_SESSION["business_can_access_all_branches"] = (int)$context["can_access_all_branches"];
        $_SESSION["business_assigned_branch_id"] = (int)($context["branch_id"] ?? 0);
        $_SESSION["business_last_activity"] = time();

        $canAccessAll = business_user_has_all_branch_access();
        $assignedBranchId = (int)($_SESSION["business_assigned_branch_id"] ?? 0);

        if (!$canAccessAll && $assignedBranchId > 0) {
            business_set_current_branch($pdo, $assignedBranchId);
        }

        $currentBranchId = (int)($_SESSION["business_branch_id"] ?? 0);

        if ($currentBranchId > 0) {
            try {
                business_set_current_branch($pdo, $currentBranchId);
            } catch (Throwable $exception) {
                unset(
                    $_SESSION["business_branch_id"],
                    $_SESSION["business_branch_code"],
                    $_SESSION["business_branch_name"],
                    $_SESSION["business_branch_city"],
                    $_SESSION["business_branch_state"]
                );
                $currentBranchId = 0;
            }
        }

        if ($requireBranch && (int)($_SESSION["business_branch_id"] ?? 0) <= 0) {
            header("Location: " . business_base_url() . "/select-branch.php");
            exit;
        }

        return $context;
    }
}

if (!function_exists("business_login_check")) {
    function business_login_check($requireBranch = true)
    {
        global $pdo;
        return business_refresh_session($pdo, $requireBranch);
    }
}

if (!function_exists("business_current_id")) {
    function business_current_id()
    {
        return (int)($_SESSION["business_id"] ?? 0);
    }
}

if (!function_exists("business_current_branch_id")) {
    function business_current_branch_id()
    {
        return (int)($_SESSION["business_branch_id"] ?? 0);
    }
}

if (!function_exists("business_current_user_id")) {
    function business_current_user_id()
    {
        return (int)($_SESSION["business_user_id"] ?? 0);
    }
}

if (!function_exists("business_log_activity")) {
    function business_log_activity(
        PDO $pdo,
        $module,
        $activityType,
        $description,
        $referenceId = null
    ) {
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
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $statement->execute([
                business_current_id() ?: null,
                business_current_branch_id() ?: null,
                (string)$module,
                (string)$activityType,
                (string)$description,
                $referenceId,
                business_current_user_id() ?: null,
                (string)($_SESSION["business_user_name"] ?? "Business User"),
                $_SERVER["REMOTE_ADDR"] ?? null
            ]);
        } catch (Throwable $exception) {
            // Activity logging must not block the application.
        }
    }
}

/*
|--------------------------------------------------------------------------
| Automatic route permission enforcement
|--------------------------------------------------------------------------
| Any business page that includes business-auth.php is checked before the
| remaining page code runs. Login, logout and branch-selection routes do not
| have a mapped permission and continue normally.
*/
require_once __DIR__ . '/business-permission.php';

if (isset($pdo) && $pdo instanceof PDO) {
    business_enforce_current_route($pdo);
}
