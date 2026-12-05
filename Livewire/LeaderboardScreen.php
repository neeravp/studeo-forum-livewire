<?php

declare(strict_types=1);

namespace Studeo\ForumLivewire\Livewire;

use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Studeo\Forum\Queries\GetForumLeaderboardQuery;
use Studeo\Forum\Queries\GetUserReputationHistoryQuery;
use Studeo\Forum\Screens;
use Studeo\Forum\Services\ForumSeoService;
use Studeo\ForumLivewire\Support\ForumLeaderboardPresenter;
use Studeo\ForumLivewire\Support\ForumListingQuery;
use Studeo\ForumLivewire\Support\ForumNavigation;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Forum reputation leaderboard screen with period switching and authenticated inline My Reputation ledger.
 */
final class LeaderboardScreen extends Screen
{
    use WithPagination;

    #[Url(except: 'all_time')]
    public string $period = 'all_time';

    #[Url(except: 'rankings')]
    public string $tab = 'rankings';

    public function selectPeriod(string $period): void
    {
        $this->period = ForumListingQuery::normalizePeriod($period);
        $this->tab = 'rankings';
        $this->resetPage();
    }

    public function selectTab(string $tab): void
    {
        $this->tab = ForumListingQuery::normalizeLeaderboardTab($tab, $this->actorId() !== null);
        $this->resetPage();
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'forum-livewire::livewire.leaderboard-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('forum-livewire::forum.leaderboard.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        $actorId = $this->actorId();
        $period = ForumListingQuery::normalizePeriod($this->period);
        $activeTab = ForumListingQuery::normalizeLeaderboardTab($this->tab, $actorId !== null);

        return app(ForumSeoService::class)->forLeaderboard(
            query: ForumListingQuery::leaderboardQueryParams($period, $activeTab, $this->currentPage()),
            title: $this->screenTitle(),
            description: (string) __('forum-livewire::forum.leaderboard.subtitle'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->actorId();
        $period = ForumListingQuery::normalizePeriod($this->period);
        $activeTab = ForumListingQuery::normalizeLeaderboardTab($this->tab, $actorId !== null);
        $presenter = app(ForumLeaderboardPresenter::class);

        return [
            'navigation' => app(ForumNavigation::class)->build('leaderboard', '', $activeTab),
            'authenticated' => $actorId !== null,
            'period' => $period,
            'activeTab' => $activeTab,
            'rankings' => $activeTab === 'rankings' ? $presenter->presentRankings(app(GetForumLeaderboardQuery::class)($period, 25)) : [],
            'reputation' => $this->presentReputation($actorId, $activeTab, $presenter),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function presentReputation(?string $actorId, string $activeTab, ForumLeaderboardPresenter $presenter): ?array
    {
        if ($this->shouldOmitReputation($actorId, $activeTab)) {
            return null;
        }

        /** @var string $actorId */
        $history = app(GetUserReputationHistoryQuery::class)($actorId, 20, $this->currentPage());

        return $presenter->presentReputationHistory($history, Screens::pathFor('leaderboard'), ['tab' => 'reputation']);
    }

    private function shouldOmitReputation(?string $actorId, string $activeTab): bool
    {
        return $actorId === null || $activeTab !== 'reputation';
    }

    private function currentPage(): int
    {
        return max(1, (int) $this->getPage());
    }
}
