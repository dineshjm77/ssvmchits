<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

function irc_default_settings(string $type): array
{
    $map = [
        'deposit_slip' => [
            'document_title' => 'Investment Deposit Slip',
            'number_prefix' => 'DEP-',
            'footer_text' => 'Thank you for investing with us.',
            'terms_text' => 'This slip confirms the investment deposit details shown above.',
        ],
        'collection_receipt' => [
            'document_title' => 'Investment Collection Receipt',
            'number_prefix' => 'COL-',
            'footer_text' => 'This is a computer-generated collection receipt.',
            'terms_text' => 'The received amount is subject to verification and realization of the selected payment method.',
        ],
        'return_slip' => [
            'document_title' => 'Investment Return Slip',
            'number_prefix' => 'RET-',
            'footer_text' => 'This slip confirms the investment return settlement.',
            'terms_text' => 'The settlement shown is based on the approved investment return or withdrawal request.',
        ],
        'chit_collection_receipt' => [
            'document_title' => 'Chit Collection Receipt',
            'number_prefix' => 'CHIT-',
            'investor_signature_label' => 'Customer Signature',
            'authorized_signature_label' => 'Authorized Signature',
            'footer_text' => 'This is a computer-generated chit collection receipt.',
            'terms_text' => 'The received amount is subject to verification and realization of the selected payment method.',
        ],
    ];

    $base = [
        'document_type' => $type,
        'document_title' => 'Investor Document',
        'template_layout' => 'classic',
        'paper_size' => 'A5',
        'orientation' => 'portrait',
        'custom_width_mm' => null,
        'custom_height_mm' => null,
        'margin_top_mm' => 8,
        'margin_right_mm' => 8,
        'margin_bottom_mm' => 8,
        'margin_left_mm' => 8,
        'font_family' => 'Arial, sans-serif',
        'font_size_px' => 12,
        'header_bg_color' => '#1B1459',
        'header_text_color' => '#FFFFFF',
        'accent_color' => '#5B2DF4',
        'body_text_color' => '#172033',
        'border_color' => '#D9DEEA',
        'logo_path' => null,
        'show_logo' => 1,
        'show_business_address' => 1,
        'show_investor_address' => 1,
        'show_amount_words' => 1,
        'show_payment_method' => 1,
        'show_reference_no' => 1,
        'show_signature' => 1,
        'show_terms' => 1,
        'business_name_override' => null,
        'address_override' => null,
        'phone_override' => null,
        'email_override' => null,
        'number_prefix' => 'DOC-',
        'next_number' => 1,
        'number_padding' => 5,
        'investor_signature_label' => 'Investor Signature',
        'authorized_signature_label' => 'Authorized Signature',
        'footer_text' => null,
        'terms_text' => null,
        'copies' => 1,
        'auto_print' => 0,
        'duplicate_watermark' => 0,
    ];

    return array_merge($base, $map[$type] ?? []);
}

