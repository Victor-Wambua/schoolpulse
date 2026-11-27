# User journeys

Personas are fictional. Timings are design targets, measured only where stated.

## J1 Teacher takes attendance (target <30 s)
Ms Mwangi (class teacher, Grade 8 East) opens Today on her phone → Take attendance → everyone is pre-set to Present → taps only the late/absent learners (one tap cycles Present → Late → Absent) → Submit register.
- Feedback: running timer, live counts (present/late/absent), "saved on device, syncs when online".
- After submit: summary + "guardians notified only where they agreed".
- Failure: offline → entries kept on device; error banner offers retry.
- Prototype check: a scripted 3-tap register submits in well under 30 s (see prototype.md).

## J2 Teacher enters marks
Marks → assessment (Maths CAT 3 /40) → number-pad grid, one learner per row → type, Enter moves down → `ABS` for absent → inline error if over maximum → empty rows block submit with a clear message → Submit → flags recalculated.
Edge: draft autosave; out-of-range and non-numeric rejected per row.

## J3 Teacher works the "may need support" list
Today → To review → each card shows learner (name or ID), rule, data points, threshold → choose **Start support case** or **Dismiss with reason** (reason required; "Other" needs detail; undo toast) → dismissal is logged. Empty state when nothing matches. Wording is always "may need support".

## J4 Teacher opens a learner
Learner page (minimal identifiers, attendance strip, subject trend, flags with why, cases, restricted-notes lock, AI panel). The view itself is logged. A learner in another class shows "Access denied" and logs the attempt; break-glass can be requested with a recorded reason.

## J5 Teacher logs an intervention note (<20 s)
+ Log a note → learner → type chip → text → optional "restricted" → Save. Restricted notes are only visible to author and DSL; opening them later requires break-glass.

## J6 AI-assisted draft (never auto-sent)
Learner page → AI assist → "Draft a summary": deterministic template of recorded facts with **source chips** (register, results, rule IDs) → teacher edits → Save as own note, or Prepare guardian message. The guardian message goes to Today as an unsent draft; **Approve & send** is a separate explicit action. If the guardian has not consented to messages, the draft is blocked with an explanation.

## J7 Case lifecycle
Start case (title, goal, first review date, owner = creator) → record actions on a timeline → owner and review date editable → review due highlighted → Close case needs an **outcome** and a **closure reason** (min length) → closed cases remain readable.

## J8 Head teacher reviews the school
Dashboard (KPIs, attendance by week, subject averages Term 2 vs Term 1) → tabs: School / Classes (counts only) / Subjects / Cohorts → To review (all classes) → Rules (change a threshold, see how many reviews it would create, change logged) → Reports (six types, student-level export needs a purpose) → Import (CSV, match columns, errors by line).

## J9 Guardian
Opens the app (phone) → English/Kiswahili toggle → attendance this term in words and counts → recent results as a band + plain sentence (not ranked against others) → agreed support plan (only if the guardian agreed to share) → message the class teacher → Permissions (SMS/email/results/support plan) → request a copy or deletion of the child's data. Guardians never see rule flags.

## J10 DPO / school admin handles privacy
Access log (filter break-glass / unusual access) → mark reviewed → Data requests (Received → Identity checked → Prepared → Completed; deletion warns about retention holds such as an open case) → Retention (placeholder periods, preview what is due, nothing auto-deleted) → Users & roles (MFA status, scope).

## J11 First run (admin)
Sign in (MFA for privileged roles) → school details → years/terms → classes → staff → optional CSV import → invite teachers.
