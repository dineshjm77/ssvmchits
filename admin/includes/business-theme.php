<?php
if (!function_exists('business_theme_color')) {
    function business_theme_color($value, $fallback)
    {
        $value = trim((string)$value);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtoupper($value) : $fallback;
    }
}

if (!function_exists('business_theme_number')) {
    function business_theme_number($value, $fallback, $minimum, $maximum)
    {
        $number = is_numeric($value) ? (int)$value : (int)$fallback;
        return max($minimum, min($maximum, $number));
    }
}

if (!function_exists('business_theme_font')) {
    function business_theme_font($value)
    {
        $font = preg_replace('/[^a-zA-Z0-9 ,\-]/', '', (string)$value);
        return $font !== '' ? $font : 'Inter';
    }
}

if (!function_exists('business_theme_defaults')) {
    function business_theme_defaults(): array
    {
        return [
            'theme_name' => 'Chits Blue',
            'font_family' => 'Inter',
            'base_font_size' => 14,
            'page_heading_size' => 24,
            'section_heading_size' => 14,
            'paragraph_size' => 11,
            'label_size' => 10,
            'table_text_size' => 10,
            'button_text_size' => 10,
            'topbar_text_size' => 14,
            'sidebar_text_size' => 12,
            'sidebar_submenu_text_size' => 10,
            'sidebar_caption_size' => 9,
            'sidebar_brand_text_size' => 15,
            'sidebar_profile_text_size' => 11,
            'sidebar_icon_size' => 15,
            'sidebar_item_height' => 43,
            'sidebar_item_gap' => 4,
            'sidebar_menu_padding_x' => 12,

            'sidebar_width' => 250,
            'topbar_height' => 74,
            'page_padding' => 24,
            'section_gap' => 17,
            'content_card_header_padding_x' => 17,
            'content_card_header_padding_y' => 14,
            'content_card_body_padding_x' => 17,
            'content_card_body_padding_y' => 16,

            'summary_card_columns' => 4,
            'summary_card_height' => 112,
            'summary_card_min_width' => 180,
            'summary_card_padding_x' => 16,
            'summary_card_padding_y' => 16,
            'summary_card_gap' => 15,
            'summary_card_radius' => 12,
            'summary_label_size' => 10,
            'summary_value_size' => 22,
            'summary_subtext_size' => 9,
            'summary_icon_box_size' => 45,
            'summary_icon_size' => 18,
            'summary_layout' => 'horizontal',
            'summary_alignment' => 'left',
            'summary_shadow' => 'soft',

            'sidebar_bg' => '#06366D',
            'sidebar_bg_2' => '#07508F',
            'sidebar_text' => '#D7E7FB',
            'sidebar_active' => '#1677FF',
            'sidebar_active_text' => '#FFFFFF',
            'topbar_bg' => '#FFFFFF',
            'page_bg' => '#F4F7FB',
            'card_bg' => '#FFFFFF',
            'content_card_bg' => '#FFFFFF',
            'content_card_header_bg' => '#FFFFFF',
            'content_card_body_bg' => '#FFFFFF',
            'heading_color' => '#14213D',
            'text_color' => '#1F2A44',
            'secondary_text' => '#667085',
            'muted_text' => '#98A2B3',
            'primary_color' => '#1677FF',
            'success_color' => '#12B76A',
            'danger_color' => '#F04438',
            'warning_color' => '#F79009',
            'border_color' => '#DDE5F0',
            'input_bg' => '#FFFFFF',
            'input_text' => '#1F2A44',
            'input_border' => '#D5DEEB',
            'input_focus' => '#1677FF',

            'summary_card_bg' => '#FFFFFF',
            'summary_card_border' => '#DDE5F0',
            'summary_label_color' => '#667085',
            'summary_value_color' => '#14213D',
            'summary_subtext_color' => '#98A2B3',

            'input_radius' => 8,
            'card_radius' => 12,
            'button_radius' => 8,
            'card_shadow' => 'soft',
            'sidebar_style' => 'gradient',
            'compact_mode' => 0,
            'show_top_search' => 1,
            'show_quick_actions' => 1,
        ];
    }
}

if (!function_exists('business_theme_merge_known')) {
    function business_theme_merge_known(array $theme, array $source): array
    {
        foreach ($theme as $key => $default) {
            if (array_key_exists($key, $source) && $source[$key] !== null) {
                $theme[$key] = $source[$key];
            }
        }
        return $theme;
    }
}

