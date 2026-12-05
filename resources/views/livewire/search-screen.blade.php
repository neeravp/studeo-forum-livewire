<div>
    @php
        $breadcrumbs = [
            ['label' => __('forum-livewire::forum.breadcrumbs.forum'), 'url' => $navigation['indexUrl']],
            ['label' => __('forum-livewire::forum.breadcrumbs.search'), 'url' => null],
        ];
    @endphp
    <x-forum-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="space-y-1">
                    <x-studeo::heading :level="1" size="xl" class="tracking-tight">{{ __('forum-livewire::forum.search.title') }}</x-studeo::heading>
                    <p class="text-sm sm:text-base text-(--forum-muted)">{{ __('forum-livewire::forum.search.subtitle') }}</p>
                </div>
                @if ($hasQuery)
                    <x-studeo::badge variant="neutral" size="md" class="tabular-nums">
                        {{ __('forum-livewire::forum.search.results_for', ['count' => $feed['pagination']['total'], 'query' => $query]) }}
                    </x-studeo::badge>
                @endif
            </div>

            <form wire:submit="submitSearch" class="flex flex-wrap items-center gap-2.5">
                <div class="min-w-0 flex-1">
                    <x-studeo::input
                        type="search"
                        name="q"
                        wire:model="q"
                        :placeholder="__('forum-livewire::forum.search.input_placeholder')"
                        aria-label="{{ __('forum-livewire::forum.nav.search_label') }}"
                    />
                </div>
                <x-studeo::button type="submit" variant="primary" size="md">
                    {{ __('forum-livewire::forum.search.submit') }}
                </x-studeo::button>
                @if ($hasQuery)
                    <x-studeo::button type="button" variant="secondary" size="md" wire:click="clearSearch">
                        {{ __('forum-livewire::forum.search.clear') }}
                    </x-studeo::button>
                @endif
            </form>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <section class="space-y-4 lg:col-span-8 min-w-0">
                @if (! $hasQuery)
                    <x-forum-livewire::empty-state
                        :title="__('forum-livewire::forum.search.prompt_title')"
                        :description="__('forum-livewire::forum.search.prompt_description')"
                        :action-label="__('forum-livewire::forum.channel.all_channels')"
                        :action-url="$navigation['indexUrl']"
                    />
                @elseif ($feed['items'] === [])
                    <x-forum-livewire::empty-state
                        :title="__('forum-livewire::forum.search.empty_title')"
                        :description="__('forum-livewire::forum.search.empty_description')"
                        :action-label="__('forum-livewire::forum.search.clear')"
                        wire-action="clearSearch"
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