function irc_ensure_schema(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `investor_document_settings` (
          `id` bigint unsigned NOT NULL AUTO_INCREMENT,
          `business_id` bigint unsigned NOT NULL,
          `branch_id` bigint unsigned NOT NULL,
          `document_type` enum('deposit_slip','collection_receipt','return_slip','chit_collection_receipt') NOT NULL,
          `document_title` varchar(160) NOT NULL,
          `template_layout` enum('classic','compact','thermal') NOT NULL DEFAULT 'classic',
          `paper_size` enum('2inch','3inch','A4','A5','custom') NOT NULL DEFAULT 'A5',
          `orientation` enum('portrait','landscape') NOT NULL DEFAULT 'portrait',
          `custom_width_mm` decimal(8,2) DEFAULT NULL,
          `custom_height_mm` decimal(8,2) DEFAULT NULL,
          `margin_top_mm` decimal(8,2) NOT NULL DEFAULT 8.00,
          `margin_right_mm` decimal(8,2) NOT NULL DEFAULT 8.00,
          `margin_bottom_mm` decimal(8,2) NOT NULL DEFAULT 8.00,
          `margin_left_mm` decimal(8,2) NOT NULL DEFAULT 8.00,
          `font_family` varchar(100) NOT NULL DEFAULT 'Arial, sans-serif',
          `font_size_px` int unsigned NOT NULL DEFAULT 12,
          `header_bg_color` varchar(20) NOT NULL DEFAULT '#1B1459',
          `header_text_color` varchar(20) NOT NULL DEFAULT '#FFFFFF',
          `accent_color` varchar(20) NOT NULL DEFAULT '#5B2DF4',
          `body_text_color` varchar(20) NOT NULL DEFAULT '#172033',
          `border_color` varchar(20) NOT NULL DEFAULT '#D9DEEA',
          `logo_path` varchar(500) DEFAULT NULL,
          `show_logo` tinyint(1) NOT NULL DEFAULT 1,
          `show_business_address` tinyint(1) NOT NULL DEFAULT 1,
          `show_investor_address` tinyint(1) NOT NULL DEFAULT 1,
          `show_amount_words` tinyint(1) NOT NULL DEFAULT 1,
          `show_payment_method` tinyint(1) NOT NULL DEFAULT 1,
          `show_reference_no` tinyint(1) NOT NULL DEFAULT 1,
          `show_signature` tinyint(1) NOT NULL DEFAULT 1,
          `show_terms` tinyint(1) NOT NULL DEFAULT 1,
          `business_name_override` varchar(190) DEFAULT NULL,
          `address_override` varchar(600) DEFAULT NULL,
          `phone_override` varchar(100) DEFAULT NULL,
          `email_override` varchar(190) DEFAULT NULL,
          `number_prefix` varchar(30) NOT NULL,
          `next_number` bigint unsigned NOT NULL DEFAULT 1,
          `number_padding` int unsigned NOT NULL DEFAULT 5,
          `investor_signature_label` varchar(120) NOT NULL DEFAULT 'Investor Signature',
          `authorized_signature_label` varchar(120) NOT NULL DEFAULT 'Authorized Signature',
          `footer_text` varchar(500) DEFAULT NULL,
          `terms_text` text DEFAULT NULL,
          `copies` int unsigned NOT NULL DEFAULT 1,
          `auto_print` tinyint(1) NOT NULL DEFAULT 0,
          `duplicate_watermark` tinyint(1) NOT NULL DEFAULT 0,
          `created_by` bigint unsigned DEFAULT NULL,
          `updated_by` bigint unsigned DEFAULT NULL,
          `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uq_investor_document_setting` (`business_id`,`branch_id`,`document_type`),
          KEY `idx_investor_document_scope` (`business_id`,`branch_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    try {
        $columnStatement = $pdo->query("SHOW COLUMNS FROM `investor_document_settings` LIKE 'document_type'");
        $documentTypeColumn = $columnStatement ? $columnStatement->fetch(PDO::FETCH_ASSOC) : false;
        $documentTypeDefinition = strtolower((string)($documentTypeColumn['Type'] ?? ''));

        if (strpos($documentTypeDefinition, 'chit_collection_receipt') === false) {
            $pdo->exec(
                "ALTER TABLE `investor_document_settings`
                 MODIFY COLUMN `document_type`
                 enum('deposit_slip','collection_receipt','return_slip','chit_collection_receipt') NOT NULL"
            );
        }
    } catch (Throwable $exception) {
        // The manual SQL file can be used when ALTER permission is restricted.
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `investment_collections` (
          `id` bigint unsigned NOT NULL AUTO_INCREMENT,
          `business_id` bigint unsigned NOT NULL,
          `branch_id` bigint unsigned NOT NULL,
          `collection_no` varchar(70) NOT NULL,
          `investment_id` bigint unsigned NOT NULL,
          `investor_id` bigint unsigned NOT NULL,
          `collection_type` enum('Initial Deposit','Part Deposit','Additional Deposit','Other') NOT NULL DEFAULT 'Initial Deposit',
          `collection_date` date NOT NULL,
          `amount` decimal(16,2) NOT NULL DEFAULT 0.00,
          `payment_method` varchar(100) DEFAULT NULL,
          `reference_no` varchar(150) DEFAULT NULL,
          `proof_path` varchar(500) DEFAULT NULL,
          `notes` varchar(500) DEFAULT NULL,
          `received_by` bigint unsigned DEFAULT NULL,
          `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          `deleted_at` datetime DEFAULT NULL,
          PRIMARY KEY (`id`),
          UNIQUE KEY `uq_investment_collection_no` (`business_id`,`branch_id`,`collection_no`),
          KEY `idx_investment_collection_scope` (`business_id`,`branch_id`,`collection_date`),
          KEY `idx_investment_collection_investment` (`investment_id`,`deleted_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    irc_add_column_if_missing($pdo, 'investments', 'deposit_slip_no', "varchar(70) DEFAULT NULL AFTER `investment_no`");
    irc_add_column_if_missing($pdo, 'investments', 'deposit_payment_method', "varchar(100) DEFAULT NULL AFTER `deposit_slip_no`");
    irc_add_column_if_missing($pdo, 'investments', 'deposit_reference_no', "varchar(150) DEFAULT NULL AFTER `deposit_payment_method`");

    if (im_table_exists($pdo, 'investment_returns')) {
        irc_add_column_if_missing($pdo, 'investment_returns', 'return_slip_no', "varchar(70) DEFAULT NULL AFTER `return_no`");
    }

    if (im_table_exists($pdo, 'tbl_scheme_payments')) {
        irc_add_column_if_missing($pdo, 'tbl_scheme_payments', 'receipt_no', "varchar(70) DEFAULT NULL AFTER `id`");
    }
}

function irc_add_column_if_missing(PDO $pdo, string $table, string $column, string $definition): void
{
    if (!im_table_exists($pdo, $table)) {
        return;
    }

    $columns = im_columns($pdo, $table);

    if (isset($columns[$column])) {
        return;
    }

    $safeTable = str_replace('`', '``', $table);
    $safeColumn = str_replace('`', '``', $column);

    try {
        $pdo->exec("ALTER TABLE `{$safeTable}` ADD COLUMN `{$safeColumn}` {$definition}");
        im_columns($pdo, $table, true);
    } catch (Throwable $exception) {
        // The settings page will show the missing-column problem only when the field is required.
    }
}

function irc_get_settings(PDO $pdo, int $businessId, int $branchId, string $type): array
{
    irc_ensure_schema($pdo);

    $statement = $pdo->prepare(
        "SELECT *
         FROM investor_document_settings
         WHERE business_id = ?
           AND branch_id = ?
           AND document_type = ?
         LIMIT 1"
    );
    $statement->execute([$businessId, $branchId, $type]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        return array_merge(irc_default_settings($type), $row);
    }

    $defaults = irc_default_settings($type);
    $insert = $pdo->prepare(
        "INSERT INTO investor_document_settings
        (
            business_id, branch_id, document_type, document_title,
            template_layout, paper_size, orientation,
            margin_top_mm, margin_right_mm, margin_bottom_mm, margin_left_mm,
            font_family, font_size_px,
            header_bg_color, header_text_color, accent_color,
            body_text_color, border_color,
            number_prefix, next_number, number_padding,
            investor_signature_label, authorized_signature_label,
            footer_text, terms_text, copies, auto_print, duplicate_watermark,
            created_by, updated_by
        )
        VALUES
        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $insert->execute([
        $businessId,
        $branchId,
        $type,
        $defaults['document_title'],
        $defaults['template_layout'],
        $defaults['paper_size'],
        $defaults['orientation'],
        $defaults['margin_top_mm'],
        $defaults['margin_right_mm'],
        $defaults['margin_bottom_mm'],
        $defaults['margin_left_mm'],
        $defaults['font_family'],
        $defaults['font_size_px'],
        $defaults['header_bg_color'],
        $defaults['header_text_color'],
        $defaults['accent_color'],
        $defaults['body_text_color'],
        $defaults['border_color'],
        $defaults['number_prefix'],
        $defaults['number_padding'],
        $defaults['investor_signature_label'],
        $defaults['authorized_signature_label'],
        $defaults['footer_text'],
        $defaults['terms_text'],
        $defaults['copies'],
        $defaults['auto_print'],
        $defaults['duplicate_watermark'],
        im_user_id(),
        im_user_id(),
    ]);

    return irc_get_settings($pdo, $businessId, $branchId, $type);
}

function irc_document_number(PDO $pdo, int $businessId, int $branchId, string $type): string
{
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare(
            "SELECT id, number_prefix, next_number, number_padding
             FROM investor_document_settings
             WHERE business_id = ?
               AND branch_id = ?
               AND document_type = ?
             FOR UPDATE"
        );
        $statement->execute([$businessId, $branchId, $type]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $pdo->rollBack();
            irc_get_settings($pdo, $businessId, $branchId, $type);
            return irc_document_number($pdo, $businessId, $branchId, $type);
        }

        $next = max(1, (int)$row['next_number']);
        $padding = max(1, min(12, (int)$row['number_padding']));
        $prefix = (string)$row['number_prefix'];
        $number = $prefix . str_pad((string)$next, $padding, '0', STR_PAD_LEFT);

        $update = $pdo->prepare(
            "UPDATE investor_document_settings
             SET next_number = ?, updated_by = ?
             WHERE id = ?"
        );
        $update->execute([$next + 1, im_user_id(), (int)$row['id']]);
        $pdo->commit();

        return $number;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

function irc_business_profile(PDO $pdo, int $businessId, int $branchId, array $settings): array
{
    $profile = [
        'name' => 'Business Name',
        'address' => '',
        'phone' => '',
        'email' => '',
        'branch_name' => '',
    ];

    if (im_table_exists($pdo, 'businesses')) {
        $columns = im_columns($pdo, 'businesses');
        $nameColumn = irc_first_column($columns, ['business_name', 'name', 'company_name']);
        $addressColumn = irc_first_column($columns, ['address', 'business_address', 'registered_address']);
        $phoneColumn = irc_first_column($columns, ['phone', 'mobile', 'contact_number']);
        $emailColumn = irc_first_column($columns, ['email', 'business_email']);
        $parts = ['id'];

        foreach ([$nameColumn, $addressColumn, $phoneColumn, $emailColumn] as $column) {
            if ($column !== '') {
                $parts[] = '`' . $column . '`';
            }
        }

        try {
            $statement = $pdo->prepare(
                'SELECT ' . implode(',', array_unique($parts)) . ' FROM businesses WHERE id = ? LIMIT 1'
            );
            $statement->execute([$businessId]);
            $row = $statement->fetch(PDO::FETCH_ASSOC) ?: [];

            if ($nameColumn !== '') {
                $profile['name'] = trim((string)($row[$nameColumn] ?? '')) ?: $profile['name'];
            }
            if ($addressColumn !== '') {
                $profile['address'] = trim((string)($row[$addressColumn] ?? ''));
            }
            if ($phoneColumn !== '') {
                $profile['phone'] = trim((string)($row[$phoneColumn] ?? ''));
            }
            if ($emailColumn !== '') {
                $profile['email'] = trim((string)($row[$emailColumn] ?? ''));
            }
        } catch (Throwable $exception) {
            // Keep fallback profile.
        }
    }

    if (im_table_exists($pdo, 'branches')) {
        $columns = im_columns($pdo, 'branches');
        $nameColumn = irc_first_column($columns, ['branch_name', 'name']);

        if ($nameColumn !== '') {
            try {
                $statement = $pdo->prepare(
                    "SELECT `{$nameColumn}` FROM branches WHERE id = ? AND business_id = ? LIMIT 1"
                );
                $statement->execute([$branchId, $businessId]);
                $profile['branch_name'] = trim((string)$statement->fetchColumn());
            } catch (Throwable $exception) {
                // Optional only.
            }
        }
    }

    foreach (
        [
            'business_name_override' => 'name',
            'address_override' => 'address',
            'phone_override' => 'phone',
            'email_override' => 'email',
        ] as $settingKey => $profileKey
    ) {
        if (trim((string)($settings[$settingKey] ?? '')) !== '') {
            $profile[$profileKey] = trim((string)$settings[$settingKey]);
        }
    }

    return $profile;
}

function irc_first_column(array $columns, array $candidates): string
{
    foreach ($candidates as $candidate) {
        if (isset($columns[$candidate])) {
            return $candidate;
        }
    }

    return '';
}

function irc_store_logo(int $businessId, int $branchId, string $field = 'logo'): ?string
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
        throw new RuntimeException('Logo upload failed.');
    }

    if ((int)$file['size'] > 3 * 1024 * 1024) {
        throw new RuntimeException('Logo size must not exceed 3 MB.');
    }

    $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        throw new RuntimeException('Logo supports JPG, PNG and WEBP only.');
    }

    $relativeDirectory = 'uploads/investor-document-logos/' . $businessId . '/' . $branchId;
    $absoluteDirectory = __DIR__ . '/../' . $relativeDirectory;

    if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0775, true) && !is_dir($absoluteDirectory)) {
        throw new RuntimeException('Unable to create the logo directory.');
    }

    $filename = 'logo_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;

    if (!move_uploaded_file((string)$file['tmp_name'], $absoluteDirectory . '/' . $filename)) {
        throw new RuntimeException('Unable to save the logo.');
    }

    return $relativeDirectory . '/' . $filename;
}

