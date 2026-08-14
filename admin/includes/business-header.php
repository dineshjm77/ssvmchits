<?php
require_once __DIR__ . "/business-theme.php";

if (!function_exists('business_brand_table_exists')) {
    function business_brand_table_exists(PDO $pdo, string $table): bool
    {
        try {
            $statement = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));
            return (bool)$statement->fetchColumn();
        } catch (Throwable $exception) {
            return false;
        }
    }
}

if (!function_exists('business_brand_columns')) {
    function business_brand_columns(PDO $pdo, string $table): array
    {
        $columns = [];

        try {
            $safeTable = str_replace('`', '``', $table);
            $rows = $pdo->query("SHOW COLUMNS FROM `{$safeTable}`")
                ->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                $columns[(string)$row['Field']] = true;
            }
        } catch (Throwable $exception) {
            return [];
        }

        return $columns;
    }
}

if (!function_exists('business_brand_logo_url')) {
    function business_brand_logo_url(string $logoPath, string $businessBase): string
    {
        $logoPath = trim(str_replace('\\', '/', $logoPath));

        if ($logoPath === '') {
            return '';
        }

        if (preg_match('#^(https?:)?//#i', $logoPath) || strpos($logoPath, 'data:') === 0) {
            return $logoPath;
        }

        if ($logoPath[0] === '/') {
            return $logoPath;
        }

        $adminBase = rtrim(str_replace('\\', '/', $businessBase), '/');
        $businessRoot = preg_replace('#/admin$#i', '', $adminBase);

        if (!is_string($businessRoot) || $businessRoot === '') {
            $businessRoot = $adminBase;
        }

        $url = rtrim($businessRoot, '/') . '/' . ltrim($logoPath, '/');
        $absolutePath = dirname(__DIR__, 2) . '/' . ltrim($logoPath, '/');

        if (is_file($absolutePath)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . 'v=' . (int)filemtime($absolutePath);
        }

        return $url;
    }
}

$businessIdForTheme = function_exists('business_current_id')
    ? (int)business_current_id()
    : (int)($_SESSION["business_id"] ?? 0);

$branchIdForTheme = function_exists('business_current_branch_id')
    ? (int)business_current_branch_id()
    : (int)($_SESSION["business_branch_id"] ?? $_SESSION['branch_id'] ?? 0);

$roleIdForTheme = (int)($_SESSION["business_role_id"] ?? 0);
$businessTheme = business_theme_load($pdo, $businessIdForTheme, $branchIdForTheme, $roleIdForTheme);

$pageTitle = $pageTitle ?? "Dashboard";
$businessName = (string)($_SESSION["business_name"] ?? "Business Portal");
$businessLogoPath = (string)(
    $_SESSION['business_logo_path']
    ?? $_SESSION['business_logo']
    ?? ''
);

/* Always refresh the business name and logo from the database so a newly
 * uploaded logo appears immediately in every page, not only after re-login. */
if ($businessIdForTheme > 0) {
    try {
        if (business_brand_table_exists($pdo, 'businesses')) {
            $businessColumns = business_brand_columns($pdo, 'businesses');
            $businessSelect = ['id'];

            foreach (['business_name', 'name', 'display_name'] as $column) {
                if (isset($businessColumns[$column])) {
                    $businessSelect[] = "`{$column}`";
                }
            }

            foreach (['logo', 'logo_path', 'business_logo'] as $column) {
                if (isset($businessColumns[$column])) {
                    $businessSelect[] = "`{$column}`";
                }
            }

            $statement = $pdo->prepare(
                'SELECT ' . implode(', ', array_unique($businessSelect)) .
                ' FROM businesses WHERE id = ? LIMIT 1'
            );
            $statement->execute([$businessIdForTheme]);
            $businessBrandRow = $statement->fetch(PDO::FETCH_ASSOC) ?: [];

            foreach (['business_name', 'name', 'display_name'] as $column) {
                if (trim((string)($businessBrandRow[$column] ?? '')) !== '') {
                    $businessName = trim((string)$businessBrandRow[$column]);
                    break;
                }
            }

            if ($businessLogoPath === '') {
                foreach (['logo', 'logo_path', 'business_logo'] as $column) {
                    if (trim((string)($businessBrandRow[$column] ?? '')) !== '') {
                        $businessLogoPath = trim((string)$businessBrandRow[$column]);
                        break;
                    }
                }
            }
        }

        if (business_brand_table_exists($pdo, 'business_profile_settings')) {
            $statement = $pdo->prepare(
                'SELECT logo_path FROM business_profile_settings WHERE business_id = ? LIMIT 1'
            );
            $statement->execute([$businessIdForTheme]);
            $profileLogoPath = trim((string)$statement->fetchColumn());

            if ($profileLogoPath !== '') {
                $businessLogoPath = $profileLogoPath;
            }
        }
    } catch (Throwable $exception) {
        // Keep session values when the optional profile table is unavailable.
    }
}

