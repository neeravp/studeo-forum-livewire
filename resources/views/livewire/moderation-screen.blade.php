<div>
    @php
        $breadcrumbs = [
            ['label' => __('forum-livewire::forum.breadcrumbs.forum'), 'url' => $navigation['indexUrl']],
            ['label' => __('forum-livewire::forum.breadcrumbs.moderation'), 'url' => null],
        ];
    @endphp

    <x-forum-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-(--forum-border) pb-5">
                <div class="space-y-1">
                    <x-studeo::heading :level="1" size="xl">{{ __('forum-livewire::forum.moderation.title') }}</x-studeo::heading>
                    <x-studeo::text class="text-sm text-(--forum-muted)">{{ __('forum-livewire::forum.moderation.subtitle') }}</x-studeo::text>
                </div>

                @if ($canViewQueue && $canSuspend)
                    <div class="inline-flex rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-1 shadow-xs" role="tablist">
                        <button
                            type="button"
                            role="tab"
                            wire:click="selectTab('queue')"
                            data-forum-moderation-tab="queue"
                            aria-selected="{{ $activeTab === 'queue' ? 'true' : 'false' }}"
                            class="inline-flex h-8 cursor-pointer items-center rounded-(--forum-radius-control) px-3 text-sm font-medium transition-colors {{ $activeTab === 'queue' ? 'bg-(--forum-accent) text-(--forum-accent-foreground) shadow-xs' : 'text-(--forum-muted) hover:text-(--forum-text)' }}"
                        >
                            {{ __('forum-livewire::forum.moderation.tabs.queue') }}
                        </button>
                        <button
                            type="button"
                            role="tab"
                            wire:click="selectTab('suspensions')"
                            data-forum-moderation-tab="suspensions"
                            aria-selected="{{ $activeTab === 'suspensions' ? 'true' : 'false' }}"
                            class="inline-flex h-8 cursor-pointer items-center rounded-(--forum-radius-control) px-3 text-sm font-medium transition-colors {{ $activeTab === 'suspensions' ? 'bg-(--forum-accent) text-(--forum-accent-foreground) shadow-xs' : 'text-(--forum-muted) hover:text-(--forum-text)' }}"
                        >
                            {{ __('forum-livewire::forum.moderation.tabs.suspensions') }}
                        </button>
                    </div>
                @endif
            </div>

            @if ($actionError !== null)
                <x-studeo::alert variant="danger" data-forum-action-error>{{ $actionError }}</x-studeo::alert>
            @endif

            @if ($statusMessage !== null)
                <x-studeo::alert variant="success" data-forum-status-banner>{{ $statusMessage }}</x-studeo::alert>
            @endif

            @if ($canViewQueue && $activeTab === 'queue')
                <div class="space-y-4">
                    @if (count($grantedTypes) > 1)
                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter moderation queue by type">
                            <button
                                type="button"
                                wire:click="selectType('')"
                                data-forum-moderation-type=""
                                aria-pressed="{{ $activeTypeFilter === '' ? 'true' : 'false' }}"
                                class="inline-flex h-8 cursor-pointer items-center rounded-full border px-3.5 text-xs sm:text-sm font-medium transition-colors {{ $activeTypeFilter === '' ? 'border-(--forum-accent) bg-(--forum-accent) text-(--forum-accent-foreground) shadow-xs' : 'border-(--forum-border) bg-(--forum-surface) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-text)' }}"
                            >
                                {{ __('forum-livewire::forum.moderation.types.all') }}
                            </button>
                            @foreach ($grantedTypes as $typeOption)
                                <button
                                    type="button"
                                    wire:click="selectType('{{ $typeOption }}')"
                                    data-forum-moderation-type="{{ $typeOption }}"
                                    aria-pressed="{{ $activeTypeFilter === $typeOption ? 'true' : 'false' }}"
                                    class="inline-flex h-8 cursor-pointer items-center rounded-full border px-3.5 text-xs sm:text-sm font-medium transition-colors {{ $activeTypeFilter === $typeOption ? 'border-(--forum-accent) bg-(--forum-accent) text-(--forum-accent-foreground) shadow-xs' : 'border-(--forum-border) bg-(--forum-surface) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-text)' }}"
                                >
                                    {{ __("forum-livewire::forum.moderation.types.{$typeOption}") }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @if ($queue['items'] === [])
                        <x-forum-livewire::empty-state
                            :title="__('forum-livewire::forum.moderation.empty_queue_title')"
                            :description="__('forum-livewire::forum.moderation.empty_queue_description')"
                        />
                    @else
                        <x-studeo::card>
                            <div class="overflow-x-auto">
                                <table data-forum-moderation-table class="w-full min-w-[44rem] text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-(--forum-border) text-xs uppercase tracking-wide text-(--forum-muted)">
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.moderation.columns.item') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.moderation.columns.content') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.moderation.columns.author') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.moderation.columns.status') }}</th>
                                            <th class="py-2.5 font-semibold text-right">{{ __('forum-livewire::forum.moderation.columns.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($queue['items'] as $item)
                                            <tr
                                                wire:key="mod-row-{{ $item['key'] }}"
                                                data-forum-moderation-row="{{ $item['key'] }}"
                                                class="border-b border-(--forum-border) align-top odd:bg-(--forum-surface) even:bg-(--forum-surface-subtle)/60"
                                            >
                                                <td class="py-3 pr-4 space-y-1.5">
                                                    <x-studeo::badge variant="accent" size="sm">{{ $item['contentTypeLabel'] }}</x-studeo::badge>
                                                    @if ($item['targetUrl'] !== null)
                                                        <a href="{{ $item['targetUrl'] }}" class="block font-medium text-(--forum-text) hover:text-(--forum-accent) transition-colors">
                                                            {{ $item['threadTitle'] }}
                                                        </a>
                                                    @else
                                                        <p class="font-medium text-(--forum-text)">{{ $item['threadTitle'] }}</p>
                                                    @endif
                                                </td>
                                                <td class="py-3 pr-4 space-y-2 max-w-md">
                                                    <div class="{{ $item['isInline'] ? 'studeo-forum-prose-inline' : 'studeo-forum-prose' }} text-xs sm:text-sm break-words">
                                                        {!! $item['bodyHtml'] !!}
                                                    </div>
                                                    @if ($item['unresolvedFlagsCount'] > 0)
                                                        <div class="rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface-subtle) p-2.5 space-y-1.5 text-xs">
                                                            <p class="font-semibold text-(--forum-warning)">
                                                                {{ trans_choice('forum-livewire::forum.moderation.flags_label', $item['unresolvedFlagsCount'], ['count' => $item['unresolvedFlagsCount']]) }}
                                                            </p>
                                                            <ul class="space-y-1">
                                                                @foreach ($item['flags'] as $flag)
                                                                    <li class="text-(--forum-muted)">
                                                                        <span class="font-medium text-(--forum-text)">{{ $flag['reasonLabel'] }}</span>
                                                                        @if ($flag['notes'] !== null && $flag['notes'] !== '')
                                                                            <span>— {{ $flag['notes'] }}</span>
                                                                        @endif
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="py-3 pr-4 text-xs text-(--forum-muted) whitespace-nowrap">
                                                    <p class="font-medium text-(--forum-text)">{{ $item['author']['name'] }}</p>
                                                    @if ($item['author']['username'] !== null)
                                                        <p>{{ '@'.$item['author']['username'] }}</p>
                                                    @endif
                                                </td>
                                                <td class="py-3 pr-4 whitespace-nowrap">
                                                    <x-studeo::badge :variant="$item['statusVariant']" size="sm">{{ $item['statusLabel'] }}</x-studeo::badge>
                                                </td>
                                                <td class="py-3 text-right whitespace-nowrap">
                                                    @if ($item['canModerate'])
                                                        <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                            <x-studeo::button
                                                                type="button"
                                                                variant="primary"
                                                                size="sm"
                                                                wire:click="moderateItem('{{ $item['contentType'] }}', {{ $item['contentId'] }}, 'active')"
                                                                data-forum-moderate-action="active"
                                                            >
                                                                {{ __('forum-livewire::forum.moderation.approve') }}
                                                            </x-studeo::button>
                                                            <x-studeo::button
                                                                type="button"
                                                                variant="danger"
                                                                size="sm"
                                                                wire:click="moderateItem('{{ $item['contentType'] }}', {{ $item['contentId'] }}, 'spam')"
                                                                data-forum-moderate-action="spam"
                                                            >
                                                                {{ __('forum-livewire::forum.moderation.mark_spam') }}
                                                            </x-studeo::button>
                                                            <x-studeo::button
                                                                type="button"
                                                                variant="secondary"
                                                                size="sm"
                                                                wire:click="moderateItem('{{ $item['contentType'] }}', {{ $item['contentId'] }}, 'pending_moderation')"
                                                                data-forum-moderate-action="pending_moderation"
                                                            >
                                                                {{ __('forum-livewire::forum.moderation.hold') }}
                                                            </x-studeo::button>
                                                            <x-studeo::button
                                                                type="button"
                                                                variant="secondary"
                                                                size="sm"
                                                                wire:click="moderateItem('{{ $item['contentType'] }}', {{ $item['contentId'] }}, 'flagged')"
                                                                data-forum-moderate-action="flagged"
                                                            >
                                                                {{ __('forum-livewire::forum.moderation.flag') }}
                                                            </x-studeo::button>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </x-studeo::card>

                        <x-forum-livewire::pagination :pagination="$queue['pagination']" />
                    @endif
                </div>
            @endif

            @if ($canSuspend && $activeTab === 'suspensions' && $suspensions !== null)
                <div class="space-y-6">
                    <x-studeo::card>
                        <x-slot:header>
                            <x-studeo::heading :level="2" size="sm">{{ __('forum-livewire::forum.moderation.suspend_heading') }}</x-studeo::heading>
                        </x-slot:header>

                        <form wire:submit="suspendUser" data-forum-suspend-form class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <x-studeo::input
                                id="forum-suspend-user-id"
                                wire:model="suspendUserId"
                                name="suspendUserId"
                                :label="__('forum-livewire::forum.moderation.user_id_label')"
                                :placeholder="__('forum-livewire::forum.moderation.user_id_placeholder')"
                                :error="$errors->first('suspendUserId')"
                            />
                            <x-studeo::input
                                id="forum-suspend-reason"
                                wire:model="suspendReason"
                                name="suspendReason"
                                :label="__('forum-livewire::forum.moderation.reason_label')"
                                :placeholder="__('forum-livewire::forum.moderation.reason_placeholder')"
                                :error="$errors->first('suspendReason')"
                            />
                            <x-studeo::input
                                id="forum-suspend-until"
                                wire:model="suspendedUntil"
                                type="date"
                                name="suspendedUntil"
                                :label="__('forum-livewire::forum.moderation.until_label')"
                                :hint="__('forum-livewire::forum.moderation.until_hint')"
                                :error="$errors->first('suspendedUntil')"
                            />

                            <div class="sm:col-span-3 flex justify-end">
                                <x-studeo::button type="submit" variant="primary" size="sm" data-forum-suspend-submit>
                                    {{ __('forum-livewire::forum.moderation.suspend_submit') }}
                                </x-studeo::button>
                            </div>
                        </form>
                    </x-studeo::card>

                    @if ($suspensions['items'] === [])
                        <x-forum-livewire::empty-state
                            :title="__('forum-livewire::forum.moderation.empty_suspensions_title')"
                            :description="__('forum-livewire::forum.moderation.empty_suspensions_description')"
                        />
                    @else
                        <x-studeo::card>
                            <div class="overflow-x-auto">
                                <table data-forum-suspensions-table class="w-full min-w-[40rem] text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-(--forum-border) text-xs uppercase tracking-wide text-(--forum-muted)">
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.moderation.suspension_columns.user') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.moderation.suspension_columns.reason') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.moderation.suspension_columns.expires') }}</th>
                                            <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.moderation.suspension_columns.created') }}</th>
                                            <th class="py-2.5 font-semibold text-right">{{ __('forum-livewire::forum.moderation.suspension_columns.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($suspensions['items'] as $suspension)
                                            <tr
                                                wire:key="susp-row-{{ $suspension['id'] }}"
                                                data-forum-suspension-row="{{ $suspension['userId'] }}"
                                                class="border-b border-(--forum-border) odd:bg-(--forum-surface) even:bg-(--forum-surface-subtle)/60"
                                            >
                                                <td class="py-3 pr-4">
                                                    <p class="font-medium text-(--forum-text)">{{ $suspension['user']['name'] }}</p>
                                                    <p class="text-xs font-mono text-(--forum-muted)">{{ $suspension['userId'] }}</p>
                                                </td>
                                                <td class="py-3 pr-4 text-(--forum-text)">{{ $suspension['reason'] }}</td>
                                                <td class="py-3 pr-4 whitespace-nowrap text-xs">
                                                    @if ($suspension['isPermanent'])
                                                        <x-studeo::badge variant="danger" size="sm">{{ __('forum-livewire::forum.moderation.permanent') }}</x-studeo::badge>
                                                    @else
                                                        <time datetime="{{ $suspension['suspendedUntilIso'] }}">{{ $suspension['suspendedUntilDate'] }}</time>
                                                    @endif
                                                </td>
                                                <td class="py-3 pr-4 whitespace-nowrap text-xs text-(--forum-muted)">
                                                    <time datetime="{{ $suspension['createdAtIso'] }}">{{ $suspension['createdAtHuman'] }}</time>
                                                </td>
                                                <td class="py-3 text-right whitespace-nowrap">
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="unsuspendUser('{{ $suspension['userId'] }}')"
                                                        data-forum-unsuspend-user="{{ $suspension['userId'] }}"
                                                    >
                                                        {{ __('forum-livewire::forum.moderation.unsuspend') }}
                                                    </x-studeo::button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </x-studeo::card>

                        <x-forum-livewire::pagination :pagination="$suspensions['pagination']" />
                    @endif
                </div>
            @endif
        </div>
    </x-forum-livewire::shell>
</div>
