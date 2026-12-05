<div>
    @if ($open)
        @php
            $reasonOptions = [];

            foreach ($reasons as $value => $label) {
                $reasonOptions[] = ['value' => $value, 'label' => $label];
            }
        @endphp
        <div
            wire:keydown.escape.window="closeFlag"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                wire:click="closeFlag"
                aria-hidden="true"
                class="fixed inset-0 bg-black/55 backdrop-blur-xs"
            ></div>
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="forum-flag-dialog-title"
                data-forum-flag-dialog
                class="relative z-10 w-full max-w-md rounded-(--forum-radius-container) border border-(--forum-border) bg-(--forum-surface) p-5 sm:p-6 shadow-xl space-y-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <x-studeo::heading :level="2" size="lg" id="forum-flag-dialog-title">
                            {{ __('forum-livewire::forum.flag.title') }}
                        </x-studeo::heading>
                        <p class="text-xs text-(--forum-muted)">{{ __('forum-livewire::forum.flag.subtitle') }}</p>
                    </div>
                    <x-studeo::button
                        type="button"
                        variant="ghost"
                        size="sm"
                        wire:click="closeFlag"
                        data-forum-flag-close
                        :aria-label="__('forum-livewire::forum.flag.close')"
                    >
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </x-studeo::button>
                </div>

                @if ($formError !== null)
                    <x-studeo::alert variant="danger" data-forum-flag-error>{{ $formError }}</x-studeo::alert>
                @endif

                <form wire:submit="submitFlag" class="space-y-4">
                    <x-studeo::select
                        wire:model="reason"
                        name="reason"
                        :label="__('forum-livewire::forum.flag.reason_label')"
                        :options="$reasonOptions"
                        :value="$reason"
                        :error="$errors->first('reason')"
                    />

                    <x-studeo::textarea
                        wire:model="notes"
                        name="notes"
                        rows="3"
                        :label="__('forum-livewire::forum.flag.notes_label')"
                        :placeholder="__('forum-livewire::forum.flag.notes_placeholder')"
                        :error="$errors->first('notes')"
                    />

                    <div class="flex items-center justify-end gap-2">
                        <x-studeo::button type="button" variant="secondary" size="sm" wire:click="closeFlag">
                            {{ __('forum-livewire::forum.flag.cancel') }}
                        </x-studeo::button>
                        <x-studeo::button type="submit" variant="primary" size="sm" data-forum-submit-flag>
                            {{ __('forum-livewire::forum.flag.submit') }}
                        </x-studeo::button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
