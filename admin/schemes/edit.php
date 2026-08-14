<?php
require_once __DIR__ . '/_bootstrap.php';
scheme_require_permission($pdo, 'schemes.edit');
$pageTitle = 'Edit Chit Scheme';
$pageHeading = 'Edit Chit Scheme';
$schemeId = max(0, (int)($_GET['id'] ?? $_POST['id'] ?? 0));
if ($schemeId <= 0) { scheme_flash('error', 'Invalid scheme selected.'); scheme_redirect('index.php'); }
$scheme = scheme_find($pdo, $schemeId);
if (!$scheme) { scheme_flash('error', 'Scheme not found in the selected branch.'); scheme_redirect('index.php'); }
$scheme = scheme_form_values($scheme);
$schemeTerms = scheme_terms($pdo, $schemeId);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        business_verify_csrf();
        $scheme = scheme_read_post($scheme);
        if ($scheme['scheme_code'] === '') { $scheme['scheme_code'] = scheme_generate_code($pdo); }
        scheme_validate($pdo, $scheme, $schemeId);
        $schemeTerms = scheme_build_terms($scheme);

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE chit_schemes SET scheme_code=?,scheme_name=?,scheme_mode=?,scheme_amount=?,member_limit=?,duration_months=?,duration_weeks=?,start_date=?,end_date=?,due_frequency=?,daily_due_amount=?,weekly_due_amount=?,commission_percentage=?,commission_amount=?,interest_percentage=?,per_term_amount=?,after_bidding_amount=?,status=?,notes=?,updated_by=?,updated_at=NOW() WHERE id=? AND business_id=? AND branch_id=? AND deleted_at IS NULL');
        $stmt->execute([
            $scheme['scheme_code'], $scheme['scheme_name'], $scheme['scheme_mode'], $scheme['scheme_amount'], $scheme['member_limit'],
            $scheme['duration_months'], $scheme['duration_weeks'], $scheme['start_date'], $scheme['end_date'], $scheme['due_frequency'], $scheme['daily_due_amount'],
            $scheme['weekly_due_amount'], $scheme['commission_percentage'], $scheme['commission_amount'], $scheme['interest_percentage'],
            $scheme['per_term_amount'], $scheme['after_bidding_amount'], $scheme['status'], $scheme['notes'] ?: null,
            business_current_user_id() ?: null, $schemeId, business_current_id(), business_current_branch_id()
        ]);
        scheme_save_terms($pdo, $schemeId, $schemeTerms);
        $pdo->commit();

        business_log_activity($pdo, 'Schemes', 'Update', 'Updated scheme ' . $scheme['scheme_name'] . ' (' . $scheme['scheme_code'] . ').', $schemeId);
        scheme_flash('success', 'Chit scheme updated successfully.');
        scheme_redirect('view.php?id=' . $schemeId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $error = $e->getMessage();
    }
}

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
<?php include __DIR__ . '/../includes/business-topbar.php'; ?>
<main class="business-page-content">
<section class="scheme-page-heading"><div><h1>Edit Chit Scheme</h1><p>Update <?= scheme_escape($scheme['scheme_name']) ?> · <?= scheme_escape($scheme['scheme_code']) ?></p></div><div class="scheme-heading-actions"><a href="view.php?id=<?= $schemeId ?>" class="scheme-btn"><i class="bi bi-eye"></i> View Scheme</a><a href="index.php" class="scheme-btn"><i class="bi bi-arrow-left"></i> Back</a></div></section>
<?php if ($error !== ''): ?><div class="scheme-alert error"><i class="bi bi-exclamation-circle-fill"></i><span><?= scheme_escape($error) ?></span></div><?php endif; ?>
<section class="scheme-form-card"><div class="scheme-card-header"><div><h2><?= scheme_escape($scheme['scheme_name']) ?></h2><p><?= ucfirst(scheme_escape($scheme['scheme_mode'])) ?> · <?= scheme_escape($scheme['due_frequency']) ?> Plan · <?= scheme_escape($_SESSION['business_branch_name'] ?? '') ?></p></div></div><?php include __DIR__ . '/_form.php'; ?></section>
</main>
<?php include __DIR__ . '/_styles.php'; ?>
<?php include __DIR__ . '/../includes/business-footer.php'; ?>
