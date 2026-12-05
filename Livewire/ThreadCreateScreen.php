<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Livewire\WithFileUploads;
use Studeo\Forum\Actions\CreateForumThreadAction;
use Studeo\Forum\Data\ForumThreadInput;
use Studeo\Forum\Exceptions\ForumException;
use Studeo\Forum\Rules\ThreadRules;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumComposerUploader;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\ForumLivewire\Support\ForumThreadAbilities;
use Studeo\ForumLivewire\Support\ForumThreadFormSupport;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Authenticated screen for composing and submitting a new Q&A discussion thread.
 */
final class ThreadCreateScreen extends Screen
{
    use WithFileUploads;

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
        $input = $this->buildThreadInput($actorId, $support);

        $this->createAndRedirect($input, $support);
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.thread-create-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.create.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(ForumSeoService::class)->forScreen('thread.create', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $support = app(ForumThreadFormSupport::class);
        $actorId = $this->actorId();

        return [
            'navigation' => app(ForumNavigation::class)->build('thread.create'),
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

        return [
            'channelId' => $rules['channel_id'],
            'title' => $rules['title'],
            'body' => $rules['body'],
        ];
    }

    private function buildThreadInput(string $actorId, ForumThreadFormSupport $support): ForumThreadInput
    {
        return ForumThreadInput::fromValidated([
            'channel_id' => (int) $this->channelId,
            'author_id' => $actorId,
            'title' => trim($this->title),
            'body' => $this->body,
            'tags' => $support->mergeTags($this->selectedTags, $this->tagsInput),
        ]);
    }

    private function createAndRedirect(ForumThreadInput $input, ForumThreadFormSupport $support): void
    {
        try {
            $thread = app(CreateForumThreadAction::class)($input);
            $this->redirect($support->redirectAfterStore($thread));
        } catch (ForumException $exception) {
            $this->formError = $exception->getMessage();
        }
    }
}
