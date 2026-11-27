# API

SchoolPulse has **no public or partner API** in this build. The application is server-rendered; the HTTP routes are internal to the web UI and protected by session auth, CSRF, MFA and role gates. No OpenAPI document is provided because there is no API contract to publish; creating one is a pilot decision (it would need token auth, scoping and its own security review).

## Machine-readable endpoints
| Route | Auth | Output |
|---|---|---|
| `GET /health` | none | `{"status":"ok","database":"ok","mode":"demo"}` (503 if the database is down). No school or child data. |
| `GET /up` | none | Framework liveness check. |
| `GET /reports/run?type=...&format=csv` | staff (role-gated, throttled) | CSV with comment header (title, time, sha256 checksum, scheme, rule versions). |
| `GET /requests/{id}/export` | school admin, after identity check | JSON copy of one learner's data (restricted notes counted, not included). |
| `GET /import/sample.csv` | head/deputy/school admin | Synthetic sample file. |

## Route map
Run `php artisan route:list` for the full list. Areas: auth (`/login`, `/mfa`, `/password`), staff (`/today /attendance /marks /review /students /cases /reports`), leaders (`/dashboard /rules /setup /import`), privacy office (`/privacy/log /requests /retention /users`), guardians (`/family/*`), platform (`/platform/schools`).

CSV formats: `docs/CSV-FORMATS.md`.
