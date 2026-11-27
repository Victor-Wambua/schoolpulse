# User guide (synthetic demonstration)

Every screen shows a banner: synthetic data, fictional school. Demo accounts (seeded): `mwangi@kilele.test` (class teacher, Grade 8 East), `otieno@kilele.test` (class teacher Grade 8 West, also teaches Maths in 8 East), `chebet@kilele.test`, `njoroge@kilele.test`, `head@kilele.test`, `deputy@kilele.test`, `counsellor@kilele.test`, `admin@kilele.test` (school admin/DPO), `auditor@kilele.test`, `guardian1@kilele.test` (two children), `guardian2@kilele.test`, `guardian3@kilele.test`, `platform@schoolpulse.test`; a second fictional school: `head@savanna.test`, `admin@savanna.test`, `teacher@savanna.test`. Password: the value of `DEMO_PASSWORD` in `.env`. Staff then enter a 6-digit code; for the demo run `php artisan schoolpulse:demo-code <email>`.

## Teacher
- **Today:** register status, marks waiting, suggestions count, your cases, drafts waiting, reminders.
- **Attendance:** choose class/date. Everyone starts present. Tap a name to cycle Present, Late, Absent; "Excused" marks an excused absence; "All present" resets. Submit register. Guardians are notified only where they agreed and notices contain no names. You can correct a register later (logged).
- **Marks:** create an assessment (class, subject, term, maximum, date), then type marks. Number pad opens on phones. Enter or the down arrow moves to the next learner; type `ABS` (absent) or `EXC` (excused). Over-maximum or malformed values show an error. Save draft keeps empty rows; Submit needs every row filled. Corrections after submission are allowed and logged.
- **To review:** suggestions from the school's rules with the data and threshold. Start a support case (goal, review date) or dismiss with a reason. Items are ordered by rule then admission number, not by "risk".
- **Learner page:** attendance strip and summary, subjects previous term vs this term with bands, results chart (with a table), suggestions, cases, notes, documents, AI assist. Opening a learner outside your classes shows "Access denied" and offers break-glass (reason required, 60 minutes, logged).
- **Notes:** "Log a note"; tick Restricted or choose Safeguarding to limit who can read it.
- **AI assist:** "Draft a summary" or "Draft a guardian message". Drafts list their sources, are marked for teacher review, and nothing is saved or sent until you accept. A guardian message becomes an unsent draft on Today; "Approve and send" is a separate step and is blocked if the guardian has not agreed to messages.
- **Cases:** change owner or review date, record actions, close with an outcome and a reason of at least 15 characters. Closed cases stay readable.

## Head or deputy
- **Dashboard:** attendance, assessments submitted, suggestions (not a ranking), open and overdue cases; tabs for school, classes (counts), subjects, cohorts (aggregates; groups under 5 are hidden).
- **Rules:** edit thresholds, Preview effect, Save new version (logged). Shipped thresholds are examples.
- **Reports:** class, subject, cohort, attendance, intervention (purpose required), student (from the learner page; purpose required). View, print, or CSV. The footer shows a checksum, scheme and rule versions.
- **Import:** CSV of learners with a line-by-line report (`docs/CSV-FORMATS.md`).
- **Setup:** competency bands (versioned), years/terms/classes/subjects, class and subject teachers, add a learner, verify guardian links.

## Counsellor / case manager
Sees all learners of the school, restricted notes, cases and the access log. Everything is logged.

## School admin / DPO
Access log (filter break-glass, unusual, denied; mark reviewed), data requests (stages; export JSON; deletion; legal hold), retention (periods, approval, purge preview/run), users and roles (one-time passwords, deactivate, reset two-step), setup. Cannot open learner records.

## Auditor
Read-only: access log and aggregate reports.

## Guardian
Home (attendance in words and counts), Progress (bands with a plain sentence and a trend word; never a rank or a rule flag), Support plan (only if shared and you agreed), Messages (to the school), Permissions (notices, SMS, results, plans; request a copy, deletion or the access log). Language toggle English/Kiswahili (the Kiswahili text is a draft needing native review). You see only your own linked children.

## Platform admin
Register a school and its first school admin. No access to any learner data.
