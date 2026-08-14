<?php
require_once __DIR__ . '/_bootstrap.php';

im_require_any($pdo, ['investments.return', 'investments.edit', 'investments.payout']);
im_require_tables($pdo);
im_require_return_extension($pdo);
[$businessId, $branchId] = im_scope();

$investmentId = max(0, (int)($_GET['id'] ?? $_POST['investment_id'] ?? 0));

function ir_load_investment(
    PDO $pdo,
    int $investmentId,
    int $businessId,
    int $branchId,
    bool $forUpdate = false
): ?array {
    $sql =
        "SELECT
            i.*,
            v.investor_code,
            v.name AS investor_name,
            v.phone,
            v.phone2,
            v.email,
            p.plan_name
         FROM investments i
         INNER JOIN investors v
            ON v.id = i.investor_id
           AND v.business_id = i.business_id
           AND v.branch_id = i.branch_id
         LEFT JOIN investment_plans p
            ON p.id = i.plan_id
         WHERE i.id = ?
           AND i.business_id = ?
           AND i.branch_id = ?
           AND i.deleted_at IS NULL
         LIMIT 1";

    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = $pdo->prepare($sql);
    $statement->execute([$investmentId, $businessId, $branchId]);

    return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
}

function ir_paid_returns_until(
    PDO $pdo,
    int $investmentId,
    int $businessId,
    int $branchId,
    string $returnDate
): float {
    $statement = $pdo->prepare(
        "SELECT COALESCE(SUM(paid_amount), 0)
         FROM investment_payouts
         WHERE investment_id = ?
           AND business_id = ?
           AND branch_id = ?
           AND payout_type IN ('Monthly Interest', 'Yearly Profit Share')
           AND due_date <= ?
           AND status IN ('Paid', 'Partial')"
    );
    $statement->execute([$investmentId, $businessId, $branchId, $returnDate]);

    return (float)$statement->fetchColumn();
}

function ir_store_proof(int $businessId, int $branchId, string $field = 'proof'): ?string
{
    if (
        empty($_FILES[$field]) ||
        !is_array($_FILES[$field]) ||
        (int)$_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    $file = $_FILES[$field];

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Return payment proof upload failed.');
    }

    if ((int)$file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Return payment proof must not exceed 5 MB.');
    }

    $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
        throw new RuntimeException('Proof supports JPG, PNG, WEBP and PDF only.');
    }

    $relativeDirectory = 'uploads/investment-return-proofs/' . $businessId . '/' . $branchId;
    $absoluteDirectory = __DIR__ . '/../' . $relativeDirectory;

    if (
        !is_dir($absoluteDirectory) &&
        !mkdir($absoluteDirectory, 0775, true) &&
        !is_dir($absoluteDirectory)
    ) {
        throw new RuntimeException('Unable to create the return proof directory.');
    }

    $filename = 'return_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $extension;

    if (!move_uploaded_file($file['tmp_name'], $absoluteDirectory . '/' . $filename)) {
        throw new RuntimeException('Unable to save the return proof.');
    }

    return $relativeDirectory . '/' . $filename;
}

