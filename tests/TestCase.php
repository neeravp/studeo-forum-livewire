<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RuntimeException;
use Studeo\BladeUi\BladeUiServiceProvider;
use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Forum;
use Studeo\Forum\ForumServiceProvider;
use Studeo\ForumLivewire\ForumLivewireServiceProvider;
use Studeo\ForumLivewire\Tests\Support\TestDatabase;
use Studeo\Images\ImagesServiceProvider;
use Studeo\Seo\SeoServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    private string $hotFile = '';

    protected function setUp(): void
    {
        Forum::flushState();

        parent::setUp();

        $hotFile = tempnam(sys_get_temp_dir(), 'forum-livewire-hot');

        if ($hotFile === false) {
            throw new RuntimeException('Unable to create temporary Vite hot file.');
        }

        $this->hotFile = $hotFile;
        file_put_contents($this->hotFile, 'http://localhost:5173');
        Vite::useHotFile($this->hotFile);
    }

    protected function tearDown(): void
    {
        if ($this->hotFile !== '') {
            @unlink($this->hotFile);
        }

        parent::tearDown();

        Forum::flushState();
    }

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            ImagesServiceProvider::class,
            SeoServiceProvider::class,
            ForumServiceProvider::class,
            BladeUiServiceProvider::class,
            ForumLivewireServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $connection = TestDatabase::connection();
        TestDatabase::assertSafe($connection['host'], $connection['database']);

        $app['config']->set('database.default', TestDatabase::driver());
        $app['config']->set('database.connections.'.TestDatabase::driver(), $connection);
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        $app->bind(ForumAuthorizer::class, fn (): ForumAuthorizer => new class implements ForumAuthorizer
        {
            public function allows(ForumAuthorizationContext $context): bool
            {
                return true;
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function migrateFreshUsing()
    {
        $options = [
            '--drop-views' => true,
        ];

        if (TestDatabase::driver() === 'pgsql') {
            $options['--drop-types'] = true;
        }

        return $options;
    }
}
