<?php global $config; ?>
<section class="stack-page narrow legal-page">
    <div class="section-heading">
        <p class="eyebrow">Contact</p>
        <h1>Reach Vibely.</h1>
        <p>Use this launch contact route until a dedicated helpdesk integration is added.</p>
    </div>

    <div class="form-panel">
        <h2>Support email</h2>
        <p><a class="text-link" href="mailto:<?= h($config['app']['support_email']) ?>"><?= h($config['app']['support_email']) ?></a></p>
        <h2>Safety escalation</h2>
        <p>For urgent safety concerns, report the user in-app and email support with the same account email or phone number.</p>
    </div>
</section>
