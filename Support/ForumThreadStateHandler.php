<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Forum\Actions\LockForumThreadAction;
use Studeo\Forum\Actions\PinForumThreadAction;
use Studeo\Forum\Actions\ToggleForumThreadEnabledAction;
use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Enums\ForumAbility;
use Studeo\Forum\Exceptions\ForumException;
use Studeo\Forum\Models\ForumThread;
use Studeo\Forum\Screens;

/**
 * Executes inline thread Pin, Lock, and Enable toggles and computes safe post-disable redirect destinations.
 */
final class ForumThreadStateHandler
{
    public function __construct(private readonly Container $container) {}

    /**
     * @return array{redirect: ?string, error: ?string}
     */
    public function toggle(ForumThread $thread, string $control, string $actorId, string $sourceScreen): array
    {
        try {
            $redirect = $this->applyToggle($thread, $control, $actorId, $sourceScreen);

            return ['redirect' => $redirect, 'error' => null];
        } catch (ForumException $exception) {
            return ['redirect' => null, 'error' => $exception->getMessage()];
        }
    }

    private function applyToggle(ForumThread $thread, string $control, string $actorId, string $sourceScreen): ?string
    {
        if ($control === 'enable') {
            return $this->toggleEnabled($thread, $actorId, $sourceScreen);
        }

        $this->applyPinOrLock($thread, $control, $actorId);

        return null;
    }

    private function applyPinOrLock(ForumThread $thread, string $control, string $actorId): void
    {
        match ($control) {
            'pin' => $this->togglePin($thread, $actorId),
            'lock' => $this->toggleLock($thread, $actorId),
            default => null,
        };
    }

    private function togglePin(ForumThread $thread, string $actorId): void
    {
        /** @var PinForumThreadAction $action */
        $action = $this->container->make(PinForumThreadAction::class);
        $action($thread, $actorId, ! $thread->is_pinned);
    }

    private function toggleLock(ForumThread $thread, string $actorId): void
    {
        /** @var LockForumThreadAction $action */
        $action = $this->container->make(LockForumThreadAction::class);
        $action($thread, $actorId, ! $thread->is_locked);
    }

    private function toggleEnabled(ForumThread $thread, string $actorId, string $sourceScreen): ?string
    {
        $nextEnabled = ! $thread->is_enabled;
        /** @var ToggleForumThreadEnabledAction $action */
        $action = $this->container->make(ToggleForumThreadEnabledAction::class);
        $updated = $action($thread, $actorId, $nextEnabled);

        if ($this->shouldRedirectAfterDisable($nextEnabled, $sourceScreen)) {
            return $this->redirectForDisabledThread($updated, $actorId);
        }

        return null;
    }

    private function shouldRedirectAfterDisable(bool $nextEnabled, string $sourceScreen): bool
    {
        return ! $nextEnabled && $sourceScreen === 'thread.show';
    }

    private function redirectForDisabledThread(ForumThread $thread, string $actorId): string
    {
        /** @var ForumAuthorizer $authorizer */
        $authorizer = $this->container->make(ForumAuthorizer::class);
        $canEdit = $authorizer->allows(new ForumAuthorizationContext($actorId, ForumAbility::ThreadUpdate, $thread->id));

        return $canEdit
            ? Screens::pathFor('thread.edit', ['thread' => $thread->slug])
            : Screens::pathFor('index');
    }
}
