<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Studeo\Forum\Enums\ForumPostStatus;
use Studeo\Forum\Enums\ForumReactionType;
use Studeo\Forum\Enums\ForumSlugEntityType;
use Studeo\Forum\Models\ForumAnswer;
use Studeo\Forum\Models\ForumChannel;
use Studeo\Forum\Models\ForumComment;
use Studeo\Forum\Models\ForumReaction;
use Studeo\Forum\Models\ForumReputationLedger;
use Studeo\Forum\Models\ForumSlugRedirect;
use Studeo\Forum\Models\ForumTag;
use Studeo\Forum\Models\ForumThread;

Artisan::command('forum:harness-seed', function (): void {
    $announcements = ForumChannel::factory()->pinned()->create([
        'name' => 'Announcements',
        'slug' => 'announcements',
        'description' => 'Official releases, roadmaps, and community updates.',
        'order' => 1,
    ]);
    $laravel = ForumChannel::factory()->create([
        'name' => 'Laravel',
        'slug' => 'laravel',
        'description' => 'Routing, Eloquent, queues, and architecture.',
        'order' => 2,
    ]);
    $testing = ForumChannel::factory()->create([
        'name' => 'Testing',
        'slug' => 'testing',
        'description' => 'Pest, dual databases, and Playwright end-to-end checks.',
        'order' => 3,
    ]);
    $hiddenChannel = ForumChannel::factory()->disabled()->create([
        'name' => 'Hidden Channel',
        'slug' => 'hidden-channel',
    ]);

    $eloquent = ForumTag::factory()->create(['name' => 'Eloquent', 'slug' => 'eloquent']);
    $livewireTag = ForumTag::factory()->create(['name' => 'Livewire', 'slug' => 'livewire']);
    $postgresTag = ForumTag::factory()->create(['name' => 'PostgreSQL', 'slug' => 'postgresql']);
    $playwrightTag = ForumTag::factory()->create(['name' => 'Playwright', 'slug' => 'playwright']);

    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Channel->value,
        'entity_id' => $laravel->id,
        'old_slug' => 'old-laravel',
    ]);
    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Channel->value,
        'entity_id' => $hiddenChannel->id,
        'old_slug' => 'old-hidden',
    ]);
    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Tag->value,
        'entity_id' => $eloquent->id,
        'old_slug' => 'old-eloquent',
    ]);

    $pinnedSolved = ForumThread::factory()->pinned()->create([
        'channel_id' => $announcements->id,
        'title' => 'How to configure dual DB testing',
        'slug' => 'how-to-configure-dual-db-testing',
        'views_count' => 340,
        'answers_count' => 3,
        'created_at' => Carbon::now()->subHours(2),
    ]);
    $pinnedSolved->post?->update([
        'author_id' => 'user-ada',
        'body' => "Configure PostgreSQL and MySQL test suites cleanly with ++isolated databases++.\n\n| Engine | Config File |\n| --- | --- |\n| PostgreSQL | phpunit.xml.dist |\n| MySQL | phpunit.mysql.xml.dist |\n\n<script>window.__xss = true;</script>",
        'likes_count' => 28,
        'bookmarks_count' => 4,
        'comments_count' => 1,
    ]);
    $bestAnswer = ForumAnswer::factory()->create([
        'thread_id' => $pinnedSolved->id,
        'author_id' => 'user-grace',
        'body' => 'Use separate phpunit.xml.dist and phpunit.mysql.xml.dist configurations with ++explicit++ port guards.',
        'likes_count' => 6,
        'bookmarks_count' => 1,
        'comments_count' => 1,
        'created_at' => Carbon::now()->subMinutes(90),
    ]);
    $newerAnswer = ForumAnswer::factory()->create([
        'thread_id' => $pinnedSolved->id,
        'author_id' => 'user-linus',
        'body' => 'Run both suites sequentially with stdin closed.',
        'likes_count' => 15,
        'created_at' => Carbon::now()->subMinutes(30),
    ]);
    $olderAnswer = ForumAnswer::factory()->create([
        'thread_id' => $pinnedSolved->id,
        'author_id' => 'user-ada',
        'body' => 'Ensure test database names always end in _test.',
        'likes_count' => 2,
        'created_at' => Carbon::now()->subMinutes(150),
    ]);
    $pinnedSolved->update(['best_answer_id' => $bestAnswer->id]);
    $pinnedSolved->tags()->sync([$eloquent->id, $postgresTag->id]);

    if ($pinnedSolved->post !== null) {
        ForumComment::factory()->create([
            'post_id' => $pinnedSolved->post->id,
            'answer_id' => null,
            'author_id' => 'user-linus',
            'body' => 'Question comment with ++inline underline++ note.',
            'likes_count' => 3,
        ]);
        $answerComment = ForumComment::factory()->create([
            'post_id' => $pinnedSolved->post->id,
            'answer_id' => $bestAnswer->id,
            'author_id' => 'user-ada',
            'body' => 'Answer comment confirming ++port isolation++.',
            'likes_count' => 2,
            'bookmarks_count' => 1,
        ]);
        ForumReaction::factory()->create([
            'user_id' => 'user-ada',
            'reactable_type' => 'comment',
            'reactable_id' => $answerComment->id,
            'scope' => 'bookmark',
            'type' => ForumReactionType::Bookmark,
        ]);
        ForumReaction::factory()->create([
            'user_id' => 'user-ada',
            'reactable_type' => 'post',
            'reactable_id' => $pinnedSolved->post->id,
            'scope' => 'vote',
            'type' => ForumReactionType::Like,
        ]);
        ForumReaction::factory()->create([
            'user_id' => 'user-ada',
            'reactable_type' => 'post',
            'reactable_id' => $pinnedSolved->post->id,
            'scope' => 'bookmark',
            'type' => ForumReactionType::Bookmark,
        ]);
    }
    ForumReaction::factory()->create([
        'user_id' => 'user-ada',
        'reactable_type' => 'answer',
        'reactable_id' => $bestAnswer->id,
        'scope' => 'vote',
        'type' => ForumReactionType::Like,
    ]);
    ForumReaction::factory()->create([
        'user_id' => 'user-ada',
        'reactable_type' => 'answer',
        'reactable_id' => $bestAnswer->id,
        'scope' => 'bookmark',
        'type' => ForumReactionType::Bookmark,
    ]);

    $quantum = ForumThread::factory()->create([
        'channel_id' => $laravel->id,
        'title' => 'QuantumIndexer architecture for fast discovery',
        'slug' => 'quantum-indexer-architecture',
        'views_count' => 210,
        'answers_count' => 1,
        'created_at' => Carbon::now()->subHours(5),
    ]);
    $quantum->post?->update([
        'author_id' => 'user-grace',
        'body' => 'Using QuantumIndexer patterns keeps paginated queries responsive.',
        'likes_count' => 19,
    ]);
    ForumAnswer::factory()->create([
        'thread_id' => $quantum->id,
        'author_id' => 'user-ada',
        'body' => 'Eager-loading post and tags prevents N+1 bottlenecks.',
    ]);
    $quantum->tags()->sync([$livewireTag->id, $eloquent->id]);

    $unanswered = ForumThread::factory()->create([
        'channel_id' => $testing->id,
        'title' => 'Unanswered migration tip',
        'slug' => 'unanswered-migration-tip',
        'views_count' => 64,
        'answers_count' => 0,
        'created_at' => Carbon::now()->subHours(8),
    ]);
    $unanswered->post?->update([
        'author_id' => 'user-linus',
        'body' => 'How should composite index names stay under 64 bytes on MySQL?',
        'likes_count' => 5,
    ]);
    $unanswered->tags()->sync([$playwrightTag->id, $postgresTag->id]);

    for ($i = 4; $i <= 24; $i++) {
        $thread = ForumThread::factory()->create([
            'channel_id' => $i % 2 === 0 ? $laravel->id : $testing->id,
            'title' => sprintf('Sample Forum Discussion %02d', $i),
            'slug' => sprintf('sample-forum-discussion-%02d', $i),
            'views_count' => 50 - $i,
            'answers_count' => 0,
            'created_at' => Carbon::now()->subHours(10 + $i),
        ]);
        $thread->post?->update([
            'author_id' => $i % 3 === 0 ? 'user-linus' : 'user-ada',
            'likes_count' => 25 - $i,
        ]);
        $thread->tags()->sync([$eloquent->id]);
    }

    $disabledThread = ForumThread::factory()->disabled()->create([
        'channel_id' => $laravel->id,
        'title' => 'Disabled Hidden Thread',
        'slug' => 'disabled-hidden-thread',
    ]);
    $disabledThread->post?->update(['author_id' => 'user-linus']);

    $pendingThread = ForumThread::factory()->create([
        'channel_id' => $laravel->id,
        'title' => 'Pending Moderation Thread',
        'slug' => 'pending-moderation-thread',
    ]);
    $pendingThread->post?->update([
        'author_id' => 'user-linus',
        'status' => ForumPostStatus::PendingModeration,
        'approved_at' => null,
    ]);

    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Thread->value,
        'entity_id' => $pinnedSolved->id,
        'old_slug' => 'old-dual-db-testing',
    ]);
    ForumSlugRedirect::factory()->create([
        'entity_type' => ForumSlugEntityType::Thread->value,
        'entity_id' => $disabledThread->id,
        'old_slug' => 'old-disabled-thread',
    ]);

    ForumReputationLedger::factory()->create([
        'user_id' => 'user-ada',
        'actor_id' => 'user-grace',
        'points' => 25,
        'action' => 'best_answer_marked',
        'created_at' => Carbon::now()->subDays(2),
    ]);
    ForumReputationLedger::factory()->create([
        'user_id' => 'user-ada',
        'actor_id' => null,
        'points' => 20,
        'action' => 'thread_created',
        'created_at' => Carbon::now()->subDays(3),
    ]);
    ForumReputationLedger::factory()->create([
        'user_id' => 'user-grace',
        'actor_id' => null,
        'points' => 60,
        'action' => 'answer_posted',
        'created_at' => Carbon::now()->subDays(12),
    ]);
    ForumReputationLedger::factory()->create([
        'user_id' => 'user-linus',
        'actor_id' => null,
        'points' => 150,
        'action' => 'thread_created',
        'created_at' => Carbon::now()->subDays(45),
    ]);
});
