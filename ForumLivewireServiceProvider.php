<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Studeo\ForumLivewire\Console\InstallCommand;
use Studeo\ForumLivewire\Livewire\AnswerComposer;
use Studeo\ForumLivewire\Livewire\CommentSection;
use Studeo\ForumLivewire\Livewire\FlagModal;

/**
 * Registers Studeo Forum Livewire configuration, views, translations, screen routes, and local/testing gallery.
 */
final class ForumLivewireServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/forum-livewire.php', 'forum-livewire');

        $this->app->singletonIf(
            ScreenMap::class,
            static fn (): ScreenMap => new ScreenMap(ScreenComponents::all()),
        );
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'forum-livewire');
        $this->loadTranslationsFrom(__DIR__.'/resources/lang', 'forum-livewire');

        $this->publishes([
            __DIR__.'/config/forum-livewire.php' => $this->app->configPath('forum-livewire.php'),
        ], 'forum-livewire-config');

        $this->registerLivewireWidgets();
        $this->registerRoutes();

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
        }
    }

    private function registerLivewireWidgets(): void
    {
        if (! $this->app->bound('livewire')) {
            return;
        }

        Livewire::component('forum-livewire.answer-composer', AnswerComposer::class);
        Livewire::component('forum-livewire.comment-section', CommentSection::class);
        Livewire::component('forum-livewire.flag-modal', FlagModal::class);
    }

    private function registerRoutes(): void
    {
        if (! $this->app->bound('router')) {
            return;
        }

        ScreenRoutes::register($this->app->make(ScreenMap::class));

        if ($this->app->environment(['local', 'testing'])) {
            $this->loadRoutesFrom(__DIR__.'/routes/gallery.php');
        }
    }
}
