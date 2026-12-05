<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Livewire\WithPagination;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Queries\GetForumTagsQuery;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumManagementAbilities;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\ForumLivewire\Support\ForumTagAdminHandler;
use Studeo\ForumLivewire\Support\ForumTaxonomyPresenter;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Authenticated screen for creating, editing, and deleting forum tags with thread counts.
 */
final class TagsManageScreen extends Screen
{
    use WithPagination;

    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public ?string $actionError = null;

    public ?string $statusMessage = null;

    public function mount(): void
    {
        app(ForumManagementAbilities::class)->ensureCanManageTags($this->requireActorId());
    }

    public function startEdit(int $tagId): void
    {
        $this->clearNotices();
        $this->resetValidation();
        $tag = ForumTag::query()->find($tagId);

        if (! $tag instanceof ForumTag) {
            $this->actionError = (string) __('forum-livewire::forum.tags_manage.not_found');

            return;
        }

        $this->editingId = $tag->id;
        $this->name = $tag->name;
        $this->slug = $tag->slug;
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
        $this->resetValidation();
        $this->clearNotices();
    }

    public function saveTag(): void
    {
        $this->clearNotices();
        $this->resetValidation();
        $wasEditing = $this->editingId !== null;
        $error = app(ForumTagAdminHandler::class)->save($this->editingId, $this->name, $this->slug, $this->requireActorId());
        $messageKey = $wasEditing ? 'forum.tags_manage.updated' : 'forum.tags_manage.created';
        $this->applyOutcome($error, (string) __("forum-livewire::{$messageKey}"));

        if ($error === null) {
            $this->resetForm();
        }
    }

    public function deleteTag(int $tagId): void
    {
        $this->clearNotices();
        $error = app(ForumTagAdminHandler::class)->delete($tagId, $this->requireActorId());
        $this->applyOutcome($error, (string) __('forum-livewire::forum.tags_manage.deleted'));

        if ($this->shouldResetDeletedForm($tagId, $error)) {
            $this->resetForm();
        }
    }

    private function shouldResetDeletedForm(int $tagId, ?string $error): bool
    {
        return $this->editingId === $tagId && $error === null;
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.tags-manage-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.tags_manage.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(ForumSeoService::class)->forScreen('tags.manage', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $abilities = app(ForumManagementAbilities::class);
        $abilities->ensureCanManageTags($actorId);

        $tags = app(GetForumTagsQuery::class)(null);

        return [
            'navigation' => app(ForumNavigation::class)->build('tags.manage'),
            'tags' => app(ForumTaxonomyPresenter::class)->presentPaginatedTags($tags, $this->currentPage(), 20, $actorId),
            'canCreate' => $abilities->canCreateTag($actorId),
            'canSubmitForm' => $this->editingId !== null
                ? $abilities->tagPermissions($actorId, $this->editingId)['canUpdate']
                : $abilities->canCreateTag($actorId),
        ];
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->slug = '';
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
