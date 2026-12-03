<?php

function api_plans_index(): void
{
    api_require_user();
    $plans = array_map(
        fn (array $plan): array => [
            'id' => (int) $plan['id'],
            'slug' => $plan['slug'],
            'name' => $plan['name'],
            'price_inr' => (int) $plan['price_inr'],
            'duration_days' => (int) $plan['duration_days'],
            'weekly_like_limit' => $plan['weekly_like_limit'] !== null ? (int) $plan['weekly_like_limit'] : null,
            'boost_uses' => (int) ($plan['boost_uses'] ?? $plan['boost_uses_per_week'] ?? 0),
            'features' => json_list($plan['features_json'] ?? null),
            'savings_label' => plan_savings_label($plan),
            'badge' => plan_badge($plan),
        ],
        premium_plans()
    );

    api_success('Plans loaded.', [
        'plans' => $plans,
    ]);
}

function plan_savings_label(array $plan): string
{
    $slug = (string) ($plan['slug'] ?? '');
    return match ($slug) {
        'aura_3months' => 'Best 3 month value',
        default => '',
    };
}

function plan_badge(array $plan): string
{
    return ((string) ($plan['slug'] ?? '')) === 'aura_3months' ? 'Best value' : '';
}

function api_payu_start(): void
{
    $user = api_require_user();
    $input = api_input();
    $order = create_payu_payment((int) $user['id'], api_string($input, 'plan_slug', 40));
    $payment = payment_for_user((int) $order['payment']['id'], (int) $user['id']);
    $payload = payu_payload_for_payment($payment, $user);
    $ready = payu_payload_ready($payload);

    api_success('PayU payment created.', [
        'payment' => [
            'id' => (int) $payment['id'],
            'txnid' => $payment['txnid'],
            'amount' => (int) $payment['amount'],
            'currency' => $payment['currency'],
            'status' => $payment['status'],
            'plan_slug' => $payment['slug'],
            'plan_name' => $payment['name'],
        ],
        'payu' => [
            'checkout_url' => payu_base_url(),
            'checkout_page_url' => native_payu_checkout_url($payment),
            'method' => 'POST',
            'ready' => $ready,
            'payload' => $payload,
        ],
    ], 201);
}

function api_subscription_status(): void
{
    $user = api_require_user();
    $userId = (int) $user['id'];
    $subscription = active_subscription_for_user((int) $user['id']);
    $tier = premium_tier_for_user((int) $user['id']);
    $planKey = user_plan_key((int) $user['id']);
    $pendingPayment = latest_pending_payment_for_user((int) $user['id']);
    $boosts = user_has_feature($userId, 'profile_boosts') ? boost_inventory_for_user($userId) : [
        'boosts_available' => 0,
        'boost_active' => false,
        'boost_expires_at' => null,
        'active_boost' => null,
    ];

    api_success('Subscription status loaded.', [
        'tier' => $tier,
        'display_name' => $subscription ? (string) $subscription['name'] : premium_display_name($tier),
        'features' => premium_features($planKey),
        'is_premium' => $subscription !== null,
        'active_plan_key' => $subscription ? $planKey : null,
        'active_plan_name' => $subscription['name'] ?? null,
        'premium_expires_at' => $subscription['end_date'] ?? null,
        'premium_badge' => premium_badge_for_user($userId),
        'available_features' => user_available_features((int) $user['id']),
        'boosts' => $boosts,
        'subscription' => $subscription ? [
            'id' => (int) $subscription['id'],
            'plan_slug' => $subscription['slug'],
            'plan_name' => $subscription['name'],
            'start_date' => $subscription['start_date'],
            'end_date' => $subscription['end_date'],
            'status' => $subscription['status'],
        ] : null,
        'pending_payment' => $pendingPayment ? [
            'id' => (int) $pendingPayment['id'],
            'txnid' => $pendingPayment['txnid'],
            'amount' => (int) $pendingPayment['amount'],
            'currency' => $pendingPayment['currency'],
            'status' => $pendingPayment['status'],
            'plan_slug' => $pendingPayment['slug'],
            'plan_name' => $pendingPayment['name'],
            'created_at' => $pendingPayment['created_at'],
        ] : null,
    ]);
}

function api_boost_status(): void
{
    $user = api_require_user();
    $userId = (int) $user['id'];
    if (!user_has_feature($userId, 'profile_boosts')) {
        api_premium_required('Upgrade to Aura to use profile boosts.', 'profile_boosts');
    }

    api_success('Boost status loaded.', boost_inventory_for_user($userId));
}

function api_boost_activate(): void
{
    $user = api_require_user();
    $userId = (int) $user['id'];
    if (!user_has_feature($userId, 'profile_boosts')) {
        api_premium_required('Upgrade to Aura to use profile boosts.', 'profile_boosts');
    }

    activate_profile_boost($userId);
    api_success('Your Aura boost is active for 30 minutes.', boost_inventory_for_user($userId), 201);
}

function api_boost_history(): void
{
    $user = api_require_user();
    $userId = (int) $user['id'];
    if (!user_has_feature($userId, 'profile_boosts')) {
        api_premium_required('Upgrade to Aura to use profile boosts.', 'profile_boosts');
    }

    $history = array_map(
        fn (array $row): array => [
            'id' => (int) ($row['id'] ?? 0),
            'boost_id' => isset($row['boost_id']) ? (int) $row['boost_id'] : null,
            'action' => $row['action'] ?? '',
            'status' => $row['history_status'] ?? ($row['status'] ?? ''),
            'granted_for_week_start' => $row['granted_for_week_start'] ?? null,
            'activated_at' => $row['activated_at'] ?? null,
            'expires_at' => $row['expires_at'] ?? null,
            'created_at' => $row['history_created_at'] ?? null,
        ],
        boost_history_for_user($userId)
    );

    api_success('Boost history loaded.', [
        'history' => $history,
        'status' => boost_inventory_for_user($userId),
    ]);
}
