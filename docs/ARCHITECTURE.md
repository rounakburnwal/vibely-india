# Architecture

| Path | Responsibility |
| --- | --- |
| `android-native/app/src/main/` | Compose screens, view models, Retrofit API and repositories, local token state, media and Firebase notification handling |
| `api/` and `includes/` | REST route dispatch, bearer-token handling, JSON envelopes and provider adapters |
| `src/` | SQL repository, authentication, validation, storage, moderation, premium, referrals and push dispatch |
| `admin/` | Cookie-session admin panel, role permissions, TOTP and support/moderation tools |
| `views/`, `assets/`, root PHP and PWA files | Public website, policy pages, and legacy web UI |
| `database/` | Fresh schema and historical migrations |
| `tools/` and `cron/` | Loopback development router, admin provisioning, and notification worker |
| `storage/`, `uploads/` | Runtime directories; no runtime data ships in the archive |

## Main Flows

- **Authentication:** PHP hashes passwords. The app receives a revocable random bearer token whose hash is stored in SQL. The admin panel uses a separate cookie-session permission check and requires TOTP verification in that session.
- **Discovery:** Profile completion, visibility, preferences and account status gate eligibility. City affinity, visibility boosts, verification and recency affect ranking. A mutual positive swipe creates a match.
- **Messaging:** Match membership and block state gate conversation APIs. Messages, receipts and reactions are persisted in SQL. The app polls active chats and can refresh on a Firebase event. Support conversations use their own tables and routes.
- **Premium:** Plans describe entitlements. Optional PayU checkout creates a pending payment. Verified callbacks can activate subscriptions; clients refresh entitlement state from PHP rather than trusting a display result.
- **Media:** Verification selfies and chat attachments are stored privately. Chat photo/voice requests are authenticated and checked against the exact match and message before delivery. Profile photos retain their existing discovery visibility. See [private chat media](PRIVATE_CHAT_MEDIA.md) for server protection, migration, and cache requirements.
