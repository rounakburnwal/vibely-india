<?php

function handle_post(string $route): void
{
    if (!is_post()) {
        return;
    }

    verify_csrf();
    $action = $_POST['action'] ?? $route;

    switch ($action) {
        case 'signup':
            handle_signup();
            break;
        case 'login':
            handle_login();
            break;
        case 'save_profile':
            handle_save_profile();
            break;
        case 'verification':
            handle_verification();
            break;
        case 'discover_action':
            handle_discover_action();
            break;
        case 'send_message':
            handle_send_message();
            break;
        case 'report_user':
            handle_report_user();
            break;
        case 'report_message':
            handle_report_message();
            break;
        case 'block_user':
            handle_block_user();
            break;
        case 'unblock_user':
            handle_unblock_user();
            break;
        case 'update_privacy':
            handle_update_privacy();
            break;
        case 'update_notification_preferences':
            handle_update_notification_preferences();
            break;
        case 'mark_notifications_read':
            handle_mark_notifications_read();
            break;
        case 'delete_account_request':
            handle_delete_account_request();
            break;
        case 'save_device_token':
            handle_save_device_token();
            break;
        case 'start_payu_payment':
            handle_start_payu_payment();
            break;
        case 'payment_failed':
            handle_payment_failed();
            break;
        case 'activate_boost':
            handle_activate_boost();
            break;
        case 'admin_verify':
            handle_admin_verify();
            break;
        case 'admin_user_verify':
            handle_admin_user_verify();
            break;
        case 'admin_user_status':
            handle_admin_user_status();
            break;
        case 'admin_force_logout':
            handle_admin_force_logout();
            break;
        case 'admin_user_note':
            handle_admin_user_note();
            break;
        case 'admin_report_status':
            handle_admin_report_status();
            break;
        case 'admin_message_report_status':
            handle_admin_message_report_status();
            break;
        case 'admin_photo_status':
            handle_admin_photo_status();
            break;
        case 'admin_bulk_photo_status':
            handle_admin_bulk_photo_status();
            break;
        case 'admin_warn_user':
            handle_admin_warn_user();
            break;
        case 'admin_subscription_status':
            handle_admin_subscription_status();
            break;
        case 'admin_payment_note':
            handle_admin_payment_note();
            break;
        case 'admin_payment_review':
            handle_admin_payment_review();
            break;
        case 'admin_subscription_note':
            handle_admin_subscription_note();
            break;
        case 'admin_grant_complimentary_subscription':
            handle_admin_grant_complimentary_subscription();
            break;
        case 'admin_update_settings':
            handle_admin_update_settings();
            break;
        case 'admin_change_password':
            handle_admin_change_password();
            break;
        case 'admin_pre_join_lead_status':
            handle_admin_pre_join_lead_status();
            break;
        case 'admin_pre_join_lead_note':
            handle_admin_pre_join_lead_note();
            break;
        case 'admin_pre_join_lead_delete':
            handle_admin_pre_join_lead_delete();
            break;
        case 'admin_support_status':
            handle_admin_support_status();
            break;
        case 'admin_support_note':
            handle_admin_support_note();
            break;
        case 'admin_support_approve_change':
            handle_admin_support_approve_change();
            break;
        case 'admin_support_delete_account':
            handle_admin_support_delete_account();
            break;
        case 'admin_support_escalate':
            handle_admin_support_escalate();
            break;
        case 'admin_support_chat_reply':
            handle_admin_support_chat_reply();
            break;
        default:
            throw new RuntimeException('Unknown action.');
    }
}

