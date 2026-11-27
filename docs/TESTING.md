# Testing

All numbers below come from executed runs of this build.

## Commands
```
composer test        # Pest: unit + feature (SQLite in memory)
composer lint        # Pint (style)
composer analyse     # Larastan, level 5
composer audit       # PHP dependency advisories
npm audit            # JS dependency advisories
npm run build && node e2e/run.mjs   # browser journeys (Playwright Chromium from tools/), starts its own server on port 4440
```
The e2e script seeds a fresh synthetic database, starts PHP's built-in server with that database, drives Chromium (phone and desktop viewports, light and dark), writes `docs/e2e-results.json` and screenshots to `docs/screenshots/`, and deletes the temporary database. It needs `sqlite3` and the Playwright browser installed by `tools/` (Phase A).

## Results (last run)
| Check | Result |
|---|---|
| Pest | 188 tests, 2,187 assertions, 188 passed (about 10 s) |
| Larastan level 5 | 0 errors |
| Pint | clean |
| composer audit | no advisories |
| npm audit | 0 vulnerabilities |
| Browser journeys | 59 checks passed, 0 failed, 0 console errors (`docs/e2e-results.json`) |
| Coverage | not measured (no coverage driver) |

## What the suites cover
- **Unit (37):** TOTP against RFC 6238 vectors; rule engine golden tests with hand-computed fixtures (for each of R1 to R6: triggers, near-misses at the boundary, exclusions, evidence changes, disabled rule); grading scheme mapping and validation; mark cell parsing; CSV injection; output guard; go-live gate logic.
- **Feature (151):** authentication, TOTP, rate limits, idle timeout, forced password change; tenant isolation (every school table enumerated, both directions, fail closed, cross-school routes); authorisation matrix for every role on the learner page, subject-teacher scoping, break-glass, restricted notes, guardian-child links and consent; attendance (rules, edits, notices, SMS sandbox); marks (validation, draft/submit/correction, audit); flags (versioning, dismissals, evidence, review ordering); cases (lifecycle, reminders); reports (hand-computed aggregates, minimum group size, reproducibility, scheme/rule stamps, CSV); import (line report, apply, bad files); AI guardrails (deterministic, sources, never auto-sent, consent block, LLM off and de-identified); privacy (access-log completeness by route enumeration, no PII in titles/URLs/logs, encryption at rest, upload validation, authorised serving); retention, export, deletion, legal hold, guardian requests; admin workflows and a real-process go-live gate test; smoke render of every screen for every role.
- **Browser journeys:** teacher on a phone takes attendance (timed, under 30 s), enters marks with the number-pad flow and validation, the flag appears with its explanation, dismissal rules; counsellor opens a case, records an action, changes the review date, closes with a reason; guardian sees only their own child and is denied the other (404) and staff pages (403); break-glass opened and visible in the DPO's log; head sees aggregates, previews a rule, downloads a stamped CSV; CSRF 419, CSP header, health endpoint; no horizontal scroll on key phone screens.

## Manual checks still to do
Screen-reader pass, real device testing, tester sessions with teachers and guardians, Kiswahili review, restore test of backups.
