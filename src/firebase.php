<?php

function save_device_token(int $userId, string $token, string $platform = 'android', ?string $deviceId = null, ?string $appVersion = null): void
{
    $token = trim($token);
    if ($token === '' || strlen($token) > 512) {
        throw new RuntimeException('Invalid device token.');
    }

    $platform = substr($platform, 0, 40);
    $deviceId = $deviceId ? substr($deviceId, 0, 120) : null;
    $appVersion = $appVersion ? substr($appVersion, 0, 40) : null;
    if ($deviceId !== null && $deviceId !== '') {
        execute_query(
            'UPDATE user_device_tokens
             SET status = "revoked", updated_at = NOW()
             WHERE user_id = ? AND platform = ? AND device_id = ? AND device_token != ?',
            [$userId, $platform, $deviceId, $token]
        );
    }

    execute_query(
        'INSERT INTO user_device_tokens (user_id, device_token, platform, device_id, app_version, status, last_seen_at, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, "active", NOW(), NOW(), NOW())
         ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), platform = VALUES(platform), device_id = VALUES(device_id), app_version = VALUES(app_version), status = "active", last_seen_at = NOW(), updated_at = NOW()',
        [$userId, $token, $platform, $deviceId, $appVersion]
    );
}

function disable_device_token(int $userId, string $token): void
{
    $token = trim($token);
    if ($token === '') {
        return;
    }

    execute_query(
        'UPDATE user_device_tokens SET status = "revoked", updated_at = NOW() WHERE user_id = ? AND device_token = ?',
        [$userId, $token]
    );
}

function queue_push_notification(int $userId, string $type, string $title, string $body, array $data = []): ?int
{
    try {
        execute_query(
            'INSERT INTO notification_delivery_logs (user_id, notification_type, title, body, payload_json, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, "queued", NOW(), NOW())',
            [$userId, substr($type, 0, 80), substr($title, 0, 160), substr($body, 0, 255), $data ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null]
        );
        return last_insert_id();
    } catch (Throwable $e) {
        // Push preparation should not block in-app notifications.
        return null;
    }
}

function dispatch_queued_push_notification_now(int $notificationId): array
{
    $stats = [
        'processed' => 0,
        'success' => 0,
        'failure' => 0,
        'skipped' => 0,
    ];

    if ($notificationId <= 0) {
        return $stats + ['error' => 'invalid_notification_id'];
    }

    if (!firebase_enabled()) {
        log_application_event(null, 'push.immediate_not_configured', 'warning', ['notification_id' => $notificationId]);
        return $stats + ['error' => 'firebase_not_configured'];
    }

    try {
        $row = claim_push_notification($notificationId);
        if (!$row) {
            $stats['skipped']++;
            return $stats;
        }

        $stats['processed']++;
        $result = deliver_push_notification_row($row);
        if ($result['sent']) {
            mark_push_notification_sent((int) $row['id']);
            $stats['success']++;
        } else {
            release_push_notification_for_retry((int) $row['id'], $result['reason']);
            $stats['failure']++;
        }
    } catch (Throwable $e) {
        release_push_notification_for_retry($notificationId, 'Immediate delivery failed.');
        log_application_event(null, 'push.immediate_failed', 'warning', ['notification_id' => $notificationId]);
        $stats['failure']++;
    }

    return $stats;
}

function process_queued_push_notifications(int $limit = 50): array
{
    $limit = max(1, min(100, $limit));
    $stats = [
        'processed' => 0,
        'success' => 0,
        'failure' => 0,
        'skipped' => 0,
    ];

    if (!firebase_enabled()) {
        log_application_event(null, 'push.processor_not_configured', 'warning');
        return $stats + ['error' => 'firebase_not_configured'];
    }

    execute_query(
        'UPDATE notification_delivery_logs
         SET status = "queued", updated_at = NOW()
         WHERE status = "processing" AND updated_at < (NOW() - INTERVAL 15 MINUTE)'
    );

    $queued = fetch_all(
        'SELECT id
         FROM notification_delivery_logs
         WHERE status = "queued"
         ORDER BY created_at ASC, id ASC
         LIMIT ' . $limit
    );

    foreach ($queued as $queuedRow) {
        $row = claim_push_notification((int) $queuedRow['id']);
        if (!$row) {
            $stats['skipped']++;
            continue;
        }

        $stats['processed']++;
        $result = deliver_push_notification_row($row);
        if ($result['sent']) {
            mark_push_notification_sent((int) $row['id']);
            $stats['success']++;
        } else {
            mark_push_notification_failed((int) $row['id'], $result['reason']);
            $stats['failure']++;
        }
    }

    log_application_event(null, 'push.processor_run', 'info', $stats);
    return $stats;
}