function ir_apply_paid_return(
    PDO $pdo,
    array $return,
    array $investment,
    int $businessId,
    int $branchId,
    string $paidDate,
    string $paymentMethod,
    ?string $referenceNo,
    ?string $proofPath,
    int $paidBy
): void {
    $returnId = (int)$return['id'];
    $investmentId = (int)$investment['id'];
    $principalAfter = max((float)$return['principal_after'], 0);
    $returnType = (string)$return['return_type'];
    $returnDate = (string)$return['return_date'];
    $settlementAmount = max((float)$return['settlement_amount'], 0);

    $updateReturn = $pdo->prepare(
        "UPDATE investment_returns
         SET status = 'Paid',
             paid_amount = ?,
             paid_date = ?,
             payment_method = ?,
             reference_no = ?,
             proof_path = COALESCE(?, proof_path),
             approved_by = COALESCE(approved_by, ?),
             approved_at = COALESCE(approved_at, NOW()),
             paid_by = ?
         WHERE id = ?
           AND business_id = ?
           AND branch_id = ?"
    );
    $updateReturn->execute([
        $settlementAmount,
        $paidDate,
        $paymentMethod !== '' ? $paymentMethod : null,
        $referenceNo,
        $proofPath,
        $paidBy,
        $paidBy,
        $returnId,
        $businessId,
        $branchId,
    ]);

    if ($returnType === 'Full Closure') {
        $cancelPayouts = $pdo->prepare(
            "UPDATE investment_payouts
             SET status = 'Cancelled'
             WHERE investment_id = ?
               AND business_id = ?
               AND branch_id = ?
               AND status IN ('Pending', 'Partial')"
        );
        $cancelPayouts->execute([$investmentId, $businessId, $branchId]);

        $investmentUpdate = $pdo->prepare(
            "UPDATE investments
             SET remaining_principal = 0,
                 total_returned_principal = total_returned_principal + ?,
                 status = 'Closed',
                 closed_date = ?,
                 closure_type = 'Early Full Closure',
                 return_notes = ?
             WHERE id = ?
               AND business_id = ?
               AND branch_id = ?"
        );
        $investmentUpdate->execute([
            (float)$return['principal_return_amount'],
            $returnDate,
            (string)($return['request_reason'] ?? ''),
            $investmentId,
            $businessId,
            $branchId,
        ]);
    } else {
        $newMonthlyReturn = round(
            $principalAfter * (float)$investment['monthly_interest_percent'] / 100,
            2
        );
        $newYearProfit = round(
            $principalAfter * (float)$investment['yearly_profit_share_percent'] / 100,
            2
        );

        $futureMonthly = $pdo->prepare(
            "UPDATE investment_payouts
             SET amount = GREATEST(?, paid_amount)
             WHERE investment_id = ?
               AND business_id = ?
               AND branch_id = ?
               AND payout_type = 'Monthly Interest'
               AND due_date > ?
               AND status IN ('Pending', 'Partial')"
        );
        $futureMonthly->execute([
            $newMonthlyReturn,
            $investmentId,
            $businessId,
            $branchId,
            $returnDate,
        ]);

        $futureProfit = $pdo->prepare(
            "UPDATE investment_payouts
             SET amount = GREATEST(?, paid_amount)
             WHERE investment_id = ?
               AND business_id = ?
               AND branch_id = ?
               AND payout_type = 'Yearly Profit Share'
               AND due_date > ?
               AND status IN ('Pending', 'Partial')"
        );
        $futureProfit->execute([
            $newYearProfit,
            $investmentId,
            $businessId,
            $branchId,
            $returnDate,
        ]);

        $futurePrincipal = $pdo->prepare(
            "UPDATE investment_payouts
             SET amount = GREATEST(?, paid_amount)
             WHERE investment_id = ?
               AND business_id = ?
               AND branch_id = ?
               AND payout_type = 'Maturity Principal'
               AND status IN ('Pending', 'Partial')"
        );
        $futurePrincipal->execute([
            $principalAfter,
            $investmentId,
            $businessId,
            $branchId,
        ]);

        $futureReturnStatement = $pdo->prepare(
            "SELECT COALESCE(SUM(amount), 0)
             FROM investment_payouts
             WHERE investment_id = ?
               AND business_id = ?
               AND branch_id = ?
               AND due_date > ?
               AND payout_type IN ('Monthly Interest', 'Yearly Profit Share')
               AND status <> 'Cancelled'"
        );
        $futureReturnStatement->execute([
            $investmentId,
            $businessId,
            $branchId,
            $returnDate,
        ]);
        $futureReturns = (float)$futureReturnStatement->fetchColumn();

        $revisedMaturity = round($principalAfter + $futureReturns, 2);
        $investmentStatus = $principalAfter <= 0.009 ? 'Closed' : 'Active';

        $investmentUpdate = $pdo->prepare(
            "UPDATE investments
             SET remaining_principal = ?,
                 total_returned_principal = total_returned_principal + ?,
                 monthly_interest_amount = ?,
                 yearly_profit_share_amount = ?,
                 maturity_amount = ?,
                 status = ?,
                 closed_date = CASE WHEN ? = 'Closed' THEN ? ELSE closed_date END,
                 closure_type = CASE WHEN ? = 'Closed' THEN 'Partial Withdrawals Completed' ELSE closure_type END,
                 return_notes = ?
             WHERE id = ?
               AND business_id = ?
               AND branch_id = ?"
        );
        $investmentUpdate->execute([
            $principalAfter,
            (float)$return['principal_return_amount'],
            $newMonthlyReturn,
            $newYearProfit,
            $revisedMaturity,
            $investmentStatus,
            $investmentStatus,
            $returnDate,
            $investmentStatus,
            (string)($return['request_reason'] ?? ''),
            $investmentId,
            $businessId,
            $branchId,
        ]);
    }

    im_recalculate_total_paid($pdo, $investmentId, $businessId, $branchId);
}

$investment = ir_load_investment($pdo, $investmentId, $businessId, $branchId);

if (!$investment) {
    http_response_code(404);
    exit('Investment record not found.');
}

$ajaxAction = trim((string)($_GET['ajax'] ?? ''));

