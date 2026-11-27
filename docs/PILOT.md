# Pilot plan

Nothing in this document has been validated with a school. Every number below is a target or a question, not a result. A pilot may not start until the go-live gate (`docs/GO-LIVE-GATE.md`) is satisfied for the pilot school.

## 1. Pilot guide
- **Goal:** learn whether teachers can capture attendance and marks faster than their current method, and whether the "may need support" list leads to useful, owned follow-up, without harming learners or trust.
- **Scope:** one school, 2 to 4 classes, one term. SchoolPulse complements the school's existing systems: it does not do fees, timetables or report-card publishing.
- **Data:** only after the gate. Until then, synthetic data.
- **Roles to name before start:** head (sponsor), school admin/DPO contact, one counsellor/case manager, class teachers, a teacher champion, the SchoolPulse support contact.

## 2. School onboarding (about two weeks, to be tested)
1. Agreement and data-protection steps: controller/processor roles, privacy notice, guardian consent process, DPO named (with counsel).
2. Platform admin registers the school and its first school admin (one-time password; MFA set up).
3. School admin creates staff accounts; everyone enrols TOTP.
4. Head sets up the year, terms, classes, subjects, class/subject teachers.
5. Head chooses the assessment scheme from official documents and enters the bands (the shipped scheme is an example).
6. Import learners by CSV (`docs/CSV-FORMATS.md`); review the validation report; verify guardian identities and links.
7. Staff session (60 minutes): attendance, marks, reading a flag, what the rules never do, break-glass and the access log.
8. Head and teachers review the example thresholds and set the school's own (versioned, logged).
9. Guardian onboarding: explain what is shared, collect consent choices, show the portal (English/Kiswahili once the translation is reviewed).
10. Soft launch: attendance only for two weeks, then marks, then rules and cases.

## 3. Support workflow
Tier 1: school champion. Tier 2: SchoolPulse support by email within one working day (target). Severity: S1 access problem or possible data exposure (same day; stop use if needed; DPO informed); S2 a core flow broken; S3 questions. Never send learner data in support messages; use admission numbers and screenshots with names hidden (Settings, "Hide learner names").

## 4. Safeguarding escalation
SchoolPulse does not replace the school's safeguarding policy. A concern goes to the designated safeguarding lead (DSL) immediately, by the school's own process. In the app: record a restricted safeguarding note (visible to the author, counsellor and DPO), open a case if useful, and use break-glass only with a genuine reason (it is logged and reviewed). Rules never contact a guardian or authority automatically. Mandatory reporting duties and thresholds must come from counsel and the school's policy (not read during design).

## 5. Success metrics (targets to agree with the school; baseline first)
| Metric | How measured | Target (hypothesis) |
|---|---|---|
| Register time | in-app submit time vs school baseline | under 30 s median on a phone |
| Registers submitted on time | registers per school day / classes | above 90% |
| Marks entered within a week of assessment | submitted_at vs held_on | above 80% |
| Flags reviewed (dismissed with reason or case opened) within 5 school days | flag timestamps | above 80% |
| Cases with owner, review date and documented closure | case fields | 100% |
| Overdue case reviews | cases past review date | falling month on month |
| Guardian consent recorded | links with a choice saved | above 70% of linked guardians |
| Teacher-reported usefulness | short survey | to be set with teachers |

## 6. Feedback
Fortnightly 20-minute teacher check-in; end-of-term survey (teachers, head, guardians who opted in); a feedback box in the support channel; a log of dismissal reasons (aggregate) to see which rules are noisy; no individual teacher performance scoring.

## 7. Risk register
| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Real child data enters before the gate | medium | severe | Gate refuses production boot; staging banner; written rule |
| Flags treated as labels or used for discipline | medium | high | Wording "may need support", no ranking, rules page, training, dismissal reasons audited |
| Thresholds poorly fitted (noisy or missed) | high | medium | Example labels, school-set thresholds, preview, versioning, review each term |
| Wrong assessment bands used | medium | high | Example scheme warning; head maps from official documents |
| Teacher time burden | medium | high | Measure register/marks time; phone-first flows; stop if slower than current method |
| Guardian misunderstanding or low literacy | medium | medium | Plain language, Kiswahili (after review), school explains in person |
| Unauthorised access / over-broad staff access | low-medium | severe | Object-level scoping, access log, break-glass review, MFA |
| Loss of the encryption key or backups | low | high | Key stored separately; restore test |
| School systems change (NEMIS/KEMIS) | medium | low | CSV only; no integration claims |
| SMS cost/provider unresolved | high | low | Email/portal first; SMS adapter only |

## 8. Business model (hypothesis from the founder's spec; no prices asserted)
School subscriptions; multi-school network plans; NGO licensing; institutional analytics for networks (aggregates only, minimum group sizes); sponsored deployments. Pricing, packaging and willingness to pay are untested and must come from pilot conversations. Costs to estimate: hosting, SMS, support time, security testing, legal review.

## 9. Impact metrics (to measure; nothing claimed)
Attendance rate trend for supported learners vs school baseline; time from first absence pattern to a recorded conversation; share of cases closed with outcome "improved" (with reasons read by humans, not a score); teacher hours saved per week; guardian contact made after notices. Do not attribute outcome changes to SchoolPulse without a comparison and a longer period.

## 10. Exit criteria
Continue, adjust or stop at term end. Stop if safeguarding, privacy or teacher-workload concerns outweigh benefits, or if the DPO or head withdraws consent.
