<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Studeo\Forum\Contracts\ForumActorResolver;
use Studeo\Forum\Contracts\ForumAuthorContract;
use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Data\ForumAuthorData;
use Studeo\Forum\Enums\ForumAbility;
use Studeo\Forum\Enums\ForumFlagReason;
use Studeo\Forum\Enums\ForumPostStatus;
use Studeo\Forum\Enums\ForumReactionType;
use Studeo\Forum\Models\ForumAnswer;
use Studeo\Forum\Models\ForumChannel;
use Studeo\Forum\Models\ForumComment;
use Studeo\Forum\Models\ForumFlag;
use Studeo\Forum\Models\ForumImage;
use Studeo\Forum\Models\ForumPost;
use Studeo\Forum\Models\ForumReaction;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Models\ForumThread;
use Studeo\ForumLivewire\Livewire\AnswerComposer;
use Studeo\ForumLivewire\Livewire\BookmarksScreen;
use Studeo\ForumLivewire\Livewire\CommentSection;
use Studeo\ForumLivewire\Livewire\FlagModal;
use Studeo\ForumLivewire\Livewire\ThreadCreateScreen;
use Studeo\ForumLivewire\Livewire\ThreadEditScreen;
use Studeo\ForumLivewire\Livewire\ThreadShowScreen;

use function Pest\Laravel\get;

function bindSliceThreeActors(?string $actorId = null): void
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

function bindSliceThreeAuthorizer(Closure $callback): void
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

function makeSliceThreePngBytes(int $width = 160, int $height = 120): string
{
    $image = new Imagick;
    $image->newImage($width, $height, new ImagickPixel('#7c3aed'));
    $image->setImageFormat('png');

    return $image->getImageBlob();
}

it('requires authentication for thread.create, thread.edit, and bookmarks, and hides write controls from guests', function (): void {
    bindSliceThreeActors(null);

    $channel = ForumChannel::factory()->create(['name' => 'General', 'slug' => 'general']);
    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Guest Readonly Thread',
        'slug' => 'guest-readonly-thread',
    ]);
    $thread->post?->update(['author_id' => 'user-ada']);

    get('/forum/threads/create')->assertStatus(401);
    get('/forum/threads/guest-readonly-thread/edit')->assertStatus(401);
    get('/forum/bookmarks')->assertStatus(401);

    Route::get('/login', static fn (): string => 'login-page')->name('login');
    Route::getRoutes()->refreshNameLookups();

    get('/forum/threads/create')->assertRedirect(route('login'));
    get('/forum/threads/guest-readonly-thread/edit')->assertRedirect(route('login'));
    get('/forum/bookmarks')->assertRedirect(route('login'));

    get('/forum')->assertOk()
        ->assertDontSee('/forum/threads/create', false)
        ->assertDontSee('/forum/bookmarks', false)
        ->assertDontSee('/forum/moderation', false);

    get('/forum/threads/guest-readonly-thread')->assertOk()
        ->assertDontSee('data-forum-vote-like', false)
        ->assertDontSee('data-forum-answer-composer', false);

    bindSliceThreeActors('user-ada');
    bindSliceThreeAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => in_array($ctx->ability, [
        ForumAbility::ThreadCreate,
        ForumAbility::PostReact,
    ], true));

    get('/forum')->assertOk()
        ->assertSee('Ask Question')
        ->assertSee('/forum/threads/create', false)
        ->assertSee('Bookmarks')
        ->assertSee('/forum/bookmarks', false)
        ->assertDontSee('/forum/moderation', false)
        ->assertDontSee('/forum/manage/channels', false)
        ->assertDontSee('/forum/manage/tags', false);

    bindSliceThreeAuthorizer(static fn (): bool => true);
    get('/forum')->assertOk()
        ->assertSee('/forum/moderation', false)
        ->assertSee('/forum/manage/channels', false)
        ->assertSee('/forum/manage/tags', false);
});

