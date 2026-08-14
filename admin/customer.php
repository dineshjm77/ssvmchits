<?php
require_once __DIR__ . "/includes/business-auth.php";

business_login_check(true);

$queryString = $_SERVER["QUERY_STRING"] ?? "";
$target = "customers/";

if ($queryString !== "") {
    $target .= "?" . $queryString;
}

header("Location: " . $target, true, 302);
exit;
