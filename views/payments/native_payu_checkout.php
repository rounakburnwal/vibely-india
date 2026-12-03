<!doctype html>
<?php
$payuEndpoint = payu_base_url();
$payuAllowedEndpoints = ['https://secure.payu.in/_payment', 'https://test.payu.in/_payment'];
$payuMissingFields = !empty($payuPayload) ? payu_payload_missing_required_fields($payuPayload) : [];
$payuCanSubmit = !empty($payuReady) && $payuMissingFields === [] && in_array($payuEndpoint, $payuAllowedEndpoints, true);
if (!$payuCanSubmit && empty($checkoutExpired) && function_exists('log_payment_event')) {
    log_payment_event(
        isset($payment['id']) ? (int) $payment['id'] : null,
        'payu_native_checkout_not_ready',
        'internal',
        [
            'missing_fields' => $payuMissingFields,
            'endpoint_allowed' => in_array($payuEndpoint, $payuAllowedEndpoints, true),
            'payload_keys' => array_keys($payuPayload ?? []),
            'ready' => !empty($payuReady),
        ],
        'failed'
    );
}
?>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vibely PayU Checkout</title>
    <style>
        body{font-family:Arial,sans-serif;background:#FBF7F2;color:#171514;padding:28px}
        .card{max-width:440px;margin:auto;background:#FFFDF9;border-radius:24px;padding:22px;box-shadow:0 12px 40px rgba(23,21,20,.08)}
        button{width:100%;border:0;border-radius:18px;background:#6F55EF;color:white;padding:15px;font-weight:700;font-size:16px}
        p{color:#746D66;line-height:1.5}
    </style>
</head>
<body>
    <div class="card">
        <?php if (!empty($checkoutExpired)): ?>
            <h2>Payment link expired</h2>
            <p><?= h($checkoutMessage ?? 'This payment link has expired. Please start a fresh premium checkout from the app.') ?></p>
        <?php else: ?>
            <h2>Opening PayU</h2>
            <p>Complete your secure payment. Vibely activates premium only after backend PayU verification.</p>
            <?php if ($payuCanSubmit): ?>
                <form id="payuForm" name="payuForm" method="post" action="<?= h($payuEndpoint) ?>" target="_self" accept-charset="UTF-8" autocomplete="off" enctype="application/x-www-form-urlencoded">
                    <?php foreach ($payuPayload as $key => $value): ?>
                        <input type="hidden" name="<?= h((string) $key) ?>" value="<?= h((string) $value) ?>">
                    <?php endforeach; ?>
                    <button id="payuSubmitButton" type="submit" formaction="<?= h($payuEndpoint) ?>" formmethod="post">Continue to secure PayU checkout</button>
                </form>
                <noscript><p>JavaScript is disabled. Tap the button above to continue to secure PayU checkout.</p></noscript>
                <script>
                    (function () {
                        var form = document.getElementById('payuForm');
                        var button = document.getElementById('payuSubmitButton');
                        function sendToPayU() {
                            if (!form) {
                                return;
                            }
                            if (form.requestSubmit) {
                                form.requestSubmit();
                            } else {
                                form.submit();
                            }
                        }
                        if (button) {
                            button.addEventListener('click', function () {
                                window.setTimeout(sendToPayU, 0);
                            });
                        }
                        window.setTimeout(sendToPayU, 450);
                        window.addEventListener('load', function () {
                            window.setTimeout(sendToPayU, 250);
                        });
                    })();
                </script>
            <?php else: ?>
                <p>PayU checkout is not ready. Please return to the app and start a fresh payment.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
