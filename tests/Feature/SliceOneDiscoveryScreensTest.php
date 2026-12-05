<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Contracts\ForumAuthorContract;
use Studeo\Forum\Data\ForumAuthorData;
use Studeo\Forum\Enums\ForumPostStatus;
use Studeo\Forum\Enums\ForumSlugEntityType;
use Studeo\Forum\Models\ForumAnswer;
use Studeo\Forum\Models\ForumChannel;
use Studeo\Forum\Models\ForumReputationLedger;
use Studeo\Forum\Models\ForumSlugRedirect;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Models\ForumThread;
use Studeo\ForumLivewire\Livewire\IndexScreen;
use Studeo\ForumLivewire\Livewire\LeaderboardScreen;
use Studeo\ForumLivewire\Livewire\SearchScreen;

use function Pest\Laravel\get;

function bindTestForumActors(?string $actorId = null): void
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

function feedMarkup(string $html): string
{
    $start = strpos($html, 'data-forum-feed');
    $end = strpos($html, '<aside', $start === false ? 0 : $start);

    if ($start === false || $end === false) {
        return $html;
    }

    return substr($html, $start, $end - $start);
}

it('renders the public forum index with discovery sidebars, filters, pagination, and canonical seo', function (): void {
    bindTestForumActors(null);

    $pinnedChannel = ForumChannel::factory()->pinned()->create([
        'name' => 'Announcements',
        'slug' => 'announcements',
        'description' => 'Official forum updates',
        'order' => 1,
    ]);
    $laravelChannel = ForumChannel::factory()->create([
        'name' => 'Laravel',
        'slug' => 'laravel',
        'description' => 'Laravel framework questions',
        'order' => 2,
    ]);
    $disabledChannel = ForumChannel::factory()->disabled()->create([
        'name' => 'Secret Staff',
        'slug' => 'secret-staff',
    ]);

    $eloquentTag = ForumTag::factory()->create(['name' => 'Eloquent', 'slug' => 'eloquent']);
    $livewireTag = ForumTag::factory()->create(['name' => 'Livewire', 'slug' => 'livewire']);

    $solvedThread = ForumThread::factory()->pinned()->create([
        'channel_id' => $laravelChannel->id,
        'title' => 'How to configure dual DB testing',
        'slug' => 'how-to-configure-dual-db-testing',
        'views_count' => 120,
        'answers_count' => 1,
    ]);
    $solvedThread->post?->update([
        'author_id' => 'user-ada',
        'body' => 'Use separate **PostgreSQL** and ++MySQL++ configs.',
        'likes_count' => 12,
    ]);
    $answer = ForumAnswer::factory()->create([
        'thread_id' => $solvedThread->id,
        'author_id' => 'user-grace',
        'body' => 'Set phpunit.mysql.xml.dist alongside phpunit.xml.dist.',
    ]);
    $solvedThread->update(['best_answer_id' => $answer->id]);
    $solvedThread->tags()->sync([$eloquentTag->id, $livewireTag->id]);

    $unansweredThread = ForumThread::factory()->create([
        'channel_id' => $pinnedChannel->id,
        'title' => 'Unanswered migration tip',
        'slug' => 'unanswered-migration-tip',
        'views_count' => 45,
        'answers_count' => 0,
    ]);
    $unansweredThread->post?->update([
        'author_id' => 'user-grace',
        'body' => 'Looking for feedback on schema design.',
        'likes_count' => 3,
    ]);
    $unansweredThread->tags()->sync([$eloquentTag->id]);

    $disabledThread = ForumThread::factory()->disabled()->create([
        'channel_id' => $laravelChannel->id,
        'title' => 'Disabled Hidden Thread',
        'slug' => 'disabled-hidden-thread',
    ]);
    $disabledThread->post?->update(['author_id' => 'user-linus']);

    $hiddenChannelThread = ForumThread::factory()->create([
        'channel_id' => $disabledChannel->id,
        'title' => 'Thread In Disabled Channel',
        'slug' => 'thread-in-disabled-channel',
    ]);
    $hiddenChannelThread->post?->update(['author_id' => 'user-linus']);

    $pendingThread = ForumThread::factory()->create([
        'channel_id' => $laravelChannel->id,
        'title' => 'Pending Moderation Thread',
        'slug' => 'pending-moderation-thread',
    ]);
    $pendingThread->post?->update([
        'author_id' => 'user-linus',
        'status' => ForumPostStatus::PendingModeration,
        'approved_at' => null,
    ]);

    $response = get('/forum')->assertOk();
    $response->assertSee('How to configure dual DB testing')
        ->assertSee('Unanswered migration tip')
        ->assertSee('Announcements')
        ->assertSee('Laravel')
        ->assertSee('Eloquent')
        ->assertSee('Ada Lovelace')
        ->assertSee('@adalovelace')
        ->assertSee('/forum/threads/how-to-configure-dual-db-testing')
        ->assertDontSee('Disabled Hidden Thread')
        ->assertDontSee('Thread In Disabled Channel')
        ->assertDontSee('Pending Moderation Thread')
        ->assertDontSee('Secret Staff')
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/forum">', false)
        ->assertSee('application/ld+json', false);

    // Sorted/filtered query sets noindex, follow and clean canonical URL.
    $filtered = get('/forum?sort=popular&status=solved')->assertOk();
    $filteredFeed = feedMarkup((string) $filtered->getContent());

    expect($filteredFeed)->toContain('How to configure dual DB testing')
        ->and($filteredFeed)->not->toContain('Unanswered migration tip');

    $filtered->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/forum">', false);

    // Livewire reactivity updates state and resets filters cleanly.
    $livewire = Livewire::test(IndexScreen::class);
    $livewire->call('selectStatus', 'solved')
        ->assertSet('status', 'solved')
        ->assertViewHas('feed', static fn (array $feed): bool => count($feed['items']) === 1
            && $feed['items'][0]['slug'] === 'how-to-configure-dual-db-testing');
    $livewire->call('selectSort', 'popular')
        ->assertSet('sort', 'popular');
    $livewire->call('resetFilters')
        ->assertSet('sort', 'latest')
        ->assertSet('status', '')
        ->assertViewHas('feed', static fn (array $feed): bool => count($feed['items']) === 2);
});

