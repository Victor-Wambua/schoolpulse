# Information architecture

Diagram: `ia-sitemap.svg` (sitemap by role).

## Principles
- Four role-shaped apps over one data model; each role sees only what it needs.
- Max 5 primary items on phones (bottom tab bar); desktop uses a left sidebar.
- Objects: School → Year → Term → Class → Learner; Assessment → Mark; Register → Attendance; Rule → Flag (suggestion); Case → Action; Guardian → Permission; Access event.
- A **flag is a derived, explainable view**, never a stored score on a child.

## Per-role navigation
| Role | Items (order) | Notes |
|---|---|---|
| Teacher | Today · Attendance · Marks · To review · Cases | Learner page reached from lists; Log note is global action. Scope: own class. |
| Head / deputy | Dashboard · To review · Cases · Reports · Import · Rules · Setup | All classes. Class views show counts only. |
| Guardian | Home · Progress · Support plan · Messages · Permissions | Own child only; EN/SW toggle. |
| Admin / DPO | Access log · Data requests · Retention · Users & roles | No marks access by default; sees logs, requests, policies. |
| Shared | Settings (theme, hide names) · Notifications · Sign-in · UI states | Notifications contain no names. |

## Routes (prototype)
`#/today /attendance /marks /review /student/:id /cases /case/:id` · `#/dashboard /reports /import /rules /setup` · `#/home /progress /support /messages /permissions` · `#/privacy /requests /retention /users` · `#/settings /states /login`.

## Permission model (design level)
| Data | Teacher | Head | Counsellor/DSL | Admin/DPO | Guardian |
|---|---|---|---|---|---|
| Learner record (own class) | read/write | read | read | none by default | own child, agreed items |
| Other class | denied + logged (break-glass) | read (logged) | read (logged) | none | none |
| Restricted notes | author only | break-glass | read/write | none | none |
| Rule thresholds | read | write (logged) | read | read | none |
| Access log | none | read | read | read/review | none |
| Export | class aggregates | all (logged, purpose for learner-level) | per policy | logged | own child request |

## Content model notes
Competency bands, learning areas, retention periods and rule thresholds are **configuration**, not code. Display names are optional: any screen can show IDs only.
