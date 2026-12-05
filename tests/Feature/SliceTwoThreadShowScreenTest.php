<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Contracts\ForumAuthorContract;
use Studeo\Forum\Data\ForumAuthorData;
use Studeo\Forum\Enums\ForumPostStatus;
use Studeo\Forum\Enums\ForumReactionType;
use Studeo\Forum\Enums\ForumSlugEntityType;
use Studeo\Forum\Models\ForumAnswer;
use Studeo\Forum\Models\ForumChannel;
use Studeo\Forum\Models\ForumComment;
use Studeo\Forum\Models\ForumPost;
use Studeo\Forum\Models\ForumReaction;
use Studeo\Forum\Models\ForumSlugRedirect;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Models\ForumThread;
use Studeo\ForumLivewire\Livewire\ThreadShowScreen;
use Studeo\ForumLivewire\Support\ForumThreadViewRecorder;

use function Pest\Laravel\flushSession;
use function Pest\Laravel\get;

function bindSliceTwoActors(?string $actorId = null): void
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
        /**
         * @var array<string, ForumAuthorData>
         */
        private array $authors;

        public function __construct()
        {
            $this->authors = [
                'user-ada' => new ForumAuthorData('user-ada', 'Ada Lovelace', 'adalovelace', 'https://example.test/avatars/ada.png'),
                'user-grace' => new ForumAuthorData('user-grace', 'Grace Hopper', 'ghopper', null),
                'user-linus' => new ForumAuthorData('user-linus', 'Linus Torvalds', 'ltorvalds', null),
            ];
        }

        public function resolveAuthor(string $authorId): ?ForumAuthorData
        {
            return $this->authors[$authorId] ?? null;
        }

        public function resolveAuthors(array $authorIds): array
        {
            $resolved = [];

            foreach ($authorIds as $id) {
                if (isset($this->authors[$id])) {
                    $resolved[$id] = $this->authors[$id];
                }
            }

            return $resolved;
        }
    });
}

/**
 * @return array<int, array<string, mixed>>
 */
