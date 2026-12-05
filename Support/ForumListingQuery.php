<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Normalizes discovery query parameters, SEO parameter sets, pagination URLs, and page windows.
 */
final class ForumListingQuery
{
    public const array SORTS = ['latest', 'active', 'popular', 'unanswered', 'solved'];

    public const array STATUSES = ['', 'unanswered', 'solved'];

    public const array PERIODS = ['all_time', 'month', 'week'];

    public const array LEADERBOARD_TABS = ['rankings', 'reputation'];

    public static function normalizeSort(?string $sort): string
    {
        $candidate = is_string($sort) ? strtolower(trim($sort)) : 'latest';

        return in_array($candidate, self::SORTS, true) ? $candidate : 'latest';
    }

    public static function normalizeStatus(?string $status): string
    {
        $candidate = is_string($status) ? strtolower(trim($status)) : '';

        return in_array($candidate, self::STATUSES, true) ? $candidate : '';
    }

    public static function normalizePeriod(?string $period): string
    {
        $candidate = is_string($period) ? strtolower(trim($period)) : 'all_time';

        return in_array($candidate, self::PERIODS, true) ? $candidate : 'all_time';
    }

    public static function normalizeLeaderboardTab(?string $tab, bool $authenticated): string
    {
        if (! $authenticated) {
            return 'rankings';
        }

        $candidate = is_string($tab) ? strtolower(trim($tab)) : 'rankings';

        return in_array($candidate, self::LEADERBOARD_TABS, true) ? $candidate : 'rankings';
    }

    /**
     * @return array<string, int|string>
     */
    public static function listingQueryParams(string $sort, string $status, int $page = 1): array
    {
        $params = [];

        if ($sort !== 'latest') {
            $params['sort'] = $sort;
        }

        if ($status !== '') {
            $params['status'] = $status;
        }

        if ($page > 1) {
            $params['page'] = $page;
        }

        return $params;
    }

    /**
     * @return array<string, int|string>
     */
    public static function leaderboardQueryParams(string $period, string $tab, int $page = 1): array
    {
        if ($tab === 'reputation') {
            return self::reputationTabParams($page);
        }

        return $period !== 'all_time' ? ['period' => $period] : [];
    }

    /**
     * @param  array<string, int|string>  $params
     */
    public static function pageUrl(string $basePath, array $params, int $page): string
    {
        $query = $params;
        unset($query['page']);

        if ($page > 1) {
            $query['page'] = $page;
        }

        $encoded = http_build_query($query);

        return $encoded === '' ? $basePath : "{$basePath}?{$encoded}";
    }

    /**
     * @return list<int|null>
     */
    public static function paginationWindow(int $currentPage, int $lastPage): array
    {
        if ($lastPage <= 1) {
            return [];
        }

        if ($lastPage <= 7) {
            return range(1, $lastPage);
        }

        return self::windowedPages($currentPage, $lastPage);
    }

    /**
     * @template TKey of array-key
     * @template TValue
     *
     * @param  LengthAwarePaginator<TKey, TValue>  $paginator
     * @param  array<string, int|string>  $queryParams
     * @return array<string, mixed>
     */
    public static function buildPagination(LengthAwarePaginator $paginator, string $basePath, array $queryParams): array
    {
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();

        return [
            'total' => $paginator->total(),
            'from' => $paginator->firstItem() ?? 0,
            'to' => $paginator->lastItem() ?? 0,
            'currentPage' => $currentPage,
            'lastPage' => $lastPage,
            'perPage' => $paginator->perPage(),
            'previousUrl' => $currentPage > 1 ? self::pageUrl($basePath, $queryParams, $currentPage - 1) : null,
            'nextUrl' => $currentPage < $lastPage ? self::pageUrl($basePath, $queryParams, $currentPage + 1) : null,
            'pages' => self::formatWindowPages($currentPage, $lastPage, $basePath, $queryParams),
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private static function reputationTabParams(int $page): array
    {
        $params = ['tab' => 'reputation'];

        if ($page > 1) {
            $params['page'] = $page;
        }

        return $params;
    }

    /**
     * @return list<int|null>
     */
    private static function windowedPages(int $currentPage, int $lastPage): array
    {
        $start = max(2, $currentPage - 1);
        $end = min($lastPage - 1, $currentPage + 1);
        $pages = [1];

        if ($start > 2) {
            $pages[] = null;
        }

        foreach (range($start, $end) as $number) {
            $pages[] = $number;
        }

        if ($end < $lastPage - 1) {
            $pages[] = null;
        }

        $pages[] = $lastPage;

        return $pages;
    }

    /**
     * @param  array<string, int|string>  $queryParams
     * @return list<array{page: ?int, url: ?string, current: bool}>
     */
    private static function formatWindowPages(int $currentPage, int $lastPage, string $basePath, array $queryParams): array
    {
        $entries = [];

        foreach (self::paginationWindow($currentPage, $lastPage) as $pageNumber) {
            $entries[] = [
                'page' => $pageNumber,
                'url' => $pageNumber !== null ? self::pageUrl($basePath, $queryParams, $pageNumber) : null,
                'current' => $pageNumber === $currentPage,
            ];
        }

        return $entries;
    }
}
