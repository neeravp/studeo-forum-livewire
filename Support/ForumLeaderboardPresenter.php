<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Support;

use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Studeo\Forum\Data\ForumLeaderboardData;
use Studeo\Forum\Data\ForumReputationEntryData;

/**
 * Projects Forum leaderboard and user reputation ledger DTOs into non-PII view arrays.
 */
final class ForumLeaderboardPresenter
{
    public function __construct(
        private readonly ForumDiscoveryPresenter $discovery,
    ) {}

    /**
     * @param  Collection<int, ForumLeaderboardData>  $entries
     * @return list<array<string, mixed>>
     */
    public function presentRankings(Collection $entries): array
    {
        $rows = [];
        $rank = 1;

        foreach ($entries as $entry) {
            $rows[] = [
                'rank' => $rank,
                'userId' => $entry->user_id,
                'totalPoints' => $entry->total_points,
                'activityCount' => $entry->activity_count,
                'author' => $this->discovery->presentAuthor($entry->author),
            ];
            $rank++;
        }

        return $rows;
    }

    /**
     * @param  LengthAwarePaginator<int, ForumReputationEntryData>  $paginator
     * @param  array<string, int|string>  $queryParams
     * @return array<string, mixed>
     */
    public function presentReputationHistory(
        LengthAwarePaginator $paginator,
        string $basePath,
        array $queryParams,
    ): array {
        /** @var list<ForumReputationEntryData> $entries */
        $entries = array_values($paginator->items());

        return [
            'items' => array_map($this->presentLedgerEntry(...), $entries),
            'pagination' => ForumListingQuery::buildPagination($paginator, $basePath, $queryParams),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentLedgerEntry(ForumReputationEntryData $entry): array
    {
        return [
            'id' => $entry->id,
            'points' => $entry->points,
            'signedPoints' => $entry->points > 0 ? "+{$entry->points}" : (string) $entry->points,
            'positive' => $entry->points > 0,
            'action' => $entry->action,
            'actionLabel' => $this->actionLabel($entry->action),
            'actor' => $entry->actor !== null ? $this->discovery->presentAuthor($entry->actor) : null,
            'createdAtHuman' => $this->formatHumanDate($entry->created_at),
            'createdAtIso' => $this->formatIsoDate($entry->created_at),
        ];
    }

    private function actionLabel(string $action): string
    {
        $key = "forum-livewire::forum.reputation.actions.{$action}";
        $translated = __($key);

        if (is_string($translated) && $translated !== $key) {
            return $translated;
        }

        return Str::headline($action);
    }

    private function formatHumanDate(CarbonInterface|string|null $value): string
    {
        $carbon = $this->parseDate($value);

        return $carbon instanceof CarbonInterface ? $carbon->diffForHumans() : '';
    }

    private function formatIsoDate(CarbonInterface|string|null $value): string
    {
        $carbon = $this->parseDate($value);

        return $carbon instanceof CarbonInterface ? $carbon->toIso8601String() : '';
    }

    private function parseDate(CarbonInterface|string|null $value): ?CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return Carbon::parse($value);
        }

        return null;
    }
}
