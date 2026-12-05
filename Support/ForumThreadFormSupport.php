<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Contracts\ForumMarkdownRenderer;
use Studeo\Forum\Data\ForumChannelData;
use Studeo\Forum\Data\ForumTagData;
use Studeo\Forum\Enums\ForumAbility;
use Studeo\Forum\Models\ForumThread;
use Studeo\Forum\Queries\GetForumChannelsQuery;
use Studeo\Forum\Queries\GetForumTagsQuery;
use Studeo\Forum\Screens;

/**
 * Provides channel/tag options, thread edit resolution, tag merging, Markdown previews, and Screens::then redirects.
 */
final class ForumThreadFormSupport
{
    public function __construct(
        private readonly GetForumChannelsQuery $channels,
        private readonly GetForumTagsQuery $tags,
        private readonly ForumMarkdownRenderer $markdown,
        private readonly Container $container,
        private readonly ForumThreadAbilities $abilities,
    ) {}

    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    public function channels(): array
    {
        return array_values(($this->channels)(false)
            ->filter(static fn (ForumChannelData $channel): bool => $channel->id !== null)
            ->map(static fn (ForumChannelData $channel): array => [
                'id' => (int) $channel->id,
                'name' => $channel->name,
                'slug' => (string) $channel->slug,
            ])->all());
    }

    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    public function tagSuggestions(): array
    {
        return array_values(($this->tags)(30)
            ->map(static fn (ForumTagData $tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])->all());
    }

    public function resolveEditableThread(string $slug, string $actorId): ForumThread
    {
        $model = ForumThread::query()->with(['channel', 'tags', 'post'])->where('slug', $slug)->first();

        if ($this->isMissingThread($model)) {
            abort(404);
        }

        /** @var ForumThread $model */
        if (! $this->authorizer()->allows(new ForumAuthorizationContext($actorId, ForumAbility::ThreadUpdate, $model->id))) {
            abort(403);
        }

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    public function presentEditMeta(ForumThread $model, string $actorId): array
    {
        $isPublic = $this->isPubliclyVisible($model);
        $canDelete = $this->authorizer()->allows(new ForumAuthorizationContext($actorId, ForumAbility::ThreadDelete, $model->id));

        return [
            'slug' => $model->slug,
            'title' => $model->title,
            'isPinned' => $model->is_pinned,
            'isLocked' => $model->is_locked,
            'isEnabled' => $model->is_enabled,
            'isPublic' => $isPublic,
            'showUrl' => $isPublic ? Screens::pathFor('thread.show', ['thread' => $model->slug]) : null,
            'canDelete' => $canDelete,
            ...$this->abilities->forThreadControls($model->id, $actorId),
        ];
    }

    /**
     * @param  array<int, string>  $selectedTags
     * @return list<string>
     */
    public function mergeTags(array $selectedTags, string $rawTags): array
    {
        $combined = [...$selectedTags, ...explode(',', $rawTags)];
        $normalized = [];

        foreach ($combined as $candidate) {
            $trimmed = trim((string) $candidate);

            if ($trimmed !== '') {
                $normalized[] = $trimmed;
            }
        }

        return array_values(array_unique($normalized));
    }

    public function renderPreview(string $markdown): string
    {
        if (trim($markdown) === '') {
            return '';
        }

        return $this->markdown->render($markdown);
    }

    public function isPubliclyVisible(ForumThread $thread): bool
    {
        $fresh = $thread->fresh(['channel', 'post']) ?? $thread;

        return $fresh->is_enabled && $this->channelEnabled($fresh) && $this->postActive($fresh);
    }

    public function redirectAfterStore(ForumThread $thread): string
    {
        if (! $this->isPubliclyVisible($thread)) {
            return Screens::pathFor('index');
        }

        $target = Screens::then('thread.create', 'store') ?? 'thread.show';

        return Screens::pathFor($target, ['thread' => $thread->slug]);
    }

    public function redirectAfterUpdate(ForumThread $thread): string
    {
        if (! $this->isPubliclyVisible($thread)) {
            return Screens::pathFor('thread.edit', ['thread' => $thread->slug]);
        }

        $target = Screens::then('thread.edit', 'update') ?? 'thread.show';

        return Screens::pathFor($target, ['thread' => $thread->slug]);
    }

    public function redirectAfterDestroy(string $screenKey): string
    {
        $target = Screens::then($screenKey, 'destroy') ?? 'index';

        return Screens::pathFor($target);
    }

    private function isMissingThread(?ForumThread $model): bool
    {
        return ! $model instanceof ForumThread || $model->post === null;
    }

    private function channelEnabled(ForumThread $thread): bool
    {
        return $thread->channel !== null && $thread->channel->is_enabled;
    }

    private function postActive(ForumThread $thread): bool
    {
        return $thread->post !== null && $thread->post->isActive();
    }

    private function authorizer(): ForumAuthorizer
    {
        /** @var ForumAuthorizer $authorizer */
        $authorizer = $this->container->make(ForumAuthorizer::class);

        return $authorizer;
    }
}
