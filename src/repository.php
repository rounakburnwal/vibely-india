<?php

if (!function_exists('column_exists')) {
    function column_exists(string $table, string $column): bool
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) {
            return false;
        }

        try {
            $statement = db()->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1');
            $statement->execute([$table, $column]);
            return (bool) $statement->fetch();
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('table_exists')) {
    function table_exists(string $table): bool
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return false;
        }

        try {
            $statement = db()->prepare('SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
            $statement->execute([$table]);
            return (bool) $statement->fetch();
        } catch (Throwable $e) {
            return false;
        }
    }
}

function find_user_by_login(string $login): ?array
{
    $login = normalize_login_identifier($login);
    return fetch_one(
        'SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1',
        [$login, $login]
    );
}

function create_user(?string $email, ?string $phone, string $password): int
{
    if (!app_setting_bool('registration_open')) {
        throw new RuntimeException('Registration is temporarily closed.');
    }

    $email = normalize_email_address($email);
    $phone = normalize_phone_number($phone);

    if (!$email && !$phone) {
        throw new RuntimeException('Add an email or phone number.');
    }

    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Enter a valid email address.');
    }
    if ($phone && !is_valid_phone_number($phone)) {
        throw new RuntimeException('Enter a valid phone number.');
    }

    $existing = fetch_one(
        'SELECT id FROM users WHERE (email IS NOT NULL AND email = ?) OR (phone IS NOT NULL AND phone = ?) LIMIT 1',
        [$email, $phone]
    );

    if ($existing) {
        throw new RuntimeException('An account already exists with those details.');
    }

    execute_query(
        'INSERT INTO users (email, phone, password_hash, role, account_status, free_likes_remaining, last_like_reset, created_at) VALUES (?, ?, ?, "member", "pending_verification", 8, ?, NOW())',
        [$email ?: null, $phone ?: null, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d')]
    );

    return last_insert_id();
}

function normalize_email_address(?string $email): ?string
{
    $email = trim((string) $email);
    if ($email === '') {
        return null;
    }

    return mb_strtolower($email);
}

function normalize_phone_number(?string $phone): ?string
{
    $phone = trim((string) $phone);
    if ($phone === '') {
        return null;
    }

    $phone = preg_replace('/[\s\-\(\)]/', '', $phone) ?: $phone;
    return $phone;
}

function is_valid_phone_number(?string $phone): bool
{
    $phone = normalize_phone_number($phone);
    if ($phone === null) {
        return false;
    }

    return (bool) preg_match('/^[6-9]\d{9}$/', $phone)
        || (bool) preg_match('/^\+[1-9]\d{7,14}$/', $phone);
}

function normalize_login_identifier(string $login): string
{
    $login = trim($login);
    if ($login === '') {
        return '';
    }

    if (str_contains($login, '@')) {
        return mb_strtolower($login);
    }

    return normalize_phone_number($login) ?? $login;
}

function profile_for_user(int $userId): ?array
{
    return fetch_one('SELECT * FROM profiles WHERE user_id = ?', [$userId]);
}

function profile_photo_for_user(int $userId, bool $approvedOnly = true): ?array
{
    $where = $approvedOnly ? ' AND moderation_status = "approved"' : '';
    return fetch_one(
        'SELECT * FROM profile_images WHERE user_id = ?' . $where . ' ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1',
        [$userId]
    );
}

function profile_photos_for_user(int $userId, bool $approvedOnly = false): array
{
    $where = $approvedOnly ? ' AND moderation_status = "approved"' : '';
    return fetch_all(
        'SELECT * FROM profile_images WHERE user_id = ?' . $where . ' ORDER BY is_primary DESC, sort_order ASC, id ASC',
        [$userId]
    );
}

function canonical_gender(string $gender): string
{
    $normalized = strtolower(trim($gender));
    return match ($normalized) {
        'male', 'man' => 'male',
        'female', 'woman' => 'female',
        default => 'other',
    };
}

function default_interested_in_for_gender(string $gender): string
{
    return match (canonical_gender($gender)) {
        'male' => 'female',
        'female' => 'male',
        default => 'everyone',
    };
}

function normalize_interested_in(?string $interestedIn, string $gender): string
{
    $normalized = strtolower(trim((string) $interestedIn));
    if (in_array($normalized, ['male', 'female', 'everyone'], true)) {
        return $normalized;
    }

    return default_interested_in_for_gender($gender);
}

function prompt_answers_for_user(int $userId): array
{
    return fetch_all(
        'SELECT * FROM prompt_answers WHERE user_id = ? ORDER BY id ASC',
        [$userId]
    );
}

function save_profile(int $userId, array $data): void
{
    $normalized = validate_profile_data($data);

    $params = [
        $normalized['name'],
        $normalized['date_of_birth'],
        $normalized['age'],
        $normalized['gender'],
        $normalized['interested_in'],
        $normalized['city'],
        $normalized['bio'],
        $normalized['distance_km'],
        json_encode($normalized['interests']),
        $normalized['dating_intention'],
        1,
        $userId,
    ];

    $exists = profile_for_user($userId);
    if ($exists) {
        execute_query(
            'UPDATE profiles SET name = ?, date_of_birth = ?, age = ?, gender = ?, interested_in = ?, city = ?, bio = ?, distance_km = ?, interests_json = ?, dating_intention = ?, is_complete = ?, updated_at = NOW() WHERE user_id = ?',
            $params
        );
    } else {
        execute_query(
            'INSERT INTO profiles (name, date_of_birth, age, gender, interested_in, city, bio, distance_km, interests_json, dating_intention, is_complete, user_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
            $params
        );
    }

    execute_query('UPDATE users SET account_status = "active", updated_at = NOW() WHERE id = ? AND account_status = "pending_verification"', [$userId]);
    save_prompt_answers($userId, (array) ($data['prompts'] ?? []));
    inspect_profile_for_moderation($userId, $data);
}

function validate_profile_data(array $data): array
{
    $dob = trim((string) ($data['date_of_birth'] ?? ''));
    $age = age_from_dob($dob);
    $minimumAge = max(18, app_setting_int('minimum_age'));
    if ($age < $minimumAge) {
        throw new RuntimeException('Vibely is only available for users ' . $minimumAge . ' and above.');
    }

    $required = ['name', 'gender', 'city', 'dating_intention'];
    foreach ($required as $field) {
        if (trim((string) ($data[$field] ?? '')) === '') {
            throw new RuntimeException('Please complete every required profile field.');
        }
    }

    $interests = array_values(array_filter((array) ($data['interests'] ?? [])));
    if (count($interests) < 2) {
        throw new RuntimeException('Choose at least two interests.');
    }

    $promptCount = count(array_filter((array) ($data['prompts'] ?? []), fn ($answer): bool => trim((string) $answer) !== ''));
    if ($promptCount < 3) {
        throw new RuntimeException('Answer at least three prompts.');
    }

    $city = normalize_city_name((string) ($data['city'] ?? ''));
    $name = normalize_person_name((string) ($data['name'] ?? ''));

    return [
        'name' => $name,
        'date_of_birth' => $dob,
        'age' => $age,
        'gender' => trim((string) $data['gender']),
        'interested_in' => normalize_interested_in($data['interested_in'] ?? null, (string) $data['gender']),
        'city' => $city,
        'bio' => trim((string) ($data['bio'] ?? '')),
        'distance_km' => (int) ($data['distance_km'] ?? 25),
        'interests' => $interests,
        'dating_intention' => trim((string) $data['dating_intention']),
    ];
}

function save_prompt_answers(int $userId, array $answers): void
{
    execute_query('DELETE FROM prompt_answers WHERE user_id = ?', [$userId]);
    foreach ($answers as $prompt => $answer) {
        $answer = trim((string) $answer);
        if ($answer === '') {
            continue;
        }
        execute_query(
            'INSERT INTO prompt_answers (user_id, prompt, answer, created_at) VALUES (?, ?, ?, NOW())',
            [$userId, $prompt, $answer]
        );
    }
}

function save_uploaded_photo(int $userId, array $file, bool $primary = false): ?string
{
    global $config;

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Photo upload failed. Please try again.');
    }

    $maxBytes = (int) ($config['security']['max_upload_bytes'] ?? (10 * 1024 * 1024));
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Photos must be ' . round($maxBytes / 1024 / 1024) . 'MB or smaller.');
    }

    $imageInfo = getimagesize($file['tmp_name']);
    if (!$imageInfo) {
        throw new RuntimeException('Upload a valid image file.');
    }

    $mime = $imageInfo['mime'] ?? mime_content_type($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Upload a JPG, PNG, or WebP photo.');
    }

    $uploadHash = hash_file('sha256', $file['tmp_name']);
    $duplicate = fetch_one('SELECT id FROM profile_images WHERE user_id = ? AND upload_hash = ? LIMIT 1', [$userId, $uploadHash]);
    if ($duplicate) {
        throw new RuntimeException('That photo is already on your profile.');
    }

    ensure_directory(APP_ROOT . '/uploads/profiles');
    ensure_directory(APP_ROOT . '/uploads/profiles/thumbs');
    $name = 'uploads/profiles/user-' . $userId . '-' . bin2hex(random_bytes(8)) . '.jpg';
    $thumbnail = 'uploads/profiles/thumbs/user-' . $userId . '-' . bin2hex(random_bytes(8)) . '.jpg';
    $destination = APP_ROOT . '/' . $name;
    $optimized = optimize_uploaded_image($file['tmp_name'], $mime, $destination);
    if (!$optimized) {
        throw new RuntimeException('Could not save uploaded photo.');
    }
    optimize_uploaded_image($file['tmp_name'], $mime, APP_ROOT . '/' . $thumbnail, 420, 78);

    $count = (int) fetch_one('SELECT COUNT(*) AS total FROM profile_images WHERE user_id = ?', [$userId])['total'];
    execute_query(
        'INSERT INTO profile_images (user_id, path, upload_hash, thumbnail_path, original_name, mime_type, width, height, file_size, moderation_status, is_primary, sort_order, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "pending", ?, ?, NOW())',
        [
            $userId,
            $name,
            $uploadHash,
            $thumbnail,
            substr((string) ($file['name'] ?? 'profile-photo'), 0, 190),
            'image/jpeg',
            $optimized['width'],
            $optimized['height'],
            $optimized['size'],
            $primary || $count === 0 ? 1 : 0,
            $count + 1,
        ]
    );
    $imageId = last_insert_id();
    execute_query(
        'INSERT INTO photo_moderation (image_id, user_id, status, created_at, updated_at) VALUES (?, ?, "pending", NOW(), NOW())',
        [$imageId, $userId]
    );

    return $name;
}

