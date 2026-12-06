<?php
$base = getenv('OJS_TEST_BASE_URL');
if (!$base) throw new RuntimeException('Set OJS_TEST_BASE_URL to the disposable fixture journal URL, including its trailing slash.');
$checks = 0;
function verify(bool $condition, string $message): void {
    global $checks;
    if (!$condition) throw new RuntimeException($message);
    $checks++;
}
foreach (['en', 'bg'] as $locale) {
    $viewLabel = $locale === 'en' ? 'Article views' : 'Преглеждания на статиите';
    $downloadLabel = $locale === 'en' ? 'Article downloads' : 'Изтегляния на статиите';
    foreach ([
        'issue/view/issue-3' => [[8, 5]],
        'issue/view/issue-2' => [[7, 4]],
        'issue/archive' => [[8, 5], [7, 4]],
        'catalog/category/science' => [[12, 7]],
        'catalog/category/empty' => [[0, 0]],
    ] as $route => $expected) {
        $html = file_get_contents($base . $locale . '/' . $route);
        verify(str_contains($http_response_header[0], '200'), "HTTP 200: $locale/$route");
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        $xpath = new DOMXPath($dom);
        $rows = $xpath->query('//*[@data-collection-stats-mode]');
        verify($rows->length === count($expected), "Counter row count: $locale/$route");
        $actual = [];
        foreach ($rows as $row) {
            $values = [];
            foreach ($xpath->query('.//*[@role="img"]', $row) as $counter) {
                $values[] = $counter->getAttribute('aria-label');
            }
            $actual[] = $values;
        }
        $wanted = array_map(fn ($values) => [$viewLabel . ': ' . $values[0], $downloadLabel . ': ' . $values[1]], $expected);
        sort($actual);
        sort($wanted);
        verify($actual === $wanted, "Localized totals: $locale/$route " . json_encode($actual));
        verify(!str_contains($html, '##plugins.generic.'), "Resolved translations: $locale/$route");
        verify(str_contains($html, '/collectionStats/js/collectionStats.js'), "Counter script: $locale/$route");
        if ($route === 'catalog/category/science') {
            $links = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," category-issue__link ")]');
            verify($links->length === 2, "Issue links in category: $locale");
            foreach ($links as $link) {
                verify(str_contains($link->getAttribute('href'), '/compat/' . $locale . '/issue/view/issue-'), "Localized issue URL: $locale");
                verify(str_starts_with($link->textContent, $locale === 'en' ? 'No. ' : 'Бр. '), "Issue label: $locale");
            }
            verify(str_contains($html, '277-291'), 'Page metadata is preserved before JavaScript formats it');
            verify($xpath->query('//*[contains(@class,"page_catalog_category")]//*[contains(@class,"article_count")]')->length === 1, 'Category counter target');
        } elseif (str_starts_with($route, 'issue/view/')) {
            verify($xpath->query('//*[contains(@class,"page_issue")]/h1')->length === 1, 'Issue counter target');
            verify(!str_contains($html, 'category-issue__link'), 'Issue link plugin is limited to categories');
        } elseif ($route === 'issue/archive') {
            verify($xpath->query('//*[contains(@class,"obj_issue_summary")]//h2/a[contains(@class,"title")]')->length === 2, 'Archive counter targets');
        }
        echo "PAGE_OK: $locale/$route\n";
    }
}
echo "PASS: $checks real OJS 3.5.0.6 HTTP/HTML checks\n";
