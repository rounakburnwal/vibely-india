<?php

function api_send(array $payload, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
    }

    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function api_success(string $message = 'OK', array $data = [], int $status = 200): void
{
    api_send([
        'success' => true,
        'message' => $message,
        'data' => (object) $data,
    ], $status);
}

function api_error(string $message, int $status = 400, array $errors = [], ?string $code = null): void
{
    $code ??= match (true) {
        $status === 401 => 'unauthorized',
        $status === 402 => 'premium_required',
        $status === 404 => 'not_found',
        $status === 409 => 'validation_error',
        $status === 422 => 'validation_error',
        $status >= 500 => 'server_error',
        default => 'validation_error',
    };

    api_send([
        'success' => false,
        'message' => $message,
        'code' => $code,
        'errors' => (object) $errors,
    ], $status);
}

function api_safe_error_message(string $message, string $fallback = 'Something went wrong. Please try again.'): string
{
    $message = trim($message);
    if ($message === '') {
        return $fallback;
    }

    $unsafeNeedles = [
        'SQLSTATE',
        'PDOException',
        'mysqli',
        'Stack trace',
        '#0 ',
        'C:\\',
        '/home/',
        '/var/',
        'APP_ROOT',
        '.php',
        'vendor\\',
        'src\\',
        'includes\\',
        'config\\',
        'database\\',
        'merchant_salt',
        'password_hash',
    ];
    foreach ($unsafeNeedles as $needle) {
        if (stripos($message, $needle) !== false) {
            return $fallback;
        }
    }

    return $message;
}

function api_log_internal_error(Throwable $e, string $context): string
{
    $debugId = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    if (!function_exists('log_security_event')) {
        error_log('Vibely API ' . $context . ' [' . $debugId . ']: ' . $e->getMessage());
        return $debugId;
    }

    log_security_event(null, 'api_internal_error', [
        'debug_id' => $debugId,
        'context' => $context,
        'type' => get_class($e),
        'message' => $e->getMessage(),
    ]);

    return $debugId;
}

function api_premium_required(string $message = 'Upgrade to Spark to unlock this feature.', string $featureKey = ''): void
{
    api_send([
        'success' => false,
        'message' => $message,
        'code' => 'premium_required',
        'errors' => (object) [
            'feature' => $featureKey,
            'upgrade_plan' => 'spark_weekly',
        ],
    ], 402);
}

function api_input(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input') ?: '';
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Send valid JSON.');
        }

        return $decoded;
    }

    return $_POST;
}

function api_string(array $input, string $key, int $max = 255): string
{
    return mb_substr(trim((string) ($input[$key] ?? '')), 0, $max);
}

function api_int(array $input, string $key): int
{
    return (int) ($input[$key] ?? 0);
}

function api_premium_status_payload(int $userId): array
{
    $subscription = get_active_subscription($userId);
    $planKey = user_plan_key($userId);

    return [
        'is_premium' => $subscription !== null,
        'active_plan_key' => $subscription ? $planKey : null,
        'active_plan_name' => $subscription['name'] ?? null,
        'premium_expires_at' => $subscription['end_date'] ?? null,
        'premium_badge' => premium_badge_for_user($userId),
        'available_features' => user_available_features($userId),
    ];
}