function save_verification_request(int $userId, ?array $file): void
{
    $path = null;
    if ($file && (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
        $path = save_uploaded_verification($userId, $file);
    }

    execute_query(
        'INSERT INTO verification_requests (user_id, selfie_path, status, created_at) VALUES (?, ?, "pending", NOW())',
        [$userId, $path]
    );
}

function save_uploaded_verification(int $userId, array $file): string
{
    global $config;

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Verification upload failed.');
    }

    $maxBytes = (int) ($config['security']['max_upload_bytes'] ?? (10 * 1024 * 1024));
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Verification photo must be ' . round($maxBytes / 1024 / 1024) . 'MB or smaller.');
    }

    $imageInfo = getimagesize($file['tmp_name']);
    if (!$imageInfo) {
        throw new RuntimeException('Upload a valid selfie image.');
    }

    $mime = $imageInfo['mime'] ?? mime_content_type($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Upload a JPG, PNG, or WebP selfie.');
    }

    ensure_directory(APP_ROOT . '/storage/verification');
    $name = 'storage/verification/user-' . $userId . '-' . bin2hex(random_bytes(8)) . '.jpg';
    if (!optimize_uploaded_image($file['tmp_name'], $mime, APP_ROOT . '/' . $name, 1400, 82)) {
        throw new RuntimeException('Could not save verification selfie.');
    }

    return $name;
}

function ensure_directory(string $path): void
{
    if (!is_dir($path) && !mkdir($path, 0755, true) && !is_dir($path)) {
        throw new RuntimeException('Storage is not writable.');
    }
}

function next_discover_profile(int $userId, array $filters = []): ?array
{
    $viewerProfile = profile_for_user($userId);
    $filterCity = trim((string) ($filters['city'] ?? ''));
    $viewerCity = trim((string) ($viewerProfile['city'] ?? ''));
    $interestedIn = normalize_interested_in($viewerProfile['interested_in'] ?? null, (string) ($viewerProfile['gender'] ?? ''));
    $hasAdvancedFilters = user_has_feature($userId, 'advanced_filters');
    $hasLocationCoordinates = column_exists('profiles', 'latitude') && column_exists('profiles', 'longitude');
    $distanceFilterKm = isset($filters['distance']) && $filters['distance'] !== ''
        ? max(1, min(500, (int) $filters['distance']))
        : null;
    $excludeUserIds = array_values(array_unique(array_filter(
        array_map('intval', (array) ($filters['exclude_user_ids'] ?? [])),
        static fn(int $id): bool => $id > 0 && $id !== $userId
    )));

    $where = [
        'u.id <> ?',
        'p.is_complete = 1',
        'p.is_visible = 1',
        'p.age >= 18',
        'u.account_status = "active"',
        'u.id NOT IN (SELECT target_user_id FROM likes WHERE actor_user_id = ?)',
        'u.id NOT IN (SELECT blocked_user_id FROM user_blocks WHERE blocker_user_id = ? AND status = "active")',
        'u.id NOT IN (SELECT blocker_user_id FROM user_blocks WHERE blocked_user_id = ? AND status = "active")',
    ];
    $params = [$userId, $userId, $userId, $userId];

    if ($excludeUserIds !== []) {
        $where[] = 'u.id NOT IN (' . implode(', ', array_fill(0, count($excludeUserIds), '?')) . ')';
        $params = array_merge($params, $excludeUserIds);
    }

    if ($interestedIn === 'male') {
        $where[] = 'LOWER(TRIM(p.gender)) IN ("male", "man")';
    } elseif ($interestedIn === 'female') {
        $where[] = 'LOWER(TRIM(p.gender)) IN ("female", "woman")';
    }

    if ($filterCity !== '') {
        $where[] = 'LOWER(TRIM(p.city)) = ?';
        $params[] = mb_strtolower(normalize_city_name($filterCity), 'UTF-8');
    }

    if ($hasAdvancedFilters) {
        if (!empty($filters['min_age'])) {
            $where[] = 'p.age >= ?';
            $params[] = (int) $filters['min_age'];
        }
        if (!empty($filters['max_age'])) {
            $where[] = 'p.age <= ?';
            $params[] = (int) $filters['max_age'];
        }
        if (!empty($filters['gender'])) {
            $where[] = 'LOWER(TRIM(p.gender)) = ?';
            $params[] = mb_strtolower(trim((string) $filters['gender']), 'UTF-8');
        }
        if (!empty($filters['interest'])) {
            $normalizedInterest = normalize_interest_keyword((string) $filters['interest']);
            if ($normalizedInterest !== '') {
                $where[] = 'LOWER(CAST(COALESCE(p.interests_json, JSON_ARRAY()) AS CHAR CHARACTER SET utf8mb4)) LIKE ?';
                $params[] = '%' . json_encode($normalizedInterest, JSON_UNESCAPED_UNICODE) . '%';
            }
        }
        if (!empty($filters['verified_only'])) {
            $where[] = 'u.is_verified = 1';
        }
        if ($distanceFilterKm !== null && $hasLocationCoordinates) {
            $viewerLatitude = isset($viewerProfile['latitude']) ? (float) $viewerProfile['latitude'] : null;
            $viewerLongitude = isset($viewerProfile['longitude']) ? (float) $viewerProfile['longitude'] : null;
            if ($viewerLatitude !== null && $viewerLongitude !== null && $viewerLatitude !== 0.0 && $viewerLongitude !== 0.0) {
                $where[] = '(6371 * ACOS(LEAST(1, GREATEST(-1,
                    COS(RADIANS(?)) * COS(RADIANS(p.latitude)) * COS(RADIANS(p.longitude) - RADIANS(?)) +
                    SIN(RADIANS(?)) * SIN(RADIANS(p.latitude))
                )))) <= ?';
                $params[] = $viewerLatitude;
                $params[] = $viewerLongitude;
                $params[] = $viewerLatitude;
                $params[] = $distanceFilterKm;
                $where[] = 'p.latitude IS NOT NULL';
                $where[] = 'p.longitude IS NOT NULL';
            }
        }
        if (!empty($filters['recently_active'])) {
            $where[] = 'u.last_active_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)';
        }
    }

    return fetch_one(
        'SELECT u.id AS user_id, u.is_verified, u.premium_plan, p.*,
                boost.expires_at AS boost_until,
                active_plan.slug AS active_plan_key,
                CASE
                    WHEN active_plan.slug = "aura_3months" AND boost.id IS NOT NULL THEN 2.50
                    WHEN active_plan.slug IN ("aura_3months", "elite", "premium_1m", "premium_3m", "premium_6m") THEN 1.50
                    WHEN active_plan.slug = "prime_monthly" THEN 1.20
                    WHEN active_plan.slug IN ("spark_weekly", "plus") THEN 1.05
                    ELSE 1.00
                END AS visibility_score
         FROM users u
         INNER JOIN profiles p ON p.user_id = u.id
         LEFT JOIN user_subscriptions active_sub ON active_sub.user_id = u.id
           AND active_sub.status = "active"
           AND active_sub.start_date <= NOW()
           AND active_sub.end_date >= NOW()
         LEFT JOIN subscription_plans active_plan ON active_plan.id = active_sub.plan_id
         LEFT JOIN profile_boosts boost ON boost.user_id = u.id
           AND boost.subscription_id = active_sub.id
           AND boost.status = "active"
           AND boost.expires_at > NOW()
           AND active_plan.slug = "aura_3months"
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY visibility_score DESC,
                  CASE WHEN p.city = ? THEN 0 ELSE 1 END,
                  u.is_verified DESC,
                  u.last_active_at DESC,
                  u.created_at DESC
         LIMIT 1',
        array_merge($params, [$viewerCity])
    );
}

function public_profile(int $userId): ?array
{
    return fetch_one(
        'SELECT u.id AS user_id, u.is_verified, u.premium_plan, u.last_active_at, p.*,
                boost.expires_at AS boost_until,
                active_plan.slug AS active_plan_key
         FROM users u
         INNER JOIN profiles p ON p.user_id = u.id
         LEFT JOIN user_subscriptions active_sub ON active_sub.user_id = u.id
           AND active_sub.status = "active"
           AND active_sub.start_date <= NOW()
           AND active_sub.end_date >= NOW()
         LEFT JOIN subscription_plans active_plan ON active_plan.id = active_sub.plan_id
         LEFT JOIN profile_boosts boost ON boost.user_id = u.id
           AND boost.subscription_id = active_sub.id
           AND boost.status = "active"
           AND boost.expires_at > NOW()
           AND active_plan.slug = "aura_3months"
         WHERE u.id = ? AND u.account_status = "active" AND p.is_visible = 1 AND p.is_complete = 1',
        [$userId]
    );
}

