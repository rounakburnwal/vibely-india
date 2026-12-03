# REST API

Local base: `http://127.0.0.1:8080/api/` (`http://10.0.2.2:8080/api/` in the standard Android emulator).

- Send JSON for ordinary POST requests and multipart form data for uploads.
- Protected routes require `Authorization: Bearer <token from login>`. The client reads the token from `data.token.token`. The server stores its hash; tokens expire after 30 days and can be revoked.
- Success uses `{ "success": true, "message": "...", "data": {} }`. Errors use `{ "success": false, "message": "...", "code": "...", "errors": {} }`.
- A missing bearer token returns HTTP 401. Rate limiting returns 429. Feature gates can return 402. Do not treat a successful HTTP connection as a successful operation.

Paths below are relative to `/api`. Unless qualified as public, routes require a bearer token. The reference implementation for exact field constraints is in `api/` and the Android `data/` package.

## Identity and Profile

| Method and path | Inputs or purpose |
| --- | --- |
| POST `/auth/signup` | Public. `name`, at least one of `email` or Indian `phone`, `password`, optional `device_name`. |
| POST `/auth/login` | Public. `login` (email/phone), `password`, optional `device_name`. |
| POST `/auth/google` | Public, optional integration. `id_token` and optional `device_name`. |
| GET `/auth/me` | Current user, profile state and profile-completion summary. |
| POST `/auth/logout` | Revoke the current token. |
| GET `/profile/me`, `/profile/preview` | Own profile, photos, prompts and verification state. |
| POST `/profile/update` | Profile fields: name, date of birth, gender, preferences and city; optional bio and related fields. |
| POST `/profile/photos` | Multipart `photos[]` files. |
| POST `/profile/photo-primary`, `/profile/photo-delete`, `/profile/photo-reorder` | Manage and order own uploaded photos. |
| POST `/profile/prompts`, `/profile/interests` | Save profile prompt answers or interests. |
| POST `/profile/privacy` | Update profile visibility preferences. |
| POST `/profile/verification-selfie` | Multipart `selfie` file; submits for moderation. |
| GET `/account/settings` | Retrieve account and notification settings. |
| POST `/account/notifications`, `/account/delete` | Edit notification preferences or request account deletion. |

## Discovery and Chat

| Method and path | Inputs or purpose |
| --- | --- |
| GET `/discover` | Next eligible profile. Optional query filters include `city`, `min_age`, `max_age`, `gender`, `interest`, `distance`, `verified_only` and `recently_active`. Some filters require an eligible plan. |
| POST `/swipe/like`, `/swipe/pass`, `/swipe/super-like` | `target_user_id`. A mutual positive swipe may return `matched` and `match_id`. |
| POST `/rewind`; GET `/super-likes/status` | Undo an eligible action or check the super-like quota. |
| GET `/likes/received` | Incoming likes subject to the current entitlement. |
| GET `/matches`, `/matches/{match_id}` | List matches or load one match. |
| GET `/chat/{match_id}` | Paginated chat messages visible to a match member. |
| POST `/chat/{match_id}/send` | `body` and optional reply and client message IDs. |
| POST `/chat/{match_id}/photo` | Multipart `photo`, optional `reply_to_message_id` and `client_message_id`. |
| POST `/chat/{match_id}/audio` | Multipart `audio`, `duration_seconds` and optional waveform, reply and client message fields. |
| GET or HEAD `/chat/{match_id}/media/{message_id}` | Requires a current participant's own bearer token. Chat `image_url` and `audio_url` are relative to the configured API base. No static URLs, file paths, or tokens are returned. GET supports one byte range (206); HEAD returns headers only. Missing authorization is 401, unavailable media or denied access is 404, and an unsatisfiable range is 416. Responses must not be cached. |
| POST `/chat/{match_id}/messages/{message_id}/reaction` | Toggle one supported `reaction`. |
| POST `/chat/{match_id}/typing`, `/chat/{match_id}/seen`; GET `/chat/{match_id}/receipts` | Typing and receipt updates. |
| POST `/report-user`, `/block-user`, `/unblock-user`, `/unmatch-user`; GET `/blocked-users` | Account safety and relationship controls. |
| GET `/support/chat`; POST `/support/chat/message` | Own support conversation and text replies. |

## Membership and Integrations

| Method and path | Inputs or purpose |
| --- | --- |
| GET `/plans` | Catalog of active plans. |
| POST `/payu/start` | `plan_slug`; pending order with checkout metadata, only if the operator configured PayU. |
| GET `/subscription/status` | Backend-verified subscription status and capabilities. |
| GET `/boost/status`, `/boost/history`; POST `/boost/activate` | Boost eligibility, history and activation. |
| POST `/device-token`, `/device/register`, `/device/unregister` | Associate or remove the caller's Firebase token. |
| POST `/notifications/test` | Request a test notification for the caller. |
| GET `/referrals/dashboard`; POST `/referrals/apply` | See referral progress or apply a code. |
| POST `/referrals/process` | Operator-only task using a separately configured secret. Disabled when no secret is configured. |
| POST `/pre-join`, `/pre-join/share` | Optional public-site forms. Use the session CSRF token and provided form fields; share association is bound to the session. |

PayU return and webhook routes are under `/payments/payu/`, not `/api`. Admin pages use separate browser session authentication and TOTP, not Android bearer tokens. The legacy web chat references `/chat-media`, protected by the member's browser session and the same match authorization as the API.
