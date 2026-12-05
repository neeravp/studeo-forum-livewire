<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Studeo\Forum\Data\ForumChannelData;
use Studeo\Forum\Data\ForumTagData;
use Studeo\Forum\Screens;

/**
 * Projects managed channels (including disabled) and paginated tags into scalar arrays with per-row abilities.
 */
final class ForumTaxonomyPresenter
{
    public function __construct(private readonly ForumManagementAbilities $abilities) {}

    /**
     * @param  Collection<int, ForumChannelData>  $channels
     * @return list<array<string, mixed>>
     */
    public function presentChannels(Collection $channels, string $actorId): array
    {
        return array_values($channels
            ->filter(static fn (ForumChannelData $channel): bool => $channel->id !== null)
            ->map(fn (ForumChannelData $channel): array => $this->presentChannel($channel, $actorId))
            ->all());
    }

    /**
     * @param  Collection<int, ForumTagData>  $tags
     * @return array<string, mixed>
     */
    public function presentPaginatedTags(Collection $tags, int $page, int $perPage, string $actorId): array
    {
        $total = $tags->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min(max(1, $page), $lastPage);
        /** @var Collection<int, ForumTagData> $slice */
        $slice = $tags->forPage($currentPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $currentPage,
            ['path' => Screens::pathFor('tags.manage')],
        );

        return [
            'items' => array_values($slice->map(fn (ForumTagData $tag): array => $this->presentTag($tag, $actorId))->all()),
            'pagination' => ForumListingQuery::buildPagination($paginator, Screens::pathFor('tags.manage'), []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentChannel(ForumChannelData $channel, string $actorId): array
    {
        $id = (int) $channel->id;
        $slug = (string) $channel->slug;

        return [
            'id' => $id,
            'name' => $channel->name,
            'slug' => $slug,
            'description' => $channel->description,
            'order' => $channel->order,
            'threadsCount' => $channel->threads_count,
            'isPinned' => $channel->is_pinned,
            'isEnabled' => $channel->is_enabled,
            'url' => $this->channelUrl($channel->is_enabled, $slug),
            ...$this->abilities->channelPermissions($actorId, $id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentTag(ForumTagData $tag, string $actorId): array
    {
        return [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'threadsCount' => $tag->threads_count,
            'url' => Screens::pathFor('tag', ['tag' => $tag->slug]),
            ...$this->abilities->tagPermissions($actorId, $tag->id),
        ];
    }

    private function channelUrl(bool $isEnabled, string $slug): ?string
    {
        return $isEnabled && $slug !== '' ? Screens::pathFor('channel', ['channel' => $slug]) : null;
    }
}
