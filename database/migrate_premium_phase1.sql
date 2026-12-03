CREATE TABLE IF NOT EXISTS subscription_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    price_inr INT UNSIGNED NOT NULL,
    currency VARCHAR(8) NOT NULL DEFAULT 'INR',
    billing_interval ENUM('weekly', 'monthly') NOT NULL DEFAULT 'monthly',
    duration_days SMALLINT UNSIGNED NOT NULL DEFAULT 30,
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
    INDEX idx_payments_status (gateway, status, created_at),
    INDEX idx_payments_mihpayid (payu_mihpayid)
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

UPDATE subscription_plans
SET is_active = 0, updated_at = NOW()
WHERE slug NOT IN ('spark_weekly', 'prime_monthly', 'aura_3months');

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
    is_active = VALUES(is_active),
    updated_at = NOW();
