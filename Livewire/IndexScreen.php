<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Forum\Queries\GetChannelThreadsQuery;
use Studeo\Forum\Queries\GetForumChannelsQuery;
use Studeo\Forum\Queries\GetForumTagsQuery;
use Studeo\Forum\Queries\GetPopularThreadsQuery;
use Studeo\Forum\Queries\GetTrendingThreadsQuery;
use Studeo\Forum\Screens;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumDiscoveryPresenter;
use Studeo\ForumLivewire\Support\ForumListingQuery;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Public Forum discovery index screen showing filtered questions, channels, tags, and trending/popular sidebars.
 */
final class IndexScreen extends Screen
{
    use WithPagination;

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    #[Url(except: '')]
    public string $status = '';

    public function selectSort(string $sort): void
    {
        $this->sort = ForumListingQuery::normalizeSort($sort);
        $this->resetPage();
    }

    public function selectStatus(string $status): void
    {
        $this->status = ForumListingQuery::normalizeStatus($status);
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->sort = 'latest';
        $this->status = '';
        $this->resetPage();
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.index-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.index.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(ForumSeoService::class)->forIndex(
            query: $this->seoQueryParams(),
            title: $this->screenTitle(),
            description: (string) __('forum-livewire::forum.index.subtitle'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $sort = ForumListingQuery::normalizeSort($this->sort);
        $status = ForumListingQuery::normalizeStatus($this->status);
        $channels = app(GetForumChannelsQuery::class)(false);
        $tags = app(GetForumTagsQuery::class)(18);
        $threads = app(GetChannelThreadsQuery::class)(null, null, $this->queryStatus($status), $sort, 20, $this->currentPage());
        $presenter = app(ForumDiscoveryPresenter::class);

        return [
            'navigation' => app(ForumNavigation::class)->build('index'),
            'filters' => ['sort' => $sort, 'status' => $status, 'hasActive' => $this->hasActiveFilters($sort, $status)],
            'feed' => $presenter->presentThreadPaginator($threads, $channels, $tags, Screens::pathFor('index'), $this->listingParams($sort, $status)),
            'channels' => $presenter->presentChannels($channels),
            'tags' => $presenter->presentTags($tags),
            'trending' => $presenter->presentCompactThreads(app(GetTrendingThreadsQuery::class)(5)),
            'popular' => $presenter->presentCompactThreads(app(GetPopularThreadsQuery::class)(5)),
        ];
    }

    private function hasActiveFilters(string $sort, string $status): bool
    {
        return $sort !== 'latest' || $status !== '';
    }

    private function queryStatus(string $status): ?string
    {
        return $status !== '' ? $status : null;
    }

    private function currentPage(): int
    {
        return max(1, (int) $this->getPage());
    }

    /**
     * @return array<string, int|string>
     */
    private function listingParams(string $sort, string $status): array
    {
        return ForumListingQuery::listingQueryParams($sort, $status);
    }

    /**
     * @return array<string, int|string>
     */
    private function seoQueryParams(): array
    {
        return ForumListingQuery::listingQueryParams(
            ForumListingQuery::normalizeSort($this->sort),
            ForumListingQuery::normalizeStatus($this->status),
            $this->currentPage(),
        );
    }
}
