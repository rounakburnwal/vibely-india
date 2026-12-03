<?php require_guest(); ?>
<section class="auth-layout">
    <div class="auth-card">
        <p class="eyebrow">18+ only</p>
        <h1>Create your Vibely account.</h1>
        <p>Use your Indian mobile number to begin. Your privacy stays protected.</p>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="signup">
            <label>
                <span>Email</span>
                <input type="email" name="email" autocomplete="email" placeholder="you@example.com">
            </label>
            <label>
                <span>Phone</span>
                <div class="phone-field" data-indian-phone-field>
                    <span class="phone-prefix" aria-hidden="true">+91</span>
                    <input type="tel" name="phone" autocomplete="tel-national" inputmode="numeric" required minlength="10" maxlength="10" pattern="[6-9][0-9]{9}" placeholder="98765 43210" data-indian-phone-input>
                </div>
            </label>
            <label>
                <span>Password</span>
                <div class="password-field">
                    <input type="password" name="password" autocomplete="new-password" required minlength="8" placeholder="At least 8 characters" data-password-input>
                    <button type="button" class="password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false">Show</button>
                </div>
            </label>
            <p class="trust-note">Your privacy stays protected.</p>
            <button class="button primary full" type="submit">Continue</button>
        </form>
        <p class="switch-auth">Already joined? <a href="<?= h(app_url('login')) ?>">Sign in</a></p>
    </div>
</section>
