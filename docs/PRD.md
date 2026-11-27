# Product requirements (build spec)

Source: `/product-studio/specs/08-schoolpulse.md` and the approved design in `design/`. Decisions: `docs/DECISIONS.md`.

## Users and stories
| ID | As a | I want | Evidence |
|---|---|---|---|
| A1 | platform admin | to register a school and its first admin without seeing learner data | AdminWorkflowsTest, TenantIsolationTest |
| A2 | school admin/head | to set up years, terms, classes, subjects, teachers, learners, guardians and roles | AdminWorkflowsTest |
| A3 | head | to import learners by CSV with a per-line validation report | ImportTest |
| B1 | teacher | to enter marks in a number-pad grid with validation, ABS/EXC, drafts | MarksTest, e2e |
| B2 | head | a configurable competency scheme and class summaries | GradingSchemeTest, ReportsTest |
| C1 | class teacher | to take a register in under 30 s on a phone, with late/absent/excused | AttendanceTest, e2e |
| C2 | guardian | a notice (no names) when my child is absent or late, only if I agreed | AttendanceTest |
| D1 | teacher | transparent "may need support" suggestions that explain themselves | RuleEngineTest, FlagsTest |
| D2 | head | to set thresholds per school, with versions and preview | FlagsTest |
| E1 | staff | to open, assign, review and close cases with reasons; overdue reminders | CasesTest |
| F1 | head | student, class, subject, cohort, attendance, intervention reports as HTML/CSV with a reproducibility stamp | ReportsTest |
| G1 | guardian | to see my child's attendance, results (bands), agreed plan and message the school, in English or Kiswahili, within my consent | AccessMatrixTest |
| H1 | teacher | explainable draft summaries and guardian messages that I must accept and approve | AiAssistTest |
| I1 | DPO | an access log, break-glass review, retention, exports, deletion, legal hold | PrivacyTest, RetentionAndRequestsTest |

## Non-functional and security requirements
Multi-tenant isolation by one scope; RBAC plus object-level scoping; TOTP for staff; Argon2id; idle timeout; rate limits; CSRF; strict CSP; field encryption for sensitive notes; private encrypted documents; no PII in URLs/titles/logs/notifications; retention with approval; go-live gate. Detail: `docs/SECURITY.md`, `docs/PRIVACY.md`.

## Rule definitions (examples; thresholds are school-set)
| Rule | Triggers when | Example default |
|---|---|---|
| R1 Repeated unexcused absence | unexcused absences in the last N register days reach K | 3 in 10 |
| R2 Low attendance this term | (present+late)/register days below P%, with at least M days | 90%, 10 days |
| R3 Falling marks in a subject | latest result is D points under the previous-term subject average | 20 points |
| R4 Missed assessments | submitted assessments this term with no mark (absent or missing, not excused) reach K | 2 |
| R5 Repeated low results | last two results in a subject below C% | 35% |
| R6 Change in overall average | mean of subject averages differs from the previous term by D points (either direction) | 15 points, 3 results |

## Schema
See `database/migrations/` and the table list in `docs/ARCHITECTURE.md`. Public ids are ULIDs; school tables carry `school_id`; sensitive text columns are encrypted by model casts.

## Acceptance tests
The executable acceptance suite is the Pest feature suite plus `e2e/run.mjs`. The mapping of the spec's acceptance list to evidence is in `docs/ACCEPTANCE-REPORT.md`.
