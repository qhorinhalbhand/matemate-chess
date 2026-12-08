# Power Chess and Tandem Tournament-Companion – club chess expansion

Approved direction: one Joomla component, shared local players, independently selectable discipline and tournament format; keep `com_tandem` throughout beta. No requirement to migrate beta data to final clean installation. Final release gate #1 remains open.

## Stages
- 13: isolated individual game storage, common events/participants/rounds, Standard/Rapid/Blitz/Chess960, initial internal Swiss pairing, draw/forfeit result codes, color allocation, standings, admin and public results, final lock. No external or internal individual Elo writes yet.
- 14: stronger Swiss engine aligned with current FIDE rules, manual and randomized pairing per round, joining/pausing/reactivation between rounds; validate all coverage, repeat opponents, colors and byes; explicitly distinguish club rules from certified FIDE pairing.
- 15: KO with defined tiebreak progression, single/double round robin, same-opponent double games with reversed colors; clear policies for withdrawn players.
- 15.1: version/roadmap, Joomla ACL roles for organizers and frontend-only tournament directors, per-discipline statistics.
- 16: series of individually scheduled events, equal event weight (normalize earned points to configurable common maximum), configurable participation bonus independent of match points, no bonus for absence, optional alternative scoring and drop scores. Define denominator and tie-break policy before implementation.
- 17: external rating catalogue separate from local profiles; official DSB and FIDE data, ID links with manual confirmation, manual players without ID, local snapshot at registration, validated transactional replacement, administrator-only download and upload. Uploaded sample is Swiss-Chess binary LST/SWX; don't treat it as CSV and don't redistribute it. Use open documented DSB CSV and official FIDE XML/TXT instead; verify actual format and download limits.
- 18: local Chess960 Elo with initial estimate from Rapid, then Standard, DWZ, Blitz, manual/default; 10+5 typical; independent rating history; configurable K and experience. Imported ratings are read-only. Standard, Rapid, Blitz and DWZ are external/manual only; no local recalculation planned.
- 19: usability, integration tests, performance. RC: review/security cleanup, actual Joomla/MySQL testing, final identifier decision, fresh production install.

Alternative rejected: separate component would duplicate profiles, permissions and history. Reusing team result fields for single games would risk tandem regressions; separate game records are preferred. Preserve existing published events and avoid any destructive beta migration. No claim of FIDE certification.
