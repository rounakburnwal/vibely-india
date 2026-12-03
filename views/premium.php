<?php
$user = require_auth();
$tier = premium_tier_for_user((int) $user['id']);
$activeSubscription = active_subscription_for_user((int) $user['id']);
$plans = premium_plans();
?>
<section class="stack-page">
    <div class="premium-hero">
        <p class="eyebrow">Vibely Premium</p>
        <h1>More signal, more control.</h1>
        <p>See more of what matters, with calm weekly plans powered by PayU.</p>
        <?php if ($tier !== 'free' && $activeSubscription): ?>
            <span class="badge verified">Active <?= h($activeSubscription['name']) ?> until <?= h(date('M j', strtotime($activeSubscription['end_date']))) ?></span>
        <?php endif; ?>
    </div>

    <div class="plan-grid">
        <?php foreach ($plans as $plan): ?>
            <?php
            $features = json_list($plan['features_json'] ?? null);
            $isElite = $plan['slug'] === 'elite';
            ?>
            <article class="plan-card <?= $isElite ? 'featured' : '' ?>">
                <div class="plan-title-row">
                    <p class="eyebrow"><?= h($plan['name']) ?></p>
                    <?php if ($isElite): ?><span class="inline-badge">Most Popular</span><?php endif; ?>
                </div>
                <h2><?= money_rupee((int) $plan['price_inr']) ?><span>/week</span></h2>
                <ul>
                    <?php foreach ($features as $feature): ?>
                        <li><?= h($feature) ?></li>
                    <?php endforeach; ?>
                </ul>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="start_payu_payment">
                    <input type="hidden" name="plan_slug" value="<?= h($plan['slug']) ?>">
                    <button class="button <?= $isElite ? 'primary' : 'ghost' ?> full" type="submit">
                        <?= $tier === $plan['slug'] ? 'Renew plan' : 'Start secure payment' ?>
                    </button>
                </form>
                <p class="form-note">PayU-secured weekly billing. Premium activates only after verified server confirmation.</p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
