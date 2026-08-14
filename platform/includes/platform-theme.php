<?php
/* Global Super Admin theme loader. Requires $pdo. PHP 7.2 compatible. */
if (!isset($pdo) || !($pdo instanceof PDO)) {
    die('Database connection is required before loading the platform theme.');
}

if (!function_exists('platform_theme_escape')) {
    function platform_theme_escape($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('platform_theme_color')) {
    function platform_theme_color($value, $fallback)
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', (string)$value) ? strtoupper($value) : $fallback;
    }
}

if (!function_exists('platform_theme_int')) {
    function platform_theme_int($value, $min, $max, $fallback)
    {
        $value = (int)$value;
        return ($value >= $min && $value <= $max) ? $value : $fallback;
    }
}

if (!function_exists('platform_theme_font_stack')) {
    function platform_theme_font_stack($font)
    {
        $fonts = array(
            'Inter' => "'Inter', Arial, sans-serif",
            'Poppins' => "'Poppins', Arial, sans-serif",
            'Roboto' => "'Roboto', Arial, sans-serif",
            'Open Sans' => "'Open Sans', Arial, sans-serif",
            'Lato' => "'Lato', Arial, sans-serif",
            'Nunito' => "'Nunito', Arial, sans-serif",
            'Montserrat' => "'Montserrat', Arial, sans-serif"
        );
        return isset($fonts[$font]) ? $fonts[$font] : $fonts['Inter'];
    }
}

if (!function_exists('platform_theme_google_font')) {
    function platform_theme_google_font($font)
    {
        $fonts = array(
            'Inter' => 'Inter:wght@400;500;600;700;800',
            'Poppins' => 'Poppins:wght@400;500;600;700;800',
            'Roboto' => 'Roboto:wght@400;500;600;700;900',
            'Open Sans' => 'Open+Sans:wght@400;500;600;700;800',
            'Lato' => 'Lato:wght@400;700;900',
            'Nunito' => 'Nunito:wght@400;500;600;700;800',
            'Montserrat' => 'Montserrat:wght@400;500;600;700;800'
        );
        return isset($fonts[$font]) ? $fonts[$font] : $fonts['Inter'];
    }
}

