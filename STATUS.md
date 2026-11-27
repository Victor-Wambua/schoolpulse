# SchoolPulse status

Phase A (design): complete (`design/design-review.md`). Phase B (build): complete for the pre-pilot scope; **not production ready**. Synthetic data only.

- App: Laravel 13 / PHP 8.4, SQLite dev, Postgres-portable. Run: see `README.md`.
- Verified in this build: Pest 188 tests (2,187 assertions) passing; Larastan level 5 clean; Pint clean; composer and npm audits clean; Playwright journeys 59/59 with no console errors. Coverage not measured.
- Not run: CI (nothing pushed), Docker build, Postgres.
- Acceptance scoring: `docs/ACCEPTANCE-REPORT.md`. Limitations: `docs/KNOWN-LIMITATIONS.md`.
- Outstanding external dependencies: legal review and counsel answers; official KNEC/KICD documents for bands; reading the OECD note and ODPC guidance directly; DPO and consent process; SMS provider; a pilot school; hosting; independent penetration test; native Kiswahili review.
- Design prototype tools remain in `tools/` (`node tools/clickthrough.mjs`, `node tools/contrast.mjs`).
