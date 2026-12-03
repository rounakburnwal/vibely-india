<?php

if (PHP_VERSION_ID < 80100) {
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    $isApiRequest = strpos($requestUri, '/api') !== false || strpos($scriptName, '/api') !== false;

    if (!headers_sent()) {
        http_response_code(500);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        header('Content-Type: ' . ($isApiRequest ? 'application/json; charset=UTF-8' : 'text/html; charset=UTF-8'));
    }

    if ($isApiRequest) {
        echo json_encode([
            'success' => false,
            'message' => 'Vibely requires PHP 8.1 or higher. Please update hosting PHP version to 8.1/8.2/8.3.',
            'code' => 'server_error',
            'errors' => (object) [],
        ], JSON_UNESCAPED_SLASHES);
        exit;
    }

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Vibely PHP Version Required</title>';
    echo '<style>body{margin:0;background:#fbf7f2;color:#171514;font-family:Inter,Arial,sans-serif;display:grid;min-height:100vh;place-items:center;padding:24px}.card{max-width:560px;background:#fffdf9;border:1px solid #eadfd4;border-radius:24px;padding:28px;box-shadow:0 18px 50px rgba(39,31,25,.12)}h1{font-size:26px;margin:0 0 12px}p{color:#746d66;line-height:1.55}</style>';
    echo '</head><body><main class="card"><h1>Vibely requires PHP 8.1 or higher.</h1><p>Please update hosting PHP version to 8.1/8.2/8.3.</p><p>In cPanel, use MultiPHP Manager or Select PHP Version, then reload Vibely.</p></main></body></html>';
    exit;
}

if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle)
    {
        $haystack = (string) $haystack;
        $needle = (string) $needle;
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle)
    {
        $haystack = (string) $haystack;
        $needle = (string) $needle;
        if ($needle === '') {
            return true;
        }
        return substr($haystack, -strlen($needle)) === $needle;
    }
}

if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle)
    {
        return $needle === '' || strpos((string) $haystack, (string) $needle) !== false;
    }
}

function load_env_file($path)
{
    if (!is_file($path) || !is_readable($path)) {
        return 0;
    }

    $loaded = 0;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $key = ltrim($key, "\xEF\xBB\xBF");
        $value = trim($value, "\"'");
        if ($key !== '') {
            $existing = getenv($key);
            if (($existing === false || $existing === '') && function_exists('putenv')) {
                putenv($key . '=' . $value);
            }
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            $loaded++;
        }
    }

    return $loaded;
}

function env_value($key, $default = '')
{
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }

    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }

    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }

    return $default;
}

load_env_file(__DIR__ . '/.env');

$config = require __DIR__ . '/config/config.php';

define('APP_ROOT', __DIR__);

function normalize_base_url($configuredBaseUrl)
{
    $configuredBaseUrl = trim((string) $configuredBaseUrl);
    if ($configuredBaseUrl !== '' && preg_match('#^https?://#i', $configuredBaseUrl)) {
        return rtrim($configuredBaseUrl, '/');
    }

    $configuredPath = trim($configuredBaseUrl, '/');
    $configuredPath = $configuredPath === '' ? '' : '/' . $configuredPath;

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptDir = $scriptName !== '' ? dirname($scriptName) : '';
    $detectedPath = ($scriptDir === '' || $scriptDir === '.' || $scriptDir === '/') ? '' : rtrim($scriptDir, '/');
    if ($detectedPath === '/api' || $detectedPath === '/admin') {
        $detectedPath = '';
    } elseif (str_ends_with($detectedPath, '/api')) {
        $detectedPath = substr($detectedPath, 0, -4);
    } elseif (str_ends_with($detectedPath, '/admin')) {
        $detectedPath = substr($detectedPath, 0, -6);
    }

    if (PHP_SAPI !== 'cli' && $detectedPath !== '' && $configuredPath !== $detectedPath) {
        return $detectedPath;
    }

    if (PHP_SAPI !== 'cli' && $detectedPath === '' && $configuredPath !== '') {
        return '';
    }

    return $configuredPath;
}

function normalize_external_url($configuredUrl)
{
    $configuredUrl = trim((string) $configuredUrl);
    return preg_match('#^https?://#i', $configuredUrl) ? rtrim($configuredUrl, '/') : '';
}

define('BASE_URL', normalize_base_url($config['app']['base_url']));
define('ADMIN_BASE_URL', normalize_external_url($config['app']['admin_url'] ?? ''));

date_default_timezone_set($config['app']['timezone']);

$debug = !empty($config['app']['debug']);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('display_startup_errors', $debug ? '1' : '0');
ini_set('html_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || !empty($config['security']['force_secure_cookies']);
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=(self)');
}

$sessionPath = APP_ROOT . '/storage/sessions';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0755, true);
}
session_save_path($sessionPath);
ini_set('session.use_strict_mode', '1');
session_name($config['security']['session_name']);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $isSecure,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require APP_ROOT . '/src/helpers.php';
require APP_ROOT . '/src/database.php';
require APP_ROOT . '/src/auth.php';
require APP_ROOT . '/src/storage.php';
require APP_ROOT . '/src/logging.php';
require APP_ROOT . '/src/firebase.php';
require APP_ROOT . '/src/moderation.php';
require APP_ROOT . '/includes/payu-helper.php';
require APP_ROOT . '/includes/google-auth-helper.php';
require APP_ROOT . '/src/premium.php';
require APP_ROOT . '/src/referrals.php';
require APP_ROOT . '/src/repository.php';
require APP_ROOT . '/src/chat_media.php';
require APP_ROOT . '/src/actions.php';

try {
    ensure_user_blocks_table();
} catch (Throwable $e) {
    if (function_exists('log_security_event')) {
        log_security_event(null, 'runtime_table_guard_failed', ['table' => 'user_blocks']);
    }
}
