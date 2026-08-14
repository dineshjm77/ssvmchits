<?php
require_once __DIR__ . '/_bootstrap.php';

$pageTitle = 'Roles';
$pageHeading = 'Roles';
$businessId = business_current_id();
$error = '';
$editId = max(0, (int)($_GET['edit'] ?? 0));
$roleForm = ['id' => 0, 'role_name' => '', 'description' => '', 'is_system_role' => 0, 'status' => 1];

if ($editId > 0) {
    $roleForm = settings_require_role($pdo, $editId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        settings_verify_csrf();
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'save') {
            $id = max(0, (int)($_POST['id'] ?? 0));
            business_require_permission($pdo, $id > 0 ? 'roles.edit' : 'roles.create');
            $name = trim((string)($_POST['role_name'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $status = !empty($_POST['status']) ? 1 : 0;

            if ($name === '') {
                throw new RuntimeException('Role name is required.');
            }

            $duplicate = (int)settings_scalar($pdo, 'SELECT COUNT(*) FROM roles WHERE business_id = ? AND role_name = ? AND id <> ?', [$businessId, $name, $id]);
            if ($duplicate > 0) {
                throw new RuntimeException('A role with this name already exists.');
            }

            if ($id > 0) {
                $existing = settings_require_role($pdo, $id);
                if ((int)$existing['is_system_role'] === 1 && $name !== $existing['role_name']) {
                    throw new RuntimeException('A system role cannot be renamed.');
                }
                $pdo->prepare('UPDATE roles SET role_name = ?, description = ?, status = ?, updated_at = NOW() WHERE id = ? AND business_id = ?')
                    ->execute([$name, $description ?: null, $status, $id, $businessId]);
                settings_flash('success', 'Role updated successfully.');
            } else {
                $pdo->prepare('INSERT INTO roles (business_id, role_name, description, is_system_role, status, created_at, updated_at) VALUES (?, ?, ?, 0, ?, NOW(), NOW())')
                    ->execute([$businessId, $name, $description ?: null, $status]);
                $id = (int)$pdo->lastInsertId();
                settings_flash('success', 'Role created. Assign permissions to complete the role.');
            }

            settings_redirect('role-permissions.php?role_id=' . $id);
        }

        if ($action === 'status') {
            business_require_permission($pdo, 'roles.status');
            $id = max(0, (int)($_POST['id'] ?? 0));
            $role = settings_require_role($pdo, $id);
            $newStatus = (int)$role['status'] === 1 ? 0 : 1;

            if ($newStatus === 0) {
                $activeUsers = (int)settings_scalar($pdo, "SELECT COUNT(*) FROM users WHERE business_id = ? AND role_id = ? AND status = 'Active'", [$businessId, $id]);
                if ($activeUsers > 0) {
                    throw new RuntimeException('Reassign or deactivate the active users before disabling this role.');
                }
            }

            $pdo->prepare('UPDATE roles SET status = ?, updated_at = NOW() WHERE id = ? AND business_id = ?')->execute([$newStatus, $id, $businessId]);
            settings_flash('success', 'Role status updated.');
            settings_redirect('roles.php');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$roles = settings_business_roles($pdo, false);
include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>
    <main class="business-page-content">
        <section class="settings-page-head"><div><h1>Roles</h1><p>Create roles and assign action-level permissions for branch users and all-branch managers.</p></div><div class="settings-actions"><a href="index.php" class="settings-btn"><i class="bi bi-arrow-left"></i> Settings</a></div></section>
        <?php if ($error !== ''): ?><div class="settings-alert error"><i class="bi bi-exclamation-circle-fill"></i><?= settings_escape($error) ?></div><?php endif; ?>
        <?php if ($settingsFlash): ?><div class="settings-alert <?= $settingsFlash['type'] === 'success' ? 'success' : 'error' ?>"><?= settings_escape($settingsFlash['message']) ?></div><?php endif; ?>

        <section class="settings-layout">
            <article class="settings-card">
                <div class="settings-card-head"><div><h2>Business Roles</h2><p>Roles belong only to <?= settings_escape($_SESSION['business_name']) ?>.</p></div></div>
                <div class="settings-table-wrap"><table class="settings-table"><thead><tr><th>Role</th><th>Users</th><th>Permissions</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                <?php if ($roles): foreach ($roles as $role): ?>
                    <tr>
                        <td><div class="settings-name-cell"><span class="settings-name-icon"><i class="bi bi-person-badge-fill"></i></span><div><strong><?= settings_escape($role['role_name']) ?></strong><span><?= settings_escape($role['description'] ?: ((int)$role['is_system_role'] ? 'System role' : 'Custom role')) ?></span></div></div></td>
                        <td><?= number_format((int)$role['user_count']) ?></td><td><?= number_format((int)$role['permission_count']) ?></td>
                        <td><span class="settings-badge <?= (int)$role['status'] === 1 ? 'active' : 'inactive' ?>"><?= (int)$role['status'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                        <td><div class="settings-row-actions"><a class="settings-icon-btn" href="?edit=<?= (int)$role['id'] ?>" title="Edit"><i class="bi bi-pencil-square"></i></a><a class="settings-icon-btn" href="role-permissions.php?role_id=<?= (int)$role['id'] ?>" title="Permissions"><i class="bi bi-shield-check"></i></a><form method="post" onsubmit="return confirm('Change this role status?')"><input type="hidden" name="csrf_token" value="<?= settings_escape($settingsCsrfToken) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$role['id'] ?>"><button class="settings-icon-btn" type="submit"><i class="bi bi-power"></i></button></form></div></td>
                    </tr>
                <?php endforeach; else: ?><tr><td colspan="5"><div class="settings-empty"><i class="bi bi-person-badge"></i><strong>No roles</strong><span>Create the first role.</span></div></td></tr><?php endif; ?>
                </tbody></table></div>
            </article>

            <aside class="settings-card" id="roleForm"><div class="settings-card-head"><div><h2><?= $roleForm['id'] ? 'Edit Role' : 'Create Role' ?></h2><p>After saving, assign permissions to this role.</p></div></div>
                <form method="post"><input type="hidden" name="csrf_token" value="<?= settings_escape($settingsCsrfToken) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$roleForm['id'] ?>">
                    <div class="settings-form-section"><div class="settings-form-grid">
                        <div class="settings-field full"><label>Role Name <b>*</b></label><input name="role_name" maxlength="100" value="<?= settings_escape($roleForm['role_name']) ?>" <?= (int)$roleForm['is_system_role'] === 1 ? 'readonly' : '' ?> required></div>
                        <div class="settings-field full"><label>Description</label><textarea name="description"><?= settings_escape($roleForm['description']) ?></textarea></div>
                        <label class="settings-checkbox-row full"><input type="checkbox" name="status" value="1" <?= (int)$roleForm['status'] === 1 ? 'checked' : '' ?>> Active role</label>
                    </div></div>
                    <div class="settings-form-actions"><?php if ($roleForm['id']): ?><a href="roles.php" class="settings-btn">Cancel</a><?php endif; ?><button class="settings-btn primary" type="submit"><i class="bi bi-arrow-right-circle"></i><?= $roleForm['id'] ? 'Update & Permissions' : 'Create & Assign Permissions' ?></button></div>
                </form>
            </aside>
        </section>
    </main>
    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
