<?php
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/business-theme.php';

$pageTitle = 'Theme';
$pageHeading = 'Theme';
$businessId = business_current_id();
$branches = settings_business_branches($pdo, true);
$roles = settings_business_roles($pdo, true);
$scope = in_array($_GET['scope'] ?? 'business', ['business', 'branch', 'role'], true)
    ? $_GET['scope']
    : 'business';
$targetId = max(0, (int)($_GET['target_id'] ?? 0));
$error = '';

function settings_theme_payload(array $source): array
{
    $defaults = business_theme_defaults();
    $payload = [];

    $booleanKeys = ['compact_mode', 'show_top_search', 'show_quick_actions'];
    $numericRules = [
        'base_font_size' => [10, 20],
        'page_heading_size' => [14, 40],
        'section_heading_size' => [9, 30],
        'paragraph_size' => [7, 22],
        'label_size' => [7, 18],
        'table_text_size' => [7, 18],
        'button_text_size' => [7, 18],
        'topbar_text_size' => [9, 24],
        'sidebar_text_size' => [8, 22],
        'sidebar_submenu_text_size' => [8, 20],
        'sidebar_caption_size' => [7, 16],
        'sidebar_brand_text_size' => [10, 24],
        'sidebar_profile_text_size' => [8, 20],
        'sidebar_icon_size' => [10, 28],
        'sidebar_item_height' => [34, 68],
        'sidebar_item_gap' => [0, 16],
        'sidebar_menu_padding_x' => [4, 28],
        'sidebar_width' => [210, 340],
        'topbar_height' => [58, 110],
        'page_padding' => [8, 50],
        'section_gap' => [6, 40],
        'content_card_header_padding_x' => [0, 50],
        'content_card_header_padding_y' => [0, 50],
        'content_card_body_padding_x' => [0, 50],
        'content_card_body_padding_y' => [0, 50],
        'summary_card_columns' => [1, 6],
        'summary_card_height' => [70, 240],
        'summary_card_min_width' => [120, 500],
        'summary_card_padding_x' => [4, 50],
        'summary_card_padding_y' => [4, 50],
        'summary_card_gap' => [4, 40],
        'summary_card_radius' => [0, 35],
        'summary_label_size' => [7, 20],
        'summary_value_size' => [12, 48],
        'summary_subtext_size' => [6, 18],
        'summary_icon_box_size' => [28, 90],
        'summary_icon_size' => [10, 42],
        'input_radius' => [0, 30],
        'card_radius' => [0, 35],
        'button_radius' => [0, 30],
    ];

    $colorKeys = [
        'sidebar_bg', 'sidebar_bg_2', 'sidebar_text', 'sidebar_active',
        'sidebar_active_text', 'topbar_bg', 'page_bg', 'card_bg',
        'content_card_bg', 'content_card_header_bg', 'content_card_body_bg',
        'heading_color', 'text_color', 'secondary_text', 'muted_text',
        'primary_color', 'success_color', 'danger_color', 'warning_color',
        'border_color', 'input_bg', 'input_text', 'input_border', 'input_focus',
        'summary_card_bg', 'summary_card_border', 'summary_label_color',
        'summary_value_color', 'summary_subtext_color'
    ];

    foreach ($defaults as $key => $default) {
        if (in_array($key, $booleanKeys, true)) {
            $payload[$key] = !empty($source[$key]) ? 1 : 0;
            continue;
        }

        if (isset($numericRules[$key])) {
            $minimum = $numericRules[$key][0];
            $maximum = $numericRules[$key][1];
            $number = is_numeric($source[$key] ?? null) ? (int)$source[$key] : (int)$default;
            $payload[$key] = max($minimum, min($maximum, $number));
            continue;
        }

        if (in_array($key, $colorKeys, true)) {
            $payload[$key] = business_theme_color($source[$key] ?? $default, $default);
            continue;
        }

        $payload[$key] = trim((string)($source[$key] ?? $default));
    }

    $payload['font_family'] = business_theme_font($payload['font_family']);
    $payload['card_shadow'] = in_array($payload['card_shadow'], ['none', 'soft', 'medium', 'strong'], true)
        ? $payload['card_shadow']
        : 'soft';
    $payload['summary_shadow'] = in_array($payload['summary_shadow'], ['none', 'soft', 'medium', 'strong'], true)
        ? $payload['summary_shadow']
        : 'soft';
    $payload['sidebar_style'] = in_array($payload['sidebar_style'], ['gradient', 'solid'], true)
        ? $payload['sidebar_style']
        : 'gradient';
    $payload['summary_layout'] = in_array($payload['summary_layout'], ['horizontal', 'vertical'], true)
        ? $payload['summary_layout']
        : 'horizontal';
    $payload['summary_alignment'] = in_array($payload['summary_alignment'], ['left', 'center'], true)
        ? $payload['summary_alignment']
        : 'left';

    return $payload;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        settings_verify_csrf();
        business_require_permission($pdo, 'theme.manage');
        $scope = in_array($_POST['scope'] ?? 'business', ['business', 'branch', 'role'], true)
            ? $_POST['scope']
            : 'business';
        $targetId = max(0, (int)($_POST['target_id'] ?? 0));
        $payload = settings_theme_payload($_POST);

        if ($scope === 'branch') {
            settings_require_branch($pdo, $targetId);
        }

        if ($scope === 'role') {
            settings_require_role($pdo, $targetId);
        }

        if ($scope === 'role') {
            $pdo->prepare('DELETE FROM tbl_ui_role_themes WHERE business_id = ? AND role_id = ?')
                ->execute([$businessId, $targetId]);
            $pdo->prepare('INSERT INTO tbl_ui_role_themes (business_id, role_id, settings_json, is_enabled, updated_by, updated_at) VALUES (?, ?, ?, 1, ?, NOW())')
                ->execute([
                    $businessId,
                    $targetId,
                    json_encode($payload, JSON_UNESCAPED_SLASHES),
                    business_current_user_id()
                ]);
        } else {
            $branchId = $scope === 'branch' ? $targetId : null;

            if ($branchId === null) {
                $pdo->prepare('DELETE FROM tbl_ui_theme_settings WHERE business_id = ? AND branch_id IS NULL')
                    ->execute([$businessId]);
            } else {
                $pdo->prepare('DELETE FROM tbl_ui_theme_settings WHERE business_id = ? AND branch_id = ?')
                    ->execute([$businessId, $branchId]);
            }

            $columns = array_keys($payload);
            $columnSql = implode(', ', array_map(static fn($column) => '`' . $column . '`', $columns));
            $placeholders = implode(', ', array_fill(0, count($columns) + 3, '?'));
            $sql = 'INSERT INTO tbl_ui_theme_settings (business_id, branch_id, ' .
                $columnSql .
                ', updated_by, updated_at) VALUES (' .
                $placeholders .
                ', NOW())';
            $values = array_merge(
                [$businessId, $branchId],
                array_values($payload),
                [business_current_user_id()]
            );
            $pdo->prepare($sql)->execute($values);
        }

        settings_flash('success', ucfirst($scope) . ' theme saved successfully.');
        settings_redirect('theme.php?scope=' . urlencode($scope) . '&target_id=' . $targetId);
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$theme = business_theme_defaults();

if ($scope === 'business') {
    $saved = settings_row(
        $pdo,
        'SELECT * FROM tbl_ui_theme_settings WHERE business_id = ? AND branch_id IS NULL ORDER BY id DESC LIMIT 1',
        [$businessId]
    );

    if ($saved) {
        $theme = array_replace($theme, array_intersect_key($saved, $theme));
    }
} elseif ($scope === 'branch' && $targetId > 0) {
    settings_require_branch($pdo, $targetId);
    $theme = business_theme_load($pdo, $businessId, $targetId, 0);
} elseif ($scope === 'role' && $targetId > 0) {
    settings_require_role($pdo, $targetId);
    $theme = business_theme_load($pdo, $businessId, business_current_branch_id(), $targetId);
}

$globalColors = [
    'primary_color' => 'Primary Colour',
    'topbar_bg' => 'Topbar Background',
    'page_bg' => 'Page Background',
    'heading_color' => 'Heading Text',
    'text_color' => 'Normal Text',
    'secondary_text' => 'Paragraph Text',
    'muted_text' => 'Muted Text',
    'border_color' => 'Global Border',
    'success_color' => 'Success',
    'warning_color' => 'Warning',
    'danger_color' => 'Danger',
];

$contentColors = [
    'card_bg' => 'Default Card Background',
    'content_card_bg' => 'Content Card Background',
    'content_card_header_bg' => 'Card Header Background',
    'content_card_body_bg' => 'Card Body Background',
    'input_bg' => 'Input Background',
    'input_text' => 'Input Text',
    'input_border' => 'Input Border',
    'input_focus' => 'Input Focus',
];

$sidebarColors = [
    'sidebar_bg' => 'Sidebar Start',
    'sidebar_bg_2' => 'Sidebar End',
    'sidebar_text' => 'Sidebar Text',
    'sidebar_active' => 'Active Menu',
    'sidebar_active_text' => 'Active Menu Text',
];

$summaryColors = [
    'summary_card_bg' => 'Summary Card Background',
    'summary_card_border' => 'Summary Card Border',
    'summary_label_color' => 'Summary Label Text',
    'summary_value_color' => 'Summary Value Text',
    'summary_subtext_color' => 'Summary Small Text',
];

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>

    <main class="business-page-content advanced-theme-page">
        <section class="finance-theme-page-head">
            <div class="finance-theme-title-group">
                <span class="finance-theme-title-icon"><i class="bi bi-palette2"></i></span>
                <div>
                    <span class="finance-theme-kicker">BUSINESS SETTINGS</span>
                    <h1>Advanced Theme Settings</h1>
                    <p>Configure the Business Admin interface, dashboard cards, typography, colours, spacing and responsive layout.</p>
                </div>
            </div>

            <div class="finance-theme-head-actions">
                <span class="finance-theme-date"><i class="bi bi-calendar3"></i> <?= settings_escape(date('l, d F Y')) ?></span>
                <a href="index.php" class="settings-btn finance-secondary-btn">
                    <i class="bi bi-arrow-left"></i>
                    Settings
                </a>
            </div>
        </section>

        <?php if ($error !== ''): ?>
            <div class="settings-alert error"><?= settings_escape($error) ?></div>
        <?php endif; ?>

        <?php if ($settingsFlash): ?>
            <div class="settings-alert <?= $settingsFlash['type'] === 'success' ? 'success' : 'error' ?>">
                <?= settings_escape($settingsFlash['message']) ?>
            </div>
        <?php endif; ?>

        <section class="settings-card finance-scope-card">
            <div class="settings-card-head finance-card-head">
                <div>
                    <h2>Theme Scope</h2>
                    <p>Business theme is the default. Branch and role themes override it.</p>
                </div>
            </div>

            <form method="get" class="settings-form-section">
                <div class="settings-form-grid three">
                    <div class="settings-field">
                        <label for="themeScope">Scope</label>
                        <select name="scope" id="themeScope">
                            <option value="business" <?= $scope === 'business' ? 'selected' : '' ?>>Whole Business</option>
                            <option value="branch" <?= $scope === 'branch' ? 'selected' : '' ?>>Specific Branch</option>
                            <option value="role" <?= $scope === 'role' ? 'selected' : '' ?>>Specific Role</option>
                        </select>
                    </div>

                    <div class="settings-field">
                        <label for="themeTarget">Target</label>
                        <select name="target_id" id="themeTarget">
                            <option value="0">Select target</option>

                            <?php if ($scope === 'branch'): ?>
                                <?php foreach ($branches as $item): ?>
                                    <option
                                        value="<?= (int)$item['id'] ?>"
                                        <?= $targetId === (int)$item['id'] ? 'selected' : '' ?>
                                    >
                                        <?= settings_escape($item['branch_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php elseif ($scope === 'role'): ?>
                                <?php foreach ($roles as $item): ?>
                                    <option
                                        value="<?= (int)$item['id'] ?>"
                                        <?= $targetId === (int)$item['id'] ? 'selected' : '' ?>
                                    >
                                        <?= settings_escape($item['role_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="settings-field" style="align-self:end">
                        <button class="settings-btn primary" type="submit" style="width:100%">
                            <i class="bi bi-arrow-repeat"></i>
                            Load Theme
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <?php if ($scope === 'business' || $targetId > 0): ?>
            <form method="post" class="settings-card advanced-theme-form finance-editor-card" id="advancedThemeForm">
                <input type="hidden" name="csrf_token" value="<?= settings_escape($settingsCsrfToken) ?>">
                <input type="hidden" name="scope" value="<?= settings_escape($scope) ?>">
                <input type="hidden" name="target_id" value="<?= $targetId ?>">

                <div class="settings-card-head sticky-theme-save finance-save-head">
                    <div>
                        <h2>Complete Template Design</h2>
                        <p>All controls below apply dynamically after saving.</p>
                    </div>

                    <button class="settings-btn primary" type="submit">
                        <i class="bi bi-check2-circle"></i>
                        Save Theme
                    </button>
                </div>

                <div class="theme-editor-layout">
                    <div class="theme-editor-controls">
                        <section class="theme-control-section">
                            <div class="theme-section-title">
                                <span><i class="bi bi-fonts"></i></span>
                                <div>
                                    <h3>Typography</h3>
                                    <p>Change the font and every important text size.</p>
                                </div>
                            </div>

                            <div class="settings-form-grid three">
                                <div class="settings-field">
                                    <label>Theme Name</label>
                                    <input name="theme_name" value="<?= settings_escape($theme['theme_name']) ?>">
                                </div>

                                <div class="settings-field">
                                    <label>Font Family</label>
                                    <select name="font_family" data-preview-var="font-family">
                                        <?php foreach (['Inter', 'Poppins', 'Roboto', 'Open Sans', 'Nunito', 'Lato'] as $font): ?>
                                            <option value="<?= settings_escape($font) ?>" <?= $theme['font_family'] === $font ? 'selected' : '' ?>>
                                                <?= settings_escape($font) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="settings-field">
                                    <label>Base Text Size</label>
                                    <input type="number" min="10" max="20" name="base_font_size" value="<?= (int)$theme['base_font_size'] ?>">
                                </div>

                                <?php
                                $typographyFields = [
                                    'page_heading_size' => ['Page Header Size', 14, 40],
                                    'section_heading_size' => ['Card Header Size', 9, 30],
                                    'paragraph_size' => ['Paragraph Text Size', 7, 22],
                                    'label_size' => ['Label Text Size', 7, 18],
                                    'table_text_size' => ['Table Text Size', 7, 18],
                                    'button_text_size' => ['Button Text Size', 7, 18],
                                    'topbar_text_size' => ['Topbar Title Size', 9, 24],
                                    'sidebar_text_size' => ['Sidebar Menu Size', 8, 22],
                                    'sidebar_submenu_text_size' => ['Sidebar Submenu Size', 8, 20],
                                    'sidebar_caption_size' => ['Sidebar Caption Size', 7, 16],
                                    'sidebar_brand_text_size' => ['Sidebar Brand Size', 10, 24],
                                    'sidebar_profile_text_size' => ['Sidebar Profile Size', 8, 20],
                                    'sidebar_icon_size' => ['Sidebar Icon Size', 10, 28],
                                ];
                                foreach ($typographyFields as $key => $config):
                                ?>
                                    <div class="settings-field">
                                        <label><?= settings_escape($config[0]) ?></label>
                                        <input
                                            type="number"
                                            min="<?= (int)$config[1] ?>"
                                            max="<?= (int)$config[2] ?>"
                                            name="<?= settings_escape($key) ?>"
                                            value="<?= (int)$theme[$key] ?>"
                                        >
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="theme-control-section">
                            <div class="theme-section-title">
                                <span><i class="bi bi-layout-text-window-reverse"></i></span>
                                <div>
                                    <h3>Page and Content Layout</h3>
                                    <p>Control page spacing and normal content-card padding.</p>
                                </div>
                            </div>

                            <div class="settings-form-grid three">
                                <?php
                                $layoutFields = [
                                    'sidebar_width' => ['Sidebar Width', 210, 340],
                                    'sidebar_item_height' => ['Sidebar Item Height', 34, 68],
                                    'sidebar_item_gap' => ['Sidebar Item Gap', 0, 16],
                                    'sidebar_menu_padding_x' => ['Sidebar Item Horizontal Padding', 4, 28],
                                    'topbar_height' => ['Topbar Height', 58, 110],
                                    'page_padding' => ['Page Padding', 8, 50],
                                    'section_gap' => ['Section Gap', 6, 40],
                                    'content_card_header_padding_x' => ['Card Header Left/Right Padding', 0, 50],
                                    'content_card_header_padding_y' => ['Card Header Top/Bottom Padding', 0, 50],
                                    'content_card_body_padding_x' => ['Card Body Left/Right Padding', 0, 50],
                                    'content_card_body_padding_y' => ['Card Body Top/Bottom Padding', 0, 50],
                                    'card_radius' => ['Content Card Radius', 0, 35],
                                    'input_radius' => ['Input Radius', 0, 30],
                                    'button_radius' => ['Button Radius', 0, 30],
                                ];
                                foreach ($layoutFields as $key => $config):
                                ?>
                                    <div class="settings-field">
                                        <label><?= settings_escape($config[0]) ?></label>
                                        <input
                                            type="number"
                                            min="<?= (int)$config[1] ?>"
                                            max="<?= (int)$config[2] ?>"
                                            name="<?= settings_escape($key) ?>"
                                            value="<?= (int)$theme[$key] ?>"
                                        >
                                    </div>
                                <?php endforeach; ?>

                                <div class="settings-field">
                                    <label>Content Card Shadow</label>
                                    <select name="card_shadow">
                                        <?php foreach (['none', 'soft', 'medium', 'strong'] as $shadow): ?>
                                            <option value="<?= $shadow ?>" <?= $theme['card_shadow'] === $shadow ? 'selected' : '' ?>>
                                                <?= ucfirst($shadow) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="settings-field">
                                    <label>Sidebar Style</label>
                                    <select name="sidebar_style">
                                        <option value="gradient" <?= $theme['sidebar_style'] === 'gradient' ? 'selected' : '' ?>>Gradient</option>
                                        <option value="solid" <?= $theme['sidebar_style'] === 'solid' ? 'selected' : '' ?>>Solid</option>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <section class="theme-control-section summary-control-section">
                            <div class="theme-section-title">
                                <span><i class="bi bi-grid-1x2-fill"></i></span>
                                <div>
                                    <h3>Dashboard Summary Cards</h3>
                                    <p>Set the card height, width, columns, padding, icon size and all summary text.</p>
                                </div>
                            </div>

                            <div class="settings-form-grid three">
                                <?php
                                $summaryFields = [
                                    'summary_card_columns' => ['Desktop Columns', 1, 6],
                                    'summary_card_height' => ['Card Minimum Height', 70, 240],
                                    'summary_card_min_width' => ['Card Minimum Width', 120, 500],
                                    'summary_card_padding_x' => ['Left/Right Padding', 4, 50],
                                    'summary_card_padding_y' => ['Top/Bottom Padding', 4, 50],
                                    'summary_card_gap' => ['Gap Between Cards', 4, 40],
                                    'summary_card_radius' => ['Summary Card Radius', 0, 35],
                                    'summary_label_size' => ['Summary Label Size', 7, 20],
                                    'summary_value_size' => ['Summary Value Size', 12, 48],
                                    'summary_subtext_size' => ['Summary Small Text Size', 6, 18],
                                    'summary_icon_box_size' => ['Icon Box Size', 28, 90],
                                    'summary_icon_size' => ['Icon Size', 10, 42],
                                ];
                                foreach ($summaryFields as $key => $config):
                                ?>
                                    <div class="settings-field">
                                        <label><?= settings_escape($config[0]) ?></label>
                                        <input
                                            type="number"
                                            min="<?= (int)$config[1] ?>"
                                            max="<?= (int)$config[2] ?>"
                                            name="<?= settings_escape($key) ?>"
                                            value="<?= (int)$theme[$key] ?>"
                                            data-live-number="<?= settings_escape($key) ?>"
                                        >
                                    </div>
                                <?php endforeach; ?>

                                <div class="settings-field">
                                    <label>Card Content Layout</label>
                                    <select name="summary_layout" data-live-select="summary_layout">
                                        <option value="horizontal" <?= $theme['summary_layout'] === 'horizontal' ? 'selected' : '' ?>>Horizontal</option>
                                        <option value="vertical" <?= $theme['summary_layout'] === 'vertical' ? 'selected' : '' ?>>Vertical</option>
                                    </select>
                                </div>

                                <div class="settings-field">
                                    <label>Text Alignment</label>
                                    <select name="summary_alignment" data-live-select="summary_alignment">
                                        <option value="left" <?= $theme['summary_alignment'] === 'left' ? 'selected' : '' ?>>Left</option>
                                        <option value="center" <?= $theme['summary_alignment'] === 'center' ? 'selected' : '' ?>>Center</option>
                                    </select>
                                </div>

                                <div class="settings-field">
                                    <label>Summary Card Shadow</label>
                                    <select name="summary_shadow">
                                        <?php foreach (['none', 'soft', 'medium', 'strong'] as $shadow): ?>
                                            <option value="<?= $shadow ?>" <?= $theme['summary_shadow'] === $shadow ? 'selected' : '' ?>>
                                                <?= ucfirst($shadow) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="theme-colour-grid summary-colour-grid">
                                <?php foreach ($summaryColors as $key => $label): ?>
                                    <div class="settings-field">
                                        <label><?= settings_escape($label) ?></label>
                                        <div class="theme-colour-control">
                                            <input
                                                type="color"
                                                value="<?= settings_escape($theme[$key]) ?>"
                                                data-color
                                                data-live-color="<?= settings_escape($key) ?>"
                                            >
                                            <input
                                                name="<?= settings_escape($key) ?>"
                                                value="<?= settings_escape($theme[$key]) ?>"
                                                data-color-text
                                            >
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="theme-control-section">
                            <div class="theme-section-title">
                                <span><i class="bi bi-palette-fill"></i></span>
                                <div>
                                    <h3>Global and Content Colours</h3>
                                    <p>Change page, header, paragraph, card, input and status colours.</p>
                                </div>
                            </div>

                            <h4 class="theme-colour-subtitle">Global Colours</h4>
                            <div class="theme-colour-grid">
                                <?php foreach ($globalColors as $key => $label): ?>
                                    <div class="settings-field">
                                        <label><?= settings_escape($label) ?></label>
                                        <div class="theme-colour-control">
                                            <input type="color" value="<?= settings_escape($theme[$key]) ?>" data-color>
                                            <input name="<?= settings_escape($key) ?>" value="<?= settings_escape($theme[$key]) ?>" data-color-text>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <h4 class="theme-colour-subtitle">Content and Input Colours</h4>
                            <div class="theme-colour-grid">
                                <?php foreach ($contentColors as $key => $label): ?>
                                    <div class="settings-field">
                                        <label><?= settings_escape($label) ?></label>
                                        <div class="theme-colour-control">
                                            <input type="color" value="<?= settings_escape($theme[$key]) ?>" data-color>
                                            <input name="<?= settings_escape($key) ?>" value="<?= settings_escape($theme[$key]) ?>" data-color-text>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <h4 class="theme-colour-subtitle">Sidebar Colours</h4>
                            <div class="theme-colour-grid">
                                <?php foreach ($sidebarColors as $key => $label): ?>
                                    <div class="settings-field">
                                        <label><?= settings_escape($label) ?></label>
                                        <div class="theme-colour-control">
                                            <input type="color" value="<?= settings_escape($theme[$key]) ?>" data-color>
                                            <input name="<?= settings_escape($key) ?>" value="<?= settings_escape($theme[$key]) ?>" data-color-text>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="theme-control-section">
                            <div class="theme-section-title">
                                <span><i class="bi bi-toggles"></i></span>
                                <div>
                                    <h3>Interface Options</h3>
                                    <p>Enable or disable optional template features.</p>
                                </div>
                            </div>

                            <div class="theme-checkbox-grid">
                                <label class="settings-checkbox-row">
                                    <input type="checkbox" name="compact_mode" value="1" <?= !empty($theme['compact_mode']) ? 'checked' : '' ?>>
                                    <span>
                                        <strong>Compact spacing</strong>
                                        <small>Reduce general page padding.</small>
                                    </span>
                                </label>

                                <label class="settings-checkbox-row">
                                    <input type="checkbox" name="show_top_search" value="1" <?= !empty($theme['show_top_search']) ? 'checked' : '' ?>>
                                    <span>
                                        <strong>Show topbar search</strong>
                                        <small>Keep the global search field visible.</small>
                                    </span>
                                </label>

                                <label class="settings-checkbox-row">
                                    <input type="checkbox" name="show_quick_actions" value="1" <?= !empty($theme['show_quick_actions']) ? 'checked' : '' ?>>
                                    <span>
                                        <strong>Show quick actions</strong>
                                        <small>Display dashboard shortcut actions.</small>
                                    </span>
                                </label>
                            </div>
                        </section>
                    </div>

                    <aside class="theme-live-preview-wrap">
                        <div class="theme-live-preview business-card" id="themeLivePreview">
                            <div class="preview-app-shell">
                                <aside class="preview-sidebar">
                                    <div class="preview-brand-row">
                                        <span class="preview-brand-icon"><i class="bi bi-bank2"></i></span>
                                        <div><strong>Business</strong><small>ADMIN PANEL</small></div>
                                    </div>
                                    <div class="preview-menu-item active"><i class="bi bi-grid-fill"></i><span>Dashboard</span></div>
                                    <div class="preview-menu-item"><i class="bi bi-people"></i><span>Customers</span></div>
                                    <div class="preview-menu-item"><i class="bi bi-collection"></i><span>Schemes</span></div>
                                    <div class="preview-menu-item"><i class="bi bi-wallet2"></i><span>Collections</span></div>
                                    <div class="preview-menu-item"><i class="bi bi-bar-chart"></i><span>Reports</span></div>
                                </aside>

                                <div class="preview-workspace">
                                    <div class="preview-topbar">
                                        <span class="preview-menu-lines"><i class="bi bi-list"></i></span>
                                        <div><strong>Business Dashboard</strong><small>Business Management</small></div>
                                        <i class="preview-profile-dot"></i>
                                    </div>

                                    <div class="preview-page">
                                        <div class="preview-heading-row">
                                            <div class="preview-heading">
                                                <span class="preview-heading-icon"><i class="bi bi-grid"></i></span>
                                                <div>
                                                    <small>BUSINESS MANAGEMENT</small>
                                                    <h3>Dashboard Overview</h3>
                                                    <p>This preview follows the clean finance-dashboard layout.</p>
                                                </div>
                                            </div>
                                            <button type="button" class="preview-date-button"><i class="bi bi-calendar3"></i> Today</button>
                                        </div>

                                        <div class="preview-summary-grid">
                                            <?php for ($previewIndex = 1; $previewIndex <= 4; $previewIndex++): ?>
                                                <article class="preview-summary-card">
                                                    <span class="preview-summary-icon">
                                                        <i class="bi <?= $previewIndex === 1 ? 'bi-people' : ($previewIndex === 2 ? 'bi-wallet2' : ($previewIndex === 3 ? 'bi-receipt' : 'bi-currency-rupee')) ?>"></i>
                                                    </span>
                                                    <div>
                                                        <span class="preview-summary-label">Summary Label</span>
                                                        <strong class="preview-summary-value"><?= number_format($previewIndex * 1250) ?></strong>
                                                        <small class="preview-summary-small">Supporting text</small>
                                                    </div>
                                                </article>
                                            <?php endfor; ?>
                                        </div>

                                        <article class="preview-content-card">
                                            <header>
                                                <div>
                                                    <h4><i class="bi bi-graph-up-arrow"></i> Collection Overview</h4>
                                                    <p>Card header paragraph and secondary information.</p>
                                                </div>
                                                <button type="button">View All</button>
                                            </header>

                                            <div class="preview-content-body">
                                                <div class="preview-chart-grid">
                                                    <span style="height:28%"></span><span style="height:48%"></span><span style="height:35%"></span><span style="height:72%"></span><span style="height:58%"></span><span style="height:84%"></span><span style="height:64%"></span>
                                                </div>
                                                <label>Example Input</label>
                                                <input value="Theme-controlled input style" readonly>
                                            </div>
                                        </article>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="theme-preview-note">
                            <i class="bi bi-info-circle-fill"></i>
                            Preview uses the same clean dashboard style as the reference while keeping all theme controls dynamic.
                        </div>
                    </aside>
                </div>

                <div class="settings-form-actions">
                    <button class="settings-btn primary" type="submit">
                        <i class="bi bi-palette-fill"></i>
                        Save Complete Theme
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="settings-info-box">
                <strong>Select a target</strong>
                Choose a branch or role, then click Load Theme.
            </div>
        <?php endif; ?>
    </main>

    <style>
        .advanced-theme-page {
            --finance-page: #f3f7fb;
            --finance-card: #ffffff;
            --finance-navy: #071628;
            --finance-heading: #0d2948;
            --finance-text: #536f8e;
            --finance-muted: #7d92a8;
            --finance-line: #cfdce9;
            --finance-soft-line: #e3ebf2;
            --finance-blue: #087cf0;
            --finance-cyan: #08a8cf;
            --finance-green: #07b668;
            --finance-orange: #f49b1b;
            --finance-red: #ff4b3f;
            --finance-violet: #6658b8;
            margin: -2px calc(var(--page-padding, 26px) * -1) calc(var(--page-padding, 26px) * -1);
            padding: 24px var(--page-padding, 26px) 34px;
            background: var(--finance-page);
        }

        .finance-theme-page-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 14px;
        }

        .finance-theme-title-group {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            min-width: 0;
        }

        .finance-theme-title-icon {
            flex: 0 0 40px;
            width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            color: #fff;
            background: #0799bf;
            border-radius: 4px;
            font-size: 17px;
        }

        .finance-theme-kicker {
            display: block;
            margin: 1px 0 3px;
            color: #53708c;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .02em;
        }

        .finance-theme-title-group h1 {
            margin: 0;
            color: var(--finance-heading);
            font-size: 23px;
            line-height: 1.2;
            font-weight: 800;
            letter-spacing: -.02em;
        }

        .finance-theme-title-group p {
            margin: 5px 0 0;
            max-width: 760px;
            color: #5d7895;
            font-size: 12px;
            line-height: 1.55;
        }

        .finance-theme-head-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 7px;
            flex-wrap: wrap;
        }

        .finance-theme-date {
            min-height: 34px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 11px;
            color: #fff;
            background: var(--finance-cyan);
            border-radius: 3px;
            font-size: 10px;
            font-weight: 750;
            white-space: nowrap;
        }

        .advanced-theme-page .settings-btn {
            min-height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 11px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: 750;
            box-shadow: none;
        }

        .advanced-theme-page .settings-btn.primary {
            color: #fff;
            background: var(--finance-blue);
            border-color: var(--finance-blue);
        }

        .advanced-theme-page .finance-secondary-btn {
            color: #264966;
            background: #fff;
            border: 1px solid var(--finance-line);
        }

        .advanced-theme-page .settings-alert {
            border-radius: 3px;
            box-shadow: none;
        }

        .advanced-theme-page .settings-card {
            margin-bottom: 14px;
            overflow: visible;
            background: #fff;
            border: 1px solid var(--finance-line);
            border-radius: 0;
            box-shadow: none;
        }

        .advanced-theme-page .settings-card-head,
        .advanced-theme-page .finance-card-head {
            min-height: 58px;
            padding: 11px 13px;
            background: #fff;
            border-bottom: 1px solid var(--finance-line);
        }

        .advanced-theme-page .settings-card-head h2 {
            margin: 0;
            color: var(--finance-heading);
            font-size: 13px;
            font-weight: 800;
        }

        .advanced-theme-page .settings-card-head p {
            margin: 3px 0 0;
            color: #6f879f;
            font-size: 9px;
            line-height: 1.4;
        }

        .advanced-theme-page .settings-form-section {
            padding: 14px;
            background: #fff;
        }

        .advanced-theme-page .settings-field label {
            margin-bottom: 6px;
            color: #36546e;
            font-size: 9px;
            font-weight: 750;
        }

        .advanced-theme-page .settings-field input,
        .advanced-theme-page .settings-field select,
        .advanced-theme-page .settings-field textarea {
            min-height: 40px;
            color: #173b58;
            background: #fff;
            border: 1px solid #cfdbe7;
            border-radius: 3px;
            box-shadow: none;
            font-size: 9px;
        }

        .advanced-theme-page .settings-field input:focus,
        .advanced-theme-page .settings-field select:focus,
        .advanced-theme-page .settings-field textarea:focus {
            border-color: #0b8ce3;
            box-shadow: 0 0 0 2px rgba(8,124,240,.07);
        }

        .advanced-theme-form {
            margin-top: 14px;
        }

        .sticky-theme-save {
            position: sticky;
            top: var(--topbar-height);
            z-index: 20;
            background: #fff;
        }

        .finance-save-head .settings-btn.primary {
            background: var(--finance-green);
            border-color: var(--finance-green);
        }

        .theme-editor-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(340px, 430px);
            align-items: start;
            gap: 14px;
            padding: 14px;
            background: #f6f9fc;
        }

        .theme-editor-controls {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .theme-control-section {
            padding: 14px;
            background: #fff;
            border: 1px solid var(--finance-line);
            border-radius: 0;
            box-shadow: none;
        }

        .theme-section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--finance-soft-line);
        }

        .theme-section-title > span {
            flex: 0 0 32px;
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            color: var(--finance-cyan);
            background: #e8f7fb;
            border-radius: 3px;
            font-size: 13px;
        }

        .theme-section-title h3 {
            margin: 0;
            color: var(--finance-heading);
            font-size: 11px;
            font-weight: 800;
        }

        .theme-section-title p {
            margin: 3px 0 0;
            color: #71889e;
            font-size: 8px;
            line-height: 1.45;
        }

        .theme-colour-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .summary-colour-grid { margin-top: 13px; }

        .theme-colour-control {
            display: flex;
            gap: 6px;
        }

        .theme-colour-control input[type="color"] {
            flex: 0 0 40px;
            width: 40px;
            min-height: 40px;
            padding: 3px;
            cursor: pointer;
        }

        .theme-colour-control input[type="text"],
        .theme-colour-control input:not([type]) {
            min-width: 0;
            flex: 1;
        }

        .theme-colour-subtitle {
            margin: 16px 0 9px;
            color: #294b66;
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .02em;
        }

        .theme-colour-subtitle:first-of-type { margin-top: 0; }

        .theme-checkbox-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .settings-checkbox-row {
            min-height: 70px;
            display: flex;
            align-items: flex-start;
            gap: 9px;
            padding: 10px;
            color: #294b66;
            background: #f8fafc;
            border: 1px solid #d7e2eb;
            border-radius: 3px;
            cursor: pointer;
        }

        .settings-checkbox-row input { margin-top: 2px; }
        .settings-checkbox-row span { display: flex; flex-direction: column; }
        .settings-checkbox-row strong { color: #294b66; font-size: 9px; }
        .settings-checkbox-row small { margin-top: 4px; color: #7d91a5; line-height: 1.4; font-size: 8px; }

        .theme-live-preview-wrap {
            position: sticky;
            top: calc(var(--topbar-height) + 72px);
        }

        .theme-live-preview {
            overflow: hidden;
            background: #edf3f8;
            border: 1px solid #c7d6e4;
            border-radius: 0;
            box-shadow: none;
        }

        .preview-app-shell {
            display: grid;
            grid-template-columns: 92px minmax(0, 1fr);
            min-height: 500px;
            background: #eef4f8;
        }

        .preview-sidebar {
            padding: 10px 7px;
            color: #fff;
            background: #071628;
            border-right: 1px solid rgba(255,255,255,.07);
        }

        .preview-brand-row {
            display: flex;
            align-items: center;
            gap: 6px;
            min-height: 38px;
            padding: 0 3px 8px;
            border-bottom: 1px solid rgba(255,255,255,.12);
            margin-bottom: 8px;
        }

        .preview-brand-icon {
            flex: 0 0 24px;
            width: 24px;
            height: 24px;
            display: grid;
            place-items: center;
            background: #087cf0;
            border-radius: 50%;
            font-size: 9px;
        }

        .preview-brand-row strong,
        .preview-brand-row small { display: block; }
        .preview-brand-row strong { font-size: 7px; }
        .preview-brand-row small { margin-top: 1px; color: #a9b9c9; font-size: 4px; }

        .preview-menu-item {
            min-height: 27px;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 4px;
            padding: 5px 7px;
            color: #e2ebf4;
            border-radius: 5px;
            font-size: 6px;
        }

        .preview-menu-item.active { color: #fff; background: #087cf0; }
        .preview-menu-item i { font-size: 7px; }

        .preview-workspace { min-width: 0; }

        .preview-topbar {
            height: 42px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 10px;
            background: #fff;
            border-bottom: 1px solid #d2dde7;
        }

        .preview-menu-lines {
            display: grid;
            place-items: center;
            width: 22px;
            height: 22px;
            color: #173b58;
            font-size: 11px;
        }

        .preview-topbar > div strong,
        .preview-topbar > div small { display: block; }
        .preview-topbar > div strong { color: #0d2948; font-size: 7px; }
        .preview-topbar > div small { margin-top: 1px; color: #7890a5; font-size: 4px; text-transform: uppercase; }

        .preview-profile-dot {
            width: 22px;
            height: 22px;
            margin-left: auto;
            background: #edf2f6;
            border-radius: 50%;
        }

        .preview-page { padding: 10px; }

        .preview-heading-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
        }

        .preview-heading {
            display: flex;
            align-items: flex-start;
            gap: 7px;
            min-width: 0;
        }

        .preview-heading-icon {
            flex: 0 0 26px;
            width: 26px;
            height: 26px;
            display: grid;
            place-items: center;
            color: #fff;
            background: #0799bf;
            border-radius: 3px;
            font-size: 9px;
        }

        .preview-heading small { color: #55718c; font-size: 4px; font-weight: 800; }
        .preview-heading h3 { margin: 1px 0 0; color: #0d2948; font-size: 10px; }
        .preview-heading p { margin: 2px 0 0; color: #6f879f; font-size: 4px; }

        .preview-date-button {
            min-height: 23px;
            padding: 5px 7px;
            color: #fff;
            background: #08a8cf;
            border: 0;
            border-radius: 2px;
            font-size: 4px;
        }

        .preview-summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 7px;
            margin-top: 10px;
        }

        .preview-summary-card {
            min-height: var(--preview-summary-height, 72px);
            display: flex;
            flex-direction: var(--preview-summary-direction, row);
            align-items: center;
            justify-content: var(--preview-summary-justify, flex-start);
            gap: 7px;
            padding: var(--preview-summary-padding-y, 9px) var(--preview-summary-padding-x, 9px);
            color: var(--preview-summary-value, #0d2948);
            background: var(--preview-summary-bg, #fff);
            border: 1px solid var(--preview-summary-border, #cfdce9);
            border-left: 3px solid var(--finance-cyan);
            border-radius: min(var(--preview-summary-radius, 0px), 4px);
            text-align: var(--preview-summary-text-align, left);
            box-shadow: none;
        }

        .preview-summary-card:nth-child(2) { border-left-color: var(--finance-blue); }
        .preview-summary-card:nth-child(3) { border-left-color: var(--finance-green); }
        .preview-summary-card:nth-child(4) { border-left-color: var(--finance-red); }

        .preview-summary-icon {
            flex: 0 0 var(--preview-summary-icon-box, 28px);
            width: var(--preview-summary-icon-box, 28px);
            height: var(--preview-summary-icon-box, 28px);
            display: grid;
            place-items: center;
            color: var(--finance-cyan);
            background: #e8f7fb;
            border-radius: 3px;
            font-size: var(--preview-summary-icon-size, 10px);
        }

        .preview-summary-card:nth-child(2) .preview-summary-icon { color: var(--finance-blue); background: #eaf5ff; }
        .preview-summary-card:nth-child(3) .preview-summary-icon { color: var(--finance-green); background: #e9f8f1; }
        .preview-summary-card:nth-child(4) .preview-summary-icon { color: var(--finance-red); background: #ffedeb; }

        .preview-summary-card > div {
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: var(--preview-summary-content-align, flex-start);
        }

        .preview-summary-label { color: var(--preview-summary-label, #58728b); font-size: var(--preview-summary-label-size, 5px); font-weight: 800; }
        .preview-summary-value { margin-top: 3px; color: var(--preview-summary-value, #0d2948); font-size: var(--preview-summary-value-size, 10px); }
        .preview-summary-small { margin-top: 3px; color: var(--preview-summary-small, #8295a7); font-size: var(--preview-summary-small-size, 4px); }

        .preview-content-card {
            margin-top: 9px;
            overflow: hidden;
            background: var(--content-card-bg);
            border: 1px solid #cfdce9;
            border-radius: 0;
        }

        .preview-content-card header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 9px;
            background: #fff;
            border-bottom: 1px solid #cfdce9;
        }

        .preview-content-card h4 { margin: 0; color: #0d2948; font-size: 6px; }
        .preview-content-card h4 i { color: #08a8cf; }
        .preview-content-card header p { margin: 2px 0 0; color: #7a90a4; font-size: 4px; }
        .preview-content-card button { padding: 4px 6px; color: #fff; background: var(--finance-blue); border: 0; border-radius: 2px; font-size: 4px; }

        .preview-content-body {
            padding: 9px;
            background: #fff;
        }

        .preview-chart-grid {
            height: 90px;
            display: flex;
            align-items: flex-end;
            gap: 5px;
            margin-bottom: 9px;
            padding: 7px 7px 0;
            background: linear-gradient(to top, #edf3f7 1px, transparent 1px);
            background-size: 100% 22px;
            border-left: 1px solid #d2dce6;
            border-bottom: 1px solid #d2dce6;
        }

        .preview-chart-grid span {
            flex: 1;
            min-width: 5px;
            background: color-mix(in srgb, var(--finance-blue) 24%, white);
            border-top: 2px solid var(--finance-blue);
        }

        .preview-content-body label { display: block; margin-bottom: 4px; color: #607a92; font-size: 4px; }
        .preview-content-body input { width: 100%; height: 24px; padding: 4px 6px; color: var(--input-text); background: var(--input-bg); border: 1px solid var(--input-border); border-radius: min(var(--input-radius), 4px); font-size: 5px; }

        .theme-preview-note {
            display: flex;
            align-items: flex-start;
            gap: 7px;
            margin-top: 8px;
            padding: 9px 10px;
            color: #5f7890;
            background: #eaf6fb;
            border: 1px solid #cbe5ef;
            border-radius: 3px;
            line-height: 1.45;
            font-size: 7px;
        }

        .theme-preview-note i { color: #0799bf; }

        .advanced-theme-page .settings-form-actions {
            padding: 12px 14px;
            background: #fff;
            border-top: 1px solid var(--finance-line);
        }

        .advanced-theme-page .settings-form-actions .settings-btn.primary {
            background: var(--finance-green);
            border-color: var(--finance-green);
        }

        @media (max-width: 1180px) {
            .theme-editor-layout { grid-template-columns: 1fr; }
            .theme-live-preview-wrap { position: static; }
            .theme-live-preview { max-width: 760px; margin: 0 auto; }
        }

        @media (max-width: 780px) {
            .finance-theme-page-head { flex-direction: column; }
            .finance-theme-head-actions { width: 100%; justify-content: flex-start; }
            .theme-colour-grid,
            .theme-checkbox-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 560px) {
            .advanced-theme-page { margin: 0; padding: 15px; }
            .theme-colour-grid,
            .theme-checkbox-grid,
            .preview-summary-grid { grid-template-columns: 1fr; }
            .sticky-theme-save { position: static; }
            .preview-app-shell { grid-template-columns: 70px minmax(0, 1fr); }
            .preview-menu-item span { display: none; }
            .preview-brand-row div { display: none; }
            .preview-brand-row { justify-content: center; }
        }
    </style>

    <script>
        (function () {
            var form = document.getElementById('advancedThemeForm');
            var preview = document.getElementById('themeLivePreview');

            document.querySelectorAll('[data-color]').forEach(function (picker) {
                var container = picker.parentElement;
                var text = container.querySelector('[data-color-text]');

                if (!text) {
                    return;
                }

                picker.addEventListener('input', function () {
                    text.value = picker.value.toUpperCase();
                    updatePreview();
                });

                text.addEventListener('input', function () {
                    if (/^#[0-9A-Fa-f]{6}$/.test(text.value)) {
                        picker.value = text.value;
                        updatePreview();
                    }
                });
            });

            function value(name, fallback) {
                if (!form) {
                    return fallback;
                }

                var control = form.elements[name];
                return control ? control.value : fallback;
            }

            function pixel(name, fallback) {
                var number = parseInt(value(name, fallback), 10);
                return (isNaN(number) ? fallback : number) + 'px';
            }

            function updatePreview() {
                if (!preview) {
                    return;
                }

                preview.style.setProperty('--preview-summary-height', pixel('summary_card_height', 92));
                preview.style.setProperty('--preview-summary-padding-x', pixel('summary_card_padding_x', 11));
                preview.style.setProperty('--preview-summary-padding-y', pixel('summary_card_padding_y', 11));
                preview.style.setProperty('--preview-summary-radius', pixel('summary_card_radius', 12));
                preview.style.setProperty('--preview-summary-icon-box', pixel('summary_icon_box_size', 36));
                preview.style.setProperty('--preview-summary-icon-size', pixel('summary_icon_size', 14));
                preview.style.setProperty('--preview-summary-label-size', pixel('summary_label_size', 7));
                preview.style.setProperty('--preview-summary-value-size', pixel('summary_value_size', 16));
                preview.style.setProperty('--preview-summary-small-size', pixel('summary_subtext_size', 6));
                preview.style.setProperty('--preview-summary-bg', value('summary_card_bg', '#FFFFFF'));
                preview.style.setProperty('--preview-summary-border', value('summary_card_border', '#DDE5F0'));
                preview.style.setProperty('--preview-summary-label', value('summary_label_color', '#667085'));
                preview.style.setProperty('--preview-summary-value', value('summary_value_color', '#14213D'));
                preview.style.setProperty('--preview-summary-small', value('summary_subtext_color', '#98A2B3'));

                var layout = value('summary_layout', 'horizontal');
                var alignment = value('summary_alignment', 'left');

                preview.style.setProperty('--preview-summary-direction', layout === 'vertical' ? 'column' : 'row');
                preview.style.setProperty('--preview-summary-justify', alignment === 'center' ? 'center' : 'flex-start');
                preview.style.setProperty('--preview-summary-text-align', alignment === 'center' ? 'center' : 'left');
                preview.style.setProperty('--preview-summary-content-align', alignment === 'center' ? 'center' : 'flex-start');
            }

            if (form) {
                form.addEventListener('input', updatePreview);
                form.addEventListener('change', updatePreview);
            }

            var scope = document.getElementById('themeScope');
            var target = document.getElementById('themeTarget');

            if (scope && target) {
                scope.addEventListener('change', function () {
                    target.innerHTML = '<option value="0">Select target after loading</option>';
                });
            }

            updatePreview();
        })();
    </script>

    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
