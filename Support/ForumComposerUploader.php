<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Studeo\Forum\Actions\UploadForumImageAction;
use Studeo\Forum\Exceptions\ForumImageException;
use Studeo\Forum\Exceptions\UserSuspendedException;
use Studeo\Forum\Rules\ImageRules;

/**
 * Validates and stores Markdown composer image uploads via studeo/forum and studeo/images.
 */
final class ForumComposerUploader
{
    public function __construct(
        private readonly UploadForumImageAction $upload,
        private readonly ValidationFactory $validator,
    ) {}

    /**
     * @return array{ok: bool, url: ?string, markdown: ?string, error: ?string}
     */
    public function upload(mixed $file, ?string $actorId): array
    {
        if ($actorId === null || trim($actorId) === '') {
            return $this->failure('Authentication is required to upload images.');
        }

        $validationError = $this->validateUpload($file);

        if ($validationError !== null) {
            return $this->failure($validationError);
        }

        /** @var UploadedFile $file */
        return $this->storeImage($file, $actorId);
    }

    private function validateUpload(mixed $file): ?string
    {
        $validator = $this->validator->make(['image' => $file], ImageRules::rules());

        if ($validator->fails()) {
            return (string) $validator->errors()->first('image');
        }

        return null;
    }

    /**
     * @return array{ok: bool, url: ?string, markdown: ?string, error: ?string}
     */
    private function storeImage(UploadedFile $file, string $actorId): array
    {
        try {
            $stored = ($this->upload)($this->resolveSource($file), $actorId);
            $this->cleanupTemporaryUpload($file);

            return [
                'ok' => true,
                'url' => $stored->url,
                'markdown' => "![image]({$stored->url})",
                'error' => null,
            ];
        } catch (AuthorizationException|ForumImageException|UserSuspendedException $exception) {
            $this->cleanupTemporaryUpload($file);

            return $this->failure($exception->getMessage());
        }
    }

    private function resolveSource(UploadedFile $file): UploadedFile|string
    {
        if ($file instanceof TemporaryUploadedFile) {
            return (string) $file->get();
        }

        return $file;
    }

    private function cleanupTemporaryUpload(UploadedFile $file): void
    {
        if ($file instanceof TemporaryUploadedFile) {
            $file->delete();
        }
    }

    /**
     * @return array{ok: false, url: null, markdown: null, error: string}
     */
    private function failure(string $message): array
    {
        return [
            'ok' => false,
            'url' => null,
            'markdown' => null,
            'error' => $message,
        ];
    }
}
