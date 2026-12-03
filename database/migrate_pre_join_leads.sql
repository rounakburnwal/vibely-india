CREATE TABLE IF NOT EXISTS pre_join_leads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    phone VARCHAR(32) NOT NULL,
    email VARCHAR(190) NULL,
    age TINYINT UNSIGNED NOT NULL,
    location VARCHAR(120) NOT NULL,
    hear_about ENUM('Reels', 'Ads', 'Friends', 'Others') NOT NULL,
    source VARCHAR(80) NOT NULL DEFAULT 'website',
    ip_address VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pre_join_phone (phone),
    UNIQUE KEY uq_pre_join_email (email),
    INDEX idx_pre_join_created_at (created_at),
    INDEX idx_pre_join_source (source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
