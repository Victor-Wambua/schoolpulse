# Acceptance report

Build under test: local repository HEAD, synthetic data only. **Not production ready.** Scores are Met, Partially or Not met, with evidence from runs executed during this build.

## Executed results
| Check | Result |
|---|---|
| Pest (unit + feature) | 188 tests, 2,187 assertions, all passed (about 10 s) |
| Browser journeys (Playwright, Chromium) | 59 checks passed, 0 failed, 0 console errors (`docs/e2e-results.json`) |
| Larastan level 5 | 0 errors |
| Pint | clean |
| composer audit / npm audit | no advisories / 0 vulnerabilities |
| Code coverage | not measured (no coverage driver installed; none invented) |
| CI | workflow written (`.github/workflows/ci.yml`), never run (nothing pushed) |
| Docker image / compose | written, not built or run (no Docker here) |

## Spec acceptance list (`specs/08-schoolpulse.md`)
| Criterion | Score | Evidence and caveats |
|---|---|---|
| Academic structures (years, terms, classes, subjects, teachers) | Met | Setup screens; AdminWorkflowsTest. |
| Enrolment | Partially | Learners added singly or by CSV and enrolled in a class; guardians linked and verified. No promotion, transfer or withdrawal workflow. |
| Assessments | Met | Grid with validation, drafts, submission, corrections (MarksTest, e2e). |
| Attendance | Met | Daily register, late/absent/excused, summaries, phone flow measured under 30 s in the browser journey (scripted taps; real-user timing untested). |
| Historical comparison | Met | Previous term vs this term on the learner page, in reports and in rules R3/R6. |
| Support-needed identification via transparent rules | Met | Six rules, versioned, per-school, explained, dismissible; golden tests with hand-computed fixtures; thresholds are examples only. |
| Interventions tracked | Met | Create, assign, review dates, actions, outcomes, closure reasons, overdue reminders (CasesTest, e2e). |
| Reports | Met | Student, class, subject, cohort, attendance, intervention reports; dashboard; print and CSV; reproducibility stamp. No PDF generation. |
| Guardian comms respect permissions | Met | Verified links, per-link consent for notices/results/plans, notices without names, drafts never auto-sent. SMS is an interface only, email is sandbox, Kiswahili is a draft. |
| Unauthorised users cannot access child records | Met | Authorisation matrix, tenant isolation, guardian-child denial, break-glass, access-log completeness tests and the e2e denial checks. No external pentest. |
| AI suggestions explainable and reviewable | Met | Deterministic template, sources listed, guard against ranking/sanction text, explicit accept and separate approve-and-send, logging; LLM path off by default and de-identified. |
| Data export | Met | DPO-run JSON export per learner after guardian request; CSV report exports; restricted notes withheld pending DPO decision. |

## Universal acceptance list (`STUDIO.md`)
| Criterion | Score | Evidence and caveats |
|---|---|---|
| Critical journeys work | Met | e2e: teacher (phone) attendance then marks then flag with explanation; counsellor case through closure; guardian own-child only; break-glass; DPO log. |
| Data persists | Met | Database-backed; e2e checks rows after actions; feature tests. |
| Business logic tested | Met | Rule engine golden tests, grading, marks, attendance edge cases, retention, report aggregates. |
| Authentication and authorisation work | Met | Argon2id, TOTP, throttling, idle timeout, RBAC, object-level scope, tenant scope. |
| Critical data protected | Partially | Sensitive notes, actions, import reports, documents and TOTP secrets are encrypted; learner names, marks and attendance are plaintext columns (rely on database/disk encryption in deployment); no key rotation. |
| Error handling | Partially | Validation and domain errors are handled and tested (400/403/404/409/419/422/429 paths); HTTP error pages other than the denied-learner page are Laravel defaults. |
| Reports from actual data | Met | All reports compute from stored rows; checksums verified by tests. |
| APIs documented | Met | There is no public API; routes and machine-readable endpoints are documented (`docs/API.md`). No OpenAPI because there is no contract. |
| Tests executed | Met | See table above. |
| No unresolved critical security issues | Met (with caveat) | No known unresolved critical issue from the checks run; the e2e run found and fixed inline-handler CSP violations and a seeding/serve configuration issue. No external penetration test was done; see `docs/SECURITY.md` for open risks. |
| Deployable to staging | Partially | Dockerfile, compose, nginx and supervisor files, health endpoint, env docs and backup notes exist; none built or run here. Local run verified. |
| Docs complete | Met | README and `docs/` (architecture, security, privacy, go-live gate, API, deployment, pilot, user guide, limitations, testing, decisions, CSV, demo data, design fidelity). |
| Known limitations disclosed | Met | `docs/KNOWN-LIMITATIONS.md`. |
| Pilot plan exists | Met | `docs/PILOT.md` (guide, onboarding, support, safeguarding escalation, metrics, feedback, risks, model). Nothing claimed without a pilot. |
| Business and impact metrics defined | Met | `docs/PILOT.md` sections 5, 8, 9 (hypotheses and measures; no prices or results asserted). |

## Quality gates from the brief
| Gate | Score |
|---|---|
| Authz / object-level scoping matrix, guardian-child link tests, cross-school isolation | Met (AccessMatrixTest, TenantIsolationTest) |
| Rule-engine golden tests (triggers, near-misses, dismissals, versioning) | Met (RuleEngineTest, FlagsTest) |
| Grading-scheme configurability tests | Met (GradingSchemeTest, AdminWorkflowsTest) |
| Attendance and marks edge cases | Met |
| Access-log completeness; no-PII-leak tests | Met (route enumeration; titles, URLs, logs, notices) |
| Encryption-at-rest test | Met (raw column and file checks) |
| Retention/purge, export, deletion | Met |
| AI-draft guardrail tests | Met |
| Report reproducibility | Met |
| composer audit / npm audit / Pint / Larastan | Met (level 5; higher levels not attempted) |
| Browser e2e incl. mobile viewport checks and break-glass | Met (Chromium only) |
| Real-app screenshots compared with design | Partially (`docs/DESIGN-FIDELITY.md`: two screens compared in detail, others at layout level) |
| CI workflow, Dockerfile + compose, health, backup notes | Partially (written, not run) |
| Coverage percentage | Not measured |
