<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Studeo\Forum\Models\ForumChannel;
use Studeo\Forum\Queries\GetForumChannelsQuery;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumChannelAdminHandler;
use Studeo\ForumLivewire\Support\ForumManagementAbilities;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\ForumLivewire\Support\ForumTaxonomyPresenter;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Authenticated screen for creating, editing, pinning, enabling/disabling, and deleting forum channels.
 */
final class ChannelsManageScreen extends Screen
{
    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $order = '0';

    public ?string $actionError = null;

    public ?string $statusMessage = null;

    public function mount(): void
    {
        app(ForumManagementAbilities::class)->ensureCanManageChannels($this->requireActorId());
    }

    public function startEdit(int $channelId): void
    {
        $this->clearNotices();
        $this->resetValidation();
        $channel = ForumChannel::query()->find($channelId);

        if (! $channel instanceof ForumChannel) {
            $this->actionError = (string) __('forum-livewire::forum.channels_manage.not_found');

            return;
        }

        $this->populateForm($channel);
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
        $this->resetValidation();
        $this->clearNotices();
    }

    public function saveChannel(): void
    {
        $this->clearNotices();
        $this->resetValidation();
        $actorId = $this->requireActorId();
        $wasEditing = $this->editingId !== null;
        $error = app(ForumChannelAdminHandler::class)->save(
            $this->editingId,
            $this->name,
            $this->slug,
            $this->description,
            $this->order,
            $actorId,
        );
        $messageKey = $wasEditing ? 'forum.channels_manage.updated' : 'forum.channels_manage.created';
        $this->applyOutcome($error, (string) __("forum-livewire::{$messageKey}"));

        if ($error === null) {
            $this->resetForm();
        }
    }

    public function togglePin(int $channelId): void
    {
        $this->clearNotices();
        $error = app(ForumChannelAdminHandler::class)->togglePin($channelId, $this->requireActorId());
        $this->applyOutcome($error, (string) __('forum-livewire::forum.channels_manage.updated'));
    }

    public function toggleEnabled(int $channelId): void
    {
        $this->clearNotices();
        $error = app(ForumChannelAdminHandler::class)->toggleEnabled($channelId, $this->requireActorId());
        $this->applyOutcome($error, (string) __('forum-livewire::forum.channels_manage.updated'));
    }

    public function deleteChannel(int $channelId): void
    {
        $this->clearNotices();
        $error = app(ForumChannelAdminHandler::class)->delete($channelId, $this->requireActorId());
        $this->applyOutcome($error, (string) __('forum-livewire::forum.channels_manage.deleted'));

        if ($this->shouldResetDeletedForm($channelId, $error)) {
            $this->resetForm();
        }
    }

    private function shouldResetDeletedForm(int $channelId, ?string $error): bool
    {
        return $this->editingId === $channelId && $error === null;
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.channels-manage-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.channels_manage.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(ForumSeoService::class)->forScreen('channels.manage', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $abilities = app(ForumManagementAbilities::class);
        $abilities->ensureCanManageChannels($actorId);

        $channels = app(GetForumChannelsQuery::class)(includeDisabled: true);

        return [
            'navigation' => app(ForumNavigation::class)->build('channels.manage'),
            'channels' => app(ForumTaxonomyPresenter::class)->presentChannels($channels, $actorId),
            'canCreate' => $abilities->canCreateChannel($actorId),
            'canSubmitForm' => $this->editingId !== null
                ? $abilities->channelPermissions($actorId, $this->editingId)['canUpdate']
                : $abilities->canCreateChannel($actorId),
        ];
    }

    private function populateForm(ForumChannel $channel): void
    {
        $this->editingId = $channel->id;
        $this->name = $channel->name;
        $this->slug = $channel->slug;
        $this->description = (string) ($channel->description ?? '');
        $this->order = (string) $channel->order;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->slug = '';
        $this->description = '';
        $this->order = '0';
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
}