function record_like_action(int $actorId, int $targetId, string $action): ?int
{
    if (!in_array($action, ['like', 'pass', 'super_like'], true)) {
        throw new RuntimeException('Choose a valid action.');
    }

    if ($actorId === $targetId) {
        throw new RuntimeException('You cannot match with yourself.');
    }

    $actor = fetch_one('SELECT * FROM users WHERE id = ?', [$actorId]);
    if (!$actor) {
        throw new RuntimeException('Account not found.');
    }

    $target = fetch_one(
        'SELECT users.id
         FROM users
         INNER JOIN profiles ON profiles.user_id = users.id
         WHERE users.id = ? AND users.account_status = "active" AND profiles.is_complete = 1 AND profiles.is_visible = 1',
        [$targetId]
    );
    if (!$target) {
        throw new RuntimeException('That profile is no longer available.');
    }

    $blocked = fetch_one(
        'SELECT id FROM user_blocks
         WHERE status = "active"
           AND ((blocker_user_id = ? AND blocked_user_id = ?) OR (blocker_user_id = ? AND blocked_user_id = ?))
         LIMIT 1',
        [$actorId, $targetId, $targetId, $actorId]
    );
    if ($blocked) {
        throw new RuntimeException('That profile is not available.');
    }

    $existing = fetch_one(
        'SELECT action FROM likes WHERE actor_user_id = ? AND target_user_id = ?',
        [$actorId, $targetId]
    );

    if ($action === 'like' && (($existing['action'] ?? null) !== 'like')) {
        $limit = like_limit_status($actorId);
        if (!$limit['allowed']) {
            throw new RuntimeException($limit['message']);
        }
    }

    if ($action === 'super_like' && (($existing['action'] ?? null) === 'super_like')) {
        throw new RuntimeException('You already sent a Super Like to this profile.');
    }

    execute_query(
        'INSERT INTO likes (actor_user_id, target_user_id, action, created_at)
         VALUES (?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE action = VALUES(action), created_at = NOW()',
        [$actorId, $targetId, $action]
    );

    $isPositiveAction = in_array($action, ['like', 'super_like'], true);
    $wasPositiveAction = in_array($existing['action'] ?? null, ['like', 'super_like'], true);
    if ($isPositiveAction) {
        if ($action === 'like') {
            consume_like_credit($actorId, $existing['action'] ?? null);
        }
        track_event($actorId, $action === 'super_like' ? 'super_likes_sent' : 'likes_sent', ['target_user_id' => $targetId]);
    }

    if (!$isPositiveAction) {
        return null;
    }

    $reciprocal = fetch_one(
        'SELECT id FROM likes WHERE actor_user_id = ? AND target_user_id = ? AND action IN ("like", "super_like")',
        [$targetId, $actorId]
    );

    if (!$reciprocal) {
        if (!$wasPositiveAction) {
            create_notification(
                $targetId,
                $actorId,
                'profile_liked',
                $action === 'super_like' ? 'Someone sent you a Super Like' : 'Someone liked your profile',
                'Open Likes to see who noticed your vibe.',
                'likes'
            );
        }
        return null;
    }

    $one = min($actorId, $targetId);
    $two = max($actorId, $targetId);
    $created = execute_query(
        'INSERT IGNORE INTO matches (user_one_id, user_two_id, created_at) VALUES (?, ?, NOW())',
        [$one, $two]
    );

    $match = fetch_one(
        'SELECT id FROM matches WHERE user_one_id = ? AND user_two_id = ?',
        [$one, $two]
    );

    if ($match && $created > 0) {
        $actorProfile = profile_for_user($actorId);
        $targetProfile = profile_for_user($targetId);
        $actorFirstName = first_name_for_notification((string) ($actorProfile['name'] ?? 'your match'));
        $targetFirstName = first_name_for_notification((string) ($targetProfile['name'] ?? 'your match'));
        create_notification($actorId, $targetId, 'new_match', "It's a vibe 💜", 'You matched with ' . $targetFirstName, 'chat', ['id' => (int) $match['id'], 'match_id' => (int) $match['id'], 'user_id' => $targetId]);
        create_notification($targetId, $actorId, 'new_match', "It's a vibe 💜", 'You matched with ' . $actorFirstName, 'chat', ['id' => (int) $match['id'], 'match_id' => (int) $match['id'], 'user_id' => $actorId]);
        track_event($actorId, 'matches_created', ['match_id' => (int) $match['id'], 'target_user_id' => $targetId]);
    }

    return $match ? (int) $match['id'] : null;
}

function record_super_like_action(int $actorId, int $targetId): ?int
{
    if (!user_has_feature($actorId, 'super_likes')) {
        throw new RuntimeException('Upgrade to Prime to send Super Likes.');
    }

    $existing = fetch_one(
        'SELECT action FROM likes WHERE actor_user_id = ? AND target_user_id = ?',
        [$actorId, $targetId]
    );
    if (($existing['action'] ?? null) === 'super_like') {
        throw new RuntimeException('You already sent a Super Like to this profile.');
    }

    $limit = super_like_limit_status($actorId);
    if (!$limit['allowed']) {
        throw new RuntimeException($limit['message']);
    }

    $matchId = record_like_action($actorId, $targetId, 'super_like');
    consume_super_like_credit($actorId);

    return $matchId;
}

function match_for_user(int $matchId, int $userId): ?array
{
    $match = fetch_one('SELECT * FROM matches WHERE id = ? AND (user_one_id = ? OR user_two_id = ?)', [$matchId, $userId, $userId]);
    if (!$match) {
        return null;
    }
    $otherId = (int) $match['user_one_id'] === $userId ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
    $match['is_blocked'] = users_are_blocked($userId, $otherId) ? 1 : 0;
    return $match;
}

function matches_for_user(int $userId): array
{
    $blockTable = block_relations_table();
    $blockWhere = '';
    $blockParams = [];
    if ($blockTable !== null) {
        $blockStatus = block_status_sql($blockTable);
        $blockWhere = '
           AND other_user.id NOT IN (SELECT blocked_user_id FROM ' . $blockTable . ' WHERE blocker_user_id = ?' . $blockStatus . ')
           AND other_user.id NOT IN (SELECT blocker_user_id FROM ' . $blockTable . ' WHERE blocked_user_id = ?' . $blockStatus . ')';
        $blockParams = [$userId, $userId];
    }
    $unreadReadCondition = column_exists('messages', 'read_at') ? 'read_at IS NULL' : '1 = 1';

    return fetch_all(
        'SELECT m.*,
                other_user.id AS other_user_id,
                COALESCE(NULLIF(TRIM(other_profile.name), ""), NULLIF(TRIM(other_user.email), ""), NULLIF(TRIM(other_user.phone), ""), "Vibely member") AS name,
                other_profile.age,
                other_profile.city,
                other_user.is_verified, other_user.premium_plan,
                img.path AS image_path,
                (SELECT body FROM messages WHERE match_id = m.id ORDER BY created_at DESC, id DESC LIMIT 1) AS last_message,
                (SELECT created_at FROM messages WHERE match_id = m.id ORDER BY created_at DESC, id DESC LIMIT 1) AS last_message_at,
                (SELECT COUNT(*) FROM messages WHERE match_id = m.id AND sender_user_id <> ? AND ' . $unreadReadCondition . ') AS unread_count
         FROM matches m
         INNER JOIN users other_user ON other_user.id = CASE WHEN m.user_one_id = ? THEN m.user_two_id ELSE m.user_one_id END
         LEFT JOIN profiles other_profile ON other_profile.user_id = other_user.id
         LEFT JOIN profile_images img ON img.id = (
             SELECT pi.id
             FROM profile_images pi
             WHERE pi.user_id = other_user.id
               AND pi.moderation_status != "rejected"
             ORDER BY (pi.moderation_status = "approved") DESC, pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
             LIMIT 1
         )
         WHERE (m.user_one_id = ? OR m.user_two_id = ?)
           AND (other_user.account_status IS NULL OR other_user.account_status NOT IN ("suspended", "deleted"))
           ' . $blockWhere . '
         ORDER BY COALESCE(last_message_at, m.created_at) DESC',
        array_merge([$userId, $userId, $userId, $userId], $blockParams)
    );
}

function unmatch_user(int $matchId, int $userId): void
{
    $match = match_for_user($matchId, $userId);
    if (!$match) {
        throw new RuntimeException('Match not found.');
    }

    $otherId = (int) $match['user_one_id'] === $userId ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
    execute_query(
        'DELETE FROM likes
         WHERE (actor_user_id = ? AND target_user_id = ?)
            OR (actor_user_id = ? AND target_user_id = ?)',
        [$userId, $otherId, $otherId, $userId]
    );
    execute_query('DELETE FROM matches WHERE id = ?', [$matchId]);
    track_event($userId, 'match_unmatched', ['match_id' => $matchId, 'other_user_id' => $otherId]);
}

function blocked_users_for_user(int $userId): array
{
    return fetch_all(
        'SELECT user_blocks.*, users.id AS blocked_user_id, users.is_verified, profiles.name, profiles.age, profiles.city,
                img.path AS image_path
         FROM user_blocks
         INNER JOIN users ON users.id = user_blocks.blocked_user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN profile_images img ON img.user_id = users.id AND img.is_primary = 1 AND img.moderation_status = "approved"
         WHERE user_blocks.blocker_user_id = ? AND user_blocks.status = "active"
         ORDER BY user_blocks.created_at DESC',
        [$userId]
    );
}

function paginated_messages_for_match(int $matchId, int $userId, ?int $beforeMessageId = null, int $limit = 30): array
{
    $match = match_for_user($matchId, $userId);
    if (!$match) {
        throw new RuntimeException('Match not found.');
    }

    $limit = max(1, min(5000, $limit));
    $params = [$matchId];
    $beforeClause = '';
    if ($beforeMessageId !== null && $beforeMessageId > 0) {
        $beforeClause = ' AND messages.id < ?';
        $params[] = $beforeMessageId;
    }

    $hasReplyColumn = column_exists('messages', 'reply_to_message_id');
    $replySelect = $hasReplyColumn
        ? 'replied.id AS reply_message_id,
                ' . message_column_expr('replied', 'message_type', 'reply_message_type', "'text'") . ',
                ' . message_column_expr('replied', 'body', 'reply_body', "''") . ',
                ' . message_column_expr('replied', 'media_path', 'reply_media_path') . ',
                replied.sender_user_id AS reply_sender_user_id,
                replied_profiles.name AS reply_sender_name'
        : 'NULL AS reply_message_id,
                "text" AS reply_message_type,
                "" AS reply_body,
                NULL AS reply_media_path,
                NULL AS reply_sender_user_id,
                NULL AS reply_sender_name';
    $replyJoin = $hasReplyColumn
        ? 'LEFT JOIN messages replied ON replied.id = messages.reply_to_message_id AND replied.match_id = messages.match_id
         LEFT JOIN profiles replied_profiles ON replied_profiles.user_id = replied.sender_user_id'
        : '';

    $rows = fetch_all(
        'SELECT messages.id,
                messages.match_id,
                messages.sender_user_id,
                ' . message_column_expr('messages', 'message_type', 'message_type', "'text'") . ',
                ' . message_column_expr('messages', 'body', 'body', "''") . ',
                ' . message_column_expr('messages', 'media_path', 'media_path') . ',
                ' . message_first_existing_column_expr('messages', ['media_mime', 'media_mime_type'], 'media_mime') . ',
                ' . message_column_expr('messages', 'media_width', 'media_width') . ',
                ' . message_column_expr('messages', 'media_height', 'media_height') . ',
                ' . message_first_existing_column_expr('messages', ['media_size', 'media_size_bytes'], 'media_size') . ',
                ' . message_column_expr('messages', 'media_duration_seconds', 'media_duration_seconds') . ',
                ' . message_column_expr('messages', 'waveform_samples_json', 'waveform_samples_json', "''") . ',
                ' . message_column_expr('messages', 'reply_to_message_id', 'reply_to_message_id') . ',
                ' . message_column_expr('messages', 'client_message_id', 'client_message_id') . ',
                ' . message_column_expr('messages', 'delivery_status', 'delivery_status', "'sent'") . ',
                ' . message_column_expr('messages', 'read_at', 'read_at') . ',
                messages.created_at,
                profiles.name,
                ' . $replySelect . '
         FROM messages
         LEFT JOIN profiles ON profiles.user_id = messages.sender_user_id
         ' . $replyJoin . '
         WHERE messages.match_id = ?' . $beforeClause . '
         ORDER BY messages.id DESC
         LIMIT ' . ($limit + 1),
        $params
    );

    $hasMore = count($rows) > $limit;
    if ($hasMore) {
        $rows = array_slice($rows, 0, $limit);
    }

    $rows = array_reverse($rows);
    $nextBeforeMessageId = null;
    if ($hasMore && !empty($rows)) {
        $nextBeforeMessageId = (int) $rows[0]['id'];
    }

    return [
        'messages' => $rows,
        'has_more' => $hasMore,
        'next_before_message_id' => $nextBeforeMessageId,
        'limit' => $limit,
    ];
}

function message_column_expr(string $alias, string $column, ?string $as = null, string $fallback = 'NULL'): string
{
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $alias) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $column)) {
        throw new RuntimeException('Invalid message query.');
    }

    $as ??= $column;
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $as)) {
        throw new RuntimeException('Invalid message query.');
    }

    return column_exists('messages', $column) ? $alias . '.' . $column . ' AS ' . $as : $fallback . ' AS ' . $as;
}

