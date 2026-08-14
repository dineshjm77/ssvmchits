<?php
require_once __DIR__ . '/includes/business-auth.php';
business_login_check(true);
$id = 0;
if (isset($_GET['id']) && ctype_digit((string)$_GET['id'])) {
    $id = (int)$_GET['id'];
} elseif (isset($_GET['key']) && ctype_digit((string)$_GET['key'])) {
    $id = (int)$_GET['key'];
}
header('Location: ' . ($id > 0 ? 'schemes/edit.php?id=' . $id : 'schemes/add.php'), true, 302);
exit;
