<?php

function api_profile_me(): void
{
    $user = api_require_user();
    $profile = profile_for_user((int) $user['id']);
    $completion = api_sync_profile_completion((int) $user['id']);

    api_success('Profile loaded.', [
        'profile' => $profile ? api_profile_payload($profile, (int) $user['id']) : null,
        'completion' => $completion,
    ] + api_premium_status_payload((int) $user['id']));
}

function api_profile_update(): void
{
    $user = api_require_user();
    $input = api_input();
    $existing = profile_for_user((int) $user['id']) ?? [];
    $dob = api_string($input, 'date_of_birth', 20) ?: (string) ($existing['date_of_birth'] ?? '');
    $age = age_from_dob($dob);
    if ($age < 18) {
        throw new RuntimeException('Vibely is only available for users 18 and above.');
    }

    $name = normalize_person_name(api_string($input, 'name', 120) ?: (string) ($existing['name'] ?? ''));
    $gender = api_string($input, 'gender', 80) ?: (string) ($existing['gender'] ?? '');
    $interestedIn = array_key_exists('interested_in', $input)
        ? normalize_interested_in($input['interested_in'], $gender)
        : default_interested_in_for_gender($gender);
    $city = normalize_city_name(api_string($input, 'city', 120) ?: (string) ($existing['city'] ?? ''));
    $bio = array_key_exists('bio', $input) ? api_string($input, 'bio', 500) : (string) ($existing['bio'] ?? '');
    $distance = api_int($input, 'distance_km') ?: (int) ($existing['distance_km'] ?? 25);
    $datingIntention = array_key_exists('dating_intention', $input)
        ? api_string($input, 'dating_intention', 120)
        : (string) ($existing['dating_intention'] ?? '');
    $phone = array_key_exists('phone', $input)
        ? normalize_phone_number(api_string($input, 'phone', 32))
        : null;

    foreach (['name' => $name, 'date_of_birth' => $dob, 'gender' => $gender, 'city' => $city] as $field => $value) {
        if (trim((string) $value) === '') {
            throw new RuntimeException('Please complete every required profile field.');
        }
    }
    if ($phone !== null) {
        if (!is_valid_phone_number($phone)) {
            throw new RuntimeException('Enter a valid phone number.');
        }
        $duplicatePhone = fetch_one(
            'SELECT id FROM users WHERE phone = ? AND id <> ? LIMIT 1',
            [$phone, (int) $user['id']]
        );
        if ($duplicatePhone) {
            throw new RuntimeException('An account already exists with that phone number.');
        }
        execute_query('UPDATE users SET phone = ?, updated_at = NOW() WHERE id = ?', [$phone, (int) $user['id']]);
    }

    execute_query(
        'INSERT INTO profiles (user_id, name, date_of_birth, age, gender, interested_in, city, bio, distance_km, interests_json, dating_intention, is_complete, is_visible, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, JSON_ARRAY(), ?, 0, 1, NOW(), NOW())
         ON DUPLICATE KEY UPDATE name = VALUES(name), date_of_birth = VALUES(date_of_birth), age = VALUES(age), gender = VALUES(gender), interested_in = VALUES(interested_in), city = VALUES(city), bio = VALUES(bio), distance_km = VALUES(distance_km), dating_intention = VALUES(dating_intention), updated_at = NOW()',
        [(int) $user['id'], $name, $dob, $age, $gender, $interestedIn, $city, $bio, $distance, $datingIntention]
    );
    execute_query('UPDATE users SET account_status = "active", updated_at = NOW() WHERE id = ? AND account_status = "pending_verification"', [(int) $user['id']]);
    api_sync_profile_completion((int) $user['id']);
    $profile = profile_for_user((int) $user['id']);

    api_success('Profile updated.', [
        'profile' => api_profile_payload($profile, (int) $user['id']),
    ]);
}

function api_profile_interests(): void
{
    $user = api_require_user();
    $input = api_input();
    $interests = array_values(array_unique(array_filter(array_map('trim', (array) ($input['interests'] ?? [])))));
    if (count($interests) < 3) {
        throw new RuntimeException('Choose at least three interests.');
    }

    ensure_api_profile_exists((int) $user['id']);
    execute_query(
        'UPDATE profiles SET interests_json = ?, updated_at = NOW() WHERE user_id = ?',
        [json_encode($interests), (int) $user['id']]
    );
    api_sync_profile_completion((int) $user['id']);

    api_success('Interests saved.', [
        'profile' => api_profile_payload(profile_for_user((int) $user['id']), (int) $user['id']),
    ]);
}