function irc_store_collection_proof(int $businessId, int $branchId, string $field = 'proof'): ?string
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
        throw new RuntimeException('Collection proof upload failed.');
    }

    if ((int)$file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Collection proof must not exceed 5 MB.');
    }

    $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
        throw new RuntimeException('Proof supports JPG, PNG, WEBP and PDF only.');
    }

    $relativeDirectory = 'uploads/investment-collection-proofs/' . $businessId . '/' . $branchId;
    $absoluteDirectory = __DIR__ . '/../' . $relativeDirectory;

    if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0775, true) && !is_dir($absoluteDirectory)) {
        throw new RuntimeException('Unable to create the proof directory.');
    }

    $filename = 'collection_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;

    if (!move_uploaded_file((string)$file['tmp_name'], $absoluteDirectory . '/' . $filename)) {
        throw new RuntimeException('Unable to save the collection proof.');
    }

    return $relativeDirectory . '/' . $filename;
}

function irc_paper_dimensions(array $settings): array
{
    $paper = (string)($settings['paper_size'] ?? 'A5');
    $orientation = (string)($settings['orientation'] ?? 'portrait');

    $dimensions = match ($paper) {
        '2inch' => [50.8, null],
        '3inch' => [76.2, null],
        'A4' => [210.0, 297.0],
        'A5' => [148.0, 210.0],
        'custom' => [
            max(30.0, (float)($settings['custom_width_mm'] ?? 100)),
            max(0.0, (float)($settings['custom_height_mm'] ?? 0)) ?: null,
        ],
        default => [148.0, 210.0],
    };

    if ($orientation === 'landscape' && $dimensions[1] !== null) {
        $dimensions = [$dimensions[1], $dimensions[0]];
    }

    return $dimensions;
}