function claim_push_notification(int $notificationId): ?array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare(
            'SELECT *
             FROM notification_delivery_logs
             WHERE id = ? AND status = "queued"
             LIMIT 1
             FOR UPDATE'
        );
        $statement->execute([$notificationId]);
        $row = $statement->fetch();
        if (!$row) {
            $pdo->commit();
            return null;
        }

        $update = $pdo->prepare(
            'UPDATE notification_delivery_logs
             SET status = "processing", failure_reason = NULL, error_message = NULL, updated_at = NOW()
             WHERE id = ? AND status = "queued"'
        );
        $update->execute([$notificationId]);
        if ($update->rowCount() !== 1) {
            $pdo->commit();
            return null;
        }

        $pdo->commit();
        return $row;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function deliver_push_notification_row(array $row): array
{
    $tokens = fetch_all(
        'SELECT id, device_token
         FROM user_device_tokens
         WHERE user_id = ? AND status = "active" AND platform = "android"
         ORDER BY last_seen_at DESC
         LIMIT 10',
        [(int) $row['user_id']]
    );

    if (!$tokens) {
        return ['sent' => false, 'reason' => 'No active Android device token found.'];
    }

    $payload = [];
    if (!empty($row['payload_json'])) {
        $decoded = json_decode((string) $row['payload_json'], true);
        $payload = is_array($decoded) ? $decoded : [];
    }
    $payload['type'] = (string) $row['notification_type'];

    $sent = 0;
    $failed = 0;
    $reasons = [];
    foreach ($tokens as $tokenRow) {
        try {
            $result = firebase_send_to_token_result(
                (string) $tokenRow['device_token'],
                (string) $row['title'],
                (string) $row['body'],
                $payload
            );
            if ($result['sent']) {
                $sent++;
            } else {
                $failed++;
                if (!empty($result['reason'])) {
                    $reasons[] = (string) $result['reason'];
                }
                if (!empty($result['invalid_token'])) {
                    revoke_device_token_by_id((int) $tokenRow['id'], (int) $row['user_id']);
                }
            }
        } catch (Throwable $e) {
            $failed++;
            $reasons[] = 'Firebase exception: ' . $e->getMessage();
        }
    }

    if ($sent > 0) {
        return ['sent' => true, 'reason' => null];
    }

    return [
        'sent' => false,
        'reason' => $failed > 0 ? summarize_push_failure_reasons($reasons) : 'No token delivery attempted.',
    ];
}

function summarize_push_failure_reasons(array $reasons): string
{
    $clean = array_values(array_unique(array_filter(array_map(
        static fn ($reason) => trim(substr((string) $reason, 0, 180)),
        $reasons
    ))));
    if (!$clean) {
        return 'Firebase delivery failed for all active tokens.';
    }

    return substr(implode(' | ', array_slice($clean, 0, 2)), 0, 255);
}

function revoke_device_token_by_id(int $tokenId, int $userId): void
{
    if ($tokenId <= 0 || $userId <= 0) {
        return;
    }

    execute_query(
        'UPDATE user_device_tokens SET status = "revoked", updated_at = NOW() WHERE id = ? AND user_id = ?',
        [$tokenId, $userId]
    );
}

function mark_push_notification_sent(int $notificationId): void
{
    execute_query(
        'UPDATE notification_delivery_logs
         SET status = "sent", sent_at = NOW(), failure_reason = NULL, error_message = NULL, updated_at = NOW()
         WHERE id = ? AND status = "processing"',
        [$notificationId]
    );
}

function mark_push_notification_failed(int $notificationId, ?string $reason): void
{
    $reason = substr((string) ($reason ?: 'Firebase delivery failed.'), 0, 255);
    execute_query(
        'UPDATE notification_delivery_logs
         SET status = "failed", failure_reason = ?, error_message = ?, updated_at = NOW()
         WHERE id = ? AND status = "processing"',
        [$reason, $reason, $notificationId]
    );
}

function release_push_notification_for_retry(int $notificationId, ?string $reason): void
{
    $reason = substr((string) ($reason ?: 'Firebase delivery failed. Cron will retry.'), 0, 255);
    execute_query(
        'UPDATE notification_delivery_logs
         SET status = "queued", failure_reason = ?, error_message = ?, updated_at = NOW()
         WHERE id = ? AND status = "processing"',
        [$reason, $reason, $notificationId]
    );
}

function firebase_enabled(): bool
{
    global $config;
    return !empty($config['firebase']['enabled'])
        && !empty($config['firebase']['project_id'])
        && !empty($config['firebase']['credentials_path']);
}

function send_test_push_notification(int $userId): int
{
    $tokens = fetch_all(
        'SELECT device_token FROM user_device_tokens WHERE user_id = ? AND status = "active" AND platform = "android" ORDER BY last_seen_at DESC LIMIT 5',
        [$userId]
    );
    if (!$tokens) {
        throw new RuntimeException('No active Android device token found.');
    }
    if (!firebase_enabled()) {
        queue_push_notification($userId, 'test', 'Vibely Test', 'Push notifications are working 💜', ['type' => 'test']);
        throw new RuntimeException('Firebase server credentials are not configured yet.');
    }

    $sent = 0;
    foreach ($tokens as $row) {
        if (firebase_send_to_token(
            (string) $row['device_token'],
            'Vibely Test',
            'Push notifications are working 💜',
            ['type' => 'test', 'route' => 'home']
        )) {
            $sent++;
        }
    }

    return $sent;
}

