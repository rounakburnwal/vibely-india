<?php

function premium_plan_by_slug(string $slug): ?array
{
    ensure_current_premium_plans();
    return fetch_one('SELECT * FROM subscription_plans WHERE slug = ? AND is_active = 1 LIMIT 1', [$slug]);
}

function premium_plans(): array
{
    ensure_current_premium_plans();
    return fetch_all('SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY price_inr ASC');
}

function ensure_current_premium_plans(): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    execute_query(
        "INSERT INTO subscription_plans (slug, name, price_inr, currency, billing_interval, duration_days, weekly_like_limit, features_json, is_active, created_at, updated_at)
         VALUES
         ('spark_weekly', 'Spark Weekly', 99, 'INR', 'weekly', 7, NULL, JSON_ARRAY('see_who_liked_me', 'unlimited_likes', 'advanced_filters', 'rewind'), 1, NOW(), NOW()),
         ('prime_monthly', 'Prime Monthly', 299, 'INR', 'monthly', 30, NULL, JSON_ARRAY('see_who_liked_me', 'unlimited_likes', 'advanced_filters', 'rewind', 'priority_profile_ranking', 'unlimited_chat', 'read_receipts', 'super_likes'), 1, NOW(), NOW()),
         ('aura_3months', 'Aura 3 Months', 699, 'INR', 'monthly', 90, NULL, JSON_ARRAY('see_who_liked_me', 'unlimited_likes', 'advanced_filters', 'rewind', 'priority_profile_ranking', 'unlimited_chat', 'read_receipts', 'super_likes', 'profile_boosts', 'priority_discover_placement', 'premium_badge', 'highest_visibility'), 1, NOW(), NOW())
         ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            price_inr = VALUES(price_inr),
            currency = VALUES(currency),
            billing_interval = VALUES(billing_interval),
            duration_days = VALUES(duration_days),
            weekly_like_limit = VALUES(weekly_like_limit),
            features_json = VALUES(features_json),
            is_active = 1,
            updated_at = NOW()"
    );

    $ensured = true;
}

function get_active_subscription(int $userId): ?array
{
    return fetch_one(
        'SELECT user_subscriptions.*, subscription_plans.slug, subscription_plans.name, subscription_plans.weekly_like_limit, subscription_plans.features_json
         FROM user_subscriptions
         INNER JOIN subscription_plans ON subscription_plans.id = user_subscriptions.plan_id
         INNER JOIN users ON users.id = user_subscriptions.user_id
         WHERE user_subscriptions.user_id = ?
           AND user_subscriptions.status = "active"
           AND user_subscriptions.start_date <= NOW()
           AND user_subscriptions.end_date >= NOW()
           AND users.premium_plan <> "free"
         ORDER BY user_subscriptions.end_date DESC
         LIMIT 1',
        [$userId]
    );
}

function active_subscription_for_user(int $userId): ?array
{
    return get_active_subscription($userId);
}

function user_has_active_subscription(int $userId): bool
{
    return get_active_subscription($userId) !== null;
}

function user_plan_key(int $userId): string
{
    $subscription = get_active_subscription($userId);
    return (string) ($subscription['slug'] ?? 'free');
}

function premium_tier_for_user(int $userId): string
{
    $subscription = get_active_subscription($userId);
    return premium_entitlement_for_plan_slug((string) ($subscription['slug'] ?? 'free'));
}

function premium_entitlement_for_plan_slug(string $slug): string
{
    if ($slug === 'spark_weekly') {
        return 'plus';
    }

    if (in_array($slug, ['prime_monthly', 'aura_3months'], true)) {
        return 'elite';
    }

    if (in_array($slug, ['plus', 'elite'], true)) {
        return $slug;
    }

    if (str_starts_with($slug, 'premium_')) {
        return 'elite';
    }

    return 'free';
}

