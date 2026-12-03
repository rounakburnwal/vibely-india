INSERT INTO app_settings (setting_key, setting_value, value_type, label, updated_at)
VALUES
('registration_open', '1', 'bool', 'Registration open', NOW()),
('support_email', '', 'string', 'Support email', NOW()),
('support_text', 'Need help? Contact our support team.', 'string', 'Support text', NOW()),
('pre_join_enabled', '1', 'bool', 'Pre-join enabled', NOW()),
('reports_enabled', '1', 'bool', 'Reports enabled', NOW()),
('blocks_enabled', '1', 'bool', 'Blocked users enabled', NOW()),
('referrals_enabled', '1', 'bool', 'Referrals enabled', NOW())
ON DUPLICATE KEY UPDATE
    label = VALUES(label),
    value_type = VALUES(value_type);