function message_first_existing_column_expr(string $alias, array $columns, string $as, string $fallback = 'NULL'): string
{
    foreach ($columns as $column) {
        if (column_exists('messages', (string) $column)) {
            return message_column_expr($alias, (string) $column, $as, $fallback);
        }
    }

    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $as)) {
        throw new RuntimeException('Invalid message query.');
    }

    return $fallback . ' AS ' . $as;
}

function insert_message_with_supported_columns(array $values): void
{
    $columns = [];
    $placeholders = [];
    $params = [];

    foreach ($values as $column => $value) {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', (string) $column)) {
            throw new RuntimeException('Invalid message request.');
        }
        if (!in_array($column, ['match_id', 'sender_user_id', 'body'], true) && !column_exists('messages', (string) $column)) {
            continue;
        }
        $columns[] = (string) $column;
        $placeholders[] = '?';
        $params[] = $value;
    }

    $columns[] = 'created_at';
    $placeholders[] = 'NOW()';

    execute_query('INSERT INTO messages (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')', $params);
}

function messages_for_match(int $matchId, int $userId): array
{
    return paginated_messages_for_match($matchId, $userId, null, 5000)['messages'];
}

function allowed_chat_reactions(): array
{
    return ['❤️', '😂', '😮', '😢', '😡', '👍'];
}

function message_reactions_for_message_ids(array $messageIds, int $viewerId): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $messageIds), fn (int $id): bool => $id > 0)));
    if ($ids === [] || !table_exists('message_reactions')) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $rows = fetch_all(
        'SELECT message_id,
                reaction,
                COUNT(*) AS total,
                SUM(CASE WHEN user_id = ? THEN 1 ELSE 0 END) AS mine
         FROM message_reactions
         WHERE message_id IN (' . $placeholders . ')
         GROUP BY message_id, reaction
         ORDER BY MIN(created_at) ASC',
        array_merge([$viewerId], $ids)
    );

    $result = [];
    foreach ($rows as $row) {
        $messageId = (int) $row['message_id'];
        $reaction = (string) $row['reaction'];
        $mine = (int) ($row['mine'] ?? 0) > 0;
        $result[$messageId] ??= [
            'items' => [],
            'my_reaction' => null,
        ];
        $result[$messageId]['items'][] = [
            'reaction' => $reaction,
            'count' => (int) $row['total'],
            'mine' => $mine,
        ];
        if ($mine) {
            $result[$messageId]['my_reaction'] = $reaction;
        }
    }

    return $result;
}

function reaction_payload_for_message(int $messageId, int $viewerId): array
{
    $payload = message_reactions_for_message_ids([$messageId], $viewerId);
    return $payload[$messageId] ?? [
        'items' => [],
        'my_reaction' => null,
    ];
}

function toggle_message_reaction(int $matchId, int $messageId, int $userId, string $reaction): array
{
    if (!table_exists('message_reactions')) {
        throw new RuntimeException('Database migration required: message reactions are not ready.');
    }

    $reaction = trim($reaction);
    if (!in_array($reaction, allowed_chat_reactions(), true)) {
        throw new RuntimeException('Choose a valid reaction.');
    }

    $match = match_for_user($matchId, $userId);
    if (!$match) {
        throw new RuntimeException('Chat not found.');
    }
    if (!empty($match['is_blocked'])) {
        throw new RuntimeException('This chat is no longer available.');
    }

    $message = fetch_one(
        'SELECT messages.id
         FROM messages
         INNER JOIN users ON users.id = messages.sender_user_id
         WHERE messages.id = ?
           AND messages.match_id = ?
           AND users.account_status = "active"
         LIMIT 1',
        [$messageId, $matchId]
    );
    if (!$message) {
        throw new RuntimeException('Message not found.');
    }

    $existing = fetch_one(
        'SELECT reaction FROM message_reactions WHERE message_id = ? AND user_id = ? LIMIT 1',
        [$messageId, $userId]
    );
    $removed = false;
    if ($existing && (string) $existing['reaction'] === $reaction) {
        execute_query('DELETE FROM message_reactions WHERE message_id = ? AND user_id = ?', [$messageId, $userId]);
        $removed = true;
    } else {
        execute_query(
            'INSERT INTO message_reactions (message_id, user_id, reaction, created_at, updated_at)
             VALUES (?, ?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE reaction = VALUES(reaction), updated_at = NOW()',
            [$messageId, $userId, $reaction]
        );
    }

    $payload = reaction_payload_for_message($messageId, $userId);
    return [
        'message_id' => $messageId,
        'reactions' => $payload['items'],
        'my_reaction' => $payload['my_reaction'],
        'removed' => $removed,
    ];
}

function mark_messages_seen(int $matchId, int $viewerId): void
{
    if (!column_exists('messages', 'read_at')) {
        return;
    }

    $deliveryUpdate = column_exists('messages', 'delivery_status') ? ', delivery_status = "seen"' : '';
    execute_query(
        'UPDATE messages SET read_at = COALESCE(read_at, NOW())' . $deliveryUpdate . ' WHERE match_id = ? AND sender_user_id <> ? AND read_at IS NULL',
        [$matchId, $viewerId]
    );
}

function mark_messages_seen_up_to(int $matchId, int $viewerId, int $visibleMessageId): array
{
    $match = match_for_user($matchId, $viewerId);
    if (!$match) {
        throw new RuntimeException('Chat not found.');
    }

    if (!empty($match['is_blocked']) || $visibleMessageId <= 0) {
        return [
            'updated' => 0,
            'last_seen_message_id' => null,
        ];
    }
    if (!column_exists('messages', 'read_at')) {
        return [
            'updated' => 0,
            'last_seen_message_id' => null,
        ];
    }

    $pending = fetch_one(
        'SELECT COUNT(*) AS total, MAX(id) AS last_seen_message_id
         FROM messages
         WHERE match_id = ?
           AND sender_user_id <> ?
           AND read_at IS NULL
           AND id <= ?',
        [$matchId, $viewerId, $visibleMessageId]
    );

    $pendingCount = (int) ($pending['total'] ?? 0);
    $lastSeenMessageId = isset($pending['last_seen_message_id']) ? (int) $pending['last_seen_message_id'] : null;
    if ($pendingCount <= 0 || $lastSeenMessageId === null) {
        return [
            'updated' => 0,
            'last_seen_message_id' => null,
        ];
    }

    $deliveryUpdate = column_exists('messages', 'delivery_status') ? ', delivery_status = "seen"' : '';
    $updated = execute_query(
        'UPDATE messages
         SET read_at = COALESCE(read_at, NOW())' . $deliveryUpdate . '
         WHERE match_id = ?
           AND sender_user_id <> ?
           AND read_at IS NULL
           AND id <= ?',
        [$matchId, $viewerId, $visibleMessageId]
    );

    return [
        'updated' => $updated,
        'last_seen_message_id' => $lastSeenMessageId,
    ];
}

function normalize_client_message_id(?string $clientMessageId): ?string
{
    $clientMessageId = trim((string) $clientMessageId);
    if ($clientMessageId === '') {
        return null;
    }

    if (!preg_match('/^[A-Za-z0-9._:-]{12,120}$/', $clientMessageId)) {
        throw new RuntimeException('Invalid message request.');
    }

    return $clientMessageId;
}

function normalize_waveform_samples($waveformSamples): array
{
    if (!is_array($waveformSamples)) {
        return [];
    }

    $normalized = [];
    foreach ($waveformSamples as $sample) {
        if (!is_numeric($sample)) {
            continue;
        }
        $normalized[] = max(0, min(100, (int) round((float) $sample)));
        if (count($normalized) >= 48) {
            break;
        }
    }

    return $normalized;
}

function decode_waveform_samples($raw): array
{
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }

    return normalize_waveform_samples($decoded);
}

function existing_message_id_for_client_message(int $matchId, int $senderId, ?string $clientMessageId): ?int
{
    $clientMessageId = normalize_client_message_id($clientMessageId);
    if ($clientMessageId === null) {
        return null;
    }

    $existing = fetch_one(
        'SELECT id
         FROM messages
         WHERE match_id = ?
           AND sender_user_id = ?
           AND client_message_id = ?
         LIMIT 1',
        [$matchId, $senderId, $clientMessageId]
    );

    return $existing ? (int) $existing['id'] : null;
}

function send_message(int $matchId, int $senderId, string $body, ?int $replyToMessageId = null, ?string $clientMessageId = null): int
{
    $body = trim($body);
    if ($body === '') {
        throw new RuntimeException('Message cannot be empty.');
    }
    if (mb_strlen($body) > 1000) {
        throw new RuntimeException('Keep messages under 1000 characters.');
    }
    foreach (moderation_banned_words() as $word) {
        if ($word !== '' && stripos($body, $word) !== false) {
            throw new RuntimeException('Please keep messages respectful.');
        }
    }

    $match = match_for_user($matchId, $senderId);
    if (!$match) {
        throw new RuntimeException('You can only chat after a match.');
    }
    if (!empty($match['is_blocked'])) {
        throw new RuntimeException('This chat is no longer available.');
    }

    $chatLimit = chat_limit_status($senderId);
    if (!$chatLimit['allowed']) {
        throw new RuntimeException($chatLimit['message']);
    }

    $clientMessageId = normalize_client_message_id($clientMessageId);
    $existingMessageId = existing_message_id_for_client_message($matchId, $senderId, $clientMessageId);
    if ($existingMessageId !== null) {
        return $existingMessageId;
    }

    if ($replyToMessageId !== null) {
        $reply = fetch_one('SELECT id FROM messages WHERE id = ? AND match_id = ?', [$replyToMessageId, $matchId]);
        if (!$reply) {
            throw new RuntimeException('Original message unavailable.');
        }
    }

    try {
        execute_query(
            'INSERT INTO messages (match_id, sender_user_id, body, reply_to_message_id, client_message_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$matchId, $senderId, $body, $replyToMessageId, $clientMessageId]
        );
    } catch (PDOException $e) {
        if (($e->getCode() ?? '') === '23000') {
            $existingMessageId = existing_message_id_for_client_message($matchId, $senderId, $clientMessageId);
            if ($existingMessageId !== null) {
                return $existingMessageId;
            }
        }
        throw $e;
    }
    consume_chat_credit($senderId);
    $messageId = last_insert_id();
    $score = moderation_score_text($body);
    if ($score >= 60) {
        queue_moderation_item($senderId, 'message', $messageId, 'Automated spam or safety review', $score, ['match_id' => $matchId]);
    }
    $otherId = (int) $match['user_one_id'] === $senderId ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
    $recipient = fetch_one('SELECT account_status FROM users WHERE id = ?', [$otherId]);
    if (($recipient['account_status'] ?? '') === 'active') {
        $senderProfile = profile_for_user($senderId);
        $senderFirstName = first_name_for_notification((string) ($senderProfile['name'] ?? 'Your match'));
        $preview = message_preview_for_notification($body);
        $notificationPayload = ['id' => $matchId, 'match_id' => $matchId, 'sender_id' => $senderId];
        if ($replyToMessageId !== null) {
            $notificationPayload['reply_to_message_id'] = $replyToMessageId;
            create_notification($otherId, $senderId, 'new_message', 'Replied to your message', $senderFirstName . ' replied to your message', 'chat', $notificationPayload);
        } else {
        create_notification($otherId, $senderId, 'new_message', 'New message 💬', $senderFirstName . ': ' . $preview, 'chat', $notificationPayload);
        }
    }
    track_event($senderId, 'message_sent', ['match_id' => $matchId]);

    return $messageId;
}

