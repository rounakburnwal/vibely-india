<?php
require __DIR__ . '/includes/bootstrap.php';

if (($_GET['export'] ?? '') === 'csv') {
    $admin = panel_require_admin('overview');
    panel_export_pre_join_leads_csv($admin);
}

panel_render('pre-join-leads', 'Pre-Join Leads', 'overview');
