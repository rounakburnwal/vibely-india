-- Vibely Premium Phase 6: production hardening indexes
-- Idempotent migration for shared hosting/phpMyAdmin. Runs against the selected database.

CREATE TABLE IF NOT EXISTS profile_boosts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    subscription_id INT UNSIGNED NULL,
    granted_for_week_start DATE NOT NULL,
    status ENUM('available', 'active', 'used', 'expired', 'cancelled') NOT NULL DEFAULT 'available',
    activated_at DATETIME NULL,
    expires_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_profile_boosts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_profile_boosts_subscription FOREIGN KEY (subscription_id) REFERENCES user_subscriptions(id) ON DELETE SET NULL,
    INDEX idx_profile_boosts_user_status (user_id, status, expires_at),
    INDEX idx_profile_boosts_week (user_id, granted_for_week_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boost_usage_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    boost_id INT UNSIGNED NULL,
    action VARCHAR(40) NOT NULL,
    status VARCHAR(40) NOT NULL,
    metadata_json JSON NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_boost_history_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_boost_history_boost FOREIGN KEY (boost_id) REFERENCES profile_boosts(id) ON DELETE SET NULL,
    INDEX idx_boost_history_user (user_id, created_at),
    INDEX idx_boost_history_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO subscription_plans (slug, name, price_inr, currency, billing_interval, duration_days, weekly_like_limit, features_json, is_active, created_at, updated_at)
VALUES
('spark_weekly', 'Spark Weekly', 99, 'INR', 'weekly', 7, NULL, JSON_ARRAY('see_who_liked_me', 'unlimited_likes', 'advanced_filters', 'rewind'), 1, NOW(), NOW()),
('prime_monthly', 'Prime Monthly', 299, 'INR', 'monthly', 30, NULL, JSON_ARRAY('see_who_liked_me', 'unlimited_likes', 'advanced_filters', 'rewind', 'priority_profile_ranking', 'unlimited_chat', 'read_receipts', 'super_likes'), 1, NOW(), NOW()),
('aura_3months', 'Aura 3 Months', 699, 'INR', 'monthly', 90, NULL, JSON_ARRAY('see_who_liked_me', 'unlimited_likes', 'advanced_filters', 'rewind', 'priority_profile_ranking', 'unlimited_chat', 'read_receipts', 'super_likes', 'profile_boosts', 'priority_discover_placement', 'premium_badge', 'highest_visibility'), 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    price_inr = VALUES(price_inr),
    currency = VALUES(currency),
    billing_interval = VALUES(billing_interval),
    duration_days = VALUES(duration_days),
    weekly_like_limit = VALUES(weekly_like_limit),
    features_json = VALUES(features_json),
    is_active = 1,
    updated_at = NOW();

SET @db_name = DATABASE();

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'user_subscriptions' AND INDEX_NAME = 'idx_user_subscriptions_status_expiry_user') = 0,
    'ALTER TABLE user_subscriptions ADD INDEX idx_user_subscriptions_status_expiry_user (status, end_date, user_id)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'payments' AND INDEX_NAME = 'idx_payments_gateway_txnid') = 0,
    'ALTER TABLE payments ADD INDEX idx_payments_gateway_txnid (gateway, txnid)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'likes' AND INDEX_NAME = 'idx_likes_actor_action_created') = 0,
    'ALTER TABLE likes ADD INDEX idx_likes_actor_action_created (actor_user_id, action, created_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'likes' AND INDEX_NAME = 'idx_likes_target_action_created') = 0,
    'ALTER TABLE likes ADD INDEX idx_likes_target_action_created (target_user_id, action, created_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'matches' AND INDEX_NAME = 'idx_matches_user_one_created') = 0,
    'ALTER TABLE matches ADD INDEX idx_matches_user_one_created (user_one_id, created_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'matches' AND INDEX_NAME = 'idx_matches_user_two_created') = 0,
    'ALTER TABLE matches ADD INDEX idx_matches_user_two_created (user_two_id, created_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'profile_boosts' AND INDEX_NAME = 'idx_profile_boosts_subscription_status') = 0,
    'ALTER TABLE profile_boosts ADD INDEX idx_profile_boosts_subscription_status (subscription_id, status, expires_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'premium_feature_usage' AND INDEX_NAME = 'idx_feature_usage_user_feature_status_window') = 0,
    'ALTER TABLE premium_feature_usage ADD INDEX idx_feature_usage_user_feature_status_window (user_id, feature, status, period_start, period_end)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
