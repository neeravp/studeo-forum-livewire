<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Contracts\ForumAuthorContract;
use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Data\ForumAuthorData;
use Studeo\Forum\Enums\ForumPostStatus;
use Studeo\Forum\Enums\ForumReactionType;
use Studeo\Forum\Models\ForumAnswer;
use Studeo\Forum\Models\ForumChannel;
use Studeo\Forum\Models\ForumComment;
use Studeo\Forum\Models\ForumPost;
use Studeo\Forum\Models\ForumReaction;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Models\ForumThread;

use function Pest\Laravel\get;

function bindStepTenFiveActors(?string $actorId = null): void
{
    app()->bind(ForumActorResolver::class, static fn (): ForumActorResolver => new class($actorId) implements ForumActorResolver
    {
        public function __construct(private readonly ?string $actorId) {}

        public function resolveActorId(): ?string
        {
            return $this->actorId;
        }
    });

    app()->bind(ForumAuthorContract::class, static fn (): ForumAuthorContract => new class implements ForumAuthorContract
    {
        public function resolveAuthor(string $authorId): ?ForumAuthorData
        {
            return match ($authorId) {
                'user-ada' => new ForumAuthorData('user-ada', 'Ada Lovelace', 'adalovelace', null),
                'user-grace' => new ForumAuthorData('user-grace', 'Grace Hopper', 'ghopper', null),
                default => null,
            };
        }

        public function resolveAuthors(array $authorIds): array
        {
            $resolved = [];

            foreach ($authorIds as $id) {
                $author = $this->resolveAuthor($id);

                if ($author !== null) {
                    $resolved[$id] = $author;
                }
            }

            return $resolved;
        }
    });

    app()->bind(ForumAuthorizer::class, static fn (): ForumAuthorizer => new class implements ForumAuthorizer
    {
        public function allows(ForumAuthorizationContext $context): bool
        {
            return true;
        }
    });
}

