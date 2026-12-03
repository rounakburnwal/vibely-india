<?php

function api_pre_join_submit(): void
{
    if (!app_setting_bool('pre_join_enabled')) {
        throw new RuntimeException('Pre-join is temporarily closed.');
    }

    $ip = api_request_ip();
    rate_limit('public_pre_join_ip:' . $ip, 5, 3600);

    $input = api_input();
    api_pre_join_verify_csrf($input);
    api_pre_join_check_honeypot($input);
    api_pre_join_check_submit_time($input);
    api_pre_join_verify_turnstile($input);
    $name = normalize_person_name(api_string($input, 'name', 120));
    $phone = api_pre_join_indian_mobile(api_string($input, 'phone', 32));
    $email = normalize_email_address(api_string($input, 'email', 190));
    $age = api_int($input, 'age');
    $location = normalize_city_name(api_string($input, 'location', 120));
    $hearAbout = api_string($input, 'hear_about', 20);
    $source = api_string($input, 'source', 80) ?: 'website';
    $allowedSources = ['Reels', 'Ads', 'Friends', 'Others'];

    if (!api_pre_join_valid_name($name)) {
        throw new RuntimeException('Enter a valid name.');
    }
    if ($phone === null) {
        throw new RuntimeException('Enter a valid Indian mobile number.');
    }
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Enter a valid email address.');
    }
    if ($age < 18 || $age > 80) {
        throw new RuntimeException('Vibely is 18+ only. Enter a valid age.');
    }
    if (!api_pre_join_checked($input, 'age_confirm')) {
        throw new RuntimeException('Confirm that you are 18 years or older.');
    }
    if (!api_pre_join_checked($input, 'launch_consent')) {
        throw new RuntimeException('Accept the Privacy Policy consent to pre-join.');
    }
    if (!in_array($hearAbout, $allowedSources, true)) {
        throw new RuntimeException('Choose how you heard about Vibely.');
    }

    rate_limit('public_pre_join_phone:' . hash('sha256', $phone), 3, 3600);

    $existing = fetch_one(
        'SELECT id FROM pre_join_leads WHERE phone = ? OR (? IS NOT NULL AND email = ?) LIMIT 1',
        [$phone, $email, $email]
    );
    if ($existing) {
        api_success("You're already on the early list \u{1F49C}", [
            'already_joined' => true,
        ]);
    }

    execute_query(
        'INSERT INTO pre_join_leads (name, phone, email, age, location, hear_about, source, ip_address, user_agent, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
        [
            $name,
            $phone,
            $email,
            $age,
            $location,
            $hearAbout,
            mb_substr($source, 0, 80),
            substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'public'), 0, 64),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]
    );

    $leadId = last_insert_id();
    $_SESSION['pre_join_lead_id'] = $leadId;
    api_pre_join_send_notifications([
        'id' => $leadId,
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'age' => $age,
        'location' => $location,
        'hear_about' => $hearAbout,
        'source' => $source,
        'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'public'), 0, 64),
        'created_at' => date('Y-m-d h:i A T'),
    ]);

    api_success('Thanks for joining early. We will notify you when Vibely launches.', [
        'lead_id' => $leadId,
    ], 201);
}

function api_pre_join_share(): void
{
    if (!app_setting_bool('pre_join_enabled')) {
        api_error('Pre-join is disabled.', 404);
    }
    $ip = api_request_ip();
    rate_limit('public_pre_join_share_ip:' . $ip, 20, 600);

    $input = api_input();
    api_pre_join_verify_csrf($input);
    $leadId = (int) ($_SESSION['pre_join_lead_id'] ?? 0);
    $phone = api_pre_join_indian_mobile(api_string($input, 'phone', 32));
    $email = normalize_email_address(api_string($input, 'email', 190));
    $shareUrl = absolute_app_url('');
    $shareText = trim(api_string($input, 'share_text', 1200));

    if (!filter_var($shareUrl, FILTER_VALIDATE_URL)) {
        throw new RuntimeException('Invalid share link.');
    }

    if ($shareText === '' || mb_strlen($shareText) > 1200) {
        throw new RuntimeException('Invalid share text.');
    }

    $lead = null;
    if ($leadId > 0) {
        $lead = fetch_one(
            'SELECT id, phone, email FROM pre_join_leads WHERE id = ? LIMIT 1',
            [$leadId]
        );
        if ($lead) {
            $phone = $lead['phone'] ?: $phone;
            $email = $lead['email'] ?: $email;
        } else {
            $leadId = 0;
        }
    }

    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = null;
    }

    if ($leadId > 0) {
        rate_limit('public_pre_join_share_lead:' . $leadId, 10, 600);
    }
    if ($phone !== null) {
        rate_limit('public_pre_join_share_phone:' . hash('sha256', $phone), 3, 3600);
    }

    execute_query(
        'INSERT INTO pre_join_share_events (pre_join_lead_id, phone, email, share_url, share_text, ip_address, user_agent, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
        [
            $leadId > 0 ? $leadId : null,
            $phone,
            $email,
            mb_substr($shareUrl, 0, 255),
            $shareText,
            substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'public'), 0, 64),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]
    );

    api_success('Share tracked.', [
        'share_event_id' => last_insert_id(),
    ], 201);
}

function api_pre_join_verify_csrf(array $input): void
{
    $token = $input['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        throw new RuntimeException('Security check failed. Please refresh and try again.');
    }
}

function api_pre_join_checked(array $input, string $key): bool
{
    $value = $input[$key] ?? null;
    return in_array($value, ['1', 1, true, 'true', 'on', 'yes'], true);
}

function api_pre_join_check_honeypot(array $input): void
{
    $honeypot = trim((string) ($input['website_url'] ?? ''));
    if ($honeypot !== '') {
        api_success('Thanks for joining early. We will notify you when Vibely launches.');
    }
}

