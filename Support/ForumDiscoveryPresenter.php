<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Studeo\Forum\Data\ForumAuthorData;
use Studeo\Forum\Data\ForumChannelData;
use Studeo\Forum\Data\ForumTagData;
use Studeo\Forum\Data\ForumThreadData;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Screens;

/**
 * Projects public Forum discovery DTOs into plain scalar arrays safe for Livewire and Blade views.
 */
final class ForumDiscoveryPresenter
{
    /**
     * @param  LengthAwarePaginator<int, ForumThreadData>  $paginator
     * @param  Collection<int, ForumChannelData>  $channels
     * @param  Collection<int, ForumTagData>  $tags
     * @param  array<string, int|string>  $queryParams
     * @return array<string, mixed>
     */
    public function presentThreadPaginator(
        LengthAwarePaginator $paginator,
        Collection $channels,
        Collection $tags,
        string $basePath,
        array $queryParams,
    ): array {
        /** @var list<ForumThreadData> $threads */
        $threads = array_values($paginator->items());
        $channelSlugs = $this->channelSlugMap($channels);
        $tagSlugs = $this->resolveTagSlugs($threads, $tags);

        return [
            'items' => array_map(
                fn (ForumThreadData $thread): array => $this->presentThread($thread, $channelSlugs, $tagSlugs),
                $threads,
            ),
            'pagination' => ForumListingQuery::buildPagination($paginator, $basePath, $queryParams),
        ];
    }

    /**
     * @param  Collection<int, ForumChannelData>  $channels
     * @return list<array<string, mixed>>
     */
    public function presentChannels(Collection $channels, ?string $activeSlug = null): array
    {
        return array_values($channels->map(static function (ForumChannelData $channel) use ($activeSlug): array {
            $slug = (string) $channel->slug;

            return [
                'id' => $channel->id,
                'name' => $channel->name,
                'slug' => $slug,
                'description' => $channel->description,
                'threadsCount' => $channel->threads_count,
                'isPinned' => $channel->is_pinned,
                'active' => $activeSlug !== null && $slug === $activeSlug,
                'url' => Screens::pathFor('channel', ['channel' => $slug]),
            ];
        })->all());
    }

    /**
     * @param  Collection<int, ForumTagData>  $tags
     * @return list<array<string, mixed>>
     */
    public function presentTags(Collection $tags, ?string $activeSlug = null): array
    {
        return array_values($tags->map(static fn (ForumTagData $tag): array => [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
            'threadsCount' => $tag->threads_count,
            'active' => $activeSlug !== null && $tag->slug === $activeSlug,
            'url' => Screens::pathFor('tag', ['tag' => $tag->slug]),
        ])->all());
    }

    /**
     * @param  Collection<int, ForumThreadData>  $threads
     * @return list<array<string, mixed>>
     */
    public function presentCompactThreads(Collection $threads): array
    {
        return array_values($threads->map(static fn (ForumThreadData $thread): array => [
            'id' => $thread->id,
            'title' => $thread->title,
            'url' => Screens::pathFor('thread.show', ['thread' => (string) $thread->slug]),
            'likesCount' => $thread->likes_count,
            'answersCount' => $thread->answers_count,
            'isSolved' => $thread->best_answer_id !== null,
            'channelName' => $thread->channel_name,
        ])->all());
    }

    /**
     * @return array{name: string, username: ?string, avatarUrl: ?string}
     */
    public function presentAuthor(?ForumAuthorData $author): array
    {
        if (! $author instanceof ForumAuthorData) {
            return [
                'name' => (string) __('forum-livewire::forum.author.fallback'),
                'username' => null,
                'avatarUrl' => null,
            ];
        }

        return [
            'name' => $author->name,
            'username' => $author->username,
            'avatarUrl' => $author->avatar_url,
        ];
    }

