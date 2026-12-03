-- Vibely Premium Phase 4: Aura boosts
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
