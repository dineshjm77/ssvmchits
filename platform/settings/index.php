<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once '../../includes/database.php';
require_once '../includes/platform-auth.php';
platform_login_check();
require_once '../includes/platform-theme.php';

$pageTitle = 'Platform Settings';
$pageHeading = 'Settings & Theme';

function ps_redirect($tab)
{
    header('Location: index.php?tab=' . urlencode($tab));
    exit;
}

function ps_flash($type, $message)
{
    $_SESSION['platform_settings_flash'] = array('type'=>$type, 'message'=>$message);
}

function ps_color($value)
{
    return preg_match('/^#[0-9a-fA-F]{6}$/', (string)$value) ? strtoupper($value) : false;
}

function ps_upload($field, $allowed)
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Unable to upload the selected file.');
    if ((int)$_FILES[$field]['size'] > 2097152) throw new RuntimeException('Uploaded files must not exceed 2 MB.');

    $extension = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed, true)) throw new RuntimeException('Unsupported file type.');

    $directory = dirname(__DIR__) . '/uploads/settings';
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) throw new RuntimeException('Unable to create the upload directory.');

    $name = $field . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $directory . '/' . $name)) throw new RuntimeException('Unable to save the uploaded file.');
    return 'uploads/settings/' . $name;
}

if (empty($_SESSION['platform_settings_csrf'])) $_SESSION['platform_settings_csrf'] = bin2hex(random_bytes(32));
$csrfToken = $_SESSION['platform_settings_csrf'];
$tabs = array('general','theme','layout','security','system');
$activeTab = isset($_GET['tab']) ? strtolower(trim($_GET['tab'])) : 'general';
if (!in_array($activeTab, $tabs, true)) $activeTab = 'general';
$adminId = (int)(isset($_SESSION['platform_admin_id']) ? $_SESSION['platform_admin_id'] : 0);

