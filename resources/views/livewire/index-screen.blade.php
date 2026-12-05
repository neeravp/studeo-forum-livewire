<div>
    <x-forum-livewire::shell :navigation="$navigation">
        @if (($navigation['shell']['showPageHeader'] ?? true))
            <div data-forum-page-header class="flex flex-wrap items-end justify-between gap-4 border-b border-(--forum-border) pb-5">
                <div class="space-y-1.5">
                    <x-studeo::heading :level="1" size="xl" class="tracking-tight">{{ __('forum-livewire::forum.index.title') }}</x-studeo::heading>
                    <p class="text-sm sm:text-base text-(--forum-muted)">{{ __('forum-livewire::forum.index.subtitle') }}</p>
                </div>
                <x-studeo::badge variant="neutral" size="md" class="tabular-nums">
                    {{ __('forum-livewire::forum.index.count_label', ['count' => $feed['pagination']['total']]) }}
                </x-studeo::badge>
            </div>
        @endif

        @if ($channels !== [])
            <div class="studeo-forum-scroll-strip flex items-center gap-2 overflow-x-auto pb-1 lg:hidden">
                @foreach ($channels as $channel)
                    <a href="{{ $channel['url'] }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-(--forum-border) bg-(--forum-surface) px-3 py-1.5 text-xs font-medium text-(--forum-text) hover:border-(--forum-accent) hover:text-(--forum-accent)">
                        <span>{{ $channel['name'] }}</span>
                        <span class="tabular-nums text-(--forum-muted)">{{ $channel['threadsCount'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <section class="space-y-4 lg:col-span-8 min-w-0">
                <x-forum-livewire::filter-toolbar :filters="$filters" />

                @if ($feed['items'] === [])
                    <x-forum-livewire::empty-state
                        :title="__('forum-livewire::forum.empty.index_title')"
                        :description="$filters['hasActive'] ? __('forum-livewire::forum.empty.index_filtered') : __('forum-livewire::forum.empty.index_empty')"
                        :action-label="$filters['hasActive'] ? __('forum-livewire::forum.filters.reset') : null"
                        :wire-action="$filters['hasActive'] ? 'resetFilters' : null"
                    />
                @else
                    <div data-forum-feed class="space-y-3">
                        @foreach ($feed['items'] as $thread)
                            <x-forum-livewire::thread-card :thread="$thread" />
                        @endforeach
                    </div>

                    <x-forum-livewire::pagination :pagination="$feed['pagination']" />
                @endif
            </section>

            <div class="lg:col-span-4 min-w-0">
                <x-forum-livewire::discovery-sidebar
                    :channels="$channels"
                    :tags="$tags"
                    :trending="$trending"
                    :popular="$popular"
                    :index-url="$navigation['indexUrl']"
                    :sidebar-view="$navigation['shell']['discoverySidebarView'] ?? null"
                />
            </div>
        </div>
    </x-forum-livewire::shell>
</div>
