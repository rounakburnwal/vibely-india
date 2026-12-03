<?php

if ((!function_exists('table_exists') || !function_exists('column_exists')) && defined('APP_ROOT')) {
    $panelDatabaseFile = APP_ROOT . '/src/database.php';
    if (is_file($panelDatabaseFile)) {
        require_once $panelDatabaseFile;
    }
}

if (!function_exists('table_exists')) {
    function table_exists(string $table): bool
    {
        $statement = db()->prepare('SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
        $statement->execute([$table]);

        return (bool) $statement->fetch();
    }
}

if (!function_exists('column_exists')) {
    function column_exists(string $table, string $column): bool
    {
        $statement = db()->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1');
        $statement->execute([$table, $column]);

        return (bool) $statement->fetch();
    }
}

function panel_page_url(string $page = '', array $params = []): string
{
    return admin_panel_url($page, $params);
}

function panel_asset_url(string $path): string
{
    $assetPath = ltrim($path, '/');
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));

    if (!str_starts_with($host, 'admin.')) {
        $url = panel_public_base_path() . '/assets/' . $assetPath;
        $file = APP_ROOT . '/assets/' . $assetPath;
        if (is_file($file)) {
            $url .= '?v=' . filemtime($file);
        }

        return $url;
    }

    $publicHost = preg_replace('/^admin\./i', '', preg_replace('/:\d+$/', '', $host));
    $basePath = panel_public_base_path();

    $url = request_scheme() . '://' . $publicHost . $basePath . '/assets/' . $assetPath;
    $file = APP_ROOT . '/assets/' . $assetPath;
    if (is_file($file)) {
        $url .= '?v=' . filemtime($file);
    }

    return $url;
}

function panel_local_asset_url(string $path): string
{
    $assetPath = ltrim($path, '/');
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));

    if (str_starts_with($host, 'admin.')) {
        return '/assets/' . $assetPath;
    }

    return panel_admin_base_path() . '/assets/' . $assetPath;
}

function panel_public_base_path(): string
{
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptDir = trim(dirname($scriptName), '/');
    if ($scriptDir !== '' && $scriptDir !== '.' && ($scriptDir === 'admin' || str_ends_with($scriptDir, '/admin'))) {
        $publicPath = $scriptDir === 'admin' ? '' : substr($scriptDir, 0, -6);
        return $publicPath === '' ? '' : '/' . trim($publicPath, '/');
    }

    $base = defined('BASE_URL') ? trim((string) BASE_URL) : '';
    if ($base === '' || $base === '/') {
        return '';
    }

    if (preg_match('#^https?://#i', $base)) {
        $basePath = (string) parse_url($base, PHP_URL_PATH);
        $base = $basePath;
    }

    $base = '/' . trim($base, '/');
    if ($base === '/admin') {
        return '';
    }
    if (str_ends_with($base, '/admin')) {
        $base = substr($base, 0, -6);
    }

    return rtrim($base, '/');
}

function panel_admin_base_path(): string
{
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptDir = trim(dirname($scriptName), '/');
    if ($scriptDir !== '' && $scriptDir !== '.') {
        return '/' . trim($scriptDir, '/');
    }

    $publicBase = panel_public_base_path();
    return rtrim($publicBase, '/') . '/admin';
}

function panel_public_url(string $path = ''): string
{
    $publicPath = ltrim($path, '/');
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));

    if (str_starts_with($host, 'admin.')) {
        $publicHost = preg_replace('/^admin\./i', '', preg_replace('/:\d+$/', '', $host));
        return request_scheme() . '://' . $publicHost . '/' . $publicPath;
    }

    return base_url($publicPath);
}

function panel_page_for_tab(string $tab): string
{
    $map = [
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
        'support-chat' => 'support-chat',
        'support-requests' => 'support-requests',
        'support-request' => 'support-request',
        'account-requests' => 'account-requests',
        'appeals' => 'appeals',
    ];

    return $map[$tab] ?? '';
}

function panel_can(array $admin, string $permission): bool
{
    return admin_can($admin, $permission)
        || (str_ends_with($permission, '_view') && admin_can($admin, substr($permission, 0, -5)));
}

function panel_require_admin(?string $permission = null): array
{
    $admin = require_admin();
    if ($permission !== null && !panel_can($admin, $permission)) {
        flash('error', 'You do not have permission for that admin page.');
        redirect_to('admin');
    }

    if (is_post()) {
        try {
            handle_post('admin');
        } catch (Throwable $e) {
            flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Admin action failed. Please try again.');
            $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
            header('Location: ' . ($requestUri !== '' ? $requestUri : panel_page_url('')));
            exit;
        }
    }

    return $admin;
}

function panel_handle_login(): void
{
    $action = (string) ($_POST['action'] ?? '');
    if (!is_post() || ($action !== '' && $action !== 'admin_password_login')) {
        return;
    }

    try {
        verify_csrf();
        rate_limit('admin_login:' . ($_SERVER['REMOTE_ADDR'] ?? 'local'), 8, 600);
        $login = normalize_login_identifier((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $user = find_user_by_login($login);
        $adminProfile = $user ? admin_profile_for_user((int) $user['id']) : null;

        if (!$user || !$adminProfile || ($user['role'] ?? '') !== 'admin' || !password_verify($password, $user['password_hash'])) {
            throw new RuntimeException('Invalid admin credentials.');
        }
        if (($user['account_status'] ?? 'active') !== 'active') {
            throw new RuntimeException('This admin account is not active.');
        }

        if (!panel_admin_totp_supported()) {
            throw new RuntimeException('Install the administrator authenticator migration first.');
        }

        if (!panel_admin_totp_enabled($adminProfile)) {
            panel_stage_totp_setup((int) $user['id']);
            flash('success', 'Set up your authenticator app to finish admin sign in.');
            header('Location: ' . panel_page_url('login', ['setup' => 'authenticator']));
            exit;
        }
        $verifiedStep = panel_verify_totp_code(
            (string) $adminProfile['otp_secret'],
            (string) ($_POST['otp_code'] ?? ''),
            isset($adminProfile['otp_last_used_step']) ? (int) $adminProfile['otp_last_used_step'] : null
        );
        if ($verifiedStep === null) {
            throw new RuntimeException('Enter a valid 6-digit authenticator code.');
        }
        $updated = execute_query(
            'UPDATE admin_users SET otp_last_used_step = ?, updated_at = NOW()
             WHERE user_id = ? AND otp_enabled = 1 AND (otp_last_used_step IS NULL OR otp_last_used_step < ?)',
            [$verifiedStep, (int) $user['id'], $verifiedStep]
        );
        if ($updated !== 1) {
            throw new RuntimeException('Enter a new authenticator code.');
        }

        login_user($user);
        $_SESSION['admin_verified_user_id'] = (int) $user['id'];
        if (function_exists('log_admin_activity')) {
            log_admin_activity((int) $user['id'], 'admin_password_login', 'admin_user', (int) $user['id'], 'Admin password login');
        }
        clear_rate_limit('admin_login:' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));
        flash('success', 'Welcome back to Vibely Command.');
        header('Location: ' . panel_page_url(''));
        exit;
    } catch (Throwable $e) {
        flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Could not sign in.');
    }
}

function panel_admin_totp_supported(): bool
{
    return column_exists('admin_users', 'otp_secret')
        && column_exists('admin_users', 'otp_enabled')
        && column_exists('admin_users', 'otp_last_used_step')
        && column_exists('admin_users', 'otp_confirmed_at');
}

function panel_admin_totp_enabled(array $adminProfile): bool
{
    if (!panel_admin_totp_supported()) {
        return false;
    }

    return (int) ($adminProfile['otp_enabled'] ?? 0) === 1
        && trim((string) ($adminProfile['otp_secret'] ?? '')) !== '';
}

function panel_generate_totp_secret(): string
{
    return panel_base32_encode(random_bytes(20));
}

function panel_base32_encode(string $input): string
{
    if ($input === '') {
        return '';
    }

    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $binary = '';
    $length = strlen($input);
    for ($index = 0; $index < $length; $index++) {
        $binary .= str_pad(decbin(ord($input[$index])), 8, '0', STR_PAD_LEFT);
    }

    $output = '';
    foreach (str_split($binary, 5) as $chunk) {
        if (strlen($chunk) < 5) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        }
        $output .= $alphabet[bindec($chunk)];
    }

    return $output;
}

function panel_base32_decode(string $input): string
{
    $clean = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input) ?? '');
    if ($clean === '') {
        return '';
    }

    $alphabet = array_flip(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'));
    $binary = '';
    $length = strlen($clean);
    for ($index = 0; $index < $length; $index++) {
        $char = $clean[$index];
        if (!isset($alphabet[$char])) {
            return '';
        }
        $binary .= str_pad(decbin($alphabet[$char]), 5, '0', STR_PAD_LEFT);
    }

    $output = '';
    foreach (str_split($binary, 8) as $chunk) {
        if (strlen($chunk) === 8) {
            $output .= chr(bindec($chunk));
        }
    }

    return $output;
}

function panel_verify_totp_code(string $secret, string $submittedCode, ?int $lastUsedStep = null): ?int
{
    $code = preg_replace('/\D+/', '', $submittedCode) ?? '';
    if (strlen($code) !== 6) {
        return null;
    }

    $decodedSecret = panel_base32_decode($secret);
    if ($decodedSecret === '') {
        return null;
    }

    $currentStep = (int) floor(time() / 30);
    for ($offset = -1; $offset <= 1; $offset++) {
        $step = $currentStep + $offset;
        if ($step < 0) {
            continue;
        }
        if ($lastUsedStep !== null && $step <= $lastUsedStep) {
            continue;
        }

        $counter = pack('N2', 0, $step);
        $hash = hash_hmac('sha1', $counter, $decodedSecret, true);
        $hashOffset = ord($hash[19]) & 0x0F;
        $binary = ((ord($hash[$hashOffset]) & 0x7F) << 24)
            | (ord($hash[$hashOffset + 1]) << 16)
            | (ord($hash[$hashOffset + 2]) << 8)
            | ord($hash[$hashOffset + 3]);
        $expected = str_pad((string) ($binary % 1000000), 6, '0', STR_PAD_LEFT);
        if (hash_equals($expected, $code)) {
            return $step;
        }
    }

    return null;
}

function panel_stage_totp_setup(int $userId): void
{
    $_SESSION['admin_totp_setup_user_id'] = $userId;
    $_SESSION['admin_totp_setup_started_at'] = time();
    if (empty($_SESSION['admin_totp_setup_secret'])) {
        $_SESSION['admin_totp_setup_secret'] = panel_generate_totp_secret();
    }
}

function panel_clear_totp_setup(): void
{
    unset(
        $_SESSION['admin_totp_setup_user_id'],
        $_SESSION['admin_totp_setup_started_at'],
        $_SESSION['admin_totp_setup_secret']
    );
}

function panel_totp_setup_context(): ?array
{
    $userId = (int) ($_SESSION['admin_totp_setup_user_id'] ?? 0);
    $startedAt = (int) ($_SESSION['admin_totp_setup_started_at'] ?? 0);
    $secret = trim((string) ($_SESSION['admin_totp_setup_secret'] ?? ''));
    if ($userId <= 0 || $startedAt <= 0 || $secret === '') {
        return null;
    }
    if ((time() - $startedAt) > 1800) {
        panel_clear_totp_setup();
        return null;
    }

    $user = fetch_one('SELECT * FROM users WHERE id = ? LIMIT 1', [$userId]);
    $adminProfile = $user ? admin_profile_for_user($userId) : null;
    if (!$user || !$adminProfile || ($user['role'] ?? '') !== 'admin' || ($user['account_status'] ?? 'active') !== 'active') {
        panel_clear_totp_setup();
        return null;
    }

    return [
        'user' => $user,
        'admin' => $adminProfile,
        'secret' => $secret,
        'otpauth_uri' => 'otpauth://totp/' . rawurlencode('Vibely Admin:' . ($user['email'] ?? 'admin'))
            . '?secret=' . rawurlencode($secret)
            . '&issuer=' . rawurlencode('Vibely Admin')
            . '&algorithm=SHA1&digits=6&period=30',
    ];
}

function panel_handle_totp_setup(): void
{
    $isSetupRequest = ((string) ($_GET['setup'] ?? '')) === 'authenticator'
        || ((string) ($_POST['action'] ?? '')) === 'admin_enable_authenticator';
    if (!$isSetupRequest) {
        return;
    }

    $context = panel_totp_setup_context();
    if ($context === null) {
        flash('error', 'Start with your admin email and password first.');
        header('Location: ' . panel_page_url('login'));
        exit;
    }

    if (!panel_admin_totp_supported()) {
        flash('error', 'Authenticator setup is not installed yet. Run database/migrate_admin_authenticator.sql first.');
        header('Location: ' . panel_page_url('login'));
        exit;
    }

    if (panel_admin_totp_enabled($context['admin'])) {
        panel_clear_totp_setup();
        flash('error', 'Authenticator is already active. Sign in with a fresh code.');
        header('Location: ' . panel_page_url('login'));
        exit;
    }

    if (!is_post()) {
        return;
    }

    try {
        verify_csrf();
        rate_limit('admin_totp_setup:' . ($_SERVER['REMOTE_ADDR'] ?? 'local'), 8, 600);
        $verifiedStep = panel_verify_totp_code($context['secret'], (string) ($_POST['otp_code'] ?? ''));
        if ($verifiedStep === null) {
            throw new RuntimeException('Enter a valid 6-digit code from your authenticator app.');
        }

        $updated = execute_query(
            'UPDATE admin_users SET otp_secret = ?, otp_enabled = 1, otp_last_used_step = ?, otp_confirmed_at = NOW(), updated_at = NOW()
             WHERE user_id = ? AND otp_enabled = 0',
            [$context['secret'], $verifiedStep, (int) $context['user']['id']]
        );
        if ($updated !== 1) {
            panel_clear_totp_setup();
            throw new RuntimeException('Authenticator is already active. Sign in with a fresh code.');
        }

        if (function_exists('log_admin_activity')) {
            log_admin_activity((int) $context['user']['id'], 'admin_totp_enabled', 'admin_user', (int) $context['user']['id'], 'Authenticator app enabled');
        }

        panel_clear_totp_setup();
        login_user($context['user']);
        $_SESSION['admin_verified_user_id'] = (int) $context['user']['id'];
        clear_rate_limit('admin_login:' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));
        flash('success', 'Authenticator connected. Welcome to Vibely Admin.');
        header('Location: ' . panel_page_url(''));
        exit;
    } catch (Throwable $e) {
        flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Could not finish authenticator setup.');
    }
}

function panel_render_login(): void
{
    $current = current_user();
    if ($current && admin_profile_for_user((int) $current['id'])) {
        header('Location: ' . panel_page_url(''));
        exit;
    }
    panel_handle_totp_setup();
    panel_handle_login();
    $totpSetup = panel_totp_setup_context();
    panel_header('Admin Login', 'route-admin_login');
    ?>
    <section class="admin-login-v2">
        <div class="admin-login-glow glow-pink"></div>
        <div class="admin-login-glow glow-purple"></div>
        <main class="admin-login-shell">
            <section class="admin-login-hero">
                <div class="admin-login-brand">
                    <img class="admin-brand-mark" src="<?= h(panel_asset_url('icons/vibely-logo.png')) ?>" alt="Vibely logo">
                    <div><p>Vibely Admin</p><span>Operations Console</span></div>
                </div>

                <div class="admin-login-copy">
                    <h1>Secure access to Vibely's <span>operations</span> and <span>insights</span></h1>
                    <p>Monitor platform activity, manage users, and keep Vibely safe and trustworthy.</p>
                </div>

                <div class="admin-login-features" aria-label="Admin capabilities">
                    <div class="admin-login-feature">
                        <span class="feature-icon shield">S</span>
                        <div><strong>Secure &amp; Protected</strong><small>Enterprise-grade security</small></div>
                    </div>
                    <div class="admin-login-feature">
                        <span class="feature-icon users">U</span>
                        <div><strong>User Management</strong><small>Manage users and permissions</small></div>
                    </div>
                    <div class="admin-login-feature">
                        <span class="feature-icon insights">I</span>
                        <div><strong>Real-time Insights</strong><small>Monitor platform performance</small></div>
                    </div>
                </div>

                <div class="admin-login-wave" aria-hidden="true">
                    <span></span><span></span><span></span>
                </div>
            </section>

            <section class="admin-login-panel<?= $totpSetup ? ' is-otp-setup' : '' ?>">
                <div class="admin-login-panel-mark">
                    <img class="admin-brand-mark" src="<?= h(panel_asset_url('icons/vibely-logo.png')) ?>" alt="">
                </div>
                <div class="admin-login-panel-head">
                    <?php if ($totpSetup): ?>
                        <h2>Authenticator setup</h2>
                        <p>Connect your authenticator app and enter the current 6-digit code.</p>
                    <?php else: ?>
                        <h2>Welcome back</h2>
                        <p>Sign in to your Vibely admin account</p>
                    <?php endif; ?>
                </div>
                <?php render_flashes(); ?>
                <?php if ($totpSetup): ?>
                    <div class="admin-otp-setup-card">
                        <div class="admin-otp-setup-row">
                            <span>Account</span>
                            <strong><?= h($totpSetup['user']['email'] ?? 'admin') ?></strong>
                        </div>
                        <div class="admin-otp-setup-row">
                            <span>Setup key</span>
                            <code><?= h($totpSetup['secret']) ?></code>
                        </div>
                        <div class="admin-otp-setup-row is-uri">
                            <span>Manual setup</span>
                            <small>In your authenticator app, choose manual setup and use the key above with a 6-digit code that refreshes every 30 seconds.</small>
                        </div>
                    </div>
                    <form class="admin-login-form" action="<?= h(panel_page_url('login', ['setup' => 'authenticator'])) ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="admin_enable_authenticator">
                        <label>
                            <span>Authenticator code</span>
                            <span class="admin-login-input admin-login-input-otp">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="6" width="15" height="12" rx="2"/><path d="M8.5 11.5v1m3.5-1v1m3.5-1v1"/></svg>
                                <input type="text" name="otp_code" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="123456" autocomplete="one-time-code" required>
                            </span>
                        </label>
                        <button class="admin-login-primary" type="submit">Verify and continue</button>
                    </form>
                <?php else: ?>
                    <form class="admin-login-form" action="<?= h(panel_page_url('login')) ?>" method="post" autocomplete="on">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="admin_password_login">
                        <label>
                            <span>Email address</span>
                            <span class="admin-login-input">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="6.5" width="15" height="11" rx="2"/><path d="m6 8.5 6 4.5 6-4.5"/></svg>
                                <input type="email" name="login" placeholder="admin@example.invalid" autocomplete="username" autocapitalize="none" spellcheck="false" required>
                            </span>
                        </label>
                        <label>
                            <span>Password</span>
                            <span class="admin-login-input">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="10.5" width="12" height="8.5" rx="2"/><path d="M9 10.5V8a3 3 0 0 1 6 0v2.5M12 14.5v1"/></svg>
                                <input id="admin-login-password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                                <button class="admin-password-toggle" type="button" data-password-toggle aria-label="Show password">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12c4-6 12-6 16 0-4 6-12 6-16 0Z"/><circle cx="12" cy="12" r="2"/></svg>
                                </button>
                            </span>
                        </label>
                        <label>
                            <span>Authenticator code</span>
                            <span class="admin-login-input admin-login-input-otp">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="6" width="15" height="12" rx="2"/><path d="M8.5 11.5v1m3.5-1v1m3.5-1v1"/></svg>
                                <input type="text" name="otp_code" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="123456" autocomplete="one-time-code">
                            </span>
                        </label>
                        <div class="admin-login-options">
                            <label class="admin-remember"><input type="checkbox" name="remember" value="1"><span>Remember me</span></label>
                            <a href="<?= h(panel_public_url('support.php')) ?>">Forgot password?</a>
                        </div>
                        <button class="admin-login-primary" type="submit">Sign in to Admin</button>
                    </form>
                <?php endif; ?>
            </section>
        </main>
        <footer class="admin-login-footer">
            <span>Protected by Vibely session security</span>
            <i></i>
            <a href="<?= h(panel_public_url('support.php')) ?>">Contact Support</a>
            <small>&copy; <?= h(date('Y')) ?> Vibely. All rights reserved.</small>
        </footer>
    </section>
    <script>
        (() => {
            const toggle = document.querySelector('[data-password-toggle]');
            const password = document.getElementById('admin-login-password');
            if (toggle && password) {
                toggle.addEventListener('click', () => {
                    const show = password.type === 'password';
                    password.type = show ? 'text' : 'password';
                    toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                });
            }
        })();
    </script>
    <?php
    panel_footer();
}

function panel_header(string $title, string $bodyClass = 'route-admin'): void
{
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex,nofollow">
        <meta name="theme-color" content="#fbf8f3">
        <title><?= h($title) ?> | Vibely Admin</title>
        <link rel="icon" href="<?= h(panel_asset_url('icons/vibely-logo.png')) ?>" type="image/png">
        <link rel="stylesheet" href="<?= h(panel_asset_url('css/app.css')) ?>">
        <link rel="stylesheet" href="<?= h(panel_local_asset_url('admin.css')) ?>">
    </head>
    <body class="<?= h($bodyClass) ?>">
    <?php
}

function panel_footer(): void
{
    ?>
    <script src="<?= h(panel_asset_url('js/app.js')) ?>"></script>
    <script>
        (() => {
            const scopes = document.querySelectorAll('[data-admin-prejoin-scope]');
            if (!scopes.length) {
                return;
            }

            scopes.forEach((scope) => {
                const form = scope.querySelector('[data-admin-auto-filter]');
                if (!form || !scope.querySelector('[data-admin-prejoin-results]')) {
                    return;
                }

                let controller = null;
                let timer = null;

                const loadResults = (url) => {
                    if (controller) {
                        controller.abort();
                    }
                    controller = new AbortController();
                    form.classList.add('is-loading');

                    fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        signal: controller.signal
                    })
                        .then((response) => response.text())
                        .then((html) => {
                            const doc = new DOMParser().parseFromString(html, 'text/html');
                            const nextResults = doc.querySelector('[data-admin-prejoin-results]');
                            const nextForm = doc.querySelector('[data-admin-auto-filter]');
                            const currentResults = scope.querySelector('[data-admin-prejoin-results]');
                            if (!nextResults) {
                                return;
                            }
                            if (currentResults) {
                                currentResults.replaceWith(nextResults);
                            }
                            if (nextForm) {
                                form.innerHTML = nextForm.innerHTML;
                            }
                            history.replaceState({}, '', url);
                        })
                        .catch((error) => {
                            if (error.name !== 'AbortError') {
                                console.error('Pre-join lead filter refresh failed.', error);
                            }
                        })
                        .finally(() => {
                            form.classList.remove('is-loading');
                        });
                };

                const submitFromFilters = () => {
                    const url = new URL(form.action, window.location.origin);
                    const formData = new FormData(form);
                    formData.delete('page');
                    for (const [key, value] of formData.entries()) {
                        if (String(value).trim() !== '') {
                            url.searchParams.set(key, value);
                        }
                    }
                    loadResults(url.toString());
                };

                form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    submitFromFilters();
                });

                form.addEventListener('input', (event) => {
                    if (!(event.target instanceof HTMLInputElement) || event.target.type !== 'search') {
                        return;
                    }
                    window.clearTimeout(timer);
                    timer = window.setTimeout(submitFromFilters, 220);
                });

                form.addEventListener('change', (event) => {
                    if (!(event.target instanceof HTMLSelectElement)) {
                        return;
                    }
                    submitFromFilters();
                });

                scope.addEventListener('click', (event) => {
                    const link = event.target.closest('.admin-pagination a');
                    if (!link) {
                        return;
                    }
                    event.preventDefault();
                    loadResults(link.href);
                });
            });
        })();
    </script>
    </body>
    </html>
    <?php
}

function panel_render(string $tab, string $title, ?string $permission = null): void
{
    $admin = panel_require_admin($permission);
    $adminRole = admin_role_for_user((int) $admin['id']);
    $adminProfile = profile_for_user((int) $admin['id']);
    $adminName = $adminProfile['name'] ?? $admin['email'] ?? 'Admin';
    $counts = panel_safe_counts();

    panel_header($title);
    ?>
    <section class="admin-v2" data-admin-ui>
        <aside class="admin-sidebar">
            <a class="admin-logo" href="<?= h(panel_page_url('')) ?>">
                <img class="admin-logo-mark" src="<?= h(panel_asset_url('icons/vibely-logo.png')) ?>" alt="Vibely">
                <strong>Vibely</strong><em><?= h($adminRole) ?></em>
            </a>
            <nav class="admin-side-nav" aria-label="Admin navigation">
                <?php foreach (panel_nav_items($admin) as $item): ?>
                    <a class="<?= $tab === $item['tab'] ? 'active' : '' ?>" href="<?= h(panel_page_url($item['page'])) ?>">
                        <span><?= h(substr($item['label'], 0, 2)) ?></span><b><?= h($item['label']) ?></b><small><?= h($item['hint']) ?></small>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="admin-side-card"><p>Safety health</p><strong><?= h((string) max(0, 100 - (int) ($counts['reports'] ?? 0))) ?>%</strong><span><?= h((string) ($counts['reports'] ?? 0)) ?> pending reports</span></div>
        </aside>
        <div class="admin-main">
            <header class="admin-topbar">
                <button class="admin-menu-toggle" type="button" data-admin-menu>Menu</button>
                <form class="admin-search" method="get" action="<?= h(panel_page_url('users')) ?>">
                    <span>Search</span><input type="search" name="q" value="<?= h((string) ($_GET['q'] ?? '')) ?>" placeholder="Search users, reports, payments">
                </form>
                <div class="admin-top-actions">
                    <button type="button" class="admin-pill">Last 30 days</button>
                    <button type="button" class="admin-icon-btn" data-admin-toast="<?= h((string) ($counts['reports'] ?? 0)) ?> pending reports">N</button>
                    <a class="admin-profile-chip" href="<?= h(panel_page_url('settings')) ?>"><span><?= h(strtoupper(substr($adminName, 0, 1))) ?></span><b><?= h($adminName) ?></b></a>
                    <a class="admin-icon-btn" href="<?= h(panel_page_url('logout')) ?>">Out</a>
                </div>
            </header>
            <main class="admin-content">
                <?php render_flashes(); ?>
                <?php panel_render_page($tab, $admin, $counts); ?>
            </main>
        </div>
        <div class="admin-toast" data-admin-toast-box>Admin action ready.</div>
    </section>
    <?php
    panel_footer();
}

