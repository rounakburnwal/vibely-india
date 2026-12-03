<?php

function api_report_user(): void
{
    $user = api_require_user();
    $input = api_input();
    $reportedId = api_int($input, 'reported_user_id');
    if ($reportedId <= 0) {
        throw new RuntimeException('Choose a valid user to report.');
    }

    $matchId = api_int($input, 'match_id');
    if ($matchId > 0) {
        $match = match_for_user($matchId, (int) $user['id']);
        if (!$match) {
            throw new RuntimeException('Match not found.');
        }
        $otherId = (int) $match['user_one_id'] === (int) $user['id'] ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
        if ($otherId !== $reportedId) {
            throw new RuntimeException('Choose a valid user to report.');
        }
    }

    $details = api_string($input, 'note', 1000);
    if ($details === '') {
        $details = api_string($input, 'details', 1000);
    }

    create_report((int) $user['id'], $reportedId, api_string($input, 'reason', 120) ?: 'Other', $details);

    api_success('Thanks for helping keep Vibely safe.');
}

function api_block_user(): void
{
    $user = api_require_user();
    $input = api_input();
    $blockedId = api_int($input, 'blocked_user_id');
    if ($blockedId <= 0) {
        $blockedId = api_int($input, 'user_id');
    }
    if ($blockedId <= 0) {
        throw new RuntimeException('Choose a valid user to block.');
    }

    block_user((int) $user['id'], $blockedId);
    api_success('User blocked.');
}

function api_blocked_users(): void
{
    $user = api_require_user();
    $blocked = array_map(
        fn (array $row): array => [
            'user_id' => (int) $row['blocked_user_id'],
            'name' => $row['name'] ?: 'Vibely member',
            'age' => (int) ($row['age'] ?? 0),
            'city' => $row['city'] ?? '',
            'is_verified' => (bool) ($row['is_verified'] ?? false),
            'image_url' => !empty($row['image_path']) ? upload_url($row['image_path']) : null,
            'blocked_at' => $row['created_at'],
        ],
        blocked_users_for_user((int) $user['id'])
    );

    api_success('Blocked users loaded.', [
        'users' => $blocked,
    ]);
}

function api_unblock_user(): void
{
    $user = api_require_user();
    $input = api_input();
    $blockedId = api_int($input, 'blocked_user_id');
    if ($blockedId <= 0) {
        $blockedId = api_int($input, 'user_id');
    }
    if ($blockedId <= 0) {
        throw new RuntimeException('Choose a valid user to unblock.');
    }

    unblock_user((int) $user['id'], $blockedId);
    api_success('User unblocked.');
}

function api_unmatch_user(): void
{
    $user = api_require_user();
    $input = api_input();
    $matchId = api_int($input, 'match_id');
    if ($matchId <= 0) {
        throw new RuntimeException('Choose a valid match.');
    }

    unmatch_user($matchId, (int) $user['id']);
    api_success('Match removed.');
}

function api_device_token(): void
{
    $user = api_require_user();
    $input = api_input();
    save_device_token(
        (int) $user['id'],
        api_string($input, 'device_token', 512),
        api_string($input, 'platform', 40) ?: 'android',
        api_string($input, 'device_id', 120) ?: null,
        api_string($input, 'app_version', 40) ?: null
    );

    api_success('Device token saved.');
}

function api_device_register(): void
{
    api_device_token();
}

function api_device_unregister(): void
{
    $user = api_require_user();
    $input = api_input();
    disable_device_token((int) $user['id'], api_string($input, 'device_token', 512));
    api_success('Device token disabled.');
}

function api_notifications_test(): void
{
    $user = api_require_user();
    $sent = send_test_push_notification((int) $user['id']);
    api_success('Test notification sent.', [
        'sent' => $sent,
    ]);
}
