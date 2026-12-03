<?php
require_once __DIR__ . '/bootstrap.php';
$title = 'Support';
$description = 'Contact Vibely support for account help, safety issues, billing questions, profile changes, and launch support.';
$supportEmail = app_support_email();
$lastUpdated = 'June 13, 2026';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= h($description) ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?= h($title) ?> | Vibely India</title>
    <link rel="icon" href="<?= h(asset_url('icons/vibely-logo.png')) ?>" type="image/png">
    <link rel="stylesheet" href="<?= h(asset_url('css/app.css')) ?>">
</head>
<body class="public-legal-body">
<main class="public-legal-page">
    <nav class="public-legal-nav">
        <a class="public-legal-brand" href="<?= h(base_url()) ?>">
            <img src="<?= h(asset_url('icons/vibely-logo.png')) ?>" alt="Vibely">
            <span>Vibely</span>
        </a>
        <a class="public-legal-back" href="<?= h(base_url()) ?>">Back to home</a>
    </nav>

    <section class="public-legal-hero">
        <span>Support</span>
        <h1>Need help? We are here.</h1>
        <p>Last updated: <?= h($lastUpdated) ?></p>
    </section>

    <section class="public-legal-card public-support-grid">
        <a href="mailto:<?= h($supportEmail) ?>">
            <span>Email support</span>
            <strong><?= h($supportEmail) ?></strong>
        </a>
        <a href="<?= h(base_url('delete-account')) ?>">
            <span>Account</span>
            <strong>Delete account request</strong>
        </a>
        <a href="<?= h(base_url('privacy-policy')) ?>">
            <span>Privacy</span>
            <strong>Data and choices</strong>
        </a>
    </section>

    <section class="public-legal-card">
        <h2>Support categories</h2>
        <ul class="public-legal-list">
            <li>Account help, signup, login, and profile access issues.</li>
            <li>Safety or report issues, harassment, or fake profile concerns.</li>
            <li>Payment issues related to Spark, Prime, Aura, or PayU.</li>
            <li>Delete account requests and privacy-related help.</li>
            <li>Locked profile updates such as name, city, or dating intention requests.</li>
            <li>Suspension appeals and moderation review questions.</li>
        </ul>

        <h2>For urgent safety issues</h2>
        <p>If someone is harassing, impersonating, scamming, or making you uncomfortable, use report or block inside the app and email us with the same registered email or phone number if you need follow-up help.</p>
    </section>

    <footer class="public-legal-footer">
        <a href="<?= h(base_url('privacy-policy')) ?>">Privacy Policy</a>
        <a href="<?= h(base_url('terms')) ?>">Terms</a>
        <a href="<?= h(base_url('community-guidelines')) ?>">Community Guidelines</a>
        <a href="<?= h(base_url('delete-account')) ?>">Delete Account</a>
        <a href="<?= h(base_url('support')) ?>">Support</a>
    </footer>
</main>
</body>
</html>
