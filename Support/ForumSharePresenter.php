<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Studeo\Forum\Models\ForumThread;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\Seo\Data\SeoMetaData;
use Studeo\Seo\Data\ShareCardData;

/**
 * Resolves and projects fail-closed social share card payloads for threads, answers, and comments.
 */
final class ForumSharePresenter
{
    public const array TARGET_TYPES = ['thread', 'answer', 'comment'];

    public function __construct(
        private readonly ForumSeoService $seo,
    ) {}

    public static function normalizeTargetType(?string $targetType): string
    {
        $candidate = is_string($targetType) ? strtolower(trim($targetType)) : 'thread';

        return in_array($candidate, self::TARGET_TYPES, true) ? $candidate : 'thread';
    }

    /**
     * @return array<string, mixed>
     */
    public function forTarget(ForumThread $thread, string $targetType, ?int $targetId, ?SeoMetaData $seoMeta = null): array
    {
        $normalized = self::normalizeTargetType($targetType);
        $resolvedId = $normalized === 'thread' ? null : $this->positiveId($targetId);
        $card = $this->resolveCard($thread, $normalized, $resolvedId, $seoMeta);

        return $this->presentShareCard($card, $normalized, $resolvedId);
    }

    /**
     * @return array<string, mixed>
     */
    public function presentShareCard(ShareCardData $card, string $targetType, ?int $targetId = null): array
    {
        if (! $card->isPublic) {
            return $this->privateShareCard($card, $targetType, $targetId);
        }

        return [
            'isPublic' => true,
            'targetType' => $targetType,
            'targetId' => $targetId,
            'canonicalUrl' => $card->canonicalUrl,
            'shareUrl' => $card->shareUrl,
            'title' => $card->title,
            'excerpt' => $card->excerpt,
            'eyebrow' => $card->eyebrow,
            'authorName' => $card->author?->name,
            'authorHandle' => $card->author?->handle,
            'tags' => array_values($card->tags),
            'stats' => $card->stats,
            'imageUrl' => $card->imageUrl,
            'imageAlt' => $card->imageAlt,
        ];
    }

    private function resolveCard(ForumThread $thread, string $targetType, ?int $targetId, ?SeoMetaData $seoMeta): ShareCardData
    {
        if ($targetType === 'thread') {
            return $this->cachedThreadCard($seoMeta) ?? $this->seo->forThreadShareCard($thread, generateImage: false);
        }

        return match ($targetType) {
            'answer' => $this->seo->forThreadShareCard($thread, answerId: $targetId, generateImage: false),
            default => $this->seo->forThreadShareCard($thread, commentId: $targetId, generateImage: false),
        };
    }

    private function cachedThreadCard(?SeoMetaData $seoMeta): ?ShareCardData
    {
        return $seoMeta instanceof SeoMetaData ? $seoMeta->shareCard : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function privateShareCard(ShareCardData $card, string $targetType, ?int $targetId): array
    {
        return [
            'isPublic' => false,
            'targetType' => $targetType,
            'targetId' => $targetId,
            'canonicalUrl' => $card->canonicalUrl,
            'shareUrl' => $card->shareUrl,
            'title' => null,
            'excerpt' => null,
            'eyebrow' => null,
            'authorName' => null,
            'authorHandle' => null,
            'tags' => [],
            'stats' => [],
            'imageUrl' => null,
            'imageAlt' => null,
        ];
    }

    private function positiveId(?int $id): ?int
    {
        return $id !== null && $id > 0 ? $id : null;
    }
}
