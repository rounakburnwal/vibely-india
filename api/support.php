<?php

function api_support_chat(): void
{
    $user = api_require_user();
    $conversation = support_conversation_for_user((int) $user['id']);
    $messages = array_map('api_support_message_payload', support_messages_for_conversation((int) $conversation['id']));

    api_success('Support chat loaded.', [
        'conversation' => api_support_conversation_payload($conversation),
        'messages' => $messages,
    ]);
}

function api_support_chat_message(): void
{
    $user = api_require_user();
    $input = api_input();
    $body = trim(api_string($input, 'body', 2000));

    if ($body === '') {
        api_error('Message cannot be empty.', 422, [], 'validation_error');
    }

    rate_limit('api_support_message:' . (int) $user['id'], 30, 60);

    $conversation = support_conversation_for_user((int) $user['id']);
    $message = send_support_message((int) $user['id'], $body);

    api_success('Support message sent.', [
        'conversation' => api_support_conversation_payload([
            ...$conversation,
            'status' => 'open',
            'last_message_at' => $message['created_at'] ?? null,
            'updated_at' => $message['created_at'] ?? ($conversation['updated_at'] ?? null),
        ]),
        'message' => api_support_message_payload($message),
    ], 201);
}

function api_support_conversation_payload(array $conversation): array
{
    return [
        'id' => (int) $conversation['id'],
        'user_id' => (int) $conversation['user_id'],
        'status' => (string) ($conversation['status'] ?? 'open'),
        'last_message_at' => $conversation['last_message_at'] ?? null,
        'created_at' => $conversation['created_at'] ?? null,
        'updated_at' => $conversation['updated_at'] ?? null,
    ];
}

function api_support_message_payload(array $message): array
{
    return [
        'id' => (int) $message['id'],
        'conversation_id' => (int) $message['conversation_id'],
        'sender_type' => (string) $message['sender_type'],
        'sender_user_id' => isset($message['sender_user_id']) ? (int) $message['sender_user_id'] : null,
        'admin_user_id' => isset($message['admin_user_id']) ? (int) $message['admin_user_id'] : null,
        'body' => (string) $message['body'],
        'read_at' => $message['read_at'] ?? null,
        'created_at' => $message['created_at'] ?? null,
    ];
}
