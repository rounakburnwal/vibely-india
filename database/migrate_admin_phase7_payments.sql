SET @has_payment_admin_note := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'payments'
      AND COLUMN_NAME = 'admin_note'
);
SET @sql := IF(
    @has_payment_admin_note = 0,
    'ALTER TABLE payments ADD COLUMN admin_note TEXT NULL AFTER response_payload_json',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_payment_manual_review_at := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'payments'
      AND COLUMN_NAME = 'manual_review_at'
);
SET @sql := IF(
    @has_payment_manual_review_at = 0,
    'ALTER TABLE payments ADD COLUMN manual_review_at DATETIME NULL AFTER admin_note',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_payment_manual_review_by := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'payments'
      AND COLUMN_NAME = 'manual_review_by'
);
SET @sql := IF(
    @has_payment_manual_review_by = 0,
    'ALTER TABLE payments ADD COLUMN manual_review_by INT UNSIGNED NULL AFTER manual_review_at',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_payment_review_index := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'payments'
      AND INDEX_NAME = 'idx_payments_manual_review'
);
SET @sql := IF(
    @has_payment_review_index = 0,
    'ALTER TABLE payments ADD INDEX idx_payments_manual_review (manual_review_at, manual_review_by)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_subscription_admin_note := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'user_subscriptions'
      AND COLUMN_NAME = 'admin_note'
);
SET @sql := IF(
    @has_subscription_admin_note = 0,
    'ALTER TABLE user_subscriptions ADD COLUMN admin_note TEXT NULL AFTER boost_uses_remaining',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
