<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Studeo\Forum\Contracts\ForumAuthorContract;
use Studeo\Forum\Data\ForumAuthorData;
use Studeo\Forum\Data\ForumThreadDetailData;
use Studeo\Forum\Enums\ForumPostStatus;
use Studeo\Forum\Enums\ForumReactionType;
use Studeo\Forum\Models\ForumAnswer;
use Studeo\Forum\Models\ForumChannel;
use Studeo\Forum\Models\ForumComment;
use Studeo\Forum\Models\ForumPost;
use Studeo\Forum\Models\ForumReaction;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Models\ForumThread;
use Studeo\Forum\Queries\GetThreadBySlugQuery;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumSharePresenter;
use Studeo\ForumLivewire\Support\ForumThreadPresenter;
use Studeo\ForumLivewire\Tests\TestCase;
use Studeo\Seo\Data\AuthorData;
use Studeo\Seo\Data\ShareCardData;

uses(TestCase::class);

it('normalizes answer_sort values with safe votes fallback', function (): void {
    expect(ForumThreadPresenter::normalizeAnswerSort('votes'))->toBe('votes')
        ->and(ForumThreadPresenter::normalizeAnswerSort('newest'))->toBe('newest')
        ->and(ForumThreadPresenter::normalizeAnswerSort('oldest'))->toBe('oldest')
        ->and(ForumThreadPresenter::normalizeAnswerSort('  NEWEST  '))->toBe('newest')
        ->and(ForumThreadPresenter::normalizeAnswerSort('bogus'))->toBe('votes')
        ->and(ForumThreadPresenter::normalizeAnswerSort(null))->toBe('votes');
});

it('projects thread detail DTOs into scalar Livewire arrays with clickable tags, deep links, viewer state, and zero PII', function (): void {
    app()->bind(ForumAuthorContract::class, static fn (): ForumAuthorContract => new class implements ForumAuthorContract
    {
        public function resolveAuthor(string $authorId): ?ForumAuthorData
        {
            return $authorId === '' ? null : new ForumAuthorData($authorId, 'Ada Lovelace', 'adalovelace', null);
        }

        public function resolveAuthors(array $authorIds): array
        {
            $resolved = [];

            foreach ($authorIds as $id) {
                $resolved[$id] = new ForumAuthorData($id, 'Ada Lovelace', 'adalovelace', null);
            }

            return $resolved;
        }
    });

    $channel = ForumChannel::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    $eloquent = ForumTag::factory()->create(['name' => 'Eloquent', 'slug' => 'eloquent']);
    $livewire = ForumTag::factory()->create(['name' => 'Livewire', 'slug' => 'livewire']);

    $thread = ForumThread::factory()->pinned()->locked()->create([
        'channel_id' => $channel->id,
        'title' => 'How to project scalar Q&A state',
        'slug' => 'how-to-project-scalar-qa-state',
        'answers_count' => 1,
        'views_count' => 42,
        'created_at' => Carbon::now()->subHour(),
    ]);
    $thread->tags()->sync([$eloquent->id, $livewire->id]);

    /** @var ForumPost $post */
    $post = $thread->post;
    $post->update([
        'author_id' => 'user-ada',
        'body' => 'Question with ++underlined++ notes.',
        'likes_count' => 9,
        'dislikes_count' => 2,
        'bookmarks_count' => 3,
        'comments_count' => 1,
    ]);

    $questionComment = ForumComment::factory()->create([
        'post_id' => $post->id,
        'answer_id' => null,
        'author_id' => 'user-ada',
        'body' => 'Question comment ++detail++',
        'status' => ForumPostStatus::Active,
        'likes_count' => 4,
    ]);

    $answer = ForumAnswer::factory()->create([
        'thread_id' => $thread->id,
        'author_id' => 'user-ada',
        'body' => 'Accepted answer body',
        'status' => ForumPostStatus::Active,
        'likes_count' => 11,
        'dislikes_count' => 1,
        'bookmarks_count' => 2,
        'comments_count' => 1,
    ]);
    $thread->update(['best_answer_id' => $answer->id]);

    $answerComment = ForumComment::factory()->create([
        'post_id' => $post->id,
        'answer_id' => $answer->id,
        'author_id' => 'user-ada',
        'body' => 'Answer comment detail',
        'status' => ForumPostStatus::Active,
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
        'scope' => 'vote',
        'type' => ForumReactionType::Like,
    ]);

    $freshThread = ForumThread::query()
        ->with(['channel', 'tags', 'post', 'answers'])
        ->findOrFail($thread->id);
    $detail = app(GetThreadBySlugQuery::class)($freshThread->slug, 'user-ada', 'votes');
    expect($detail)->not->toBeNull();

    /** @var ForumThreadDetailData $detail */
    $presented = app(ForumThreadPresenter::class)->presentThread($detail, $freshThread, 'votes', 'user-ada');

    expect($presented['thread']['slug'])->toBe('how-to-project-scalar-qa-state')
        ->and($presented['thread']['isPinned'])->toBeTrue()
        ->and($presented['thread']['isLocked'])->toBeTrue()
        ->and($presented['thread']['isSolved'])->toBeTrue()
        ->and($presented['thread']['editUrl'])->toBeNull()
        ->and($presented['thread']['canDelete'])->toBeTrue()
        ->and($presented['thread']['canAnswer'])->toBeFalse()
        ->and($presented['thread']['tags'])->toHaveCount(2)
        ->and($presented['thread']['tags'][0]['url'])->toBe('/forum/tags/eloquent')
        ->and($presented['question']['domId'])->toBe('question')
        ->and($presented['question']['score'])->toBe(7)
        ->and($presented['question']['viewerBookmarked'])->toBeTrue()
        ->and($presented['question']['canVote'])->toBeFalse()
        ->and($presented['question']['canBookmark'])->toBeTrue()
        ->and($presented['question']['bodyHtml'])->toContain('<u>underlined</u>')
        ->and($presented['question']['author'])->not->toHaveKey('email')
        ->and($presented['question']['comments'][0]['domId'])->toBe("comment-{$questionComment->id}")
        ->and($presented['question']['comments'][0]['shareUrl'])->toContain("#comment-{$questionComment->id}")
        ->and($presented['answers'][0]['domId'])->toBe("answer-{$answer->id}")
        ->and($presented['answers'][0]['isBestAnswer'])->toBeTrue()
        ->and($presented['answers'][0]['score'])->toBe(10)
        ->and($presented['answers'][0]['viewerVote'])->toBe('like')
        ->and($presented['answers'][0]['canMarkBestAnswer'])->toBeTrue()
        ->and($presented['answers'][0]['shareUrl'])->toContain("#answer-{$answer->id}")
        ->and($presented['answers'][0]['comments'][0]['domId'])->toBe("comment-{$answerComment->id}");

    $freshThread->update(['is_locked' => false]);
    $unlockedDetail = app(GetThreadBySlugQuery::class)($freshThread->slug, 'user-ada', 'votes');
    expect($unlockedDetail)->not->toBeNull();
    /** @var ForumThreadDetailData $unlockedDetail */
    $unlocked = app(ForumThreadPresenter::class)->presentThread($unlockedDetail, $freshThread->fresh() ?? $freshThread, 'votes', 'user-ada');
    expect($unlocked['thread']['editUrl'])->toBe('/forum/threads/how-to-project-scalar-qa-state/edit')
        ->and($unlocked['thread']['canAnswer'])->toBeTrue();
});

