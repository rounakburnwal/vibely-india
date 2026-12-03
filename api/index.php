<?php

require __DIR__ . '/../bootstrap.php';
require APP_ROOT . '/includes/api-response-helper.php';
require APP_ROOT . '/includes/api-auth-helper.php';
require APP_ROOT . '/api/auth.php';
require APP_ROOT . '/api/profile.php';
require APP_ROOT . '/api/discover.php';
require APP_ROOT . '/api/likes.php';
require APP_ROOT . '/api/matches.php';
require APP_ROOT . '/api/chat.php';
require APP_ROOT . '/api/support.php';
require APP_ROOT . '/api/premium.php';
require APP_ROOT . '/api/safety.php';
require APP_ROOT . '/api/referrals.php';
require APP_ROOT . '/api/pre_join.php';

if (!headers_sent()) {
    header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept');
    header('Access-Control-Allow-Methods: GET, HEAD, POST, OPTIONS');
    header('Access-Control-Allow-Origin: *');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    api_success('OK');
}

api_cleanup_expired_tokens();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php'));
$prefix = rtrim($scriptDir, '/');
if ($prefix !== '' && str_starts_with($path, $prefix)) {
    $path = substr($path, strlen($prefix));
}
$path = '/' . trim($path, '/');

try {
    if ($method === 'POST' && $path === '/auth/signup') {
        api_auth_signup();
    } elseif ($method === 'POST' && $path === '/auth/login') {
        api_auth_login();
    } elseif ($method === 'POST' && $path === '/auth/google') {
        api_auth_google();
    } elseif ($method === 'POST' && $path === '/auth/logout') {
        api_auth_logout();
    } elseif ($method === 'GET' && $path === '/auth/me') {
        api_auth_me();
    } elseif ($method === 'POST' && $path === '/pre-join') {
        api_pre_join_submit();
    } elseif ($method === 'POST' && $path === '/pre-join/share') {
        api_pre_join_share();
    } elseif ($method === 'GET' && $path === '/profile/me') {
        api_profile_me();
    } elseif ($method === 'POST' && $path === '/profile/update') {
        api_profile_update();
    } elseif ($method === 'POST' && $path === '/profile/photos') {
        api_profile_photos();
    } elseif ($method === 'POST' && $path === '/profile/photo-primary') {
        api_profile_photo_primary();
    } elseif ($method === 'POST' && $path === '/profile/photo-delete') {
        api_profile_photo_delete();
    } elseif ($method === 'POST' && $path === '/profile/photo-reorder') {
        api_profile_photo_reorder();
    } elseif ($method === 'POST' && $path === '/profile/prompts') {
        api_profile_prompts();
    } elseif ($method === 'POST' && $path === '/profile/interests') {
        api_profile_interests();
    } elseif ($method === 'POST' && $path === '/profile/privacy') {
        api_profile_privacy_update();
    } elseif ($method === 'POST' && $path === '/profile/verification-selfie') {
        api_profile_verification_selfie();
    } elseif ($method === 'GET' && $path === '/profile/preview') {
        api_profile_preview();
    } elseif ($method === 'GET' && $path === '/account/settings') {
        api_account_settings();
    } elseif ($method === 'POST' && $path === '/account/notifications') {
        api_account_notifications_update();
    } elseif ($method === 'POST' && $path === '/account/delete') {
        api_account_delete();
    } elseif ($method === 'GET' && $path === '/discover') {
        api_discover_next();
    } elseif ($method === 'POST' && $path === '/swipe/like') {
        api_swipe('like');
    } elseif ($method === 'POST' && $path === '/swipe/pass') {
        api_swipe('pass');
    } elseif ($method === 'POST' && $path === '/swipe/super-like') {
        api_super_like();
    } elseif ($method === 'POST' && $path === '/rewind') {
        api_rewind();
    } elseif ($method === 'GET' && $path === '/super-likes/status') {
        api_super_likes_status();
    } elseif ($method === 'GET' && $path === '/likes/received') {
        api_likes_received();
    } elseif ($method === 'GET' && $path === '/matches') {
        api_matches_index();
    } elseif ($method === 'GET' && preg_match('#^/matches/(\d+)$#', $path, $m)) {
        api_match_show((int) $m[1]);
    } elseif ($method === 'GET' && preg_match('#^/chat/(\d+)$#', $path, $m)) {
        api_chat_show((int) $m[1]);
    } elseif (in_array($method, ['GET', 'HEAD'], true) && preg_match('#\A/chat/([1-9][0-9]{0,9})/media/([1-9][0-9]{0,9})\z#', $path, $m)) {
        api_chat_media((int) $m[1], (int) $m[2]);
    } elseif ($method === 'POST' && preg_match('#^/chat/(\d+)/send$#', $path, $m)) {
        api_chat_send((int) $m[1]);
    } elseif ($method === 'POST' && preg_match('#^/chat/(\d+)/photo$#', $path, $m)) {
        api_chat_photo((int) $m[1]);
    } elseif ($method === 'POST' && preg_match('#^/chat/(\d+)/audio$#', $path, $m)) {
        api_chat_audio((int) $m[1]);
    } elseif ($method === 'POST' && preg_match('#^/chat/(\d+)/typing$#', $path, $m)) {
        api_chat_typing((int) $m[1]);
    } elseif ($method === 'POST' && preg_match('#^/chat/(\d+)/seen$#', $path, $m)) {
        api_chat_seen((int) $m[1]);
    } elseif ($method === 'POST' && preg_match('#^/chat/(\d+)/messages/(\d+)/reaction$#', $path, $m)) {
        api_chat_reaction((int) $m[1], (int) $m[2]);
    } elseif ($method === 'GET' && preg_match('#^/chat/(\d+)/receipts$#', $path, $m)) {
        api_chat_receipts((int) $m[1]);
    } elseif ($method === 'GET' && $path === '/support/chat') {
        api_support_chat();
    } elseif ($method === 'POST' && $path === '/support/chat/message') {
        api_support_chat_message();
    } elseif ($method === 'GET' && $path === '/plans') {
        api_plans_index();
    } elseif ($method === 'POST' && $path === '/payu/start') {
        api_payu_start();
    } elseif ($method === 'GET' && $path === '/subscription/status') {
        api_subscription_status();
    } elseif ($method === 'GET' && $path === '/boost/status') {
        api_boost_status();
    } elseif ($method === 'POST' && $path === '/boost/activate') {
        api_boost_activate();
    } elseif ($method === 'GET' && $path === '/boost/history') {
        api_boost_history();
    } elseif ($method === 'POST' && $path === '/report-user') {
        api_report_user();
    } elseif ($method === 'POST' && $path === '/block-user') {
        api_block_user();
    } elseif ($method === 'GET' && $path === '/blocked-users') {
        api_blocked_users();
    } elseif ($method === 'POST' && $path === '/unblock-user') {
        api_unblock_user();
    } elseif ($method === 'POST' && $path === '/unmatch-user') {
        api_unmatch_user();
    } elseif ($method === 'POST' && $path === '/device-token') {
        api_device_token();
    } elseif ($method === 'POST' && $path === '/device/register') {
        api_device_register();
    } elseif ($method === 'POST' && $path === '/device/unregister') {
        api_device_unregister();
    } elseif ($method === 'POST' && $path === '/notifications/test') {
        api_notifications_test();
    } elseif ($method === 'GET' && $path === '/referrals/dashboard') {
        api_referral_dashboard();
    } elseif ($method === 'POST' && $path === '/referrals/apply') {
        api_referral_apply();
    } elseif ($method === 'POST' && $path === '/referrals/process') {
        api_referral_process();
    } else {
        api_error('API endpoint not found.', 404);
    }
} catch (RateLimitException $e) {
    api_error($e->getMessage(), 429, [], 'rate_limited');
} catch (RuntimeException $e) {
    $message = api_safe_error_message($e->getMessage(), 'Something went wrong. Please try again.');
    $errors = [];
    if ($message !== $e->getMessage()) {
        $errors['debug_id'] = api_log_internal_error($e, 'runtime_exception');
    }
    api_error($message, 400, $errors, 'validation_error');
} catch (PDOException $e) {
    $debugId = api_log_internal_error($e, 'database_exception');
    api_error('Database error. Please try again.', 500, ['debug_id' => $debugId], 'server_error');
} catch (Throwable $e) {
    $debugId = api_log_internal_error($e, 'throwable');
    api_error('Something went wrong. Please try again.', 500, ['debug_id' => $debugId], 'server_error');
}
