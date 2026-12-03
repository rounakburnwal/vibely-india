<?php

function api_chat_media(int $matchId, int $messageId): never
{
    chat_media_private_headers();
    $user = api_require_user();
    serve_chat_media($matchId, $messageId, (int) $user['id']);
}

function api_chat_show(int $matchId): void
{
    $user = api_require_user();
    try {
        $context = api_chat_context($matchId, (int) $user['id']);
    } catch (Throwable $e) {
        api_log_internal_error($e, 'chat_context');
        $context = api_minimal_chat_context($matchId, (int) $user['id']);
    }
    if (!$context) {
        api_error('Conversation unavailable.', 404);
    }
    $resolvedMatchId = (int) $context['match']['id'];

    api_success('Messages loaded.', [
        'match_id' => $resolvedMatchId,
        'match' => $context['match'],
        'other_user' => $context['other_user'],
        'is_blocked' => $context['is_blocked'],
        'can_message' => $context['can_message'],
        'read_receipts_enabled' => true,
        'chat_limit' => api_safe_chat_limit_payload((int) $user['id']),
        'typing' => api_safe_chat_typing_payload($resolvedMatchId, (int) $user['id'], $context),
        ...api_safe_chat_messages_payload($resolvedMatchId, (int) $user['id']),
    ]);
}

function api_chat_seen(int $matchId): void
{
    $user = api_require_user();
    $userId = (int) $user['id'];
    $context = api_chat_context($matchId, $userId);
    if (!$context) {
        api_error('Conversation unavailable.', 404);
    }
    $resolvedMatchId = (int) $context['match']['id'];

    $input = api_input();
    $visibleMessageId = api_int($input, 'visible_message_id');
    if ($visibleMessageId <= 0) {
        api_error('Choose a valid visible message.', 422, [], 'validation_error');
    }

    rate_limit('api_chat_seen:' . $userId . ':' . $resolvedMatchId, 180, 60);
    $result = mark_messages_seen_up_to($resolvedMatchId, $userId, $visibleMessageId);

    api_success('Messages marked seen.', [
        'match_id' => $resolvedMatchId,
        'updated' => (int) ($result['updated'] ?? 0),
        'last_seen_message_id' => $result['last_seen_message_id'] ?? null,
    ]);
}

function api_chat_send(int $matchId): void
{
    $user = api_require_user();
    $input = api_input();
    $body = api_string($input, 'body', 1000);
    $replyToMessageId = api_int($input, 'reply_to_message_id');
    $replyToMessageId = $replyToMessageId > 0 ? $replyToMessageId : null;
    $clientMessageId = api_string($input, 'client_message_id', 120);
    $clientMessageId = $clientMessageId !== '' ? $clientMessageId : null;
    rate_limit('api_send_message:' . (int) $user['id'], 40, 60);
    $context = api_chat_context($matchId, (int) $user['id']);
    if (!$context) {
        api_error('Conversation unavailable.', 404);
    }
    $resolvedMatchId = (int) $context['match']['id'];
    if (!$context['can_message']) {
        throw new RuntimeException('This chat is no longer available.');
    }
    $chatLimit = chat_limit_status((int) $user['id']);
    if (!$chatLimit['allowed']) {
        api_premium_required($chatLimit['message'], 'unlimited_chat');
    }
    send_message($resolvedMatchId, (int) $user['id'], $body, $replyToMessageId, $clientMessageId);
    save_chat_typing_status($resolvedMatchId, (int) $user['id'], false);
    $context = api_chat_context($resolvedMatchId, (int) $user['id']);

    api_success('Message sent.', [
        'match_id' => $resolvedMatchId,
        'match' => $context['match'] ?? null,
        'other_user' => $context['other_user'] ?? null,
        'is_blocked' => $context['is_blocked'] ?? false,
        'can_message' => $context['can_message'] ?? true,
        'read_receipts_enabled' => true,
        'chat_limit' => api_safe_chat_limit_payload((int) $user['id']),
        'typing' => api_safe_chat_typing_payload($resolvedMatchId, (int) $user['id'], $context),
        ...api_safe_chat_messages_payload($resolvedMatchId, (int) $user['id']),
    ], 201);
}