function handle_signup(): void
{
    require_guest();
    if (!app_setting_bool('registration_open')) {
        throw new RuntimeException('Registration is temporarily closed.');
    }
    rate_limit('signup:' . ($_SERVER['REMOTE_ADDR'] ?? 'local'), 5, 600);
    $email = normalize_email_address((string) ($_POST['email'] ?? ''));
    $phone = normalize_phone_number((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (strlen($password) < 8) {
        throw new RuntimeException('Use at least 8 characters for your password.');
    }

    $userId = create_user($email, $phone, $password);
    $user = fetch_one('SELECT * FROM users WHERE id = ?', [$userId]);
    login_user($user);
    notification_preferences($userId);
    track_event($userId, 'signup_conversion', ['method' => $email ? 'email' : 'phone']);
    flash('success', 'Welcome to Vibely. Build your profile to begin.');
    redirect_to('profile-setup');
}

function handle_login(): void
{
    require_guest();
    rate_limit('login:' . ($_SERVER['REMOTE_ADDR'] ?? 'local'), 8, 600);
    $login = trim((string) ($_POST['login'] ?? ''));
    $login = normalize_login_identifier($login);
    $password = (string) ($_POST['password'] ?? '');

    $user = find_user_by_login($login);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        throw new RuntimeException('Invalid login details.');
    }
    if (!in_array(($user['account_status'] ?? 'active'), ['active', 'pending_verification'], true)) {
        throw new RuntimeException('This account is currently unavailable. Contact support if this feels wrong.');
    }
    if (($user['role'] ?? 'member') === 'admin') {
        redirect_to('admin-login');
    }

    login_user($user);
    flash('success', 'You are back in.');
    redirect_to('discover');
}

function handle_save_profile(): void
{
    $user = require_auth();
    $prompts = [];
    foreach ((array) ($_POST['prompts'] ?? []) as $prompt => $answer) {
        $prompts[$prompt] = trim((string) $answer);
    }

    $profileData = [
        'name' => $_POST['name'] ?? '',
        'date_of_birth' => $_POST['date_of_birth'] ?? '',
        'gender' => $_POST['gender'] ?? '',
        'city' => $_POST['city'] ?? '',
        'bio' => $_POST['bio'] ?? '',
        'distance_km' => $_POST['distance_km'] ?? 25,
        'interests' => $_POST['interests'] ?? [],
        'dating_intention' => $_POST['dating_intention'] ?? '',
        'prompts' => $prompts,
    ];

    $existingPhotoCount = count(profile_photos_for_user((int) $user['id']));
    $newPhotoCount = 0;
    if (!empty($_FILES['photos']['name']) && is_array($_FILES['photos']['name'])) {
        foreach ($_FILES['photos']['name'] as $name) {
            if (trim((string) $name) !== '') {
                $newPhotoCount++;
            }
        }
    }

    try {
        validate_profile_data($profileData);
        if (($existingPhotoCount + $newPhotoCount) < 2) {
            throw new RuntimeException('Upload at least two photos.');
        }
        save_profile((int) $user['id'], $profileData);
    } catch (RuntimeException $e) {
        remember_profile_setup_form($profileData, $e->getMessage());
        throw $e;
    }

    track_event((int) $user['id'], 'onboarding_completion', ['profile_strength' => profile_strength((int) $user['id'])['score']]);

    if (!empty($_FILES['photos']['name'][0])) {
        rate_limit('upload_photos:' . (int) $user['id'], 12, 3600);
        try {
            foreach (normalize_uploads($_FILES['photos']) as $index => $file) {
                save_uploaded_photo((int) $user['id'], $file, $index === 0);
            }
        } catch (RuntimeException $e) {
            remember_profile_setup_form($profileData, $e->getMessage());
            throw $e;
        }
    }

    unset($_SESSION['profile_setup_old']);
    flash('success', 'Profile saved beautifully.');
    redirect_to('verification');
}

function remember_profile_setup_form(array $data, string $errorMessage): void
{
    $old = [
        'name' => trim((string) ($data['name'] ?? '')),
        'date_of_birth' => trim((string) ($data['date_of_birth'] ?? '')),
        'gender' => trim((string) ($data['gender'] ?? '')),
        'city' => trim((string) ($data['city'] ?? '')),
        'bio' => trim((string) ($data['bio'] ?? '')),
        'distance_km' => (int) ($data['distance_km'] ?? 25),
        'dating_intention' => trim((string) ($data['dating_intention'] ?? '')),
        'interests' => array_values(array_filter(array_map('trim', (array) ($data['interests'] ?? [])))),
        'prompts' => array_map(fn ($value): string => trim((string) $value), (array) ($data['prompts'] ?? [])),
    ];

    if (str_contains($errorMessage, 'valid city')) {
        $old['city'] = '';
    } elseif (str_contains($errorMessage, '18 and above') || str_contains($errorMessage, 'Minimum age')) {
        $old['date_of_birth'] = '';
    } elseif (str_contains($errorMessage, 'at least two interests')) {
        $old['interests'] = [];
    }

    $_SESSION['profile_setup_old'] = $old;
}

function handle_verification(): void
{
    $user = require_auth();
    rate_limit('verification:' . (int) $user['id'], 3, 3600);
    save_verification_request((int) $user['id'], $_FILES['selfie'] ?? null);
    flash('success', 'Verification request submitted. An admin can approve it from the panel.');
    redirect_to('discover');
}

function handle_discover_action(): void
{
    $user = require_auth();
    rate_limit('swipe:' . (int) $user['id'], 120, 3600);
    $targetId = (int) ($_POST['target_user_id'] ?? 0);
    $choice = ($_POST['choice'] ?? '') === 'like' ? 'like' : 'pass';

    $matchId = record_like_action((int) $user['id'], $targetId, $choice);
    if ($matchId) {
        redirect_to('discover', ['matched' => $matchId]);
    }

    flash('success', $choice === 'like' ? 'Like sent.' : 'Passed for now.');
    redirect_to('discover');
}

function handle_send_message(): void
{
    $user = require_auth();
    rate_limit('message:' . (int) $user['id'], 40, 60);
    $matchId = (int) ($_POST['match_id'] ?? 0);
    send_message($matchId, (int) $user['id'], (string) ($_POST['body'] ?? ''));
    if (wants_json()) {
        json_response(['ok' => true, 'messages' => formatted_messages_for_match($matchId, (int) $user['id'])]);
    }
    redirect_to('chat', ['id' => $matchId]);
}

function handle_report_user(): void
{
    $user = require_auth();
    create_report(
        (int) $user['id'],
        (int) ($_POST['reported_user_id'] ?? 0),
        (string) ($_POST['reason'] ?? 'Safety concern'),
        (string) ($_POST['details'] ?? '')
    );

    flash('success', 'Thanks for helping keep Vibely safe.');
    redirect_to('safety');
}

function handle_report_message(): void
{
    $user = require_auth();
    create_message_report(
        (int) $user['id'],
        (int) ($_POST['message_id'] ?? 0),
        (string) ($_POST['reason'] ?? 'Other'),
        (string) ($_POST['details'] ?? '')
    );
    flash('success', 'Thanks for helping keep Vibely safe.');
    redirect_to('chat', ['id' => (int) ($_POST['match_id'] ?? 0)]);
}

function handle_block_user(): void
{
    $user = require_auth();
    block_user((int) $user['id'], (int) ($_POST['blocked_user_id'] ?? 0));
    flash('success', 'User blocked. They will no longer appear in your experience.');
    redirect_to('discover');
}

function handle_unblock_user(): void
{
    $user = require_auth();
    unblock_user((int) $user['id'], (int) ($_POST['blocked_user_id'] ?? 0));
    flash('success', 'User unblocked.');
    redirect_to('safety');
}

function handle_update_privacy(): void
{
    $user = require_auth();
    execute_query('UPDATE profiles SET is_visible = ?, updated_at = NOW() WHERE user_id = ?', [!empty($_POST['is_visible']) ? 1 : 0, (int) $user['id']]);
    flash('success', 'Privacy settings updated.');
    redirect_to('settings');
}

function handle_update_notification_preferences(): void
{
    $user = require_auth();
    update_notification_preferences((int) $user['id'], $_POST);
    flash('success', 'Notification preferences updated.');
    redirect_to('settings');
}

function handle_mark_notifications_read(): void
{
    $user = require_auth();
    mark_notifications_read((int) $user['id'], !empty($_POST['notification_id']) ? (int) $_POST['notification_id'] : null);
    flash('success', 'Notifications updated.');
    redirect_to('notifications');
}

function handle_delete_account_request(): void
{
    $user = require_auth();
    execute_query('UPDATE users SET account_status = "deleted", updated_at = NOW() WHERE id = ?', [(int) $user['id']]);
    logout_user();
    flash('success', 'Your account has been removed from Vibely.');
    redirect_to('splash');
}

function handle_save_device_token(): void
{
    $user = require_auth();
    save_device_token(
        (int) $user['id'],
        (string) ($_POST['device_token'] ?? ''),
        (string) ($_POST['platform'] ?? 'android'),
        isset($_POST['device_id']) ? (string) $_POST['device_id'] : null,
        isset($_POST['app_version']) ? (string) $_POST['app_version'] : null
    );
    log_security_event((int) $user['id'], 'device_token_saved', ['platform' => (string) ($_POST['platform'] ?? 'android')]);
    if (wants_json()) {
        json_response(['ok' => true]);
    }
    flash('success', 'Notification device saved.');
    redirect_to('settings');
}

function handle_start_payu_payment(): void
{
    $user = require_auth();
    rate_limit('payment_order:' . (int) $user['id'], 8, 3600);
    $order = create_payu_payment((int) $user['id'], (string) ($_POST['plan_slug'] ?? ''));
    redirect_to('payment', ['id' => $order['payment']['id']]);
}

function handle_payment_failed(): void
{
    $user = require_auth();
    mark_payment_failed((int) ($_POST['payment_id'] ?? 0), (int) $user['id']);
    flash('error', 'Payment was not completed. Your plan was not activated.');
    redirect_to('premium');
}

function handle_activate_boost(): void
{
    $user = require_auth();
    activate_profile_boost((int) $user['id']);
    flash('success', 'Your Aura boost is active for 30 minutes.');
    redirect_to('discover');
}

function handle_admin_verify(): void
{
    $admin = require_admin_permission('verification');
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['approved', 'rejected', 'needs_review'], true) ? (string) $_POST['status'] : 'rejected';
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    $request = fetch_one('SELECT * FROM verification_requests WHERE id = ?', [$requestId]);
    if (!$request) {
        throw new RuntimeException('Verification request not found.');
    }
    if (in_array($status, ['rejected', 'needs_review'], true) && $note === '') {
        throw new RuntimeException('Add an admin reason before updating verification.');
    }

    execute_query('UPDATE verification_requests SET status = ?, admin_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?', [$status, $note, (int) $admin['id'], $requestId]);
    execute_query('UPDATE users SET is_verified = ? WHERE id = ?', [$status === 'approved' ? 1 : 0, (int) $request['user_id']]);
    if ($status === 'approved') {
        create_notification((int) $request['user_id'], (int) $admin['id'], 'verification_approved', 'Your profile is verified', 'Your verified badge is now visible on Vibely.', 'settings');
    }
    log_moderation((int) $admin['id'], (int) $request['user_id'], 'verification_' . $status, 'verification_request', $requestId, $note);
    flash('success', 'Verification updated.');
    redirect_to('admin', ['tab' => 'verification']);
}

