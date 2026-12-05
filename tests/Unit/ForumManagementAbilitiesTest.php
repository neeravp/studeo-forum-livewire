<?php

declare(strict_types=1);

use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Enums\ForumAbility;
use Studeo\ForumLivewire\Support\ForumManagementAbilities;
use Studeo\ForumLivewire\Tests\TestCase;

uses(TestCase::class);

/**
 * @param  list<ForumAbility>  $granted
 */
function bindManagementAbilitiesAuthorizer(array $granted): void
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

it('denies all moderation and taxonomy management abilities to guests', function (): void {
    $abilities = app(ForumManagementAbilities::class);

    expect($abilities->grantedQueueTypes(null))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes(null, null))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes(null, 'post'))->toBe([])
        ->and($abilities->canSuspend(null))->toBeFalse()
        ->and($abilities->canAccessModeration(null))->toBeFalse()
        ->and($abilities->canManageChannels(null))->toBeFalse()
        ->and($abilities->canManageTags(null))->toBeFalse()
        ->and($abilities->canModerateType(null, 'post', 1))->toBeFalse()
        ->and($abilities->channelPermissions(null, 1))->toBe([
            'canUpdate' => false,
            'canDelete' => false,
            'canPin' => false,
            'canEnable' => false,
        ])
        ->and($abilities->tagPermissions(null, 1))->toBe([
            'canUpdate' => false,
            'canDelete' => false,
        ]);
});

it('scopes moderation queue types strictly to granted PostModerate, AnswerModerate, and CommentModerate abilities', function (): void {
    $abilities = app(ForumManagementAbilities::class);

    // UserSuspend only -> moderation access granted, zero readable queue types!
    bindManagementAbilitiesAuthorizer([ForumAbility::UserSuspend]);
    expect($abilities->canAccessModeration('user-mod'))->toBeTrue()
        ->and($abilities->canSuspend('user-mod'))->toBeTrue()
        ->and($abilities->grantedQueueTypes('user-mod'))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', null))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'post'))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'answer'))->toBe([])
        ->and($abilities->canModerateType('user-mod', 'post', 10))->toBeFalse();

    // PostModerate only -> only 'post' readable; requesting 'answer' or 'comment' returns [] (never leaks).
    bindManagementAbilitiesAuthorizer([ForumAbility::PostModerate]);
    expect($abilities->canAccessModeration('user-mod'))->toBeTrue()
        ->and($abilities->canSuspend('user-mod'))->toBeFalse()
        ->and($abilities->grantedQueueTypes('user-mod'))->toBe(['post'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', null))->toBe(['post'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'post'))->toBe(['post'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'answer'))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'comment'))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'invalid'))->toBe([])
        ->and($abilities->canModerateType('user-mod', 'post', 10))->toBeTrue()
        ->and($abilities->canModerateType('user-mod', 'answer', 10))->toBeFalse();

    // Mixed AnswerModerate + CommentModerate -> ['answer', 'comment'].
    bindManagementAbilitiesAuthorizer([ForumAbility::AnswerModerate, ForumAbility::CommentModerate]);
    expect($abilities->grantedQueueTypes('user-mod'))->toBe(['answer', 'comment'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', null))->toBe(['answer', 'comment'])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'post'))->toBe([])
        ->and($abilities->resolveRequestedQueueTypes('user-mod', 'comment'))->toBe(['comment']);
});

it('evaluates selective channel and tag management abilities cleanly after container rebinds', function (): void {
    $abilities = app(ForumManagementAbilities::class);

    bindManagementAbilitiesAuthorizer([]);
    expect($abilities->canAccessModeration('user-mod'))->toBeFalse()
        ->and($abilities->canManageChannels('user-mod'))->toBeFalse()
        ->and($abilities->canManageTags('user-mod'))->toBeFalse();

    bindManagementAbilitiesAuthorizer([ForumAbility::ChannelPin]);
    expect($abilities->canManageChannels('user-mod'))->toBeTrue()
        ->and($abilities->canManageTags('user-mod'))->toBeFalse()
        ->and($abilities->channelPermissions('user-mod', 7))->toBe([
            'canUpdate' => false,
            'canDelete' => false,
            'canPin' => true,
            'canEnable' => false,
        ]);

    bindManagementAbilitiesAuthorizer([ForumAbility::TagDelete]);
    expect($abilities->canManageTags('user-mod'))->toBeTrue()
        ->and($abilities->tagPermissions('user-mod', 9))->toBe([
            'canUpdate' => false,
            'canDelete' => true,
        ]);
});
