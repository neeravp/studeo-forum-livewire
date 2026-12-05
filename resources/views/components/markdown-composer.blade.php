@props([
    'id' => 'forum-composer',
    'label' => null,
    'tab' => 'write',
    'body' => '',
    'previewHtml' => '',
    'canUploadImages' => false,
    'uploadError' => null,
    'bodyError' => null,
    'placeholder' => '',
    'rows' => 10,
    'tabMethod' => 'switchTab',
    'uploadModel' => 'imageUpload',
    'bodyModel' => 'body',
])
<div
    data-forum-composer="{{ $id }}"
    class="space-y-2"
>
    @if ($label !== null && $label !== '')
        <label for="{{ $id }}-textarea" class="block text-sm font-medium text-(--forum-text)">
            {{ $label }}
        </label>
    @endif

    <div
        data-composer-dropzone
        class="overflow-hidden rounded-(--forum-radius-container) border bg-(--forum-surface) transition-colors data-[composer-dragging=true]:border-(--forum-accent) {{ $bodyError ? 'border-(--forum-danger)' : 'border-(--forum-border)' }}"
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-(--forum-border) bg-(--forum-surface-subtle) px-3 py-2">
            <div class="inline-flex rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface) p-0.5" role="tablist">
                <button
                    type="button"
                    role="tab"
                    wire:click="{{ $tabMethod }}('write')"
                    data-composer-tab="write"
                    aria-selected="{{ $tab === 'write' ? 'true' : 'false' }}"
                    class="cursor-pointer rounded-(--forum-radius-control) px-3 py-1 text-xs font-medium transition-colors {{ $tab === 'write' ? 'bg-(--forum-accent) text-(--forum-accent-foreground)' : 'text-(--forum-muted) hover:text-(--forum-text)' }}"
                >
                    {{ __('forum-livewire::forum.composer.write') }}
                </button>
                <button
                    type="button"
                    role="tab"
                    wire:click="{{ $tabMethod }}('preview')"
                    data-composer-tab="preview"
                    aria-selected="{{ $tab === 'preview' ? 'true' : 'false' }}"
                    class="cursor-pointer rounded-(--forum-radius-control) px-3 py-1 text-xs font-medium transition-colors {{ $tab === 'preview' ? 'bg-(--forum-accent) text-(--forum-accent-foreground)' : 'text-(--forum-muted) hover:text-(--forum-text)' }}"
                >
                    {{ __('forum-livewire::forum.composer.preview') }}
                </button>
            </div>

            @if ($tab === 'write')
                <div class="flex flex-wrap items-center gap-1" role="toolbar" aria-label="Markdown formatting">
                    @foreach ([
                        ['action' => 'heading', 'label' => __('forum-livewire::forum.composer.toolbar.heading'), 'glyph' => 'H'],
                        ['action' => 'bold', 'label' => __('forum-livewire::forum.composer.toolbar.bold'), 'glyph' => 'B'],
                        ['action' => 'italic', 'label' => __('forum-livewire::forum.composer.toolbar.italic'), 'glyph' => 'I'],
                        ['action' => 'underline', 'label' => __('forum-livewire::forum.composer.toolbar.underline'), 'glyph' => 'U'],
                        ['action' => 'strike', 'label' => __('forum-livewire::forum.composer.toolbar.strike'), 'glyph' => 'S'],
                        ['action' => 'code', 'label' => __('forum-livewire::forum.composer.toolbar.code'), 'glyph' => '</>'],
                        ['action' => 'code-block', 'label' => __('forum-livewire::forum.composer.toolbar.code_block'), 'glyph' => '{ }'],
                        ['action' => 'quote', 'label' => __('forum-livewire::forum.composer.toolbar.quote'), 'glyph' => '“ ”'],
                        ['action' => 'ul', 'label' => __('forum-livewire::forum.composer.toolbar.ul'), 'glyph' => '•'],
                        ['action' => 'ol', 'label' => __('forum-livewire::forum.composer.toolbar.ol'), 'glyph' => '1.'],
                        ['action' => 'table', 'label' => __('forum-livewire::forum.composer.toolbar.table'), 'glyph' => '⊞'],
                        ['action' => 'link', 'label' => __('forum-livewire::forum.composer.toolbar.link'), 'glyph' => '🔗'],
                    ] as $tool)
                        <button
                            type="button"
                            data-composer-action="{{ $tool['action'] }}"
                            title="{{ $tool['label'] }}"
                            aria-label="{{ $tool['label'] }}"
                            class="inline-flex h-7 min-w-7 cursor-pointer items-center justify-center rounded-(--forum-radius-control) border border-transparent px-1.5 font-(family-name:--forum-font-mono) text-xs font-medium text-(--forum-muted) hover:border-(--forum-border) hover:bg-(--forum-surface) hover:text-(--forum-text) transition-colors"
                        >
                            {{ $tool['glyph'] }}
                        </button>
                    @endforeach

                    @if ($canUploadImages)
                        <label
                            for="{{ $id }}-upload"
                            data-composer-upload-label
                            class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-(--forum-radius-control) border border-(--forum-border) bg-(--forum-surface) px-2 text-xs font-medium text-(--forum-text) hover:border-(--forum-accent) hover:text-(--forum-accent) transition-colors"
                        >
                            <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M1 5.25A2.25 2.25 0 0 1 3.25 3h13.5A2.25 2.25 0 0 1 19 5.25v9.5A2.25 2.25 0 0 1 16.75 17H3.25A2.25 2.25 0 0 1 1 14.75v-9.5Zm1.5 5.81v3.69c0 .414.336.75.75.75h13.5a.75.75 0 0 0 .75-.75v-2.69l-2.22-2.219a.75.75 0 0 0-1.06 0l-1.91 1.909-.47-.47a.75.75 0 0 0-1.06 0L6.53 14.5h-.001l-2.06-2.06a.75.75 0 0 0-1.06 0l-.91.91ZM6 7.5a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Z" clip-rule="evenodd" />
                            </svg>
                            <span wire:loading.remove wire:target="{{ $uploadModel }}">{{ __('forum-livewire::forum.composer.upload_image') }}</span>
                            <span wire:loading wire:target="{{ $uploadModel }}">{{ __('forum-livewire::forum.composer.uploading') }}</span>
                        </label>
                        <input
                            id="{{ $id }}-upload"
                            type="file"
                            accept="image/png,image/jpeg,image/webp,image/gif"
                            wire:model.live="{{ $uploadModel }}"
                            data-composer-file-input
                            class="sr-only"
                        >
                    @endif
                </div>
            @endif
        </div>

        @if ($tab === 'write')
            <textarea
                id="{{ $id }}-textarea"
                wire:model="{{ $bodyModel }}"
                data-composer-textarea
                rows="{{ $rows }}"
                placeholder="{{ $placeholder }}"
                class="block w-full resize-y border-0 bg-(--forum-surface) px-3.5 py-3 font-(family-name:--forum-font-mono) text-sm leading-relaxed text-(--forum-text) placeholder:text-(--forum-muted) focus:outline-none"
            ></textarea>
            @if ($canUploadImages)
                <div class="border-t border-(--forum-border) bg-(--forum-surface-subtle)/60 px-3.5 py-1.5 text-xs text-(--forum-muted)">
                    {{ __('forum-livewire::forum.composer.drop_hint') }}
                </div>
            @endif
        @else
            <div data-composer-preview class="min-h-40 bg-(--forum-surface) p-4">
                @if ($previewHtml !== '')
                    <div class="studeo-forum-prose min-w-0 overflow-x-auto break-words">
                        {!! $previewHtml !!}
                    </div>
                @else
                    <p class="text-sm text-(--forum-muted)">{{ __('forum-livewire::forum.composer.empty_preview') }}</p>
                @endif
            </div>
        @endif
    </div>

    @if ($uploadError !== null && $uploadError !== '')
        <p data-composer-upload-error class="text-xs font-medium text-(--forum-danger)" role="alert">{{ $uploadError }}</p>
    @endif

    @if ($bodyError !== null && $bodyError !== '')
        <p data-composer-body-error class="text-xs font-medium text-(--forum-danger)" role="alert">{{ $bodyError }}</p>
    @endif
</div>
