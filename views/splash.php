<section class="splash-grid">
    <div class="splash-copy">
        <div class="logo-lockup">
            <img class="logo-mark" src="<?= h(asset_url('icons/vibely-logo.png')) ?>" alt="Vibely logo">
            <p class="eyebrow">Find your vibe.</p>
            <h1>Vibely</h1>
            <p class="lead">Dating feels better when the vibe is real.</p>
        </div>
        <div class="hero-actions">
            <a class="button primary" href="<?= h(app_url('signup')) ?>">Create account</a>
            <a class="button ghost" href="<?= h(app_url('login')) ?>">Sign in</a>
        </div>
    </div>
    <div class="phone-preview" aria-hidden="true">
        <div class="preview-card preview-card-main">
            <div class="preview-photo gradient-one"></div>
            <div class="preview-lines">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
        <div class="preview-card preview-card-float">
            <p>My perfect Sunday is...</p>
            <strong>slow coffee, a city walk, and a playlist swap.</strong>
        </div>
    </div>
</section>
