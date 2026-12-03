CREATE TABLE IF NOT EXISTS pre_join_share_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    pre_join_lead_id BIGINT UNSIGNED NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    share_url VARCHAR(255) NOT NULL DEFAULT '',
    share_text TEXT NOT NULL,
    ip_address VARCHAR(64) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pre_join_lead_id (pre_join_lead_id),
    INDEX idx_phone (phone),
    INDEX idx_email (email),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
