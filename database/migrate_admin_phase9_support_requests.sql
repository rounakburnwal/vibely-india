CREATE TABLE IF NOT EXISTS support_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    request_type ENUM('general_support','change_name','change_city','change_dating_intention','account_delete','suspension_appeal','payment_issue','safety_report_issue') NOT NULL DEFAULT 'general_support',
    subject VARCHAR(190) NOT NULL,
    message TEXT NULL,
    current_value VARCHAR(255) NULL,
    requested_value VARCHAR(255) NULL,
    status ENUM('new','open','waiting_user','resolved','rejected','escalated') NOT NULL DEFAULT 'new',
    priority ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
    admin_note TEXT NULL,
    assigned_admin_id INT UNSIGNED NULL,
    resolved_by INT UNSIGNED NULL,
    resolved_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_support_requests_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_support_requests_user (user_id, created_at),
    INDEX idx_support_requests_status (status, priority, created_at),
    INDEX idx_support_requests_type (request_type, status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_request_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id BIGINT UNSIGNED NOT NULL,
    admin_user_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    note TEXT NULL,
    old_status VARCHAR(40) NULL,
    new_status VARCHAR(40) NULL,
    ip_address VARCHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_support_request_logs_request FOREIGN KEY (request_id) REFERENCES support_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_support_request_logs_admin FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_support_request_logs_request (request_id, created_at),
    INDEX idx_support_request_logs_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