it('paginates the index cleanly across page 2 with self-referencing canonical url', function (): void {
    bindTestForumActors(null);

    $channel = ForumChannel::factory()->create(['name' => 'General', 'slug' => 'general']);

    for ($i = 1; $i <= 23; $i++) {
        $thread = ForumThread::factory()->create([
            'channel_id' => $channel->id,
            'title' => sprintf('Paginated Thread %02d', $i),
            'slug' => sprintf('paginated-thread-%02d', $i),
            'created_at' => Carbon::now()->subMinutes(30 - $i),
        ]);
        $thread->post?->update(['author_id' => 'user-ada']);
    }

    $pageTwo = get('/forum?page=2')->assertOk();
    $pageTwoFeed = feedMarkup((string) $pageTwo->getContent());

    expect($pageTwoFeed)->toContain('Paginated Thread 03')
        ->and($pageTwoFeed)->not->toContain('Paginated Thread 23');

    $pageTwo->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/forum?page=2">', false);
});

it('renders enabled channels, handles retired 301 redirects, and fails closed on disabled or private targets', function (): void {
    bindTestForumActors(null);

    $channel = ForumChannel::factory()->create([
        'name' => 'Backend Architecture',
        'slug' => 'backend-architecture',
        'description' => 'Service boundaries and persistence.',
    ]);
    $disabledChannel = ForumChannel::factory()->disabled()->create([
        'name' => 'Retired Staff',
        'slug' => 'retired-staff',
    ]);

    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Channel->value,
        'entity_id' => $channel->id,
        'old_slug' => 'old-backend',
    ]);
    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Channel->value,
        'entity_id' => $disabledChannel->id,
        'old_slug' => 'old-staff-channel',
    ]);

    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Designing Channel Boundaries',
        'slug' => 'designing-channel-boundaries',
    ]);
    $thread->post?->update(['author_id' => 'user-ada']);

    get('/forum/channels/backend-architecture')
        ->assertOk()
        ->assertSee('Backend Architecture')
        ->assertSee('Designing Channel Boundaries')
        ->assertSee('BreadcrumbList')
        ->assertSee('<link rel="canonical" href="http://localhost/forum/channels/backend-architecture">', false);

    get('/forum/channels/old-backend')
        ->assertStatus(301)
        ->assertRedirect('http://localhost/forum/channels/backend-architecture');

    get('/forum/channels/retired-staff')->assertNotFound();
    get('/forum/channels/old-staff-channel')->assertNotFound();
    get('/forum/channels/does-not-exist')->assertNotFound();

    // Private forum blocks guest BEFORE redirect resolution so retired slugs never leak.
    config(['forum.guest_access.allow_reading' => false]);
    get('/forum/channels/old-backend')->assertStatus(401);

    // Authenticated viewer with allow_reading=false still receives fail-closed SEO without private channel name.
    bindTestForumActors('user-ada');
    get('/forum/channels/backend-architecture')
        ->assertOk()
        ->assertSee('<title>Channel · Laravel</title>', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);
});

