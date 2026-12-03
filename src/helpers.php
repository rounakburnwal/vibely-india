<?php

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function app_url(string $route = '', array $params = []): string
{
    $route = trim($route, '/');
    $url = $route === '' || $route === 'home'
        ? base_url('')
        : base_url($route);

    return $params ? $url . '?' . http_build_query($params) : $url;
}

function is_admin_request_context(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (str_starts_with($host, 'admin.')) {
        return true;
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    return str_contains($scriptName, '/admin/');
}

function request_scheme(): string
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
}

function is_local_host_name(string $host): bool
{
    $host = strtolower(preg_replace('/:\d+$/', '', trim($host)));
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.local');
}

function resolved_admin_base_url(): string
{
    $configured = defined('ADMIN_BASE_URL') ? trim((string) ADMIN_BASE_URL) : '';
    if ($configured !== '') {
        return rtrim($configured, '/');
    }

    $host = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    if ($host === '' || is_local_host_name($host) || str_starts_with($host, 'admin.')) {
        return '';
    }

    return '';
}

function resolve_admin_panel_page(string $page, array &$params): string
{
    $page = trim($page, '/');
    $tab = (string) ($params['tab'] ?? '');
    unset($params['tab'], $params['route']);

    if ($page === '' || $page === 'admin') {
        $page = match ($tab) {
            'users' => 'users',
            'user-detail' => 'user',
            'reports' => 'reports',
            'report' => 'report',
            'moderation' => 'moderation',
            'verification' => 'verification',
            'photos' => 'photos',
            'photo' => 'photo',
            'profile-review' => 'profile-review',
            'payments' => 'payments',
            'payment' => 'payment',
            'subscriptions' => 'subscriptions',
            'subscription' => 'subscription',
            'settings' => 'settings',
            'logs' => 'logs',
            'security' => 'security',
            'admin-users' => 'admin-users',
            'pre-join-leads' => 'pre-join-leads',
            'pre-join-lead' => 'pre-join-lead',
            'support-requests' => 'support-requests',
            'support-request' => 'support-request',
            'account-requests' => 'account-requests',
            'appeals' => 'appeals',
            default => '',
        };
    } elseif ($page === 'login' || $page === 'admin-login') {
        $page = 'login';
    }

    return $page;
}

function admin_panel_url(string $page = '', array $params = []): string
{
    $page = resolve_admin_panel_page($page, $params);

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $externalBase = resolved_admin_base_url();
    if ($externalBase !== '' && !str_starts_with($host, 'admin.')) {
        $url = $externalBase;
        if ($page !== '') {
            $url .= '/' . $page;
        }

        return $params ? $url . '?' . http_build_query($params) : $url;
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptDir = trim(dirname($scriptName), '/');
    $base = str_starts_with($host, 'admin.')
        ? ''
        : (($scriptDir !== '' && str_ends_with($scriptDir, 'admin')) ? '/' . $scriptDir : base_url('admin'));

    $url = rtrim($base, '/');
    if ($page !== '') {
        $url .= '/' . $page;
    }
    if ($url === '') {
        $url = '/';
    }

    return $params ? $url . '?' . http_build_query($params) : $url;
}

function base_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if ($path === '') {
        return BASE_URL === '' ? '/' : BASE_URL;
    }

    return (BASE_URL === '' ? '' : BASE_URL) . '/' . $path;
}

function asset_url(string $path): string
{
    $assetPath = ltrim($path, '/');
    $url = base_url('assets/' . $assetPath);
    $file = APP_ROOT . '/assets/' . $assetPath;
    if (is_file($file)) {
        $url .= '?v=' . filemtime($file);
    }

    return $url;
}

function upload_url(string $path): string
{
    return function_exists('public_media_url') ? public_media_url($path) : base_url($path);
}

