<?php
require_once __DIR__ . '/bootstrap.php';
$title = 'Privacy Policy';
$description = 'How Vibely handles account data, profile details, chats, payments, safety records, notifications, referrals, and privacy requests.';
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
        <span>Privacy Policy</span>
        <h1>Your data should feel handled with care.</h1>
        <p>Last updated: <?= h($lastUpdated) ?></p>
    </section>

    <section class="public-legal-card">
        <h2>Data Fiduciary and consent</h2>
        <p>The operator of this site and app is responsible for personal data collected through this deployment. The operator should publish how data is used, retained, and protected before accepting real users.</p>

        <h2>What Vibely collects</h2>
        <p>Vibely may collect your name, phone number, email address, age, city or location, profile details, photos, prompts, likes, passes, matches, chats, reports, blocks, payment details, referral activity, notification tokens, and basic device or technical information needed to operate the service.</p>

        <h2>Why Vibely collects this data</h2>
        <p>We use account and profile data to support signup, onboarding, discovery, matching, communication, profile safety, payment support, fraud prevention, support requests, and general product reliability.</p>

        <h2>Pre-join lead data</h2>
        <p>If the operator enables an early access list, contact details may be collected for availability updates and city-based early access communications.</p>

        <h2>Messages, media, and safety records</h2>
        <p>Profile photos, prompts, chat messages, photo messages, voice notes, reports, blocks, and verification details may be reviewed when needed to investigate abuse, respond to safety concerns, or enforce Vibely policies.</p>

        <h2>Payments, referrals, and notifications</h2>
        <p>PayU is used for payment processing. Vibely may also store referral activity, premium access records for Spark, Prime, and Aura, and notification token data so the app can deliver the expected premium, referral, and notification experience.</p>

        <h2>Third-party service providers</h2>
        <p>We may use trusted third-party providers such as our hosting provider, PayU for payments, Firebase/FCM for notifications, and future SMS/OTP or analytics vendors when required to run Vibely securely and reliably.</p>

        <h2>How long data is kept</h2>
        <p>We keep active account data while your account remains in use. Some records such as payment logs, moderation history, fraud prevention records, blocked-user records, and legal compliance data may be retained for a limited period when required for safety, disputes, or legal obligations.</p>

        <h2>Your rights and choices</h2>
        <ul class="public-legal-list">
            <li>Request access to personal data linked to your account or pre-join submission.</li>
            <li>Request correction of inaccurate profile or contact information.</li>
            <li>Request deletion of eligible account or pre-join data.</li>
            <li>Withdraw consent for launch updates or other optional communications.</li>
            <li>Use in-app safety tools such as report, block, and notification settings where available.</li>
        </ul>

        <h2>18+ only</h2>
        <p>Vibely is intended only for adults aged 18 and above. Under-18 access, registration, or pre-join use is not allowed.</p>

        <h2>Grievance and contact</h2>
        <p>For privacy questions, access requests, correction requests, deletion requests, grievance handling, or consent withdrawal, contact <a href="mailto:<?= h($supportEmail) ?>">Vibely support</a>. Please include your registered email or phone number so we can verify the request safely.</p>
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
