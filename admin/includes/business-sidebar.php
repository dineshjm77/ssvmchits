<?php
require_once __DIR__ . '/business-permission.php';
require_once __DIR__ . '/business-menu.php';

$businessCurrentPath = strtolower(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''));
$businessMenuSections = business_sidebar_menu();
?>

<div class="business-sidebar-overlay" id="businessSidebarOverlay" aria-hidden="true"></div>

<aside class="business-sidebar" id="businessSidebar" aria-label="Business navigation">
    <div class="business-sidebar-brand">
        <div class="business-brand-mark<?= $businessLogoUrl !== '' ? ' has-logo' : '' ?>">
            <?php if ($businessLogoUrl !== ''): ?>
                <img
                    src="<?= business_auth_escape($businessLogoUrl) ?>"
                    alt="<?= business_auth_escape($businessName) ?> logo"
                >
            <?php else: ?>
                <?= business_auth_escape($businessShortName) ?>
            <?php endif; ?>
        </div>

        <div class="business-brand-copy">
            <strong><?= business_auth_escape($businessName) ?></strong>
            <span>Business Management</span>
        </div>

        <button type="button" class="business-sidebar-close" id="businessSidebarClose" aria-label="Close sidebar">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="business-sidebar-user">
        <div class="business-user-avatar"><?= business_auth_escape($businessUserInitials) ?></div>

        <div class="business-user-copy">
            <strong><?= business_auth_escape($businessUserName) ?></strong>
            <span><?= business_auth_escape($_SESSION['business_role_name'] ?: 'Business Admin') ?></span>
            <small><i></i> Online</small>
        </div>
    </div>

    <div class="business-sidebar-scroll">
        <?php foreach ($businessMenuSections as $section): ?>
            <?php
            $visibleItems = array_values(array_filter(
                $section['items'],
                static fn(array $item): bool => business_menu_item_visible($pdo, $item)
            ));
            ?>

            <?php if ($visibleItems): ?>
                <div class="business-menu-caption"><?= business_auth_escape($section['caption']) ?></div>

                <nav class="business-sidebar-nav">
                    <?php foreach ($visibleItems as $item): ?>
                        <?php
                        $hasChildren = !empty($item['children']);
                        $isActive = business_menu_match($item, $businessCurrentPath);
                        $visibleChildren = $hasChildren
                            ? array_values(array_filter(
                                $item['children'],
                                static fn(array $child): bool => business_menu_item_visible($pdo, $child)
                            ))
                            : [];
                        ?>

                        <?php if ($hasChildren && $visibleChildren): ?>
                            <div class="business-menu-group<?= $isActive ? ' open active' : '' ?>">
                                <button type="button" class="business-sidebar-link business-menu-toggle" aria-expanded="<?= $isActive ? 'true' : 'false' ?>">
                                    <i class="bi <?= business_auth_escape($item['icon']) ?>"></i>
                                    <span><?= business_auth_escape($item['label']) ?></span>
                                    <i class="bi bi-chevron-down business-menu-arrow"></i>
                                </button>

                                <div class="business-submenu">
                                    <?php foreach ($visibleChildren as $child): ?>
                                        <?php $childActive = business_menu_match($child, $businessCurrentPath); ?>
                                        <a
                                            href="<?= business_auth_escape($businessBase . '/' . ltrim($child['href'], '/')) ?>"
                                            class="business-submenu-link<?= $childActive ? ' active' : '' ?>"
                                            title="<?= business_auth_escape($child['label']) ?>"
                                        >
                                            <i></i>
                                            <span><?= business_auth_escape($child['label']) ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <a
                                href="<?= business_auth_escape($businessBase . '/' . ltrim($item['href'], '/')) ?>"
                                class="business-sidebar-link<?= $isActive ? ' active' : '' ?><?= !empty($item['logout']) ? ' business-logout-link' : '' ?>"
                                title="<?= business_auth_escape($item['label']) ?>"
                            >
                                <i class="bi <?= business_auth_escape($item['icon']) ?>"></i>
                                <span><?= business_auth_escape($item['label']) ?></span>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <div class="business-sidebar-footer">
        <strong>© <?= date('Y') ?> <?= business_auth_escape($businessName) ?></strong>
        <span>All Rights Reserved</span>
    </div>
</aside>