if (!function_exists('platform_theme_shadow')) {
    function platform_theme_shadow($value)
    {
        $values = array(
            'none' => 'none',
            'soft' => '0 8px 26px rgba(16, 33, 61, .08)',
            'medium' => '0 12px 34px rgba(16, 33, 61, .13)',
            'strong' => '0 17px 44px rgba(16, 33, 61, .19)'
        );
        return isset($values[$value]) ? $values[$value] : $values['soft'];
    }
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS platform_settings (
        id TINYINT UNSIGNED NOT NULL DEFAULT 1,
        platform_name VARCHAR(150) NOT NULL DEFAULT 'Sriramajayam',
        short_name VARCHAR(50) NOT NULL DEFAULT 'SSVM',
        support_email VARCHAR(150) DEFAULT NULL,
        support_phone VARCHAR(30) DEFAULT NULL,
        office_address TEXT DEFAULT NULL,
        logo VARCHAR(255) DEFAULT NULL,
        favicon VARCHAR(255) DEFAULT NULL,
        currency_code VARCHAR(10) NOT NULL DEFAULT 'INR',
        currency_symbol VARCHAR(10) NOT NULL DEFAULT '₹',
        timezone VARCHAR(100) NOT NULL DEFAULT 'Asia/Kolkata',
        date_format VARCHAR(30) NOT NULL DEFAULT 'd-m-Y',
        default_subscription_plan VARCHAR(50) NOT NULL DEFAULT 'Standard',
        default_max_branch INT NOT NULL DEFAULT 1,
        default_max_users INT NOT NULL DEFAULT 5,
        default_max_customers INT NOT NULL DEFAULT 1000,
        default_max_schemes INT NOT NULL DEFAULT 100,
        allow_business_registration TINYINT(1) NOT NULL DEFAULT 0,
        maintenance_mode TINYINT(1) NOT NULL DEFAULT 0,
        session_timeout_minutes INT NOT NULL DEFAULT 120,
        login_footer_text VARCHAR(255) DEFAULT '© Sriramajayam. All Rights Reserved.',
        updated_by BIGINT DEFAULT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS platform_theme_settings (
        id TINYINT UNSIGNED NOT NULL DEFAULT 1,
        theme_name VARCHAR(100) NOT NULL DEFAULT 'Sriramajayam Blue',
        font_family VARCHAR(50) NOT NULL DEFAULT 'Inter',
        base_font_size TINYINT UNSIGNED NOT NULL DEFAULT 13,
        heading_font_size TINYINT UNSIGNED NOT NULL DEFAULT 21,
        sidebar_font_size TINYINT UNSIGNED NOT NULL DEFAULT 12,
        topbar_font_size TINYINT UNSIGNED NOT NULL DEFAULT 13,
        input_font_size TINYINT UNSIGNED NOT NULL DEFAULT 12,
        table_font_size TINYINT UNSIGNED NOT NULL DEFAULT 11,
        button_font_size TINYINT UNSIGNED NOT NULL DEFAULT 11,
        sidebar_width SMALLINT UNSIGNED NOT NULL DEFAULT 252,
        topbar_height SMALLINT UNSIGNED NOT NULL DEFAULT 72,
        page_padding SMALLINT UNSIGNED NOT NULL DEFAULT 26,
        card_padding SMALLINT UNSIGNED NOT NULL DEFAULT 18,
        sidebar_bg VARCHAR(20) NOT NULL DEFAULT '#031B42',
        sidebar_bg_2 VARCHAR(20) NOT NULL DEFAULT '#074E91',
        sidebar_text VARCHAR(20) NOT NULL DEFAULT '#DCE8F7',
        sidebar_active VARCHAR(20) NOT NULL DEFAULT '#1769F6',
        sidebar_active_text VARCHAR(20) NOT NULL DEFAULT '#FFFFFF',
        topbar_bg VARCHAR(20) NOT NULL DEFAULT '#FFFFFF',
        page_bg VARCHAR(20) NOT NULL DEFAULT '#F4F7FB',
        card_bg VARCHAR(20) NOT NULL DEFAULT '#FFFFFF',
        heading_color VARCHAR(20) NOT NULL DEFAULT '#10213D',
        text_color VARCHAR(20) NOT NULL DEFAULT '#344054',
        secondary_text VARCHAR(20) NOT NULL DEFAULT '#667085',
        muted_text VARCHAR(20) NOT NULL DEFAULT '#98A2B3',
        primary_color VARCHAR(20) NOT NULL DEFAULT '#1769F6',
        secondary_color VARCHAR(20) NOT NULL DEFAULT '#7A4DF5',
        success_color VARCHAR(20) NOT NULL DEFAULT '#12B76A',
        danger_color VARCHAR(20) NOT NULL DEFAULT '#F04438',
        warning_color VARCHAR(20) NOT NULL DEFAULT '#F79009',
        border_color VARCHAR(20) NOT NULL DEFAULT '#E5EAF2',
        input_bg VARCHAR(20) NOT NULL DEFAULT '#FFFFFF',
        input_text VARCHAR(20) NOT NULL DEFAULT '#26364F',
        input_border VARCHAR(20) NOT NULL DEFAULT '#DFE6EF',
        input_focus VARCHAR(20) NOT NULL DEFAULT '#1769F6',
        input_radius TINYINT UNSIGNED NOT NULL DEFAULT 8,
        card_radius TINYINT UNSIGNED NOT NULL DEFAULT 14,
        button_radius TINYINT UNSIGNED NOT NULL DEFAULT 8,
        card_shadow VARCHAR(20) NOT NULL DEFAULT 'soft',
        compact_mode TINYINT(1) NOT NULL DEFAULT 0,
        show_top_search TINYINT(1) NOT NULL DEFAULT 1,
        show_quick_actions TINYINT(1) NOT NULL DEFAULT 1,
        updated_by BIGINT DEFAULT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("INSERT INTO platform_settings (id) VALUES (1) ON DUPLICATE KEY UPDATE id=id");
    $pdo->exec("INSERT INTO platform_theme_settings (id) VALUES (1) ON DUPLICATE KEY UPDATE id=id");
} catch (PDOException $exception) {
    die('Unable to prepare platform theme: ' . platform_theme_escape($exception->getMessage()));
}

$platformSettings = $pdo->query('SELECT * FROM platform_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);
$platformTheme = $pdo->query('SELECT * FROM platform_theme_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);

$defaults = array(
    'theme_name'=>'Sriramajayam Blue','font_family'=>'Inter','base_font_size'=>13,'heading_font_size'=>21,
    'sidebar_font_size'=>12,'topbar_font_size'=>13,'input_font_size'=>12,'table_font_size'=>11,
    'button_font_size'=>11,'sidebar_width'=>252,'topbar_height'=>72,'page_padding'=>26,'card_padding'=>18,
    'sidebar_bg'=>'#031B42','sidebar_bg_2'=>'#074E91','sidebar_text'=>'#DCE8F7','sidebar_active'=>'#1769F6',
    'sidebar_active_text'=>'#FFFFFF','topbar_bg'=>'#FFFFFF','page_bg'=>'#F4F7FB','card_bg'=>'#FFFFFF',
    'heading_color'=>'#10213D','text_color'=>'#344054','secondary_text'=>'#667085','muted_text'=>'#98A2B3',
    'primary_color'=>'#1769F6','secondary_color'=>'#7A4DF5','success_color'=>'#12B76A','danger_color'=>'#F04438',
    'warning_color'=>'#F79009','border_color'=>'#E5EAF2','input_bg'=>'#FFFFFF','input_text'=>'#26364F',
    'input_border'=>'#DFE6EF','input_focus'=>'#1769F6','input_radius'=>8,'card_radius'=>14,'button_radius'=>8,
    'card_shadow'=>'soft','compact_mode'=>0,'show_top_search'=>1,'show_quick_actions'=>1
);
$platformTheme = array_merge($defaults, is_array($platformTheme) ? $platformTheme : array());
$platformSettings = is_array($platformSettings) ? $platformSettings : array();
$platformFontFamily = platform_theme_font_stack($platformTheme['font_family']);
$platformGoogleFont = platform_theme_google_font($platformTheme['font_family']);
$platformCardShadow = platform_theme_shadow($platformTheme['card_shadow']);
?>