function send_chat_photo_message(int $matchId, int $senderId, ?array $file, ?int $replyToMessageId = null, ?string $clientMessageId = null): int
{
    global $config;

    $match = match_for_user($matchId, $senderId);
    if (!$match) {
        throw new RuntimeException('You can only chat after a match.');
    }
    if (!empty($match['is_blocked'])) {
        throw new RuntimeException('This chat is no longer available.');
    }

    $chatLimit = chat_limit_status($senderId);
    if (!$chatLimit['allowed']) {
        throw new RuntimeException($chatLimit['message']);
    }

    $clientMessageId = normalize_client_message_id($clientMessageId);
    $existingMessageId = existing_message_id_for_client_message($matchId, $senderId, $clientMessageId);
    if ($existingMessageId !== null) {
        return $existingMessageId;
    }

    if ($replyToMessageId !== null) {
        $reply = fetch_one('SELECT id FROM messages WHERE id = ? AND match_id = ?', [$replyToMessageId, $matchId]);
        if (!$reply) {
            throw new RuntimeException('Original message unavailable.');
        }
    }

    if (!$file || (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
        throw new RuntimeException('Choose a photo to send.');
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Photo upload failed. Please try again.');
    }

    $maxBytes = (int) ($config['security']['max_upload_bytes'] ?? (10 * 1024 * 1024));
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Photos must be ' . round($maxBytes / 1024 / 1024) . 'MB or smaller.');
    }

    $imageInfo = getimagesize($file['tmp_name']);
    if (!$imageInfo) {
        throw new RuntimeException('Upload a valid image file.');
    }

    $mime = $imageInfo['mime'] ?? mime_content_type($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new RuntimeException('Upload a JPG, PNG, or WebP photo.');
    }

    [$path, $destination] = new_chat_media_destination('image', $matchId, $senderId);
    $optimized = optimize_uploaded_image($file['tmp_name'], $mime, $destination, 1600, 84);
    if (!$optimized) {
        throw new RuntimeException('Could not save chat photo.');
    }

    try {
        insert_message_with_supported_columns([
            'match_id' => $matchId,
            'sender_user_id' => $senderId,
            'message_type' => 'image',
            'body' => '',
            'media_path' => $path,
            'media_mime' => 'image/jpeg',
            'media_mime_type' => 'image/jpeg',
            'media_width' => (int) $optimized['width'],
            'media_height' => (int) $optimized['height'],
            'media_size' => (int) $optimized['size'],
            'media_size_bytes' => (int) $optimized['size'],
            'reply_to_message_id' => $replyToMessageId,
            'client_message_id' => $clientMessageId,
        ]);
    } catch (PDOException $e) {
        if (($e->getCode() ?? '') === '23000') {
            $existingMessageId = existing_message_id_for_client_message($matchId, $senderId, $clientMessageId);
            if ($existingMessageId !== null) {
                if (is_file($destination)) {
                    @unlink($destination);
                }
                return $existingMessageId;
            }
        }
        throw $e;
    }
    consume_chat_credit($senderId);
    $messageId = last_insert_id();

    $otherId = (int) $match['user_one_id'] === $senderId ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
    $recipient = fetch_one('SELECT account_status FROM users WHERE id = ?', [$otherId]);
    if (($recipient['account_status'] ?? '') === 'active') {
        $senderProfile = profile_for_user($senderId);
        $senderFirstName = first_name_for_notification((string) ($senderProfile['name'] ?? 'Your match'));
        $payload = ['id' => $matchId, 'match_id' => $matchId, 'sender_id' => $senderId, 'message_id' => $messageId, 'message_type' => 'image'];
        if ($replyToMessageId !== null) {
            $payload['reply_to_message_id'] = $replyToMessageId;
            create_notification($otherId, $senderId, 'new_message', 'Replied to your message', $senderFirstName . ' replied to your message', 'chat', $payload);
        } else {
            create_notification($otherId, $senderId, 'new_message', 'New photo', $senderFirstName . ' sent a photo', 'chat', $payload);
        }
    }

    track_event($senderId, 'photo_message_sent', ['match_id' => $matchId, 'message_id' => $messageId]);

    return $messageId;
}

function send_chat_audio_message(int $matchId, int $senderId, ?array $file, int $durationSeconds, ?int $replyToMessageId = null, ?string $clientMessageId = null, ?array $waveformSamples = null): int
{
    global $config;

    $match = match_for_user($matchId, $senderId);
    if (!$match) {
        throw new RuntimeException('You can only chat after a match.');
    }
    if (!empty($match['is_blocked'])) {
        throw new RuntimeException('This chat is no longer available.');
    }

    $chatLimit = chat_limit_status($senderId);
    if (!$chatLimit['allowed']) {
        throw new RuntimeException($chatLimit['message']);
    }

    $clientMessageId = normalize_client_message_id($clientMessageId);
    $existingMessageId = existing_message_id_for_client_message($matchId, $senderId, $clientMessageId);
    if ($existingMessageId !== null) {
        return $existingMessageId;
    }

    if ($replyToMessageId !== null) {
        $reply = fetch_one('SELECT id FROM messages WHERE id = ? AND match_id = ?', [$replyToMessageId, $matchId]);
        if (!$reply) {
            throw new RuntimeException('Original message unavailable.');
        }
    }

    if (!$file || (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
        throw new RuntimeException('Record a voice note to send.');
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Voice note upload failed. Please try again.');
    }

    $maxBytes = (int) ($config['security']['max_audio_upload_bytes'] ?? (10 * 1024 * 1024));
    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Voice notes must be ' . round($maxBytes / 1024 / 1024) . 'MB or smaller.');
    }

    if ($durationSeconds < 1) {
        throw new RuntimeException('Record for at least one second.');
    }
    if ($durationSeconds > 300) {
        throw new RuntimeException('Keep voice notes under 5 minutes.');
    }

    $waveformSamples = normalize_waveform_samples($waveformSamples ?? []);

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedMime = strtolower($finfo ? (string) finfo_file($finfo, (string) $file['tmp_name']) : (string) mime_content_type((string) $file['tmp_name']));
    if ($finfo) {
        finfo_close($finfo);
    }

    $clientMime = strtolower((string) ($file['type'] ?? ''));
    $originalName = strtolower((string) ($file['name'] ?? ''));
    $header = (string) file_get_contents((string) $file['tmp_name'], false, null, 0, 64);
    $hasMp4Container = strlen($header) >= 12 && substr($header, 4, 4) === 'ftyp';
    $allowedDetectedMimes = [
        'audio/mp4',
        'audio/x-m4a',
        'video/mp4',
        'application/mp4',
        'application/octet-stream',
    ];
    $allowedClientMimes = [
        'audio/mp4',
        'audio/x-m4a',
        'application/octet-stream',
    ];
    $hasM4aExtension = substr($originalName, -4) === '.m4a';
    $isM4aVoiceNote = $hasMp4Container
        && in_array($detectedMime, $allowedDetectedMimes, true)
        && (
            in_array($clientMime, $allowedClientMimes, true)
            || $hasM4aExtension
            || in_array($detectedMime, ['audio/mp4', 'audio/x-m4a'], true)
        );
    if (!$isM4aVoiceNote) {
        throw new RuntimeException('Send a valid M4A voice note.');
    }

    $mime = 'audio/mp4';
    [$path, $destination] = new_chat_media_destination('audio', $matchId, $senderId);
    if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save voice note.');
    }

    try {
        insert_message_with_supported_columns([
            'match_id' => $matchId,
            'sender_user_id' => $senderId,
            'message_type' => 'audio',
            'body' => '',
            'media_path' => $path,
            'media_mime' => $mime,
            'media_mime_type' => $mime,
            'media_size' => (int) $file['size'],
            'media_size_bytes' => (int) $file['size'],
            'media_duration_seconds' => $durationSeconds,
            'waveform_samples_json' => $waveformSamples !== [] ? json_encode($waveformSamples) : null,
            'reply_to_message_id' => $replyToMessageId,
            'client_message_id' => $clientMessageId,
        ]);
    } catch (PDOException $e) {
        if (($e->getCode() ?? '') === '23000') {
            $existingMessageId = existing_message_id_for_client_message($matchId, $senderId, $clientMessageId);
            if ($existingMessageId !== null) {
                if (is_file($destination)) {
                    @unlink($destination);
                }
                return $existingMessageId;
            }
        }
        throw $e;
    }
    consume_chat_credit($senderId);
    $messageId = last_insert_id();

    $otherId = (int) $match['user_one_id'] === $senderId ? (int) $match['user_two_id'] : (int) $match['user_one_id'];
    $recipient = fetch_one('SELECT account_status FROM users WHERE id = ?', [$otherId]);
    if (($recipient['account_status'] ?? '') === 'active') {
        $senderProfile = profile_for_user($senderId);
        $senderFirstName = first_name_for_notification((string) ($senderProfile['name'] ?? 'Your match'));
        $payload = ['id' => $matchId, 'match_id' => $matchId, 'sender_id' => $senderId, 'message_id' => $messageId, 'message_type' => 'audio'];
        if ($replyToMessageId !== null) {
            $payload['reply_to_message_id'] = $replyToMessageId;
            create_notification($otherId, $senderId, 'new_message', 'Replied to your message', $senderFirstName . ' replied to your message', 'chat', $payload);
        } else {
            create_notification($otherId, $senderId, 'new_message', 'New voice note', $senderFirstName . ' sent a voice note', 'chat', $payload);
        }
    }

    track_event($senderId, 'voice_message_sent', ['match_id' => $matchId, 'message_id' => $messageId, 'duration_seconds' => $durationSeconds]);

    return $messageId;
}

