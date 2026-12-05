@props(['thread'])
<article
    data-forum-thread-card
    data-thread-slug="{{ $thread['slug'] }}"
    class="group rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-4 sm:p-5 shadow-xs transition-colors hover:border-[color-mix(in_srgb,var(--forum-accent)_45%,var(--forum-border))]"
>
    <div class="flex items-start gap-3.5 sm:gap-4">
        <div
            data-forum-thread-votes
            class="flex w-11 shrink-0 flex-col items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) px-1.5 py-2 text-center tabular-nums"
        >
            <x-forum-livewire::icon name="chevron-up" class="size-3.5 text-(--forum-muted)" />
            <span class="text-sm font-bold leading-tight text-(--forum-text)">{{ $thread['likesCount'] }}</span>
            <span class="sr-only">{{ __('forum-livewire::forum.metrics.votes') }}</span>
        </div>

        <div class="min-w-0 flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-1.5">
                @if ($thread['isSolved'])
                    <x-studeo::badge variant="success" size="sm" data-forum-thread-status="solved" class="inline-flex items-center gap-1 font-semibold">
                        <x-forum-livewire::icon name="check-circle-solid" class="size-3.5" />
                        <span>{{ __('forum-livewire::forum.badges.solved') }}</span>
                    </x-studeo::badge>
                @else
                    <x-studeo::badge variant="neutral" size="sm" data-forum-thread-status="open">
                        {{ __('forum-livewire::forum.thread.status_open') }}
                    </x-studeo::badge>
                @endif
                @if ($thread['isPinned'])
                    <x-studeo::badge variant="accent" size="sm">{{ __('forum-livewire::forum.badges.pinned') }}</x-studeo::badge>
                @endif
                @if ($thread['isLocked'])
                    <x-studeo::badge variant="warning" size="sm">{{ __('forum-livewire::forum.badges.locked') }}</x-studeo::badge>
                @endif
                @if ($thread['channelName'] !== null && $thread['channelUrl'] !== null)
                    <a href="{{ $thread['channelUrl'] }}" class="inline-flex items-center rounded-full border border-(--forum-border) bg-(--forum-surface-subtle) px-2.5 py-0.5 text-xs font-medium text-(--forum-muted) transition-colors hover:border-(--forum-accent) hover:text-(--forum-accent)">
                        {{ $thread['channelName'] }}
                    </a>
                @endif
            </div>

            <h2 class="text-base sm:text-lg font-semibold leading-snug tracking-tight break-words">
                <a href="{{ $thread['url'] }}" class="rounded-xs text-(--forum-text) transition-colors group-hover:text-(--forum-accent) focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-(color:--studeo-color-focus-ring)">
                    {{ $thread['title'] }}
                </a>
            </h2>

            @if ($thread['excerpt'] !== '')
                <p class="line-clamp-2 text-sm leading-relaxed text-(--forum-muted) break-words">
                    {{ $thread['excerpt'] }}
                </p>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach ($thread['tags'] as $tag)
                        <a href="{{ $tag['url'] }}" class="inline-flex items-center rounded-full border border-(--forum-border) bg-(--forum-surface-subtle) px-2.5 py-0.5 text-xs font-medium text-(--forum-muted) transition-colors hover:border-(--forum-accent) hover:text-(--forum-accent)">
                            #{{ $tag['name'] }}
                        </a>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs text-(--forum-muted) min-w-0">
                    <div class="inline-flex items-center gap-3 tabular-nums">
                        <span
                            data-forum-thread-answers
                            class="inline-flex items-center gap-1 {{ $thread['isSolved'] ? 'font-semibold text-(--forum-success)' : '' }}"
                        >
                            <x-forum-livewire::icon name="chat-bubble-left" class="size-3.5" />
                            <span>{{ $thread['answersCount'] }}</span>
                            <span class="sr-only">{{ __('forum-livewire::forum.metrics.answers') }}</span>
                        </span>
                        <span data-forum-thread-views-count class="inline-flex items-center gap-1">
                            <x-forum-livewire::icon name="eye" class="size-3.5" />
                            <span>{{ $thread['viewsCount'] }}</span>
                            <span class="sr-only">{{ __('forum-livewire::forum.metrics.views') }}</span>
                        </span>
                    </div>

                    <span aria-hidden="true">·</span>

                    <div class="flex items-center gap-1.5 min-w-0">
                        <x-studeo::avatar :name="$thread['author']['name']" :src="$thread['author']['avatarUrl']" size="xs" />
                        <span class="truncate font-medium text-(--forum-text)">{{ $thread['author']['name'] }}</span>
                        @if ($thread['author']['username'] !== null)
                            <span class="truncate">{{ '@'.$thread['author']['username'] }}</span>
                        @endif
                        @if ($thread['createdAtHuman'] !== '')
                            <span aria-hidden="true">·</span>
                            <time datetime="{{ $thread['createdAtIso'] }}" class="whitespace-nowrap">{{ $thread['createdAtHuman'] }}</time>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</article>
