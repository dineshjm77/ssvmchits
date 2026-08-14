<?php
require_once __DIR__ . '/_bootstrap.php';

$pageTitle = 'Business Settings';
$pageHeading = 'Business Settings';

$businessId = business_current_id();
$branchCount = (int)settings_scalar($pdo, 'SELECT COUNT(*) FROM branches WHERE business_id = ?', [$businessId]);
$roleCount = (int)settings_scalar($pdo, 'SELECT COUNT(*) FROM roles WHERE business_id = ?', [$businessId]);
$userCount = (int)settings_scalar($pdo, 'SELECT COUNT(*) FROM users WHERE business_id = ?', [$businessId]);
$permissionCount = (int)settings_scalar($pdo, 'SELECT COUNT(*) FROM permissions');
$themeCount = (int)settings_scalar($pdo, 'SELECT COUNT(*) FROM tbl_ui_theme_settings WHERE business_id = ?', [$businessId]);

include __DIR__ . '/../includes/business-header.php';
include __DIR__ . '/../includes/business-sidebar.php';
?>

<div class="business-main-shell">
    <?php include __DIR__ . '/../includes/business-topbar.php'; ?>

    <main class="business-page-content">
        <section class="settings-page-head">
            <div>
                <h1>Business Settings</h1>
                <p>Manage branches, users, branch roles, permissions and project-wide themes for this business.</p>
            </div>
        </section>

        <?php if ($settingsFlash): ?>
            <div class="settings-alert <?= $settingsFlash['type'] === 'success' ? 'success' : 'error' ?>">
                <i class="bi <?= $settingsFlash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?>"></i>
                <?= settings_escape($settingsFlash['message']) ?>
            </div>
        <?php endif; ?>

        <section class="settings-grid">
            <article class="settings-module-card">
                <span class="settings-module-icon"><i class="bi bi-diagram-3-fill"></i></span>
                <h2>Branches</h2>
                <p>Create and maintain branches within the branch limit assigned by the platform administrator.</p>
                <footer><strong><?= number_format($branchCount) ?></strong><a href="branches.php">Manage <i class="bi bi-arrow-right"></i></a></footer>
            </article>

            <article class="settings-module-card">
                <span class="settings-module-icon"><i class="bi bi-person-badge-fill"></i></span>
                <h2>Roles</h2>
                <p>Create business roles and use the permission matrix to control page and action access.</p>
                <footer><strong><?= number_format($roleCount) ?></strong><a href="roles.php">Manage <i class="bi bi-arrow-right"></i></a></footer>
            </article>

            <article class="settings-module-card">
                <span class="settings-module-icon"><i class="bi bi-shield-lock-fill"></i></span>
                <h2>Permissions</h2>
                <p>Review the standard permission catalogue used by role-based access control.</p>
                <footer><strong><?= number_format($permissionCount) ?></strong><a href="permissions.php">Review <i class="bi bi-arrow-right"></i></a></footer>
            </article>

            <article class="settings-module-card">
                <span class="settings-module-icon"><i class="bi bi-people-fill"></i></span>
                <h2>Users</h2>
                <p>Create branch users, all-branch managers and business administrators with assigned roles.</p>
                <footer><strong><?= number_format($userCount) ?></strong><a href="users.php">Manage <i class="bi bi-arrow-right"></i></a></footer>
            </article>

            <article class="settings-module-card">
                <span class="settings-module-icon"><i class="bi bi-palette-fill"></i></span>
                <h2>Theme</h2>
                <p>Apply business-wide, branch-specific or role-specific fonts, colours, spacing and sizing.</p>
                <footer><strong><?= number_format($themeCount) ?></strong><a href="theme.php">Customize <i class="bi bi-arrow-right"></i></a></footer>
            </article>

            <article class="settings-module-card">
                <span class="settings-module-icon"><i class="bi bi-diagram-2-fill"></i></span>
                <h2>Access Model</h2>
                <p>Branch users are locked to one branch. All-branch users can switch branches. Roles control module actions.</p>
                <footer><strong>3</strong><a href="users.php">Configure <i class="bi bi-arrow-right"></i></a></footer>
            </article>
        </section>
    </main>

    <?php include __DIR__ . '/_styles.php'; ?>
    <?php include __DIR__ . '/../includes/business-footer.php'; ?>
