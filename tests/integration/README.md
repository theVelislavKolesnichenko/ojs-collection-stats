# OJS 3.5 integration fixture

This fixture checks Collection Stats together with [Category Issue](https://github.com/theVelislavKolesnichenko/ojs-category-issue). It uses the actual OJS database, services, hooks, and templates.

Use a **disposable OJS 3.5.0.6 installation** with an empty database named `ojs_plugin_compat`. The seed script refuses other database names and installations with existing journals. Do not run it on a live journal.

1. Install OJS 3.5.0.6 with English and Bulgarian enabled. The recorded test used PHP 8.3 and PostgreSQL 17.
2. Place both plugins under `plugins/generic/categoryIssue` and `plugins/generic/collectionStats`.
3. Keep the Default Theme, disable the job and scheduled-task runners, and configure the local base URL and allowed host for your test server.
4. Run the fixture with the path to the OJS installation:

```sh
OJS_ROOT=/path/to/disposable/ojs php tests/integration/seed.php
```

5. Start your local HTTP server and run:

```sh
OJS_TEST_BASE_URL=http://127.0.0.1:8080/index.php/compat/ php tests/integration/pages.php
```

The fixture creates two journals, two issues, two categories, publications, authors, and known processed metrics. It enables both plugins for the fixture journal. The HTML check covers ten pages across English and Bulgarian, with 74 assertions. PHP's DOM extension is required.

The checks cover rendered HTML and the target elements used by the scripts; they do not execute a browser. Recreate the disposable database before rerunning the seed script.
