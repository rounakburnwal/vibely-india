<?php $supportEmail = app_support_email(); ?>
<section class="stack-page narrow legal-page">
    <div class="section-heading">
        <p class="eyebrow">Support</p>
        <h1>We can help with account, safety, and billing issues.</h1>
        <p>For launch, support is handled by email while ticketing and in-app support workflows are prepared.</p>
    </div>

    <div class="settings-grid">
        <a class="settings-row" href="mailto:<?= h($supportEmail) ?>">
            <span>Email support</span>
            <strong><?= h($supportEmail) ?></strong>
        </a>
        <a class="settings-row" href="<?= h(app_url('safety')) ?>">
            <span>Safety center</span>
            <strong>Report or block</strong>
        </a>
        <a class="settings-row" href="<?= h(app_url('contact')) ?>">
            <span>Contact</span>
            <strong>Launch placeholder</strong>
        </a>
    </div>
</section>
