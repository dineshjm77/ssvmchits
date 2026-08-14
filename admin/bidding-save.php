<?php
require_once __DIR__ . '/bidding/_bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function bidding_json(int $status, string $message, array $extra = []): void
{
    http_response_code($status >= 400 ? $status : 200);
    echo json_encode(array_merge([
        'status' => $status,
        'message' => $message,
    ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    bidding_require_permission($pdo, 'bidding.create');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Invalid request method.');
    }

    bidding_verify_csrf();

    $schemeId = max(0, (int)($_POST['scheme_id'] ?? 0));
    $termId = max(0, (int)($_POST['term_id'] ?? 0));
    $termNo = max(0, (int)($_POST['term_no'] ?? 0));
    $customerId = max(0, (int)($_POST['customer_id'] ?? 0));
    $biddingDate = trim((string)($_POST['bidding_date'] ?? ''));
    $schemeMode = strtolower(trim((string)($_POST['scheme_mode'] ?? 'dynamic'))) === 'fixed' ? 'fixed' : 'dynamic';

    $number = static function ($value): float {
        $value = str_replace([',', '₹', ' '], '', (string)$value);
        return is_numeric($value) ? (float)$value : 0.0;
    };

    $payableAmount = max(0, $number($_POST['payable_amount'] ?? 0));
    $discountAmount = max(0, $number($_POST['discount_amount'] ?? 0));
    $payoutAmount = max(0, $number($_POST['payout_amount'] ?? 0));
    $commissionAmount = max(0, $number($_POST['commission_amount'] ?? 0));
    $totalDividend = max(0, $number($_POST['total_dividend'] ?? 0));
    $settlementAmount = max(0, $number($_POST['settlement_amount'] ?? 0));
    $subscriberShare = max(0, $number($_POST['subscriber_share'] ?? 0));
    $subscriberDividend = max(0, $number($_POST['subscriber_dividend'] ?? 0));
    $noBiddingAmount = max(0, $number($_POST['no_bidding_amount'] ?? 0));
    $biddingPaidAmount = max(0, $number($_POST['bidding_paid_amount'] ?? 0));
    $sendSms = isset($_POST['send_sms']) ? 1 : 0;
    $sendWhatsapp = isset($_POST['send_whatsapp']) ? 1 : 0;
    $notes = trim((string)($_POST['notes'] ?? ''));

    if ($schemeId <= 0 || $termId <= 0 || $termNo <= 0 || $customerId <= 0) {
        throw new RuntimeException('Scheme, term and customer are required.');
    }

    $date = DateTimeImmutable::createFromFormat('Y-m-d', $biddingDate);
    if (!$date || $date->format('Y-m-d') !== $biddingDate) {
        throw new RuntimeException('Select a valid bidding date.');
    }

    $scheme = bidding_scheme($pdo, $schemeId);
    if (!$scheme) {
        throw new RuntimeException('Scheme not found in the selected branch.');
    }

    $termStatement = $pdo->prepare("\n        SELECT *\n        FROM chit_scheme_terms\n        WHERE id = ?\n          AND business_id = ?\n          AND branch_id = ?\n          AND scheme_id = ?\n          AND term_no = ?\n        LIMIT 1\n    ");
    $termStatement->execute([
        $termId,
        bidding_business_id(),
        bidding_branch_id(),
        $schemeId,
        $termNo,
    ]);
    $term = $termStatement->fetch(PDO::FETCH_ASSOC);
    if (!$term) {
        throw new RuntimeException('The selected scheme term was not found.');
    }

    $eligibleCustomers = bidding_confirmed_customers($pdo, $schemeId, true);
    $eligibleIds = array_map(static function ($row) {
        return (int)$row['customer_id'];
    }, $eligibleCustomers);

    if (!in_array($customerId, $eligibleIds, true)) {
        throw new RuntimeException('The selected customer is not eligible for this bidding.');
    }

    $existingTerm = $pdo->prepare("\n        SELECT id\n        FROM scheme_biddings\n        WHERE business_id = ?\n          AND branch_id = ?\n          AND scheme_id = ?\n          AND term_no = ?\n          AND deleted_at IS NULL\n        LIMIT 1\n    ");
    $existingTerm->execute([
        bidding_business_id(),
        bidding_branch_id(),
        $schemeId,
        $termNo,
    ]);
    if ($existingTerm->fetchColumn()) {
        throw new RuntimeException('This term already has a bidding entry. Refresh the scheme details.');
    }

    $existingCustomer = $pdo->prepare("\n        SELECT id\n        FROM scheme_biddings\n        WHERE business_id = ?\n          AND branch_id = ?\n          AND scheme_id = ?\n          AND customer_id = ?\n          AND deleted_at IS NULL\n        LIMIT 1\n    ");
    $existingCustomer->execute([
        bidding_business_id(),
        bidding_branch_id(),
        $schemeId,
        $customerId,
    ]);
    if ($existingCustomer->fetchColumn()) {
        throw new RuntimeException('This customer already completed bidding in the selected scheme.');
    }

    $schemeAmount = (float)($scheme['scheme_amount'] ?? 0);
    $memberLimit = max(1, (int)($scheme['member_limit'] ?? 1));

    if ($schemeMode === 'dynamic') {
        if ($discountAmount > $schemeAmount) {
            throw new RuntimeException('Discount amount cannot exceed the scheme amount.');
        }

        $totalDividend = max(0, $discountAmount - $commissionAmount);
        $settlementAmount = max(0, $schemeAmount - $discountAmount);
        $subscriberShare = ($schemeAmount - $totalDividend) / $memberLimit;
        $subscriberDividend = $totalDividend / $memberLimit;
        $noBiddingAmount = 0;
        $biddingPaidAmount = 0;
    } else {
        /* Fixed scheme amounts must exactly follow the saved term schedule. */
        $payableAmount = max(0, (float)($term['payable_amount'] ?? 0));
        $discountAmount = max(0, (float)($term['discount_amount'] ?? 0));
        $payoutAmount = max(0, (float)($term['payout_amount'] ?? 0));

        $settlementAmount = $payoutAmount;
        $subscriberShare = $payableAmount;

        /* Compatibility columns used by old reports. */
        $noBiddingAmount = $payableAmount;
        $biddingPaidAmount = $discountAmount;
        $totalDividend = 0;
        $subscriberDividend = 0;
    }

    $channels = [];
    if ($sendSms) {
        $channels[] = 'SMS';
    }
    if ($sendWhatsapp) {
        $channels[] = 'WhatsApp';
    }

    $notificationStatus = $channels ? 'Pending Configuration' : 'Not Requested';

    $pdo->beginTransaction();

    $insert = $pdo->prepare("\n        INSERT INTO scheme_biddings\n        (\n            business_id, branch_id, scheme_id, term_id, term_no, customer_id,\n            bidding_date, scheme_mode, discount_amount, commission_amount,\n            total_dividend, settlement_amount, subscriber_share, subscriber_dividend,\n            no_bidding_amount, bidding_paid_amount, send_sms, send_whatsapp,\n            notification_status, notes, created_by, updated_by, created_at, updated_at\n        )\n        VALUES\n        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())\n    ");

    $userId = bidding_user_id();
    $insert->execute([
        bidding_business_id(),
        bidding_branch_id(),
        $schemeId,
        $termId,
        $termNo,
        $customerId,
        $biddingDate,
        $schemeMode,
        $discountAmount,
        $commissionAmount,
        $totalDividend,
        $settlementAmount,
        $subscriberShare,
        $subscriberDividend,
        $noBiddingAmount,
        $biddingPaidAmount,
        $sendSms,
        $sendWhatsapp,
        $notificationStatus,
        $notes !== '' ? $notes : null,
        $userId ?: null,
        $userId ?: null,
    ]);

    $biddingId = (int)$pdo->lastInsertId();

    $biddingData = [
        'term_no' => $termNo,
        'customer_id' => $customerId,
        'bidding_date' => $biddingDate,
        'settlement_amount' => $settlementAmount,
        'subscriber_share' => $subscriberShare,
        'subscriber_dividend' => $subscriberDividend,
    ];

    $queued = bidding_queue_notifications($pdo, $biddingId, $scheme, $biddingData, $channels);

    if ($channels && $queued === 0) {
        $notificationStatus = 'Requested - No Recipients';
        $update = $pdo->prepare('UPDATE scheme_biddings SET notification_status = ? WHERE id = ?');
        $update->execute([$notificationStatus, $biddingId]);
    }

    $pdo->commit();

    bidding_log(
        $pdo,
        'Create',
        'Created term ' . $termNo . ' bidding for scheme ' . $scheme['scheme_name'] . '. Notification rows queued: ' . $queued . '.',
        $biddingId
    );

    $message = 'Bidding details saved successfully.';
    if ($channels) {
        $message .= ' ' . $queued . ' notification request(s) were queued. API/template configuration can be connected later.';
    }

    bidding_json(200, $message, [
        'bidding_id' => $biddingId,
        'queued_notifications' => $queued,
        'notification_status' => $notificationStatus,
        'redirect' => 'view_scheme_details.php?key=' . $schemeId,
    ]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $status = $exception instanceof RuntimeException ? 422 : 500;
    bidding_json($status, $exception->getMessage());
}
