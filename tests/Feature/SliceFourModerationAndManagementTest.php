<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Contracts\ForumAuthorContract;
use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Data\ForumAuthorData;
use Studeo\Forum\Enums\ForumAbility;
use Studeo\Forum\Enums\ForumFlagReason;
use Studeo\Forum\Enums\ForumPostStatus;
use Studeo\Forum\Models\ForumAnswer;
use Studeo\Forum\Models\ForumChannel;
use Studeo\Forum\Models\ForumComment;
use Studeo\Forum\Models\ForumFlag;
use Studeo\Forum\Models\ForumPost;
use Studeo\Forum\Models\ForumSlugRedirect;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Models\ForumThread;
use Studeo\Forum\Models\ForumUserSuspension;
use Studeo\ForumLivewire\Livewire\ChannelsManageScreen;
use Studeo\ForumLivewire\Livewire\ModerationScreen;
use Studeo\ForumLivewire\Livewire\TagsManageScreen;
use Studeo\ForumLivewire\Livewire\ThreadEditScreen;
use Studeo\ForumLivewire\Livewire\ThreadShowScreen;

use function Pest\Laravel\get;

function bindSliceFourActors(?string $actorId = null): void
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
        /** @var array<string, ForumAuthorData> */
        private array $authors;

        public function __construct()
        {
            $this->authors = [
                'user-ada' => new ForumAuthorData('user-ada', 'Ada Lovelace', 'adalovelace', null),
                'user-katherine' => new ForumAuthorData('user-katherine', 'Katherine Johnson', 'kjohnson', null),
                'user-donald' => new ForumAuthorData('user-donald', 'Donald Knuth', 'dknuth', null),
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

function bindSliceFourAuthorizer(Closure $callback): void
{
    app()->bind(ForumAuthorizer::class, static fn (): ForumAuthorizer => new class($callback) implements ForumAuthorizer
    {
        public function __construct(private readonly Closure $callback) {}

        public function allows(ForumAuthorizationContext $context): bool
        {
            return (bool) ($this->callback)($context);
        }
    });
}

it('requires authentication and at least one management ability per Slice 4 screen, emitting strict noindex', function (): void {
    bindSliceFourActors(null);

    foreach (['/forum/moderation', '/forum/manage/channels', '/forum/manage/tags'] as $path) {
        get($path)->assertStatus(401);
    }

    Route::get('/login', static fn (): string => 'login-page')->name('login');
    Route::getRoutes()->refreshNameLookups();

    foreach (['/forum/moderation', '/forum/manage/channels', '/forum/manage/tags'] as $path) {
        get($path)->assertRedirect(route('login'));
    }

    // Authenticated member with zero mod/manage abilities gets 403 and no mod/manage nav links.
    bindSliceFourActors('user-ada');
    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => in_array($ctx->ability, [
        ForumAbility::ThreadCreate,
        ForumAbility::PostReact,
    ], true));

    foreach (['/forum/moderation', '/forum/manage/channels', '/forum/manage/tags'] as $path) {
        get($path)->assertForbidden();
    }

    get('/forum')->assertOk()
        ->assertSee('/forum/threads/create', false)
        ->assertSee('/forum/bookmarks', false)
        ->assertDontSee('/forum/moderation', false)
        ->assertDontSee('/forum/manage/channels', false)
        ->assertDontSee('/forum/manage/tags', false);

    // Holding one qualifying ability opens the corresponding screen with noindex and exposes only that nav link.
    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability === ForumAbility::PostModerate);
    get('/forum/moderation')->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);
    get('/forum')->assertOk()
        ->assertSee('/forum/moderation', false)
        ->assertDontSee('/forum/manage/channels', false)
        ->assertDontSee('/forum/manage/tags', false);

    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability === ForumAbility::ChannelPin);
    get('/forum/manage/channels')->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);
    get('/forum')->assertOk()
        ->assertDontSee('/forum/moderation', false)
        ->assertSee('/forum/manage/channels', false)
        ->assertDontSee('/forum/manage/tags', false);

    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability === ForumAbility::TagDelete);
    get('/forum/manage/tags')->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('<link rel="canonical"', false)
        ->assertDontSee('application/ld+json', false);
    get('/forum')->assertOk()
        ->assertDontSee('/forum/moderation', false)
        ->assertDontSee('/forum/manage/channels', false)
        ->assertSee('/forum/manage/tags', false);
});

