<?php

function moderation_banned_words(): array
{
    $words = app_setting_json('moderation_banned_words');
    return $words ?: ['scamlink-placeholder', 'abuse-placeholder'];
}

function moderation_score_text(string $text): int
{
    $score = 0;
    $normalized = strtolower($text);
    foreach (moderation_banned_words() as $word) {
        $word = strtolower(trim((string) $word));
        if ($word !== '' && str_contains($normalized, $word)) {
            $score += 50;
        }
    }

    if (preg_match_all('/https?:\/\//i', $text) > 1) {
        $score += 25;
    }

    if (preg_match('/(.)\1{8,}/', $text)) {
        $score += 15;
    }

    return min(100, $score);
}

function queue_moderation_item(?int $userId, string $entityType, ?int $entityId, string $reason, int $score, array $metadata = []): void
{
    execute_query(
        'INSERT INTO moderation_queue (user_id, entity_type, entity_id, reason, priority_score, status, metadata_json, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, "pending", ?, NOW(), NOW())',
        [$userId, substr($entityType, 0, 80), $entityId, substr($reason, 0, 160), max(0, min(100, $score)), $metadata ? json_encode($metadata) : null]
    );
    log_moderation_event($userId, 'queued', $entityType, $entityId, ['reason' => $reason, 'score' => $score]);
}

function log_moderation_event(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, array $metadata = []): void
{
    try {
        execute_query(
            'INSERT INTO moderation_logs (user_id, action, entity_type, entity_id, metadata_json, ip_address, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [$userId, substr($action, 0, 120), $entityType, $entityId, $metadata ? json_encode($metadata) : null, admin_ip_address()]
        );
    } catch (Throwable $e) {
        // Moderation logs should never block user flow.
    }
}

function inspect_profile_for_moderation(int $userId, array $data): void
{
    $text = implode(' ', [
        (string) ($data['name'] ?? ''),
        (string) ($data['bio'] ?? ''),
        (string) ($data['city'] ?? ''),
        implode(' ', (array) ($data['interests'] ?? [])),
        implode(' ', (array) ($data['prompts'] ?? [])),
    ]);
    $score = moderation_score_text($text);
    if ($score >= 70) {
        execute_query('UPDATE profiles SET is_visible = 0, updated_at = NOW() WHERE user_id = ?', [$userId]);
        queue_moderation_item($userId, 'profile', $userId, 'Automated suspicious profile check', $score);
    } elseif ($score >= 40) {
        queue_moderation_item($userId, 'profile', $userId, 'Automated profile review suggestion', $score);
    }
}

function report_priority_score(string $reason, string $details): int
{
    $base = match ($reason) {
        'Underage user' => 95,
        'Scam/spam' => 75,
        'Harassment' => 70,
        'Fake profile' => 60,
        'Inappropriate photo' => 55,
        default => 35,
    };

    return min(100, $base + moderation_score_text($details));
}