function redirect_to(string $route, array $params = []): void
{
    if (in_array($route, ['admin', 'admin-login'], true)) {
        header('Location: ' . admin_panel_url($route, $params));
        exit;
    }

    $adminAuthRoute = in_array($route, ['login', 'logout'], true) && is_admin_request_context();
    header('Location: ' . ($adminAuthRoute ? admin_panel_url($route, $params) : app_url($route, $params)));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        throw new RuntimeException('Security check failed. Please refresh and try again.');
    }
}

class RateLimitException extends RuntimeException
{
}

function rate_limit(string $key, int $limit, int $windowSeconds): void
{
    $now = time();
    $bucketFile = rate_limit_bucket_file($key);
    $timestamps = rate_limit_read_bucket($bucketFile, $key);
    $timestamps = array_values(array_filter(
        $timestamps,
        fn (int $timestamp): bool => $timestamp > ($now - $windowSeconds)
    ));

    if (count($timestamps) >= $limit) {
        rate_limit_write_bucket($bucketFile, $key, $timestamps);
        throw new RateLimitException('Please slow down and try again in a moment.');
    }

    $timestamps[] = $now;
    rate_limit_write_bucket($bucketFile, $key, $timestamps);
}

function rate_limit_bucket_file(string $key): ?string
{
    if (!defined('APP_ROOT')) {
        return null;
    }

    $dir = APP_ROOT . '/storage/rate_limits';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return null;
    }

    rate_limit_cleanup_old_buckets($dir);

    return $dir . '/' . hash('sha256', $key) . '.json';
}

function rate_limit_cleanup_old_buckets(string $dir): void
{
    $now = time();
    $sessionKey = 'rate_limit_cleanup_at';
    if (!empty($_SESSION[$sessionKey]) && (int) $_SESSION[$sessionKey] > ($now - 3600)) {
        return;
    }

    try {
        if (random_int(1, 100) !== 1) {
            return;
        }
    } catch (Throwable $e) {
        return;
    }

    $_SESSION[$sessionKey] = $now;
    $cutoff = $now - (2 * 86400);
    $deleted = 0;
    foreach (glob($dir . '/*.json') ?: [] as $file) {
        if ($deleted >= 50 || !is_file($file)) {
            break;
        }
        $mtime = filemtime($file);
        if ($mtime !== false && $mtime < $cutoff) {
            @unlink($file);
            $deleted++;
        }
    }
}

function rate_limit_read_bucket(?string $file, string $key): array
{
    if ($file === null) {
        return $_SESSION['rate_limits'][$key] ?? [];
    }

    $json = is_file($file) ? file_get_contents($file) : '';
    $decoded = $json ? json_decode($json, true) : [];

    return is_array($decoded) ? array_map('intval', $decoded) : [];
}

function rate_limit_write_bucket(?string $file, string $key, array $timestamps): void
{
    if ($file === null) {
        $_SESSION['rate_limits'][$key] = $timestamps;
        return;
    }

    file_put_contents($file, json_encode(array_values($timestamps)), LOCK_EX);
    $_SESSION['rate_limits'][$key] = $timestamps;
}

function clear_rate_limit(string $key): void
{
    unset($_SESSION['rate_limits'][$key]);
    $file = rate_limit_bucket_file($key);
    if ($file !== null && is_file($file)) {
        @unlink($file);
    }
}

function wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return str_contains($accept, 'application/json')
        || (($_GET['format'] ?? '') === 'json')
        || (($_POST['format'] ?? '') === 'json');
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

