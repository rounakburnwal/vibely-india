# Changelog

## Unreleased

- Prepared a history-free, source-only snapshot with synthetic screenshots and a fresh-database installation guide.
- Added local example configuration, a loopback PHP router and CLI administrator provisioning.
- Made vendor integrations opt-in or unconfigured by default and removed deployment-specific configuration.
- Made admin session access contingent on authenticator verification and tightened payment callback validation.
- Kept the native app, public site, REST API, admin tools, schema and migration history.
- Made chat photo and voice uploads private. Existing file references are served only through authenticated participant routes, with no-store responses and single byte-range support.
- Updated Android's image and audio loading to use authenticated, redirect-disabled requests without persisting downloaded chat media.
- Adopted Apache 2.0 for the software and documented Vibely India branding rights separately.
