# Known limitations

SchoolPulse is a pre-pilot build on synthetic data. **It is not production ready.**

## Product gaps
- No promotion/year-rollover, class transfer or withdrawal workflow (learners can be added, imported and marked "left" only through data; there is no UI for leaving).
- No marks CSV import; no timetable, fees, report-card publishing or PDF generation (print stylesheet and CSV only).
- Behaviour data (the "B" of attendance-behaviour-coursework) is not built; the design deferred it.
- Offline capture: the design showed a "saved on device" pattern. The app needs a connection; there is no service worker or local queue.
- No competency/learning-area mapping to a national curriculum. Bands are a configurable scale on percentage; the shipped scheme is an example and no official grading table is included.
- Rules look at percentages and register days only. Thresholds are examples, not validated for any country. No predictive model exists by design.
- Subject teachers see marks for their subject only; there is no per-subject attendance (registers are daily, per class).
- SMS is an interface with no provider; email is a sandbox (message log). Guardians are not notified outside the portal.
- Messaging is portal-only and simple (no threads, attachments or read receipts).
- Kiswahili text is a draft that has not been reviewed by a native speaker.
- The optional LLM adapter has no implementation and has never been exercised against a real model.
- No self-service password reset, email verification, MFA recovery codes, or QR code for TOTP (setup key and otpauth link are shown).
- No in-app notification bell UI beyond reminders on Today; no "UI states" gallery (the design's prototype-only screen).
- The design's import column-mapping step is replaced by fixed header names.
- Dashboard has no loading skeleton (server-rendered).

## Technical and quality caveats
- Code coverage is not reported: no coverage driver is installed, and installing system extensions was out of bounds.
- Browser journeys ran in Chromium only. No screen-reader (VoiceOver/TalkBack), low-vision, or low-literacy testing. Contrast was verified for the design tokens in Phase A; the built UI was not re-audited with an automated accessibility tool.
- Dockerfile and compose file are untested (no Docker on the build machine). Postgres has not been run; migrations avoid driver-specific SQL but this is unverified.
- Performance was not load-tested. The seeded school has about 90 learners and 8,700 attendance rows.
- Encryption covers sensitive notes, case actions, import reports, documents and TOTP secrets, not learner names/marks/attendance (see `docs/SECURITY.md`).
- Access logs are not tamper-evident. Key rotation and re-encryption are not implemented.
- Report checksums prove reproducibility of the output from stored data; they are not a legal audit seal.
- Break-glass has one-person self-service with after-the-fact review.
- The rules recompute whole classes after each submission (fine for this size; large schools may need batching).

## External dependencies still outstanding
Legal review and counsel answers (`docs/PRIVACY.md`); official KNEC/KICD documents for bands; the OECD note read directly; ODPC guidance read directly; DPO appointment and consent process; SMS provider and costs; a school willing to pilot; hosting decision; independent penetration test; native Kiswahili review.
