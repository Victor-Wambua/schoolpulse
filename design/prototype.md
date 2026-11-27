# Prototype

Self-contained vanilla HTML/CSS/JS in `prototype/` (no CDN, no network, no build). Everything is **"Simulated — design prototype"** with **"Synthetic demonstration data"** visible in the top banner. State lives in memory (refresh resets).

## Open it
```
cd schoolpulse/tools && node serve.mjs ../design 4440     # then open http://localhost:4440/prototype/
```
(or open `design/prototype/index.html` directly.) Gallery: `http://localhost:4440/hifi/`; wireframes: `/wireframes/`.
Use the **View as** selector (top bar) to switch Teacher / Head / Guardian / Admin. Phone view: use browser device mode (≤820 px).

## Try these (each simulated)
1. Teacher → Attendance: tap two names, Submit (timer).
2. Marks: type 55 (error), fix, ABS, empty rows block submit, Submit.
3. To review: open a card, read the rule box; Dismiss without a reason (error); dismiss; Undo.
4. Learner S-0404: AI assist → Draft a summary (sources) → Prepare guardian message → Today shows unsent draft → Approve & send. Learner S-0408 has no guardian consent: message blocked.
5. Open S-0450 as teacher: access denied (logged). Break-glass needs a reason.
6. Cases: C-014 → Close case (needs outcome + reason).
7. Head → Dashboard tabs; Rules (change a number, count updates); Import (sample CSV, map columns, errors by line); Reports → Download CSV.
8. Guardian → language toggle, Permissions, Messages. Admin → Access log filter, Data requests, Retention.

## Fixtures
Fictional Kilele Junior School; 4 classes, 92 learners with invented first names + initial and pseudonymous IDs (S-0401…); generated deterministically; five story learners in Grade 8 East. Flags are **computed live** from the data by the same rules shown to users. Rule thresholds are examples. No photos. Guardian contacts are not shown.

## Verification (executed)
`tools/clickthrough.mjs` (Playwright + cached Chromium, desktop 1440×900 and phone 390×844 with touch): **118/118 checks passed, 0 console/page errors** (results in `screenshots/clickthrough-results.json`). Includes login validation + MFA, dashboard lenses, rule edit recalculation, import validation, CSV download, dismiss/undo, attendance (<30 s), marks validation + keyboard, AI draft sources + unsent outbox + consent block, unauthorised access denial + logging, break-glass validation, case closure rules, guardian EN/SW, permission change logged, theme, and mobile no-horizontal-overflow on six screens. `tools/contrast.mjs`: see accessibility.md. Screenshots (76 PNGs, light/dark × desktop/mobile) were viewed; fixes made from them: mobile overflow caused by grid min-content, sticky action bar hidden under tab bar, uneven synthetic data, missing icon sizing, banner height on phones.

## Not simulated honestly
No persistence, no real SMS/email/LLM, no real auth or MFA (code 123456), no NEMIS/KEMIS, no offline sync (only labelled), Swahili unreviewed.
