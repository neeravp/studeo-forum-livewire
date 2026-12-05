<div>
    @php
        $breadcrumbs = [
            ['label' => __('forum-livewire::forum.breadcrumbs.forum'), 'url' => $navigation['indexUrl']],
            ['label' => __('forum-livewire::forum.breadcrumbs.tag'), 'url' => $navigation['indexUrl']],
            ['label' => '#'.$tag['name'], 'url' => null],
        ];
    @endphp
    <x-forum-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-5 shadow-xs">
            <div class="space-y-1.5 min-w-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-(--forum-accent)">{{ __('forum-livewire::forum.tag.eyebrow') }}</span>
                <x-studeo::heading :level="1" size="xl" class="tracking-tight break-words">{{ __('forum-livewire::forum.tag.title', ['tag' => $tag['name']]) }}</x-studeo::heading>
                <p class="text-sm sm:text-base text-(--forum-muted)">{{ __('forum-livewire::forum.tag.subtitle', ['tag' => $tag['name']]) }}</p>
            </div>
            <x-studeo::badge variant="neutral" size="md" class="tabular-nums">
                {{ __('forum-livewire::forum.index.count_label', ['count' => $feed['pagination']['total']]) }}
            </x-studeo::badge>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <section class="space-y-4 lg:col-span-8 min-w-0">
                <x-forum-livewire::filter-toolbar :filters="$filters" />

                @if ($feed['items'] === [])
                    <x-forum-livewire::empty-state
                        :title="__('forum-livewire::forum.tag.empty_title')"
                        :description="$filters['hasActive'] ? __('forum-livewire::forum.tag.empty_filtered') : __('forum-livewire::forum.empty.index_empty')"
                        :action-label="$filters['hasActive'] ? __('forum-livewire::forum.filters.reset') : __('forum-livewire::forum.channel.all_channels')"
                        :wire-action="$filters['hasActive'] ? 'resetFilters' : null"
                        :action-url="$filters['hasActive'] ? null : $navigation['indexUrl']"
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
                    :index-url="$navigation['indexUrl']"
                    :sidebar-view="$navigation['shell']['discoverySidebarView'] ?? null"
                />
            </div>
        </div>
    </x-forum-livewire::shell>
</div>