it('strictly scopes moderation queue types by granted abilities and protects UserSuspend-only actors from queue leaks', function (): void {
    $channel = ForumChannel::factory()->create(['name' => 'Moderation', 'slug' => 'moderation-chan']);
    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Queued Moderation Target Thread',
        'slug' => 'queued-moderation-target-thread',
        'answers_count' => 1,
    ]);
    /** @var ForumPost $post */
    $post = $thread->post;
    $post->update([
        'author_id' => 'user-donald',
        'body' => 'POST_QUEUE_BODY_SECRET',
        'status' => ForumPostStatus::PendingModeration,
        'approved_at' => null,
    ]);
    $answer = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-donald',
        'body' => 'ANSWER_QUEUE_BODY_SECRET',
        'status' => ForumPostStatus::Flagged,
    ]);
    ForumFlag::factory()->create([
        'user_id' => 'user-ada',
        'flaggable_type' => 'answer',
        'flaggable_id' => $answer->id,
        'reason' => ForumFlagReason::Spam,
        'notes' => 'Suspicious promotional link',
    ]);
    $comment = ForumComment::factory()->create([
        'post_id' => $post->id,
        'answer_id' => null,
        'author_id' => 'user-donald',
        'body' => 'COMMENT_QUEUE_BODY_SECRET',
        'status' => ForumPostStatus::PendingModeration,
        'approved_at' => null,
    ]);
    ForumUserSuspension::factory()->create([
        'user_id' => 'user-donald',
        'reason' => 'Repeated spam links',
        'suspended_until' => Carbon::now()->addDays(5),
    ]);

    bindSliceFourActors('user-katherine');

    // UserSuspend ONLY -> zero queue items leaked (not post, not answer, not comment!), suspensions table IS shown with striping.
    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability === ForumAbility::UserSuspend);
    get('/forum/moderation')
        ->assertOk()
        ->assertDontSee('POST_QUEUE_BODY_SECRET')
        ->assertDontSee('ANSWER_QUEUE_BODY_SECRET')
        ->assertDontSee('COMMENT_QUEUE_BODY_SECRET')
        ->assertSee('Repeated spam links')
        ->assertSee('data-forum-suspensions-table', false)
        ->assertSee('odd:bg-(--forum-surface)', false)
        ->assertSee('even:bg-(--forum-surface-subtle)/60', false);

    get('/forum/moderation?type=post')
        ->assertOk()
        ->assertDontSee('POST_QUEUE_BODY_SECRET');

    Livewire::test(ModerationScreen::class)
        ->call('moderateItem', 'post', $post->id, ForumPostStatus::Active->value)
        ->assertForbidden();

    // PostModerate ONLY -> sees ONLY POST_QUEUE_BODY_SECRET, no answer/comment, no suspensions.
    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability === ForumAbility::PostModerate);
    get('/forum/moderation')
        ->assertOk()
        ->assertSee('POST_QUEUE_BODY_SECRET')
        ->assertDontSee('ANSWER_QUEUE_BODY_SECRET')
        ->assertDontSee('COMMENT_QUEUE_BODY_SECRET')
        ->assertDontSee('Repeated spam links')
        ->assertDontSee('data-forum-suspensions-table', false);

    get('/forum/moderation?type=answer')
        ->assertOk()
        ->assertDontSee('POST_QUEUE_BODY_SECRET')
        ->assertDontSee('ANSWER_QUEUE_BODY_SECRET');

    Livewire::test(ModerationScreen::class)
        ->call('moderateItem', 'answer', $answer->id, ForumPostStatus::Active->value)
        ->assertForbidden();
    Livewire::test(ModerationScreen::class)
        ->call('unsuspendUser', 'user-donald')
        ->assertForbidden();

    // AnswerModerate ONLY -> sees ONLY ANSWER_QUEUE_BODY_SECRET + flag breakdown.
    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability === ForumAbility::AnswerModerate);
    get('/forum/moderation')
        ->assertOk()
        ->assertSee('ANSWER_QUEUE_BODY_SECRET')
        ->assertSee('Suspicious promotional link')
        ->assertDontSee('POST_QUEUE_BODY_SECRET')
        ->assertDontSee('COMMENT_QUEUE_BODY_SECRET');

    // CommentModerate ONLY -> sees ONLY COMMENT_QUEUE_BODY_SECRET.
    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability === ForumAbility::CommentModerate);
    get('/forum/moderation')
        ->assertOk()
        ->assertSee('COMMENT_QUEUE_BODY_SECRET')
        ->assertDontSee('POST_QUEUE_BODY_SECRET')
        ->assertDontSee('ANSWER_QUEUE_BODY_SECRET');

    // Full moderator -> transitions queue items across Active / Spam / PendingModeration / Flagged and manages suspensions.
    bindSliceFourAuthorizer(static fn (): bool => true);
    get('/forum/moderation')
        ->assertOk()
        ->assertSee('data-forum-moderation-table', false)
        ->assertSee('odd:bg-(--forum-surface)', false)
        ->assertSee('even:bg-(--forum-surface-subtle)/60', false);

    Livewire::test(ModerationScreen::class)
        ->call('moderateItem', 'answer', $answer->id, ForumPostStatus::Active->value)
        ->assertSet('actionError', null)
        ->call('moderateItem', 'comment', $comment->id, ForumPostStatus::Spam->value)
        ->assertSet('actionError', null)
        ->call('moderateItem', 'post', $post->id, ForumPostStatus::Flagged->value)
        ->assertSet('actionError', null)
        ->call('moderateItem', 'post', $post->id, ForumPostStatus::PendingModeration->value)
        ->assertSet('actionError', null);

    expect($answer->fresh()?->status)->toBe(ForumPostStatus::Active)
        ->and(ForumFlag::query()->where('flaggable_type', 'answer')->where('flaggable_id', $answer->id)->whereNull('resolved_at')->count())->toBe(0)
        ->and($comment->fresh()?->status)->toBe(ForumPostStatus::Spam)
        ->and($post->fresh()?->status)->toBe(ForumPostStatus::PendingModeration);

    // Suspension validation and CRUD.
    $mod = Livewire::test(ModerationScreen::class)
        ->call('selectTab', 'suspensions')
        ->call('suspendUser')
        ->assertHasErrors(['suspendUserId', 'suspendReason'])
        ->set('suspendUserId', 'user-ada')
        ->set('suspendReason', 'Cooling-off period')
        ->set('suspendedUntil', 'not-a-date')
        ->call('suspendUser')
        ->assertHasErrors(['suspendedUntil'])
        ->set('suspendedUntil', '2030-06-01')
        ->call('suspendUser')
        ->assertSet('actionError', null)
        ->assertSee('Cooling-off period')
        ->call('unsuspendUser', 'user-ada')
        ->assertSet('actionError', null);

    expect(ForumUserSuspension::query()->where('user_id', 'user-ada')->active()->count())->toBe(0);
});