function irc_amount_words(float $amount): string
{
    $number = (int)floor(abs($amount));
    $paise = (int)round((abs($amount) - $number) * 100);

    if ($number === 0) {
        $words = 'Zero';
    } else {
        $words = irc_indian_number_words($number);
    }

    $result = 'Rupees ' . $words;

    if ($paise > 0) {
        $result .= ' and ' . irc_indian_number_words($paise) . ' Paise';
    }

    return $result . ' Only';
}

function irc_indian_number_words(int $number): string
{
    $ones = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
        'Seventeen', 'Eighteen', 'Nineteen',
    ];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    if ($number < 20) {
        return $ones[$number];
    }

    if ($number < 100) {
        return trim($tens[intdiv($number, 10)] . ' ' . $ones[$number % 10]);
    }

    if ($number < 1000) {
        return trim(
            $ones[intdiv($number, 100)] . ' Hundred ' .
            irc_indian_number_words($number % 100)
        );
    }

    if ($number < 100000) {
        return trim(
            irc_indian_number_words(intdiv($number, 1000)) . ' Thousand ' .
            irc_indian_number_words($number % 1000)
        );
    }

    if ($number < 10000000) {
        return trim(
            irc_indian_number_words(intdiv($number, 100000)) . ' Lakh ' .
            irc_indian_number_words($number % 100000)
        );
    }

    return trim(
        irc_indian_number_words(intdiv($number, 10000000)) . ' Crore ' .
        irc_indian_number_words($number % 10000000)
    );
}

