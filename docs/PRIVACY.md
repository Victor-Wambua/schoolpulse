# Privacy: data map, minimisation, retention

**Confirm all of this with counsel before any pilot with real learners.** This document describes what the software does. It is not legal advice and claims no compliance with the Data Protection Act 2019, the Children Act, ODPC guidance or any education or safeguarding rule. The design research did not read the statute, the ODPC education-sector or children's-data guidance notes (PDF text could not be extracted), or retention law. Commentary suggests the Act has a section on children's data requiring guardian consent and protection of the child's best interests; that was not verified.

Today the system holds **synthetic data only** (labelled in the UI). The demo banner states this on every page.

## Data map
| Category | Fields | Purpose | Who sees it | Stored how | Retention (placeholder, not approved) |
|---|---|---|---|---|---|
| Learner identity | admission no., first name, last name, optional external UPI reference, status, class | Run the school's class lists | Teachers (own classes), head/deputy, case manager; guardians see only first name | Plain columns | until left + 7 yrs |
| Attendance | date, P/L/A/E per register | Daily registers, summaries, rules | as above (subject to class scope) | Plain | 7 yrs |
| Marks | score, status, assessment, subject, term | Term performance, rules | class teacher all subjects; subject teacher own subject; guardians only with consent (as bands) | Plain | 7 yrs |
| Flags | rule id/version, data points, computed-at, dismissal reason | Explain "may need support" prompts | teachers (own learners), leaders, case manager; never guardians | Plain | 2 yrs |
| Cases | title, goal, owner, review date, outcome, closure reason, actions | Track support | staff with access; goal to guardian only if shared and consented | actions encrypted | 7 yrs |
| Notes | kind, text, restricted flag | Staff observations; safeguarding notes | author; restricted: case manager, DPO, break-glass | encrypted | 7 yrs |
| Documents | title, PDF/JPEG/PNG | Letters, referrals | restricted by default | encrypted file on private disk | 7 yrs |
| Guardian account | name, email, language, links, consent flags | Portal, notices | school admin; the guardian | password hashed (Argon2id) | while linked |
| Staff account | name, email, role, TOTP secret | Sign-in | school admin | secret encrypted | while employed |
| Messages | notice, message, draft status, channel | Guardian communication log | staff for their learners; the guardian | plain | 2 yrs |
| Access log | user, role, learner id, action, reason, time | Accountability | DPO, head, case manager, auditor; guardian on request | plain, no names | 3 yrs |
| Audit events | config changes, exports, imports | Accountability | DPO | plain, no names | 3 yrs |
| AI drafts | text, sources, status | Teacher-reviewed drafts | author | plain | with notes |

## Minimisation
No photos, dates of birth, addresses, phone numbers, national ID numbers, health or behaviour records (the design deferred behaviour data). Guardians are identified by name and email only. Names can be hidden on screen (admission numbers shown instead). Notices to guardians contain no child name or attendance detail. Page titles, URLs (opaque ids), notifications and logs contain no learner names (tests assert this). The optional LLM path sends no identifiers.

## Guardian rights supported
Choose what is shared (notices, SMS, results, plans); ask for a copy (JSON export by the DPO after an identity check); ask for deletion (blocked while a legal hold or open case exists; otherwise removes the learner and dependants and their stored files); ask who viewed the record (released by the DPO).

## Retention
`retention_policies` are per school and start as unapproved placeholders. The purge job enforces approved policies only, never touches learners under legal hold, and has a dry run. Restricted safeguarding notes are withheld from exports pending the DPO's decision. Backups are outside the application's control; see `docs/DEPLOYMENT.md`.

## Open questions for counsel
Who is controller vs processor in a pilot; registration/DPIA duties; lawful basis and consent design for children; mandatory-reporting duties and what the break-glass log must record; retention periods; cross-border hosting; whether guardians may message teachers directly.
