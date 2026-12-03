-- Vibely Chat Reply Support
-- Adds optional quoted-message references for chat messages.
-- Shared-hosting safe: runs against the currently selected database.

SET @has_reply_to_message_id := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
      AND COLUMN_NAME = 'reply_to_message_id'
);

SET @sql := IF(
    @has_reply_to_message_id = 0,
    'ALTER TABLE messages ADD COLUMN reply_to_message_id INT UNSIGNED NULL AFTER body',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_reply_index := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
      AND INDEX_NAME = 'idx_messages_reply_to_message_id'
);

SET @sql := IF(
    @has_reply_index = 0,
    'ALTER TABLE messages ADD INDEX idx_messages_reply_to_message_id (reply_to_message_id)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