$_SESSION['business_name'] = $businessName;
$_SESSION['business_logo_path'] = $businessLogoPath;

$businessShortName = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $businessName), 0, 2));
$businessShortName = $businessShortName !== "" ? $businessShortName : "BP";
$businessUserName = (string)($_SESSION["business_user_name"] ?? "Business User");
$businessUserEmail = (string)($_SESSION["business_user_email"] ?? "");
$businessUserInitials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $businessUserName), 0, 2));
$businessUserInitials = $businessUserInitials !== "" ? $businessUserInitials : "BU";
$businessBase = business_base_url();
$businessLogoUrl = business_brand_logo_url($businessLogoPath, $businessBase);
$businessShadow = business_theme_shadow($businessTheme["card_shadow"]);
$businessSummaryShadow = business_theme_shadow($businessTheme["summary_shadow"]);
$summaryFlexDirection = $businessTheme["summary_layout"] === "vertical" ? "column" : "row";
$summaryAlignItems = $businessTheme["summary_layout"] === "vertical"
    ? ($businessTheme["summary_alignment"] === "center" ? "center" : "flex-start")
    : "center";
$summaryJustifyContent = $businessTheme["summary_layout"] === "vertical" ? "center" : "flex-start";
$summaryContentAlign = $businessTheme["summary_alignment"] === "center" ? "center" : "flex-start";
$summaryTextAlign = $businessTheme["summary_alignment"] === "center" ? "center" : "left";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= business_auth_escape($pageTitle) ?> | <?= business_auth_escape($businessName) ?></title>

    <?php if ($businessLogoUrl !== ''): ?>
        <link rel="icon" type="image/png" href="<?= business_auth_escape($businessLogoUrl) ?>">
        <link rel="shortcut icon" href="<?= business_auth_escape($businessLogoUrl) ?>">
        <link rel="apple-touch-icon" href="<?= business_auth_escape($businessLogoUrl) ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lato:wght@400;700;900&family=Nunito:wght@400;600;700;800&family=Open+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700;800&family=Roboto:wght@400;500;700;900&display=swap"
        rel="stylesheet"
    >
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>
        :root {
            --business-font: "<?= business_auth_escape($businessTheme["font_family"]) ?>", Arial, sans-serif;
            --base-font-size: <?= (int)$businessTheme["base_font_size"] ?>px;
            --page-heading-size: <?= (int)$businessTheme["page_heading_size"] ?>px;
            --section-heading-size: <?= (int)$businessTheme["section_heading_size"] ?>px;
            --paragraph-size: <?= (int)$businessTheme["paragraph_size"] ?>px;
            --label-size: <?= (int)$businessTheme["label_size"] ?>px;
            --table-text-size: <?= (int)$businessTheme["table_text_size"] ?>px;
            --button-text-size: <?= (int)$businessTheme["button_text_size"] ?>px;
            --topbar-text-size: <?= (int)$businessTheme["topbar_text_size"] ?>px;
            --sidebar-text-size: <?= (int)$businessTheme["sidebar_text_size"] ?>px;
            --sidebar-submenu-text-size: <?= (int)$businessTheme["sidebar_submenu_text_size"] ?>px;
            --sidebar-caption-size: <?= (int)$businessTheme["sidebar_caption_size"] ?>px;
            --sidebar-brand-text-size: <?= (int)$businessTheme["sidebar_brand_text_size"] ?>px;
            --sidebar-profile-text-size: <?= (int)$businessTheme["sidebar_profile_text_size"] ?>px;
            --sidebar-icon-size: <?= (int)$businessTheme["sidebar_icon_size"] ?>px;
            --sidebar-item-height: <?= (int)$businessTheme["sidebar_item_height"] ?>px;
            --sidebar-item-gap: <?= (int)$businessTheme["sidebar_item_gap"] ?>px;
            --sidebar-menu-padding-x: <?= (int)$businessTheme["sidebar_menu_padding_x"] ?>px;

            --sidebar-width: <?= (int)$businessTheme["sidebar_width"] ?>px;
            --sidebar-collapsed-width: 76px;
            --topbar-height: <?= (int)$businessTheme["topbar_height"] ?>px;
            --page-space: <?= !empty($businessTheme["compact_mode"])
                ? max(8, (int)$businessTheme["page_padding"] - 6)
                : (int)$businessTheme["page_padding"] ?>px;
            --section-gap: <?= (int)$businessTheme["section_gap"] ?>px;
            --content-card-header-padding-x: <?= (int)$businessTheme["content_card_header_padding_x"] ?>px;
            --content-card-header-padding-y: <?= (int)$businessTheme["content_card_header_padding_y"] ?>px;
            --content-card-body-padding-x: <?= (int)$businessTheme["content_card_body_padding_x"] ?>px;
            --content-card-body-padding-y: <?= (int)$businessTheme["content_card_body_padding_y"] ?>px;

            --summary-card-columns: <?= (int)$businessTheme["summary_card_columns"] ?>;
            --summary-card-height: <?= (int)$businessTheme["summary_card_height"] ?>px;
            --summary-card-min-width: <?= (int)$businessTheme["summary_card_min_width"] ?>px;
            --summary-card-padding-x: <?= (int)$businessTheme["summary_card_padding_x"] ?>px;
            --summary-card-padding-y: <?= (int)$businessTheme["summary_card_padding_y"] ?>px;
            --summary-card-gap: <?= (int)$businessTheme["summary_card_gap"] ?>px;
            --summary-card-radius: <?= (int)$businessTheme["summary_card_radius"] ?>px;
            --summary-label-size: <?= (int)$businessTheme["summary_label_size"] ?>px;
            --summary-value-size: <?= (int)$businessTheme["summary_value_size"] ?>px;
            --summary-subtext-size: <?= (int)$businessTheme["summary_subtext_size"] ?>px;
            --summary-icon-box-size: <?= (int)$businessTheme["summary_icon_box_size"] ?>px;
            --summary-icon-size: <?= (int)$businessTheme["summary_icon_size"] ?>px;
            --summary-flex-direction: <?= business_auth_escape($summaryFlexDirection) ?>;
            --summary-align-items: <?= business_auth_escape($summaryAlignItems) ?>;
            --summary-justify-content: <?= business_auth_escape($summaryJustifyContent) ?>;
            --summary-content-align: <?= business_auth_escape($summaryContentAlign) ?>;
            --summary-text-align: <?= business_auth_escape($summaryTextAlign) ?>;
            --summary-shadow: <?= business_auth_escape($businessSummaryShadow) ?>;

            --sidebar-bg: <?= business_auth_escape($businessTheme["sidebar_bg"]) ?>;
            --sidebar-bg-2: <?= business_auth_escape($businessTheme["sidebar_bg_2"]) ?>;
            --sidebar-text: <?= business_auth_escape($businessTheme["sidebar_text"]) ?>;
            --sidebar-active: <?= business_auth_escape($businessTheme["sidebar_active"]) ?>;
            --sidebar-active-text: <?= business_auth_escape($businessTheme["sidebar_active_text"]) ?>;
            --topbar-bg: <?= business_auth_escape($businessTheme["topbar_bg"]) ?>;
            --page-bg: <?= business_auth_escape($businessTheme["page_bg"]) ?>;
            --card-bg: <?= business_auth_escape($businessTheme["card_bg"]) ?>;
            --content-card-bg: <?= business_auth_escape($businessTheme["content_card_bg"]) ?>;
            --content-card-header-bg: <?= business_auth_escape($businessTheme["content_card_header_bg"]) ?>;
            --content-card-body-bg: <?= business_auth_escape($businessTheme["content_card_body_bg"]) ?>;
            --heading: <?= business_auth_escape($businessTheme["heading_color"]) ?>;
            --text: <?= business_auth_escape($businessTheme["text_color"]) ?>;
            --secondary: <?= business_auth_escape($businessTheme["secondary_text"]) ?>;
            --muted: <?= business_auth_escape($businessTheme["muted_text"]) ?>;
            --primary: <?= business_auth_escape($businessTheme["primary_color"]) ?>;
            --success: <?= business_auth_escape($businessTheme["success_color"]) ?>;
            --danger: <?= business_auth_escape($businessTheme["danger_color"]) ?>;
            --warning: <?= business_auth_escape($businessTheme["warning_color"]) ?>;
            --border: <?= business_auth_escape($businessTheme["border_color"]) ?>;
            --input-bg: <?= business_auth_escape($businessTheme["input_bg"]) ?>;
            --input-text: <?= business_auth_escape($businessTheme["input_text"]) ?>;
            --input-border: <?= business_auth_escape($businessTheme["input_border"]) ?>;
            --input-focus: <?= business_auth_escape($businessTheme["input_focus"]) ?>;

            --summary-card-bg: <?= business_auth_escape($businessTheme["summary_card_bg"]) ?>;
            --summary-card-border: <?= business_auth_escape($businessTheme["summary_card_border"]) ?>;
            --summary-label-color: <?= business_auth_escape($businessTheme["summary_label_color"]) ?>;
            --summary-value-color: <?= business_auth_escape($businessTheme["summary_value_color"]) ?>;
            --summary-subtext-color: <?= business_auth_escape($businessTheme["summary_subtext_color"]) ?>;

            --input-radius: <?= (int)$businessTheme["input_radius"] ?>px;
            --card-radius: <?= (int)$businessTheme["card_radius"] ?>px;
            --button-radius: <?= (int)$businessTheme["button_radius"] ?>px;
            --card-shadow: <?= business_auth_escape($businessShadow) ?>;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
            margin: 0;
        }

        body {
            color: var(--text);
            background: var(--page-bg);
            font-family: var(--business-font);
            font-size: var(--base-font-size);
        }

        button,
        input,
        select,
        textarea {
            font: inherit;
        }

        a {
            color: inherit;
        }

        .business-main-shell {
            min-height: 100vh;
            margin-left: var(--sidebar-width);
            padding-top: var(--topbar-height);
            transition: margin-left .25s ease;
        }

        .business-page-content {
            min-height: calc(100vh - var(--topbar-height) - 52px);
            padding: var(--page-space);
        }

        .business-page-content h1,
        .business-page-heading {
            font-size: var(--page-heading-size);
        }

        .business-page-content h2,
        .business-section-heading {
            font-size: var(--section-heading-size);
        }

        .business-page-content p,
        .business-paragraph {
            font-size: var(--paragraph-size);
        }

        .business-page-content label,
        .business-label {
            font-size: var(--label-size);
        }

        .business-page-content table,
        .business-page-content table th,
        .business-page-content table td {
            font-size: var(--table-text-size);
        }

        .business-page-content button,
        .business-page-content .button,
        .business-page-content [class*="-button"],
        .business-page-content [class*="-btn"] {
            font-size: var(--button-text-size);
        }

        .business-card {
            background: var(--content-card-bg);
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }

        .business-theme-card-header {
            padding: var(--content-card-header-padding-y) var(--content-card-header-padding-x);
            background: var(--content-card-header-bg);
            border-bottom: 1px solid var(--border);
        }

        .business-theme-card-body {
            padding: var(--content-card-body-padding-y) var(--content-card-body-padding-x);
            background: var(--content-card-body-bg);
        }

        body.business-sidebar-collapsed .business-main-shell {
            margin-left: var(--sidebar-collapsed-width);
        }

        @media (max-width: 860px) {
            .business-main-shell,
            body.business-sidebar-collapsed .business-main-shell {
                margin-left: 0;
            }

            .business-page-content {
                padding: max(12px, calc(var(--page-space) * .65));
            }
        }
    </style>
</head>
<body>
