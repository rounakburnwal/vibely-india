<?php

function db(): PDO
{
    static $pdo = null;
    global $config;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $db = $config['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'],
        $db['port'],
        $db['name'],
        $db['charset']
    );

    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    configure_database_timezone($pdo);

    return $pdo;
}

function configure_database_timezone(PDO $pdo): void
{
    static $done = false;
    global $config;

    if ($done) {
        return;
    }

    $timezone = (string) ($config['app']['timezone'] ?? 'Asia/Kolkata');
    try {
        $offset = (new DateTimeImmutable('now', new DateTimeZone($timezone)))->format('P');
        $statement = $pdo->prepare('SET time_zone = ?');
        $statement->execute([$offset]);
        $done = true;
    } catch (Throwable $e) {
        $done = true;
    }
}

function db_available(): bool
{
    try {
        foreach (['users', 'oauth_identities', 'subscription_plans', 'payments', 'payment_logs', 'payment_webhook_logs', 'user_subscriptions', 'premium_feature_usage', 'user_reports', 'user_blocks', 'message_reports', 'photo_moderation', 'app_settings', 'admin_activity_logs', 'application_logs', 'notifications', 'user_notification_preferences', 'user_device_tokens', 'notification_delivery_logs', 'moderation_queue', 'moderation_logs', 'analytics_events'] as $table) {
            $statement = db()->prepare('SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
            $statement->execute([$table]);
            if (!$statement->fetch()) {
                return false;
            }
        }

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function table_exists(string $table): bool
{
    $statement = db()->prepare('SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
    $statement->execute([$table]);

    return (bool) $statement->fetch();
}

function column_exists(string $table, string $column): bool
{
    $statement = db()->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1');
    $statement->execute([$table, $column]);

    return (bool) $statement->fetch();
}

function ensure_user_blocks_table(): void
{
    static $done = false;
    if ($done || table_exists('user_blocks')) {
        if (table_exists('user_blocks') && table_exists('blocks')) {
            execute_query(
                'INSERT IGNORE INTO user_blocks (blocker_user_id, blocked_user_id, status, removed_at, created_at)
                 SELECT blocker_user_id, blocked_user_id, status, removed_at, created_at FROM blocks'
            );
        }
        $done = true;
        return;
    }

    throw new RuntimeException('Database migration required: user_blocks table is missing.');
}

function fetch_one(string $sql, array $params = []): ?array
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    $row = $statement->fetch();

    return $row ?: null;
}

function fetch_all(string $sql, array $params = []): array
{
    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function execute_query(string $sql, array $params = []): int
{
    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement->rowCount();
}

function last_insert_id(): int
{
    return (int) db()->lastInsertId();
}
