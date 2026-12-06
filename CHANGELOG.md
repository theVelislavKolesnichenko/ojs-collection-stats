# Changelog

## 1.1.0.0 — 2026-12-06

- Fix issue and archive totals on OJS 3.5, where the issue assignment is stored in `publications.issue_id`.
- Keep the OJS 3.4 lookup through `publication_settings` when the new column is absent.
- Add regression tests for both schemas and a shared real-OJS integration fixture.
- Verify both languages, known totals, old publication versions, and journal isolation on OJS 3.5.0.6.

## 1.0.0.1 — 2026-12-06

- Includes Bulgarian and English translations.
- Tested on OJS 3.4.0-4 with the Default Theme; OJS 3.5 is not verified.
- Clarifies code comments and installation documentation, includes the full GPL license, and adds a reproducible package build.
- Runtime behavior is unchanged from the previously deployed 1.0.0.0 version.

Install `collectionStats-1.0.0.1.tar.gz`. The automatic GitHub source archives are not OJS installation packages. `SHA256SUMS.txt` contains the installation archive checksum.
