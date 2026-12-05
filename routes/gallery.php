<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studeo\ForumLivewire\Gallery\GalleryController;

Route::middleware('web')
    ->get('forum-livewire-gallery', GalleryController::class)
    ->name('forum-livewire-gallery.index');
