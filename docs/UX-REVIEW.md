# UX review

Method: the app was run locally on synthetic seed data and screenshotted as teacher, head teacher, guardian and school admin at 1280x800 and 375x812, light and dark (headless Chromium via the existing Playwright tooling). Reviewed against the product design system, task speed on a phone, explainable support flags, guardian plain language, child PII on screen, and report readability. No console errors and no horizontal page scroll were seen on any captured screen.

Reviewed: Today, Attendance, Marks (list and grid), To review (flags), Students, Cases, Reports, Inbox, Dashboard, Rules, Setup, guardian Home/Progress/Plan/Messages/Permissions, admin access log/requests/retention/users.

| Severity | Screen | Problem | Fix | Status |
|---|---|---|---|---|
| Medium | All staff screens, phone | The role/school chips and Settings/Sign out stacked into a tall, uneven block (about 110 px) before the page title | Compact wrapping header, smaller chips, 44 px buttons | Fixed |
| Medium | Attendance, phone | Class and date selectors stacked and pushed the register below the fold | Side-by-side selectors in a tighter card | Fixed |
| Medium | Marks list, phone | Each assessment used 5 stacked label rows (about 160 px), making the list very long | Compact card: name, meta line, full-width action | Fixed |
| Low | Review, Student | Flags are already shown as a rule, data points, threshold and version, worded "May need support", with prompts not conclusions; no change needed. Guardian views omit flags (covered by tests) | None | Confirmed OK |
| Low | Attendance, phone | Running present/late/absent counts scroll away with the list | Not changed (sticky bar already holds submit) | Open |
| Low | Review, phone | Long rule cards; a grouped-by-learner view would be shorter | Not changed (behaviour change) | Open |

Child PII: learner labels are first name plus initial and admission number; no photos or other details were seen on any screen.

Not reviewed: Kiswahili copy (needs native review), real screen readers, slow-network states, the print stylesheet visually beyond existing tests. The design prototype in `design/prototype/` was not changed; the changes are mobile CSS spacing only, so drift is negligible.

Screenshots: `docs/screenshots/ux-review/` (attendance and marks, before and after).
