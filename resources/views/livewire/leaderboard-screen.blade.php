<div>
    @php
        $breadcrumbs = [
            ['label' => __('forum-livewire::forum.breadcrumbs.forum'), 'url' => $navigation['indexUrl']],
            ['label' => __('forum-livewire::forum.breadcrumbs.leaderboard'), 'url' => null],
        ];
    @endphp
    <x-forum-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-(--forum-border) pb-5">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 inline-flex size-10 shrink-0 items-center justify-center rounded-(--forum-radius-container) bg-[color-mix(in_srgb,var(--forum-warning)_14%,transparent)] text-(--forum-warning)">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
                    </svg>
                </span>
                <div class="space-y-1">
                    <x-studeo::heading :level="1" size="xl" class="tracking-tight">{{ __('forum-livewire::forum.leaderboard.title') }}</x-studeo::heading>
                    <p class="text-sm sm:text-base text-(--forum-muted)">{{ __('forum-livewire::forum.leaderboard.subtitle') }}</p>
                </div>
            </div>

            @if ($authenticated)
                <div class="inline-flex rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-1 shadow-xs" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        wire:click="selectTab('rankings')"
                        data-forum-leaderboard-tab="rankings"
                        aria-selected="{{ $activeTab === 'rankings' ? 'true' : 'false' }}"
                        class="inline-flex h-8 cursor-pointer items-center rounded-(--forum-radius-control) px-3 text-sm font-medium transition-colors {{ $activeTab === 'rankings' ? 'bg-(--forum-accent) text-(--forum-accent-foreground) shadow-xs' : 'text-(--forum-muted) hover:text-(--forum-text)' }}"
                    >
                        {{ __('forum-livewire::forum.leaderboard.tabs.rankings') }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        wire:click="selectTab('reputation')"
                        data-forum-leaderboard-tab="reputation"
                        aria-selected="{{ $activeTab === 'reputation' ? 'true' : 'false' }}"
                        class="inline-flex h-8 cursor-pointer items-center rounded-(--forum-radius-control) px-3 text-sm font-medium transition-colors {{ $activeTab === 'reputation' ? 'bg-(--forum-accent) text-(--forum-accent-foreground) shadow-xs' : 'text-(--forum-muted) hover:text-(--forum-text)' }}"
                    >
                        {{ __('forum-livewire::forum.leaderboard.tabs.reputation') }}
                    </button>
                </div>
            @endif
        </div>

        @if ($authenticated && $activeTab === 'reputation' && $reputation !== null)
            <div class="space-y-4">
                <div class="space-y-1">
                    <x-studeo::heading :level="2" size="md">{{ __('forum-livewire::forum.reputation.title') }}</x-studeo::heading>
                    <p class="text-sm text-(--forum-muted)">{{ __('forum-livewire::forum.reputation.subtitle') }}</p>
                </div>

                @if ($reputation['items'] === [])
                    <x-forum-livewire::empty-state
                        :title="__('forum-livewire::forum.reputation.empty_title')"
                        :description="__('forum-livewire::forum.reputation.empty_description')"
                        :action-label="__('forum-livewire::forum.channel.all_channels')"
                        :action-url="$navigation['indexUrl']"
                    />
                @else
                    <x-studeo::card>
                        <ul class="divide-y divide-(--forum-border)">
                            @foreach ($reputation['items'] as $entry)
                                <li data-forum-reputation-entry class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <x-studeo::badge :variant="$entry['positive'] ? 'success' : 'danger'" size="md" class="tabular-nums font-semibold">
                                            {{ $entry['signedPoints'] }}
                                        </x-studeo::badge>
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-(--forum-text)">{{ $entry['actionLabel'] }}</p>
                                            <p class="text-xs text-(--forum-muted)">
                                                @if ($entry['actor'] !== null)
                                                    {{ __('forum-livewire::forum.reputation.by_actor', ['name' => $entry['actor']['name']]) }}
                                                @else
                                                    {{ __('forum-livewire::forum.reputation.system_actor') }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    @if ($entry['createdAtHuman'] !== '')
                                        <time datetime="{{ $entry['createdAtIso'] }}" class="text-xs text-(--forum-muted) whitespace-nowrap">
                                            {{ $entry['createdAtHuman'] }}
                                        </time>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </x-studeo::card>

                    <x-forum-livewire::pagination :pagination="$reputation['pagination']" />
                @endif
            </div>
        @else
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Leaderboard period">
                    @foreach (\Studeo\ForumLivewire\Support\ForumListingQuery::PERIODS as $periodOption)
                        @php
                            $isPeriodActive = $period === $periodOption;
                        @endphp
                        <button
                            type="button"
                            wire:click="selectPeriod('{{ $periodOption }}')"
                            data-forum-leaderboard-period="{{ $periodOption }}"
                            aria-pressed="{{ $isPeriodActive ? 'true' : 'false' }}"
                            class="inline-flex h-8 cursor-pointer items-center rounded-full border px-3.5 text-xs sm:text-sm font-medium transition-colors {{ $isPeriodActive ? 'border-(--forum-accent) bg-(--forum-accent) text-(--forum-accent-foreground) shadow-xs' : 'border-(--forum-border) bg-(--forum-surface) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-text)' }}"
                        >
                            {{ __("forum-livewire::forum.leaderboard.periods.{$periodOption}") }}
                        </button>
                    @endforeach
                </div>

                @if ($rankings === [])
                    <x-forum-livewire::empty-state
                        :title="__('forum-livewire::forum.leaderboard.empty_title')"
                        :description="__('forum-livewire::forum.leaderboard.empty_description')"
                    />
                @else
                    <x-studeo::card>
                        <ul class="divide-y divide-(--forum-border)">
                            @foreach ($rankings as $row)
                                @php
                                    $rankBadgeClass = match ($row['rank']) {
                                        1 => 'border-amber-400/50 bg-amber-500/15 text-amber-700 dark:text-amber-300',
                                        2 => 'border-slate-400/50 bg-slate-500/15 text-slate-700 dark:text-slate-300',
                                        3 => 'border-orange-400/50 bg-orange-500/15 text-orange-700 dark:text-orange-300',
                                        default => 'border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted)',
                                    };
                                @endphp
                                <li data-forum-leaderboard-row data-rank="{{ $row['rank'] }}" class="flex flex-wrap items-center justify-between gap-3 py-3.5 first:pt-0 last:pb-0">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full border text-xs font-bold tabular-nums {{ $rankBadgeClass }}">
                                            #{{ $row['rank'] }}
                                        </span>
                                        <x-studeo::avatar :name="$row['author']['name']" :src="$row['author']['avatarUrl']" size="md" />
                                        <div class="min-w-0">
                                            <p class="truncate text-sm sm:text-base font-semibold text-(--forum-text)">{{ $row['author']['name'] }}</p>
                                            <div class="flex flex-wrap items-center gap-2 text-xs text-(--forum-muted)">
                                                @if ($row['author']['username'] !== null)
                                                    <span class="truncate">{{ '@'.$row['author']['username'] }}</span>
                                                    <span aria-hidden="true">·</span>
                                                @endif
                                                <span class="tabular-nums">{{ __('forum-livewire::forum.leaderboard.activity_count', ['count' => $row['activityCount']]) }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 rounded-full border border-(--forum-border) bg-(--forum-surface-subtle) px-3 py-1 text-sm font-bold tabular-nums text-(--forum-text)">
                                        <span class="text-(--forum-accent)">{{ $row['totalPoints'] }}</span>
                                        <span class="text-xs font-medium text-(--forum-muted)">{{ __('forum-livewire::forum.leaderboard.points_label') }}</span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </x-studeo::card>
                @endif
            </div>
        @endif
    </x-forum-livewire::shell>
</div>
