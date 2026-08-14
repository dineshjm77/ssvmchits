<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../includes/database.php";
require_once __DIR__ . "/includes/business-theme.php";

if (!empty($_SESSION["business_user_id"]) && !empty($_SESSION["business_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$identity = trim((string)($_POST["identity"] ?? ""));
$reason = trim((string)($_GET["reason"] ?? ""));

$reasonMessages = [
    "login_required" => "Please sign in to continue.",
    "session_expired" => "Your session expired due to inactivity. Please sign in again.",
    "account_inactive" => "Your user account is inactive.",
    "business_inactive" => "This business is currently inactive.",
    "subscription_expired" => "The business subscription is not currently active.",
    "logged_out" => "You have been logged out successfully."
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $password = (string)($_POST["password"] ?? "");

    try {
        if ($identity === "" || $password === "") {
            throw new RuntimeException("Enter your username, email or mobile number and password.");
        }

        $statement = $pdo->prepare("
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
                u.password,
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
            WHERE u.email = ?
               OR u.username = ?
               OR u.mobile = ?
            ORDER BY u.id ASC
        ");
        $statement->execute([$identity, $identity, $identity]);
        $candidates = $statement->fetchAll(PDO::FETCH_ASSOC);

        $user = null;

        foreach ($candidates as $candidate) {
            if (
                !empty($candidate["password"]) &&
                password_verify($password, $candidate["password"])
            ) {
                $user = $candidate;
                break;
            }
        }

        if (!$user) {
            throw new RuntimeException("Invalid login ID or password.");
        }

        if ($user["user_status"] !== "Active") {
            throw new RuntimeException("Your user account is inactive.");
        }

        if ($user["business_status"] !== "Active") {
            throw new RuntimeException("This business is inactive. Contact the platform administrator.");
        }

        $today = date("Y-m-d");

        if (
            !empty($user["subscription_start_date"]) &&
            $user["subscription_start_date"] > $today
        ) {
            throw new RuntimeException("The business subscription has not started yet.");
        }

        // NULL subscription_end_date means lifetime access.
        if (
            !empty($user["subscription_end_date"]) &&
            $user["subscription_end_date"] < $today
        ) {
            throw new RuntimeException("The business subscription has expired.");
        }

        session_regenerate_id(true);

        $_SESSION["business_user_id"] = (int)$user["id"];
        $_SESSION["business_id"] = (int)$user["business_id"];
        $_SESSION["business_code"] = (string)($user["business_code"] ?? "");
        $_SESSION["business_name"] = (string)$user["business_name"];
        $_SESSION["business_owner_name"] = (string)($user["owner_name"] ?? "");
        $_SESSION["business_logo"] = (string)($user["business_logo"] ?? "");
        $_SESSION["business_subscription_plan"] = (string)($user["subscription_plan"] ?? "");
        $_SESSION["business_subscription_end_date"] = $user["subscription_end_date"];
        $_SESSION["business_user_name"] = (string)($user["name"] ?? "Business User");
        $_SESSION["business_user_email"] = (string)($user["email"] ?? "");
        $_SESSION["business_role_id"] = (int)($user["role_id"] ?? 0);
        $_SESSION["business_role_name"] = (string)($user["role_name"] ?? "");
        $_SESSION["business_is_admin"] = (int)$user["is_business_admin"];
        $_SESSION["business_can_access_all_branches"] = (int)$user["can_access_all_branches"];
        $_SESSION["business_assigned_branch_id"] = (int)($user["branch_id"] ?? 0);
        $_SESSION["business_last_activity"] = time();
        $_SESSION["business_csrf_token"] = bin2hex(random_bytes(32));
        unset($_SESSION["business_permissions"]);

        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
            ->execute([(int)$user["id"]]);

        $canAccessAll = !empty($user["is_business_admin"]) ||
            !empty($user["can_access_all_branches"]);

        if (!$canAccessAll && !empty($user["branch_id"])) {
            $branchStatement = $pdo->prepare("
                SELECT id, branch_code, branch_name, city, state
                FROM branches
                WHERE id = ?
                  AND business_id = ?
                  AND status = 'Active'
                LIMIT 1
            ");
            $branchStatement->execute([
                (int)$user["branch_id"],
                (int)$user["business_id"]
            ]);
            $branch = $branchStatement->fetch(PDO::FETCH_ASSOC);

            if (!$branch) {
                throw new RuntimeException("Your assigned branch is inactive or unavailable.");
            }

            $_SESSION["business_branch_id"] = (int)$branch["id"];
            $_SESSION["business_branch_code"] = (string)($branch["branch_code"] ?? "");
            $_SESSION["business_branch_name"] = (string)($branch["branch_name"] ?? "");
            $_SESSION["business_branch_city"] = (string)($branch["city"] ?? "");
            $_SESSION["business_branch_state"] = (string)($branch["state"] ?? "");

            header("Location: dashboard.php");
            exit;
        }

        $branchStatement = $pdo->prepare("
            SELECT id, branch_code, branch_name, city, state
            FROM branches
            WHERE business_id = ?
              AND status = 'Active'
            ORDER BY branch_name ASC
        ");
        $branchStatement->execute([(int)$user["business_id"]]);
        $branches = $branchStatement->fetchAll(PDO::FETCH_ASSOC);

        if (count($branches) === 1) {
            $branch = $branches[0];
            $_SESSION["business_branch_id"] = (int)$branch["id"];
            $_SESSION["business_branch_code"] = (string)($branch["branch_code"] ?? "");
            $_SESSION["business_branch_name"] = (string)($branch["branch_name"] ?? "");
            $_SESSION["business_branch_city"] = (string)($branch["city"] ?? "");
            $_SESSION["business_branch_state"] = (string)($branch["state"] ?? "");

            header("Location: dashboard.php");
            exit;
        }

        header("Location: select-branch.php");
        exit;
    } catch (Throwable $exception) {
        $error = $exception->getMessage();

        unset(
            $_SESSION["business_user_id"],
            $_SESSION["business_id"],
            $_SESSION["business_branch_id"]
        );
    }
}

$loginTheme = business_theme_defaults();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Login</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
            margin: 0;
        }

        body {
            display: grid;
            place-items: center;
            padding: 24px;
            color: #1f2a44;
            background:
                radial-gradient(circle at 14% 20%, rgba(62, 143, 255, .24), transparent 28rem),
                radial-gradient(circle at 87% 78%, rgba(62, 211, 151, .14), transparent 24rem),
                linear-gradient(135deg, #031b42, #07508f);
            font-family: "Inter", Arial, sans-serif;
        }

        .login-shell {
            width: min(100%, 930px);
            min-height: 550px;
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            overflow: hidden;
            background: #fff;
            border: 1px solid rgba(255, 255, 255, .3);
            border-radius: 24px;
            box-shadow: 0 30px 80px rgba(0, 14, 40, .35);
        }

        .login-visual {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            padding: 42px;
            color: #fff;
            background:
                radial-gradient(circle at 75% 18%, rgba(255, 255, 255, .14), transparent 12rem),
                linear-gradient(155deg, #052653, #0a67b9);
        }

        .login-visual::before,
        .login-visual::after {
            position: absolute;
            content: "";
            border: 1px solid rgba(255, 255, 255, .12);
            border-radius: 50%;
        }

        .login-visual::before {
            width: 310px;
            height: 310px;
            right: -155px;
            bottom: -115px;
        }

        .login-visual::after {
            width: 210px;
            height: 210px;
            right: -90px;
            bottom: -62px;
        }

        .login-brand {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .login-brand-mark {
            width: 48px;
            height: 48px;
            display: grid;
            place-items: center;
            color: #1769f6;
            background: #fff;
            border-radius: 50%;
            box-shadow: 0 9px 22px rgba(0, 0, 0, .16);
            font-size: 14px;
            font-weight: 800;
        }

        .login-brand-copy {
            display: flex;
            flex-direction: column;
        }

        .login-brand-copy strong {
            font-size: 17px;
            font-weight: 800;
        }

        .login-brand-copy span {
            margin-top: 3px;
            color: #c9dcf5;
            font-size: 10px;
        }

        .login-visual-copy {
            position: relative;
            z-index: 2;
            max-width: 370px;
        }

        .login-visual-copy span {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 10px;
            color: #dcecff;
            background: rgba(255, 255, 255, .10);
            border: 1px solid rgba(255, 255, 255, .13);
            border-radius: 999px;
            font-size: 9px;
            font-weight: 650;
        }

        .login-visual-copy h1 {
            margin: 19px 0 0;
            font-size: 34px;
            line-height: 1.18;
            letter-spacing: -.04em;
        }

        .login-visual-copy p {
            margin: 15px 0 0;
            color: #cfe0f4;
            line-height: 1.75;
            font-size: 11px;
        }

        .login-feature-row {
            position: relative;
            z-index: 2;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 9px;
        }

        .login-feature {
            padding: 12px 10px;
            background: rgba(255, 255, 255, .08);
            border: 1px solid rgba(255, 255, 255, .10);
            border-radius: 11px;
        }

        .login-feature i {
            color: #7cc3ff;
            font-size: 15px;
        }

        .login-feature strong {
            display: block;
            margin-top: 8px;
            font-size: 9px;
        }

        .login-feature small {
            display: block;
            margin-top: 4px;
            color: #bfd3e9;
            line-height: 1.4;
            font-size: 7px;
        }

        .login-panel {
            display: flex;
            align-items: center;
            padding: 50px 48px;
        }

        .login-form-wrap {
            width: 100%;
        }

        .login-form-wrap h2 {
            margin: 0;
            color: #14213d;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -.03em;
        }

        .login-form-wrap > p {
            margin: 9px 0 26px;
            color: #7a879a;
            line-height: 1.55;
            font-size: 10px;
        }

        .login-alert {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-bottom: 17px;
            padding: 11px 12px;
            border: 1px solid;
            border-radius: 9px;
            line-height: 1.45;
            font-size: 9px;
            font-weight: 600;
        }

        .login-alert.error {
            color: #b42318;
            background: #fff1f0;
            border-color: #fecdca;
        }

        .login-alert.info {
            color: #285d96;
            background: #eff6ff;
            border-color: #cfe2ff;
        }

        .login-field {
            margin-bottom: 15px;
        }

        .login-field label {
            display: block;
            margin-bottom: 7px;
            color: #47566e;
            font-size: 9px;
            font-weight: 650;
        }

        .login-input {
            position: relative;
        }

        .login-input > i {
            position: absolute;
            top: 50%;
            left: 12px;
            color: #98a4b5;
            transform: translateY(-50%);
            font-size: 13px;
        }

        .login-input input {
            width: 100%;
            height: 43px;
            padding: 10px 42px 10px 37px;
            color: #26364f;
            background: #fbfcfe;
            border: 1px solid #dfe6ef;
            border-radius: 9px;
            outline: none;
            font-size: 10px;
        }

        .login-input input:focus {
            background: #fff;
            border-color: #1769f6;
            box-shadow: 0 0 0 3px rgba(23, 105, 246, .11);
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 8px;
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            color: #8b98aa;
            background: transparent;
            border: 0;
            border-radius: 7px;
            transform: translateY(-50%);
            cursor: pointer;
        }

        .login-submit {
            width: 100%;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 8px;
            color: #fff;
            background: linear-gradient(90deg, #1769f6, #0c83ed);
            border: 0;
            border-radius: 9px;
            box-shadow: 0 10px 20px rgba(23, 105, 246, .22);
            cursor: pointer;
            font-size: 10px;
            font-weight: 750;
        }

        .login-submit:hover {
            filter: brightness(.96);
        }

        .login-help {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 21px;
            color: #8b97a8;
            text-align: center;
            font-size: 8px;
        }

        @media (max-width: 780px) {
            .login-shell {
                max-width: 470px;
                grid-template-columns: 1fr;
            }

            .login-visual {
                min-height: 230px;
                padding: 29px;
            }

            .login-visual-copy {
                margin: 34px 0 25px;
            }

            .login-visual-copy h1 {
                font-size: 26px;
            }

            .login-feature-row {
                display: none;
            }

            .login-panel {
                padding: 36px 29px;
            }
        }

        @media (max-width: 430px) {
            body {
                padding: 0;
            }

            .login-shell {
                min-height: 100vh;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
    <main class="login-shell">
        <section class="login-visual">
            <div class="login-brand">
                <div class="login-brand-mark">SR</div>

                <div class="login-brand-copy">
                    <strong>Business Portal</strong>
                    <span>Chit Fund Management</span>
                </div>
            </div>

            <div class="login-visual-copy">
                <span><i class="bi bi-shield-check"></i> Secure Business Access</span>
                <h1>Manage every branch from one business workspace.</h1>
                <p>
                    Sign in using your username, email address or mobile number.
                    Business administrators can select and switch between active branches.
                </p>
            </div>

            <div class="login-feature-row">
                <div class="login-feature">
                    <i class="bi bi-diagram-3-fill"></i>
                    <strong>Branch Control</strong>
                    <small>Secure branch-level data separation.</small>
                </div>

                <div class="login-feature">
                    <i class="bi bi-people-fill"></i>
                    <strong>Customer Records</strong>
                    <small>Manage customers branch by branch.</small>
                </div>

                <div class="login-feature">
                    <i class="bi bi-cash-stack"></i>
                    <strong>Collections</strong>
                    <small>Track daily branch collections.</small>
                </div>
            </div>
        </section>

        <section class="login-panel">
            <div class="login-form-wrap">
                <h2>Welcome back</h2>
                <p>Enter your business account credentials to continue.</p>

                <?php if ($error !== ""): ?>
                    <div class="login-alert error">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <span><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></span>
                    </div>
                <?php elseif (isset($reasonMessages[$reason])): ?>
                    <div class="login-alert info">
                        <i class="bi bi-info-circle-fill"></i>
                        <span><?= htmlspecialchars($reasonMessages[$reason], ENT_QUOTES, "UTF-8") ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" autocomplete="on">
                    <div class="login-field">
                        <label for="identity">Username, Email or Mobile</label>

                        <div class="login-input">
                            <i class="bi bi-person"></i>
                            <input
                                type="text"
                                id="identity"
                                name="identity"
                                value="<?= htmlspecialchars($identity, ENT_QUOTES, "UTF-8") ?>"
                                placeholder="Enter login ID"
                                autocomplete="username"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="login-field">
                        <label for="password">Password</label>

                        <div class="login-input">
                            <i class="bi bi-lock"></i>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter password"
                                autocomplete="current-password"
                                required
                            >

                            <button type="button" class="password-toggle" id="passwordToggle">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="login-submit">
                        Sign in to Business Portal
                        <i class="bi bi-arrow-right"></i>
                    </button>
                </form>

                <div class="login-help">
                    <i class="bi bi-lock-fill"></i>
                    Contact your business administrator if you cannot access your account.
                </div>
            </div>
        </section>
    </main>

    <script>
        var passwordToggle = document.getElementById("passwordToggle");
        var passwordInput = document.getElementById("password");

        if (passwordToggle && passwordInput) {
            passwordToggle.addEventListener("click", function () {
                var icon = passwordToggle.querySelector("i");

                if (passwordInput.type === "password") {
                    passwordInput.type = "text";
                    icon.className = "bi bi-eye-slash";
                } else {
                    passwordInput.type = "password";
                    icon.className = "bi bi-eye";
                }
            });
        }
    </script>
</body>
</html>
