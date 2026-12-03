ALTER TABLE user_device_tokens
    ADD COLUMN IF NOT EXISTS app_version VARCHAR(40) NULL AFTER device_id;
