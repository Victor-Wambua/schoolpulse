# Accessibility (target WCAG 2.2 AA; not an audit or certification)

## Computed results (executed, `tools/contrast.mjs`)
- **52 token pairs** (26 light, 26 dark: text, soft status chips, brand, focus ring, 3:1 UI borders and chart series) — **0 failures**. Tightest margins: light ok on ok-soft 5.48:1; dark bad on bad-soft 6.98:1.
- **DOM sampling:** every rendered visible text element across 20 screens × light/dark × desktop/mobile (**3,618 samples**) compared with its effective background at 4.5:1 (3:1 for large text) — **0 below threshold**. Results in `screenshots/contrast-results.json`.
- Not tested: contrast of text over images (none used), disabled controls (exempt), screenshot-only states, real device rendering.

## Design provisions
- Colour is never the only signal: attendance uses icon + word (✓ Present, ◷ Late, ✕ Absent); the attendance strip also differs by fill/border style and has a text legend; charts use dash patterns plus table alternatives.
- Targets: 48 px on frequent controls (WCAG 2.2 target size 24 px minimum).
- Focus: visible 3 px ring (ink in light, amber in dark), never removed; skip link; logical order; dialogs use `<dialog>` (focus trapped, Escape closes).
- Forms: visible labels, inline errors tied to fields with `aria-invalid`, error summary on grids/import; numeric keyboards via `inputmode`.
- Live regions: attendance changes announced (`aria-live`), toasts `role=status`, blocking errors `role=alert`.
- Language: `lang="en"`, Kiswahili toggle content tagged; Swahili copy flagged as draft.
- Motion: only skeleton shimmer; `prefers-reduced-motion` respected. Zoom: reflows at 200%.
- Plain language for guardians; no jargon ("band", not "scale score"), no rankings.

## Known gaps (to test with people and assistive tech in Phase B)
Screen-reader pass (VoiceOver/TalkBack) not done; marks-grid keyboard model (Enter/arrows) needs AT testing; focus return after dialog close relies on browser defaults; Swahili text unreviewed; low-literacy and low-vision guardian testing not done.
