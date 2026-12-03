<?php
$user = require_auth();
$notifications = notifications_for_user((int) $user['id'], 60);
?>
<section class="stack-page">
    <div class="section-heading inline">
        <div>
            <p class="eyebrow">Notifications</p>
            <h1>Signals you missed</h1>
        </div>
        <?php if (unread_notification_count((int) $user['id']) > 0): ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="mark_notifications_read">
                <button class="pill-link text-button" type="submit">Mark read</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!$notifications): ?>
        <div class="empty-state">
            <h2>No notifications yet.</h2>
            <p>Matches, messages, likes, verification updates, and premium reminders will appear here.</p>
        </div>
    <?php else: ?>
        <div class="list-stack">
            <?php foreach ($notifications as $notification): ?>
                <a class="conversation-row notification-row <?= $notification['status'] === 'unread' ? 'unread' : '' ?>" href="<?= h(notification_link($notification)) ?>">
                    <div class="row-avatar"><?= h(initials($notification['actor_name'] ?: 'Vibely')) ?></div>
                    <div>
                        <h2><?= h($notification['title']) ?></h2>
                        <p><?= h($notification['body']) ?></p>
                        <span><?= h(date('M j, g:i A', strtotime($notification['created_at']))) ?></span>
                    </div>
                    <?php if ($notification['status'] === 'unread'): ?><span class="inline-badge">New</span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="admin-note">
        <p class="eyebrow">Push prep</p>
        <p>Firebase push delivery is prepared through device tokens and delivery logs. Live sending starts after server credentials and a queue worker are configured.</p>
    </div>
</section>
