<?php

use App\Providers\AppServiceProvider;
use Livewire\LivewireServiceProvider;
use Studeo\BladeUi\BladeUiServiceProvider;
use Studeo\Forum\ForumServiceProvider;
use Studeo\ForumLivewire\ForumLivewireServiceProvider;
use Studeo\Images\ImagesServiceProvider;
use Studeo\Seo\SeoServiceProvider;

return [
    LivewireServiceProvider::class,
    ImagesServiceProvider::class,
    SeoServiceProvider::class,
    ForumServiceProvider::class,
    BladeUiServiceProvider::class,
    ForumLivewireServiceProvider::class,
    AppServiceProvider::class,
];
