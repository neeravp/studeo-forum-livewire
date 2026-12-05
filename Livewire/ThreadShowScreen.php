<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Studeo\Forum\Models\ForumThread;
use Studeo\Forum\Queries\GetRelatedThreadsQuery;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumDiscoveryPresenter;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\ForumLivewire\Support\ForumSharePresenter;
use Studeo\ForumLivewire\Support\ForumThreadInteractionHandler;
use Studeo\ForumLivewire\Support\ForumThreadPresenter;
use Studeo\ForumLivewire\Support\ForumThreadStateHandler;
use Studeo\ForumLivewire\Support\ForumThreadViewRecorder;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Q&A thread detail screen with interactive votes/bookmarks, best answer, answer/comment CRUD, flagging, and share cards.
 */
final class ThreadShowScreen extends Screen
{
    public string $threadSlug = '';

    #[Url(as: 'answer_sort', except: 'votes')]
    public string $answerSort = 'votes';

    public bool $shareOpen = false;

    public string $shareTargetType = 'thread';

    public ?int $shareTargetId = null;

    public ?int $editingAnswerId = null;

    public ?string $actionError = null;

    private ?ForumThread $threadModel = null;

    private ?SeoMetaData $cachedSeo = null;

    public function mount(string $thread): void
    {
        $this->threadSlug = $thread;
        $this->answerSort = ForumThreadPresenter::normalizeAnswerSort($this->answerSort);
        $model = $this->resolveThread();

        if (app(ForumThreadViewRecorder::class)->recordOnce(request(), $model)) {
            $model->refresh();
        }
    }

    public function selectAnswerSort(string $sort): void
    {
        $this->answerSort = ForumThreadPresenter::normalizeAnswerSort($sort);
    }

    #[On('forum-open-share')]
    public function openShare(string $targetType = 'thread', ?int $targetId = null): void
    {
        $this->shareTargetType = ForumSharePresenter::normalizeTargetType($targetType);
        $this->shareTargetId = $targetId;
        $this->shareOpen = true;
    }

    public function closeShare(): void
    {
        $this->shareOpen = false;
        $this->shareTargetId = null;
    }

    #[On('forum-thread-mutated')]
    public function refreshThread(): void
    {
        $this->threadModel = null;
        $this->cachedSeo = null;
    }

    #[On('forum-answer-edit-closed')]
    public function closeAnswerEdit(): void
    {
        $this->editingAnswerId = null;
    }

    public function startEditAnswer(int $answerId): void
    {
        $this->actionError = null;
        $this->editingAnswerId = $answerId;
    }

    public function toggleReaction(string $targetType, int $targetId, string $reactionType): void
    {
        $this->actionError = app(ForumThreadInteractionHandler::class)->toggleReaction($this->requireActorId(), $targetType, $targetId, $reactionType);
        $this->refreshThread();
    }

    public function markBestAnswer(int $answerId): void
    {
        $this->actionError = app(ForumThreadInteractionHandler::class)->markBestAnswer($this->resolveThread(), $answerId, $this->requireActorId());
        $this->refreshThread();
    }

    public function unmarkBestAnswer(): void
    {
        $this->actionError = app(ForumThreadInteractionHandler::class)->unmarkBestAnswer($this->resolveThread(), $this->requireActorId());
        $this->refreshThread();
    }

    public function deleteAnswer(int $answerId): void
    {
        $this->actionError = app(ForumThreadInteractionHandler::class)->deleteAnswer($this->resolveThread(), $answerId, $this->requireActorId());
        $this->refreshThread();
    }

    public function deleteThread(): void
    {
        $result = app(ForumThreadInteractionHandler::class)->deleteThread($this->resolveThread(), $this->requireActorId(), 'thread.show');
        $this->applyOutcome($result);
    }

    public function toggleThreadState(string $control): void
    {
        $result = app(ForumThreadStateHandler::class)->toggle($this->resolveThread(), $control, $this->requireActorId(), 'thread.show');
        $this->applyOutcome($result);
    }

    /** @param array{redirect: ?string, error: ?string} $result */
    private function applyOutcome(array $result): void
    {
        if ($result['redirect'] !== null) {
            $this->redirect($result['redirect']);

            return;
        }

        $this->actionError = $result['error'];
        $this->refreshThread();
    }

    public function openFlag(string $targetType, int $targetId): void
    {
        $this->dispatch('forum-open-flag', targetType: $targetType, targetId: $targetId);
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.thread-show-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.thread.fallback_title');
    }

    protected function screenSeo(): SeoMetaData
    {
        if ($this->cachedSeo instanceof SeoMetaData) {
            return $this->cachedSeo;
        }

        return $this->cachedSeo = app(ForumSeoService::class)->forThread($this->resolveThread());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $thread = $this->resolveThread();
        $sort = ForumThreadPresenter::normalizeAnswerSort($this->answerSort);
        $viewerId = $this->actorId();
        $detail = app(ForumThreadInteractionHandler::class)->loadDetail($thread->slug, $sort, $viewerId);

        return [
            ...app(ForumThreadPresenter::class)->presentThread($detail, $thread, $sort, $viewerId),
            'navigation' => app(ForumNavigation::class)->build('thread.show'),
            'relatedThreads' => app(ForumDiscoveryPresenter::class)->presentCompactThreads(app(GetRelatedThreadsQuery::class)($thread, 4)),
            'shareOpen' => $this->shareOpen,
            'shareCard' => $this->resolveShareCard($thread),
        ];
    }

    private function resolveThread(): ForumThread
    {
        if ($this->threadModel instanceof ForumThread) {
            return $this->threadModel;
        }

        return $this->threadModel = app(ForumThreadInteractionHandler::class)->resolvePublicThread($this->threadSlug);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveShareCard(ForumThread $thread): ?array
    {
        if (! $this->shareOpen) {
            return null;
        }

        return app(ForumSharePresenter::class)->forTarget($thread, $this->shareTargetType, $this->shareTargetId, $this->screenSeo());
    }
}
