<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Forum\Data\ForumChannelData;
use Studeo\Forum\Data\ForumTagData;
use Studeo\Forum\Models\ForumChannel;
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
 * Channel-scoped Forum thread listing screen with sort/status filtering and breadcrumb SEO metadata.
 */
final class ChannelScreen extends Screen
{
    use WithPagination;

    public string $channelSlug = '';

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    #[Url(except: '')]
    public string $status = '';

    private ?ForumChannel $channelModel = null;

    public function mount(string $channel): void
    {
        $this->channelSlug = $channel;
        $this->resolveChannel();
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
        $viewName = 'forum-livewire::livewire.channel-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.channel.fallback_title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(ForumSeoService::class)->forChannel(
            channel: $this->resolveChannel(),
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
        $channel = $this->resolveChannel();
        $sort = ForumListingQuery::normalizeSort($this->sort);
        $status = ForumListingQuery::normalizeStatus($this->status);
        $channels = app(GetForumChannelsQuery::class)(false);
        $tags = app(GetForumTagsQuery::class)(18);
        $presenter = app(ForumDiscoveryPresenter::class);

        return [
            'navigation' => app(ForumNavigation::class)->build('channel'),
            'channel' => ['name' => $channel->name, 'slug' => $channel->slug, 'description' => $channel->description, 'isPinned' => $channel->is_pinned],
            'filters' => ['sort' => $sort, 'status' => $status, 'hasActive' => $this->hasActiveFilters($sort, $status)],
            'feed' => $this->buildFeed($channel, $channels, $tags, $sort, $status, $presenter),
            'channels' => $presenter->presentChannels($channels, $channel->slug),
            'tags' => $presenter->presentTags($tags),
        ];
    }

    /**
     * @param  Collection<int, ForumChannelData>  $channels
     * @param  Collection<int, ForumTagData>  $tags
     * @return array<string, mixed>
     */
    private function buildFeed(
        ForumChannel $channel,
        Collection $channels,
        Collection $tags,
        string $sort,
        string $status,
        ForumDiscoveryPresenter $presenter,
    ): array {
        $threads = app(GetChannelThreadsQuery::class)($channel->id, null, $status !== '' ? $status : null, $sort, 20, $this->currentPage());
        $basePath = Screens::pathFor('channel', ['channel' => $channel->slug]);

        return $presenter->presentThreadPaginator($threads, $channels, $tags, $basePath, ForumListingQuery::listingQueryParams($sort, $status));
    }

    private function hasActiveFilters(string $sort, string $status): bool
    {
        return $sort !== 'latest' || $status !== '';
    }

    private function resolveChannel(): ForumChannel
    {
        if ($this->channelModel instanceof ForumChannel) {
            return $this->channelModel;
        }

        $channel = ForumChannel::query()->enabled()->where('slug', $this->channelSlug)->first();

        if (! $channel instanceof ForumChannel) {
            abort(404);
        }

        return $this->channelModel = $channel;
    }

    private function currentPage(): int
    {
        return max(1, (int) $this->getPage());
    }
}
