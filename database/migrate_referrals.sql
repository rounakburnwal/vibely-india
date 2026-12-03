CREATE TABLE IF NOT EXISTS referral_codes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    code VARCHAR(32) NOT NULL,
    status ENUM('active', 'revoked') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_referral_codes_user (user_id),
    UNIQUE KEY uq_referral_codes_code (code),
    INDEX idx_referral_codes_status (status),
    CONSTRAINT fk_referral_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS referrals (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    referral_code_id BIGINT UNSIGNED NULL,
    referrer_user_id INT UNSIGNED NOT NULL,
    referred_user_id INT UNSIGNED NOT NULL,
    code_used VARCHAR(32) NOT NULL,
    status ENUM('pending', 'verified', 'rejected', 'rewarded') NOT NULL DEFAULT 'pending',
    reward_amount_inr INT UNSIGNED NOT NULL DEFAULT 20,
    verified_at DATETIME NULL,
    reward_unlocked_at DATETIME NULL,
    rejected_reason VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_referrals_referred_user (referred_user_id),
    INDEX idx_referrals_referrer_status (referrer_user_id, status, created_at),
    INDEX idx_referrals_referred_status (referred_user_id, status),
    CONSTRAINT fk_referrals_code FOREIGN KEY (referral_code_id) REFERENCES referral_codes(id) ON DELETE SET NULL,
    CONSTRAINT fk_referrals_referrer FOREIGN KEY (referrer_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_referrals_referred FOREIGN KEY (referred_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_credits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    source_type VARCHAR(40) NOT NULL,
    source_id BIGINT UNSIGNED NULL,
    amount_inr INT UNSIGNED NOT NULL,
    status ENUM('pending', 'available', 'rejected', 'redeemed', 'expired') NOT NULL DEFAULT 'pending',
    unlocks_at DATETIME NULL,
    available_at DATETIME NULL,
    expires_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_credits_source (user_id, source_type, source_id),
    INDEX idx_user_credits_user_status (user_id, status, created_at),
    CONSTRAINT fk_user_credits_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