function api_chat_photo(int $matchId): void
{
    $user = api_require_user();
    $replyToMessageId = api_int($_POST, 'reply_to_message_id');
    $replyToMessageId = $replyToMessageId > 0 ? $replyToMessageId : null;
    $clientMessageId = api_string($_POST, 'client_message_id', 120);
    $clientMessageId = $clientMessageId !== '' ? $clientMessageId : null;
    rate_limit('api_send_chat_photo:' . (int) $user['id'], 20, 60);

    $context = api_chat_context($matchId, (int) $user['id']);
    if (!$context) {
        api_error('Conversation unavailable.', 404);
    }
    $resolvedMatchId = (int) $context['match']['id'];
    if (!$context['can_message']) {
        throw new RuntimeException('This chat is no longer available.');
    }
    $chatLimit = chat_limit_status((int) $user['id']);
    if (!$chatLimit['allowed']) {
        api_premium_required($chatLimit['message'], 'unlimited_chat');
    }

    send_chat_photo_message($resolvedMatchId, (int) $user['id'], $_FILES['photo'] ?? null, $replyToMessageId, $clientMessageId);
    save_chat_typing_status($resolvedMatchId, (int) $user['id'], false);
    $context = api_chat_context($resolvedMatchId, (int) $user['id']);

    api_success('Photo sent.', [
        'match_id' => $resolvedMatchId,
        'match' => $context['match'] ?? null,
        'other_user' => $context['other_user'] ?? null,
        'is_blocked' => $context['is_blocked'] ?? false,
        'can_message' => $context['can_message'] ?? true,
        'read_receipts_enabled' => true,
        'chat_limit' => api_safe_chat_limit_payload((int) $user['id']),
        'typing' => api_safe_chat_typing_payload($resolvedMatchId, (int) $user['id'], $context),
        ...api_safe_chat_messages_payload($resolvedMatchId, (int) $user['id']),
    ], 201);
}

function api_chat_audio(int $matchId): void
{
    $user = api_require_user();
    $replyToMessageId = api_int($_POST, 'reply_to_message_id');
    $replyToMessageId = $replyToMessageId > 0 ? $replyToMessageId : null;
    $durationSeconds = api_int($_POST, 'duration_seconds');
    $waveformSamplesRaw = trim((string) ($_POST['waveform_samples'] ?? ''));
    $waveformSamples = $waveformSamplesRaw !== '' ? decode_waveform_samples($waveformSamplesRaw) : [];
    $clientMessageId = api_string($_POST, 'client_message_id', 120);
    $clientMessageId = $clientMessageId !== '' ? $clientMessageId : null;
    rate_limit('api_send_chat_audio:' . (int) $user['id'], 20, 60);

    $context = api_chat_context($matchId, (int) $user['id']);
    if (!$context) {
        api_error('Conversation unavailable.', 404);
    }
    $resolvedMatchId = (int) $context['match']['id'];
    if (!$context['can_message']) {
        throw new RuntimeException('This chat is no longer available.');
    }
    $chatLimit = chat_limit_status((int) $user['id']);
    if (!$chatLimit['allowed']) {
        api_premium_required($chatLimit['message'], 'unlimited_chat');
    }

    send_chat_audio_message($resolvedMatchId, (int) $user['id'], $_FILES['audio'] ?? null, $durationSeconds, $replyToMessageId, $clientMessageId, $waveformSamples);
    save_chat_typing_status($resolvedMatchId, (int) $user['id'], false);
    $context = api_chat_context($resolvedMatchId, (int) $user['id']);

    api_success('Voice note sent.', [
        'match_id' => $resolvedMatchId,
        'match' => $context['match'] ?? null,
        'other_user' => $context['other_user'] ?? null,
        'is_blocked' => $context['is_blocked'] ?? false,
        'can_message' => $context['can_message'] ?? true,
        'read_receipts_enabled' => true,
        'chat_limit' => api_safe_chat_limit_payload((int) $user['id']),
        'typing' => api_safe_chat_typing_payload($resolvedMatchId, (int) $user['id'], $context),
        ...api_safe_chat_messages_payload($resolvedMatchId, (int) $user['id']),
    ], 201);
}

