<?php

declare(strict_types=1);

return [
    /*
    | The Blade layout view wrapping every Studeo Forum Livewire screen.
    */
    'layout' => 'forum-livewire::layouts.app',

    /*
    | Route middleware applied to every Forum Livewire screen route.
    */
    'middleware' => ['web'],

    /*
    | Named route used to redirect unauthenticated visitors on gated screens.
    | When absent or empty, gated screens return HTTP 401 instead.
    */
    'login_route' => 'login',

    /*
    | Controls whether the package subnavigation header sticks to the top
    | (using --forum-nav-top) or flows normally inside a host layout.
    */
    'sticky_nav' => true,

    /*
    | Controls whether the package subnavigation bar renders at all.
    */
    'show_nav' => true,

    /*
    | Controls whether the package brand mark renders inside the subnavigation.
    | Host applications wrapping the forum in a hero header may set this to false.
    */
    'show_brand' => true,

    /*
    | Controls whether the default Forum index page header renders above the feed.
    */
    'show_page_header' => true,

    /*
    | Optional Blade view name rendered above the Forum navigation shell.
    */
    'hero_view' => null,

    /*
    | Optional Blade view name rendered in the discovery sidebar.
    */
    'discovery_sidebar_view' => null,

    /*
    | Optional Blade view name rendered in the thread detail sidebar.
    */
    'thread_sidebar_view' => null,
];
