<?php
$user = require_auth();
$targetId = (int) ($_GET['user_id'] ?? 0);
$target = $targetId ? public_profile($targetId) : null;
$blocked = fetch_all(
    'SELECT user_blocks.*, profiles.name FROM user_blocks INNER JOIN profiles ON profiles.user_id = user_blocks.blocked_user_id WHERE blocker_user_id = ? AND user_blocks.status = "active" ORDER BY user_blocks.created_at DESC',
    [(int) $user['id']]
);
?>
<section class="stack-page narrow">
    <div class="section-heading">
        <p class="eyebrow">Safety</p>
        <h1>Trust is part of the product.</h1>
        <p>Report harmful behavior, block contact instantly, and keep chats only where both people feel safe.</p>
    </div>

    <?php if ($target): ?>
        <div class="form-panel">
            <h2>Report or block <?= h($target['name']) ?></h2>
            <form method="post" class="form-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="report_user">
                <input type="hidden" name="reported_user_id" value="<?= h((string) $targetId) ?>">
                <label>
                    <span>Reason</span>
                    <select name="reason">
                        <option>Fake profile</option>
                        <option>Harassment</option>
                        <option>Inappropriate photo</option>
                        <option>Scam/spam</option>
                        <option>Underage user</option>
                        <option>Other</option>
                    </select>
                </label>
                <label>
                    <span>Details</span>
                    <textarea name="details" rows="4" placeholder="Share what happened"></textarea>
                </label>
                <button class="button primary full" type="submit">Submit report</button>
            </form>

            <form method="post" class="inline-form" data-confirm="Block this user?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="block_user">
                <input type="hidden" name="blocked_user_id" value="<?= h((string) $targetId) ?>">
                <button class="button ghost full" type="submit">Block user</button>
            </form>
        </div>
    <?php endif; ?>

    <div class="safety-grid">
        <article>
            <h2>18+ only</h2>
            <p>Profiles require adult age confirmation during setup. Reports include underage concern routing.</p>
        </article>
        <article>
            <h2>Verified badge</h2>
            <p>Selfie verification is reviewed in the admin panel for the MVP.</p>
        </article>
        <article>
            <h2>Block instantly</h2>
            <p>Blocked users disappear from discovery and cannot continue the experience with you.</p>
        </article>
    </div>

    <?php if ($blocked): ?>
        <div class="list-stack">
            <h2>Blocked users</h2>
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
</section>
