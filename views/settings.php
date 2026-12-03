<?php
$user = require_auth();
$profile = profile_for_user((int) $user['id']);
$photo = profile_photo_for_user((int) $user['id']);
$tier = premium_tier_for_user((int) $user['id']);
$blocked = fetch_all(
    'SELECT user_blocks.*, profiles.name
     FROM user_blocks
     INNER JOIN profiles ON profiles.user_id = user_blocks.blocked_user_id
     WHERE user_blocks.blocker_user_id = ? AND user_blocks.status = "active"
     ORDER BY user_blocks.created_at DESC',
    [(int) $user['id']]
);
$latestVerification = fetch_one('SELECT * FROM verification_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 1', [(int) $user['id']]);
$strength = profile_strength((int) $user['id']);
$notificationPrefs = notification_preferences((int) $user['id']);
?>
<section class="stack-page">
    <div class="settings-hero">
        <div class="settings-avatar <?= $photo ? '' : 'gradient-three' ?>">
            <?php if ($photo): ?>
                <img src="<?= h(upload_url($photo['path'])) ?>" alt="<?= h($profile['name'] ?? 'Profile') ?>">
            <?php else: ?>
                <span><?= h(initials($profile['name'] ?? 'V')) ?></span>
            <?php endif; ?>
        </div>
        <div>
            <p class="eyebrow">Profile</p>
            <h1><?= h($profile['name'] ?? 'Finish profile') ?></h1>
            <p><?= h($profile ? $profile['city'] . ' / ' . $profile['dating_intention'] : 'Complete your setup') ?></p>
        </div>
    </div>

    <div class="settings-grid">
        <a class="settings-row" href="<?= h(app_url('profile-setup')) ?>">
            <span>Edit profile</span>
            <strong>Photos, prompts, interests</strong>
        </a>
        <a class="settings-row" href="<?= h(app_url('verification')) ?>">
            <span>Verification</span>
            <strong><?= $user['is_verified'] ? 'Verified' : 'Submit selfie' ?></strong>
        </a>
        <a class="settings-row" href="<?= h(app_url('matches')) ?>">
            <span>Matches</span>
            <strong>Chats after mutual likes</strong>
        </a>
        <a class="settings-row" href="<?= h(app_url('premium')) ?>">
            <span>Plan</span>
            <strong><?= h(premium_display_name($tier)) ?></strong>
        </a>
        <a class="settings-row" href="<?= h(app_url('safety')) ?>">
            <span>Safety center</span>
            <strong>Report and block tools</strong>
        </a>
        <a class="settings-row" href="<?= h(app_url('logout')) ?>">
            <span>Sign out</span>
            <strong><?= h($user['email'] ?: $user['phone'] ?: 'Account') ?></strong>
        </a>
    </div>

    <div class="profile-strength-card">
        <div class="strength-ring" style="--strength: <?= h((string) $strength['score']) ?>%">
            <span><?= h((string) $strength['score']) ?>%</span>
        </div>
        <div>
            <p class="eyebrow">Profile strength</p>
            <h2><?= $strength['score'] >= 80 ? 'Looking strong' : 'Worth polishing' ?></h2>
            <p><?= h($strength['tips'] ? implode(' / ', array_slice($strength['tips'], 0, 3)) : 'Your profile is ready for meaningful discovery.') ?></p>
        </div>
    </div>

    <div class="form-panel">
        <p class="eyebrow">Privacy</p>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_privacy">
            <label class="choice-chip inline-choice">
                <input type="checkbox" name="is_visible" value="1" <?= !empty($profile['is_visible']) ? 'checked' : '' ?>>
                <span>Show my profile in discovery</span>
            </label>
            <button class="button ghost full" type="submit">Save privacy</button>
        </form>
        <div class="settings-row inline-status-row">
            <span>Verification status</span>
            <strong><?= h($user['is_verified'] ? 'Verified' : ucfirst($latestVerification['status'] ?? 'Not submitted')) ?></strong>
        </div>
    </div>

    <div class="form-panel">
        <p class="eyebrow">Notifications</p>
        <form method="post" class="chip-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_notification_preferences">
            <?php foreach ([
                'new_match' => 'New matches',
                'new_message' => 'Messages',
                'profile_liked' => 'Profile likes',
                'verification_approved' => 'Verification',
                'premium_activated' => 'Premium activated',
                'premium_expiring' => 'Premium reminders',
                'report_action_update' => 'Report updates',
                'boost_ending' => 'Boost ending',
                'push_enabled' => 'Firebase push placeholder',
            ] as $field => $label): ?>
                <label class="choice-chip">
                    <input type="checkbox" name="<?= h($field) ?>" value="1" <?= !empty($notificationPrefs[$field]) ? 'checked' : '' ?>>
                    <span><?= h($label) ?></span>
                </label>
            <?php endforeach; ?>
            <button class="button ghost full" type="submit">Save notifications</button>
        </form>
    </div>

    <?php if ($blocked): ?>
        <div class="list-stack">
            <p class="eyebrow">Blocked users</p>
            <?php foreach ($blocked as $block): ?>
                <div class="conversation-row">
                    <div class="row-avatar"><?= h(initials($block['name'])) ?></div>
                    <div>
                        <h2><?= h($block['name']) ?></h2>
                        <p>Blocked on <?= h(date('M j, Y', strtotime($block['created_at']))) ?></p>
                    </div>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="unblock_user">
                        <input type="hidden" name="blocked_user_id" value="<?= h((string) $block['blocked_user_id']) ?>">
                        <button class="button ghost" type="submit">Unblock</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="safety-grid">
        <article>
            <h2>Safety tips</h2>
            <p>Meet in public, keep early conversations in Vibely, and report anything that feels off.</p>
        </article>
        <article>
            <h2>Account removal</h2>
            <p>Soft delete hides your profile and removes access while preserving safety records.</p>
            <form method="post" data-confirm="Delete your Vibely account?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_account_request">
                <button class="button ghost full" type="submit">Delete account</button>
            </form>
        </article>
    </div>
</section>
