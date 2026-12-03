<section class="center-stage">
    <div class="logo-lockup">
        <img class="logo-mark" src="<?= h(asset_url('icons/vibely-logo.png')) ?>" alt="Vibely logo">
        <p class="eyebrow">Database setup</p>
        <h1>Connect MySQL to start Vibely.</h1>
        <p class="lead">Create a database named <strong>vibely</strong>, import <strong>database/schema.sql</strong>, then <strong>database/migrate_phase2.sql</strong>, then <strong>database/seed.sql</strong> for demo users.</p>
    </div>
    <div class="setup-card">
        <p>Default local config uses MySQL at <strong>127.0.0.1</strong> with user <strong>root</strong> and no password. You can override it with environment variables in <strong>config/config.php</strong>.</p>
    </div>
</section>
