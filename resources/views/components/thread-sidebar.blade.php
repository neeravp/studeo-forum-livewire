@props(['thread', 'relatedThreads' => [], 'sidebarView' => null])
<aside class="space-y-5">
    @if (isset($before) && $before->isNotEmpty())
        <div data-forum-host-sidebar="thread">
            {{ $before }}
        </div>
    @elseif ($sidebarView !== null && view()->exists($sidebarView))
        <div data-forum-host-sidebar="thread">
            @include($sidebarView, ['thread' => $thread, 'relatedThreads' => $relatedThreads])
        </div>
    @endif

    <x-studeo::card>
        <x-slot:header>
            <x-studeo::heading :level="2" size="sm">{{ __('forum-livewire::forum.thread.details_heading') }}</x-studeo::heading>
        </x-slot:header>

        <dl class="space-y-2.5 text-sm">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-(--forum-muted)">{{ __('forum-livewire::forum.thread.channel_label') }}</dt>
                <dd>
                    <a href="{{ $thread['channelUrl'] }}" class="font-medium text-(--forum-accent) hover:underline">
                        {{ $thread['channelName'] }}
                    </a>
                </dd>
            </div>
            <div class="flex items-center justify-between gap-2">
                <dt class="text-(--forum-muted)">{{ __('forum-livewire::forum.thread.status_label') }}</dt>
                <dd>
                    <x-studeo::badge :variant="$thread['isSolved'] ? 'success' : 'neutral'" size="sm">
                        {{ $thread['isSolved'] ? __('forum-livewire::forum.thread.status_solved') : __('forum-livewire::forum.thread.status_open') }}
                    </x-studeo::badge>
                </dd>
            </div>
            <div class="flex items-center justify-between gap-2 tabular-nums">
                <dt class="text-(--forum-muted)">{{ ucfirst(__('forum-livewire::forum.metrics.answers')) }}</dt>
                <dd class="font-semibold text-(--forum-text)">{{ $thread['answersCount'] }}</dd>
            </div>
            <div class="flex items-center justify-between gap-2 tabular-nums">
                <dt class="text-(--forum-muted)">{{ ucfirst(__('forum-livewire::forum.metrics.views')) }}</dt>
                <dd class="font-semibold text-(--forum-text)">{{ $thread['viewsCount'] }}</dd>
            </div>
        </dl>
    </x-studeo::card>

    <x-studeo::card data-forum-related-threads>
        <x-slot:header>
            <x-studeo::heading :level="2" size="sm">{{ __('forum-livewire::forum.thread.related_heading') }}</x-studeo::heading>
        </x-slot:header>

        @if ($relatedThreads === [])
            <p class="text-sm text-(--forum-muted)">{{ __('forum-livewire::forum.thread.related_empty') }}</p>
        @else
            <ul class="space-y-3">
                @foreach ($relatedThreads as $item)
                    <li class="space-y-1 border-b border-(--forum-border) pb-3 last:border-b-0 last:pb-0">
                        <a href="{{ $item['url'] }}" class="block text-sm font-medium leading-snug text-(--forum-text) hover:text-(--forum-accent) transition-colors break-words">
                            {{ $item['title'] }}
                        </a>
                        <div class="flex flex-wrap items-center gap-2 text-xs tabular-nums text-(--forum-muted)">
                            @if ($item['isSolved'])
                                <span class="font-semibold text-(--forum-success)">{{ __('forum-livewire::forum.badges.solved') }}</span>
                                <span aria-hidden="true">·</span>
                            @endif
                            <span>{{ $item['likesCount'] }} {{ __('forum-livewire::forum.metrics.votes') }}</span>
                            <span>{{ $item['answersCount'] }} {{ __('forum-livewire::forum.metrics.answers') }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-studeo::card>

    @if (isset($after) && $after->isNotEmpty())
        {{ $after }}
    @endif
</aside>
