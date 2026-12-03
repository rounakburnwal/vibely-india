<?php

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $user = fetch_one('SELECT * FROM users WHERE id = ?', [(int) $_SESSION['user_id']]);
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    if (!in_array(($user['account_status'] ?? 'active'), ['active', 'pending_verification'], true)) {
        logout_user();
        flash('error', 'This account is currently unavailable. Contact support if this feels wrong.');
        return null;
    }

    expire_old_subscriptions();
    cleanup_expired_boosts();
    reset_daily_likes((int) $user['id']);
    execute_query('UPDATE users SET last_active_at = NOW() WHERE id = ?', [(int) $user['id']]);
    $activeKey = 'active_tracked_' . date('Y-m-d');
    if (empty($_SESSION[$activeKey])) {
        track_event((int) $user['id'], 'daily_active_user');
        $_SESSION[$activeKey] = true;
    }

    return fetch_one('SELECT * FROM users WHERE id = ?', [(int) $_SESSION['user_id']]);
}

function require_auth(): array
{
    $user = current_user();
    if (!$user) {
        flash('error', 'Please sign in to continue.');
        redirect_to('login');
    }

    return $user;
}

function require_guest(): void
{
    if (current_user()) {
        redirect_to('discover');
    }
}

function require_admin(): array
{
    $adminContext = (function_exists('is_admin_request_context') && is_admin_request_context())
        || in_array((string) ($_GET['route'] ?? ''), ['admin', 'admin-login'], true);
    $user = current_user();
    if (!$user) {
        flash('error', 'Please sign in to continue.');
        redirect_to($adminContext ? 'admin-login' : 'login');
    }

    $admin = fetch_one('SELECT * FROM admin_users WHERE user_id = ? AND is_active = 1', [(int) $user['id']]);
    if (($user['role'] ?? 'member') !== 'admin' || !$admin) {
        flash('error', 'Admin access only.');
        if ($adminContext) {
            logout_user();
            redirect_to('admin-login');
        }
        redirect_to('discover');
    }
    if (empty($admin['otp_enabled']) || ($_SESSION['admin_verified_user_id'] ?? null) !== (int) $user['id']) {
        header('Location: ' . admin_panel_url('login'));
        exit;
    }

    return $user;
}

function admin_profile_for_user(int $userId): ?array
{
    return fetch_one('SELECT * FROM admin_users WHERE user_id = ? AND is_active = 1', [$userId]);
}

function admin_role_for_user(int $userId): string
{
    $admin = admin_profile_for_user($userId);
    return $admin['admin_role'] ?? 'support';
}

function admin_can(array $user, string $permission): bool
{
    if (($user['role'] ?? 'member') !== 'admin') {
        return false;
    }

    $role = admin_role_for_user((int) $user['id']);
    $permissions = [
        'owner' => ['overview', 'users', 'reports', 'verification', 'photos', 'blocked', 'subscriptions', 'payments', 'support', 'oversight', 'settings', 'logs'],
        'moderator' => ['overview', 'users', 'reports', 'verification', 'photos', 'blocked', 'oversight', 'logs'],
        'support' => ['overview', 'users_view', 'reports_view', 'payments_view', 'support', 'oversight', 'logs'],
    ];

    return in_array($permission, $permissions[$role] ?? [], true);
}

function require_admin_permission(string $permission): array
{
    $user = require_admin();
    if (!admin_can($user, $permission)) {
        flash('error', 'You do not have permission for that admin action.');
        redirect_to('admin');
    }

    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['admin_verified_user_id']);
    $_SESSION['user_id'] = (int) $user['id'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function is_premium(array $user): bool
{
    return premium_tier_for_user((int) $user['id']) !== 'free';
}

function reset_daily_likes(int $userId): void
{
    global $config;

    $user = fetch_one('SELECT free_likes_remaining, last_like_reset FROM users WHERE id = ?', [$userId]);
    if (!$user) {
        return;
    }

    $today = date('Y-m-d');
    if (($user['last_like_reset'] ?? '') !== $today) {
        execute_query(
            'UPDATE users SET free_likes_remaining = ?, last_like_reset = ? WHERE id = ?',
            [app_setting_int('free_daily_like_limit') ?: (int) $config['security']['free_likes_per_day'], $today, $userId]
        );
    }
}
