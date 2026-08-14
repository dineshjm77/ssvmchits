<footer class="platform-footer">
    <span>Version 1.0.0</span>
    <span>Powered by <strong><?= htmlspecialchars($platformName ?? 'Sriramajayam', ENT_QUOTES, 'UTF-8') ?></strong></span>
</footer>

</div>
</div>

<script>
(function () {
    'use strict';

    var body = document.body;
    var sidebar = document.getElementById('platformSidebar');
    var sidebarToggle = document.getElementById('sidebarToggle');
    var sidebarClose = document.getElementById('sidebarClose');
    var sidebarOverlay = document.getElementById('sidebarOverlay');
    var profileButton = document.getElementById('profileMenuButton');
    var profileDropdown = document.getElementById('profileDropdown');
    var mobileBreakpoint = 860;

    function isMobile() {
        return window.innerWidth <= mobileBreakpoint;
    }

    function updateToggleState() {
        if (!sidebarToggle) {
            return;
        }

        var expanded = isMobile()
            ? body.classList.contains('sidebar-open')
            : !body.classList.contains('sidebar-collapsed');

        sidebarToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }

    function openMobileSidebar() {
        body.classList.add('sidebar-open');

        if (sidebarOverlay) {
            sidebarOverlay.setAttribute('aria-hidden', 'false');
        }

        updateToggleState();
    }

    function closeMobileSidebar() {
        body.classList.remove('sidebar-open');

        if (sidebarOverlay) {
            sidebarOverlay.setAttribute('aria-hidden', 'true');
        }

        updateToggleState();
    }

    function toggleDesktopSidebar() {
        body.classList.toggle('sidebar-collapsed');

        try {
            localStorage.setItem(
                'ssvmPlatformSidebarCollapsed',
                body.classList.contains('sidebar-collapsed') ? '1' : '0'
            );
        } catch (error) {
            // Local storage may be unavailable. The sidebar will still work.
        }

        updateToggleState();
    }

    function applySavedDesktopState() {
        if (isMobile()) {
            body.classList.remove('sidebar-collapsed');
            closeMobileSidebar();
            return;
        }

        try {
            if (localStorage.getItem('ssvmPlatformSidebarCollapsed') === '1') {
                body.classList.add('sidebar-collapsed');
            } else {
                body.classList.remove('sidebar-collapsed');
            }
        } catch (error) {
            body.classList.remove('sidebar-collapsed');
        }

        closeMobileSidebar();
        updateToggleState();
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (isMobile()) {
                if (body.classList.contains('sidebar-open')) {
                    closeMobileSidebar();
                } else {
                    openMobileSidebar();
                }
            } else {
                toggleDesktopSidebar();
            }
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', function (event) {
            event.preventDefault();
            closeMobileSidebar();
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeMobileSidebar);
    }

    if (sidebar) {
        sidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (isMobile()) {
                    closeMobileSidebar();
                }
            });
        });
    }

    if (profileButton && profileDropdown) {
        profileButton.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            var willShow = !profileDropdown.classList.contains('show');
            profileDropdown.classList.toggle('show', willShow);
            profileButton.setAttribute('aria-expanded', willShow ? 'true' : 'false');
        });

        document.addEventListener('click', function (event) {
            if (
                !profileDropdown.contains(event.target) &&
                !profileButton.contains(event.target)
            ) {
                profileDropdown.classList.remove('show');
                profileButton.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                profileDropdown.classList.remove('show');
                profileButton.setAttribute('aria-expanded', 'false');
                closeMobileSidebar();
            }
        });
    }

    var resizeTimer = null;

    window.addEventListener('resize', function () {
        window.clearTimeout(resizeTimer);

        resizeTimer = window.setTimeout(function () {
            applySavedDesktopState();
        }, 120);
    });

    applySavedDesktopState();
})();
</script>

<style>
    .platform-footer {
        min-height: 50px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 0 26px;
        color: #78859a;
        border-top: 1px solid #e8edf4;
        background: #fff;
        font-size: 10px;
    }

    .platform-footer strong {
        color: var(--primary);
        font-weight: 700;
    }

    @media (max-width: 520px) {
        .platform-footer {
            padding: 12px 15px;
            flex-direction: column;
            justify-content: center;
        }
    }
</style>

</body>
</html>
