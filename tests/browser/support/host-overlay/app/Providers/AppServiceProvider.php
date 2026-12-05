<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Contracts\ForumAuthorContract;
use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Data\ForumAuthorData;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['forum-livewire.layout' => 'components.layouts.harness']);

        $this->app->bind(ForumAuthorizer::class, fn (): ForumAuthorizer => new class implements ForumAuthorizer
        {
            public function allows(ForumAuthorizationContext $context): bool
            {
                if (! app()->bound('session') || app()->runningInConsole()) {
                    return true;
                }

                $allowed = session()->get('harness_allowed_abilities');

                if (is_array($allowed)) {
                    return in_array($context->ability->value, $allowed, true);
                }

                $denied = session()->get('harness_denied_abilities', []);

                return ! is_array($denied) || ! in_array($context->ability->value, $denied, true);
            }
        });

        $this->app->bind(ForumActorResolver::class, fn (): ForumActorResolver => new class implements ForumActorResolver
        {
            public function resolveActorId(): ?string
            {
                if (! app()->bound('session') || app()->runningInConsole()) {
                    return null;
                }

                $actorId = session()->get('harness_actor_id');

                return is_string($actorId) && $actorId !== '' ? $actorId : null;
            }
        });

        $this->app->bind(ForumAuthorContract::class, fn (): ForumAuthorContract => new class implements ForumAuthorContract
        {
            /** @var array<string, ForumAuthorData> */
            private array $authors;

            public function __construct()
            {
                $this->authors = [
                    'user-ada' => new ForumAuthorData('user-ada', 'Ada Lovelace', 'adalovelace', null),
                    'user-grace' => new ForumAuthorData('user-grace', 'Grace Hopper', 'ghopper', null),
                    'user-linus' => new ForumAuthorData('user-linus', 'Linus Torvalds', 'ltorvalds', null),
                    'user-margaret' => new ForumAuthorData('user-margaret', 'Margaret Hamilton', 'mhamilton', null),
                    'user-alan' => new ForumAuthorData('user-alan', 'Alan Turing', 'aturing', null),
                    'user-katherine' => new ForumAuthorData('user-katherine', 'Katherine Johnson', 'kjohnson', null),
                    'user-donald' => new ForumAuthorData('user-donald', 'Donald Knuth', 'dknuth', null),
                ];
            }

            public function resolveAuthor(string $authorId): ?ForumAuthorData
            {
                return $this->authors[$authorId] ?? null;
            }

            public function resolveAuthors(array $authorIds): array
            {
                $resolved = [];

                foreach ($authorIds as $id) {
                    if (isset($this->authors[$id])) {
                        $resolved[$id] = $this->authors[$id];
                    }
                }

                return $resolved;
            }
        });
    }
}
