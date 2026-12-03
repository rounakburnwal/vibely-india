<?php

function api_likes_received(): void
{
    $user = api_require_user();
    $userId = (int) $user['id'];
    $canSeeFullLikes = user_has_feature($userId, 'see_who_liked_me');
    $likes = likes_received($userId);

    $payload = array_map(
        function (array $like) use ($canSeeFullLikes): array {
            $profile = profile_for_user((int) $like['actor_user_id']);
            $imageUrl = !empty($like['thumbnail_path'])
                ? upload_url((string) $like['thumbnail_path'])
                : (!empty($like['image_path']) ? upload_url((string) $like['image_path']) : null);

            if (!$canSeeFullLikes) {
                return [
                    'user_id' => (int) $like['actor_user_id'],
                    'name' => 'Someone',
                    'age' => 0,
                    'city' => '',
                    'is_verified' => false,
                    'image_url' => null,
                    'bio' => null,
                    'interests' => [],
                    'liked_at' => $like['created_at'],
                    'locked' => true,
                    'can_like_back' => false,
                ];
            }

            return [
                'user_id' => (int) $like['actor_user_id'],
                'name' => (string) $like['name'],
                'age' => (int) $like['age'],
                'city' => (string) $like['city'],
                'is_verified' => (bool) $like['is_verified'],
                'image_url' => $imageUrl,
                'bio' => !empty($profile['bio']) ? (string) $profile['bio'] : null,
                'interests' => json_list($profile['interests_json'] ?? null),
                'liked_at' => $like['created_at'],
                'locked' => false,
                'can_like_back' => true,
            ];
        },
        $likes
    );

    api_success('Likes received loaded.', [
        'likes' => $payload,
        'locked' => !$canSeeFullLikes,
        'tier' => premium_tier_for_user($userId),
        'teaser_count' => count($likes),
        'visible_count' => $canSeeFullLikes ? count($likes) : 0,
        'can_see_full_likes' => $canSeeFullLikes,
        'upgrade_message' => $canSeeFullLikes ? null : 'Upgrade to Spark to see who liked you.',
    ]);
}
