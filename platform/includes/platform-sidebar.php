<?php
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$platformPosition = strpos($scriptName, '/platform/');
$platformBase = $platformPosition !== false
    ? substr($scriptName, 0, $platformPosition + strlen('/platform'))
    : '/ssvm/platform';

$currentPath = strtolower($scriptName);

if (!function_exists('platform_menu_active')) {
    function platform_menu_active(string $needle, string $currentPath): string
    {
        return strpos($currentPath, strtolower($needle)) !== false ? ' active' : '';
    }
}
?>

<div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

<aside class="platform-sidebar" id="platformSidebar" aria-label="Platform navigation">
    <div class="sidebar-brand">
        <?php if (!empty($platformLogo)): ?>
            <div class="brand-mark brand-image">
                <img
                    src="<?= platform_theme_escape($platformBase . '/' . $platformLogo) ?>"
                    alt="<?= platform_theme_escape($platformName) ?>"
                >
            </div>
        <?php else: ?>
            <div class="brand-mark">
                <?= platform_theme_escape(strtoupper(substr($platformShortName, 0, 2))) ?>
            </div>
        <?php endif; ?>

        <div class="brand-copy">
            <strong><?= platform_theme_escape($platformName) ?></strong>
            <span>Super Admin Panel</span>
        </div>

        <button
            type="button"
            class="sidebar-close"
            id="sidebarClose"
            aria-label="Close sidebar"
        >
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="admin-profile">
        <div class="admin-avatar">
            <?= htmlspecialchars($adminInitials, ENT_QUOTES, 'UTF-8') ?>
        </div>

        <div class="admin-profile-copy">
            <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
            <span>Platform Administrator</span>
            <small><i></i> Online</small>
        </div>

        <i class="bi bi-chevron-down profile-chevron"></i>
    </div>

    <div class="sidebar-scroll">
        <div class="menu-caption">MAIN MENU</div>

        <nav class="sidebar-nav">
            <a
                class="sidebar-link<?= platform_menu_active('/platform/dashboard.php', $currentPath) ?>"
                href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/dashboard.php"
                title="Dashboard"
            >
                <i class="bi bi-grid-fill"></i>
                <span>Dashboard</span>
            </a>

            <a
                class="sidebar-link<?= platform_menu_active('/platform/businesses', $currentPath) ?>"
                href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/businesses/"
                title="Businesses"
            >
                <i class="bi bi-buildings-fill"></i>
                <span>Businesses</span>
            </a>

            <a
                class="sidebar-link<?= platform_menu_active('/platform/branches', $currentPath) ?>"
                href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/branches/"
                title="Branches"
            >
                <i class="bi bi-diagram-3-fill"></i>
                <span>Branches</span>
            </a>

            <a
                class="sidebar-link<?= platform_menu_active('/platform/subscriptions', $currentPath) ?>"
                href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/subscriptions/"
                title="Subscriptions"
            >
                <i class="bi bi-credit-card-2-front-fill"></i>
                <span>Subscriptions</span>
            </a>

            <a
                class="sidebar-link<?= platform_menu_active('/platform/users', $currentPath) ?>"
                href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/users/"
                title="Platform Users"
            >
                <i class="bi bi-people-fill"></i>
                <span>Platform Users</span>
            </a>

            <a
                class="sidebar-link<?= platform_menu_active('/platform/reports', $currentPath) ?>"
                href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/reports/"
                title="Reports"
            >
                <i class="bi bi-bar-chart-line-fill"></i>
                <span>Reports</span>
                <i class="bi bi-chevron-down menu-arrow"></i>
            </a>

            <a
                class="sidebar-link<?= platform_menu_active('/platform/activity-logs', $currentPath) ?>"
                href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/activity-logs/"
                title="Activity Logs"
            >
                <i class="bi bi-clock-history"></i>
                <span>Activity Logs</span>
            </a>

            <a
                class="sidebar-link<?= platform_menu_active('/platform/settings', $currentPath) ?>"
                href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/settings/"
                title="Settings & Theme"
            >
                <i class="bi bi-palette-fill"></i>
                <span>Settings & Theme</span>
            </a>

            <a
                class="sidebar-link<?= platform_menu_active('/platform/backup', $currentPath) ?>"
                href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/backup/"
                title="Backup"
            >
                <i class="bi bi-cloud-arrow-up-fill"></i>
                <span>Backup</span>
            </a>
        </nav>

        <div class="menu-caption system-caption">SYSTEM</div>

        <nav class="sidebar-nav">
            <a
                class="sidebar-link logout-link"
                href="<?= htmlspecialchars($platformBase, ENT_QUOTES, 'UTF-8') ?>/logout.php"
                title="Logout"
            >
                <i class="bi bi-power"></i>
                <span>Logout</span>
            </a>
        </nav>
    </div>

    <div class="sidebar-footer">
        <div class="sidebar-wave wave-one"></div>
        <div class="sidebar-wave wave-two"></div>

        <div class="sidebar-footer-copy">
            <strong>© <?= date('Y') ?> <?= platform_theme_escape($platformName) ?></strong>
            <span>All Rights Reserved</span>
        </div>
    </div>