it('projects public and fail-closed private share card DTOs safely', function (): void {
    $presenter = app(ForumSharePresenter::class);

    $publicCard = new ShareCardData(
        canonicalUrl: 'http://localhost/forum/threads/test-slug',
        shareUrl: 'http://localhost/forum/threads/test-slug#answer-5',
        title: 'Test Thread Title',
        excerpt: 'Plain excerpt',
        eyebrow: 'Laravel',
        author: new AuthorData('Ada Lovelace', 'adalovelace'),
        tags: ['Eloquent'],
        stats: ['answers' => 2, 'likes' => 10, 'views' => 50],
        imageUrl: null,
        imageAlt: 'Test Thread Title',
        isPublic: true,
    );

    $presentedPublic = $presenter->presentShareCard($publicCard, 'answer', 5);
    expect($presentedPublic['isPublic'])->toBeTrue()
        ->and($presentedPublic['targetType'])->toBe('answer')
        ->and($presentedPublic['targetId'])->toBe(5)
        ->and($presentedPublic['shareUrl'])->toBe('http://localhost/forum/threads/test-slug#answer-5')
        ->and($presentedPublic['title'])->toBe('Test Thread Title')
        ->and($presentedPublic['authorHandle'])->toBe('adalovelace');

    $privateCard = new ShareCardData(
        canonicalUrl: 'http://localhost/forum/threads/secret-slug',
        shareUrl: 'http://localhost/forum/threads/secret-slug',
        title: 'Should Never Leak',
        excerpt: 'Private Body',
        eyebrow: 'Secret Channel',
        author: new AuthorData('Ada Lovelace', 'adalovelace'),
        tags: ['SecretTag'],
        stats: ['answers' => 9],
        isPublic: false,
    );

    $presentedPrivate = $presenter->presentShareCard($privateCard, 'thread', null);
    expect($presentedPrivate['isPublic'])->toBeFalse()
        ->and($presentedPrivate['shareUrl'])->toBe('http://localhost/forum/threads/secret-slug')
        ->and($presentedPrivate['title'])->toBeNull()
        ->and($presentedPrivate['excerpt'])->toBeNull()
        ->and($presentedPrivate['tags'])->toBe([])
        ->and($presentedPrivate['stats'])->toBe([]);

    expect(app(ForumSeoService::class))->toBeInstanceOf(ForumSeoService::class);
});