it('creates a thread with Markdown preview, underlined syntax, striped preview tables, and studeo/images upload', function (): void {
    Storage::fake('public');
    bindSliceThreeActors('user-ada');

    $channel = ForumChannel::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    ForumChannel::factory()->disabled()->create(['name' => 'Hidden', 'slug' => 'hidden']);
    $eloquent = ForumTag::factory()->create(['name' => 'Eloquent', 'slug' => 'eloquent']);

    get('/forum/threads/create')
        ->assertOk()
        ->assertSee('Ask Question')
        ->assertSee('Laravel')
        ->assertDontSee('Hidden')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    $upload = UploadedFile::fake()->createWithContent('diagram.png', makeSliceThreePngBytes());
    $badUpload = UploadedFile::fake()->createWithContent('bad.txt', 'not an image');

    $livewire = Livewire::test(ThreadCreateScreen::class);
    $livewire->call('save')->assertHasErrors(['channelId', 'title', 'body']);

    $livewire->set('imageUpload', $badUpload)
        ->assertSet('uploadError', fn (?string $err): bool => is_string($err) && $err !== '');

    $livewire->set('imageUpload', $upload)
        ->assertSet('uploadError', null);

    $uploadedImage = ForumImage::query()->latest('id')->first();
    expect($uploadedImage)->not->toBeNull()
        ->and($uploadedImage?->user_id)->toBe('user-ada')
        ->and($livewire->get('body'))->toContain((string) $uploadedImage?->directory);

    $body = $livewire->get('body')."\n\nPreview with ++underlined++ words.\n\n| Col | Val |\n| --- | --- |\n| A | 1 |\n<script>bad()</script>";

    $livewire->set('channelId', $channel->id)
        ->set('title', 'How to upload diagrams safely')
        ->set('body', $body)
        ->set('selectedTags', [$eloquent->name])
        ->set('tagsInput', 'Livewire')
        ->call('switchTab', 'preview')
        ->assertSee('<u>underlined</u>', false)
        ->assertSee('<table>', false)
        ->assertDontSee('<script>bad()', false)
        ->call('save');

    $created = ForumThread::query()->where('title', 'How to upload diagrams safely')->firstOrFail();
    $livewire->assertRedirect("/forum/threads/{$created->slug}");

    $attachedImage = $uploadedImage?->fresh();
    expect($attachedImage?->imageable_type)->toBe('post')
        ->and($attachedImage?->imageable_id)->toBe($created->post?->id)
        ->and($created->tags()->pluck('name')->all())->toContain('Eloquent')
        ->and($created->tags()->pluck('name')->all())->toContain('Livewire');
});

it('redirects cleanly to index instead of 404 when a created thread enters pending moderation', function (): void {
    bindSliceThreeActors('user-ada');
    $channel = ForumChannel::factory()->create(['name' => 'General', 'slug' => 'general']);

    Livewire::test(ThreadCreateScreen::class)
        ->set('channelId', $channel->id)
        ->set('title', 'Thread containing casino spam keyword')
        ->set('body', 'Check out casino links.')
        ->call('save')
        ->assertRedirect('/forum');

    $created = ForumThread::query()->where('title', 'Thread containing casino spam keyword')->firstOrFail();
    expect($created->post?->status)->toBe(ForumPostStatus::PendingModeration);
});

it('loads public, pending, and disabled threads on thread.edit without publiclyVisible, enforces ThreadUpdate, updates, and deletes', function (): void {
    bindSliceThreeActors('user-ada');
    $laravel = ForumChannel::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    $testing = ForumChannel::factory()->create(['name' => 'Testing', 'slug' => 'testing']);
    $eloquent = ForumTag::factory()->create(['name' => 'Eloquent', 'slug' => 'eloquent']);
    $livewireTag = ForumTag::factory()->create(['name' => 'Livewire', 'slug' => 'livewire']);

    $pendingThread = ForumThread::factory()->create([
        'channel_id' => $laravel->id,
        'title' => 'Pending Editable Thread',
        'slug' => 'pending-editable-thread',
    ]);
    $pendingThread->post?->update([
        'author_id' => 'user-ada',
        'body' => 'Original pending question body.',
        'status' => ForumPostStatus::PendingModeration,
        'approved_at' => null,
    ]);
    $pendingThread->tags()->sync([$eloquent->id]);

    $disabledThread = ForumThread::factory()->disabled()->create([
        'channel_id' => $laravel->id,
        'title' => 'Disabled Editable Thread',
        'slug' => 'disabled-editable-thread',
    ]);
    $disabledThread->post?->update(['author_id' => 'user-ada', 'body' => 'Original disabled body.']);

    // Missing thread -> 404.
    get('/forum/threads/missing-edit-slug/edit')->assertNotFound();

    // Non-public pending & disabled threads ARE editable when ThreadUpdate is granted.
    get('/forum/threads/pending-editable-thread/edit')
        ->assertOk()
        ->assertSee('Pending Editable Thread')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    get('/forum/threads/disabled-editable-thread/edit')
        ->assertOk()
        ->assertSee('Disabled Editable Thread');

    // Denied ThreadUpdate -> 403.
    bindSliceThreeAuthorizer(static fn (ForumAuthorizationContext $ctx): bool => $ctx->ability !== ForumAbility::ThreadUpdate);
    get('/forum/threads/pending-editable-thread/edit')->assertForbidden();

    // Grant all again and update a public thread.
    bindSliceThreeAuthorizer(static fn (): bool => true);
    $publicThread = ForumThread::factory()->create([
        'channel_id' => $laravel->id,
        'title' => 'Public Editable Thread',
        'slug' => 'public-editable-thread',
    ]);
    $publicThread->post?->update(['author_id' => 'user-ada', 'body' => 'Before edit body.']);
    $publicThread->tags()->sync([$eloquent->id]);

    Livewire::test(ThreadEditScreen::class, ['thread' => 'public-editable-thread'])
        ->assertSet('title', 'Public Editable Thread')
        ->assertSet('body', 'Before edit body.')
        ->set('channelId', $testing->id)
        ->set('title', 'Updated Public Thread Title')
        ->set('body', 'Updated question body with ++underline++.')
        ->set('selectedTags', [$livewireTag->name])
        ->call('save')
        ->assertRedirect('/forum/threads/public-editable-thread');

    $fresh = $publicThread->fresh();
    expect($fresh?->channel_id)->toBe($testing->id)
        ->and($fresh?->title)->toBe('Updated Public Thread Title')
        ->and($fresh?->post?->body)->toBe('Updated question body with ++underline++.')
        ->and($fresh?->tags()->pluck('name')->all())->toBe(['Livewire']);

    // Locked thread prevents save cleanly with visible notice, while deletion works when ThreadDelete is granted.
    $publicThread->update(['is_locked' => true]);
    Livewire::test(ThreadEditScreen::class, ['thread' => 'public-editable-thread'])
        ->set('body', 'Blocked edit on locked thread')
        ->call('save')
        ->assertSet('formError', fn (?string $err): bool => is_string($err) && $err !== '')
        ->call('deleteThread')
        ->assertRedirect('/forum');

    expect(ForumThread::query()->find($publicThread->id))->toBeNull();
});

