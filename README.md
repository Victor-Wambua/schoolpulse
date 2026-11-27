# SchoolPulse

Early-support layer for schools: fast attendance and marks capture, transparent "may need support" suggestions, owned interventions, guardian communication within consent, and child-privacy tooling. Founder: Victor Wambua. Initial market: Kenya.

**Status: pre-pilot build on SYNTHETIC data. Not production ready.** Do not load real children's data. Read `docs/KNOWN-LIMITATIONS.md` and `docs/GO-LIVE-GATE.md`.

What it is not: a replacement for the school's records system. There is no NEMIS/KEMIS integration (CSV only), no official grading table (the shipped scheme is an example), and no automated decisions about children.

## Run it
Requirements: PHP 8.4 with sqlite, sodium, gd, fileinfo, mbstring; Composer; Node 22+.
```
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed          # synthetic schools, see docs/DEMO-DATA.md
npm install && npm run build
php artisan serve --port=4440       # http://127.0.0.1:4440
```
Set `DEMO_PASSWORD` in `.env` before seeding (the seeded users share it). Staff sign-in needs a 6-digit code: `php artisan schoolpulse:demo-code head@kilele.test`. Accounts and walk-through: `docs/USER-GUIDE.md`.

## Test it
```
composer test && composer lint && composer analyse && composer audit && npm audit
npm run build && node e2e/run.mjs     # browser journeys (needs the Playwright browser from tools/)
```
Results: `docs/TESTING.md`, `docs/ACCEPTANCE-REPORT.md`.

## Documents
`docs/`: PRD, ARCHITECTURE, DECISIONS, SECURITY, PRIVACY, GO-LIVE-GATE, API, CSV-FORMATS, DEPLOYMENT, PILOT, USER-GUIDE, KNOWN-LIMITATIONS, TESTING, DESIGN-FIDELITY, DEMO-DATA, ACCEPTANCE-REPORT. Design package: `design/`. Status: `STATUS.md`.

## Stack
Laravel 13, PHP 8.4, SQLite (dev/test) with Postgres-portable migrations, Blade and vanilla JS via Vite (no CDN), Pest, Pint, Larastan. Ports 4440 to 4459 are reserved for this product.
