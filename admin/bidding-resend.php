<?php
require_once __DIR__ . '/bidding/_bootstrap.php';

bidding_require_permission($pdo, 'bidding.notify');

function bidding_resend_json(int $status, string $message, array $extra = []): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['message' => $message], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    bidding_resend_json(405, 'Method not allowed.');
}

try {
    bidding_verify_csrf();
    $schemeId = max(0, (int)($_POST['scheme_id'] ?? 0));
    if ($schemeId <= 0) {
        throw new RuntimeException('Select a valid scheme.');
    }

    $channels = [];
    if (!empty($_POST['send_sms'])) {
        $channels[] = 'SMS';
    }
    if (!empty($_POST['send_whatsapp'])) {
        $channels[] = 'WhatsApp';
    }
    if (!$channels) {
        throw new RuntimeException('Select SMS or WhatsApp.');
    }

    $scheme = bidding_scheme($pdo, $schemeId);
    if (!$scheme) {
        throw new RuntimeException('Scheme not found in the selected branch.');
    }

    $stmt = $pdo->prepare("\n        SELECT * FROM scheme_biddings\n        WHERE business_id=? AND branch_id=? AND scheme_id=? AND deleted_at IS NULL\n        ORDER BY term_no DESC, id DESC\n        LIMIT 1\n    ");
    $stmt->execute([bidding_business_id(), bidding_branch_id(), $schemeId]);
    $bidding = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$bidding) {
        throw new RuntimeException('No completed bidding is available to resend.');
    }

    $pdo->beginTransaction();
    $queued = bidding_queue_notifications($pdo, (int)$bidding['id'], $scheme, $bidding, $channels);
    $statusText = $queued > 0 ? 'Resend Requested' : 'Requested - No Recipients';
    $update = $pdo->prepare('UPDATE scheme_biddings SET notification_status=?, updated_by=?, updated_at=NOW() WHERE id=? AND business_id=? AND branch_id=?');
    $update->execute([
        $statusText,
        bidding_user_id() ?: null,
        (int)$bidding['id'],
        bidding_business_id(),
        bidding_branch_id(),
    ]);
    $pdo->commit();

    bidding_log($pdo, 'Notify', 'Re-queued term ' . (int)$bidding['term_no'] . ' bidding notification. Rows queued: ' . $queued . '.', (int)$bidding['id']);
    bidding_resend_json(200, $queued . ' notification request(s) queued.', [
        'queued_notifications' => $queued,
        'bidding_id' => (int)$bidding['id'],
    ]);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    bidding_resend_json($exception instanceof RuntimeException ? 422 : 500, $exception->getMessage());
}
