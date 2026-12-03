CREATE DATABASE IF NOT EXISTS vibely CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vibely;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NULL UNIQUE,
    phone VARCHAR(32) NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('member', 'admin') NOT NULL DEFAULT 'member',
    account_status ENUM('active', 'pending_verification', 'suspended', 'deleted') NOT NULL DEFAULT 'active',
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    premium_plan ENUM('free', 'plus', 'elite') NOT NULL DEFAULT 'free',
    premium_until DATETIME NULL,
    free_likes_remaining INT NOT NULL DEFAULT 8,
    last_like_reset DATE NULL,
    last_active_at DATETIME NULL,
    admin_note TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    INDEX idx_users_role (role),
    INDEX idx_users_status (account_status),
    INDEX idx_users_premium (premium_plan, premium_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    device_name VARCHAR(160) NULL,
    ip_address VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    last_used_at DATETIME NULL,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_api_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_api_tokens_user (user_id, revoked_at, expires_at),
    INDEX idx_api_tokens_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pre_join_leads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    phone VARCHAR(32) NOT NULL,
    email VARCHAR(190) NULL,
    age TINYINT UNSIGNED NOT NULL,
    location VARCHAR(120) NOT NULL,
    hear_about ENUM('Reels', 'Ads', 'Friends', 'Others') NOT NULL,
    source VARCHAR(80) NOT NULL DEFAULT 'website',
    lead_status ENUM('new','contacted','interested','not_interested') NOT NULL DEFAULT 'new',
    admin_note TEXT NULL,
    contacted_at DATETIME NULL,
    ip_address VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pre_join_phone (phone),
    UNIQUE KEY uq_pre_join_email (email),
    INDEX idx_pre_join_created_at (created_at),
    INDEX idx_pre_join_source (source),
    INDEX idx_pre_join_status (lead_status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pre_join_share_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    pre_join_lead_id BIGINT UNSIGNED NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    share_url VARCHAR(255) NOT NULL DEFAULT '',
    share_text TEXT NOT NULL,
    ip_address VARCHAR(64) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pre_join_lead_id (pre_join_lead_id),
    INDEX idx_phone (phone),
    INDEX idx_email (email),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS oauth_identities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    provider VARCHAR(40) NOT NULL,
    provider_user_id VARCHAR(190) NOT NULL,
    email VARCHAR(190) NULL,
    name VARCHAR(190) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_oauth_identities_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_oauth_provider_user (provider, provider_user_id),
    INDEX idx_oauth_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    date_of_birth DATE NULL,
    age TINYINT UNSIGNED NOT NULL,
    gender VARCHAR(80) NOT NULL,
    interested_in ENUM('male', 'female', 'everyone') NOT NULL DEFAULT 'everyone',
    city VARCHAR(120) NOT NULL,
    bio TEXT NULL,
    distance_km SMALLINT UNSIGNED NOT NULL DEFAULT 25,
    interests_json JSON NULL,
    dating_intention VARCHAR(120) NOT NULL,
    is_complete TINYINT(1) NOT NULL DEFAULT 0,
    is_visible TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_profiles_city (city),
    INDEX idx_profiles_complete (is_complete, age)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    path VARCHAR(255) NOT NULL,
    upload_hash CHAR(64) NULL,
    thumbnail_path VARCHAR(255) NULL,
    original_name VARCHAR(190) NULL,
    mime_type VARCHAR(80) NULL,
    width SMALLINT UNSIGNED NULL,
    height SMALLINT UNSIGNED NULL,
    file_size INT UNSIGNED NULL,
    moderation_status ENUM('pending', 'approved', 'rejected', 'needs_review') NOT NULL DEFAULT 'pending',
    review_status ENUM('pending', 'approved', 'rejected', 'needs_review') NOT NULL DEFAULT 'pending',
    moderation_note VARCHAR(255) NULL,
    rejection_reason TEXT NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_profile_images_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_profile_images_user (user_id, is_primary, sort_order),
    INDEX idx_profile_images_hash (user_id, upload_hash),
    INDEX idx_profile_images_review_status (review_status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS prompt_answers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    prompt VARCHAR(190) NOT NULL,
    answer TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_prompt_answers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_prompt_answers_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS likes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INT UNSIGNED NOT NULL,
    target_user_id INT UNSIGNED NOT NULL,
    action ENUM('like', 'pass', 'super_like') NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_likes_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_likes_target FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_like_action (actor_user_id, target_user_id),
    INDEX idx_likes_target (target_user_id, action),
    INDEX idx_likes_actor_action_created (actor_user_id, action, created_at),
    INDEX idx_likes_target_action_created (target_user_id, action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS matches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_one_id INT UNSIGNED NOT NULL,
    user_two_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_matches_one FOREIGN KEY (user_one_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_matches_two FOREIGN KEY (user_two_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_match_pair (user_one_id, user_two_id),
    INDEX idx_matches_user_one_created (user_one_id, created_at),
    INDEX idx_matches_user_two_created (user_two_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    match_id INT UNSIGNED NOT NULL,
    sender_user_id INT UNSIGNED NOT NULL,
    message_type ENUM('text', 'image', 'audio') NOT NULL DEFAULT 'text',
    body TEXT NOT NULL,
    media_path VARCHAR(255) NULL,
    media_mime VARCHAR(80) NULL,
    media_width INT UNSIGNED NULL,
    media_height INT UNSIGNED NULL,
    media_size INT UNSIGNED NULL,
    media_duration_seconds INT UNSIGNED NULL,
    waveform_samples_json TEXT NULL,
    reply_to_message_id INT UNSIGNED NULL,
    client_message_id VARCHAR(120) NULL,
    delivery_status ENUM('sent', 'delivered', 'seen') NOT NULL DEFAULT 'delivered',
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_messages_match FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_messages_match (match_id, created_at),
    INDEX idx_messages_type (match_id, message_type, created_at),
    INDEX idx_messages_reply_to_message_id (reply_to_message_id),
    UNIQUE KEY uniq_messages_client_message (sender_user_id, client_message_id),
    INDEX idx_messages_read (match_id, sender_user_id, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS message_reactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    message_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    reaction VARCHAR(16) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_message_reactions_message FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
    CONSTRAINT fk_message_reactions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_message_reactions_user (message_id, user_id),
    INDEX idx_message_reactions_message (message_id),
    INDEX idx_message_reactions_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    actor_user_id INT UNSIGNED NULL,
    type ENUM('new_match', 'new_message', 'profile_liked', 'verification_approved', 'premium_activated', 'premium_expiring', 'boost_ending', 'report_action_update') NOT NULL,
    title VARCHAR(160) NOT NULL,
    body VARCHAR(255) NOT NULL,
    link_route VARCHAR(80) NULL,
    link_params_json JSON NULL,
    status ENUM('unread', 'read') NOT NULL DEFAULT 'unread',
    push_status ENUM('pending', 'queued', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    firebase_payload_json JSON NULL,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_notifications_user_status (user_id, status, created_at),
    INDEX idx_notifications_type (type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_notification_preferences (
    user_id INT UNSIGNED PRIMARY KEY,
    new_match TINYINT(1) NOT NULL DEFAULT 1,
    new_message TINYINT(1) NOT NULL DEFAULT 1,
    profile_liked TINYINT(1) NOT NULL DEFAULT 1,
    verification_approved TINYINT(1) NOT NULL DEFAULT 1,
    premium_expiring TINYINT(1) NOT NULL DEFAULT 1,
    premium_activated TINYINT(1) NOT NULL DEFAULT 1,
    report_action_update TINYINT(1) NOT NULL DEFAULT 1,
    boost_ending TINYINT(1) NOT NULL DEFAULT 1,
    push_enabled TINYINT(1) NOT NULL DEFAULT 0,
    firebase_token VARCHAR(255) NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_notification_prefs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_device_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    device_token VARCHAR(512) NOT NULL,
    platform VARCHAR(40) NOT NULL DEFAULT 'android',
    device_id VARCHAR(120) NULL,
    app_version VARCHAR(40) NULL,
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

CREATE TABLE IF NOT EXISTS analytics_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    event_name VARCHAR(120) NOT NULL,
    metadata_json JSON NULL,
    route VARCHAR(80) NULL,
    ip_address VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_analytics_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_analytics_event (event_name, created_at),
    INDEX idx_analytics_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_user_id INT UNSIGNED NOT NULL,
    reported_user_id INT UNSIGNED NOT NULL,
    reason VARCHAR(120) NOT NULL,
    details TEXT NULL,
    admin_note TEXT NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    status ENUM('pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reports_reported FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_reports_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blocks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    blocker_user_id INT UNSIGNED NOT NULL,
    blocked_user_id INT UNSIGNED NOT NULL,
    status ENUM('active', 'removed') NOT NULL DEFAULT 'active',
    removed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_blocks_blocker FOREIGN KEY (blocker_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_blocks_blocked FOREIGN KEY (blocked_user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_block (blocker_user_id, blocked_user_id),
    INDEX idx_blocks_active (blocker_user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS verification_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    selfie_path VARCHAR(255) NULL,
    status ENUM('pending', 'approved', 'rejected', 'needs_review') NOT NULL DEFAULT 'pending',
    admin_note TEXT NULL,
    reviewed_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    reviewed_at DATETIME NULL,
    CONSTRAINT fk_verification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_verification_status (status),
    INDEX idx_verification_user_status (user_id, status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_user_id INT UNSIGNED NOT NULL,
    reported_user_id INT UNSIGNED NOT NULL,
    reason VARCHAR(120) NOT NULL,
    details TEXT NULL,
    status ENUM('pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending',
    admin_note TEXT NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_user_reports_reporter FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_reports_reported FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_reports_status (status),
    INDEX idx_user_reports_pair (reporter_user_id, reported_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS message_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_user_id INT UNSIGNED NOT NULL,
    reported_user_id INT UNSIGNED NOT NULL,
    message_id INT UNSIGNED NOT NULL,
    match_id INT UNSIGNED NOT NULL,
    reason VARCHAR(120) NOT NULL,
    details TEXT NULL,
    status ENUM('pending', 'reviewing', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending',
    admin_note TEXT NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_message_reports_reporter FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_message_reports_reported FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_message_reports_message FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
    CONSTRAINT fk_message_reports_match FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
    INDEX idx_message_reports_status (status),
    INDEX idx_message_reports_message (message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_blocks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    blocker_user_id INT UNSIGNED NOT NULL,
    blocked_user_id INT UNSIGNED NOT NULL,
    status ENUM('active', 'removed') NOT NULL DEFAULT 'active',
    removed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_user_blocks_blocker FOREIGN KEY (blocker_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_blocks_blocked FOREIGN KEY (blocked_user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_user_block (blocker_user_id, blocked_user_id),
    INDEX idx_user_blocks_active (blocker_user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS photo_moderation (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    image_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(255) NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_photo_moderation_image FOREIGN KEY (image_id) REFERENCES profile_images(id) ON DELETE CASCADE,
    CONSTRAINT fk_photo_moderation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_photo_moderation_image (image_id),
    INDEX idx_photo_moderation_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_moderation_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_user_id INT UNSIGNED NOT NULL,
    target_user_id INT UNSIGNED NULL,
    action VARCHAR(120) NOT NULL,
    entity_type VARCHAR(80) NULL,
    entity_id INT UNSIGNED NULL,
    note TEXT NULL,
    ip_address VARCHAR(64) NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_admin_logs_admin FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_admin_logs_target FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_admin_logs_action (action),
    INDEX idx_admin_logs_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_warnings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    admin_user_id INT UNSIGNED NOT NULL,
    reason VARCHAR(120) NOT NULL,
    note TEXT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_user_warnings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_warnings_admin FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_warnings_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(120) PRIMARY KEY,
    setting_value TEXT NOT NULL,
    value_type ENUM('string', 'int', 'bool', 'json') NOT NULL DEFAULT 'string',
    label VARCHAR(160) NOT NULL,
    updated_by INT UNSIGNED NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_app_settings_type (value_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    action_type VARCHAR(120) NOT NULL,
    target_type VARCHAR(80) NULL,
    target_id INT UNSIGNED NULL,
    notes TEXT NULL,
    ip_address VARCHAR(64) NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_admin_activity_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_activity_action (action_type),
    INDEX idx_admin_activity_target (target_type, target_id),
    INDEX idx_admin_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscription_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    price_inr INT UNSIGNED NOT NULL,
    currency VARCHAR(8) NOT NULL DEFAULT 'INR',
    billing_interval ENUM('weekly', 'monthly') NOT NULL DEFAULT 'monthly',
    duration_days SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    weekly_like_limit INT UNSIGNED NULL,
    features_json JSON NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    INDEX idx_subscription_plans_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    gateway ENUM('payu') NOT NULL DEFAULT 'payu',
    txnid VARCHAR(120) NOT NULL UNIQUE,
    payu_mihpayid VARCHAR(120) NULL,
    amount INT UNSIGNED NOT NULL,
    currency VARCHAR(8) NOT NULL DEFAULT 'INR',
    status ENUM('pending', 'success', 'failed', 'cancelled', 'refunded') NOT NULL DEFAULT 'pending',
    raw_status VARCHAR(120) NULL,
    payment_mode VARCHAR(80) NULL,
    bank_ref_num VARCHAR(120) NULL,
    hash_verified TINYINT(1) NOT NULL DEFAULT 0,
    request_payload_json JSON NULL,
    response_payload_json JSON NULL,
    admin_note TEXT NULL,
    manual_review_at DATETIME NULL,
    manual_review_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_payments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_plan FOREIGN KEY (plan_id) REFERENCES subscription_plans(id),
    INDEX idx_payments_user (user_id, status),
    INDEX idx_payments_status (gateway, status, created_at),
    INDEX idx_payments_gateway_txnid (gateway, txnid),
    INDEX idx_payments_mihpayid (payu_mihpayid),
    INDEX idx_payments_manual_review (manual_review_at, manual_review_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS user_subscriptions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    payment_id INT UNSIGNED NOT NULL UNIQUE,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('active', 'expired', 'cancelled', 'inactive') NOT NULL DEFAULT 'active',
    auto_renew TINYINT(1) NOT NULL DEFAULT 0,
    weekly_like_limit INT UNSIGNED NULL,
    boost_uses_remaining INT UNSIGNED NOT NULL DEFAULT 0,
    admin_note TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_user_subscriptions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES subscription_plans(id),
    CONSTRAINT fk_user_subscriptions_payment FOREIGN KEY (payment_id) REFERENCES payments(id),
    INDEX idx_user_subscriptions_user (user_id, status, end_date),
    INDEX idx_user_subscriptions_status (status, end_date),
    INDEX idx_user_subscriptions_status_expiry_user (status, end_date, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS premium_feature_usage (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    subscription_id INT UNSIGNED NULL,
    feature VARCHAR(80) NOT NULL,
    usage_count INT UNSIGNED NOT NULL DEFAULT 0,
    limit_count INT UNSIGNED NULL,
    period_start DATETIME NOT NULL,
    period_end DATETIME NOT NULL,
    status ENUM('active', 'expired', 'cancelled') NOT NULL DEFAULT 'active',
    metadata_json JSON NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_feature_usage_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_feature_usage_subscription FOREIGN KEY (subscription_id) REFERENCES user_subscriptions(id) ON DELETE SET NULL,
    INDEX idx_feature_usage_user (user_id, feature, period_start, period_end),
    INDEX idx_feature_usage_status (feature, status, period_end),
    INDEX idx_feature_usage_user_feature_status_window (user_id, feature, status, period_start, period_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_boosts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    subscription_id INT UNSIGNED NULL,
    granted_for_week_start DATE NOT NULL,
    status ENUM('available', 'active', 'used', 'expired', 'cancelled') NOT NULL DEFAULT 'available',
    activated_at DATETIME NULL,
    expires_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT fk_profile_boosts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_profile_boosts_subscription FOREIGN KEY (subscription_id) REFERENCES user_subscriptions(id) ON DELETE SET NULL,
    INDEX idx_profile_boosts_user_status (user_id, status, expires_at),
    INDEX idx_profile_boosts_week (user_id, granted_for_week_start),
    INDEX idx_profile_boosts_subscription_status (subscription_id, status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boost_usage_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    boost_id INT UNSIGNED NULL,
    action VARCHAR(40) NOT NULL,
    status VARCHAR(40) NOT NULL,
    metadata_json JSON NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_boost_history_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_boost_history_boost FOREIGN KEY (boost_id) REFERENCES profile_boosts(id) ON DELETE SET NULL,
    INDEX idx_boost_history_user (user_id, created_at),
    INDEX idx_boost_history_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS referral_codes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    code VARCHAR(32) NOT NULL,
    status ENUM('active', 'revoked') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_referral_codes_user (user_id),
    UNIQUE KEY uq_referral_codes_code (code),
    INDEX idx_referral_codes_status (status),
    CONSTRAINT fk_referral_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS referrals (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    referral_code_id BIGINT UNSIGNED NULL,
    referrer_user_id INT UNSIGNED NOT NULL,
    referred_user_id INT UNSIGNED NOT NULL,
    code_used VARCHAR(32) NOT NULL,
    status ENUM('pending', 'verified', 'rejected', 'rewarded') NOT NULL DEFAULT 'pending',
    reward_amount_inr INT UNSIGNED NOT NULL DEFAULT 20,
    verified_at DATETIME NULL,
    reward_unlocked_at DATETIME NULL,
    rejected_reason VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_referrals_referred_user (referred_user_id),
    INDEX idx_referrals_referrer_status (referrer_user_id, status, created_at),
    INDEX idx_referrals_referred_status (referred_user_id, status),
    CONSTRAINT fk_referrals_code FOREIGN KEY (referral_code_id) REFERENCES referral_codes(id) ON DELETE SET NULL,
    CONSTRAINT fk_referrals_referrer FOREIGN KEY (referrer_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_referrals_referred FOREIGN KEY (referred_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_credits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    source_type VARCHAR(40) NOT NULL,
    source_id BIGINT UNSIGNED NULL,
    amount_inr INT UNSIGNED NOT NULL,
    status ENUM('pending', 'available', 'rejected', 'redeemed', 'expired') NOT NULL DEFAULT 'pending',
    unlocks_at DATETIME NULL,
    available_at DATETIME NULL,
    expires_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_credits_source (user_id, source_type, source_id),
    INDEX idx_user_credits_user_status (user_id, status, created_at),
    CONSTRAINT fk_user_credits_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    display_name VARCHAR(120) NOT NULL,
    admin_role ENUM('owner', 'moderator', 'support') NOT NULL DEFAULT 'moderator',
    permissions_json JSON NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    otp_secret VARCHAR(64) NULL,
    otp_enabled TINYINT(1) NOT NULL DEFAULT 0,
    otp_last_used_step BIGINT NULL,
    otp_confirmed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_admin_users_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_users_active (is_active),
    INDEX idx_admin_users_role (admin_role),
    INDEX idx_admin_users_otp_enabled (otp_enabled)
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
VALUES
('free_daily_like_limit', '8', 'int', 'Free daily like limit', NOW()),
('plus_weekly_like_limit', '50', 'int', 'Plus weekly extra likes', NOW()),
('elite_unlimited_likes', '1', 'bool', 'Elite unlimited likes', NOW()),
('boost_duration_minutes', '30', 'int', 'Boost duration minutes', NOW()),
('minimum_age', '18', 'int', 'Minimum age', NOW()),
('verification_required', '0', 'bool', 'Require verification before discovery', NOW()),
('maintenance_mode', '0', 'bool', 'Maintenance mode', NOW()),
('registration_open', '1', 'bool', 'Registration open', NOW()),
('support_email', '', 'string', 'Support email', NOW()),
('support_text', 'Need help? Contact our support team.', 'string', 'Support text', NOW()),
('pre_join_enabled', '1', 'bool', 'Pre-join enabled', NOW()),
('reports_enabled', '1', 'bool', 'Reports enabled', NOW()),
('blocks_enabled', '1', 'bool', 'Blocked users enabled', NOW()),
('referrals_enabled', '1', 'bool', 'Referrals enabled', NOW()),
('plus_price_inr', '999', 'int', 'Premium one month price', NOW()),
('elite_price_inr', '4499', 'int', 'Premium six month price', NOW()),
('allowed_cities', '["Mumbai","Pune","Delhi","Bengaluru","Hyderabad"]', 'json', 'Allowed cities', NOW()),
('moderation_banned_words', '["scamlink-placeholder","abuse-placeholder"]', 'json', 'Moderation watch words', NOW())
ON DUPLICATE KEY UPDATE label = VALUES(label), value_type = VALUES(value_type);

INSERT INTO subscription_plans (slug, name, price_inr, currency, billing_interval, duration_days, weekly_like_limit, features_json, is_active, created_at, updated_at)
VALUES
('plus', 'Vibely Plus', 99, 'INR', 'weekly', 7, 50, JSON_ARRAY('50 extra likes per week', 'See limited likes received', 'Basic filters', 'Verified-style profile highlight'), 0, NOW(), NOW()),
('elite', 'Vibely Elite', 199, 'INR', 'weekly', 7, NULL, JSON_ARRAY('Unlimited likes', 'See everyone who liked you', 'Profile boost', 'Advanced filters', 'Priority discovery', 'Premium badge'), 0, NOW(), NOW()),
('premium_1m', 'Vibely Premium - 1 Month', 999, 'INR', 'monthly', 30, NULL, JSON_ARRAY('See who liked you', 'More daily likes', 'Advanced filters', 'Priority profile visibility', 'Premium badge'), 0, NOW(), NOW()),
('premium_3m', 'Vibely Premium - 3 Months', 2499, 'INR', 'monthly', 90, NULL, JSON_ARRAY('Everything in monthly', 'Profile boost', 'Higher visibility', 'Advanced filters', 'Premium badge'), 0, NOW(), NOW()),
('premium_6m', 'Vibely Premium - 6 Months', 4499, 'INR', 'monthly', 180, NULL, JSON_ARRAY('Best value access', 'Profile boost', 'Highest visibility', 'Advanced filters', 'Premium badge'), 0, NOW(), NOW()),
('spark_weekly', 'Spark Weekly', 99, 'INR', 'weekly', 7, NULL, JSON_ARRAY('see_who_liked_me', 'unlimited_likes', 'advanced_filters', 'rewind'), 1, NOW(), NOW()),
('prime_monthly', 'Prime Monthly', 299, 'INR', 'monthly', 30, NULL, JSON_ARRAY('see_who_liked_me', 'unlimited_likes', 'advanced_filters', 'rewind', 'priority_profile_ranking', 'unlimited_chat', 'read_receipts', 'super_likes'), 1, NOW(), NOW()),
('aura_3months', 'Aura 3 Months', 699, 'INR', 'monthly', 90, NULL, JSON_ARRAY('see_who_liked_me', 'unlimited_likes', 'advanced_filters', 'rewind', 'priority_profile_ranking', 'unlimited_chat', 'read_receipts', 'super_likes', 'profile_boosts', 'priority_discover_placement', 'premium_badge', 'highest_visibility'), 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
name = VALUES(name),
price_inr = VALUES(price_inr),
weekly_like_limit = VALUES(weekly_like_limit),
features_json = VALUES(features_json),
is_active = VALUES(is_active),
updated_at = NOW();
