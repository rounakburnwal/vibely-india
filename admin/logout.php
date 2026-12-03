<?php
require __DIR__ . '/includes/bootstrap.php';
logout_user();
flash('success', 'Signed out of Vibely Admin.');
header('Location: ' . panel_page_url('login'));
exit;