it('renders SVG icon action buttons with aria-label and tooltips across thread.show, answers, comments, and bookmarks', function (): void {
    bindStepTenFiveActors('user-grace');

    $channel = ForumChannel::factory()->create(['name' => 'Engineering', 'slug' => 'engineering']);
    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'SVG Action Controls Thread',
        'slug' => 'svg-action-controls-thread',
        'answers_count' => 2,
    ]);
    $post = ForumPost::query()->where('thread_id', $thread->id)->firstOrFail();
    $post->update([
        'author_id' => 'user-ada',
        'body' => 'Thread question body.',
        'status' => ForumPostStatus::Active,
        'approved_at' => Carbon::now()->subHour(),
    ]);

    $otherAnswer = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-ada',
        'body' => 'Answer from Ada.',
    ]);
    $ownAnswer = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-grace',
        'body' => 'Own answer from Grace.',
    ]);
    $otherComment = ForumComment::factory()->create([
        'post_id' => $post->id,
        'answer_id' => null,
        'author_id' => 'user-ada',
        'body' => 'Comment from Ada.',
    ]);
    $ownComment = ForumComment::factory()->create([
        'post_id' => $post->id,
        'answer_id' => null,
        'author_id' => 'user-grace',
        'body' => 'Own comment from Grace.',
    ]);

    ForumReaction::factory()->create([
        'user_id' => 'user-grace',
        'reactable_type' => 'post',
        'reactable_id' => $post->id,
        'scope' => 'bookmark',
        'type' => ForumReactionType::Bookmark,
    ]);

    $html = (string) get("/forum/threads/{$thread->slug}")->assertOk()->getContent();

    expect(substr_count($html, 'data-forum-share-trigger="thread"'))->toBe(1)
        ->and($html)->not->toContain('>▲<')
        ->and($html)->not->toContain('>▼<')
        ->and($html)->not->toContain('▲</span')
        ->and($html)->toContain('data-forum-question-actions')
        ->and($html)->toContain("data-forum-answer-actions=\"answer-{$otherAnswer->id}\"");

    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);

    $expressions = [
        '//*[@data-forum-vote-like="question"]',
        '//*[@data-forum-vote-dislike="question"]',
        '//*[@data-forum-bookmark-toggle="question"]',
        '//*[@data-forum-question-actions]//*[@data-forum-copy]',
        '//*[@data-forum-share-trigger="thread"]',
        '//*[@data-forum-flag-trigger="question"]',
        "//*[@data-forum-vote-like=\"answer-{$otherAnswer->id}\"]",
        "//*[@data-forum-vote-dislike=\"answer-{$otherAnswer->id}\"]",
        "//*[@data-forum-bookmark-toggle=\"answer-{$otherAnswer->id}\"]",
        "//*[@data-forum-answer-permalink=\"{$otherAnswer->id}\"]",
        "//*[@data-forum-answer-actions=\"answer-{$otherAnswer->id}\"]//*[@data-forum-copy]",
        "//*[@data-forum-share-trigger=\"answer-{$otherAnswer->id}\"]",
        "//*[@data-forum-flag-trigger=\"answer-{$otherAnswer->id}\"]",
        "//*[@data-forum-edit-answer=\"{$ownAnswer->id}\"]",
        "//*[@data-forum-delete-answer=\"{$ownAnswer->id}\"]",
        "//*[@data-forum-comment-like=\"{$otherComment->id}\"]",
        "//*[@data-forum-comment-bookmark=\"{$otherComment->id}\"]",
        "//*[@data-forum-comment-permalink=\"{$otherComment->id}\"]",
        "//*[@data-forum-comment=\"{$otherComment->id}\"]//*[@data-forum-copy]",
        "//*[@data-forum-share-trigger=\"comment-{$otherComment->id}\"]",
        "//*[@data-forum-flag-trigger=\"comment-{$otherComment->id}\"]",
        "//*[@data-forum-edit-comment=\"{$ownComment->id}\"]",
        "//*[@data-forum-delete-comment=\"{$ownComment->id}\"]",
    ];

    foreach ($expressions as $expr) {
        $nodes = $xpath->query($expr);
        expect($nodes)->toBeInstanceOf(DOMNodeList::class);
        assert($nodes instanceof DOMNodeList);
        expect($nodes->length)->toBe(1, "Expected 1 node for {$expr}");
        $node = $nodes->item(0);
        expect($node)->toBeInstanceOf(DOMElement::class);
        assert($node instanceof DOMElement);
        $svgs = $xpath->query('.//*[local-name()="svg"]', $node);
        expect($svgs)->toBeInstanceOf(DOMNodeList::class);
        assert($svgs instanceof DOMNodeList);
        expect($node->getAttribute('aria-label'))->not->toBe('', "Missing aria-label on {$expr}")
            ->and($node->getAttribute('data-forum-tooltip'))->not->toBe('', "Missing data-forum-tooltip on {$expr}")
            ->and($svgs->length)->toBeGreaterThanOrEqual(1, "Missing SVG icon on {$expr}");
    }

    $bookmarksHtml = (string) get('/forum/bookmarks')->assertOk()->getContent();
    $bookmarksDom = new DOMDocument;
    @$bookmarksDom->loadHTML($bookmarksHtml);
    $bookmarksXpath = new DOMXPath($bookmarksDom);
    $unbookmarkNodes = $bookmarksXpath->query("//*[@data-forum-unbookmark=\"post-{$post->id}\"]");
    expect($unbookmarkNodes)->toBeInstanceOf(DOMNodeList::class);
    assert($unbookmarkNodes instanceof DOMNodeList);
    expect($unbookmarkNodes->length)->toBe(1);
    $unbookmarkNode = $unbookmarkNodes->item(0);
    assert($unbookmarkNode instanceof DOMElement);
    $unbookmarkSvgs = $bookmarksXpath->query('.//*[local-name()="svg"]', $unbookmarkNode);
    assert($unbookmarkSvgs instanceof DOMNodeList);
    expect($unbookmarkNode->getAttribute('aria-label'))->not->toBe('')
        ->and($unbookmarkNode->getAttribute('data-forum-tooltip'))->not->toBe('')
        ->and($unbookmarkSvgs->length)->toBeGreaterThanOrEqual(1);
});

it('renders compact thread cards with upvote chip, Solved/Open status badge, and inline icon counters across discovery screens', function (): void {
    bindStepTenFiveActors(null);

    $channel = ForumChannel::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    $tag = ForumTag::factory()->create(['name' => 'Testing', 'slug' => 'testing']);

    $solvedThread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Solved Compact Card Thread',
        'slug' => 'solved-compact-card-thread',
        'answers_count' => 2,
        'views_count' => 144,
    ]);
    $answer = ForumAnswer::factory()->create([
        'thread_id' => $solvedThread->id,
        'author_id' => 'user-ada',
        'body' => 'Accepted answer.',
    ]);
    $solvedThread->update(['best_answer_id' => $answer->id]);
    $solvedThread->tags()->sync([$tag->id]);

    $openThread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Open Compact Card Thread',
        'slug' => 'open-compact-card-thread',
        'answers_count' => 0,
        'views_count' => 19,
    ]);
    $openThread->tags()->sync([$tag->id]);

    foreach (['/forum', '/forum/channels/laravel', '/forum/tags/testing', '/forum/search?q=Compact'] as $url) {
        $html = (string) get($url)->assertOk()->getContent();

        expect($html)->not->toContain('sm:w-28 sm:shrink-0 sm:flex-col')
            ->and($html)->toContain('data-forum-thread-votes')
            ->and($html)->toContain('data-forum-thread-status="solved"')
            ->and($html)->toContain('data-forum-thread-status="open"')
            ->and($html)->toContain('data-forum-thread-answers')
            ->and($html)->toContain('data-forum-thread-views-count');

        $dom = new DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);

        foreach (['data-forum-thread-votes', 'data-forum-thread-answers', 'data-forum-thread-views-count'] as $attr) {
            $nodes = $xpath->query("//*[@{$attr}]");
            expect($nodes)->toBeInstanceOf(DOMNodeList::class);
            assert($nodes instanceof DOMNodeList);
            expect($nodes->length)->toBeGreaterThanOrEqual(2);
            $first = $nodes->item(0);
            assert($first instanceof DOMElement);
            $svgs = $xpath->query('.//*[local-name()="svg"]', $first);
            assert($svgs instanceof DOMNodeList);
            expect($svgs->length)->toBeGreaterThanOrEqual(1);
        }
    }
});

