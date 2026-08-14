<?php
require_once __DIR__ . '/_bootstrap.php';

$pageTitle = 'Role Permissions';
$pageHeading = 'Role Permissions';
$roleId = max(0, (int)($_GET['role_id'] ?? $_POST['role_id'] ?? 0));

if ($roleId <= 0) {
    settings_flash('error', 'Select a role.');
    settings_redirect('roles.php');
}

$role = settings_require_role($pdo, $roleId);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        settings_verify_csrf();
        business_require_permission($pdo, 'roles.manage_permissions');
        $selected = array_values(array_unique(array_map('intval', $_POST['permissions'] ?? [])));
        $validIds = [];

        if ($selected) {
            $placeholders = implode(',', array_fill(0, count($selected), '?'));
            $statement = $pdo->prepare("SELECT id FROM permissions WHERE id IN ($placeholders)");
            $statement->execute($selected);
            $validIds = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
        }

        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$roleId]);
        $insert = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id, access_value) VALUES (?, ?, 1)');
        foreach ($validIds as $permissionId) {
            $insert->execute([$roleId, $permissionId]);
        }
        $pdo->commit();
        settings_clear_permission_cache();
        settings_flash('success', 'Permissions saved for ' . $role['role_name'] . '.');
        settings_redirect('role-permissions.php?role_id=' . $roleId);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    }
}

$permissions = settings_rows($pdo, 'SELECT id, module_name, permission_key FROM permissions ORDER BY module_name, permission_key');
$selectedRows = settings_rows($pdo, 'SELECT permission_id FROM role_permissions WHERE role_id = ? AND access_value = 1', [$roleId]);
$selectedIds = array_map(static fn($row) => (int)$row['permission_id'], $selectedRows);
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
        <section class="settings-page-head"><div><h1><?= settings_escape($role['role_name']) ?> Permissions</h1><p>Select the pages and actions available to users assigned to this role.</p></div><div class="settings-actions"><a href="roles.php" class="settings-btn"><i class="bi bi-arrow-left"></i> Roles</a></div></section>
        <?php if ($error !== ''): ?><div class="settings-alert error"><?= settings_escape($error) ?></div><?php endif; ?>
        <?php if ($settingsFlash): ?><div class="settings-alert <?= $settingsFlash['type'] === 'success' ? 'success' : 'error' ?>"><?= settings_escape($settingsFlash['message']) ?></div><?php endif; ?>

        <form method="post" class="settings-card"><input type="hidden" name="csrf_token" value="<?= settings_escape($settingsCsrfToken) ?>"><input type="hidden" name="role_id" value="<?= $roleId ?>">
            <div class="settings-card-head">
                <div>
                    <h2>Permission Matrix</h2>
                    <p>Business administrators always retain full access and are not restricted by this matrix.</p>
                </div>

                <div class="settings-actions">
                    <button class="settings-btn" type="button" id="selectAllPermissions">
                        <i class="bi bi-check2-square"></i>
                        Select All
                    </button>

                    <button class="settings-btn" type="button" id="clearAllPermissions">
                        <i class="bi bi-square"></i>
                        Clear All
                    </button>

                    <button class="settings-btn primary" type="submit">
                        <i class="bi bi-check2-circle"></i>
                        Save Permissions
                    </button>
                </div>
            </div>
            <div class="settings-form-section">
                <?php foreach ($grouped as $module => $modulePermissions): ?>
                    <section class="permission-module">
                        <div class="permission-module-head"><strong><?= settings_escape($module) ?></strong><label><input type="checkbox" class="select-module"> Select module</label></div>
                        <div class="permission-list">
                            <?php foreach ($modulePermissions as $permission): $key = $permission['permission_key']; ?>
                                <label class="permission-item"><input type="checkbox" name="permissions[]" value="<?= (int)$permission['id'] ?>" <?= in_array((int)$permission['id'], $selectedIds, true) ? 'checked' : '' ?>><span><strong><?= settings_escape($labels[$module][$key] ?? ucwords(str_replace(['.', '_'], ' ', $key))) ?></strong><small><?= settings_escape($key) ?></small></span></label>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
            <div class="settings-form-actions"><a href="roles.php" class="settings-btn">Cancel</a><button class="settings-btn primary" type="submit"><i class="bi bi-shield-check"></i> Save Permissions</button></div>
        </form>
    </main>
    <script>
        document.querySelectorAll('.select-module').forEach(function (toggle) {
            var moduleBox = toggle.closest('.permission-module');
            var permissionInputs = moduleBox.querySelectorAll('input[name="permissions[]"]');

            function syncModuleToggle() {
                var checkedCount = moduleBox.querySelectorAll('input[name="permissions[]"]:checked').length;
                toggle.checked = permissionInputs.length > 0 && checkedCount === permissionInputs.length;
                toggle.indeterminate = checkedCount > 0 && checkedCount < permissionInputs.length;
            }

            toggle.addEventListener('change', function () {
                permissionInputs.forEach(function (item) {
                    item.checked = toggle.checked;
                });
                syncModuleToggle();
            });

            permissionInputs.forEach(function (item) {
                item.addEventListener('change', syncModuleToggle);
            });

            syncModuleToggle();
        });

        var selectAllButton = document.getElementById('selectAllPermissions');
        var clearAllButton = document.getElementById('clearAllPermissions');

        if (selectAllButton) {
            selectAllButton.addEventListener('click', function () {
                document.querySelectorAll('input[name="permissions[]"]').forEach(function (item) {
                    item.checked = true;
                    item.dispatchEvent(new Event('change'));
                });
            });
        }

        if (clearAllButton) {
            clearAllButton.addEventListener('click', function () {
                document.querySelectorAll('input[name="permissions[]"]').forEach(function (item) {
                    item.checked = false;
                    item.dispatchEvent(new Event('change'));
                });
            });
        }
    </script>
    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