function firebase_send_to_token(string $token, string $title, string $body, array $data = []): bool
{
    return firebase_send_to_token_result($token, $title, $body, $data)['sent'];
}

function firebase_send_to_token_result(string $token, string $title, string $body, array $data = []): array
{
    global $config;
    $accessToken = firebase_access_token();
    $projectId = (string) $config['firebase']['project_id'];
    $payload = [
        'message' => [
            'token' => $token,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => array_map(static fn ($value) => (string) $value, $data),
            'android' => [
                'notification' => [
                    'channel_id' => 'messages',
                ],
            ],
        ],
    ];

    $ch = curl_init('https://fcm.googleapis.com/v1/projects/' . rawurlencode($projectId) . '/messages:send');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($status >= 200 && $status < 300) {
        return ['sent' => true, 'reason' => null, 'invalid_token' => false];
    }

    $reason = firebase_failure_reason($status, $error, (string) $response);
    $invalidToken = firebase_failure_is_invalid_token((string) $response);
    log_security_event(null, 'firebase_send_failed', [
        'status' => $status,
        'error' => $error ?: null,
        'response' => $response ? substr((string) $response, 0, 500) : null,
    ]);
    return ['sent' => false, 'reason' => $reason, 'invalid_token' => $invalidToken];
}

function firebase_failure_reason(int $status, string $curlError, string $response): string
{
    $decoded = json_decode($response, true);
    $message = '';
    $code = '';
    if (is_array($decoded) && isset($decoded['error']) && is_array($decoded['error'])) {
        $code = (string) ($decoded['error']['status'] ?? $decoded['error']['code'] ?? '');
        $message = (string) ($decoded['error']['message'] ?? '');
        foreach ((array) ($decoded['error']['details'] ?? []) as $detail) {
            if (is_array($detail) && !empty($detail['errorCode'])) {
                $code = (string) $detail['errorCode'];
                break;
            }
        }
    }

    $parts = ['FCM ' . ($status > 0 ? $status : 'network')];
    if ($code !== '') {
        $parts[] = $code;
    }
    if ($message !== '') {
        $parts[] = $message;
    } elseif ($curlError !== '') {
        $parts[] = $curlError;
    } else {
        $parts[] = 'Firebase delivery failed.';
    }

    return substr(implode(': ', $parts), 0, 255);
}

function firebase_failure_is_invalid_token(string $response): bool
{
    $decoded = json_decode($response, true);
    if (!is_array($decoded) || empty($decoded['error']) || !is_array($decoded['error'])) {
        return false;
    }

    $status = strtoupper((string) ($decoded['error']['status'] ?? ''));
    $message = strtoupper((string) ($decoded['error']['message'] ?? ''));
    if (in_array($status, ['UNREGISTERED', 'NOT_FOUND'], true) || str_contains($message, 'UNREGISTERED')) {
        return true;
    }

    foreach ((array) ($decoded['error']['details'] ?? []) as $detail) {
        if (!is_array($detail)) {
            continue;
        }
        $errorCode = strtoupper((string) ($detail['errorCode'] ?? ''));
        if (in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT', 'SENDER_ID_MISMATCH'], true)) {
            return true;
        }
    }

    return false;
}

function firebase_access_token(): string
{
    global $config;
    $credentialsPath = (string) $config['firebase']['credentials_path'];
    if ($credentialsPath === '') {
        throw new RuntimeException('Firebase credentials are not configured.');
    }
    if (!preg_match('#^([A-Za-z]:)?[\\\\/]#', $credentialsPath)) {
        $credentialsPath = APP_ROOT . '/' . ltrim($credentialsPath, '/\\');
    }
    if (!is_readable($credentialsPath)) {
        throw new RuntimeException('Firebase credentials are not readable.');
    }

    $credentials = json_decode((string) file_get_contents($credentialsPath), true);
    if (!is_array($credentials) || empty($credentials['client_email']) || empty($credentials['private_key'])) {
        throw new RuntimeException('Firebase credentials are invalid.');
    }

    $now = time();
    $jwtHeader = firebase_base64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']) ?: '');
    $jwtClaim = firebase_base64url(json_encode([
        'iss' => $credentials['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => 'https://oauth2.googleapis.com/token',
        'iat' => $now,
        'exp' => $now + 3600,
    ]) ?: '');
    $unsigned = $jwtHeader . '.' . $jwtClaim;
    $signature = '';
    if (!openssl_sign($unsigned, $signature, (string) $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Could not sign Firebase request.');
    }

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $unsigned . '.' . firebase_base64url($signature),
        ]),
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    $decoded = json_decode((string) $response, true);
    if ($status < 200 || $status >= 300 || !is_array($decoded) || empty($decoded['access_token'])) {
        throw new RuntimeException('Could not authorize Firebase request.');
    }

    return (string) $decoded['access_token'];
}

function firebase_base64url(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}