function support_conversation_for_user(int $userId): array
{
    execute_query(
        'INSERT INTO support_conversations (user_id, status, created_at, updated_at) VALUES (?, "open", NOW(), NOW())
         ON DUPLICATE KEY UPDATE user_id = VALUES(user_id)',
        [$userId]
    );

    $conversation = fetch_one(
        'SELECT id, user_id, status, last_message_at, created_at, updated_at
         FROM support_conversations
         WHERE user_id = ?
         LIMIT 1',
        [$userId]
    );

    if (!$conversation) {
        throw new RuntimeException('Could not load support conversation.');
    }

    return $conversation;
}

function support_messages_for_conversation(int $conversationId): array
{
    return fetch_all(
        'SELECT id, conversation_id, sender_type, sender_user_id, admin_user_id, body, read_at, created_at
         FROM support_messages
         WHERE conversation_id = ?
         ORDER BY created_at ASC, id ASC',
        [$conversationId]
    );
}

function support_message_by_id(int $messageId): ?array
{
    return fetch_one(
        'SELECT id, conversation_id, sender_type, sender_user_id, admin_user_id, body, read_at, created_at
         FROM support_messages
         WHERE id = ?
         LIMIT 1',
        [$messageId]
    );
}

function send_support_message(int $userId, string $body): array
{
    $conversation = support_conversation_for_user($userId);
    $conversationId = (int) $conversation['id'];

    execute_query(
        'INSERT INTO support_messages (conversation_id, sender_type, sender_user_id, admin_user_id, body, created_at)
         VALUES (?, "user", ?, NULL, ?, NOW())',
        [$conversationId, $userId, $body]
    );

    $messageId = last_insert_id();

    execute_query(
        'UPDATE support_conversations
         SET status = "open", last_message_at = NOW(), updated_at = NOW()
         WHERE id = ?',
        [$conversationId]
    );

    $message = support_message_by_id($messageId);
    if (!$message) {
        throw new RuntimeException('Support message could not be loaded.');
    }

    return $message;
}

function support_conversations_for_admin(string $status = '', string $query = '', bool $unreadOnly = false, int $limit = 100, int $offset = 0): array
{
    $where = [];
    $params = [];

    if ($status !== '' && in_array($status, ['open', 'closed'], true)) {
        $where[] = 'sc.status = ?';
        $params[] = $status;
    }

    $query = trim($query);
    if ($query !== '') {
        $where[] = '(profiles.name LIKE ? OR users.email LIKE ? OR users.phone LIKE ? OR CAST(sc.user_id AS CHAR) = ?)';
        $like = '%' . $query . '%';
        array_push($params, $like, $like, $like, $query);
    }

    if ($unreadOnly) {
        $where[] = 'EXISTS (
            SELECT 1
            FROM support_messages sm_unread
            WHERE sm_unread.conversation_id = sc.id
              AND sm_unread.sender_type = "user"
              AND sm_unread.read_at IS NULL
        )';
    }

    $limit = max(1, min(200, $limit));
    $offset = max(0, $offset);

    $sql = 'SELECT
                sc.id,
                sc.user_id,
                sc.status,
                sc.last_message_at,
                sc.created_at,
                sc.updated_at,
                users.email,
                users.phone,
                users.is_verified,
                users.account_status,
                profiles.name,
                profiles.age,
                profiles.gender,
                profiles.city,
                (
                    SELECT CASE
                        WHEN pi.thumbnail_path IS NOT NULL AND pi.thumbnail_path <> "" THEN pi.thumbnail_path
                        ELSE pi.path
                    END
                    FROM profile_images pi
                    WHERE pi.user_id = sc.user_id
                      AND pi.moderation_status <> "rejected"
                    ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                    LIMIT 1
                ) AS avatar_path,
                (
                    SELECT sm.body
                    FROM support_messages sm
                    WHERE sm.conversation_id = sc.id
                    ORDER BY sm.created_at DESC, sm.id DESC
                    LIMIT 1
                ) AS last_message_preview,
                (
                    SELECT COUNT(*)
                    FROM support_messages sm
                    WHERE sm.conversation_id = sc.id
                      AND sm.sender_type = "user"
                      AND sm.read_at IS NULL
                ) AS unread_user_messages
            FROM support_conversations sc
            INNER JOIN users ON users.id = sc.user_id
            LEFT JOIN profiles ON profiles.user_id = sc.user_id';

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY COALESCE(sc.last_message_at, sc.created_at) DESC, sc.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset;

    return fetch_all($sql, $params);
}

function support_conversation_detail_for_admin(int $conversationId): ?array
{
    return fetch_one(
        'SELECT
            sc.id,
            sc.user_id,
            sc.status,
            sc.last_message_at,
            sc.created_at,
            sc.updated_at,
            users.email,
            users.phone,
            users.is_verified,
            users.account_status,
            profiles.name,
            profiles.age,
            profiles.gender,
            profiles.city,
            (
                SELECT CASE
                    WHEN pi.thumbnail_path IS NOT NULL AND pi.thumbnail_path <> "" THEN pi.thumbnail_path
                    ELSE pi.path
                END
                FROM profile_images pi
                WHERE pi.user_id = sc.user_id
                  AND pi.moderation_status <> "rejected"
                ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                LIMIT 1
            ) AS avatar_path
         FROM support_conversations sc
         INNER JOIN users ON users.id = sc.user_id
         LEFT JOIN profiles ON profiles.user_id = sc.user_id
         WHERE sc.id = ?
         LIMIT 1',
        [$conversationId]
    );
}

function support_messages_for_admin_conversation(int $conversationId): array
{
    return fetch_all(
        'SELECT
            sm.id,
            sm.conversation_id,
            sm.sender_type,
            sm.sender_user_id,
            sm.admin_user_id,
            sm.body,
            sm.read_at,
            sm.created_at,
            au.display_name AS admin_display_name,
            profiles.name AS user_display_name,
            users.email AS user_email
         FROM support_messages sm
         LEFT JOIN admin_users au ON au.id = sm.admin_user_id
         LEFT JOIN users ON users.id = sm.sender_user_id
         LEFT JOIN profiles ON profiles.user_id = sm.sender_user_id
         WHERE sm.conversation_id = ?
         ORDER BY sm.created_at ASC, sm.id ASC',
        [$conversationId]
    );
}

function mark_support_messages_read_for_admin(int $conversationId): void
{
    execute_query(
        'UPDATE support_messages
         SET read_at = NOW()
         WHERE conversation_id = ?
           AND sender_type = "user"
           AND read_at IS NULL',
        [$conversationId]
    );
}

function send_support_admin_message(int $conversationId, int $adminUserId, string $body): array
{
    $conversation = support_conversation_detail_for_admin($conversationId);
    if (!$conversation) {
        throw new RuntimeException('Support conversation not found.');
    }

    $adminProfile = admin_profile_for_user($adminUserId);
    if (!$adminProfile) {
        throw new RuntimeException('Admin profile not found.');
    }

    execute_query(
        'INSERT INTO support_messages (conversation_id, sender_type, sender_user_id, admin_user_id, body, created_at)
         VALUES (?, "admin", NULL, ?, ?, NOW())',
        [$conversationId, (int) $adminProfile['id'], $body]
    );

    $messageId = last_insert_id();

    execute_query(
        'UPDATE support_conversations
         SET status = "open", last_message_at = NOW(), updated_at = NOW()
         WHERE id = ?',
        [$conversationId]
    );

    $message = support_message_by_id($messageId);
    if (!$message) {
        throw new RuntimeException('Support reply could not be loaded.');
    }

    return $message;
}

function likes_received(int $userId): array
{
    return fetch_all(
        'SELECT likes.*, users.is_verified, profiles.name, profiles.age, profiles.city,
                img.path AS image_path, img.thumbnail_path AS thumbnail_path
         FROM likes
         INNER JOIN users ON users.id = likes.actor_user_id
         INNER JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN profile_images img ON img.id = (
             SELECT pi.id
             FROM profile_images pi
             WHERE pi.user_id = users.id
               AND pi.moderation_status != "rejected"
             ORDER BY (pi.moderation_status = "approved") DESC, pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
             LIMIT 1
         )
         WHERE likes.target_user_id = ? AND likes.action IN ("like", "super_like")
           AND likes.actor_user_id <> ?
           AND users.account_status = "active"
           AND profiles.is_complete = 1
           AND profiles.is_visible = 1
           AND likes.actor_user_id NOT IN (SELECT target_user_id FROM likes WHERE actor_user_id = ?)
           AND likes.actor_user_id NOT IN (SELECT blocked_user_id FROM user_blocks WHERE blocker_user_id = ? AND status = "active")
           AND likes.actor_user_id NOT IN (SELECT blocker_user_id FROM user_blocks WHERE blocked_user_id = ? AND status = "active")
         ORDER BY likes.created_at DESC',
        [$userId, $userId, $userId, $userId, $userId]
    );
}

function rewind_last_passed_profile(int $userId): ?array
{
    $viewerProfile = profile_for_user($userId);
    if (!$viewerProfile) {
        return null;
    }

    $interestedIn = normalize_interested_in($viewerProfile['interested_in'] ?? null, (string) ($viewerProfile['gender'] ?? ''));
    $where = [
        'likes.actor_user_id = ?',
        'likes.action = "pass"',
        'likes.target_user_id <> ?',
        'users.account_status = "active"',
        'profiles.is_complete = 1',
        'profiles.is_visible = 1',
        'profiles.age >= 18',
        'likes.target_user_id NOT IN (SELECT blocked_user_id FROM user_blocks WHERE blocker_user_id = ? AND status = "active")',
        'likes.target_user_id NOT IN (SELECT blocker_user_id FROM user_blocks WHERE blocked_user_id = ? AND status = "active")',
    ];
    $params = [$userId, $userId, $userId, $userId];

    if ($interestedIn === 'male') {
        $where[] = 'LOWER(TRIM(profiles.gender)) IN ("male", "man")';
    } elseif ($interestedIn === 'female') {
        $where[] = 'LOWER(TRIM(profiles.gender)) IN ("female", "woman")';
    }

    $pass = fetch_one(
        'SELECT likes.target_user_id
         FROM likes
         INNER JOIN users ON users.id = likes.target_user_id
         INNER JOIN profiles ON profiles.user_id = users.id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY likes.created_at DESC
         LIMIT 1',
        $params
    );

    if (!$pass) {
        return null;
    }

    $targetId = (int) $pass['target_user_id'];
    execute_query(
        'DELETE FROM likes WHERE actor_user_id = ? AND target_user_id = ? AND action = "pass"',
        [$userId, $targetId]
    );
    track_event($userId, 'rewind_used', ['target_user_id' => $targetId]);

    return public_profile($targetId);
}

