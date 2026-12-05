<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Screens;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces canonical guest-read and authenticated access rules for Forum Livewire screens.
 */
final class EnsureForumScreenAccess
{
    public function __construct(private readonly ForumActorResolver $actors) {}

    public static function for(string $screenKey): string
    {
        return self::class.':'.$screenKey;
    }

    public function handle(Request $request, Closure $next, string $screenKey): Response
    {
        if ($this->allowsRequest($screenKey)) {
            return $next($request);
        }

        return $this->denyAccess();
    }

    private function allowsRequest(string $screenKey): bool
    {
        return $this->actors->resolveActorId() !== null || Screens::allowsGuest($screenKey);
    }

    private function denyAccess(): Response
    {
        $routeName = config('forum-livewire.login_route', 'login');

        if ($this->hasLoginRoute($routeName)) {
            /** @var string $routeName */
            return redirect()->guest(route($routeName));
        }

        abort(401);
    }

    private function hasLoginRoute(mixed $routeName): bool
    {
        return is_string($routeName) && $routeName !== '' && Route::has($routeName);
    }
}