function irc_print_document(
    array $settings,
    array $profile,
    string $documentNo,
    string $documentDate,
    array $party,
    array $summaryRows,
    array $detailRows,
    float $amount,
    string $status = '',
    string $backUrl = 'index.php'
): void {
    [$width, $height] = irc_paper_dimensions($settings);
    $thermal = in_array((string)$settings['paper_size'], ['2inch', '3inch'], true);
    $copies = max(1, min(5, (int)($settings['copies'] ?? 1)));
    $logoPath = trim((string)($settings['logo_path'] ?? ''));
    $assetPrefix = array_key_exists('_asset_prefix', $settings)
        ? (string)$settings['_asset_prefix']
        : '../';
    $logoUrl = $logoPath !== '' ? $assetPrefix . ltrim($logoPath, '/') : '';
    $partyLabel = trim((string)($settings['_party_label'] ?? 'Investor')) ?: 'Investor';
    $partyCodeLabel = trim((string)($settings['_party_code_label'] ?? ($partyLabel . ' Code / Phone')));
    $partyAddressLabel = trim((string)($settings['_party_address_label'] ?? ($partyLabel . ' Address')));
    $pageSize = $height === null
        ? number_format($width, 2, '.', '') . 'mm auto'
        : number_format($width, 2, '.', '') . 'mm ' . number_format($height, 2, '.', '') . 'mm';

    $marginTop = max(0, (float)$settings['margin_top_mm']);
    $marginRight = max(0, (float)$settings['margin_right_mm']);
    $marginBottom = max(0, (float)$settings['margin_bottom_mm']);
    $marginLeft = max(0, (float)$settings['margin_left_mm']);
    $baseFont = max(8, min(22, (int)$settings['font_size_px']));
    $layout = (string)$settings['template_layout'];
    $autoPrint = !empty($settings['auto_print']);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= im_h($settings['document_title']) ?> - <?= im_h($documentNo) ?></title>
    <style>
        :root {
            --header-bg: <?= im_h($settings['header_bg_color']) ?>;
            --header-text: <?= im_h($settings['header_text_color']) ?>;
            --accent: <?= im_h($settings['accent_color']) ?>;
            --text: <?= im_h($settings['body_text_color']) ?>;
            --border: <?= im_h($settings['border_color']) ?>;
            --font: <?= im_h($settings['font_family']) ?>;
            --base-size: <?= $baseFont ?>px;
        }

        @page {
            size: <?= $pageSize ?>;
            margin: <?= $marginTop ?>mm <?= $marginRight ?>mm <?= $marginBottom ?>mm <?= $marginLeft ?>mm;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            color: var(--text);
            background: #eef1f7;
            font-family: var(--font);
            font-size: var(--base-size);
        }

        .print-toolbar {
            position: sticky;
            z-index: 50;
            top: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px;
            background: #fff;
            border-bottom: 1px solid #dfe3ec;
        }

        .print-toolbar a,
        .print-toolbar button {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 13px;
            color: #fff;
            background: #5b2df4;
            border: 0;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font: 700 12px Arial, sans-serif;
        }

        .print-toolbar a { background: #24203f; }

        .document-sheet {
            position: relative;
            width: <?= $width ?>mm;
            <?= $height !== null ? 'min-height:' . $height . 'mm;' : '' ?>
            margin: 18px auto;
            overflow: hidden;
            background: #fff;
            border: 1px solid var(--border);
            box-shadow: 0 16px 45px rgba(25, 20, 70, .12);
            page-break-after: always;
        }

        .document-sheet:last-child { page-break-after: auto; }

        .duplicate-watermark {
            position: absolute;
            z-index: 0;
            top: 45%;
            left: 50%;
            color: rgba(100, 100, 100, .08);
            font-size: <?= $thermal ? '22px' : '54px' ?>;
            font-weight: 900;
            letter-spacing: 5px;
            transform: translate(-50%, -50%) rotate(-35deg);
            pointer-events: none;
        }

        .document-header,
        .document-body,
        .document-footer { position: relative; z-index: 1; }

        .document-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: <?= $thermal ? '6px' : '14px' ?>;
            padding: <?= $thermal ? '8px' : '14px 16px' ?>;
            color: var(--header-text);
            background: var(--header-bg);
        }

        .business-block {
            min-width: 0;
            display: flex;
            align-items: center;
            gap: <?= $thermal ? '6px' : '12px' ?>;
        }

        .business-logo {
            flex: 0 0 auto;
            width: <?= $thermal ? '34px' : '58px' ?>;
            height: <?= $thermal ? '34px' : '58px' ?>;
            object-fit: contain;
            background: #fff;
            border-radius: 8px;
        }

        .business-details { min-width: 0; }
        .business-details h1 {
            margin: 0;
            font-size: <?= $thermal ? '14px' : '21px' ?>;
            line-height: 1.15;
        }
        .business-details p {
            margin: 3px 0 0;
            font-size: <?= $thermal ? '8px' : '10px' ?>;
            line-height: 1.35;
            opacity: .9;
        }

        .document-title {
            flex: 0 0 auto;
            text-align: right;
        }
        .document-title strong {
            display: block;
            font-size: <?= $thermal ? '11px' : '16px' ?>;
            text-transform: uppercase;
        }
        .document-title span {
            display: block;
            margin-top: 4px;
            font-size: <?= $thermal ? '8px' : '10px' ?>;
            opacity: .9;
        }

        .document-body { padding: <?= $thermal ? '8px' : '15px 16px' ?>; }

        .meta-grid,
        .party-grid,
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: <?= $thermal ? '5px' : '9px' ?>;
        }

        .meta-grid { margin-bottom: <?= $thermal ? '7px' : '12px' ?>; }
        .party-grid { margin-bottom: <?= $thermal ? '7px' : '12px' ?>; }

        .meta-box,
        .party-box,
        .summary-box {
            padding: <?= $thermal ? '6px' : '9px 10px' ?>;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: <?= $thermal ? '4px' : '8px' ?>;
        }

        .meta-box small,
        .party-box small,
        .summary-box small {
            display: block;
            color: #6d7485;
            font-size: <?= $thermal ? '7px' : '9px' ?>;
            font-weight: 700;
            text-transform: uppercase;
        }

        .meta-box strong,
        .party-box strong,
        .summary-box strong {
            display: block;
            margin-top: 4px;
            color: var(--text);
            font-size: <?= $thermal ? '9px' : '12px' ?>;
            line-height: 1.35;
        }

        .party-box.full { grid-column: 1 / -1; }

        .amount-panel {
            margin: <?= $thermal ? '7px 0' : '12px 0' ?>;
            padding: <?= $thermal ? '8px' : '12px 14px' ?>;
            color: #fff;
            text-align: center;
            background: var(--accent);
            border-radius: <?= $thermal ? '5px' : '10px' ?>;
        }
        .amount-panel small {
            display: block;
            font-size: <?= $thermal ? '7px' : '9px' ?>;
            font-weight: 700;
            text-transform: uppercase;
        }
        .amount-panel strong {
            display: block;
            margin-top: 4px;
            font-size: <?= $thermal ? '18px' : '27px' ?>;
            line-height: 1;
        }
        .amount-panel em {
            display: block;
            margin-top: 6px;
            font-size: <?= $thermal ? '7px' : '9px' ?>;
            font-style: normal;
            line-height: 1.4;
        }

        .detail-table {
            width: 100%;
            margin-top: <?= $thermal ? '6px' : '10px' ?>;
            border-collapse: collapse;
        }
        .detail-table th,
        .detail-table td {
            padding: <?= $thermal ? '5px 4px' : '8px 9px' ?>;
            border: 1px solid var(--border);
            text-align: left;
            vertical-align: top;
            font-size: <?= $thermal ? '7px' : '10px' ?>;
        }
        .detail-table th {
            width: 42%;
            color: #626a7b;
            background: #f7f8fb;
            font-weight: 700;
        }
        .detail-table td { font-weight: 700; }

        .terms-box {
            margin-top: <?= $thermal ? '7px' : '12px' ?>;
            padding: <?= $thermal ? '6px' : '9px 10px' ?>;
            color: #666e7f;
            background: #f8f9fc;
            border: 1px dashed var(--border);
            border-radius: 7px;
            font-size: <?= $thermal ? '7px' : '9px' ?>;
            line-height: 1.45;
        }

        .signature-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-top: <?= $thermal ? '24px' : '42px' ?>;
        }
        .signature-box {
            padding-top: 7px;
            border-top: 1px solid var(--text);
            text-align: center;
            font-size: <?= $thermal ? '7px' : '9px' ?>;
            font-weight: 700;
        }

        .document-footer {
            padding: <?= $thermal ? '7px' : '10px 14px' ?>;
            color: #687082;
            text-align: center;
            background: #f7f8fb;
            border-top: 1px solid var(--border);
            font-size: <?= $thermal ? '7px' : '9px' ?>;
        }

        .status-stamp {
            display: inline-flex;
            margin-top: 5px;
            padding: 3px 7px;
            color: var(--accent);
            background: #fff;
            border: 1px solid currentColor;
            border-radius: 999px;
            font-size: <?= $thermal ? '7px' : '9px' ?>;
            font-weight: 800;
            text-transform: uppercase;
        }

        .layout-compact .document-body { padding-top: <?= $thermal ? '6px' : '10px' ?>; }
        .layout-compact .summary-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .layout-thermal .document-header { align-items: flex-start; flex-direction: column; }
        .layout-thermal .document-title { width: 100%; text-align: left; }

        @media print {
            body { background: #fff; }
            .print-toolbar { display: none !important; }
            .document-sheet {
                margin: 0;
                border: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <a href="<?= im_h($backUrl) ?>">Back</a>
        <button type="button" onclick="window.print()">Print / Save PDF</button>
    </div>

    <?php for ($copy = 1; $copy <= $copies; $copy++): ?>
        <section class="document-sheet layout-<?= im_h($layout) ?>">
            <?php if ($copy > 1 && !empty($settings['duplicate_watermark'])): ?>
                <div class="duplicate-watermark">COPY <?= $copy ?></div>
            <?php endif; ?>

            <header class="document-header">
                <div class="business-block">
                    <?php if (!empty($settings['show_logo']) && $logoUrl !== ''): ?>
                        <img class="business-logo" src="<?= im_h($logoUrl) ?>" alt="Business Logo">
                    <?php endif; ?>

                    <div class="business-details">
                        <h1><?= im_h($profile['name']) ?></h1>

                        <?php if (!empty($settings['show_business_address'])): ?>
                            <?php if ($profile['address'] !== ''): ?><p><?= nl2br(im_h($profile['address'])) ?></p><?php endif; ?>
                            <?php if ($profile['phone'] !== '' || $profile['email'] !== ''): ?>
                                <p><?= im_h(trim($profile['phone'] . ($profile['phone'] !== '' && $profile['email'] !== '' ? ' · ' : '') . $profile['email'])) ?></p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="document-title">
                    <strong><?= im_h($settings['document_title']) ?></strong>
                    <span><?= im_h($documentNo) ?></span>
                    <?php if ($status !== ''): ?><span class="status-stamp"><?= im_h($status) ?></span><?php endif; ?>
                </div>
            </header>

            <div class="document-body">
                <div class="meta-grid">
                    <div class="meta-box">
                        <small>Document No</small>
                        <strong><?= im_h($documentNo) ?></strong>
                    </div>
                    <div class="meta-box">
                        <small>Date</small>
                        <strong><?= im_h($documentDate) ?></strong>
                    </div>
                </div>

                <div class="party-grid">
                    <div class="party-box">
                        <small><?= im_h($partyLabel) ?></small>
                        <strong><?= im_h($party['name'] ?? '') ?></strong>
                    </div>
                    <div class="party-box">
                        <small><?= im_h($partyCodeLabel) ?></small>
                        <strong><?= im_h(trim(($party['code'] ?? '') . (($party['code'] ?? '') !== '' && ($party['phone'] ?? '') !== '' ? ' · ' : '') . ($party['phone'] ?? ''))) ?></strong>
                    </div>

                    <?php if (!empty($settings['show_investor_address']) && trim((string)($party['address'] ?? '')) !== ''): ?>
                        <div class="party-box full">
                            <small><?= im_h($partyAddressLabel) ?></small>
                            <strong><?= nl2br(im_h($party['address'])) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($summaryRows): ?>
                    <div class="summary-grid">
                        <?php foreach ($summaryRows as $label => $value): ?>
                            <div class="summary-box">
                                <small><?= im_h($label) ?></small>
                                <strong><?= im_h($value) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="amount-panel">
                    <small>Amount</small>
                    <strong>₹<?= im_money($amount) ?></strong>
                    <?php if (!empty($settings['show_amount_words'])): ?>
                        <em><?= im_h(irc_amount_words($amount)) ?></em>
                    <?php endif; ?>
                </div>

                <?php if ($detailRows): ?>
                    <table class="detail-table">
                        <tbody>
                        <?php foreach ($detailRows as $label => $value): ?>
                            <?php if ($value !== '' && $value !== null): ?>
                                <tr>
                                    <th><?= im_h($label) ?></th>
                                    <td><?= nl2br(im_h((string)$value)) ?></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <?php if (!empty($settings['show_terms']) && trim((string)$settings['terms_text']) !== ''): ?>
                    <div class="terms-box"><?= nl2br(im_h($settings['terms_text'])) ?></div>
                <?php endif; ?>

                <?php if (!empty($settings['show_signature'])): ?>
                    <div class="signature-grid">
                        <div class="signature-box"><?= im_h($settings['investor_signature_label']) ?></div>
                        <div class="signature-box"><?= im_h($settings['authorized_signature_label']) ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (trim((string)$settings['footer_text']) !== ''): ?>
                <footer class="document-footer"><?= nl2br(im_h($settings['footer_text'])) ?></footer>
            <?php endif; ?>
        </section>
    <?php endfor; ?>

    <?php if ($autoPrint): ?>
        <script>window.addEventListener('load', function () { window.print(); });</script>
    <?php endif; ?>
</body>
</html>
<?php
}
