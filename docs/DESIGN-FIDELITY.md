# Design fidelity

How the built application compares with the approved Phase A design (`design/`). Method: the real application was driven by `e2e/run.mjs` and screenshotted (`docs/screenshots/`, light and dark, desktop 1280x800 and phone 390x844). The design's own prototype captures are in `design/screenshots/`. Two screens (mobile attendance, desktop To review) were compared side by side in detail; the rest were compared at the level of layout, components, tokens and content by looking at the screenshots listed. This is a self-review, not a design-team sign-off, and not a pixel diff.

## Reused from the design
Tokens (`design/design-tokens.css`, copied into `resources/css/app.css` with the prototype's component styles), "Exercise Book" identity (paper background, Georgia headings, margin-red rule beside page titles, highlighter amber banner), 48 px tap targets, bottom tab bar on phones and sidebar on desktop (breakpoint 820 px), status chips with icon-plus-word for attendance, dialogs as bottom sheets on phones, `prefers-color-scheme` dark mode, wording ("May need support", no "at risk"), screen content from `screen-specifications.md`.

## Screen by screen
| Design screen | Built route | Real screenshot | Fidelity |
|---|---|---|---|
| Sign-in | `/login`, `/mfa` | `light-mobile-login` | Matches the intent; real TOTP step replaces the simulated role selector. |
| Teacher Today | `/today` | `light-mobile-today`, `dark-desktop-today` | Matches: cards for attendance, marks, suggestions, cases, drafts. Notification bell and "UI states" omitted; reminders appear as a callout. |
| Attendance | `/attendance` | `light-mobile-attendance`, `light-desktop-attendance` | Matches: default present, tap cycles, sticky submit, timer, aria-live counts. Differences: counts are text not chips; an extra "Excused" button per row (design had it in a menu); no "saved on device" offline note (offline not built). |
| Marks | `/marks`, `/marks/{id}` | `light-mobile-marks`, `light-mobile-marks-list` | Matches: numeric grid, ABS, per-row error, summary, Enter/arrows. Added EXC and a creation form. |
| To review | `/review` | `light-desktop-review`, `light-mobile-review` | Closest match (side-by-side checked): rule box with data points and threshold, same actions, ordering note. Adds rule version and computed-at. |
| Learner | `/students/{id}` | `light-desktop-student-planted`, `light-mobile-student` | Matches the structure: strip with legend, subject table with bands, flags, cases, notes with lock and break-glass, AI panel. Trend chart is a subject-selectable SVG with a table. "Log note" is on the learner page only (design had a global action). |
| Denied / break-glass | `/students/{id}` (403) | `light-mobile-denied` | Matches; name and number are not shown. |
| Cases and case | `/cases`, `/cases/{id}` | `light-desktop-cases`, `light-desktop-case`, `light-mobile-cases` | Matches: timeline, owner, review date, close with outcome and reason. Restricted-notes lock lives on the learner page. |
| Head dashboard | `/dashboard` | `light-desktop-dashboard` | Matches the four KPIs and tabs; weekly attendance SVG line plus table and subject bars. No loading skeleton. |
| Reports | `/reports`, `/reports/run` | `light-desktop-reports` | Matches six report types, print, CSV, purpose for learner-level. Adds the reproducibility stamp. |
| Import | `/import` | not captured as a separate image | Differs: fixed header names instead of the 3-step column mapping; line-by-line report kept. |
| Rules | `/rules` | `light-desktop-rules` | Matches parameters, examples caveat and "what these rules never do". Live "would suggest N" became a Preview button; version history added. |
| Setup | `/setup` | `light-desktop-setup` | Matches bands, classes, subjects, terms; adds teacher assignment, learner add, guardian verification. |
| Guardian Home, Progress, Support plan, Messages, Permissions | `/family/*` | `light-mobile-home`, `light-mobile-home-sw`, `light-mobile-progress`, `light-mobile-permissions` | Matches: plain words, bands with sentences, language toggle with draft warning, consent toggles; requests for copy, deletion and access log added. |
| Access log | `/privacy/log` | `light-desktop-privacy` | Matches: filters, break-glass highlight, mark reviewed. |
| Data requests, Retention, Users | `/requests`, `/retention`, `/users` | `light-desktop-retention` | Matches stages, placeholder periods with approval, role list; adds one-time passwords and MFA reset. |
| Settings | `/settings` | not captured | Theme buttons and hide-names toggle. |
| UI states | not built | n/a | Prototype-only reference page; real empty, error and success states appear in context. |

## Honest gaps
Hi-fi comps were captured from the prototype, so "matching the design" means matching the prototype. Dark mode was captured for Today, Attendance, To review, Learner and Cases only. Zoom/reflow at 200% and screen-reader behaviour were not tested in the built UI. Error pages (403/404/419/429/500) outside the denied-learner page are Laravel defaults and were not designed.
