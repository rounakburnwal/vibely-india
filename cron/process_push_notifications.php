<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit;
}

require dirname(__DIR__) . '/bootstrap.php';

$limit = 50;
foreach (array_slice($argv ?? [], 1) as $argument) {
    if (preg_match('/^--limit=(\d+)$/', (string) $argument, $matches)) {
        $limit = (int) $matches[1];
    }
}

try {
    $result = process_queued_push_notifications($limit);
    echo json_encode([
        'success' => empty($result['error']),
        'result' => $result,
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(empty($result['error']) ? 0 : 1);
} catch (Throwable $e) {
    log_application_event(null, 'push.processor_failed', 'error');
    echo json_encode([
        'success' => false,
        'message' => 'Push notification processor failed.',
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(1);
}
