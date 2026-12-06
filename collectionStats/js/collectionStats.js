/* SPDX-License-Identifier: GPL-3.0-or-later */
(function () {
    'use strict';
    function normalize(href) {
        try {
            var url = new URL(href, document.baseURI);
            return url.origin + url.pathname.replace(/\/+$/, '');
        } catch (_) {
            return null;
        }
    }
    function place() {
        document.querySelectorAll('.collection-stats-row').forEach(function (row) {
            var mode = row.dataset.collectionStatsMode;
            var target = null;
            if (mode === 'issue') {
                target = document.querySelector('.page_issue > h1');
            } else if (mode === 'category') {
                target = document.querySelector('.page_catalog_category .article_count');
            } else if (mode === 'archive') {
                var wanted = normalize(row.dataset.collectionStatsUrl);
                document.querySelectorAll('.obj_issue_summary h2 a.title').forEach(function (link) {
                    if (wanted && normalize(link.href) === wanted) {
                        target = link.closest('h2');
                    }
                });
            }
            var counters = row.querySelector('.collection-stats');
            if (target && counters && !target.querySelector('.collection-stats')) {
                target.appendChild(counters);
                row.remove();
            }
        });
        document.querySelectorAll('.collection-stats-fallback').forEach(function (fallback) {
            if (!fallback.querySelector('.collection-stats-row')) {
                fallback.remove();
            }
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', place, {once: true});
    } else {
        place();
    }
}());
