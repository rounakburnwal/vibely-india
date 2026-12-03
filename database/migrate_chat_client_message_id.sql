SET @has_client_message_id := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
      AND COLUMN_NAME = 'client_message_id'
);
SET @sql := IF(
    @has_client_message_id = 0,
    'ALTER TABLE messages ADD COLUMN client_message_id VARCHAR(120) NULL AFTER reply_to_message_id',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_client_message_index := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
      AND INDEX_NAME = 'uniq_messages_client_message'
);
SET @sql := IF(
    @has_client_message_index = 0,
    'ALTER TABLE messages ADD UNIQUE INDEX uniq_messages_client_message (sender_user_id, client_message_id)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
