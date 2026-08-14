<?php
declare(strict_types=1);

ob_start();
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/includes/business-auth.php';
$permissionFile = __DIR__ . '/includes/business-permission.php';
if (is_file($permissionFile)) {
    require_once $permissionFile;
}

business_login_check(true);

function nsm_h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
function nsm_business_id(): int {
    return function_exists('business_current_id')
        ? (int)business_current_id()
        : (int)($_SESSION['business_id'] ?? 0);
}
function nsm_branch_id(): int {
    return function_exists('business_current_branch_id')
        ? (int)business_current_branch_id()
        : (int)($_SESSION['branch_id'] ?? 0);
}
function nsm_is_admin(): bool {
    return !empty($_SESSION['is_business_admin'])
        || !empty($_SESSION['business_user']['is_business_admin'])
        || !empty($_SESSION['is_super_admin']);
}
function nsm_can(PDO $pdo, string $permission): bool {
    if (nsm_is_admin()) {
        return true;
    }
    if (!function_exists('business_can')) {
        return false;
    }
    try {
        $reflection = new ReflectionFunction('business_can');
        return $reflection->getNumberOfParameters() >= 2
            ? (bool)business_can($pdo, $permission)
            : (bool)business_can($permission);
    } catch (Throwable $e) {
        return false;
    }
}
function nsm_table_exists(PDO $pdo, string $table): bool {
    static $cache = array();
    if (array_key_exists($table, $cache)) {
        return $cache[$table];
    }
    try {
        $stmt = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));
        return $cache[$table] = (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}
function nsm_first_table(PDO $pdo, array $tables): string {
    foreach ($tables as $table) {
        if (nsm_table_exists($pdo, (string)$table)) {
            return (string)$table;
        }
    }
    return '';
}
function nsm_columns(PDO $pdo, string $table): array {
    static $cache = array();
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    $cache[$table] = array();
    try {
        $safe = str_replace('`', '``', $table);
        foreach ($pdo->query("SHOW COLUMNS FROM `{$safe}`")->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $cache[$table][(string)$row['Field']] = true;
        }
    } catch (Throwable $e) {
        $cache[$table] = array();
    }
    return $cache[$table];
}
function nsm_first_column(array $columns, array $candidates): string {
    foreach ($candidates as $candidate) {
        if (isset($columns[$candidate])) {
            return (string)$candidate;
        }
    }
    return '';
}
function nsm_active_sql(string $alias, array $columns): string {
    $parts = array();
    if (isset($columns['deleted_at'])) {
        $parts[] = "{$alias}.deleted_at IS NULL";
    }
    if (isset($columns['status'])) {
        $parts[] = "({$alias}.status IS NULL OR TRIM(CAST({$alias}.status AS CHAR)) = '' OR LOWER(TRIM(CAST({$alias}.status AS CHAR))) IN ('1','active','approved','enabled','yes'))";
    }
    return $parts ? implode(' AND ', $parts) : '1=1';
}
function nsm_json(array $payload, int $status = 200): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function nsm_money($value): string {
    return number_format((float)$value, 2);
}

if (!(nsm_is_admin() || nsm_can($pdo, 'whatsapp.send') || nsm_can($pdo, 'messages.send') || nsm_can($pdo, 'schemes.view'))) {
    http_response_code(403);
    exit('You do not have permission to send WhatsApp messages.');
}

$businessId = nsm_business_id();
$branchId = nsm_branch_id();
if ($businessId <= 0 || $branchId <= 0) {
    http_response_code(400);
    exit('Select a valid business branch first.');
}

$schemeTable = nsm_first_table($pdo, array('chit_schemes', 'tbl_scheme'));
$customerTable = nsm_first_table($pdo, array('customers', 'tbl_customer'));
$bookingTable = nsm_first_table($pdo, array('tbl_scheme_customer_bookings', 'scheme_customer_bookings', 'tbl_scheme_details'));
$templateTable = nsm_first_table($pdo, array('whatsapp_templates', 'business_whatsapp_templates', 'tbl_whatsapp_templates', 'whatsapp_message_templates', 'message_templates', 'tbl_message_templates'));

if ($schemeTable === '') {
    http_response_code(500);
    exit('Scheme table was not found.');
}

$schemeColumns = nsm_columns($pdo, $schemeTable);
$customerColumns = $customerTable !== '' ? nsm_columns($pdo, $customerTable) : array();
$bookingColumns = $bookingTable !== '' ? nsm_columns($pdo, $bookingTable) : array();
$templateColumns = $templateTable !== '' ? nsm_columns($pdo, $templateTable) : array();

$schemeNameColumn = nsm_first_column($schemeColumns, array('scheme_name', 'name')) ?: 'id';
$schemeCodeColumn = nsm_first_column($schemeColumns, array('scheme_code', 'code'));
$schemeAmountColumn = nsm_first_column($schemeColumns, array('scheme_amount', 'amount', 'chit_amount'));
$customerNameColumn = nsm_first_column($customerColumns, array('name', 'customer_name', 'full_name'));
$customerWhatsappColumn = nsm_first_column($customerColumns, array('whatsapp', 'whatsapp_number', 'whatsapp_no'));
$customerPhoneColumn = nsm_first_column($customerColumns, array('phone', 'mobile', 'phone_number'));
$customerPhone2Column = nsm_first_column($customerColumns, array('phone2', 'alternate_phone', 'secondary_phone'));
$bookingCustomerColumn = nsm_first_column($bookingColumns, array('customer_id', 'tbl_customer_id'));
$bookingSchemeColumn = nsm_first_column($bookingColumns, array('scheme_id', 'tbl_scheme_id'));

