<?php

const REFERRAL_REWARD_INR = 20;

function referral_normalize_code(string $code): string
{
    return strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim($code)) ?? '');
}

function referral_code_for_user(int $userId): array
{
    $existing = fetch_one('SELECT * FROM referral_codes WHERE user_id = ? LIMIT 1', [$userId]);
    if ($existing) {
        return $existing;
    }

    for ($i = 0; $i < 8; $i++) {
        $code = 'VB' . strtoupper(base_convert((string) $userId, 10, 36)) . strtoupper(bin2hex(random_bytes(2)));
        try {
            execute_query(
                'INSERT INTO referral_codes (user_id, code, status, created_at) VALUES (?, ?, "active", NOW())',
                [$userId, $code]
            );
            return fetch_one('SELECT * FROM referral_codes WHERE user_id = ? LIMIT 1', [$userId]) ?: [];
        } catch (PDOException $e) {
            if ($i === 7) {
                throw $e;
            }
        }
    }

    throw new RuntimeException('Could not create referral code.');
}

function apply_referral_code_for_user(int $userId, string $rawCode): array
{
    $code = referral_normalize_code($rawCode);
    if ($code === '') {
        throw new RuntimeException('Enter a valid referral code.');
    }

    $referralCode = fetch_one(
        'SELECT referral_codes.*, users.account_status
         FROM referral_codes
         INNER JOIN users ON users.id = referral_codes.user_id
         WHERE referral_codes.code = ? AND referral_codes.status = "active"
         LIMIT 1',
        [$code]
    );
    if (!$referralCode) {
        throw new RuntimeException('Referral code not found.');
    }

    $referrerId = (int) $referralCode['user_id'];
    if ($referrerId === $userId) {
        throw new RuntimeException('You cannot use your own referral code.');
    }
    if (!in_array((string) ($referralCode['account_status'] ?? 'active'), ['active', 'pending_verification'], true)) {
        throw new RuntimeException('This referral code is not available.');
    }
    if (fetch_one('SELECT id FROM referrals WHERE referred_user_id = ? LIMIT 1', [$userId])) {
        throw new RuntimeException('A referral is already linked to this account.');
    }

    execute_query(
        'INSERT INTO referrals (referral_code_id, referrer_user_id, referred_user_id, code_used, status, reward_amount_inr, created_at)
         VALUES (?, ?, ?, ?, "pending", ?, NOW())',
        [(int) $referralCode['id'], $referrerId, $userId, $code, REFERRAL_REWARD_INR]
    );

    $referralId = last_insert_id();
    create_pending_referral_credits($referralId, $referrerId, $userId, REFERRAL_REWARD_INR);

    return referral_dashboard_for_user($userId);
}

function create_pending_referral_credits(int $referralId, int $referrerId, int $referredId, int $amount): void
{
    execute_query(
        'INSERT IGNORE INTO user_credits (user_id, source_type, source_id, amount_inr, status, unlocks_at, created_at)
         VALUES (?, "referral", ?, ?, "pending", DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW())',
        [$referrerId, $referralId, $amount]
    );
    execute_query(
        'INSERT IGNORE INTO user_credits (user_id, source_type, source_id, amount_inr, status, unlocks_at, created_at)
         VALUES (?, "referral_welcome", ?, ?, "pending", DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW())',
        [$referredId, $referralId, $amount]
    );
}

function process_pending_referrals_for_user(int $userId): void
{
    $rows = fetch_all(
        'SELECT referrals.*
         FROM referrals
         WHERE referrals.status = "pending"
           AND (referrals.referrer_user_id = ? OR referrals.referred_user_id = ?)
           AND referrals.created_at <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
         LIMIT 25',
        [$userId, $userId]
    );

    process_pending_referral_rows($rows);
}

function process_pending_referrals_batch(int $limit = 100): int
{
    $limit = max(1, min($limit, 500));
    $rows = fetch_all(
        'SELECT referrals.*
         FROM referrals
         WHERE referrals.status = "pending"
           AND referrals.created_at <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
         ORDER BY referrals.created_at ASC
         LIMIT ' . $limit
    );

    return process_pending_referral_rows($rows);
}

function process_pending_referral_rows(array $rows): int
{
    $processed = 0;
    foreach ($rows as $referral) {
        $referredId = (int) $referral['referred_user_id'];
        if (!referral_referred_user_is_rewardable($referredId)) {
            continue;
        }

        $pdo = db();
        $startedTransaction = !$pdo->inTransaction();
        if ($startedTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $changed = execute_query(
                'UPDATE referrals
                 SET status = "rewarded", verified_at = COALESCE(verified_at, NOW()), reward_unlocked_at = NOW(), updated_at = NOW()
                 WHERE id = ? AND status = "pending"',
                [(int) $referral['id']]
            );
            if ($changed < 1) {
                if ($startedTransaction && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                continue;
            }
            execute_query(
                'UPDATE user_credits
                 SET status = "available", available_at = NOW(), updated_at = NOW()
                 WHERE source_id = ? AND source_type IN ("referral", "referral_welcome") AND status = "pending"',
                [(int) $referral['id']]
            );
            if ($startedTransaction && $pdo->inTransaction()) {
                $pdo->commit();
            }
            $processed++;
        } catch (Throwable $e) {
            if ($startedTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    return $processed;
}

function referral_referred_user_is_rewardable(int $userId): bool
{
    $user = fetch_one('SELECT account_status, created_at FROM users WHERE id = ? LIMIT 1', [$userId]);
    if (!$user || (string) ($user['account_status'] ?? '') !== 'active') {
        return false;
    }

    $profile = fetch_one('SELECT is_complete FROM profiles WHERE user_id = ? LIMIT 1', [$userId]);
    if (!$profile || (int) ($profile['is_complete'] ?? 0) !== 1) {
        return false;
    }

    $photoCount = fetch_one(
        'SELECT COUNT(*) AS total FROM profile_images WHERE user_id = ? AND moderation_status != "rejected"',
        [$userId]
    );

    return (int) ($photoCount['total'] ?? 0) >= 2;
}

function referral_dashboard_for_user(int $userId): array
{
    process_pending_referrals_for_user($userId);
    $code = referral_code_for_user($userId);

    $stats = fetch_one(
        'SELECT
            COUNT(*) AS total_referrals,
            SUM(CASE WHEN status IN ("verified", "rewarded") THEN 1 ELSE 0 END) AS verified_referrals,
            SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) AS pending_referrals
         FROM referrals
         WHERE referrer_user_id = ?',
        [$userId]
    ) ?: [];

    $credits = fetch_one(
        'SELECT
            SUM(CASE WHEN status = "available" THEN amount_inr ELSE 0 END) AS credits_earned,
            SUM(CASE WHEN status = "pending" THEN amount_inr ELSE 0 END) AS pending_credits
         FROM user_credits
         WHERE user_id = ? AND source_type IN ("referral", "referral_welcome")',
        [$userId]
    ) ?: [];

    return [
        'referral_code' => (string) ($code['code'] ?? ''),
        'share_link' => app_url('signup', ['ref' => (string) ($code['code'] ?? '')]),
        'reward_amount' => REFERRAL_REWARD_INR,
        'friend_reward_amount' => REFERRAL_REWARD_INR,
        'total_referrals' => (int) ($stats['total_referrals'] ?? 0),
        'verified_referrals' => (int) ($stats['verified_referrals'] ?? 0),
        'pending_referrals' => (int) ($stats['pending_referrals'] ?? 0),
        'credits_earned' => (int) ($credits['credits_earned'] ?? 0),
        'pending_credits' => (int) ($credits['pending_credits'] ?? 0),
    ];
}
