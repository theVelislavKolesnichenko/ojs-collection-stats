<?php
/**
 * Collection totals for OJS 3.4 and 3.5.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */
namespace APP\plugins\generic\collectionStats;

use APP\core\Application;
use APP\template\TemplateManager;
use PKP\core\PKPApplication;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

require_once __DIR__ . '/StatsRepository.php';

class CollectionStatsPlugin extends GenericPlugin
{
    private array $rows = [];
    private bool $rendered = false;

    public function register($category, $path, $mainContextId = null)
    {
        $success = parent::register($category, $path, $mainContextId);
        if ($success && $this->getEnabled($mainContextId)) {
            Hook::add('TemplateManager::display', [$this, 'prepare']);
            Hook::add('Templates::Common::Footer::PageFooter', [$this, 'render']);
        }
        return $success;
    }

    public function getDisplayName()
    {
        return __('plugins.generic.collectionStats.name');
    }

    public function getDescription()
    {
        return __('plugins.generic.collectionStats.description');
    }

    public function prepare($hookName, $args): bool
    {
        $this->rows = [];
        $this->rendered = false;
        $mode = [
            'frontend/pages/issue.tpl' => 'issue',
            'frontend/pages/issueArchive.tpl' => 'archive',
            'frontend/pages/catalogCategory.tpl' => 'category',
        ][$args[1]] ?? null;
        if (!$mode) {
            return Hook::CONTINUE;
        }
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        if (!$context) {
            return Hook::CONTINUE;
        }
        $contextId = (int) $context->getId();
        $templateMgr = $args[0];
        try {
            $repository = new StatsRepository();
            if ($mode === 'category') {
                $category = $templateMgr->getTemplateVars('category');
                if (!$category || (int) $category->getContextId() !== $contextId) {
                    return Hook::CONTINUE;
                }
                $this->rows[] = [
                    'mode' => $mode,
                    'url' => '',
                    'label' => $category->getLocalizedTitle(),
                    'totals' => $repository->forCategory($contextId, (int) $category->getId()),
                ];
            } else {
                $issues = $mode === 'issue'
                    ? [$templateMgr->getTemplateVars('issue')]
                    : ($templateMgr->getTemplateVars('issues') ?? []);
                $valid = [];
                foreach ($issues as $issue) {
                    if ($issue && $issue->getPublished() && (int) $issue->getJournalId() === $contextId) {
                        $valid[(int) $issue->getId()] = $issue;
                    }
                }
                $totals = $repository->forIssues($contextId, array_keys($valid));
                foreach ($valid as $id => $issue) {
                    $this->rows[] = [
                        'mode' => $mode,
                        'url' => $request->getDispatcher()->url(
                            $request, PKPApplication::ROUTE_PAGE, $context->getPath(),
                            'issue', 'view', [$issue->getBestIssueId()]
                        ),
                        'label' => $issue->getIssueIdentification(),
                        'totals' => $totals[$id],
                    ];
                }
            }
        } catch (\Throwable $error) {
            // Hide the counters if statistics cannot be read; zero would be misleading.
            $this->rows = [];
            error_log('CollectionStats: unable to read statistics: ' . $error->getMessage());
        }

        if ($this->rows) {
            $base = $request->getBaseUrl() . '/' . $this->getPluginPath();
            $options = ['contexts' => ['frontend'], 'priority' => TemplateManager::STYLE_SEQUENCE_LAST];
            $templateMgr->addStyleSheet('collectionStats', $base . '/css/collectionStats.css?v=1.0.0', $options);
            $templateMgr->addJavaScript('collectionStats', $base . '/js/collectionStats.js?v=1.0.0', $options);
        }
        return Hook::CONTINUE;
    }

    /** Render counters in the footer; JavaScript moves them beside the headings. */
    public function render($hookName, $args): bool
    {
        if (!$this->rows || $this->rendered) {
            return Hook::CONTINUE;
        }
        $this->rendered = true;
        $html = '<section class="collection-stats-fallback" aria-label="' . $this->escape(__('plugins.generic.collectionStats.name')) . '">';
        foreach ($this->rows as $row) {
            $html .= '<div class="collection-stats-row" data-collection-stats-mode="' . $row['mode']
                . '" data-collection-stats-url="' . $this->escape($row['url']) . '">';
            $html .= '<span class="collection-stats-label">' . $this->escape($row['label']) . '</span> ';
            $html .= '<span class="collection-stats" role="group" aria-label="' . $this->escape(__('plugins.generic.collectionStats.total')) . '">';
            $html .= $this->counter('views', $row['totals']['views']);
            $html .= $this->counter('downloads', $row['totals']['downloads']);
            $html .= '</span></div>';
        }
        $args[2] .= $html . '</section>';
        return Hook::CONTINUE;
    }

    private function counter(string $kind, int $count): string
    {
        $label = __('plugins.generic.collectionStats.' . $kind);
        $tooltip = $label . ': ' . $count . '. ' . __('plugins.generic.collectionStats.period');
        $shape = $kind === 'views'
            ? '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>'
            : '<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>';
        return '<span class="collection-stats-counter" tabindex="0" role="img" aria-label="' . $this->escape($label . ': ' . $count)
            . '" title="' . $this->escape($tooltip) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
            . $shape . '</svg><span aria-hidden="true">' . $count . '</span></span>';
    }

    private function escape(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
