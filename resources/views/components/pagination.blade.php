@props(['pagination', 'livewire' => true])
@if ($pagination['lastPage'] > 1)
    <nav
        data-forum-pagination
        aria-label="{{ __('forum-livewire::forum.pagination.nav_label') }}"
        class="flex flex-wrap items-center justify-between gap-3 rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) px-4 py-3 text-sm"
    >
        <p class="text-xs sm:text-sm text-(--forum-muted) tabular-nums">
            {{ __('forum-livewire::forum.pagination.summary', ['from' => $pagination['from'], 'to' => $pagination['to'], 'total' => $pagination['total']]) }}
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
            @if ($pagination['previousUrl'] !== null)
                <a
                    href="{{ $pagination['previousUrl'] }}"
                    @if ($livewire) wire:click.prevent="gotoPage({{ $pagination['currentPage'] - 1 }})" @endif
                    class="inline-flex h-8 items-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface) px-3 text-xs sm:text-sm font-medium text-(--forum-text) transition-colors hover:border-(--forum-accent) hover:text-(--forum-accent)"
                >
                    {{ __('forum-livewire::forum.pagination.previous') }}
                </a>
            @endif

            @foreach ($pagination['pages'] as $entry)
                @if ($entry['page'] === null)
                    <span class="px-1.5 text-xs text-(--forum-muted)">...</span>
                @elseif ($entry['current'])
                    <span
                        aria-current="page"
                        class="inline-flex size-8 items-center justify-center rounded-(--forum-radius-control) bg-(--forum-accent) text-xs sm:text-sm font-semibold tabular-nums text-(--forum-accent-foreground)"
                    >
                        {{ $entry['page'] }}
                    </span>
                @else
                    <a
                        href="{{ $entry['url'] }}"
                        @if ($livewire) wire:click.prevent="gotoPage({{ $entry['page'] }})" @endif
                        aria-label="{{ __('forum-livewire::forum.pagination.page_label', ['page' => $entry['page']]) }}"
                        class="inline-flex size-8 items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface) text-xs sm:text-sm font-medium tabular-nums text-(--forum-text) transition-colors hover:border-(--forum-accent) hover:text-(--forum-accent)"
                    >
                        {{ $entry['page'] }}
                    </a>
                @endif
            @endforeach

            @if ($pagination['nextUrl'] !== null)
                <a
                    href="{{ $pagination['nextUrl'] }}"
                    @if ($livewire) wire:click.prevent="gotoPage({{ $pagination['currentPage'] + 1 }})" @endif
                    class="inline-flex h-8 items-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface) px-3 text-xs sm:text-sm font-medium text-(--forum-text) transition-colors hover:border-(--forum-accent) hover:text-(--forum-accent)"
                >
                    {{ __('forum-livewire::forum.pagination.next') }}
                </a>
            @endif
        </div>
    </nav>
@endif