function premium_feature_catalog(): array
{
    $spark = ['see_who_liked_me', 'unlimited_likes', 'advanced_filters', 'rewind'];
    $prime = array_merge($spark, ['priority_profile_ranking', 'unlimited_chat', 'read_receipts', 'super_likes']);
    $aura = array_merge($prime, ['profile_boosts', 'priority_discover_placement', 'premium_badge', 'highest_visibility']);

    return [
        'free' => [],
        'spark_weekly' => $spark,
        'prime_monthly' => $prime,
        'aura_3months' => $aura,
        'plus' => $spark,
        'elite' => $aura,
        'premium_1m' => $aura,
        'premium_3m' => $aura,
        'premium_6m' => $aura,
    ];
}

function premium_features_for_plan_key(string $planKey): array
{
    $catalog = premium_feature_catalog();
    return $catalog[$planKey] ?? [];
}

function user_available_features(int $userId): array
{
    return premium_features_for_plan_key(user_plan_key($userId));
}

function user_has_feature(int $userId, string $featureKey): bool
{
    return in_array($featureKey, user_available_features($userId), true);
}

function premium_features(string $tier): array
{
    $plusLimit = app_setting_int('plus_weekly_like_limit') ?: 50;
    $legacyTier = premium_entitlement_for_plan_slug($tier);
    $featureFlags = array_fill_keys(premium_features_for_plan_key($tier), true);
    return array_merge(match ($legacyTier) {
        'plus' => [
            'likes_received_limit' => 3,
            'weekly_like_limit' => $plusLimit,
            'boost' => false,
            'basic_filters' => true,
            'advanced_filters' => false,
            'unlimited_likes' => false,
        ],
        'elite' => [
            'likes_received_limit' => null,
            'weekly_like_limit' => null,
            'boost' => true,
            'basic_filters' => true,
            'advanced_filters' => true,
            'unlimited_likes' => app_setting_bool('elite_unlimited_likes'),
        ],
        default => [
            'likes_received_limit' => 0,
            'weekly_like_limit' => 0,
            'boost' => false,
            'basic_filters' => false,
            'advanced_filters' => false,
            'unlimited_likes' => false,
        ],
    }, $featureFlags);
}

function premium_display_name(string $tier): string
{
    return match ($tier) {
        'spark_weekly' => 'Spark Weekly',
        'prime_monthly' => 'Prime Monthly',
        'aura_3months' => 'Aura 3 Months',
        'premium_1m' => 'Vibely Premium - 1 Month',
        'premium_3m' => 'Vibely Premium - 3 Months',
        'premium_6m' => 'Vibely Premium - 6 Months',
        'plus' => 'Vibely Plus',
        'elite' => 'Vibely Elite',
        default => 'Free',
    };
}

function create_payu_payment(int $userId, string $planSlug): array
{
    $plan = premium_plan_by_slug($planSlug);
    if (!$plan) {
        throw new RuntimeException('Choose a valid premium plan.');
    }
    payu_require_configured();

    execute_query(
        'UPDATE payments
         SET status = "cancelled", raw_status = "expired_checkout_replaced", updated_at = NOW()
         WHERE user_id = ? AND plan_id = ? AND gateway = "payu" AND status = "pending" AND created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)',
        [$userId, (int) $plan['id']]
    );

    $existing = fetch_one(
        'SELECT * FROM payments WHERE user_id = ? AND plan_id = ? AND status = "pending" AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE) ORDER BY id DESC LIMIT 1',
        [$userId, (int) $plan['id']]
    );

    if ($existing) {
        log_payment_event((int) $existing['id'], 'payu_transaction_reused', 'internal', ['plan' => $plan['slug']], 'pending');
        return ['payment' => $existing, 'plan' => $plan];
    }

    $txnid = generatePayuTxnId();
    execute_query(
        'INSERT INTO payments (user_id, plan_id, gateway, txnid, amount, currency, status, created_at, updated_at)
         VALUES (?, ?, "payu", ?, ?, "INR", "pending", NOW(), NOW())',
        [$userId, (int) $plan['id'], $txnid, (int) $plan['price_inr']]
    );
    $paymentId = last_insert_id();
    $payment = fetch_one('SELECT * FROM payments WHERE id = ?', [$paymentId]);
    $payload = createPayuPaymentPayload($payment, $plan, fetch_one('SELECT * FROM users WHERE id = ?', [$userId]));
    execute_query(
        'UPDATE payments SET request_payload_json = ?, updated_at = NOW() WHERE id = ?',
        [json_encode(redact_sensitive_payload($payload)), $paymentId]
    );
    log_payment_event($paymentId, 'payu_request_created', 'request', ['txnid' => $txnid, 'plan' => $plan['slug'], 'amount' => (int) $plan['price_inr']], 'pending');

    return [
        'payment' => fetch_one('SELECT * FROM payments WHERE id = ?', [$paymentId]),
        'plan' => $plan,
    ];
}

