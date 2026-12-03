<?php
$preJoinEndpoint = base_url('api/pre-join');
$preJoinShareEndpoint = base_url('api/pre-join/share');
$turnstileSiteKey = env_value('TURNSTILE_SITE_KEY', '');
$turnstileEnabled = $turnstileSiteKey !== '' && env_value('TURNSTILE_SECRET_KEY', '') !== '';
$_SESSION['pre_join_form_started_at'] = time();
$screenImages = [
    'home' => 'screens/home.png',
    'discover' => 'screens/discover.png',
    'chat' => 'screens/chat.png',
];

function public_screen_image(string $path, string $label): string
{
    if (is_file(APP_ROOT . '/assets/' . $path)) {
        return '<img src="' . h(asset_url($path)) . '" alt="' . h($label) . '">';
    }

    return '
        <div class="v3-screen-fallback" aria-label="' . h($label) . '">
            <div class="v3-screen-ui">
                <div class="v3-screen-top">
                    <span class="v3-dot v3-dot-pink"></span>
                    <span class="v3-dot v3-dot-purple"></span>
                    <span class="v3-screen-title">' . h(str_replace('Vibely ', '', $label)) . '</span>
                </div>
                <div class="v3-screen-media"></div>
                <div class="v3-screen-lines">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                <div class="v3-screen-chips">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                <div class="v3-screen-actions">
                    <span></span>
                    <span></span>
                </div>
            </div>
        </div>';
}
?>

