# Go-live gate

`APP_MODE=production` makes the application refuse to start (any web request or artisan command) unless **all five** items are explicitly set to true in the environment. Staging and demo modes are not gated, which is why they must only hold synthetic data. Verified by a real-process test (`AdminWorkflowsTest`).

| Env variable | Item | What "true" must mean (checklist for the school/founder) |
|---|---|---|
| `GOLIVE_LEGAL_REVIEW` | Legal review | Counsel has reviewed the Data Protection Act 2019 position, children's-data guidance, education/child-protection duties, data-sharing terms and the privacy notice. |
| `GOLIVE_GUARDIAN_CONSENT_PROCESS` | Guardian consent process | A written, approved process exists for obtaining and recording guardian consent and identity verification; the school will verify every guardian link. |
| `GOLIVE_DPO_APPOINTED` | DPO appointed | A named data protection officer/contact exists and will review break-glass and unusual-access entries. |
| `GOLIVE_RETENTION_APPROVED` | Retention policy approved | The school has approved periods in the Retention screen (placeholders are not approved by default). |
| `GOLIVE_PENTEST` | Penetration test | An independent test has been completed and critical findings fixed. |

Additional recommended items before real data (not enforced by code): hosting region decided; backups and restore tested; TLS in place; MFA enrolled for every staff account; Kiswahili copy reviewed by a native speaker; assessment scheme mapped from official KNEC/KICD documents; thresholds set by the school; incident response contact list; staff training.

Setting the flags without doing the work defeats the gate. They are a prompt for accountability, not evidence.
