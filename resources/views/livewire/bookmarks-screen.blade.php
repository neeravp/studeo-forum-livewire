<div>
    @php
        $breadcrumbs = [
            ['label' => __('forum-livewire::forum.breadcrumbs.forum'), 'url' => $navigation['indexUrl']],
            ['label' => __('forum-livewire::forum.breadcrumbs.bookmarks'), 'url' => null],
        ];
    @endphp

    <x-forum-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="mx-auto max-w-4xl space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="space-y-1">
                    <x-studeo::heading :level="1" size="xl">{{ __('forum-livewire::forum.bookmarks.title') }}</x-studeo::heading>
                    <x-studeo::text class="text-sm text-(--forum-muted)">{{ __('forum-livewire::forum.bookmarks.subtitle') }}</x-studeo::text>
                </div>
                <span data-forum-bookmarks-count class="text-xs sm:text-sm font-medium tabular-nums text-(--forum-muted)">
                    {{ __('forum-livewire::forum.bookmarks.count_label', ['count' => $bookmarks['pagination']['total']]) }}
                </span>
            </div>

            @if ($actionError !== null)
                <x-studeo::alert variant="danger" data-forum-action-error>{{ $actionError }}</x-studeo::alert>
            @endif

            @if ($bookmarks['items'] === [])
                <x-forum-livewire::empty-state
                    :title="__('forum-livewire::forum.bookmarks.empty_title')"
                    :description="__('forum-livewire::forum.bookmarks.empty_description')"
                />
            @else
                <div class="space-y-4">
                    @foreach ($bookmarks['items'] as $item)
                        <article
                            data-forum-bookmark="{{ $item['targetType'] }}-{{ $item['targetId'] }}"
                            class="rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-5 shadow-xs space-y-3"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2 min-w-0">
                                    <x-studeo::badge variant="accent" size="sm">{{ $item['targetLabel'] }}</x-studeo::badge>
                                    <a
                                        href="{{ $item['url'] }}"
                                        class="truncate text-base font-semibold text-(--forum-text) hover:text-(--forum-accent) transition-colors"
                                    >
                                        {{ $item['threadTitle'] }}
                                    </a>
                                </div>

                                <button
                                    type="button"
                                    wire:click="removeBookmark('{{ $item['targetType'] }}', {{ $item['targetId'] }})"
                                    data-forum-unbookmark="{{ $item['targetType'] }}-{{ $item['targetId'] }}"
                                    aria-label="{{ __('forum-livewire::forum.thread.remove_bookmark') }}"
                                    title="{{ __('forum-livewire::forum.thread.remove_bookmark') }}"
                                    data-forum-tooltip="{{ __('forum-livewire::forum.thread.remove_bookmark') }}"
                                    class="studeo-forum-icon-btn inline-flex size-8 cursor-pointer items-center justify-center rounded-(--forum-radius-control) border border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_10%,transparent)] text-(--forum-accent) transition-colors hover:border-(--forum-danger) hover:bg-[color-mix(in_srgb,var(--forum-danger)_10%,transparent)] hover:text-(--forum-danger)"
                                >
                                    <x-forum-livewire::icon name="bookmark-solid" class="size-4" />
                                </button>
                            </div>

                            <div class="{{ $item['targetType'] === 'comment' ? 'studeo-forum-prose-inline' : 'studeo-forum-prose' }} text-sm min-w-0 overflow-x-auto break-words">
                                {!! $item['bodyHtml'] !!}
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-(--forum-border) pt-3 text-xs text-(--forum-muted)">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-(--forum-text)">{{ $item['author']['name'] }}</span>
                                    @if ($item['author']['username'] !== null)
                                        <span>{{ '@'.$item['author']['username'] }}</span>
                                    @endif
                                </div>
                                @if ($item['bookmarkedAtHuman'] !== '')
                                    <time datetime="{{ $item['bookmarkedAtIso'] }}">{{ $item['bookmarkedAtHuman'] }}</time>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <x-forum-livewire::pagination :pagination="$bookmarks['pagination']" />
            @endif
        </div>
    </x-forum-livewire::shell>
</div>
