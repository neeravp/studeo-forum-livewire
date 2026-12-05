<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Livewire\WithPagination;
use Studeo\Forum\Queries\GetUserBookmarksQuery;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumBookmarkPresenter;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\ForumLivewire\Support\ForumThreadInteractionHandler;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Authenticated screen listing paginated saved bookmarks across questions, answers, and comments.
 */
final class BookmarksScreen extends Screen
{
    use WithPagination;

    public ?string $actionError = null;

    public function removeBookmark(string $targetType, int $targetId): void
    {
        $this->actionError = app(ForumThreadInteractionHandler::class)->toggleReaction(
            $this->requireActorId(),
            $targetType,
            $targetId,
            'bookmark',
        );
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.bookmarks-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.bookmarks.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(ForumSeoService::class)->forScreen('bookmarks', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $paginator = app(GetUserBookmarksQuery::class)($actorId, 20, $this->currentPage());

        return [
            'navigation' => app(ForumNavigation::class)->build('bookmarks'),
            'bookmarks' => app(ForumBookmarkPresenter::class)->presentPaginator($paginator),
        ];
    }

    private function currentPage(): int
    {
        return max(1, (int) $this->getPage());
    }
}