function panel_nav_items(array $admin): array
{
    $items = [
        ['tab' => 'dashboard', 'page' => '', 'label' => 'Dashboard', 'hint' => 'Pulse', 'permission' => 'overview'],
        ['tab' => 'users', 'page' => 'users', 'label' => 'Users', 'hint' => 'People', 'permission' => 'users_view'],
        ['tab' => 'reports', 'page' => 'reports', 'label' => 'Reports', 'hint' => 'Safety', 'permission' => 'reports_view'],
        ['tab' => 'moderation', 'page' => 'moderation', 'label' => 'Moderation', 'hint' => 'Queue', 'permission' => 'reports_view'],
        ['tab' => 'verification', 'page' => 'verification', 'label' => 'Verification', 'hint' => 'Review', 'permission' => 'verification'],
        ['tab' => 'photos', 'page' => 'photos', 'label' => 'Photos', 'hint' => 'Media', 'permission' => 'photos'],
        ['tab' => 'payments', 'page' => 'payments', 'label' => 'Payments', 'hint' => 'Revenue', 'permission' => 'payments_view'],
        ['tab' => 'subscriptions', 'page' => 'subscriptions', 'label' => 'Subscriptions', 'hint' => 'Plans', 'permission' => 'payments_view'],
        ['tab' => 'pre-join-leads', 'page' => 'pre-join-leads', 'label' => 'Pre-Join', 'hint' => 'Leads', 'permission' => 'overview'],
        ['tab' => 'support-requests', 'page' => 'support-requests', 'label' => 'Support Chat', 'hint' => 'Inbox', 'permission' => 'support'],
        ['tab' => 'settings', 'page' => 'settings', 'label' => 'Settings', 'hint' => 'Config', 'permission' => 'settings'],
        ['tab' => 'logs', 'page' => 'logs', 'label' => 'Logs', 'hint' => 'Audit', 'permission' => 'logs'],
        ['tab' => 'security', 'page' => 'security', 'label' => 'Security', 'hint' => 'Access', 'permission' => 'settings'],
        ['tab' => 'admin-users', 'page' => 'admin-users', 'label' => 'Admins', 'hint' => 'Roles', 'permission' => 'settings'],
    ];

    return array_values(array_filter($items, function (array $item) use ($admin): bool {
        if (in_array($item['tab'], ['security', 'admin-users'], true) && !panel_is_owner($admin)) {
            return false;
        }
        return panel_can($admin, $item['permission']);
    }));
}

function panel_render_page(string $tab, array $admin, array $counts): void
{
    switch ($tab) {
        case 'users':
            panel_users_page($admin);
            return;
        case 'user-detail':
            panel_user_page($admin);
            return;
        case 'reports':
            panel_reports_page($admin);
            return;
        case 'report':
            panel_report_detail_page($admin);
            return;
        case 'moderation':
            panel_moderation_page($admin);
            return;
        case 'verification':
            panel_verification_page($admin);
            return;
        case 'photos':
            panel_photos_page($admin);
            return;
        case 'photo':
            panel_photo_detail_page($admin);
            return;
        case 'profile-review':
            panel_profile_review_page($admin);
            return;
        case 'payments':
            panel_payments_page($admin, $counts);
            return;
        case 'payment':
            panel_payment_detail_page($admin);
            return;
        case 'subscriptions':
            panel_subscriptions_page($admin);
            return;
        case 'subscription':
            panel_subscription_detail_page($admin);
            return;
        case 'pre-join-leads':
            panel_pre_join_leads_page($admin);
            return;
        case 'pre-join-lead':
            panel_pre_join_lead_page($admin);
            return;
        case 'support-chat':
            panel_support_chat_page($admin);
            return;
        case 'support-requests':
            panel_support_requests_page($admin);
            return;
        case 'support-request':
            panel_support_request_page($admin);
            return;
        case 'account-requests':
            panel_account_requests_page($admin);
            return;
        case 'appeals':
            panel_appeals_page($admin);
            return;
        case 'settings':
            panel_settings_page($admin);
            return;
        case 'logs':
            panel_logs_page($admin);
            return;
        case 'security':
            panel_security_page($admin);
            return;
        case 'admin-users':
            panel_admin_users_page($admin);
            return;
        default:
            panel_dashboard_page($admin, $counts);
            return;
    }
}

function panel_is_owner(array $admin): bool
{
    return admin_role_for_user((int) $admin['id']) === 'owner';
}

function panel_page_head(string $title, string $subtitle): void
{
    echo '<div class="admin-page-head"><p class="admin-kicker">Vibely command</p><h1>' . h($title) . '</h1><p>' . h($subtitle) . '</p></div>';
}

function panel_badge(string $label): string
{
    $class = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $label));
    $display = trim((string) preg_replace('/\s+/', ' ', str_replace(['_', '-'], ' ', $label)));
    return '<span class="admin-badge badge-' . h($class) . '">' . h(ucwords(strtolower($display))) . '</span>';
}

function panel_admin_return_field(): string
{
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if ($requestUri === '' || $requestUri[0] !== '/' || str_starts_with($requestUri, '//')) {
        return '';
    }

    return '<input type="hidden" name="admin_return_url" value="' . h($requestUri) . '">';
}

function panel_user_state_indicator(string $label, string $type = 'status'): string
{
    $display = trim((string) preg_replace('/\s+/', ' ', str_replace(['_', '-'], ' ', $label)));
    $display = $display !== '' ? ucwords(strtolower($display)) : '-';
    $class = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $display));

    return '<span class="admin-user-state admin-user-state-' . h($type) . ' state-' . h($class) . '"><i aria-hidden="true"></i><span>' . h($display) . '</span></span>';
}

function panel_time(?string $date): string
{
    return $date ? date('M j, g:i A', strtotime($date)) : '-';
}

function panel_date(?string $date): string
{
    return $date ? date('M j, Y', strtotime($date)) : '-';
}

function panel_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    return strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[1] ?? '', 0, 1));
}

function panel_photo_display_path(array $photo, bool $preferThumbnail = true): string
{
    $thumbnail = (string) ($photo['thumbnail_path'] ?? '');
    $path = (string) ($photo['path'] ?? '');
    $preferred = $preferThumbnail ? $thumbnail : $path;
    $fallback = $preferThumbnail ? $path : $thumbnail;

    return function_exists('public_media_display_path')
        ? public_media_display_path($preferred, $fallback)
        : ($preferred !== '' ? $preferred : $fallback);
}

function panel_photo_image(array $photo, string $alt = 'Profile photo', string $class = '', bool $preferThumbnail = true): string
{
    $path = panel_photo_display_path($photo, $preferThumbnail);
    $classAttr = trim($class);
    if ($path !== '') {
        return '<img' . ($classAttr !== '' ? ' class="' . h($classAttr) . '"' : '') . ' src="' . h(upload_url($path)) . '" alt="' . h($alt) . '">';
    }

    $missingClass = trim('admin-photo-missing ' . $classAttr);
    return '<div class="' . h($missingClass) . '" role="img" aria-label="' . h($alt . ' missing') . '"><span>Missing photo file</span></div>';
}

function panel_safe_counts(): array
{
    try {
        return admin_counts();
    } catch (Throwable $e) {
        return ['users' => 0, 'active_users' => 0, 'verified_users' => 0, 'suspended_users' => 0, 'matches' => 0, 'messages' => 0, 'reports' => 0, 'verification' => 0, 'pending_photos' => 0, 'premium_users' => 0, 'successful_payments' => 0, 'failed_payments' => 0, 'monthly_revenue' => 0, 'new_today' => 0];
    }
}

function panel_dashboard_page(array $admin, array $counts): void
{
    $range = panel_dashboard_range();
    $metrics = panel_dashboard_metrics($range);
    panel_page_head('Launch analytics', 'Growth, chat, safety, pre-join, premium, and system health signals.');
    ?>
    <div class="admin-dashboard-toolbar">
        <?php foreach (panel_dashboard_ranges() as $key => $label): ?>
            <a class="<?= $range['key'] === $key ? 'active' : '' ?>" href="<?= h(panel_page_url('', ['range' => $key])) ?>"><?= h($label) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="admin-stat-grid compact launch-metrics">
        <?php foreach (panel_dashboard_metric_cards($metrics, $range) as $card): ?>
            <article class="admin-stat-card">
                <p><?= h($card['label']) ?></p>
                <strong><?= is_numeric($card['value']) ? h((string) $card['value']) : $card['value'] ?></strong>
                <span><?= h($card['note']) ?></span>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="admin-grid two">
        <article class="admin-panel">
            <h2>User growth</h2>
            <p><?= h((string) $metrics['new_users_range']) ?> new users in <?= h($range['label']) ?>.</p>
            <?= panel_bar_chart(panel_dashboard_user_growth(), 'day', 'total') ?>
        </article>
        <article class="admin-panel">
            <h2>Chat activity</h2>
            <div class="admin-mini-metrics">
                <div><b><?= h((string) $metrics['messages_range']) ?></b><span>Messages</span></div>
                <div><b><?= h((string) $metrics['photo_messages_range']) ?></b><span>Photos</span></div>
                <div><b><?= h((string) $metrics['voice_notes_range']) ?></b><span>Voice notes</span></div>
            </div>
            <?= panel_bar_chart(panel_dashboard_message_mix($range), 'label', 'total') ?>
        </article>
        <article class="admin-panel alert-panel">
            <h2>Safety and moderation</h2>
            <p><?= h((string) $metrics['pending_reports']) ?> pending reports.</p>
            <p><?= h((string) $metrics['pending_verification']) ?> selfie verifications waiting.</p>
            <p><?= h((string) $metrics['pending_photos']) ?> photos need review.</p>
            <a class="admin-panel-link" href="<?= h(panel_page_url('moderation')) ?>">Open moderation queue</a>
        </article>
        <article class="admin-panel">
            <h2>Pre-join website leads</h2>
            <div class="admin-mini-metrics">
                <div><b><?= h((string) $metrics['pre_join_leads_range']) ?></b><span>Leads</span></div>
                <div><b><?= h((string) $metrics['pre_join_shares_range']) ?></b><span>Share clicks</span></div>
                <div><b><?= h($range['label']) ?></b><span>Selected range</span></div>
            </div>
            <?= panel_bar_chart(panel_dashboard_prejoin_sources($range), 'label', 'total') ?>
        </article>
        <article class="admin-panel">
            <h2>Premium and payments</h2>
            <div class="admin-mini-metrics">
                <div><b><?= h((string) $metrics['premium_users']) ?></b><span>Premium users</span></div>
                <div><b><?= $metrics['revenue_range'] ?></b><span>Revenue <?= h($range['label']) ?></span></div>
                <div><b><?= h((string) $metrics['successful_payments_range']) ?></b><span>PayU success</span></div>
            </div>
            <p>Referral credits in <?= h($range['label']) ?>: <?= h((string) $metrics['referral_credits_total']) ?> total, <?= h((string) $metrics['referral_credits_pending']) ?> pending.</p>
        </article>
        <article class="admin-panel">
            <h2>System health</h2>
            <div class="admin-status-list dashboard-health">
                <?php foreach (panel_dashboard_health_cards() as $card): ?>
                    <div><span><?= h($card['label']) ?></span><b><?= h($card['status']) ?></b><small><?= h($card['note']) ?></small></div>
                <?php endforeach; ?>
            </div>
        </article>
    </div>
    <?php
}

function panel_dashboard_ranges(): array
{
    return [
        'today' => 'Today',
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        'all' => 'All time',
    ];
}

function panel_dashboard_range(): array
{
    $key = (string) ($_GET['range'] ?? '30d');
    if (!array_key_exists($key, panel_dashboard_ranges())) {
        $key = '30d';
    }

    switch ($key) {
        case 'today':
            $where = 'DATE(created_at) = CURDATE()';
            break;
        case '7d':
            $where = 'created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
            break;
        case '30d':
            $where = 'created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
            break;
        default:
            $where = '1=1';
            break;
    }

    return [
        'key' => $key,
        'label' => panel_dashboard_ranges()[$key],
        'where' => $where,
    ];
}

function panel_dashboard_metrics(array $range): array
{
    $where = $range['where'];
    $messageTypeAvailable = table_exists('messages') && column_exists('messages', 'message_type');
    $metrics = [
        'total_users' => panel_count_sql('users', $where),
        'new_users_range' => panel_count_sql('users', $where),
        'active_users' => panel_count_sql('users', 'account_status = "active" AND ' . $where),
        'suspended_users' => panel_count_sql('users', 'account_status = "suspended" AND ' . $where),
        'deleted_users' => panel_count_sql('users', 'account_status = "deleted" AND ' . $where),
        'pending_reports' => panel_count_sql('reports', 'status = "pending" AND ' . $where),
        'pending_verification' => panel_count_sql('verification_requests', 'status = "pending" AND ' . $where),
        'pending_photos' => panel_count_sql('profile_images', 'moderation_status = "pending" AND ' . $where),
        'total_matches' => panel_count_sql('matches', $where),
        'total_messages' => panel_count_sql('messages', $where),
        'messages_range' => panel_count_sql('messages', $where),
        'photo_messages_total' => $messageTypeAvailable ? panel_count_sql('messages', 'message_type = "image" AND ' . $where) : 0,
        'photo_messages_range' => $messageTypeAvailable ? panel_count_sql('messages', 'message_type = "image" AND ' . $where) : 0,
        'voice_notes_total' => $messageTypeAvailable ? panel_count_sql('messages', 'message_type = "audio" AND ' . $where) : 0,
        'voice_notes_range' => $messageTypeAvailable ? panel_count_sql('messages', 'message_type = "audio" AND ' . $where) : 0,
        'pre_join_leads_total' => panel_count_sql('pre_join_leads', $where),
        'pre_join_leads_range' => panel_count_sql('pre_join_leads', $where),
        'pre_join_shares_total' => panel_count_sql('pre_join_share_events', $where),
        'pre_join_shares_range' => panel_count_sql('pre_join_share_events', $where),
        'premium_users' => panel_count_sql('user_subscriptions', 'status = "active" AND end_date >= NOW() AND ' . $where),
        'successful_payments_range' => panel_count_sql('payments', 'gateway = "payu" AND status = "success" AND ' . $where),
        'failed_payments_range' => panel_count_sql('payments', 'gateway = "payu" AND status = "failed" AND ' . $where),
        'referral_credits_total' => panel_sum_sql('user_credits', 'amount_inr', 'source_type IN ("referral", "referral_welcome") AND ' . $where),
        'referral_credits_pending' => panel_sum_sql('user_credits', 'amount_inr', 'source_type IN ("referral", "referral_welcome") AND status = "pending" AND ' . $where),
    ];
    $revenue = panel_sum_sql('payments', 'amount', 'gateway = "payu" AND status = "success" AND ' . $where);
    $metrics['revenue_range'] = money_rupee($revenue);

    return $metrics;
}

function panel_dashboard_metric_cards(array $metrics, array $range): array
{
    $label = (string) ($range['label'] ?? 'selected range');

    return [
        ['label' => 'Users', 'value' => $metrics['total_users'], 'note' => 'Registered in ' . $label],
        ['label' => 'Active users', 'value' => $metrics['active_users'], 'note' => 'Active accounts in ' . $label],
        ['label' => 'Suspended users', 'value' => $metrics['suspended_users'], 'note' => 'Restricted in ' . $label],
        ['label' => 'Deleted users', 'value' => $metrics['deleted_users'], 'note' => 'Soft-deleted in ' . $label],
        ['label' => 'Pending reports', 'value' => $metrics['pending_reports'], 'note' => 'Safety queue in ' . $label],
        ['label' => 'Verification/photos', 'value' => ($metrics['pending_verification'] + $metrics['pending_photos']), 'note' => 'Review items in ' . $label],
        ['label' => 'Matches', 'value' => $metrics['total_matches'], 'note' => 'Mutual likes in ' . $label],
        ['label' => 'Messages', 'value' => $metrics['total_messages'], 'note' => 'Chat messages in ' . $label],
        ['label' => 'Photo messages', 'value' => $metrics['photo_messages_total'], 'note' => 'Image chat media in ' . $label],
        ['label' => 'Voice notes', 'value' => $metrics['voice_notes_total'], 'note' => 'Audio chat media in ' . $label],
        ['label' => 'Pre-join leads', 'value' => $metrics['pre_join_leads_total'], 'note' => 'Website early access in ' . $label],
        ['label' => 'Share clicks', 'value' => $metrics['pre_join_shares_total'], 'note' => 'Pre-join shares in ' . $label],
        ['label' => 'Premium users', 'value' => $metrics['premium_users'], 'note' => 'Active subscriptions in ' . $label],
        ['label' => 'Payment success', 'value' => $metrics['successful_payments_range'], 'note' => 'Successful PayU in ' . $label],
        ['label' => 'Payment failures', 'value' => $metrics['failed_payments_range'], 'note' => 'Failed PayU in ' . $label],
        ['label' => 'Revenue', 'value' => $metrics['revenue_range'], 'note' => 'Revenue in ' . $label],
    ];
}

