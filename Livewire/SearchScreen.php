<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Forum\Queries\GetForumChannelsQuery;
use Studeo\Forum\Queries\GetForumTagsQuery;
use Studeo\Forum\Queries\SearchForumThreadsQuery;
use Studeo\Forum\Screens;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumDiscoveryPresenter;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Public Forum keyword search screen with empty-query handling and strict noindex, nofollow SEO.
 */
final class SearchScreen extends Screen
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    public function submitSearch(): void
    {
        $this->q = trim($this->q);
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->q = '';
        $this->resetPage();
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.search-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.search.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(ForumSeoService::class)->forSearch($this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $term = trim($this->q);
        $channels = app(GetForumChannelsQuery::class)(false);
        $tags = app(GetForumTagsQuery::class)(18);
        $threads = app(SearchForumThreadsQuery::class)($term, 20, max(1, (int) $this->getPage()));
        $presenter = app(ForumDiscoveryPresenter::class);
        $queryParams = $term !== '' ? ['q' => $term] : [];

        return [
            'navigation' => app(ForumNavigation::class)->build('search', $term),
            'query' => $term,
            'hasQuery' => $term !== '',
            'feed' => $presenter->presentThreadPaginator($threads, $channels, $tags, Screens::pathFor('search'), $queryParams),
            'channels' => $presenter->presentChannels($channels),
            'tags' => $presenter->presentTags($tags),
        ];
    }
}
