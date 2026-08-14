<?php
require_once __DIR__ . '/bidding/_bootstrap.php';

bidding_require_permission($pdo, 'bidding.delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$schemeId = max(0, (int)($_POST['scheme_id'] ?? 0));
$biddingId = max(0, (int)($_POST['bidding_id'] ?? 0));

try {
    bidding_verify_csrf();

    if ($schemeId <= 0 || $biddingId <= 0) {
        throw new RuntimeException('Invalid bidding record.');
    }

    $stmt = $pdo->prepare("\n        SELECT id, term_id, term_no, customer_id\n        FROM scheme_biddings\n        WHERE id=? AND business_id=? AND branch_id=? AND scheme_id=?\n          AND deleted_at IS NULL\n        LIMIT 1\n    ");
    $stmt->execute([
        $biddingId,
        bidding_business_id(),
        bidding_branch_id(),
        $schemeId,
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Bidding entry was not found in the selected branch.');
    }

    /* Do not reopen a term after collection has already been posted against it. */
    if (bidding_table_exists($pdo, 'tbl_scheme_payments')) {
        $paymentColumns = bidding_columns($pdo, 'tbl_scheme_payments');
        if (isset($paymentColumns['business_id'], $paymentColumns['branch_id'], $paymentColumns['tbl_scheme_id'], $paymentColumns['customer_id'])) {
            $conditions = [];
            $params = [
                bidding_business_id(),
                bidding_branch_id(),
                $schemeId,
            ];
            if (isset($paymentColumns['scheme_id'])) {
                $conditions[] = 'scheme_id = ?';
                $params[] = (int)$row['term_id'];
            }
            if (isset($paymentColumns['fixed_month_id'])) {
                $conditions[] = 'fixed_month_id = ?';
                $params[] = (int)$row['term_id'];
            }
            if (isset($paymentColumns['fixed_month_order'])) {
                $conditions[] = 'fixed_month_order = ?';
                $params[] = (int)$row['term_no'];
            }
            if ($conditions) {
                $sql = 'SELECT COUNT(*) FROM tbl_scheme_payments WHERE business_id=? AND branch_id=? AND tbl_scheme_id=? AND (' . implode(' OR ', $conditions) . ')';
                if (isset($paymentColumns['status'])) {
                    $sql .= " AND (status='Active' OR status IS NULL OR status='')";
                }
                if (isset($paymentColumns['deleted_at'])) {
                    $sql .= ' AND deleted_at IS NULL';
                }
                $check = $pdo->prepare($sql);
                $check->execute($params);
                if ((int)$check->fetchColumn() > 0) {
                    throw new RuntimeException('This bidding term already has payment collections. Delete/reverse those collections before deleting the bidding.');
                }
            }
        }
    }

    $pdo->beginTransaction();
    $delete = $pdo->prepare("\n        UPDATE scheme_biddings\n        SET deleted_at=NOW(), updated_by=?, updated_at=NOW()\n        WHERE id=? AND business_id=? AND branch_id=? AND scheme_id=? AND deleted_at IS NULL\n    ");
    $delete->execute([
        bidding_user_id() ?: null,
        $biddingId,
        bidding_business_id(),
        bidding_branch_id(),
        $schemeId,
    ]);
    if ($delete->rowCount() !== 1) {
        throw new RuntimeException('Unable to delete the bidding entry.');
    }
    $pdo->commit();

    bidding_log($pdo, 'Delete', 'Deleted bidding term ' . (int)$row['term_no'] . ' and reopened the term.', $biddingId);
    bidding_flash('success', 'Bidding entry deleted. The term is available for bidding again.');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    bidding_flash('error', $exception->getMessage());
}

bidding_redirect('view_scheme_details.php?key=' . $schemeId);
