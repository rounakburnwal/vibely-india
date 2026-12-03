<?php

require __DIR__ . '/bootstrap.php';

$requestRoute = clean_route_from_request();
$route = $_GET['route'] ?? null;
if (!is_string($route) || $route === '') {
    $route = $requestRoute;
}
if ($requestRoute === 'chat-media' || $route === 'chat-media') {
    chat_media_private_headers();
    $member = current_user();
    if (!$member) {
        chat_media_fail(401);
    }
    $matchId = filter_var($_GET['match_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $messageId = filter_var($_GET['message_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($matchId === false || $messageId === false) {
        chat_media_fail(404);
    }
    serve_chat_media($matchId, $messageId, (int) $member['id']);
}
$publicRouteRedirects = [
    'privacy' => 'privacy-policy',
    'privacy-policy' => 'privacy-policy',
    'terms' => 'terms',
    'guidelines' => 'community-guidelines',
    'community-guidelines' => 'community-guidelines',
    'delete-account' => 'delete-account',
    'support' => 'support',
    'contact' => 'support',
];
$publicStandalonePages = [
    'privacy-policy' => 'privacy-policy.php',
    'terms' => 'terms.php',
    'community-guidelines' => 'community-guidelines.php',
    'delete-account' => 'delete-account.php',
    'support' => 'support.php',
];

if (is_get_legacy_index_route()) {
    $legacyRoute = trim((string) ($_GET['route'] ?? ''), '/');
    $redirectParams = $_GET;
    unset($redirectParams['route']);
    if (isset($publicRouteRedirects[$legacyRoute])) {
        header('Location: ' . base_url($publicRouteRedirects[$legacyRoute]), true, 301);
        exit;
    }
    if (!in_array($legacyRoute, ['payments/payu/success', 'payments/payu/failure', 'payments/payu/webhook'], true)) {
        header('Location: ' . app_url($legacyRoute, $redirectParams), true, 301);
        exit;
    }
}

if (in_array((string) $route, ['admin', 'admin-login'], true) && !is_admin_request_context()) {
    $target = admin_panel_url($route === 'admin-login' ? 'login' : '');
    if (preg_match('#^https?://#i', $target)) {
        header('Location: ' . $target, true, 302);
        exit;
    }
}

$dbReady = db_available();
$user = null;

try {
    if ($dbReady) {
        $user = current_user();
        $route = $route ?: 'home';
        if ($route === 'messages-feed') {
            $user = require_auth();
            $matchId = (int) ($_GET['match_id'] ?? 0);
            if (!$matchId || !match_for_user($matchId, (int) $user['id'])) {
                json_response(['ok' => false, 'error' => 'You are not allowed to view this match.'], 403);
            }
            mark_messages_seen($matchId, (int) $user['id']);
            json_response(['ok' => true, 'messages' => formatted_messages_for_match($matchId, (int) $user['id'])]);
        }
        if ($route === 'verification-file') {
            require_admin();
            $request = fetch_one('SELECT * FROM verification_requests WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
            if (!$request || empty($request['selfie_path'])) {
                http_response_code(404);
                exit('Not found');
            }
            $path = realpath(APP_ROOT . '/' . $request['selfie_path']);
            $allowedRoot = realpath(APP_ROOT . '/storage/verification');
            if (!$path || !$allowedRoot || !is_file($path) || !str_starts_with($path, $allowedRoot . DIRECTORY_SEPARATOR)) {
                http_response_code(404);
                exit('Not found');
            }
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? (string) finfo_file($finfo, $path) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                http_response_code(404);
                exit('Not found');
            }
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, no-store');
            header('Content-Type: ' . $mime);
            readfile($path);
            exit;
        }
        if (in_array($route, ['payments/payu/success', 'payments/payu/failure', 'payments/payu/webhook'], true)) {
            if (!payu_is_configured()) {
                http_response_code(503);
                exit('Payments are disabled.');
            }
            $payload = array_merge($_GET, $_POST);
            if ($route === 'payments/payu/webhook') {
                $paymentId = null;
                if (!empty($payload['txnid'])) {
                    $payment = fetch_one('SELECT id FROM payments WHERE txnid = ? LIMIT 1', [(string) $payload['txnid']]);
                    $paymentId = $payment ? (int) $payment['id'] : null;
                }
                if (empty($payload['txnid']) || empty($payload['hash'])) {
                    execute_query(
                        'INSERT INTO payment_webhook_logs (gateway, payment_id, event_type, provider_event_id, payload_json, status, ip_address, created_at, updated_at)
                         VALUES ("payu", ?, "invalid_missing_required_fields", ?, ?, "failed", ?, NOW(), NOW())',
                        [
                            $paymentId,
                            substr((string) ($payload['mihpayid'] ?? $payload['txnid'] ?? ''), 0, 160) ?: null,
                            json_encode(redact_sensitive_payload($payload)),
                            admin_ip_address(),
                        ]
                    );
                    log_payment_event($paymentId, 'payu_webhook_missing_required_fields', 'webhook', $payload, 'failed');
                    json_response(['ok' => false, 'error' => 'Invalid PayU webhook payload.'], 400);
                }
                execute_query(
                    'INSERT INTO payment_webhook_logs (gateway, payment_id, event_type, provider_event_id, payload_json, status, ip_address, created_at, updated_at)
                     VALUES ("payu", ?, ?, ?, ?, "received", ?, NOW(), NOW())',
                    [
                        $paymentId,
                        substr((string) ($payload['status'] ?? 'callback'), 0, 120),
                        substr((string) ($payload['mihpayid'] ?? $payload['txnid'] ?? ''), 0, 160) ?: null,
                        json_encode(redact_sensitive_payload($payload)),
                        admin_ip_address(),
                    ]
                );
                if (!verifyPayuResponseHash($payload)) {
                    execute_query(
                        'UPDATE payment_webhook_logs
                         SET status = "failed", updated_at = NOW()
                         WHERE gateway = "payu" AND provider_event_id = ? AND status = "received"
                         ORDER BY id DESC LIMIT 1',
                        [substr((string) ($payload['mihpayid'] ?? $payload['txnid'] ?? ''), 0, 160) ?: null]
                    );
                    log_payment_event($paymentId, 'payu_webhook_hash_validation_failed', 'webhook', $payload, 'failed');
                    json_response(['ok' => false, 'error' => 'PayU webhook validation failed.'], 400);
                }
                try {
                    strtolower((string) ($payload['status'] ?? '')) === 'success'
                        ? handlePayuSuccess($payload)
                        : handlePayuFailure($payload);
                } catch (Throwable $callbackError) {
                    execute_query(
                        'UPDATE payment_webhook_logs
                         SET status = "failed", updated_at = NOW()
                         WHERE gateway = "payu" AND provider_event_id = ? AND status = "received"
                         ORDER BY id DESC LIMIT 1',
                        [substr((string) ($payload['mihpayid'] ?? $payload['txnid'] ?? ''), 0, 160) ?: null]
                    );
                    log_payment_event($paymentId, 'payu_webhook_validation_failed', 'webhook', ['error' => $callbackError->getMessage(), 'txnid' => (string) $payload['txnid']], 'failed');
                    json_response(['ok' => false, 'error' => 'PayU webhook could not be verified.'], 400);
                }
                json_response(['ok' => true]);
            }

            if ($route === 'payments/payu/success') {
                try {
                    handlePayuSuccess($payload);
                    flash('success', 'Payment verified and premium is active.');
                } catch (Throwable $callbackError) {
                    log_payment_event(null, 'payu_success_redirect_failed', 'callback', ['error' => $callbackError->getMessage(), 'txnid' => (string) ($payload['txnid'] ?? '')], 'failed');
                    flash('error', 'We could not verify that payment yet. If money was deducted, your premium will update after PayU confirmation.');
                }
                redirect_to('premium');
            }

            try {
                handlePayuFailure($payload);
                flash('error', 'Payment was not completed. Your plan was not activated.');
            } catch (Throwable $callbackError) {
                log_payment_event(null, 'payu_failure_redirect_failed', 'callback', ['error' => $callbackError->getMessage(), 'txnid' => (string) ($payload['txnid'] ?? '')], 'failed');
                flash('error', 'Payment could not be verified. Please check your premium status or try again.');
            }
            redirect_to('premium');
        }
        if ($route === 'payments/native/payu/checkout') {
            $paymentId = (int) ($_GET['id'] ?? 0);
            $signature = (string) ($_GET['sig'] ?? '');
            $payment = fetch_one(
                'SELECT payments.*, subscription_plans.slug, subscription_plans.name, subscription_plans.duration_days, subscription_plans.price_inr
                 FROM payments
                 INNER JOIN subscription_plans ON subscription_plans.id = payments.plan_id
                 WHERE payments.id = ? AND payments.gateway = "payu"
                 LIMIT 1',
                [$paymentId]
            );
            if (!$payment || $signature === '' || !hash_equals(native_payu_checkout_signature($payment), $signature)) {
                http_response_code(404);
                exit('Payment link not found.');
            }
            if ($payment['status'] !== 'pending') {
                http_response_code(409);
                exit('This payment is no longer pending.');
            }
            if (strtotime((string) $payment['created_at']) < time() - 1800) {
                http_response_code(410);
                $checkoutExpired = true;
                $checkoutMessage = 'This payment link has expired. Please start a fresh premium checkout from the app.';
                $payuPayload = [];
                $payuReady = false;
                header('Content-Type: text/html; charset=UTF-8');
                header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self' https://secure.payu.in https://test.payu.in; base-uri 'self'; frame-ancestors 'none'; object-src 'none'");
                require APP_ROOT . '/views/payments/native_payu_checkout.php';
                exit;
            }
            $paymentUser = fetch_one('SELECT * FROM users WHERE id = ?', [(int) $payment['user_id']]);
            if (!$paymentUser) {
                http_response_code(404);
                exit('Payment user not found.');
            }
            $payuPayload = payu_payload_for_payment($payment, $paymentUser);
            $payuReady = payu_payload_ready($payuPayload);
            header('Content-Type: text/html; charset=UTF-8');
            header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self' https://secure.payu.in https://test.payu.in; base-uri 'self'; frame-ancestors 'none'; object-src 'none'");
            require APP_ROOT . '/views/payments/native_payu_checkout.php';
            exit;
        }
        if (app_setting_bool('maintenance_mode')) {
            $isAdmin = $user && admin_profile_for_user((int) $user['id']);
            if (!$isAdmin && !in_array($route, ['login', 'logout', 'admin', 'admin-login'], true)) {
                $route = 'maintenance';
            }
        }
        handle_post($route);
        $user = current_user();
    } else {
        $route = $route ?: 'home';
    }
} catch (Throwable $e) {
    $isFriendlyError = $e instanceof RuntimeException && !($e instanceof PDOException);
    $message = (!empty($config['app']['debug']) || $isFriendlyError) ? $e->getMessage() : 'Something went wrong. Please refresh and try again.';
    if (wants_json()) {
        json_response(['ok' => false, 'error' => $message], 400);
    }
    flash('error', $message);
}

if (is_string($route) && isset($publicStandalonePages[$route]) && !is_get_legacy_index_route()) {
    require APP_ROOT . '/' . $publicStandalonePages[$route];
    exit;
}

$routes = [
    'home' => ['view' => 'home.php', 'title' => 'Meet people who match your vibe', 'auth' => false],
    'splash' => ['view' => 'splash.php', 'title' => 'Vibely', 'auth' => false],
    'onboarding' => ['view' => 'onboarding.php', 'title' => 'Welcome', 'auth' => false],
    'login' => ['view' => 'login.php', 'title' => 'Sign in', 'auth' => false],
    'signup' => ['view' => 'signup.php', 'title' => 'Create account', 'auth' => false],
    'profile-setup' => ['view' => 'profile_setup.php', 'title' => 'Profile setup', 'auth' => true],
    'verification' => ['view' => 'verification.php', 'title' => 'Selfie verification', 'auth' => true],
    'discover' => ['view' => 'discover.php', 'title' => 'Discover', 'auth' => true, 'profile' => true],
    'match' => ['view' => 'match.php', 'title' => 'New match', 'auth' => true, 'profile' => true],
    'matches' => ['view' => 'chat_list.php', 'title' => 'Matches', 'auth' => true, 'profile' => true],
    'chats' => ['view' => 'chat_list.php', 'title' => 'Chats', 'auth' => true, 'profile' => true],
    'chat' => ['view' => 'chat.php', 'title' => 'Chat', 'auth' => true, 'profile' => true],
    'likes' => ['view' => 'likes.php', 'title' => 'Likes', 'auth' => true, 'profile' => true],
    'premium' => ['view' => 'premium.php', 'title' => 'Premium', 'auth' => true],
    'notifications' => ['view' => 'notifications.php', 'title' => 'Notifications', 'auth' => true],
    'payment' => ['view' => 'payment.php', 'title' => 'Secure payment', 'auth' => true],
    'payments/payu/start' => ['view' => 'premium.php', 'title' => 'Premium', 'auth' => true],
    'settings' => ['view' => 'settings.php', 'title' => 'Settings', 'auth' => true],
    'safety' => ['view' => 'safety.php', 'title' => 'Safety', 'auth' => true],
    'admin-login' => ['view' => 'admin/login.php', 'title' => 'Admin sign in', 'auth' => false],
    'admin' => ['view' => 'admin/index.php', 'title' => 'Admin', 'auth' => true, 'admin' => true],
    'maintenance' => ['view' => 'maintenance.php', 'title' => 'Maintenance', 'auth' => false],
    'privacy' => ['view' => 'privacy.php', 'title' => 'Privacy Policy', 'auth' => false],
    'terms' => ['view' => 'terms.php', 'title' => 'Terms', 'auth' => false],
    'guidelines' => ['view' => 'guidelines.php', 'title' => 'Community Guidelines', 'auth' => false],
    'support' => ['view' => 'support.php', 'title' => 'Support', 'auth' => false],
    'contact' => ['view' => 'contact.php', 'title' => 'Contact', 'auth' => false],
];

if ($route === 'logout') {
    logout_user();
    redirect_to('splash');
}

if (!isset($routes[$route])) {
    http_response_code(404);
    $route = 'splash';
    flash('error', 'That page does not exist.');
}

$page = $routes[$route];

if (!$dbReady && !in_array($route, ['splash', 'onboarding'], true)) {
    $page = ['view' => 'setup.php', 'title' => 'Database setup', 'auth' => false];
}

if ($dbReady && ($page['auth'] ?? false)) {
    $user = require_auth();

    if ($page['admin'] ?? false) {
        $user = require_admin();
    }

    if (app_setting_bool('verification_required')
        && empty($user['is_verified'])
        && in_array($route, ['discover', 'matches', 'chats', 'chat', 'likes'], true)
    ) {
        flash('error', 'Selfie verification is required before discovery right now.');
        redirect_to('verification');
    }

    if ($page['profile'] ?? false) {
        $profile = profile_for_user((int) $user['id']);
        if (!$profile || !(int) $profile['is_complete']) {
            flash('error', 'Finish your profile before entering discovery.');
            redirect_to('profile-setup');
        }
    }
}

$title = $page['title'];
require APP_ROOT . '/views/layout/header.php';
require APP_ROOT . '/views/' . $page['view'];
require APP_ROOT . '/views/layout/footer.php';

function clean_route_from_request(): ?string
{
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $path = is_string($path) ? $path : '';
    $path = '/' . trim($path, '/');

    $basePath = '';
    if (defined('BASE_URL') && BASE_URL !== '') {
        $basePath = rtrim((string) parse_url(BASE_URL, PHP_URL_PATH), '/');
    }
    if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
        $path = substr($path, strlen($basePath));
        $path = '/' . trim($path, '/');
    }

    $cleanPath = trim(rawurldecode($path), '/');
    if ($cleanPath === '' || $cleanPath === 'index.php') {
        return null;
    }
    if (str_contains($cleanPath, '..') || str_contains($cleanPath, '\\') || str_contains($cleanPath, '.')) {
        return null;
    }

    return $cleanPath;
}

function is_get_legacy_index_route(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return false;
    }
    if (!isset($_GET['route']) || !is_string($_GET['route']) || $_GET['route'] === '') {
        return false;
    }

    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    return is_string($path) && str_ends_with($path, '/index.php');
}