$templateNameColumn = nsm_first_column($templateColumns, array('template_name', 'api_template_name', 'name', 'template_key'));
$templateLabelColumn = nsm_first_column($templateColumns, array('display_name', 'title', 'label', 'template_title', 'template_name', 'name'));
$templateLanguageColumn = nsm_first_column($templateColumns, array('language_code', 'language', 'lang_code'));
$templateBodyColumn = nsm_first_column($templateColumns, array('body', 'body_text', 'message_body', 'template_body', 'content'));
$templateCategoryColumn = nsm_first_column($templateColumns, array('category', 'module', 'template_type', 'type'));

$schemes = array();
$templates = array();
$totalCustomers = 0;
$totalRecipients = 0;

try {
    $select = array(
        's.id',
        "s.`{$schemeNameColumn}` AS scheme_name",
        $schemeCodeColumn !== '' ? "COALESCE(s.`{$schemeCodeColumn}`, '') AS scheme_code" : "CONCAT('SCH-', LPAD(s.id, 5, '0')) AS scheme_code",
        $schemeAmountColumn !== '' ? "COALESCE(s.`{$schemeAmountColumn}`, 0) AS scheme_amount" : '0 AS scheme_amount'
    );
    $where = array(nsm_active_sql('s', $schemeColumns));
    $params = array();
    if (isset($schemeColumns['business_id'])) {
        $where[] = 's.business_id = ?';
        $params[] = $businessId;
    }
    if (isset($schemeColumns['branch_id'])) {
        $where[] = 's.branch_id = ?';
        $params[] = $branchId;
    }
    $stmt = $pdo->prepare('SELECT ' . implode(', ', $select) . " FROM `{$schemeTable}` s WHERE " . implode(' AND ', $where) . " ORDER BY s.`{$schemeNameColumn}` ASC");
    $stmt->execute($params);
    $schemes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $schemes = array();
}

if ($templateTable !== '' && $templateNameColumn !== '') {
    try {
        $select = array(
            't.id',
            "t.`{$templateNameColumn}` AS template_name",
            $templateLabelColumn !== '' ? "COALESCE(t.`{$templateLabelColumn}`, t.`{$templateNameColumn}`) AS template_label" : "t.`{$templateNameColumn}` AS template_label",
            $templateLanguageColumn !== '' ? "COALESCE(t.`{$templateLanguageColumn}`, 'ta') AS language_code" : "'ta' AS language_code",
            $templateBodyColumn !== '' ? "COALESCE(t.`{$templateBodyColumn}`, '') AS template_body" : "'' AS template_body",
            $templateCategoryColumn !== '' ? "COALESCE(t.`{$templateCategoryColumn}`, '') AS template_category" : "'' AS template_category"
        );
        $where = array(nsm_active_sql('t', $templateColumns));
        $params = array();
        if (isset($templateColumns['business_id'])) {
            $where[] = '(t.business_id = ? OR t.business_id IS NULL OR t.business_id = 0)';
            $params[] = $businessId;
        }
        if (isset($templateColumns['branch_id'])) {
            $where[] = '(t.branch_id = ? OR t.branch_id IS NULL OR t.branch_id = 0)';
            $params[] = $branchId;
        }
        $stmt = $pdo->prepare('SELECT ' . implode(', ', $select) . " FROM `{$templateTable}` t WHERE " . implode(' AND ', $where) . ' ORDER BY template_label ASC');
        $stmt->execute($params);
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $templates = array();
    }
}

if ($customerTable !== '') {
    try {
        $recipientParts = array();
        foreach (array($customerWhatsappColumn, $customerPhoneColumn, $customerPhone2Column) as $column) {
            if ($column !== '') {
                $recipientParts[] = "NULLIF(TRIM(c.`{$column}`), '')";
            }
        }
        $recipientExpression = $recipientParts ? 'COALESCE(' . implode(', ', $recipientParts) . ')' : "''";
        $where = array(nsm_active_sql('c', $customerColumns));
        $params = array();
        if (isset($customerColumns['business_id'])) {
            $where[] = 'c.business_id = ?';
            $params[] = $businessId;
        }
        if (isset($customerColumns['branch_id'])) {
            $where[] = 'c.branch_id = ?';
            $params[] = $branchId;
        }
        $stmt = $pdo->prepare("SELECT COUNT(*) total_customers, SUM(CASE WHEN {$recipientExpression} IS NOT NULL AND {$recipientExpression} <> '' THEN 1 ELSE 0 END) total_recipients FROM `{$customerTable}` c WHERE " . implode(' AND ', $where));
        $stmt->execute($params);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC) ?: array();
        $totalCustomers = (int)($summary['total_customers'] ?? 0);
        $totalRecipients = (int)($summary['total_recipients'] ?? 0);
    } catch (Throwable $e) {
        $totalCustomers = 0;
        $totalRecipients = 0;
    }
}

