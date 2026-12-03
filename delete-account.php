<?php
require_once __DIR__ . '/bootstrap.php';
$title = 'Delete Account';
$description = 'How to request deletion of a Vibely account and what happens after deletion.';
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
        <span>Delete Account</span>
        <h1>You can request account deletion anytime.</h1>
        <p>Last updated: <?= h($lastUpdated) ?></p>
    </section>

    <section class="public-legal-card public-steps-card">
        <h2>How to request deletion</h2>
        <ol>
            <li>Email <a href="mailto:<?= h($supportEmail) ?>">Vibely support</a> from your registered email address.</li>
            <li>Use the subject line: <strong>Delete my Vibely account</strong>.</li>
            <li>Include your registered email or phone number so our support team can verify ownership.</li>
            <li>Tell us if the request is for privacy, account closure, or account access reasons.</li>
        </ol>

        <h2>Expected processing time</h2>
        <p>We aim to review eligible deletion requests within 30 days after verification.</p>

        <h2>What deletion covers</h2>
        <p>Deletion can include your profile, photos, prompts, interests, likes, matches, chat content, photo messages, voice notes, notification tokens, referral records linked to your account, and account settings where deletion is legally allowed.</p>

        <h2>What may be retained</h2>
        <p>Some records may be retained where required for safety, fraud prevention, moderation review, payment disputes, abuse handling, or legal compliance. This can include payment records, fraud or security logs, and moderation history for a limited period.</p>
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
