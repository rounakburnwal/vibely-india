<section class="admin-login-v2">
    <div class="admin-login-orb orb-one"></div>
    <div class="admin-login-orb orb-two"></div>
    <article class="admin-login-card">
        <div class="admin-login-brand">
            <img class="admin-brand-mark" src="<?= h(asset_url('icons/vibely-logo.png')) ?>" alt="Vibely logo">
            <div>
                <p>Vibely Admin</p>
                <span>Operations console</span>
            </div>
        </div>
        <div class="admin-login-copy">
            <p class="admin-kicker">Founder control room</p>
            <h1>Sign in to monitor trust, growth, and revenue.</h1>
            <p>UI-only Phase 1 preview. Real admin authentication stays unchanged.</p>
        </div>
        <form class="admin-login-form" action="<?= h(app_url('login')) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="redirect" value="admin">
            <label>
                <span>Email</span>
                <input type="email" name="login" placeholder="owner@vibely.local" autocomplete="email" required>
            </label>
            <label>
                <span>Password</span>
                <input type="password" name="password" placeholder="Enter password" autocomplete="current-password" required>
            </label>
            <div class="admin-login-row">
                <label class="admin-check"><input type="checkbox"> <span>Remember me</span></label>
                <a href="<?= h(app_url('login')) ?>">Use live login</a>
            </div>
            <div class="admin-form-error">Error placeholder appears here for invalid admin credentials.</div>
            <button type="submit">Open live sign in</button>
        </form>
    </article>
</section>
