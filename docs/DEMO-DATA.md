# Demo data (SYNTHETIC)

`php artisan migrate:fresh --seed` creates two fictional schools. The seeder refuses to run in production mode. Every learner is invented: a first name from a list plus a last-name initial, an admission number, no photo, no other personal detail. The UI says "Synthetic demonstration data" on every page and learner records carry `data_origin = synthetic test data`.

**Kilele Junior School** (4 classes, 92 learners; Grade 8 East 24, Grade 8 West 22, Grade 7 East 24, Grade 9 East 22). Term 1 (finished) and Term 2 (in progress) are anchored to the date the seeder runs, with weekday registers for both terms (about 8,700 attendance rows), 6 learning areas, Term 1 with 12 assessments per class and Term 2 with 15 per class (about 2,500 marks). Random attendance has about 1.2% unexcused absence, 1.8% excused, 4% late; marks vary with a per-learner ability plus subject offsets and noise.

Planted patterns in Grade 8 East (admission numbers) so each rule has something to show:
| Learner | Pattern | Rules triggered |
|---|---|---|
| S-0404 | 4 unexcused absences in the last 10 register days | R1 |
| S-0408 | Maths 70% in Term 1 then 64, 51, 38, 30 | R3 (and the drop is explained with data) |
| S-0412 | Absent with no mark in 5 Term 2 assessments | R4 |
| S-0416 | Absent every fifth school day in Term 2 | R2 |
| S-0420 | Science 62% in Term 1 then 58, 31, 28 | R3 and R5 |
| S-0430 (Grade 8 West) | All Term 2 results lowered by about 17 points | R6 (and incidental R3/R5) |
Other flags arise naturally from the random data (for example a low-attendance learner in another class). Counts change with the date because the calendar is anchored to "today".

Also seeded: an overdue case (S-0416, owner Ms Mwangi), a counsellor case on S-0404 shared with the guardian, a closed improved case in Grade 8 West, a restricted safeguarding note (synthetic text), a data request, a denied access-log row, guardians with different consents, and staff of every role (see `docs/USER-GUIDE.md`). TOTP secrets for demo users are derived deterministically; `php artisan schoolpulse:demo-code <email>` prints the current code.

**Savanna Ridge Demo School** (1 class, 6 learners) exists to demonstrate and test that schools cannot see each other.
