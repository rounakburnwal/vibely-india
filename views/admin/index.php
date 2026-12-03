<?php
$admin = $user;
$adminRole = admin_role_for_user((int) $admin['id']);
$adminProfile = profile_for_user((int) $admin['id']);
$adminName = $adminProfile['name'] ?? $admin['email'] ?? 'Admin';

$tabs = [
    'dashboard' => ['Dashboard', 'Pulse', 'overview'],
    'users' => ['Users', 'People', 'users_view'],
    'user-detail' => ['User Detail', 'Profile', 'users_view'],
    'verification' => ['Verification', 'Review', 'verification'],
    'photos' => ['Photo Review', 'Media', 'photos'],
    'reports' => ['Reports', 'Safety', 'reports_view'],
    'payments' => ['Payments', 'PayU', 'payments_view'],
    'matches' => ['Matches', 'Signals', 'overview'],
    'chat-safety' => ['Chat Safety', 'Risk', 'oversight'],
    'settings' => ['Settings', 'Config', 'settings'],
    'roles' => ['Roles', 'Access', 'settings'],
    'logs' => ['Logs', 'Audit', 'logs'],
];
$visibleTabs = array_filter($tabs, fn (array $item): bool => admin_ui_can($admin, $item[2]));
$tab = $_GET['tab'] ?? 'dashboard';
$tab = isset($visibleTabs[$tab]) ? $tab : 'dashboard';

$counts = admin_counts();
$dashboardStats = [
    ['Total users', $counts['users'], '+ real', 'Member base'],
    ['Active users', $counts['active_users'], 'live', 'Currently active status'],
    ['Verified users', $counts['verified_users'], 'badge', 'Trust coverage'],
    ['Suspended users', $counts['suspended_users'], 'moderation', 'Restricted accounts'],
    ['Premium users', $counts['premium_users'], 'active', 'Plus and Elite'],
    ['Plus users', $counts['plus_users'], 'weekly', 'Plus subscriptions'],
    ['Elite users', $counts['elite_users'], 'boosted', 'Elite subscriptions'],
    ['Today signups', $counts['new_today'], 'today', 'Since midnight'],
    ['Total matches', $counts['matches'], 'all time', 'Mutual likes'],
    ['Total messages', $counts['messages'], 'all time', 'Message volume'],
    ['Pending reports', $counts['reports'], 'queue', 'Needs review'],
    ['Pending verification', $counts['verification'], 'queue', 'Selfies waiting'],
    ['Today revenue', money_rupee((int) $counts['today_revenue']), 'PayU', 'Successful today'],
    ['Monthly revenue', money_rupee((int) $counts['monthly_revenue']), 'PayU', 'Successful MTD'],
    ['Failed payments', $counts['failed_payments'], 'PayU', 'Needs support'],
];

$userSearch = trim((string) ($_GET['q'] ?? ''));
$userFilter = (string) ($_GET['filter'] ?? '');
$usersPage = max(1, (int) ($_GET['page'] ?? 1));
$usersLimit = 15;
$usersOffset = ($usersPage - 1) * $usersLimit;
[$users, $usersTotal] = admin_fetch_users($userSearch, $userFilter, $usersLimit, $usersOffset);
$selectedUserId = (int) ($_GET['user_id'] ?? ($users[0]['id'] ?? 0));
$selectedUser = $selectedUserId ? admin_fetch_user_detail($selectedUserId) : null;

$verificationRows = admin_fetch_verifications();
$photoRows = admin_fetch_photos();
$reports = admin_fetch_reports((string) ($_GET['reason'] ?? ''), (string) ($_GET['status'] ?? ''));
$messageReports = admin_fetch_message_reports();
$payments = admin_fetch_payments((string) ($_GET['payment_status'] ?? ''), (string) ($_GET['plan'] ?? ''));
$subscriptions = admin_fetch_subscriptions();
$settings = admin_fetch_settings();
$logs = admin_fetch_logs();
$paymentLogs = admin_fetch_payment_logs();
$webhookLogs = admin_fetch_webhook_logs();
$moderationLogs = admin_fetch_moderation_logs();
$securityLogs = admin_fetch_security_logs();

$newUsersSeries = admin_series('SELECT DATE(created_at) AS label, COUNT(*) AS total FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at) ORDER BY DATE(created_at)');
$revenueSeries = admin_series('SELECT DATE(updated_at) AS label, COALESCE(SUM(amount), 0) AS total FROM payments WHERE gateway = "payu" AND status = "success" AND updated_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(updated_at) ORDER BY DATE(updated_at)');
$matchesSeries = admin_series('SELECT DATE(created_at) AS label, COUNT(*) AS total FROM matches WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at) ORDER BY DATE(created_at)');
$reportReasonSeries = admin_series('SELECT reason AS label, COUNT(*) AS total FROM reports GROUP BY reason ORDER BY total DESC LIMIT 7');
$topCities = fetch_all('SELECT city, COUNT(*) AS total FROM profiles WHERE city <> "" GROUP BY city ORDER BY total DESC LIMIT 5');
?>

