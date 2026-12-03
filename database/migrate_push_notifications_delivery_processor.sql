ALTER TABLE notification_delivery_logs
    MODIFY status ENUM('queued', 'processing', 'sent', 'failed', 'skipped') NOT NULL DEFAULT 'queued';

SET @has_failure_reason := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification_delivery_logs'
      AND COLUMN_NAME = 'failure_reason'
);
SET @sql := IF(
    @has_failure_reason = 0,
    'ALTER TABLE notification_delivery_logs ADD COLUMN failure_reason VARCHAR(255) NULL AFTER error_message',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_sent_at := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification_delivery_logs'
      AND COLUMN_NAME = 'sent_at'
);
SET @sql := IF(
    @has_sent_at = 0,
    'ALTER TABLE notification_delivery_logs ADD COLUMN sent_at DATETIME NULL AFTER failure_reason',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_status_updated_idx := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification_delivery_logs'
      AND INDEX_NAME = 'idx_notification_delivery_status_updated'
);
SET @sql := IF(
    @has_status_updated_idx = 0,
    'CREATE INDEX idx_notification_delivery_status_updated ON notification_delivery_logs (status, updated_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
