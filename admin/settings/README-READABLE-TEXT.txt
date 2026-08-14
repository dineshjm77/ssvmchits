SSVM SETTINGS READABLE TEXT UPDATE
==================================

Problem fixed
-------------
Role permission names, permission keys, form labels, buttons, table text,
card descriptions and other settings-page text were using fixed 7px, 8px
and 9px CSS values.

Files to replace
----------------
admin/includes/business-theme.php
admin/settings/_styles.php
admin/settings/role-permissions.php
admin/settings/theme.php

Database update
---------------
Import:

admin/settings/readable-text-default-update.sql

This updates only old/tiny saved values. Existing custom values that are
already larger are preserved.

New readable defaults
---------------------
Base text:              14px
Page heading:           24px
Section/card heading:   14px
Paragraph text:         11px
Form labels:            10px
Table text:             10px
Button text:            10px
Topbar text:            14px
Sidebar text:           12px
Summary label:          10px
Summary value:          22px
Summary subtext:         9px

Dynamic behavior
----------------
All settings pages now use the values saved in:

Admin > Settings > Theme > Typography

The role-permissions page also includes:
- larger permission rows
- larger permission names and keys
- larger checkboxes
- Select All
- Clear All
- automatic module checkbox state
