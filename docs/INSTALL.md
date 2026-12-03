# Local Installation

## Prerequisites

- PHP 8.1+ with `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, and `gd`. Enable `curl` for optional provider integrations.
- MySQL 8 or a compatible MariaDB server. Use a new local database, never a production export.
- JDK 17, Android SDK Platform 35 and Android Studio or the supplied Gradle wrapper.

## Database

Run from the repository root. The first script creates the `vibely` database and inserts only application settings and plan definitions.

```text
mysql --user=root --password --execute="SOURCE database/schema.sql"
mysql --user=root --password vibely --execute="SOURCE database/migrate_support_chat.sql"
mysql --user=root --password vibely --execute="SOURCE database/migrate_chat_typing_status.sql"
```

Create a dedicated database login restricted to the local database. Replace the angle-bracket text with a new operator-generated password before executing. Do not put the password in Git.

```sql
CREATE USER 'vibely'@'127.0.0.1' IDENTIFIED BY '<choose a unique local database password>';
GRANT SELECT, INSERT, UPDATE, DELETE ON vibely.* TO 'vibely'@'127.0.0.1';
```

The remaining migration files are retained for upgrading older installations. They are not an ordered migration chain to replay after a fresh install. Review the applicable migrations against the installed schema and back up that database before an upgrade.

## PHP and Admin

1. Copy `.env.example` to `.env`. Set `VIBELY_DB_PASS` and adjust the local host, port and user only if needed. Leave PayU, Firebase, Google sign-in, Turnstile and outbound mail off or unconfigured.
2. Make `storage/` and `uploads/` writable to the local PHP service account. Deny static access to both `storage/` and `uploads/chat/`. Follow the [private chat media requirements](PRIVATE_CHAT_MEDIA.md) before changing web servers, using a proxy, or upgrading old media.
3. Run `php -S 127.0.0.1:8080 tools/dev-router.php` from the repository root. This router accepts loopback connections only. Do not use PHP's development server in production.
4. Run `php tools/create-admin.php operator@example.invalid`, choosing a new strong password. The terminal can echo typed input; use a private terminal or inject `VIBELY_NEW_ADMIN_PASSWORD` as a process-only environment variable. There is no pre-created admin account.
5. Sign in at `http://127.0.0.1:8080/admin/login` and enroll a TOTP authenticator. Keep the account and authenticator local to this installation.

For Apache development, enable `mod_rewrite` and the necessary `AllowOverride` settings so the included access rules apply. Set `VIBELY_BASE_URL` to the canonical URL of your installation. The public Apache routing intentionally exposes the landing/policy pages, assets, the native API and the admin panel; the loopback development router also supports the legacy web app routes.

## Android

1. Open `android-native` as a Gradle project. Let Android Studio use its own SDK path or set `ANDROID_HOME`. Do not commit `local.properties`.
2. Start an emulator and build the debug variant. The default `http://10.0.2.2:8080/api/` points to PHP on the host. Debug cleartext is allowed only for emulator/loopback hosts.
3. Set `VIBELY_API_BASE_URL` as an environment variable or Gradle property for a different debug URL. Use a trailing slash. A device on a separate network needs a TLS development endpoint rather than the loopback development server.
4. Staging and release require HTTPS. By default they point to reserved, non-routable example hosts. Set `VIBELY_STAGING_API_BASE_URL` or `VIBELY_RELEASE_API_BASE_URL` only for an instance you control.
5. To sign an Android release, supply `VIBELY_RELEASE_STORE_FILE`, `VIBELY_RELEASE_STORE_PASSWORD`, `VIBELY_RELEASE_KEY_ALIAS`, and `VIBELY_RELEASE_KEY_PASSWORD` as private Gradle properties or environment variables. Never include a signing key in the repository.

## Optional Services

- **PayU:** Keep `PAYU_ENABLED=0` during local work. Use a merchant sandbox you control with `PAYU_ENABLED=1`, `PAYU_ENV=sandbox`, its key/salt and your own HTTPS callback URLs. Verify provider callbacks and reconciliation in sandbox before considering live payments.
- **Firebase:** Use your own test Firebase project. Place its Android client configuration in ignored `android-native/app/google-services.json`. Keep the server service-account file outside the web root; configure `FIREBASE_PROJECT_ID` and `FIREBASE_CREDENTIALS_PATH` privately, then opt in with `FIREBASE_ENABLED=1`. Schedule `php cron/process_push_notifications.php` when using the backend queue. Never publish a service-account file.
- **Google sign-in:** Use a new Google OAuth Android client for your signing identity and a web OAuth client for the server audience. Supply `ANDROID_GOOGLE_CLIENT_ID` and `GOOGLE_WEB_CLIENT_ID` privately to Gradle and the web audience to PHP. Existing password accounts are not linked by matching email alone.
- **Mail, Turnstile, referrals:** Configure your own account and opt in only when needed. `VIBELY_MAIL_ENABLED=1` uses PHP mail transport configured by the operator. Turnstile is optional and disabled when its keys are blank. The referral processing endpoint requires an operator-supplied secret.

## Verification

Start with a fresh database and check that the public page, admin sign-in page, and `/api/auth/me` respond. The latter must require a bearer token. Use only synthetic profiles and media in development. See the [API reference](../API_DOCS.md) for client setup.
