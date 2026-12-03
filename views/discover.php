<?php
$user = require_auth();
$tier = premium_tier_for_user((int) $user['id']);
$filters = [
    'city' => trim((string) ($_GET['city'] ?? '')),
    'min_age' => trim((string) ($_GET['min_age'] ?? '')),
    'max_age' => trim((string) ($_GET['max_age'] ?? '')),
    'gender' => trim((string) ($_GET['gender'] ?? '')),
    'interest' => trim((string) ($_GET['interest'] ?? '')),
    'verified_only' => !empty($_GET['verified_only']),
    'recently_active' => !empty($_GET['recently_active']),
];
$profile = next_discover_profile((int) $user['id'], $filters);
$likeLimit = like_limit_status((int) $user['id']);
$activeBoost = active_profile_boost((int) $user['id']);
$matchedProfile = null;
$matchedPhoto = null;
$matchedId = (int) ($_GET['matched'] ?? 0);
if ($matchedId) {
    $matched = match_for_user($matchedId, (int) $user['id']);
    if ($matched) {
        $otherId = (int) $matched['user_one_id'] === (int) $user['id'] ? (int) $matched['user_two_id'] : (int) $matched['user_one_id'];
        $matchedProfile = public_profile($otherId);
        $matchedPhoto = profile_photo_for_user($otherId);
    }
}
?>
<section class="discover-screen">
    <div class="discover-header">
        <div>
            <p class="eyebrow">Discover</p>
            <h1>Nearby vibes</h1>
        </div>
        <a class="pill-link" href="<?= h(app_url('premium')) ?>">
            <?= h($likeLimit['remaining'] === null ? premium_display_name($tier) : $likeLimit['remaining'] . ' likes') ?>
        </a>
    </div>

    <form method="get" class="filter-panel">
        <input type="hidden" name="route" value="discover">
        <label>
            <span>City</span>
            <input name="city" value="<?= h($filters['city']) ?>" placeholder="Mumbai">
        </label>
        <?php if (in_array($tier, ['plus', 'elite'], true)): ?>
            <label>
                <span>Min age</span>
                <input type="number" min="18" max="99" name="min_age" value="<?= h($filters['min_age']) ?>">
            </label>
            <label>
                <span>Max age</span>
                <input type="number" min="18" max="99" name="max_age" value="<?= h($filters['max_age']) ?>">
            </label>
            <label>
                <span>Gender</span>
                <select name="gender">
                    <option value="">Any</option>
                    <?php foreach (['Woman', 'Man', 'Non-binary', 'Prefer to self-describe'] as $gender): ?>
                        <option value="<?= h($gender) ?>" <?= selected($filters['gender'], $gender) ?>><?= h($gender) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <?php if ($tier === 'elite'): ?>
            <label>
                <span>Interest</span>
                <input name="interest" value="<?= h($filters['interest']) ?>" placeholder="Coffee">
            </label>
            <label class="choice-chip inline-choice">
                <input type="checkbox" name="verified_only" value="1" <?= $filters['verified_only'] ? 'checked' : '' ?>>
                <span>Verified only</span>
            </label>
            <label class="choice-chip inline-choice">
                <input type="checkbox" name="recently_active" value="1" <?= $filters['recently_active'] ? 'checked' : '' ?>>
                <span>Recently active</span>
            </label>
        <?php endif; ?>
        <button class="button ghost full" type="submit">Apply filters</button>
    </form>

    <?php if ($tier === 'elite'): ?>
        <div class="boost-band">
            <div>
                <p class="eyebrow">Elite boost</p>
                <h2><?= $activeBoost ? 'Boost active until ' . h(date('g:i A', strtotime($activeBoost['period_end']))) : 'Move higher in discovery' ?></h2>
            </div>
            <?php if (!$activeBoost): ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="activate_boost">
                    <button class="button primary" type="submit" data-loading-label="Boosting">Boost</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (!$profile): ?>
        <div class="empty-state">
            <p class="eyebrow">All caught up</p>
            <h2>You have seen everyone nearby for now.</h2>
            <p>Check back soon for new vibes.</p>
            <a class="button ghost" href="<?= h(app_url('profile-setup')) ?>">Edit profile</a>
        </div>
    <?php else: ?>
        <?php
        $photo = profile_photo_for_user((int) $profile['user_id']);
        $prompts = prompt_answers_for_user((int) $profile['user_id']);
        $interests = json_list($profile['interests_json']);
        ?>
        <article class="profile-card <?= $profile['premium_plan'] !== 'free' ? 'premium-profile-card' : '' ?>" data-card-transition>
            <div class="profile-media <?= $photo ? '' : 'gradient-two' ?>">
                <?php if ($photo): ?>
                    <img src="<?= h(upload_url($photo['path'])) ?>" alt="<?= h($profile['name']) ?>" loading="eager" decoding="async">
                <?php else: ?>
                    <span><?= h(initials($profile['name'])) ?></span>
                <?php endif; ?>
                <div class="profile-badge-row">
                    <?php if ($profile['is_verified']): ?><span class="badge verified">Verified</span><?php endif; ?>
                    <?php if ($profile['premium_plan'] !== 'free'): ?><span class="badge">Premium</span><?php endif; ?>
                    <?php if (!empty($profile['boost_until'])): ?><span class="badge">Boosted</span><?php endif; ?>
                    <?php if (strtotime($profile['created_at']) >= strtotime('-14 days')): ?><span class="badge">New</span><?php endif; ?>
                    <span class="badge"><?= h($profile['city']) ?></span>
                </div>
            </div>

            <div class="profile-content">
                <div class="profile-title">
                    <div>
                        <h2><?= h($profile['name']) ?>, <?= h((string) $profile['age']) ?></h2>
                        <p><?= h($profile['dating_intention']) ?> within <?= h((string) $profile['distance_km']) ?> km</p>
                    </div>
                    <a class="text-link" href="<?= h(app_url('safety', ['user_id' => $profile['user_id']])) ?>">Safety</a>
                </div>

                <?php if (!empty($profile['bio'])): ?>
                    <p class="profile-bio"><?= h($profile['bio']) ?></p>
                <?php endif; ?>

                <div class="interest-row">
                    <?php foreach (array_slice($interests, 0, 5) as $interest): ?>
                        <span><?= h($interest) ?></span>
                    <?php endforeach; ?>
                </div>

                <?php foreach (array_slice($prompts, 0, 2) as $prompt): ?>
                    <div class="prompt-card">
                        <p><?= h($prompt['prompt']) ?></p>
                        <strong><?= h($prompt['answer']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>

        <form method="post" class="decision-bar">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="discover_action">
            <input type="hidden" name="target_user_id" value="<?= h((string) $profile['user_id']) ?>">
            <button class="decision pass" name="choice" value="pass" type="submit" data-loading-label="Passing">Pass</button>
            <button class="decision like" name="choice" value="like" type="submit" data-loading-label="Sending" <?= $likeLimit['allowed'] ? '' : 'disabled' ?>>Like</button>
        </form>
        <?php if (!$likeLimit['allowed']): ?>
            <div class="upgrade-band compact">
                <p><?= h($likeLimit['message']) ?></p>
                <a class="button primary" href="<?= h(app_url('premium')) ?>">Upgrade</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($matchedProfile): ?>
        <div class="modal-backdrop" data-modal>
            <article class="match-card modal-card">
                <button class="modal-close" type="button" data-modal-close aria-label="Close match">×</button>
                <div class="match-orbit">
                    <div class="mini-avatar"><?= h(initials(profile_for_user((int) $user['id'])['name'] ?? 'You')) ?></div>
                    <div class="mini-avatar accent"><?= h(initials($matchedProfile['name'])) ?></div>
                </div>
                <?php if ($matchedPhoto): ?>
                    <img class="match-photo" src="<?= h(upload_url($matchedPhoto['path'])) ?>" alt="<?= h($matchedProfile['name']) ?>">
                <?php endif; ?>
                <p class="eyebrow">It is a vibe.</p>
                <h1>You and <?= h($matchedProfile['name']) ?> liked each other.</h1>
                <p>Start the chat when it feels natural.</p>
                <a class="button primary full" href="<?= h(app_url('chat', ['id' => $matchedId])) ?>">Send message</a>
                <a class="button ghost full" href="<?= h(app_url('discover')) ?>">Keep exploring</a>
            </article>
        </div>
    <?php endif; ?>
</section>
