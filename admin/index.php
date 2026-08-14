<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION["business_user_id"]) && !empty($_SESSION["business_id"])) {
    header("Location: dashboard.php");
    exit;
}

header("Location: login.php");
exit;
