<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Support\Facades\Vite;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\Seo\Data\OpenGraphData;
use Studeo\Seo\Data\SeoMetaData;
use Studeo\Seo\Data\TwitterCardData;
use Studeo\Seo\Enums\RobotsDirective;

/**
 * Normalizes nullable SeoMetaData and title fallbacks for safe Blade <head> rendering.
 */
final readonly class SeoHeadViewData
{
    public function __construct(
        public string $documentTitle,
        public ?string $description,
        public string $robots,
        public ?string $canonicalUrl,
        public ?OpenGraphData $openGraph,
        public ?TwitterCardData $twitter,
        public ?string $jsonLd,
        public ?string $cspNonce,
    ) {}

    public static function from(?SeoMetaData $seo, ?string $fallbackTitle, ForumSeoService $seoService): self
    {
        $appName = self::appName();
        $nonce = Vite::cspNonce();

        if (! $seo instanceof SeoMetaData || ! $seo->isPublic) {
            $robots = $seo instanceof SeoMetaData ? $seo->robots->value : RobotsDirective::NoIndexNoFollow->value;

            return new self(
                documentTitle: self::formatTitle($fallbackTitle, $appName),
                description: null,
                robots: $robots,
                canonicalUrl: null,
                openGraph: null,
                twitter: null,
                jsonLd: null,
                cspNonce: $nonce,
            );
        }

        $titleText = $seo->title ?? $fallbackTitle;

        return new self(
            documentTitle: self::formatTitle($titleText, $appName),
            description: $seo->description,
            robots: $seo->robots->value,
            canonicalUrl: $seo->canonicalUrl,
            openGraph: $seo->openGraph,
            twitter: $seo->twitter,
            jsonLd: $seoService->serializeJsonLd($seo),
            cspNonce: $nonce,
        );
    }

    private static function formatTitle(?string $pageTitle, string $appName): string
    {
        if (is_string($pageTitle) && $pageTitle !== '') {
            return "{$pageTitle} · {$appName}";
        }

        return $appName;
    }

    private static function appName(): string
    {
        $configured = config('app.name', 'Laravel');

        return is_string($configured) && $configured !== '' ? $configured : 'Laravel';
    }
}
