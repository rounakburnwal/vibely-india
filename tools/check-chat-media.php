<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/src/chat_media.php';

$ranges = [
    ['', 18, [0, 17]],
    ['bytes=0-3', 18, [0, 3]],
    ['bytes=5-', 18, [5, 17]],
    ['bytes=-4', 18, [14, 17]],
    ['bytes=6-30', 18, [6, 17]],
    ['bytes=18-', 18, null],
    ['bytes=0-2,5-7', 18, null],
    ['bytes=-0', 18, null],
];
foreach ($ranges as [$header, $length, $expected]) {
    if (chat_media_byte_range($header, $length) !== $expected) {
        throw new RuntimeException('Chat range check failed.');
    }
}
if (!is_chat_media_path('storage/chat/audio/placeholder.m4a')
    || !is_chat_media_path('uploads/chat/placeholder.jpg')
    || is_chat_media_path('uploads/profiles/placeholder.jpg')) {
    throw new RuntimeException('Chat media visibility check failed.');
}
echo "Chat media helper checks passed.\n";
