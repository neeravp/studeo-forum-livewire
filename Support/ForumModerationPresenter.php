<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Studeo\Forum\Data\ForumModerationFlagData;
use Studeo\Forum\Data\ForumModerationItemData;
use Studeo\Forum\Data\ForumUserSuspensionData;
use Studeo\Forum\Enums\ForumPostStatus;
use Studeo\Forum\Screens;

/**
 * Projects moderation queue items, flag details, and active user suspensions into non-PII scalar arrays.
 */
final class ForumModerationPresenter
{
    public function __construct(
        private readonly ForumDiscoveryPresenter $discovery,
        private readonly ForumManagementAbilities $abilities,
    ) {}

    /**
     * @param  LengthAwarePaginator<int, ForumModerationItemData>  $paginator
     * @return array<string, mixed>
     */
    public function presentQueuePaginator(LengthAwarePaginator $paginator, string $actorId, string $typeFilter): array
    {
        /** @var list<ForumModerationItemData> $items */
        $items = array_values($paginator->items());
        $params = $typeFilter !== '' ? ['type' => $typeFilter] : [];

        return [
            'items' => array_map(fn (ForumModerationItemData $item): array => $this->presentQueueItem($item, $actorId), $items),
            'pagination' => ForumListingQuery::buildPagination($paginator, Screens::pathFor('moderation'), $params),
        ];
    }

    /**
     * @return array{items: list<mixed>, pagination: array<string, mixed>}
     */
    public function presentEmptyQueue(): array
    {
        $empty = new LengthAwarePaginator([], 0, 20, 1);

        return [
            'items' => [],
            'pagination' => ForumListingQuery::buildPagination($empty, Screens::pathFor('moderation'), []),
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, ForumUserSuspensionData>  $paginator
     * @return array<string, mixed>
     */
    public function presentSuspensionsPaginator(LengthAwarePaginator $paginator): array
    {
        /** @var list<ForumUserSuspensionData> $items */
        $items = array_values($paginator->items());

        return [
            'items' => array_map($this->presentSuspension(...), $items),
            'pagination' => ForumListingQuery::buildPagination($paginator, Screens::pathFor('moderation'), ['tab' => 'suspensions']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentQueueItem(ForumModerationItemData $item, string $actorId): array
    {
        return [
            'key' => "{$item->content_type}-{$item->content_id}",
            'contentType' => $item->content_type,
            'contentTypeLabel' => $this->contentTypeLabel($item->content_type),
            'contentId' => $item->content_id,
            'threadId' => $item->thread_id,
            'threadTitle' => $item->thread_title ?? (string) __('forum-livewire::forum.thread.fallback_title'),
            'threadSlug' => $item->thread_slug,
            'targetUrl' => $this->targetUrl($item),
            'status' => $item->status->value,
            'statusLabel' => $item->status->label(),
            'statusVariant' => $this->statusVariant($item->status),
            'bodyHtml' => $item->body_html,
            'isInline' => $item->content_type === 'comment',
            'unresolvedFlagsCount' => $item->unresolved_flags_count,
            'flags' => array_values(array_map($this->presentFlag(...), $item->flags)),
            'authorId' => $item->author_id,
            'author' => $this->discovery->presentAuthor($item->author),
            'createdAtHuman' => $this->discovery->formatHumanDate($item->created_at),
            'createdAtIso' => $this->discovery->formatIsoDate($item->created_at),
            'canModerate' => $this->abilities->canModerateType($actorId, $item->content_type, $item->content_id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentFlag(ForumModerationFlagData $flag): array
    {
        return [
            'id' => $flag->id,
            'userId' => $flag->user_id,
            'reason' => $flag->reason->value,
            'reasonLabel' => $flag->reason->label(),
            'notes' => $flag->notes,
            'createdAtHuman' => $this->discovery->formatHumanDate($flag->created_at),
            'createdAtIso' => $this->discovery->formatIsoDate($flag->created_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentSuspension(ForumUserSuspensionData $suspension): array
    {
        $untilDate = $this->formatDateOnly($suspension->suspended_until);

        return [
            'id' => $suspension->id,
            'userId' => $suspension->user_id,
            'reason' => $suspension->reason,
            'user' => $this->discovery->presentAuthor($suspension->user),
            'isPermanent' => $suspension->suspended_until === null,
            'suspendedUntilHuman' => $this->discovery->formatHumanDate($suspension->suspended_until),
            'suspendedUntilIso' => $this->discovery->formatIsoDate($suspension->suspended_until),
            'suspendedUntilDate' => $untilDate,
            'createdAtHuman' => $this->discovery->formatHumanDate($suspension->created_at),
            'createdAtIso' => $this->discovery->formatIsoDate($suspension->created_at),
        ];
    }

    private function contentTypeLabel(string $type): string
    {
        return match ($type) {
            'answer' => (string) __('forum-livewire::forum.bookmarks.types.answer'),
            'comment' => (string) __('forum-livewire::forum.bookmarks.types.comment'),
            default => (string) __('forum-livewire::forum.bookmarks.types.post'),
        };
    }

    private function statusVariant(ForumPostStatus $status): string
    {
        return match ($status) {
            ForumPostStatus::Active => 'success',
            ForumPostStatus::PendingModeration, ForumPostStatus::Flagged => 'warning',
            ForumPostStatus::Spam => 'danger',
        };
    }

    private function targetUrl(ForumModerationItemData $item): ?string
    {
        if ($item->thread_slug === null || $item->thread_slug === '') {
            return null;
        }

        if ($item->status !== ForumPostStatus::Active) {
            return Screens::pathFor('thread.edit', ['thread' => $item->thread_slug]);
        }

        return $this->deepLinkUrl($item->thread_slug, $item->content_type, $item->content_id);
    }

    private function deepLinkUrl(string $slug, string $type, int $id): string
    {
        $base = Screens::pathFor('thread.show', ['thread' => $slug]);

        return match ($type) {
            'answer' => "{$base}#answer-{$id}",
            'comment' => "{$base}#comment-{$id}",
            default => $base,
        };
    }

    private function formatDateOnly(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_string($value) && $value !== '') {
            return Carbon::parse($value)->format('Y-m-d');
        }

        return null;
    }
}
