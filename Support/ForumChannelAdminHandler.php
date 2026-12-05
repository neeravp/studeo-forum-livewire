<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Studeo\Forum\Actions\DeleteForumChannelAction;
use Studeo\Forum\Actions\PinForumChannelAction;
use Studeo\Forum\Actions\SaveForumChannelAction;
use Studeo\Forum\Actions\ToggleForumChannelEnabledAction;
use Studeo\Forum\Data\ForumChannelInput;
use Studeo\Forum\Exceptions\ForumException;
use Studeo\Forum\Models\ForumChannel;
use Studeo\Forum\Rules\ChannelRules;
use Studeo\Forum\Support\Slugs;
use Studeo\Forum\Support\Tables;

/**
 * Validates channel inputs against ChannelRules and runs Save/Pin/Enable/Delete channel actions.
 */
final class ForumChannelAdminHandler
{
    public function __construct(
        private readonly Container $container,
        private readonly ValidationFactory $validator,
    ) {}

    public function save(?int $editingId, string $name, string $slug, string $description, string $order, string $actorId): ?string
    {
        $channel = $this->resolveChannel($editingId);
        $input = $this->validateAndBuildInput($channel, $name, $slug, $description, $order);

        /** @var SaveForumChannelAction $action */
        $action = $this->container->make(SaveForumChannelAction::class);

        try {
            $action($input, $actorId, $channel);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    public function togglePin(int $channelId, string $actorId): ?string
    {
        $channel = ForumChannel::query()->find($channelId);

        if (! $channel instanceof ForumChannel) {
            return (string) __('forum-livewire::forum.channels_manage.not_found');
        }

        /** @var PinForumChannelAction $action */
        $action = $this->container->make(PinForumChannelAction::class);

        try {
            $action($channel, $actorId, ! $channel->is_pinned);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    public function toggleEnabled(int $channelId, string $actorId): ?string
    {
        $channel = ForumChannel::query()->find($channelId);

        if (! $channel instanceof ForumChannel) {
            return (string) __('forum-livewire::forum.channels_manage.not_found');
        }

        /** @var ToggleForumChannelEnabledAction $action */
        $action = $this->container->make(ToggleForumChannelEnabledAction::class);

        try {
            $action($channel, $actorId, ! $channel->is_enabled);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    public function delete(int $channelId, string $actorId): ?string
    {
        $channel = ForumChannel::query()->find($channelId);

        if (! $channel instanceof ForumChannel) {
            return (string) __('forum-livewire::forum.channels_manage.not_found');
        }

        /** @var DeleteForumChannelAction $action */
        $action = $this->container->make(DeleteForumChannelAction::class);

        try {
            $action($channel, $actorId);

            return null;
        } catch (ForumException $exception) {
            return $exception->getMessage();
        }
    }

    private function resolveChannel(?int $editingId): ?ForumChannel
    {
        if ($editingId === null) {
            return null;
        }

        return ForumChannel::query()->find($editingId);
    }

    private function validateAndBuildInput(?ForumChannel $existing, string $name, string $slug, string $description, string $order): ForumChannelInput
    {
        $payload = [
            'name' => trim($name),
            'slug' => $this->nullableString($slug),
            'description' => $this->nullableString($description),
            'order' => $this->nullableString($order),
        ];

        $validated = $this->runValidation($payload, $existing?->id);
        $this->ensureAutoSlugUnique($validated, $existing);

        return ForumChannelInput::fromValidated($validated);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function runValidation(array $payload, ?int $ignoreId): array
    {
        $rules = ChannelRules::rules();
        $rules['slug'] = [...$rules['slug'], Rule::unique(Tables::name('channels'), 'slug')->ignore($ignoreId)];
        $validator = $this->validator->make($payload, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        return $validated;
    }

    /** @param array<string, mixed> $validated */
    private function ensureAutoSlugUnique(array $validated, ?ForumChannel $existing): void
    {
        if ($validated['slug'] !== null) {
            return;
        }

        $candidate = Slugs::normalize(null, $existing?->slug, (string) $validated['name'], 'channel');
        $query = ForumChannel::query()->where('slug', $candidate);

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
