<?php
$bodyClass = 'route-' . str_replace('-', '_', $route);
$metaDescription = match ($route) {
    'privacy' => 'How Vibely protects data, privacy, safety records, and account choices.',
    'terms' => 'The terms for using Vibely, a verified local dating app experience.',
    'guidelines' => 'Community guidelines for safe, respectful Vibely connections.',
    'support', 'contact' => 'Contact Vibely support for account, safety, billing, or product help.',
    default => 'Vibely is a premium mobile-first dating app for verified local connections. Find your vibe.',
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= h($metaDescription) ?>">
    <meta name="theme-color" content="#fbf7f2">
    <meta property="og:title" content="<?= h($title) ?> | Vibely">
    <meta property="og:description" content="<?= h($metaDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?= h(asset_url('icons/vibely-logo.png')) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?= h(base_url('manifest.webmanifest')) ?>">
    <link rel="icon" href="<?= h(asset_url('icons/vibely-logo.png')) ?>" type="image/png">
    <title><?= h($title) ?> | Vibely</title>
    <link rel="stylesheet" href="<?= h(asset_url('css/app.css')) ?>">
</head>
<body class="<?= h($bodyClass) ?>">
<script>window.VIBELY_SW_URL = <?= json_encode(base_url('sw.js')) ?>;</script>
<div class="app-shell">
    <?php if ($user): ?>
        <header class="topbar">
            <a class="brand-mini" href="<?= h(app_url('discover')) ?>" aria-label="Vibely home">
                <img class="brand-mark" src="<?= h(asset_url('icons/vibely-logo.png')) ?>" alt="Vibely">
                <span>Vibely</span>
            </a>
            <nav class="topbar-actions">
                <?php $unreadNotifications = db_available() ? unread_notification_count((int) $user['id']) : 0; ?>
                <a class="notification-link" href="<?= h(app_url('notifications')) ?>" aria-label="Notifications">
                    <span>Updates</span>
                    <?php if ($unreadNotifications): ?><strong><?= h((string) min(99, $unreadNotifications)) ?></strong><?php endif; ?>
                </a>
                <?php if (($user['role'] ?? 'member') === 'admin'): ?>
                    <a class="text-link" href="<?= h(app_url('admin')) ?>">Admin</a>
                <?php endif; ?>
                <a class="avatar-link" href="<?= h(app_url('settings')) ?>">
                    <?php $topProfile = db_available() ? profile_for_user((int) $user['id']) : null; ?>
                    <?= h(initials($topProfile['name'] ?? 'Vibely')) ?>
                </a>
            </nav>
        </header>
    <?php endif; ?>

    <main class="screen">
        <?php render_flashes(); ?>
