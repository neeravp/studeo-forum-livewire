<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View as ViewContract;
use Livewire\Attributes\Reactive;
use Livewire\Component;
use Studeo\Forum\Actions\CreateForumCommentAction;
use Studeo\Forum\Actions\DeleteForumCommentAction;
use Studeo\Forum\Actions\UpdateForumCommentAction;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Data\ForumCommentInput;
use Studeo\Forum\Exceptions\ForumException;
use Studeo\Forum\Models\ForumComment;
use Studeo\Forum\Rules\CommentRules;
use Studeo\ForumLivewire\Support\ForumThreadInteractionHandler;

/**
 * Flat comment list and inline CRUD controls for a root question or an answer.
 */
final class CommentSection extends Component
{
    public string $targetType = 'post';

    public int $targetId = 0;

    /**
     * @var list<array<string, mixed>>
     */
    #[Reactive]
    public array $comments = [];

    #[Reactive]
    public bool $canCreate = false;

    #[Reactive]
    public bool $isLocked = false;

    public bool $composerOpen = false;

    public string $newBody = '';

    public ?int $editingCommentId = null;

    public string $editBody = '';

    public ?string $actionError = null;

    public function openComposer(): void
    {
        $this->actionError = null;
        $this->composerOpen = true;
    }

    public function closeComposer(): void
    {
        $this->composerOpen = false;
        $this->newBody = '';
        $this->resetValidation('newBody');
    }

    public function createComment(): void
    {
        $this->actionError = null;
        $this->validate(['newBody' => CommentRules::rules()['body']]);
        $actorId = $this->requireActorId();

        try {
            app(CreateForumCommentAction::class)($this->buildCommentInput($actorId));
            $this->closeComposer();
            $this->dispatch('forum-thread-mutated');
        } catch (ForumException $exception) {
            $this->actionError = $exception->getMessage();
        }
    }

    public function startEdit(int $commentId, string $body): void
    {
        $this->actionError = null;
        $this->editingCommentId = $commentId;
        $this->editBody = $body;
    }

    public function cancelEdit(): void
    {
        $this->editingCommentId = null;
        $this->editBody = '';
        $this->resetValidation('editBody');
    }

    public function saveEdit(): void
    {
        $this->actionError = null;
        $this->validate(['editBody' => CommentRules::rules()['body']]);
        $comment = $this->findTargetComment($this->editingCommentId ?? 0);

        if (! $comment instanceof ForumComment) {
            $this->actionError = (string) __('forum-livewire::forum.thread.comment_not_found');

            return;
        }

        $this->persistEditedComment($comment);
    }

    public function deleteComment(int $commentId): void
    {
        $this->actionError = null;
        $comment = $this->findTargetComment($commentId);

        if (! $comment instanceof ForumComment) {
            $this->actionError = (string) __('forum-livewire::forum.thread.comment_not_found');

            return;
        }

        $this->performCommentDelete($comment);
    }

    public function toggleReaction(int $commentId, string $reactionType): void
    {
        $this->actionError = app(ForumThreadInteractionHandler::class)->toggleReaction(
            $this->requireActorId(),
            'comment',
            $commentId,
            $reactionType,
        );

        if ($this->actionError === null) {
            $this->dispatch('forum-thread-mutated');
        }
    }

    public function openShare(int $commentId): void
    {
        $this->dispatch('forum-open-share', targetType: 'comment', targetId: $commentId);
    }

    public function openFlag(int $commentId): void
    {
        $this->dispatch('forum-open-flag', targetType: 'comment', targetId: $commentId);
    }

    public function render(): ViewContract
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.comment-section';

        return app(ViewFactory::class)->make($viewName);
    }

    private function buildCommentInput(string $actorId): ForumCommentInput
    {
        return ForumCommentInput::fromValidated([
            'author_id' => $actorId,
            'body' => $this->newBody,
            'post_id' => $this->targetType === 'post' ? $this->targetId : null,
            'answer_id' => $this->targetType === 'answer' ? $this->targetId : null,
        ]);
    }

    private function findTargetComment(int $commentId): ?ForumComment
    {
        $column = $this->targetType === 'answer' ? 'answer_id' : 'post_id';

        return ForumComment::query()
            ->where($column, $this->targetId)
            ->find($commentId);
    }

    private function persistEditedComment(ForumComment $comment): void
    {
        try {
            app(UpdateForumCommentAction::class)($comment, $this->editBody, $this->requireActorId());
            $this->cancelEdit();
            $this->dispatch('forum-thread-mutated');
        } catch (ForumException $exception) {
            $this->actionError = $exception->getMessage();
        }
    }

    private function performCommentDelete(ForumComment $comment): void
    {
        try {
            app(DeleteForumCommentAction::class)($comment, $this->requireActorId());
            $this->dispatch('forum-thread-mutated');
        } catch (ForumException $exception) {
            $this->actionError = $exception->getMessage();
        }
    }

    private function requireActorId(): string
    {
        $actorId = app(ForumActorResolver::class)->resolveActorId();

        if ($actorId === null) {
            abort(401);
        }

        return $actorId;
    }
}
