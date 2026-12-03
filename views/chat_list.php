<?php
$user = require_auth();
$matches = matches_for_user((int) $user['id']);
?>
<section class="stack-page">
    <div class="section-heading inline">
        <div>
            <p class="eyebrow">Matches</p>
            <h1>Matched conversations</h1>
        </div>
        <a class="pill-link" href="<?= h(app_url('discover')) ?>">Discover</a>
    </div>

    <?php if (!$matches): ?>
        <div class="empty-state">
            <h2>No chats yet.</h2>
            <p>When you and someone like each other, your chat opens here.</p>
        </div>
    <?php else: ?>
        <div class="list-stack">
            <?php foreach ($matches as $match): ?>
                <a class="conversation-row" href="<?= h(app_url('chat', ['id' => $match['id']])) ?>">
                    <div class="row-avatar image-avatar">
                        <?php if (!empty($match['image_path'])): ?>
                            <img src="<?= h(upload_url($match['image_path'])) ?>" alt="<?= h($match['name']) ?>">
                        <?php else: ?>
                            <?= h(initials($match['name'])) ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h2><?= h($match['name']) ?> <?php if ($match['is_verified']): ?><span class="inline-badge">Verified</span><?php endif; ?></h2>
                        <p><?= h($match['last_message'] ?: 'Matched ' . date('M j, g:i A', strtotime($match['created_at']))) ?></p>
                        <?php if (!empty($match['unread_count'])): ?><span class="inline-badge"><?= h((string) $match['unread_count']) ?> unread</span><?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
