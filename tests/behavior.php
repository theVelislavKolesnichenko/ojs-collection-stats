<?php
// Test queries against SQLite with doubles for the OJS framework classes.
namespace Illuminate\Support\Facades {
    class DB {
        public static \PDO $pdo;
        public static int $queries = 0;
        public static function table($name) { return new \TestQuery($name); }
        public static function getSchemaBuilder() {
            return new class {
                public function hasColumn($table, $column) {
                    foreach (DB::$pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(\PDO::FETCH_ASSOC) as $field) {
                        if ($field['name'] === $column) return true;
                    }
                    return false;
                }
            };
        }
    }
}
namespace APP\submission { class Submission { const STATUS_PUBLISHED = 3; } }
namespace APP\statistics {
    class StatisticsHelper {
        const STATISTICS_EARLIEST_DATE = '2001-01-01';
        const STATISTICS_DIMENSION_SUBMISSION_ID = 'submission_id';
        const STATISTICS_DIMENSION_ASSOC_TYPE = 'assoc_type';
    }
}
namespace APP\core {
    class Application {
        const ASSOC_TYPE_SUBMISSION = 1048585;
        const ASSOC_TYPE_SUBMISSION_FILE = 515;
        public static $request;
        public static function get() { return new self(); }
        public function getRequest() { return self::$request; }
    }
    class Services {
        public static $stats;
        public static function get($name) {
            \check($name === 'publicationStats', 'Core statistics service selected');
            return self::$stats;
        }
    }
}
namespace PKP\core { class PKPApplication { const ROUTE_PAGE = 'page'; } }
namespace PKP\plugins {
    class GenericPlugin {
        public bool $enabled = true;
        public function register($category, $path, $id = null) { return true; }
        public function getEnabled($id = null) { return $this->enabled; }
        public function getPluginPath() { return 'plugins/generic/collectionStats'; }
    }
    class Hook {
        const CONTINUE = false;
        public static array $hooks = [];
        public static function add($name, $callback) { self::$hooks[$name] = $callback; }
    }
}
namespace APP\template {
    class TemplateManager {
        const STYLE_SEQUENCE_LAST = 999;
        public array $assets = [];
        public function __construct(public array $vars) {}
        public function getTemplateVars($key) { return $this->vars[$key] ?? null; }
        public function addStyleSheet($name, $url, $options) { $this->assets['css'] = $url; }
        public function addJavaScript($name, $url, $options) { $this->assets['js'] = $url; }
    }
}
namespace {
    use APP\core\Application;
    use APP\core\Services;
    use APP\plugins\generic\collectionStats\StatsRepository;
    use APP\plugins\generic\collectionStats\CollectionStatsPlugin;
    use APP\template\TemplateManager;
    use Illuminate\Support\Facades\DB;

