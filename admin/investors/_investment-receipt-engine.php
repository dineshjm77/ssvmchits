<?php

require_once __DIR__ . '/_bootstrap.php';

if (!function_exists('ivr_defaults')) {
    function ivr_defaults()
    {
        return array(
            'document_title' => 'Investment Receipt',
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
            'show_interest_details' => 1,
            'show_maturity_details' => 1,
            'show_created_by' => 1,
            'show_signature' => 1,
            'show_terms' => 1,
            'business_name_override' => null,
            'address_override' => null,
            'phone_override' => null,
            'email_override' => null,
            'number_prefix' => 'INV-RCPT-',
            'next_number' => 1,
            'number_padding' => 5,
            'investor_signature_label' => 'Investor Signature',
            'authorized_signature_label' => 'Authorized Signature',
            'footer_text' => 'Thank you for investing with us.',
            'terms_text' => 'This receipt confirms the investment details shown above.',
            'copies' => 1,
            'auto_print' => 0,
            'duplicate_watermark' => 0
        );
    }
}

if (!function_exists('ivr_ensure_schema')) {
    function ivr_ensure_schema(PDO $pdo)
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `investment_receipt_settings` (
              `id` bigint unsigned NOT NULL AUTO_INCREMENT,
              `business_id` bigint unsigned NOT NULL,
              `branch_id` bigint unsigned NOT NULL,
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
              `show_interest_details` tinyint(1) NOT NULL DEFAULT 1,
              `show_maturity_details` tinyint(1) NOT NULL DEFAULT 1,
              `show_created_by` tinyint(1) NOT NULL DEFAULT 1,
              `show_signature` tinyint(1) NOT NULL DEFAULT 1,
              `show_terms` tinyint(1) NOT NULL DEFAULT 1,
              `business_name_override` varchar(190) DEFAULT NULL,
              `address_override` varchar(600) DEFAULT NULL,
              `phone_override` varchar(100) DEFAULT NULL,
              `email_override` varchar(190) DEFAULT NULL,
              `number_prefix` varchar(30) NOT NULL DEFAULT 'INV-RCPT-',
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
              UNIQUE KEY `uq_investment_receipt_setting` (`business_id`,`branch_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `investment_receipts` (
              `id` bigint unsigned NOT NULL AUTO_INCREMENT,
              `business_id` bigint unsigned NOT NULL,
              `branch_id` bigint unsigned NOT NULL,
              `investment_id` bigint unsigned NOT NULL,
              `receipt_no` varchar(70) NOT NULL,
              `issued_by` bigint unsigned DEFAULT NULL,
              `issued_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_investment_receipt_investment` (`business_id`,`branch_id`,`investment_id`),
              UNIQUE KEY `uq_investment_receipt_no` (`business_id`,`branch_id`,`receipt_no`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
}

if (!function_exists('ivr_get_settings')) {
    function ivr_get_settings(PDO $pdo, $businessId, $branchId)
    {
        ivr_ensure_schema($pdo);
        $statement = $pdo->prepare(
            "SELECT * FROM investment_receipt_settings
             WHERE business_id = ? AND branch_id = ? LIMIT 1"
        );
        $statement->execute(array($businessId, $branchId));
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return array_merge(ivr_defaults(), $row);
        }

        $d = ivr_defaults();
        $insert = $pdo->prepare(
            "INSERT INTO investment_receipt_settings
            (business_id,branch_id,document_title,template_layout,paper_size,orientation,
             margin_top_mm,margin_right_mm,margin_bottom_mm,margin_left_mm,font_family,font_size_px,
             header_bg_color,header_text_color,accent_color,body_text_color,border_color,
             number_prefix,next_number,number_padding,investor_signature_label,authorized_signature_label,
             footer_text,terms_text,copies,auto_print,duplicate_watermark,created_by,updated_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?,?,?,?,?,?,?,?,?,?)"
        );
        $insert->execute(array(
            $businessId,$branchId,$d['document_title'],$d['template_layout'],$d['paper_size'],$d['orientation'],
            $d['margin_top_mm'],$d['margin_right_mm'],$d['margin_bottom_mm'],$d['margin_left_mm'],$d['font_family'],$d['font_size_px'],
            $d['header_bg_color'],$d['header_text_color'],$d['accent_color'],$d['body_text_color'],$d['border_color'],
            $d['number_prefix'],$d['number_padding'],$d['investor_signature_label'],$d['authorized_signature_label'],
            $d['footer_text'],$d['terms_text'],$d['copies'],$d['auto_print'],$d['duplicate_watermark'],iv_user_id(),iv_user_id()
        ));

        return ivr_get_settings($pdo, $businessId, $branchId);
    }
}

if (!function_exists('ivr_store_logo')) {
    function ivr_store_logo($businessId, $branchId, $field)
    {
        if (empty($_FILES[$field]) || !is_array($_FILES[$field])) {
            return null;
        }

        if ((int)$_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ((int)$_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Unable to upload the receipt logo.');
        }

        if ((int)$_FILES[$field]['size'] > 3 * 1024 * 1024) {
            throw new RuntimeException('Logo size must be below 3 MB.');
        }

        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? (string)finfo_file($finfo, $_FILES[$field]['tmp_name']) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
        }

        $extensions = array(
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif' => 'gif'
        );

        if (!isset($extensions[$mime])) {
            throw new RuntimeException('Upload a PNG, JPG, WEBP or GIF logo.');
        }

        $relativeDirectory = 'uploads/investment-receipts/' . (int)$businessId . '/' . (int)$branchId;
        $absoluteDirectory = dirname(__DIR__, 2) . '/' . $relativeDirectory;

        if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true) && !is_dir($absoluteDirectory)) {
            throw new RuntimeException('Unable to create the receipt logo folder.');
        }

        $fileName = 'logo_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extensions[$mime];
        $absolutePath = $absoluteDirectory . '/' . $fileName;

        if (!move_uploaded_file($_FILES[$field]['tmp_name'], $absolutePath)) {
            throw new RuntimeException('Unable to save the receipt logo.');
        }

        return $relativeDirectory . '/' . $fileName;
    }
}

if (!function_exists('ivr_business_profile')) {
    function ivr_business_profile(PDO $pdo, $businessId, $branchId, array $settings)
    {
        $profile = array(
            'name' => trim((string)($settings['business_name_override'] ?? '')),
            'address' => trim((string)($settings['address_override'] ?? '')),
            'phone' => trim((string)($settings['phone_override'] ?? '')),
            'email' => trim((string)($settings['email_override'] ?? ''))
        );

        if ($profile['name'] === '' && iv_table_exists($pdo, 'businesses')) {
            try {
                $columns = iv_columns($pdo, 'businesses');
                $nameColumn = iv_first_column($columns, array('business_name','name','company_name'));
                $addressColumn = iv_first_column($columns, array('address','business_address'));
                $phoneColumn = iv_first_column($columns, array('phone','mobile','contact_number'));
                $emailColumn = iv_first_column($columns, array('email','business_email'));
                $select = array('id');
                if ($nameColumn !== '') $select[] = "`{$nameColumn}` AS business_name";
                if ($addressColumn !== '') $select[] = "`{$addressColumn}` AS business_address";
                if ($phoneColumn !== '') $select[] = "`{$phoneColumn}` AS business_phone";
                if ($emailColumn !== '') $select[] = "`{$emailColumn}` AS business_email";
                $statement = $pdo->prepare('SELECT ' . implode(',', $select) . ' FROM businesses WHERE id = ? LIMIT 1');
                $statement->execute(array($businessId));
                $row = $statement->fetch(PDO::FETCH_ASSOC) ?: array();
                if ($profile['name'] === '') $profile['name'] = trim((string)($row['business_name'] ?? ''));
                if ($profile['address'] === '') $profile['address'] = trim((string)($row['business_address'] ?? ''));
                if ($profile['phone'] === '') $profile['phone'] = trim((string)($row['business_phone'] ?? ''));
                if ($profile['email'] === '') $profile['email'] = trim((string)($row['business_email'] ?? ''));
            } catch (Throwable $exception) {
                // Use branch or settings data.
            }
        }

        if (iv_table_exists($pdo, 'branches')) {
            try {
                $columns = iv_columns($pdo, 'branches');
                $nameColumn = iv_first_column($columns, array('branch_name','name'));
                $addressColumn = iv_first_column($columns, array('address','branch_address'));
                $phoneColumn = iv_first_column($columns, array('phone','mobile','contact_number'));
                $select = array('id');
                if ($nameColumn !== '') $select[] = "`{$nameColumn}` AS branch_name";
                if ($addressColumn !== '') $select[] = "`{$addressColumn}` AS branch_address";
                if ($phoneColumn !== '') $select[] = "`{$phoneColumn}` AS branch_phone";
                $where = 'id = ?';
                $params = array($branchId);
                if (isset($columns['business_id'])) {
                    $where .= ' AND business_id = ?';
                    $params[] = $businessId;
                }
                $statement = $pdo->prepare('SELECT ' . implode(',', $select) . ' FROM branches WHERE ' . $where . ' LIMIT 1');
                $statement->execute($params);
                $row = $statement->fetch(PDO::FETCH_ASSOC) ?: array();
                if ($profile['name'] === '') $profile['name'] = trim((string)($row['branch_name'] ?? ''));
                if ($profile['address'] === '') $profile['address'] = trim((string)($row['branch_address'] ?? ''));
                if ($profile['phone'] === '') $profile['phone'] = trim((string)($row['branch_phone'] ?? ''));
            } catch (Throwable $exception) {
                // Continue with defaults.
            }
        }

        if ($profile['name'] === '') {
            $profile['name'] = 'Investment Business';
        }

        return $profile;
    }
}

if (!function_exists('ivr_paper_dimensions')) {
    function ivr_paper_dimensions(array $settings)
    {
        $paper = (string)$settings['paper_size'];
        $orientation = (string)$settings['orientation'];
        $map = array(
            '2inch' => array(50.8, null),
            '3inch' => array(76.2, null),
            'A4' => array(210, 297),
            'A5' => array(148, 210)
        );

        if ($paper === 'custom') {
            $width = max(30, (float)$settings['custom_width_mm']);
            $height = (float)$settings['custom_height_mm'];
            $height = $height > 0 ? $height : null;
        } else {
            list($width, $height) = $map[$paper] ?? $map['A5'];
        }

        if ($orientation === 'landscape' && $height !== null) {
            $temporary = $width;
            $width = $height;
            $height = $temporary;
        }

        return array($width, $height);
    }
}

if (!function_exists('ivr_receipt_number')) {
    function ivr_receipt_number(PDO $pdo, $businessId, $branchId, $investmentId)
    {
        ivr_ensure_schema($pdo);
        $existing = $pdo->prepare(
            "SELECT receipt_no FROM investment_receipts
             WHERE business_id = ? AND branch_id = ? AND investment_id = ? LIMIT 1"
        );
        $existing->execute(array($businessId, $branchId, $investmentId));
        $receiptNo = trim((string)$existing->fetchColumn());

        if ($receiptNo !== '') {
            return $receiptNo;
        }

        $pdo->beginTransaction();
        try {
            $settings = $pdo->prepare(
                "SELECT id,number_prefix,next_number,number_padding
                 FROM investment_receipt_settings
                 WHERE business_id = ? AND branch_id = ? FOR UPDATE"
            );
            $settings->execute(array($businessId, $branchId));
            $row = $settings->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $pdo->rollBack();
                ivr_get_settings($pdo, $businessId, $branchId);
                return ivr_receipt_number($pdo, $businessId, $branchId, $investmentId);
            }

            $receiptNo = (string)$row['number_prefix'] . str_pad(
                (string)(int)$row['next_number'],
                max(1, (int)$row['number_padding']),
                '0',
                STR_PAD_LEFT
            );

            $insert = $pdo->prepare(
                "INSERT INTO investment_receipts
                (business_id,branch_id,investment_id,receipt_no,issued_by,issued_at)
                VALUES (?,?,?,?,?,NOW())"
            );
            $insert->execute(array($businessId,$branchId,$investmentId,$receiptNo,iv_user_id()));

            $update = $pdo->prepare(
                "UPDATE investment_receipt_settings
                 SET next_number = next_number + 1, updated_by = ?
                 WHERE id = ?"
            );
            $update->execute(array(iv_user_id(), $row['id']));
            $pdo->commit();
            return $receiptNo;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $existing->execute(array($businessId, $branchId, $investmentId));
            $receiptNo = trim((string)$existing->fetchColumn());
            if ($receiptNo !== '') {
                return $receiptNo;
            }
            throw $exception;
        }
    }
}

if (!function_exists('ivr_amount_words')) {
    function ivr_amount_words($amount)
    {
        $number = (int)round((float)$amount);
        if (class_exists('NumberFormatter')) {
            $formatter = new NumberFormatter('en_IN', NumberFormatter::SPELLOUT);
            $words = $formatter->format($number);
            if ($words !== false) {
                return ucwords((string)$words) . ' Rupees Only';
            }
        }
        return 'Rupees ' . number_format($number, 0) . ' Only';
    }
}

if (!function_exists('ivr_render')) {
    function ivr_render(array $settings, array $profile, array $investment, $receiptNo, $creatorName, $preview = false)
    {
        list($width, $height) = ivr_paper_dimensions($settings);
        $thermal = in_array((string)$settings['paper_size'], array('2inch','3inch'), true);
        $pageSize = $height === null
            ? number_format($width, 2, '.', '') . 'mm auto'
            : number_format($width, 2, '.', '') . 'mm ' . number_format($height, 2, '.', '') . 'mm';
        $copies = max(1, min(5, (int)$settings['copies']));
        $logoPath = trim((string)$settings['logo_path']);
        $logoUrl = $logoPath !== '' ? '../../' . ltrim($logoPath, '/') : '';
        $address = implode(', ', array_filter(array(
            trim((string)($investment['address'] ?? '')),
            trim((string)($investment['city'] ?? '')),
            trim((string)($investment['state'] ?? '')),
            trim((string)($investment['pincode'] ?? ''))
        )));
        $years = max(1, (int)$investment['duration_years']);
        $months = $years * 12;
        $createdAt = !empty($investment['created_at'])
            ? date('d-m-Y h:i A', strtotime((string)$investment['created_at']))
            : date('d-m-Y h:i A');
        $autoPrint = !$preview && (!empty($settings['auto_print']) || !empty($_GET['print']));
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= iv_h($settings['document_title']) ?> - <?= iv_h($receiptNo) ?></title>
<style>
:root{--head:<?= iv_h($settings['header_bg_color']) ?>;--headText:<?= iv_h($settings['header_text_color']) ?>;--accent:<?= iv_h($settings['accent_color']) ?>;--text:<?= iv_h($settings['body_text_color']) ?>;--border:<?= iv_h($settings['border_color']) ?>;--font:<?= iv_h($settings['font_family']) ?>;--size:<?= max(8,min(22,(int)$settings['font_size_px'])) ?>px}
@page{size:<?= $pageSize ?>;margin:<?= max(0,(float)$settings['margin_top_mm']) ?>mm <?= max(0,(float)$settings['margin_right_mm']) ?>mm <?= max(0,(float)$settings['margin_bottom_mm']) ?>mm <?= max(0,(float)$settings['margin_left_mm']) ?>mm}*{box-sizing:border-box}body{margin:0;color:var(--text);background:#eef1f7;font-family:var(--font);font-size:var(--size)}.toolbar{position:sticky;z-index:20;top:0;display:flex;justify-content:center;gap:8px;padding:10px;background:#fff;border-bottom:1px solid #ddd}.toolbar a,.toolbar button{min-height:38px;padding:8px 13px;color:#fff;background:#5b2df4;border:0;border-radius:8px;text-decoration:none;cursor:pointer;font:700 12px Arial}.toolbar a{background:#24203f}.sheet{position:relative;width:<?= $width ?>mm;<?= $height !== null ? 'min-height:'.$height.'mm;' : '' ?>margin:18px auto;overflow:hidden;background:#fff;border:1px solid var(--border);box-shadow:0 16px 45px rgba(25,20,70,.12);page-break-after:always}.sheet:last-child{page-break-after:auto}.watermark{position:absolute;z-index:0;top:46%;left:50%;color:rgba(100,100,100,.08);font-size:<?= $thermal?'22px':'54px' ?>;font-weight:900;letter-spacing:5px;transform:translate(-50%,-50%) rotate(-35deg)}.header,.body,.footer{position:relative;z-index:1}.header{display:flex;align-items:center;justify-content:space-between;gap:<?= $thermal?'6px':'14px' ?>;padding:<?= $thermal?'8px':'14px 16px' ?>;color:var(--headText);background:var(--head)}.business{display:flex;align-items:center;gap:<?= $thermal?'6px':'12px' ?>;min-width:0}.logo{width:<?= $thermal?'34px':'58px' ?>;height:<?= $thermal?'34px':'58px' ?>;object-fit:contain;background:#fff;border-radius:8px}.business h1{margin:0;font-size:<?= $thermal?'14px':'21px' ?>;line-height:1.15}.business p{margin:3px 0 0;font-size:<?= $thermal?'8px':'10px' ?>;line-height:1.35;opacity:.9}.title{text-align:right}.title strong{display:block;font-size:<?= $thermal?'11px':'16px' ?>;text-transform:uppercase}.title span{display:block;margin-top:4px;font-size:<?= $thermal?'8px':'10px' ?>}.body{padding:<?= $thermal?'8px':'15px 16px' ?>}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:<?= $thermal?'5px':'9px' ?>;margin-bottom:<?= $thermal?'7px':'12px' ?>}.box{padding:<?= $thermal?'6px':'9px 10px' ?>;border:1px solid var(--border);border-radius:<?= $thermal?'4px':'8px' ?>}.box.full{grid-column:1/-1}.box small{display:block;color:#6d7485;font-size:<?= $thermal?'7px':'9px' ?>;font-weight:700;text-transform:uppercase}.box strong{display:block;margin-top:4px;color:var(--text);font-size:<?= $thermal?'9px':'12px' ?>;line-height:1.35}.amount{margin:<?= $thermal?'7px 0':'12px 0' ?>;padding:<?= $thermal?'8px':'12px 14px' ?>;color:#fff;text-align:center;background:var(--accent);border-radius:<?= $thermal?'5px':'10px' ?>}.amount small{display:block;font-size:<?= $thermal?'7px':'9px' ?>;font-weight:700;text-transform:uppercase}.amount strong{display:block;margin-top:4px;font-size:<?= $thermal?'18px':'27px' ?>}.amount em{display:block;margin-top:6px;font-size:<?= $thermal?'7px':'9px' ?>;font-style:normal}.details{width:100%;border-collapse:collapse}.details th,.details td{padding:<?= $thermal?'5px 4px':'8px 9px' ?>;border:1px solid var(--border);text-align:left;vertical-align:top;font-size:<?= $thermal?'7px':'10px' ?>}.details th{width:43%;color:#626a7b;background:#f7f8fb}.details td{font-weight:700}.terms{margin-top:<?= $thermal?'7px':'12px' ?>;padding:<?= $thermal?'6px':'9px 10px' ?>;color:#666e7f;background:#f8f9fc;border:1px dashed var(--border);border-radius:7px;font-size:<?= $thermal?'7px':'9px' ?>;line-height:1.45}.signatures{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin-top:<?= $thermal?'24px':'42px' ?>}.signature{padding-top:7px;border-top:1px solid var(--text);text-align:center;font-size:<?= $thermal?'7px':'9px' ?>;font-weight:700}.footer{padding:<?= $thermal?'7px':'10px 14px' ?>;color:#687082;text-align:center;background:#f7f8fb;border-top:1px solid var(--border);font-size:<?= $thermal?'7px':'9px' ?>}.compact .body{padding-top:<?= $thermal?'6px':'10px' ?>}.thermal .header{align-items:flex-start;flex-direction:column}.thermal .title{text-align:left}.status{display:inline-flex;margin-top:5px;padding:3px 7px;color:var(--accent);background:#fff;border:1px solid currentColor;border-radius:999px;font-size:<?= $thermal?'7px':'9px' ?>;font-weight:800;text-transform:uppercase}@media print{body{background:#fff}.toolbar{display:none!important}.sheet{margin:0;border:0;box-shadow:none}}
</style>
</head>
<body>
<?php if (!$preview): ?><div class="toolbar"><a href="investment-view.php?id=<?= (int)$investment['id'] ?>">Back</a><a href="investment-receipt-settings.php">Receipt Settings</a><button onclick="window.print()">Print / Save PDF</button></div><?php endif; ?>
<?php for($copy=1;$copy<=$copies;$copy++): ?>
<section class="sheet <?= iv_h($settings['template_layout']) ?>">
<?php if($copy>1&&!empty($settings['duplicate_watermark'])): ?><div class="watermark">COPY <?= $copy ?></div><?php endif; ?>
<header class="header"><div class="business"><?php if(!empty($settings['show_logo'])&&$logoUrl!==''): ?><img class="logo" src="<?= iv_h($logoUrl) ?>" alt="Logo"><?php endif; ?><div><h1><?= iv_h($profile['name']) ?></h1><?php if(!empty($settings['show_business_address'])): ?><?php if($profile['address']!==''): ?><p><?= nl2br(iv_h($profile['address'])) ?></p><?php endif; ?><?php if($profile['phone']!==''||$profile['email']!==''): ?><p><?= iv_h(trim($profile['phone'].($profile['phone']!==''&&$profile['email']!==''?' · ':'').$profile['email'])) ?></p><?php endif; ?><?php endif; ?></div></div><div class="title"><strong><?= iv_h($settings['document_title']) ?></strong><span><?= iv_h($receiptNo) ?></span><span class="status"><?= iv_h($investment['status']) ?></span></div></header>
<div class="body">
<div class="grid"><div class="box"><small>Receipt No</small><strong><?= iv_h($receiptNo) ?></strong></div><div class="box"><small>Created Date & Time</small><strong><?= iv_h($createdAt) ?></strong></div></div>
<div class="grid"><div class="box"><small>Investor Name</small><strong><?= iv_h($investment['investor_name']) ?></strong></div><div class="box"><small>Investor Code / Phone</small><strong><?= iv_h(trim((string)$investment['investor_code'].' · '.(string)$investment['phone'])) ?></strong></div><?php if(!empty($settings['show_investor_address'])&&$address!==''): ?><div class="box full"><small>Investor Address</small><strong><?= nl2br(iv_h($address)) ?></strong></div><?php endif; ?></div>
<div class="grid"><div class="box"><small>Investment No</small><strong><?= iv_h($investment['investment_no']) ?></strong></div><div class="box"><small>Plan</small><strong><?= iv_h($investment['plan_name'] ?: 'Custom Investment') ?></strong></div><div class="box"><small>No. of Years</small><strong><?= $years ?> Year<?= $years===1?'':'s' ?> (<?= $months ?> Months)</strong></div><div class="box"><small>Start / Maturity</small><strong><?= iv_h(date('d-m-Y',strtotime($investment['start_date']))) ?> · <?= iv_h(date('d-m-Y',strtotime($investment['maturity_date']))) ?></strong></div></div>
<div class="amount"><small>Investment Amount</small><strong>₹<?= iv_money($investment['principal_amount']) ?></strong><?php if(!empty($settings['show_amount_words'])): ?><em><?= iv_h(ivr_amount_words((float)$investment['principal_amount'])) ?></em><?php endif; ?></div>
<table class="details"><tbody>
<?php if(!empty($settings['show_interest_details'])): ?><tr><th>Monthly Interest</th><td><?= iv_money($investment['monthly_interest_percent']) ?>% · ₹<?= iv_money($investment['monthly_interest_amount']) ?> per month</td></tr><tr><th>Yearly Interest / Profit Share</th><td><?= iv_money($investment['yearly_profit_share_percent']) ?>% · ₹<?= iv_money($investment['yearly_profit_share_amount']) ?> per year</td></tr><tr><th>Total Interest for <?= $years ?> Year<?= $years===1?'':'s' ?></th><td>₹<?= iv_money($investment['total_interest_amount'] + $investment['total_profit_share_amount']) ?></td></tr><?php endif; ?>
<?php if(!empty($settings['show_maturity_details'])): ?><tr><th>Maturity Amount</th><td>₹<?= iv_money($investment['maturity_amount']) ?></td></tr><?php endif; ?>
<?php if(trim((string)($investment['investment_payment_method'] ?? ''))!==''): ?><tr><th>Payment Method</th><td><?= iv_h($investment['investment_payment_method']) ?></td></tr><?php endif; ?>
<?php if(trim((string)($investment['investment_reference_no'] ?? ''))!==''): ?><tr><th>Reference Number</th><td><?= iv_h($investment['investment_reference_no']) ?></td></tr><?php endif; ?>
<?php if(!empty($settings['show_created_by'])): ?><tr><th>Created By</th><td><?= iv_h($creatorName) ?></td></tr><?php endif; ?>
<?php if(trim((string)($investment['notes'] ?? ''))!==''): ?><tr><th>Notes</th><td><?= nl2br(iv_h($investment['notes'])) ?></td></tr><?php endif; ?>
</tbody></table>
<?php if(!empty($settings['show_terms'])&&trim((string)$settings['terms_text'])!==''): ?><div class="terms"><?= nl2br(iv_h($settings['terms_text'])) ?></div><?php endif; ?>
<?php if(!empty($settings['show_signature'])): ?><div class="signatures"><div class="signature"><?= iv_h($settings['investor_signature_label']) ?></div><div class="signature"><?= iv_h($settings['authorized_signature_label']) ?></div></div><?php endif; ?>
</div>
<?php if(trim((string)$settings['footer_text'])!==''): ?><footer class="footer"><?= nl2br(iv_h($settings['footer_text'])) ?></footer><?php endif; ?>
</section>
<?php endfor; ?>
<?php if($autoPrint): ?><script>window.addEventListener('load',function(){window.print();});</script><?php endif; ?>
</body></html>
<?php
    }
}
