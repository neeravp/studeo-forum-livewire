<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire;

use Studeo\ForumLivewire\Livewire\BookmarksScreen;
use Studeo\ForumLivewire\Livewire\ChannelScreen;
use Studeo\ForumLivewire\Livewire\ChannelsManageScreen;
use Studeo\ForumLivewire\Livewire\IndexScreen;
use Studeo\ForumLivewire\Livewire\LeaderboardScreen;
use Studeo\ForumLivewire\Livewire\ModerationScreen;
use Studeo\ForumLivewire\Livewire\Screen;
use Studeo\ForumLivewire\Livewire\SearchScreen;
use Studeo\ForumLivewire\Livewire\TagScreen;
use Studeo\ForumLivewire\Livewire\TagsManageScreen;
use Studeo\ForumLivewire\Livewire\ThreadCreateScreen;
use Studeo\ForumLivewire\Livewire\ThreadEditScreen;
use Studeo\ForumLivewire\Livewire\ThreadShowScreen;

/**
 * Canonical registry mapping Studeo\Forum\Screens keys to Livewire screen components.
 */
final class ScreenComponents
{
    /**
     * @var array<string, class-string<Screen>>
     */
    private const array COMPONENTS = [
        'index' => IndexScreen::class,
        'channel' => ChannelScreen::class,
        'tag' => TagScreen::class,
        'search' => SearchScreen::class,
        'thread.show' => ThreadShowScreen::class,
        'thread.create' => ThreadCreateScreen::class,
        'thread.edit' => ThreadEditScreen::class,
        'bookmarks' => BookmarksScreen::class,
        'leaderboard' => LeaderboardScreen::class,
        'moderation' => ModerationScreen::class,
        'channels.manage' => ChannelsManageScreen::class,
        'tags.manage' => TagsManageScreen::class,
    ];

    /**
     * @return array<string, class-string<Screen>>
     */
    public static function all(): array
    {
        return self::COMPONENTS;
    }
}
