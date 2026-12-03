<?php
$user = require_auth();
$paymentId = (int) ($_GET['id'] ?? 0);
$payment = payment_for_user($paymentId, (int) $user['id']);
if (!$payment) {
    flash('error', 'Payment transaction not found.');
    redirect_to('premium');
}
$payuPayload = $payment['status'] === 'pending' ? payu_payload_for_payment($payment, $user) : [];
$payuReady = !empty($payuPayload['key']) && !empty($payuPayload['hash']);
?>
<section class="stack-page narrow">
    <div class="section-heading">
        <p class="eyebrow">Secure payment</p>
        <h1><?= h($payment['name']) ?></h1>
        <p>Complete your PayU payment. Vibely activates premium only after the backend validates the callback hash and transaction details.</p>
    </div>

    <article class="form-panel">
        <div class="payment-summary">
            <div>
                <span>Amount</span>
                <strong><?= money_rupee((int) $payment['amount']) ?> / week</strong>
            </div>
            <div>
                <span>Status</span>
                <strong><?= h(ucfirst($payment['status'])) ?></strong>
            </div>
            <div>
                <span>PayU transaction</span>
                <strong><?= h($payment['txnid']) ?></strong>
            </div>
            <div>
                <span>Gateway</span>
                <strong>PayU <?= h(ucfirst((string) (payu_config()['env'] ?? 'sandbox'))) ?></strong>
            </div>
        </div>

        <?php if ($payment['status'] === 'pending'): ?>
            <?php if ($payuReady): ?>
            <form method="post" action="<?= h(payu_base_url()) ?>" class="form-grid" id="payu-checkout-form">
                <?php foreach ($payuPayload as $key => $value): ?>
                    <input type="hidden" name="<?= h($key) ?>" value="<?= h((string) $value) ?>">
                <?php endforeach; ?>
                <button class="button primary full" type="submit">Continue to PayU</button>
            </form>
            <?php else: ?>
                <div class="empty-state">
                    <h2>PayU setup required</h2>
                    <p>Add your PayU merchant key, salt, and callback URLs in `.env` before live checkout.</p>
                </div>
            <?php endif; ?>
            <form method="post" class="form-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="payment_failed">
                <input type="hidden" name="payment_id" value="<?= h((string) $payment['id']) ?>">
                <button class="button ghost full" type="submit">Cancel payment</button>
            </form>
        <?php else: ?>
            <a class="button primary full" href="<?= h(app_url('premium')) ?>">Back to Premium</a>
        <?php endif; ?>

        <p class="form-note">Native Android opens PayU outside the app and refreshes subscription status after the backend verifies the payment callback.</p>
    </article>
</section>
