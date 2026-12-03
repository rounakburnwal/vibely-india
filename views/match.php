<?php
$user = require_auth();
$matchId = (int) ($_GET['id'] ?? 0);
$match = match_for_user($matchId, (int) $user['id']);
if (!$match) {
    flash('error', 'Match not found.');
    redirect_to('chats');
}
$otherId = (int) $match['user_one_id'] === (int) $user['id'] ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
$other = public_profile($otherId);
$photo = profile_photo_for_user($otherId);
?>
<section class="center-stage">
    <article class="match-card">
        <div class="match-orbit">
            <div class="mini-avatar"><?= h(initials(profile_for_user((int) $user['id'])['name'] ?? 'You')) ?></div>
            <div class="mini-avatar accent"><?= h(initials($other['name'] ?? 'V')) ?></div>
        </div>
        <?php if ($photo): ?>
            <img class="match-photo" src="<?= h(upload_url($photo['path'])) ?>" alt="<?= h($other['name']) ?>">
        <?php endif; ?>
        <p class="eyebrow">It is a vibe.</p>
        <h1>You and <?= h($other['name']) ?> liked each other.</h1>
        <p>Start light, stay kind, and keep the conversation moving only where both people feel good.</p>
        <a class="button primary full" href="<?= h(app_url('chat', ['id' => $matchId])) ?>">Send message</a>
        <a class="button ghost full" href="<?= h(app_url('discover')) ?>">Keep exploring</a>
    </article>
</section>