function render_flashes(): void
{
    foreach (flashes() as $flash) {
        $type = $flash['type'] === 'error' ? 'error' : 'success';
        echo '<div class="flash flash-' . h($type) . '">' . h($flash['message']) . '</div>';
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function money_rupee(int $amount): string
{
    return '&#8377;' . number_format($amount);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $first = $parts[0][0] ?? 'V';
    $second = $parts[1][0] ?? '';

    return strtoupper($first . $second);
}

function json_list(?string $json): array
{
    if (!$json) {
        return [];
    }

    $decoded = json_decode($json, true);

    return is_array($decoded) ? $decoded : [];
}

function selected(string $current, string $value): string
{
    return $current === $value ? 'selected' : '';
}

function checked_array(array $values, string $value): string
{
    return in_array($value, $values, true) ? 'checked' : '';
}

function age_from_dob(?string $dob): int
{
    if (!$dob) {
        return 0;
    }

    try {
        $birth = new DateTimeImmutable($dob);
        $today = new DateTimeImmutable('today');
        return (int) $birth->diff($today)->y;
    } catch (Throwable $e) {
        return 0;
    }
}

function verification_file_url(int $requestId): string
{
    return app_url('verification-file', ['id' => $requestId]);
}

function app_setting_defaults(): array
{
    return [
        'free_daily_like_limit' => ['value' => 8, 'type' => 'int', 'label' => 'Free daily like limit'],
        'plus_weekly_like_limit' => ['value' => 50, 'type' => 'int', 'label' => 'Plus weekly extra likes'],
        'elite_unlimited_likes' => ['value' => true, 'type' => 'bool', 'label' => 'Elite unlimited likes'],
        'boost_duration_minutes' => ['value' => 30, 'type' => 'int', 'label' => 'Boost duration minutes'],
        'minimum_age' => ['value' => 18, 'type' => 'int', 'label' => 'Minimum age'],
        'verification_required' => ['value' => false, 'type' => 'bool', 'label' => 'Require verification before discovery'],
        'maintenance_mode' => ['value' => false, 'type' => 'bool', 'label' => 'Maintenance mode'],
        'registration_open' => ['value' => true, 'type' => 'bool', 'label' => 'Registration open'],
        'support_email' => ['value' => '', 'type' => 'string', 'label' => 'Support email'],
        'support_text' => ['value' => 'Need help? Contact our support team.', 'type' => 'string', 'label' => 'Support text'],
        'pre_join_enabled' => ['value' => true, 'type' => 'bool', 'label' => 'Pre-join enabled'],
        'reports_enabled' => ['value' => true, 'type' => 'bool', 'label' => 'Reports enabled'],
        'blocks_enabled' => ['value' => true, 'type' => 'bool', 'label' => 'Blocked users enabled'],
        'referrals_enabled' => ['value' => true, 'type' => 'bool', 'label' => 'Referrals enabled'],
        'plus_price_inr' => ['value' => 99, 'type' => 'int', 'label' => 'Plus weekly price'],
        'elite_price_inr' => ['value' => 199, 'type' => 'int', 'label' => 'Elite weekly price'],
        'allowed_cities' => ['value' => ['Mumbai', 'Pune', 'Delhi', 'Bengaluru', 'Hyderabad'], 'type' => 'json', 'label' => 'Allowed cities'],
        'moderation_banned_words' => ['value' => ['scamlink-placeholder', 'abuse-placeholder'], 'type' => 'json', 'label' => 'Moderation watch words'],
    ];
}

function app_setting(string $key): mixed
{
    $defaults = app_setting_defaults();
    $fallback = $defaults[$key]['value'] ?? null;

    try {
        $row = fetch_one('SELECT * FROM app_settings WHERE setting_key = ?', [$key]);
    } catch (Throwable $e) {
        return $fallback;
    }

    if (!$row) {
        return $fallback;
    }

    return match ($row['value_type']) {
        'int' => (int) $row['setting_value'],
        'bool' => (bool) (int) $row['setting_value'],
        'json' => json_decode($row['setting_value'], true) ?: $fallback,
        default => $row['setting_value'],
    };
}

function app_setting_int(string $key): int
{
    return (int) app_setting($key);
}

function app_setting_bool(string $key): bool
{
    return (bool) app_setting($key);
}

function app_setting_json(string $key): array
{
    $value = app_setting($key);
    return is_array($value) ? $value : [];
}

function allowed_cities(): array
{
    return [];
}

function normalize_city_name(?string $city): string
{
    $city = preg_replace('/\s+/u', ' ', trim((string) $city)) ?? '';
    if ($city === '') {
        throw new RuntimeException('Add your city to continue.');
    }

    $length = mb_strlen($city);
    if ($length < 2 || $length > 80) {
        throw new RuntimeException('Enter a valid city name.');
    }
    if (preg_match('/^\d+$/', $city) || !preg_match('/[\p{L}]/u', $city)) {
        throw new RuntimeException('Enter a valid city name.');
    }
    if (!preg_match('/^[\p{L}\p{M}\s.\'-]+$/u', $city)) {
        throw new RuntimeException('Use letters, spaces, hyphens, apostrophes, or dots for city.');
    }

    return mb_convert_case($city, MB_CASE_TITLE, 'UTF-8');
}

function normalize_person_name(?string $name): string
{
    $name = preg_replace('/\s+/u', ' ', trim((string) $name)) ?? '';
    if ($name === '') {
        return '';
    }

    return mb_convert_case($name, MB_CASE_TITLE, 'UTF-8');
}

function normalize_interest_keyword(?string $interest): string
{
    $interest = preg_replace('/\s+/u', ' ', trim((string) $interest)) ?? '';
    if ($interest === '') {
        return '';
    }

    return mb_strtolower($interest, 'UTF-8');
}

function admin_ip_address(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'local'), 0, 64);
}

