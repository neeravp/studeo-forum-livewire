<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Forum\Contracts\ForumAuthorizationContext;
use Studeo\Forum\Contracts\ForumAuthorizer;
use Studeo\Forum\Enums\ForumAbility;

/**
 * Evaluates moderation, suspension, channel, and tag management abilities with fresh container resolution.
 */
final class ForumManagementAbilities
{
    /** @var array<string, ForumAbility> */
    private const array QUEUE_ABILITIES = [
        'post' => ForumAbility::PostModerate,
        'answer' => ForumAbility::AnswerModerate,
        'comment' => ForumAbility::CommentModerate,
    ];

    /** @var list<ForumAbility> */
    private const array MODERATION_ABILITIES = [
        ForumAbility::PostModerate,
        ForumAbility::AnswerModerate,
        ForumAbility::CommentModerate,
        ForumAbility::UserSuspend,
    ];

    /** @var list<ForumAbility> */
    private const array CHANNEL_ABILITIES = [
        ForumAbility::ChannelCreate,
        ForumAbility::ChannelUpdate,
        ForumAbility::ChannelDelete,
        ForumAbility::ChannelPin,
        ForumAbility::ChannelEnable,
    ];

    /** @var list<ForumAbility> */
    private const array TAG_ABILITIES = [
        ForumAbility::TagCreate,
        ForumAbility::TagUpdate,
        ForumAbility::TagDelete,
    ];

    public function __construct(private readonly Container $container) {}

    /** @return list<string> */
    public function grantedQueueTypes(?string $actorId): array
    {
        $types = [];

        foreach (self::QUEUE_ABILITIES as $type => $ability) {
            $types = $this->appendTypeIfAllowed($types, $actorId, $type, $ability);
        }

        return $types;
    }

    /** @return list<string> */
    public function resolveRequestedQueueTypes(?string $actorId, ?string $requestedType): array
    {
        $granted = $this->grantedQueueTypes($actorId);
        $normalized = is_string($requestedType) ? strtolower(trim($requestedType)) : '';

        if ($normalized === '') {
            return $granted;
        }

        return in_array($normalized, $granted, true) ? [$normalized] : [];
    }

    public function canSuspend(?string $actorId): bool
    {
        return $this->allows($actorId, ForumAbility::UserSuspend);
    }

    public function canAccessModeration(?string $actorId): bool
    {
        return $this->allowsAny($actorId, self::MODERATION_ABILITIES);
    }

    public function canManageChannels(?string $actorId): bool
    {
        return $this->allowsAny($actorId, self::CHANNEL_ABILITIES);
    }

    public function canManageTags(?string $actorId): bool
    {
        return $this->allowsAny($actorId, self::TAG_ABILITIES);
    }

    public function canModerateType(?string $actorId, string $contentType, ?int $subject = null): bool
    {
        $ability = self::QUEUE_ABILITIES[$contentType] ?? null;

        return $ability !== null && $this->allows($actorId, $ability, $subject);
    }

    public function canCreateChannel(?string $actorId): bool
    {
        return $this->allows($actorId, ForumAbility::ChannelCreate);
    }

    public function canCreateTag(?string $actorId): bool
    {
        return $this->allows($actorId, ForumAbility::TagCreate);
    }

    /** @return array{canUpdate: bool, canDelete: bool, canPin: bool, canEnable: bool} */
    public function channelPermissions(?string $actorId, int $channelId): array
    {
        return [
            'canUpdate' => $this->allows($actorId, ForumAbility::ChannelUpdate, $channelId),
            'canDelete' => $this->allows($actorId, ForumAbility::ChannelDelete, $channelId),
            'canPin' => $this->allows($actorId, ForumAbility::ChannelPin, $channelId),
            'canEnable' => $this->allows($actorId, ForumAbility::ChannelEnable, $channelId),
        ];
    }

    /** @return array{canUpdate: bool, canDelete: bool} */
    public function tagPermissions(?string $actorId, int $tagId): array
    {
        return [
            'canUpdate' => $this->allows($actorId, ForumAbility::TagUpdate, $tagId),
            'canDelete' => $this->allows($actorId, ForumAbility::TagDelete, $tagId),
        ];
    }

    public function ensureCanAccessModeration(string $actorId): void
    {
        if (! $this->canAccessModeration($actorId)) {
            abort(403);
        }
    }

    public function ensureCanManageChannels(string $actorId): void
    {
        if (! $this->canManageChannels($actorId)) {
            abort(403);
        }
    }

    public function ensureCanManageTags(string $actorId): void
    {
        if (! $this->canManageTags($actorId)) {
            abort(403);
        }
    }

    public function allows(?string $actorId, ForumAbility $ability, int|string|null $subject = null): bool
    {
        if (! $this->hasViewer($actorId)) {
            return false;
        }

        return $this->authorizer()->allows(new ForumAuthorizationContext($actorId, $ability, $subject));
    }

    /** @param list<ForumAbility> $abilities */
    private function allowsAny(?string $actorId, array $abilities): bool
    {
        return array_filter(
            $abilities,
            fn (ForumAbility $ability): bool => $this->allows($actorId, $ability),
        ) !== [];
    }

    /**
     * @param  list<string>  $types
     * @return list<string>
     */
    private function appendTypeIfAllowed(array $types, ?string $actorId, string $type, ForumAbility $ability): array
    {
        if ($this->allows($actorId, $ability)) {
            $types[] = $type;
        }

        return $types;
    }

    /** @phpstan-assert-if-true non-empty-string $actorId */
    private function hasViewer(?string $actorId): bool
    {
        return $actorId !== null && trim($actorId) !== '';
    }

    private function authorizer(): ForumAuthorizer
    {
        /** @var ForumAuthorizer $authorizer */
        $authorizer = $this->container->make(ForumAuthorizer::class);

        return $authorizer;
    }
}