function api_profile_prompts(): void
{
    $user = api_require_user();
    $input = api_input();
    $prompts = normalize_api_prompts((array) ($input['prompts'] ?? []));
    if (count($prompts) < 3) {
        throw new RuntimeException('Answer at least three prompts.');
    }

    ensure_api_profile_exists((int) $user['id']);
    save_prompt_answers((int) $user['id'], $prompts);
    api_sync_profile_completion((int) $user['id']);

    api_success('Prompts saved.', [
        'profile' => api_profile_payload(profile_for_user((int) $user['id']), (int) $user['id']),
    ]);
}

function api_profile_photos(): void
{
    $user = api_require_user();
    if (empty($_FILES['photos']['name']) || !is_array($_FILES['photos']['name'])) {
        throw new RuntimeException('Upload at least one photo.');
    }

    rate_limit('api_upload_photos:' . (int) $user['id'], 12, 3600);
    $saved = [];
    foreach (normalize_uploads($_FILES['photos']) as $index => $file) {
        $path = save_uploaded_photo((int) $user['id'], $file, $index === 0 && !profile_photo_for_user((int) $user['id'], false));
        if ($path) {
            $saved[] = $path;
        }
    }

    api_success('Photos uploaded.', [
        'uploaded_count' => count($saved),
        'completion' => api_sync_profile_completion((int) $user['id']),
        'profile' => api_profile_payload(profile_for_user((int) $user['id']), (int) $user['id']),
        'photos' => array_map('api_photo_payload', profile_photos_for_user((int) $user['id'])),
    ], 201);
}

function api_profile_verification_selfie(): void
{
    $user = api_require_user();
    save_verification_request((int) $user['id'], $_FILES['selfie'] ?? null);
    api_success('Verification selfie uploaded.', [
        'status' => 'pending',
    ], 201);
}

function api_profile_preview(): void
{
    $user = api_require_user();
    $profile = profile_for_user((int) $user['id']);
    if (!$profile) {
        api_error('Profile not found.', 404);
    }

    api_success('Profile preview loaded.', [
        'profile' => api_profile_payload($profile, (int) $user['id']),
        'verification' => api_verification_payload((int) $user['id']),
    ]);
}

function api_profile_privacy_update(): void
{
    $user = api_require_user();
    $input = api_input();
    $isVisible = !empty($input['is_visible']) || !empty($input['discoverable']);
    ensure_api_profile_exists((int) $user['id']);
    execute_query(
        'UPDATE profiles SET is_visible = ?, updated_at = NOW() WHERE user_id = ?',
        [$isVisible ? 1 : 0, (int) $user['id']]
    );

    api_success('Privacy settings saved.', [
        'profile' => api_profile_payload(profile_for_user((int) $user['id']), (int) $user['id']),
    ]);
}

function api_profile_photo_primary(): void
{
    $user = api_require_user();
    $input = api_input();
    $photoId = api_int($input, 'photo_id');
    $photo = fetch_one('SELECT id FROM profile_images WHERE id = ? AND user_id = ?', [$photoId, (int) $user['id']]);
    if (!$photo) {
        throw new RuntimeException('Photo not found.');
    }

    execute_query('UPDATE profile_images SET is_primary = 0 WHERE user_id = ?', [(int) $user['id']]);
    execute_query('UPDATE profile_images SET is_primary = 1 WHERE id = ? AND user_id = ?', [$photoId, (int) $user['id']]);
    api_success('Main photo updated.', [
        'profile' => api_profile_payload(profile_for_user((int) $user['id']), (int) $user['id']),
    ]);
}

function api_profile_photo_delete(): void
{
    $user = api_require_user();
    $input = api_input();
    $photoId = api_int($input, 'photo_id');
    $photo = fetch_one('SELECT * FROM profile_images WHERE id = ? AND user_id = ?', [$photoId, (int) $user['id']]);
    if (!$photo) {
        throw new RuntimeException('Photo not found.');
    }

    $profile = profile_for_user((int) $user['id']);
    $count = (int) fetch_one('SELECT COUNT(*) AS total FROM profile_images WHERE user_id = ?', [(int) $user['id']])['total'];
    if ($count <= 2 && !empty($profile['is_complete'])) {
        throw new RuntimeException('Keep at least 2 photos on your profile.');
    }

    execute_query('DELETE FROM profile_images WHERE id = ? AND user_id = ?', [$photoId, (int) $user['id']]);
    if (!empty($photo['is_primary'])) {
        $next = fetch_one('SELECT id FROM profile_images WHERE user_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1', [(int) $user['id']]);
        if ($next) {
            execute_query('UPDATE profile_images SET is_primary = 1 WHERE id = ?', [(int) $next['id']]);
        }
    }
    api_sync_profile_completion((int) $user['id']);
    api_success('Photo removed.', [
        'profile' => api_profile_payload(profile_for_user((int) $user['id']), (int) $user['id']),
    ]);
}

