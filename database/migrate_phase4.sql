USE vibely;

ALTER TABLE users MODIFY account_status ENUM('active', 'blocked', 'pending_verification', 'suspended', 'deleted') NOT NULL DEFAULT 'active';
UPDATE users SET account_status = 'suspended' WHERE account_status = 'blocked';
ALTER TABLE users MODIFY account_status ENUM('active', 'pending_verification', 'suspended', 'deleted') NOT NULL DEFAULT 'active';

SET @has_dob := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'profiles' AND COLUMN_NAME = 'date_of_birth'
);
SET @sql := IF(@has_dob = 0, 'ALTER TABLE profiles ADD COLUMN date_of_birth DATE NULL AFTER name', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_visibility := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'profiles' AND COLUMN_NAME = 'is_visible'
);
SET @sql := IF(@has_visibility = 0, 'ALTER TABLE profiles ADD COLUMN is_visible TINYINT(1) NOT NULL DEFAULT 1 AFTER is_complete', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_photo_status := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'profile_images' AND COLUMN_NAME = 'moderation_status'
);
SET @sql := IF(@has_photo_status = 0, 'ALTER TABLE profile_images ADD COLUMN moderation_status ENUM(''pending'', ''approved'', ''rejected'') NOT NULL DEFAULT ''pending'' AFTER file_size, ADD COLUMN moderation_note VARCHAR(255) NULL AFTER moderation_status, ADD COLUMN reviewed_by INT UNSIGNED NULL AFTER moderation_note, ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by, ADD INDEX idx_profile_images_moderation (moderation_status)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE profile_images SET moderation_status = 'approved' WHERE moderation_status = 'pending';

SET @has_reports_admin_note := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reports' AND COLUMN_NAME = 'admin_note'
);
SET @sql := IF(@has_reports_admin_note = 0, 'ALTER TABLE reports ADD COLUMN admin_note TEXT NULL AFTER details, ADD COLUMN reviewed_by INT UNSIGNED NULL AFTER admin_note, ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_verification_admin_note := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'verification_requests' AND COLUMN_NAME = 'admin_note'
);
SET @sql := IF(@has_verification_admin_note = 0, 'ALTER TABLE verification_requests ADD COLUMN admin_note TEXT NULL AFTER status, ADD COLUMN reviewed_by INT UNSIGNED NULL AFTER admin_note', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS user_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_user_id INT UNSIGNED NOT NULL,
    reported_user_id INT UNSIGNED NOT NULL,
    reason VARCHAR(120) NOT NULL,
    details TEXT NULL,
    status ENUM('open', 'reviewing', 'resolved') NOT NULL DEFAULT 'open',
    admin_note TEXT NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_user_reports_reporter FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_reports_reported FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_reports_status (status),
    INDEX idx_user_reports_pair (reporter_user_id, reported_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS message_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_user_id INT UNSIGNED NOT NULL,
    reported_user_id INT UNSIGNED NOT NULL,
    message_id INT UNSIGNED NOT NULL,
    match_id INT UNSIGNED NOT NULL,
    reason VARCHAR(120) NOT NULL,
    details TEXT NULL,
    status ENUM('open', 'reviewing', 'resolved') NOT NULL DEFAULT 'open',
    admin_note TEXT NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_message_reports_reporter FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_message_reports_reported FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_message_reports_message FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
    CONSTRAINT fk_message_reports_match FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    INDEX idx_message_reports_status (status),
    INDEX idx_message_reports_message (message_id)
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

INSERT INTO user_blocks (blocker_user_id, blocked_user_id, status, removed_at, created_at)
SELECT blocker_user_id, blocked_user_id, status, removed_at, created_at FROM blocks
ON DUPLICATE KEY UPDATE status = VALUES(status), removed_at = VALUES(removed_at);

CREATE TABLE IF NOT EXISTS photo_moderation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    image_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(255) NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_photo_moderation_image FOREIGN KEY (image_id) REFERENCES profile_images(id) ON DELETE CASCADE,
    CONSTRAINT fk_photo_moderation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_photo_moderation_image (image_id),
    INDEX idx_photo_moderation_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO photo_moderation (image_id, user_id, status, created_at, updated_at)
SELECT id, user_id, moderation_status, created_at, NOW() FROM profile_images
ON DUPLICATE KEY UPDATE status = VALUES(status), updated_at = NOW();

CREATE TABLE IF NOT EXISTS admin_moderation_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_user_id INT UNSIGNED NOT NULL,
    target_user_id INT UNSIGNED NULL,
    action VARCHAR(120) NOT NULL,
    entity_type VARCHAR(80) NULL,
    entity_id INT UNSIGNED NULL,
    note TEXT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_admin_logs_admin FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_admin_logs_target FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_admin_logs_action (action),
    INDEX idx_admin_logs_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_warnings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    admin_user_id INT UNSIGNED NOT NULL,
    reason VARCHAR(120) NOT NULL,
    note TEXT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_user_warnings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_warnings_admin FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_warnings_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