function payment_for_user(int $paymentId, int $userId): ?array
{
    return fetch_one(
        'SELECT payments.*, subscription_plans.slug, subscription_plans.name, subscription_plans.duration_days, subscription_plans.price_inr
         FROM payments
         INNER JOIN subscription_plans ON subscription_plans.id = payments.plan_id
         WHERE payments.id = ? AND payments.user_id = ?',
        [$paymentId, $userId]
    );
}

function native_payu_checkout_signature(array $payment): string
{
    payu_require_configured();
    $secret = (string) payu_config()['merchant_salt'];
    return hash_hmac(
        'sha256',
        implode('|', [
            (int) $payment['id'],
            (int) $payment['user_id'],
            (string) $payment['txnid'],
            (int) $payment['amount'],
            (string) $payment['status'],
        ]),
        $secret
    );
}

function native_payu_checkout_url(array $payment): string
{
    return absolute_app_url('payments/native/payu/checkout', [
        'id' => (int) $payment['id'],
        'sig' => native_payu_checkout_signature($payment),
    ]);
}

function absolute_app_url(string $route, array $params = []): string
{
    $path = app_url($route, $params);
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';

    return $scheme . '://' . $host . $path;
}

function latest_pending_payment_for_user(int $userId): ?array
{
    return fetch_one(
        'SELECT payments.*, subscription_plans.slug, subscription_plans.name, subscription_plans.duration_days, subscription_plans.price_inr
         FROM payments
         INNER JOIN subscription_plans ON subscription_plans.id = payments.plan_id
         WHERE payments.user_id = ? AND payments.gateway = "payu" AND payments.status = "pending"
         ORDER BY payments.created_at DESC
         LIMIT 1',
        [$userId]
    );
}

function payu_payload_for_payment(array $payment, array $user): array
{
    $plan = premium_plan_by_slug((string) $payment['slug']);
    if (!$plan) {
        throw new RuntimeException('Premium plan is no longer available.');
    }

    return createPayuPaymentPayload($payment, $plan, $user);
}