<style>
    .business-sidebar {
        position: fixed;
        inset: 0 auto 0 0;
        z-index: 1040;
        width: var(--sidebar-width);
        overflow: hidden;
        color: var(--sidebar-text);
        background:
            radial-gradient(circle at 12% 94%, rgba(55, 145, 255, .25), transparent 15rem),
            linear-gradient(180deg, var(--sidebar-bg), var(--sidebar-bg-2));
        box-shadow: 10px 0 30px rgba(3, 27, 66, .09);
        transition: width .25s ease, transform .25s ease;
    }

    .business-sidebar-brand {
        height: 76px;
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 0 17px;
        border-bottom: 1px solid rgba(255, 255, 255, .09);
    }

    .business-brand-mark {
        flex: 0 0 42px;
        width: 42px;
        height: 42px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: #fff;
        border: 3px solid rgba(255, 255, 255, .22);
        border-radius: 50%;
        box-shadow: 0 8px 18px rgba(0, 0, 0, .14);
        font-size: max(11px, calc(var(--sidebar-brand-text-size) - 2px));
        font-weight: 800;
    }

    .business-brand-mark.has-logo {
        overflow: hidden;
        padding: 3px;
    }

    .business-brand-mark img {
        width: 100%;
        height: 100%;
        display: block;
        object-fit: contain;
        object-position: center;
        border-radius: 50%;
    }

    .business-brand-copy,
    .business-user-copy {
        min-width: 0;
        display: flex;
        flex: 1;
        flex-direction: column;
        transition: opacity .18s ease;
    }

    .business-brand-copy strong {
        overflow: hidden;
        color: #fff;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--sidebar-brand-text-size);
        font-weight: 800;
    }

    .business-brand-copy span {
        margin-top: 3px;
        color: color-mix(in srgb, var(--sidebar-text) 85%, transparent);
        font-size: max(8px, calc(var(--sidebar-brand-text-size) - 5px));
    }

    .business-sidebar-close {
        display: none;
        margin-left: auto;
        color: #fff;
        background: transparent;
        border: 0;
        cursor: pointer;
        font-size: 17px;
    }

    .business-sidebar-user {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 17px;
    }

    .business-user-avatar {
        flex: 0 0 43px;
        width: 43px;
        height: 43px;
        display: grid;
        place-items: center;
        color: var(--primary);
        background: #fff;
        border: 2px solid rgba(255, 255, 255, .7);
        border-radius: 50%;
        font-size: max(10px, var(--sidebar-profile-text-size));
        font-weight: 800;
    }

    .business-user-copy strong {
        overflow: hidden;
        color: #fff;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: var(--sidebar-profile-text-size);
    }

    .business-user-copy span,
    .business-user-copy small {
        margin-top: 4px;
        overflow: hidden;
        color: color-mix(in srgb, var(--sidebar-text) 83%, transparent);
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: max(8px, calc(var(--sidebar-profile-text-size) - 2px));
    }

    .business-user-copy small {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .business-user-copy small i {
        width: 6px;
        height: 6px;
        background: var(--success);
        border-radius: 50%;
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--success) 16%, transparent);
    }

    .business-sidebar-scroll {
        height: calc(100vh - 76px - 77px);
        overflow-x: hidden;
        overflow-y: auto;
        padding-bottom: 98px;
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, .18) transparent;
    }

    .business-menu-caption {
        padding: 13px 17px 8px;
        color: color-mix(in srgb, var(--sidebar-text) 64%, transparent);
        font-size: var(--sidebar-caption-size);
        font-weight: 750;
        letter-spacing: .09em;
        transition: opacity .18s ease;
    }

    .business-sidebar-nav {
        display: flex;
        flex-direction: column;
        gap: var(--sidebar-item-gap);
        padding: 0 9px;
    }

    .business-menu-group {
        overflow: hidden;
        border-radius: var(--button-radius);
    }

    .business-sidebar-link {
        position: relative;
        width: 100%;
        min-height: var(--sidebar-item-height);
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 8px var(--sidebar-menu-padding-x);
        overflow: hidden;
        color: var(--sidebar-text);
        background: transparent;
        border: 0;
        border-radius: var(--button-radius);
        text-align: left;
        text-decoration: none;
        transition: color .18s ease, background .18s ease, transform .18s ease;
        cursor: pointer;
        font-size: var(--sidebar-text-size);
        font-weight: 600;
    }

    .business-sidebar-link > i:first-child {
        flex: 0 0 20px;
        width: 20px;
        display: inline-flex;
        justify-content: center;
        font-size: var(--sidebar-icon-size);
    }

    .business-sidebar-link > span {
        min-width: 0;
        flex: 1;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .business-sidebar-link:hover,
    .business-menu-group.active > .business-sidebar-link {
        color: #fff;
        background: rgba(255, 255, 255, .09);
    }

    .business-sidebar-link:hover {
        transform: translateX(2px);
    }

    .business-sidebar-link.active,
    .business-menu-group.active > .business-sidebar-link {
        color: var(--sidebar-active-text);
        background: var(--sidebar-active);
        box-shadow: 0 9px 22px color-mix(in srgb, var(--sidebar-active) 35%, transparent);
    }

    .business-sidebar-link.active::before,
    .business-menu-group.active > .business-sidebar-link::before {
        position: absolute;
        inset: 8px auto 8px 0;
        width: 3px;
        content: '';
        background: var(--sidebar-active-text);
        border-radius: 0 4px 4px 0;
    }

    .business-menu-arrow {
        flex: 0 0 auto !important;
        width: auto !important;
        color: color-mix(in srgb, var(--sidebar-text) 75%, transparent);
        font-size: max(9px, calc(var(--sidebar-text-size) - 2px)) !important;
        transition: transform .2s ease;
    }

    .business-menu-group.open .business-menu-arrow {
        transform: rotate(180deg);
    }

    .business-submenu {
        max-height: 0;
        overflow: hidden;
        background: rgba(0, 0, 0, .07);
        transition: max-height .25s ease;
    }

    .business-menu-group.open .business-submenu {
        max-height: 620px;
    }

    .business-submenu-link {
        min-height: max(34px, calc(var(--sidebar-item-height) - 6px));
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px var(--sidebar-menu-padding-x) 8px calc(var(--sidebar-menu-padding-x) + 30px);
        color: color-mix(in srgb, var(--sidebar-text) 88%, transparent);
        text-decoration: none;
        font-size: var(--sidebar-submenu-text-size);
        font-weight: 550;
        transition: color .18s ease, background .18s ease;
    }

    .business-submenu-link > i {
        flex: 0 0 5px;
        width: 5px;
        height: 5px;
        background: currentColor;
        border-radius: 50%;
        opacity: .65;
    }

    .business-submenu-link:hover,
    .business-submenu-link.active {
        color: #fff;
        background: rgba(255, 255, 255, .08);
    }

    .business-submenu-link.active > i {
        color: var(--sidebar-active-text);
        opacity: 1;
    }

    .business-logout-link:hover {
        background: color-mix(in srgb, var(--danger) 28%, transparent);
    }

    .business-sidebar-footer {
        position: absolute;
        inset: auto 0 0;
        height: 88px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: color-mix(in srgb, var(--sidebar-text) 88%, transparent);
        background: rgba(0, 0, 0, .08);
        text-align: center;
        transition: opacity .18s ease;
    }

    .business-sidebar-footer strong {
        max-width: 210px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: max(8px, calc(var(--sidebar-caption-size) + 1px));
    }

    .business-sidebar-footer span {
        margin-top: 5px;
        font-size: max(7px, var(--sidebar-caption-size));
    }

    .business-sidebar-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 1035;
        background: rgba(1, 16, 40, .48);
        backdrop-filter: blur(2px);
    }

    body.business-sidebar-collapsed .business-sidebar {
        width: var(--sidebar-collapsed-width);
    }

    body.business-sidebar-collapsed .business-sidebar-brand,
    body.business-sidebar-collapsed .business-sidebar-user {
        justify-content: center;
        padding-left: 10px;
        padding-right: 10px;
    }

    body.business-sidebar-collapsed .business-brand-copy,
    body.business-sidebar-collapsed .business-user-copy,
    body.business-sidebar-collapsed .business-menu-caption,
    body.business-sidebar-collapsed .business-sidebar-link > span,
    body.business-sidebar-collapsed .business-menu-arrow,
    body.business-sidebar-collapsed .business-sidebar-footer,
    body.business-sidebar-collapsed .business-submenu {
        width: 0;
        max-height: 0;
        opacity: 0;
        pointer-events: none;
    }

    body.business-sidebar-collapsed .business-sidebar-nav {
        padding: 0 10px;
    }

    body.business-sidebar-collapsed .business-sidebar-link {
        justify-content: center;
        gap: 0;
        padding-left: 0;
        padding-right: 0;
    }

    body.business-sidebar-collapsed .business-sidebar-link:hover {
        transform: none;
    }

    @media (max-width: 860px) {
        .business-sidebar,
        body.business-sidebar-collapsed .business-sidebar {
            width: min(88vw, 300px);
            transform: translateX(-102%);
        }

        body.business-sidebar-open .business-sidebar,
        body.business-sidebar-open.business-sidebar-collapsed .business-sidebar {
            transform: translateX(0);
        }

        body.business-sidebar-open .business-sidebar-overlay {
            display: block;
        }

        .business-sidebar-close {
            display: inline-flex;
        }

        body.business-sidebar-collapsed .business-brand-copy,
        body.business-sidebar-collapsed .business-user-copy,
        body.business-sidebar-collapsed .business-menu-caption,
        body.business-sidebar-collapsed .business-sidebar-link > span,
        body.business-sidebar-collapsed .business-menu-arrow,
        body.business-sidebar-collapsed .business-sidebar-footer,
        body.business-sidebar-collapsed .business-submenu {
            width: auto;
            max-height: none;
            opacity: 1;
            pointer-events: auto;
        }

        body.business-sidebar-collapsed .business-sidebar-brand,
        body.business-sidebar-collapsed .business-sidebar-user {
            justify-content: flex-start;
            padding-left: 17px;
            padding-right: 17px;
        }

        body.business-sidebar-collapsed .business-sidebar-link {
            justify-content: flex-start;
            gap: 12px;
            padding: 8px var(--sidebar-menu-padding-x);
        }

        body.business-sidebar-collapsed .business-sidebar-nav {
            padding: 0 9px;
        }

        body.business-sidebar-open {
            overflow: hidden;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.business-menu-toggle').forEach(function (toggle) {
        toggle.addEventListener('click', function () {
            var group = toggle.closest('.business-menu-group');
            var willOpen = !group.classList.contains('open');

            group.classList.toggle('open', willOpen);
            toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    });
});
</script>
