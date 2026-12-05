<div>
    @php
        $breadcrumbs = [
            ['label' => __('forum-livewire::forum.breadcrumbs.forum'), 'url' => $navigation['indexUrl']],
            ['label' => $thread['channelName'], 'url' => $thread['channelUrl']],
            ['label' => $thread['title'], 'url' => null],
        ];
    @endphp
    <x-forum-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($thread['isPinned'])
                        <x-studeo::badge variant="accent" size="sm">{{ __('forum-livewire::forum.badges.pinned') }}</x-studeo::badge>
                    @endif
                    @if ($thread['isSolved'])
                        <x-studeo::badge variant="success" size="sm">{{ __('forum-livewire::forum.badges.solved') }}</x-studeo::badge>
                    @endif
                    @if ($thread['isLocked'])
                        <x-studeo::badge variant="warning" size="sm">{{ __('forum-livewire::forum.badges.locked') }}</x-studeo::badge>
                    @endif
                    @if (! $thread['isEnabled'])
                        <x-studeo::badge variant="neutral" size="sm">{{ __('forum-livewire::forum.badges.disabled') }}</x-studeo::badge>
                    @endif
                    <a
                        href="{{ $thread['channelUrl'] }}"
                        class="inline-flex items-center rounded-full border border-(--forum-border) bg-(--forum-surface-subtle) px-2.5 py-0.5 text-xs font-medium text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent) transition-colors"
                    >
                        {{ $thread['channelName'] }}
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($thread['canPin'] || $thread['canLock'] || $thread['canEnable'])
                        <div data-forum-thread-mod-controls class="inline-flex flex-wrap items-center gap-1.5">
                            @if ($thread['canPin'])
                                <x-studeo::button type="button" variant="secondary" size="sm" wire:click="toggleThreadState('pin')" data-forum-toggle-pin>
                                    {{ $thread['isPinned'] ? __('forum-livewire::forum.thread.unpin') : __('forum-livewire::forum.thread.pin') }}
                                </x-studeo::button>
                            @endif
                            @if ($thread['canLock'])
                                <x-studeo::button type="button" variant="secondary" size="sm" wire:click="toggleThreadState('lock')" data-forum-toggle-lock>
                                    {{ $thread['isLocked'] ? __('forum-livewire::forum.thread.unlock') : __('forum-livewire::forum.thread.lock') }}
                                </x-studeo::button>
                            @endif
                            @if ($thread['canEnable'])
                                <x-studeo::button type="button" variant="secondary" size="sm" wire:click="toggleThreadState('enable')" data-forum-toggle-enable>
                                    {{ $thread['isEnabled'] ? __('forum-livewire::forum.thread.disable') : __('forum-livewire::forum.thread.enable') }}
                                </x-studeo::button>
                            @endif
                        </div>
                    @endif
                    @if ($thread['editUrl'] !== null)
                        <x-studeo::link variant="button" :href="$thread['editUrl']" data-forum-edit-thread>{{ __('forum-livewire::forum.thread.edit') }}</x-studeo::link>
                    @endif
                    @if ($thread['canDelete'])
                        <div data-forum-confirm-group class="inline-flex items-center gap-1.5">
                            <x-studeo::button type="button" variant="danger" size="sm" data-forum-confirm-arm data-forum-delete-thread-trigger>
                                {{ __('forum-livewire::forum.thread.delete') }}
                            </x-studeo::button>
                            <div data-forum-confirm-panel class="hidden">
                                <div class="inline-flex items-center gap-1.5">
                                    <x-studeo::button type="button" variant="danger" size="sm" wire:click="deleteThread" data-forum-confirm-delete-thread>
                                        {{ __('forum-livewire::forum.thread.confirm_delete') }}
                                    </x-studeo::button>
                                    <x-studeo::button type="button" variant="secondary" size="sm" data-forum-confirm-cancel>
                                        {{ __('forum-livewire::forum.thread.cancel') }}
                                    </x-studeo::button>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <x-studeo::heading :level="1" size="xl" class="tracking-tight break-words">
                {{ $thread['title'] }}
            </x-studeo::heading>

            <div class="flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm text-(--forum-muted)">
                <div class="flex flex-wrap items-center gap-3 tabular-nums">
                    @if ($thread['createdAtHuman'] !== '')
                        <time datetime="{{ $thread['createdAtIso'] }}">
                            {{ __('forum-livewire::forum.thread.asked', ['time' => $thread['createdAtHuman']]) }}
                        </time>
                        <span aria-hidden="true">·</span>
                    @endif
                    <span data-forum-thread-views>{{ __('forum-livewire::forum.thread.views_label', ['count' => $thread['viewsCount']]) }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ trans_choice('forum-livewire::forum.thread.answers_heading', $thread['answersCount'], ['count' => $thread['answersCount']]) }}</span>
                </div>

                @if ($thread['tags'] !== [])
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach ($thread['tags'] as $tag)
                            <a
                                href="{{ $tag['url'] }}"
                                class="inline-flex items-center rounded-full border border-(--forum-border) bg-(--forum-surface-subtle) px-2.5 py-0.5 text-xs font-medium text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent) transition-colors"
                            >
                                #{{ $tag['name'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if ($thread['isLocked'])
            <x-studeo::alert variant="warning">
                {{ __('forum-livewire::forum.thread.locked_notice') }}
            </x-studeo::alert>
        @endif

        @if ($actionError !== null)
            <x-studeo::alert variant="danger" data-forum-action-error>{{ $actionError }}</x-studeo::alert>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            <section class="space-y-6 lg:col-span-8 min-w-0">
                <article
                    id="{{ $question['domId'] }}"
                    data-forum-question
                    data-viewer-vote="{{ $question['viewerVote'] ?? '' }}"
                    data-viewer-bookmarked="{{ $question['viewerBookmarked'] ? 'true' : 'false' }}"
                    class="studeo-forum-anchor-target rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-5 sm:p-6 shadow-xs"
                >
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                        <div class="flex flex-row items-center gap-2 sm:w-20 sm:shrink-0 sm:flex-col sm:items-stretch text-xs tabular-nums">
                            @if ($question['canVote'])
                                <button
                                    type="button"
                                    wire:click="toggleReaction('post', {{ $question['id'] }}, 'like')"
                                    data-forum-vote-like="question"
                                    aria-label="{{ __('forum-livewire::forum.thread.upvote') }}"
                                    title="{{ __('forum-livewire::forum.thread.upvote') }}"
                                    data-forum-tooltip="{{ __('forum-livewire::forum.thread.upvote') }}"
                                    aria-pressed="{{ $question['viewerVote'] === 'like' ? 'true' : 'false' }}"
                                    class="studeo-forum-icon-btn flex cursor-pointer items-center justify-center rounded-(--forum-radius-control) border py-1.5 font-semibold transition-colors {{ $question['viewerVote'] === 'like' ? 'border-(--forum-accent) bg-(--forum-accent) text-(--forum-accent-foreground)' : 'border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent)' }}"
                                >
                                    <x-forum-livewire::icon name="chevron-up" class="size-4" />
                                </button>
                            @endif

                            <div
                                data-forum-score="{{ $question['score'] }}"
                                class="flex flex-col items-center justify-center rounded-(--forum-radius-control) border px-2.5 py-2 {{ $question['viewerVote'] === 'like' ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_10%,transparent)] text-(--forum-accent)' : ($question['viewerVote'] === 'dislike' ? 'border-(--forum-danger) bg-[color-mix(in_srgb,var(--forum-danger)_10%,transparent)] text-(--forum-danger)' : 'border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-text)') }}"
                            >
                                <span class="text-base font-bold">{{ $question['score'] }}</span>
                                <span class="text-[11px] text-(--forum-muted)">{{ __('forum-livewire::forum.thread.votes_label') }}</span>
                            </div>

                            @if ($question['canVote'])
                                <button
                                    type="button"
                                    wire:click="toggleReaction('post', {{ $question['id'] }}, 'dislike')"
                                    data-forum-vote-dislike="question"
                                    aria-label="{{ __('forum-livewire::forum.thread.downvote') }}"
                                    title="{{ __('forum-livewire::forum.thread.downvote') }}"
                                    data-forum-tooltip="{{ __('forum-livewire::forum.thread.downvote') }}"
                                    aria-pressed="{{ $question['viewerVote'] === 'dislike' ? 'true' : 'false' }}"
                                    class="studeo-forum-icon-btn flex cursor-pointer items-center justify-center rounded-(--forum-radius-control) border py-1.5 font-semibold transition-colors {{ $question['viewerVote'] === 'dislike' ? 'border-(--forum-danger) bg-(--forum-danger) text-white' : 'border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-danger) hover:text-(--forum-danger)' }}"
                                >
                                    <x-forum-livewire::icon name="chevron-down" class="size-4" />
                                </button>
                            @endif

                            @if ($question['canBookmark'])
                                <button
                                    type="button"
                                    wire:click="toggleReaction('post', {{ $question['id'] }}, 'bookmark')"
                                    data-forum-bookmark-toggle="question"
                                    aria-label="{{ $question['viewerBookmarked'] ? __('forum-livewire::forum.thread.bookmarked') : __('forum-livewire::forum.thread.bookmark') }}"
                                    title="{{ $question['viewerBookmarked'] ? __('forum-livewire::forum.thread.bookmarked') : __('forum-livewire::forum.thread.bookmark') }}"
                                    data-forum-tooltip="{{ $question['viewerBookmarked'] ? __('forum-livewire::forum.thread.bookmarked') : __('forum-livewire::forum.thread.bookmark') }}"
                                    aria-pressed="{{ $question['viewerBookmarked'] ? 'true' : 'false' }}"
                                    class="studeo-forum-icon-btn flex cursor-pointer items-center justify-center gap-1 rounded-(--forum-radius-control) border px-2.5 py-1.5 transition-colors {{ $question['viewerBookmarked'] ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_10%,transparent)] text-(--forum-accent)' : 'border-(--forum-border) bg-(--forum-surface) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent)' }}"
                                >
                                    <x-forum-livewire::icon :name="$question['viewerBookmarked'] ? 'bookmark-solid' : 'bookmark'" class="size-4" />
                                    <span class="font-semibold text-(--forum-text)">{{ $question['bookmarksCount'] }}</span>
                                </button>
                            @else
                                <div
                                    aria-label="{{ __('forum-livewire::forum.thread.bookmarks_label') }}"
                                    title="{{ __('forum-livewire::forum.thread.bookmarks_label') }}"
                                    class="flex items-center justify-center gap-1 rounded-(--forum-radius-control) border px-2.5 py-1.5 {{ $question['viewerBookmarked'] ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_10%,transparent)] text-(--forum-accent)' : 'border-(--forum-border) bg-(--forum-surface) text-(--forum-muted)' }}"
                                >
                                    <x-forum-livewire::icon :name="$question['viewerBookmarked'] ? 'bookmark-solid' : 'bookmark'" class="size-4" />
                                    <span class="font-semibold text-(--forum-text)">{{ $question['bookmarksCount'] }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1 space-y-5">
                            <div class="studeo-forum-prose min-w-0 overflow-x-auto break-words">
                                {!! $question['bodyHtml'] !!}
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-(--forum-border) pt-4">
                                <div data-forum-question-actions class="flex flex-wrap items-center gap-1.5 text-xs">
                                    <button
                                        type="button"
                                        data-forum-copy
                                        data-forum-copy-value="{{ $question['shareUrl'] }}"
                                        data-forum-copied-label="{{ __('forum-livewire::forum.share.copied') }}"
                                        aria-label="{{ __('forum-livewire::forum.thread.copy_question_link') }}"
                                        title="{{ __('forum-livewire::forum.thread.copy_question_link') }}"
                                        data-forum-tooltip="{{ __('forum-livewire::forum.thread.copy_question_link') }}"
                                        data-forum-tooltip-copied="{{ __('forum-livewire::forum.share.copied') }}"
                                        class="studeo-forum-icon-btn inline-flex size-8 cursor-pointer items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent) transition-colors"
                                    >
                                        <span data-forum-copy-default class="inline-flex items-center">
                                            <x-forum-livewire::icon name="link" class="size-4" />
                                        </span>
                                        <span data-forum-copy-done class="hidden items-center text-(--forum-success)">
                                            <x-forum-livewire::icon name="check" class="size-4" />
                                        </span>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="openShare('thread')"
                                        data-forum-share-trigger="thread"
                                        aria-label="{{ __('forum-livewire::forum.thread.share_question') }}"
                                        title="{{ __('forum-livewire::forum.thread.share_question') }}"
                                        data-forum-tooltip="{{ __('forum-livewire::forum.thread.share_question') }}"
                                        class="studeo-forum-icon-btn inline-flex size-8 cursor-pointer items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent) transition-colors"
                                    >
                                        <x-forum-livewire::icon name="share" class="size-4" />
                                    </button>
                                    @if ($question['canFlag'])
                                        <button
                                            type="button"
                                            wire:click="openFlag('post', {{ $question['id'] }})"
                                            data-forum-flag-trigger="question"
                                            aria-label="{{ __('forum-livewire::forum.thread.flag_question') }}"
                                            title="{{ __('forum-livewire::forum.thread.flag_question') }}"
                                            data-forum-tooltip="{{ __('forum-livewire::forum.thread.flag_question') }}"
                                            class="studeo-forum-icon-btn inline-flex size-8 cursor-pointer items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-warning) hover:text-(--forum-warning) transition-colors"
                                        >
                                            <x-forum-livewire::icon name="flag" class="size-4" />
                                        </button>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2.5 rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) px-3 py-2 text-xs">
                                    <x-studeo::avatar :name="$question['author']['name']" :src="$question['author']['avatarUrl']" size="sm" />
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-(--forum-text)">{{ $question['author']['name'] }}</p>
                                        <div class="flex items-center gap-1.5 text-(--forum-muted)">
                                            @if ($question['author']['username'] !== null)
                                                <span>{{ '@'.$question['author']['username'] }}</span>
                                            @endif
                                            @if ($question['createdAtHuman'] !== '')
                                                <span aria-hidden="true">·</span>
                                                <time datetime="{{ $question['createdAtIso'] }}">{{ $question['createdAtHuman'] }}</time>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <livewire:forum-livewire.comment-section
                                target-type="post"
                                :target-id="$question['id']"
                                :comments="$question['comments']"
                                :can-create="$question['canComment']"
                                :is-locked="$thread['isLocked']"
                                :key="'comments-post-'.$question['id']"
                            />
                        </div>
                    </div>
                </article>

                <div data-forum-answers-section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <x-studeo::heading :level="2" size="lg">
                            {{ trans_choice('forum-livewire::forum.thread.answers_heading', count($answers), ['count' => count($answers)]) }}
                        </x-studeo::heading>

                        <div
                            class="inline-flex rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-1 shadow-xs"
                            role="group"
                            aria-label="{{ __('forum-livewire::forum.thread.answer_sort_label') }}"
                        >
                            @foreach (\Studeo\ForumLivewire\Support\ForumThreadPresenter::ANSWER_SORTS as $sortOption)
                                @php
                                    $isSortActive = $answerSort === $sortOption;
                                @endphp
                                <button
                                    type="button"
                                    wire:click="selectAnswerSort('{{ $sortOption }}')"
                                    data-forum-answer-sort="{{ $sortOption }}"
                                    aria-pressed="{{ $isSortActive ? 'true' : 'false' }}"
                                    class="inline-flex h-8 cursor-pointer items-center rounded-(--forum-radius-control) px-3 text-xs sm:text-sm font-medium transition-colors {{ $isSortActive ? 'bg-(--forum-accent) text-(--forum-accent-foreground) shadow-xs' : 'text-(--forum-muted) hover:text-(--forum-text)' }}"
                                >
                                    {{ __("forum-livewire::forum.thread.answer_sorts.{$sortOption}") }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @if ($answers === [])
                        <x-forum-livewire::empty-state
                            :title="__('forum-livewire::forum.thread.no_answers_title')"
                            :description="__('forum-livewire::forum.thread.no_answers_description')"
                        />
                    @else
                        <div class="space-y-4">
                            @foreach ($answers as $answer)
                                <article
                                    id="{{ $answer['domId'] }}"
                                    wire:key="answer-card-{{ $answer['id'] }}"
                                    data-forum-answer="{{ $answer['id'] }}"
                                    data-best-answer="{{ $answer['isBestAnswer'] ? 'true' : 'false' }}"
                                    data-viewer-vote="{{ $answer['viewerVote'] ?? '' }}"
                                    data-viewer-bookmarked="{{ $answer['viewerBookmarked'] ? 'true' : 'false' }}"
                                    class="studeo-forum-anchor-target rounded-(--forum-radius-container) border bg-(--forum-surface) p-5 sm:p-6 shadow-xs {{ $answer['isBestAnswer'] ? 'border-(--forum-success) ring-1 ring-[color-mix(in_srgb,var(--forum-success)_25%,transparent)]' : 'border-(--forum-border)' }}"
                                >
                                    @if ($answer['isBestAnswer'] || $answer['canMarkBestAnswer'])
                                        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                @if ($answer['isBestAnswer'])
                                                    <x-studeo::badge variant="success" size="sm" data-forum-accepted-badge>
                                                        {{ __('forum-livewire::forum.thread.accepted_answer') }}
                                                    </x-studeo::badge>
                                                @endif
                                            </div>
                                            @if ($answer['canMarkBestAnswer'])
                                                @if ($answer['isBestAnswer'])
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="unmarkBestAnswer"
                                                        data-forum-best-answer-unmark="{{ $answer['id'] }}"
                                                    >
                                                        {{ __('forum-livewire::forum.thread.unmark_answer') }}
                                                    </x-studeo::button>
                                                @else
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="markBestAnswer({{ $answer['id'] }})"
                                                        data-forum-best-answer-accept="{{ $answer['id'] }}"
                                                    >
                                                        {{ __('forum-livewire::forum.thread.accept_answer') }}
                                                    </x-studeo::button>
                                                @endif
                                            @endif
                                        </div>
                                    @endif

                                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                                        <div class="flex flex-row items-center gap-2 sm:w-20 sm:shrink-0 sm:flex-col sm:items-stretch text-xs tabular-nums">
                                            @if ($answer['canVote'])
                                                <button
                                                    type="button"
                                                    wire:click="toggleReaction('answer', {{ $answer['id'] }}, 'like')"
                                                    data-forum-vote-like="answer-{{ $answer['id'] }}"
                                                    aria-label="{{ __('forum-livewire::forum.thread.upvote') }}"
                                                    title="{{ __('forum-livewire::forum.thread.upvote') }}"
                                                    data-forum-tooltip="{{ __('forum-livewire::forum.thread.upvote') }}"
                                                    aria-pressed="{{ $answer['viewerVote'] === 'like' ? 'true' : 'false' }}"
                                                    class="studeo-forum-icon-btn flex cursor-pointer items-center justify-center rounded-(--forum-radius-control) border py-1.5 font-semibold transition-colors {{ $answer['viewerVote'] === 'like' ? 'border-(--forum-accent) bg-(--forum-accent) text-(--forum-accent-foreground)' : 'border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent)' }}"
                                                >
                                                    <x-forum-livewire::icon name="chevron-up" class="size-4" />
                                                </button>
                                            @endif

                                            <div
                                                data-forum-score="{{ $answer['score'] }}"
                                                class="flex flex-col items-center justify-center rounded-(--forum-radius-control) border px-2.5 py-2 {{ $answer['viewerVote'] === 'like' ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_10%,transparent)] text-(--forum-accent)' : ($answer['viewerVote'] === 'dislike' ? 'border-(--forum-danger) bg-[color-mix(in_srgb,var(--forum-danger)_10%,transparent)] text-(--forum-danger)' : 'border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-text)') }}"
                                            >
                                                <span class="text-base font-bold">{{ $answer['score'] }}</span>
                                                <span class="text-[11px] text-(--forum-muted)">{{ __('forum-livewire::forum.thread.votes_label') }}</span>
                                            </div>

                                            @if ($answer['canVote'])
                                                <button
                                                    type="button"
                                                    wire:click="toggleReaction('answer', {{ $answer['id'] }}, 'dislike')"
                                                    data-forum-vote-dislike="answer-{{ $answer['id'] }}"
                                                    aria-label="{{ __('forum-livewire::forum.thread.downvote') }}"
                                                    title="{{ __('forum-livewire::forum.thread.downvote') }}"
                                                    data-forum-tooltip="{{ __('forum-livewire::forum.thread.downvote') }}"
                                                    aria-pressed="{{ $answer['viewerVote'] === 'dislike' ? 'true' : 'false' }}"
                                                    class="studeo-forum-icon-btn flex cursor-pointer items-center justify-center rounded-(--forum-radius-control) border py-1.5 font-semibold transition-colors {{ $answer['viewerVote'] === 'dislike' ? 'border-(--forum-danger) bg-(--forum-danger) text-white' : 'border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-danger) hover:text-(--forum-danger)' }}"
                                                >
                                                    <x-forum-livewire::icon name="chevron-down" class="size-4" />
                                                </button>
                                            @endif

                                            @if ($answer['canBookmark'])
                                                <button
                                                    type="button"
                                                    wire:click="toggleReaction('answer', {{ $answer['id'] }}, 'bookmark')"
                                                    data-forum-bookmark-toggle="answer-{{ $answer['id'] }}"
                                                    aria-label="{{ $answer['viewerBookmarked'] ? __('forum-livewire::forum.thread.bookmarked') : __('forum-livewire::forum.thread.bookmark') }}"
                                                    title="{{ $answer['viewerBookmarked'] ? __('forum-livewire::forum.thread.bookmarked') : __('forum-livewire::forum.thread.bookmark') }}"
                                                    data-forum-tooltip="{{ $answer['viewerBookmarked'] ? __('forum-livewire::forum.thread.bookmarked') : __('forum-livewire::forum.thread.bookmark') }}"
                                                    aria-pressed="{{ $answer['viewerBookmarked'] ? 'true' : 'false' }}"
                                                    class="studeo-forum-icon-btn flex cursor-pointer items-center justify-center gap-1 rounded-(--forum-radius-control) border px-2.5 py-1.5 transition-colors {{ $answer['viewerBookmarked'] ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_10%,transparent)] text-(--forum-accent)' : 'border-(--forum-border) bg-(--forum-surface) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent)' }}"
                                                >
                                                    <x-forum-livewire::icon :name="$answer['viewerBookmarked'] ? 'bookmark-solid' : 'bookmark'" class="size-4" />
                                                    <span class="font-semibold text-(--forum-text)">{{ $answer['bookmarksCount'] }}</span>
                                                </button>
                                            @else
                                                <div
                                                    aria-label="{{ __('forum-livewire::forum.thread.bookmarks_label') }}"
                                                    title="{{ __('forum-livewire::forum.thread.bookmarks_label') }}"
                                                    class="flex items-center justify-center gap-1 rounded-(--forum-radius-control) border px-2.5 py-1.5 {{ $answer['viewerBookmarked'] ? 'border-(--forum-accent) bg-[color-mix(in_srgb,var(--forum-accent)_10%,transparent)] text-(--forum-accent)' : 'border-(--forum-border) bg-(--forum-surface) text-(--forum-muted)' }}"
                                                >
                                                    <x-forum-livewire::icon :name="$answer['viewerBookmarked'] ? 'bookmark-solid' : 'bookmark'" class="size-4" />
                                                    <span class="font-semibold text-(--forum-text)">{{ $answer['bookmarksCount'] }}</span>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="min-w-0 flex-1 space-y-5">
                                            @if ($editingAnswerId === $answer['id'])
                                                <livewire:forum-livewire.answer-composer
                                                    :thread-id="$thread['id']"
                                                    :answer-id="$answer['id']"
                                                    :initial-body="$answer['body']"
                                                    :can-upload-images="$thread['canUploadImages']"
                                                    :key="'answer-edit-'.$answer['id']"
                                                />
                                            @else
                                                <div class="studeo-forum-prose min-w-0 overflow-x-auto break-words">
                                                    {!! $answer['bodyHtml'] !!}
                                                </div>
                                            @endif

                                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-(--forum-border) pt-4">
                                                <div data-forum-answer-actions="answer-{{ $answer['id'] }}" class="flex flex-wrap items-center gap-1.5 text-xs">
                                                    <a
                                                        href="#{{ $answer['domId'] }}"
                                                        data-forum-answer-permalink="{{ $answer['id'] }}"
                                                        aria-label="{{ __('forum-livewire::forum.thread.answer_permalink') }}"
                                                        title="{{ __('forum-livewire::forum.thread.answer_permalink') }}"
                                                        data-forum-tooltip="{{ __('forum-livewire::forum.thread.answer_permalink') }}"
                                                        class="studeo-forum-icon-btn inline-flex size-8 items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent) transition-colors"
                                                    >
                                                        <x-forum-livewire::icon name="hashtag" class="size-4" />
                                                    </a>
                                                    <button
                                                        type="button"
                                                        data-forum-copy
                                                        data-forum-copy-value="{{ $answer['shareUrl'] }}"
                                                        data-forum-copied-label="{{ __('forum-livewire::forum.share.copied') }}"
                                                        aria-label="{{ __('forum-livewire::forum.thread.copy_answer_link') }}"
                                                        title="{{ __('forum-livewire::forum.thread.copy_answer_link') }}"
                                                        data-forum-tooltip="{{ __('forum-livewire::forum.thread.copy_answer_link') }}"
                                                        data-forum-tooltip-copied="{{ __('forum-livewire::forum.share.copied') }}"
                                                        class="studeo-forum-icon-btn inline-flex size-8 cursor-pointer items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent) transition-colors"
                                                    >
                                                        <span data-forum-copy-default class="inline-flex items-center">
                                                            <x-forum-livewire::icon name="link" class="size-4" />
                                                        </span>
                                                        <span data-forum-copy-done class="hidden items-center text-(--forum-success)">
                                                            <x-forum-livewire::icon name="check" class="size-4" />
                                                        </span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        wire:click="openShare('answer', {{ $answer['id'] }})"
                                                        data-forum-share-trigger="answer-{{ $answer['id'] }}"
                                                        aria-label="{{ __('forum-livewire::forum.thread.share_answer') }}"
                                                        title="{{ __('forum-livewire::forum.thread.share_answer') }}"
                                                        data-forum-tooltip="{{ __('forum-livewire::forum.thread.share_answer') }}"
                                                        class="studeo-forum-icon-btn inline-flex size-8 cursor-pointer items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent) transition-colors"
                                                    >
                                                        <x-forum-livewire::icon name="share" class="size-4" />
                                                    </button>
                                                    @if ($answer['canEdit'])
                                                        <button
                                                            type="button"
                                                            wire:click="startEditAnswer({{ $answer['id'] }})"
                                                            data-forum-edit-answer="{{ $answer['id'] }}"
                                                            aria-label="{{ __('forum-livewire::forum.thread.edit_answer') }}"
                                                            title="{{ __('forum-livewire::forum.thread.edit_answer') }}"
                                                            data-forum-tooltip="{{ __('forum-livewire::forum.thread.edit_answer') }}"
                                                            class="studeo-forum-icon-btn inline-flex size-8 cursor-pointer items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent) transition-colors"
                                                        >
                                                            <x-forum-livewire::icon name="pencil-square" class="size-4" />
                                                        </button>
                                                    @endif
                                                    @if ($answer['canDelete'])
                                                        <div data-forum-confirm-group class="inline-flex items-center gap-1">
                                                            <button
                                                                type="button"
                                                                data-forum-confirm-arm
                                                                data-forum-delete-answer="{{ $answer['id'] }}"
                                                                aria-label="{{ __('forum-livewire::forum.thread.delete_answer') }}"
                                                                title="{{ __('forum-livewire::forum.thread.delete_answer') }}"
                                                                data-forum-tooltip="{{ __('forum-livewire::forum.thread.delete_answer') }}"
                                                                class="studeo-forum-icon-btn inline-flex size-8 cursor-pointer items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-danger) hover:border-(--forum-danger) transition-colors"
                                                            >
                                                                <x-forum-livewire::icon name="trash" class="size-4" />
                                                            </button>
                                                            <div data-forum-confirm-panel class="hidden">
                                                                <div class="inline-flex items-center gap-1">
                                                                    <button
                                                                        type="button"
                                                                        wire:click="deleteAnswer({{ $answer['id'] }})"
                                                                        data-forum-confirm-delete-answer="{{ $answer['id'] }}"
                                                                        class="inline-flex cursor-pointer items-center rounded-(--forum-radius-control) bg-(--forum-danger) px-2.5 py-1 font-medium text-white"
                                                                    >
                                                                        {{ __('forum-livewire::forum.thread.confirm_delete') }}
                                                                    </button>
                                                                    <button
                                                                        type="button"
                                                                        data-forum-confirm-cancel
                                                                        class="inline-flex cursor-pointer items-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface) px-2 py-1 font-medium text-(--forum-muted)"
                                                                    >
                                                                        {{ __('forum-livewire::forum.thread.cancel') }}
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endif
                                                    @if ($answer['canFlag'])
                                                        <button
                                                            type="button"
                                                            wire:click="openFlag('answer', {{ $answer['id'] }})"
                                                            data-forum-flag-trigger="answer-{{ $answer['id'] }}"
                                                            aria-label="{{ __('forum-livewire::forum.thread.flag_answer') }}"
                                                            title="{{ __('forum-livewire::forum.thread.flag_answer') }}"
                                                            data-forum-tooltip="{{ __('forum-livewire::forum.thread.flag_answer') }}"
                                                            class="studeo-forum-icon-btn inline-flex size-8 cursor-pointer items-center justify-center rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-warning) hover:text-(--forum-warning) transition-colors"
                                                        >
                                                            <x-forum-livewire::icon name="flag" class="size-4" />
                                                        </button>
                                                    @endif
                                                </div>

                                                <div class="flex items-center gap-2.5 rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) px-3 py-2 text-xs">
                                                    <x-studeo::avatar :name="$answer['author']['name']" :src="$answer['author']['avatarUrl']" size="sm" />
                                                    <div class="min-w-0">
                                                        <p class="truncate font-semibold text-(--forum-text)">{{ $answer['author']['name'] }}</p>
                                                        <div class="flex items-center gap-1.5 text-(--forum-muted)">
                                                            @if ($answer['author']['username'] !== null)
                                                                <span>{{ '@'.$answer['author']['username'] }}</span>
                                                            @endif
                                                            @if ($answer['createdAtHuman'] !== '')
                                                                <span aria-hidden="true">·</span>
                                                                <time datetime="{{ $answer['createdAtIso'] }}">{{ $answer['createdAtHuman'] }}</time>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <livewire:forum-livewire.comment-section
                                                target-type="answer"
                                                :target-id="$answer['id']"
                                                :comments="$answer['comments']"
                                                :can-create="$answer['canComment']"
                                                :is-locked="$thread['isLocked']"
                                                :key="'comments-answer-'.$answer['id']"
                                            />
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($thread['canAnswer'])
                    <x-studeo::card>
                        <livewire:forum-livewire.answer-composer
                            :thread-id="$thread['id']"
                            :can-upload-images="$thread['canUploadImages']"
                            :key="'answer-create-'.$thread['id']"
                        />
                    </x-studeo::card>
                @endif
            </section>

            <div class="lg:col-span-4 min-w-0">
                <x-forum-livewire::thread-sidebar
                    :thread="$thread"
                    :related-threads="$relatedThreads"
                    :sidebar-view="$navigation['shell']['threadSidebarView'] ?? null"
                />
            </div>
        </div>
    </x-forum-livewire::shell>

    @if ($shareOpen && $shareCard !== null)
        <x-forum-livewire::share-dialog :share-card="$shareCard" />
    @endif

    <livewire:forum-livewire.flag-modal :key="'flag-modal-'.$thread['id']" />
</div>
