<div>
    @php
        $breadcrumbs = [
            ['label' => __('forum-livewire::forum.breadcrumbs.forum'), 'url' => $navigation['indexUrl']],
            ['label' => __('forum-livewire::forum.breadcrumbs.create'), 'url' => null],
        ];
        $channelOptions = array_map(
            static fn (array $ch): array => ['value' => $ch['id'], 'label' => $ch['name']],
            $channels,
        );
    @endphp

    <x-forum-livewire::shell :navigation="$navigation" :breadcrumbs="$breadcrumbs">
        <div class="mx-auto max-w-4xl space-y-6">
            <div class="space-y-1">
                <x-studeo::heading :level="1" size="xl">{{ __('forum-livewire::forum.create.title') }}</x-studeo::heading>
                <x-studeo::text class="text-sm text-(--forum-muted)">{{ __('forum-livewire::forum.create.subtitle') }}</x-studeo::text>
            </div>

            @if ($formError !== null)
                <x-studeo::alert variant="danger" data-forum-form-error>{{ $formError }}</x-studeo::alert>
            @endif

            <x-studeo::card>
                <form wire:submit="save" class="space-y-5" data-forum-thread-create-form>
                    <x-studeo::select
                        wire:model="channelId"
                        name="channelId"
                        :label="__('forum-livewire::forum.create.channel_label')"
                        :placeholder="__('forum-livewire::forum.create.channel_placeholder')"
                        :options="$channelOptions"
                        :value="$channelId === '' ? null : $channelId"
                        :error="$errors->first('channelId')"
                    />

                    <x-studeo::input
                        wire:model="title"
                        name="title"
                        :label="__('forum-livewire::forum.create.title_label')"
                        :placeholder="__('forum-livewire::forum.create.title_placeholder')"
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
                                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                        class="cursor-pointer rounded-full border px-3 py-1 text-xs font-medium transition-colors {{ $isSelected ? 'border-(--forum-accent) bg-(--forum-accent) text-(--forum-accent-foreground)' : 'border-(--forum-border) bg-(--forum-surface-subtle) text-(--forum-muted) hover:border-(--forum-accent) hover:text-(--forum-accent)' }}"
                                    >
                                        #{{ $tag['name'] }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <x-studeo::input
                            wire:model="tagsInput"
                            name="tagsInput"
                            :placeholder="__('forum-livewire::forum.create.tags_placeholder')"
                            :hint="__('forum-livewire::forum.create.tags_hint')"
                        />
                    </div>

                    <x-forum-livewire::markdown-composer
                        id="thread-create-composer"
                        :label="__('forum-livewire::forum.create.body_label')"
                        :tab="$composerTab"
                        :body="$body"
                        :preview-html="$previewHtml"
                        :can-upload-images="$canUploadImages"
                        :upload-error="$uploadError"
                        :body-error="$errors->first('body')"
                        :placeholder="__('forum-livewire::forum.create.body_placeholder')"
                    />

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-(--forum-border) pt-4">
                        <x-studeo::link variant="button" :href="$navigation['indexUrl']">{{ __('forum-livewire::forum.create.cancel') }}</x-studeo::link>
                        <x-studeo::button type="submit" variant="primary" data-forum-submit-thread>
                            {{ __('forum-livewire::forum.create.submit') }}
                        </x-studeo::button>
                    </div>
                </form>
            </x-studeo::card>
        </div>
    </x-forum-livewire::shell>
</div>
