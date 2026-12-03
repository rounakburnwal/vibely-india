<?php

function is_chat_media_path(string $path): bool
{
    return preg_match('#^(?:storage|uploads)/chat(?:/|$)#i', ltrim($path, '/')) === 1;
}

function chat_media_directory(string $type, bool $legacy, bool $create = false): ?string
{
    if (!in_array($type, ['image', 'audio'], true)) {
        return null;
    }

    $base = realpath(APP_ROOT);
    if ($base === false) {
        return null;
    }
    $parts = [$legacy ? 'uploads' : 'storage', 'chat'];
    if ($type === 'audio') {
        $parts[] = 'audio';
    }
    // Check every ancestor before creating or resolving a child directory.
    foreach ($parts as $part) {
        $base .= DIRECTORY_SEPARATOR . $part;
        if ($create && !is_dir($base) && !is_link($base) && !@mkdir($base, 0750) && !is_dir($base)) {
            return null;
        }
        if (is_link($base) || !is_dir($base) || realpath($base) !== $base) {
            return null;
        }
    }

    return $base;
}

function new_chat_media_destination(string $type, int $matchId, int $senderId): array
{
    $dir = chat_media_directory($type, false, true);
    if ($dir === null || $matchId < 1 || $senderId < 1) {
        throw new RuntimeException('Could not open private chat storage.');
    }
    $file = 'match-' . $matchId . '-user-' . $senderId . '-' . bin2hex(random_bytes(16))
        . ($type === 'audio' ? '.m4a' : '.jpg');
    return [
        'storage/chat/' . ($type === 'audio' ? 'audio/' : '') . $file,
        $dir . DIRECTORY_SEPARATOR . $file,
    ];
}

function resolve_chat_media_file(string $path, string $type, int $matchId, int $senderId): ?string
{
    if (!in_array($type, ['image', 'audio'], true) || $matchId < 1 || $senderId < 1) {
        return null;
    }
    $legacy = str_starts_with($path, 'uploads/chat/');
    $prefix = ($legacy ? 'uploads' : 'storage') . '/chat/' . ($type === 'audio' ? 'audio/' : '');
    $file = 'match-' . $matchId . '-user-' . $senderId . '-';
    $extension = $type === 'audio' ? 'm4a' : 'jpg';
    if (!preg_match('#\A' . preg_quote($prefix . $file, '#') . '(?:[0-9a-f]{16}|[0-9a-f]{32})\.' . $extension . '\z#', $path)) {
        return null;
    }

    $dir = chat_media_directory($type, $legacy);
    if ($dir === null) {
        return null;
    }
    $candidate = $dir . DIRECTORY_SEPARATOR . substr($path, strlen($prefix));
    return !is_link($candidate) && realpath($candidate) === $candidate && is_file($candidate) ? $candidate : null;
}

function chat_media_reference(array $message, bool $api): ?string
{
    $match = (int) ($message['match_id'] ?? 0);
    $id = (int) ($message['id'] ?? 0);
    if ($match < 1 || $id < 1 || empty($message['media_path'])
        || !in_array($message['message_type'] ?? '', ['image', 'audio'], true)) {
        return null;
    }
    return $api
        ? "chat/$match/media/$id"
        : app_url('chat-media', ['match_id' => $match, 'message_id' => $id]);
}

function chat_media_private_headers(): void
{
    header('Cache-Control: private, no-store, max-age=0, no-transform');
    header('Pragma: no-cache');
    header('Vary: Authorization, Cookie');
    header('X-Content-Type-Options: nosniff');
    header('Cross-Origin-Resource-Policy: same-origin');
}

function chat_media_fail(int $status): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        echo 'Media unavailable.';
    }
    exit;
}

/** @return array{0: int, 1: int}|null */
function chat_media_byte_range(string $range, int $size): ?array
{
    if ($size < 1) {
        return null;
    }
    if ($range === '') {
        return [0, $size - 1];
    }
    if (!preg_match('/\Abytes=([0-9]{0,19})-([0-9]{0,19})\z/i', $range, $parts) || ($parts[1] === '' && $parts[2] === '')) {
        return null;
    }
    if ($parts[1] === '') {
        $suffix = (int) $parts[2];
        return $suffix > 0 ? [max(0, $size - $suffix), $size - 1] : null;
    }
    $start = (int) $parts[1];
    $end = $parts[2] === '' ? $size - 1 : min((int) $parts[2], $size - 1);
    return $start <= $end ? [$start, $end] : null;
}

function chat_media_content_type(string $type, string $prefix): ?string
{
    if ($type === 'audio') {
        return strlen($prefix) >= 12 && substr($prefix, 4, 4) === 'ftyp' ? 'audio/mp4' : null;
    }
    return match (true) {
        str_starts_with($prefix, "\xff\xd8\xff") => 'image/jpeg',
        str_starts_with($prefix, "\x89PNG\r\n\x1a\n") => 'image/png',
        str_starts_with($prefix, 'RIFF') && substr($prefix, 8, 4) === 'WEBP' => 'image/webp',
        default => null,
    };
}

function serve_chat_media(int $matchId, int $messageId, int $userId): never
{
    chat_media_private_headers();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        chat_media_fail(405);
    }

    $match = match_for_user($matchId, $userId);
    if (!$match || !empty($match['is_blocked'])) {
        chat_media_fail(404);
    }
    $one = (int) $match['user_one_id'];
    $two = (int) $match['user_two_id'];
    $other = fetch_one('SELECT account_status FROM users WHERE id = ?', [$one === $userId ? $two : $one]);
    if (!in_array($other['account_status'] ?? '', ['active', 'pending_verification'], true)) {
        chat_media_fail(404);
    }
    $file = fetch_one(
        'SELECT sender_user_id, message_type, media_path FROM messages
         WHERE id = ? AND match_id = ? AND sender_user_id IN (?, ?) AND message_type IN (?, ?)',
        [$messageId, $matchId, $one, $two, 'image', 'audio']
    );
    $path = $file ? resolve_chat_media_file((string) $file['media_path'], $file['message_type'], $matchId, (int) $file['sender_user_id']) : null;
    $stream = $path === null ? false : @fopen($path, 'rb');
    if ($stream === false) {
        chat_media_fail(404);
    }

    $stat = fstat($stream);
    $size = (int) ($stat['size'] ?? 0);
    $prefix = fread($stream, 12);
    $mime = is_string($prefix) ? chat_media_content_type($file['message_type'], $prefix) : null;
    if ($mime === null || $size < 1) {
        fclose($stream);
        chat_media_fail(404);
    }

    $requested = trim((string) ($_SERVER['HTTP_RANGE'] ?? ''));
    $range = chat_media_byte_range($requested, $size);
    header('Accept-Ranges: bytes');
    if ($range === null) {
        fclose($stream);
        header('Content-Range: bytes */' . $size);
        chat_media_fail(416);
    }
    [$start, $end] = $range;
    if (fseek($stream, $start) !== 0) {
        fclose($stream);
        chat_media_fail(404);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $length = $end - $start + 1;
    http_response_code($requested === '' ? 200 : 206);
    if ($requested !== '') {
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline');
    header('Content-Length: ' . $length);
    if ($method === 'GET') {
        while ($length > 0 && !feof($stream)) {
            $chunk = fread($stream, min(65536, $length));
            if ($chunk === false || $chunk === '') {
                break;
            }
            echo $chunk;
            $length -= strlen($chunk);
        }
    }
    fclose($stream);
    exit;
}
