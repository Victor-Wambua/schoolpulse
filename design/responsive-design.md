# Responsive design

Mobile-first for teachers and guardians; desktop-first for head, admin and DPO. Breakpoint at 820 px: sidebar ⇄ bottom tab bar.

| Aspect | Phone (≤820) | Desktop |
|---|---|---|
| Navigation | Bottom tab bar (5 items, 56 px) | Left sidebar, 232 px |
| Banner | Short "Simulated prototype · Synthetic data" | Full text |
| Header chrome | Role chip, bell, settings only | + school chip |
| Primary actions | Sticky bar above tab bar | Sticky bar inside card |
| Dialogs | Bottom sheets, full width | Centred modal ≤560 px |
| Tables | Stacked label/value rows (`stack-m`) or contained horizontal scroll | Full tables |
| Grids | Single column; KPI tiles 2-up | 2–4 columns |
| Marks | Numeric keypad (`inputmode=numeric`), 44 px rows | same grid, wider |
| Attendance | 96–112 px × 48 px status button | same |

Rules: no horizontal page scroll (verified by script on key mobile screens); content wider than the viewport scrolls inside its own container; safe-area padding for the tab bar; charts scale with viewBox and have table alternatives; text reflows at 200% zoom. Tablet uses the desktop layout from 821 px.
