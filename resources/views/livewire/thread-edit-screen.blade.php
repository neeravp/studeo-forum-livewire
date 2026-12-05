<div>
    @php
        $breadcrumbs = [
            ['label' => __('forum-livewire::forum.breadcrumbs.forum'), 'url' => $navigation['indexUrl']],
            ['label' => $thread['title'], 'url' => $thread['showUrl']],
            ['label' => __('forum-livewire::forum.breadcrumbs.edit'), 'url' => null],
        ];
        $channelOptions = array_map(
            static fn (array $ch): array => ['value' => $ch['id'], 'label' => $ch['name']],
            $channels,
        );
    @endphp

    <x-forum-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="mx-auto max-w-4xl space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1">
                    <x-studeo::heading :level="1" size="xl">{{ __('forum-livewire::forum.edit.title') }}</x-studeo::heading>
                    <x-studeo::text class="text-sm text-(--forum-muted)">{{ __('forum-livewire::forum.edit.subtitle') }}</x-studeo::text>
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
                    @if ($thread['showUrl'] !== null)
                        <x-studeo::link variant="button" :href="$thread['showUrl']">{{ __('forum-livewire::forum.edit.back_to_thread') }}</x-studeo::link>
                    @endif
                </div>
            </div>

            @if (! $thread['isPublic'])
                <x-studeo::alert variant="info" data-forum-non-public-notice>
                    {{ __('forum-livewire::forum.edit.non_public_notice') }}
                </x-studeo::alert>
            @endif

            @if ($thread['isLocked'])
                <x-studeo::alert variant="warning" data-forum-locked-notice>
                    {{ __('forum-livewire::forum.edit.locked_notice') }}
                </x-studeo::alert>
            @endif

            @if ($formError !== null)
                <x-studeo::alert variant="danger" data-forum-form-error>{{ $formError }}</x-studeo::alert>
            @endif

            <x-studeo::card>
                <form wire:submit="save" class="space-y-5" data-forum-thread-edit-form>
                    <x-studeo::select
                        wire:model="channelId"
                        name="channelId"
                        :label="__('forum-livewire::forum.create.channel_label')"
                        :options="$channelOptions"
                        :value="$channelId"
                        :disabled="$thread['isLocked']"
                        :error="$errors->first('channelId')"
                    />

                    <x-studeo::input
                        wire:model="title"
                        name="title"
                        :label="__('forum-livewire::forum.create.title_label')"
                        :disabled="$thread['isLocked']"
                        :error="$errors->first('title')"
                    />

                    <div class="space-y-2">
                        <span class="block text-sm font-medium text-(--forum-text)">{{ __('forum-livewire::forum.create.tags_label') }}</span>
                        @if ($tagSuggestions !== [])
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($tagSuggestions as $tag)
                                    @php
                                        $isSelected = in_array($tag['name'], $selectedTags, true);
                                    @endphp
                                    <button
                                        type="button"
                                        wire:click="toggleTag('{{ $tag['name'] }}')"
                                        data-forum-tag-toggle="{{ $tag['name'] }}"
                                        @disabled($thread['isLocked'])
                                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                        class="cursor-pointer rounded-full border px-3 py-1 text-xs font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-50 {{ $isSelected ? 'border-(--forum-accent) bg-(--forum-accent) text-(--forum-accent-foreground)' : 'border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent)' }}"
                                    >
                                        #{{ $tag['name'] }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <x-studeo::input
                            wire:model="tagsInput"
                            name="tagsInput"
                            :disabled="$thread['isLocked']"
                            :placeholder="__('forum-livewire::forum.create.tags_placeholder')"
                            :hint="__('forum-livewire::forum.create.tags_hint')"
                        />
                    </div>

                    <x-forum-livewire::markdown-composer
                        id="thread-edit-composer"
                        :label="__('forum-livewire::forum.create.body_label')"
                        :tab="$composerTab"
                        :body="$body"
                        :preview-html="$previewHtml"
                        :can-upload-images="$canUploadImages && ! $thread['isLocked']"
                        :upload-error="$uploadError"
                        :body-error="$errors->first('body')"
                        :placeholder="__('forum-livewire::forum.create.body_placeholder')"
                    />

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-(--forum-border) pt-4">
                        <x-studeo::button type="submit" variant="primary" :disabled="$thread['isLocked']" data-forum-submit-edit>
                            {{ __('forum-livewire::forum.edit.submit') }}
                        </x-studeo::button>
                    </div>
                </form>
            </x-studeo::card>

            @if ($thread['canDelete'])
                <x-studeo::card>
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="space-y-1">
                            <x-studeo::heading :level="2" size="sm">{{ __('forum-livewire::forum.edit.danger_title') }}</x-studeo::heading>
                            <x-studeo::text class="text-sm text-(--forum-muted)">{{ __('forum-livewire::forum.edit.danger_description') }}</x-studeo::text>
                        </div>

                        <div data-forum-confirm-group class="flex items-center gap-2">
                            <x-studeo::button type="button" variant="danger" size="sm" data-forum-confirm-arm data-forum-delete-thread-trigger>
                                {{ __('forum-livewire::forum.edit.delete') }}
                            </x-studeo::button>
                            <div data-forum-confirm-panel class="hidden">
                                <div class="flex items-center gap-2">
                                    <x-studeo::button type="button" variant="danger" size="sm" wire:click="deleteThread" data-forum-confirm-delete-thread>
                                        {{ __('forum-livewire::forum.edit.confirm_delete') }}
                                    </x-studeo::button>
                                    <x-studeo::button type="button" variant="secondary" size="sm" data-forum-confirm-cancel>
                                        {{ __('forum-livewire::forum.thread.cancel') }}
                                    </x-studeo::button>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-studeo::card>
            @endif
        </div>
    </x-forum-livewire::shell>
</div>
