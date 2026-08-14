<?php

declare(strict_types=1);

require_once __DIR__ . '/../investors/_receipt-engine.php';

im_require_any($pdo, ['settings.manage', 'investments.settings', 'investments.edit', 'investments.view']);
[$businessId, $branchId] = im_scope();
irc_ensure_schema($pdo);

$allowedTypes = ['chit_collection_receipt', 'deposit_slip', 'collection_receipt', 'return_slip'];
$type = (string)($_GET['type'] ?? $_POST['document_type'] ?? 'chit_collection_receipt');

if (!in_array($type, $allowedTypes, true)) {
    $type = 'chit_collection_receipt';
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        im_verify_csrf();

        $paperSize = (string)($_POST['paper_size'] ?? 'A5');
        $orientation = (string)($_POST['orientation'] ?? 'portrait');
        $layout = (string)($_POST['template_layout'] ?? 'classic');

        if (!in_array($paperSize, ['2inch', '3inch', 'A4', 'A5', 'custom'], true)) {
            $paperSize = 'A5';
        }

        if (!in_array($orientation, ['portrait', 'landscape'], true)) {
            $orientation = 'portrait';
        }

        if (!in_array($layout, ['classic', 'compact', 'thermal'], true)) {
            $layout = 'classic';
        }

        $logoPath = irc_store_logo($businessId, $branchId, 'logo');
        $current = irc_get_settings($pdo, $businessId, $branchId, $type);

        if ($logoPath === null) {
            $logoPath = !empty($_POST['remove_logo'])
                ? null
                : ($current['logo_path'] ?? null);
        }

        $values = [
            trim((string)($_POST['document_title'] ?? 'Investor Document')),
            $layout,
            $paperSize,
            $orientation,
            ($_POST['custom_width_mm'] ?? '') !== '' ? max(30, (float)$_POST['custom_width_mm']) : null,
            ($_POST['custom_height_mm'] ?? '') !== '' ? max(0, (float)$_POST['custom_height_mm']) : null,
            max(0, (float)($_POST['margin_top_mm'] ?? 8)),
            max(0, (float)($_POST['margin_right_mm'] ?? 8)),
            max(0, (float)($_POST['margin_bottom_mm'] ?? 8)),
            max(0, (float)($_POST['margin_left_mm'] ?? 8)),
            trim((string)($_POST['font_family'] ?? 'Arial, sans-serif')),
            max(8, min(22, (int)($_POST['font_size_px'] ?? 12))),
            trim((string)($_POST['header_bg_color'] ?? '#1B1459')),
            trim((string)($_POST['header_text_color'] ?? '#FFFFFF')),
            trim((string)($_POST['accent_color'] ?? '#5B2DF4')),
            trim((string)($_POST['body_text_color'] ?? '#172033')),
            trim((string)($_POST['border_color'] ?? '#D9DEEA')),
            $logoPath,
            !empty($_POST['show_logo']) ? 1 : 0,
            !empty($_POST['show_business_address']) ? 1 : 0,
            !empty($_POST['show_investor_address']) ? 1 : 0,
            !empty($_POST['show_amount_words']) ? 1 : 0,
            !empty($_POST['show_payment_method']) ? 1 : 0,
            !empty($_POST['show_reference_no']) ? 1 : 0,
            !empty($_POST['show_signature']) ? 1 : 0,
            !empty($_POST['show_terms']) ? 1 : 0,
            trim((string)($_POST['business_name_override'] ?? '')) ?: null,
            trim((string)($_POST['address_override'] ?? '')) ?: null,
            trim((string)($_POST['phone_override'] ?? '')) ?: null,
            trim((string)($_POST['email_override'] ?? '')) ?: null,
            trim((string)($_POST['number_prefix'] ?? 'DOC-')),
            max(1, (int)($_POST['next_number'] ?? 1)),
            max(1, min(12, (int)($_POST['number_padding'] ?? 5))),
            trim((string)($_POST['investor_signature_label'] ?? 'Investor Signature')),
            trim((string)($_POST['authorized_signature_label'] ?? 'Authorized Signature')),
            trim((string)($_POST['footer_text'] ?? '')) ?: null,
            trim((string)($_POST['terms_text'] ?? '')) ?: null,
            max(1, min(5, (int)($_POST['copies'] ?? 1))),
            !empty($_POST['auto_print']) ? 1 : 0,
            !empty($_POST['duplicate_watermark']) ? 1 : 0,
            im_user_id(),
            $businessId,
            $branchId,
            $type,
        ];

        $statement = $pdo->prepare(
            "UPDATE investor_document_settings
             SET document_title = ?,
                 template_layout = ?,
                 paper_size = ?,
                 orientation = ?,
                 custom_width_mm = ?,
                 custom_height_mm = ?,
                 margin_top_mm = ?,
                 margin_right_mm = ?,
                 margin_bottom_mm = ?,
                 margin_left_mm = ?,
                 font_family = ?,
                 font_size_px = ?,
                 header_bg_color = ?,
                 header_text_color = ?,
                 accent_color = ?,
                 body_text_color = ?,
                 border_color = ?,
                 logo_path = ?,
                 show_logo = ?,
                 show_business_address = ?,
                 show_investor_address = ?,
                 show_amount_words = ?,
                 show_payment_method = ?,
                 show_reference_no = ?,
                 show_signature = ?,
                 show_terms = ?,
                 business_name_override = ?,
                 address_override = ?,
                 phone_override = ?,
                 email_override = ?,
                 number_prefix = ?,
                 next_number = ?,
                 number_padding = ?,
                 investor_signature_label = ?,
                 authorized_signature_label = ?,
                 footer_text = ?,
                 terms_text = ?,
                 copies = ?,
                 auto_print = ?,
                 duplicate_watermark = ?,
                 updated_by = ?
             WHERE business_id = ?
               AND branch_id = ?
               AND document_type = ?"
        );
        $statement->execute($values);

        im_flash('success', 'Receipt and slip template settings saved successfully.');
        im_redirect('print-settings.php?type=' . urlencode($type));
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$flash = im_take_flash();
$settings = irc_get_settings($pdo, $businessId, $branchId, $type);
$profile = irc_business_profile($pdo, $businessId, $branchId, $settings);

$typeLabels = [
    'chit_collection_receipt' => ['Chit Collection Receipt', 'bi-cash-stack'],
    'deposit_slip' => ['Investment Deposit Slip', 'bi-bank2'],
    'collection_receipt' => ['Investment Collection Receipt', 'bi-receipt-cutoff'],
    'return_slip' => ['Investment Return Slip', 'bi-arrow-return-left'],
];

$partyLabel = $type === 'chit_collection_receipt' ? 'Customer' : 'Investor';
$partySignatureLabel = $type === 'chit_collection_receipt' ? 'Customer Signature Label' : 'Investor Signature Label';

$pageTitle = 'Print & Receipt Settings';
$pageHeading = 'Print & Receipt Settings';

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>

    <main class="business-page-content investor-page receipt-settings-page">
        <section class="investor-heading">
            <div>
                <h1><i class="bi bi-printer-fill"></i> Print & Receipt Settings</h1>
                <p>Configure one common print system for chit collection receipts and all investment slips and receipts.</p>
            </div>

            <div class="investor-heading-actions">
                <a href="../dashboard.php" class="investor-button neutral"><i class="bi bi-arrow-left"></i> Dashboard</a>
                <a href="print-preview.php?type=<?= im_h($type) ?>" target="_blank" class="investor-button primary"><i class="bi bi-eye-fill"></i> Full Preview</a>
            </div>
        </section>

        <?php if ($flash): ?>
            <div class="investor-alert <?= im_h($flash['type']) ?>"><?= im_h($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="investor-alert error"><?= im_h($error) ?></div>
        <?php endif; ?>

        <nav class="document-type-tabs">
            <?php foreach ($typeLabels as $key => [$label, $icon]): ?>
                <a href="print-settings.php?type=<?= im_h($key) ?>" class="<?= $type === $key ? 'active' : '' ?>">
                    <i class="bi <?= im_h($icon) ?>"></i>
                    <span><?= im_h($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="settings-layout">
            <section class="investor-card settings-form-card">
                <div class="investor-card-header">
                    <div>
                        <h2><?= im_h($typeLabels[$type][0]) ?> Template</h2>
                        <p>These settings are stored separately for the current business and selected branch.</p>
                    </div>
                </div>

                <form method="post" enctype="multipart/form-data" class="investor-form settings-form">
                    <input type="hidden" name="csrf_token" value="<?= im_h(im_csrf_token()) ?>">
                    <input type="hidden" name="document_type" value="<?= im_h($type) ?>">

                    <div class="settings-section">
                        <h3>Document and Paper</h3>
                        <div class="investor-form-grid">
                            <div class="investor-field full">
                                <label>Document Title</label>
                                <input name="document_title" value="<?= im_h($settings['document_title']) ?>" required>
                            </div>

                            <div class="investor-field">
                                <label>Template Layout</label>
                                <select name="template_layout" id="templateLayout">
                                    <?php foreach (['classic' => 'Classic', 'compact' => 'Compact', 'thermal' => 'Thermal / Narrow'] as $value => $label): ?>
                                        <option value="<?= im_h($value) ?>" <?= $settings['template_layout'] === $value ? 'selected' : '' ?>><?= im_h($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="investor-field">
                                <label>Paper Size</label>
                                <select name="paper_size" id="paperSize">
                                    <option value="2inch" <?= $settings['paper_size'] === '2inch' ? 'selected' : '' ?>>2 Inch Thermal — 50.8 mm</option>
                                    <option value="3inch" <?= $settings['paper_size'] === '3inch' ? 'selected' : '' ?>>3 Inch Thermal — 76.2 mm</option>
                                    <option value="A4" <?= $settings['paper_size'] === 'A4' ? 'selected' : '' ?>>A4 — 210 × 297 mm</option>
                                    <option value="A5" <?= $settings['paper_size'] === 'A5' ? 'selected' : '' ?>>A5 — 148 × 210 mm</option>
                                    <option value="custom" <?= $settings['paper_size'] === 'custom' ? 'selected' : '' ?>>Custom Size</option>
                                </select>
                            </div>

                            <div class="investor-field">
                                <label>Orientation</label>
                                <select name="orientation" id="orientation">
                                    <option value="portrait" <?= $settings['orientation'] === 'portrait' ? 'selected' : '' ?>>Portrait</option>
                                    <option value="landscape" <?= $settings['orientation'] === 'landscape' ? 'selected' : '' ?>>Landscape</option>
                                </select>
                            </div>

                            <div class="investor-field custom-size-field">
                                <label>Custom Width (mm)</label>
                                <input type="number" step="0.1" min="30" name="custom_width_mm" value="<?= im_h($settings['custom_width_mm']) ?>">
                            </div>

                            <div class="investor-field custom-size-field">
                                <label>Custom Height (mm)</label>
                                <input type="number" step="0.1" min="0" name="custom_height_mm" value="<?= im_h($settings['custom_height_mm']) ?>" placeholder="0 = automatic height">
                            </div>

                            <div class="investor-field">
                                <label>Number of Copies</label>
                                <input type="number" name="copies" min="1" max="5" value="<?= (int)$settings['copies'] ?>">
                            </div>
                        </div>
                    </div>

                    <div class="settings-section">
                        <h3>Page Margins</h3>
                        <div class="investor-form-grid four-columns">
                            <?php foreach (['top' => 'Top', 'right' => 'Right', 'bottom' => 'Bottom', 'left' => 'Left'] as $key => $label): ?>
                                <div class="investor-field">
                                    <label><?= im_h($label) ?> (mm)</label>
                                    <input type="number" step="0.1" min="0" name="margin_<?= im_h($key) ?>_mm" value="<?= im_h($settings['margin_' . $key . '_mm']) ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="settings-section">
                        <h3>Typography and Colors</h3>
                        <div class="investor-form-grid">
                            <div class="investor-field">
                                <label>Font Family</label>
                                <select name="font_family" id="fontFamily">
                                    <?php foreach ([
                                        'Arial, sans-serif' => 'Arial',
                                        'Inter, Arial, sans-serif' => 'Inter',
                                        '"Times New Roman", serif' => 'Times New Roman',
                                        'Georgia, serif' => 'Georgia',
                                        'Tahoma, sans-serif' => 'Tahoma',
                                        'Verdana, sans-serif' => 'Verdana',
                                    ] as $value => $label): ?>
                                        <option value="<?= im_h($value) ?>" <?= $settings['font_family'] === $value ? 'selected' : '' ?>><?= im_h($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="investor-field">
                                <label>Base Font Size (px)</label>
                                <input type="number" min="8" max="22" name="font_size_px" id="fontSize" value="<?= (int)$settings['font_size_px'] ?>">
                            </div>

                            <?php foreach ([
                                'header_bg_color' => 'Header Background',
                                'header_text_color' => 'Header Text',
                                'accent_color' => 'Accent / Amount',
                                'body_text_color' => 'Body Text',
                                'border_color' => 'Border',
                            ] as $name => $label): ?>
                                <div class="investor-field color-field">
                                    <label><?= im_h($label) ?></label>
                                    <input type="color" name="<?= im_h($name) ?>" value="<?= im_h($settings[$name]) ?>">
                                    <input type="text" value="<?= im_h($settings[$name]) ?>" data-color-text readonly>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="settings-section">
                        <h3>Business Header and Logo</h3>
                        <div class="investor-form-grid">
                            <div class="investor-field full logo-upload-field">
                                <label>Logo</label>
                                <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp">

                                <?php if (!empty($settings['logo_path'])): ?>
                                    <div class="current-logo">
                                        <img src="../<?= im_h($settings['logo_path']) ?>" alt="Current Logo">
                                        <label><input type="checkbox" name="remove_logo" value="1"> Remove current logo</label>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="investor-field full">
                                <label>Business Name Override</label>
                                <input name="business_name_override" value="<?= im_h($settings['business_name_override']) ?>" placeholder="Blank uses the business master name">
                            </div>

                            <div class="investor-field full">
                                <label>Address Override</label>
                                <textarea name="address_override" placeholder="Blank uses the business master address"><?= im_h($settings['address_override']) ?></textarea>
                            </div>

                            <div class="investor-field">
                                <label>Phone Override</label>
                                <input name="phone_override" value="<?= im_h($settings['phone_override']) ?>">
                            </div>

                            <div class="investor-field">
                                <label>Email Override</label>
                                <input type="email" name="email_override" value="<?= im_h($settings['email_override']) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="settings-section">
                        <h3>Document Numbering</h3>
                        <div class="investor-form-grid three-columns">
                            <div class="investor-field">
                                <label>Prefix</label>
                                <input name="number_prefix" value="<?= im_h($settings['number_prefix']) ?>" required>
                            </div>
                            <div class="investor-field">
                                <label>Next Number</label>
                                <input type="number" min="1" name="next_number" value="<?= (int)$settings['next_number'] ?>" required>
                            </div>
                            <div class="investor-field">
                                <label>Number Padding</label>
                                <input type="number" min="1" max="12" name="number_padding" value="<?= (int)$settings['number_padding'] ?>" required>
                            </div>
                        </div>
                        <div class="number-example">Example: <strong><?= im_h($settings['number_prefix'] . str_pad((string)$settings['next_number'], (int)$settings['number_padding'], '0', STR_PAD_LEFT)) ?></strong></div>
                    </div>

                    <div class="settings-section">
                        <h3>Visible Fields</h3>
                        <div class="settings-checkbox-grid">
                            <?php foreach ([
                                'show_logo' => 'Show Logo',
                                'show_business_address' => 'Show Business Address',
                                'show_investor_address' => 'Show Customer / Investor Address',
                                'show_amount_words' => 'Show Amount in Words',
                                'show_payment_method' => 'Show Payment Method',
                                'show_reference_no' => 'Show Reference Number',
                                'show_signature' => 'Show Signatures',
                                'show_terms' => 'Show Terms',
                                'auto_print' => 'Open Print Automatically',
                                'duplicate_watermark' => 'Watermark Extra Copies',
                            ] as $name => $label): ?>
                                <label>
                                    <input type="checkbox" name="<?= im_h($name) ?>" value="1" <?= !empty($settings[$name]) ? 'checked' : '' ?>>
                                    <span><?= im_h($label) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="settings-section">
                        <h3>Signature, Terms and Footer</h3>
                        <div class="investor-form-grid">
                            <div class="investor-field">
                                <label><?= im_h($partySignatureLabel) ?></label>
                                <input name="investor_signature_label" value="<?= im_h($settings['investor_signature_label']) ?>">
                            </div>
                            <div class="investor-field">
                                <label>Authorized Signature Label</label>
                                <input name="authorized_signature_label" value="<?= im_h($settings['authorized_signature_label']) ?>">
                            </div>
                            <div class="investor-field full">
                                <label>Terms</label>
                                <textarea name="terms_text" rows="4"><?= im_h($settings['terms_text']) ?></textarea>
                            </div>
                            <div class="investor-field full">
                                <label>Footer Text</label>
                                <textarea name="footer_text" rows="3"><?= im_h($settings['footer_text']) ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="investor-form-actions sticky-actions">
                        <button class="investor-button success"><i class="bi bi-check2-circle"></i> Save Template Settings</button>
                    </div>
                </form>
            </section>

            <aside class="receipt-preview-panel">
                <div class="preview-panel-header">
                    <div>
                        <strong>Live Size Preview</strong>
                        <small id="previewPaperLabel">A5 · Portrait</small>
                    </div>
                    <a href="print-preview.php?type=<?= im_h($type) ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i></a>
                </div>

                <div class="preview-stage">
                    <div class="preview-paper" id="previewPaper">
                        <header id="previewHeader">
                            <div class="preview-brand">
                                <?php if (!empty($settings['logo_path'])): ?>
                                    <img src="../<?= im_h($settings['logo_path']) ?>" alt="Logo">
                                <?php endif; ?>
                                <div>
                                    <strong><?= im_h($profile['name']) ?></strong>
                                    <small><?= im_h($profile['phone']) ?></small>
                                </div>
                            </div>
                            <div class="preview-document-title">
                                <strong id="previewTitle"><?= im_h($settings['document_title']) ?></strong>
                                <small><?= im_h($settings['number_prefix']) ?>00001</small>
                            </div>
                        </header>

                        <main>
                            <div class="preview-meta"><span><?= im_h($partyLabel) ?></span><strong>Sample <?= im_h($partyLabel) ?></strong></div>
                            <?php if ($type === 'chit_collection_receipt'): ?>
                            <div class="preview-meta"><span>Scheme</span><strong>Sample Chit Scheme</strong></div>
                            <?php else: ?>
                            <div class="preview-meta"><span>Investment No</span><strong>INVEST-202607-0001</strong></div>
                            <?php endif; ?>
                            <div class="preview-amount" id="previewAmount">₹1,00,000.00</div>
                            <table>
                                <tr><th>Payment Method</th><td>Bank Transfer</td></tr>
                                <tr><th>Reference</th><td>UTR123456</td></tr>
                                <tr><th>Investment Date</th><td>28-07-2026</td></tr>
                            </table>
                            <div class="preview-signatures"><span><?= im_h($settings['investor_signature_label']) ?></span><span><?= im_h($settings['authorized_signature_label']) ?></span></div>
                        </main>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
</div>

<?php require __DIR__ . '/../investors/styles.php'; ?>
<style>
    .document-type-tabs { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; margin-bottom:14px; }
    .document-type-tabs a { min-height:62px; display:flex; align-items:center; gap:10px; padding:12px 14px; color:var(--secondary); background:var(--card-bg); border:1px solid var(--border); border-radius:var(--card-radius); text-decoration:none; font-size:11px; font-weight:750; box-shadow:var(--card-shadow); }
    .document-type-tabs a i { width:34px; height:34px; display:grid; place-items:center; color:var(--primary); background:color-mix(in srgb,var(--primary) 9%,var(--card-bg)); border-radius:9px; font-size:15px; }
    .document-type-tabs a.active { color:var(--primary); border-color:color-mix(in srgb,var(--primary) 34%,var(--border)); background:color-mix(in srgb,var(--primary) 5%,var(--card-bg)); }
    .settings-layout { display:grid; grid-template-columns:minmax(0,1.45fr) minmax(330px,.75fr); gap:14px; align-items:start; }
    .settings-form-card { overflow:visible; }
    .settings-section { padding:16px; border-bottom:1px solid var(--border); }
    .settings-section:last-of-type { border-bottom:0; }
    .settings-section h3 { margin:0 0 12px; color:var(--heading); font-size:12px; font-weight:800; }
    .investor-form-grid.four-columns { grid-template-columns:repeat(4,minmax(0,1fr)); }
    .investor-form-grid.three-columns { grid-template-columns:repeat(3,minmax(0,1fr)); }
    .color-field { display:grid; grid-template-columns:52px minmax(0,1fr); align-items:end; gap:7px; }
    .color-field label { grid-column:1/-1; }
    .color-field input[type=color] { width:52px; padding:3px; }
    .color-field input[data-color-text] { min-width:0; }
    .current-logo { display:flex; align-items:center; gap:12px; margin-top:10px; }
    .current-logo img { width:70px; height:54px; object-fit:contain; border:1px solid var(--border); border-radius:8px; background:#fff; }
    .current-logo label { color:var(--secondary); font-size:10px; }
    .settings-checkbox-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
    .settings-checkbox-grid label { min-height:38px; display:flex; align-items:center; gap:8px; padding:8px 10px; color:var(--secondary); background:var(--page-bg); border:1px solid var(--border); border-radius:8px; font-size:10px; font-weight:700; }
    .settings-checkbox-grid input { accent-color:var(--primary); }
    .number-example { margin-top:9px; color:var(--muted); font-size:10px; }
    .number-example strong { color:var(--primary); }
    .sticky-actions { position:sticky; z-index:20; bottom:0; padding:12px 16px; background:color-mix(in srgb,var(--card-bg) 94%,transparent); border-top:1px solid var(--border); backdrop-filter:blur(8px); }
    .receipt-preview-panel { position:sticky; top:84px; overflow:hidden; background:var(--card-bg); border:1px solid var(--border); border-radius:var(--card-radius); box-shadow:var(--card-shadow); }
    .preview-panel-header { display:flex; align-items:center; justify-content:space-between; padding:12px 14px; border-bottom:1px solid var(--border); }
    .preview-panel-header > div { display:flex; flex-direction:column; }
    .preview-panel-header strong { color:var(--heading); font-size:12px; }
    .preview-panel-header small { margin-top:3px; color:var(--muted); font-size:9px; }
    .preview-panel-header a { color:var(--primary); }
    .preview-stage { min-height:640px; display:grid; place-items:start center; padding:22px; overflow:auto; background:#e9edf5; }
    .preview-paper { width:280px; min-height:400px; overflow:hidden; color:#172033; background:#fff; border:1px solid #d9deea; box-shadow:0 14px 40px rgba(25,20,70,.15); transform-origin:top center; font-family:Arial,sans-serif; font-size:10px; }
    .preview-paper header { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:12px; color:#fff; background:#1b1459; }
    .preview-brand { display:flex; align-items:center; gap:8px; min-width:0; }
    .preview-brand img { width:36px; height:36px; object-fit:contain; background:#fff; border-radius:6px; }
    .preview-brand > div { min-width:0; display:flex; flex-direction:column; }
    .preview-brand strong { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .preview-brand small,.preview-document-title small { margin-top:3px; opacity:.85; font-size:7px; }
    .preview-document-title { display:flex; flex-direction:column; text-align:right; }
    .preview-document-title strong { font-size:9px; text-transform:uppercase; }
    .preview-paper main { padding:12px; }
    .preview-meta { display:flex; justify-content:space-between; gap:8px; margin-bottom:6px; padding:7px; border:1px solid #d9deea; border-radius:5px; }
    .preview-meta span { color:#687082; }
    .preview-amount { margin:9px 0; padding:10px; color:#fff; text-align:center; background:#5b2df4; border-radius:7px; font-size:18px; font-weight:800; }
    .preview-paper table { width:100%; border-collapse:collapse; }
    .preview-paper th,.preview-paper td { padding:6px; border:1px solid #d9deea; text-align:left; font-size:8px; }
    .preview-paper th { background:#f7f8fb; }
    .preview-signatures { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:34px; }
    .preview-signatures span { padding-top:5px; border-top:1px solid #172033; text-align:center; font-size:7px; }
    @media (max-width:1200px) { .settings-layout { grid-template-columns:1fr; } .receipt-preview-panel { position:static; } .preview-stage { min-height:500px; } }
    @media (max-width:800px) { .document-type-tabs,.investor-form-grid.four-columns,.investor-form-grid.three-columns,.settings-checkbox-grid { grid-template-columns:1fr; } }
</style>
<script>
(function () {
    'use strict';

    var form = document.querySelector('.settings-form');
    var previewPaper = document.getElementById('previewPaper');
    var previewHeader = document.getElementById('previewHeader');
    var previewAmount = document.getElementById('previewAmount');
    var previewTitle = document.getElementById('previewTitle');
    var previewPaperLabel = document.getElementById('previewPaperLabel');
    var paperSize = document.getElementById('paperSize');
    var orientation = document.getElementById('orientation');
    var templateLayout = document.getElementById('templateLayout');
    var fontFamily = document.getElementById('fontFamily');
    var fontSize = document.getElementById('fontSize');

    function dimensions() {
        var size = paperSize.value;
        var map = {
            '2inch': [50.8, 120],
            '3inch': [76.2, 150],
            'A4': [210, 297],
            'A5': [148, 210]
        };
        var result = map[size] || [
            parseFloat(form.custom_width_mm.value || 100),
            parseFloat(form.custom_height_mm.value || 140)
        ];

        if (orientation.value === 'landscape' && size !== '2inch' && size !== '3inch') {
            result = [result[1], result[0]];
        }

        return result;
    }

    function updatePreview() {
        var size = dimensions();
        var availableWidth = 300;
        var scale = Math.min(availableWidth / size[0], 2.4);
        var renderedWidth = size[0] * scale;
        var renderedHeight = Math.max(260, size[1] * scale);

        previewPaper.style.width = renderedWidth + 'px';
        previewPaper.style.minHeight = renderedHeight + 'px';
        previewPaper.style.fontFamily = fontFamily.value;
        previewPaper.style.fontSize = Math.max(7, parseInt(fontSize.value || 12, 10) * .8) + 'px';
        previewHeader.style.background = form.header_bg_color.value;
        previewHeader.style.color = form.header_text_color.value;
        previewAmount.style.background = form.accent_color.value;
        previewPaper.style.color = form.body_text_color.value;
        previewPaper.style.borderColor = form.border_color.value;
        previewTitle.textContent = form.document_title.value || 'Print Document';
        previewPaperLabel.textContent = paperSize.options[paperSize.selectedIndex].text + ' · ' + orientation.value;
        previewPaper.className = 'preview-paper layout-' + templateLayout.value;

        document.querySelectorAll('.custom-size-field').forEach(function (field) {
            field.hidden = paperSize.value !== 'custom';
        });
    }

    form.addEventListener('input', function (event) {
        if (event.target.type === 'color') {
            var textInput = event.target.parentElement.querySelector('[data-color-text]');
            if (textInput) textInput.value = event.target.value;
        }
        updatePreview();
    });

    form.addEventListener('change', updatePreview);
    updatePreview();
})();
</script>
