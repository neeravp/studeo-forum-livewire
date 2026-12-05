<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Studeo\Forum\Screens;
use Studeo\ForumLivewire\Http\Middleware\EnsureForumScreenAccess;
use Studeo\ForumLivewire\Http\Middleware\RedirectRetiredForumSlug;
use Studeo\ForumLivewire\Livewire\Screen;

/**
 * Registers package web routes for each provided Forum screen using canonical Screens metadata.
 */
final class ScreenRoutes
{
    public static function register(ScreenMap $map): void
    {
        if (self::shouldSkipRegistration($map)) {
            return;
        }

        Route::middleware(self::configuredMiddleware())->group(function () use ($map): void {
            foreach (self::orderedComponents($map->components()) as $key => $component) {
                self::registerScreen($key, $component);
            }
        });
    }

    private static function shouldSkipRegistration(ScreenMap $map): bool
    {
        return $map->components() === []
            || Facade::getFacadeApplication() === null
            || ! Router::hasMacro('livewire');
    }

    /**
     * @param  array<string, class-string<Screen>>  $components
     * @return array<string, class-string<Screen>>
     */
    private static function orderedComponents(array $components): array
    {
        $static = array_filter(
            $components,
            static fn (string $component, string $key): bool => ! str_contains(Screens::path($key), '{'),
            ARRAY_FILTER_USE_BOTH,
        );
        $parameterized = array_filter(
            $components,
            static fn (string $component, string $key): bool => str_contains(Screens::path($key), '{'),
            ARRAY_FILTER_USE_BOTH,
        );

        return [...$static, ...$parameterized];
    }

    private static function registerScreen(string $key, string $component): void
    {
        $middleware = [EnsureForumScreenAccess::for($key)];

        if (RedirectRetiredForumSlug::supports($key)) {
            $middleware[] = RedirectRetiredForumSlug::for($key);
        }

        $route = Route::livewire(Screens::path($key), $component)
            ->name(Screens::name($key))
            ->middleware($middleware);

        if ($key === 'thread.show') {
            $route->where('thread', '(?!create$)[^/]+');
        }
    }

    /**
     * @return list<string>
     */
    private static function configuredMiddleware(): array
    {
        $configured = config('forum-livewire.middleware', ['web']);

        if (! is_array($configured)) {
            return ['web'];
        }

        $items = array_values(array_filter(
            $configured,
            static fn (mixed $item): bool => is_string($item) && $item !== '',
        ));

        return $items !== [] ? $items : ['web'];
    }
}
