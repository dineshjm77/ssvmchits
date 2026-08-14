<?php
require_once __DIR__ . '/_bootstrap.php';

$pageTitle = 'Users';
$pageHeading = 'Users';
$businessId = business_current_id();
$error = '';
$editId = max(0, (int)($_GET['edit'] ?? 0));
$branches = settings_business_branches($pdo, true);
$roles = settings_business_roles($pdo, true);

$userForm = [
    'id' => 0, 'branch_id' => null, 'role_id' => null, 'is_business_admin' => 0,
    'can_access_all_branches' => 0, 'name' => '', 'username' => '', 'email' => '',
    'mobile' => '', 'status' => 'Active',
];

if ($editId > 0) {
    $userForm = settings_row($pdo, 'SELECT * FROM users WHERE id = ? AND business_id = ? LIMIT 1', [$editId, $businessId]);
    if (!$userForm) {
        settings_flash('error', 'User not found.');
        settings_redirect('users.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        settings_verify_csrf();
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'save') {
            $id = max(0, (int)($_POST['id'] ?? 0));
            business_require_permission($pdo, $id > 0 ? 'users.edit' : 'users.create');
            $name = trim((string)($_POST['name'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $mobile = trim((string)($_POST['mobile'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $roleId = max(0, (int)($_POST['role_id'] ?? 0));
            $accessMode = (string)($_POST['access_mode'] ?? 'specific_branch');
            $branchId = max(0, (int)($_POST['branch_id'] ?? 0));
            $status = ($_POST['status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

            if ($name === '' || $username === '') {
                throw new RuntimeException('Name and username are required.');
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Enter a valid email address.');
            }
            if ($id === 0 && strlen($password) < 8) {
                throw new RuntimeException('A new user password must contain at least 8 characters.');
            }
            if ($id > 0 && $password !== '') {
                business_require_permission($pdo, 'users.reset_password');
            }
            if ($password !== '' && strlen($password) < 8) {
                throw new RuntimeException('The password must contain at least 8 characters.');
            }

            $isAdmin = $accessMode === 'business_admin' ? 1 : 0;
            $allBranches = in_array($accessMode, ['business_admin', 'all_branches'], true) ? 1 : 0;
            $storedBranchId = null;

            if ($accessMode === 'specific_branch') {
                if ($branchId <= 0) {
                    throw new RuntimeException('Select a branch for a branch-specific user.');
                }
                settings_require_branch($pdo, $branchId);
                $storedBranchId = $branchId;
            }

            if (!$isAdmin) {
                if ($roleId <= 0) {
                    throw new RuntimeException('Select a role.');
                }
                $role = settings_require_role($pdo, $roleId);
                if ((int)$role['status'] !== 1) {
                    throw new RuntimeException('The selected role is inactive.');
                }
            } else {
                $roleId = $roleId > 0 ? $roleId : null;
                if ($roleId) {
                    settings_require_role($pdo, (int)$roleId);
                }
            }

            $duplicate = (int)settings_scalar($pdo, '
                SELECT COUNT(*) FROM users
                WHERE business_id = ? AND id <> ? AND (
                    username = ? OR (? <> \'\' AND email = ?) OR (? <> \'\' AND mobile = ?)
                )
            ', [$businessId, $id, $username, $email, $email, $mobile, $mobile]);
            if ($duplicate > 0) {
                throw new RuntimeException('Username, email or mobile is already used in this business.');
            }

            if ($id > 0) {
                $existing = settings_row($pdo, 'SELECT * FROM users WHERE id = ? AND business_id = ?', [$id, $businessId]);
                if (!$existing) {
                    throw new RuntimeException('User not found.');
                }
                if ($id === business_current_user_id() && $status !== 'Active') {
                    throw new RuntimeException('You cannot deactivate your own account.');
                }

                $sql = '
                    UPDATE users SET branch_id = ?, role_id = ?, is_business_admin = ?,
                        can_access_all_branches = ?, name = ?, username = ?, email = ?, mobile = ?,
                        status = ?, updated_by = ?, updated_at = NOW()
                ';
                $params = [$storedBranchId, $roleId, $isAdmin, $allBranches, $name, $username, $email ?: null, $mobile ?: null, $status, business_current_user_id()];
                if ($password !== '') {
                    $sql .= ', password = ? ';
                    $params[] = password_hash($password, PASSWORD_DEFAULT);
                }
                $sql .= ' WHERE id = ? AND business_id = ? ';
                $params[] = $id; $params[] = $businessId;
                $pdo->prepare($sql)->execute($params);
                settings_flash('success', 'User updated successfully.');
            } else {
                $pdo->prepare('
                    INSERT INTO users
                    (business_id, branch_id, role_id, is_business_admin, can_access_all_branches,
                     name, username, email, mobile, password, status, created_by, updated_by, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ')->execute([
                    $businessId, $storedBranchId, $roleId, $isAdmin, $allBranches,
                    $name, $username, $email ?: null, $mobile ?: null,
                    password_hash($password, PASSWORD_DEFAULT), $status,
                    business_current_user_id(), business_current_user_id(),
                ]);
                settings_flash('success', 'User created successfully.');
            }
            settings_redirect('users.php');
        }

        if ($action === 'status') {
            business_require_permission($pdo, 'users.status');
            $id = max(0, (int)($_POST['id'] ?? 0));
            $user = settings_row($pdo, 'SELECT id, name, status FROM users WHERE id = ? AND business_id = ?', [$id, $businessId]);
            if (!$user) {
                throw new RuntimeException('User not found.');
            }
            if ($id === business_current_user_id()) {
                throw new RuntimeException('You cannot change your own status.');
            }
            $newStatus = $user['status'] === 'Active' ? 'Inactive' : 'Active';
            $pdo->prepare('UPDATE users SET status = ?, updated_by = ?, updated_at = NOW() WHERE id = ? AND business_id = ?')->execute([$newStatus, business_current_user_id(), $id, $businessId]);
            settings_flash('success', 'User status changed to ' . $newStatus . '.');
            settings_redirect('users.php');
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$users = settings_rows($pdo, '
    SELECT u.*, br.branch_name, r.role_name
    FROM users u
    LEFT JOIN branches br ON br.id = u.branch_id
    LEFT JOIN roles r ON r.id = u.role_id
    WHERE u.business_id = ?
    ORDER BY u.is_business_admin DESC, u.id DESC
', [$businessId]);

$accessMode = !empty($userForm['is_business_admin']) ? 'business_admin' : (!empty($userForm['can_access_all_branches']) ? 'all_branches' : 'specific_branch');
include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>
    <main class="business-page-content">
        <section class="settings-page-head"><div><h1>Users</h1><p>Assign each user a role and either one branch, all branches, or full business administrator access.</p></div><div class="settings-actions"><a href="index.php" class="settings-btn"><i class="bi bi-arrow-left"></i> Settings</a></div></section>
        <?php if ($error !== ''): ?><div class="settings-alert error"><?= settings_escape($error) ?></div><?php endif; ?>
        <?php if ($settingsFlash): ?><div class="settings-alert <?= $settingsFlash['type'] === 'success' ? 'success' : 'error' ?>"><?= settings_escape($settingsFlash['message']) ?></div><?php endif; ?>

        <section class="settings-layout">
            <article class="settings-card"><div class="settings-card-head"><div><h2>Business Users</h2><p>Users and customers are unlimited; only branch capacity is limited.</p></div></div><div class="settings-table-wrap"><table class="settings-table"><thead><tr><th>User</th><th>Role</th><th>Branch Access</th><th>Status</th><th>Actions</th></tr></thead><tbody>
            <?php if ($users): foreach ($users as $user): ?>
                <tr><td><div class="settings-name-cell"><span class="settings-name-icon"><i class="bi bi-person-fill"></i></span><div><strong><?= settings_escape($user['name']) ?></strong><span><?= settings_escape($user['username']) ?></span></div></div></td><td><?= settings_escape($user['role_name'] ?: ((int)$user['is_business_admin'] ? 'Business Administrator' : '—')) ?></td><td><?php if ((int)$user['is_business_admin']): ?><span class="settings-badge info">Business Admin</span><?php elseif ((int)$user['can_access_all_branches']): ?><span class="settings-badge info">All Branches</span><?php else: ?><?= settings_escape($user['branch_name'] ?: 'No branch') ?><?php endif; ?></td><td><span class="settings-badge <?= strtolower($user['status']) ?>"><?= settings_escape($user['status']) ?></span></td><td><div class="settings-row-actions"><a class="settings-icon-btn" href="?edit=<?= (int)$user['id'] ?>"><i class="bi bi-pencil-square"></i></a><?php if ((int)$user['id'] !== business_current_user_id()): ?><form method="post" onsubmit="return confirm('Change this user status?')"><input type="hidden" name="csrf_token" value="<?= settings_escape($settingsCsrfToken) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$user['id'] ?>"><button class="settings-icon-btn" type="submit"><i class="bi bi-power"></i></button></form><?php endif; ?></div></td></tr>
            <?php endforeach; else: ?><tr><td colspan="5"><div class="settings-empty"><i class="bi bi-people"></i><strong>No users</strong><span>Create the first user.</span></div></td></tr><?php endif; ?>
            </tbody></table></div></article>

            <aside class="settings-card" id="userForm"><div class="settings-card-head"><div><h2><?= $userForm['id'] ? 'Edit User' : 'Create User' ?></h2><p>Password is required only for a new user.</p></div></div><form method="post"><input type="hidden" name="csrf_token" value="<?= settings_escape($settingsCsrfToken) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$userForm['id'] ?>"><div class="settings-form-section"><div class="settings-form-grid">
                <div class="settings-field full"><label>Full Name <b>*</b></label><input name="name" value="<?= settings_escape($userForm['name']) ?>" required></div>
                <div class="settings-field"><label>Username <b>*</b></label><input name="username" value="<?= settings_escape($userForm['username']) ?>" required></div>
                <div class="settings-field"><label>Password <?= $userForm['id'] ? '' : '<b>*</b>' ?></label><input type="password" name="password" minlength="8" <?= $userForm['id'] ? '' : 'required' ?>><small><?= $userForm['id'] ? 'Leave blank to keep the existing password.' : 'Minimum 8 characters.' ?></small></div>
                <div class="settings-field"><label>Email</label><input type="email" name="email" value="<?= settings_escape($userForm['email']) ?>"></div>
                <div class="settings-field"><label>Mobile</label><input name="mobile" value="<?= settings_escape($userForm['mobile']) ?>"></div>
                <div class="settings-field full"><label>Access Type <b>*</b></label><select id="access_mode" name="access_mode"><option value="specific_branch" <?= $accessMode === 'specific_branch' ? 'selected' : '' ?>>Specific Branch User</option><option value="all_branches" <?= $accessMode === 'all_branches' ? 'selected' : '' ?>>All Branches Manager</option><option value="business_admin" <?= $accessMode === 'business_admin' ? 'selected' : '' ?>>Business Administrator</option></select></div>
                <div class="settings-field" id="branchField"><label>Assigned Branch</label><select name="branch_id"><option value="0">Select branch</option><?php foreach ($branches as $branch): ?><option value="<?= (int)$branch['id'] ?>" <?= (int)$userForm['branch_id'] === (int)$branch['id'] ? 'selected' : '' ?>><?= settings_escape($branch['branch_name']) ?></option><?php endforeach; ?></select></div>
                <div class="settings-field"><label>Role</label><select name="role_id"><option value="0">Select role</option><?php foreach ($roles as $role): ?><option value="<?= (int)$role['id'] ?>" <?= (int)$userForm['role_id'] === (int)$role['id'] ? 'selected' : '' ?>><?= settings_escape($role['role_name']) ?></option><?php endforeach; ?></select></div>
                <div class="settings-field full"><label>Status</label><select name="status"><option value="Active" <?= $userForm['status'] === 'Active' ? 'selected' : '' ?>>Active</option><option value="Inactive" <?= $userForm['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
            </div></div><div class="settings-form-actions"><?php if ($userForm['id']): ?><a href="users.php" class="settings-btn">Cancel</a><?php endif; ?><button class="settings-btn primary" type="submit"><i class="bi bi-check2-circle"></i><?= $userForm['id'] ? 'Update User' : 'Create User' ?></button></div></form></aside>
        </section>
    </main>
    <script>function updateBranchField(){var mode=document.getElementById('access_mode');var field=document.getElementById('branchField');if(mode&&field){field.style.display=mode.value==='specific_branch'?'block':'none';}}document.getElementById('access_mode')?.addEventListener('change',updateBranchField);updateBranchField();</script>
    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
