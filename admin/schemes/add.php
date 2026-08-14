<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_excel.php';

scheme_require_permission($pdo, 'schemes.create');

$pageTitle = 'Add Chit Scheme';
$pageHeading = 'Add Chit Scheme';
$scheme = scheme_form_values();
$schemeTerms = [];
$error = '';
$importMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        business_verify_csrf();

        $formAction = (string)($_POST['form_action'] ?? 'save_scheme');

        if ($formAction === 'import_excel') {
            if (!isset($_FILES['scheme_excel']) || !is_array($_FILES['scheme_excel'])) {
                throw new RuntimeException('Select a scheme Excel file to import.');
            }

            $upload = $_FILES['scheme_excel'];
            $uploadError = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadError !== UPLOAD_ERR_OK) {
                $messages = [
                    UPLOAD_ERR_INI_SIZE => 'The selected Excel file is larger than the server upload limit.',
                    UPLOAD_ERR_FORM_SIZE => 'The selected Excel file is too large.',
                    UPLOAD_ERR_PARTIAL => 'The Excel upload was interrupted. Please upload it again.',
                    UPLOAD_ERR_NO_FILE => 'Select a scheme Excel file to import.',
                ];
                throw new RuntimeException($messages[$uploadError] ?? 'Unable to upload the scheme Excel file.');
            }

            $originalName = (string)($upload['name'] ?? '');
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if ($extension !== 'xls') {
                throw new RuntimeException('Only the .xls scheme Excel downloaded from the Scheme List is supported.');
            }

            if ((int)($upload['size'] ?? 0) > 5 * 1024 * 1024) {
                throw new RuntimeException('The Excel file must be 5 MB or smaller.');
            }

            $parsed = scheme_excel_parse_import((string)$upload['tmp_name']);
            $scheme = scheme_form_values($parsed['scheme']);
            $scheme['id'] = 0;
            $scheme['scheme_code'] = '';
            $schemeTerms = $parsed['terms'];

            $importMessage = 'Scheme Excel loaded successfully. Customer data was not imported. Review the values, change the scheme name/start date for the new batch, then click Save Scheme. A new scheme code will be generated automatically.';

            if (function_exists('business_log_activity')) {
                business_log_activity(
                    $pdo,
                    'Schemes',
                    'Import Preview',
                    'Loaded a scheme Excel plan into Add Scheme for review. No customer data was imported.',
                    null
                );
            }
        } else {
            $scheme = scheme_read_post();
            if ($scheme['scheme_code'] === '') {
                $scheme['scheme_code'] = scheme_generate_code($pdo);
            }
            scheme_validate($pdo, $scheme);
            $schemeTerms = scheme_build_terms($scheme);

            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO chit_schemes (business_id,branch_id,scheme_code,scheme_name,scheme_mode,scheme_amount,member_limit,duration_months,duration_weeks,start_date,end_date,due_frequency,daily_due_amount,weekly_due_amount,commission_percentage,commission_amount,interest_percentage,per_term_amount,after_bidding_amount,status,notes,created_by,updated_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())');
            $userId = business_current_user_id();
            $stmt->execute([
                business_current_id(), business_current_branch_id(), $scheme['scheme_code'], $scheme['scheme_name'], $scheme['scheme_mode'],
                $scheme['scheme_amount'], $scheme['member_limit'], $scheme['duration_months'], $scheme['duration_weeks'], $scheme['start_date'], $scheme['end_date'],
                $scheme['due_frequency'], $scheme['daily_due_amount'], $scheme['weekly_due_amount'], $scheme['commission_percentage'],
                $scheme['commission_amount'], $scheme['interest_percentage'], $scheme['per_term_amount'], $scheme['after_bidding_amount'],
                $scheme['status'], $scheme['notes'] ?: null, $userId ?: null, $userId ?: null
            ]);
            $schemeId = (int)$pdo->lastInsertId();
            scheme_save_terms($pdo, $schemeId, $schemeTerms);
            $pdo->commit();

            business_log_activity($pdo, 'Schemes', 'Create', 'Created ' . ucfirst($scheme['scheme_mode']) . ' ' . strtolower($scheme['due_frequency']) . ' scheme ' . $scheme['scheme_name'] . ' (' . $scheme['scheme_code'] . ').', $schemeId);
            scheme_flash('success', 'Chit scheme created successfully.');
            scheme_redirect('view.php?id=' . $schemeId);
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
<?php include __DIR__ . '/../includes/business-topbar.php'; ?>
<main class="business-page-content">
    <section class="scheme-page-heading">
        <div>
            <h1>Add Chit Scheme</h1>
            <p>Create a new scheme manually or reuse an exported scheme plan for another batch.</p>
        </div>
        <div class="scheme-heading-actions">
            <a href="index.php" class="scheme-btn"><i class="bi bi-arrow-left"></i> Scheme List</a>
        </div>
    </section>

    <?php if ($error !== ''): ?>
        <div class="scheme-alert error"><i class="bi bi-exclamation-circle-fill"></i><span><?= scheme_escape($error) ?></span></div>
    <?php endif; ?>

    <?php if ($importMessage !== ''): ?>
        <div class="scheme-alert success"><i class="bi bi-check-circle-fill"></i><span><?= scheme_escape($importMessage) ?></span></div>
    <?php endif; ?>

    <section class="scheme-excel-import-card">
        <div class="scheme-excel-import-copy">
            <span class="scheme-excel-import-icon"><i class="bi bi-file-earmark-excel-fill"></i></span>
            <div>
                <h2>Import Existing Scheme Plan</h2>
                <p>Use the Excel downloaded from a scheme row. Only scheme details and term schedule are loaded. Customers, bookings and payments are never copied.</p>
            </div>
        </div>

        <form method="post" enctype="multipart/form-data" class="scheme-excel-import-form" id="schemeExcelImportForm">
            <input type="hidden" name="csrf_token" value="<?= scheme_escape($schemeCsrfToken) ?>">
            <input type="hidden" name="form_action" value="import_excel">
            <label class="scheme-excel-file-picker">
                <i class="bi bi-upload"></i>
                <span id="schemeExcelFileText">Select Scheme Excel</span>
                <input type="file" name="scheme_excel" id="schemeExcelFile" accept=".xls,application/vnd.ms-excel" required>
            </label>
            <button type="submit" class="scheme-btn primary"><i class="bi bi-file-earmark-arrow-up-fill"></i> Import & Fill Form</button>
        </form>
    </section>

    <section class="scheme-form-card">
        <div class="scheme-card-header">
            <div>
                <h2>New Scheme Details</h2>
                <p>Business: <?= scheme_escape($_SESSION['business_name'] ?? '') ?> · Branch: <?= scheme_escape($_SESSION['business_branch_name'] ?? '') ?></p>
            </div>
            <?php if ($importMessage !== ''): ?>
                <span class="scheme-imported-badge"><i class="bi bi-file-earmark-check-fill"></i> Imported Plan - Review Before Saving</span>
            <?php endif; ?>
        </div>
        <?php include __DIR__ . '/_form.php'; ?>
    </section>
</main>

<style>
.scheme-excel-import-card{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:var(--section-gap,16px);padding:16px;background:var(--content-card-bg,#fff);border:1px solid var(--border,#cbd5e1);border-left:4px solid #00a65a;border-radius:var(--card-radius,0);box-shadow:var(--card-shadow,none)}
.scheme-excel-import-copy{min-width:0;display:flex;align-items:center;gap:12px}.scheme-excel-import-icon{flex:0 0 42px;width:42px;height:42px;display:grid;place-items:center;color:#00a65a;background:#e7f7ef;border:1px solid #b7ead1;border-radius:3px;font-size:20px}.scheme-excel-import-copy h2{margin:0;color:var(--heading,#1f2937);font-size:var(--section-heading-size,15px);font-weight:700}.scheme-excel-import-copy p{margin:5px 0 0;color:var(--secondary,#64748b);font-size:var(--paragraph-size,11px);line-height:1.5}.scheme-excel-import-form{flex:0 0 auto;display:flex;align-items:center;gap:8px}.scheme-excel-file-picker{min-height:38px;display:flex;align-items:center;gap:8px;padding:8px 11px;color:var(--text,#333);background:var(--input-bg,#fff);border:1px solid var(--input-border,#cbd5e1);border-radius:var(--input-radius,2px);cursor:pointer;font-size:var(--label-size,11px);font-weight:600}.scheme-excel-file-picker i{color:#00a65a}.scheme-excel-file-picker input{display:none}.scheme-imported-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 9px;color:#087a43;background:#e7f7ef;border:1px solid #b7ead1;border-radius:2px;font-size:10px;font-weight:700}
@media(max-width:900px){.scheme-excel-import-card{align-items:flex-start;flex-direction:column}.scheme-excel-import-form{width:100%;flex-wrap:wrap}.scheme-excel-file-picker{flex:1;min-width:220px}}
@media(max-width:560px){.scheme-excel-import-form,.scheme-excel-import-form .scheme-btn,.scheme-excel-file-picker{width:100%}}
</style>
<script>
(function(){
    var input=document.getElementById('schemeExcelFile');
    var text=document.getElementById('schemeExcelFileText');
    if(input&&text){
        input.addEventListener('change',function(){
            text.textContent=input.files&&input.files[0]?input.files[0].name:'Select Scheme Excel';
        });
    }
})();
</script>

<?php include __DIR__ . '/_styles.php'; ?>
<?php include __DIR__ . '/../includes/business-footer.php'; ?>
