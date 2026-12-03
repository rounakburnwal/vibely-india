USE vibely;

ALTER TABLE subscription_plans
    MODIFY billing_interval ENUM('weekly', 'monthly') NOT NULL DEFAULT 'monthly',
    MODIFY duration_days SMALLINT UNSIGNED NOT NULL DEFAULT 30;

UPDATE subscription_plans SET is_active = 0, updated_at = NOW()
WHERE slug IN ('plus', 'elite');

INSERT INTO subscription_plans (slug, name, price_inr, currency, billing_interval, duration_days, weekly_like_limit, features_json, is_active, created_at, updated_at)
VALUES
('premium_1m', 'Vibely Premium - 1 Month', 999, 'INR', 'monthly', 30, NULL, JSON_ARRAY('See who liked you', 'More daily likes', 'Advanced filters', 'Priority profile visibility', 'Premium badge'), 1, NOW(), NOW()),
('premium_3m', 'Vibely Premium - 3 Months', 2499, 'INR', 'monthly', 90, NULL, JSON_ARRAY('Everything in monthly', 'Profile boost', 'Higher visibility', 'Advanced filters', 'Premium badge'), 1, NOW(), NOW()),
('premium_6m', 'Vibely Premium - 6 Months', 4499, 'INR', 'monthly', 180, NULL, JSON_ARRAY('Best value access', 'Profile boost', 'Highest visibility', 'Advanced filters', 'Premium badge'), 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    price_inr = VALUES(price_inr),
    currency = VALUES(currency),
    billing_interval = VALUES(billing_interval),
    duration_days = VALUES(duration_days),
    weekly_like_limit = VALUES(weekly_like_limit),
    features_json = VALUES(features_json),
    is_active = VALUES(is_active),
    updated_at = NOW();

INSERT INTO app_settings (setting_key, setting_value, value_type, label, updated_at)
VALUES
('plus_price_inr', '999', 'int', 'Premium one month price', NOW()),
('elite_price_inr', '4499', 'int', 'Premium six month price', NOW())
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), value_type = VALUES(value_type), label = VALUES(label), updated_at = NOW();