</aside>

<style>
    :root {
        --sidebar-collapsed-width: 76px;
    }

    .platform-sidebar {
        position: fixed;
        inset: 0 auto 0 0;
        z-index: 1040;
        width: var(--sidebar-width);
        overflow: hidden;
        color: #fff;
        background:
            radial-gradient(circle at 12% 92%, rgba(33, 128, 255, .35), transparent 15rem),
            linear-gradient(180deg, var(--sidebar-start) 0%, #043a73 62%, var(--sidebar-end) 100%);
        box-shadow: 10px 0 30px rgba(3, 27, 66, .08);
        transition: width .25s ease, transform .25s ease;
    }

    .sidebar-brand {
        height: 78px;
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 0 18px;
        border-bottom: 1px solid rgba(255, 255, 255, .08);
    }

    .brand-mark {
        flex: 0 0 42px;
        width: 42px;
        height: 42px;
        display: grid;
        place-items: center;
        overflow: hidden;
        border-radius: 50%;
        color: #e1263e;
        background: #fff;
        border: 3px solid rgba(255, 255, 255, .24);
        box-shadow: 0 8px 18px rgba(0, 0, 0, .14);
        font-size: 14px;
        font-weight: 800;
    }

    .brand-image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .brand-copy {
        min-width: 0;
        display: flex;
        flex-direction: column;
        transition: opacity .18s ease;
    }

    .brand-copy strong {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 17px;
        line-height: 1.25;
    }

    .brand-copy span {
        margin-top: 2px;
        color: #c9dcf5;
        font-size: 11px;
        font-weight: 550;
    }

    .sidebar-close {
        display: none;
        margin-left: auto;
        padding: 6px;
        color: #fff;
        background: transparent;
        border: 0;
        cursor: pointer;
    }

    .admin-profile {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 18px 18px 16px;
    }

    .admin-avatar {
        flex: 0 0 44px;
        width: 44px;
        height: 44px;
        display: grid;
        place-items: center;
        overflow: hidden;
        color: #124e92;
        background: linear-gradient(145deg, #fff, #e8f1ff);
        border: 2px solid rgba(255, 255, 255, .72);
        border-radius: 50%;
        font-size: 13px;
        font-weight: 800;
    }

    .admin-profile-copy {
        min-width: 0;
        display: flex;
        flex: 1;
        flex-direction: column;
        transition: opacity .18s ease;
    }

    .admin-profile-copy strong {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 12px;
        font-weight: 700;
    }

    .admin-profile-copy span {
        margin-top: 3px;
        color: #c7d8ee;
        font-size: 10px;
    }

    .admin-profile-copy small {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-top: 4px;
        color: #d7e6f6;
        font-size: 10px;
    }

    .admin-profile-copy small i {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #20d47d;
        box-shadow: 0 0 0 3px rgba(32, 212, 125, .12);
    }

    .profile-chevron {
        color: #b7cbe5;
        font-size: 10px;
    }

    .sidebar-scroll {
        height: calc(100vh - 78px - 78px);
        overflow-x: hidden;
        overflow-y: auto;
        padding-bottom: 112px;
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, .18) transparent;
    }

    .menu-caption {
        padding: 11px 18px 8px;
        color: #91afd0;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .08em;
        transition: opacity .18s ease;
    }

    .system-caption {
        margin-top: 14px;
    }

    .sidebar-nav {
        display: flex;
        flex-direction: column;
        gap: 4px;
        padding: 0 9px;
    }

    .sidebar-link {
        position: relative;
        min-height: 42px;
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 9px 12px;
        overflow: hidden;
        color: #dce8f7;
        border-radius: 8px;
        text-decoration: none;
        transition: color .2s ease, background .2s ease, transform .2s ease;
        font-size: var(--sidebar-font-size, 12px);
        font-weight: 500;
    }

    .sidebar-link > i:first-child {
        flex: 0 0 17px;
        width: 17px;
        display: inline-flex;
        justify-content: center;
        color: #d8e6f6;
        font-size: 14px;
    }

    .sidebar-link span {
        min-width: 0;
        flex: 1;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .sidebar-link:hover {
        color: #fff;
        background: rgba(255, 255, 255, .09);
        transform: translateX(2px);
    }

    .sidebar-link.active {
        color: #fff;
        background: linear-gradient(90deg, var(--primary), #0c7df0);
        box-shadow: 0 9px 22px rgba(8, 83, 201, .32);
    }

    .sidebar-link.active::before {
        position: absolute;
        inset: 8px auto 8px 0;
        width: 3px;
        content: '';
        background: #fff;
        border-radius: 0 4px 4px 0;
    }

    .sidebar-link.active > i:first-child {
        color: #fff;
    }

    .menu-arrow {
        color: #a9c0da;
        font-size: 9px;
    }

    .logout-link:hover {
        color: #fff;
        background: rgba(240, 68, 56, .2);
    }

    .sidebar-footer {
        position: absolute;
        inset: auto 0 0;
        height: 104px;
        overflow: hidden;
    }

    .sidebar-wave {
        position: absolute;
        width: 190px;
        height: 110px;
        border-radius: 50%;
        background: rgba(19, 104, 236, .3);
    }

    .wave-one {
        right: -56px;
        bottom: -54px;
        transform: rotate(-15deg);
    }

    .wave-two {
        left: -75px;
        bottom: -69px;
        background: rgba(4, 87, 181, .55);
    }

    .sidebar-footer-copy {
        position: relative;
        z-index: 2;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding-top: 49px;
        color: #eaf3ff;
        text-align: center;
        transition: opacity .18s ease;
    }

    .sidebar-footer-copy strong {
        font-size: 10px;
        font-weight: 600;
    }

    .sidebar-footer-copy span {
        margin-top: 5px;
        color: #c3d6ed;
        font-size: 9px;
    }

    .sidebar-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 1035;
        background: rgba(1, 16, 40, .48);
        backdrop-filter: blur(2px);
    }

    /*
    |--------------------------------------------------------------------------
    | Desktop collapsed sidebar
    |--------------------------------------------------------------------------
    */

    body.sidebar-collapsed .platform-sidebar {
        width: var(--sidebar-collapsed-width);
    }

    body.sidebar-collapsed .main-shell {
        margin-left: var(--sidebar-collapsed-width);
    }

    body.sidebar-collapsed .sidebar-brand,
    body.sidebar-collapsed .admin-profile {
        justify-content: center;
        padding-left: 10px;
        padding-right: 10px;
    }

    body.sidebar-collapsed .brand-copy,
    body.sidebar-collapsed .admin-profile-copy,
    body.sidebar-collapsed .profile-chevron,
    body.sidebar-collapsed .menu-caption,
    body.sidebar-collapsed .sidebar-link span,
    body.sidebar-collapsed .menu-arrow,
    body.sidebar-collapsed .sidebar-footer-copy {
        width: 0;
        opacity: 0;
        pointer-events: none;
    }

    body.sidebar-collapsed .sidebar-nav {
        padding-left: 10px;
        padding-right: 10px;
    }

    body.sidebar-collapsed .sidebar-link {
        justify-content: center;
        gap: 0;
        padding-left: 0;
        padding-right: 0;
    }

    body.sidebar-collapsed .sidebar-link > i:first-child {
        flex-basis: auto;
        width: auto;
        font-size: 16px;
    }

    body.sidebar-collapsed .sidebar-link:hover {
        transform: none;
    }

    body.sidebar-collapsed .sidebar-scroll {
        padding-bottom: 20px;
    }

    body.sidebar-collapsed .sidebar-footer {
        display: none;
    }

    /*
    |--------------------------------------------------------------------------
    | Mobile off-canvas sidebar
    |--------------------------------------------------------------------------
    */

    @media (max-width: 860px) {
        .platform-sidebar,
        body.sidebar-collapsed .platform-sidebar {
            width: min(86vw, 280px);
            transform: translateX(-102%);
        }

        body.sidebar-open .platform-sidebar,
        body.sidebar-open.sidebar-collapsed .platform-sidebar {
            transform: translateX(0);
        }

        body.sidebar-open .sidebar-overlay {
            display: block;
        }

        .sidebar-close {
            display: inline-flex;
        }

        body.sidebar-collapsed .brand-copy,
        body.sidebar-collapsed .admin-profile-copy,
        body.sidebar-collapsed .profile-chevron,
        body.sidebar-collapsed .menu-caption,
        body.sidebar-collapsed .sidebar-link span,
        body.sidebar-collapsed .menu-arrow,
        body.sidebar-collapsed .sidebar-footer-copy {
            width: auto;
            opacity: 1;
            pointer-events: auto;
        }

        body.sidebar-collapsed .sidebar-brand,
        body.sidebar-collapsed .admin-profile {
            justify-content: flex-start;
            padding-left: 18px;
            padding-right: 18px;
        }

        body.sidebar-collapsed .sidebar-link {
            justify-content: flex-start;
            gap: 12px;
            padding: 9px 12px;
        }

        body.sidebar-collapsed .sidebar-nav {
            padding: 0 9px;
        }

        body.sidebar-collapsed .sidebar-footer {
            display: block;
        }

        body.sidebar-collapsed .sidebar-scroll {
            padding-bottom: 112px;
        }

        body.sidebar-open {
            overflow: hidden;
        }
    }
</style>
