<?php

declare(strict_types=1);

use Studeo\ForumLivewire\Support\ForumListingQuery;

it('normalizes discovery sorts, statuses, periods, and authenticated leaderboard tabs', function (): void {
    expect(ForumListingQuery::normalizeSort('popular'))->toBe('popular')
        ->and(ForumListingQuery::normalizeSort('active'))->toBe('active')
        ->and(ForumListingQuery::normalizeSort('unanswered'))->toBe('unanswered')
        ->and(ForumListingQuery::normalizeSort('solved'))->toBe('solved')
        ->and(ForumListingQuery::normalizeSort('bogus'))->toBe('latest')
        ->and(ForumListingQuery::normalizeSort(null))->toBe('latest')
        ->and(ForumListingQuery::normalizeStatus('unanswered'))->toBe('unanswered')
        ->and(ForumListingQuery::normalizeStatus('solved'))->toBe('solved')
        ->and(ForumListingQuery::normalizeStatus('invalid'))->toBe('')
        ->and(ForumListingQuery::normalizePeriod('week'))->toBe('week')
        ->and(ForumListingQuery::normalizePeriod('month'))->toBe('month')
        ->and(ForumListingQuery::normalizePeriod('year'))->toBe('all_time')
        ->and(ForumListingQuery::normalizeLeaderboardTab('reputation', true))->toBe('reputation')
        ->and(ForumListingQuery::normalizeLeaderboardTab('reputation', false))->toBe('rankings')
        ->and(ForumListingQuery::normalizeLeaderboardTab('unknown', true))->toBe('rankings');
});

it('builds clean query parameters, pagination URLs, and compact page windows', function (): void {
    expect(ForumListingQuery::listingQueryParams('latest', '', 1))->toBe([])
        ->and(ForumListingQuery::listingQueryParams('latest', '', 2))->toBe(['page' => 2])
        ->and(ForumListingQuery::listingQueryParams('popular', 'solved', 3))->toBe([
            'sort' => 'popular',
            'status' => 'solved',
            'page' => 3,
        ])
        ->and(ForumListingQuery::leaderboardQueryParams('all_time', 'rankings', 1))->toBe([])
        ->and(ForumListingQuery::leaderboardQueryParams('week', 'rankings', 1))->toBe(['period' => 'week'])
        ->and(ForumListingQuery::leaderboardQueryParams('week', 'reputation', 2))->toBe([
            'tab' => 'reputation',
            'page' => 2,
        ])
        ->and(ForumListingQuery::pageUrl('/forum', ['sort' => 'popular'], 1))->toBe('/forum?sort=popular')
        ->and(ForumListingQuery::pageUrl('/forum', ['sort' => 'popular'], 2))->toBe('/forum?sort=popular&page=2')
        ->and(ForumListingQuery::pageUrl('/forum', [], 1))->toBe('/forum')
        ->and(ForumListingQuery::paginationWindow(1, 3))->toBe([1, 2, 3])
        ->and(ForumListingQuery::paginationWindow(5, 10))->toBe([1, null, 4, 5, 6, null, 10]);
});
