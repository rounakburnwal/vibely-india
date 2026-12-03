# Contributing

1. Set up an isolated instance using [the installation guide](docs/INSTALL.md).
2. Keep changes scoped. Include an API or schema note when a client or database contract changes.
3. Lint changed PHP files with `php -l`, test relevant flows with synthetic accounts, and build Android debug with the Gradle wrapper.
4. Never add production configuration, screenshots with real profiles or messages, logs, keystores, service-account files, `local.properties`, or compiled APKs.
5. Send suspected vulnerabilities privately as described in [SECURITY.md](SECURITY.md).

The software is licensed under the [Apache License, Version 2.0](LICENSE). Agree on contribution terms with the maintainer before accepting external code.
