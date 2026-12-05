@props(['navigation', 'breadcrumbs' => []])
@php
    $shell = array_merge([
        'stickyNav' => true,
        'showNav' => true,
        'showBrand' => true,
        'showPageHeader' => true,
        'heroView' => null,
        'discoverySidebarView' => null,
        'threadSidebarView' => null,
    ], is_array($navigation['shell'] ?? null) ? $navigation['shell'] : []);
    $hasHeroSlot = isset($hero) && $hero->isNotEmpty();
    $hasHeroView = $shell['heroView'] !== null && view()->exists($shell['heroView']);
@endphp
<div class="min-h-(--forum-shell-min-height) flex flex-col">
    @if ($hasHeroSlot || $hasHeroView)
        <div data-forum-host-hero>
            @if ($hasHeroSlot)
                {{ $hero }}
            @elseif ($hasHeroView)
                @include($shell['heroView'], ['navigation' => $navigation, 'screen' => $navigation['active']])
            @endif
        </div>
    @endif

    @if ($shell['showNav'])
        <header
            data-forum-nav
            data-forum-nav-sticky="{{ $shell['stickyNav'] ? 'true' : 'false' }}"
            class="{{ $shell['stickyNav'] ? 'studeo-forum-nav-sticky z-30' : 'relative z-20' }} border-b border-(--forum-border) bg-(--forum-surface)/95 backdrop-blur-xs"
        >
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center gap-2 sm:gap-5 min-w-0">
                    @if ($shell['showBrand'])
                        <a data-forum-nav-brand href="{{ $navigation['indexUrl'] }}" class="inline-flex items-center gap-2.5 font-semibold tracking-tight text-(--forum-text) hover:text-(--forum-accent) transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(color:--studeo-color-focus-ring) rounded-(--forum-radius-control)">
                            <span class="inline-flex size-8 items-center justify-center rounded-(--forum-radius-control) bg-(--forum-accent) text-(--forum-accent-foreground) shadow-xs">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                                </svg>
                            </span>
                            <span class="text-base font-bold">{{ __('forum-livewire::forum.nav.brand') }}</span>
                        </a>
                    @endif

                    <nav aria-label="Forum navigation" class="flex flex-wrap items-center gap-1 text-sm">
                        @php
                            $questionsActive = in_array($navigation['active'], ['index', 'channel', 'tag', 'thread.show'], true);
                            $leaderboardActive = $navigation['active'] === 'leaderboard' && $navigation['activeTab'] !== 'reputation';
                            $reputationActive = $navigation['active'] === 'leaderboard' && $navigation['activeTab'] === 'reputation';
                        @endphp
                        <a href="{{ $navigation['indexUrl'] }}"
                            @if ($questionsActive) aria-current="page" @endif
                            class="rounded-(--forum-radius-control) px-3 py-1.5 font-medium transition-colors {{ $questionsActive ? 'bg-[color-mix(in_srgb,var(--forum-accent)_12%,transparent)] text-(--forum-accent)' : 'text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-text)' }}">
                            {{ __('forum-livewire::forum.nav.questions') }}
                        </a>
                        <a href="{{ $navigation['leaderboardUrl'] }}"
                            @if ($leaderboardActive) aria-current="page" @endif
                            class="rounded-(--forum-radius-control) px-3 py-1.5 font-medium transition-colors {{ $leaderboardActive ? 'bg-[color-mix(in_srgb,var(--forum-accent)_12%,transparent)] text-(--forum-accent)' : 'text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-text)' }}">
                            {{ __('forum-livewire::forum.nav.leaderboard') }}
                        </a>
                        @if ($navigation['authenticated'] && $navigation['reputationUrl'] !== null)
                            <a href="{{ $navigation['reputationUrl'] }}"
                                @if ($reputationActive) aria-current="page" @endif
                                class="rounded-(--forum-radius-control) px-3 py-1.5 font-medium transition-colors {{ $reputationActive ? 'bg-[color-mix(in_srgb,var(--forum-accent)_12%,transparent)] text-(--forum-accent)' : 'text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-text)' }}">
                                {{ __('forum-livewire::forum.nav.reputation') }}
                            </a>
                        @endif
                        @foreach ($navigation['optionalLinks'] as $link)
                            <a href="{{ $link['url'] }}"
                                data-forum-nav-link="{{ $link['key'] }}"
                                @if ($link['active']) aria-current="page" @endif
                                class="rounded-(--forum-radius-control) px-3 py-1.5 font-medium transition-colors {{ $link['active'] ? 'bg-[color-mix(in_srgb,var(--forum-accent)_12%,transparent)] text-(--forum-accent)' : 'text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-text)' }}">
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </div>

                <form method="get" action="{{ $navigation['searchUrl'] }}" data-forum-search-form class="flex w-full items-center gap-2 sm:w-auto sm:min-w-64 lg:w-72">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-(--forum-muted)">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            type="search"
                            name="q"
                            value="{{ $navigation['searchQuery'] }}"
                            placeholder="{{ __('forum-livewire::forum.nav.search_placeholder') }}"
                            aria-label="{{ __('forum-livewire::forum.nav.search_label') }}"
                            class="h-9 w-full rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) pl-9 pr-3 text-sm text-(--forum-text) placeholder:text-(--forum-muted) transition-colors focus:border-(--forum-accent) focus:bg-(--forum-surface) focus:outline-none"
                        >
                    </div>
                    <button type="submit" class="inline-flex h-9 shrink-0 items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface) px-3 text-xs font-medium text-(--forum-text) transition-colors hover:border-(--forum-accent) hover:text-(--forum-accent) sm:hidden">
                        {{ __('forum-livewire::forum.nav.search_submit') }}
                    </button>
                </form>
            </div>
        </header>
    @endif

    <div class="mx-auto w-full max-w-7xl flex-1 space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        @if ($breadcrumbs !== [])
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs sm:text-sm text-(--forum-muted)">
                @foreach ($breadcrumbs as $crumb)
                    @if (! $loop->first)
                        <svg class="size-3.5 shrink-0 opacity-60" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    @endif
                    @if (! empty($crumb['url']) && ! $loop->last)
                        <a href="{{ $crumb['url'] }}" class="hover:text-(--forum-accent) transition-colors">{{ $crumb['label'] }}</a>
                    @else
                        <span class="font-medium text-(--forum-text)">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        {{ $slot }}
    </div>
</div>