if ($ajaxAction === 'calculate') {
    ini_set('display_errors', '0');

    try {
        $returnType = trim((string)($_GET['return_type'] ?? 'Full Closure'));
        $returnDate = trim((string)($_GET['return_date'] ?? date('Y-m-d')));
        $principalReturn = (float)($_GET['principal_return_amount'] ?? 0);
        $interestPolicy = trim((string)($_GET['interest_policy'] ?? 'Completed Monthly Returns'));
        $penaltyPercent = max((float)($_GET['penalty_percent'] ?? 0), 0);
        $otherDeduction = max((float)($_GET['other_deduction'] ?? 0), 0);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $returnDate)) {
            throw new RuntimeException('Enter a valid return date.');
        }

        $currentPrincipal = max(
            (float)($investment['remaining_principal'] ?? 0),
            0
        );

        if ($currentPrincipal <= 0) {
            $currentPrincipal = max((float)$investment['principal_amount'], 0);
        }

        if ($returnType === 'Full Closure') {
            $principalReturn = $currentPrincipal;
        } else {
            $interestPolicy = 'Principal Only';
        }

        $alreadyPaid = ir_paid_returns_until(
            $pdo,
            $investmentId,
            $businessId,
            $branchId,
            $returnDate
        );

        $calculation = im_return_calculation(
            $investment,
            $principalReturn,
            $returnDate,
            $interestPolicy,
            $alreadyPaid,
            $penaltyPercent,
            $otherDeduction
        );

        im_json([
            'status' => 200,
            'data' => $calculation,
            'minimum_holding_months' => (int)($investment['minimum_holding_months'] ?? 3),
            'eligible' => $calculation['completed_months'] >= (int)($investment['minimum_holding_months'] ?? 3),
        ]);
    } catch (Throwable $exception) {
        im_json(['status' => 500, 'message' => $exception->getMessage()], 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        im_verify_csrf();
        $action = trim((string)($_POST['action'] ?? ''));

        if (in_array($action, ['create_request', 'pay_now'], true)) {
            $returnType = trim((string)($_POST['return_type'] ?? 'Full Closure'));
            $returnDate = trim((string)($_POST['return_date'] ?? date('Y-m-d')));
            $principalReturn = (float)($_POST['principal_return_amount'] ?? 0);
            $interestPolicy = trim((string)($_POST['interest_policy'] ?? 'Completed Monthly Returns'));
            $penaltyPercent = max((float)($_POST['penalty_percent'] ?? 0), 0);
            $otherDeduction = max((float)($_POST['other_deduction'] ?? 0), 0);
            $requestReason = trim((string)($_POST['request_reason'] ?? ''));
            $overrideMinimum = !empty($_POST['override_minimum_holding']) ? 1 : 0;
            $overrideReason = trim((string)($_POST['override_reason'] ?? ''));

            if (!in_array($returnType, ['Full Closure', 'Partial Withdrawal'], true)) {
                throw new RuntimeException('Select a valid return type.');
            }

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $returnDate)) {
                throw new RuntimeException('Enter a valid return date.');
            }

            if ($returnDate < (string)$investment['start_date']) {
                throw new RuntimeException('Return date cannot be before the investment start date.');
            }

            if ($returnDate > date('Y-m-d')) {
                throw new RuntimeException('Return date cannot be a future date.');
            }

            $allowedPolicies = [
                'Principal Only',
                'Completed Monthly Returns',
                'Completed Monthly + Completed Year Profit',
                'Completed Monthly + Prorated Profit',
            ];

            if (!in_array($interestPolicy, $allowedPolicies, true)) {
                throw new RuntimeException('Select a valid return calculation policy.');
            }

            $pdo->beginTransaction();
            $lockedInvestment = ir_load_investment(
                $pdo,
                $investmentId,
                $businessId,
                $branchId,
                true
            );

            if (!$lockedInvestment) {
                throw new RuntimeException('Investment record was not found.');
            }

            if (!in_array((string)$lockedInvestment['status'], ['Active'], true)) {
                throw new RuntimeException('Only an active investment can be returned or withdrawn.');
            }

            $openStatement = $pdo->prepare(
                "SELECT id
                 FROM investment_returns
                 WHERE investment_id = ?
                   AND business_id = ?
                   AND branch_id = ?
                   AND status IN ('Requested', 'Approved')
                 LIMIT 1"
            );
            $openStatement->execute([$investmentId, $businessId, $branchId]);

            if ($openStatement->fetchColumn()) {
                throw new RuntimeException('This investment already has an open return request.');
            }

            $currentPrincipal = max((float)$lockedInvestment['remaining_principal'], 0);

            if ($currentPrincipal <= 0) {
                throw new RuntimeException('No principal remains in this investment.');
            }

            if ($returnType === 'Full Closure') {
                $principalReturn = $currentPrincipal;
            } else {
                if ($principalReturn <= 0 || $principalReturn >= $currentPrincipal - 0.009) {
                    throw new RuntimeException(
                        'For a partial withdrawal, enter an amount greater than zero and less than the remaining principal.'
                    );
                }

                $interestPolicy = 'Principal Only';
            }

            $alreadyPaid = ir_paid_returns_until(
                $pdo,
                $investmentId,
                $businessId,
                $branchId,
                $returnDate
            );

            $calculation = im_return_calculation(
                $lockedInvestment,
                $principalReturn,
                $returnDate,
                $interestPolicy,
                $alreadyPaid,
                $penaltyPercent,
                $otherDeduction
            );

            $minimumHolding = max((int)($lockedInvestment['minimum_holding_months'] ?? 3), 0);

            if ($calculation['completed_months'] < $minimumHolding && !$overrideMinimum) {
                throw new RuntimeException(
                    'The minimum holding period is ' . $minimumHolding .
                    ' months. Use the override option with a reason to continue.'
                );
            }

            if ($overrideMinimum && $overrideReason === '') {
                throw new RuntimeException('Enter the minimum holding override reason.');
            }

            $returnNo = im_return_no($pdo, $businessId, $branchId);
            $status = $action === 'pay_now' ? 'Approved' : 'Requested';

            $insert = $pdo->prepare(
                "INSERT INTO investment_returns
                (
                    business_id,
                    branch_id,
                    return_no,
                    investment_id,
                    investor_id,
                    return_type,
                    return_date,
                    completed_months,
                    completed_years,
                    interest_policy,
                    principal_before,
                    principal_return_amount,
                    principal_after,
                    eligible_monthly_return,
                    eligible_profit_share,
                    eligible_total_return,
                    already_paid_return,
                    unpaid_eligible_return,
                    penalty_percent,
                    penalty_amount,
                    other_deduction,
                    settlement_amount,
                    status,
                    request_reason,
                    override_minimum_holding,
                    override_reason,
                    approved_by,
                    approved_at,
                    created_by
                )
                VALUES
                (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
            );
            $insert->execute([
                $businessId,
                $branchId,
                $returnNo,
                $investmentId,
                (int)$lockedInvestment['investor_id'],
                $returnType,
                $returnDate,
                $calculation['completed_months'],
                $calculation['completed_years'],
                $interestPolicy,
                $calculation['principal_before'],
                $calculation['principal_return'],
                $calculation['principal_after'],
                $calculation['eligible_monthly_return'],
                $calculation['eligible_profit_share'],
                $calculation['eligible_total_return'],
                $calculation['already_paid_return'],
                $calculation['unpaid_eligible_return'],
                $calculation['penalty_percent'],
                $calculation['penalty_amount'],
                $calculation['other_deduction'],
                $calculation['settlement_amount'],
                $status,
                $requestReason !== '' ? $requestReason : null,
                $overrideMinimum,
                $overrideReason !== '' ? $overrideReason : null,
                $action === 'pay_now' ? im_user_id() : null,
                $action === 'pay_now' ? date('Y-m-d H:i:s') : null,
                im_user_id(),
            ]);

            $returnId = (int)$pdo->lastInsertId();

            if ($action === 'pay_now') {
                $paymentMethod = trim((string)($_POST['payment_method'] ?? ''));
                $referenceNo = trim((string)($_POST['reference_no'] ?? ''));
                $paidDate = trim((string)($_POST['paid_date'] ?? $returnDate));

                if ($paymentMethod === '') {
                    throw new RuntimeException('Select the return payment method.');
                }

                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $paidDate)) {
                    throw new RuntimeException('Enter a valid paid date.');
                }

                $proofPath = ir_store_proof($businessId, $branchId);

                $returnStatement = $pdo->prepare(
                    "SELECT *
                     FROM investment_returns
                     WHERE id = ?
                       AND business_id = ?
                       AND branch_id = ?
                     LIMIT 1"
                );
                $returnStatement->execute([$returnId, $businessId, $branchId]);
                $createdReturn = $returnStatement->fetch(PDO::FETCH_ASSOC);

                ir_apply_paid_return(
                    $pdo,
                    $createdReturn,
                    $lockedInvestment,
                    $businessId,
                    $branchId,
                    $paidDate,
                    $paymentMethod,
                    $referenceNo !== '' ? $referenceNo : null,
                    $proofPath,
                    im_user_id()
                );
            }

            $pdo->commit();
            im_flash(
                'success',
                $action === 'pay_now'
                    ? 'Investment return paid and completed successfully.'
                    : 'Investment return request created successfully.'
            );
        } elseif (in_array($action, ['approve', 'reject', 'cancel'], true)) {
            $returnId = max(0, (int)($_POST['return_id'] ?? 0));

            $statement = $pdo->prepare(
                "SELECT *
                 FROM investment_returns
                 WHERE id = ?
                   AND investment_id = ?
                   AND business_id = ?
                   AND branch_id = ?
                 LIMIT 1"
            );
            $statement->execute([$returnId, $investmentId, $businessId, $branchId]);
            $return = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$return) {
                throw new RuntimeException('Return request was not found.');
            }

            if ($action === 'approve') {
                if ((string)$return['status'] !== 'Requested') {
                    throw new RuntimeException('Only a requested return can be approved.');
                }

                $update = $pdo->prepare(
                    "UPDATE investment_returns
                     SET status = 'Approved',
                         approved_by = ?,
                         approved_at = NOW()
                     WHERE id = ?"
                );
                $update->execute([im_user_id(), $returnId]);
                im_flash('success', 'Return request approved successfully.');
            } else {
                if (!in_array((string)$return['status'], ['Requested', 'Approved'], true)) {
                    throw new RuntimeException('This return request can no longer be changed.');
                }

                $newStatus = $action === 'reject' ? 'Rejected' : 'Cancelled';
                $update = $pdo->prepare(
                    "UPDATE investment_returns
                     SET status = ?
                     WHERE id = ?"
                );
                $update->execute([$newStatus, $returnId]);
                im_flash('success', 'Return request status updated successfully.');
            }
        } elseif ($action === 'pay_existing') {
            $returnId = max(0, (int)($_POST['return_id'] ?? 0));
            $paidDate = trim((string)($_POST['paid_date'] ?? date('Y-m-d')));
            $paymentMethod = trim((string)($_POST['payment_method'] ?? ''));
            $referenceNo = trim((string)($_POST['reference_no'] ?? ''));

            if ($paymentMethod === '') {
                throw new RuntimeException('Select the return payment method.');
            }

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $paidDate)) {
                throw new RuntimeException('Enter a valid paid date.');
            }

            $pdo->beginTransaction();
            $lockedInvestment = ir_load_investment(
                $pdo,
                $investmentId,
                $businessId,
                $branchId,
                true
            );

            $returnStatement = $pdo->prepare(
                "SELECT *
                 FROM investment_returns
                 WHERE id = ?
                   AND investment_id = ?
                   AND business_id = ?
                   AND branch_id = ?
                 LIMIT 1
                 FOR UPDATE"
            );
            $returnStatement->execute([$returnId, $investmentId, $businessId, $branchId]);
            $return = $returnStatement->fetch(PDO::FETCH_ASSOC);

            if (!$return || !in_array((string)$return['status'], ['Requested', 'Approved'], true)) {
                throw new RuntimeException('The return request is not available for payment.');
            }

            $currentPrincipal = max((float)$lockedInvestment['remaining_principal'], 0);

            if (abs($currentPrincipal - (float)$return['principal_before']) > 0.009) {
                throw new RuntimeException(
                    'The remaining principal has changed after this request. Cancel it and create a new return request.'
                );
            }

            $alreadyPaid = ir_paid_returns_until(
                $pdo,
                $investmentId,
                $businessId,
                $branchId,
                (string)$return['return_date']
            );

            $recalculation = im_return_calculation(
                $lockedInvestment,
                (float)$return['principal_return_amount'],
                (string)$return['return_date'],
                (string)$return['interest_policy'],
                $alreadyPaid,
                (float)$return['penalty_percent'],
                (float)$return['other_deduction']
            );

            $refreshReturn = $pdo->prepare(
                "UPDATE investment_returns
                 SET completed_months = ?,
                     completed_years = ?,
                     principal_before = ?,
                     principal_after = ?,
                     eligible_monthly_return = ?,
                     eligible_profit_share = ?,
                     eligible_total_return = ?,
                     already_paid_return = ?,
                     unpaid_eligible_return = ?,
                     penalty_amount = ?,
                     settlement_amount = ?
                 WHERE id = ?"
            );
            $refreshReturn->execute([
                $recalculation['completed_months'],
                $recalculation['completed_years'],
                $recalculation['principal_before'],
                $recalculation['principal_after'],
                $recalculation['eligible_monthly_return'],
                $recalculation['eligible_profit_share'],
                $recalculation['eligible_total_return'],
                $recalculation['already_paid_return'],
                $recalculation['unpaid_eligible_return'],
                $recalculation['penalty_amount'],
                $recalculation['settlement_amount'],
                $returnId,
            ]);

            $return = array_merge($return, [
                'completed_months' => $recalculation['completed_months'],
                'completed_years' => $recalculation['completed_years'],
                'principal_before' => $recalculation['principal_before'],
                'principal_after' => $recalculation['principal_after'],
                'eligible_monthly_return' => $recalculation['eligible_monthly_return'],
                'eligible_profit_share' => $recalculation['eligible_profit_share'],
                'eligible_total_return' => $recalculation['eligible_total_return'],
                'already_paid_return' => $recalculation['already_paid_return'],
                'unpaid_eligible_return' => $recalculation['unpaid_eligible_return'],
                'penalty_amount' => $recalculation['penalty_amount'],
                'settlement_amount' => $recalculation['settlement_amount'],
            ]);

            $proofPath = ir_store_proof($businessId, $branchId);

            ir_apply_paid_return(
                $pdo,
                $return,
                $lockedInvestment,
                $businessId,
                $branchId,
                $paidDate,
                $paymentMethod,
                $referenceNo !== '' ? $referenceNo : null,
                $proofPath,
                im_user_id()
            );

            $pdo->commit();
            im_flash('success', 'Return settlement paid successfully.');
        } else {
            throw new RuntimeException('Invalid return action.');
        }

        im_redirect('investment-return.php?id=' . $investmentId);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        im_flash('error', $exception->getMessage());
        im_redirect('investment-return.php?id=' . $investmentId);
    }
}

