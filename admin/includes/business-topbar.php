<?php
$currentBusinessPageTitle = $pageHeading ?? $pageTitle ?? "Dashboard";
$availableBranches = business_user_has_all_branch_access()
    ? business_active_branches($pdo)
    : [];
?>

<header class="business-topbar">
    <div class="business-topbar-left">
        <button
            type="button"
            class="business-topbar-icon"
            id="businessSidebarToggle"
            aria-label="Toggle sidebar"
            aria-expanded="false"
        >
            <i class="bi bi-list"></i>
        </button>

        <div class="business-page-title">
            <?= business_auth_escape($currentBusinessPageTitle) ?>
        </div>
    </div>

    <div class="business-topbar-right">
        <?php if (business_user_has_all_branch_access() && $availableBranches): ?>
            <form
                class="business-branch-switcher"
                action="<?= business_auth_escape($businessBase) ?>/switch-branch.php"
                method="post"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= business_auth_escape(business_csrf_token()) ?>"
                >

                <i class="bi bi-diagram-3-fill"></i>

                <select name="branch_id" onchange="this.form.submit()" aria-label="Current branch">
                    <?php foreach ($availableBranches as $branchOption): ?>
                        <option
                            value="<?= (int)$branchOption["id"] ?>"
                            <?= business_current_branch_id() === (int)$branchOption["id"] ? "selected" : "" ?>
                        >
                            <?= business_auth_escape($branchOption["branch_name"]) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php else: ?>
            <div class="business-current-branch">
                <i class="bi bi-diagram-3-fill"></i>
                <span><?= business_auth_escape($_SESSION["business_branch_name"] ?? "No branch") ?></span>
            </div>
        <?php endif; ?>

        <button type="button" class="business-topbar-icon business-notification-button" aria-label="Notifications">
            <i class="bi bi-bell"></i>
            <span>3</span>
        </button>

        <div class="business-profile-menu">
            <button type="button" class="business-profile-button" id="businessProfileButton">
                <span class="business-topbar-avatar"><?= business_auth_escape($businessUserInitials) ?></span>

                <span class="business-profile-copy">
                    <strong><?= business_auth_escape($businessUserName) ?></strong>
                    <small><?= business_auth_escape($_SESSION["business_branch_name"] ?? "") ?></small>
                </span>

                <i class="bi bi-chevron-down"></i>
            </button>

            <div class="business-profile-dropdown" id="businessProfileDropdown">
                <div class="business-profile-head">
                    <strong><?= business_auth_escape($businessUserName) ?></strong>
                    <span><?= business_auth_escape($businessUserEmail) ?></span>
                </div>

                <?php if (business_user_has_all_branch_access()): ?>
                    <a href="<?= business_auth_escape($businessBase) ?>/select-branch.php">
                        <i class="bi bi-arrow-left-right"></i>
                        Switch branch
                    </a>
                <?php endif; ?>

                <a href="<?= business_auth_escape($businessBase) ?>/settings/">
                    <i class="bi bi-person-gear"></i>
                    Account settings
                </a>

                <a href="<?= business_auth_escape($businessBase) ?>/logout.php" class="business-dropdown-logout">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </div>
        </div>
    </div>
</header>

