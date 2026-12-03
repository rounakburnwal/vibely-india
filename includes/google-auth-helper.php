<?php

function google_verify_id_token(string $idToken, string $webClientId): array
{
    if ($webClientId === '') {
        throw new RuntimeException('Google OAuth is not configured.');
    }

    $parts = explode('.', $idToken);
    if (count($parts) !== 3) {
        throw new RuntimeException('Invalid Google token.');
    }

    [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
    $header = json_decode(google_base64url_decode($encodedHeader), true);
    $payload = json_decode(google_base64url_decode($encodedPayload), true);
    $signature = google_base64url_decode($encodedSignature);

    if (!is_array($header) || !is_array($payload) || $signature === '') {
        throw new RuntimeException('Invalid Google token.');
    }
    if (($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) {
        throw new RuntimeException('Invalid Google token signature.');
    }

    $certs = google_oauth_certs();
    $kid = (string) $header['kid'];
    if (empty($certs[$kid])) {
        throw new RuntimeException('Google signing key unavailable.');
    }

    $verified = openssl_verify(
        $encodedHeader . '.' . $encodedPayload,
        $signature,
        $certs[$kid],
        OPENSSL_ALGO_SHA256
    );
    if ($verified !== 1) {
        throw new RuntimeException('Invalid Google token signature.');
    }

    $now = time();
    $issuer = (string) ($payload['iss'] ?? '');
    if (!in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)) {
        throw new RuntimeException('Invalid Google token issuer.');
    }
    if (($payload['aud'] ?? '') !== $webClientId) {
        throw new RuntimeException('Invalid Google token audience.');
    }
    if ((int) ($payload['exp'] ?? 0) < $now) {
        throw new RuntimeException('Google token expired.');
    }
    if (empty($payload['sub']) || empty($payload['email'])) {
        throw new RuntimeException('Google account did not provide required details.');
    }
    if (!filter_var((string) $payload['email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Google account email is invalid.');
    }
    if (!filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        throw new RuntimeException('Google account email is not verified.');
    }

    return [
        'sub' => (string) $payload['sub'],
        'email' => strtolower((string) $payload['email']),
        'name' => trim((string) ($payload['name'] ?? '')),
        'picture' => (string) ($payload['picture'] ?? ''),
    ];
}

function google_base64url_decode(string $value): string
{
    $padding = strlen($value) % 4;
    if ($padding > 0) {
        $value .= str_repeat('=', 4 - $padding);
    }

    $decoded = base64_decode(strtr($value, '-_', '+/'), true);
    return $decoded === false ? '' : $decoded;
}

function google_oauth_certs(): array
{
    $cacheDir = APP_ROOT . '/storage/cache';
    $cacheFile = $cacheDir . '/google-oauth-certs.json';
    if (is_file($cacheFile)) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached) && (int) ($cached['expires_at'] ?? 0) > time() && is_array($cached['certs'] ?? null)) {
            return $cached['certs'];
        }
    }

    $response = google_http_get('https://www.googleapis.com/oauth2/v1/certs');
    $certs = json_decode($response['body'], true);
    if (!is_array($certs) || $certs === []) {
        throw new RuntimeException('Could not load Google signing keys.');
    }

    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    file_put_contents($cacheFile, json_encode([
        'expires_at' => time() + max(300, $response['max_age']),
        'certs' => $certs,
    ], JSON_UNESCAPED_SLASHES));

    return $certs;
}

function google_http_get(string $url): array
{
    $body = false;
    $headers = [];

    if (function_exists('curl_init')) {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 8,
        ]);
        $raw = curl_exec($handle);
        if (is_string($raw)) {
            $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);
            $headers = explode("\r\n", substr($raw, 0, $headerSize));
            $body = substr($raw, $headerSize);
        }
        curl_close($handle);
    }

    if ($body === false) {
        $body = file_get_contents($url);
        $headers = $http_response_header ?? [];
    }

    if (!is_string($body) || $body === '') {
        throw new RuntimeException('Could not contact Google for token verification.');
    }

    return [
        'body' => $body,
        'max_age' => google_cache_max_age($headers),
    ];
}

function google_cache_max_age(array $headers): int
{
    foreach ($headers as $header) {
        if (preg_match('/cache-control:\s*.*max-age=(\d+)/i', (string) $header, $matches)) {
            return (int) $matches[1];
        }
    }

    return 3600;
}