it('renders paginated bookmarks across post, answer, and comment targets with deep links and unbookmarking', function (): void {
    bindSliceThreeActors('user-ada');

    $channel = ForumChannel::factory()->create(['name' => 'PHP', 'slug' => 'php']);
    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Bookmarked Q&A Thread',
        'slug' => 'bookmarked-qa-thread',
    ]);
    /** @var ForumPost $post */
    $post = $thread->post;
    $post->update(['author_id' => 'user-grace', 'body' => 'Saved question body', 'bookmarks_count' => 1]);

    $answer = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-linus',
        'body' => 'Saved answer body',
        'bookmarks_count' => 1,
    ]);
    $comment = ForumComment::factory()->create([
        'post_id' => $post->id,
        'answer_id' => $answer->id,
        'author_id' => 'user-grace',
        'body' => 'Saved comment body',
        'bookmarks_count' => 1,
    ]);

    ForumReaction::factory()->create([
        'user_id' => 'user-ada',
        'reactable_type' => 'post',
        'reactable_id' => $post->id,
        'scope' => 'bookmark',
        'type' => ForumReactionType::Bookmark,
    ]);
    ForumReaction::factory()->create([
        'user_id' => 'user-ada',
        'reactable_type' => 'answer',
        'reactable_id' => $answer->id,
        'scope' => 'bookmark',
        'type' => ForumReactionType::Bookmark,
    ]);
    ForumReaction::factory()->create([
        'user_id' => 'user-ada',
        'reactable_type' => 'comment',
        'reactable_id' => $comment->id,
        'scope' => 'bookmark',
        'type' => ForumReactionType::Bookmark,
    ]);

    get('/forum/bookmarks')
        ->assertOk()
        ->assertSee('Bookmarked Q&A Thread')
        ->assertSee("/forum/threads/bookmarked-qa-thread#answer-{$answer->id}", false)
        ->assertSee("/forum/threads/bookmarked-qa-thread#comment-{$comment->id}", false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    Livewire::test(BookmarksScreen::class)
        ->call('removeBookmark', 'answer', $answer->id)
        ->assertDontSee('Saved answer body')
        ->assertSee('Saved question body');

    expect($answer->fresh()?->bookmarks_count)->toBe(0);
});