function app_support_email(): string
{
    $email = trim((string) app_setting('support_email'));
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $email;
    }

    global $config;
    $fallback = trim((string) ($config['app']['support_email'] ?? 'support@example.invalid'));
    return filter_var($fallback, FILTER_VALIDATE_EMAIL) ? $fallback : 'support@example.invalid';
}

function app_mail_from_email(): string
{
    $configured = trim((string) env_value('VIBELY_MAIL_FROM_EMAIL', ''));
    if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_EMAIL)) {
        return $configured;
    }

    return app_support_email();
}

function app_mail_from_name(): string
{
    $configured = trim((string) env_value('VIBELY_MAIL_FROM_NAME', 'Vibely'));
    return $configured !== '' ? $configured : 'Vibely';
}

function app_email_header_value(string $value): string
{
    $clean = trim(preg_replace('/[\r\n]+/', ' ', $value) ?? '');
    if ($clean === '') {
        return '';
    }

    return function_exists('mb_encode_mimeheader')
        ? mb_encode_mimeheader($clean, 'UTF-8', 'B', "\r\n")
        : '=?UTF-8?B?' . base64_encode($clean) . '?=';
}

function app_send_email(string $to, string $subject, string $body, array $options = []): bool
{
    if (env_value('VIBELY_MAIL_ENABLED', '0') !== '1') {
        return false;
    }
    $to = trim($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $fromEmail = trim((string) ($options['from_email'] ?? app_mail_from_email()));
    $fromName = trim((string) ($options['from_name'] ?? app_mail_from_name()));
    $replyTo = trim((string) ($options['reply_to'] ?? $fromEmail));

    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $fromEmail = app_support_email();
    }
    if (!filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $replyTo = $fromEmail;
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . app_email_header_value($fromName) . ' <' . $fromEmail . '>',
        'Reply-To: ' . $replyTo,
        'X-Mailer: Vibely',
    ];

    $encodedSubject = app_email_header_value($subject);
    $message = str_replace(["\r\n", "\r"], "\n", trim($body)) . "\n";

    $sent = @mail($to, $encodedSubject, $message, implode("\r\n", $headers));
    if (!$sent && function_exists('log_application_event')) {
        log_application_event(null, 'email.send_failed', 'warning', [
            'to' => $to,
            'subject' => $subject,
        ]);
    }

    return $sent;
}
