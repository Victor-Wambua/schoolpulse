# CSV formats

There is **no NEMIS/KEMIS integration**. CSV is the only way to bring data in or take reports out. Compatibility with any particular school system is not claimed; map your export to these headers.

## Import: learners (`/import`)
UTF-8 (BOM allowed), comma separated, header row required, at most 1 MB and 2000 rows.

| Column | Required | Rule |
|---|---|---|
| admission_no | yes | 1-30 chars: letters, digits, `-` `/`. Duplicates in the file are rejected; numbers already in the school are skipped. |
| first_name, last_name | yes | up to 100 chars, no control characters or `<` `>`. |
| class | yes | Must match an existing class name for the current year (case-insensitive), e.g. `Grade 8 East`. |
| upi | no | Free text reference; not validated or synced. |
| guardian_name, guardian_email, guardian_relationship | no | Email must be valid and needs a name. Creates (or reuses) a guardian account in the same school with an unusable random password and an UNVERIFIED link. An email that belongs to another school or a non-guardian account is skipped. |

The check step produces a line-by-line report (accepted / rejected / skipped with the reason). Nothing is saved until you confirm. After confirmation the stored copy of learner details is dropped from the report. A synthetic sample is available at `/import/sample.csv`.

## Export: reports (`/reports`)
Each CSV begins with comment lines (`# SchoolPulse report`, `# Generated at`, `# Checksum (sha256 of data and parameters)`, `# Grading scheme`, `# Rule versions`, `# Data origin`), then a header row and data. Cells that start with `= + - @` (and are not plain numbers) are prefixed with `'` to neutralise spreadsheet formulas. Learner-level exports need a stated purpose and are access-logged.

## Marks import
Not built. Marks are entered in the grid. A marks CSV importer is a candidate for the pilot once the school's export format is known.
