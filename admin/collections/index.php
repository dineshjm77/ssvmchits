<?php
require_once __DIR__ . "/../includes/business-auth.php";
business_login_check(true);

$pageTitle = "Collections";
$pageHeading = "Collections";

include __DIR__ . "/../includes/business-header.php";
include __DIR__ . "/../includes/business-sidebar.php";
?>
<div class="business-main-shell">
    <?php include __DIR__ . "/../includes/business-topbar.php"; ?>
    <main class="business-page-content">
        <section class="business-card" style="padding:28px;text-align:center">
            <i class="bi bi-tools" style="color:var(--primary);font-size:30px"></i>
            <h1 style="margin:14px 0 0;color:var(--heading);font-size:18px">Collections Module</h1>
            <p style="margin:8px 0 0;color:var(--secondary);font-size:10px">
                This module will be created in the next development step.
            </p>
        </section>
    </main>
    <?php include __DIR__ . "/../includes/business-footer.php"; ?>
