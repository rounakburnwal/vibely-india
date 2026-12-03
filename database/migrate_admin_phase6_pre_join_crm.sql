SET @has_lead_status := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pre_join_leads'
      AND COLUMN_NAME = 'lead_status'
);
SET @sql := IF(
    @has_lead_status = 0,
    'ALTER TABLE pre_join_leads ADD COLUMN lead_status ENUM(''new'',''contacted'',''interested'',''not_interested'') NOT NULL DEFAULT ''new'' AFTER source',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_admin_note := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pre_join_leads'
      AND COLUMN_NAME = 'admin_note'
);
SET @sql := IF(
    @has_admin_note = 0,
    'ALTER TABLE pre_join_leads ADD COLUMN admin_note TEXT NULL AFTER lead_status',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_contacted_at := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pre_join_leads'
      AND COLUMN_NAME = 'contacted_at'
);
SET @sql := IF(
    @has_contacted_at = 0,
    'ALTER TABLE pre_join_leads ADD COLUMN contacted_at DATETIME NULL AFTER admin_note',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_status_index := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pre_join_leads'
      AND INDEX_NAME = 'idx_pre_join_status'
);
SET @sql := IF(
    @has_status_index = 0,
    'ALTER TABLE pre_join_leads ADD INDEX idx_pre_join_status (lead_status, created_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
