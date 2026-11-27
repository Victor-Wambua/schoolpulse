# SchoolPulse — status
Phase A (design): complete (see `design/design-review.md` for gaps). Phase B (build): not started.
Run prototype: `cd tools && npm install && node serve.mjs ../design 4440` → http://localhost:4440/prototype/
Verify: `node tools/clickthrough.mjs` (118 checks), `node tools/contrast.mjs`. Requires Playwright's cached Chromium.
Data: synthetic only. Open items: OECD note unread (403), curriculum bands unverified, ODPC/Children Act text unread — confirm with counsel.
