<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Livewire\WithFileUploads;
use Studeo\Forum\Actions\UpdateForumThreadAction;
use Studeo\Forum\Data\ForumThreadInput;
use Studeo\Forum\Exceptions\ForumException;
use Studeo\Forum\Models\ForumThread;
use Studeo\Forum\Rules\ThreadRules;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumComposerUploader;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\ForumLivewire\Support\ForumThreadAbilities;
use Studeo\ForumLivewire\Support\ForumThreadFormSupport;
use Studeo\ForumLivewire\Support\ForumThreadInteractionHandler;
use Studeo\ForumLivewire\Support\ForumThreadStateHandler;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Authenticated screen for editing or deleting a question thread, including pending/disabled threads.
 */
final class ThreadEditScreen extends Screen
{
    use WithFileUploads;

    public string $threadSlug = '';

    public int|string $channelId = '';

    public string $title = '';

    public string $body = '';

    public string $tagsInput = '';

    /**
     * @var list<string>
     */
    public array $selectedTags = [];

    public string $composerTab = 'write';

    public mixed $imageUpload = null;

    public ?string $uploadError = null;

    public ?string $formError = null;

    public function mount(string $thread): void
    {
        $this->threadSlug = $thread;
        $model = app(ForumThreadFormSupport::class)->resolveEditableThread($this->threadSlug, $this->requireActorId());

        $this->channelId = $model->channel_id;
        $this->title = $model->title;
        $this->body = (string) $model->post?->body;
        $this->selectedTags = array_values($model->tags->pluck('name')->all());
    }

    public function switchTab(string $tab): void
    {
        $this->composerTab = $tab === 'preview' ? 'preview' : 'write';
    }

    public function toggleTag(string $tagName): void
    {
        if (in_array($tagName, $this->selectedTags, true)) {
            $this->selectedTags = array_values(array_filter($this->selectedTags, static fn (string $tag): bool => $tag !== $tagName));

            return;
        }

        $this->selectedTags[] = $tagName;
    }

    public function updatedImageUpload(): void
    {
        $result = app(ForumComposerUploader::class)->upload($this->imageUpload, $this->actorId());
        $this->imageUpload = null;
        $this->uploadError = $result['error'];

        if (! $result['ok']) {
            return;
        }

        $markdown = (string) $result['markdown'];
        $this->body = trim($this->body) === '' ? $markdown : rtrim($this->body)."\n\n{$markdown}";
    }

    public function save(): void
    {
        $this->formError = null;
        $this->validate($this->validationRules());

        $actorId = $this->requireActorId();
        $support = app(ForumThreadFormSupport::class);
        $model = $support->resolveEditableThread($this->threadSlug, $actorId);

        $this->updateAndRedirect($model, $actorId, $support);
    }

    public function deleteThread(): void
    {
        $actorId = $this->requireActorId();
        $model = app(ForumThreadFormSupport::class)->resolveEditableThread($this->threadSlug, $actorId);
        $this->applyOutcome(app(ForumThreadInteractionHandler::class)->deleteThread($model, $actorId, 'thread.edit'));
    }

    public function toggleThreadState(string $control): void
    {
        $actorId = $this->requireActorId();
        $model = app(ForumThreadFormSupport::class)->resolveEditableThread($this->threadSlug, $actorId);
        $this->applyOutcome(app(ForumThreadStateHandler::class)->toggle($model, $control, $actorId, 'thread.edit'));
    }

    /** @param array{redirect: ?string, error: ?string} $result */
    private function applyOutcome(array $result): void
    {
        if ($result['redirect'] !== null) {
            $this->redirect($result['redirect']);

            return;
        }

        $this->formError = $result['error'];
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.thread-edit-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.edit.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(ForumSeoService::class)->forScreen('thread.edit', ['thread' => $this->threadSlug], title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $support = app(ForumThreadFormSupport::class);
        $actorId = $this->requireActorId();
        $model = $support->resolveEditableThread($this->threadSlug, $actorId);

        return [
            'navigation' => app(ForumNavigation::class)->build('thread.edit'),
            'thread' => $support->presentEditMeta($model, $actorId),
            'channels' => $support->channels(),
            'tagSuggestions' => $support->tagSuggestions(),
            'previewHtml' => $this->composerTab === 'preview' ? $support->renderPreview($this->body) : '',
            'canUploadImages' => app(ForumThreadAbilities::class)->canUploadImages($actorId),
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private function validationRules(): array
    {
        $rules = ThreadRules::rules();

        return ['channelId' => $rules['channel_id'], 'title' => $rules['title'], 'body' => $rules['body']];
    }

    private function updateAndRedirect(ForumThread $model, string $actorId, ForumThreadFormSupport $support): void
    {
        try {
            $input = ForumThreadInput::fromValidated([
                'channel_id' => (int) $this->channelId, 'author_id' => (string) $model->post?->author_id,
                'title' => trim($this->title), 'body' => $this->body, 'slug' => $model->slug,
                'tags' => $support->mergeTags($this->selectedTags, $this->tagsInput),
            ]);
            $updated = app(UpdateForumThreadAction::class)($model, $input, $actorId);
            $this->redirect($support->redirectAfterUpdate($updated));
        } catch (ForumException $exception) {
            $this->formError = $exception->getMessage();
        }
    }
}
