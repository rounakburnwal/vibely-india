<?php
$user = require_auth();
$latestRequest = fetch_one('SELECT * FROM verification_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 1', [(int) $user['id']]);
?>
<section class="stack-page narrow">
    <div class="section-heading">
        <p class="eyebrow">Selfie verification</p>
        <h1>Verify your profile</h1>
        <p>Take a quick selfie so people know you are real. This is only used for verification.</p>
    </div>

    <div class="verification-card">
        <div class="verification-ring">
            <span><?= h(initials(profile_for_user((int) $user['id'])['name'] ?? 'V')) ?></span>
        </div>
        <div>
            <h2>Status: <?= h($user['is_verified'] ? 'Approved' : ucfirst($latestRequest['status'] ?? 'Pending')) ?></h2>
            <p>Your verification photo stays private and is reviewed only for trust and safety.</p>
        </div>
    </div>

    <form method="post" enctype="multipart/form-data" class="form-panel">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verification">
        <label>
            <span>Verification selfie</span>
            <input class="file-input" type="file" name="selfie" accept="image/jpeg,image/png,image/webp">
        </label>
        <button class="button primary full" type="submit">Take selfie</button>
        <a class="button ghost full" href="<?= h(app_url('discover')) ?>">Skip for now</a>
    </form>
</section>
