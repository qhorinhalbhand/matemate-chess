# Security policy · Sicherheit

For the next release after 1.0.2, test on maintained PHP 8.5 patches and Joomla 6.x from 6.2.2. Apply security updates to the whole stack. See [platform checks](docs/platform.md). Never publish credentials, dumps or identifiable logs.

Security fixes target the latest published stable version and the current release candidate. Until the first stable release, use the most recent published RC. Historical beta builds are unsupported.

Bitte Sicherheitsprobleme **vertraulich** über [GitHub Private Vulnerability Reporting](https://github.com/qhorinhalbhand/matemate-chess/security/advisories/new) melden. Keine Details in Issues, Discussions oder öffentlichen Pull Requests. Fehlt der Meldeweg, den Projektverantwortlichen um Aktivierung bitten, ohne die Schwachstelle zu beschreiben.

Include affected versions, required permissions, impact and minimal reproduction steps with synthetic data. Exclude credentials, private settings and identifiable records, especially those involving minors. If private reporting is unavailable, ask the maintainer to enable it without disclosing details.

Maintainers acknowledge privately, assess affected releases, reproduce in isolation, agree on a remediation and disclosure timeline and test a fix. Coordinate a new immutable release and GitHub Security Advisory with the reporter. Publish mitigation, severity and affected and fixed versions when a safe remedy is available. Never replace a released asset. Operators must approve installation manually.

See [release safeguards and recovery](docs/github.md) and [operating guide](docs/guide.md).
