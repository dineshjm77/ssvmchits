<?php
require_once __DIR__ . "/includes/business-auth.php";

if (!empty($_SESSION["business_user_id"])) {
    business_log_activity(
        $pdo,
        "Authentication",
        "Logout",
        "Logged out from the business portal."
    );
}

business_logout_session();

header("Location: login.php?reason=logged_out");
exit;
