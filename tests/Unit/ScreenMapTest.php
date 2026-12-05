<?php

declare(strict_types=1);

use Studeo\Forum\Screens;
use Studeo\ForumLivewire\Livewire\Screen;
use Studeo\ForumLivewire\ScreenComponents;
use Studeo\ForumLivewire\ScreenMap;

final class StubUnitScreen extends Screen
{
    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::gallery.index';

        return $viewName;
    }
}

it('accepts canonical forum screen keys and exposes components', function (): void {
    $map = new ScreenMap([
        'index' => StubUnitScreen::class,
    ]);

    expect($map->provides('index'))->toBeTrue()
        ->and($map->provides('channel'))->toBeFalse()
        ->and($map->components())->toBe(['index' => StubUnitScreen::class]);
});

it('rejects unknown screen keys not declared in Studeo Forum Screens', function (): void {
    expect(fn () => new ScreenMap(['unknown.screen' => StubUnitScreen::class]))
        ->toThrow(InvalidArgumentException::class, 'Unknown screen [unknown.screen].');
});

it('keeps ScreenComponents synchronized with canonical Screens keys', function (): void {
    $components = ScreenComponents::all();
    $canonical = Screens::all();

    expect($components)->toBeArray();

    foreach (array_keys($components) as $key) {
        expect($canonical)->toHaveKey($key);
    }
});
