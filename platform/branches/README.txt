SSVM PLATFORM BRANCHES — DYNAMIC THEME VERSION
==============================================

Upload and replace the complete folder:

ssvm/platform/branches/

This version keeps the existing branch functionality and applies the global
Platform Settings → Theme settings to every branch page.

Theme values applied
--------------------
- Font family
- Base font size
- Heading font size
- Input font size
- Table font size
- Button font size
- Page spacing
- Card spacing
- Compact mode
- Primary and secondary colours
- Success, warning and danger colours
- Page, card and input backgrounds
- Heading, normal and muted text colours
- Border and input focus colours
- Card, input and button radius
- Card shadow

Pages included
--------------
- index.php
- add.php
- edit.php
- view.php
- status.php
- _bootstrap.php
- _form.php
- _styles.php

Required common template files
------------------------------
The project must use the dynamic versions of:

platform/includes/platform-theme.php
platform/includes/platform-header.php
platform/includes/platform-sidebar.php
platform/includes/platform-topbar.php
platform/includes/platform-footer.php

All branch pages already load platform-header.php, which loads
platform-theme.php and creates the shared CSS variables.

No database change is required for this theme update.
