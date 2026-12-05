<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\ValidationException;
use Studeo\Forum\Actions\ModerateForumContentAction;
use Studeo\Forum\Actions\SuspendForumUserAction;
use Studeo\Forum\Actions\UnsuspendForumUserAction;
use Studeo\Forum\Enums\ForumPostStatus;
use Studeo\Forum\Exceptions\ForumException;
use Studeo\Forum\Models\ForumAnswer;
use Studeo\Forum\Models\ForumComment;
use Studeo\Forum\Models\ForumPost;
use Studeo\Forum\Rules\SuspensionRules;

/**
 * Executes moderation status transitions and user suspension lifecycle actions via fresh container bindings.
 */
final class ForumModerationHandler
{
    public function __construct(
        private readonly Container $container,
        private readonly ValidationFactory $validator,
    ) {}

    public function moderate(string $contentType, int $contentId, string $statusValue, string $actorId): ?string
    {
        $status = ForumPostStatus::tryFrom($statusValue);
        $target = $this->resolveTarget($contentType, $contentId);

        if ($this->isInvalidModerationTarget($status, $target)) {
            return (string) __('forum-livewire::forum.moderation.target_not_found');
        }

        /** @var ForumPostStatus $status */
        /** @var ForumPost|ForumAnswer|ForumComment $target */
        return $this->runModerate($target, $status, $actorId);
    }

    public function suspendValidated(string $userId, string $reason, string $until, string $actorId): ?string
    {
        $validated = $this->validateSuspensionInput($userId, $reason, $until);
        $resolvedUntil = is_string($validated['suspendedUntil'] ?? null) ? $validated['suspendedUntil'] : null;

        return $this->suspend(
            (string) $validated['suspendUserId'],
            (string) $validated['suspendReason'],
            $resolvedUntil,
            $actorId,
        );
    }

    public function suspend(string $userId, string $reason, ?string $until, string $actorId): ?string
    {
        /** @var SuspendForumUserAction $action */
        $action = $this->container->make(SuspendForumUserAction::class);

        try {
            $action($userId, $reason, $actorId, $until);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    public function unsuspend(string $userId, string $actorId): ?string
    {
        /** @var UnsuspendForumUserAction $action */
        $action = $this->container->make(UnsuspendForumUserAction::class);

        try {
            $action($userId, $actorId);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    private function runModerate(ForumPost|ForumAnswer|ForumComment $target, ForumPostStatus $status, string $actorId): ?string
    {
        /** @var ModerateForumContentAction $action */
        $action = $this->container->make(ModerateForumContentAction::class);

        try {
            $action($target, $status, $actorId);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    private function resolveTarget(string $contentType, int $contentId): ForumPost|ForumAnswer|ForumComment|null
    {
        return match ($contentType) {
            'post' => ForumPost::query()->find($contentId),
            'answer' => ForumAnswer::query()->find($contentId),
            'comment' => ForumComment::query()->find($contentId),
            default => null,
        };
    }

    private function isInvalidModerationTarget(?ForumPostStatus $status, ForumPost|ForumAnswer|ForumComment|null $target): bool
    {
        return $status === null || $target === null;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSuspensionInput(string $userId, string $reason, string $until): array
    {
        $rules = SuspensionRules::rules();
        $trimmedUntil = trim($until);
        $payload = [
            'suspendUserId' => trim($userId),
            'suspendReason' => trim($reason),
            'suspendedUntil' => $trimmedUntil === '' ? null : $trimmedUntil,
        ];
        $validator = $this->validator->make($payload, [
            'suspendUserId' => $rules['user_id'],
            'suspendReason' => $rules['reason'],
            'suspendedUntil' => $rules['suspended_until'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        return $validated;
    }
}