function create_report(int $reporterId, int $reportedId, string $reason, string $details): void
{
    if (!app_setting_bool('reports_enabled')) {
        throw new RuntimeException('Reports are temporarily unavailable.');
    }
    if ($reporterId === $reportedId) {
        throw new RuntimeException('You cannot report yourself.');
    }

    $reason = normalize_report_reason($reason);
    $duplicate = fetch_one(
        'SELECT id FROM user_reports WHERE reporter_user_id = ? AND reported_user_id = ? AND reason = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)',
        [$reporterId, $reportedId, $reason]
    );
    if ($duplicate) {
        throw new RuntimeException('You have already submitted this report. Thanks for helping keep Vibely safe.');
    }

    execute_query('INSERT INTO user_reports (reporter_user_id, reported_user_id, reason, details, status, created_at) VALUES (?, ?, ?, ?, "pending", NOW())', [$reporterId, $reportedId, $reason, trim($details)]);
    execute_query('INSERT INTO reports (reporter_user_id, reported_user_id, reason, details, status, created_at) VALUES (?, ?, ?, ?, "pending", NOW())', [$reporterId, $reportedId, $reason, trim($details)]);
    queue_moderation_item($reportedId, 'user_report', last_insert_id(), $reason, report_priority_score($reason, $details), ['reporter_user_id' => $reporterId]);
}

function block_user(int $blockerId, int $blockedId): void
{
    if (!app_setting_bool('blocks_enabled')) {
        throw new RuntimeException('Blocking is temporarily unavailable.');
    }
    if ($blockerId === $blockedId) {
        throw new RuntimeException('You cannot block yourself.');
    }

    execute_query('INSERT IGNORE INTO user_blocks (blocker_user_id, blocked_user_id, created_at) VALUES (?, ?, NOW())', [$blockerId, $blockedId]);
    execute_query('INSERT IGNORE INTO blocks (blocker_user_id, blocked_user_id, created_at) VALUES (?, ?, NOW())', [$blockerId, $blockedId]);
    execute_query('UPDATE user_blocks SET status = "active", removed_at = NULL WHERE blocker_user_id = ? AND blocked_user_id = ?', [$blockerId, $blockedId]);
    execute_query('UPDATE blocks SET status = "active", removed_at = NULL WHERE blocker_user_id = ? AND blocked_user_id = ?', [$blockerId, $blockedId]);
}

function unblock_user(int $blockerId, int $blockedId): void
{
    execute_query('UPDATE user_blocks SET status = "removed", removed_at = NOW() WHERE blocker_user_id = ? AND blocked_user_id = ?', [$blockerId, $blockedId]);
    execute_query('UPDATE blocks SET status = "removed", removed_at = NOW() WHERE blocker_user_id = ? AND blocked_user_id = ?', [$blockerId, $blockedId]);
}

function set_user_verification(int $userId, bool $verified): void
{
    execute_query('UPDATE users SET is_verified = ?, updated_at = NOW() WHERE id = ?', [$verified ? 1 : 0, $userId]);
}

function set_user_account_status(int $userId, string $status): void
{
    if (!in_array($status, ['active', 'pending_verification', 'suspended', 'deleted'], true)) {
        throw new RuntimeException('Invalid account status.');
    }

    execute_query('UPDATE users SET account_status = ?, updated_at = NOW() WHERE id = ?', [$status, $userId]);
}

function users_are_blocked(int $one, int $two): bool
{
    $blockTable = block_relations_table();
    if ($blockTable === null) {
        return false;
    }

    return (bool) fetch_one(
        'SELECT id FROM ' . $blockTable . ' WHERE ((blocker_user_id = ? AND blocked_user_id = ?) OR (blocker_user_id = ? AND blocked_user_id = ?))' . block_status_sql($blockTable) . ' LIMIT 1',
        [$one, $two, $two, $one]
    );
}

function block_relations_table(): ?string
{
    static $table = null;
    static $checked = false;
    if ($checked) {
        return $table;
    }
    $checked = true;

    if (function_exists('table_exists') && table_exists('user_blocks')) {
        $table = 'user_blocks';
        return $table;
    }

    if (function_exists('table_exists') && table_exists('blocks')) {
        $table = 'blocks';
        return $table;
    }

    $table = null;
    return $table;
}

function block_status_sql(string $table): string
{
    return function_exists('column_exists') && column_exists($table, 'status') ? ' AND status = "active"' : '';
}

function normalize_report_reason(string $reason): string
{
    $allowed = ['Fake profile', 'Harassment', 'Inappropriate photo', 'Scam/spam', 'Underage user', 'Other'];
    return in_array($reason, $allowed, true) ? $reason : 'Other';
}

function create_message_report(int $reporterId, int $messageId, string $reason, string $details): void
{
    if (!app_setting_bool('reports_enabled')) {
        throw new RuntimeException('Reports are temporarily unavailable.');
    }
    $message = fetch_one('SELECT messages.*, matches.user_one_id, matches.user_two_id FROM messages INNER JOIN matches ON matches.id = messages.match_id WHERE messages.id = ?', [$messageId]);
    if (!$message || ((int) $message['user_one_id'] !== $reporterId && (int) $message['user_two_id'] !== $reporterId)) {
        throw new RuntimeException('Message not found.');
    }
    if ((int) $message['sender_user_id'] === $reporterId) {
        throw new RuntimeException('You cannot report your own message.');
    }
    $reason = normalize_report_reason($reason);
    $duplicate = fetch_one('SELECT id FROM message_reports WHERE reporter_user_id = ? AND message_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)', [$reporterId, $messageId]);
    if ($duplicate) {
        throw new RuntimeException('You have already reported this message.');
    }
    execute_query(
        'INSERT INTO message_reports (reporter_user_id, reported_user_id, message_id, match_id, reason, details, status, created_at) VALUES (?, ?, ?, ?, ?, ?, "pending", NOW())',
        [$reporterId, (int) $message['sender_user_id'], $messageId, (int) $message['match_id'], $reason, trim($details)]
    );
    queue_moderation_item((int) $message['sender_user_id'], 'message_report', $messageId, $reason, report_priority_score($reason, $details), ['reporter_user_id' => $reporterId]);
}

function update_photo_moderation(int $imageId, int $adminId, string $status, string $note = ''): void
{
    if (!in_array($status, ['approved', 'rejected', 'needs_review'], true)) {
        throw new RuntimeException('Invalid photo status.');
    }
    $image = fetch_one('SELECT * FROM profile_images WHERE id = ?', [$imageId]);
    if (!$image) {
        throw new RuntimeException('Photo not found.');
    }
    $reason = trim($note);
    if ($status === 'rejected' && $reason === '') {
        throw new RuntimeException('Add a rejection reason.');
    }

    $hasReviewStatus = column_exists('profile_images', 'review_status');
    $hasRejectionReason = column_exists('profile_images', 'rejection_reason');
    if ($hasReviewStatus && $hasRejectionReason) {
        execute_query(
            'UPDATE profile_images SET moderation_status = ?, review_status = ?, moderation_note = ?, rejection_reason = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
            [$status, $status, $reason, $status === 'rejected' ? $reason : null, $adminId, $imageId]
        );
    } elseif ($hasReviewStatus) {
        execute_query(
            'UPDATE profile_images SET moderation_status = ?, review_status = ?, moderation_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
            [$status, $status, $reason, $adminId, $imageId]
        );
    } else {
        execute_query(
            'UPDATE profile_images SET moderation_status = ?, moderation_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
            [$status, $reason, $adminId, $imageId]
        );
    }
    $photoModerationStatus = $status === 'needs_review' ? 'pending' : $status;
    execute_query('UPDATE photo_moderation SET status = ?, admin_note = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE image_id = ?', [$photoModerationStatus, $reason, $adminId, $imageId]);
    log_moderation($adminId, (int) $image['user_id'], 'photo_' . $status, 'profile_image', $imageId, $note);
}

function log_moderation(int $adminId, ?int $targetUserId, string $action, ?string $entityType = null, ?int $entityId = null, string $note = ''): void
{
    execute_query(
        'INSERT INTO admin_moderation_logs (admin_user_id, target_user_id, action, entity_type, entity_id, note, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
        [$adminId, $targetUserId, $action, $entityType, $entityId, trim($note), admin_ip_address()]
    );
    log_admin_activity($adminId, $action, $entityType, $entityId, $note);
}

function log_admin_activity(int $adminId, string $actionType, ?string $targetType = null, ?int $targetId = null, string $notes = ''): void
{
    execute_query(
        'INSERT INTO admin_activity_logs (admin_id, action_type, target_type, target_id, notes, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
        [$adminId, $actionType, $targetType, $targetId, trim($notes), admin_ip_address()]
    );
}

function notification_preferences(int $userId): array
{
    $prefs = fetch_one('SELECT * FROM user_notification_preferences WHERE user_id = ?', [$userId]);
    if ($prefs) {
        return $prefs;
    }

    execute_query('INSERT INTO user_notification_preferences (user_id, updated_at) VALUES (?, NOW())', [$userId]);
    return fetch_one('SELECT * FROM user_notification_preferences WHERE user_id = ?', [$userId]);
}

function create_notification(int $userId, ?int $actorId, string $type, string $title, string $body, ?string $route = null, array $params = []): void
{
    $recipient = fetch_one('SELECT account_status FROM users WHERE id = ?', [$userId]);
    if (($recipient['account_status'] ?? '') !== 'active') {
        return;
    }

    $prefs = notification_preferences($userId);
    execute_query(
        'INSERT INTO notifications (user_id, actor_user_id, type, title, body, link_route, link_params_json, status, push_status, firebase_payload_json, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, "unread", "pending", ?, NOW())',
        [
            $userId,
            $actorId,
            $type,
            substr($title, 0, 160),
            substr($body, 0, 255),
            $route,
            $params ? json_encode($params) : null,
            json_encode(['future_firebase_type' => $type, 'title' => $title, 'body' => $body]),
        ]
    );
    if (array_key_exists($type, $prefs) && !(int) $prefs[$type]) {
        return;
    }
    if (array_key_exists('push_enabled', $prefs) && !(int) $prefs['push_enabled']) {
        return;
    }
    $pushId = queue_push_notification($userId, notification_push_type($type), $title, $body, notification_push_payload($userId, $actorId, $type, $title, $body, $route, $params));
    if ($pushId !== null && notification_should_dispatch_immediately($type)) {
        dispatch_queued_push_notification_now($pushId);
    }
}

