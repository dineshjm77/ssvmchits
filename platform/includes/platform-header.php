<?php
if (!isset($pageTitle) || trim((string)$pageTitle) === '') {
    $pageTitle = 'Super Admin Dashboard';
}

require_once __DIR__ . '/platform-theme.php';

$headerScriptName = str_replace('\\', '/', isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '');
$headerPlatformPosition = strpos($headerScriptName, '/platform/');
$platformBase = $headerPlatformPosition !== false
    ? substr($headerScriptName, 0, $headerPlatformPosition + strlen('/platform'))
    : '/ssvm/platform';

$adminName = isset($_SESSION['platform_admin_name']) ? $_SESSION['platform_admin_name'] : 'Super Admin';
$adminEmail = isset($_SESSION['platform_admin_email']) ? $_SESSION['platform_admin_email'] : '';
$adminInitials = '';
foreach (preg_split('/\s+/', trim($adminName)) as $part) {
    if ($part !== '') $adminInitials .= strtoupper(substr($part, 0, 1));
}
$adminInitials = substr($adminInitials !== '' ? $adminInitials : 'SA', 0, 2);
$platformName = !empty($platformSettings['platform_name']) ? $platformSettings['platform_name'] : 'Sriramajayam';
$platformShortName = !empty($platformSettings['short_name']) ? $platformSettings['short_name'] : 'SSVM';
$platformLogo = !empty($platformSettings['logo']) ? $platformSettings['logo'] : '';
$platformFavicon = !empty($platformSettings['favicon']) ? $platformSettings['favicon'] : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="<?= platform_theme_escape($platformTheme['sidebar_bg']) ?>">
    <title><?= platform_theme_escape($pageTitle) ?> | <?= platform_theme_escape($platformName) ?></title>

    <?php if ($platformFavicon !== ''): ?>
        <link rel="icon" href="<?= platform_theme_escape($platformBase) ?>/<?= platform_theme_escape($platformFavicon) ?>">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=<?= platform_theme_escape($platformGoogleFont) ?>&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --font-family: <?= $platformFontFamily ?>;
            --font-size-base: <?= platform_theme_int($platformTheme['base_font_size'], 10, 20, 13) ?>px;
            --font-size-heading: <?= platform_theme_int($platformTheme['heading_font_size'], 16, 36, 21) ?>px;
            --font-size-sidebar: <?= platform_theme_int($platformTheme['sidebar_font_size'], 9, 18, 12) ?>px;
            --font-size-topbar: <?= platform_theme_int($platformTheme['topbar_font_size'], 9, 18, 13) ?>px;
            --font-size-input: <?= platform_theme_int($platformTheme['input_font_size'], 9, 18, 12) ?>px;
            --font-size-table: <?= platform_theme_int($platformTheme['table_font_size'], 8, 18, 11) ?>px;
            --font-size-button: <?= platform_theme_int($platformTheme['button_font_size'], 8, 18, 11) ?>px;

            --sidebar-width: <?= platform_theme_int($platformTheme['sidebar_width'], 210, 340, 252) ?>px;
            --topbar-height: <?= platform_theme_int($platformTheme['topbar_height'], 56, 100, 72) ?>px;
            --page-padding: <?= platform_theme_int($platformTheme['page_padding'], 10, 50, 26) ?>px;
            --card-padding: <?= platform_theme_int($platformTheme['card_padding'], 10, 40, 18) ?>px;

            --primary: <?= platform_theme_color($platformTheme['primary_color'], '#1769F6') ?>;
            --primary-dark: <?= platform_theme_color($platformTheme['primary_color'], '#1769F6') ?>;
            --secondary: <?= platform_theme_color($platformTheme['secondary_color'], '#7A4DF5') ?>;
            --purple: <?= platform_theme_color($platformTheme['secondary_color'], '#7A4DF5') ?>;
            --success: <?= platform_theme_color($platformTheme['success_color'], '#12B76A') ?>;
            --warning: <?= platform_theme_color($platformTheme['warning_color'], '#F79009') ?>;
            --danger: <?= platform_theme_color($platformTheme['danger_color'], '#F04438') ?>;
            --sidebar-start: <?= platform_theme_color($platformTheme['sidebar_bg'], '#031B42') ?>;
            --sidebar-end: <?= platform_theme_color($platformTheme['sidebar_bg_2'], '#074E91') ?>;
            --sidebar-text: <?= platform_theme_color($platformTheme['sidebar_text'], '#DCE8F7') ?>;
            --sidebar-active: <?= platform_theme_color($platformTheme['sidebar_active'], '#1769F6') ?>;
            --sidebar-active-text: <?= platform_theme_color($platformTheme['sidebar_active_text'], '#FFFFFF') ?>;
            --topbar-bg: <?= platform_theme_color($platformTheme['topbar_bg'], '#FFFFFF') ?>;
            --page-bg: <?= platform_theme_color($platformTheme['page_bg'], '#F4F7FB') ?>;
            --card-bg: <?= platform_theme_color($platformTheme['card_bg'], '#FFFFFF') ?>;
            --heading: <?= platform_theme_color($platformTheme['heading_color'], '#10213D') ?>;
            --text: <?= platform_theme_color($platformTheme['text_color'], '#344054') ?>;
            --secondary-text: <?= platform_theme_color($platformTheme['secondary_text'], '#667085') ?>;
            --muted: <?= platform_theme_color($platformTheme['muted_text'], '#98A2B3') ?>;
            --border: <?= platform_theme_color($platformTheme['border_color'], '#E5EAF2') ?>;
            --input-bg: <?= platform_theme_color($platformTheme['input_bg'], '#FFFFFF') ?>;
            --input-text: <?= platform_theme_color($platformTheme['input_text'], '#26364F') ?>;
            --input-border: <?= platform_theme_color($platformTheme['input_border'], '#DFE6EF') ?>;
            --input-focus: <?= platform_theme_color($platformTheme['input_focus'], '#1769F6') ?>;

            --input-radius: <?= platform_theme_int($platformTheme['input_radius'], 0, 30, 8) ?>px;
            --card-radius: <?= platform_theme_int($platformTheme['card_radius'], 0, 30, 14) ?>px;
            --button-radius: <?= platform_theme_int($platformTheme['button_radius'], 0, 30, 8) ?>px;
            --radius: var(--card-radius);
            --shadow: <?= $platformCardShadow ?>;
            --card-shadow: var(--shadow);
            --section-gap: <?= !empty($platformTheme['compact_mode']) ? '12px' : '18px' ?>;
            --density: <?= !empty($platformTheme['compact_mode']) ? '.82' : '1' ?>;
        }

        * { box-sizing: border-box; }
        html { min-height: 100%; background: var(--page-bg); }
        body {
            margin: 0;
            min-height: 100vh;
            overflow-x: hidden;
            color: var(--text);
            background: var(--page-bg);
            font-family: var(--font-family);
            font-size: var(--font-size-base);
            line-height: 1.5;
        }
        button, input, select, textarea { font-family: var(--font-family); }
        a { color: inherit; }
        .app-shell { min-height: 100vh; }
        .main-shell {
            min-height: 100vh;
            margin-left: var(--sidebar-width);
            padding-top: var(--topbar-height);
            transition: margin-left .25s ease;
        }
        .page-content {
            width: 100%;
            max-width: 1760px;
            margin: 0 auto;
            padding: var(--page-padding);
        }
        .section-card {
            height: 100%;
            overflow: hidden;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--card-radius);
            box-shadow: var(--card-shadow);
        }
        .section-card-header {
            min-height: calc(58px * var(--density));
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            padding: calc(var(--card-padding) * .9) var(--card-padding);
            border-bottom: 1px solid var(--border);
        }
        .section-card-title {
            margin: 0;
            color: var(--heading);
            font-size: calc(var(--font-size-base) + 1px);
            font-weight: 750;
        }
        .section-card-body { padding: var(--card-padding); }
        .section-card-footer {
            padding: calc(var(--card-padding) * .65) var(--card-padding);
            background: var(--page-bg);
            border-top: 1px solid var(--border);
        }
        .card-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            color: var(--primary);
            text-decoration: none;
            font-size: var(--font-size-button);
            font-weight: 700;
        }
        .btn-soft {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 34px;
            padding: 8px 12px;
            color: var(--text);
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: var(--button-radius);
            text-decoration: none;
            font-size: var(--font-size-button);
            font-weight: 650;
        }
        .badge-soft {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 9px;
            border-radius: 999px;
            font-size: calc(var(--font-size-table) - 1px);
            font-weight: 700;
        }
        .badge-success { color: var(--success); background: rgba(18,183,106,.12); }
        .badge-warning { color: var(--warning); background: rgba(247,144,9,.12); }
        .badge-danger { color: var(--danger); background: rgba(240,68,56,.12); }
        .badge-primary { color: var(--primary); background: rgba(23,105,246,.10); }

        @media (max-width: 860px) {
            .main-shell { margin-left: 0; }
            .page-content { padding: max(14px, calc(var(--page-padding) * .65)); }
            body.sidebar-open { overflow: hidden; }
        }
    </style>
</head>
<body>
<div class="app-shell">