<section class="v3-site">
    <header class="v3-header">
        <div class="v3-container v3-nav">
            <a class="v3-brand" href="<?= h(app_url('home')) ?>" aria-label="Vibely home">
                <img src="<?= h(asset_url('icons/vibely-logo.png')) ?>" alt="Vibely logo">
                <span>Vibely</span>
            </a>

            <nav class="v3-links" aria-label="Website navigation">
                <a href="#features">Features</a>
                <a href="#about">About</a>
                <a href="#screens">Screens</a>
                <a href="#prejoin">Pre-join</a>
            </nav>

            <button class="v3-btn v3-btn-soft" type="button" data-prejoin-open>Pre-join</button>
        </div>
    </header>

    <main>
        <section class="v3-hero">
            <div class="v3-container v3-hero-grid">
                <div class="v3-hero-copy">
                    <div class="v3-pill">Early Access Open &#128156;</div>
                    <h1>Vibely is coming soon. <span>Join the early list.</span></h1>
                    <p>A new dating app for real connections, verified profiles, and meaningful conversations in India.</p>

                    <div class="v3-actions">
                        <button class="v3-btn" type="button" data-prejoin-open>Pre-join Vibely</button>
                        <a class="v3-btn v3-btn-soft" href="#features">See Features</a>
                    </div>
                    <p class="v3-cta-note">Be among the first to know when Vibely launches in your city.</p>

                    <div class="v3-trust">
                        <span>Early access list</span>
                        <span>Real connections</span>
                        <span>Safe dating experience</span>
                    </div>
                </div>

                <div class="v3-phone-stage" aria-label="Vibely app screenshots">
                    <div class="v3-blob"></div>
                    <div class="v3-phone v3-mini v3-mini-one">
                        <?= public_screen_image($screenImages['discover'], 'Vibely Discover Screen') ?>
                    </div>
                    <div class="v3-phone v3-main-phone">
                        <?= public_screen_image($screenImages['home'], 'Vibely Home Screen') ?>
                    </div>
                    <div class="v3-phone v3-mini v3-mini-two">
                        <?= public_screen_image($screenImages['chat'], 'Vibely Chat Screen') ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="v3-section" id="features">
            <div class="v3-container">
                <div class="v3-section-head">
                    <h2>A dating app that feels clean, safe, and personal.</h2>
                    <p>Vibely focuses on genuine discovery, meaningful matches, and smooth chat features that help people start better conversations.</p>
                </div>

                <div class="v3-features">
                    <article class="v3-feature-card">
                        <div class="v3-icon">01</div>
                        <h3>Smart Discover</h3>
                        <p>Swipe, like, pass, and explore profiles with interests, prompts, photos, and clean profile details.</p>
                    </article>

                    <article class="v3-feature-card">
                        <div class="v3-icon">02</div>
                        <h3>Modern Chat</h3>
                        <p>Chat after matching with text, replies, photos, voice notes, typing indicators, and smooth notifications.</p>
                    </article>

                    <article class="v3-feature-card">
                        <div class="v3-icon">03</div>
                        <h3>Safety First</h3>
                        <p>Report, block, verification, and moderation flows help keep the Vibely community respectful and trusted.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="v3-section" id="about">
            <div class="v3-container v3-about">
                <div class="v3-about-card">
                    <h2>Built for people who want more than random swipes.</h2>
                </div>

                <div class="v3-about-text">
                    <div class="v3-about-point">
                        <span>01</span>
                        <p>Real conversations, better matches, and a premium dating experience without unnecessary noise.</p>
                    </div>
                    <div class="v3-about-point">
                        <span>02</span>
                        <p>Profile creation, discover, likes, matches, and chats are designed to feel simple, warm, and modern.</p>
                    </div>
                    <div class="v3-about-point">
                        <span>03</span>
                        <p>Meet someone new, start a meaningful chat, and build real connection with more confidence.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="v3-section" id="screens">
            <div class="v3-container">
                <div class="v3-section-head">
                    <h2>See Vibely in action.</h2>
                    <p>Explore the early Vibely experience across home, discover, and private match-based chat.</p>
                </div>

                <div class="v3-screens">
                    <figure class="v3-screen-card">
                        <?= public_screen_image($screenImages['home'], 'Vibely Home Screen') ?>
                        <figcaption>
                            <h3>Home</h3>
                            <p>A clean first impression with everything users need to start exploring.</p>
                        </figcaption>
                    </figure>

                    <figure class="v3-screen-card">
                        <?= public_screen_image($screenImages['discover'], 'Vibely Discover Screen') ?>
                        <figcaption>
                            <h3>Discover</h3>
                            <p>Swipe through profiles and find people who match your vibe.</p>
                        </figcaption>
                    </figure>

                    <figure class="v3-screen-card">
                        <?= public_screen_image($screenImages['chat'], 'Vibely Chat Screen') ?>
                        <figcaption>
                            <h3>Chat</h3>
                            <p>Continue the connection with smooth, private, match-based messaging.</p>
                        </figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section class="v3-section" id="prejoin">
            <div class="v3-container">
                <div class="v3-cta">
                    <h2>Be first to experience Vibely.</h2>
                    <p>Pre-join now and we&rsquo;ll notify you when Vibely opens for early users.</p>
                    <div class="v3-actions v3-actions-center">
                        <button class="v3-btn v3-btn-white" type="button" data-prejoin-open>Pre-join Vibely</button>
                        <span>Coming soon on Play Store</span>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <div class="v3-prejoin-modal" data-prejoin-modal hidden>
        <div class="v3-prejoin-backdrop" data-prejoin-close></div>
        <section class="v3-prejoin-card" role="dialog" aria-modal="true" aria-labelledby="prejoin-title">
            <button class="v3-prejoin-close" type="button" aria-label="Close pre join form" data-prejoin-close>&times;</button>
            <div class="v3-prejoin-copy">
                <img src="<?= h(asset_url('icons/vibely-logo.png')) ?>" alt="Vibely logo">
                <span>Early access</span>
                <h2 id="prejoin-title">Pre-join Vibely</h2>
                <p>Join the early list and we will notify you when Vibely opens in your city.</p>
            </div>

            <form class="v3-prejoin-form" data-prejoin-form data-endpoint="<?= h($preJoinEndpoint) ?>" data-share-endpoint="<?= h($preJoinShareEndpoint) ?>" data-share-url="<?= h(base_url()) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="pre_join_started_at" value="<?= h((string) ($_SESSION['pre_join_form_started_at'] ?? time())) ?>">
                <label class="v3-honeypot" aria-hidden="true">
                    <span>Website</span>
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                </label>
                <label>
                    <span>Name</span>
                    <input type="text" name="name" autocomplete="name" required maxlength="120" placeholder="Your name">
                </label>
                <label>
                    <span>Phone number</span>
                    <div class="phone-field" data-indian-phone-field>
                        <span class="phone-prefix" aria-hidden="true">+91</span>
                        <input type="tel" name="phone" autocomplete="tel-national" inputmode="numeric" required minlength="10" maxlength="10" pattern="[6-9][0-9]{9}" placeholder="98765 43210" data-indian-phone-input>
                    </div>
                </label>
                <label>
                    <span>Email <small>optional</small></span>
                    <input type="email" name="email" autocomplete="email" maxlength="190" placeholder="you@example.com">
                </label>
                <div class="v3-prejoin-grid">
                    <label>
                        <span>Age</span>
                        <input type="number" name="age" min="18" max="80" required placeholder="18+">
                    </label>
                    <label>
                        <span>Location</span>
                        <input type="text" name="location" autocomplete="address-level2" required maxlength="120" placeholder="Your city">
                    </label>
                </div>
                <label>
                    <span>How did you hear about Vibely?</span>
                    <select name="hear_about" required>
                        <option value="">Choose one</option>
                        <option value="Reels">Reels</option>
                        <option value="Ads">Ads</option>
                        <option value="Friends">Friends</option>
                        <option value="Others">Others</option>
                    </select>
                </label>
                <label class="v3-consent-check">
                    <input type="checkbox" name="age_confirm" value="1" required>
                    <span>I confirm that I am 18 years or older.</span>
                </label>
                <label class="v3-consent-check">
                    <input type="checkbox" name="launch_consent" value="1" required>
                    <span>I agree to the <a href="<?= h(base_url('privacy-policy')) ?>" target="_blank" rel="noopener noreferrer">Privacy Policy</a> and consent to be contacted about Vibely launch updates.</span>
                </label>
                <?php if ($turnstileEnabled): ?>
                    <div class="cf-turnstile" data-sitekey="<?= h($turnstileSiteKey) ?>" data-theme="light"></div>
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                <?php endif; ?>
                <input type="hidden" name="source" value="website_home">
                <div class="v3-prejoin-error" data-prejoin-error hidden></div>
                <button class="v3-btn v3-prejoin-submit" type="submit" data-prejoin-submit>Pre-join Vibely</button>
            </form>

            <div class="v3-prejoin-success" data-prejoin-success hidden>
                <div class="v3-success-logo">
                    <img src="<?= h(asset_url('icons/vibely-logo.png')) ?>" alt="">
                </div>
                <h2>You&rsquo;re on the list &#128156;</h2>
                <p>Thanks for joining early. We&rsquo;ll notify you when Vibely launches in your city.</p>

                <div class="v3-success-share">
                    <span>Tell your friends about Vibely</span>
                    <p>Know someone who&rsquo;d love Vibely? Share it with them and help them join early too.</p>
                </div>

                <div class="v3-success-actions">
                    <button class="v3-btn" type="button" data-prejoin-share>Share Vibely</button>
                    <button class="v3-btn v3-btn-soft" type="button" data-prejoin-close>Done</button>
                </div>
                <div class="v3-share-status" data-prejoin-share-status hidden></div>
            </div>
        </section>
    </div>

    <footer class="v3-footer">
        <div class="v3-container v3-footer-row">
            <div>&copy; 2026 Vibely India. All rights reserved.</div>
            <div class="v3-footer-links">
                <a href="<?= h(base_url('privacy-policy')) ?>">Privacy Policy</a>
                <a href="<?= h(base_url('terms')) ?>">Terms</a>
                <a href="<?= h(base_url('community-guidelines')) ?>">Community Guidelines</a>
                <a href="<?= h(base_url('delete-account')) ?>">Delete Account</a>
                <a href="<?= h(base_url('support')) ?>">Support</a>
            </div>
        </div>
    </footer>
</section>
