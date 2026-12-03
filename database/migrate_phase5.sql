USE vibely;

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(120) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    value_type ENUM('string', 'int', 'bool', 'json') NOT NULL DEFAULT 'string',
    label VARCHAR(160) NOT NULL,
    updated_by INT UNSIGNED NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_app_settings_type (value_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO app_settings (setting_key, setting_value, value_type, label, updated_at)
VALUES
('free_daily_like_limit', '8', 'int', 'Free daily like limit', NOW()),
('plus_weekly_like_limit', '50', 'int', 'Plus weekly extra likes', NOW()),
('elite_unlimited_likes', '1', 'bool', 'Elite unlimited likes', NOW()),
('boost_duration_minutes', '30', 'int', 'Boost duration minutes', NOW()),
('minimum_age', '18', 'int', 'Minimum age', NOW()),
('verification_required', '0', 'bool', 'Require verification before discovery', NOW()),
('maintenance_mode', '0', 'bool', 'Maintenance mode', NOW()),
('plus_price_inr', '99', 'int', 'Plus weekly price', NOW()),
('elite_price_inr', '199', 'int', 'Elite weekly price', NOW()),
('allowed_cities', '["Mumbai","Pune","Delhi","Bengaluru","Hyderabad"]', 'json', 'Allowed cities', NOW())
ON DUPLICATE KEY UPDATE label = VALUES(label), value_type = VALUES(value_type);

SET @has_admin_role := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'admin_role'
);
SET @sql := IF(@has_admin_role = 0, 'ALTER TABLE admin_users ADD COLUMN admin_role ENUM(''owner'', ''moderator'', ''support'') NOT NULL DEFAULT ''moderator'' AFTER display_name, ADD INDEX idx_admin_users_role (admin_role)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE admin_users SET admin_role = 'owner' WHERE user_id = 1;

SET @has_admin_note := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'admin_note'
);
SET @sql := IF(@has_admin_note = 0, 'ALTER TABLE users ADD COLUMN admin_note TEXT NULL AFTER last_active_at', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE reports MODIFY status ENUM('open', 'pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending';
UPDATE reports SET status = 'pending' WHERE status = 'open';
ALTER TABLE reports MODIFY status ENUM('pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending';

ALTER TABLE user_reports MODIFY status ENUM('open', 'pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending';
UPDATE user_reports SET status = 'pending' WHERE status = 'open';
ALTER TABLE user_reports MODIFY status ENUM('pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending';

ALTER TABLE message_reports MODIFY status ENUM('open', 'pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending';
UPDATE message_reports SET status = 'pending' WHERE status = 'open';
ALTER TABLE message_reports MODIFY status ENUM('pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending';

SET @has_log_ip := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_moderation_logs' AND COLUMN_NAME = 'ip_address'
);
SET @sql := IF(@has_log_ip = 0, 'ALTER TABLE admin_moderation_logs ADD COLUMN ip_address VARCHAR(64) NULL AFTER note', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS admin_activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    action_type VARCHAR(120) NOT NULL,
    target_type VARCHAR(80) NULL,
    target_id INT UNSIGNED NULL,
    notes TEXT NULL,
    ip_address VARCHAR(64) NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_admin_activity_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_activity_action (action_type),
    INDEX idx_admin_activity_target (target_type, target_id),
    INDEX idx_admin_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE subscription_plans SET price_inr = 99, updated_at = NOW() WHERE slug = 'plus';
UPDATE subscription_plans SET price_inr = 199, updated_at = NOW() WHERE slug = 'elite';