it('renders tag screens, handles retired tag 301 redirects, and fails closed when reading is disabled', function (): void {
    bindTestForumActors(null);

    $channel = ForumChannel::factory()->create(['name' => 'PHP', 'slug' => 'php']);
    $tag = ForumTag::factory()->create(['name' => 'PHPStan', 'slug' => 'phpstan']);

    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Tag->value,
        'entity_id' => $tag->id,
        'old_slug' => 'static-analysis',
    ]);

    $taggedThread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Level 8 Generics Tip',
        'slug' => 'level-8-generics-tip',
    ]);
    $taggedThread->post?->update(['author_id' => 'user-grace']);
    $taggedThread->tags()->sync([$tag->id]);

    $otherThread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Unrelated CSS Question',
        'slug' => 'unrelated-css-question',
    ]);
    $otherThread->post?->update(['author_id' => 'user-ada']);

    get('/forum/tags/phpstan')
        ->assertOk()
        ->assertSee('PHPStan')
        ->assertSee('Level 8 Generics Tip')
        ->assertDontSee('Unrelated CSS Question')
        ->assertSee('BreadcrumbList')
        ->assertSee('<link rel="canonical" href="http://localhost/forum/tags/phpstan">', false);

    get('/forum/tags/static-analysis')
        ->assertStatus(301)
        ->assertRedirect('http://localhost/forum/tags/phpstan');

    get('/forum/tags/missing-tag')->assertNotFound();

    config(['forum.guest_access.allow_reading' => false]);
    get('/forum/tags/static-analysis')->assertStatus(401);
});

it('searches public content cleanly, handles blank queries, and emits noindex nofollow with zero json-ld', function (): void {
    bindTestForumActors(null);

    $channel = ForumChannel::factory()->create(['name' => 'Guides', 'slug' => 'guides']);
    $matching = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'QuantumIndexer Guide',
        'slug' => 'quantum-indexer-guide',
    ]);
    $matching->post?->update(['author_id' => 'user-ada']);

    $disabled = ForumThread::factory()->disabled()->create([
        'channel_id' => $channel->id,
        'title' => 'Disabled QuantumIndexer Secret',
        'slug' => 'disabled-quantum-indexer-secret',
    ]);
    $disabled->post?->update(['author_id' => 'user-linus']);

    get('/forum/search')
        ->assertOk()
        ->assertSee('Search the forum')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/forum/search">', false)
        ->assertDontSee('application/ld+json', false);

    get('/forum/search?q=QuantumIndexer')
        ->assertOk()
        ->assertSee('QuantumIndexer Guide')
        ->assertDontSee('Disabled QuantumIndexer Secret')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('application/ld+json', false);

    Livewire::test(SearchScreen::class)
        ->set('q', 'QuantumIndexer')
        ->call('submitSearch')
        ->assertSee('QuantumIndexer Guide')
        ->call('clearSearch')
        ->assertSet('q', '');
});

it('renders leaderboard period rankings and hides my reputation from guests while showing it to authenticated users', function (): void {
    bindTestForumActors(null);

    ForumReputationLedger::factory()->create([
        'user_id' => 'user-ada',
        'actor_id' => 'user-grace',
        'points' => 25,
        'action' => 'best_answer_marked',
        'created_at' => Carbon::now()->subDays(2),
    ]);
    ForumReputationLedger::factory()->create([
        'user_id' => 'user-grace',
        'actor_id' => null,
        'points' => 40,
        'action' => 'thread_created',
        'created_at' => Carbon::now()->subDays(15),
    ]);
    ForumReputationLedger::factory()->create([
        'user_id' => 'user-linus',
        'actor_id' => null,
        'points' => 100,
        'action' => 'thread_created',
        'created_at' => Carbon::now()->subDays(60),
    ]);

    // Guest view: sees all-time rankings, never sees My Reputation even when ?tab=reputation is requested.
    get('/forum/leaderboard?tab=reputation')
        ->assertOk()
        ->assertSee('Linus Torvalds')
        ->assertSee('Grace Hopper')
        ->assertSee('Ada Lovelace')
        ->assertDontSee('My Reputation')
        ->assertDontSee('data-forum-reputation-entry', false);

    // Week period narrows to recent 7-day entries.
    get('/forum/leaderboard?period=week')
        ->assertOk()
        ->assertSee('Ada Lovelace')
        ->assertDontSee('Linus Torvalds')
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    // Authenticated view: sees My Reputation tab and personal reputation ledger entries.
    bindTestForumActors('user-ada');
    Route::getRoutes()->refreshNameLookups();

    get('/forum/leaderboard?tab=reputation')
        ->assertOk()
        ->assertSee('My Reputation')
        ->assertSee('data-forum-reputation-entry', false)
        ->assertSee('+25')
        ->assertSee('Grace Hopper')
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    Livewire::test(LeaderboardScreen::class)
        ->call('selectPeriod', 'month')
        ->assertSet('period', 'month')
        ->call('selectTab', 'reputation')
        ->assertSet('tab', 'reputation')
        ->assertSee('data-forum-reputation-entry', false);
});
