<form wire:submit="save" class="space-y-4" data-forum-answer-composer="{{ $isEditing ? 'edit' : 'create' }}">
    @if ($formError !== null)
        <x-studeo::alert variant="danger" data-forum-answer-error>{{ $formError }}</x-studeo::alert>
    @endif

    <x-forum-livewire::markdown-composer
        :id="$isEditing ? 'answer-edit-'.$answerId : 'answer-create-'.$threadId"
        :label="$isEditing ? __('forum-livewire::forum.thread.save_answer') : __('forum-livewire::forum.thread.your_answer')"
        :tab="$composerTab"
        :body="$body"
        :preview-html="$previewHtml"
        :can-upload-images="$canUploadImages"
        :upload-error="$uploadError"
        :body-error="$errors->first('body')"
        :rows="$isEditing ? 8 : 9"
        :placeholder="__('forum-livewire::forum.thread.answer_placeholder')"
    />

    <div class="flex flex-wrap items-center justify-end gap-2">
        @if ($isEditing)
            <x-studeo::button type="button" variant="secondary" size="sm" wire:click="cancelEdit" data-forum-cancel-answer-edit>
                {{ __('forum-livewire::forum.thread.cancel') }}
            </x-studeo::button>
        @endif
        <x-studeo::button type="submit" variant="primary" size="md" data-forum-submit-answer>
            {{ $isEditing ? __('forum-livewire::forum.thread.save_answer') : __('forum-livewire::forum.thread.post_answer') }}
        </x-studeo::button>
    </div>
</form>
