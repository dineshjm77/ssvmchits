<?php
require_once __DIR__ . '/_bootstrap.php';

$pageTitle = 'Branch Settings';
$pageHeading = 'Branch Settings';
$businessId = business_current_id();
$error = '';
$editId = max(0, (int)($_GET['edit'] ?? 0));

$branchForm = [
    'id' => 0,
    'branch_code' => '',
    'branch_name' => '',
    'mobile' => '',
    'address' => '',
    'city' => '',
    'state' => '',
    'pincode' => '',
    'status' => 'Active',
];

if ($editId > 0) {
    $branchForm = settings_require_branch($pdo, $editId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        settings_verify_csrf();
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'save') {
            $id = max(0, (int)($_POST['id'] ?? 0));
            business_require_permission($pdo, $id > 0 ? 'branches.edit' : 'branches.create');
            $branchCode = strtoupper(trim((string)($_POST['branch_code'] ?? '')));
            $branchName = trim((string)($_POST['branch_name'] ?? ''));
            $mobile = trim((string)($_POST['mobile'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $city = trim((string)($_POST['city'] ?? ''));
            $state = trim((string)($_POST['state'] ?? ''));
            $pincode = trim((string)($_POST['pincode'] ?? ''));
            $status = ($_POST['status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

            if ($branchCode === '' || $branchName === '') {
                throw new RuntimeException('Branch code and branch name are required.');
            }

            if ($id > 0) {
                settings_require_branch($pdo, $id);
                $statement = $pdo->prepare('
                    UPDATE branches
                    SET branch_code = ?, branch_name = ?, mobile = ?, address = ?, city = ?,
                        state = ?, pincode = ?, status = ?, updated_by = ?, updated_at = NOW()
                    WHERE id = ? AND business_id = ?
                ');
                $statement->execute([
                    $branchCode, $branchName, $mobile ?: null, $address ?: null, $city ?: null,
                    $state ?: null, $pincode ?: null, $status, business_current_user_id(),
                    $id, $businessId,
                ]);
                settings_flash('success', 'Branch updated successfully.');
            } else {
                $pdo->beginTransaction();
                $business = settings_row($pdo, 'SELECT id, max_branch, status FROM businesses WHERE id = ? FOR UPDATE', [$businessId]);

                if (!$business || $business['status'] !== 'Active') {
                    throw new RuntimeException('The business is inactive. A branch cannot be created.');
                }

                $currentCount = (int)settings_scalar($pdo, 'SELECT COUNT(*) FROM branches WHERE business_id = ?', [$businessId]);
                $maxBranch = $business['max_branch'] !== null ? (int)$business['max_branch'] : null;

                if ($maxBranch !== null && $maxBranch > 0 && $currentCount >= $maxBranch) {
                    throw new RuntimeException('Branch creation limit reached for this business.');
                }

                $statement = $pdo->prepare('
                    INSERT INTO branches
                    (business_id, branch_code, branch_name, mobile, address, city, state, pincode,
                     status, created_by, updated_by, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ');
                $statement->execute([
                    $businessId, $branchCode, $branchName, $mobile ?: null, $address ?: null,
                    $city ?: null, $state ?: null, $pincode ?: null, $status,
                    business_current_user_id(), business_current_user_id(),
                ]);
                $pdo->commit();
                settings_flash('success', 'Branch created successfully.');
            }

            settings_redirect('branches.php');
        }

        if ($action === 'status') {
            business_require_permission($pdo, 'branches.status');
            $id = max(0, (int)($_POST['id'] ?? 0));
            $branch = settings_require_branch($pdo, $id);
            $newStatus = $branch['status'] === 'Active' ? 'Inactive' : 'Active';

            if ($newStatus === 'Inactive' && $id === business_current_branch_id()) {
                throw new RuntimeException('Switch to another branch before deactivating the current branch.');
            }

            $pdo->prepare('UPDATE branches SET status = ?, updated_by = ?, updated_at = NOW() WHERE id = ? AND business_id = ?')
                ->execute([$newStatus, business_current_user_id(), $id, $businessId]);
            settings_flash('success', 'Branch status changed to ' . $newStatus . '.');
            settings_redirect('branches.php');
        }
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = ((string)$exception->getCode() === '23000')
            ? 'The branch code or branch name already exists in this business.'
            : $exception->getMessage();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    }
}

$business = settings_row($pdo, 'SELECT business_name, max_branch FROM businesses WHERE id = ?', [$businessId]);
$branches = settings_rows($pdo, '
    SELECT br.*,
           (SELECT COUNT(*) FROM users u WHERE u.business_id = br.business_id AND u.branch_id = br.id) AS user_count,
           (SELECT COUNT(*) FROM customers c WHERE c.business_id = br.business_id AND c.branch_id = br.id) AS customer_count
    FROM branches br
    WHERE br.business_id = ?
    ORDER BY br.id DESC
', [$businessId]);
$currentCount = count($branches);
$maxBranch = $business['max_branch'] !== null ? (int)$business['max_branch'] : null;

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>
<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>
    <main class="business-page-content">
        <section class="settings-page-head">
            <div>
                <h1>Branches</h1>
                <p>Create branches for this business. The platform-assigned maximum branch limit is still enforced.</p>
            </div>
            <div class="settings-actions"><a href="index.php" class="settings-btn"><i class="bi bi-arrow-left"></i> Settings</a></div>
        </section>

        <?php if ($error !== ''): ?><div class="settings-alert error"><i class="bi bi-exclamation-circle-fill"></i><?= settings_escape($error) ?></div><?php endif; ?>
        <?php if ($settingsFlash): ?><div class="settings-alert <?= $settingsFlash['type'] === 'success' ? 'success' : 'error' ?>"><?= settings_escape($settingsFlash['message']) ?></div><?php endif; ?>

        <section class="settings-layout">
            <article class="settings-card">
                <div class="settings-card-head"><div><h2>Branch List</h2><p><?= $currentCount ?> branch(es) created<?= $maxBranch ? ' from a limit of ' . $maxBranch : '' ?>.</p></div></div>
                <div class="settings-table-wrap">
                    <table class="settings-table">
                        <thead><tr><th>Branch</th><th>Location</th><th>Users</th><th>Customers</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if ($branches): foreach ($branches as $branch): ?>
                            <tr>
                                <td><div class="settings-name-cell"><span class="settings-name-icon"><i class="bi bi-diagram-3-fill"></i></span><div><strong><?= settings_escape($branch['branch_name']) ?></strong><span><?= settings_escape($branch['branch_code']) ?></span></div></div></td>
                                <td><?= settings_escape(trim(($branch['city'] ?: '') . (($branch['city'] && $branch['state']) ? ', ' : '') . ($branch['state'] ?: '')) ?: '—') ?></td>
                                <td><?= number_format((int)$branch['user_count']) ?></td>
                                <td><?= number_format((int)$branch['customer_count']) ?></td>
                                <td><span class="settings-badge <?= strtolower($branch['status']) ?>"><?= settings_escape($branch['status']) ?></span></td>
                                <td><div class="settings-row-actions">
                                    <a class="settings-icon-btn" href="?edit=<?= (int)$branch['id'] ?>" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                    <form method="post" onsubmit="return confirm('Change this branch status?')"><input type="hidden" name="csrf_token" value="<?= settings_escape($settingsCsrfToken) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$branch['id'] ?>"><button class="settings-icon-btn" type="submit"><i class="bi bi-power"></i></button></form>
                                </div></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="6"><div class="settings-empty"><i class="bi bi-diagram-3"></i><strong>No branches</strong><span>Create the first branch using the form.</span></div></td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <aside class="settings-card">
                <div class="settings-card-head"><div><h2><?= $branchForm['id'] ? 'Edit Branch' : 'Add Branch' ?></h2><p>Branch capacity: <?= $maxBranch ? $currentCount . ' / ' . $maxBranch : $currentCount . ' / Unlimited' ?></p></div></div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= settings_escape($settingsCsrfToken) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$branchForm['id'] ?>">
                    <div class="settings-form-section"><div class="settings-form-grid">
                        <div class="settings-field"><label>Branch Code <b>*</b></label><input name="branch_code" maxlength="50" value="<?= settings_escape($branchForm['branch_code']) ?>" required></div>
                        <div class="settings-field"><label>Branch Name <b>*</b></label><input name="branch_name" maxlength="150" value="<?= settings_escape($branchForm['branch_name']) ?>" required></div>
                        <div class="settings-field"><label>Mobile</label><input name="mobile" maxlength="20" value="<?= settings_escape($branchForm['mobile']) ?>"></div>
                        <div class="settings-field"><label>Status</label><select name="status"><option value="Active" <?= $branchForm['status'] === 'Active' ? 'selected' : '' ?>>Active</option><option value="Inactive" <?= $branchForm['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
                        <div class="settings-field full"><label>Address</label><textarea name="address"><?= settings_escape($branchForm['address']) ?></textarea></div>
                        <div class="settings-field"><label>City</label><input name="city" value="<?= settings_escape($branchForm['city']) ?>"></div>
                        <div class="settings-field"><label>State</label><input name="state" value="<?= settings_escape($branchForm['state']) ?>"></div>
                        <div class="settings-field full"><label>Pincode</label><input name="pincode" maxlength="20" value="<?= settings_escape($branchForm['pincode']) ?>"></div>
                    </div></div>
                    <div class="settings-form-actions"><?php if ($branchForm['id']): ?><a href="branches.php" class="settings-btn">Cancel</a><?php endif; ?><button class="settings-btn primary" type="submit"><i class="bi bi-check2-circle"></i><?= $branchForm['id'] ? 'Update Branch' : 'Create Branch' ?></button></div>
                </form>
            </aside>
        </section>
    </main>
    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
