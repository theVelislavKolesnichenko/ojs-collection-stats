<?php
if (!getenv('OJS_ROOT')) throw new RuntimeException('Set OJS_ROOT to a disposable OJS 3.5.0.6 installation.');
chdir(getenv('OJS_ROOT'));
require 'tools/bootstrap.php';
new \PKP\cliTool\CommandLineTool([]);
use Illuminate\Support\Facades\DB;
if (\PKP\config\Config::getVar('database', 'name') !== 'ojs_plugin_compat' || DB::table('journals')->count()) {
    throw new RuntimeException('This fixture requires the empty disposable compatibility database.');
}
function settings(string $table, string $key, int $id, array $values, string $locale = ''): void {
    foreach ($values as $name => $value) {
        DB::table($table)->insert([$key => $id, 'locale' => $locale, 'setting_name' => $name, 'setting_value' => is_array($value) ? json_encode($value) : (string) $value]);
    }
}
DB::transaction(function () {
    foreach ([1 => 'compat', 2 => 'other'] as $id => $path) {
        DB::table('journals')->insert(['journal_id' => $id, 'path' => $path, 'primary_locale' => 'en', 'enabled' => 1]);
        settings('journal_settings', 'journal_id', $id, ['supportedLocales' => ['en', 'bg'], 'supportedFormLocales' => ['en', 'bg'], 'supportedSubmissionLocales' => ['en', 'bg'], 'supportedUILocales' => ['en', 'bg'], 'themePluginPath' => 'default', 'publishingMode' => 0, 'itemsPerPage' => 25, 'numPageLinks' => 10, 'contactName' => 'Test Editor', 'contactEmail' => 'editor@example.test']);
        settings('journal_settings', 'journal_id', $id, ['name' => 'Compatibility Test Journal', 'acronym' => 'CTJ'], 'en');
        settings('journal_settings', 'journal_id', $id, ['name' => 'Тестово списание', 'acronym' => 'ТС'], 'bg');
    }
    foreach ([1 => '3', 2 => '2'] as $id => $number) {
        DB::table('issues')->insert(['issue_id' => $id, 'journal_id' => 1, 'number' => $number, 'year' => 2026, 'published' => 1, 'date_published' => '2026-01-01', 'show_number' => 1, 'show_year' => 1, 'url_path' => 'issue-' . $number]);
    }
    DB::table('journals')->where('journal_id', 1)->update(['current_issue_id' => 1]);
    DB::table('sections')->insert(['section_id' => 1, 'journal_id' => 1]);
    settings('section_settings', 'section_id', 1, ['title' => 'Articles', 'abbrev' => 'ART'], 'en');
    settings('section_settings', 'section_id', 1, ['title' => 'Статии', 'abbrev' => 'СТ'], 'bg');
    foreach ([1 => 'science', 2 => 'empty'] as $id => $path) {
        DB::table('categories')->insert(['category_id' => $id, 'context_id' => 1, 'path' => $path, 'seq' => $id]);
        settings('category_settings', 'category_id', $id, ['title' => ucfirst($path)], 'en');
        settings('category_settings', 'category_id', $id, ['title' => $id === 1 ? 'Наука' : 'Празна категория'], 'bg');
    }
    foreach ([1 => [1, 1, 5, 3], 2 => [1, 1, 3, 2], 3 => [1, 2, 7, 4], 4 => [2, null, 900, 900]] as $id => [$context, $issue, $views, $downloads]) {
        DB::table('submissions')->insert(['submission_id' => $id, 'context_id' => $context, 'status' => 3, 'stage_id' => 5, 'locale' => 'en', 'submission_progress' => '', 'date_submitted' => '2026-01-01']);
        DB::table('publications')->insert(['publication_id' => $id, 'submission_id' => $id, 'issue_id' => $issue, 'section_id' => $context === 1 ? 1 : null, 'status' => 3, 'version' => 1, 'date_published' => '2026-01-01', 'seq' => $id]);
        DB::table('submissions')->where('submission_id', $id)->update(['current_publication_id' => $id]);
        settings('publication_settings', 'publication_id', $id, ['title' => 'Test article ' . $id, 'abstract' => 'A sample article for plugin compatibility tests.'], 'en');
        settings('publication_settings', 'publication_id', $id, ['title' => 'Тестова статия ' . $id, 'abstract' => 'Примерна статия за проверка на плъгините.'], 'bg');
        settings('publication_settings', 'publication_id', $id, ['pages' => $id === 1 ? '277-291' : '292-300', 'hideAuthor' => 0]);
        DB::table('authors')->insert(['author_id' => $id, 'publication_id' => $id, 'email' => 'author' . $id . '@example.test']);
        settings('author_settings', 'author_id', $id, ['givenName' => 'Test', 'familyName' => 'Author'], 'en');
        settings('author_settings', 'author_id', $id, ['givenName' => 'Тестов', 'familyName' => 'Автор'], 'bg');
        if (in_array($id, [1, 3])) DB::table('publication_categories')->insert(['publication_id' => $id, 'category_id' => 1]);
        foreach ([\APP\core\Application::ASSOC_TYPE_SUBMISSION => $views, \APP\core\Application::ASSOC_TYPE_SUBMISSION_FILE => $downloads] as $type => $metric) {
            DB::table('metrics_submission')->insert(['load_id' => 'compat-test', 'context_id' => $context, 'submission_id' => $id, 'assoc_type' => $type, 'file_type' => $type === \APP\core\Application::ASSOC_TYPE_SUBMISSION_FILE ? \APP\statistics\StatisticsHelper::STATISTICS_FILE_TYPE_PDF : null, 'date' => '2026-01-02', 'metric' => $metric]);
        }
    }
    DB::table('publications')->insert(['publication_id' => 10, 'submission_id' => 1, 'issue_id' => 2, 'section_id' => 1, 'status' => 3, 'version' => 0]);
    foreach (['categoryissueplugin', 'collectionstatsplugin'] as $name) {
        DB::table('plugin_settings')->insert(['plugin_name' => $name, 'context_id' => 1, 'setting_name' => 'enabled', 'setting_value' => '1', 'setting_type' => 'bool']);
    }
});
require_once 'plugins/generic/collectionStats/StatsRepository.php';
$repository = new \APP\plugins\generic\collectionStats\StatsRepository();
$issues = $repository->forIssues(1, [1, 2]);
$category = $repository->forCategory(1, 1);
$empty = $repository->forCategory(1, 2);
if ($issues !== [1 => ['views' => 8, 'downloads' => 5], 2 => ['views' => 7, 'downloads' => 4]] || $category !== ['views' => 12, 'downloads' => 7] || $empty !== ['views' => 0, 'downloads' => 0]) {
    throw new RuntimeException('Integration totals differ: ' . json_encode([$issues, $category, $empty]));
}
echo 'REAL_OJS_DATABASE_TOTALS_OK: ' . json_encode([$issues, $category, $empty]) . "\n";