function first_name_for_notification(string $name): string
{
    $clean = trim(strip_tags($name));
    if ($clean === '') {
        return 'your match';
    }

    return mb_substr(preg_split('/\s+/', $clean)[0] ?? $clean, 0, 40);
}

function message_preview_for_notification(string $body): string
{
    $preview = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    if ($preview === '') {
        return 'Sent you a message';
    }
    if (mb_strlen($preview) <= 80) {
        return $preview;
    }

    return rtrim(mb_substr($preview, 0, 77)) . '...';
}

function notification_push_type(string $type): string
{
    return match ($type) {
        'new_match' => 'match',
        'new_message' => 'message',
        default => $type,
    };
}

function notification_should_dispatch_immediately(string $type): bool
{
    return in_array($type, ['new_message', 'new_match', 'profile_liked'], true);
}

function notification_push_payload(int $userId, ?int $actorId, string $type, string $title, string $body, ?string $route, array $params): array
{
    $payload = [
        'type' => notification_push_type($type),
        'title' => $title,
        'body' => $body,
        'user_id' => (string) ($params['user_id'] ?? $actorId ?? ''),
    ];

    if (isset($params['match_id']) || isset($params['id'])) {
        $payload['match_id'] = (string) ($params['match_id'] ?? $params['id']);
    }
    if (isset($params['sender_id']) || $type === 'new_message') {
        $payload['sender_id'] = (string) ($params['sender_id'] ?? $actorId ?? '');
    }
    if ($route !== null) {
        $payload['route'] = $route;
    }

    return array_filter($payload, static fn ($value): bool => $value !== '');
}

function notifications_for_user(int $userId, int $limit = 30): array
{
    return fetch_all(
        'SELECT notifications.*, profiles.name AS actor_name
         FROM notifications
         LEFT JOIN profiles ON profiles.user_id = notifications.actor_user_id
         WHERE notifications.user_id = ?
         ORDER BY notifications.created_at DESC
         LIMIT ' . max(1, min(100, $limit)),
        [$userId]
    );
}

function unread_notification_count(int $userId): int
{
    return (int) fetch_one('SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND status = "unread"', [$userId])['total'];
}

function unread_message_count(int $userId): int
{
    return (int) fetch_one(
        'SELECT COUNT(*) AS total
         FROM messages
         INNER JOIN matches ON matches.id = messages.match_id
         WHERE messages.sender_user_id <> ?
           AND messages.read_at IS NULL
           AND (matches.user_one_id = ? OR matches.user_two_id = ?)',
        [$userId, $userId, $userId]
    )['total'];
}

function mark_notifications_read(int $userId, ?int $notificationId = null): void
{
    if ($notificationId) {
        execute_query('UPDATE notifications SET status = "read", read_at = NOW() WHERE id = ? AND user_id = ?', [$notificationId, $userId]);
        return;
    }

    execute_query('UPDATE notifications SET status = "read", read_at = NOW() WHERE user_id = ? AND status = "unread"', [$userId]);
}

function update_notification_preferences(int $userId, array $data): void
{
    notification_preferences($userId);
    $fields = ['new_match', 'new_message', 'profile_liked', 'verification_approved', 'premium_activated', 'premium_expiring', 'report_action_update', 'boost_ending', 'push_enabled'];
    $values = [];
    foreach ($fields as $field) {
        $values[] = !empty($data[$field]) ? 1 : 0;
    }
    $values[] = $userId;
    execute_query(
        'UPDATE user_notification_preferences
         SET new_match = ?, new_message = ?, profile_liked = ?, verification_approved = ?, premium_activated = ?, premium_expiring = ?, report_action_update = ?, boost_ending = ?, push_enabled = ?, updated_at = NOW()
         WHERE user_id = ?',
        $values
    );
}

function notification_link(array $notification): string
{
    $route = $notification['link_route'] ?: 'notifications';
    $params = json_decode($notification['link_params_json'] ?? '', true);
    return app_url($route, is_array($params) ? $params : []);
}

function track_event(?int $userId, string $eventName, array $metadata = []): void
{
    try {
        execute_query(
            'INSERT INTO analytics_events (user_id, event_name, metadata_json, route, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [
                $userId,
                substr($eventName, 0, 120),
                $metadata ? json_encode($metadata) : null,
                $_GET['route'] ?? null,
                admin_ip_address(),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]
        );
    } catch (Throwable $e) {
        // Analytics should never block the product flow.
    }
}

function profile_strength(int $userId): array
{
    $profile = profile_for_user($userId);
    $photos = profile_photos_for_user($userId);
    $prompts = prompt_answers_for_user($userId);
    $score = 0;
    $tips = [];

    if ($profile && !empty($profile['bio'])) {
        $score += 20;
    } else {
        $tips[] = 'Add a short bio';
    }

    $interests = json_list($profile['interests_json'] ?? null);
    if (count($interests) >= 3) {
        $score += 20;
    } else {
        $tips[] = 'Choose at least three interests';
    }

    if (count($photos) >= 3) {
        $score += 25;
    } elseif ($photos) {
        $score += 12;
        $tips[] = 'Upload two more photos';
    } else {
        $tips[] = 'Upload profile photos';
    }

    if (count($prompts) >= 2) {
        $score += 20;
    } else {
        $tips[] = 'Answer two prompts';
    }

    $user = fetch_one('SELECT is_verified FROM users WHERE id = ?', [$userId]);
    if (!empty($user['is_verified'])) {
        $score += 15;
    } else {
        $tips[] = 'Complete selfie verification';
    }

    return ['score' => min(100, $score), 'tips' => $tips];
}

function warn_user(int $adminId, int $userId, string $reason, string $note): void
{
    execute_query('INSERT INTO user_warnings (user_id, admin_user_id, reason, note, created_at) VALUES (?, ?, ?, ?, NOW())', [$userId, $adminId, trim($reason), trim($note)]);
    log_moderation($adminId, $userId, 'warn_user', 'user', $userId, $note);
}

function admin_counts(): array
{
    return [
        'users' => (int) fetch_one('SELECT COUNT(*) AS total FROM users')['total'],
        'active_users' => (int) fetch_one('SELECT COUNT(*) AS total FROM users WHERE account_status = "active"')['total'],
        'verified_users' => (int) fetch_one('SELECT COUNT(*) AS total FROM users WHERE is_verified = 1')['total'],
        'suspended_users' => (int) fetch_one('SELECT COUNT(*) AS total FROM users WHERE account_status = "suspended"')['total'],
        'matches' => (int) fetch_one('SELECT COUNT(*) AS total FROM matches')['total'],
        'messages' => (int) fetch_one('SELECT COUNT(*) AS total FROM messages')['total'],
        'reports' => (int) fetch_one('SELECT COUNT(*) AS total FROM reports WHERE status = "pending"')['total'],
        'verification' => (int) fetch_one('SELECT COUNT(*) AS total FROM verification_requests WHERE status = "pending"')['total'],
        'pending_photos' => (int) fetch_one('SELECT COUNT(*) AS total FROM profile_images WHERE moderation_status = "pending"')['total'],
        'subscriptions' => (int) fetch_one('SELECT COUNT(*) AS total FROM user_subscriptions WHERE status = "active" AND end_date >= NOW()')['total'],
        'premium_users' => (int) fetch_one('SELECT COUNT(*) AS total FROM user_subscriptions WHERE status = "active" AND end_date >= NOW()')['total'],
        'plus_users' => (int) fetch_one('SELECT COUNT(*) AS total FROM user_subscriptions INNER JOIN subscription_plans ON subscription_plans.id = user_subscriptions.plan_id WHERE user_subscriptions.status = "active" AND user_subscriptions.end_date >= NOW() AND subscription_plans.slug = "plus"')['total'],
        'elite_users' => (int) fetch_one('SELECT COUNT(*) AS total FROM user_subscriptions INNER JOIN subscription_plans ON subscription_plans.id = user_subscriptions.plan_id WHERE user_subscriptions.status = "active" AND user_subscriptions.end_date >= NOW() AND subscription_plans.slug = "elite"')['total'],
        'failed_payments' => (int) fetch_one('SELECT COUNT(*) AS total FROM payments WHERE status = "failed"')['total'],
        'today_payments' => (int) fetch_one('SELECT COUNT(*) AS total FROM payments WHERE DATE(created_at) = CURDATE()')['total'],
        'successful_payments' => (int) fetch_one('SELECT COUNT(*) AS total FROM payments WHERE gateway = "payu" AND status = "success"')['total'],
        'revenue' => (int) fetch_one('SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE gateway = "payu" AND status = "success"')['total'],
        'today_revenue' => (int) fetch_one('SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE gateway = "payu" AND status = "success" AND DATE(updated_at) = CURDATE()')['total'],
        'monthly_revenue' => (int) fetch_one('SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE gateway = "payu" AND status = "success" AND updated_at >= DATE_FORMAT(CURDATE(), "%Y-%m-01")')['total'],
        'new_today' => (int) fetch_one('SELECT COUNT(*) AS total FROM users WHERE DATE(created_at) = CURDATE()')['total'],
        'new_week' => (int) fetch_one('SELECT COUNT(*) AS total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')['total'],
    ];
}

function optimize_uploaded_image(string $tmpPath, string $mime, string $destination, int $maxDimension = 1600, int $quality = 84): ?array
{
    if (!function_exists('imagecreatetruecolor')) {
        if (!move_uploaded_file($tmpPath, $destination)) {
            return null;
        }

        $size = getimagesize($destination);
        return [
            'width' => (int) ($size[0] ?? 0),
            'height' => (int) ($size[1] ?? 0),
            'size' => filesize($destination) ?: 0,
        ];
    }

    $source = match ($mime) {
        'image/jpeg' => imagecreatefromjpeg($tmpPath),
        'image/png' => imagecreatefrompng($tmpPath),
        'image/webp' => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($tmpPath) : false,
        default => false,
    };

    if (!$source) {
        return null;
    }

    $width = imagesx($source);
    $height = imagesy($source);
    $scale = min(1, $maxDimension / max($width, $height));
    $targetWidth = max(1, (int) round($width * $scale));
    $targetHeight = max(1, (int) round($height * $scale));
    $target = imagecreatetruecolor($targetWidth, $targetHeight);
    imagefill($target, 0, 0, imagecolorallocate($target, 251, 247, 242));
    imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

    $saved = imagejpeg($target, $destination, $quality);
    imagedestroy($source);
    imagedestroy($target);

    if (!$saved) {
        return null;
    }

    return [
        'width' => $targetWidth,
        'height' => $targetHeight,
        'size' => filesize($destination) ?: 0,
    ];
}
