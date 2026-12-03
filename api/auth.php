<?php

function api_auth_signup(): void
{
    $rateKey = 'api_signup:' . api_request_ip();
    rate_limit($rateKey, 5, 600);

    $input = api_input();
    $email = normalize_email_address(api_string($input, 'email', 190));
    $phone = normalize_phone_number(api_string($input, 'phone', 32));
    $name = normalize_person_name(api_string($input, 'name', 120));
    $password = (string) ($input['password'] ?? '');
    $referralCode = referral_normalize_code(api_string($input, 'referral_code', 32) ?: api_string($input, 'invite_code', 32));

    if ($email === null && $phone === null) {
        throw new RuntimeException('Add an email or phone number.');
    }
    if (strlen($password) < 8) {
        throw new RuntimeException('Use at least 8 characters for your password.');
    }
    if ($phone !== null && !is_valid_phone_number($phone)) {
        throw new RuntimeException('Enter a valid phone number.');
    }
    if ($referralCode !== '' && !fetch_one('SELECT id FROM referral_codes WHERE code = ? AND status = "active" LIMIT 1', [$referralCode])) {
        throw new RuntimeException('Referral code not found.');
    }

    $userId = create_user($email, $phone, $password);
    notification_preferences($userId);
    if ($referralCode !== '') {
        apply_referral_code_for_user($userId, $referralCode);
    }

    if ($name !== '') {
        execute_query(
            'INSERT INTO profiles (user_id, name, age, gender, interested_in, city, bio, distance_km, interests_json, dating_intention, is_complete, is_visible, created_at, updated_at)
             VALUES (?, ?, 0, "", "everyone", "", "", 25, JSON_ARRAY(), "", 0, 1, NOW(), NOW())
             ON DUPLICATE KEY UPDATE name = VALUES(name), updated_at = NOW()',
            [$userId, $name]
        );
    }

    $user = fetch_one('SELECT * FROM users WHERE id = ?', [$userId]);
    $token = api_issue_token($userId, api_string($input, 'device_name', 160) ?: 'Android');
    track_event($userId, 'native_signup_conversion', ['method' => $email ? 'email' : 'phone']);
    clear_rate_limit($rateKey);

    api_success('Signup successful.', [
        'token' => $token,
        'user' => api_public_user($user),
    ], 201);
}

function api_auth_login(): void
{
    $input = api_input();
    $login = normalize_login_identifier(api_string($input, 'login', 190));
    $password = (string) ($input['password'] ?? '');

    if ($login === '' || $password === '') {
        throw new RuntimeException('Enter your login and password.');
    }
    $rateKey = 'api_login:' . api_normalized_login_key($login);
    rate_limit($rateKey, 5, 60);

    $user = find_user_by_login($login);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        api_error('Invalid email or password.', 401);
    }
    if (!in_array(($user['account_status'] ?? 'active'), ['active', 'pending_verification'], true)) {
        api_error('This account is currently unavailable.', 403);
    }

    $token = api_issue_token((int) $user['id'], api_string($input, 'device_name', 160) ?: 'Android');
    track_event((int) $user['id'], 'native_login');
    clear_rate_limit($rateKey);

    api_success('Login successful.', [
        'token' => $token,
        'user' => api_public_user($user),
    ]);
}

function api_normalized_login_key(string $login): string
{
    $normalized = normalize_login_identifier($login);
    $normalized = preg_replace('/\s+/', '', $normalized) ?: $normalized;

    return hash('sha256', $normalized);
}

function api_request_ip(): string
{
    $forwarded = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
    if ($forwarded !== '') {
        $first = trim(explode(',', $forwarded)[0] ?? '');
        if ($first !== '') {
            return hash('sha256', $first);
        }
    }

    return hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'api'));
}

function api_auth_google(): void
{
    global $config;

    $input = api_input();
    $idToken = api_string($input, 'id_token', 8192);
    if ($idToken === '') {
        throw new RuntimeException('Google token is required.');
    }

    ensure_oauth_identities_table();
    $google = google_verify_id_token($idToken, (string) ($config['oauth']['google_web_client_id'] ?? ''));
    $provider = 'google';
    $providerUserId = $google['sub'];
    $email = $google['email'];
    $name = normalize_person_name($google['name'] !== '' ? $google['name'] : strtok($email, '@'));

    $identity = fetch_one(
        'SELECT u.* FROM oauth_identities oi INNER JOIN users u ON u.id = oi.user_id WHERE oi.provider = ? AND oi.provider_user_id = ? LIMIT 1',
        [$provider, $providerUserId]
    );

    if ($identity) {
        $user = $identity;
    } else {
        if (fetch_one('SELECT id FROM users WHERE email = ? LIMIT 1', [$email])) {
            api_error('Sign in using the existing method for this email.', 409, [], 'account_link_required');
        }
        db()->beginTransaction();
        try {
            $userId = create_user($email, null, bin2hex(random_bytes(32)));
            notification_preferences($userId);
            execute_query(
                'INSERT INTO profiles (user_id, name, age, gender, interested_in, city, bio, distance_km, interests_json, dating_intention, is_complete, is_visible, created_at, updated_at)
                 VALUES (?, ?, 0, "", "everyone", "", "", 25, JSON_ARRAY(), "", 0, 1, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE name = VALUES(name), updated_at = NOW()',
                [$userId, $name]
            );
            $user = fetch_one('SELECT * FROM users WHERE id = ?', [$userId]);
            if (!$user) {
                throw new RuntimeException('Could not create Google account.');
            }
            execute_query(
                'INSERT INTO oauth_identities (user_id, provider, provider_user_id, email, name, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, NOW(), NOW())',
                [$userId, $provider, $providerUserId, $email, $name]
            );
            db()->commit();
        } catch (Throwable $e) {
            db()->rollBack();
            throw $e;
        }
    }

    if (!in_array(($user['account_status'] ?? 'active'), ['active', 'pending_verification'], true)) {
        api_error('This account is currently unavailable.', 403);
    }

    $token = api_issue_token((int) $user['id'], api_string($input, 'device_name', 160) ?: 'Android');
    track_event((int) $user['id'], 'native_google_login');

    api_success('Google login successful.', [
        'token' => $token,
        'user' => api_public_user($user),
    ]);
}

function ensure_oauth_identities_table(): void
{
    if (!table_exists('oauth_identities')) {
        throw new RuntimeException('Google login is not ready. Please run the latest database migrations.');
    }
}

function api_auth_logout(): void
{
    api_require_user();
    api_revoke_current_token();
    api_success('Logged out.');
}

function api_auth_me(): void
{
    $user = api_require_user();
    api_success('Current user.', [
        'user' => api_public_user($user),
    ]);
}