it('handles interactive votes, bookmarks, best answer accept/unmark, answer/comment CRUD, and flagging on thread.show', function (): void {
    Storage::fake('public');
    bindSliceThreeActors('user-ada');

    $channel = ForumChannel::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    $thread = ForumThread::factory()->create([
        'channel_id' => $channel->id,
        'title' => 'Interactive Thread',
        'slug' => 'interactive-thread',
        'answers_count' => 1,
    ]);
    /** @var ForumPost $post */
    $post = $thread->post;
    $post->update(['author_id' => 'user-ada', 'body' => 'Original question text']);

    $gracesAnswer = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-grace',
        'body' => 'Grace helpful answer',
    ]);

    // Ada can self-bookmark her question, upvote/downvote Grace's answer, and accept/unmark Grace's answer as best.
    $adaShow = Livewire::test(ThreadShowScreen::class, ['thread' => 'interactive-thread']);
    $adaShow->call('toggleReaction', 'post', $post->id, 'bookmark');
    expect($post->fresh()?->bookmarks_count)->toBe(1);

    $adaShow->call('toggleReaction', 'post', $post->id, 'like')
        ->assertSet('actionError', fn (?string $err): bool => is_string($err) && $err !== '');

    $adaShow->call('toggleReaction', 'answer', $gracesAnswer->id, 'like');
    expect($gracesAnswer->fresh()?->likes_count)->toBe(1);

    $adaShow->call('markBestAnswer', $gracesAnswer->id);
    expect($thread->fresh()?->best_answer_id)->toBe($gracesAnswer->id);

    $adaShow->call('unmarkBestAnswer');
    expect($thread->fresh()?->best_answer_id)->toBeNull();

    // Non-author Grace cannot mark best answer.
    bindSliceThreeActors('user-grace');
    Livewire::test(ThreadShowScreen::class, ['thread' => 'interactive-thread'])
        ->call('markBestAnswer', $gracesAnswer->id)
        ->assertSet('actionError', fn (?string $err): bool => is_string($err) && $err !== '');
    expect($thread->fresh()?->best_answer_id)->toBeNull();

    // Grace creates an answer via AnswerComposer with uploaded image, edits it inline, and deletes it.
    $answerImg = UploadedFile::fake()->createWithContent('ans.png', makeSliceThreePngBytes());
    $composer = Livewire::test(AnswerComposer::class, ['threadId' => $thread->id])
        ->set('imageUpload', $answerImg)
        ->set('body', 'New answer body with ++underline++.')
        ->call('save')
        ->assertDispatched('forum-thread-mutated');

    $createdAnswer = ForumAnswer::query()->where('thread_id', $thread->id)->latest('id')->firstOrFail();
    expect($createdAnswer->author_id)->toBe('user-grace');

    Livewire::test(AnswerComposer::class, ['threadId' => $thread->id, 'answerId' => $createdAnswer->id, 'initialBody' => $createdAnswer->body])
        ->set('body', 'Edited answer body')
        ->call('save')
        ->assertDispatched('forum-thread-mutated')
        ->assertDispatched('forum-answer-edit-closed');
    expect($createdAnswer->fresh()?->body)->toBe('Edited answer body');

    Livewire::test(ThreadShowScreen::class, ['thread' => 'interactive-thread'])
        ->call('deleteAnswer', $createdAnswer->id);
    expect(ForumAnswer::query()->find($createdAnswer->id))->toBeNull();

    // CommentSection CRUD and reaction on Question.
    $commentSection = Livewire::test(CommentSection::class, [
        'targetType' => 'post',
        'targetId' => $post->id,
        'comments' => [],
        'canCreate' => true,
        'isLocked' => false,
    ]);
    $commentSection->set('newBody', 'Short inline ++comment++')
        ->call('createComment')
        ->assertDispatched('forum-thread-mutated');

    $comment = ForumComment::query()->where('post_id', $post->id)->firstOrFail();
    $commentSection->call('startEdit', $comment->id, $comment->body)
        ->set('editBody', 'Updated short comment')
        ->call('saveEdit')
        ->assertDispatched('forum-thread-mutated');
    expect($comment->fresh()?->body)->toBe('Updated short comment');

    bindSliceThreeActors('user-linus');
    Livewire::test(CommentSection::class, [
        'targetType' => 'post',
        'targetId' => $post->id,
        'comments' => [],
        'canCreate' => true,
        'isLocked' => false,
    ])->call('toggleReaction', $comment->id, 'like')
        ->assertDispatched('forum-thread-mutated');
    expect($comment->fresh()?->likes_count)->toBe(1);

    bindSliceThreeActors('user-grace');
    Livewire::test(CommentSection::class, [
        'targetType' => 'post',
        'targetId' => $post->id,
        'comments' => [],
        'canCreate' => true,
        'isLocked' => false,
    ])->call('deleteComment', $comment->id)
        ->assertDispatched('forum-thread-mutated');
    expect(ForumComment::query()->find($comment->id))->toBeNull();

    // FlagModal creates a flag and rejects duplicate unresolved flags.
    Livewire::test(FlagModal::class)
        ->call('openFlag', 'answer', $gracesAnswer->id)
        ->assertSet('open', true)
        ->set('reason', ForumFlagReason::OffTopic->value)
        ->set('notes', 'Needs detail')
        ->call('submitFlag')
        ->assertSet('open', false)
        ->assertDispatched('forum-thread-mutated');

    expect(ForumFlag::query()->where('flaggable_type', 'answer')->where('flaggable_id', $gracesAnswer->id)->count())->toBe(1);

    Livewire::test(FlagModal::class)
        ->call('openFlag', 'answer', $gracesAnswer->id)
        ->set('reason', ForumFlagReason::Spam->value)
        ->call('submitFlag')
        ->assertSet('open', true)
        ->assertSet('formError', fn (?string $err): bool => is_string($err) && $err !== '');
});
