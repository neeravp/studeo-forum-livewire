<div class="mt-5 border-t border-(--forum-border) pt-3.5 space-y-3" data-forum-comment-section="{{ $targetType }}-{{ $targetId }}">
    @if ($actionError !== null)
        <x-studeo::alert variant="danger" data-forum-comment-error>{{ $actionError }}</x-studeo::alert>
    @endif

    @if ($comments !== [])
        <h3 class="sr-only">{{ __('forum-livewire::forum.thread.comments_heading') }}</h3>
        <ul class="divide-y divide-(--forum-border)">
            @foreach ($comments as $comment)
                <li
                    id="{{ $comment['domId'] }}"
                    wire:key="comment-item-{{ $comment['id'] }}"
                    data-forum-comment="{{ $comment['id'] }}"
                    data-viewer-vote="{{ $comment['viewerVote'] ?? '' }}"
                    data-viewer-bookmarked="{{ $comment['viewerBookmarked'] ? 'true' : 'false' }}"
                    class="studeo-forum-anchor-target flex flex-col gap-2 rounded-(--forum-radius-control) px-2 py-2.5 text-xs sm:text-sm"
                >
                    @if ($editingCommentId === $comment['id'])
                        <form wire:submit="saveEdit" class="space-y-2" data-forum-comment-edit-form="{{ $comment['id'] }}">
                            <x-studeo::textarea
                                wire:model="editBody"
                                rows="2"
                                :error="$errors->first('editBody')"
                            />
                            <div class="flex items-center justify-end gap-2">
                                <x-studeo::button type="button" variant="secondary" size="sm" wire:click="cancelEdit">
                                    {{ __('forum-livewire::forum.thread.cancel') }}
                                </x-studeo::button>
                                <x-studeo::button type="submit" variant="primary" size="sm" data-forum-save-comment-edit>
                                    {{ __('forum-livewire::forum.thread.save_comment') }}
                                </x-studeo::button>
                            </div>
                        </form>
                    @else
                        <div class="studeo-forum-prose-inline break-words">
                            {!! $comment['bodyHtml'] !!}
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-(--forum-muted)">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($comment['canVote'])
                                    <button
                                        type="button"
                                        wire:click="toggleReaction({{ $comment['id'] }}, 'like')"
                                        data-forum-comment-like="{{ $comment['id'] }}"
                                        aria-label="{{ __('forum-livewire::forum.thread.upvote') }}"
                                        title="{{ __('forum-livewire::forum.thread.upvote') }}"
                                        data-forum-tooltip="{{ __('forum-livewire::forum.thread.upvote') }}"
                                        aria-pressed="{{ $comment['viewerVote'] === 'like' ? 'true' : 'false' }}"
                                        class="studeo-forum-icon-btn inline-flex cursor-pointer items-center gap-1 rounded-full border px-2 py-0.5 tabular-nums transition-colors {{ $comment['viewerVote'] === 'like' ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_12%,transparent)] font-semibold text-(--forum-accent)' : 'border-(--forum-border) bg-(--forum-surface-subtle) hover:border-(--forum-accent) hover:text-(--forum-accent)' }}"
                                    >
                                        <x-forum-livewire::icon name="chevron-up" class="size-3.5" />
                                        <span>{{ $comment['score'] }}</span>
                                    </button>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 tabular-nums {{ $comment['viewerVote'] === 'like' ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_12%,transparent)] font-semibold text-(--forum-accent)' : 'border-(--forum-border) bg-(--forum-surface-subtle)' }}"
                                    >
                                        <x-forum-livewire::icon name="chevron-up" class="size-3.5" />
                                        <span>{{ $comment['score'] }}</span>
                                    </span>
                                @endif

                                @if ($comment['canBookmark'])
                                    <button
                                        type="button"
                                        wire:click="toggleReaction({{ $comment['id'] }}, 'bookmark')"
                                        data-forum-comment-bookmark="{{ $comment['id'] }}"
                                        aria-label="{{ $comment['viewerBookmarked'] ? __('forum-livewire::forum.thread.bookmarked') : __('forum-livewire::forum.thread.bookmark') }}"
                                        title="{{ $comment['viewerBookmarked'] ? __('forum-livewire::forum.thread.bookmarked') : __('forum-livewire::forum.thread.bookmark') }}"
                                        data-forum-tooltip="{{ $comment['viewerBookmarked'] ? __('forum-livewire::forum.thread.bookmarked') : __('forum-livewire::forum.thread.bookmark') }}"
                                        aria-pressed="{{ $comment['viewerBookmarked'] ? 'true' : 'false' }}"
                                        class="studeo-forum-icon-btn inline-flex size-7 cursor-pointer items-center justify-center rounded-full border transition-colors {{ $comment['viewerBookmarked'] ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_10%,transparent)] text-(--forum-accent)' : 'border-(--forum-border) bg-(--forum-surface-subtle) hover:border-(--forum-accent) hover:text-(--forum-accent)' }}"
                                    >
                                        <x-forum-livewire::icon :name="$comment['viewerBookmarked'] ? 'bookmark-solid' : 'bookmark'" class="size-3.5" />
                                    </button>
                                @elseif ($comment['viewerBookmarked'])
                                    <span
                                        aria-label="{{ __('forum-livewire::forum.thread.viewer_bookmarked') }}"
                                        title="{{ __('forum-livewire::forum.thread.viewer_bookmarked') }}"
                                        class="inline-flex size-7 items-center justify-center rounded-full border border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_10%,transparent)] text-(--forum-accent)"
                                    >
                                        <x-forum-livewire::icon name="bookmark-solid" class="size-3.5" />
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

                            <div class="flex flex-wrap items-center gap-1">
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
                                    data-forum-copy
                                    data-forum-copy-value="{{ $comment['shareUrl'] }}"
                                    data-forum-copied-label="{{ __('forum-livewire::forum.share.copied') }}"
                                    aria-label="{{ __('forum-livewire::forum.thread.copy_comment_link') }}"
                                    title="{{ __('forum-livewire::forum.thread.copy_comment_link') }}"
                                    data-forum-tooltip="{{ __('forum-livewire::forum.thread.copy_comment_link') }}"
                                    data-forum-tooltip-copied="{{ __('forum-livewire::forum.share.copied') }}"
                                    class="studeo-forum-icon-btn inline-flex size-7 cursor-pointer items-center justify-center rounded-(--forum-radius-control) text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-accent) transition-colors"
                                >
                                    <span data-forum-copy-default class="inline-flex items-center">
                                        <x-forum-livewire::icon name="link" class="size-3.5" />
                                    </span>
                                    <span data-forum-copy-done class="hidden items-center text-(--forum-success)">
                                        <x-forum-livewire::icon name="check" class="size-3.5" />
                                    </span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="openShare({{ $comment['id'] }})"
                                    data-forum-share-trigger="comment-{{ $comment['id'] }}"
                                    aria-label="{{ __('forum-livewire::forum.thread.share_comment') }}"
                                    title="{{ __('forum-livewire::forum.thread.share_comment') }}"
                                    data-forum-tooltip="{{ __('forum-livewire::forum.thread.share_comment') }}"
                                    class="studeo-forum-icon-btn inline-flex size-7 cursor-pointer items-center justify-center rounded-(--forum-radius-control) text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-accent) transition-colors"
                                >
                                    <x-forum-livewire::icon name="share" class="size-3.5" />
                                </button>
                                @if ($comment['canEdit'])
                                    <button
                                        type="button"
                                        wire:click="startEdit({{ $comment['id'] }}, {{ \Illuminate\Support\Js::from($comment['body']) }})"
                                        data-forum-edit-comment="{{ $comment['id'] }}"
                                        aria-label="{{ __('forum-livewire::forum.thread.edit_comment') }}"
                                        title="{{ __('forum-livewire::forum.thread.edit_comment') }}"
                                        data-forum-tooltip="{{ __('forum-livewire::forum.thread.edit_comment') }}"
                                        class="studeo-forum-icon-btn inline-flex size-7 cursor-pointer items-center justify-center rounded-(--forum-radius-control) text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-accent) transition-colors"
                                    >
                                        <x-forum-livewire::icon name="pencil-square" class="size-3.5" />
                                    </button>
                                @endif
                                @if ($comment['canDelete'])
                                    <button
                                        type="button"
                                        wire:click="deleteComment({{ $comment['id'] }})"
                                        data-forum-delete-comment="{{ $comment['id'] }}"
                                        aria-label="{{ __('forum-livewire::forum.thread.delete_comment') }}"
                                        title="{{ __('forum-livewire::forum.thread.delete_comment') }}"
                                        data-forum-tooltip="{{ __('forum-livewire::forum.thread.delete_comment') }}"
                                        class="studeo-forum-icon-btn inline-flex size-7 cursor-pointer items-center justify-center rounded-(--forum-radius-control) text-(--forum-danger) hover:bg-(--forum-surface-subtle) transition-colors"
                                    >
                                        <x-forum-livewire::icon name="trash" class="size-3.5" />
                                    </button>
                                @endif
                                @if ($comment['canFlag'])
                                    <button
                                        type="button"
                                        wire:click="openFlag({{ $comment['id'] }})"
                                        data-forum-flag-trigger="comment-{{ $comment['id'] }}"
                                        aria-label="{{ __('forum-livewire::forum.thread.flag_comment') }}"
                                        title="{{ __('forum-livewire::forum.thread.flag_comment') }}"
                                        data-forum-tooltip="{{ __('forum-livewire::forum.thread.flag_comment') }}"
                                        class="studeo-forum-icon-btn inline-flex size-7 cursor-pointer items-center justify-center rounded-(--forum-radius-control) text-(--forum-muted) hover:bg-(--forum-surface-subtle) hover:text-(--forum-warning) transition-colors"
                                    >
                                        <x-forum-livewire::icon name="flag" class="size-3.5" />
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($canCreate && ! $isLocked)
        @if ($composerOpen)
            <form wire:submit="createComment" class="space-y-2 pt-1" data-forum-comment-create-form="{{ $targetType }}-{{ $targetId }}">
                <x-studeo::textarea
                    wire:model="newBody"
                    rows="2"
                    :placeholder="__('forum-livewire::forum.thread.comment_placeholder')"
                    :error="$errors->first('newBody')"
                />
                <div class="flex items-center justify-end gap-2">
                    <x-studeo::button type="button" variant="secondary" size="sm" wire:click="closeComposer">
                        {{ __('forum-livewire::forum.thread.cancel') }}
                    </x-studeo::button>
                    <x-studeo::button type="submit" variant="primary" size="sm" data-forum-submit-comment>
                        {{ __('forum-livewire::forum.thread.post_comment') }}
                    </x-studeo::button>
                </div>
            </form>
        @else
            <button
                type="button"
                wire:click="openComposer"
                data-forum-add-comment="{{ $targetType }}-{{ $targetId }}"
                class="inline-flex cursor-pointer items-center text-xs font-medium text-(--forum-muted) hover:text-(--forum-accent) transition-colors"
            >
                + {{ __('forum-livewire::forum.thread.add_comment') }}
            </button>
        @endif
    @endif
</div>