function finalize_payu_payment(array $payload, bool $successRoute): int
{
    payu_require_configured();
    $txnid = trim((string) ($payload['txnid'] ?? ''));
    if ($txnid === '') {
        throw new RuntimeException('Payment transaction missing.');
    }

    $payment = fetch_one(
        'SELECT payments.*, subscription_plans.slug, subscription_plans.duration_days, subscription_plans.price_inr, subscription_plans.name
         FROM payments
         INNER JOIN subscription_plans ON subscription_plans.id = payments.plan_id
         WHERE payments.txnid = ? AND payments.gateway = "payu"
         LIMIT 1',
        [$txnid]
    );

    if (!$payment) {
        log_payment_event(null, 'payu_callback_unknown_transaction', $successRoute ? 'callback' : 'webhook', ['txnid' => $txnid], 'failed');
        throw new RuntimeException('Payment transaction not found.');
    }

    $paymentId = (int) $payment['id'];
    $hashVerified = verifyPayuResponseHash($payload);
    $amountMatches = payu_money((int) $payment['amount']) === (string) ($payload['amount'] ?? '');
    $userMatches = (string) $payment['user_id'] === (string) ($payload['udf1'] ?? '');
    $planMatches = (string) $payment['plan_id'] === (string) ($payload['udf2'] ?? '');
    $paymentMatches = (string) $paymentId === (string) ($payload['udf3'] ?? '');
    $providerStatus = strtolower((string) ($payload['status'] ?? ''));
    if (!$hashVerified || !$amountMatches || !$userMatches || !$planMatches || !$paymentMatches) {
        log_payment_event($paymentId, 'payu_callback_rejected', 'callback', ['verification' => 'failed'], 'failed');
        throw new RuntimeException('Payment verification failed. Your plan was not activated.');
    }
    $isSuccess = $successRoute && $providerStatus === 'success';

    log_payment_event($paymentId, 'payu_callback_received', 'callback', $payload, $providerStatus ?: 'received');

    if ($payment['status'] === 'success') {
        $existing = fetch_one('SELECT id FROM user_subscriptions WHERE payment_id = ? LIMIT 1', [(int) $payment['id']]);
        log_payment_event($paymentId, 'payu_callback_duplicate', 'callback', ['txnid' => $txnid], 'success');
        return (int) ($existing['id'] ?? 0);
    }

    if (!in_array($payment['status'], ['pending', 'failed'], true)) {
        throw new RuntimeException('This payment can no longer be activated.');
    }

    $responseJson = json_encode(redact_sensitive_payload($payload));
    if (!$isSuccess) {
        execute_query(
            'UPDATE payments
             SET payu_mihpayid = ?, status = "failed", raw_status = ?, payment_mode = ?, bank_ref_num = ?, hash_verified = ?, response_payload_json = ?, updated_at = NOW()
             WHERE id = ? AND status IN ("pending", "failed")',
            [
                substr((string) ($payload['mihpayid'] ?? ''), 0, 120) ?: null,
                substr((string) ($payload['status'] ?? ($successRoute ? 'callback_failed' : 'failure')), 0, 120),
                substr((string) ($payload['mode'] ?? ''), 0, 80) ?: null,
                substr((string) ($payload['bank_ref_num'] ?? ''), 0, 120) ?: null,
                $hashVerified ? 1 : 0,
                $responseJson,
                $paymentId,
            ]
        );
        log_payment_event($paymentId, 'payu_callback_rejected', 'callback', [
            'hash_verified' => $hashVerified,
            'amount_matches' => $amountMatches,
            'user_matches' => $userMatches,
            'plan_matches' => $planMatches,
            'payment_matches' => $paymentMatches,
            'provider_status' => $providerStatus,
        ], 'failed');
        if (!$successRoute) {
            return 0;
        }
        throw new RuntimeException('Payment verification failed. Your plan was not activated.');
    }

    db()->beginTransaction();
    try {
        $updated = execute_query(
            'UPDATE payments
             SET payu_mihpayid = ?, status = "success", raw_status = ?, payment_mode = ?, bank_ref_num = ?, hash_verified = 1, response_payload_json = ?, updated_at = NOW()
             WHERE id = ? AND status IN ("pending", "failed")',
            [
                substr((string) ($payload['mihpayid'] ?? ''), 0, 120) ?: null,
                substr((string) ($payload['status'] ?? 'success'), 0, 120),
                substr((string) ($payload['mode'] ?? ''), 0, 80) ?: null,
                substr((string) ($payload['bank_ref_num'] ?? ''), 0, 120) ?: null,
                $responseJson,
                $paymentId,
            ]
        );
        if ($updated !== 1) {
            $existing = fetch_one('SELECT id FROM user_subscriptions WHERE payment_id = ? LIMIT 1', [$paymentId]);
            db()->commit();
            return (int) ($existing['id'] ?? 0);
        }

        execute_query(
            'UPDATE user_subscriptions SET status = "expired", updated_at = NOW() WHERE user_id = ? AND status = "active"',
            [(int) $payment['user_id']]
        );

        $endDate = date('Y-m-d H:i:s', strtotime('+' . (int) $payment['duration_days'] . ' days'));
        execute_query(
            'INSERT INTO user_subscriptions (user_id, plan_id, payment_id, start_date, end_date, status, auto_renew, weekly_like_limit, boost_uses_remaining, created_at, updated_at)
             VALUES (?, ?, ?, NOW(), ?, "active", 0, ?, ?, NOW(), NOW())',
            [
                (int) $payment['user_id'],
                (int) $payment['plan_id'],
                (int) $payment['id'],
                $endDate,
                premium_entitlement_for_plan_slug((string) $payment['slug']) === 'plus' ? 50 : null,
                premium_entitlement_for_plan_slug((string) $payment['slug']) === 'elite' ? 1 : 0,
            ]
        );
        $subscriptionId = last_insert_id();

        execute_query(
            'UPDATE users SET premium_plan = ?, premium_until = ?, updated_at = NOW() WHERE id = ?',
            [premium_entitlement_for_plan_slug((string) $payment['slug']), $endDate, (int) $payment['user_id']]
        );

        track_event((int) $payment['user_id'], 'premium_conversion', ['plan' => $payment['slug'], 'payment_id' => (int) $payment['id'], 'gateway' => 'payu']);
        create_notification((int) $payment['user_id'], null, 'premium_activated', 'Premium is active', 'Your ' . premium_display_name($payment['slug']) . ' plan is active until ' . date('M j', strtotime($endDate)) . '.', 'premium');
        log_payment_event($paymentId, 'payu_payment_activated', 'internal', ['subscription_id' => $subscriptionId], 'success');

        db()->commit();
        return $subscriptionId;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

function mark_payment_failed(int $paymentId, int $userId, string $reason = 'User cancelled checkout'): void
{
    execute_query(
        'UPDATE payments SET status = "cancelled", raw_status = ?, updated_at = NOW() WHERE id = ? AND user_id = ? AND status = "pending"',
        [$reason, $paymentId, $userId]
    );
    log_payment_event($paymentId, 'payment_cancelled_by_user', 'internal', ['reason' => $reason], 'cancelled');
}

function expire_old_subscriptions(): void
{
    execute_query('UPDATE user_subscriptions SET status = "expired", updated_at = NOW() WHERE status = "active" AND end_date < NOW()');
    execute_query(
        'UPDATE users
         LEFT JOIN user_subscriptions ON user_subscriptions.user_id = users.id
           AND user_subscriptions.status = "active"
           AND user_subscriptions.end_date >= NOW()
         SET users.premium_plan = "free", users.premium_until = NULL
         WHERE users.premium_plan <> "free" AND user_subscriptions.id IS NULL'
    );
}

function like_limit_status(int $userId): array
{
    if (user_has_feature($userId, 'unlimited_likes')) {
        $planKey = user_plan_key($userId);
        return [
            'allowed' => true,
            'tier' => premium_tier_for_user($userId),
            'remaining' => null,
            'message' => premium_display_name($planKey) . ' includes unlimited likes.',
        ];
    }

    $tier = premium_tier_for_user($userId);
    if ($tier === 'elite' && app_setting_bool('elite_unlimited_likes')) {
        return ['allowed' => true, 'tier' => $tier, 'remaining' => null, 'message' => 'Elite includes unlimited likes.'];
    }

    if ($tier === 'plus') {
        $subscription = active_subscription_for_user($userId);
        $usage = feature_usage_for_period($userId, 'weekly_likes', week_start(), week_end(), $subscription ? (int) $subscription['id'] : null);
        $limit = app_setting_int('plus_weekly_like_limit') ?: 50;
        $remaining = max(0, $limit - (int) $usage['usage_count']);
        return [
            'allowed' => $remaining > 0,
            'tier' => $tier,
            'remaining' => $remaining,
            'message' => $remaining > 0 ? $remaining . ' Plus likes left this week.' : 'You are out of Plus likes for this week. Upgrade to Vibely Elite for unlimited likes.',
        ];
    }

    $user = fetch_one('SELECT free_likes_remaining FROM users WHERE id = ?', [$userId]);
    $remaining = max(0, (int) ($user['free_likes_remaining'] ?? 0));
    return [
        'allowed' => $remaining > 0,
        'tier' => 'free',
        'remaining' => $remaining,
        'message' => $remaining > 0 ? $remaining . ' free likes left today.' : 'You are out of likes for today. Upgrade to Vibely Plus to keep connecting.',
    ];
}

function consume_like_credit(int $userId, ?string $existingAction): void
{
    if ($existingAction === 'like') {
        return;
    }

    if (user_has_feature($userId, 'unlimited_likes')) {
        return;
    }

    $tier = premium_tier_for_user($userId);
    if ($tier === 'elite' && app_setting_bool('elite_unlimited_likes')) {
        return;
    }

    if ($tier === 'plus') {
        $subscription = active_subscription_for_user($userId);
        $usage = feature_usage_for_period($userId, 'weekly_likes', week_start(), week_end(), $subscription ? (int) $subscription['id'] : null);
        execute_query('UPDATE premium_feature_usage SET usage_count = usage_count + 1, updated_at = NOW() WHERE id = ?', [(int) $usage['id']]);
        return;
    }

    execute_query('UPDATE users SET free_likes_remaining = GREATEST(free_likes_remaining - 1, 0) WHERE id = ?', [$userId]);
}

function chat_limit_status(int $userId): array
{
    if (user_has_feature($userId, 'unlimited_chat')) {
        return [
            'allowed' => true,
            'tier' => premium_tier_for_user($userId),
            'remaining' => null,
            'message' => 'Prime includes unlimited chat.',
        ];
    }

    $limit = 25;
    $usage = feature_usage_for_period($userId, 'daily_chat_messages', day_start(), day_end(), null, $limit);
    $remaining = max(0, $limit - (int) $usage['usage_count']);

    return [
        'allowed' => $remaining > 0,
        'tier' => premium_tier_for_user($userId),
        'remaining' => $remaining,
        'message' => $remaining > 0 ? $remaining . ' messages left today.' : 'Upgrade to Prime for unlimited chat.',
    ];
}

function consume_chat_credit(int $userId): void
{
    if (user_has_feature($userId, 'unlimited_chat')) {
        return;
    }

    $usage = feature_usage_for_period($userId, 'daily_chat_messages', day_start(), day_end(), null, 25);
    execute_query('UPDATE premium_feature_usage SET usage_count = usage_count + 1, updated_at = NOW() WHERE id = ?', [(int) $usage['id']]);
}

function super_like_limit_status(int $userId): array
{
    if (!user_has_feature($userId, 'super_likes')) {
        return [
            'allowed' => false,
            'tier' => premium_tier_for_user($userId),
            'remaining' => 0,
            'limit' => 0,
            'message' => 'Upgrade to Prime to send Super Likes.',
        ];
    }

    $limit = 5;
    $subscription = active_subscription_for_user($userId);
    $usage = feature_usage_for_period($userId, 'weekly_super_likes', week_start(), week_end(), $subscription ? (int) $subscription['id'] : null, $limit);
    $remaining = max(0, $limit - (int) $usage['usage_count']);

    return [
        'allowed' => $remaining > 0,
        'tier' => premium_tier_for_user($userId),
        'remaining' => $remaining,
        'limit' => $limit,
        'message' => $remaining > 0 ? $remaining . ' Super Likes left this week.' : 'You are out of Super Likes this week.',
    ];
}

function consume_super_like_credit(int $userId): void
{
    $subscription = active_subscription_for_user($userId);
    $usage = feature_usage_for_period($userId, 'weekly_super_likes', week_start(), week_end(), $subscription ? (int) $subscription['id'] : null, 5);
    execute_query('UPDATE premium_feature_usage SET usage_count = usage_count + 1, updated_at = NOW() WHERE id = ?', [(int) $usage['id']]);
}

function feature_usage_for_period(int $userId, string $feature, string $periodStart, string $periodEnd, ?int $subscriptionId = null, ?int $limit = null): array
{
    $usage = fetch_one(
        'SELECT * FROM premium_feature_usage WHERE user_id = ? AND feature = ? AND period_start = ? AND period_end = ? LIMIT 1',
        [$userId, $feature, $periodStart, $periodEnd]
    );

    if ($usage) {
        return $usage;
    }

    execute_query(
        'INSERT INTO premium_feature_usage (user_id, subscription_id, feature, usage_count, limit_count, period_start, period_end, status, created_at, updated_at)
         VALUES (?, ?, ?, 0, ?, ?, ?, "active", NOW(), NOW())',
        [$userId, $subscriptionId, $feature, $limit, $periodStart, $periodEnd]
    );

    return fetch_one('SELECT * FROM premium_feature_usage WHERE id = ?', [last_insert_id()]);
}

function week_start(): string
{
    return date('Y-m-d 00:00:00', strtotime('monday this week'));
}

function week_end(): string
{
    return date('Y-m-d 23:59:59', strtotime('sunday this week'));
}

function day_start(): string
{
    return date('Y-m-d 00:00:00');
}

function day_end(): string
{
    return date('Y-m-d 23:59:59');
}

function activate_profile_boost(int $userId): void
{
    if (!user_has_feature($userId, 'profile_boosts')) {
        throw new RuntimeException('Profile boosts are included with Aura.');
    }

    grant_weekly_aura_boost_if_needed($userId);
    $active = active_profile_boost($userId);
    if ($active) {
        throw new RuntimeException('Your profile boost is already active.');
    }

    $user = fetch_one('SELECT id FROM users WHERE id = ? AND account_status = "active" LIMIT 1', [$userId]);
    if (!$user) {
        throw new RuntimeException('Your account cannot activate a boost right now.');
    }

    $boost = fetch_one(
        'SELECT * FROM profile_boosts
         WHERE user_id = ? AND status = "available"
         ORDER BY granted_for_week_start ASC, id ASC
         LIMIT 1',
        [$userId]
    );
    if (!$boost) {
        throw new RuntimeException('No Aura boosts are available right now.');
    }

    $subscription = active_subscription_for_user($userId);
    $duration = max(5, app_setting_int('boost_duration_minutes') ?: 30);
    execute_query(
        'UPDATE profile_boosts
         SET subscription_id = ?, status = "active", activated_at = NOW(), expires_at = DATE_ADD(NOW(), INTERVAL ? MINUTE), updated_at = NOW()
         WHERE id = ? AND user_id = ? AND status = "available"',
        [$subscription ? (int) $subscription['id'] : null, $duration, (int) $boost['id'], $userId]
    );
    log_boost_history($userId, (int) $boost['id'], 'activate', 'active', ['duration_minutes' => $duration]);
    create_notification($userId, null, 'boost_ending', 'Boost is running', 'Your profile boost is active for ' . $duration . ' minutes.', 'discover');
}

function active_profile_boost(int $userId): ?array
{
    cleanup_expired_boosts();
    return fetch_one(
        'SELECT profile_boosts.*
         FROM profile_boosts
         INNER JOIN user_subscriptions ON user_subscriptions.id = profile_boosts.subscription_id
           AND user_subscriptions.user_id = profile_boosts.user_id
           AND user_subscriptions.status = "active"
           AND user_subscriptions.start_date <= NOW()
           AND user_subscriptions.end_date >= NOW()
         INNER JOIN subscription_plans ON subscription_plans.id = user_subscriptions.plan_id
           AND subscription_plans.slug = "aura_3months"
         WHERE profile_boosts.user_id = ?
           AND profile_boosts.status = "active"
           AND profile_boosts.expires_at > NOW()
         ORDER BY expires_at DESC LIMIT 1',
        [$userId]
    );
}

function cleanup_expired_boosts(): void
{
    execute_query('UPDATE profile_boosts SET status = "used", updated_at = NOW() WHERE status = "active" AND expires_at <= NOW()');
    execute_query(
        'UPDATE profile_boosts
         LEFT JOIN user_subscriptions ON user_subscriptions.id = profile_boosts.subscription_id
           AND user_subscriptions.user_id = profile_boosts.user_id
           AND user_subscriptions.status = "active"
           AND user_subscriptions.start_date <= NOW()
           AND user_subscriptions.end_date >= NOW()
         LEFT JOIN subscription_plans ON subscription_plans.id = user_subscriptions.plan_id
           AND subscription_plans.slug = "aura_3months"
         SET profile_boosts.status = "expired", profile_boosts.updated_at = NOW()
         WHERE profile_boosts.status = "active"
           AND subscription_plans.id IS NULL'
    );
    execute_query('UPDATE premium_feature_usage SET status = "expired", updated_at = NOW() WHERE feature = "profile_boost" AND status = "active" AND period_end <= NOW()');
}

function aura_week_start_date(): string
{
    return date('Y-m-d', strtotime('monday this week'));
}

function grant_weekly_aura_boost_if_needed(int $userId): void
{
    if (!user_has_feature($userId, 'profile_boosts')) {
        return;
    }

    cleanup_expired_boosts();
    execute_query(
        'UPDATE profile_boosts
         SET status = "expired", updated_at = NOW()
         WHERE user_id = ?
           AND status = "available"
           AND id NOT IN (
               SELECT id FROM (
                   SELECT id
                   FROM profile_boosts
                   WHERE user_id = ? AND status = "available"
                   ORDER BY granted_for_week_start DESC, id DESC
                   LIMIT 2
               ) keep_boosts
           )',
        [$userId, $userId]
    );

    $weekStart = aura_week_start_date();
    $existing = fetch_one(
        'SELECT id FROM profile_boosts WHERE user_id = ? AND granted_for_week_start = ? LIMIT 1',
        [$userId, $weekStart]
    );
    if ($existing) {
        return;
    }

    $availableCount = (int) (fetch_one(
        'SELECT COUNT(*) AS total FROM profile_boosts WHERE user_id = ? AND status = "available"',
        [$userId]
    )['total'] ?? 0);
    if ($availableCount >= 2) {
        return;
    }

    $subscription = active_subscription_for_user($userId);
    execute_query(
        'INSERT INTO profile_boosts (user_id, subscription_id, granted_for_week_start, status, created_at, updated_at)
         VALUES (?, ?, ?, "available", NOW(), NOW())',
        [$userId, $subscription ? (int) $subscription['id'] : null, $weekStart]
    );
    log_boost_history($userId, last_insert_id(), 'grant', 'available', ['week_start' => $weekStart]);
}

function boost_inventory_for_user(int $userId): array
{
    grant_weekly_aura_boost_if_needed($userId);
    $active = active_profile_boost($userId);
    $available = (int) (fetch_one(
        'SELECT COUNT(*) AS total FROM profile_boosts WHERE user_id = ? AND status = "available"',
        [$userId]
    )['total'] ?? 0);

    return [
        'boosts_available' => $available,
        'boost_active' => $active !== null,
        'boost_expires_at' => $active['expires_at'] ?? null,
        'active_boost' => $active ? [
            'id' => (int) $active['id'],
            'activated_at' => $active['activated_at'],
            'expires_at' => $active['expires_at'],
            'status' => $active['status'],
        ] : null,
    ];
}

function boost_history_for_user(int $userId, int $limit = 20): array
{
    grant_weekly_aura_boost_if_needed($userId);
    return fetch_all(
        'SELECT profile_boosts.*, boost_usage_history.action, boost_usage_history.status AS history_status, boost_usage_history.metadata_json, boost_usage_history.created_at AS history_created_at
         FROM boost_usage_history
         LEFT JOIN profile_boosts ON profile_boosts.id = boost_usage_history.boost_id
         WHERE boost_usage_history.user_id = ?
         ORDER BY boost_usage_history.created_at DESC
         LIMIT ' . max(1, min(100, $limit)),
        [$userId]
    );
}

function log_boost_history(int $userId, ?int $boostId, string $action, string $status, array $metadata = []): void
{
    try {
        execute_query(
            'INSERT INTO boost_usage_history (user_id, boost_id, action, status, metadata_json, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())',
            [$userId, $boostId, substr($action, 0, 40), substr($status, 0, 40), $metadata ? json_encode($metadata) : null]
        );
    } catch (Throwable $e) {
        // Boost history should not block premium flows.
    }
}

function premium_badge_for_user(int $userId): ?string
{
    return user_plan_key($userId) === 'aura_3months' && user_has_feature($userId, 'premium_badge') ? 'Aura' : null;
}

function discover_visibility_weight_for_plan(?string $planKey, bool $boostActive = false): float
{
    if ($boostActive && $planKey === 'aura_3months') {
        return 2.50;
    }

    return match ((string) $planKey) {
        'aura_3months', 'elite', 'premium_1m', 'premium_3m', 'premium_6m' => 1.50,
        'prime_monthly' => 1.20,
        'spark_weekly', 'plus' => 1.05,
        default => 1.00,
    };
}