$investment = ir_load_investment($pdo, $investmentId, $businessId, $branchId);
$returnStatement = $pdo->prepare(
    "SELECT *
     FROM investment_returns
     WHERE investment_id = ?
       AND business_id = ?
       AND branch_id = ?
     ORDER BY id DESC"
);
$returnStatement->execute([$investmentId, $businessId, $branchId]);
$returns = $returnStatement->fetchAll(PDO::FETCH_ASSOC);

$openReturn = null;
foreach ($returns as $row) {
    if (in_array((string)$row['status'], ['Requested', 'Approved'], true)) {
        $openReturn = $row;
        break;
    }
}

$currentPrincipal = max((float)($investment['remaining_principal'] ?? 0), 0);
if ($currentPrincipal <= 0 && (string)$investment['status'] === 'Active') {
    $currentPrincipal = max((float)$investment['principal_amount'], 0);
}

$flash = im_take_flash();
$pageTitle = 'Investment Return';
$pageHeading = 'Investment Return';
include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>

    <main class="business-page-content investor-page">
        <section class="investor-heading">
            <div>
                <h1><i class="bi bi-arrow-return-left"></i> Investment Return / Withdrawal</h1>
                <p>
                    <?= im_h($investment['investment_no']) ?> ·
                    <?= im_h($investment['investor_name']) ?> ·
                    <?= im_h($investment['plan_name'] ?: 'Custom Plan') ?>
                </p>
            </div>

            <div class="investor-actions">
                <a href="returns-report.php" class="investor-button neutral">
                    <i class="bi bi-table"></i> Returns Report
                </a>
                <a href="investment-view.php?id=<?= (int)$investmentId ?>" class="investor-button neutral">
                    <i class="bi bi-arrow-left"></i> Investment Details
                </a>
            </div>
        </section>

        <?php if ($flash): ?>
            <div class="investor-alert <?= im_h($flash['type'] ?? 'success') ?>">
                <?= im_h($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>

        <section class="investor-summary-grid">
            <article>
                <span class="purple"><i class="bi bi-currency-rupee"></i></span>
                <div><small>Original Principal</small><strong>₹<?= im_money($investment['principal_amount']) ?></strong></div>
            </article>
            <article>
                <span class="blue"><i class="bi bi-wallet2"></i></span>
                <div><small>Remaining Principal</small><strong>₹<?= im_money($currentPrincipal) ?></strong></div>
            </article>
            <article>
                <span class="green"><i class="bi bi-calendar-check"></i></span>
                <div><small>Minimum Holding</small><strong><?= (int)($investment['minimum_holding_months'] ?? 3) ?> Months</strong></div>
            </article>
            <article>
                <span class="orange"><i class="bi bi-percent"></i></span>
                <div><small>Default Penalty</small><strong><?= im_h(rtrim(rtrim(number_format((float)($investment['early_return_penalty_percent'] ?? 0), 4, '.', ''), '0'), '.')) ?>%</strong></div>
            </article>
        </section>

        <section class="investor-card return-concept-card">
            <div class="investor-card-header">
                <div>
                    <h2>Return Concept</h2>
                    <p>Use full closure when the investor exits completely. Use partial withdrawal when only part of the principal is returned.</p>
                </div>
            </div>

            <div class="return-concept-grid">
                <div>
                    <strong>3 or 6 Month Return</strong>
                    <p>The system counts only fully completed months from the investment start date.</p>
                </div>
                <div>
                    <strong>Full Early Closure</strong>
                    <p>Principal plus eligible unpaid completed returns, less penalty and deductions. Future payouts are cancelled.</p>
                </div>
                <div>
                    <strong>Partial Withdrawal</strong>
                    <p>The selected principal amount is returned. Future monthly and yearly returns are recalculated on the remaining principal.</p>
                </div>
                <div>
                    <strong>No Double Payment</strong>
                    <p>Returns already paid to the investor are deducted from the eligible accrued return before final settlement.</p>
                </div>
            </div>
        </section>

        <?php if ((string)$investment['status'] === 'Active' && $currentPrincipal > 0.009): ?>
            <section class="investor-card">
                <div class="investor-card-header">
                    <div>
                        <h2>Create Return / Withdrawal</h2>
                        <p>Calculation is previewed using the selected date and policy before saving.</p>
                    </div>

                    <?php if ($openReturn): ?>
                        <span class="status-pill warning">Open Request: <?= im_h($openReturn['return_no']) ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($openReturn): ?>
                    <div class="return-open-message">
                        This investment already has an open return request. Approve, pay, reject or cancel it from the history below before creating another request.
                    </div>
                <?php else: ?>
                    <form method="post" enctype="multipart/form-data" class="investor-form" id="returnForm">
                        <input type="hidden" name="csrf_token" value="<?= im_h(im_csrf_token()) ?>">
                        <input type="hidden" name="investment_id" value="<?= (int)$investmentId ?>">

                        <div class="investor-form-grid">
                            <div class="investor-field">
                                <label>Return Type <span>*</span></label>
                                <select name="return_type" id="returnType" required>
                                    <option value="Full Closure">Full Early Closure</option>
                                    <option value="Partial Withdrawal">Partial Principal Withdrawal</option>
                                </select>
                            </div>

                            <div class="investor-field">
                                <label>Return Date <span>*</span></label>
                                <input
                                    type="date"
                                    name="return_date"
                                    id="returnDate"
                                    min="<?= im_h($investment['start_date']) ?>"
                                    max="<?= date('Y-m-d') ?>"
                                    value="<?= date('Y-m-d') ?>"
                                    required
                                >
                            </div>

                            <div class="investor-field">
                                <label>Principal Return Amount <span>*</span></label>
                                <input
                                    type="number"
                                    name="principal_return_amount"
                                    id="principalReturnAmount"
                                    min="0.01"
                                    max="<?= im_h(number_format($currentPrincipal, 2, '.', '')) ?>"
                                    step="0.01"
                                    value="<?= im_h(number_format($currentPrincipal, 2, '.', '')) ?>"
                                    required
                                >
                            </div>

                            <div class="investor-field">
                                <label>Return Calculation Policy <span>*</span></label>
                                <select name="interest_policy" id="interestPolicy">
                                    <option value="Completed Monthly Returns">Completed Monthly Returns</option>
                                    <option value="Principal Only">Principal Only</option>
                                    <option value="Completed Monthly + Completed Year Profit">Monthly + Completed Year Profit</option>
                                    <option value="Completed Monthly + Prorated Profit">Monthly + Prorated Year Profit</option>
                                </select>
                            </div>

                            <div class="investor-field">
                                <label>Penalty Percentage</label>
                                <input
                                    type="number"
                                    name="penalty_percent"
                                    id="penaltyPercent"
                                    min="0"
                                    max="100"
                                    step="0.0001"
                                    value="<?= im_h(number_format((float)($investment['early_return_penalty_percent'] ?? 0), 4, '.', '')) ?>"
                                >
                            </div>

                            <div class="investor-field">
                                <label>Other Deduction</label>
                                <input
                                    type="number"
                                    name="other_deduction"
                                    id="otherDeduction"
                                    min="0"
                                    step="0.01"
                                    value="0.00"
                                >
                            </div>

                            <div class="investor-field full">
                                <label>Return / Withdrawal Reason <span>*</span></label>
                                <textarea name="request_reason" required placeholder="Investor request, emergency, business reason or closure note"></textarea>
                            </div>

                            <div class="investor-field full override-field">
                                <label>
                                    <input type="checkbox" name="override_minimum_holding" id="overrideMinimum" value="1">
                                    Allow return before the minimum holding period
                                </label>
                                <input
                                    type="text"
                                    name="override_reason"
                                    id="overrideReason"
                                    placeholder="Required when minimum holding is overridden"
                                    disabled
                                >
                            </div>
                        </div>

                        <div class="return-calculation-grid">
                            <div><small>Completed Months</small><strong id="completedMonths">0</strong></div>
                            <div><small>Principal Return</small><strong id="previewPrincipal">₹0.00</strong></div>
                            <div><small>Eligible Monthly Return</small><strong id="previewMonthly">₹0.00</strong></div>
                            <div><small>Eligible Profit Share</small><strong id="previewProfit">₹0.00</strong></div>
                            <div><small>Returns Already Paid</small><strong id="previewAlreadyPaid">₹0.00</strong></div>
                            <div><small>Unpaid Eligible Return</small><strong id="previewUnpaid">₹0.00</strong></div>
                            <div><small>Penalty</small><strong id="previewPenalty">₹0.00</strong></div>
                            <div><small>Other Deduction</small><strong id="previewDeduction">₹0.00</strong></div>
                            <div class="settlement"><small>Final Settlement Amount</small><strong id="previewSettlement">₹0.00</strong></div>
                            <div><small>Principal After Return</small><strong id="previewPrincipalAfter">₹0.00</strong></div>
                        </div>

                        <div class="eligibility-message" id="eligibilityMessage"></div>

                        <div class="pay-now-section">
                            <div class="investor-field">
                                <label>Paid Date</label>
                                <input type="date" name="paid_date" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="investor-field">
                                <label>Payment Method</label>
                                <select name="payment_method">
                                    <option value="">Select Method</option>
                                    <option>Cash</option>
                                    <option>Bank Transfer</option>
                                    <option>UPI</option>
                                    <option>Cheque</option>
                                    <option>NEFT / RTGS</option>
                                </select>
                            </div>
                            <div class="investor-field">
                                <label>Reference No</label>
                                <input name="reference_no">
                            </div>
                            <div class="investor-field">
                                <label>Payment Proof</label>
                                <input type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf">
                            </div>
                        </div>

                        <div class="investor-form-actions">
                            <button type="submit" name="action" value="create_request" class="investor-button neutral">
                                <i class="bi bi-file-earmark-plus-fill"></i> Save Return Request
                            </button>
                            <button type="submit" name="action" value="pay_now" class="investor-button success">
                                <i class="bi bi-cash-stack"></i> Pay and Complete Return
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="investor-card">
            <div class="investor-card-header">
                <div>
                    <h2>Return / Withdrawal History</h2>
                    <p><?= number_format(count($returns)) ?> return records for this investment.</p>
                </div>
            </div>

            <div class="investor-table-wrap">
                <table class="investor-table return-table">
                    <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Return No</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Completed Months</th>
                        <th>Principal Returned</th>
                        <th>Eligible Return</th>
                        <th>Penalty + Deduction</th>
                        <th>Settlement</th>
                        <th>Paid</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($returns): ?>
                        <?php foreach ($returns as $index => $return): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><strong><?= im_h($return['return_no']) ?></strong><small><?= im_h($return['interest_policy']) ?></small></td>
                                <td><?= im_h(date('d-m-Y', strtotime($return['return_date']))) ?></td>
                                <td><?= im_h($return['return_type']) ?></td>
                                <td><?= (int)$return['completed_months'] ?></td>
                                <td>₹<?= im_money($return['principal_return_amount']) ?></td>
                                <td>₹<?= im_money($return['unpaid_eligible_return']) ?></td>
                                <td>₹<?= im_money((float)$return['penalty_amount'] + (float)$return['other_deduction']) ?></td>
                                <td><strong>₹<?= im_money($return['settlement_amount']) ?></strong></td>
                                <td>₹<?= im_money($return['paid_amount']) ?></td>
                                <td><span class="status-pill <?= im_h(im_status_class($return['status'])) ?>"><?= im_h($return['status']) ?></span></td>
                                <td>
                                    <div class="return-actions">
                                        <?php if ($return['status'] === 'Requested'): ?>
                                            <form method="post">
                                                <input type="hidden" name="csrf_token" value="<?= im_h(im_csrf_token()) ?>">
                                                <input type="hidden" name="investment_id" value="<?= (int)$investmentId ?>">
                                                <input type="hidden" name="return_id" value="<?= (int)$return['id'] ?>">
                                                <button name="action" value="approve" class="return-action approve" title="Approve"><i class="bi bi-check-lg"></i></button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (in_array($return['status'], ['Requested', 'Approved'], true)): ?>
                                            <button
                                                type="button"
                                                class="return-action pay"
                                                data-pay-return='<?= im_h(json_encode([
                                                    'id' => (int)$return['id'],
                                                    'return_no' => $return['return_no'],
                                                    'settlement_amount' => (float)$return['settlement_amount'],
                                                ])) ?>'
                                                title="Pay Return"
                                            ><i class="bi bi-cash-stack"></i></button>

                                            <form method="post">
                                                <input type="hidden" name="csrf_token" value="<?= im_h(im_csrf_token()) ?>">
                                                <input type="hidden" name="investment_id" value="<?= (int)$investmentId ?>">
                                                <input type="hidden" name="return_id" value="<?= (int)$return['id'] ?>">
                                                <button name="action" value="reject" class="return-action reject" title="Reject"><i class="bi bi-x-lg"></i></button>
                                            </form>

                                            <form method="post">
                                                <input type="hidden" name="csrf_token" value="<?= im_h(im_csrf_token()) ?>">
                                                <input type="hidden" name="investment_id" value="<?= (int)$investmentId ?>">
                                                <input type="hidden" name="return_id" value="<?= (int)$return['id'] ?>">
                                                <button name="action" value="cancel" class="return-action cancel" title="Cancel"><i class="bi bi-slash-circle"></i></button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($return['status'] === 'Paid' && $return['proof_path']): ?>
                                            <a href="../<?= im_h($return['proof_path']) ?>" target="_blank" class="return-action proof" title="View Proof"><i class="bi bi-file-earmark-image"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="12" class="empty-cell">No return or withdrawal has been recorded.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <div class="return-modal" id="returnPayModal" hidden>
        <form method="post" enctype="multipart/form-data" class="investor-card return-modal-card">
            <div class="investor-card-header">
                <div>
                    <h2>Pay Return Settlement</h2>
                    <p id="returnPayTitle"></p>
                </div>
                <button type="button" class="investor-button neutral" id="closeReturnPayModal">Close</button>
            </div>

            <div class="investor-form">
                <input type="hidden" name="csrf_token" value="<?= im_h(im_csrf_token()) ?>">
                <input type="hidden" name="action" value="pay_existing">
                <input type="hidden" name="investment_id" value="<?= (int)$investmentId ?>">
                <input type="hidden" name="return_id" id="payReturnId">

                <div class="investor-form-grid">
                    <div class="investor-field">
                        <label>Settlement Amount</label>
                        <input id="paySettlementAmount" readonly>
                    </div>
                    <div class="investor-field">
                        <label>Paid Date</label>
                        <input type="date" name="paid_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="investor-field">
                        <label>Payment Method</label>
                        <select name="payment_method" required>
                            <option value="">Select Method</option>
                            <option>Cash</option>
                            <option>Bank Transfer</option>
                            <option>UPI</option>
                            <option>Cheque</option>
                            <option>NEFT / RTGS</option>
                        </select>
                    </div>
                    <div class="investor-field">
                        <label>Reference No</label>
                        <input name="reference_no">
                    </div>
                    <div class="investor-field full">
                        <label>Proof</label>
                        <input type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf">
                    </div>
                </div>

                <div class="investor-form-actions">
                    <button class="investor-button success"><i class="bi bi-cash-stack"></i> Pay Settlement</button>
                </div>
            </div>
        </form>
    </div>

    <?php include __DIR__ . '/styles.php'; ?>

    <style>
        .return-concept-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;padding:16px}.return-concept-grid>div{padding:13px;background:color-mix(in srgb,var(--page-bg) 62%,var(--card-bg));border:1px solid var(--border);border-radius:10px}.return-concept-grid strong{color:var(--heading);font-size:12px}.return-concept-grid p{margin:6px 0 0;color:var(--muted);font-size:10px;line-height:1.55}.return-open-message{padding:16px;color:#955f00;background:#fff2d8;font-size:11px;font-weight:700}.override-field label{display:flex;align-items:center;gap:8px}.override-field label input{width:auto;min-height:auto}.return-calculation-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:9px;margin-top:15px}.return-calculation-grid>div{min-height:72px;display:flex;justify-content:center;flex-direction:column;padding:10px 12px;background:color-mix(in srgb,var(--page-bg) 62%,var(--card-bg));border:1px solid var(--border);border-radius:10px}.return-calculation-grid>div.settlement{background:#e8f8ef;border-color:#b8e7cc}.return-calculation-grid small{color:var(--muted);font-size:9px}.return-calculation-grid strong{margin-top:6px;color:var(--heading);font-size:14px}.return-calculation-grid .settlement strong{color:#087a43;font-size:16px}.eligibility-message{margin-top:10px;padding:9px 11px;border-radius:8px;font-size:10px;font-weight:700}.eligibility-message.good{color:#087a43;background:#e8f8ef}.eligibility-message.bad{color:#955f00;background:#fff2d8}.pay-now-section{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:15px;padding-top:15px;border-top:1px solid var(--border)}.return-table{min-width:1450px}.return-actions{display:flex;align-items:center;gap:5px}.return-actions form{margin:0}.return-action{width:30px;height:30px;display:grid;place-items:center;color:#fff;border:0;border-radius:7px;cursor:pointer;text-decoration:none}.return-action.approve{background:var(--success)}.return-action.pay{background:var(--primary)}.return-action.reject{background:var(--danger)}.return-action.cancel{background:var(--warning)}.return-action.proof{background:#1769f6}.return-modal{position:fixed;inset:0;z-index:999;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(20,15,50,.45)}.return-modal[hidden]{display:none}.return-modal-card{width:min(680px,100%);margin:0}@media(max-width:1100px){.return-concept-grid,.return-calculation-grid,.pay-now-section{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:760px){.return-concept-grid,.return-calculation-grid,.pay-now-section{grid-template-columns:1fr}}
    </style>

    <script>
    (function () {
        "use strict";

        var form = document.getElementById("returnForm");

        function money(value) {
            return "₹" + parseFloat(value || 0).toLocaleString("en-IN", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function fetchJson(url) {
            return fetch(url, {
                cache: "no-store",
                credentials: "same-origin",
                headers: {"Accept": "application/json", "X-Requested-With": "XMLHttpRequest"}
            }).then(function (response) {
                return response.text().then(function (text) {
                    var data;
                    try { data = JSON.parse(text); }
                    catch (error) { throw new Error("Server returned invalid calculation data."); }
                    if (!response.ok || !data || parseInt(data.status || 200, 10) >= 400) {
                        throw new Error(data && data.message ? data.message : "Calculation failed.");
                    }
                    return data;
                });
            });
        }

        function updateReturnType() {
            if (!form) return;
            var type = document.getElementById("returnType").value;
            var principal = document.getElementById("principalReturnAmount");
            var policy = document.getElementById("interestPolicy");
            var currentPrincipal = <?= json_encode((float)$currentPrincipal) ?>;

            if (type === "Full Closure") {
                principal.value = currentPrincipal.toFixed(2);
                principal.readOnly = true;
                policy.disabled = false;
            } else {
                principal.readOnly = false;
                if (parseFloat(principal.value || 0) >= currentPrincipal) {
                    principal.value = "";
                }
                policy.value = "Principal Only";
                policy.disabled = true;
            }
        }

        function calculate() {
            if (!form) return;
            var policy = document.getElementById("interestPolicy");
            var params = new URLSearchParams({
                ajax: "calculate",
                id: <?= (int)$investmentId ?>,
                return_type: document.getElementById("returnType").value,
                return_date: document.getElementById("returnDate").value,
                principal_return_amount: document.getElementById("principalReturnAmount").value || 0,
                interest_policy: policy.value,
                penalty_percent: document.getElementById("penaltyPercent").value || 0,
                other_deduction: document.getElementById("otherDeduction").value || 0
            });

            fetchJson(window.location.pathname + "?" + params.toString()).then(function (response) {
                var data = response.data;
                document.getElementById("completedMonths").textContent = data.completed_months;
                document.getElementById("previewPrincipal").textContent = money(data.principal_return);
                document.getElementById("previewMonthly").textContent = money(data.eligible_monthly_return);
                document.getElementById("previewProfit").textContent = money(data.eligible_profit_share);
                document.getElementById("previewAlreadyPaid").textContent = money(data.already_paid_return);
                document.getElementById("previewUnpaid").textContent = money(data.unpaid_eligible_return);
                document.getElementById("previewPenalty").textContent = money(data.penalty_amount);
                document.getElementById("previewDeduction").textContent = money(data.other_deduction);
                document.getElementById("previewSettlement").textContent = money(data.settlement_amount);
                document.getElementById("previewPrincipalAfter").textContent = money(data.principal_after);

                var message = document.getElementById("eligibilityMessage");
                message.className = "eligibility-message " + (response.eligible ? "good" : "bad");
                message.textContent = response.eligible
                    ? "Eligible: the completed holding period is " + data.completed_months + " months."
                    : "Minimum holding is " + response.minimum_holding_months + " months. Use override with a reason to continue.";
            }).catch(function (error) {
                var message = document.getElementById("eligibilityMessage");
                message.className = "eligibility-message bad";
                message.textContent = error.message;
            });
        }

        if (form) {
            ["returnType", "returnDate", "principalReturnAmount", "interestPolicy", "penaltyPercent", "otherDeduction"].forEach(function (id) {
                document.getElementById(id).addEventListener("input", function () {
                    if (id === "returnType") updateReturnType();
                    calculate();
                });
            });

            document.getElementById("overrideMinimum").addEventListener("change", function (event) {
                document.getElementById("overrideReason").disabled = !event.target.checked;
                if (!event.target.checked) document.getElementById("overrideReason").value = "";
            });

            form.addEventListener("submit", function () {
                document.getElementById("interestPolicy").disabled = false;
            });

            updateReturnType();
            calculate();
        }

        var modal = document.getElementById("returnPayModal");
        document.querySelectorAll("[data-pay-return]").forEach(function (button) {
            button.addEventListener("click", function () {
                var row = JSON.parse(button.getAttribute("data-pay-return"));
                document.getElementById("payReturnId").value = row.id;
                document.getElementById("paySettlementAmount").value = money(row.settlement_amount);
                document.getElementById("returnPayTitle").textContent = row.return_no;
                modal.hidden = false;
            });
        });

        document.getElementById("closeReturnPayModal").addEventListener("click", function () {
            modal.hidden = true;
        });
    })();
    </script>

    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
