<?php
require_once __DIR__ . '/_bootstrap.php';

scheme_require_permission($pdo, 'schemes.assign_customers');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    scheme_redirect('index.php');
}

$schemeId = max(0, (int)($_POST['scheme_id'] ?? 0));

try {
    business_verify_csrf();

    if ($schemeId <= 0) {
        throw new RuntimeException('Invalid scheme selected.');
    }

    $customerIds = isset($_POST['customer_ids']) && is_array($_POST['customer_ids'])
        ? array_values(array_unique(array_filter(array_map('intval', $_POST['customer_ids']))))
        : [];

    if (!$customerIds) {
        throw new RuntimeException('Select at least one customer.');
    }

    if (count($customerIds) > 100) {
        throw new RuntimeException('You can confirm a maximum of 100 customers at one time.');
    }

    $bookingDate = trim((string)($_POST['booking_date'] ?? date('Y-m-d')));
    $date = DateTimeImmutable::createFromFormat('Y-m-d', $bookingDate);

    if (!$date || $date->format('Y-m-d') !== $bookingDate) {
        throw new RuntimeException('Select a valid booking date.');
    }

    $notes = trim((string)($_POST['notes'] ?? ''));
    if (strlen($notes) > 500) {
        throw new RuntimeException('Booking notes must not exceed 500 characters.');
    }

    $pdo->beginTransaction();

    $lock = $pdo->prepare(
        "SELECT *
         FROM chit_schemes
         WHERE id = ?
           AND business_id = ?
           AND branch_id = ?
           AND deleted_at IS NULL
         LIMIT 1
         FOR UPDATE"
    );
    $lock->execute([
        $schemeId,
        business_current_id(),
        business_current_branch_id()
    ]);
    $scheme = $lock->fetch(PDO::FETCH_ASSOC);

    if (!$scheme) {
        throw new RuntimeException('Scheme not found in the selected branch.');
    }

    if (!scheme_status_is_active($scheme['status'] ?? null)) {
        throw new RuntimeException('Customers can be confirmed only into an active scheme.');
    }

    $confirmedCount = scheme_confirmed_customer_count($pdo, $schemeId);
    $availableSlots = max(0, (int)$scheme['member_limit'] - $confirmedCount);

    $newCustomerIds = [];
    $customers = [];

    foreach ($customerIds as $customerId) {
        $customer = scheme_customer_find_for_assignment($pdo, $customerId);

        if (!$customer) {
            throw new RuntimeException(
                'One selected customer is inactive or does not belong to the selected branch.'
            );
        }

        $existing = $pdo->prepare(
            "SELECT id, booking_status
             FROM tbl_scheme_customer_bookings
             WHERE business_id = ?
               AND branch_id = ?
               AND scheme_id = ?
               AND customer_id = ?
             LIMIT 1
             FOR UPDATE"
        );
        $existing->execute([
            business_current_id(),
            business_current_branch_id(),
            $schemeId,
            $customerId
        ]);
        $booking = $existing->fetch(PDO::FETCH_ASSOC);

        if ($booking && strtolower(trim((string)$booking['booking_status'])) === 'confirmed') {
            continue;
        }

        $newCustomerIds[] = $customerId;
        $customers[$customerId] = $customer;
    }

    if (!$newCustomerIds) {
        throw new RuntimeException('All selected customers are already confirmed in this scheme.');
    }

    if (count($newCustomerIds) > $availableSlots) {
        throw new RuntimeException(
            'Only ' . $availableSlots . ' available slot(s) remain in this scheme.'
        );
    }

    $findBooking = $pdo->prepare(
        "SELECT id
         FROM tbl_scheme_customer_bookings
         WHERE business_id = ?
           AND branch_id = ?
           AND scheme_id = ?
           AND customer_id = ?
         LIMIT 1"
    );

    $updateBooking = $pdo->prepare(
        "UPDATE tbl_scheme_customer_bookings
         SET booking_date = ?,
             booking_status = 'Confirmed',
             notes = ?,
             confirmed_by = ?,
             confirmed_scheme_id = ?,
             confirmed_at = NOW(),
             updated_at = NOW()
         WHERE id = ?
           AND business_id = ?
           AND branch_id = ?"
    );

    $insertBooking = $pdo->prepare(
        "INSERT INTO tbl_scheme_customer_bookings
        (
            business_id,
            branch_id,
            scheme_id,
            customer_id,
            booking_date,
            booking_status,
            notes,
            created_by,
            confirmed_by,
            confirmed_scheme_id,
            confirmed_at,
            created_at,
            updated_at
        )
        VALUES (?, ?, ?, ?, ?, 'Confirmed', ?, ?, ?, ?, NOW(), NOW(), NOW())"
    );

    $userId = business_current_user_id() ?: null;

    foreach ($newCustomerIds as $customerId) {
        $findBooking->execute([
            business_current_id(),
            business_current_branch_id(),
            $schemeId,
            $customerId
        ]);
        $bookingId = $findBooking->fetchColumn();

        if ($bookingId) {
            $updateBooking->execute([
                $bookingDate,
                $notes !== '' ? $notes : null,
                $userId,
                $schemeId,
                (int)$bookingId,
                business_current_id(),
                business_current_branch_id()
            ]);
        } else {
            $insertBooking->execute([
                business_current_id(),
                business_current_branch_id(),
                $schemeId,
                $customerId,
                $bookingDate,
                $notes !== '' ? $notes : null,
                $userId,
                $userId,
                $schemeId
            ]);
        }
    }

    $pdo->commit();

    $names = array_map(
        static fn($customer) => $customer['name'],
        array_values($customers)
    );

    business_log_activity(
        $pdo,
        'Schemes',
        'Assign Customers',
        'Confirmed ' . count($newCustomerIds) . ' customer(s) into scheme ' .
            $scheme['scheme_name'] . ': ' . implode(', ', $names) . '.',
        $schemeId
    );

    scheme_flash(
        'success',
        count($newCustomerIds) . ' customer(s) confirmed into the scheme successfully.'
    );
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    scheme_flash('error', $exception->getMessage());
}

scheme_redirect('customers.php?id=' . $schemeId);
