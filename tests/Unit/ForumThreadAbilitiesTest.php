<?php

declare(strict_types=1);

use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Enums\ForumAbility;
use Studeo\ForumLivewire\Support\ForumThreadAbilities;
use Studeo\ForumLivewire\Tests\TestCase;

uses(TestCase::class);

/**
 * @param  list<ForumAbility>  $granted
 */
function bindSelectiveAuthorizer(array $granted): void
{
    app()->bind(ForumAuthorizer::class, static fn (): ForumAuthorizer => new class($granted) implements ForumAuthorizer
    {
        /**
         * @param  list<ForumAbility>  $granted
         */
        public function __construct(private readonly array $granted) {}

        public function allows(ForumAuthorizationContext $context): bool
        {
            return in_array($context->ability, $this->granted, true);
        }
    });
}

it('denies all interactive thread, question, answer, comment, and upload abilities to guests', function (): void {
    $abilities = app(ForumThreadAbilities::class);

    expect($abilities->forThread(10, 'user-ada', false, null))->toBe([
        'canEdit' => false,
        'canDelete' => false,
        'canAnswer' => false,
        'canUploadImages' => false,
        'canMarkBestAnswer' => false,
        'canPin' => false,
        'canLock' => false,
        'canEnable' => false,
    ])->and($abilities->forQuestion(20, 'user-ada', false, null))->toBe([
        'canVote' => false,
        'canBookmark' => false,
        'canComment' => false,
        'canFlag' => false,
    ])->and($abilities->forAnswer(30, 'user-grace', 10, 'user-ada', false, null))->toBe([
        'canVote' => false,
        'canBookmark' => false,
        'canEdit' => false,
        'canDelete' => false,
        'canComment' => false,
        'canFlag' => false,
        'canMarkBestAnswer' => false,
    ])->and($abilities->forComment(40, 'user-linus', false, null))->toBe([
        'canVote' => false,
        'canBookmark' => false,
        'canEdit' => false,
        'canDelete' => false,
        'canFlag' => false,
    ])->and($abilities->canUploadImages(null))->toBeFalse();
});

it('blocks self-voting while allowing self-bookmarking, enforces thread author best-answer ownership, and honors locked threads', function (): void {
    $abilities = app(ForumThreadAbilities::class);

    // Question author cannot self-vote question, CAN self-bookmark question, CAN mark best answer.
    $threadForAda = $abilities->forThread(10, 'user-ada', false, 'user-ada');
    $questionForAda = $abilities->forQuestion(20, 'user-ada', false, 'user-ada');
    $answerByGraceForAda = $abilities->forAnswer(30, 'user-grace', 10, 'user-ada', false, 'user-ada');

    expect($threadForAda['canMarkBestAnswer'])->toBeTrue()
        ->and($questionForAda['canVote'])->toBeFalse()
        ->and($questionForAda['canBookmark'])->toBeTrue()
        ->and($answerByGraceForAda['canVote'])->toBeTrue()
        ->and($answerByGraceForAda['canMarkBestAnswer'])->toBeTrue();

    // Non-author (Grace) can vote on Ada's question, cannot vote on own answer, cannot mark best answer.
    $threadForGrace = $abilities->forThread(10, 'user-ada', false, 'user-grace');
    $questionForGrace = $abilities->forQuestion(20, 'user-ada', false, 'user-grace');
    $ownAnswerForGrace = $abilities->forAnswer(30, 'user-grace', 10, 'user-ada', false, 'user-grace');

    expect($threadForGrace['canMarkBestAnswer'])->toBeFalse()
        ->and($questionForGrace['canVote'])->toBeTrue()
        ->and($ownAnswerForGrace['canVote'])->toBeFalse()
        ->and($ownAnswerForGrace['canBookmark'])->toBeTrue()
        ->and($ownAnswerForGrace['canMarkBestAnswer'])->toBeFalse();

    // Locked thread disables thread/answer/comment edit and creation, while keeping delete and flag open.
    $lockedThread = $abilities->forThread(10, 'user-ada', true, 'user-ada');
    $lockedQuestion = $abilities->forQuestion(20, 'user-ada', true, 'user-grace');
    $lockedAnswer = $abilities->forAnswer(30, 'user-grace', 10, 'user-ada', true, 'user-grace');
    $lockedComment = $abilities->forComment(40, 'user-linus', true, 'user-linus');

    expect($lockedThread['canEdit'])->toBeFalse()
        ->and($lockedThread['canAnswer'])->toBeFalse()
        ->and($lockedThread['canDelete'])->toBeTrue()
        ->and($lockedThread['canPin'])->toBeTrue()
        ->and($lockedThread['canLock'])->toBeTrue()
        ->and($lockedThread['canEnable'])->toBeTrue()
        ->and($lockedQuestion['canComment'])->toBeFalse()
        ->and($lockedQuestion['canFlag'])->toBeTrue()
        ->and($lockedAnswer['canEdit'])->toBeFalse()
        ->and($lockedAnswer['canComment'])->toBeFalse()
        ->and($lockedAnswer['canDelete'])->toBeTrue()
        ->and($lockedComment['canEdit'])->toBeFalse()
        ->and($lockedComment['canDelete'])->toBeTrue();
});

it('respects selective ForumAuthorizer grants and forum.images.enabled toggle', function (): void {
    bindSelectiveAuthorizer([ForumAbility::PostReact, ForumAbility::CommentFlag]);
    $abilities = app(ForumThreadAbilities::class);

    $question = $abilities->forQuestion(20, 'user-ada', false, 'user-grace');
    $comment = $abilities->forComment(40, 'user-linus', false, 'user-grace');

    expect($question['canVote'])->toBeTrue()
        ->and($question['canBookmark'])->toBeTrue()
        ->and($question['canComment'])->toBeFalse()
        ->and($question['canFlag'])->toBeFalse()
        ->and($comment['canVote'])->toBeFalse()
        ->and($comment['canFlag'])->toBeTrue()
        ->and($abilities->canUploadImages('user-grace'))->toBeFalse();

    bindSelectiveAuthorizer([ForumAbility::AnswerCreate]);
    expect($abilities->canUploadImages('user-grace'))->toBeTrue();

    config(['forum.images.enabled' => false]);
    expect($abilities->canUploadImages('user-grace'))->toBeFalse();
});
