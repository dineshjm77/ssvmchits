<?php
require_once __DIR__ . '/_bootstrap.php';

scheme_require_permission($pdo, 'schemes.remove_customers');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    scheme_redirect('index.php');
}

$schemeId = max(0, (int)($_POST['scheme_id'] ?? 0));

try {
    business_verify_csrf();

    $bookingId = max(0, (int)($_POST['booking_id'] ?? 0));

    if ($schemeId <= 0 || $bookingId <= 0) {
        throw new RuntimeException('Invalid scheme customer selected.');
    }

    $scheme = scheme_find($pdo, $schemeId);

    if (!$scheme) {
        throw new RuntimeException('Scheme not found in the selected branch.');
    }

    $phoneExpression = scheme_customer_phone_expression($pdo, 'c');
    $statement = $pdo->prepare(
        "SELECT
            b.id,
            b.customer_id,
            b.booking_status,
            c.name AS customer_name,
            {$phoneExpression} AS customer_phone
         FROM tbl_scheme_customer_bookings b
         INNER JOIN customers c ON c.id = b.customer_id
         WHERE b.id = ?
           AND b.business_id = ?
           AND b.branch_id = ?
           AND b.scheme_id = ?
         LIMIT 1"
    );
    $statement->execute([
        $bookingId,
        business_current_id(),
        business_current_branch_id(),
        $schemeId
    ]);
    $booking = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        throw new RuntimeException('Confirmed customer booking not found.');
    }

    if ($booking['booking_status'] !== 'Confirmed') {
        throw new RuntimeException('This customer is not currently confirmed in the scheme.');
    }

    $update = $pdo->prepare(
        "UPDATE tbl_scheme_customer_bookings
         SET booking_status = 'Cancelled',
             confirmed_by = NULL,
             confirmed_scheme_id = NULL,
             confirmed_at = NULL,
             updated_at = NOW()
         WHERE id = ?
           AND business_id = ?
           AND branch_id = ?
           AND scheme_id = ?"
    );
    $update->execute([
        $bookingId,
        business_current_id(),
        business_current_branch_id(),
        $schemeId
    ]);

    business_log_activity(
        $pdo,
        'Schemes',
        'Remove Customer',
        'Removed customer ' . $booking['customer_name'] .
            ' from scheme ' . $scheme['scheme_name'] . '.',
        $schemeId
    );

    scheme_flash('success', 'Customer removed from the scheme successfully.');
} catch (Throwable $exception) {
    scheme_flash('error', $exception->getMessage());
}

scheme_redirect('view.php?id=' . $schemeId);
