<?php
require_once __DIR__ . '/bootstrap.php';
$title = 'Terms';
$description = 'Terms for using Vibely India safely, honestly, and respectfully.';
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
        <span>Terms</span>
        <h1>Use Vibely with honesty and care.</h1>
        <p>Last updated: <?= h($lastUpdated) ?></p>
    </section>

    <section class="public-legal-card">
        <h2>18+ only</h2>
        <p>You must be at least 18 years old to create an account, pre-join, subscribe, or use Vibely.</p>

        <h2>Your account and profile</h2>
        <p>Use accurate information, keep your login secure, upload only content you have the right to use, and do not impersonate another person. Vibely profiles may include photos, prompts, interests, city, dating intention, verification state, and subscription state.</p>

        <h2>Discovery, likes, matches, and chat</h2>
        <p>Vibely offers discovery, likes, matches, replies, photo messages, voice notes, notifications, reports, and blocks. You agree to use these features respectfully and not to harass, spam, scam, threaten, abuse, or mislead other users.</p>

        <h2>Respectful behavior is required</h2>
        <ul class="public-legal-list">
            <li>No harassment, hate, threats, stalking, extortion, or repeated unwanted contact.</li>
            <li>No fake profiles, impersonation, payment fraud, romance scams, or illegal activity.</li>
            <li>No explicit abusive content, unsafe uploads, or deceptive behavior.</li>
        </ul>

        <h2>Premium plans</h2>
        <p>Vibely premium plans are Spark, Prime, and Aura. Premium access is activated only after server-side verification of a successful payment. Pricing, features, and plan availability may change as Vibely grows.</p>

        <h2>Payments and moderation</h2>
        <p>Premium payments are processed through PayU and verified server-side. Reports, verification submissions, uploaded photos, and safety moderation items may be reviewed when needed to keep the platform safe.</p>

        <h2>Account restriction rights</h2>
        <p>Vibely may warn, restrict discovery, remove content, suspend accounts, soft delete accounts, or block access when these terms or safety standards are violated.</p>

        <h2>Your responsibility</h2>
        <p>You are responsible for the content you upload, the conversations you start, and how you use the service. If you need help, contact <a href="mailto:<?= h($supportEmail) ?>">Vibely support</a>.</p>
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
