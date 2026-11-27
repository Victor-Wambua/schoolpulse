# Architecture

Modular monolith. One Laravel application, one database, server-rendered Blade pages enhanced with a small vanilla JS file. No queue workers or Redis are required (the scheduler runs two daily commands).

## Stack and why
| Choice | Reason |
|---|---|
| Laravel 13 / PHP 8.4 | Mature auth, validation, encryption, rate limiting, migrations; founder's preferred stack. |
| SQLite (dev/test) with Postgres-portable migrations | The dev machine has no Postgres/Docker. Schema uses only portable column types; `docker-compose.yml` runs Postgres (not run here). |
| Blade + vanilla JS via Vite | Design is server-friendly and mobile-first; no framework needed; no CDN, strict CSP (`script-src 'self'`). |
| Pest, Pint, Larastan (level 5) | Fast tests, style, static analysis. |
| Argon2id | Password hashing (`config/hashing.php`). |

## Layers
```
routes/web.php          route map, middleware per area
app/Http/Middleware     SetTenant, SessionPolicy (idle/active/forced password change), RequireMfa, RoleGate, SecurityHeaders
app/Http/Controllers    thin: validate, authorise through services, render
app/Services            domain logic (no HTTP): StudentAccess (object-level authorisation), AttendanceService, MarksService,
                        Rules/{RuleEngine, FlagService, RuleConfigs}, GradingScheme, Reports/ReportBuilder, Import/StudentImport,
                        Ai/{DraftGenerator, DraftService, OutputGuard, LlmAdapter, LlmDraftGenerator}, Notify/*, Privacy/{AccessLogger,
                        DocumentService, StudentExport, StudentDeletion, Retention}
app/Models              Eloquent; every school table uses BelongsToSchool
resources/views         Blade (layouts, staff, guardian, admin)
resources/css, js       design tokens + components (from design/prototype), vanilla JS (register, marks grid, dialogs)
```

## Multi-tenancy
`Tenant` holds the current school id (set by `SetTenant` from the signed-in user, before route-model binding). `SchoolScope` adds `where school_id = ?` to every query of every tenant model, and returns nothing when no tenant is set (fail closed). `BelongsToSchool` fills `school_id` on create and refuses cross-tenant writes. The platform admin has no school and therefore sees no tenant rows. Console commands iterate schools with `Tenant::run`.

## Authorisation (defence in depth)
1. Route role gate (`role:` middleware) per area.
2. Tenant scope on every query (cross-school ids return 404).
3. Object-level rules in `StudentAccess`: head/deputy/case manager see all learners of the school; a teacher only learners in classes they teach (class teacher or subject assignment); marks are further limited to assigned subjects for subject teachers; guardians only through verified `guardian_student` links plus per-link consent flags.
4. Sensitive data: restricted notes and documents need author/case manager/DPO or a time-limited, reason-logged break-glass grant.
5. Every learner-touching route writes an `access_logs` row (a test enumerates routes and fails if a new one is unmapped).

## Rule engine
`RuleEngine::evaluate(configs, StudentData)` is pure. `FlagService` loads data (current and previous term), runs the engine, and stores/updates `flags` (idempotent, evidence-keyed so dismissals persist until new evidence). It runs after register submission, marks submission/correction, and rule changes. Rule configs are versioned rows (`rule_configs`), per school.

## Data model (tables)
schools, users; academic_years, terms, school_classes, subjects, class_teachers, subject_assignments; students, enrolments, guardian_student (consent flags, verification); grading_schemes (versioned bands); attendance_registers/records; assessments/marks; rule_configs, flags; interventions, intervention_actions, student_notes; access_logs, audit_events, break_glass_grants; messages, ai_drafts, documents; retention_policies, data_requests, import_runs, report_runs; notifications (framework). Foreign keys cascade from `students` so deletion removes dependants; access logs are kept without names.

## Background work
`schoolpulse:remind-overdue` (daily, notifications without names) and `schoolpulse:purge --dry-run` (weekly report). Both iterate schools. Purge enforces only APPROVED policies and skips legal holds.

## Integrations (all sandbox or interface)
Email: written to the message log only. SMS: `SmsGateway` interface with a null implementation. LLM: `LlmAdapter` interface, off. NEMIS/KEMIS: none. Payments: none.

## Health, config, deployment
`GET /health` returns status and database state (no school or child data). Configuration via environment (`.env.example`); `config/schoolpulse.php` holds defaults (rule examples, example scheme, retention placeholders). See `docs/DEPLOYMENT.md`.