function extractJsonLdGraph(string $html): array
{
    $matched = preg_match('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches);
    expect($matched)->toBe(1);

    $decoded = json_decode($matches[1] ?? '', true, flags: JSON_THROW_ON_ERROR);
    expect($decoded)->toBeArray();

    /** @var array<int, array<string, mixed>> $items */
    $items = isset($decoded['@graph']) && is_array($decoded['@graph']) ? $decoded['@graph'] : [$decoded];

    return $items;
}

function assertAppearsBefore(string $html, string $first, string $second): void
{
    $firstPos = strpos($html, $first);
    $secondPos = strpos($html, $second);

    expect($firstPos)->toBeInt()
        ->and($secondPos)->toBeInt()
        ->and((int) $firstPos)->toBeLessThan((int) $secondPos);
}

it('renders public Q&A thread detail with sanitized prose, deep links, related threads, and QAPage JSON-LD', function (): void {
    bindSliceTwoActors('user-ada');

    $channel = ForumChannel::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    $eloquent = ForumTag::factory()->create(['name' => 'Eloquent', 'slug' => 'eloquent']);
    $sql = ForumTag::factory()->create(['name' => 'SQL', 'slug' => 'sql']);

    $thread = ForumThread::factory()->pinned()->locked()->create([
        'channel_id' => $channel->id,
        'title' => 'How to verify Q&A deep links',
        'slug' => 'how-to-verify-qa-deep-links',
        'views_count' => 100,
        'answers_count' => 2,
    ]);
    $thread->tags()->sync([$eloquent->id, $sql->id]);

    /** @var ForumPost $post */
    $post = $thread->post;
    $post->update([
        'author_id' => 'user-ada',
        'body' => "Here is ++underlined guidance++.\n\n| Engine | Driver |\n| --- | --- |\n| PG | pgsql |\n| My | mysql |\n\n<script>alert('xss')</script>",
        'likes_count' => 14,
        'dislikes_count' => 1,
        'bookmarks_count' => 3,
        'comments_count' => 1,
    ]);

    $qComment = ForumComment::factory()->create([
        'post_id' => $post->id,
        'answer_id' => null,
        'author_id' => 'user-linus',
        'body' => 'Check ++inline underline++ <script>bad()</script>',
        'status' => ForumPostStatus::Active,
        'likes_count' => 2,
    ]);
    ForumComment::factory()->pending()->create([
        'post_id' => $post->id,
        'answer_id' => null,
        'author_id' => 'user-linus',
        'body' => 'Hidden Pending Question Comment',
    ]);

    $bestAnswer = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-grace',
        'body' => 'Accepted answer with ++highlighted++ detail.',
        'status' => ForumPostStatus::Active,
        'likes_count' => 12,
        'bookmarks_count' => 2,
        'comments_count' => 1,
    ]);
    $suggestedAnswer = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-linus',
        'body' => 'Alternative approach',
        'status' => ForumPostStatus::Active,
        'likes_count' => 4,
    ]);
    ForumAnswer::factory()->pending()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-linus',
        'body' => 'Hidden Pending Answer Body',
    ]);
    $thread->update(['best_answer_id' => $bestAnswer->id]);

    $aComment = ForumComment::factory()->create([
        'post_id' => $post->id,
        'answer_id' => $bestAnswer->id,
        'author_id' => 'user-ada',
        'body' => 'Follow-up answer note',
        'status' => ForumPostStatus::Active,
    ]);

    ForumReaction::factory()->create([
        'user_id' => 'user-ada',
        'reactable_type' => 'post',
        'reactable_id' => $post->id,
        'scope' => 'vote',
        'type' => ForumReactionType::Like,
    ]);
    ForumReaction::factory()->create([
        'user_id' => 'user-ada',
        'reactable_type' => 'post',
        'reactable_id' => $post->id,
        'scope' => 'bookmark',
        'type' => ForumReactionType::Bookmark,
    ]);

    $related = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Related Indexing Thread',
        'slug' => 'related-indexing-thread',
    ]);
    $related->post?->update(['author_id' => 'user-grace']);
    $related->tags()->sync([$eloquent->id]);

    $response = get('/forum/threads/how-to-verify-qa-deep-links?answer_sort=newest&utm_source=digest')->assertOk();
    $html = (string) $response->getContent();

    $response->assertSee('How to verify Q&A deep links')
        ->assertSee('Pinned')
        ->assertSee('Solved')
        ->assertSee('Locked')
        ->assertSee('href="/forum/channels/laravel"', false)
        ->assertSee('href="/forum/tags/eloquent"', false)
        ->assertSee('<u>underlined guidance</u>', false)
        ->assertSee('<u>inline underline</u>', false)
        ->assertSee('<table>', false)
        ->assertSee("&lt;script&gt;alert('xss')&lt;/script&gt;", false)
        ->assertDontSee('<script>alert', false)
        ->assertDontSee('<script>bad()', false)
        ->assertDontSee('Hidden Pending Question Comment')
        ->assertDontSee('Hidden Pending Answer Body')
        ->assertDontSee('@example.')
        ->assertSee("id=\"answer-{$bestAnswer->id}\"", false)
        ->assertSee("id=\"answer-{$suggestedAnswer->id}\"", false)
        ->assertSee("id=\"comment-{$qComment->id}\"", false)
        ->assertSee("id=\"comment-{$aComment->id}\"", false)
        ->assertSee('data-viewer-vote="like"', false)
        ->assertSee('data-viewer-bookmarked="true"', false)
        ->assertSee('Related Indexing Thread')
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/forum/threads/how-to-verify-qa-deep-links">', false)
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<meta name="twitter:card"', false);

    $graph = extractJsonLdGraph($html);
    $types = array_column($graph, '@type');

    expect($types)->toContain('QAPage')
        ->and($types)->toContain('BreadcrumbList');

    $qa = collect($graph)->firstWhere('@type', 'QAPage');
    expect($qa)->toBeArray()
        ->and($qa['mainEntity']['@type'] ?? null)->toBe('Question')
        ->and($qa['mainEntity']['acceptedAnswer']['url'] ?? null)->toBe("http://localhost/forum/threads/how-to-verify-qa-deep-links#answer-{$bestAnswer->id}")
        ->and($qa['mainEntity']['suggestedAnswer'][0]['url'] ?? null)->toBe("http://localhost/forum/threads/how-to-verify-qa-deep-links#answer-{$suggestedAnswer->id}")
        ->and($qa['mainEntity']['answerCount'] ?? null)->toBe(2)
        ->and($qa['mainEntity']['upvoteCount'] ?? null)->toBe(14);
});

