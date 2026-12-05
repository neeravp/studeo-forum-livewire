<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Forum\Data\ForumChannelData;
use Studeo\Forum\Data\ForumTagData;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Queries\GetChannelThreadsQuery;
use Studeo\Forum\Queries\GetForumChannelsQuery;
use Studeo\Forum\Queries\GetForumTagsQuery;
use Studeo\Forum\Screens;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumDiscoveryPresenter;
use Studeo\ForumLivewire\Support\ForumListingQuery;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Tag-scoped Forum thread listing screen with sort/status filtering and breadcrumb SEO metadata.
 */
final class TagScreen extends Screen
{
    use WithPagination;

    public string $tagSlug = '';

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    #[Url(except: '')]
    public string $status = '';

    private ?ForumTag $tagModel = null;

    public function mount(string $tag): void
    {
        $this->tagSlug = $tag;
        $this->resolveTag();
    }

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
        $viewName = 'forum-livewire::livewire.tag-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.tag.fallback_title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(ForumSeoService::class)->forTag(
            tag: $this->resolveTag(),
            query: ForumListingQuery::listingQueryParams(
                ForumListingQuery::normalizeSort($this->sort),
                ForumListingQuery::normalizeStatus($this->status),
                $this->currentPage(),
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $tag = $this->resolveTag();
        $sort = ForumListingQuery::normalizeSort($this->sort);
        $status = ForumListingQuery::normalizeStatus($this->status);
        $channels = app(GetForumChannelsQuery::class)(false);
        $tags = app(GetForumTagsQuery::class)(18);
        $presenter = app(ForumDiscoveryPresenter::class);

        return [
            'navigation' => app(ForumNavigation::class)->build('tag'),
            'tag' => ['name' => $tag->name, 'slug' => $tag->slug],
            'filters' => ['sort' => $sort, 'status' => $status, 'hasActive' => $this->hasActiveFilters($sort, $status)],
            'feed' => $this->buildFeed($tag, $channels, $tags, $sort, $status, $presenter),
            'channels' => $presenter->presentChannels($channels),
            'tags' => $presenter->presentTags($tags, $tag->slug),
        ];
    }

    /**
     * @param  Collection<int, ForumChannelData>  $channels
     * @param  Collection<int, ForumTagData>  $tags
     * @return array<string, mixed>
     */
    private function buildFeed(
        ForumTag $tag,
        Collection $channels,
        Collection $tags,
        string $sort,
        string $status,
        ForumDiscoveryPresenter $presenter,
    ): array {
        $threads = app(GetChannelThreadsQuery::class)(null, $tag->slug, $status !== '' ? $status : null, $sort, 20, $this->currentPage());
        $basePath = Screens::pathFor('tag', ['tag' => $tag->slug]);

        return $presenter->presentThreadPaginator($threads, $channels, $tags, $basePath, ForumListingQuery::listingQueryParams($sort, $status));
    }

    private function hasActiveFilters(string $sort, string $status): bool
    {
        return $sort !== 'latest' || $status !== '';
    }

    private function resolveTag(): ForumTag
    {
        if ($this->tagModel instanceof ForumTag) {
            return $this->tagModel;
        }

        $tag = ForumTag::query()->where('slug', $this->tagSlug)->first();

        if (! $tag instanceof ForumTag) {
            abort(404);
        }

        return $this->tagModel = $tag;
    }

    private function currentPage(): int
    {
        return max(1, (int) $this->getPage());
    }
}
