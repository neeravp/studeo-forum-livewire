@props(['filters'])
<div class="flex flex-wrap items-center justify-between gap-3 rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-2 sm:px-3 sm:py-2.5 shadow-xs">
    <div class="flex flex-wrap items-center gap-1" role="group" aria-label="Sort discussions">
        @foreach (\Studeo\ForumLivewire\Support\ForumListingQuery::SORTS as $sortOption)
            @php
                $isActiveSort = $filters['sort'] === $sortOption;
            @endphp
            <button
                type="button"
                wire:click="selectSort('{{ $sortOption }}')"
                data-forum-sort="{{ $sortOption }}"
                aria-pressed="{{ $isActiveSort ? 'true' : 'false' }}"
                class="inline-flex h-8 cursor-pointer items-center rounded-(--forum-radius-control) px-2.5 text-xs sm:text-sm font-medium transition-colors {{ $isActiveSort ? 'bg-(--forum-accent) text-(--forum-accent-foreground) shadow-xs' : 'text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-text)' }}"
            >
                {{ __("forum-livewire::forum.filters.sorts.{$sortOption}") }}
            </button>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center gap-1.5">
        <span class="text-xs font-medium text-(--forum-muted) mr-1 hidden sm:inline">{{ __('forum-livewire::forum.filters.status_label') }}:</span>
        @foreach (\Studeo\ForumLivewire\Support\ForumListingQuery::STATUSES as $statusOption)
            @php
                $isActiveStatus = $filters['status'] === $statusOption;
                $statusHook = $statusOption !== '' ? $statusOption : 'all';
            @endphp
            <button
                type="button"
                wire:click="selectStatus('{{ $statusOption }}')"
                data-forum-status="{{ $statusHook }}"
                aria-pressed="{{ $isActiveStatus ? 'true' : 'false' }}"
                class="inline-flex h-7 cursor-pointer items-center rounded-full border px-2.5 text-xs font-medium transition-colors {{ $isActiveStatus ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_12%,transparent)] text-(--forum-accent)' : 'border-(--forum-border) text-(--forum-muted) hover:border-(--forum-text) hover:text-(--forum-text)' }}"
            >
                {{ __("forum-livewire::forum.filters.statuses.{$statusOption}") }}
            </button>
        @endforeach

        @if ($filters['hasActive'])
            <button
                type="button"
                wire:click="resetFilters"
                data-forum-filters-reset
                class="inline-flex h-7 cursor-pointer items-center rounded-(--forum-radius-control) px-2 text-xs font-medium text-(--forum-muted) underline decoration-dotted underline-offset-2 hover:text-(--forum-accent)"
            >
                {{ __('forum-livewire::forum.filters.reset') }}
            </button>
        @endif
    </div>
</div>
