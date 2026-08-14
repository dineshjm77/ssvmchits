<?php
require_once __DIR__ . '/_bootstrap.php';

$pageTitle = 'Permissions';
$pageHeading = 'Permissions';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        settings_verify_csrf();
        business_require_permission($pdo, 'permissions.sync');
        settings_sync_permissions($pdo);
        settings_flash('success', 'Default permissions synchronized successfully.');
        settings_redirect('permissions.php');
    } catch (Throwable $exception) {
        settings_flash('error', $exception->getMessage());
        settings_redirect('permissions.php');
    }
}

$permissions = settings_rows($pdo, 'SELECT id, module_name, permission_key FROM permissions ORDER BY module_name, permission_key');
$grouped = [];
foreach ($permissions as $permission) {
    $grouped[$permission['module_name'] ?: 'Other'][] = $permission;
}
$labels = settings_default_permissions();

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>
    <main class="business-page-content">
        <section class="settings-page-head"><div><h1>Permissions</h1><p>This catalogue is assigned to business roles. Permission creation is centralized to avoid cross-business permission conflicts.</p></div><div class="settings-actions"><a href="index.php" class="settings-btn"><i class="bi bi-arrow-left"></i> Settings</a><form method="post"><input type="hidden" name="csrf_token" value="<?= settings_escape($settingsCsrfToken) ?>"><button class="settings-btn primary" type="submit"><i class="bi bi-arrow-repeat"></i> Sync Defaults</button></form></div></section>
        <?php if ($settingsFlash): ?><div class="settings-alert <?= $settingsFlash['type'] === 'success' ? 'success' : 'error' ?>"><?= settings_escape($settingsFlash['message']) ?></div><?php endif; ?>
        <section class="settings-card"><div class="settings-card-head"><div><h2>Permission Catalogue</h2><p><?= count($permissions) ?> permission keys are available for role assignment.</p></div><a href="roles.php" class="settings-btn"><i class="bi bi-person-badge"></i> Roles</a></div><div class="settings-form-section">
            <?php foreach ($grouped as $module => $modulePermissions): ?><section class="permission-module"><div class="permission-module-head"><strong><?= settings_escape($module) ?></strong><span class="settings-badge info"><?= count($modulePermissions) ?> permissions</span></div><div class="permission-list"><?php foreach ($modulePermissions as $permission): $key=$permission['permission_key']; ?><div class="permission-item"><i class="bi bi-shield-check" style="color:var(--primary)"></i><span><strong><?= settings_escape($labels[$module][$key] ?? ucwords(str_replace(['.', '_'], ' ', $key))) ?></strong><small><?= settings_escape($key) ?></small></span></div><?php endforeach; ?></div></section><?php endforeach; ?>
        </div></section>
    </main>
    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
