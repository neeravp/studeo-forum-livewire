<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View as ViewContract;
use Livewire\Component;
use Livewire\WithFileUploads;
use Studeo\Forum\Actions\CreateForumAnswerAction;
use Studeo\Forum\Actions\UpdateForumAnswerAction;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Data\ForumAnswerInput;
use Studeo\Forum\Exceptions\ForumException;
use Studeo\Forum\Models\ForumAnswer;
use Studeo\Forum\Rules\AnswerRules;
use Studeo\ForumLivewire\Support\ForumComposerUploader;
use Studeo\ForumLivewire\Support\ForumThreadAbilities;
use Studeo\ForumLivewire\Support\ForumThreadFormSupport;

/**
 * Stack Overflow Markdown composer widget for creating or editing a thread answer.
 */
final class AnswerComposer extends Component
{
    use WithFileUploads;

    public int $threadId;

    public ?int $answerId = null;

    public string $body = '';

    public string $composerTab = 'write';

    public mixed $imageUpload = null;

    public ?string $uploadError = null;

    public ?string $formError = null;

    public bool $canUploadImages = false;

    public function mount(int $threadId, ?int $answerId = null, string $initialBody = '', bool $canUploadImages = false): void
    {
        $this->threadId = $threadId;
        $this->answerId = $answerId;
        $this->body = $initialBody;
        $this->canUploadImages = $this->allowsImageUploads($canUploadImages);
    }

    private function allowsImageUploads(bool $canUploadImages): bool
    {
        return $canUploadImages || app(ForumThreadAbilities::class)->canUploadImages($this->actorId());
    }

    public function switchTab(string $tab): void
    {
        $this->composerTab = $tab === 'preview' ? 'preview' : 'write';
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
        $this->validate(['body' => AnswerRules::rules()['body']]);

        $actorId = $this->requireActorId();

        if ($this->answerId === null) {
            $this->createAnswer($actorId);

            return;
        }

        $this->updateAnswer($actorId);
    }

    public function cancelEdit(): void
    {
        $this->dispatch('forum-answer-edit-closed');
    }

    public function render(): ViewContract
    {
        $support = app(ForumThreadFormSupport::class);
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.answer-composer';

        return app(ViewFactory::class)->make($viewName, [
            'previewHtml' => $this->composerTab === 'preview' ? $support->renderPreview($this->body) : '',
            'isEditing' => $this->answerId !== null,
        ]);
    }

    private function createAnswer(string $actorId): void
    {
        try {
            $input = ForumAnswerInput::fromValidated(['thread_id' => $this->threadId, 'author_id' => $actorId, 'body' => $this->body]);
            app(CreateForumAnswerAction::class)($input);
            $this->body = '';
            $this->composerTab = 'write';
            $this->dispatch('forum-thread-mutated');
        } catch (ForumException $exception) {
            $this->formError = $exception->getMessage();
        }
    }

    private function updateAnswer(string $actorId): void
    {
        $answer = ForumAnswer::query()->where('thread_id', $this->threadId)->find($this->answerId);

        if (! $answer instanceof ForumAnswer) {
            $this->formError = (string) __('forum-livewire::forum.thread.answer_not_found');

            return;
        }

        try {
            app(UpdateForumAnswerAction::class)($answer, $this->body, $actorId);
            $this->dispatch('forum-answer-edit-closed');
            $this->dispatch('forum-thread-mutated');
        } catch (ForumException $exception) {
            $this->formError = $exception->getMessage();
        }
    }

    private function actorId(): ?string
    {
        return app(ForumActorResolver::class)->resolveActorId();
    }

    private function requireActorId(): string
    {
        $actorId = $this->actorId();

        if ($actorId === null) {
            abort(401);
        }

        return $actorId;
    }
}