function api_chat_typing(int $matchId): void
{
    $user = api_require_user();
    $input = api_input();
    $isTyping = array_key_exists('is_typing', $input) ? (bool) $input['is_typing'] : true;
    rate_limit('api_chat_typing:' . (int) $user['id'] . ':' . $matchId, 120, 60);

    $context = api_chat_context($matchId, (int) $user['id']);
    if (!$context) {
        api_error('Conversation unavailable.', 404);
    }
    $resolvedMatchId = (int) $context['match']['id'];
    if (!$context['can_message']) {
        api_error('This chat is no longer available.', 403);
    }

    save_chat_typing_status($resolvedMatchId, (int) $user['id'], $isTyping);
    api_success('Typing status updated.', [
        'match_id' => $resolvedMatchId,
        'is_typing' => $isTyping,
    ]);
}

function api_chat_reaction(int $matchId, int $messageId): void
{
    $user = api_require_user();
    $input = api_input();
    $reaction = api_string($input, 'reaction', 16);
    rate_limit('api_chat_reaction:' . (int) $user['id'] . ':' . $matchId, 80, 60);

    $context = api_chat_context($matchId, (int) $user['id']);
    if (!$context) {
        api_error('Conversation unavailable.', 404);
    }
    $resolvedMatchId = (int) $context['match']['id'];
    if (!$context['can_message']) {
        api_error('This chat is no longer available.', 403);
    }

    $payload = toggle_message_reaction($resolvedMatchId, $messageId, (int) $user['id'], $reaction);
    api_success($payload['removed'] ? 'Reaction removed.' : 'Reaction saved.', $payload);
}

function api_chat_receipts(int $matchId): void
{
    $user = api_require_user();
    $userId = (int) $user['id'];

    $context = api_chat_context($matchId, $userId);
    if (!$context) {
        api_error('Conversation unavailable.', 404);
    }
    $resolvedMatchId = (int) $context['match']['id'];

    $receipts = array_map(
        fn (array $message): array => [
            'message_id' => (int) $message['id'],
            'is_read' => !empty($message['read_at']),
            'read_at' => $message['read_at'] ?? null,
            'status' => $message['delivery_status'] ?? 'delivered',
        ],
        array_filter(
            messages_for_match($resolvedMatchId, $userId),
            fn (array $message): bool => (int) $message['sender_user_id'] === $userId
        )
    );

    api_success('Read receipts loaded.', [
        'match_id' => $resolvedMatchId,
        'read_receipts_enabled' => true,
        'receipts' => array_values($receipts),
    ]);
}

function api_chat_context(int $matchId, int $userId): ?array
{
    $match = api_resolve_chat_match($matchId, $userId);
    if (!$match) {
        return null;
    }

    $otherId = (int) $match['user_one_id'] === $userId ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
    $other = fetch_one(
        'SELECT users.id AS user_id,
                users.is_verified,
                users.premium_plan,
                users.email,
                users.phone,
                profiles.name,
                profiles.age,
                profiles.city,
                img.path AS image_path
         FROM users
         LEFT JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN profile_images img ON img.id = (
             SELECT pi.id
             FROM profile_images pi
             WHERE pi.user_id = users.id
               AND pi.moderation_status != "rejected"
             ORDER BY (pi.moderation_status = "approved") DESC, pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
             LIMIT 1
         )
         WHERE users.id = ?
           AND (users.account_status IS NULL OR users.account_status NOT IN ("suspended", "deleted"))',
        [$otherId]
    );
    if (!$other) {
        return null;
    }

    $fallbackName = trim((string) ($other['name'] ?? ''));
    if ($fallbackName === '') {
        $fallbackName = trim((string) ($other['email'] ?? ''));
    }
    if ($fallbackName === '') {
        $fallbackName = trim((string) ($other['phone'] ?? ''));
    }
    if ($fallbackName === '') {
        $fallbackName = 'Vibely member';
    }

    $isBlocked = !empty($match['is_blocked']);
    return [
        'match' => [
            'id' => (int) $match['id'],
            'created_at' => $match['created_at'],
        ],
        'other_user' => [
            'user_id' => (int) $other['user_id'],
            'name' => $fallbackName,
            'age' => !empty($other['age']) ? (int) $other['age'] : null,
            'city' => !empty($other['city']) ? (string) $other['city'] : null,
            'is_verified' => (bool) $other['is_verified'],
            'premium_plan' => $other['premium_plan'] ?? 'free',
            'image_url' => !empty($other['image_path']) ? upload_url($other['image_path']) : null,
        ],
        'is_blocked' => $isBlocked,
        'can_message' => !$isBlocked,
    ];
}

