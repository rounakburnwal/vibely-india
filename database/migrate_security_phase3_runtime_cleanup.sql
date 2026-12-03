-- Vibely Security Phase 3: runtime table cleanup.
-- Run this once in the currently selected database before launch.

CREATE TABLE IF NOT EXISTS oauth_identities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    provider VARCHAR(40) NOT NULL,
    provider_user_id VARCHAR(190) NOT NULL,
    email VARCHAR(190) NULL,
    name VARCHAR(190) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_oauth_provider_user (provider, provider_user_id),
    KEY idx_oauth_user (user_id),
    CONSTRAINT fk_oauth_identities_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_blocks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    blocker_user_id INT UNSIGNED NOT NULL,
    blocked_user_id INT UNSIGNED NOT NULL,
    status ENUM('active', 'removed') NOT NULL DEFAULT 'active',
    removed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_user_blocks_blocker FOREIGN KEY (blocker_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_blocks_blocked FOREIGN KEY (blocked_user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_user_block (blocker_user_id, blocked_user_id),
    INDEX idx_user_blocks_active (blocker_user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @has_blocks_table := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'blocks'
);

SET @copy_blocks_sql := IF(
    @has_blocks_table > 0,
    'INSERT IGNORE INTO user_blocks (blocker_user_id, blocked_user_id, status, removed_at, created_at)
     SELECT blocker_user_id, blocked_user_id, status, removed_at, created_at FROM blocks',
    'SELECT 1'
);

PREPARE copy_blocks_stmt FROM @copy_blocks_sql;
EXECUTE copy_blocks_stmt;
DEALLOCATE PREPARE copy_blocks_stmt;