it('manages enabled and disabled channels on channels.manage with ChannelRules validation, slug redirects, and ability gating', function (): void {
    bindSliceFourActors('user-katherine');
    bindSliceFourAuthorizer(static fn (): bool => true);

    $active = ForumChannel::factory()->create(['name' => 'Active Channel', 'slug' => 'active-channel', 'order' => 1]);
    $disabled = ForumChannel::factory()->disabled()->create(['name' => 'Dormant Channel', 'slug' => 'dormant-channel', 'order' => 2]);

    get('/forum/manage/channels')
        ->assertOk()
        ->assertSee('Active Channel')
        ->assertSee('Dormant Channel')
        ->assertSee('data-forum-channels-table', false)
        ->assertSee('odd:bg-(--forum-surface)', false)
        ->assertSee('even:bg-(--forum-surface-subtle)/60', false);

    Livewire::test(ChannelsManageScreen::class)
        ->call('saveChannel')
        ->assertHasErrors(['name'])
        ->set('name', 'Invalid Slug Channel')
        ->set('slug', 'Bad Slug!')
        ->set('order', '-1')
        ->call('saveChannel')
        ->assertHasErrors(['slug', 'order'])
        ->set('slug', 'active-channel')
        ->set('order', '0')
        ->call('saveChannel')
        ->assertHasErrors(['slug'])
        ->set('name', 'Architecture')
        ->set('slug', 'architecture')
        ->set('description', 'System design patterns.')
        ->set('order', '3')
        ->call('saveChannel')
        ->assertHasNoErrors();

    $created = ForumChannel::query()->where('slug', 'architecture')->firstOrFail();
    expect($created->name)->toBe('Architecture')
        ->and($created->order)->toBe(3);

    Livewire::test(ChannelsManageScreen::class)
        ->call('startEdit', $created->id)
        ->set('name', 'System Architecture')
        ->set('slug', 'system-architecture')
        ->call('saveChannel')
        ->assertHasNoErrors()
        ->call('togglePin', $created->id)
        ->call('toggleEnabled', $created->id);

    expect($created->fresh()?->slug)->toBe('system-architecture')
        ->and($created->fresh()?->is_pinned)->toBeTrue()
        ->and($created->fresh()?->is_enabled)->toBeFalse()
        ->and(ForumSlugRedirect::query()->where('entity_type', 'channel')->where('old_slug', 'architecture')->exists())->toBeTrue();

    Livewire::test(ChannelsManageScreen::class)->call('deleteChannel', $created->id);
    expect(ForumChannel::query()->find($created->id))->toBeNull();

    // Selective ChannelPin-only actor can toggle pin, cannot save/enable/delete.
    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability === ForumAbility::ChannelPin);
    Livewire::test(ChannelsManageScreen::class)->call('togglePin', $disabled->id);
    expect($disabled->fresh()?->is_pinned)->toBeTrue();
    Livewire::test(ChannelsManageScreen::class)->call('toggleEnabled', $active->id)->assertForbidden();
    Livewire::test(ChannelsManageScreen::class)->set('name', 'Blocked')->call('saveChannel')->assertForbidden();
    Livewire::test(ChannelsManageScreen::class)->call('deleteChannel', $disabled->id)->assertForbidden();
});

