<?php

return [
    'app' => [
        'name' => 'Vibely',
        'tagline' => 'Find your vibe.',
        'base_url' => env_value('VIBELY_BASE_URL', '/'),
        'admin_url' => env_value('VIBELY_ADMIN_URL', ''),
        'timezone' => env_value('VIBELY_TIMEZONE', 'Asia/Kolkata'),
        'environment' => env_value('VIBELY_ENV', 'local'),
        'debug' => env_value('VIBELY_DEBUG', '0') === '1',
        'support_email' => env_value('VIBELY_SUPPORT_EMAIL', 'support@example.invalid'),
    ],
    'db' => [
        'host' => env_value('VIBELY_DB_HOST', '127.0.0.1'),
        'port' => (int) env_value('VIBELY_DB_PORT', 3306),
        'name' => env_value('VIBELY_DB_NAME', 'vibely'),
        'database' => env_value('VIBELY_DB_NAME', 'vibely'),
        'user' => env_value('VIBELY_DB_USER', 'vibely'),
        'username' => env_value('VIBELY_DB_USER', 'vibely'),
        'pass' => env_value('VIBELY_DB_PASS', ''),
        'password' => env_value('VIBELY_DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],
    'payu' => [
        'enabled' => env_value('PAYU_ENABLED', '0') === '1',
        'env' => env_value('PAYU_ENV', 'sandbox'),
        'merchant_key' => env_value('PAYU_MERCHANT_KEY', ''),
        'merchant_salt' => env_value('PAYU_MERCHANT_SALT', ''),
        'success_url' => env_value('PAYU_SUCCESS_URL', ''),
        'failure_url' => env_value('PAYU_FAILURE_URL', ''),
        'webhook_url' => env_value('PAYU_WEBHOOK_URL', ''),
        'webhook_salt' => env_value('PAYU_WEBHOOK_SALT', ''),
    ],
    'firebase' => [
        'project_id' => env_value('FIREBASE_PROJECT_ID', ''),
        'credentials_path' => env_value('FIREBASE_CREDENTIALS_PATH', ''),
        'enabled' => env_value('FIREBASE_ENABLED', '0') === '1',
    ],
    'oauth' => [
        'google_web_client_id' => env_value('GOOGLE_WEB_CLIENT_ID', env_value('GOOGLE_CLIENT_ID', '')),
        'google_client_secret' => env_value('GOOGLE_CLIENT_SECRET', ''),
    ],
    'storage' => [
        'driver' => env_value('VIBELY_STORAGE_DRIVER', 'local'),
        'public_base_url' => env_value('VIBELY_PUBLIC_MEDIA_URL', ''),
        'private_root' => env_value('VIBELY_PRIVATE_STORAGE_ROOT', 'storage'),
    ],
    'security' => [
        'session_name' => 'vibely_session',
        'free_likes_per_day' => 8,
        'force_secure_cookies' => env_value('VIBELY_FORCE_SECURE_COOKIES', '0') === '1',
        'max_upload_bytes' => (int) env_value('VIBELY_MAX_UPLOAD_BYTES', 10485760),
    ],
];
