<div>
    @php
        $breadcrumbs = [
            ['label' => __('forum-livewire::forum.breadcrumbs.forum'), 'url' => $navigation['indexUrl']],
            ['label' => __('forum-livewire::forum.breadcrumbs.channels_manage'), 'url' => null],
        ];
    @endphp

    <x-forum-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="space-y-6">
            <div class="space-y-1 border-b border-(--forum-border) pb-5">
                <x-studeo::heading :level="1" size="xl">{{ __('forum-livewire::forum.channels_manage.title') }}</x-studeo::heading>
                <x-studeo::text class="text-sm text-(--forum-muted)">{{ __('forum-livewire::forum.channels_manage.subtitle') }}</x-studeo::text>
            </div>

            @if ($actionError !== null)
                <x-studeo::alert variant="danger" data-forum-action-error>{{ $actionError }}</x-studeo::alert>
            @endif

            @if ($statusMessage !== null)
                <x-studeo::alert variant="success" data-forum-status-banner>{{ $statusMessage }}</x-studeo::alert>
            @endif

            @if ($canSubmitForm)
                <x-studeo::card>
                    <x-slot:header>
                        <x-studeo::heading :level="2" size="sm">
                            {{ $editingId !== null ? __('forum-livewire::forum.channels_manage.edit_heading') : __('forum-livewire::forum.channels_manage.create_heading') }}
                        </x-studeo::heading>
                    </x-slot:header>

                    <form wire:submit="saveChannel" data-forum-channel-form class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-studeo::input
                            id="forum-channel-name"
                            wire:model="name"
                            name="name"
                            :label="__('forum-livewire::forum.channels_manage.name_label')"
                            :placeholder="__('forum-livewire::forum.channels_manage.name_placeholder')"
                            :error="$errors->first('name')"
                        />
                        <x-studeo::input
                            id="forum-channel-slug"
                            wire:model="slug"
                            name="slug"
                            :label="__('forum-livewire::forum.channels_manage.slug_label')"
                            :placeholder="__('forum-livewire::forum.channels_manage.slug_placeholder')"
                            :hint="__('forum-livewire::forum.channels_manage.slug_hint')"
                            :error="$errors->first('slug')"
                        />
                        <x-studeo::input
                            id="forum-channel-description"
                            wire:model="description"
                            name="description"
                            :label="__('forum-livewire::forum.channels_manage.description_label')"
                            :placeholder="__('forum-livewire::forum.channels_manage.description_placeholder')"
                            :error="$errors->first('description')"
                        />
                        <x-studeo::input
                            id="forum-channel-order"
                            wire:model="order"
                            type="number"
                            name="order"
                            :label="__('forum-livewire::forum.channels_manage.order_label')"
                            :error="$errors->first('order')"
                        />

                        <div class="sm:col-span-2 flex flex-wrap items-center justify-end gap-2">
                            @if ($editingId !== null)
                                <x-studeo::button type="button" variant="secondary" size="sm" wire:click="cancelEdit" data-forum-channel-cancel>
                                    {{ __('forum-livewire::forum.channels_manage.cancel_edit') }}
                                </x-studeo::button>
                            @endif
                            <x-studeo::button type="submit" variant="primary" size="sm" data-forum-channel-submit>
                                {{ $editingId !== null ? __('forum-livewire::forum.channels_manage.update_submit') : __('forum-livewire::forum.channels_manage.create_submit') }}
                            </x-studeo::button>
                        </div>
                    </form>
                </x-studeo::card>
            @endif

            @if ($channels === [])
                <x-forum-livewire::empty-state
                    :title="__('forum-livewire::forum.channels_manage.empty_title')"
                    :description="__('forum-livewire::forum.channels_manage.empty_description')"
                />
            @else
                <x-studeo::card>
                    <div class="overflow-x-auto">
                        <table data-forum-channels-table class="w-full min-w-[44rem] text-left text-sm">
                            <thead>
                                <tr class="border-b border-(--forum-border) text-xs uppercase tracking-wide text-(--forum-muted)">
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.channels_manage.columns.name') }}</th>
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.channels_manage.columns.order') }}</th>
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.channels_manage.columns.threads') }}</th>
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.channels_manage.columns.state') }}</th>
                                    <th class="py-2.5 font-semibold text-right">{{ __('forum-livewire::forum.channels_manage.columns.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($channels as $channel)
                                    <tr
                                        wire:key="channel-row-{{ $channel['id'] }}"
                                        data-forum-channel-row="{{ $channel['id'] }}"
                                        class="border-b border-(--forum-border) align-top odd:bg-(--forum-surface) even:bg-(--forum-surface-subtle)/60"
                                    >
                                        <td class="py-3 pr-4 space-y-0.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($channel['url'] !== null)
                                                    <a href="{{ $channel['url'] }}" class="font-semibold text-(--forum-text) hover:text-(--forum-accent) transition-colors">
                                                        {{ $channel['name'] }}
                                                    </a>
                                                @else
                                                    <span class="font-semibold text-(--forum-text)">{{ $channel['name'] }}</span>
                                                @endif
                                                <span class="text-xs font-mono text-(--forum-muted)">/{{ $channel['slug'] }}</span>
                                            </div>
                                            @if ($channel['description'] !== null && $channel['description'] !== '')
                                                <p class="text-xs text-(--forum-muted)">{{ $channel['description'] }}</p>
                                            @endif
                                        </td>
                                        <td class="py-3 pr-4 tabular-nums text-(--forum-muted)">{{ $channel['order'] }}</td>
                                        <td class="py-3 pr-4 tabular-nums font-medium">{{ $channel['threadsCount'] }}</td>
                                        <td class="py-3 pr-4 whitespace-nowrap">
                                            <div class="inline-flex flex-wrap items-center gap-1.5">
                                                <x-studeo::badge :variant="$channel['isEnabled'] ? 'success' : 'neutral'" size="sm">
                                                    {{ $channel['isEnabled'] ? __('forum-livewire::forum.channels_manage.enabled') : __('forum-livewire::forum.channels_manage.disabled') }}
                                                </x-studeo::badge>
                                                @if ($channel['isPinned'])
                                                    <x-studeo::badge variant="accent" size="sm">{{ __('forum-livewire::forum.channels_manage.pinned') }}</x-studeo::badge>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                @if ($channel['canUpdate'])
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="startEdit({{ $channel['id'] }})"
                                                        data-forum-channel-edit="{{ $channel['id'] }}"
                                                    >
                                                        {{ __('forum-livewire::forum.channels_manage.edit') }}
                                                    </x-studeo::button>
                                                @endif
                                                @if ($channel['canPin'])
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="togglePin({{ $channel['id'] }})"
                                                        data-forum-channel-pin="{{ $channel['id'] }}"
                                                    >
                                                        {{ $channel['isPinned'] ? __('forum-livewire::forum.channels_manage.unpin') : __('forum-livewire::forum.channels_manage.pin') }}
                                                    </x-studeo::button>
                                                @endif
                                                @if ($channel['canEnable'])
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="toggleEnabled({{ $channel['id'] }})"
                                                        data-forum-channel-enable="{{ $channel['id'] }}"
                                                    >
                                                        {{ $channel['isEnabled'] ? __('forum-livewire::forum.channels_manage.disable') : __('forum-livewire::forum.channels_manage.enable') }}
                                                    </x-studeo::button>
                                                @endif
                                                @if ($channel['canDelete'])
                                                    <div data-forum-confirm-group class="inline-flex items-center gap-1">
                                                        <x-studeo::button
                                                            type="button"
                                                            variant="danger"
                                                            size="sm"
                                                            data-forum-confirm-arm
                                                            data-forum-channel-delete="{{ $channel['id'] }}"
                                                        >
                                                            {{ __('forum-livewire::forum.channels_manage.delete') }}
                                                        </x-studeo::button>
                                                        <div data-forum-confirm-panel class="hidden">
                                                            <div class="inline-flex items-center gap-1">
                                                                <x-studeo::button
                                                                    type="button"
                                                                    variant="danger"
                                                                    size="sm"
                                                                    wire:click="deleteChannel({{ $channel['id'] }})"
                                                                    data-forum-confirm-channel-delete="{{ $channel['id'] }}"
                                                                >
                                                                    {{ __('forum-livewire::forum.channels_manage.confirm_delete') }}
                                                                </x-studeo::button>
                                                                <x-studeo::button type="button" variant="secondary" size="sm" data-forum-confirm-cancel>
                                                                    {{ __('forum-livewire::forum.thread.cancel') }}
                                                                </x-studeo::button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-studeo::card>
            @endif
        </div>
    </x-forum-livewire::shell>
</div>
