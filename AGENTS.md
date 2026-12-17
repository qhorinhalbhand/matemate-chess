# Development instructions — MateMate Chess

- Current roadmap: docs/roadmap.md. Read docs/rc1-anforderungen.md before RC1. RC1 is a clean installation. Preserve RC and stable data from here on.

- Existing Joomla component `com_matemate`; continue the existing code, no rewrite. From 1.0.2 target only Joomla 6.x starting at 6.2.2, existing PHP and MySQL/MariaDB deployment. Preserve installation and upgrade compatibility.
- Read README.md, CHANGELOG.md, docs/superpowers/specs/2026-12-06-club-chess-design.md and the current issue/spec before editing. Beta 16 scope: docs/superpowers/specs/2026-12-07-beta16-series.md and docs/codex-beta16-handoff.md.
- Keep existing tournament modes, pairing policies, names/defaults, prizes, Elo and external rating distinctions, player histories and role behavior. Finalized tournaments and rating history are immutable; series recalculation must never modify them.
- Use additive, idempotent migrations; preserve existing data. Verify both fresh install and upgrade. No live credentials, real player data or production deployment; this repository is public.
- Enforce authorization and CSRF server-side for every mutation. Respect publication/archival boundaries and protect birth dates; do not broaden existing permissions inadvertently. Preserve role separation between Spielleiter, Jugendwart and Turnierleiter.
- Follow existing PHP architecture, German/English language files, native Joomla menu/routing and template-aware light/dark styling. Consult current official Joomla documentation (Context7 if available).
- Use Superpowers test-driven development, systematic debugging, review and verification skills if available. Otherwise follow equivalent red/green regression testing and review. Use small focused commits and an isolated branch; never force-push or merge to main without user approval.
- Baseline and final test suite: run all tests/*.php (stop on failure); run tests/admin-theme.py and tests/manual-selection.py if dependencies available. Lint all PHP, validate XML, inspect ZIP contents. Existing tests use doubles/SQLite and do not prove live Joomla or InnoDB behavior; report actual results, blocked checks and exact commands.
- Update manifest, ReleaseInfo, README, CHANGELOG and roadmap consistently for release. Build installable ZIP from contents of com_matemate with matemate.xml at its root, plus source ZIP with docs/tests. Verify archives and report hashes. Do not mark a release production-ready without live integration evidence.
