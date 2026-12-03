<?php

function api_referral_dashboard(): void
{
    $user = api_require_user();
    api_success('Referral dashboard loaded.', referral_dashboard_for_user((int) $user['id']));
}

function api_referral_apply(): void
{
    $user = api_require_user();
    $input = api_input();
    $dashboard = apply_referral_code_for_user((int) $user['id'], api_string($input, 'code', 32));
    api_success('Referral code applied.', $dashboard, 201);
}

function api_referral_process(): void
{
    $configuredSecret = trim((string) env_value('REFERRAL_PROCESS_SECRET', ''));
    $providedSecret = api_referral_process_secret_header();
    if ($configuredSecret === '' || $providedSecret === '' || !hash_equals($configuredSecret, $providedSecret)) {
        if (function_exists('log_security_event')) {
            log_security_event(null, 'referral_process_forbidden', [
                'has_configured_secret' => $configuredSecret !== '',
                'has_provided_secret' => $providedSecret !== '',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        }
        api_error('Forbidden.', 403, [], 'forbidden');
    }

    $processed = process_pending_referrals_batch();
    api_success('Referral rewards processed.', [
        'processed' => $processed,
    ]);
}

function api_referral_process_secret_header(): string
{
    $secret = (string) ($_SERVER['HTTP_X_REFERRAL_PROCESS_SECRET'] ?? '');
    if ($secret !== '') {
        return trim($secret);
    }

    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === 'x-referral-process-secret') {
                return trim((string) $value);
            }
        }
    }

    return '';
}
