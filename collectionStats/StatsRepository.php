<?php
/**
 * Read-only collection statistics for OJS 3.4 and 3.5.
 * SPDX-License-Identifier: GPL-3.0-or-later
 */
namespace APP\plugins\generic\collectionStats;

use APP\core\Application;
use APP\core\Services;
use APP\statistics\StatisticsHelper;
use APP\submission\Submission;
use Illuminate\Support\Facades\DB;

class StatsRepository
{
    private ?bool $hasIssueColumn = null;

    /** Use current published versions to avoid counting old issue or category assignments. */
    private function published(int $contextId)
    {
        return DB::table('submissions as s')
            ->join('publications as p', 's.current_publication_id', '=', 'p.publication_id')
            ->where('s.context_id', $contextId)
            ->where('s.status', Submission::STATUS_PUBLISHED)
            ->where('p.status', Submission::STATUS_PUBLISHED);
    }

    /** Batch memberships and metrics for all issues on the archive page. */
    public function forIssues(int $contextId, array $issueIds): array
    {
        $issueIds = array_values(array_unique(array_filter(array_map('intval', $issueIds), fn ($id) => $id > 0)));
        if ($contextId <= 0 || !$issueIds) {
            return [];
        }
        $groups = array_fill_keys($issueIds, []);
        $query = $this->published($contextId);
        // OJS 3.5 moved issueId from publication_settings to publications.issue_id.
        $this->hasIssueColumn ??= DB::getSchemaBuilder()->hasColumn('publications', 'issue_id');
        if ($this->hasIssueColumn) {
            $query->whereIn('p.issue_id', $issueIds)
                ->select(['s.submission_id', 'p.issue_id']);
        } else {
            $query->join('publication_settings as ps', 'p.publication_id', '=', 'ps.publication_id')
                ->where('ps.setting_name', 'issueId')
                ->whereIn('ps.setting_value', array_map('strval', $issueIds))
                ->select(['s.submission_id', 'ps.setting_value as issue_id']);
        }
        $rows = $query->distinct()->get();
        foreach ($rows as $row) {
            $id = (int) $row->issue_id;
            if (isset($groups[$id])) {
                $groups[$id][(int) $row->submission_id] = (int) $row->submission_id;
            }
        }
        return $this->totals($contextId, $groups);
    }

    /** Include all articles assigned directly to the category, across pagination. */
    public function forCategory(int $contextId, int $categoryId): array
    {
        if ($contextId <= 0 || $categoryId <= 0) {
            return ['views' => 0, 'downloads' => 0];
        }
        $ids = [];
        $rows = $this->published($contextId)
            ->join('publication_categories as pc', 'p.publication_id', '=', 'pc.publication_id')
            ->where('pc.category_id', $categoryId)
            ->select(['s.submission_id'])->distinct()->get();
        foreach ($rows as $row) {
            $ids[(int) $row->submission_id] = (int) $row->submission_id;
        }
        return $this->totals($contextId, [$categoryId => $ids])[$categoryId];
    }

    private function totals(int $contextId, array $groups): array
    {
        $totals = [];
        $membership = [];
        foreach ($groups as $groupId => $submissionIds) {
            $totals[$groupId] = ['views' => 0, 'downloads' => 0];
            foreach ($submissionIds as $submissionId) {
                $membership[$submissionId][$groupId] = true;
            }
        }
        // In OJS an empty submissionIds filter means "all submissions".
        if (!$membership) {
            return $totals;
        }

        $rows = Services::get('publicationStats')->getQueryBuilder([
            'contextIds' => [$contextId],
            'submissionIds' => array_keys($membership),
            'assocTypes' => [Application::ASSOC_TYPE_SUBMISSION, Application::ASSOC_TYPE_SUBMISSION_FILE],
            'dateStart' => StatisticsHelper::STATISTICS_EARLIEST_DATE,
            'dateEnd' => date('Y-m-d', strtotime('yesterday')),
        ])->getSum([
            StatisticsHelper::STATISTICS_DIMENSION_SUBMISSION_ID,
            StatisticsHelper::STATISTICS_DIMENSION_ASSOC_TYPE,
        ])->get();

        foreach ($rows as $row) {
            $type = (int) $row->assoc_type;
            if ($type === Application::ASSOC_TYPE_SUBMISSION) {
                $key = 'views';
            } elseif ($type === Application::ASSOC_TYPE_SUBMISSION_FILE) {
                $key = 'downloads';
            } else {
                continue;
            }
            foreach ($membership[(int) $row->submission_id] ?? [] as $groupId => $_) {
                $totals[$groupId][$key] += max(0, (int) $row->metric);
            }
        }
        return $totals;
    }
}
