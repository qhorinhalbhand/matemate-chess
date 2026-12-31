# MateMate Chess · instructions for a new session

## Start here

1. Locate the checkout containing `com_matemate/matemate.xml`. Inspect `git status -sb`, recent commits, the diff, the upstream branch and any related open PR before editing. Preserve unfinished work. Compare the last Stable tag, the most recent preview and the checked-out revision.
2. Read [README](README.md), [CHANGELOG](CHANGELOG.md), [platform](docs/platform.md), [roadmap](docs/roadmap.md) and the current task, issue and acceptance criteria. Use [technical notes](docs/technical.md) to locate the relevant code and tests. Beta handoffs, earlier RC plans and dated test reports describe their own revisions only.
3. For the 1.2.0 cycle use the [stage plan and issue map](docs/planung-1.2.0.md). **1.1.0 is frozen Stable.** [1.1.2](docs/abnahme-1.1.2.md) is a published test build awaiting operator acceptance. Check feedback and unresolved issues before the next stage. A roadmap entry or a previous chat’s release approval does not authorize implementation, merge or publication.

## Working agreement

- Use an isolated branch from reviewed main and small focused commits. No force pushes. Merge only with explicit owner approval for that PR and green checks on the reviewed head. Publication needs its own authorization. Never deploy to a user site.
- Use Superpowers test-driven development, systematic debugging, review and verification when available, otherwise follow the equivalent process. For functional changes reproduce the problem first. Consult current official Joomla documentation (Context7 if available). Use native public APIs, injection, Joomla routing and Web Asset Manager. Keep existing modes, defaults and DE/EN translations. Avoid rewrites and new runtime dependencies.
- For planning and documentation work keep changes within scope. Record lasting decisions in the relevant guide, update the roadmap and issue status when applicable, and leave historical release notes intact. Report evidence, unresolved decisions and skipped tests. Never imply that CI replaces practical acceptance.

## Non-negotiable constraints

- Check at start and finish. Joomla 6.x from 6.2.2, PHP 8.4.0 minimum, test 8.4 and current 8.5, MySQL 8.0.13+ InnoDB only (8.4 LTS preferred). Only the owner can change these floors. No MariaDB development, tests, support claim or vendor ban. No reliance on `behaviour/compat6`. Disable and verify it before and after each install and upgrade on disposable sites only. Keep the early manual-upload refusal parseable on PHP 8.3. Test future PHP branches separately when Joomla supports them. No Joomla 7 support claim.
- Use additive, idempotent migrations. Preserve player and club data, snapshots, roles, archives, existing update paths and published artifacts. Never rewrite finalized results or rating history when recomputing series. See [data coverage](docs/datenverwaltung-110.md).
- Public repository. Use synthetic data only. No credentials, real player data or production dumps. Follow [private reporting](SECURITY.md). Enforce Joomla ACL, scoped [role permissions](docs/rechte110.md), CSRF and state checks at every write. Keep Spielleiter, Jugendwart and Turnierleiter distinct. Protect birth data and apply current visibility before searching, sorting or sending any fields to browsers.

## Verification and release

- Follow [CONTRIBUTING](CONTRIBUTING.md) and [CI](.github/workflows/ci.yml). Baseline and final runs include all `tests/*.php` (stop on failure), `tests/admin-theme.py` and `tests/manual-selection.py` where available. Lint PHP, validate XML and inspect the ZIP. Keep domain, security, privacy, accessibility, backup, concurrency, migration and integrity checks. Fail on diagnostics. Report commands, actual runtime versions and which tests used doubles.
- Keep the real MySQL job with the minimum and newest stable Joomla 6, deduplicated. For 1.1.1 through 1.2.0 test fresh installation, direct upgrade from populated published 1.1.0 and identical-ZIP reinstall. Retain the historical 1.0.7 → 1.1.0 upgrade path. No migration promise between experimental builds or artificial version block. No arbitrary package size ceiling.
- Follow the [release procedure](docs/github.md). Review upstream changes and confirm test and production **web** PHP with the operator before release. Verify installer and source archives, checksums and both public feeds. Never publish internal platform builds. Numeric 1.1.1–1.1.7 are GitHub pre-releases, RC feed only, never Latest. 1.2.0 Stable needs explicit acceptance.

## Age classes and interactive lists

Use the shared PHP class AgeClass for every sporting age decision, including new filters, prizes and future series rules. Use the event start year unless a season override applies. General lists use the current year. U-N includes birth years from reference year minus N onwards, N+ includes that year and earlier. Unknown birth years remain unclassified. Keep explicit birth-year cutoffs, actual birthdays and finalized awards distinct. Test both sides of each boundary and a change of year. Never recalculate archived awards.

Prefer live filtering and sorting for comparable lists. Reuse the picker and Joomla Web Asset Manager. Keep selection independent of visibility and require explicit submission. Apply public visibility rules on the server before searching or sorting. Never send private fields to the browser to hide them there. Verify no navigation in a real browser and retain ACL, CSRF, eligibility and duplicate checks on submission.
