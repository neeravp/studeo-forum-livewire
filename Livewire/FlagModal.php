<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View as ViewContract;
use Livewire\Attributes\On;
use Livewire\Component;
use Studeo\Forum\Actions\FlagForumContentAction;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Data\ForumFlagInput;
use Studeo\Forum\Enums\ForumFlagReason;
use Studeo\Forum\Exceptions\ForumException;
use Studeo\Forum\Rules\FlagRules;

/**
 * Accessible modal dialog for reporting forum posts, answers, or comments.
 */
final class FlagModal extends Component
{
    public bool $open = false;

    public string $targetType = 'post';

    public ?int $targetId = null;

    public string $reason = 'spam';

    public string $notes = '';

    public ?string $formError = null;

    #[On('forum-open-flag')]
    public function openFlag(string $targetType, int $targetId): void
    {
        $this->targetType = $targetType;
        $this->targetId = $targetId;
        $this->reason = ForumFlagReason::Spam->value;
        $this->notes = '';
        $this->formError = null;
        $this->open = true;
    }

    public function closeFlag(): void
    {
        $this->open = false;
        $this->targetId = null;
        $this->notes = '';
        $this->formError = null;
    }

    public function submitFlag(): void
    {
        $this->formError = null;
        $this->validate($this->validationRules());

        try {
            app(FlagForumContentAction::class)(ForumFlagInput::fromValidated([
                'user_id' => $this->requireActorId(),
                'flaggable_type' => $this->targetType,
                'flaggable_id' => (int) $this->targetId,
                'reason' => $this->reason,
                'notes' => trim($this->notes) === '' ? null : trim($this->notes),
            ]));
            $this->closeFlag();
            $this->dispatch('forum-thread-mutated');
        } catch (ForumException $exception) {
            $this->formError = $exception->getMessage();
        }
    }

    public function render(): ViewContract
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.flag-modal';

        return app(ViewFactory::class)->make($viewName, [
            'reasons' => ForumFlagReason::labels(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(): array
    {
        $rules = FlagRules::rules();

        return [
            'targetType' => $rules['flaggable_type'],
            'targetId' => $rules['flaggable_id'],
            'reason' => $rules['reason'],
            'notes' => $rules['notes'],
        ];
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
