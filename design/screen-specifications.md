# Screen specifications

Format: purpose · content · actions · rules/validation · states. Prototype route in brackets.

## Teacher
**Today** [#/today] — greeting; cards: Take attendance (status chip: not taken / submitted in N s), Enter marks, learners who may need support (count), my cases (open, due). Drafts waiting (guardian messages never sent without Approve). Log a note button.
**Attendance** [#/attendance] — roll for the class; default Present; tap cycles Present→Late→Absent; live counts; timer; All present; Submit register (disabled after). Offline note. After submit: summary callout. Target <30 s.
**Marks** [#/marks] — assessment header (name, max); grid with numeric input; accepts number ≤ max (one decimal) or ABS; per-row error; summary (entered, mean %, ABS, empty); Save draft; Submit blocked while any row empty or invalid. Enter/↓ next, ↑ previous.
**To review** [#/review] — rule filter; flag cards; empty state; ordering stated (by rule then roll number). Dismiss dialog: reason required, "Other" needs ≥5 chars; undo. Start case dialog: title, goal ≥10 chars, review date.
**Learner** [#/student/:id] — identifiers minimal; log note; start case; attendance strip + legend; maths trend chart; subjects table (Term 1 vs Term 2, band); flags with why; cases; restricted notes (break-glass); AI panel. Access check: other class → "Access denied" + logged + break-glass request.
**Cases / Case** [#/cases, #/case/:id] — open/closed tabs; due badge; case: goal, owner select, review date, timeline, restricted notes lock, record action, **Close case** (outcome + reason ≥15 chars). Closed shows outcome + reason.
**Log note** (dialog) — learner, type radio chips, text ≥5, restricted checkbox.

## Head / deputy
**Dashboard** [#/dashboard] — loading skeleton, 4 KPIs (attendance, assessments, suggestions "not a ranking", open cases), tabs School (weekly attendance line + subject bars), Classes (table, counts only), Subjects (selector; Term 2 vs Term 1 by class), Cohorts (Grades 7–9).
**To review** — same as teacher across all classes, class chip shown.
**Reports** [#/reports] — six report types, preview 8 rows, CSV download, print; learner-level needs purpose; export logged.
**Import** [#/import] — choose CSV (≤1 MB) or sample; 3 steps; map 6 fields; validation by line (duplicates skipped, empty mark noted, mark>max rejected); import disabled until mapped; simulated.
**Rules** [#/rules] — five rules with numeric parameters; validation; live "would suggest N reviews"; change logged; caveat that thresholds are examples; "what these rules never do".
**Setup** [#/setup] — competency bands (editable cut-offs), classes, learning areas, year/terms.

## Guardian
**Home / Progress / Support plan** — language toggle; counts and words; band + plain sentence; plan only if consented. **Messages** — message form (≥5 chars) and thread. **Permissions** — four toggles with undo, copy/deletion requests.

## Admin / DPO
**Access log** [#/privacy] — table, filter (all/break-glass/unusual), mark reviewed. **Data requests** [#/requests] — stage pills; hold warning; advance. **Retention** [#/retention] — editable placeholder years; preview. **Users** [#/users] — role, scope, MFA.

## Shared
**Sign-in** [#/login] — email/password validation; privileged roles need 6-digit code. **Settings** [#/settings] — theme, hide names. **UI states** [#/states]. **Notifications** dialog — no names.

## States covered
Empty (review queue, cases), loading (dashboard skeleton), error (register save, import validation, form errors), success (toasts, banners), offline (note), access denied, no-consent block.