<style>
    .business-topbar {
        position: fixed;
        inset: 0 0 auto var(--sidebar-width);
        z-index: 1025;
        height: var(--topbar-height);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 0 24px;
        background: color-mix(in srgb, var(--topbar-bg) 96%, transparent);
        border-bottom: 1px solid var(--border);
        box-shadow: 0 5px 18px rgba(16, 33, 61, .05);
        backdrop-filter: blur(14px);
        transition: left .25s ease;
    }

    .business-topbar-left,
    .business-topbar-right {
        min-width: 0;
        display: flex;
        align-items: center;
    }

    .business-topbar-left {
        gap: 13px;
    }

    .business-topbar-right {
        gap: 9px;
    }

    .business-page-title {
        max-width: 320px;
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--topbar-text-size);
        font-weight: 750;
    }

    .business-topbar-icon {
        position: relative;
        flex: 0 0 38px;
        width: 38px;
        height: 38px;
        display: inline-grid;
        place-items: center;
        padding: 0;
        color: var(--secondary);
        background: transparent;
        border: 0;
        border-radius: 10px;
        cursor: pointer;
        font-size: 20px;
    }

    .business-topbar-icon:hover {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 8%, transparent);
    }

    .business-notification-button {
        font-size: 17px;
    }

    .business-notification-button span {
        position: absolute;
        top: 1px;
        right: 1px;
        min-width: 15px;
        height: 15px;
        display: grid;
        place-items: center;
        padding: 0 3px;
        color: #fff;
        background: var(--danger);
        border: 2px solid var(--topbar-bg);
        border-radius: 999px;
        font-size: 7px;
        font-weight: 800;
    }

    .business-branch-switcher,
    .business-current-branch {
        height: 38px;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 0 11px;
        color: var(--secondary);
        background: var(--input-bg);
        border: 1px solid var(--input-border);
        border-radius: var(--input-radius);
    }

    .business-branch-switcher > i,
    .business-current-branch > i {
        color: var(--primary);
        font-size: 13px;
    }

    .business-branch-switcher select {
        max-width: 180px;
        color: var(--input-text);
        background: transparent;
        border: 0;
        outline: 0;
        cursor: pointer;
        font-size: var(--label-size);
        font-weight: 650;
    }

    .business-current-branch span {
        max-width: 180px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--label-size);
        font-weight: 650;
    }

    .business-profile-menu {
        position: relative;
    }

    .business-profile-button {
        min-width: 0;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 4px;
        color: var(--text);
        background: transparent;
        border: 0;
        border-radius: 10px;
        cursor: pointer;
    }

    .business-profile-button:hover {
        background: color-mix(in srgb, var(--primary) 6%, transparent);
    }

    .business-topbar-avatar {
        flex: 0 0 34px;
        width: 34px;
        height: 34px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 10%, #fff);
        border: 1px solid color-mix(in srgb, var(--primary) 20%, var(--border));
        border-radius: 50%;
        font-size: 10px;
        font-weight: 800;
    }

    .business-profile-copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }

    .business-profile-copy strong {
        max-width: 125px;
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 10px;
    }

    .business-profile-copy small {
        max-width: 125px;
        margin-top: 2px;
        overflow: hidden;
        color: var(--muted);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 8px;
    }

    .business-profile-button > i {
        color: var(--muted);
        font-size: 8px;
    }

    .business-profile-dropdown {
        position: absolute;
        top: calc(100% + 12px);
        right: 0;
        z-index: 1100;
        width: 220px;
        display: none;
        overflow: hidden;
        background: var(--card-bg);
        border: 1px solid var(--border);
        border-radius: var(--card-radius);
        box-shadow: 0 18px 42px rgba(16, 33, 61, .16);
    }

    .business-profile-dropdown.show {
        display: block;
    }

    .business-profile-head {
        display: flex;
        flex-direction: column;
        padding: 14px;
        background: color-mix(in srgb, var(--primary) 6%, var(--card-bg));
        border-bottom: 1px solid var(--border);
    }

    .business-profile-head strong {
        color: var(--heading);
        font-size: 11px;
    }

    .business-profile-head span {
        margin-top: 4px;
        overflow: hidden;
        color: var(--muted);
        text-overflow: ellipsis;
        font-size: 9px;
    }

    .business-profile-dropdown a {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 11px 14px;
        color: var(--text);
        text-decoration: none;
        font-size: 9px;
        font-weight: 600;
    }

    .business-profile-dropdown a:hover {
        color: var(--primary);
        background: color-mix(in srgb, var(--primary) 5%, transparent);
    }

    .business-profile-dropdown .business-dropdown-logout {
        color: var(--danger);
        border-top: 1px solid var(--border);
    }

    body.business-sidebar-collapsed .business-topbar {
        left: var(--sidebar-collapsed-width);
    }

    @media (max-width: 860px) {
        .business-topbar,
        body.business-sidebar-collapsed .business-topbar {
            left: 0;
            padding: 0 13px;
        }

        .business-profile-copy {
            display: none;
        }

        .business-branch-switcher select,
        .business-current-branch span {
            max-width: 120px;
        }
    }

    @media (max-width: 560px) {
        .business-notification-button {
            display: none;
        }

        .business-page-title {
            max-width: 105px;
        }

        .business-branch-switcher,
        .business-current-branch {
            max-width: 145px;
        }

        .business-branch-switcher select,
        .business-current-branch span {
            max-width: 100px;
        }
    }
</style>
