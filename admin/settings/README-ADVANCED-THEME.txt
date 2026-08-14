SSVM ADVANCED BUSINESS DYNAMIC THEME UPDATE
===========================================

Replace these files
-------------------
admin/dashboard.php
admin/includes/business-theme.php
admin/includes/business-header.php
admin/includes/business-sidebar.php
admin/includes/business-topbar.php
admin/settings/theme.php
admin/settings/_styles.php

Then import
-----------
admin/settings/theme-dashboard-design.sql

New dynamic controls
--------------------
Typography:
- Font family
- Base text size
- Page header size
- Content-card header size
- Paragraph size
- Label size
- Table text size
- Button text size
- Topbar title size
- Sidebar menu text size

Dashboard summary cards:
- Number of desktop columns
- Minimum card width
- Minimum card height
- Horizontal and vertical padding
- Gap between cards
- Card radius
- Card background and border
- Label, value and small-text colours
- Label, value and small-text sizes
- Icon box and icon size
- Horizontal or vertical layout
- Left or centre alignment
- Independent card shadow

Normal content cards:
- Card background
- Header background
- Body background
- Header padding
- Body padding
- Header and paragraph text sizes
- Card radius and shadow

Scope priority
--------------
1. Business theme
2. Branch theme
3. Role theme

Role themes store the complete theme as JSON, so the new controls also work
without adding columns to the role-theme table.

Installation order
------------------
1. Back up the existing files.
2. Import theme-dashboard-design.sql once.
3. Replace all listed PHP files.
4. Open admin/settings/theme.php.
5. Save the Business theme first.
6. Hard-refresh the browser with Ctrl+F5.

Important
---------
Pages must use business-header.php and the shared CSS variable names for the
saved theme to apply. The included dashboard.php already uses every new
summary-card and content-card variable.
