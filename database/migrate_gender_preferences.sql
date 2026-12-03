SET @has_interested_in := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'profiles'
      AND COLUMN_NAME = 'interested_in'
);

SET @sql := IF(
    @has_interested_in = 0,
    'ALTER TABLE profiles ADD COLUMN interested_in ENUM(''male'', ''female'', ''everyone'') NOT NULL DEFAULT ''everyone'' AFTER gender',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE profiles
SET interested_in = CASE
    WHEN LOWER(TRIM(gender)) IN ('male', 'man') THEN 'female'
    WHEN LOWER(TRIM(gender)) IN ('female', 'woman') THEN 'male'
    ELSE 'everyone'
END
WHERE interested_in IS NULL
   OR interested_in = ''
   OR interested_in = 'everyone';
