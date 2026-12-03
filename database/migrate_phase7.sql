USE vibely;

SET @has_upload_hash := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'profile_images' AND COLUMN_NAME = 'upload_hash'
);
SET @sql := IF(@has_upload_hash = 0, 'ALTER TABLE profile_images ADD COLUMN upload_hash CHAR(64) NULL AFTER path, ADD COLUMN thumbnail_path VARCHAR(255) NULL AFTER upload_hash, ADD INDEX idx_profile_images_hash (user_id, upload_hash)', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