function handle_admin_user_verify(): void
{
    $admin = require_admin_permission('users');
    $userId = (int) ($_POST['user_id'] ?? 0);
    set_user_verification($userId, ($_POST['verified'] ?? '') === '1');
    log_admin_activity((int) $admin['id'], 'user_' . (($_POST['verified'] ?? '') === '1' ? 'verified' : 'unverified'), 'user', $userId);
    flash('success', 'User verification updated.');
    if (($_POST['redirect_to'] ?? '') === 'profile-review') {
        redirect_to('admin', ['tab' => 'profile-review', 'id' => $userId]);
    }
    redirect_after_admin_user_action(['tab' => 'users']);
}

function handle_admin_user_status(): void
{
    $admin = require_admin_permission('users');
    $userId = (int) ($_POST['user_id'] ?? 0);
    if ($userId === (int) $admin['id']) {
        throw new RuntimeException('You cannot block your own admin account.');
    }

    $status = (string) ($_POST['status'] ?? 'active');
    $note = trim((string) ($_POST['note'] ?? ''));
    if (in_array($status, ['suspended', 'deleted'], true) && $note === '') {
        throw new RuntimeException('Add an admin reason before changing this user status.');
    }
    set_user_account_status($userId, $status);
    if ($status !== 'active') {
        execute_query('UPDATE api_tokens SET revoked_at = NOW(), updated_at = NOW() WHERE user_id = ? AND revoked_at IS NULL', [$userId]);
    }
    log_admin_activity((int) $admin['id'], 'user_status_' . $status, 'user', $userId, $note);
    flash('success', 'User status updated.');
    redirect_after_admin_user_action(['tab' => 'users']);
}

function handle_admin_force_logout(): void
{
    $admin = require_admin_permission('users');
    $userId = (int) ($_POST['user_id'] ?? 0);
    if ($userId === (int) $admin['id']) {
        throw new RuntimeException('You cannot force logout your own admin account.');
    }
    $target = fetch_one('SELECT id, role FROM users WHERE id = ?', [$userId]);
    if (!$target || ($target['role'] ?? '') === 'admin') {
        throw new RuntimeException('User not found or protected.');
    }

    $reason = trim((string) ($_POST['note'] ?? ''));
    if ($reason === '') {
        throw new RuntimeException('Add an admin reason before forcing logout.');
    }

    execute_query('DELETE FROM api_tokens WHERE user_id = ?', [$userId]);
    execute_query('UPDATE user_device_tokens SET status = "revoked", updated_at = NOW() WHERE user_id = ?', [$userId]);
    log_admin_activity((int) $admin['id'], 'user_force_logout', 'user', $userId, $reason);
    flash('success', 'User sessions and API tokens were cleared.');
    redirect_after_admin_user_action(['tab' => 'users']);
}

function redirect_after_admin_user_action(array $fallbackParams): void
{
    $returnUrl = trim((string) ($_POST['admin_return_url'] ?? ''));
    if ($returnUrl !== ''
        && $returnUrl[0] === '/'
        && !str_starts_with($returnUrl, '//')
        && !str_contains($returnUrl, "\r")
        && !str_contains($returnUrl, "\n")
        && !str_contains($returnUrl, '://')
    ) {
        header('Location: ' . $returnUrl);
        exit;
    }

    redirect_to('admin', $fallbackParams);
}

function handle_admin_user_note(): void
{
    $admin = require_admin_permission('users');
    $userId = (int) ($_POST['user_id'] ?? 0);
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    execute_query('UPDATE users SET admin_note = ?, updated_at = NOW() WHERE id = ?', [$note, $userId]);
    log_admin_activity((int) $admin['id'], 'user_note_updated', 'user', $userId, $note);
    flash('success', 'Admin note saved.');
    redirect_to('admin', ['tab' => 'users', 'user_id' => $userId]);
}

