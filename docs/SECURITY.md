# Security

Status: security review of a pre-pilot build on synthetic data. **No external penetration test has been done. No compliance claim is made.** Do not hold real children's data in this system.

## Controls and where they are tested
| Control | Implementation | Evidence (tests) |
|---|---|---|
| Passwords | Argon2id; min 12 chars with letters and numbers on change; forced change for admin-created accounts | AuthTest |
| MFA | TOTP (RFC 6238, own implementation verified against the RFC vectors) required for all staff roles and the platform admin; one-time codes (replay refused); secret stored encrypted | TotpTest, AuthTest |
| Sessions | Regenerated on login; idle timeout (30 min default); deactivated users signed out; `no-store` on signed-in pages | AuthTest |
| Rate limiting | login 5/min per account+IP, MFA 5/min, exports and uploads 10/min | AuthTest |
| CSRF | Laravel CSRF on all state-changing routes (419 verified over real HTTP) | e2e |
| XSS | Blade escaping everywhere; CSP `default-src 'self'`, no inline scripts (an e2e run found and fixed inline handlers) | e2e |
| SQL injection | Eloquent/query builder with bindings; search uses bound parameters | code review, SmokeTest |
| RBAC | Role gate middleware + `StudentAccess` object-level rules | AccessMatrixTest |
| Tenant isolation | Single global scope, fail closed, enumerated by test across every school table; cross-school ids give 404 | TenantIsolationTest |
| Guardian scoping | Verified links only; other child = 404; consent flags gate results/plans/notices | AccessMatrixTest |
| Access logging | Every learner-touching route writes a log row; denied attempts logged; DPO review | PrivacyTest (route completeness) |
| Break-glass | Reason (15+ chars), 60-minute grant, logged, unusual-flagged | AccessMatrixTest, e2e |
| Field encryption | Notes, case actions, import reports, TOTP secrets, documents (encrypted file on private disk) | PrivacyTest |
| Uploads | Magic-byte type check, 5 MB cap, images re-encoded, private disk, authorised serving, `nosniff`, attachment | PrivacyTest |
| CSV | 1 MB, 2000 rows, UTF-8, per-line report; formula-injection neutralised on export | ImportTest, MiscUnitTest |
| Output safety | Draft guard against ranking/punishment text | AiAssistTest, MiscUnitTest |
| Retention/deletion | Approved-only purge, legal hold, deletion workflow, export | RetentionAndRequestsTest |
| Go-live gate | Production boot refused until gate confirmed | AdminWorkflowsTest (real process) |
| Dependencies | `composer audit`: no advisories; `npm audit`: 0 vulnerabilities (as of the build run) | CI step |

## Checks run during this build
Pest (188 tests), Larastan level 5 (0 errors), Pint (clean), composer audit, npm audit, Playwright journeys (59 checks, zero console errors), real HTTP checks for CSRF/CSP headers. Results with counts: `docs/ACCEPTANCE-REPORT.md`.

## Known risks (not mitigated, or only partly)
1. No external penetration test (a go-live gate item).
2. No self-service password reset or email verification; accounts are created by an admin with a one-time password. No MFA recovery codes (a school admin can reset a user's MFA).
3. Guardian accounts do not use MFA (guardians see only their linked child and only what they consented to).
4. Learner names, marks and attendance are plaintext columns (needed for querying). Rely on database and disk encryption plus access control; encrypting names would break search.
5. Application-key encryption: losing or rotating `APP_KEY` without a re-encryption procedure makes encrypted fields unreadable. Key rotation is not implemented.
6. Access logs are append-only by convention (no delete route) but not tamper-evident (no hash chain). DB admins could alter them.
7. Break-glass relies on after-the-fact review by the DPO; there is no second approver.
8. No antivirus scan on uploads; PDFs are accepted by header check only.
9. Rate limits are per IP and account; behind a proxy set trusted proxies correctly.
10. TLS is not terminated by the app; staging must put it behind HTTPS and set `SESSION_SECURE_COOKIE=true`.
11. Error pages are Laravel defaults and the demo password is a documented synthetic value.
12. Timing differences on login for unknown accounts are reduced (a hash is computed) but not proven equal.
13. Browser automation covered Chromium only.

## Reporting
Staging only. Report issues to the founder; do not use real data when reproducing.
