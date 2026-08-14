<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    business_redirect('index.php');
}

if (!business_verify_csrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
    business_flash('error', 'Your form session expired. Please try again.');
    business_redirect('index.php');
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$newStatus = isset($_POST['status']) && $_POST['status'] === 'Active' ? 'Active' : 'Inactive';
$business = business_fetch($pdo, $id);

if (!$business) {
    business_flash('error', 'The selected business was not found.');
    business_redirect('index.php');
}

try {
    $statement = $pdo->prepare('UPDATE businesses SET status = ?, updated_by_super_admin_id = ?, updated_at = NOW() WHERE id = ?');
    $statement->execute(array($newStatus, $platformAdminId, $id));

    business_log_activity(
        $pdo,
        $id,
        'status_change',
        'Changed business ' . $business['business_name'] . ' status from ' . $business['status'] . ' to ' . $newStatus . '.'
    );

    business_flash('success', 'Business status changed to ' . $newStatus . '.');
} catch (Throwable $exception) {
    business_flash('error', 'Unable to change business status: ' . $exception->getMessage());
}

business_redirect('view.php?id=' . $id);
