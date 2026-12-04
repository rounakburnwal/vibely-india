# Vibely India

Vibely India is a full-stack 18+ dating platform with a native Android client, a PHP REST API, a public website, and a web administration console. This repository snapshot is prepared for review before public release. It contains no production configuration or user records.

## Features

- Native account registration, sign-in and profile onboarding
- City-aware discovery, swipe actions, mutual matches and safety controls
- Match chat with photos, voice notes, reactions and message receipts
- Direct in-app support and an admin support inbox
- User, profile, photo and report moderation
- Tiered premium entitlements with optional PayU checkout
- Optional Firebase push and Google sign-in

## Interface previews

Screenshots from a local Vibely demo with synthetic accounts and messages. Discover and Chat show the mobile web interface.

<a href="docs/screenshots/discover.png"><img src="docs/screenshots/discover.png" alt="Vibely Discover on mobile web, showing a fictional demo profile" width="240"></a> <a href="docs/screenshots/chat.png"><img src="docs/screenshots/chat.png" alt="Vibely Chat on mobile web, showing a sample conversation" width="240"></a>

<a href="docs/screenshots/admin.png"><img src="docs/screenshots/admin.png" alt="Vibely administration dashboard with synthetic demo metrics" width="800"></a>

## Stack

Kotlin, Jetpack Compose, Retrofit, PHP 8.1+, PDO, MySQL-compatible SQL, JavaScript, Firebase and PayU. Active chats refresh by polling and can refresh sooner on a Firebase event.

## Run Locally

1. Follow [local installation](docs/INSTALL.md) to create an empty database, configure the app and start the loopback server.
2. Open `http://127.0.0.1:8080/` for the website or `http://127.0.0.1:8080/admin/login` after provisioning an administrator.
3. Open `android-native` in Android Studio. The debug base URL points to the host's loopback server from the standard Android emulator. Build with `gradlew.bat :app:assembleDebug` on Windows or `./gradlew :app:assembleDebug` on macOS/Linux.

[Architecture](docs/ARCHITECTURE.md) · [API reference](API_DOCS.md) · [Security](SECURITY.md) · [Contributing](CONTRIBUTING.md) · [Changelog](CHANGELOG.md)

The example configuration is for local development only. Read the deployment limitations in [SECURITY.md](SECURITY.md) before enabling integrations or collecting real data.

## License

The software is licensed under the [Apache License, Version 2.0](LICENSE). [Vibely India branding rights](docs/BRANDING.md) are governed separately. See the [third-party notices](docs/THIRD_PARTY_NOTICES.md) for dependency terms.
