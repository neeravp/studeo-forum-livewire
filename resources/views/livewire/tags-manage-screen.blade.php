<div>
    @php
        $breadcrumbs = [
            ['label' => __('forum-livewire::forum.breadcrumbs.forum'), 'url' => $navigation['indexUrl']],
            ['label' => __('forum-livewire::forum.breadcrumbs.tags_manage'), 'url' => null],
        ];
    @endphp

    <x-forum-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="space-y-6">
            <div class="space-y-1 border-b border-(--forum-border) pb-5">
                <x-studeo::heading :level="1" size="xl">{{ __('forum-livewire::forum.tags_manage.title') }}</x-studeo::heading>
                <x-studeo::text class="text-sm text-(--forum-muted)">{{ __('forum-livewire::forum.tags_manage.subtitle') }}</x-studeo::text>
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
                            {{ $editingId !== null ? __('forum-livewire::forum.tags_manage.edit_heading') : __('forum-livewire::forum.tags_manage.create_heading') }}
                        </x-studeo::heading>
                    </x-slot:header>

                    <form wire:submit="saveTag" data-forum-tag-form class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-studeo::input
                            id="forum-tag-name"
                            wire:model="name"
                            name="name"
                            :label="__('forum-livewire::forum.tags_manage.name_label')"
                            :placeholder="__('forum-livewire::forum.tags_manage.name_placeholder')"
                            :error="$errors->first('name')"
                        />
                        <x-studeo::input
                            id="forum-tag-slug"
                            wire:model="slug"
                            name="slug"
                            :label="__('forum-livewire::forum.tags_manage.slug_label')"
                            :placeholder="__('forum-livewire::forum.tags_manage.slug_placeholder')"
                            :hint="__('forum-livewire::forum.tags_manage.slug_hint')"
                            :error="$errors->first('slug')"
                        />

                        <div class="sm:col-span-2 flex flex-wrap items-center justify-end gap-2">
                            @if ($editingId !== null)
                                <x-studeo::button type="button" variant="secondary" size="sm" wire:click="cancelEdit" data-forum-tag-cancel>
                                    {{ __('forum-livewire::forum.tags_manage.cancel_edit') }}
                                </x-studeo::button>
                            @endif
                            <x-studeo::button type="submit" variant="primary" size="sm" data-forum-tag-submit>
                                {{ $editingId !== null ? __('forum-livewire::forum.tags_manage.update_submit') : __('forum-livewire::forum.tags_manage.create_submit') }}
                            </x-studeo::button>
                        </div>
                    </form>
                </x-studeo::card>
            @endif

            @if ($tags['items'] === [])
                <x-forum-livewire::empty-state
                    :title="__('forum-livewire::forum.tags_manage.empty_title')"
                    :description="__('forum-livewire::forum.tags_manage.empty_description')"
                />
            @else
                <x-studeo::card>
                    <div class="overflow-x-auto">
                        <table data-forum-tags-table class="w-full min-w-[36rem] text-left text-sm">
                            <thead>
                                <tr class="border-b border-(--forum-border) text-xs uppercase tracking-wide text-(--forum-muted)">
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.tags_manage.columns.name') }}</th>
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.tags_manage.columns.slug') }}</th>
                                    <th class="py-2.5 pr-4 font-semibold">{{ __('forum-livewire::forum.tags_manage.columns.threads') }}</th>
                                    <th class="py-2.5 font-semibold text-right">{{ __('forum-livewire::forum.tags_manage.columns.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tags['items'] as $tag)
                                    <tr
                                        wire:key="tag-row-{{ $tag['id'] }}"
                                        data-forum-tag-row="{{ $tag['id'] }}"
                                        class="border-b border-(--forum-border) odd:bg-(--forum-surface) even:bg-(--forum-surface-subtle)/60"
                                    >
                                        <td class="py-3 pr-4">
                                            <a href="{{ $tag['url'] }}" class="font-semibold text-(--forum-text) hover:text-(--forum-accent) transition-colors">
                                                #{{ $tag['name'] }}
                                            </a>
                                        </td>
                                        <td class="py-3 pr-4 font-mono text-xs text-(--forum-muted)">{{ $tag['slug'] }}</td>
                                        <td class="py-3 pr-4 tabular-nums font-medium">{{ $tag['threadsCount'] }}</td>
                                        <td class="py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                @if ($tag['canUpdate'])
                                                    <x-studeo::button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        wire:click="startEdit({{ $tag['id'] }})"
                                                        data-forum-tag-edit="{{ $tag['id'] }}"
                                                    >
                                                        {{ __('forum-livewire::forum.tags_manage.edit') }}
                                                    </x-studeo::button>
                                                @endif
                                                @if ($tag['canDelete'])
                                                    <div data-forum-confirm-group class="inline-flex items-center gap-1">
                                                        <x-studeo::button
                                                            type="button"
                                                            variant="danger"
                                                            size="sm"
                                                            data-forum-confirm-arm
                                                            data-forum-tag-delete="{{ $tag['id'] }}"
                                                        >
                                                            {{ __('forum-livewire::forum.tags_manage.delete') }}
                                                        </x-studeo::button>
                                                        <div data-forum-confirm-panel class="hidden">
                                                            <div class="inline-flex items-center gap-1">
                                                                <x-studeo::button
                                                                    type="button"
                                                                    variant="danger"
                                                                    size="sm"
                                                                    wire:click="deleteTag({{ $tag['id'] }})"
                                                                    data-forum-confirm-tag-delete="{{ $tag['id'] }}"
                                                                >
                                                                    {{ __('forum-livewire::forum.tags_manage.confirm_delete') }}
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

                <x-forum-livewire::pagination :pagination="$tags['pagination']" />
            @endif
        </div>
    </x-forum-livewire::shell>
</div>
