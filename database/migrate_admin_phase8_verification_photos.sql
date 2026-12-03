ALTER TABLE profile_images
    MODIFY moderation_status ENUM('pending','approved','rejected','needs_review') NOT NULL DEFAULT 'pending';

SET @has_photo_review_status := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'profile_images'
      AND COLUMN_NAME = 'review_status'
);
SET @sql := IF(
    @has_photo_review_status = 0,
    'ALTER TABLE profile_images ADD COLUMN review_status ENUM(''pending'',''approved'',''rejected'',''needs_review'') NOT NULL DEFAULT ''pending'' AFTER moderation_status',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE profile_images SET review_status = moderation_status WHERE review_status = 'pending' AND moderation_status <> 'pending';

SET @has_photo_rejection_reason := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'profile_images'
      AND COLUMN_NAME = 'rejection_reason'
);
SET @sql := IF(
    @has_photo_rejection_reason = 0,
    'ALTER TABLE profile_images ADD COLUMN rejection_reason TEXT NULL AFTER moderation_note',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_photo_review_index := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'profile_images'
      AND INDEX_NAME = 'idx_profile_images_review_status'
);
SET @sql := IF(
    @has_photo_review_index = 0,
    'ALTER TABLE profile_images ADD INDEX idx_profile_images_review_status (review_status, created_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE verification_requests
    MODIFY status ENUM('pending','approved','rejected','needs_review') NOT NULL DEFAULT 'pending';

SET @has_verification_status_index := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'verification_requests'
      AND INDEX_NAME = 'idx_verification_user_status'
);
SET @sql := IF(
    @has_verification_status_index = 0,
    'ALTER TABLE verification_requests ADD INDEX idx_verification_user_status (user_id, status, created_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
