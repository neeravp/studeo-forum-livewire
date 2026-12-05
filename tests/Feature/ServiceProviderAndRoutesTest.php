<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Screens;
use Studeo\ForumLivewire\ForumLivewireServiceProvider;
use Studeo\ForumLivewire\Livewire\Screen;
use Studeo\ForumLivewire\ScreenMap;
use Studeo\ForumLivewire\ScreenRoutes;
use Studeo\Seo\Data\SeoMetaData;
use Studeo\Seo\Enums\RobotsDirective;

use function Pest\Laravel\get;

final class RouteTestGuestScreen extends Screen
{
    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'test-fixtures::stub-screen';

        return $viewName;
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return ['label' => 'guest-ok'];
    }

    protected function screenSeo(): SeoMetaData
    {
        return new SeoMetaData(title: 'Guest Screen Title', robots: RobotsDirective::NoIndexNoFollow, isPublic: false);
    }
}

final class RouteTestAuthScreen extends Screen
{
    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'test-fixtures::stub-screen';

        return $viewName;
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        return ['label' => 'auth-ok'];
    }
}

it('publishes configuration defaults under forum-livewire-config', function (): void {
    expect(config('forum-livewire'))->toBe([
        'layout' => 'forum-livewire::layouts.app',
        'middleware' => ['web'],
        'login_route' => 'login',
        'sticky_nav' => true,
        'show_nav' => true,
        'show_brand' => true,
        'show_page_header' => true,
        'hero_view' => null,
        'discovery_sidebar_view' => null,
        'thread_sidebar_view' => null,
    ]);

    $paths = ServiceProvider::pathsToPublish(ForumLivewireServiceProvider::class, 'forum-livewire-config');

    expect(array_values($paths))->toBe([config_path('forum-livewire.php')])
        ->and(array_keys($paths)[0])->toEndWith('config/forum-livewire.php');
});

it('registers all 12 canonical Forum screen routes on boot', function (): void {
    $routes = Route::getRoutes();
    $routes->refreshNameLookups();

    foreach (array_keys(Screens::all()) as $provided) {
        expect($routes->getByName(Screens::name($provided)))->not->toBeNull();
    }
});

it('registers screen routes from ScreenMap and enforces guest read and auth screen access', function (): void {
    app('view')->addNamespace('test-fixtures', __DIR__.'/../Fixtures/views');

    ScreenRoutes::register(new ScreenMap([
        'index' => RouteTestGuestScreen::class,
        'thread.create' => RouteTestAuthScreen::class,
    ]));

    Route::getRoutes()->refreshNameLookups();

    $indexRoute = Route::getRoutes()->getByName(Screens::name('index'));
    $createRoute = Route::getRoutes()->getByName(Screens::name('thread.create'));

    expect($indexRoute)->not->toBeNull()
        ->and($createRoute)->not->toBeNull();

    // Guest reading allowed for read screen by default.
    get('/forum')->assertOk()->assertSee('guest-ok');

    // Guest reading disabled + no login route -> 401.
    config(['forum.guest_access.allow_reading' => false]);
    get('/forum')->assertStatus(401);

    // Auth screen without login route -> 401.
    get('/forum/threads/create')->assertStatus(401);

    // Auth screen with login route registered -> redirects to login.
    Route::get('/login', static fn (): string => 'login-page')->name('login');
    Route::getRoutes()->refreshNameLookups();
    get('/forum/threads/create')->assertRedirect(route('login'));

    // Authenticated actor via ForumActorResolver -> 200 on both read and auth screens.
    app()->bind(ForumActorResolver::class, static fn (): ForumActorResolver => new class('user-42') implements ForumActorResolver
    {
        public function __construct(private readonly ?string $actorId) {}

        public function resolveActorId(): ?string
        {
            return $this->actorId;
        }
    });

    get('/forum')->assertOk()->assertSee('guest-ok');
    get('/forum/threads/create')->assertOk()->assertSee('auth-ok');
});