it('manages tags with thread counts and pagination on tags.manage with TagRules validation and ability gating', function (): void {
    bindSliceFourActors('user-katherine');
    bindSliceFourAuthorizer(static fn (): bool => true);

    $channel = ForumChannel::factory()->create(['name' => 'General', 'slug' => 'general']);
    $eloquent = ForumTag::factory()->create(['name' => 'Eloquent', 'slug' => 'eloquent']);
    $thread = ForumThread::factory()->create(['channel_id' => $channel->id, 'title' => 'Tagged Question', 'slug' => 'tagged-question']);
    $thread->tags()->sync([$eloquent->id]);

    for ($i = 1; $i <= 22; $i++) {
        ForumTag::factory()->create(['name' => sprintf('Topic %02d', $i), 'slug' => sprintf('topic-%02d', $i)]);
    }

    get('/forum/manage/tags')
        ->assertOk()
        ->assertSee('Eloquent')
        ->assertSee('data-forum-tags-table', false)
        ->assertSee('odd:bg-(--forum-surface)', false)
        ->assertSee('even:bg-(--forum-surface-subtle)/60', false)
        ->assertSee('data-forum-pagination', false);

    Livewire::test(TagsManageScreen::class)
        ->call('saveTag')
        ->assertHasErrors(['name'])
        ->set('name', 'Invalid Tag')
        ->set('slug', 'Bad_Slug')
        ->call('saveTag')
        ->assertHasErrors(['slug'])
        ->set('slug', 'eloquent')
        ->call('saveTag')
        ->assertHasErrors(['slug'])
        ->set('name', 'Octane')
        ->set('slug', 'octane')
        ->call('saveTag')
        ->assertHasNoErrors();

    $octane = ForumTag::query()->where('slug', 'octane')->firstOrFail();
    Livewire::test(TagsManageScreen::class)
        ->call('startEdit', $octane->id)
        ->set('name', 'Laravel Octane')
        ->set('slug', 'laravel-octane')
        ->call('saveTag')
        ->assertHasNoErrors();
    expect($octane->fresh()?->slug)->toBe('laravel-octane');

    Livewire::test(TagsManageScreen::class)->call('deleteTag', $octane->id);
    expect(ForumTag::query()->find($octane->id))->toBeNull();

    // Selective TagDelete-only actor can delete, cannot create/update.
    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability === ForumAbility::TagDelete);
    Livewire::test(TagsManageScreen::class)->set('name', 'Denied Tag')->call('saveTag')->assertForbidden();
    Livewire::test(TagsManageScreen::class)->call('deleteTag', $eloquent->id);
    expect(ForumTag::query()->find($eloquent->id))->toBeNull();
});