it('sorts answers by votes, newest, and oldest while keeping the accepted answer pinned first', function (): void {
    bindSliceTwoActors(null);

    $channel = ForumChannel::factory()->create(['name' => 'General', 'slug' => 'general']);
    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Sorting Q&A answers',
        'slug' => 'sorting-qa-answers',
        'answers_count' => 3,
    ]);
    $thread->post?->update(['author_id' => 'user-ada']);

    $accepted = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-grace',
        'body' => 'Accepted low-score answer',
        'likes_count' => 1,
        'created_at' => Carbon::now()->subDays(5),
    ]);
    $olderHigherScore = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-ada',
        'body' => 'Older high-score answer',
        'likes_count' => 25,
        'created_at' => Carbon::now()->subDays(3),
    ]);
    $newerLowerScore = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-linus',
        'body' => 'Newer low-score answer',
        'likes_count' => 3,
        'created_at' => Carbon::now()->subHour(),
    ]);
    $thread->update(['best_answer_id' => $accepted->id]);

    $byVotes = (string) get('/forum/threads/sorting-qa-answers')->assertOk()->getContent();
    assertAppearsBefore($byVotes, "id=\"answer-{$accepted->id}\"", "id=\"answer-{$olderHigherScore->id}\"");
    assertAppearsBefore($byVotes, "id=\"answer-{$olderHigherScore->id}\"", "id=\"answer-{$newerLowerScore->id}\"");

    $byNewest = (string) get('/forum/threads/sorting-qa-answers?answer_sort=newest')->assertOk()->getContent();
    assertAppearsBefore($byNewest, "id=\"answer-{$accepted->id}\"", "id=\"answer-{$newerLowerScore->id}\"");
    assertAppearsBefore($byNewest, "id=\"answer-{$newerLowerScore->id}\"", "id=\"answer-{$olderHigherScore->id}\"");

    $byInvalid = (string) get('/forum/threads/sorting-qa-answers?answer_sort=invalid-value')->assertOk()->getContent();
    assertAppearsBefore($byInvalid, "id=\"answer-{$olderHigherScore->id}\"", "id=\"answer-{$newerLowerScore->id}\"");

    $livewire = Livewire::test(ThreadShowScreen::class, ['thread' => 'sorting-qa-answers']);
    $livewire->assertSet('answerSort', 'votes');
    $livewire->call('selectAnswerSort', 'newest');
    $livewire->assertSet('answerSort', 'newest');
    $livewire->assertViewHas('answers', static fn (array $answers): bool => $answers[0]['id'] === $accepted->id
        && $answers[1]['id'] === $newerLowerScore->id
        && $answers[2]['id'] === $olderHigherScore->id);
    $livewire->call('selectAnswerSort', 'oldest');
    $livewire->assertSet('answerSort', 'oldest');
    $livewire->assertViewHas('answers', static fn (array $answers): bool => $answers[0]['id'] === $accepted->id
        && $answers[1]['id'] === $olderHigherScore->id
        && $answers[2]['id'] === $newerLowerScore->id);
});

it('records thread views at most once per session on initial GET and ignores Livewire updates', function (): void {
    bindSliceTwoActors(null);

    $channel = ForumChannel::factory()->create(['name' => 'General', 'slug' => 'general']);
    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'View counting thread',
        'slug' => 'view-counting-thread',
        'views_count' => 10,
    ]);
    $thread->post?->update(['author_id' => 'user-ada']);

    get('/forum/threads/view-counting-thread')->assertOk();
    expect($thread->fresh()?->views_count)->toBe(11)
        ->and(session()->get(ForumThreadViewRecorder::SESSION_KEY))->toBe([$thread->id]);

    // Repeat GET in same session does not increment.
    get('/forum/threads/view-counting-thread')->assertOk();
    expect($thread->fresh()?->views_count)->toBe(11);

    // Livewire request header / updates do not increment even in a fresh session.
    flushSession();
    Livewire::test(ThreadShowScreen::class, ['thread' => 'view-counting-thread'])
        ->call('selectAnswerSort', 'newest')
        ->call('openShare', 'thread');
    expect($thread->fresh()?->views_count)->toBe(11);

    // Fresh normal GET increments once more.
    flushSession();
    get('/forum/threads/view-counting-thread')->assertOk();
    expect($thread->fresh()?->views_count)->toBe(12);
});

