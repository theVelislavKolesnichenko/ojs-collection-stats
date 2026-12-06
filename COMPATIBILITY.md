# Compatibility checks

Checked on 6 December 2026.

| Environment | Coverage |
| --- | --- |
| OJS 3.4.0-4, Default Theme | Previous live Bulgarian/English checks, plus standalone regression tests for this release |
| OJS 3.5.0.6, Default Theme, PHP 8.3.37, PostgreSQL 17.10 | Fresh isolated installation; actual database queries and 10 HTTP pages in Bulgarian and English |
| PHP 8.2 | Standalone regression tests for both OJS data-model versions |

The 3.5 check used the official `pkpofficial/ojs:3_5_0-6` image. OJS reported version `3.5.0.6` after installation. The tested upstream source is tag `3_5_0-6` (`0f2de4ff3f399a65dbe5c24c035529c0ff9bc976`), with pkp-lib commit `c4c0aa8c5293254ad253544aea230b1b607d5249`.

## Test data and results

The test installation contains only synthetic data. Three published articles have view/download totals of 5/3, 3/2, and 7/4.

| Page | Expected article views | Expected article downloads |
| --- | ---: | ---: |
| Issue 3 (first two articles) | 8 | 5 |
| Issue 2 (third article) | 7 | 4 |
| Science category (first and third articles) | 12 | 7 |
| Empty category | 0 | 0 |

Both issue pages, both categories, and the archive returned HTTP 200 in English and Bulgarian. All counters matched the expected totals. The test also verified issue links, locale-specific URLs, resolved translations, asset registration, and the Default Theme elements used for positioning. An older publication version assigned to another issue and a second journal's metrics did not affect the totals.

There were 74 HTTP/HTML assertions across the two plugins, in addition to the standalone tests. This was an integration check with the real OJS database, services, hooks, and templates; it did not exercise a browser or every available theme. OJS's usage-log collection itself was not under test: the fixture supplies already-processed metrics.

The shared fixture and HTTP checks are in [Collection Stats integration tests](https://github.com/theVelislavKolesnichenko/ojs-collection-stats/tree/main/tests/integration).

## Scope

The supported target is the Default Theme on the exact releases above. Other 3.4/3.5 patch releases, custom themes, and different database engines need their own checks. The plugins do not alter the OJS database schema.