$adminStmt = $pdo->prepare('SELECT * FROM super_admins WHERE id=? LIMIT 1');
$adminStmt->execute(array($adminId));
$admin = $adminStmt->fetch(PDO::FETCH_ASSOC);
if (!$admin) { session_unset(); session_destroy(); header('Location: ../login.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!$token || !hash_equals($csrfToken, $token)) { ps_flash('error','Your session expired. Please try again.'); ps_redirect($activeTab); }
    $action = isset($_POST['action']) ? trim($_POST['action']) : '';

    try {
        if ($action === 'save_general') {
            $name = trim(isset($_POST['platform_name']) ? $_POST['platform_name'] : '');
            $short = trim(isset($_POST['short_name']) ? $_POST['short_name'] : '');
            $email = trim(isset($_POST['support_email']) ? $_POST['support_email'] : '');
            $phone = trim(isset($_POST['support_phone']) ? $_POST['support_phone'] : '');
            $address = trim(isset($_POST['office_address']) ? $_POST['office_address'] : '');
            if ($name === '' || $short === '') throw new RuntimeException('Platform name and short name are required.');
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid support email.');

            $logoUpload = ps_upload('logo', array('jpg','jpeg','png','webp'));
            $faviconUpload = ps_upload('favicon', array('jpg','jpeg','png','webp','ico'));
            $logo = $logoUpload ? $logoUpload : $platformSettings['logo'];
            $favicon = $faviconUpload ? $faviconUpload : $platformSettings['favicon'];
            if (!empty($_POST['remove_logo'])) $logo = null;
            if (!empty($_POST['remove_favicon'])) $favicon = null;

            $stmt = $pdo->prepare('UPDATE platform_settings SET platform_name=?,short_name=?,support_email=?,support_phone=?,office_address=?,logo=?,favicon=?,currency_code=?,currency_symbol=?,timezone=?,date_format=?,updated_by=? WHERE id=1');
            $stmt->execute(array($name,$short,$email ?: null,$phone ?: null,$address ?: null,$logo,$favicon,strtoupper(trim($_POST['currency_code'])),trim($_POST['currency_symbol']),trim($_POST['timezone']),trim($_POST['date_format']),$adminId));
            ps_flash('success','General platform settings were updated.');
            ps_redirect('general');
        }

        if ($action === 'save_theme') {
            $fonts = array('Inter','Poppins','Roboto','Open Sans','Lato','Nunito','Montserrat');
            $font = in_array($_POST['font_family'], $fonts, true) ? $_POST['font_family'] : 'Inter';
            $colorFields = array('sidebar_bg','sidebar_bg_2','sidebar_text','sidebar_active','sidebar_active_text','topbar_bg','page_bg','card_bg','heading_color','text_color','secondary_text','muted_text','primary_color','secondary_color','success_color','danger_color','warning_color','border_color','input_bg','input_text','input_border','input_focus');
            $colors = array();
            foreach ($colorFields as $field) {
                $colors[$field] = ps_color(isset($_POST[$field]) ? $_POST[$field] : '');
                if ($colors[$field] === false) throw new RuntimeException('One or more colours are invalid. Use six-digit HEX colours.');
            }

            $stmt = $pdo->prepare('UPDATE platform_theme_settings SET theme_name=?,font_family=?,base_font_size=?,heading_font_size=?,sidebar_font_size=?,topbar_font_size=?,input_font_size=?,table_font_size=?,button_font_size=?,sidebar_bg=?,sidebar_bg_2=?,sidebar_text=?,sidebar_active=?,sidebar_active_text=?,topbar_bg=?,page_bg=?,card_bg=?,heading_color=?,text_color=?,secondary_text=?,muted_text=?,primary_color=?,secondary_color=?,success_color=?,danger_color=?,warning_color=?,border_color=?,input_bg=?,input_text=?,input_border=?,input_focus=?,updated_by=? WHERE id=1');
            $stmt->execute(array(
                trim($_POST['theme_name']),$font,
                max(10,min(20,(int)$_POST['base_font_size'])),max(16,min(36,(int)$_POST['heading_font_size'])),
                max(9,min(18,(int)$_POST['sidebar_font_size'])),max(9,min(18,(int)$_POST['topbar_font_size'])),
                max(9,min(18,(int)$_POST['input_font_size'])),max(8,min(18,(int)$_POST['table_font_size'])),max(8,min(18,(int)$_POST['button_font_size'])),
                $colors['sidebar_bg'],$colors['sidebar_bg_2'],$colors['sidebar_text'],$colors['sidebar_active'],$colors['sidebar_active_text'],
                $colors['topbar_bg'],$colors['page_bg'],$colors['card_bg'],$colors['heading_color'],$colors['text_color'],$colors['secondary_text'],$colors['muted_text'],
                $colors['primary_color'],$colors['secondary_color'],$colors['success_color'],$colors['danger_color'],$colors['warning_color'],$colors['border_color'],
                $colors['input_bg'],$colors['input_text'],$colors['input_border'],$colors['input_focus'],$adminId
            ));
            ps_flash('success','The whole-project font, text sizes and colours were updated.');
            ps_redirect('theme');
        }

        if ($action === 'save_layout') {
            $shadow = in_array($_POST['card_shadow'], array('none','soft','medium','strong'), true) ? $_POST['card_shadow'] : 'soft';
            $stmt = $pdo->prepare('UPDATE platform_theme_settings SET sidebar_width=?,topbar_height=?,page_padding=?,card_padding=?,input_radius=?,card_radius=?,button_radius=?,card_shadow=?,compact_mode=?,show_top_search=?,show_quick_actions=?,updated_by=? WHERE id=1');
            $stmt->execute(array(
                max(210,min(340,(int)$_POST['sidebar_width'])),max(56,min(100,(int)$_POST['topbar_height'])),
                max(10,min(50,(int)$_POST['page_padding'])),max(10,min(40,(int)$_POST['card_padding'])),
                max(0,min(30,(int)$_POST['input_radius'])),max(0,min(30,(int)$_POST['card_radius'])),max(0,min(30,(int)$_POST['button_radius'])),
                $shadow,!empty($_POST['compact_mode'])?1:0,!empty($_POST['show_top_search'])?1:0,!empty($_POST['show_quick_actions'])?1:0,$adminId
            ));
            ps_flash('success','Project-wide layout and component settings were updated.');
            ps_redirect('layout');
        }

        if ($action === 'reset_theme') {
            $pdo->exec("UPDATE platform_theme_settings SET theme_name='Sriramajayam Blue',font_family='Inter',base_font_size=13,heading_font_size=21,sidebar_font_size=12,topbar_font_size=13,input_font_size=12,table_font_size=11,button_font_size=11,sidebar_width=252,topbar_height=72,page_padding=26,card_padding=18,sidebar_bg='#031B42',sidebar_bg_2='#074E91',sidebar_text='#DCE8F7',sidebar_active='#1769F6',sidebar_active_text='#FFFFFF',topbar_bg='#FFFFFF',page_bg='#F4F7FB',card_bg='#FFFFFF',heading_color='#10213D',text_color='#344054',secondary_text='#667085',muted_text='#98A2B3',primary_color='#1769F6',secondary_color='#7A4DF5',success_color='#12B76A',danger_color='#F04438',warning_color='#F79009',border_color='#E5EAF2',input_bg='#FFFFFF',input_text='#26364F',input_border='#DFE6EF',input_focus='#1769F6',input_radius=8,card_radius=14,button_radius=8,card_shadow='soft',compact_mode=0,show_top_search=1,show_quick_actions=1 WHERE id=1");
            ps_flash('success','Default Sriramajayam theme restored.');
            ps_redirect('theme');
        }

        if ($action === 'save_profile') {
            $name = trim($_POST['name']); $username = trim($_POST['username']); $email = trim($_POST['email']); $mobile = trim($_POST['mobile']);
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid name and email.');
            $stmt = $pdo->prepare('UPDATE super_admins SET name=?,username=?,email=?,mobile=? WHERE id=?');
            $stmt->execute(array($name,$username ?: null,$email,$mobile ?: null,$adminId));
            $_SESSION['platform_admin_name']=$name; $_SESSION['platform_admin_email']=$email;
            ps_flash('success','Profile updated successfully.'); ps_redirect('security');
        }

        if ($action === 'change_password') {
            if (!password_verify($_POST['current_password'],$admin['password'])) throw new RuntimeException('Current password is incorrect.');
            if (strlen($_POST['new_password']) < 8) throw new RuntimeException('New password must have at least 8 characters.');
            if ($_POST['new_password'] !== $_POST['confirm_password']) throw new RuntimeException('Password confirmation does not match.');
            $stmt=$pdo->prepare('UPDATE super_admins SET password=? WHERE id=?');
            $stmt->execute(array(password_hash($_POST['new_password'],PASSWORD_DEFAULT),$adminId));
            ps_flash('success','Password changed successfully.'); ps_redirect('security');
        }

        if ($action === 'save_system') {
            $stmt=$pdo->prepare('UPDATE platform_settings SET default_subscription_plan=?,default_max_branch=?,default_max_users=?,default_max_customers=?,default_max_schemes=?,allow_business_registration=?,maintenance_mode=?,session_timeout_minutes=?,login_footer_text=?,updated_by=? WHERE id=1');
            $stmt->execute(array(trim($_POST['default_subscription_plan']),max(1,(int)$_POST['default_max_branch']),max(1,(int)$_POST['default_max_users']),max(1,(int)$_POST['default_max_customers']),max(1,(int)$_POST['default_max_schemes']),!empty($_POST['allow_business_registration'])?1:0,!empty($_POST['maintenance_mode'])?1:0,max(15,min(1440,(int)$_POST['session_timeout_minutes'])),trim($_POST['login_footer_text']),$adminId));
            ps_flash('success','System and new-business defaults were updated.'); ps_redirect('system');
        }

        throw new RuntimeException('Unknown settings action.');
    } catch (Exception $exception) {
        ps_flash('error',$exception->getMessage());
        ps_redirect($activeTab);
    }
}

$platformSettings = $pdo->query('SELECT * FROM platform_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);
$platformTheme = $pdo->query('SELECT * FROM platform_theme_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);
$adminStmt->execute(array($adminId));
$admin = $adminStmt->fetch(PDO::FETCH_ASSOC);
$flash = isset($_SESSION['platform_settings_flash']) ? $_SESSION['platform_settings_flash'] : null;
unset($_SESSION['platform_settings_flash']);

include '../includes/platform-header.php';
include '../includes/platform-sidebar.php';
?>
<div class="main-shell">
    <?php include '../includes/platform-topbar.php'; ?>
    <main class="page-content settings-page">
        <section class="settings-heading">
            <div>
                <h1>Settings & Dynamic Theme</h1>
                <p>Change the font, text sizes, colours and layout used across the complete Super Admin project.</p>
            </div>
            <div class="settings-updated"><i class="bi bi-palette-fill"></i><div><span>Active theme</span><strong><?= platform_theme_escape($platformTheme['theme_name']) ?></strong></div></div>
        </section>

        <?php if ($flash): ?>
            <div class="settings-alert <?= $flash['type']==='success'?'success':'error' ?>"><i class="bi <?= $flash['type']==='success'?'bi-check-circle-fill':'bi-exclamation-circle-fill' ?>"></i><span><?= platform_theme_escape($flash['message']) ?></span><button type="button" onclick="this.parentElement.remove()"><i class="bi bi-x-lg"></i></button></div>
        <?php endif; ?>

        <div class="settings-layout">
            <aside class="settings-nav-card">
                <div class="settings-nav-title">PLATFORM SETTINGS</div>
                <nav class="settings-tabs">
                    <a href="?tab=general" class="<?= $activeTab==='general'?'active':'' ?>"><span class="tab-icon blue"><i class="bi bi-building-gear"></i></span><div><strong>General</strong><small>Identity and regional data</small></div><i class="bi bi-chevron-right"></i></a>
                    <a href="?tab=theme" class="<?= $activeTab==='theme'?'active':'' ?>"><span class="tab-icon purple"><i class="bi bi-fonts"></i></span><div><strong>Theme & Typography</strong><small>Fonts, text sizes and colours</small></div><i class="bi bi-chevron-right"></i></a>
                    <a href="?tab=layout" class="<?= $activeTab==='layout'?'active':'' ?>"><span class="tab-icon green"><i class="bi bi-layout-text-window-reverse"></i></span><div><strong>Layout & Components</strong><small>Spacing, radius and visibility</small></div><i class="bi bi-chevron-right"></i></a>
                    <a href="?tab=security" class="<?= $activeTab==='security'?'active':'' ?>"><span class="tab-icon orange"><i class="bi bi-shield-lock-fill"></i></span><div><strong>Profile & Security</strong><small>Super Admin account</small></div><i class="bi bi-chevron-right"></i></a>
                    <a href="?tab=system" class="<?= $activeTab==='system'?'active':'' ?>"><span class="tab-icon red"><i class="bi bi-cpu-fill"></i></span><div><strong>System</strong><small>Business defaults and access</small></div><i class="bi bi-chevron-right"></i></a>
                </nav>
                <div class="settings-help"><i class="bi bi-info-circle-fill"></i><span>All platform pages using <b>platform-header.php</b> automatically inherit this theme.</span></div>
            </aside>

            <section class="settings-content-card">
                <?php if ($activeTab === 'general'): ?>
                    <div class="settings-card-header"><div><h2>General Platform Settings</h2><p>Manage platform identity, logo, favicon and regional preferences.</p></div><span class="header-icon blue"><i class="bi bi-building-gear"></i></span></div>
                    <form method="post" enctype="multipart/form-data" class="settings-form">
                        <input type="hidden" name="csrf_token" value="<?= platform_theme_escape($csrfToken) ?>"><input type="hidden" name="action" value="save_general">
                        <div class="form-section"><h3>Platform Identity</h3><p>The name and logo are used in the sidebar, page title and footer.</p>
                            <div class="asset-grid">
                                <div class="asset-upload"><div class="asset-preview"><?php if(!empty($platformSettings['logo'])): ?><img src="../<?= platform_theme_escape($platformSettings['logo']) ?>" alt="Logo"><?php else: ?><span><?= platform_theme_escape(strtoupper(substr($platformSettings['short_name'],0,2))) ?></span><?php endif; ?></div><div class="asset-copy"><strong>Platform Logo</strong><span>PNG, JPG or WEBP. Maximum 2 MB.</span><label class="file-button"><i class="bi bi-cloud-arrow-up"></i>Choose Logo<input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp"></label><?php if(!empty($platformSettings['logo'])): ?><label class="remove-check"><input type="checkbox" name="remove_logo" value="1">Remove current logo</label><?php endif; ?></div></div>
                                <div class="asset-upload"><div class="asset-preview small"><?php if(!empty($platformSettings['favicon'])): ?><img src="../<?= platform_theme_escape($platformSettings['favicon']) ?>" alt="Favicon"><?php else: ?><i class="bi bi-window-stack"></i><?php endif; ?></div><div class="asset-copy"><strong>Favicon</strong><span>ICO, PNG, JPG or WEBP. Maximum 2 MB.</span><label class="file-button"><i class="bi bi-cloud-arrow-up"></i>Choose Favicon<input type="file" name="favicon" accept=".ico,.jpg,.jpeg,.png,.webp"></label><?php if(!empty($platformSettings['favicon'])): ?><label class="remove-check"><input type="checkbox" name="remove_favicon" value="1">Remove current favicon</label><?php endif; ?></div></div>
                            </div>
                            <div class="form-grid two top-gap">
                                <div class="form-group"><label>Platform Name <span>*</span></label><input name="platform_name" value="<?= platform_theme_escape($platformSettings['platform_name']) ?>" required></div>
                                <div class="form-group"><label>Short Name <span>*</span></label><input name="short_name" value="<?= platform_theme_escape($platformSettings['short_name']) ?>" required></div>
                                <div class="form-group"><label>Support Email</label><input type="email" name="support_email" value="<?= platform_theme_escape($platformSettings['support_email']) ?>"></div>
                                <div class="form-group"><label>Support Phone</label><input name="support_phone" value="<?= platform_theme_escape($platformSettings['support_phone']) ?>"></div>
                                <div class="form-group full"><label>Office Address</label><textarea name="office_address" rows="3"><?= platform_theme_escape($platformSettings['office_address']) ?></textarea></div>
                            </div>
                        </div>
                        <div class="form-section"><h3>Regional Preferences</h3><div class="form-grid four">
                            <div class="form-group"><label>Currency Code</label><input name="currency_code" value="<?= platform_theme_escape($platformSettings['currency_code']) ?>"></div>
                            <div class="form-group"><label>Currency Symbol</label><input name="currency_symbol" value="<?= platform_theme_escape($platformSettings['currency_symbol']) ?>"></div>
                            <div class="form-group"><label>Timezone</label><select name="timezone"><?php foreach(array('Asia/Kolkata','Asia/Dubai','Asia/Singapore','Europe/London','America/New_York') as $zone): ?><option value="<?= $zone ?>" <?= $platformSettings['timezone']===$zone?'selected':'' ?>><?= $zone ?></option><?php endforeach; ?></select></div>
                            <div class="form-group"><label>Date Format</label><select name="date_format"><?php foreach(array('d-m-Y'=>'23-07-2026','d/m/Y'=>'23/07/2026','Y-m-d'=>'2026-07-23','d M Y'=>'23 Jul 2026','M d, Y'=>'Jul 23, 2026') as $format=>$sample): ?><option value="<?= $format ?>" <?= $platformSettings['date_format']===$format?'selected':'' ?>><?= $sample ?></option><?php endforeach; ?></select></div>
                        </div></div>
                        <div class="settings-actions"><button type="reset" class="btn-secondary">Reset</button><button type="submit" class="btn-primary"><i class="bi bi-check2-circle"></i>Save General Settings</button></div>
                    </form>
                <?php endif; ?>

                <?php if ($activeTab === 'theme'): ?>
                    <div class="settings-card-header"><div><h2>Theme & Typography</h2><p>Change the complete project font, all main text sizes and UI colours.</p></div><span class="header-icon purple"><i class="bi bi-fonts"></i></span></div>
                    <form method="post" class="settings-form" id="themeForm">
                        <input type="hidden" name="csrf_token" value="<?= platform_theme_escape($csrfToken) ?>"><input type="hidden" name="action" value="save_theme">
                        <div class="form-section"><div class="section-title-row"><div><h3>Typography</h3><p>These values affect the dashboard, sidebar, topbar, forms, tables and future pages.</p></div><div class="preset-row"><button type="button" data-preset="blue">Blue</button><button type="button" data-preset="indigo">Indigo</button><button type="button" data-preset="teal">Teal</button></div></div>
                            <div class="form-grid three">
                                <div class="form-group"><label>Theme Name</label><input name="theme_name" value="<?= platform_theme_escape($platformTheme['theme_name']) ?>"></div>
                                <div class="form-group"><label>Font Family</label><select name="font_family" id="font_family"><?php foreach(array('Inter','Poppins','Roboto','Open Sans','Lato','Nunito','Montserrat') as $font): ?><option value="<?= $font ?>" <?= $platformTheme['font_family']===$font?'selected':'' ?>><?= $font ?></option><?php endforeach; ?></select></div>
                                <?php foreach(array('base_font_size'=>array('Base Text Size',10,20),'heading_font_size'=>array('Page Heading Size',16,36),'sidebar_font_size'=>array('Sidebar Text Size',9,18),'topbar_font_size'=>array('Topbar Text Size',9,18),'input_font_size'=>array('Input Text Size',9,18),'table_font_size'=>array('Table Text Size',8,18),'button_font_size'=>array('Button Text Size',8,18)) as $field=>$config): ?>
                                    <div class="form-group"><label><?= $config[0] ?></label><div class="range-field"><input type="range" name="<?= $field ?>" min="<?= $config[1] ?>" max="<?= $config[2] ?>" value="<?= (int)$platformTheme[$field] ?>"><output><?= (int)$platformTheme[$field] ?>px</output></div></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="form-section"><h3>Project Colours</h3><p>All these colours are applied through global CSS variables.</p>
                            <?php
                            $groups = array(
                                'Brand & Status'=>array('primary_color'=>'Primary','secondary_color'=>'Secondary','success_color'=>'Success','warning_color'=>'Warning','danger_color'=>'Danger'),
                                'Sidebar'=>array('sidebar_bg'=>'Start','sidebar_bg_2'=>'End','sidebar_text'=>'Text','sidebar_active'=>'Active','sidebar_active_text'=>'Active Text'),
                                'Pages & Text'=>array('topbar_bg'=>'Topbar','page_bg'=>'Page','card_bg'=>'Cards','heading_color'=>'Heading','text_color'=>'Text','secondary_text'=>'Secondary Text','muted_text'=>'Muted Text','border_color'=>'Border'),
                                'Forms'=>array('input_bg'=>'Input Background','input_text'=>'Input Text','input_border'=>'Input Border','input_focus'=>'Input Focus')
                            );
                            foreach($groups as $groupName=>$fields): ?>
                                <div class="color-group"><h4><?= $groupName ?></h4><div class="color-grid">
                                    <?php foreach($fields as $field=>$label): ?><label class="color-field"><span><?= $label ?></span><div><input type="color" value="<?= platform_theme_escape($platformTheme[$field]) ?>"><input type="text" name="<?= $field ?>" value="<?= platform_theme_escape($platformTheme[$field]) ?>"></div></label><?php endforeach; ?>
                                </div></div>
                            <?php endforeach; ?>
                            <div class="live-preview" id="livePreview"><aside><b>SR</b><span></span><span class="active"></span><span></span><span></span></aside><section><header></header><h3>Dashboard Heading</h3><p>The preview changes immediately while you edit the theme.</p><div><article><strong>2,458</strong><small>Total Businesses</small></article><article><strong>125</strong><small>Active Plans</small></article></div><input value="Sample input"><button type="button">Primary Button</button></section></div>
                        </div>
                        <div class="settings-actions"><button type="button" class="btn-secondary" id="restoreTheme"><i class="bi bi-arrow-counterclockwise"></i>Restore Default</button><button type="submit" class="btn-primary"><i class="bi bi-palette-fill"></i>Save Theme & Typography</button></div>
                    </form>
                    <form method="post" id="resetThemeForm" hidden><input type="hidden" name="csrf_token" value="<?= platform_theme_escape($csrfToken) ?>"><input type="hidden" name="action" value="reset_theme"></form>
                <?php endif; ?>

                <?php if ($activeTab === 'layout'): ?>
                    <div class="settings-card-header"><div><h2>Layout & Components</h2><p>Control project dimensions, spacing, radius, shadows and visible widgets.</p></div><span class="header-icon green"><i class="bi bi-layout-text-window-reverse"></i></span></div>
                    <form method="post" class="settings-form"><input type="hidden" name="csrf_token" value="<?= platform_theme_escape($csrfToken) ?>"><input type="hidden" name="action" value="save_layout">
                        <div class="form-section"><h3>Global Dimensions</h3><div class="form-grid four">
                            <?php foreach(array('sidebar_width'=>array('Sidebar Width',210,340),'topbar_height'=>array('Topbar Height',56,100),'page_padding'=>array('Page Padding',10,50),'card_padding'=>array('Card Padding',10,40),'input_radius'=>array('Input Radius',0,30),'card_radius'=>array('Card Radius',0,30),'button_radius'=>array('Button Radius',0,30)) as $field=>$config): ?><div class="form-group"><label><?= $config[0] ?></label><div class="range-field"><input type="range" name="<?= $field ?>" min="<?= $config[1] ?>" max="<?= $config[2] ?>" value="<?= (int)$platformTheme[$field] ?>"><output><?= (int)$platformTheme[$field] ?>px</output></div></div><?php endforeach; ?>
                            <div class="form-group"><label>Card Shadow</label><select name="card_shadow"><?php foreach(array('none'=>'None','soft'=>'Soft','medium'=>'Medium','strong'=>'Strong') as $value=>$label): ?><option value="<?= $value ?>" <?= $platformTheme['card_shadow']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
                        </div></div>
                        <div class="form-section"><h3>Visibility & Density</h3><div class="switch-list">
                            <?php foreach(array('compact_mode'=>array('bi-arrows-collapse','Compact Mode','Reduce spacing and row heights across the complete platform.'),'show_top_search'=>array('bi-search','Show Topbar Search','Show the global search field in the Super Admin topbar.'),'show_quick_actions'=>array('bi-lightning-charge-fill','Show Dashboard Quick Actions','Show the shortcut card on the dashboard.')) as $field=>$item): ?>
                                <label class="switch-row"><span class="switch-icon"><i class="bi <?= $item[0] ?>"></i></span><span class="switch-copy"><strong><?= $item[1] ?></strong><small><?= $item[2] ?></small></span><span class="switch-control"><input type="checkbox" name="<?= $field ?>" value="1" <?= !empty($platformTheme[$field])?'checked':'' ?>><i></i></span></label>
                            <?php endforeach; ?>
                        </div></div>
                        <div class="settings-actions"><button type="reset" class="btn-secondary">Reset</button><button type="submit" class="btn-primary">Save Layout Settings</button></div>
                    </form>
                <?php endif; ?>

                <?php if ($activeTab === 'security'): ?>
                    <div class="settings-card-header"><div><h2>Profile & Security</h2><p>Update the logged-in Super Admin profile and password.</p></div><span class="header-icon orange"><i class="bi bi-shield-lock-fill"></i></span></div>
                    <div class="security-grid">
                        <form method="post" class="settings-form"><input type="hidden" name="csrf_token" value="<?= platform_theme_escape($csrfToken) ?>"><input type="hidden" name="action" value="save_profile"><div class="form-section"><h3>Super Admin Profile</h3><div class="form-grid two"><div class="form-group"><label>Full Name</label><input name="name" value="<?= platform_theme_escape($admin['name']) ?>" required></div><div class="form-group"><label>Username</label><input name="username" value="<?= platform_theme_escape($admin['username']) ?>"></div><div class="form-group"><label>Email</label><input type="email" name="email" value="<?= platform_theme_escape($admin['email']) ?>" required></div><div class="form-group"><label>Mobile</label><input name="mobile" value="<?= platform_theme_escape($admin['mobile']) ?>"></div></div></div><div class="settings-actions"><button class="btn-primary">Update Profile</button></div></form>
                        <form method="post" class="settings-form"><input type="hidden" name="csrf_token" value="<?= platform_theme_escape($csrfToken) ?>"><input type="hidden" name="action" value="change_password"><div class="form-section"><h3>Change Password</h3><div class="form-grid one"><div class="form-group"><label>Current Password</label><input type="password" name="current_password" required></div><div class="form-group"><label>New Password</label><input type="password" name="new_password" minlength="8" required></div><div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" minlength="8" required></div></div></div><div class="settings-actions"><button class="btn-primary">Change Password</button></div></form>
                    </div>
                <?php endif; ?>

                <?php if ($activeTab === 'system'): ?>
                    <div class="settings-card-header"><div><h2>System & Business Defaults</h2><p>Configure new-business limits, access and login behaviour.</p></div><span class="header-icon red"><i class="bi bi-cpu-fill"></i></span></div>
                    <form method="post" class="settings-form"><input type="hidden" name="csrf_token" value="<?= platform_theme_escape($csrfToken) ?>"><input type="hidden" name="action" value="save_system">
                        <div class="form-section"><h3>New Business Defaults</h3><div class="form-grid four"><div class="form-group full"><label>Default Subscription Plan</label><input name="default_subscription_plan" value="<?= platform_theme_escape($platformSettings['default_subscription_plan']) ?>"></div><div class="form-group"><label>Maximum Branches</label><input type="number" min="1" name="default_max_branch" value="<?= (int)$platformSettings['default_max_branch'] ?>"></div><div class="form-group"><label>Maximum Users</label><input type="number" min="1" name="default_max_users" value="<?= (int)$platformSettings['default_max_users'] ?>"></div><div class="form-group"><label>Maximum Customers</label><input type="number" min="1" name="default_max_customers" value="<?= (int)$platformSettings['default_max_customers'] ?>"></div><div class="form-group"><label>Maximum Schemes</label><input type="number" min="1" name="default_max_schemes" value="<?= (int)$platformSettings['default_max_schemes'] ?>"></div></div></div>
                        <div class="form-section"><h3>Platform Access</h3><div class="switch-list"><label class="switch-row"><span class="switch-icon"><i class="bi bi-building-add"></i></span><span class="switch-copy"><strong>Allow Business Registration</strong><small>Allow signup through a public registration page.</small></span><span class="switch-control"><input type="checkbox" name="allow_business_registration" value="1" <?= !empty($platformSettings['allow_business_registration'])?'checked':'' ?>><i></i></span></label><label class="switch-row"><span class="switch-icon danger"><i class="bi bi-cone-striped"></i></span><span class="switch-copy"><strong>Maintenance Mode</strong><small>Block business users while keeping the platform area available.</small></span><span class="switch-control"><input type="checkbox" name="maintenance_mode" value="1" <?= !empty($platformSettings['maintenance_mode'])?'checked':'' ?>><i></i></span></label></div><div class="form-grid two top-gap"><div class="form-group"><label>Session Timeout (minutes)</label><input type="number" min="15" max="1440" name="session_timeout_minutes" value="<?= (int)$platformSettings['session_timeout_minutes'] ?>"></div><div class="form-group"><label>Login Footer Text</label><input name="login_footer_text" value="<?= platform_theme_escape($platformSettings['login_footer_text']) ?>"></div></div></div>
                        <div class="settings-actions"><button type="reset" class="btn-secondary">Reset</button><button type="submit" class="btn-primary">Save System Settings</button></div>
                    </form>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <style>
        .settings-heading{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:var(--section-gap)}
        .settings-heading h1{margin:0;color:var(--heading);font-size:var(--font-size-heading);font-weight:800}
        .settings-heading p{margin:6px 0 0;color:var(--muted);font-size:calc(var(--font-size-base) - 1px)}
        .settings-updated{display:flex;align-items:center;gap:10px;min-width:220px;padding:11px 13px;background:var(--card-bg);border:1px solid var(--border);border-radius:var(--card-radius);box-shadow:var(--card-shadow)}
        .settings-updated>i{color:var(--primary);font-size:18px}.settings-updated>div{display:flex;flex-direction:column}.settings-updated span{color:var(--muted);font-size:calc(var(--font-size-base) - 5px)}.settings-updated strong{margin-top:3px;color:var(--heading);font-size:calc(var(--font-size-base) - 3px)}
        .settings-alert{display:flex;align-items:center;gap:10px;margin-bottom:var(--section-gap);padding:12px 14px;border:1px solid;border-radius:var(--button-radius);font-size:calc(var(--font-size-base) - 1px);font-weight:600}.settings-alert.success{color:var(--success);background:rgba(18,183,106,.08);border-color:rgba(18,183,106,.25)}.settings-alert.error{color:var(--danger);background:rgba(240,68,56,.08);border-color:rgba(240,68,56,.25)}.settings-alert button{margin-left:auto;color:inherit;background:transparent;border:0;cursor:pointer}
        .settings-layout{display:grid;grid-template-columns:270px minmax(0,1fr);align-items:start;gap:var(--section-gap)}
        .settings-nav-card,.settings-content-card{background:var(--card-bg);border:1px solid var(--border);border-radius:var(--card-radius);box-shadow:var(--card-shadow)}
        .settings-nav-card{position:sticky;top:calc(var(--topbar-height) + var(--section-gap));overflow:hidden}.settings-content-card{overflow:hidden}
        .settings-nav-title{padding:16px 16px 10px;color:var(--muted);font-size:calc(var(--font-size-base) - 5px);font-weight:800;letter-spacing:.1em}
        .settings-tabs{display:flex;flex-direction:column;gap:3px;padding:0 8px 11px}.settings-tabs>a{display:grid;grid-template-columns:35px minmax(0,1fr) auto;align-items:center;gap:10px;min-height:calc(55px * var(--density));padding:9px 10px;color:var(--text);border-radius:var(--button-radius);text-decoration:none}.settings-tabs>a:hover,.settings-tabs>a.active{color:var(--primary);background:var(--page-bg)}.settings-tabs>a>div{min-width:0;display:flex;flex-direction:column}.settings-tabs strong{font-size:var(--font-size-button)}.settings-tabs small{margin-top:3px;overflow:hidden;color:var(--muted);text-overflow:ellipsis;white-space:nowrap;font-size:calc(var(--font-size-base) - 5px)}.settings-tabs>a>i{color:var(--muted);font-size:8px}
        .tab-icon,.header-icon{display:grid;place-items:center;border-radius:var(--button-radius)}.tab-icon{width:34px;height:34px;font-size:14px}.header-icon{flex:0 0 42px;width:42px;height:42px;font-size:18px}.blue{color:var(--primary);background:rgba(23,105,246,.10)}.purple{color:var(--secondary);background:rgba(122,77,245,.10)}.green{color:var(--success);background:rgba(18,183,106,.10)}.orange{color:var(--warning);background:rgba(247,144,9,.10)}.red{color:var(--danger);background:rgba(240,68,56,.10)}
        .settings-help{display:flex;gap:9px;margin:8px;padding:13px;color:var(--secondary-text);background:var(--page-bg);border:1px solid var(--border);border-radius:var(--button-radius);font-size:calc(var(--font-size-base) - 5px)}.settings-help i{color:var(--primary)}
        .settings-card-header{min-height:75px;display:flex;align-items:center;justify-content:space-between;gap:18px;padding:calc(var(--card-padding) * .95) var(--card-padding);border-bottom:1px solid var(--border)}.settings-card-header h2{margin:0;color:var(--heading);font-size:calc(var(--font-size-base) + 2px);font-weight:800}.settings-card-header p{margin:5px 0 0;color:var(--muted);font-size:calc(var(--font-size-base) - 4px)}
        .form-section{padding:calc(var(--card-padding) * 1.15);border-bottom:1px solid var(--border)}.form-section>h3,.section-title-row h3{margin:0;color:var(--heading);font-size:calc(var(--font-size-base) - 1px)}.form-section>p,.section-title-row p{margin:5px 0 17px;color:var(--muted);font-size:calc(var(--font-size-base) - 4px)}
        .section-title-row{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap}.preset-row{display:flex;gap:7px}.preset-row button{padding:6px 10px;color:var(--primary);background:var(--card-bg);border:1px solid var(--border);border-radius:var(--button-radius);cursor:pointer;font-size:calc(var(--font-size-button) - 1px);font-weight:700}
        .form-grid{display:grid;gap:16px}.form-grid.one{grid-template-columns:1fr}.form-grid.two{grid-template-columns:repeat(2,minmax(0,1fr))}.form-grid.three{grid-template-columns:repeat(3,minmax(0,1fr))}.form-grid.four{grid-template-columns:repeat(4,minmax(0,1fr))}.form-group.full{grid-column:1/-1}.top-gap{margin-top:18px}
        .form-group label{display:block;margin-bottom:7px;color:var(--secondary-text);font-size:calc(var(--font-size-input) - 2px);font-weight:650}.form-group label span{color:var(--danger)}
        .form-group input,.form-group select,.form-group textarea,.color-field input[type=text]{width:100%;min-height:38px;padding:9px 11px;color:var(--input-text);background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--input-radius);outline:none;font-size:var(--font-size-input)}.form-group textarea{min-height:78px;resize:vertical}.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--input-focus);box-shadow:0 0 0 3px rgba(23,105,246,.10)}
        .settings-actions{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px var(--card-padding);background:var(--page-bg)}.btn-primary,.btn-secondary{min-height:36px;display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:8px 13px;border-radius:var(--button-radius);cursor:pointer;font-size:var(--font-size-button);font-weight:700}.btn-primary{color:#fff;background:var(--primary);border:1px solid var(--primary)}.btn-secondary{color:var(--text);background:var(--card-bg);border:1px solid var(--border)}
        .asset-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.asset-upload{display:flex;align-items:center;gap:15px;min-height:130px;padding:15px;background:var(--page-bg);border:1px dashed var(--border);border-radius:var(--card-radius)}.asset-preview{flex:0 0 82px;width:82px;height:82px;display:grid;place-items:center;overflow:hidden;color:var(--primary);background:var(--card-bg);border:1px solid var(--border);border-radius:var(--card-radius);font-size:22px;font-weight:800}.asset-preview.small{flex-basis:64px;width:64px;height:64px}.asset-preview img{width:100%;height:100%;object-fit:contain}.asset-copy{display:flex;flex:1;flex-direction:column;align-items:flex-start}.asset-copy strong{color:var(--heading);font-size:var(--font-size-button)}.asset-copy>span{margin-top:4px;color:var(--muted);font-size:calc(var(--font-size-base) - 5px)}.file-button{display:inline-flex;align-items:center;gap:6px;margin-top:10px;padding:7px 10px;color:var(--primary);background:var(--card-bg);border:1px solid var(--border);border-radius:var(--button-radius);cursor:pointer;font-size:calc(var(--font-size-button) - 2px);font-weight:700}.file-button input{display:none}.remove-check{display:flex!important;align-items:center;gap:6px;margin-top:8px!important;color:var(--danger)!important;font-size:calc(var(--font-size-base) - 5px)!important}.remove-check input{width:auto;min-height:0}
        .range-field{display:grid;grid-template-columns:minmax(0,1fr) 52px;align-items:center;gap:10px;min-height:38px;padding:0 10px;background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--input-radius)}.range-field input{width:100%;min-height:0;padding:0;border:0;box-shadow:none;accent-color:var(--primary)}.range-field output{color:var(--primary);text-align:right;font-size:calc(var(--font-size-input) - 1px);font-weight:700}
        .color-group{margin-top:12px;padding:14px;background:var(--page-bg);border:1px solid var(--border);border-radius:var(--card-radius)}.color-group h4{margin:0 0 11px;color:var(--heading);font-size:var(--font-size-button)}.color-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.color-field>span{display:block;margin-bottom:6px;color:var(--secondary-text);font-size:calc(var(--font-size-base) - 5px)}.color-field>div{display:grid;grid-template-columns:38px minmax(0,1fr);gap:7px}.color-field input[type=color]{width:38px;height:38px;padding:2px;background:var(--input-bg);border:1px solid var(--input-border);border-radius:var(--input-radius);cursor:pointer}
        .live-preview{min-height:280px;display:grid;grid-template-columns:90px minmax(0,1fr);margin-top:18px;overflow:hidden;background:var(--preview-page,var(--page-bg));border:1px solid var(--border);border-radius:var(--card-radius);box-shadow:var(--card-shadow);font-family:var(--preview-font,var(--font-family));font-size:var(--preview-base,var(--font-size-base))}.live-preview aside{display:flex;flex-direction:column;gap:10px;padding:16px 10px;background:linear-gradient(180deg,var(--preview-sidebar-start,var(--sidebar-start)),var(--preview-sidebar-end,var(--sidebar-end)))}.live-preview aside b{width:34px;height:34px;display:grid;place-items:center;align-self:center;margin-bottom:10px;color:#e1263e;background:#fff;border-radius:50%;font-size:10px}.live-preview aside span{height:13px;background:rgba(255,255,255,.14);border-radius:4px}.live-preview aside span.active{background:var(--preview-primary,var(--primary))}.live-preview section{padding:0 16px 16px;color:var(--preview-text,var(--text))}.live-preview section header{height:42px;margin:0 -16px 16px;background:var(--preview-topbar,var(--topbar-bg));border-bottom:1px solid var(--preview-border,var(--border))}.live-preview h3{margin:0;color:var(--preview-heading,var(--heading));font-size:var(--preview-heading-size,var(--font-size-heading))}.live-preview p{color:var(--preview-muted,var(--muted))}.live-preview section>div{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin:13px 0}.live-preview article{display:flex;flex-direction:column;padding:14px;background:var(--preview-card,var(--card-bg));border:1px solid var(--preview-border,var(--border));border-radius:var(--card-radius)}.live-preview article strong{color:var(--preview-heading,var(--heading))}.live-preview article small{color:var(--preview-muted,var(--muted))}.live-preview section input{width:65%;min-height:36px;padding:8px 10px;color:var(--preview-input-text,var(--input-text));background:var(--preview-input-bg,var(--input-bg));border:1px solid var(--preview-input-border,var(--input-border));border-radius:var(--input-radius)}.live-preview section button{min-height:36px;margin-left:8px;padding:8px 12px;color:#fff;background:var(--preview-primary,var(--primary));border:0;border-radius:var(--button-radius)}
        .switch-list{display:flex;flex-direction:column;gap:11px}.switch-row{display:grid;grid-template-columns:42px minmax(0,1fr) auto;align-items:center;gap:12px;padding:13px;background:var(--page-bg);border:1px solid var(--border);border-radius:var(--card-radius);cursor:pointer}.switch-icon{width:42px;height:42px;display:grid;place-items:center;color:var(--primary);background:var(--card-bg);border:1px solid var(--border);border-radius:var(--button-radius)}.switch-icon.danger{color:var(--danger)}.switch-copy{display:flex;flex-direction:column}.switch-copy strong{color:var(--heading);font-size:var(--font-size-button)}.switch-copy small{margin-top:4px;color:var(--muted);font-size:calc(var(--font-size-base) - 5px)}.switch-control{position:relative;width:42px;height:23px}.switch-control input{position:absolute;width:1px;height:1px;opacity:0}.switch-control i{position:absolute;inset:0;background:var(--muted);opacity:.45;border-radius:999px}.switch-control i:after{position:absolute;top:3px;left:3px;width:17px;height:17px;content:'';background:#fff;border-radius:50%;transition:transform .2s}.switch-control input:checked+i{background:var(--primary);opacity:1}.switch-control input:checked+i:after{transform:translateX(19px)}
        .security-grid{display:grid;grid-template-columns:1fr 1fr}.security-grid form:first-child{border-right:1px solid var(--border)}
        @media(max-width:1200px){.settings-layout{grid-template-columns:230px minmax(0,1fr)}.form-grid.four,.color-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.asset-grid,.security-grid{grid-template-columns:1fr}.security-grid form:first-child{border-right:0;border-bottom:1px solid var(--border)}}
        @media(max-width:820px){.settings-heading{align-items:flex-start;flex-direction:column}.settings-updated{width:100%}.settings-layout{grid-template-columns:1fr}.settings-nav-card{position:static}.settings-tabs{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.settings-help{display:none}.form-grid.three{grid-template-columns:1fr}}
        @media(max-width:620px){.settings-tabs,.form-grid.two,.form-grid.four,.color-grid{grid-template-columns:1fr}.asset-upload{align-items:flex-start;flex-direction:column}.live-preview{grid-template-columns:65px minmax(0,1fr)}.live-preview section input{width:100%;margin-bottom:8px}.live-preview section button{margin-left:0}.settings-actions{flex-direction:column-reverse}.settings-actions button{width:100%}.switch-row{grid-template-columns:38px minmax(0,1fr)}.switch-control{grid-column:2}}
    </style>

    <script>
    (function(){
        var form=document.getElementById('themeForm');
        var preview=document.getElementById('livePreview');
        var fonts={Inter:"'Inter',Arial,sans-serif",Poppins:"'Poppins',Arial,sans-serif",Roboto:"'Roboto',Arial,sans-serif",'Open Sans':"'Open Sans',Arial,sans-serif",Lato:"'Lato',Arial,sans-serif",Nunito:"'Nunito',Arial,sans-serif",Montserrat:"'Montserrat',Arial,sans-serif"};
        function field(name){return form?form.querySelector('[name="'+name+'"]'):null}
        function refresh(){
            if(!form||!preview)return;
            var font=field('font_family'),base=field('base_font_size'),heading=field('heading_font_size');
            if(font)preview.style.setProperty('--preview-font',fonts[font.value]||fonts.Inter);
            if(base)preview.style.setProperty('--preview-base',base.value+'px');
            if(heading)preview.style.setProperty('--preview-heading-size',heading.value+'px');
            var map={primary_color:'--preview-primary',sidebar_bg:'--preview-sidebar-start',sidebar_bg_2:'--preview-sidebar-end',topbar_bg:'--preview-topbar',page_bg:'--preview-page',card_bg:'--preview-card',heading_color:'--preview-heading',text_color:'--preview-text',muted_text:'--preview-muted',border_color:'--preview-border',input_bg:'--preview-input-bg',input_text:'--preview-input-text',input_border:'--preview-input-border'};
            Object.keys(map).forEach(function(name){var el=field(name);if(el)preview.style.setProperty(map[name],el.value)});
        }
        document.querySelectorAll('.range-field input[type=range]').forEach(function(el){el.addEventListener('input',function(){var out=el.parentNode.querySelector('output');if(out)out.textContent=el.value+'px';refresh()})});
        document.querySelectorAll('.color-field').forEach(function(box){var picker=box.querySelector('input[type=color]'),text=box.querySelector('input[type=text]');if(!picker||!text)return;picker.addEventListener('input',function(){text.value=picker.value.toUpperCase();refresh()});text.addEventListener('input',function(){if(/^#[0-9a-fA-F]{6}$/.test(text.value)){picker.value=text.value;refresh()}})});
        if(field('font_family'))field('font_family').addEventListener('change',refresh);
        var presets={blue:{font_family:'Inter',primary_color:'#1769F6',secondary_color:'#7A4DF5',sidebar_bg:'#031B42',sidebar_bg_2:'#074E91',sidebar_text:'#DCE8F7',sidebar_active:'#1769F6',sidebar_active_text:'#FFFFFF',topbar_bg:'#FFFFFF',page_bg:'#F4F7FB',card_bg:'#FFFFFF',heading_color:'#10213D',text_color:'#344054',secondary_text:'#667085',muted_text:'#98A2B3',border_color:'#E5EAF2',input_bg:'#FFFFFF',input_text:'#26364F',input_border:'#DFE6EF',input_focus:'#1769F6'},indigo:{font_family:'Poppins',primary_color:'#5B5CE2',secondary_color:'#8A5CF6',sidebar_bg:'#171A3A',sidebar_bg_2:'#292F67',sidebar_text:'#E8E9FF',sidebar_active:'#6869F2',sidebar_active_text:'#FFFFFF',topbar_bg:'#FFFFFF',page_bg:'#F5F5FB',card_bg:'#FFFFFF',heading_color:'#20213A',text_color:'#3F405A',secondary_text:'#6E7089',muted_text:'#9C9DB0',border_color:'#E5E5F1',input_bg:'#FFFFFF',input_text:'#33344F',input_border:'#DDDDEA',input_focus:'#5B5CE2'},teal:{font_family:'Nunito',primary_color:'#0F9D91',secondary_color:'#2D72D9',sidebar_bg:'#073B3A',sidebar_bg_2:'#086A65',sidebar_text:'#E3FAF8',sidebar_active:'#10B7A7',sidebar_active_text:'#FFFFFF',topbar_bg:'#FFFFFF',page_bg:'#F2F8F7',card_bg:'#FFFFFF',heading_color:'#123C3A',text_color:'#315654',secondary_text:'#62817F',muted_text:'#91A7A5',border_color:'#DDEAE8',input_bg:'#FFFFFF',input_text:'#244A47',input_border:'#D5E5E2',input_focus:'#0F9D91'}};
        document.querySelectorAll('[data-preset]').forEach(function(btn){btn.addEventListener('click',function(){var p=presets[btn.getAttribute('data-preset')];if(!p||!form)return;Object.keys(p).forEach(function(name){var el=field(name);if(el){el.value=p[name];var picker=el.parentNode.querySelector('input[type=color]');if(picker)picker.value=p[name]}});refresh()})});
        var restore=document.getElementById('restoreTheme');if(restore)restore.addEventListener('click',function(){if(confirm('Restore the complete default theme?'))document.getElementById('resetThemeForm').submit()});
        refresh();
    })();
    </script>

    <?php include '../includes/platform-footer.php'; ?>