it('resolves retired thread slugs via 301 and fails closed before redirects when guest reading is disabled', function (): void {
    bindSliceTwoActors(null);

    $channel = ForumChannel::factory()->create(['name' => 'PHP', 'slug' => 'php']);
    $disabledChannel = ForumChannel::factory()->disabled()->create(['name' => 'Staff', 'slug' => 'staff']);

    $publicThread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Canonical Public Thread',
        'slug' => 'canonical-public-thread',
    ]);
    $publicThread->post?->update(['author_id' => 'user-ada']);

    $disabledThread = ForumThread::factory()->disabled()->create([
        'channel_id' => $channel->id,
        'title' => 'Disabled Thread',
        'slug' => 'disabled-thread',
    ]);
    $disabledThread->post?->update(['author_id' => 'user-ada']);

    $pendingThread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Pending Thread',
        'slug' => 'pending-thread',
    ]);
    $pendingThread->post?->update(['author_id' => 'user-ada', 'status' => ForumPostStatus::PendingModeration, 'approved_at' => null]);

    $hiddenChannelThread = ForumThread::factory()->create([
        'channel_id' => $disabledChannel->id,
        'title' => 'Hidden Channel Thread',
        'slug' => 'hidden-channel-thread',
    ]);
    $hiddenChannelThread->post?->update(['author_id' => 'user-ada']);

    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Thread->value,
        'entity_id' => $publicThread->id,
        'old_slug' => 'old-public-thread',
    ]);
    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Thread->value,
        'entity_id' => $disabledThread->id,
        'old_slug' => 'old-disabled-thread',
    ]);
    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Thread->value,
        'entity_id' => $pendingThread->id,
        'old_slug' => 'old-pending-thread',
    ]);

    get('/forum/threads/old-public-thread')
        ->assertStatus(301)
        ->assertRedirect('http://localhost/forum/threads/canonical-public-thread');

    get('/forum/threads/old-disabled-thread')->assertNotFound();
    get('/forum/threads/old-pending-thread')->assertNotFound();
    get('/forum/threads/disabled-thread')->assertNotFound();
    get('/forum/threads/pending-thread')->assertNotFound();
    get('/forum/threads/hidden-channel-thread')->assertNotFound();
    get('/forum/threads/missing-thread')->assertNotFound();

    // Private forum blocks guests BEFORE retired slug redirect resolution.
    config(['forum.guest_access.allow_reading' => false]);
    get('/forum/threads/old-public-thread')->assertStatus(401);
    get('/forum/threads/canonical-public-thread')->assertStatus(401);

    Route::get('/login', static fn (): string => 'login-page')->name('login');
    Route::getRoutes()->refreshNameLookups();
    get('/forum/threads/old-public-thread')->assertRedirect(route('login'));

    // Authenticated viewer with guest reading disabled gets neutral fallback title and zero SEO leaks.
    bindSliceTwoActors('user-ada');
    get('/forum/threads/canonical-public-thread')
        ->assertOk()
        ->assertSee('<title>Thread · Laravel</title>', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false)
        ->assertDontSee('<meta property="og:', false);
});

it('opens deep-link share dialogs for question, answer, and comment without leaking private metadata', function (): void {
    bindSliceTwoActors('user-ada');

    $channel = ForumChannel::factory()->create(['name' => 'Testing', 'slug' => 'testing']);
    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Shareable Thread Title',
        'slug' => 'shareable-thread-title',
    ]);
    /** @var ForumPost $post */
    $post = $thread->post;
    $post->update(['author_id' => 'user-ada', 'body' => 'Root question body for sharing.']);

    $answer = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-grace',
        'body' => 'Specific answer excerpt for deep sharing.',
    ]);
    $comment = ForumComment::factory()->create([
        'post_id' => $post->id,
        'answer_id' => $answer->id,
        'author_id' => 'user-linus',
        'body' => 'Specific comment excerpt for deep sharing.',
    ]);

    $livewire = Livewire::test(ThreadShowScreen::class, ['thread' => 'shareable-thread-title']);
    $livewire->call('openShare', 'answer', $answer->id);
    $livewire->assertSet('shareOpen', true);
    $livewire->assertViewHas('shareCard', static fn (?array $card): bool => $card !== null
        && $card['isPublic'] === true
        && $card['shareUrl'] === "http://localhost/forum/threads/shareable-thread-title#answer-{$answer->id}"
        && str_contains((string) $card['excerpt'], 'Specific answer excerpt'));
    $livewire->assertSee("http://localhost/forum/threads/shareable-thread-title#answer-{$answer->id}");
    $livewire->call('openShare', 'comment', $comment->id);
    $livewire->assertViewHas('shareCard', static fn (?array $card): bool => $card !== null
        && $card['shareUrl'] === "http://localhost/forum/threads/shareable-thread-title#comment-{$comment->id}"
        && str_contains((string) $card['excerpt'], 'Specific comment excerpt'));
    $livewire->call('closeShare');
    $livewire->assertSet('shareOpen', false);
    $livewire->assertDontSee('data-forum-share-dialog', false);

    config(['forum.guest_access.allow_reading' => false]);
    Livewire::test(ThreadShowScreen::class, ['thread' => 'shareable-thread-title'])
        ->call('openShare', 'thread')
        ->assertViewHas('shareCard', static fn (?array $card): bool => $card !== null
            && $card['isPublic'] === false
            && $card['title'] === null
            && $card['excerpt'] === null
            && $card['shareUrl'] === 'http://localhost/forum/threads/shareable-thread-title');
});
