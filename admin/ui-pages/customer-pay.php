<?php
ob_start();
date_default_timezone_set('Asia/Kolkata');
require_once __DIR__ . '/../includes/business-auth.php';
$permissionFile = __DIR__ . '/../includes/business-permission.php';
if (is_file($permissionFile)) { require_once $permissionFile; }
require_once __DIR__ . '/../includes/payment-collection-engine.php';
$whatsappFile = __DIR__ . '/../includes/payment-whatsapp.php';
if (is_file($whatsappFile)) { require_once $whatsappFile; }
$auditFile = __DIR__ . '/../includes/audit-log.php';
if (is_file($auditFile)) { require_once $auditFile; }

business_login_check(true);
pce_require($pdo, 'payments.view');

$businessId = pce_business_id();
$branchId = pce_branch_id();
$customerId = max(0, (int)($_REQUEST['customer_id'] ?? 0));
$schemeId = max(0, (int)($_REQUEST['scheme_id'] ?? 0));
$termId = max(0, (int)($_REQUEST['term_id'] ?? $_REQUEST['chit_id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $action = trim((string)$_POST['action']);

        if ($action === 'snapshot') {
            $useAdvance = !empty($_POST['use_advance']);
            $snapshot = pce_snapshot($pdo, $businessId, $branchId, $customerId, $schemeId, $termId, $useAdvance);
            pce_json(array('status'=>200,'snapshot'=>$snapshot));
        }

        if ($action === 'delete_payment') {
            pce_require($pdo, 'payments.delete');
            pce_verify_csrf();

            $paymentId = max(0, (int)($_POST['payment_id'] ?? 0));
            if ($paymentId <= 0 || $customerId <= 0 || $schemeId <= 0 || $termId <= 0) {
                throw new RuntimeException('Invalid payment transaction selected.');
            }

            $paymentColumns = pce_columns($pdo, 'tbl_scheme_payments');
            $transactionSelect = isset($paymentColumns['transaction_ref'])
                ? "COALESCE(transaction_ref, '') AS transaction_ref,"
                : "'' AS transaction_ref,";

            $lookup = $pdo->prepare("
                SELECT id, {$transactionSelect} collection_time
                FROM tbl_scheme_payments
                WHERE id=? AND business_id=? AND branch_id=?
                  AND customer_id=? AND tbl_scheme_id=?
                  AND (scheme_id=? OR fixed_month_id=? OR fixed_month_order=(
                        SELECT term_no FROM chit_scheme_terms
                        WHERE id=? AND business_id=? AND branch_id=? AND scheme_id=? LIMIT 1
                  ))
                  AND " . pce_payment_active_sql('tbl_scheme_payments') . "
                LIMIT 1
            ");
            $lookup->execute(array(
                $paymentId, $businessId, $branchId, $customerId, $schemeId,
                $termId, $termId, $termId, $businessId, $branchId, $schemeId
            ));
            $payment = $lookup->fetch(PDO::FETCH_ASSOC);
            if (!$payment) {
                throw new RuntimeException('Payment entry was not found for the selected term.');
            }

            $pdo->beginTransaction();
            $deleteWhere = array('business_id=?', 'branch_id=?');
            $deleteParams = array($businessId, $branchId);

            if (isset($paymentColumns['transaction_ref']) && trim((string)$payment['transaction_ref']) !== '') {
                $deleteWhere[] = 'transaction_ref=?';
                $deleteParams[] = trim((string)$payment['transaction_ref']);
            } elseif (!empty($payment['collection_time'])) {
                $deleteWhere[] = 'customer_id=?';
                $deleteWhere[] = 'tbl_scheme_id=?';
                $deleteWhere[] = 'collection_time=?';
                $deleteParams[] = $customerId;
                $deleteParams[] = $schemeId;
                $deleteParams[] = (string)$payment['collection_time'];
            } else {
                $deleteWhere[] = 'id=?';
                $deleteParams[] = $paymentId;
            }

            $setSql = array("status='Inactive'");
            $setParams = array();
            if (isset($paymentColumns['deleted_at'])) {
                $setSql[] = 'deleted_at=?';
                $setParams[] = date('Y-m-d H:i:s');
            }
            if (isset($paymentColumns['deleted_by'])) {
                $setSql[] = 'deleted_by=?';
                $setParams[] = pce_user_id() ?: null;
            }

            $delete = $pdo->prepare(
                'UPDATE tbl_scheme_payments SET ' . implode(', ', $setSql) .
                ' WHERE ' . implode(' AND ', $deleteWhere)
            );
            $delete->execute(array_merge($setParams, $deleteParams));
            $deletedRows = $delete->rowCount();
            $pdo->commit();

            pce_audit(
                $pdo,
                'delete',
                $paymentId,
                'Deleted collection transaction from the selected term.',
                array(
                    'payment_id'=>$paymentId,
                    'customer_id'=>$customerId,
                    'scheme_id'=>$schemeId,
                    'term_id'=>$termId,
                    'transaction_ref'=>(string)($payment['transaction_ref'] ?? ''),
                    'rows_reversed'=>$deletedRows
                )
            );

            pce_json(array(
                'status'=>200,
                'message'=>'Payment transaction deleted successfully.',
                'rows_reversed'=>$deletedRows
            ));
        }

        if ($action !== 'save_payment') {
            throw new RuntimeException('Invalid payment action.');
        }

        pce_require($pdo, 'payments.create');
        pce_verify_csrf();

        $paymentDate = trim((string)($_POST['payment_date'] ?? date('Y-m-d')));
        $date = DateTimeImmutable::createFromFormat('Y-m-d', $paymentDate);
        if (!$date || $date->format('Y-m-d') !== $paymentDate) {
            throw new RuntimeException('Select a valid payment date.');
        }

        $receivedAmount = max(0, round(pce_number($_POST['amount'] ?? 0), 2));
        $useAdvance = !empty($_POST['use_advance']);
        $sendWhatsapp = !empty($_POST['send_whatsapp']);
        $remarks = trim((string)($_POST['remarks'] ?? ''));
        $methodId = (int)($_POST['payment_method_id'] ?? 0);
        $method = pce_resolve_payment_method($pdo, $businessId, $branchId, $methodId);
        $proofPath = '';

        $transactionRef = pce_transaction_ref($businessId, $branchId);
        $receiptNo = pce_receipt_no();
        $userId = pce_user_id();
        $userName = pce_user_name();
        $collectionTime = date('Y-m-d H:i:s');

        $pdo->beginTransaction();

        // Serialize collections for the same customer and scheme so two counters
        // cannot collect the same pending installment at the same time.
        $lock = $pdo->prepare("\n            SELECT id FROM tbl_scheme_payments\n            WHERE business_id=? AND branch_id=? AND customer_id=? AND tbl_scheme_id=?\n            FOR UPDATE\n        ");
        $lock->execute(array($businessId, $branchId, $customerId, $schemeId));
        $lock->fetchAll(PDO::FETCH_COLUMN);

        /* Lock the confirmed membership row too; this serializes even the first payment. */
        $membershipLock = $pdo->prepare("
            SELECT id FROM tbl_scheme_customer_bookings
            WHERE business_id=? AND branch_id=? AND customer_id=? AND scheme_id=?
              AND LOWER(TRIM(CAST(booking_status AS CHAR)))='confirmed'
              AND deleted_at IS NULL
            LIMIT 1 FOR UPDATE
        ");
        $membershipLock->execute(array($businessId, $branchId, $customerId, $schemeId));
        if (!$membershipLock->fetchColumn()) {
            throw new RuntimeException('This customer is not an active confirmed member of the selected scheme.');
        }

        $before = pce_snapshot($pdo, $businessId, $branchId, $customerId, $schemeId, $termId, $useAdvance);
        $selectedTerm = $before['term'];
        $finalPayable = (float)$before['final_payable'];
        $advanceToApply = (float)$before['advance_to_apply'];
        $schemeAdvanceLimit = max(0, (float)($selectedTerm['scheme_amount'] ?? 0));

        /*
         * Same maximum rule as the supplied customer-pay.php:
         * - while the selected term has a payable balance, cash cannot exceed it;
         * - after the term is fully covered, a new receipt is saved as advance.
         */
        if ($finalPayable > 0.009) {
            if ($receivedAmount <= 0) {
                throw new RuntimeException('Payment amount must be greater than zero.');
            }
            if ($receivedAmount > $finalPayable + 0.009) {
                throw new RuntimeException(
                    'The payment amount cannot exceed the current payable amount of Rs.' .
                    number_format($finalPayable, 2) . '.'
                );
            }
        } elseif (
            $receivedAmount > 0.009 &&
            $schemeAdvanceLimit > 0 &&
            $receivedAmount > $schemeAdvanceLimit + 0.009
        ) {
            throw new RuntimeException(
                'Advance payment cannot exceed the total scheme amount of Rs.' .
                number_format($schemeAdvanceLimit, 2) . '.'
            );
        }

        /* Save proof only after the authoritative payable validation succeeds. */
        if ($receivedAmount > 0.009) {
            $proofPath = pce_store_proof($businessId, $branchId);
        }

        $insertedIds = array();
        $cashAppliedTotal = 0.0;
        $advanceAppliedTotal = 0.0;
        $advanceDeposit = 0.0;
        $cashPaymentId = 0;
        $advanceAdjustmentId = 0;
        $advanceDepositId = 0;

        /* Apply available advance once to this selected term only. */
        if ($advanceToApply > 0.009) {
            $advanceAdjustmentId = pce_insert_payment($pdo, array(
                'transaction_ref'=>$transactionRef,
                'receipt_no'=>$receiptNo,
                'business_id'=>$businessId,
                'branch_id'=>$branchId,
                'date'=>$paymentDate,
                'amount'=>$advanceToApply,
                'actual_amount'=>$advanceToApply,
                'pay_method'=>'Advance Adjustment',
                'payment_method_id'=>null,
                'payment_proof'=>null,
                'remarks'=>$remarks !== '' ? $remarks : 'Advance adjusted to term ' . (int)$selectedTerm['term_no'],
                'send_sms'=>0,
                'send_whatsapp'=>0,
                'customer_id'=>$customerId,
                'scheme_id'=>$termId,
                'tbl_scheme_id'=>$schemeId,
                'scheme_mode'=>$selectedTerm['scheme_mode'],
                'fixed_month_id'=>$termId,
                'fixed_month_order'=>(int)$selectedTerm['term_no'],
                'pay_type'=>'Advance Adjustment',
                'current_due_amount'=>(float)$before['current_balance'],
                'previous_due_amount'=>$finalPayable,
                'collection_user_id'=>$userName,
                'created_by'=>$userId ?: null,
                'created_by_name'=>$userName,
                'collected_by'=>$userId ?: null,
                'collected_by_name'=>$userName,
                'collection_time'=>$collectionTime,
                'payment_type'=>'advance',
                'is_advance'=>1,
                'advance_amount'=>$advanceToApply,
                'wallet'=>0,
                'status'=>'Active'
            ));
            $insertedIds[] = $advanceAdjustmentId;
            $advanceAppliedTotal = $advanceToApply;
        }

        if ($receivedAmount > 0.009) {
            if ($finalPayable > 0.009) {
                /* Partial/full cash collection belongs only to the selected term. */
                $cashPaymentId = pce_insert_payment($pdo, array(
                    'transaction_ref'=>$transactionRef,
                    'receipt_no'=>$receiptNo,
                    'business_id'=>$businessId,
                    'branch_id'=>$branchId,
                    'date'=>$paymentDate,
                    'amount'=>$receivedAmount,
                    'actual_amount'=>$receivedAmount,
                    'pay_method'=>$method['payment_name'],
                    'payment_method_id'=>(int)$method['id'] > 0 ? (int)$method['id'] : null,
                    'payment_proof'=>$proofPath !== '' ? $proofPath : null,
                    'remarks'=>$remarks !== '' ? $remarks : null,
                    'send_sms'=>0,
                    'send_whatsapp'=>$sendWhatsapp ? 1 : 0,
                    'customer_id'=>$customerId,
                    'scheme_id'=>$termId,
                    'tbl_scheme_id'=>$schemeId,
                    'scheme_mode'=>$selectedTerm['scheme_mode'],
                    'fixed_month_id'=>$termId,
                    'fixed_month_order'=>(int)$selectedTerm['term_no'],
                    'pay_type'=>'Term Collection',
                    'current_due_amount'=>$finalPayable,
                    'previous_due_amount'=>max($finalPayable - $receivedAmount, 0),
                    'collection_user_id'=>$userName,
                    'created_by'=>$userId ?: null,
                    'created_by_name'=>$userName,
                    'collected_by'=>$userId ?: null,
                    'collected_by_name'=>$userName,
                    'collection_time'=>$collectionTime,
                    'payment_type'=>'credit',
                    'is_advance'=>0,
                    'advance_amount'=>0,
                    'wallet'=>0,
                    'status'=>'Active'
                ));
                $insertedIds[] = $cashPaymentId;
                $cashAppliedTotal = $receivedAmount;
            } else {
                /* Selected term is fully covered: the extra receipt becomes advance. */
                $advanceDeposit = $receivedAmount;
                $advanceDepositId = pce_insert_payment($pdo, array(
                    'transaction_ref'=>$transactionRef,
                    'receipt_no'=>$receiptNo,
                    'business_id'=>$businessId,
                    'branch_id'=>$branchId,
                    'date'=>$paymentDate,
                    'amount'=>$advanceDeposit,
                    'actual_amount'=>$advanceDeposit,
                    'pay_method'=>$method['payment_name'],
                    'payment_method_id'=>(int)$method['id'] > 0 ? (int)$method['id'] : null,
                    'payment_proof'=>$proofPath !== '' ? $proofPath : null,
                    'remarks'=>$remarks !== '' ? $remarks : 'Advance collection',
                    'send_sms'=>0,
                    'send_whatsapp'=>$sendWhatsapp ? 1 : 0,
                    'customer_id'=>$customerId,
                    'scheme_id'=>0,
                    'tbl_scheme_id'=>$schemeId,
                    'scheme_mode'=>$selectedTerm['scheme_mode'],
                    'fixed_month_id'=>0,
                    'fixed_month_order'=>0,
                    'pay_type'=>'Advance',
                    'current_due_amount'=>0,
                    'previous_due_amount'=>0,
                    'collection_user_id'=>$userName,
                    'created_by'=>$userId ?: null,
                    'created_by_name'=>$userName,
                    'collected_by'=>$userId ?: null,
                    'collected_by_name'=>$userName,
                    'collection_time'=>$collectionTime,
                    'payment_type'=>'credit',
                    'is_advance'=>1,
                    'advance_amount'=>$advanceDeposit,
                    'wallet'=>0,
                    'status'=>'Active'
                ));
                $insertedIds[] = $advanceDepositId;
            }
        }

        if (!$insertedIds) {
            throw new RuntimeException('Enter an amount or enable available advance adjustment.');
        }

        $pdo->commit();

        $after = pce_snapshot($pdo, $businessId, $branchId, $customerId, $schemeId, $termId, false);
        $primaryPaymentId = $cashPaymentId > 0 ? $cashPaymentId : ($advanceDepositId > 0 ? $advanceDepositId : (int)$insertedIds[0]);
        $whatsappResult = array('sent'=>false,'error'=>'Not requested.');

        if ($sendWhatsapp && $receivedAmount > 0.009 && function_exists('pcw_send_collection')) {
            $advanceOnly = $advanceDepositId > 0;
            $whatsappResult = pcw_send_collection(
                $pdo,
                $businessId,
                $branchId,
                $primaryPaymentId,
                $before['term'],
                array(
                    'payment_date'=>$paymentDate,
                    'received_amount'=>$receivedAmount,
                    'scheduled_amount'=>$before['total_due_before_advance'],
                    'balance_after'=>$after['total_due_before_advance'],
                    'available_advance'=>$after['available_advance']
                ),
                $userName,
                $advanceOnly
            );

            try {
                $update = $pdo->prepare('UPDATE tbl_scheme_payments SET whatsapp_status=?, whatsapp_response=? WHERE business_id=? AND branch_id=? AND transaction_ref=?');
                $update->execute(array(
                    !empty($whatsappResult['sent']) ? 'Sent' : 'Failed',
                    (string)($whatsappResult['response'] ?? $whatsappResult['error'] ?? ''),
                    $businessId,
                    $branchId,
                    $transactionRef
                ));
            } catch (Throwable $ignoreWhatsappStatus) {
            }
        }

        pce_audit($pdo, 'collect', $primaryPaymentId, 'Collected scheme payment ' . $receiptNo . '.', array(
            'customer_id'=>$customerId,
            'scheme_id'=>$schemeId,
            'term_id'=>$termId,
            'received_amount'=>$receivedAmount,
            'cash_applied'=>$cashAppliedTotal,
            'advance_applied'=>$advanceAppliedTotal,
            'advance_deposit'=>$advanceDeposit,
            'transaction_ref'=>$transactionRef,
            'receipt_no'=>$receiptNo
        ));

        pce_json(array(
            'status'=>200,
            'message'=>'Payment saved successfully.',
            'payment_id'=>$primaryPaymentId,
            'payment_ids'=>$insertedIds,
            'receipt_no'=>$receiptNo,
            'transaction_ref'=>$transactionRef,
            'cash_applied'=>round($cashAppliedTotal,2),
            'advance_applied'=>round($advanceAppliedTotal,2),
            'advance_deposit'=>round($advanceDeposit,2),
            'received_amount'=>round($receivedAmount,2),
            'snapshot'=>$after,
            'whatsapp'=>$whatsappResult,
            'receipt_url'=>'chit-collection-receipt.php?id=' . $primaryPaymentId
        ));
    } catch (Throwable $exception) {
        $rolledBack = false;
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
            $rolledBack = true;
        }
        if ($rolledBack && !empty($proofPath)) {
            $proofAbsolute = dirname(__DIR__) . '/' . ltrim((string)$proofPath, '/');
            if (is_file($proofAbsolute)) {
                @unlink($proofAbsolute);
            }
        }
        pce_json(array('status'=>422,'message'=>$exception->getMessage()), 422);
    }
}

if ($customerId <= 0 || $schemeId <= 0 || $termId <= 0) {
    echo '<div class="cp-empty"><i class="bi bi-hand-index-thumb"></i><strong>Select customer, scheme and bidding term.</strong><span>The payment form will load here.</span></div>';
    exit;
}

try {
    $snapshot = pce_snapshot($pdo, $businessId, $branchId, $customerId, $schemeId, $termId, true);
    $methods = pce_payment_methods($pdo, $businessId, $branchId);
    $history = pce_payment_history($pdo, $businessId, $branchId, $customerId, $schemeId, $termId);
} catch (Throwable $exception) {
    echo '<div class="cp-alert error">' . pce_h($exception->getMessage()) . '</div>';
    exit;
}
$term = $snapshot['term'];
?>
<div class="cp-shell" data-customer-id="<?= $customerId ?>" data-scheme-id="<?= $schemeId ?>" data-term-id="<?= $termId ?>" data-csrf-token="<?= pce_h(pce_csrf_token()) ?>">
    <div class="cp-title-row">
        <div>
            <span class="cp-kicker">CUSTOMER COLLECTION</span>
            <h3><?= pce_h($term['customer_name']) ?> <small><?= pce_h($term['customer_code']) ?></small></h3>
            <p><?= pce_h($term['scheme_name']) ?> · <?= pce_h($term['due_frequency']) ?> · Term <?= (int)$term['term_no'] ?> · Bid by <?= pce_h($term['winner_name'] ?: '—') ?></p>
        </div>
        <span class="cp-status <?= $snapshot['month_complete'] ? 'paid' : 'pending' ?>"><?= $snapshot['month_complete'] ? 'Term Paid' : 'Collection Due' ?></span>
    </div>

    <div class="cp-reference-strip">
        <div class="orange"><span>Current Month</span><strong><?= (int)$term['term_no'] ?></strong></div>
        <div class="green"><span>Total Scheme Amount</span><strong>₹<?= pce_money($term['scheme_amount']) ?></strong></div>
        <div class="blue"><span>Discount Amount</span><strong>₹<?= pce_money($term['discount_amount']) ?></strong></div>
        <div class="orange2"><span>Sub Dividend</span><strong>₹<?= pce_money($term['subscriber_dividend']) ?></strong></div>
        <div class="cyan"><span>Settlement Amount</span><strong>₹<?= pce_money($term['settlement_amount']) ?></strong></div>
        <div class="green2"><span>Chit Amount</span><strong>₹<?= pce_money($snapshot['scheduled_amount']) ?></strong></div>
    </div>

    <div class="cp-work-grid">
        <div class="cp-work-left">
            <?php if (pce_can($pdo, 'payments.create')): ?>
            <form id="cpPaymentForm" enctype="multipart/form-data" autocomplete="off">
                <input type="hidden" name="action" value="save_payment">
                <input type="hidden" name="csrf_token" value="<?= pce_h(pce_csrf_token()) ?>">
                <input type="hidden" name="customer_id" value="<?= $customerId ?>">
                <input type="hidden" name="scheme_id" value="<?= $schemeId ?>">
                <input type="hidden" name="term_id" value="<?= $termId ?>">

                <div class="cp-form-grid top-fields">
                    <div class="cp-field">
                        <label>Payment Date <span>*</span></label>
                        <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="cp-field">
                        <label>Available Advance <span>*</span></label>
                        <input type="text" value="<?= pce_h(number_format((float)$snapshot['available_advance'], 2, '.', '')) ?>" readonly>
                    </div>
                    <div class="cp-field">
                        <label>Payable Amount <span>*</span></label>
                        <input type="text" id="cpFinalPayable" value="<?= pce_h(number_format((float)$snapshot['final_payable'], 2, '.', '')) ?>" readonly>
                        <small>Selected term maximum after advance adjustment.</small>
                    </div>
                    <div class="cp-field">
                        <label>Payment Method <span>*</span></label>
                        <select name="payment_method_id" required>
                            <?php foreach ($methods as $method): ?>
                                <option value="<?= (int)$method['id'] ?>" <?= !empty($method['is_default']) ? 'selected' : '' ?>><?= pce_h($method['payment_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cp-field proof-field">
                        <label>Payment Proof</label>
                        <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf">
                        <small>Optional JPG, PNG, WEBP or PDF.</small>
                    </div>
                    <div class="cp-field amount-field">
                        <label>Received Amount <span>*</span></label>
                        <div class="cp-money-input"><span>₹</span><input type="number" name="amount" id="cpAmount" min="0" step="0.01" <?= $snapshot['final_payable'] > 0 ? 'max="' . pce_h(number_format((float)$snapshot['final_payable'],2,'.','')) . '"' : ($term['scheme_amount'] > 0 ? 'max="' . pce_h(number_format((float)$term['scheme_amount'],2,'.','')) . '"' : '') ?> value="<?= $snapshot['final_payable'] > 0 ? pce_h(number_format((float)$snapshot['final_payable'],2,'.','')) : '' ?>" placeholder="<?= $snapshot['final_payable'] > 0 ? 'Maximum ' . pce_h(number_format((float)$snapshot['final_payable'],2,'.','')) : 'Enter advance amount' ?>"></div>
                    </div>
                </div>

                <div class="cp-bottom-values">
                    <div class="danger"><span>Previous Due Amount</span><strong>₹<?= pce_money($snapshot['previous_due_amount']) ?></strong></div>
                    <div class="success"><span>Paid Amount</span><strong>₹<?= pce_money($snapshot['already_paid']) ?></strong></div>
                    <div><span>Amount Collected By</span><strong><?= pce_h(pce_user_name()) ?></strong></div>
                </div>

                <div class="cp-field cp-remarks">
                    <label>Remarks</label>
                    <input type="text" name="remarks" maxlength="500" placeholder="Collection reference / notes">
                </div>

                <div class="cp-options">
                    <label><input type="checkbox" name="use_advance" id="cpUseAdvance" value="1" <?= $snapshot['available_advance'] > 0 ? 'checked' : '' ?>> <span>Use available advance (₹<?= pce_money($snapshot['available_advance']) ?>)</span></label>
                    <label><input type="checkbox" name="send_whatsapp" value="1"> <span>Send WhatsApp</span></label>
                </div>

                <div class="cp-action-row">
                    <div id="cpMessage"></div>
                    <button type="submit" class="cp-submit"><i class="bi bi-check-circle-fill"></i> <?= $snapshot['final_payable'] > 0 ? 'Add Customer Payment' : 'Save Advance' ?></button>
                </div>
            </form>
            <?php else: ?>
                <div class="cp-alert error">You do not have permission to create payments.</div>
            <?php endif; ?>
        </div>

        <div class="cp-work-right">
            <div class="cp-history">
                <div class="cp-history-title"><div><h4>Payment History</h4><small>Selected term only</small></div><span><?= count($history) ?> records</span></div>
                <div class="cp-table-wrap">
                    <table>
                        <thead><tr><th>S.No</th><th>Pay Type</th><th>Actual Paid</th><th>Advance</th><th>Date</th><th>Collected By</th><?php if (pce_can($pdo, 'payments.delete')): ?><th></th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php if ($history): foreach ($history as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><span class="cp-type <?= !empty($row['is_advance']) ? 'advance' : '' ?>"><?= pce_h($row['pay_type'] ?: 'Collection') ?></span></td>
                                <td>₹<?= pce_money($row['actual_amount'] ?? $row['amount']) ?></td>
                                <td>₹<?= pce_money($row['advance_amount']) ?></td>
                                <td><?= pce_h(date('d-m-Y', strtotime((string)($row['collection_time'] ?: $row['created_at'])))) ?></td>
                                <td><?= pce_h($row['collected_by_name'] ?: $row['collection_user_id'] ?: '—') ?></td>
                                <?php if (pce_can($pdo, 'payments.delete')): ?><td><button type="button" class="cp-delete-payment" data-payment-id="<?= (int)$row['id'] ?>" title="Delete complete linked transaction"><i class="bi bi-trash3"></i></button></td><?php endif; ?>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="<?= pce_can($pdo, 'payments.delete') ? 7 : 6 ?>" class="cp-no-record">No payment recorded for this term.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.cp-shell{font-family:Arial,Helvetica,sans-serif;color:#1f2937}.cp-title-row{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin:2px 0 10px}.cp-kicker{font-size:9px;font-weight:700;color:#3c8dbc;letter-spacing:.06em}.cp-title-row h3{margin:3px 0 2px;font-size:17px}.cp-title-row h3 small{font-size:10px;color:#64748b}.cp-title-row p{margin:0;color:#64748b;font-size:10px}.cp-status{padding:5px 8px;border:1px solid #f39c12;color:#a65d00;background:#fff8eb;font-size:10px;font-weight:700}.cp-status.paid{border-color:#00a65a;color:#007b42;background:#ecfff6}.cp-reference-strip{display:grid;grid-template-columns:repeat(6,1fr);gap:4px;margin-bottom:12px}.cp-reference-strip>div{padding:8px 9px;color:#fff;min-height:48px}.cp-reference-strip span{display:block;font-size:8px;font-weight:700;opacity:.95}.cp-reference-strip strong{display:block;font-size:12px;margin-top:4px}.cp-reference-strip .orange{background:#f39c12}.cp-reference-strip .green{background:#00a65a}.cp-reference-strip .blue{background:#3c8dbc}.cp-reference-strip .orange2{background:#f58b00}.cp-reference-strip .cyan{background:#00a6c7}.cp-reference-strip .green2{background:#00a65a}.cp-work-grid{display:grid;grid-template-columns:1.15fr .95fr;gap:14px;align-items:start}.cp-work-left,.cp-work-right{min-width:0}.cp-form-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}.cp-field label{display:block;font-size:11px;font-weight:700;color:#3e6485;margin-bottom:5px}.cp-field label span{color:#dd4b39}.cp-field input,.cp-field select{width:100%;height:38px;border:1px solid #c5d2df;border-radius:0;padding:0 9px;font:12px Arial;background:#fff;color:#1f2937;box-sizing:border-box}.cp-field input:focus,.cp-field select:focus{outline:0;border-color:#3c8dbc;box-shadow:0 0 0 1px #3c8dbc}.cp-field input[readonly]{background:#f3f4f6;color:#425466}.cp-field input[type=file]{padding:7px;height:38px}.cp-field small{display:block;color:#7b8794;font-size:9px;margin-top:4px}.cp-money-input{display:flex;border:1px solid #c5d2df;height:38px;background:#fff}.cp-money-input span{width:34px;display:flex;align-items:center;justify-content:center;background:#f4f7fb;border-right:1px solid #c5d2df;font-weight:700}.cp-money-input input{border:0!important;height:36px}.cp-bottom-values{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:12px}.cp-bottom-values>div{border:1px solid #cbd5e1;background:#fff;padding:8px 10px;min-height:47px}.cp-bottom-values span{display:block;font-size:9px;color:#55708b;font-weight:700}.cp-bottom-values strong{display:block;margin-top:4px;font-size:13px}.cp-bottom-values .danger{background:#ff3b27;color:#fff;border-color:#ff3b27}.cp-bottom-values .danger span{color:#fff}.cp-bottom-values .success{background:#00a65a;color:#fff;border-color:#00a65a}.cp-bottom-values .success span{color:#fff}.cp-remarks{margin-top:10px}.cp-options{display:flex;gap:22px;align-items:center;padding:9px 10px;border:1px solid #cbd5e1;background:#f8fafc;margin-top:10px}.cp-options label{display:flex;gap:7px;align-items:center;font-size:10px;font-weight:700}.cp-options input{accent-color:#3c8dbc}.cp-action-row{display:flex;justify-content:space-between;align-items:center;margin-top:10px}.cp-submit{height:38px;border:0;border-radius:3px;background:#00a65a;color:#fff;padding:0 16px;font-weight:700;cursor:pointer}.cp-submit:disabled{opacity:.6;cursor:not-allowed}#cpMessage{font-size:10px;max-width:70%}.cp-msg-ok{color:#008a4e;font-weight:700}.cp-msg-error{color:#c0392b;font-weight:700}.cp-history{border:1px solid #cbd5e1;background:#fff}.cp-history-title{display:flex;justify-content:space-between;align-items:center;padding:9px 11px;border-top:3px solid #00a6c7;border-bottom:1px solid #cbd5e1}.cp-history-title h4{margin:0;font-size:13px}.cp-history-title small{display:block;font-size:9px;color:#64748b;margin-top:2px}.cp-history-title>span{font-size:9px;color:#64748b}.cp-table-wrap{overflow:auto;max-height:365px}.cp-history table{width:100%;border-collapse:collapse;font-size:10px;min-width:620px}.cp-history th{background:#f4f7fb;text-align:left;color:#52667b;padding:8px;border-bottom:1px solid #cbd5e1;white-space:nowrap}.cp-history td{padding:8px;border-bottom:1px solid #e5eaf0;white-space:nowrap}.cp-type{padding:3px 5px;background:#eaf4ff;color:#2477a8;font-weight:700}.cp-type.advance{background:#eafff4;color:#00894d}.cp-delete-payment{width:28px;height:28px;border:1px solid #f1b7b3;background:#fff5f4;color:#c0392b;display:inline-grid;place-items:center;cursor:pointer;border-radius:2px}.cp-delete-payment:hover{background:#dd4b39;color:#fff}.cp-no-record{text-align:center!important;color:#8a98a8;padding:28px!important}.cp-alert.error{padding:12px;border:1px solid #efb0aa;background:#fff5f4;color:#b42318;font-weight:700}
@media(max-width:1180px){.cp-work-grid{grid-template-columns:1fr}.cp-reference-strip{grid-template-columns:repeat(3,1fr)}}
@media(max-width:760px){.cp-title-row{display:block}.cp-status{display:inline-block;margin-top:7px}.cp-form-grid,.cp-bottom-values,.cp-reference-strip{grid-template-columns:1fr}.cp-options,.cp-action-row{display:block}.cp-options label{margin-bottom:7px}.cp-submit{width:100%;margin-top:9px}#cpMessage{max-width:none}.cp-table-wrap{max-height:none}}
</style>

<script>
(function(){
    'use strict';
    var shell=document.querySelector('.cp-shell');
    if(!shell){return;}
    var form=document.getElementById('cpPaymentForm');
    var useAdvance=document.getElementById('cpUseAdvance');
    var finalPayable=document.getElementById('cpFinalPayable');
    var amount=document.getElementById('cpAmount');
    var message=document.getElementById('cpMessage');
    var submit=form?form.querySelector('button[type="submit"]'):null;
    var shellCustomerId=shell.getAttribute('data-customer-id')||'';
    var shellSchemeId=shell.getAttribute('data-scheme-id')||'';
    var shellTermId=shell.getAttribute('data-term-id')||'';
    var shellCsrf=shell.getAttribute('data-csrf-token')||'';

    function reloadPaymentFragment(){
        var url='ui-pages/customer-pay.php?customer_id='+encodeURIComponent(shellCustomerId)+'&scheme_id='+encodeURIComponent(shellSchemeId)+'&term_id='+encodeURIComponent(shellTermId)+'&_='+Date.now();
        return fetch(url,{credentials:'same-origin'}).then(function(r){return r.text();}).then(function(html){
            var target=document.getElementById('customer_pay');
            if(target){
                target.innerHTML=html;
                Array.prototype.forEach.call(target.querySelectorAll('script'),function(oldScript){
                    var script=document.createElement('script');
                    script.text=oldScript.text;
                    document.body.appendChild(script);
                    document.body.removeChild(script);
                });
            }
        });
    }

    function refreshSnapshot(){
        if(!form){return Promise.resolve();}
        var data=new FormData();
        data.append('action','snapshot');
        data.append('customer_id',shellCustomerId);
        data.append('scheme_id',shellSchemeId);
        data.append('term_id',shellTermId);
        if(useAdvance && useAdvance.checked){data.append('use_advance','1');}
        fetch('ui-pages/customer-pay.php',{method:'POST',body:data,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(j){
                if(j.snapshot){
                    var due=Number(j.snapshot.final_payable||0);
                    var schemeAmount=Number((j.snapshot.term&&j.snapshot.term.scheme_amount)||0);
                    if(finalPayable){if('value' in finalPayable){finalPayable.value=due.toFixed(2);}else{finalPayable.textContent='₹'+due.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}}
                    if(amount){
                        amount.max=(due>0?due:schemeAmount).toFixed(2);
                        if(!amount.dataset.touched){amount.value=due>0?due.toFixed(2):'';}
                    }
                    submit.innerHTML=due>0?'<i class="bi bi-check-circle-fill"></i> Add Customer Payment':'<i class="bi bi-wallet2"></i> Save Advance';
                }
            }).catch(function(){});
    }
    if(useAdvance){useAdvance.addEventListener('change',refreshSnapshot);}
    if(amount){amount.addEventListener('input',function(){amount.dataset.touched='1';});}

    Array.prototype.forEach.call(document.querySelectorAll('.cp-delete-payment'),function(button){
        button.addEventListener('click',function(){
            if(!confirm('Delete this complete payment transaction? Advance adjustment linked to the same receipt will also be reversed.')){return;}
            button.disabled=true;
            var data=new FormData();
            data.append('action','delete_payment');
            data.append('csrf_token',shellCsrf);
            data.append('customer_id',shellCustomerId);
            data.append('scheme_id',shellSchemeId);
            data.append('term_id',shellTermId);
            data.append('payment_id',button.getAttribute('data-payment-id'));
            fetch('ui-pages/customer-pay.php',{method:'POST',body:data,credentials:'same-origin'})
                .then(function(response){return response.json().then(function(body){return {ok:response.ok,body:body};});})
                .then(function(result){
                    if(!result.ok || Number(result.body.status)!==200){throw new Error(result.body.message||'Unable to delete payment.');}
                    window.dispatchEvent(new CustomEvent('ssvmPaymentSaved',{detail:result.body}));
                    return reloadPaymentFragment();
                })
                .catch(function(error){alert(error.message);button.disabled=false;});
        });
    });

    if(form){form.addEventListener('submit',function(event){
        event.preventDefault();
        message.innerHTML='';
        var entered=Number(amount&&amount.value?amount.value:0);
        var maximum=Number(amount&&amount.max?amount.max:0);
        if(entered<0 || (maximum>0 && entered>maximum+0.009)){
            message.innerHTML='<span class="cp-msg-error">Amount cannot exceed ₹'+maximum.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2})+'.</span>';
            if(amount){amount.focus();}
            return;
        }
        submit.disabled=true;
        var old=submit.innerHTML;
        submit.innerHTML='<span class="spinner-border spinner-border-sm"></span> Saving...';
        var data=new FormData(form);
        fetch('ui-pages/customer-pay.php',{method:'POST',body:data,credentials:'same-origin'})
            .then(function(response){return response.json().then(function(body){return {ok:response.ok,body:body};});})
            .then(function(result){
                if(!result.ok || Number(result.body.status)!==200){throw new Error(result.body.message||'Unable to save payment.');}
                message.innerHTML='<span class="cp-msg-ok">'+(result.body.message||'Payment saved.')+' Receipt: '+(result.body.receipt_no||'')+'</span>';
                var eventDetail={detail:result.body};
                window.dispatchEvent(new CustomEvent('ssvmPaymentSaved',eventDetail));
                setTimeout(function(){ reloadPaymentFragment(); },700);
            })
            .catch(function(error){message.innerHTML='<span class="cp-msg-error">'+error.message+'</span>';})
            .then(function(){submit.disabled=false;submit.innerHTML=old;});
    });}
})();
</script>
