<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/bootstrap.php';

$email = normalize_email_address($argv[1] ?? '');
if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/create-admin.php <operator-email>\n");
    exit(1);
}
$password = getenv('VIBELY_NEW_ADMIN_PASSWORD');
if ($password === false) {
    fwrite(STDERR, "New password (15 to 72 bytes; input may be echoed): ");
    $password = rtrim((string) fgets(STDIN), "\r\n");
}
if (strlen($password) < 15 || strlen($password) > 72) {
    fwrite(STDERR, "Choose a password between 15 and 72 bytes.\n");
    exit(1);
}

try {
    $db = db();
    $db->beginTransaction();
    if (fetch_one('SELECT id FROM users WHERE email = ?', [$email])) {
        throw new RuntimeException('An account already uses this email.');
    }
    execute_query(
        'INSERT INTO users (email, password_hash, role, account_status, created_at, updated_at)
         VALUES (?, ?, ?, ?, NOW(), NOW())',
        [$email, password_hash($password, PASSWORD_DEFAULT), 'admin', 'active']
    );
    $userId = last_insert_id();
    execute_query(
        'INSERT INTO admin_users (user_id, display_name, admin_role, is_active, created_at, updated_at)
         VALUES (?, ?, ?, 1, NOW(), NOW())',
        [$userId, 'Administrator', 'owner']
    );
    $db->commit();
    fwrite(STDOUT, "Administrator created. Set up an authenticator on the first sign-in.\n");
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, "Administrator could not be created. Check the database and use a new email.\n");
    exit(1);
}
