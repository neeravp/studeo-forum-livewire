<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Facades\Vite;
use Studeo\Seo\Data\OpenGraphData;
use Studeo\Seo\Data\SeoMetaData;
use Studeo\Seo\Data\TwitterCardData;
use Studeo\Seo\Enums\RobotsDirective;

it('renders public seo metadata, canonical link, social tags, and XSS-safe json-ld with optional csp nonce', function (): void {
    Vite::useCspNonce('nonce-xyz');

    $seo = new SeoMetaData(
        title: 'How to scaffold Livewire?',
        description: 'Step by step guide',
        canonicalUrl: 'https://example.test/forum/threads/how-to-scaffold',
        robots: RobotsDirective::IndexFollow,
        openGraph: new OpenGraphData(
            title: 'How to scaffold Livewire?',
            description: 'Step by step guide',
            url: 'https://example.test/forum/threads/how-to-scaffold',
            type: 'article',
            siteName: 'Studeo Forum',
        ),
        twitter: new TwitterCardData(
            card: 'summary_large_image',
            title: 'How to scaffold Livewire?',
            description: 'Step by step guide',
        ),
        jsonLd: [
            ['@context' => 'https://schema.org', '@type' => 'QAPage', 'name' => 'How to scaffold </script>?'],
        ],
        isPublic: true,
    );

    /** @var view-string $layoutView */
    $layoutView = 'forum-livewire::layouts.app';
    $html = app(ViewFactory::class)->make($layoutView, [
        'seo' => $seo,
        'title' => 'Fallback',
        'slot' => 'the forum body',
    ])->render();

    expect($html)->toContain('<title>How to scaffold Livewire? · Laravel</title>')
        ->and($html)->toContain('<meta name="description" content="Step by step guide">')
        ->and($html)->toContain('<meta name="robots" content="index, follow">')
        ->and($html)->toContain('<link rel="canonical" href="https://example.test/forum/threads/how-to-scaffold">')
        ->and($html)->toContain('<meta property="og:title" content="How to scaffold Livewire?">')
        ->and($html)->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->and($html)->toContain('<script type="application/ld+json" nonce="nonce-xyz">')
        ->and($html)->not->toContain('</script>?')
        ->and($html)->toContain('var(--forum-accent, var(--studeo-color-accent))')
        ->and($html)->toContain('<div x-persist="toasts">')
        ->and($html)->toContain('data-studeo-toast-region')
        ->and($html)->toContain('<!-- Livewire Styles -->')
        ->and($html)->toContain('the forum body');
});

it('fails closed on non-public or null seo metadata by omitting canonical and json-ld and emitting noindex, nofollow', function (): void {
    $privateSeo = new SeoMetaData(
        title: 'Secret Draft',
        description: 'Hidden description',
        canonicalUrl: 'https://example.test/forum/threads/secret',
        robots: RobotsDirective::NoIndexNoFollow,
        jsonLd: [
            ['@context' => 'https://schema.org', '@type' => 'QAPage', 'name' => 'Secret Draft'],
        ],
        isPublic: false,
    );

    $views = app(ViewFactory::class);
    /** @var view-string $seoHeadView */
    $seoHeadView = 'forum-livewire::components.seo-head';
    $privateHtml = $views->make($seoHeadView, ['seo' => $privateSeo])->render();

    expect($privateHtml)->toContain('<meta name="robots" content="noindex, nofollow">')
        ->and($privateHtml)->not->toContain('<link rel="canonical"')
        ->and($privateHtml)->not->toContain('application/ld+json')
        ->and($privateHtml)->not->toContain('Secret Draft');

    $nullHtml = $views->make($seoHeadView, ['seo' => null, 'title' => 'Forum Gallery'])->render();

    expect($nullHtml)->toContain('<title>Forum Gallery · Laravel</title>')
        ->and($nullHtml)->toContain('<meta name="robots" content="noindex, nofollow">')
        ->and($nullHtml)->not->toContain('application/ld+json');
});
