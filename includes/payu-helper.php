<?php

function payu_config(): array
{
    global $config;
    return $config['payu'] ?? [];
}

function payu_base_url(): string
{
    $config = payu_config();
    return in_array((string) ($config['env'] ?? 'sandbox'), ['production', 'live'], true)
        ? 'https://secure.payu.in/_payment'
        : 'https://test.payu.in/_payment';
}

function payu_required_request_fields(): array
{
    return ['key', 'txnid', 'amount', 'productinfo', 'firstname', 'email', 'phone', 'surl', 'furl', 'hash'];
}

function payu_payload_missing_required_fields(array $payload): array
{
    $missing = [];
    foreach (payu_required_request_fields() as $field) {
        if (trim((string) ($payload[$field] ?? '')) === '') {
            $missing[] = $field;
        }
    }

    return $missing;
}

function payu_payload_ready(array $payload): bool
{
    return payu_payload_missing_required_fields($payload) === [];
}

function payu_is_configured(): bool
{
    $config = payu_config();
    return !empty($config['enabled']) && !empty($config['merchant_key']) && !empty($config['merchant_salt']);
}

function payu_require_configured(): void
{
    if (!payu_is_configured()) {
        throw new RuntimeException('PayU is not configured yet. Please contact support.');
    }
}

function generatePayuTxnId(): string
{
    return 'payu_vibely_' . date('YmdHis') . '_' . bin2hex(random_bytes(5));
}

function payu_money(int $amount): string
{
    return number_format($amount, 2, '.', '');
}

function createPayuPaymentPayload(array $payment, array $plan, array $user): array
{
    payu_require_configured();

    $config = payu_config();
    $profile = profile_for_user((int) $user['id']);
    $firstname = trim((string) ($profile['name'] ?? 'Vibely Member'));
    $email = trim((string) ($user['email'] ?? ''));
    if ($email === '') {
        $email = 'member-' . (int) $user['id'] . '@vibely.local';
    }

    $phone = preg_replace('/\D+/', '', (string) ($user['phone'] ?? '')) ?: '';
    if (strlen($phone) === 12 && str_starts_with($phone, '91')) {
        $phone = substr($phone, -10);
    }
    if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        $phone = '9999999999';
    }

    $payload = [
        'key' => (string) ($config['merchant_key'] ?? ''),
        'txnid' => (string) $payment['txnid'],
        'amount' => payu_money((int) $payment['amount']),
        'productinfo' => (string) $plan['name'],
        'firstname' => substr($firstname, 0, 60),
        'email' => substr($email, 0, 120),
        'phone' => $phone,
        'surl' => payu_callback_url('payments/payu/success', 'success_url'),
        'furl' => payu_callback_url('payments/payu/failure', 'failure_url'),
        'udf1' => (string) $user['id'],
        'udf2' => (string) $plan['id'],
        'udf3' => (string) $payment['id'],
        'udf4' => '',
        'udf5' => '',
    ];
    $payload['hash'] = generatePayuRequestHash($payload);

    return $payload;
}

function payu_callback_url(string $route, string $configKey): string
{
    $config = payu_config();
    $configured = trim((string) ($config[$configKey] ?? ''));
    if ($configured !== '') {
        return $configured;
    }

    return app_url($route);
}

function generatePayuRequestHash(array $payload): string
{
    $config = payu_config();
    $fields = [
        $payload['key'] ?? '',
        $payload['txnid'] ?? '',
        $payload['amount'] ?? '',
        $payload['productinfo'] ?? '',
        $payload['firstname'] ?? '',
        $payload['email'] ?? '',
        $payload['udf1'] ?? '',
        $payload['udf2'] ?? '',
        $payload['udf3'] ?? '',
        $payload['udf4'] ?? '',
        $payload['udf5'] ?? '',
        '',
        '',
        '',
        '',
        '',
        $config['merchant_salt'] ?? '',
    ];

    return strtolower(hash('sha512', implode('|', $fields)));
}

function verifyPayuResponseHash(array $payload): bool
{
    $config = payu_config();
    if (!payu_is_configured() || !is_string($payload['key'] ?? null)
        || !hash_equals((string) $config['merchant_key'], $payload['key'])) {
        return false;
    }
    $fields = [
        $config['merchant_salt'] ?? '',
        $payload['status'] ?? '',
        '',
        '',
        '',
        '',
        '',
        $payload['udf5'] ?? '',
        $payload['udf4'] ?? '',
        $payload['udf3'] ?? '',
        $payload['udf2'] ?? '',
        $payload['udf1'] ?? '',
        $payload['email'] ?? '',
        $payload['firstname'] ?? '',
        $payload['productinfo'] ?? '',
        $payload['amount'] ?? '',
        $payload['txnid'] ?? '',
        $payload['key'] ?? '',
    ];
    $expected = strtolower(hash('sha512', implode('|', $fields)));
    $actual = strtolower((string) ($payload['hash'] ?? ''));

    return $actual !== '' && hash_equals($expected, $actual);
}

function handlePayuSuccess(array $payload): int
{
    return finalize_payu_payment($payload, true);
}

function handlePayuFailure(array $payload): void
{
    finalize_payu_payment($payload, false);
}
