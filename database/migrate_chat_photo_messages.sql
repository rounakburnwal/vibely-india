-- Vibely Chat Photo Messages
-- Adds media fields to messages for secure image messages.
-- Shared-hosting safe: runs against the currently selected database.

SET @has_message_type := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
      AND COLUMN_NAME = 'message_type'
);

SET @sql := IF(
    @has_message_type = 0,
    'ALTER TABLE messages ADD COLUMN message_type ENUM(''text'', ''image'') NOT NULL DEFAULT ''text'' AFTER sender_user_id',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_media_path := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
      AND COLUMN_NAME = 'media_path'
);

SET @sql := IF(
    @has_media_path = 0,
    'ALTER TABLE messages ADD COLUMN media_path VARCHAR(255) NULL AFTER body, ADD COLUMN media_mime VARCHAR(80) NULL AFTER media_path, ADD COLUMN media_width INT UNSIGNED NULL AFTER media_mime, ADD COLUMN media_height INT UNSIGNED NULL AFTER media_width, ADD COLUMN media_size INT UNSIGNED NULL AFTER media_height',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_message_type_index := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
      AND INDEX_NAME = 'idx_messages_type'
);

SET @sql := IF(
    @has_message_type_index = 0,
    'ALTER TABLE messages ADD INDEX idx_messages_type (match_id, message_type, created_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
