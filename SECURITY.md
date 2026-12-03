# Security Policy

This snapshot is for local evaluation. No code release, hosted service or support SLA is implied.

## Reporting

When a public GitHub repository is available and private vulnerability reporting is enabled, use its **Security** tab to submit a private report. Before then, contact the maintainer through a private channel you already have. Do not post secrets, real user data, or public exploit instructions. Describe the component, impact and safe remediation evidence.

## Development Defaults

- Android debug targets the emulator host; default release/staging use reserved example hosts and require TLS.
- PayU and outbound mail require opt-in. Firebase, Google OAuth and other integrations need operator-supplied configuration.
- No default admin, user records, real uploads, signing keys, provider data or private deployment configuration are included.
- Keep `.env`, keys, sessions, logs and service-account files out of the document root and out of Git wherever possible. Protect runtime directories with server access rules.

## Deployment Limitations

Chat attachments use participant-authorized delivery. Review the [private media deployment requirements](docs/PRIVATE_CHAT_MEDIA.md), especially static path and cache rules and the removal of older public copies. This change does not alter discovery/profile media visibility. Do not accept real users or payments without further security testing. Validate checkout and provider webhooks in a sandbox, establish retention and deletion policies, and review authorization end to end. The included legal pages are deployment templates, not a substitute for an operator's policies.