if (!function_exists('business_theme_load')) {
    function business_theme_load(PDO $pdo, $businessId = null, $branchId = null, $roleId = null): array
    {
        $theme = business_theme_defaults();
        $businessId = (int)$businessId;
        $branchId = (int)$branchId;
        $roleId = $roleId !== null ? (int)$roleId : (int)($_SESSION['business_role_id'] ?? 0);

        if ($businessId <= 0) {
            return $theme;
        }

        try {
            $statement = $pdo->prepare('SELECT * FROM tbl_ui_theme_settings WHERE business_id = ? AND branch_id IS NULL ORDER BY id DESC LIMIT 1');
            $statement->execute([$businessId]);
            if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                $theme = business_theme_merge_known($theme, $row);
            }

            if ($branchId > 0) {
                $statement = $pdo->prepare('SELECT * FROM tbl_ui_theme_settings WHERE business_id = ? AND branch_id = ? ORDER BY id DESC LIMIT 1');
                $statement->execute([$businessId, $branchId]);
                if ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                    $theme = business_theme_merge_known($theme, $row);
                }
            }

            if ($roleId > 0) {
                $statement = $pdo->prepare('SELECT settings_json FROM tbl_ui_role_themes WHERE business_id = ? AND role_id = ? AND is_enabled = 1 ORDER BY id DESC LIMIT 1');
                $statement->execute([$businessId, $roleId]);
                $json = $statement->fetchColumn();

                if ($json) {
                    $decoded = json_decode((string)$json, true);
                    if (is_array($decoded)) {
                        $theme = business_theme_merge_known($theme, $decoded);
                    }
                }
            }
        } catch (Throwable $exception) {
            // The default theme remains usable before optional theme tables are imported.
        }

        $defaults = business_theme_defaults();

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

        foreach ($colorKeys as $key) {
            $theme[$key] = business_theme_color($theme[$key], $defaults[$key]);
        }

        $numberRules = [
            'base_font_size' => [14, 10, 20],
            'page_heading_size' => [24, 14, 40],
            'section_heading_size' => [14, 9, 30],
            'paragraph_size' => [11, 7, 22],
            'label_size' => [10, 7, 18],
            'table_text_size' => [10, 7, 18],
            'button_text_size' => [10, 7, 18],
            'topbar_text_size' => [14, 9, 24],
            'sidebar_text_size' => [12, 8, 22],
            'sidebar_submenu_text_size' => [10, 8, 20],
            'sidebar_caption_size' => [9, 7, 16],
            'sidebar_brand_text_size' => [15, 10, 24],
            'sidebar_profile_text_size' => [11, 8, 20],
            'sidebar_icon_size' => [15, 10, 28],
            'sidebar_item_height' => [43, 34, 68],
            'sidebar_item_gap' => [4, 0, 16],
            'sidebar_menu_padding_x' => [12, 4, 28],
            'sidebar_width' => [250, 210, 340],
            'topbar_height' => [74, 58, 110],
            'page_padding' => [24, 8, 50],
            'section_gap' => [17, 6, 40],
            'content_card_header_padding_x' => [17, 0, 50],
            'content_card_header_padding_y' => [14, 0, 50],
            'content_card_body_padding_x' => [17, 0, 50],
            'content_card_body_padding_y' => [16, 0, 50],
            'summary_card_columns' => [4, 1, 6],
            'summary_card_height' => [112, 70, 240],
            'summary_card_min_width' => [180, 120, 500],
            'summary_card_padding_x' => [16, 4, 50],
            'summary_card_padding_y' => [16, 4, 50],
            'summary_card_gap' => [15, 4, 40],
            'summary_card_radius' => [12, 0, 35],
            'summary_label_size' => [10, 7, 20],
            'summary_value_size' => [22, 12, 48],
            'summary_subtext_size' => [9, 6, 18],
            'summary_icon_box_size' => [45, 28, 90],
            'summary_icon_size' => [18, 10, 42],
            'input_radius' => [8, 0, 30],
            'card_radius' => [12, 0, 35],
            'button_radius' => [8, 0, 30],
        ];

        foreach ($numberRules as $key => $rule) {
            $theme[$key] = business_theme_number($theme[$key], $rule[0], $rule[1], $rule[2]);
        }

        $theme['font_family'] = business_theme_font($theme['font_family']);
        $theme['summary_layout'] = in_array($theme['summary_layout'], ['horizontal', 'vertical'], true)
            ? $theme['summary_layout']
            : 'horizontal';
        $theme['summary_alignment'] = in_array($theme['summary_alignment'], ['left', 'center'], true)
            ? $theme['summary_alignment']
            : 'left';
        $theme['card_shadow'] = in_array($theme['card_shadow'], ['none', 'soft', 'medium', 'strong'], true)
            ? $theme['card_shadow']
            : 'soft';
        $theme['summary_shadow'] = in_array($theme['summary_shadow'], ['none', 'soft', 'medium', 'strong'], true)
            ? $theme['summary_shadow']
            : 'soft';
        $theme['sidebar_style'] = in_array($theme['sidebar_style'], ['gradient', 'solid'], true)
            ? $theme['sidebar_style']
            : 'gradient';

        foreach (['compact_mode', 'show_top_search', 'show_quick_actions'] as $key) {
            $theme[$key] = !empty($theme[$key]) ? 1 : 0;
        }

        return $theme;
    }
}

if (!function_exists('business_theme_shadow')) {
    function business_theme_shadow($style)
    {
        switch ((string)$style) {
            case 'none':
                return 'none';
            case 'medium':
                return '0 12px 30px rgba(16, 33, 61, .10)';
            case 'strong':
                return '0 18px 45px rgba(16, 33, 61, .16)';
            case 'soft':
            default:
                return '0 7px 24px rgba(16, 33, 61, .07)';
        }
    }
}
