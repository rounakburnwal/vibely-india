USE vibely;

SET @has_message_delivery := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages' AND COLUMN_NAME = 'delivery_status'
);
SET @sql := IF(@has_message_delivery = 0, 'ALTER TABLE messages ADD COLUMN delivery_status ENUM(''sent'', ''delivered'', ''seen'') NOT NULL DEFAULT ''delivered'' AFTER body, ADD COLUMN read_at DATETIME NULL AFTER delivery_status, ADD INDEX idx_messages_read (match_id, sender_user_id, read_at)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE messages SET delivery_status = 'delivered' WHERE delivery_status = 'sent';

CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    actor_user_id INT UNSIGNED NULL,
    type ENUM('new_match', 'new_message', 'profile_liked', 'verification_approved', 'premium_expiring', 'boost_ending') NOT NULL,
    title VARCHAR(160) NOT NULL,
    body VARCHAR(255) NOT NULL,
    link_route VARCHAR(80) NULL,
    link_params_json JSON NULL,
    status ENUM('unread', 'read') NOT NULL DEFAULT 'unread',
    push_status ENUM('pending', 'queued', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    firebase_payload_json JSON NULL,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_notifications_user_status (user_id, status, created_at),
    INDEX idx_notifications_type (type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_notification_preferences (
    user_id INT UNSIGNED PRIMARY KEY,
    new_match TINYINT(1) NOT NULL DEFAULT 1,
    new_message TINYINT(1) NOT NULL DEFAULT 1,
    profile_liked TINYINT(1) NOT NULL DEFAULT 1,
    verification_approved TINYINT(1) NOT NULL DEFAULT 1,
    premium_expiring TINYINT(1) NOT NULL DEFAULT 1,
    boost_ending TINYINT(1) NOT NULL DEFAULT 1,
    push_enabled TINYINT(1) NOT NULL DEFAULT 0,
    firebase_token VARCHAR(255) NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_notification_prefs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO user_notification_preferences (user_id, updated_at)
SELECT id, NOW() FROM users
ON DUPLICATE KEY UPDATE user_id = user_id;

CREATE TABLE IF NOT EXISTS analytics_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    event_name VARCHAR(120) NOT NULL,
    metadata_json JSON NULL,
    route VARCHAR(80) NULL,
    ip_address VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_analytics_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_analytics_event (event_name, created_at),
    INDEX idx_analytics_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
