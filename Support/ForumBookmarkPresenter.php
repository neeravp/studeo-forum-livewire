<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Studeo\Forum\Data\ForumBookmarkData;
use Studeo\Forum\Screens;

/**
 * Projects paginated user bookmark DTOs into plain scalar arrays with deep-link URLs.
 */
final class ForumBookmarkPresenter
{
    public function __construct(
        private readonly ForumDiscoveryPresenter $discovery,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, ForumBookmarkData>  $paginator
     * @return array<string, mixed>
     */
    public function presentPaginator(LengthAwarePaginator $paginator): array
    {
        /** @var list<ForumBookmarkData> $items */
        $items = array_values($paginator->items());

        return [
            'items' => array_map($this->presentBookmark(...), $items),
            'pagination' => ForumListingQuery::buildPagination($paginator, Screens::pathFor('bookmarks'), []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentBookmark(ForumBookmarkData $bookmark): array
    {
        return [
            'reactionId' => $bookmark->reaction_id,
            'targetType' => $bookmark->reactable_type,
            'targetId' => $bookmark->reactable_id,
            'targetLabel' => $this->targetLabel($bookmark->reactable_type),
            'threadId' => $bookmark->thread_id,
            'threadTitle' => $bookmark->thread_title,
            'threadSlug' => $bookmark->thread_slug,
            'url' => $this->deepLinkUrl($bookmark),
            'bodyHtml' => $bookmark->body_html,
            'bookmarkedAtHuman' => $this->discovery->formatHumanDate($bookmark->bookmarked_at),
            'bookmarkedAtIso' => $this->discovery->formatIsoDate($bookmark->bookmarked_at),
            'author' => $this->discovery->presentAuthor($bookmark->author),
        ];
    }

    private function targetLabel(string $type): string
    {
        return match ($type) {
            'answer' => (string) __('forum-livewire::forum.bookmarks.types.answer'),
            'comment' => (string) __('forum-livewire::forum.bookmarks.types.comment'),
            default => (string) __('forum-livewire::forum.bookmarks.types.post'),
        };
    }

    private function deepLinkUrl(ForumBookmarkData $bookmark): string
    {
        $base = Screens::pathFor('thread.show', ['thread' => $bookmark->thread_slug]);

        return match ($bookmark->reactable_type) {
            'answer' => "{$base}#answer-{$bookmark->reactable_id}",
            'comment' => "{$base}#comment-{$bookmark->reactable_id}",
            default => $base,
        };
    }
}
