    </main>

    <?php if ($user): ?>
        <?php
        $navUnreadMessages = db_available() ? unread_message_count((int) $user['id']) : 0;
        ?>
        <nav class="bottom-nav" aria-label="Primary">
            <a class="<?= $route === 'discover' ? 'active' : '' ?>" href="<?= h(app_url('discover')) ?>">
                <span class="nav-icon">⌁</span>
                <span>Discover</span>
            </a>
            <a class="<?= $route === 'likes' ? 'active' : '' ?>" href="<?= h(app_url('likes')) ?>">
                <span class="nav-icon">◇</span>
                <span>Likes</span>
            </a>
            <a class="<?= in_array($route, ['matches', 'chats', 'chat'], true) ? 'active' : '' ?>" href="<?= h(app_url('matches')) ?>">
                <span class="nav-icon">✦</span>
                <span>Matches<?= $navUnreadMessages ? ' (' . h((string) min(9, $navUnreadMessages)) . ')' : '' ?></span>
            </a>
            <a class="<?= $route === 'settings' ? 'active' : '' ?>" href="<?= h(app_url('settings')) ?>">
                <span class="nav-icon">◌</span>
                <span>Profile</span>
            </a>
        </nav>
    <?php endif; ?>
    <?php if (($route ?? '') !== 'home'): ?>
        <footer class="legal-footer">
            <a href="<?= h(base_url('privacy-policy.php')) ?>">Privacy Policy</a>
            <a href="<?= h(base_url('terms.php')) ?>">Terms</a>
            <a href="<?= h(base_url('community-guidelines.php')) ?>">Community Guidelines</a>
            <a href="<?= h(base_url('delete-account.php')) ?>">Delete Account</a>
            <a href="<?= h(base_url('support.php')) ?>">Support</a>
        </footer>
    <?php endif; ?>
</div>
<script src="<?= h(asset_url('js/app.js')) ?>"></script>
</body>
</html>