function api_pre_join_check_submit_time(array $input): void
{
    $sessionStartedAt = (int) ($_SESSION['pre_join_form_started_at'] ?? 0);
    $submittedStartedAt = (int) ($input['pre_join_started_at'] ?? 0);
    if ($sessionStartedAt <= 0 || $submittedStartedAt !== $sessionStartedAt) {
        throw new RuntimeException('Security check failed. Please refresh and try again.');
    }

    if ((time() - $sessionStartedAt) < 3) {
        throw new RuntimeException('Please wait a moment and try again.');
    }
}

function api_pre_join_verify_turnstile(array $input): void
{
    $siteKey = env_value('TURNSTILE_SITE_KEY', '');
    $secret = env_value('TURNSTILE_SECRET_KEY', '');
    if ($siteKey === '' || $secret === '') {
        return;
    }

    $responseToken = api_string($input, 'cf-turnstile-response', 2048);
    if ($responseToken === '') {
        throw new RuntimeException('Security verification failed. Please try again.');
    }

    $postFields = http_build_query([
        'secret' => $secret,
        'response' => $responseToken,
        'remoteip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    ]);
    $verification = null;
    if (function_exists('curl_init')) {
        $curl = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        if ($curl) {
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            ]);
            $verification = curl_exec($curl);
            curl_close($curl);
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $postFields,
                'timeout' => 8,
            ],
        ]);
        $verification = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $context);
    }

    $decoded = is_string($verification) ? json_decode($verification, true) : null;
    if (!is_array($decoded) || empty($decoded['success'])) {
        throw new RuntimeException('Security verification failed. Please try again.');
    }
}

function api_pre_join_valid_name(string $name): bool
{
    $length = mb_strlen($name);
    if ($length < 2 || $length > 80) {
        return false;
    }

    return (bool) preg_match('/^[\p{L}\p{M}\s.\'-]+$/u', $name);
}

function api_pre_join_indian_mobile(string $phone): ?string
{
    $phone = normalize_phone_number($phone);
    if ($phone === null) {
        return null;
    }

    if (preg_match('/^\+91([6-9]\d{9})$/', $phone, $matches)) {
        return $matches[1];
    }

    if (preg_match('/^91([6-9]\d{9})$/', $phone, $matches)) {
        return $matches[1];
    }

    if (preg_match('/^[6-9]\d{9}$/', $phone)) {
        return $phone;
    }

    return null;
}

function api_pre_join_send_notifications(array $lead): void
{
    $supportEmail = app_support_email();
    $createdAt = trim((string) ($lead['created_at'] ?? date('Y-m-d h:i A T')));
    $adminBody = implode("\n", [
        'A new Vibely India pre-join lead has been captured.',
        '',
        'Name: ' . (string) ($lead['name'] ?? ''),
        'Phone: ' . (string) ($lead['phone'] ?? ''),
        'Email: ' . ((string) ($lead['email'] ?? '') !== '' ? (string) $lead['email'] : '-'),
        'Age: ' . (string) ($lead['age'] ?? ''),
        'Location: ' . (string) ($lead['location'] ?? ''),
        'Hear About Vibely India: ' . (string) ($lead['hear_about'] ?? ''),
        'IP Address: ' . (string) ($lead['ip_address'] ?? ''),
        'Created Time: ' . $createdAt,
    ]);

    try {
        app_send_email($supportEmail, '🚀 New Vibely India Pre-Join Lead', $adminBody, [
            'reply_to' => $supportEmail,
        ]);
    } catch (Throwable $e) {
        if (function_exists('log_application_event')) {
            log_application_event(null, 'pre_join.admin_email_failed', 'warning', [
                'lead_id' => (int) ($lead['id'] ?? 0),
                'error' => $e->getMessage(),
            ]);
        }
    }

    $leadEmail = trim((string) ($lead['email'] ?? ''));
    if ($leadEmail === '' || !filter_var($leadEmail, FILTER_VALIDATE_EMAIL)) {
        return;
    }

    $firstName = api_pre_join_first_name((string) ($lead['name'] ?? ''), $leadEmail);
    $userBody = implode("\n", [
        'Hi ' . $firstName . ',',
        '',
        'Thank you for joining Vibely India Early Access.',
        'You are officially on the early list now.',
        '',
        'We will share launch updates, city access announcements, and early invites as Vibely India gets closer to launch.',
        '',
        'Until then, thank you for being one of our early supporters.',
        '',
        'Warmly,',
        'Team Vibely India',
    ]);

    try {
        app_send_email($leadEmail, '💜 Welcome to Vibely India Early Access', $userBody, [
            'reply_to' => $supportEmail,
        ]);
    } catch (Throwable $e) {
        if (function_exists('log_application_event')) {
            log_application_event(null, 'pre_join.confirmation_email_failed', 'warning', [
                'lead_id' => (int) ($lead['id'] ?? 0),
                'error' => $e->getMessage(),
            ]);
        }
    }
}

function api_pre_join_first_name(string $name, string $email = ''): string
{
    $name = normalize_person_name($name);
    if ($name !== '') {
        $parts = preg_split('/\s+/u', $name) ?: [];
        $first = trim((string) ($parts[0] ?? ''));
        if ($first !== '') {
            return $first;
        }
    }

    $localPart = trim((string) strstr($email, '@', true));
    $localPart = preg_replace('/[^a-zA-Z]+/', ' ', $localPart) ?? '';
    $localPart = normalize_person_name($localPart);
    if ($localPart !== '') {
        $parts = preg_split('/\s+/u', $localPart) ?: [];
        $first = trim((string) ($parts[0] ?? ''));
        if ($first !== '') {
            return $first;
        }
    }

    return 'there';
}
