# Deployment (staging only, synthetic data only)

Nothing has been deployed. The Dockerfile and compose file were written but **not built or run** on the development machine (it has no Docker or Postgres). Expect to debug them on first use. Never deploy to production, and never load real children's data into staging.

## Environment variables (see `.env.example`)
| Variable | Meaning |
|---|---|
| `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_URL` | Standard Laravel. `APP_DEBUG=false` outside local. Generate the key with `php artisan key:generate --show` and keep it secret; losing it makes encrypted fields unreadable. |
| `APP_MODE` | `demo`, `staging` or `production`. `production` is refused until the go-live gate is confirmed. |
| `DB_CONNECTION` and `DB_*` | `sqlite` (dev) or `pgsql` (staging). |
| `HASH_DRIVER` | `argon2id`. |
| `SESSION_LIFETIME`, `SESSION_SECURE_COOKIE` | Idle timeout in minutes (also used by the idle middleware); secure cookie must be true behind HTTPS. |
| `MAIL_MAILER` | `log`. No real email is sent by the app (sandbox). |
| `SCHOOLPULSE_LLM_ENABLED` | `false`. No LLM adapter ships. |
| `GOLIVE_*` | Gate items; leave false. |
| `DEMO_PASSWORD` | Password for synthetic seeded users (staging/demo only). |

## Local run (development)
```
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed          # synthetic Kilele Junior School + a second fictional school
npm install && npm run build
php artisan serve --port=4440
```
Print a demo user's current TOTP code (demo/staging only): `php artisan schoolpulse:demo-code head@kilele.test`.

## Staging (compose, not run here)
```
export APP_KEY=$(php artisan key:generate --show) DB_PASSWORD=...
docker compose up --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force      # synthetic data only
```
Put a TLS-terminating reverse proxy in front (the container serves HTTP on 8080) and set `SESSION_SECURE_COOKIE=true` and trusted proxies. Health check: `GET /health`. The container runs php-fpm, nginx and a one-minute scheduler loop (`schedule:run`) for the daily reminder and weekly purge dry run.

## Backup and restore notes
- **Database:** Postgres `pg_dump -Fc schoolpulse > backup.dump` nightly; restore with `pg_restore -d schoolpulse backup.dump`. For SQLite use `sqlite3 database/database.sqlite ".backup backup.sqlite"`. Encrypt backups and keep them for no longer than the retention policy allows (a deleted learner reappears if an old backup is restored; re-run deletions after restore).
- **Files:** back up `storage/app/private` (encrypted documents). They are useless without the `APP_KEY`, so store the key separately from backups.
- **Test the restore** before relying on it: restore into an empty database, run `php artisan migrate --force`, open `/health`, and sign in as a seeded user.
- Not implemented: automated backups, point-in-time recovery, key rotation.

## Pre-staging checklist
`composer lint && composer analyse && composer test && composer audit && npm audit`, `npm run build`, `node e2e/run.mjs` (needs the Playwright browser from `tools/`), confirm `APP_MODE=staging`, confirm the database holds only synthetic data.
