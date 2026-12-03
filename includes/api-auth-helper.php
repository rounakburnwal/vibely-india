<?php

const API_TOKEN_BYTES = 32;
const API_TOKEN_TTL_DAYS = 30;

function api_issue_token(int $userId, ?string $deviceName = null): array
{
    $plainToken = bin2hex(random_bytes(API_TOKEN_BYTES));
    $tokenHash = api_token_hash($plainToken);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+' . API_TOKEN_TTL_DAYS . ' days'));

    execute_query(
        'INSERT INTO api_tokens (user_id, token_hash, device_name, ip_address, user_agent, expires_at, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())',
        [
            $userId,
            $tokenHash,
            $deviceName ? substr($deviceName, 0, 160) : null,
            substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'local'), 0, 64),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            $expiresAt,
        ]
    );

    return [
        'token' => $plainToken,
        'token_type' => 'Bearer',
        'expires_at' => $expiresAt,
    ];
}

function api_token_hash(string $plainToken): string
{
    return hash('sha256', $plainToken);
}

function api_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($header === '' && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }

    if (!preg_match('/^Bearer\s+(.+)$/i', trim((string) $header), $matches)) {
        return null;
    }

    return trim($matches[1]);
}

function api_current_user(): ?array
{
    $token = api_bearer_token();
    if (!$token) {
        return null;
    }

    $row = fetch_one(
        'SELECT api_tokens.id AS token_id, api_tokens.user_id, users.account_status
         FROM api_tokens
         INNER JOIN users ON users.id = api_tokens.user_id
         WHERE api_tokens.token_hash = ?
           AND api_tokens.revoked_at IS NULL
           AND api_tokens.expires_at > NOW()
         LIMIT 1',
        [api_token_hash($token)]
    );

    if (!$row) {
        return null;
    }

    if (!in_array(($row['account_status'] ?? 'active'), ['active', 'pending_verification'], true)) {
        return null;
    }

    execute_query('UPDATE api_tokens SET last_used_at = NOW(), updated_at = NOW() WHERE id = ?', [(int) $row['token_id']]);
    reset_daily_likes((int) $row['user_id']);
    execute_query('UPDATE users SET last_active_at = NOW() WHERE id = ?', [(int) $row['user_id']]);

    return fetch_one('SELECT * FROM users WHERE id = ?', [(int) $row['user_id']]);
}

function api_require_user(): array
{
    $user = api_current_user();
    if (!$user) {
        api_error('Authentication required.', 401);
    }

    return $user;
}

function api_revoke_current_token(): void
{
    $token = api_bearer_token();
    if (!$token) {
        return;
    }

    execute_query(
        'UPDATE api_tokens SET revoked_at = NOW(), updated_at = NOW() WHERE token_hash = ? AND revoked_at IS NULL',
        [api_token_hash($token)]
    );
}

function api_cleanup_expired_tokens(): void
{
    try {
        execute_query('DELETE FROM api_tokens WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY) OR revoked_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
    } catch (Throwable $e) {
        // Token cleanup should never block an API request.
    }
}