function panel_count_sql(string $table, string $where = '1=1'): int
{
    if (!table_exists($table)) {
        return 0;
    }

    try {
        return (int) (fetch_one('SELECT COUNT(*) AS total FROM ' . $table . ' WHERE ' . $where)['total'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function panel_sum_sql(string $table, string $column, string $where = '1=1'): int
{
    if (!table_exists($table) || !column_exists($table, $column)) {
        return 0;
    }

    try {
        return (int) (fetch_one('SELECT COALESCE(SUM(' . $column . '), 0) AS total FROM ' . $table . ' WHERE ' . $where)['total'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function panel_dashboard_user_growth(): array
{
    if (!table_exists('users')) {
        return [];
    }

    return fetch_all(
        'SELECT DATE(created_at) AS day, COUNT(*) AS total
         FROM users
         WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
         GROUP BY DATE(created_at)
         ORDER BY day ASC'
    );
}

function panel_dashboard_message_mix(array $range): array
{
    if (!table_exists('messages') || !column_exists('messages', 'message_type')) {
        return [];
    }

    $rows = fetch_all(
        'SELECT message_type AS label, COUNT(*) AS total
         FROM messages
         WHERE ' . $range['where'] . '
         GROUP BY message_type
         ORDER BY total DESC'
    );

    return array_map(function (array $row): array {
        $label = (string) $row['label'];
        if ($label === 'image') {
            $label = 'Photos';
        } elseif ($label === 'audio') {
            $label = 'Voice';
        } else {
            $label = 'Text';
        }

        return [
            'label' => $label,
            'total' => (int) $row['total'],
        ];
    }, $rows);
}

function panel_dashboard_prejoin_sources(array $range): array
{
    if (!table_exists('pre_join_leads')) {
        return [];
    }

    return fetch_all(
        'SELECT COALESCE(NULLIF(hear_about, ""), "Unknown") AS label, COUNT(*) AS total
         FROM pre_join_leads
         WHERE ' . $range['where'] . '
         GROUP BY hear_about
         ORDER BY total DESC
         LIMIT 6'
    );
}

function panel_bar_chart(array $rows, string $labelField, string $valueField): string
{
    if (!$rows) {
        return '<p class="admin-muted">No data yet.</p>';
    }
    $max = max(1, ...array_map(fn (array $row): int => (int) ($row[$valueField] ?? 0), $rows));
    $html = '<div class="admin-bar-chart">';
    foreach ($rows as $row) {
        $value = (int) ($row[$valueField] ?? 0);
        $width = max(4, (int) round(($value / $max) * 100));
        $html .= '<div><span>' . h((string) ($row[$labelField] ?? '-')) . '</span><b><i style="width:' . $width . '%"></i></b><em>' . h((string) $value) . '</em></div>';
    }

    return $html . '</div>';
}

function panel_dashboard_health_cards(): array
{
    $cards = panel_integration_status_cards();
    $cron = ['label' => 'Notification cron', 'status' => 'Unknown', 'note' => 'No delivery rows yet'];
    if (table_exists('notification_delivery_logs')) {
        $row = fetch_one('SELECT status, COALESCE(updated_at, sent_at, created_at) AS touched_at FROM notification_delivery_logs ORDER BY COALESCE(updated_at, sent_at, created_at) DESC LIMIT 1');
        if ($row) {
            $touched = strtotime((string) $row['touched_at']);
            $minutes = $touched ? (int) floor((time() - $touched) / 60) : null;
            $cron = [
                'label' => 'Notification cron',
                'status' => ($minutes !== null && $minutes <= 5) ? 'Recent' : 'Stale',
                'note' => 'Last status ' . ($row['status'] ?? '-') . ($minutes !== null ? ' about ' . $minutes . ' min ago' : ''),
            ];
        }
    }
    $cards[] = $cron;

    return $cards;
}

function panel_users_page(array $admin): void
{
    panel_page_head('Users', 'Manage Vibely members, verification, status, and access.');
    $filters = panel_user_filters_from_request();
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = 20;
    [$users, $total] = panel_fetch_users($filters, $limit, ($page - 1) * $limit);
    ?>
    <section class="admin-users-page">
    <form class="admin-filter-bar admin-filter-grid users-filter-grid" method="get" action="<?= h(panel_page_url('users')) ?>">
        <input type="search" name="q" value="<?= h($filters['q']) ?>" placeholder="Name, email, phone, or user ID">
        <select name="status">
            <option value="">Any status</option>
            <?php foreach (['active' => 'Active', 'suspended' => 'Suspended', 'deleted' => 'Deleted', 'pending_verification' => 'Pending verification'] as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= selected($filters['status'], $value) ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="gender">
            <option value="">Any gender</option>
            <?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= selected($filters['gender'], $value) ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="verified">
            <option value="">Verification</option>
            <option value="1" <?= selected($filters['verified'], '1') ?>>Verified</option>
            <option value="0" <?= selected($filters['verified'], '0') ?>>Unverified</option>
        </select>
        <select name="premium">
            <option value="">Plan status</option>
            <option value="premium" <?= selected($filters['premium'], 'premium') ?>>Premium</option>
            <option value="free" <?= selected($filters['premium'], 'free') ?>>Free</option>
        </select>
        <select name="sort">
            <?php foreach (['newest' => 'Newest', 'oldest' => 'Oldest', 'recently_active' => 'Recently active'] as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= selected($filters['sort'], $value) ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Apply filters</button>
        <a class="admin-clear-link" href="<?= h(panel_page_url('users')) ?>">Clear</a>
    </form>
    <div class="admin-table-card admin-users-card">
        <div class="admin-users-scroll">
        <table class="admin-data-table admin-users-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Age</th>
                    <th>Gender</th>
                    <th>City</th>
                    <th>Status</th>
                    <th>Verification</th>
                    <th>Premium</th>
                    <th>Joined</th>
                    <th>Last active</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $member): ?>
                    <tr>
                        <td data-label="User">
                            <div class="admin-user-cell">
                                <?php $identityText = $member['email'] ?: $member['phone'] ?: 'No contact info'; ?>
                                <?php $initials = panel_initials($member['name'] ?: $member['email'] ?: 'U'); ?>
                                <?php if (!empty($member['avatar_path'])): ?>
                                    <span class="admin-avatar-wrap">
                                        <img class="admin-avatar-img" data-admin-avatar-image src="<?= h(upload_url($member['avatar_path'])) ?>" alt="User avatar">
                                        <span class="admin-avatar-fallback"><?= h($initials) ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="admin-avatar-fallback visible"><?= h($initials) ?></span>
                                <?php endif; ?>
                                <div class="admin-user-meta">
                                    <strong><?= h($member['name'] ?: 'No profile') ?></strong>
                                    <small class="admin-copy-full admin-contact-truncate" title="<?= h($identityText) ?>" data-copy-value="<?= h($identityText) ?>"><?= h($identityText) ?></small>
                                </div>
                            </div>
                        </td>
                        <td data-label="Age"><span class="admin-cell-text"><?= h((string) ((int) $member['age'] ?: '-')) ?></span></td>
                        <td data-label="Gender"><span class="admin-cell-text"><?= h($member['gender'] ?: '-') ?></span></td>
                        <td data-label="City"><span class="admin-cell-text"><?= h($member['city'] ?: '-') ?></span></td>
                        <td data-label="Status"><?= panel_user_state_indicator((string) ($member['account_status'] ?: 'unknown'), 'status') ?></td>
                        <td data-label="Verification"><?= panel_user_state_indicator($member['is_verified'] ? 'Verified' : 'Unverified', 'verification') ?></td>
                        <td data-label="Premium"><?= panel_user_state_indicator((string) ($member['active_plan_name'] ?: 'Free'), 'premium') ?></td>
                        <td data-label="Joined"><span class="admin-cell-text"><?= h(panel_date($member['created_at'])) ?></span></td>
                        <td data-label="Last active"><span class="admin-cell-text"><?= h(panel_time($member['last_active_at'])) ?></span></td>
                        <td data-label="Actions">
                            <div class="admin-row-actions">
                                <button class="admin-manage-user-button" type="button" data-open-user-modal="admin-user-modal-<?= h((string) $member['id']) ?>">Manage User</button>
                            </div>
                            <?= panel_user_manage_modal($member, $admin) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?= $users ? '' : '<tr><td colspan="10">No users found.</td></tr>' ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php $pageParams = array_filter($filters, fn ($value): bool => $value !== ''); ?>
    <div class="admin-pagination"><span><?= h((string) $total) ?> users</span><?php if ($page > 1): ?><a href="<?= h(panel_page_url('users', $pageParams + ['page' => $page - 1])) ?>">Previous</a><?php endif; ?><?php if (($page * $limit) < $total): ?><a href="<?= h(panel_page_url('users', $pageParams + ['page' => $page + 1])) ?>">Next</a><?php endif; ?></div>
    </section>
    <?php
}

function panel_user_page(array $admin): void
{
    $userId = (int) ($_GET['id'] ?? $_GET['user_id'] ?? 0);
    $selected = $userId ? panel_fetch_user_detail($userId) : null;
    panel_page_head('User detail', 'Profile, reports, subscription, activity, and moderation history.');
    if (!$selected) {
        echo '<article class="admin-panel"><h2>No user selected</h2><p>Open a user from the users page.</p></article>';
        return;
    }
    ?>
    <div class="admin-detail-layout">
        <article class="admin-profile-card"><div class="admin-avatar-xl"><?= h(panel_initials($selected['name'] ?: $selected['email'] ?: 'U')) ?></div><h2><?= h($selected['name'] ?: 'No profile') ?></h2><p><?= h(($selected['age'] ?: '-') . ' / ' . ($selected['gender'] ?: '-') . ' / ' . ($selected['city'] ?: '-')) ?></p><div class="admin-chip-row"><?= panel_badge($selected['is_verified'] ? 'Verified' : 'Unverified') ?><?= panel_badge($selected['subscription']['plan_name'] ?? 'free') ?><?= panel_badge($selected['account_status']) ?></div><?php if (panel_can($admin, 'users') && $selected['role'] !== 'admin'): ?><div class="admin-action-row"><?= panel_user_action_forms($selected) ?></div><?php endif; ?></article>
        <article class="admin-panel wide"><h2>Profile snapshot</h2><p><b>Email:</b> <?= h($selected['email'] ?: '-') ?></p><p><b>Phone:</b> <?= h($selected['phone'] ?: '-') ?></p><p><b>Bio:</b> <?= h($selected['bio'] ?: 'No bio added.') ?></p><p><b>Dating intention:</b> <?= h($selected['dating_intention'] ?: '-') ?></p><p><b>Interested in:</b> <?= h($selected['interested_in'] ?: '-') ?></p><p><b>Last active:</b> <?= h(panel_time($selected['last_active_at'])) ?></p></article>
        <div class="admin-stat-grid compact wide">
            <?php foreach ($selected['stats'] as [$label, $value, $note]): ?><article class="admin-stat-card"><p><?= h($label) ?></p><strong><?= h((string) $value) ?></strong><span><?= h($note) ?></span></article><?php endforeach; ?>
        </div>
        <article class="admin-panel"><h2>Photos gallery</h2><div class="admin-photo-grid-demo"><?php foreach ($selected['photos'] as $photo): ?><?= panel_photo_image($photo) ?><?php endforeach; ?><?= $selected['photos'] ? '' : '<span>No photos</span>' ?></div></article>
        <article class="admin-panel"><h2>Prompts</h2><?php foreach ($selected['prompts'] as $prompt): ?><p><b><?= h($prompt['prompt']) ?></b> <?= h($prompt['answer']) ?></p><?php endforeach; ?><?= $selected['prompts'] ? '' : '<p>No prompts yet.</p>' ?><h2>Interests</h2><p><?= h(implode(', ', json_list($selected['interests_json'] ?? null)) ?: '-') ?></p></article>
        <article class="admin-panel"><h2>Reports against user</h2><?php foreach ($selected['reports'] as $report): ?><p><?= panel_badge($report['status']) ?> <?= h($report['reason']) ?> / <?= h(panel_date($report['created_at'])) ?></p><?php endforeach; ?><?= $selected['reports'] ? '' : '<p>No reports against this user.</p>' ?></article>
        <article class="admin-panel"><h2>Subscription</h2><p><?= h($selected['subscription']['plan_name'] ?? 'Free') ?> / <?= h($selected['subscription']['status'] ?? 'inactive') ?></p><p><?= h(isset($selected['subscription']['end_date']) ? panel_date($selected['subscription']['end_date']) : 'No active expiry') ?></p></article>
        <article class="admin-panel"><h2>Devices</h2><p><?= h((string) $selected['device_count']) ?> active device tokens.</p><p>Last device activity: <?= h(panel_time($selected['last_device_seen_at'])) ?></p><p>Active API tokens: <?= h((string) $selected['active_api_tokens']) ?></p></article>
        <article class="admin-panel wide"><h2>Recent moderation history</h2><?= panel_log_feed($selected['moderation_logs'], 'action') ?></article>
        <article class="admin-panel wide"><h2>Moderation notes</h2><?php if (panel_can($admin, 'users')): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="admin_user_note"><input type="hidden" name="user_id" value="<?= h((string) $selected['id']) ?>"><textarea name="admin_note" placeholder="Admin note"><?= h($selected['admin_note'] ?? '') ?></textarea><button type="submit">Save note</button></form><?php else: ?><p><?= h($selected['admin_note'] ?: 'No notes visible.') ?></p><?php endif; ?></article>
    </div>
    <?php
}

function panel_reports_page(array $admin): void
{
    panel_page_head('Reports queue', 'User, message, and profile safety reports in one moderation workflow.');
    $filters = panel_report_filters_from_request();
    $reports = panel_fetch_reports($filters);
    ?>
    <form class="admin-filter-bar admin-filter-grid reports-filter-grid" method="get" action="<?= h(panel_page_url('reports')) ?>">
        <select name="status">
            <option value="">Any status</option>
            <?php foreach (['pending' => 'Pending', 'reviewing' => 'Reviewing', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'] as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= selected($filters['status'], $value) ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <input name="reason" value="<?= h($filters['reason']) ?>" placeholder="Report reason">
        <select name="type">
            <option value="">All report types</option>
            <option value="user" <?= selected($filters['type'], 'user') ?>>User/profile</option>
            <option value="message" <?= selected($filters['type'], 'message') ?>>Message</option>
        </select>
        <select name="reported_status">
            <option value="">Reported user status</option>
            <?php foreach (['active' => 'Active', 'suspended' => 'Suspended', 'deleted' => 'Deleted', 'pending_verification' => 'Pending verification'] as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= selected($filters['reported_status'], $value) ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="sort">
            <option value="newest" <?= selected($filters['sort'], 'newest') ?>>Newest</option>
            <option value="oldest" <?= selected($filters['sort'], 'oldest') ?>>Oldest</option>
        </select>
        <button type="submit">Apply</button>
        <a class="admin-clear-link" href="<?= h(panel_page_url('reports')) ?>">Clear</a>
    </form>
    <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>Priority</th><th>Reporter</th><th>Reported user</th><th>Type</th><th>Reason</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($reports as $report): ?><tr>
            <td data-label="Priority"><?= panel_badge(panel_report_priority($report['reason'], $report['details'] ?? '')) ?></td>
            <td data-label="Reporter"><?= h($report['reporter_name'] ?: $report['reporter_email'] ?: 'User #' . $report['reporter_user_id']) ?></td>
            <td data-label="Reported"><a href="<?= h(panel_page_url('user', ['id' => $report['reported_user_id']])) ?>"><?= h($report['reported_name'] ?: $report['reported_email'] ?: 'User #' . $report['reported_user_id']) ?></a><br><small><?= h($report['reported_status'] ?: '-') ?></small></td>
            <td data-label="Type"><?= panel_badge($report['report_type']) ?></td>
            <td data-label="Reason"><strong><?= h($report['reason']) ?></strong><br><small><?= h(mb_strimwidth((string) ($report['details'] ?? ''), 0, 90, '...')) ?></small></td>
            <td data-label="Status"><?= panel_badge($report['status']) ?></td>
            <td data-label="Created"><?= h(panel_time($report['created_at'])) ?></td>
            <td data-label="Actions"><div class="admin-action-row compact"><a href="<?= h(panel_page_url('report', ['id' => $report['public_id']])) ?>">View</a><?php if (panel_can($admin, 'reports')): ?><?= panel_report_status_form($report, 'reviewing', 'Mark Reviewing') ?><?= panel_report_status_form($report, 'resolved', 'Resolve') ?><?= panel_report_status_form($report, 'dismissed', 'Dismiss') ?><?php endif; ?></div></td>
        </tr><?php endforeach; ?><?= $reports ? '' : '<tr><td colspan="8">No reports found. Try a different filter.</td></tr>' ?>
    </tbody></table></div>
    <?php
}

function panel_report_detail_page(array $admin): void
{
    $publicId = trim((string) ($_GET['id'] ?? ''));
    $report = panel_fetch_report_detail($publicId);
    panel_page_head('Report evidence', 'Review the report, related evidence, recent history, and moderation options.');
    if (!$report) {
        echo '<article class="admin-panel"><h2>Report not found</h2><p>The report may have been removed or the id is invalid.</p><a class="admin-panel-link" href="' . h(panel_page_url('reports')) . '">Back to reports</a></article>';
        return;
    }

    $reportedId = (int) $report['reported_user_id'];
    $reportedPhotos = profile_photos_for_user($reportedId);
    ?>
    <div class="admin-detail-layout report-detail-layout">
        <article class="admin-panel wide report-evidence-card">
            <div class="admin-report-title-row"><div><?= panel_badge(panel_report_priority($report['reason'], $report['details'] ?? '')) ?><?= panel_badge($report['status']) ?><?= panel_badge($report['report_type']) ?></div><a href="<?= h(panel_page_url('reports')) ?>">Back to queue</a></div>
            <h2><?= h($report['reason']) ?></h2>
            <p><?= h($report['details'] ?: 'No note was provided by the reporter.') ?></p>
            <dl class="admin-evidence-list">
                <div><dt>Reporter</dt><dd><?= h($report['reporter_name'] ?: $report['reporter_email'] ?: 'User #' . $report['reporter_user_id']) ?></dd></div>
                <div><dt>Reported user</dt><dd><a href="<?= h(panel_page_url('user', ['id' => $reportedId])) ?>"><?= h($report['reported_name'] ?: $report['reported_email'] ?: 'User #' . $reportedId) ?></a></dd></div>
                <div><dt>Reported status</dt><dd><?= h($report['reported_status'] ?: '-') ?></dd></div>
                <div><dt>Created</dt><dd><?= h(panel_time($report['created_at'])) ?></dd></div>
            </dl>
        </article>
        <article class="admin-panel">
            <h2>Reporter details</h2>
            <p><?= h($report['reporter_name'] ?: 'No profile name') ?></p>
            <p><?= h($report['reporter_email'] ?: '-') ?></p>
            <a class="admin-panel-link" href="<?= h(panel_page_url('user', ['id' => $report['reporter_user_id']])) ?>">Open reporter</a>
        </article>
        <article class="admin-panel">
            <h2>Reported profile</h2>
            <p><b><?= h($report['reported_name'] ?: 'No profile name') ?></b></p>
            <p><?= h(($report['reported_age'] ?: '-') . ' / ' . ($report['reported_city'] ?: '-')) ?></p>
            <p><?= h($report['reported_email'] ?: '-') ?></p>
            <a class="admin-panel-link" href="<?= h(panel_page_url('user', ['id' => $reportedId])) ?>">Open profile</a>
        </article>
        <article class="admin-panel">
            <h2>Profile photo evidence</h2>
            <div class="admin-photo-grid-demo"><?php foreach ($reportedPhotos as $photo): ?><?= panel_photo_image($photo, 'Reported user photo') ?><?php endforeach; ?><?= $reportedPhotos ? '' : '<span>No profile photos available.</span>' ?></div>
        </article>
        <?php if (($report['report_type'] ?? '') === 'message'): ?>
            <article class="admin-panel wide">
                <h2>Message evidence</h2>
                <p><b>Message #<?= h((string) ($report['message_id'] ?? '-')) ?></b> in match #<?= h((string) ($report['match_id'] ?? '-')) ?></p>
                <blockquote class="admin-evidence-quote"><?= h($report['message_body'] ?: '[media or empty message]') ?></blockquote>
                <p><?= h(panel_time($report['message_created_at'] ?? null)) ?></p>
            </article>
        <?php endif; ?>
        <article class="admin-panel wide">
            <h2>Moderation actions</h2>
            <?php if (panel_can($admin, 'reports')): ?>
                <div class="admin-action-row"><?= panel_report_status_form($report, 'reviewing', 'Mark Reviewing') ?><?= panel_report_status_form($report, 'resolved', 'Resolve') ?><?= panel_report_status_form($report, 'dismissed', 'Dismiss') ?><?= panel_warn_form($reportedId, $report['reason'], $report['details'] ?? '') ?></div>
            <?php endif; ?>
            <?php if (panel_can($admin, 'users')): ?>
                <div class="admin-action-row"><?= panel_status_form($reportedId, 'suspended', 'Suspend reported user') ?><?= panel_status_form($reportedId, 'active', 'Unsuspend user') ?><?= panel_status_form($reportedId, 'deleted', 'Soft delete user') ?><?= panel_force_logout_form($reportedId) ?></div>
            <?php endif; ?>
        </article>
        <article class="admin-panel">
            <h2>Recent reports against same user</h2>
            <?php foreach (panel_recent_reports_for_user($reportedId, $report['public_id']) as $row): ?><p><?= panel_badge($row['status']) ?> <a href="<?= h(panel_page_url('report', ['id' => $row['public_id']])) ?>"><?= h($row['reason']) ?></a><br><small><?= h(panel_time($row['created_at'])) ?></small></p><?php endforeach; ?>
        </article>
        <article class="admin-panel">
            <h2>Recent moderation history</h2>
            <?= panel_log_feed(fetch_all('SELECT * FROM admin_moderation_logs WHERE target_user_id = ? ORDER BY created_at DESC LIMIT 12', [$reportedId]), 'action') ?>
        </article>
    </div>
    <?php
}

function panel_moderation_page(array $admin): void
{
    panel_page_head('Moderation queue', 'Pending reports, message flags, photo reviews, verification requests, and automated safety items.');
    $queue = panel_fetch_moderation_queue();
    ?>
    <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>Priority</th><th>Queue</th><th>Subject</th><th>Evidence</th><th>Status</th><th>Created</th><th>Open</th></tr></thead><tbody>
        <?php foreach ($queue as $item): ?><tr>
            <td data-label="Priority"><?= panel_badge($item['priority']) ?></td>
            <td data-label="Queue"><?= panel_badge($item['queue_type']) ?></td>
            <td data-label="Subject"><?= h($item['subject']) ?></td>
            <td data-label="Evidence"><?= h($item['evidence']) ?></td>
            <td data-label="Status"><?= panel_badge($item['status']) ?></td>
            <td data-label="Created"><?= h(panel_time($item['created_at'])) ?></td>
            <td data-label="Open"><a href="<?= h($item['url']) ?>">Review</a></td>
        </tr><?php endforeach; ?><?= $queue ? '' : '<tr><td colspan="7">No pending moderation items. The queue is clear.</td></tr>' ?>
    </tbody></table></div>
    <?php
}

function panel_verification_page(array $admin): void
{
    panel_page_head('Verification review', 'Review selfie submissions, profile completeness, and verified badge state.');
    $rows = panel_fetch_verification_queue();
    ?>
    <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>User</th><th>Profile</th><th>Verification</th><th>Completeness</th><th>Submitted</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?>
            <?php $strength = profile_strength((int) $row['user_id']); ?>
            <tr>
                <td data-label="User"><div class="admin-user-cell"><?php if (!empty($row['avatar_path'])): ?><img class="admin-avatar-img" src="<?= h(upload_url($row['avatar_path'])) ?>" alt="User avatar"><?php else: ?><span><?= h(panel_initials($row['name'] ?: $row['email'] ?: 'U')) ?></span><?php endif; ?><strong><?= h($row['name'] ?: 'No profile') ?></strong></div><small><?= h($row['email'] ?: 'User #' . $row['user_id']) ?></small></td>
                <td data-label="Profile"><?= h(($row['age'] ?: '-') . ' / ' . ($row['gender'] ?: '-') . ' / ' . ($row['city'] ?: '-')) ?></td>
                <td data-label="Verification"><?= panel_badge($row['verification_status'] ?: 'pending') ?><br><small><?= ((int) $row['is_verified'] === 1) ? 'Badge active' : 'Badge off' ?></small></td>
                <td data-label="Completeness"><strong><?= h((string) $strength['score']) ?>%</strong><br><small><?= h(((int) $row['photo_count']) . ' photos') ?></small></td>
                <td data-label="Submitted"><?= h(panel_time($row['submitted_at'])) ?></td>
                <td data-label="Actions"><a href="<?= h(panel_page_url('profile-review', ['id' => (int) $row['user_id']])) ?>">View</a><?php if (panel_can($admin, 'verification') && !empty($row['request_id'])): ?><div class="admin-action-row compact"><?= panel_verify_form((int) $row['request_id'], 'approved', 'Verify') ?><?= panel_verify_form((int) $row['request_id'], 'needs_review', 'Needs Review') ?><?= panel_verify_form((int) $row['request_id'], 'rejected', 'Reject') ?></div><?php endif; ?></td>
            </tr>
        <?php endforeach; ?><?= $rows ? '' : '<tr><td colspan="6">No verification reviews are waiting.</td></tr>' ?>
    </tbody></table></div>
    <?php
}

function panel_photos_page(array $admin): void
{
    panel_page_head('Photo moderation', 'Approve photos for discover visibility or reject unsafe uploads without deleting files.');
    $status = (string) ($_GET['status'] ?? 'queue');
    if (!in_array($status, ['queue', 'pending', 'needs_review', 'approved', 'rejected'], true)) {
        $status = 'queue';
    }
    $rows = panel_fetch_photo_queue($status);
    ?>
    <form class="admin-dashboard-toolbar" method="get" action="<?= h(panel_page_url('photos')) ?>">
        <?php foreach (['queue' => 'Queue', 'pending' => 'Pending', 'needs_review' => 'Needs review', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label): ?>
            <a class="<?= $status === $value ? 'active' : '' ?>" href="<?= h(panel_page_url('photos', ['status' => $value])) ?>"><?= h($label) ?></a>
        <?php endforeach; ?>
    </form>
    <div class="admin-card-grid photo-review-grid">
        <?php foreach ($rows as $photo): ?>
            <article class="admin-review-card photo-review-card">
                <a class="admin-photo-preview" href="<?= h(panel_page_url('photo', ['id' => (int) $photo['id']])) ?>"><?= panel_photo_image($photo) ?></a>
                <div class="admin-chip-row"><?= panel_badge($photo['review_status']) ?><?= ((int) $photo['report_count'] > 0) ? panel_badge($photo['report_count'] . ' reports') : '' ?></div>
                <h2><?= h($photo['name'] ?: $photo['email'] ?: 'User #' . $photo['user_id']) ?></h2>
                <p><?= h(($photo['mime_type'] ?: 'image') . ' / ' . panel_time($photo['created_at'])) ?></p>
                <a class="admin-panel-link" href="<?= h(panel_page_url('user', ['id' => (int) $photo['user_id']])) ?>">View User</a>
                <?php if (panel_can($admin, 'photos')): ?><div class="admin-action-row"><?= panel_photo_form((int) $photo['id'], 'approved', 'Approve') ?><?= panel_photo_form((int) $photo['id'], 'needs_review', 'Needs Review') ?><?= panel_photo_form((int) $photo['id'], 'rejected', 'Reject') ?></div><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
    <?= $rows ? '' : '<article class="admin-panel"><h2>No photos in this queue</h2><p>Nothing needs attention for this filter.</p></article>' ?>
    <?php
}

function panel_photo_detail_page(array $admin): void
{
    $photoId = (int) ($_GET['id'] ?? 0);
    $photo = panel_fetch_photo_detail($photoId);
    if (!$photo) {
        panel_page_head('Photo not found', 'This profile photo is not available.');
        echo '<article class="admin-panel"><a class="admin-panel-link" href="' . h(panel_page_url('photos')) . '">Back to photos</a></article>';
        return;
    }
    panel_page_head('Photo review', 'Inspect the image, user, status, and moderation history.');
    ?>
    <div class="admin-detail-layout photo-detail-layout">
        <article class="admin-panel wide">
            <div class="admin-report-title-row"><div><?= panel_badge($photo['review_status']) ?><?= ((int) $photo['is_primary'] === 1) ? panel_badge('main photo') : '' ?></div><a href="<?= h(panel_page_url('photos')) ?>">Back to photos</a></div>
            <?= panel_photo_image($photo, 'Profile photo preview', 'admin-large-photo', false) ?>
        </article>
        <article class="admin-panel">
            <h2>User summary</h2>
            <p><b><?= h($photo['name'] ?: 'No profile name') ?></b></p>
            <p><?= h(($photo['age'] ?: '-') . ' / ' . ($photo['gender'] ?: '-') . ' / ' . ($photo['city'] ?: '-')) ?></p>
            <p><?= h($photo['email'] ?: '-') ?></p>
            <a class="admin-panel-link" href="<?= h(panel_page_url('profile-review', ['id' => (int) $photo['user_id']])) ?>">Open profile review</a>
        </article>
        <article class="admin-panel">
            <h2>Photo metadata</h2>
            <p><?= h($photo['mime_type'] ?: '-') ?> / <?= h((string) ($photo['width'] ?: '-')) ?>x<?= h((string) ($photo['height'] ?: '-')) ?></p>
            <p><?= h((string) round(((int) ($photo['file_size'] ?? 0)) / 1024)) ?> KB</p>
            <p>Uploaded <?= h(panel_time($photo['created_at'])) ?></p>
            <p><?= h($photo['moderation_note'] ?: $photo['rejection_reason'] ?: 'No admin note.') ?></p>
        </article>
        <article class="admin-panel wide">
            <h2>Review action</h2>
            <?php if (panel_can($admin, 'photos')): ?>
                <div class="admin-action-row"><?= panel_photo_form($photoId, 'approved', 'Approve', 'photo') ?><?= panel_photo_form($photoId, 'needs_review', 'Needs Review', 'photo') ?><?= panel_photo_form($photoId, 'rejected', 'Reject', 'photo') ?></div>
            <?php else: ?>
                <p>You have read-only access.</p>
            <?php endif; ?>
        </article>
        <article class="admin-panel wide">
            <h2>Moderation history</h2>
            <?= panel_log_feed(panel_fetch_photo_history($photoId), 'action') ?>
        </article>
    </div>
    <?php
}

function panel_profile_review_page(array $admin): void
{
    $userId = (int) ($_GET['id'] ?? 0);
    $profile = panel_fetch_profile_review($userId);
    if (!$profile) {
        panel_page_head('Profile not found', 'This user profile is not available.');
        echo '<article class="admin-panel"><a class="admin-panel-link" href="' . h(panel_page_url('verification')) . '">Back to verification</a></article>';
        return;
    }
    $photos = panel_fetch_user_review_photos($userId);
    $requests = panel_fetch_user_verification_requests($userId);
    $strength = profile_strength($userId);
    panel_page_head('Profile review', 'Review profile details, photos, verification, and safety signals together.');
    ?>
    <div class="admin-detail-layout profile-review-layout">
        <article class="admin-profile-card">
            <div class="admin-avatar-xl"><?= h(panel_initials($profile['name'] ?: $profile['email'] ?: 'U')) ?></div>
            <h2><?= h($profile['name'] ?: 'No profile') ?></h2>
            <p><?= h(($profile['age'] ?: '-') . ' / ' . ($profile['gender'] ?: '-') . ' / ' . ($profile['city'] ?: '-')) ?></p>
            <div class="admin-chip-row"><?= panel_badge(((int) $profile['is_verified'] === 1) ? 'verified' : 'unverified') ?><?= panel_badge($profile['account_status'] ?: 'unknown') ?><span class="admin-badge"><?= h((string) $strength['score']) ?>% complete</span></div>
            <?php if (panel_can($admin, 'verification')): ?><div class="admin-action-row"><?= panel_direct_user_verify_form($userId, ((int) $profile['is_verified'] !== 1)) ?></div><?php endif; ?>
            <a class="admin-panel-link" href="<?= h(panel_page_url('user', ['id' => $userId])) ?>">Open full user profile</a>
        </article>
        <article class="admin-panel wide">
            <h2>Profile details</h2>
            <dl class="admin-evidence-list">
                <div><dt>Email</dt><dd><?= h($profile['email'] ?: '-') ?></dd></div>
                <div><dt>Phone</dt><dd><?= h($profile['phone'] ?: '-') ?></dd></div>
                <div><dt>Dating intention</dt><dd><?= h($profile['dating_intention'] ?: '-') ?></dd></div>
                <div><dt>Bio</dt><dd><?= h($profile['bio'] ?: '-') ?></dd></div>
            </dl>
        </article>
        <article class="admin-panel wide">
            <h2>Verification requests</h2>
            <?php foreach ($requests as $request): ?>
                <div class="admin-review-row">
                    <div><?= panel_badge($request['status']) ?><p><?= h(panel_time($request['created_at'])) ?></p><small><?= h($request['admin_note'] ?: 'No note') ?></small></div>
                    <?php if (panel_can($admin, 'verification')): ?><div class="admin-action-row"><?= panel_verify_form((int) $request['id'], 'approved', 'Verify') ?><?= panel_verify_form((int) $request['id'], 'needs_review', 'Needs Review') ?><?= panel_verify_form((int) $request['id'], 'rejected', 'Reject') ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?><?= $requests ? '' : '<p>No selfie verification request is available yet.</p>' ?>
        </article>
        <article class="admin-panel wide">
            <h2>Profile photos</h2>
            <div class="admin-card-grid photo-review-grid embedded-grid">
                <?php foreach ($photos as $photo): ?>
                    <article class="admin-review-card photo-review-card">
                        <a class="admin-photo-preview" href="<?= h(panel_page_url('photo', ['id' => (int) $photo['id']])) ?>"><?= panel_photo_image($photo) ?></a>
                        <div class="admin-chip-row"><?= panel_badge($photo['review_status']) ?><?= ((int) $photo['is_primary'] === 1) ? panel_badge('main') : '' ?></div>
                        <?php if (panel_can($admin, 'photos')): ?><div class="admin-action-row"><?= panel_photo_form((int) $photo['id'], 'approved', 'Approve', 'profile-review', $userId) ?><?= panel_photo_form((int) $photo['id'], 'needs_review', 'Needs Review', 'profile-review', $userId) ?><?= panel_photo_form((int) $photo['id'], 'rejected', 'Reject', 'profile-review', $userId) ?></div><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <?= $photos ? '' : '<p>No profile photos uploaded.</p>' ?>
        </article>
        <article class="admin-panel">
            <h2>Recent moderation history</h2>
            <?= panel_log_feed(fetch_all('SELECT * FROM admin_moderation_logs WHERE target_user_id = ? ORDER BY created_at DESC LIMIT 20', [$userId]), 'action') ?>
        </article>
    </div>
    <?php
}

function panel_photo_review_status_select(): string
{
    return column_exists('profile_images', 'review_status')
        ? 'COALESCE(profile_images.review_status, profile_images.moderation_status)'
        : 'profile_images.moderation_status';
}

function panel_fetch_verification_queue(): array
{
    if (!table_exists('verification_requests')) {
        return [];
    }

    return fetch_all(
        'SELECT verification_requests.id AS request_id,
                verification_requests.status AS verification_status,
                verification_requests.created_at AS submitted_at,
                users.id AS user_id, users.email, users.phone, users.is_verified, users.account_status,
                profiles.name, profiles.age, profiles.gender, profiles.city,
                (SELECT COUNT(*) FROM profile_images WHERE profile_images.user_id = users.id) AS photo_count,
                (SELECT CASE WHEN pi.thumbnail_path IS NOT NULL AND pi.thumbnail_path <> "" THEN pi.thumbnail_path ELSE pi.path END
                 FROM profile_images pi
                 WHERE pi.user_id = users.id AND pi.moderation_status <> "rejected"
                 ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                 LIMIT 1) AS avatar_path
         FROM verification_requests
         INNER JOIN users ON users.id = verification_requests.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         WHERE verification_requests.status IN ("pending", "needs_review")
           AND users.account_status <> "deleted"
         ORDER BY verification_requests.created_at ASC
         LIMIT 100'
    );
}

function panel_fetch_photo_queue(string $status): array
{
    if (!table_exists('profile_images')) {
        return [];
    }

    $statusExpr = panel_photo_review_status_select();
    $where = $status === 'queue'
        ? $statusExpr . ' IN ("pending", "needs_review")'
        : $statusExpr . ' = ?';
    $params = $status === 'queue' ? [] : [$status];

    $rows = fetch_all(
        'SELECT profile_images.*, ' . $statusExpr . ' AS review_status,
                profiles.name, profiles.age, profiles.gender, profiles.city, users.email,
                0 AS report_count
         FROM profile_images
         INNER JOIN users ON users.id = profile_images.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         WHERE ' . $where . '
         ORDER BY FIELD(' . $statusExpr . ', "needs_review", "pending", "rejected", "approved"), profile_images.created_at ASC
         LIMIT 120',
        $params
    );

    return array_map(fn (array $row): array => array_merge($row, [
        'review_status' => (string) ($row['review_status'] ?: $row['moderation_status']),
    ]), $rows);
}

function panel_fetch_photo_detail(int $photoId): ?array
{
    if ($photoId <= 0 || !table_exists('profile_images')) {
        return null;
    }

    $statusExpr = panel_photo_review_status_select();
    $rejectionColumn = column_exists('profile_images', 'rejection_reason') ? 'profile_images.rejection_reason' : 'NULL';

    return fetch_one(
        'SELECT profile_images.*, ' . $statusExpr . ' AS review_status, ' . $rejectionColumn . ' AS rejection_reason,
                profiles.name, profiles.age, profiles.gender, profiles.city, users.email, users.phone, users.account_status
         FROM profile_images
         INNER JOIN users ON users.id = profile_images.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         WHERE profile_images.id = ?
         LIMIT 1',
        [$photoId]
    );
}

function panel_fetch_profile_review(int $userId): ?array
{
    if ($userId <= 0) {
        return null;
    }

    return fetch_one(
        'SELECT users.id, users.email, users.phone, users.is_verified, users.account_status,
                profiles.name, profiles.age, profiles.gender, profiles.city, profiles.bio, profiles.dating_intention
         FROM users
         LEFT JOIN profiles ON profiles.user_id = users.id
         WHERE users.id = ?
         LIMIT 1',
        [$userId]
    );
}

function panel_fetch_user_review_photos(int $userId): array
{
    if (!table_exists('profile_images')) {
        return [];
    }

    $statusExpr = panel_photo_review_status_select();
    return fetch_all(
        'SELECT profile_images.*, ' . $statusExpr . ' AS review_status
         FROM profile_images
         WHERE profile_images.user_id = ?
         ORDER BY profile_images.is_primary DESC, profile_images.sort_order ASC, profile_images.id ASC',
        [$userId]
    );
}

function panel_fetch_user_verification_requests(int $userId): array
{
    if (!table_exists('verification_requests')) {
        return [];
    }

    return fetch_all(
        'SELECT * FROM verification_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 10',
        [$userId]
    );
}

function panel_fetch_photo_history(int $photoId): array
{
    if (!table_exists('admin_moderation_logs')) {
        return [];
    }

    return fetch_all(
        'SELECT * FROM admin_moderation_logs WHERE entity_type = "profile_image" AND entity_id = ? ORDER BY created_at DESC LIMIT 25',
        [$photoId]
    );
}

function panel_support_requests_page(array $admin): void
{
    panel_support_inbox_page($admin, 'support-requests', 'Support inbox', 'All users who want to chat with Vibely Support.');
}

function panel_support_chat_page(array $admin): void
{
    panel_support_inbox_page($admin, 'support-chat', 'Support chat', 'Reply to member messages in a separate support lane without touching match chat.');
}

function panel_support_inbox_page(array $admin, string $route, string $title, string $subtitle): void
{
    panel_page_head($title, $subtitle);
    if (!table_exists('support_conversations') || !table_exists('support_messages')) {
        echo '<article class="admin-panel"><h2>Migration required</h2><p>Run database/migrate_support_chat.sql before using support chat.</p></article>';
        return;
    }

    $status = (string) ($_GET['status'] ?? '');
    $status = in_array($status, ['open', 'closed'], true) ? $status : '';
    $query = trim((string) ($_GET['q'] ?? ''));
    $filter = (string) ($_GET['filter'] ?? '');
    $filter = in_array($filter, ['all', 'unread'], true) ? $filter : 'all';
    $unreadOnly = $filter === 'unread';
    $selectedConversationId = (int) ($_GET['id'] ?? 0);
    $profileUserId = (int) ($_GET['profile'] ?? 0);
    $conversations = support_conversations_for_admin($status, $query, $unreadOnly, 120, 0);

    if ($selectedConversationId <= 0 && $conversations) {
        $selectedConversationId = (int) $conversations[0]['id'];
    }

    if ($selectedConversationId > 0) {
        mark_support_messages_read_for_admin($selectedConversationId);
    }

    $conversations = support_conversations_for_admin($status, $query, $unreadOnly, 120, 0);
    $selected = $selectedConversationId > 0 ? support_conversation_detail_for_admin($selectedConversationId) : null;
    $messages = $selected ? support_messages_for_admin_conversation((int) $selected['id']) : [];
    $selectedUser = $selected ? panel_fetch_user_detail((int) $selected['user_id']) : null;
    $profileUser = $profileUserId > 0 ? panel_fetch_user_detail($profileUserId) : null;
    $allCount = count(support_conversations_for_admin('', $query, false, 200, 0));
    $openCount = count(support_conversations_for_admin('open', $query, false, 200, 0));
    $closedCount = count(support_conversations_for_admin('closed', $query, false, 200, 0));
    $unreadCount = count(support_conversations_for_admin('', $query, true, 200, 0));
    $stateParams = [
        'status' => $status,
        'q' => $query,
        'filter' => $filter,
    ];

    if ($selectedConversationId > 0) {
        $stateParams['id'] = $selectedConversationId;
    }
    ?>
    <div class="admin-support-workspace">
        <article class="admin-panel admin-support-inbox-panel">
            <div class="admin-support-panel-head">
                <div>
                    <p class="admin-support-eyebrow">Support inbox</p>
                    <h2>Conversations</h2>
                    <span>Respond to users and keep support replies flowing.</span>
                </div>
                <a class="admin-support-mini-link" href="<?= h(panel_page_url($route, $stateParams)) ?>">Refresh</a>
            </div>

            <div class="admin-support-tabs">
                <a class="<?= $filter === 'all' && $status === '' ? 'active' : '' ?>" href="<?= h(panel_page_url($route, ['filter' => 'all', 'q' => $query])) ?>">All <small><?= h((string) $allCount) ?></small></a>
                <a class="<?= $status === 'open' ? 'active' : '' ?>" href="<?= h(panel_page_url($route, ['status' => 'open', 'filter' => 'all', 'q' => $query])) ?>">Open <small><?= h((string) $openCount) ?></small></a>
                <a class="<?= $filter === 'unread' ? 'active' : '' ?>" href="<?= h(panel_page_url($route, ['filter' => 'unread', 'q' => $query])) ?>">Unread <small><?= h((string) $unreadCount) ?></small></a>
                <a class="<?= $status === 'closed' ? 'active' : '' ?>" href="<?= h(panel_page_url($route, ['status' => 'closed', 'filter' => 'all', 'q' => $query])) ?>">Closed <small><?= h((string) $closedCount) ?></small></a>
            </div>

            <form class="admin-support-search" method="get" action="<?= h(panel_page_url($route)) ?>">
                <input type="hidden" name="status" value="<?= h($status) ?>">
                <input type="hidden" name="filter" value="<?= h($filter) ?>">
                <input type="search" name="q" value="<?= h($query) ?>" placeholder="Search conversations">
            </form>

            <div class="admin-support-inbox-list">
                <?php if ($conversations): ?>
                    <?php foreach ($conversations as $conversation): ?>
                        <?php
                        $isActive = (int) $conversation['id'] === $selectedConversationId;
                        $conversationTitle = $conversation['name'] ?: ($conversation['email'] ?: ($conversation['phone'] ?: ('User #' . $conversation['user_id'])));
                        $preview = trim((string) ($conversation['last_message_preview'] ?? ''));
                        $preview = $preview !== '' ? mb_strimwidth($preview, 0, 84, '...') : 'No support messages yet.';
                        $unread = (int) ($conversation['unread_user_messages'] ?? 0);
                        $avatarHtml = !empty($conversation['avatar_path'])
                            ? '<img class="admin-avatar-img" src="' . h(upload_url((string) $conversation['avatar_path'])) . '" alt="User avatar">'
                            : '<span class="admin-support-avatar-fallback">' . h(panel_initials((string) ($conversation['name'] ?: $conversation['email'] ?: 'U'))) . '</span>';
                        $profileParams = $stateParams;
                        $profileParams['profile'] = (int) $conversation['user_id'];
                        $conversationParams = [
                            'id' => (int) $conversation['id'],
                            'status' => $status,
                            'q' => $query,
                            'filter' => $filter,
                        ];
                        ?>
                        <article class="admin-support-row <?= $isActive ? 'is-active' : '' ?>">
                            <a class="admin-support-user-link" href="<?= h(panel_page_url($route, $profileParams)) ?>">
                                <?= $avatarHtml ?>
                            </a>
                            <div class="admin-support-row-copy">
                                <div class="admin-support-row-head">
                                    <a class="admin-support-user-name" href="<?= h(panel_page_url($route, $profileParams)) ?>"><?= h($conversationTitle) ?></a>
                                    <span><?= h(panel_time($conversation['last_message_at'] ?? $conversation['created_at'] ?? null)) ?></span>
                                </div>
                                <a class="admin-support-row-main" href="<?= h(panel_page_url($route, $conversationParams)) ?>">
                                    <small><?= h($conversation['city'] ?: $conversation['email'] ?: ('User #' . $conversation['user_id'])) ?></small>
                                    <p><?= h($preview) ?></p>
                                </a>
                                <div class="admin-support-row-meta">
                                    <?= panel_user_state_indicator((string) ($conversation['account_status'] ?: 'unknown'), 'status') ?>
                                    <?= panel_user_state_indicator((string) ($conversation['status'] ?: 'open'), 'support') ?>
                                    <?php if ($unread > 0): ?><em><?= h((string) $unread) ?></em><?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="admin-support-empty">
                        <h3>No support chats yet</h3>
                        <p>When users message Vibely Support, they will appear here for your team.</p>
                    </div>
                <?php endif; ?>
            </div>
        </article>

        <article class="admin-panel admin-support-thread-panel">
            <?php if ($selected): ?>
                <?php
                $userLabel = $selected['name'] ?: ($selected['email'] ?: ($selected['phone'] ?: ('User #' . $selected['user_id'])));
                $profileParams = $stateParams;
                $profileParams['profile'] = (int) $selected['user_id'];
                ?>
                <div class="admin-support-thread-head">
                    <div class="admin-support-thread-person">
                        <a class="admin-support-user-link large" href="<?= h(panel_page_url($route, $profileParams)) ?>">
                            <?php if (!empty($selected['avatar_path'])): ?>
                                <img class="admin-avatar-img large" src="<?= h(upload_url((string) $selected['avatar_path'])) ?>" alt="User avatar">
                            <?php else: ?>
                                <span class="admin-support-avatar-fallback large"><?= h(panel_initials((string) $userLabel)) ?></span>
                            <?php endif; ?>
                        </a>
                        <div>
                            <a class="admin-support-thread-name" href="<?= h(panel_page_url($route, $profileParams)) ?>"><?= h($userLabel) ?></a>
                            <span><?= h($selected['city'] ?: 'India') ?> · <?= h((string) ($selected['email'] ?: ('User #' . $selected['user_id']))) ?></span>
                        </div>
                    </div>
                    <div class="admin-support-thread-actions">
                        <?= panel_user_state_indicator((string) ($selected['account_status'] ?: 'unknown'), 'status') ?>
                        <a class="admin-support-mini-link" href="<?= h(panel_page_url('user', ['id' => (int) $selected['user_id']])) ?>">Open user</a>
                    </div>
                </div>

                <div class="admin-support-thread-body">
                    <?php foreach ($messages as $message): ?>
                        <?php
                        $isAdminMessage = (string) $message['sender_type'] === 'admin';
                        $senderName = $isAdminMessage
                            ? ((string) ($message['admin_display_name'] ?? 'Vibely Support'))
                            : ((string) ($message['user_display_name'] ?: ($selected['email'] ?: 'User')));
                        ?>
                        <div class="admin-support-bubble-row <?= $isAdminMessage ? 'is-admin' : 'is-user' ?>">
                            <div class="admin-support-bubble">
                                <strong><?= h($senderName) ?></strong>
                                <p><?= nl2br(h((string) $message['body'])) ?></p>
                                <span><?= h(panel_time($message['created_at'] ?? null)) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$messages): ?>
                        <div class="admin-support-empty thread">
                            <h3>No replies yet</h3>
                            <p>Send the first support reply below and the thread will stay here.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <form class="admin-support-composer" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="admin_support_chat_reply">
                    <input type="hidden" name="conversation_id" value="<?= h((string) $selected['id']) ?>">
                    <input type="hidden" name="return_tab" value="<?= h($route) ?>">
                    <input type="hidden" name="return_status" value="<?= h($status) ?>">
                    <input type="hidden" name="return_q" value="<?= h($query) ?>">
                    <input type="hidden" name="return_filter" value="<?= h($filter) ?>">
                    <textarea name="body" rows="3" maxlength="2000" placeholder="Reply as Vibely Support" required></textarea>
                    <button type="submit">Send</button>
                </form>
            <?php else: ?>
                <div class="admin-support-empty thread">
                    <h3>Select a support chat</h3>
                    <p>Pick a conversation from the inbox list to read the thread, reply, and open the user profile.</p>
                </div>
            <?php endif; ?>
        </article>

        <aside class="admin-panel admin-support-side-panel">
            <?php if ($selected && $selectedUser): ?>
                <?php
                $subscription = is_array($selectedUser['subscription'] ?? null) ? $selectedUser['subscription'] : null;
                $premiumLabel = $subscription['plan_name'] ?? 'Free';
                $moderationNotes = array_slice((array) ($selectedUser['moderation_logs'] ?? []), 0, 3);
                ?>
                <div class="admin-support-side-head">
                    <a class="admin-support-user-link large" href="<?= h(panel_page_url($route, $profileParams)) ?>">
                        <?php if (!empty($selected['avatar_path'])): ?>
                            <img class="admin-avatar-img large" src="<?= h(upload_url((string) $selected['avatar_path'])) ?>" alt="User avatar">
                        <?php else: ?>
                            <span class="admin-support-avatar-fallback large"><?= h(panel_initials((string) $userLabel)) ?></span>
                        <?php endif; ?>
                    </a>
                    <div>
                        <a class="admin-support-thread-name" href="<?= h(panel_page_url($route, $profileParams)) ?>"><?= h($userLabel) ?></a>
                        <span><?= h((string) ($selectedUser['phone'] ?: $selectedUser['email'] ?: ('User #' . $selected['user_id']))) ?></span>
                    </div>
                </div>

                <div class="admin-support-side-section">
                    <h3>User summary</h3>
                    <dl>
                        <div><dt>Status</dt><dd><?= panel_user_state_indicator((string) ($selectedUser['account_status'] ?: 'unknown'), 'status') ?></dd></div>
                        <div><dt>Verification</dt><dd><?= panel_user_state_indicator(!empty($selectedUser['is_verified']) ? 'Verified' : 'Unverified', 'verification') ?></dd></div>
                        <div><dt>Premium</dt><dd><?= panel_user_state_indicator((string) $premiumLabel, 'premium') ?></dd></div>
                        <div><dt>Joined</dt><dd><?= h(panel_date($selectedUser['created_at'] ?? null)) ?></dd></div>
                        <div><dt>Last active</dt><dd><?= h(panel_time($selectedUser['last_device_seen_at'] ?? $selectedUser['updated_at'] ?? $selectedUser['created_at'] ?? null)) ?></dd></div>
                    </dl>
                </div>

                <div class="admin-support-side-section">
                    <h3>Contact</h3>
                    <dl>
                        <div><dt>Email</dt><dd><?= h($selectedUser['email'] ?: '-') ?></dd></div>
                        <div><dt>Phone</dt><dd><?= h($selectedUser['phone'] ?: '-') ?></dd></div>
                        <div><dt>City</dt><dd><?= h($selectedUser['city'] ?: '-') ?></dd></div>
                        <div><dt>Interests</dt><dd><?= h(implode(', ', json_list($selectedUser['interests_json'] ?? null)) ?: '-') ?></dd></div>
                    </dl>
                </div>

                <div class="admin-support-side-section">
                    <h3>Support details</h3>
                    <dl>
                        <div><dt>Conversation</dt><dd><?= panel_user_state_indicator((string) ($selected['status'] ?: 'open'), 'support') ?></dd></div>
                        <div><dt>Unread from user</dt><dd><?= h((string) array_sum(array_map(fn (array $row): int => (string) $row['sender_type'] === 'user' && empty($row['read_at']) ? 1 : 0, $messages))) ?></dd></div>
                        <div><dt>Messages</dt><dd><?= h((string) count($messages)) ?></dd></div>
                        <div><dt>Member since</dt><dd><?= h(panel_date($selectedUser['created_at'] ?? null)) ?></dd></div>
                    </dl>
                </div>

                <div class="admin-support-side-section">
                    <h3>Notes</h3>
                    <?php if ($moderationNotes): ?>
                        <?php foreach ($moderationNotes as $note): ?>
                            <article class="admin-support-note">
                                <strong><?= h(ucwords(strtolower((string) ($note['action_type'] ?? 'Update')))) ?></strong>
                                <p><?= h((string) ($note['details'] ?: $note['reason'] ?: 'Moderation note logged.')) ?></p>
                                <span><?= h(panel_time($note['created_at'] ?? null)) ?></span>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="admin-support-note-empty">No internal moderation notes yet.</p>
                    <?php endif; ?>
                </div>

                <div class="admin-support-side-section">
                    <h3>Quick actions</h3>
                    <div class="admin-support-quick-actions">
                        <a class="admin-support-mini-link primary" href="<?= h(panel_page_url($route, $profileParams)) ?>">Open profile</a>
                        <a class="admin-support-mini-link" href="<?= h(panel_page_url('user', ['id' => (int) $selected['user_id']])) ?>">Open user page</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="admin-support-empty side">
                    <h3>User details</h3>
                    <p>Select a conversation to see support details, quick actions, and the full profile shortcut.</p>
                </div>
            <?php endif; ?>
        </aside>
    </div>
    <?= $profileUser ? panel_support_profile_modal($route, $profileUser, $stateParams) : '' ?>
    <?php
}

function panel_support_profile_modal(string $route, array $user, array $stateParams): string
{
    $photos = (array) ($user['photos'] ?? []);
    $gallery = '';

    if ($photos) {
        $hero = $photos[0];
        $gallery .= '<div class="admin-support-profile-gallery">';
        $gallery .= panel_photo_image($hero, 'Profile photo', 'admin-support-profile-hero');
        if (count($photos) > 1) {
            $gallery .= '<div class="admin-support-profile-thumbs">';
            foreach (array_slice($photos, 1, 5) as $photo) {
                $gallery .= panel_photo_image($photo);
            }
            $gallery .= '</div>';
        }
        $gallery .= '</div>';
    } else {
        $gallery .= '<div class="admin-support-profile-gallery empty"><span>' . h(panel_initials((string) ($user['name'] ?: $user['email'] ?: 'U'))) . '</span></div>';
    }

    $displayName = (string) ($user['name'] ?: ($user['email'] ?: ('User #' . $user['id'])));
    $contact = (string) ($user['email'] ?: $user['phone'] ?: '-');
    $closeParams = $stateParams;
    unset($closeParams['profile']);
    $subscription = is_array($user['subscription'] ?? null) ? $user['subscription'] : null;
    $premiumLabel = $subscription['plan_name'] ?? 'Free';
    $interests = json_list($user['interests_json'] ?? null);

    $meta = [
        'Phone' => (string) ($user['phone'] ?: '-'),
        'Email' => (string) ($user['email'] ?: '-'),
        'Gender' => (string) ($user['gender'] ?: '-'),
        'Age' => (string) ($user['age'] ?: '-'),
        'City' => (string) ($user['city'] ?: '-'),
        'Joined' => panel_date($user['created_at'] ?? null),
        'Premium' => $premiumLabel,
        'Verification' => !empty($user['is_verified']) ? 'Verified' : 'Unverified',
        'Last active' => panel_time($user['last_device_seen_at'] ?? $user['updated_at'] ?? $user['created_at'] ?? null),
    ];

    $html = '<section class="admin-support-profile-overlay" aria-modal="true" role="dialog">';
    $html .= '<div class="admin-support-profile-card">';
    $html .= '<a class="admin-support-profile-close" href="' . h(panel_page_url($route, $closeParams)) . '" aria-label="Close profile">×</a>';
    $html .= $gallery;
    $html .= '<div class="admin-support-profile-copy">';
    $html .= '<p>Member profile</p><h2>' . h($displayName) . '</h2><span>' . h($contact) . '</span>';
    $html .= '<div class="admin-support-profile-badges">'
        . panel_user_state_indicator((string) ($user['account_status'] ?: 'unknown'), 'status')
        . panel_user_state_indicator(!empty($user['is_verified']) ? 'Verified' : 'Unverified', 'verification')
        . panel_user_state_indicator((string) $premiumLabel, 'premium')
        . '</div>';
    $html .= '<dl class="admin-support-profile-meta">';
    foreach ($meta as $label => $value) {
        $html .= '<div><dt>' . h($label) . '</dt><dd>' . h($value) . '</dd></div>';
    }
    $html .= '</dl>';
    $html .= '<div class="admin-support-profile-sections">';
    $html .= '<article><h3>Bio</h3><p>' . h((string) ($user['bio'] ?: 'No bio added yet.')) . '</p></article>';
    $html .= '<article><h3>Interests</h3><p>' . h($interests ? implode(', ', $interests) : 'No interests added yet.') . '</p></article>';
    $html .= '</div>';
    $html .= '<div class="admin-support-profile-actions"><a class="admin-support-mini-link primary" href="' . h(panel_page_url('user', ['id' => (int) $user['id']])) . '">Open full user page</a></div>';
    $html .= '</div></div></section>';

    return $html;
}

function panel_account_requests_page(array $admin): void
{
    panel_page_head('Account change requests', 'Locked profile field changes and account delete requests.');
    if (!table_exists('support_requests')) {
        echo '<article class="admin-panel"><h2>Migration required</h2><p>Run database/migrate_admin_phase9_support_requests.sql first.</p></article>';
        return;
    }
    $filters = panel_support_filters_from_request();
    $filters['types'] = ['change_name', 'change_city', 'change_dating_intention', 'account_delete'];
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = 30;
    [$rows, $total] = panel_fetch_support_requests($filters, $limit, ($page - 1) * $limit);
    ?>
    <div class="admin-dashboard-toolbar">
        <a href="<?= h(panel_page_url('support-requests')) ?>">All support</a>
        <a class="active" href="<?= h(panel_page_url('account-requests')) ?>">Account changes</a>
        <a href="<?= h(panel_page_url('appeals')) ?>">Appeals</a>
    </div>
    <?= panel_support_filter_form('account-requests', $filters) ?>
    <?= panel_support_requests_table($rows, $admin) ?>
    <?= panel_support_pagination('account-requests', $filters, $page, $limit, $total, 'requests') ?>
    <?php
}

function panel_appeals_page(array $admin): void
{
    panel_page_head('Suspension appeals', 'Review requests from suspended users who want another look.');
    if (!table_exists('support_requests')) {
        echo '<article class="admin-panel"><h2>Migration required</h2><p>Run database/migrate_admin_phase9_support_requests.sql first.</p></article>';
        return;
    }
    $filters = panel_support_filters_from_request();
    $filters['types'] = ['suspension_appeal'];
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = 30;
    [$rows, $total] = panel_fetch_support_requests($filters, $limit, ($page - 1) * $limit);
    ?>
    <div class="admin-dashboard-toolbar">
        <a href="<?= h(panel_page_url('support-requests')) ?>">All support</a>
        <a href="<?= h(panel_page_url('account-requests')) ?>">Account changes</a>
        <a class="active" href="<?= h(panel_page_url('appeals')) ?>">Appeals</a>
    </div>
    <?= panel_support_filter_form('appeals', $filters) ?>
    <?= panel_support_requests_table($rows, $admin) ?>
    <?= panel_support_pagination('appeals', $filters, $page, $limit, $total, 'appeals') ?>
    <?php
}

function panel_support_request_page(array $admin): void
{
    $requestId = (int) ($_GET['id'] ?? 0);
    $request = panel_fetch_support_request_detail($requestId);
    if (!$request) {
        panel_page_head('Support request not found', 'This support request does not exist or the migration has not been run.');
        echo '<article class="admin-panel"><a class="admin-panel-link" href="' . h(panel_page_url('support-requests')) . '">Back to support</a></article>';
        return;
    }
    panel_page_head('Support request #' . $requestId, 'Review context, update status, approve locked field changes, or escalate safely.');
    ?>
    <div class="admin-detail-layout support-detail-layout">
        <article class="admin-panel wide">
            <div class="admin-report-title-row"><div><?= panel_badge(panel_support_type_label($request['request_type'])) ?><?= panel_badge($request['status']) ?><?= panel_badge($request['priority']) ?></div><a href="<?= h(panel_page_url('support-requests')) ?>">Back to support</a></div>
            <h2><?= h($request['subject']) ?></h2>
            <p><?= h($request['message'] ?: 'No message was provided.') ?></p>
            <dl class="admin-evidence-list">
                <div><dt>Current value</dt><dd><?= h($request['current_value'] ?: '-') ?></dd></div>
                <div><dt>Requested value</dt><dd><?= h($request['requested_value'] ?: '-') ?></dd></div>
                <div><dt>Created</dt><dd><?= h(panel_time($request['created_at'])) ?></dd></div>
                <div><dt>Updated</dt><dd><?= h(panel_time($request['updated_at'])) ?></dd></div>
            </dl>
        </article>
        <article class="admin-panel">
            <h2>User summary</h2>
            <?php if (!empty($request['user_id'])): ?>
                <p><b><?= h($request['name'] ?: $request['email'] ?: 'User #' . $request['user_id']) ?></b></p>
                <p><?= h($request['email'] ?: '-') ?></p><p><?= h($request['phone'] ?: '-') ?></p><p><?= panel_badge($request['account_status'] ?: 'unknown') ?></p>
                <a class="admin-panel-link" href="<?= h(panel_page_url('user', ['id' => (int) $request['user_id']])) ?>">Open user</a>
            <?php else: ?><p>No linked Vibely user.</p><?php endif; ?>
        </article>
        <article class="admin-panel">
            <h2>Status actions</h2>
            <div class="admin-action-row support-actions"><?= panel_support_status_form($requestId, 'open', 'Mark Open') ?><?= panel_support_status_form($requestId, 'waiting_user', 'Waiting User') ?><?= panel_support_status_form($requestId, 'resolved', 'Resolve') ?><?= panel_support_status_form($requestId, 'rejected', 'Reject') ?><?= panel_support_escalate_form($requestId) ?></div>
        </article>
        <article class="admin-panel">
            <h2>Internal note</h2>
            <form class="admin-stack-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="admin_support_note"><input type="hidden" name="request_id" value="<?= h((string) $requestId) ?>"><textarea name="admin_note" placeholder="Internal note"><?= h((string) ($request['admin_note'] ?? '')) ?></textarea><button type="submit">Save note</button></form>
        </article>
        <article class="admin-panel wide"><h2>Request-specific action</h2><?= panel_support_specific_action($request, $admin) ?></article>
        <article class="admin-panel"><h2>Related context</h2><?= panel_support_related_context($request) ?></article>
        <article class="admin-panel wide"><h2>Request history</h2><?= panel_log_feed(panel_fetch_support_request_logs($requestId), 'action') ?></article>
    </div>
    <?php
}

function panel_support_filters_from_request(): array
{
    $status = (string) ($_GET['status'] ?? '');
    $type = (string) ($_GET['type'] ?? '');
    $priority = (string) ($_GET['priority'] ?? '');
    return [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'status' => in_array($status, ['new', 'open', 'waiting_user', 'resolved', 'rejected', 'escalated'], true) ? $status : '',
        'type' => array_key_exists($type, panel_support_request_types()) ? $type : '',
        'priority' => in_array($priority, ['low', 'medium', 'high', 'urgent'], true) ? $priority : '',
        'date' => array_key_exists((string) ($_GET['date'] ?? '30d'), panel_admin_date_filters()) ? (string) ($_GET['date'] ?? '30d') : '30d',
        'sort' => in_array($_GET['sort'] ?? '', ['newest', 'oldest'], true) ? (string) $_GET['sort'] : 'newest',
        'types' => [],
    ];
}

function panel_support_request_types(): array
{
    return [
        'general_support' => 'General support',
        'change_name' => 'Change name request',
        'change_city' => 'Change city/location request',
        'change_dating_intention' => 'Change dating intention request',
        'account_delete' => 'Account delete request',
        'suspension_appeal' => 'Suspension appeal',
        'payment_issue' => 'Payment issue',
        'safety_report_issue' => 'Safety/report issue',
    ];
}

function panel_support_type_label(string $type): string
{
    return panel_support_request_types()[$type] ?? ucwords(str_replace('_', ' ', $type));
}

function panel_support_filter_form(string $page, array $filters): string
{
    $html = '<form class="admin-filter-bar admin-filter-grid support-filter-grid" method="get" action="' . h(panel_page_url($page)) . '">';
    $html .= '<input type="search" name="q" value="' . h($filters['q']) . '" placeholder="Request ID, user, email, phone, subject">';
    if (empty($filters['types'])) {
        $html .= '<select name="type"><option value="">Any type</option>';
        foreach (panel_support_request_types() as $value => $label) {
            $html .= '<option value="' . h($value) . '"' . selected($filters['type'], $value) . '>' . h($label) . '</option>';
        }
        $html .= '</select>';
    }
    $html .= '<select name="status"><option value="">Any status</option>';
    foreach (['new' => 'New', 'open' => 'Open', 'waiting_user' => 'Waiting user', 'resolved' => 'Resolved', 'rejected' => 'Rejected', 'escalated' => 'Escalated'] as $value => $label) {
        $html .= '<option value="' . h($value) . '"' . selected($filters['status'], $value) . '>' . h($label) . '</option>';
    }
    $html .= '</select><select name="priority"><option value="">Any priority</option>';
    foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label) {
        $html .= '<option value="' . h($value) . '"' . selected($filters['priority'], $value) . '>' . h($label) . '</option>';
    }
    $html .= '</select><select name="date">';
    foreach (panel_admin_date_filters() as $value => $label) {
        $html .= '<option value="' . h($value) . '"' . selected($filters['date'], $value) . '>' . h($label) . '</option>';
    }
    $html .= '</select><select name="sort"><option value="newest"' . selected($filters['sort'], 'newest') . '>Newest</option><option value="oldest"' . selected($filters['sort'], 'oldest') . '>Oldest</option></select><button type="submit">Filter</button><a class="admin-clear-link" href="' . h(panel_page_url($page)) . '">Clear</a></form>';
    return $html;
}

function panel_fetch_support_requests(array $filters, int $limit = 100, int $offset = 0): array
{
    if (!table_exists('support_requests')) {
        return [[], 0];
    }
    $where = [panel_admin_date_condition('support_requests.created_at', $filters['date'] ?? '30d')];
    $params = [];
    if (($filters['status'] ?? '') !== '') {
        $where[] = 'support_requests.status = ?';
        $params[] = $filters['status'];
    }
    if (($filters['priority'] ?? '') !== '') {
        $where[] = 'support_requests.priority = ?';
        $params[] = $filters['priority'];
    }
    if (($filters['type'] ?? '') !== '') {
        $where[] = 'support_requests.request_type = ?';
        $params[] = $filters['type'];
    }
    if (!empty($filters['types'])) {
        $where[] = 'support_requests.request_type IN (' . implode(',', array_fill(0, count($filters['types']), '?')) . ')';
        array_push($params, ...$filters['types']);
    }
    if (($filters['q'] ?? '') !== '') {
        $like = '%' . $filters['q'] . '%';
        $where[] = '(CAST(support_requests.id AS CHAR) = ? OR support_requests.subject LIKE ? OR support_requests.message LIKE ? OR users.email LIKE ? OR users.phone LIKE ? OR profiles.name LIKE ?)';
        array_push($params, $filters['q'], $like, $like, $like, $like, $like);
    }
    $order = ($filters['sort'] ?? 'newest') === 'oldest' ? 'ASC' : 'DESC';
    $fromSql = ' FROM support_requests
         LEFT JOIN users ON users.id = support_requests.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         WHERE ' . implode(' AND ', $where);
    $total = (int) (fetch_one('SELECT COUNT(*) AS total' . $fromSql, $params)['total'] ?? 0);
    $rows = fetch_all(
        'SELECT support_requests.*, users.email, users.phone, users.account_status, profiles.name
         ' . $fromSql . '
         ORDER BY support_requests.updated_at ' . $order . ', support_requests.id ' . $order . '
         LIMIT ' . max(1, min(200, $limit)) . ' OFFSET ' . max(0, $offset),
        $params
    );
    return [$rows, $total];
}

function panel_support_pagination(string $pageName, array $filters, int $page, int $limit, int $total, string $label): string
{
    $params = array_filter($filters, function ($value, $key): bool {
        if ($key === 'types') {
            return false;
        }
        return $value !== '' && $value !== [];
    }, ARRAY_FILTER_USE_BOTH);
    $html = '<div class="admin-pagination"><span>' . h((string) $total) . ' ' . h($label) . '</span>';
    if ($page > 1) {
        $html .= '<a href="' . h(panel_page_url($pageName, $params + ['page' => $page - 1])) . '">Previous</a>';
    }
    if (($page * $limit) < $total) {
        $html .= '<a href="' . h(panel_page_url($pageName, $params + ['page' => $page + 1])) . '">Next</a>';
    }
    return $html . '</div>';
}

function panel_support_requests_table(array $rows, array $admin): string
{
    $html = '<div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>Request</th><th>User</th><th>Type</th><th>Subject</th><th>Status</th><th>Priority</th><th>Created</th><th>Updated</th><th>Action</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $user = $row['name'] ?: $row['email'] ?: (!empty($row['user_id']) ? 'User #' . $row['user_id'] : 'Unlinked');
        $html .= '<tr><td data-label="Request"><strong>#' . h((string) $row['id']) . '</strong></td><td data-label="User"><strong>' . h($user) . '</strong><br><small>' . h($row['email'] ?: $row['phone'] ?: '-') . '</small></td><td data-label="Type">' . h(panel_support_type_label((string) $row['request_type'])) . '</td><td data-label="Subject">' . h($row['subject']) . '<br><small>' . h(mb_strimwidth((string) ($row['message'] ?? ''), 0, 90, '...')) . '</small></td><td data-label="Status">' . panel_badge($row['status']) . '</td><td data-label="Priority">' . panel_badge($row['priority']) . '</td><td data-label="Created">' . h(panel_time($row['created_at'])) . '</td><td data-label="Updated">' . h(panel_time($row['updated_at'])) . '</td><td data-label="Action"><a href="' . h(panel_page_url('support-request', ['id' => (int) $row['id']])) . '">View</a></td></tr>';
    }
    return $html . ($rows ? '' : '<tr><td colspan="9">No support requests found.</td></tr>') . '</tbody></table></div>';
}

function panel_fetch_support_request_detail(int $requestId): ?array
{
    if ($requestId <= 0 || !table_exists('support_requests')) {
        return null;
    }
    return fetch_one(
        'SELECT support_requests.*, users.email, users.phone, users.account_status, profiles.name, profiles.city, profiles.dating_intention
         FROM support_requests
         LEFT JOIN users ON users.id = support_requests.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         WHERE support_requests.id = ?
         LIMIT 1',
        [$requestId]
    );
}

function panel_fetch_support_request_logs(int $requestId): array
{
    return table_exists('support_request_logs')
        ? fetch_all('SELECT * FROM support_request_logs WHERE request_id = ? ORDER BY created_at DESC LIMIT 50', [$requestId])
        : [];
}

function panel_support_status_form(int $requestId, string $status, string $label): string
{
    $needsReason = in_array($status, ['resolved', 'rejected'], true);
    return '<form method="post"' . ($needsReason ? ' data-confirm="' . h($label) . ' this request?"' : '') . '>' . csrf_field() . '<input type="hidden" name="action" value="admin_support_status"><input type="hidden" name="request_id" value="' . h((string) $requestId) . '">' . ($needsReason ? '<input class="admin-reason-input" name="admin_note" placeholder="Reason" required>' : '<input type="hidden" name="admin_note" value="">') . '<button name="status" value="' . h($status) . '" type="submit">' . h($label) . '</button></form>';
}

function panel_support_escalate_form(int $requestId): string
{
    return '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="admin_support_escalate"><input type="hidden" name="request_id" value="' . h((string) $requestId) . '"><input class="admin-reason-input" name="admin_note" placeholder="Escalation note"><button type="submit">Escalate</button></form>';
}

function panel_support_specific_action(array $request, array $admin): string
{
    $type = (string) $request['request_type'];
    $requestId = (int) $request['id'];
    if (in_array($type, ['change_name', 'change_city', 'change_dating_intention'], true)) {
        return '<form class="admin-stack-form" method="post" data-confirm="Approve this locked profile field change?">' . csrf_field() . '<input type="hidden" name="action" value="admin_support_approve_change"><input type="hidden" name="request_id" value="' . h((string) $requestId) . '"><p>Approve requested value: <b>' . h((string) ($request['requested_value'] ?? '')) . '</b></p><button type="submit">Approve change</button></form>';
    }
    if ($type === 'account_delete') {
        if (!panel_is_owner($admin)) {
            return '<p>Only owner admins can process account deletion. Escalate this request for owner review.</p>';
        }
        return '<form class="admin-stack-form" method="post" data-confirm="Delete this user account? This revokes app tokens and marks the account deleted.">' . csrf_field() . '<input type="hidden" name="action" value="admin_support_delete_account"><input type="hidden" name="request_id" value="' . h((string) $requestId) . '"><input name="admin_note" placeholder="Deletion reason" required><button type="submit">Process account deletion</button></form>';
    }
    if ($type === 'suspension_appeal' && !empty($request['user_id'])) {
        return '<p>Use the user profile page to unsuspend after reviewing the appeal evidence.</p><a class="admin-panel-link" href="' . h(panel_page_url('user', ['id' => (int) $request['user_id']])) . '">Open user moderation</a>';
    }
    return '<p>No special action is needed for this request type. Use status, notes, or escalation.</p>';
}

function panel_support_related_context(array $request): string
{
    $userId = (int) ($request['user_id'] ?? 0);
    if ($userId <= 0) {
        return '<p>No linked user context.</p>';
    }
    $html = '';
    if (($request['request_type'] ?? '') === 'payment_issue' && table_exists('payments')) {
        $payments = fetch_all('SELECT id, status, amount, txnid, created_at FROM payments WHERE user_id = ? ORDER BY created_at DESC LIMIT 5', [$userId]);
        $html .= '<h3>Recent payments</h3>' . panel_log_feed(array_map(fn (array $row): array => ['action' => 'Payment #' . $row['id'], 'status' => money_rupee((int) $row['amount']) . ' / ' . $row['status'] . ' / ' . ($row['txnid'] ?: '-'), 'created_at' => $row['created_at']], $payments), 'action');
    }
    if (($request['request_type'] ?? '') === 'safety_report_issue' && table_exists('reports')) {
        $reports = fetch_all('SELECT id, reason, status, created_at FROM reports WHERE reporter_user_id = ? OR reported_user_id = ? ORDER BY created_at DESC LIMIT 5', [$userId, $userId]);
        $html .= '<h3>Recent reports</h3>' . panel_log_feed(array_map(fn (array $row): array => ['action' => 'Report #' . $row['id'], 'status' => $row['reason'] . ' / ' . $row['status'], 'created_at' => $row['created_at']], $reports), 'action');
    }
    return $html !== '' ? $html : '<p>No extra context for this request type.</p>';
}

function panel_payments_page(array $admin, array $counts): void
{
    $filters = panel_payment_filters_from_request();
    $plans = panel_payment_plans();
    $summary = panel_payment_summary($filters);
    $payments = panel_fetch_payments($filters, 100);
    panel_page_head('Premium payments', 'Monitor PayU payments, gateway callbacks, manual reviews, and linked subscriptions.');
    ?>
    <div class="admin-stat-grid compact payment-summary-grid">
        <article class="admin-stat-card"><p>Revenue</p><strong><?= money_rupee((int) $summary['revenue']) ?></strong><span><?= h($filters['date_label']) ?></span></article>
        <article class="admin-stat-card"><p>Successful</p><strong><?= h((string) $summary['success']) ?></strong><span>Verified PayU payments</span></article>
        <article class="admin-stat-card"><p>Pending</p><strong><?= h((string) $summary['pending']) ?></strong><span>Awaiting callback</span></article>
        <article class="admin-stat-card"><p>Failed / cancelled</p><strong><?= h((string) $summary['failed']) ?></strong><span>Needs support if user asks</span></article>
    </div>
    <form class="admin-filter-bar admin-filter-grid payments-filter-grid" method="get" action="<?= h(panel_page_url('payments')) ?>">
        <input type="search" name="q" value="<?= h($filters['q']) ?>" placeholder="User, email, phone, payment ID, PayU txn">
        <select name="status">
            <option value="">Any status</option>
            <?php foreach (['pending' => 'Pending', 'success' => 'Success', 'failed' => 'Failed', 'refunded' => 'Refunded', 'cancelled' => 'Cancelled'] as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= selected($filters['status'], $value) ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="plan_id">
            <option value="">Any plan</option>
            <?php foreach ($plans as $plan): ?>
                <option value="<?= h((string) $plan['id']) ?>" <?= selected((string) $filters['plan_id'], (string) $plan['id']) ?>><?= h($plan['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="date">
            <?php foreach (panel_admin_date_filters() as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= selected($filters['date'], $value) ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="sort"><option value="newest" <?= selected($filters['sort'], 'newest') ?>>Newest</option><option value="oldest" <?= selected($filters['sort'], 'oldest') ?>>Oldest</option></select>
        <button type="submit">Filter payments</button>
        <a class="admin-clear-link" href="<?= h(panel_page_url('payments')) ?>">Clear</a>
    </form>
    <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>Payment</th><th>User</th><th>Plan</th><th>Amount</th><th>PayU reference</th><th>Status</th><th>Created</th><th>Updated</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($payments as $payment): ?><tr>
            <td data-label="Payment"><strong>#<?= h((string) $payment['id']) ?></strong><br><small><?= h($payment['gateway']) ?></small></td>
            <td data-label="User"><strong><?= h($payment['name'] ?: $payment['email'] ?: 'User #' . $payment['user_id']) ?></strong><br><small><?= h($payment['email'] ?: $payment['phone'] ?: '-') ?></small></td>
            <td data-label="Plan"><?= h($payment['plan_name'] ?: '-') ?><br><small><?= h($payment['plan_slug'] ?: '-') ?></small></td>
            <td data-label="Amount"><strong><?= money_rupee((int) $payment['amount']) ?></strong><br><small><?= h($payment['currency'] ?: 'INR') ?></small></td>
            <td data-label="PayU reference"><?= h($payment['txnid'] ?: '-') ?><br><small><?= h($payment['payu_mihpayid'] ?: 'No mihpayid') ?></small></td>
            <td data-label="Status"><?= panel_badge($payment['status']) ?><?= !empty($payment['manual_review_at']) ? panel_badge('manual review') : '' ?></td>
            <td data-label="Created"><?= h(panel_time($payment['created_at'])) ?></td>
            <td data-label="Updated"><?= h(panel_time($payment['updated_at'])) ?></td>
            <td data-label="Action"><a href="<?= h(panel_page_url('payment', ['id' => (int) $payment['id']])) ?>">View</a></td>
        </tr><?php endforeach; ?><?= $payments ? '' : '<tr><td colspan="9">No payments found for those filters.</td></tr>' ?>
    </tbody></table></div>
    <?php
}

function panel_payment_detail_page(array $admin): void
{
    $paymentId = (int) ($_GET['id'] ?? 0);
    $payment = panel_fetch_payment_detail($paymentId);
    if (!$payment) {
        panel_page_head('Payment not found', 'This payment does not exist or was removed.');
        echo '<article class="admin-panel"><a class="admin-panel-link" href="' . h(panel_page_url('payments')) . '">Back to payments</a></article>';
        return;
    }

    panel_page_head('Payment #' . $paymentId, 'Safe PayU payment details and linked subscription state.');
    $canMutate = panel_can($admin, 'payments');
    $adminColumns = panel_payment_admin_columns_available();
    ?>
    <div class="admin-detail-layout payment-detail-layout">
        <article class="admin-panel wide">
            <div class="admin-report-title-row"><div><?= panel_badge($payment['status']) ?><?= !empty($payment['manual_review_at']) ? panel_badge('manual review') : '' ?></div><a href="<?= h(panel_page_url('payments')) ?>">Back to payments</a></div>
            <h2><?= h($payment['plan_name'] ?: 'Unknown plan') ?></h2>
            <dl class="admin-evidence-list">
                <div><dt>Amount</dt><dd><?= money_rupee((int) $payment['amount']) ?> <?= h($payment['currency'] ?: 'INR') ?></dd></div>
                <div><dt>PayU txnid</dt><dd><?= h($payment['txnid'] ?: '-') ?></dd></div>
                <div><dt>PayU mihpayid</dt><dd><?= h($payment['payu_mihpayid'] ?: '-') ?></dd></div>
                <div><dt>Mode / bank ref</dt><dd><?= h(($payment['payment_mode'] ?: '-') . ' / ' . ($payment['bank_ref_num'] ?: '-')) ?></dd></div>
                <div><dt>Hash verified</dt><dd><?= h(((int) ($payment['hash_verified'] ?? 0) === 1) ? 'Yes' : 'No') ?></dd></div>
                <div><dt>Created</dt><dd><?= h(panel_time($payment['created_at'])) ?></dd></div>
                <div><dt>Updated</dt><dd><?= h(panel_time($payment['updated_at'])) ?></dd></div>
            </dl>
        </article>
        <article class="admin-panel">
            <h2>User summary</h2>
            <p><b><?= h($payment['name'] ?: $payment['email'] ?: 'User #' . $payment['user_id']) ?></b></p>
            <p><?= h($payment['email'] ?: '-') ?></p>
            <p><?= h($payment['phone'] ?: '-') ?></p>
            <a class="admin-panel-link" href="<?= h(panel_page_url('user', ['id' => (int) $payment['user_id']])) ?>">Open user</a>
        </article>
        <article class="admin-panel">
            <h2>Related subscription</h2>
            <?php if (!empty($payment['subscription_id'])): ?>
                <p><?= panel_badge($payment['subscription_status'] ?: 'unknown') ?></p>
                <p><?= h(panel_date($payment['subscription_start'])) ?> to <?= h(panel_date($payment['subscription_end'])) ?></p>
                <a class="admin-panel-link" href="<?= h(panel_page_url('subscription', ['id' => (int) $payment['subscription_id']])) ?>">Open subscription</a>
            <?php else: ?>
                <p>No subscription is linked to this payment yet.</p>
            <?php endif; ?>
        </article>
        <article class="admin-panel wide">
            <h2>Safe gateway metadata</h2>
            <div class="admin-json-grid">
                <div><h3>Request</h3><?= panel_safe_json_box($payment['request_payload_json'] ?? null) ?></div>
                <div><h3>Response</h3><?= panel_safe_json_box($payment['response_payload_json'] ?? null) ?></div>
            </div>
            <p class="admin-muted">Merchant key, salt, hashes, tokens, and secret-like fields are redacted.</p>
        </article>
        <article class="admin-panel">
            <h2>Admin note</h2>
            <?php if ($adminColumns && $canMutate): ?>
                <form class="admin-stack-form" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="admin_payment_note">
                    <input type="hidden" name="payment_id" value="<?= h((string) $paymentId) ?>">
                    <textarea name="admin_note" placeholder="Internal payment note"><?= h((string) ($payment['admin_note'] ?? '')) ?></textarea>
                    <button type="submit">Save note</button>
                </form>
            <?php else: ?>
                <p><?= h((string) ($payment['admin_note'] ?? 'No admin note.')) ?></p>
                <?= $adminColumns ? '' : '<p class="admin-muted">Run the Phase 7 payment migration to enable notes.</p>' ?>
            <?php endif; ?>
        </article>
        <article class="admin-panel">
            <h2>Manual review</h2>
            <?php if (!empty($payment['manual_review_at'])): ?>
                <p>Marked <?= h(panel_time($payment['manual_review_at'])) ?> by admin #<?= h((string) ($payment['manual_review_by'] ?? '-')) ?>.</p>
            <?php else: ?>
                <p>No manual review flag.</p>
            <?php endif; ?>
            <?php if ($adminColumns && $canMutate): ?>
                <form class="admin-stack-form" method="post" data-confirm="Mark this payment for manual review?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="admin_payment_review">
                    <input type="hidden" name="payment_id" value="<?= h((string) $paymentId) ?>">
                    <input name="admin_note" placeholder="Review reason" required>
                    <button type="submit">Mark for review</button>
                </form>
            <?php endif; ?>
            <p class="admin-muted">PayU recheck is not exposed here. Server callbacks and webhooks remain the source of truth.</p>
        </article>
        <article class="admin-panel wide">
            <h2>Payment logs</h2>
            <?= panel_log_feed(panel_fetch_payment_logs($paymentId), 'event_type') ?>
        </article>
        <article class="admin-panel wide">
            <h2>Webhook logs</h2>
            <?= panel_log_feed(panel_fetch_payment_webhook_logs($paymentId), 'event_type') ?>
        </article>
    </div>
    <?php
}

function panel_subscriptions_page(array $admin): void
{
    $filters = panel_subscription_filters_from_request();
    $plans = panel_payment_plans();
    $subscriptions = panel_fetch_subscriptions($filters, 100);
    panel_page_head('Subscriptions', 'Active, expired, cancelled, and complimentary premium access.');
    ?>
    <form class="admin-filter-bar admin-filter-grid subscriptions-filter-grid" method="get" action="<?= h(panel_page_url('subscriptions')) ?>">
        <input type="search" name="q" value="<?= h($filters['q']) ?>" placeholder="User, email, phone, subscription ID">
        <select name="status">
            <option value="">Any status</option>
            <?php foreach (['active' => 'Active', 'expired' => 'Expired', 'cancelled' => 'Cancelled', 'inactive' => 'Inactive'] as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= selected($filters['status'], $value) ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="plan_id">
            <option value="">Any plan</option>
            <?php foreach ($plans as $plan): ?>
                <option value="<?= h((string) $plan['id']) ?>" <?= selected((string) $filters['plan_id'], (string) $plan['id']) ?>><?= h($plan['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="date">
            <?php foreach (panel_admin_date_filters() as $value => $label): ?>
                <option value="<?= h($value) ?>" <?= selected($filters['date'], $value) ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="sort"><option value="newest" <?= selected($filters['sort'], 'newest') ?>>Newest</option><option value="oldest" <?= selected($filters['sort'], 'oldest') ?>>Oldest</option></select>
        <button type="submit">Filter subscriptions</button>
        <a class="admin-clear-link" href="<?= h(panel_page_url('subscriptions')) ?>">Clear</a>
    </form>
    <?php if (panel_is_owner($admin)): ?>
        <article class="admin-panel wide complimentary-panel">
            <h2>Owner complimentary premium</h2>
            <p>Use only for support corrections or controlled launch promotions. This creates a logged zero-amount internal payment record.</p>
            <?php if (panel_payment_admin_columns_available()): ?>
                <form class="admin-inline-form" method="post" data-confirm="Grant complimentary premium?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="admin_grant_complimentary_subscription">
                    <input type="number" name="user_id" min="1" placeholder="User ID" required>
                    <select name="plan_id" required>
                        <option value="">Choose plan</option>
                        <?php foreach ($plans as $plan): ?><option value="<?= h((string) $plan['id']) ?>"><?= h($plan['name']) ?></option><?php endforeach; ?>
                    </select>
                    <input type="number" name="duration_days" min="1" max="365" placeholder="Days">
                    <input name="reason" placeholder="Reason" required>
                    <button type="submit">Grant</button>
                </form>
            <?php else: ?>
                <p class="admin-muted">Run database/migrate_admin_phase7_payments.sql to enable complimentary grants.</p>
            <?php endif; ?>
        </article>
    <?php endif; ?>
    <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>Subscription</th><th>User</th><th>Plan</th><th>Dates</th><th>Status</th><th>Boosts / likes</th><th>Payment</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($subscriptions as $subscription): ?><tr>
            <td data-label="Subscription"><strong>#<?= h((string) $subscription['id']) ?></strong><br><small><?= h(panel_time($subscription['created_at'])) ?></small></td>
            <td data-label="User"><strong><?= h($subscription['name'] ?: $subscription['email'] ?: 'User #' . $subscription['user_id']) ?></strong><br><small><?= h($subscription['email'] ?: $subscription['phone'] ?: '-') ?></small></td>
            <td data-label="Plan"><?= h($subscription['plan_name'] ?: '-') ?><br><small><?= h($subscription['plan_slug'] ?: '-') ?></small></td>
            <td data-label="Dates"><?= h(panel_date($subscription['start_date'])) ?> - <?= h(panel_date($subscription['end_date'])) ?></td>
            <td data-label="Status"><?= panel_badge($subscription['computed_status']) ?></td>
            <td data-label="Boosts / likes"><?= h((string) ($subscription['boost_uses_remaining'] ?? 0)) ?> boosts<br><small><?= h($subscription['weekly_like_limit'] === null ? 'Unlimited/plan default' : ((string) $subscription['weekly_like_limit'] . ' weekly likes')) ?></small></td>
            <td data-label="Payment"><a href="<?= h(panel_page_url('payment', ['id' => (int) $subscription['payment_id']])) ?>">#<?= h((string) $subscription['payment_id']) ?></a><br><small><?= panel_badge($subscription['payment_status'] ?: 'unknown') ?></small></td>
            <td data-label="Action"><a href="<?= h(panel_page_url('subscription', ['id' => (int) $subscription['id']])) ?>">View</a></td>
        </tr><?php endforeach; ?><?= $subscriptions ? '' : '<tr><td colspan="8">No subscriptions found for those filters.</td></tr>' ?>
    </tbody></table></div>
    <?php
}

function panel_subscription_detail_page(array $admin): void
{
    $subscriptionId = (int) ($_GET['id'] ?? 0);
    $subscription = panel_fetch_subscription_detail($subscriptionId);
    if (!$subscription) {
        panel_page_head('Subscription not found', 'This subscription does not exist or was removed.');
        echo '<article class="admin-panel"><a class="admin-panel-link" href="' . h(panel_page_url('subscriptions')) . '">Back to subscriptions</a></article>';
        return;
    }
    panel_page_head('Subscription #' . $subscriptionId, 'Premium access, payment link, and owner controls.');
    $canMutate = panel_can($admin, 'subscriptions');
    ?>
    <div class="admin-detail-layout subscription-detail-layout">
        <article class="admin-panel wide">
            <div class="admin-report-title-row"><div><?= panel_badge($subscription['computed_status']) ?></div><a href="<?= h(panel_page_url('subscriptions')) ?>">Back to subscriptions</a></div>
            <h2><?= h($subscription['plan_name'] ?: 'Unknown plan') ?></h2>
            <dl class="admin-evidence-list">
                <div><dt>User</dt><dd><?= h($subscription['name'] ?: $subscription['email'] ?: 'User #' . $subscription['user_id']) ?></dd></div>
                <div><dt>Start date</dt><dd><?= h(panel_time($subscription['start_date'])) ?></dd></div>
                <div><dt>Expiry date</dt><dd><?= h(panel_time($subscription['end_date'])) ?></dd></div>
                <div><dt>Auto renew</dt><dd><?= ((int) ($subscription['auto_renew'] ?? 0) === 1) ? 'Yes' : 'No' ?></dd></div>
                <div><dt>Boosts remaining</dt><dd><?= h((string) ($subscription['boost_uses_remaining'] ?? 0)) ?></dd></div>
                <div><dt>Weekly likes</dt><dd><?= h($subscription['weekly_like_limit'] === null ? 'Plan default / unlimited' : (string) $subscription['weekly_like_limit']) ?></dd></div>
            </dl>
        </article>
        <article class="admin-panel">
            <h2>User</h2>
            <p><b><?= h($subscription['name'] ?: 'No profile name') ?></b></p>
            <p><?= h($subscription['email'] ?: '-') ?></p>
            <p><?= h($subscription['phone'] ?: '-') ?></p>
            <a class="admin-panel-link" href="<?= h(panel_page_url('user', ['id' => (int) $subscription['user_id']])) ?>">Open user</a>
        </article>
        <article class="admin-panel">
            <h2>Payment</h2>
            <p><?= panel_badge($subscription['payment_status'] ?: 'unknown') ?></p>
            <p><?= money_rupee((int) ($subscription['amount'] ?? 0)) ?> <?= h($subscription['currency'] ?: 'INR') ?></p>
            <p><?= h($subscription['txnid'] ?: '-') ?></p>
            <a class="admin-panel-link" href="<?= h(panel_page_url('payment', ['id' => (int) $subscription['payment_id']])) ?>">Open payment</a>
        </article>
        <article class="admin-panel">
            <h2>Status control</h2>
            <?php if ($canMutate): ?>
                <form class="admin-stack-form" method="post" data-confirm="Update subscription status?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="admin_subscription_status">
                    <input type="hidden" name="subscription_id" value="<?= h((string) $subscriptionId) ?>">
                    <select name="status">
                        <?php foreach (['active' => 'Active', 'expired' => 'Expired', 'cancelled' => 'Cancelled', 'inactive' => 'Inactive'] as $value => $label): ?>
                            <option value="<?= h($value) ?>" <?= selected((string) $subscription['status'], $value) ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Update status</button>
                </form>
            <?php else: ?>
                <p>You have read-only access.</p>
            <?php endif; ?>
        </article>
        <article class="admin-panel">
            <h2>Admin note</h2>
            <?php if (panel_subscription_admin_note_available() && $canMutate): ?>
                <form class="admin-stack-form" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="admin_subscription_note">
                    <input type="hidden" name="subscription_id" value="<?= h((string) $subscriptionId) ?>">
                    <textarea name="admin_note" placeholder="Internal subscription note"><?= h((string) ($subscription['admin_note'] ?? '')) ?></textarea>
                    <button type="submit">Save note</button>
                </form>
            <?php else: ?>
                <p><?= h((string) ($subscription['admin_note'] ?? 'No admin note.')) ?></p>
            <?php endif; ?>
        </article>
        <article class="admin-panel wide">
            <h2>Recent subscription logs</h2>
            <?= panel_log_feed(panel_fetch_subscription_logs($subscriptionId), 'action_type') ?>
        </article>
    </div>
    <?php
}

function panel_admin_date_filters(): array
{
    return [
        '30d' => 'Last 30 days',
        'today' => 'Today',
        '7d' => 'Last 7 days',
        'all' => 'All time',
    ];
}

function panel_admin_date_condition(string $column, string $range): string
{
    switch ($range) {
        case 'today':
            return 'DATE(' . $column . ') = CURDATE()';
        case '7d':
            return $column . ' >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
        case 'all':
            return '1=1';
        default:
            return $column . ' >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
    }
}

function panel_payment_filters_from_request(): array
{
    $date = (string) ($_GET['date'] ?? '30d');
    if (!array_key_exists($date, panel_admin_date_filters())) {
        $date = '30d';
    }
    $status = (string) ($_GET['status'] ?? '');
    if ($status !== '' && !in_array($status, ['pending', 'success', 'failed', 'refunded', 'cancelled'], true)) {
        $status = '';
    }
    $sort = (string) ($_GET['sort'] ?? 'newest');
    if (!in_array($sort, ['newest', 'oldest'], true)) {
        $sort = 'newest';
    }

    return [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'status' => $status,
        'plan_id' => max(0, (int) ($_GET['plan_id'] ?? 0)),
        'date' => $date,
        'date_label' => panel_admin_date_filters()[$date],
        'sort' => $sort,
    ];
}

function panel_subscription_filters_from_request(): array
{
    $filters = panel_payment_filters_from_request();
    $status = (string) ($_GET['status'] ?? '');
    if ($status !== '' && !in_array($status, ['active', 'expired', 'cancelled', 'inactive'], true)) {
        $status = '';
    }
    $filters['status'] = $status;

    return $filters;
}

function panel_payment_plans(): array
{
    if (!table_exists('subscription_plans')) {
        return [];
    }

    return fetch_all('SELECT id, slug, name, duration_days, currency FROM subscription_plans ORDER BY is_active DESC, price_inr ASC, id ASC');
}

function panel_payment_where(array $filters, array &$params): string
{
    $where = [panel_admin_date_condition('payments.created_at', $filters['date'])];
    if ($filters['status'] !== '') {
        $where[] = 'payments.status = ?';
        $params[] = $filters['status'];
    }
    if ((int) $filters['plan_id'] > 0) {
        $where[] = 'payments.plan_id = ?';
        $params[] = (int) $filters['plan_id'];
    }
    if ($filters['q'] !== '') {
        $like = '%' . $filters['q'] . '%';
        $where[] = '(CAST(payments.id AS CHAR) = ? OR CAST(payments.user_id AS CHAR) = ? OR payments.txnid LIKE ? OR payments.payu_mihpayid LIKE ? OR users.email LIKE ? OR users.phone LIKE ? OR profiles.name LIKE ?)';
        array_push($params, $filters['q'], $filters['q'], $like, $like, $like, $like, $like);
    }

    return implode(' AND ', $where);
}

function panel_fetch_payments(array $filters, int $limit = 100): array
{
    if (!table_exists('payments')) {
        return [];
    }
    $params = [];
    $where = panel_payment_where($filters, $params);
    $order = $filters['sort'] === 'oldest' ? 'ASC' : 'DESC';

    return fetch_all(
        'SELECT payments.*, profiles.name, users.email, users.phone, subscription_plans.name AS plan_name, subscription_plans.slug AS plan_slug
         FROM payments
         INNER JOIN users ON users.id = payments.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN subscription_plans ON subscription_plans.id = payments.plan_id
         WHERE ' . $where . '
         ORDER BY payments.created_at ' . $order . ', payments.id ' . $order . '
         LIMIT ' . max(1, min(200, $limit)),
        $params
    );
}

function panel_payment_summary(array $filters): array
{
    if (!table_exists('payments')) {
        return ['revenue' => 0, 'success' => 0, 'pending' => 0, 'failed' => 0];
    }
    $summaryFilters = $filters;
    $summaryFilters['status'] = '';
    $params = [];
    $where = panel_payment_where($summaryFilters, $params);
    $row = fetch_one(
        'SELECT
            COALESCE(SUM(CASE WHEN payments.status = "success" THEN payments.amount ELSE 0 END), 0) AS revenue,
            SUM(CASE WHEN payments.status = "success" THEN 1 ELSE 0 END) AS success_count,
            SUM(CASE WHEN payments.status = "pending" THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN payments.status IN ("failed", "cancelled", "refunded") THEN 1 ELSE 0 END) AS failed_count
         FROM payments
         INNER JOIN users ON users.id = payments.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN subscription_plans ON subscription_plans.id = payments.plan_id
         WHERE ' . $where,
        $params
    ) ?: [];

    return [
        'revenue' => (int) ($row['revenue'] ?? 0),
        'success' => (int) ($row['success_count'] ?? 0),
        'pending' => (int) ($row['pending_count'] ?? 0),
        'failed' => (int) ($row['failed_count'] ?? 0),
    ];
}

function panel_fetch_payment_detail(int $paymentId): ?array
{
    if ($paymentId <= 0 || !table_exists('payments')) {
        return null;
    }

    return fetch_one(
        'SELECT payments.*, profiles.name, users.email, users.phone,
                subscription_plans.name AS plan_name, subscription_plans.slug AS plan_slug,
                user_subscriptions.id AS subscription_id, user_subscriptions.status AS subscription_status,
                user_subscriptions.start_date AS subscription_start, user_subscriptions.end_date AS subscription_end
         FROM payments
         INNER JOIN users ON users.id = payments.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN subscription_plans ON subscription_plans.id = payments.plan_id
         LEFT JOIN user_subscriptions ON user_subscriptions.payment_id = payments.id
         WHERE payments.id = ?
         LIMIT 1',
        [$paymentId]
    );
}

function panel_subscription_where(array $filters, array &$params): string
{
    $where = [panel_admin_date_condition('user_subscriptions.created_at', $filters['date'])];
    if ($filters['status'] === 'active') {
        $where[] = 'user_subscriptions.status = "active" AND user_subscriptions.end_date >= NOW()';
    } elseif ($filters['status'] === 'expired') {
        $where[] = '(user_subscriptions.status = "expired" OR (user_subscriptions.status = "active" AND user_subscriptions.end_date < NOW()))';
    } elseif ($filters['status'] !== '') {
        $where[] = 'user_subscriptions.status = ?';
        $params[] = $filters['status'];
    }
    if ((int) $filters['plan_id'] > 0) {
        $where[] = 'user_subscriptions.plan_id = ?';
        $params[] = (int) $filters['plan_id'];
    }
    if ($filters['q'] !== '') {
        $like = '%' . $filters['q'] . '%';
        $where[] = '(CAST(user_subscriptions.id AS CHAR) = ? OR CAST(user_subscriptions.user_id AS CHAR) = ? OR users.email LIKE ? OR users.phone LIKE ? OR profiles.name LIKE ?)';
        array_push($params, $filters['q'], $filters['q'], $like, $like, $like);
    }

    return implode(' AND ', $where);
}

function panel_fetch_subscriptions(array $filters, int $limit = 100): array
{
    if (!table_exists('user_subscriptions')) {
        return [];
    }
    $params = [];
    $where = panel_subscription_where($filters, $params);
    $order = $filters['sort'] === 'oldest' ? 'ASC' : 'DESC';

    return fetch_all(
        'SELECT user_subscriptions.*,
                CASE WHEN user_subscriptions.status = "active" AND user_subscriptions.end_date < NOW() THEN "expired" ELSE user_subscriptions.status END AS computed_status,
                profiles.name, users.email, users.phone,
                subscription_plans.name AS plan_name, subscription_plans.slug AS plan_slug,
                payments.status AS payment_status, payments.amount, payments.currency, payments.txnid
         FROM user_subscriptions
         INNER JOIN users ON users.id = user_subscriptions.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN subscription_plans ON subscription_plans.id = user_subscriptions.plan_id
         LEFT JOIN payments ON payments.id = user_subscriptions.payment_id
         WHERE ' . $where . '
         ORDER BY user_subscriptions.created_at ' . $order . ', user_subscriptions.id ' . $order . '
         LIMIT ' . max(1, min(200, $limit)),
        $params
    );
}

function panel_fetch_subscription_detail(int $subscriptionId): ?array
{
    if ($subscriptionId <= 0 || !table_exists('user_subscriptions')) {
        return null;
    }

    return fetch_one(
        'SELECT user_subscriptions.*,
                CASE WHEN user_subscriptions.status = "active" AND user_subscriptions.end_date < NOW() THEN "expired" ELSE user_subscriptions.status END AS computed_status,
                profiles.name, users.email, users.phone,
                subscription_plans.name AS plan_name, subscription_plans.slug AS plan_slug,
                payments.status AS payment_status, payments.amount, payments.currency, payments.txnid
         FROM user_subscriptions
         INNER JOIN users ON users.id = user_subscriptions.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN subscription_plans ON subscription_plans.id = user_subscriptions.plan_id
         LEFT JOIN payments ON payments.id = user_subscriptions.payment_id
         WHERE user_subscriptions.id = ?
         LIMIT 1',
        [$subscriptionId]
    );
}

function panel_payment_admin_columns_available(): bool
{
    return table_exists('payments')
        && column_exists('payments', 'admin_note')
        && column_exists('payments', 'manual_review_at')
        && column_exists('payments', 'manual_review_by')
        && panel_subscription_admin_note_available();
}

function panel_subscription_admin_note_available(): bool
{
    return table_exists('user_subscriptions') && column_exists('user_subscriptions', 'admin_note');
}

function panel_safe_json_box(?string $json): string
{
    if (!$json) {
        return '<pre class="admin-json-box">No metadata stored.</pre>';
    }
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return '<pre class="admin-json-box">Stored metadata is not valid JSON.</pre>';
    }
    $redacted = panel_redact_sensitive_metadata($decoded);
    $pretty = json_encode($redacted, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    return '<pre class="admin-json-box">' . h($pretty ?: '{}') . '</pre>';
}

function panel_redact_sensitive_metadata(array $payload): array
{
    $safe = [];
    foreach ($payload as $key => $value) {
        $lower = strtolower((string) $key);
        if (str_contains($lower, 'salt') || str_contains($lower, 'secret') || str_contains($lower, 'password') || str_contains($lower, 'token') || str_contains($lower, 'hash') || $lower === 'key' || str_ends_with($lower, '_key')) {
            $safe[$key] = '[redacted]';
            continue;
        }
        $safe[$key] = is_array($value) ? panel_redact_sensitive_metadata($value) : $value;
    }

    return $safe;
}

function panel_fetch_payment_logs(int $paymentId): array
{
    if (!table_exists('payment_logs')) {
        return [];
    }

    return fetch_all('SELECT * FROM payment_logs WHERE payment_id = ? ORDER BY created_at DESC LIMIT 25', [$paymentId]);
}

function panel_fetch_payment_webhook_logs(int $paymentId): array
{
    if (!table_exists('payment_webhook_logs')) {
        return [];
    }

    return fetch_all('SELECT * FROM payment_webhook_logs WHERE payment_id = ? ORDER BY created_at DESC LIMIT 25', [$paymentId]);
}

function panel_fetch_subscription_logs(int $subscriptionId): array
{
    if (!table_exists('admin_activity_logs')) {
        return [];
    }

    return fetch_all(
        'SELECT * FROM admin_activity_logs WHERE target_type = "subscription" AND target_id = ? ORDER BY created_at DESC LIMIT 25',
        [$subscriptionId]
    );
}

function panel_settings_page(array $admin): void
{
    panel_page_head('Settings', 'Safe operational controls and read-only integration status.');
    if (!panel_is_owner($admin)) {
        echo '<article class="admin-panel"><h2>Owner access required</h2><p>Settings can only be changed by owner admins.</p></article>';
        return;
    }
    $settings = panel_operational_settings();
    ?>
    <div class="admin-settings-layout">
        <form class="admin-panel wide" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="admin_update_settings">
            <h2>Operational settings</h2>
            <p>Only non-secret app controls are editable here. Payment, Firebase, database, and OAuth secrets stay server-side.</p>
            <div class="admin-settings-grid">
                <?php foreach ($settings as $key => $definition): ?>
                    <?php $value = app_setting($key); ?>
                    <article class="admin-setting-card">
                        <input type="hidden" name="settings_scope[]" value="<?= h($key) ?>">
                        <p><?= h($definition['label']) ?></p>
                        <span><?= h($definition['hint']) ?></span>
                        <?php if ($definition['type'] === 'bool'): ?>
                            <label class="admin-switch"><input type="checkbox" name="<?= h($key) ?>" value="1" <?= $value ? 'checked' : '' ?>><span></span></label>
                        <?php elseif ($definition['type'] === 'string'): ?>
                            <input name="<?= h($key) ?>" value="<?= h((string) $value) ?>">
                        <?php else: ?>
                            <input type="number" min="0" name="<?= h($key) ?>" value="<?= h((string) $value) ?>">
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <button class="admin-save-settings" type="submit">Save settings</button>
        </form>
        <article class="admin-panel">
            <h2>Integration status</h2>
            <div class="admin-status-list">
                <?php foreach (panel_integration_status_cards() as $card): ?>
                    <div><span><?= h($card['label']) ?></span><b><?= h($card['status']) ?></b><small><?= h($card['note']) ?></small></div>
                <?php endforeach; ?>
            </div>
        </article>
    </div>
    <?php
}

function panel_logs_page(array $admin): void
{
    panel_page_head('Logs', 'Filter admin actions, safety events, payment events, and runtime warnings.');
    $filters = panel_log_filters_from_request();
    $rows = panel_fetch_admin_action_logs($filters, 100);
    ?>
    <form class="admin-filter-bar admin-filter-grid logs-filter-grid" method="get" action="<?= h(panel_page_url('logs')) ?>">
        <input name="admin" value="<?= h($filters['admin']) ?>" placeholder="Admin name, email, or ID">
        <input name="action" value="<?= h($filters['action']) ?>" placeholder="Action type">
        <input name="target" value="<?= h($filters['target']) ?>" placeholder="Target user/report/payment ID">
        <input type="date" name="date" value="<?= h($filters['date']) ?>">
        <select name="sort"><option value="newest" <?= selected($filters['sort'], 'newest') ?>>Newest</option><option value="oldest" <?= selected($filters['sort'], 'oldest') ?>>Oldest</option></select>
        <button type="submit">Filter logs</button>
        <a class="admin-clear-link" href="<?= h(panel_page_url('logs')) ?>">Clear</a>
    </form>
    <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>Admin</th><th>Action</th><th>Target</th><th>Reason / note</th><th>IP</th><th>User agent</th><th>Created</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr>
            <td data-label="Admin"><strong><?= h($row['admin_display_name'] ?: $row['admin_name'] ?: $row['admin_email'] ?: 'Admin #' . $row['admin_id']) ?></strong><br><small>#<?= h((string) $row['admin_id']) ?></small></td>
            <td data-label="Action"><?= panel_badge($row['action_type']) ?></td>
            <td data-label="Target"><?= h(($row['target_type'] ?: '-') . (!empty($row['target_id']) ? ' #' . $row['target_id'] : '')) ?></td>
            <td data-label="Reason"><?= h($row['notes'] ?: '-') ?></td>
            <td data-label="IP"><?= h($row['ip_address'] ?: '-') ?></td>
            <td data-label="User agent"><?= h($row['user_agent'] ?? 'Not captured') ?></td>
            <td data-label="Created"><?= h(panel_time($row['created_at'])) ?></td>
        </tr><?php endforeach; ?><?= $rows ? '' : '<tr><td colspan="7">No logs found for those filters.</td></tr>' ?>
    </tbody></table></div>
    <div class="admin-card-grid">
        <article class="admin-panel"><h2>Security warnings</h2><?= panel_log_feed(panel_fetch_application_logs(20), 'severity') ?></article>
        <article class="admin-panel"><h2>Payment events</h2><?= table_exists('payment_logs') ? panel_log_feed(fetch_all('SELECT * FROM payment_logs ORDER BY created_at DESC LIMIT 20'), 'event_type') : '<p>Payment log table is not available.</p>' ?></article>
    </div>
    <?php
}

function panel_security_page(array $admin): void
{
    panel_page_head('Security controls', 'Owner-only overview for admin access, audit health, and password rotation.');
    if (!panel_is_owner($admin)) {
        echo '<article class="admin-panel"><h2>Owner access required</h2><p>Security controls are restricted to owner admins.</p></article>';
        return;
    }
    $activeAdminTokens = table_exists('api_tokens')
        ? (int) (fetch_one('SELECT COUNT(*) AS total FROM api_tokens INNER JOIN users ON users.id = api_tokens.user_id WHERE users.role = "admin" AND api_tokens.revoked_at IS NULL AND api_tokens.expires_at > NOW()')['total'] ?? 0)
        : 0;
    $recentSecurity = panel_fetch_application_logs(8);
    $recentModeration = panel_fetch_admin_action_logs(['admin' => '', 'action' => 'suspend delete force_logout', 'target' => '', 'date' => '', 'sort' => 'newest'], 8, true);
    ?>
    <div class="admin-stat-grid compact">
        <article class="admin-stat-card"><p>Admin API sessions</p><strong><?= h((string) $activeAdminTokens) ?></strong><span>Native/API tokens only</span></article>
        <article class="admin-stat-card"><p>Web sessions</p><strong>Current only</strong><span>No central session store configured</span></article>
        <article class="admin-stat-card"><p>Failed admin logins</p><strong><?= h((string) count($recentSecurity)) ?></strong><span>Recent warning/error events</span></article>
    </div>
    <div class="admin-grid two">
        <article class="admin-panel">
            <h2>Change own password</h2>
            <p>Use a strong password. This updates only your current admin account.</p>
            <form class="admin-stack-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="admin_change_password">
                <input type="password" name="current_password" placeholder="Current password" autocomplete="current-password" required>
                <input type="password" name="new_password" placeholder="New password" autocomplete="new-password" minlength="10" required>
                <input type="password" name="confirm_password" placeholder="Confirm new password" autocomplete="new-password" minlength="10" required>
                <button type="submit">Update password</button>
            </form>
        </article>
        <article class="admin-panel">
            <h2>Recent safety actions</h2>
            <?= panel_log_feed($recentModeration, 'action_type') ?>
        </article>
        <article class="admin-panel">
            <h2>Recent security events</h2>
            <?= panel_log_feed($recentSecurity, 'severity') ?>
        </article>
        <article class="admin-panel">
            <h2>Session controls</h2>
            <p>Force logout is available per admin/user through active API token revocation. Web session revocation needs a central session store before it can be global.</p>
            <a class="admin-panel-link" href="<?= h(panel_page_url('admin-users')) ?>">Review admin users</a>
        </article>
    </div>
    <?php
}

function panel_admin_users_page(array $admin): void
{
    panel_page_head('Admin users', 'Owner-only view of admin roles and access state.');
    if (!panel_is_owner($admin)) {
        echo '<article class="admin-panel"><h2>Owner access required</h2><p>Admin role management is restricted to owner admins.</p></article>';
        return;
    }
    $admins = panel_fetch_admin_users();
    ?>
    <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>Admin</th><th>Role</th><th>Status</th><th>Last active</th><th>API tokens</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($admins as $row): ?><tr>
            <td data-label="Admin"><strong><?= h($row['display_name'] ?: $row['name'] ?: $row['email']) ?></strong><br><small><?= h($row['email']) ?></small></td>
            <td data-label="Role"><?= panel_badge($row['admin_role']) ?></td>
            <td data-label="Status"><?= panel_badge(((int) $row['is_active'] === 1 && $row['account_status'] === 'active') ? 'active' : 'restricted') ?></td>
            <td data-label="Last active"><?= h(panel_time($row['last_active_at'])) ?></td>
            <td data-label="API tokens"><?= h((string) $row['active_tokens']) ?></td>
            <td data-label="Actions"><?php if ((int) $row['user_id'] !== (int) $admin['id']): ?><?= panel_force_logout_form((int) $row['user_id']) ?><?php else: ?><span class="admin-muted">Current admin</span><?php endif; ?></td>
        </tr><?php endforeach; ?><?= $admins ? '' : '<tr><td colspan="6">No admin users found.</td></tr>' ?>
    </tbody></table></div>
    <?php
}

function panel_pre_join_leads_page(array $admin): void
{
    panel_page_head('Pre-Join leads', 'Manage Vibely website early-access leads and launch follow-ups.');
    $filters = panel_pre_join_filters_from_request();
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $limit = 30;
    [$leads, $total] = panel_fetch_pre_join_leads($filters, $limit, ($page - 1) * $limit);
    $params = array_filter($filters, fn ($value): bool => $value !== '');
    ?>
    <section data-admin-prejoin-scope>
        <form class="admin-filter-bar admin-filter-grid leads-filter-grid" method="get" action="<?= h(panel_page_url('pre-join-leads')) ?>" data-admin-auto-filter>
            <input type="search" name="q" value="<?= h($filters['q']) ?>" placeholder="Name, phone, email, or location">
            <select name="hear_about">
                <option value="">Any source</option>
                <?php foreach (['Reels', 'Ads', 'Friends', 'Others'] as $source): ?>
                    <option value="<?= h($source) ?>" <?= selected($filters['hear_about'], $source) ?>><?= h($source) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="date">
                <?php foreach (['30d' => 'Last 30 days', 'today' => 'Today', '7d' => 'Last 7 days', 'all' => 'All time'] as $value => $label): ?>
                    <option value="<?= h($value) ?>" <?= selected($filters['date'], $value) ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">Any status</option>
                <?php foreach (['new' => 'New', 'contacted' => 'Contacted', 'interested' => 'Interested', 'not_interested' => 'Not interested'] as $value => $label): ?>
                    <option value="<?= h($value) ?>" <?= selected($filters['status'], $value) ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="sort"><option value="newest" <?= selected($filters['sort'], 'newest') ?>>Newest</option><option value="oldest" <?= selected($filters['sort'], 'oldest') ?>>Oldest</option></select>
            <a class="admin-clear-link" href="<?= h(panel_page_url('pre-join-leads')) ?>">Clear</a>
            <?php if (panel_is_owner($admin)): ?><a class="admin-clear-link" href="<?= h(panel_page_url('pre-join-leads', $params + ['export' => 'csv'])) ?>">Export CSV</a><?php endif; ?>
        </form>
        <?php panel_render_pre_join_leads_results($leads, $total, $page, $limit, $params); ?>
    </section>
    <?php
}

function panel_render_pre_join_leads_results(array $leads, int $total, int $page, int $limit, array $params): void
{
    ?>
    <div data-admin-prejoin-results>
        <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>Name</th><th>Contact</th><th>Age</th><th>Location</th><th>Heard via</th><th>Source</th><th>Shares</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead><tbody>
            <?php foreach ($leads as $lead): ?><tr>
                <td data-label="Name"><strong><?= h($lead['name']) ?></strong></td>
                <td data-label="Contact"><?= h($lead['phone']) ?><br><small><?= h($lead['email'] ?: '-') ?></small></td>
                <td data-label="Age"><?= h((string) $lead['age']) ?></td>
                <td data-label="Location"><?= h($lead['location']) ?></td>
                <td data-label="Heard via"><?= panel_badge($lead['hear_about']) ?></td>
                <td data-label="Source"><?= h($lead['source']) ?></td>
                <td data-label="Shares"><?= h((string) $lead['share_count']) ?></td>
                <td data-label="Status"><?= panel_badge($lead['lead_status'] ?: 'new') ?></td>
                <td data-label="Created"><?= h(panel_time($lead['created_at'])) ?></td>
                <td data-label="Actions"><a href="<?= h(panel_page_url('pre-join-lead', ['id' => $lead['id']])) ?>">View</a></td>
            </tr><?php endforeach; ?><?= $leads ? '' : '<tr><td colspan="10">No pre-join leads found.</td></tr>' ?>
        </tbody></table></div>
        <div class="admin-pagination"><span><?= h((string) $total) ?> leads</span><?php if ($page > 1): ?><a href="<?= h(panel_page_url('pre-join-leads', $params + ['page' => $page - 1])) ?>">Previous</a><?php endif; ?><?php if (($page * $limit) < $total): ?><a href="<?= h(panel_page_url('pre-join-leads', $params + ['page' => $page + 1])) ?>">Next</a><?php endif; ?></div>
    </div>
    <?php
}

function panel_pre_join_lead_page(array $admin): void
{
    $leadId = (int) ($_GET['id'] ?? 0);
    $lead = $leadId > 0 ? panel_fetch_pre_join_lead($leadId) : null;
    panel_page_head('Pre-Join lead detail', 'Review lead details, share events, and launch CRM notes.');
    if (!$lead) {
        echo '<article class="admin-panel"><h2>Lead not found</h2><p>Open a lead from the pre-join table.</p><a class="admin-panel-link" href="' . h(panel_page_url('pre-join-leads')) . '">Back to leads</a></article>';
        return;
    }
    $shareEvents = panel_fetch_pre_join_share_events($lead);
    ?>
    <div class="admin-detail-layout lead-detail-layout">
        <article class="admin-profile-card lead-profile-card">
            <div class="admin-avatar-xl"><?= h(panel_initials($lead['name'])) ?></div>
            <h2><?= h($lead['name']) ?></h2>
            <p><?= h($lead['age'] . ' / ' . $lead['location']) ?></p>
            <div class="admin-chip-row"><?= panel_badge($lead['lead_status'] ?: 'new') ?><?= panel_badge($lead['hear_about']) ?></div>
            <p><b>Phone:</b> <?= h($lead['phone']) ?></p>
            <p><b>Email:</b> <?= h($lead['email'] ?: '-') ?></p>
            <p><b>Source:</b> <?= h($lead['source']) ?></p>
            <p><b>Created:</b> <?= h(panel_time($lead['created_at'])) ?></p>
        </article>
        <article class="admin-panel wide">
            <h2>Lead information</h2>
            <dl class="admin-evidence-list">
                <div><dt>IP address</dt><dd><?= h($lead['ip_address'] ?: '-') ?></dd></div>
                <div><dt>User agent</dt><dd><?= h($lead['user_agent'] ?: '-') ?></dd></div>
                <div><dt>Contacted at</dt><dd><?= h(panel_time($lead['contacted_at'] ?? null)) ?></dd></div>
                <div><dt>Share count</dt><dd><?= h((string) $lead['share_count']) ?></dd></div>
            </dl>
        </article>
        <article class="admin-panel">
            <h2>Update status</h2>
            <?php if (panel_pre_join_crm_enabled()): ?>
                <div class="admin-action-row lead-status-actions">
                    <?php foreach (['contacted' => 'Mark contacted', 'interested' => 'Interested', 'not_interested' => 'Not interested'] as $status => $label): ?>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="admin_pre_join_lead_status"><input type="hidden" name="lead_id" value="<?= h((string) $lead['id']) ?>"><button type="submit" name="lead_status" value="<?= h($status) ?>"><?= h($label) ?></button></form>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>Run <code>database/migrate_admin_phase6_pre_join_crm.sql</code> to enable CRM status actions.</p>
            <?php endif; ?>
        </article>
        <article class="admin-panel">
            <h2>Internal note</h2>
            <?php if (panel_pre_join_crm_enabled()): ?>
                <form class="admin-stack-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="admin_pre_join_lead_note"><input type="hidden" name="lead_id" value="<?= h((string) $lead['id']) ?>"><textarea name="admin_note" placeholder="Add a private launch CRM note"><?= h($lead['admin_note'] ?? '') ?></textarea><button type="submit">Save note</button></form>
            <?php else: ?>
                <p>Admin notes are available after the CRM migration is applied.</p>
            <?php endif; ?>
        </article>
        <article class="admin-panel wide">
            <h2>Share events</h2>
            <div class="admin-table-card embedded"><table class="admin-data-table"><thead><tr><th>Share text</th><th>URL</th><th>IP</th><th>Created</th></tr></thead><tbody>
                <?php foreach ($shareEvents as $event): ?><tr><td data-label="Share text"><?= h(mb_strimwidth((string) $event['share_text'], 0, 90, '...')) ?></td><td data-label="URL"><?= h($event['share_url']) ?></td><td data-label="IP"><?= h($event['ip_address'] ?: '-') ?></td><td data-label="Created"><?= h(panel_time($event['created_at'])) ?></td></tr><?php endforeach; ?><?= $shareEvents ? '' : '<tr><td colspan="4">No share events linked to this lead yet.</td></tr>' ?>
            </tbody></table></div>
        </article>
        <?php if (panel_is_owner($admin)): ?>
            <article class="admin-panel danger-panel">
                <h2>Owner controls</h2>
                <form method="post" data-confirm="Delete this pre-join lead?"><?= csrf_field() ?><input type="hidden" name="action" value="admin_pre_join_lead_delete"><input type="hidden" name="lead_id" value="<?= h((string) $lead['id']) ?>"><input class="admin-reason-input" name="reason" placeholder="Delete reason" required><button type="submit">Delete lead</button></form>
            </article>
        <?php endif; ?>
    </div>
    <?php
}

function panel_pre_join_filters_from_request(): array
{
    return [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'hear_about' => in_array((string) ($_GET['hear_about'] ?? ''), ['Reels', 'Ads', 'Friends', 'Others'], true) ? (string) $_GET['hear_about'] : '',
        'date' => in_array((string) ($_GET['date'] ?? ''), ['today', '7d', '30d', 'all'], true) ? (string) $_GET['date'] : '30d',
        'status' => in_array((string) ($_GET['status'] ?? ''), ['new', 'contacted', 'interested', 'not_interested'], true) ? (string) $_GET['status'] : '',
        'sort' => in_array((string) ($_GET['sort'] ?? ''), ['newest', 'oldest'], true) ? (string) $_GET['sort'] : 'newest',
    ];
}

function panel_fetch_pre_join_leads(array $filters, int $limit, int $offset): array
{
    if (!table_exists('pre_join_leads')) {
        return [[], 0];
    }

    $where = ['1=1'];
    $params = [];
    panel_apply_pre_join_filters($where, $params, $filters);
    $shareJoin = table_exists('pre_join_share_events')
        ? 'LEFT JOIN (SELECT pre_join_lead_id, COUNT(*) AS share_count FROM pre_join_share_events WHERE pre_join_lead_id IS NOT NULL GROUP BY pre_join_lead_id) share_counts ON share_counts.pre_join_lead_id = pre_join_leads.id'
        : '';
    $shareSelect = table_exists('pre_join_share_events') ? 'COALESCE(share_counts.share_count, 0)' : '0';
    $statusSelect = panel_pre_join_crm_enabled()
        ? 'pre_join_leads.lead_status, pre_join_leads.admin_note, pre_join_leads.contacted_at'
        : '"new" AS lead_status, NULL AS admin_note, NULL AS contacted_at';
    $order = ($filters['sort'] ?? 'newest') === 'oldest' ? 'ASC' : 'DESC';

    $rows = fetch_all(
        'SELECT pre_join_leads.id,
                pre_join_leads.name,
                pre_join_leads.phone,
                pre_join_leads.email,
                pre_join_leads.age,
                pre_join_leads.location,
                pre_join_leads.hear_about,
                pre_join_leads.source,
                pre_join_leads.ip_address,
                pre_join_leads.user_agent,
                pre_join_leads.created_at,
                ' . $statusSelect . ',
                ' . $shareSelect . ' AS share_count
         FROM pre_join_leads
         ' . $shareJoin . '
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY pre_join_leads.created_at ' . $order . '
         LIMIT ' . max(1, min(200, $limit)) . ' OFFSET ' . max(0, $offset),
        $params
    );
    $total = (int) (fetch_one('SELECT COUNT(*) AS total FROM pre_join_leads WHERE ' . implode(' AND ', $where), $params)['total'] ?? 0);

    return [$rows, $total];
}

function panel_apply_pre_join_filters(array &$where, array &$params, array $filters): void
{
    if (($filters['q'] ?? '') !== '') {
        $where[] = '(pre_join_leads.name LIKE ? OR pre_join_leads.phone LIKE ? OR pre_join_leads.email LIKE ? OR pre_join_leads.location LIKE ?)';
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like, $like, $like);
    }
    if (($filters['hear_about'] ?? '') !== '') {
        $where[] = 'pre_join_leads.hear_about = ?';
        $params[] = $filters['hear_about'];
    }
    if (($filters['status'] ?? '') !== '' && panel_pre_join_crm_enabled()) {
        $where[] = 'pre_join_leads.lead_status = ?';
        $params[] = $filters['status'];
    }
    if (($filters['date'] ?? '30d') === 'today') {
        $where[] = 'DATE(pre_join_leads.created_at) = CURDATE()';
    } elseif (($filters['date'] ?? '30d') === '7d') {
        $where[] = 'pre_join_leads.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
    } elseif (($filters['date'] ?? '30d') === '30d') {
        $where[] = 'pre_join_leads.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
    }
}

function panel_fetch_pre_join_lead(int $leadId): ?array
{
    $shareJoin = table_exists('pre_join_share_events')
        ? 'LEFT JOIN (SELECT pre_join_lead_id, COUNT(*) AS share_count FROM pre_join_share_events WHERE pre_join_lead_id IS NOT NULL GROUP BY pre_join_lead_id) share_counts ON share_counts.pre_join_lead_id = pre_join_leads.id'
        : '';
    $shareSelect = table_exists('pre_join_share_events') ? 'COALESCE(share_counts.share_count, 0)' : '0';
    $statusSelect = panel_pre_join_crm_enabled()
        ? 'pre_join_leads.lead_status, pre_join_leads.admin_note, pre_join_leads.contacted_at'
        : '"new" AS lead_status, NULL AS admin_note, NULL AS contacted_at';

    $lead = fetch_one(
        'SELECT pre_join_leads.id,
                pre_join_leads.name,
                pre_join_leads.phone,
                pre_join_leads.email,
                pre_join_leads.age,
                pre_join_leads.location,
                pre_join_leads.hear_about,
                pre_join_leads.source,
                pre_join_leads.ip_address,
                pre_join_leads.user_agent,
                pre_join_leads.created_at,
                ' . $statusSelect . ',
                ' . $shareSelect . ' AS share_count
         FROM pre_join_leads
         ' . $shareJoin . '
         WHERE pre_join_leads.id = ?
         LIMIT 1',
        [$leadId]
    );

    return $lead ?: null;
}

function panel_fetch_pre_join_share_events(array $lead): array
{
    if (!table_exists('pre_join_share_events')) {
        return [];
    }

    return fetch_all(
        'SELECT *
         FROM pre_join_share_events
         WHERE pre_join_lead_id = ?
            OR (pre_join_lead_id IS NULL AND ((phone IS NOT NULL AND phone = ?) OR (email IS NOT NULL AND email = ?)))
         ORDER BY created_at DESC
         LIMIT 80',
        [(int) $lead['id'], $lead['phone'] ?? '', $lead['email'] ?? '']
    );
}

function panel_pre_join_crm_enabled(): bool
{
    return table_exists('pre_join_leads')
        && column_exists('pre_join_leads', 'lead_status')
        && column_exists('pre_join_leads', 'admin_note')
        && column_exists('pre_join_leads', 'contacted_at');
}

function panel_export_pre_join_leads_csv(array $admin): void
{
    if (!panel_is_owner($admin)) {
        http_response_code(403);
        echo 'Owner access required.';
        exit;
    }
    $filters = panel_pre_join_filters_from_request();
    [$rows] = panel_fetch_pre_join_leads($filters, 5000, 0);
    log_admin_activity((int) $admin['id'], 'pre_join_leads_exported', 'pre_join_leads', null, 'CSV export');

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="vibely-pre-join-leads-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Name', 'Phone', 'Email', 'Age', 'Location', 'Heard About', 'Source', 'Share Count', 'Status', 'Admin Note', 'Contacted At', 'Created At']);
    foreach ($rows as $row) {
        fputcsv($out, [
            $row['id'],
            $row['name'],
            $row['phone'],
            $row['email'],
            $row['age'],
            $row['location'],
            $row['hear_about'],
            $row['source'],
            $row['share_count'],
            $row['lead_status'],
            $row['admin_note'],
            $row['contacted_at'],
            $row['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

function panel_user_filters_from_request(): array
{
    return [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'status' => in_array($_GET['status'] ?? '', ['active', 'suspended', 'deleted', 'pending_verification'], true) ? (string) $_GET['status'] : '',
        'gender' => in_array(strtolower((string) ($_GET['gender'] ?? '')), ['male', 'female', 'other'], true) ? strtolower((string) $_GET['gender']) : '',
        'verified' => in_array((string) ($_GET['verified'] ?? ''), ['0', '1'], true) ? (string) $_GET['verified'] : '',
        'premium' => in_array((string) ($_GET['premium'] ?? ''), ['premium', 'free'], true) ? (string) $_GET['premium'] : '',
        'sort' => in_array((string) ($_GET['sort'] ?? ''), ['newest', 'oldest', 'recently_active'], true) ? (string) $_GET['sort'] : 'newest',
    ];
}

function panel_fetch_users(array $filters, int $limit, int $offset): array
{
    $where = ['users.role <> "admin"'];
    $params = [];
    $search = $filters['q'] ?? '';
    if ($search !== '') {
        if (ctype_digit($search)) {
            $where[] = '(users.id = ? OR profiles.name LIKE ? OR users.email LIKE ? OR users.phone LIKE ? OR profiles.city LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, (int) $search, $like, $like, $like, $like);
        } else {
            $where[] = '(profiles.name LIKE ? OR users.email LIKE ? OR users.phone LIKE ? OR profiles.city LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
    }
    if (($filters['status'] ?? '') !== '') {
        $where[] = 'users.account_status = ?';
        $params[] = $filters['status'];
    }
    if (($filters['gender'] ?? '') !== '') {
        $where[] = 'LOWER(profiles.gender) = ?';
        $params[] = $filters['gender'];
    }
    if (($filters['verified'] ?? '') !== '') {
        $where[] = 'users.is_verified = ?';
        $params[] = (int) $filters['verified'];
    }
    if (($filters['premium'] ?? '') === 'premium') {
        $where[] = 'active_subscriptions.id IS NOT NULL';
    } elseif (($filters['premium'] ?? '') === 'free') {
        $where[] = 'active_subscriptions.id IS NULL';
    }
    $sort = (string) ($filters['sort'] ?? 'newest');
    if ($sort === 'oldest') {
        $orderBy = 'users.created_at ASC';
    } elseif ($sort === 'recently_active') {
        $orderBy = 'users.last_active_at DESC, users.created_at DESC';
    } else {
        $orderBy = 'users.created_at DESC';
    }
    $sqlWhere = implode(' AND ', $where);
    $join = 'LEFT JOIN profiles ON profiles.user_id = users.id
             LEFT JOIN (
                SELECT user_id, MAX(id) AS subscription_id
                FROM user_subscriptions
                WHERE status = "active" AND end_date >= NOW()
                GROUP BY user_id
             ) active_subscription_ids ON active_subscription_ids.user_id = users.id
             LEFT JOIN user_subscriptions active_subscriptions ON active_subscriptions.id = active_subscription_ids.subscription_id
             LEFT JOIN subscription_plans active_plans ON active_plans.id = active_subscriptions.plan_id';
    $total = fetch_one("SELECT COUNT(*) AS total FROM users $join WHERE $sqlWhere", $params);
    $rows = fetch_all(
        "SELECT users.*, profiles.name, profiles.age, profiles.gender, profiles.city, active_plans.name AS active_plan_name,
                (
                    SELECT COALESCE(pi.thumbnail_path, pi.path)
                    FROM profile_images pi
                    WHERE pi.user_id = users.id
                      AND pi.moderation_status IN ('approved', 'pending')
                    ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC
                    LIMIT 1
                ) AS avatar_path
         FROM users
         $join
         WHERE $sqlWhere
         ORDER BY $orderBy
         LIMIT $limit OFFSET $offset",
        $params
    );
    return [$rows, (int) ($total['total'] ?? 0)];
}

function panel_fetch_user_detail(int $userId): ?array
{
    $user = fetch_one('SELECT users.*, profiles.name, profiles.age, profiles.gender, profiles.interested_in, profiles.city, profiles.bio, profiles.interests_json, profiles.dating_intention FROM users LEFT JOIN profiles ON profiles.user_id = users.id WHERE users.id = ?', [$userId]);
    if (!$user) {
        return null;
    }
    $user['photos'] = profile_photos_for_user($userId);
    $user['prompts'] = prompt_answers_for_user($userId);
    $user['reports'] = fetch_all('SELECT * FROM reports WHERE reported_user_id = ? ORDER BY created_at DESC LIMIT 8', [$userId]);
    $user['subscription'] = get_active_subscription($userId);
    $user['stats'] = panel_user_stats($userId);
    $user['device_count'] = (int) (fetch_one('SELECT COUNT(*) AS total FROM user_device_tokens WHERE user_id = ? AND status = "active"', [$userId])['total'] ?? 0);
    $user['last_device_seen_at'] = fetch_one('SELECT MAX(last_seen_at) AS last_seen FROM user_device_tokens WHERE user_id = ?', [$userId])['last_seen'] ?? null;
    $user['active_api_tokens'] = (int) (fetch_one('SELECT COUNT(*) AS total FROM api_tokens WHERE user_id = ? AND revoked_at IS NULL AND expires_at > NOW()', [$userId])['total'] ?? 0);
    $user['moderation_logs'] = fetch_all('SELECT * FROM admin_moderation_logs WHERE target_user_id = ? ORDER BY created_at DESC LIMIT 12', [$userId]);
    return $user;
}

function panel_user_stats(int $userId): array
{
    $matches = fetch_one('SELECT COUNT(*) AS total FROM matches WHERE user_one_id = ? OR user_two_id = ?', [$userId, $userId])['total'] ?? 0;
    $likesGiven = fetch_one('SELECT COUNT(*) AS total FROM likes WHERE actor_user_id = ? AND action IN ("like", "super_like")', [$userId])['total'] ?? 0;
    $likesReceived = fetch_one('SELECT COUNT(*) AS total FROM likes WHERE target_user_id = ? AND action IN ("like", "super_like")', [$userId])['total'] ?? 0;
    $reports = fetch_one('SELECT COUNT(*) AS total FROM reports WHERE reported_user_id = ?', [$userId])['total'] ?? 0;
    $blocks = fetch_one('SELECT COUNT(*) AS total FROM user_blocks WHERE (blocker_user_id = ? OR blocked_user_id = ?) AND status = "active"', [$userId, $userId])['total'] ?? 0;

    return [
        ['Matches', (int) $matches, 'mutual connections'],
        ['Likes given', (int) $likesGiven, 'sent likes'],
        ['Likes received', (int) $likesReceived, 'incoming likes'],
        ['Reports', (int) $reports, 'against user'],
        ['Blocks', (int) $blocks, 'active block links'],
    ];
}

function panel_report_filters_from_request(): array
{
    return [
        'status' => in_array($_GET['status'] ?? '', ['pending', 'reviewing', 'resolved', 'dismissed'], true) ? (string) $_GET['status'] : '',
        'reason' => trim((string) ($_GET['reason'] ?? '')),
        'type' => in_array($_GET['type'] ?? '', ['user', 'message'], true) ? (string) $_GET['type'] : '',
        'reported_status' => in_array($_GET['reported_status'] ?? '', ['active', 'suspended', 'deleted', 'pending_verification'], true) ? (string) $_GET['reported_status'] : '',
        'sort' => in_array($_GET['sort'] ?? '', ['newest', 'oldest'], true) ? (string) $_GET['sort'] : 'newest',
    ];
}

function panel_fetch_reports(array $filters): array
{
    $rows = [];
    if (($filters['type'] ?? '') !== 'message') {
        $where = ['1=1'];
        $params = [];
        panel_apply_report_filters($where, $params, $filters, 'reports', 'reported');
        $rows = array_merge($rows, fetch_all(
            'SELECT reports.id,
                    CONCAT("user-", reports.id) AS public_id,
                    "user" AS report_type,
                    reports.reporter_user_id,
                    reports.reported_user_id,
                    reports.reason,
                    reports.details,
                    reports.admin_note,
                    reports.status,
                    reports.created_at,
                    reporter.email AS reporter_email,
                    reported.email AS reported_email,
                    reported.account_status AS reported_status,
                    reporter_profile.name AS reporter_name,
                    reported_profile.name AS reported_name
             FROM reports
             INNER JOIN users reporter ON reporter.id = reports.reporter_user_id
             INNER JOIN users reported ON reported.id = reports.reported_user_id
             LEFT JOIN profiles reporter_profile ON reporter_profile.user_id = reporter.id
             LEFT JOIN profiles reported_profile ON reported_profile.user_id = reported.id
             WHERE ' . implode(' AND ', $where),
            $params
        ));
    }
    if (($filters['type'] ?? '') !== 'user' && table_exists('message_reports')) {
        $where = ['1=1'];
        $params = [];
        panel_apply_report_filters($where, $params, $filters, 'message_reports', 'reported');
        $rows = array_merge($rows, fetch_all(
            'SELECT message_reports.id,
                    CONCAT("message-", message_reports.id) AS public_id,
                    "message" AS report_type,
                    message_reports.reporter_user_id,
                    message_reports.reported_user_id,
                    message_reports.reason,
                    message_reports.details,
                    message_reports.admin_note,
                    message_reports.status,
                    message_reports.created_at,
                    reporter.email AS reporter_email,
                    reported.email AS reported_email,
                    reported.account_status AS reported_status,
                    reporter_profile.name AS reporter_name,
                    reported_profile.name AS reported_name
             FROM message_reports
             INNER JOIN users reporter ON reporter.id = message_reports.reporter_user_id
             INNER JOIN users reported ON reported.id = message_reports.reported_user_id
             LEFT JOIN profiles reporter_profile ON reporter_profile.user_id = reporter.id
             LEFT JOIN profiles reported_profile ON reported_profile.user_id = reported.id
             WHERE ' . implode(' AND ', $where),
            $params
        ));
    }

    usort($rows, function (array $a, array $b) use ($filters): int {
        $left = strtotime((string) ($a['created_at'] ?? '')) ?: 0;
        $right = strtotime((string) ($b['created_at'] ?? '')) ?: 0;
        return ($filters['sort'] ?? 'newest') === 'oldest' ? $left <=> $right : $right <=> $left;
    });

    return array_slice($rows, 0, 120);
}

function panel_apply_report_filters(array &$where, array &$params, array $filters, string $table, string $reportedAlias): void
{
    if (($filters['reason'] ?? '') !== '') {
        $where[] = $table . '.reason LIKE ?';
        $params[] = '%' . $filters['reason'] . '%';
    }
    if (($filters['status'] ?? '') !== '') {
        $where[] = $table . '.status = ?';
        $params[] = $filters['status'];
    }
    if (($filters['reported_status'] ?? '') !== '') {
        $where[] = $reportedAlias . '.account_status = ?';
        $params[] = $filters['reported_status'];
    }
}

function panel_fetch_report_detail(string $publicId): ?array
{
    [$type, $id] = panel_parse_report_id($publicId);
    if ($id <= 0) {
        return null;
    }

    if ($type === 'message') {
        $report = fetch_one(
            'SELECT message_reports.*,
                    CONCAT("message-", message_reports.id) AS public_id,
                    "message" AS report_type,
                    reporter.email AS reporter_email,
                    reported.email AS reported_email,
                    reported.account_status AS reported_status,
                    reporter_profile.name AS reporter_name,
                    reported_profile.name AS reported_name,
                    reported_profile.age AS reported_age,
                    reported_profile.city AS reported_city,
                    messages.body AS message_body,
                    messages.message_type AS message_type,
                    messages.created_at AS message_created_at
             FROM message_reports
             INNER JOIN users reporter ON reporter.id = message_reports.reporter_user_id
             INNER JOIN users reported ON reported.id = message_reports.reported_user_id
             LEFT JOIN profiles reporter_profile ON reporter_profile.user_id = reporter.id
             LEFT JOIN profiles reported_profile ON reported_profile.user_id = reported.id
             LEFT JOIN messages ON messages.id = message_reports.message_id
             WHERE message_reports.id = ?
             LIMIT 1',
            [$id]
        );
    } else {
        $report = fetch_one(
            'SELECT reports.*,
                    CONCAT("user-", reports.id) AS public_id,
                    "user" AS report_type,
                    reporter.email AS reporter_email,
                    reported.email AS reported_email,
                    reported.account_status AS reported_status,
                    reporter_profile.name AS reporter_name,
                    reported_profile.name AS reported_name,
                    reported_profile.age AS reported_age,
                    reported_profile.city AS reported_city
             FROM reports
             INNER JOIN users reporter ON reporter.id = reports.reporter_user_id
             INNER JOIN users reported ON reported.id = reports.reported_user_id
             LEFT JOIN profiles reporter_profile ON reporter_profile.user_id = reporter.id
             LEFT JOIN profiles reported_profile ON reported_profile.user_id = reported.id
             WHERE reports.id = ?
             LIMIT 1',
            [$id]
        );
    }

    return $report ?: null;
}

function panel_parse_report_id(string $publicId): array
{
    if (preg_match('/^message-(\d+)$/', $publicId, $m)) {
        return ['message', (int) $m[1]];
    }
    if (preg_match('/^user-(\d+)$/', $publicId, $m)) {
        return ['user', (int) $m[1]];
    }
    if (ctype_digit($publicId)) {
        return ['user', (int) $publicId];
    }

    return ['user', 0];
}

function panel_recent_reports_for_user(int $userId, string $exceptPublicId = ''): array
{
    $rows = panel_fetch_reports(['status' => '', 'reason' => '', 'type' => '', 'reported_status' => '', 'sort' => 'newest']);
    return array_values(array_filter(
        $rows,
        fn (array $row): bool => (int) $row['reported_user_id'] === $userId && (string) $row['public_id'] !== $exceptPublicId
    ));
}

function panel_fetch_moderation_queue(): array
{
    $items = [];
    foreach (panel_fetch_reports(['status' => 'pending', 'reason' => '', 'type' => '', 'reported_status' => '', 'sort' => 'newest']) as $report) {
        $items[] = [
            'priority' => panel_report_priority($report['reason'], $report['details'] ?? ''),
            'queue_type' => $report['report_type'] . ' report',
            'subject' => $report['reported_name'] ?: $report['reported_email'] ?: 'User #' . $report['reported_user_id'],
            'evidence' => $report['reason'] . ': ' . mb_strimwidth((string) ($report['details'] ?? ''), 0, 80, '...'),
            'status' => $report['status'],
            'created_at' => $report['created_at'],
            'url' => panel_page_url('report', ['id' => $report['public_id']]),
        ];
    }
    if (table_exists('photo_moderation')) {
        foreach (fetch_all('SELECT photo_moderation.*, profiles.name, users.email FROM photo_moderation INNER JOIN users ON users.id = photo_moderation.user_id LEFT JOIN profiles ON profiles.user_id = users.id WHERE photo_moderation.status = "pending" ORDER BY photo_moderation.created_at DESC LIMIT 40') as $row) {
            $items[] = [
                'priority' => 'Medium',
                'queue_type' => 'photo',
                'subject' => $row['name'] ?: $row['email'] ?: 'User #' . $row['user_id'],
                'evidence' => 'Profile photo waiting for review',
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'url' => panel_page_url('photo', ['id' => (int) $row['image_id']]),
            ];
        }
    }
    if (table_exists('verification_requests')) {
        foreach (fetch_all('SELECT verification_requests.*, profiles.name, users.email FROM verification_requests INNER JOIN users ON users.id = verification_requests.user_id LEFT JOIN profiles ON profiles.user_id = users.id WHERE verification_requests.status IN ("pending", "needs_review") ORDER BY verification_requests.created_at DESC LIMIT 40') as $row) {
            $items[] = [
                'priority' => 'Medium',
                'queue_type' => 'verification',
                'subject' => $row['name'] ?: $row['email'] ?: 'User #' . $row['user_id'],
                'evidence' => 'Selfie verification pending',
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'url' => panel_page_url('profile-review', ['id' => (int) $row['user_id']]),
            ];
        }
    }
    if (table_exists('moderation_queue')) {
        foreach (fetch_all('SELECT * FROM moderation_queue WHERE status IN ("pending", "reviewing") ORDER BY priority_score DESC, created_at DESC LIMIT 40') as $row) {
            $items[] = [
                'priority' => ((int) ($row['priority_score'] ?? 0) >= 80 ? 'Critical' : ((int) ($row['priority_score'] ?? 0) >= 55 ? 'High' : 'Medium')),
                'queue_type' => $row['entity_type'] ?? 'safety',
                'subject' => 'User #' . ($row['user_id'] ?? '-'),
                'evidence' => $row['reason'] ?? 'Automated moderation signal',
                'status' => $row['status'] ?? 'pending',
                'created_at' => $row['created_at'] ?? null,
                'url' => !empty($row['user_id']) ? panel_page_url('user', ['id' => $row['user_id']]) : panel_page_url('logs'),
            ];
        }
    }

    usort($items, fn (array $a, array $b): int => (strtotime((string) ($b['created_at'] ?? '')) ?: 0) <=> (strtotime((string) ($a['created_at'] ?? '')) ?: 0));
    return array_slice($items, 0, 160);
}

function panel_fetch_logs(int $limit = 12): array
{
    return fetch_all('SELECT admin_activity_logs.*, profiles.name AS admin_name FROM admin_activity_logs LEFT JOIN profiles ON profiles.user_id = admin_activity_logs.admin_id ORDER BY admin_activity_logs.created_at DESC LIMIT ' . max(1, min(50, $limit)));
}

function panel_operational_settings(): array
{
    return [
        'registration_open' => ['type' => 'bool', 'label' => 'Registration open', 'hint' => 'Allow new Vibely accounts to register.'],
        'maintenance_mode' => ['type' => 'bool', 'label' => 'Maintenance mode', 'hint' => 'Temporarily restrict public app access. Admin login remains available.'],
        'support_email' => ['type' => 'string', 'label' => 'Support email', 'hint' => 'Public support contact shown to users.'],
        'support_text' => ['type' => 'string', 'label' => 'Support text', 'hint' => 'Short support helper text for public pages.'],
        'pre_join_enabled' => ['type' => 'bool', 'label' => 'Pre-join enabled', 'hint' => 'Allow website visitors to join the early-access list.'],
        'reports_enabled' => ['type' => 'bool', 'label' => 'Reports enabled', 'hint' => 'Allow users to report unsafe profiles and messages.'],
        'blocks_enabled' => ['type' => 'bool', 'label' => 'Blocked users enabled', 'hint' => 'Allow users to block and hide other members.'],
    ];
}

function panel_integration_status_cards(): array
{
    $config = $GLOBALS['config'] ?? [];
    $firebaseConfigured = !empty($config['firebase']['enabled'])
        && !empty($config['firebase']['project_id'])
        && !empty($config['firebase']['credentials_path']);
    $payuConfigured = !empty($config['payu']['merchant_key']) && !empty($config['payu']['merchant_salt']);
    $referralEnabled = (bool) app_setting('referrals_enabled') && table_exists('referral_codes') && table_exists('referrals');

    return [
        ['label' => 'Firebase', 'status' => $firebaseConfigured ? 'Enabled' : 'Disabled', 'note' => $firebaseConfigured ? 'Credentials configured server-side' : 'Missing server configuration'],
        ['label' => 'PayU', 'status' => $payuConfigured ? 'Enabled' : 'Disabled', 'note' => 'Mode: ' . strtoupper((string) ($config['payu']['env'] ?? 'production')) . ' / secrets hidden'],
        ['label' => 'Referrals', 'status' => $referralEnabled ? 'Enabled' : 'Disabled', 'note' => 'Referral tables and setting status only'],
        ['label' => 'Reports', 'status' => app_setting('reports_enabled') ? 'Enabled' : 'Disabled', 'note' => 'User safety reports toggle'],
        ['label' => 'Blocks', 'status' => app_setting('blocks_enabled') ? 'Enabled' : 'Disabled', 'note' => 'Block relationships toggle'],
    ];
}

function panel_log_filters_from_request(): array
{
    $date = trim((string) ($_GET['date'] ?? ''));
    if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = '';
    }

    return [
        'admin' => trim((string) ($_GET['admin'] ?? '')),
        'action' => trim((string) ($_GET['action'] ?? '')),
        'target' => trim((string) ($_GET['target'] ?? '')),
        'date' => $date,
        'sort' => in_array((string) ($_GET['sort'] ?? ''), ['newest', 'oldest'], true) ? (string) $_GET['sort'] : 'newest',
    ];
}

function panel_fetch_admin_action_logs(array $filters, int $limit = 100, bool $looseActionTerms = false): array
{
    if (!table_exists('admin_activity_logs')) {
        return [];
    }

    $where = ['1=1'];
    $params = [];
    if (($filters['admin'] ?? '') !== '') {
        $adminSearch = (string) $filters['admin'];
        if (ctype_digit($adminSearch)) {
            $where[] = '(admin_activity_logs.admin_id = ? OR admin_users.display_name LIKE ? OR profiles.name LIKE ? OR users.email LIKE ?)';
            $like = '%' . $adminSearch . '%';
            array_push($params, (int) $adminSearch, $like, $like, $like);
        } else {
            $where[] = '(admin_users.display_name LIKE ? OR profiles.name LIKE ? OR users.email LIKE ?)';
            $like = '%' . $adminSearch . '%';
            array_push($params, $like, $like, $like);
        }
    }
    if (($filters['action'] ?? '') !== '') {
        if ($looseActionTerms) {
            $parts = array_values(array_filter(preg_split('/\s+/', (string) $filters['action']) ?: []));
            $clauses = [];
            foreach ($parts as $part) {
                $clauses[] = 'admin_activity_logs.action_type LIKE ?';
                $params[] = '%' . $part . '%';
            }
            if ($clauses) {
                $where[] = '(' . implode(' OR ', $clauses) . ')';
            }
        } else {
            $where[] = 'admin_activity_logs.action_type LIKE ?';
            $params[] = '%' . $filters['action'] . '%';
        }
    }
    if (($filters['target'] ?? '') !== '') {
        $target = (string) $filters['target'];
        if (ctype_digit($target)) {
            $where[] = 'admin_activity_logs.target_id = ?';
            $params[] = (int) $target;
        } else {
            $where[] = 'admin_activity_logs.target_type LIKE ?';
            $params[] = '%' . $target . '%';
        }
    }
    if (($filters['date'] ?? '') !== '') {
        $where[] = 'DATE(admin_activity_logs.created_at) = ?';
        $params[] = $filters['date'];
    }
    $order = ($filters['sort'] ?? 'newest') === 'oldest' ? 'ASC' : 'DESC';

    return fetch_all(
        'SELECT admin_activity_logs.*,
                NULL AS user_agent,
                users.email AS admin_email,
                profiles.name AS admin_name,
                admin_users.display_name AS admin_display_name
         FROM admin_activity_logs
         LEFT JOIN users ON users.id = admin_activity_logs.admin_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN admin_users ON admin_users.user_id = users.id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY admin_activity_logs.created_at ' . $order . '
         LIMIT ' . max(1, min(200, $limit)),
        $params
    );
}

function panel_fetch_application_logs(int $limit = 20): array
{
    if (!table_exists('application_logs')) {
        return [];
    }

    return fetch_all(
        'SELECT * FROM application_logs WHERE severity IN ("warning", "error") ORDER BY created_at DESC LIMIT ' . max(1, min(100, $limit))
    );
}

function panel_fetch_admin_users(): array
{
    if (!table_exists('admin_users')) {
        return [];
    }

    return fetch_all(
        'SELECT admin_users.*,
                users.email,
                users.account_status,
                users.last_active_at,
                profiles.name,
                COALESCE(token_counts.active_tokens, 0) AS active_tokens
         FROM admin_users
         INNER JOIN users ON users.id = admin_users.user_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN (
             SELECT user_id, COUNT(*) AS active_tokens
             FROM api_tokens
             WHERE revoked_at IS NULL AND expires_at > NOW()
             GROUP BY user_id
         ) token_counts ON token_counts.user_id = users.id
         ORDER BY FIELD(admin_users.admin_role, "owner", "moderator", "support"), admin_users.created_at ASC'
    );
}

function panel_user_manage_modal(array $member, array $admin): string
{
    $id = (int) $member['id'];
    $modalId = 'admin-user-modal-' . $id;
    $displayName = (string) ($member['name'] ?: 'No profile');
    $contact = (string) ($member['email'] ?: $member['phone'] ?: 'No contact info');
    $avatar = !empty($member['avatar_path'])
        ? '<img class="admin-user-modal-avatar" src="' . h(upload_url($member['avatar_path'])) . '" alt="User avatar">'
        : '<span class="admin-user-modal-avatar">' . h(panel_initials($member['name'] ?: $member['email'] ?: 'U')) . '</span>';
    $canMutate = panel_can($admin, 'users') && (($member['role'] ?? 'member') !== 'admin');

    $html = '<dialog class="admin-user-modal" id="' . h($modalId) . '">';
    $html .= '<div class="admin-user-modal-card">';
    $html .= '<button class="admin-user-modal-close" type="button" data-close-user-modal aria-label="Close">×</button>';
    $html .= '<div class="admin-user-modal-head">' . $avatar . '<div><p>Manage user</p><h2>' . h($displayName) . '</h2><small>' . h($contact) . '</small></div></div>';
    $html .= '<div class="admin-user-modal-badges">' . panel_user_state_indicator((string) ($member['account_status'] ?: 'unknown'), 'status') . panel_user_state_indicator(!empty($member['is_verified']) ? 'Verified' : 'Unverified', 'verification') . panel_user_state_indicator((string) ($member['active_plan_name'] ?: 'Free'), 'premium') . '</div>';
    $html .= '<dl class="admin-user-modal-meta">';
    $html .= '<div><dt>Joined</dt><dd>' . h(panel_date($member['created_at'] ?? null)) . '</dd></div>';
    $html .= '<div><dt>Last active</dt><dd>' . h(panel_time($member['last_active_at'] ?? null)) . '</dd></div>';
    $html .= '<div><dt>Status</dt><dd>' . h((string) ($member['account_status'] ?: '-')) . '</dd></div>';
    $html .= '<div><dt>Premium</dt><dd>' . h((string) ($member['active_plan_name'] ?: 'Free')) . '</dd></div>';
    $html .= '</dl>';
    $html .= '<div class="admin-user-modal-actions">';
    $html .= '<a class="admin-modal-primary" href="' . h(panel_page_url('user', ['id' => $id])) . '">View Profile</a>';
    if ($canMutate) {
        $html .= panel_user_verify_action_form($member);
        if (($member['account_status'] ?? '') === 'suspended') {
            $html .= panel_user_status_action_form($id, 'active', 'Unsuspend', false, 'Unsuspend this user?');
        }
    }
    $html .= '</div>';
    if ($canMutate) {
        $html .= '<div class="admin-user-modal-danger-zone"><p>Danger zone</p>';
        if (($member['account_status'] ?? '') !== 'suspended') {
            $html .= panel_user_status_action_form($id, 'suspended', 'Suspend', true, 'Suspend this user?', 'Suspend reason');
        }
        $html .= panel_user_status_action_form($id, 'deleted', 'Soft Delete', true, 'Soft delete this user?', 'Delete reason');
        $html .= panel_user_force_logout_action_form($id);
        $html .= '</div>';
    }
    $html .= '</div></dialog>';

    return $html;
}

function panel_user_verify_action_form(array $member): string
{
    $id = (int) $member['id'];
    $verify = empty($member['is_verified']) ? ['1', 'Verify'] : ['0', 'Unverify'];

    return '<form class="admin-menu-form" method="post">' . csrf_field() . panel_admin_return_field() . '<input type="hidden" name="action" value="admin_user_verify"><input type="hidden" name="user_id" value="' . h((string) $id) . '"><button class="admin-menu-action" name="verified" value="' . $verify[0] . '" type="submit">' . h($verify[1]) . '</button></form>';
}

function panel_user_status_action_form(int $userId, string $status, string $label, bool $danger, string $confirm, string $placeholder = ''): string
{
    $reasonAttrs = $placeholder !== ''
        ? ' data-confirm-reason="1" data-confirm-placeholder="' . h($placeholder) . '"'
        : '';

    return '<form class="admin-menu-form" method="post" data-confirm="' . h($confirm) . '"' . $reasonAttrs . '>' . csrf_field() . panel_admin_return_field() . '<input type="hidden" name="action" value="admin_user_status"><input type="hidden" name="user_id" value="' . h((string) $userId) . '"><button class="admin-menu-action' . ($danger ? ' danger' : '') . '" name="status" value="' . h($status) . '" type="submit">' . h($label) . '</button></form>';
}

function panel_user_force_logout_action_form(int $userId): string
{
    return '<form class="admin-menu-form" method="post" data-confirm="Force logout this user from the native app?" data-confirm-reason="1" data-confirm-placeholder="Logout reason">' . csrf_field() . panel_admin_return_field() . '<input type="hidden" name="action" value="admin_force_logout"><input type="hidden" name="user_id" value="' . h((string) $userId) . '"><button class="admin-menu-action danger" type="submit">Force Logout</button></form>';
}

function panel_user_action_forms(array $member): string
{
    $id = (int) $member['id'];
    $verify = empty($member['is_verified']) ? ['1', 'Verify'] : ['0', 'Unverify'];
    $status = $member['account_status'] === 'suspended' ? ['active', 'Unsuspend'] : ['suspended', 'Suspend'];
    $html = '<form class="admin-menu-form" method="post">' . csrf_field() . '<input type="hidden" name="action" value="admin_user_verify"><input type="hidden" name="user_id" value="' . h((string) $id) . '"><button class="admin-menu-action" name="verified" value="' . $verify[0] . '" type="submit">' . h($verify[1]) . '</button></form>';
    if ($status[0] === 'active') {
        $html .= '<form class="admin-menu-form" method="post" data-confirm="Unsuspend this user?">' . csrf_field() . '<input type="hidden" name="action" value="admin_user_status"><input type="hidden" name="user_id" value="' . h((string) $id) . '"><button class="admin-menu-action" name="status" value="active" type="submit">Unsuspend</button></form>';
    } else {
        $html .= '<form class="admin-menu-form" method="post" data-confirm="Suspend this user?" data-confirm-reason="1" data-confirm-placeholder="Suspend reason">' . csrf_field() . '<input type="hidden" name="action" value="admin_user_status"><input type="hidden" name="user_id" value="' . h((string) $id) . '"><button class="admin-menu-action danger" name="status" value="suspended" type="submit">Suspend</button></form>';
    }
    $html .= '<form class="admin-menu-form" method="post" data-confirm="Soft delete this user?" data-confirm-reason="1" data-confirm-placeholder="Delete reason">' . csrf_field() . '<input type="hidden" name="action" value="admin_user_status"><input type="hidden" name="user_id" value="' . h((string) $id) . '"><button class="admin-menu-action danger" name="status" value="deleted" type="submit">Soft Delete</button></form>';
    $html .= '<form class="admin-menu-form" method="post" data-confirm="Force logout this user from the native app?" data-confirm-reason="1" data-confirm-placeholder="Logout reason">' . csrf_field() . '<input type="hidden" name="action" value="admin_force_logout"><input type="hidden" name="user_id" value="' . h((string) $id) . '"><button class="admin-menu-action danger" type="submit">Force Logout</button></form>';
    return $html;
}

function panel_status_form(int $userId, string $status, string $label): string
{
    $needsReason = in_array($status, ['suspended', 'deleted'], true);
    $reasonAttrs = $needsReason
        ? ' data-confirm-reason="1" data-confirm-placeholder="' . h($label . ' reason') . '"'
        : '';
    return '<form method="post" data-confirm="' . h($label) . ' this user?"' . $reasonAttrs . '>' . csrf_field() . '<input type="hidden" name="action" value="admin_user_status"><input type="hidden" name="user_id" value="' . h((string) $userId) . '"><button name="status" value="' . h($status) . '" type="submit">' . h($label) . '</button></form>';
}

function panel_force_logout_form(int $userId): string
{
    return '<form method="post" data-confirm="Force logout this user from every active native session?" data-confirm-reason="1" data-confirm-placeholder="Logout reason">' . csrf_field() . '<input type="hidden" name="action" value="admin_force_logout"><input type="hidden" name="user_id" value="' . h((string) $userId) . '"><button type="submit">Force Logout</button></form>';
}

function panel_warn_form(int $userId, string $reason, string $note): string
{
    return '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="admin_warn_user"><input type="hidden" name="user_id" value="' . h((string) $userId) . '"><input type="hidden" name="reason" value="' . h($reason) . '"><input type="hidden" name="note" value="' . h($note) . '"><button type="submit">Warn</button></form>';
}

function panel_report_status_form(array $report, string $status, string $label): string
{
    $action = ($report['report_type'] ?? 'user') === 'message' ? 'admin_message_report_status' : 'admin_report_status';
    $confirm = in_array($status, ['resolved', 'dismissed'], true) ? ' data-confirm="' . h($label) . ' this report?"' : '';
    return '<form method="post"' . $confirm . '>' . csrf_field() . '<input type="hidden" name="action" value="' . h($action) . '"><input type="hidden" name="report_id" value="' . h((string) $report['id']) . '"><input class="admin-reason-input" name="admin_note" placeholder="Admin note"><button name="status" value="' . h($status) . '" type="submit">' . h($label) . '</button></form>';
}

function panel_verify_form(int $requestId, string $status, string $label): string
{
    $needsReason = in_array($status, ['rejected', 'needs_review'], true);
    $confirm = in_array($status, ['rejected'], true) ? ' data-confirm="Reject this verification request?"' : '';
    return '<form method="post"' . $confirm . '>' . csrf_field() . '<input type="hidden" name="action" value="admin_verify"><input type="hidden" name="request_id" value="' . h((string) $requestId) . '"><input class="admin-reason-input" name="admin_note" placeholder="' . h($needsReason ? $label . ' reason' : 'Admin note') . '"' . ($needsReason ? ' required' : '') . '><button name="status" value="' . h($status) . '" type="submit">' . h($label) . '</button></form>';
}

function panel_direct_user_verify_form(int $userId, bool $verify): string
{
    return '<form method="post"' . (!$verify ? ' data-confirm="Unverify this profile?"' : '') . '>' . csrf_field() . '<input type="hidden" name="action" value="admin_user_verify"><input type="hidden" name="redirect_to" value="profile-review"><input type="hidden" name="user_id" value="' . h((string) $userId) . '"><button name="verified" value="' . ($verify ? '1' : '0') . '" type="submit">' . h($verify ? 'Verify profile' : 'Unverify profile') . '</button></form>';
}

function panel_photo_form(int $imageId, string $status, string $label, string $redirect = 'photos', int $userId = 0): string
{
    $needsReason = in_array($status, ['rejected', 'needs_review'], true);
    $confirm = $status === 'rejected' ? ' data-confirm="Reject this photo?"' : '';
    $note = $needsReason
        ? '<input class="admin-reason-input" name="note" placeholder="' . h($label) . ' reason" required>'
        : '<input type="hidden" name="note" value="' . h($label) . ' by admin">';
    return '<form method="post"' . $confirm . '>' . csrf_field() . '<input type="hidden" name="action" value="admin_photo_status"><input type="hidden" name="image_id" value="' . h((string) $imageId) . '"><input type="hidden" name="redirect_to" value="' . h($redirect) . '"><input type="hidden" name="user_id" value="' . h((string) $userId) . '">' . $note . '<button name="status" value="' . h($status) . '" type="submit">' . h($label) . '</button></form>';
}

function panel_report_priority(string $reason, string $details): string
{
    $score = report_priority_score($reason, $details);
    return $score >= 80 ? 'Critical' : ($score >= 55 ? 'High' : ($score >= 30 ? 'Medium' : 'Low'));
}

function panel_log_feed(array $rows, string $field): string
{
    if (!$rows) {
        return '<p>No logs yet.</p>';
    }
    $html = '<div class="admin-feed">';
    foreach ($rows as $row) {
        $html .= '<div><span></span><b>' . h((string) ($row[$field] ?? 'event')) . '</b><p>' . h((string) ($row['status'] ?? $row['notes'] ?? $row['note'] ?? $row['message'] ?? '-')) . '</p><small>' . h(panel_time($row['created_at'] ?? null)) . '</small></div>';
    }
    return $html . '</div>';
}
