-- Vibely Chat Upgrade Phase 3: voice note messages.
-- Run this against the selected Vibely database in phpMyAdmin/cPanel.

SET @message_type_has_audio := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
      AND COLUMN_NAME = 'message_type'
      AND COLUMN_TYPE LIKE '%audio%'
);

SET @sql := IF(
    @message_type_has_audio = 0,
    'ALTER TABLE messages MODIFY COLUMN message_type ENUM(''text'', ''image'', ''audio'') NOT NULL DEFAULT ''text''',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_media_duration := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
      AND COLUMN_NAME = 'media_duration_seconds'
);

SET @sql := IF(
    @has_media_duration = 0,
    'ALTER TABLE messages ADD COLUMN media_duration_seconds INT UNSIGNED NULL AFTER media_size',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
