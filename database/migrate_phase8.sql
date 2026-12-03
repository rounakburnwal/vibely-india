USE vibely;

ALTER TABLE payments ADD COLUMN IF NOT EXISTS gateway ENUM('payu') NOT NULL DEFAULT 'payu' AFTER plan_id;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS txnid VARCHAR(120) NULL UNIQUE AFTER gateway;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS payu_mihpayid VARCHAR(120) NULL AFTER txnid;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS amount INT UNSIGNED NULL AFTER payu_mihpayid;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS raw_status VARCHAR(120) NULL AFTER status;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS payment_mode VARCHAR(80) NULL AFTER raw_status;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS bank_ref_num VARCHAR(120) NULL AFTER payment_mode;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS hash_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER bank_ref_num;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS request_payload_json JSON NULL AFTER hash_verified;
ALTER TABLE payments ADD COLUMN IF NOT EXISTS response_payload_json JSON NULL AFTER request_payload_json;

SET @legacy_amount_col := CONCAT('amount', '_inr');
SET @legacy_paid_col := CONCAT('paid', '_at');

SET @has_amount_old := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = @legacy_amount_col
);
SET @sql := IF(@has_amount_old > 0, CONCAT('UPDATE payments SET amount = ', @legacy_amount_col, ' WHERE amount IS NULL'), 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE payments SET txnid = CONCAT('payu_legacy_', id) WHERE txnid IS NULL OR txnid = '';
UPDATE payments SET gateway = 'payu';
ALTER TABLE payments MODIFY status VARCHAR(40) NOT NULL DEFAULT 'pending';
UPDATE payments SET status = CASE status WHEN 'paid' THEN 'success' WHEN 'created' THEN 'pending' ELSE status END;
UPDATE payments SET status = 'pending' WHERE status NOT IN ('pending', 'success', 'failed', 'cancelled', 'refunded');
ALTER TABLE payments MODIFY status ENUM('pending', 'success', 'failed', 'cancelled', 'refunded') NOT NULL DEFAULT 'pending';
ALTER TABLE payments MODIFY txnid VARCHAR(120) NOT NULL;
ALTER TABLE payments MODIFY amount INT UNSIGNED NOT NULL;

SET @legacy_order_col := CONCAT('raz', 'orpay_', 'order', '_id');
SET @legacy_payment_col := CONCAT('raz', 'orpay_', 'payment', '_id');
SET @legacy_signature_col := CONCAT('raz', 'orpay_', 'signature');

SET @has_legacy_order := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = @legacy_order_col
);
SET @sql := IF(@has_legacy_order > 0, CONCAT('ALTER TABLE payments DROP COLUMN ', @legacy_order_col), 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_legacy_payment := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = @legacy_payment_col
);
SET @sql := IF(@has_legacy_payment > 0, CONCAT('ALTER TABLE payments DROP COLUMN ', @legacy_payment_col), 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_legacy_signature := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = @legacy_signature_col
);
SET @sql := IF(@has_legacy_signature > 0, CONCAT('ALTER TABLE payments DROP COLUMN ', @legacy_signature_col), 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(@has_amount_old > 0, CONCAT('ALTER TABLE payments DROP COLUMN ', @legacy_amount_col), 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE payments DROP COLUMN IF EXISTS failure_reason;
SET @has_paid_old := (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = @legacy_paid_col
);
SET @sql := IF(@has_paid_old > 0, CONCAT('ALTER TABLE payments DROP COLUMN ', @legacy_paid_col), 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
DROP TABLE IF EXISTS subscriptions;

CREATE TABLE IF NOT EXISTS payment_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id INT UNSIGNED NULL,
    event_type VARCHAR(120) NOT NULL,
    direction ENUM('request', 'callback', 'webhook', 'internal') NOT NULL DEFAULT 'internal',
    status VARCHAR(80) NOT NULL,
    payload_json JSON NULL,
    ip_address VARCHAR(64) NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_payment_logs_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
    INDEX idx_payment_logs_payment (payment_id, created_at),
    INDEX idx_payment_logs_event (event_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_webhook_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    gateway ENUM('payu') NOT NULL DEFAULT 'payu',
    payment_id INT UNSIGNED NULL,
    event_type VARCHAR(120) NOT NULL,
    provider_event_id VARCHAR(160) NULL,
    payload_json JSON NULL,
    status ENUM('received', 'processed', 'ignored', 'failed') NOT NULL DEFAULT 'received',
    ip_address VARCHAR(64) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_payment_webhook_logs_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
    INDEX idx_payment_webhook_logs_payment (payment_id, created_at),
    INDEX idx_payment_webhook_logs_event (gateway, event_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE notifications MODIFY type ENUM('new_match', 'new_message', 'profile_liked', 'verification_approved', 'premium_activated', 'premium_expiring', 'boost_ending', 'report_action_update') NOT NULL;
ALTER TABLE user_notification_preferences ADD COLUMN IF NOT EXISTS premium_activated TINYINT(1) NOT NULL DEFAULT 1 AFTER verification_approved;
ALTER TABLE user_notification_preferences ADD COLUMN IF NOT EXISTS report_action_update TINYINT(1) NOT NULL DEFAULT 1 AFTER premium_expiring;

CREATE TABLE IF NOT EXISTS user_device_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    device_token VARCHAR(512) NOT NULL,
    platform VARCHAR(40) NOT NULL DEFAULT 'android',
    device_id VARCHAR(120) NULL,
    status ENUM('active', 'revoked') NOT NULL DEFAULT 'active',
    last_seen_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_device_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_device_token (device_token),
    INDEX idx_device_tokens_user (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_delivery_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    notification_type VARCHAR(80) NOT NULL,
    title VARCHAR(160) NOT NULL,
    body VARCHAR(255) NOT NULL,
    payload_json JSON NULL,
    status ENUM('queued', 'processing', 'sent', 'failed', 'skipped') NOT NULL DEFAULT 'queued',
    provider_message_id VARCHAR(160) NULL,
    error_message VARCHAR(255) NULL,
    failure_reason VARCHAR(255) NULL,
    sent_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_notification_delivery_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notification_delivery_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS moderation_queue (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id INT UNSIGNED NULL,
    reason VARCHAR(160) NOT NULL,
    priority_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending',
    metadata_json JSON NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_moderation_queue_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_moderation_queue_admin FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_moderation_queue_status (status, priority_score, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS moderation_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(120) NOT NULL,
    entity_type VARCHAR(80) NULL,
    entity_id INT UNSIGNED NULL,
    metadata_json JSON NULL,
    ip_address VARCHAR(64) NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_moderation_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_moderation_logs_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS application_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    event_type VARCHAR(120) NOT NULL,
    severity ENUM('info', 'warning', 'error') NOT NULL DEFAULT 'info',
    payload_json JSON NULL,
    ip_address VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_application_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_application_logs_event (event_type, created_at),
    INDEX idx_application_logs_severity (severity, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO app_settings (setting_key, setting_value, value_type, label, updated_at)
VALUES ('moderation_banned_words', '["scamlink-placeholder","abuse-placeholder"]', 'json', 'Moderation watch words', NOW())
ON DUPLICATE KEY UPDATE label = VALUES(label), value_type = VALUES(value_type), updated_at = NOW();
