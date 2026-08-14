SSVM PLATFORM-WIDE DYNAMIC THEME
================================

This package changes the complete Super Admin template, not only the sidebar.
It includes the updated dashboard, settings page, theme loader, header, sidebar,
topbar and footer.

INSTALLATION
------------
1. Back up your current platform files.
2. Upload the platform folder into ssvm/ and overwrite matching files.
3. Keep these existing files:
   ssvm/includes/database.php
   ssvm/platform/includes/platform-auth.php
4. Open /ssvm/platform/settings/
5. The required tables are created automatically. When hosting blocks CREATE
   TABLE, import platform/settings/platform-dynamic-theme.sql manually.
6. Give platform/uploads/settings write permission (normally 755).

DYNAMIC SETTINGS
----------------
- Font family: Inter, Poppins, Roboto, Open Sans, Lato, Nunito, Montserrat
- Base text size
- Heading size
- Sidebar text size
- Topbar text size
- Input text size
- Table text size
- Button text size
- All platform, page, card, sidebar, text, form and status colours
- Sidebar width and topbar height
- Page and card padding
- Card, input and button radius
- Card shadow
- Compact mode
- Show/hide topbar search
- Show/hide dashboard quick actions
- Logo and favicon
- Live theme preview and presets

USING THE THEME ON EVERY NEW PLATFORM PAGE
------------------------------------------
Load the standard common includes:

include '../includes/platform-header.php';
include '../includes/platform-sidebar.php';

The header automatically loads platform-theme.php and provides variables:

var(--font-family)
var(--font-size-base)
var(--font-size-heading)
var(--font-size-sidebar)
var(--font-size-topbar)
var(--font-size-input)
var(--font-size-table)
var(--font-size-button)
var(--primary)
var(--secondary)
var(--page-bg)
var(--card-bg)
var(--heading)
var(--text)
var(--muted)
var(--border)
var(--input-bg)
var(--input-border)
var(--sidebar-width)
var(--topbar-height)
var(--page-padding)
var(--card-padding)
var(--card-radius)
var(--button-radius)
var(--card-shadow)

Use these variables instead of hard-coded font sizes, colours and spacing.