<section class="admin-v2" data-admin-ui>
    <aside class="admin-sidebar">
        <a class="admin-logo" href="<?= h(app_url('admin')) ?>"><img class="admin-logo-mark" src="<?= h(asset_url('icons/vibely-logo.png')) ?>" alt="Vibely"><strong>Vibely</strong><em><?= h($adminRole) ?></em></a>
        <nav class="admin-side-nav" aria-label="Admin navigation">
            <?php foreach ($visibleTabs as $key => [$label, $hint]): ?>
                <a class="<?= $tab === $key ? 'active' : '' ?>" href="<?= h(app_url('admin', ['tab' => $key])) ?>"><span><?= h(substr($label, 0, 2)) ?></span><b><?= h($label) ?></b><small><?= h($hint) ?></small></a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-side-card"><p>Safety health</p><strong><?= h((string) max(0, 100 - (int) $counts['reports'])) ?>%</strong><span><?= h((string) $counts['reports']) ?> pending reports</span></div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="admin-menu-toggle" type="button" data-admin-menu>Menu</button>
            <form class="admin-search" method="get">
                <input type="hidden" name="route" value="admin"><input type="hidden" name="tab" value="users">
                <span>Search</span><input type="search" name="q" value="<?= h($userSearch) ?>" placeholder="Search users, reports, payments">
            </form>
            <div class="admin-top-actions">
                <button type="button" class="admin-pill">Last 30 days</button>
                <button type="button" class="admin-icon-btn" data-admin-toast="<?= h((string) $counts['reports']) ?> pending reports">N</button>
                <button type="button" class="admin-icon-btn" data-admin-toast="Theme toggle placeholder">T</button>
                <a class="admin-profile-chip" href="<?= h(app_url('settings')) ?>"><span><?= h(strtoupper(substr($adminName, 0, 1))) ?></span><b><?= h($adminName) ?></b></a>
            </div>
        </header>

        <main class="admin-content">
            <?php if ($tab === 'dashboard'): ?>
                <div class="admin-hero"><div><p class="admin-kicker">Live platform command</p><h1>Vibely operations pulse</h1><p>Real growth, trust, PayU revenue, and safety signals from MySQL.</p></div><a class="admin-hero-link" href="<?= h(app_url('admin', ['tab' => 'reports'])) ?>">Review safety queue</a></div>
                <div class="admin-stat-grid">
                    <?php foreach ($dashboardStats as [$label, $value, $trend, $note]): ?><article class="admin-stat-card"><p><?= h($label) ?></p><strong><?= is_numeric($value) ? h((string) $value) : $value ?></strong><span><?= h((string) $trend) ?> / <?= h($note) ?></span></article><?php endforeach; ?>
                </div>
                <div class="admin-grid two">
                    <?= admin_chart_card('New users by day', 'Recent signup velocity', admin_chart_values($newUsersSeries)) ?>
                    <?= admin_chart_card('Revenue by day', 'PayU successful payments only', admin_chart_values($revenueSeries)) ?>
                    <?= admin_chart_card('Matches by day', 'New mutual likes', admin_chart_values($matchesSeries)) ?>
                    <?= admin_chart_card('Reports by reason', 'Safety queue composition', admin_chart_values($reportReasonSeries)) ?>
                </div>
                <div class="admin-grid three">
                    <article class="admin-panel"><h2>Recent activity</h2><div class="admin-feed"><?php foreach ($logs as $log): ?><div><span></span><b><?= h($log['action_type']) ?></b><p><?= h($log['admin_name'] ?: 'Admin') ?> / <?= h($log['target_type'] ?: 'system') ?><?= $log['target_id'] ? ' #' . h((string) $log['target_id']) : '' ?></p><small><?= h(admin_time($log['created_at'])) ?></small></div><?php endforeach; ?><?= $logs ? '' : '<p>No admin activity yet.</p>' ?></div></article>
                    <article class="admin-panel"><h2>Top active cities</h2><?php foreach ($topCities as $city): ?><div class="admin-meter"><span><?= h($city['city'] ?: 'Unknown') ?></span><b style="width: <?= h((string) min(100, max(8, (int) $city['total'] * 10))) ?>%"></b><em><?= h((string) $city['total']) ?></em></div><?php endforeach; ?><?= $topCities ? '' : '<p>No city data yet.</p>' ?></article>
                    <article class="admin-panel alert-panel"><h2>Safety alerts</h2><p><?= h((string) $counts['reports']) ?> pending user reports.</p><p><?= h((string) $counts['verification']) ?> selfie verifications waiting.</p><p><?= h((string) $counts['pending_photos']) ?> profile photos need review.</p><a class="admin-panel-link" href="<?= h(app_url('admin', ['tab' => 'verification'])) ?>">Open review queue</a></article>
                </div>

            <?php elseif ($tab === 'users'): ?>
                <?= admin_page_head('Users management', 'Search, filter, and moderate real Vibely members.') ?>
                <form class="admin-filter-bar" method="get">
                    <input type="hidden" name="route" value="admin"><input type="hidden" name="tab" value="users">
                    <input type="search" name="q" value="<?= h($userSearch) ?>" placeholder="Search by name, email, phone, city">
                    <?php foreach (['active', 'verified', 'premium', 'suspended'] as $filter): ?><button class="<?= $userFilter === $filter ? 'active' : '' ?>" name="filter" value="<?= h($filter) ?>" type="submit"><?= h(ucfirst($filter)) ?></button><?php endforeach; ?>
                </form>
                <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>User</th><th>Age</th><th>City</th><th>Verification</th><th>Premium</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead><tbody>
                    <?php foreach ($users as $member): ?><tr>
                        <td data-label="User"><div class="admin-user-cell"><span><?= h(admin_initials($member['name'] ?: $member['email'] ?: 'U')) ?></span><strong><?= h($member['name'] ?: 'No profile') ?></strong></div><small><?= h($member['email'] ?: $member['phone'] ?: '') ?></small></td>
                        <td data-label="Age"><?= h((string) ((int) $member['age'] ?: '-')) ?></td><td data-label="City"><?= h($member['city'] ?: '-') ?></td>
                        <td data-label="Verification"><?= admin_badge($member['is_verified'] ? 'Verified' : 'Unverified') ?></td><td data-label="Premium"><?= admin_badge($member['premium_plan'] ?: 'free') ?></td><td data-label="Status"><?= admin_badge($member['account_status']) ?></td><td data-label="Joined"><?= h(admin_date($member['created_at'])) ?></td>
                        <td data-label="Actions"><div class="admin-action-row compact"><a href="<?= h(app_url('admin', ['tab' => 'user-detail', 'user_id' => $member['id']])) ?>">View</a><?php if (admin_ui_can($admin, 'users') && $member['role'] !== 'admin'): ?><?= admin_user_action_forms($member) ?><?php endif; ?></div></td>
                    </tr><?php endforeach; ?><?= $users ? '' : '<tr><td colspan="8">No users found.</td></tr>' ?>
                </tbody></table></div>
                <div class="admin-pagination"><span><?= h((string) $usersTotal) ?> users</span><?php if ($usersPage > 1): ?><a href="<?= h(app_url('admin', ['tab' => 'users', 'q' => $userSearch, 'filter' => $userFilter, 'page' => $usersPage - 1])) ?>">Previous</a><?php endif; ?><?php if ($usersOffset + $usersLimit < $usersTotal): ?><a href="<?= h(app_url('admin', ['tab' => 'users', 'q' => $userSearch, 'filter' => $userFilter, 'page' => $usersPage + 1])) ?>">Next</a><?php endif; ?></div>

            <?php elseif ($tab === 'user-detail'): ?>
                <?= admin_page_head('User detail', 'Profile, reports, subscription, activity, and moderation history.') ?>
                <?php if ($selectedUser): ?>
                    <div class="admin-detail-layout">
                        <article class="admin-profile-card"><div class="admin-avatar-xl"><?= h(admin_initials($selectedUser['name'] ?: $selectedUser['email'] ?: 'U')) ?></div><h2><?= h($selectedUser['name'] ?: 'No profile') ?></h2><p><?= h(($selectedUser['age'] ?: '-') . ' / ' . ($selectedUser['city'] ?: '-') . ' / ' . ($selectedUser['dating_intention'] ?: '-')) ?></p><div class="admin-chip-row"><?= admin_badge($selectedUser['is_verified'] ? 'Verified' : 'Unverified') ?><?= admin_badge($selectedUser['premium_plan'] ?: 'free') ?><?= admin_badge($selectedUser['account_status']) ?></div><?php if (admin_ui_can($admin, 'users') && $selectedUser['role'] !== 'admin'): ?><div class="admin-action-row"><?= admin_user_action_forms($selectedUser) ?></div><?php endif; ?></article>
                        <article class="admin-panel"><h2>Photos gallery</h2><div class="admin-photo-grid-demo"><?php foreach ($selectedUser['photos'] as $photo): ?><img src="<?= h(upload_url($photo['thumbnail_path'] ?: $photo['path'])) ?>" alt="Profile photo"><?php endforeach; ?><?= $selectedUser['photos'] ? '' : '<span>No photos</span>' ?></div></article>
                        <article class="admin-panel"><h2>Prompts</h2><?php foreach ($selectedUser['prompts'] as $prompt): ?><p><b><?= h($prompt['prompt']) ?></b> <?= h($prompt['answer']) ?></p><?php endforeach; ?><?= $selectedUser['prompts'] ? '' : '<p>No prompts yet.</p>' ?><h2>Interests</h2><p><?= h(implode(', ', json_list($selectedUser['interests_json'] ?? null)) ?: '-') ?></p></article>
                        <article class="admin-panel"><h2>Reports against user</h2><?php foreach ($selectedUser['reports'] as $report): ?><p><?= admin_badge($report['status']) ?> <?= h($report['reason']) ?> / <?= h(admin_date($report['created_at'])) ?></p><?php endforeach; ?><?= $selectedUser['reports'] ? '' : '<p>No reports against this user.</p>' ?></article>
                        <article class="admin-panel"><h2>Subscription</h2><p><?= h($selectedUser['subscription']['plan_name'] ?? 'Free') ?> / <?= h($selectedUser['subscription']['status'] ?? 'inactive') ?></p><p><?= h(isset($selectedUser['subscription']['end_date']) ? admin_date($selectedUser['subscription']['end_date']) : 'No active expiry') ?></p></article>
                        <article class="admin-panel wide"><h2>Moderation notes</h2><?php if (admin_ui_can($admin, 'users')): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="admin_user_note"><input type="hidden" name="user_id" value="<?= h((string) $selectedUser['id']) ?>"><textarea name="admin_note" placeholder="Admin note"><?= h($selectedUser['admin_note'] ?? '') ?></textarea><button type="submit">Save note</button></form><?php else: ?><p><?= h($selectedUser['admin_note'] ?: 'No notes visible.') ?></p><?php endif; ?></article>
                    </div>
                <?php else: ?><article class="admin-panel"><h2>No user selected</h2><p>Open a user from the users page.</p></article><?php endif; ?>

            <?php elseif ($tab === 'verification'): ?>
                <?= admin_page_head('Verification review', 'Private selfies are served only through the protected admin file route.') ?>
                <div class="admin-card-grid"><?php foreach ($verificationRows as $row): ?><article class="admin-review-card"><div class="admin-review-photos"><span><?= h($row['name'] ?: 'Profile') ?></span><?php if ($row['selfie_path']): ?><img src="<?= h(verification_file_url((int) $row['id'])) ?>" alt="Verification selfie"><?php else: ?><span>No selfie</span><?php endif; ?></div><h2><?= h($row['name'] ?: $row['email'] ?: 'User #' . $row['user_id']) ?></h2><p><?= h($row['city'] ?: '-') ?> / <?= h(admin_time($row['created_at'])) ?></p><?php if (admin_ui_can($admin, 'verification')): ?><div class="admin-action-row"><?= admin_verify_form((int) $row['id'], 'approved', 'Approve') ?><?= admin_verify_form((int) $row['id'], 'rejected', 'Reject') ?></div><?php endif; ?></article><?php endforeach; ?><?= $verificationRows ? '' : '<article class="admin-panel"><h2>No pending verifications</h2><p>The queue is clear.</p></article>' ?></div>

            <?php elseif ($tab === 'photos'): ?>
                <?= admin_page_head('Photo moderation', 'Approve photos for discover visibility or reject unsafe uploads.') ?>
                <div class="admin-card-grid"><?php foreach ($photoRows as $photo): ?><article class="admin-review-card"><div class="admin-photo-grid-demo"><img src="<?= h(upload_url($photo['thumbnail_path'] ?: $photo['path'])) ?>" alt="Pending profile photo"></div><h2><?= h($photo['name'] ?: $photo['email'] ?: 'User #' . $photo['user_id']) ?></h2><p><?= h($photo['mime_type'] ?: 'image') ?> / <?= h(admin_time($photo['created_at'])) ?></p><?php if (admin_ui_can($admin, 'photos')): ?><div class="admin-action-row"><?= admin_photo_form((int) $photo['id'], 'approved', 'Approve') ?><?= admin_photo_form((int) $photo['id'], 'rejected', 'Reject') ?></div><?php endif; ?></article><?php endforeach; ?><?= $photoRows ? '' : '<article class="admin-panel"><h2>No pending photos</h2><p>The photo queue is clear.</p></article>' ?></div>

            <?php elseif ($tab === 'reports'): ?>
                <?= admin_page_head('Reports and safety', 'Review real reports, warn users, suspend accounts, and log outcomes.') ?>
                <form class="admin-filter-bar" method="get"><input type="hidden" name="route" value="admin"><input type="hidden" name="tab" value="reports"><input name="reason" value="<?= h((string) ($_GET['reason'] ?? '')) ?>" placeholder="Reason"><button name="status" value="pending" type="submit">Pending</button><button name="status" value="reviewing" type="submit">Reviewing</button><button name="status" value="resolved" type="submit">Resolved</button><button name="status" value="dismissed" type="submit">Dismissed</button></form>
                <div class="admin-card-grid"><?php foreach ($reports as $report): ?><article class="admin-report-card"><div><?= admin_badge(admin_report_priority($report['reason'], $report['details'] ?? '')) ?><?= admin_badge($report['status']) ?></div><h2><?= h($report['reason']) ?></h2><p>Reporter: <?= h($report['reporter_name'] ?: $report['reporter_email'] ?: 'User #' . $report['reporter_user_id']) ?></p><p>Reported: <?= h($report['reported_name'] ?: $report['reported_email'] ?: 'User #' . $report['reported_user_id']) ?></p><p><?= h($report['details'] ?: 'No note provided.') ?></p><?php if (admin_ui_can($admin, 'reports')): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="admin_report_status"><input type="hidden" name="report_id" value="<?= h((string) $report['id']) ?>"><textarea name="admin_note" placeholder="Admin note"><?= h($report['admin_note'] ?? '') ?></textarea><div class="admin-action-row"><button name="status" value="reviewing" type="submit">Review</button><button name="status" value="resolved" type="submit">Resolve</button><button name="status" value="dismissed" type="submit">Dismiss</button></div></form><div class="admin-action-row"><?= admin_warn_form((int) $report['reported_user_id'], $report['reason'], $report['details'] ?? '') ?><?= admin_status_form((int) $report['reported_user_id'], 'suspended', 'Suspend') ?></div><?php endif; ?></article><?php endforeach; ?><?= $reports ? '' : '<article class="admin-panel"><h2>No reports found</h2><p>Try a different filter.</p></article>' ?></div>
                <article class="admin-panel wide"><h2>Reported messages</h2><p>Only specifically reported message content is shown here for moderation.</p><?php foreach ($messageReports as $report): ?><div class="admin-feed"><div><span></span><b><?= h($report['reason']) ?> / <?= h($report['status']) ?></b><p><?= h($report['body']) ?></p><small><?= h(admin_time($report['created_at'])) ?></small></div></div><?php endforeach; ?><?= $messageReports ? '' : '<p>No reported messages.</p>' ?></article>

            <?php elseif ($tab === 'payments'): ?>
                <?= admin_page_head('Payments and subscriptions', 'Real PayU-only payments, subscriptions, callback health, and owner controls.') ?>
                <div class="admin-stat-grid compact"><?php foreach ([['Successful payments', $counts['successful_payments']], ['Failed payments', $counts['failed_payments']], ['Pending payments', admin_count_pending_payments()], ['Plus users', $counts['plus_users']], ['Elite users', $counts['elite_users']], ['Revenue MTD', money_rupee((int) $counts['monthly_revenue'])]] as [$label, $value]): ?><article class="admin-stat-card"><p><?= h($label) ?></p><strong><?= is_numeric($value) ? h((string) $value) : $value ?></strong><span>PayU only</span></article><?php endforeach; ?></div>
                <form class="admin-filter-bar" method="get"><input type="hidden" name="route" value="admin"><input type="hidden" name="tab" value="payments"><input type="date" name="from" value="<?= h((string) ($_GET['from'] ?? '')) ?>"><button name="payment_status" value="success" type="submit">Success</button><button name="payment_status" value="failed" type="submit">Failed</button><button name="payment_status" value="pending" type="submit">Pending</button><button name="plan" value="elite" type="submit">Elite</button></form>
                <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>User</th><th>Plan</th><th>Amount</th><th>PayU txnid</th><th>mihpayid</th><th>Mode</th><th>Status</th><th>Hash</th><th>Date</th><th>Detail</th></tr></thead><tbody><?php foreach ($payments as $payment): ?><tr><td data-label="User"><?= h($payment['name'] ?: $payment['email'] ?: 'User #' . $payment['user_id']) ?></td><td data-label="Plan"><?= h($payment['plan_name']) ?></td><td data-label="Amount"><?= money_rupee((int) $payment['amount']) ?></td><td data-label="PayU txnid"><?= h($payment['txnid']) ?></td><td data-label="mihpayid"><?= h($payment['payu_mihpayid'] ?: '-') ?></td><td data-label="Mode"><?= h($payment['payment_mode'] ?: '-') ?></td><td data-label="Status"><?= admin_badge($payment['status']) ?></td><td data-label="Hash"><?= admin_badge($payment['hash_verified'] ? 'verified' : 'pending') ?></td><td data-label="Date"><?= h(admin_time($payment['created_at'])) ?></td><td data-label="Detail"><details><summary>Payload</summary><pre><?= h(admin_json_preview($payment['response_payload_json'] ?: $payment['request_payload_json'])) ?></pre></details><?php if (admin_role_for_user((int) $admin['id']) === 'owner' && $payment['subscription_id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="admin_subscription_status"><input type="hidden" name="subscription_id" value="<?= h((string) $payment['subscription_id']) ?>"><button name="status" value="inactive" type="submit">Deactivate</button></form><?php endif; ?></td></tr><?php endforeach; ?><?= $payments ? '' : '<tr><td colspan="10">No payments found.</td></tr>' ?></tbody></table></div>

            <?php elseif ($tab === 'matches'): ?>
                <?= admin_page_head('Matches analytics', 'Privacy-safe connection analytics without exposing chat content.') ?>
                <div class="admin-stat-grid compact"><article class="admin-stat-card"><p>Total matches</p><strong><?= h((string) $counts['matches']) ?></strong><span>all time</span></article><article class="admin-stat-card"><p>Matches today</p><strong><?= h((string) admin_matches_today()) ?></strong><span>today</span></article><article class="admin-stat-card"><p>Conversion rate</p><strong><?= h(admin_match_conversion()) ?></strong><span>likes to matches</span></article><article class="admin-stat-card"><p>Premium matches</p><strong><?= h((string) admin_premium_matches()) ?></strong><span>premium involved</span></article></div>
                <div class="admin-grid two"><?= admin_chart_card('City-wise matches', 'Top profile cities by users', admin_chart_values(array_map(fn($row) => ['label' => $row['city'], 'total' => $row['total']], $topCities))) ?><?= admin_chart_card('Matches by day', 'Recent mutual activity', admin_chart_values($matchesSeries)) ?></div>

            <?php elseif ($tab === 'chat-safety'): ?>
                <?= admin_page_head('Chat safety overview', 'Private chat content is hidden unless a message was explicitly reported.') ?>
                <div class="admin-stat-grid compact"><article class="admin-stat-card"><p>Total messages</p><strong><?= h((string) $counts['messages']) ?></strong><span>all time</span></article><article class="admin-stat-card"><p>Reported messages</p><strong><?= h((string) count($messageReports)) ?></strong><span>visible reports</span></article><article class="admin-stat-card"><p>Blocked chats</p><strong><?= h((string) admin_blocked_chats()) ?></strong><span>active blocks</span></article><article class="admin-stat-card"><p>Spam flags</p><strong><?= h((string) admin_spam_flags()) ?></strong><span>placeholder signals</span></article><article class="admin-stat-card"><p>Safety incidents</p><strong><?= h((string) $counts['reports']) ?></strong><span>pending reports</span></article></div>
                <article class="admin-panel wide"><h2>Reported message preview</h2><?php foreach ($messageReports as $report): ?><p><?= admin_badge($report['status']) ?> <?= h($report['reason']) ?> / <?= h($report['body']) ?></p><?php endforeach; ?><?= $messageReports ? '' : '<div class="admin-empty">No reported message content is exposed.</div>' ?></article>

            <?php elseif ($tab === 'settings'): ?>
                <?= admin_page_head('App settings', 'Owner-only settings saved in app_settings and used by the app.') ?>
                <?php if (admin_ui_can($admin, 'settings')): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="admin_update_settings"><div class="admin-settings-grid"><?php foreach (app_setting_defaults() as $key => $definition): $value = $settings[$key]['setting_value'] ?? $definition['default']; ?><article class="admin-setting-card"><p><?= h($definition['label']) ?></p><?php if ($definition['type'] === 'bool'): ?><label class="admin-switch"><input type="checkbox" name="<?= h($key) ?>" value="1" <?= ((string) $value === '1') ? 'checked' : '' ?>><span></span></label><?php elseif ($definition['type'] === 'json'): ?><textarea name="<?= h($key) ?>"><?= h(implode(', ', json_decode((string) $value, true) ?: [])) ?></textarea><?php else: ?><input name="<?= h($key) ?>" value="<?= h((string) $value) ?>"></article><?php endif; ?></article><?php endforeach; ?><article class="admin-setting-card"><p>PayU mode</p><strong><?= h(strtoupper((string) ($config['payu']['env'] ?? 'sandbox'))) ?></strong><span>Salt hidden</span></article><article class="admin-setting-card"><p>Firebase</p><strong><?= !empty($config['firebase']['enabled']) ? 'Enabled' : 'Disabled' ?></strong><span>Credentials hidden</span></article></div><button class="admin-save-settings" type="submit">Save settings</button></form><?php else: ?><article class="admin-panel"><h2>Settings require owner access</h2><p>Your role can view logs and queues, but cannot change app settings.</p></article><?php endif; ?>

            <?php elseif ($tab === 'roles'): ?>
                <?= admin_page_head('Admin roles', 'Role-based permissions enforced by admin_can() and require_admin_permission().') ?>
                <div class="admin-table-card"><table class="admin-data-table"><thead><tr><th>Role</th><th>Users</th><th>Reports</th><th>Verification</th><th>Payments</th><th>Settings</th><th>Logs</th></tr></thead><tbody><?php foreach ([['Owner','Full','Full','Full','Full','Full','Full'], ['Moderator','Moderate','Full','Full','None','None','View'], ['Support','Limited view','Limited view','None','Limited view','None','View']] as $row): ?><tr><?php foreach ($row as $index => $cell): ?><td data-label="<?= h(['Role','Users','Reports','Verification','Payments','Settings','Logs'][$index]) ?>"><?= h($cell) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>

            <?php elseif ($tab === 'logs'): ?>
                <?= admin_page_head('Logs', 'Admin, PayU, security, and moderation logs from database tables.') ?>
                <div class="admin-card-grid"><article class="admin-panel"><h2>Admin actions</h2><?= admin_log_feed($logs, 'action_type') ?></article><article class="admin-panel"><h2>Payment logs</h2><?= admin_log_feed($paymentLogs, 'event_type') ?></article><article class="admin-panel"><h2>PayU callbacks</h2><?= admin_log_feed($webhookLogs, 'event_type') ?></article><article class="admin-panel"><h2>Security logs</h2><?= admin_log_feed($securityLogs, 'event_type') ?></article><article class="admin-panel"><h2>Moderation logs</h2><?= admin_log_feed($moderationLogs, 'action') ?></article></div>
            <?php endif; ?>
        </main>
    </div>
    <div class="admin-toast" data-admin-toast-box>Admin action ready.</div>
    <div class="admin-modal" data-admin-modal-box hidden><article><button type="button" data-admin-modal-close>Close</button><p class="admin-kicker">Admin modal</p><h2>Action preview</h2><p>Use the inline forms for backend-connected actions.</p></article></div>
</section>

<?php
function admin_ui_can(array $admin, string $permission): bool
{
    if (admin_can($admin, $permission)) {
        return true;
    }
    if (str_ends_with($permission, '_view')) {
        return admin_can($admin, substr($permission, 0, -5));
    }
    return false;
}

function admin_fetch_users(string $search, string $filter, int $limit, int $offset): array
{
    $where = ['users.role <> "admin"'];
    $params = [];
    if ($search !== '') {
        $where[] = '(profiles.name LIKE ? OR users.email LIKE ? OR users.phone LIKE ? OR profiles.city LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }
    if ($filter === 'active') {
        $where[] = 'users.account_status = "active"';
    } elseif ($filter === 'suspended') {
        $where[] = 'users.account_status = "suspended"';
    } elseif ($filter === 'verified') {
        $where[] = 'users.is_verified = 1';
    } elseif ($filter === 'premium') {
        $where[] = 'users.premium_plan <> "free"';
    }
    $sqlWhere = implode(' AND ', $where);
    $total = fetch_one("SELECT COUNT(*) AS total FROM users LEFT JOIN profiles ON profiles.user_id = users.id WHERE $sqlWhere", $params);
    $rows = fetch_all(
        "SELECT users.*, profiles.name, profiles.age, profiles.city
         FROM users
         LEFT JOIN profiles ON profiles.user_id = users.id
         WHERE $sqlWhere
         ORDER BY users.created_at DESC
         LIMIT $limit OFFSET $offset",
        $params
    );
    return [$rows, (int) ($total['total'] ?? 0)];
}

function admin_fetch_user_detail(int $userId): ?array
{
    $user = fetch_one('SELECT users.*, profiles.name, profiles.age, profiles.city, profiles.bio, profiles.interests_json, profiles.dating_intention FROM users LEFT JOIN profiles ON profiles.user_id = users.id WHERE users.id = ?', [$userId]);
    if (!$user) {
        return null;
    }
    $user['photos'] = profile_photos_for_user($userId, false);
    $user['prompts'] = prompt_answers_for_user($userId);
    $user['reports'] = fetch_all('SELECT * FROM reports WHERE reported_user_id = ? ORDER BY created_at DESC LIMIT 8', [$userId]);
    $user['subscription'] = fetch_one('SELECT user_subscriptions.*, subscription_plans.name AS plan_name FROM user_subscriptions INNER JOIN subscription_plans ON subscription_plans.id = user_subscriptions.plan_id WHERE user_subscriptions.user_id = ? ORDER BY user_subscriptions.created_at DESC LIMIT 1', [$userId]) ?: [];
    return $user;
}

function admin_fetch_verifications(): array
{
    return fetch_all('SELECT verification_requests.*, users.email, profiles.name, profiles.city FROM verification_requests INNER JOIN users ON users.id = verification_requests.user_id LEFT JOIN profiles ON profiles.user_id = users.id WHERE verification_requests.status = "pending" ORDER BY verification_requests.created_at ASC LIMIT 30');
}

function admin_fetch_photos(): array
{
    return fetch_all('SELECT profile_images.*, users.email, profiles.name FROM profile_images INNER JOIN users ON users.id = profile_images.user_id LEFT JOIN profiles ON profiles.user_id = users.id WHERE profile_images.moderation_status = "pending" ORDER BY profile_images.created_at ASC LIMIT 30');
}

function admin_fetch_reports(string $reason, string $status): array
{
    $where = [];
    $params = [];
    if ($reason !== '') {
        $where[] = 'reports.reason LIKE ?';
        $params[] = '%' . $reason . '%';
    }
    if (in_array($status, ['pending', 'reviewing', 'resolved', 'dismissed'], true)) {
        $where[] = 'reports.status = ?';
        $params[] = $status;
    }
    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    return fetch_all(
        "SELECT reports.*, reporter.email AS reporter_email, reported.email AS reported_email, reporter_profile.name AS reporter_name, reported_profile.name AS reported_name
         FROM reports
         INNER JOIN users reporter ON reporter.id = reports.reporter_user_id
         INNER JOIN users reported ON reported.id = reports.reported_user_id
         LEFT JOIN profiles reporter_profile ON reporter_profile.user_id = reporter.id
         LEFT JOIN profiles reported_profile ON reported_profile.user_id = reported.id
         $sqlWhere
         ORDER BY FIELD(reports.status, 'pending', 'reviewing', 'resolved', 'dismissed'), reports.created_at DESC
         LIMIT 50",
        $params
    );
}

function admin_fetch_message_reports(): array
{
    return fetch_all('SELECT message_reports.*, messages.body FROM message_reports INNER JOIN messages ON messages.id = message_reports.message_id ORDER BY message_reports.created_at DESC LIMIT 12');
}

function admin_fetch_payments(string $status, string $plan): array
{
    $where = ['payments.gateway = "payu"'];
    $params = [];
    if (in_array($status, ['success', 'failed', 'pending', 'refunded'], true)) {
        $where[] = 'payments.status = ?';
        $params[] = $status;
    }
    if (in_array($plan, ['plus', 'elite'], true)) {
        $where[] = 'subscription_plans.slug = ?';
        $params[] = $plan;
    }
    $sqlWhere = implode(' AND ', $where);
    return fetch_all(
        "SELECT payments.*, subscription_plans.name AS plan_name, subscription_plans.slug AS plan_slug, users.email, users.phone, profiles.name, user_subscriptions.id AS subscription_id
         FROM payments
         INNER JOIN users ON users.id = payments.user_id
         INNER JOIN subscription_plans ON subscription_plans.id = payments.plan_id
         LEFT JOIN profiles ON profiles.user_id = users.id
         LEFT JOIN user_subscriptions ON user_subscriptions.payment_id = payments.id
         WHERE $sqlWhere
         ORDER BY payments.created_at DESC
         LIMIT 60",
        $params
    );
}

function admin_fetch_subscriptions(): array { return fetch_all('SELECT user_subscriptions.*, subscription_plans.name AS plan_name FROM user_subscriptions INNER JOIN subscription_plans ON subscription_plans.id = user_subscriptions.plan_id ORDER BY user_subscriptions.created_at DESC LIMIT 20'); }
function admin_fetch_settings(): array { $rows = fetch_all('SELECT * FROM app_settings'); return array_column($rows, null, 'setting_key'); }
function admin_fetch_logs(): array { return fetch_all('SELECT admin_activity_logs.*, profiles.name AS admin_name FROM admin_activity_logs LEFT JOIN profiles ON profiles.user_id = admin_activity_logs.admin_id ORDER BY admin_activity_logs.created_at DESC LIMIT 10'); }
function admin_fetch_payment_logs(): array { return fetch_all('SELECT * FROM payment_logs ORDER BY created_at DESC LIMIT 12'); }
function admin_fetch_webhook_logs(): array { return fetch_all('SELECT * FROM payment_webhook_logs ORDER BY created_at DESC LIMIT 12'); }
function admin_fetch_moderation_logs(): array { return fetch_all('SELECT * FROM admin_moderation_logs ORDER BY created_at DESC LIMIT 12'); }
function admin_fetch_security_logs(): array { return fetch_all('SELECT * FROM application_logs WHERE severity IN ("warning", "error", "critical") ORDER BY created_at DESC LIMIT 12'); }
function admin_series(string $sql): array { return fetch_all($sql); }
function admin_chart_values(array $rows): array { $values = array_map(fn($row) => (int) ($row['total'] ?? 0), $rows); $max = max($values ?: [1]); return array_map(fn($value) => max(12, (int) round(($value / max(1, $max)) * 92)), $values ?: [12, 12, 12, 12, 12, 12, 12]); }
function admin_count_pending_payments(): int { return (int) fetch_one('SELECT COUNT(*) AS total FROM payments WHERE gateway = "payu" AND status = "pending"')['total']; }
function admin_matches_today(): int { return (int) fetch_one('SELECT COUNT(*) AS total FROM matches WHERE DATE(created_at) = CURDATE()')['total']; }
function admin_premium_matches(): int { return (int) fetch_one('SELECT COUNT(*) AS total FROM matches INNER JOIN users u1 ON u1.id = matches.user_one_id INNER JOIN users u2 ON u2.id = matches.user_two_id WHERE u1.premium_plan <> "free" OR u2.premium_plan <> "free"')['total']; }
function admin_blocked_chats(): int { return (int) fetch_one('SELECT COUNT(*) AS total FROM user_blocks WHERE status = "active"')['total']; }
function admin_spam_flags(): int { return (int) fetch_one('SELECT COUNT(*) AS total FROM reports WHERE reason IN ("Scam/spam", "spam")')['total']; }
function admin_match_conversion(): string { $likes = (int) fetch_one('SELECT COUNT(*) AS total FROM likes WHERE action = "like"')['total']; $matches = (int) fetch_one('SELECT COUNT(*) AS total FROM matches')['total']; return $likes > 0 ? round(($matches / $likes) * 100, 1) . '%' : '0%'; }
function admin_report_priority(string $reason, string $details): string { $score = report_priority_score($reason, $details); return $score >= 80 ? 'Critical' : ($score >= 55 ? 'High' : ($score >= 30 ? 'Medium' : 'Low')); }
function admin_date(?string $date): string { return $date ? date('M j, Y', strtotime($date)) : '-'; }
function admin_time(?string $date): string { return $date ? date('M j, g:i A', strtotime($date)) : '-'; }
function admin_initials(string $name): string { $parts = preg_split('/\s+/', trim($name)); return strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[1] ?? '', 0, 1)); }
function admin_json_preview(?string $json): string { if (!$json) return 'No payload stored.'; $decoded = json_decode($json, true); if (!is_array($decoded)) return mb_substr($json, 0, 800); foreach (['hash', 'salt', 'key'] as $key) { if (isset($decoded[$key])) $decoded[$key] = '[hidden]'; } return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); }
function admin_page_head(string $title, string $subtitle): string { return '<div class="admin-page-head"><p class="admin-kicker">Vibely command</p><h1>' . h($title) . '</h1><p>' . h($subtitle) . '</p></div>'; }
function admin_badge(string $label): string { $class = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $label)); return '<span class="admin-badge badge-' . h($class) . '">' . h(ucfirst($label)) . '</span>'; }
function admin_chart_card(string $title, string $subtitle, array $bars): string { $html = '<article class="admin-chart-card"><div><h2>' . h($title) . '</h2><p>' . h($subtitle) . '</p></div><div class="admin-chart-bars">'; foreach ($bars as $bar) { $html .= '<span style="height:' . h((string) $bar) . '%"></span>'; } return $html . '</div></article>'; }
function admin_user_action_forms(array $member): string { $id = (int) $member['id']; $verify = empty($member['is_verified']) ? ['1','Verify'] : ['0','Unverify']; $status = $member['account_status'] === 'suspended' ? ['active','Unsuspend'] : ['suspended','Suspend']; $statusReason = $status[0] === 'suspended' ? '<input class="admin-reason-input" name="note" placeholder="Reason" required>' : ''; return '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="admin_user_verify"><input type="hidden" name="user_id" value="' . h((string) $id) . '"><button name="verified" value="' . $verify[0] . '" type="submit">' . h($verify[1]) . '</button></form><form method="post" data-confirm="Update this account status?">' . csrf_field() . '<input type="hidden" name="action" value="admin_user_status"><input type="hidden" name="user_id" value="' . h((string) $id) . '">' . $statusReason . '<button name="status" value="' . h($status[0]) . '" type="submit">' . h($status[1]) . '</button></form><form method="post" data-confirm="Soft delete this user?">' . csrf_field() . '<input type="hidden" name="action" value="admin_user_status"><input type="hidden" name="user_id" value="' . h((string) $id) . '"><input class="admin-reason-input" name="note" placeholder="Delete reason" required><button name="status" value="deleted" type="submit">Delete</button></form><form method="post" data-confirm="Force logout this user?">' . csrf_field() . '<input type="hidden" name="action" value="admin_force_logout"><input type="hidden" name="user_id" value="' . h((string) $id) . '"><input class="admin-reason-input" name="note" placeholder="Logout reason" required><button type="submit">Force Logout</button></form>'; }
function admin_status_form(int $userId, string $status, string $label): string { $reason = in_array($status, ['suspended', 'deleted'], true) ? '<input class="admin-reason-input" name="note" placeholder="' . h($label) . ' reason" required>' : ''; return '<form method="post" data-confirm="' . h($label) . ' this user?">' . csrf_field() . '<input type="hidden" name="action" value="admin_user_status"><input type="hidden" name="user_id" value="' . h((string) $userId) . '">' . $reason . '<button name="status" value="' . h($status) . '" type="submit">' . h($label) . '</button></form>'; }
function admin_warn_form(int $userId, string $reason, string $note): string { return '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="admin_warn_user"><input type="hidden" name="user_id" value="' . h((string) $userId) . '"><input type="hidden" name="reason" value="' . h($reason) . '"><input type="hidden" name="note" value="' . h($note) . '"><button type="submit">Warn</button></form>'; }
function admin_verify_form(int $requestId, string $status, string $label): string { return '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="admin_verify"><input type="hidden" name="request_id" value="' . h((string) $requestId) . '"><input name="admin_note" placeholder="' . ($status === 'rejected' ? 'Rejection reason' : 'Admin note') . '"><button name="status" value="' . h($status) . '" type="submit">' . h($label) . '</button></form>'; }
function admin_photo_form(int $imageId, string $status, string $label): string { return '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="admin_photo_status"><input type="hidden" name="image_id" value="' . h((string) $imageId) . '"><input type="hidden" name="note" value="' . h($label) . ' by admin"><button name="status" value="' . h($status) . '" type="submit">' . h($label) . '</button></form>'; }
function admin_log_feed(array $rows, string $field): string { if (!$rows) return '<p>No logs yet.</p>'; $html = '<div class="admin-feed">'; foreach ($rows as $row) { $html .= '<div><span></span><b>' . h($row[$field] ?? 'event') . '</b><p>' . h($row['status'] ?? $row['notes'] ?? $row['note'] ?? '-') . '</p><small>' . h(admin_time($row['created_at'] ?? null)) . '</small></div>'; } return $html . '</div>'; }
?>
