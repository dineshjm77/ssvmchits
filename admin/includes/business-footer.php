<footer class="business-footer">
    <span><?= business_auth_escape($_SESSION["business_branch_name"] ?? "") ?></span>
    <span>Powered by <strong><?= business_auth_escape($businessName) ?></strong></span>
</footer>

</div>

<script>
(function () {
    "use strict";

    var body = document.body;
    var sidebarToggle = document.getElementById("businessSidebarToggle");
    var sidebarClose = document.getElementById("businessSidebarClose");
    var sidebarOverlay = document.getElementById("businessSidebarOverlay");
    var profileButton = document.getElementById("businessProfileButton");
    var profileDropdown = document.getElementById("businessProfileDropdown");
    var mobileBreakpoint = 860;

    function isMobile() {
        return window.innerWidth <= mobileBreakpoint;
    }

    function closeMobileSidebar() {
        body.classList.remove("business-sidebar-open");

        if (sidebarOverlay) {
            sidebarOverlay.setAttribute("aria-hidden", "true");
        }

        if (sidebarToggle) {
            sidebarToggle.setAttribute("aria-expanded", "false");
        }
    }

    function openMobileSidebar() {
        body.classList.add("business-sidebar-open");

        if (sidebarOverlay) {
            sidebarOverlay.setAttribute("aria-hidden", "false");
        }

        if (sidebarToggle) {
            sidebarToggle.setAttribute("aria-expanded", "true");
        }
    }

    function applySavedState() {
        if (isMobile()) {
            body.classList.remove("business-sidebar-collapsed");
            closeMobileSidebar();
            return;
        }

        try {
            if (localStorage.getItem("ssvmBusinessSidebarCollapsed") === "1") {
                body.classList.add("business-sidebar-collapsed");
            } else {
                body.classList.remove("business-sidebar-collapsed");
            }
        } catch (error) {
            body.classList.remove("business-sidebar-collapsed");
        }

        closeMobileSidebar();
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener("click", function (event) {
            event.preventDefault();

            if (isMobile()) {
                if (body.classList.contains("business-sidebar-open")) {
                    closeMobileSidebar();
                } else {
                    openMobileSidebar();
                }

                return;
            }

            body.classList.toggle("business-sidebar-collapsed");

            try {
                localStorage.setItem(
                    "ssvmBusinessSidebarCollapsed",
                    body.classList.contains("business-sidebar-collapsed") ? "1" : "0"
                );
            } catch (error) {
                // The sidebar still works when browser storage is disabled.
            }
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener("click", closeMobileSidebar);
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener("click", closeMobileSidebar);
    }

    document.querySelectorAll(".business-sidebar a").forEach(function (link) {
        link.addEventListener("click", function () {
            if (isMobile()) {
                closeMobileSidebar();
            }
        });
    });

    if (profileButton && profileDropdown) {
        profileButton.addEventListener("click", function (event) {
            event.preventDefault();
            event.stopPropagation();

            var willOpen = !profileDropdown.classList.contains("show");
            profileDropdown.classList.toggle("show", willOpen);
        });

        document.addEventListener("click", function (event) {
            if (
                !profileDropdown.contains(event.target) &&
                !profileButton.contains(event.target)
            ) {
                profileDropdown.classList.remove("show");
            }
        });
    }

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeMobileSidebar();

            if (profileDropdown) {
                profileDropdown.classList.remove("show");
            }
        }
    });

    var resizeTimer = null;

    window.addEventListener("resize", function () {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(applySavedState, 120);
    });

    applySavedState();
})();
</script>

<style>
    .business-footer {
        min-height: 52px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 0 24px;
        color: var(--muted);
        background: var(--card-bg);
        border-top: 1px solid var(--border);
        font-size: 8px;
    }

    .business-footer strong {
        color: var(--primary);
    }

    @media (max-width: 520px) {
        .business-footer {
            padding: 12px 15px;
            flex-direction: column;
            justify-content: center;
        }
    }
</style>

</body>
</html>
