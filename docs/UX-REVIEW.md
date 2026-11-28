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

## Round 2

Method: same synthetic seed data, all seven roles (teacher, head, counsellor, school admin, auditor, guardian, platform admin), 375 px and 1280 px, light and dark, headless Chromium through Playwright. axe-core (dev dependency of `tools/`, used only by e2e) with tags wcag2a/aa, wcag21a/aa, wcag22aa and best-practice, crawling links from each role's home (about 40 pages per role and mode).

| Area | Before | After |
|---|---|---|
| axe violations, all impacts | 314 page renders with a violation | 0 |
| axe serious/critical | 26 renders (36 nodes): `aria-required-children` on case tabs, `aria-prohibited-attr` on the pager, `target-size` on rule disclosures, `scrollable-region-focusable` on wide tables | 0 |
| Also fixed (moderate/minor) | landmark `region` (demo banner), heading order (h3 under h1), empty table headers | 0 |
| Text contrast (programmatic, 7,694 text elements, light and dark, both sizes) | not measured | 0 below WCAG 2.2 AA (token pairs were already checked in `design/`) |
| Page weight, 7 heaviest screens at 375 px | not measured | 33-51 KB, 3-4 requests, CLS 0.000, 181-401 DOM nodes; nothing to trim |

Done (the "Not fixed" items from round 1 and the Applies-to-all list):
- Attendance counts now sit in a sticky bar (with the timer) while the roster scrolls.
- Review flag cards: rule, data points, threshold and version live in a disclosure panel that starts collapsed on phones (open on desktop and without JavaScript); the "How this list works" note collapses the same way. Nothing was removed.
- Teachers no longer get a "See all rules" link that returned 403.
- Keyboard: select filters no longer reload the page on every key press (WCAG 3.2.2; Enter or leaving the field applies a keyboard choice, a mouse choice applies at once). New e2e walkthrough (Tab, Enter, Escape only): skip link, visible focus on every stop, attendance toggle, filter, modal dialog focus containment and focus restore.
- Print: sidebar, header, buttons and sticky bars hidden; the synthetic-data notice is kept on paper; collapsed panels open for print; tables, chips and callouts render in black on white. Checked with `emulateMedia print` on the report, dashboard and rules pages (e2e checks).
- Slow-network and error states: submit buttons lock after one press with a "taking longer than usual" note after 8 s, an offline banner pauses submits, and 403/404/419/429/500/503 pages are plain-language and keep the notice. Emulated slow 3G (400 kbps, 400 ms): attendance loads in about 1.4 s (emulated only).
- Admin, auditor, platform and counsellor screens reviewed at both sizes; unstyled typeless inputs (Add staff, Setup, Platform) now match the rest.
- Kiswahili (guardian): header, navigation, skip link, permissions page, request list and message labels were English inside a Kiswahili page; now translated as a DRAFT. Not verified by a native speaker; native review is still required. No overflow at 375 px.
- Prototype (`design/prototype/`): sticky attendance counts and collapsible flag details added; still labelled "Simulated".

Still open and why:
- Real screen readers (VoiceOver, NVDA), real low-end devices and real throttled networks cannot be tested here.
- Kiswahili: grade band descriptions, server flash messages and the CSV/report text remain English; native review pending.
- Dark-mode contrast of charts was measured only through text elements, not chart marks.