function api_resolve_chat_match(int $matchIdOrUserId, int $userId): ?array
{
    $match = match_for_user($matchIdOrUserId, $userId);
    if ($match) {
        return $match;
    }

    $match = fetch_one(
        'SELECT * FROM matches
         WHERE ((user_one_id = ? AND user_two_id = ?) OR (user_one_id = ? AND user_two_id = ?))
         ORDER BY created_at DESC, id DESC
         LIMIT 1',
        [$userId, $matchIdOrUserId, $matchIdOrUserId, $userId]
    );
    if (!$match) {
        $otherUser = fetch_one(
            'SELECT id FROM users
             WHERE id = ?
               AND (account_status IS NULL OR account_status NOT IN ("suspended", "deleted"))
             LIMIT 1',
            [$matchIdOrUserId]
        );
        if (!$otherUser || users_are_blocked($userId, $matchIdOrUserId)) {
            return null;
        }

        $mutualLike = fetch_one(
            'SELECT mine.id AS mine_like_id, theirs.id AS their_like_id
             FROM likes mine
             INNER JOIN likes theirs
                ON theirs.actor_user_id = mine.target_user_id
               AND theirs.target_user_id = mine.actor_user_id
               AND theirs.action IN ("like", "super_like")
             WHERE mine.actor_user_id = ?
               AND mine.target_user_id = ?
               AND mine.action IN ("like", "super_like")
             LIMIT 1',
            [$userId, $matchIdOrUserId]
        );
        if (!$mutualLike) {
            return null;
        }

        $one = min($userId, $matchIdOrUserId);
        $two = max($userId, $matchIdOrUserId);
        execute_query(
            'INSERT IGNORE INTO matches (user_one_id, user_two_id, created_at) VALUES (?, ?, NOW())',
            [$one, $two]
        );

        $match = fetch_one(
            'SELECT * FROM matches WHERE user_one_id = ? AND user_two_id = ? LIMIT 1',
            [$one, $two]
        );
        if (!$match) {
            return null;
        }
    }

    $match['is_blocked'] = users_are_blocked($userId, $matchIdOrUserId) ? 1 : 0;
    return $match;
}

function api_minimal_chat_context(int $matchIdOrUserId, int $userId): ?array
{
    $match = fetch_one(
        'SELECT * FROM matches WHERE id = ? AND (user_one_id = ? OR user_two_id = ?) LIMIT 1',
        [$matchIdOrUserId, $userId, $userId]
    );
    if (!$match) {
        $match = fetch_one(
            'SELECT * FROM matches
             WHERE ((user_one_id = ? AND user_two_id = ?) OR (user_one_id = ? AND user_two_id = ?))
             ORDER BY created_at DESC, id DESC
             LIMIT 1',
            [$userId, $matchIdOrUserId, $matchIdOrUserId, $userId]
        );
    }
    if (!$match) {
        return null;
    }

    $otherId = (int) $match['user_one_id'] === $userId ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
    $other = fetch_one(
        'SELECT users.id AS user_id,
                users.is_verified,
                users.premium_plan,
                users.email,
                users.phone,
                profiles.name,
                profiles.age,
                profiles.city
         FROM users
         LEFT JOIN profiles ON profiles.user_id = users.id
         WHERE users.id = ?
           AND (users.account_status IS NULL OR users.account_status NOT IN ("suspended", "deleted"))
         LIMIT 1',
        [$otherId]
    );
    if (!$other) {
        return null;
    }

    $name = trim((string) ($other['name'] ?? ''));
    if ($name === '') {
        $name = trim((string) ($other['email'] ?? ''));
    }
    if ($name === '') {
        $name = trim((string) ($other['phone'] ?? ''));
    }
    if ($name === '') {
        $name = 'Vibely member';
    }

    try {
        $isBlocked = users_are_blocked($userId, $otherId);
    } catch (Throwable $e) {
        api_log_internal_error($e, 'chat_minimal_block_check');
        $isBlocked = false;
    }

    return [
        'match' => [
            'id' => (int) $match['id'],
            'created_at' => $match['created_at'] ?? null,
        ],
        'other_user' => [
            'user_id' => (int) $other['user_id'],
            'name' => $name,
            'age' => !empty($other['age']) ? (int) $other['age'] : null,
            'city' => !empty($other['city']) ? (string) $other['city'] : null,
            'is_verified' => (bool) ($other['is_verified'] ?? false),
            'premium_plan' => $other['premium_plan'] ?? 'free',
            'image_url' => null,
        ],
        'is_blocked' => $isBlocked,
        'can_message' => !$isBlocked,
    ];
}

