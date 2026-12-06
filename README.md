# Collection Stats

Show article view and download totals on OJS issue pages, category pages, and next to each issue in the archive.

Two counters are displayed with eye and download icons:

- **Article views:** views of article landing pages / abstracts.
- **Article downloads:** access to article galley files, including PDF, HTML, and other galley formats. A file access does not prove that the reader saved the file.

These are event totals, not unique visitors or visits to the issue/category page. Supplementary files are excluded.

### How totals are calculated

- The plugin reads OJS `metrics_submission` through the publication statistics service.
- The date range runs from the earliest supported statistics date through yesterday.
- Only currently published articles and their current published publication versions are included.
- Category totals include all directly assigned articles across pagination. Child categories are not added automatically.
- An article assigned to two categories contributes once to each category.
- Issue totals are calculated for all issues on the current archive page in a batch. The membership query uses `publications.issue_id` on OJS 3.5 and `publication_settings.issueId` on OJS 3.4, detected with one schema lookup per repository instance.
- Existing per-article counters are left unchanged.

OJS must collect and process its usage logs before new visits appear. This plugin does not collect visits or run the statistics jobs. It does not add tracking, cookies, database writes, or a persistent cache. If a statistics query fails, the counters are omitted and an error is written to the PHP log.

## Compatibility

- Supports **OJS 3.4.0-4** and **OJS 3.5.0.6**, with the **Default Theme**.
- Bulgarian (`bg`) and English (`en`) are included.
- Other patch releases and themes need separate testing.
- See [Compatibility checks](COMPATIBILITY.md) for environments, results, and test scope.

Positioning uses `.page_issue > h1`, `.page_catalog_category .article_count`, and `.obj_issue_summary h2 a.title`, plus the standard page-footer hook. If a supported heading cannot be found, or JavaScript is disabled, the counters remain as labelled rows near the footer.

## Installation

1. Download `collectionStats-1.1.0.0.tar.gz` from [Releases](https://github.com/theVelislavKolesnichenko/ojs-collection-stats/releases/latest).
2. Sign in to OJS as a site administrator.
3. Open **Settings → Website → Plugins → Installed Plugins → Upload a New Plugin**.
4. Upload the `.tar.gz` archive and save.
5. Enable **Issue and Category Counters** in the generic plugins list.

Use the attached installation archive. GitHub's automatic **Source code (zip/tar.gz)** downloads contain the repository layout and are not OJS installation packages.

If the plugin is already installed, use its upgrade action when available. Back up your installation before upgrading. No plugin settings are required.

Disabling the plugin removes its output on subsequent page loads. It does not change OJS core files, theme files, or stored publication data.

## Testing

Run with PHP 8.2 or 8.3 and the PDO SQLite extension:

```sh
php tests/behavior.php 3.4
php tests/behavior.php 3.5
node --check collectionStats/js/collectionStats.js
```

The tests run queries against in-memory SQLite databases representing the OJS 3.4 and 3.5 publication schemas, using doubles for the OJS services. They cover totals, publication versions, journal boundaries, category membership, pagination-independent counts, empty collections, rendering, and error handling.

The commands above run standalone tests. A separate OJS 3.5.0.6 integration check covered both languages, actual PostgreSQL queries, and the rendered issue, category, and archive pages. See [Compatibility checks](COMPATIBILITY.md).

## Building an installation archive

Python 3.9 or later is required; no third-party packages are needed.

```sh
python build.py
```

The archive and `SHA256SUMS.txt` are written to `dist/`. The build checks translation keys, archive paths, and packaged file contents. Tests and repository documentation are excluded from the installation archive.

## Support and contributions

Report problems through [GitHub Issues](https://github.com/theVelislavKolesnichenko/ojs-collection-stats/issues). Include your OJS and PHP versions, theme name, steps to reproduce, and any relevant error message with credentials and personal data removed.

Maintainer: [Velislav Kolesnichenko](https://github.com/theVelislavKolesnichenko). Development used AI-assisted tools; the test scope and verified compatibility are described above.

## License

GNU General Public License, version 3 or later (`GPL-3.0-or-later`). See [LICENSE](LICENSE) and [NOTICE](NOTICE).

## На български

Плъгинът показва общите преглеждания и изтегляния на статиите в страницата на броя, в категориите и до всеки брой в архива. Използва обработената статистика на OJS до предходния ден; посещенията не се добавят веднага.

Изтеглете готовия `.tar.gz` архив от **Releases**, качете го през **Настройки → Уебсайт → Плъгини** и включете **„Общи броячи за броеве и категории“**. Етикетите на менюто може да се различават според превода.

Поддържа **OJS 3.4.0-4** и **OJS 3.5.0.6** със стандартната тема на български и английски. Проверените среди и обхватът на тестовете са описани в [COMPATIBILITY.md](COMPATIBILITY.md).
