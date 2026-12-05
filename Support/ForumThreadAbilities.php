<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Enums\ForumAbility;
use Studeo\Forum\Services\ForumGuestAccessService;

/**
 * Evaluates per-actor Q&A interaction abilities while enforcing guest read-only and self-vote rules.
 */
final class ForumThreadAbilities
{
    /**
     * @var list<ForumAbility>
     */
    private const array IMAGE_ABILITIES = [
        ForumAbility::ThreadCreate,
        ForumAbility::ThreadUpdate,
        ForumAbility::AnswerCreate,
        ForumAbility::AnswerUpdate,
    ];

    public function __construct(
        private readonly Container $container,
        private readonly ForumGuestAccessService $guestAccess,
    ) {}

    /**
     * @return array{canEdit: bool, canDelete: bool, canAnswer: bool, canUploadImages: bool, canMarkBestAnswer: bool, canPin: bool, canLock: bool, canEnable: bool}
     */
    public function forThread(int $threadId, string $questionAuthorId, bool $isLocked, ?string $viewerId): array
    {
        return [
            'canEdit' => $this->canUpdateWhenOpen($viewerId, ForumAbility::ThreadUpdate, $threadId, $isLocked),
            'canDelete' => $this->allows($viewerId, ForumAbility::ThreadDelete, $threadId),
            'canAnswer' => $this->canUpdateWhenOpen($viewerId, ForumAbility::AnswerCreate, $threadId, $isLocked),
            'canUploadImages' => $this->canUploadImages($viewerId),
            'canMarkBestAnswer' => $this->canAcceptBestAnswer($threadId, $questionAuthorId, $viewerId),
            ...$this->forThreadControls($threadId, $viewerId),
        ];
    }

    /**
     * @return array{canPin: bool, canLock: bool, canEnable: bool}
     */
    public function forThreadControls(int $threadId, ?string $viewerId): array
    {
        return [
            'canPin' => $this->allows($viewerId, ForumAbility::ThreadPin, $threadId),
            'canLock' => $this->allows($viewerId, ForumAbility::ThreadLock, $threadId),
            'canEnable' => $this->allows($viewerId, ForumAbility::ThreadEnable, $threadId),
        ];
    }

    /**
     * @return array{canVote: bool, canBookmark: bool, canComment: bool, canFlag: bool}
     */
    public function forQuestion(int $postId, string $authorId, bool $isLocked, ?string $viewerId): array
    {
        return [
            'canVote' => $this->canVoteTarget($viewerId, $authorId, ForumAbility::PostReact, $postId),
            'canBookmark' => $this->canBookmarkTarget($viewerId, ForumAbility::PostReact, $postId),
            'canComment' => $this->canUpdateWhenOpen($viewerId, ForumAbility::CommentCreate, $postId, $isLocked),
            'canFlag' => $this->allows($viewerId, ForumAbility::PostFlag, $postId),
        ];
    }

    /**
     * @return array{canVote: bool, canBookmark: bool, canEdit: bool, canDelete: bool, canComment: bool, canFlag: bool, canMarkBestAnswer: bool}
     */
    public function forAnswer(
        int $answerId,
        string $authorId,
        int $threadId,
        string $questionAuthorId,
        bool $isLocked,
        ?string $viewerId,
    ): array {
        return [
            'canVote' => $this->canVoteTarget($viewerId, $authorId, ForumAbility::AnswerReact, $answerId),
            'canBookmark' => $this->canBookmarkTarget($viewerId, ForumAbility::AnswerReact, $answerId),
            'canEdit' => $this->canUpdateWhenOpen($viewerId, ForumAbility::AnswerUpdate, $answerId, $isLocked),
            'canDelete' => $this->allows($viewerId, ForumAbility::AnswerDelete, $answerId),
            'canComment' => $this->canUpdateWhenOpen($viewerId, ForumAbility::CommentCreate, $answerId, $isLocked),
            'canFlag' => $this->allows($viewerId, ForumAbility::AnswerFlag, $answerId),
            'canMarkBestAnswer' => $this->canAcceptBestAnswer($threadId, $questionAuthorId, $viewerId),
        ];
    }

    /**
     * @return array{canVote: bool, canBookmark: bool, canEdit: bool, canDelete: bool, canFlag: bool}
     */
    public function forComment(int $commentId, string $authorId, bool $isLocked, ?string $viewerId): array
    {
        return [
            'canVote' => $this->canVoteTarget($viewerId, $authorId, ForumAbility::CommentReact, $commentId),
            'canBookmark' => $this->canBookmarkTarget($viewerId, ForumAbility::CommentReact, $commentId),
            'canEdit' => $this->canUpdateWhenOpen($viewerId, ForumAbility::CommentUpdate, $commentId, $isLocked),
            'canDelete' => $this->allows($viewerId, ForumAbility::CommentDelete, $commentId),
            'canFlag' => $this->allows($viewerId, ForumAbility::CommentFlag, $commentId),
        ];
    }

    public function canUploadImages(?string $viewerId): bool
    {
        return $this->hasViewer($viewerId) && $this->imagesEnabled() && $this->allowsAnyImageAbility($viewerId);
    }

    private function canVoteTarget(?string $viewerId, string $authorId, ForumAbility $ability, int $subject): bool
    {
        return $this->guestAccess->canVote($viewerId) && $viewerId !== $authorId && $this->allows($viewerId, $ability, $subject);
    }

    private function canBookmarkTarget(?string $viewerId, ForumAbility $ability, int $subject): bool
    {
        return $this->guestAccess->canBookmark($viewerId) && $this->allows($viewerId, $ability, $subject);
    }

    private function canUpdateWhenOpen(?string $viewerId, ForumAbility $ability, int $subject, bool $isLocked): bool
    {
        return ! $isLocked && $this->allows($viewerId, $ability, $subject);
    }

    private function canAcceptBestAnswer(int $threadId, string $questionAuthorId, ?string $viewerId): bool
    {
        return $this->hasViewer($viewerId) && $viewerId === $questionAuthorId && $this->allows($viewerId, ForumAbility::ThreadUpdate, $threadId);
    }

    private function allows(?string $viewerId, ForumAbility $ability, ?int $subject = null): bool
    {
        if (! $this->hasViewer($viewerId)) {
            return false;
        }

        return $this->authorizer()->allows(new ForumAuthorizationContext($viewerId, $ability, $subject));
    }

    private function allowsAnyImageAbility(string $viewerId): bool
    {
        foreach (self::IMAGE_ABILITIES as $ability) {
            if ($this->allows($viewerId, $ability)) {
                return true;
            }
        }

        return false;
    }

    private function imagesEnabled(): bool
    {
        return (bool) config('forum.images.enabled', true);
    }

    /**
     * @phpstan-assert-if-true non-empty-string $viewerId
     */
    private function hasViewer(?string $viewerId): bool
    {
        return $viewerId !== null && trim($viewerId) !== '';
    }

    private function authorizer(): ForumAuthorizer
    {
        /** @var ForumAuthorizer $authorizer */
        $authorizer = $this->container->make(ForumAuthorizer::class);

        return $authorizer;
    }
}