function save_chat_typing_status(int $matchId, int $userId, bool $isTyping): void
{
    if (function_exists('table_exists') && !table_exists('chat_typing_status')) {
        return;
    }

    execute_query(
        'INSERT INTO chat_typing_status (match_id, user_id, is_typing, last_typed_at, updated_at)
         VALUES (?, ?, ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE is_typing = VALUES(is_typing), last_typed_at = NOW(), updated_at = NOW()',
        [$matchId, $userId, $isTyping ? 1 : 0]
    );
}

function api_chat_typing_payload(int $matchId, int $viewerId, ?array $context): array
{
    if (function_exists('table_exists') && !table_exists('chat_typing_status')) {
        return ['is_typing' => false];
    }

    $otherUser = $context['other_user'] ?? null;
    $otherUserId = (int) ($otherUser['user_id'] ?? 0);
    if ($otherUserId <= 0) {
        return ['is_typing' => false];
    }

    $typing = fetch_one(
        'SELECT is_typing, last_typed_at
         FROM chat_typing_status
         WHERE match_id = ?
           AND user_id = ?
           AND is_typing = 1
           AND last_typed_at >= DATE_SUB(NOW(), INTERVAL 5 SECOND)
         LIMIT 1',
        [$matchId, $otherUserId]
    );

    if (!$typing) {
        return ['is_typing' => false];
    }

    return [
        'is_typing' => true,
        'user_id' => $otherUserId,
        'name' => $otherUser['name'] ?? 'Someone',
        'last_typed_at' => $typing['last_typed_at'] ?? null,
    ];
}

function api_chat_messages_payload(int $matchId, int $userId): array
{
    $beforeMessageId = isset($_GET['before_message_id']) ? (int) $_GET['before_message_id'] : null;
    if ($beforeMessageId !== null && $beforeMessageId <= 0) {
        $beforeMessageId = null;
    }

    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 30;
    $limit = max(1, min(30, $limit));
    $page = paginated_messages_for_match($matchId, $userId, $beforeMessageId, $limit);

    return [
        'messages' => api_formatted_chat_messages_from_rows($page['messages'], $userId),
        'has_more' => (bool) $page['has_more'],
        'next_before_message_id' => $page['next_before_message_id'],
        'page_limit' => (int) $page['limit'],
    ];
}

function api_formatted_chat_messages_from_rows(array $messages, int $userId): array
{
    $reactionMap = function_exists('message_reactions_for_message_ids')
        ? message_reactions_for_message_ids(array_column($messages, 'id'), $userId)
        : [];

    return array_map(
        function (array $message) use ($userId, $reactionMap): array {
            $senderUserId = (int) ($message['sender_user_id'] ?? $message['sender_id'] ?? 0);
            $body = (string) ($message['body'] ?? $message['message'] ?? '');
            $messageType = (string) ($message['message_type'] ?? 'text');
            $mediaSize = isset($message['media_size'])
                ? (int) $message['media_size']
                : (isset($message['media_size_bytes']) ? (int) $message['media_size_bytes'] : null);
            $mediaDurationSeconds = isset($message['media_duration_seconds'])
                ? (int) $message['media_duration_seconds']
                : (isset($message['duration_seconds']) ? (int) $message['duration_seconds'] : null);
            $waveformSamples = decode_waveform_samples($message['waveform_samples_json'] ?? '');
            $readAt = $message['read_at'] ?? $message['seen_at'] ?? null;
            $createdAt = (string) ($message['created_at'] ?? date('Y-m-d H:i:s'));
            $timestamp = strtotime($createdAt);
            $mine = $senderUserId === $userId;
            $messageId = (int) ($message['id'] ?? 0);
            $reactionPayload = $reactionMap[$messageId] ?? ['items' => [], 'my_reaction' => null];
            $replyToMessageId = isset($message['reply_to_message_id']) ? (int) $message['reply_to_message_id'] : 0;
            $reply = null;

            if ($replyToMessageId > 0) {
                if (!empty($message['reply_message_id'])) {
                    $replyMessageType = (string) ($message['reply_message_type'] ?? 'text');
                    $replyBody = (string) ($message['reply_body'] ?? '');
                    if ($replyMessageType === 'image') {
                        $replyBody = 'Photo';
                    } elseif ($replyMessageType === 'audio') {
                        $replyBody = 'Voice note';
                    }
                    $replySenderId = (int) ($message['reply_sender_user_id'] ?? 0);
                    $replyPreview = function_exists('message_preview_for_notification')
                        ? message_preview_for_notification($replyBody)
                        : api_chat_preview_text($replyBody);

                    $reply = [
                        'id' => (int) $message['reply_message_id'],
                        'sender_user_id' => $replySenderId,
                        'sender_id' => $replySenderId,
                        'sender_name' => $replySenderId === $userId ? 'You' : (trim((string) ($message['reply_sender_name'] ?? '')) ?: 'Vibely member'),
                        'body' => $replyPreview,
                        'message' => $replyPreview,
                        'unavailable' => false,
                    ];
                } else {
                    $reply = [
                        'id' => $replyToMessageId,
                        'sender_user_id' => null,
                        'sender_id' => null,
                        'sender_name' => '',
                        'body' => 'Original message unavailable',
                        'message' => 'Original message unavailable',
                        'unavailable' => true,
                    ];
                }
            }

            return [
                'id' => $messageId,
                'sender_user_id' => $senderUserId,
                'sender_id' => $senderUserId,
                'sender_name' => (string) ($message['name'] ?? 'Vibely member'),
                'mine' => $mine,
                'message_type' => $messageType,
                'body' => $body,
                'message' => $body,
                'image_url' => $messageType === 'image' ? chat_media_reference($message, true) : null,
                'audio_url' => $messageType === 'audio' ? chat_media_reference($message, true) : null,
                'media_mime' => $message['media_mime'] ?? null,
                'media_width' => isset($message['media_width']) ? (int) $message['media_width'] : null,
                'media_height' => isset($message['media_height']) ? (int) $message['media_height'] : null,
                'media_size' => $mediaSize,
                'media_size_bytes' => $mediaSize,
                'media_duration_seconds' => $mediaDurationSeconds,
                'duration_seconds' => $mediaDurationSeconds,
                'waveform_samples' => $waveformSamples,
                'time' => date('g:i A', $timestamp ?: time()),
                'created_at' => $createdAt,
                'client_message_id' => $message['client_message_id'] ?? null,
                'reply_to_message_id' => $replyToMessageId > 0 ? $replyToMessageId : null,
                'reply' => $reply,
                'status' => !empty($readAt) ? 'seen' : ((string) ($message['delivery_status'] ?? 'sent') ?: 'sent'),
                'is_read' => $mine && !empty($readAt),
                'read_at' => $mine ? $readAt : null,
                'seen_at' => $mine ? $readAt : null,
                'read_receipt_visible' => $mine,
                'reactions' => $reactionPayload['items'] ?? [],
                'my_reaction' => $reactionPayload['my_reaction'] ?? null,
            ];
        },
        $messages
    );
}

function api_chat_preview_text(string $body): string
{
    $preview = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    if ($preview === '') {
        return 'Message';
    }
    if (function_exists('mb_strlen') && mb_strlen($preview) > 80) {
        return rtrim(mb_substr($preview, 0, 77)) . '...';
    }

    return strlen($preview) > 80 ? rtrim(substr($preview, 0, 77)) . '...' : $preview;
}

function api_safe_chat_limit_payload(int $userId): array
{
    try {
        return chat_limit_status($userId);
    } catch (Throwable $e) {
        api_log_internal_error($e, 'chat_limit_status');
        return [
            'allowed' => true,
            'remaining' => null,
            'limit' => null,
            'message' => null,
        ];
    }
}

function api_safe_chat_typing_payload(int $matchId, int $viewerId, ?array $context): array
{
    try {
        return api_chat_typing_payload($matchId, $viewerId, $context);
    } catch (Throwable $e) {
        api_log_internal_error($e, 'chat_typing_payload');
        return ['is_typing' => false];
    }
}

function api_safe_chat_messages_payload(int $matchId, int $userId): array
{
    try {
        return api_chat_messages_payload($matchId, $userId);
    } catch (Throwable $e) {
        api_log_internal_error($e, 'chat_messages_payload');
        return [
            'messages' => [],
            'has_more' => false,
            'next_before_message_id' => null,
            'page_limit' => 30,
        ];
    }
}