function api_profile_photo_reorder(): void
{
    $user = api_require_user();
    $input = api_input();
    $ids = array_values(array_filter(array_map('intval', (array) ($input['photo_ids'] ?? []))));
    if (!$ids) {
        throw new RuntimeException('Choose photos to reorder.');
    }

    foreach ($ids as $index => $photoId) {
        execute_query(
            'UPDATE profile_images SET sort_order = ? WHERE id = ? AND user_id = ?',
            [$index + 1, $photoId, (int) $user['id']]
        );
    }
    api_success('Photo order saved.', [
        'profile' => api_profile_payload(profile_for_user((int) $user['id']), (int) $user['id']),
    ]);
}

function api_account_settings(): void
{
    $user = api_require_user();
    $profile = profile_for_user((int) $user['id']);
    $prefs = notification_preferences((int) $user['id']);
    api_success('Settings loaded.', [
        'privacy' => [
            'show_age' => true,
            'show_city' => true,
            'is_visible' => (bool) ($profile['is_visible'] ?? true),
            'discoverable' => (bool) ($profile['is_visible'] ?? true),
        ],
        'notifications' => [
            'new_matches' => (bool) ($prefs['new_match'] ?? true),
            'new_messages' => (bool) ($prefs['new_message'] ?? true),
            'likes' => (bool) ($prefs['profile_liked'] ?? true),
            'promotions' => (bool) ($prefs['premium_activated'] ?? true),
            'push_enabled' => (bool) ($prefs['push_enabled'] ?? true),
        ],
    ]);
}

function api_account_notifications_update(): void
{
    $user = api_require_user();
    $input = api_input();
    update_notification_preferences((int) $user['id'], [
        'new_match' => !empty($input['new_matches']) ? 1 : 0,
        'new_message' => !empty($input['new_messages']) ? 1 : 0,
        'profile_liked' => !empty($input['likes']) ? 1 : 0,
        'premium_activated' => !empty($input['promotions']) ? 1 : 0,
        'premium_expiring' => !empty($input['promotions']) ? 1 : 0,
        'push_enabled' => !empty($input['push_enabled']) ? 1 : 0,
        'verification_approved' => 1,
        'report_action_update' => 1,
        'boost_ending' => 1,
    ]);

    api_account_settings();
}

function api_account_delete(): void
{
    $user = api_require_user();
    $input = api_input();
    $confirmation = strtoupper(api_string($input, 'confirmation', 20));
    if ($confirmation !== 'DELETE') {
        throw new RuntimeException('Type DELETE to confirm account removal.');
    }

    execute_query('UPDATE users SET account_status = "deleted", updated_at = NOW() WHERE id = ?', [(int) $user['id']]);
    execute_query('DELETE FROM api_tokens WHERE user_id = ?', [(int) $user['id']]);
    api_success('Your account has been removed from Vibely.');
}

function ensure_api_profile_exists(int $userId): void
{
    if (profile_for_user($userId)) {
        return;
    }

    execute_query(
        'INSERT INTO profiles (user_id, name, age, gender, interested_in, city, bio, distance_km, interests_json, dating_intention, is_complete, is_visible, created_at, updated_at)
         VALUES (?, "", 0, "", "everyone", "", "", 25, JSON_ARRAY(), "", 0, 1, NOW(), NOW())',
        [$userId]
    );
}

function normalize_api_prompts(array $input): array
{
    $prompts = [];
    foreach ($input as $prompt => $answer) {
        if (is_array($answer)) {
            $prompt = (string) ($answer['prompt'] ?? $prompt);
            $answer = (string) ($answer['answer'] ?? '');
        }
        $prompt = trim((string) $prompt);
        $answer = trim((string) $answer);
        if ($prompt !== '' && $answer !== '') {
            $prompts[$prompt] = $answer;
        }
    }

    return $prompts;
}
