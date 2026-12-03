<?php require_guest(); ?>
<section class="auth-layout">
    <div class="auth-card">
        <p class="eyebrow">Welcome back</p>
        <h1>Sign in to Vibely.</h1>
        <p>Continue with your email or phone. Your privacy stays protected.</p>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <label>
                <span>Email or phone</span>
                <input name="login" autocomplete="username" required placeholder="you@example.com">
            </label>
            <label>
                <span>Password</span>
                <div class="password-field">
                    <input type="password" name="password" autocomplete="current-password" required placeholder="At least 8 characters" data-password-input>
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">Show</button>
                </div>
            </label>
            <p class="trust-note">Your privacy stays protected.</p>
            <button class="button primary full" type="submit">Continue</button>
        </form>
        <p class="switch-auth">New here? <a href="<?= h(app_url('signup')) ?>">Create an account</a></p>
    </div>
</section>