if (($_GET['ajax'] ?? '') === 'scheme_summary') {
    try {
        $schemeId = trim((string)($_GET['scheme_id'] ?? ''));
        if ($customerTable === '' || $bookingTable === '' || $bookingCustomerColumn === '' || $bookingSchemeColumn === '' || $customerNameColumn === '') {
            nsm_json(array('status' => 200, 'customer_count' => 0, 'recipient_count' => 0, 'sample_customers' => array(), 'message' => 'Recipient preview is unavailable for this table structure.'));
        }
        $recipientParts = array();
        foreach (array($customerWhatsappColumn, $customerPhoneColumn, $customerPhone2Column) as $column) {
            if ($column !== '') {
                $recipientParts[] = "NULLIF(TRIM(c.`{$column}`), '')";
            }
        }
        $recipientExpression = $recipientParts ? 'COALESCE(' . implode(', ', $recipientParts) . ')' : "''";
        $where = array(nsm_active_sql('c', $customerColumns));
        $params = array();
        if (isset($bookingColumns['business_id'])) {
            $where[] = 'b.business_id = ?';
            $params[] = $businessId;
        }
        if (isset($bookingColumns['branch_id'])) {
            $where[] = 'b.branch_id = ?';
            $params[] = $branchId;
        }
        if (isset($bookingColumns['booking_status'])) {
            $where[] = "(b.booking_status IS NULL OR TRIM(CAST(b.booking_status AS CHAR)) = '' OR LOWER(TRIM(CAST(b.booking_status AS CHAR))) IN ('1','active','confirmed','approved'))";
        }
        if (isset($bookingColumns['deleted_at'])) {
            $where[] = 'b.deleted_at IS NULL';
        }
        if (isset($customerColumns['business_id'])) {
            $where[] = 'c.business_id = ?';
            $params[] = $businessId;
        }
        if (isset($customerColumns['branch_id'])) {
            $where[] = 'c.branch_id = ?';
            $params[] = $branchId;
        }
        if ($schemeId !== '' && $schemeId !== '*') {
            $where[] = "b.`{$bookingSchemeColumn}` = ?";
            $params[] = (int)$schemeId;
        }
        $stmt = $pdo->prepare("SELECT DISTINCT c.id, c.`{$customerNameColumn}` customer_name, {$recipientExpression} recipient_number FROM `{$bookingTable}` b INNER JOIN `{$customerTable}` c ON c.id = b.`{$bookingCustomerColumn}` WHERE " . implode(' AND ', $where) . " ORDER BY c.`{$customerNameColumn}` ASC LIMIT 5000");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $numbers = array();
        $samples = array();
        foreach ($rows as $row) {
            $number = preg_replace('/\D+/', '', (string)($row['recipient_number'] ?? ''));
            if ($number === '') {
                continue;
            }
            if (strlen($number) === 10) {
                $number = '91' . $number;
            }
            if (isset($numbers[$number])) {
                continue;
            }
            $numbers[$number] = true;
            if (count($samples) < 5) {
                $samples[] = array('name' => (string)$row['customer_name'], 'number' => $number);
            }
        }
        nsm_json(array('status' => 200, 'customer_count' => count($rows), 'recipient_count' => count($numbers), 'sample_customers' => $samples));
    } catch (Throwable $e) {
        nsm_json(array('status' => 500, 'message' => $e->getMessage()), 500);
    }
}

