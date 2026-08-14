<?php
require_once __DIR__ . '/_bootstrap.php';

im_require_any($pdo, ['investments.payout', 'investments.edit']);
im_require_tables($pdo);
[$businessId, $branchId] = im_scope();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    im_redirect('index.php');
}

try {
    im_verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $investmentId = max(0,(int)($_POST['investment_id'] ?? 0));
    $payoutId = max(0,(int)($_POST['payout_id'] ?? 0));

    $statement = $pdo->prepare(
        "SELECT p.*,i.status AS investment_status
         FROM investment_payouts p
         INNER JOIN investments i ON i.id=p.investment_id AND i.business_id=p.business_id AND i.branch_id=p.branch_id
         WHERE p.id=? AND p.investment_id=? AND p.business_id=? AND p.branch_id=? LIMIT 1"
    );
    $statement->execute([$payoutId,$investmentId,$businessId,$branchId]);
    $payout = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$payout) {
        throw new RuntimeException('Payout record not found.');
    }

    $pdo->beginTransaction();

    if ($action === 'reset') {
        $update = $pdo->prepare("UPDATE investment_payouts SET paid_amount=0,status='Pending',paid_date=NULL,payment_method=NULL,reference_no=NULL,proof_path=NULL,notes=NULL,paid_by=NULL WHERE id=?");
        $update->execute([$payoutId]);
    } elseif ($action === 'pay') {
        $paidDate = (string)($_POST['paid_date'] ?? date('Y-m-d'));
        $paidAmount = (float)($_POST['paid_amount'] ?? 0);
        $maximum = (float)$payout['amount'];

        if ($paidAmount <= 0 || $paidAmount > $maximum + 0.009) {
            throw new RuntimeException('Paid amount must be greater than zero and cannot exceed the scheduled amount.');
        }

        $proofPath = $payout['proof_path'];
        if (!empty($_FILES['proof']) && (int)$_FILES['proof']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ((int)$_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Payment proof upload failed.');
            }
            if ((int)$_FILES['proof']['size'] > 5*1024*1024) {
                throw new RuntimeException('Payment proof must not exceed 5 MB.');
            }
            $extension = strtolower(pathinfo((string)$_FILES['proof']['name'],PATHINFO_EXTENSION));
            if (!in_array($extension,['jpg','jpeg','png','webp','pdf'],true)) {
                throw new RuntimeException('Proof supports JPG, PNG, WEBP and PDF only.');
            }
            $relative = 'uploads/investment-proofs/' . $businessId . '/' . $branchId;
            $absolute = __DIR__ . '/../' . $relative;
            if (!is_dir($absolute) && !mkdir($absolute,0775,true) && !is_dir($absolute)) {
                throw new RuntimeException('Unable to create proof directory.');
            }
            $filename = 'payout_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
            if (!move_uploaded_file($_FILES['proof']['tmp_name'],$absolute . '/' . $filename)) {
                throw new RuntimeException('Unable to save proof file.');
            }
            $proofPath = $relative . '/' . $filename;
        }

        $status = $paidAmount + 0.009 >= $maximum ? 'Paid' : 'Partial';
        $update = $pdo->prepare(
            "UPDATE investment_payouts SET paid_amount=?,status=?,paid_date=?,payment_method=?,reference_no=?,proof_path=?,notes=?,paid_by=? WHERE id=?"
        );
        $update->execute([$paidAmount,$status,$paidDate,trim((string)($_POST['payment_method']??''))?:null,trim((string)($_POST['reference_no']??''))?:null,$proofPath,trim((string)($_POST['notes']??''))?:null,im_user_id(),$payoutId]);
    } else {
        throw new RuntimeException('Invalid payout action.');
    }

    $totalPaid = im_recalculate_total_paid(
        $pdo,
        $investmentId,
        $businessId,
        $branchId
    );

    $pendingStatement = $pdo->prepare(
        "SELECT COUNT(*)
         FROM investment_payouts
         WHERE investment_id = ?
           AND business_id = ?
           AND branch_id = ?
           AND status IN ('Pending','Partial')"
    );
    $pendingStatement->execute([$investmentId, $businessId, $branchId]);
    $pendingCount = (int)$pendingStatement->fetchColumn();

    if ((string)$payout['investment_status'] !== 'Closed') {
        $investmentStatus = $pendingCount === 0 ? 'Matured' : 'Active';
        $investmentUpdate = $pdo->prepare(
            "UPDATE investments
             SET status = ?
             WHERE id = ?
               AND business_id = ?
               AND branch_id = ?"
        );
        $investmentUpdate->execute([
            $investmentStatus,
            $investmentId,
            $businessId,
            $branchId,
        ]);
    }

    $pdo->commit();
    im_flash('success',$action==='reset'?'Payout reset successfully.':'Payout recorded successfully.');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    im_flash('error',$exception->getMessage());
}

im_redirect('investment-view.php?id=' . $investmentId);
