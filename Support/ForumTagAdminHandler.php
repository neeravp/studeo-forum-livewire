<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Studeo\Forum\Actions\DeleteForumTagAction;
use Studeo\Forum\Actions\SaveForumTagAction;
use Studeo\Forum\Data\ForumTagInput;
use Studeo\Forum\Exceptions\ForumException;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Rules\TagRules;
use Studeo\Forum\Support\Slugs;
use Studeo\Forum\Support\Tables;

/**
 * Validates tag inputs against TagRules and runs Save/Delete tag actions with fresh container bindings.
 */
final class ForumTagAdminHandler
{
    public function __construct(
        private readonly Container $container,
        private readonly ValidationFactory $validator,
    ) {}

    public function save(?int $editingId, string $name, string $slug, string $actorId): ?string
    {
        $tag = $this->resolveTag($editingId);
        $input = $this->validateAndBuildInput($tag, $name, $slug);

        /** @var SaveForumTagAction $action */
        $action = $this->container->make(SaveForumTagAction::class);

        try {
            $action($input, $actorId, $tag);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    public function delete(int $tagId, string $actorId): ?string
    {
        $tag = ForumTag::query()->find($tagId);

        if (! $tag instanceof ForumTag) {
            return (string) __('forum-livewire::forum.tags_manage.not_found');
        }

        /** @var DeleteForumTagAction $action */
        $action = $this->container->make(DeleteForumTagAction::class);

        try {
            $action($tag, $actorId);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    private function resolveTag(?int $editingId): ?ForumTag
    {
        if ($editingId === null) {
            return null;
        }

        return ForumTag::query()->find($editingId);
    }

    private function validateAndBuildInput(?ForumTag $existing, string $name, string $slug): ForumTagInput
    {
        $payload = [
            'name' => trim($name),
            'slug' => $this->nullableString($slug),
        ];

        $validated = $this->runValidation($payload, $existing?->id);
        $this->ensureAutoSlugUnique($validated, $existing);

        return ForumTagInput::fromValidated($validated);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function runValidation(array $payload, ?int $ignoreId): array
    {
        $rules = TagRules::rules();
        $rules['slug'] = [...$rules['slug'], Rule::unique(Tables::name('tags'), 'slug')->ignore($ignoreId)];
        $validator = $this->validator->make($payload, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        return $validated;
    }

    /** @param array<string, mixed> $validated */
    private function ensureAutoSlugUnique(array $validated, ?ForumTag $existing): void
    {
        if ($validated['slug'] !== null) {
            return;
        }

        $candidate = Slugs::normalize(null, $existing?->slug, (string) $validated['name'], 'tag');
        $query = ForumTag::query()->where('slug', $candidate);

        if ($existing !== null) {
            $query->whereKeyNot($existing->id);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages(['slug' => __('validation.unique', ['attribute' => 'slug'])]);
        }
    }

    private function nullableString(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
