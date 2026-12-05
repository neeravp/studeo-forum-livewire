<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Studeo\Forum\Actions\DeleteForumAnswerAction;
use Studeo\Forum\Actions\DeleteForumThreadAction;
use Studeo\Forum\Actions\MarkBestAnswerAction;
use Studeo\Forum\Actions\ToggleForumReactionAction;
use Studeo\Forum\Actions\UnmarkBestAnswerAction;
use Studeo\Forum\Data\ForumReactionInput;
use Studeo\Forum\Data\ForumThreadDetailData;
use Studeo\Forum\Exceptions\ForumException;
use Studeo\Forum\Models\ForumAnswer;
use Studeo\Forum\Models\ForumThread;
use Studeo\Forum\Queries\GetThreadBySlugQuery;

/**
 * Executes Q&A thread detail loading, reaction, best-answer, and deletion actions cleanly.
 */
final class ForumThreadInteractionHandler
{
    public function __construct(
        private readonly GetThreadBySlugQuery $threadBySlug,
        private readonly ToggleForumReactionAction $toggleReaction,
        private readonly MarkBestAnswerAction $markBestAnswer,
        private readonly UnmarkBestAnswerAction $unmarkBestAnswer,
        private readonly DeleteForumAnswerAction $deleteAnswer,
        private readonly DeleteForumThreadAction $deleteThread,
        private readonly ForumThreadFormSupport $formSupport,
    ) {}

    public function resolvePublicThread(string $slug): ForumThread
    {
        $thread = ForumThread::query()
            ->publiclyVisible()
            ->with(['channel', 'tags', 'post', 'answers'])
            ->where('slug', $slug)
            ->first();

        if (! $thread instanceof ForumThread) {
            abort(404);
        }

        return $thread;
    }

    public function loadDetail(string $slug, string $sort, ?string $viewerId): ForumThreadDetailData
    {
        $detail = ($this->threadBySlug)($slug, $viewerId, $sort);

        if (! $detail instanceof ForumThreadDetailData) {
            abort(404);
        }

        return $detail;
    }

    public function toggleReaction(string $actorId, string $targetType, int $targetId, string $reactionType): ?string
    {
        try {
            ($this->toggleReaction)(ForumReactionInput::fromValidated([
                'user_id' => $actorId,
                'reactable_type' => $targetType,
                'reactable_id' => $targetId,
                'type' => $reactionType,
            ]));

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    public function markBestAnswer(ForumThread $thread, int $answerId, string $actorId): ?string
    {
        $answer = ForumAnswer::query()->where('thread_id', $thread->id)->find($answerId);

        if (! $answer instanceof ForumAnswer) {
            return (string) __('forum-livewire::forum.thread.answer_not_found');
        }

        try {
            ($this->markBestAnswer)($thread, $answer, $actorId);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    public function unmarkBestAnswer(ForumThread $thread, string $actorId): ?string
    {
        try {
            ($this->unmarkBestAnswer)($thread, $actorId);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    public function deleteAnswer(ForumThread $thread, int $answerId, string $actorId): ?string
    {
        $answer = ForumAnswer::query()->where('thread_id', $thread->id)->find($answerId);

        if (! $answer instanceof ForumAnswer) {
            return (string) __('forum-livewire::forum.thread.answer_not_found');
        }

        try {
            ($this->deleteAnswer)($answer, $actorId);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    /**
     * @return array{redirect: ?string, error: ?string}
     */
    public function deleteThread(ForumThread $thread, string $actorId, string $screenKey): array
    {
        try {
            ($this->deleteThread)($thread, $actorId);

            return [
                'redirect' => $this->formSupport->redirectAfterDestroy($screenKey),
                'error' => null,
            ];
        } catch (ForumException $exception) {
            return [
                'redirect' => null,
                'error' => $exception->getMessage(),
            ];
        }
    }
}
