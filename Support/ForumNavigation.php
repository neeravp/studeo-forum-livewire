<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Screens;
use Studeo\ForumLivewire\ScreenMap;

/**
 * Builds canonical Forum navigation state while gating management links by current actor abilities.
 */
final class ForumNavigation
{
    private const array OPTIONAL_KEYS = [
        'thread.create' => 'ask',
        'bookmarks' => 'bookmarks',
        'moderation' => 'moderation',
        'channels.manage' => 'channels',
        'tags.manage' => 'tags',
    ];

    public function __construct(
        private readonly ScreenMap $screens,
        private readonly Container $container,
        private readonly ForumManagementAbilities $abilities,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $activeScreen, string $searchQuery = '', string $activeTab = 'rankings'): array
    {
        $actorId = $this->resolveActorId();
        $authenticated = $actorId !== null;
        $leaderboardUrl = Screens::pathFor('leaderboard');

        return [
            'active' => $activeScreen,
            'activeTab' => $activeTab,
            'authenticated' => $authenticated,
            'searchQuery' => $searchQuery,
            'indexUrl' => Screens::pathFor('index'),
            'searchUrl' => Screens::pathFor('search'),
            'leaderboardUrl' => $leaderboardUrl,
            'reputationUrl' => $authenticated ? ForumListingQuery::pageUrl($leaderboardUrl, ['tab' => 'reputation'], 1) : null,
            'optionalLinks' => $this->optionalLinks($actorId, $activeScreen),
            'shell' => $this->resolveShellOptions(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveShellOptions(): array
    {
        return $this->container->make(ForumShellOptions::class)->resolve();
    }

    private function resolveActorId(): ?string
    {
        /** @var ForumActorResolver $actors */
        $actors = $this->container->make(ForumActorResolver::class);

        return $actors->resolveActorId();
    }

    /**
     * @return list<array{key: string, label: string, url: string, active: bool}>
     */
    private function optionalLinks(?string $actorId, string $activeScreen): array
    {
        if ($actorId === null) {
            return [];
        }

        $links = [];

        foreach (self::OPTIONAL_KEYS as $key => $translationKey) {
            $links = $this->appendOptionalLink($links, $key, $translationKey, $actorId, $activeScreen);
        }

        return $links;
    }

    /**
     * @param  list<array{key: string, label: string, url: string, active: bool}>  $links
     * @return list<array{key: string, label: string, url: string, active: bool}>
     */
    private function appendOptionalLink(array $links, string $key, string $translationKey, string $actorId, string $activeScreen): array
    {
        if ($this->shouldIncludeLink($key, $actorId)) {
            $links[] = [
                'key' => $key,
                'label' => (string) __("forum-livewire::forum.nav.{$translationKey}"),
                'url' => Screens::pathFor($key),
                'active' => $activeScreen === $key,
            ];
        }

        return $links;
    }

    private function shouldIncludeLink(string $key, string $actorId): bool
    {
        return $this->screens->provides($key) && $this->actorCanAccessLink($key, $actorId);
    }

    private function actorCanAccessLink(string $key, string $actorId): bool
    {
        return match ($key) {
            'moderation' => $this->abilities->canAccessModeration($actorId),
            'channels.manage' => $this->abilities->canManageChannels($actorId),
            'tags.manage' => $this->abilities->canManageTags($actorId),
            default => true,
        };
    }
}
