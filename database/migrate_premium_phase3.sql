-- Vibely Premium Phase 3: Prime features
-- Idempotent migration for shared hosting/phpMyAdmin.

SET @likes_action_type := (
    SELECT COLUMN_TYPE
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'likes'
      AND COLUMN_NAME = 'action'
    LIMIT 1
);

SET @sql := IF(
    @likes_action_type IS NOT NULL AND @likes_action_type NOT LIKE '%super_like%',
    'ALTER TABLE likes MODIFY action ENUM(''like'', ''pass'', ''super_like'') NOT NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
