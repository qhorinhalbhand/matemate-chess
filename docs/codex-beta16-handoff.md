# Beta 16 — Codex implementation handoff

Base: Beta 15.2, main commit fbb6f6358cab1ecee5bd1b3b3a4b3449a025d285. Issue #2: https://github.com/qhorinhalbhand/tandem_chess/issues/2. Read AGENTS.md and docs/superpowers/specs/2026-12-07-beta16-series.md. Beta 15.1 already introduced roles, version display and discipline statistics; Beta 15.2 fixes role setup. Do not reimplement these or move Beta 18 Chess960 Elo / external rating import into this release.

## Confirmed functional scope

- Multiple configurable tournament series, e.g. PSV Triathlon (Chess960 rapid, rapid, blitz; roughly 7–9 events per year). Individual event weight is equal under the default placement rule, independent of event length.
- Planned number N of tournaments per series (positive integer), editable while series is ongoing. Validate number of already linked events and drops; never silently detach existing events.
- Default placement points: first 15, second 14, ... fifteenth and all later 1. Configurable placement scoring and independent additional attendance bonus. Earlier general design also mentions alternative normalized scoring: do not replace the newer explicit placement default; treat alternative scoring as secondary and document scope.
- Drop count D: 0 <= D < N-1; for N=1 only zero. Example N=10,D=4: count the best six placement results per player. Absent players receive no points/bonus; missing/unfinalized results not scored. Recalculate on changes without mutating underlying events.
- A native Joomla menu item type for a selected concrete series, showing public overall standings and a transparent breakdown; protect unpublished information.
- Integrate with existing role model and explicitly test permissions. Backend series creation/configuration for authorized organizers, no new administrative rights for frontend-only tournament directors; exact series grants should be checked against existing spec and user policy.
- Keep the existing component, existing rating and prize logic, and historical data intact.

## Decisions proposed for review (not confirmed by user)
- Attendance bonus remains for actual participation in events whose placement result is dropped, as specified by the independence principle; bonus for absence is zero. Keep placement and attendance columns separate. Default bonus zero unless a prior explicit configured default is found.
- Equal series totals share rank; stable display order (e.g. player ID) must not create artificial sporting tie-breaks. No new tie-break rules without confirmation.
- Prevent duplicate links for the same event within one series, count each player once per event, permit distinct series to share an event unless existing requirements say otherwise. Use a documented stable ranking policy for tied event placements.
- Define explicit series lifecycle (open/closed) and behavior of closed series before implementing irreversible state. Do not assume closing individual events automatically closes a series. Where ambiguity remains, use reversible choices and record them; ask the project owner in Codex before irreversible changes.

## Execution sequence / acceptance criteria
1. Inspect current source and existing schema, routes, role checks and result calculation. Run existing PHP suite and browser checks; record baseline. Draft detailed implementation plan with exact interfaces and test locations, following Superpowers if available. Read current Joomla docs (Context7 if available).
2. Pure series scoring engine and unit tests: 1st/2nd/15th/16th, custom points, independent bonus, absence, tied totals, fewer than N-D completed events, N=1, invalid D, N=10 D=4 and changes to N/D. Example placement points [15,14,13,12,11,10,9,8,7,6] sum to 75 for the best six, plus ten attendance bonuses if the proposed bonus policy is adopted. Reject duplicates and invalid values. Add test file tests/series-scoring.php or equivalent.
3. Persistence and migration: inspect com_tandem/admin/sql/install.mysql.utf8.sql, com_tandem/script.php, com_tandem/admin/src/Shared/TandemService.php and existing migration/service tests. Add minimal separate series schema and transaction-safe linking, validated updates and calculation using actual finalized event standings. Test repeat upgrade, preservation of existing records, concurrency limits, duplicate links, invalid inputs, and published/unpublished results. Do not modify completed tournament results.
4. Backend UI and role gates: inspect admin/src/Controller/DisplayController.php, admin/src/Service/AdminRenderer.php, admin/access.xml, admin/src/Shared/RoleSetup.php and config.xml under com_tandem. Implement create/edit/list/link operations, validation, existing role setup compatibility, CSRF, localized labels and accessible dark/light UI. Test unauthorized direct requests and old roles.
5. Frontend series detail/menu: inspect com_tandem/site/src/Controller/DisplayController.php, site/src/Service/Router.php, SiteRenderer.php and site/tmpl/tournament/default.xml under com_tandem. Add series selector, menu metadata, route/SEF roundtrip and public standings with breakdown, safe escaping and publication filters. Verify public routes cannot disclose hidden events/player private fields.
6. Release: update manifest, ReleaseInfo, CHANGELOG, README, German/English strings and roadmap. Run complete PHP suite, lint, XML parsing, browser tests, and live Joomla 5/6 install/upgrade if environment available. Build and verify installable and source ZIPs, report counts, commands, limitations and archive hashes. Open a PR for review, never merge main automatically.

## Current limitations
The handoff is based on repository docs and manifest, not a fresh execution of the full test suite. Live Joomla/real MySQL tests are not confirmed by prior documentation. No production access required. Do not claim tests were run if they were not. No secrets or personal data in this public repository.
