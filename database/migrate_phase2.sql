USE vibely;

SET @has_account_status := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'account_status'
);
SET @sql := IF(@has_account_status = 0, 'ALTER TABLE users ADD COLUMN account_status ENUM(''active'', ''blocked'') NOT NULL DEFAULT ''active'' AFTER role, ADD INDEX idx_users_status (account_status)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE users SET premium_plan = 'plus' WHERE premium_plan = 'basic';

SET @sql := 'ALTER TABLE users MODIFY premium_plan ENUM(''free'', ''plus'', ''elite'') NOT NULL DEFAULT ''free''';
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_last_active := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'last_active_at'
);
SET @sql := IF(@has_last_active = 0, 'ALTER TABLE users ADD COLUMN last_active_at DATETIME NULL AFTER last_like_reset', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_bio := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'profiles'
      AND COLUMN_NAME = 'bio'
);
SET @sql := IF(@has_bio = 0, 'ALTER TABLE profiles ADD COLUMN bio TEXT NULL AFTER city', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS profile_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    path VARCHAR(255) NOT NULL,
    original_name VARCHAR(190) NULL,
    mime_type VARCHAR(80) NULL,
    width SMALLINT UNSIGNED NULL,
    height SMALLINT UNSIGNED NULL,
    file_size INT UNSIGNED NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_profile_images_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_profile_images_user (user_id, is_primary, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @has_legacy_photos := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'profile_photos'
);
SET @sql := IF(
    @has_legacy_photos > 0,
    'INSERT INTO profile_images (user_id, path, is_primary, sort_order, created_at)
     SELECT user_id, path, is_primary, sort_order, created_at
     FROM profile_photos old_photos
     WHERE NOT EXISTS (
         SELECT 1 FROM profile_images WHERE profile_images.path = old_photos.path
     )',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_block_status := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blocks'
      AND COLUMN_NAME = 'status'
);
SET @sql := IF(@has_block_status = 0, 'ALTER TABLE blocks ADD COLUMN status ENUM(''active'', ''removed'') NOT NULL DEFAULT ''active'' AFTER blocked_user_id, ADD COLUMN removed_at DATETIME NULL AFTER status, ADD INDEX idx_blocks_active (blocker_user_id, status)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    display_name VARCHAR(120) NOT NULL,
    permissions_json JSON NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_admin_users_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_users_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO admin_users (user_id, display_name, permissions_json, is_active, created_at)
SELECT id, COALESCE(email, phone, CONCAT('Admin #', id)), JSON_ARRAY('users', 'reports', 'verification', 'subscriptions'), 1, NOW()
FROM users
WHERE role = 'admin'
ON DUPLICATE KEY UPDATE is_active = VALUES(is_active), updated_at = NOW();

CREATE TABLE IF NOT EXISTS subscription_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    price_inr INT UNSIGNED NOT NULL,
    currency VARCHAR(8) NOT NULL DEFAULT 'INR',
    billing_interval ENUM('weekly') NOT NULL DEFAULT 'weekly',
    duration_days TINYINT UNSIGNED NOT NULL DEFAULT 7,
    weekly_like_limit INT UNSIGNED NULL,
    features_json JSON NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    INDEX idx_subscription_plans_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    gateway ENUM('payu') NOT NULL DEFAULT 'payu',
    txnid VARCHAR(120) NOT NULL UNIQUE,
    payu_mihpayid VARCHAR(120) NULL,
    amount INT UNSIGNED NOT NULL,
    currency VARCHAR(8) NOT NULL DEFAULT 'INR',
    status ENUM('pending', 'success', 'failed', 'cancelled', 'refunded') NOT NULL DEFAULT 'pending',
    raw_status VARCHAR(120) NULL,
    payment_mode VARCHAR(80) NULL,
    bank_ref_num VARCHAR(120) NULL,
    hash_verified TINYINT(1) NOT NULL DEFAULT 0,
    request_payload_json JSON NULL,
    response_payload_json JSON NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_plan FOREIGN KEY (plan_id) REFERENCES subscription_plans(id),
    INDEX idx_payments_user (user_id, status),
    INDEX idx_payments_status (gateway, status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_subscriptions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    payment_id INT UNSIGNED NOT NULL UNIQUE,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('active', 'expired', 'cancelled', 'inactive') NOT NULL DEFAULT 'active',
    auto_renew TINYINT(1) NOT NULL DEFAULT 0,
    weekly_like_limit INT UNSIGNED NULL,
    boost_uses_remaining INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_user_subscriptions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES subscription_plans(id),
    CONSTRAINT fk_user_subscriptions_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
    INDEX idx_user_subscriptions_user (user_id, status, end_date),
    INDEX idx_user_subscriptions_status (status, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS premium_feature_usage (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    subscription_id INT UNSIGNED NULL,
    feature VARCHAR(80) NOT NULL,
    usage_count INT UNSIGNED NOT NULL DEFAULT 0,
    limit_count INT UNSIGNED NULL,
    period_start DATETIME NOT NULL,
    period_end DATETIME NOT NULL,
    status ENUM('active', 'expired', 'cancelled') NOT NULL DEFAULT 'active',
    metadata_json JSON NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_feature_usage_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_feature_usage_subscription FOREIGN KEY (subscription_id) REFERENCES user_subscriptions(id) ON DELETE SET NULL,
    INDEX idx_feature_usage_user (user_id, feature, period_start, period_end),
    INDEX idx_feature_usage_status (feature, status, period_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO subscription_plans (slug, name, price_inr, currency, billing_interval, duration_days, weekly_like_limit, features_json, is_active, created_at, updated_at)
VALUES
('plus', 'Vibely Plus', 99, 'INR', 'weekly', 7, 50, JSON_ARRAY('50 extra likes per week', 'See limited likes received', 'Basic filters', 'Verified-style profile highlight'), 1, NOW(), NOW()),
('elite', 'Vibely Elite', 199, 'INR', 'weekly', 7, NULL, JSON_ARRAY('Unlimited likes', 'See everyone who liked you', 'Profile boost', 'Advanced filters', 'Priority discovery', 'Premium badge'), 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
name = VALUES(name),
price_inr = VALUES(price_inr),
weekly_like_limit = VALUES(weekly_like_limit),
features_json = VALUES(features_json),
is_active = VALUES(is_active),
updated_at = NOW();
