<?php
$user = require_auth();
$likes = likes_received((int) $user['id']);
$tier = premium_tier_for_user((int) $user['id']);
$features = premium_features($tier);
$visibleLimit = $features['likes_received_limit'];
$visibleLikes = $visibleLimit === null ? $likes : array_slice($likes, 0, (int) $visibleLimit);
?>
<section class="stack-page">
    <div class="section-heading inline">
        <div>
            <p class="eyebrow">Likes received</p>
            <h1>People already interested</h1>
        </div>
        <?php if ($tier !== 'elite'): ?><a class="pill-link" href="<?= h(app_url('premium')) ?>">Upgrade</a><?php endif; ?>
    </div>

    <?php if (!$likes): ?>
        <div class="empty-state">
            <h2>No likes yet.</h2>
            <p>Strong prompts and verified profiles usually get better attention.</p>
        </div>
    <?php else: ?>
        <div class="like-grid <?= $tier === 'free' ? 'locked' : '' ?>">
            <?php foreach ($likes as $index => $like): ?>
                <?php $revealed = $tier === 'elite' || ($tier === 'plus' && $index < count($visibleLikes)); ?>
                <article class="like-card">
                    <div class="row-avatar"><?= $revealed ? h(initials($like['name'])) : '?' ?></div>
                    <h2><?= $revealed ? h($like['name'] . ', ' . $like['age']) : 'Hidden like' ?></h2>
                    <p><?= $revealed ? h($like['city']) : ($tier === 'plus' ? 'Elite reveals everyone who liked you.' : 'Upgrade to see who liked you.') ?></p>
                    <?php if ($revealed): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="discover_action">
                            <input type="hidden" name="target_user_id" value="<?= h((string) $like['actor_user_id']) ?>">
                            <button class="button ghost full" name="choice" value="like" type="submit">Like back</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($tier !== 'elite'): ?>
        <div class="upgrade-band">
            <h2><?= $tier === 'plus' ? 'Unlock the full list with Elite.' : 'See who liked you with Premium.' ?></h2>
            <p><?= $tier === 'plus' ? 'Elite reveals every like, adds boosts, and gives unlimited likes.' : 'Plus reveals limited likes. Elite unlocks the full list, boosts, and advanced filters.' ?></p>
            <a class="button primary" href="<?= h(app_url('premium')) ?>">View plans</a>
        </div>
    <?php endif; ?>
</section>