    /**
     * @param  array<int, string>  $channelSlugs
     * @param  array<string, string>  $tagSlugs
     * @return array<string, mixed>
     */
    private function presentThread(ForumThreadData $thread, array $channelSlugs, array $tagSlugs): array
    {
        $slug = (string) $thread->slug;
        $channelSlug = $channelSlugs[$thread->channel_id] ?? null;

        return [
            'id' => $thread->id,
            'title' => $thread->title,
            'slug' => $slug,
            'url' => Screens::pathFor('thread.show', ['thread' => $slug]),
            'channelName' => $thread->channel_name,
            'channelUrl' => $channelSlug !== null ? Screens::pathFor('channel', ['channel' => $channelSlug]) : null,
            'excerpt' => $this->plainExcerpt($thread->body_html, $thread->body),
            'isPinned' => $thread->is_pinned,
            'isLocked' => $thread->is_locked,
            'isSolved' => $thread->best_answer_id !== null,
            'likesCount' => $thread->likes_count,
            'answersCount' => $thread->answers_count,
            'viewsCount' => $thread->views_count,
            'createdAtHuman' => $this->formatHumanDate($thread->created_at),
            'createdAtIso' => $this->formatIsoDate($thread->created_at),
            'tags' => $this->presentThreadTags($thread->tags, $tagSlugs),
            'author' => $this->presentAuthor($thread->author),
        ];
    }

    /**
     * @param  array<int, string>  $names
     * @param  array<string, string>  $tagSlugs
     * @return list<array{name: string, slug: string, url: string}>
     */
    private function presentThreadTags(array $names, array $tagSlugs): array
    {
        $items = [];

        foreach ($names as $name) {
            $slug = $tagSlugs[$name] ?? Str::slug($name);

            if ($slug === '') {
                continue;
            }

            $items[] = [
                'name' => $name,
                'slug' => $slug,
                'url' => Screens::pathFor('tag', ['tag' => $slug]),
            ];
        }

        return $items;
    }

    /**
     * @param  Collection<int, ForumChannelData>  $channels
     * @return array<int, string>
     */
    private function channelSlugMap(Collection $channels): array
    {
        $map = [];

        foreach ($channels as $channel) {
            if ($channel->id !== null && is_string($channel->slug) && $channel->slug !== '') {
                $map[$channel->id] = $channel->slug;
            }
        }

        return $map;
    }

    /**
     * @param  list<ForumThreadData>  $threads
     * @param  Collection<int, ForumTagData>  $tags
     * @return array<string, string>
     */
    private function resolveTagSlugs(array $threads, Collection $tags): array
    {
        $map = [];

        foreach ($tags as $tag) {
            $map[$tag->name] = $tag->slug;
        }

        $missing = $this->missingTagNames($threads, $map);

        if ($missing === []) {
            return $map;
        }

        /** @var array<string, string> $lookedUp */
        $lookedUp = ForumTag::query()->whereIn('name', $missing)->pluck('slug', 'name')->all();

        return [...$map, ...$lookedUp];
    }

    /**
     * @param  list<ForumThreadData>  $threads
     * @param  array<string, string>  $known
     * @return list<string>
     */
    private function missingTagNames(array $threads, array $known): array
    {
        $missing = [];

        foreach ($threads as $thread) {
            foreach ($thread->tags as $tagName) {
                if (! isset($known[$tagName])) {
                    $missing[] = $tagName;
                }
            }
        }

        return array_values(array_unique($missing));
    }

    private function plainExcerpt(string $bodyHtml, string $body): string
    {
        $source = $bodyHtml !== '' ? $bodyHtml : $body;
        $plain = html_entity_decode(strip_tags($source), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $collapsed = trim((string) preg_replace('/\s+/u', ' ', $plain));

        return Str::limit($collapsed, 180);
    }

    public function formatHumanDate(CarbonInterface|string|null $value): string
    {
        $carbon = $this->parseDate($value);

        return $carbon instanceof CarbonInterface ? $carbon->diffForHumans() : '';
    }

    public function formatIsoDate(CarbonInterface|string|null $value): string
    {
        $carbon = $this->parseDate($value);

        return $carbon instanceof CarbonInterface ? $carbon->toIso8601String() : '';
    }

    private function parseDate(CarbonInterface|string|null $value): ?CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return Carbon::parse($value);
        }

        return null;
    }
}
