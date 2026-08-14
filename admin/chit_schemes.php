<?php
require_once __DIR__ . '/includes/business-auth.php';
business_login_check(true);
$query = $_SERVER['QUERY_STRING'] ?? '';
$target = 'schemes/' . ($query !== '' ? '?' . $query : '');
header('Location: ' . $target, true, 302);
exit;