it('exposes and enforces inline Pin, Lock, and Enable controls on thread.show and thread.edit per ForumAbility', function (): void {
    $channel = ForumChannel::factory()->create(['name' => 'Security', 'slug' => 'security']);
    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Inline Controls Thread',
        'slug' => 'inline-controls-thread',
        'is_pinned' => false,
        'is_locked' => false,
        'is_enabled' => true,
    ]);
    $thread->post?->update(['author_id' => 'user-ada']);

    // Guests and unprivileged members see zero Pin/Lock/Enable buttons.
    bindSliceFourActors(null);
    get('/forum/threads/inline-controls-thread')->assertOk()
        ->assertDontSee('data-forum-toggle-pin', false)
        ->assertDontSee('data-forum-toggle-lock', false)
        ->assertDontSee('data-forum-toggle-enable', false);

    bindSliceFourActors('user-ada');
    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => in_array($ctx->ability, [
        ForumAbility::ThreadUpdate,
        ForumAbility::AnswerCreate,
    ], true));
    get('/forum/threads/inline-controls-thread')->assertOk()
        ->assertDontSee('data-forum-toggle-pin', false)
        ->assertDontSee('data-forum-toggle-lock', false)
        ->assertDontSee('data-forum-toggle-enable', false);

    Livewire::test(ThreadShowScreen::class, ['thread' => 'inline-controls-thread'])
        ->call('toggleThreadState', 'pin')
        ->assertForbidden();

    // Moderator with ThreadPin, ThreadLock, ThreadEnable, ThreadUpdate can pin, lock (unlock remains visible!), and disable -> redirect to thread.edit.
    bindSliceFourActors('user-katherine');
    bindSliceFourAuthorizer(static fn (): bool => true);

    get('/forum/threads/inline-controls-thread')->assertOk()
        ->assertSee('data-forum-toggle-pin', false)
        ->assertSee('data-forum-toggle-lock', false)
        ->assertSee('data-forum-toggle-enable', false);

    Livewire::test(ThreadShowScreen::class, ['thread' => 'inline-controls-thread'])
        ->call('toggleThreadState', 'pin')
        ->assertSee('Pinned')
        ->call('toggleThreadState', 'lock')
        ->assertSee('This discussion is locked.')
        ->assertDontSee('data-forum-answer-composer', false)
        ->assertSee('data-forum-toggle-lock', false)
        ->call('toggleThreadState', 'lock');

    expect($thread->fresh()?->is_pinned)->toBeTrue()
        ->and($thread->fresh()?->is_locked)->toBeFalse();

    // Disabling on thread.show redirects to thread.edit when ThreadUpdate is held; re-enabling on thread.edit keeps thread editable.
    Livewire::test(ThreadShowScreen::class, ['thread' => 'inline-controls-thread'])
        ->call('toggleThreadState', 'enable')
        ->assertRedirect('/forum/threads/inline-controls-thread/edit');
    expect($thread->fresh()?->is_enabled)->toBeFalse();

    Livewire::test(ThreadEditScreen::class, ['thread' => 'inline-controls-thread'])
        ->call('toggleThreadState', 'enable');
    expect($thread->fresh()?->is_enabled)->toBeTrue();

    // Without ThreadUpdate, disabling on thread.show redirects to index.
    bindSliceFourAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability === ForumAbility::ThreadEnable);
    Livewire::test(ThreadShowScreen::class, ['thread' => 'inline-controls-thread'])
        ->call('toggleThreadState', 'enable')
        ->assertRedirect('/forum');
    expect($thread->fresh()?->is_enabled)->toBeFalse();
});
