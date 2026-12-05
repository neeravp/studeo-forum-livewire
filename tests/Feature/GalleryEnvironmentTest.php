<?php

declare(strict_types=1);

use Studeo\Forum\Screens;

use function Pest\Laravel\get;

it('serves the gallery with all 12 canonical screens provided and noindex in testing', function (): void {
    $response = get('/forum-livewire-gallery')->assertOk();

    $response->assertSee('noindex, nofollow')
        ->assertSee('data-forum-token-probe', false)
        ->assertDontSee('planned');

    foreach (array_keys(Screens::all()) as $key) {
        $response->assertSee('data-screen="'.$key.'"', false);
    }

    $response->assertSee('href="http://localhost/forum"', false)
        ->assertSee('href="http://localhost/forum/search"', false)
        ->assertSee('href="http://localhost/forum/leaderboard"', false)
        ->assertSee('href="http://localhost/forum/moderation"', false)
        ->assertSee('href="http://localhost/forum/manage/channels"', false)
        ->assertSee('href="http://localhost/forum/manage/tags"', false);
});
