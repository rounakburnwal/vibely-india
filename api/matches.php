<?php

function api_matches_index(): void
{
    $user = api_require_user();
    $matches = array_map('api_match_summary_payload', matches_for_user((int) $user['id']));

    api_success('Matches loaded.', [
        'matches' => $matches,
    ]);
}

function api_match_show(int $matchId): void
{
    $user = api_require_user();
    $match = null;
    foreach (matches_for_user((int) $user['id']) as $candidate) {
        if ((int) $candidate['id'] === $matchId || (int) $candidate['other_user_id'] === $matchId) {
            $match = $candidate;
            break;
        }
    }

    if (!$match) {
        api_error('Match not found.', 404);
    }

    api_success('Match loaded.', [
        'match' => api_match_summary_payload($match),
    ]);
}

function api_match_summary_payload(array $match): array
{
    return [
        'id' => (int) $match['id'],
        'other_user_id' => (int) $match['other_user_id'],
        'name' => $match['name'],
        'age' => (int) ($match['age'] ?? 0),
        'city' => $match['city'],
        'is_verified' => (bool) $match['is_verified'],
        'premium_plan' => $match['premium_plan'] ?? 'free',
        'image_url' => !empty($match['image_path']) ? upload_url($match['image_path']) : null,
        'last_message' => $match['last_message'] ?? null,
        'last_message_at' => $match['last_message_at'] ?? null,
        'unread_count' => (int) ($match['unread_count'] ?? 0),
        'created_at' => $match['created_at'],
    ];
}