function handle_admin_report_status(): void
{
    $admin = require_admin_permission('reports');
    $reportId = (int) ($_POST['report_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['pending', 'reviewing', 'resolved', 'dismissed'], true) ? $_POST['status'] : 'pending';
    $note = (string) ($_POST['admin_note'] ?? '');
    $report = fetch_one('SELECT * FROM reports WHERE id = ?', [$reportId]);
    if (!$report) {
        throw new RuntimeException('Report not found.');
    }
    execute_query('UPDATE reports SET status = ?, admin_note = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?', [$status, trim($note), (int) $admin['id'], $reportId]);
    execute_query('UPDATE user_reports SET status = ?, admin_note = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE reporter_user_id = ? AND reported_user_id = ? AND reason = ? ORDER BY id DESC LIMIT 1', [$status, trim($note), (int) $admin['id'], (int) $report['reporter_user_id'], (int) $report['reported_user_id'], $report['reason']]);
    log_moderation((int) $admin['id'], (int) $report['reported_user_id'], 'report_' . $status, 'report', $reportId, $note);
    flash('success', 'Report status updated.');
    redirect_to('admin', ['tab' => 'reports']);
}

function handle_admin_message_report_status(): void
{
    $admin = require_admin_permission('reports');
    $reportId = (int) ($_POST['report_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['pending', 'reviewing', 'resolved', 'dismissed'], true) ? $_POST['status'] : 'pending';
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    $report = fetch_one('SELECT reported_user_id FROM message_reports WHERE id = ?', [$reportId]);
    execute_query('UPDATE message_reports SET status = ?, admin_note = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?', [$status, $note, (int) $admin['id'], $reportId]);
    log_moderation((int) $admin['id'], $report ? (int) $report['reported_user_id'] : null, 'message_report_' . $status, 'message_report', $reportId, $note);
    flash('success', 'Message report updated.');
    redirect_to('admin', ['tab' => 'reports']);
}

function handle_admin_photo_status(): void
{
    $admin = require_admin_permission('photos');
    update_photo_moderation((int) ($_POST['image_id'] ?? 0), (int) $admin['id'], (string) ($_POST['status'] ?? ''), (string) ($_POST['note'] ?? ''));
    flash('success', 'Photo review updated.');
    $redirect = (string) ($_POST['redirect_to'] ?? 'photos');
    if ($redirect === 'photo') {
        redirect_to('admin', ['tab' => 'photo', 'id' => (int) ($_POST['image_id'] ?? 0)]);
    }
    if ($redirect === 'profile-review') {
        redirect_to('admin', ['tab' => 'profile-review', 'id' => (int) ($_POST['user_id'] ?? 0)]);
    }
    redirect_to('admin', ['tab' => 'photos']);
}

function handle_admin_bulk_photo_status(): void
{
    $admin = require_admin_permission('photos');
    $status = (string) ($_POST['status'] ?? '');
    $ids = array_map('intval', (array) ($_POST['image_ids'] ?? []));
    foreach ($ids as $imageId) {
        update_photo_moderation($imageId, (int) $admin['id'], $status, (string) ($_POST['note'] ?? 'Bulk review'));
    }
    flash('success', count($ids) . ' photos reviewed.');
    redirect_to('admin', ['tab' => 'photos']);
}

function handle_admin_warn_user(): void
{
    $admin = require_admin_permission('reports');
    warn_user((int) $admin['id'], (int) ($_POST['user_id'] ?? 0), (string) ($_POST['reason'] ?? 'Safety warning'), (string) ($_POST['note'] ?? ''));
    flash('success', 'Warning recorded.');
    redirect_to('admin', ['tab' => 'users']);
}

function handle_admin_subscription_status(): void
{
    $admin = require_admin_permission('subscriptions');
    $subscriptionId = (int) ($_POST['subscription_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['active', 'expired', 'cancelled', 'inactive'], true) ? $_POST['status'] : 'inactive';
    $subscription = fetch_one('SELECT * FROM user_subscriptions WHERE id = ?', [$subscriptionId]);
    if (!$subscription) {
        throw new RuntimeException('Subscription not found.');
    }

    execute_query('UPDATE user_subscriptions SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $subscriptionId]);
    if ($status !== 'active') {
        execute_query('UPDATE users SET premium_plan = "free", premium_until = NULL, updated_at = NOW() WHERE id = ?', [(int) $subscription['user_id']]);
    }
    log_admin_activity((int) $admin['id'], 'subscription_' . $status, 'subscription', $subscriptionId);
    flash('success', 'Subscription status updated.');
    redirect_to('admin', ['tab' => 'subscriptions']);
}

function ensure_admin_payment_columns(): void
{
    $missing = [];
    foreach ([
        'payments.admin_note' => column_exists('payments', 'admin_note'),
        'payments.manual_review_at' => column_exists('payments', 'manual_review_at'),
        'payments.manual_review_by' => column_exists('payments', 'manual_review_by'),
        'user_subscriptions.admin_note' => column_exists('user_subscriptions', 'admin_note'),
    ] as $label => $available) {
        if (!$available) {
            $missing[] = $label;
        }
    }

    if ($missing) {
        throw new RuntimeException('Run database/migrate_admin_phase7_payments.sql before using payment admin actions.');
    }
}

function handle_admin_payment_note(): void
{
    $admin = require_admin_permission('payments');
    ensure_admin_payment_columns();
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    $payment = fetch_one('SELECT id FROM payments WHERE id = ?', [$paymentId]);
    if (!$payment) {
        throw new RuntimeException('Payment not found.');
    }

    execute_query('UPDATE payments SET admin_note = ?, updated_at = NOW() WHERE id = ?', [$note, $paymentId]);
    log_admin_activity((int) $admin['id'], 'payment_note_updated', 'payment', $paymentId, $note);
    flash('success', 'Payment note saved.');
    redirect_to('admin', ['tab' => 'payment', 'id' => $paymentId]);
}

function handle_admin_payment_review(): void
{
    $admin = require_admin_permission('payments');
    ensure_admin_payment_columns();
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    if ($note === '') {
        throw new RuntimeException('Add an internal review note.');
    }
    $payment = fetch_one('SELECT id FROM payments WHERE id = ?', [$paymentId]);
    if (!$payment) {
        throw new RuntimeException('Payment not found.');
    }

    execute_query(
        'UPDATE payments SET admin_note = ?, manual_review_at = NOW(), manual_review_by = ?, updated_at = NOW() WHERE id = ?',
        [$note, (int) $admin['id'], $paymentId]
    );
    log_admin_activity((int) $admin['id'], 'payment_marked_manual_review', 'payment', $paymentId, $note);
    flash('success', 'Payment marked for manual review.');
    redirect_to('admin', ['tab' => 'payment', 'id' => $paymentId]);
}

function handle_admin_subscription_note(): void
{
    $admin = require_admin_permission('subscriptions');
    ensure_admin_payment_columns();
    $subscriptionId = (int) ($_POST['subscription_id'] ?? 0);
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    $subscription = fetch_one('SELECT id FROM user_subscriptions WHERE id = ?', [$subscriptionId]);
    if (!$subscription) {
        throw new RuntimeException('Subscription not found.');
    }

    execute_query('UPDATE user_subscriptions SET admin_note = ?, updated_at = NOW() WHERE id = ?', [$note, $subscriptionId]);
    log_admin_activity((int) $admin['id'], 'subscription_note_updated', 'subscription', $subscriptionId, $note);
    flash('success', 'Subscription note saved.');
    redirect_to('admin', ['tab' => 'subscription', 'id' => $subscriptionId]);
}

function handle_admin_grant_complimentary_subscription(): void
{
    $admin = require_admin_permission('subscriptions');
    if (admin_role_for_user((int) $admin['id']) !== 'owner') {
        throw new RuntimeException('Only owner admins can grant complimentary premium.');
    }
    ensure_admin_payment_columns();

    $userId = (int) ($_POST['user_id'] ?? 0);
    $planId = (int) ($_POST['plan_id'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));
    if ($reason === '') {
        throw new RuntimeException('Add a reason for complimentary premium.');
    }
    $user = fetch_one('SELECT id, account_status FROM users WHERE id = ?', [$userId]);
    $plan = fetch_one('SELECT * FROM subscription_plans WHERE id = ? AND is_active = 1', [$planId]);
    if (!$user || in_array((string) ($user['account_status'] ?? ''), ['deleted', 'suspended'], true)) {
        throw new RuntimeException('Choose an active user.');
    }
    if (!$plan) {
        throw new RuntimeException('Choose a valid active plan.');
    }

    $durationDays = max(1, min(365, (int) ($_POST['duration_days'] ?? (int) $plan['duration_days'])));
    $txnid = 'comp_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4));
    $payload = json_encode([
        'source' => 'admin_complimentary',
        'admin_id' => (int) $admin['id'],
        'reason' => $reason,
        'duration_days' => $durationDays,
    ]);

    db()->beginTransaction();
    try {
        execute_query(
            'INSERT INTO payments (user_id, plan_id, gateway, txnid, amount, currency, status, raw_status, hash_verified, request_payload_json, response_payload_json, admin_note, manual_review_by, created_at, updated_at)
             VALUES (?, ?, "payu", ?, 0, ?, "success", "admin_complimentary", 1, ?, ?, ?, ?, NOW(), NOW())',
            [$userId, $planId, $txnid, (string) ($plan['currency'] ?? 'INR'), $payload, $payload, $reason, (int) $admin['id']]
        );
        $paymentId = last_insert_id();

        execute_query('UPDATE user_subscriptions SET status = "expired", updated_at = NOW() WHERE user_id = ? AND status = "active"', [$userId]);
        $endDate = date('Y-m-d H:i:s', strtotime('+' . $durationDays . ' days'));
        execute_query(
            'INSERT INTO user_subscriptions (user_id, plan_id, payment_id, start_date, end_date, status, auto_renew, weekly_like_limit, boost_uses_remaining, admin_note, created_at, updated_at)
             VALUES (?, ?, ?, NOW(), ?, "active", 0, ?, ?, ?, NOW(), NOW())',
            [
                $userId,
                $planId,
                $paymentId,
                $endDate,
                premium_entitlement_for_plan_slug((string) $plan['slug']) === 'plus' ? 50 : null,
                premium_entitlement_for_plan_slug((string) $plan['slug']) === 'elite' ? 1 : 0,
                $reason,
            ]
        );
        $subscriptionId = last_insert_id();

        if (column_exists('users', 'premium_plan') && column_exists('users', 'premium_until')) {
            execute_query(
                'UPDATE users SET premium_plan = ?, premium_until = ?, updated_at = NOW() WHERE id = ?',
                [premium_entitlement_for_plan_slug((string) $plan['slug']), $endDate, $userId]
            );
        }

        log_admin_activity((int) $admin['id'], 'complimentary_subscription_granted', 'subscription', $subscriptionId, $reason);
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }

    flash('success', 'Complimentary subscription granted and logged.');
    redirect_to('admin', ['tab' => 'subscription', 'id' => $subscriptionId]);
}

function handle_admin_update_settings(): void
{
    $admin = require_admin_permission('settings');
    if (admin_role_for_user((int) $admin['id']) !== 'owner') {
        throw new RuntimeException('Only owner admins can update settings.');
    }
    $definitions = app_setting_defaults();
    $scope = array_values(array_filter(array_map('strval', (array) ($_POST['settings_scope'] ?? []))));
    $keys = $scope ?: array_keys($definitions);

    foreach ($keys as $key) {
        if (!isset($definitions[$key])) {
            continue;
        }
        $definition = $definitions[$key];
        $type = $definition['type'];
        $value = $_POST[$key] ?? null;
        if ($type === 'bool') {
            $stored = $value ? '1' : '0';
        } elseif ($type === 'int') {
            $stored = (string) max(0, (int) $value);
        } elseif ($type === 'json') {
            $items = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) $value))));
            $stored = json_encode($items);
        } else {
            $stored = trim((string) $value);
        }

        execute_query(
            'INSERT INTO app_settings (setting_key, setting_value, value_type, label, updated_by, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), value_type = VALUES(value_type), label = VALUES(label), updated_by = VALUES(updated_by), updated_at = NOW()',
            [$key, $stored, $type, $definition['label'], (int) $admin['id']]
        );
    }

    if (!$scope || in_array('plus_price_inr', $scope, true)) {
        execute_query('UPDATE subscription_plans SET price_inr = ?, updated_at = NOW() WHERE slug = "plus"', [app_setting_int('plus_price_inr') ?: 99]);
    }
    if (!$scope || in_array('elite_price_inr', $scope, true)) {
        execute_query('UPDATE subscription_plans SET price_inr = ?, updated_at = NOW() WHERE slug = "elite"', [app_setting_int('elite_price_inr') ?: 199]);
    }
    log_admin_activity((int) $admin['id'], 'settings_updated', 'app_settings', null);
    flash('success', 'App settings updated.');
    redirect_to('admin', ['tab' => 'settings']);
}

function handle_admin_change_password(): void
{
    $admin = require_admin_permission('settings');
    if (admin_role_for_user((int) $admin['id']) !== 'owner') {
        throw new RuntimeException('Only owner admins can update security controls.');
    }

    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $freshAdmin = fetch_one('SELECT id, password_hash FROM users WHERE id = ? AND role = "admin"', [(int) $admin['id']]);

    if (!$freshAdmin || !password_verify($currentPassword, (string) $freshAdmin['password_hash'])) {
        throw new RuntimeException('Current password is incorrect.');
    }
    if (strlen($newPassword) < 10) {
        throw new RuntimeException('Use at least 10 characters for the new password.');
    }
    if ($newPassword !== $confirmPassword) {
        throw new RuntimeException('New passwords do not match.');
    }

    execute_query(
        'UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?',
        [password_hash($newPassword, PASSWORD_DEFAULT), (int) $admin['id']]
    );
    log_admin_activity((int) $admin['id'], 'admin_password_changed', 'admin_user', (int) $admin['id']);
    flash('success', 'Admin password updated.');
    redirect_to('admin', ['tab' => 'security']);
}

function handle_admin_pre_join_lead_status(): void
{
    $admin = require_admin_permission('overview');
    ensure_pre_join_crm_columns();
    $leadId = (int) ($_POST['lead_id'] ?? 0);
    $status = (string) ($_POST['lead_status'] ?? '');
    if (!in_array($status, ['new', 'contacted', 'interested', 'not_interested'], true)) {
        throw new RuntimeException('Choose a valid lead status.');
    }
    $lead = fetch_one('SELECT id FROM pre_join_leads WHERE id = ?', [$leadId]);
    if (!$lead) {
        throw new RuntimeException('Lead not found.');
    }

    execute_query(
        'UPDATE pre_join_leads
         SET lead_status = ?,
             contacted_at = CASE WHEN ? IN ("contacted", "interested", "not_interested") THEN COALESCE(contacted_at, NOW()) ELSE contacted_at END
         WHERE id = ?',
        [$status, $status, $leadId]
    );
    log_admin_activity((int) $admin['id'], 'pre_join_lead_' . $status, 'pre_join_lead', $leadId);
    flash('success', 'Lead status updated.');
    redirect_to('admin', ['tab' => 'pre-join-lead', 'id' => $leadId]);
}

function handle_admin_pre_join_lead_note(): void
{
    $admin = require_admin_permission('overview');
    ensure_pre_join_crm_columns();
    $leadId = (int) ($_POST['lead_id'] ?? 0);
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    if (!fetch_one('SELECT id FROM pre_join_leads WHERE id = ?', [$leadId])) {
        throw new RuntimeException('Lead not found.');
    }

    execute_query('UPDATE pre_join_leads SET admin_note = ? WHERE id = ?', [$note, $leadId]);
    log_admin_activity((int) $admin['id'], 'pre_join_lead_note_updated', 'pre_join_lead', $leadId, mb_substr($note, 0, 240));
    flash('success', 'Lead note saved.');
    redirect_to('admin', ['tab' => 'pre-join-lead', 'id' => $leadId]);
}

function handle_admin_pre_join_lead_delete(): void
{
    $admin = require_admin_permission('overview');
    if (admin_role_for_user((int) $admin['id']) !== 'owner') {
        throw new RuntimeException('Only owner admins can delete leads.');
    }
    $leadId = (int) ($_POST['lead_id'] ?? 0);
    if (!fetch_one('SELECT id FROM pre_join_leads WHERE id = ?', [$leadId])) {
        throw new RuntimeException('Lead not found.');
    }

    execute_query('DELETE FROM pre_join_leads WHERE id = ?', [$leadId]);
    log_admin_activity((int) $admin['id'], 'pre_join_lead_deleted', 'pre_join_lead', $leadId, trim((string) ($_POST['reason'] ?? 'Deleted by owner')));
    flash('success', 'Lead deleted.');
    redirect_to('admin', ['tab' => 'pre-join-leads']);
}

function ensure_pre_join_crm_columns(): void
{
    if (!table_exists('pre_join_leads') || !column_exists('pre_join_leads', 'lead_status') || !column_exists('pre_join_leads', 'admin_note') || !column_exists('pre_join_leads', 'contacted_at')) {
        throw new RuntimeException('Run database/migrate_admin_phase6_pre_join_crm.sql before using lead CRM actions.');
    }
}

function ensure_support_request_tables(): void
{
    if (!table_exists('support_requests') || !table_exists('support_request_logs')) {
        throw new RuntimeException('Run database/migrate_admin_phase9_support_requests.sql before using support actions.');
    }
}

function fetch_support_request_for_admin(int $requestId): array
{
    ensure_support_request_tables();
    $request = fetch_one('SELECT * FROM support_requests WHERE id = ?', [$requestId]);
    if (!$request) {
        throw new RuntimeException('Support request not found.');
    }

    return $request;
}

function log_support_request_action(int $adminId, array $request, string $action, string $note = '', ?string $newStatus = null): void
{
    $oldStatus = (string) ($request['status'] ?? '');
    execute_query(
        'INSERT INTO support_request_logs (request_id, admin_user_id, action, note, old_status, new_status, ip_address, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
        [(int) $request['id'], $adminId, $action, trim($note), $oldStatus, $newStatus, admin_ip_address()]
    );
    log_admin_activity($adminId, 'support_' . $action, 'support_request', (int) $request['id'], trim($note));
}

function handle_admin_support_status(): void
{
    $admin = require_admin_permission('support');
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');
    if (!in_array($status, ['new', 'open', 'waiting_user', 'resolved', 'rejected'], true)) {
        throw new RuntimeException('Choose a valid request status.');
    }
    $request = fetch_support_request_for_admin($requestId);
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    if (in_array($status, ['resolved', 'rejected'], true) && $note === '') {
        throw new RuntimeException('Add an admin reason before closing this request.');
    }

    execute_query(
        'UPDATE support_requests SET status = ?, admin_note = CASE WHEN ? <> "" THEN ? ELSE admin_note END, resolved_by = CASE WHEN ? IN ("resolved", "rejected") THEN ? ELSE resolved_by END, resolved_at = CASE WHEN ? IN ("resolved", "rejected") THEN NOW() ELSE resolved_at END, updated_at = NOW() WHERE id = ?',
        [$status, $note, $note, $status, (int) $admin['id'], $status, $requestId]
    );
    log_support_request_action((int) $admin['id'], $request, 'status_' . $status, $note, $status);
    flash('success', 'Support request updated.');
    redirect_to('admin', ['tab' => 'support-request', 'id' => $requestId]);
}

function handle_admin_support_note(): void
{
    $admin = require_admin_permission('support');
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $request = fetch_support_request_for_admin($requestId);
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    execute_query('UPDATE support_requests SET admin_note = ?, assigned_admin_id = ?, updated_at = NOW() WHERE id = ?', [$note, (int) $admin['id'], $requestId]);
    log_support_request_action((int) $admin['id'], $request, 'note_updated', $note, null);
    flash('success', 'Internal note saved.');
    redirect_to('admin', ['tab' => 'support-request', 'id' => $requestId]);
}

function handle_admin_support_approve_change(): void
{
    $admin = require_admin_permission('support');
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $request = fetch_support_request_for_admin($requestId);
    $type = (string) $request['request_type'];
    $userId = (int) ($request['user_id'] ?? 0);
    $newValue = trim((string) ($request['requested_value'] ?? ''));
    if ($userId <= 0 || $newValue === '') {
        throw new RuntimeException('This request is missing a linked user or requested value.');
    }
    if (!in_array($type, ['change_name', 'change_city', 'change_dating_intention'], true)) {
        throw new RuntimeException('This request type cannot be approved as a profile change.');
    }
    if (!fetch_one('SELECT user_id FROM profiles WHERE user_id = ?', [$userId])) {
        throw new RuntimeException('Profile not found.');
    }

    $field = match ($type) {
        'change_name' => 'name',
        'change_city' => 'city',
        default => 'dating_intention',
    };
    $value = match ($type) {
        'change_name' => normalize_person_name($newValue),
        'change_city' => normalize_city_name($newValue),
        default => mb_substr($newValue, 0, 120),
    };
    if ($type === 'change_dating_intention' && trim($value) === '') {
        throw new RuntimeException('Dating intention cannot be empty.');
    }

    execute_query('UPDATE profiles SET ' . $field . ' = ?, updated_at = NOW() WHERE user_id = ?', [$value, $userId]);
    execute_query('UPDATE support_requests SET status = "resolved", resolved_by = ?, resolved_at = NOW(), updated_at = NOW() WHERE id = ?', [(int) $admin['id'], $requestId]);
    log_support_request_action((int) $admin['id'], $request, 'approved_' . $type, 'Changed ' . $field . ' to: ' . $value, 'resolved');
    flash('success', 'Profile change approved.');
    redirect_to('admin', ['tab' => 'support-request', 'id' => $requestId]);
}

function handle_admin_support_delete_account(): void
{
    $admin = require_admin_permission('support');
    if (admin_role_for_user((int) $admin['id']) !== 'owner') {
        throw new RuntimeException('Only owner admins can process account deletion requests.');
    }
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $request = fetch_support_request_for_admin($requestId);
    if (($request['request_type'] ?? '') !== 'account_delete' || empty($request['user_id'])) {
        throw new RuntimeException('This is not a valid account deletion request.');
    }
    $reason = trim((string) ($_POST['admin_note'] ?? ''));
    if ($reason === '') {
        throw new RuntimeException('Add a reason before deleting this account.');
    }
    $userId = (int) $request['user_id'];
    execute_query('UPDATE users SET account_status = "deleted", updated_at = NOW() WHERE id = ?', [$userId]);
    execute_query('DELETE FROM api_tokens WHERE user_id = ?', [$userId]);
    execute_query('UPDATE user_device_tokens SET status = "revoked", updated_at = NOW() WHERE user_id = ?', [$userId]);
    execute_query('UPDATE support_requests SET status = "resolved", admin_note = ?, resolved_by = ?, resolved_at = NOW(), updated_at = NOW() WHERE id = ?', [$reason, (int) $admin['id'], $requestId]);
    log_support_request_action((int) $admin['id'], $request, 'account_deleted', $reason, 'resolved');
    flash('success', 'Account deletion request processed safely.');
    redirect_to('admin', ['tab' => 'support-request', 'id' => $requestId]);
}

function handle_admin_support_escalate(): void
{
    $admin = require_admin_permission('support');
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $request = fetch_support_request_for_admin($requestId);
    $note = trim((string) ($_POST['admin_note'] ?? 'Escalated to owner'));
    execute_query('UPDATE support_requests SET status = "escalated", priority = "high", admin_note = CASE WHEN ? <> "" THEN ? ELSE admin_note END, assigned_admin_id = ?, updated_at = NOW() WHERE id = ?', [$note, $note, (int) $admin['id'], $requestId]);
    log_support_request_action((int) $admin['id'], $request, 'escalated', $note, 'escalated');
    flash('success', 'Request escalated to owner review.');
    redirect_to('admin', ['tab' => 'support-request', 'id' => $requestId]);
}

function handle_admin_support_chat_reply(): void
{
    $admin = require_admin_permission('support');
    $conversationId = (int) ($_POST['conversation_id'] ?? 0);
    $body = trim((string) ($_POST['body'] ?? ''));
    $returnTab = (string) ($_POST['return_tab'] ?? 'support-requests');
    $returnTab = in_array($returnTab, ['support-requests', 'support-chat'], true) ? $returnTab : 'support-requests';
    $returnStatus = (string) ($_POST['return_status'] ?? '');
    $returnStatus = in_array($returnStatus, ['open', 'closed'], true) ? $returnStatus : '';
    $returnQuery = trim((string) ($_POST['return_q'] ?? ''));
    $returnFilter = (string) ($_POST['return_filter'] ?? 'all');
    $returnFilter = in_array($returnFilter, ['all', 'unread'], true) ? $returnFilter : 'all';

    if ($conversationId <= 0) {
        throw new RuntimeException('Choose a valid support conversation.');
    }
    if ($body === '') {
        throw new RuntimeException('Reply cannot be empty.');
    }
    if (mb_strlen($body) > 2000) {
        throw new RuntimeException('Keep replies under 2000 characters.');
    }

    send_support_admin_message($conversationId, (int) $admin['id'], $body);
    log_admin_activity((int) $admin['id'], 'support_chat_reply', 'support_conversation', $conversationId, mb_strimwidth($body, 0, 120, '...'));

    flash('success', 'Support reply sent.');
    redirect_to('admin', ['tab' => $returnTab, 'id' => $conversationId, 'status' => $returnStatus, 'q' => $returnQuery, 'filter' => $returnFilter]);
}

function formatted_message_rows(array $messages, int $userId): array
{
    $reactionMap = message_reactions_for_message_ids(array_column($messages, 'id'), $userId);

    return array_map(
        function (array $message) use ($userId, $reactionMap): array {
            $senderUserId = (int) ($message['sender_user_id'] ?? $message['sender_id'] ?? 0);
            $body = (string) ($message['body'] ?? $message['message'] ?? '');
            $messageType = (string) ($message['message_type'] ?? 'text');
            $mediaSize = isset($message['media_size']) ? (int) $message['media_size'] : (isset($message['media_size_bytes']) ? (int) $message['media_size_bytes'] : null);
            $mediaDurationSeconds = isset($message['media_duration_seconds']) ? (int) $message['media_duration_seconds'] : (isset($message['duration_seconds']) ? (int) $message['duration_seconds'] : null);
            $waveformSamples = decode_waveform_samples($message['waveform_samples_json'] ?? '');
            $readAt = $message['read_at'] ?? $message['seen_at'] ?? null;
            $createdAt = (string) ($message['created_at'] ?? date('Y-m-d H:i:s'));
            $mine = $senderUserId === $userId;
            $messageId = (int) $message['id'];
            $reactionPayload = $reactionMap[$messageId] ?? ['items' => [], 'my_reaction' => null];
            $reply = null;
            $replyToMessageId = isset($message['reply_to_message_id']) ? (int) $message['reply_to_message_id'] : 0;
            if ($replyToMessageId > 0) {
                if (!empty($message['reply_message_id'])) {
                    $replySenderId = (int) ($message['reply_sender_user_id'] ?? 0);
                    $replySenderName = $replySenderId === $userId ? 'You' : trim((string) ($message['reply_sender_name'] ?? ''));
                    $replyBody = (string) ($message['reply_body'] ?? '');
                    if (($message['reply_message_type'] ?? 'text') === 'image') {
                        $replyBody = 'Photo';
                    } elseif (($message['reply_message_type'] ?? 'text') === 'audio') {
                        $replyBody = 'Voice note';
                    }
                    $reply = [
                        'id' => (int) $message['reply_message_id'],
                        'sender_user_id' => $replySenderId,
                        'sender_id' => $replySenderId,
                        'sender_name' => $replySenderName !== '' ? $replySenderName : 'Vibely member',
                        'body' => message_preview_for_notification($replyBody),
                        'message' => message_preview_for_notification($replyBody),
                        'unavailable' => false,
                    ];
                } else {
                    $reply = [
                        'id' => $replyToMessageId,
                        'sender_user_id' => null,
                        'sender_id' => null,
                        'sender_name' => '',
                        'body' => 'Original message unavailable',
                        'message' => 'Original message unavailable',
                        'unavailable' => true,
                    ];
                }
            }

            return [
                'id' => $messageId,
                'sender_user_id' => $senderUserId,
                'sender_id' => $senderUserId,
                'sender_name' => (string) ($message['name'] ?? 'Vibely member'),
                'mine' => $mine,
                'message_type' => $messageType,
                'body' => $body,
                'message' => $body,
                'image_url' => $messageType === 'image' ? chat_media_reference($message, false) : null,
                'audio_url' => $messageType === 'audio' ? chat_media_reference($message, false) : null,
                'media_mime' => $message['media_mime'] ?? null,
                'media_width' => isset($message['media_width']) ? (int) $message['media_width'] : null,
                'media_height' => isset($message['media_height']) ? (int) $message['media_height'] : null,
                'media_size' => $mediaSize,
                'media_size_bytes' => $mediaSize,
                'media_duration_seconds' => $mediaDurationSeconds,
                'duration_seconds' => $mediaDurationSeconds,
                'waveform_samples' => $waveformSamples,
                'time' => date('g:i A', strtotime($createdAt)),
                'created_at' => $createdAt,
                'client_message_id' => $message['client_message_id'] ?? null,
                'reply_to_message_id' => $replyToMessageId > 0 ? $replyToMessageId : null,
                'reply' => $reply,
                'status' => !empty($readAt) ? 'seen' : ((string) ($message['delivery_status'] ?? 'sent') ?: 'sent'),
                'is_read' => $mine && !empty($readAt),
                'read_at' => $mine ? $readAt : null,
                'seen_at' => $mine ? $readAt : null,
                'read_receipt_visible' => $mine,
                'reactions' => $reactionPayload['items'],
                'my_reaction' => $reactionPayload['my_reaction'],
            ];
        },
        $messages
    );
}

function formatted_messages_from_rows(array $messages, int $userId): array
{
    return formatted_message_rows($messages, $userId);
}

function formatted_messages_for_match(int $matchId, int $userId): array
{
    return formatted_message_rows(messages_for_match($matchId, $userId), $userId);
}

function normalize_uploads(array $files): array
{
    $normalized = [];
    foreach ($files['name'] as $index => $name) {
        $normalized[] = [
            'name' => $name,
            'type' => $files['type'][$index],
            'tmp_name' => $files['tmp_name'][$index],
            'error' => $files['error'][$index],
            'size' => $files['size'][$index],
        ];
    }

    return $normalized;
}
