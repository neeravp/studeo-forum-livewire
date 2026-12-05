@props(['comments' => []])
@if ($comments !== [])
    <div class="mt-5 border-t border-(--forum-border) pt-3.5">
        <h3 class="sr-only">{{ __('forum-livewire::forum.thread.comments_heading') }}</h3>
        <ul class="divide-y divide-(--forum-border)">
            @foreach ($comments as $comment)
                <li
                    id="{{ $comment['domId'] }}"
                    data-forum-comment="{{ $comment['id'] }}"
                    data-viewer-vote="{{ $comment['viewerVote'] ?? '' }}"
                    data-viewer-bookmarked="{{ $comment['viewerBookmarked'] ? 'true' : 'false' }}"
                    class="studeo-forum-anchor-target flex flex-col gap-1.5 rounded-(--forum-radius-control) px-2 py-2.5 text-xs sm:text-sm"
                >
                    <div class="studeo-forum-prose-inline break-words">
                        {!! $comment['bodyHtml'] !!}
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-(--forum-muted)">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 tabular-nums {{ $comment['viewerVote'] === 'like' ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_12%,transparent)] font-semibold text-(--forum-accent)' : 'border-(--forum-border) bg-(--forum-surface-subtle)' }}"
                            >
                                <x-forum-livewire::icon name="chevron-up" class="size-3" />
                                <span>{{ $comment['score'] }}</span>
                            </span>
                            @if ($comment['viewerBookmarked'])
                                <span
                                    aria-label="{{ __('forum-livewire::forum.thread.viewer_bookmarked') }}"
                                    title="{{ __('forum-livewire::forum.thread.viewer_bookmarked') }}"
                                    class="inline-flex items-center rounded-full border border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_10%,transparent)] p-1 text-(--forum-accent)"
                                >
                                    <x-forum-livewire::icon name="bookmark-solid" class="size-3" />
                                </span>
                            @endif
                            <span class="font-medium text-(--forum-text)">{{ $comment['author']['name'] }}</span>
                            @if ($comment['author']['username'] !== null)
                                <span>{{ '@'.$comment['author']['username'] }}</span>
                            @endif
                            @if ($comment['createdAtHuman'] !== '')
                                <span aria-hidden="true">·</span>
                                <time datetime="{{ $comment['createdAtIso'] }}">{{ $comment['createdAtHuman'] }}</time>
                            @endif
                        </div>

                        <div class="flex items-center gap-1">
                            <a
                                href="#{{ $comment['domId'] }}"
                                data-forum-comment-permalink="{{ $comment['id'] }}"
                                aria-label="{{ __('forum-livewire::forum.thread.comment_permalink') }}"
                                title="{{ __('forum-livewire::forum.thread.comment_permalink') }}"
                                data-forum-tooltip="{{ __('forum-livewire::forum.thread.comment_permalink') }}"
                                class="studeo-forum-icon-btn inline-flex size-7 items-center justify-center rounded-(--forum-radius-control) text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-accent) transition-colors"
                            >
                                <x-forum-livewire::icon name="hashtag" class="size-3.5" />
                            </a>
                            <button
                                type="button"
                                wire:click="openShare('comment', {{ $comment['id'] }})"
                                data-forum-share-trigger="comment-{{ $comment['id'] }}"
                                aria-label="{{ __('forum-livewire::forum.thread.share_comment') }}"
                                title="{{ __('forum-livewire::forum.thread.share_comment') }}"
                                data-forum-tooltip="{{ __('forum-livewire::forum.thread.share_comment') }}"
                                class="studeo-forum-icon-btn inline-flex size-7 cursor-pointer items-center justify-center rounded-(--forum-radius-control) text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-accent) transition-colors"
                            >
                                <x-forum-livewire::icon name="share" class="size-3.5" />
                            </button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endif
