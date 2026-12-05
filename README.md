# Studeo Forum Livewire

Livewire 4 frontend integration for [studeo/forum](https://github.com/neeravp/studeo-forum) built with `studeo/blade-ui` and `studeo/seo`.

<!-- generated:contents -->
- [Status](#status)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration and gallery](#configuration-and-gallery)
<!-- /generated:contents -->

## Status

Published for the maintainer's own use and offered as-is under the MIT license. The version line is `0.x`: a minor release may break, so pin `^0.1`. Issues and pull requests may go unanswered; forks are welcome. Security reports go through the private reporting route in [SECURITY.md](SECURITY.md).

## Requirements

- PHP `^8.4`
- Laravel `^13.0`
- Livewire `^4.4`
- `studeo/forum`, `studeo/blade-ui`, `studeo/seo`, `studeo/images`
- Tailwind CSS `^4.0` in the consuming application

## Installation

Install the package via Composer (mutually exclusive with `studeo/forum-inertia-vue`):

```bash
composer require studeo/forum-livewire:^0.1
```

Run the core Forum installer if not already configured, then run the non-destructive frontend guide command:

```bash
php artisan forum:install
php artisan forum-livewire:install
```

Optionally publish `config/forum-livewire.php`:

```bash
php artisan vendor:publish --tag=forum-livewire-config
```

Add the CSS and JS imports recommended by `forum-livewire:install` to your host Vite entries (`resources/css/app.css` and `resources/js/app.js`), bind `Studeo\Forum\Contracts\ForumAuthorizer` and `Studeo\Forum\Contracts\ForumAuthorContract` in your application service provider, and build assets with `npm run build`.

## Configuration and gallery

`config/forum-livewire.php` exposes `layout`, `middleware`, `login_route`, host-embedding toggles (`sticky_nav`, `show_nav`, `show_brand`, `show_page_header`), and optional host Blade view hooks (`hero_view`, `discovery_sidebar_view`, `thread_sidebar_view`). Host themes can also override `--forum-nav-top` (sticky subnavigation offset) and `--forum-shell-min-height` CSS custom properties alongside `--forum-*` palette tokens.

In `local` and `testing` environments, visit `/forum-livewire-gallery` to inspect canonical screen status (`Studeo\Forum\Screens`) and CSS token integration.
