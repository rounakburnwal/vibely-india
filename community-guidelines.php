<?php
require_once __DIR__ . '/bootstrap.php';
$title = 'Community Guidelines';
$description = 'Vibely community guidelines for safe, respectful, and real dating connections.';
$supportEmail = app_support_email();
$lastUpdated = 'June 13, 2026';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= h($description) ?>">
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
        <span>Community Guidelines</span>
        <h1>Real connections need real respect.</h1>
        <p>Last updated: <?= h($lastUpdated) ?></p>
    </section>

    <section class="public-legal-card public-steps-card">
        <h2>Be respectful</h2>
        <p>Treat other people with care. Harassment, threats, abuse, hate, stalking, and repeated unwanted contact are not allowed.</p>

        <h2>Use real profile information</h2>
        <p>Use your real age, real photos, honest details, and genuine dating intent. Do not create fake profiles or impersonate others.</p>

        <h2>No scams or payment fraud</h2>
        <p>Do not ask for money, create fake payment stories, run off-platform fraud, or manipulate people using financial pressure.</p>

        <h2>No explicit or abusive content</h2>
        <p>Do not upload abusive, threatening, exploitative, or unsafe content. Unsafe uploads may be hidden, rejected, or reviewed by moderation.</p>

        <h2>Report and block when needed</h2>
        <p>If someone makes you uncomfortable, use report and block inside the app. Reports help Vibely review unsafe behavior and protect the community.</p>

        <h2>Dating safety tips</h2>
        <ul class="public-legal-list">
            <li>Meet only when you feel comfortable and ready.</li>
            <li>Choose public places for first meetings.</li>
            <li>Protect your personal information and private media.</li>
            <li>Tell someone you trust where you are going.</li>
            <li>Leave any situation that does not feel right.</li>
        </ul>

        <h2>Need help?</h2>
        <p>Contact <a href="mailto:<?= h($supportEmail) ?>">Vibely support</a> if you need help.</p>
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
