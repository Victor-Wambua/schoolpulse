# Design review vs requirements

| Spec requirement (08) | Design coverage | Status |
|---|---|---|
| A School management (registration, years, terms, classes, subjects, teachers, students, guardians, roles) | Wireframes: registration stepper; prototype Setup + Users & roles | Partial: registration/guardian linking are wireframe-only |
| B Academic performance, generic competency model | Marks grid, learner trends, configurable bands, term comparison | Covered; curriculum mapping deliberately open |
| C Attendance daily/late/absence, summaries, guardian notifications | Roll, dashboard trends, consent-gated notifications (simulated) | Covered |
| D Transparent progress rules | Five rules, live flags, rule/data/threshold shown, editable, dismiss with reason | Covered |
| E Interventions (assign, review dates, actions, outcome, closure reason) | Case list/detail/close, timeline | Covered |
| F Reporting + export | Dashboard 4 lenses, 6 CSV reports | Covered (PDF/print basic) |
| G Guardian communication respecting permissions | Guardian app, permissions, blocked message without consent | Covered |
| H AI assistance explainable/reviewable, never punishes/ranks | Draft panel with sources, never auto-sent, deterministic | Covered; LLM adapter not designed in detail |
| I Safeguarding/privacy (RBAC, access logging, break-glass, retention, export/deletion) | Access log, break-glass, retention, requests, denied access | Covered at UI level |

## What went well
Distinct identity; teacher flows measured; rules are real code over data so the explanation is genuine; guardian view cannot leak flags; mobile designed separately.

## Honest gaps
1. **OECD claims unverified** (403): the spec's resource/staff-shortage, bullying and attendance statements are unconfirmed.
2. **Curriculum**: no verified official grading table; bands are placeholders; KICD page 404; KNEC boundaries from press overlap.
3. **ODPC guidance and statute text not read**; Children Act, safeguarding and retention law not fetched — confirm with counsel. No compliance claim.
4. **NEMIS/KEMIS**: no public integration found; only CSV.
5. Thresholds are illustrative; early-warning research is US-based and summarised from search results, not read in full.
6. Hi-fi gallery is captured from the working prototype, not separate Figma-style comps.
7. Wireframe annotations are listed under frames, not pinned on them.
8. No user testing with real teachers/guardians; Swahili unreviewed; no screen-reader testing; offline behaviour is only a labelled pattern.
9. Behaviour data (the "B" in ABC) not designed; phase 2.
10. Competitor claims unverified; Eduweb not found.

## Open questions (non-blocking)
- Which assessment scheme and bands should the pilot school use?
- Who is the data controller in a pilot (school vs SchoolPulse as processor) and what DPIA/registration is needed? (counsel)
- Should guardians be able to message teachers directly, or via school office only?
- SMS provider and cost model for attendance alerts.
