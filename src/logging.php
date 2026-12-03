<?php

function log_application_event(?int $userId, string $type, string $severity = 'info', array $payload = []): void
{
    try {
        execute_query(
            'INSERT INTO application_logs (user_id, event_type, severity, payload_json, ip_address, user_agent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [
                $userId,
                substr($type, 0, 120),
                in_array($severity, ['info', 'warning', 'error'], true) ? $severity : 'info',
                $payload ? json_encode(redact_sensitive_payload($payload)) : null,
                admin_ip_address(),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]
        );
    } catch (Throwable $e) {
        // Logging should not block the app flow.
    }
}

function log_payment_event(?int $paymentId, string $eventType, string $direction, array $payload = [], string $status = 'received'): void
{
    try {
        execute_query(
            'INSERT INTO payment_logs (payment_id, event_type, direction, status, payload_json, ip_address, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [
                $paymentId,
                substr($eventType, 0, 120),
                in_array($direction, ['request', 'callback', 'webhook', 'internal'], true) ? $direction : 'internal',
                substr($status, 0, 80),
                $payload ? json_encode(redact_sensitive_payload($payload)) : null,
                admin_ip_address(),
            ]
        );
    } catch (Throwable $e) {
        // Payment logging is useful, but should not crash callbacks.
    }
}

function log_security_event(?int $userId, string $eventType, array $payload = []): void
{
    log_application_event($userId, 'security.' . $eventType, 'warning', $payload);
}

function redact_sensitive_payload(array $payload): array
{
    $blockedKeys = ['key', 'salt', 'hash', 'password', 'token', 'authorization', 'merchant_salt'];
    foreach ($payload as $key => $value) {
        $normalized = strtolower((string) $key);
        if (in_array($normalized, $blockedKeys, true) || str_contains($normalized, 'secret')) {
            $payload[$key] = '[redacted]';
        } elseif (is_array($value)) {
            $payload[$key] = redact_sensitive_payload($value);
        }
    }

    return $payload;
}
