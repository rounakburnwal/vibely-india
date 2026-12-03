SET @has_waveform_samples := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'messages'
      AND COLUMN_NAME = 'waveform_samples_json'
);

SET @sql := IF(
    @has_waveform_samples = 0,
    'ALTER TABLE messages ADD COLUMN waveform_samples_json TEXT NULL AFTER media_duration_seconds',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
