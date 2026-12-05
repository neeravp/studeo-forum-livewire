<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Studeo\Forum\Enums\ForumSlugEntityType;
use Studeo\Forum\Models\ForumChannel;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Models\ForumThread;
use Studeo\Forum\Queries\ResolveForumSlugRedirectQuery;
use Studeo\Forum\Services\ForumSeoService;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves retired channel, tag, and thread slugs to permanent HTTP 301 canonical redirects when public.
 */
final class RedirectRetiredForumSlug
{
    public function __construct(
        private readonly ResolveForumSlugRedirectQuery $redirects,
        private readonly ForumSeoService $seo,
    ) {}

    public static function supports(string $screenKey): bool
    {
        return in_array($screenKey, ['channel', 'tag', 'thread.show'], true);
    }

    public static function for(string $screenKey): string
    {
        return self::class.':'.$screenKey;
    }

    public function handle(Request $request, Closure $next, string $screenKey): Response
    {
        $slug = $this->resolveSlug($request, $screenKey);

        if ($this->shouldPassThrough($screenKey, $slug)) {
            return $next($request);
        }

        /** @var string $slug */
        $redirect = ($this->redirects)($this->entityTypeFor($screenKey), $slug, onlyPublic: true);

        if ($redirect === null) {
            return $next($request);
        }

        return redirect()->to($this->seo->canonicalUrlForRedirect($redirect), 301);
    }

    private function resolveSlug(Request $request, string $screenKey): ?string
    {
        $param = $request->route($this->routeParameterFor($screenKey));

        return is_string($param) && $param !== '' ? $param : null;
    }

    private function routeParameterFor(string $screenKey): string
    {
        return $screenKey === 'thread.show' ? 'thread' : $screenKey;
    }

    private function shouldPassThrough(string $screenKey, ?string $slug): bool
    {
        return $slug === null || ! self::supports($screenKey) || $this->liveEntityExists($screenKey, $slug);
    }

    private function liveEntityExists(string $screenKey, string $slug): bool
    {
        return match ($screenKey) {
            'channel' => ForumChannel::query()->enabled()->where('slug', $slug)->exists(),
            'thread.show' => ForumThread::query()->publiclyVisible()->where('slug', $slug)->exists(),
            default => ForumTag::query()->where('slug', $slug)->exists(),
        };
    }

    private function entityTypeFor(string $screenKey): ForumSlugEntityType
    {
        return match ($screenKey) {
            'channel' => ForumSlugEntityType::Channel,
            'thread.show' => ForumSlugEntityType::Thread,
            default => ForumSlugEntityType::Tag,
        };
    }
}
