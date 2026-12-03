<?php
$user = require_auth();
$matchId = (int) ($_GET['id'] ?? 0);
$match = match_for_user($matchId, (int) $user['id']);
if (!$match) {
    flash('error', 'Chat not found.');
    redirect_to('chats');
}
$otherId = (int) $match['user_one_id'] === (int) $user['id'] ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
$other = public_profile($otherId);
if (!$other) {
    flash('error', 'This chat is no longer available.');
    redirect_to('matches');
}
mark_messages_seen($matchId, (int) $user['id']);
$messages = messages_for_match($matchId, (int) $user['id']);
$chatBlocked = !empty($match['is_blocked']);
$otherOnline = !empty($other['last_active_at']) && strtotime($other['last_active_at']) >= strtotime('-5 minutes');
?>
<section class="chat-screen">
    <header class="chat-header">
        <a class="text-link" href="<?= h(app_url('matches')) ?>">Back</a>
        <div>
            <h1><?= h($other['name']) ?> <?php if ($other['is_verified']): ?><span class="inline-badge">Verified</span><?php endif; ?></h1>
            <p><?= h($other['city']) ?> / <?= $otherOnline ? 'Online now' : 'Recently active' ?></p>
        </div>
        <form method="post" class="chat-safety-actions" data-confirm="Block this user?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="block_user">
            <input type="hidden" name="blocked_user_id" value="<?= h((string) $otherId) ?>">
            <button class="text-link text-button" type="submit">Block</button>
        </form>
    </header>

    <div class="message-list" data-autoscroll data-message-list data-match-id="<?= h((string) $matchId) ?>" data-feed-url="<?= h(app_url('messages-feed', ['match_id' => $matchId, 'format' => 'json'])) ?>">
        <?php if (!$messages): ?>
            <div class="empty-message">A calm first message beats a loud one.</div>
        <?php endif; ?>
<?php foreach ($messages as $message): ?>
            <?php
                $mine = (int) $message['sender_user_id'] === (int) $user['id'];
                $status = user_has_feature((int) $user['id'], 'read_receipts') ? ($message['delivery_status'] ?? 'delivered') : 'delivered';
            ?>
            <div class="message-bubble <?= (int) $message['sender_user_id'] === (int) $user['id'] ? 'mine' : 'theirs' ?>">
                <p><?= h($message['body']) ?></p>
                <span><?= h(date('g:i A', strtotime($message['created_at']))) ?><?= $mine ? ' / ' . h($status) : '' ?></span>
                <?php if (!$mine): ?>
                    <form method="post" class="message-report-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="report_message">
                        <input type="hidden" name="match_id" value="<?= h((string) $matchId) ?>">
                        <input type="hidden" name="message_id" value="<?= h((string) $message['id']) ?>">
                        <input type="hidden" name="reason" value="Harassment">
                        <button class="text-link text-button" type="submit">Report</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($chatBlocked): ?>
        <div class="empty-state compact"><p>This chat is no longer available.</p></div>
    <?php else: ?>
        <form method="post" class="message-form" data-ajax-chat>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="send_message">
            <input type="hidden" name="match_id" value="<?= h((string) $matchId) ?>">
            <input type="hidden" name="format" value="json">
            <input name="body" required maxlength="1000" autocomplete="off" placeholder="Write a message">
            <button class="button primary" type="submit">Send</button>
            <small class="typing-indicator" data-typing-indicator>Typing indicator ready for realtime upgrade.</small>
        </form>
    <?php endif; ?>
</section>