function api_public_user(array $user): array
{
    $profile = profile_for_user((int) $user['id']);
    $completion = api_profile_completion((int) $user['id']);

    return array_merge([
        'id' => (int) $user['id'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'role' => $user['role'],
        'account_status' => $user['account_status'],
        'is_verified' => (bool) $user['is_verified'],
        'premium_plan' => $user['premium_plan'],
        'premium_until' => $user['premium_until'],
        'free_likes_remaining' => (int) $user['free_likes_remaining'],
        'profile_complete' => $completion['complete'],
        'profile_completion' => $completion,
        'profile' => $profile ? api_profile_payload($profile, (int) $user['id']) : null,
    ], api_premium_status_payload((int) $user['id']));
}

function api_profile_payload(array $profile, int $userId): array
{
    $photos = array_map('api_photo_payload', profile_photos_for_user($userId));
    $completion = api_profile_completion($userId);
    $verification = api_verification_payload($userId);
    $prompts = array_map(
        fn (array $row): array => [
            'prompt' => $row['prompt'],
            'answer' => $row['answer'],
        ],
        prompt_answers_for_user($userId)
    );

    return [
        'user_id' => (int) $userId,
        'name' => $profile['name'] ?? '',
        'age' => (int) ($profile['age'] ?? 0),
        'date_of_birth' => $profile['date_of_birth'] ?? null,
        'gender' => $profile['gender'] ?? '',
        'interested_in' => $profile['interested_in'] ?? default_interested_in_for_gender((string) ($profile['gender'] ?? '')),
        'city' => $profile['city'] ?? '',
        'bio' => $profile['bio'] ?? '',
        'distance_km' => (int) ($profile['distance_km'] ?? 25),
        'interests' => json_list($profile['interests_json'] ?? null),
        'dating_intention' => $profile['dating_intention'] ?? '',
        'is_complete' => $completion['complete'],
        'completion' => $completion,
        'is_visible' => (bool) ($profile['is_visible'] ?? true),
        'premium_badge' => premium_badge_for_user($userId),
        'verification' => $verification,
        'photos' => $photos,
        'prompts' => $prompts,
    ];
}

function api_profile_completion(int $userId): array
{
    $profile = profile_for_user($userId);
    if (!$profile) {
        return [
            'complete' => false,
            'missing' => ['basic_details', 'dating_intention', 'interests', 'photos', 'prompts', 'verification'],
        ];
    }

    $interests = json_list($profile['interests_json'] ?? null);
    $photos = profile_photos_for_user($userId);
    $prompts = prompt_answers_for_user($userId);
    $verification = api_verification_payload($userId);
    $missing = [];

    if (trim((string) ($profile['name'] ?? '')) === ''
        || trim((string) ($profile['gender'] ?? '')) === ''
        || trim((string) ($profile['city'] ?? '')) === ''
        || (int) ($profile['age'] ?? 0) < 18
    ) {
        $missing[] = 'basic_details';
    }
    if (trim((string) ($profile['dating_intention'] ?? '')) === '') {
        $missing[] = 'dating_intention';
    }
    if (count($interests) < 3) {
        $missing[] = 'interests';
    }
    if (count($photos) < 2) {
        $missing[] = 'photos';
    }
    if (count(array_filter($prompts, fn (array $prompt): bool => trim((string) ($prompt['answer'] ?? '')) !== '')) < 3) {
        $missing[] = 'prompts';
    }
    if (!in_array($verification['status'] ?? 'not_submitted', ['pending', 'approved'], true)) {
        $missing[] = 'verification';
    }

    return [
        'complete' => $missing === [],
        'missing' => $missing,
        'photo_count' => count($photos),
        'prompt_count' => count($prompts),
        'interest_count' => count($interests),
    ];
}

function api_sync_profile_completion(int $userId): array
{
    $completion = api_profile_completion($userId);
    execute_query(
        'UPDATE profiles SET is_complete = ?, updated_at = NOW() WHERE user_id = ?',
        [$completion['complete'] ? 1 : 0, $userId]
    );

    return api_profile_completion($userId);
}

function api_verification_payload(int $userId): array
{
    $verification = fetch_one(
        'SELECT status, created_at FROM verification_requests WHERE user_id = ? ORDER BY id DESC LIMIT 1',
        [$userId]
    );
    if ($verification) {
        return [
            'status' => (string) ($verification['status'] ?? 'pending'),
            'created_at' => $verification['created_at'] ?? null,
        ];
    }

    $user = fetch_one('SELECT is_verified FROM users WHERE id = ? LIMIT 1', [$userId]);

    return [
        'status' => !empty($user['is_verified']) ? 'approved' : 'not_submitted',
        'created_at' => null,
    ];
}

function api_photo_payload(array $photo): array
{
    return [
        'id' => (int) $photo['id'],
        'url' => upload_url($photo['path']),
        'thumbnail_url' => !empty($photo['thumbnail_path']) ? upload_url($photo['thumbnail_path']) : upload_url($photo['path']),
        'moderation_status' => $photo['moderation_status'] ?? 'pending',
        'is_primary' => (bool) $photo['is_primary'],
    ];
}

function api_discover_profile_payload(?array $profile): ?array
{
    if (!$profile) {
        return null;
    }

    $userId = (int) $profile['user_id'];
    $photo = profile_photo_for_user($userId);
    $photos = profile_photos_for_user($userId, true);
    $primaryPhoto = $photo ? api_photo_payload($photo) : null;
    $distanceKm = (int) ($profile['distance_km'] ?? 0);
    $visibilityScore = isset($profile['visibility_score'])
        ? (float) $profile['visibility_score']
        : discover_visibility_weight_for_plan($profile['active_plan_key'] ?? user_plan_key($userId), !empty($profile['boost_until']));

    return [
        'user_id' => $userId,
        'name' => $profile['name'] ?? 'Vibely member',
        'age' => (int) ($profile['age'] ?? 0),
        'city' => $profile['city'] ?? '',
        'location' => $profile['city'] ?? '',
        'gender' => $profile['gender'] ?? null,
        'interested_in' => $profile['interested_in'] ?? default_interested_in_for_gender((string) ($profile['gender'] ?? '')),
        'bio' => $profile['bio'] ?? '',
        'dating_intention' => $profile['dating_intention'] ?? '',
        'distance_km' => $distanceKm,
        'distance_text' => $distanceKm > 0 ? $distanceKm . ' km away' : null,
        'is_verified' => (bool) $profile['is_verified'],
        'premium_plan' => $profile['premium_plan'] ?? 'free',
        'premium_badge' => premium_badge_for_user($userId),
        'compatibility_score' => null,
        'is_boosted' => !empty($profile['boost_until']),
        'boost_expires_at' => $profile['boost_until'] ?? null,
        'visibility_score' => $visibilityScore,
        'interests' => json_list($profile['interests_json'] ?? null),
        'primary_photo_url' => $primaryPhoto['url'] ?? null,
        'photo' => $primaryPhoto,
        'photos' => array_map('api_photo_payload', $photos),
        'prompts' => array_map(
            fn (array $row): array => ['prompt' => $row['prompt'], 'answer' => $row['answer']],
            prompt_answers_for_user($userId)
        ),
    ];
}