it('supports host-embedded shell and subnav visibility/sticky configuration toggles', function (): void {
    bindStepTenFiveActors(null);

    $defaultHtml = (string) get('/forum')->assertOk()->getContent();
    expect($defaultHtml)->toContain('data-forum-nav-sticky="true"')
        ->and($defaultHtml)->toContain('studeo-forum-nav-sticky')
        ->and($defaultHtml)->toContain('data-forum-nav-brand')
        ->and($defaultHtml)->toContain('data-forum-page-header');

    config([
        'forum-livewire.sticky_nav' => false,
        'forum-livewire.show_brand' => false,
        'forum-livewire.show_page_header' => false,
    ]);

    $embeddedHtml = (string) get('/forum')->assertOk()->getContent();
    expect($embeddedHtml)->toContain('data-forum-nav-sticky="false"')
        ->and($embeddedHtml)->not->toContain('studeo-forum-nav-sticky')
        ->and($embeddedHtml)->not->toContain('data-forum-nav-brand')
        ->and($embeddedHtml)->not->toContain('data-forum-page-header');

    config(['forum-livewire.show_nav' => false]);
    $noNavHtml = (string) get('/forum')->assertOk()->getContent();
    expect($noNavHtml)->not->toContain('data-forum-nav');
});

it('renders optional host hero and sidebar view hooks when configured and fails safe when absent', function (): void {
    bindStepTenFiveActors(null);
    View::addNamespace('test-fixtures', __DIR__.'/../Fixtures/views');

    $channel = ForumChannel::factory()->create(['name' => 'Engineering', 'slug' => 'engineering']);
    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Host Hook Thread',
        'slug' => 'host-hook-thread',
    ]);

    config([
        'forum-livewire.hero_view' => 'test-fixtures::host-hero',
        'forum-livewire.discovery_sidebar_view' => 'test-fixtures::host-discovery-sidebar',
        'forum-livewire.thread_sidebar_view' => 'test-fixtures::host-thread-sidebar',
    ]);

    $indexHtml = (string) get('/forum')->assertOk()->getContent();
    expect($indexHtml)->toContain('data-forum-host-hero')
        ->and($indexHtml)->toContain('data-test-host-hero="true"')
        ->and($indexHtml)->toContain('data-forum-host-sidebar="discovery"')
        ->and($indexHtml)->toContain('data-test-host-discovery-cta="true"');

    $showHtml = (string) get("/forum/threads/{$thread->slug}")->assertOk()->getContent();
    expect($showHtml)->toContain('data-forum-host-hero')
        ->and($showHtml)->toContain('data-forum-host-sidebar="thread"')
        ->and($showHtml)->toContain('data-test-host-thread-cta="true"')
        ->and($showHtml)->toContain('host-hook-thread');

    config([
        'forum-livewire.hero_view' => 'nonexistent::missing-hero',
        'forum-livewire.discovery_sidebar_view' => 'nonexistent::missing-discovery',
        'forum-livewire.thread_sidebar_view' => 'nonexistent::missing-thread',
    ]);

    $safeIndexHtml = (string) get('/forum')->assertOk()->getContent();
    expect($safeIndexHtml)->not->toContain('data-forum-host-hero')
        ->and($safeIndexHtml)->not->toContain('data-forum-host-sidebar');

    $safeShowHtml = (string) get("/forum/threads/{$thread->slug}")->assertOk()->getContent();
    expect($safeShowHtml)->not->toContain('data-forum-host-hero')
        ->and($safeShowHtml)->not->toContain('data-forum-host-sidebar');
});
