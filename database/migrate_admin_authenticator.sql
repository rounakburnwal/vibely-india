SET @has_otp_secret := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'admin_users'
      AND COLUMN_NAME = 'otp_secret'
);
SET @sql := IF(
    @has_otp_secret = 0,
    'ALTER TABLE admin_users ADD COLUMN otp_secret VARCHAR(64) NULL AFTER is_active',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_otp_enabled := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'admin_users'
      AND COLUMN_NAME = 'otp_enabled'
);
SET @sql := IF(
    @has_otp_enabled = 0,
    'ALTER TABLE admin_users ADD COLUMN otp_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER otp_secret, ADD INDEX idx_admin_users_otp_enabled (otp_enabled)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_otp_last_used_step := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'admin_users'
      AND COLUMN_NAME = 'otp_last_used_step'
);
SET @sql := IF(
    @has_otp_last_used_step = 0,
    'ALTER TABLE admin_users ADD COLUMN otp_last_used_step BIGINT NULL AFTER otp_enabled',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_otp_confirmed_at := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'admin_users'
      AND COLUMN_NAME = 'otp_confirmed_at'
);
SET @sql := IF(
    @has_otp_confirmed_at = 0,
    'ALTER TABLE admin_users ADD COLUMN otp_confirmed_at DATETIME NULL AFTER otp_last_used_step',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
