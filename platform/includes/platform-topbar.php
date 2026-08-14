<?php
$currentPageTitle = $pageHeading ?? $pageTitle ?? 'Dashboard';
?>

<header class="platform-topbar" id="platformTopbar">
    <div class="topbar-left">
        <button
            type="button"
            class="topbar-icon menu-toggle"
            id="sidebarToggle"
            aria-label="Toggle sidebar"
            aria-controls="platformSidebar"
            aria-expanded="false"
        >
            <i class="bi bi-list"></i>
        </button>

        <div class="topbar-page-name">
            <?= htmlspecialchars($currentPageTitle, ENT_QUOTES, 'UTF-8') ?>
        </div>
    </div>

    <div class="topbar-right">
        <?php if (!empty($platformTheme['show_top_search'])): ?>
            <form class="topbar-search" action="#" method="get" onsubmit="return false;">
                <input
                    type="search"
                    id="globalSearch"
                    placeholder="Search here..."
                    autocomplete="off"
                >
                <button type="submit" aria-label="Search">
                    <i class="bi bi-search"></i>
                </button>
            </form>
        <?php endif; ?>

        <button type="button" class="topbar-icon notification-button" aria-label="Notifications">
            <i class="bi bi-bell"></i>
            <span class="notification-dot red">3</span>
        </button>

        <button type="button" class="topbar-icon notification-button message-button" aria-label="Messages">
            <i class="bi bi-envelope"></i>
            <span class="notification-dot green">2</span>
        </button>

        <div class="profile-menu-wrap">
            <button
                type="button"
                class="profile-menu-button"
                id="profileMenuButton"
                aria-haspopup="true"
                aria-expanded="false"
            >
                <span class="topbar-avatar">
                    <?= htmlspecialchars($adminInitials, ENT_QUOTES, 'UTF-8') ?>
                </span>

                <span class="topbar-profile-copy">
                    <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
                    <small>Super Admin</small>
                </span>

                <i class="bi bi-chevron-down"></i>
            </button>

            <div class="profile-dropdown" id="profileDropdown">
                <div class="profile-dropdown-head">
                    <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars($adminEmail, ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <a href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/settings/?tab=security">
                    <i class="bi bi-person-gear"></i>
                    Profile settings
                </a>

                <a
                    href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/logout.php"
                    class="dropdown-logout"
                >
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </div>
        </div>
    </div>
</header>

<style>
    .platform-topbar {
        position: fixed;
        inset: 0 0 auto var(--sidebar-width);
        z-index: 1025;
        height: var(--topbar-height);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 0 25px;
        background: rgba(255, 255, 255, .96);
        border-bottom: 1px solid #e8edf5;
        box-shadow: 0 5px 18px rgba(16, 33, 61, .05);
        backdrop-filter: blur(14px);
        transition: left .25s ease, padding .25s ease;
    }

    .topbar-left,
    .topbar-right {
        min-width: 0;
        display: flex;
        align-items: center;
    }

    .topbar-left {
        gap: 14px;
    }

    .topbar-right {
        gap: 10px;
    }

    .topbar-page-name {
        max-width: 340px;
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--topbar-font-size, 14px);
        font-weight: 700;
    }

    .topbar-icon {
        position: relative;
        flex: 0 0 38px;
        width: 38px;
        height: 38px;
        display: inline-grid;
        place-items: center;
        padding: 0;
        color: #42526e;
        background: transparent;
        border: 0;
        border-radius: 10px;
        cursor: pointer;
        font-size: 17px;
        transition: color .18s ease, background .18s ease;
    }

    .topbar-icon:hover,
    .topbar-icon:focus-visible {
        color: var(--primary);
        background: #f1f6ff;
        outline: 0;
    }

    .menu-toggle {
        font-size: 23px;
    }

    .topbar-search {
        width: min(260px, 25vw);
        height: 39px;
        display: flex;
        align-items: center;
        padding-left: 13px;
        background: #f9fbfe;
        border: 1px solid #e3e9f2;
        border-radius: 999px;
    }

    .topbar-search input {
        min-width: 0;
        flex: 1;
        color: var(--text);
        background: transparent;
        border: 0;
        outline: 0;
        font-size: 11px;
    }

    .topbar-search input::placeholder {
        color: #a0abba;
    }

    .topbar-search button {
        width: 38px;
        height: 38px;
        display: grid;
        place-items: center;
        padding: 0;
        color: #a1adbc;
        background: transparent;
        border: 0;
        cursor: pointer;
    }

    .notification-button {
        color: #3d4b64;
        font-size: 18px;
    }

    .notification-dot {
        position: absolute;
        top: 1px;
        right: 1px;
        min-width: 15px;
        height: 15px;
        display: grid;
        place-items: center;
        padding: 0 3px;
        color: #fff;
        border: 2px solid #fff;
        border-radius: 999px;
        font-size: 7px;
        font-weight: 800;
    }

    .notification-dot.red {
        background: #f04438;
    }

    .notification-dot.green {
        background: #12b76a;
    }

    .profile-menu-wrap {
        position: relative;
        margin-left: 4px;
    }

    .profile-menu-button {
        min-width: 0;
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 4px 3px 4px 5px;
        color: var(--text);
        background: transparent;
        border: 0;
        border-radius: 10px;
        cursor: pointer;
    }

    .profile-menu-button:hover,
    .profile-menu-button:focus-visible {
        background: #f6f9fd;
        outline: 0;
    }

    .topbar-avatar {
        flex: 0 0 34px;
        width: 34px;
        height: 34px;
        display: grid;
        place-items: center;
        color: #154a88;
        background: linear-gradient(145deg, #e9f2ff, #ffffff);
        border: 1px solid #d9e4f2;
        border-radius: 50%;
        font-size: 10px;
        font-weight: 800;
    }

    .topbar-profile-copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }

    .topbar-profile-copy strong {
        max-width: 130px;
        overflow: hidden;
        color: var(--heading);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 11px;
    }

    .topbar-profile-copy small {
        margin-top: 2px;
        color: var(--muted);
        font-size: 9px;
    }

    .profile-menu-button > i {
        color: #7b879c;
        font-size: 9px;
    }

    .profile-dropdown {
        position: absolute;
        top: calc(100% + 12px);
        right: 0;
        z-index: 1100;
        width: 220px;
        display: none;
        overflow: hidden;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 12px;
        box-shadow: 0 18px 42px rgba(16, 33, 61, .16);
    }

    .profile-dropdown.show {
        display: block;
    }

    .profile-dropdown-head {
        display: flex;
        flex-direction: column;
        padding: 14px;
        background: #f7faff;
        border-bottom: 1px solid var(--border);
    }

    .profile-dropdown-head strong {
        color: var(--heading);
        font-size: 12px;
    }

    .profile-dropdown-head span {
        margin-top: 4px;
        overflow: hidden;
        color: var(--muted);
        text-overflow: ellipsis;
        font-size: 10px;
    }

    .profile-dropdown a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 14px;
        color: var(--text);
        text-decoration: none;
        font-size: 11px;
        font-weight: 550;
    }

    .profile-dropdown a:hover {
        color: var(--primary);
        background: #f7faff;
    }

    .profile-dropdown .dropdown-logout {
        color: #b42318;
        border-top: 1px solid var(--border);
    }

    body.sidebar-collapsed .platform-topbar {
        left: var(--sidebar-collapsed-width, 76px);
    }

    @media (max-width: 860px) {
        .platform-topbar,
        body.sidebar-collapsed .platform-topbar {
            left: 0;
            padding: 0 13px;
        }

        .topbar-search {
            display: none;
        }

        .topbar-profile-copy {
            display: none;
        }
    }

    @media (max-width: 520px) {
        .message-button {
            display: none;
        }

        .topbar-page-name {
            max-width: 120px;
        }

        .topbar-right {
            gap: 3px;
        }
    }
</style>