    require __DIR__ . '/../collectionStats/CollectionStatsPlugin.php';
    $checks = 0;
    function check($condition, $message) {
        global $checks;
        if (!$condition) throw new \RuntimeException($message);
        $checks++;
    }
    // Translate the query-builder calls used by StatsRepository into SQLite queries.
    class TestQuery {
        private array $joins = [], $wheres = [], $bindings = [], $columns = ['*'];
        private bool $distinct = false;
        public function __construct(private string $table) {}
        public function join($table, $left, $operator, $right) {
            $this->joins[] = " JOIN $table ON $left $operator $right"; return $this;
        }
        public function where($column, $value) {
            $this->wheres[] = "$column = ?"; $this->bindings[] = $value; return $this;
        }
        public function whereIn($column, $values) {
            $this->wheres[] = "$column IN (" . implode(',', array_fill(0, count($values), '?')) . ')';
            array_push($this->bindings, ...$values); return $this;
        }
        public function select($columns) { $this->columns = $columns; return $this; }
        public function distinct() { $this->distinct = true; return $this; }
        public function get() {
            DB::$queries++;
            $sql = 'SELECT ' . ($this->distinct ? 'DISTINCT ' : '') . implode(',', $this->columns)
                . ' FROM ' . $this->table . implode('', $this->joins) . ' WHERE ' . implode(' AND ', $this->wheres);
            $query = DB::$pdo->prepare($sql);
            $query->execute($this->bindings);
            return $query->fetchAll(\PDO::FETCH_OBJ);
        }
    }
    class StatsDouble {
        public int $calls = 0;
        public bool $fail = false;
        public function getQueryBuilder($filters) {
            if ($this->fail) throw new \RuntimeException('Expected test failure');
            $this->calls++;
            check($filters['contextIds'] === [1], 'Metrics restricted to journal');
            check($filters['assocTypes'] === [1048585, 515], 'Only abstract and galley metrics');
            check(!isset($filters['issueIds']), 'Avoid legacy issue-version stats join');
            check($filters['dateStart'] === '2001-01-01' && $filters['dateEnd'] === date('Y-m-d', strtotime('yesterday')), 'Complete processed date range');
            return new class($filters) {
                public function __construct(private array $f) {}
                public function getSum($columns) {
                    check($columns === ['submission_id', 'assoc_type'], 'Grouped metrics across all file formats');
                    return $this;
                }
                public function get() {
                    $ids = $this->f['submissionIds'];
                    check(count($ids) > 0, 'No unbounded empty-ID metrics query');
                    $q = DB::$pdo->prepare('SELECT submission_id, assoc_type, SUM(metric) metric FROM metrics_submission WHERE context_id = ? AND submission_id IN ('
                        . implode(',', array_fill(0, count($ids), '?'))
                        . ') AND assoc_type IN (1048585,515) AND date BETWEEN ? AND ? GROUP BY submission_id, assoc_type');
                    $q->execute([1, ...$ids, $this->f['dateStart'], $this->f['dateEnd']]);
                    return $q->fetchAll(\PDO::FETCH_OBJ);
                }
            };
        }
    }
    $locale = 'bg';
    function __($key) {
        global $locale;
        $po = file_get_contents(__DIR__ . '/../collectionStats/locale/' . $locale . '/locale.po');
        preg_match_all('/msgid "([^"\\n]+)"\\s+msgstr "([^"\\n]*)"/', $po, $matches, PREG_SET_ORDER);
        foreach ($matches as $m) if ($m[1] === $key) return $m[2];
        throw new \RuntimeException('Missing translation: ' . $key);
    }
    DB::$pdo = new \PDO('sqlite::memory:');
    DB::$pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
    DB::$pdo->exec('
        CREATE TABLE submissions (submission_id INTEGER, context_id INTEGER, status INTEGER, current_publication_id INTEGER);
        CREATE TABLE publications (publication_id INTEGER, submission_id INTEGER, status INTEGER);
        CREATE TABLE publication_settings (publication_id INTEGER, setting_name TEXT, setting_value TEXT);
        CREATE TABLE publication_categories (publication_id INTEGER, category_id INTEGER);
        CREATE TABLE metrics_submission (context_id INTEGER, submission_id INTEGER, assoc_type INTEGER, metric INTEGER, date TEXT);
        INSERT INTO submissions VALUES (1,1,3,11),(2,1,3,20),(3,1,1,30),(4,2,3,40),(5,1,3,50),(6,1,3,60);
        INSERT INTO publications VALUES (10,1,3),(11,1,3),(20,2,3),(30,3,1),(40,4,3),(50,5,1),(60,6,3);
        INSERT INTO publication_settings VALUES (10,"issueId","99"),(11,"issueId","8"),(11,"issueId","8"),
            (20,"issueId","9"),(30,"issueId","8"),(40,"issueId","8"),(50,"issueId","8"),(60,"issueId","8");
        INSERT INTO publication_categories VALUES (10,99),(11,7),(11,7),(11,8),(20,7),(30,7),(40,7),(50,7),(60,7);
        INSERT INTO metrics_submission VALUES
            (1,1,1048585,7,"2025-01-01"),(1,1,1048585,3,"2025-02-01"),
            (1,1,515,2,"2025-01-01"),(1,1,515,3,"2025-02-01"),
            (1,1,999,800,"2025-01-01"),
            (1,2,1048585,20,"2025-01-01"),(1,2,515,8,"2025-01-01"),
            (1,3,1048585,900,"2025-01-01"),(2,4,1048585,900,"2025-01-01"),
            (2,1,1048585,900,"2025-01-01"),(1,5,1048585,900,"2025-01-01"),
            (1,1,1048585,900,"2099-01-01");
    ');
    $schemaVersion = $argv[1] ?? '3.4';
    if ($schemaVersion === '3.5') {
        DB::$pdo->exec('
            ALTER TABLE publications ADD COLUMN issue_id INTEGER;
            UPDATE publications SET issue_id = (
                SELECT setting_value FROM publication_settings ps
                WHERE ps.publication_id = publications.publication_id AND ps.setting_name = "issueId" LIMIT 1
            );
            DELETE FROM publication_settings;
            INSERT INTO publication_settings VALUES (11,"issueId","404");
        ');
    } elseif ($schemaVersion !== '3.4') {
        throw new \RuntimeException('Expected schema version 3.4 or 3.5');
    }
    Services::$stats = new StatsDouble();
    $repo = new StatsRepository();
    $before = DB::$queries;
    $totals = $repo->forIssues(1, [8, 9, 99, 404, 8]);
    check($totals[8] === ['views' => 10, 'downloads' => 5], 'Current issue only, duplicate settings ignored, drafts and foreign journal excluded');
    check($totals[9] === ['views' => 20, 'downloads' => 8], 'Second issue separate');
    check($totals[99] === ['views' => 0, 'downloads' => 0], 'Historical issue assignment ignored');
    check($totals[404] === ['views' => 0, 'downloads' => 0], 'Empty issue zero');
    check(DB::$queries - $before === 1 && Services::$stats->calls === 1, 'Archive batched membership and metrics queries');
    check($repo->forCategory(1, 7) === ['views' => 30, 'downloads' => 13], 'Category includes ALL published members, not a paginated subset');
    check($repo->forCategory(1, 8) === ['views' => 10, 'downloads' => 5], 'Article may contribute once to another category');
    $calls = Services::$stats->calls;
    check($repo->forCategory(1, 99) === ['views' => 0, 'downloads' => 0], 'Historical category assignment ignored');
    check($repo->forIssues(1, []) === [], 'Empty archive');
    check($repo->forIssues(0, [8]) === [], 'Missing journal');
    check(Services::$stats->calls === $calls, 'Empty groups cannot query all-journal metrics');

    class IssueDouble {
        public function __construct(private int $id, private int $journal = 1, private bool $published = true) {}
        public function getId() { return $this->id; }
        public function getJournalId() { return $this->journal; }
        public function getPublished() { return $this->published; }
        public function getBestIssueId() { return 'custom-' . $this->id; }
        public function getIssueIdentification() { return 'Бр. ' . $this->id . ' (2026)'; }
    }
    $context = new class {
        public function getId() { return 1; }
        public function getPath() { return 'e'; }
    };
    Application::$request = new class($context) {
        public function __construct(public $context) {}
        public function getContext() { return $this->context; }
        public function getBaseUrl() { return 'https://journal.example'; }
        public function getDispatcher() {
            return new class {
                public function url($r, $route, $context, $page, $op, $path) {
                    return "https://journal.example/$context/$page/$op/" . $path[0];
                }
            };
        }
    };
    $plugin = new CollectionStatsPlugin();
    $plugin->enabled = false;
    $plugin->register('generic', 'collectionStats');
    check(!\PKP\plugins\Hook::$hooks, 'Disabled plugin adds no hooks');
    $plugin->enabled = true;
    $plugin->register('generic', 'collectionStats');
    check(count(\PKP\plugins\Hook::$hooks) === 2, 'Enabled plugin hooks registered');
    function renderPlugin($plugin, $template, $vars) {
        $manager = new TemplateManager($vars);
        $plugin->prepare('', [$manager, $template]);
        $output = '';
        $plugin->render('', [[], $manager, &$output]);
        return [$output, $manager];
    }
    [$html, $manager] = renderPlugin($plugin, 'frontend/pages/issueArchive.tpl', [
        'issues' => [new IssueDouble(8), new IssueDouble(8), new IssueDouble(9), new IssueDouble(44, 2), new IssueDouble(45, 1, false)],
    ]);
    check(substr_count($html, 'data-collection-stats-mode=') === 2, 'Archive deduplicates issues and excludes private/foreign issues');
    check(str_contains($html, 'custom-8') && str_contains($html, 'custom-9'), 'Custom public issue identifiers preserved');
    check(str_contains($html, 'Преглеждания на статиите: 10'), 'BG accessible label and view total');
    check(str_contains($html, 'Изтегляния на статиите: 5'), 'BG download total');
    check(count($manager->assets) === 2, 'Assets on supported pages');
    $second = '';
    $plugin->render('', [[], $manager, &$second]);
    check($second === '', 'Footer hook does not duplicate counters');
    $locale = 'en';
    [$html] = renderPlugin($plugin, 'frontend/pages/issue.tpl', ['issue' => new IssueDouble(8)]);
    check(str_contains($html, 'Article views: 10') && str_contains($html, 'Article downloads: 5'), 'EN labels');
    [$html] = renderPlugin($plugin, 'frontend/pages/issue.tpl', ['issue' => new IssueDouble(8, 1, false)]);
    check($html === '', 'Unpublished issue preview has no counter');
    [$html, $manager] = renderPlugin($plugin, 'frontend/pages/article.tpl', []);
    check($html === '' && !$manager->assets, 'Unrelated pages untouched; previous rows reset');
    $category = new class {
        public int $context = 1;
        public function getId() { return 7; }
        public function getContextId() { return $this->context; }
        public function getLocalizedTitle() { return '<script>unsafe & title</script>'; }
    };
    [$html] = renderPlugin($plugin, 'frontend/pages/catalogCategory.tpl', ['category' => $category, 'publishedSubmissions' => [1]]);
    check(str_contains($html, 'Article views: 30'), 'Template page subset cannot limit category total');
    check(!str_contains($html, '<script>') && str_contains($html, '&lt;script&gt;'), 'Fallback labels HTML escaped');
    $category->context = 2;
    [$html] = renderPlugin($plugin, 'frontend/pages/catalogCategory.tpl', ['category' => $category]);
    check($html === '', 'Foreign category excluded');
    Services::$stats->fail = true;
    [$html] = renderPlugin($plugin, 'frontend/pages/issue.tpl', ['issue' => new IssueDouble(8)]);
    check($html === '', 'Metrics failure omits counters instead of misleading zeros');
    Application::$request->context = null;
    [$html] = renderPlugin($plugin, 'frontend/pages/issue.tpl', ['issue' => new IssueDouble(8)]);
    check($html === '', 'Site-level page has no journal totals');
    echo "PASS: $checks checks for OJS $schemaVersion (membership, totals, isolation, versions, locales, hooks and failures).\n";
}
