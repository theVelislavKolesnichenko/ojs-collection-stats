Collection Stats 1.1.0.0
License: GPL-3.0-or-later. See LICENSE.txt and NOTICE.txt.

Show article view and download totals on OJS issue pages, category pages, and next to each issue in the archive.

Supports OJS 3.4.0-4 and OJS 3.5.0.6 with the Default Theme, in Bulgarian and English.
The repository documents the exact test environments and coverage.
Other OJS versions and themes require testing.

Install this archive through Settings > Website > Plugins > Upload a New Plugin.
Enable "Issue and Category Counters" in the generic plugins list.

Documentation, source code, and support:
https://github.com/theVelislavKolesnichenko/ojs-collection-stats

Totals use processed OJS statistics through yesterday. They count article landing-page views and galley accesses, not unique visitors or collection-page visits. OJS scheduled statistics processing must be running. Category totals cover directly assigned articles across pagination. No additional tracking or persistent cache is added.
