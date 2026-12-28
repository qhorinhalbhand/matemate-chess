# Development instructions — MateMate Chess

## Mandatory policy for every task after 1.0.2

- Check these requirements autonomously at the start of every task and again before completion. Only explicit owner instructions can change the floors. No compatibility work for older Joomla or PHP runtimes is required, except a parse-safe early refusal of manual uploads.
- Target Joomla 6.x starting at 6.2.2, PHP 8.4.0 minimum since 1.1.0-rc.7, test 8.4 and 8.5, MySQL 8.0.13 or newer with InnoDB. Use a current PHP 8.5 patch. Preserve older MateMate data, migrations, immutable release metadata and update protections.
- Use documented native public APIs, injection and Joomla Web Asset Manager. No dependency on behaviour/compat6. Never change that plugin on user sites. On disposable test installations explicitly disable it and prove enabled=0 before and after each installation and upgrade.
- MySQL is the only supported database from 1.0.6 Stable onwards. Keep the mandatory real MySQL job. Do not develop, test or advertise MariaDB support. Do not add a vendor-specific installation ban. Preserve immutable historical release metadata. Test the minimum and newest stable Joomla 6, deduplicated. Retain all domain regression, security, accessibility, privacy, upgrade, backup and integrity checks. Fail on diagnostics. Verify exact runtime versions and both feed policies.
- Review upstream Joomla and PHP changes at each release. Test PHP 8.6 and later when supported upstream. Plan for Joomla 7 without advertising support until proven. Keep experimental runs independent.
- Read docs/platform.md. Before release, confirm actual web PHP on test and production with the operator, choose the actual version, synchronize release files and validate CI. Never publish the internal platform test build.

- Current roadmap: docs/roadmap.md. Read docs/rc1-anforderungen.md before RC1. Only the historical 1.0.0 RC1 required a clean installation. From RC7 test fresh installs, direct upgrades from the populated published 1.0.7 package and reinstalling the identical candidate ZIP. Intermediate RC sources are optional. Keep the direct upgrade from 1.0.7 to Stable mandatory. No artificial package size ceiling. Prefer MySQL 8.4 LTS. Preserve RC and stable data from here on.

- Existing Joomla component `com_matemate`; continue the existing code, no rewrite. Respect the mandatory platform policy below. Preserve installation and upgrade compatibility.
- Read README.md, CHANGELOG.md, docs/superpowers/specs/2026-12-06-club-chess-design.md and the current issue/spec before editing. Beta 16 scope: docs/superpowers/specs/2026-12-07-beta16-series.md and docs/codex-beta16-handoff.md.
- Keep existing tournament modes, pairing policies, names/defaults, prizes, Elo and external rating distinctions, player histories and role behavior. Finalized tournaments and rating history are immutable; series recalculation must never modify them.
- Use additive, idempotent migrations; preserve existing data. Verify both fresh install and upgrade. No live credentials, real player data or production deployment; this repository is public.
- Enforce authorization and CSRF server-side for every mutation. Respect publication/archival boundaries and protect birth dates; do not broaden existing permissions inadvertently. Preserve role separation between Spielleiter, Jugendwart and Turnierleiter.
- Follow existing PHP architecture, German/English language files, native Joomla menu/routing and template-aware light/dark styling. Consult current official Joomla documentation (Context7 if available).
- Use Superpowers test-driven development, systematic debugging, review and verification skills if available. Otherwise follow equivalent red/green regression testing and review. Use small focused commits and an isolated branch; never force-push or merge to main without user approval.
- Baseline and final test suite: run all tests/*.php (stop on failure); run tests/admin-theme.py and tests/manual-selection.py if dependencies available. Lint all PHP, validate XML, inspect ZIP contents. Existing tests use doubles/SQLite and do not prove live Joomla or InnoDB behavior; report actual results, blocked checks and exact commands.
- Update manifest, ReleaseInfo, README, CHANGELOG and roadmap consistently for release. Build installable ZIP from contents of com_matemate with matemate.xml at its root, plus source ZIP with docs/tests. Verify archives and report hashes. Do not mark a release production-ready without live integration evidence.

## Age classes and interactive lists · 1.0.4

Use the shared PHP class AgeClass for every sporting age decision, including new filters, prizes and future series rules. Use the event start year unless a season override applies. General lists use the current year. U-N includes birth years from reference year minus N onwards, N+ includes that year and earlier. Unknown birth years remain unclassified. Keep explicit birth-year cutoffs, actual birthdays and finalized awards distinct. Test both sides of each boundary and a change of year. Never recalculate archived awards.

Prefer live filtering and sorting for comparable lists. Reuse the picker and Joomla Web Asset Manager. Keep selection independent of visibility and require explicit submission. Apply public visibility rules on the server before searching or sorting. Never send private fields to the browser to hide them there. Verify no navigation in a real browser and retain ACL, CSRF, eligibility and duplicate checks on submission.
