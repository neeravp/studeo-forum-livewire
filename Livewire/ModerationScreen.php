<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Forum\Queries\GetActiveSuspensionsQuery;
use Studeo\Forum\Queries\GetPendingModerationQueueQuery;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumManagementAbilities;
use Studeo\ForumLivewire\Support\ForumModerationHandler;
use Studeo\ForumLivewire\Support\ForumModerationPresenter;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Ability-scoped moderation queue and active user suspension management screen.
 */
final class ModerationScreen extends Screen
{
    use WithPagination;

    #[Url(except: '')]
    public string $tab = '';

    #[Url(as: 'type', except: '')]
    public string $typeFilter = '';

    public string $suspendUserId = '';

    public string $suspendReason = '';

    public string $suspendedUntil = '';

    public ?string $actionError = null;

    public ?string $statusMessage = null;

    public function mount(): void
    {
        app(ForumManagementAbilities::class)->ensureCanAccessModeration($this->requireActorId());
    }

    public function selectTab(string $tab): void
    {
        $this->tab = $tab === 'suspensions' ? 'suspensions' : 'queue';
        $this->resetPage();
    }

    public function selectType(string $type): void
    {
        $this->typeFilter = in_array($type, ['post', 'answer', 'comment'], true) ? $type : '';
        $this->tab = 'queue';
        $this->resetPage();
    }

    public function moderateItem(string $contentType, int $contentId, string $status): void
    {
        $this->clearNotices();
        $actorId = $this->requireActorId();
        $error = app(ForumModerationHandler::class)->moderate($contentType, $contentId, $status, $actorId);
        $this->applyOutcome($error, (string) __('forum-livewire::forum.moderation.item_updated'));
    }

    public function suspendUser(): void
    {
        $this->clearNotices();
        $this->resetValidation();
        $error = app(ForumModerationHandler::class)->suspendValidated(
            $this->suspendUserId,
            $this->suspendReason,
            $this->suspendedUntil,
            $this->requireActorId(),
        );
        $this->applyOutcome($error, (string) __('forum-livewire::forum.moderation.user_suspended'));

        if ($error === null) {
            $this->reset('suspendUserId', 'suspendReason', 'suspendedUntil');
        }
    }

    public function unsuspendUser(string $userId): void
    {
        $this->clearNotices();
        $error = app(ForumModerationHandler::class)->unsuspend($userId, $this->requireActorId());
        $this->applyOutcome($error, (string) __('forum-livewire::forum.moderation.user_unsuspended'));
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.moderation-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.moderation.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(ForumSeoService::class)->forScreen('moderation', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $abilities = app(ForumManagementAbilities::class);
        $abilities->ensureCanAccessModeration($actorId);

        $grantedTypes = $abilities->grantedQueueTypes($actorId);
        $canSuspend = $abilities->canSuspend($actorId);
        $activeTab = $this->resolveActiveTab($grantedTypes, $canSuspend);

        return [
            'navigation' => app(ForumNavigation::class)->build('moderation'),
            'grantedTypes' => $grantedTypes,
            'canViewQueue' => $grantedTypes !== [],
            'canSuspend' => $canSuspend,
            'activeTab' => $activeTab,
            'activeTypeFilter' => $this->resolveActiveTypeFilter($grantedTypes),
            'queue' => $this->resolveQueue($abilities, $actorId),
            'suspensions' => $this->resolveSuspensions($canSuspend),
        ];
    }

    /** @param list<string> $grantedTypes */
    private function resolveActiveTab(array $grantedTypes, bool $canSuspend): string
    {
        if (! $canSuspend) {
            return 'queue';
        }

        if ($grantedTypes === []) {
            return 'suspensions';
        }

        return $this->tab === 'suspensions' ? 'suspensions' : 'queue';
    }

    /** @param list<string> $grantedTypes */
    private function resolveActiveTypeFilter(array $grantedTypes): string
    {
        return in_array($this->typeFilter, $grantedTypes, true) ? $this->typeFilter : '';
    }

    /** @return array<string, mixed> */
    private function resolveQueue(ForumManagementAbilities $abilities, string $actorId): array
    {
        $presenter = app(ForumModerationPresenter::class);
        $types = $abilities->resolveRequestedQueueTypes($actorId, $this->typeFilter);

        if ($types === []) {
            return $presenter->presentEmptyQueue();
        }

        $paginator = app(GetPendingModerationQueueQuery::class)($types, 20, $this->currentPage());

        return $presenter->presentQueuePaginator($paginator, $actorId, $this->typeFilter);
    }

    /** @return array<string, mixed>|null */
    private function resolveSuspensions(bool $canSuspend): ?array
    {
        if (! $canSuspend) {
            return null;
        }

        $paginator = app(GetActiveSuspensionsQuery::class)(20, $this->currentPage());

        return app(ForumModerationPresenter::class)->presentSuspensionsPaginator($paginator);
    }

    private function applyOutcome(?string $error, string $success): void
    {
        if ($error !== null) {
            $this->actionError = $error;

            return;
        }

        $this->statusMessage = $success;
    }

    private function clearNotices(): void
    {
        $this->actionError = null;
        $this->statusMessage = null;
    }

    private function currentPage(): int
    {
        return max(1, (int) $this->getPage());
    }
}
