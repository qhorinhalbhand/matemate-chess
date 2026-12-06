# Individual games foundation Implementation Plan

> For agentic workers: use superpowers:executing-plans and test-driven-development; verify before release.

1. Add failing service test: create an individual Swiss event with discipline, five players, one bye, draw/forfeit, correct standings, immutable finalization, no tandem Elo writes. Run existing service test to see missing feature.
2. Add additive single-games table and discipline column, idempotent installer migration, separate game result codes. Retain all tandem tables.
3. Implement separate individual pairing/standings helper, service dispatch under tournament lock, result validation and stale-form guards. Keep ordinary single events unrated in beta13.
4. Add admin and public render paths and controller tasks with existing Joomla ACL/CSRF. Test publication and result permissions; retain old routes and profiles.
5. Run all PHP tests, lint, migration double and XML/ZIP checks; review changes and package only verified phase. Record remaining roadmap in GitHub; do not imply FIDE certification or integration verification.