$pageTitle = 'Scheme WhatsApp Message';
$pageHeading = 'Scheme WhatsApp Message';
include __DIR__ . '/includes/business-header.php';
include __DIR__ . '/includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/includes/business-topbar.php'; ?>

    <main class="business-page-content wa-page">
        <section class="wa-heading">
            <div>
                <h1><i class="bi bi-whatsapp"></i> Scheme WhatsApp Message</h1>
                <p>Send an approved WhatsApp template to one scheme or all active scheme customers.</p>
            </div>
            <a href="dashboard.php" class="wa-btn neutral"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
        </section>

        <section class="wa-summary-grid">
            <article class="wa-summary-card blue"><span><i class="bi bi-layers-fill"></i></span><div><small>Active Schemes</small><strong><?= number_format(count($schemes)) ?></strong></div></article>
            <article class="wa-summary-card purple"><span><i class="bi bi-people-fill"></i></span><div><small>Active Customers</small><strong><?= number_format($totalCustomers) ?></strong></div></article>
            <article class="wa-summary-card green"><span><i class="bi bi-whatsapp"></i></span><div><small>Available Recipients</small><strong><?= number_format($totalRecipients) ?></strong></div></article>
            <article class="wa-summary-card orange"><span><i class="bi bi-file-earmark-text-fill"></i></span><div><small>Updated Templates</small><strong><?= number_format(count($templates)) ?></strong></div></article>
        </section>

        <section class="wa-layout">
            <article class="wa-card">
                <div class="wa-card-header">
                    <div><h2><i class="bi bi-send-fill"></i> WhatsApp Message Details</h2><p>Select audience, amount and your updated approved template.</p></div>
                    <span class="wa-pill"><i class="bi bi-shield-check"></i> Template Message</span>
                </div>

                <form id="schemeWhatsappForm" class="wa-form" method="post" enctype="multipart/form-data" autocomplete="off">
                    <div class="wa-form-grid">
                        <div class="wa-field full">
                            <label for="scheme_id">Select Scheme <b>*</b></label>
                            <select name="scheme_id" id="scheme_id" required>
                                <option value="">Select Scheme</option>
                                <option value="*">All Active Schemes</option>
                                <?php foreach ($schemes as $scheme): ?>
                                    <option value="<?= (int)$scheme['id'] ?>" data-name="<?= nsm_h($scheme['scheme_name']) ?>" data-code="<?= nsm_h($scheme['scheme_code']) ?>" data-amount="<?= nsm_h($scheme['scheme_amount']) ?>">
                                        <?= nsm_h($scheme['scheme_name']) ?> - ₹<?= nsm_h(nsm_money($scheme['scheme_amount'])) ?><?= trim((string)$scheme['scheme_code']) !== '' ? ' - ' . nsm_h($scheme['scheme_code']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="wa-field">
                            <label for="amount">Amount <b>*</b></label>
                            <div class="wa-money"><span>₹</span><input type="number" name="amount" id="amount" min="0" step="0.01" placeholder="Enter amount" required></div>
                        </div>

                        <div class="wa-field">
                            <label for="language_code">Language <b>*</b></label>
                            <select name="language_code" id="language_code" required>
                                <option value="ta" selected>Tamil - ta</option>
                                <option value="ta_IN">Tamil India - ta_IN</option>
                                <option value="en">English - en</option>
                                <option value="en_US">English US - en_US</option>
                            </select>
                        </div>

                        <?php if ($templates): ?>
                            <div class="wa-field full">
                                <label for="template_selector">Updated WhatsApp Template <b>*</b></label>
                                <select id="template_selector" required>
                                    <option value="">Select Template</option>
                                    <?php foreach ($templates as $template): ?>
                                        <option value="<?= (int)$template['id'] ?>" data-name="<?= nsm_h($template['template_name']) ?>" data-language="<?= nsm_h($template['language_code']) ?>" data-body="<?= nsm_h($template['template_body']) ?>" data-category="<?= nsm_h($template['template_category']) ?>">
                                            <?= nsm_h($template['template_label']) ?> - <?= nsm_h($template['template_name']) ?> - <?= nsm_h($template['language_code']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="template_id" id="template_id">
                            </div>
                        <?php endif; ?>

                        <div class="wa-field <?= $templates ? '' : 'full' ?>">
                            <label for="template_name">API Template Name <b>*</b></label>
                            <input type="text" name="template_name" id="template_name" value="<?= $templates ? '' : 'tamilinfo3' ?>" placeholder="Example: chit_payment_reminder" required>
                        </div>

                        <?php if ($templates): ?>
                            <div class="wa-field">
                                <label for="template_category">Template Category</label>
                                <input type="text" id="template_category" readonly placeholder="General">
                            </div>
                        <?php endif; ?>
                    </div>

                    <input type="hidden" name="business_id" value="<?= (int)$businessId ?>">
                    <input type="hidden" name="branch_id" value="<?= (int)$branchId ?>">
                    <input type="hidden" name="send_whatsapp" value="1">
                    <input type="hidden" name="Sendwhatsapp" value="Sendwhatsapp">
                    <input type="hidden" name="form1" value="1">

                    <section class="wa-preview-card">
                        <div class="wa-preview-header"><div><strong><i class="bi bi-chat-left-text-fill"></i> Template Preview</strong><small>Sample customer preview</small></div><span id="templateBadge">No template selected</span></div>
                        <div class="wa-phone-bg"><div class="wa-bubble"><pre id="previewText">Select an approved template to preview the message.</pre><small><?= date('h:i A') ?></small></div></div>
                    </section>

                    <section class="wa-recipient-card">
                        <div class="wa-recipient-main"><span><i class="bi bi-people-fill"></i></span><div><small>Selected Audience</small><strong id="recipientTitle">Select a scheme to calculate recipients</strong></div></div>
                        <div class="wa-count"><small>Customers</small><strong id="customerCount">0</strong></div>
                        <div class="wa-count"><small>Valid WhatsApp</small><strong id="recipientCount">0</strong></div>
                        <div class="wa-samples" id="sampleCustomers">No recipients loaded.</div>
                    </section>

                    <label class="wa-confirm"><input type="checkbox" id="confirm_send" required><span>I confirm that this is an approved WhatsApp template and I want to send it to the selected customers.</span></label>

                    <div class="wa-actions">
                        <button type="submit" id="sendButton" class="wa-btn whatsapp"><i class="bi bi-whatsapp"></i> Send WhatsApp</button>
                        <button type="button" id="resetButton" class="wa-btn neutral"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
                    </div>
                </form>
            </article>

            <aside class="wa-side">
                <article class="wa-card compact">
                    <div class="wa-card-header"><div><h2><i class="bi bi-braces"></i> Template Variables</h2><p>Common values supported by your API.</p></div></div>
                    <div class="wa-vars">
                        <div><code>{{customer_name}}</code><span>Customer name</span></div>
                        <div><code>{{scheme_name}}</code><span>Scheme name</span></div>
                        <div><code>{{scheme_amount}}</code><span>Scheme amount</span></div>
                        <div><code>{{amount}}</code><span>Entered amount</span></div>
                        <div><code>{{date}}</code><span>Current date</span></div>
                        <div><code>{{business_name}}</code><span>Business name</span></div>
                    </div>
                </article>

                <article class="wa-card compact">
                    <div class="wa-card-header"><div><h2><i class="bi bi-info-circle-fill"></i> Sending Notes</h2><p>Important sending rules.</p></div></div>
                    <ul class="wa-rules">
                        <li>Only active or confirmed scheme customers should be sent.</li>
                        <li>Phone, phone2 and WhatsApp numbers should be de-duplicated.</li>
                        <li>Indian numbers should be normalized with country code 91.</li>
                        <li>The existing API remains: <code>apis/sendsms-all-customer.php</code>.</li>
                        <li>Success, failed and skipped counts are shown after processing.</li>
                    </ul>
                </article>
            </aside>
        </section>
    </main>

    <div class="wa-modal-backdrop" id="sendingModal" hidden>
        <div class="wa-modal">
            <div class="wa-loader" id="waLoader"></div>
            <div class="wa-result-icon" id="waResultIcon" hidden></div>
            <h2 id="waResultTitle">Sending WhatsApp Messages</h2>
            <p id="waResultMessage">Please keep this page open while messages are processed.</p>
            <div class="wa-result-grid" id="waResultGrid" hidden>
                <div><small>Total</small><strong id="resultTotal">0</strong></div>
                <div><small>Success</small><strong id="resultSuccess">0</strong></div>
                <div><small>Failed</small><strong id="resultFailed">0</strong></div>
                <div><small>Skipped</small><strong id="resultSkipped">0</strong></div>
            </div>
            <div class="wa-modal-actions" id="waModalActions" hidden><button type="button" id="closeModal" class="wa-btn neutral">Close</button><button type="button" id="sendAgain" class="wa-btn whatsapp">Send Again</button></div>
        </div>
    </div>

    <div class="wa-toast" id="waToast" hidden></div>

    <style>
        .wa-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;margin-bottom:14px}.wa-heading h1{margin:0;color:var(--heading);font-size:var(--page-heading-size,23px);font-weight:800}.wa-heading h1 i{color:#16a34a;margin-right:6px}.wa-heading p{margin:6px 0 0;color:var(--secondary);font-size:var(--paragraph-size,11px)}
        .wa-btn{min-height:39px;display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:8px 13px;color:var(--secondary);background:var(--card-bg);border:1px solid var(--border);border-radius:var(--button-radius);cursor:pointer;text-decoration:none;font-size:var(--button-text-size,10px);font-weight:750}.wa-btn.whatsapp{color:#fff;background:#16a34a;border-color:#16a34a}.wa-btn:disabled{opacity:.55;cursor:not-allowed}
        .wa-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:var(--summary-card-gap,12px);margin-bottom:14px}.wa-summary-card{min-height:96px;display:flex;align-items:center;gap:13px;padding:15px;background:var(--summary-card-bg,var(--card-bg));border:1px solid var(--summary-card-border,var(--border));border-radius:var(--summary-card-radius,14px);box-shadow:var(--card-shadow)}.wa-summary-card>span{flex:0 0 46px;width:46px;height:46px;display:grid;place-items:center;color:#fff;border-radius:50%;font-size:18px}.wa-summary-card.blue>span{background:#1769f6}.wa-summary-card.green>span{background:#16a34a}.wa-summary-card.purple>span{background:#6d3ce8}.wa-summary-card.orange>span{background:#f79009}.wa-summary-card small{display:block;color:var(--summary-label-color,var(--secondary));font-size:var(--summary-label-size,10px);font-weight:650}.wa-summary-card strong{display:block;margin-top:7px;color:var(--summary-value-color,var(--heading));font-size:var(--summary-value-size,20px);font-weight:800}
        .wa-layout{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(300px,.6fr);gap:14px}.wa-side{display:grid;align-content:start;gap:14px}.wa-card{overflow:hidden;background:var(--content-card-bg,var(--card-bg));border:1px solid var(--border);border-radius:var(--card-radius);box-shadow:var(--card-shadow)}.wa-card-header{min-height:60px;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 16px;border-bottom:1px solid var(--border)}.wa-card-header h2{margin:0;color:var(--heading);font-size:var(--section-heading-size,14px);font-weight:800}.wa-card-header h2 i{color:#16a34a;margin-right:6px}.wa-card-header p{margin:5px 0 0;color:var(--muted);font-size:var(--paragraph-size,11px)}.wa-pill{padding:5px 9px;color:#087a43;background:#e8f8ef;border:1px solid #b8e7cc;border-radius:999px;white-space:nowrap;font-size:9px;font-weight:800}
        .wa-form{display:grid;gap:15px;padding:17px}.wa-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}.wa-field.full{grid-column:1/-1}.wa-field label{display:block;margin-bottom:7px;color:var(--secondary);font-size:var(--label-size,10px);font-weight:750}.wa-field label b{color:var(--danger)}.wa-field input,.wa-field select{width:100%;min-width:0;min-height:42px;padding:9px 10px;color:var(--input-text);background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--input-radius);outline:0;box-sizing:border-box;font-size:var(--label-size,10px)}.wa-field input:focus,.wa-field select:focus{border-color:var(--input-focus);box-shadow:0 0 0 3px color-mix(in srgb,var(--input-focus) 11%,transparent)}.wa-field input[readonly]{background:var(--page-bg);color:var(--muted)}
        .wa-money{display:flex;align-items:center;overflow:hidden;background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--input-radius)}.wa-money span{align-self:stretch;min-width:42px;display:grid;place-items:center;color:#087a43;background:#e8f8ef;border-right:1px solid var(--input-border);font-weight:800}.wa-money input{border:0;border-radius:0;box-shadow:none!important}
        .wa-preview-card,.wa-recipient-card{overflow:hidden;border:1px solid var(--border);border-radius:12px}.wa-preview-header{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:11px 13px;background:color-mix(in srgb,var(--page-bg) 72%,var(--card-bg));border-bottom:1px solid var(--border)}.wa-preview-header strong,.wa-preview-header small{display:block}.wa-preview-header strong{color:var(--heading);font-size:11px}.wa-preview-header small{margin-top:3px;color:var(--muted);font-size:9px}.wa-preview-header>span{padding:5px 8px;color:#087a43;background:#e8f8ef;border-radius:999px;font-size:9px;font-weight:750}.wa-phone-bg{min-height:190px;display:flex;align-items:flex-end;justify-content:flex-end;padding:18px;background:#ece5dd}.wa-bubble{width:min(520px,94%);padding:11px 12px 8px;background:#dcf8c6;border-radius:10px 10px 2px 10px;box-shadow:0 4px 12px rgba(15,23,42,.08)}.wa-bubble pre{margin:0;color:#1f2937;background:transparent;border:0;font-family:inherit;font-size:11px;line-height:1.55;white-space:pre-wrap;overflow-wrap:anywhere}.wa-bubble small{display:block;margin-top:5px;color:#64748b;text-align:right;font-size:8px}
        .wa-recipient-card{display:grid;grid-template-columns:minmax(0,1.3fr) repeat(2,minmax(110px,.35fr));gap:10px;padding:13px;background:color-mix(in srgb,var(--page-bg) 66%,var(--card-bg))}.wa-recipient-main{display:flex;align-items:center;gap:11px}.wa-recipient-main>span{flex:0 0 42px;width:42px;height:42px;display:grid;place-items:center;color:#fff;background:#16a34a;border-radius:11px}.wa-recipient-main small,.wa-recipient-main strong{display:block}.wa-recipient-main small{color:var(--muted);font-size:9px}.wa-recipient-main strong{margin-top:4px;color:var(--heading);font-size:11px}.wa-count{padding:9px;text-align:center;background:var(--card-bg);border:1px solid var(--border);border-radius:9px}.wa-count small,.wa-count strong{display:block}.wa-count small{color:var(--muted);font-size:8px}.wa-count strong{margin-top:4px;color:var(--heading);font-size:15px}.wa-samples{grid-column:1/-1;padding-top:10px;color:var(--muted);border-top:1px dashed var(--border);font-size:9px;line-height:1.6}
        .wa-confirm{display:flex;align-items:flex-start;gap:9px;margin:0;padding:11px 12px;color:var(--secondary);background:#fff7df;border:1px solid #f1d58a;border-radius:10px;cursor:pointer;font-size:10px;line-height:1.5}.wa-confirm input{flex:0 0 17px;width:17px;height:17px;accent-color:#16a34a}.wa-actions{display:flex;gap:8px;flex-wrap:wrap}.wa-vars>div{display:grid;grid-template-columns:minmax(135px,.7fr) minmax(0,1.3fr);gap:10px;align-items:center;padding:11px 14px;border-bottom:1px solid var(--border)}.wa-vars>div:last-child{border-bottom:0}.wa-vars code{padding:4px 6px;color:#087a43;background:#e8f8ef;border-radius:6px;font-size:9px;font-weight:700}.wa-vars span{color:var(--secondary);font-size:9px}.wa-rules{display:grid;gap:9px;margin:0;padding:14px 14px 14px 31px;color:var(--secondary);font-size:9px;line-height:1.55}
        .wa-modal-backdrop{position:fixed;z-index:4500;inset:0;display:grid;place-items:center;padding:18px;background:rgba(15,23,42,.58);backdrop-filter:blur(4px)}.wa-modal-backdrop[hidden]{display:none}.wa-modal{width:min(520px,100%);padding:26px;text-align:center;background:var(--card-bg);border:1px solid var(--border);border-radius:16px;box-shadow:0 24px 70px rgba(15,23,42,.26)}.wa-loader{width:52px;height:52px;margin:0 auto;border:5px solid rgba(22,163,74,.14);border-top-color:#16a34a;border-radius:50%;animation:wa-spin .8s linear infinite}.wa-result-icon{width:58px;height:58px;display:grid;place-items:center;margin:0 auto;color:#fff;background:#16a34a;border-radius:50%;font-size:24px}.wa-result-icon.error{background:var(--danger)}.wa-modal h2{margin:16px 0 7px;color:var(--heading);font-size:17px}.wa-modal p{margin:0;color:var(--muted);font-size:10px;line-height:1.55}.wa-result-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-top:16px}.wa-result-grid>div{padding:9px;background:var(--page-bg);border:1px solid var(--border);border-radius:9px}.wa-result-grid small,.wa-result-grid strong{display:block}.wa-result-grid small{color:var(--muted);font-size:8px}.wa-result-grid strong{margin-top:5px;color:var(--heading);font-size:15px}.wa-modal-actions{display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin-top:17px}.wa-toast{position:fixed;z-index:5000;right:22px;bottom:22px;max-width:430px;padding:12px 15px;color:#fff;background:#1f2937;border-radius:10px;box-shadow:0 18px 50px rgba(15,23,42,.25);font-size:10px;font-weight:700}.wa-toast.success{background:#087a43}.wa-toast.error{background:#b42318}@keyframes wa-spin{to{transform:rotate(360deg)}}
        @media(max-width:1100px){.wa-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.wa-layout{grid-template-columns:1fr}}@media(max-width:720px){.wa-heading,.wa-card-header,.wa-preview-header{align-items:stretch;flex-direction:column}.wa-summary-grid,.wa-form-grid,.wa-recipient-card{grid-template-columns:1fr}.wa-field.full{grid-column:auto}.wa-actions .wa-btn,.wa-heading .wa-btn{width:100%}.wa-result-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.wa-vars>div{grid-template-columns:1fr}}
    </style>

    <script>
    (function(){
        'use strict';
        var form=document.getElementById('schemeWhatsappForm');
        var scheme=document.getElementById('scheme_id');
        var amount=document.getElementById('amount');
        var language=document.getElementById('language_code');
        var templateSelector=document.getElementById('template_selector');
        var templateId=document.getElementById('template_id');
        var templateName=document.getElementById('template_name');
        var category=document.getElementById('template_category');
        var preview=document.getElementById('previewText');
        var badge=document.getElementById('templateBadge');
        var sendButton=document.getElementById('sendButton');
        var modal=document.getElementById('sendingModal');
        var loader=document.getElementById('waLoader');
        var icon=document.getElementById('waResultIcon');
        var resultGrid=document.getElementById('waResultGrid');
        var actions=document.getElementById('waModalActions');
        var title=document.getElementById('waResultTitle');
        var message=document.getElementById('waResultMessage');
        var recipientTotal=0;

        function money(v){return Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
        function toast(text,type){var box=document.getElementById('waToast');box.textContent=text;box.className='wa-toast '+(type||'');box.hidden=false;clearTimeout(toast.timer);toast.timer=setTimeout(function(){box.hidden=true;},3500);}
        function selectedScheme(){var option=scheme.options[scheme.selectedIndex];return{id:scheme.value,name:option?(option.dataset.name||'All Schemes'):'',amount:option?(option.dataset.amount||0):0};}
        function selectedTemplate(){if(!templateSelector){return{id:'',name:templateName.value.trim(),language:language.value,body:'',category:''};}var option=templateSelector.options[templateSelector.selectedIndex];return{id:templateSelector.value,name:option?(option.dataset.name||''):'',language:option?(option.dataset.language||'ta'):'ta',body:option?(option.dataset.body||''):'',category:option?(option.dataset.category||''):''};}
        function sample(body){var s=selectedScheme();var text=String(body||'').trim()||'வணக்கம் {{customer_name}},\n\n{{scheme_name}} திட்டத்திற்கான செலுத்த வேண்டிய தொகை ₹{{amount}}.\nதேதி: {{date}}\n\n{{business_name}}';var map={'{{customer_name}}':'Sample Customer','{{scheme_name}}':s.id==='*'?'Selected Scheme':(s.name||'Scheme Name'),'{{scheme_amount}}':money(s.amount),'{{amount}}':money(amount.value),'{{date}}':<?= json_encode(date('d-m-Y')) ?>,'{{business_name}}':'Business Name'};Object.keys(map).forEach(function(k){text=text.split(k).join(map[k]);});return text;}
        function updateTemplate(){var t=selectedTemplate();if(templateSelector){templateId.value=t.id||'';templateName.value=t.name||'';language.value=t.language||'ta';if(category){category.value=t.category||'General';}}badge.textContent=t.name||'Manual Template';preview.textContent=sample(t.body);}
        function resetRecipients(){recipientTotal=0;document.getElementById('recipientTitle').textContent='Select a scheme to calculate recipients';document.getElementById('customerCount').textContent='0';document.getElementById('recipientCount').textContent='0';document.getElementById('sampleCustomers').textContent='No recipients loaded.';}
        function loadRecipients(){if(!scheme.value){resetRecipients();return;}var s=selectedScheme();document.getElementById('recipientTitle').textContent='Calculating recipients...';fetch('new_scheme_msg.php?ajax=scheme_summary&scheme_id='+encodeURIComponent(scheme.value),{cache:'no-store'}).then(function(r){return r.json();}).then(function(data){if(!data||Number(data.status||200)>=400){throw new Error(data&&data.message?data.message:'Unable to load recipients.');}recipientTotal=Number(data.recipient_count||0);document.getElementById('recipientTitle').textContent=scheme.value==='*'?'All active scheme customers':(s.name||'Selected scheme');document.getElementById('customerCount').textContent=Number(data.customer_count||0).toLocaleString('en-IN');document.getElementById('recipientCount').textContent=recipientTotal.toLocaleString('en-IN');var samples=data.sample_customers||[];document.getElementById('sampleCustomers').innerHTML=samples.length?'<strong>Sample recipients:</strong> '+samples.map(function(row){return String(row.name)+' - '+String(row.number);}).join(' | '):'No valid WhatsApp numbers found.';}).catch(function(e){recipientTotal=0;document.getElementById('recipientTitle').textContent='Unable to calculate recipients';document.getElementById('sampleCustomers').textContent=e.message;toast(e.message,'error');});}
        function openModal(){modal.hidden=false;document.body.style.overflow='hidden';loader.hidden=false;icon.hidden=true;icon.className='wa-result-icon';resultGrid.hidden=true;actions.hidden=true;title.textContent='Sending WhatsApp Messages';message.textContent='Please keep this page open while messages are processed.';}
        function showResult(data,ok){loader.hidden=true;icon.hidden=false;icon.className='wa-result-icon'+(ok?'':' error');icon.innerHTML=ok?'<i class="bi bi-check-lg"></i>':'<i class="bi bi-x-lg"></i>';title.textContent=ok?'WhatsApp Messages Processed':'WhatsApp Sending Failed';message.textContent=data.message||(ok?'Messages processed successfully.':'The API could not process this request.');var total=Number(data.total??data.total_count??data.processed_count??recipientTotal??0);var success=Number(data.success_count??data.sent_count??data.success??(ok?total:0));var failed=Number(data.failed_count??data.failure_count??data.failed??(ok?0:total));var skipped=Number(data.skipped_count??data.skipped??0);document.getElementById('resultTotal').textContent=total.toLocaleString('en-IN');document.getElementById('resultSuccess').textContent=success.toLocaleString('en-IN');document.getElementById('resultFailed').textContent=failed.toLocaleString('en-IN');document.getElementById('resultSkipped').textContent=skipped.toLocaleString('en-IN');resultGrid.hidden=false;actions.hidden=false;}
        function closeModal(){modal.hidden=true;document.body.style.overflow='';sendButton.disabled=false;sendButton.innerHTML='<i class="bi bi-whatsapp"></i> Send WhatsApp';}

        scheme.addEventListener('change',function(){loadRecipients();updateTemplate();});
        amount.addEventListener('input',updateTemplate);
        language.addEventListener('change',updateTemplate);
        templateName.addEventListener('input',updateTemplate);
        if(templateSelector){templateSelector.addEventListener('change',updateTemplate);}
        document.getElementById('resetButton').addEventListener('click',function(){form.reset();if(templateId){templateId.value='';}if(category){category.value='';}resetRecipients();updateTemplate();});
        form.addEventListener('submit',function(e){e.preventDefault();if(!form.checkValidity()){form.reportValidity();return;}if(recipientTotal<=0){toast('The selected scheme has no valid WhatsApp recipients.','error');return;}if(!confirm('Send the selected template to '+recipientTotal.toLocaleString('en-IN')+' recipient(s)?')){return;}sendButton.disabled=true;sendButton.innerHTML='<i class="bi bi-hourglass-split"></i> Sending...';openModal();var data=new FormData(form);fetch('apis/sendsms-all-customer.php',{method:'POST',body:data,cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.text().then(function(text){var json;try{json=JSON.parse(text);}catch(err){throw new Error(text||'Invalid JSON response from WhatsApp API.');}if(!r.ok||Number(json.status||200)>=400){throw new Error(json.message||'WhatsApp sending failed.');}return json;});}).then(function(data){showResult(data,true);toast(data.message||'WhatsApp messages processed successfully.','success');}).catch(function(err){showResult({message:err.message,total:recipientTotal,success_count:0,failed_count:recipientTotal,skipped_count:0},false);toast(err.message,'error');});});
        document.getElementById('closeModal').addEventListener('click',closeModal);
        document.getElementById('sendAgain').addEventListener('click',function(){closeModal();form.reset();if(templateId){templateId.value='';}if(category){category.value='';}resetRecipients();updateTemplate();window.scrollTo({top:0,behavior:'smooth'});});
        modal.addEventListener('click',function(e){if(e.target===modal&&!actions.hidden){closeModal();}});
        updateTemplate();resetRecipients();
    })();
    </script>

    <?php include __DIR__ . '/includes/business-footer.php'; ?>
