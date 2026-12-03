<?php

function api_discover_next(): void
{
    $user = api_require_user();
    $ageMin = trim((string) ($_GET['age_min'] ?? ($_GET['min_age'] ?? '')));
    $ageMax = trim((string) ($_GET['age_max'] ?? ($_GET['max_age'] ?? '')));
    $filters = [
        'city' => trim((string) ($_GET['city'] ?? '')),
        'min_age' => $ageMin,
        'max_age' => $ageMax,
        'gender' => trim((string) ($_GET['gender'] ?? '')),
        'interest' => trim((string) ($_GET['interest'] ?? '')),
        'verified_only' => !empty($_GET['verified_only']),
        'distance' => trim((string) ($_GET['distance'] ?? '')),
        'recently_active' => !empty($_GET['recently_active']),
        'exclude_user_ids' => [],
    ];
    $excludeRaw = trim((string) ($_GET['exclude_user_ids'] ?? ''));
    if ($excludeRaw !== '') {
        $filters['exclude_user_ids'] = array_values(array_unique(array_filter(array_map(
            static fn(string $value): int => (int) trim($value),
            explode(',', $excludeRaw)
        ), static fn(int $value): bool => $value > 0)));
    }

    if ($filters['min_age'] !== '' && (!ctype_digit($filters['min_age']) || (int) $filters['min_age'] < 18 || (int) $filters['min_age'] > 99)) {
        api_error('Choose a valid minimum age.', 422, [], 'validation_error');
    }
    if ($filters['max_age'] !== '' && (!ctype_digit($filters['max_age']) || (int) $filters['max_age'] < 18 || (int) $filters['max_age'] > 99)) {
        api_error('Choose a valid maximum age.', 422, [], 'validation_error');
    }
    if ($filters['min_age'] !== '' && $filters['max_age'] !== '' && (int) $filters['min_age'] > (int) $filters['max_age']) {
        api_error('Minimum age cannot be higher than maximum age.', 422, [], 'validation_error');
    }
    if ($filters['interest'] !== '' && mb_strlen($filters['interest']) > 40) {
        api_error('Choose a shorter interest filter.', 422, [], 'validation_error');
    }
    if ($filters['distance'] !== '' && (!ctype_digit($filters['distance']) || (int) $filters['distance'] < 1 || (int) $filters['distance'] > 500)) {
        api_error('Choose a valid distance radius.', 422, [], 'validation_error');
    }

    $profile = profile_for_user((int) $user['id']);
    if (!$profile || !(int) $profile['is_complete']) {
        api_error('Finish your profile before discovery.', 409);
    }

    $unsupportedFilters = [];
    $distanceColumnsAvailable = column_exists('profiles', 'latitude') && column_exists('profiles', 'longitude');
    $viewerHasCoordinates = $distanceColumnsAvailable
        && isset($profile['latitude'], $profile['longitude'])
        && (float) $profile['latitude'] !== 0.0
        && (float) $profile['longitude'] !== 0.0;
    $distanceSupported = $distanceColumnsAvailable && $viewerHasCoordinates;
    if ($filters['distance'] !== '' && !$distanceSupported) {
        $unsupportedFilters[] = 'distance';
        $filters['distance'] = '';
    }

    $advancedKeys = ['min_age', 'max_age', 'gender', 'interest', 'verified_only', 'distance', 'recently_active'];
    $advancedRequested = false;
    foreach ($advancedKeys as $key) {
        if (!empty($filters[$key])) {
            $advancedRequested = true;
            break;
        }
    }
    if ($advancedRequested && !user_has_feature((int) $user['id'], 'advanced_filters')) {
        api_premium_required('Upgrade to Spark to use advanced filters.', 'advanced_filters');
    }

    api_success('Discover profile loaded.', [
        'profile' => api_discover_profile_payload(next_discover_profile((int) $user['id'], $filters)),
        'like_limit' => like_limit_status((int) $user['id']),
        'super_likes' => user_has_feature((int) $user['id'], 'super_likes') ? super_like_limit_status((int) $user['id']) : null,
        'filter_meta' => [
            'unsupported_filters' => $unsupportedFilters,
            'distance_supported' => $distanceSupported,
            'distance_radius_km' => $filters['distance'] !== '' ? (int) $filters['distance'] : null,
            'interest_case_insensitive' => true,
        ],
    ]);
}

function api_swipe(string $choice): void
{
    $user = api_require_user();
    $input = api_input();
    $targetId = api_int($input, 'target_user_id');
    if ($targetId <= 0) {
        throw new RuntimeException('Choose a valid profile.');
    }

    $matchId = record_like_action((int) $user['id'], $targetId, $choice);
    $matchedUser = null;
    if ($matchId !== null) {
        $matchedUser = api_discover_profile_payload(public_profile($targetId));
    }

    api_success($choice === 'like' ? 'Like saved.' : 'Pass saved.', [
        'choice' => $choice,
        'matched' => $matchId !== null,
        'is_match' => $matchId !== null,
        'match_id' => $matchId,
        'matched_user' => $matchedUser,
    ]);
}

function api_super_like(): void
{
    $user = api_require_user();
    $userId = (int) $user['id'];
    if (!user_has_feature($userId, 'super_likes')) {
        api_premium_required('Upgrade to Prime to send Super Likes.', 'super_likes');
    }

    $input = api_input();
    $targetId = api_int($input, 'target_user_id');
    if ($targetId <= 0) {
        throw new RuntimeException('Choose a valid profile.');
    }

    $matchId = record_super_like_action($userId, $targetId);
    $matchedUser = null;
    if ($matchId !== null) {
        $matchedUser = api_discover_profile_payload(public_profile($targetId));
    }

    api_success('Super Like sent.', [
        'choice' => 'super_like',
        'matched' => $matchId !== null,
        'is_match' => $matchId !== null,
        'match_id' => $matchId,
        'matched_user' => $matchedUser,
        'super_likes' => super_like_limit_status($userId),
    ]);
}

function api_super_likes_status(): void
{
    $user = api_require_user();
    $userId = (int) $user['id'];
    if (!user_has_feature($userId, 'super_likes')) {
        api_premium_required('Upgrade to Prime to send Super Likes.', 'super_likes');
    }

    api_success('Super Like status loaded.', [
        'super_likes' => super_like_limit_status($userId),
    ]);
}

function api_rewind(): void
{
    $user = api_require_user();
    $userId = (int) $user['id'];

    if (!user_has_feature($userId, 'rewind')) {
        api_premium_required('Upgrade to Spark to rewind your last pass.', 'rewind');
    }

    $profile = rewind_last_passed_profile($userId);
    api_success($profile ? 'Last pass restored.' : 'No skipped profile is available to rewind.', [
        'profile' => api_discover_profile_payload($profile),
    ]);
}
